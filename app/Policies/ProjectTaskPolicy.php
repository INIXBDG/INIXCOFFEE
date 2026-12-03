<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;

class ProjectTaskPolicy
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

    private function isAssignee(User $user, ProjectTask $task): bool
    {
        $currentKode = $user->karyawan?->kode_karyawan;
        $assigneeKode = $task->assignee_id;

        return $currentKode !== null
            && $currentKode !== ''
            && $assigneeKode !== null
            && $assigneeKode !== ''
            && (string) $currentKode === (string) $assigneeKode;
    }

    private function isProjectSupervisor(User $user): bool
    {
        return $user->can('CRUD Project')
            || $user->hasAnyRole([
                'Education Manager',
                'Koordinator ITSM',
                'GM',
                'Direktur Utama',
                'Project Administrator & Business Support',
                'Super Admin',
            ]);
    }

    public function view(User $user, ProjectTask $task): bool
    {
        return $this->isProjectManager($user, $task->project)
            || $this->isAssignee($user, $task)
            || $this->isProjectSupervisor($user);
    }

    public function create(User $user, Project $project): bool
    {
        return $this->isProjectManager($user, $project)
            || $this->isProjectSupervisor($user);
    }

    public function update(User $user, ProjectTask $task): bool
    {
        return $this->isProjectManager($user, $task->project)
            || $this->isProjectSupervisor($user);
    }

    public function deleteTask(User $user, ProjectTask $task): bool
    {
        return $this->isProjectManager($user, $task->project)
            || $this->isProjectSupervisor($user);
    }

    public function updateProgress(User $user, ?ProjectTask $task = null): bool
    {
        if ($task !== null) {
            return $this->isProjectManager($user, $task->project)
                || $this->isAssignee($user, $task);
        }

        // Hak akses untuk pergerakan status Backlog -> To Do -> In Progress -> Testing -> Deploy
        return $user->hasAnyRole(['Programmer', 'Instruktur', 'Koordinator ITSM']);
    }

    public function validateTask(User $user, ?ProjectTask $task = null): bool
    {
        if ($task !== null) {
            return $this->isProjectManager($user, $task->project)
                || $user->hasAnyRole(['Education Manager', 'Koordinator ITSM']);
        }

        // Hak akses untuk titik keputusan "Validate"
        return $user->hasAnyRole(['Education Manager', 'Koordinator ITSM']);
    }

    public function evaluateTask(User $user, ?ProjectTask $task = null): bool
    {
        if ($task !== null) {
            return $this->isProjectManager($user, $task->project)
                || $user->hasAnyRole(['Education Manager', 'Koordinator ITSM']);
        }

        // Hak akses untuk titik keputusan "Good?" (Evaluasi)
        return $user->hasRole('Education Manager');
    }
}
