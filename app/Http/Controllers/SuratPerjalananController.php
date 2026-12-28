<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SuratPerjalanan;
use App\Models\User;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use App\Models\karyawan;
use App\Models\Materi;
use App\Models\Perusahaan;
use App\Models\RKM;
use App\Http\Controllers\JurnalAkuntansiController;
use App\Models\JurnalAkuntansi;
use App\Notifications\ApprovalSPJNotification;
// use App\Notifications\PengajuanSPJNotification;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Exports\SuratPerjalananExport;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PDF;

class SuratPerjalananController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:Rekap SPJ|View HR', [
            'only' => ['createPrint', 'getToPrint', 'getToExcelMonth', 'getToExcelYear', 'getToPdfMonth', 'getToPdfYear'],
        ]);
    }

    private function canManageSpj($user): bool
    {
        return $user !== null && (
            $user->hasAnyPermission(['Rekap SPJ', 'View HR'])
            || $user->hasAnyRole(['HRD', 'GM', 'Direktur Utama', 'Direktur'])
        );
    }

    private function canApproveSpjManager($user): bool
    {
        return $user !== null && (
            $user->can('Approval SPJ')
            || $user->hasAnyRole(['Office Manager', 'Education Manager', 'SPV Sales', 'Koordinator ITSM', 'Koordinator Office', 'GM', 'HRD'])
        );
    }

    /**
     * 
     * Menampilkan daftar surat perjalanan.
     */
    public function index()
    {
        return view('suratperjalanan.index');
    }

    public function getSuratPerjalanan()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);
        $jabatan = $karyawan->jabatan;
        $divisi = $karyawan->divisi;

        if (in_array($jabatan, ['Office Manager', 'Education Manager', 'SPV Sales', 'Koordinator ITSM'])) {

            $SuratPerjalanan = SuratPerjalanan::with('karyawan', 'RKM')
                ->whereHas('karyawan', function ($query) use ($divisi) {
                    $query->where('divisi', $divisi);
                })->latest()->get();
        } elseif (in_array($jabatan, ['HRD', 'Koordinator Office', 'Direktur Utama', 'Direktur', 'GM', 'Finance & Accounting'])) {
            $SuratPerjalanan = SuratPerjalanan::with('karyawan', 'RKM')->latest()->get();
        } else {

            $SuratPerjalanan = SuratPerjalanan::with('karyawan', 'RKM')
                ->whereHas('karyawan', function ($query) use ($user) {
                    $query->where('id', $user);
                })->latest()->get();
        }

        return response()->json([
            'success' => true,
            'message' => 'List SuratPerjalanan',
            'data' => $SuratPerjalanan,
        ]);
    }



    public function createPrint()
    {
        return view('suratperjalanan.print');
    }

    public function getToPrint()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrfail($user);
        // return $karyawan;
        $jabatan = $karyawan->jabatan;
        $divisi = $karyawan->divisi;
        if ($jabatan == 'Office Manager' || $jabatan == 'Education Manager' || $jabatan == 'SPV Sales' || $jabatan == 'Koordinator ITSM') {
            $SuratPerjalanan = SuratPerjalanan::with('karyawan')->whereHas('karyawan', function ($query) use ($divisi) {
                $query->where('divisi', $divisi);
            })->latest()->get();
        } elseif ($jabatan == 'HRD' || $jabatan == "Koordinator Office" || $jabatan == 'GM' || $jabatan == 'Direktur Utama' || $jabatan == 'Direktur') {
            $SuratPerjalanan = SuratPerjalanan::with('karyawan')->latest()->get();
        } else {
            $SuratPerjalanan = SuratPerjalanan::with('karyawan')->whereHas('karyawan', function ($query) use ($user) {
                $query->where('id', $user);
            })->latest()->get();
        }
        return response()->json([
            'success' => true,
            'message' => 'List SuratPerjalanan',
            'data' => $SuratPerjalanan,
        ]);
    }
    public function getToExcelMonth(Request $request)
    {
        $month = $request->input('bulan');

        if (!is_numeric($month) || $month < 1 || $month > 12) {
            return redirect()->back()->with('error', 'Bulan tidak valid.');
        }

        $userId = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($userId);
        $divisi = $karyawan->divisi;

        $data = SuratPerjalanan::with('karyawan', 'RKM')
            ->whereMonth('tanggal_berangkat', $month)
            ->get();

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data untuk bulan yang dipilih.');
        }

        $monthName = Carbon::create()->month($month)->locale('id')->isoFormat('MMMM');
        $fileName = 'SuratPerjalanan_' . $monthName . '_' . now()->format('Y') . '.xlsx';

        return Excel::download(new SuratPerjalananExport($data), $fileName);
    }

    public function getToExcelYear(Request $request)
    {
        $year = $request->input('tahun');

        if (!is_numeric($year) || $year < 2024) {
            return redirect()->back()->with('error', 'Tahun tidak Tesedia.');
        }

        $userId = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($userId);
        $divisi = $karyawan->divisi;

        $data = SuratPerjalanan::with('karyawan', 'RKM')
            ->whereYear('tanggal_berangkat', $year)
            ->get();

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data untuk tahun yang dipilih.');
        }

        $fileName = 'data_SPJ_Tahunan' . '_' . now()->format('Y') . '.xlsx';

        return Excel::download(new SuratPerjalananExport($data), $fileName);
    }

    public function getToPdfMonth(Request $request)
    {
        $month = $request->input('bulan');
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);
        $divisi = $karyawan->divisi;

        if (!is_numeric($month) || $month < 1 || $month > 12) {
            return redirect()->back()->with('error', 'Bulan tidak valid.');
        }

        $data = SuratPerjalanan::with(['karyawan', 'RKM'])
            ->whereMonth('tanggal_berangkat', $month)
            ->get();

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data untuk bulan yang dipilih.');
        }

        $pdf = PDF::loadView('exports.surat_perjalanan_pdf', ['data' => $data]);

        return $pdf->download('SuratPerjalanan_' . now()->format('F_Y') . '.pdf');
    }

    public function getToPdfYear(Request $request)
    {
        $Year = $request->input('tahun');
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);
        $divisi = $karyawan->divisi;

        if (!is_numeric($Year) || $Year < 2024 || $Year > now('Y')) {
            return redirect()->back()->with('error', 'Tahun tidak tersedia.');
        }

        $data = SuratPerjalanan::with(['karyawan', 'RKM'])
            ->whereYear('tanggal_berangkat', $Year)
            ->get();

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data untuk tahun yang dipilih.');
        }

        $pdf = PDF::loadView('exports.surat_perjalanan_pdf_tahunan', ['data' => $data]);

        return $pdf->download('SuratPerjalanan_Tahunan' . now()->format('Y') . '.pdf');
    }
    /**
     * Menampilkan form untuk membuat surat perjalanan baru.
     */
    public function create()
    {
        $user = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($user);

        $today = now()->startOfWeek();
        $twoWeeksFromNow = $today->copy()->addDays(14)->endOfDay();

        $data_rkm = RKM::with(['materi', 'perusahaan'])
            ->whereBetween('tanggal_awal', [$today, $twoWeeksFromNow])
            ->orderBy('tanggal_awal', 'asc')
            ->get()
            ->groupBy(function ($item) {
                return \Carbon\Carbon::parse($item->tanggal_awal)->translatedFormat('d F Y');
            });

        return view('suratperjalanan.create', compact('karyawan', 'data_rkm'));
    }

    /**
     * Menyimpan surat perjalanan baru ke dalam database.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_karyawan' => 'required|string|max:255',
            'tipe' => ['required', 'string', 'max:255', 'not_in:-,null'],
            'tujuan' => 'required|string|max:255',
            'tanggal_berangkat' => 'required|date',
            'tanggal_pulang' => 'required|date|after_or_equal:tanggal_berangkat',
            'alasan' => 'required|string',
            'jenis_dinas' => 'required'
        ], [
            'tipe.not_in' => 'Anda harus memilih jenis travel yang valid.',
            'tanggal_pulang.after_or_equal' => 'Tanggal Pulang tidak boleh kurang dari Tanggal Berangkat.',
        ]);

        $data = $request->only([
            'id_karyawan',
            'tipe',
            'tujuan',
            'tanggal_berangkat',
            'tanggal_pulang',
            'alasan',
            'jenis_dinas',
            'durasi',
        ]);
        $data['jadwal_RKM'] = $request->input('jadwal_RKM') !== '-' ? $request->input('jadwal_RKM') : null;

        // Kalkulasi durasi di sisi backend jika bernilai null atau kosong
        if (empty($data['durasi'])) {
            $berangkat = \Carbon\Carbon::parse($request->tanggal_berangkat)->startOfDay();
            $pulang = \Carbon\Carbon::parse($request->tanggal_pulang)->startOfDay();
            $data['durasi'] = $berangkat->diffInDays($pulang) + 1;
        }

        $data['approval_manager'] = '0';
        $data['approval_hrd'] = '0';
        $data['approval_gm'] = '0';
        $data['approval_direksi'] = '0';
        $data['approval_finance'] = '0';

        $suratPerjalanan = SuratPerjalanan::create($data);

        $karyawan = karyawan::findOrFail($request->id_karyawan);
        $divisi = $karyawan->divisi;
        $jabatan = $karyawan->jabatan;

        $Offman = karyawan::where('jabatan', 'Office Manager')->first();
        $kooroff = karyawan::where('jabatan', 'Koordinator Office')->first();
        $koorso = karyawan::where('jabatan', 'Koordinator ITSM')->first();
        $Eduman = karyawan::where('jabatan', 'Education Manager')->first();
        $SPVSales = karyawan::where('jabatan', 'SPV Sales')->first();
        $GM = karyawan::where('jabatan', 'GM')->first();

        $users = [];

        switch ($jabatan) {
            case 'SPV Sales':
            case 'Office Manager':
            case 'Education Manager':
            case 'Koordinator Office':
            case 'Koordinator ITSM':
                $users[] = $GM->kode_karyawan;
                break;

            default:
                switch ($divisi) {
                    case 'Education':
                        $users[] = $Eduman->kode_karyawan;
                        break;
                    case 'Sales & Marketing':
                        $users[] = $SPVSales->kode_karyawan;
                        break;
                    case 'Office':
                        $users[] = $kooroff->kode_karyawan;
                        break;
                    case 'IT Service Management':
                        $users[] = $koorso->kode_karyawan;
                        break;
                }
                break;
        }

        $users = User::whereHas('karyawan', function ($query) use ($users) {
            $query->whereIn('kode_karyawan', $users);
        })->get();

        $type = 'Mengajukan Surat Perjalanan';
        $path = '/suratperjalanan';

        foreach ($users as $user) {
            $receiverId = $user->id;
            NotificationFacade::send($user, new ApprovalSPJNotification($suratPerjalanan, $path, $type, $receiverId));
        }

        return redirect()->route('suratperjalanan.index')->with('success', 'Surat perjalanan berhasil dibuat.');
    }

    /**
     * Menampilkan detail surat perjalanan tertentu.
     */
    public function show($id)
    {
        $suratperjalanan = SuratPerjalanan::with('karyawan', 'RKM')->findOrFail($id);
        // return $suratperjalanan;
        $divisi = $suratperjalanan->karyawan->divisi;
        $jabatan = $suratperjalanan->karyawan->jabatan;
        if ($jabatan === 'SPV Sales' || $jabatan === 'Office Manager' || $jabatan === 'Education Manager' || $jabatan === 'Koordinator Office') {
            $manager = karyawan::where('jabatan', 'GM')->first();
        } elseif ($divisi == 'Office') {
            // $manager = karyawan::where('jabatan', 'Office Manager')->first();
            $manager = karyawan::where('jabatan', 'Koordinator Office')->first();
        } elseif ($divisi == 'Sales & Marketing') {
            $manager = karyawan::where('jabatan', 'SPV Sales')->first();
        } elseif ($divisi == 'Education') {
            $manager = karyawan::where('jabatan', 'Education Manager')->first();
        } elseif ($divisi == 'Direksi') {
            $manager = karyawan::where('id', $suratperjalanan->id_karyawan)->first();
        } else {
            $manager = karyawan::where('jabatan', 'GM')->first();
        }

        // $hrd = karyawan::where('jabatan', 'HRD')->first();
        // $office_manager = karyawan::where('jabatan', 'Office Manager')->first();
        $office_manager = karyawan::where('jabatan', 'Finance & Accounting')->where('status_aktif', '1')->latest()->first();
        $hrd = karyawan::where('jabatan', 'HRD')->where('status_aktif', '1')->latest()->first();

        return view('suratperjalanan.form', compact('suratperjalanan', 'manager', 'hrd', 'office_manager'));
    }

    /**
     * Menampilkan form untuk mengedit surat perjalanan.
     */
    public function edit($id)
    {
        abort_unless($this->canManageSpj(auth()->user()), 403, 'Anda tidak memiliki izin mengisi rate SPJ.');

        $suratperjalanan = SuratPerjalanan::findOrFail($id);
        $user = $suratperjalanan->id_karyawan;
        $karyawan = karyawan::findOrFail($user);
        return view('suratperjalanan.edit', compact('suratperjalanan', 'karyawan'));
    }

    public function editspj($id)
    {
        $suratperjalanan = SuratPerjalanan::findOrFail($id);
        $actor = auth()->user();
        $isOwnerPending = (int) $suratperjalanan->id_karyawan === (int) $actor->karyawan_id
            && (string) $suratperjalanan->approval_manager === '0';

        abort_unless($isOwnerPending || $this->canManageSpj($actor), 403, 'Anda tidak memiliki izin mengubah SPJ ini.');

        $user = $suratperjalanan->id_karyawan;
        $karyawan = karyawan::findOrFail($user);
        return view('suratperjalanan.editspj', compact('suratperjalanan', 'karyawan'));
    }

    public function update(Request $request, $id)
    {
        abort_unless($this->canManageSpj(auth()->user()), 403, 'Anda tidak memiliki izin memperbarui rate/approval SPJ.');

        $request->validate([
            'id_karyawan' => 'required|string|max:255',
            'approval_hrd' => 'required|string|max:255',
            'durasi' => 'required|string|max:255',
            'ratemakan' => 'nullable',
            'ratespj' => 'nullable',
            'ratetaksi' => 'nullable',
            'total' => 'required',
        ]);

        $suratPerjalanan = SuratPerjalanan::findOrFail($id);
        $updateData = $request->only([
            'id_karyawan',
            'approval_hrd',
            'durasi',
            'ratemakan',
            'ratespj',
            'ratetaksi',
            'total',
        ]);

        if ($suratPerjalanan->tipe === 'Domestik') {
            $updateData['approval_gm'] = '1';
            $updateData['approval_direksi'] = '1';
        }

        $suratPerjalanan->update($updateData);

        $karyawanPengaju = karyawan::findOrFail($suratPerjalanan->id_karyawan);
        $userPengaju = User::where('karyawan_id', $karyawanPengaju->id)->first();

        if ($userPengaju) {
            NotificationFacade::send($userPengaju, new ApprovalSPJNotification(
                $suratPerjalanan,
                '/suratperjalanan',
                $karyawanPengaju->nama_lengkap,
                $userPengaju->id,
                'Silakan Upload Bukti Transfer',
                false
            ));
        }

        return redirect()->route('suratperjalanan.index')
            ->with('success', 'Rate SPJ berhasil disimpan. Pengaju diminta upload bukti transfer.');
    }

    /**
     * Menghapus surat perjalanan dari database.
     */
    public function destroy($id)
    {
        $suratPerjalanan = SuratPerjalanan::findOrFail($id);
        $actor = auth()->user();
        $isPending = (string) $suratPerjalanan->approval_manager === '0';
        $isOwnerPending = (int) $suratPerjalanan->id_karyawan === (int) $actor->karyawan_id && $isPending;
        $isManagerPending = $this->canApproveSpjManager($actor) && $isPending;

        abort_unless(
            $isOwnerPending || $isManagerPending || $this->canManageSpj($actor),
            403,
            'Anda tidak memiliki izin untuk menghapus surat perjalanan ini.'
        );

        // Hapus tagihan/biaya supir secara massal (Batch Deletion) untuk performa lebih cepat
        $biayaDrivers = \App\Models\BiayaTransportasiDriver::where('id_pengajuan_spj', $id)->get();
        $filesToDelete = [];
        $idsToDelete = [];

        foreach ($biayaDrivers as $biaya) {
            if (!empty($biaya->bukti)) {
                $filesToDelete[] = $biaya->bukti;
            }
            $idsToDelete[] = $biaya->id;
        }

        // Hapus semua file sekaligus (melewati fungsi pengecekan I/O satu per satu)
        if (!empty($filesToDelete)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($filesToDelete);
        }

        // Hapus semua baris database dalam 1 kali eksekusi Query
        if (!empty($idsToDelete)) {
            \App\Models\BiayaTransportasiDriver::whereIn('id', $idsToDelete)->delete();
        }

        // Hapus data SPJ utama (Jurnal Akuntansi akan terhapus otomatis secara cascade di database)
        $suratPerjalanan->delete();

        return redirect()->route('suratperjalanan.index')->with('success', 'Surat perjalanan berhasil dihapus.');
    }

    public function approval(Request $request, $id)
    {
        $suratPerjalanan = SuratPerjalanan::findOrFail($id);
        $karyawan = karyawan::findOrFail($suratPerjalanan->id_karyawan);
        $actor = auth()->user();

        abort_if(
            (int) $suratPerjalanan->id_karyawan === (int) $actor->karyawan_id,
            403,
            'Anda tidak dapat menyetujui surat perjalanan milik sendiri.'
        );

        $jabatanAtasan = [
            'Education Manager', 'Office Manager', 'SPV Sales',
            'Koordinator ITSM', 'Koordinator Office',
        ];
        $pengajuAtasan = in_array($karyawan->jabatan, $jabatanAtasan, true);
        $dataToUpdate = [];

        if ($request->has('approval_manager')) {
            // SPJ manager/SPV/koordinator hanya boleh di-approve GM
            if ($pengajuAtasan) {
                abort_unless($actor->hasRole('GM'), 403, 'SPJ jabatan ini hanya dapat diapprove oleh GM.');
            } else {
                abort_unless($this->canApproveSpjManager($actor), 403, 'Anda tidak memiliki izin approval manager untuk SPJ ini.');
            }

            $dataToUpdate['approval_manager'] = $request->input('approval_manager');
            $dataToUpdate['approval_hrd'] = "1";

            // GM sebagai atasan langsung: tahap GM & Direksi ikut terpenuhi
            if ($pengajuAtasan && $request->input('approval_manager') == '1') {
                $dataToUpdate['approval_gm'] = "1";
                $dataToUpdate['approval_direksi'] = "1";
            }
        }
        if ($request->has('approval_gm')) {
            abort_unless($actor->hasRole('GM'), 403, 'Approval GM hanya dapat dilakukan oleh General Manager.');
            $dataToUpdate['approval_gm'] = $request->input('approval_gm');
            $dataToUpdate['approval_direksi'] = $request->input('approval_gm');
        }
        if ($request->has('approval_direksi') && !isset($dataToUpdate['approval_direksi'])) {
            abort_unless(
                $actor->hasAnyRole(['Direktur Utama', 'Direktur', 'GM']),
                403,
                'Approval Direksi hanya dapat dilakukan oleh Direksi/GM.'
            );
            $dataToUpdate['approval_direksi'] = $request->input('approval_direksi');
        }

        if (empty($dataToUpdate)) {
            abort(422, 'Parameter approval tidak valid.');
        }

        $suratPerjalanan->update($dataToUpdate);
        $users = [];

        if (isset($dataToUpdate['approval_manager']) && $dataToUpdate['approval_manager'] == '1') {
            $hrd = karyawan::where('jabatan', 'HRD')->where('status_aktif', '1')->latest()->first();
            if ($hrd) $users[] = $hrd->kode_karyawan;
        }
        if (isset($dataToUpdate['approval_hrd']) && $dataToUpdate['approval_hrd'] == '1') {
            if ($suratPerjalanan->tipe === 'Internasional') {
                $gm = karyawan::where('jabatan', 'GM')->first();
                if ($gm) $users[] = $gm->kode_karyawan;
            }
        }

        $users = User::whereHas('karyawan', function ($query) use ($users) {
            $query->whereIn('kode_karyawan', array_filter($users));
        })->get();

        foreach ($users as $user) {
            NotificationFacade::send($user, new ApprovalSPJNotification(
                $suratPerjalanan,
                '/suratperjalanan',
                $karyawan->nama_lengkap,
                $user->id,
                'Menunggu Approval',
                false
            ));
        }

        return redirect()->route('suratperjalanan.index')->with('success', 'Surat perjalanan berhasil disetujui.');
    }

    private function checkAndCreateJurnalOtomatis($suratPerjalanan)
    {
        $allApproved = $suratPerjalanan->approval_manager == 1
            && $suratPerjalanan->approval_hrd == 1
            && $suratPerjalanan->approval_direksi == 1
            && $suratPerjalanan->bukti_transfer; // bukti upload = final

        // Untuk internasional, GM juga harus approve
        if ($suratPerjalanan->tipe === 'Internasional') {
            $allApproved = $allApproved && $suratPerjalanan->approval_gm == 1;
        }

        if ($allApproved) {
            $jurnalController = new JurnalAkuntansiController();
            $result = $jurnalController->autoCreateJurnalSuratPerjalanan($suratPerjalanan->id);
            if ($result['success']) {
                Log::info("Jurnal otomatis dibuat untuk SPJ ID: {$suratPerjalanan->id}");
            } else {
                Log::warning("Gagal membuat jurnal otomatis untuk SPJ ID: {$suratPerjalanan->id} - {$result['message']}");
            }
        }
    }

    public function approveDireksi(Request $request, $id, $status)
    {
        $actor = auth()->user();
        abort_unless(
            $actor !== null && $actor->hasAnyRole(['Direktur Utama', 'Direktur', 'GM']),
            403,
            'Approval Direksi hanya dapat dilakukan oleh Direksi atau GM.'
        );
        abort_unless(in_array((string) $status, ['0', '1', '2'], true), 422, 'Status approval tidak valid.');

        $suratPerjalanan = SuratPerjalanan::findOrFail($id);

        $suratPerjalanan->update(['approval_direksi' => $status]);

        // $this->checkAndCreateJurnalOtomatis($suratPerjalanan);

        if ($request->has('notification_id')) {
            $notification = auth()->user()->notifications()->find($request->notification_id);

            if ($notification) {
                $notification->markAsRead();
            }
        }

        $karyawan = karyawan::findOrFail($suratPerjalanan->id_karyawan);
        $user = User::where('karyawan_id', $karyawan->id)->first();

        if ($user) {
            $action = $status == 1 ? 'Menyetujui SPJ' : 'Menolak SPJ';
            NotificationFacade::send($user, new ApprovalSPJNotification(
                $suratPerjalanan,
                '/suratperjalanan',
                $karyawan->nama_lengkap,
                $user->id,
                $action,
                false
            ));
        }

        $message = $status == 1 ? 'Surat perjalanan berhasil disetujui oleh Direksi.' : 'Surat perjalanan berhasil ditolak oleh Direksi.';
        return redirect()->route('suratperjalanan.index')->with('success', $message);
    }

    public function uploadBuktiTransfer(Request $request, $id)
    {
        $suratPerjalanan = SuratPerjalanan::findOrFail($id);

        if ($suratPerjalanan->id_karyawan != auth()->user()->karyawan_id) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk upload bukti transfer SPJ ini.');
        }

        if ($suratPerjalanan->tipe === 'Domestik') {
            if ($suratPerjalanan->approval_manager != '1' || $suratPerjalanan->approval_hrd != '1') {
                return redirect()->back()->with('error', 'Approval Manager & HRD belum lengkap.');
            }
        } else {
            if ($suratPerjalanan->approval_manager != '1' || $suratPerjalanan->approval_hrd != '1' || $suratPerjalanan->approval_gm != '1') {
                return redirect()->back()->with('error', 'Approval Manager, HRD, & GM belum lengkap.');
            }
        }
        
        $request->validate([
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'bukti_transfer.required' => 'Bukti transfer wajib diupload.',
            'bukti_transfer.mimes' => 'File harus berformat JPG, JPEG, PNG, atau PDF.',
            'bukti_transfer.max' => 'Ukuran file maksimal 5MB.',
        ]);

        if ($request->hasFile('bukti_transfer')) {
            $file = $request->file('bukti_transfer');

            if ($suratPerjalanan->bukti_transfer) {
                Storage::disk('public')->delete($suratPerjalanan->bukti_transfer);
            }

            $filename = time() . '_bukti_' . $suratPerjalanan->id . '_' . $file->getClientOriginalName();

            $path = $file->storeAs('bukti_transfer', $filename, 'public');

            $suratPerjalanan->update([
                'bukti_transfer' => $path,
            ]);
        }

        $this->checkAndCreateJurnalOtomatis($suratPerjalanan);

        // Notifikasi ke Finance (hanya untuk info bahwa SPJ selesai & jurnal terbentuk)
        $financeUser = karyawan::where('jabatan', 'Finance & Accounting')
            ->where('status_aktif', '1')
            ->latest()
            ->first();

        if ($financeUser) {
            $userFinance = User::where('karyawan_id', $financeUser->id)->first();
            if ($userFinance) {
                $karyawanPengaju = karyawan::findOrFail($suratPerjalanan->id_karyawan);
                NotificationFacade::send($userFinance, new ApprovalSPJNotification(
                    $suratPerjalanan,
                    '/suratperjalanan',
                    $karyawanPengaju->nama_lengkap,
                    $userFinance->id,
                    'SPJ Selesai - Jurnal Terbentuk',
                    false
                ));
            }
        }

        return redirect()->route('suratperjalanan.index')
            ->with('success', 'Bukti transfer berhasil diupload. SPJ selesai & jurnal otomatis terbentuk.');
    }
}
