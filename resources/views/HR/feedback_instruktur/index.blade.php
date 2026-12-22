@extends('layout_HR.app')

@section('content_HR')
    <div class="container-fluid px-4 py-4">

        <div class="mb-4">
            <h1 class="h4 fw-bold">Rekap Feedback Instruktur</h1>
            <p class="text-muted">Monitoring nilai feedback instruktur berdasarkan periode RKM.</p>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="filter_tahun" class="form-label">Tahun</label>
                        <select id="filter_tahun" class="form-select">
                            @for ($y = date('Y'); $y >= 2023; $y--)
                                <option value="{{ $y }}" {{ $y == date('Y') ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="filter_type" class="form-label">Periode</label>
                        <select id="filter_type" class="form-select">
                            <option value="year">Seluruh Tahun</option>
                            <option value="month">Bulanan</option>
                            <option value="quarter">Kuartalan</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-none" id="wrapper_period">
                        <label for="filter_period" class="form-label" id="label_period">
                            Pilih Periode
                        </label>
                        <select id="filter_period" class="form-select"></select>
                    </div>

                    <div class="col-md-3">
                        <button type="button" id="btn_filter" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-1"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Tren Rata-rata Feedback per Instruktur</h6>
                    </div>
                    <div class="card-body">
                        <div style="height: 320px">
                            <canvas id="chart_feedback_instruktur"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Jumlah Kelas per Instruktur</h6>
                    </div>
                    <div class="card-body">
                        <div style="height: 320px">
                            <canvas id="chart_kelas_instruktur"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Persentase Kelas per Instruktur</h6>
                    </div>
                    <div class="card-body">
                        <div style="height: 320px">
                            <canvas id="chart_persentase_instruktur"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Jumlah Feedback dan Rata-rata per Instruktur</h6>
                    </div>
                    <div class="card-body">
                        <div style="height: 320px">
                            <canvas id="chart_jumlah_feedback_instruktur"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-light border mb-4">
            Total data feedback:
            <strong id="total_feedback">0</strong>
            <span class="ms-3">Total kelas: <strong id="total_kelas">0</strong></span>
            <span class="ms-3 text-muted" id="label_hasil_periode"></span>
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">Rata-rata Feedback Per Instruktur</h5>
                <div class="d-flex gap-2">
                    <a href="#" id="btn_export_pdf" class="btn btn-sm btn-danger">
                        <i class="fas fa-file-pdf me-1"></i> Export PDF
                    </a>
                    <a href="#" id="btn_export_excel" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel me-1"></i> Export Excel
                    </a>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="table_instruktur" class="table table-hover table-bordered align-middle">
                        <thead class="table-light">
                            <tr id="header_instruktur">
                                <th class="text-center" width="60">No</th>
                                <th>Kode Karyawan</th>
                                <th>Nama Instruktur</th>
                                <th class="text-center">Grand Total</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_instruktur">
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Pilih periode untuk menampilkan data.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot id="footer_instruktur"></tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Rekap Kelas Instruktur</h5>
                <div class="d-flex flex-wrap gap-4 mt-3">
                    <div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="switch_tanggal_awal"
                                checked>
                            <label class="form-check-label" for="switch_tanggal_awal">
                                Ikuti tanggal awal kelas
                            </label>
                        </div>
                        <small class="text-muted d-block">Jika dimatikan, bulan mengikuti minggu (Senin) seperti halaman
                            RKM.</small>
                    </div>
                    <div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="switch_gabung_kelas"
                                checked>
                            <label class="form-check-label" for="switch_gabung_kelas">
                                Gabungkan perusahaan dalam satu kelas
                            </label>
                        </div>
                        <small class="text-muted d-block">Jika dimatikan, setiap baris RKM dihitung sebagai satu
                            kelas.</small>
                    </div>
                </div>
                <ul class="nav nav-tabs card-header-tabs mt-3" id="tabRekapKelas" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab_kelas_utama" data-bs-toggle="tab"
                            data-bs-target="#pane_kelas_utama" type="button" role="tab"
                            aria-controls="pane_kelas_utama" aria-selected="true">
                            Instruktur
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab_kelas_peran" data-bs-toggle="tab"
                            data-bs-target="#pane_kelas_peran" type="button" role="tab"
                            aria-controls="pane_kelas_peran" aria-selected="false">
                            Per Instruktur
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab_kelas_info" data-bs-toggle="tab"
                            data-bs-target="#pane_kelas_info" type="button" role="tab"
                            aria-controls="pane_kelas_info" aria-selected="false">
                            Informasi
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="pane_kelas_utama" role="tabpanel"
                        aria-labelledby="tab_kelas_utama">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <small class="text-muted">
                                Satu kelas dihitung satu kali, atas nama instruktur utama. Sumber data adalah RKM yang sudah
                                berstatus merah pada periode ini (dihitung berdasarkan tanggal mulai kelas).
                            </small>
                            <div class="d-flex gap-2">
                                <a href="#" id="btn_export_kelas_pdf" class="btn btn-sm btn-danger">
                                    <i class="fas fa-file-pdf me-1"></i> Export PDF
                                </a>
                                <a href="#" id="btn_export_kelas_excel" class="btn btn-sm btn-success">
                                    <i class="fas fa-file-excel me-1"></i> Export Excel
                                </a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr id="header_kelas">
                                        <th>Kode Karyawan</th>
                                        <th>Nama Instruktur</th>
                                        <th class="text-center">Grand Total</th>
                                        <th class="text-center">Persentase</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody_kelas">
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            Pilih periode untuk menampilkan data.
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot id="footer_kelas"></tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane_kelas_peran" role="tabpanel" aria-labelledby="tab_kelas_peran">
                        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
                            <div class="d-flex align-items-end flex-wrap gap-3">
                                <div style="min-width: 280px">
                                    <label for="filter_peran_instruktur" class="form-label mb-1">Instruktur</label>
                                    <select id="filter_peran_instruktur" class="form-select" disabled>
                                        <option value="">Memuat...</option>
                                    </select>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="switch_asisten">
                                    <label class="form-check-label" for="switch_asisten">
                                        Hitung kelas sebagai asisten
                                    </label>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="#" id="btn_export_peran_pdf" class="btn btn-sm btn-danger">
                                    <i class="fas fa-file-pdf me-1"></i> Export PDF
                                </a>
                                <a href="#" id="btn_export_peran_excel" class="btn btn-sm btn-success">
                                    <i class="fas fa-file-excel me-1"></i> Export Excel
                                </a>
                            </div>
                        </div>

                        <small class="text-muted d-block mb-3">
                            Setiap kelas dihitung untuk instruktur yang mengajar, baik sebagai instruktur utama maupun
                            instruktur 2. Kolom asisten selalu ditampilkan, tetapi hanya masuk Total Kelas jika switch
                            dinyalakan. Persentase adalah porsi instruktur terhadap seluruh penugasan mengajar pada periode
                            ini.
                        </small>

                        <div class="row g-3 mb-3" id="summary_peran"></div>

                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr id="header_peran">
                                        <th>Bulan</th>
                                        <th class="text-center">Instruktur</th>
                                        <th class="text-center">Instruktur 2</th>
                                        <th class="text-center">Asisten</th>
                                        <th class="text-center">Total Kelas</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody_peran">
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Pilih periode untuk menampilkan data.
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot id="footer_peran"></tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane_kelas_info" role="tabpanel" aria-labelledby="tab_kelas_info">
                        <small class="text-muted d-block mb-3">
                            Informasi dihitung per baris RKM berdasarkan tanggal mulai pada periode terpilih. Kelas merah,
                            biru, dan hitam dihitung dari semua status. Tentatif, webinar, exam, peluang tahap merah, dan
                            punya analisis dihitung dari kelas merah.
                        </small>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Keterangan</th>
                                        <th class="text-center" width="160">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Kelas Merah</td>
                                        <td class="text-center fw-bold" id="info_kelas_merah">0</td>
                                    </tr>
                                    <tr>
                                        <td>RKM Merah (per baris)</td>
                                        <td class="text-center fw-bold" id="info_rkm_merah">0</td>
                                    </tr>
                                    <tr>
                                        <td>Kelas Biru</td>
                                        <td class="text-center fw-bold" id="info_kelas_biru">0</td>
                                    </tr>
                                    <tr>
                                        <td>Kelas Hitam</td>
                                        <td class="text-center fw-bold" id="info_kelas_hitam">0</td>
                                    </tr>
                                    <tr>
                                        <td>Tentatif</td>
                                        <td class="text-center fw-bold" id="info_tentatif">0</td>
                                    </tr>
                                    <tr>
                                        <td>Webinar</td>
                                        <td class="text-center fw-bold" id="info_webinar">0</td>
                                    </tr>
                                    <tr>
                                        <td>Exam</td>
                                        <td class="text-center fw-bold" id="info_exam">0</td>
                                    </tr>
                                    <tr>
                                        <td>Peluang Tahap Merah</td>
                                        <td class="text-center fw-bold" id="info_peluang_merah">0</td>
                                    </tr>
                                    <tr>
                                        <td>Punya Analisis Kelas</td>
                                        <td class="text-center fw-bold" id="info_punya_analisis">0</td>
                                    </tr>
                                    <tr class="table-warning">
                                        <td>Kelas Merah Tanpa Analisis (tidak dihitung di Total Kelas)</td>
                                        <td class="text-center fw-bold" id="info_tanpa_analisis">0</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h6 class="mt-4">Daftar Kelas Merah Tanpa Analisis</h6>
                        <div class="table-responsive">
                            <table id="table_tanpa_analisis"
                                class="table table-hover table-bordered align-middle mb-0 w-100">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID RKM</th>
                                        <th>Materi</th>
                                        <th>Perusahaan</th>
                                        <th>Metode</th>
                                        <th class="text-center">Pax</th>
                                        <th>Tanggal Mulai</th>
                                        <th>Dihitung</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody_tanpa_analisis"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <div class="modal fade" id="modalDetailRkm" tabindex="-1" aria-labelledby="modalDetailRkmLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title" id="modalDetailRkmLabel">
                        Detail RKM: <span id="detailNamaInstruktur" class="fw-bold"></span>
                        <span id="detailPeranInstruktur" class="badge bg-info text-white ms-2"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" width="50">No</th>
                                    <th>Nama Materi</th>
                                    <th>Perusahaan</th>
                                    <th>Tanggal</th>
                                    <th>Metode Kelas</th>
                                    <th class="text-center">Rata-rata Feedback</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyDetailRkm"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            const baseUrl = @json(url('/api/feedback-instruktur'));
            const exportPdfUrl = @json(route('HR.feedback-instruktur.export.pdf'));
            const exportExcelUrl = @json(route('HR.feedback-instruktur.export.excel'));
            let activeFilters = {};
            let feedbackChart = null;
            let kelasChart = null;
            let persentaseChart = null;
            let jumlahFeedbackChart = null;
            let lastResponse = null;
            let lastMonths = [];

            const namaBulan = [
                'Januari', 'Februari', 'Maret', 'April',
                'Mei', 'Juni', 'Juli', 'Agustus',
                'September', 'Oktober', 'November', 'Desember'
            ];

            function updatePeriodOptions() {
                const type = $('#filter_type').val();
                const $period = $('#filter_period');

                $period.empty();

                if (type === 'month') {
                    $('#label_period').text('Pilih Bulan');

                    namaBulan.forEach(function(nama, index) {
                        $period.append(
                            $('<option>', {
                                value: index + 1,
                                text: nama
                            })
                        );
                    });

                    $('#wrapper_period').removeClass('d-none');
                } else if (type === 'quarter') {
                    $('#label_period').text('Pilih Kuartal');

                    [{
                            value: 1,
                            text: 'Kuartal 1 (Jan - Mar)'
                        },
                        {
                            value: 2,
                            text: 'Kuartal 2 (Apr - Jun)'
                        },
                        {
                            value: 3,
                            text: 'Kuartal 3 (Jul - Sep)'
                        },
                        {
                            value: 4,
                            text: 'Kuartal 4 (Okt - Des)'
                        }
                    ].forEach(function(item) {
                        $period.append($('<option>', item));
                    });

                    $('#wrapper_period').removeClass('d-none');
                } else {
                    $('#wrapper_period').addClass('d-none');
                }
            }

            function formatNilai(nilai) {
                const number = Number(nilai);

                return Number.isFinite(number) ? number.toFixed(1) : '0.0';
            }

            function formatPersentase(nilai) {
                const number = Number(nilai);

                return Number.isFinite(number) ?
                    new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(number) + '%' :
                    '0,00%';
            }

            function escapeHtml(value) {
                return $('<div>').text(value ?? '-').html();
            }

            function destroyDataTable() {
                if ($.fn.DataTable.isDataTable('#table_instruktur')) {
                    $('#table_instruktur').DataTable().destroy();
                }
            }

            function destroyTanpaAnalisisTable() {
                if ($.fn.DataTable.isDataTable('#table_tanpa_analisis')) {
                    $('#table_tanpa_analisis').DataTable().destroy();
                }
            }

            function initializeTanpaAnalisisTable() {
                $('#table_tanpa_analisis').DataTable({
                    pageLength: 10,
                    lengthMenu: [
                        [10, 25, 50, -1],
                        [10, 25, 50, 'Semua']
                    ],
                    order: [],
                    autoWidth: false,
                    language: {
                        emptyTable: 'Semua kelas merah sudah punya analisis.',
                        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                        infoFiltered: '(disaring dari _MAX_ total data)',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        search: 'Cari:',
                        zeroRecords: 'Data tidak ditemukan.',
                        paginate: {
                            first: 'Pertama',
                            last: 'Terakhir',
                            next: 'Berikutnya',
                            previous: 'Sebelumnya'
                        }
                    }
                });
            }

            function initializeDataTable() {
                const lastColumn = $('#header_instruktur th').length - 1;

                $('#table_instruktur').DataTable({
                    pageLength: 10,
                    lengthMenu: [
                        [10, 25, 50, -1],
                        [10, 25, 50, 'Semua']
                    ],
                    order: [
                        [2, 'asc']
                    ],
                    columnDefs: [{
                        targets: [0, lastColumn],
                        orderable: false,
                        searchable: false
                    }],
                    language: {
                        emptyTable: 'Tidak ada data yang tersedia.',
                        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                        infoFiltered: '(disaring dari _MAX_ total data)',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        search: 'Cari:',
                        zeroRecords: 'Data tidak ditemukan.',
                        paginate: {
                            first: 'Pertama',
                            last: 'Terakhir',
                            next: 'Berikutnya',
                            previous: 'Sebelumnya'
                        }
                    },
                    drawCallback: function() {
                        const api = this.api();
                        const start = api.page.info().start;

                        api.column(0, {
                            page: 'current'
                        }).nodes().each(function(cell, index) {
                            cell.textContent = start + index + 1;
                        });
                    }
                });
            }

            function getDisplayedMonths(type, period) {
                if (type === 'month') {
                    return [Number(period)];
                }

                if (type === 'quarter') {
                    const firstMonth = ((Number(period) - 1) * 3) + 1;
                    return [firstMonth, firstMonth + 1, firstMonth + 2];
                }

                return namaBulan.map((_, index) => index + 1);
            }

            function renderTableHeader(months) {
                const monthHeaders = months.map(function(month) {
                    return `<th class="text-center">${escapeHtml(namaBulan[month - 1])}</th>`;
                }).join('');

                $('#header_instruktur').html(`
                <th class="text-center" width="60">No</th>
                <th>Kode Karyawan</th>
                <th>Nama Instruktur</th>
                ${monthHeaders}
                <th class="text-center">Grand Total</th>
                <th class="text-center">Aksi</th>
            `);

                $('#header_kelas').html(`
                <th>Kode Karyawan</th>
                <th>Nama Instruktur</th>
                ${monthHeaders}
                <th class="text-center">Grand Total</th>
                <th class="text-center">Persentase</th>
            `);
            }

            function renderClassTable(response, months) {
                const data = response.per_kelas || [];
                const columnCount = months.length + 4;

                if (data.length === 0) {
                    $('#tbody_kelas').html(`
                    <tr>
                        <td colspan="${columnCount}" class="text-center text-muted py-4">
                            Tidak ada data kelas instruktur pada periode ini.
                        </td>
                    </tr>
                `);
                    $('#footer_kelas').empty();
                    return;
                }

                const rows = data.map(function(item) {
                    const tanpaInstruktur = item.kode_karyawan === '-';
                    const monthlyValues = months.map(function(month) {
                        const count = item.kelas_per_bulan?.[month];
                        return `<td class="text-center">${count ?? '-'}</td>`;
                    }).join('');

                    return `
                    <tr class="${tanpaInstruktur ? 'table-warning' : ''}">
                        <td>${escapeHtml(item.kode_karyawan)}</td>
                        <td>${escapeHtml(item.nama)}</td>
                        ${monthlyValues}
                        <td class="text-center fw-bold">${item.total_kelas}</td>
                        <td class="text-center">${formatPersentase(item.persentase)}</td>
                    </tr>
                `;
                }).join('');

                const monthlyTotals = months.map(function(month) {
                    const count = response.total_kelas_per_bulan?.[month];
                    return `<td class="text-center">${count ?? 0}</td>`;
                }).join('');

                $('#tbody_kelas').html(rows);
                $('#footer_kelas').html(`
                <tr class="table-light fw-bold">
                    <td colspan="2">Grand Total</td>
                    ${monthlyTotals}
                    <td class="text-center">${response.total_kelas ?? 0}</td>
                    <td class="text-center">100%</td>
                </tr>
            `);
            }

            function buildPeranRows(response, months, includeAsisten) {
                const items = (response.per_kelas_peran || [])
                    .map(function(item) {
                        const perBulan = {};

                        months.forEach(function(month) {
                            const utama = Number(item.utama_per_bulan?.[month] ?? 0);
                            const asistenSaja = includeAsisten ?
                                Number(item.asisten_per_bulan?.[month] ?? 0) :
                                0;

                            perBulan[month] = {
                                i1: Number(item.i1_per_bulan?.[month] ?? 0),
                                i2: Number(item.i2_per_bulan?.[month] ?? 0),
                                as: Number(item.as_per_bulan?.[month] ?? 0),
                                total: utama + asistenSaja
                            };
                        });

                        const totalUtama = Number(item.total_utama ?? 0);
                        const totalAsistenSaja = includeAsisten ? Number(item.total_asisten ?? 0) : 0;

                        return {
                            kode_karyawan: item.kode_karyawan,
                            nama: item.nama,
                            total_i1: Number(item.total_i1 ?? 0),
                            total_i2: Number(item.total_i2 ?? 0),
                            total_as: Number(item.total_as ?? 0),
                            total_asisten_saja: totalAsistenSaja,
                            total: totalUtama + totalAsistenSaja,
                            per_bulan: perBulan
                        };
                    })
                    .filter(item => item.total > 0);

                const grand = items.reduce((sum, item) => sum + item.total, 0);

                return {
                    items: items,
                    grand: grand
                };
            }

            function renderPeranTable(response, months) {
                const includeAsisten = $('#switch_asisten').is(':checked');
                const result = buildPeranRows(response, months, includeAsisten);
                const $select = $('#filter_peran_instruktur');
                const previous = $select.val();

                $('#header_peran').html(`
                <th>Bulan</th>
                <th class="text-center">Instruktur</th>
                <th class="text-center">Instruktur 2</th>
                <th class="text-center">
                    Asisten
                    ${includeAsisten ? '' : '<div class="small text-muted fw-normal">(tidak dihitung)</div>'}
                </th>
                <th class="text-center">Total Kelas</th>
            `);

                $select.empty();
                $('#footer_peran').empty();
                $('#summary_peran').empty();

                if (result.items.length === 0) {
                    $select.append($('<option>', {
                        value: '',
                        text: 'Tidak ada instruktur'
                    }));
                    $select.prop('disabled', true);
                    $('#tbody_peran').html(`
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            Tidak ada data kelas instruktur pada periode ini.
                        </td>
                    </tr>
                `);
                    return;
                }

                result.items.forEach(function(item) {
                    $select.append($('<option>', {
                        value: item.kode_karyawan,
                        text: item.nama + ' (' + item.kode_karyawan + ')'
                    }));
                });

                const stillExists = result.items.some(item => item.kode_karyawan === previous);
                $select.val(stillExists ? previous : result.items[0].kode_karyawan);
                $select.prop('disabled', false);

                const selected = result.items.find(item => item.kode_karyawan === $select.val());
                const persentase = result.grand > 0 ? (selected.total / result.grand) * 100 : 0;
                const rincian = 'Instruktur ' + selected.total_i1 +
                    ' + Instruktur 2 ' + selected.total_i2 +
                    (includeAsisten ? ' + Asisten ' + selected.total_asisten_saja : '');

                $('#summary_peran').html(`
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Instruktur</div>
                        <div class="fw-bold fs-5">${escapeHtml(selected.nama)}</div>
                        <div class="text-muted small">Kode: ${escapeHtml(selected.kode_karyawan)}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Total Kelas</div>
                        <div class="fw-bold fs-5">${selected.total}</div>
                        <div class="text-muted small">${escapeHtml(rincian)}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Persentase</div>
                        <div class="fw-bold fs-5">${formatPersentase(persentase)}</div>
                        <div class="text-muted small">dari ${result.grand} penugasan mengajar</div>
                    </div>
                </div>
            `);

                const rows = months.map(function(month) {
                    const row = selected.per_bulan[month];

                    return `
                    <tr>
                        <td>${escapeHtml(namaBulan[month - 1])}</td>
                        <td class="text-center">${row.i1 > 0 ? row.i1 : '-'}</td>
                        <td class="text-center">${row.i2 > 0 ? row.i2 : '-'}</td>
                        <td class="text-center ${includeAsisten ? '' : 'text-muted'}">${row.as > 0 ? row.as : '-'}</td>
                        <td class="text-center fw-bold">${row.total > 0 ? row.total : '-'}</td>
                    </tr>
                `;
                }).join('');

                $('#tbody_peran').html(rows);
                $('#footer_peran').html(`
                <tr class="table-light fw-bold">
                    <td>Grand Total</td>
                    <td class="text-center">${selected.total_i1}</td>
                    <td class="text-center">${selected.total_i2}</td>
                    <td class="text-center ${includeAsisten ? '' : 'text-muted'}">${selected.total_as}</td>
                    <td class="text-center">${selected.total}</td>
                </tr>
            `);
            }

            function updateCharts(response, months) {
                [feedbackChart, kelasChart, persentaseChart, jumlahFeedbackChart].forEach(function(chart) {
                    if (chart) {
                        chart.destroy();
                    }
                });

                const palette = [
                    '#0d6efd', '#dc3545', '#198754', '#fd7e14', '#6f42c1',
                    '#20c997', '#d63384', '#0dcaf0', '#6c757d', '#ffc107'
                ];
                const monthLabels = months.map(month => namaBulan[month - 1]);
                const instructorsWithFeedback = (response.per_instruktur || []).filter(function(item) {
                    return item.total_penilaian > 0;
                });
                const instructorsWithClasses = response.per_kelas || [];

                feedbackChart = new Chart(document.getElementById('chart_feedback_instruktur'), {
                    type: 'line',
                    data: {
                        labels: monthLabels,
                        datasets: instructorsWithFeedback.map(function(item, index) {
                            return {
                                label: item.nama,
                                data: months.map(function(month) {
                                    return item.rata_rata_per_bulan?.[month] ?? null;
                                }),
                                borderColor: palette[index % palette.length],
                                backgroundColor: palette[index % palette.length],
                                tension: 0.25,
                                spanGaps: false
                            };
                        })
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                suggestedMax: 5,
                                title: {
                                    display: true,
                                    text: 'Rata-rata feedback'
                                }
                            }
                        }
                    }
                });

                kelasChart = new Chart(document.getElementById('chart_kelas_instruktur'), {
                    type: 'bar',
                    data: {
                        labels: instructorsWithClasses.map(item => item.nama),
                        datasets: months.map(function(month, index) {
                            return {
                                label: namaBulan[month - 1],
                                data: instructorsWithClasses.map(function(item) {
                                    return item.kelas_per_bulan?.[month] ?? 0;
                                }),
                                backgroundColor: palette[index % palette.length]
                            };
                        })
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                stacked: false
                            },
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Jumlah kelas'
                                }
                            }
                        }
                    }
                });

                persentaseChart = new Chart(document.getElementById('chart_persentase_instruktur'), {
                    type: 'doughnut',
                    data: {
                        labels: instructorsWithClasses.map(item => item.nama),
                        datasets: [{
                            data: instructorsWithClasses.map(item => item.persentase),
                            backgroundColor: instructorsWithClasses.map(
                                (_, index) => palette[index % palette.length]
                            )
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.label + ': ' + formatPersentase(context.raw);
                                    }
                                }
                            }
                        }
                    }
                });

                jumlahFeedbackChart = new Chart(
                    document.getElementById('chart_jumlah_feedback_instruktur'), {
                        type: 'bar',
                        data: {
                            labels: instructorsWithFeedback.map(item => item.nama),
                            datasets: [{
                                type: 'bar',
                                label: 'Jumlah Feedback',
                                data: instructorsWithFeedback.map(item => item.total_feedback),
                                backgroundColor: 'rgba(13, 110, 253, 0.65)',
                                borderColor: '#0d6efd',
                                borderWidth: 1,
                                yAxisID: 'y'
                            }, {
                                type: 'line',
                                label: 'Rata-rata Feedback',
                                data: instructorsWithFeedback.map(item => item.rata_rata),
                                borderColor: '#dc3545',
                                backgroundColor: '#dc3545',
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.25,
                                yAxisID: 'y1'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Jumlah feedback'
                                    },
                                    ticks: {
                                        precision: 0
                                    }
                                },
                                y1: {
                                    beginAtZero: true,
                                    suggestedMax: 5,
                                    position: 'right',
                                    title: {
                                        display: true,
                                        text: 'Rata-rata feedback'
                                    },
                                    grid: {
                                        drawOnChartArea: false
                                    }
                                }
                            }
                        }
                    }
                );
            }

            function loadData() {
                const year = $('#filter_tahun').val();
                const type = $('#filter_type').val();
                const period = $('#filter_period').val();
                activeFilters = {
                    year: year,
                    type: type,
                    ikuti_tanggal_awal: $('#switch_tanggal_awal').is(':checked') ? 1 : 0,
                    gabung_kelas: $('#switch_gabung_kelas').is(':checked') ? 1 : 0
                };

                if (type !== 'year') {
                    activeFilters.period = period;
                }
                const months = getDisplayedMonths(type, period);
                destroyDataTable();
                renderTableHeader(months);
                const columnCount = $('#header_instruktur th').length;

                let url = baseUrl + '/' + encodeURIComponent(year) + '/' + type;

                if (type !== 'year') {
                    url += '/' + encodeURIComponent(period);
                }
                url += '?ikuti_tanggal_awal=' + activeFilters.ikuti_tanggal_awal +
                    '&gabung_kelas=' + activeFilters.gabung_kelas;

                $('#btn_filter').prop('disabled', true);
                $('#tbody_instruktur').html(`
                <tr>
                    <td colspan="${columnCount}" class="text-center py-4">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Memuat data...
                    </td>
                </tr>
            `);
                $('#footer_instruktur').empty();
                $('#tbody_kelas').html(`
                <tr>
                    <td colspan="${months.length + 4}" class="text-center py-4">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Memuat data...
                    </td>
                </tr>
            `);
                $('#footer_kelas').empty();
                $('#tbody_peran').html(`
                <tr>
                    <td colspan="5" class="text-center py-4">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Memuat data...
                    </td>
                </tr>
            `);
                $('#footer_peran').empty();
                $('#summary_peran').empty();

                $.ajax({
                        url: url,
                        method: 'GET',
                        dataType: 'json'
                    })
                    .done(function(response) {
                        if (response.status !== 'success') {
                            throw new Error(response.message || 'Gagal mengambil data.');
                        }

                        lastResponse = response;
                        lastMonths = months;

                        const avg = response.average_feedback || {};

                        $('#avg_instruktur').text(formatNilai(avg.instruktur));
                        $('#total_feedback').text(response.total_feedback ?? 0);
                        $('#total_kelas').text(response.total_kelas ?? 0);

                        const info = response.info_kelas || {};
                        ['kelas_merah', 'rkm_merah', 'kelas_biru', 'kelas_hitam', 'tentatif', 'webinar', 'exam',
                            'peluang_merah', 'punya_analisis', 'tanpa_analisis'
                        ]
                        .forEach(function(key) {
                            $('#info_' + key).text(info[key] ?? 0);
                        });

                        const tanpaAnalisis = response.daftar_tanpa_analisis || [];
                        destroyTanpaAnalisisTable();
                        $('#tbody_tanpa_analisis').html(
                            tanpaAnalisis.map(function(r) {
                                return `
                            <tr>
                                <td>${escapeHtml(r.id)}</td>
                                <td>${escapeHtml(r.materi)}</td>
                                <td>${escapeHtml(r.perusahaan)}</td>
                                <td>${escapeHtml(r.metode)}</td>
                                <td class="text-center">${escapeHtml(r.pax)}</td>
                                <td data-order="${escapeHtml(r.mulai_urut)}">${escapeHtml(r.mulai)}</td>
                                <td>${escapeHtml(r.dihitung)}</td>
                            </tr>
                        `;
                            }).join('')
                        );
                        initializeTanpaAnalisisTable();
                        let label = year;

                        if (type === 'month') {
                            label = namaBulan[Number(period) - 1] + ' ' + year;
                        } else if (type === 'quarter') {
                            label = 'Kuartal ' + period + ' ' + year;
                        } else {
                            label = 'Januari - Desember ' + year;
                        }

                        $('#label_hasil_periode').text(label);

                        const data = response.per_instruktur || [];
                        renderClassTable(response, months);
                        renderPeranTable(response, months);
                        updateCharts(response, months);

                        if (data.length === 0) {
                            $('#tbody_instruktur').html(`
                        <tr>
                            <td colspan="${columnCount}" class="text-center text-muted py-4">
                                Tidak ada data feedback instruktur pada periode ini.
                            </td>
                        </tr>
                    `);
                            $('#footer_instruktur').empty();
                            return;
                        }

                        let html = '';
                        let hasRows = false;

                        data.forEach(function(item, index) {
                            if (
                                !item.kode_karyawan ||
                                item.kode_karyawan.trim() === '-' ||
                                item.total_feedback <= 0 ||
                                item.total_penilaian <= 0
                            ) {
                                return;
                            }

                            const monthlyValues = months.map(function(month) {
                                const value = item.rata_rata_per_bulan?.[month];
                                return `<td class="text-center">${value === undefined ? '-' : formatNilai(value)}</td>`;
                            }).join('');

                            hasRows = true;
                            html += `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td>${escapeHtml(item.kode_karyawan)}</td>
                            <td>${escapeHtml(item.nama)}</td>
                            ${monthlyValues}
                            <td class="text-center fw-bold">${formatNilai(item.rata_rata)}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-info text-white btn-detail-rkm" 
                                    data-kode="${escapeHtml(item.kode_karyawan)}" 
                                    data-nama="${escapeHtml(item.nama)}"
                                    data-peran="instruktur">
                                    <i class="fas fa-eye me-1"></i>Detail RKM
                                </button>
                            </td>
                        </tr>
                    `;
                        });

                        if (!hasRows) {
                            html = `
                        <tr>
                            <td colspan="${columnCount}" class="text-center text-muted py-4">
                                Tidak ada data instruktur dengan penilaian valid.
                            </td>
                        </tr>
                    `;
                        }

                        $('#tbody_instruktur').html(html);

                        if (hasRows) {
                            const monthlyTotals = months.map(function(month) {
                                const value = response.average_feedback_per_bulan?.[month];
                                return `<td class="text-center">${value === undefined ? '-' : formatNilai(value)}</td>`;
                            }).join('');

                            $('#footer_instruktur').html(`
                        <tr class="table-light fw-bold">
                            <td></td>
                            <td></td>
                            <td>Grand Total</td>
                            ${monthlyTotals}
                            <td class="text-center">${formatNilai(avg.instruktur)}</td>
                            <td></td>
                        </tr>
                    `);
                            initializeDataTable();
                        } else {
                            $('#footer_instruktur').empty();
                        }
                    })
                    .fail(function(xhr) {
                        const message = xhr.responseJSON?.message ||
                            'Gagal memuat data feedback instruktur.';

                        lastResponse = null;

                        $('#tbody_instruktur').html(`
                    <tr>
                        <td colspan="${columnCount}" class="text-center text-danger py-4">
                            ${escapeHtml(message)}
                        </td>
                    </tr>
                `);
                        $('#footer_instruktur').empty();
                        $('#tbody_kelas').html(`
                    <tr>
                        <td colspan="${months.length + 4}" class="text-center text-danger py-4">
                            ${escapeHtml(message)}
                        </td>
                    </tr>
                `);
                        $('#footer_kelas').empty();
                        $('#tbody_peran').html(`
                    <tr>
                        <td colspan="5" class="text-center text-danger py-4">
                            ${escapeHtml(message)}
                        </td>
                    </tr>
                `);
                        $('#footer_peran').empty();
                        $('#summary_peran').empty();
                        $('#filter_peran_instruktur')
                            .empty()
                            .append($('<option>', {
                                value: '',
                                text: 'Tidak ada instruktur'
                            }))
                            .prop('disabled', true);
                        updateCharts({
                            per_instruktur: [],
                            per_kelas: []
                        }, months);

                        $('#avg_instruktur').text('-');
                        $('#total_feedback').text('0');
                        $('#total_kelas').text('0');
                        $('[id^="info_"]').text('0');
                        destroyTanpaAnalisisTable();
                        $('#tbody_tanpa_analisis').html(
                            '<tr><td colspan="7" class="text-center text-danger py-3">Gagal memuat data.</td></tr>'
                        );
                    })
                    .always(function() {
                        $('#btn_filter').prop('disabled', false);
                    });
            }

            $('#filter_type').on('change', updatePeriodOptions);
            $('#btn_filter').on('click', loadData);
            $('#switch_tanggal_awal').on('change', loadData);
            $('#switch_gabung_kelas').on('change', loadData);
            $(document).on('shown.bs.tab', '#tab_kelas_info', function() {
                if ($.fn.DataTable.isDataTable('#table_tanpa_analisis')) {
                    $('#table_tanpa_analisis').DataTable().columns.adjust();
                }
            });
            $('#btn_export_pdf').on('click', function(event) {
                event.preventDefault();
                window.location.href = exportPdfUrl + '?' + new URLSearchParams(activeFilters).toString();
            });
            $('#btn_export_excel').on('click', function(event) {
                event.preventDefault();
                window.location.href = exportExcelUrl + '?' + new URLSearchParams(activeFilters).toString();
            });

            $('#btn_export_kelas_pdf').on('click', function(event) {
                event.preventDefault();
                const params = new URLSearchParams({
                    ...activeFilters,
                    report: 'kelas'
                });
                window.location.href = exportPdfUrl + '?' + params.toString();
            });
            $('#btn_export_kelas_excel').on('click', function(event) {
                event.preventDefault();
                const params = new URLSearchParams({
                    ...activeFilters,
                    report: 'kelas'
                });
                window.location.href = exportExcelUrl + '?' + params.toString();
            });

            $('#switch_asisten').on('change', function() {
                if (lastResponse) {
                    renderPeranTable(lastResponse, lastMonths);
                }
            });

            $('#filter_peran_instruktur').on('change', function() {
                if (lastResponse) {
                    renderPeranTable(lastResponse, lastMonths);
                }
            });

            function peranParams() {
                return new URLSearchParams({
                    ...activeFilters,
                    report: 'kelas_instruktur',
                    include_asisten: $('#switch_asisten').is(':checked') ? 1 : 0,
                    kode_karyawan: $('#filter_peran_instruktur').val() || ''
                });
            }

            $('#btn_export_peran_pdf').on('click', function(event) {
                event.preventDefault();
                window.location.href = exportPdfUrl + '?' + peranParams().toString();
            });
            $('#btn_export_peran_excel').on('click', function(event) {
                event.preventDefault();
                window.location.href = exportExcelUrl + '?' + peranParams().toString();
            });

            updatePeriodOptions();
            loadData();

            $(document).on('click', '.btn-detail-rkm', function() {
                const kodeKaryawan = $(this).data('kode');
                const namaInstruktur = $(this).data('nama');
                const peran = $(this).data('peran');
                const labelPeran = 'Instruktur';

                const year = $('#filter_tahun').val();
                const type = $('#filter_type').val();
                const period = $('#filter_period').val();

                $('#detailNamaInstruktur').text(namaInstruktur);
                $('#detailPeranInstruktur').text(labelPeran);

                $('#tbodyDetailRkm').html(`
                <tr>
                    <td colspan="6" class="text-center py-4">
                        <span class="spinner-border spinner-border-sm me-2"></span>Memuat detail RKM...
                    </td>
                </tr>
            `);

                $('#modalDetailRkm').modal('show');

                let detailUrl = baseUrl + '/detail/' +
                    encodeURIComponent(kodeKaryawan) + '/' +
                    encodeURIComponent(peran) + '/' +
                    encodeURIComponent(year) + '/' +
                    type;

                if (type !== 'year') {
                    detailUrl += '/' + encodeURIComponent(period);
                }

                $.ajax({
                    url: detailUrl,
                    method: 'GET',
                    dataType: 'json'
                }).done(function(response) {
                    if (response.status === 'success') {
                        let html = '';
                        const data = response.data;

                        if (data.length === 0) {
                            html =
                                `<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data RKM untuk peran ini pada periode terpilih.</td></tr>`;
                        } else {
                            data.forEach(function(item, idx) {
                                html += `
                                <tr>
                                    <td class="text-center">${idx + 1}</td>
                                    <td>${escapeHtml(item.nama_materi)}</td>
                                    <td>${escapeHtml(item.nama_perusahaan)}</td>
                                    <td>${escapeHtml(item.tanggal)}</td>
                                    <td>
                                        <span class="badge bg-secondary">${escapeHtml(item.metode_kelas)}</span>
                                    </td>
                                    <td class="text-center fw-bold text-primary">
                                        ${formatNilai(item.rata_rata_feedback)}
                                    </td>
                                </tr>
                            `;
                            });
                        }
                        $('#tbodyDetailRkm').html(html);
                    } else {
                        $('#tbodyDetailRkm').html(
                            `<tr><td colspan="6" class="text-center text-danger py-4">${escapeHtml(response.message)}</td></tr>`
                        );
                    }
                }).fail(function() {
                    $('#tbodyDetailRkm').html(
                        `<tr><td colspan="6" class="text-center text-danger py-4">Gagal memuat data dari server.</td></tr>`
                    );
                });
            });
        });
    </script>
@endsection
