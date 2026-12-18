@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<style>
    :root {
        --ops-primary: #1E293B;
        --ops-primary-hover: #0F172A;
        --ops-bg: #F8FAFC;
        --ops-surface: #FFFFFF;
        --ops-border: #E2E8F0;
        --ops-border-strong: #CBD5E1;
        --ops-text-primary: #0F172A;
        --ops-text-secondary: #64748B;
        --ops-success: #15803D;
        --ops-success-bg: #F0FDF4;
        --ops-success-border: #BBF7D0;
        --ops-warning: #B45309;
        --ops-warning-bg: #FFFBEB;
        --ops-warning-border: #FDE68A;
        --ops-danger: #B91C1C;
        --ops-danger-bg: #FEF2F2;
        --ops-danger-border: #FECACA;
        --ops-info: #1D4ED8;
        --ops-info-bg: #EFF6FF;
        --ops-info-border: #BFDBFE;
    }

    .ops-page {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--ops-text-primary);
        background: transparent;
        padding: 4px 0 24px;
    }

    .ops-wrapper {
        max-width: 1440px;
        margin: 0 auto;
        padding: 0 24px;
    }

    /* Header */
    .ops-header {
        margin-bottom: 24px;
    }

    .ops-title {
        font-size: 1.375rem;
        font-weight: 600;
        color: var(--ops-text-primary);
        letter-spacing: -0.02em;
        line-height: 1.3;
        margin: 0 0 4px;
    }

    .ops-subtitle {
        font-size: 0.875rem;
        font-weight: 400;
        color: var(--ops-text-secondary);
        margin: 0;
    }

    .ops-btn-outline {
        height: 36px;
        padding: 0 12px;
        background-color: var(--ops-surface);
        color: var(--ops-primary);
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .ops-btn-outline:hover {
        background-color: var(--ops-bg);
        border-color: var(--ops-primary);
        color: var(--ops-primary-hover);
    }

    /* Summary Cards */
    .ops-stats-grid {
        margin-bottom: 24px;
    }

    .ops-stat-card {
        background-color: var(--ops-surface);
        border: 1px solid var(--ops-border);
        border-radius: 12px;
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        height: 100%;
    }

    .ops-stat-card:hover {
        border-color: var(--ops-border-strong);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    }

    .ops-stat-card:focus-visible {
        outline: 2px solid var(--ops-primary);
        outline-offset: 2px;
    }

    .ops-stat-card.is-selected {
        border-color: var(--ops-primary);
        box-shadow: 0 0 0 1px var(--ops-primary), 0 2px 6px rgba(15, 23, 42, 0.05);
    }

    .ops-stat-label {
        font-size: 0.8125rem;
        font-weight: 500;
        color: var(--ops-text-secondary);
        margin-bottom: 8px;
        line-height: 1.3;
    }

    .ops-stat-value {
        font-size: 1.75rem;
        font-weight: 600;
        line-height: 1.1;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
        color: var(--ops-text-primary);
    }

    .ops-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ops-icon-navy { background-color: #F1F5F9; color: var(--ops-primary); }
    .ops-icon-danger { background-color: var(--ops-danger-bg); color: var(--ops-danger); }
    .ops-icon-amber { background-color: var(--ops-warning-bg); color: var(--ops-warning); }
    .ops-icon-green { background-color: var(--ops-success-bg); color: var(--ops-success); }

    /* Main Panel */
    .ops-panel {
        background-color: var(--ops-surface);
        border: 1px solid var(--ops-border);
        border-radius: 12px;
        padding: 20px 24px 24px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    /* Segmented Filter & Toolbar */
    .ops-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding-bottom: 16px;
        margin-bottom: 16px;
        border-bottom: 1px solid var(--ops-border);
    }

    .ops-filter-pills {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 4px;
        padding: 4px;
        background-color: var(--ops-bg);
        border: 1px solid var(--ops-border);
        border-radius: 10px;
    }

    .ops-pill {
        height: 32px;
        padding: 0 12px;
        border: 1px solid transparent;
        background-color: var(--ops-surface);
        border-color: var(--ops-border);
        color: var(--ops-text-secondary);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .ops-pill:hover {
        color: var(--ops-text-primary);
        border-color: var(--ops-border-strong);
    }

    .ops-pill.active {
        background-color: var(--ops-primary);
        border-color: var(--ops-primary);
        color: #FFFFFF;
    }

    .ops-btn-subtle {
        height: 36px;
        padding: 0 12px;
        background-color: var(--ops-surface);
        color: var(--ops-primary);
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .ops-btn-subtle:hover {
        background-color: var(--ops-bg);
        border-color: var(--ops-primary);
        color: var(--ops-primary-hover);
    }

    /* Data Table */
    .ops-table {
        width: 100% !important;
        margin: 0 !important;
        font-size: 0.875rem;
        color: var(--ops-text-primary);
        border-collapse: collapse;
    }

    .ops-table thead th {
        background-color: var(--ops-bg) !important;
        color: var(--ops-text-secondary) !important;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 16px !important;
        border-top: 1px solid var(--ops-border) !important;
        border-bottom: 1px solid var(--ops-border) !important;
        white-space: nowrap;
    }

    .ops-table tbody td {
        padding: 16px !important;
        border-bottom: 1px solid var(--ops-border) !important;
        background-color: var(--ops-surface) !important;
        vertical-align: middle;
        line-height: 1.45;
    }

    .ops-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }

    .ops-cell-title {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--ops-text-primary);
        margin-bottom: 4px;
    }

    .ops-cell-sub {
        font-size: 0.8125rem;
        font-weight: 400;
        color: var(--ops-text-secondary);
    }

    .ops-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Badges — hanya untuk status yang butuh penekanan */
    .ops-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1.3;
        white-space: nowrap;
    }

    .ops-badge-wrap {
        white-space: normal;
        max-width: 220px;
    }

    .ops-badge-success {
        background-color: var(--ops-success-bg);
        color: var(--ops-success);
        border: 1px solid var(--ops-success-border);
    }

    .ops-badge-amber {
        background-color: var(--ops-warning-bg);
        color: var(--ops-warning);
        border: 1px solid var(--ops-warning-border);
    }

    .ops-badge-danger {
        background-color: var(--ops-danger-bg);
        color: var(--ops-danger);
        border: 1px solid var(--ops-danger-border);
    }

    .ops-badge-info {
        background-color: var(--ops-info-bg);
        color: var(--ops-info);
        border: 1px solid var(--ops-info-border);
    }

    .ops-status-inline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8125rem;
        font-weight: 500;
        color: var(--ops-text-primary);
    }

    .ops-dot {
        width: 7px;
        height: 7px;
        border-radius: 999px;
        display: inline-block;
        flex-shrink: 0;
    }

    .ops-dot-success { background-color: var(--ops-success); }
    .ops-dot-info { background-color: var(--ops-info); }
    .ops-dot-muted { background-color: #94A3B8; }

    /* Action Buttons */
    .ops-act-primary {
        height: 32px;
        padding: 0 12px;
        background-color: var(--ops-primary);
        color: #FFFFFF !important;
        border: 1px solid var(--ops-primary);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .ops-act-primary:hover {
        background-color: var(--ops-primary-hover);
        border-color: var(--ops-primary-hover);
    }

    .ops-act-secondary {
        height: 32px;
        padding: 0 12px;
        background-color: var(--ops-surface);
        color: var(--ops-primary);
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .ops-act-secondary:hover {
        background-color: var(--ops-bg);
        border-color: var(--ops-primary);
        color: var(--ops-primary-hover);
    }

    .ops-act-icon {
        width: 32px;
        height: 32px;
        padding: 0;
        background-color: var(--ops-surface);
        color: var(--ops-text-secondary);
        border: 1px solid var(--ops-border);
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .ops-act-icon:hover {
        background-color: var(--ops-bg);
        border-color: var(--ops-border-strong);
        color: var(--ops-primary);
    }

    /* Modal Set Tanggal Pelaksanaan Exam */
    #updateTanggalModal .modal-dialog {
        max-width: 480px;
    }

    .ops-modal-content {
        border: 1px solid var(--ops-border);
        border-radius: 12px;
        overflow: hidden;
        background-color: var(--ops-surface);
        box-shadow: 0 20px 40px -12px rgba(15, 23, 42, 0.18), 0 4px 12px rgba(15, 23, 42, 0.06);
        max-height: calc(100vh - 32px);
        display: flex;
        flex-direction: column;
    }

    .ops-modal-header {
        background-color: var(--ops-surface);
        border-bottom: 1px solid var(--ops-border);
        padding: 20px 24px 16px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        flex-shrink: 0;
    }

    .ops-modal-header-text {
        min-width: 0;
        flex: 1;
    }

    .ops-modal-title {
        font-size: 1.0625rem;
        font-weight: 600;
        color: var(--ops-text-primary);
        letter-spacing: -0.015em;
        line-height: 1.35;
        margin: 0;
    }

    .ops-modal-subtitle {
        font-size: 0.8125rem;
        font-weight: 400;
        color: var(--ops-text-secondary);
        line-height: 1.45;
        margin-top: 4px;
        word-break: break-word;
    }

    .ops-modal-subtitle-sep {
        color: #CBD5E1;
        margin: 0 6px;
    }

    .ops-modal-close {
        width: 32px;
        height: 32px;
        padding: 0;
        margin: -4px -6px 0 0;
        border: none;
        border-radius: 8px;
        background-color: transparent;
        color: var(--ops-text-secondary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .ops-modal-close:hover {
        background-color: #F1F5F9;
        color: var(--ops-text-primary);
    }

    .ops-modal-close:focus-visible {
        outline: 2px solid var(--ops-primary);
        outline-offset: 2px;
    }

    .ops-modal-body {
        padding: 20px 24px 24px;
        overflow-y: auto;
    }

    .ops-modal-alert {
        background-color: var(--ops-danger-bg);
        border: 1px solid var(--ops-danger-border);
        color: var(--ops-danger);
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 0.8125rem;
        line-height: 1.45;
        margin-bottom: 16px;
    }

    .ops-modal-field {
        margin-bottom: 16px;
    }

    .ops-modal-field:last-of-type {
        margin-bottom: 16px;
    }

    .ops-form-label {
        display: block;
        font-size: 0.8125rem;
        font-weight: 500;
        color: var(--ops-text-primary);
        margin-bottom: 6px;
        line-height: 1.4;
    }

    .ops-required-indicator {
        color: var(--ops-danger);
        font-weight: 500;
        margin-left: 2px;
        opacity: 0.85;
    }

    .ops-modal-content .form-control {
        height: 42px;
        padding: 0 12px;
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        font-size: 0.875rem;
        color: var(--ops-text-primary);
        background-color: var(--ops-surface);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ops-modal-content .form-control:hover:not(:disabled) {
        border-color: #94A3B8;
    }

    .ops-modal-content .form-control:focus {
        border-color: var(--ops-primary);
        box-shadow: 0 0 0 3px rgba(30, 41, 59, 0.10);
        outline: none;
    }

    .ops-modal-content .form-control.is-invalid {
        border-color: var(--ops-danger);
        background-image: none;
        padding-right: 12px;
    }

    .ops-modal-content .form-control.is-invalid:focus {
        border-color: var(--ops-danger);
        box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.12);
    }

    .ops-field-error {
        display: none;
        margin-top: 6px;
        font-size: 0.75rem;
        font-weight: 400;
        color: var(--ops-danger);
        line-height: 1.4;
    }

    .ops-field-error.is-visible {
        display: block;
    }

    .ops-modal-helper {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        background-color: var(--ops-bg);
        border: 1px solid var(--ops-border);
        border-radius: 8px;
        margin-top: 4px;
    }

    .ops-modal-helper-icon {
        color: var(--ops-text-secondary);
        flex-shrink: 0;
        margin-top: 1px;
    }

    .ops-modal-helper-text {
        font-size: 0.8125rem;
        font-weight: 400;
        color: var(--ops-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .ops-modal-footer {
        background-color: var(--ops-bg);
        border-top: 1px solid var(--ops-border);
        padding: 14px 24px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-shrink: 0;
    }

    .ops-btn-cancel-modal {
        height: 38px;
        padding: 0 16px;
        background-color: var(--ops-surface);
        color: var(--ops-text-primary);
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .ops-btn-cancel-modal:hover:not(:disabled) {
        background-color: #F1F5F9;
        border-color: #94A3B8;
        color: var(--ops-text-primary);
    }

    .ops-btn-primary-modal {
        height: 38px;
        padding: 0 16px;
        background-color: var(--ops-primary);
        color: #FFFFFF;
        border: 1px solid var(--ops-primary);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
    }

    .ops-btn-primary-modal:hover:not(:disabled) {
        background-color: var(--ops-primary-hover);
        border-color: var(--ops-primary-hover);
        color: #FFFFFF;
    }

    .ops-btn-primary-modal:disabled {
        background-color: var(--ops-primary);
        border-color: var(--ops-primary);
        color: #FFFFFF;
        opacity: 0.45;
        cursor: not-allowed;
    }

    .ops-btn-spinner {
        width: 14px;
        height: 14px;
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-top-color: #FFFFFF;
        border-radius: 50%;
        display: none;
        animation: opsSpin 0.65s linear infinite;
    }

    .ops-btn-primary-modal.is-loading .ops-btn-spinner {
        display: inline-block;
    }

    @keyframes opsSpin {
        to {
            transform: rotate(360deg);
        }
    }

    /* DataTables Enterprise Controls */
    .ops-panel .dataTables_wrapper .dataTables_length,
    .ops-panel .dataTables_wrapper .dataTables_filter {
        margin-bottom: 16px;
        font-size: 0.8125rem;
        color: var(--ops-text-secondary);
    }

    .ops-panel .dataTables_wrapper .dataTables_length select {
        height: 36px;
        padding: 0 28px 0 10px;
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        background-color: var(--ops-surface);
        color: var(--ops-text-primary);
        margin: 0 6px;
    }

    .ops-panel .dataTables_wrapper .dataTables_filter input {
        height: 36px;
        min-width: 240px;
        padding: 0 12px;
        border: 1px solid var(--ops-border-strong);
        border-radius: 8px;
        background-color: var(--ops-surface);
        color: var(--ops-text-primary);
        margin-left: 8px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ops-panel .dataTables_wrapper .dataTables_filter input:focus,
    .ops-panel .dataTables_wrapper .dataTables_length select:focus {
        outline: none;
        border-color: var(--ops-primary);
        box-shadow: 0 0 0 2px rgba(30, 41, 59, 0.12);
    }

    .ops-panel .dataTables_wrapper .dataTables_info {
        padding-top: 16px;
        font-size: 0.8125rem;
        color: var(--ops-text-secondary);
    }

    .ops-panel .dataTables_wrapper .dataTables_paginate {
        padding-top: 12px;
    }

    .ops-panel .dataTables_wrapper .dataTables_paginate .paginate_button {
        border: 1px solid var(--ops-border) !important;
        border-radius: 8px !important;
        padding: 5px 11px !important;
        margin-left: 4px !important;
        font-size: 0.8125rem !important;
        color: var(--ops-text-secondary) !important;
        background: var(--ops-surface) !important;
    }

    .ops-panel .dataTables_wrapper .dataTables_paginate .paginate_button:hover:not(.disabled) {
        background: var(--ops-bg) !important;
        border-color: var(--ops-border-strong) !important;
        color: var(--ops-text-primary) !important;
    }

    .ops-panel .dataTables_wrapper .dataTables_paginate .paginate_button.current,
    .ops-panel .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: var(--ops-primary) !important;
        border-color: var(--ops-primary) !important;
        color: #FFFFFF !important;
    }

    .ops-panel .dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
        opacity: 0.45;
    }

    .ops-panel table.dataTable.no-footer {
        border-bottom: 1px solid var(--ops-border);
    }

    /* Alert refinement */
    .ops-alert {
        border-radius: 10px;
        font-size: 0.875rem;
        padding: 12px 16px;
        margin-bottom: 16px;
    }

    @media (max-width: 767.98px) {
        .ops-wrapper {
            padding: 0 16px;
        }
        .ops-panel {
            padding: 16px;
        }
        .ops-panel .dataTables_wrapper .dataTables_filter input {
            min-width: 160px;
            width: 100%;
            margin-left: 0;
            margin-top: 6px;
        }
        #updateTanggalModal .modal-dialog {
            margin: 16px auto;
            max-width: calc(100% - 32px);
        }
        .ops-modal-header {
            padding: 16px 18px 14px;
        }
        .ops-modal-body {
            padding: 16px 18px 18px;
        }
        .ops-modal-footer {
            padding: 12px 18px;
        }
    }
</style>
@endpush

@section('content')
<div class="ops-page">
    {{-- Modal Loading (tetap mempertahankan ID #loadingModal) --}}
    <div class="modal fade" id="loadingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="cube">
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_y"></div>
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_z"></div>
            </div>
        </div>
    </div>

    {{-- Modal Set Tanggal Exam (AJAX) --}}
    <div class="modal fade" id="updateTanggalModal" tabindex="-1" aria-labelledby="updateTanggalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ops-modal-content">
                <div class="modal-header ops-modal-header">
                    <div class="ops-modal-header-text">
                        <h5 class="modal-title ops-modal-title" id="updateTanggalModalLabel">Set Tanggal Pelaksanaan Exam</h5>
                        <div class="ops-modal-subtitle" id="modalExamSubtitle"></div>
                    </div>
                    <button type="button" class="ops-modal-close" data-bs-dismiss="modal" aria-label="Tutup">
                        {{-- Lucide: x --}}
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
                <form id="formUpdateTanggal" method="POST" novalidate>
                    @csrf
                    <input type="hidden" id="modalExamId" value="">
                    <div class="modal-body ops-modal-body">
                        <div id="modalTanggalError" class="ops-modal-alert d-none" role="alert"></div>

                        <div class="ops-modal-field">
                            <label for="tanggal_mulai" class="ops-form-label">
                                Tanggal Mulai Exam <span class="ops-required-indicator" aria-hidden="true">*</span>
                            </label>
                            <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" required aria-describedby="errorTanggalMulai">
                            <div id="errorTanggalMulai" class="ops-field-error" role="alert"></div>
                        </div>

                        <div class="ops-modal-field">
                            <label for="tanggal_selesai" class="ops-form-label">
                                Tanggal Selesai Exam <span class="ops-required-indicator" aria-hidden="true">*</span>
                            </label>
                            <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" required aria-describedby="errorTanggalSelesai">
                            <div id="errorTanggalSelesai" class="ops-field-error" role="alert"></div>
                        </div>

                        <div class="ops-modal-helper">
                            {{-- Lucide: info --}}
                            <svg class="ops-modal-helper-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                            <p class="ops-modal-helper-text">
                                Rentang tanggal ini membuka akses pengisian Feedback Exam bagi peserta terdaftar di INIXLATTE.
                            </p>
                        </div>
                    </div>
                    <div class="modal-footer ops-modal-footer">
                        <button type="button" class="btn ops-btn-cancel-modal" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn ops-btn-primary-modal" id="btnSimpanTanggal">
                            <span class="ops-btn-spinner" aria-hidden="true"></span>
                            <span class="ops-btn-label">Simpan Tanggal</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="ops-wrapper">
        {{-- Header Halaman --}}
        <div class="ops-header d-flex justify-content-between align-items-start align-items-md-center flex-wrap gap-3">
            <div>
                <h1 class="ops-title">Operasional Exam</h1>
                <p class="ops-subtitle">Penugasan peserta exam dan pengaturan jadwal pelaksanaan untuk Technical Support &amp; Admin Holding.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('daftar-peserta-exam.index') }}" class="ops-btn-outline">
                    {{-- Lucide: file-text --}}
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                    <span>Daftar Dokumentasi Peserta</span>
                </a>
                @can('Fitur Penilaian Exam')
                    <a href="{{ route('exam.rekap-penilaian') }}" class="ops-btn-outline">
                        {{-- Lucide: message-square --}}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span>Rekap Feedback Exam</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Flash Message --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show ops-alert" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show ops-alert" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Summary Cards --}}
        <div class="row g-3 ops-stats-grid">
            <div class="col-6 col-lg-3">
                <div class="ops-stat-card is-selected" data-filter="all" role="button" tabindex="0">
                    <div>
                        <div class="ops-stat-label">Total Exam</div>
                        <div class="ops-stat-value" id="statTotalExam">-</div>
                    </div>
                    <div class="ops-stat-icon ops-icon-navy">
                        {{-- Lucide: calendar-days --}}
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/></svg>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ops-stat-card" data-filter="belum_assign" role="button" tabindex="0">
                    <div>
                        <div class="ops-stat-label">Perlu Assign Peserta</div>
                        <div class="ops-stat-value" id="statBelumAssign">-</div>
                    </div>
                    <div class="ops-stat-icon ops-icon-danger">
                        {{-- Lucide: user-plus --}}
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ops-stat-card" data-filter="belum_jadwal" role="button" tabindex="0">
                    <div>
                        <div class="ops-stat-label">Jadwal Belum Diset</div>
                        <div class="ops-stat-value" id="statBelumJadwal">-</div>
                    </div>
                    <div class="ops-stat-icon ops-icon-amber">
                        {{-- Lucide: clock --}}
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ops-stat-card" data-filter="aktif_hari_ini" role="button" tabindex="0">
                    <div>
                        <div class="ops-stat-label">Aktif Hari Ini</div>
                        <div class="ops-stat-value" id="statAktifHariIni">-</div>
                    </div>
                    <div class="ops-stat-icon ops-icon-green">
                        {{-- Lucide: check-circle-2 --}}
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel Tabel Utama --}}
        <div class="ops-panel">
            <div class="ops-toolbar">
                <div class="ops-filter-pills" role="group" aria-label="Filter Status Operasional">
                    <button type="button" class="ops-pill active" data-filter="all">Semua</button>
                    <button type="button" class="ops-pill" data-filter="perlu_tindakan">Perlu Tindakan</button>
                    <button type="button" class="ops-pill" data-filter="belum_assign">Belum Assign</button>
                    <button type="button" class="ops-pill" data-filter="belum_jadwal">Jadwal Belum Diset</button>
                    <button type="button" class="ops-pill" data-filter="aktif_hari_ini">Aktif Hari Ini</button>
                    <button type="button" class="ops-pill" data-filter="lengkap">Sudah Lengkap</button>
                </div>
                <button type="button" class="ops-btn-subtle" id="btnReloadTable">
                    {{-- Lucide: refresh-cw --}}
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                    <span>Muat Ulang</span>
                </button>
            </div>

            <div class="table-responsive">
                <table class="table ops-table align-middle" id="operasionalExamTable">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 48px;">No</th>
                            <th scope="col">Materi &amp; Kode Exam</th>
                            <th scope="col">Perusahaan</th>
                            <th scope="col">Status Approval</th>
                            <th scope="col">Peserta Exam</th>
                            <th scope="col">Jadwal Pelaksanaan</th>
                            <th scope="col" class="text-center">Feedback</th>
                            <th scope="col" class="text-end" style="min-width: 310px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('partials.inixlatte-qr-modal')

@push('js')
<script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>

<script>
    var operasionalTable;
    var activeStatusFilter = 'all';
    var operasionalRowsMap = {};

    // Lucide Icons (konsisten stroke-width 1.75)
    var ICON_USERS = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    var ICON_CALENDAR = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
    var ICON_QR = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/></svg>';
    var ICON_EYE = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';

    function escapeHtml(text) {
        return $('<div>').text(text === null || text === undefined ? '' : String(text)).html();
    }

    function formatShortDate(dateStr) {
        if (!dateStr) return '-';
        var m = moment(String(dateStr).substring(0, 10), 'YYYY-MM-DD');
        return m.isValid() ? m.format('DD MMM YYYY') : '-';
    }

    function setActiveFilter(filterKey) {
        activeStatusFilter = filterKey;
        $('.ops-pill').each(function () {
            $(this).toggleClass('active', $(this).data('filter') === filterKey);
        });
        $('.ops-stat-card').each(function () {
            $(this).toggleClass('is-selected', $(this).data('filter') === filterKey);
        });
        if (operasionalTable) {
            operasionalTable.ajax.reload();
        }
    }

    $(document).ready(function () {
        moment.locale('id');
        var tanggalModalEl = document.getElementById('updateTanggalModal');
        var tanggalModal = bootstrap.Modal.getInstance(tanggalModalEl) || new bootstrap.Modal(tanggalModalEl);
        var loadingModalEl = document.getElementById('loadingModal');
        var loadingModal = bootstrap.Modal.getInstance(loadingModalEl) || new bootstrap.Modal(loadingModalEl);

        operasionalTable = $('#operasionalExamTable').DataTable({
            processing: true,
            autoWidth: false,
            language: {
                search: 'Cari:',
                searchPlaceholder: 'Materi, kode, perusahaan...',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ exam',
                infoEmpty: 'Tidak ada data exam',
                infoFiltered: '(difilter dari _MAX_ total exam)',
                zeroRecords: 'Tidak ada data exam yang sesuai filter',
                paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
            },
            ajax: {
                url: "{{ route('exam.operasional.data') }}",
                type: 'GET',
                data: function (d) {
                    d.status_filter = activeStatusFilter;
                },
                beforeSend: function () {
                    loadingModal.show();
                },
                complete: function () {
                    setTimeout(function () {
                        loadingModal.hide();
                    }, 250);
                },
                dataSrc: function (json) {
                    operasionalRowsMap = {};
                    if (json && json.summary) {
                        $('#statTotalExam').text(json.summary.total_exam ?? 0);
                        $('#statBelumAssign').text(json.summary.belum_assign ?? 0);
                        $('#statBelumJadwal').text(json.summary.jadwal_belum_set ?? 0);
                        $('#statAktifHariIni').text(json.summary.aktif_hari_ini ?? 0);
                    }
                    var rows = (json && Array.isArray(json.data)) ? json.data : [];
                    rows.forEach(function (r) {
                        operasionalRowsMap[r.id] = r;
                    });
                    return rows;
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Gagal memuat data operasional exam.';
                    Swal.fire({ icon: 'error', title: 'Gagal Memuat Data', text: msg });
                }
            },
            columns: [
                {
                    data: null,
                    orderable: false,
                    className: 'ops-cell-sub ops-tabular',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'nama_materi',
                    render: function (data, type, row) {
                        if (type === 'sort' || type === 'filter') {
                            return (row.nama_materi || '') + ' ' + (row.kode_exam || '');
                        }
                        var kodeText = row.kode_exam && row.kode_exam !== '-'
                            ? 'Kode: ' + escapeHtml(row.kode_exam)
                            : 'Kode belum diisi';
                        var tipeSuffix = row.tipe_exam === 'Exam Only'
                            ? ' <span class="ops-badge ops-badge-info ms-1">Exam Only</span>'
                            : ' &middot; Regular';

                        return `<div class="ops-cell-title">${escapeHtml(row.nama_materi)}</div>`
                            + `<div class="ops-cell-sub">${kodeText}${tipeSuffix}</div>`;
                    }
                },
                {
                    data: 'nama_perusahaan',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'approval_status',
                    render: function (data, type, row) {
                        if (type === 'sort' || type === 'filter') {
                            return data || '';
                        }
                        if (data === 'Selesai') {
                            return `<span class="ops-badge ops-badge-success">${escapeHtml(data)}</span>`;
                        }
                        if (row.approval_ts === 1) {
                            return `<span class="ops-badge ops-badge-wrap ops-badge-info">${escapeHtml(data)}</span>`;
                        }
                        return `<span class="ops-badge ops-badge-wrap ops-badge-amber">${escapeHtml(data)}</span>`;
                    }
                },
                {
                    data: null,
                    render: function (data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            return row.assigned_count;
                        }
                        var rkmNote = (row.rkm_pax > 0 && row.rkm_pax !== row.pax)
                            ? `<span class="ops-cell-sub ms-1">(RKM ${row.rkm_pax})</span>`
                            : '';

                        var statusHtml = '';
                        if (row.assigned_count === 0) {
                            statusHtml = `<span class="ops-badge ops-badge-danger ops-tabular">${row.assigned_count} / ${row.pax} Pax</span>${rkmNote}`;
                        } else if (row.assigned_count < row.pax) {
                            statusHtml = `<span class="ops-badge ops-badge-amber ops-tabular">${row.assigned_count} / ${row.pax} Pax</span>${rkmNote}`;
                        } else {
                            statusHtml = `<span class="ops-status-inline ops-tabular"><span class="ops-dot ops-dot-success"></span>${row.assigned_count} / ${row.pax} Pax</span>${rkmNote}`;
                        }

                        var namesHtml = '<div class="ops-cell-sub mt-1">Belum ada peserta</div>';
                        if (Array.isArray(row.peserta_names) && row.peserta_names.length > 0) {
                            var preview = row.peserta_names.slice(0, 2).map(escapeHtml).join(', ');
                            if (row.peserta_names.length > 2) {
                                preview += ' +' + (row.peserta_names.length - 2) + ' lainnya';
                            }
                            namesHtml = `<div class="ops-cell-sub mt-1">${preview}</div>`;
                        }

                        return `<div>${statusHtml}</div>${namesHtml}`;
                    }
                },
                {
                    data: null,
                    render: function (data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            return row.tanggal_mulai || '';
                        }
                        if (!row.has_schedule) {
                            return '<span class="ops-badge ops-badge-amber">Belum diset</span>';
                        }
                        var rangeText = row.tanggal_mulai === row.tanggal_selesai
                            ? formatShortDate(row.tanggal_mulai)
                            : formatShortDate(row.tanggal_mulai) + ' – ' + formatShortDate(row.tanggal_selesai);

                        var stateHtml = '';
                        if (row.schedule_state === 'aktif') {
                            stateHtml = '<div class="mt-1"><span class="ops-badge ops-badge-success">Aktif Hari Ini</span></div>';
                        } else if (row.schedule_state === 'akan_datang') {
                            stateHtml = '<div class="ops-cell-sub mt-1">Akan datang</div>';
                        } else {
                            stateHtml = '<div class="ops-cell-sub mt-1">Selesai</div>';
                        }

                        return `<div class="ops-cell-title ops-tabular mb-0">${escapeHtml(rangeText)}</div>${stateHtml}`;
                    }
                },
                {
                    data: null,
                    className: 'text-center ops-tabular',
                    render: function (data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            return row.feedback_count;
                        }
                        var target = row.assigned_count > 0 ? row.assigned_count : row.pax;
                        if (row.feedback_count === 0) {
                            return `<span class="ops-cell-sub">${row.feedback_count} / ${target}</span>`;
                        }
                        if (target > 0 && row.feedback_count >= target) {
                            return `<span class="ops-status-inline"><span class="ops-dot ops-dot-success"></span>${row.feedback_count} / ${target}</span>`;
                        }
                        return `<span class="ops-status-inline"><span class="ops-dot ops-dot-info"></span>${row.feedback_count} / ${target}</span>`;
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-end text-nowrap',
                    render: function (data, type, row) {
                        return `
                            <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                <a href="/daftar-peserta-exam/create/${row.id}" class="ops-act-primary" title="Assign Peserta Exam">
                                    ${ICON_USERS}<span>Assign</span>
                                </a>
                                <button type="button" class="ops-act-secondary btn-set-tanggal" data-exam-id="${row.id}" title="Set Tanggal Pelaksanaan Exam">
                                    ${ICON_CALENDAR}<span>Tanggal</span>
                                </button>
                                <button type="button" class="ops-act-secondary btn-show-qr" data-exam-id="${row.id}" title="Tampilkan QR Code INIXLATTE">
                                    ${ICON_QR}<span>QR</span>
                                </button>
                                <a href="/exam/${row.id}" class="ops-act-icon" title="Lihat Detail Exam" aria-label="Lihat Detail Exam">
                                    ${ICON_EYE}
                                </a>
                            </div>
                        `;
                    }
                }
            ],
            order: []
        });

        $('.ops-pill').on('click', function () {
            setActiveFilter($(this).data('filter'));
        });

        $('.ops-stat-card').on('click keypress', function (e) {
            if (e.type === 'click' || e.which === 13 || e.which === 32) {
                setActiveFilter($(this).data('filter'));
            }
        });

        $('#btnReloadTable').on('click', function () {
            operasionalTable.ajax.reload(null, false);
        });

        var isSubmittingTanggal = false;
        var touchedModalFields = { tanggal_mulai: false, tanggal_selesai: false };
        var $inputMulai = $('#tanggal_mulai');
        var $inputSelesai = $('#tanggal_selesai');
        var $errorMulai = $('#errorTanggalMulai');
        var $errorSelesai = $('#errorTanggalSelesai');
        var $btnSimpanTanggal = $('#btnSimpanTanggal');

        function isValidIsoDate(val) {
            if (!val || !/^\d{4}-\d{2}-\d{2}$/.test(val)) {
                return false;
            }
            var parts = val.split('-');
            var year = parseInt(parts[0], 10);
            var month = parseInt(parts[1], 10);
            var day = parseInt(parts[2], 10);
            if (year < 2000 || year > 2100 || month < 1 || month > 12 || day < 1 || day > 31) {
                return false;
            }
            var dt = new Date(Date.UTC(year, month - 1, day));
            return dt.getUTCFullYear() === year && (dt.getUTCMonth() + 1) === month && dt.getUTCDate() === day;
        }

        function setFieldValidation($input, $errorEl, message) {
            if (message) {
                $input.addClass('is-invalid').attr('aria-invalid', 'true');
                $errorEl.text(message).addClass('is-visible');
            } else {
                $input.removeClass('is-invalid').removeAttr('aria-invalid');
                $errorEl.text('').removeClass('is-visible');
            }
        }

        function setModalSubmitLoading(loading) {
            isSubmittingTanggal = loading;
            $btnSimpanTanggal.toggleClass('is-loading', loading);
            $btnSimpanTanggal.attr('aria-busy', loading ? 'true' : 'false');
            $btnSimpanTanggal.find('.ops-btn-label').text(loading ? 'Menyimpan...' : 'Simpan Tanggal');
            $inputMulai.prop('disabled', loading);
            $inputSelesai.prop('disabled', loading);
            if (loading) {
                $btnSimpanTanggal.prop('disabled', true);
            }
        }

        function validateModalDates(options) {
            var opts = options || {};
            var forceShow = !!opts.forceShow;
            var mulaiEl = $inputMulai.get(0);
            var selesaiEl = $inputSelesai.get(0);
            var mulaiVal = String($inputMulai.val() || '').trim();
            var selesaiVal = String($inputSelesai.val() || '').trim();

            var mulaiBadInput = !!(mulaiEl && mulaiEl.validity && mulaiEl.validity.badInput);
            var selesaiBadInput = !!(selesaiEl && selesaiEl.validity && selesaiEl.validity.badInput);

            var errMulai = '';
            var errSelesai = '';

            if (mulaiBadInput) {
                errMulai = 'Format tanggal mulai tidak valid.';
            } else if (!mulaiVal) {
                errMulai = 'Tanggal mulai exam wajib diisi.';
            } else if (!isValidIsoDate(mulaiVal)) {
                errMulai = 'Format tanggal mulai tidak valid.';
            }

            if (selesaiBadInput) {
                errSelesai = 'Format tanggal selesai tidak valid.';
            } else if (!selesaiVal) {
                errSelesai = 'Tanggal selesai exam wajib diisi.';
            } else if (!isValidIsoDate(selesaiVal)) {
                errSelesai = 'Format tanggal selesai tidak valid.';
            } else if (!errMulai && selesaiVal < mulaiVal) {
                errSelesai = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
            }

            if (!errMulai && mulaiVal) {
                $inputSelesai.attr('min', mulaiVal);
            } else {
                $inputSelesai.removeAttr('min');
            }

            var isRangeViolation = !errMulai && !mulaiBadInput && !selesaiBadInput && mulaiVal && selesaiVal && selesaiVal < mulaiVal;
            var showMulaiError = forceShow || touchedModalFields.tanggal_mulai || mulaiBadInput;
            var showSelesaiError = forceShow || touchedModalFields.tanggal_selesai || selesaiBadInput || isRangeViolation;

            setFieldValidation($inputMulai, $errorMulai, showMulaiError ? errMulai : '');
            setFieldValidation($inputSelesai, $errorSelesai, showSelesaiError ? errSelesai : '');

            var isValid = !errMulai && !errSelesai;
            $btnSimpanTanggal.prop('disabled', isSubmittingTanggal || !isValid);

            return {
                isValid: isValid,
                firstInvalidEl: errMulai ? $inputMulai : (errSelesai ? $inputSelesai : null)
            };
        }

        function resetModalTanggalState() {
            touchedModalFields = { tanggal_mulai: false, tanggal_selesai: false };
            setModalSubmitLoading(false);
            $('#modalTanggalError').addClass('d-none').text('');
            setFieldValidation($inputMulai, $errorMulai, '');
            setFieldValidation($inputSelesai, $errorSelesai, '');
        }

        $inputMulai.on('input change blur', function (e) {
            if (e.type === 'blur' || $(this).val() !== '' || (this.validity && this.validity.badInput)) {
                touchedModalFields.tanggal_mulai = true;
            }
            $('#modalTanggalError').addClass('d-none').text('');
            validateModalDates({ forceShow: false });
        });

        $inputSelesai.on('input change blur', function (e) {
            if (e.type === 'blur' || $(this).val() !== '' || (this.validity && this.validity.badInput)) {
                touchedModalFields.tanggal_selesai = true;
            }
            $('#modalTanggalError').addClass('d-none').text('');
            validateModalDates({ forceShow: false });
        });

        tanggalModalEl.addEventListener('hidden.bs.modal', function () {
            resetModalTanggalState();
            $('#modalExamId').val('');
            $inputMulai.val('').removeAttr('min');
            $inputSelesai.val('').removeAttr('min');
        });

        $('#operasionalExamTable tbody').on('click', '.btn-show-qr', function () {
            var examId = $(this).data('exam-id');
            var row = operasionalRowsMap[examId];
            if (!row || !row.qr_payload || !window.InixlatteQr) return;
            window.InixlatteQr.openModal(row.qr_payload, 'penilaian_exam');
        });

        $('#operasionalExamTable tbody').on('click', '.btn-set-tanggal', function () {
            var examId = $(this).data('exam-id');
            var row = operasionalRowsMap[examId];
            if (!row) return;

            resetModalTanggalState();

            var materiText = escapeHtml(row.nama_materi || '-');
            var perusahaanText = escapeHtml(row.nama_perusahaan || '-');
            $('#modalExamId').val(examId);
            $('#modalExamSubtitle').html(
                '<span>' + materiText + '</span><span class="ops-modal-subtitle-sep" aria-hidden="true">&bull;</span><span>' + perusahaanText + '</span>'
            );

            var startVal = row.tanggal_mulai ? String(row.tanggal_mulai).substring(0, 10) : '';
            var endVal = row.tanggal_selesai ? String(row.tanggal_selesai).substring(0, 10) : '';
            $inputMulai.val(startVal);
            $inputSelesai.val(endVal);

            // Validasi senyap agar tombol Simpan nonaktif jika tanggal belum lengkap,
            // namun langsung menampilkan error bila rentang tanggal existing tidak valid.
            validateModalDates({ forceShow: false });

            tanggalModal.show();
        });

        $('#formUpdateTanggal').on('submit', function (e) {
            e.preventDefault();

            if (isSubmittingTanggal) return;

            var examId = $('#modalExamId').val();
            if (!examId) return;

            touchedModalFields.tanggal_mulai = true;
            touchedModalFields.tanggal_selesai = true;
            var check = validateModalDates({ forceShow: true });
            if (!check.isValid) {
                if (check.firstInvalidEl) {
                    check.firstInvalidEl.trigger('focus');
                }
                return;
            }

            setModalSubmitLoading(true);
            $('#modalTanggalError').addClass('d-none').text('');

            $.ajax({
                url: '/exam/' + examId + '/update-tanggal',
                type: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    tanggal_mulai: $inputMulai.val(),
                    tanggal_selesai: $inputSelesai.val()
                },
                success: function (response) {
                    setModalSubmitLoading(false);
                    tanggalModal.hide();
                    operasionalTable.ajax.reload(null, false);
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: (response && response.message) ? response.message : 'Tanggal exam berhasil diperbarui.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                },
                error: function (xhr) {
                    setModalSubmitLoading(false);
                    var res = xhr.responseJSON || {};
                    var hasFieldError = false;

                    if (res.errors) {
                        if (res.errors.tanggal_mulai && res.errors.tanggal_mulai[0]) {
                            setFieldValidation($inputMulai, $errorMulai, res.errors.tanggal_mulai[0]);
                            hasFieldError = true;
                        }
                        if (res.errors.tanggal_selesai && res.errors.tanggal_selesai[0]) {
                            setFieldValidation($inputSelesai, $errorSelesai, res.errors.tanggal_selesai[0]);
                            hasFieldError = true;
                        }
                    }

                    if (!hasFieldError) {
                        var msg = res.message || 'Gagal menyimpan tanggal exam.';
                        if (res.errors) {
                            var firstKey = Object.keys(res.errors)[0];
                            if (firstKey && res.errors[firstKey][0]) {
                                msg = res.errors[firstKey][0];
                            }
                        }
                        $('#modalTanggalError').removeClass('d-none').text(msg);
                    }

                    if (hasFieldError) {
                        $btnSimpanTanggal.prop('disabled', false);
                    } else {
                        validateModalDates({ forceShow: false });
                    }
                }
            });
        });
    });
</script>
@endpush
@endsection
