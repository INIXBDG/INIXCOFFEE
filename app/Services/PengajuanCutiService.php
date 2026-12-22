<?php

namespace App\Services;

use App\Models\karyawan;
use App\Models\pengajuancuti;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PengajuanCutiService
{
    public function normalize(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    public function matchesAnyLabel(?string $value, array $labels): bool
    {
        $normalized = $this->normalize($value);
        if ($normalized === '') {
            return false;
        }

        foreach ($labels as $label) {
            if ($normalized === $this->normalize((string) $label)) {
                return true;
            }
        }

        return false;
    }

    public function userMatchesAnyRoleOrJabatan(?User $user, array $roles): bool
    {
        if (!$user || empty($roles)) {
            return false;
        }

        if ($this->matchesAnyLabel($user->jabatan, $roles)) {
            return true;
        }

        $karyawanJabatan = $user->relationLoaded('karyawan')
            ? $user->karyawan?->jabatan
            : $user->karyawan()->value('jabatan');

        if ($this->matchesAnyLabel($karyawanJabatan, $roles)) {
            return true;
        }

        $assignedRoles = $user->getRoleNames();
        foreach ($assignedRoles as $roleName) {
            if ($this->matchesAnyLabel($roleName, $roles)) {
                return true;
            }
        }

        return false;
    }

    public function gmRoles(): array
    {
        return (array) config('pengajuan_cuti.roles.gm', ['GM', 'General Manager']);
    }

    public function executiveRoles(): array
    {
        return (array) config('pengajuan_cuti.roles.executive', ['Direktur Utama', 'Direktur']);
    }

    public function hrdRoles(): array
    {
        return (array) config('pengajuan_cuti.roles.hrd', ['HRD']);
    }

    public function divisionHeadJabatans(): array
    {
        return (array) config('pengajuan_cuti.roles.division_heads', []);
    }

    public function gmDirectReportJabatans(): array
    {
        return (array) config('pengajuan_cuti.roles.gm_direct_report_jabatans', []);
    }

    public function gmManagedJabatans(): array
    {
        return array_values(array_unique(array_merge(
            $this->divisionHeadJabatans(),
            $this->gmDirectReportJabatans()
        )));
    }

    public function gmManagedDivisions(): array
    {
        return (array) config('pengajuan_cuti.roles.gm_managed_divisions', []);
    }

    public function isGm(User|karyawan|null $subject): bool
    {
        if ($subject instanceof User) {
            return $this->userMatchesAnyRoleOrJabatan($subject, $this->gmRoles());
        }

        if ($subject instanceof karyawan) {
            return $this->matchesAnyLabel($subject->jabatan, $this->gmRoles());
        }

        return false;
    }

    public function isExecutive(User|karyawan|null $subject): bool
    {
        if ($subject instanceof User) {
            return $this->userMatchesAnyRoleOrJabatan($subject, $this->executiveRoles());
        }

        if ($subject instanceof karyawan) {
            return $this->matchesAnyLabel($subject->jabatan, $this->executiveRoles());
        }

        return false;
    }

    public function isHrAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $permissions = (array) config('pengajuan_cuti.permissions.hr_admin', []);
        if (!empty($permissions) && $user->hasAnyPermission($permissions)) {
            return true;
        }

        return $this->userMatchesAnyRoleOrJabatan(
            $user,
            (array) config('pengajuan_cuti.roles.hr_admin', [])
        );
    }

    public function isManagedByGmOnly(karyawan $requester): bool
    {
        return $this->matchesAnyLabel($requester->jabatan, $this->gmManagedJabatans());
    }

    public function isInGmScope(karyawan $requester): bool
    {
        if ($this->isGm($requester) || $this->isExecutive($requester)) {
            return false;
        }

        return $this->matchesAnyLabel($requester->divisi, $this->gmManagedDivisions())
            || $this->isManagedByGmOnly($requester);
    }

    public function hasExplicitBackupDivisionsForKaryawan(karyawan $karyawan): bool
    {
        return $this->findConfiguredBackupDivisions($karyawan->jabatan) !== null;
    }

    /**
     * @return array<int, string>|null
     */
    private function findConfiguredBackupDivisions(?string $jabatan): ?array
    {
        $map = (array) config('pengajuan_cuti.backup.divisions_by_jabatan', []);
        $normalizedJabatan = $this->normalize($jabatan);

        if ($normalizedJabatan === '') {
            return null;
        }

        foreach ($map as $configJabatan => $divisions) {
            if ($normalizedJabatan === $this->normalize((string) $configJabatan)) {
                return array_values(array_filter(
                    array_map(static fn ($d) => trim((string) $d), (array) $divisions),
                    static fn ($d) => $d !== ''
                ));
            }
        }

        return null;
    }

    /**
     * Menentukan daftar divisi kandidat backup untuk karyawan yang mengajukan cuti.
     *
     * @return array<int, string>
     */
    public function resolveBackupDivisionsForKaryawan(karyawan $karyawan): array
    {
        $configured = $this->findConfiguredBackupDivisions($karyawan->jabatan);
        if ($configured !== null) {
            return $configured;
        }

        $divisi = trim((string) $karyawan->divisi);
        $excluded = (array) config('pengajuan_cuti.backup.excluded_divisions', []);

        if ($divisi === '' || $this->matchesAnyLabel($divisi, $excluded)) {
            return [];
        }

        return [$divisi];
    }

    public function getBackupCandidates(karyawan $karyawan): Collection
    {
        $divisions = $this->resolveBackupDivisionsForKaryawan($karyawan);
        if (empty($divisions)) {
            return collect();
        }

        $query = karyawan::query()
            ->whereIn('divisi', $divisions)
            ->whereNotNull('kode_karyawan')
            ->where('kode_karyawan', '!=', '');

        if (config('pengajuan_cuti.backup.only_active', true)) {
            $query->aktif();
        }

        if (config('pengajuan_cuti.backup.exclude_self', true)) {
            $query->where('id', '!=', $karyawan->id);
        }

        return $query
            ->orderBy('divisi')
            ->orderBy('nama_lengkap')
            ->get();
    }

    public function validateBackupSelection(karyawan $requester, ?string $kode, bool $required = false): ?string
    {
        $trimmed = trim((string) $kode);
        if ($trimmed === '' || $trimmed === pengajuancuti::EMPTY_SELECTION) {
            return $required ? 'Harus mengisi pengganti anda pada saat cuti!' : null;
        }

        $query = karyawan::query()->where('kode_karyawan', $trimmed);
        if (config('pengajuan_cuti.backup.only_active', true)) {
            $query->aktif();
        }

        $backup = $query->first();
        if (!$backup) {
            return 'Karyawan pengganti harus merupakan karyawan yang masih aktif.';
        }

        if ($this->hasExplicitBackupDivisionsForKaryawan($requester)) {
            $allowedDivisions = $this->resolveBackupDivisionsForKaryawan($requester);
            if (!$this->matchesAnyLabel($backup->divisi, $allowedDivisions)) {
                return 'Karyawan pengganti untuk jabatan ' . $requester->jabatan
                    . ' harus berasal dari divisi: ' . implode(', ', $allowedDivisions) . '.';
            }

            if (config('pengajuan_cuti.backup.exclude_self', true) && (int) $backup->id === (int) $requester->id) {
                return 'Karyawan pengganti tidak boleh diri sendiri.';
            }
        }

        return null;
    }

    public function visibleRequestsQuery(User $actor, karyawan $actorKaryawan): Builder
    {
        $jabatan = trim((string) $actorKaryawan->jabatan);
        $divisi = trim((string) $actorKaryawan->divisi);

        if ($this->matchesAnyLabel($jabatan, (array) config('pengajuan_cuti.roles.view_all', []))) {
            return pengajuancuti::with('karyawan')->latest();
        }

        if ($this->isGm($actorKaryawan) || $this->isGm($actor)) {
            $managedDivisions = $this->gmManagedDivisions();
            $managedJabatans = $this->gmManagedJabatans();

            return pengajuancuti::with('karyawan')
                ->whereHas('karyawan', function (Builder $query) use ($managedDivisions, $managedJabatans, $actorKaryawan) {
                    $query->where('id', $actorKaryawan->id);

                    if (!empty($managedDivisions)) {
                        $query->orWhereIn('divisi', $managedDivisions);
                    }

                    if (!empty($managedJabatans)) {
                        $query->orWhereIn('jabatan', $managedJabatans);
                    }
                })
                ->latest();
        }

        if ($this->matchesAnyLabel($jabatan, (array) config('pengajuan_cuti.roles.view_division', []))) {
            return pengajuancuti::with('karyawan')
                ->whereHas('karyawan', function (Builder $query) use ($divisi) {
                    $query->where('divisi', $divisi);
                })
                ->latest();
        }

        return pengajuancuti::with('karyawan')
            ->where('id_karyawan', $actorKaryawan->id)
            ->latest();
    }

    /**
     * @return array<int, string>
     */
    public function divisionApproverRoles(?string $divisi): array
    {
        $map = (array) config('pengajuan_cuti.approval.division_approvers', []);
        $normalized = $this->normalize($divisi);

        if ($normalized !== '') {
            foreach ($map as $configDivisi => $roles) {
                if ($normalized === $this->normalize((string) $configDivisi)) {
                    return array_values((array) $roles);
                }
            }
        }

        return (array) config('pengajuan_cuti.approval.fallback_approvers', ['GM']);
    }

    /**
     * @return array<int, string>
     */
    public function resolveTargetApproverRoles(karyawan $requester): array
    {
        if ($this->isGm($requester)) {
            return $this->executiveRoles();
        }

        if ($this->isManagedByGmOnly($requester)) {
            return $this->gmRoles();
        }

        return $this->divisionApproverRoles($requester->divisi);
    }

    public function getActiveUsersByRolesOrJabatan(array $roles): Collection
    {
        if (empty($roles)) {
            return collect();
        }

        return User::query()
            ->aktif()
            ->where(function (Builder $query) use ($roles) {
                $query->whereIn('jabatan', $roles)
                    ->orWhereHas('roles', function (Builder $q) use ($roles) {
                        $q->whereIn('name', $roles);
                    })
                    ->orWhereHas('karyawan', function (Builder $q) use ($roles) {
                        $q->whereIn('jabatan', $roles);
                    });
            })
            ->get();
    }

    public function resolveApproverUsersForKaryawan(karyawan $requester): Collection
    {
        $targetRoles = $this->resolveTargetApproverRoles($requester);

        $approvers = $this->getActiveUsersByRolesOrJabatan($targetRoles)
            ->reject(fn (User $u) => (int) $u->karyawan_id === (int) $requester->id)
            ->unique('id')
            ->values();

        $fallbackRoles = (array) config('pengajuan_cuti.approval.fallback_approvers', ['GM']);
        $alreadyHasFallback = false;
        foreach ($fallbackRoles as $fallbackRole) {
            if ($this->matchesAnyLabel($fallbackRole, $targetRoles)) {
                $alreadyHasFallback = true;
                break;
            }
        }

        if ($approvers->isEmpty() && !$alreadyHasFallback && !empty($fallbackRoles)) {
            $approvers = $this->getActiveUsersByRolesOrJabatan($fallbackRoles)
                ->reject(fn (User $u) => (int) $u->karyawan_id === (int) $requester->id)
                ->unique('id')
                ->values();
        }

        return $approvers;
    }

    public function resolveActiveKaryawanByJabatans(
        array $jabatans,
        bool $fallbackToInactive = true,
        ?int $excludeKaryawanId = null
    ): ?karyawan {
        $base = function (string $jabatan) use ($excludeKaryawanId) {
            return karyawan::query()
                ->where('jabatan', $jabatan)
                ->when($excludeKaryawanId !== null, fn (Builder $q) => $q->where('id', '!=', $excludeKaryawanId));
        };

        foreach ($jabatans as $jabatan) {
            $found = $base($jabatan)
                ->aktif()
                ->whereHas('user', fn (Builder $q) => $q->aktif())
                ->first();

            if ($found) {
                return $found;
            }
        }

        foreach ($jabatans as $jabatan) {
            $found = $base($jabatan)->aktif()->first();
            if ($found) {
                return $found;
            }
        }

        if ($fallbackToInactive) {
            foreach ($jabatans as $jabatan) {
                $found = $base($jabatan)->first();
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }

    public function resolvePrimaryApproverKaryawan(karyawan $requester): ?karyawan
    {
        $targetRoles = $this->resolveTargetApproverRoles($requester);
        $fallbackRoles = (array) config('pengajuan_cuti.approval.fallback_approvers', ['GM']);
        $orderedRoles = array_values(array_unique(array_merge($targetRoles, $fallbackRoles)));

        return $this->resolveActiveKaryawanByJabatans($orderedRoles, true, (int) $requester->id);
    }

    public function resolveBackupUsers(karyawan $requester, array $backupCodes): Collection
    {
        $validCodes = array_values(array_unique(array_filter(
            array_map(static fn ($code) => trim((string) $code), $backupCodes),
            static fn ($code) => $code !== '' && $code !== pengajuancuti::EMPTY_SELECTION
        )));

        if (empty($validCodes)) {
            return collect();
        }

        return User::query()
            ->aktif()
            ->whereHas('karyawan', function (Builder $query) use ($validCodes) {
                $query->whereIn('kode_karyawan', $validCodes);
                if (config('pengajuan_cuti.backup.only_active', true)) {
                    $query->aktif();
                }
            })
            ->get()
            ->reject(fn (User $u) => (int) $u->karyawan_id === (int) $requester->id)
            ->unique('id')
            ->values();
    }

    public function hasApproverPrivileges(User $actor): bool
    {
        if ($this->isExecutive($actor) || $this->isGm($actor)) {
            return true;
        }

        $divisionApproverRoles = [];
        foreach ((array) config('pengajuan_cuti.approval.division_approvers', []) as $roles) {
            $divisionApproverRoles = array_merge($divisionApproverRoles, (array) $roles);
        }

        if ($this->userMatchesAnyRoleOrJabatan($actor, array_unique($divisionApproverRoles))) {
            return true;
        }

        $approvalPermission = config('pengajuan_cuti.permissions.approval');

        return is_string($approvalPermission) && $approvalPermission !== '' && $actor->can($approvalPermission);
    }

    public function selfApprovalRoles(): array
    {
        return (array) config('pengajuan_cuti.approval.self_approval_roles', []);
    }

    public function canSelfApprove(?User $actor): bool
    {
        return $this->userMatchesAnyRoleOrJabatan($actor, $this->selfApprovalRoles());
    }

    public function canApprove(User $actor, pengajuancuti $cuti, bool $strictGmScope = false): bool
    {
        if ((int) $cuti->id_karyawan === (int) $actor->karyawan_id) {
            return $this->canSelfApprove($actor);
        }

        $requester = $cuti->relationLoaded('karyawan')
            ? $cuti->karyawan
            : $cuti->karyawan()->first();

        if (!$requester) {
            return false;
        }

        if ($this->isExecutive($actor)) {
            return true;
        }

        if ($this->isExecutive($requester) || $this->isGm($requester)) {
            return false;
        }

        if ($this->isGm($actor)) {
            if ($strictGmScope) {
                return $this->isInGmScope($requester);
            }

            return $this->isInGmScope($requester)
                || (bool) config('pengajuan_cuti.approval.gm_can_approve_all_subordinates', true);
        }

        if ($this->isManagedByGmOnly($requester)) {
            return false;
        }

        $divisionApprovers = $this->divisionApproverRoles($requester->divisi);
        if ($this->userMatchesAnyRoleOrJabatan($actor, $divisionApprovers)) {
            return true;
        }

        $approvalPermission = config('pengajuan_cuti.permissions.approval');
        if (is_string($approvalPermission) && $approvalPermission !== '' && $actor->can($approvalPermission)) {
            $actorDivisi = $actor->relationLoaded('karyawan')
                ? $actor->karyawan?->divisi
                : $actor->karyawan()->value('divisi');

            return $this->normalize($actorDivisi) !== ''
                && $this->normalize($actorDivisi) === $this->normalize($requester->divisi);
        }

        return false;
    }

    public function canEdit(User $actor, pengajuancuti $cuti): bool
    {
        return (int) $cuti->id_karyawan === (int) $actor->karyawan_id
            || $this->isHrAdmin($actor);
    }

    public function canDelete(User $actor, pengajuancuti $cuti): bool
    {
        $isOwnerPending = (int) $cuti->id_karyawan === (int) $actor->karyawan_id
            && (string) $cuti->approval_manager === pengajuancuti::STATUS_PENDING;

        return $isOwnerPending || $this->isHrAdmin($actor);
    }

    public function canViewPdf(User $actor, pengajuancuti $cuti): bool
    {
        if ((string) $cuti->approval_manager === pengajuancuti::STATUS_APPROVED) {
            return true;
        }

        return (int) $cuti->id_karyawan === (int) $actor->karyawan_id
            || !$this->hasApproverPrivileges($actor);
    }

    public function leaveTypes(): array
    {
        return (array) config('pengajuan_cuti.leave_types', []);
    }

    /**
     * @return array<int, string>
     */
    public function validLeaveTypes(): array
    {
        return array_keys($this->leaveTypes());
    }

    public function leaveTypeMeta(?string $tipe): ?array
    {
        $normalized = $this->normalize($tipe);
        if ($normalized === '') {
            return null;
        }

        foreach ($this->leaveTypes() as $key => $meta) {
            if ($normalized === $this->normalize((string) $key)) {
                return array_merge(['value' => $key], (array) $meta);
            }
        }

        return null;
    }

    public function deductsQuota(?string $tipe): bool
    {
        return (bool) ($this->leaveTypeMeta($tipe)['deducts_quota'] ?? false);
    }

    public function allowsPostApprovalSwitch(?string $tipe): bool
    {
        return (bool) ($this->leaveTypeMeta($tipe)['allow_post_approval_switch'] ?? false);
    }

    public function requiresAttachmentField(?string $tipe): bool
    {
        return (bool) ($this->leaveTypeMeta($tipe)['requires_attachment_field'] ?? false);
    }

    public function requiresAttachmentOnCreate(?string $tipe): bool
    {
        return (bool) ($this->leaveTypeMeta($tipe)['require_attachment_on_create'] ?? false);
    }

    public function getFormTitle(?string $tipe): string
    {
        return (string) ($this->leaveTypeMeta($tipe)['form_title'] ?? 'Leave Form');
    }

    public function minTenureMonths(): int
    {
        return (int) config('pengajuan_cuti.min_tenure_months', 6);
    }

    public function hasMetMinimumTenure(karyawan $karyawan): bool
    {
        $startDate = $karyawan->awal_kontrak ?? $karyawan->awal_tetap;
        if (empty($startDate)) {
            return false;
        }

        $monthsWorked = Carbon::parse($startDate)->diffInMonths(now(), false);

        return $monthsWorked >= $this->minTenureMonths();
    }

    /**
     * @return array<int, int>
     */
    public function excludedWeekdaysForJabatan(?string $jabatan): array
    {
        $map = (array) config('pengajuan_cuti.workday_rules.excluded_days_by_jabatan', []);
        $normalized = $this->normalize($jabatan);

        if ($normalized !== '') {
            foreach ($map as $configJabatan => $excludedDays) {
                if ($normalized === $this->normalize((string) $configJabatan)) {
                    return array_values(array_map('intval', (array) $excludedDays));
                }
            }
        }

        return array_values(array_map(
            'intval',
            (array) config('pengajuan_cuti.workday_rules.default_excluded_days', [0, 6])
        ));
    }

    public function attachmentDisk(): string
    {
        return (string) config('pengajuan_cuti.attachment.disk', 'public');
    }

    public function attachmentDirectory(): string
    {
        return (string) config('pengajuan_cuti.attachment.directory', 'surat_sakit');
    }

    /**
     * @return array<int, string>
     */
    public function attachmentValidationRules(bool $required = false): array
    {
        $mimes = implode(',', (array) config('pengajuan_cuti.attachment.mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxKb = (int) config('pengajuan_cuti.attachment.max_kb', 2048);

        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:' . $mimes,
            'max:' . $maxKb,
        ];
    }

    public function approvalStatusLabel(?string $status): string
    {
        return pengajuancuti::STATUS_LABELS[(string) $status] ?? pengajuancuti::STATUS_LABELS[pengajuancuti::STATUS_REJECTED];
    }

    public function approvalStatusBadgeLabel(?string $status): string
    {
        return pengajuancuti::STATUS_BADGE_LABELS[(string) $status] ?? pengajuancuti::STATUS_BADGE_LABELS[pengajuancuti::STATUS_REJECTED];
    }

    public function decorateForIndex(pengajuancuti $item, User $actor): array
    {
        $status = (string) $item->approval_manager;
        $isPending = $status === pengajuancuti::STATUS_PENDING;

        return array_merge($item->toArray(), [
            'can_approve' => $isPending && $this->canApprove($actor, $item, true),
            'show_approve_action' => $this->hasApproverPrivileges($actor),
            'can_edit' => $this->canEdit($actor, $item),
            'can_delete' => $this->canDelete($actor, $item),
            'can_view_pdf' => $this->canViewPdf($actor, $item),
            'status_label' => $this->approvalStatusLabel($status),
            'status_badge_label' => $this->approvalStatusBadgeLabel($status),
            'requester_excluded_weekdays' => $this->excludedWeekdaysForJabatan($item->karyawan?->jabatan),
            'pdf_url' => route('pengajuancuti.show', $item->id),
            'update_url' => route('pengajuancuti.update', $item->id),
            'delete_url' => route('pengajuancuti.destroy', $item->id),
            'surat_sakit_url' => $item->surat_sakit ? url('storage/' . ltrim($item->surat_sakit, '/')) : null,
        ]);
    }
}
