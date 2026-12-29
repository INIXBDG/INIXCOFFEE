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

        return response()->json([
            'webinars'           => $webinars,
            'default_mapping_id' => $default['id'] ?? null,
            'sales'              => $sales,
            'info_options'       => $this->optionList('info', self::INFO_PRESETS),
            'paket_options'      => $this->optionList('paket', self::PAKET_PRESETS),
        ]);
    }

    public function perusahaan(Request $request)
    {
        $this->authorizeAccess();

        $q = trim((string) $request->input('q', ''));

        $paginator = Perusahaan::select('id', 'nama_perusahaan', 'kategori_perusahaan')
            ->when($q !== '', fn ($query) => $query->where('nama_perusahaan', 'like', '%' . $q . '%'))
            ->orderBy('nama_perusahaan')
            ->paginate(20);

        return response()->json([
            'results' => $paginator->getCollection()
                ->map(fn ($p) => [
                    'id'       => $p->id,
                    'text'     => $p->nama_perusahaan,
                    'kategori' => $p->kategori_perusahaan,
                ])
                ->values(),
            'more' => $paginator->hasMorePages(),
        ]);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess();

        $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
        ]);

        $rows = PesertaWebinarSales::with(['perusahaan:id,nama_perusahaan,kategori_perusahaan', 'sales'])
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
                'perusahaan_nama'     => $p->perusahaan->nama_perusahaan ?? null,
                'kategori_perusahaan' => $p->perusahaan->kategori_perusahaan ?? null,
                'id_sales'            => $p->id_sales,
                'sales_nama'          => $p->sales->nama_lengkap ?? null,
                'info'                => $p->info,
                'paket'               => $p->paket,
            ]);

        return response()->json($rows);
    }

    public function store(Request $request)
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'year_mapping_id' => 'required|exists:year_mappings,id',
            'email_peserta'   => [
                'required', 'email', 'max:255',
                Rule::unique('peserta_webinar_sales', 'email_peserta')
                    ->where('year_mapping_id', $request->year_mapping_id),
            ],
            'nama_peserta'    => 'required|string|max:255',
            'no_hp'           => 'nullable|string|max:50',
            'domisili'        => 'nullable|string|max:255',
            'id_perusahaan'   => [
                'nullable',
                Rule::exists((new Perusahaan)->getTable(), 'id')->whereNull('deleted_at'),
            ],
            'id_sales'        => [
                'nullable', 'string', 'max:255',
                Rule::exists((new karyawan)->getTable(), 'kode_karyawan'),
            ],
            'info'            => 'nullable|string|max:100',
            'paket'           => 'nullable|string|max:100',
        ], [
            'email_peserta.unique' => 'Email ini sudah terdaftar di webinar tersebut.',
        ]);

        $peserta = PesertaWebinarSales::create([
            'year_mapping_id' => $validated['year_mapping_id'],
            'email_peserta'   => strtolower(trim($validated['email_peserta'])),
            'nama_peserta'    => trim($validated['nama_peserta']),
            'no_hp'           => $validated['no_hp'] ?? null,
            'domisili'        => isset($validated['domisili']) ? trim($validated['domisili']) : null,
            'id_perusahaan'   => $validated['id_perusahaan'] ?? null,
            'id_sales'        => $validated['id_sales'] ?? null,
            'info'            => $this->normalizeChoice($validated['info'] ?? null, 'info', self::INFO_PRESETS),
            'paket'           => $this->normalizeChoice($validated['paket'] ?? null, 'paket', self::PAKET_PRESETS),
        ]);

        return response()->json(['status' => 'saved', 'data' => $peserta]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAccess();

        $peserta = PesertaWebinarSales::findOrFail($id);

        $validated = $request->validate([
            'email_peserta' => [
                'required', 'email', 'max:255',
                Rule::unique('peserta_webinar_sales', 'email_peserta')
                    ->where('year_mapping_id', $peserta->year_mapping_id)
                    ->ignore($peserta->id),
            ],
            'nama_peserta'  => 'required|string|max:255',
            'no_hp'         => 'nullable|string|max:50',
            'domisili'      => 'nullable|string|max:255',
            'id_perusahaan' => [
                'nullable',
                Rule::exists((new Perusahaan)->getTable(), 'id')->whereNull('deleted_at'),
            ],
            'id_sales'      => [
                'nullable', 'string', 'max:255',
                Rule::exists((new karyawan)->getTable(), 'kode_karyawan'),
            ],
            'info'          => 'nullable|string|max:100',
            'paket'         => 'nullable|string|max:100',
        ], [
            'email_peserta.unique' => 'Email ini sudah terdaftar di webinar tersebut.',
        ]);

        $peserta->update([
            'email_peserta' => strtolower(trim($validated['email_peserta'])),
            'nama_peserta'  => trim($validated['nama_peserta']),
            'no_hp'         => $validated['no_hp'] ?? null,
            'domisili'      => isset($validated['domisili']) ? trim($validated['domisili']) : null,
            'id_perusahaan' => $validated['id_perusahaan'] ?? null,
            'id_sales'      => $validated['id_sales'] ?? null,
            'info'          => $this->normalizeChoice($validated['info'] ?? null, 'info', self::INFO_PRESETS),
            'paket'         => $this->normalizeChoice($validated['paket'] ?? null, 'paket', self::PAKET_PRESETS),
        ]);

        return response()->json(['status' => 'updated', 'data' => $peserta]);
    }

    public function destroy($id)
    {
        $this->authorizeAccess();

        PesertaWebinarSales::findOrFail($id)->delete();

        return response()->json(['status' => 'deleted']);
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

        $companies = Perusahaan::whereNull('deleted_at')
            ->get(['id', 'nama_perusahaan'])
            ->mapWithKeys(fn ($p) => [$normalize($p->nama_perusahaan) => $p->id]);

        $sales = karyawan::whereNotNull('kode_karyawan')
            ->pluck('kode_karyawan')
            ->mapWithKeys(fn ($kode) => [$normalize($kode) => $kode]);

        $existing = PesertaWebinarSales::where('year_mapping_id', $request->year_mapping_id)
            ->pluck('email_peserta')
            ->mapWithKeys(fn ($email) => [$normalize($email) => true])
            ->all();

        $imported = 0;
        $issues = [];

        DB::transaction(function () use ($request, $rows, $headerIndex, $columns, $normalize, $companies, $sales, &$existing, &$imported, &$issues) {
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

                $company = $value('perusahaan');
                $companyId = $companies->get($normalize($company));
                $salesCode = $value('sales');
                $salesId = $sales->get($normalize($salesCode));

                $notes = [];

                if ($company !== '' && !$companyId) {
                    $notes[] = "Perusahaan \"{$company}\" tidak ditemukan.";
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

                $ids = ['id_perusahaan' => $companyId, 'id_sales' => $salesId];
                $info = ['line' => $line, 'perusahaan_file' => $company, 'sales_file' => $salesCode];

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
                ]));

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
            'imported' => $imported,
            'issues'   => $issues,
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