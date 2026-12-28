<?php

namespace App\Http\Controllers;

use App\Exports\pengajuanCutiExport;
use App\Models\karyawan;
use App\Models\pengajuancuti;
use App\Models\User;
use App\Notifications\ApprovalCutiNotification;
use App\Notifications\CutiExchangeNotification;
use App\Notifications\PengajuanCutiNotification;
use App\Services\PengajuanCutiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class PengajuancutiController extends Controller
{
    private PengajuanCutiService $pengajuanCutiService;

    public function __construct(PengajuanCutiService $pengajuanCutiService)
    {
        $this->middleware('auth');
        $this->pengajuanCutiService = $pengajuanCutiService;
    }

    public function index(): View
    {
        $actor = auth()->user();
        $karyawan = $actor?->karyawan;

        return view('pengajuancuti.index', [
            'leaveTypes' => $this->pengajuanCutiService->leaveTypes(),
            'excludedWeekdays' => $this->pengajuanCutiService->excludedWeekdaysForJabatan(
                $karyawan?->jabatan ?? $actor?->jabatan
            ),
            'approvalStatuses' => [
                'pending' => pengajuancuti::STATUS_PENDING,
                'approved' => pengajuancuti::STATUS_APPROVED,
                'rejected' => pengajuancuti::STATUS_REJECTED,
            ],
            'emptySelection' => pengajuancuti::EMPTY_SELECTION,
        ]);
    }

    public function getPengajuanCuti()
    {
        $actor = auth()->user();
        $actor->loadMissing(['karyawan', 'roles', 'permissions']);

        $karyawan = karyawan::findOrFail($actor->karyawan_id);
        $pengajuancuti = $this->pengajuanCutiService
            ->visibleRequestsQuery($actor, $karyawan)
            ->get()
            ->map(fn (pengajuancuti $item) => $this->pengajuanCutiService->decorateForIndex($item, $actor))
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'List pengajuancuti',
            'data' => $pengajuancuti,
        ]);
    }

    public function getPengajuanCutiBulanTahun($month, $year)
    {
        $pengajuancuti = pengajuancuti::with('karyawan')
            ->whereMonth('tanggal_awal', $month)
            ->whereYear('tanggal_awal', $year)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'List pengajuancuti bulan ' . $month . '-' . $year,
            'data' => $pengajuancuti,
        ]);
    }

    /**
     * create
     *
     * @return View
     */
    public function create(): View
    {
        $karyawan = karyawan::findOrFail(auth()->user()->karyawan_id);
        $karyawanall = $this->pengajuanCutiService->getBackupCandidates($karyawan);
        $backupDivisions = $this->pengajuanCutiService->resolveBackupDivisionsForKaryawan($karyawan);

        return view('pengajuancuti.create', [
            'karyawan' => $karyawan,
            'karyawanall' => $karyawanall,
            'showBackupDivision' => count($backupDivisions) > 1,
            'leaveTypes' => $this->pengajuanCutiService->leaveTypes(),
            'excludedWeekdays' => $this->pengajuanCutiService->excludedWeekdaysForJabatan($karyawan->jabatan),
            'emptySelection' => pengajuancuti::EMPTY_SELECTION,
        ]);
    }

    /**
     * store
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        $allowedMimes = implode(', ', (array) config('pengajuan_cuti.attachment.mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxMb = round(((int) config('pengajuan_cuti.attachment.max_kb', 2048)) / 1024, 2);
        $requireAttachment = $this->pengajuanCutiService->requiresAttachmentOnCreate($request->input('tipe'));

        $this->validate($request, [
            'id_karyawan' => 'required|integer|exists:karyawans,id',
            'backup_karyawan1' => 'required|string',
            'backup_karyawan2' => 'nullable|string',
            'tipe' => ['required', 'string', Rule::in($this->pengajuanCutiService->validLeaveTypes())],
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
            'durasi' => 'required|integer|min:1',
            'kontak' => 'required|numeric',
            'alasan' => 'required|string',
            'surat_sakit' => $this->pengajuanCutiService->attachmentValidationRules($requireAttachment),
        ], [
            'tipe.in' => 'Anda harus memilih tipe cuti yang valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal Selesai Cuti tidak boleh kurang dari Tanggal Mulai Cuti.',
            'surat_sakit.required' => 'Harus sertakan surat sakit.',
            'surat_sakit.mimes' => "Surat sakit harus berupa file dengan format: {$allowedMimes}.",
            'surat_sakit.max' => "Surat sakit tidak boleh lebih dari {$maxMb}MB.",
        ]);

        $actor = auth()->user();
        $karyawan = karyawan::findOrFail($request->id_karyawan);

        abort_unless(
            (int) $karyawan->id === (int) $actor->karyawan_id || $this->pengajuanCutiService->isHrAdmin($actor),
            403,
            'Anda tidak diizinkan mengajukan cuti atas nama karyawan lain.'
        );

        $backup1Error = $this->pengajuanCutiService->validateBackupSelection($karyawan, $request->backup_karyawan1, true);
        if ($backup1Error !== null) {
            return redirect()->back()->withInput()->withErrors([
                'backup_karyawan1' => $backup1Error,
                'error' => $backup1Error,
            ]);
        }

        $backup2Error = $this->pengajuanCutiService->validateBackupSelection($karyawan, $request->backup_karyawan2, false);
        if ($backup2Error !== null) {
            return redirect()->back()->withInput()->withErrors([
                'backup_karyawan2' => $backup2Error,
                'error' => $backup2Error,
            ]);
        }

        if ($this->pengajuanCutiService->deductsQuota($request->tipe)) {
            if (!$this->pengajuanCutiService->hasMetMinimumTenure($karyawan)) {
                return redirect()->back()->withInput()->withErrors(['error' => 'Anda belum bisa mengajukan cuti!']);
            }

            $availableQuota = (int) ($karyawan->cuti ?? 0);
            if ($availableQuota <= 0) {
                return redirect()->back()->withInput()->withErrors(['error' => 'Kuota Cuti Anda habis!']);
            }

            if ((int) $request->durasi > $availableQuota) {
                return redirect()->back()->withInput()->withErrors(['error' => 'Durasi Cuti melampaui kuota yang tersedia!']);
            }
        }

        $suratSakitPath = null;
        if ($request->hasFile('surat_sakit')) {
            $suratSakitPath = $request->file('surat_sakit')->store(
                $this->pengajuanCutiService->attachmentDirectory(),
                $this->pengajuanCutiService->attachmentDisk()
            );
        }

        pengajuancuti::create([
            'tipe' => $request->tipe,
            'id_karyawan' => $karyawan->id,
            'backup_karyawan1' => $request->backup_karyawan1,
            'backup_karyawan2' => $request->backup_karyawan2,
            'tanggal_awal' => $request->tanggal_awal,
            'tanggal_akhir' => $request->tanggal_akhir,
            'durasi' => $request->durasi,
            'kontak' => $request->kontak,
            'alasan' => $request->alasan,
            'surat_sakit' => $suratSakitPath,
            'approval_manager' => pengajuancuti::STATUS_PENDING,
        ]);

        $approvers = $this->pengajuanCutiService->resolveApproverUsersForKaryawan($karyawan);
        $data = array_merge($request->except('surat_sakit'), [
            'nama_lengkap' => $karyawan->nama_lengkap,
        ]);
        $path = (string) config('pengajuan_cuti.notifications.path', '/pengajuancuti');
        $requestType = (string) config('pengajuan_cuti.notifications.request_type', 'Mengajukan Cuti');

        foreach ($approvers as $approver) {
            NotificationFacade::send(
                $approver,
                new PengajuanCutiNotification($data, $path, $requestType, $approver->id)
            );
        }

        $backupUsers = $this->pengajuanCutiService->resolveBackupUsers($karyawan, [
            $request->backup_karyawan1,
            $request->backup_karyawan2,
        ]);
        $backupType = (string) config(
            'pengajuan_cuti.notifications.backup_type',
            'Meminta anda untuk menggantikan posisi nya dikarenakan'
        );

        foreach ($backupUsers as $backupUser) {
            NotificationFacade::send(
                $backupUser,
                new CutiExchangeNotification($data, $path, $backupType, $backupUser->id)
            );
        }

        return redirect()->route('pengajuancuti.index')->with(['success' => 'Data Berhasil Disimpan!']);
    }

    public function show($id): View
    {
        $suratperjalanan = pengajuancuti::with(['karyawan', 'karyawanpengganti1', 'karyawanpengganti2'])
            ->findOrFail($id);

        $manager = $suratperjalanan->karyawan
            ? $this->pengajuanCutiService->resolvePrimaryApproverKaryawan($suratperjalanan->karyawan)
            : null;
        $hrd = $this->pengajuanCutiService->resolveActiveKaryawanByJabatans(
            $this->pengajuanCutiService->hrdRoles()
        );
        $office_manager = $this->pengajuanCutiService->resolveActiveKaryawanByJabatans(
            (array) config('pengajuan_cuti.roles.office_manager_fallback', ['Koordinator Office', 'Office Manager', 'GM'])
        );

        $orang1 = $suratperjalanan->karyawanpengganti1->nama_lengkap ?? pengajuancuti::EMPTY_SELECTION;
        $orang2 = $suratperjalanan->karyawanpengganti2->nama_lengkap ?? pengajuancuti::EMPTY_SELECTION;
        $formTitle = $this->pengajuanCutiService->getFormTitle($suratperjalanan->tipe);
        $deductsQuota = $this->pengajuanCutiService->deductsQuota($suratperjalanan->tipe);

        return view('pengajuancuti.form', compact(
            'suratperjalanan',
            'manager',
            'hrd',
            'office_manager',
            'orang1',
            'orang2',
            'formTitle',
            'deductsQuota'
        ));
    }

    public function update(Request $request, $id)
    {
        $post = pengajuancuti::with(['karyawan.user'])->findOrFail($id);
        $actor = auth()->user();

        if ($request->input('jenis_update') === 'edit_data') {
            return $this->handleEditData($request, $post, $actor);
        }

        return $this->handleApproval($request, $post, $actor);
    }

    private function handleEditData(Request $request, pengajuancuti $post, User $actor)
    {
        abort_unless(
            $this->pengajuanCutiService->canEdit($actor, $post),
            403,
            'Anda tidak diizinkan mengubah pengajuan cuti ini.'
        );

        $isPending = (string) $post->approval_manager === pengajuancuti::STATUS_PENDING;
        $allowsPostApprovalSwitch = $this->pengajuanCutiService->allowsPostApprovalSwitch($request->input('tipe'));

        $rules = [
            'alasan' => 'required|string',
            'surat_sakit' => $this->pengajuanCutiService->attachmentValidationRules(false),
        ];

        if ($isPending || $allowsPostApprovalSwitch) {
            $rules['tipe'] = ['required', 'string', Rule::in($this->pengajuanCutiService->validLeaveTypes())];
            $rules['tanggal_awal'] = 'required|date';
            $rules['tanggal_akhir'] = 'required|date|after_or_equal:tanggal_awal';
            $rules['durasi'] = 'required|integer|min:1';
        }

        $this->validate($request, $rules);

        $disk = $this->pengajuanCutiService->attachmentDisk();
        $directory = $this->pengajuanCutiService->attachmentDirectory();

        $updateData = [
            'alasan' => $request->alasan,
        ];

        $shouldRestoreQuota = false;

        if ($isPending) {
            $updateData['tipe'] = $request->tipe;
            $updateData['tanggal_awal'] = $request->tanggal_awal;
            $updateData['tanggal_akhir'] = $request->tanggal_akhir;
            $updateData['durasi'] = $request->durasi;
        } elseif ($allowsPostApprovalSwitch) {
            $updateData['tipe'] = $request->tipe;
            $updateData['tanggal_awal'] = $request->tanggal_awal;
            $updateData['tanggal_akhir'] = $request->tanggal_akhir;
            $updateData['durasi'] = $request->durasi;

            if (
                (string) $post->approval_manager === pengajuancuti::STATUS_APPROVED
                && $this->pengajuanCutiService->deductsQuota($post->tipe)
                && !$this->pengajuanCutiService->deductsQuota($request->tipe)
            ) {
                $shouldRestoreQuota = true;
            }
        }

        if ($this->pengajuanCutiService->requiresAttachmentField($request->tipe)) {
            if ($request->hasFile('surat_sakit')) {
                if ($post->surat_sakit && Storage::disk($disk)->exists($post->surat_sakit)) {
                    Storage::disk($disk)->delete($post->surat_sakit);
                }
                $updateData['surat_sakit'] = $request->file('surat_sakit')->store($directory, $disk);
            }
        } elseif ($isPending && $post->surat_sakit) {
            if (Storage::disk($disk)->exists($post->surat_sakit)) {
                Storage::disk($disk)->delete($post->surat_sakit);
            }
            $updateData['surat_sakit'] = null;
        }

        DB::transaction(function () use ($post, $updateData, $shouldRestoreQuota) {
            if ($shouldRestoreQuota && $post->karyawan) {
                $post->karyawan->increment('cuti', (int) $post->durasi);
            }

            $post->update($updateData);
        });

        if ($request->ajax()) {
            return response()->json(['success' => 'Data Berhasil Diubah!']);
        }

        return redirect()->route('pengajuancuti.index')->with(['success' => 'Data Berhasil Diubah!']);
    }

    private function handleApproval(Request $request, pengajuancuti $post, User $actor)
    {
        $this->validate($request, [
            'approval' => ['required', Rule::in([pengajuancuti::STATUS_APPROVED, pengajuancuti::STATUS_REJECTED])],
            'alasan' => 'nullable|string',
        ]);

        if (!$this->pengajuanCutiService->canApprove($actor, $post, false)) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Tidak Bisa mengubah Approval!'], 403);
            }

            return redirect()->route('pengajuancuti.index')->with(['error' => 'Tidak Bisa mengubah Approval!']);
        }

        $previousStatus = (string) $post->approval_manager;
        $newStatus = (string) $request->approval;

        $karyawan = DB::transaction(function () use ($post, $request, $previousStatus, $newStatus) {
            $post->update([
                'approval_manager' => $newStatus,
                'alasan_manager' => $request->alasan,
            ]);

            $karyawan = karyawan::with('user')->findOrFail($post->id_karyawan);

            if (
                $this->pengajuanCutiService->deductsQuota($post->tipe)
                && $previousStatus !== pengajuancuti::STATUS_APPROVED
                && $newStatus === pengajuancuti::STATUS_APPROVED
            ) {
                $karyawan->decrement('cuti', (int) $post->durasi);
            }

            return $karyawan;
        });

        $recipients = collect();
        if ($karyawan->user && (string) $karyawan->user->status_akun === User::STATUS_AKTIF) {
            $recipients->push($karyawan->user);
        }

        $hrdUsers = $this->pengajuanCutiService->getActiveUsersByRolesOrJabatan(
            $this->pengajuanCutiService->hrdRoles()
        );
        foreach ($hrdUsers as $hrdUser) {
            $recipients->push($hrdUser);
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn (User $recipient) => (int) $recipient->id === (int) $actor->id);

        $path = (string) config('pengajuan_cuti.notifications.path', '/pengajuancuti');
        $to = $karyawan->nama_lengkap;

        foreach ($recipients as $recipient) {
            NotificationFacade::send(
                $recipient,
                new ApprovalCutiNotification($post, $path, $to, $recipient->id)
            );
        }

        if ($request->ajax()) {
            return response()->json(['success' => 'Status Approval diperbarui!']);
        }

        $lastPage = (int) $request->input('last_page', 0);

        return redirect()->to(route('pengajuancuti.index') . '?page=' . ($lastPage + 1));
    }

    /**
     * destroy
     *
     * @param  mixed  $id
     * @return RedirectResponse
     */
    public function destroy($id): RedirectResponse
    {
        $post = pengajuancuti::with('karyawan')->findOrFail($id);
        $actor = auth()->user();

        abort_unless(
            $this->pengajuanCutiService->canDelete($actor, $post),
            403,
            'Anda tidak diizinkan menghapus pengajuan cuti ini.'
        );

        DB::transaction(function () use ($post) {
            if (
                $this->pengajuanCutiService->deductsQuota($post->tipe)
                && (string) $post->approval_manager === pengajuancuti::STATUS_APPROVED
                && $post->karyawan
            ) {
                $post->karyawan->increment('cuti', (int) $post->durasi);
            }

            $post->delete();
        });

        return redirect()->route('pengajuancuti.index')->with(['success' => 'Data Berhasil Dihapus!']);
    }

    public function rekap(): View
    {
        return view('pengajuancuti.show', [
            'rekapStartYear' => (int) config('pengajuan_cuti.rekap.start_year', 2020),
            'approvalStatuses' => [
                'pending' => pengajuancuti::STATUS_PENDING,
                'approved' => pengajuancuti::STATUS_APPROVED,
                'rejected' => pengajuancuti::STATUS_REJECTED,
            ],
            'statusBadgeLabels' => pengajuancuti::STATUS_BADGE_LABELS,
        ]);
    }

    public function exportexcel($month, $year)
    {
        $posts = pengajuancuti::with('karyawan')
            ->whereMonth('tanggal_awal', $month)
            ->whereYear('tanggal_awal', $year)
            ->get();

        $exportData = $posts->map(function (pengajuancuti $item) {
            return [
                'nama_karyawan' => $item->karyawan->nama_lengkap ?? '',
                'tipe' => $item->tipe ?? '',
                'tanggal_awal' => $item->tanggal_awal ?? '',
                'tanggal_akhir' => $item->tanggal_akhir ?? '',
                'durasi' => $item->durasi ?? '',
                'kontak' => $item->kontak ?? '',
                'alasan' => $item->alasan ?? '',
                'alasan_manager' => $item->alasan_manager ?? '',
                'surat_sakit' => $item->surat_sakit ?? '',
                'approval_manager' => $this->pengajuanCutiService->approvalStatusLabel($item->approval_manager),
            ];
        })->toArray();

        $prefix = (string) config('pengajuan_cuti.rekap.export_filename_prefix', 'pengajuancuti');
        $fileName = "{$prefix}_{$month}_{$year}.xlsx";

        return Excel::download(new pengajuanCutiExport($exportData), $fileName);
    }
}
