@extends('layouts_office.app')

@section('office_contents')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.css">
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        .table>:not(caption)>*>* {
            border-bottom-width: 0 !important;
        }

        .table th {
            background: #f8fafc;
            font-weight: 600;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .stock-card {
            border-radius: 14px;
            background: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 20px;
            max-width: 100%;
            overflow: hidden;
        }

        .table-responsive {
            overflow-x: auto;
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .tab-content,
        .tab-pane {
            min-width: 0;
        }

        .editable {
            cursor: pointer;
            min-width: 120px;
            -webkit-user-select: text;
            user-select: text;
            -webkit-tap-highlight-color: rgba(13, 110, 253, 0.1);
            outline: none;
            padding: 4px 8px;
            border-radius: 6px;
            transition: all 0.15s ease;
            font-size: 16px !important;
            min-height: 24px;
            line-height: 1.4;
        }

        .editable:hover {
            background: #f8fafc;
        }

        .editable:empty:before {
            content: attr(data-placeholder);
            color: #94a3b8;
        }

        .editable:focus {
            background: #e7f1ff !important;
            box-shadow: 0 0 0 2px #0d6efd;
            outline: none;
        }

        .editable.saving {
            background: #fff3cd !important;
            box-shadow: 0 0 0 2px #ffc107;
        }

        .editable.saved {
            background: #d1e7dd !important;
            box-shadow: 0 0 0 2px #198754;
        }

        .editable[data-field="stock_masuk"] {
            font-variant-numeric: tabular-nums;
            text-align: right;
        }

        .editable.notes-cell {
            min-width: 300px;
            max-width: 300px;
            white-space: normal;
        }

        .dataTables_filter input {
            border-radius: 8px !important;
            padding: 5px 10px !important;
        }

        .dataTables_length select {
            border-radius: 8px !important;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #0d6efd;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            min-width: 300px;
        }

        .bukti-thumb {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            cursor: zoom-in;
        }

        .bukti-thumb:hover {
            opacity: .85;
        }

        .bukti-preview-row {
            width: 96px;
            height: 96px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            display: block;
            cursor: zoom-in;
        }

        .panduan-singkat {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14px;
            color: #475569;
        }

        .screening-box {
            border: 1px dashed #0d6efd;
            background: #f4f8ff;
            border-radius: 12px;
            padding: 14px 16px;
        }

        .screening-box .angka {
            font-size: 22px;
            font-weight: 700;
            line-height: 1.1;
        }

        .screening-box .label {
            font-size: 13px;
            color: #64748b;
        }

        #tableKeluar tr.table-active td {
            background: #eef5ff;
        }

        #tableKeluar tbody tr {
            cursor: pointer;
        }

        #myTab {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            white-space: nowrap;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        #myTab::-webkit-scrollbar {
            display: none;
        }

        #myTab .nav-item {
            flex: 0 0 auto;
        }

        .lightbox-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, .85);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 11000;
            padding: 16px;
        }

        .lightbox-overlay.show {
            display: flex;
        }

        .lightbox-box {
            max-width: min(92vw, 1000px);
            max-height: 92vh;
            text-align: center;
        }

        .lightbox-box img {
            max-width: 100%;
            max-height: 78vh;
            border-radius: 10px;
            background: #fff;
        }

        .lightbox-caption {
            color: #fff;
            margin-top: 10px;
            font-weight: 600;
        }

        .m-card {
            display: none;
        }

        .db-foto {
            width: 100%;
            max-height: 220px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #d5dde8;
            cursor: zoom-in;
            display: block;
        }

        .db-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 16px;
        }

        .db-stat {
            background: #f1f5f9;
            border: 1px solid #d5dde8;
            border-radius: 12px;
            padding: 10px 4px;
            text-align: center;
        }

        .db-stat .lbl {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
        }

        .db-stat .num {
            font-size: 22px;
            font-weight: 700;
            line-height: 1.2;
            color: #0f172a;
        }

        .db-stat.sisa {
            background: #eef2ff;
            border-color: #c7d2fe;
        }

        .db-stat.sisa .num {
            color: #4338ca;
        }

        .db-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding: 10px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 15px;
        }

        .db-row:last-child {
            border-bottom: 0;
        }

        .db-row .k {
            flex: 0 0 38%;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
        }

        .db-row .v {
            flex: 1;
            text-align: right;
            color: #0f172a;
            word-break: break-word;
        }

        .db-masuk {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            margin-top: 16px;
        }

        .db-masuk label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }

        .db-foot>.btn {
            flex: 1 1 auto;
        }

        @media (max-width: 767.98px) {
            .stock-card {
                padding: 10px;
                border-radius: 12px;
                overflow: visible;
            }

            .stock-card.cards-m {
                padding: 8px;
                background: #eef2f7 !important;
                border: 1px solid #d5dde8;
                box-shadow: none;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                opacity: 1 !important;
            }

            .table-responsive {
                overflow: visible;
            }

            #myTab .nav-link {
                padding: 10px 14px;
                font-size: 14px;
            }

            .filter-bar>*,
            .filter-bar>div>* {
                flex: 1 1 100%;
            }

            .filter-bar .dropdown {
                width: 100%;
            }

            .filter-bar .btn,
            .filter-bar .form-select,
            .filter-bar .form-control {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                min-height: 44px;
            }

            .toast-notification {
                left: 10px;
                right: 10px;
                top: 10px;
                min-width: 0;
            }

            .dt-container .dt-layout-row,
            .dt-container .row {
                flex-direction: column;
                align-items: stretch;
                gap: .5rem;
            }

            .dt-container .dt-layout-cell,
            .dt-container .dt-search,
            .dt-container .dt-length,
            .dt-container .dt-info,
            .dt-container .dt-paging {
                text-align: left !important;
                width: 100%;
            }

            .dt-container .dt-search input {
                width: 100% !important;
                margin-left: 0 !important;
                min-height: 44px;
                background: #fff;
            }

            .dt-container .dt-length select {
                min-height: 40px;
                background-color: #fff;
            }

            .dt-container .dt-length,
            .dt-container .dt-search,
            .dt-container .dt-info {
                color: #334155;
                font-size: 14px;
            }

            .dt-container .pagination {
                flex-wrap: wrap;
                justify-content: flex-start;
            }

            .modal-dialog {
                margin: .5rem;
            }

            .form-control,
            .form-select {
                font-size: 16px;
                min-height: 44px;
            }

            .btn {
                min-height: 42px;
            }

            .no-num {
                display: none;
            }

            .table-card,
            .table-card tbody {
                display: block;
                width: 100%;
                background: transparent !important;
                --bs-table-bg: transparent;
                --bs-table-hover-bg: transparent;
                --bs-table-accent-bg: transparent;
            }

            .table-card thead {
                display: none;
            }

            .table-card tbody tr {
                display: block;
                background: #ffffff !important;
                border: 1px solid #d5dde8 !important;
                border-radius: 14px;
                margin-bottom: 10px;
                padding: 0;
                opacity: 1 !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                filter: none !important;
                box-shadow: 0 1px 4px rgba(15, 23, 42, .08) !important;
            }

            .table.table-card>tbody>tr>td {
                display: none;
            }

            .table.table-card>tbody>tr>td:first-child {
                display: block;
                padding: 0 !important;
                border: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
            }

            .table.table-card>tbody>tr>td.dt-empty {
                display: block;
                text-align: center;
                padding: 18px !important;
                color: #64748b;
            }

            .m-card {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px;
                cursor: pointer;
                color: #0f172a;
                -webkit-tap-highlight-color: rgba(13, 110, 253, .08);
            }

            .m-card:active {
                background: #f1f5f9;
                border-radius: 14px;
            }

            .m-thumb {
                flex: 0 0 58px;
                width: 58px;
                height: 58px;
                border-radius: 10px;
                overflow: hidden;
                background: #eef2f7;
                border: 1px solid #d5dde8;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #94a3b8;
                font-size: 22px;
            }

            .m-thumb img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .m-main {
                flex: 1;
                min-width: 0;
            }

            .m-name {
                font-weight: 700;
                font-size: 16px;
                line-height: 1.25;
                word-break: break-word;
            }

            .m-sub {
                font-size: 12px;
                color: #64748b;
                margin-top: 2px;
                word-break: break-word;
            }

            .m-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-top: 8px;
            }

            .m-pill {
                display: inline-block;
                padding: 3px 10px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                border: 1px solid;
                white-space: nowrap;
            }

            .pill-ok {
                background: #ecfdf3;
                color: #067647;
                border-color: #abefc6;
            }

            .pill-low {
                background: #fffaeb;
                color: #b54708;
                border-color: #fedf89;
            }

            .pill-out {
                background: #fef3f2;
                color: #b42318;
                border-color: #fecdca;
            }

            .pill-blue {
                background: #eff8ff;
                color: #175cd3;
                border-color: #b2ddff;
            }

            .m-meta {
                font-size: 12px;
                color: #64748b;
                text-align: right;
            }

            .m-tags {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 8px;
            }

            .m-tag {
                background: #f1f5f9;
                color: #475569;
                border-radius: 6px;
                padding: 2px 8px;
                font-size: 12px;
            }

            .m-chev {
                flex: 0 0 auto;
                color: #94a3b8;
                font-size: 13px;
            }

            .table-stack,
            .table-stack tbody {
                display: block;
                width: 100%;
                background: transparent !important;
                --bs-table-bg: transparent;
                --bs-table-hover-bg: transparent;
                --bs-table-accent-bg: transparent;
            }

            .table-stack thead {
                display: none;
            }

            .table-stack tbody tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
                border: 1px solid #c7d2e0 !important;
                border-radius: 14px;
                margin-bottom: 12px;
                padding: 14px;
                background: #ffffff !important;
                opacity: 1 !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                filter: none !important;
                box-shadow: 0 2px 8px rgba(15, 23, 42, .10) !important;
                color: #0f172a;
            }

            .table.table-stack>tbody>tr>td {
                display: block;
                min-width: 0;
                padding: 0 !important;
                border: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
                text-align: left;
                font-size: 15px;
                color: #0f172a !important;
                word-break: break-word;
            }

            .table-stack td::before {
                content: attr(data-label);
                display: block;
                font-size: 11px;
                font-weight: 700;
                color: #475569;
                text-transform: uppercase;
                letter-spacing: .03em;
                margin-bottom: 4px;
            }

            .table-stack td[data-label=""]::before {
                display: none;
            }

            .table.table-stack>tbody>tr>td.no-cell {
                display: none;
            }

            .table.table-stack>tbody>tr>td.full {
                grid-column: 1 / -1;
            }

            .table.table-stack>tbody>tr>td.item-head {
                grid-column: 1 / -1;
                font-size: 17px;
                font-weight: 700;
                line-height: 1.3;
            }

            .table.table-stack>tbody>tr>td.aksi-cell {
                grid-column: 1 / -1;
                display: flex;
                gap: 8px;
            }

            .table.table-stack>tbody>tr>td.aksi-cell .btn {
                flex: 1;
            }

            .table-stack input.qty-input,
            .table-stack input.notes-input,
            .table-stack input.bukti-input {
                width: 100%;
                background: #fff;
                border-color: #b6c2d2;
            }

            .table-stack input.qty-input {
                font-size: 20px;
                font-weight: 700;
                text-align: center;
            }

            .table-stack .badge.bg-light {
                background: #e2e8f0 !important;
                color: #0f172a !important;
                border: 1px solid #cbd5e1 !important;
            }

            .bukti-preview-row {
                width: 100%;
                max-width: 220px;
                height: 160px;
            }

            .bukti-thumb {
                width: 64px;
                height: 64px;
            }

            #tableKeluar th,
            #tableKeluar td {
                padding: 12px 8px;
            }

            #tableKeluar .chk-keluar {
                width: 1.5em;
                height: 1.5em;
            }

            .sticky-bar-m {
                position: sticky;
                bottom: 0;
                background: #fff;
                padding: 10px 0;
                z-index: 5;
                border-top: 1px solid #e2e8f0;
                margin-top: 12px !important;
            }

            .sticky-bar-m>div {
                width: 100%;
            }

            .sticky-bar-m #infoPilih {
                width: 100%;
            }

            .sticky-bar-m .btn {
                flex: 1;
                min-height: 46px;
            }

            .screening-box .angka {
                font-size: 18px;
            }
        }
    </style>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Stock Barang</h4>
            <small class="text-muted">
                {{ now()->translatedFormat('l, d F Y') }}
            </small>
        </div>
    </div>
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#home" type="button"
                role="tab" aria-controls="home" aria-selected="true">Daftar Stock</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button"
                role="tab" aria-controls="profile" aria-selected="false">Catatan Perubahan</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="keluar-tab" data-bs-toggle="tab" data-bs-target="#keluar" type="button"
                role="tab" aria-controls="keluar" aria-selected="false">Ambil Barang</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="semuakeluar-tab" data-bs-toggle="tab" data-bs-target="#semuakeluar" type="button"
                role="tab" aria-controls="semuakeluar" aria-selected="false">Riwayat Pengambilan</button>
        </li>
    </ul>
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active" id="home" role="tabpanel" aria-labelledby="home-tab">
            <div class="filter-bar d-flex gap-2 mb-2 mt-3 flex-wrap align-items-center">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahBarang">
                    <i class="fas fa-plus"></i> Tambah Barang
                </button>
                <a href="{{ route('office.stockOpname.exportExcel') }}" class="btn btn-success">
                    <i class="fas fa-file-excel"></i>
                    Export Excel
                </a>
                <a href="{{ route('office.stockOpname.exportPdf') }}" class="btn btn-danger">
                    <i class="fas fa-file-pdf"></i>
                    Export PDF
                </a>
                <select id="filterStock" class="form-select ms-md-auto" style="width:auto;min-width:200px"></select>
            </div>
            <div class="panduan-singkat mb-3">
                <span class="d-none d-md-inline">
                    Klik kolom <strong>Nama</strong>, <strong>Barang Masuk</strong>, <strong>Kategori</strong>,
                    <strong>Satuan</strong> atau <strong>Catatan</strong> untuk mengubah langsung. Klik foto untuk
                    memperbesar.
                </span>
                <span class="d-md-none">
                    Ketuk kartu barang untuk melihat detail lengkap, mengubah data, atau menghapus.
                </span>
            </div>
            <div class="stock-card cards-m">
                <div class="table-responsive">
                    <table id="tableStock" class="table table-hover align-middle table-card">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Stock Awal</th>
                                <th>Barang Masuk</th>
                                <th>Barang Keluar</th>
                                <th>Sisa Stock</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th>Catatan</th>
                                <th>PIC</th>
                                <th>Terakhir Diubah</th>
                                <th>Foto Bukti</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="profile" role="tabpanel" aria-labelledby="profile-tab">
            <div class="filter-bar d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 mt-3">
                <select id="filterLog" class="form-select" style="width:auto;min-width:200px"></select>
                <div class="d-flex gap-2 flex-wrap">
                    <div class="dropdown d-inline-block">
                        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-cogs"></i> Menu
                        </button>

                        <ul class="dropdown-menu">
                            <li>
                                <button type="button" class="dropdown-item text-warning" data-bs-toggle="modal"
                                    data-bs-target="#modalCleanLog">
                                    <i class="fas fa-broom me-2"></i> Hapus Catatan Lama
                                </button>
                            </li>

                            <li>
                                <a href="{{ route('office.stockOpname.exportLogExcel') }}"
                                    class="dropdown-item text-success">
                                    <i class="fas fa-file-excel me-2"></i> Export Catatan Excel
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('office.stockOpname.exportLogPdf') }}"
                                    class="dropdown-item text-danger">
                                    <i class="fas fa-file-pdf me-2"></i> Export Catatan PDF
                                </a>
                            </li>
                        </ul>
                    </div>
                    <button id="refreshButton" class="btn btn-light">
                        Muat Ulang
                    </button>
                </div>
            </div>
            <div class="panduan-singkat mb-3">
                Halaman ini mencatat setiap perubahan stock. Untuk jenis <strong>Keluar</strong>, angka
                "Sebelumnya" dan "Total Akhir" adalah total barang yang sudah keluar, bukan sisa stock.
                <span class="d-md-none">Ketuk kartu untuk melihat detail.</span>
            </div>
            <div class="stock-card cards-m">
                <div class="table-responsive">
                    <table id="tableLog" class="table table-hover align-middle table-card">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Waktu</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Sebelumnya</th>
                                <th>Jumlah</th>
                                <th>Total Akhir</th>
                                <th>Catatan</th>
                                <th>Petugas</th>
                                <th>Foto Bukti</th>
                            </tr>
                        </thead>
                        <tbody id="tableStockOpnameLog"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="keluar" role="tabpanel" aria-labelledby="keluar-tab">
            <div class="stock-card mt-3">
                <div id="keluarStep1">
                    <div class="filter-bar d-flex justify-content-between align-items-center mb-2 gap-2 flex-wrap">
                        <h6 class="mb-0">Langkah 1: Centang barang yang diambil</h6>
                        <div class="d-flex gap-2 flex-wrap">
                            <select id="filterKeluar" class="form-select form-select-sm"
                                style="width:auto;min-width:180px"></select>
                            <input type="search" id="searchKeluar" class="form-control form-control-sm"
                                style="max-width:240px" placeholder="Cari barang...">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle" id="tableKeluar">
                            <thead>
                                <tr>
                                    <th width="12%">Pilih</th>
                                    <th>Barang</th>
                                    <th class="d-none d-md-table-cell">Kategori</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2 mt-3 flex-wrap sticky-bar-m">
                        <span id="infoPilih" class="text-muted small">0 barang dipilih</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary" id="btnResetPilih">
                                <i class="fas fa-undo"></i> Hapus Pilihan
                            </button>
                            <button type="button" class="btn btn-primary" id="btnProses" disabled>
                                <i class="fas fa-arrow-right"></i> Lanjut (0)
                            </button>
                        </div>
                    </div>
                </div>

                <form id="formStockKeluar" class="d-none" enctype="multipart/form-data">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0">Langkah 2: Isi jumlah dan foto bukti</h6>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnKembali">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </button>
                    </div>
                    <div class="panduan-singkat mb-3">
                        Isi <strong>Jumlah Diambil</strong>, lalu ketuk kolom foto untuk membuka kamera. Kolom
                        <strong>Sisa Setelah Diambil</strong> terhitung otomatis. Pastikan jumlah barang yang terlihat di
                        foto sama dengan jumlah yang diisi.
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle table-stack" id="tableProses">
                            <thead>
                                <tr>
                                    <th width="22%">Barang</th>
                                    <th width="13%">Stock Sekarang</th>
                                    <th width="12%">Jumlah Diambil</th>
                                    <th width="13%">Sisa Setelah Diambil</th>
                                    <th width="15%">Keterangan</th>
                                    <th width="20%">Foto Bukti</th>
                                    <th width="5%"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div class="screening-box mt-3" id="screeningBox">
                        <div class="fw-semibold mb-2"><i class="fas fa-clipboard-check me-1"></i> Cek Ulang Sebelum
                            Dicatat</div>
                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <div class="angka" id="screenJenis">0</div>
                                <div class="label">Jenis barang</div>
                            </div>
                            <div class="col-4">
                                <div class="angka" id="screenQty">0</div>
                                <div class="label">Total diambil</div>
                            </div>
                            <div class="col-4">
                                <div class="angka" id="screenFoto">0/0</div>
                                <div class="label">Foto diambil</div>
                            </div>
                        </div>
                        <div id="screenWarning" class="small text-danger mt-2 d-none"></div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3 sticky-bar-m">
                        <button type="button" class="btn btn-secondary" id="btnBatalProses">Kembali</button>
                        <button type="submit" class="btn btn-danger" id="btnCatatKeluar">
                            <i class="fas fa-paper-plane"></i> Catat Pengambilan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="tab-pane fade" id="semuakeluar" role="tabpanel" aria-labelledby="semuakeluar-tab">
            <div class="filter-bar d-flex gap-2 mb-3 mt-3 flex-wrap align-items-end">
                <div>
                    <label class="form-label small mb-1">Kategori</label>
                    <select id="filterSemuaKeluar" class="form-select" style="width:auto;min-width:200px"></select>
                </div>
                <div>
                    <label class="form-label small mb-1">Dari Tanggal</label>
                    <input type="date" id="tglDariKeluar" class="form-control">
                </div>
                <div>
                    <label class="form-label small mb-1">Sampai Tanggal</label>
                    <input type="date" id="tglSampaiKeluar" class="form-control">
                </div>
                <button type="button" class="btn btn-light" id="btnResetTglKeluar">Hapus Tanggal</button>
                <button type="button" class="btn btn-light ms-md-auto" id="btnRefreshSemuaKeluar">Muat Ulang</button>
            </div>
            <div class="stock-card cards-m">
                <div id="ringkasanSemuaKeluar" class="text-muted small mb-3"></div>
                <div class="table-responsive">
                    <table id="tableSemuaKeluar" class="table table-hover align-middle table-card">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>No Nota</th>
                                <th>Petugas</th>
                                <th>Jenis Barang</th>
                                <th>Total Diambil</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tableSemuaKeluarBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahBarang" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-sm-down">
            <div class="modal-content">
                <form id="formTambahBarang">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group mt-2">
                            <label>Nama Barang</label>
                            <input type="text" name="nama_barang" class="form-control" required>
                        </div>
                        <div class="form-group mt-3">
                            <label>Stock Awal</label>
                            <input type="number" name="stock_awal" class="form-control" min="0" inputmode="numeric"
                                required>
                            <small class="text-muted">Jumlah barang yang ada saat pertama kali dicatat.</small>
                        </div>
                        <div class="form-group mt-3">
                            <label>Kategori</label>

                            <input type="text" name="kategori" class="form-control" list="kategoriList"
                                placeholder="Pilih atau ketik kategori" required>

                            <datalist id="kategoriList">
                                <option value="Kebutuhan Kantor">
                                <option value="Perlengkapan Dapur">
                                <option value="Mobil">
                            </datalist>
                        </div>
                        <div class="form-group mt-3">
                            <label>Satuan</label>

                            <input type="text" name="satuan" class="form-control" list="satuanList"
                                placeholder="Pilih atau ketik satuan" required>

                            <datalist id="satuanList">
                                <option value="Pcs">
                                <option value="Renceng">
                                <option value="Pack">
                                <option value="Botol">
                                <option value="Lusin">
                            </datalist>
                        </div>
                        <div class="form-group mt-3">
                            <label>PIC (Penanggung Jawab)</label>
                            <select name="pic" class="form-select">
                                @foreach ($karyawan as $k)
                                    <option value="{{ $k->kode_karyawan }}"
                                        {{ auth()->user()->id == $k->id ? 'selected' : '' }}>
                                        {{ $k->nama_lengkap }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mt-3">
                            <label>Foto Bukti Stock Awal <span class="text-danger">*</span></label>
                            <input type="file" name="bukti" class="form-control" accept="image/*"
                                capture="environment" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditBarang" tabindex="-1">
        <div class="modal-dialog modal-fullscreen-sm-down">
            <div class="modal-content">
                <form id="formEditBarang">
                    @csrf
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group mt-2">
                            <label>Kode Barang</label>
                            <input type="text" name="kode_barang" id="edit_kode_barang" class="form-control"
                                required>
                        </div>
                        <div class="form-group mt-3">
                            <label>Nama Barang</label>
                            <input type="text" name="nama_barang" id="edit_nama_barang" class="form-control"
                                required>
                        </div>
                        <div class="form-group mt-3">
                            <label>Stock Awal</label>
                            <input type="number" name="stock_awal" id="edit_stock_awal" class="form-control"
                                min="0" inputmode="numeric" required>
                        </div>
                        <div class="form-group mt-3">
                            <label>Barang Masuk <small class="text-muted">(hanya info, diubah lewat Daftar
                                    Stock)</small></label>
                            <input type="number" name="stock_masuk" id="edit_stock_masuk" class="form-control"
                                readonly>
                        </div>
                        <div class="form-group mt-3">
                            <label>Barang Keluar <small class="text-muted">(hanya info, diubah lewat Ambil
                                    Barang)</small></label>
                            <input type="number" name="stock_keluar" id="edit_stock_keluar" class="form-control"
                                readonly>
                        </div>
                        <div class="form-group mt-3">
                            <label>Kategori</label>

                            <input type="text" name="kategori" id="edit_kategori" class="form-control"
                                list="editKategoriList" placeholder="Pilih atau ketik kategori" required>

                            <datalist id="editKategoriList">
                                <option value="Kebutuhan Kantor">
                                <option value="Perlengkapan Dapur">
                                <option value="Mobil">
                            </datalist>
                        </div>
                        <div class="form-group mt-3">
                            <label>Satuan</label>

                            <input type="text" name="satuan" id="edit_satuan" class="form-control"
                                list="editSatuanList" placeholder="Pilih atau ketik satuan" required>

                            <datalist id="editSatuanList">
                                <option value="Pcs">
                                <option value="Renceng">
                                <option value="Pack">
                                <option value="Botol">
                                <option value="Lusin">
                            </datalist>
                        </div>
                        <div class="form-group mt-3">
                            <label>Catatan</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group mt-3">
                            <label>PIC (Penanggung Jawab)</label>
                            <select name="pic" id="edit_pic" class="form-select">
                                @foreach ($karyawan as $k)
                                    <option value="{{ $k->kode_karyawan }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mt-3">
                            <label>Foto Bukti <small class="text-muted">(wajib jika Stock Awal diubah)</small></label>
                            <input type="file" name="bukti" id="edit_bukti" class="form-control" accept="image/*"
                                capture="environment">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCleanLog" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formCleanLog">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Catatan Lama</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">Pilih tanggal, bulan, atau tahun catatan yang ingin dihapus.</div>
                        <div class="form-group mt-3">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" class="form-control">
                        </div>
                        <div class="form-group mt-3">
                            <label>Bulan</label>
                            <select name="bulan" class="form-select">
                                <option value="">Pilih Bulan</option>
                                @for ($i = 1; $i <= 12; $i++)
                                    <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="form-group mt-3">
                            <label>Tahun</label>
                            <input type="number" name="tahun" class="form-control" value="{{ now()->year }}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-danger">Hapus Catatan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="toastNotification" class="toast-notification"></div>

    <div id="lightboxOverlay" class="lightbox-overlay">
        <div class="lightbox-box">
            <img id="lightboxImg" alt="Foto">
            <div id="lightboxCaption" class="lightbox-caption"></div>
            <button type="button" class="btn btn-light btn-sm mt-3" id="lightboxClose">Tutup</button>
        </div>
    </div>

    <div class="modal fade" id="modalBukti" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formBukti">
                    <div class="modal-header">
                        <h5 class="modal-title">Upload Foto Bukti</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p id="buktiInfo" class="text-muted small"></p>
                        <input type="file" id="buktiFile" class="form-control" accept="image/*"
                            capture="environment" required>
                        <img id="buktiPreviewInput" class="img-fluid rounded mt-3 d-none">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailBarang" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="pe-2">
                        <h5 class="modal-title mb-0" id="dbNama"></h5>
                        <small class="text-muted" id="dbKode"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="dbFotoWrap" class="mb-3 d-none">
                        <img id="dbFoto" class="db-foto lb-open" alt="Foto bukti">
                    </div>
                    <div class="db-stats">
                        <div class="db-stat">
                            <div class="lbl">Awal</div>
                            <div class="num" id="dbAwal">0</div>
                        </div>
                        <div class="db-stat">
                            <div class="lbl">Masuk</div>
                            <div class="num" id="dbMasuk">0</div>
                        </div>
                        <div class="db-stat">
                            <div class="lbl">Keluar</div>
                            <div class="num" id="dbKeluar">0</div>
                        </div>
                        <div class="db-stat sisa">
                            <div class="lbl">Sisa</div>
                            <div class="num" id="dbSisa">0</div>
                        </div>
                    </div>
                    <div>
                        <div class="db-row"><span class="k">Kategori</span><span class="v" id="dbKategori"></span></div>
                        <div class="db-row"><span class="k">Satuan</span><span class="v" id="dbSatuan"></span></div>
                        <div class="db-row"><span class="k">PIC</span><span class="v" id="dbPic"></span></div>
                        <div class="db-row"><span class="k">Terakhir Diubah</span><span class="v" id="dbUpdated"></span>
                        </div>
                        <div class="db-row"><span class="k">Catatan</span><span class="v" id="dbNotes"></span></div>
                    </div>
                    <div class="db-masuk">
                        <label for="dbMasukInput">Ubah total Barang Masuk</label>
                        <div class="input-group">
                            <input type="number" id="dbMasukInput" class="form-control" min="0"
                                inputmode="numeric">
                            <button type="button" class="btn btn-primary" id="dbMasukSimpan">Simpan</button>
                        </div>
                        <small class="text-muted">Perlu foto bukti setelah menekan Simpan.</small>
                    </div>
                </div>
                <div class="modal-footer db-foot">
                    <button type="button" class="btn btn-primary" id="dbEdit"><i class="fas fa-edit"></i></button>
                    <button type="button" class="btn btn-outline-secondary" id="dbSync"><i class="fas fa-sync"></i></button>
                    <button type="button" class="btn btn-outline-danger" id="dbHapus"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailLog" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Catatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="dlBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailNota" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Detail Pengambilan Barang</h5>
                        <small class="text-muted" id="detailNotaInfo"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-stack">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th>Jumlah Diambil</th>
                                    <th>Keterangan</th>
                                    <th>Foto Bukti</th>
                                </tr>
                            </thead>
                            <tbody id="detailNotaBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <a id="detailNotaPdf" class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> Export Nota PDF
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/locale/id.min.js"></script>
    <script>
        moment.locale('id');
    </script>
    <script>
        $(document).ready(function() {
            let tableStock = null;
            let tableLog = null;
            let pendingBukti = null;
            let dataBarang = [];
            let dataLog = [];
            let dataNota = [];
            let logView = [];
            let detailId = null;
            const URL_PDF_TPL = "{{ route('office.stockOpname.notaPdf', ['noNota' => '__NOTA__']) }}";
            const urlPdfNota = (no) => URL_PDF_TPL.replace('__NOTA__', encodeURIComponent(no));
            const URL_INLINE = "{{ route('office.stockOpname.inlineUpdate') }}";
            let barangLoaded = false;
            let logLoaded = false;
            const selectedKeluar = new Set();
            const detailKeluar = {};
            const FKEY = {
                stock: 'so_filter_stock',
                log: 'so_filter_log',
                keluar: 'so_filter_keluar',
                semuaKeluar: 'so_filter_semua_keluar'
            };
            const CSRF = $('meta[name="csrf-token"]').attr('content');

            const DT_LANG = {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                paginate: {
                    previous: "Sebelumnya",
                    next: "Selanjutnya"
                },
                zeroRecords: "Data tidak ditemukan"
            };

            function showLoading() {
                $('#loadingOverlay').css('display', 'flex').hide().fadeIn();
            }

            function hideLoading() {
                $('#loadingOverlay').fadeOut();
            }

            function showToast(message, type = 'success') {
                const colors = {
                    success: '#198754',
                    error: '#dc3545',
                    warning: '#ffc107',
                    info: '#0dcaf0'
                };
                const toast = $(`
                    <div class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true" style="background: ${colors[type]}">
                        <div class="d-flex">
                            <div class="toast-body">${esc(message)}</div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                        </div>
                    </div>
                `);
                $('#toastNotification').html(toast);
                const bsToast = new bootstrap.Toast(toast[0], {
                    delay: 3000
                });
                bsToast.show();
            }

            function esc(s) {
                return String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function numberFormat(num) {
                return new Intl.NumberFormat('id-ID').format(num);
            }

            function errMsg(xhr, fallback) {
                const errs = xhr.responseJSON?.errors;
                if (errs) return Object.values(errs)[0][0];
                return xhr.responseJSON?.error || xhr.responseJSON?.message || fallback;
            }

            function buktiCell(url, empty = '-') {
                if (!url) return `<span class="text-muted">${empty}</span>`;
                return `<img src="${esc(url)}" data-src="${esc(url)}" class="bukti-thumb" alt="Bukti">`;
            }

            function mThumb(url, icon) {
                if (url) return `<div class="m-thumb"><img src="${esc(url)}" alt="" loading="lazy"></div>`;
                return `<div class="m-thumb"><i class="fas ${icon}"></i></div>`;
            }

            function pillStok(item) {
                const s = Number(item.stock_sekarang);
                const a = Number(item.stock_awal);
                if (s <= 0) return 'pill-out';
                if (s <= Math.max(1, Math.floor(a * 0.2))) return 'pill-low';
                return 'pill-ok';
            }

            function initTooltips() {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.forEach(function(tooltipTriggerEl) {
                    bootstrap.Tooltip.getInstance(tooltipTriggerEl)?.dispose();
                    new bootstrap.Tooltip(tooltipTriggerEl);
                });
            }

            function getSaved(key) {
                try {
                    return localStorage.getItem(key);
                } catch (e) {
                    return null;
                }
            }

            function setSaved(key, val) {
                try {
                    localStorage.setItem(key, val);
                } catch (e) {}
            }

            function kategoriList() {
                const set = new Set();
                dataBarang.forEach(b => {
                    if (b.kategori) set.add(b.kategori);
                });
                dataLog.forEach(l => {
                    if (l.barang?.kategori) set.add(l.barang.kategori);
                });
                return Array.from(set).sort((a, b) => a.localeCompare(b));
            }

            function kategoriDefault() {
                let oldest = null;
                dataBarang.forEach(b => {
                    if (b.kategori && (!oldest || b.id < oldest.id)) oldest = b;
                });
                return oldest ? oldest.kategori : '';
            }

            function populateFilter(sel, key) {
                const $sel = $(sel);
                const cats = kategoriList();
                const cur = $sel.data('ready') ? $sel.val() : getSaved(key);

                $sel.html('<option value="">Semua Kategori</option>' +
                    cats.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join(''));

                const val = (cur !== null && (cur === '' || cats.includes(cur))) ? cur : kategoriDefault();
                $sel.val(val).data('ready', true);
                setSaved(key, val);
            }

            function populateFilters() {
                populateFilter('#filterStock', FKEY.stock);
                populateFilter('#filterLog', FKEY.log);
                populateFilter('#filterKeluar', FKEY.keluar);
                populateFilter('#filterSemuaKeluar', FKEY.semuaKeluar);
            }

            function renderStock() {
                const kat = $('#filterStock').val();
                const list = dataBarang.filter(b => !kat || b.kategori === kat);
                let html = '';

                list.forEach(function(item, index) {
                    const sisa = Number(item.stock_sekarang);
                    const sisaLabel = sisa <= 0 ? 'Habis' : `${numberFormat(sisa)} ${esc(item.satuan)}`;

                    html += `
                        <tr>
                            <td data-order="${index + 1}">
                                <span class="no-num">${index + 1}</span>
                                <div class="m-card" data-id="${item.id}">
                                    ${mThumb(item.bukti_url, 'fa-box')}
                                    <div class="m-main">
                                        <div class="m-name">${esc(item.nama_barang)}</div>
                                        <div class="m-sub">${esc(item.kode_barang)}</div>
                                        <div class="m-row">
                                            <span class="m-pill ${pillStok(item)}">${sisaLabel}</span>
                                            <span class="m-meta">Masuk ${numberFormat(item.stock_masuk)} · Keluar ${numberFormat(item.stock_keluar)}</span>
                                        </div>
                                        <div class="m-tags">
                                            ${item.kategori ? `<span class="m-tag">${esc(item.kategori)}</span>` : ''}
                                            ${item.satuan ? `<span class="m-tag">${esc(item.satuan)}</span>` : ''}
                                        </div>
                                    </div>
                                    <div class="m-chev"><i class="fas fa-chevron-right"></i></div>
                                </div>
                            </td>
                            <td>${esc(item.kode_barang)}</td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="nama_barang">${esc(item.nama_barang)}</td>
                            <td><span class="badge bg-light text-dark border">${numberFormat(item.stock_awal)}</span></td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="stock_masuk" data-placeholder="Isi total masuk">${item.stock_masuk}</td>
                            <td><span class="badge bg-secondary text-white">${numberFormat(item.stock_keluar)}</span></td>
                            <td><span class="badge bg-primary">${numberFormat(item.stock_sekarang)}</span></td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="kategori">${esc(item.kategori)}</td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="satuan">${esc(item.satuan)}</td>
                            <td class="editable notes-cell" contenteditable="true" data-id="${item.id}" data-field="notes" data-placeholder="Kosong">${esc(item.notes)}</td>
                            <td>${esc(item.picData?.nama_lengkap)}</td>
                            <td>${item.updated_at ? moment(item.updated_at).locale('id').fromNow() : '-'}</td>
                            <td>${buktiCell(item.bukti_url)}</td>
                            <td>
                                <div class="input-group mb-3">
                                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Aksi</button>
                                    <ul class="dropdown-menu">
                                        <li><button type="button" class="dropdown-item btnEdit" data-bs-toggle="modal" data-bs-target="#modalEditBarang" data-id="${item.id}"><i class="fas fa-edit"></i> Edit</button></li>
                                        <li><button type="button" class="dropdown-item btnSyncBaseline" data-id="${item.id}"><i class="fas fa-sync"></i> Jadikan Stock Awal</button></li>
                                        <li><button type="button" class="dropdown-item btnDelete" data-id="${item.id}"><i class="fas fa-trash"></i> Hapus</button></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    `;
                });

                if ($.fn.DataTable.isDataTable('#tableStock')) {
                    $('#tableStock').DataTable().destroy();
                }

                $('#tableStock tbody').html(html);

                tableStock = $('#tableStock').DataTable({
                    pageLength: 10,
                    ordering: true,
                    destroy: true,
                    language: {
                        ...DT_LANG,
                        emptyTable: "Belum ada barang pada kategori ini"
                    }
                });

                bindEditableEvents();
                initTooltips();
            }

            function renderKeluarList() {
                const kat = $('#filterKeluar').val();
                const q = ($('#searchKeluar').val() || '').toLowerCase().trim();
                const list = dataBarang.filter(b =>
                    (!kat || b.kategori === kat) &&
                    (!q || `${b.nama_barang} ${b.kode_barang}`.toLowerCase().includes(q))
                );

                let html = '';
                list.forEach(function(item) {
                    const habis = Number(item.stock_sekarang) <= 0;
                    const checked = selectedKeluar.has(String(item.id));
                    html += `
                        <tr class="${checked ? 'table-active' : ''}">
                            <td><input type="checkbox" class="form-check-input chk-keluar" value="${item.id}" ${checked ? 'checked' : ''} ${habis ? 'disabled' : ''}></td>
                            <td>${esc(item.nama_barang)}<div class="small text-muted">${esc(item.kode_barang)}<span class="d-md-none"> · ${esc(item.kategori)}</span></div></td>
                            <td class="d-none d-md-table-cell">${esc(item.kategori)}</td>
                            <td><span class="badge bg-light text-dark border">${numberFormat(item.stock_sekarang)}</span> ${esc(item.satuan)}${habis ? ' <span class="badge bg-danger">Habis</span>' : ''}</td>
                        </tr>`;
                });

                $('#tableKeluar tbody').html(html ||
                    '<tr><td colspan="4" class="text-center text-muted py-4">Tidak ada barang</td></tr>');
                updateInfoPilih();
            }

            function updateInfoPilih() {
                const n = selectedKeluar.size;
                $('#infoPilih').text(`${n} barang dipilih`);
                $('#btnProses').prop('disabled', n === 0).html(`<i class="fas fa-arrow-right"></i> Lanjut (${n})`);
            }

            function renderProses() {
                let html = '';
                dataBarang.filter(b => selectedKeluar.has(String(b.id))).forEach(function(item) {
                    const d = detailKeluar[item.id] || {};
                    html += `
                        <tr data-id="${item.id}">
                            <td class="item-head" data-label="">${esc(item.nama_barang)}<div class="small text-muted fw-normal">${esc(item.kode_barang)} · ${esc(item.kategori)}</div></td>
                            <td data-label="Stock Sekarang"><span class="badge bg-light text-dark border">${numberFormat(item.stock_sekarang)}</span> ${esc(item.satuan)}</td>
                            <td data-label="Sisa Setelah Diambil"><span class="sisa-text fw-semibold text-muted">-</span></td>
                            <td class="full" data-label="Jumlah Diambil"><input type="number" inputmode="numeric" class="form-control qty-input" min="1" max="${item.stock_sekarang}" value="${esc(d.qty)}" placeholder="0" required></td>
                            <td class="full" data-label="Keterangan"><input type="text" class="form-control notes-input" maxlength="255" value="${esc(d.notes)}" placeholder="Opsional"></td>
                            <td class="full" data-label="Foto Bukti">
                                <input type="file" class="form-control bukti-input" accept="image/*" capture="environment" required>
                                <img class="bukti-preview-row d-none mt-2" alt="Foto">
                            </td>
                            <td class="aksi-cell" data-label=""><button type="button" class="btn btn-sm btn-outline-danger btnHapusProses" title="Batalkan barang ini"><i class="fas fa-times"></i> <span class="d-md-none">Batalkan barang ini</span></button></td>
                        </tr>`;
                });
                $('#tableProses tbody').html(html);
                updateScreening();
            }

            function updateScreening() {
                const rows = $('#tableProses tbody tr');
                let jenis = 0;
                let totalQty = 0;
                let foto = 0;
                const masalah = [];

                rows.each(function() {
                    const row = $(this);
                    const id = row.data('id');
                    const item = dataBarang.find(b => String(b.id) === String(id));
                    const stock = item ? Number(item.stock_sekarang) : 0;
                    const nama = item ? item.nama_barang : '';
                    const qty = parseInt(row.find('.qty-input').val());
                    const sisaEl = row.find('.sisa-text');
                    const adaFoto = row.find('.bukti-input')[0].files.length > 0;

                    jenis++;
                    if (adaFoto) foto++;

                    if (!qty || qty <= 0) {
                        sisaEl.text('-').attr('class', 'sisa-text fw-semibold text-muted');
                        masalah.push(`Jumlah "${nama}" belum diisi`);
                    } else if (qty > stock) {
                        sisaEl.text('Melebihi stock').attr('class', 'sisa-text fw-semibold text-danger');
                        masalah.push(`Jumlah "${nama}" melebihi stock`);
                    } else {
                        totalQty += qty;
                        sisaEl.text(numberFormat(stock - qty)).attr('class',
                            'sisa-text fw-semibold text-success');
                    }

                    if (!adaFoto) masalah.push(`Foto "${nama}" belum diambil`);
                });

                $('#screenJenis').text(numberFormat(jenis));
                $('#screenQty').text(numberFormat(totalQty));
                $('#screenFoto').text(`${foto}/${jenis}`);

                if (masalah.length) {
                    $('#screenWarning').removeClass('d-none').html(masalah.map(m => esc(m)).join('<br>'));
                } else {
                    $('#screenWarning').addClass('d-none').html('');
                }
            }

            function simpanDetail() {
                $('#tableProses tbody tr').each(function() {
                    detailKeluar[$(this).data('id')] = {
                        qty: $(this).find('.qty-input').val(),
                        notes: $(this).find('.notes-input').val()
                    };
                });
            }

            function tampilStep1() {
                $('#formStockKeluar').addClass('d-none');
                $('#keluarStep1').removeClass('d-none');
                renderKeluarList();
            }

            $('#filterSemuaKeluar').on('change', function() {
                setSaved(FKEY.semuaKeluar, this.value);
                renderSemuaKeluar();
            });

            $('#tglDariKeluar, #tglSampaiKeluar').on('change', renderSemuaKeluar);

            $('#btnResetTglKeluar').on('click', function() {
                $('#tglDariKeluar, #tglSampaiKeluar').val('');
                renderSemuaKeluar();
            });

            $('#btnRefreshSemuaKeluar').on('click', loadNota);

            $('#semuakeluar-tab').on('shown.bs.tab', function() {
                loadNota();
            });

            function reloadLogTable() {
                loadLog();
                loadNota();
            }

            function reloadTableStock() {
                showLoading();
                $.ajax({
                    url: "{{ route('office.stockOpname.getData') }}",
                    type: 'GET',
                    success: function(response) {
                        dataBarang = response;
                        barangLoaded = true;

                        const valid = new Set(response.filter(b => Number(b.stock_sekarang) > 0).map(
                            b => String(b.id)));
                        Array.from(selectedKeluar).forEach(id => {
                            if (!valid.has(id)) selectedKeluar.delete(id);
                        });

                        populateFilters();
                        renderStock();
                        renderKeluarList();
                        if (logLoaded) {
                            renderLog();
                            renderSemuaKeluar();
                        }
                        hideLoading();
                    },
                    error: function() {
                        showToast('Gagal memuat data', 'error');
                        hideLoading();
                    }
                });
            }

            function askBukti(info, url, data, onCancel, onSuccess) {
                pendingBukti = {
                    url: url,
                    data: data,
                    onCancel: onCancel,
                    onSuccess: onSuccess,
                    done: false
                };
                $('#buktiInfo').text(info);
                $('#formBukti')[0].reset();
                $('#buktiPreviewInput').addClass('d-none').attr('src', '');
                $('#modalBukti').modal('show');
            }

            function afterModalClosed(sel, fn) {
                const $m = $(sel);
                $m.one('hidden.bs.modal', fn);
                $m.modal('hide');
            }

            function bindEditableEvents() {
                let oldValue = '';
                let currentCell = null;
                let isComposing = false;

                function stripHtml(el) {
                    const text = el.innerText || el.textContent || '';
                    return text.replace(/\u00A0/g, ' ').trim();
                }

                function saveCell(cell, forceSave = false) {
                    if (!cell || !cell.length) return;

                    const newValue = stripHtml(cell[0]);
                    const id = cell.data('id');
                    const field = cell.data('field');

                    if (!forceSave && oldValue === newValue) {
                        cell.removeClass('saving saved');
                        return;
                    }

                    if (field === 'stock_masuk') {
                        const numVal = parseInt(newValue.replace(/\./g, ''));
                        if (isNaN(numVal) || numVal < 0) {
                            showToast('Barang masuk harus berupa angka, tidak boleh minus', 'error');
                            cell.text(oldValue);
                            cell.removeClass('saving');
                            return;
                        }

                        const prev = oldValue;
                        cell.addClass('saving');

                        askBukti(
                            `Total Barang Masuk diubah dari ${prev} menjadi ${numVal}. Upload foto bukti untuk melanjutkan.`,
                            URL_INLINE, {
                                id: id,
                                field: field,
                                value: numVal
                            },
                            function() {
                                cell.text(prev);
                                cell.removeClass('saving');
                            },
                            function() {
                                reloadTableStock();
                                reloadLogTable();
                            }
                        );
                        return;
                    }

                    cell.addClass('saving');

                    $.ajax({
                        url: URL_INLINE,
                        type: "POST",
                        data: {
                            _token: CSRF,
                            id: id,
                            field: field,
                            value: newValue
                        },
                        success: function() {
                            cell.removeClass('saving').addClass('saved');
                            setTimeout(() => cell.removeClass('saved'), 1200);
                        },
                        error: function(xhr) {
                            showToast(errMsg(xhr, 'Gagal menyimpan perubahan'), 'error');
                            cell.text(oldValue);
                            cell.removeClass('saving');
                        }
                    });
                }

                function setInputMode(cell) {
                    const field = cell.data('field');
                    if (['stock_masuk', 'stock_awal'].includes(field)) {
                        cell.attr({
                            'inputmode': 'numeric',
                            'pattern': '[0-9]*',
                            'enterkeyhint': 'done'
                        });
                    } else {
                        cell.attr({
                            'inputmode': 'text',
                            'enterkeyhint': 'done'
                        });
                    }
                }

                $('.editable').off('focus').on('focus', function() {
                    currentCell = $(this);
                    oldValue = stripHtml(this);
                    setInputMode(currentCell);

                    setTimeout(() => {
                        this.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }, 300);
                });

                $('.editable').off('blur').on('blur', function() {
                    const cell = $(this);
                    setTimeout(() => {
                        if (!isComposing) saveCell(cell);
                        if (currentCell && currentCell[0] === cell[0]) currentCell = null;
                    }, 100);
                });

                $('.editable').off('keydown').on('keydown', function(e) {
                    if (e.key === 'Enter' || e.keyCode === 13) {
                        e.preventDefault();
                        $(this).blur();
                    }
                });

                $('.editable').off('compositionstart compositionend')
                    .on('compositionstart', () => isComposing = true)
                    .on('compositionend', function() {
                        isComposing = false;
                        $(this).blur();
                    });

                $('.editable').off('paste').on('paste', function(e) {
                    e.preventDefault();
                    const text = (e.originalEvent.clipboardData || window.clipboardData).getData(
                        'text/plain');
                    document.execCommand('insertText', false, text);
                });

                $(document).off('touchstart.editable').on('touchstart.editable', function(e) {
                    if (currentCell && !$(e.target).closest('.editable').length) {
                        currentCell.blur();
                    }
                });
            }

            const jenisInfo = {
                masuk: {
                    text: 'Masuk',
                    pill: 'pill-ok',
                    badge: '<span class="badge bg-success">Masuk</span>'
                },
                keluar: {
                    text: 'Keluar',
                    pill: 'pill-out',
                    badge: '<span class="badge bg-danger">Keluar</span>'
                },
                awal: {
                    text: 'Stock Awal',
                    pill: 'pill-blue',
                    badge: '<span class="badge bg-info text-dark">Stock Awal</span>'
                }
            };

            function jumlahText(item) {
                const s = Number(item.selisih ?? 0);
                if (item.jenis_transaksi === 'keluar') return `${numberFormat(s)} diambil`;
                if (item.jenis_transaksi === 'masuk') return `${s > 0 ? '+' : ''}${numberFormat(s)} masuk`;
                return `${s > 0 ? '+' : ''}${numberFormat(s)}`;
            }

            function jumlahLabel(item) {
                if (item.jenis_transaksi === 'keluar')
                    return `<span class="text-danger fw-semibold">${jumlahText(item)}</span>`;
                if (item.jenis_transaksi === 'masuk')
                    return `<span class="text-success fw-semibold">${jumlahText(item)}</span>`;
                return `<span class="fw-semibold">${jumlahText(item)}</span>`;
            }

            function renderLog() {
                const kat = $('#filterLog').val();
                const list = dataLog.filter(l => !kat || l.barang?.kategori === kat);
                logView = list;
                let html = '';

                list.forEach(function(item, index) {
                    const info = jenisInfo[item.jenis_transaksi] || {
                        text: item.jenis_transaksi,
                        pill: 'pill-blue',
                        badge: esc(item.jenis_transaksi)
                    };
                    const waktu = item.updated_at ? moment(item.updated_at).locale('id').format(
                        'DD MMMM YYYY HH:mm') : '-';

                    html += `
                        <tr>
                            <td data-order="${index + 1}">
                                <span class="no-num">${index + 1}</span>
                                <div class="m-card" data-log="${index}">
                                    ${mThumb(item.bukti_url, 'fa-clipboard-list')}
                                    <div class="m-main">
                                        <div class="m-name">${esc(item.barang?.nama_barang ?? '-')}</div>
                                        <div class="m-sub">${waktu}</div>
                                        <div class="m-row">
                                            <span class="m-pill ${info.pill}">${esc(info.text)}</span>
                                            <span class="m-meta">${jumlahText(item)}</span>
                                        </div>
                                    </div>
                                    <div class="m-chev"><i class="fas fa-chevron-right"></i></div>
                                </div>
                            </td>
                            <td>${waktu}</td>
                            <td>${esc(item.barang?.nama_barang ?? '-')}</td>
                            <td>${info.badge}</td>
                            <td>${item.stock_sebelumnya ?? 0}</td>
                            <td>${jumlahLabel(item)}</td>
                            <td>${item.stock_hari_ini ?? 0}</td>
                            <td>${esc(item.notes ?? '-')}</td>
                            <td>${esc(item.karyawan?.nama_lengkap ?? '-')}</td>
                            <td>${buktiCell(item.bukti_url)}</td>
                        </tr>
                    `;
                });

                if ($.fn.DataTable.isDataTable('#tableLog')) {
                    $('#tableLog').DataTable().clear().destroy();
                }

                $('#tableStockOpnameLog').html(html);

                tableLog = $('#tableLog').DataTable({
                    destroy: true,
                    pageLength: 10,
                    ordering: true,
                    language: {
                        ...DT_LANG,
                        emptyTable: "Belum ada catatan pada kategori ini"
                    }
                });
            }

            function loadNota() {
                $.get("{{ route('office.stockOpname.getNotaKeluar') }}")
                    .done(function(res) {
                        dataNota = res;
                        renderSemuaKeluar();
                    })
                    .fail(function() {
                        showToast('Gagal memuat riwayat pengambilan', 'error');
                    });
            }

            function renderSemuaKeluar() {
                const kat = $('#filterSemuaKeluar').val();
                const dari = $('#tglDariKeluar').val();
                const sampai = $('#tglSampaiKeluar').val();

                const list = dataNota.filter(function(n) {
                    if (kat && !n.items.some(i => i.kategori === kat)) return false;
                    const tgl = moment(n.tanggal).format('YYYY-MM-DD');
                    if (dari && tgl < dari) return false;
                    if (sampai && tgl > sampai) return false;
                    return true;
                });

                let totalItem = 0,
                    totalQty = 0,
                    html = '';

                list.forEach(function(n, index) {
                    totalItem += n.total_item;
                    totalQty += n.total_qty;
                    const tgl = moment(n.tanggal).locale('id').format('DD MMMM YYYY HH:mm');
                    html += `
                        <tr>
                            <td data-order="${index + 1}">
                                <span class="no-num">${index + 1}</span>
                                <div class="m-card" data-nota="${esc(n.no_nota)}">
                                    <div class="m-thumb"><i class="fas fa-receipt"></i></div>
                                    <div class="m-main">
                                        <div class="m-name">${tgl}</div>
                                        <div class="m-sub">${esc(n.no_nota)} · ${esc(n.pic ?? '-')}</div>
                                        <div class="m-row">
                                            <span class="m-pill pill-out">${numberFormat(n.total_qty)} diambil</span>
                                            <span class="m-meta">${numberFormat(n.total_item)} jenis barang</span>
                                        </div>
                                    </div>
                                    <div class="m-chev"><i class="fas fa-chevron-right"></i></div>
                                </div>
                            </td>
                            <td data-order="${moment(n.tanggal).valueOf()}">${tgl}</td>
                            <td><span class="badge bg-light text-dark border">${esc(n.no_nota)}</span></td>
                            <td>${esc(n.pic ?? '-')}</td>
                            <td>${numberFormat(n.total_item)} jenis barang</td>
                            <td><span class="badge bg-danger">${numberFormat(n.total_qty)}</span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary btnDetailNota" data-nota="${esc(n.no_nota)}">
                                    <i class="fas fa-eye"></i> Lihat
                                </button>
                                <a href="${urlPdfNota(n.no_nota)}" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-file-pdf"></i> Nota
                                </a>
                            </td>
                        </tr>`;
                });

                $('#ringkasanSemuaKeluar').html(
                    `<strong>${numberFormat(list.length)}</strong> kali pengambilan, <strong>${numberFormat(totalItem)}</strong> jenis barang, total <strong>${numberFormat(totalQty)}</strong> unit diambil`
                );

                if ($.fn.DataTable.isDataTable('#tableSemuaKeluar')) {
                    $('#tableSemuaKeluar').DataTable().clear().destroy();
                }
                $('#tableSemuaKeluarBody').html(html);

                $('#tableSemuaKeluar').DataTable({
                    destroy: true,
                    pageLength: 10,
                    ordering: true,
                    order: [],
                    language: {
                        ...DT_LANG,
                        emptyTable: "Belum ada pengambilan barang pada filter ini"
                    }
                });
            }

            function openNota(noNota) {
                const nota = dataNota.find(n => n.no_nota === String(noNota));
                if (!nota) return;

                $('#detailNotaInfo').text(
                    `${nota.no_nota} · ${moment(nota.tanggal).locale('id').format('DD MMMM YYYY HH:mm')} · Petugas: ${nota.pic ?? '-'}`
                );
                $('#detailNotaPdf').attr('href', urlPdfNota(nota.no_nota));

                $('#detailNotaBody').html(nota.items.map((it, i) => `
                    <tr>
                        <td class="no-cell" data-label="No">${i + 1}</td>
                        <td data-label="Kode">${esc(it.kode ?? '-')}</td>
                        <td class="item-head" data-label="">${esc(it.nama ?? '-')}</td>
                        <td data-label="Kategori">${esc(it.kategori ?? '-')}</td>
                        <td data-label="Jumlah Diambil"><span class="badge bg-danger">${numberFormat(it.qty)}</span> ${esc(it.satuan ?? '')}</td>
                        <td class="full" data-label="Keterangan">${esc(it.notes ?? '-')}</td>
                        <td data-label="Foto Bukti">${buktiCell(it.bukti_url)}</td>
                    </tr>`).join(''));

                $('#modalDetailNota').modal('show');
            }

            $(document).on('click', '.btnDetailNota', function() {
                openNota($(this).data('nota'));
            });

            $(document).on('click', '.m-card[data-nota]', function() {
                openNota($(this).attr('data-nota'));
            });

            function openDetailLog(idx) {
                const item = logView[idx];
                if (!item) return;
                const info = jenisInfo[item.jenis_transaksi] || {
                    badge: esc(item.jenis_transaksi)
                };
                const waktu = item.updated_at ? moment(item.updated_at).locale('id').format(
                    'DD MMMM YYYY HH:mm') : '-';
                const nama = item.barang?.nama_barang ?? '-';

                const foto = item.bukti_url ?
                    `<img src="${esc(item.bukti_url)}" class="db-foto lb-open mb-3" data-caption="${esc(nama)}" alt="Foto bukti">` :
                    '';

                $('#dlBody').html(`
                    ${foto}
                    <div class="db-row"><span class="k">Barang</span><span class="v fw-semibold">${esc(nama)}</span></div>
                    <div class="db-row"><span class="k">Waktu</span><span class="v">${waktu}</span></div>
                    <div class="db-row"><span class="k">Jenis</span><span class="v">${info.badge}</span></div>
                    <div class="db-row"><span class="k">Jumlah</span><span class="v">${jumlahLabel(item)}</span></div>
                    <div class="db-row"><span class="k">Sebelumnya</span><span class="v">${numberFormat(item.stock_sebelumnya ?? 0)}</span></div>
                    <div class="db-row"><span class="k">Total Akhir</span><span class="v">${numberFormat(item.stock_hari_ini ?? 0)}</span></div>
                    <div class="db-row"><span class="k">Petugas</span><span class="v">${esc(item.karyawan?.nama_lengkap ?? '-')}</span></div>
                    <div class="db-row"><span class="k">Catatan</span><span class="v">${esc(item.notes ?? '-')}</span></div>
                `);
                $('#modalDetailLog').modal('show');
            }

            $(document).on('click', '.m-card[data-log]', function() {
                openDetailLog(parseInt($(this).attr('data-log')));
            });

            function loadLog() {
                showLoading();

                $.ajax({
                    url: "{{ route('office.stockOpname.getLog') }}",
                    type: 'GET',
                    success: function(response) {
                        dataLog = response;
                        logLoaded = true;

                        if (barangLoaded) {
                            populateFilters();
                            renderLog();
                            renderSemuaKeluar();
                        }
                        hideLoading();
                        loadNota();
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                        showToast('Gagal memuat catatan perubahan', 'error');
                        hideLoading();
                    }
                });
            }

            $('#buktiFile').on('change', function() {
                const f = this.files[0];
                if (f) {
                    $('#buktiPreviewInput').attr('src', URL.createObjectURL(f)).removeClass('d-none');
                }
            });

            $('#modalBukti').on('hidden.bs.modal', function() {
                if (pendingBukti && !pendingBukti.done && pendingBukti.onCancel) {
                    pendingBukti.onCancel();
                }
                pendingBukti = null;
            });

            $('#formBukti').on('submit', function(e) {
                e.preventDefault();
                if (!pendingBukti) return;

                const p = pendingBukti;
                const fd = new FormData();
                fd.append('_token', CSRF);
                Object.entries(p.data).forEach(function([k, v]) {
                    fd.append(k, v);
                });
                fd.append('bukti', $('#buktiFile')[0].files[0]);

                showLoading();
                $.ajax({
                    url: p.url,
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function() {
                        p.done = true;
                        $('#modalBukti').modal('hide');
                        hideLoading();
                        showToast('Data dan foto bukti berhasil disimpan');
                        if (p.onSuccess) p.onSuccess();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal menyimpan'), 'error');
                        hideLoading();
                    }
                });
            });

            $('#formTambahBarang').off('submit').on('submit', function(e) {
                e.preventDefault();
                showLoading();

                $.ajax({
                    url: "{{ route('office.stockOpname.store') }}",
                    type: "POST",
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    success: function() {
                        showToast('Barang berhasil ditambahkan');
                        $('#modalTambahBarang').modal('hide');
                        $('#formTambahBarang')[0].reset();
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal menambah barang'), 'error');
                        hideLoading();
                    }
                });
            });

            $('#refreshButton').on('click', function(e) {
                e.preventDefault();
                loadLog();
            });

            function findBarang(id) {
                return dataBarang.find(b => String(b.id) === String(id));
            }

            function fillEdit(item) {
                $('#edit_id').val(item.id);
                $('#edit_kode_barang').val(item.kode_barang);
                $('#edit_nama_barang').val(item.nama_barang);
                $('#edit_stock_awal').val(item.stock_awal).data('orig', item.stock_awal);
                $('#edit_stock_masuk').val(item.stock_masuk);
                $('#edit_stock_keluar').val(item.stock_keluar);
                $('#edit_kategori').val(item.kategori);
                $('#edit_satuan').val(item.satuan);
                $('#edit_notes').val(item.notes ?? '');
                $('#edit_pic').val(item.pic);
                $('#edit_bukti').val('');
            }

            function syncBaseline(item) {
                askBukti(
                    'Jadikan jumlah ini sebagai Stock Awal. Upload foto bukti untuk melanjutkan.',
                    "{{ route('office.stockOpname.syncBaseline') }}", {
                        id: item.id,
                        stock_awal: item.stock_awal
                    },
                    null,
                    function() {
                        reloadTableStock();
                        reloadLogTable();
                    }
                );
            }

            function hapusBarang(id) {
                showLoading();

                $.ajax({
                    url: "{{ route('office.stockOpname.delete', '') }}/" + id,
                    type: "DELETE",
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    },
                    success: function() {
                        showToast('Barang berhasil dihapus');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function() {
                        showToast('Gagal menghapus barang', 'error');
                        hideLoading();
                    }
                });
            }

            $(document).on('click', '.btnEdit', function() {
                const item = findBarang($(this).data('id'));
                if (item) fillEdit(item);
            });

            $('#formEditBarang').off('submit').on('submit', function(e) {
                e.preventDefault();

                const berubah = parseInt($('#edit_stock_awal').val()) !== parseInt($('#edit_stock_awal')
                    .data('orig'));
                if (berubah && !$('#edit_bukti')[0].files.length) {
                    showToast('Stock Awal diubah, foto bukti wajib diupload', 'warning');
                    return;
                }

                showLoading();
                $.ajax({
                    url: "{{ route('office.stockOpname.update') }}",
                    type: "POST",
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    success: function() {
                        showToast('Data berhasil diperbarui');
                        $('#modalEditBarang').modal('hide');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal memperbarui data'), 'error');
                        hideLoading();
                    }
                });
            });

            $(document).on('click', '.btnSyncBaseline', function() {
                const item = findBarang($(this).data('id'));
                if (item) syncBaseline(item);
            });

            $(document).on('click', '.btnDelete', function() {
                if (!confirm('Hapus barang ini?')) return;
                hapusBarang($(this).data('id'));
            });

            function openDetailBarang(id) {
                const item = findBarang(id);
                if (!item) return;
                detailId = item.id;

                $('#dbNama').text(item.nama_barang);
                $('#dbKode').text(item.kode_barang);

                if (item.bukti_url) {
                    $('#dbFoto').attr('src', item.bukti_url).attr('data-caption', item.nama_barang);
                    $('#dbFotoWrap').removeClass('d-none');
                } else {
                    $('#dbFoto').removeAttr('src');
                    $('#dbFotoWrap').addClass('d-none');
                }

                $('#dbAwal').text(numberFormat(item.stock_awal));
                $('#dbMasuk').text(numberFormat(item.stock_masuk));
                $('#dbKeluar').text(numberFormat(item.stock_keluar));
                $('#dbSisa').text(numberFormat(item.stock_sekarang));
                $('#dbKategori').text(item.kategori || '-');
                $('#dbSatuan').text(item.satuan || '-');
                $('#dbPic').text(item.picData?.nama_lengkap || '-');
                $('#dbUpdated').text(item.updated_at ? moment(item.updated_at).locale('id').fromNow() : '-');
                $('#dbNotes').text(item.notes || '-');
                $('#dbMasukInput').val(item.stock_masuk);

                $('#modalDetailBarang').modal('show');
            }

            $(document).on('click', '.m-card[data-id]', function() {
                openDetailBarang($(this).attr('data-id'));
            });

            $('#dbEdit').on('click', function() {
                const item = findBarang(detailId);
                if (!item) return;
                afterModalClosed('#modalDetailBarang', function() {
                    fillEdit(item);
                    $('#modalEditBarang').modal('show');
                });
            });

            $('#dbSync').on('click', function() {
                const item = findBarang(detailId);
                if (!item) return;
                afterModalClosed('#modalDetailBarang', function() {
                    syncBaseline(item);
                });
            });

            $('#dbHapus').on('click', function() {
                const id = detailId;
                if (!id) return;
                if (!confirm('Hapus barang ini?')) return;
                afterModalClosed('#modalDetailBarang', function() {
                    hapusBarang(id);
                });
            });

            $('#dbMasukSimpan').on('click', function() {
                const item = findBarang(detailId);
                if (!item) return;

                const n = parseInt($('#dbMasukInput').val());
                if (isNaN(n) || n < 0) {
                    showToast('Barang masuk harus berupa angka, tidak boleh minus', 'error');
                    return;
                }
                if (n === Number(item.stock_masuk)) {
                    showToast('Jumlah tidak berubah', 'info');
                    return;
                }

                const prev = item.stock_masuk;
                const id = item.id;

                afterModalClosed('#modalDetailBarang', function() {
                    askBukti(
                        `Total Barang Masuk diubah dari ${prev} menjadi ${n}. Upload foto bukti untuk melanjutkan.`,
                        URL_INLINE, {
                            id: id,
                            field: 'stock_masuk',
                            value: n
                        },
                        null,
                        function() {
                            reloadTableStock();
                            reloadLogTable();
                        }
                    );
                });
            });

            $('#formCleanLog').off('submit').on('submit', function(e) {
                e.preventDefault();

                if (!confirm(
                        'Yakin ingin menghapus catatan perubahan? Data yang dihapus tidak bisa dikembalikan!'
                    )) {
                    return;
                }

                showLoading();

                $.ajax({
                    url: "{{ route('office.stockOpname.cleanLog') }}",
                    type: "POST",
                    data: $(this).serialize(),
                    success: function(response) {
                        showToast(response.message || 'Catatan berhasil dihapus');
                        $('#modalCleanLog').modal('hide');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal menghapus catatan'), 'error');
                        hideLoading();
                    }
                });
            });

            $('#profile-tab').on('shown.bs.tab', function() {
                loadLog();
            });

            $('#filterStock').on('change', function() {
                setSaved(FKEY.stock, this.value);
                renderStock();
            });

            $('#filterLog').on('change', function() {
                setSaved(FKEY.log, this.value);
                renderLog();
            });

            $('#filterKeluar').on('change', function() {
                setSaved(FKEY.keluar, this.value);
                renderKeluarList();
            });

            $('#searchKeluar').on('input', renderKeluarList);

            $(document).on('change', '.chk-keluar', function() {
                const id = String(this.value);
                if (this.checked) selectedKeluar.add(id);
                else selectedKeluar.delete(id);
                $(this).closest('tr').toggleClass('table-active', this.checked);
                updateInfoPilih();
            });

            $(document).on('click', '#tableKeluar tbody tr', function(e) {
                if ($(e.target).is('input')) return;
                const chk = $(this).find('.chk-keluar');
                if (!chk.length || chk.prop('disabled')) return;
                chk.prop('checked', !chk.prop('checked')).trigger('change');
            });

            $('#btnResetPilih').on('click', function() {
                selectedKeluar.clear();
                Object.keys(detailKeluar).forEach(k => delete detailKeluar[k]);
                renderKeluarList();
            });

            $('#btnProses').on('click', function() {
                if (!selectedKeluar.size) {
                    showToast('Centang minimal 1 barang', 'warning');
                    return;
                }
                renderProses();
                $('#keluarStep1').addClass('d-none');
                $('#formStockKeluar').removeClass('d-none');
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });

            $('#btnKembali, #btnBatalProses').on('click', function() {
                simpanDetail();
                tampilStep1();
            });

            $(document).on('input', '.qty-input', updateScreening);

            $(document).on('change', '.bukti-input', function() {
                const img = $(this).closest('td').find('.bukti-preview-row');
                const f = this.files[0];
                if (f) {
                    img.attr('src', URL.createObjectURL(f)).removeClass('d-none');
                } else {
                    img.addClass('d-none').attr('src', '');
                }
                updateScreening();
            });

            $(document).on('click', '.btnHapusProses', function() {
                const tr = $(this).closest('tr');
                const id = tr.data('id');
                selectedKeluar.delete(String(id));
                delete detailKeluar[id];
                tr.remove();
                if (!selectedKeluar.size) {
                    tampilStep1();
                    return;
                }
                updateScreening();
            });

            function kirimKeluar(fd) {
                const $btn = $('#btnCatatKeluar');
                $btn.prop('disabled', true);
                showLoading();
                $.ajax({
                    url: "{{ route('office.stockOpname.storeKeluar') }}",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    },
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        showToast(response.message || 'Pengambilan barang berhasil dicatat');
                        selectedKeluar.clear();
                        Object.keys(detailKeluar).forEach(k => delete detailKeluar[k]);
                        $('#tableProses tbody').html('');
                        $('#formStockKeluar').addClass('d-none');
                        $('#keluarStep1').removeClass('d-none');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal mencatat pengambilan barang'), 'error');
                        hideLoading();
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            }

            $('#formStockKeluar').off('submit').on('submit', function(e) {
                e.preventDefault();

                const rows = $('#tableProses tbody tr');
                if (!rows.length) {
                    showToast('Tidak ada barang untuk diproses', 'warning');
                    return;
                }

                const fd = new FormData();
                let valid = true;

                rows.each(function(i) {
                    const row = $(this);
                    const id = row.data('id');
                    const item = dataBarang.find(b => String(b.id) === String(id));
                    const nama = item ? item.nama_barang : '';
                    const stock = item ? Number(item.stock_sekarang) : 0;
                    const qty = parseInt(row.find('.qty-input').val());
                    const file = row.find('.bukti-input')[0].files[0];

                    if (!qty || qty <= 0) {
                        showToast(`Jumlah diambil untuk "${nama}" harus diisi`, 'warning');
                        valid = false;
                        return false;
                    }
                    if (qty > stock) {
                        showToast(`Jumlah diambil untuk "${nama}" melebihi stock yang ada`,
                            'error');
                        valid = false;
                        return false;
                    }
                    if (!file) {
                        showToast(`Foto bukti "${nama}" wajib diambil`, 'warning');
                        valid = false;
                        return false;
                    }

                    fd.append(`items[${i}][barang_id]`, id);
                    fd.append(`items[${i}][qty_keluar]`, qty);
                    fd.append(`items[${i}][notes_keluar]`, row.find('.notes-input').val() || '');
                    fd.append(`items[${i}][bukti]`, file);
                });

                if (!valid) return;

                kirimKeluar(fd);
            });

            $('#lightboxOverlay').appendTo('body');
            document.getElementById('lightboxOverlay').addEventListener('focusin', function(e) {
                e.stopPropagation();
            });

            function openLightbox(src, caption) {
                if (!src) return;
                $('#lightboxImg').attr('src', src);
                $('#lightboxCaption').text(caption || '');
                $('#lightboxOverlay').addClass('show');
            }

            function closeLightbox() {
                $('#lightboxOverlay').removeClass('show');
                $('#lightboxImg').removeAttr('src');
            }

            function captionFor(el) {
                const tr = $(el).closest('tr');
                if (!tr.length) return '';
                const nama = tr.find('.item-head').clone().children().remove().end().text().trim();
                const qty = tr.find('.qty-input').val() || '0';
                return `${nama} · diambil ${qty}`;
            }

            $(document).on('click', '.bukti-preview-row', function() {
                openLightbox($(this).attr('src'), captionFor(this));
            });

            $(document).on('click', '.bukti-thumb', function() {
                openLightbox($(this).data('src'), '');
            });

            $(document).on('click', '.lb-open', function() {
                openLightbox($(this).attr('src'), $(this).attr('data-caption') || '');
            });

            $('#lightboxClose').on('click', closeLightbox);

            $('#lightboxOverlay').on('click', function(e) {
                if (e.target.id !== 'lightboxImg') closeLightbox();
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && $('#lightboxOverlay').hasClass('show')) {
                    e.stopPropagation();
                    closeLightbox();
                }
            }, true);

            reloadTableStock();
            loadLog();
        });
    </script>
@endsection