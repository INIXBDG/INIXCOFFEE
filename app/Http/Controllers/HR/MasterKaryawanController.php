<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\DataPassword;
use App\Models\karyawan;
use App\Models\LogGaji;
use App\Models\Pelatihan;
use App\Models\Sertifikasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MasterKaryawanController extends Controller
{
    private const DOC_FIELDS = [
        'KTP'           => 'KTP',
        'KK'            => 'KK',
        'NPWP'          => 'NPWP',
        'SIM_A'         => 'SIM A',
        'SIM_B'         => 'SIM B',
        'SIM_C'         => 'SIM C',
        'Ijazah'        => 'Ijazah',
        'CV'            => 'CV',
        'doc_kontrak'   => 'Dokumen kontrak',
        'doc_probation' => 'Dokumen probation',
        'skema_gaji'    => 'Skema gaji',
    ];

    private const DATE_FIELDS = [
        'tanggal_lahir',
        'awal_probation',
        'akhir_probation',
        'awal_kontrak',
        'akhir_kontrak',
        'awal_tetap',
        'akhir_tetap',
    ];

    private const FORM_FIELDS = [
        'nip',
        'nama_lengkap',
        'nik',
        'tanggal_lahir',
        'whatsapp',
        'pendidikan_terakhir',
        'kejuruan',
        'alamat_lengkap',
        'alamat_ktp',
        'divisi',
        'jabatan',
        'status_karyawan',
        'awal_probation',
        'akhir_probation',
        'awal_kontrak',
        'akhir_kontrak',
        'awal_tetap',
        'rekening_maybank',
        'rekening_bca',
        'keterangan',
    ];

    private const ORDER_COLUMNS = ['nama_lengkap', 'divisi', 'jabatan', 'status_karyawan'];

    private const FILTER_PENGEMBANGAN = ['sertifikasi', 'pelatihan', 'keduanya', 'tidak'];

    private const REVIEW_GAJI_BULAN = 12;

    private const REMINDER_BULAN = 2;

    private const CACHE_TTL = 300;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View HR');
    }

    public function index()
    {
        return view('HR.master_karyawan.index');
    }

    public function get(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $today = Carbon::today();

        if ($request->boolean('summary_only')) {
            $summary = Cache::remember('mk_summary', self::CACHE_TTL, function () use ($today) {
                return $this->ringkasan($this->baseQuery()->with($this->relasiLog())->get(), $today);
            });

            return response()->json(['summary' => $summary]);
        }

        $total = $this->baseQuery()->count();
        $query = $this->terapkanFilter($this->baseQuery(), $request);
        $filtered = (clone $query)->count();

        $indeks = (int) $request->input('order.0.column', 0);
        $arah = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $kolom = self::ORDER_COLUMNS[$indeks] ?? 'nama_lengkap';

        $panjang = (int) $request->input('length', 10);
        $panjang = $panjang < 1 ? 10 : min($panjang, 100);
        $mulai = max(0, (int) $request->input('start', 0));

        $rows = $query
            ->with($this->relasiLog())
            ->orderBy($kolom, $arah)
            ->orderBy('id')
            ->skip($mulai)
            ->take($panjang)
            ->get();

        $pengembangan = $this->statusPengembangan($rows);

        return response()->json([
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows->map(fn ($k) => $this->baris($k, $today, $pengembangan))->values(),
        ]);
    }

    public function detail($id)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $today = Carbon::today();
        $k = karyawan::with($this->relasiLog())->findOrFail($id);

        $raw = [];
        foreach (self::FORM_FIELDS as $f) {
            $v = $k->$f;
            $raw[$f] = in_array($f, self::DATE_FIELDS) && $v ? Carbon::parse($v)->format('Y-m-d') : $v;
        }

        $fields = [
            'nama_lengkap'        => $k->nama_lengkap,
            'nik'                 => $k->nik,
            'tanggal_lahir'       => $this->tanggal($k->tanggal_lahir),
            'pendidikan_terakhir' => $k->pendidikan_terakhir,
            'kejuruan'            => $k->kejuruan,
            'no_hp'               => $k->whatsapp ?: $k->Telepon,
            'alamat_domisili'     => $k->alamat_lengkap,
            'alamat_ktp'          => $k->alamat_ktp,
            'rekening_maybank'    => $k->rekening_maybank,
            'rekening_bca'        => $k->rekening_bca,
            'keterangan'          => $k->keterangan,
            'masa_kerja'          => $this->masaKerja($k),
            'masa_kontrak'        => $this->masaKontrak($k),
            'basic_salary'        => $this->rupiah($this->basicSalary($k)),
            'awal_probation'      => $this->tanggal($k->awal_probation),
            'akhir_probation'     => $this->tanggal($k->akhir_probation),
            'awal_kontrak'        => $this->tanggal($k->awal_kontrak),
            'akhir_kontrak'       => $this->tanggal($k->akhir_kontrak),
            'awal_tetap'          => $this->tanggal($k->awal_tetap),
            'akhir_tetap'         => $this->tanggal($k->akhir_tetap),
        ];

        $dokumen = [];
        foreach (self::DOC_FIELDS as $kolom => $label) {
            $dokumen[] = [
                'key'   => $kolom,
                'label' => $label,
                'file'  => $k->$kolom,
                'url'   => $k->$kolom ? asset('dokumen/' . $k->$kolom) : null,
            ];
        }

        return response()->json([
            'baris'         => $this->baris($k, $today, $this->statusPengembangan(collect([$k]))),
            'raw'           => $raw,
            'fields'        => $fields,
            'dokumen'       => $dokumen,
            'pengembangan'  => $this->dataPengembangan($k),
            'log_gaji'      => $k->logGaji->map(fn ($l) => [
                'bulan'             => (int) $l->bulan,
                'tahun'             => (int) $l->tahun,
                'gaji'              => (int) $l->gaji,
                'tunjangan_jabatan' => (int) $l->tunjangan_jabatan,
                'created_at'        => $l->created_at?->toIso8601String(),
            ])->values(),
            'gaji_sekarang' => [
                'gaji'      => (int) ($k->gaji ?? 0),
                'tunjangan' => (int) ($k->tunjangan_jabatan ?? 0),
            ],
            'reminder'      => $this->susunReminder(collect([$k]), $today),
        ]);
    }

    public function reminder(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $today = Carbon::today();

        $semua = Cache::remember('mk_reminder', self::CACHE_TTL, function () use ($today) {
            return $this->susunReminder($this->baseQuery()->with($this->relasiLog())->get(), $today);
        });

        $data = $semua
            ->when($request->filled('jenis'), fn ($c) => $c->where('jenis', $request->jenis))
            ->when($request->filled('status'), fn ($c) => $c->where('status', $request->status))
            ->values();

        return response()->json(['data' => $data]);
    }

    public function export(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $rows = $this->terapkanFilter($this->baseQuery(), $request)
            ->with($this->relasiLog())
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get();

        $pengembangan = $this->statusPengembangan($rows);
        $totalDokumen = count(self::DOC_FIELDS);
        $namaFile = 'Master_Karyawan_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows, $pengembangan, $totalDokumen) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fwrite($out, "sep=;\r\n");

            fputcsv($out, [
                'NIP',
                'Nama lengkap',
                'Divisi',
                'Jabatan',
                'Status karyawan',
                'Masa kerja',
                'Masa kontrak',
                'Basic salary',
                'Kelengkapan dokumen',
                'Sertifikasi / Pelatihan',
            ], ';', '"', '\\');

            foreach ($rows as $k) {
                $terisi = $totalDokumen - $this->dokumenKosong($k)->count();

                fputcsv($out, [
                    $k->nip,
                    $k->nama_lengkap,
                    $k->divisi,
                    $k->jabatan,
                    $k->status_karyawan,
                    $this->masaKerja($k),
                    $this->masaKontrak($k),
                    $this->basicSalary($k),
                    $terisi . ' dari ' . $totalDokumen,
                    $pengembangan[$k->id] ?? '-',
                ], ';', '"', '\\');
            }

            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $request->validate($this->aturanKaryawan() + [
            'nama_lengkap' => 'required|string|max:255',
            'gaji_awal'    => 'nullable|numeric|min:0',
        ]);

        $data = $request->except(array_merge(['id', '_token', 'foto', 'gaji_awal'], array_keys(self::DOC_FIELDS)));
        $data['status_karyawan'] = $data['status_karyawan'] ?? 'Probation';

        $k = karyawan::create($data);
        $this->simpanBerkas($k, $request);
        $k->save();

        if ($request->filled('gaji_awal')) {
            $acuan = Carbon::parse($k->awal_probation ?: ($k->awal_kontrak ?: Carbon::today()));

            LogGaji::create([
                'id_karyawan'       => $k->id,
                'gaji'              => $request->gaji_awal,
                'tahun'             => $acuan->year,
                'bulan'             => $acuan->month,
                'tunjangan_jabatan' => 0,
            ]);

            $k->update(['gaji' => $request->gaji_awal]);
        }

        return $this->selesai($request, 'Karyawan berhasil ditambahkan.');
    }

    public function UpdateData(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $request->validate($this->aturanKaryawan());

        $k = karyawan::find($request->id);

        if (!$k) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Karyawan tidak ditemukan.'], 404);
            }

            return redirect()->back()->with('error', 'Gagal memperbarui data karyawan.');
        }

        $k->update($request->except(array_merge(['id', '_token', 'foto', 'gaji_awal'], array_keys(self::DOC_FIELDS))));
        $this->simpanBerkas($k, $request);
        $k->save();

        return $this->selesai($request, 'Data karyawan berhasil diperbarui.');
    }

    public function downloadDokumen($id)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $k = karyawan::findOrFail($id);

        $files = [];
        foreach (self::DOC_FIELDS as $kolom => $label) {
            if (!empty($k->$kolom)) {
                $path = public_path('dokumen/' . $k->$kolom);
                if (file_exists($path)) {
                    $files[] = [
                        'path' => $path,
                        'name' => $label . '.' . pathinfo($k->$kolom, PATHINFO_EXTENSION),
                    ];
                }
            }
        }

        if (empty($files)) {
            return response()->json(['message' => 'Tidak ada dokumen yang bisa diunduh.'], 404);
        }

        $zipName = 'Dokumen_' . Str::slug($k->nama_lengkap) . '_' . date('Ymd_His') . '.zip';
        $folder = storage_path('app/temp');
        $zipPath = $folder . '/' . $zipName;

        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(['message' => 'Gagal membuat file ZIP.'], 500);
        }

        foreach ($files as $file) {
            $zip->addFile($file['path'], $file['name']);
        }
        $zip->close();

        return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
    }

    public function updateReminder(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $request->validate([
            'id'                => 'required|integer',
            'status'            => 'required|in:done,pending,kartap',
            'alasan'            => 'required_if:status,pending|nullable|string',
            'jenis_perpanjang'  => 'nullable|in:probation,kontrak',
            'lama_perpanjang'   => 'nullable|integer|min:1|required_with:jenis_perpanjang',
            'alasan_perpanjang' => 'nullable|string|required_with:jenis_perpanjang',
        ]);

        $today = Carbon::today();
        $k = karyawan::findOrFail($request->id);

        $label = ['done' => 'Sudah update', 'pending' => 'Pending', 'kartap' => 'Masuk Kartap'][$request->status];
        $baris = '[' . $today->format('d/m/Y') . '] ' . $label;

        if ($request->filled('alasan')) {
            $baris .= ': ' . $request->alasan;
        }

        if ($request->status === 'kartap') {
            $k->status_karyawan = 'Kartap';
            $k->awal_tetap = $today->toDateString();
        } elseif ($request->filled('jenis_perpanjang')) {
            $bulan = (int) $request->lama_perpanjang;

            if ($request->jenis_perpanjang === 'probation') {
                $k->akhir_probation = Carbon::parse($k->akhir_probation ?: $today)->addMonths($bulan)->toDateString();
                $baris .= ' | Probation diperpanjang ' . $bulan . ' bulan';
            } else {
                $k->akhir_kontrak = Carbon::parse($k->akhir_kontrak ?: $today)->addMonths($bulan)->toDateString();
                $baris .= ' | Kontrak diperpanjang ' . $bulan . ' bulan';
            }

            $baris .= ' (' . $request->alasan_perpanjang . ')';
        }

        $k->keterangan = trim(($k->keterangan ? $k->keterangan . "\n" : '') . $baris);
        $k->save();

        return $this->selesai($request, 'Status reminder berhasil disimpan.');
    }

    public function storeGaji(Request $request)
    {
        if ($blocked = $this->guard()) {
            return $blocked;
        }

        $request->validate([
            'id'                => 'required|integer|exists:karyawans,id',
            'gaji'              => 'required|numeric|min:0',
            'tunjangan_jabatan' => 'nullable|numeric|min:0',
            'bulan'             => 'required|integer|between:1,12',
            'tahun'             => 'required|integer|min:2000|max:2099',
        ]);

        $k = karyawan::findOrFail($request->id);

        $bulan     = (int) $request->bulan;
        $tahun     = (int) $request->tahun;
        $tunjangan = $request->tunjangan_jabatan ?? 0;

        $now       = Carbon::now()->startOfMonth();
        $bulanLalu = $now->copy()->subMonthNoOverflow();
        $inputDate = Carbon::create($tahun, $bulan, 1)->startOfMonth();

        $isBulanIni  = $inputDate->equalTo($now);
        $isBulanLalu = $inputDate->equalTo($bulanLalu);

        $sudahAdaLogBulanIni = LogGaji::where('id_karyawan', $k->id)
            ->where('bulan', $now->month)
            ->where('tahun', $now->year)
            ->exists();

        $updateKaryawan = $isBulanIni || ($isBulanLalu && !$sudahAdaLogBulanIni);

        DB::transaction(function () use ($k, $request, $updateKaryawan, $tunjangan, $bulan, $tahun) {
            if ($updateKaryawan) {
                $k->update([
                    'gaji'              => $request->gaji,
                    'tunjangan_jabatan' => $tunjangan,
                ]);
            }

            LogGaji::updateOrCreate(
                [
                    'id_karyawan' => $k->id,
                    'bulan'       => $bulan,
                    'tahun'       => $tahun,
                ],
                [
                    'gaji'              => $request->gaji,
                    'tunjangan_jabatan' => $tunjangan,
                ]
            );
        });

        return $this->selesai($request, 'Gaji berhasil diperbarui.');
    }

    private function baseQuery()
    {
        return karyawan::query()
            ->whereNull('resigned_at')
            ->where('status_aktif', '1')
            ->whereNotNull('nip')
            ->where('nip', '!=', '')
            ->where(function ($q) {
                $q->whereNull('jabatan')->orWhere(function ($q) {
                    $q->where('jabatan', '!=', 'Outsource')->where('jabatan', 'not like', 'OL%');
                });
            })
            ->where(function ($q) {
                $q->whereNull('divisi')->orWhere('divisi', '!=', 'Direksi');
            });
    }

    private function terapkanFilter($query, Request $request)
    {
        $kolomDokumen = array_keys(self::DOC_FIELDS);

        return $query
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(function ($q) use ($s) {
                    $q->where('nama_lengkap', 'like', $s)
                        ->orWhere('nip', 'like', $s)
                        ->orWhere('nik', 'like', $s);
                });
            })
            ->when($request->filled('divisi'), fn ($q) => $q->where('divisi', $request->divisi))
            ->when($request->filled('status'), fn ($q) => $q->where('status_karyawan', $request->status))
            ->when(
                in_array($request->pengembangan, self::FILTER_PENGEMBANGAN, true),
                fn ($q) => $this->filterPengembangan($q, $request->pengembangan)
            )
            ->when($request->dokumen === 'lengkap', function ($q) use ($kolomDokumen) {
                foreach ($kolomDokumen as $c) {
                    $q->whereNotNull($c)->where($c, '!=', '');
                }
            })
            ->when($request->dokumen === 'belum', function ($q) use ($kolomDokumen) {
                $q->where(function ($q) use ($kolomDokumen) {
                    foreach ($kolomDokumen as $c) {
                        $q->orWhereNull($c)->orWhere($c, '');
                    }
                });
            });
    }

    private function relasiLog(): array
    {
        return ['logGaji' => fn ($q) => $q->orderBy('tahun')->orderBy('bulan')->orderBy('id')];
    }

    private function punyaPengembangan($k): bool
    {
        $jabatan = mb_strtolower(trim((string) $k->jabatan));

        return $jabatan === 'education manager' || str_contains($jabatan, 'instruktur');
    }

    private function filterPengembangan($query, string $nilai)
    {
        $sertifikasi = User::whereIn('id', Sertifikasi::select('user_id'))
            ->whereNotNull('karyawan_id')
            ->select('karyawan_id');

        $pelatihan = User::whereIn('id', Pelatihan::select('user_id'))
            ->whereNotNull('karyawan_id')
            ->select('karyawan_id');

        $query->where(function ($q) {
            $q->whereRaw('LOWER(jabatan) = ?', ['education manager'])
                ->orWhereRaw('LOWER(jabatan) LIKE ?', ['%instruktur%']);
        });

        return match ($nilai) {
            'sertifikasi' => $query->whereIn('id', $sertifikasi)->whereNotIn('id', $pelatihan),
            'pelatihan'   => $query->whereIn('id', $pelatihan)->whereNotIn('id', $sertifikasi),
            'keduanya'    => $query->whereIn('id', $sertifikasi)->whereIn('id', $pelatihan),
            default       => $query->whereNotIn('id', $sertifikasi)->whereNotIn('id', $pelatihan),
        };
    }

    private function statusPengembangan($kumpulan): array
    {
        $target = collect($kumpulan)->filter(fn ($k) => $this->punyaPengembangan($k));

        if ($target->isEmpty()) {
            return [];
        }

        $petaUser = User::whereIn('karyawan_id', $target->pluck('id'))->pluck('id', 'karyawan_id');
        $idUser = $petaUser->values();

        $punyaSertifikasi = Sertifikasi::whereIn('user_id', $idUser)->distinct()->pluck('user_id')->flip();
        $punyaPelatihan = Pelatihan::whereIn('user_id', $idUser)->distinct()->pluck('user_id')->flip();

        $hasil = [];

        foreach ($target as $k) {
            $uid = $petaUser->get($k->id);
            $s = $uid !== null && $punyaSertifikasi->has($uid);
            $p = $uid !== null && $punyaPelatihan->has($uid);

            $hasil[$k->id] = $s && $p ? 'Keduanya' : ($s ? 'Sertifikasi' : ($p ? 'Pelatihan' : 'Tidak ada'));
        }

        return $hasil;
    }

    private function dataPengembangan($k): array
    {
        $kosong = ['aktif' => false, 'sertifikasi' => [], 'pelatihan' => []];

        if (!$this->punyaPengembangan($k)) {
            return $kosong;
        }

        $kosong['aktif'] = true;
        $userId = User::where('karyawan_id', $k->id)->value('id');

        if (!$userId) {
            return $kosong;
        }

        $sertifikasi = Sertifikasi::where('user_id', $userId)
            ->orderByDesc('tanggal_ujian')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($s) => [
                'id'            => $s->id,
                'nama'          => $s->nama_sertifikat,
                'vendor'        => $s->vendor,
                'tanggal_ujian' => $this->tanggal($s->tanggal_ujian),
                'masa_berlaku'  => $this->masaBerlaku($s),
                'harga_fmt'     => $this->rupiah($s->harga),
                'status'        => $s->status_approval,
                'keterangan'    => $s->keterangan,
                'file'          => $s->bukti_sertifikasi ? basename($s->bukti_sertifikasi) : null,
                'url'           => $this->urlBukti($s->bukti_sertifikasi),
            ])
            ->values();

        $pelatihan = Pelatihan::where('user_id', $userId)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($p) => [
                'id'         => $p->id,
                'nama'       => $p->nama_pelatihan,
                'vendor'     => $p->vendor,
                'periode'    => $this->tanggal($p->tanggal_mulai) . ' - ' . $this->tanggal($p->tanggal_selesai),
                'harga_fmt'  => $this->rupiah($p->harga),
                'status'     => $p->status_approval,
                'keterangan' => $p->keterangan,
                'file'       => $p->bukti_pelatihan ? basename($p->bukti_pelatihan) : null,
                'url'        => $this->urlBukti($p->bukti_pelatihan),
            ])
            ->values();

        return [
            'aktif'       => true,
            'sertifikasi' => $sertifikasi,
            'pelatihan'   => $pelatihan,
        ];
    }

    private function urlBukti($path): ?string
    {
        if (empty($path)) {
            return null;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    private function masaBerlaku($s): string
    {
        if (!$s->tanggal_berlaku_dari && !$s->tanggal_berlaku_sampai) {
            return '-';
        }

        if (!$s->tanggal_berlaku_sampai) {
            return $this->tanggal($s->tanggal_berlaku_dari) . ' - Seumur hidup';
        }

        return $this->tanggal($s->tanggal_berlaku_dari) . ' - ' . $this->tanggal($s->tanggal_berlaku_sampai);
    }

    private function aturanKaryawan(): array
    {
        $aturan = [
            'foto'       => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'email'      => 'nullable|email',
            'keterangan' => 'nullable|string',
        ];

        foreach (self::DATE_FIELDS as $f) {
            $aturan[$f] = 'nullable|date';
        }

        foreach (array_keys(self::DOC_FIELDS) as $f) {
            $aturan[$f] = 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120';
        }

        return $aturan;
    }

    private function simpanBerkas(karyawan $k, Request $request): void
    {
        if ($request->hasFile('foto')) {
            $gambar = $request->file('foto');
            $ext = strtolower((string) ($gambar->extension() ?: 'jpg'));
            $nama = time() . '_' . Str::random(10) . '.' . $ext;
            $gambar->move(public_path('images'), $nama);
            $k->foto = $nama;
        }

        foreach (array_keys(self::DOC_FIELDS) as $kolom) {
            if (!$request->hasFile($kolom)) {
                continue;
            }

            $berkas = $request->file($kolom);
            $ext = strtolower((string) ($berkas->extension() ?: $berkas->getClientOriginalExtension()));
            $nama = time() . '_' . $kolom . '_' . Str::random(10) . '.' . $ext;

            $oldFile = $k->$kolom ? basename((string) $k->$kolom) : null;
            if ($oldFile && is_file(public_path('dokumen/' . $oldFile))) {
                unlink(public_path('dokumen/' . $oldFile));
            }

            $berkas->move(public_path('dokumen'), $nama);
            $k->$kolom = $nama;
        }
    }

    private function selesai(Request $request, string $pesan)
    {
        Cache::forget('mk_summary');
        Cache::forget('mk_reminder');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $pesan]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    private function ringkasan($semua, Carbon $today): array
    {
        $reminder = $this->susunReminder($semua, $today);
        $tenggat = $reminder->whereIn('jenis', ['probation', 'kontrak']);

        return [
            'total'                 => $semua->count(),
            'probation'             => $semua->where('status_karyawan', 'Probation')->count(),
            'kontrak'               => $semua->filter(fn ($k) => str_starts_with((string) $k->status_karyawan, 'Kontrak'))->count(),
            'kartap'                => $semua->where('status_karyawan', 'Kartap')->count(),
            'dokumen_belum_lengkap' => $semua->filter(fn ($k) => $this->dokumenKosong($k)->isNotEmpty())->count(),
            'reminder_pending'      => $reminder->where('status', 'pending')->count(),
            'lewat_tempo'           => $tenggat->where('level', 'late')->count(),
            'jatuh_tempo_30_hari'   => $tenggat->where('level', 'soon')->count(),
            'divisi'                => $semua->pluck('divisi')->filter()->unique()->sort()->values(),
        ];
    }

    private function baris($k, Carbon $today, array $pengembangan = []): array
    {
        $kosong = $this->dokumenKosong($k);
        $total = count(self::DOC_FIELDS);
        $terisi = $total - $kosong->count();
        $basic = $this->basicSalary($k);

        return [
            'id'               => $k->id,
            'initials'         => $this->inisial($k->nama_lengkap),
            'foto_url'         => $k->foto ? asset('images/' . $k->foto) : null,
            'nip'              => $k->nip,
            'nama_lengkap'     => $k->nama_lengkap,
            'divisi'           => $k->divisi,
            'jabatan'          => $k->jabatan,
            'status_karyawan'  => $k->status_karyawan,
            'masa_kerja'       => $this->masaKerja($k),
            'masa_kontrak'     => $this->masaKontrak($k),
            'basic_salary'     => $basic,
            'basic_salary_fmt' => $this->rupiah($basic),
            'pengembangan'     => $pengembangan[$k->id] ?? null,
            'dokumen'          => [
                'terisi' => $terisi,
                'total'  => $total,
                'persen' => (int) round($terisi / $total * 100),
                'kosong' => $kosong,
            ],
            'reminder'         => $this->tenggat($k, $today),
        ];
    }

    private function basicSalary($k): ?int
    {
        $pertama = $k->logGaji->first();

        return $pertama ? (int) $pertama->gaji : null;
    }

    private function dokumenKosong($k)
    {
        return collect(self::DOC_FIELDS)
            ->filter(fn ($label, $kolom) => empty($k->$kolom))
            ->values();
    }

    private function tenggat($k, Carbon $today): array
    {
        $jenis = $deadline = null;

        if ($k->status_karyawan === 'Probation') {
            $jenis = 'Probation';
            $deadline = $k->akhir_probation;
        } elseif (str_starts_with((string) $k->status_karyawan, 'Kontrak')) {
            $jenis = 'Kontrak';
            $deadline = $k->akhir_kontrak;
        }

        $sisaHari = $label = $level = null;

        if ($deadline) {
            $batas = Carbon::parse($deadline)->startOfDay();
            $sisaHari = (int) $today->diffInDays($batas, false);

            if ($sisaHari < 0) {
                $level = 'late';
                $label = 'Lewat ' . abs($sisaHari) . ' hari';
            } elseif ($batas->lte($today->copy()->addMonths(self::REMINDER_BULAN))) {
                $level = 'soon';
                $label = $sisaHari === 0 ? 'Jatuh tempo hari ini' : 'Jatuh tempo ' . $sisaHari . ' hari lagi';
            }
        }

        return [
            'jenis'       => $jenis,
            'jatuh_tempo' => $deadline,
            'sisa_hari'   => $sisaHari,
            'label'       => $label,
            'level'       => $level,
        ];
    }

    private function sudahDitindaklanjuti($k, Carbon $today): bool
    {
        if (empty($k->keterangan)) {
            return false;
        }

        $baris = collect(explode("\n", $k->keterangan))
            ->map(fn ($b) => trim($b))
            ->filter()
            ->reverse();

        foreach ($baris as $log) {
            if (preg_match('/^\[(\d{2})\/(\d{2})\/(\d{4})\]\s+(Sudah update|Pending|Masuk Kartap)/i', $log, $m)) {
                $tgl = Carbon::createFromFormat('d/m/Y', $m[1] . '/' . $m[2] . '/' . $m[3])->startOfDay();

                if ($tgl->lt($today->copy()->subMonths(self::REMINDER_BULAN))) {
                    return false;
                }

                return strtolower($m[4]) !== 'pending' || str_contains(strtolower($log), 'diperpanjang');
            }
        }

        return false;
    }

    private function susunReminder($kumpulan, Carbon $today)
    {
        $hasil = collect();

        foreach ($kumpulan as $k) {
            $dasar = [
                'id'      => $k->id,
                'nama'    => $k->nama_lengkap,
                'jabatan' => $k->jabatan,
                'divisi'  => $k->divisi,
            ];

            $t = $this->tenggat($k, $today);

            if ($t['level'] !== null && !$this->sudahDitindaklanjuti($k, $today)) {
                $hasil->push($dasar + [
                    'jenis'  => strtolower($t['jenis']),
                    'status' => 'pending',
                    'level'  => $t['level'],
                    'judul'  => $t['jenis'] . ' berakhir ' . $this->tanggal($t['jatuh_tempo']),
                    'label'  => $t['label'],
                ]);
            }

            if ($k->awal_tetap) {
                $awal = Carbon::parse($k->awal_tetap)->startOfDay();
                $sisaHari = (int) $today->diffInDays($awal, false);

                if ($sisaHari >= 0 && $awal->lte($today->copy()->addMonths(self::REMINDER_BULAN))) {
                    $hasil->push($dasar + [
                        'jenis'  => 'kartap',
                        'status' => 'pending',
                        'level'  => 'soon',
                        'judul'  => 'Akan diangkat karyawan tetap per ' . $this->tanggal($k->awal_tetap),
                        'label'  => $sisaHari === 0 ? 'Hari ini diangkat Kartap' : 'Kartap dalam ' . $sisaHari . ' hari',
                    ]);
                }
            }

            $terakhir = $k->logGaji->last();

            if ($terakhir && $k->status_karyawan !== 'Probation') {
                $sejak = Carbon::create((int) $terakhir->tahun ?: $today->year, (int) $terakhir->bulan ?: 1, 1);
                $bulan = (int) $sejak->diffInMonths($today);

                if ($bulan >= self::REVIEW_GAJI_BULAN) {
                    $hasil->push($dasar + [
                        'jenis'  => 'gaji',
                        'status' => 'pending',
                        'level'  => 'soon',
                        'judul'  => 'Review gaji',
                        'label'  => 'Gaji terakhir diubah ' . $bulan . ' bulan lalu',
                    ]);
                }
            }
        }

        return $hasil
            ->sortBy(fn ($r) => ['late' => 0, 'soon' => 1, 'done' => 2][$r['level']])
            ->values();
    }

    private function inisial($nama): string
    {
        return collect(preg_split('/\s+/', trim((string) $nama)))
            ->filter()
            ->take(2)
            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }

    private function rupiah($angka): string
    {
        return $angka ? 'Rp ' . number_format((int) $angka, 0, ',', '.') : '-';
    }

    private function tanggal($nilai): string
    {
        return $nilai ? Carbon::parse($nilai)->locale('id')->translatedFormat('j F Y') : '-';
    }

    private function masaKerja($k): string
    {
        return $this->durasi($k->awal_probation ?: $k->awal_kontrak);
    }

    private function masaKontrak($k): string
    {
        if (empty($k->awal_kontrak)) {
            return '-';
        }

        $hariIni = Carbon::today();
        $akhir = $k->akhir_kontrak ? Carbon::parse($k->akhir_kontrak)->startOfDay() : null;

        $sampai = ($akhir && $hariIni->greaterThan($akhir)) ? $akhir : $hariIni;

        return $this->durasi($k->awal_kontrak, $sampai);
    }

    private function durasi($mulai, $sampai = null): string
    {
        if (empty($mulai)) {
            return '-';
        }

        $awal  = Carbon::parse($mulai)->startOfDay();
        $akhir = $sampai ? Carbon::parse($sampai)->startOfDay() : Carbon::today();

        if ($awal->greaterThan($akhir)) {
            return '-';
        }

        $d = (new \DateTimeImmutable($awal->toDateString()))
            ->diff(new \DateTimeImmutable($akhir->toDateString()));

        return "{$d->y} tahun {$d->m} bulan {$d->d} hari";
    }

    private function guard(): ?JsonResponse
    {
        $hr = app(\App\Http\Controllers\HR\HRController::class);

        if (!$hr->isHrd()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if (!$hr->unlocked()) {
            return response()->json(['message' => 'Terkunci.'], 423);
        }

        return null;
    }
}