<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    private function isProjectManager(User $user, ?Project $project): bool
    {
        if (!$project) {
            return false;
        }

        $currentKode = $user->karyawan?->kode_karyawan;
        $pmKode = $project->administration?->pm_id;

        return $currentKode !== null
            && $currentKode !== ''
            && $pmKode !== null
            && $pmKode !== ''
            && (string) $currentKode === (string) $pmKode;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('Fitur Menu Project')
            || $user->can('CRUD Project')
            || $user->hasAnyRole([
                'SPV Sales',
                'GM',
                'Koordinator ITSM',
                'Direktur Utama',
                'Direktur',
                'Education Manager',
                'Project Administrator & Business Support',
                'Programmer',
                'Instruktur',
                'Super Admin',
            ]);
    }

    public function manageAdministration(User $user, ?Project $project = null): bool
    {
        // Hak akses untuk fase KAK hingga Dokumen Pembayaran & manajemen proyek
        return $user->can('CRUD Project')
            || $user->hasAnyRole([
                'SPV Sales',
                'GM',
                'Koordinator ITSM',
                'Direktur Utama',
                'Project Administrator & Business Support',
                'Super Admin',
            ])
            || $this->isProjectManager($user, $project);
    }

    public function assignTeam(User $user, ?Project $project = null): bool
    {
        // Hak akses untuk fase Assign Tim
        return $this->isProjectManager($user, $project)
            || $user->can('CRUD Project')
            || $user->hasAnyRole([
                'Education Manager',
                'Koordinator ITSM',
                'GM',
                'Direktur Utama',
                'Project Administrator & Business Support',
                'Super Admin',
            ]);
    }

    public function uploadBast(User $user, Project $project): bool
    {
        return $this->isProjectManager($user, $project)
            || $user->can('CRUD Project')
            || $user->hasAnyRole([
                'SPV Sales',
                'GM',
                'Direktur Utama',
                'Koordinator ITSM',
                'Project Administrator & Business Support',
                'Super Admin',
            ]);
    }
}
