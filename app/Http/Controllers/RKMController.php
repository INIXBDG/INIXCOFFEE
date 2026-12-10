<?php

namespace App\Http\Controllers;

use App\Exports\RKMExcelAdmsales;
use App\Models\AbsensiPDF;
use App\Models\comment;
use App\Models\eksam;
use App\Models\karyawan;
use App\Models\Materi;
use App\Models\Nilaifeedback;
use App\Models\Perusahaan;
use App\Models\Peserta;
use App\Models\souvenirinhouse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use App\Models\RKM;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Registrasi;
use App\Models\SertifikatPDF;
use App\Notifications\AssignkelasNotification;
use App\Notifications\rkmnewNotification;
use App\Notifications\RKMUpdateNotification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\RkmExport;
use App\Models\Peluang;
use App\Models\ChecklistKeperluan;
use App\Models\outstanding;
use App\Models\SubChecklistKeperluan;
use App\Models\trackingOutstanding;
// use Carbon\CarbonImmutable;
use Carbon\Carbon;

class RKMController extends Controller
{
    private const WEBINAR_COMPANIES = [479, 689];

    private function authorizeRkm(string $action, $event, $company): void
    {
        $user = auth()->user();
        abort_unless($user->can("$action RKM") || (
            $user->can("$action RKM Webinar") && $event === 'Webinar'
            && in_array((string) $company, array_map('strval', self::WEBINAR_COMPANIES), true)
        ), 403);
    }

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View RKM|View RKM Webinar', ['only' => ['index', 'show', 'getRKM']]);
        $this->middleware('permission:Create RKM|Create RKM Webinar', ['only' => ['create', 'store']]);
        $this->middleware('permission:Edit RKM|Edit RKM Webinar', ['only' => ['update', 'edit']]);
        $this->middleware('permission:Edit RKM', ['only' => ['editRKM']]);
        $this->middleware('permission:RegistrasiForm RKM', ['only' => ['createRegistForm', 'uploadRegistForm']]);
        $this->middleware('permission:Delete RKM|Delete RKM Webinar', ['only' => ['destroy']]);
    }
    public function index()
    {
        $dataMateri = Materi::get();
        return view('rkm.index', compact('dataMateri'));
    }

    public function excelDownload(Request $request)
    {
        $tahun = $request->input('tahun');
        $bulan = $request->input('bulan');

        $filename = 'rkm-' . $bulan . '-' . $tahun . '.xlsx';

        return Excel::download(new RkmExport($tahun, $bulan), $filename);
    }

    public function excelDownloadAdmSales(Request $request)
    {
        $tahun = $request->input('tahun');
        $bulan = $request->input('bulan');

        $month = (int) $bulan;
        $year  = (int) $tahun;

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate   = $startDate->copy()->endOfMonth();

        $data = DB::table('r_k_m_s as rkm')
            ->leftJoin('materis', 'rkm.materi_key', '=', 'materis.id')
            ->leftJoin('karyawans as sales', 'rkm.sales_key', '=', 'sales.kode_karyawan')
            ->leftJoin('karyawans as instruktur', 'rkm.instruktur_key', '=', 'instruktur.kode_karyawan')
            ->leftJoin('karyawans as instruktur2', 'rkm.instruktur_key2', '=', 'instruktur2.kode_karyawan')
            ->leftJoin('karyawans as asisten', 'rkm.asisten_key', '=', 'asisten.kode_karyawan')
            ->leftJoin('perusahaans', 'rkm.perusahaan_key', '=', 'perusahaans.id')
            ->whereBetween('rkm.tanggal_awal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->selectRaw("GROUP_CONCAT(DISTINCT rkm.id SEPARATOR ', ') AS id_all")
            ->selectRaw('materis.nama_materi')
            ->selectRaw('MIN(rkm.tanggal_awal) AS tanggal_awal')
            ->selectRaw('MAX(rkm.tanggal_akhir) AS tanggal_akhir')
            ->selectRaw('rkm.metode_kelas')
            ->selectRaw('rkm.event')
            ->selectRaw('rkm.ruang')
            ->selectRaw('SUM(rkm.pax) AS pax')
            ->selectRaw('rkm.exam')
            ->selectRaw('rkm.makanan')
            ->selectRaw('MAX(rkm.authorize) AS authorize')
            ->selectRaw('MIN(rkm.status) AS status')
            ->selectRaw('GROUP_CONCAT(DISTINCT perusahaans.nama_perusahaan ORDER BY perusahaans.nama_perusahaan SEPARATOR ", ") AS perusahaan_all')
            ->selectRaw('GROUP_CONCAT(DISTINCT sales.nama_lengkap ORDER BY sales.nama_lengkap SEPARATOR ", ") AS sales_all')
            // Instruktur, Instruktur 2, dan Asisten diambil dengan MAX() agar aman di GROUP BY
            ->selectRaw('MAX(instruktur.nama_lengkap) AS instruktur_nama')
            ->selectRaw('MAX(instruktur2.nama_lengkap) AS instruktur2_nama')
            ->selectRaw('MAX(asisten.nama_lengkap) AS asisten_nama')
            ->groupBy([
                'materis.nama_materi',
                'rkm.metode_kelas',
                'rkm.event',
                'rkm.ruang',
                'rkm.exam',
                'rkm.makanan'
            ])
            ->orderBy('tanggal_awal')
            ->get()
            ->map(fn($item) => (array) $item)
            ->toArray();

        $bulanFormatted = str_pad($bulan, 2, '0', STR_PAD_LEFT);
        $filename = "rkm-adm-sales-{$bulanFormatted}-{$tahun}.xlsx";

        return Excel::download(new RKMExcelAdmsales($data), $filename);
    }
    public function create(): View
    {
        $sales = karyawan::whereIn('jabatan', ['Sales', 'SPV Sales', 'Adm Sales', 'Tim Digital', 'Project Administrator & Business Support'])
            ->where('status_aktif', '1')
            ->get();

        $instruktur = karyawan::whereIn('jabatan', ['Instruktur', 'Education Manager'])
            ->where('status_aktif', '1')
            ->get();

        $materi = Materi::where('status', 'Aktif')->get();
        $webinarOnly = !auth()->user()->can('Create RKM');
        $perusahaan = Perusahaan::get();
        $perusahaanWebinar = DB::table('perusahaans')->whereIn('id', self::WEBINAR_COMPANIES)->whereNull('deleted_at')->orderBy('id')->get();
        $date = Carbon::now();
        $year = $date->year;
        return view('rkm.tambahrkm', compact('sales', 'materi', 'perusahaan', 'instruktur', 'year', 'webinarOnly', 'perusahaanWebinar'));
    }

    /**
     * store
     *
     * @param  mixed $request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        $this->authorizeRkm('Create', $request->event, $request->perusahaan_key);
        if ($request->event === 'Webinar') {
            $request->validate(['perusahaan_key' => 'required|exists:perusahaans,id|in:' . implode(',', self::WEBINAR_COMPANIES)]);
        }
        $hargaJualBersih = preg_replace('/[^\d]/', '', $request->harga_jual);
        $request->harga_jual = $hargaJualBersih;
        $request->merge([
            'harga_jual' => $hargaJualBersih,
        ]);
        $this->validate($request, [
            'sales_key' => 'required',
            'materi_key' => 'nullable',
            'perusahaan_key' => 'nullable',
            'harga_jual' => 'nullable',
            'pax' => 'nullable',
            'tanggal_awal' => 'nullable',
            'tanggal_akhir' => 'nullable',
            'metode_kelas' => 'nullable',
            'event' => 'nullable',
            'exam' => 'nullable',
            'authorize' => 'nullable',
            'status' => 'nullable',
            'registrasi_form' => 'nullable',
        ]);
        $tanggal_rkm = explode('-', $request->tanggal_awal);
        $tahun = $tanggal_rkm[0];
        $bulan = str_pad($tanggal_rkm[1], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $hari = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $perusahaan = Perusahaan::where('id', $request->perusahaan_key)->first();
        $materi = Materi::where('id', $request->materi_key)->first();
        $kelas = $request->metode_kelas;
        if ($kelas == 'Inhouse Bandung') {
            $kelas = 'inhb';
        } else if ($kelas == 'Inhouse Luar Bandung') {
            $kelas = 'inhlb';
        } else if ($kelas == 'Offline') {
            $kelas = 'off';
        } else {
            $kelas = 'vir';
        }
        $data = [
            'nama_materi' => $materi->nama_materi,
            'nama_perusahaan' => $perusahaan->nama_perusahaan,
        ];
        $file = $request->event === 'Webinar' ? null : $request->file('registrasi_form');
        $path = null;
        if ($file) {
            $extension = $file->getClientOriginalExtension();

            // Set path dan nama file berdasarkan jenis file
            $filename = 'registrasiform_' . $materi->nama_materi . '_' . $perusahaan->nama_perusahaan . '_' . $request->tanggal_awal . '_' . $request->tanggal_akhir . '.' . $extension;

            // Tentukan direktori penyimpanan dan lakukan pengecekan jenis file
            $directory = 'registrasiform';
            if (in_array(strtolower($extension), ['pdf', 'jpg', 'jpeg', 'png'])) {
                $path = $file->storeAs($directory, $filename, 'public');
            }
            // Jika perlu melanjutkan proses lebih lanjut, letakkan di sini.
        }

        // Proses selanjutnya jika ada


        $exam = $request->exam ? '1' : '0';
        $authorize = $request->authorize ? '1' : '0';

        function countDaysPerMonth($tanggalAwal, $tanggalAkhir)
        {
            $startDate = Carbon::parse($tanggalAwal);
            $endDate = Carbon::parse($tanggalAkhir);

            $monthDays = []; // Initialize an array to store day counts per month

            // Iterate through each day in the range
            while ($startDate->lte($endDate)) {
                $month = $startDate->format('Y-m'); // Get year and month (e.g., '2024-10')

                // Initialize the month key if not set
                if (!isset($monthDays[$month])) {
                    $monthDays[$month] = 0;
                }

                // Increment the day count for the current month
                $monthDays[$month]++;

                // Move to the next day
                $startDate->addDay();
            }

            return $monthDays;
        }
        $monthQuarter = countDaysPerMonth($request->tanggal_awal, $request->tanggal_akhir);
        $months = array_keys($monthQuarter);
        $days = array_values($monthQuarter);

        // Determine which month to use based on the day count
        if ($days[0] >= ($days[1] ?? 0)) {
            $bulanBaru = $months[0] ?? null; // Use the first month if it's the only one or has more/equal days
        } else {
            $bulanBaru = $months[1] ?? null; // Use the second month if it has more days
        }
        $carbonBulan = $bulanBaru ? Carbon::parse($bulanBaru . '-01') : null;
        $bulanIndo = $carbonBulan ? $carbonBulan->translatedFormat('F') : null;

        // Determine the quarter based on the month
        if ($carbonBulan) {
            $monthNumber = $carbonBulan->month; // Get the month as a number

            // Map the month to its respective quarter
            if ($monthNumber >= 1 && $monthNumber <= 3) {
                $quartal = 'Q1';
            } elseif ($monthNumber >= 4 && $monthNumber <= 6) {
                $quartal = 'Q2';
            } elseif ($monthNumber >= 7 && $monthNumber <= 9) {
                $quartal = 'Q3';
            } else {
                $quartal = 'Q4';
            }
        } else {
            $quartal = null; // Set to null if no month is available
        }
        $date = Carbon::now();
        $year = $date->year;
        RKM::create([
            'sales_key' => $request->sales_key,
            'materi_key' => $request->materi_key,
            'perusahaan_key' => $request->perusahaan_key,
            'harga_jual' => $request->harga_jual,
            'pax' => $request->pax,
            'tanggal_awal' => $request->tanggal_awal,
            'tanggal_akhir' => $request->tanggal_akhir,
            'metode_kelas' => $request->metode_kelas,
            'event' => $request->event,
            'exam' => $exam,
            'authorize' => $authorize,
            'status' => $request->status,
            'quartal' => $quartal,
            'tahun' => $request->tahun,
            'bulan' => $bulanIndo,
            'isi_pax' => $request->pax,
            'registrasi_form' => $path,
        ]);
        $Offman = karyawan::where('jabatan', 'Office Manager')->first();
        $kooroff = karyawan::where('jabatan', 'Koordinator Office')->first();
        $Eduman = karyawan::where('jabatan', 'Education Manager')->first();
        $SPVSales = karyawan::where('jabatan', 'SPV Sales')->first();
        $GM = karyawan::where('jabatan', 'GM')->first();
        // Mengambil pengguna yang terlibat
        $users = array_map(function ($user) {
            return $user === '-' ? null : $user;
        }, [
            $request->sales_key,
            $Eduman->kode_karyawan,
            $Offman->kode_karyawan,
            $kooroff->kode_karyawan,
            $SPVSales->kode_karyawan,
            $GM->kode_karyawan,
        ]);

        $users = User::whereHas('karyawan', function ($query) use ($users) {
            $query->whereIn('kode_karyawan', array_filter($users));
        })->get();


        $path = '/rkm/' . $request->materi_key . 'ixb' . $hari . 'ie' . $tahun . 'ie' . $bulan . 'ixb' . $kelas;
        foreach ($users as $user) {
            $receiverId = $user->id;
            NotificationFacade::send($user, new rkmnewNotification($data, $path, $receiverId));
        }


        return redirect()->route('rkm.index')->with(['success' => 'Data Berhasil Disimpan!']);
    }
    /**
     * show
     *
     * @param  mixed $id
     * @return View
     */
    public function show(string $id)
    {
        $array = explode('ixb', $id);
        $materi_key = $array[0];
        $bulans = $array[1];
        $kelas = $array[2];
        $tanggal_rkm = explode('ie', $bulans);
        $tahun = $tanggal_rkm[1];
        $bulan = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $hari = str_pad($tanggal_rkm[0], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $tanggal_awal = $tahun . '-' . $bulan . '-' . $hari;
        $tanggal_mulai = Carbon::parse($tanggal_awal);
        $endOfWeek = $tanggal_mulai->copy()->addDays(2);
        $tanggal_akhir = $endOfWeek->format('Y-m-d');
        $params = $id;

        // Menyesuaikan nilai $kelas berdasarkan kode
        if ($kelas == 'inhb') {
            $kelas = 'Inhouse Bandung';
        } else if ($kelas == 'inhlb') {
            $kelas = 'Inhouse Luar Bandung';
        } else if ($kelas == 'off') {
            $kelas = 'Offline';
        } else if ($kelas == 'vir') {
            $kelas = 'Virtual';
        } else if($kelas = 'exam'){
            $kelas = 'Exam Only';
        } else {
            return 404;
        }
        
        // Query RKM
        $rkm = RKM::with(['sales', 'materi', 'instruktur', 'perusahaan', 'instruktur2', 'asisten', 'rekomendasilanjutan', 'peluang'])
            ->where('materi_key', $materi_key)
            ->where('metode_kelas', $kelas)
            ->whereBetween('tanggal_awal', [$tanggal_awal, $tanggal_akhir])
            ->when(!auth()->user()->can('View RKM'), function ($query) {
                $query->where('event', 'Webinar')->whereIn('perusahaan_key', self::WEBINAR_COMPANIES);
            })
            ->whereDoesntHave('peluang', function ($query) {
                $query->where('tentatif', 1);
            })
            ->get();

        if ($rkm->isEmpty()) {
            return back()->with('error', 'RKM ini telah dipindahkan atau dihapus.');
        }

        // Ambil data pertama dari RKM
        $ids = $rkm->firstOrFail();

        // Inisialisasi comments dan souvenir
        $comments = collect();
        $souvenir = null;

        foreach ($rkm as $data) {
            // Gabung comments (kode lama)
            $comments = $comments->merge($data->comments);

            // Ambil souvenir (kode lama)
            if (!$souvenir) {
                $souvenir = souvenirinhouse::where('id_rkm', $data->id)->first();
            }

            // --- PROSES PEMANGGILAN MATERI REKOMENDASI ---
            if ($data->rekomendasilanjutan && $data->rekomendasilanjutan->id_materi) {
                // 1. Pecah string menjadi array awal
                $raw_ids = explode(',', $data->rekomendasilanjutan->id_materi);
                $materi_ids = [];

                // 2. Loop (Foreach) untuk membersihkan ID (trim spasi)
                foreach ($raw_ids as $id) {
                    $clean_id = trim($id); // Hapus spasi depan/belakang
                    if (!empty($clean_id)) {
                        $materi_ids[] = $clean_id;
                    }
                }

                // 3. Ambil data materi sekaligus (Query whereIn lebih efisien daripada query di dalam loop)
                $data->rekomendasilanjutan->list_materi_lanjutan = Materi::whereIn('id', $materi_ids)->get();
                // dd($materi_ids, $data->rekomendasilanjutan->list_materi_lanjutan);
            } else {
                // Jika tidak ada data, set koleksi kosong
                if ($data->rekomendasilanjutan) {
                    $data->rekomendasilanjutan->list_materi_lanjutan = collect([]);
                }
            }
        }

        // return $rkm;

        return view('rkm.show', compact('rkm', 'comments', 'ids', 'params', 'materi_key', 'souvenir'));
    }

    public function edit(string $id)
    {
        $post = RKM::with(['sales', 'materi', 'instruktur', 'perusahaan'])->findOrFail($id);
        $this->authorizeRkm('Edit', $post->event, $post->perusahaan_key);
        $sales = karyawan::whereIn('jabatan', ['Sales', 'SPV Sales', 'Adm Sales', 'Tim Digital'])
            ->where('status_aktif', '1')
            ->get();

        $instruktur = karyawan::whereIn('jabatan', ['Instruktur', 'Education Manager'])
            ->where('status_aktif', '1')
            ->get();
        $materi = Materi::get();
        $perusahaan = Perusahaan::get();
        $perusahaanWebinar = DB::table('perusahaans')->whereIn('id', self::WEBINAR_COMPANIES)->whereNull('deleted_at')->orderBy('id')->get();
        return view('rkm.edit', compact('post', 'sales', 'materi', 'perusahaan', 'instruktur', 'perusahaanWebinar'));
    }
    /**
     * edit
     *
     * @param  mixed $id
     * @return View
     */
    public function editRKM(): View
    {
        //get post by ID
        $rkm = RKM::with('materi')->get();
        $sales = karyawan::where('jabatan', 'sales')->get();
        $instruktur = karyawan::whereIn('jabatan', ['Instruktur', 'Education Manager'])->get();
        $materi = Materi::get();
        $perusahaan = Perusahaan::get();

        //render view with post

        return view('rkm.edit', compact('rkm', 'sales', 'materi', 'perusahaan', 'instruktur'));
    }
    public function editInstruktur($id)
    {
        // return $id;
        $karyawan = karyawan::whereIn('jabatan', ['Instruktur', 'Education Manager', 'Outsource'])
            ->where('status_aktif', '1')
            ->where('kode_karyawan', '!=', null)
            ->get();
        $array = explode('ixb', $id);
        $materi_key = $array[0];
        $bulans = $array[1];
        $tanggal_rkm = explode('ie', $bulans);
        $tahun = $tanggal_rkm[1];
        $bulan = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $hari = str_pad($tanggal_rkm[0], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $tanggal_awal = $tahun . '-' . $bulan . '-' . $hari;
        $metode_kelas = $array[2];
        if ($metode_kelas == 'inhb') {
            $metode_kelas = 'Inhouse Bandung';
        } else if ($metode_kelas == 'inhlb') {
            $metode_kelas = 'Inhouse Luar Bandung';
        } else if ($metode_kelas == 'off') {
            $metode_kelas = 'Offline';
        } else {
            $metode_kelas = 'Virtual';
        }
        // return $metode_kelas;
        $params = $id;
        $rkm = RKM::with(['sales', 'materi', 'instruktur', 'perusahaan', 'instruktur2', 'asisten'])
            ->where('metode_kelas', $metode_kelas)
            ->where('materi_key', $materi_key)
            ->where('tanggal_awal', $tanggal_awal)
            ->firstOrFail();
        // return $rkm;

        return view('rkm.editinstruktur', compact('rkm', 'karyawan'));
    }
    public function updateInstruktur(Request $request)
    {
        // dd($request->all());
        $validatedData = $this->validate($request, [
            'instruktur_key' => 'nullable',
            'instruktur_key2' => 'nullable',
            'asisten_key' => 'nullable',
            'ruang' => 'nullable',
        ]);
        $test = $rkm = RKM::findOrFail($request->id_rkm);
        $metode_kelas = $test->metode_kelas;
        $materiKey = $request->materi_key;
        $tanggalAwal = $request->tanggal_awal;
        $tanggal_mulai = Carbon::parse($tanggalAwal);
        $endOfWeek = $tanggal_mulai->copy()->addWeek();
        $ids = RKM::with(['sales', 'materi', 'instruktur', 'perusahaan'])
            ->where('materi_key', $materiKey)
            ->whereBetween('tanggal_awal', [$tanggalAwal, $endOfWeek])
            // ->where('tanggal_awal', $tanggalAwal)
            ->where('metode_kelas', $metode_kelas)
            ->get();
        // return $ids;
        // $ids = $request->ids;

        foreach ($ids as $rkms) {

            $rkm = RKM::findOrFail($rkms->id);
            $rkm->update($validatedData);
            $tanggal_rkm = explode('-', $rkm->tanggal_awal);
            $tahun = $tanggal_rkm[0];
            $bulan = str_pad($tanggal_rkm[1], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
            $hari = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
            $perusahaan = Perusahaan::where('id', $rkm->perusahaan_key)->first();
            $materi = Materi::where('id', $rkm->materi_key)->first();
            $kelas = $rkm->metode_kelas;
            if ($kelas == 'Inhouse Bandung') {
                $kelas = 'inhb';
            } else if ($kelas == 'Inhouse Luar Bandung') {
                $kelas = 'inhlb';
            } else if ($kelas == 'Offline') {
                $kelas = 'off';
            } else {
                $kelas = 'vir';
            }
            $data = [
                'nama_materi' => $materi->nama_materi,
                'nama_perusahaan' => $perusahaan->nama_perusahaan,
            ];
            // Menentukan peran berdasarkan pengguna
            $roles = [
                $rkm->instruktur_key => 'Instruktur',
                $rkm->instruktur_key2 => 'Instruktur #2',
                $rkm->asisten_key => 'Asisten',
            ];

            // Mengambil pengguna yang terlibat dan peran mereka
            $users = [];
            foreach ($roles as $key => $role) {
                if ($key !== '-') {
                    $user = User::whereHas('karyawan', function ($query) use ($key) {
                        $query->where('kode_karyawan', $key);
                    })->first();

                    if ($user) {
                        $users[] = ['user' => $user, 'role' => $role];
                    }
                }
            }

            $path = '/rkm/' . $rkm->materi_key . 'ixb' . $hari . 'ie' . $tahun . 'ie' . $bulan . 'ixb' . $kelas;

            foreach ($users as $userInfo) {
                $user = $userInfo['user'];
                $role = $userInfo['role'];

                $data['role'] = $role;
                $receiverId = $user->id;
                // Mengirimkan notifikasi
                NotificationFacade::send($user, new AssignkelasNotification($data, $path, $receiverId));
            }
        }
        return redirect()->route('rkm.index')->with(['success' => 'Data Berhasil Diubah!']);
    }
    /**
     * update
     *
     * @param  mixed $request
     * @param  mixed $id
     * @return RedirectResponse
     */
    public function update(Request $request, $id)
    {
        // Validate form
        $hargaJualBersih = preg_replace('/[^\d]/', '', $request->harga_jual);
        $request->harga_jual = $hargaJualBersih;
        $this->validate($request, [
            'sales_key' => 'required',
            'materi_key' => 'nullable',
            'harga_jual' => 'nullable',
            'pax' => 'nullable',
            'tanggal_awal' => 'nullable',
            'tanggal_akhir' => 'nullable',
            'metode_kelas' => 'nullable',
            'event' => 'nullable',
            'exam' => 'nullable',
            'authorize' => 'nullable',
            'status' => 'nullable',
            'registrasi_form' => 'nullable',
        ]);

        $post = RKM::findOrFail($id);
        $this->authorizeRkm('Edit', $post->event, $post->perusahaan_key);
        $isWebinar = $request->event === 'Webinar';
        if ($isWebinar) {
            $request->validate(['perusahaan_key' => 'required|exists:perusahaans,id|in:' . implode(',', self::WEBINAR_COMPANIES)]);
        } else {
            $request->merge(['perusahaan_key' => $post->perusahaan_key]);
        }
        $this->authorizeRkm('Edit', $request->event, $request->perusahaan_key);
        if (!$isWebinar && $request->status == '0') {
            if ($request->hasFile('registrasi_form')) {
                $file = $request->file('registrasi_form');

                $extension = $file->getClientOriginalExtension();

                $filename = 'registrasiform_' .
                    $post->materi->nama_materi . '_' .
                    $post->perusahaan->nama_perusahaan . '_' .
                    $post->tanggal_awal . '_' .
                    $post->tanggal_akhir . '.' .
                    $extension;

                // Direktori penyimpanan
                $directory = 'registrasiform';

                if (in_array(strtolower($extension), ['pdf', 'jpg', 'jpeg', 'png'])) {
                    $path = $file->storeAs($directory, $filename, 'public');

                    $post->registrasi_form = $path;
                    $post->save();
                } else {
                    return back()->with('error', 'Format file tidak didukung. Harap unggah file dengan format PDF, JPG, JPEG, atau PNG.');
                }
            }
            // Jika tidak ada file dan belum pernah upload sebelumnya

        } else if (!$isWebinar && !$post->registrasi_form && $request->status == '0') {
            return back()->with('error', 'Harap isi terlebih dahulu registrasi form sebelum kelas dimerahkan.');
        }

        $exam = $request->exam ? '1' : '0';
        $authorize = $request->authorize ? '1' : '0';

        function countDaysPerMonthUpdate($tanggalAwal, $tanggalAkhir)
        {
            $startDate = Carbon::parse($tanggalAwal);
            $endDate = Carbon::parse($tanggalAkhir);

            $monthDays = []; // Initialize an array to store day counts per month

            // Iterate through each day in the range
            while ($startDate->lte($endDate)) {
                $month = $startDate->format('Y-m'); // Get year and month (e.g., '2024-10')

                // Initialize the month key if not set
                if (!isset($monthDays[$month])) {
                    $monthDays[$month] = 0;
                }

                // Increment the day count for the current month
                $monthDays[$month]++;

                $startDate->addDay();
            }

            return $monthDays;
        }

        if (!$request->quarter) {
            $monthQuarter = countDaysPerMonthUpdate($request->tanggal_awal, $request->tanggal_akhir);
            $months = array_keys($monthQuarter);
            $days = array_values($monthQuarter);

            // Determine which month to use based on the day count
            $bulanBaru = ($days[0] >= ($days[1] ?? 0)) ? ($months[0] ?? null) : ($months[1] ?? null);
            $carbonBulan = $bulanBaru ? Carbon::parse($bulanBaru . '-01') : null;
            $bulanIndo = $carbonBulan ? $carbonBulan->translatedFormat('F') : null;

            // Determine the quarter based on the month
            $quarter = null;
            if ($carbonBulan) {
                $monthNumber = $carbonBulan->month;
                if ($monthNumber >= 1 && $monthNumber <= 3) {
                    $quarter = 'Q1';
                } elseif ($monthNumber >= 4 && $monthNumber <= 6) {
                    $quarter = 'Q2';
                } elseif ($monthNumber >= 7 && $monthNumber <= 9) {
                    $quarter = 'Q3';
                } else {
                    $quarter = 'Q4';
                }
            }
        } else {
            $monthQuarter = countDaysPerMonthUpdate($request->tanggal_awal, $request->tanggal_akhir);
            $months = array_keys($monthQuarter);
            $days = array_values($monthQuarter);

            // Determine which month to use based on the day count
            $bulanBaru = ($days[0] >= ($days[1] ?? 0)) ? ($months[0] ?? null) : ($months[1] ?? null);
            $carbonBulan = $bulanBaru ? Carbon::parse($bulanBaru . '-01') : null;
            $bulanIndo = $carbonBulan ? $carbonBulan->translatedFormat('F') : null;
            $quarter = $request->quarter; // Use the request's quarter if provided
        }
        $date = Carbon::now();
        $year = $date->year;
        $oldData = $post->getOriginal();

        $post->update([
            'sales_key' => $request->sales_key,
            'materi_key' => $request->materi_key,
            'perusahaan_key' => $request->perusahaan_key,
            'harga_jual' => $request->harga_jual,
            'pax' => $request->pax,
            'isi_pax' => $request->pax,
            'tanggal_awal' => $request->tanggal_awal,
            'tanggal_akhir' => $request->tanggal_akhir,
            'metode_kelas' => $request->metode_kelas,
            'event' => $request->event,
            'quartal' => $quarter,
            'tahun' => $year,
            'bulan' => $bulanIndo,
            'exam' => $exam,
            'authorize' => $authorize,
            'status' => $request->status,
        ]);

        $changes = collect($post->getChanges())
            ->except(['isi_pax'])
            ->toArray();

        // $HRD = karyawan::where('jabatan', 'HRD')->first() ?? '-';
        $kooroff = karyawan::where('jabatan', 'Koordinator Office')->first() ?? '-';
        $users = array_map(function ($user) {
            return $user === '-' ? null : $user;
        }, [
            // $HRD->kode_karyawan,
            $kooroff->kode_karyawan,
        ]);

        $users = User::whereHas('karyawan', callback: function ($query) use ($users) {
            $query->whereIn('kode_karyawan', array_filter($users));
        })->get();

        $tanggal_rkm = explode('-', $request->tanggal_awal);
        $tahun = $tanggal_rkm[0];
        $bulan = str_pad($tanggal_rkm[1], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $hari = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $perusahaan = Perusahaan::where('id', $request->perusahaan_key)->first();
        $materi = Materi::where('id', $request->materi_key)->first();
        $kelas = $request->metode_kelas;
        if ($kelas == 'Inhouse Bandung') {
            $kelas = 'inhb';
        } else if ($kelas == 'Inhouse Luar Bandung') {
            $kelas = 'inhlb';
        } else if ($kelas == 'Offline') {
            $kelas = 'off';
        } else {
            $kelas = 'vir';
        }

        $perubahan = [];
        foreach ($changes as $field => $newValue) {
            if ($field === 'updated_at')
                continue;
            $perubahan[$field] = [
                'old' => $oldData[$field] ?? null,
                'new' => $newValue,
            ];
        }


        $data = [
            'nama_materi' => $materi->nama_materi,
            'nama_perusahaan' => $perusahaan->nama_perusahaan,
            'perubahan' => $perubahan,
            'user_update' => auth()->user()->username,
        ];

        $bersangkutan = RKM::findOrFail($id);

        $Offman = karyawan::where('jabatan', 'Office Manager')->first();
        $kooroff = karyawan::where('jabatan', 'Koordinator Office')->first();
        $Eduman = karyawan::where('jabatan', 'Education Manager')->first();
        $SPVSales = karyawan::where('jabatan', 'SPV Sales')->first();
        $GM = karyawan::where('jabatan', 'GM')->first();
        $cs_codes = karyawan::where('jabatan', 'Customer Care')->latest()->get();
        $ah_codes = karyawan::where('jabatan', 'Admin Holding')->latest()->get();
        $ts_codes = karyawan::where('jabatan', 'Technical Support')->latest()->get();

        $CS = $cs_codes->pluck('kode_karyawan')->filter()->all();
        $AH = $ah_codes->pluck('kode_karyawan')->filter()->all();
        $TS = $ts_codes->pluck('kode_karyawan')->filter()->all();

        $sales = karyawan::where('kode_karyawan', $bersangkutan->sales_key)->first();
        $instrukturs = karyawan::whereIn('kode_karyawan', [
            $bersangkutan->instruktur_key,
            $bersangkutan->instruktur_key2,
            $bersangkutan->asisten_key
        ])->get();

        // Array untuk single users (yang pakai mapping)
        $singleUsers = array_map(function ($user) {
            return $user === '-' ? null : $user;
        }, [
            $request->sales_key,
            $Eduman->kode_karyawan ?? null,
            $Offman->kode_karyawan ?? null,
            $kooroff->kode_karyawan ?? null,
            $SPVSales->kode_karyawan ?? null,
            $GM->kode_karyawan ?? null,
            $sales->kode_karyawan ?? null,
        ]);

        $instrukturKeys = $instrukturs->pluck('kode_karyawan')->toArray();

        // Gabungkan single users dengan array CS, AH, TS
        $usersFlat = collect($singleUsers)
            ->merge($CS)  // Tambahkan semua Customer Care
            ->merge($AH)  // Tambahkan semua Admin Holding
            ->merge($TS)  // Tambahkan semua Technical Support
            ->filter()    // Hapus nilai kosong/null
            ->unique()    // Hapus duplikat
            ->values()    // Reset index
            ->all();      // Konversi ke PHP array

        // Query users
        $users = User::whereHas('karyawan', function ($query) use ($usersFlat) {
            $query->whereIn('kode_karyawan', $usersFlat);
        })->get();

        $path = '/rkm/' . $request->materi_key . 'ixb' . $hari . 'ie' . $tahun . 'ie' . $bulan . 'ixb' . $kelas;

        foreach ($users as $user) {
            $receiverId = $user->id;
            NotificationFacade::send($user, new RKMUpdateNotification($data, $path, $receiverId));
        }

        return redirect()->route('rkm.index')->with(['success' => 'Data Berhasil Diubah!']);
    }
    /**
     * destroy
     *
     * @param  mixed $post
     * @return void
     */
    public function destroy($id): RedirectResponse
    {
        // dd($id);
        $post = RKM::findOrFail($id);
        $this->authorizeRkm('Delete', $post->event, $post->perusahaan_key);
        $registrasi = Registrasi::where('id_rkm', $id);
        $feedback = Nilaifeedback::where('id_rkm', $id);
        $exam = eksam::where('id_rkm', $id);
        $comment = comment::where('rkm_key', $id);
        $peluang = Peluang::Where('id_rkm', $id);

        // Storage::delete('public/npwp/'. $post->foto_npwp);


        $post->deleted_by = auth()->user()->karyawan->kode_karyawan;
        $post->save();

        $peluang->delete();
        $post->delete();
        $registrasi->delete();
        $feedback->delete();
        // $exam->delete();
        $comment->delete();

        return redirect()->route('rkm.index')->with(['success' => 'Data Berhasil Dihapus!']);
    }
    
    public function absensiPeserta(string $id)
    {
        $rkm = RKM::with('perusahaan', 'materi', 'registrasi.peserta', 'instruktur')->findOrFail($id);

        // Calculate the number of registrations
        $jumlahRegistrasi = $rkm->registrasi->count();

        // Check if the number of registrations is less than the pax value
        if ($jumlahRegistrasi < $rkm->pax) {
            return back()->withErrors($jumlahRegistrasi . ' dari ' . $rkm->pax . ' peserta belum mendaftar');
        }

        // If the number of registrations matches the pax value, return the view
        return view('rkm.absensi', compact('rkm'));
    }
    public function createRegistForm($id)
    {
        $rkm = RKM::findOrFail($id);
        return view('rkm.registform', compact('rkm'));
    }

    public function uploadRegistForm(Request $request, $id)
    {
        $post = RKM::with('materi', 'perusahaan')->findOrFail($id);

        if ($request->hasFile('registrasi_form')) {
            $file = $request->file('registrasi_form');
            $extension = strtolower($file->getClientOriginalExtension());

            // Sanitize all dynamic parts of the filename!
            function sanitizeFileName($str)
            {
                // Remove invisible characters and replace invalid ones with underscores.
                return preg_replace('/[^\w\d\-_.]+/u', '_', trim($str));
            }

            $nama_materi = sanitizeFileName($post->materi->nama_materi ?? 'materi');
            $nama_perusahaan = sanitizeFileName($post->perusahaan->nama_perusahaan ?? 'perusahaan');
            $tanggal_awal = sanitizeFileName($post->tanggal_awal ?? date('Y-m-d'));
            $tanggal_akhir = sanitizeFileName($post->tanggal_akhir ?? date('Y-m-d'));

            // Compose safe filename.
            $filename =
                "registrasiform_" .
                "{$nama_materi}_" .
                "{$nama_perusahaan}_" .
                "{$tanggal_awal}_" .
                "{$tanggal_akhir}.{$extension}";

            if ($extension === 'pdf') {
                // Store the sanitized filename.
                $path = $file->storeAs('registrasiform', $filename, 'public');

                // Update DB record.
                $post->update([
                    'registrasi_form' => $path,
                ]);

                return redirect()->route('rkm.index')->with(['success' => 'Data Berhasil Disimpan']);
            } else {
                return redirect()->back()->withErrors(['registrasi_form' => 'Hanya file PDF yang diperbolehkan.']);
            }
        }

        return redirect()->back()->withErrors(['registrasi_form' => 'Tidak ada file yang diunggah.']);
    }


    public function cekregisform($id)
    {
        $path = storage_path('app/public/registrasiform/' . $id);
        return response()->file($path);
    }

    public function uploadAbsensi(string $id)
    {
        $array = explode('ixb', $id);
        $materi_key = $array[0];
        $bulans = $array[1];
        $kelas = $array[2];
        $tanggal_rkm = explode('ie', $bulans);
        $tahun = $tanggal_rkm[1];
        $bulan = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $hari = str_pad($tanggal_rkm[0], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $tanggal_awal = $tahun . '-' . $bulan . '-' . $hari;
        $tanggal_mulai = Carbon::parse($tanggal_awal);
        $endOfWeek = $tanggal_mulai->copy()->addDays(2);
        $tanggal_akhir = $endOfWeek->format('Y-m-d');
        $params = $id;



        // Menyesuaikan nilai $kelas berdasarkan kode
        if ($kelas == 'inhb') {
            $kelas = 'Inhouse Bandung';
        } else if ($kelas == 'inhlb') {
            $kelas = 'Inhouse Luar Bandung';
        } else if ($kelas == 'off') {
            $kelas = 'Offline';
        } else if ($kelas == 'vir') {
            $kelas = 'Virtual';
        } else {
            return 404;
        }

        // Query RKM
        $rkm = RKM::with(['sales', 'materi', 'instruktur', 'perusahaan', 'instruktur2', 'asisten', 'peluang'])
            ->where('materi_key', $materi_key)
            ->where('metode_kelas', $kelas)
            ->whereBetween('tanggal_awal', [$tanggal_awal, $tanggal_akhir])
            ->where('status', '0')
            ->where(function ($query) {
                $query->whereHas('peluang', function ($query) {
                    $query->where('tahap', 'merah');
                });
            })
            ->firstOrFail(); // ✅ sudah jaminan dapat data

        $comments = $rkm->comments;
        $souvenir = souvenirinhouse::where('id_rkm', $rkm->id)->first();
        $pdf = AbsensiPDF::where('id_rkm', $rkm->id)->first();

        return view("rkm.uploadabsensi", compact('rkm', 'comments', 'params', 'materi_key', 'souvenir', 'pdf'));
    }

    public function storeAbsensi(Request $request)
    {
        $request->validate([
            'absensi' => 'required|file|mimes:pdf|max:10240',
        ]);

        $file = $request->file('absensi');
        $fileName = 'absensi_rkm_' . $request->id_rkm . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('public/absensi', $fileName);

        $existingPdf = AbsensiPDF::where('id_rkm', $request->id_rkm)->first();

        if ($existingPdf) {
            if (Storage::exists($existingPdf->pdf_path)) {
                Storage::delete($existingPdf->pdf_path);
            }

            $existingPdf->pdf_path = $path;
            $existingPdf->pdf_name = $fileName;
            $existingPdf->save();
        } else {
            $pdf = new AbsensiPDF();
            $pdf->id_rkm = $request->id_rkm;
            $pdf->pdf_path = $path;
            $pdf->pdf_name = $fileName;
            $pdf->save();
        }

        return back()->with('success', 'Absensi berhasil diupload.');
    }

    public function deleteAbsensi(Request $request)
    {
        $pdfId = $request->input('pdf_id');
        $pdf = AbsensiPDF::where('id', $pdfId)->first();

        if ($pdf) {
            if (Storage::exists($pdf->pdf_path)) {
                Storage::delete($pdf->pdf_path);
            }

            $pdf->delete();

            return back()->with('success', 'PDF absensi berhasil dihapus.');
        }

        return back()->with('error', 'PDF absensi tidak ditemukan.');
    }


    public function uploadSertifikat(string $id)
    {
        $rkm = RKM::with('perusahaan', 'materi', 'registrasi.peserta.perusahaan', 'instruktur', 'sertifikatPDF')->findOrFail($id);
        // dd($rkm->toArray());

        $jumlahRegistrasi = $rkm->registrasi->count();

        if ($jumlahRegistrasi < $rkm->pax) {
            return back()->withErrors($jumlahRegistrasi . ' dari ' . $rkm->pax . ' peserta belum mendaftar');
        }

        return view("rkm.uploadsertifikat", compact('rkm'));
    }

    public function uploadNoResi(Request $request, string $id)
    {
        $request->validate([
            'no_resi' => 'required|string|max:255',
        ]);

        $outstanding = outstanding::where('id_rkm', $id)->first();

        if (!$outstanding) {
            return response()->json(['success' => false, 'message' => 'Data outstanding tidak ditemukan'], 404);
        }

        trackingOutstanding::updateOrCreate(
            ['id_outstanding' => $outstanding->id],
            [
                'status_resi' => $request->no_resi, 
                'no_resi' => '1'            
            ]
        );

        return response()->json(['success' => true, 'message' => 'No resi berhasil disimpan']);
    }

    public function storeSertifikat(Request $request)
    {
        $request->validate([
            'sertifikat.*' => 'required|file|mimes:pdf|max:10240',
        ]);

        if ($request->hasFile('sertifikat')) {
            foreach ($request->file('sertifikat') as $file) {
                $fileName = 'sertifikat_peserta_rkm' . '_' . $request->id_rkm . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('public/sertifikat', $fileName);

                // Simpan ke database sebagai entri baru
                $pdf = new SertifikatPDF();
                $pdf->id_rkm = $request->id_rkm;
                $pdf->pdf_path = $path;
                $pdf->pdf_name = $fileName;
                $pdf->save();
            }

            return back()->with('success', 'Semua sertifikat berhasil diupload.');
        }

        return back()->with('error', 'Tidak ada file yang diupload.');
    }


    public function deleteSertifikat(Request $request)
    {
        $pdfId = $request->input('pdf_id');
        // dd($pdfId);

        $pdf = SertifikatPDF::where('id', $pdfId)->first();

        if ($pdf) {
            if (Storage::exists($pdf->pdf_path)) {
                Storage::delete($pdf->pdf_path);
            }

            $pdf->delete();

            return back()->with('success', 'PDF sertifikat berhasil dihapus.');
        }

        return back()->with('error', 'PDF sertifikat tidak ditemukan.');
    }

    public function uploadPage()
    {
        $materi = Materi::where('vendor', 'EC-Council')->get();
        return view('rkm.uploadPage', compact('materi'));
    }

    public function dataPage(string $id)
    {
        $array = explode('ixb', $id);
        $materi_key = $array[0];
        $bulans = $array[1];
        $kelas = $array[2];
        $tanggal_rkm = explode('ie', $bulans);
        $tahun = $tanggal_rkm[1];
        $bulan = str_pad($tanggal_rkm[2], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $hari = str_pad($tanggal_rkm[0], 2, '0', STR_PAD_LEFT); // Menambahkan 0 di depan jika perlu
        $tanggal_awal = $tahun . '-' . $bulan . '-' . $hari;
        $tanggal_mulai = Carbon::parse($tanggal_awal);
        $endOfWeek = $tanggal_mulai->copy()->addDays(2);
        $tanggal_akhir = $endOfWeek->format('Y-m-d');
        $params = $id;

        // Menyesuaikan nilai $kelas berdasarkan kode
        if ($kelas == 'inhb') {
            $kelas = 'Inhouse Bandung';
        } else if ($kelas == 'inhlb') {
            $kelas = 'Inhouse Luar Bandung';
        } else if ($kelas == 'off') {
            $kelas = 'Offline';
        } else if ($kelas == 'vir') {
            $kelas = 'Virtual';
        } else {
            return 404;
        }

        // Query RKM
        $rkm = RKM::with(['sales', 'materi', 'instruktur', 'perusahaan', 'instruktur2', 'asisten'])
            ->where('materi_key', $materi_key)
            ->where('metode_kelas', $kelas)
            ->whereBetween('tanggal_awal', [$tanggal_awal, $tanggal_akhir])
            ->get();

        if ($rkm->isEmpty()) {
            return back()->with('error', 'RKM ini telah dipindahkan atau dihapus.');
        }

        // Ambil data pertama dari RKM
        $ids = $rkm->firstOrFail();

        // Inisialisasi comments dan souvenir
        $comments = collect();
        $souvenir = null;

        foreach ($rkm as $data) {
            $comments = $comments->merge($data->comments);
            $souvenir = souvenirinhouse::where('id_rkm', $data->id)->first();
        }

        return view('rkm.show', compact('rkm', 'comments', 'ids', 'params', 'materi_key', 'souvenir'));
    }

    public function updateMakanan(Request $request)
    {
        try {
            // Validasi input
            $request->validate([
                'ids' => 'required|array', // Validasi bahwa ids adalah array
                'ids.*' => 'required|integer|exists:r_k_m_s,id', // Validasi setiap ID
                'makanan' => 'required|in:0,1,2' // Validasi nilai makanan
            ]);

            $ids = $request->input('ids');
            $makanan = $request->input('makanan');
            $updatedIds = [];

            // Update setiap RKM berdasarkan ID
            foreach ($ids as $id) {
                $rkm = RKM::find($id);

                if (!$rkm) {
                    continue; // Lewati jika ID tidak ditemukan
                }

                $oldMakanan = $rkm->makanan;
                $rkm->makanan = $makanan;
                $saved = $rkm->save();

                if ($saved) {
                    $updatedIds[] = $id;
                    // Log untuk debugging
                    \Log::info('Makanan updated successfully', [
                        'rkm_id' => $id,
                        'old_makanan' => $oldMakanan,
                        'new_makanan' => $makanan,
                        'user' => auth()->user()->username ?? 'unknown'
                    ]);
                }
            }

            if (empty($updatedIds)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal memperbarui makanan untuk semua ID'
                ], 500);
            }

            return response()->json([
                'status' => true,
                'message' => 'Makanan berhasil diperbarui untuk ID: ' . implode(', ', $updatedIds),
                'data' => [
                    'ids' => $updatedIds,
                    'makanan' => $makanan,
                    'makanan_text' => $this->getMakananText($makanan)
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Data tidak valid: ' . implode(', ', $e->validator->errors()->all())
            ], 422);
        } catch (\Exception $e) {
            // Log error untuk debugging
            \Log::error('Error updating makanan', [
                'ids' => $request->input('ids', []),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getMakananText($makanan)
    {
        switch (strval($makanan)) {
            case '0':
                return 'Tidak Ada';
            case '1':
                return 'Nasi Box';
            case '2':
                return 'Prasmanan';
            default:
                return '-';
        }
    }
    
    public function getRKM($tahun, $bulan)
    {
        $query = RKM::with(['materi', 'perusahaan', 'sales']) // relasi yang dipake di blade
            ->whereYear('tanggal_awal', $tahun)
            ->whereMonth('tanggal_awal', $bulan)
            ->orderBy('tanggal_awal', 'asc') // Urutkan berdasarkan tanggal
            ->orderBy('id', 'asc'); // Sebagai fallback, urutkan berdasarkan ID

        // kalau mau khusus exam_only, tinggal tambahin
        if (request()->has('exam_only') && request()->exam_only == 1) {
            $query->where('tipe', 'exam_only');
        }

        if (!auth()->user()->can('View RKM')) {
            $query->where('event', 'Webinar')->whereIn('perusahaan_key', self::WEBINAR_COMPANIES);
        }

        $rawData = $query->get();

        // Filter data yang valid (memiliki ID dan data lengkap)
        $validData = $rawData->filter(function ($rkm) {
            return $rkm->id &&
                $rkm->materi_key &&
                $rkm->tanggal_awal &&
                $rkm->materi &&
                $rkm->perusahaan;
        });

        // Group data by weeks
        $groupedData = [];

        foreach ($validData as $rkm) {
            $tanggalAwal = Carbon::parse($rkm->tanggal_awal);
            $startOfWeek = $tanggalAwal->startOfWeek(Carbon::MONDAY);
            $weekKey = $startOfWeek->format('Y-m-d');

            if (!isset($groupedData[$weekKey])) {
                $groupedData[$weekKey] = [
                    'start' => $weekKey,
                    'data' => []
                ];
            }

            $groupedData[$weekKey]['data'][] = $rkm;
        }

        // Sort weeks by date
        ksort($groupedData);

        // Group by month
        $monthlyData = [];
        foreach ($groupedData as $weekData) {
            $monthKey = Carbon::parse($weekData['start'])->format('Y-m');

            if (!isset($monthlyData[$monthKey])) {
                $monthlyData[$monthKey] = [
                    'month' => $monthKey,
                    'weeksData' => []
                ];
            }

            $monthlyData[$monthKey]['weeksData'][] = $weekData;
        }

        return response()->json([
            'status' => true,
            'data' => array_values($monthlyData)
        ]);
    }

    public function chartHariMengajarInstrukturPerTahun(Request $request)
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:' . (date('Y') + 1)]
        ]);

        $tahun = $validated['tahun'];

        $rkms = RKM::with(['instruktur', 'instruktur2', 'asisten'])
            ->whereYear('tanggal_awal', $tahun)
            ->where('status', '!=', 'Cancel')
            ->get();

        if ($rkms->isEmpty()) {
            return response()->json([
                'labels' => [],
                'data' => [],
                'max_value' => 10,
                'tahun' => $tahun,
                'has_data' => false
            ]);
        }

        $instrukturMap = [];

        foreach ($rkms as $rkm) {
            if ($rkm->instruktur_key && $rkm->instruktur) {
                $key = $rkm->instruktur_key;
                $nama = $rkm->instruktur->nama_lengkap
                    ?? $rkm->instruktur->nama_karyawan
                    ?? 'Instruktur ' . $key;

                if (!isset($instrukturMap[$key])) {
                    $instrukturMap[$key] = ['nama' => $nama, 'total_hari' => 0];
                }

                $tglAwal = Carbon::parse($rkm->tanggal_awal);
                $tglAkhir = Carbon::parse($rkm->tanggal_akhir);
                $instrukturMap[$key]['total_hari'] += $tglAwal->diffInDays($tglAkhir) + 1;
            }

            if ($rkm->instruktur_key2 && $rkm->instruktur2) {
                $key = $rkm->instruktur_key2;
                $nama = $rkm->instruktur2->nama_lengkap
                    ?? $rkm->instruktur2->nama_karyawan
                    ?? 'Instruktur ' . $key;

                if (!isset($instrukturMap[$key])) {
                    $instrukturMap[$key] = ['nama' => $nama, 'total_hari' => 0];
                }

                $tglAwal = Carbon::parse($rkm->tanggal_awal);
                $tglAkhir = Carbon::parse($rkm->tanggal_akhir);
                $instrukturMap[$key]['total_hari'] += $tglAwal->diffInDays($tglAkhir) + 1;
            }

            if ($rkm->asisten_key && $rkm->asisten) {
                $key = $rkm->asisten_key;
                $nama = $rkm->asisten->nama_lengkap
                    ?? $rkm->asisten->nama_karyawan
                    ?? 'Instruktur ' . $key;

                if (!isset($instrukturMap[$key])) {
                    $instrukturMap[$key] = ['nama' => $nama, 'total_hari' => 0];
                }

                $tglAwal = Carbon::parse($rkm->tanggal_awal);
                $tglAkhir = Carbon::parse($rkm->tanggal_akhir);
                $instrukturMap[$key]['total_hari'] += $tglAwal->diffInDays($tglAkhir) + 1;
            }
        }

        $instrukturData = array_values($instrukturMap);
        usort($instrukturData, function ($a, $b) {
            return $b['total_hari'] <=> $a['total_hari'];
        });

        $instrukturData = array_slice($instrukturData, 0, 15);

        $labels = array_column($instrukturData, 'nama');
        $dataValues = array_column($instrukturData, 'total_hari');

        $maxValue = !empty($dataValues) ? max($dataValues) + 10 : 10;

        return response()->json([
            'labels' => $labels,
            'data' => $dataValues,
            'max_value' => $maxValue,
            'tahun' => $tahun,
            'has_data' => !empty($instrukturData)
        ]);
    }
          
    public function getChecklist($id)
    {
        $singleId = trim(explode(',', $id)[0]);

        $rkm = RKM::findOrFail($singleId);
        $checklists = ChecklistKeperluan::with('subChecklistKeperluans')
            ->where('id_rkm', $id)
            ->whereNotNull('tanggal_keperluan')
            ->get()
            ->keyBy('tanggal_keperluan');

        $result = [];

        foreach ($checklists as $tanggal_keperluan => $item) {
            $result[$tanggal_keperluan] = [
                'tanggal' => $tanggal_keperluan,
                'kelas' => $item->kelas,
                'materi' => $item->materi,
                'cb' => $item->cb,
                'maksi' => $item->maksi,
                'keperluan_kelas' => $item->keperluan_kelas,
                'sub' => [
                    'materi_module' => $item->subChecklistKeperluans->materi_module ?? 0,
                    'materi_elearning' => $item->subChecklistKeperluans->materi_elearning ?? 0,
                    'cb_instruktur' => $item->subChecklistKeperluans->cb_instruktur ?? 0,
                    'cb_peserta' => $item->subChecklistKeperluans->cb_peserta ?? 0,
                    'maksi_instruktur' => $item->subChecklistKeperluans->maksi_instruktur ?? 0,
                    'maksi_peserta' => $item->subChecklistKeperluans->maksi_peserta ?? 0,
                    'kelas_ac' => $item->subChecklistKeperluans->kelas_ac ?? 0,
                    'kelas_jam' => $item->subChecklistKeperluans->kelas_jam ?? 0,
                    'kelas_buku' => $item->subChecklistKeperluans->kelas_buku ?? 0,
                    'kelas_pulpen' => $item->subChecklistKeperluans->kelas_pulpen ?? 0,
                    'kelas_permen' => $item->subChecklistKeperluans->kelas_permen ?? 0,
                    'kelas_camilan' => $item->subChecklistKeperluans->kelas_camilan ?? 0,
                    'kelas_minuman' => $item->subChecklistKeperluans->kelas_minuman ?? 0,
                    'kelas_lampu' => $item->subChecklistKeperluans->kelas_lampu ?? 0,
                    'kelas_kondisi_kebersihan' => $item->subChecklistKeperluans->kelas_kondisi_kebersihan ?? 0,
                ]
            ];
        }

        return response()->json([
            'status' => true,
            'tanggal_awal' => $rkm->tanggal_awal?->format('Y-m-d'),
            'tanggal_akhir' => $rkm->tanggal_akhir?->format('Y-m-d'),
            'metode_kelas' => $rkm->metode_kelas,
            'data' => $result
        ]);
    }

    public function storeChecklist(Request $request)
    {
        $request->validate([
            'id_rkm' => 'required',
            'tanggal' => 'required|date',
            'checklist' => 'nullable|array',
            'checklistSubMateri' => 'nullable|array',
            'checklistSubCb' => 'nullable|array',
            'checklistSubMaksi' => 'nullable|array',
            'checklistSubKeperluanKelas' => 'nullable|array',
        ]);

        $singleId = trim(explode(',', $request->id_rkm)[0]);

        $checklists = $request->input('checklist', []);

        $checklistKeperluan = ChecklistKeperluan::updateOrCreate(
            ['id_rkm' => $singleId, 'tanggal_keperluan' => $request->tanggal],
            [
                'materi' => in_array('Materi', $checklists),
                'kelas' => in_array('Kelas', $checklists),
                'cb' => in_array('Cb', $checklists),
                'maksi' => in_array('Maksi', $checklists),
                'keperluan_kelas' => in_array('Keperluan Kelas', $checklists),
            ]
        );

        $materi = $request->input('checklistSubMateri', []);
        $cb = $request->input('checklistSubCb', []);
        $maksi = $request->input('checklistSubMaksi', []);
        $kelas = $request->input('checklistSubKeperluanKelas', []);
        
        SubChecklistKeperluan::updateOrCreate(
            ['checklist_keperluan_id' => $checklistKeperluan->id],
            [
                // Materi
                'materi_module' => in_array('Module', $materi),
                'materi_elearning' => in_array('E-Learning', $materi),

                // CB
                'cb_instruktur' => in_array('Instruktur', $cb),
                'cb_peserta' => in_array('Peserta', $cb),

                // Maksi
                'maksi_instruktur' => in_array('Instruktur', $maksi),
                'maksi_peserta' => in_array('Peserta', $maksi),

                // Keperluan Kelas
                'kelas_ac' => in_array('AC', $kelas),
                'kelas_jam' => in_array('Jam', $kelas),
                'kelas_buku' => in_array('Buku', $kelas),
                'kelas_pulpen' => in_array('Pulpen', $kelas),
                'kelas_permen' => in_array('Permen', $kelas),
                'kelas_camilan' => in_array('Camilan', $kelas),
                'kelas_minuman' => in_array('Minuman', $kelas),
                'kelas_lampu' => in_array('Lampu', $kelas),
                'kelas_kondisi_kebersihan' => in_array('Kondisi Kebersihan', $kelas),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Checklist Keperluan berhasil disimpan.'
        ]);
    }

    public function toggleSouvenir(Request $request)
    {
        $request->validate([
            'ids'      => 'required|array|min:1',
            'ids.*'    => 'required',
            'souvenir' => 'required|boolean',
        ]);

        RKM::whereIn('id', $request->ids)
            ->update(['souvenir' => $request->souvenir]);

        return response()->json([
            'status'   => true,
            'message'  => 'Status souvenir berhasil diperbarui.',
            'souvenir' => (int) $request->souvenir,
        ]);
    }
}

