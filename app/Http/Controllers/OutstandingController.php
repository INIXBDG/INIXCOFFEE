<?php

namespace App\Http\Controllers;

use App\Exports\OutstandingReportExport;
use App\Exports\RkmExport;
use App\Models\AbsensiPDF;
use App\Models\ApprovalPendapatan;
use App\Models\Certificate;
use App\Models\Invoice;
use App\Models\jabatan;
use App\Models\karyawan;
use App\Models\Kwitansi;
use App\Models\outstanding;
use App\Models\outstanding as ModelsOutstanding;
use App\Models\Registrasi;
use App\Models\RKM;
use App\Models\PicPenagihanInvoice;
use App\Models\SertifikatPDF;
use App\Models\trackingOutstanding;
use App\Models\User;
use App\Notifications\OutstandingNotification;
use App\Notifications\OutstandingPaNotification;
use App\Notifications\OutstandingSelesai;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Mostafaznv\PdfOptimizer\Enums\PdfSettings;
use Mostafaznv\PdfOptimizer\Enums\ColorConversionStrategy;
use Mostafaznv\PdfOptimizer\Laravel\Facade\PdfOptimizer as FacadePdfOptimizer;
use Mostafaznv\PdfOptimizer\PdfOptimizer as PdfOptimizerPdfOptimizer;
use Maatwebsite\Excel\Facades\Excel;
use App\Support\CacheRegistry;
use Illuminate\Support\Facades\Cache;

class OutstandingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View Outstanding|Create Outstanding|Edit Outstanding|Delete Outstanding');
        $this->middleware('permission:Create Outstanding', ['only' => ['create', 'store', 'singkronDataOutstanding']]);
        $this->middleware('permission:Edit Outstanding', ['only' => ['edit', 'update']]);
        $this->middleware('permission:Delete Outstanding', ['only' => ['destroy']]);
    }

    public function index()
    {
        // $materis = outstanding::all();

        // return view('outstanding.index', compact('materis'));
        return view('outstanding.index');
    }

    private function redirectToIndex(Request $request, string $message)
    {
        $returnUrl = $request->input('return_url', session()->pull('outstanding_return_url'));

        if (!$returnUrl || strpos($returnUrl, url('/outstanding')) !== 0) {
            $returnUrl = route('outstanding.index');
        }

        return redirect($returnUrl)->with(['success' => $message]);
    }

    public function singkronDataOutstanding(Request $request)
    {
        $tanggal_awal = $request->input('tanggal_awal');
        $tanggal_akhir = $request->input('tanggal_akhir');

        Carbon::setWeekStartsAt(Carbon::MONDAY);
        Carbon::setWeekEndsAt(Carbon::SUNDAY);

        if (empty($tanggal_awal) || empty($tanggal_akhir)) {
            $startOfWeek = Carbon::now()->startOfWeek()->toDateString();
            $endOfWeek = Carbon::now()->endOfWeek()->toDateString();
        } else {
            $startOfWeek = Carbon::parse($tanggal_awal)->toDateString();
            $endOfWeek = Carbon::parse($tanggal_akhir)->toDateString();
        }

        $existing = outstanding::pluck('id_rkm')->toArray();

        $rkms = RKM::whereBetween('tanggal_awal', [$startOfWeek, $endOfWeek])
            ->where('status', '0')
            ->whereNotIn('id', $existing)
            ->get();

        if ($rkms->isEmpty()) {
            return redirect()
                ->route('outstanding.index')
                ->with(['info' => 'Tidak ada data baru untuk disinkronkan.']);
        }

        foreach ($rkms as $rkm) {
            $approvalPendapatan = ApprovalPendapatan::where('id_rkm', $rkm->id)->first();

            $netSales = $approvalPendapatan
                ? ($approvalPendapatan->total_penjualan_sales ?? $rkm->harga_jual)
                : $rkm->harga_jual;

            $jumlahPembayaran = $approvalPendapatan ? $approvalPendapatan->jumlah_pembayaran : null;
            $tanggalBayar = $approvalPendapatan ? $approvalPendapatan->tanggal_pembayaran : null;

            $ppn = $approvalPendapatan ? $approvalPendapatan->PPN : null;
            $pph = $approvalPendapatan ? $approvalPendapatan->PPH : null;
            $biayaAdmin = $approvalPendapatan ? $approvalPendapatan->biaya_admin : null;

            $potonganData = [];
            if ($approvalPendapatan) {
                if ($ppn) {
                    $potonganData[] = ['jenis' => 'PPN', 'jumlah' => $ppn];
                }
                if ($pph) {
                    $potonganData[] = ['jenis' => 'PPH', 'jumlah' => $pph];
                }
                if ($biayaAdmin) {
                    $potonganData[] = ['jenis' => 'biaya_admin', 'jumlah' => $biayaAdmin];
                }
            }

            $outstanding = outstanding::create([
                'id_rkm' => $rkm->id,
                'due_date' => Carbon::parse($rkm->tanggal_akhir)->addMonths(6)->toDateString(),
                'sales_key' => $rkm->sales_key,
                'net_sales' => $netSales,
                'jumlah_pembayaran' => $jumlahPembayaran,
                'tanggal_bayar' => $tanggalBayar,
                'ppn' => $ppn,
                'pph' => $pph,
                'biaya_admin' => $biayaAdmin,
                'jumlah_potongan' => !empty($potonganData) ? $potonganData : null,
                'jenis_potongan' => !empty($potonganData) ? array_column($potonganData, 'jenis') : null,
            ]);

            if (!$outstanding || !$outstanding->id) {
                return back()->with('error', 'Data tidak berhasil disimpan.');
            }

            $status_tracking = [
                'invoice' => 0,
                'faktur_pajak' => 0,
                'dokumen_tambahan' => 0,
                'konfir_cs' => 0,
                'tracking_dokumen' => 0,
                'no_resi' => 0,
                'konfir_pic' => 0,
                'pembayaran' => 0,
            ];

            $request_status = $request->status_tracking;
            $active_statuses = [
                'invoice' => ['invoice'],
                'faktur_pajak' => ['invoice', 'faktur_pajak'],
                'dokumen_tambahan' => ['invoice', 'faktur_pajak', 'dokumen_tambahan'],
                'konfir_cs' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs'],
                'tracking_dokumen' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen'],
                'no_resi' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen', 'no_resi'],
                'konfir_pic' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen', 'no_resi', 'konfir_pic'],
                'pembayaran' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen', 'no_resi', 'konfir_pic', 'pembayaran'],
            ];

            if (array_key_exists($request_status, $active_statuses)) {
                foreach ($active_statuses[$request_status] as $status) {
                    $status_tracking[$status] = 1;
                }
            }

            trackingOutstanding::create(
                array_merge($status_tracking, [
                    'id_outstanding' => $outstanding->id,
                    'status_resi' => $request->status_resi ?? '-',
                    'status_pic' => $request->status_pic ?? '-',
                ]),
            );

            $rkmData = RKM::with('perusahaan', 'materi')->find($rkm->id);
            if ($rkmData) {
                $data = [
                    'nama_materi' => $rkmData->materi->nama_materi,
                    'nama_perusahaan' => $rkmData->perusahaan->nama_perusahaan,
                    'due_date' => $outstanding->due_date,
                    'status_pembayaran' => $request->status_pembayaran,
                    'sales_key' => $rkmData->sales_key,
                ];

                $sales = $rkmData->sales_key;

                $Finance = karyawan::where('jabatan', 'Finance & Accounting')->pluck('kode_karyawan')->toArray();
                $Offman = karyawan::where('jabatan', 'Office Manager')->first();
                $kooroff = karyawan::where('jabatan', 'Koordinator Office')->first();

                $users = array_merge($Finance, [$Offman?->kode_karyawan], [$kooroff?->kode_karyawan], [$sales]);

                $users = array_filter($users);
                $notifiedUsers = User::whereHas('karyawan', function ($q) use ($users) {
                    $q->whereIn('kode_karyawan', $users);
                })->get();

                // FIX: sebelumnya $notifiedUsers->id dipanggil pada Collection (hasilnya null).
                // Kirim per user dengan receiverId masing-masing, sama seperti di store().
                foreach ($notifiedUsers as $notifiedUser) {
                    NotificationFacade::send($notifiedUser, new OutstandingNotification($data, '/outstanding', $notifiedUser->id));
                }
            }
        }

        // Invalidasi hanya namespace outstanding tanpa FLUSHDB seluruh Redis
        CacheRegistry::bumpOutstandingVersion();

        if (empty($tanggal_awal) || empty($tanggal_akhir)) {
            return redirect()
                ->route('outstanding.index')
                ->with(['success' => 'Data Outstanding berhasil disinkronkan! Harap isi detail data outstanding minggu ini.']);
        } else {
            $startOfWeek = Carbon::parse($tanggal_awal)->toDateString();
            $endOfWeek = Carbon::parse($tanggal_akhir)->toDateString();
            return redirect()
                ->route('outstanding.index')
                ->with(['success' => 'Data Outstanding berhasil disinkronkan untuk minggu ' . $startOfWeek . ' - ' . $endOfWeek]);
        }
    }

    public function getOutstandingLunas(Request $request)
    {
        $tahun = $request->input('tahun', date('Y'));
        $users = auth()->user();
        $idSales = $users->jabatan == 'SPV Sales' ? '' : $users->id_sales;
        $cacheKey = CacheRegistry::outstandingKey('lunas_' . $tahun . '_' . $users->id);
        $yearStart = Carbon::create((int) $tahun, 1, 1)->startOfYear();
        $yearEnd = $yearStart->copy()->endOfYear();

        $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($yearStart, $yearEnd, $idSales) {
            $query = outstanding::with('rkm', 'rkm.perusahaan', 'rkm.materi', 'tracking_outstanding')
                ->where('status_pembayaran', '1')
                ->whereBetween('created_at', [$yearStart, $yearEnd]);

            if ($idSales) {
                $query->whereHas('rkm', function ($q) use ($idSales) {
                    $q->where('sales_key', $idSales);
                });
            }

            return $query->get();
        });

        // Ambil sekali, bukan per-item (fix N+1)
        $existingPicRkms = PicPenagihanInvoice::pluck('id_rkm')->toArray();

        $data->map(function ($item) use ($existingPicRkms) {
            $item->has_pic_penagihan = in_array($item->id_rkm, $existingPicRkms);
            return $item;
        });

        return response()->json(['data' => $data]);
    }

    public function getOutstandingHutang(Request $request)
    {
        $tahun = $request->input('tahun', date('Y'));
        $user = auth()->user();
        $idSales = $user->jabatan == 'SPV Sales' ? '' : $user->id_sales;
        $cacheKey = CacheRegistry::outstandingKey('hutang_' . $tahun . '_' . $user->id);
        $yearStart = Carbon::create((int) $tahun, 1, 1)->startOfYear();
        $yearEnd = $yearStart->copy()->endOfYear();

        $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($yearStart, $yearEnd, $idSales) {
            $query = outstanding::with('rkm.invoice', 'rkm.perusahaan', 'rkm.materi', 'tracking_outstanding')
                ->where('status_pembayaran', '0')
                ->whereBetween('created_at', [$yearStart, $yearEnd]);

            if ($idSales) {
                $query->whereHas('rkm', function ($q) use ($idSales) {
                    $q->where('sales_key', $idSales);
                });
            }

            return $query->get();
        });

        return response()->json(['data' => $data]);
    }

    public function getOutstandingRKM($year, $month)
    {
        $existingRKMs = outstanding::pluck('id_rkm')->toArray();
        $user = auth()->user()->id_sales;

        $query = RKM::with(['perusahaan', 'materi', 'approvalPendapatan'])
            ->whereYear('tanggal_awal', $year)
            ->whereMonth('tanggal_awal', $month)
            ->whereNotIn('id', $existingRKMs);

        if ($user) {
            $query->where('sales_key', $user);
        }

        $outstanding = $query->get()->map(function ($rkm) {
            $approval = $rkm->approvalPendapatan;
            $hargaNet = $approval ? ($approval->total_penjualan_sales ?? $rkm->harga_jual) : $rkm->harga_jual;
            $pax = $approval ? ($approval->pax ?? $rkm->pax) : $rkm->pax;

            return [
                'id' => $rkm->id,
                'materi' => $rkm->materi,
                'perusahaan' => $rkm->perusahaan,
                'pax' => $pax,
                'harga_jual' => $rkm->harga_jual,
                'harga_net' => $hargaNet,
                'registrasi_form' => $rkm->registrasi_form ?? '-',
                'sales_key' => $rkm->sales_key,
                'cp' => $rkm->perusahaan?->cp ?? '-',
                'total_net_sales' => $hargaNet * $pax,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'List Outstanding RKM',
            'data' => $outstanding,
        ]);
    }

    public function getOutstandingPA(Request $request)
    {
        // Ambil input bulan (format: 2026-02)
        $bulanInput = $request->input('bulan', date('Y-m'));
        $carbonDate = Carbon::parse($bulanInput);
        $cacheKey = CacheRegistry::outstandingKey('pa_' . $bulanInput);
        $monthStart = $carbonDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $carbonDate->copy()->endOfMonth()->toDateString();

        $rkm = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($monthStart, $monthEnd) {
            return RKM::with(['perhitunganNetSales', 'outstanding', 'perusahaan', 'materi'])
                ->whereBetween('tanggal_akhir', [$monthStart, $monthEnd])
                ->whereHas('outstanding', function ($query) {
                    $query->where('status_pembayaran', '1');
                })
                ->whereHas('perhitunganNetSales')
                ->get();
        });

        return response()->json(['data' => $rkm]);
    }

    public function detailPA($id)
    {
        $rkm = RKM::with(['perhitunganNetSales.peserta', 'outstanding', 'perusahaan', 'materi'])
            ->where('id', $id)
            ->whereHas('outstanding', function ($query) {
                $query->where('status_pembayaran', '1');
            })
            ->whereHas('perhitunganNetSales')
            ->firstOrFail();

        return view('outstanding.detailPA', compact('rkm'));
    }

    public function create()
    {
        return view('outstanding.create');
    }

    public function store(Request $request)
    {
        // Validasi form
        $this->validate($request, [
            'id_rkm' => 'required',
            'net_sales' => 'nullable',
            'status_pembayaran' => 'required',
            'due_date' => 'required',
            'pic' => 'nullable',
            'tanggal_bayar' => 'nullable',
            'sales_key' => 'required',
        ]);

        // Simpan data outstanding
        $rkm = RKM::find($request->id_rkm);

        $dueDate = Carbon::parse($rkm->tanggal_akhir)->addMonths(6);

        $outstanding = outstanding::create([
            'id_rkm' => $request->id_rkm,
            'net_sales' => $request->net_sales,
            'status_pembayaran' => $request->status_pembayaran,
            'due_date' => $dueDate,
            'pic' => $request->pic,
            'sales_key' => $request->sales_key,
            'tanggal_bayar' => $request->tanggal_bayar,
            'status' => $request->status,
        ]);

        // Inisialisasi status tracking
        $status_tracking = [
            'invoice' => 0,
            'faktur_pajak' => 0,
            'dokumen_tambahan' => 0,
            'konfir_cs' => 0,
            'tracking_dokumen' => 0,
            'no_resi' => 0,
            'konfir_pic' => 0,
            'pembayaran' => 0,
        ];

        // Ambil status dari request
        $request_status = $request->status_tracking;

        // Daftar status yang harus diaktifkan
        $active_statuses = [
            'invoice' => ['invoice'],
            'faktur_pajak' => ['invoice', 'faktur_pajak'],
            'dokumen_tambahan' => ['invoice', 'faktur_pajak', 'dokumen_tambahan'],
            'konfir_cs' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs'],
            'tracking_dokumen' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen'],
            'no_resi' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen', 'no_resi'],
            'konfir_pic' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen', 'no_resi', 'konfir_pic'],
            'pembayaran' => ['invoice', 'faktur_pajak', 'dokumen_tambahan', 'konfir_cs', 'tracking_dokumen', 'no_resi', 'konfir_pic', 'pembayaran'],
        ];

        // Atur status tracking berdasarkan request
        if (array_key_exists($request_status, $active_statuses)) {
            foreach ($active_statuses[$request_status] as $status) {
                $status_tracking[$status] = 1;
            }
        }

        // Cek entri di trackingOutstanding
        $tracking = trackingOutstanding::where('id_outstanding', $outstanding->id)->first();

        if ($tracking) {
            // Update entri yang ada
            $tracking->update(
                array_merge($status_tracking, [
                    'status_resi' => $request->status_resi ?? '-',
                    'status_pic' => $request->status_pic ?? '-',
                    'updated_at' => now(),
                ]),
            );
        } else {
            // Buat entri baru
            trackingOutstanding::create(
                array_merge($status_tracking, [
                    'id_outstanding' => $outstanding->id,
                    'status_resi' => $request->status_resi ?? '-',
                    'status_pic' => $request->status_pic ?? '-',
                ]),
            );
        }

        //CATATAN : JIKA MENGUPDATE UBAH DI MIGRATION TRACKING OUTSTANDINGNYA JUGA AGAR SELARAS ATAU TAMBAHKAN MIGRATE BARU

        // Ambil data RKM yang berkaitan
        $rkm = RKM::with('perusahaan', 'materi')->where('id', $request->id_rkm)->first(); // gunakan first() bukan get()

        if ($rkm) {
            $data = [
                'nama_materi' => $rkm->materi->nama_materi,
                'nama_perusahaan' => $rkm->perusahaan->nama_perusahaan,
                'due_date' => $request->due_date,
                'net_sales' => $request->net_sales,
                'status_pembayaran' => $request->status_pembayaran,
                'sales_key' => $rkm->sales_key,
            ];
            $sales = $rkm->sales_key;
            $Finance = karyawan::where('jabatan', 'Finance & Accounting')->pluck('kode_karyawan')->toArray(); // Mengambil kode_karyawan dari semua karyawan Finance
            $Offman = karyawan::where('jabatan', 'Office Manager')->first();
            $kooroff = karyawan::where('jabatan', 'Koordinator Office')->first();
            // $GM = aryawan::where('jabatan', 'GM')->first();

            // Menggabungkan kode_karyawan dalam satu array, termasuk Office Manager dan GM
            $users = array_merge(
                $Finance, // Menambahkan semua kode_karyawan dari Finance ke array
                [$Offman ? $Offman->kode_karyawan : null],
                [$kooroff ? $kooroff->kode_karyawan : null],
                // [$GM ? $GM->kode_karyawan : null],
                [$sales ? $sales : null],
            );

            // Filter array untuk menghapus nilai null
            $users = array_filter($users);

            // Ambil user berdasarkan kode_karyawan yang sesuai
            $users = User::whereHas('karyawan', function ($query) use ($users) {
                $query->whereIn('kode_karyawan', $users);
            })->get();

            $path = '/outstanding';

            // Kirim notifikasi ke setiap user yang ditemukan
            foreach ($users as $user) {
                $receiverId = $user->id;
                NotificationFacade::send($user, new OutstandingNotification($data, $path, $receiverId));
            }
        }

        // Invalidasi cache setelah data baru disimpan (aman untuk Redis)
        CacheRegistry::bumpOutstandingVersion();

        return redirect()
            ->route('outstanding.index')
            ->with(['success' => 'Data Berhasil Disimpan!']);
    }

    public function edit(Request $request, $id)
    {
        // Simpan URL asal (tab & halaman index) agar update() bisa kembali ke sana
        $returnUrl = $request->query('return');
        if ($returnUrl && strpos($returnUrl, url('/outstanding')) === 0) {
            session(['outstanding_return_url' => $returnUrl]);
        }
        
        $outstanding = outstanding::with('rkm.perusahaan', 'rkm.materi', 'rkm.approvalPendapatan')->findOrFail($id);
        $tracking_outstanding = trackingOutstanding::where('id_outstanding', $id)->first();

        $approval = $outstanding->rkm->approvalPendapatan;
        $hargaNet = $approval ? ($approval->total_penjualan_sales ?? $outstanding->rkm->harga_jual) : $outstanding->rkm->harga_jual;
        $pax = $approval ? ($approval->pax ?? $outstanding->rkm->pax) : $outstanding->rkm->pax;
        $totalNetSales = $hargaNet * $pax;

        $potongan = [];
        if (!empty($outstanding->jumlah_potongan)) {
            $potongan = is_string($outstanding->jumlah_potongan)
                ? json_decode($outstanding->jumlah_potongan, true)
                : $outstanding->jumlah_potongan;
        }

        $currentStatus = '';
        if ($tracking_outstanding) {
            if ($tracking_outstanding->pembayaran == 1) {
                $currentStatus = 'pembayaran';
            } elseif ($tracking_outstanding->konfir_pic == 1) {
                $currentStatus = 'konfir_pic';
            } elseif ($tracking_outstanding->no_resi == 1) {
                $currentStatus = 'no_resi';
            } elseif ($tracking_outstanding->tracking_dokumen == 1) {
                $currentStatus = 'tracking_dokumen';
            } elseif ($tracking_outstanding->konfir_cs == 1) {
                $currentStatus = 'konfir_cs';
            } elseif ($tracking_outstanding->dokumen_tambahan == 1) {
                $currentStatus = 'dokumen_tambahan';
            } elseif ($tracking_outstanding->faktur_pajak == 1) {
                $currentStatus = 'faktur_pajak';
            } elseif ($tracking_outstanding->invoice == 1) {
                $currentStatus = 'invoice';
            }
        }

        Log::info('Edit Outstanding', [
            'id' => $id,
            'status_pembayaran' => $outstanding->status_pembayaran,
            'tracking_exists' => $tracking_outstanding ? true : false,
            'tracking_data' => $tracking_outstanding ? $tracking_outstanding->toArray() : null,
            'currentStatus' => $currentStatus
        ]);

        return view('outstanding.edit', compact('outstanding', 'tracking_outstanding', 'potongan', 'currentStatus', 'totalNetSales'));
    }

    public function update(Request $request, $id)
    {
        // Validasi
        $this->validate($request, [
            'id_rkm' => 'required|exists:r_k_m_s,id',
            'net_sales' => 'nullable|numeric',
            'no_regist' => 'nullable|string|max:255',
            'no_invoice' => 'nullable|string|max:255',
            'tanggal_bayar' => 'nullable|date',
            'status_pembayaran' => 'required|in:0,1',
            'jumlah_pembayaran' => 'nullable|numeric',
            'due_date' => 'required|date',
            'pic' => 'required|string|max:255',
            'sales_key' => 'required|string|max:255',
            'faktur_pajak' => 'nullable|file|mimes:pdf|max:2048',
            'dokumen_tambahan_files.*' => 'nullable|file|mimes:pdf|max:2048',
            'pembayaran' => 'nullable|file|mimes:pdf|max:2048',
        ]);

        $post = outstanding::findOrFail($id);

        // Handle file uploads
        $fakturPath = $post->path_faktur_pajak;
        if ($request->hasFile('faktur_pajak')) {
            // Delete old file (disimpan di disk 'public', jadi hapus dari disk yang sama)
            if ($fakturPath && Storage::disk('public')->exists($fakturPath)) {
                Storage::disk('public')->delete($fakturPath);
            }
            $fakturPath = $request->file('faktur_pajak')->store('faktur_pajak', 'public');
        }

        $dokumenTambahanPath = $post->path_dokumen_tambahan;

        // Handle dokumen tambahan
        if ($request->hasFile('dokumen_tambahan_files')) {
            $files = $request->file('dokumen_tambahan_files');
            $tempPaths = [];

            foreach ($files as $file) {
                $path = $file->store('temp');
                $tempPaths[] = storage_path('app/' . $path);
            }

            $outputPath = storage_path('app/public/doc_tambahan/doc_tambahan' . time() . '.pdf');
            if (!file_exists(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0777, true);
            }

            $pdf = new Fpdi();
            foreach ($tempPaths as $filePath) {
                $pageCount = $pdf->setSourceFile($filePath);
                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                    $tpl = $pdf->importPage($pageNo);
                    $size = $pdf->getTemplateSize($tpl);
                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($tpl);
                }
            }
            $pdf->Output('F', $outputPath);

            // Cleanup temp files
            foreach ($tempPaths as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }

            // Optimize PDF
            $optimizedOutputPath = str_replace('.pdf', '_optimized.pdf', $outputPath);
            $result = FacadePdfOptimizer::fromDisk('local')
                ->open(str_replace(storage_path('app/'), '', $outputPath))
                ->settings(PdfSettings::SCREEN)
                ->colorConversionStrategy(ColorConversionStrategy::DEVICE_INDEPENDENT_COLOR)
                ->colorImageResolution(50)
                ->optimize($optimizedOutputPath);

            if ($result->status) {
                unlink($outputPath);
                $dokumenTambahanPath = str_replace(storage_path('app/'), '', $optimizedOutputPath);
            } else {
                $dokumenTambahanPath = str_replace(storage_path('app/'), '', $outputPath);
            }
        }

        // Handle bukti pembayaran
        if ($request->hasFile('pembayaran')) {
            $newFile = $request->file('pembayaran');
            $newFilePath = $newFile->store('temp');

            $oldFilePath = null;
            if ($dokumenTambahanPath) {
                $oldFilePath = storage_path('app/' . $dokumenTambahanPath);
            }

            $allTempPaths = [];
            if ($oldFilePath && file_exists($oldFilePath)) {
                $allTempPaths[] = $oldFilePath;
            }
            $allTempPaths[] = storage_path('app/' . $newFilePath);

            $outputPath = storage_path('app/public/doc_tambahan/doc_tambahan' . time() . '.pdf');
            if (!file_exists(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0777, true);
            }

            $pdf = new Fpdi();
            foreach ($allTempPaths as $filePath) {
                $pageCount = $pdf->setSourceFile($filePath);
                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                    $tpl = $pdf->importPage($pageNo);
                    $size = $pdf->getTemplateSize($tpl);
                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($tpl);
                }
            }
            $pdf->Output('F', $outputPath);

            // Cleanup
            foreach ($allTempPaths as $path) {
                if ($path !== $oldFilePath && file_exists($path)) {
                    unlink($path);
                }
            }

            $newFilePathToDelete = storage_path('app/' . $newFilePath);
            if (file_exists($newFilePathToDelete)) {
                unlink($newFilePathToDelete);
            }

            // Optimize
            $optimizedOutputPath = str_replace('.pdf', '_optimized.pdf', $outputPath);
            $result = FacadePdfOptimizer::fromDisk('local')
                ->open(str_replace(storage_path('app/'), '', $outputPath))
                ->settings(PdfSettings::SCREEN)
                ->colorConversionStrategy(ColorConversionStrategy::DEVICE_INDEPENDENT_COLOR)
                ->colorImageResolution(50)
                ->optimize($optimizedOutputPath);

            if ($result->status) {
                if (file_exists($outputPath)) {
                    unlink($outputPath);
                }
                $dokumenTambahanPath = str_replace(storage_path('app/'), '', $optimizedOutputPath);
            } else {
                $dokumenTambahanPath = str_replace(storage_path('app/'), '', $outputPath);
            }
        }

        // Handle potongan
        $potonganData = [];
        if ($request->jumlah_potongan && $request->jenis_potongan) {
            foreach ($request->jumlah_potongan as $index => $jumlah) {
                if ($jumlah && $request->jenis_potongan[$index]) {
                    $potonganData[] = [
                        'jenis' => $request->jenis_potongan[$index],
                        'jumlah' => (int) str_replace('.', '', $jumlah)
                    ];
                }
            }
        }

        // Update outstanding
        $post->update([
            'id_rkm' => $request->id_rkm,
            'net_sales' => $request->net_sales,
            'status_pembayaran' => $request->status_pembayaran,
            'jumlah_pembayaran' => $request->jumlah_pembayaran ?? null,
            'due_date' => $request->due_date,
            'pic' => $request->pic,
            'sales_key' => $request->sales_key,
            'no_regist' => $request->no_regist,
            'no_invoice' => $request->no_invoice,
            'tanggal_bayar' => $request->tanggal_bayar,
            'path_faktur_pajak' => $fakturPath,
            'path_dokumen_tambahan' => $dokumenTambahanPath,
            'jumlah_potongan' => !empty($potonganData) ? $potonganData : null,
            'jenis_potongan' => !empty($potonganData) ? array_column($potonganData, 'jenis') : null,
        ]);

        // Handle status tracking
        $request_status = $request->status_tracking;

        // Fallback: jika status kosong, pertahankan yang lama
        if (empty($request_status)) {
            $oldTracking = trackingOutstanding::where('id_outstanding', $id)->first();
            if ($oldTracking) {
                if ($oldTracking->pembayaran == 1) {
                    $request_status = 'pembayaran';
                } elseif ($oldTracking->konfir_pic == 1) {
                    $request_status = 'konfir_pic';
                } elseif ($oldTracking->no_resi == 1) {
                    $request_status = 'no_resi';
                } elseif ($oldTracking->tracking_dokumen == 1) {
                    $request_status = 'tracking_dokumen';
                } elseif ($oldTracking->konfir_cs == 1) {
                    $request_status = 'konfir_cs';
                } elseif ($oldTracking->dokumen_tambahan == 1) {
                    $request_status = 'dokumen_tambahan';
                } elseif ($oldTracking->faktur_pajak == 1) {
                    $request_status = 'faktur_pajak';
                } elseif ($oldTracking->invoice == 1) {
                    $request_status = 'invoice';
                }
            }
        }

        // Initialize status tracking
        $status_tracking = [
            'invoice' => 0,
            'faktur_pajak' => 0,
            'dokumen_tambahan' => 0,
            'konfir_cs' => 0,
            'tracking_dokumen' => 0,
            'no_resi' => 0,
            'konfir_pic' => 0,
            'pembayaran' => 0,
        ];

        // Set status tracking
        switch ($request_status) {
            case 'invoice':
                $status_tracking['invoice'] = 1;
                break;
            case 'faktur_pajak':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                break;
            case 'dokumen_tambahan':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                $status_tracking['dokumen_tambahan'] = 1;
                break;
            case 'konfir_cs':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                $status_tracking['dokumen_tambahan'] = 1;
                $status_tracking['konfir_cs'] = 1;
                break;
            case 'tracking_dokumen':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                $status_tracking['dokumen_tambahan'] = 1;
                $status_tracking['konfir_cs'] = 1;
                $status_tracking['tracking_dokumen'] = 1;
                break;
            case 'no_resi':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                $status_tracking['dokumen_tambahan'] = 1;
                $status_tracking['konfir_cs'] = 1;
                $status_tracking['tracking_dokumen'] = 1;
                $status_tracking['no_resi'] = 1;
                break;
            case 'konfir_pic':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                $status_tracking['dokumen_tambahan'] = 1;
                $status_tracking['konfir_cs'] = 1;
                $status_tracking['tracking_dokumen'] = 1;
                $status_tracking['no_resi'] = 1;
                $status_tracking['konfir_pic'] = 1;
                break;
            case 'pembayaran':
                $status_tracking['invoice'] = 1;
                $status_tracking['faktur_pajak'] = 1;
                $status_tracking['dokumen_tambahan'] = 1;
                $status_tracking['konfir_cs'] = 1;
                $status_tracking['tracking_dokumen'] = 1;
                $status_tracking['no_resi'] = 1;
                $status_tracking['konfir_pic'] = 1;
                $status_tracking['pembayaran'] = 1;
                break;
            default:
                // Pertahankan status lama jika tidak ada yang valid
                $oldTracking = trackingOutstanding::where('id_outstanding', $id)->first();
                if ($oldTracking) {
                    $status_tracking = [
                        'invoice' => $oldTracking->invoice,
                        'faktur_pajak' => $oldTracking->faktur_pajak,
                        'dokumen_tambahan' => $oldTracking->dokumen_tambahan,
                        'konfir_cs' => $oldTracking->konfir_cs,
                        'tracking_dokumen' => $oldTracking->tracking_dokumen,
                        'no_resi' => $oldTracking->no_resi,
                        'konfir_pic' => $oldTracking->konfir_pic,
                        'pembayaran' => $oldTracking->pembayaran,
                    ];
                }
                break;
        }

        // Update or create tracking
        $tracking = trackingOutstanding::where('id_outstanding', $post->id)->first();
        if ($tracking) {
            $tracking->update(
                array_merge($status_tracking, [
                    'status_resi' => $request->status_resi ?? $tracking->status_resi,
                    'status_pic' => $request->status_pic ?? $tracking->status_pic,
                    'updated_at' => now(),
                ])
            );
        } else {
            trackingOutstanding::create(
                array_merge($status_tracking, [
                    'id_outstanding' => $post->id,
                    'status_resi' => $request->status_resi ?? '-',
                    'status_pic' => $request->status_pic ?? '-',
                ])
            );
        }

        // Send notifications if payment is complete
        if ($request->status_pembayaran == '1') {
            $rkm = RKM::with('perusahaan', 'materi')->where('id', $post->id_rkm)->first();

            DB::table('notifications')
                ->where('type', 'App\Notifications\OutstandingNotification')
                ->whereJsonContains('data->message->nama_perusahaan', $rkm->perusahaan->nama_perusahaan)
                ->whereJsonContains('data->message->nama_materi', $rkm->materi->nama_materi)
                ->update(['read_at' => now()]);

            // Notify Finance
            $users = User::where('id_sales', $post->sales_key)
                ->orWhere('jabatan', 'Finance & Accounting')
                ->get();

            $data = [
                'perusahaan' => $rkm->perusahaan->nama_perusahaan,
                'materi' => $rkm->materi->nama_materi,
                'tgl_bayar' => $post->tanggal_bayar,
                'no_invoice' => $post->no_invoice,
                'periode' => $rkm->tanggal_awal . ' -> ' . $rkm->tanggal_akhir,
            ];

            NotificationFacade::send($users, new OutstandingSelesai($data));

            // Notify for PA
            $penerima = User::where('jabatan', 'Finance & Accounting')
                ->where('status_akun', '1')
                ->get();

            $dataPA = [
                'perusahaan' => $rkm->perusahaan->nama_perusahaan,
                'materi' => $rkm->materi->nama_materi,
                'periode' => $rkm->tanggal_awal . ' -> ' . $rkm->tanggal_akhir,
            ];

            $path = '/outstanding/' . $rkm->id . '/detail';
            NotificationFacade::send($penerima, new OutstandingPaNotification($dataPA, $path));
        }

        Log::info('Outstanding Updated', [
            'id' => $id,
            'status_tracking' => $request_status,
            'status_pembayaran' => $request->status_pembayaran
        ]);

        // Invalidasi cache setelah update (aman untuk Redis)
        CacheRegistry::bumpOutstandingVersion();

        return $this->redirectToIndex($request, 'Data Berhasil Disimpan!');
    }

    public function generatePdfPeserta($id)
    {
        $rkm = RKM::with('instruktur', 'instruktur2', 'asisten', 'materi', 'perusahaan')->findOrFail($id);

        $peserta = Registrasi::with('peserta')->where('id_rkm', $id)->get();

        $pdf = Pdf::loadView('outstanding.pdfPeserta', compact('rkm', 'peserta'));

        $fileName = 'peserta_rkm_' . $rkm->id . '.pdf';
        $path = 'public/rkm/' . $fileName;

        if ($rkm->pdf_peserta && Storage::exists($rkm->pdf_peserta)) {
            Storage::delete($rkm->pdf_peserta);
        }

        Storage::put($path, $pdf->output());

        $rkm->update([
            'pdf_peserta' => $path,
        ]);

        return $path;
    }

    public function dokumenGabungan($id)
    {
        $outstanding = outstanding::findOrFail($id);
        $invoice = Invoice::where('id_rkm', $outstanding->id_rkm)->first();
        $absensi = AbsensiPDF::where('id_rkm', $outstanding->id_rkm)->first();

        $filesToMerge = [];

        // 1. Faktur Pajak
        if ($outstanding->path_faktur_pajak) {
            $fakturPath = storage_path('app/' . $outstanding->path_faktur_pajak);
            if (file_exists($fakturPath)) {
                $filesToMerge[] = $fakturPath;
            }
        }

        // 2. Dokumen Tambahan
        if ($outstanding->path_dokumen_tambahan) {
            $dokumenPath = storage_path('app/' . $outstanding->path_dokumen_tambahan);
            if (file_exists($dokumenPath)) {
                $filesToMerge[] = $dokumenPath;
            }
        }

        // 3. Absensi Peserta
        if ($absensi) {
            $absensis = storage_path('app/' . $absensi->pdf_path);
            if (file_exists($absensis)) {
                $filesToMerge[] = $absensis;
            }
        }

        // 4. PDF Peserta
        $rkm = RKM::find($outstanding->id_rkm);

        if ($rkm) {
            if (!$rkm->pdf_peserta || !Storage::exists($rkm->pdf_peserta)) {
                $this->generatePdfPeserta($rkm->id);
                $rkm->refresh();
            }

            $pesertaPdfPath = storage_path('app/' . $rkm->pdf_peserta);
            if (file_exists($pesertaPdfPath)) {
                $filesToMerge[] = $pesertaPdfPath;
            }
        }

        // 5. Sertifikat Peserta bro
        $certs = Certificate::where('rkm_id', $outstanding->id_rkm)->get();

        foreach ($certs as $cert) {
            if ($cert->pdf_path) {
                $certificate = storage_path('app/public/' . $cert->pdf_path);
                $filesToMerge[] = $certificate;
            }
        }

        // 6. Sertifikat Peserta input
        $certPeserta = SertifikatPDF::where('id_rkm', $outstanding->id_rkm)->get();

        foreach ($certPeserta as $cert) {
            if ($cert->pdf_path) {
                $holding = storage_path('app/' . $cert->pdf_path);
                $filesToMerge[] = $holding;
            }
        }

        // 7. Invoice
        $invoice = Invoice::where('id_rkm', $outstanding->id_rkm)->first();

        if ($invoice && $invoice->file_path) {
            $file = storage_path('app/' . $invoice->file_path);
            if (file_exists($file)) {
                $filesToMerge[] = $file;
            } else {
                Log::warning('Invoice PDF not found: ' . $file);
            }
        }

        // 8. Kwitansi
        $kwitansi = Kwitansi::where('id_rkm', $outstanding->id_rkm)->first();

        if ($kwitansi && $kwitansi->file_path) {
            $file = storage_path('app/' . $kwitansi->file_path);
            if (file_exists($file)) {
                $filesToMerge[] = $file;
            } else {
                Log::warning('Kwitansi PDF not found: ' . $file);
            }
        }

        if (empty($filesToMerge)) {
            return redirect()->back()->with('error', 'Tidak ada dokumen yang bisa digabung.');
        }

        // Path output
        $outputPath = storage_path('app/public/gabungan/gabungan_' . $id . '_' . time() . '.pdf');
        if (!is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0777, true);
        }

        $pdf = new Fpdi();

        foreach ($filesToMerge as $file) {
            $pageCount = $pdf->setSourceFile($file);
            for ($i = 1; $i <= $pageCount; $i++) {
                $tpl = $pdf->importPage($i);
                $size = $pdf->getTemplateSize($tpl);

                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl);
            }
        }

        $pdf->Output('F', $outputPath);

        $optimizedPath = str_replace('.pdf', '_optimized.pdf', $outputPath);

        $result = FacadePdfOptimizer::fromDisk('local')
            ->open(str_replace(storage_path('app/'), '', $outputPath))
            ->settings(PdfSettings::SCREEN)
            ->colorConversionStrategy(ColorConversionStrategy::DEVICE_INDEPENDENT_COLOR)
            ->colorImageResolution(90)
            ->optimize($optimizedPath);

        $finalFile = $result->status ? $optimizedPath : $outputPath;

        $rkm = RKM::with('perusahaan')->find($outstanding->id_rkm);
        $namaPerusahaan = $rkm?->perusahaan?->nama_perusahaan ?? 'Outstanding';
        $fileName = 'Dokumen_Lengkap_' . preg_replace('/[^A-Za-z0-9\-]/', '_', $namaPerusahaan) . '_' . $id . '.pdf';

        return response()->download($finalFile, $fileName)->deleteFileAfterSend(true);
    }

    private function terbilang($amount)
    {
        $bilangan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $satuan = ['', 'ribu', 'juta', 'miliar'];

        $amount = (int) $amount;
        if ($amount < 0) {
            return 'Minus ' . $this->terbilang(abs($amount));
        }
        if ($amount == 0) {
            return 'Nol rupiah';
        }

        $words = '';
        $i = 0;
        while ($amount > 0) {
            $part = $amount % 1000;
            if ($part > 0) {
                $partWords = '';
                if ($part < 12) {
                    $partWords = $bilangan[$part];
                } elseif ($part < 20) {
                    $partWords = $bilangan[$part - 10] . ' belas';
                } elseif ($part < 100) {
                    $puluhan = floor($part / 10);
                    $satuan = $part % 10;
                    $partWords = $bilangan[$puluhan] . ' puluh ' . ($satuan > 0 ? $bilangan[$satuan] : '');
                } else {
                    $ratusan = floor($part / 100);
                    $sisa = $part % 100;
                    $partWords = $bilangan[$ratusan] . ' ratus ' . ($sisa > 0 ? $this->terbilang($sisa) : '');
                }
                $words = trim($partWords . ' ' . $satuan[$i] . ' ' . $words);
            }
            $amount = floor($amount / 1000);
            $i++;
        }
        return ucwords(trim($words)) . ' rupiah';
    }

    public function destroy(Request $request, $id)
    {
        $post = outstanding::findOrFail($id);

        $post->delete();

        // Invalidasi cache setelah hapus (aman untuk Redis)
        CacheRegistry::bumpOutstandingVersion();

        return $this->redirectToIndex($request, 'Data Berhasil Dihapus!');
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'filter_preset' => 'nullable|in:tahun,bulan,triwulan',
            'filter_year' => 'nullable|digits:4',
            'filter_month' => 'nullable|digits:2',
            'filter_quarter' => 'nullable|in:1,2,3,4',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'karyawan' => 'nullable|integer|exists:karyawan,id',
        ]);

        $filename = 'Laporan_Outstanding_' . date('Y-m-d_His') . '.xlsx';

        $export = new OutstandingReportExport('tugas', $request->all());

        return Excel::download($export, $filename);
    }

    public function exportPdf(Request $request)
    {
        $request->validate([
            'filter_preset' => 'nullable|in:tahun,bulan,triwulan',
            'filter_year' => 'nullable|digits:4',
            'filter_month' => 'nullable|digits:2',
            'filter_quarter' => 'nullable|in:1,2,3,4',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'karyawan' => 'nullable|integer|exists:karyawan,id',
        ]);

        $query = outstanding::with(['rkm.perusahaan', 'rkm.materi', 'rkm.sales', 'rkm.invoice']);

        $this->applyDateFilter($query, $request);

        if ($request->karyawan) {
            $query->whereHas('rkm.sales', fn($q) => $q->where('id', $request->karyawan));
        }

        $data = $query->orderBy('due_date')->orderBy('created_at', 'desc')->get();

        $decodeJson = function ($value) {
            if (empty($value)) {
                return null;
            }
            $decoded = is_string($value) ? json_decode($value, true) : $value;
            return is_string($decoded) ? json_decode($decoded, true) : $decoded;
        };

        $potonganTypes = [];
        foreach ($data as $item) {
            $decoded = $decodeJson($item->jumlah_potongan ?? null);
            if (is_array($decoded)) {
                foreach ($decoded as $p) {
                    if (!empty($p['jenis'])) {
                        $potonganTypes[] = trim($p['jenis']);
                    }
                }
            }
        }
        $potonganTypes = array_values(array_unique($potonganTypes));

        $title = 'LAPORAN OUTSTANDING';
        $periodLabel = $this->getPeriodLabel($request);

        $user = Auth::check() ? optional(auth()->user()->karyawan)->nama_lengkap ?? Auth::user()->username : 'System';

        return Pdf::loadView('office.reports.outstanding_pdf', [
            'data' => $data,
            'title' => $title,
            'periodLabel' => $periodLabel,
            'user' => $user,
            'generatedAt' => Carbon::now()->format('d M Y H:i:s'),
            'potonganTypes' => $potonganTypes,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true)
            ->stream('Laporan_Outstanding_' . date('Y-m-d_His') . '.pdf');
    }

    private function applyDateFilter($query, $request)
    {
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('created_at', [$request->start_date . ' 00:00:00', $request->end_date . ' 23:59:59']);
            return;
        }

        if ($request->filter_preset === 'tahun' && $request->filter_year) {
            $query->whereYear('created_at', $request->filter_year);
        }

        if ($request->filter_preset === 'bulan' && $request->filter_year && $request->filter_month) {
            $query->whereYear('created_at', $request->filter_year)->whereMonth('created_at', $request->filter_month);
        }

        if ($request->filter_preset === 'triwulan' && $request->filter_year && $request->filter_quarter) {
            $quarters = [
                1 => [1, 3],
                2 => [4, 6],
                3 => [7, 9],
                4 => [10, 12],
            ];

            [$startM, $endM] = $quarters[$request->filter_quarter];

            $query->whereYear('created_at', $request->filter_year)->whereBetween(DB::raw('MONTH(created_at)'), [$startM, $endM]);
        }
    }

    private function getPeriodLabel($request)
    {
        if ($request->start_date && $request->end_date) {
            return Carbon::parse($request->start_date)->format('d M Y') . ' s/d ' . Carbon::parse($request->end_date)->format('d M Y');
        }

        if ($request->filter_preset === 'tahun' && $request->filter_year) {
            return 'Tahun ' . $request->filter_year;
        }

        if ($request->filter_preset === 'bulan' && $request->filter_year && $request->filter_month) {
            return Carbon::create()->month($request->filter_month)->translatedFormat('F') . ' ' . $request->filter_year;
        }

        if ($request->filter_preset === 'triwulan' && $request->filter_year && $request->filter_quarter) {
            return 'Triwulan ' . $request->filter_quarter . ' / ' . $request->filter_year;
        }

        return 'Semua Data Lunas';
    }
}
