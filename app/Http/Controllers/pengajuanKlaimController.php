<?php

namespace App\Http\Controllers;

use App\Exports\pengajuanKlaimExport;
use App\Models\absensi_noRecord;
use App\Models\AbsensiKaryawan;
use App\Models\karyawan;
use App\Models\pembatalanCuti;
use App\Models\pengajuancuti;
use App\Models\User;
use App\Notifications\cancelLeaveExchangeNotification;
use App\Notifications\noRecordExchangeNotification;
use App\Notifications\schemeWorkExchangeNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;


class pengajuanKlaimController extends Controller
{
    public function index()
    {
        $id_karyawan = auth()->user()->karyawan_id;

        $noRecord = absensi_noRecord::where('jenis_PK', 'No Record')
            ->with(['absensiKaryawan', 'karyawan'])
            ->get();

        $schemeWork = absensi_noRecord::where('jenis_PK', 'Scheme Work')
            ->whereHas('absensiKaryawan')
            ->whereHas('karyawan')
            ->with(['absensiKaryawan', 'karyawan'])
            ->get();

        $cancelLeave = pembatalanCuti::whereHas('karyawan')
            ->with(['pengajuancuti', 'karyawan'])
            ->get();

        return view('pengajuanklaim.index', compact('noRecord', 'schemeWork', 'cancelLeave'));
    }

    public function noRecord()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $data_absen = AbsensiKaryawan::where('id_karyawan', $user)
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->get();

        $karyawanall = karyawan::where('divisi', '!=', 'Direksi')
            ->where('divisi', $karyawan->divisi)
            ->get();

        return view('pengajuanklaim.createNoRecord', compact('karyawan', 'karyawanall', 'data_absen'));
    }

    public function createNoRecord(Request $request)
    {
        $this->validate($request, [
            'id_karyawan'   => 'required|integer',
            'kendala'       => 'required|string',
            'tanggal_absen' => 'required|date',
            'bukti_gambar'  => 'required|image',
            'kronologi'     => 'required|string',
        ]);

        $idKaryawan = $this->authenticatedEmployeeId($request);
        $karyawan = karyawan::findOrFail($idKaryawan);

        if($request->kendala == "Absen Pulang"){
            // Ambil data absensi berdasarkan tanggal & karyawan
            $absen = AbsensiKaryawan::whereDate('tanggal', $request->tanggal_absen)
                ->where('id_karyawan', $idKaryawan)
                ->whereNull('jam_keluar')
                ->whereNotNull('jam_masuk')
                ->first();

            if (!$absen) {
                return back()->withErrors(['tanggal_absen' => 'Tanggal tidak ditemukan di data absensi. Anda hanya dapat mengajukan Absen Pulang pada tanggal kerja yang valid.']);
            }
        }

        // Cegah pengajuan ganda untuk tanggal yang sama
        $existingKlaim = absensi_noRecord::where('id_karyawan', $idKaryawan)
            ->whereDate('tanggal', $request->tanggal_absen)
            ->whereIn('approval', [0, 1]) // 0 = pending, 1 = disetujui
            ->first();

        if ($existingKlaim) {
            return back()->withErrors(['tanggal_absen' => 'Pengajuan untuk tanggal ini sudah ada atau sedang diproses.'])->withInput();
        }

        // Batasi Human Error maksimal 3x
        if ($request->kendala === 'Human Error') {
            $jumlahHE = absensi_noRecord::where('id_karyawan', $idKaryawan)
                ->where('kendala', 'Human Error')
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count();

            if ($jumlahHE >= 3) {
                return back()->withErrors([
                    'kendala' => 'Pengajuan dengan kendala "Human Error" hanya diperbolehkan maksimal 3 kali dalam sebulan.'
                ])->withInput();
            }
        }

       // Ambil file dari request
        $file = $request->file('bukti_gambar');

        // Validasi file (disarankan untuk produksi)
        $request->validate([
            'bukti_gambar' => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
        ]);

        // Buat nama file unik
        $filename = 'bukti_' . now()->format('Y_m_d_H_i_s') . '.' . $file->getClientOriginalExtension();

        // Simpan file ke direktori public/storage/pengajuan_klaim
        $path = Storage::disk('public')->put('pengajuan_klaim', $file);

        // Dapatkan path relatif untuk disimpan di database
        $fotoPath = $path; // Contoh: pengajuan_klaim/bukti_2025_09_01_13_16_20.jpg

        // Dapatkan URL publik (untuk ditampilkan di view)
        $fotoUrl = Storage::url($path); // Contoh: https://yoursite.com/storage/pengajuan_klaim/bukti_2025_09_01_13_16_20.jp

        // Validasi upload gambar
        if (!$fotoPath) {
            return back()->withErrors(['bukti_gambar' => 'Tidak dapat melampirkan bukti'])->withInput();
        }

            // Simpan data ke tabel absensi_no_records
            absensi_noRecord::create([
                'id_karyawan'   => $idKaryawan,
                'tanggal'       => $request->tanggal_absen, // ✅ HARUS ADA & VALID
                'jenis_PK'      => 'No Record',
                'kendala'       => $request->kendala,
                'bukti_gambar'  => $fotoPath,
                'kronologi'     => $request->kronologi,
                'approval'      => 0,
            ]);

            // Kirim notifikasi
            // Tentukan approver berdasarkan kendala
            $kodePenerima = [];
            $statusMessage = "";

            if ($request->kendala === 'Human Error') {
                // Hanya GM yang bisa approve Human Error
                $gm = karyawan::where('jabatan', 'GM')->first();
                if ($gm) $kodePenerima[] = $gm->kode_karyawan;
                $statusMessage = "Menunggu Persetujuan GM";
            } elseif ($request->kendala === 'Absen Pulang') {
                // Hanya HRD yang bisa approve Absen Pulang
                $hrd = karyawan::where('jabatan', 'HRD')->first();
                if ($hrd) $kodePenerima[] = $hrd->kode_karyawan;
                $statusMessage = "Menunggu Persetujuan HRD";
            } elseif ($request->kendala === 'System Error') {
                // Koordinator divisi bisa approve, kecuali office yang di approve GM
                if ($karyawan->divisi === 'Office') {
                    $gm = karyawan::where('jabatan', 'GM')->first();
                    if ($gm) $kodePenerima[] = $gm->kode_karyawan;
                    $statusMessage = "Menunggu Persetujuan GM";
                } else {
                    $koordinator = karyawan::where('divisi', $karyawan->divisi)
                                          ->where('jabatan', 'LIKE', '%Koordinator%')
                                          ->first();
                    if ($koordinator) {
                        $kodePenerima[] = $koordinator->kode_karyawan;
                        $statusMessage = "Menunggu Persetujuan Koordinator";
                    }
                }
            } else {
                // Default ke HRD untuk kendala lainnya
                $hrd = karyawan::where('jabatan', 'HRD')->first();
                if ($hrd) $kodePenerima[] = $hrd->kode_karyawan;
                $statusMessage = "Menunggu Persetujuan HRD";
            }

            if ($karyawan) $kodePenerima[] = $karyawan->kode_karyawan;

            $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                $query->whereIn('kode_karyawan', $kodePenerima);
            })->get();

            $notificationData = [
                'tipe'            => 'no_record',
                'nama_lengkap'    => $karyawan->nama_lengkap,
                'kendala'         => $request->kendala,
                'tanggal'         => $request->tanggal_absen,
                'kronologi'       => $request->kronologi,
                'status'          => $statusMessage,
                'approval'        => 0,
                'alasan_approval' => null,
            ];

            $path = '/pengajuan-klaim?tabel=no_record';
            foreach ($users as $user) {
                $receiverId = $user->id;
                NotificationFacade::send($user, new noRecordExchangeNotification($notificationData, $path, $receiverId));
            }

            // Redirect sesuai jabatan
            $jabatan = auth()->user()->karyawan->jabatan ?? null;
            if (in_array($jabatan, ['HRD', 'GM', 'Koordinator ITSM'])) {
                return redirect('/pengajuan-klaim?tabel=no_record')->with('success', 'Berhasil mengajukan, menunggu persetujuan.');
            }

            return redirect('/absensi/karyawan')->with('success', 'Berhasil mengajukan.');
    }

    private function canApprove($kendala, $pengajuDivisi, $jabatan)
    {
        switch ($kendala) {
            case 'Human Error':
                return $jabatan === 'GM';

            case 'Absen Pulang':
                return $jabatan === 'HRD';

            case 'System Error':
                if ($pengajuDivisi === 'Office') {
                    return $jabatan === 'GM';
                } else {
                    return strpos($jabatan, 'Koordinator') !== false;
                }

            default:
                return in_array($jabatan, ['HRD', 'GM']);
        }
    }

    private function authenticatedEmployeeId(Request $request): int
    {
        $employeeId = auth()->user()->karyawan_id;
        if (!$employeeId || (int) $request->input('id_karyawan') !== (int) $employeeId) {
            abort(403, 'Pengajuan hanya dapat dibuat untuk karyawan yang sedang login.');
        }

        return (int) $employeeId;
    }

    private function deletePendingClaim(Builder $query, int $claimId): ?string
    {
        return DB::transaction(function () use ($query, $claimId) {
            $claim = $query->lockForUpdate()->find($claimId);
            if (!$claim) {
                return 'Data klaim tidak ditemukan.';
            }

            if ((int) $claim->approval !== 0) {
                return 'Klaim yang sudah diproses tidak dapat dihapus.';
            }

            $user = auth()->user();
            if (!$user || ($user->jabatan !== 'HRD' && (int) $user->karyawan_id !== (int) $claim->id_karyawan)) {
                return 'Anda hanya dapat menghapus klaim pending milik sendiri.';
            }

            $claim->delete();

            return null;
        });
    }

    public function deleteNoRecord(Request $request)
    {
        $this->validate($request, [
            'id_noRecord'       => 'required|integer',
        ]);

        $error = $this->deletePendingClaim(
            absensi_noRecord::where('jenis_PK', 'No Record'),
            (int) $request->id_noRecord
        );
        if ($error) {
            return back()->withErrors(['id_noRecord' => $error]);
        }

        return redirect('/pengajuan-klaim?tabel=no_record')->with('success', 'Data Berhasil Dihapus');
    }

    public function cancelLeave()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);

        $startOfRange = Carbon::now()->subMonths(2)->startOfMonth();

        // Mendapatkan tanggal terakhir dari bulan ini (contoh: 30 September 2026 23:59:59)
        $endOfRange = Carbon::now()->endOfMonth();

        $data_cuti = pengajuancuti::where('id_karyawan', $user)
            ->where('approval_manager', '1')
            ->whereBetween('tanggal_awal', [$startOfRange, $endOfRange])
            ->get();

        $karyawanall = karyawan::where('divisi', '!=', 'Direksi')
            ->where('divisi', $karyawan->divisi)
            ->get();

        return view('absensi.pembatalancuti', compact('karyawan', 'karyawanall', 'data_cuti'));
    }

    public function createCancelLeave(Request $request)
    {
        $this->validate($request, [
            'id_karyawan'   => 'required|integer',
            'tanggal_cuti' => 'required|integer',
            'bukti_gambar'  => 'required|image',
            'kronologi'     => 'required|string',
        ]);

        $idKaryawan = $this->authenticatedEmployeeId($request);
        $karyawan = karyawan::findOrFail($idKaryawan);
        $data_cuti = pengajuancuti::where('id', $request->tanggal_cuti)
            ->where('id_karyawan', $idKaryawan)
            ->where('approval_manager', '1')
            ->first();

        if (!$data_cuti) {
            return back()->withErrors(['tanggal_cuti' => 'Cuti yang dipilih tidak ditemukan atau bukan milik Anda.'])->withInput();
        }

       // Ambil file dari request
        $file = $request->file('bukti_gambar');

        // Validasi file (disarankan untuk produksi)
        $request->validate([
            'bukti_gambar' => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
        ]);

        // Buat nama file unik
        $filename = 'bukti_' . now()->format('Y_m_d_H_i_s') . '.' . $file->getClientOriginalExtension();

        // Simpan file ke direktori public/storage/pengajuan_klaim
        $path = Storage::disk('public')->put('pengajuan_klaim', $file);

        // Dapatkan path relatif untuk disimpan di database
        $fotoPath = $path; // Contoh: pengajuan_klaim/bukti_2025_09_01_13_16_20.jpg

        // Dapatkan URL publik (untuk ditampilkan di view)
        $fotoUrl = Storage::url($path); // Contoh: https://yoursite.com/storage/pengajuan_klaim/bukti_2025_09_01_13_16_20.jp


        if (!$fotoPath) {
            return back()->withErrors(['bukti_gambar' => 'Tidak dapat melampirkan bukti'])->withInput();
        }

        pembatalanCuti::create([
            'id_karyawan'   => $idKaryawan,
            'id_cuti'       => $request->tanggal_cuti,
            'bukti_gambar'  => $fotoPath,
            'kronologi'     => $request->kronologi,
            'approval'      => '0',
            'tipe'          => $data_cuti->tipe,
            'tanggal_awal'  => $data_cuti->tanggal_awal,
            'tanggal_akhir' => $data_cuti->tanggal_akhir,
            'durasi'        => $data_cuti->durasi,
            'kontak'        => $data_cuti->kontak,
            'alasan'        => $data_cuti->alasan,
            'surat_sakit'   => $data_cuti->surat_sakit,
        ]);

        $hrd = karyawan::where('jabatan', 'HRD')->first();

        $kodePenerima = [];

        if ($hrd) {
            $kodePenerima[] = $hrd->kode_karyawan;
        }

        if ($karyawan) {
            $kodePenerima[] = $karyawan->kode_karyawan;
        }

        $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
            $query->whereIn('kode_karyawan', $kodePenerima);
        })->get();

        $approval = 0;
        $statusMessage = "Menunggu Persetujuan HRD";

        if ($approval === 0) {
            $statusMessage = "Menunggu Persetujuan HRD";
        }

        $notificationData = [
            'tipe'            => 'cancel_leave',
            'nama_lengkap'    => $karyawan->nama_lengkap,
            'kronologi'       => $request->kronologi,
            'jenis'           => $data_cuti->tipe,
            'tanggal_awal'    => $data_cuti->tanggal_awal,
            'tanggal_akhir'   => $data_cuti->tanggal_akhir,
            'status'          => $statusMessage,
            'durasi'          => $data_cuti->durasi,
            'alasan'          => $data_cuti->alasan,
            'approval'        => 0,
            'alasan_approval' => null,
        ];

        $path = '/pengajuan-klaim?tabel=cancel_leave';

        foreach ($users as $user) {
            $receiverId = $user->id;
            NotificationFacade::send($user, new cancelLeaveExchangeNotification($notificationData, $path, $receiverId));
        }

        return redirect('/pengajuan-klaim?tabel=cancel_leave')->with('success', 'Berhasil mengajukan');
    }

    public function deleteCancelLeave(Request $request)
    {
        $this->validate($request, [
            'id_cancel_leave'       => 'required|integer',
        ]);

        $error = $this->deletePendingClaim(
            pembatalanCuti::query(),
            (int) $request->id_cancel_leave
        );
        if ($error) {
            return back()->withErrors(['id_cancel_leave' => $error]);
        }

        return redirect('/pengajuan-klaim?tabel=cancel_leave')->with('success', 'Data Berhasil Dihapus');
    }

    public function schemeWork()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $data_absen = AbsensiKaryawan::where('id_karyawan', $user)
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->get();

        $karyawanall = karyawan::where('divisi', '!=', 'Direksi')
            ->where('divisi', $karyawan->divisi)
            ->get();

        return view('pengajuanklaim.createSchemaWork', compact('karyawan', 'karyawanall', 'data_absen'));
    }

    public function createSchemeWork(Request $request)
    {
        $this->validate($request, [
            'id_karyawan'   => 'required|integer',
            'tanggal_absen' => 'required|integer',
            'bukti_gambar'  => 'required|image',
            'kronologi'     => 'required|string',
        ]);

        $idKaryawan = $this->authenticatedEmployeeId($request);
        $karyawan = karyawan::findOrFail($idKaryawan);
        $absen = AbsensiKaryawan::where('id', $request->tanggal_absen)
            ->where('id_karyawan', $idKaryawan)
            ->first();

        if (!$absen) {
            return back()->withErrors(['tanggal_absen' => 'Data absensi tidak ditemukan untuk karyawan ini.'])->withInput();
        }

           // Ambil file dari request
        $file = $request->file('bukti_gambar');

        // Validasi file (disarankan untuk produksi)
        $request->validate([
            'bukti_gambar' => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
        ]);

        // Buat nama file unik
        $filename = 'bukti_' . now()->format('Y_m_d_H_i_s') . '.' . $file->getClientOriginalExtension();

        // Simpan file ke direktori public/storage/pengajuan_klaim
        $path = Storage::disk('public')->put('pengajuan_klaim', $file);

        // Dapatkan path relatif untuk disimpan di database
        $fotoPath = $path; // Contoh: pengajuan_klaim/bukti_2025_09_01_13_16_20.jpg

        // Dapatkan URL publik (untuk ditampilkan di view)
        $fotoUrl = Storage::url($path); // Contoh: https://yoursite.com/storage/pengajuan_klaim/bukti_2025_09_01_13_16_20.jp

        if (!$fotoPath) {
            return back()->withErrors(['bukti_gambar' => 'Tidak dapat melampirkan bukti'])->withInput();
        }

        absensi_noRecord::create([
            'id_karyawan'   => $idKaryawan,
            'jenis_PK'      => 'Scheme Work',
            'id_absen'      => $request->tanggal_absen,
            'bukti_gambar'  => $fotoPath,
            'kronologi'     => $request->kronologi,
            'approval'      => '0',
        ]);
        $hrd = karyawan::where('jabatan', 'HRD')->first();

        $kodePenerima = [];

        if ($hrd) {
            $kodePenerima[] = $hrd->kode_karyawan;
        }

        if ($karyawan) {
            $kodePenerima[] = $karyawan->kode_karyawan;
        }

        $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
            $query->whereIn('kode_karyawan', $kodePenerima);
        })->get();

        $approval = 0;
        $statusMessage = "Menunggu Persetujuan HRD";

        if ($approval === 0) {
            $statusMessage = "Menunggu Persetujuan HRD";
        }

        $notificationData = [
            'tipe'            => 'scheme_work',
            'nama_lengkap'    => $karyawan->nama_lengkap,
            'tanggal'         => $absen->tanggal,
            'status'          => $statusMessage,
            'kronologi'       => $request->kronologi,
            'approval'        => 0,
            'alasan_approval' => null,
        ];

        $path = '/pengajuan-klaim?tabel=schema_work';

        foreach ($users as $user) {
            $receiverId = $user->id;
            NotificationFacade::send($user, new schemeWorkExchangeNotification($notificationData, $path, $receiverId));
        }

        return redirect('/pengajuan-klaim?tabel=schema_work')->with('success', 'Berhasil mengajukan');
    }

    public function deleteSchemeWork(Request $request)
    {
        $this->validate($request, [
            'id_scheme_work'       => 'required|integer',
        ]);

        $error = $this->deletePendingClaim(
            absensi_noRecord::where('jenis_PK', 'Scheme Work'),
            (int) $request->id_scheme_work
        );
        if ($error) {
            return back()->withErrors(['id_scheme_work' => $error]);
        }

        return redirect('/pengajuan-klaim?tabel=schema_work')->with('success', 'Data Berhasil Dihapus');
    }

    public function pengajuanKlaimExcel(Request $request)
    {
        // dd($request->all());
        $jenisPK = $request->input('jenis_PK');
        $filename = 'pengajuan-klaim-' . now()->format('Y_m_d_H_i') . '-' . $jenisPK . '.xlsx';

        return Excel::download(new pengajuanKlaimExport($jenisPK), $filename);
    }

    public function pengajuanKlaimPDF(Request $request)
    {
        // dd($request->all());

        $jenisPK = $request->input('jenis_PK');

        if ($jenisPK === 'Cancel Leave') {
            $rows = pembatalanCuti::with(['karyawan', 'pengajuancuti'])->get();

            $pdf = Pdf::loadView('exports.cancelLeavePDF', [
                'rows'    => $rows,
                'jenisPK' => $jenisPK,
            ])->setPaper('A4', 'portrait');
        } else {
            $rows = absensi_noRecord::with(['karyawan', 'absensiKaryawan'])
                ->where('jenis_PK', $jenisPK)
                ->get();

            $pdf = Pdf::loadView('exports.pengajuanKlaimPDF', [
                'rows'    => $rows,
                'jenisPK' => $jenisPK,
            ])->setPaper('A4', 'portrait');
        }

        $filename = 'rekap-' . $jenisPK . '-' . now()->format('Y_m_d_H_i') . '.pdf';
        return $pdf->download($filename);
    }

    public function approval(Request $request)
    {
        $rules = [
            'type' => 'required|in:noRecord,schemeWork,cancelLeave',
            'action' => 'required|in:approve',
            'id' => 'required|integer',
        ];
        if ($request->input('type') === 'schemeWork') {
            $rules['jam_masuk'] = 'required|date_format:H:i';
            $rules['jam_pulang'] = 'required|date_format:H:i';
        }
        $this->validate($request, $rules);

        $currentUser = auth()->user()->karyawan;
        $jabatan = $currentUser->jabatan ?? null;
        $divisi = $currentUser->divisi ?? null;
        $namaApprover =$currentUser->nama_lengkap ?? null;

         // Mulai transaksi database

        DB::beginTransaction();

        try {
            switch ($request->type) {
                case 'noRecord':
                    // Load relasi karyawan untuk menghindari error "Trying to get property of non-object"
                    $jenis_PK = absensi_noRecord::with('karyawan')
                        ->where('jenis_PK', 'No Record')
                        ->lockForUpdate()
                        ->findOrFail($request->id);

                    if ((int) $jenis_PK->approval !== 0) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Pengajuan ini sudah pernah diproses.',
                            'data' => $request->type,
                        ], 409);
                    }

                    if (!$jenis_PK->karyawan) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Data karyawan pengaju tidak ditemukan.',
                            'data' => $request->type,
                        ], 404);
                    }

                    // Cek apakah user bisa approve berdasarkan kendala dan divisi pengaju
                    if (!$this->canApprove($jenis_PK->kendala, $jenis_PK->karyawan->divisi, $jabatan)) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan ini berdasarkan kendala: ' . ($jenis_PK->kendala ?? 'Tidak Diketahui'),
                            'data' => $request->type,
                        ], 403);
                    }

                    if (!$jenis_PK->tanggal) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Tanggal absensi pada pengajuan ini belum tercatat. Lengkapi tanggal sebelum menyetujui.',
                            'data' => $request->type,
                        ], 422);
                    }

                    $jenis_PK->approval_date = now();
                    if ($request->filled('alasan_approval')) {
                        $jenis_PK->alasan_approval = $request->alasan_approval;
                    }

                    // Logika spesifik untuk System Error
                    if ($jenis_PK->kendala == 'Absen Pulang') {
                        $cekAbsen = AbsensiKaryawan::where('id_karyawan', $jenis_PK->id_karyawan)
                            ->whereDate('tanggal', $jenis_PK->tanggal)
                            ->lockForUpdate()
                            ->first();

                        if (!$cekAbsen) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Data Absen tidak ditemukan.',
                                'data' => $request->type,
                            ], 404);
                        }

                        if (!empty($cekAbsen->jam_keluar)) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Jam pulang sudah tercatat; pengajuan tidak dapat menimpanya.',
                                'data' => $request->type,
                            ], 409);
                        }

                        if (empty($cekAbsen->jam_masuk)) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Jam masuk tidak tercatat; absensi tidak dapat dilengkapi dengan aman.',
                                'data' => $request->type,
                            ], 409);
                        }
                        $cekAbsen->jam_keluar = '17:00:00';
                        $cekAbsen->save();
                        $jenis_PK->id_absen = $cekAbsen->id;
                        $jenis_PK->approval = 1;
                        $jenis_PK->approved_by = $namaApprover;
                        $jenis_PK->waktu_masuk = $cekAbsen->jam_masuk;
                        $jenis_PK->waktu_pulang = $cekAbsen->jam_keluar;
                    } else {
                    $existingAbsen = AbsensiKaryawan::where('id_karyawan', $jenis_PK->id_karyawan)
                        ->whereDate('tanggal', $jenis_PK->tanggal)
                        ->lockForUpdate()
                        ->first();

                    if ($existingAbsen) {
                        $existingAbsen->update([
                            'jam_masuk' => $jenis_PK->waktu_masuk ?? $existingAbsen->jam_masuk,
                            'jam_keluar' => $jenis_PK->waktu_pulang ?? $existingAbsen->jam_keluar,
                            'keterangan' => 'Masuk (' . $request->type . ')',
                            'keterangan_pulang' => 'Pulang (' . $request->type . ')',
                            'foto' => $jenis_PK->bukti_gambar,
                        ]);

                        $jenis_PK->id_absen = $existingAbsen->id;
                        $jenis_PK->waktu_masuk = $existingAbsen->jam_masuk;
                        $jenis_PK->waktu_pulang = $existingAbsen->jam_keluar;
                    } else {
                        $newAbsen = AbsensiKaryawan::create([
                            'id_karyawan' => $jenis_PK->id_karyawan,
                            'tanggal' => $jenis_PK->tanggal,
                            'jam_masuk' => $jenis_PK->waktu_masuk ?? '08:00:00',
                            'jam_keluar' => $jenis_PK->waktu_pulang ?? '17:00:00',
                            'keterangan' => 'Masuk (' . $request->type . ')',
                            'waktu_keterlambatan' => '00:00:00',
                            'keterangan_pulang' => 'Pulang (' . $request->type . ')',
                            'foto' => $jenis_PK->bukti_gambar,
                        ]);

                        $jenis_PK->id_absen = $newAbsen->id;
                        $jenis_PK->waktu_masuk = $newAbsen->jam_masuk;
                        $jenis_PK->waktu_pulang = $newAbsen->jam_keluar;
                    }

                    $jenis_PK->approval = 1;
                    $jenis_PK->approved_by = $namaApprover;
                }
                    $jenis_PK->save();

                    // Kirim notifikasi
                    $karyawan = $jenis_PK->karyawan; // Pastikan relasi sudah di-load
                    $approvers = karyawan::whereIn('jabatan', ['HRD', 'GM', 'Koordinator ITSM'])->get();
                    $kodePenerima = $approvers->pluck('kode_karyawan')->toArray();

                    if ($karyawan) {
                        $kodePenerima[] = $karyawan->kode_karyawan;
                    }

                    $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                        $query->whereIn('kode_karyawan', $kodePenerima);
                    })->get();

                    $statusMessage = $jenis_PK->approval == 1 ? "Telah Disetujui Oleh " . $namaApprover : "Telah Ditolak Oleh " . $namaApprover;

                    $notificationData = [
                        'tipe' => 'no_record',
                        'nama_lengkap' => $karyawan ? $karyawan->nama_lengkap : 'Unknown',
                        'kendala' => $jenis_PK->kendala,
                        'tanggal' => $jenis_PK->tanggal,
                        'kronologi' => $jenis_PK->kronologi,
                        'status' => $statusMessage,
                        'approval' => "Approve",
                        'alasan_approval' => $request->alasan_approval ?? null,
                    ];

                    $path = 'pengajuan-klaim?tabel=no_record';
                    foreach ($users as $user) {
                        $receiverId = $user->id;
                        NotificationFacade::send($user, new noRecordExchangeNotification($notificationData, $path, $receiverId));
                    }
                    break;

                    case 'schemeWork':
                        $jenis_PK = absensi_noRecord::where('jenis_PK', 'Scheme Work')
                            ->lockForUpdate()
                            ->findOrFail($request->id);

                        if ((int) $jenis_PK->approval !== 0) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Pengajuan ini sudah pernah diproses.',
                                'data' => $request->type,
                            ], 409);
                        }

                        // Cek akses approval untuk scheme work (default HRD)
                        if (!in_array($jabatan, ['HRD', 'Koordinator ITSM'])) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan ini.',
                                'data' => $request->type,
                            ], 403);
                        }

                        $jenis_PK->approval = '1';
                        if ($request->filled('alasan_approval')) {
                            $jenis_PK->alasan_approval = $request->alasan_approval;
                        }
                        $jenis_PK->approval_date = now();

                        $absen = AbsensiKaryawan::where('id', $jenis_PK->id_absen)
                            ->where('id_karyawan', $jenis_PK->id_karyawan)
                            ->lockForUpdate()
                            ->first();

                        if (!$absen) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Data absensi terkait tidak ditemukan untuk karyawan ini.',
                                'data' => $request->type,
                            ], 404);
                        }

                        // Format dari input form (request) = H:i (contoh: 11:00)
                        $waktuDiizinkan = \Carbon\Carbon::createFromFormat('H:i', $request->jam_masuk);

                        // Format dari database = H:i:s (contoh: 11:00:00)
                        $waktuAbsen = \Carbon\Carbon::createFromFormat('H:i:s', $absen->jam_masuk);

                        // Cek apakah masih dalam toleransi keterlambatan
                        if ($waktuAbsen->lte($waktuDiizinkan->copy()->addMinutes(59))) {
                            $absen->waktu_keterlambatan = "00:00:00";
                        }

                        $absen->save();

                        // Simpan waktu masuk & pulang yang diizinkan ke absensi_noRecord
                        $jenis_PK->waktu_masuk = $request->jam_masuk;
                        $jenis_PK->waktu_pulang = $request->jam_pulang;

                        $jenis_PK->save();

                        $karyawan = karyawan::findOrFail($jenis_PK->id_karyawan);
                        $hrd = karyawan::where('jabatan', 'HRD')->first();

                        $kodePenerima = [];

                        if ($hrd) {
                            $kodePenerima[] = $hrd->kode_karyawan;
                        }

                        if ($karyawan) {
                            $kodePenerima[] = $karyawan->kode_karyawan;
                        }

                        $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                            $query->whereIn('kode_karyawan', $kodePenerima);
                        })->get();

                        $statusMessage = $jenis_PK->approval == 1 ? "Telah Disetujui Oleh " . $namaApprover : "Ditolak Oleh " . $namaApprover;

                        $notificationData = [
                            'tipe'            => 'scheme_work',
                            'nama_lengkap'    => $karyawan->nama_lengkap,
                            'kendala'         => $jenis_PK->kendala,
                            'tanggal'         => $absen->tanggal,
                            'kronologi'       => $jenis_PK->kronologi,
                            'status'          => $statusMessage,
                            'approval'        => 1,
                            'alasan_approval' => $request->alasan_approval ?? null,
                        ];

                        $path = '/pengajuan-klaim?tabel=schema_work';

                        foreach ($users as $user) {
                            $receiverId = $user->id;
                            NotificationFacade::send($user, new schemeWorkExchangeNotification($notificationData, $path, $receiverId));
                        }
                    break;

                    case 'cancelLeave':
                        $jenis_PK = pembatalanCuti::lockForUpdate()->findOrFail($request->id);

                        if ((int) $jenis_PK->approval !== 0) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Pengajuan ini sudah pernah diproses.',
                                'data' => $request->type,
                            ], 409);
                        }

                        // Cek akses approval untuk cancel leave (default HRD)
                        if (!in_array($jabatan, ['HRD', 'Koordinator ITSM'])) {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan ini.',
                                'data' => $request->type,
                            ], 403);
                        }

                        $jenis_PK->approval = 1;
                        if ($request->filled('alasan_approval')) {
                            $jenis_PK->alasan_approval = $request->alasan_approval;
                        }
                        $jenis_PK->approval_date = now();
                        $jenis_PK->save();

                        $karyawan = karyawan::findOrFail($jenis_PK->id_karyawan);
                        $hrd = karyawan::where('jabatan', 'HRD')->first();

                        $kodePenerima = [];

                        if ($hrd) {
                            $kodePenerima[] = $hrd->kode_karyawan;
                        }

                        if ($karyawan) {
                            $kodePenerima[] = $karyawan->kode_karyawan;
                        }
                        $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                            $query->whereIn('kode_karyawan', $kodePenerima);
                        })->get();

                        $statusMessage = $jenis_PK->approval == 1 ? "Telah Disetujui Oleh " . $namaApprover : "Telah Ditolak Oleh " . $namaApprover;
                        $data_cuti = pengajuancuti::where('id', $jenis_PK->id_cuti)
                            ->where('id_karyawan', $jenis_PK->id_karyawan)
                            ->where('approval_manager', '1')
                            ->lockForUpdate()
                            ->first();

                        if (!$data_cuti) {
                            DB::rollBack();
                            return response()->json([
                                    'success' => false,
                                    'message' => 'Data Cuti tidak ditemukan.',
                                    'data' => $request->type,
                            ], 404);
                        }

                        $notificationData = [
                            'tipe'            => 'cancel_leave',
                            'nama_lengkap'    => $karyawan->nama_lengkap,
                            'kronologi'       => $jenis_PK->kronologi,
                            'jenis'           => $data_cuti->tipe,
                            'tanggal_awal'    => $data_cuti->tanggal_awal,
                            'tanggal_akhir'   => $data_cuti->tanggal_akhir,
                            'status'          => $statusMessage,
                            'durasi'          => $data_cuti->durasi,
                            'alasan'          => $data_cuti->alasan,
                            'approval'        => $jenis_PK->approval,
                            'alasan_approval' => null,
                        ];

                        if ($request->action == "approve") {
                            $data_cuti->delete();
                        }

                        $path = '/pengajuan-klaim?tabel=cancel_leave';

                        foreach ($users as $user) {
                            $receiverId = $user->id;
                            NotificationFacade::send($user, new cancelLeaveExchangeNotification($notificationData, $path, $receiverId));
                        }
                    break;

                    default:
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal Mengambil Data.',
                        'data' => $request->type,
                                ], 422);
                        }

                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'message' => 'Berhasil memproses data.',
                            'data' => $request->type,
                        ]);
                    } catch (ModelNotFoundException $e) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Data klaim tidak ditemukan.',
                            'data' => $request->type,
                        ], 404);
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        Log::error('Approval Failed: ' . $e->getMessage() . ' - Request: ' . json_encode($request->all()));
                        return response()->json([
                            'success' => false,
                            'message' => 'Gagal memproses pengajuan.',
                            'data' => $request->type,
                        ], 500);
                    }
    }

    public function reject(Request $request)
    {
        $this->validate($request, [
            'type'       => 'required|in:noRecord,schemeWork,cancelLeave',
            'action'     => 'required|in:reject',
            'id'         => 'required|integer',
            'reject_reason' => 'required|string',
        ]);

        $currentUser = auth()->user()->karyawan;
        $jabatan = $currentUser->jabatan ?? null;
        $divisi = $currentUser->divisi ?? null;
        $namaApprover =$currentUser->nama_lengkap ?? null;

         // Mulai transaksi database

        DB::beginTransaction();

        try {
        switch ($request->type) {
            case 'noRecord':
                $jenis_PK = absensi_noRecord::with('karyawan')
                    ->where('jenis_PK', 'No Record')
                    ->lockForUpdate()
                    ->findOrFail($request->id);

                if ((int) $jenis_PK->approval !== 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Pengajuan ini sudah pernah diproses.',
                        'data' => $request->type,
                    ], 409);
                }

                if (!$jenis_PK->karyawan) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Data karyawan pengaju tidak ditemukan.',
                        'data' => $request->type,
                    ], 404);
                }

                // Cek apakah user bisa reject berdasarkan kendala
                if (!$this->canApprove($jenis_PK->kendala, $jenis_PK->karyawan->divisi, $jabatan)) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menolak pengajuan ini berdasarkan kendala: ' . $jenis_PK->kendala,
                        'data' => $request->type,
                    ], 403);
                }

                $jenis_PK->approval = 2;
                $jenis_PK->approved_by = $namaApprover;
                $jenis_PK->alasan_approval = $request->reject_reason;
                $jenis_PK->approval_date = now();
                $jenis_PK->save();

                // Send notification
                $karyawan = karyawan::find($jenis_PK->id_karyawan);
                $approvers = karyawan::whereIn('jabatan', ['HRD', 'GM', 'Koordinator ITSM'])->get();
                $kodePenerima = $approvers->pluck('kode_karyawan')->toArray();

                if ($karyawan) {
                    $kodePenerima[] = $karyawan->kode_karyawan;
                }

                $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                    $query->whereIn('kode_karyawan', $kodePenerima);
                })->get();

                $notificationData = [
                    'tipe'            => 'no_record',
                    'nama_lengkap'    => $karyawan->nama_lengkap,
                    'kendala'         => $jenis_PK->kendala,
                    'tanggal'         => $jenis_PK->tanggal,
                    'kronologi'       => $jenis_PK->kronologi,
                    'status'          => "Telah Ditolak Oleh " . $namaApprover,
                    'approval'        => "Reject",
                    'alasan_approval' => $request->reject_reason,
                ];

                $path = 'pengajuan-klaim?tabel=no_record';
                foreach ($users as $user) {
                    $receiverId = $user->id;
                    NotificationFacade::send($user, new noRecordExchangeNotification($notificationData, $path, $receiverId));
                }
            break;

            case 'schemeWork':
                $jenis_PK = absensi_noRecord::where('jenis_PK', 'Scheme Work')
                    ->lockForUpdate()
                    ->findOrFail($request->id);

                if ((int) $jenis_PK->approval !== 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Pengajuan ini sudah pernah diproses.',
                        'data' => $request->type,
                    ], 409);
                }

                if (!in_array($jabatan, ['HRD', 'Koordinator ITSM'])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menolak pengajuan ini.',
                        'data' => $request->type,
                    ], 403);
                }

                $jenis_PK->approval = 2;
                $jenis_PK->approved_by = $namaApprover;
                $jenis_PK->alasan_approval = $request->reject_reason;
                $jenis_PK->approval_date = now();
                $jenis_PK->save();

                $karyawan = karyawan::find($jenis_PK->id_karyawan);
                $kodePenerima = karyawan::where('jabatan', 'HRD')
                    ->pluck('kode_karyawan')
                    ->toArray();
                if ($karyawan) {
                    $kodePenerima[] = $karyawan->kode_karyawan;
                }

                $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                    $query->whereIn('kode_karyawan', $kodePenerima);
                })->get();
                $absen = AbsensiKaryawan::where('id', $jenis_PK->id_absen)
                    ->where('id_karyawan', $jenis_PK->id_karyawan)
                    ->first();
                $notificationData = [
                    'tipe'            => 'scheme_work',
                    'nama_lengkap'    => $karyawan ? $karyawan->nama_lengkap : 'Unknown',
                    'kendala'         => $jenis_PK->kendala,
                    'tanggal'         => $absen ? $absen->tanggal : null,
                    'kronologi'       => $jenis_PK->kronologi,
                    'status'          => 'Telah Ditolak Oleh ' . $namaApprover,
                    'approval'        => 2,
                    'alasan_approval' => $request->reject_reason,
                ];

                $path = '/pengajuan-klaim?tabel=schema_work';
                foreach ($users as $user) {
                    NotificationFacade::send($user, new schemeWorkExchangeNotification($notificationData, $path, $user->id));
                }
            break;

            case 'cancelLeave':
                $jenis_PK = pembatalanCuti::lockForUpdate()->findOrFail($request->id);

                if ((int) $jenis_PK->approval !== 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Pengajuan ini sudah pernah diproses.',
                        'data' => $request->type,
                    ], 409);
                }

                if (!in_array($jabatan, ['HRD', 'Koordinator ITSM'])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menolak pengajuan ini.',
                        'data' => $request->type,
                    ], 403);
                }

                $jenis_PK->approval = 2;
                $jenis_PK->approved_by = $namaApprover;
                $jenis_PK->alasan_approval = $request->reject_reason;
                $jenis_PK->approval_date = now();
                $jenis_PK->save();

                $karyawan = karyawan::find($jenis_PK->id_karyawan);
                $kodePenerima = karyawan::where('jabatan', 'HRD')
                    ->pluck('kode_karyawan')
                    ->toArray();
                if ($karyawan) {
                    $kodePenerima[] = $karyawan->kode_karyawan;
                }

                $users = User::whereHas('karyawan', function ($query) use ($kodePenerima) {
                    $query->whereIn('kode_karyawan', $kodePenerima);
                })->get();
                $notificationData = [
                    'tipe'            => 'cancel_leave',
                    'nama_lengkap'    => $karyawan ? $karyawan->nama_lengkap : 'Unknown',
                    'kronologi'       => $jenis_PK->kronologi,
                    'jenis'           => $jenis_PK->tipe,
                    'tanggal_awal'    => $jenis_PK->tanggal_awal,
                    'tanggal_akhir'   => $jenis_PK->tanggal_akhir,
                    'status'          => 'Telah Ditolak Oleh ' . $namaApprover,
                    'durasi'          => $jenis_PK->durasi,
                    'alasan'          => $jenis_PK->alasan,
                    'approval'        => $jenis_PK->approval,
                    'alasan_approval' => $request->reject_reason,
                ];

                $path = '/pengajuan-klaim?tabel=cancel_leave';
                foreach ($users as $user) {
                    NotificationFacade::send($user, new cancelLeaveExchangeNotification($notificationData, $path, $user->id));
                }
            break;

            default:
            DB::rollBack();
            return response()->json([
                    'success' => false,
                    'message' => 'Gagal Mengambil Data.',
                    'data' => $request->type,
                ], 422);
         }

         DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil memproses data.',
                'data' => $request->type,
            ]);
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Data klaim tidak ditemukan.',
                'data' => $request->type,
            ], 404);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Rejection Failed: ' . $e->getMessage() . ' - Request: ' . json_encode($request->all()));
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses penolakan klaim.',
                'data' => $request->type,
            ], 500);
        }
    }
}
