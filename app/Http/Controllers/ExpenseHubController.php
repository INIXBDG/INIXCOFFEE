<?php

namespace App\Http\Controllers;

use App\Models\detailExpenseHub;
use App\Models\expenseHub;
use App\Models\karyawan;
use App\Models\RKM;
use App\Models\trackingExpenseHub;
use App\Models\User;
use App\Notifications\ExpanseHubNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Cache;

class ExpenseHubController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function canManageExpenseHub($user): bool
    {
        return $user !== null && (
            $user->hasAnyRole(['Finance & Accounting', 'GM', 'HRD', 'SPV Sales', 'Direktur Utama', 'Direktur'])
            || $user->hasAnyPermission(['View ApprovalPendapatan', 'Update ApprovalPendapatan', 'View HR'])
        );
    }

    private function isFinanceApprover($user): bool
    {
        return $user !== null && (
            $user->hasRole('Finance & Accounting')
            || $user->can('Update ApprovalPendapatan')
        );
    }

    private function canAccessExpenseHub(expenseHub $expenseHub): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        if ((int) $expenseHub->id_karyawan === (int) $user->karyawan_id) {
            return true;
        }

        return $this->canManageExpenseHub($user);
    }

    private function getActiveUsersByRolesOrJabatan(array $roles)
    {
        return User::where('status_akun', '1')
            ->where(function ($query) use ($roles) {
                $query->whereIn('jabatan', $roles)
                    ->orWhereHas('roles', function ($q) use ($roles) {
                        $q->whereIn('name', $roles);
                    })
                    ->orWhereHas('karyawan', function ($q) use ($roles) {
                        $q->whereIn('jabatan', $roles);
                    });
            })
            ->get();
    }

    public function index()
    {
        return view('expensehub.index');
    }

    public function PDF(Request $request)
    {
        $id = $request->input('id');

        $expenseHubData = expenseHub::with(['karyawan', 'detailExpenseHub'])
            ->where('id', $id)
            ->first();

        if (!$expenseHubData) {
            abort(404, 'Data tidak ditemukan');
        }

        abort_unless($this->canAccessExpenseHub($expenseHubData), 403, 'Anda tidak memiliki akses ke pengajuan ini.');

        $data = [
            'tanggal_pengajuan' => Carbon::parse($expenseHubData->created_at)->locale('id')->translatedFormat('l, d F Y'),
            'nama_pengaju'      => $expenseHubData->karyawan->nama_lengkap,
            'ttd'               => $expenseHubData->karyawan->ttd,
            'jabatan'           => $expenseHubData->karyawan->jabatan,
            'detail'            => $expenseHubData->detailExpenseHub->map(function ($detail) {
                return [
                    'nama_pengajuan'  => $detail->nama_pengajuan,
                    'jumlah'          => $detail->jumlah,
                    'harga_pengajuan' => 'Rp ' . number_format($detail->harga_pengajuan, 0, ',', '.'),
                    'keterangan'      => $detail->keterangan,
                ];
            }),
            'total_harga' => 'Rp ' . number_format(
                $expenseHubData->detailExpenseHub->sum(function ($detail) {
                    return $detail->jumlah * $detail->harga_pengajuan;
                }),
                0,
                ',',
                '.'
            ),
        ];

        if ($expenseHubData->karyawan->divisi == 'Sales & Marketing') {
            $finance = karyawan::where('jabatan', 'SPV Sales')->latest()->first();
        } else if ($expenseHubData->karyawan->divisi == 'Office') {
            $finance = karyawan::where('jabatan', 'GM')->latest()->first();
        }
        $gm = karyawan::where('jabatan', 'GM')->latest()->first();

        return view('exports.expenseHub', compact('data', 'finance', 'gm'));
    }

    public function invoice($id)
    {
        $expenseHub = expenseHub::with('karyawan')->findOrFail($id);
        abort_unless($this->canAccessExpenseHub($expenseHub), 403, 'Anda tidak memiliki akses ke invoice pengajuan ini.');

        return view('expensehub.invoice', compact('expenseHub'));
    }

    public function updateInvoice(Request $request, $id)
    {
        $post = expenseHub::with('trackingExpenseHub')->findOrFail($id);
        abort_unless($this->canAccessExpenseHub($post), 403, 'Anda tidak memiliki akses untuk mengunggah invoice pada pengajuan ini.');

        $request->validate([
            'invoice' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'invoice.required' => 'File invoice wajib diunggah.',
            'invoice.mimes'    => 'File invoice harus berformat PDF, JPG, JPEG, atau PNG.',
            'invoice.max'      => 'Ukuran file invoice maksimal 5MB.',
        ]);

        if ($request->hasFile('invoice')) {
            if ($post->invoice) {
                Storage::delete('public/' . $post->invoice);
            }

            $file = $request->file('invoice');
            $filename = $file->hashName();
            $directory = 'expensehub';
            $path = $file->storeAs($directory, $filename, 'public');

            $latestTracking = $post->trackingExpenseHub->sortByDesc('id')->first();
            $completedByInvoice = false;

            if ($latestTracking && $latestTracking->tracking == 'Pencairan Sudah Selesai') {
                $status = 'Selesai';
                trackingExpenseHub::create([
                    'id_expenseHub' => $id,
                    'tracking' => $status,
                    'tanggal' => now()
                ]);
                $post->update([
                    'invoice' => $path,
                    'status' => 3,
                ]);
                $completedByInvoice = true;
            } else {
                $post->update([
                    'invoice' => $path,
                ]);
            }

            Cache::forget('expensehub_all');

            $financeUsers = $this->getActiveUsersByRolesOrJabatan(['Finance & Accounting'])
                ->reject(fn ($recipient) => (int) $recipient->id === (int) auth()->id())
                ->unique('id');

            $notifData = [
                'id_karyawan' => $post->id_karyawan,
                'tipe' => $post->tipe,
                'id_expense_hub' => $post->id,
                'tanggal_pengajuan' => $post->created_at?->format('D, d M Y') ?? now()->format('D, d M Y'),
                'keterangan' => $completedByInvoice
                    ? 'Invoice telah diunggah dan pengajuan berstatus Selesai.'
                    : 'Invoice pengajuan telah diunggah.',
            ];

            $notifPath = '/expense-hub/show/' . $post->id;
            foreach ($financeUsers as $recipient) {
                NotificationFacade::send(
                    $recipient,
                    new ExpanseHubNotification($notifData, $notifPath, 'Upload Invoice Expense Hub', $recipient->id)
                );
            }
        } else {
            return redirect()->route('expensehub.index')
                ->with('error', 'Invoice gagal diupload.');
        }

        return redirect()->route('expensehub.index')
            ->with('success', 'Invoice berhasil disimpan.');
    }

    public function create()
    {
        $karyawan = karyawan::where('id', auth()->user()->karyawan_id)->first();

        $startWeek = Carbon::now()->startOfWeek();
        $endWeek   = Carbon::now()->endOfWeek();

        $rkm = RKM::with(['perusahaan', 'materi'])->where(function ($q) use ($startWeek, $endWeek) {
            $q->whereBetween('tanggal_awal', [$startWeek, $endWeek])
                ->orWhereBetween('tanggal_akhir', [$startWeek, $endWeek])
                ->orWhere(function ($q2) use ($startWeek, $endWeek) {
                    $q2->where('tanggal_awal', '<=', $startWeek)->where('tanggal_akhir', '>=', $endWeek);
                });
        })->get();

        return view('expensehub.create', compact('karyawan', 'rkm'));
    }

    public function approved(Request $request)
    {
        $request->validate([
            'status_input' => 'required|in:0,1',
            'id_expense' => 'required|exists:expense_hubs,id',
            'keterangan' => 'nullable|string|max:500',
            'status_finance' => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        $isFinance = $this->isFinanceApprover($user);
        $canStageApprove = $user && (
            $user->hasAnyRole(['SPV Sales', 'GM', 'Finance & Accounting', 'Direktur Utama', 'Direktur'])
            || $user->can('Update ApprovalPendapatan')
        );
        $statusInput = $request->input('status_input');
        $id = $request->input('id_expense');
        $keterangan = $request->input('keterangan');
        $statusFinance = $request->input('status_finance');

        if (!$canStageApprove) {
            abort(403, 'Anda tidak memiliki izin untuk memproses persetujuan Expense Hub.');
        }

        if ($statusFinance && !$isFinance) {
            abort(403, 'Aksi status finance hanya diizinkan untuk Finance & Accounting.');
        }

        $expenseHub = expenseHub::findOrFail($id);
        $oldStatus = (int) $expenseHub->status;
        $newStatus = $oldStatus;

        if ($statusInput === '1') {
            if ($oldStatus === 0) {
                abort_unless(
                    $user->hasAnyRole(['SPV Sales', 'GM', 'Direktur Utama', 'Direktur']),
                    403,
                    'Persetujuan tahap awal hanya untuk SPV Sales / GM / Direksi.'
                );
                $newStatus = 1;
            } elseif ($oldStatus === 1) {
                abort_unless($isFinance, 403, 'Persetujuan tahap Finance hanya untuk Finance & Accounting.');
                $newStatus = ($statusFinance === 'Selesai') ? 3 : 2;
            } elseif ($oldStatus === 2) {
                abort_unless($isFinance, 403, 'Pembaruan tahap Finance hanya untuk Finance & Accounting.');
                if ($statusFinance === 'Selesai') {
                    $newStatus = 3;
                }
            }
        } else {
            $newStatus = 4;
        }

        $expenseHub->status = $newStatus;
        $expenseHub->save();

        $trackingMessage = '';
        if ($statusInput === '1') {
            if ($newStatus === 1) {
                $trackingMessage = "SPV Sales telah menyetujui pengajuan anda, sedang ditinjau oleh Finance & Accounting.";
            } elseif (in_array($newStatus, [2, 3], true)) {
                $trackingMessage = $statusFinance ?: 'Status diperbarui oleh Finance.';
            }
        } else {
            $trackingMessage = "Pengajuan anda tidak disetujui.";
        }

        $tracking = new trackingExpenseHub();
        $tracking->id_expenseHub = $expenseHub->id;
        $tracking->tracking = $trackingMessage;
        $tracking->tanggal = now();
        $tracking->keterangan = $statusInput === '0' ? $keterangan : null;
        $tracking->save();

        Cache::forget('expensehub_all');

        $shouldNotify = ($oldStatus !== $newStatus) || ($statusInput === '1' && !empty($statusFinance));

        if ($shouldNotify) {
            $type = $statusInput === '0' ? 'Penolakan Expense Hub' : 'Approved Expense Hub';
            $detailPath = '/expense-hub/show/' . $expenseHub->id;
            $indexPath = '/expense-hub/index';
            $karyawanPemohon = $expenseHub->karyawan;

            $notifKeterangan = $trackingMessage;
            if ($statusInput === '0' && !empty($keterangan)) {
                $notifKeterangan .= ' Alasan: ' . $keterangan;
            }

            $data = [
                'id_karyawan' => $karyawanPemohon?->id ?? $expenseHub->id_karyawan,
                'tipe' => $expenseHub->tipe,
                'id_expense_hub' => $expenseHub->id,
                'status_baru' => $newStatus,
                'tanggal_pengajuan' => $expenseHub->created_at?->format('D, d M Y') ?? now()->format('D, d M Y'),
                'keterangan' => $notifKeterangan,
            ];

            $recipientsWithPaths = [];

            $pemohonUser = $karyawanPemohon?->user;
            if ($pemohonUser && (string) $pemohonUser->status_akun === '1') {
                $recipientsWithPaths[$pemohonUser->id] = [
                    'user' => $pemohonUser,
                    'path' => $detailPath,
                ];
            }

            if ($statusInput === '1' && $newStatus === 1) {
                foreach ($this->getActiveUsersByRolesOrJabatan(['Finance & Accounting']) as $financeUser) {
                    $recipientsWithPaths[$financeUser->id] = [
                        'user' => $financeUser,
                        'path' => $indexPath,
                    ];
                }
            }

            if ($statusInput === '1' && !empty($statusFinance)) {
                if (stripos($statusFinance, 'General Manager') !== false) {
                    foreach ($this->getActiveUsersByRolesOrJabatan(['GM']) as $gmUser) {
                        $recipientsWithPaths[$gmUser->id] = [
                            'user' => $gmUser,
                            'path' => $detailPath,
                        ];
                    }
                }

                if (stripos($statusFinance, 'Direksi') !== false || stripos($statusFinance, 'Direktur Utama') !== false) {
                    foreach ($this->getActiveUsersByRolesOrJabatan(['Direktur Utama', 'Direktur']) as $direksiUser) {
                        $recipientsWithPaths[$direksiUser->id] = [
                            'user' => $direksiUser,
                            'path' => $detailPath,
                        ];
                    }
                }
            }

            foreach ($recipientsWithPaths as $entry) {
                $recipient = $entry['user'];
                if ((int) $recipient->id === (int) $user->id) {
                    continue;
                }
                NotificationFacade::send(
                    $recipient,
                    new ExpanseHubNotification($data, $entry['path'], $type, $recipient->id)
                );
            }
        }

        return redirect()->back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    public function store(Request $request)
    {
        $rawHargaPengajuan = $request->input('barang.harga_pengajuan', []);
        if (!is_array($rawHargaPengajuan)) {
            $rawHargaPengajuan = [];
        }

        $normalizedHargaPengajuan = [];
        foreach ($rawHargaPengajuan as $index => $harga) {
            $hargaString = is_scalar($harga) ? trim((string) $harga) : '';
            if (strpos($hargaString, ',') !== false) {
                return redirect()->back()->withInput()->with('error', 'Jangan menggunakan koma saat mengisi harga barang!');
            }

            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $hargaString)) {
                $hargaString = str_replace('.', '', $hargaString);
            }

            $normalizedHargaPengajuan[$index] = $hargaString;
        }

        $barangInput = $request->input('barang', []);
        if (is_array($barangInput)) {
            $barangInput['harga_pengajuan'] = $normalizedHargaPengajuan;
            $request->merge(['barang' => $barangInput]);
        }

        $request->validate([
            'id_karyawan' => 'required',
            'tipe' => 'required|in:Entertaint,Reimburst,Oleh-Oleh',
            'barang.nama_pengajuan' => 'required|array|min:1',
            'barang.nama_pengajuan.*' => 'required|string|max:255',
            'barang.qty' => 'required|array|min:1',
            'barang.qty.*' => 'required|integer|min:1|max:2147483647',
            'barang.harga_pengajuan' => 'required|array|min:1',
            'barang.harga_pengajuan.*' => 'required|numeric|min:0|max:9999999999999.99',
            'barang.keterangan.*' => 'nullable|string',
            'id_rkm' => 'required|max:255',
        ], [
            'barang.harga_pengajuan.*.numeric' => 'Harga pengajuan harus berupa angka yang valid.',
            'barang.harga_pengajuan.*.max' => 'Harga pengajuan melebihi batas maksimum yang diizinkan.',
        ]);

        $nama_pengajuan = $request->input('barang.nama_pengajuan', []);
        $qty = $request->input('barang.qty', []);
        $harga_pengajuan = $request->input('barang.harga_pengajuan', []);
        $keterangan = $request->input('barang.keterangan', []);

        $ownerKaryawanId = $this->canManageExpenseHub(auth()->user())
            ? $request->id_karyawan
            : auth()->user()->karyawan_id;

        $expenseHub = DB::transaction(function () use ($ownerKaryawanId, $request, $nama_pengajuan, $qty, $harga_pengajuan, $keterangan) {
            $expenseHub = expenseHub::create([
                'id_karyawan' => $ownerKaryawanId,
                'tipe' => $request->tipe,
                'status' => '0',
                'id_rkm' => (string) $request->id_rkm,
            ]);

            $pengajuanData = [];
            $now = now();

            for ($i = 0; $i < count($nama_pengajuan); $i++) {
                $pengajuanData[] = [
                    'id_expenseHub' => $expenseHub->id,
                    'nama_pengajuan' => $nama_pengajuan[$i],
                    'jumlah' => (int) ($qty[$i] ?? 0),
                    'harga_pengajuan' => $harga_pengajuan[$i],
                    'keterangan' => $keterangan[$i] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($pengajuanData)) {
                detailExpenseHub::insert($pengajuanData);
            }

            trackingExpenseHub::create([
                'id_expenseHub' => $expenseHub->id,
                'tracking' => 'Diajukan dan sedang ditinjau oleh SPV Sales',
                'tanggal' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $expenseHub;
        });

        $karyawan = karyawan::findOrFail($ownerKaryawanId);
        $divisi = $karyawan->divisi;
        $jabatan = $karyawan->jabatan;

        $targetRoles = [];

        switch ($jabatan) {
            case 'SPV Sales':
                $targetRoles = ['SPV Sales', 'GM'];
                break;
            case 'Finance & Accounting':
                $targetRoles = ['SPV Sales'];
                break;
            default:
                switch ($divisi) {
                    case 'Sales & Marketing':
                        $targetRoles = ['SPV Sales'];
                        break;
                    case 'Office':
                        $targetRoles = ['Finance & Accounting'];
                        break;
                }
                break;
        }

        $userList = !empty($targetRoles)
            ? $this->getActiveUsersByRolesOrJabatan($targetRoles)
                ->reject(fn ($recipient) => (int) $recipient->id === (int) auth()->id())
                ->unique('id')
            : collect();

        $data = [
            'id_karyawan' => $ownerKaryawanId,
            'nama_lengkap' => $karyawan->nama_lengkap,
            'tipe' => $request->tipe,
            'tanggal_pengajuan' => now(),
            'keterangan' => 'Pengajuan baru menunggu persetujuan.',
        ];

        $type = 'Pengajuan ExpenseHub';
        $path = '/expense-hub/index';

        foreach ($userList as $recipient) {
            NotificationFacade::send($recipient, new ExpanseHubNotification($data, $path, $type, $recipient->id));
        }

        Cache::forget('expensehub_all');

        return redirect()->route('expensehub.index')->with('success', 'berhasil mengajukan!');
    }

    public function get()
    {
        $dataExpenseHub = Cache::remember('expensehub_all', now()->addMinutes(30), function () {
            return expenseHub::with(['karyawan', 'detailExpenseHub', 'trackingExpenseHub' => function ($q) {
                $q->latest('id');
            }])->get();
        });

        $data = $dataExpenseHub->map(function ($item) {
            $latestTracking = $item->trackingExpenseHub->first();

            return [
                'id' => $item->id,
                'tanggal_pengajuan' => $item->created_at->format('D, d M Y'),
                'nama_karyawan' => $item->karyawan->nama_lengkap ?? '-',
                'divisi' => $item->karyawan->divisi ?? '-',
                'tipe' => $item->tipe,
                'tracking' => $latestTracking->tracking ?? '-',
                'status' => $item->status,
                'detail' => $item->detailExpenseHub->map(function ($detail) {
                    return [
                        'nama_pengajuan' => $detail->nama_pengajuan,
                        'jumlah' => $detail->jumlah,
                        'harga_pengajuan' => $detail->harga_pengajuan,
                        'keterangan' => $detail->keterangan,
                    ];
                }),
            ];
        });

        return response()->json($data);
    }

    public function destroy($id)
    {
        $dataExpenseHub = expenseHub::find($id);

        if (!$dataExpenseHub) {
            return redirect()->back()->with('error', 'Data tidak ditemukan!');
        }

        $isOwnerPending = (int) $dataExpenseHub->id_karyawan === (int) auth()->user()->karyawan_id
            && (int) $dataExpenseHub->status === 0;

        abort_unless($isOwnerPending || $this->canManageExpenseHub(auth()->user()), 403, 'Anda tidak diizinkan menghapus pengajuan ini.');

        detailExpenseHub::where('id_expenseHub', $dataExpenseHub->id)->delete();
        trackingExpenseHub::where('id_expenseHub', $dataExpenseHub->id)->delete();

        $dataExpenseHub->delete();

        Cache::forget('expensehub_all');

        return redirect()->back()->with('success', 'Berhasil menghapus data!');
    }

    public function show($id)
    {
        $dataExpenseHub = expenseHub::with(['karyawan', 'detailExpenseHub', 'trackingExpenseHub', 'rkm'])->where('id', $id)->first();

        if (!$dataExpenseHub) {
            abort(404);
        }

        abort_unless($this->canAccessExpenseHub($dataExpenseHub), 403, 'Anda tidak diizinkan melihat pengajuan ini.');

        $dataTerabruTracking = $dataExpenseHub->trackingExpenseHub()
            ->orderBy('created_at', 'desc')
            ->first();

        $data = [
            'id' => $dataExpenseHub->id,
            'tanggal_pengajuan' => Carbon::parse($dataExpenseHub->created_at)->locale('id')->translatedFormat('l, d F Y'),
            'nama_karyawan' => $dataExpenseHub->karyawan->nama_lengkap ?? '-',
            'divisi' => $dataExpenseHub->karyawan->divisi ?? '-',
            'jabatan' => $dataExpenseHub->karyawan->jabatan,
            'tipe' => $dataExpenseHub->tipe,
            'id_rkm' => $dataExpenseHub->id_rkm,
            'status' => $dataTerabruTracking->tracking ?? '-',
            'invoice' => $dataExpenseHub->invoice,
            'materi' => $dataExpenseHub->rkm?->materi?->nama_materi ?? '-',
            'perusahaan' => $dataExpenseHub->rkm?->perusahaan?->nama_perusahaan ?? '-',
            'tanggal_mulai' => $dataExpenseHub->rkm?->tanggal_awal
                ? Carbon::parse($dataExpenseHub->rkm->tanggal_awal)->locale('id')->translatedFormat('l, d F Y')
                : '-',
            'tanggal_selesai' => $dataExpenseHub->rkm?->tanggal_akhir
                ? Carbon::parse($dataExpenseHub->rkm->tanggal_akhir)->locale('id')->translatedFormat('l, d F Y')
                : '-',
            'detail' => $dataExpenseHub->detailExpenseHub->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'nama_pengajuan' => $detail->nama_pengajuan,
                    'jumlah' => $detail->jumlah,
                    'harga_pengajuan' => $detail->harga_pengajuan,
                    'keterangan' => $detail->keterangan,
                ];
            }),
            'tracking' => $dataExpenseHub->trackingExpenseHub->map(function ($tracking) {
                return [
                    'tracking' => $tracking->tracking,
                    'tanggal' => Carbon::parse($tracking->tanggal)->locale('id')->translatedFormat('l, d F Y'),
                    'keterangan' => $tracking->keterangan ?? '-',
                ];
            }),
        ];

        return view('expensehub.show', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_detail_pengajuan' => 'array',
            'id_detail_pengajuan.*' => 'nullable|exists:detail_expense_hubs,id',
            'nama_barang' => 'array',
            'nama_barang.*' => 'required|string|max:255',
            'qty' => 'array',
            'qty.*' => 'required|integer|min:1|max:2147483647',
            'harga' => 'array',
            'harga.*' => 'required|numeric|min:0|max:9999999999999.99',
            'keterangan' => 'array',
            'keterangan.*' => 'nullable|string',
            'deleted_ids' => 'nullable|string',
        ]);

        $data = expenseHub::findOrFail($id);

        $isOwnerPending = (int) $data->id_karyawan === (int) auth()->user()->karyawan_id
            && (int) $data->status === 0;

        abort_unless($isOwnerPending || $this->canManageExpenseHub(auth()->user()), 403, 'Anda tidak diizinkan mengubah pengajuan ini.');

        DB::transaction(function () use ($request, $data, $id) {
            if ($request->filled('deleted_ids')) {
                $deletedIds = array_filter(explode(',', $request->deleted_ids));
                if (!empty($deletedIds)) {
                    detailExpenseHub::where('id_expenseHub', $data->id)
                        ->whereIn('id', $deletedIds)
                        ->delete();
                }
            }

            // Proses update atau create item detail
            if ($request->has('id_detail_pengajuan')) {
                foreach ($request->id_detail_pengajuan as $index => $detailId) {
                    $nama_barang = $request->nama_barang[$index] ?? null;
                    $qty = $request->qty[$index] ?? null;
                    $harga = $request->harga[$index] ?? null;
                    $keterangan = $request->keterangan[$index] ?? null;

                    if (is_null($detailId)) {
                        detailExpenseHub::create([
                            'id_expenseHub' => $data->id,
                            'nama_pengajuan' => $nama_barang,
                            'jumlah' => $qty,
                            'harga_pengajuan' => $harga,
                            'keterangan' => $keterangan,
                        ]);
                    } else {
                        $detail = detailExpenseHub::where('id_expenseHub', $data->id)->findOrFail($detailId);
                        $detail->update([
                            'nama_pengajuan' => $nama_barang,
                            'jumlah' => $qty,
                            'harga_pengajuan' => $harga,
                            'keterangan' => $keterangan,
                        ]);
                    }
                }
            }

            $status = "Terjadi perubahan data Barang";
            trackingExpenseHub::create([
                'id_expenseHub' => $id, // Pastikan nama kolom sesuai
                'tracking' => $status,
                'tanggal' => now()
            ]);
        });

        Cache::forget('expensehub_all');

        return redirect()->route('expensehub.show', $id)->with('success', 'Data Berhasil diperbarui.');
    }
}
