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
        }

        .editable {
            cursor: pointer;
            min-width: 120px;
        }

        .editable:hover {
            background: #f8fafc;
        }

        .saving {
            background: #fff3cd !important;
        }

        .saved {
            background: #d1e7dd !important;
        }

        .table-responsive {
            overflow-x: auto;
        }

        td[contenteditable=true]:empty:before {
            content: attr(data-placeholder);
            color: #adb5bd;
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

        .editable {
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

        #tableKeluar tr.table-active td {
            background: #eef5ff;
        }

        @media (max-width: 768px) {
            .editable {
                min-width: 100px !important;
                max-width: 200px;
                white-space: normal !important;
                word-break: break-word;
            }
        }

        .tab-content,
        .tab-pane {
            min-width: 0;
        }

        .stock-card {
            max-width: 100%;
            overflow: hidden;
        }

        .table-responsive {
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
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

        @media (max-width: 768px) {
            .stock-card {
                padding: 12px;
                border-radius: 12px;
            }

            #filterStock,
            #filterLog,
            #filterKeluar,
            #filterSemuaKeluar,
            #searchKeluar,
            #tglDariKeluar,
            #tglSampaiKeluar {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
            }

            .filter-bar>*,
            .filter-bar>div>* {
                flex: 1 1 100%;
            }

            .filter-bar .btn {
                width: 100%;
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
            }

            .dt-container .pagination {
                flex-wrap: wrap;
                justify-content: flex-start;
            }

            .table th,
            .table td {
                font-size: 13px;
            }

            .modal-dialog {
                margin: .5rem;
            }
        }
    </style>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Stock Opname Barang</h4>
            <small class="text-muted">
                {{ now()->translatedFormat('l, d F Y') }}
            </small>
        </div>
    </div>
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#home" type="button"
                role="tab" aria-controls="home" aria-selected="true">Tabel Stock</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button"
                role="tab" aria-controls="profile" aria-selected="false">Log Stock</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="keluar-tab" data-bs-toggle="tab" data-bs-target="#keluar" type="button"
                role="tab" aria-controls="keluar" aria-selected="false">Form Stock Keluar</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="semuakeluar-tab" data-bs-toggle="tab" data-bs-target="#semuakeluar" type="button"
                role="tab" aria-controls="semuakeluar" aria-selected="false">Riwayat Barang Keluar</button>
        </li>
    </ul>
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active" id="home" role="tabpanel" aria-labelledby="home-tab">
            <div class="filter-bar d-flex gap-2 mb-2 flex-wrap align-items-center">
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
            <div class="stock-card">
                <div class="table-responsive">
                    <table id="tableStock" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Stock Awal</th>
                                <th>Stock Masuk</th>
                                <th>Stock Keluar</th>
                                <th>Stock Sekarang</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th>Notes</th>
                                <th>PIC</th>
                                <th>Updated</th>
                                <th>Bukti</th>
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
            <div class="filter-bar d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <select id="filterLog" class="form-select" style="width:auto;min-width:200px"></select>
                <div class="d-flex gap-2 flex-wrap">
                    <div class="dropdown d-inline-block">
                        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-cogs"></i> Actions
                        </button>

                        <ul class="dropdown-menu">
                            <li>
                                <button type="button" class="dropdown-item text-warning" data-bs-toggle="modal"
                                    data-bs-target="#modalCleanLog">
                                    <i class="fas fa-broom me-2"></i> Clean Up Log
                                </button>
                            </li>

                            <li>
                                <a href="{{ route('office.stockOpname.exportLogExcel') }}"
                                    class="dropdown-item text-success">
                                    <i class="fas fa-file-excel me-2"></i> Export Log Excel
                                </a>
                            </li>

                            <li>
                                <a href="{{ route('office.stockOpname.exportLogPdf') }}"
                                    class="dropdown-item text-danger">
                                    <i class="fas fa-file-pdf me-2"></i> Export Log PDF
                                </a>
                            </li>
                        </ul>
                    </div>
                    <button id="refreshButton" class="btn btn-light">
                        Refresh
                    </button>
                </div>
            </div>
            <div class="stock-card">
                <div class="table-responsive">
                    <table id="tableLog" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Update</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Nilai Sebelumnya</th>
                                <th>Nilai Hari Ini</th>
                                <th>Selisih</th>
                                <th>Notes</th>
                                <th>PIC</th>
                                <th>Bukti</th>
                            </tr>
                        </thead>
                        <tbody id="tableStockOpnameLog"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="keluar" role="tabpanel" aria-labelledby="keluar-tab">
            <div class="stock-card">
                <div id="keluarStep1">
                    <div class="filter-bar d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                        <h6 class="mb-0">Pilih Barang yang Keluar</h6>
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
                                    <th width="8%">Pilih</th>
                                    <th>Barang</th>
                                    <th>Kategori</th>
                                    <th>Stock Saat Ini</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2 mt-3 flex-wrap">
                        <span id="infoPilih" class="text-muted small">0 barang dipilih</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary" id="btnResetPilih">
                                <i class="fas fa-undo"></i> Reset Pilihan
                            </button>
                            <button type="button" class="btn btn-primary" id="btnProses" disabled>
                                <i class="fas fa-arrow-right"></i> Proses (0)
                            </button>
                        </div>
                    </div>
                </div>

                <form id="formStockKeluar" class="d-none" enctype="multipart/form-data">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Isi Detail Stock Keluar</h6>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnKembali">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle" id="tableProses">
                            <thead>
                                <tr>
                                    <th width="26%">Barang</th>
                                    <th width="12%">Stock Saat Ini</th>
                                    <th width="13%">Jumlah Keluar</th>
                                    <th width="20%">Keterangan</th>
                                    <th width="24%">Bukti (Foto Kamera)</th>
                                    <th width="5%"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-secondary" id="btnBatalProses">Kembali</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-paper-plane"></i> Catat Semua Keluar
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="tab-pane fade" id="semuakeluar" role="tabpanel" aria-labelledby="semuakeluar-tab">
            <div class="filter-bar d-flex gap-2 mb-3 flex-wrap align-items-end">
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
                <button type="button" class="btn btn-light" id="btnResetTglKeluar">Reset Tanggal</button>
                <button type="button" class="btn btn-light ms-md-auto" id="btnRefreshSemuaKeluar">Refresh</button>
            </div>
            <div class="stock-card">
                <div id="ringkasanSemuaKeluar" class="text-muted small mb-3"></div>
                <div class="table-responsive">
                    <table id="tableSemuaKeluar" class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>No Nota</th>
                                <th>PIC</th>
                                <th>Jumlah Item</th>
                                <th>Total Qty</th>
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
        <div class="modal-dialog">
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
                            <input type="number" name="stock_awal" class="form-control" required>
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
                            <label>PIC</label>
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
                            <label>Bukti Stock Awal <span class="text-danger">*</span></label>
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
        <div class="modal-dialog">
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
                            <input type="number" name="stock_awal" id="edit_stock_awal" class="form-control" required>
                        </div>
                        <div class="form-group mt-3">
                            <label>Stock Masuk</label>
                            <input type="number" name="stock_masuk" id="edit_stock_masuk" class="form-control"
                                required>
                        </div>
                        <div class="form-group mt-3">
                            <label>Stock Keluar</label>
                            <input type="number" name="stock_keluar" id="edit_stock_keluar" class="form-control"
                                required>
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
                            <label>Notes</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group mt-3">
                            <label>PIC</label>
                            <select name="pic" id="edit_pic" class="form-select">
                                @foreach ($karyawan as $k)
                                    <option value="{{ $k->kode_karyawan }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mt-3">
                            <label>Bukti <small class="text-muted">(wajib jika Stock Awal diubah)</small></label>
                            <input type="file" name="bukti" id="edit_bukti" class="form-control" accept="image/*"
                                capture="environment">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Update</button>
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
                        <h5 class="modal-title">Clean Up Log</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">Pilih filter log yang ingin dihapus.</div>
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
                        <button type="submit" class="btn btn-danger">Hapus Log</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="toastNotification" class="toast-notification"></div>

    <!-- Upload bukti (untuk inline stock masuk & baseline) -->
    <div class="modal fade" id="modalBukti" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formBukti">
                    <div class="modal-header">
                        <h5 class="modal-title">Upload Bukti</h5>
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

    <!-- Lihat bukti -->
    <div class="modal fade" id="modalPreviewBukti" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bukti</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="previewBuktiImg" class="img-fluid rounded">
                </div>
                <div class="modal-footer">
                    <a id="previewBuktiOpen" target="_blank" class="btn btn-outline-secondary btn-sm">
                        Buka ukuran penuh
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailNota" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Detail Nota Keluar</h5>
                        <small class="text-muted" id="detailNotaInfo"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                    <th>Bukti</th>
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
            const URL_PDF_TPL = "{{ route('office.stockOpname.notaPdf', ['noNota' => '__NOTA__']) }}";
            const urlPdfNota = (no) => URL_PDF_TPL.replace('__NOTA__', encodeURIComponent(no));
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
                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${esc(item.kode_barang)}</td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="nama_barang">${esc(item.nama_barang)}</td>
                            <td><span class="badge bg-light text-dark border">${numberFormat(item.stock_awal)}</span></td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="stock_masuk" data-placeholder="Isi stock masuk">${item.stock_masuk}</td>
                            <td><span class="badge bg-secondary text-white">${numberFormat(item.stock_keluar)}</span></td>
                            <td><span class="badge bg-primary">${numberFormat(item.stock_sekarang)}</span></td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="kategori">${esc(item.kategori)}</td>
                            <td class="editable" contenteditable="true" data-id="${item.id}" data-field="satuan">${esc(item.satuan)}</td>
                            <td class="editable" style="min-width: 300px; max-width: 300px; white-space: normal;" contenteditable="true" data-id="${item.id}" data-field="notes" data-placeholder="Kosong">${esc(item.notes)}</td>
                            <td>${esc(item.picData?.nama_lengkap)}</td>
                            <td>${item.updated_at ? moment(item.updated_at).locale('id').fromNow() : '-'}</td>
                            <td>${buktiCell(item.bukti_url)}</td>
                            <td>
                                <div class="input-group mb-3">
                                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Action</button>
                                    <ul class="dropdown-menu">
                                        <li><button type="button" class="dropdown-item btnEdit" data-bs-toggle="modal" data-bs-target="#modalEditBarang" data-id="${item.id}" data-kode="${esc(item.kode_barang)}" data-nama="${esc(item.nama_barang)}" data-stock_awal="${item.stock_awal}" data-stock_masuk="${item.stock_masuk}" data-stock_keluar="${item.stock_keluar}" data-kategori="${esc(item.kategori)}" data-satuan="${esc(item.satuan)}" data-notes="${esc(item.notes)}" data-pic="${esc(item.pic)}"><i class="fas fa-edit"></i> Edit</button></li>
                                        <li><button type="button" class="dropdown-item btnSyncBaseline" data-id="${item.id}" data-stock="${item.stock_awal}"><i class="fas fa-sync"></i> Jadikan Baseline</button></li>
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
                    responsive: true,
                    ordering: true,
                    destroy: true,
                    language: {
                        search: "Cari:",
                        lengthMenu: "Tampilkan _MENU_ data",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                        paginate: {
                            previous: "Sebelumnya",
                            next: "Selanjutnya"
                        },
                        zeroRecords: "Data tidak ditemukan",
                        emptyTable: "Belum ada data stock opname pada kategori ini"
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
                            <td>${esc(item.nama_barang)}<div class="small text-muted">${esc(item.kode_barang)}</div></td>
                            <td>${esc(item.kategori)}</td>
                            <td><span class="badge bg-light text-dark border">${numberFormat(item.stock_sekarang)}</span>${habis ? ' <span class="badge bg-danger">Habis</span>' : ''}</td>
                        </tr>`;
                });

                $('#tableKeluar tbody').html(html ||
                    '<tr><td colspan="4" class="text-center text-muted py-4">Tidak ada barang</td></tr>');
                updateInfoPilih();
            }

            function updateInfoPilih() {
                const n = selectedKeluar.size;
                $('#infoPilih').text(`${n} barang dipilih`);
                $('#btnProses').prop('disabled', n === 0).html(`<i class="fas fa-arrow-right"></i> Proses (${n})`);
            }

            function renderProses() {
                let html = '';
                dataBarang.filter(b => selectedKeluar.has(String(b.id))).forEach(function(item) {
                    const d = detailKeluar[item.id] || {};
                    html += `
                        <tr data-id="${item.id}">
                            <td>${esc(item.nama_barang)}<div class="small text-muted">${esc(item.kode_barang)} · ${esc(item.kategori)}</div></td>
                            <td><span class="badge bg-light text-dark border">${numberFormat(item.stock_sekarang)}</span></td>
                            <td><input type="number" class="form-control qty-input" min="1" max="${item.stock_sekarang}" value="${esc(d.qty)}" placeholder="0" required></td>
                            <td><input type="text" class="form-control notes-input" maxlength="255" value="${esc(d.notes)}" placeholder="Opsional"></td>
                            <td><input type="file" class="form-control bukti-input" accept="image/*" capture="environment" required></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger btnHapusProses" title="Batalkan barang ini"><i class="fas fa-times"></i></button></td>
                        </tr>`;
                });
                $('#tableProses tbody').html(html);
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
                            showToast('Stock masuk harus angka positif', 'error');
                            cell.text(oldValue);
                            cell.removeClass('saving');
                            return;
                        }

                        const prev = oldValue;
                        cell.addClass('saving');

                        askBukti(
                            `Ubah Stock Masuk dari ${prev} menjadi ${numVal}. Upload bukti untuk melanjutkan.`,
                            "{{ route('office.stockOpname.inlineUpdate') }}", {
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
                        url: "{{ route('office.stockOpname.inlineUpdate') }}",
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
                            showToast(errMsg(xhr, 'Gagal update data'), 'error');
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

            function renderLog() {
                const kat = $('#filterLog').val();
                const list = dataLog.filter(l => !kat || l.barang?.kategori === kat);
                let html = '';

                const jenisMap = {
                    masuk: '<span class="badge bg-success">Masuk</span>',
                    keluar: '<span class="badge bg-danger">Keluar</span>',
                    awal: '<span class="badge bg-info text-dark">Stock Awal</span>'
                };

                list.forEach(function(item, index) {
                    const jenisLabel = jenisMap[item.jenis_transaksi] ?? esc(item.jenis_transaksi);

                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${item.updated_at ? moment(item.updated_at).locale('id').format('DD MMMM YYYY HH:mm') : '-'}</td>
                            <td>${esc(item.barang?.nama_barang ?? '-')}</td>
                            <td>${jenisLabel}</td>
                            <td>${item.stock_sebelumnya ?? 0}</td>
                            <td>${item.stock_hari_ini ?? 0}</td>
                            <td>${item.selisih ?? 0}</td>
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
                    responsive: true,
                    ordering: true,
                    language: {
                        search: "Cari:",
                        lengthMenu: "Tampilkan _MENU_ data",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                        paginate: {
                            previous: "Sebelumnya",
                            next: "Selanjutnya"
                        },
                        zeroRecords: "Data tidak ditemukan",
                        emptyTable: "Belum ada log pada kategori ini"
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
                        showToast('Gagal memuat riwayat nota', 'error');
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

                let totalItem = 0, totalQty = 0, html = '';

                list.forEach(function(n, index) {
                    totalItem += n.total_item;
                    totalQty += n.total_qty;
                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td data-order="${moment(n.tanggal).valueOf()}">${moment(n.tanggal).locale('id').format('DD MMMM YYYY HH:mm')}</td>
                            <td><span class="badge bg-light text-dark border">${esc(n.no_nota)}</span></td>
                            <td>${esc(n.pic ?? '-')}</td>
                            <td>${numberFormat(n.total_item)} barang</td>
                            <td><span class="badge bg-danger">${numberFormat(n.total_qty)}</span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary btnDetailNota" data-nota="${esc(n.no_nota)}">
                                    <i class="fas fa-eye"></i> Detail
                                </button>
                                <a href="${urlPdfNota(n.no_nota)}" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-file-pdf"></i> Nota
                                </a>
                            </td>
                        </tr>`;
                });

                $('#ringkasanSemuaKeluar').html(
                    `<strong>${numberFormat(list.length)}</strong> nota keluar, <strong>${numberFormat(totalItem)}</strong> item barang, total <strong>${numberFormat(totalQty)}</strong> unit`
                );

                if ($.fn.DataTable.isDataTable('#tableSemuaKeluar')) {
                    $('#tableSemuaKeluar').DataTable().clear().destroy();
                }
                $('#tableSemuaKeluarBody').html(html);

                $('#tableSemuaKeluar').DataTable({
                    destroy: true,
                    pageLength: 10,
                    responsive: true,
                    ordering: true,
                    order: [],
                    language: {
                        search: "Cari:",
                        lengthMenu: "Tampilkan _MENU_ data",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                        paginate: { previous: "Sebelumnya", next: "Selanjutnya" },
                        zeroRecords: "Data tidak ditemukan",
                        emptyTable: "Belum ada nota keluar pada filter ini"
                    }
                });
            }

            $(document).on('click', '.btnDetailNota', function() {
                const nota = dataNota.find(n => n.no_nota === String($(this).data('nota')));
                if (!nota) return;

                $('#detailNotaInfo').text(
                    `${nota.no_nota} · ${moment(nota.tanggal).locale('id').format('DD MMMM YYYY HH:mm')} · PIC: ${nota.pic ?? '-'}`
                );
                $('#detailNotaPdf').attr('href', urlPdfNota(nota.no_nota));

                $('#detailNotaBody').html(nota.items.map((it, i) => `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${esc(it.kode ?? '-')}</td>
                        <td>${esc(it.nama ?? '-')}</td>
                        <td>${esc(it.kategori ?? '-')}</td>
                        <td><span class="badge bg-danger">${numberFormat(it.qty)}</span> ${esc(it.satuan ?? '')}</td>
                        <td>${esc(it.notes ?? '-')}</td>
                        <td>${buktiCell(it.bukti_url)}</td>
                    </tr>`).join(''));

                $('#modalDetailNota').modal('show');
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
                        showToast('Gagal memuat log', 'error');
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
                        showToast('Data & bukti berhasil disimpan');
                        if (p.onSuccess) p.onSuccess();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal menyimpan'), 'error');
                        hideLoading();
                    }
                });
            });

            $(document).on('click', '.bukti-thumb', function() {
                const src = $(this).data('src');
                $('#previewBuktiImg').attr('src', src);
                $('#previewBuktiOpen').attr('href', src);
                $('#modalPreviewBukti').modal('show');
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

            $(document).on('click', '.btnEdit', function() {
                $('#edit_id').val($(this).data('id'));
                $('#edit_kode_barang').val($(this).data('kode'));
                $('#edit_nama_barang').val($(this).data('nama'));
                $('#edit_stock_awal').val($(this).data('stock_awal')).data('orig', $(this).data(
                    'stock_awal'));
                $('#edit_stock_masuk').val($(this).data('stock_masuk'));
                $('#edit_stock_keluar').val($(this).data('stock_keluar'));
                $('#edit_kategori').val($(this).data('kategori'));
                $('#edit_satuan').val($(this).data('satuan'));
                $('#edit_notes').val($(this).data('notes'));
                $('#edit_pic').val($(this).data('pic'));
                $('#edit_bukti').val('');
            });

            $('#formEditBarang').off('submit').on('submit', function(e) {
                e.preventDefault();

                const berubah = parseInt($('#edit_stock_awal').val()) !== parseInt($('#edit_stock_awal')
                    .data('orig'));
                if (berubah && !$('#edit_bukti')[0].files.length) {
                    showToast('Stock awal diubah, bukti wajib diupload', 'warning');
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
                        showToast('Data berhasil diupdate');
                        $('#modalEditBarang').modal('hide');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal update data'), 'error');
                        hideLoading();
                    }
                });
            });

            $(document).on('click', '.btnSyncBaseline', function() {
                askBukti(
                    'Jadikan stock ini sebagai baseline. Upload bukti untuk melanjutkan.',
                    "{{ route('office.stockOpname.syncBaseline') }}", {
                        id: $(this).data('id'),
                        stock_awal: $(this).data('stock')
                    },
                    null,
                    function() {
                        reloadTableStock();
                        reloadLogTable();
                    }
                );
            });

            $(document).on('click', '.btnDelete', function() {
                if (!confirm('Hapus barang ini?')) return;

                let id = $(this).data('id');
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
            });

            $('#formCleanLog').off('submit').on('submit', function(e) {
                e.preventDefault();

                if (!confirm(
                        'Yakin ingin menghapus log stock opname? Data yang dihapus tidak bisa dikembalikan!'
                    )) {
                    return;
                }

                showLoading();

                $.ajax({
                    url: "{{ route('office.stockOpname.cleanLog') }}",
                    type: "POST",
                    data: $(this).serialize(),
                    success: function(response) {
                        showToast(response.message || 'Log berhasil dihapus');
                        $('#modalCleanLog').modal('hide');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal menghapus log'), 'error');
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
            });

            $('#btnKembali, #btnBatalProses').on('click', function() {
                simpanDetail();
                tampilStep1();
            });

            $(document).on('click', '.btnHapusProses', function() {
                const tr = $(this).closest('tr');
                const id = tr.data('id');
                selectedKeluar.delete(String(id));
                delete detailKeluar[id];
                tr.remove();
                if (!selectedKeluar.size) tampilStep1();
            });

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
                        showToast(`Jumlah keluar "${nama}" harus diisi`, 'warning');
                        valid = false;
                        return false;
                    }
                    if (qty > stock) {
                        showToast(`Jumlah keluar "${nama}" melebihi stock tersedia`, 'error');
                        valid = false;
                        return false;
                    }
                    if (!file) {
                        showToast(`Bukti "${nama}" wajib difoto`, 'warning');
                        valid = false;
                        return false;
                    }

                    fd.append(`items[${i}][barang_id]`, id);
                    fd.append(`items[${i}][qty_keluar]`, qty);
                    fd.append(`items[${i}][notes_keluar]`, row.find('.notes-input').val() || '');
                    fd.append(`items[${i}][bukti]`, file);
                });

                if (!valid) return;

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
                        showToast(response.message || 'Stock keluar berhasil dicatat');
                        selectedKeluar.clear();
                        Object.keys(detailKeluar).forEach(k => delete detailKeluar[k]);
                        $('#tableProses tbody').html('');
                        $('#formStockKeluar').addClass('d-none');
                        $('#keluarStep1').removeClass('d-none');
                        reloadTableStock();
                        reloadLogTable();
                    },
                    error: function(xhr) {
                        showToast(errMsg(xhr, 'Gagal mencatat stock keluar'), 'error');
                        hideLoading();
                    }
                });
            });

            reloadTableStock();
            loadLog();
        });
    </script>
@endsection
