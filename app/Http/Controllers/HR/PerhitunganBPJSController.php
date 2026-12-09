<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\karyawan;
use App\Models\LogGaji;
use App\Models\TunjanganKaryawan;
use App\Models\PerhitunganTunjanganHR;
use App\Models\Pph21Karyawan;
use App\Models\BpjsChangeLog;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;

/**
 * Perhitungan BPJS (HR.payroll.indexPerhitungan): CRUD perhitungan,
 * status BPJS karyawan, statistik, export, dan isi otomatis.
 */
class PerhitunganBPJSController extends Controller
{
    private const BPJS_TK_FIELDS = [
        'jht_perusahaan',
        'jkm_perusahaan',
        'jkk_perusahaan',
        'jp_perusahaan',
        'jht_karyawan',
        'jp_karyawan',
    ];

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View HR|Managament Gaji');
    }

    /* ------------------------------------------------------------------ *
     |  Query & aturan kelayakan BPJS
     * ------------------------------------------------------------------ */

    private function isBpjsEligible(karyawan $karyawan): bool
    {
        if ((int) $karyawan->id === 2) {
            return true;
        }

        if (in_array((int) $karyawan->id, [1, 3], true)) {
            return false;
        }

        $jabatan = strtolower(trim((string) $karyawan->jabatan));
        if (
            str_contains($jabatan, 'direksi')
            || str_contains($jabatan, 'direktur')
            || str_contains($jabatan, 'komisaris')
            || $jabatan === 'outsource'
            || $jabatan === 'pilih jabatan'
        ) {
            return false;
        }

        return !str_starts_with(strtoupper((string) $karyawan->kode_karyawan), 'OL')
            && !empty($karyawan->nip);
    }

    private function bpjsKaryawanQuery()
    {
        return karyawan::with('divisi')
            ->where(function ($query) {
                $query->where('status_aktif', '1')
                    ->orWhereNotNull('resigned_at');
            })
            ->whereNotNull('nip')
            ->where(function ($query) {
                $query->where('id', 2)
                    ->orWhere(function ($query) {
                        $query->whereRaw("LOWER(COALESCE(jabatan, '')) NOT LIKE ?", ['%direksi%'])
                            ->whereRaw("LOWER(COALESCE(jabatan, '')) NOT LIKE ?", ['%direktur%'])
                            ->whereRaw("LOWER(COALESCE(jabatan, '')) NOT LIKE ?", ['%komisaris%'])
                            ->whereNotIn('jabatan', ['Outsource', 'Pilih Jabatan']);
                    });
            })
            ->whereNotIn('id', [1, 3])
            ->where(function ($query) {
                $query->whereNull('kode_karyawan')
                    ->orWhere('kode_karyawan', 'NOT LIKE', 'OL%');
            });
    }

    private function bukanPermanen($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('bpjs_status')
                ->orWhere('bpjs_status', '!=', 'permanent');
        });
    }

    private function bpjsTampilPadaPeriode($k, int $bulan, int $tahun): bool
    {
        if (($k->bpjs_status ?: 'active') !== 'permanent') {
            return true;
        }

        if (empty($k->resigned_at) || empty($k->bpjs_status_changed_at)) {
            return false;
        }

        $batas = Carbon::parse($k->bpjs_status_changed_at)->startOfMonth();
        $periode = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();

        return $periode->lte($batas);
    }

    private function bpjsLayak($k, int $bulan, int $tahun): bool
    {
        return $this->isBpjsEligible($k)
            && ((string) $k->status_aktif === '1' || !empty($k->resigned_at))
            && $this->bpjsTampilPadaPeriode($k, $bulan, $tahun);
    }

    private function terapkanModeBpjs(array $a, ?string $status): array
    {
        if ($status === 'suspended') {
            foreach (self::BPJS_TK_FIELDS as $f) {
                $a[$f] = 0;
            }
        }

        $a['total_bpjstk_perusahaan'] = (int) ($a['jht_perusahaan'] ?? 0) + (int) ($a['jkm_perusahaan'] ?? 0) + (int) ($a['jkk_perusahaan'] ?? 0) + (int) ($a['jp_perusahaan'] ?? 0);
        $a['total_bpjstk_karyawan'] = (int) ($a['jht_karyawan'] ?? 0) + (int) ($a['jp_karyawan'] ?? 0);
        $a['total_bpjs_perusahaan'] = $a['total_bpjstk_perusahaan'] + (int) ($a['bpjs_kes_perusahaan'] ?? 0);
        $a['total_bpjs_karyawan'] = $a['total_bpjstk_karyawan'] + (int) ($a['bpjs_kes_karyawan'] ?? 0);

        $potLain = (float) (($a['total_potongan_lain'] ?? null) ?? ($a['potongan_pph21'] ?? 0));
        $thpKotor = (float) ($a['gaji_pokok'] ?? 0) + (float) ($a['total_tunjangan'] ?? 0);

        $a['total_potongan_lain'] = $potLain;
        $a['thp_kotor'] = $thpKotor;
        $a['thp_bersih'] = $thpKotor - $a['total_bpjs_karyawan'] - (float) ($a['biaya_tanggungan'] ?? 0) - $potLain;
        $a['total_biaya_perusahaan'] = $thpKotor + $a['total_bpjs_perusahaan'];

        return $a;
    }

    private function sinkronkanPayrollStatus($k, string $statusLama, string $statusBaru): void
    {
        $perluMatikan = $statusBaru === 'suspended';
        $perluHidupkan = $statusBaru === 'active' && $statusLama === 'suspended';

        if (!$perluMatikan && !$perluHidupkan) {
            return;
        }

        $batas = (now()->year * 12) + now()->month;

        $rows = PerhitunganTunjanganHR::where('karyawan_id', $k->id)->get()
            ->filter(fn($p) => (((int) $p->tahun * 12) + (int) $p->bulan) >= $batas);

        foreach ($rows as $p) {
            $a = [
                'gaji_pokok' => $p->gaji_pokok,
                'total_tunjangan' => $p->total_tunjangan,
                'jht_perusahaan' => $p->jht_perusahaan,
                'jkm_perusahaan' => $p->jkm_perusahaan,
                'jkk_perusahaan' => $p->jkk_perusahaan,
                'jp_perusahaan' => $p->jp_perusahaan,
                'jht_karyawan' => $p->jht_karyawan,
                'jp_karyawan' => $p->jp_karyawan,
                'bpjs_kes_perusahaan' => $p->bpjs_kes_perusahaan,
                'bpjs_kes_karyawan' => $p->bpjs_kes_karyawan,
                'biaya_tanggungan' => $p->biaya_tanggungan,
                'potongan_pph21' => $p->potongan_pph21,
                'total_potongan_lain' => $p->total_potongan_lain,
            ];

            if ($perluHidupkan) {
                $h = $this->calculateBPJSPerhitungan($p->salary_bpjstk, $p->umk_bandung);
                foreach (self::BPJS_TK_FIELDS as $f) {
                    $a[$f] = $h[$f];
                }
            }

            $a = $this->terapkanModeBpjs($a, $statusBaru);
            $p->update($a);
        }
    }

    /* ------------------------------------------------------------------ *
     |  Halaman & CRUD perhitungan
     * ------------------------------------------------------------------ */

    public function indexPerhitungan(Request $request)
    {
        $karyawans = $this->bukanPermanen($this->bpjsKaryawanQuery())
            ->whereNot('jabatan', 'Pilih Jabatan')
            ->whereNot('jabatan', 'Outsource')
            ->whereNot('divisi', 'Pilih Divisi')
            ->whereNotNull('nip')
            ->orderBy('nama_lengkap')
            ->get();

        $divisiList = $karyawans
            ->map(fn($k) => $this->divisiName($k))
            ->filter(fn($d) => $d && $d !== '-')
            ->unique()
            ->sort()
            ->values();

        $payrollKaryawanIds = PerhitunganTunjanganHR::pluck('karyawan_id')->unique();

        $totalKaryawan = $karyawans->count();
        $sudahPayroll = $karyawans->pluck('id')->intersect($payrollKaryawanIds)->count();
        $belumPayroll = $totalKaryawan - $sudahPayroll;

        $bulanSekarang = (int) date('n');
        $tahunSekarang = (int) date('Y');

        $allLogGaji = LogGaji::whereIn('id_karyawan', $karyawans->pluck('id'))->get()->groupBy('id_karyawan');

        $totalGaji = 0;
        foreach ($karyawans as $emp) {
            $employeeLogs = $allLogGaji->get($emp->id, collect());
            $totalGaji += $this->getGajiPokokFromLogs($employeeLogs, $bulanSekarang, $tahunSekarang);
        }

        return view('HR.PerhitunganBPJS.index', compact(
            'karyawans', 'divisiList', 'totalKaryawan',
            'sudahPayroll', 'belumPayroll', 'totalGaji'
        ));
    }

    public function getKaryawanDataPerhitungan(Request $request)
    {
        $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => 'nullable|integer',
        ]);

        [$bulan, $tahun] = $this->currentPeriod($request);

        $karyawan = karyawan::with('divisi')->findOrFail($request->karyawan_id);
        if (!$this->isBpjsEligible($karyawan)) {
            return $this->respondError('Jabatan Direksi atau Direksi/komisaris tidak masuk perhitungan BPJS, kecuali Ray Manurung.');
        }
        if (($karyawan->bpjs_status ?: 'active') === 'permanent') {
            return $this->respondError('BPJS karyawan sudah dinonaktifkan permanen. Aktifkan kembali sebelum membuat atau mengubah perhitungan.');
        }
        $pph21Data = Pph21Karyawan::where('karyawan_id', $karyawan->id)->first();
        $employeeLogs = LogGaji::where('id_karyawan', $karyawan->id)->get();
        $gajiDasar = (int) $this->getGajiPokokFromLogs($employeeLogs, $bulan, $tahun);

        $gaji = (int) round($this->getSalaryComponentsFromLogs($employeeLogs, $bulan, $tahun)['gaji']);
        $pph21Setup = 0;
        if ($pph21Data && $pph21Data->ptkp) {
            // Perhitungan PPh 21 (TER) ada di PphController
            $pph21Setup = app(PphController::class)->hitungPph21Bulanan($gaji, $pph21Data->ptkp);
        }
        $existing = $this->latestPayrollOf($karyawan->id, $bulan, $tahun);

        $tunjanganRows = $this->latestTunjanganByKaryawan([$karyawan->id], $bulan, $tahun)->get($karyawan->id, collect());
        $tunjanganDetail = $this->tunjanganDetailFromRows($tunjanganRows);
        $tunjanganSource = empty($tunjanganDetail) ? 'kosong' : 'tunjangan';

        if ($existing && !empty($existing->tunjangan_detail)) {
            $tunjanganDetail = $existing->tunjangan_detail;
            $tunjanganSource = 'payroll';
        }

        $defaultGajiPokok = (int) ($existing->gaji_pokok ?? $gajiDasar);
        $defaultUmk = (int) (($existing->umk_bandung ?? 0) ?: 2100000);
        $defaultSalaryBpjstk = (int) (($existing->salary_bpjstk ?? 0) ?: $defaultGajiPokok);

        $pphSource = 'kosong';
        $pphValue = 0;
        if ($pph21Data && (int) $pph21Data->total_pph > 0) {
            $pphValue = (int) $pph21Data->total_pph;
            $pphSource = 'pph21';
        } elseif ($pph21Setup > 0) {
            $pphValue = $pph21Setup;
            $pphSource = 'setup';
        }

        $keepBpjs = (bool) $existing;
        $bpjs = $existing ? [
            'jht_perusahaan' => (int) $existing->jht_perusahaan,
            'jkm_perusahaan' => (int) $existing->jkm_perusahaan,
            'jkk_perusahaan' => (int) $existing->jkk_perusahaan,
            'jp_perusahaan' => (int) $existing->jp_perusahaan,
            'bpjs_kes_perusahaan' => (int) $existing->bpjs_kes_perusahaan,
            'jht_karyawan' => (int) $existing->jht_karyawan,
            'jp_karyawan' => (int) $existing->jp_karyawan,
            'bpjs_kes_karyawan' => (int) $existing->bpjs_kes_karyawan,
            'biaya_tanggungan' => (int) $existing->biaya_tanggungan,
        ] : null;

        $info = $existing
            ? 'Data payroll karyawan ini sudah ada dan dipakai apa adanya. Ubah hanya bagian yang berubah, lalu update.'
            : 'Data payroll belum ada. Nilai awal diambil dari data Tunjangan dan perhitungan BPJS otomatis. Cukup disimpan sekali.';

        return response()->json([
            'success' => true,
            'mode' => $existing ? 'update' : 'create',
            'info' => $info,
            'keep_bpjs' => $keepBpjs,
            'bpjs' => $bpjs,
            'karyawan' => [
                'id' => $karyawan->id,
                'nip' => $karyawan->nip ?? '-',
                'nama' => $karyawan->nama_lengkap,
                'jabatan' => $karyawan->jabatan ?? '-',
                'divisi' => $this->divisiName($karyawan),
                'gaji_pokok' => $defaultGajiPokok,
                'salary_bpjstk' => $defaultSalaryBpjstk,
                'umk_bandung' => $defaultUmk,
                'pph21_bulanan' => $pphValue,
                'pph21_source' => $pphSource,
                'has_pph21' => (bool) $pph21Data,
            ],
            'tunjangan_detail' => $tunjanganDetail,
            'tunjangan_source' => $tunjanganSource,
            'has_tunjangan' => !empty($tunjanganDetail),
            'bpjs_status' => $karyawan->bpjs_status ?: 'active',
            'existing_payroll' => $existing ? [
                'id' => $existing->id,
                'status' => $existing->status,
            ] : null,
        ]);
    }

    private function normalizeTunjangan($tunjangan)
    {
        $result = [];

        foreach ((array) $tunjangan as $t) {
            $total = (int) ($t['total'] ?? 0);
            $nama = trim($t['nama'] ?? '');

            if ($total <= 0 && $nama === '') {
                continue;
            }

            $result[] = [
                'jenis_tunjangan_id' => isset($t['jenis_tunjangan_id']) && $t['jenis_tunjangan_id'] !== '' ? (int) $t['jenis_tunjangan_id'] : null,
                'nama' => $nama !== '' ? $nama : 'Lainnya',
                'total' => $total,
            ];
        }

        return $result;
    }

    public function storePerhitungan(Request $request)
    {
        $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => 'nullable|integer',
            'gaji_pokok' => 'required|numeric|min:0',
            'salary_bpjstk' => 'required|numeric|min:0',
            'umk_bandung' => 'required|numeric|min:0',
            'biaya_tanggungan' => 'nullable|numeric|min:0',
            'tunjangan' => 'nullable|array',
            'tunjangan.*.jenis_tunjangan_id' => 'nullable',
            'tunjangan.*.nama' => 'nullable|string',
            'tunjangan.*.total' => 'nullable|numeric',
        ]);

        [$bulan, $tahun] = $this->currentPeriod($request);

        DB::beginTransaction();
        try {
            $karyawan = karyawan::whereKey($request->karyawan_id)->lockForUpdate()->first();
            if (!$karyawan) {
                DB::rollBack();
                return $this->respondError('Karyawan tidak ditemukan!');
            }
            if (!$this->isBpjsEligible($karyawan)) {
                DB::rollBack();
                return $this->respondError('Jabatan Direksi atau komisaris tidak masuk perhitungan BPJS, kecuali Ray Manurung.');
            }
            if ($karyawan->jabatan === 'Outsource' || $karyawan->jabatan === 'Pilih Jabatan') {
                DB::rollBack();
                return $this->respondError('Karyawan dengan jabatan ini tidak masuk perhitungan BPJS!');
            }
            if (str_starts_with($karyawan->kode_karyawan ?? '', 'OL')) {
                DB::rollBack();
                return $this->respondError('Karyawan outsource (OL) tidak masuk perhitungan BPJS!');
            }
            if (empty($karyawan->nip)) {
                DB::rollBack();
                return $this->respondError('Karyawan tanpa NIP tidak masuk perhitungan BPJS!');
            }
            if (($karyawan->bpjs_status ?: 'active') === 'permanent') {
                DB::rollBack();
                return $this->respondError('BPJS karyawan sudah dinonaktifkan permanen. Aktifkan kembali sebelum membuat perhitungan.');
            }

            $attrs = $this->buildPayrollAttributes($request, $karyawan);
            $existing = PerhitunganTunjanganHR::withTrashed()
                ->where('karyawan_id', $karyawan->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $oldData = $existing->toArray();
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $attrs['updated_by'] = Auth::id();
                $existing->update($attrs);
                $this->logManualChanges($oldData, $existing->fresh(), $karyawan->id);
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Payroll berhasil diupdate!',
                    'data' => $existing->fresh()->load(['karyawan.divisi', 'createdBy']),
                ]);
            }

            $perhitungan = PerhitunganTunjanganHR::create(array_merge($attrs, [
                'karyawan_id' => $request->karyawan_id,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'status' => 'calculated',
                'created_by' => Auth::id(),
            ]));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payroll berhasil dibuat!',
                'data' => $perhitungan->load(['karyawan.divisi', 'createdBy']),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            if ((int) $e->errorInfo[1] === 1062) {
                return $this->respondError('Data periode ini sudah tersimpan. Silakan muat ulang halaman, lalu gunakan tombol Update.');
            }
            return $this->respondError('Terjadi kesalahan: ' . $e->getMessage());
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->respondError('Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function getAllLogsPerhitungan()
    {
        $logs = BpjsChangeLog::with(['karyawan', 'changedBy'])
            ->orderBy('created_at', 'desc')
            ->get();

        $grouped = [];
        foreach ($logs as $log) {
            $karyawanId = $log->karyawan_id;
            if (!isset($grouped[$karyawanId])) {
                $grouped[$karyawanId] = [
                    'karyawan_id' => $karyawanId,
                    'karyawan_nama' => $log->karyawan->nama_lengkap ?? 'Unknown',
                    'logs' => []
                ];
            }
            $grouped[$karyawanId]['logs'][] = [
                'field_name' => $log->field_name,
                'old_value' => $log->old_value,
                'new_value' => $log->new_value,
                'description' => $log->description,
                'changed_by' => $log->changedBy?->name ?? 'System',
                'changed_at' => $log->created_at?->format('d/m/Y H:i'),
                'bulan' => $log->bulan,
                'tahun' => $log->tahun,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => array_values($grouped)
        ]);
    }

    public function showPerhitungan($id)
    {
        $perhitungan = PerhitunganTunjanganHR::with(['karyawan.divisi', 'createdBy', 'updatedBy'])->findOrFail($id);

        $tunjanganList = TunjanganKaryawan::where('id_karyawan', $perhitungan->karyawan_id)
            ->where('bulan', $perhitungan->bulan)
            ->where('tahun', $perhitungan->tahun)
            ->with('jenistunjangan')
            ->get();

        $logs = BpjsChangeLog::where('karyawan_id', $perhitungan->karyawan_id)
            ->with('changedBy')
            ->orderBy('created_at', 'desc')
            ->get();

        $groupedLogs = [];
        foreach ($logs as $log) {
            $dateKey = $log->created_at?->format('Y-m-d H:i') ?? 'Unknown';
            $bulanName = \Carbon\Carbon::create()->month($log->bulan)->translatedFormat('F');
            $groupKey = $dateKey . '_' . $log->tahun . '_' . str_pad($log->bulan, 2, '0', STR_PAD_LEFT);

            if (!isset($groupedLogs[$groupKey])) {
                $groupedLogs[$groupKey] = [
                    'waktu' => $log->created_at?->format('d/m/Y H:i'),
                    'bulan' => $bulanName,
                    'tahun' => $log->tahun,
                    'changed_by' => $log->changedBy?->name ?? 'System',
                    'details' => []
                ];
            }
            $groupedLogs[$groupKey]['details'][] = [
                'field_name' => $log->field_name,
                'old_value' => $log->old_value,
                'new_value' => $log->new_value,
                'description' => $log->description,
            ];
        }
        $changeLogs = array_values($groupedLogs);

        return response()->json([
            'success' => true,
            'data' => $perhitungan,
            'tunjangan' => $tunjanganList,
            'change_logs' => $changeLogs,
        ]);
    }

    public function updatePerhitungan(Request $request, $id)
    {
        $perhitungan = PerhitunganTunjanganHR::findOrFail($id);
        $bpjsStatus = $perhitungan->karyawan?->bpjs_status ?: 'active';
        if (!$perhitungan->karyawan || !$this->isBpjsEligible($perhitungan->karyawan)) {
            return $this->respondError('Karyawan ini tidak masuk perhitungan BPJS.');
        }
        if ($bpjsStatus === 'permanent') {
            return $this->respondError('BPJS karyawan sudah dinonaktifkan permanen. Aktifkan kembali sebelum mengubah perhitungan.');
        }

        $request->validate([
            'gaji_pokok' => 'required|numeric|min:0',
            'salary_bpjstk' => 'required|numeric|min:0',
            'umk_bandung' => 'required|numeric|min:0',
            'biaya_tanggungan' => 'nullable|numeric|min:0',
            'tunjangan' => 'nullable|array',
            'tunjangan.*.jenis_tunjangan_id' => 'nullable',
            'tunjangan.*.nama' => 'nullable|string',
            'tunjangan.*.total' => 'nullable|numeric',
        ]);

        DB::beginTransaction();
        try {
            $oldData = $perhitungan->toArray();

            $attrs = $this->buildPayrollAttributes($request, $perhitungan->karyawan, $perhitungan->umk_bandung);
            $attrs['updated_by'] = Auth::id();

            $perhitungan->update($attrs);

            $this->logManualChanges($oldData, $perhitungan->fresh(), $perhitungan->karyawan_id);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payroll berhasil diupdate!',
                'data' => $perhitungan->fresh()->load(['karyawan.divisi', 'createdBy']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondError('Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroyPerhitungan($id)
    {
        $perhitungan = PerhitunganTunjanganHR::findOrFail($id);

        DB::beginTransaction();
        try {
            $perhitungan->delete();
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Payroll berhasil dihapus!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondError('Gagal menghapus: ' . $e->getMessage());
        }
    }

    public function deleteAll(Request $request)
    {
        try {
            $deleted = PerhitunganTunjanganHR::query()->delete();

            return response()->json([
                'success' => true,
                'message' => "Berhasil menghapus {$deleted} data perhitungan.",
                'stats' => [
                    'sudah' => 0,
                    'belum' => karyawan::query()
                        ->where('status_aktif', '1')
                        ->count(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* ------------------------------------------------------------------ *
     |  Data tabel & statistik
     * ------------------------------------------------------------------ */

    public function getPayrollDataPerhitungan(Request $request)
    {
        $bulan = $request->get('bulan');
        $tahun = $request->get('tahun');
        $divisi = $request->get('divisi');
        $status = $request->get('status');

        $targetBulan = (int) ($bulan ?: date('n'));
        $targetTahun = (int) ($tahun ?: date('Y'));

        $karyawans = $this->bpjsKaryawanQuery()
            ->whereNot('jabatan', 'Outsource')
            ->whereNot('jabatan', 'Pilih Jabatan')
            ->whereNotNull('nip')
            ->with('divisi')
            ->orderBy('nama_lengkap')
            ->get()
            ->filter(fn($k) => $this->bpjsTampilPadaPeriode($k, $targetBulan, $targetTahun))
            ->values();

        $payrollQuery = PerhitunganTunjanganHR::with(['createdBy'])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderByDesc('id');
        if ($bulan) {
            $payrollQuery->where('bulan', $bulan);
        }
        if ($tahun) {
            $payrollQuery->where('tahun', $tahun);
        }

        $payrollByKaryawan = $payrollQuery->get()->unique('karyawan_id')->keyBy('karyawan_id');

        $allLogGaji = LogGaji::whereIn('id_karyawan', $karyawans->pluck('id'))->get()->groupBy('id_karyawan');

        $noPayrollIds = $karyawans->pluck('id')->diff($payrollByKaryawan->keys())->values()->all();
        $tunjanganTerbaru = $this->latestTunjanganByKaryawan($noPayrollIds, $targetBulan, $targetTahun);

        $rows = [];

        foreach ($karyawans as $emp) {
            if ($divisi && $this->divisiName($emp) !== $divisi) {
                continue;
            }

            $payroll = $payrollByKaryawan->get($emp->id);

            if ($status === 'sudah' && !$payroll) {
                continue;
            }
            if ($status === 'belum' && $payroll) {
                continue;
            }

            $tunjanganData = null;
            if ($payroll) {
                $detail = $payroll->tunjangan_detail ?? [];
                $tunjanganData = [
                    'total' => (int) ($payroll->total_tunjangan ?? array_sum(array_column($detail, 'total'))),
                    'source' => 'payroll',
                    'detail' => $detail,
                ];
            } else {
                $detail = $this->tunjanganDetailFromRows($tunjanganTerbaru->get($emp->id, collect()));
                if (!empty($detail)) {
                    $tunjanganData = [
                        'total' => array_sum(array_column($detail, 'total')),
                        'source' => 'tunjangan_karyawan',
                        'detail' => $detail,
                    ];
                }
            }

            $employeeLogs = $allLogGaji->get($emp->id, collect());
            $gajiPokok = $payroll ? (int) $payroll->gaji_pokok : (int) $this->getGajiPokokFromLogs($employeeLogs, $targetBulan, $targetTahun);

            $resignedAt = !empty($emp->resigned_at) ? Carbon::parse($emp->resigned_at) : null;

            $rows[] = [
                'karyawan_id' => $emp->id,
                'nip' => $emp->nip ?? '-',
                'nama' => $emp->nama_lengkap,
                'jabatan' => $emp->jabatan ?? '-',
                'divisi' => $this->divisiName($emp),
                'status_aktif' => $emp->status_aktif == '1' ? 'Aktif' : 'Nonaktif',
                'is_resign' => (bool) $resignedAt,
                'resigned_at' => $resignedAt?->format('Y-m-d'),
                'resigned_at_label' => $resignedAt?->format('d/m/Y'),
                'bpjs_status' => $emp->bpjs_status ?: 'active',
                'bpjs_restore_until' => $emp->bpjs_restore_until?->format('d/m/Y H:i'),
                'gaji_pokok' => $gajiPokok,
                'tunjangan_preview' => $tunjanganData,
                'payroll' => $payroll
                    ? [
                        'id' => $payroll->id,
                        'bulan' => $payroll->bulan,
                        'tahun' => $payroll->tahun,
                        'thp_bersih' => $payroll->thp_bersih,
                        'thp_kotor' => $payroll->thp_kotor,
                        'status' => $payroll->status,
                        'created_at' => $payroll->created_at?->format('d/m/Y H:i'),
                        'created_by' => $payroll->createdBy?->name ?? '-',
                        'total_bpjs_perusahaan' => $payroll->total_bpjs_perusahaan,
                        'total_bpjs_karyawan' => $payroll->total_bpjs_karyawan,
                        'tunjangan' => $tunjanganData,

                        'jht_perusahaan' => $payroll->jht_perusahaan ?? 0,
                        'jkm_perusahaan' => $payroll->jkm_perusahaan ?? 0,
                        'jkk_perusahaan' => $payroll->jkk_perusahaan ?? 0,
                        'jp_perusahaan' => $payroll->jp_perusahaan ?? 0,
                        'bpjs_kes_perusahaan' => $payroll->bpjs_kes_perusahaan ?? 0,

                        'jht_karyawan' => $payroll->jht_karyawan ?? 0,
                        'jp_karyawan' => $payroll->jp_karyawan ?? 0,
                        'bpjs_kes_karyawan' => $payroll->bpjs_kes_karyawan ?? 0,
                        'biaya_tanggungan' => $payroll->biaya_tanggungan ?? 0,

                        'potongan_pph21' => $payroll->potongan_pph21 ?? 0,
                        'potongan_kasbon' => $payroll->potongan_kasbon ?? 0,
                        'potongan_denda' => $payroll->potongan_denda ?? 0,
                        'potongan_lain' => $payroll->potongan_lain ?? 0,
                        'gaji_pokok' => $payroll->gaji_pokok ?? 0,
                    ]
                    : null,
            ];
        }

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function getStatsPerhitungan(Request $request)
    {
        $bulan = $request->get('bulan');
        $tahun = $request->get('tahun');
        $divisi = $request->get('divisi');

        $query = PerhitunganTunjanganHR::with('karyawan.divisi');
        if ($bulan) {
            $query->where('bulan', $bulan);
        }
        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        $payrolls = $query->orderByDesc('tahun')->orderByDesc('bulan')->orderByDesc('id')->get();
        if (!$bulan && !$tahun) {
            $payrolls = $payrolls->unique('karyawan_id')->values();
        }

        if ($divisi) {
            $payrolls = $payrolls->filter(fn($p) => ($p->karyawan->divisi->nama_divisi ?? '-') === $divisi);
        }

        $payrolls = $payrolls
            ->filter(fn($p) => $p->karyawan && $this->bpjsLayak($p->karyawan, (int) $p->bulan, (int) $p->tahun))
            ->values();

        $totalGajiBulanan = $payrolls->sum('gaji_pokok');
        $totalBPJSTKPerusahaan = $payrolls->sum(function ($p) {
            return ($p->jht_perusahaan ?? 0) + ($p->jkm_perusahaan ?? 0) + ($p->jkk_perusahaan ?? 0) + ($p->jp_perusahaan ?? 0);
        });
        $totalBPJSKesPerusahaan = $payrolls->sum('bpjs_kes_perusahaan');
        $totalBPJSTKKaryawan = $payrolls->sum(function ($p) {
            return ($p->jht_karyawan ?? 0) + ($p->jp_karyawan ?? 0);
        });
        $totalBPJSKesKaryawan = $payrolls->sum('bpjs_kes_karyawan') + $payrolls->sum('biaya_tanggungan');
        $totalDitanggungPerusahaan = $totalBPJSTKPerusahaan + $totalBPJSKesPerusahaan;
        $totalDitanggungKaryawan = $totalBPJSTKKaryawan + $totalBPJSKesKaryawan;
        $totalGajiTahunan = $totalGajiBulanan * 12;
        $batasMaksimal = $totalGajiTahunan * 0.4;
        $totalBPJSTahunan = $totalDitanggungPerusahaan * 12;
        $persentase = $totalGajiBulanan > 0 ? ($totalDitanggungPerusahaan / $totalGajiBulanan) * 100 : 0;

        $divisiStats = $payrolls
            ->groupBy(fn($p) => $p->karyawan->divisi->nama_divisi ?? 'Lainnya')
            ->map(
                fn($group) => [
                    'count' => $group->count(),
                    'total_thp' => $group->sum('thp_bersih'),
                    'total_bpjs_perusahaan' => $group->sum('total_bpjs_perusahaan'),
                    'total_bpjs_karyawan' => $group->sum('total_bpjs_karyawan'),
                    'avg_thp' => $group->avg('thp_bersih'),
                ],
            )
            ->toArray();

        $trendKaryawans = $this->bpjsKaryawanQuery()->get();
        if ($divisi) {
            $trendKaryawans = $trendKaryawans->filter(
                fn($employee) => $this->divisiName($employee) === $divisi
            );
        }
        $trendEligibleIds = $trendKaryawans->pluck('id');
        $trendTahun = $tahun ?: date('Y');

        $trendThp = LogGaji::selectRaw(
            '
                bulan,
                SUM(CAST(COALESCE(gaji, 0) AS DECIMAL(15,2)) + COALESCE(tunjangan_jabatan, 0)) as total_thp
            '
        )
            ->whereIn('id_karyawan', $trendEligibleIds)
            ->where('tahun', $trendTahun)
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get()
            ->keyBy(fn($row) => (int) $row->bulan);

        $trendBpjs = PerhitunganTunjanganHR::selectRaw(
            '
                bulan,
                SUM(total_bpjs_perusahaan) as total_bpjs_per,
                SUM(total_bpjs_karyawan) as total_bpjs_kar,
                COUNT(*) as jumlah
            '
        )
            ->whereIn('karyawan_id', $trendEligibleIds)
            ->where('tahun', $trendTahun)
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get()
            ->keyBy(fn($row) => (int) $row->bulan);

        $trendMonths = $trendThp->keys()
            ->merge($trendBpjs->keys())
            ->unique()
            ->sort()
            ->values();

        $trendQuery = $trendMonths->map(function ($bulan) use ($trendThp, $trendBpjs) {
            return [
                'bulan' => $bulan,
                'total_thp' => (float) ($trendThp->get($bulan)->total_thp ?? 0),
                'total_bpjs_per' => (float) ($trendBpjs->get($bulan)->total_bpjs_per ?? 0),
                'total_bpjs_kar' => (float) ($trendBpjs->get($bulan)->total_bpjs_kar ?? 0),
                'jumlah' => (int) ($trendBpjs->get($bulan)->jumlah ?? 0),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total_payroll' => $payrolls->sum('thp_kotor'),
            'total_bpjs_perusahaan' => $payrolls->sum('total_bpjs_perusahaan'),
            'total_bpjs_karyawan' => $payrolls->sum('total_bpjs_karyawan'),
            'total_thp_bersih' => $payrolls->sum('thp_bersih'),
            'avg_thp' => $payrolls->avg('thp_bersih') ?? 0,
            'count' => $payrolls->count(),
            'divisi_stats' => $divisiStats,
            'trend' => $trendQuery,
            'bpjs_breakdown' => [
                'jht_perusahaan' => $payrolls->sum('jht_perusahaan'),
                'jkm_perusahaan' => $payrolls->sum('jkm_perusahaan'),
                'jkk_perusahaan' => $payrolls->sum('jkk_perusahaan'),
                'jp_perusahaan' => $payrolls->sum('jp_perusahaan'),
                'kes_perusahaan' => $payrolls->sum('bpjs_kes_perusahaan'),
                'jht_karyawan' => $payrolls->sum('jht_karyawan'),
                'jp_karyawan' => $payrolls->sum('jp_karyawan'),
                'kes_karyawan' => $payrolls->sum('bpjs_kes_karyawan'),
            ],
            'ringkasan_biaya' => [
                'total_gaji_bulanan' => $totalGajiBulanan,
                'total_gaji_tahunan' => $totalGajiTahunan,
                'batas_maksimal' => $batasMaksimal,
                'total_bpjs_tk_perusahaan' => $totalBPJSTKPerusahaan,
                'total_bpjs_kes_perusahaan' => $totalBPJSKesPerusahaan,
                'total_bpjs_tk_karyawan' => $totalBPJSTKKaryawan,
                'total_bpjs_kes_karyawan' => $totalBPJSKesKaryawan,
                'total_ditanggung_perusahaan' => $totalDitanggungPerusahaan,
                'total_ditanggung_karyawan' => $totalDitanggungKaryawan,
                'total_bpjs_tahunan' => $totalBPJSTahunan,
                'persentase' => $persentase,
            ],
        ]);
    }

    /* ------------------------------------------------------------------ *
     |  Kalkulasi BPJS & log perubahan
     * ------------------------------------------------------------------ */

    public function calculateBPJSPerhitungan($salaryBPJSTK, $umkBandung)
    {
        $salaryBPJSTK = (float) $salaryBPJSTK;
        $umkBandung = (float) $umkBandung;

        $jhtPerusahaan = (int) round(($salaryBPJSTK * 3.7) / 100);
        $jkmPerusahaan = (int) round(($salaryBPJSTK * 0.3) / 100);
        $jkkPerusahaan = (int) round(($salaryBPJSTK * 0.24) / 100);
        $jpPerusahaan = (int) round(($salaryBPJSTK * 2) / 100);
        $totalBPJSTKPerusahaan = $jhtPerusahaan + $jkmPerusahaan + $jkkPerusahaan + $jpPerusahaan;

        $jhtKaryawan = (int) round(($salaryBPJSTK * 2) / 100);
        $jpKaryawan = (int) round(($salaryBPJSTK * 1) / 100);
        $totalBPJSTKKaryawan = $jhtKaryawan + $jpKaryawan;

        $bpjsKesPerusahaan = (int) round(($umkBandung * 4) / 100);
        $bpjsKesKaryawan = (int) round(($umkBandung * 1) / 100);

        $totalBPJSPerusahaan = $totalBPJSTKPerusahaan + $bpjsKesPerusahaan;
        $totalBPJSKaryawan = $totalBPJSTKKaryawan + $bpjsKesKaryawan;

        return [
            'jht_perusahaan' => $jhtPerusahaan,
            'jkm_perusahaan' => $jkmPerusahaan,
            'jkk_perusahaan' => $jkkPerusahaan,
            'jp_perusahaan' => $jpPerusahaan,
            'total_bpjstk_perusahaan' => $totalBPJSTKPerusahaan,
            'jht_karyawan' => $jhtKaryawan,
            'jp_karyawan' => $jpKaryawan,
            'total_bpjstk_karyawan' => $totalBPJSTKKaryawan,
            'bpjs_kes_perusahaan' => $bpjsKesPerusahaan,
            'bpjs_kes_karyawan' => $bpjsKesKaryawan,
            'biaya_tanggungan' => 0,
            'total_bpjs_perusahaan' => $totalBPJSPerusahaan,
            'total_bpjs_karyawan' => $totalBPJSKaryawan,
        ];
    }

    private function logBpjsChanges($oldPayroll, $newPayroll, $karyawanId)
    {
        $fieldsToCompare = [
            'gaji_pokok' => 'Gaji Pokok',
            'salary_bpjstk' => 'Salary BPJSTK',
            'umk_bandung' => 'UMK Bandung',
            'jht_perusahaan' => 'JHT Perusahaan (3.7%)',
            'jkm_perusahaan' => 'JKM Perusahaan (0.3%)',
            'jkk_perusahaan' => 'JKK Perusahaan (0.24%)',
            'jp_perusahaan' => 'JP Perusahaan (2%)',
            'total_bpjstk_perusahaan' => 'Total BPJSTK Perusahaan',
            'jht_karyawan' => 'JHT Karyawan (2%)',
            'jp_karyawan' => 'JP Karyawan (1%)',
            'total_bpjstk_karyawan' => 'Total BPJSTK Karyawan',
            'bpjs_kes_perusahaan' => 'BPJS Kesehatan Perusahaan (4%)',
            'bpjs_kes_karyawan' => 'BPJS Kesehatan Karyawan (1%)',
            'biaya_tanggungan' => 'Biaya Tanggungan (kesehatan)',
            'total_bpjs_perusahaan' => 'Total BPJS Perusahaan',
            'total_bpjs_karyawan' => 'Total BPJS Karyawan',
            'potongan_pph21' => 'Potongan PPh 21',
            'total_potongan_lain' => 'Total Potongan Lain',
            'thp_kotor' => 'THP Kotor',
            'thp_bersih' => 'THP Bersih',
            'total_biaya_perusahaan' => 'Total Biaya Perusahaan',
        ];

        foreach ($fieldsToCompare as $field => $label) {
            $oldVal = $oldPayroll->{$field} ?? 0;
            $newVal = $newPayroll->{$field} ?? 0;

            if ((float) $oldVal !== (float) $newVal) {
                BpjsChangeLog::create([
                    'perhitungan_id' => $newPayroll->id,
                    'karyawan_id' => $karyawanId,
                    'bulan' => $newPayroll->bulan,
                    'tahun' => $newPayroll->tahun,
                    'field_name' => $label,
                    'old_value' => (string) $oldVal,
                    'new_value' => (string) $newVal,
                    'description' => "Perubahan {$label}: dari Rp " . number_format($oldVal) . " menjadi Rp " . number_format($newVal) . " (Sebelumnya dari periode bulan {$oldPayroll->bulan}/{$oldPayroll->tahun})",
                    'changed_by' => Auth::id(),
                ]);
            }
        }
    }

    private function logManualChanges($oldData, $newPayroll, $karyawanId)
    {
        $fieldsToCompare = [
            'gaji_pokok' => 'Gaji Pokok',
            'salary_bpjstk' => 'Salary BPJSTK',
            'umk_bandung' => 'UMK Bandung',
            'jht_perusahaan' => 'JHT Perusahaan',
            'jkm_perusahaan' => 'JKM Perusahaan',
            'jkk_perusahaan' => 'JKK Perusahaan',
            'jp_perusahaan' => 'JP Perusahaan',
            'bpjs_kes_perusahaan' => 'BPJS Kes Perusahaan',
            'jht_karyawan' => 'JHT Karyawan',
            'jp_karyawan' => 'JP Karyawan',
            'bpjs_kes_karyawan' => 'BPJS Kes Karyawan',
            'biaya_tanggungan' => 'Tanggungan Lainnya (kesehatan)',
            'potongan_pph21' => 'PPh 21',
            'thp_kotor' => 'THP Kotor',
            'thp_bersih' => 'THP Bersih',
        ];

        foreach ($fieldsToCompare as $field => $label) {
            $oldVal = $oldData[$field] ?? 0;
            $newVal = $newPayroll->{$field} ?? 0;

            if ((float) $oldVal !== (float) $newVal) {
                BpjsChangeLog::create([
                    'perhitungan_id' => $newPayroll->id,
                    'karyawan_id' => $karyawanId,
                    'bulan' => $newPayroll->bulan,
                    'tahun' => $newPayroll->tahun,
                    'field_name' => $label,
                    'old_value' => (string) $oldVal,
                    'new_value' => (string) $newVal,
                    'description' => "Perubahan {$label}: dari Rp " . number_format($oldVal) . " menjadi Rp " . number_format($newVal),
                    'changed_by' => Auth::id(),
                ]);
            }
        }
    }

    /* ------------------------------------------------------------------ *
     |  Export
     * ------------------------------------------------------------------ */

    public function exportExcelPerhitungan(Request $request)
    {
        $data = $this->buildExportData($request);
        $lastCol = 23;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getPageMargins()->setTop(0.5);
        $sheet->getPageMargins()->setRight(0.5);
        $sheet->getPageMargins()->setLeft(0.5);
        $sheet->getPageMargins()->setBottom(0.5);
        $spreadsheet->getActiveSheet()->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $spreadsheet->getActiveSheet()->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);

        $row = 1;
        $col = 1;

        $sheet->setCellValueByColumnAndRow($col, $row, 'LAPORAN PERHITUNGAN PAYROLL DAN BPJS');
        $sheet->mergeCellsByColumnAndRow(1, $row, $lastCol, $row);
        $sheet->getStyleByColumnAndRow($col, $row)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyleByColumnAndRow($col, $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->setCellValueByColumnAndRow($col, $row, 'Periode: ' . $data['periode_label']);
        $sheet->mergeCellsByColumnAndRow(1, $row, $lastCol, $row);
        $sheet->getStyleByColumnAndRow($col, $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->setCellValueByColumnAndRow($col, $row, 'Dicetak: ' . now()->format('d M Y H:i'));
        $sheet->mergeCellsByColumnAndRow(1, $row, $lastCol, $row);
        $row++;
        $row++;

        $headers = ['No', 'Nama', 'Status', 'Salary Bulan', 'Salary BPJSTK', 'Tunjangan', 'THP', 'UMK Bandung', 'JHT Per (3.70%)', 'JKM Per (0.30%)', 'JKK Per (0.24%)', 'JP Per (2.00%)', 'Total BPJS Per', 'JHT Kar (2.00%)', 'JP Kar (1.00%)', 'Total BPJS Kar', 'Total Per+Kar', 'BPJS Kes Per (4%)', 'BPJS Kes Kar (1%)', 'Biaya Tanggungan', 'Ditanggung Per', 'Ditanggung Kar', 'Salary THP Kar'];

        $col = 1;
        foreach ($headers as $header) {
            $sheet->setCellValueByColumnAndRow($col, $row, $header);
            $col++;
        }

        $sheet->getStyleByColumnAndRow(1, $row, $lastCol, $row)->getFont()->setBold(true);
        $sheet->getStyleByColumnAndRow(1, $row, $lastCol, $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyleByColumnAndRow(1, $row, $lastCol, $row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyleByColumnAndRow(1, $row, $lastCol, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $totalGaji = 0;
        $totalDitanggungPer = 0;
        $totalDitanggungKar = 0;
        $no = 1;

        foreach ($data['rows'] as $row_data) {
            $col = 1;
            $sheet->setCellValueByColumnAndRow($col++, $row, $no++);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['nama']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['status']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['gaji_pokok']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['salary_bpjstk']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['total_tunjangan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['thp_bersih']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['umk_bandung']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['jht_perusahaan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['jkm_perusahaan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['jkk_perusahaan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['jp_perusahaan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['total_bpjs_perusahaan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['jht_karyawan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['jp_karyawan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['total_bpjs_karyawan']);

            $total_bpjs = $row_data['total_bpjs_perusahaan'] + $row_data['total_bpjs_karyawan'];
            $sheet->setCellValueByColumnAndRow($col++, $row, $total_bpjs);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['bpjs_kes_perusahaan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['bpjs_kes_karyawan']);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['biaya_tanggungan']);

            $ditanggung_per = $row_data['total_bpjs_perusahaan'];
            $ditanggung_kar = $row_data['total_bpjs_karyawan'] + $row_data['biaya_tanggungan'];

            $sheet->setCellValueByColumnAndRow($col++, $row, $ditanggung_per);
            $sheet->setCellValueByColumnAndRow($col++, $row, $ditanggung_kar);
            $sheet->setCellValueByColumnAndRow($col++, $row, $row_data['thp_bersih']);

            $sheet->getStyleByColumnAndRow(1, $row, $lastCol, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyleByColumnAndRow(4, $row, $lastCol, $row)->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyleByColumnAndRow(4, $row, $lastCol, $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $totalGaji += $row_data['gaji_pokok'];
            $totalDitanggungPer += $ditanggung_per;
            $totalDitanggungKar += $ditanggung_kar;
            $row++;
        }

        $col = 1;
        $sheet->setCellValueByColumnAndRow($col++, $row, 'TOTAL:');
        $sheet->mergeCellsByColumnAndRow(1, $row, 3, $row);
        $sheet->getStyleByColumnAndRow(1, $row, 3, $row)->getFont()->setBold(true);
        $sheet->setCellValueByColumnAndRow($col, $row, $totalGaji);
        $sheet->getStyleByColumnAndRow($col, $row)->getFont()->setBold(true);
        $sheet->getStyleByColumnAndRow($col, $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyleByColumnAndRow(1, $row, $lastCol, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $row += 3;

        $sheet->setCellValueByColumnAndRow(1, $row, 'RINGKASAN TOTAL BIAYA BPJS');
        $sheet->mergeCellsByColumnAndRow(1, $row, 2, $row);
        $sheet->getStyleByColumnAndRow(1, $row, 2, $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValueByColumnAndRow(1, $row, 'Total Gaji Karyawan dalam 1 Tahun');
        $sheet->setCellValueByColumnAndRow(2, $row, $totalGaji * 12);
        $sheet->getStyleByColumnAndRow(2, $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyleByColumnAndRow(1, $row, 2, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValueByColumnAndRow(1, $row, 'Batas Maksimal (maks 40%)');
        $sheet->setCellValueByColumnAndRow(2, $row, $totalGaji * 12 * 0.4);
        $sheet->getStyleByColumnAndRow(2, $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyleByColumnAndRow(1, $row, 2, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValueByColumnAndRow(1, $row, 'Total BPJS TK & Kes ditanggung pers. Dalam 1 tahun');
        $sheet->setCellValueByColumnAndRow(2, $row, $totalDitanggungPer * 12);
        $sheet->getStyleByColumnAndRow(2, $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyleByColumnAndRow(1, $row, 2, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $percentage = $totalGaji > 0 ? ($totalDitanggungPer / $totalGaji) * 100 : 0;
        $sheet->setCellValueByColumnAndRow(1, $row, 'Persentase');
        $sheet->setCellValueByColumnAndRow(2, $row, $percentage);
        $sheet->getStyleByColumnAndRow(2, $row)->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyleByColumnAndRow(1, $row, 2, $row)->getFont()->setBold(true);
        $sheet->getStyleByColumnAndRow(1, $row, 2, $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $style = $sheet->getStyleByColumnAndRow(2, $row);
        if ($percentage > 40) {
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFF0000');
            $style->getFont()->getColor()->setARGB(Color::COLOR_WHITE);
        } else {
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF00B050');
            $style->getFont()->getColor()->setARGB(Color::COLOR_WHITE);
        }

        foreach (range('A', 'W') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Laporan_Payroll_' . ($data['periode_label'] ?? 'Semua') . '_' . date('Ymd') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit();
    }

    public function exportPdfPerhitungan(Request $request)
    {
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'Library dompdf belum terinstall',
                ],
                500,
            );
        }

        $data = $this->buildExportData($request);
        $filename = 'Laporan_Payroll_' . ($data['periode_label'] ?? 'Semua') . '_' . date('Ymd') . '.pdf';

        $pdf = Pdf::loadView('HR.exports.perhitungan_pdf', compact('data'))->setPaper('a4', 'landscape')->setOption('isHtml5ParserEnabled', true)->setOption('isRemoteEnabled', true);

        return $pdf->download($filename);
    }

    private function buildExportData(Request $request)
    {
        $bulan = $request->get('bulan');
        $tahun = $request->get('tahun');
        $divisi = $request->get('divisi');
        $status = $request->get('status');

        $bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $query = PerhitunganTunjanganHR::with(['karyawan.divisi', 'createdBy']);
        if ($bulan) {
            $query->where('bulan', $bulan);
        }
        if ($tahun) {
            $query->where('tahun', $tahun);
        }

        $payrolls = $query->orderByDesc('tahun')->orderByDesc('bulan')->orderByDesc('id')->get();
        if (!$bulan && !$tahun) {
            $payrolls = $payrolls->unique('karyawan_id')->values();
        }

        if ($divisi) {
            $payrolls = $payrolls->filter(fn($p) => ($p->karyawan->divisi->nama_divisi ?? '-') === $divisi);
        }

        $payrolls = $payrolls
            ->filter(fn($p) => $p->karyawan && $this->bpjsLayak($p->karyawan, (int) $p->bulan, (int) $p->tahun))
            ->values();

        $rows = [];
        foreach ($payrolls as $p) {
            $totalTunjangan = (int) ($p->total_tunjangan ?? 0);
            $potonganLain = (int) ($p->potongan_pph21 ?? 0);

            $rows[] = [
                'nip' => $p->karyawan->nip ?? '-',
                'nama' => $p->karyawan->nama_lengkap ?? '-',
                'status' => $p->status ?? 'draft',
                'gaji_pokok' => (int) ($p->gaji_pokok ?? 0),
                'salary_bpjstk' => (int) ($p->salary_bpjstk ?? 0),
                'total_tunjangan' => $totalTunjangan,
                'thp_bersih' => (int) ($p->thp_bersih ?? 0),
                'umk_bandung' => (int) ($p->umk_bandung ?? 2100000),
                'jht_perusahaan' => (int) ($p->jht_perusahaan ?? 0),
                'jkm_perusahaan' => (int) ($p->jkm_perusahaan ?? 0),
                'jkk_perusahaan' => (int) ($p->jkk_perusahaan ?? 0),
                'jp_perusahaan' => (int) ($p->jp_perusahaan ?? 0),
                'total_bpjs_perusahaan' => (int) ($p->total_bpjs_perusahaan ?? 0),
                'jht_karyawan' => (int) ($p->jht_karyawan ?? 0),
                'jp_karyawan' => (int) ($p->jp_karyawan ?? 0),
                'total_bpjs_karyawan' => (int) ($p->total_bpjs_karyawan ?? 0),
                'bpjs_kes_perusahaan' => (int) ($p->bpjs_kes_perusahaan ?? 0),
                'bpjs_kes_karyawan' => (int) ($p->bpjs_kes_karyawan ?? 0),
                'biaya_tanggungan' => (int) ($p->biaya_tanggungan ?? 0),
                'potongan_lain' => $potonganLain,
                'created_by' => $p->createdBy->name ?? '-',
                'created_at' => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-',
            ];
        }

        if ($bulan && $tahun) {
            $periodeLabel = $bulanNames[(int) $bulan] . ' ' . $tahun;
        } elseif ($tahun) {
            $periodeLabel = 'Tahun ' . $tahun;
        } else {
            $periodeLabel = 'Data Terkini';
        }

        if ($divisi) {
            $periodeLabel .= ' - Divisi ' . $divisi;
        }

        return [
            'rows' => $rows,
            'periode_label' => $periodeLabel,
            'bulan_names' => $bulanNames,
            'filter' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'divisi' => $divisi,
                'status' => $status,
            ],
        ];
    }

    /* ------------------------------------------------------------------ *
     |  Status BPJS karyawan & isi otomatis
     * ------------------------------------------------------------------ */

    public function setBpjsStatus(Request $request, $karyawanId)
    {
        $request->validate([
            'status' => 'required|in:active,suspended,permanent',
            'tanggal' => 'nullable|date',
        ]);

        $karyawan = karyawan::findOrFail($karyawanId);
        if (!$this->isBpjsEligible($karyawan)) {
            return $this->respondError('Karyawan ini bukan penerima BPJS.');
        }

        $status = $request->status;
        $statusLama = $karyawan->bpjs_status ?: 'active';
        $tanggalEfektif = now();

        if ($status === 'permanent' && !empty($karyawan->resigned_at)) {
            $tanggalEfektif = $request->filled('tanggal')
                ? Carbon::parse($request->tanggal)
                : Carbon::parse($karyawan->resigned_at);
        }

        DB::beginTransaction();
        try {
            $karyawan->update([
                'bpjs_status' => $status,
                'bpjs_status_changed_at' => $tanggalEfektif,
                'bpjs_deleted_at' => null,
                'bpjs_restore_until' => null,
                'bpjs_deleted_by' => null,
            ]);

            $this->sinkronkanPayrollStatus($karyawan->fresh(), $statusLama, $status);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->respondError('Gagal mengubah status BPJS: ' . $e->getMessage());
        }

        if ($status === 'permanent') {
            $pesan = !empty($karyawan->resigned_at)
                ? 'BPJS dinonaktifkan permanen per ' . $tanggalEfektif->format('d/m/Y') . '. Data perhitungan sampai tanggal tersebut tetap tersimpan.'
                : 'BPJS dinonaktifkan permanen. Data perhitungan tetap disimpan dan disembunyikan.';
        } elseif ($status === 'suspended') {
            $pesan = 'BPJS Ketenagakerjaan dinonaktifkan sementara. BPJS Kesehatan tetap berjalan seperti biasa.';
        } else {
            $pesan = 'BPJS berhasil diaktifkan kembali.';
        }

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'data' => [
                'status' => $status,
                'tanggal' => $tanggalEfektif->format('Y-m-d'),
                'restore_until' => $karyawan->bpjs_restore_until?->toISOString(),
            ],
        ]);
    }

    public function getBpjsTrash()
    {
        $rows = karyawan::query()
            ->whereIn('bpjs_status', ['suspended', 'permanent'])
            ->orderByDesc('bpjs_status_changed_at')
            ->get()
            ->map(fn($k) => [
                'id' => $k->id,
                'nip' => $k->nip,
                'nama' => $k->nama_lengkap,
                'divisi' => $this->divisiName($k),
                'status' => $k->bpjs_status,
                'is_resign' => !empty($k->resigned_at),
                'resigned_at' => !empty($k->resigned_at) ? Carbon::parse($k->resigned_at)->format('d/m/Y') : null,
                'tanggal_nonaktif' => !empty($k->bpjs_status_changed_at) ? Carbon::parse($k->bpjs_status_changed_at)->format('d/m/Y') : null,
                'deleted_at' => $k->bpjs_deleted_at?->format('d/m/Y H:i'),
                'restore_until' => $k->bpjs_restore_until?->format('d/m/Y H:i'),
            ]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function restoreBpjs($karyawanId)
    {
        $karyawan = karyawan::findOrFail($karyawanId);
        $statusLama = $karyawan->bpjs_status ?: 'active';
        if (!in_array($statusLama, ['suspended', 'permanent'], true)) {
            return $this->respondError('BPJS karyawan sudah aktif.');
        }

        DB::beginTransaction();
        try {
            $trashed = PerhitunganTunjanganHR::onlyTrashed()
                ->where('karyawan_id', $karyawan->id)
                ->get();
            foreach ($trashed as $payroll) {
                $payroll->restore();
            }

            $karyawan->update([
                'bpjs_status' => 'active',
                'bpjs_status_changed_at' => now(),
                'bpjs_deleted_at' => null,
                'bpjs_restore_until' => null,
                'bpjs_deleted_by' => null,
            ]);

            $this->sinkronkanPayrollStatus($karyawan->fresh(), $statusLama, 'active');

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->respondError('Gagal memulihkan BPJS: ' . $e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'BPJS berhasil dipulihkan.']);
    }

    public function isiOtomatisBpjs(Request $request)
    {
        $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|min:2000|max:2100',
        ]);

        [$bulan, $tahun] = $this->currentPeriod($request);
        $targetKey = ($tahun * 12) + $bulan;
        $karyawanDiisi = 0;
        $bulanDiisi = 0;
        $dilewati = 0;

        DB::beginTransaction();
        try {
            $daftar = $this->bukanPermanen($this->bpjsKaryawanQuery())->get();

            foreach ($daftar as $karyawan) {
                $status = $karyawan->bpjs_status ?: 'active';

                $akhirKey = $targetKey;
                if (!empty($karyawan->resigned_at)) {
                    $resign = Carbon::parse($karyawan->resigned_at);
                    $akhirKey = min($akhirKey, ($resign->year * 12) + $resign->month);
                }

                $sumber = PerhitunganTunjanganHR::where('karyawan_id', $karyawan->id)
                    ->whereRaw('(tahun * 12 + bulan) <= ?', [$akhirKey])
                    ->orderByDesc('tahun')
                    ->orderByDesc('bulan')
                    ->orderByDesc('id')
                    ->first();

                if (!$sumber) {
                    $dilewati++;
                    continue;
                }

                $mulaiKey = ((int) $sumber->tahun * 12) + (int) $sumber->bulan + 1;
                $adaYangDiisi = false;

                for ($key = $mulaiKey; $key <= $akhirKey; $key++) {
                    $tahunIsi = intdiv($key - 1, 12);
                    $bulanIsi = $key - ($tahunIsi * 12);

                    $target = PerhitunganTunjanganHR::withTrashed()
                        ->where('karyawan_id', $karyawan->id)
                        ->where('bulan', $bulanIsi)
                        ->where('tahun', $tahunIsi)
                        ->lockForUpdate()
                        ->first();

                    if ($target && !$target->trashed()) {
                        $sumber = $target;
                        continue;
                    }

                    $atribut = [
                        'gaji_pokok' => $sumber->gaji_pokok,
                        'salary_bpjstk' => $sumber->salary_bpjstk,
                        'umk_bandung' => $sumber->umk_bandung,
                        'tunjangan_detail' => $sumber->tunjangan_detail,
                        'total_tunjangan' => $sumber->total_tunjangan,
                        'jht_perusahaan' => $sumber->jht_perusahaan,
                        'jkm_perusahaan' => $sumber->jkm_perusahaan,
                        'jkk_perusahaan' => $sumber->jkk_perusahaan,
                        'jp_perusahaan' => $sumber->jp_perusahaan,
                        'jht_karyawan' => $sumber->jht_karyawan,
                        'jp_karyawan' => $sumber->jp_karyawan,
                        'bpjs_kes_perusahaan' => $sumber->bpjs_kes_perusahaan,
                        'bpjs_kes_karyawan' => $sumber->bpjs_kes_karyawan,
                        'biaya_tanggungan' => $sumber->biaya_tanggungan,
                        'potongan_pph21' => $sumber->potongan_pph21,
                        'total_potongan_lain' => $sumber->total_potongan_lain,
                    ];

                    $atribut = $this->terapkanModeBpjs($atribut, $status);
                    $atribut['status'] = 'calculated';
                    $atribut['updated_by'] = Auth::id();

                    if ($target) {
                        $target->restore();
                        $target->update($atribut);
                    } else {
                        $target = PerhitunganTunjanganHR::create(array_merge($atribut, [
                            'karyawan_id' => $karyawan->id,
                            'bulan' => $bulanIsi,
                            'tahun' => $tahunIsi,
                            'created_by' => Auth::id(),
                        ]));
                    }

                    $sumber = $target;
                    $bulanDiisi++;
                    $adaYangDiisi = true;
                }

                if ($adaYangDiisi) {
                    $karyawanDiisi++;
                }
            }

            DB::commit();
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            if ((int) $e->errorInfo[1] === 1062) {
                return $this->respondError('Data periode BPJS sudah tersimpan. Silakan muat ulang daftar lalu coba lagi.');
            }
            return $this->respondError('Gagal mengisi otomatis BPJS: ' . $e->getMessage());
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->respondError('Gagal mengisi otomatis BPJS: ' . $e->getMessage());
        }

        if (!$bulanDiisi) {
            return $this->respondError('Tidak ada data yang perlu diisi. Semua periode sudah terisi atau belum ada data sebelumnya untuk dijadikan acuan.');
        }

        return response()->json([
            'success' => true,
            'message' => "{$karyawanDiisi} karyawan ({$bulanDiisi} data bulanan) berhasil diisi otomatis sampai periode " . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . "/{$tahun}.",
            'dibuat' => $karyawanDiisi,
            'bulan_dibuat' => $bulanDiisi,
            'dilewati' => $dilewati,
        ]);
    }

    /* ------------------------------------------------------------------ *
     |  Helper
     * ------------------------------------------------------------------ */

    private function resolveBpjs(Request $request, $salaryBPJSTK, $umkBandung, ?string $status = null): array
    {
        $b = $this->calculateBPJSPerhitungan($salaryBPJSTK, $umkBandung);

        $fields = [
            'jht_perusahaan', 'jkm_perusahaan', 'jkk_perusahaan', 'jp_perusahaan', 'bpjs_kes_perusahaan',
            'jht_karyawan', 'jp_karyawan', 'bpjs_kes_karyawan', 'biaya_tanggungan'
        ];
        foreach ($fields as $f) {
            if ($request->has($f) && is_numeric($request->input($f))) {
                $b[$f] = max(0, (int) $request->input($f));
            }
        }

        if ($status === 'suspended') {
            foreach (self::BPJS_TK_FIELDS as $f) {
                $b[$f] = 0;
            }
        }

        $b['total_bpjstk_perusahaan'] = $b['jht_perusahaan'] + $b['jkm_perusahaan'] + $b['jkk_perusahaan'] + $b['jp_perusahaan'];
        $b['total_bpjstk_karyawan'] = $b['jht_karyawan'] + $b['jp_karyawan'];
        $b['total_bpjs_perusahaan'] = $b['total_bpjstk_perusahaan'] + $b['bpjs_kes_perusahaan'];
        $b['total_bpjs_karyawan'] = $b['total_bpjstk_karyawan'] + $b['bpjs_kes_karyawan'];

        return $b;
    }

    private function zeroBpjs(): array
    {
        return [
            'jht_perusahaan' => 0, 'jkm_perusahaan' => 0, 'jkk_perusahaan' => 0, 'jp_perusahaan' => 0,
            'total_bpjstk_perusahaan' => 0,
            'jht_karyawan' => 0, 'jp_karyawan' => 0, 'total_bpjstk_karyawan' => 0,
            'bpjs_kes_perusahaan' => 0, 'bpjs_kes_karyawan' => 0, 'biaya_tanggungan' => 0,
            'total_bpjs_perusahaan' => 0, 'total_bpjs_karyawan' => 0,
        ];
    }

    private function buildPayrollAttributes(Request $request, $karyawan, $umkFallback = 2100000): array
    {
        $umkBandung = $request->umk_bandung ?: $umkFallback;
        $salaryBPJSTK = $request->salary_bpjstk;
        $bpjs = $this->resolveBpjs($request, $salaryBPJSTK, $umkBandung, $karyawan?->bpjs_status);

        if ($karyawan && !$this->isBpjsEligible($karyawan)) {
            $salaryBPJSTK = 0;
            $bpjs = $this->zeroBpjs();
        }

        $tunjanganDetail = $this->normalizeTunjangan($request->tunjangan ?? []);
        $totalTunjangan = array_sum(array_column($tunjanganDetail, 'total'));

        $potongan = $request->potongan ?? [];
        $pph21Tersimpan = $karyawan
            ? (int) Pph21Karyawan::where('karyawan_id', $karyawan->id)->value('total_pph')
            : 0;

        $potonganPph = $pph21Tersimpan > 0
            ? $pph21Tersimpan
            : (int) ($potongan['pph21'] ?? 0);
        $potonganKasbon = 0;
        $potonganDenda = 0;
        $potonganLain = 0;
        $totalPotLain = $potonganPph;

        $thpKotor = $request->gaji_pokok + $totalTunjangan;
        $thpBersih = $thpKotor - $bpjs['total_bpjs_karyawan'] - $bpjs['biaya_tanggungan'] - $totalPotLain;
        $totalBiayaPerusahaan = $thpKotor + $bpjs['total_bpjs_perusahaan'];

        return [
            'gaji_pokok' => $request->gaji_pokok,
            'salary_bpjstk' => $salaryBPJSTK,
            'umk_bandung' => $umkBandung,
            'tunjangan_detail' => $tunjanganDetail,
            'total_tunjangan' => $totalTunjangan,
            'jht_perusahaan' => $bpjs['jht_perusahaan'],
            'jkm_perusahaan' => $bpjs['jkm_perusahaan'],
            'jkk_perusahaan' => $bpjs['jkk_perusahaan'],
            'jp_perusahaan' => $bpjs['jp_perusahaan'],
            'total_bpjstk_perusahaan' => $bpjs['total_bpjstk_perusahaan'],
            'jht_karyawan' => $bpjs['jht_karyawan'],
            'jp_karyawan' => $bpjs['jp_karyawan'],
            'total_bpjstk_karyawan' => $bpjs['total_bpjstk_karyawan'],
            'bpjs_kes_perusahaan' => $bpjs['bpjs_kes_perusahaan'],
            'bpjs_kes_karyawan' => $bpjs['bpjs_kes_karyawan'],
            'biaya_tanggungan' => $bpjs['biaya_tanggungan'],
            'total_bpjs_perusahaan' => $bpjs['total_bpjs_perusahaan'],
            'total_bpjs_karyawan' => $bpjs['total_bpjs_karyawan'],
            'potongan_pph21' => $potonganPph,
            'potongan_kasbon' => $potonganKasbon,
            'potongan_denda' => $potonganDenda,
            'potongan_lain' => $potonganLain,
            'total_potongan_lain' => $totalPotLain,
            'thp_kotor' => $thpKotor,
            'thp_bersih' => $thpBersih,
            'total_biaya_perusahaan' => $totalBiayaPerusahaan,
        ];
    }

    private function getSalaryComponentsFromLogs($employeeLogs, $targetBulan, $targetTahun)
    {
        if ($employeeLogs->isEmpty()) {
            return ['gaji' => 0.0, 'tunjangan_jabatan' => 0.0];
        }

        $targetKey = ($targetTahun * 12) + $targetBulan;

        $pastOrCurrentLogs = $employeeLogs->filter(function ($log) use ($targetKey) {
            return (($log->tahun * 12) + $log->bulan) <= $targetKey;
        });

        if ($pastOrCurrentLogs->isNotEmpty()) {
            $selectedLog = $pastOrCurrentLogs->sortByDesc(function ($log) {
                return ($log->tahun * 12) + $log->bulan;
            })->first();
        } else {
            $selectedLog = $employeeLogs->sortBy(function ($log) {
                return ($log->tahun * 12) + $log->bulan;
            })->first();
        }

        return [
            'gaji' => (float) ($selectedLog->gaji ?? 0),
            'tunjangan_jabatan' => (float) ($selectedLog->tunjangan_jabatan ?? 0),
        ];
    }

    private function getGajiPokokFromLogs($employeeLogs, $targetBulan, $targetTahun)
    {
        $c = $this->getSalaryComponentsFromLogs($employeeLogs, $targetBulan, $targetTahun);
        return $c['gaji'] + $c['tunjangan_jabatan'];
    }

    private function latestPayrollOf($karyawanId, $bulan = null, $tahun = null)
    {
        $query = PerhitunganTunjanganHR::where('karyawan_id', $karyawanId);
        if ($bulan && $tahun) {
            $query->where('bulan', $bulan)->where('tahun', $tahun);
        }

        return $query
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderByDesc('id')
            ->first();
    }

    private function latestTunjanganByKaryawan(array $ids, $maxBulan = null, $maxTahun = null)
    {
        if (empty($ids)) {
            return collect();
        }

        $q = TunjanganKaryawan::with('jenistunjangan')->whereIn('id_karyawan', $ids);

        if ($maxBulan && $maxTahun) {
            $q->where(function ($w) use ($maxBulan, $maxTahun) {
                $w->where('tahun', '<', $maxTahun)
                    ->orWhere(function ($x) use ($maxBulan, $maxTahun) {
                        $x->where('tahun', $maxTahun)->where('bulan', '<=', $maxBulan);
                    });
            });
        }

        return $q->orderByDesc('tahun')->orderByDesc('bulan')->get()
            ->groupBy('id_karyawan')
            ->map(function ($items) {
                $f = $items->first();
                return $items->filter(fn($i) => (int) $i->tahun === (int) $f->tahun && (int) $i->bulan === (int) $f->bulan)->values();
            });
    }

    private function tunjanganDetailFromRows($rows): array
    {
        $isPph = function ($t) {
            $nama = strtolower($t->jenistunjangan->nama_tunjangan ?? '');
            $padat = str_replace([' ', '-'], '', $nama);
            return str_contains($padat, 'pph21') || str_contains($nama, 'pasal 21');
        };

        return $rows
            ->reject($isPph)
            ->filter(function ($t) {
                $tipe = strtolower($t->jenistunjangan->tipe ?? $t->keterangan ?? '');
                return $tipe === 'tunjangan';
            })
            ->map(fn($t) => [
                'id' => $t->id,
                'jenis_tunjangan_id' => $t->jenis_tunjangan,
                'nama' => $t->jenistunjangan?->nama_tunjangan ?? ($t->keterangan ?? 'Lainnya'),
                'total' => (int) $t->total,
            ])
            ->values()
            ->toArray();
    }

    private function divisiName($emp): string
    {
        $d = $emp->divisi;
        if (is_object($d)) {
            return $d->nama_divisi ?? '-';
        }
        return $d ?: '-';
    }

    private function currentPeriod(Request $request): array
    {
        $bulan = (int) ($request->input('bulan') ?: now()->month);
        $tahun = (int) ($request->input('tahun') ?: now()->year);
        return [$bulan, $tahun];
    }

    private function respondError($message, $code = 422)
    {
        return response()->json(['success' => false, 'message' => $message], $code);
    }
}