const escapeHtml =
    window.escapeHtml ||
    (window.escapeHtml = function (value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    });

const MONTH_NAMES = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const BAR_BG_COLORS = [
    'rgba(75, 192, 192, 0.2)',
    'rgba(255, 99, 132, 0.2)',
    'rgba(54, 162, 235, 0.2)',
    'rgba(255, 206, 86, 0.2)',
    'rgba(153, 102, 255, 0.2)',
    'rgba(255, 159, 64, 0.2)',
    'rgba(201, 203, 207, 0.2)',
];

const BAR_BORDER_COLORS = [
    'rgba(75, 192, 192, 1)',
    'rgba(255, 99, 132, 1)',
    'rgba(54, 162, 235, 1)',
    'rgba(255, 206, 86, 1)',
    'rgba(153, 102, 255, 1)',
    'rgba(255, 159, 64, 1)',
    'rgba(201, 203, 207, 1)',
];

// Module-scoped state (explicitly declared for ES module strict mode)
let chartLabels = [];
let chartData = [];
let chartJudul = '';
let salesCarTimer = null;
let projectCarTimer = null;
let resizeBound = false;

let loadedTabYear = {};
let eduMetricsLoaded = false;
let bulanListPromise = null;

// Chart instances
let jumlahUpdateMateriChart = null;
let silabusPerInstrukturPerTahunChart = null;
let feedbackChart = null;
let hariMengajarChartInstance = null;
let jumlahTicketingChart = null;
let jumlahPICChart = null;
let rerataDurasiChartInstance = null;
let rerataKetepatanResponseChart = null;
let jumlahPermintaanPerBulanChart = null;
let permintaanSeringDiajukanChart = null;
let slaProgrammerChart = null;
let slaTsTimChart = null;

function getSelectedYear() {
    return (
        $('#tahun').val() ||
        $('#globalTahunFilter').val() ||
        String(new Date().getFullYear())
    );
}

function clearChartEmptyState(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    canvas.classList.remove('d-none');
    const existing = canvas.parentElement?.querySelector(
        `.chart-empty-state[data-for="${canvasId}"]`
    );
    if (existing) existing.remove();
    return canvas;
}

function setChartEmptyState(canvasId, message, destroyInstance) {
    if (typeof destroyInstance === 'function') {
        try {
            destroyInstance();
        } catch (e) {
            console.warn('Error destroying chart:', e);
        }
    }
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    canvas.classList.add('d-none');
    let msgEl = canvas.parentElement?.querySelector(
        `.chart-empty-state[data-for="${canvasId}"]`
    );
    if (!msgEl) {
        msgEl = document.createElement('p');
        msgEl.className = 'chart-empty-state text-muted text-center py-4 mb-0';
        msgEl.dataset.for = canvasId;
        canvas.insertAdjacentElement('afterend', msgEl);
    }
    msgEl.textContent = message || 'Data tidak tersedia';
}

function showBootstrapTab(triggerEl) {
    if (!triggerEl) return;
    if (window.bootstrap && window.bootstrap.Tab) {
        const tab =
            window.bootstrap.Tab.getInstance(triggerEl) ||
            new window.bootstrap.Tab(triggerEl);
        tab.show();
    } else {
        $(triggerEl).trigger('click');
    }
}

function initializeYearlySales() {
    const year = getSelectedYear();
    if (!year) return;

    // Hanya fetch progress bar di atas lipatan + tab utama yang sedang aktif
    getYearlySales(year);
    getProjectTarget(year);
    loadActiveMainTabData(year);
}

function loadActiveMainTabData(year) {
    const activeMainBtn = document.querySelector('#chart button.nav-link.active');
    const activeId = activeMainBtn ? activeMainBtn.id : 'inix-tab';

    switch (activeId) {
        case 'inix-tab':
            if (loadedTabYear['inix'] !== year) {
                loadedTabYear['inix'] = year;
                fetchTabInix(year);
            }
            break;
        case 'sales-tab':
            ensureSubTabActiveAndLoad('#sales-pills-tab', '#pills-perquartal-tab', year);
            break;
        case 'office-tab':
            ensureSubTabActiveAndLoad('#office-pills-tab', '#pills-analisiskelas-tab', year);
            break;
        case 'instruktur-tab':
            if (!eduMetricsLoaded) {
                eduMetricsLoaded = true;
                dashboardEdu();
            }
            ensureSubTabActiveAndLoad(
                '#instruktur-pills-tab',
                '#pills-nilaifeedbackperbulan-tab',
                year
            );
            break;
        case 'itsm-tab':
            ensureItsmBulanFilters();
            ensureSubTabActiveAndLoad('#itsm-pills-tab', '#pills-jumlah-pic-tab', year);
            break;
    }
}

function ensureSubTabActiveAndLoad(pillsListSelector, defaultPillSelector, year) {
    const activePill = document.querySelector(`${pillsListSelector} button.nav-link.active`);
    if (!activePill) {
        const defaultBtn = document.querySelector(defaultPillSelector);
        if (defaultBtn) {
            showBootstrapTab(defaultBtn);
        }
        return;
    }
    loadSubTabByTriggerId(activePill.id, year, false);
}

function loadSubTabByTriggerId(triggerId, year, forceReload = false) {
    if (!triggerId) return;
    const currentYear = year || getSelectedYear();

    // Non-year-scoped ITSM charts use 'static' cache key unless forced
    const nonYearTabs = new Set([
        'pills-jumlah-pic-tab',
        'pills-jumlah-ticketing-tab',
        'pills-rerata-durasi-tab',
        'pills-jumlah-permintaan-tab',
        'pills-permintaan-sering-diajukan-tab',
        'pills-sla-event-tab',
        'pills-uptime-presentase-tab',
    ]);
    const cacheToken = nonYearTabs.has(triggerId) ? 'static' : currentYear;

    if (!forceReload && loadedTabYear[triggerId] === cacheToken) {
        return;
    }

    switch (triggerId) {
        // Sales sub-tabs
        case 'pills-perquartal-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchPenjualanPerSalesPerQuartal(currentYear);
            break;
        case 'pills-bulan-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchPenjualanPerSalesPerTahun(currentYear);
            break;

        // Office sub-tabs
        case 'pills-analisiskelas-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchKelasAnalisis(currentYear);
            break;
        case 'pills-absen-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchAbsen(currentYear);
            break;
        case 'pills-absenperbulan-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchAbsenPerbulan(
                currentYear,
                $('#monthSelect_absenperbulan').val() || 'All'
            );
            break;
        case 'pills-souvenir-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchSouvenir(currentYear);
            break;

        // Instruktur sub-tabs
        case 'pills-nilaifeedbackperbulan-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchNilaiFeedback(currentYear, $('#bulan').val() || '1');
            break;
        case 'pills-totalmengajar-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchTotalMengajar(currentYear, $('#monthSelect_totalmengajar').val() || '1');
            break;
        case 'pills-totalMateri-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchTotalMateri(currentYear, $('#monthSelect_totalMateri').val() || 'All');
            break;
        case 'pills-totalMengajarPerMateri-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchTotalMengajarPerMateri(
                currentYear,
                $('#monthSelect_totalMengajarPerMateri').val() || 'All'
            );
            break;
        case 'pills-jumlahUpdateMateriPerbulan-tab':
            loadedTabYear[triggerId] = cacheToken;
            if (!jumlahUpdateMateriChart && document.getElementById('jumlahUpdateMateriPerbulanChart')) {
                initJumlahUpdateMateriChart();
            }
            loadData();
            break;
        case 'pills-silabusPerInstrukturPerTahun-tab':
            loadedTabYear[triggerId] = cacheToken;
            loadSilabusPerInstrukturPerTahunChart();
            break;
        case 'pills-feedbackInstrukturPerTahun-tab':
            loadedTabYear[triggerId] = cacheToken;
            if (!feedbackChart && document.getElementById('feedbackChart')) {
                initFeedbackChart();
            }
            loadFeedback();
            break;
        case 'pills-hariMengajarInstrukturPerTahun-tab':
            loadedTabYear[triggerId] = cacheToken;
            loadHariMengajarChart();
            break;

        // ITSM sub-tabs
        case 'pills-jumlah-pic-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchJumlahPICData($('#filterMonthPIC').val() || 'all');
            break;
        case 'pills-jumlah-ticketing-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchJumlahTicketingData($('#filterBulan').val() || 'all');
            break;
        case 'pills-rerata-durasi-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchRerataDurasiData($('#filterMonth').val() || 'all');
            break;
        case 'pills-rerata-ketepatan-response-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchRerataKetepatanResponseData();
            break;
        case 'pills-jumlah-permintaan-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchJumlahPermintaanPerBulanData();
            break;
        case 'pills-permintaan-sering-diajukan-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchPermintaanSeringDiajukanData();
            break;
        case 'pills-sla-programmer-tab':
            loadedTabYear[triggerId] = cacheToken;
            loadSlaTim();
            loadSlaUser();
            loadSlaKritis();
            break;
        case 'pills-sla-tech-support-tab':
            loadedTabYear[triggerId] = cacheToken;
            loadSlaTsTim();
            loadSlaTsUser();
            loadSlaTsKritis();
            break;
        case 'pills-sla-event-tab': {
            const selectedEvent = $('#eventSlaFilter').val();
            if (selectedEvent) {
                loadedTabYear[triggerId] = cacheToken;
                loadSlaEvent(selectedEvent);
            }
            break;
        }
        case 'pills-sla-digital-tab':
            loadedTabYear[triggerId] = cacheToken;
            loadSlaDigital();
            break;
        case 'pills-uptime-presentase-tab':
            loadedTabYear[triggerId] = cacheToken;
            fetchUptimePresentase();
            break;
    }
}

// ===================================================================
// 1. PROGRESS BAR SALES & PROJECT
// ===================================================================

function getYearlySales(year) {
    $.ajax({
        url: `/getYearlySales/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            const totalSales = Number(response.totalSales) || 0;
            const target = Number(response.target) || 0;
            const targetLabels =
                Array.isArray(response.targetLabels) && response.targetLabels.length
                    ? response.targetLabels
                    : Array(9).fill('0');

            $('#totalSalesDisplay').text(formatRupiah(totalSales));
            updateRulerLabels(totalSales, target, targetLabels);
            updateCarPosition(totalSales, target);
        },
        error: function (xhr, status, error) {
            console.error('Error fetching yearly sales:', error);
        },
    });
}

function updateRulerLabels(totalSales, target, targetLabels) {
    const maxRange = Math.max(totalSales, target, 1);
    const isMobile = window.innerWidth <= 768;
    const $container = $('.horizontal-ruler-labels');
    $container.empty();

    const fragment = document.createDocumentFragment();
    targetLabels.forEach(function (label, index) {
        const labelValue = (index / Math.max(targetLabels.length - 1, 1)) * maxRange;
        const labelPosition = (labelValue / maxRange) * 100;
        const displayLabel = totalSales > target ? formatTarget(labelValue) : label;

        const div = document.createElement('div');
        div.className = 'label';
        div.textContent = displayLabel;
        div.style.position = 'absolute';
        div.style.left = `${labelPosition}%`;
        if (isMobile && index % 2 !== 0) {
            div.style.display = 'none';
        }
        fragment.appendChild(div);
    });

    if ($container[0]) {
        $container[0].appendChild(fragment);
    }
}

function updateCarPosition(totalSales, target) {
    const maxRange = Math.max(totalSales, target, 1);
    const progress = totalSales > 0 ? Math.min((totalSales / maxRange) * 100, 100) : 0;
    const targetPosition = target > 0 ? Math.min((target / maxRange) * 100, 100) : 100;
    const car = $('#car');
    const goal = $('.target-label-right');

    const isMobile = window.innerWidth <= 600;
    const carPosition = Math.max(progress - (isMobile ? 30 : 7), 0);

    goal.css('left', `${targetPosition}%`);
    $('#progress-bar').css({
        width: `${progress}%`,
        transition: 'width 10s ease',
    });

    clearTimeout(salesCarTimer);
    salesCarTimer = setTimeout(() => {
        car.css({
            left: `${carPosition}%`,
            transition: 'left 10s ease-in-out',
        });
    }, 10000);
}

function getProjectTarget(year) {
    $.ajax({
        url: `/getProjectTarget/${year}/target-project`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            const total = Number(response.completedSum) || 0;
            const target = Number(response.target) || 0;
            const targetLabels =
                Array.isArray(response.targetLabels) && response.targetLabels.length
                    ? response.targetLabels
                    : Array(9).fill('0');

            $('#totalProjectDisplay').text(formatRupiah(total));
            updateRulerLabelsProject(total, target, targetLabels);
            updateCarPositionProject(total, target);
        },
        error: function (xhr, status, error) {
            console.error('Error fetching project target:', error);
            $('#totalProjectDisplay').text('Error');
        },
    });
}

function updateRulerLabelsProject(total, target, targetLabels) {
    const maxRange = Math.max(total, target, 1);
    const isMobile = window.innerWidth <= 768;
    const $container = $('.horizontal-ruler-labels-project');
    $container.empty();

    const fragment = document.createDocumentFragment();
    targetLabels.forEach(function (label, index) {
        const labelValue = (index / Math.max(targetLabels.length - 1, 1)) * maxRange;
        const labelPosition = (labelValue / maxRange) * 100;
        const displayLabel = total > target ? formatTarget(labelValue) : label;

        const div = document.createElement('div');
        div.className = 'label';
        div.textContent = displayLabel;
        div.style.position = 'absolute';
        div.style.left = `${labelPosition}%`;
        if (isMobile && index % 2 !== 0) {
            div.style.display = 'none';
        }
        fragment.appendChild(div);
    });

    if ($container[0]) {
        $container[0].appendChild(fragment);
    }
}

function updateCarPositionProject(total, target) {
    const maxRange = Math.max(total, target, 1);
    const progress = total > 0 ? Math.max(Math.min((total / maxRange) * 100, 100), 2) : 0;
    const targetPosition = target > 0 ? Math.min((target / maxRange) * 100, 100) : 100;

    const car = $('#car-project');
    const goal = $('.target-label-right-project');

    const isMobile = window.innerWidth <= 600;
    const carPosition = Math.max(progress - (isMobile ? 30 : 7), 0);

    goal.css('left', `${targetPosition}%`);
    $('#progress-bar-project').css({
        width: `${progress}%`,
        transition: 'width 10s ease',
    });

    clearTimeout(projectCarTimer);
    projectCarTimer = setTimeout(() => {
        car.css({
            left: `${carPosition}%`,
            transition: 'left 10s ease-in-out',
        });
    }, 10000);
}

// ===================================================================
// 2. TAB SALES
// ===================================================================

function fetchPenjualanPerSalesPerTahun(year) {
    $.ajax({
        url: `/getPerSalesPerTahun/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data?.length) {
                const data = response.data;
                const judul = response.message;
                const labels = data.map((item) => item.sales_key);
                const salesData = data.map((item) => item.total_penjualan);
                renderPenjualanPerSalesPerTahunChart(labels, salesData, judul);
            } else {
                chartLabels = [];
                chartData = [];
                setChartEmptyState('PenjualanPerSalesPerTahunChart', 'Data tidak tersedia', () => {
                    if (window.PenjualanPerSalesPerTahunChart instanceof Chart) {
                        window.PenjualanPerSalesPerTahunChart.destroy();
                        window.PenjualanPerSalesPerTahunChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching penjualan per tahun:', error);
            chartLabels = [];
            chartData = [];
            setChartEmptyState('PenjualanPerSalesPerTahunChart', 'Data tidak tersedia');
        },
    });
}

function renderPenjualanPerSalesPerTahunChart(labels, data, judul) {
    const canvas = clearChartEmptyState('PenjualanPerSalesPerTahunChart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    chartLabels = labels;
    chartData = data;
    chartJudul = judul;

    if (window.PenjualanPerSalesPerTahunChart instanceof Chart) {
        window.PenjualanPerSalesPerTahunChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 300;
    }

    const isMobile = window.innerWidth <= 768;
    const chartOrientation = isMobile ? 'x' : 'y';
    const ticksOptions = {
        stepSize: 100000000,
        maxTicksLimit: 15,
        callback: function (value) {
            if (value >= 1000000000) {
                return (value / 1000000000).toFixed(1) + ' M';
            }
            if (value >= 1000000) {
                return value / 1000000 + ' JT';
            }
            return value.toLocaleString();
        },
    };

    window.PenjualanPerSalesPerTahunChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: judul,
                    data: data,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(255, 159, 64, 0.2)',
                        'rgba(255, 205, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(201, 203, 207, 0.2)',
                    ],
                    borderColor: [
                        'rgb(255, 99, 132)',
                        'rgb(255, 159, 64)',
                        'rgb(255, 205, 86)',
                        'rgb(75, 192, 192)',
                        'rgb(54, 162, 235)',
                        'rgb(153, 102, 255)',
                        'rgb(201, 203, 207)',
                    ],
                    borderWidth: 1,
                },
            ],
        },
        options: {
            layout: { padding: 0 },
            responsive: true,
            indexAxis: chartOrientation,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: isMobile ? 'Total Penjualan (Rp)' : 'Sales',
                    },
                    ticks: isMobile ? ticksOptions : {},
                },
                x: {
                    title: {
                        display: true,
                        text: isMobile ? 'Sales' : 'Total Penjualan (Rp)',
                    },
                    ticks: isMobile ? {} : ticksOptions,
                },
            },
        },
    });
}

function setChartContainerStyle() {
    const container = document.querySelector('#containerCanvasPenjualanPerSalesPerTahun');
    if (!container) return;
    container.style.display = 'flex';
    container.style.flexDirection = 'column';
    container.style.justifyContent = 'center';
    container.style.alignItems = 'center';
    container.style.position = 'relative';
}

function debounce(func, wait) {
    let timeout;
    return function (...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

function bindResizeHandlerOnce() {
    if (resizeBound) return;
    resizeBound = true;
    window.addEventListener(
        'resize',
        debounce(function () {
            if (
                Array.isArray(chartLabels) &&
                chartLabels.length > 0 &&
                document.getElementById('PenjualanPerSalesPerTahunChart')
            ) {
                renderPenjualanPerSalesPerTahunChart(chartLabels, chartData, chartJudul);
            }
        }, 200)
    );
}

function fetchPenjualanPerSalesPerQuartal(year) {
    $.ajax({
        url: `/getPerSalesPerQuartal/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data?.length) {
                initializeDropdown(response.data);
                updateChart();
            } else {
                window.salesData = [];
                $('#salesKeySelect').html('<option disabled>Data tidak tersedia</option>');
                setChartEmptyState('PenjualanPerSalesPerQuartalChart', 'Data tidak tersedia', () => {
                    if (window.salesDoughnutChart instanceof Chart) {
                        window.salesDoughnutChart.destroy();
                        window.salesDoughnutChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching penjualan per quartal:', error);
            window.salesData = [];
            $('#salesKeySelect').html('<option disabled>Data tidak tersedia</option>');
            setChartEmptyState('PenjualanPerSalesPerQuartalChart', 'Data tidak tersedia');
        },
    });
}

function initializeDropdown(data) {
    const salesKeys = [...new Set(data.map((item) => item.sales_key))];
    const $salesKeySelect = $('#salesKeySelect');
    $salesKeySelect.empty();

    salesKeys.forEach(function (key) {
        $salesKeySelect.append($('<option>').val(key).text(key));
    });

    window.salesData = data;
}

function updateChart() {
    const selectedSalesKey = $('#salesKeySelect').val();
    if (!selectedSalesKey || !Array.isArray(window.salesData)) return;
    const dataForChart = getDataBySalesKey(selectedSalesKey);
    const labels = dataForChart.map((item) => item.quartal);
    const salesData = dataForChart.map((item) => item.total_penjualan);

    renderPenjualanPerSalesPerQuartalChart(
        labels,
        salesData,
        `Total Penjualan per Triwulan untuk ${selectedSalesKey}`
    );
}

function getDataBySalesKey(salesKey) {
    return (window.salesData || [])
        .filter((item) => item.sales_key === salesKey)
        .map((item) => ({
            quartal: item.quartal,
            total_penjualan: parseInt(item.total_penjualan, 10) || 0,
        }));
}

function renderPenjualanPerSalesPerQuartalChart(labels, data, judul) {
    const canvas = clearChartEmptyState('PenjualanPerSalesPerQuartalChart');
    if (!canvas) return;

    if (window.salesDoughnutChart instanceof Chart) {
        window.salesDoughnutChart.destroy();
    }

    const ctx = canvas.getContext('2d');
    window.salesDoughnutChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [
                {
                    label: judul,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                title: { display: true, text: judul },
            },
        },
    });
}

// ===================================================================
// 3. FORMATTERS
// ===================================================================

function formatTarget(value) {
    if (value == null) return 'Data tidak tersedia';
    if (value >= 1000000000) {
        return (value / 1000000000).toFixed(1) + ' M';
    }
    if (value >= 1000000) {
        return (value / 1000000).toFixed(1) + ' JT';
    }
    return value.toLocaleString();
}

function formatRupiah(angka) {
    if (angka == null) return 'Data tidak tersedia';
    const num = Math.round(Number(angka) || 0);
    const isNegative = num < 0;
    const formatted = Math.abs(num)
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return (isNegative ? '-Rp ' : 'Rp ') + formatted;
}

// ===================================================================
// 4. TAB OFFICE
// ===================================================================

function fetchKelasAnalisis(year) {
    $.ajax({
        url: `/getAnalisisMarginByYear/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data && Array.isArray(response.data.monthlyProfits)) {
                const data = response.data;
                const judul = response.message;
                const labels = data.monthlyProfits.map((item) => MONTH_NAMES[item.bulan - 1]);
                const monthlyProfits = data.monthlyProfits.map((item) => item.totalMonthlyProfit);
                renderKelasAnalisisChart(labels, monthlyProfits, judul);
            } else {
                setChartEmptyState('KelasAnalisisChart', 'Data tidak tersedia', () => {
                    if (window.KelasAnalisisChart instanceof Chart) {
                        window.KelasAnalisisChart.destroy();
                        window.KelasAnalisisChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching kelas analisis:', error);
            setChartEmptyState('KelasAnalisisChart', 'Data tidak tersedia');
        },
    });
}

function renderKelasAnalisisChart(labels, data, judul) {
    const canvas = clearChartEmptyState('KelasAnalisisChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.KelasAnalisisChart instanceof Chart) {
        window.KelasAnalisisChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.KelasAnalisisChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: judul,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Bulan' },
                },
                x: {
                    title: { display: true, text: 'Profit (IDR)' },
                },
            },
        },
    });
}

function fetchAbsen(year) {
    $.ajax({
        url: `/getAbsensiYearly/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && Array.isArray(response.data) && response.data.length) {
                const data = response.data;
                const judul = response.message;
                const labels = data.map((item) => item.karyawan?.kode_karyawan || '-');
                const total_keterlambatan = data.map((item) => item.total_keterlambatan);
                renderAbsenChart(labels, total_keterlambatan, judul);
            } else {
                setChartEmptyState('AbsenChart', 'Data tidak tersedia', () => {
                    if (window.AbsenChart instanceof Chart) {
                        window.AbsenChart.destroy();
                        window.AbsenChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching absen yearly:', error);
            setChartEmptyState('AbsenChart', 'Data tidak tersedia');
        },
    });
}

function renderAbsenChart(labels, data, judul) {
    const canvas = clearChartEmptyState('AbsenChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.AbsenChart instanceof Chart) {
        window.AbsenChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.AbsenChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: judul,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            layout: { padding: 0 },
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Menit' },
                },
                x: {
                    title: { display: true, text: 'Karyawan' },
                },
            },
        },
    });
}

function fetchSouvenir(year) {
    $.ajax({
        url: `/getSouvenirYearly/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && Array.isArray(response.data) && response.data.length) {
                const data = response.data;
                const judul = response.message;
                const labels = data.map((item) => item.nama_souvenir);
                const total_pemilihan = data.map((item) => item.count);
                renderSouvenirChart(labels, total_pemilihan, judul);
            } else {
                setChartEmptyState('SouvenirChart', 'Data tidak tersedia', () => {
                    if (window.SouvenirChart instanceof Chart) {
                        window.SouvenirChart.destroy();
                        window.SouvenirChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching souvenir:', error);
            setChartEmptyState('SouvenirChart', 'Data tidak tersedia');
        },
    });
}

function renderSouvenirChart(labels, data, judul) {
    const canvas = clearChartEmptyState('SouvenirChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.SouvenirChart instanceof Chart) {
        window.SouvenirChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.SouvenirChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: judul,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Jumlah' },
                },
                x: {
                    title: { display: true, text: 'Souvenir' },
                },
            },
        },
    });
}

function fetchAbsenPerbulan(year, month) {
    $.ajax({
        url: `/getAbsenPerbulan/${year}/${month}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && Array.isArray(response.data) && response.data.length) {
                const labels = response.data.map((item) => item.karyawan?.kode_karyawan || '-');
                const data = response.data.map((item) => item.total_keterlambatan);
                const title =
                    month == 'All'
                        ? 'Total Absen Terlambat Per Tahun'
                        : `Total Absen Terlambat Bulan ${MONTH_NAMES[month - 1] || month}`;
                renderAbsenPerbulanChart(labels, data, title);
            } else {
                const label =
                    month == 'All'
                        ? `Data absen tahun ${year} tidak tersedia`
                        : `Data bulan ${MONTH_NAMES[month - 1] || month} tidak tersedia`;
                setChartEmptyState('AbsenPerBulanChart', label, () => {
                    if (window.AbsenPerbulanChart instanceof Chart) {
                        window.AbsenPerbulanChart.destroy();
                        window.AbsenPerbulanChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching absen perbulan:', error);
            setChartEmptyState('AbsenPerBulanChart', 'Data tidak tersedia');
        },
    });
}

function updateChartAbsenPerbulan(bulan) {
    const year = getSelectedYear();
    fetchAbsenPerbulan(year, bulan);
}

function renderAbsenPerbulanChart(labels, data, title) {
    const canvas = clearChartEmptyState('AbsenPerBulanChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.AbsenPerbulanChart instanceof Chart) {
        window.AbsenPerbulanChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.AbsenPerbulanChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: title,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            layout: { padding: 0 },
            scales: {
                x: { title: { display: true, text: 'ID Karyawan' } },
                y: { beginAtZero: true, title: { display: true, text: 'Total Keterlambatan' } },
            },
        },
    });
}

// ===================================================================
// 5. TAB INIXINDO DALAM ANGKA
// ===================================================================

function fetchTabInix(year) {
    $.ajax({
        url: `/getTabInix/${year}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (!response.success || !response.data) {
                console.warn('Data pada tahun ini tidak tersedia');
                return;
            }
            const data = response.data;

            $('#total_kelas').text(data.total_kelas ?? 0);
            $('#jumlah_peserta').text(data.jumlah_peserta ?? 0);
            $('#ratarata_kelas_perbulan').text(data.ratarata_kelas_perbulan ?? 0);
            $('#jumlah_peserta_perbulan').text(data.jumlah_peserta_perbulan ?? 0);
            $('#offline').text(data.offline ?? 0);
            $('#virtual').text(data.virtual ?? 0);

            if (data.ratarata_feedback) {
                $('#materi').text(data.ratarata_feedback.materi ?? 0);
                $('#pelayanan').text(data.ratarata_feedback.pelayanan ?? 0);
                $('#fasilitas').text(data.ratarata_feedback.fasilitas ?? 0);
                $('#instruktur').text(data.ratarata_feedback.instruktur ?? 0);
            }

            const defaultImage = '/images/download.png';
            const fotoSales =
                data.sales_terbaik?.sales?.foto
                    ? `/storage/posts/${data.sales_terbaik.sales.foto}`
                    : defaultImage;
            const fotoInstruktur =
                data.instruktur_terbaik?.instruktur?.foto &&
                data.instruktur_terbaik.instruktur.foto !== 'Tidak tersedia'
                    ? `/storage/posts/${data.instruktur_terbaik.instruktur.foto}`
                    : defaultImage;
            const fotoOffice =
                data.office_terbaik?.office?.foto
                    ? `/storage/posts/${data.office_terbaik.office.foto}`
                    : data.office_terbaik?.office_foto
                      ? `/storage/posts/${data.office_terbaik.office_foto}`
                      : defaultImage;
            const fotoItsm =
                data.itsm_terbaik?.itsm?.foto
                    ? `/storage/posts/${data.itsm_terbaik.itsm.foto}`
                    : data.itsm_terbaik?.itsm_foto
                      ? `/storage/posts/${data.itsm_terbaik.itsm_foto}`
                      : defaultImage;

            $('#foto_sales').attr('src', fotoSales);
            $('#foto_instruktur').attr('src', fotoInstruktur);
            $('#foto_office').attr('src', fotoOffice);
            $('#foto_itsm').attr('src', fotoItsm);

            const namaSales =
                data.sales_terbaik?.sales?.nama_lengkap ||
                data.sales_terbaik?.sales_key ||
                'Belum Ada';
            const namaInstruktur =
                data.instruktur_terbaik?.instruktur?.nama_lengkap || 'Belum Ada';
            const namaOffice =
                data.office_terbaik?.office?.nama_lengkap ||
                data.office_terbaik?.office?.office_nama ||
                'Belum Ada';
            const namaItsm =
                data.itsm_terbaik?.itsm?.nama_lengkap ||
                data.itsm_terbaik?.itsm?.itsm_nama ||
                'Belum Ada';

            $('#nama_sales').text(namaSales);
            $('#nama_instruktur').text(namaInstruktur);
            $('#nama_office').text(namaOffice);
            $('#nama_itsm').text(namaItsm);

            $('#nama_telat_1, #nama_telat_2, #nama_telat_3').text('-');
            $('#durasi_telat_1, #durasi_telat_2, #durasi_telat_3').text('00:00:00');
            $('#present-photo-satu, #present-photo-dua, #present-photo-tiga').attr(
                'src',
                defaultImage
            );

            const podiumIds = [
                { photo: '#present-photo-satu', nama: '#nama_telat_1', durasi: '#durasi_telat_1', fallback: 'Karyawan 1' },
                { photo: '#present-photo-dua', nama: '#nama_telat_2', durasi: '#durasi_telat_2', fallback: 'Karyawan 2' },
                { photo: '#present-photo-tiga', nama: '#nama_telat_3', durasi: '#durasi_telat_3', fallback: 'Karyawan 3' },
            ];

            if (Array.isArray(data.keterlambatan)) {
                podiumIds.forEach((slot, idx) => {
                    const item = data.keterlambatan[idx];
                    if (!item) return;
                    if (item.foto) {
                        $(slot.photo).attr('src', '/storage/' + item.foto);
                    }
                    $(slot.nama).text(item.karyawan?.nama_lengkap || slot.fallback);
                    $(slot.durasi).text(item.total_keterlambatan || '00:00:00');
                });
            }

            const tbody = $('#top_kelas_tbody');
            if (Array.isArray(data.top_kelas) && data.top_kelas.length > 0) {
                const rowsHtml = data.top_kelas
                    .map((item) => {
                        let rankBadgeClass = 'rank-pill-other';
                        if (item.rank === 1) rankBadgeClass = 'rank-pill-1';
                        else if (item.rank === 2) rankBadgeClass = 'rank-pill-2';
                        else if (item.rank === 3) rankBadgeClass = 'rank-pill-3';

                        const kodeHtml =
                            item.kode_materi && item.kode_materi !== '-'
                                ? `<span class="class-code-tag">${escapeHtml(item.kode_materi)}</span>`
                                : '';

                        return `
                            <tr>
                                <td class="text-center"><span class="rank-pill ${rankBadgeClass}">${escapeHtml(item.rank)}</span></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-bold text-dark">${escapeHtml(item.nama_materi)}</span>
                                        ${kodeHtml}
                                    </div>
                                </td>
                                <td class="text-center"><span class="badge bg-light text-muted border">${escapeHtml(item.kategori || '-')}</span></td>
                                <td class="text-center"><span class="class-total-badge">${escapeHtml(item.total)} Kali</span></td>
                            </tr>
                        `;
                    })
                    .join('');
                tbody.html(rowsHtml);
            } else {
                tbody.html(
                    '<tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data kelas untuk tahun ini.</td></tr>'
                );
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching Tab Inix:', error);
        },
    });
}

// ===================================================================
// 6. TAB INSTRUKTUR / EDUCATION
// ===================================================================

function dashboardEdu() {
    fetch('/api/dashboard/csat-instruktur')
        .then((res) => res.json())
        .then((res) => {
            if (res.success) {
                const valEl = document.getElementById('csatValue');
                const barEl = document.getElementById('csatBar');
                if (valEl) valEl.innerText = res.rata_rata;
                if (barEl) barEl.style.width = (res.rata_rata / 5) * 100 + '%';
            }
        })
        .catch((err) => console.error('CSAT error:', err));

    fetch('/api/dashboard/rekomendasi-materi')
        .then((res) => res.json())
        .then((res) => {
            if (res.success) {
                const valEl = document.getElementById('rekomendasiValue');
                const barEl = document.getElementById('rekomendasiBar');
                if (valEl) valEl.innerText = res.persen + '%';
                if (barEl) barEl.style.width = res.persen + '%';
            }
        })
        .catch((err) => console.error('Rekomendasi error:', err));

    fetch('/api/dashboard/aktivitas-instruktur')
        .then((res) => res.json())
        .then((res) => {
            if (res.success) {
                const sharingEl = document.getElementById('sharingValue');
                const materiEl = document.getElementById('materiValue');
                const silabusEl = document.getElementById('silabusValue');
                if (sharingEl) sharingEl.innerText = res.sharingKnowledge;
                if (materiEl) materiEl.innerText = res.pembuatanMateri;
                if (silabusEl) silabusEl.innerText = res.pembuatanSilabus;
            }
        })
        .catch((err) => console.error('Aktivitas error:', err));
}

function fetchNilaiFeedback(year, month) {
    $.ajax({
        url: `/getTotalFeedbackPerbulan/${year}/${month}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && Array.isArray(response.data) && response.data.length > 0) {
                const labels = response.data.map((item) => item.instruktur_key);
                const data = response.data.map((item) => item.nilairatarata);
                renderNilaiFeedbackChart(
                    labels,
                    data,
                    `Nilai Feedback Bulan ${MONTH_NAMES[month - 1] || month}`
                );
            } else {
                setChartEmptyState(
                    'NilaiFeedbackChart',
                    `Data feedback bulan ${MONTH_NAMES[month - 1] || month} tidak tersedia`,
                    () => {
                        if (window.NilaiFeedbackChart instanceof Chart) {
                            window.NilaiFeedbackChart.destroy();
                            window.NilaiFeedbackChart = null;
                        }
                    }
                );
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching nilai feedback:', error);
            setChartEmptyState('NilaiFeedbackChart', 'Data tidak tersedia');
        },
    });
}

function updateChartNilaiFeedback(bulan) {
    fetchNilaiFeedback(getSelectedYear(), bulan);
}

function renderNilaiFeedbackChart(labels, data, title) {
    const canvas = clearChartEmptyState('NilaiFeedbackChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.NilaiFeedbackChart instanceof Chart) {
        window.NilaiFeedbackChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.NilaiFeedbackChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: title,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Nilai Feedback Skala 4.00' },
                },
                x: {
                    title: { display: true, text: 'Instruktur' },
                },
            },
        },
    });
}

function fetchTotalMengajar(year, month) {
    $.ajax({
        url: `/getTotalMengajarPerbulan/${year}/${month}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && Array.isArray(response.data) && response.data.length > 0) {
                const labels = response.data.map((item) => item.instruktur_key);
                const data = response.data.map((item) => item.total_mengajar);
                renderTotalMengajarChart(
                    labels,
                    data,
                    `Total Mengajar Bulan ${MONTH_NAMES[month - 1] || month}`
                );
            } else {
                setChartEmptyState(
                    'totalMengajarChart',
                    `Data mengajar bulan ${MONTH_NAMES[month - 1] || month} tidak tersedia`,
                    () => {
                        if (window.totalMengajarChart instanceof Chart) {
                            window.totalMengajarChart.destroy();
                            window.totalMengajarChart = null;
                        }
                    }
                );
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching total mengajar:', error);
            setChartEmptyState('totalMengajarChart', 'Data tidak tersedia');
        },
    });
}

function updateChartTotalMengajar(bulan) {
    fetchTotalMengajar(getSelectedYear(), bulan);
}

function renderTotalMengajarChart(labels, data, title) {
    const canvas = clearChartEmptyState('totalMengajarChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.totalMengajarChart instanceof Chart) {
        window.totalMengajarChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.totalMengajarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: title,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Total Mengajar' },
                },
                x: {
                    title: { display: true, text: 'Instruktur' },
                },
            },
        },
    });
}

function fetchTotalMateri(year, month) {
    $.ajax({
        url: `/getTotalMateriPerbulan/${year}/${month}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && Array.isArray(response.data) && response.data.length > 0) {
                const labels = response.data.map((item) => item.kategori_materi);
                const data = response.data.map(
                    (item) => item.total_materi ?? item.total_mengajar ?? 0
                );
                const title =
                    month == 'All'
                        ? 'Total Mengajar Per Tahun'
                        : `Total Mengajar Bulan ${MONTH_NAMES[month - 1] || month}`;
                renderTotalMateriChart(labels, data, title);
            } else {
                const msg =
                    month == 'All'
                        ? `Data materi tahun ${year} tidak tersedia`
                        : `Data bulan ${MONTH_NAMES[month - 1] || month} tidak tersedia`;
                setChartEmptyState('totalMateriChart', msg, () => {
                    if (window.totalMateriChart instanceof Chart) {
                        window.totalMateriChart.destroy();
                        window.totalMateriChart = null;
                    }
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching total materi:', error);
            setChartEmptyState('totalMateriChart', 'Data tidak tersedia');
        },
    });
}

function updateChartTotalMateri(bulan) {
    fetchTotalMateri(getSelectedYear(), bulan);
}

function renderTotalMateriChart(labels, data, title) {
    const canvas = clearChartEmptyState('totalMateriChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.totalMateriChart instanceof Chart) {
        window.totalMateriChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    window.totalMateriChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: title,
                    data: data,
                    backgroundColor: BAR_BG_COLORS,
                    borderColor: BAR_BORDER_COLORS,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            indexAxis: 'x',
            responsive: true,
            layout: { padding: { top: 20 } },
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Total Materi' },
                    ticks: { padding: 0 },
                },
                x: {
                    title: { display: true, text: 'Jenis Materi' },
                },
            },
        },
    });
}

function fetchTotalMengajarPerMateri(year, month) {
    $.ajax({
        url: `/getTotalMengajarPerJenisMateriPerTahun/${year}/${month}`,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (!response.success || !response.data) {
                setChartEmptyState(
                    'totalMengajarPerMateriChart',
                    'Data tidak tersedia',
                    () => {
                        if (window.totalMengajarPerMateriChart instanceof Chart) {
                            window.totalMengajarPerMateriChart.destroy();
                            window.totalMengajarPerMateriChart = null;
                        }
                    }
                );
                return;
            }

            if (month == 'All') {
                const categories = Object.keys(response.data);
                if (categories.length === 0) {
                    setChartEmptyState(
                        'totalMengajarPerMateriChart',
                        `Data tahun ${year} tidak tersedia`
                    );
                    return;
                }
                const instrukturKeys = [];
                categories.forEach((category) => {
                    (response.data[category] || []).forEach((item) => {
                        if (item.instruktur_key && !instrukturKeys.includes(item.instruktur_key)) {
                            instrukturKeys.push(item.instruktur_key);
                        }
                    });
                });

                const datasets = instrukturKeys.map((instruktur) => ({
                    label: instruktur,
                    data: categories.map((category) => {
                        const found = (response.data[category] || []).find(
                            (item) => item.instruktur_key === instruktur
                        );
                        return found ? found.total_mengajar : 0;
                    }),
                    backgroundColor: generateRandomColor(),
                }));

                renderTotalMengajarPerMateriChart(
                    categories,
                    datasets,
                    'Total Mengajar Per Tahun'
                );
            } else if (Array.isArray(response.data) && response.data.length > 0) {
                const labels = response.data.map(
                    (item) => `${item.instruktur_key} - ${item.kategori_materi}`
                );
                const data = response.data.map((item) => item.total_mengajar);
                renderTotalMengajarPerMateriChart(
                    labels,
                    data,
                    `Total Mengajar Per ${MONTH_NAMES[month - 1] || month}`
                );
            } else {
                setChartEmptyState(
                    'totalMengajarPerMateriChart',
                    `Data bulan ${MONTH_NAMES[month - 1] || month} tidak tersedia`,
                    () => {
                        if (window.totalMengajarPerMateriChart instanceof Chart) {
                            window.totalMengajarPerMateriChart.destroy();
                            window.totalMengajarPerMateriChart = null;
                        }
                    }
                );
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching total mengajar per materi:', error);
            setChartEmptyState('totalMengajarPerMateriChart', 'Terjadi kesalahan saat mengambil data.');
        },
    });
}

function updateChartTotalMengajarPerMateri(bulan) {
    fetchTotalMengajarPerMateri(getSelectedYear(), bulan);
}

function renderTotalMengajarPerMateriChart(labels, data, title) {
    const canvas = clearChartEmptyState('totalMengajarPerMateriChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (window.totalMengajarPerMateriChart instanceof Chart) {
        window.totalMengajarPerMateriChart.destroy();
    }

    if (window.innerWidth <= 500) {
        canvas.height = 400;
    }

    if (title === 'Total Mengajar Per Tahun') {
        window.totalMengajarPerMateriChart = new Chart(ctx, {
            type: 'bar',
            data: { labels: labels, datasets: data },
            options: {
                responsive: true,
                scales: {
                    x: { beginAtZero: true, title: { display: true, text: 'Jenis Materi' } },
                    y: { beginAtZero: true, title: { display: true, text: 'Total Mengajar' } },
                },
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: (tooltipItem) =>
                                `${tooltipItem.dataset.label}: ${tooltipItem.raw}`,
                        },
                    },
                },
            },
        });
    } else {
        window.totalMengajarPerMateriChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: title,
                        data: data,
                        backgroundColor: BAR_BG_COLORS,
                        borderColor: BAR_BORDER_COLORS,
                        borderWidth: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } },
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: (tooltipItem) => tooltipItem.raw + ' kali',
                        },
                    },
                },
            },
        });
    }
}

function fetchUptimePresentase() {
    if (typeof window.loadUptimePercentage === 'function') {
        window.loadUptimePercentage();
    }
}

// ===================================================================
// 7. CHART JUMLAH PEMBUATAN MATERI PER INSTRUKTUR
// ===================================================================

function initJumlahUpdateMateriChart() {
    const canvas = document.getElementById('jumlahUpdateMateriPerbulanChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (jumlahUpdateMateriChart) {
        jumlahUpdateMateriChart.destroy();
        jumlahUpdateMateriChart = null;
    }

    jumlahUpdateMateriChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Jumlah Pembuatan Materi',
                    data: [],
                    backgroundColor: 'rgba(54, 162, 235, 0.8)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Pembuatan Materi Per Instruktur',
                    font: { size: 18, weight: 'bold' },
                    padding: { top: 10, bottom: 20 },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => `Materi: ${context.raw} (${context.label})`,
                    },
                },
            },
            scales: {
                x: {
                    title: { display: true, text: 'Nama Instruktur' },
                    ticks: {
                        autoSkip: false,
                        maxRotation: 45,
                        minRotation: 45,
                        font: { size: 11 },
                    },
                },
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Jumlah Pembuatan Materi' },
                    ticks: { stepSize: 1, precision: 0 },
                    max: 10,
                },
            },
            animation: { duration: 600 },
        },
    });
}

function loadData() {
    const bulan = $('#monthSelect_JumlahUpdateMateriPerbulan').val() || 'All';
    const tahun = getSelectedYear();

    $('#chartLoading_JumlahUpdateMateriPerbulan').removeClass('d-none');
    $('#chartEmpty_JumlahUpdateMateriPerbulan').addClass('d-none');

    $.ajax({
        url: '/chart/jumlah-update-materi-perbulan',
        type: 'GET',
        data: { bulan: bulan, tahun: tahun },
        dataType: 'json',
        timeout: 15000,
        success: function (response) {
            handleSuccess(response);
        },
        error: function (xhr, status, error) {
            console.error('[CHART] Error:', status, error);
            handleError(xhr, status, error);
        },
        complete: function () {
            $('#chartLoading_JumlahUpdateMateriPerbulan').addClass('d-none');
        },
    });
}

function handleSuccess(response) {
    if (response.error) {
        showError(response.message || 'Error dari server');
        return;
    }

    if (!response.has_data || !response.labels || !response.data) {
        showError('Tidak ada data pembuatan materi pada periode ini');
        return;
    }

    updateJumlahUpdateMateriChart(response);
}

function updateJumlahUpdateMateriChart(data) {
    try {
        if (!jumlahUpdateMateriChart || !jumlahUpdateMateriChart.options) {
            initJumlahUpdateMateriChart();
        }
        if (!jumlahUpdateMateriChart) return;

        const maxValue = data.data.length ? Math.max(...data.data) : 0;
        const maxY = maxValue + 2;

        let title = `Pembuatan Materi Tahun ${data.tahun}`;
        if (data.bulan_terpilih !== 'All') {
            const idx = parseInt(data.bulan_terpilih, 10) - 1;
            if (idx >= 0 && idx < 12) {
                title = `Pembuatan Materi ${MONTH_NAMES[idx]} ${data.tahun}`;
            }
        }

        jumlahUpdateMateriChart.options.plugins.title.text = title;
        jumlahUpdateMateriChart.options.scales.y.max = maxY;
        jumlahUpdateMateriChart.data.labels = data.labels;
        jumlahUpdateMateriChart.data.datasets[0].data = data.data;
        jumlahUpdateMateriChart.update();

        $('#chartEmpty_JumlahUpdateMateriPerbulan').addClass('d-none');
    } catch (error) {
        console.error('[CHART] Error updating chart:', error);
        showError('Error saat menampilkan chart: ' + error.message);
    }
}

function handleError(xhr, status) {
    let msg = 'Gagal memuat data';
    if (xhr.status === 401 || xhr.status === 403) {
        msg = 'Sesi berakhir. Silakan login ulang.';
        setTimeout(() => (window.location.href = '/login'), 3000);
    } else if (xhr.status === 404) {
        msg = 'Endpoint tidak ditemukan';
    } else if (status === 'timeout') {
        msg = 'Waktu permintaan habis';
    }
    showError(msg);
}

function showError(message) {
    $('#chartEmpty_JumlahUpdateMateriPerbulan').text(message).removeClass('d-none');
    if (jumlahUpdateMateriChart) {
        jumlahUpdateMateriChart.data.labels = [];
        jumlahUpdateMateriChart.data.datasets[0].data = [];
        jumlahUpdateMateriChart.update();
    }
}

// ===================================================================
// 8. SILABUS PER INSTRUKTUR PER TAHUN
// ===================================================================

function loadSilabusPerInstrukturPerTahunChart() {
    const tahun = getSelectedYear();
    const $empty = $('#silabusPerInstrukturPerTahunEmpty');
    const canvas = document.getElementById('silabusPerInstrukturPerTahunChart');
    if (!canvas) return;

    if (!tahun) {
        $empty.text('Pilih tahun terlebih dahulu').removeClass('d-none');
        return;
    }

    $empty.addClass('d-none');

    $.ajax({
        url: '/chart/silabus-per-instruktur-per-tahun',
        method: 'GET',
        data: { tahun: tahun },
        success: function (response) {
            const ctx = canvas.getContext('2d');
            if (silabusPerInstrukturPerTahunChart) {
                silabusPerInstrukturPerTahunChart.destroy();
            }

            let labels = [];
            let data = [];

            if (Array.isArray(response) && response.length > 0) {
                labels = response.map((item) => item.nama_instruktur || 'Instruktur');
                data = response.map((item) => parseInt(item.jumlah_silabus, 10) || 0);
                $empty.addClass('d-none');
            } else {
                data = [0];
                $empty.text('Tidak ada data silabus untuk tahun ' + tahun).removeClass('d-none');
            }

            silabusPerInstrukturPerTahunChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Jumlah Silabus',
                            data: data,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: { display: true, font: { size: 16, weight: 'bold' } },
                        legend: { display: false },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, precision: 0 },
                        },
                    },
                },
            });
        },
        error: function () {
            $empty.text('Gagal memuat data chart').removeClass('d-none');
        },
    });
}

// ===================================================================
// 9. CHART FEEDBACK INSTRUKTUR PER TAHUN
// ===================================================================

function initFeedbackChart() {
    const canvas = document.getElementById('feedbackChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (feedbackChart) {
        feedbackChart.destroy();
        feedbackChart = null;
    }

    feedbackChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Rata-rata Nilai',
                    data: [],
                    backgroundColor: 'rgba(54, 162, 235, 0.8)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    hoverBorderWidth: 3,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => `Nilai: ${context.raw} (${context.label})`,
                    },
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleFont: { size: 14 },
                    bodyFont: { size: 13 },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 4,
                    ticks: { stepSize: 0.4, font: { size: 12 } },
                    grid: {
                        color: function (context) {
                            if (context.tick.value === 3.2) {
                                return 'rgba(255, 0, 0, 0.3)';
                            }
                            return 'rgba(0, 0, 0, 0.05)';
                        },
                    },
                },
                x: {
                    ticks: {
                        autoSkip: false,
                        maxRotation: 30,
                        minRotation: 15,
                        font: { size: 11 },
                    },
                    grid: { display: false },
                },
            },
            animation: { duration: 600, easing: 'easeOutQuart' },
        },
    });
}

function resetChart() {
    if (!feedbackChart) return;
    feedbackChart.data.labels = [];
    feedbackChart.data.datasets[0].data = [];
    feedbackChart.data.datasets[0].backgroundColor = 'rgba(54, 162, 235, 0.8)';
    feedbackChart.data.datasets[0].borderColor = 'rgba(54, 162, 235, 1)';
    feedbackChart.update();
}

function loadFeedback() {
    const apiUrl = window.FEEDBACK_API_URL || '/getTotalFeedbackPertahun';
    const tahun = getSelectedYear();

    if (!feedbackChart && document.getElementById('feedbackChart')) {
        initFeedbackChart();
    }

    $.ajax({
        url: apiUrl,
        type: 'GET',
        data: { tahun: tahun },
        beforeSend: function () {
            $('#nilaiInstrukturEmpty').text('Memuat data...').removeClass('d-none');
        },
        success: function (res) {
            if (!Array.isArray(res) || res.length === 0) {
                $('#nilaiInstrukturEmpty').text('Tidak ada data feedback').removeClass('d-none');
                resetChart();
                return;
            }

            $('#nilaiInstrukturEmpty').addClass('d-none');

            const labels = [];
            const data = [];

            res.forEach((item) => {
                if (item && item.nama_instruktur && item.nilai_rata_rata !== undefined) {
                    labels.push(item.nama_instruktur.trim() || 'Instruktur');
                    data.push(parseFloat(item.nilai_rata_rata) || 0);
                }
            });

            if (labels.length > 0 && data.length > 0 && feedbackChart) {
                feedbackChart.data.labels = labels;
                feedbackChart.data.datasets[0].data = data;
                feedbackChart.data.datasets[0].backgroundColor = 'rgba(54, 162, 235, 0.8)';
                feedbackChart.data.datasets[0].borderColor = 'rgba(54, 162, 235, 1)';
                feedbackChart.update();
            } else {
                resetChart();
                $('#nilaiInstrukturEmpty').text('Data tidak valid').removeClass('d-none');
            }
        },
        error: function (xhr) {
            console.error('Feedback AJAX Error:', xhr.status);
            let errorMsg = 'Gagal memuat data';
            if (xhr.responseJSON?.message) {
                errorMsg += ': ' + xhr.responseJSON.message;
            } else if (xhr.status === 404) {
                errorMsg = 'Endpoint tidak ditemukan. Periksa route.';
            }
            $('#nilaiInstrukturEmpty').text(errorMsg).removeClass('d-none');
            resetChart();
        },
    });
}

// ===================================================================
// 10. CHART HARI MENGAJAR INSTRUKTUR PER TAHUN
// ===================================================================

function loadHariMengajarChart() {
    const $canvas = $('#hariMengajarInstrukturPerTahunChart');
    const $empty = $('#hariMengajarInstrukturPerTahunEmpty');
    const tahun = getSelectedYear();

    function showEmpty() {
        $empty.removeClass('d-none');
        if ($canvas.length) $canvas.closest('div').css('opacity', '0.3');
    }

    function hideEmpty() {
        $empty.addClass('d-none');
        if ($canvas.length) $canvas.closest('div').css('opacity', '1');
    }

    function resetHariChart() {
        if (hariMengajarChartInstance) {
            hariMengajarChartInstance.destroy();
            hariMengajarChartInstance = null;
        }
        hideEmpty();
    }

    if (!tahun || isNaN(tahun)) {
        showEmpty();
        return;
    }

    hideEmpty();

    $.ajax({
        url: '/chart/hari-mengajar-instruktur-per-tahun',
        method: 'GET',
        data: { tahun: tahun },
        dataType: 'json',
        timeout: 15000,
        beforeSend: function () {
            if ($canvas.length) $canvas.closest('div').css('opacity', '0.5');
        },
        success: function (data) {
            if ($canvas.length) $canvas.closest('div').css('opacity', '1');
            resetHariChart();

            if (!data.has_data || !data.data || data.data.length === 0 || !$canvas.length) {
                showEmpty();
                return;
            }

            const ctx = $canvas[0].getContext('2d');
            hariMengajarChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Hari Mengajar',
                            data: data.data,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1,
                            barPercentage: 1,
                            hoverBackgroundColor: 'rgba(54, 162, 235, 1)',
                            hoverBorderColor: 'rgba(54, 162, 235, 1)',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: `Total Hari Mengajar Instruktur Tahun ${data.tahun}`,
                            font: { size: 16, weight: 'bold' },
                            padding: { top: 10, bottom: 15 },
                        },
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            titleFont: { size: 14 },
                            bodyFont: { size: 13 },
                            padding: 12,
                            callbacks: {
                                label: (context) => `Hari Mengajar: ${context.parsed.y} hari`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Nama Instruktur',
                                font: { weight: 'bold' },
                            },
                            grid: { display: false },
                            ticks: {
                                autoSkip: false,
                                maxRotation: 45,
                                minRotation: 45,
                                padding: 10,
                            },
                        },
                        y: {
                            beginAtZero: true,
                            max: data.max_value,
                            title: {
                                display: true,
                                text: 'Jumlah Hari',
                                font: { weight: 'bold' },
                            },
                            ticks: {
                                precision: 0,
                                stepSize: Math.ceil((data.max_value || 10) / 10),
                            },
                            grid: { color: 'rgba(0, 0, 0, 0.08)' },
                        },
                    },
                    animation: { duration: 600, easing: 'easeOutQuart' },
                },
            });
        },
        error: function (xhr, status, error) {
            console.error('Hari mengajar AJAX error:', status, error);
            showEmpty();
            resetHariChart();
            if ($canvas.length) $canvas.closest('div').css('opacity', '1');
        },
    });
}

function generateRandomColor() {
    const letters = '0123456789ABCDEF';
    let color = '#';
    for (let i = 0; i < 6; i++) {
        color += letters[Math.floor(Math.random() * 16)];
    }
    return color;
}

// ===================================================================
// 11. TAB ITSM - SHARED BULAN FILTER (1 REQUEST FOR ALL 4 DROPDOWNS)
// ===================================================================

function fetchBulanListOnce() {
    if (!bulanListPromise) {
        bulanListPromise = fetch('/list-bulan', {
            headers: { Accept: 'application/json' },
        })
            .then((res) => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .catch((err) => {
                bulanListPromise = null;
                console.error('Gagal mengambil daftar bulan:', err);
                return [];
            });
    }
    return bulanListPromise;
}

function populateBulanDropdown(dropdownId, bulanList) {
    const dropdown = $(dropdownId);
    if (!dropdown.length) return;
    const currentValue = dropdown.val() || 'all';
    dropdown.empty();
    dropdown.append($('<option>').val('all').text('Semua Bulan'));
    (bulanList || []).forEach(function (bulan) {
        dropdown.append($('<option>').val(bulan).text(bulan));
    });
    if (dropdown.find(`option[value="${currentValue}"]`).length) {
        dropdown.val(currentValue);
    }
}

function loadBulanFilter(dropdownId) {
    fetchBulanListOnce().then(function (bulanList) {
        populateBulanDropdown(dropdownId, bulanList);
    });
}

function ensureItsmBulanFilters() {
    fetchBulanListOnce().then(function (bulanList) {
        populateBulanDropdown('#filterBulan', bulanList);
        populateBulanDropdown('#filterMonthPIC', bulanList);
        populateBulanDropdown('#filterMonth', bulanList);
        populateBulanDropdown('#filterMonthKetepatan', bulanList);
    });
}

// --- 11.1. JUMLAH TICKETING ---
const ticketingBgColors = [
    'rgba(255, 99, 132, 0.7)',
    'rgba(54, 162, 235, 0.7)',
    'rgba(255, 206, 86, 0.7)',
    'rgba(255, 159, 64, 0.7)',
    'rgba(75, 192, 192, 0.7)',
    'rgba(153, 102, 255, 0.7)',
    'rgba(255, 99, 255, 0.7)',
    'rgba(99, 255, 132, 0.7)',
];
const ticketingBorderColors = [
    'rgba(255, 99, 132, 1)',
    'rgba(54, 162, 235, 1)',
    'rgba(255, 206, 86, 1)',
    'rgba(255, 159, 64, 1)',
    'rgba(75, 192, 192, 1)',
    'rgba(153, 102, 255, 1)',
    'rgba(255, 99, 255, 1)',
    'rgba(99, 255, 132, 1)',
];

function fetchJumlahTicketingData(filterValue = 'all') {
    $.ajax({
        url: '/ticketing-data',
        method: 'GET',
        data: { filterMonth: filterValue },
        dataType: 'json',
        cache: false,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function (response) {
            if (response && Array.isArray(response.labels) && Array.isArray(response.values)) {
                renderJumlahTicketingChart(response.labels, response.values);
            } else {
                renderJumlahTicketingChart(['No Data'], [0]);
            }
        },
        error: function (xhr, status, error) {
            console.error('fetchJumlahTicketingData error:', error);
            renderJumlahTicketingChart(['Error'], [0]);
        },
    });
}

function renderJumlahTicketingChart(labels, values) {
    const canvas = document.getElementById('jumlahTicketingChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (jumlahTicketingChart) {
        try {
            jumlahTicketingChart.destroy();
        } catch (e) {
            console.warn('Error destroying jumlahTicketingChart', e);
        }
    }

    if (labels.length === 0 || values.length === 0 || labels[0] === 'No Data') {
        labels = ['No Data'];
        values = [0];
    }

    const bgColors = labels.map((_, i) => ticketingBgColors[i % ticketingBgColors.length]);
    const bColors = labels.map((_, i) => ticketingBorderColors[i % ticketingBorderColors.length]);

    jumlahTicketingChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Jumlah Permintaan Ticketing',
                    data: values,
                    backgroundColor: bgColors,
                    borderColor: bColors,
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const dataSet = context.chart.data.datasets[context.datasetIndex];
                            const total = dataSet.data.reduce((a, b) => a + b, 0);
                            const percentage = total ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        },
                    },
                },
                datalabels: {
                    color: '#fff',
                    font: { weight: 'bold', size: 14 },
                    formatter: (value) => value,
                    anchor: 'center',
                    align: 'center',
                },
            },
        },
        plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : [],
    });
}

function updateChartJumlahTicketing(filterValue) {
    fetchJumlahTicketingData(filterValue);
}

// --- 11.2. JUMLAH PIC ---
function renderJumlahPICChart(labels, data) {
    const canvas = document.getElementById('jumlahPICChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (jumlahPICChart) {
        jumlahPICChart.destroy();
    }
    jumlahPICChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Jumlah PIC',
                    data: data,
                    backgroundColor: [
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(54, 162, 235, 0.7)',
                    ],
                    borderColor: [
                        'rgba(75, 192, 192, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(54, 162, 235, 1)',
                    ],
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: true,
            scales: {
                x: { title: { display: true, text: 'Kategori Keperluan' } },
                y: { beginAtZero: true, title: { display: true, text: 'Jumlah PIC' } },
            },
        },
    });
}

function updateJumlahPICChart(labels, data) {
    if (jumlahPICChart) {
        jumlahPICChart.data.labels = labels;
        jumlahPICChart.data.datasets[0].data = data;
        jumlahPICChart.update();
    } else {
        renderJumlahPICChart(labels, data);
    }
}

function fetchJumlahPICData(filterMonth = 'all') {
    let url = '/jumlah-pic';
    if (filterMonth !== 'all') {
        url += '?filterMonth=' + encodeURIComponent(filterMonth);
    }
    fetch(url)
        .then((res) => {
            if (!res.ok) throw new Error('Network response was not ok');
            return res.json();
        })
        .then((data) => {
            if (data.labels && data.values) {
                const order = ['Programming', 'Digital', 'Technical Support'];
                const sortedValues = order.map((cat) => {
                    const index = data.labels.indexOf(cat);
                    return index !== -1 ? data.values[index] : 0;
                });
                updateJumlahPICChart(order, sortedValues);
            }
        })
        .catch((err) => console.error('Gagal mengambil data jumlah PIC:', err));
}

// --- 11.3. RERATA DURASI PENGERJAAN ---
async function fetchRerataDurasiData(selectedMonth = 'all') {
    try {
        let url = '/rerata-durasi-data';
        if (selectedMonth !== 'all') {
            url += '?filterMonth=' + encodeURIComponent(selectedMonth);
        }
        const response = await fetch(url);
        if (!response.ok) throw new Error('Network response was not ok');
        const data = await response.json();
        renderRerataDurasiChart(data.labels, data.values);
    } catch (error) {
        console.error('Fetch Rata Rata Durasi Data Error:', error);
    }
}

function renderRerataDurasiChart(labels, values) {
    const canvas = document.getElementById('rerataDurasiChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (rerataDurasiChartInstance) {
        rerataDurasiChartInstance.destroy();
    }
    rerataDurasiChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Rata-rata Durasi (HH:mm:ss)',
                    data: values,
                    backgroundColor: 'rgba(54, 162, 235, 0.3)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 6,
                    pointHoverRadius: 10,
                    pointBackgroundColor: 'rgba(54, 162, 235, 1)',
                    pointHoverBackgroundColor: 'rgba(0,123,255,1)',
                },
            ],
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Rata Rata Durasi Pengerjaan Ticketing',
                    font: { size: 18, weight: 'bold' },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => `Durasi: ${secondsToHMS(context.raw)}`,
                    },
                },
                legend: { display: true, position: 'top' },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (value) => secondsToHMS(value) },
                    title: { display: true, text: 'Durasi (HH:mm:ss)' },
                },
                x: { title: { display: true, text: 'Kategori/Keperluan' } },
            },
        },
    });
}

// --- 11.4. RERATA KETEPATAN RESPONSE ---
function hmsToSeconds(hms) {
    if (!hms || typeof hms !== 'string') return 0;
    const [h, m, s] = hms.split(':').map(Number);
    return (h || 0) * 3600 + (m || 0) * 60 + (s || 0);
}

function secondsToHMS(seconds) {
    if (isNaN(seconds) || seconds === null || seconds < 0) return '00:00:00';
    seconds = Math.round(Number(seconds));
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    return [
        h.toString().padStart(2, '0'),
        m.toString().padStart(2, '0'),
        s.toString().padStart(2, '0'),
    ].join(':');
}

async function fetchRerataKetepatanResponseData(monthOverride) {
    const tahun = getSelectedYear();
    const bulanEl = document.getElementById('filterMonthKetepatan');
    const bulan = monthOverride !== undefined ? monthOverride : bulanEl ? bulanEl.value : 'all';

    if (!tahun) return;

    try {
        const params = new URLSearchParams({ tahun, filterMonthKetepatan: bulan || 'all' });
        const response = await fetch(`/rerata-ketepatan-response-data?${params}`);
        if (!response.ok) return;

        const data = await response.json();
        if (!data.labels || data.labels.length === 0 || !data.values || data.values.length === 0) {
            setChartEmptyState(
                'rerataKetepatanResponseChart',
                'Data kecepatan respon tidak tersedia',
                () => {
                    if (rerataKetepatanResponseChart) {
                        rerataKetepatanResponseChart.destroy();
                        rerataKetepatanResponseChart = null;
                    }
                }
            );
            return;
        }

        renderRerataKetepatanResponseChart(data.labels, data.values);
    } catch (error) {
        console.error('Fetch rerata ketepatan response error:', error);
    }
}

function renderRerataKetepatanResponseChart(labels, values) {
    const canvas = clearChartEmptyState('rerataKetepatanResponseChart');
    if (!canvas) return;

    if (rerataKetepatanResponseChart) {
        rerataKetepatanResponseChart.destroy();
    }

    const numericValues = values.map((val) => hmsToSeconds(val));
    const ctx = canvas.getContext('2d');

    rerataKetepatanResponseChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Rata-rata Kecepatan Respon (HH:mm:ss)',
                    data: numericValues,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 5,
                    pointHoverRadius: 8,
                    pointBackgroundColor: '#36a2eb',
                    pointHoverBackgroundColor: '#0d6efd',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Rata-rata Kecepatan Respon per Kategori',
                    font: { size: 16, weight: 'bold' },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => `Rata-rata: ${values[context.dataIndex]}`,
                    },
                },
                legend: { display: true, position: 'top' },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => secondsToHMS(value),
                        font: { size: 11 },
                    },
                    title: { display: true, text: 'Durasi Respon (HH:mm:ss)' },
                    grid: { color: '#f0f0f0' },
                },
                x: {
                    title: { display: true, text: 'Kategori / Keperluan' },
                    ticks: { maxRotation: 45, minRotation: 45, font: { size: 11 } },
                    grid: { display: false },
                },
            },
        },
    });
}

// --- 11.5. JUMLAH PERMINTAAN PER BULAN ---
function renderJumlahPermintaanPerBulanChart(labels, values) {
    const canvas = document.getElementById('jumlahPermintaanPerBulanChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (jumlahPermintaanPerBulanChart) {
        jumlahPermintaanPerBulanChart.destroy();
    }
    jumlahPermintaanPerBulanChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Jumlah Permintaan per Bulan',
                    data: values,
                    backgroundColor: 'rgba(54, 162, 235, 0.85)',
                    borderColor: 'rgba(54, 132, 235, 1)',
                    borderWidth: 2,
                    borderRadius: 6,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7,
                },
            ],
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 20, color: '#444', font: { size: 12 } },
                    grid: { color: '#ddd', borderDash: [3, 3] },
                },
                x: {
                    ticks: { color: '#222', font: { size: 14 } },
                    grid: { display: false },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: true,
                    callbacks: {
                        label: (context) => context.dataset.label + ': ' + context.parsed.y,
                    },
                },
                datalabels: {
                    anchor: 'end',
                    align: 'start',
                    color: '#0056b3',
                    font: { weight: 'bold', size: 14 },
                    formatter: (value) => value,
                    offset: -10,
                },
            },
        },
        plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : [],
    });
}

async function fetchJumlahPermintaanPerBulanData() {
    try {
        const response = await fetch('/jumlah-permintaan-per-bulan');
        if (!response.ok) throw new Error('Network response was not ok');
        const data = await response.json();
        renderJumlahPermintaanPerBulanChart(data.labels, data.values);
    } catch (error) {
        console.error('Fetch Jumlah Permintaan per Bulan Error:', error);
    }
}

// --- 11.6. PERMINTAAN SERING DIAJUKAN ---
async function fetchPermintaanSeringDiajukanData() {
    try {
        const response = await fetch('/permintaan-sering-diajukan');
        if (!response.ok) throw new Error('Network response was not ok');
        const data = await response.json();
        renderPermintaanSeringDiajukanChart(data.labels, data.values);
    } catch (error) {
        console.error('Fetch Permintaan Sering Diajukan Error:', error);
    }
}

function renderPermintaanSeringDiajukanChart(labels, values) {
    const canvas = document.getElementById('permintaanSeringDiajukanChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (permintaanSeringDiajukanChart) {
        permintaanSeringDiajukanChart.destroy();
    }
    permintaanSeringDiajukanChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Permintaan yang sering diajukan',
                    data: values,
                    backgroundColor: 'rgba(54, 162, 235, 0.9)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { stepSize: 10, color: '#444', font: { size: 12 } },
                    grid: { color: '#eee' },
                },
                y: {
                    ticks: { color: '#444', font: { size: 12 } },
                    grid: { display: false },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: true,
                    callbacks: { label: (context) => context.parsed.x },
                },
                datalabels: {
                    anchor: 'end',
                    align: 'right',
                    color: '#000',
                    font: { weight: 'bold', size: 13 },
                    formatter: (value) => value,
                },
            },
        },
        plugins: typeof ChartDataLabels !== 'undefined' ? [ChartDataLabels] : [],
    });
}

// ===================================================================
// 12. SLA HELPERS & LOADERS (DIGITAL, PROGRAMMER, TS, EVENT)
// ===================================================================

const formatPercent = (val) => `${(parseFloat(val) || 0).toFixed(1)}%`;
const formatHours = (val) => `${(parseFloat(val) || 0).toFixed(1)} jam`;
const formatValue = (val) => (parseFloat(val) || 0).toFixed(0);
const getSlaClass = (val) =>
    val >= 90 ? 'text-success' : val >= 80 ? 'text-warning' : 'text-danger';

function updateFilterDisplay(filters, elementId) {
    try {
        if (!filters || !filters.start || !filters.end) return;
        const startDate = new Date(filters.start.replace(' ', 'T'));
        const endDate = new Date(filters.end.replace(' ', 'T'));
        const year = startDate.getFullYear();
        const el = document.getElementById(elementId);
        if (!el) return;

        const isFullYear =
            startDate.getMonth() === 0 &&
            startDate.getDate() === 1 &&
            endDate.getMonth() === 11 &&
            endDate.getDate() === 31;

        const startText = escapeHtml(filters.start.split(' ')[0]);
        const endText = escapeHtml(filters.end.split(' ')[0]);

        if (isFullYear) {
            el.innerHTML = `<strong>Tahun: ${escapeHtml(year)} - Semua Bulan</strong><br><small class="text-muted">(Data: ${startText} s/d ${endText})</small>`;
        } else {
            const namaBulan = startDate.toLocaleString('id-ID', { month: 'long' });
            el.innerHTML = `<strong>Bulan: ${escapeHtml(namaBulan)} ${escapeHtml(year)}</strong><br><small class="text-muted">(Data: ${startText} s/d ${endText})</small>`;
        }
    } catch (e) {
        console.error('Gagal update filter display', e);
    }
}

async function loadSlaDigital() {
    const $container = $('#sla-digital-container');
    const baseUrl = $container.data('url') || '/dashboard-sla/digital';

    $('#digital_sla_period').text('Memuat periode data...');
    $('#digital-ticket-res-sla, #digital-ticket-resp-sla, #digital-ticket-avg').text('...');
    $('#digital-content-sla, #digital-content-total, #digital-weeks-met, #digital-weeks-total').text('...');
    $('#digital-weekly-table-body').html(
        '<tr><td colspan="4" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div> Memuat data...</td></tr>'
    );

    try {
        let startDate, endDate;
        const currentYear = parseInt(getSelectedYear(), 10) || new Date().getFullYear();
        const selectedMonth = $('#filterBulanDigital').val() || $('#globalBulanFilter').val();

        const pad = (n) => String(n).padStart(2, '0');
        if (selectedMonth && selectedMonth !== 'all') {
            const monthIndex = parseInt(selectedMonth, 10) - 1;
            const lastDay = new Date(currentYear, monthIndex + 1, 0).getDate();
            startDate = `${currentYear}-${pad(monthIndex + 1)}-01`;
            endDate = `${currentYear}-${pad(monthIndex + 1)}-${pad(lastDay)}`;
        } else {
            startDate = `${currentYear}-01-01`;
            endDate = `${currentYear}-12-31`;
        }

        const response = await $.ajax({
            url: baseUrl,
            method: 'GET',
            data: { start_date: startDate, end_date: endDate },
            dataType: 'json',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            timeout: 15000,
        });

        if (!response || !response.kpi) {
            throw new Error('Response tidak valid.');
        }

        const { kpi, content_details } = response;

        if (kpi.filters) {
            const start = kpi.filters.start?.split(' ')[0] || '-';
            const end = kpi.filters.end?.split(' ')[0] || '-';
            $('#digital_sla_period').text(`Periode: ${start} s/d ${end}`);
        }

        const resComp = parseFloat(kpi.ticket_resolution_compliance) || 0;
        const respComp = parseFloat(kpi.ticket_response_compliance) || 0;
        const avgTime = parseFloat(kpi.avg_resolution_time) || 0;

        $('#digital-ticket-res-sla')
            .text(`${resComp.toFixed(1)}%`)
            .attr('class', `fs-2 fw-bold ${getSlaClass(resComp)}`);
        $('#digital-ticket-resp-sla')
            .text(`${respComp.toFixed(1)}%`)
            .attr('class', `fs-2 fw-bold ${getSlaClass(respComp)}`);
        $('#digital-ticket-avg').text(`${avgTime.toFixed(1)} Jam`);

        const contentComp = parseFloat(kpi.content_sla_compliance) || 0;
        const totalContent = parseInt(kpi.total_content_uploaded, 10) || 0;
        const weeksMet = parseInt(kpi.weeks_met, 10) || 0;
        const totalWeeks = parseInt(kpi.total_weeks_evaluated, 10) || 0;

        $('#digital-content-sla')
            .text(`${contentComp.toFixed(1)}%`)
            .attr('class', `fs-1 fw-bold ${getSlaClass(contentComp)}`);

        const topDigitalEl = document.getElementById('top-digital-sla');
        if (topDigitalEl) {
            topDigitalEl.textContent = formatPercent(contentComp);
            topDigitalEl.className = `fs-2 fw-bold ${getSlaClass(contentComp)}`;
        }

        $('#digital-content-total').text(totalContent);
        $('#digital-weeks-met').text(weeksMet);
        $('#digital-weeks-total').text(totalWeeks);

        renderDigitalWeeklyTable(content_details || []);
    } catch (err) {
        console.error('Error SLA Digital:', err);
        $('#digital_sla_period').html(
            `<span class="text-danger">Gagal: ${escapeHtml(err.message)}</span>`
        );
        $('#digital-ticket-res-sla, #digital-ticket-resp-sla, #digital-ticket-avg')
            .text('-')
            .addClass('text-muted');
        $('#digital-content-sla, #digital-content-total, #digital-weeks-met, #digital-weeks-total')
            .text('-')
            .addClass('text-muted');
        $('#digital-weekly-table-body').html(
            `<tr><td colspan="4" class="text-center py-3 text-danger">Error: ${escapeHtml(err.message)}</td></tr>`
        );
    }
}

function renderDigitalWeeklyTable(data) {
    const $tbody = $('#digital-weekly-table-body');
    if (!data || !Array.isArray(data) || data.length === 0) {
        $tbody.html(
            '<tr><td colspan="4" class="text-center py-3 text-muted">Belum ada data mingguan</td></tr>'
        );
        return;
    }

    const rows = data
        .map((row) => {
            const period = row.week_range || row.period || '-';
            const uploads = row.count ?? row.uploads ?? 0;
            const target = row.target ?? 3;
            const status = row.status || '-';
            const activeDaysLabel =
                row.active_days !== undefined
                    ? `<br><small class="text-muted">(${escapeHtml(row.active_days)} Hari Aktif)</small>`
                    : '';
            const badgeClass =
                status === 'Met'
                    ? 'bg-success'
                    : status === 'Missed'
                      ? 'bg-warning text-dark'
                      : 'bg-secondary';

            return `
                <tr>
                    <td>${escapeHtml(period)}</td>
                    <td class="text-center fw-bold align-middle">${escapeHtml(uploads)}</td>
                    <td class="text-center align-middle">
                        <strong>${escapeHtml(target)}</strong>
                        ${activeDaysLabel}
                    </td>
                    <td class="text-center align-middle"><span class="badge ${badgeClass}">${escapeHtml(status)}</span></td>
                </tr>
            `;
        })
        .join('');

    $tbody.html(rows);
}

// --- SLA PROGRAMMER ---
const slaProgTimUrl = '/dashboard-sla/programmer/tim';
const slaProgUserUrl = '/dashboard-sla/programmer/user';
const slaProgKritisUrl = '/dashboard-sla/programmer/kritis';

function getSlaProgQueryString() {
    const tahun = getSelectedYear();
    const bulan =
        document.getElementById('filterBulanProg')?.value ||
        document.getElementById('globalBulanFilter')?.value ||
        'all';
    return `?tahun=${encodeURIComponent(tahun)}&bulan=${encodeURIComponent(bulan)}`;
}

async function loadSlaTim() {
    try {
        const response = await fetch(slaProgTimUrl + getSlaProgQueryString());
        const kpi = await response.json();
        updateFilterDisplay(kpi.filters, 'sla_current_period');

        const resEl = document.getElementById('tim-sla-resolution');
        if (resEl) {
            resEl.textContent = formatPercent(kpi.sla_resolution_compliance);
            resEl.className = `fs-2 fw-bold ${getSlaClass(kpi.sla_resolution_compliance)}`;
        }
        const respEl = document.getElementById('tim-sla-response');
        if (respEl) {
            respEl.textContent = formatPercent(kpi.sla_response_compliance);
            respEl.className = `fs-2 fw-bold ${getSlaClass(kpi.sla_response_compliance)}`;
        }
        const avgEl = document.getElementById('tim-avg-resolution');
        if (avgEl) avgEl.textContent = formatHours(kpi.avg_resolution_time);
        const totalEl = document.getElementById('tim-total-tickets');
        if (totalEl) totalEl.textContent = formatValue(kpi.total_tickets);

        const canvas = document.getElementById('slaTimPriorityChart');
        if (!canvas) return;
        const pData = kpi.tickets_by_priority || {};
        if (slaProgrammerChart) slaProgrammerChart.destroy();
        if (kpi.total_tickets > 0) {
            $('#slaTimPriorityChart').show();
            slaProgrammerChart = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['High', 'Medium', 'Low', 'Other'],
                    datasets: [
                        {
                            label: 'Jumlah Tiket',
                            data: [pData.High || 0, pData.Medium || 0, pData.Low || 0, pData.Other || 0],
                            backgroundColor: ['#dc3545', '#ffc107', '#198754', '#6c757d'],
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true } },
                    plugins: { legend: { display: false } },
                },
            });
        } else {
            $('#slaTimPriorityChart').hide();
        }
    } catch (error) {
        console.error('Gagal SLA Prog Tim:', error);
    }
}

async function loadSlaUser() {
    try {
        const response = await fetch(slaProgUserUrl + getSlaProgQueryString());
        const data = await response.json();
        const tableBody = document.getElementById('sla-user-table-body');
        if (!tableBody) return;
        if (!data.kpi || data.kpi.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada data.</td></tr>';
            return;
        }
        tableBody.innerHTML = data.kpi
            .sort((a, b) => b.total_tickets - a.total_tickets)
            .map((item) => {
                const p = item.tickets_by_priority || {};
                return `<tr><td><strong>${escapeHtml(item.nama_programmer)}</strong></td><td class="${getSlaClass(item.sla_resolution_compliance)}">${escapeHtml(formatPercent(item.sla_resolution_compliance))}</td><td class="${getSlaClass(item.sla_response_compliance)}">${escapeHtml(formatPercent(item.sla_response_compliance))}</td><td>${escapeHtml(formatHours(item.avg_resolution_time))}</td><td><strong>${escapeHtml(formatValue(item.total_tickets))}</strong></td><td><span class="badge bg-danger">H:${escapeHtml(p.High ?? 0)}</span> <span class="badge bg-warning">M:${escapeHtml(p.Medium ?? 0)}</span> <span class="badge bg-success">L:${escapeHtml(p.Low ?? 0)}</span></td></tr>`;
            })
            .join('');
    } catch (error) {
        console.error('Gagal SLA Prog User:', error);
    }
}

async function loadSlaKritis() {
    try {
        const response = await fetch(slaProgKritisUrl + getSlaProgQueryString());
        const data = await response.json();
        const kpi = data.kpi || {};
        const setTxt = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };
        setTxt('kritis-sla-resolution', formatPercent(kpi.sla_resolution_compliance));
        setTxt('kritis-sla-response', formatPercent(kpi.sla_response_compliance));
        setTxt('kritis-avg-resolution', formatHours(kpi.avg_resolution_time));
        setTxt('kritis-total-insiden', formatValue(kpi.total_insiden));

        const tableBody = document.getElementById('sla-kritis-table-body');
        if (!tableBody) return;
        if (!data.details || data.details.length === 0) {
            tableBody.innerHTML =
                '<tr><td colspan="6" class="text-center">Tidak ada insiden kritis.</td></tr>';
            return;
        }
        tableBody.innerHTML = data.details
            .map((item) => {
                const badge = item.sla_resolution_met
                    ? '<span class="badge bg-success">Met</span>'
                    : '<span class="badge bg-danger">Breached</span>';
                const laporanText = escapeHtml(String(item.laporan || '').substring(0, 50));
                return `<tr><td>${escapeHtml(item.id)}</td><td>${laporanText}...</td><td>${badge}</td><td>${escapeHtml(formatHours(item.actual_resolution_hours))}</td><td>${item.actual_response_hours ? escapeHtml(formatHours(item.actual_response_hours)) : '-'}</td><td>${escapeHtml(item.responder)}</td></tr>`;
            })
            .join('');
    } catch (error) {
        console.error('Gagal SLA Prog Kritis:', error);
    }
}

// --- SLA TECHNICAL SUPPORT ---
const slaTsTimUrl = '/dashboard-sla/tech-support/tim';
const slaTsUserUrl = '/dashboard-sla/tech-support/user';
const slaTsKritisUrl = '/dashboard-sla/tech-support/kritis';

function getSlaTsQueryString() {
    const tahun = getSelectedYear();
    const bulan =
        document.getElementById('filterBulanTs')?.value ||
        document.getElementById('globalBulanFilter')?.value ||
        'all';
    return `?tahun=${encodeURIComponent(tahun)}&bulan=${encodeURIComponent(bulan)}`;
}

async function loadSlaTsTim() {
    try {
        const response = await fetch(slaTsTimUrl + getSlaTsQueryString());
        const kpi = await response.json();
        updateFilterDisplay(kpi.filters, 'ts_sla_current_period');

        const setTxt = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };
        setTxt('ts-tim-sla-resolution', formatPercent(kpi.sla_resolution_compliance));
        setTxt('ts-tim-sla-response', formatPercent(kpi.sla_response_compliance));
        setTxt('ts-tim-avg-resolution', formatHours(kpi.avg_resolution_time));
        setTxt('ts-tim-total-tickets', formatValue(kpi.total_tickets));

        const canvas = document.getElementById('tsSlaTimPriorityChart');
        if (!canvas) return;
        const pData = kpi.tickets_by_priority || {};
        if (slaTsTimChart) slaTsTimChart.destroy();
        if (kpi.total_tickets > 0) {
            $('#tsSlaTimPriorityChart').show();
            slaTsTimChart = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['High', 'Medium', 'Low', 'Other'],
                    datasets: [
                        {
                            label: 'Jumlah Tiket',
                            data: [pData.High || 0, pData.Medium || 0, pData.Low || 0, pData.Other || 0],
                            backgroundColor: ['#dc3545', '#ffc107', '#198754', '#6c757d'],
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true } },
                    plugins: { legend: { display: false } },
                },
            });
        } else {
            $('#tsSlaTimPriorityChart').hide();
        }
    } catch (error) {
        console.error('Gagal SLA TS Tim:', error);
    }
}

async function loadSlaTsUser() {
    try {
        const response = await fetch(slaTsUserUrl + getSlaTsQueryString());
        const data = await response.json();
        const tableBody = document.getElementById('ts-sla-user-table-body');
        if (!tableBody) return;
        if (!data.kpi || data.kpi.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada data.</td></tr>';
            return;
        }
        tableBody.innerHTML = data.kpi
            .sort((a, b) => b.total_tickets - a.total_tickets)
            .map((item) => {
                const p = item.tickets_by_priority || {};
                return `<tr><td><strong>${escapeHtml(item.nama_programmer)}</strong></td><td class="${getSlaClass(item.sla_resolution_compliance)}">${escapeHtml(formatPercent(item.sla_resolution_compliance))}</td><td class="${getSlaClass(item.sla_response_compliance)}">${escapeHtml(formatPercent(item.sla_response_compliance))}</td><td>${escapeHtml(formatHours(item.avg_resolution_time))}</td><td><strong>${escapeHtml(formatValue(item.total_tickets))}</strong></td><td><span class="badge bg-danger">H:${escapeHtml(p.High ?? 0)}</span> <span class="badge bg-warning">M:${escapeHtml(p.Medium ?? 0)}</span></td></tr>`;
            })
            .join('');
    } catch (error) {
        console.error('Gagal SLA TS User:', error);
    }
}

async function loadSlaTsKritis() {
    try {
        const response = await fetch(slaTsKritisUrl + getSlaTsQueryString());
        const data = await response.json();
        const kpi = data.kpi || {};
        const setTxt = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };
        setTxt('ts-kritis-sla-resolution', formatPercent(kpi.sla_resolution_compliance));
        setTxt('ts-kritis-sla-response', formatPercent(kpi.sla_response_compliance));
        setTxt('ts-kritis-avg-resolution', formatHours(kpi.avg_resolution_time));
        setTxt('ts-kritis-total-insiden', formatValue(kpi.total_insiden));

        const tableBody = document.getElementById('ts-sla-kritis-table-body');
        if (!tableBody) return;
        if (!data.details || data.details.length === 0) {
            tableBody.innerHTML =
                '<tr><td colspan="6" class="text-center">Tidak ada insiden kritis.</td></tr>';
            return;
        }
        tableBody.innerHTML = data.details
            .map((item) => {
                const badge = item.sla_resolution_met
                    ? '<span class="badge bg-success">Met</span>'
                    : '<span class="badge bg-danger">Breached</span>';
                const laporanText = escapeHtml(String(item.laporan || '').substring(0, 50));
                return `<tr><td>${escapeHtml(item.id)}</td><td>${laporanText}...</td><td>${badge}</td><td>${escapeHtml(formatHours(item.actual_resolution_hours))}</td><td>${item.actual_response_hours ? escapeHtml(formatHours(item.actual_response_hours)) : '-'}</td><td>${escapeHtml(item.responder)}</td></tr>`;
            })
            .join('');
    } catch (error) {
        console.error('Gagal SLA TS Kritis:', error);
    }
}

// --- SLA EVENT (WEBINAR) ---
async function loadSlaEvent(mappingId) {
    if (!mappingId || mappingId == 0) {
        $('#event-sla-table-body').html(
            '<tr><td colspan="6" class="text-center p-4 text-danger">Event belum dipilih.</td></tr>'
        );
        return;
    }

    $('#event-sla-content').hide();
    $('#event-sla-empty')
        .html('<div class="spinner-border text-primary" role="status"></div><p>Memuat data...</p>')
        .show();

    try {
        const response = await fetch(`/dashboard-sla/event/${encodeURIComponent(mappingId)}`);
        if (!response.ok) throw new Error('Network error');

        const data = await response.json();
        const kpi = data.kpi;
        const details = data.details;

        const getKpiClass = (val) => (val >= 100 ? 'text-success' : 'text-primary');

        $('#event-title').text(kpi.event_title);
        $('#event-date').text(`D-Day: ${kpi.event_date}`);
        $('#event-kpi-completion')
            .text(formatPercent(kpi.completion_rate))
            .attr('class', `fs-2 fw-bold ${getKpiClass(kpi.completion_rate)}`);
        $('#event-kpi-compliance')
            .text(formatPercent(kpi.sla_compliance))
            .attr('class', `fs-2 fw-bold ${getSlaClass(kpi.sla_compliance)}`);
        $('#event-kpi-late').text(kpi.total_late);
        $('#event-kpi-overdue').text(kpi.total_overdue);

        const tableBody = $('#event-sla-table-body');
        if (!details || Object.keys(details).length === 0) {
            tableBody.html(
                '<tr><td colspan="6" class="text-center p-4">Tidak ada data checklist ditemukan.</td></tr>'
            );
        } else {
            const htmlParts = [];
            Object.entries(details).forEach(([stage, items]) => {
                htmlParts.push(`
                    <tr class="table-secondary">
                        <td colspan="6" class="fw-bold text-uppercase px-3 py-2">
                            <i class="bi bi-bookmark-fill me-1"></i> ${escapeHtml(stage)}
                        </td>
                    </tr>
                `);

                items.forEach((item) => {
                    let badge = '';
                    let rowClass = '';
                    switch (item.status) {
                        case 'On Time':
                            badge = '<span class="badge bg-success">On Time</span>';
                            break;
                        case 'Late':
                            badge = '<span class="badge bg-warning text-dark">Terlambat</span>';
                            break;
                        case 'Overdue':
                            badge = '<span class="badge bg-danger">Overdue</span>';
                            rowClass = 'bg-danger bg-opacity-10';
                            break;
                        case 'On Progress':
                            badge = '<span class="badge bg-info text-dark">On Progress</span>';
                            break;
                        default:
                            badge = '<span class="badge bg-secondary">Pending</span>';
                    }
                    const picBadge =
                        item.pic !== '-'
                            ? `<span class="badge bg-light text-dark border">${escapeHtml(item.pic)}</span>`
                            : '<span class="text-muted">-</span>';

                    htmlParts.push(
                        `<tr class="${rowClass}"><td class="fw-medium ps-4 align-middle">${escapeHtml(item.activity)}</td><td class="align-middle">${picBadge}</td><td class="text-center align-middle"><small class="text-muted fw-bold">${escapeHtml(item.sla_label)}</small></td><td class="text-center font-monospace small align-middle">${escapeHtml(item.target_date)}</td><td class="text-center font-monospace small fw-bold align-middle">${escapeHtml(item.actual_date)}</td><td class="text-center align-middle">${badge}</td></tr>`
                    );
                });
            });
            tableBody.html(htmlParts.join(''));
        }

        $('#event-sla-empty').hide();
        $('#event-sla-content').fadeIn();
    } catch (error) {
        console.error('Gagal SLA Event:', error);
        $('#event-sla-empty')
            .html(`<p class="text-danger">Gagal memuat data: ${escapeHtml(error.message)}</p>`)
            .show();
    }
}

// ===================================================================
// 13. SINGLE-ENTRY INITIALIZATION & LAZY TAB LISTENERS
// ===================================================================

function initDashboardPage() {
    const tahunSelect = document.getElementById('tahun');
    if (!tahunSelect) return;

    // Reset state setiap kali container dashboard baru di-render
    loadedTabYear = {};
    eduMetricsLoaded = false;

    bindResizeHandlerOnce();

    // 1. Filter Tahun Utama
    $('#tahun')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            const year = $(this).val();
            if (!year) return;

            // Reset cache per-tahun agar tab lain otomatis muat tahun baru saat diklik
            loadedTabYear = {};
            $('#monthSelect_JumlahUpdateMateriPerbulan').val('All');
            initializeYearlySales();
        });

    // 2. Main Tabs (Inixindo Dalam Angka, Sales, Office, Instruktur, ITSM)
    $('#chart')
        .off('shown.bs.tab.dashboard')
        .on('shown.bs.tab.dashboard', 'button[data-bs-toggle="tab"]', function () {
            loadActiveMainTabData(getSelectedYear());
        });

    // 3. Sub-tabs (Sales, Office, Instruktur, ITSM)
    $('#sales-pills-tab, #office-pills-tab, #instruktur-pills-tab, #itsm-pills-tab')
        .off('shown.bs.tab.dashboard')
        .on('shown.bs.tab.dashboard', 'button[data-bs-toggle="pill"]', function (event) {
            const activePillId = event.target?.id;
            loadSubTabByTriggerId(activePillId, getSelectedYear(), false);
        });

    // 4. Filter dropdowns Instruktur & ITSM
    $('#monthSelect_JumlahUpdateMateriPerbulan')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            loadData();
        });

    $('#filterBulan')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            fetchJumlahTicketingData(this.value);
        });

    $('#filterMonthPIC')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            fetchJumlahPICData(this.value);
        });

    $('#filterMonth')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            fetchRerataDurasiData(this.value);
        });

    $('#filterMonthKetepatan')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            fetchRerataKetepatanResponseData(this.value);
        });

    $('#filterBulanDigital')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            loadSlaDigital();
        });

    $('#filterBulanProg')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            loadSlaTim();
            loadSlaUser();
            loadSlaKritis();
        });

    $('#filterBulanTs')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            loadSlaTsTim();
            loadSlaTsUser();
            loadSlaTsKritis();
        });

    $('#eventSlaFilter')
        .off('change.dashboard')
        .on('change.dashboard', function () {
            loadSlaEvent($(this).val());
        });

    // 5. Initial load (ONLY above-the-fold progress bars + active tab)
    initializeYearlySales();
}

Object.assign(window, {
    initDashboardPage,
    initializeYearlySales,
    getYearlySales,
    updateRulerLabels,
    updateCarPosition,
    getProjectTarget,
    updateRulerLabelsProject,
    updateCarPositionProject,
    fetchPenjualanPerSalesPerTahun,
    renderPenjualanPerSalesPerTahunChart,
    setChartContainerStyle,
    debounce,
    fetchPenjualanPerSalesPerQuartal,
    initializeDropdown,
    updateChart,
    getDataBySalesKey,
    renderPenjualanPerSalesPerQuartalChart,
    formatTarget,
    formatRupiah,
    fetchKelasAnalisis,
    renderKelasAnalisisChart,
    fetchAbsen,
    renderAbsenChart,
    fetchSouvenir,
    renderSouvenirChart,
    fetchAbsenPerbulan,
    updateChartAbsenPerbulan,
    renderAbsenPerbulanChart,
    dashboardEdu,
    fetchTabInix,
    fetchNilaiFeedback,
    updateChartNilaiFeedback,
    renderNilaiFeedbackChart,
    fetchTotalMengajar,
    updateChartTotalMengajar,
    renderTotalMengajarChart,
    fetchTotalMateri,
    updateChartTotalMateri,
    renderTotalMateriChart,
    fetchTotalMengajarPerMateri,
    updateChartTotalMengajarPerMateri,
    renderTotalMengajarPerMateriChart,
    fetchUptimePresentase,
    initJumlahUpdateMateriChart,
    loadData,
    handleSuccess,
    updateJumlahUpdateMateriChart,
    handleError,
    showError,
    loadSilabusPerInstrukturPerTahunChart,
    initFeedbackChart,
    resetChart,
    loadFeedback,
    loadHariMengajarChart,
    generateRandomColor,
    loadBulanFilter,
    fetchJumlahTicketingData,
    renderJumlahTicketingChart,
    updateChartJumlahTicketing,
    renderJumlahPICChart,
    updateJumlahPICChart,
    fetchJumlahPICData,
    renderRerataDurasiChart,
    hmsToSeconds,
    secondsToHMS,
    fetchRerataKetepatanResponseData,
    renderRerataKetepatanResponseChart,
    renderJumlahPermintaanPerBulanChart,
    renderPermintaanSeringDiajukanChart,
    loadSlaDigital,
    loadSlaEvent,
});
