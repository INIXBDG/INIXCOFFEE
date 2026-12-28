<?php

namespace App\Http\Controllers;

use App\Models\absensi_noRecord;
use App\Models\AbsensiKaryawan;
use App\Models\izinTigaJam;
use App\Models\karyawan;
use App\Models\pembatalanCuti;
use App\Models\pengajuancuti;
use App\Models\SuratPerjalanan;
use App\Models\User;
use App\Support\JpegExifMetadata;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AbsensiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function cekip()
    {
        // dd(request()->ip());
        $ip = request()->ip();
        $ipaddr = explode('.', $ip);
        // dd($ipaddr);
        if ($ipaddr[0] == '192' && $ipaddr[1] == '168') {
            return response()->json(['success' => 'Absen Normal']);
        } else {
            return response()->json(['success' => 'Absen Luar']);
        }
    }

    public function create()
    {
        $user = User::with('karyawan')->where('status_akun', '1')->get();

        return view('absensi.create', compact('user'));
    }

    public function storeAbsensi(Request $request)
    {
        // Validasi input
        $validator = Validator::make($request->all(), [
            'shift' => 'required|in:1,2',
            'keterangan' => 'required|string',
            'id_karyawan' => 'required|integer',
            'foto' => 'required|string',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'client_time' => 'sometimes|date',
            'perintah_spj' => 'sometimes|boolean',
        ], [
            'keterangan.required' => 'Jenis absen harus dipilih',
            'foto.required' => 'Foto absen wajib diambil',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        // Log waktu client-server
        $this->logTimeDiscrepancy($request);

        // Persiapan data
        $sekarang = Carbon::now('Asia/Jakarta');
        $waktuFoto = $request->filled('client_time')
            ? Carbon::parse($request->input('client_time'))->setTimezone('Asia/Jakarta')
            : $sekarang;
        $jabatan = $request->input('jabatan') ?? auth()->user()->jabatan;

        // Validasi duplikasi absen
        if ($this->checkDuplicateAbsen($request->id_karyawan, $sekarang->toDateString())) {
            return response()->json(['error' => 'Anda sudah melakukan absen masuk hari ini'], 400);
        }

        $karyawan = karyawan::find($request->id_karyawan);
        if (!$karyawan) {
            return response()->json(['error' => 'Data karyawan tidak ditemukan'], 404);
        }

        // Proses foto
        $fotoPath = $this->processFoto(
            $request->foto,
            $karyawan->nama_lengkap,
            $waktuFoto,
            $request->input('latitude'),
            $request->input('longitude')
        );
        if (!$fotoPath) {
            return response()->json(['error' => 'Gagal menyimpan foto absen'], 500);
        }

        // Validasi shift dan waktu
        $validationResult = $this->validateShiftWaktu(
            $sekarang,
            $request->shift,
            $jabatan,
            $request->input('keterangan'),
            $request->input('perintah_spj', false)
        );
        if (!$validationResult['valid']) {
            return response()->json(['error' => $validationResult['message']], 400);
        }

        $kemarin = Carbon::yesterday();
        $kemarintea = $kemarin->toDateString();

        // Tambahkan variabel untuk tanggal hari ini
        $hari_ini = Carbon::today();
        $hari_ini_tea = $hari_ini->toDateString();

        if ($jabatan == 'Office Boy') {
            // Cari data absensi untuk KEMARIN ATAU HARI INI
            $data = AbsensiKaryawan::where('id_karyawan', $request->id_karyawan)
                                   ->where(function ($query) use ($kemarintea, $hari_ini_tea) {
                                       $query->where('tanggal', $kemarintea)
                                             ->orWhere('tanggal', $hari_ini_tea);
                                   })
                                   ->orderBy('tanggal', 'desc') // Ambil yang paling baru
                                   ->first();

            // Pastikan data ditemukan sebelum mengakses propertinya
            if ($data && $data->jam_keluar == null) {
                $data->jam_keluar = $sekarang->toTimeString();
                $data->save();
            }
        }

        // Simpan data
        $absensi = AbsensiKaryawan::create([
            'id_karyawan' => $request->id_karyawan,
            'tanggal' => $sekarang->toDateString(),
            'jam_masuk' => $sekarang->toTimeString(),
            'foto' => $fotoPath,
            'latitude' => $request->input('latitude'),
            'longitude' => $request->input('longitude'),
            'keterangan' => $validationResult['keterangan'],
            'waktu_keterlambatan' => $validationResult['keterlambatan'],
            // 'shift' => $request->shift
        ]);

        return response()->json([
            'success' => 'Absen masuk berhasil',
            'data' => [
                'jam_masuk' => $sekarang->format('H:i:s'),
                'keterangan' => $validationResult['keterangan'],
            ],
        ]);
    }

    private function logTimeDiscrepancy(Request $request)
    {
        if ($request->client_time) {
            Log::channel('absensi')->info('Time check masuk', [
                'server' => now('Asia/Jakarta')->toDateTimeString(),
                'client' => $request->client_time,
                'diff_seconds' => now('Asia/Jakarta')->diffInSeconds($request->client_time),
            ]);
        }
    }

    private function checkDuplicateAbsen($idKaryawan, $tanggal)
    {
        return AbsensiKaryawan::where('id_karyawan', $idKaryawan)
            ->where('tanggal', $tanggal)
            ->exists();
    }

    private function processFoto($imageData, $namaKaryawan, Carbon $capturedAt, $latitude, $longitude)
    {
        try {
            if (strpos($imageData, 'data:image/jpeg;base64,') === false) {
                return false;
            }

            $image = str_replace('data:image/jpeg;base64,', '', $imageData);
            $image = str_replace(' ', '+', $image);
            $image = base64_decode($image, true);
            if ($image === false) {
                return false;
            }

            $image = JpegExifMetadata::embed(
                $image,
                $capturedAt,
                $latitude === null ? null : (float) $latitude,
                $longitude === null ? null : (float) $longitude
            );
            $namaKaryawan = trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $namaKaryawan), '_-');
            $namaKaryawan = $namaKaryawan ?: 'karyawan';
            $imageName = $namaKaryawan.'-'.time().'.jpeg';
            $filePath = 'absensi/'.$imageName;

            if (!Storage::put('public/'.$filePath, $image)) {
                throw new \RuntimeException('Tidak dapat menyimpan foto absensi.');
            }

            return $filePath;
        } catch (\Exception $e) {
            Log::error('Error proses foto: '.$e->getMessage());

            return false;
        }
    }

    private function validateShiftWaktu($waktu, $shift, $jabatan, $keterangan = null, $perintahSpj = false)
    {
        $config = $this->getShiftConfig($waktu->dayOfWeek, $jabatan, $shift);
        $isWeekend = ($waktu->dayOfWeek == Carbon::SATURDAY || $waktu->dayOfWeek == Carbon::SUNDAY);
        $id_karyawan = auth()->user()->karyawan_id;

        $izinHariIni = izinTigaJam::where('id_karyawan', $id_karyawan)
            ->whereDate('tanggal_pengajuan', $waktu->toDateString())
            // ->where('approval', 2)
            ->first();

        $keteranganLower = strtolower($keterangan ?? '');

        // ✅ Jika Inhouse Bandung, tidak pernah dianggap telat
        if (strpos($keteranganLower, 'inhouse bandung') !== false) {
            return [
                'valid' => true,
                'keterangan' => 'Masuk (Inhouse Bandung)',
                'keterlambatan' => '00:00:00',
            ];
        }

        // ✅ Cek SPJ hanya jika keterangan berisi "spj" atau flag perintah_spj true
        if (strpos($keteranganLower, 'spj') !== false || $perintahSpj) {
            $spjAktif = SuratPerjalanan::where('id_karyawan', $id_karyawan)
                ->whereDate('tanggal_berangkat', '<=', $waktu->toDateString())
                ->whereDate('tanggal_pulang', '>=', $waktu->toDateString())
                ->where('approval_manager', '1')
                ->where('approval_hrd', '1')
                ->where('approval_direksi', '1')
                ->exists();

            if ($spjAktif) {
                return [
                    'valid' => true,
                    'keterangan' => 'Masuk (SPJ)',
                    'keterlambatan' => '00:00:00',
                ];
            }
        }

        // Validasi waktu shift
        if (!$waktu->between($config['jamAwal'], $config['jamAkhir'])) {
            return [
                'valid' => false,
                'message' => 'Waktu absen tidak sesuai shift. Jam kerja: '.
                    $config['jamAwal']->format('H:i').' - '.
                    $config['jamAkhir']->format('H:i'),
            ];
        }

        // Sabtu/Minggu (kecuali Office Boy & Technical Support)
        if ($isWeekend && !in_array($jabatan, ['Office Boy', 'Technical Support'])) {
            return [
                'valid' => true,
                'keterangan' => 'Masuk',
                'keterlambatan' => '00:00:00',
            ];
        }

        // Hitung keterlambatan
        $keterlambatan = '00:00:00';
        $keteranganOut = 'Masuk';

        if ($izinHariIni) {
            $izinMulai = Carbon::parse($izinHariIni->jam_mulai);
            $batasAwalMasuk = $izinMulai->copy();
            $batasAkhirMasuk = $izinMulai->copy()->addHours(3);

            if ($waktu->lessThan($batasAwalMasuk)) {
                return [
                    'valid' => false,
                    'message' => 'Anda belum bisa absen. Minimal pukul '.$batasAwalMasuk->format('H:i'),
                ];
            } elseif ($waktu->greaterThan($batasAkhirMasuk)) {
                $diffMinutes = $waktu->diffInMinutes($batasAkhirMasuk);
                $hours = intdiv($diffMinutes, 60);
                $minutes = ($diffMinutes % 60);
                $keterlambatan = sprintf('%02d:%02d:00', $hours, $minutes);
                $keteranganOut = 'Telat (izin 3 Jam)';
            } else {
                $keteranganOut = 'Masuk (Izin 3 Jam)';
                $keterlambatan = '00:00:00';
            }
        } elseif ($waktu->greaterThan($config['jamMulaiShift'])) {
            $batasToleransi = $config['jamMulaiShift']->copy();

            // Aplikasi toleransi hingga detik ke-59 khusus selain Office Boy
            if ($jabatan !== 'Office Boy') {
                $batasToleransi->endOfMinute(); // Menjadi 08:00:59
            }

            // Jika waktu melewati 08:00:59 (misal: 08:01:00)
            if ($waktu->greaterThan($batasToleransi)) {
                $diffSeconds = $waktu->diffInSeconds($config['jamMulaiShift']);

                $hours = intdiv($diffSeconds, 3600);
                $minutes = intdiv($diffSeconds % 3600, 60);
                $seconds = $diffSeconds % 60;

                $keterlambatan = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
                $keteranganOut = 'Telat';
            }
        }

        return [
            'valid' => true,
            'keterangan' => $keteranganOut,
            'keterlambatan' => $keterlambatan,
        ];
    }

    private function getShiftConfig($dayOfWeek, $jabatan, $shift)
    {
        $isWeekend = ($dayOfWeek == Carbon::SATURDAY || $dayOfWeek == Carbon::SUNDAY);

        // Konfigurasi default
        $config = [
            'jamAwal' => Carbon::createFromTimeString('00:00:00'),
            'jamAkhir' => Carbon::createFromTimeString('23:59:59'),
            'jamMulaiShift' => Carbon::createFromTimeString('08:00:00'),
        ];

        // Penyesuaian berdasarkan jabatan dan shift
        switch ($jabatan) {
            case 'Office Boy':
                if ($isWeekend) {
                    $config['jamMulaiShift'] = $shift == 1
                        ? Carbon::createFromTimeString('05:00:00')
                        : Carbon::createFromTimeString('11:00:00');
                } else {
                    $config['jamMulaiShift'] = $shift == 1
                        ? Carbon::createFromTimeString('05:00:00')
                        : Carbon::createFromTimeString('16:00:00');
                }
                break;

            case 'Technical Support':
                $config['jamMulaiShift'] = $isWeekend
                    ? Carbon::createFromTimeString('09:00:00')
                    : Carbon::createFromTimeString('08:00:00');
                $config['jamAkhir'] = $isWeekend
                    ? Carbon::createFromTimeString('15:00:00')
                    : Carbon::createFromTimeString('17:00:00');
                break;
        }

        return $config;
    }

    public function absenManual(Request $request)
    {
        // return $request->all();
        // Cek keterangan absen
        if ($request->keterangan == '-' || $request->keterangan == null) {
            return response()->json(['error' => 'Anda belum Memilih Jenis Absen.'], 400);
        }

        // Dapatkan jabatan dari input atau user yang sedang login
        $jabatan = $request->input('jabatan') ?? auth()->user()->jabatan;

        // Validasi jabatan yang diterima
        if (!$jabatan) {
            return response()->json(['error' => 'Jabatan tidak ditemukan.'], 400);
        }

        // Gunakan tanggal saat ini
        $sekarang = Carbon::now();
        $mytime = $sekarang->format('Y-m-d');

        // Cek apakah sudah absen hari ini
        $existingRecord = AbsensiKaryawan::where('id_karyawan', $request->input('id_karyawan'))
            ->where('tanggal', $request->input('tanggal'))
            ->first();

        if ($existingRecord) {
            return response()->json(['error' => 'Anda telah Absen sebelumnya.'], 400);
        }

        // Proses penyimpanan foto
        $imageData = $request->input('foto');

        // Validasi apakah foto yang dikirim sesuai format yang diharapkan
        if (!$imageData || strpos($imageData, 'data:image/jpeg;base64,') === false) {
            return response()->json(['error' => 'Foto tidak valid. Harus berupa base64 image.'], 400);
        }

        // Proses simpan gambar
        $image = str_replace('data:image/jpeg;base64,', '', $imageData);
        $image = str_replace(' ', '+', $image);
        $imageName = time().'.jpeg';
        $filePath = 'absensi/'.$imageName;

        // Coba simpan gambar, tangani error jika gagal
        try {
            Storage::put('public/'.$filePath, base64_decode($image));
        } catch (\Exception $e) {
            return response()->json(['error' => 'Gagal menyimpan foto.'], 500);
        }

        $this->validate($request, [
            'foto' => 'required',
            'shift' => 'required',
            'keterangan' => 'required',
            'id_karyawan' => 'required|integer',
            'jam_masuk' => 'required|date_format:H:i:s',
        ]);

        // Simpan absensi
        $absensi = new AbsensiKaryawan();
        $absensi->id_karyawan = $request->input('id_karyawan');
        $absensi->tanggal = $request->input('tanggal');
        $absensi->jam_masuk = $request->input('jam_masuk');
        $absensi->foto = $filePath;
        $absensi->keterangan = $request->input('keterangan');
        $absensi->waktu_keterlambatan = $request->input('waktu_keterlambatan');
        $absensi->save();

        return view('absensi.index')->with(['success' => 'Terimakasih Absen anda berhasil disimpan. Selamat Bekerja!']);
    }

    public function absensiKaryawan()
    {
        $id_karyawan = auth()->user()->karyawan_id;
        $month = now()->month;
        $year = now()->year;
        $absen = AbsensiKaryawan::where('id_karyawan', $id_karyawan)
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->orderBy('tanggal', 'asc') // Urutkan berdasarkan tanggal secara ascending (terkecil ke terbesar)
            ->get();

        $karyawan = karyawan::where('id', $id_karyawan)->first();
        $noRecord = absensi_noRecord::where('id_karyawan', auth()->user()->karyawan_id)
            ->where('jenis_PK', 'No Record')
            // ->where('approval', 1)
            ->get();

        $schemeWork = absensi_noRecord::where('id_karyawan', $id_karyawan)
            ->where('jenis_PK', 'Scheme Work')
            ->whereHas('absensiKaryawan')
            ->with('absensiKaryawan')
            ->get();

        $cancelLeave = pembatalanCuti::where('id_karyawan', $id_karyawan)
            ->whereHas('pengajuancuti')
            ->with('pengajuancuti')
            ->get();

        $leaderboard = AbsensiKaryawan::select(
            'id_karyawan',
            DB::raw('SUM(TIME_TO_SEC(waktu_keterlambatan)) as total_keterlambatan'),
            DB::raw('MAX(TIME_TO_SEC(waktu_keterlambatan)) as highest_keterlambatan'), // Fetch max lateness
            DB::raw('MIN(foto) as foto')
        )
            ->with('karyawan') // Load karyawan relationship to get employee details like name if needed
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->whereHas('karyawan', function ($query) {
                $query->whereNotIn('jabatan', ['Office boy', 'Driver']);
            })
            ->groupBy('id_karyawan') // Group by id_karyawan only, to aggregate multiple records per employee
            ->orderBy('total_keterlambatan', 'desc')
            ->limit(10) // Limit results to top 10 employees
            ->get();

        $leaderboard->each(function ($item) {
            // Ambil record yang memiliki highest_keterlambatan untuk karyawan ini
            $recordWithHighestLateness = AbsensiKaryawan::where('id_karyawan', $item->id_karyawan)
                ->where(DB::raw('TIME_TO_SEC(waktu_keterlambatan)'), $item->highest_keterlambatan)
                ->orderBy('tanggal', 'asc') // Jika ada beberapa record dengan highest keterlambatan, ambil yang paling awal
                ->first();

            // Set foto dari record tersebut ke dalam item leaderboard
            $item->foto = $recordWithHighestLateness->foto ?? null;
        });

        // Convert total and highest lateness times to HH:MM:SS format and filter out employees with zero lateness
        $leaderboard = $leaderboard->filter(function ($item) {
            // Convert total_keterlambatan to HH:MM:SS
            $hoursketerlambatan = floor($item->total_keterlambatan / 3600);
            $minutesketerlambatan = floor(($item->total_keterlambatan % 3600) / 60);
            $secondsketerlambatan = $item->total_keterlambatan % 60;
            $item->total_keterlambatan = sprintf('%02d:%02d:%02d', $hoursketerlambatan, $minutesketerlambatan, $secondsketerlambatan);

            // Convert highest_keterlambatan to HH:MM:SS
            $hourstinggi = floor($item->highest_keterlambatan / 3600);
            $minutestinggi = floor(($item->highest_keterlambatan % 3600) / 60);
            $secondstinggi = $item->highest_keterlambatan % 60;
            $item->highest_keterlambatan = sprintf('%02d:%02d:%02d', $hourstinggi, $minutestinggi, $secondstinggi);

            // Only include if either total_keterlambatan or highest_keterlambatan is not 00:00:00
            return $item->total_keterlambatan !== '00:00:00' || $item->highest_keterlambatan !== '00:00:00';
        })->values(); // Reset keys on the filtered collection

        $topKaryawan = $leaderboard->take(3);
        $remainingLeaderboard = $leaderboard->slice(3)->values();

        $totalketerlambatans = AbsensiKaryawan::select('id_karyawan', DB::raw('SUM(TIME_TO_SEC(waktu_keterlambatan)) as total_keterlambatan'))
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->where('id_karyawan', auth()->user()->karyawan_id) // Menggunakan Auth::user()
            ->groupBy('id_karyawan')
            ->orderBy('total_keterlambatan', 'desc')
            ->first(); // Tidak perlu with('karyawan') jika hanya mengambil total_keterlambatan

        $totalSeconds = $totalketerlambatans->total_keterlambatan ?? 0;

        // ✅ Panggil private function
        $totalketerlambatan = $this->formatKeterlambatan($totalSeconds);
        // return $totalketerlambatan;
        // return $leaderboard;

        // Tambahkan query izin tiga jam
        $izinTigaJam = izinTigaJam::where('id_karyawan', $id_karyawan)
            ->whereMonth('tanggal_pengajuan', $month)
            ->whereYear('tanggal_pengajuan', $year)
            ->orderBy('tanggal_pengajuan', 'desc')
            ->get();

        // return $totalketerlambatan;
        return view('absensi.absensi', compact(
            'absen',
            'leaderboard',
            'totalketerlambatan',
            'topKaryawan',
            'remainingLeaderboard',
            'noRecord',
            'schemeWork',
            'cancelLeave',
            'izinTigaJam' // <-- tambahkan ini
        ));
    }

    /**
     * Format waktu keterlambatan dalam jam & menit.
     */
    private function formatKeterlambatan($totalSeconds)
    {
        if (!$totalSeconds || $totalSeconds == 0) {
            return '0 menit';
        }

        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);

        $formattedTime = '';

        if ($hours > 0) {
            $formattedTime .= $hours.' jam ';
        }

        if ($minutes > 0) {
            $formattedTime .= $minutes.' menit';
        }

        // Jika detiknya kecil tapi ada keterlambatan
        if ($hours == 0 && $minutes == 0) {
            $formattedTime = '1 menit';
        }

        return trim($formattedTime);
    }

    public function storeKeluar(Request $request)
    {
        $this->validate($request, [
            'keterangan_pulang' => 'required',
            'id_karyawan' => 'required|integer',
        ]);

        // Ambil waktu sekarang
        $sekarang = Carbon::now();
        $jamKeluar = $sekarang->copy(); // Gunakan Carbon instance untuk jam keluar
        $jamKeluarTime = $jamKeluar->format('H:i:s');
        // return $jamKeluar;
        // Tentukan tanggal absensi: jika sebelum jam 08:00:00, gunakan tanggal kemarin
        $tanggal = ($jamKeluar->lt(Carbon::createFromTimeString('10:00:00')))
            ? $sekarang->copy()->subDay()->toDateString()
            : $sekarang->toDateString();
        // return $tanggal;

        $absensi = AbsensiKaryawan::where('id_karyawan', $request->input('id_karyawan'))
            ->where('tanggal', $tanggal)
            ->latest()
            ->first();

        if (!$absensi) {
            return response()->json(['error' => 'Absen masuk tidak ditemukan untuk tanggal: '.$tanggal], 404);
        }

        // Cek apakah sudah absen pulang
        if ($absensi->jam_keluar) {
            return response()->json(['error' => 'Anda sudah mengisi absen pulang!'], 400);
        }

        // Simpan absen pulang
        $keterangan_pulang = 'Pulang ('.$request->keterangan_pulang.')';
        $absensi->keterangan_pulang = $keterangan_pulang;
        $absensi->jam_keluar = $jamKeluarTime;
        $absensi->save();

        return response()->json(['success' => 'Terimakasih telah bekerja hari ini! Hati-hati di jalan.']);
    }

    public function jumlahAbsensi($karyawanId, $bulan, $tahun)
    {
        // Mengambil data absensi karyawan berdasarkan bulan dan tahun
        $absensiKaryawan = AbsensiKaryawan::whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->where('id_karyawan', $karyawanId)
            ->get();
        $absen_pulang = AbsensiKaryawan::whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->Where('jam_keluar', '=', null)
            ->where('id_karyawan', $karyawanId)
            ->get();
        $cutis = pengajuancuti::where('id_karyawan', $karyawanId)
            ->whereYear('tanggal_awal', $tahun)
            ->whereMonth('tanggal_awal', $bulan)
            ->get();
        // dd($absensiKaryawan);

        // Inisialisasi jumlahAbsensi
        if ($karyawanId == '2') {
            // Menggunakan distinct count untuk employee ID '2'
            $jumlahAbsensi = AbsensiKaryawan::whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->whereRaw('DAYOFWEEK(tanggal) NOT IN (1, 7)') // Mengecualikan Minggu (1) dan Sabtu (7)
                ->distinct('tanggal')
                ->count();
        } else {
            $jumlahAbsensi = $absensiKaryawan->count();
            $jumlahAbsensiPulang = $absen_pulang->count();
        }

        $karyawan = karyawan::findOrFail($karyawanId);

        // Inisialisasi total durasi cuti dan izin
        $totalCuti = 0;
        $totalizin = 0;

        if ($cutis->isNotEmpty()) {
            foreach ($cutis as $cuti) {
                if ($cuti->tipe == 'Izin') {
                    $totalizin += $cuti->durasi; // Menjumlahkan durasi izin
                } else {
                    $totalCuti += $cuti->durasi; // Menjumlahkan durasi cuti
                }
            }

            // Tambahkan totalCuti ke jumlahAbsensi terlebih dahulu
            $jumlahAbsensi += $totalCuti;
            // dd($jumlahAbsensi);

            // Kemudian kurangi totalizin dari jumlahAbsensi jika totalizin >= 1
            if ($totalizin >= 1) {
                $jumlahAbsensi -= $totalizin; // Kurangi totalizin dari jumlahAbsensi
            }
        }

        // Hitung total keterlambatan dalam detik jika ada data absensi
        $totalSeconds = $absensiKaryawan->sum(function ($item) {
            if (!empty($item->waktu_keterlambatan) && strpos($item->waktu_keterlambatan, ':') !== false) {
                list($hours, $minutes, $seconds) = explode(':', $item->waktu_keterlambatan);

                return $hours * 3600 + $minutes * 60 + $seconds;
            }

            return 0;
        });

        // Kondisi jika total keterlambatan lebih dari 0
        if ($totalSeconds > 0) {
            if ($totalSeconds > 900) {
                $keterangan = 'Terlambat > 15 menit';
            } else {
                $keterangan = 'Terlambat '.floor($totalSeconds / 60).' menit';
            }
        } else {
            $keterangan = 'Tidak pernah terlambat';
        }

        return response()->json([
            'success' => true,
            'message' => 'Jumlah Absen '.$bulan.'-'.$tahun,
            'data' => [
                'jumlah_absensi' => $jumlahAbsensi ?? 0, // Menangani kondisi null
                'keterangan' => $keterangan,
                'jumlah_tidak_absen_pulang' => $jumlahAbsensiPulang ?? 0,
                'cutikaryawan' => $cutis ?? [], // Jika tidak ada data cuti, kirimkan array kosong
                'karyawan' => $karyawan ?? [], // Jika tidak ada data cuti, kirimkan array kosong
            ],
        ]);
    }
}
