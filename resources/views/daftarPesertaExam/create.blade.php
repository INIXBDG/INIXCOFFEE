@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap">
<style>
    :root {
        --asg-primary: #1E293B;
        --asg-primary-hover: #0F172A;
        --asg-bg: #F8FAFC;
        --asg-surface: #FFFFFF;
        --asg-border: #E2E8F0;
        --asg-border-strong: #CBD5E1;
        --asg-text-primary: #0F172A;
        --asg-text-secondary: #64748B;
        --asg-success: #15803D;
        --asg-success-bg: #F0FDF4;
        --asg-success-border: #BBF7D0;
        --asg-warning: #B45309;
        --asg-warning-bg: #FFFBEB;
        --asg-warning-border: #FDE68A;
        --asg-danger: #B91C1C;
        --asg-danger-bg: #FEF2F2;
        --asg-danger-border: #FECACA;
        --asg-info: #1D4ED8;
        --asg-info-bg: #EFF6FF;
        --asg-info-border: #BFDBFE;
    }

    .asg-page {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--asg-text-primary);
        background: transparent;
        padding: 16px 0 40px;
    }

    .asg-container {
        max-width: 1080px;
        margin: 0 auto;
        padding: 0 24px;
    }

    /* Main White Surface */
    .asg-surface {
        background-color: var(--asg-surface);
        border: 1px solid var(--asg-border);
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    /* Page Header */
    .asg-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--asg-border);
    }

    .asg-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--asg-text-primary);
        letter-spacing: -0.02em;
        line-height: 1.3;
        margin: 0;
    }

    .asg-subtitle {
        font-size: 0.8125rem;
        font-weight: 400;
        color: var(--asg-text-secondary);
        margin: 4px 0 0;
    }

    /* Compact Quota Badge */
    .asg-quota-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 30px;
        padding: 0 12px;
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        background-color: #F1F5F9;
        color: var(--asg-primary);
        border: 1px solid var(--asg-border);
        white-space: nowrap;
    }

    .asg-quota-badge.is-full {
        background-color: var(--asg-success-bg);
        color: var(--asg-success);
        border-color: var(--asg-success-border);
    }

    .asg-quota-badge.is-over {
        background-color: var(--asg-danger-bg);
        color: var(--asg-danger);
        border-color: var(--asg-danger-border);
    }

    .asg-quota-dot {
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background-color: var(--asg-primary);
        flex-shrink: 0;
    }

    .asg-quota-badge.is-full .asg-quota-dot { background-color: var(--asg-success); }
    .asg-quota-badge.is-over .asg-quota-dot { background-color: var(--asg-danger); }

    /* Body Padding */
    .asg-body {
        padding: 24px;
    }

    /* Structured Exam Information */
    .asg-meta-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        padding: 16px 20px;
        background-color: var(--asg-bg);
        border: 1px solid var(--asg-border);
        border-radius: 10px;
        margin-bottom: 24px;
    }

    .asg-meta-item {
        min-width: 0;
    }

    .asg-meta-label {
        font-size: 0.75rem;
        font-weight: 500;
        color: var(--asg-text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 4px;
    }

    .asg-meta-value {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--asg-text-primary);
        line-height: 1.45;
        word-break: break-word;
    }

    .asg-subtle-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1.4;
    }

    .asg-pill-info {
        background-color: var(--asg-info-bg);
        color: var(--asg-info);
        border: 1px solid var(--asg-info-border);
    }

    .asg-pill-warning {
        background-color: var(--asg-warning-bg);
        color: var(--asg-warning);
        border: 1px solid var(--asg-warning-border);
    }

    .asg-pill-neutral {
        background-color: #F1F5F9;
        color: var(--asg-text-secondary);
        border: 1px solid var(--asg-border);
    }

    /* Schedule Section */
    .asg-section-card {
        background-color: var(--asg-surface);
        border: 1px solid var(--asg-border);
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .asg-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }

    .asg-section-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9375rem;
        font-weight: 600;
        color: var(--asg-text-primary);
        margin: 0;
    }

    .asg-section-title svg {
        color: var(--asg-text-secondary);
        flex-shrink: 0;
    }

    .asg-label {
        display: block;
        font-size: 0.8125rem;
        font-weight: 500;
        color: var(--asg-text-primary);
        margin-bottom: 6px;
    }

    .asg-input {
        height: 40px;
        padding: 0 12px;
        font-size: 0.875rem;
        color: var(--asg-text-primary);
        background-color: var(--asg-surface);
        border: 1px solid var(--asg-border-strong);
        border-radius: 8px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .asg-input:focus {
        border-color: var(--asg-primary);
        box-shadow: 0 0 0 2px rgba(30, 41, 59, 0.12);
        outline: none;
    }

    .asg-input.is-invalid {
        border-color: var(--asg-danger);
        background-image: none;
    }

    .asg-input.is-invalid:focus {
        border-color: var(--asg-danger);
        box-shadow: 0 0 0 2px rgba(185, 28, 28, 0.12);
    }

    .asg-field-error {
        font-size: 0.75rem;
        color: var(--asg-danger);
        margin-top: 6px;
        display: none;
    }

    .asg-field-error.is-visible {
        display: block;
    }

    .asg-helper {
        font-size: 0.8125rem;
        color: var(--asg-text-secondary);
        line-height: 1.45;
        margin: 0;
    }

    /* Participant Selection Toolbar */
    .asg-selection-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        padding-bottom: 16px;
        margin-bottom: 20px;
        border-bottom: 1px solid var(--asg-border);
    }

    .asg-select-all-wrap {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .asg-checkbox {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        border: 1.5px solid #94A3B8;
        border-radius: 5px;
        cursor: pointer;
        flex-shrink: 0;
        background-color: var(--asg-surface);
    }

    .asg-checkbox:checked {
        background-color: var(--asg-primary);
        border-color: var(--asg-primary);
    }

    .asg-checkbox:focus {
        border-color: var(--asg-primary);
        box-shadow: 0 0 0 2px rgba(30, 41, 59, 0.14);
    }

    .asg-checkbox:disabled {
        cursor: not-allowed;
        opacity: 0.65;
    }

    .asg-select-all-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--asg-text-primary);
        cursor: pointer;
        display: block;
        margin-bottom: 2px;
    }

    /* Buttons */
    .asg-btn-primary {
        height: 38px;
        padding: 0 16px;
        background-color: var(--asg-primary);
        color: #FFFFFF;
        border: 1px solid var(--asg-primary);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
    }

    .asg-btn-primary:hover:not(:disabled) {
        background-color: var(--asg-primary-hover);
        border-color: var(--asg-primary-hover);
        color: #FFFFFF;
    }

    .asg-btn-primary:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .asg-btn-secondary {
        height: 38px;
        padding: 0 16px;
        background-color: var(--asg-surface);
        color: var(--asg-primary);
        border: 1px solid var(--asg-border-strong);
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .asg-btn-secondary:hover {
        background-color: var(--asg-bg);
        border-color: var(--asg-primary);
        color: var(--asg-primary-hover);
    }

    .asg-btn-sm {
        height: 36px;
        padding: 0 12px;
    }

    /* Participant Cards (3 Distinct States) */
    .asg-group-heading {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--asg-text-primary);
        margin-bottom: 12px;
    }

    .asg-group-heading svg {
        color: var(--asg-text-secondary);
    }

    .participant-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        height: 100%;
        padding: 14px 16px;
        background-color: var(--asg-surface);
        border: 1px solid var(--asg-border);
        border-radius: 10px;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        margin: 0;
    }

    .participant-card:hover:not(.is-locked):not(.is-quota-disabled) {
        border-color: var(--asg-border-strong);
        background-color: #F8FAFC;
    }

    /* State: Selected */
    .participant-card.is-selected {
        background-color: #F8FAFC;
        border-color: var(--asg-primary);
        box-shadow: 0 0 0 1px var(--asg-primary);
    }

    /* State: Locked (sudah mengisi feedback / punya dokumentasi) — tetap sangat terbaca */
    .participant-card.is-locked {
        background-color: #F8FAFC;
        border-color: var(--asg-border-strong);
        border-left: 3px solid var(--asg-text-secondary);
        box-shadow: none;
        cursor: default;
    }

    .participant-card.is-locked .asg-checkbox:checked:disabled {
        background-color: #475569;
        border-color: #475569;
        opacity: 1;
    }

    /* State: Quota reached for unselected card */
    .participant-card.is-quota-disabled {
        background-color: #F8FAFC;
        border-color: var(--asg-border);
        cursor: not-allowed;
    }

    .participant-card.is-quota-disabled .participant-name {
        color: #64748B;
    }

    .participant-card.is-quota-disabled .participant-email {
        color: #94A3B8;
    }

    .participant-content {
        min-width: 0;
        flex: 1;
    }

    .participant-name {
        display: block;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--asg-text-primary);
        line-height: 1.35;
        margin-bottom: 2px;
    }

    .participant-card.is-selected .participant-name {
        font-weight: 600;
    }

    .participant-email {
        display: block;
        font-size: 0.8125rem;
        font-weight: 400;
        color: var(--asg-text-secondary);
        line-height: 1.35;
        word-break: break-word;
    }

    .participant-lock-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 8px;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 500;
        line-height: 1.3;
        background-color: #F1F5F9;
        color: #334155;
        border: 1px solid var(--asg-border-strong);
    }

    .participant-lock-badge.is-feedback {
        background-color: var(--asg-info-bg);
        color: var(--asg-info);
        border-color: var(--asg-info-border);
    }

    /* Other Company Participants — Terintegrasi */
    .asg-collapsible-wrap {
        border: 1px solid var(--asg-border);
        border-radius: 10px;
        background-color: var(--asg-surface);
        overflow: hidden;
        margin-top: 24px;
    }

    .asg-collapsible-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 12px 16px;
        background-color: var(--asg-bg);
    }

    .asg-collapse-trigger {
        background: transparent;
        border: none;
        padding: 4px 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--asg-text-primary);
        cursor: pointer;
    }

    .asg-collapse-trigger:hover {
        color: var(--asg-primary-hover);
    }

    .asg-collapse-chevron {
        color: var(--asg-text-secondary);
        transition: transform 0.2s ease;
    }

    .asg-collapse-trigger[aria-expanded="true"] .asg-collapse-chevron {
        transform: rotate(180deg);
    }

    .asg-search-box {
        position: relative;
        width: 280px;
        max-width: 100%;
    }

    .asg-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--asg-text-secondary);
        pointer-events: none;
    }

    .asg-search-input {
        width: 100%;
        height: 36px;
        padding: 0 12px 0 34px;
        font-size: 0.8125rem;
        color: var(--asg-text-primary);
        background-color: var(--asg-surface);
        border: 1px solid var(--asg-border-strong);
        border-radius: 8px;
    }

    .asg-search-input:focus {
        border-color: var(--asg-primary);
        box-shadow: 0 0 0 2px rgba(30, 41, 59, 0.12);
        outline: none;
    }

    .asg-collapsible-body {
        padding: 16px;
        border-top: 1px solid var(--asg-border);
        background-color: var(--asg-surface);
    }

    .asg-empty-box {
        padding: 16px;
        border-radius: 8px;
        background-color: var(--asg-bg);
        border: 1px dashed var(--asg-border-strong);
        color: var(--asg-text-secondary);
        font-size: 0.8125rem;
    }

    /* Sticky Footer Actions */
    .asg-footer-actions {
        position: sticky;
        bottom: 0;
        z-index: 20;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 16px 24px;
        margin: 24px -24px -24px;
        background-color: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(6px);
        border-top: 1px solid var(--asg-border);
        border-radius: 0 0 12px 12px;
    }

    /* Alerts */
    .asg-alert {
        border-radius: 10px;
        padding: 12px 16px;
        font-size: 0.875rem;
        margin-bottom: 20px;
    }

    /* Modal Tambah Peserta Baru */
    .asg-modal-content {
        border: 1px solid var(--asg-border);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 16px 32px rgba(15, 23, 42, 0.16);
    }

    .asg-modal-header {
        background-color: var(--asg-surface);
        border-bottom: 1px solid var(--asg-border);
        padding: 16px 24px;
    }

    .asg-modal-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--asg-text-primary);
    }

    .asg-modal-footer {
        background-color: var(--asg-bg);
        border-top: 1px solid var(--asg-border);
        padding: 12px 24px;
    }

    .asg-modal-table thead th {
        background-color: var(--asg-bg);
        color: var(--asg-text-secondary);
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border-bottom: 1px solid var(--asg-border);
        padding: 10px 12px;
    }

    .asg-modal-table td {
        padding: 10px 12px;
        vertical-align: middle;
        border-color: var(--asg-border);
    }

    .asg-modal-table .form-control {
        height: 38px;
        border-radius: 8px;
        border-color: var(--asg-border-strong);
        font-size: 0.875rem;
    }

    .asg-btn-icon-danger {
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 8px;
        border: 1px solid var(--asg-danger-border);
        background-color: var(--asg-danger-bg);
        color: var(--asg-danger);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .asg-btn-icon-danger:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .asg-spinner {
        width: 14px;
        height: 14px;
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-top-color: #FFFFFF;
        border-radius: 999px;
        animation: asgSpin 0.6s linear infinite;
        display: inline-block;
    }

    @keyframes asgSpin {
        to { transform: rotate(360deg); }
    }

    @media (max-width: 767.98px) {
        .asg-container {
            padding: 0 16px;
        }
        .asg-header {
            padding: 16px;
        }
        .asg-body {
            padding: 16px;
        }
        .asg-meta-grid {
            grid-template-columns: 1fr;
            gap: 12px;
            padding: 14px 16px;
        }
        .asg-search-box {
            width: 100%;
        }
        .asg-footer-actions {
            margin: 20px -16px -16px;
            padding: 14px 16px;
        }
    }
</style>
@endpush

@section('content')
@php
    $idPerusahaan = $perusahaan ? $perusahaan->id : '';
    $maxPax = max(0, (int) $exam->pax);
    $namaMateri = $exam->rkm?->materi?->nama_materi
        ?? ($exam->materi?->nama_materi ?? (is_string($exam->getRawOriginal('materi')) ? $exam->getRawOriginal('materi') : '-'));
    $namaPerusahaan = $perusahaan?->nama_perusahaan
        ?? ($exam->rkm?->perusahaan?->nama_perusahaan ?? '-');
    $rkmPax = (int) ($exam->rkm?->pax ?? 0);
    $tglMulaiVal = old('tanggal_mulai', $exam->tanggal_mulai ? $exam->tanggal_mulai->format('Y-m-d') : '');
    $tglSelesaiVal = old('tanggal_selesai', $exam->tanggal_selesai ? $exam->tanggal_selesai->format('Y-m-d') : '');
    $pesertaTerdaftar = old('peserta_id') !== null
        ? array_map('intval', (array) old('peserta_id'))
        : $pesertaTerdaftar;
    $hasSelectedOtherCompany = $pesertaPerusahaanLain->contains(function ($p) use ($pesertaTerdaftar) {
        return in_array((int) $p->id, $pesertaTerdaftar, true);
    });
    $expandOtherCompany = $pesertaRkm->isEmpty() || $hasSelectedOtherCompany;
@endphp

<div class="asg-page">
    {{-- Modal Loading --}}
    <div class="modal fade" id="loadingModal" tabindex="-1" aria-labelledby="spinnerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="cube">
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_y"></div>
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_z"></div>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Peserta Baru --}}
    <div class="modal fade" id="tambahPesertaModal" tabindex="-1" aria-labelledby="tambahPesertaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content asg-modal-content">
                <div class="modal-header asg-modal-header">
                    <div>
                        <h5 class="modal-title asg-modal-title mb-0" id="tambahPesertaModalLabel">Tambah Peserta Baru</h5>
                        <p class="asg-helper mt-1">Peserta baru akan disimpan ke perusahaan terkait dan langsung tersedia di daftar.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="tambahPesertaError" class="alert alert-danger d-none asg-alert mb-3" role="alert"></div>
                    <form id="formTambahPeserta">
                        @csrf
                        <input type="hidden" name="id_perusahaan" value="{{ $idPerusahaan }}">
                        <div class="table-responsive">
                            <table class="table table-bordered asg-modal-table mb-3" id="tabelPesertaBaru">
                                <thead>
                                    <tr>
                                        <th>Nama Lengkap <span class="text-danger">*</span></th>
                                        <th style="width: 160px;">Jenis Kelamin <span class="text-danger">*</span></th>
                                        <th>Email <span class="text-danger">*</span></th>
                                        <th style="width: 180px;">No. HP <span class="text-danger">*</span></th>
                                        <th style="width: 64px;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><input type="text" name="peserta[0][nama]" class="form-control" placeholder="Nama lengkap" required></td>
                                        <td>
                                            <select name="peserta[0][jenis_kelamin]" class="form-control" required>
                                                <option value="">Pilih</option>
                                                <option value="L">Laki-laki</option>
                                                <option value="P">Perempuan</option>
                                            </select>
                                        </td>
                                        <td><input type="email" name="peserta[0][email]" class="form-control" placeholder="email@perusahaan.com" required></td>
                                        <td><input type="text" name="peserta[0][no_hp]" class="form-control" placeholder="08xxxxxxxxxx" required></td>
                                        <td class="text-center">
                                            <button type="button" class="asg-btn-icon-danger btn-hapus-baris" disabled aria-label="Hapus baris">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="asg-btn-secondary asg-btn-sm" id="btnTambahBaris">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                            <span>Tambah Baris</span>
                        </button>
                    </form>
                </div>
                <div class="modal-footer asg-modal-footer">
                    <button type="button" class="asg-btn-secondary asg-btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="asg-btn-primary asg-btn-sm" id="btnSimpanPeserta">Simpan &amp; Pilih</button>
                </div>
            </div>
        </div>
    </div>

    <div class="asg-container">
        <div class="asg-surface">
            {{-- Page Header --}}
            <div class="asg-header">
                <div>
                    <h1 class="asg-title">{{ __('Daftarkan Peserta Exam') }}</h1>
                    <p class="asg-subtitle">Pilih peserta yang mengikuti sesi exam dan atur rentang jadwal pelaksanaan bila diperlukan.</p>
                </div>
                <span id="kuotaCounterBadge" class="asg-quota-badge">
                    <span class="asg-quota-dot"></span>
                    <span>Terpilih: <span id="selectedCount">{{ count($pesertaTerdaftar) }}</span> / {{ $maxPax }} Pax</span>
                </span>
            </div>

            <div class="asg-body">
                {{-- Exam Information (Terstruktur) --}}
                <div class="asg-meta-grid">
                    <div class="asg-meta-item">
                        <div class="asg-meta-label">Materi</div>
                        <div class="asg-meta-value">{{ $namaMateri }}</div>
                    </div>
                    <div class="asg-meta-item">
                        <div class="asg-meta-label">Perusahaan</div>
                        <div class="asg-meta-value">{{ $namaPerusahaan }}</div>
                    </div>
                    <div class="asg-meta-item">
                        <div class="asg-meta-label">Kode Exam</div>
                        <div class="asg-meta-value d-flex align-items-center flex-wrap gap-2">
                            <span>{{ $exam->kode_exam ?: '-' }}</span>
                            @if ($rkmPax > 0 && $rkmPax !== $maxPax)
                                <span class="asg-subtle-pill asg-pill-info">RKM {{ $rkmPax }} pax &rarr; Exam {{ $maxPax }} pax</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show asg-alert" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show asg-alert" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form action="{{ route('daftar-peserta-exam.store') }}" method="POST" id="formAssignPeserta" novalidate>
                    @csrf
                    <input type="hidden" name="id_exam" value="{{ $exam->id }}">

                    {{-- Schedule Section --}}
                    <div class="asg-section-card">
                        <div class="asg-section-header">
                            <h2 class="asg-section-title">
                                {{-- Lucide: calendar --}}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                                <span>Jadwal Pelaksanaan Exam (untuk Feedback Exam INIXLATTE)</span>
                            </h2>
                            @if (!$tglMulaiVal || !$tglSelesaiVal)
                                <span class="asg-subtle-pill asg-pill-warning">Belum diset</span>
                            @endif
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="tanggal_mulai" class="asg-label">Tanggal Mulai Exam</label>
                                <input type="date" class="form-control asg-input" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tglMulaiVal }}">
                                <div id="assignErrorTanggalMulai" class="asg-field-error"></div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="tanggal_selesai" class="asg-label">Tanggal Selesai Exam</label>
                                <input type="date" class="form-control asg-input" id="tanggal_selesai" name="tanggal_selesai" value="{{ $tglSelesaiVal }}">
                                <div id="assignErrorTanggalSelesai" class="asg-field-error"></div>
                            </div>
                        </div>
                        <p class="asg-helper mt-2">
                            Rentang tanggal ini menentukan periode aktif pengisian Feedback Exam peserta di INIXLATTE.
                        </p>
                    </div>

                    {{-- Participant Selection Controls --}}
                    <div class="asg-selection-toolbar">
                        <div class="asg-select-all-wrap">
                            <input class="form-check-input asg-checkbox" type="checkbox" id="selectAll">
                            <div>
                                <label class="asg-select-all-label" for="selectAll">
                                    {{ __('Pilih Semua Peserta Kelas RKM') }}
                                </label>
                                <p class="asg-helper" id="kuotaHelpText">
                                    Maksimal {{ $maxPax }} peserta sesuai kuota exam. Email peserta digunakan untuk verifikasi Feedback Exam di INIXLATTE.
                                </p>
                            </div>
                        </div>
                        <button type="button" class="asg-btn-secondary asg-btn-sm" data-bs-toggle="modal" data-bs-target="#tambahPesertaModal">
                            {{-- Lucide: user-plus --}}
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                            <span>Tambah Peserta Baru</span>
                        </button>
                    </div>

                    {{-- Bagian 1: Peserta Terdaftar di Kelas RKM Ini --}}
                    <div class="asg-group-heading">
                        {{-- Lucide: users --}}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Peserta Terdaftar di Kelas RKM Ini</span>
                        <span class="asg-subtle-pill asg-pill-neutral">{{ $pesertaRkm->count() }}</span>
                    </div>

                    <div class="row g-3" id="containerPesertaRkm">
                        @forelse ($pesertaRkm as $peserta)
                            @php
                                $isChecked = in_array((int) $peserta->id, $pesertaTerdaftar, true);
                                $lockReason = $pesertaTerkunci[(int) $peserta->id] ?? null;
                                $isFeedbackLock = $lockReason && str_contains(strtolower($lockReason), 'feedback');
                            @endphp
                            <div class="col-12 col-md-6 col-lg-4 peserta-item" data-search="{{ strtolower($peserta->nama . ' ' . $peserta->email) }}">
                                @if ($lockReason)
                                    <input type="hidden" name="peserta_id[]" value="{{ $peserta->id }}">
                                @endif
                                <label class="participant-card {{ $lockReason ? 'is-locked' : ($isChecked ? 'is-selected' : '') }}" for="peserta_{{ $peserta->id }}" title="{{ $lockReason ? 'Tidak dapat diubah: ' . $lockReason : '' }}">
                                    <input
                                        class="form-check-input asg-checkbox peserta-checkbox peserta-rkm-checkbox"
                                        type="checkbox"
                                        name="{{ $lockReason ? '' : 'peserta_id[]' }}"
                                        value="{{ $peserta->id }}"
                                        id="peserta_{{ $peserta->id }}"
                                        {{ $isChecked ? 'checked' : '' }}
                                        {{ $lockReason ? 'disabled data-locked=1' : '' }}
                                    >
                                    <span class="participant-content">
                                        <span class="participant-name">{{ $peserta->nama }}</span>
                                        <span class="participant-email">{{ $peserta->email ?: 'Email belum diisi' }}</span>
                                        @if ($lockReason)
                                            <span class="participant-lock-badge {{ $isFeedbackLock ? 'is-feedback' : '' }}">
                                                {{-- Lucide: lock --}}
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                <span>{{ $lockReason }}</span>
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            </div>
                        @empty
                            <div class="col-12" id="emptyRkmContainer">
                                <div class="asg-empty-box">
                                    Belum ada peserta yang terdaftar di kelas RKM ini (misalnya untuk kelas <strong>Exam Only</strong>). Pilih dari daftar peserta perusahaan di bawah atau tambah peserta baru.
                                </div>
                            </div>
                        @endforelse
                    </div>

                    {{-- Bagian 2: Peserta Lain dari Perusahaan (Terintegrasi, Collapsible + Search) --}}
                    <div class="asg-collapsible-wrap">
                        <div class="asg-collapsible-bar">
                            <button
                                class="asg-collapse-trigger"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapsePesertaPerusahaan"
                                aria-expanded="{{ $expandOtherCompany ? 'true' : 'false' }}"
                                aria-controls="collapsePesertaPerusahaan"
                            >
                                {{-- Lucide: building-2 --}}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
                                <span>Peserta Lain dari Perusahaan</span>
                                <span class="asg-subtle-pill asg-pill-neutral" id="otherCompanyCount">{{ $pesertaPerusahaanLain->count() }}</span>
                                {{-- Lucide: chevron-down --}}
                                <svg class="asg-collapse-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </button>

                            <div class="asg-search-box">
                                {{-- Lucide: search --}}
                                <svg class="asg-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                <input type="text" id="searchPesertaPerusahaan" class="asg-search-input" placeholder="Cari nama atau email peserta...">
                            </div>
                        </div>

                        <div class="collapse {{ $expandOtherCompany ? 'show' : '' }}" id="collapsePesertaPerusahaan">
                            <div class="asg-collapsible-body">
                                <div class="row g-3" id="containerPeserta">
                                    @forelse ($pesertaPerusahaanLain as $peserta)
                                        @php
                                            $isChecked = in_array((int) $peserta->id, $pesertaTerdaftar, true);
                                            $lockReason = $pesertaTerkunci[(int) $peserta->id] ?? null;
                                            $isFeedbackLock = $lockReason && str_contains(strtolower($lockReason), 'feedback');
                                        @endphp
                                        <div class="col-12 col-md-6 col-lg-4 peserta-item peserta-perusahaan-item" data-search="{{ strtolower($peserta->nama . ' ' . $peserta->email) }}">
                                            @if ($lockReason)
                                                <input type="hidden" name="peserta_id[]" value="{{ $peserta->id }}">
                                            @endif
                                            <label class="participant-card {{ $lockReason ? 'is-locked' : ($isChecked ? 'is-selected' : '') }}" for="peserta_{{ $peserta->id }}" title="{{ $lockReason ? 'Tidak dapat diubah: ' . $lockReason : '' }}">
                                                <input
                                                    class="form-check-input asg-checkbox peserta-checkbox"
                                                    type="checkbox"
                                                    name="{{ $lockReason ? '' : 'peserta_id[]' }}"
                                                    value="{{ $peserta->id }}"
                                                    id="peserta_{{ $peserta->id }}"
                                                    {{ $isChecked ? 'checked' : '' }}
                                                    {{ $lockReason ? 'disabled data-locked=1' : '' }}
                                                >
                                                <span class="participant-content">
                                                    <span class="participant-name">{{ $peserta->nama }}</span>
                                                    <span class="participant-email">{{ $peserta->email ?: 'Email belum diisi' }}</span>
                                                    @if ($lockReason)
                                                        <span class="participant-lock-badge {{ $isFeedbackLock ? 'is-feedback' : '' }}">
                                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                            <span>{{ $lockReason }}</span>
                                                        </span>
                                                    @endif
                                                </span>
                                            </label>
                                        </div>
                                    @empty
                                        <div class="col-12" id="emptyStateContainer">
                                            <div class="asg-empty-box">
                                                Tidak ada peserta lain pada perusahaan ini. Gunakan tombol <strong>Tambah Peserta Baru</strong> jika diperlukan.
                                            </div>
                                        </div>
                                    @endforelse
                                </div>
                                <div id="searchNoResultBox" class="asg-empty-box d-none mt-2">
                                    Tidak ditemukan peserta yang cocok dengan kata kunci pencarian.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Sticky Footer Actions --}}
                    <div class="asg-footer-actions">
                        <span class="asg-helper d-none d-sm-inline">
                            Periksa kembali daftar peserta terpilih sebelum menyimpan perubahan.
                        </span>
                        <div class="d-flex align-items-center gap-2 ms-auto">
                            <a href="{{ route('exam.operasional') }}" class="asg-btn-secondary">
                                {{-- Lucide: arrow-left --}}
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                                <span>{{ __('Kembali') }}</span>
                            </a>
                            <button type="submit" class="asg-btn-primary" id="btnSubmitAssignPeserta">
                                {{-- Lucide: save --}}
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/></svg>
                                <span>{{ __('Simpan Peserta Exam') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const maxPax = {{ $maxPax }};
    const selectAllCheckbox = document.getElementById('selectAll');
    const selectedCountEl = document.getElementById('selectedCount');
    const kuotaBadgeEl = document.getElementById('kuotaCounterBadge');
    const searchInput = document.getElementById('searchPesertaPerusahaan');
    const searchNoResultBox = document.getElementById('searchNoResultBox');
    const otherCompanyCountEl = document.getElementById('otherCompanyCount');
    const formAssign = document.getElementById('formAssignPeserta');
    const tglMulaiInput = document.getElementById('tanggal_mulai');
    const tglSelesaiInput = document.getElementById('tanggal_selesai');
    const errMulaiEl = document.getElementById('assignErrorTanggalMulai');
    const errSelesaiEl = document.getElementById('assignErrorTanggalSelesai');
    const btnSubmitAssign = document.getElementById('btnSubmitAssignPeserta');

    const ICON_TRASH = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>';

    function isValidDateString(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
        const parts = value.split('-').map(Number);
        const date = new Date(parts[0], parts[1] - 1, parts[2]);
        return date.getFullYear() === parts[0] && (date.getMonth() + 1) === parts[1] && date.getDate() === parts[2];
    }

    function setFieldError(inputEl, errorEl, message) {
        if (!inputEl || !errorEl) return;
        if (message) {
            inputEl.classList.add('is-invalid');
            errorEl.textContent = message;
            errorEl.classList.add('is-visible');
        } else {
            inputEl.classList.remove('is-invalid');
            errorEl.textContent = '';
            errorEl.classList.remove('is-visible');
        }
    }

    function validateScheduleFields() {
        const mulai = (tglMulaiInput.value || '').trim();
        const selesai = (tglSelesaiInput.value || '').trim();
        const mulaiBad = !!(tglMulaiInput.validity && tglMulaiInput.validity.badInput);
        const selesaiBad = !!(tglSelesaiInput.validity && tglSelesaiInput.validity.badInput);

        setFieldError(tglMulaiInput, errMulaiEl, '');
        setFieldError(tglSelesaiInput, errSelesaiEl, '');

        if (!mulaiBad && !selesaiBad && mulai === '' && selesai === '') {
            return true;
        }

        let valid = true;
        if (mulaiBad) {
            setFieldError(tglMulaiInput, errMulaiEl, 'Format tanggal mulai tidak valid.');
            valid = false;
        } else if (mulai === '') {
            setFieldError(tglMulaiInput, errMulaiEl, 'Tanggal mulai exam wajib diisi jika tanggal selesai diisi.');
            valid = false;
        } else if (!isValidDateString(mulai)) {
            setFieldError(tglMulaiInput, errMulaiEl, 'Format tanggal mulai tidak valid.');
            valid = false;
        }

        if (selesaiBad) {
            setFieldError(tglSelesaiInput, errSelesaiEl, 'Format tanggal selesai tidak valid.');
            valid = false;
        } else if (selesai === '') {
            setFieldError(tglSelesaiInput, errSelesaiEl, 'Tanggal selesai exam wajib diisi jika tanggal mulai diisi.');
            valid = false;
        } else if (!isValidDateString(selesai)) {
            setFieldError(tglSelesaiInput, errSelesaiEl, 'Format tanggal selesai tidak valid.');
            valid = false;
        } else if (!mulaiBad && mulai !== '' && isValidDateString(mulai) && selesai < mulai) {
            setFieldError(tglSelesaiInput, errSelesaiEl, 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
            valid = false;
        }

        return valid;
    }

    if (tglMulaiInput && tglSelesaiInput) {
        const syncAndValidateSchedule = function() {
            tglSelesaiInput.min = tglMulaiInput.value || '';
            validateScheduleFields();
        };
        tglMulaiInput.addEventListener('change', syncAndValidateSchedule);
        tglMulaiInput.addEventListener('input', syncAndValidateSchedule);
        tglSelesaiInput.addEventListener('change', validateScheduleFields);
        tglSelesaiInput.addEventListener('input', validateScheduleFields);
        if (tglMulaiInput.value) {
            tglSelesaiInput.min = tglMulaiInput.value;
        }
    }

    if (formAssign) {
        formAssign.addEventListener('submit', function(e) {
            if (!validateScheduleFields()) {
                e.preventDefault();
                return;
            }
            if (btnSubmitAssign) {
                btnSubmitAssign.disabled = true;
                btnSubmitAssign.innerHTML = '<span class="asg-spinner"></span><span>Menyimpan...</span>';
            }
        });
    }

    function getAllCheckboxes() {
        return Array.from(document.querySelectorAll('.peserta-checkbox'));
    }

    function getRkmCheckboxes() {
        return Array.from(document.querySelectorAll('.peserta-rkm-checkbox'));
    }

    function updateQuotaUI() {
        const allBoxes = getAllCheckboxes();
        const checkedBoxes = allBoxes.filter(cb => cb.checked);
        const checkedCount = checkedBoxes.length;

        selectedCountEl.textContent = checkedCount;
        kuotaBadgeEl.classList.remove('is-full', 'is-over');
        if (checkedCount > maxPax) {
            kuotaBadgeEl.classList.add('is-over');
        } else if (checkedCount === maxPax && maxPax > 0) {
            kuotaBadgeEl.classList.add('is-full');
        }

        const reachedLimit = checkedCount >= maxPax;
        allBoxes.forEach(cb => {
            const card = cb.closest('.participant-card');
            if (cb.dataset.locked === '1') {
                cb.disabled = true;
                if (card) {
                    card.classList.add('is-locked');
                    card.classList.remove('is-selected', 'is-quota-disabled');
                }
                return;
            }

            const shouldDisable = reachedLimit && !cb.checked;
            cb.disabled = shouldDisable;

            if (card) {
                card.classList.toggle('is-selected', cb.checked);
                card.classList.toggle('is-quota-disabled', shouldDisable);
            }
        });

        const rkmBoxes = getRkmCheckboxes();
        const otherCheckedCount = allBoxes.filter(cb => !cb.classList.contains('peserta-rkm-checkbox') && cb.checked).length;
        const allRkmChecked = rkmBoxes.length > 0 && rkmBoxes.every(cb => cb.checked);
        const someRkmChecked = rkmBoxes.some(cb => cb.checked);
        const allRkmLocked = rkmBoxes.length > 0 && rkmBoxes.every(cb => cb.dataset.locked === '1');

        if (rkmBoxes.length === 0 || allRkmLocked || (!allRkmChecked && (otherCheckedCount + rkmBoxes.length) > maxPax)) {
            selectAllCheckbox.checked = allRkmChecked;
            selectAllCheckbox.indeterminate = someRkmChecked && !allRkmChecked;
            selectAllCheckbox.disabled = true;
        } else {
            selectAllCheckbox.disabled = false;
            selectAllCheckbox.checked = allRkmChecked;
            selectAllCheckbox.indeterminate = someRkmChecked && !allRkmChecked;
        }
    }

    function attachCheckboxEvents() {
        getAllCheckboxes().forEach(checkbox => {
            checkbox.removeEventListener('change', updateQuotaUI);
            checkbox.addEventListener('change', updateQuotaUI);
        });
    }

    function showOtherCompanyCollapse() {
        const collapseEl = document.getElementById('collapsePesertaPerusahaan');
        if (collapseEl && !collapseEl.classList.contains('show')) {
            const inst = bootstrap.Collapse.getInstance(collapseEl) || new bootstrap.Collapse(collapseEl, { toggle: false });
            inst.show();
        }
    }

    selectAllCheckbox.addEventListener('change', function() {
        const rkmBoxes = getRkmCheckboxes();
        const otherCheckedCount = getAllCheckboxes().filter(cb => !cb.classList.contains('peserta-rkm-checkbox') && cb.checked).length;
        if (this.checked && (otherCheckedCount + rkmBoxes.length) > maxPax) {
            this.checked = false;
            return;
        }
        rkmBoxes.forEach(checkbox => {
            if (checkbox.dataset.locked === '1') return;
            checkbox.checked = this.checked;
        });
        updateQuotaUI();
    });

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const keyword = this.value.trim().toLowerCase();
            if (keyword.length > 0) {
                showOtherCompanyCollapse();
            }

            const items = document.querySelectorAll('.peserta-perusahaan-item');
            let visibleCount = 0;
            items.forEach(item => {
                const hay = item.dataset.search || '';
                const matched = hay.includes(keyword);
                item.style.display = matched ? '' : 'none';
                if (matched) visibleCount++;
            });

            if (searchNoResultBox) {
                searchNoResultBox.classList.toggle('d-none', !(keyword.length > 0 && items.length > 0 && visibleCount === 0));
            }
        });
    }

    attachCheckboxEvents();
    updateQuotaUI();

    let barisIndex = 1;

    $('#btnTambahBaris').click(function() {
        let newRow = `
            <tr>
                <td><input type="text" name="peserta[${barisIndex}][nama]" class="form-control" placeholder="Nama lengkap" required></td>
                <td>
                    <select name="peserta[${barisIndex}][jenis_kelamin]" class="form-control" required>
                        <option value="">Pilih</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </td>
                <td><input type="email" name="peserta[${barisIndex}][email]" class="form-control" placeholder="email@perusahaan.com" required></td>
                <td><input type="text" name="peserta[${barisIndex}][no_hp]" class="form-control" placeholder="08xxxxxxxxxx" required></td>
                <td class="text-center"><button type="button" class="asg-btn-icon-danger btn-hapus-baris" aria-label="Hapus baris">${ICON_TRASH}</button></td>
            </tr>
        `;
        $('#tabelPesertaBaru tbody').append(newRow);
        barisIndex++;
    });

    $(document).on('click', '.btn-hapus-baris', function() {
        $(this).closest('tr').remove();
    });

    $('#tambahPesertaModal').on('show.bs.modal', function() {
        $('#tambahPesertaError').addClass('d-none').text('');
    });

    $('#btnSimpanPeserta').click(function() {
        let form = $('#formTambahPeserta');
        $('#tambahPesertaError').addClass('d-none').text('');

        if (!form[0].checkValidity()) {
            form[0].reportValidity();
            return;
        }

        let formData = form.serialize();
        let $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
            url: "{{ route('daftar-peserta-exam.storeAjax') }}",
            type: "POST",
            data: formData,
            beforeSend: function() {
                $('#loadingModal').modal('show');
                $('#tambahPesertaModal').modal('hide');
            },
            success: function(response) {
                if (response.success && Array.isArray(response.data)) {
                    $('#emptyStateContainer').remove();
                    showOtherCompanyCollapse();

                    response.data.forEach(function(peserta) {
                        const checkedNow = getAllCheckboxes().filter(cb => cb.checked).length;
                        const canAutoCheck = checkedNow < maxPax;
                        const searchVal = ((peserta.nama || '') + ' ' + (peserta.email || '')).toLowerCase();

                        const col = $('<div></div>')
                            .addClass('col-12 col-md-6 col-lg-4 peserta-item peserta-perusahaan-item')
                            .attr('data-search', searchVal);

                        const card = $('<label></label>')
                            .addClass('participant-card')
                            .attr('for', 'peserta_' + peserta.id);

                        const input = $('<input>')
                            .addClass('form-check-input asg-checkbox peserta-checkbox')
                            .attr({
                                type: 'checkbox',
                                name: 'peserta_id[]',
                                value: peserta.id,
                                id: 'peserta_' + peserta.id
                            })
                            .prop('checked', canAutoCheck);

                        const content = $('<span></span>').addClass('participant-content');
                        content.append($('<span></span>').addClass('participant-name').text(peserta.nama || '-'));
                        content.append($('<span></span>').addClass('participant-email').text(peserta.email || 'Email belum diisi'));

                        card.append(input, content);
                        col.append(card);
                        $('#containerPeserta').append(col);
                    });

                    if (otherCompanyCountEl) {
                        otherCompanyCountEl.textContent = document.querySelectorAll('.peserta-perusahaan-item').length;
                    }

                    form[0].reset();
                    $('#tabelPesertaBaru tbody tr:not(:first)').remove();
                    barisIndex = 1;

                    attachCheckboxEvents();
                    updateQuotaUI();
                }
            },
            error: function(xhr) {
                const res = xhr.responseJSON;
                let msg = (res && res.message) ? res.message : 'Terjadi kesalahan pada server. Pastikan format email unik dan data benar.';
                if (res && res.errors) {
                    const firstKey = Object.keys(res.errors)[0];
                    if (firstKey && res.errors[firstKey][0]) {
                        msg = res.errors[firstKey][0];
                    }
                }
                $('#tambahPesertaModal').modal('show');
                $('#tambahPesertaError').removeClass('d-none').text(msg);
            },
            complete: function() {
                $btn.prop('disabled', false);
                setTimeout(() => {
                    $('#loadingModal').modal('hide');
                }, 400);
            }
        });
    });
});
</script>
@endsection
