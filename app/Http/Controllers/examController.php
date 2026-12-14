<?php

namespace App\Http\Controllers;

use App\Exports\rekapExamExport;
use App\Models\approvalexam;
use App\Models\changeexam;
use App\Models\detailPengajuanBarang;
use App\Models\eksam;
use App\Models\karyawan;
use App\Models\listexam;
use App\Models\Materi;
use App\Models\PengajuanBarang;
use App\Models\Perusahaan;
use App\Models\PoExamSertifa;
use App\Models\RKM;
use App\Models\Tickets;
use App\Models\tracking_pengajuan_barang;
use App\Models\User;
use App\Notifications\ApprovalExamNotification;
use App\Notifications\BayarExamNotification;
use App\Notifications\PengajuanbarangNotification;
use App\Notifications\PengajuanexamNotification;
use App\Notifications\TicketNotification;
use App\Notifications\updateExamNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Maatwebsite\Excel\Facades\Excel;

class examController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('exam.index');
    }

    /**
     * API: Daftar Sales yang belum mengajukan pengajuan exam
     * Mengelompokkan RKM yang belum diajukan exam berdasarkan Sales bersangkutan.
     * Digunakan oleh role Adm Sales
     */
    public function getSalesBelumPengajuanExam()
    {
        $unsubmittedRkm = RKM::with([
                'materi:id,nama_materi',
                'perusahaan:id,nama_perusahaan',
                'sales:id,kode_karyawan,nama_lengkap,jabatan',
            ])
            ->where('status', '0')
            ->whereNull('deleted_at')
            ->whereHas('peluang', function ($query) {
                $query->where('tentatif', 0)->where('tahap', '!=', 'lost');
            })
            ->whereNotIn('id', eksam::select('id_rkm')->whereNotNull('id_rkm'))
            ->get();

        $grouped = $unsubmittedRkm->groupBy('sales_key');

        $result = [];
        foreach ($grouped as $salesKey => $items) {
            $salesModel = $items->first()->sales;
            $namaSales  = $salesModel ? $salesModel->nama_lengkap : ($salesKey ?: 'Tidak Ada Sales');
            $jabatan    = $salesModel ? $salesModel->jabatan : '-';

            // Detail setiap RKM untuk child row expandable
            $detailKelas = $items->map(function ($rkm) {
                return [
                    'id'           => $rkm->id,
                    'nama_materi'  => $rkm->materi  ? $rkm->materi->nama_materi       : '-',
                    'perusahaan'   => $rkm->perusahaan ? $rkm->perusahaan->nama_perusahaan : '-',
                    'tanggal_awal' => $rkm->tanggal_awal  ? \Carbon\Carbon::parse($rkm->tanggal_awal)->format('d/m/Y')  : '-',
                    'tanggal_akhir'=> $rkm->tanggal_akhir ? \Carbon\Carbon::parse($rkm->tanggal_akhir)->format('d/m/Y') : '-',
                    'pax'          => $rkm->pax ?? '-',
                    'metode_kelas' => $rkm->metode_kelas ?? '-',
                    'kelas'        => $rkm->authorize == 1 ? 'Authorize' : 'Regular',
                ];
            })->values()->toArray();

            $materiList = collect($detailKelas)->pluck('nama_materi')->unique()->values()->implode(', ');

            $result[] = [
                'kode_sales'    => $salesKey ?: '-',
                'nama_sales'    => $namaSales,
                'jabatan'       => $jabatan,
                'total_pending' => $items->count(),
                'materi_list'   => $materiList,
                'detail_kelas'  => $detailKelas,
            ];
        }

        usort($result, function ($a, $b) {
            return $b['total_pending'] <=> $a['total_pending'];
        });

        return response()->json([
            'success' => true,
            'message' => 'Sales belum pengajuan exam',
            'data'    => $result,
        ]);
    }
    public function createOnly()
    {
        $kode_exam = listexam::all();
        $materi = Materi::select('id', 'nama_materi')->get();
        $perusahaan = Perusahaan::select('id', 'nama_perusahaan')->get();
        $rkm = RKM::with(['perusahaan:id,nama_perusahaan', 'materi:id,nama_materi'])->get();

        $currentUser = auth()->user();
        $currentKaryawan = $currentUser->karyawan;
        $isSPVSales = $currentKaryawan && $currentKaryawan->jabatan === 'SPV Sales';

        $salesEmployees = collect();
        if ($isSPVSales) {
            $salesEmployees = karyawan::select('id', 'kode_karyawan', 'nama_lengkap', 'jabatan', 'divisi')
                ->where('jabatan', 'like', '%Sales%')
                ->where('divisi', 'like', '%Sales%')
                ->get();
        }

        return view('exam.create_only', compact(
            'kode_exam',
            'materi',
            'perusahaan',
            'rkm',
            'isSPVSales',
            'salesEmployees'
        ));
    }

    public function storeOnly(Request $request)
    {
        $currentUser = auth()->user();
        $currentKaryawan = $currentUser->karyawan;
        $isSPVSales = $currentKaryawan && $currentKaryawan->jabatan === 'SPV Sales';

        $validationRules = [
            'materi' => 'required|integer|exists:materis,id',
            'tanggal' => 'required|date',
            'perusahaan' => 'required|integer|exists:perusahaans,id',
            'pax' => 'required|integer|min:1',
            'harga' => 'required|string',
            'kurs' => 'nullable|string',
            'kurs_dollar' => 'required|string',
            'biaya_admin' => 'required|string',
            'harga_rupiah' => 'required|string',
            'pa' => 'nullable|string',
            'mata_uang' => 'required|string|in:Rupiah,Dollar,Poundsterling,Euro,Franc Swiss',
            'kode_exam' => 'required|string|exists:listexams,kode_exam',
            'diskon' => 'nullable|numeric|min:0|max:100',
            'harga_total_rupiah' => 'required|string',
            'total_final' => 'required|string',
        ];

        if ($isSPVSales) {
            $validationRules['selected_sales'] = 'required|integer|exists:karyawans,id';
        }

        $request->validate($validationRules);

        try {
            $dataMateri = Materi::select('id', 'nama_materi')->findOrFail($request->materi);
            $dataPerusahaan = Perusahaan::select('id', 'nama_perusahaan')->findOrFail($request->perusahaan);

            $harga = (float) str_replace('.', '', $request->harga);
            $kurs = (float) str_replace('.', '', $request->kurs ?? 0);
            $kursDollar = (float) str_replace('.', '', $request->kurs_dollar);
            $biayaAdmin = (float) str_replace('.', '', $request->biaya_admin);
            $pa = (float) str_replace('.', '', $request->pa ?? 0);
            $pax = (int) $request->pax;
            $totalFinal = (float) str_replace('.', '', $request->total_final);
            $hargaTotalRupiah = (float) str_replace('.', '', $request->harga_total_rupiah);

            $totalHarga = 0;
            switch ($request->mata_uang) {
                case 'Rupiah':
                case 'Dollar':
                    $totalHarga = ($harga + $biayaAdmin) * $kursDollar;
                    break;
                case 'Poundsterling':
                case 'Euro':
                case 'Franc Swiss':
                    $totalHarga = ($harga * $kurs) + ($biayaAdmin * $kursDollar);
                    break;
            }

            if (abs($totalHarga * $pax - $hargaTotalRupiah) > 0.01) {
                return redirect()->back()
                    ->withErrors(['harga_total_rupiah' => 'Total harga dalam Rupiah tidak sesuai perhitungan.'])
                    ->withInput();
            }

            if ($isSPVSales) {
                $salesEmployee = karyawan::where('jabatan', 'like', '%Sales%')
                    ->where('divisi', 'like', '%Sales%')
                    ->find($request->selected_sales);

                if (!$salesEmployee) {
                    return redirect()->back()
                        ->withErrors(['selected_sales' => 'Karyawan sales yang dipilih tidak valid.'])
                        ->withInput();
                }

                $salesKey = $salesEmployee->kode_karyawan;
            } else {
                $salesKey = $currentKaryawan->kode_karyawan ?? null;
                if (!$salesKey) {
                    return redirect()->back()
                        ->withErrors(['sales_key' => 'Akun Anda belum memiliki Sales Key. Hubungi admin.'])
                        ->withInput();
                }
            }

            DB::transaction(function () use ($request, $harga, $pa, $biayaAdmin, $kurs, $kursDollar, $totalFinal, $hargaTotalRupiah, $salesKey, $dataMateri, $dataPerusahaan) {
                $year = date('Y');
                $bulanData = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Q1', 'Q2', 'Q3', 'Q4'];
                $index = RKM::count() % count($bulanData);
                $bulanValue = $bulanData[$index].' '.$year;

                $rkm = RKM::create([
                    'materi_key' => $request->materi,
                    'tanggal_awal' => $request->tanggal,
                    'tanggal_akhir' => $request->tanggal,
                    'perusahaan_key' => $request->perusahaan,
                    'isi_pax' => $request->pax,
                    'pax' => $request->pax,
                    'metode_kelas' => 'Exam Only',
                    'status' => '3',
                    'harga_jual' => $totalFinal ?? 0,
                    'sales_key' => $salesKey,
                    'bulan' => $bulanValue,
                    'ruang' => 'Exam',
                    'exam' => '1',
                ]);

                if (!$rkm || !$rkm->id) {
                    throw new \Exception('Gagal membuat RKM untuk Exam Only');
                }

                $invoice = 'INV-'.$this->generateInvoiceNumber();

                $exam = eksam::create([
                    'tanggal_pengajuan' => now(),
                    'materi' => $dataMateri->nama_materi,
                    'id_rkm' => $rkm->id,
                    'perusahaan' => $dataPerusahaan->nama_perusahaan,
                    'isi_pax' => $request->pax,
                    'pax' => $request->pax,
                    'total_pax' => $request->pax,
                    'harga' => $harga,
                    'kurs' => $kurs,
                    'kurs_dollar' => $kursDollar,
                    'biaya_admin' => $biayaAdmin,
                    'harga_rupiah' => $hargaTotalRupiah,
                    'pa' => $pa,
                    'diskon' => $request->diskon,
                    'total' => $totalFinal,
                    'status' => '3',
                    'invoice' => $invoice,
                    'mata_uang' => $request->mata_uang,
                    'kode_exam' => $request->kode_exam,
                ]);

                approvalexam::create([
                    'id_exam' => $exam->id,
                    'sales' => $salesKey,
                    'spv_sales' => false,
                    'technical_support' => false,
                    'office_manager' => false,
                    'status' => 'Belum Approval SPV Sales',
                ]);
            });

            return redirect()->route('exam.index')->with('success', 'Exam Only berhasil dibuat.');
        } catch (\Exception $e) {
            Log::error('Error storeOnly Exam: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan: '.$e->getMessage()]);
        }
    }

    /**
     * OPTIMASI 1: Data Pengajuan Exam (#examtable)
     * - Menghapus pluck('id_rkm')->toArray() dan menggantinya dengan subquery langsung di DB.
     * - Hanya melakukan eager loading pada relasi yang digunakan oleh DataTables (materi & perusahaan).
     */
    public function getExam()
    {
        $rkm = RKM::select([
                'id',
                'materi_key',
                'perusahaan_key',
                'tanggal_awal',
                'tanggal_akhir',
                'pax',
                'sales_key',
                'instruktur_key',
                'status',
                'created_at',
            ])
            ->with([
                'materi:id,nama_materi',
                'perusahaan:id,nama_perusahaan',
            ])
            ->where('status', '0')
            ->whereNull('deleted_at')
            ->whereHas('peluang', function ($query) {
                $query->where('tentatif', 0)->where('tahap', '!=', 'lost');
            })
            ->whereNotIn('id', eksam::select('id_rkm')->whereNotNull('id_rkm'))
            ->orderBy('tanggal_awal', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'List Registrasi',
            'data' => $rkm,
        ]);
    }

    /**
     * OPTIMASI 2: Data Pengajuan Exam Kondisional (#examconditionaltable)
     * - Membungkus kondisi whereIn & orWhere di dalam closure agar logika SQL tidak bocor.
     * - Menggunakan subquery untuk whereNotIn('id', ...).
     * - Memangkas relasi tidak terpakai (sales, instruktur, instruktur2, asisten).
     */
    public function getExamKondisi()
    {
        $rkm = RKM::select([
                'id',
                'materi_key',
                'perusahaan_key',
                'tanggal_awal',
                'tanggal_akhir',
                'pax',
                'sales_key',
                'instruktur_key',
                'created_at',
            ])
            ->with([
                'materi:id,nama_materi,vendor',
                'perusahaan:id,nama_perusahaan',
            ])
            ->where('exam', '0')
            ->whereNull('deleted_at')
            ->whereHas('materi', function ($query) {
                $query->where(function ($q) {
                    $q->whereIn('vendor', ['EC-Council', 'Regular'])
                      ->orWhere('nama_materi', 'like', '%BNSP%');
                });
            })
            ->whereNotIn('id', eksam::select('id_rkm')->whereNotNull('id_rkm'))
            ->orderBy('tanggal_awal', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'List Registrasi',
            'data' => $rkm,
        ]);
    }

    /**
     * OPTIMASI 3: Data Histori Exam (#examhistoritable)
     * - Memilih kolom spesifik pada relasi rkm, materi, perusahaan, dan approvalexam
     *   agar response JSON jauh lebih ringan dan tidak membuat browser/DataTables hang.
     */
    public function getHistoriExam()
    {
        $rkm = eksam::with([
            'materi:id,nama_materi',
            'perusahaan:id,nama_perusahaan',
            'rkm:id,materi_key,perusahaan_key,ruang,sales_key,instruktur_key',
            'rkm.materi:id,nama_materi',
            'rkm.perusahaan:id,nama_perusahaan',
            'approvalexam:id,id_exam,status,spv_sales,office_manager,technical_support',
        ])
        ->orderBy('created_at', 'desc')
        ->get();

        $rkm->each(function ($item) {
            $item->has_pengajuan_barang = !is_null($item->id_pengajuan_barang);
        });

        return response()->json([
            'success' => true,
            'message' => 'List Registrasi',
            'data' => $rkm,
        ]);
    }

    /**
     * OPTIMASI 4: Data Exam Sertifa (#poExamTableIndex)
     * - Membatasi kolom pada relasi materi dan perusahaan.
     */
    public function getPoExamSertifa()
    {
        $data = PoExamSertifa::with([
            'materi:id,nama_materi',
            'perusahaan:id,nama_perusahaan',
        ])->latest()->get();

        return response()->json(['data' => $data]);
    }

    public function updateStatus(Request $request)
    {
        $approval = approvalexam::where('id_exam', $request->input('id'))->first();

        if (!$approval) {
            return back()->with('error', 'Data approval tidak ditemukan');
        }

        if ($approval->status === 'Sudah Dikonfirmasi oleh Technical Support') {
            $approval->update(['status' => 'Proses Checkout']);
        } elseif ($approval->status === 'Proses Checkout') {
            $approval->update(['status' => 'Selesai']);
        } else {
            return back()->with('error', 'Status tidak bisa diubah');
        }

        return back()->with('success', 'Status berhasil diupdate');
    }

    public function updateTanggal(Request $request, $id)
    {
        $validated = $request->validate([
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai exam wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai exam wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $exam = eksam::findOrFail($id);

        $exam->tanggal_mulai = $validated['tanggal_mulai'];
        $exam->tanggal_selesai = $validated['tanggal_selesai'];
        $exam->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Tanggal Mulai dan Selesai Exam berhasil diperbarui.',
                'data' => [
                    'id' => $exam->id,
                    'tanggal_mulai' => $exam->tanggal_mulai?->format('Y-m-d'),
                    'tanggal_selesai' => $exam->tanggal_selesai?->format('Y-m-d'),
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Tanggal Mulai dan Selesai Exam berhasil diperbarui.');
    }

    public function uploadInvoice(Request $request, $id)
    {
        $request->validate([
            'file_invoice' => 'required|array',
            'file_invoice.*' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        try {
            $exam = eksam::findOrFail($id);
            $existingFiles = $exam->file_invoice ?? [];

            if ($request->hasFile('file_invoice')) {
                $safeInvoiceCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $exam->invoice) ?: 'doc';
                foreach ($request->file('file_invoice') as $file) {
                    $safeExt = strtolower((string) $file->extension());
                    $filename = time().'_'.bin2hex(random_bytes(6)).'_invoice_'.$safeInvoiceCode.'.'.$safeExt;
                    $file->move(public_path('uploads/invoices'), $filename);
                    $existingFiles[] = $filename;
                }
                $exam->update([
                    'file_invoice' => $existingFiles,
                ]);
            }

            return redirect()->back()->with('success', 'Invoice berhasil diunggah.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal mengunggah invoice: '.$e->getMessage()]);
        }
    }

    public function deleteSpecificInvoice($id, $filename)
    {
        try {
            $exam = eksam::findOrFail($id);
            $existingFiles = is_array($exam->file_invoice) ? $exam->file_invoice : [];

            $safeFilename = basename((string) $filename);
            if ($safeFilename === '' || $safeFilename !== $filename || !in_array($safeFilename, $existingFiles, true)) {
                abort(404, 'File invoice tidak ditemukan pada data exam ini.');
            }

            $newFiles = array_values(array_filter($existingFiles, function ($file) use ($safeFilename) {
                return $file !== $safeFilename;
            }));

            $filePath = public_path('uploads/invoices/'.$safeFilename);
            if (is_file($filePath)) {
                unlink($filePath);
            }

            $exam->update([
                'file_invoice' => empty($newFiles) ? null : $newFiles,
            ]);

            return redirect()->back()->with('success', 'File invoice berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menghapus invoice: '.$e->getMessage()]);
        }
    }

    public function create($id)
    {
        $rkm = RKM::with('perusahaan', 'materi')->findOrFail($id);

        $currentUser = auth()->user();
        $currentJabatan = $currentUser->jabatan ?? '';
        $userKode = $currentUser->karyawan->kode_karyawan ?? '';

        // Jika user adalah Sales, pastikan hanya sales pemilik RKM yang berhak mengajukan
        if ($currentJabatan === 'Sales' && $userKode) {
            if ($rkm->sales_key !== $userKode) {
                return redirect()->back()->with('error', 'Anda hanya dapat mengajukan exam untuk kelas milik Anda sendiri.');
            }
        }

        $sertifa = PoExamSertifa::where('id_rkm', $rkm->id)->first();
        $kode_exam = listexam::all();

        return view('exam.create', compact('rkm', 'sertifa', 'kode_exam'));
    }

    private function generateInvoiceNumber(): string
    {
        $latestExam = eksam::select('invoice')->latest('created_at')->first();
        $currentDate = date('Ymd');
        $invoiceNumber = $currentDate.'-001';

        if ($latestExam && $latestExam->invoice) {
            $latestInvoiceNumber = str_replace('INV-', '', $latestExam->invoice);
            $latestDate = substr($latestInvoiceNumber, 0, 8);

            if ($latestDate == $currentDate) {
                $latestSequence = (int) substr($latestInvoiceNumber, 9);
                $newSequence = str_pad($latestSequence + 1, 3, '0', STR_PAD_LEFT);
                $invoiceNumber = $currentDate.'-'.$newSequence;
            }
        }

        return $invoiceNumber;
    }

    public function store(Request $request)
    {
        $harga_rupiah = preg_replace('/[^\d]/', '', $request->harga_rupiah);
        $total = preg_replace('/[^\d]/', '', $request->total);
        $harga = str_replace(',', '.', $request->harga);
        $harga = preg_replace('/[^\d.]/', '', $harga);

        $request->merge([
            'harga' => $harga,
            'total' => $total,
            'harga_rupiah' => $harga_rupiah,
        ]);

        try {
            $rkmSource = RKM::with('materi', 'perusahaan')->where('id', $request->id_rkm)->firstOrFail();
            if ($request->pax > $rkmSource->pax) {
                return redirect()->back()->with('error', 'Pax tidak boleh lebih dari '.$rkmSource->pax);
            }

            $request->validate([
                'tanggal_pengajuan' => 'required|date',
                'materi' => 'required|string|max:255',
                'id_rkm' => 'required|string|max:255',
                'perusahaan' => 'required|string|max:255',
                'mata_uang' => 'nullable|string',
                'harga' => 'nullable|string',
                'biaya_admin' => 'nullable|string',
                'harga_rupiah' => 'required|string',
                'kurs' => 'required|string',
                'pax' => 'required|integer',
                'total' => 'required|string',
                'kode_exam' => 'nullable|string',
            ]);

            $invoice = 'INV-'.$this->generateInvoiceNumber();
            $status = 'Belum Approval SPV Sales';
            $createdExam = null;

            DB::transaction(function () use ($request, $rkmSource, $invoice, $status, &$createdExam) {
                $createdExam = eksam::create([
                    'tanggal_pengajuan' => $request->tanggal_pengajuan,
                    'materi' => $request->materi,
                    'id_rkm' => $rkmSource->id,
                    'perusahaan' => $request->perusahaan,
                    'mata_uang' => $request->mata_uang,
                    'harga' => $request->harga,
                    'biaya_admin' => $request->biaya_admin,
                    'harga_rupiah' => $request->harga_rupiah,
                    'kurs' => $request->kurs,
                    'kurs_dollar' => $request->kurs_dollar,
                    'pax' => $request->pax,
                    'total_pax' => $request->pax,
                    'total' => $request->total,
                    'kode_exam' => $request->kode_exam,
                    'status' => $request->status,
                    'invoice' => $invoice,
                ]);

                if ($rkmSource->materi->vendor == 'EC-Council' || str_contains($rkmSource->materi->nama_materi, 'BNSP') || $request->skipApproval) {
                    approvalexam::create([
                        'id_exam' => $createdExam->id,
                        'sales' => $rkmSource->sales_key,
                        'spv_sales' => true,
                        'technical_support' => false,
                        'office_manager' => true,
                        'status' => 'Menunggu Konfirmasi oleh Technical Support',
                    ]);
                } else {
                    approvalexam::create([
                        'id_exam' => $createdExam->id,
                        'sales' => $rkmSource->sales_key,
                        'spv_sales' => false,
                        'technical_support' => false,
                        'office_manager' => false,
                        'status' => $status,
                    ]);
                }
            });

            if ($rkmSource->exam === '1' || $request->skipApproval) {
                $dataNotif = [
                    'nama_materi' => $rkmSource->materi->nama_materi,
                    'nama_perusahaan' => $rkmSource->perusahaan->nama_perusahaan,
                ];

                // Menggabungkan 5 query karyawan menjadi 1 query
                $kodeJabatan = karyawan::whereIn('jabatan', [
                    'Finance & Accounting',
                    'Koordinator Office',
                    'Education Manager',
                    'SPV Sales',
                    'GM',
                ])->pluck('kode_karyawan')->toArray();

                $targetKodes = array_filter(array_merge($kodeJabatan, [$rkmSource->sales_key, 'NF']), function ($val) {
                    return !empty($val) && $val !== '-';
                });

                $users = User::whereHas('karyawan', function ($query) use ($targetKodes) {
                    $query->whereIn('kode_karyawan', $targetKodes);
                })->get();

                $path = '/exam/'.$createdExam->id;

                foreach ($users as $user) {
                    NotificationFacade::send($user, new PengajuanexamNotification($dataNotif, $path, $user->id));
                }
            }

            return redirect()->route('exam.index')->with(['success' => 'Data Berhasil Disimpan!']);
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan: '.$e->getMessage()]);
        }
    }

    public function show(string $id)
    {
        $rkm = eksam::with('rkm')->findOrFail($id);
        $exam = changeexam::where('id_exam', $id)->get();
        $approvalexam = approvalexam::where('id_exam', $id)->first();
        $biaya_admin = $rkm->biaya_admin * $rkm->kurs_dollar;
        $harga = $rkm->harga * $rkm->kurs;

        $hasPengajuanBarang = !is_null($rkm->id_pengajuan_barang);

        return view('exam.show', compact(
            'rkm',
            'exam',
            'approvalexam',
            'biaya_admin',
            'harga',
            'hasPengajuanBarang'
        ));
    }

    public function edit(string $id)
    {
        $kode_exam = listexam::all();
        $exam = eksam::with('rkm', 'karyawan')->findOrFail($id);

        return view('exam.edit', compact('exam', 'kode_exam'));
    }

    public function update(Request $request, $id)
    {
        $harga_rupiah = preg_replace('/[^\d]/', '', $request->harga_rupiah);
        $total = preg_replace('/[^\d]/', '', $request->total);
        $request->merge([
            'harga_rupiah' => $harga_rupiah,
            'total' => $total,
        ]);

        $id_karyawan = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($id_karyawan);
        $kode_karyawan = $karyawan->kode_karyawan;

        try {
            $rkm = RKM::where('id', $request->id_rkm)->firstOrFail();
            if ($rkm->metode_kelas != 'Exam Only' && $request->pax > $rkm->pax) {
                return redirect()->back()->with('error', 'Pax tidak boleh lebih dari '.$rkm->pax);
            }

            $request->validate([
                'tanggal_pengajuan' => 'required|date',
                'id_rkm' => 'required|string|max:255',
                'materi' => 'required|string|max:255',
                'perusahaan' => 'required|string|max:255',
                'kode_exam' => 'nullable|string',
                'mata_uang' => 'nullable|string',
                'harga' => 'nullable|numeric',
                'kurs' => 'nullable|numeric',
                'biaya_admin' => 'nullable|numeric',
                'kurs_dollar' => 'nullable|numeric',
                'harga_rupiah' => 'required|string',
                'pax' => 'required|integer',
                'total' => 'required|string',
                'keterangan' => 'nullable|string',
            ]);

            $exam = eksam::findOrFail($id);
            $current_status = $exam->status ?? 'Pending';

            $exam->update([
                'tanggal_pengajuan' => $request->tanggal_pengajuan,
                'materi' => $request->materi,
                'id_rkm' => $request->id_rkm,
                'perusahaan' => $request->perusahaan,
                'kode_exam' => $request->kode_exam,
                'mata_uang' => $request->mata_uang,
                'harga' => $request->harga,
                'biaya_admin' => $request->biaya_admin,
                'harga_rupiah' => $request->harga_rupiah,
                'kurs' => $request->kurs,
                'kurs_dollar' => $request->kurs_dollar,
                'pax' => $request->pax,
                'total_pax' => $request->pax,
                'total' => $request->total,
                'keterangan' => $request->keterangan,
                'status' => $current_status,
            ]);

            changeexam::create([
                'id_exam' => $exam->id,
                'keterangan' => $request->keterangan,
                'status' => $current_status,
                'kode_karyawan' => $kode_karyawan,
            ]);

            return redirect()->route('exam.index')->with(['success' => 'Data Berhasil Diperbarui!']);
        } catch (\Exception $e) {
            Log::info('Exam Only Debug', ['error' => $e->getMessage()]);

            return redirect()->back()->withErrors(['error' => 'Terjadi kesalahan: '.$e->getMessage()]);
        }
    }

    public function destroy($id): RedirectResponse
    {
        $exam = eksam::with('rkm')->findOrFail($id);
        $rkm = $exam->rkm;

        DB::transaction(function () use ($exam, $rkm) {
            approvalexam::where('id_exam', $exam->id)->delete();
            changeexam::where('id_exam', $exam->id)->delete();

            $exam->delete();

            if ($rkm) {
                $rkm->delete();
            }
        });

        return redirect()
            ->route('exam.index')
            ->with(['success' => 'Data Berhasil Dihapus!']);
    }

    public function approvalexam($id)
    {
        $exam = eksam::with('rkm', 'karyawan')->findOrFail($id);
        $kode_exam = listexam::all();

        return view('exam.approval', compact('exam', 'kode_exam'));
    }

    public function sendapprovalexam(Request $request, $id)
    {
        $approval = approvalexam::where('id_exam', $id)->firstOrFail();
        $exam = eksam::with('rkm')->findOrFail($id);

        $id_karyawan = auth()->user()->karyawan_id;
        $karyawan = karyawan::findOrFail($id_karyawan);
        $kode_karyawan = $karyawan->kode_karyawan;
        $jabatan = $karyawan->jabatan;
        $path = '/exam/'.$id;
        $status = $approval->status;
        $keterangan = 'Proses';

        if ($jabatan == 'SPV Sales') {
            $status = 'Sudah Diapprove oleh SPV Sales';
            $keterangan = 'Proses';

            $approval->update([
                'id_exam' => $id,
                'spv_sales' => true,
                'technical_support' => false,
                'office_manager' => false,
                'status' => $status,
                'ttd_sales' => $kode_karyawan,
            ]);

            $kodeJabatan = karyawan::whereIn('jabatan', ['Finance & Accounting', 'Koordinator Office', 'GM'])
                ->pluck('kode_karyawan')
                ->toArray();

            $targetKodes = array_filter(array_merge($kodeJabatan, [$approval->sales]), fn ($u) => !empty($u) && $u !== '-');

            $users = User::whereHas('karyawan', function ($query) use ($targetKodes) {
                $query->whereIn('kode_karyawan', $targetKodes);
            })->get();

            foreach ($users as $user) {
                NotificationFacade::send($user, new ApprovalExamNotification($exam, $path, $user->id));
            }
        }

        if (in_array($jabatan, ['Office Manager', 'GM', 'Koordinator Office', 'Finance & Accounting'])) {
            if ($exam->kurs != $request->kurs || $exam->kurs_dollar != $request->kurs_dollar) {
                $status = 'Sudah Dikonfirmasi dan Disesuaikan oleh '.$jabatan;
                $keterangan = 'Proses';

                $exam->update([
                    'harga' => $request->harga,
                    'harga_rupiah' => $request->harga_rupiah,
                    'kurs' => $request->kurs,
                    'kurs_dollar' => $request->kurs_dollar,
                    'total' => $request->total,
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'kode_karyawan' => $kode_karyawan,
                ]);
            } else {
                $status = 'Sudah Diapprove oleh '.$jabatan;
                $keterangan = 'Proses';
            }

            $approval->update([
                'id_exam' => $id,
                'spv_sales' => true,
                'technical_support' => false,
                'office_manager' => true,
                'status' => $status,
                'ttd_off' => $kode_karyawan,
            ]);

            $targetKodes = array_filter(['NF', $approval->sales], fn ($u) => !empty($u) && $u !== '-');

            $users = User::whereHas('karyawan', function ($query) use ($targetKodes) {
                $query->whereIn('kode_karyawan', $targetKodes);
            })->get();

            foreach ($users as $user) {
                NotificationFacade::send($user, new ApprovalExamNotification($exam, $path, $user->id));
            }
        }

        if ($jabatan == 'Technical Support') {
            $keterangan = 'Selesai';

            if ($exam->harga != $request->harga || $exam->biaya_admin != $request->biaya_admin) {
                $status = 'Sudah Dikonfirmasi dan disesuaikan oleh Technical Support';

                $exam->update([
                    'harga' => $request->harga,
                    'harga_rupiah' => $request->harga_rupiah,
                    'kurs' => $request->kurs,
                    'kurs_dollar' => $request->kurs_dollar,
                    'total' => $request->total,
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'kode_karyawan' => $kode_karyawan,
                ]);
            } else {
                $status = 'Sudah Dikonfirmasi oleh Technical Support';
            }

            $approval->update([
                'id_exam' => $id,
                'spv_sales' => true,
                'technical_support' => true,
                'office_manager' => true,
                'status' => $status,
                'ttd_ts' => $kode_karyawan,
            ]);

            if ($exam->rkm && $exam->rkm->exam === '1') {
                if (!empty($approval->sales) && $approval->sales !== '-') {
                    $salesUsers = User::whereHas('karyawan', function ($query) use ($approval) {
                        $query->where('kode_karyawan', $approval->sales);
                    })->get();

                    foreach ($salesUsers as $user) {
                        NotificationFacade::send($user, new ApprovalExamNotification($exam, $path, $user->id));
                    }
                }

                $finance = karyawan::where('jabatan', 'Finance & Accounting')->first();
                $targetBayar = array_filter([$approval->ttd_ts, $finance?->kode_karyawan], fn ($u) => !empty($u) && $u !== '-');

                $bayarUsers = User::whereHas('karyawan', function ($query) use ($targetBayar) {
                    $query->whereIn('kode_karyawan', $targetBayar);
                })->get();

                foreach ($bayarUsers as $user) {
                    NotificationFacade::send($user, new BayarExamNotification($exam, $path, $user->id));
                }
            }
        }

        changeexam::create([
            'id_exam' => $id,
            'keterangan' => $keterangan,
            'status' => $status,
            'kode_karyawan' => $kode_karyawan,
        ]);

        return redirect()->route('exam.show', $id);
    }

    public function AddPengajuanBarang($id)
    {
        try {
            $exam = eksam::with('rkm', 'approvalexam')->findOrFail($id);
            $karyawan = auth()->user()->karyawan;

            if (!$karyawan) {
                return back()->with('error', 'Data karyawan tidak ditemukan.');
            }

            if ($exam->id_pengajuan_barang) {
                return back();
            }

            DB::beginTransaction();

            $PengajuanBarang = PengajuanBarang::create([
                'tipe'        => 'Exam',
                'id_karyawan' => $karyawan->id,
            ]);

            $exam->update([
                'id_pengajuan_barang' => $PengajuanBarang->id,
            ]);

            detailPengajuanBarang::create([
                'id_pengajuan_barang' => $PengajuanBarang->id,
                'nama_barang'         => 'Exam - ' . $exam->materi,
                'qty'                 => $exam->pax,
                'harga'               => $exam->total,
                'keterangan'          => 'Pengajuan Exam. Invoice: ' . $exam->invoice .
                                        ' | Perusahaan: ' . $exam->perusahaan .
                                        ' | Tanggal Pengajuan Exam: ' . \Carbon\Carbon::parse($exam->tanggal_pengajuan)->format('d-m-Y'),
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            $tracking = 'Pengajuan Exam (Sudah Diapprove SPV Sales & GM melalui Approval Exam) - Sedang Ditinjau oleh Finance & Accounting';

            $tracking_pengajuan_barang = tracking_pengajuan_barang::create([
                'id_pengajuan_barang' => $PengajuanBarang->id,
                'tracking'            => $tracking,
                'tanggal'             => now(),
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            $PengajuanBarang->update([
                'id_tracking' => $tracking_pengajuan_barang->id,
            ]);

            DB::commit();

            $financeUsers = User::whereHas('karyawan', function ($q) {
                $q->where('jabatan', 'Finance & Accounting');
            })->get();

            $dataNotif = [
                'id_karyawan'       => $karyawan->id,
                'tipe'              => 'Exam',
                'tanggal_pengajuan' => now(),
                'id_pengajuan'      => $PengajuanBarang->id,
            ];

            $path = '/pengajuanbarang';
            $type = 'Mengajukan Permintaan Barang (dari Exam)';

            foreach ($financeUsers as $user) {
                NotificationFacade::send(
                    $user,
                    new PengajuanbarangNotification($dataNotif, $path, $type, $user->id)
                );
            }

            return back()->with('success', 'Pengajuan Barang untuk Exam berhasil dibuat dan ditinjau oleh Finance & Accounting.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal membuat Pengajuan Barang dari Exam: ' . $e->getMessage());

            return back()->with('error', 'Gagal membuat Pengajuan Barang: ' . $e->getMessage());
        }
    }

    public function invoice($id)
    {
        $data = eksam::with('rkm', 'kodeeksam', 'registexam', 'approvalexam')->findOrFail($id);
        $sales = User::with('karyawan')->where('id_sales', $data->approvalexam->sales)->first();

        $spv_sales = !$data->approvalexam->ttd_sales
            ? karyawan::where('jabatan', 'SPV Sales')->first()
            : karyawan::where('kode_karyawan', $data->approvalexam->ttd_sales)->first();

        $office_manager = !$data->approvalexam->ttd_off
            ? karyawan::where('jabatan', 'Finance & Accounting')->first()
            : karyawan::where('kode_karyawan', $data->approvalexam->ttd_off)->first();

        $technical_support = !$data->approvalexam->ttd_ts
            ? karyawan::where('jabatan', 'Technical Support')->first()
            : karyawan::where('kode_karyawan', $data->approvalexam->ttd_ts)->first();

        $biaya_admin = $data->biaya_admin * $data->kurs_dollar;
        $harga = $data->harga * $data->kurs;
        $totalharga = $harga * $data->pax;
        $totalbiayadmin = $biaya_admin * $data->pax;

        return view('exam.invoice', compact(
            'data',
            'spv_sales',
            'technical_support',
            'office_manager',
            'sales',
            'harga',
            'biaya_admin',
            'totalharga',
            'totalbiayadmin'
        ));
    }

    public function assignRoom($id)
    {
        $exam = eksam::with(['rkm', 'materi', 'perusahaan'])->findOrFail($id);

        if ($exam->status != '3') {
            return redirect()->back()->with('error', 'Hanya Exam Only yang dapat di-assign ruangan.');
        }

        session([
            'exam_assign_id' => $id,
            'exam_assign_data' => [
                'materi' => $exam->materi->nama_materi ?? 'N/A',
                'perusahaan' => $exam->perusahaan->nama_perusahaan ?? 'N/A',
                'pax' => $exam->pax,
                'invoice' => $exam->invoice,
            ],
        ]);

        return redirect()->route('managementKelas.index', ['assign_mode' => 'exam', 'exam_id' => $id])
            ->with('info', 'Pilih ruangan dan tanggal untuk exam: '.($exam->materi->nama_materi ?? 'N/A'));
    }

    public function processRoomAssignment(Request $request)
    {
        $examId = session('exam_assign_id');

        if (!$examId) {
            return redirect()->route('exam.index')->with('error', 'Session expired. Silakan coba lagi.');
        }

        $request->validate([
            'ruang' => 'required|string',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'kebutuhan' => 'nullable|string',
            'keterangan' => 'nullable|string',
        ]);

        $exam = eksam::with(['rkm', 'materi', 'perusahaan'])->findOrFail($examId);

        if ($exam->status != '3') {
            return redirect()->route('exam.index')->with('error', 'Hanya Exam Only yang dapat di-assign ruangan.');
        }

        try {
            DB::transaction(function () use ($request, $exam) {
                $exam->rkm->update([
                    'ruang' => $request->ruang,
                    'tanggal_awal' => $request->tanggal,
                    'tanggal_akhir' => $request->tanggal,
                    'metode_kelas' => 'Offline',
                ]);

                \App\Models\manajemenRuangan::create([
                    'ruangan' => $request->ruang,
                    'tanggal' => $request->tanggal,
                    'jam_mulai' => $request->jam_mulai,
                    'jam_selesai' => $request->jam_selesai,
                    'kebutuhan' => $request->filled('kebutuhan') ? $request->kebutuhan :
                        'Exam - '.($exam->materi->nama_materi ?? 'Unknown'),
                    'keterangan' => $request->filled('keterangan') ? $request->keterangan :
                        'Exam untuk '.($exam->perusahaan->nama_perusahaan ?? 'Unknown').
                        ' (Pax: '.$exam->pax.', Invoice: '.$exam->invoice.')',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            session()->forget(['exam_assign_id', 'exam_assign_data']);

            return redirect()->route('exam.index')->with('success', 'Ruangan berhasil di-assign untuk exam.');
        } catch (\Exception $e) {
            Log::error('Exam room assignment failed: '.$e->getMessage());

            return redirect()->route('exam.index')->with('error', 'Gagal assign ruangan: '.$e->getMessage());
        }
    }

    public function removeRoomAssignment($id)
    {
        try {
            $exam = eksam::with('rkm')->findOrFail($id);

            DB::transaction(function () use ($exam) {
                \App\Models\manajemenRuangan::where('ruangan', $exam->rkm->ruang)
                    ->where('kebutuhan', 'LIKE', 'Exam - %')
                    ->delete();

                $exam->rkm->update([
                    'ruang' => null,
                    'metode_kelas' => 'Exam Only',
                ]);
            });

            return redirect()->back()->with('success', 'Assignment ruangan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus assignment: '.$e->getMessage());
        }
    }

    public function rekapExam()
    {
        return view('exam.rekapexam');
    }

    public function getRekapExam($year, $month)
    {
        $rkm = eksam::with([
                'rkm',
                'registexam.peserta',
                'registexam.creditcard',
                'registexam.hasilexam',
            ])
            ->whereMonth('tanggal_pengajuan', $month)
            ->whereYear('tanggal_pengajuan', $year)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Rekap Exam di '.$month.'-'.$year,
            'data' => $rkm,
        ]);
    }

    public function rekapExamExportExcel($year, $month)
    {
        $rkm = eksam::with([
                'rkm',
                'registexam.peserta',
                'registexam.creditcard',
                'registexam.hasilexam',
            ])
            ->whereMonth('tanggal_pengajuan', $month)
            ->whereYear('tanggal_pengajuan', $year)
            ->orderBy('created_at', 'desc')
            ->get();

        $data = $rkm->flatMap(function ($item) {
            return $item->registexam->map(function ($reg) use ($item) {
                return [
                    'Invoice' => $item->invoice,
                    'Tanggal Pengajuan' => $item->tanggal_pengajuan,
                    'Nama Materi' => $item->materi,
                    'Nama Perusahaan' => $item->perusahaan,
                    'Kode Exam' => $item->kode_exam,
                    'Pax' => $item->pax,
                    'Nama Peserta' => $reg->peserta->nama ?? 'Belum Daftar',
                    'Tanggal Exam' => $reg->tanggal_exam,
                    'Waktu Exam' => $reg->pukul,
                    'Grade Exam' => $reg->hasilexam->Hasil ?? 'Tidak Ada',
                    'Hasil Exam' => $reg->hasilexam->keterangan ?? 'Tidak Ada',
                    'Kartu Kredit' => $reg->creditcard->nama_pemilik ?? 'Belum Daftar',
                    'Mata Uang' => $item->mata_uang,
                    'Harga' => $item->harga,
                    'Kurs Harga' => $item->kurs,
                    'Biaya Admin' => $item->biaya_admin,
                    'Kurs Biaya Admin' => $item->kurs_dollar,
                    'Harga dalam Rupiah' => $item->harga_rupiah,
                    'Total Harga dalam Rupiah' => $item->total,
                ];
            });
        });

        return Excel::download(new rekapExamExport($data), 'Rekap Exam '.$year.'-'.$month.'.xlsx');
    }

    public function hargaExam()
    {
        $exams = listexam::all();

        return view('exam.hargaExam', compact('exams'));
    }

    public function detailHargaExam($id)
    {
        $exam = listexam::findOrFail($id);

        return view('exam.detailHarga', compact('exam'));
    }

    public function pengajuanUpdateExam(Request $request, $id)
    {
        $exam = listexam::findOrFail($id);
        $namaKaryawan = Auth::user()->karyawan->nama_lengkap ?? 'Sistem';

        $cekTicket = Tickets::where('nama_karyawan', $namaKaryawan)
            ->where('kategori', 'Exam')
            ->where('detail_kendala', 'Permintaan update harga terbaru dari ' . $exam->nama_exam)
            ->where('created_at', '>=', now()->subSeconds(10))
            ->exists();

        if ($cekTicket) {
            return redirect()->back()->with('error', 'Ticket update harga sudah dibuat.');
        }

        $ticket = Tickets::create([
            'nama_karyawan' => $namaKaryawan,
            'divisi' => Auth::user()->karyawan->divisi ?? '-',
            'kategori' => 'Exam',
            'keperluan' => 'Technical Support',
            'detail_kendala' => 'Permintaan update harga terbaru dari '.$exam->nama_exam,
            'timestamp' => now(),
        ]);

        $todayCount = Tickets::whereDate('created_at', today())->count();
        $char = chr(96 + $todayCount);
        $ticket->ticket_id = 'NIX'.now()->format('ymd').$char;
        $ticket->save();

        $kodeITSM = karyawan::where('divisi', 'IT Service Management')
            ->whereNotNull('kode_karyawan')
            ->where('kode_karyawan', '!=', '-')
            ->pluck('kode_karyawan')
            ->toArray();

        $users = User::whereHas('karyawan', function ($query) use ($kodeITSM) {
            $query->whereIn('kode_karyawan', $kodeITSM);
        })->get();

        $pathTicket = '/tickets';
        $statusTicket = 'Ticketing Baru';

        foreach ($users as $user) {
            NotificationFacade::send($user, new TicketNotification($ticket, $pathTicket, $statusTicket, $user->id));
        }

        $technical_support = User::where('jabatan', 'Technical Support')->get();
        $pathExam = "/listexams/{$id}/edit";
        $dataExam = ['nama_exam' => $exam->nama_exam];

        foreach ($technical_support as $user) {
            NotificationFacade::send($user, new updateExamNotification($dataExam, $pathExam, $user->id));
        }

        app(\App\Services\TicketTelegramService::class)->sendNewTicketNotification($ticket);

        return redirect()->back()->with(['success' => 'Pengajuan berhasil dibuat, alur tiket dan notifikasi ganda telah dijalankan.']);
    }

    public function getKurs($id)
    {
        $eksam = eksam::find($id);

        if (!$eksam) {
            return response()->json(['message' => 'error']);
        }

        return response()->json([
            'message' => 'success',
            'kurs' => (int) $eksam->kurs,
            'kurs_admin' => (int) $eksam->kurs_dollar,
        ]);
    }

    public function updateKurs($id, Request $request)
    {
        $eksam = eksam::findOrFail($id);

        $request->validate([
            'update_kurs' => 'required',
            'kurs_admin' => 'required',
        ]);

        try {
            $harga = (int) $eksam->harga;
            $biaya_admin = (int) $eksam->biaya_admin;
            $pax = $eksam->pax;

            $total = ($harga * $request->update_kurs) + ($biaya_admin * $request->kurs_admin);
            $totalHarga = $total * $pax;

            $eksam->update([
                'harga_rupiah' => $harga,
                'total' => $totalHarga,
                'kurs' => $request->update_kurs,
                'kurs_dollar' => $request->kurs_admin,
            ]);

            $change = changeexam::where('id_exam', $eksam->id)->latest()->first();
            changeexam::create([
                'id_exam' => $eksam->id,
                'keterangan' => $change->keterangan ?? 'Update Kurs',
                'status' => 'Update Kurs',
                'kode_karyawan' => auth()->user()->karyawan->kode_karyawan ?? '-',
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Kurs gagal diupdate');
        }

        return back()->with('success', 'Kurs berhasil diupdate');
    }

    public function manualCreate()
    {
        $kode_exam = listexam::all();
        $materi = Materi::select('id', 'nama_materi')->get();
        $rkm = RKM::with(['perusahaan:id,nama_perusahaan', 'materi:id,nama_materi'])
            ->orderBy('tanggal_awal', 'desc')
            ->get();

        return view('exam.createManual', compact('kode_exam', 'materi', 'rkm'));
    }
}
