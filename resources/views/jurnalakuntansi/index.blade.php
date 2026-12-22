@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        {{-- Modal Detail Net Sales --}}
        <div class="modal fade" id="detailNetSalesModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5>Detail Net Sales</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="detailNetSalesContent">Loading...</div>
                </div>
            </div>
        </div>

        {{-- Modal Detail Pengajuan Barang --}}
        <div class="modal fade" id="detailPengajuanModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5>Detail Pengajuan Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="detailPengajuanContent">Loading...</div>
                </div>
            </div>
        </div>

        {{-- Modal Detail Surat Perjalanan (BARU) --}}
        <div class="modal fade" id="detailSuratPerjalananModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5>Detail Surat Perjalanan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="detailSuratPerjalananContent">Loading...</div>
                </div>
            </div>
        </div>

        {{-- Modal Edit Jurnal --}}
        <div class="modal fade" id="editJurnalModal" tabindex="-1" aria-labelledby="editJurnalModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editJurnalModalLabel">Edit Jurnal Akuntansi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editJurnalForm">
                            @csrf
                            @method('PUT')
                            <input type="hidden" id="edit_id" name="id">
                            <div class="mb-3">
                                <label for="edit_tanggal_transaksi" class="form-label">Tanggal Transaksi</label>
                                <input type="date" class="form-control" id="edit_tanggal_transaksi" name="tanggal_transaksi"
                                    required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_keterangan" class="form-label">Keterangan</label>
                                <textarea class="form-control" id="edit_keterangan" name="keterangan" rows="3"
                                    required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="no_akun" class="form-label">No Akun</label>
                                <select class="form-control select2" id="no_akun" name="no_akun" style="width: 75%">
                                    <option value="" selected>Pilih No Akun</option>
                                    @foreach ($no_akun as $data)
                                        <option value="{{ $data->no }}">{{ $data->no }} - {{ $data->nama_akun }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_debit" class="form-label">Debit (Rp)</label>
                                    <input type="number" class="form-control" id="edit_debit" name="debit" min="0"
                                        step="0.01" value="0" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_kredit" class="form-label">Kredit (Rp)</label>
                                    <input type="number" class="form-control" id="edit_kredit" name="kredit" min="0"
                                        step="0.01" value="0" required>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" id="btn-update-jurnal">Simpan Perubahan</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Tambah Petty Cash --}}
        <div class="modal fade" id="tambahPettyCashModal" tabindex="-1" aria-labelledby="tambahPettyCashModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="tambahPettyCashModalLabel">Tambah Data Kas Kecil</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="tambahPettyCashForm">
                            @csrf
                            <div class="mb-3">
                                <label for="pettycash_tanggal" class="form-label">Tanggal Transaksi</label>
                                <input type="date" class="form-control" id="pettycash_tanggal" name="tanggal_transaksi"
                                    required>
                            </div>
                            <div class="mb-3">
                                <label for="pettycash_keterangan" class="form-label">Keterangan</label>
                                <textarea class="form-control" id="pettycash_keterangan" name="keterangan" rows="3"
                                    placeholder="Contoh: Pembelian galon air minum" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="no_akun" class="form-label">No Akun</label>
                                <select class="form-control input-pettycash" id="no_akun" name="no_akun">
                                    <option value="" selected>Pilih No Akun</option>
                                    @foreach ($no_akun as $data)
                                        <option value="{{ $data->no }}">{{ $data->no }} - {{ $data->nama_akun }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="pettycash_tipe" class="form-label">Tipe Transaksi</label>
                                <select class="form-control" id="pettycash_tipe" name="tipe_transaksi" required>
                                    <option value="" disabled selected>-- Pilih Tipe --</option>
                                    <option value="debit">Pemasukan (Debit)</option>
                                    <option value="kredit">Pengeluaran (Kredit)</option>
                                    <!-- Tambahkan Opsi Ini -->
                                    <option value="debit_kredit">Keduanya (Debit & Kredit)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="pettycash_nominal" class="form-label">Nominal (Rp)</label>
                                <input type="number" class="form-control" id="pettycash_nominal" name="nominal" min="1"
                                    step="0.01" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" id="btn-simpan-pettycash">Simpan Kas Kecil</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Import Excel --}}
        <div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="importExcelModalLabel">Import Data Jurnal (Excel)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="importExcelForm" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="file_excel" class="form-label">Pilih File Excel (.xlsx, .xls, .csv)</label>
                                <input class="form-control" type="file" id="file_excel" name="file"
                                    accept=".xlsx, .xls, .csv" required>
                                <div class="form-text text-muted mt-2">
                                    <b>Format Kolom Wajib (Kiri ke Kanan):</b><br>
                                    1. No (Kosongkan untuk Auto-Generate)<br>
                                    2. Tanggal Transaksi<br>
                                    3. Keterangan<br>
                                    4. Cat. (No Akun)<br>
                                    5. Debit (Rp)<br>
                                    6. Kredit (Rp)<br>
                                    <i>*Baris pertama pada file akan diabaikan (sebagai Header).</i><br>
                                    <i>*Pastikan format file sesuai dengan template yang tersedia.</i>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <a href="{{ asset('templates/dummy_jurnal_akuntansi.xlsx') }}" download class="btn btn-success" target="_blank">Templates</a>
                        <button type="button" class="btn btn-success" id="btn-submit-import">Mulai Import</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Export --}}
        <div class="modal fade" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exportModalLabel">Export Data Jurnal Akuntansi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('jurnalakuntansi.export') }}" method="GET" target="_blank">
                        <div class="modal-body">
                            <input type="hidden" name="format_export" value="preview">
                            <div class="mb-3">
                                <label for="tipe_periode" class="form-label">Tipe Periode</label>
                                <select class="form-select" id="tipe_periode" name="tipe_periode" required>
                                    <option value="harian">Per Hari</option>
                                    <option value="mingguan">Per Minggu</option>
                                    <option value="bulanan" selected>Per Bulan</option>
                                    <option value="triwulan">Per Triwulan</option>
                                    <option value="tahunan">Per Tahun</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="tanggal_acuan" class="form-label">Tanggal Acuan</label>
                                <input type="date" class="form-control" id="tanggal_acuan" name="tanggal_acuan"
                                    value="{{ \Carbon\Carbon::now()->format('Y-m-d') }}" required>
                                <small class="text-muted">Sistem akan otomatis menghitung rentang awal dan akhir periode
                                    berdasarkan tanggal acuan ini.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary"
                                onclick="$('#exportModal').modal('hide');">Tampilkan Preview</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Master No Akun --}}
        <div class="modal fade" id="masterNoAkunModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title">Manajemen Master No Akun</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 d-flex gap-2">
                            <button class="btn btn-primary btn-sm" onclick="openFormNoAkun()">+ Tambah Akun</button>
                            <button class="btn btn-success btn-sm" onclick="$('#importNoAkunModal').modal('show')">Import
                                Excel</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="tableNoAkun" style="width: 100%">
                                <thead class="table-secondary">
                                    <tr>
                                        <th>No Akun</th>
                                        <th>Nama Akun</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Form No Akun --}}
        <div class="modal fade" id="formNoAkunModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="titleFormNoAkun">Tambah No Akun</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="noAkunForm">
                        @csrf
                        <input type="hidden" name="_method" id="methodNoAkun" value="POST">
                        <input type="hidden" id="id_no_akun">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nomor Akun</label>
                                <input type="text" class="form-control" id="form_no_akun" name="no" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Akun</label>
                                <input type="text" class="form-control" id="form_nama_akun" name="nama_akun" required>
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

        {{-- Modal Import No Akun --}}
        <div class="modal fade" id="importNoAkunModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Import Master No Akun</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="formImportNoAkun" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">File Excel</label>
                                <input type="file" class="form-control" name="file_no_akun" id="file_no_akun"
                                    accept=".xlsx, .xls, .csv" required>
                                <small class="text-muted mt-2 d-block">Format: Kolom A (No Akun), Kolom B (Nama Akun). Baris
                                    1 diabaikan sebagai header.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success">Mulai Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal Otomatisasi Jurnal --}}
        <div class="modal fade" id="otomatisasiJurnalModal" tabindex="-1" aria-labelledby="otomatisasiJurnalModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="otomatisasiJurnalModalLabel">Otomatisasi Jurnal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="otomatisasiJurnalForm">
                            @csrf
                            <div class="mb-3">
                                <label for="otomatisasi_waktu" class="form-label">Waktu</label>
                                <input type="month" class="form-control" id="otomatisasi_waktu" name="waktu" required>
                            </div>
                            <div class="mb-3">
                                <label for="tipe_otomatisasi" class="form-label">Jurnal</label>
                                <select class="form-control" id="tipe_otomatisasi" name="tipe_otomatisasi" required>
                                    <option value="">Pilih Jurnal</option>
                                    <option value="pengajuan_barang">Pengajuan Barang</option>
                                    <option value="net_sales">Net Sales</option>
                                    <option value="surat_perjalanan">Surat Perjalanan</option> {{-- BARU --}}
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" id="btn-otomatisasi">Otomatisasi</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Detail Jurnal Utama --}}
        <div class="modal fade" id="detailJurnalModal" tabindex="-1" aria-labelledby="detailJurnalModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="detailJurnalModalLabel">{{ __('Detail Jurnal Akuntansi') }}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="detailJurnalBody"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Pilih Karyawan untuk PDF --}}
        <div class="modal fade" id="pdfJurnalModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Cetak PDF Jurnal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Pilih Karyawan</label>
                            <select class="form-control" id="pdf_karyawan_id">
                                <option value="">-- Pilih Karyawan --</option>
                                @foreach ($karyawan as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Input Karyawan</label>
                            <input type="text" name="orang_luar" id="orang_luar" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-danger" id="btn-cetak-pdf">
                            <img src="{{ asset('icon/file-text.svg') }}" width="16px"> Cetak PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Export KK (Manual Multi-Select) --}}
        <div class="modal fade" id="exportKKModal" tabindex="-1" aria-labelledby="exportKKModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exportKKModalLabel">Export Kas Kecil (Pilih Manual)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="kk_start_date">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" id="kk_end_date">
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn btn-primary w-100" id="btn-apply-kk-filter">
                                    <span class="spinner-border spinner-border-sm d-none" id="kk-filter-spinner"></span>
                                    Terapkan Filter
                                </button>
                            </div>
                        </div>

                        <div class="mb-2 d-flex justify-content-between align-items-center">
                            <small class="text-muted">Ganti filter lalu klik "Terapkan Filter" untuk memuat data lain. Data yang sudah dicentang tidak akan hilang walau filter diganti.</small>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="btn-reset-kk-selection">Reset Pilihan</button>
                        </div>

                        <select class="form-control" id="kkMultiSelect" multiple="multiple" style="width: 100%"></select>

                        <div class="mt-2">
                            <span class="badge bg-primary" id="kk-selected-count">0 data dipilih</span>
                        </div>

                        <h6 class="fw-bold mb-3">Konfigurasi Saldo Manual</h6>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label">Saldo Awal (Rp)</label>
                                <input type="number" class="form-control" id="kk_saldo_awal" min="0" step="0.01" value="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kas Masuk (Rp)</label>
                                <input type="number" class="form-control" id="kk_kas_masuk" min="0" step="0.01" value="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kas Keluar (Rp)</label>
                                <input type="number" class="form-control" id="kk_kas_keluar" min="0" step="0.01" value="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Saldo Akhir (Rp)</label>
                                <input type="number" class="form-control" id="kk_saldo_akhir" min="0" step="0.01" value="0">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-danger" id="btn-export-kk-pdf" data-format="pdf">
                           Export PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Hidden form, submit ke route export yang sama tapi dengan ids[] --}}
        <form id="formExportKK" action="{{ route('jurnalakuntansi.exportPdfKK') }}" method="GET" target="_blank" class="d-none">
            <input type="hidden" name="format_export" value="kk_manual">
            <div id="kk-ids-container"></div>
        </form>

        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="d-flex justify-content-end mb-3 ">
                    <button type="button" class="btn click-primary" id="btn-tambah-pettycash">+ Tambah Kas Kecil</button>
                    <button type="button" class="btn btn-success ms-2" id="btn-import-excel">Import Excel</button>
                    <button type="button" class="btn btn-secondary ms-2" data-bs-toggle="modal"
                        data-bs-target="#exportModal">
                        <img src="{{ asset('icon/file-text.svg') }}" width="20px"> Export Laporan
                    </button>
                    <button type="button" class="btn btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#exportKKModal">
                        <img src="{{ asset('icon/file-text.svg') }}" width="20px"> Export KK
                    </button>
                    <button type="button" class="btn click-primary ms-2" id="btn-master-no-akun">Master No Akun</button>
                    <button type="button" class="btn click-primary ms-2" id="btn-otomatisasi-jurnal">Otomatisasi
                        Jurnal</button>
                </div>

                {{-- Tabel Jurnal Utama --}}
                <div class="card m-4">
                    <div class="card-body">
                        <h3 class="card-title text-center my-1">{{ __('Jurnal Akuntansi') }}</h3>
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label for="start_date" class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="start_date" name="start_date">
                            </div>
                            <div class="col-md-3">
                                <label for="end_date" class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" id="end_date" name="end_date">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button" class="btn btn-primary" id="btn-filter">Filter Data</button>
                                <button type="button" class="btn btn-secondary ms-2" id="btn-reset">Reset</button>
                            </div>
                        </div>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-striped" id="jurnaltable" style="width:100%">
                                <thead>
                                    <tr>
                                        <th scope="col">No</th>
                                        <th scope="col">No Pengajuan</th>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Keterangan</th>
                                        <th scope="col">Cat.</th>
                                        <th scope="col">Debit (Rp)</th>
                                        <th scope="col">Kredit (Rp)</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="4" style="text-align:right">Total:</th>
                                        <th id="total-debit">0</th>
                                        <th id="total-kredit">0</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tabel Pengajuan Barang Belum Dijurnal --}}
                <div class="card m-4">
                    <div class="card-body">
                        <h3 class="card-title text-center my-1 text-warning">{{ __('Pengajuan Barang Belum Dijurnal') }}
                        </h3>
                        <p class="text-center text-muted">Daftar pengajuan dengan status Selesai yang belum tercatat pada
                            Jurnal Akuntansi.</p>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-striped" id="belumjurnaltable" style="width:100%">
                                <thead>
                                    <tr>
                                        <th scope="col">Tanggal Pengajuan</th>
                                        <th scope="col">Nama Karyawan</th>
                                        <th scope="col">Tipe</th>
                                        <th scope="col">Total (Rp)</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tabel Net Sales Belum Dijurnal --}}
                <div class="card m-4">
                    <div class="card-body">
                        <h3 class="card-title text-center my-1 text-warning">{{ __('Net Sales Belum Dijurnal') }}</h3>
                        <p class="text-center text-muted">Daftar Perhitungan Net Sales dengan status Selesai yang belum
                            tercatat pada Jurnal Akuntansi.</p>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-striped" id="NSbelumjurnaltable" style="width:100%">
                                <thead>
                                    <tr>
                                        <th scope="col">Tanggal Pengajuan</th>
                                        <th scope="col">Nama Materi</th>
                                        <th scope="col">Nama Perusahaan</th>
                                        <th scope="col">Tipe</th>
                                        <th scope="col">Total (Rp)</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- TABEL BARU: Surat Perjalanan Belum Dijurnal --}}
                <div class="card m-4">
                    <div class="card-body">
                        <h3 class="card-title text-center my-1 text-warning">{{ __('Surat Perjalanan Belum Dijurnal') }}
                        </h3>
                        <p class="text-center text-muted">Daftar Surat Perjalanan dengan status Disetujui yang belum
                            tercatat pada Jurnal Akuntansi.</p>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-striped" id="SPbelumjurnaltable" style="width:100%">
                                <thead>
                                    <tr>
                                        <th scope="col">Tanggal Berangkat</th>
                                        <th scope="col">Nama Karyawan</th>
                                        <th scope="col">Divisi</th>
                                        <th scope="col">Tujuan</th>
                                        <th scope="col">Total (Rp)</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .loader {
            position: relative;
            text-align: center;
            margin: 15px auto 35px auto;
            z-index: 9999;
            display: block;
            width: 80px;
            height: 80px;
            border: 10px solid rgba(0, 0, 0, .3);
            border-radius: 50%;
            border-top-color: #000;
            animation: spin 1s ease-in-out infinite;
            -webkit-animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                -webkit-transform: rotate(360deg);
            }
        }

        @-webkit-keyframes spin {
            to {
                -webkit-transform: rotate(360deg);
            }
        }

        .modal-content {
            border-radius: 0px;
            box-shadow: 0 0 20px 8px rgba(0, 0, 0, 0.7);
        }

        .modal-backdrop.show {
            opacity: 0.75;
        }

        .loader-txt p {
            font-size: 13px;
            color: #666;
        }

        .loader-txt p small {
            font-size: 11.5px;
            color: #999;
        }

        #NSbelumjurnaltable tbody tr,
        #belumjurnaltable tbody tr,
        #SPbelumjurnaltable tbody tr {
            cursor: pointer;
        }

        #NSbelumjurnaltable tbody tr:hover,
        #belumjurnaltable tbody tr:hover,
        #SPbelumjurnaltable tbody tr:hover {
            background-color: #f5f5f5;
        }
    </style>

    @push('js')
        <script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            var dtNoAkun;

            function openFormNoAkun() {
                $('#noAkunForm')[0].reset();
                $('#id_no_akun').val('');
                $('#methodNoAkun').val('POST');
                $('#titleFormNoAkun').text('Tambah No Akun');
                $('#formNoAkunModal').modal('show');
            }

            function editNoAkun(id) {
                $.get("{{ url('/no-akun') }}/" + id + "/edit", function (res) {
                    if (res.success) {
                        $('#noAkunForm')[0].reset();
                        $('#id_no_akun').val(res.data.id);
                        $('#form_no_akun').val(res.data.no);
                        $('#form_nama_akun').val(res.data.nama_akun);
                        $('#methodNoAkun').val('PUT');
                        $('#titleFormNoAkun').text('Edit No Akun');
                        $('#formNoAkunModal').modal('show');
                    }
                });
            }

            function deleteNoAkun(id) {
                if (confirm('Yakin ingin menghapus data ini?')) {
                    $.ajax({
                        url: "{{ url('/no-akun') }}/" + id,
                        type: "POST",
                        data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                        success: function (res) { if (res.success && dtNoAkun) dtNoAkun.ajax.reload(null, false); }
                    });
                }
            }

            $(document).ready(function () {
                $('#no_akun').select2({ placeholder: "Pilih No Akun", allowClear: true, dropdownParent: $('#editJurnalModal') });

                // Helper format rupiah
                function formatRupiah(angka) { return Number(angka).toLocaleString('id-ID'); }

                // ==================== EXPORT KK (Manual Multi-Select) ====================
                var kkSelect2Initialized = false;
                var selectedKKIds = new Set();   // id yang lagi dipilih (string)
                var selectedKKData = {};         // cache: id -> row object, biar tetep ada walau kefilter out

                function kkFormatLabel(row) {
                    var tgl = row.tanggal_transaksi
                        ? new Date(row.tanggal_transaksi).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                        : '-';
                    var nominal = formatRupiah(row.debit > 0 ? row.debit : row.kredit);
                    return (row.nomor_kk ? row.nomor_kk + ' | ' : '') + tgl + ' | ' + (row.keterangan || '-') + ' | Rp ' + nominal;
                }

                function initKKSelect2() {
                    if (kkSelect2Initialized) return;
                    $('#kkMultiSelect').select2({
                        placeholder: 'Terapkan filter dulu untuk memuat data',
                        allowClear: true,
                        dropdownParent: $('#exportKKModal'),
                        width: '100%'
                    });
                    kkSelect2Initialized = true;
                }

                function loadKKOptions() {
                    var start = $('#kk_start_date').val();
                    var end = $('#kk_end_date').val();

                    $('#kk-filter-spinner').removeClass('d-none');
                    $('#btn-apply-kk-filter').prop('disabled', true);

                    $.ajax({
                        url: "{{ route('getJurnalAkuntansi') }}",
                        type: "GET",
                        data: { start_date: start, end_date: end },
                        success: function (response) {
                            var rows = response.data || [];
                            var allRowsMap = {};

                            rows.forEach(function (row) { allRowsMap[row.id] = row; });

                            // Data yang sudah dipilih tapi tidak muncul di filter baru tetap dipertahankan
                            selectedKKIds.forEach(function (id) {
                                if (!allRowsMap[id] && selectedKKData[id]) allRowsMap[id] = selectedKKData[id];
                            });
                            selectedKKIds.forEach(function (id) {
                                if (allRowsMap[id]) selectedKKData[id] = allRowsMap[id];
                            });

                            $('#kkMultiSelect').empty();
                            Object.values(allRowsMap).forEach(function (row) {
                                var idStr = String(row.id);
                                var isSelected = selectedKKIds.has(idStr);
                                var el = new Option(kkFormatLabel(row), idStr, isSelected, isSelected);
                                $('#kkMultiSelect').append(el);
                            });
                            $('#kkMultiSelect').trigger('change');
                        },
                        error: function () {
                            alert('Gagal memuat data jurnal untuk export.');
                        },
                        complete: function () {
                            $('#kk-filter-spinner').addClass('d-none');
                            $('#btn-apply-kk-filter').prop('disabled', false);
                        }
                    });
                }

                $('#exportKKModal').on('shown.bs.modal', function () {
                    initKKSelect2();
                    if ($('#kkMultiSelect option').length === 0) loadKKOptions();
                });

                $('#btn-apply-kk-filter').click(function () { loadKKOptions(); });

                $('#kkMultiSelect').on('change', function () {
                    var vals = new Set($(this).val() || []);
                    Object.keys(selectedKKData).forEach(function (id) {
                        if (!vals.has(id)) delete selectedKKData[id];
                    });
                    selectedKKIds = vals;
                    $('#kk-selected-count').text(selectedKKIds.size + ' data dipilih');
                });

                $('#btn-reset-kk-selection').click(function () {
                    selectedKKIds = new Set();
                    selectedKKData = {};
                    $('#kkMultiSelect').val(null).trigger('change');
                    $('#kk-selected-count').text('0 data dipilih');
                });

                $('#btn-export-kk-pdf').click(function () {
                    if (selectedKKIds.size === 0) {
                        alert('Pilih minimal 1 data terlebih dahulu.');
                        return;
                    }
                    var container = $('#kk-ids-container');
                    container.empty();

                    selectedKKIds.forEach(function (id) {
                        container.append('<input type="hidden" name="ids[]" value="' + id + '">');
                    });

                    // Konfigurasi Saldo Manual — dikirim sebagai field biasa
                    container.append('<input type="hidden" name="saldo_awal" value="' + ($('#kk_saldo_awal').val() || 0) + '">');
                    container.append('<input type="hidden" name="kas_masuk" value="' + ($('#kk_kas_masuk').val() || 0) + '">');
                    container.append('<input type="hidden" name="kas_keluar" value="' + ($('#kk_kas_keluar').val() || 0) + '">');
                    container.append('<input type="hidden" name="saldo_akhir" value="' + ($('#kk_saldo_akhir').val() || 0) + '">');

                    $('#formExportKK').submit();
                });

                // 1. DataTables Jurnal Utama
                var table = $('#jurnaltable').DataTable({
                    "ajax": {
                        "url": "{{ route('getJurnalAkuntansi') }}", "type": "GET",
                        "data": function (d) { d.start_date = $('#start_date').val(); d.end_date = $('#end_date').val(); },
                        "beforeSend": function () { $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                        "complete": function () { setTimeout(() => { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); }, 1000); }
                    },
                    "columns": [
                        { "data": "nomor_kk", "render": (data) => data ? data : '-' },
                        {
                            "data": "", "render": function (data, type, row) {
                                let info = "";
                                if (row.list_pengajuan && row.list_pengajuan.length > 0) {
                                    let ids = row.list_pengajuan.map(p => p.no_kk).join(', ');
                                    info += `<span class="badge bg-info text-dark" style="max-width:150px">${ids}</span>`;
                                }
                                return info;
                            }
                        },
                        { "data": "tanggal_transaksi", "render": (data) => new Date(data).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) },
                        {
                            "data": "keterangan",
                            "render": function (data, type, row) {

                                let info = '';

                                if (data) {
                                    try {
                                        let parsed = JSON.parse(data);

                                        // Kalau JSON array
                                        if (Array.isArray(parsed)) {

                                            if (parsed.length > 0) {
                                                info += `<div>${parsed[0]}</div>`;

                                                if (parsed.length > 1) {
                                                    info += `<div class="mt-1">`;

                                                    parsed.slice(1).forEach(function (item) {
                                                        info += `<small class="text-muted d-block">• ${item}</small>`;
                                                    });

                                                    info += `</div>`;
                                                }
                                            }

                                        } else {
                                            // JSON valid tapi bukan array
                                            info = data;
                                        }

                                    } catch (e) {
                                        // String biasa
                                        info = data;
                                    }
                                }

                                if (row.list_pengajuan && row.list_pengajuan.length > 0) {

                                    let ids = row.list_pengajuan
                                        .map(p => p.id)
                                        .join(', ');

                                    info += `<br>
                                        <small class="text-muted">
                                            ID Pengajuan: ${ids}
                                        </small>`;
                                }

                                return info;
                            }
                        },
                        { "data": "no_accounting", "render": (data) => data ? `${data.no ?? '-'} - ${data.nama_akun ?? '-'}` : '-' },
                        { "data": "debit", "render": (data) => formatRupiah(data) },
                        { "data": "kredit", "render": (data) => formatRupiah(data) },
                        {
                            "data": null, "render": function (data, type, row) {
                                var actions = '<button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>';
                                actions += '<div class="dropdown-menu px-2">';
                                actions += '<button type="button" class="btn-edit-jurnal dropdown-item mb-2 rounded-2 bg-primary text-white" data-id="' + row.id + '">Edit</button>';
                                actions += '<button type="button" class="dropdown-item bg-danger text-white rounded-2 btn-pdf-jurnal" data-id="' + row.id + '">PDF</button>';
                                actions += '</div>';
                                return actions;
                            }
                        }
                    ],
                    order: [[1, 'desc']],
                    columnDefs: [{ targets: [1], type: "date" }],
                    "footerCallback": function (row, data, start, end, display) {
                        var api = this.api();
                        var intVal = function (i) { var val = typeof i === 'string' ? parseFloat(i) : typeof i === 'number' ? i : 0; return Math.round(val); };
                        var debitTotal = api.column(4, { search: 'applied' }).data().reduce(function (a, b) { return intVal(a) + intVal(b); }, 0);
                        var kreditTotal = api.column(5, { search: 'applied' }).data().reduce(function (a, b) { return intVal(a) + intVal(b); }, 0);
                        $(api.column(4).footer()).html(formatRupiah(debitTotal));
                        $(api.column(5).footer()).html(formatRupiah(kreditTotal));
                    }
                });

                // Event klik baris tabel utama
                $('#jurnaltable tbody').on('click', 'tr', function (e) {
                    if ($(e.target).closest('button, a, .dropdown-menu, .btn-group').length) return;
                    var data = table.row(this).data();
                    if (!data) return;

                    var akunText = data.no_accounting ? (data.no_accounting.no + ' - ' + data.no_accounting.nama_akun) : (data.no_akun || '-');
                    var tglTransaksi = new Date(data.tanggal_transaksi).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

                    var esc = window.escapeHtml;
                    var html = '<h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-file-invoice-dollar me-2"></i>Informasi Utama Transaksi</h6>';
                    html += '<table class="table table-bordered table-striped table-sm mb-4">';
                    html += `<tr><th width="35%" class="bg-light">Nomor KK</th><td>${esc(data.nomor_kk || '-')}</td></tr>`;
                    html += `<tr><th class="bg-light">Tanggal Transaksi</th><td>${esc(tglTransaksi)}</td></tr>`;

                    let keteranganHtml = esc(data.keterangan || '-');
                    try {
                        let parsed = JSON.parse(data.keterangan);

                        if (Array.isArray(parsed)) {
                            keteranganHtml = esc(parsed[0] || '-');

                            if (parsed.length > 1) {
                                keteranganHtml += '<br>';

                                parsed.slice(1).forEach(function (item) {
                                    keteranganHtml += `${esc(item)}<br>`;
                                });
                            }
                        }
                    } catch (e) {
                        console.log('Keterangan bukan JSON, menggunakan string biasa.');
                    }
                    html += `<tr><th class="bg-light">Keterangan</th> <td>${keteranganHtml}</td></tr>`;

                    html += `<tr><th class="bg-light">No. Akun</th><td>${esc(akunText)}</td></tr>`;
                    html += `<tr><th class="bg-light">Debit</th><td class="text-success fw-bold">${esc(formatRupiah(data.debit))}</td></tr>`;
                    html += `<tr><th class="bg-light">Kredit</th><td class="text-danger fw-bold">${esc(formatRupiah(data.kredit))}</td></tr>`;
                    html += '</table>';

                    if (data.list_pengajuan && data.list_pengajuan.length > 0) {
                        html += `<h6 class="fw-bold text-success border-bottom pb-2 mt-4 mb-3"><i class="fas fa-box-open me-2"></i>Detail Referensi: Pengajuan Barang (${data.list_pengajuan.length})</h6>`;
                        data.list_pengajuan.forEach((pengajuan, index) => {
                            if (data.list_pengajuan.length > 1) html += `<div class="bg-light p-2 mb-2 border-start border-success border-4 fw-bold">Pengajuan #${index + 1} (ID: ${esc(pengajuan.id)})</div>`;
                            html += '<table class="table table-bordered table-sm mb-3">';
                            html += `<tr><th width="35%" class="bg-light">Pemohon</th><td>${esc(pengajuan.karyawan?.nama_lengkap ?? '-')}</td></tr>`;
                            html += `<tr><th width="35%" class="bg-light">Tipe</th><td>${esc(pengajuan.tipe || '-')}</td></tr>`;
                            html += `<tr><th class="bg-light">Tgl Pencairan</th><td>${esc(pengajuan.tanggal_pencairan || '-')}</td></tr>`;
                            if (pengajuan.invoice) html += `<tr><th class="bg-light">Invoice</th><td><a href="/storage/${esc(encodeURI(String(pengajuan.invoice)))}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary py-0">Lihat File</a></td></tr>`;
                            if (pengajuan.bukti) html += `<tr><th class="bg-light">Bukti</th><td><a href="/storage/${esc(encodeURI(String(pengajuan.bukti)))}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary py-0">Lihat File</a></td></tr>`;
                            html += '</table>';
                            if (pengajuan.detail && pengajuan.detail.length > 0) {
                                html += '<div class="ms-3 mb-4"><table class="table table-bordered table-sm align-middle text-center" style="font-size:0.85rem;">';
                                html += '<thead class="table-secondary"><tr><th>Nama Barang</th><th>Qty</th><th>Harga</th><th>Total</th></tr></thead><tbody>';
                                pengajuan.detail.forEach(det => {
                                    let subtotal = parseFloat(det.qty) * parseFloat(det.harga);
                                    html += `<tr><td class="text-start">${esc(det.nama_barang)}</td><td>${esc(det.qty)}</td><td class="text-end">${esc(formatRupiah(det.harga))}</td><td class="text-end fw-bold">${esc(formatRupiah(subtotal))}</td></tr>`;
                                });
                                html += '</tbody></table></div>';
                            }
                        });
                    }

                    if (data.net_sales) {
                        html += `<h6 class="fw-bold text-info border-bottom pb-2 mt-4 mb-3"><i class="fas fa-chart-line me-2"></i>Detail Referensi: Perhitungan Net Sales</h6>`;
                        html += '<table class="table table-bordered table-sm mb-4"><tbody>';
                        const currencyKeys = ['transportasi', 'akomodasi_peserta', 'akomodasi_tim', 'fresh_money', 'entertaint', 'souvenir', 'cashback', 'sewa_laptop'];
                        for (let key in data.net_sales) {
                            let val = data.net_sales[key];
                            if (!val || key === 'id' || key.includes('id_') || key === 'bukti') continue;
                            let label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                            let renderedVal = currencyKeys.includes(key)
                                ? `<span class="fw-bold text-dark">${esc(formatRupiah(val))}</span>`
                                : esc(val);
                            html += `<tr><th width="35%" class="bg-light">${esc(label)}</th><td>${renderedVal}</td></tr>`;
                        }
                        if (data.net_sales.bukti) html += `<tr><th width="35%" class="bg-light">Bukti Transaksi</th><td><a href="/storage/${esc(encodeURI(String(data.net_sales.bukti)))}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-info">Lihat File</a></td></tr>`;
                        html += '</tbody></table>';
                    }

                    // RENDER BARU: Surat Perjalanan
                    if (data.surat_perjalanan) {
                        html += `<h6 class="fw-bold text-danger border-bottom pb-2 mt-4 mb-3"><i class="fas fa-plane-departure me-2"></i>Detail Referensi: Surat Perjalanan</h6>`;
                        html += '<table class="table table-bordered table-sm mb-4"><tbody>';
                        let sp = data.surat_perjalanan;
                        html += `<tr><th width="35%" class="bg-light">Nama Karyawan</th><td>${esc(sp.karyawan ? sp.karyawan.nama_lengkap : '-')}</td></tr>`;
                        html += `<tr><th width="35%" class="bg-light">Divisi</th><td>${esc(sp.karyawan ? sp.karyawan.divisi : '-')}</td></tr>`;
                        html += `<tr><th class="bg-light">Tipe</th><td>${esc(sp.tipe || '-')}</td></tr>`;
                        html += `<tr><th class="bg-light">Tujuan</th><td>${esc(sp.tujuan || '-')}</td></tr>`;
                        html += `<tr><th class="bg-light">Alasan</th><td>${esc(sp.alasan || '-')}</td></tr>`;
                        html += `<tr><th class="bg-light">Tanggal Berangkat</th><td>${esc(sp.tanggal_berangkat ? new Date(sp.tanggal_berangkat).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-')}</td></tr>`;
                        html += `<tr><th class="bg-light">Tanggal Pulang</th><td>${esc(sp.tanggal_pulang ? new Date(sp.tanggal_pulang).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-')}</td></tr>`;
                        html += `<tr><th class="bg-light">Total</th><td class="fw-bold text-danger">${esc(formatRupiah(sp.total))}</td></tr>`;
                        html += '</tbody></table>';
                    }

                    $('#detailJurnalBody').html(html);
                    $('#detailJurnalModal').modal('show');
                });

                $('#jurnaltable tbody').css('cursor', 'pointer');

                // 2. DataTables Pengajuan Belum Dijurnal
                var tableBelumJurnal = $('#belumjurnaltable').DataTable({
                    "ajax": { "url": "{{ route('jurnalakuntansi.belumJurnal') }}", "type": "GET" },
                    "columns": [
                        { "data": "tanggal", "render": (data) => new Date(data).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) },
                        { "data": "nama_karyawan" }, { "data": "tipe" },
                        { "data": "total", "render": (data) => new Intl.NumberFormat('id-ID').format(data) },
                        { "data": null, "render": (data, type, row) => '<button class="btn btn-sm btn-success btn-create-jurnal" data-id="' + row.id + '">Tambahkan ke Jurnal</button>' }
                    ],
                    order: [[0, 'desc']], columnDefs: [{ targets: [0], type: "date" }]
                });

                // 3. DataTables Net Sales Belum Dijurnal
                var tableBelumJurnalNS = $('#NSbelumjurnaltable').DataTable({
                    "ajax": { "url": "{{ route('jurnalakuntansi.belumJurnalNetSales') }}", "type": "GET" },
                    "columns": [
                        { "data": "tanggal", "render": (data) => new Date(data).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) },
                        { "data": "nama_materi" }, { "data": "nama_perusahaan" }, { "data": "tipe" },
                        { "data": "total", "render": (data) => formatRupiah(data) },
                        { "data": null, "render": (data, type, row) => '<button class="btn btn-sm btn-success btn-create-jurnal-ns" data-id="' + row.id + '">Tambahkan ke Jurnal</button>' }
                    ],
                    order: [[0, 'desc']], columnDefs: [{ targets: [0], type: "date" }]
                });

                // 4. DataTables Surat Perjalanan Belum Dijurnal (BARU)
                var tableBelumJurnalSP = $('#SPbelumjurnaltable').DataTable({
                    "ajax": { "url": "{{ url('/jurnalakuntansi/belum-jurnal-sp') }}", "type": "GET" },
                    "columns": [
                        { "data": "tanggal_berangkat", "render": (data) => data ? new Date(data).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-' },
                        { "data": "nama_karyawan" }, { "data": "divisi" }, { "data": "tujuan" },
                        { "data": "total", "render": (data) => formatRupiah(data) },
                        { "data": null, "render": (data, type, row) => '<button class="btn btn-sm btn-success btn-create-jurnal-sp" data-id="' + row.id + '">Tambahkan ke Jurnal</button>' }
                    ],
                    order: [[0, 'desc']], columnDefs: [{ targets: [0], type: "date" }]
                });

                // Event Create Jurnal SP (BARU)
                $('#SPbelumjurnaltable tbody').on('click', '.btn-create-jurnal-sp', function () {
                    var idSP = $(this).data('id');
                    var url = "{{ url('/jurnalakuntansi/store-manual-surat-perjalanan') }}/" + idSP;
                    if (confirm('Yakin membuat jurnal untuk Surat Perjalanan ID: ' + idSP + '?')) {
                        $.ajax({
                            url: url, type: 'POST', data: { _token: '{{ csrf_token() }}' },
                            beforeSend: function () { $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                            success: function (response) {
                                $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                                if (response.success) {
                                    alert(response.message);
                                    tableBelumJurnalSP.ajax.reload(null, false);
                                    table.ajax.reload(null, false);
                                } else alert(response.message);
                            },
                            error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan sistem.'); }
                        });
                    }
                });

                // Event Klik Baris SP (BARU)
                $('#SPbelumjurnaltable tbody').on('click', 'tr', function (e) {
                    if ($(e.target).closest('button').length) return;
                    var data = tableBelumJurnalSP.row(this).data();
                    let html = `
                        <table class="table table-bordered">
                            <tr><th>Nama Karyawan</th><td>${data.nama_karyawan}</td></tr>
                            <tr><th>Divisi</th><td>${data.divisi}</td></tr>
                            <tr><th>Tipe</th><td>${data.tipe}</td></tr>
                            <tr><th>Tujuan</th><td>${data.tujuan}</td></tr>
                            <tr><th>Tanggal Berangkat</th><td>${new Date(data.tanggal_berangkat).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })}</td></tr>
                            <tr><th>Tanggal Pulang</th><td>${new Date(data.tanggal_pulang).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })}</td></tr>
                            <tr class="table-primary"><th>Total</th><th>${formatRupiah(data.total)}</th></tr>
                        </table>`;
                    $('#detailSuratPerjalananContent').html(html);
                    $('#detailSuratPerjalananModal').modal('show');
                });

                // Event Create Jurnal NS
                $('#NSbelumjurnaltable tbody').on('click', '.btn-create-jurnal-ns', function () {
                    var idNetSales = $(this).data('id');
                    var url = "{{ url('/jurnalakuntansi/store-manual-netsales') }}/" + idNetSales;
                    if (confirm('Yakin membuat jurnal untuk ID Net Sales: ' + idNetSales + '?')) {
                        $.ajax({
                            url: url, type: 'POST', data: { _token: '{{ csrf_token() }}' },
                            beforeSend: function () { $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                            success: function (response) {
                                $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                                if (response.success) { alert(response.message); tableBelumJurnalNS.ajax.reload(null, false); table.ajax.reload(null, false); }
                                else alert(response.message);
                            },
                            error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan sistem.'); }
                        });
                    }
                });

                // Event Create Jurnal Pengajuan
                $('#belumjurnaltable tbody').on('click', '.btn-create-jurnal', function () {
                    var idPengajuan = $(this).data('id');
                    var url = "{{ url('/jurnalakuntansi/store-manual') }}/" + idPengajuan;
                    if (confirm('Yakin membuat jurnal untuk ID Pengajuan: ' + idPengajuan + '?')) {
                        $.ajax({
                            url: url, type: 'POST', data: { _token: '{{ csrf_token() }}' },
                            beforeSend: function () { $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                            success: function (response) {
                                $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                                if (response.success) { alert(response.message); tableBelumJurnal.ajax.reload(null, false); table.ajax.reload(null, false); }
                                else alert(response.message);
                            },
                            error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan sistem.'); }
                        });
                    }
                });

                // Event Edit Jurnal
                $('#jurnaltable tbody').on('click', '.btn-edit-jurnal', function () {
                    var idJurnal = $(this).data('id');
                    var urlEdit = "{{ url('/jurnalakuntansi') }}/" + idJurnal + "/edit";
                    $.ajax({
                        url: urlEdit, type: 'GET',
                        beforeSend: function () { $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                        success: function (response) {
                            $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                            if (response.success) {
                                $('#editJurnalForm')[0].reset();
                                $('#edit_id').val(response.data.id);
                                $('#edit_tanggal_transaksi').val(response.data.tanggal_transaksi.split(' ')[0]);

                                let keterangan = response.data.keterangan || '';
                                try {
                                    let parsed = JSON.parse(response.data.keterangan);

                                    if (Array.isArray(parsed)) {
                                        keterangan = parsed.join('\n');
                                    }
                                } catch (e) {
                                    console.log('Keterangan bukan JSON, menggunakan string biasa.');
                                }
                                $('#edit_keterangan').val(keterangan);

                                if (response.data.no_akun != null) $('#no_akun').val(response.data.no_akun); else $('#no_akun').prop('selectedIndex', 0);
                                $('#edit_debit').val(response.data.debit);
                                $('#edit_kredit').val(response.data.kredit);
                                $('#edit_tanggal_transaksi, #edit_keterangan, #no_akun, #edit_debit, #edit_kredit').prop('disabled', false).prop('readonly', false);
                                $('#editJurnalModalLabel').text(response.is_petty_cash ? 'Edit Kas Kecil' : 'Edit Jurnal Pengajuan');
                                $('#editJurnalModal').removeAttr('tabindex').removeAttr('inert').modal('show');
                            } else alert('Gagal mengambil data jurnal.');
                        },
                        error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan sistem.'); }
                    });
                });

                // Event Update Jurnal
                $('#btn-update-jurnal').click(function () {
                    var idJurnal = $('#edit_id').val();
                    var urlUpdate = "{{ url('/jurnalakuntansi') }}/" + idJurnal;
                    $.ajax({
                        url: urlUpdate, type: 'POST',
                        data: (() => { let formData = $('#editJurnalForm').serializeArray();
                        let keterangan = $('#edit_keterangan').val();

                        let lines = keterangan
                            .split(/\r?\n/)
                            .map(line => line.trim())
                            .filter(line => line !== '');

                        if (lines.length > 1) {
                            keterangan = JSON.stringify(lines);
                        } else if (lines.length === 1) {
                            keterangan = lines[0];
                        } else {
                            keterangan = '';
                        }

                        formData = formData.filter(item => item.name !== 'keterangan');

                        formData.push({
                            name: 'keterangan',
                            value: keterangan
                        });

                        return $.param(formData);})(),
                        beforeSend: function () { $('#editJurnalModal').modal('hide'); $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                        success: function (response) {
                            $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                            if (response.success) { alert(response.message); table.ajax.reload(null, false); } else alert('Gagal memperbarui data.');
                        },
                        error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan validasi.'); }
                    });
                });

                // Buka modal PDF
                $('#jurnaltable tbody').on('click', '.btn-pdf-jurnal', function () {
                    var idJurnal = $(this).data('id');
                    $('#btn-cetak-pdf').data('jurnal-id', idJurnal);
                    $('#pdf_karyawan_id').val('');
                    $('#orang_luar').val('');
                    $('#pdfJurnalModal').modal('show');
                });

                // Cetak PDF
                $('#btn-cetak-pdf').click(function () {
                    var idJurnal = $(this).data('jurnal-id');
                    var idKaryawan = $('#pdf_karyawan_id').val();
                    var orangLuar = $('#orang_luar').val();

                    var url = "{{ url('/jurnalakuntansi/pdf') }}/" + idJurnal + "?id_penerima=" + idKaryawan + "&orang_luar=" + orangLuar;
                    window.open(url, '_blank');
                    $('#pdfJurnalModal').modal('hide');
                });

                // Filter & Reset
                $('#btn-filter').click(() => table.ajax.reload());
                $('#btn-reset').click(() => { $('#start_date').val(''); $('#end_date').val(''); table.ajax.reload(); });

                // Otomatisasi
                $('#btn-otomatisasi-jurnal').click(() => { $('#otomatisasiJurnalForm')[0].reset(); $('#otomatisasiJurnalModal').modal('show'); });
                $('#btn-otomatisasi').click(function () {
                    $.ajax({
                        url: "{{ route('jurnalakuntansi.otomatisasiJurnal') }}", type: 'POST', data: $('#otomatisasiJurnalForm').serialize(),
                        beforeSend: function () { $('#otomatisasiJurnalModal').modal('hide'); $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                        success: function (response) {
                            $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                            if (response.success) { alert(response.message); table.ajax.reload(null, false); tableBelumJurnal.ajax.reload(null, false); tableBelumJurnalNS.ajax.reload(null, false); tableBelumJurnalSP.ajax.reload(null, false); }
                            else alert('Gagal menyimpan data.');
                        },
                        error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan validasi.'); }
                    });
                });

                // Petty Cash
                $('#btn-tambah-pettycash').click(() => { $('#tambahPettyCashForm')[0].reset(); $('#tambahPettyCashModal').modal('show'); });
                $('#btn-simpan-pettycash').click(function () {
                    $.ajax({
                        url: "{{ route('jurnalakuntansi.storePettyCash') }}", type: 'POST', data: $('#tambahPettyCashForm').serialize(),
                        beforeSend: function () { $('#tambahPettyCashModal').modal('hide'); $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                        success: function (response) {
                            $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                            if (response.success) { alert(response.message); table.ajax.reload(null, false); } else alert('Gagal menyimpan data.');
                        },
                        error: function () { $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true); alert('Terjadi kesalahan validasi.'); }
                    });
                });

                // Import Excel
                $('#btn-import-excel').click(() => { $('#importExcelForm')[0].reset(); $('#importExcelModal').modal('show'); });
                $('#btn-submit-import').click(function () {
                    if ($('#file_excel').val() === '') return alert('Pilih file Excel terlebih dahulu.');
                    var formData = new FormData(document.getElementById('importExcelForm'));
                    $.ajax({
                        url: "{{ route('jurnalakuntansi.importExcel') }}", type: 'POST', data: formData, contentType: false, processData: false,
                        beforeSend: function () { $('#importExcelModal').modal('hide'); $('#loadingModal').modal('show'); $('#loadingModal').removeAttr('inert'); },
                        success: function (response) {
                            $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                            if (response.success) { alert(response.message); table.ajax.reload(null, false); } else alert('Kegagalan sistem saat impor data.');
                        },
                        error: function (xhr) {
                            $('#loadingModal').modal('hide'); $('#loadingModal').attr('inert', true);
                            alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Terjadi kesalahan sistem saat mengimpor file.');
                        }
                    });
                });

                // Klik baris NS untuk detail
                $('#NSbelumjurnaltable tbody').on('click', 'tr', function (e) {
                    if ($(e.target).closest('button').length) return;
                    var data = tableBelumJurnalNS.row(this).data();
                    $.ajax({
                        url: "/netsales/" + data.id + "/detail", type: "GET",
                        success: function (res) {
                            if (res.success) {
                                let d = res.data;
                                let html = `<table class="table table-bordered">
                                    <tr><th>Materi</th><td>${d.rkm?.materi?.nama_materi ?? '-'}</td></tr>
                                    <tr><th>Perusahaan</th><td>${d.rkm?.perusahaan?.nama_perusahaan ?? '-'}</td></tr>
                                    <tr><th>Transportasi</th><td>${formatRupiah(d.transportasi)}</td></tr>
                                    <tr><th>Akomodasi Peserta</th><td>${formatRupiah(d.akomodasi_peserta)}</td></tr>
                                    <tr><th>Akomodasi Tim</th><td>${formatRupiah(d.akomodasi_tim)}</td></tr>
                                    <tr><th>Fresh Money</th><td>${formatRupiah(d.fresh_money)}</td></tr>
                                    <tr><th>Entertain</th><td>${formatRupiah(d.entertaint)}</td></tr>
                                    <tr><th>Souvenir</th><td>${formatRupiah(d.souvenir)}</td></tr>
                                    <tr><th>Cashback</th><td>${formatRupiah(d.cashback)}</td></tr>
                                    <tr><th>Sewa Laptop</th><td>${formatRupiah(d.sewa_laptop)}</td></tr>
                                    <tr class="table-primary"><th>Total</th><th>${formatRupiah(res.total)}</th></tr>
                                </table>`;
                                $('#detailNetSalesContent').html(html);
                                $('#detailNetSalesModal').modal('show');
                            }
                        }
                    });
                });

                // Klik baris Pengajuan untuk detail
                $('#belumjurnaltable tbody').on('click', 'tr', function (e) {
                    if ($(e.target).closest('button').length) return;
                    var data = tableBelumJurnal.row(this).data();
                    let details = data.detail_pengajuan_barang;
                    let html = `<table class="table table-bordered"><tr><th>Nama Karyawan</th><td>${data.nama_karyawan}</td></tr><tr><th>Tipe</th><td>${data.tipe}</td></tr></table><h6 class="mt-3">Detail Barang</h6><table class="table table-striped"><thead><tr><th>Nama Barang</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody>`;
                    let total = 0;
                    details.forEach(function (item) {
                        let qty = parseInt(item.qty); let harga = parseFloat(item.harga.split('.')[0]); let subtotal = qty * harga; total += subtotal;
                        html += `<tr><td>${item.nama_barang ?? '-'}</td><td>${qty}</td><td>${formatRupiah(harga)}</td><td>${formatRupiah(subtotal)}</td></tr>`;
                    });
                    html += `</tbody><tfoot><tr class="table-primary"><th colspan="3">Total</th><th>${formatRupiah(total)}</th></tr></tfoot></table>`;
                    $('#detailPengajuanContent').html(html);
                    $('#detailPengajuanModal').modal('show');
                });

                // Master No Akun
                $('#btn-master-no-akun').click(function () {
                    $('#masterNoAkunModal').modal('show');
                    setTimeout(function () {
                        if ($.fn.DataTable.isDataTable('#tableNoAkun')) dtNoAkun.ajax.reload();
                        else {
                            dtNoAkun = $('#tableNoAkun').DataTable({
                                ajax: { url: "{{ route('no_akun.data') }}", type: "GET" },
                                columns: [
                                    { data: "no" }, { data: "nama_akun" },
                                    { data: null, render: (row) => `<button class="btn btn-sm btn-info text-white" onclick="editNoAkun(${row.id})">Edit</button> <button class="btn btn-sm btn-danger" onclick="deleteNoAkun(${row.id})">Hapus</button>` }
                                ],
                                order: [[0, 'asc']], autoWidth: false, responsive: true
                            });
                        }
                    }, 200);
                });

                $('#noAkunForm').submit(function (e) {
                    e.preventDefault();
                    let id = $('#id_no_akun').val();
                    let url = id ? "{{ url('/no-akun') }}/" + id : "{{ route('no_akun.store') }}";
                    $.ajax({
                        url: url, type: "POST", data: $(this).serialize(),
                        success: function (res) { if (res.success) { alert(res.message); $('#formNoAkunModal').modal('hide'); if (dtNoAkun) dtNoAkun.ajax.reload(null, false); } },
                        error: function () { alert('Gagal menyimpan data.'); }
                    });
                });

                $('#formImportNoAkun').submit(function (e) {
                    e.preventDefault();
                    let formData = new FormData(this);
                    $.ajax({
                        url: "{{ route('no_akun.import') }}", type: "POST", data: formData, processData: false, contentType: false,
                        success: function (res) { if (res.success) { alert(res.message); $('#importNoAkunModal').modal('hide'); $('#formImportNoAkun')[0].reset(); if (dtNoAkun) dtNoAkun.ajax.reload(null, false); } },
                        error: function () { alert('Terjadi kesalahan saat import data.'); }
                    });
                });
            });
        </script>
    @endpush
@endsection
