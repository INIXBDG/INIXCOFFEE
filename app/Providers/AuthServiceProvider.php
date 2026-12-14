<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Models\karyawan;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Policies\KaryawanPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\ProjectTaskPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Telegram\Bot\Methods\Get;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        karyawan::class => KaryawanPolicy::class,
        Project::class => ProjectPolicy::class,
        ProjectTask::class => ProjectTaskPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('akses-crm', function ($user) {
            return $user->can('Fitur CRM') || $user->hasAnyRole([
                'Adm Sales', 'SPV Sales', 'HRD', 'Finance & Accounting',
                'GM', 'Sales', 'Direktur Utama', 'Direktur', 'Super Admin',
            ]);
        });

        Gate::define('akses-filter-sales', function ($user) {
            return $user->hasAnyRole([
                'Adm Sales', 'SPV Sales', 'HRD', 'Finance & Accounting',
                'GM', 'Direktur Utama', 'Direktur', 'Super Admin',
            ]);
        });

        Gate::define('akses-tambah-lead', function ($user) {
            return !$user->hasAnyRole([
                'HRD', 'Finance & Accounting', 'GM', 'Direktur Utama', 'Direktur',
            ]);
        });

        Gate::define('akses-pilih-sales', function ($user) {
            return $user->hasAnyRole(['Adm Sales', 'SPV Sales']);
        });

        Gate::define('view-registrasi', function ($user) {
            return $user->can('View Registrasi') || $user->hasAnyRole([
                'Sales', 'Adm Sales', 'GM', 'SPV Sales', 'Instruktur',
                'Education Manager', 'Office Manager', 'Customer Care',
                'Admin Holding', 'Finance & Accounting',
                'HRD', 'Koordinator Office', 'Programmer', 'Direktur Utama',
                'Direktur', 'Technical Support', 'Super Admin',
            ]);
        });

        Gate::define('kelola-jadwal-exam', function ($user) {
            return $user->can('Daftar Peserta Exam')
                || $user->can('Edit Exam')
                || $user->hasAnyRole(['Technical Support', 'Admin Holding', 'GM', 'Super Admin'])
                || in_array($user->jabatan, ['Technical Support', 'Admin Holding', 'GM'], true);
        });
    }
}
