@extends('layouts_office.app')

@section('office_contents')
    {{-- @include('layouts_office.skeleton_stats') --}}
    <div id="real-dashboard" class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0 fw-bold">Rekap Modul</h4>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Tahun</label>
                        <select id="filter-tahun" class="form-select">
                            @for ($y = date('Y'); $y >= 2022; $y--)
                                <option value="{{ $y }}" {{ $y == date('Y') ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Tipe Periode</label>
                        <select id="filter-tipe" class="form-select">
                            <option value="">Semua periode</option>
                            <option value="bulan">Bulan</option>
                            <option value="triwulan">Triwulan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Detail</label>
                        <select id="filter-sub" class="form-select" style="display:none;">
                            <option value="">Pilih...</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary flex-fill" onclick="loadRekap()">Tampilkan</button>
                        <button type="button" class="btn btn-success flex-fill" onclick="exportRekapExcel()">Export Excel</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total nomor</div>
                        <div class="fs-3 fw-bold mt-2" id="total-nomor">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total modul</div>
                        <div class="fs-3 fw-bold mt-2" id="total-modul">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Regular</div>
                        <div class="fs-3 fw-bold mt-2 text-primary" id="total-regular">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Authorize</div>
                        <div class="fs-3 fw-bold mt-2 text-warning" id="total-authorize">0</div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs mb-3" id="rekap-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-data-btn" data-bs-toggle="tab" data-bs-target="#tab-data" type="button" role="tab" aria-controls="tab-data" aria-selected="true">
                    Data
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-grafik-btn" data-bs-toggle="tab" data-bs-target="#tab-grafik" type="button" role="tab" aria-controls="tab-grafik" aria-selected="false">
                    Grafik
                </button>
            </li>
        </ul>

        <div class="tab-content" id="rekap-tabs-content">
            <div class="tab-pane fade show active" id="tab-data" role="tabpanel" aria-labelledby="tab-data-btn">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-0 pt-3 pb-2">
                                <h6 class="mb-0 fw-bold">Materi Regular</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Materi</th>
                                                <th>Kategori</th>
                                                <th>Vendor</th>
                                                <th>Jumlah Modul</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-regular">
                                            <tr>
                                                <td colspan="5" class="text-muted text-center py-4">Belum ada data</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm justify-content-end mb-0 mt-2" id="pagination-regular"></ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-0 pt-3 pb-2">
                                <h6 class="mb-0 fw-bold">Materi Authorize</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Materi</th>
                                                <th>Kategori</th>
                                                <th>Vendor</th>
                                                <th>Jumlah Modul</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-authorize">
                                            <tr>
                                                <td colspan="5" class="text-muted text-center py-4">Belum ada data</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm justify-content-end mb-0 mt-2" id="pagination-authorize"></ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-grafik" role="tabpanel" aria-labelledby="tab-grafik-btn">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h6 class="mb-0 fw-bold">Materi Regular</h6>
                    </div>
                    <div class="card-body">
                        <div id="chart-regular-scroll" class="overflow-auto d-none">
                            <div id="chart-regular-wrap" style="position:relative; width:100%; min-width:680px; height:220px;">
                                <canvas id="chart-regular"></canvas>
                            </div>
                        </div>
                        <div id="chart-regular-navigation" class="d-none d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                            <span id="chart-regular-info" class="small text-muted"></span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" id="chart-regular-prev" onclick="changeChartPage('regular', -1)">Sebelumnya</button>
                                <button type="button" class="btn btn-outline-secondary" id="chart-regular-next" onclick="changeChartPage('regular', 1)">Berikutnya</button>
                            </div>
                        </div>
                        <div class="text-muted small text-center py-4 d-none" id="chart-regular-empty">Tidak ada data</div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 pt-3 pb-2">
                        <h6 class="mb-0 fw-bold">Materi Authorize</h6>
                    </div>
                    <div class="card-body">
                        <div id="chart-authorize-scroll" class="overflow-auto d-none">
                            <div id="chart-authorize-wrap" style="position:relative; width:100%; min-width:680px; height:220px;">
                                <canvas id="chart-authorize"></canvas>
                            </div>
                        </div>
                        <div id="chart-authorize-navigation" class="d-none d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                            <span id="chart-authorize-info" class="small text-muted"></span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" id="chart-authorize-prev" onclick="changeChartPage('authorize', -1)">Sebelumnya</button>
                                <button type="button" class="btn btn-outline-secondary" id="chart-authorize-next" onclick="changeChartPage('authorize', 1)">Berikutnya</button>
                            </div>
                        </div>
                        <div class="text-muted small text-center py-4 d-none" id="chart-authorize-empty">Tidak ada data</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            loadRekap();
        });
        const URL_REKAP = "{{ route('office.modul.rekap.json') }}";
        const URL_EXPORT = @json(route('office.modul.rekap.export'));
        const PER_PAGE = 20;
        const CHART_PAGE_SIZE = 10;
        const chartPages = { regular: 1, authorize: 1 };

        // State per tabel: baris hasil agregasi + halaman aktif
        const tableState = {
            regular: { rows: [], page: 1 },
            authorize: { rows: [], page: 1 },
        };

        // Instance Chart.js per key, biar bisa di-destroy sebelum re-render
        const chartInstances = {
            regular: null,
            authorize: null,
        };

        function populateSubFilter(tipe) {
            const sub = document.getElementById('filter-sub');
            sub.innerHTML = '<option value="">Pilih...</option>';

            if (tipe === 'triwulan') {
                ['Triwulan 1 (Jan-Mar)', 'Triwulan 2 (Apr-Jun)', 'Triwulan 3 (Jul-Sep)', 'Triwulan 4 (Okt-Des)']
                    .forEach((label, index) => {
                        sub.innerHTML += `<option value="${index + 1}">${label}</option>`;
                    });
                sub.style.display = '';
                return;
            }

            if (tipe === 'bulan') {
                [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                ].forEach((label, index) => {
                    sub.innerHTML += `<option value="${index + 1}">${label}</option>`;
                });
                sub.style.display = '';
                return;
            }

            sub.style.display = 'none';
        }

        document.getElementById('filter-tipe').addEventListener('change', function () {
            populateSubFilter(this.value);
        });

        function formatCurrency(value) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(value || 0);
        }

        // Ubah object hasil groupBy() jadi array baris teragregasi {name, kategori, vendor, jumlahModul, totalNominal}
        function buildRows(groupedData) {
            const groups = Object.values(groupedData || {});
            return groups
                .map((rows) => {
                    const first = rows[0] || {};
                    const materi = first.materi || {};
                    const name =
                        materi.nama_materi ||
                        first.nama_materi ||
                        materi.kode_materi ||
                        first.kode_materi ||
                        'Materi tidak diketahui';

                    const kategori = materi.kategori_materi || '-';
                    const vendor = materi.vendor || '-';

                    const totalNominal = rows.reduce(
                        (sum, r) => sum + (Number(r.total) || 0),
                        0
                    );

                    return {
                        name,
                        kategori,
                        vendor,
                        jumlahModul: rows.length,
                        totalNominal
                    };
                })
                .sort((a, b) => b.jumlahModul - a.jumlahModul);
        }

        function renderTable(key) {
            const state = tableState[key];
            const tbody = document.getElementById(`tbody-${key}`);
            const pager = document.getElementById(`pagination-${key}`);
            const colspan = 5;

            if (state.rows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="${colspan}" class="text-muted text-center py-4">Tidak ada data</td></tr>`;
                pager.innerHTML = '';
                return;
            }

            const totalPages = Math.ceil(state.rows.length / PER_PAGE);
            state.page = Math.min(Math.max(state.page, 1), totalPages);

            const start = (state.page - 1) * PER_PAGE;
            const pageRows = state.rows.slice(start, start + PER_PAGE);

            tbody.innerHTML = pageRows.map((row, idx) => `
                <tr>
                    <td>${start + idx + 1}</td>
                    <td>${row.name}</td>
                    <td>${row.kategori}</td>
                    <td>${row.vendor}</td>
                    <td>${row.jumlahModul}</td>
                </tr>
            `).join('');

            renderPagination(key, totalPages);
        }

        function renderPagination(key, totalPages) {
            const pager = document.getElementById(`pagination-${key}`);
            const state = tableState[key];

            if (totalPages <= 1) {
                pager.innerHTML = '';
                return;
            }

            let html = '';
            html += pageItem(key, state.page - 1, '&laquo;', state.page === 1);

            for (let p = 1; p <= totalPages; p++) {
                html += pageItem(key, p, p, false, p === state.page);
            }

            html += pageItem(key, state.page + 1, '&raquo;', state.page === totalPages);
            pager.innerHTML = html;
        }

        function pageItem(key, targetPage, label, disabled, active = false) {
            const cls = ['page-item'];
            if (disabled) cls.push('disabled');
            if (active) cls.push('active');
            return `
                <li class="${cls.join(' ')}">
                    <a class="page-link" href="#" onclick="goToPage('${key}', ${targetPage}); return false;">${label}</a>
                </li>
            `;
        }

        function goToPage(key, page) {
            tableState[key].page = page;
            renderTable(key);
        }

        // Pecah nama materi yang panjang menjadi beberapa baris.
        function wrapChartLabel(label, maxChars = 28) {
            let remaining = String(label || '-').trim() || '-';
            const lines = [];

            while (remaining.length > maxChars) {
                const whitespace = remaining.lastIndexOf(' ', maxChars);
                const cut = whitespace > 0 ? whitespace : maxChars;
                lines.push(remaining.slice(0, cut));
                remaining = remaining.slice(cut).trim();
            }

            if (remaining) lines.push(remaining);
            return lines;
        }

        function changeChartPage(key, direction) {
            const totalPages = Math.max(1, Math.ceil(tableState[key].rows.length / CHART_PAGE_SIZE));
            chartPages[key] = Math.max(1, Math.min(totalPages, chartPages[key] + direction));
            renderChart(key);
        }

        function renderChart(key) {
            // Render ketika tab Grafik terlihat agar ukuran canvas tidak salah.
            if (!document.getElementById('tab-grafik').classList.contains('active')) {
                return;
            }

            const canvas = document.getElementById(`chart-${key}`);
            const wrap = document.getElementById(`chart-${key}-wrap`);
            const scroll = document.getElementById(`chart-${key}-scroll`);
            const emptyEl = document.getElementById(`chart-${key}-empty`);
            const navigation = document.getElementById(`chart-${key}-navigation`);
            const allRows = tableState[key].rows;

            if (chartInstances[key]) {
                chartInstances[key].destroy();
                chartInstances[key] = null;
            }

            if (allRows.length === 0) {
                scroll.classList.add('d-none');
                navigation.classList.add('d-none');
                emptyEl.classList.remove('d-none');
                return;
            }

            const totalPages = Math.ceil(allRows.length / CHART_PAGE_SIZE);
            chartPages[key] = Math.max(1, Math.min(totalPages, chartPages[key]));
            const start = (chartPages[key] - 1) * CHART_PAGE_SIZE;
            const rows = allRows.slice(start, start + CHART_PAGE_SIZE);
            const labels = rows.map(row => wrapChartLabel(row.name));
            const maxLines = Math.max(...labels.map(lines => lines.length));
            const rowHeight = Math.max(38, maxLines * 15 + 14);

            // Tinggi mengikuti jumlah baris dan panjang label, bukan tinggi canvas tetap.
            wrap.style.height = `${Math.max(180, rows.length * rowHeight + 64)}px`;
            scroll.classList.remove('d-none');
            emptyEl.classList.add('d-none');
            navigation.classList.remove('d-none');
            document.getElementById(`chart-${key}-info`).textContent =
                `${start + 1}–${start + rows.length} dari ${allRows.length} materi`;
            document.getElementById(`chart-${key}-prev`).disabled = chartPages[key] === 1;
            document.getElementById(`chart-${key}-next`).disabled = chartPages[key] === totalPages;

            const barColor = key === 'authorize' ? '#ffc107' : '#0d6efd';

            chartInstances[key] = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Jumlah Data Modul',
                        data: rows.map(row => row.jumlahModul),
                        backgroundColor: barColor,
                        borderRadius: 4,
                        maxBarThickness: 24,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 8, right: 12, bottom: 8, left: 4 },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (items) => rows[items[0].dataIndex].name,
                                afterLabel: (ctx) => {
                                    const row = rows[ctx.dataIndex];
                                    return [`Kategori: ${row.kategori}`, `Vendor: ${row.vendor}`];
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            title: { display: true, text: 'Jumlah Data Modul' },
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                autoSkip: false,
                                padding: 8,
                                maxRotation: 0,
                                font: { size: 12, lineHeight: 1.2 },
                            },
                        },
                    },
                },
            });
        }

        document.getElementById('tab-grafik-btn').addEventListener('shown.bs.tab', () => {
            renderChart('regular');
            renderChart('authorize');
        });

        function getRekapFilterParams() {
            const params = new URLSearchParams();
            const tahun = document.getElementById('filter-tahun').value;
            const tipe = document.getElementById('filter-tipe').value;
            const sub = document.getElementById('filter-sub').value;

            if (tahun) params.append('tahun', tahun);
            if (tipe === 'bulan' && sub) params.append('bulan', sub);
            if (tipe === 'triwulan' && sub) params.append('triwulan', sub);

            return params;
        }

        function exportRekapExcel() {
            const params = getRekapFilterParams();
            const query = params.toString();
            window.location.href = query ? `${URL_EXPORT}?${query}` : URL_EXPORT;
        }

        function loadRekap() {
            const params = getRekapFilterParams();

            fetch(`${URL_REKAP}?${params.toString()}`)
                .then((response) => response.json())
                .then((data) => {
                    document.getElementById('total-nomor').textContent = data.total_nomor ?? 0;
                    document.getElementById('total-modul').textContent = data.total_modul ?? 0;
                    document.getElementById('total-regular').textContent = data.total_regular ?? 0;
                    document.getElementById('total-authorize').textContent = data.total_authorize ?? 0;

                    tableState.regular = { rows: buildRows(data.data_regular), page: 1 };
                    tableState.authorize = { rows: buildRows(data.data_authorize), page: 1 };

                    chartPages.regular = 1;
                    chartPages.authorize = 1;
                    renderTable('regular');
                    renderTable('authorize');
                    renderChart('regular');
                    renderChart('authorize');
                })
                .catch(() => {
                    document.getElementById('total-nomor').textContent = 0;
                    document.getElementById('total-modul').textContent = 0;
                    document.getElementById('total-regular').textContent = 0;
                    document.getElementById('total-authorize').textContent = 0;
                    tableState.regular = { rows: [], page: 1 };
                    tableState.authorize = { rows: [], page: 1 };
                    chartPages.regular = 1;
                    chartPages.authorize = 1;
                    renderTable('regular');
                    renderTable('authorize');
                    renderChart('regular');
                    renderChart('authorize');
                });
        }

        loadRekap();
    </script>
    </div> <!-- End of real-dashboard -->
@endsection
