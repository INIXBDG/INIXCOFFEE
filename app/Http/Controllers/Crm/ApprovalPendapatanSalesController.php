<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ApprovalPendapatanSales;
use App\Models\KelengkapanDataLog;
use App\Models\Materi;
use App\Models\perhitunganNetSales;
use App\Models\Perusahaan;
use App\Models\RKM;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ApprovalPendapatanSalesController extends Controller
{
    private const FILE_EXCLUDED = 'approval_pendapatan_excluded.json';
    private const BASIS_TAHUN_UNTUK_RKM = 2026;

    private function excludedIds(): array
    {
        if (!Storage::disk('local')->exists(self::FILE_EXCLUDED)) {
            return [];
        }

        return array_map('intval', json_decode(Storage::disk('local')->get(self::FILE_EXCLUDED), true) ?: []);
    }

    private function changeExcluded(array $ids, bool $exclude): void
    {
        Cache::lock('approval-excluded', 10)->block(5, function () use ($ids, $exclude) {
            $current = $this->excludedIds();
            $ids = array_map('intval', $ids);
            $new = $exclude ? array_unique(array_merge($current, $ids)) : array_diff($current, $ids);

            Storage::disk('local')->put(self::FILE_EXCLUDED, json_encode(array_values($new)));
        });
    }

    public function __construct()
    {
        $this->middleware('auth');
    }

    private function baseRkm($start, $end)
    {
        $pakaiRkm = Carbon::parse($start)->year <= self::BASIS_TAHUN_UNTUK_RKM;

        return RKM::with(['materi', 'perusahaan', 'sales', 'instruktur'])
            ->whereBetween('tanggal_awal', [$start, $end])
            ->where(function ($q) use ($pakaiRkm) {
                $q->where(function ($auto) use ($pakaiRkm) {
                    $auto->whereDate('tanggal_awal', '<=', now());

                    if ($pakaiRkm) {
                        $auto->where('status', '0')
                            ->whereDoesntHave('peluang', function ($p) {
                                $p->where('tentatif', 1)->orWhere('tahap', 'lost');
                            });
                    } else {
                        $auto->whereIn('id', perhitunganNetSales::select('id_rkm')->whereNotNull('id_rkm'));
                    }
                })->orWhereIn('id', ApprovalPendapatanSales::select('id_rkm')->whereNotNull('id_rkm'));
            })
            ->orderBy('tanggal_awal')
            ->orderBy('id')
            ->get();
    }

    private function netSalesMap($idRkm)
    {
        return perhitunganNetSales::whereIn('id_rkm', $idRkm)->orderBy('id')->get()->unique('id_rkm')->keyBy('id_rkm');
    }

    private function groupKey($rkm)
    {
        return implode('|', [$rkm->materi_key, $rkm->perusahaan_key, Carbon::parse($rkm->tanggal_awal)->format('Y-m-d'), Carbon::parse($rkm->tanggal_akhir)->format('Y-m-d')]);
    }

    private function groupRkm($id)
    {
        $rkm = RKM::findOrFail($id);
        $tanggal = Carbon::parse($rkm->tanggal_awal)->format('Y-m-d');
        $key = $this->groupKey($rkm);

        $group = $this->baseRkm($tanggal, $tanggal)->filter(fn($r) => $this->groupKey($r) === $key)->values();

        if (!$group->contains('id', $rkm->id)) {
            $group->push($rkm);
        }

        return $group;
    }

    private function mergeRows(array $rows)
    {
        $merged = $rows[0];

        if (count($rows) === 1) {
            return $merged;
        }

        $col = collect($rows);
        $fields = ['pax', 'total', 'total_penjualan_kotor', 'diskon', 'total_diskon', 'total_pa', 'total_cashback', 'total_uang_saku', 'total_akomodasi', 'oleh_oleh', 'biaya_lain_lain', 'entertainment', 'total_penjualan_sales', 'biaya_transport', 'pengurangan_phh', 'exam_value'];

        foreach ($fields as $field) {
            $merged[$field] = $col->sum($field);
        }

        $merged['harga'] = $merged['pax'] > 0 ? round($merged['total'] / $merged['pax']) : $rows[0]['harga'];
        $merged['exam'] = $merged['exam_value'] ? 'Rp ' . number_format($merged['exam_value'], 0, ',', '.') : '-';
        $merged['nama_sales'] = $col->pluck('nama_sales')->unique()->implode(', ');
        $merged['instruktur'] = $col->pluck('instruktur')->unique()->implode(', ');
        $merged['jenis_transport'] = $col->pluck('jenis_transport')->first(fn($j) => $j && $j !== '-') ?? '-';
        $merged['valid'] = $col->every(fn($r) => $r['valid'] === 'valid') ? 'valid' : 'belum tervalidasi';
        $merged['manual'] = $col->every(fn($r) => $r['manual']);

        return $merged;
    }

    public function index()
    {
        $dataMateri = Materi::get();
        $dataPerusahaan = Perusahaan::get();

        return view('crm.approvalPendapatan.index', compact('dataMateri', 'dataPerusahaan'));
    }

    public function get($tahun, $bulan)
    {
        $validate = Validator::make(['tahun' => $tahun, 'bulan' => $bulan], ['tahun' => 'required|integer|digits:4', 'bulan' => 'required|integer|between:1,12']);

        if ($validate->fails()) {
            return response()->json(['error' => 'Parameter tahun dan bulan tidak valid'], 400);
        }

        $startDate = CarbonImmutable::create($tahun, $bulan, 1);
        $endOfMonth = $startDate->endOfMonth();

        $startOfWeek = $startDate->startOfWeek();
        $weekNumber = 1;
        $weekRanges = [];

        while ($startOfWeek->lte($endOfMonth)) {
            $start = $startOfWeek->format('Y-m-d');
            $end = $startOfWeek->endOfWeek()->format('Y-m-d');

            // batasi query hanya di dalam bulan yang dipilih
            $queryStart = max($start, $startDate->format('Y-m-d'));
            $queryEnd = min($end, $endOfMonth->format('Y-m-d'));

            $rkms = $this->baseRkm($queryStart, $queryEnd);
            $ids = $rkms->pluck('id');

            $netSales = $this->netSalesMap($ids);
            $approvals = ApprovalPendapatanSales::with(['dataMateri', 'dataPerusahaan'])
                ->whereIn('id_rkm', $ids)
                ->get()
                ->keyBy('id_rkm');
            $weekData = [];
            $excluded = [];

            $excludedIds = $this->excludedIds();

            [$skipped, $active] = $rkms->partition(fn($r) => in_array((int) $r->id, $excludedIds, true));

            $toRow = function ($rkm) use ($approvals, $netSales) {
                $valid = $approvals->get($rkm->id);
                $item = $netSales->get($rkm->id);

                return $this->buildRow($rkm, $valid, $item, $valid && !$item);
            };

            foreach ($active->groupBy(fn($r) => $this->groupKey($r)) as $group) {
                $weekData[] = $this->mergeRows($group->map($toRow)->values()->all());
            }

            foreach ($skipped->groupBy(fn($r) => $this->groupKey($r)) as $group) {
                $excluded[] = $this->mergeRows($group->map($toRow)->values()->all());
            }

            $weekRanges[] = [
                'start' => $start,
                'end' => $end,
                'query_start' => $queryStart,
                'query_end' => $queryEnd,
                'data' => $weekData,
                'excluded' => $excluded,
                'week_number' => $weekNumber,
            ];

            $startOfWeek = $startOfWeek->addWeek();
            $weekNumber++;
        }

        $monthRanges = [
            [
                'month' => $startDate->translatedFormat('F-Y'),
                'weeksData' => $weekRanges,
            ],
        ];

        return $this->buildFooterResponse($monthRanges, $tahun, $bulan);
    }

    private function buildRow($rkm, $valid, $item, $manual)
    {
        $hargaNet = (float) ($valid?->harga_net ?? ($rkm->harga_jual ?? 0));
        $pax = (int) ($valid?->pax ?? ($rkm->pax ?? 0));
        $total = $hargaNet * $pax;

        $totalPA = 0;
        $defaultCashback = 0;
        $defaultUangSaku = 0;
        $defaultAkomodasi = 0;
        $defaultEntertainment = 0;
        $defaultTransport = 0;

        if ($item) {
            $totalPA = (float) (($item->transportasi ?? 0) + ($item->akomodasi_peserta ?? 0) + ($item->akomodasi_tim ?? 0) + ($item->fresh_money ?? 0) + ($item->entertaint ?? 0) + ($item->souvenir ?? 0) + ($item->cashback ?? 0) + ($item->sewa_laptop ?? 0));
            $defaultCashback = (float) ($item->cashback ?? 0);
            $defaultUangSaku = (float) ($item->fresh_money ?? 0);
            $defaultAkomodasi = (float) (($item->akomodasi_peserta ?? 0) + ($item->akomodasi_tim ?? 0));
            $defaultEntertainment = (float) ($item->entertaint ?? 0);
            $defaultTransport = (float) ($item->transportasi ?? 0);
        }

        $exam = (float) ($valid?->exam ?? 0);

        return [
            'id_rkm' => $rkm->id,
            'materi' => $valid?->dataMateri?->nama_materi ?? ($rkm->materi?->nama_materi ?? 'materi kosong'),
            'tanggal_training' => Carbon::parse($rkm->tanggal_awal)->translatedFormat('d F Y') . ' s/d ' . Carbon::parse($rkm->tanggal_akhir)->translatedFormat('d F Y'),
            'perusahaan' => $valid?->dataPerusahaan?->nama_perusahaan ?? ($rkm->perusahaan?->nama_perusahaan ?? 'perusahaan kosong'),
            'nama_sales' => $rkm->sales?->nama_lengkap ?? 'sales kosong',
            'instruktur' => $rkm->instruktur?->nama_lengkap ?? 'instruktur kosong',
            'harga' => $hargaNet,
            'pax' => $pax,
            'total' => $total,
            'total_penjualan_kotor' => $total,
            'diskon' => (float) ($valid?->diskon ?? 0),
            'total_diskon' => (float) ($valid?->total_diskon ?? 0),
            'total_pa' => (float) ($valid?->total_pa ?? $totalPA),
            'total_cashback' => (float) ($valid?->total_cashback ?? $defaultCashback),
            'total_uang_saku' => (float) ($valid?->total_uang_saku ?? $defaultUangSaku),
            'total_akomodasi' => (float) ($valid?->total_akomodasi ?? $defaultAkomodasi),
            'oleh_oleh' => (float) ($valid?->oleh_oleh ?? 0),
            'biaya_lain_lain' => (float) ($valid?->biaya_lain_lain ?? 0),
            'entertainment' => (float) ($valid?->entertainment ?? $defaultEntertainment),
            'total_penjualan_sales' => (float) ($valid?->total_penjualan_sales ?? 0),
            'jenis_transport' => $valid?->jenis_transport ?? '-',
            'biaya_transport' => (float) ($valid?->biaya_transport ?? $defaultTransport),
            'pengurangan_phh' => (float) ($valid?->pengurangan_phh ?? 0),
            'exam_value' => $exam,
            'exam' => $exam ? 'Rp ' . number_format($exam, 0, ',', '.') : '-',
            'valid' => $valid?->status ?? 'belum tervalidasi',
            'materi_id' => $valid?->materi ?? $rkm->materi_key,
            'tanggal_mulai' => $valid?->tanggal_mulai ? Carbon::parse($valid->tanggal_mulai)->format('Y-m-d') : Carbon::parse($rkm->tanggal_awal)->format('Y-m-d'),
            'tanggal_selesai' => $valid?->tanggal_selesai ? Carbon::parse($valid->tanggal_selesai)->format('Y-m-d') : Carbon::parse($rkm->tanggal_akhir)->format('Y-m-d'),
            'perusahaan_id' => $valid?->perusahaan ?? $rkm->perusahaan_key,
            'manual' => $manual,
        ];
    }

    private function emptyFooter($exam)
    {
        return (object) [
            'total_penjualan' => 0,
            'total_diskon' => 0,
            'total_pa' => 0,
            'total_cashback' => 0,
            'total_uang_saku' => 0,
            'total_akomodasi' => 0,
            'oleh_oleh' => 0,
            'biaya_lain_lain' => 0,
            'entertainment' => 0,
            'total_penjualan_sales' => 0,
            'biaya_transport' => 0,
            'pengurangan_phh' => 0,
            'total_exam' => $exam,
        ];
    }

    private function footerSelect()
    {
        return "
            SUM(CAST(harga_net AS UNSIGNED) * CAST(pax AS UNSIGNED)) as total_penjualan,
            SUM(CAST(total_diskon AS UNSIGNED)) as total_diskon,
            SUM(CAST(total_pa AS UNSIGNED)) as total_pa,
            SUM(CAST(total_cashback AS UNSIGNED)) as total_cashback,
            SUM(CAST(total_uang_saku AS UNSIGNED)) as total_uang_saku,
            SUM(CAST(total_akomodasi AS UNSIGNED)) as total_akomodasi,
            SUM(CAST(oleh_oleh AS UNSIGNED)) as oleh_oleh,
            SUM(CAST(biaya_lain_lain AS UNSIGNED)) as biaya_lain_lain,
            SUM(CAST(entertainment AS UNSIGNED)) as entertainment,
            SUM(CAST(total_penjualan_sales AS UNSIGNED)) as total_penjualan_sales,
            SUM(CAST(biaya_transport AS UNSIGNED)) as biaya_transport,
            SUM(CAST(pengurangan_phh AS UNSIGNED)) as pengurangan_phh
        ";
    }

    private function buildFooterResponse($monthRanges, $tahun, $bulan)
    {
        $base = ApprovalPendapatanSales::whereYear('tanggal_mulai', $tahun)->where('status', 'valid')->whereNotIn('id_rkm', $this->excludedIds());

        $footer = function ($query) {
            $exam = (clone $query)->sum('exam');
            $total = (clone $query)->selectRaw($this->footerSelect())->first();

            if (!$total) {
                return $this->emptyFooter($exam);
            }

            $total->total_exam = $exam;

            return $total;
        };

        return response()->json([
            'data' => $monthRanges,
            'footer_bulanan' => $footer((clone $base)->whereMonth('tanggal_mulai', $bulan)),
            'footer_tahunan' => $footer($base),
        ]);
    }

    public function searchRkm(Request $request)
    {
        $start = $request->get('start');
        $end = $request->get('end');

        $usedIds = ApprovalPendapatanSales::pluck('id_rkm')->merge($this->excludedIds());

        $query = RKM::with(['materi', 'perusahaan', 'sales'])->whereNotIn('id', $usedIds);

        if ($start && $end) {
            $query->whereBetween('tanggal_awal', [$start, $end]);
        }

        $result = $query
            ->orderBy('tanggal_awal')
            ->get()
            ->map(function ($rkm) {
                $tgl = Carbon::parse($rkm->tanggal_awal)->translatedFormat('d M Y');
                $tglAkhir = Carbon::parse($rkm->tanggal_akhir)->translatedFormat('d M Y');

                return [
                    'id' => $rkm->id,
                    'label' => ($rkm->materi?->nama_materi ?? 'materi kosong') . ' — ' . ($rkm->perusahaan?->nama_perusahaan ?? 'perusahaan kosong') . ' — ' . ($rkm->sales?->nama_lengkap ?? 'sales kosong') . ' (' . $tgl . ' s/d ' . $tglAkhir . ')',
                ];
            });

        return response()->json($result);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_rkm' => 'required|integer|exists:r_k_m_s,id',
        ]);

        return DB::transaction(function () use ($validated) {
            $group = $this->groupRkm($validated['id_rkm']);
            $ids = $group->pluck('id');

            if (ApprovalPendapatanSales::whereIn('id_rkm', $ids)->exists()) {
                return response()->json(['success' => false, 'message' => 'Kelas ini sudah memiliki data penjualan'], 422);
            }

            $netSales = $this->netSalesMap($ids);
            $rows = [];

            foreach ($group as $rkm) {
                $item = $netSales->get($rkm->id);
                $approval = ApprovalPendapatanSales::create($this->defaultApproval($rkm, $item));
                $rows[] = $this->buildRow($rkm, $approval, $item, true);
            }

            $data = $this->mergeRows($rows);
            $data['id_rkm'] = (int) $validated['id_rkm'];

            return response()->json(['success' => true, 'data' => $data]);
        });
    }

    private function defaultApproval(RKM $rkm, $netSales = null)
    {
        $hargaNet = (float) ($rkm->harga_jual ?? 0);
        $pax = (int) ($rkm->pax ?? 0);
        $totalKotor = $hargaNet * $pax;

        $transport = (float) ($netSales?->transportasi ?? 0);
        $akomodasi = (float) (($netSales?->akomodasi_peserta ?? 0) + ($netSales?->akomodasi_tim ?? 0));
        $uangSaku = (float) ($netSales?->fresh_money ?? 0);
        $entertainment = (float) ($netSales?->entertaint ?? 0);
        $cashback = (float) ($netSales?->cashback ?? 0);

        $totalPA = (float) ($transport + $akomodasi + $uangSaku + $entertainment + ($netSales?->souvenir ?? 0) + $cashback + ($netSales?->sewa_laptop ?? 0));

        $bersih = max(0, $totalKotor - ($totalPA + $cashback + $uangSaku + $akomodasi + $transport + $entertainment));

        return [
            'id_rkm' => $rkm->id,
            'materi' => $rkm->materi_key,
            'perusahaan' => $rkm->perusahaan_key,
            'tanggal_mulai' => $rkm->tanggal_awal,
            'tanggal_selesai' => $rkm->tanggal_akhir,
            'harga_net' => $hargaNet,
            'pax' => $pax,
            'diskon' => 0,
            'total_diskon' => 0,
            'total_pa' => $totalPA,
            'total_cashback' => $cashback,
            'total_uang_saku' => $uangSaku,
            'total_akomodasi' => $akomodasi,
            'oleh_oleh' => 0,
            'biaya_lain_lain' => 0,
            'entertainment' => $entertainment,
            'biaya_transport' => $transport,
            'pengurangan_phh' => 0,
            'exam' => 0,
            'total_penjualan_sales' => $bersih,
            'status' => 'valid',
        ];
    }

    public function validasi($id)
    {
        return DB::transaction(function () use ($id) {
            $excludedIds = $this->excludedIds();
            $group = $this->groupRkm($id)->reject(fn($r) => in_array((int) $r->id, $excludedIds, true));
            $ids = $group->pluck('id');
            $approvals = ApprovalPendapatanSales::whereIn('id_rkm', $ids)->get()->keyBy('id_rkm');
            $netSales = $this->netSalesMap($ids);

            foreach ($group as $rkm) {
                $approval = $approvals->get($rkm->id);

                if (!$approval) {
                    ApprovalPendapatanSales::create($this->defaultApproval($rkm, $netSales->get($rkm->id)));
                } elseif ($approval->status !== 'valid') {
                    $approval->status = 'valid';
                    KelengkapanDataLog::dariDirty('sales', (int) $rkm->id, $approval);
                    $approval->save();
                }
            }

            return response()->json(['success' => true, 'message' => 'Data berhasil divalidasi']);
        });
    }

    public function validasiAll(Request $request)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
        ]);

        return DB::transaction(function () use ($validated) {
            $excludedIds = $this->excludedIds();
            $rkms = $this->baseRkm($validated['start'], $validated['end'])->reject(fn($r) => in_array((int) $r->id, $excludedIds, true));
            $ids = $rkms->pluck('id');

            $netSales = $this->netSalesMap($ids);
            $approvals = ApprovalPendapatanSales::whereIn('id_rkm', $ids)->get()->keyBy('id_rkm');
            $jumlah = 0;

            foreach ($rkms as $rkm) {
                $approval = $approvals->get($rkm->id);

                if (!$approval) {
                    ApprovalPendapatanSales::create($this->defaultApproval($rkm, $netSales->get($rkm->id)));
                } elseif ($approval->status !== 'valid') {
                    $approval->status = 'valid';
                    KelengkapanDataLog::dariDirty('sales', (int) $rkm->id, $approval);
                    $approval->save();
                } else {
                    continue;
                }

                $jumlah++;
            }

            return response()->json([
                'success' => true,
                'jumlah' => $jumlah,
                'message' => $jumlah . ' data berhasil divalidasi',
            ]);
        });
    }

    public function exclude($id)
    {
        $this->changeExcluded($this->groupRkm($id)->pluck('id')->all(), true);

        return response()->json(['success' => true, 'message' => 'Kelas tidak digunakan']);
    }

    public function restore($id)
    {
        $this->changeExcluded($this->groupRkm($id)->pluck('id')->all(), false);

        return response()->json(['success' => true, 'message' => 'Kelas berhasil di-restore']);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'harga' => 'nullable|numeric|min:0',
            'pax' => 'nullable|integer|min:0',
            'diskon' => 'nullable|numeric',
            'total_diskon' => 'nullable|numeric',
            'total_pa' => 'nullable|numeric',
            'total_cashback' => 'nullable|numeric',
            'total_uang_saku' => 'nullable|numeric',
            'total_akomodasi' => 'nullable|numeric',
            'jenis_transport' => 'nullable|string|max:255',
            'biaya_transport' => 'nullable|numeric',
            'oleh_oleh' => 'nullable|numeric',
            'biaya_lain_lain' => 'nullable|numeric|min:0',
            'entertainment' => 'nullable|numeric',
            'pengurangan_phh' => 'nullable|numeric|min:0',
            'exam' => 'nullable|numeric|min:0',
            'total_penjualan_sales' => 'nullable|numeric|min:0',
            'materi' => 'nullable',
            'perusahaan' => 'nullable',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        DB::beginTransaction();

        try {
            $rkm = RKM::findOrFail($id);

            $approval = ApprovalPendapatanSales::firstOrNew([
                'id_rkm' => $id,
            ]);

            $approval->fill([
                'harga_net' => (float) ($validated['harga'] ?? 0),
                'pax' => (int) ($validated['pax'] ?? 0),
                'diskon' => (float) ($validated['diskon'] ?? 0),
                'total_diskon' => (float) ($validated['total_diskon'] ?? 0),
                'total_pa' => (float) ($validated['total_pa'] ?? 0),
                'total_cashback' => (float) ($validated['total_cashback'] ?? 0),
                'total_uang_saku' => (float) ($validated['total_uang_saku'] ?? 0),
                'total_akomodasi' => (float) ($validated['total_akomodasi'] ?? 0),
                'jenis_transport' => $validated['jenis_transport'] ?? null,
                'biaya_transport' => (float) ($validated['biaya_transport'] ?? 0),
                'oleh_oleh' => (float) ($validated['oleh_oleh'] ?? 0),
                'biaya_lain_lain' => (float) ($validated['biaya_lain_lain'] ?? 0),
                'entertainment' => (float) ($validated['entertainment'] ?? 0),
                'pengurangan_phh' => (float) ($validated['pengurangan_phh'] ?? 0),
                'exam' => (float) ($validated['exam'] ?? 0),
                'total_penjualan_sales' => (float) ($validated['total_penjualan_sales'] ?? 0),
                'status' => 'valid',
                'materi' => $validated['materi'] ?? ($approval->materi ?? $rkm->materi_key),
                'perusahaan' => $validated['perusahaan'] ?? ($approval->perusahaan ?? $rkm->perusahaan_key),
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? ($approval->tanggal_mulai ?? $rkm->tanggal_awal),
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? ($approval->tanggal_selesai ?? $rkm->tanggal_akhir),
            ]);

            KelengkapanDataLog::dariDirty('sales', (int) $id, $approval);

            $approval->save();

            foreach ($this->groupRkm($id)->where('id', '!=', (int) $id) as $other) {
                $row = ApprovalPendapatanSales::firstOrNew(['id_rkm' => $other->id]);

                if (in_array((int) $other->id, $this->excludedIds(), true)) {
                    continue;
                }

                $row->fill(
                    array_merge($this->defaultApproval($other), [
                        'harga_net' => 0,
                        'pax' => 0,
                        'total_pa' => 0,
                        'total_cashback' => 0,
                        'total_uang_saku' => 0,
                        'total_akomodasi' => 0,
                        'entertainment' => 0,
                        'biaya_transport' => 0,
                        'total_penjualan_sales' => 0,
                        'materi' => $approval->materi,
                        'perusahaan' => $approval->perusahaan,
                        'tanggal_mulai' => $approval->tanggal_mulai,
                        'tanggal_selesai' => $approval->tanggal_selesai,
                    ]),
                )->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diupdate',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(
                [
                    'success' => false,
                    'message' => 'Gagal menyimpan ' . $e->getMessage(),
                ],
                500,
            );
        }
    }
}
