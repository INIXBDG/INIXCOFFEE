<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aturan Masa Kerja & Lampiran Pengajuan Cuti
    |--------------------------------------------------------------------------
    */
    'min_tenure_months' => 6,

    'attachment' => [
        'disk' => 'public',
        'directory' => 'surat_sakit',
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
        'max_kb' => 2048,
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Jenis Cuti & Aturan Perilaku
    |--------------------------------------------------------------------------
    */
    'leave_types' => [
        'Cuti' => [
            'label' => 'Cuti',
            'form_title' => 'Annual Leave Form',
            'deducts_quota' => true,
            'requires_attachment_field' => false,
            'require_attachment_on_create' => false,
            'allow_post_approval_switch' => false,
            'fixed_duration_days' => null,
            'fixed_duration_mode' => null,
            'disallow_past_start_date' => false,
            'clear_duration_on_select' => false,
        ],
        'Sakit' => [
            'label' => 'Sakit',
            'form_title' => 'Sick leave Form',
            'deducts_quota' => false,
            'requires_attachment_field' => true,
            'require_attachment_on_create' => false,
            'allow_post_approval_switch' => true,
            'fixed_duration_days' => null,
            'fixed_duration_mode' => null,
            'disallow_past_start_date' => false,
            'clear_duration_on_select' => false,
        ],
        'Izin' => [
            'label' => 'Izin',
            'form_title' => 'Leave Form',
            'deducts_quota' => false,
            'requires_attachment_field' => false,
            'require_attachment_on_create' => false,
            'allow_post_approval_switch' => false,
            'fixed_duration_days' => null,
            'fixed_duration_mode' => null,
            'disallow_past_start_date' => false,
            'clear_duration_on_select' => true,
        ],
        'Berduka' => [
            'label' => 'Berduka',
            'form_title' => 'Bereavement leave Form',
            'deducts_quota' => false,
            'requires_attachment_field' => false,
            'require_attachment_on_create' => false,
            'allow_post_approval_switch' => false,
            'fixed_duration_days' => null,
            'fixed_duration_mode' => null,
            'disallow_past_start_date' => false,
            'clear_duration_on_select' => false,
        ],
        'Menikah' => [
            'label' => 'Menikah',
            'form_title' => 'Marriage leave Form',
            'deducts_quota' => false,
            'requires_attachment_field' => false,
            'require_attachment_on_create' => false,
            'allow_post_approval_switch' => false,
            'fixed_duration_days' => 3,
            'fixed_duration_mode' => 'workdays',
            'disallow_past_start_date' => false,
            'clear_duration_on_select' => false,
        ],
        'Hamil & Melahirkan' => [
            'label' => 'Hamil & Melahirkan',
            'form_title' => 'Maternity Leave Form',
            'deducts_quota' => false,
            'requires_attachment_field' => false,
            'require_attachment_on_create' => false,
            'allow_post_approval_switch' => false,
            'fixed_duration_days' => 90,
            'fixed_duration_mode' => 'calendar',
            'disallow_past_start_date' => true,
            'clear_duration_on_select' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Aturan Hari Libur per Jabatan untuk Hitung Durasi (0 = Minggu, 6 = Sabtu)
    |--------------------------------------------------------------------------
    */
    'workday_rules' => [
        'default_excluded_days' => [0, 6],
        'excluded_days_by_jabatan' => [
            'Technical Support' => [0],
            'Driver' => [0],
            'Office Boy' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Aturan Karyawan Pengganti (Backup)
    |--------------------------------------------------------------------------
    */
    'backup' => [
        'only_active' => true,
        'exclude_self' => true,
        'excluded_divisions' => ['Direksi'],
        'divisions_by_jabatan' => [
            'GM' => ['Sales & Marketing', 'Office'],
            'General Manager' => ['Sales & Marketing', 'Office'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Role, Visibilitas, dan Hierarki Approval
    |--------------------------------------------------------------------------
    */
    'roles' => [
        'gm' => ['GM', 'General Manager'],
        'executive' => ['Direktur Utama', 'Direktur'],
        'hrd' => ['HRD'],
        'office_manager_fallback' => ['Koordinator Office', 'Office Manager', 'GM'],

        'division_heads' => [
            'SPV Sales',
            'Office Manager',
            'Education Manager',
            'Koordinator Office',
            'Koordinator ITSM',
        ],

        'gm_direct_report_jabatans' => [
            'Project Administrator & Business Support',
        ],

        'gm_managed_divisions' => [
            'Office',
            'IT Service Management',
        ],

        'view_all' => [
            'HRD',
            'Koordinator Office',
            'Direktur Utama',
            'Direktur',
        ],

        'view_division' => [
            'Office Manager',
            'Education Manager',
            'SPV Sales',
            'Koordinator ITSM',
        ],

        'hr_admin' => [
            'HRD',
            'GM',
            'Direktur Utama',
            'Direktur',
        ],
    ],

    'permissions' => [
        'approval' => 'Approval Cuti',
        'hr_admin' => ['Rekap Cuti', 'View HR'],
    ],

    'approval' => [
        'gm_can_approve_all_subordinates' => true,
        'self_approval_roles' => ['GM', 'General Manager'],
        'division_approvers' => [
            'IT Service Management' => ['Koordinator ITSM'],
            'Education' => ['Education Manager'],
            'Sales & Marketing' => ['SPV Sales'],
            'Office' => ['Koordinator Office', 'Office Manager', 'GM'],
            'Direksi' => ['Direktur Utama', 'Direktur', 'GM'],
        ],
        'fallback_approvers' => ['GM'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Notifikasi & Rekap
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'path' => '/pengajuancuti',
        'request_type' => 'Mengajukan Cuti',
        'backup_type' => 'Meminta anda untuk menggantikan posisi nya dikarenakan',
    ],

    'rekap' => [
        'start_year' => 2020,
        'export_filename_prefix' => 'pengajuancuti',
    ],
];
