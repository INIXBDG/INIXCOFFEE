<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use App\Models\Perusahaan;
use App\Models\Contact;
use App\Models\karyawan;
use App\Models\Peserta;
use App\Models\User;
use App\Models\TargetActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AktivitasController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View Aktivitas Sales', ['only' => ['index', 'indexJson', 'targetAktivitas', 'semuaTargetAktivitas']]);
        $this->middleware('permission:View Aktivitas Sales|Store Aktivitas Sales', ['only' => ['getContactsAndPeserta']]);
        $this->middleware('permission:Store Aktivitas Sales', ['only' => ['storeNew']]);
        $this->middleware('permission:Update Aktivitas Sales', ['only' => ['update']]);
        $this->middleware('permission:Delete Aktivitas Sales', ['only' => ['delete']]);
    }

    private function isSalesOnly(User $user): bool
    {
        return $user->hasRole('Sales') && !$user->hasAnyRole([
            'Adm Sales',
            'SPV Sales',
            'GM',
            'Direktur Utama',
            'Direktur',
            'Finance & Accounting',
            'HRD',
            'Super Admin',
        ]);
    }

    public function index()
    {
        $user = Auth::user();
        Gate::authorize('akses-crm');

        if (Gate::denies('akses-filter-sales')) {
            $idSales = $user->id_sales;
            $perusahaan = Perusahaan::where('sales_key', $idSales)
                ->select('id', 'nama_perusahaan')
                ->get();
        } else {
            $perusahaan = Perusahaan::select('id', 'nama_perusahaan')->get();
        }

        $sales_option = karyawan::where('jabatan', 'sales')
            ->where('status_aktif', '1')
            ->get();

        $contact = Contact::select('id', 'id_perusahaan', 'nama')->get();

        return view(
            'crm.aktivitas.index',
            compact('perusahaan', 'contact', 'sales_option')
        );
    }

    public function getContactsAndPeserta($id)
    {
        $user = Auth::user();
        if ($this->isSalesOnly($user)) {
            $perusahaan = Perusahaan::findOrFail($id);
            if ((string) $perusahaan->sales_key !== (string) $user->id_sales) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke perusahaan milik sales lain.'], 403);
            }
        }

        $contacts = Contact::where('id_perusahaan', $id)
            ->select('id', 'nama', 'email', 'divisi')
            ->get()
            ->map(function ($contact) {
                return [
                    'id' => $contact->id,
                    'nama' => $contact->nama,
                    'email' => $contact->email,
                    'divisi' => $contact->divisi,
                    'type' => 'contact',
                ];
            });

        $peserta = Peserta::where('perusahaan_key', $id)
            ->select('id', 'nama', 'email')
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'email' => $p->email,
                    'divisi' => 'C-Peserta',
                    'type' => 'peserta',
                ];
            });

        $allData = $contacts->concat($peserta);

        return response()->json($allData);
    }

    public function indexJson(Request $request)
    {
        try {
            $user = Auth::user();
            Gate::authorize('akses-crm');

            $query = Aktivitas::with([
                'contact:id,id_perusahaan,nama,email',
                'contact.perusahaan:id,nama_perusahaan',
                'peserta:id,perusahaan_key,nama,email',
                'peserta.perusahaan:id,nama_perusahaan',
                'perusahaanLangsung:id,nama_perusahaan',
            ])
                ->select('id', 'id_sales', 'id_contact', 'id_peserta', 'aktivitas', 'pax', 'total', 'harga', 'deskripsi', 'waktu_aktivitas', 'created_at', 'foto_lokasi', 'longitude', 'latitude');

            if (Gate::denies('akses-filter-sales')) {
                $query->where('id_sales', $user->id_sales);
            }

            $draw = $request->input('draw', 1);
            $start = $request->input('start', 0);
            $length = $request->input('length', 10);
            $searchValue = $request->input('search.value', '');
            $orderColumnIndex = (int) $request->input('order.0.column', 0);
            $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

            $orderColumns = ['id', 'id_sales', 'id_contact', 'aktivitas', 'pax', 'total', 'harga', 'deskripsi', 'waktu_aktivitas'];
            $orderColumn = $orderColumns[$orderColumnIndex] ?? 'id';

            $totalRecords = $query->count();

            if (!empty($searchValue)) {
                $query->where(function ($q) use ($searchValue) {
                    $q->where('aktivitas', 'like', "%{$searchValue}%")
                        ->orWhere('deskripsi', 'like', "%{$searchValue}%")
                        ->orWhereHas('contact', function ($q2) use ($searchValue) {
                            $q2->where('nama', 'like', "%{$searchValue}%")
                                ->orWhereHas('perusahaan', function ($q3) use ($searchValue) {
                                    $q3->where('nama_perusahaan', 'like', "%{$searchValue}%");
                                });
                        })
                        ->orWhereHas('peserta', function ($q2) use ($searchValue) {
                            $q2->where('nama', 'like', "%{$searchValue}%")
                                ->orWhereHas('perusahaan', function ($q3) use ($searchValue) {
                                    $q3->where('nama_perusahaan', 'like', "%{$searchValue}%");
                                });
                        })
                        ->orWhereHas('perusahaanLangsung', function ($q2) use ($searchValue) {
                            $q2->where('nama_perusahaan', 'like', "%{$searchValue}%");
                        });
                });
            }

            $filterSales = $request->input('filter_sales');
            $filterAktivitas = $request->input('filter_aktivitas');
            $filterWaktuStart = $request->input('filter_waktu_start');
            $filterWaktuEnd = $request->input('filter_waktu_end');
            $filterCreatedStart = $request->input('filter_created_start');
            $filterCreatedEnd = $request->input('filter_created_end');

            if (!empty($filterSales) && !$this->isSalesOnly($user)) {
                $query->where('id_sales', $filterSales);
            }

            if ($filterAktivitas) {
                if ($filterAktivitas === 'Leads') {
                    $query->where('aktivitas', 'PI');
                } else {
                    $query->where('aktivitas', $filterAktivitas);
                }
            }

            if ($filterWaktuStart && $filterWaktuEnd) {
                $query->whereBetween('waktu_aktivitas', [$filterWaktuStart, $filterWaktuEnd]);
            } elseif ($filterWaktuStart) {
                $query->whereDate('waktu_aktivitas', '>=', $filterWaktuStart);
            } elseif ($filterWaktuEnd) {
                $query->whereDate('waktu_aktivitas', '<=', $filterWaktuEnd);
            }

            if ($filterCreatedStart && $filterCreatedEnd) {
                $query->whereBetween('created_at', [$filterCreatedStart, $filterCreatedEnd]);
            } elseif ($filterCreatedStart) {
                $query->whereDate('created_at', '>=', $filterCreatedStart);
            } elseif ($filterCreatedEnd) {
                $query->whereDate('created_at', '<=', $filterCreatedEnd);
            }

            $totalFiltered = $query->count();
            $total = $query->sum('total');

            $data = $query->orderBy('id', 'desc')
                ->orderBy($orderColumn, $orderDirection)
                ->offset($start)
                ->limit($length)
                ->get()
                ->map(fn ($item) => $this->formatActivity($item));

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $totalFiltered,
                'data' => $data,
                'total' => $total,
            ]);
        } catch (\Exception $e) {
            Log::error('IndexJson Error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan pada server. Silakan coba lagi nanti.',
            ], 500);
        }
    }

    private function formatActivity(Aktivitas $item): array
    {
        $namaKontak = null;
        $namaPerusahaan = null;
        $idContact = null;
        $relasi = null;
        $perusahaan = null;

        if ($item->aktivitas === 'PA') {
            $perusahaan = $item->perusahaanLangsung;
            $namaPerusahaan = $perusahaan?->nama_perusahaan;
            $idContact = $item->id_contact;
        } elseif (in_array($item->aktivitas, ['Form_Masuk', 'Regis Form'])) {
            $perusahaan = $item->perusahaanLangsung;

            if (empty($perusahaan) && !empty($item->contact)) {
                $perusahaan = $item->contact->perusahaan;
            }

            $namaPerusahaan = $perusahaan?->nama_perusahaan;
            $idContact = $item->id_contact;
        } else {
            $relasi = $item->id_peserta ? $item->peserta : $item->contact;
            $perusahaan = $relasi?->perusahaan;

            if (!empty($item->id_peserta)) {
                $namaKontak = $item->peserta?->nama;
                $namaPerusahaan = $item->peserta?->perusahaan?->nama_perusahaan;
                $idContact = $item->id_peserta;
            } else {
                $namaKontak = $item->contact?->nama;
                $namaPerusahaan = $item->contact?->perusahaan?->nama_perusahaan;
                $idContact = $item->id_contact;
            }
        }

        if ($item->aktivitas === 'DB' && empty($namaPerusahaan)) {
            $namaPerusahaan = $item->deskripsi
                ? str_replace(['Database baru "', '" berhasil ditambahkan'], '', $item->deskripsi)
                : '-';
        }

        if (empty($namaKontak) && empty($namaPerusahaan)) {
            $kontak = '-';
        } elseif (!empty($namaKontak) && !empty($namaPerusahaan)) {
            $kontak = $namaKontak . ' (' . $namaPerusahaan . ')';
        } else {
            $kontak = $namaKontak ?: $namaPerusahaan;
        }

        $aktivitas = match ($item->aktivitas) {
            'Incharge'    => 'Incharge Inhouse',
            'Form_Masuk'  => 'Regis Form',
            'Form_Keluar' => 'Form Keluar',
            'PI'          => 'Leads',
            default       => ucfirst($item->aktivitas),
        };

        return [
            'id' => $item->id,
            'kontak' => $kontak,
            'contact_type' => in_array($item->aktivitas, ['PA', 'Form_Masuk', 'Regis Form']) ? 'perusahaan' : 'contact',
            'id_sales' => $item->id_sales,
            'aktivitas' => $aktivitas,
            'pax' => $item->pax,
            'harga' => $item->harga,
            'total' => $item->total,
            'deskripsi' => $item->aktivitas === 'DB'
                ? 'Database baru berhasil ditambahkan'
                : $item->deskripsi,
            'waktu_aktivitas' => Carbon::parse($item->waktu_aktivitas)->format('d/m/Y'),
            'id_contact' => $idContact,
            'contact_detail' => [
                'id' => $relasi?->id,
                'nama' => $relasi?->nama,
                'email' => $relasi?->email ?? null,
                'no_telepon' => $relasi?->no_telepon ?? null,
                'perusahaan' => [
                    'id' => $perusahaan?->id,
                    'nama_perusahaan' => $perusahaan?->nama_perusahaan,
                ]
            ],
            'foto_lokasi' => $item->foto_lokasi,
            'longitude' => $item->longitude,
            'latitude' => $item->latitude,
        ];
    }

    public function targetAktivitas($id_sales)
    {
        $user = Auth::user();
        if ($this->isSalesOnly($user) && (string) $id_sales !== (string) $user->id_sales) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke target aktivitas sales lain.'], 403);
        }

        try {
            $target = TargetActivity::where('id_sales', $id_sales)->first();

            if (!$target) {
                return response()->json(['message' => 'Target belum ditetapkan untuk sales ini.'], 404);
            }

            $aktivitas = Aktivitas::with(['contact.perusahaan', 'peserta'])
                ->whereBetween('waktu_aktivitas', [
                    Carbon::now()->startOfWeek(),  // Senin awal minggu
                    Carbon::now()->endOfWeek()     // Minggu akhir minggu
                ])
                ->whereYear('waktu_aktivitas', Carbon::now()->year)
                ->get();
            $deadline = \Carbon\Carbon::parse($target->deadline)->format('d/m/Y');

            // Daftar jenis aktivitas yang akan dibandingkan
            $jenisAktivitas = [
                'Contact',
                'Call',
                'Visit',
                'Email',
                'Meet',
                'DB',
                'PA',
                'PI',
                'Incharge',
                'Telemarketing',
                'FormM',
                'FormK'
            ];

            $hasil = [];

            foreach ($jenisAktivitas as $jenis) {
                $targetJumlah = $target->$jenis ?? 0;

                // Hitung realisasi aktual dari tabel Aktivitas
                $realisasi = Aktivitas::where('id_sales', $id_sales)
                    ->where(function ($q) use ($jenis) {
                        // Sesuaikan nama field dengan nilai di DB
                        if ($jenis === 'FormM') {
                            $q->where('aktivitas', 'Form_Masuk');
                        } elseif ($jenis === 'FormK') {
                            $q->where('aktivitas', 'Form_Keluar');
                        } else {
                            $q->where('aktivitas', $jenis);
                        }
                    })
                    ->count();

                // Tentukan status capaian
                $status = match (true) {
                    $realisasi >= $targetJumlah && $targetJumlah > 0 => '✅ Tercapai',
                    $realisasi < $targetJumlah && $targetJumlah > 0 => '❌ Belum tercapai',
                    default => '-',
                };

                $hasil[] = [
                    'jenis' => $jenis,
                    'target' => $targetJumlah,
                    'realisasi' => $realisasi,
                    'status' => $status,
                    'deadline' => $deadline
                ];
            }

            return response()->json([
                'sales' => $id_sales,
                'deadline' => $deadline,
                'data' => $hasil
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Gagal memuat target aktivitas.'], 500);
        }
    }

    public function semuaTargetAktivitas()
    {
        try {
            Gate::authorize('akses-crm');
            $user = auth()->user();

            $jenisAktivitas = [
                'Contact',
                'Call',
                'Visit',
                'Email',
                'Meet',
                'DB',
                'PA',
                'PI',
                'Incharge',
                'Telemarketing',
                'FormM',
                'FormK'
            ];

            $activityTypeMap = [
                'FormM' => 'Form_Masuk',
                'FormK' => 'Form_Keluar',
            ];

            $activityTypes = array_merge(
                array_values($activityTypeMap),
                array_diff($jenisAktivitas, array_keys($activityTypeMap))
            );

            $buildHasil = function (
                TargetActivity $target,
                string $idSales,
                $activityCounts
            ) use ($jenisAktivitas, $activityTypeMap) {
                $deadline = \Carbon\Carbon::parse($target->deadline)->format('d/m/Y');
                $salesCounts = $activityCounts->get($idSales, collect());
                $hasil = [];

                foreach ($jenisAktivitas as $jenis) {
                    $targetJumlah = $target->$jenis ?? 0;
                    $activityType = $activityTypeMap[$jenis] ?? $jenis;
                    $realisasi = (int) $salesCounts->get($activityType, 0);

                    $hasil[] = [
                        'jenis' => $jenis,
                        'target' => $targetJumlah,
                        'realisasi' => $realisasi,
                        'percent' => $targetJumlah > 0
                            ? round(($realisasi / $targetJumlah) * 100)
                            : 0,
                        'deadline' => $deadline
                    ];
                }

                return [$deadline, $hasil];
            };

            if (Gate::denies('akses-filter-sales')) {
                $target = TargetActivity::where('id_sales', $user->id_sales)->first();

                if (!$target) {
                    return response()->json([
                        'message' => 'Belum ada target aktivitas.'
                    ]);
                }

                $activityCounts = Aktivitas::query()
                    ->select('id_sales', 'aktivitas')
                    ->selectRaw('COUNT(*) as total')
                    ->where('id_sales', $user->id_sales)
                    ->whereIn('aktivitas', $activityTypes)
                    ->groupBy('id_sales', 'aktivitas')
                    ->get()
                    ->groupBy('id_sales')
                    ->map(fn ($rows) => $rows->mapWithKeys(
                        fn ($row) => [
                            $row->aktivitas => (int) $row->total
                        ]
                    ));

                [$deadline, $hasil] = $buildHasil(
                    $target,
                    $user->id_sales,
                    $activityCounts
                );

                return response()->json([
                    'id_sales' => $user->id_sales,
                    'deadline' => $deadline,
                    'data' => $hasil
                ]);
            }

            $salesList = User::whereNotNull('id_sales')
                ->whereNotIn('jabatan', [
                    'Adm Sales',
                    'SPV Sales',
                    'HRD',
                    'Finance & Accounting',
                    'GM',
                    'Direktur Utama',
                    'Direktur',
                ])
                ->get();

            $salesIds = $salesList->pluck('id_sales');

            $targets = TargetActivity::whereIn('id_sales', $salesIds)
                ->get()
                ->groupBy('id_sales')
                ->map(fn ($rows) => $rows->first());

            $activityCounts = Aktivitas::query()
                ->select('id_sales', 'aktivitas')
                ->selectRaw('COUNT(*) as total')
                ->whereIn('id_sales', $salesIds)
                ->whereIn('aktivitas', $activityTypes)
                ->groupBy('id_sales', 'aktivitas')
                ->get()
                ->groupBy('id_sales')
                ->map(fn ($rows) => $rows->mapWithKeys(
                    fn ($row) => [
                        $row->aktivitas => (int) $row->total
                    ]
                ));

            $data = [];

            foreach ($salesList as $sales) {
                $target = $targets->get($sales->id_sales);

                if (!$target) {
                    continue;
                }

                [$deadline, $hasil] = $buildHasil(
                    $target,
                    $sales->id_sales,
                    $activityCounts
                );

                $data[] = [
                    'id_sales' => $sales->id_sales,
                    'deadline' => $deadline,
                    'data' => $hasil
                ];
            }

            return response()->json([
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal memuat semua target aktivitas.'
            ], 500);
        }
    }
    public function storeNew(Request $request)
    {
        Gate::authorize('akses-tambah-lead');

        $rules = [
            'id_perusahaan'   => 'nullable|integer',
            'id_peluang'      => 'nullable|integer',
            'id_contact'      => 'nullable',
            'aktivitas'       => 'required|in:Call,Email,Visit,Meet,Incharge,PA,PI,DB,Telemarketing,Form_Masuk,Form_Keluar',
            'deskripsi'       => 'nullable|string',
            'waktu_aktivitas' => 'required|date',
            'total'           => 'nullable|numeric',
            'foto_lokasi'     => 'nullable|string',
            'file_foto'       => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
            'latitude'        => 'nullable|string',
            'longitude'       => 'nullable|string',
        ];

        if (!in_array($request->aktivitas, ['Visit', 'Form_Keluar', 'Form_Masuk'])) {
            $rules['id_contact'] = 'required';
        }

        if (in_array($request->aktivitas, ['PA', 'Form_Masuk'])) {
            $rules['id_perusahaan'] = 'required|integer';
        }

        $validated = $request->validate($rules);
        $user = auth()->user();

        if (Gate::allows('akses-pilih-sales')) {
            $validated['id_sales'] = $request->id_sales;
        } else {
            $validated['id_sales'] = $user->id_sales;
        }

        $aktivitasData = $validated;
        $folderPath = "uploads/aktivitas/visit/";

        if ($request->aktivitas === 'Visit' && $request->filled('foto_lokasi')) {
            $img = (string) $request->foto_lokasi;

            if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/=\r\n]+)$/i', $img, $matches)) {
                return response()->json(['error' => 'Format gambar base64 tidak valid. Hanya JPEG, PNG, atau WEBP yang diizinkan.'], 422);
            }

            $image_base64 = base64_decode($matches[2], true);
            if ($image_base64 === false || strlen($image_base64) > 5 * 1024 * 1024) {
                return response()->json(['error' => 'Ukuran atau isi gambar tidak valid (maksimal 5MB).'], 422);
            }

            $imageInfo = @getimagesizefromstring($image_base64);
            $mimeToExt = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            $detectedMime = $imageInfo['mime'] ?? '';
            if (!isset($mimeToExt[$detectedMime])) {
                return response()->json(['error' => 'File bukan gambar valid (JPEG/PNG/WEBP).'], 422);
            }

            $fileName = 'visit_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $mimeToExt[$detectedMime];
            $targetDir = public_path($folderPath);

            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            file_put_contents($targetDir . $fileName, $image_base64);
            $aktivitasData['foto_lokasi'] = $folderPath . $fileName;
            $aktivitasData['latitude'] = $request->latitude;
            $aktivitasData['longitude'] = $request->longitude;
        } elseif ($request->hasFile('file_foto')) {
            $file = $request->file('file_foto');
            $path = $file->getRealPath();

            $exif = @exif_read_data($path);
            $lat = null;
            $lng = null;

            if ($exif && isset($exif['GPSLatitude'], $exif['GPSLatitudeRef'], $exif['GPSLongitude'], $exif['GPSLongitudeRef'])) {
                $lat = $this->gpsToDecimal($exif['GPSLatitude'], $exif['GPSLatitudeRef']);
                $lng = $this->gpsToDecimal($exif['GPSLongitude'], $exif['GPSLongitudeRef']);
            }

            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $safeExt = strtolower((string) $file->extension());
            if (!in_array($safeExt, $allowedExts, true)) {
                return response()->json(['error' => 'Format file foto tidak diizinkan.'], 422);
            }

            $targetDir = public_path($folderPath);
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $fileName = 'visit_up_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
            $file->move($targetDir, $fileName);

            $aktivitasData['foto_lokasi'] = $folderPath . $fileName;
            $aktivitasData['latitude'] = $lat;
            $aktivitasData['longitude'] = $lng;
        }

        if ($request->id_contact === 'new') {
            $contact = Contact::create([
                'id_perusahaan' => (int) $request->id_perusahaan,
                'sales_key'     => $aktivitasData['id_sales'],
                'nama'          => trim($request->nama_perusahaan),
                'email'         => trim($request->email_perusahaan),
                'cp'            => trim($request->cp_perusahaan),
                'divisi'        => trim($request->divisi_perusahaan),
                'status'        => '1'
            ]);
            $aktivitasData['id_contact'] = $contact->id;

            $newAktivitas = new Aktivitas();
            $newAktivitas->id_sales = $aktivitasData['id_sales'];
            $newAktivitas->id_contact = $contact->id;
            $newAktivitas->aktivitas = 'Contact';
            $newAktivitas->deskripsi = 'Contact baru"' . $contact->nama . '" berhasil ditambahkan';
            $newAktivitas->waktu_aktivitas = $aktivitasData['waktu_aktivitas'];
            $newAktivitas->save();
        } elseif ($request->filled('id_contact')) {
            if ($request->contact_type === 'peserta') {
                $aktivitasData['id_peserta'] = $request->id_contact;
                $aktivitasData['id_contact'] = null;
            } else {
                $aktivitasData['id_contact'] = $request->id_contact;
                $aktivitasData['id_peserta'] = null;
            }
        }

        if (in_array($request->aktivitas, ['PA', 'Form_Masuk'])) {
            $aktivitasData['id_contact'] = $request->id_perusahaan;
            $aktivitasData['id_peserta'] = null;
        }

        if ($request->filled('pax')) $aktivitasData['pax'] = $request->pax;
        if ($request->filled('harga')) $aktivitasData['harga'] = (int)str_replace('.', '', $request->harga);
        if ($request->filled('pax') && $request->filled('harga')) {
            $aktivitasData['total'] = $aktivitasData['pax'] * $aktivitasData['harga'];
        }

        try {
            $aktivitas = Aktivitas::create($aktivitasData);
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Aktivitas berhasil disimpan',
                    'data' => $aktivitas
                ]);
            }

            return back()->with([
                'message' => 'Aktivitas berhasil disimpan'
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal simpan aktivitas', [
                'error' => $e->getMessage(),
                'data' => $aktivitasData
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan aktivitas'
                ], 500);
            }

            return back()->withErrors([
                'db' => 'Gagal menyimpan data'
            ]);
        }
    }

    private function gps2Num($coordPart)
    {
        $parts = explode('/', $coordPart);
        if (count($parts) == 1) return (float)$parts[0];
        return (float)$parts[0] / (float)$parts[1];
    }

    private function gpsToDecimal($coordinates, $hemisphere)
    {
        $degrees = $this->gps2Num($coordinates[0]);
        $minutes = $this->gps2Num($coordinates[1]);
        $seconds = $this->gps2Num($coordinates[2]);
        $flip = ($hemisphere == 'W' || $hemisphere == 'S') ? -1 : 1;
        return $flip * ($degrees + ($minutes / 60) + ($seconds / 3600));
    }

    public function delete($id)
    {
        try {
            $aktivitas = Aktivitas::find($id);

            if (!$aktivitas) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aktivitas tidak ditemukan.',
                ], 404);
            }

            $user = Auth::user();
            if ($this->isSalesOnly($user) && (string) $aktivitas->id_sales !== (string) $user->id_sales) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin menghapus aktivitas milik sales lain.',
                ], 403);
            }

            $aktivitas->delete();

            return response()->json([
                'success' => true,
                'message' => 'Aktivitas berhasil dihapus.',
                'id' => $id
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal menghapus aktivitas.',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $aktivitas = Aktivitas::findOrFail($id);

        $user = Auth::user();
        if ($this->isSalesOnly($user) && (string) $aktivitas->id_sales !== (string) $user->id_sales) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengubah aktivitas milik sales lain.',
            ], 403);
        }

        $request->validate([
            'id_contact' => 'nullable|integer',
            'aktivitas' => 'required|in:Call,Email,Visit,Meet,Incharge,PA,PI,DB,Telemarketing,Form_Masuk,Form_Keluar,Contact,Leads,Regis Form',
            'deskripsi' => 'nullable|string',
            'waktu_aktivitas' => 'required|date',
            'pax' => 'nullable|numeric|min:0',
            'harga' => 'nullable|numeric|min:0',
        ]);

        // Data dasar yang selalu diupdate
        $updateData = [
            'id_contact' => $request->id_contact,
            'aktivitas' => $request->aktivitas,
            'deskripsi' => $request->deskripsi,
            'waktu_aktivitas' => $request->waktu_aktivitas,
        ];

        // Jika termasuk aktivitas yang membutuhkan pax dan harga
        if (in_array($request->aktivitas, ['PA', 'Form_Masuk', 'Form_Keluar'])) {
            $updateData['pax'] = $request->filled('pax') ? $request->pax : null;
            $updateData['harga'] = $request->filled('harga') ? $request->harga : null;

            if ($request->filled('pax') && $request->filled('harga')) {
                $updateData['total'] = $request->pax * $request->harga;
            } else {
                $updateData['total'] = null;
            }
        }
        // Selain itu, kosongkan nilai-nilai ini
        else {
            $updateData['pax'] = null;
            $updateData['harga'] = null;
            $updateData['total'] = null;
        }

        // Lakukan 1x update
        $aktivitas->update($updateData);

        return response()->json([
            'message' => 'Aktivitas berhasil diperbarui.',
        ]);
    }
}
