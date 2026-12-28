const fmt1 = (v) => (Number(v) || 0).toFixed(1);

(function() {
    'use strict';

    function hideSkeleton(id) {
        const el = document.getElementById(id);
        if (el) {
            el.style.display = 'none';
            el.classList.add('hidden');
        }
    }

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true; 
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    let chartJsLoaded = false;
    let sweetalertLoaded = false;
    let chartJsPromise = null;
    let sweetalertPromise = null;

    function ensureChartJs() {
        if (chartJsLoaded) return Promise.resolve();
        if (!chartJsPromise) {
            chartJsPromise = loadScript('https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js')
                .then(() => { chartJsLoaded = true; });
        }
        return chartJsPromise;
    }

    function ensureSweetAlert() {
        if (sweetalertLoaded) return Promise.resolve();
        if (!sweetalertPromise) {
            sweetalertPromise = loadScript('https://cdn.jsdelivr.net/npm/sweetalert2@11')
                .then(() => { sweetalertLoaded = true; });
        }
        return sweetalertPromise;
    }

    if ('requestIdleCallback' in window) {
        requestIdleCallback(() => ensureChartJs(), { timeout: 2000 });
    } else {
        setTimeout(() => ensureChartJs(), 1500);
    }

    let kpiChart = null;
    let kpiPieChart = null;
    let exportCtx = {};
    let exportModal = null;

    function getExportModal() {
        if (!exportModal) {
            exportModal = new bootstrap.Modal(document.getElementById('exportFilterModal'));
        }
        return exportModal;
    }

    function initYearOptions() {
        const sel = document.getElementById('filterTahun');
        if (!sel) return;
        const cur = new Date().getFullYear();
        sel.innerHTML = '<option value="">Semua Tahun</option>';
        for (let y = cur; y >= cur - 4; y--) {
            sel.insertAdjacentHTML('beforeend', `<option value="${y}">${y}</option>`);
        }
    }

    function getInitials(nama) {
        return (nama || '?').split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
    }

    function renderGradeBadge(g) {
        return g ? ` <span class="badge bg-${g.badge} ms-1" title="Grade KPI">${g.display}</span>` : '';
    }

    function classifyEmployee(progress, currentMonth) {
        if (currentMonth === 12) {
            return { label: progress >= 80 ? 'Top' : progress >= 60 ? 'Cukup' : 'Kurang' };
        }
        if (progress === 0) {
            return currentMonth <= 3 ? { label: 'Baru', neutral: true } : { label: 'Perlu Bimbingan' };
        }
        return { label: progress >= 80 ? 'On Track' : 'Dalam Proses' };
    }

    const DEFAULT_DIVISI = 'Office';

    function ensureDivisi(preferred) {
        const select = document.getElementById('selectDivisi');
        const options = Array.from(select.options).filter(o => !o.disabled && o.value.trim() !== '');
        const find = name => options.find(
            o => o.value.trim().toLowerCase() === (name || '').trim().toLowerCase()
        );

        let match = find(preferred) || find(DEFAULT_DIVISI);

        if (!match) {
            match = new Option(DEFAULT_DIVISI, DEFAULT_DIVISI);
            select.add(match);
        }

        match.selected = true;
        return match.value;
    }

    function loadData() {
        // 1. PAKSA TAMPILAN SKELETON, SEMBUNYIKAN DATA ASLI
        const skeletonView = document.getElementById('overview-skeleton-view');
        const realView = document.getElementById('overview-real-view');
        
        if (skeletonView) skeletonView.classList.remove('d-none');
        if (realView) {
            realView.classList.add('d-none');
            realView.classList.remove('fade-in-content'); // Reset animasi
        }

        const divisi = ensureDivisi(document.getElementById('selectDivisi').value);
        const tahun = document.getElementById('selectTahun').value || window.KPI_CONFIG.currentYear;
        const idKaryawan = document.getElementById('inputIdKaryawan').value || window.KPI_CONFIG.userId;

        const namaUser = window.KPI_CONFIG.userName || 'Anda';
        document.getElementById('overviewTitle').textContent = `Overview Divisi ${divisi || '-'} ${tahun}`;
        document.getElementById('employeeTitle').innerHTML = `<i class="fa-solid fa-users" aria-hidden="true"></i> Karyawan di Departemen`;

        const formData = new FormData(document.getElementById('FormFilter'));
        if (!formData.has('id_karyawan') && idKaryawan) {
            formData.append('id_karyawan', idKaryawan);
        }
        const params = new URLSearchParams(formData);

        fetch(`${window.KPI_CONFIG.getOverview}?${params}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(data => {
                // 2. DATA SUDAH SIAP: TUKAR TAMPILAN
                if (skeletonView) skeletonView.classList.add('d-none');
                if (realView) {
                    realView.classList.remove('d-none');
                    // Trigger reflow agar animasi berjalan
                    void realView.offsetWidth; 
                    realView.classList.add('fade-in-content');
                }

                // 3. UPDATE DOM DENGAN DATA ASLI
                updateStats(data);
                updateEmployeeGrid(data.karyawan_departemen);
                updateLowPerf(data.karyawan_departemen);
                updateCharts(data.statistik_karyawan, data.distribusi_nilai);
                updateTargetTable(data.daftar_target_kpi);
            })
            .catch(err => {
                console.error('Load error:', err);
                // Tampilkan error di dalam real view jika gagal
                if (skeletonView) skeletonView.classList.add('d-none');
                if (realView) realView.classList.remove('d-none');
                
                ensureSweetAlert().then(() => {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: 'Tidak dapat memuat data. Coba lagi.' });
                });
            });
    }

    function updateStats(data) {
        const totalEl = document.getElementById('totalTarget');
        const rataEl = document.getElementById('rataProgress');
        const aktifEl = document.getElementById('kpiAktif');
        const selesaiEl = document.getElementById('kpiSelesai');

        if (totalEl) totalEl.textContent = (data.total_target || 0) + ' Target';
        if (rataEl) rataEl.innerHTML = (data.rata_rata_progress || 0).toFixed(1) + '%' + KpiGrade.infoButton();
        if (aktifEl) aktifEl.textContent = data.kpi_aktif || 0;
        if (selesaiEl) selesaiEl.textContent = data.kpi_selesai || 0;
        
        // Hapus panggilan hideSkeleton lama karena sudah ditangani oleh swap container
    }

    function updateEmployeeGrid(employees) {
        const el = document.getElementById('employeeList');
        if (!employees || !employees.length) {
            el.innerHTML = `<div class="empty-state"><i class="fa-solid fa-users-slash" aria-hidden="true"></i><p>Tidak ada data karyawan</p></div>`;
            return;
        }
        const month = new Date().getMonth() + 1;
        const year = new Date().getFullYear();
        let html = '<div class="emp-grid">';

        employees.forEach(emp => {
            const progressNumber = parseFloat(emp.rata_rata_progress ?? 0);
            const progressDisplay = progressNumber.toFixed(1);
            const info = classifyEmployee(progressNumber, month);
            const initial = getInitials(emp.nama);

            html += `
                <div class="emp-card" data-id="${emp.id_karyawan}">
                    <div class="emp-avatar" style="background:#eef2ff;color:#4f46e5">${initial}</div>
                                <div class="emp-info">
                        <div class="emp-name">${emp.nama}</div>
                        <div class="emp-jabatan">${emp.jabatan}</div>
                        <div class="emp-progress-wrapper">
                            <div class="emp-progress-val" style="color:#1e293b">${progressDisplay}%</div>
                            <div class="emp-badge">${KpiGrade.pill(progressNumber, info.label, { neutral: info.neutral, nama: emp.nama, total: emp.jumlah_target })}${emp.grade && progressNumber > 0 ? KpiGrade.badge(emp.grade, { nama: emp.nama, total: emp.jumlah_target }) : ''}</div>
                        </div>
                    </div>
                    <div class="emp-actions">
                        <button class="btn btn-sm btn-outline-primary emp-export-btn" type="button" data-id="${emp.id_karyawan}" data-tahun="${year}">
                            <i class="fas fa-download" aria-hidden="true"></i>
                        </button>
                        <div class="emp-export-menu" style="display:none;">
                            <a class="dropdown-item btn-export-emp" href="#" data-type="excel" data-id="${emp.id_karyawan}" data-tahun="${year}">
                                <i class="fas fa-file-excel text-success me-1" aria-hidden="true"></i> Excel
                            </a>
                            <a class="dropdown-item btn-export-emp" href="#" data-type="pdf" data-id="${emp.id_karyawan}" data-tahun="${year}">
                                <i class="fas fa-file-pdf text-danger me-1" aria-hidden="true"></i> PDF
                            </a>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary emp-detail-btn me-1" type="button" data-id="${emp.id_karyawan}" title="Lihat detail KPI">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>`;
        });

        html += '</div>';
        el.innerHTML = html;
    }

    function updateLowPerf(employees) {
        const el = document.getElementById('lowPerformanceList');
        const low = (employees || []).filter(e => (e.rata_rata_progress || 0) < 50);
        
        if (!low.length) {
            el.innerHTML = `<div class="empty-state"><i class="fa-solid fa-circle-check text-success" aria-hidden="true"></i><p>Semua karyawan dalam performa baik</p></div>`;
            return;
        }
        
        el.innerHTML = low.map(emp => `
            <div class="low-perf-item d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div class="lp-name">${emp.nama}</div>
                    <div class="lp-jabatan">${emp.jabatan}</div>
                </div>
                <div class="lp-val">${(emp.rata_rata_progress || 0).toFixed(1)}%</div>
            </div>`).join('');
    }

    function updateCharts(empStats, distribution) {
        ensureChartJs().then(() => {
            if (kpiChart) { kpiChart.destroy(); kpiChart = null; }
            if (kpiPieChart) { kpiPieChart.destroy(); kpiPieChart = null; }

            const names = (empStats || []).map(i => i.nama);
            const progress = (empStats || []).map(i => (i.rata_rata_progress || 0).toFixed(1));
            const targets = (empStats || []).map(i => i.jumlah_target || 0);

            const borderColors = progress.map(p => KpiGrade.color(Number(p)).solid);
            const barColors = borderColors.map(c => c + 'a6');

            // Render Chart Bar
            kpiChart = new Chart(document.getElementById('kpiChart'), {
                type: 'bar',
                data: {
                    labels: names,
                    datasets: [{
                        label: 'Progress (%)',
                        data: progress,
                        backgroundColor: barColors,
                        borderColor: borderColors,
                        borderWidth: 2,
                        borderRadius: 8,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Total Target',
                        data: targets,
                        type: 'line',
                        borderColor: '#6366f1',
                        backgroundColor: 'transparent',
                        borderWidth: 3,
                        pointBackgroundColor: '#6366f1',
                        pointRadius: 5,
                        fill: false,
                        yAxisID: 'y1',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top', labels: { usePointStyle: true, padding: 15 } },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,.9)',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: ctx => ctx.dataset.label === 'Progress (%)' ? `Progress: ${Number(ctx.parsed.y).toFixed(1)}%` : `Total Target: ${ctx.parsed.y}`
                            }
                        }
                    },
                    scales: {
                        y: { type: 'linear', position: 'left', min: 0, ticks: { callback: v => v + '%' }, grid: { drawOnChartArea: false }, title: { display: true, text: 'Progress (%)', font: { weight: '600' } } },
                        y1: { type: 'linear', position: 'right', min: 0, grid: { drawOnChartArea: false }, title: { display: true, text: 'Total Target', font: { weight: '600' } } },
                        x: { grid: { display: false }, title: { display: true, text: 'Karyawan', font: { weight: '600' } } }
                    }
                }
            });

            // Render Chart Pie
            const pieLabels = Object.keys(distribution || {});
            const pieData = Object.values(distribution || {});

            kpiPieChart = new Chart(document.getElementById('kpiPieChart'), {
                type: 'doughnut',
                data: {
                    labels: pieLabels,
                    datasets: [{
                        data: pieData,
                        backgroundColor: ['#6366f1', '#818cf8', '#94a3b8', '#f59e0b', '#f43f5e'],
                        borderWidth: 0,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 15 } },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,.9)',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: ctx => {
                                    const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                    const pct = total ? Math.round((ctx.parsed / total) * 100) : 0;
                                    return `${ctx.label}: ${ctx.parsed} (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
            
        });
    }
    let targetTableInstance = null;

    function updateTargetTable(targets) {
        const $table = $('#targetTable');
        const tbody = document.querySelector('#targetTableBody');

        if ($.fn.DataTable.isDataTable($table)) {
            $table.DataTable().clear().destroy();
        }

        tbody.innerHTML = '';

        if (!targets || !targets.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                        Tidak ada data target
                    </td>
                </tr>`;
            return;
        }

        const tableData = targets.map(t => {
            const pct = Number(t.progress ?? 0).toFixed(1);
            const barColor = KpiGrade.color(Number(pct)).solid;

            return [
                `<strong>${t.judul}</strong>`,
                t.periode,
                t.target,
                `<div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height:8px;border-radius:4px;">
                        <div class="progress-bar" style="width:${pct}%;background:${barColor};"></div>
                    </div>
                    <small class="fw-semibold">${pct}%</small>
                </div>`,
                KpiGrade.pill(Number(pct), t.status, { nama: t.judul, kind: 'target' })
            ];
        });

        targetTableInstance = $table.DataTable({
            data: tableData,
            columns: [
                { title: 'Judul' },
                { title: 'Periode' },
                { title: 'Target' },
                { title: 'Progress' },
                { title: 'Status' }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(difilter dari _MAX_ total data)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                },
                emptyTable: "Tidak ada data yang tersedia"
            },
            pageLength: 10, 
            lengthChange: false, 
            ordering: true,
            responsive: true,
            deferRender: true, 
            scrollCollapse: false
        });
    }

    function handleDeptExport(event, type) {
        event.preventDefault();
        const divisi = document.getElementById('selectDivisi').value;
        const tahun = document.getElementById('selectTahun').value || window.KPI_CONFIG.currentYear;
        const idKaryawan = document.getElementById('inputIdKaryawan').value || window.KPI_CONFIG.userId;

        if (!divisi) {
            ensureSweetAlert().then(() => {
                Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Pilih Departemen terlebih dahulu.' });
            });
            return;
        }

        const baseUrl = type === 'excel' ? window.KPI_CONFIG.exportDeptExcel : window.KPI_CONFIG.exportDeptPdf;
        window.location.href = `${baseUrl}?divisi=${encodeURIComponent(divisi)}&tahun=${tahun}&id_karyawan=${idKaryawan}`;
    }

    let karyawanAktif = null;
    let targetKaryawan = [];
    let nomorPermintaan = 0;

    const bodyDetail = () => document.getElementById('bodyContentDetailTarget');

    function kerangkaModal(judul, isi, tombolKembali) {
        return `
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    ${tombolKembali ? '<button type="button" class="btn btn-sm btn-outline-secondary ov-back"><i class="fas fa-arrow-left"></i> Kembali</button>' : ''}
                    <h5 class="modal-title fw-bold">${judul}</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">${isi}</div>`;
    }

    const pesanModal = (teks) => `<div class="text-center text-muted py-5">${teks}</div>`;
    const spinnerModal = '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';

    function formatNilai(tipe, nilai) {
        if (tipe === 'rupiah') return 'Rp ' + Number(nilai || 0).toLocaleString('id-ID');
        if (tipe === 'persen') return fmt1(nilai) + '%';
        return nilai ?? '-';
    }

    function filterTargetGap(daftar) {
        const jabatan = String(window.KPI_CONFIG.userJabatan || '').toLowerCase().trim();
        if (jabatan.includes('koordinator') || ['gm', 'hrd', 'direktur utama', 'direktur'].includes(jabatan)) return daftar;

        return daftar.filter(t => {
            const route = String(t.asistant_route || t.assistant_route || t.condition || '').toLowerCase();
            const judul = String(t.judul || '').toLowerCase();
            return !route.includes('gap kompetensi') && !route.includes('persentase gap')
                && !judul.includes('gap performa') && !judul.includes('gap kompetensi');
        });
    }

    function tampilDaftarTarget() {
        const baris = targetKaryawan.map(t => {
            const capaian = Number(t.achievement_percent ?? 0);
            return `
                <button type="button" class="list-group-item list-group-item-action ov-target" data-id="${t.id}">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <div class="fw-semibold text-dark">${t.judul}</div>
                            <div class="small text-muted">${t.periode} · ${t.status}</div>
                            <div class="small">Realisasi <strong>${formatNilai(t.tipe_target, t.progress)}</strong> dari target <strong>${formatNilai(t.tipe_target, t.target)}</strong></div>
                        </div>
                        <div class="fw-bold fs-5 flex-shrink-0" style="color:${KpiGrade.color(capaian).text}">${fmt1(capaian)}%</div>
                    </div>
                </button>`;
        }).join('');

        bodyDetail().innerHTML = kerangkaModal(
            karyawanAktif.nama,
            baris ? `<div class="list-group">${baris}</div>` : pesanModal('Belum ada target KPI')
        );
    }

    function openDetailKaryawan(id, nama) {
        const nomor = ++nomorPermintaan;
        karyawanAktif = { id, nama };
        targetKaryawan = [];

        bodyDetail().innerHTML = kerangkaModal(nama, spinnerModal);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('detailTargetModal')).show();

        const tahun = document.getElementById('selectTahun').value || window.KPI_CONFIG.currentYear;

        $.ajax({
            url: window.KPI_CONFIG.dataPersonal,
            data: { tahun, id_karyawan: id },
            dataType: 'json',
            success(response) {
                if (nomor !== nomorPermintaan) return;
                if (!response.success) {
                    bodyDetail().innerHTML = kerangkaModal(nama, pesanModal(response.message || 'Gagal memuat data'));
                    return;
                }
                targetKaryawan = filterTargetGap(response.daftar_target_pribadi || []);
                tampilDaftarTarget();
            },
            error() {
                if (nomor !== nomorPermintaan) return;
                bodyDetail().innerHTML = kerangkaModal(nama, pesanModal('Gagal memuat data. Silakan coba lagi.'));
            }
        });
    }

    function tampilDetailTarget(idTarget) {
        const nomor = ++nomorPermintaan;
        bodyDetail().innerHTML = kerangkaModal('Detail Target', spinnerModal, true);

        $.ajax({
            url: window.KPI_CONFIG.detailRoute,
            data: { id: idTarget, idUser: karyawanAktif.id },
            dataType: 'json',
            success(response) {
                if (nomor !== nomorPermintaan) return;
                const data = response.detail?.[0]?.data;
                if (!data) {
                    bodyDetail().innerHTML = kerangkaModal('Detail Target', pesanModal('Belum ada data'), true);
                    return;
                }
                ensureChartJs().then(() => {
                    if (nomor !== nomorPermintaan) return;
                    renderDetailTarget(data);
                });
            },
            error() {
                if (nomor !== nomorPermintaan) return;
                bodyDetail().innerHTML = kerangkaModal('Detail Target', pesanModal('Gagal memuat data. Silakan coba lagi.'), true);
            }
        });
    }

    function renderDetailTarget(data) {
        const contents = KpiDetail.buildContents(data, 'personal');
        const capaian = Number(data.achievement ?? 0);
        const warna = KpiGrade.color(capaian);
        const hariIni = new Date().toISOString().split('T')[0];
        const lewat = hariIni >= data.tenggat_waktu;
        const status = capaian >= 100 ? 'Mencapai Target' : lewat ? 'Target Gagal' : 'Sedang Berjalan';
        const detail = data.data_detail || {};

        let target = data.nilai_target;
        let realisasi = detail.progress;
        let gap = detail.gap;

        if (data.tipe_target === 'persen') {
            target = data.nilai_target + ' %';
            realisasi = fmt1(detail.progress) + ' %';
            gap = fmt1(detail.gap) + ' %';
        } else if (data.tipe_target === 'rupiah') {
            target = formatNilai('rupiah', data.nilai_target);
            realisasi = formatNilai('rupiah', detail.progress);
            gap = formatNilai('rupiah', Math.abs(detail.gap));
        }

        const isi = `
            <div class="container-fluid p-3">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge bg-primary">${data.jangka_target}</span>
                                    ${KpiGrade.pill(capaian, status, { nama: data.judul, kind: 'target' })}
                                </div>
                                <div class="row text-center mb-3">
                                    <div class="col"><small class="text-muted d-block">Target</small><h4 class="fw-bold mb-0">${target}</h4></div>
                                    <div class="col"><small class="text-muted d-block">Realisasi</small><h1 class="fw-bold mb-0" style="color:${warna.text}">${realisasi}</h1></div>
                                    <div class="col"><small class="text-muted d-block">Gap</small><h4 class="fw-bold text-danger mb-0">${data.is_inverse === true ? gap : `-${gap}`}</h4></div>
                                </div>
                                <div class="mb-1"><span class="text-muted small">Pencapaian</span> <span class="fw-bold fs-5" style="color:${warna.text}">${fmt1(capaian)}%</span></div>
                                <div class="progress mb-3" style="height:18px;"><div class="progress-bar progress-bar-striped" style="width:${Math.min(100, capaian)}%;background:${warna.solid}"></div></div>
                                <div class="text-muted mb-4"><i class="fas fa-calendar-days me-1"></i> Deadline: <strong>${data.tenggat_waktu}</strong></div>
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <h6 class="fw-semibold text-secondary">INFORMASI KPI</h6>
                                        <div class="small mb-1">KPI Divisi: <strong>${data.divisi_kpi || '-'}</strong></div>
                                        <div class="small mb-1">KPI Jabatan: <strong>${data.jabatan_kpi || '-'}</strong></div>
                                        <div class="small">Pembuat: <strong>${data.pembuat || '-'}</strong></div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-semibold text-secondary">KARYAWAN</h6>
                                        <div style="overflow-y:auto;max-height:140px;">${contents.karyawanHtml}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow h-100 border-0 rounded-4">
                            <div class="card-body d-flex flex-column">${contents.pieChart}</div>
                        </div>
                    </div>
                </div>
                ${contents.trafikSales}
                ${contents.kontribusiSales}
                ${contents.statisticChart}
                ${contents.kalenderInstruktur}
            </div>`;

        bodyDetail().innerHTML = kerangkaModal(`${data.judul} · ${karyawanAktif.nama}`, isi, true);
        setTimeout(() => KpiDetail.afterRender(data, 'personal', contents), 50);
    }

    document.getElementById('bodyContentDetailTarget').addEventListener('click', (e) => {
        const item = e.target.closest('.ov-target');
        if (item) return tampilDetailTarget(item.dataset.id);

        if (e.target.closest('.ov-back')) {
            nomorPermintaan++;
            tampilDaftarTarget();
        }
    });

    document.getElementById('detailTargetModal').addEventListener('hidden.bs.modal', () => {
        nomorPermintaan++;
        bodyDetail().innerHTML = '';
    });
    
    function handleEmpExport(type, id, tahun) {
        exportCtx = { type, id, tahun };
        document.getElementById('filterTahun').value = tahun;
        document.getElementById('filterPeriode').value = 'all';
        document.getElementById('filterQuarterWrap').classList.add('d-none');
        getExportModal().show();
    }

    // =========================================================================
    // 4. EVENT DELEGATION (Performa Tinggi untuk Konten Dinamis)
    // =========================================================================
    // Menggunakan satu event listener di document, bukan menempelkan listener 
    // ke setiap tombol secara individual. Ini menghemat memori secara signifikan.
    
    document.getElementById('filterPeriode').addEventListener('change', function() {
        document.getElementById('filterQuarterWrap').classList.toggle('d-none', this.value !== 'kuartalan');
    });

    document.getElementById('btnApplyExport').addEventListener('click', function() {
        const params = new URLSearchParams({
            id_karyawan: exportCtx.id,
            tahun: document.getElementById('filterTahun').value || exportCtx.tahun,
            periode: document.getElementById('filterPeriode').value,
            quarter: document.getElementById('filterQuarterWrap').classList.contains('d-none') ? '' : document.getElementById('filterQuarter').value
        });
        const baseUrl = exportCtx.type === 'pdf' ? window.KPI_CONFIG.exportMonitoringPdf : window.KPI_CONFIG.exportMonitoringExcel;
        window.open(`${baseUrl}?${params}`);
        getExportModal().hide();
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.filter-bar .dropdown')) {
            document.querySelectorAll('.filter-bar .dropdown-menu').forEach(m => m.classList.remove('show'));
        }

        if (!e.target.closest('.emp-actions')) {
            document.querySelectorAll('.emp-export-menu').forEach(m => m.style.display = 'none');
        }

        const deptBtn = e.target.closest('.btn-export-dept');
        if (deptBtn) { e.preventDefault(); handleDeptExport(e, deptBtn.dataset.type); return; }

        const exportBtn = e.target.closest('.emp-export-btn');
        if (exportBtn) {
            e.stopPropagation();
            const menu = exportBtn.nextElementSibling;
            const isOpen = menu.style.display === 'block';
            document.querySelectorAll('.emp-export-menu').forEach(m => m.style.display = 'none');
            menu.style.display = isOpen ? 'none' : 'block';
            return;
        }

        const detailBtn = e.target.closest('.emp-detail-btn');
        if (detailBtn) {
            const nama = detailBtn.closest('.emp-card').querySelector('.emp-name').textContent;
            openDetailKaryawan(detailBtn.dataset.id, nama);
            return;
        }

        const empExport = e.target.closest('.btn-export-emp');
        if (empExport) {
            e.preventDefault();
            e.stopPropagation();
            document.querySelectorAll('.emp-export-menu').forEach(m => m.style.display = 'none');
            handleEmpExport(empExport.dataset.type, empExport.dataset.id, empExport.dataset.tahun);
            return;
        }

        const empCard = e.target.closest('.emp-card');
        if (empCard && !e.target.closest('.emp-actions')) {
            const id = empCard.dataset.id;
            if (id) window.location.href = `/kpi-data/overview/index/personal/${id}`;
        }
    });

    document.getElementById('FormFilter').addEventListener('submit', function(e) {
        e.preventDefault();
        loadData();
    });

    initYearOptions();

    ensureDivisi(window.KPI_CONFIG.userDivisi);
    loadData();
})();