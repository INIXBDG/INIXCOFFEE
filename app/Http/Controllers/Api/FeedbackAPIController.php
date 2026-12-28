<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Nilaifeedback;
use App\Models\RKM;
use App\Models\souvenir;
use App\Models\souvenirpeserta;
use App\Models\souvenirinhouse;
use App\Support\CacheRegistry;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use App\Models\Registrasi;


class FeedbackAPIController extends Controller
{
    public function index()
    {
        $grouped = Feedback::cachedGrouped();
        $souvenir = souvenir::cachedAll();

        return response()->json([
            'sales' => $grouped->get('Sales', collect())->values(),
            'materi' => $grouped->get('Materi', collect())->values(),
            'pelayanan' => $grouped->get('Pelayanan', collect())->values(),
            'fasilitas' => $grouped->get('Fasilitas Laboratium', collect())->values(),
            'instruktur' => $grouped->get('Instruktur', collect())->values(),
            'umum' => $grouped->get('Umum', collect())->values(),
            'souvenir' => $souvenir,
        ]);
    }

    public function cekFeedback(Request $request)
    {
        $id_regist = (string) $request->input('id_regist', '');
        $exists = $id_regist !== '' && Nilaifeedback::where('id_regist', $id_regist)->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'title' => 'Mohon Maaf',
                'text' => 'Anda sudah mengisi feedback ini!',
            ], 500);
        }

        return response()->json([
            'status' => 'success',
            'title' => 'Selamat!',
            'text' => 'Lanjut Feedback!',
        ], 200);
    }

    public function cekFeedbackRKM(Request $request)
    {
        $startDate = Carbon::now()->subMonth()->startOfMonth()->toDateString();
        $endDate = Carbon::now()->addMonth()->endOfMonth()->toDateString();
        $id = $request->input('id');

        if (empty($id)) {
            return response()->json([
                'rkm' => [],
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);
        }

        $peserta = Registrasi::with([
            'peserta:id,nama,email',
            'rkm:id,materi_key,perusahaan_key,tanggal_awal,tanggal_akhir,metode_kelas,event,instruktur_key,instruktur_key2,asisten_key,status,deleted_at',
            'materi:id,nama_materi',
        ])
            ->where('id_peserta', (string) $id)
            ->whereHas('rkm', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('tanggal_awal', [$startDate, $endDate]);
                $query->whereNull('deleted_at');
            })
            ->get();

        return response()->json([
            'rkm' => $peserta,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_regist' => 'required',
            'id_rkm'    => 'required',
        ]);

        $data = $request->all();

        // =========================
        // HANDLE I*b
        // =========================
        if (is_null($data['I1b'] ?? null)) {
            foreach (['I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b'] as $key) {
                $data[$key] = null;
            }
        } else {
            foreach (['I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b'] as $key) {
                if (is_null($data[$key] ?? null)) {
                    $data[$key] = '4';
                }
            }
        }

        // =========================
        // HANDLE I*as
        // =========================
        if (is_null($data['I1as'] ?? null)) {
            foreach (['I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as'] as $key) {
                $data[$key] = null;
            }
        } else {
            foreach (['I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as'] as $key) {
                if (is_null($data[$key] ?? null)) {
                    $data[$key] = '4';
                }
            }
        }

        // =========================
        // HANDLE KELAS & ATURAN P8
        // =========================
        $rkm = isset($data['id_rkm']) ? RKM::find($data['id_rkm']) : null;
        $metodeKelas = $rkm?->metode_kelas ?? ($data['kelas'] ?? '');
        $isVirtual = strtolower(trim((string) $metodeKelas)) === 'virtual';

        // P8 hanya berlaku untuk Event = Kelas dan Metode Kelas = Offline
        if (!Nilaifeedback::supportsP8($rkm)) {
            $data['P8'] = null;
        }

        foreach ($data as $key => $value) {

            if (is_null($value)) {

                // U1 & U2 selalu "-"
                if (in_array($key, ['U1', 'U2'])) {
                    $data[$key] = '-';
                    continue;
                }

                if (!$isVirtual) {
                    // OFFLINE / INHOUSE

                    // field yang boleh tetap null
                    $allowedNull = [
                        'I1b','I2b','I3b','I4b','I5b','I6b','I7b','I8b',
                        'I1as','I2as','I3as','I4as','I5as','I6as','I7as','I8as',
                        'P7','P3','P8','F4','M4', // M4 Ditambahkan
                    ];

                    if (!in_array($key, $allowedNull)) {
                        $data[$key] = '4';
                    }
                }

                // kalau virtual → biarkan null
            }
        }

        // =========================
        // VALIDASI DUPLIKAT
        // =========================
        $nilaiFeedback = Nilaifeedback::where('id_regist', (string) $data['id_regist'])
            ->where('id_rkm', (string) $data['id_rkm'])
            ->exists();

        if ($nilaiFeedback) {
            return response()->json([
                'status' => 'error',
                'title' => 'Mohon Maaf',
                'text' => 'Anda sudah mengisi feedback!',
            ], 500);
        }

        Nilaifeedback::create($data);
        Cache::forget('api:feedbacks:' . now()->year);

        return response()->json([
            'status' => 'success',
            'title' => 'Selamat!',
            'text' => 'Terimakasih sudah mengisi feedback!',
        ], 200);
    }

    public function storeSouvenir(Request $request)
    {
        $id_regist = trim((string) $request->input('id_regist', ''));
        $id_rkm = trim((string) $request->input('id_rkm', ''));
        $souveniran = trim((string) $request->input('souvenir', ''));

        if ($souveniran === '') {
            return response()->json([
                'status' => 'error',
                'code' => 'souvenir_required',
                'title' => 'Mohon Maaf!',
                'text' => 'Anda belum memilih souvenir, silakan pilih souvenir terlebih dahulu!',
            ], 422);
        }

        if ($id_regist === '' || $id_rkm === '') {
            return response()->json([
                'status' => 'error',
                'code' => 'invalid_request',
                'title' => 'Mohon Maaf!',
                'text' => 'Data peserta atau kelas tidak valid, silakan muat ulang halaman.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($id_rkm, $id_regist, $souveniran) {
                // Fast-path cek klaim ganda tanpa lockForUpdate() untuk menghindari gap-lock deadlock
                // antar peserta berbeda di RKM yang sama; race condition peserta sama dijaga UNIQUE (id_rkm, id_regist).
                $alreadyExists = souvenirpeserta::where('id_rkm', $id_rkm)
                    ->where('id_regist', $id_regist)
                    ->exists();

                if ($alreadyExists) {
                    return 'duplicate';
                }

                $souvenir = souvenir::where('nama_souvenir', $souveniran)
                    ->lockForUpdate()
                    ->first();

                if (!$souvenir || (int) $souvenir->stok <= 0) {
                    return 'unavailable';
                }

                $affected = souvenir::where('id', $souvenir->id)
                    ->whereRaw('CAST(stok AS SIGNED) > 0')
                    ->decrement('stok');

                if ($affected === 0) {
                    return 'unavailable';
                }

                souvenirpeserta::create([
                    'id_souvenir' => $souvenir->id,
                    'id_rkm' => $id_rkm,
                    'id_regist' => $id_regist,
                ]);

                return 'ok';
            }, 3);
        } catch (QueryException $e) {
            if ($this->isDuplicateEntryException($e)) {
                $result = 'duplicate';
            } else {
                throw $e;
            }
        }

        if ($result === 'duplicate') {
            return response()->json([
                'status' => 'error',
                'code' => 'duplicate',
                'title' => 'Mohon Maaf',
                'text' => 'Anda sudah mengisi feedback/souvenir ini, silahkan ke halaman utama!',
            ], 422);
        }

        if ($result === 'unavailable') {
            return response()->json([
                'status' => 'error',
                'code' => 'out_of_stock',
                'title' => 'Mohon Maaf!',
                'text' => 'Stok souvenir yang dipilih sedang habis, silakan pilih souvenir lain.',
            ], 422);
        }

        Cache::forget(souvenir::CACHE_KEY);
        CacheRegistry::bumpSouvenirVersion();

        return response()->json([
            'status' => 'success',
            'title' => 'Selamat!',
            'text' => 'Terimakasih sudah mengisi Feedback ini, Silahkan ke halaman utama!',
        ], 200);
    }

    private function isDuplicateEntryException(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? $e->getCode();
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return (string) $sqlState === '23000' && $driverCode === 1062;
    }

    public function cekSouvenir($id, $ids)
    {
        $sopenir = souvenirpeserta::where('id_rkm', $id)->where('id_regist', $ids)->first();
        $rkm = RKM::findOrFail($id); // findOrFail sudah melempar 404 kalau data tidak ada

        if (!$rkm->souvenir) {
            return response()->json([
                'status' => 'skipped',
                'title' => 'Selamat!',
                'text' => 'Terimakasih sudah mengisi Feedback ini, Silahkan ke halaman utama!',
            ], 500);
        }

        if ($sopenir) {
            return response()->json([
                'status' => 'error',
                'title' => 'Mohon Maaf',
                'text' => 'Anda sudah mengisi feedback/souvenir ini, silahkan ke halaman utama!',
            ], 500);
        }

        $harga_jual = intval($rkm->harga_jual);

        $adaAllItem = souvenir::where('nama_souvenir', 'All Item')
            ->where('min_harga_pelatihan', '<=', $harga_jual)
            ->where('max_harga_pelatihan', '>=', $harga_jual)
            ->exists();

        if ($adaAllItem) {
            $souvenirs = souvenir::where('nama_souvenir', '!=', 'All Item')
                ->where('nama_souvenir', '!=', 'TEST')
                ->where('stok', '>', 0)
                ->orderBy('min_harga_pelatihan', 'asc')
                ->get();
        } else {
            $souvenirs = souvenir::where('min_harga_pelatihan', '<=', $harga_jual)
                ->where('max_harga_pelatihan', '>=', $harga_jual)
                ->where('stok', '>', 0)
                ->orderBy('min_harga_pelatihan', 'asc')
                ->get();

            // Fallback kalau tidak ada tier yang cocok
            if ($souvenirs->isEmpty()) {
                $souvenirs = souvenir::whereBetween('min_harga_pelatihan', [6000000, 15000000])
                    ->where('stok', '>', 0)
                    ->orderBy('min_harga_pelatihan', 'asc')
                    ->get();
            }
        }

        // =======================================================
        // Grouping souvenir berdasarkan nama + size
        // =======================================================
        $groupedSouvenirs = [];

        foreach ($souvenirs as $souvenir) {
            $namaBase = explode(' - ', $souvenir->nama_souvenir);
            $baseName = $namaBase[0];
            $size = isset($namaBase[1]) ? trim($namaBase[1]) : null;

            if (!isset($groupedSouvenirs[$baseName])) {
                $groupedSouvenirs[$baseName] = [
                    'nama_souvenir' => $baseName,
                    'harga' => $souvenir->harga,
                    'min_harga_pelatihan' => $souvenir->min_harga_pelatihan,
                    'max_harga_pelatihan' => $souvenir->max_harga_pelatihan,
                    'stok' => 0,
                    'foto' => base64_encode($souvenir->blob_foto ?? ''),
                    'sizes' => [],
                ];
            }

            // Total stok = jumlah semua size
            $groupedSouvenirs[$baseName]['stok'] += (int) $souvenir->stok;

            if ($size) {
                $groupedSouvenirs[$baseName]['sizes'][] = [
                    'size' => $size,
                    'stok' => (int) $souvenir->stok,
                ];
            }
        }

        return response()->json(array_values($groupedSouvenirs));
    }
}
