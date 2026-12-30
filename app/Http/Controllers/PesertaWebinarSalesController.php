<?php

namespace App\Http\Controllers;

use App\Models\karyawan;
use App\Models\Perusahaan;
use App\Models\PesertaWebinarSales;
use App\Models\YearMapping;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Exports\PesertaWebinarSalesExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class PesertaWebinarSalesController extends Controller
{
    private const INFO_PRESETS = [
        'WhatsApp',
        'Sales Inixindo Bandung',
        'Teman',
        'Instagram',
        'Email',
        'Webinar Inix',
        'Lainnya',
    ];

    private const PAKET_PRESETS = [
        'Paket 1x',
        'Bundling 2x',
        'Voucher',
        'Free Premium',
        'Bundling 3x',
    ];

    private const SALES_LAINNYA = 'Lainnya';

    private const COMPANY_LEGAL_WORDS = [
        'pt', 'cv', 'ud', 'fa', 'pd', 'tbk', 'persero',
    ];

    private const IGNORED_OVERLAP_WORDS = [
        'pt', 'cv', 'ud', 'fa', 'pd', 'tbk', 'persero',
        'dan', 'di', 'ke', 'dari', 'of', 'the', 'and',
    ];

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        if (!$user || !$user->can('edit-timeline-item')) {
            abort(response()->json(['message' => 'Akses Ditolak: Anda tidak memiliki izin untuk mengelola peserta webinar.'], 403));
        }
    }

    private function optionList(string $column, array $presets): array
    {
        $options = $presets;
        $seen    = array_map('mb_strtolower', $presets);

        $custom = PesertaWebinarSales::whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->pluck($column)
            ->sort(SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($custom as $value) {
            $value = trim($value);
            $key   = mb_strtolower($value);

            if ($key === '' || in_array($key, $seen, true)) {
                continue;
            }

            $seen[]    = $key;
            $options[] = $value;
        }

        return $options;
    }

    private function normalizeChoice(?string $value, string $column, array $presets): ?string
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        if ($value === '') {
            return null;
        }

        foreach ($this->optionList($column, $presets) as $option) {
            if (mb_strtolower($option) === mb_strtolower($value)) {
                return $option;
            }
        }

        return $value;
    }

    public function meta()
    {
        $this->authorizeAccess();

        $webinars = YearMapping::with('eventDetail')
            ->orderByDesc('year')
            ->orderBy('month')
            ->get()
            ->map(fn ($m) => [
                'id'    => $m->id,
                'year'  => (int) $m->year,
                'month' => (int) $m->month,
                'label' => Carbon::create($m->year, $m->month, 1)->translatedFormat('F Y')
                    . ' - ' . ($m->eventDetail->title ?? 'Belum ada judul'),
            ])
            ->values();

        $default = $webinars->first(fn ($w) => $w['year'] === now()->year && $w['month'] === now()->month)
            ?? $webinars->first();

        $sales = karyawan::where('status_aktif', "1")
            ->where('jabatan', 'Sales')
            ->get()
            ->map(fn ($k) => [
                'kode' => $k->kode_karyawan,
                'nama' => $k->nama_lengkap ?? $k->kode_karyawan,
            ])
            ->sortBy('nama')
            ->values();

        if (!$sales->contains('kode', self::SALES_LAINNYA)) {
            $sales->push([
                'kode' => self::SALES_LAINNYA,
                'nama' => self::SALES_LAINNYA,
            ]);
        }

        return response()->json([
            'webinars'           => $webinars,
            'default_mapping_id' => $default['id'] ?? null,
            'sales'              => $sales,
            'info_options'       => $this->optionList('info', self::INFO_PRESETS),
            'paket_options'      => $this->optionList('paket', self::PAKET_PRESETS),
        ]);
    }

    private function formatPerusahaanLabel(Perusahaan $perusahaan): string
    {
        if (!$perusahaan->sales_key) {
            return $perusahaan->nama_perusahaan;
        }

        $salesNama = $perusahaan->karyawan->nama_lengkap ?? null;
        $salesLabel = $salesNama
            ? "{$perusahaan->sales_key} ({$salesNama})"
            : $perusahaan->sales_key;

        return "{$perusahaan->nama_perusahaan} - {$salesLabel}";
    }

    private function normalizeSalesInput(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (mb_strtolower($value) === mb_strtolower(self::SALES_LAINNYA)) {
            return self::SALES_LAINNYA;
        }

        return $value;
    }

    private function salesValidationRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            $normalized = $this->normalizeSalesInput($value);

            if ($normalized === null || $normalized === self::SALES_LAINNYA) {
                return;
            }

            if (!karyawan::where('kode_karyawan', $normalized)->exists()) {
                $fail('Sales yang dipilih tidak valid.');
            }
        };
    }

    private function normalizeManualCompanyName(?string $value): ?string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', (string) $value));

        if ($clean === '') {
            return null;
        }

        $existing = PesertaWebinarSales::where('checked', true)
            ->whereNotNull('nama_perusahaan')
            ->where('nama_perusahaan', '!=', '')
            ->distinct()
            ->pluck('nama_perusahaan');

        $target = mb_strtolower($clean);
        foreach ($existing as $name) {
            $trimmed = trim(preg_replace('/\s+/u', ' ', (string) $name));
            if (mb_strtolower($trimmed) === $target) {
                return $trimmed;
            }
        }

        return $clean;
    }

    private function buildUncheckedMessages(PesertaWebinarSales $p): array
    {
        if ($p->checked ?? true) {
            return [];
        }

        $messages = [];

        if (blank($p->id_perusahaan) && filled($p->nama_perusahaan)) {
            $messages[] = "Perusahaan \"{$p->nama_perusahaan}\" tidak ditemukan di database.";
        } elseif (filled($p->id_perusahaan)) {
            $label = $p->perusahaan ? $this->formatPerusahaanLabel($p->perusahaan) : ('ID ' . $p->id_perusahaan);
            $messages[] = "Perusahaan dicocokkan sementara ke \"{$label}\", harap periksa.";
        }

        if (blank($p->id_sales)) {
            $messages[] = 'Sales belum ditemukan / dipilih.';
        }

        return $messages ?: ['Data hasil import belum ditandai selesai diperiksa.'];
    }

    private function resolveKategori(?int $idPerusahaan, ?string $manualName): ?string
    {
        if ($idPerusahaan) {
            return Perusahaan::whereKey($idPerusahaan)->value('kategori_perusahaan');
        }

        return filled($manualName) ? null : 'Personal';
    }

    public function perusahaan(Request $request)
    {
        $this->authorizeAccess();

        $q = trim((string) $request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));

        $paginator = Perusahaan::with('karyawan:kode_karyawan,nama_lengkap')
            ->select('id', 'nama_perusahaan', 'kategori_perusahaan', 'sales_key')
            ->when($q !== '', fn ($query) => $query->where('nama_perusahaan', 'like', '%' . $q . '%'))
            ->orderBy('nama_perusahaan')
            ->paginate(20);

        $results = $paginator->getCollection()
            ->map(fn ($p) => [
                'id'       => $p->id,
                'text'     => $p->nama_perusahaan,
                'label'    => $this->formatPerusahaanLabel($p),
                'kategori' => $p->kategori_perusahaan,
                'manual'   => false,
            ])
            ->values();

        if ($page === 1) {
            $seenNames = $results->pluck('text')
                ->map(fn ($name) => mb_strtolower(trim((string) $name)))
                ->flip()
                ->all();

            $manualRows = PesertaWebinarSales::where('checked', true)
                ->whereNotNull('nama_perusahaan')
                ->where('nama_perusahaan', '!=', '')
                ->when($q !== '', fn ($query) => $query->where('nama_perusahaan', 'like', '%' . $q . '%'))
                ->distinct()
                ->orderBy('nama_perusahaan')
                ->limit(30)
                ->pluck('nama_perusahaan');

            foreach ($manualRows as $rawName) {
                $name = trim(preg_replace('/\s+/u', ' ', (string) $rawName));
                $key = mb_strtolower($name);
                if ($key === '' || isset($seenNames[$key])) {
                    continue;
                }
                $seenNames[$key] = true;
                $results->push([
                    'id'       => 'manual:' . $name,
                    'text'     => $name,
                    'label'    => $name,
                    'kategori' => null,
                    'manual'   => true,
                ]);
            }
        }

        return response()->json([
            'results' => $results->values(),
            'more'    => $paginator->hasMorePages(),
        ]);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
        ]);

        $rows = PesertaWebinarSales::with(['perusahaan:id,nama_perusahaan,kategori_perusahaan,sales_key', 'perusahaan.karyawan:kode_karyawan,nama_lengkap', 'sales'])
            ->where('year_mapping_id', $request->year_mapping_id)
            ->orderBy('nama_peserta')
            ->get()
            ->map(fn ($p) => [
                'id'                  => $p->id,
                'year_mapping_id'     => $p->year_mapping_id,
                'nama_peserta'        => $p->nama_peserta,
                'email_peserta'       => $p->email_peserta,
                'no_hp'               => $p->no_hp,
                'domisili'            => $p->domisili,
                'id_perusahaan'       => $p->id_perusahaan,
                'nama_perusahaan'     => $p->nama_perusahaan,
                'perusahaan_nama'     => $p->perusahaan->nama_perusahaan ?? $p->nama_perusahaan,
                'perusahaan_label'    => $p->perusahaan ? $this->formatPerusahaanLabel($p->perusahaan) : $p->nama_perusahaan,
                'kategori_perusahaan' => $p->id_perusahaan
                    ? ($p->perusahaan->kategori_perusahaan ?? null)
                    : (filled($p->nama_perusahaan) ? null : 'Personal'),
                'id_sales'               => $p->id_sales,
                'sales_nama'             => $p->id_sales === self::SALES_LAINNYA
                    ? null
                    : ($p->sales->nama_lengkap ?? null),
                'info'                   => $p->info,
                'paket'                  => $p->paket,
                'checked'                => (bool) ($p->checked ?? true),
                'unchecked_messages'     => $this->buildUncheckedMessages($p),
            ]);

        return response()->json($rows);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'year_mapping_id'        => 'required|exists:year_mappings,id',
            'email_peserta'          => [
                'required', 'email', 'max:255',
                Rule::unique('peserta_webinar_sales', 'email_peserta')
                    ->where('year_mapping_id', $request->year_mapping_id),
            ],
            'nama_peserta'           => 'required|string|max:255',
            'no_hp'                  => 'nullable|string|max:50',
            'domisili'               => 'nullable|string|max:255',
            'id_perusahaan'   => [
                'nullable',
                Rule::exists((new Perusahaan)->getTable(), 'id')->whereNull('deleted_at'),
            ],
            'nama_perusahaan' => 'nullable|string|max:255',
            'id_sales'        => ['nullable', 'string', 'max:255', $this->salesValidationRule()],
            'info'            => 'nullable|string|max:100',
            'paket'           => 'nullable|string|max:100',
        ], [
            'email_peserta.unique' => 'Email ini sudah terdaftar di webinar tersebut.',
        ]);

        $idPerusahaan = $validated['id_perusahaan'] ?? null;
        $namaPerusahaan = $idPerusahaan ? null : $this->normalizeManualCompanyName($validated['nama_perusahaan'] ?? null);

        $peserta = PesertaWebinarSales::create([
            'year_mapping_id' => $validated['year_mapping_id'],
            'email_peserta'   => strtolower(trim($validated['email_peserta'])),
            'nama_peserta'    => trim($validated['nama_peserta']),
            'no_hp'           => $validated['no_hp'] ?? null,
            'domisili'        => isset($validated['domisili']) ? trim($validated['domisili']) : null,
            'id_perusahaan'   => $idPerusahaan,
            'nama_perusahaan' => $namaPerusahaan,
            'id_sales'        => $this->normalizeSalesInput($validated['id_sales'] ?? null),
            'info'            => $this->normalizeChoice($validated['info'] ?? null, 'info', self::INFO_PRESETS),
            'paket'           => $this->normalizeChoice($validated['paket'] ?? null, 'paket', self::PAKET_PRESETS),
            'checked'         => true,
        ]);

        $peserta->setAttribute('kategori_perusahaan', $this->resolveKategori($idPerusahaan, $namaPerusahaan));

        return response()->json(['status' => 'saved', 'data' => $peserta]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();

        $peserta = PesertaWebinarSales::findOrFail($id);

        $validated = $request->validate([
            'email_peserta'          => [
                'required', 'email', 'max:255',
                Rule::unique('peserta_webinar_sales', 'email_peserta')
                    ->where('year_mapping_id', $peserta->year_mapping_id)
                    ->ignore($peserta->id),
            ],
            'nama_peserta'           => 'required|string|max:255',
            'no_hp'                  => 'nullable|string|max:50',
            'domisili'               => 'nullable|string|max:255',
            'id_perusahaan'   => [
                'nullable',
                Rule::exists((new Perusahaan)->getTable(), 'id')->whereNull('deleted_at'),
            ],
            'nama_perusahaan' => 'nullable|string|max:255',
            'id_sales'        => ['nullable', 'string', 'max:255', $this->salesValidationRule()],
            'info'            => 'nullable|string|max:100',
            'paket'           => 'nullable|string|max:100',
        ], [
            'email_peserta.unique' => 'Email ini sudah terdaftar di webinar tersebut.',
        ]);

        $idPerusahaan = $validated['id_perusahaan'] ?? null;
        $namaPerusahaan = $idPerusahaan ? null : $this->normalizeManualCompanyName($validated['nama_perusahaan'] ?? null);

        $peserta->update([
            'email_peserta'   => strtolower(trim($validated['email_peserta'])),
            'nama_peserta'    => trim($validated['nama_peserta']),
            'no_hp'           => $validated['no_hp'] ?? null,
            'domisili'        => isset($validated['domisili']) ? trim($validated['domisili']) : null,
            'id_perusahaan'   => $idPerusahaan,
            'nama_perusahaan' => $namaPerusahaan,
            'id_sales'        => $this->normalizeSalesInput($validated['id_sales'] ?? null),
            'info'            => $this->normalizeChoice($validated['info'] ?? null, 'info', self::INFO_PRESETS),
            'paket'           => $this->normalizeChoice($validated['paket'] ?? null, 'paket', self::PAKET_PRESETS),
            'checked'         => true,
        ]);

        $peserta->setAttribute('kategori_perusahaan', $this->resolveKategori($idPerusahaan, $namaPerusahaan));

        return response()->json(['status' => 'updated', 'data' => $peserta]);
    }

    public function markChecked($id)
    {
        $this->authorizeAccess();

        $peserta = PesertaWebinarSales::findOrFail($id);
        $peserta->update(['checked' => true]);

        return response()->json(['status' => 'checked']);
    }

    public function destroyAll(Request $request)
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
        ]);

        $deleted = PesertaWebinarSales::where('year_mapping_id', $validated['year_mapping_id'])->delete();

        return response()->json([
            'status'  => 'deleted',
            'deleted' => $deleted,
        ]);
    }

    public function destroy($id)
    {
        $this->authorizeAccess();

        PesertaWebinarSales::findOrFail($id)->delete();

        return response()->json(['status' => 'deleted']);
    }

    private function normalizeCompanyBasic(?string $value): string
    {
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower((string) $value));

        return trim(preg_replace('/\s+/u', ' ', (string) $clean));
    }

    private function normalizeCompanyCore(string $basic): string
    {
        if ($basic === '') {
            return '';
        }

        $tokens = array_values(array_filter(
            explode(' ', $basic),
            fn ($t) => $t !== '' && !in_array($t, self::COMPANY_LEGAL_WORDS, true)
        ));

        $joined = implode(' ', $tokens);

        return mb_strlen($joined) >= 4 ? $joined : '';
    }

    private function extractCompanyOverlapTokens(string $basic): array
    {
        if ($basic === '') {
            return [];
        }

        $tokens = array_values(array_unique(array_filter(
            explode(' ', $basic),
            fn ($t) => mb_strlen($t) >= 2 && !in_array($t, self::IGNORED_OVERLAP_WORDS, true)
        )));

        return $tokens;
    }

    private function buildPerusahaanMatcher(): \Closure
    {
        $all = Perusahaan::with('karyawan:kode_karyawan,nama_lengkap')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'nama_perusahaan', 'sales_key']);

        $byBasic = [];
        $byCore = [];
        $entries = [];
        $byToken = [];

        foreach ($all as $perusahaan) {
            $basic = $this->normalizeCompanyBasic($perusahaan->nama_perusahaan);
            if ($basic === '') {
                continue;
            }

            $core = $this->normalizeCompanyCore($basic);
            $byBasic[$basic][] = $perusahaan;
            if ($core !== '') {
                $byCore[$core][] = $perusahaan;
            }

            $groupKey = $core !== '' ? $core : $basic;
            if (!isset($entries[$groupKey])) {
                $tokens = $this->extractCompanyOverlapTokens($basic);
                $entries[$groupKey] = [
                    'compare'    => $groupKey,
                    'tokens'     => $tokens,
                    'candidates' => [],
                ];
                foreach ($tokens as $token) {
                    $byToken[$token][] = $groupKey;
                }
            }
            $entries[$groupKey]['candidates'][] = $perusahaan;
        }

        $pickCandidate = function (array $candidates, ?string $salesId): ?Perusahaan {
            if ($salesId && $salesId !== self::SALES_LAINNYA) {
                $targetSales = mb_strtolower($salesId);
                foreach ($candidates as $candidate) {
                    if ($candidate->sales_key && mb_strtolower($candidate->sales_key) === $targetSales) {
                        return $candidate;
                    }
                }
            }

            foreach ($candidates as $candidate) {
                if (!empty($candidate->sales_key)) {
                    return $candidate;
                }
            }

            return $candidates[0] ?? null;
        };

        $overlapCache = [];

        return function (string $companyName, ?string $salesId) use (
            $byBasic,
            $byCore,
            $entries,
            $byToken,
            $pickCandidate,
            &$overlapCache
        ): ?array {
            $basic = $this->normalizeCompanyBasic($companyName);
            if ($basic === '') {
                return null;
            }

            if (isset($byBasic[$basic])) {
                $picked = $pickCandidate($byBasic[$basic], $salesId);
                return $picked ? ['perusahaan' => $picked, 'exact' => true] : null;
            }

            $core = $this->normalizeCompanyCore($basic);
            if ($core !== '' && isset($byCore[$core])) {
                $picked = $pickCandidate($byCore[$core], $salesId);
                return $picked ? ['perusahaan' => $picked, 'exact' => true] : null;
            }

            if (!array_key_exists($basic, $overlapCache)) {
                $queryTokens = $this->extractCompanyOverlapTokens($basic);
                if (!$queryTokens) {
                    $overlapCache[$basic] = null;
                    return null;
                }

                $candidateKeys = [];
                foreach ($queryTokens as $token) {
                    foreach ($byToken[$token] ?? [] as $groupKey) {
                        $candidateKeys[$groupKey] = true;
                    }
                }

                if (!$candidateKeys) {
                    $overlapCache[$basic] = null;
                    return null;
                }

                $queryCompare = $core !== '' ? $core : $basic;
                $bestScore = -1.0;
                $bestCandidates = null;

                foreach (array_keys($candidateKeys) as $groupKey) {
                    $entry = $entries[$groupKey];
                    $overlap = count(array_intersect($queryTokens, $entry['tokens']));
                    if ($overlap < 1) {
                        continue;
                    }

                    $dice = (2.0 * $overlap) / (count($queryTokens) + count($entry['tokens']));
                    similar_text($queryCompare, $entry['compare'], $simPct);
                    $score = ($overlap * 1000.0) + ($dice * 100.0) + ($simPct * 0.1);

                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestCandidates = $entry['candidates'];
                    }
                }

                $overlapCache[$basic] = $bestCandidates;
            }

            if (!$overlapCache[$basic]) {
                return null;
            }

            $picked = $pickCandidate($overlapCache[$basic], $salesId);
            return $picked ? ['perusahaan' => $picked, 'exact' => false] : null;
        };
    }

    private function buildManualCompanyMatcher(): \Closure
    {
        $manualNames = PesertaWebinarSales::where('checked', true)
            ->whereNotNull('nama_perusahaan')
            ->where('nama_perusahaan', '!=', '')
            ->distinct()
            ->orderBy('nama_perusahaan')
            ->pluck('nama_perusahaan');

        $byBasic = [];
        $byCore = [];

        foreach ($manualNames as $rawName) {
            $clean = trim(preg_replace('/\s+/u', ' ', (string) $rawName));
            $basic = $this->normalizeCompanyBasic($clean);
            if ($basic === '') {
                continue;
            }

            $byBasic[$basic] ??= $clean;
            $core = $this->normalizeCompanyCore($basic);
            if ($core !== '') {
                $byCore[$core] ??= $clean;
            }
        }

        return function (string $companyName) use ($byBasic, $byCore): ?string {
            $basic = $this->normalizeCompanyBasic($companyName);
            if ($basic === '') {
                return null;
            }

            if (isset($byBasic[$basic])) {
                return $byBasic[$basic];
            }

            $core = $this->normalizeCompanyCore($basic);
            if ($core !== '' && isset($byCore[$core])) {
                return $byCore[$core];
            }

            return null;
        };
    }

    public function import(Request $request)
    {
        $this->authorizeAccess();

        $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
            'file'            => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $rows = Excel::toArray(new \stdClass(), $request->file('file'))[0] ?? [];

        $normalize = fn ($v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v)));

        $aliases = [
            'email'      => ['email', 'email peserta'],
            'nama'       => ['nama lengkap', 'nama', 'nama peserta'],
            'no_hp'      => ['kontak', 'no hp', 'no. hp'],
            'domisili'   => ['domisili'],
            'perusahaan' => ['instansi', 'perusahaan'],
            'sales'      => ['sales'],
            'info'       => ['info'],
            'paket'      => ['paket'],
        ];

        $columns = [];
        $headerIndex = null;

        foreach ($rows as $index => $row) {
            $headers = array_map($normalize, $row);

            if (!array_intersect($headers, $aliases['email'])) {
                continue;
            }

            foreach ($headers as $position => $header) {
                foreach ($aliases as $field => $names) {
                    if (in_array($header, $names, true) || ($field === 'info' && str_contains($header, 'informasi'))) {
                        $columns[$field] = $position;
                    }
                }
            }

            $headerIndex = $index;
            break;
        }

        if ($headerIndex === null || !isset($columns['nama'])) {
            return response()->json(['message' => 'Header file tidak sesuai. Kolom Email dan Nama Lengkap wajib ada.'], 422);
        }

        $matchPerusahaan = $this->buildPerusahaanMatcher();
        $matchManualCompany = $this->buildManualCompanyMatcher();

        $sales = karyawan::whereNotNull('kode_karyawan')
            ->pluck('kode_karyawan')
            ->mapWithKeys(fn ($kode) => [$normalize($kode) => $kode])
            ->put($normalize(self::SALES_LAINNYA), self::SALES_LAINNYA);

        $existing = PesertaWebinarSales::where('year_mapping_id', $request->year_mapping_id)
            ->pluck('email_peserta')
            ->mapWithKeys(fn ($email) => [$normalize($email) => true])
            ->all();

        $imported = 0;
        $importedIds = [];
        $issues = [];

        DB::transaction(function () use ($request, $rows, $headerIndex, $columns, $normalize, $matchPerusahaan, $matchManualCompany, $sales, &$existing, &$imported, &$importedIds, &$issues) {
            foreach (array_slice($rows, $headerIndex + 1, null, true) as $index => $row) {
                $line = $index + 1;

                $value = fn ($field) => isset($columns[$field])
                    ? trim((string) ($row[$columns[$field]] ?? ''))
                    : '';

                $email = $normalize($value('email'));
                $nama = $value('nama');

                if ($email === '' && $nama === '') {
                    continue;
                }

                $phone = $value('no_hp');

                if (str_starts_with($phone, '8')) {
                    $phone = '0' . $phone;
                }

                $data = [
                    'email_peserta' => $email,
                    'nama_peserta'  => $nama,
                    'no_hp'         => $phone ?: null,
                    'domisili'      => $value('domisili') ?: null,
                    'info'          => $value('info') ?: null,
                    'paket'         => $value('paket') ?: null,
                ];

                $salesCode = $value('sales');
                $salesId = $sales->get($normalize($salesCode));

                $company = $value('perusahaan');
                $companyClean = trim(preg_replace('/\s+/u', ' ', $company));
                $companyIsBlank = $this->normalizeCompanyBasic($company) === '';

                $match = $companyIsBlank ? null : $matchPerusahaan($company, $salesId);
                $matchedCompany = $match['perusahaan'] ?? null;
                $companyId = $matchedCompany?->id;
                $matchedManual = (!$companyIsBlank && !$companyId) ? $matchManualCompany($company) : null;

                $notes = [];

                if (!$companyIsBlank) {
                    if ($matchedCompany && !($match['exact'] ?? false)) {
                        $notes[] = "Perusahaan \"{$company}\" dicocokkan sementara ke \"" . $this->formatPerusahaanLabel($matchedCompany) . '", harap periksa.';
                    } elseif (!$companyId && !$matchedManual) {
                        $notes[] = "Perusahaan \"{$company}\" tidak ditemukan.";
                    }
                }

                if ($salesCode !== '' && !$salesId) {
                    $notes[] = "Sales \"{$salesCode}\" tidak ditemukan.";
                }

                $validator = Validator::make($data, [
                    'email_peserta' => 'required|email|max:255',
                    'nama_peserta'  => 'required|string|max:255',
                    'no_hp'         => 'nullable|string|max:50',
                    'domisili'      => 'nullable|string|max:255',
                    'info'          => 'nullable|string|max:100',
                    'paket'         => 'nullable|string|max:100',
                ]);

                $errors = [];

                if ($validator->fails()) {
                    $errors = $validator->errors()->all();
                } elseif (isset($existing[$email])) {
                    $errors = ["Email {$email} sudah terdaftar."];
                }

                $manualCompanyToSave = null;
                if (!$companyId && !$companyIsBlank) {
                    $manualCompanyToSave = $matchedManual ?? $companyClean;
                }

                $ids = [
                    'id_perusahaan'   => $companyId,
                    'nama_perusahaan' => $manualCompanyToSave,
                    'id_sales'        => $salesId,
                ];

                $perusahaanLabel = $matchedCompany
                    ? $this->formatPerusahaanLabel($matchedCompany)
                    : $manualCompanyToSave;

                $info = [
                    'line'             => $line,
                    'perusahaan_file'  => $company,
                    'perusahaan_label' => $perusahaanLabel,
                    'sales_file'       => $salesCode,
                ];

                if ($errors) {
                    $issues[] = $info + [
                        'status'   => 'skipped',
                        'id'       => null,
                        'messages' => array_merge($errors, $notes),
                        'data'     => array_merge($data, $ids),
                    ];
                    continue;
                }

                $peserta = PesertaWebinarSales::create(array_merge($data, $ids, [
                    'year_mapping_id' => $request->year_mapping_id,
                    'info'            => $this->normalizeChoice($data['info'], 'info', self::INFO_PRESETS),
                    'paket'           => $this->normalizeChoice($data['paket'], 'paket', self::PAKET_PRESETS),
                    'checked'         => empty($notes),
                ]));

                $importedIds[] = $peserta->id;

                if ($notes) {
                    $issues[] = $info + [
                        'status'   => 'warning',
                        'id'       => $peserta->id,
                        'messages' => $notes,
                        'data'     => array_merge($data, $ids),
                    ];
                }

                $existing[$email] = true;
                $imported++;
            }
        });

        return response()->json([
            'imported'     => $imported,
            'imported_ids' => $importedIds,
            'issues'       => $issues,
        ]);
    }

    public function rollbackImport(Request $request)
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
            'ids'             => 'required|array|min:1',
            'ids.*'           => 'integer',
        ]);

        $deleted = DB::transaction(function () use ($validated) {
            return PesertaWebinarSales::where('year_mapping_id', $validated['year_mapping_id'])
                ->whereIn('id', $validated['ids'])
                ->delete();
        });

        return response()->json([
            'deleted' => $deleted,
        ]);
    }
    
    public function export(Request $request)
    {
        $this->authorizeAccess();

        $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
        ]);

        $mapping = YearMapping::with('eventDetail')->findOrFail($request->year_mapping_id);

        $periode = Carbon::create($mapping->year, $mapping->month, 1)->translatedFormat('F Y');
        $judul   = $mapping->eventDetail->title ?? '';

        $filename = 'peserta-webinar-'
            . Str::slug(Str::limit($periode . ' ' . $judul, 60, ''))
            . '-' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new PesertaWebinarSalesExport($mapping->id), $filename);
    }
}