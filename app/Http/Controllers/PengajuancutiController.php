<?php

namespace App\Http\Controllers;

use App\Exports\pengajuanCutiExport;
use App\Models\pengajuancuti;
use App\Models\karyawan;
use App\Models\User;
use App\Notifications\ApprovalCutiNotification;
use App\Notifications\CutiExchangeNotification;
use App\Notifications\PengajuanCutiNotification;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;

class PengajuancutiController extends Controller
{
    private $pengajuanCutiGM = [4, 14, 29];

    private const ATASAN_JABATANS = [
        'SPV Sales',
        'Office Manager',
        'Education Manager',
        'Koordinator Office',
        'Koordinator ITSM',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    private function getActiveUsersByRolesOrJabatan(array $roles)
    {
        return User::where('status_akun', '1')
            ->where(function ($query) use ($roles) {
                $query->whereIn('jabatan', $roles)
                    ->orWhereHas('roles', function ($q) use ($roles) {
                        $q->whereIn('name', $roles);
                    })
                    ->orWhereHas('karyawan', function ($q) use ($roles) {
                        $q->whereIn('jabatan', $roles);
                    });
            })
            ->get();
    }

    private function resolveApproverUsersForKaryawan(karyawan $karyawan)
    {
        $jabatan = trim((string) $karyawan->jabatan);
        $divisi = trim((string) $karyawan->divisi);

        if ($jabatan === 'GM' || $jabatan === 'General Manager') {
            $targetRoles = ['Direktur Utama', 'Direktur'];
        } elseif (
            in_array($jabatan, self::ATASAN_JABATANS, true)
            || in_array((int) $karyawan->id, $this->pengajuanCutiGM, true)
        ) {
            $targetRoles = ['GM'];
        } else {
            switch ($divisi) {
                case 'IT Service Management':
                    $targetRoles = ['Koordinator ITSM'];
                    break;

                case 'Education':
                    $targetRoles = ['Education Manager'];
                    break;

                case 'Sales & Marketing':
                    $targetRoles = ['SPV Sales'];
                    break;

                case 'Office':
                    $targetRoles = ['Koordinator Office', 'Office Manager', 'GM'];
                    break;

                case 'Direksi':
                    $targetRoles = ['Direktur Utama', 'Direktur', 'GM'];
                    break;

                default:
                    $targetRoles = ['GM'];
                    break;
            }
        }

        $approvers = $this->getActiveUsersByRolesOrJabatan($targetRoles)
            ->reject(fn ($u) => (int) $u->karyawan_id === (int) $karyawan->id)
            ->unique('id');

        if ($approvers->isEmpty() && !in_array('GM', $targetRoles, true)) {
            $approvers = $this->getActiveUsersByRolesOrJabatan(['GM'])
                ->reject(fn ($u) => (int) $u->karyawan_id === (int) $karyawan->id)
                ->unique('id');
        }

        return $approvers;
    }

    public function index()
    {
        return view('pengajuancuti.index');
    }

    public function getPengajuanCuti()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrfail($user);
        // return $karyawan;
        $jabatan = $karyawan->jabatan;
        $divisi = $karyawan->divisi;
        if ($jabatan == 'Office Manager' || $jabatan == 'Education Manager' || $jabatan == 'SPV Sales' || $jabatan == 'Koordinator ITSM') {
            $pengajuancuti = pengajuancuti::with('karyawan')->whereHas('karyawan', function ($query) use ($divisi) {
                $query->where('divisi', $divisi);
            })->latest()->get();
        } elseif ($jabatan == 'GM') {
            $pengajuancuti = pengajuancuti::with('karyawan')->whereHas('karyawan', function ($query) {
                $query->where('divisi', 'Office')
                    ->orWhereIn('id', $this->pengajuanCutiGM)
                    ->orWhereIn('jabatan', self::ATASAN_JABATANS);
            })->latest()->get();
        } elseif ($jabatan == 'HRD' || $jabatan == 'Koordinator Office' || $jabatan == 'Direktur Utama' || $jabatan == 'Direktur') {
            $pengajuancuti = pengajuancuti::with('karyawan')->latest()->get();
        } else {
            $pengajuancuti = pengajuancuti::with('karyawan')->whereHas('karyawan', function ($query) use ($user) {
                $query->where('id', $user);
            })->latest()->get();
        }
        return response()->json([
            'success' => true,
            'message' => 'List pengajuancuti',
            'data' => $pengajuancuti,
        ]);
    }

    public function getPengajuanCutiBulanTahun($month, $year)
    {
        $pengajuancuti = pengajuancuti::with('karyawan')->whereMonth('tanggal_awal', $month)->whereYear('tanggal_awal', $year)->get();

        return response()->json([
            'success' => true,
            'message' => 'List pengajuancuti bulan ' . $month . '-' . $year,
            'data' => $pengajuancuti,
        ]);
    }

    /**
     * create
     *
     * @return View
     */
    public function create()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);
        $karyawanall = karyawan::where('divisi', '!=', 'Direksi')->where('divisi', $karyawan->divisi)->get();
        // return $karyawan;
        return view('pengajuancuti.create', compact('karyawan', 'karyawanall'));
    }

    /**
     * store
     *
     * @param  mixed $request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        // dd($request->all());
        // Validate form
        $this->validate($request, [
            'id_karyawan'   => 'required',
            'backup_karyawan1'   => 'required',
            'backup_karyawan2'   => 'nullable',
            'tipe'          => ['required', 'string', 'not_in:-,null'], // Disallow '-' and 'null'
            'tanggal_awal'  => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            'durasi'        => 'required',
            'kontak'        => 'required|numeric',
            'alasan'        => 'required',
            'surat_sakit'   => 'required_if:tipe,sakit|nullable|mimes:jpg,jpeg,png,pdf|max:2048', // Validate file type and size
        ], [
            'tipe.not_in' => 'Anda harus memilih tipe cuti yang valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal Selesai Cuti tidak boleh kurang dari Tanggal Mulai Cuti.',
            'surat_sakit.required_if' => 'Harus sertakan surat sakit.',
            'surat_sakit.mimes' => 'Surat sakit harus berupa file dengan format: jpg, jpeg, png, pdf.',
            'surat_sakit.max' => 'Surat sakit tidak boleh lebih dari 2MB.',
        ]);

        $karyawan = karyawan::where('id', $request->id_karyawan)->first();
        // Assuming $karyawan contains the data of the karyawan retrieved from the database
        $awal_kontrak = $karyawan->awal_kontrak;

        // Parse the date from the string 'awal_kontrak'
        $awal_kontrak_date = \Carbon\Carbon::parse($awal_kontrak);

        // Calculate the difference in months from 'awal_kontrak' to now
        $hitungbulan = $awal_kontrak_date->diffInMonths(now());
        // dd($hitungbulan);
        if ($hitungbulan <= 5 && $request->tipe == 'Cuti') {
            return redirect()->back()->withInput()->withErrors(['error' => 'Anda belum bisa mengajukan cuti!']);
        }

        // Handle file upload
        $suratSakitPath = null;
        if ($request->hasFile('surat_sakit')) {
            $file = $request->file('surat_sakit');
            $suratSakitPath = $file->store('surat_sakit', 'public');
        }
        // Check if leave quota is exhausted or duration exceeds available quota
        if ($request->tipe == 'Cuti' && $request->cuti == '0') {
            return redirect()->back()->withInput()->withErrors(['error' => 'Kuota Cuti Anda habis!']);
        }
        if ($request->tipe == 'Cuti' && $request->durasi > $request->cuti) {
            return redirect()->back()->withInput()->withErrors(['error' => 'Durasi Cuti melampaui kuota yang tersedia!']);
        }
        if ($request->backup_karyawan1 == null || $request->backup_karyawan1 == '-') {
            return redirect()->back()->withInput()->withErrors(['error' => 'Harus mengisi pengganti anda pada saat cuti!']);
        }
        // Create the leave request
        pengajuancuti::create([
            'tipe'             => $request->tipe,
            'id_karyawan'      => $request->id_karyawan,
            'backup_karyawan1'      => $request->backup_karyawan1,
            'backup_karyawan2'      => $request->backup_karyawan2,
            'tanggal_awal'     => $request->tanggal_awal,
            'tanggal_akhir'    => $request->tanggal_akhir,
            'durasi'           => $request->durasi,
            'kontak'           => $request->kontak,
            'alasan'           => $request->alasan,
            'surat_sakit'      => $suratSakitPath, // Store the file path in the database
            'approval_manager' => '0',
        ]);

        // Kirim notifikasi ke atasan aktif sesuai divisi & jabatan pemohon
        $karyawan = karyawan::findOrFail($request->id_karyawan);
        $approvers = $this->resolveApproverUsersForKaryawan($karyawan);

        $data = array_merge($request->except('surat_sakit'), [
            'nama_lengkap' => $karyawan->nama_lengkap,
        ]);
        $type = 'Mengajukan Cuti';
        $path = '/pengajuancuti';

        foreach ($approvers as $approver) {
            NotificationFacade::send(
                $approver,
                new PengajuanCutiNotification($data, $path, $type, $approver->id)
            );
        }

        $people = [];
        // Add the backup karyawan values from the request, excluding empty/'-' values
        if (!empty($request->backup_karyawan1) && $request->backup_karyawan1 !== '-') {
            $people[] = $request->backup_karyawan1;
        }

        if (!empty($request->backup_karyawan2) && $request->backup_karyawan2 !== '-') {
            $people[] = $request->backup_karyawan2;
        }

        $backupUsers = !empty($people)
            ? User::where('status_akun', '1')
                ->whereHas('karyawan', function ($query) use ($people) {
                    $query->whereIn('kode_karyawan', $people);
                })
                ->get()
                ->reject(fn ($u) => (int) $u->karyawan_id === (int) $karyawan->id)
                ->unique('id')
            : collect();

        $backupType = 'Meminta anda untuk menggantikan posisi nya dikarenakan';

        foreach ($backupUsers as $backupUser) {
            NotificationFacade::send(
                $backupUser,
                new CutiExchangeNotification($data, $path, $backupType, $backupUser->id)
            );
        }

        return redirect()->route('pengajuancuti.index')->with(['success' => 'Data Berhasil Disimpan!']);
    }

    public function show($id)
    {
        $suratperjalanan = pengajuancuti::with('karyawan')->findOrFail($id);
        $divisi = $suratperjalanan->karyawan->divisi;
        $jabatan = $suratperjalanan->karyawan->jabatan;
        $manager = null;

        if ($jabatan === 'GM' || $jabatan === 'General Manager') {
            $manager = karyawan::where('jabatan', 'Direktur Utama')->first();
        } elseif (
            in_array($jabatan, self::ATASAN_JABATANS, true)
            || in_array((int) $suratperjalanan->id_karyawan, $this->pengajuanCutiGM, true)
        ) {
            $manager = karyawan::where('jabatan', 'GM')->first();
        } elseif ($divisi == 'Office') {
            $manager = karyawan::where('jabatan', 'Koordinator Office')
                ->whereHas('user', fn ($q) => $q->where('status_akun', '1'))
                ->first()
                ?? karyawan::where('jabatan', 'GM')->first();
        } elseif ($divisi == 'IT Service Management') {
            $manager = karyawan::where('jabatan', 'Koordinator ITSM')->first();
        } elseif ($divisi == 'Sales & Marketing') {
            $manager = karyawan::where('jabatan', 'SPV Sales')->first();
        } elseif ($divisi == 'Education') {
            $manager = karyawan::where('jabatan', 'Education Manager')->first();
        }

        $hrd = karyawan::where('jabatan', 'HRD')
            ->whereHas('user', fn ($q) => $q->where('status_akun', '1'))
            ->first()
            ?? karyawan::where('jabatan', 'HRD')->first();
        $office_manager = karyawan::where('jabatan', 'Koordinator Office')
            ->whereHas('user', fn ($q) => $q->where('status_akun', '1'))
            ->first()
            ?? karyawan::where('jabatan', 'GM')->first();
        $orang1 = karyawan::where('kode_karyawan', $suratperjalanan->backup_karyawan1)->first();
        $orang1 = $orang1->nama_lengkap ?? '-';
        $orang2 = karyawan::where('kode_karyawan', $suratperjalanan->backup_karyawan2)->first();
        $orang2 = $orang2->nama_lengkap ?? '-';

        return view('pengajuancuti.form', compact('suratperjalanan', 'manager', 'hrd', 'office_manager', 'orang1', 'orang2'));
    }

    public function update(Request $request, $id)
    {
        $post = pengajuancuti::findOrFail($id);
        $actor = auth()->user();
        $isHrAdmin = $actor->hasAnyPermission(['Rekap Cuti', 'View HR']) || $actor->hasAnyRole(['HRD', 'GM', 'Direktur Utama', 'Direktur']);
        if ($request->has('jenis_update') && $request->jenis_update == 'edit_data') {
            $isOwner = (int) $post->id_karyawan === (int) $actor->karyawan_id;
            abort_unless($isOwner || $isHrAdmin, 403, 'Anda tidak diizinkan mengubah pengajuan cuti ini.');

            $rules = [
                'alasan'      => 'required|string',
                'surat_sakit' => 'nullable|mimes:jpg,jpeg,png,pdf|max:2048'
            ];

            // Validasi form lengkap DIJALANKAN JIKA: Status belum diproses (0) ATAU user merubah tipe ke 'Sakit'
            if ($post->approval_manager == '0' || $request->tipe === 'Sakit') {
                $rules['tipe']          = ['required', 'string', 'not_in:-,null'];
                $rules['tanggal_awal']  = 'required|date';
                $rules['tanggal_akhir'] = 'required|date|after_or_equal:tanggal_awal';
                $rules['durasi']        = 'required|integer';
            }

            $this->validate($request, $rules);

            $updateData = [
                'alasan' => $request->alasan
            ];

            // LOGIKA UPDATE DATA UTAMA
            if ($post->approval_manager == '0') {
                // Jika belum diproses, bebas ubah semua
                $updateData['tipe']          = $request->tipe;
                $updateData['tanggal_awal']  = $request->tanggal_awal;
                $updateData['tanggal_akhir'] = $request->tanggal_akhir;
                $updateData['durasi']        = $request->durasi;
            } elseif ($request->tipe === 'Sakit') {
                // Jika SUDAH diproses tapi diubah susulan menjadi 'Sakit'
                $updateData['tipe']          = 'Sakit';
                $updateData['tanggal_awal']  = $request->tanggal_awal;
                $updateData['tanggal_akhir'] = $request->tanggal_akhir;
                $updateData['durasi']        = $request->durasi;

                if ($post->approval_manager == '1' && $post->tipe === 'Cuti') {
                    $karyawan = karyawan::findOrFail($post->id_karyawan);
                    $karyawan->increment('cuti', $post->durasi);
                }
            }

            // LOGIKA FILE UPLOAD SURAT SAKIT
            if ($request->tipe === 'Sakit') {
                if ($request->hasFile('surat_sakit')) {
                    if ($post->surat_sakit && Storage::disk('public')->exists($post->surat_sakit)) {
                        Storage::disk('public')->delete($post->surat_sakit);
                    }
                    $file = $request->file('surat_sakit');
                    $updateData['surat_sakit'] = $file->store('surat_sakit', 'public');
                }
            } else {
                // Jika user mengganti tipe dari "Sakit" ke yang lain (hanya bisa terjadi jika belum diproses/0)
                if ($post->approval_manager == '0' && $post->surat_sakit) {
                    if (Storage::disk('public')->exists($post->surat_sakit)) {
                        Storage::disk('public')->delete($post->surat_sakit);
                    }
                    $updateData['surat_sakit'] = null;
                }
            }

            $post->update($updateData);

            if ($request->ajax()) {
                return response()->json(['success' => 'Data Berhasil Diubah!']);
            }
            return redirect()->route('pengajuancuti.index')->with(['success' => 'Data Berhasil Diubah!']);
        }
        $this->validate($request, [
            'approval' => 'nullable',
            'alasan' => 'nullable',
        ]);

        $bolehApprove = false;

        if ((int) $post->id_karyawan !== (int) $actor->karyawan_id) {
            if ($actor->can('Approval Cuti') || $actor->hasAnyRole(['Office Manager', 'Koordinator Office', 'Education Manager', 'SPV Sales', 'Koordinator ITSM', 'Direktur Utama', 'Direktur'])) {
                $bolehApprove = true;
            } elseif ($actor->hasRole('GM')) {
                $karyawanYangMengajukan = karyawan::findOrFail($post->id_karyawan);
                if (
                    $karyawanYangMengajukan->divisi === 'Office'
                    || in_array((int) $karyawanYangMengajukan->id, $this->pengajuanCutiGM, true)
                    || in_array($karyawanYangMengajukan->jabatan, self::ATASAN_JABATANS, true)
                ) {
                    $bolehApprove = true;
                }
            }
        }

        // Jika yang klik bukan manager, tolak!
        if (!$bolehApprove) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Tidak Bisa mengubah Approval!'], 403);
            }
            return redirect()->route('pengajuancuti.index')->with(['error' => 'Tidak Bisa mengubah Approval!']);
        }

        // Lanjut update approval
        $post->update([
            'approval_manager' => $request->approval,
            'alasan_manager' => $request->alasan,
        ]);

        // Proses Pengurangan Kuota & Notifikasi
        $karyawan = karyawan::with('user')->findOrFail($post->id_karyawan);

        if ($post->tipe === 'Cuti' && (string) $post->approval_manager === '1') {
            $durasi = $post->durasi;
            $karyawan->decrement('cuti', $durasi);
        }

        $recipients = collect();
        if ($karyawan->user && (string) $karyawan->user->status_akun === '1') {
            $recipients->push($karyawan->user);
        }
        foreach ($this->getActiveUsersByRolesOrJabatan(['HRD']) as $hrdUser) {
            $recipients->push($hrdUser);
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn ($recipient) => (int) $recipient->id === (int) $actor->id);

        $data = $post;
        $to = $karyawan->nama_lengkap;
        $path = '/pengajuancuti';

        foreach ($recipients as $recipient) {
            NotificationFacade::send($recipient, new ApprovalCutiNotification($data, $path, $to, $recipient->id));
        }

        if ($request->ajax()) {
            return response()->json(['success' => 'Status Approval diperbarui!']);
        }

        $lastPage = (int) $request->input('last_page', 0);
        return redirect()->to(route('pengajuancuti.index') . '?page=' . ($lastPage + 1));
    }


    /**
     * destroy
     *
     * @param  mixed $post
     * @return void
     */
    public function destroy($id)
    {
        $post = pengajuancuti::with('karyawan')->findOrFail($id);
        $actor = auth()->user();
        $isOwnerPending = (int) $post->id_karyawan === (int) $actor->karyawan_id && (string) $post->approval_manager === '0';
        $isHrAdmin = $actor->hasAnyPermission(['Rekap Cuti', 'View HR']) || $actor->hasAnyRole(['HRD', 'GM', 'Direktur Utama', 'Direktur']);

        abort_unless($isOwnerPending || $isHrAdmin, 403, 'Anda tidak diizinkan menghapus pengajuan cuti ini.');

        $cuti = $post->karyawan->cuti;
        $tambah_cuti = $post->durasi;
        if ($post->tipe === 'Cuti' && $post->approval_manager === '1') {
            $post->karyawan->update(['cuti' => $cuti + $tambah_cuti]);
        }
        // return $post;

        $post->delete();

        return redirect()->route('pengajuancuti.index')->with(['success' => 'Data Berhasil Dihapus!']);
    }

    public function rekap()
    {

        return view('pengajuancuti.show');
    }

    public function exportexcel($month, $year)
    {
        $posts = pengajuancuti::with('karyawan')->whereMonth('tanggal_awal', $month)->whereYear('tanggal_awal', $year)->get();
        // dd($posts);

        // Mengubah data menjadi array sesuai kebutuhan export
        $exportData = $posts->map(function ($item) {
            if ($item->approval_manager == '0') {
                $approval_manager = 'Belum Disetujui';
            } elseif ($item->approval_manager == '1') {
                $approval_manager = 'Disetujui';
            } else {
                $approval_manager = 'Ditolak';
            }
            return [
                'nama_karyawan' => $item->karyawan->nama_lengkap ?? '',
                'tipe' => $item->tipe ?? '',
                'tanggal_awal' => $item->tanggal_awal ?? '',
                'tanggal_akhir' => $item->tanggal_akhir ?? '',
                'durasi' => $item->durasi ?? '',
                'kontak' => $item->kontak ?? '',
                'alasan' => $item->alasan ?? '',
                'alasan_manager' => $item->alasan_manager ?? '',
                'surat_sakit' => $item->surat_sakit ?? '',
                'approval_manager' => $approval_manager ?? ''
            ];
        })->toArray();

        $fileName = "pengajuancuti_{$month}_{$year}.xlsx";
        return Excel::download(new pengajuanCutiExport($exportData), $fileName);
    }
}
