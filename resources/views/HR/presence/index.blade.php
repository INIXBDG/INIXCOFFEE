@extends('layout_HR.app')
@section('content_HR')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --pri: #4f46e5;
            --pri-dark: #3730a3;
            --pri-light: #eef2ff;
            --g50: #f9fafb;
            --g100: #f3f4f6;
            --g200: #e5e7eb;
            --g400: #9ca3af;
            --g600: #4b5563;
            --g700: #374151;
            --g900: #111827;
            --danger: #dc2626;
            --warning: #d97706;
            --success: #059669;
            --radius: 10px;
            --shadow: 0 4px 6px rgba(0, 0, 0, .06), 0 2px 4px rgba(0, 0, 0, .04);
        }

        body {
            background: #fafbfc;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--g900);
            margin: 0;
        }

        .page-sub {
            color: var(--g400);
            font-size: .85rem;
            margin: 0;
        }

        .card-shell {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            background: #fff;
        }

        .form-label {
            font-weight: 600;
            color: var(--g700);
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .3px;
            margin-bottom: .25rem;
        }

        .form-control,
        .form-select {
            border: 1px solid var(--g200);
            border-radius: 8px;
            font-size: .85rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--pri);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, .12);
        }

        .btn-pri {
            background: var(--pri);
            color: #fff;
            border: none;
            font-weight: 600;
            font-size: .85rem;
            border-radius: 8px;
        }

        .btn-pri:hover {
            background: var(--pri-dark);
            color: #fff;
        }

        .btn-soft {
            background: #fff;
            border: 1px solid var(--g200);
            color: var(--g600);
            font-size: .85rem;
            border-radius: 8px;
        }

        .btn-soft:hover,
        .btn-soft.active {
            background: var(--pri-light);
            border-color: var(--pri);
            color: var(--pri);
        }

        .btn-soft:disabled {
            opacity: .45;
        }

        .metric {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            background: #fff;
            height: 100%;
        }

        .metric .lbl {
            font-size: .72rem;
            font-weight: 700;
            color: var(--g400);
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .metric .val {
            font-size: 1.6rem;
            font-weight: 700;
            line-height: 1.1;
            margin: .3rem 0 .15rem;
        }

        .metric .sub {
            font-size: .75rem;
            color: var(--g400);
        }

        .metric .ico {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.2rem;
        }

        .metric.clickable {
            cursor: pointer;
        }

        .metric.clickable:hover {
            transform: translateY(-2px);
        }

        .nav-tabs-clean {
            border-bottom: 2px solid var(--g200);
        }

        .nav-tabs-clean .nav-link {
            border: none;
            color: var(--g400);
            font-weight: 600;
            font-size: .875rem;
            padding: .8rem 1.1rem;
            display: flex;
            gap: .5rem;
            align-items: center;
            background: transparent;
        }

        .nav-tabs-clean .nav-link:hover {
            color: var(--pri);
        }

        .nav-tabs-clean .nav-link.active {
            color: var(--pri);
            border-bottom: 3px solid var(--pri);
        }

        .chip {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            padding: .18rem .55rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .sub {
            font-size: .72rem;
            color: var(--g400);
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: .6rem;
            align-items: center;
            margin-bottom: 1rem;
        }

        .skel {
            display: block;
            width: 100%;
            border-radius: 8px;
            background: linear-gradient(90deg, var(--g100) 25%, var(--g200) 50%, var(--g100) 75%);
            background-size: 200% 100%;
            animation: pulse 1.4s infinite;
        }

        @keyframes pulse {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }

        .empty {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--g400);
            font-size: .88rem;
        }

        .empty i {
            display: block;
            font-size: 2rem;
            opacity: .4;
            margin-bottom: .75rem;
        }

        .date-row td {
            background: var(--pri-light);
            border-top: 2px solid var(--pri);
        }

        .rec-table th {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .3px;
            color: var(--g600);
            white-space: nowrap;
        }

        .rec-table td {
            font-size: .82rem;
            vertical-align: middle;
        }

        .row-warn {
            background: #fffbeb;
        }

        .emp-link {
            color: var(--g900);
            text-decoration: none;
        }

        .emp-link:hover {
            color: var(--pri);
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--g200);
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--g400);
            flex-shrink: 0;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .matrix-wrap {
            overflow: auto;
            max-height: 70vh;
            border: 1px solid var(--g200);
            border-radius: 10px;
        }

        .matrix {
            border-collapse: separate;
            border-spacing: 0;
            font-size: .74rem;
            width: max-content;
            min-width: 100%;
        }

        .matrix th,
        .matrix td {
            border-bottom: 1px solid var(--g100);
            border-right: 1px solid var(--g100);
            padding: .3rem .4rem;
            text-align: center;
            white-space: nowrap;
        }

        .matrix thead th {
            position: sticky;
            top: 0;
            background: #2c3e50;
            color: #fff;
            z-index: 3;
            font-size: .68rem;
        }

        .matrix thead th small {
            display: block;
            font-weight: 400;
            opacity: .7;
        }

        .matrix .sticky-col {
            position: sticky;
            left: 0;
            background: #fff;
            text-align: left;
            z-index: 2;
            min-width: 200px;
            max-width: 220px;
        }

        .matrix thead .sticky-col {
            background: #2c3e50;
            z-index: 4;
        }

        .matrix th.hol {
            background: #b45309;
        }

        .matrix th.wk {
            background: #6b7280;
        }

        .mc {
            min-width: 30px;
            font-weight: 700;
        }

        .mc sup {
            color: #b45309;
            font-size: .65rem;
            margin-left: 1px;
        }

        .mc-hol {
            background: #fef3c7;
            color: #b45309;
        }

        .mc-wk {
            background: var(--g100);
            color: var(--g400);
        }

        .month-cell {
            min-width: 170px;
            font-size: .74rem;
        }

        .month-cell.late {
            background: #fee2e2;
            color: #b91c1c;
            font-weight: 600;
        }

        .month-cell.ok {
            background: #d1fae5;
            color: #047857;
        }

        .month-cell.none {
            background: var(--g50);
            color: var(--g400);
        }

        .div-item {
            padding: .7rem .85rem;
            border: 1px solid var(--g200);
            border-radius: 8px;
            margin-bottom: .5rem;
            background: #fff;
        }

        .div-item .progress {
            height: 7px;
            background: var(--g100);
        }

        .scroll-box {
            max-height: 300px;
            overflow-y: auto;
        }

        .chart-box {
            position: relative;
            height: 280px;
        }

        .chart-title {
            font-size: .875rem;
            font-weight: 700;
            color: var(--g700);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .chart-title i {
            color: var(--pri);
        }

        .risk {
            padding: .25rem .65rem;
            border-radius: 20px;
            font-size: .66rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .risk-high,
        .risk-danger {
            background: #fee2e2;
            color: var(--danger);
        }

        .risk-medium,
        .risk-warning {
            background: #fef3c7;
            color: var(--warning);
        }

        .risk-low,
        .risk-safe {
            background: #d1fae5;
            color: var(--success);
        }

        .risk-none {
            background: var(--g100);
            color: var(--g600);
        }

        .opp {
            border: 1px solid var(--g200);
            border-left: 4px solid var(--g400);
            border-radius: 10px;
            padding: 1rem 1.1rem;
            margin-bottom: .7rem;
            background: #fff;
        }

        .opp.high {
            border-left-color: var(--danger);
        }

        .opp.medium {
            border-left-color: var(--warning);
        }

        .opp.low {
            border-left-color: var(--success);
        }

        .opp-t {
            font-weight: 700;
            font-size: .9rem;
            color: var(--g900);
        }

        .opp-d {
            font-size: .82rem;
            color: var(--g600);
            margin: .3rem 0 .5rem;
        }

        .opp-m {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            font-size: .72rem;
            color: var(--g400);
            font-weight: 600;
        }

        .pred {
            background: linear-gradient(135deg, var(--pri-light), #fff);
            border: 1px solid var(--g200);
            border-radius: 10px;
            padding: 1.4rem;
            text-align: center;
            height: 100%;
        }

        .pred .v {
            font-size: 2rem;
            font-weight: 700;
            color: var(--pri);
        }

        .pred .l {
            font-size: .72rem;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--g400);
            letter-spacing: .4px;
        }

        .ms {
            background: var(--g50);
            border: 1px solid var(--g200);
            border-radius: 8px;
            padding: .9rem 1.1rem;
            margin-bottom: .6rem;
        }

        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: .45rem;
        }

        .cal-h {
            text-align: center;
            font-weight: 700;
            font-size: .75rem;
            color: var(--g600);
            padding: .5rem 0;
            background: var(--g100);
            border-radius: 6px;
            text-transform: uppercase;
        }

        .cal-d {
            min-height: 108px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border: 1px solid var(--g200);
            border-radius: 6px;
            padding: .45rem .5rem;
            background: #fff;
            cursor: pointer;
        }

        .cal-d:hover {
            border-color: var(--pri);
            box-shadow: 0 0 0 2px rgba(79, 70, 229, .2);
        }

        .cal-d .n {
            font-weight: 800;
            font-size: 1rem;
            color: var(--g900);
        }

        .cal-d.hol {
            background: #fef3c7;
            border-color: #fcd34d;
        }

        .cal-d.wk {
            background: var(--g100);
        }

        .cal-d.wk .n {
            color: var(--g400);
        }

        .cal-d.fut {
            opacity: .55;
        }

        .cal-d.today {
            border: 2px solid var(--pri);
        }

        .cal-d .hn {
            font-size: .62rem;
            color: #92400e;
            font-weight: 600;
            line-height: 1.2;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .cal-d .dots {
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
            margin-top: .35rem;
        }

        .dot {
            min-width: 26px;
            height: 22px;
            padding: 0 6px;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .75rem;
            font-weight: 800;
            color: #fff;
        }

        .cal-empty {
            min-height: 108px;
        }

        .legend-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: .5rem .7rem;
            border: 1px solid var(--g200);
            border-radius: 8px;
            background: var(--g50);
            margin-bottom: .45rem;
            font-size: .8rem;
            font-weight: 600;
            color: var(--g700);
        }

        .legend-row .sw {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            display: inline-block;
            margin-right: .5rem;
            vertical-align: middle;
        }

        .stat-pill {
            cursor: pointer;
            border-radius: 10px;
            padding: .7rem .6rem;
            text-align: center;
            border: 2px solid transparent;
        }

        .stat-pill.active {
            border-color: var(--g900);
        }

        .stat-pill .n {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--g900);
            line-height: 1.1;
        }

        .stat-pill .t {
            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .sum-chip {
            cursor: pointer;
            border: 1px solid var(--g200);
            border-radius: 10px;
            padding: .7rem 1rem;
            background: #fff;
            min-width: 150px;
        }

        .sum-chip:hover,
        .sum-chip.active {
            border-color: var(--pri);
            background: var(--pri-light);
        }

        .sum-chip .n {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--g900);
        }

        .sum-chip .t {
            font-size: .7rem;
            color: var(--g600);
            font-weight: 600;
        }

        @media (max-width: 767px) {
            .cal-grid {
                gap: .2rem;
            }

            .cal-d {
                min-height: 70px;
                padding: .3rem;
            }

            .cal-d .hn {
                display: none;
            }

            .dot {
                min-width: 20px;
                height: 18px;
                font-size: .65rem;
                padding: 0 4px;
            }
        }
    </style>

    <div class="container-fluid px-4 py-4">
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="page-title"><i class="fa-solid fa-user-check me-2" style="color:var(--pri)"></i>Attendance
                    Intelligence</h1>
                <p class="page-sub">Rekap, analisis, dan audit kehadiran karyawan</p>
            </div>
            <div class="d-flex gap-2 mt-2 mt-sm-0">
                <button class="btn btn-soft" id="btnRefresh"><i class="fa-solid fa-arrows-rotate me-1"></i>Refresh</button>
                <button class="btn btn-success btn-sm" id="btnExportXlsx"><i
                        class="fa-solid fa-file-excel me-1"></i>Excel</button>
                <button class="btn btn-danger btn-sm" id="btnExportPdf"><i
                        class="fa-solid fa-file-pdf me-1"></i>PDF</button>
                <button class="btn btn-soft" data-bs-toggle="modal" data-bs-target="#guideModal"><i
                        class="fa-solid fa-circle-question me-1"></i>Panduan</button>
            </div>
        </div>

        <div class="card card-shell mb-4">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap gap-3 align-items-end">
                    <div><label class="form-label">Tahun</label><select id="fTahun" class="form-select form-select-sm"
                            style="width:100px"></select></div>
                    <div><label class="form-label">Bulan</label><select id="fBulan" class="form-select form-select-sm"
                            style="width:130px"></select></div>
                    <div><label class="form-label">Triwulan</label><select id="fTriwulan" class="form-select form-select-sm"
                            style="width:130px"></select></div>
                    <div><label class="form-label">Divisi</label><select id="fDivisi" class="form-select form-select-sm"
                            style="width:170px">
                            <option value="all">Semua Divisi</option>
                        </select></div>
                    <div><label class="form-label">Karyawan</label><select id="fKaryawan" class="form-select form-select-sm"
                            style="width:220px">
                            <option value="">Semua Karyawan</option>
                        </select></div>
                    <button class="btn btn-pri btn-sm" id="btnApply"><i
                            class="fa-solid fa-check me-1"></i>Terapkan</button>
                    <button class="btn btn-soft btn-sm" id="btnReset">Reset</button>
                </div>
                <div class="mt-2 sub">Periode: <strong id="periodLabel" style="color:var(--g700)">-</strong>. Bulan saja =
                    per tanggal, tahun saja = setahun penuh, triwulan menggantikan bulan.</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card metric">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="lbl">Total Keterlambatan</div>
                            <div class="val" id="mLate" style="color:var(--danger)">-</div>
                            <div class="sub" id="mLateSub">-</div>
                        </div>
                        <div class="ico" style="background:linear-gradient(135deg,#dc2626,#ef4444)"><i
                                class="fa-solid fa-clock"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card metric clickable" id="cardLeave">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="lbl">Cuti / Sakit / Izin</div>
                            <div class="val" id="mLeave" style="color:#0284c7">-</div>
                            <div class="sub"><i class="fa-solid fa-eye me-1"></i>Lihat rekap per orang</div>
                        </div>
                        <div class="ico" style="background:linear-gradient(135deg,#0284c7,#38bdf8)"><i
                                class="fa-solid fa-umbrella-beach"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card metric">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="lbl">Attendance Rate</div>
                            <div class="val" id="mRate" style="color:var(--success)">-</div>
                            <div class="sub" id="mRateSub">-</div>
                        </div>
                        <div class="ico" style="background:linear-gradient(135deg,#059669,#10b981)"><i
                                class="fa-solid fa-user-check"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card metric clickable" id="cardAudit">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="lbl">Tanpa Absen Pulang</div>
                            <div class="val" id="mNoOut" style="color:#b45309">-</div>
                            <div class="sub" id="mNoOutSub">-</div>
                        </div>
                        <div class="ico" style="background:linear-gradient(135deg,#d97706,#f59e0b)"><i
                                class="fa-solid fa-clipboard-check"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs-clean mb-4" id="mainTabs">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabRekap"><i
                        class="fa-solid fa-table-list"></i>Rekap Absensi</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAnalytics"><i
                        class="fa-solid fa-chart-line"></i>Analytics</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCalendar"><i
                        class="fa-solid fa-calendar-days"></i>Kalender</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAudit"><i
                        class="fa-solid fa-magnifying-glass-chart"></i>Audit</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPrediction"><i
                        class="fa-solid fa-wand-magic-sparkles"></i>Prediksi & Target</button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabRekap">
                <div class="card card-shell">
                    <div class="card-body">
                        <div class="toolbar">
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-soft active" id="vList">Per Tanggal</button>
                                <button class="btn btn-soft" id="vMatrix">Matriks</button>
                            </div>
                            <select id="recCat" class="form-select form-select-sm" style="width:200px">
                                <option value="all">Semua status</option>
                                <option value="telat">Telat</option>
                                <option value="izin">Izin 3 Jam</option>
                                <option value="cuti">Cuti</option>
                                <option value="cuti_lainnya">Cuti Lainnya</option>
                                <option value="sakit">Sakit</option>
                                <option value="izin_cuti">Izin</option>
                                <option value="spj">SPJ</option>
                                <option value="tanpa_pulang">Tanpa absen pulang</option>
                                <option value="tidak_hadir">Tanpa keterangan</option>
                            </select>
                            <input type="text" id="recSearch" class="form-control form-control-sm"
                                placeholder="Cari nama, jabatan, divisi..." style="width:240px">
                        </div>
                        <div id="recordsBody"></div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabAnalytics">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-ranking-star"></i>Divisi dengan
                                    Keterlambatan Tertinggi</div>
                                <div class="chart-box">
                                    <div class="scroll-box" style="max-height:280px" id="lateDivisionList"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-chart-bar"></i>Distribusi Status Kehadiran
                                </div>
                                <div class="chart-box"><canvas id="distChart"></canvas></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-chart-column"></i>Persentase Status per
                                    Divisi</div>
                                <div class="chart-box"><canvas id="divChart"></canvas></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title justify-content-between"><span><i
                                            class="fa-solid fa-bell me-2"></i>Pemberitahuan Keterlambatan</span><span
                                        class="risk risk-none" id="notifyBadge">-</span></div>
                                <div class="scroll-box" style="max-height:230px" id="notifyList"></div>
                                <div class="text-center mt-2 sub" id="notifyText">-</div>
                                <div class="text-center sub">Di atas 50% = Teguran Peringatan · di atas 70% = Peringatan
                                    Berat</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-lightbulb"
                                        style="color:var(--warning)"></i>Peluang & Rekomendasi</div>
                                <div id="oppList"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabCalendar">
                <div class="row g-4">
                    <div class="col-xl-9 col-lg-8">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <button class="btn btn-soft btn-sm" id="btnPrev"><i
                                            class="fa-solid fa-chevron-left"></i></button>
                                    <h5 class="mb-0 fw-bold" id="calLabel">-</h5>
                                    <button class="btn btn-soft btn-sm" id="btnNext"><i
                                            class="fa-solid fa-chevron-right"></i></button>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                    <div class="sub">Angka pada kotak berwarna = jumlah karyawan. Kehadiran tepat waktu
                                        tidak ditandai.</div>
                                    <button class="btn btn-pri btn-sm" data-bs-toggle="modal"
                                        data-bs-target="#modalHoliday"><i class="fa-solid fa-plus me-1"></i>Tambah Hari
                                        Libur</button>
                                </div>
                                <div id="calGrid" class="cal-grid"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-4">
                        <div class="card card-shell h-100">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-circle-info"
                                        style="color:#0284c7"></i>Total Bulan Ini</div>
                                <div id="calSummary"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row g-4 mt-1">
                    <div class="col-lg-6">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-calendar-check"
                                        style="color:var(--success)"></i>Hari Libur Bulan Ini</div>
                                <div id="holidayList"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card card-shell">
                            <div class="card-body">
                                <div class="chart-title"><i class="fa-solid fa-bullhorn"
                                        style="color:var(--pri)"></i>Detail Hari Libur</div>
                                <div id="holidayDetail">
                                    <div class="empty"><i class="fa-solid fa-circle-info"></i>Klik tanggal libur di
                                        kalender atau daftar.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabAudit">
                <div class="card card-shell">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2 mb-3" id="auditSummary"></div>
                        <div class="toolbar">
                            <select id="aCat" class="form-select form-select-sm" style="width:230px">
                                <option value="temuan">Kategori: Temuan</option>
                                <option value="telat">Kategori: Telat</option>
                                <option value="izin">Kategori: Izin 3 Jam</option>
                                <option value="cuti">Kategori: Cuti / Sakit / Izin</option>
                                <option value="telat_tanpa_pulang">Kategori: Telat tanpa absen pulang</option>
                                <option value="semua">Kategori: Semua data</option>
                            </select>
                            <select id="aTemuan" class="form-select form-select-sm" style="width:260px">
                                <option value="semua">Jenis temuan: Semua</option>
                                <option value="duplikat">Data ganda</option>
                                <option value="tanpa_pulang">Tidak absen pulang</option>
                                <option value="telat_belum_tercatat">Telat belum tercatat</option>
                                <option value="kombinasi">Tanpa pulang + telat belum tercatat</option>
                            </select>
                            <input type="text" id="aSearch" class="form-control form-control-sm"
                                placeholder="Cari nama, jabatan, divisi..." style="width:240px">
                            <span class="sub" id="auditCount"></span>
                        </div>
                        <div id="auditBody"></div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabPrediction">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="pred">
                            <div class="l">Bulan Depan</div>
                            <div class="v" id="pMonth">-</div>
                            <div class="sub" id="pMonthC">-</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="pred">
                            <div class="l">Kuartal Depan</div>
                            <div class="v" id="pQuarter">-</div>
                            <div class="sub" id="pQuarterC">-</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="pred">
                            <div class="l">Tahun Depan</div>
                            <div class="v" id="pYear">-</div>
                            <div class="sub" id="pYearC">-</div>
                        </div>
                    </div>
                </div>
                <div class="card card-shell">
                    <div class="card-body">
                        <div class="chart-title"><i class="fa-solid fa-flag-checkered"></i>Milestone Target <span
                                class="sub ms-2" id="pHistory"></span></div>
                        <div id="milestones"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed top-0 end-0 p-3" id="toasts" style="z-index:2000"></div>

    <div class="modal fade" id="modalHoliday" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Tambah Hari Libur</h5><button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formHoliday">
                        @csrf
                        <div class="mb-3"><label class="form-label">Nama Hari Libur *</label><input type="text"
                                name="nama" class="form-control" required autocomplete="off"></div>
                        <div class="mb-3"><label class="form-label">Tanggal *</label><input type="date"
                                name="tanggal" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Tipe</label>
                            <select name="type" class="form-select">
                                <option value="nasional">Nasional</option>
                                <option value="cuti_bersama">Cuti Bersama</option>
                                <option value="khusus">Khusus</option>
                            </select>
                        </div>
                        <div class="text-end"><button type="button" class="btn btn-soft"
                                data-bs-dismiss="modal">Batal</button> <button type="submit" class="btn btn-pri"
                                id="btnSaveHoliday"><i class="fa-solid fa-save me-1"></i>Simpan</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalNotif" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold"><i class="fa-regular fa-bell me-2"></i>Buat Notifikasi Hari Libur
                    </h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formNotif">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Tipe Notifikasi</label><select
                                name="tipe_notifikasi" id="nTipe" class="form-select" required>
                                <option value="Libur" selected>Libur</option>
                            </select></div>
                        <div class="mb-3"><label class="form-label">Isi Notifikasi</label>
                            <textarea name="isi_notifikasi" id="nIsi" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-6"><label class="form-label">Tanggal Mulai</label><input type="date"
                                    name="tanggal_awal" id="nAwal" class="form-control" required></div>
                            <div class="col-6"><label class="form-label">Tanggal Selesai</label><input type="date"
                                    name="tanggal_akhir" id="nAkhir" class="form-control" required></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-soft"
                            data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-pri"
                            id="btnSaveNotif"><i class="fa-solid fa-paper-plane me-1"></i>Kirim Notifikasi</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalLeave" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fs-6 fw-bold mb-0">Rekap Cuti / Sakit / Izin per Orang</h5>
                        <div class="sub" id="leavePeriod">-</div>
                    </div><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" id="leaveSearch" class="form-control form-control-sm mb-3"
                        placeholder="Cari nama atau divisi..." style="max-width:280px">
                    <div class="table-responsive">
                        <table class="table table-hover rec-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Karyawan</th>
                                    <th>Divisi</th>
                                    <th class="text-center">Cuti</th>
                                    <th class="text-center">Cuti Lainnya</th>
                                    <th class="text-center">Sakit</th>
                                    <th class="text-center">Izin</th>
                                    <th class="text-center">Izin 3 Jam</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Menunggu</th>
                                </tr>
                            </thead>
                            <tbody id="leaveBody"></tbody>
                        </table>
                    </div>
                    <div class="sub mt-2">Klik baris untuk melihat rincian. Cuti Lainnya = Berduka, Menikah, Hamil &
                        Melahirkan. Cuti, sakit, dan izin dihitung per hari kerja, izin 3 jam per pengajuan. Menunggu =
                        belum disetujui manager dan tidak masuk total.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDaily" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fs-6 fw-bold mb-0" id="dTitle">-</h5>
                        <div class="sub" id="dSub">-</div>
                    </div><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 d-none" id="dAlert"></div>
                    <div class="row g-2 mb-3" id="dStats"></div>
                    <div id="dTable"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="guideModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold"><i class="fa-solid fa-book-open me-2"></i>Panduan Attendance
                        Intelligence</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="accordion" id="guideAcc">
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button" data-bs-toggle="collapse"
                                    data-bs-target="#g1">Mengatur filter</button></h2>
                            <div id="g1" class="accordion-collapse collapse show" data-bs-parent="#guideAcc">
                                <div class="accordion-body small">
                                    Pilih tahun, bulan, divisi, lalu klik <strong>Terapkan</strong>. Pilih
                                    <strong>Triwulan</strong> untuk 3 bulan sekaligus (menggantikan bulan). Kosongkan bulan
                                    untuk setahun penuh. Pilih <strong>Karyawan</strong> untuk melihat satu orang saja.
                                    <strong>Reset</strong> mengembalikan ke bulan berjalan.
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed"
                                    data-bs-toggle="collapse" data-bs-target="#g2">Tab Rekap Absensi</button></h2>
                            <div id="g2" class="accordion-collapse collapse" data-bs-parent="#guideAcc">
                                <div class="accordion-body small">
                                    <ul class="mb-0">
                                        <li><strong>Per Tanggal</strong> (default bulan): satu tabel berisi semua
                                            karyawan, dikelompokkan per tanggal, lengkap dengan jam masuk, jam pulang,
                                            keterangan, keterlambatan, izin, dan status. Untuk status Tanpa Keterangan,
                                            kolom <strong>Penjelasan Sistem</strong> menjelaskan kenapa sistem menandainya
                                            begitu.</li>
                                        <li><strong>Per karyawan</strong>: tabel tanggal seperti hasil export per karyawan
                                            di Rekapitulasi Absensi.</li>
                                        <li><strong>Matriks</strong> bulan: karyawan x tanggal seperti export per bulan.
                                            Angka merah = menit telat, tanda ! = tidak absen pulang.</li>
                                        <li><strong>Matriks</strong> tahun dan triwulan: karyawan x bulan seperti export per
                                            tahun.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed"
                                    data-bs-toggle="collapse" data-bs-target="#g3">Tab Audit</button></h2>
                            <div id="g3" class="accordion-collapse collapse" data-bs-parent="#guideAcc">
                                <div class="accordion-body small">
                                    <ul class="mb-0">
                                        <li><strong>Data ganda</strong>: lebih dari satu absen pada tanggal yang sama.</li>
                                        <li><strong>Tidak absen pulang</strong>: ada absen masuk tetapi jam pulang kosong
                                            (hari berjalan tidak dihitung).</li>
                                        <li><strong>Telat belum tercatat</strong>: jam masuk melewati batas (toleransi
                                            08:00:59) tetapi tidak tercatat terlambat dan tidak ada klaim yang disetujui.
                                        </li>
                                        <li>Ubah <strong>Kategori</strong> untuk melihat detail: telat, izin 3 jam,
                                            cuti/sakit/izin, atau telat tanpa absen pulang.</li>
                                        <li>Klik <strong>Edit</strong> pada baris untuk memperbaiki data absen.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed"
                                    data-bs-toggle="collapse" data-bs-target="#g4">Arti status</button></h2>
                            <div id="g4" class="accordion-collapse collapse" data-bs-parent="#guideAcc">
                                <div class="accordion-body small">
                                    <ul class="mb-0">
                                        <li><strong>Hadir</strong>: absen masuk tepat waktu.</li>
                                        <li><strong>Telat</strong>: tercatat terlambat. Termasuk "Telat (izin 3 Jam)" bila
                                            melewati batas izin.</li>
                                        <li><strong>Izin 3 Jam</strong>: izin disetujui (status 2) dan masuk dalam batas
                                            izin.</li>
                                        <li><strong>Cuti</strong>: cuti tahunan yang disetujui.
                                            <strong>Cuti Lainnya</strong>: Berduka, Menikah, dan Hamil & Melahirkan.
                                            <strong>Sakit</strong> dan <strong>Izin</strong> (pengajuan jenis Izin, berbeda
                                            dengan Izin 3 Jam) masing-masing punya kolom sendiri.</li>
                                        <li><strong>SPJ</strong>: perjalanan dinas disetujui.
                                            <strong>Menunggu</strong>: belum disetujui manager.</li>
                                        <li><strong>Tanpa Keterangan</strong>: hari kerja tanpa absen dan tanpa pengajuan
                                            sah. Alasannya dijelaskan di kolom Penjelasan Sistem.</li>
                                        <li>Sabtu dan Minggu libur, kecuali Technical Support (masuk Sabtu) dan Office Boy
                                            (shift akhir pekan). Hari libur nasional diambil dari kalender yang diisi HRD.
                                            Jika karyawan tetap masuk di hari libur, kehadirannya tetap dihitung.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed"
                                    data-bs-toggle="collapse" data-bs-target="#g5">Laporan error atau permintaan
                                    perubahan</button></h2>
                            <div id="g5" class="accordion-collapse collapse" data-bs-parent="#guideAcc">
                                <div class="accordion-body small">
                                    Hubungi Tim ITSM dengan menyebutkan filter yang dipakai, apa yang terjadi, dan hasil
                                    yang diharapkan.
                                    <div class="mt-2"><a href="{{ route('tickets.index') }}" target="_blank"
                                            class="btn btn-danger btn-sm"><i class="fa-solid fa-ticket me-1"></i>Hubungi
                                            Tim ITSM</a></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-soft btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const R = {
            analytics: "{{ route('HR.absensi.analytics') }}",
            records: "{{ route('HR.absensi.records') }}",
            audit: "{{ route('HR.absensi.audit') }}",
            calendar: "{{ route('HR.absensi.calendar') }}",
            daily: "{{ route('HR.absensi.daily-details') }}",
            exportUrl: "{{ route('HR.absensi.export') }}",
            notif: "{{ route('notif.store') }}",
            holiday: "{{ route('storeHariLibur') }}",
            editBase: "{{ url('/absensi') }}"
        };

        const ST = {
            hadir: {
                l: 'Hadir',
                c: '#059669',
                b: '#d1fae5'
            },
            telat: {
                l: 'Telat',
                c: '#dc2626',
                b: '#fee2e2'
            },
            izin: {
                l: 'Izin 3 Jam',
                c: '#0d9488',
                b: '#ccfbf1'
            },
            cuti: {
                l: 'Cuti',
                c: '#0284c7',
                b: '#e0f2fe'
            },
            cuti_lainnya: {
                l: 'Cuti Lainnya',
                c: '#0891b2',
                b: '#cffafe'
            },
            sakit: {
                l: 'Sakit',
                c: '#7c3aed',
                b: '#ede9fe'
            },
            izin_cuti: {
                l: 'Izin',
                c: '#a16207',
                b: '#fef9c3'
            },
            spj: {
                l: 'SPJ',
                c: '#4f46e5',
                b: '#e0e7ff'
            },
            pending: {
                l: 'Menunggu',
                c: '#ea580c',
                b: '#ffedd5'
            },
            tidak_hadir: {
                l: 'Tanpa Keterangan',
                c: '#374151',
                b: '#e5e7eb'
            },
            tanpa_pulang: {
                l: 'Tanpa Absen Pulang',
                c: '#b45309',
                b: '#fef3c7'
            },
            belum_tercatat: {
                l: 'Telat Belum Tercatat',
                c: '#be185d',
                b: '#fce7f3'
            },
            duplikat: {
                l: 'Data Ganda',
                c: '#9333ea',
                b: '#f3e8ff'
            }
        };
        const CODE = {
            H: 'hadir',
            L: 'telat',
            C: 'cuti',
            O: 'cuti_lainnya',
            S: 'sakit',
            Z: 'izin_cuti',
            I: 'izin',
            J: 'spj',
            P: 'pending',
            T: 'tidak_hadir'
        };
        const CAL_CATS = ['telat', 'cuti', 'cuti_lainnya', 'sakit', 'izin_cuti', 'izin', 'spj', 'pending',
            'tidak_hadir', 'tanpa_pulang'
        ];
        const ISSUE_KEY = {
            duplikat: 'duplikat',
            tanpa_pulang: 'tanpa_pulang',
            telat_belum_tercatat: 'belum_tercatat'
        };
        const DAY_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const chartFont = {
            family: "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto",
            size: 11
        };
        const gridColor = 'rgba(0,0,0,0.05)';
        const CAT = {
            all: () => true,
            telat: r => r.status === 'telat' || r.late_unflagged,
            izin: r => r.has_izin,
            cuti: r => r.status === 'cuti',
            cuti_lainnya: r => r.status === 'cuti_lainnya',
            sakit: r => r.status === 'sakit',
            izin_cuti: r => r.status === 'izin_cuti',
            spj: r => r.status === 'spj',
            tanpa_pulang: r => r.no_checkout,
            tidak_hadir: r => r.status === 'tidak_hadir'
        };

        let viewMode = 'list';
        let rec = null;
        let auditData = null;
        let leaveRecapData = [];
        let filtersLoaded = false;
        let calMonth = null;
        let calYear = null;
        let datesLimit = 200;
        let dailyRows = [];
        let dailyFilter = 'all';
        const charts = {
            dist: null,
            div: null
        };
        const dirty = {
            calendar: true,
            audit: true
        };

        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const chip = (k, label) => {
            const m = ST[k] || ST.hadir;
            return `<span class="chip" style="background:${m.b};color:${m.c}">${esc(label || m.l)}</span>`;
        };
        const fmtDate = (s, o) => new Date(s + 'T00:00:00').toLocaleDateString('id-ID', o);
        const skeleton = n => Array.from({
            length: n
        }, () => '<span class="skel" style="height:44px;margin-bottom:10px"></span>').join('');
        const emptyState = (icon, text) => `<div class="empty"><i class="fa-solid ${icon}"></i>${esc(text)}</div>`;
        const avatar = foto => foto ? `<span class="avatar"><img src="/storage/${esc(foto)}" alt=""></span>` :
            '<span class="avatar"><i class="fa-solid fa-user"></i></span>';

        function toast(msg, type) {
            const el = $(
                `<div class="toast align-items-center text-bg-${type || 'dark'} border-0"><div class="d-flex"><div class="toast-body">${esc(msg)}</div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div>`
            );
            $('#toasts').append(el);
            const t = new bootstrap.Toast(el[0], {
                delay: 3500
            });
            t.show();
            el.on('hidden.bs.toast', () => el.remove());
        }

        function params(extra) {
            return Object.assign({
                month: $('#fBulan').val(),
                year: $('#fTahun').val(),
                quarter: $('#fTriwulan').val(),
                divisi: $('#fDivisi').val() || 'all',
                id_karyawan: $('#fKaryawan').val()
            }, extra || {});
        }

        function periodType() {
            if ($('#fTriwulan').val()) return 'quarter';
            if ($('#fBulan').val()) return 'month';
            if ($('#fTahun').val()) return 'year';
            return 'month';
        }

        function calendarTarget() {
            const now = new Date();
            const y = $('#fTahun').val() ? parseInt($('#fTahun').val()) : now.getFullYear();
            let m;
            if ($('#fTriwulan').val()) m = (parseInt($('#fTriwulan').val()) - 1) * 3 + 1;
            else if ($('#fBulan').val()) m = parseInt($('#fBulan').val());
            else if ($('#fTahun').val() && !$('#fBulan').val()) m = y === now.getFullYear() ? now.getMonth() + 1 : 1;
            else m = now.getMonth() + 1;
            return [m, y];
        }

        function initFilters() {
            const now = new Date();
            $('#fBulan').append('<option value="">Semua</option>');
            for (let i = 1; i <= 12; i++) {
                $('#fBulan').append(
                    `<option value="${i}">${new Date(2000, i - 1).toLocaleString('id-ID', { month: 'long' })}</option>`);
            }
            $('#fTahun').append('<option value="">Semua</option>');
            for (let y = 2023; y <= now.getFullYear() + 1; y++) $('#fTahun').append(`<option value="${y}">${y}</option>`);
            $('#fTriwulan').append('<option value="">Tidak dipakai</option>');
            for (let q = 1; q <= 4; q++) $('#fTriwulan').append(`<option value="${q}">Triwulan ${q}</option>`);
            setDefaultFilters();
        }

        function setDefaultFilters() {
            $('#fBulan').val(String(new Date().getMonth() + 1)).prop('disabled', false);
            $('#fTahun').val(String(new Date().getFullYear()));
            $('#fTriwulan').val('');
            $('#fDivisi').val('all');
            $('#fKaryawan').val('');
        }

        function populateFilters(f) {
            if (filtersLoaded || !f) return;
            filtersLoaded = true;
            (f.divisions || []).forEach(d => $('#fDivisi').append(`<option value="${esc(d)}">${esc(d)}</option>`));
            (f.employees || []).forEach(e => $('#fKaryawan').append(`<option value="${e.id}">${esc(e.nama)}</option>`));
        }

        function activeTab() {
            return $('#mainTabs .nav-link.active').data('bs-target');
        }

        function refreshActiveTab() {
            const t = activeTab();
            if (t === '#tabCalendar' && dirty.calendar) loadCalendar();
            if (t === '#tabAudit' && dirty.audit) loadAudit();
        }

        function applyFilter() {
            dirty.calendar = true;
            dirty.audit = true;
            calMonth = null;
            syncViewToggle();
            loadAnalytics();
            loadRecords();
            refreshActiveTab();
        }

        function syncViewToggle() {
            const hasEmp = !!$('#fKaryawan').val();
            const monthly = periodType() === 'month';
            $('#vList').text(hasEmp ? 'Rincian Karyawan' : 'Per Tanggal');
            $('#vMatrix').text(monthly ? 'Matriks Harian' : 'Matriks Bulanan');
            if (!monthly && !hasEmp) {
                viewMode = 'matrix';
                $('#vList').prop('disabled', true);
            } else {
                $('#vList').prop('disabled', false);
            }
            $('#vList').toggleClass('active', viewMode === 'list');
            $('#vMatrix').toggleClass('active', viewMode === 'matrix');
            $('#recCat').prop('disabled', viewMode === 'matrix');
        }

        function loadAnalytics() {
            ['#mLate', '#mLeave', '#mRate', '#mNoOut'].forEach(id => $(id).html(
                '<span class="skel" style="width:70px;height:24px;display:inline-block"></span>'));
            return $.get(R.analytics, params(), function(res) {
                if (!res.success) {
                    toast(res.message, 'danger');
                    return;
                }
                populateFilters(res.filters);
                $('#periodLabel').text(res.period.display);
                $('#leavePeriod').text(res.period.display);
                renderSummary(res.summary);
                renderCharts(res.charts);
                renderOpportunities(res.opportunities);
                renderPredictions(res.predictions);
            }).fail(() => toast('Gagal memuat data analytics', 'danger'));
        }

        function renderSummary(s) {
            $('#mLate').text(s.total_late_minutes + ' menit');
            $('#mLateSub').text(`${s.telat} kali · rata-rata ${s.avg_late_minutes} menit`);
            $('#mLeave').text(s.total_cuti_sakit_izin + ' orang');
            $('#mRate').text(s.attendance_rate + '%');
            $('#mRateSub').text(`Tanpa keterangan: ${s.tidak_hadir} · Menunggu: ${s.pending}`);
            $('#mNoOut').text(s.no_checkout + ' hari');
            $('#mNoOutSub').text(`Total temuan audit: ${s.audit_total}`);
            leaveRecapData = s.leave_recap || [];
            $('#leaveSearch').val('');
            renderLeaveRecap('');
        }

        function renderLeaveRecap(keyword) {
            const body = $('#leaveBody').empty();
            const kw = (keyword || '').toLowerCase();
            const data = leaveRecapData.filter(r => !kw || (r.nama || '').toLowerCase().includes(kw) || (r.divisi || '')
                .toLowerCase().includes(kw));
            if (!data.length) {
                body.html('<tr><td colspan="9" class="text-center py-4 sub">Tidak ada data pada periode ini.</td></tr>');
                return;
            }
            const cell = (v, k) => `<td class="text-center">${v > 0 ? chip(k, v) : '<span class="sub">-</span>'}</td>`;
            data.forEach((r, idx) => {
                const detail = (r.details || []).map(d =>
                    `<tr><td style="width:170px;white-space:nowrap">${fmtDate(d.tanggal, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })}</td><td style="width:280px">${chip(d.key, d.jenis)}</td><td class="text-muted">${esc(d.alasan)}</td></tr>`
                ).join('');
                body.append(
                    `
                    <tr class="lv-main" data-idx="${idx}" style="cursor:pointer">
                        <td><div class="d-flex align-items-center gap-2">${avatar(r.foto)}<div><div class="fw-semibold">${esc(r.nama)}</div><div class="sub">${esc(r.jabatan || '-')}</div></div></div></td>
                        <td>${esc(r.divisi || '-')}</td>
                        ${cell(r.cuti, 'cuti')}${cell(r.cuti_lainnya, 'cuti_lainnya')}${cell(r.sakit, 'sakit')}${cell(r.izin_cuti, 'izin_cuti')}${cell(r.izin, 'izin')}
                        <td class="text-center fw-bold">${r.total}</td>${cell(r.pending, 'pending')}
                    </tr>
                    <tr class="lv-detail d-none" data-idx="${idx}"><td colspan="9" style="background:var(--g50)"><table class="table table-sm mb-0"><tbody>${detail}</tbody></table></td></tr>`
                );
            });
            body.find('.lv-main').on('click', function() {
                body.find(`.lv-detail[data-idx="${$(this).data('idx')}"]`).toggleClass('d-none');
            });
        }

        function renderCharts(c) {
            [charts.dist, charts.div].forEach(x => x && x.destroy());

            const list = $('#lateDivisionList').empty();
            if (!c.late_division.length) list.html(emptyState('fa-ranking-star', 'Belum ada data kehadiran'));
            c.late_division.forEach((d, i) => {
                list.append(`
                    <div class="div-item">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center gap-2"><span class="chip" style="background:${i === 0 && d.late_count > 0 ? '#dc2626' : '#f3f4f6'};color:${i === 0 && d.late_count > 0 ? '#fff' : '#4b5563'}">${i + 1}</span><span class="fw-semibold" style="font-size:.85rem">${esc(d.divisi)}</span></div>
                            <span class="fw-bold" style="color:var(--danger)">${d.late_percentage}%</span>
                        </div>
                        <div class="progress mb-2"><div class="progress-bar" style="width:${Math.min(d.late_percentage, 100)}%;background:var(--danger)"></div></div>
                        <div class="d-flex justify-content-between sub"><span>Rata-rata ${d.avg_late_minutes} menit per keterlambatan</span><span>${d.late_count} terlambat dari ${d.attended} kehadiran</span></div>
                    </div>`);
            });

            const dist = c.distribution.items;
            charts.dist = new Chart(document.getElementById('distChart'), {
                type: 'bar',
                data: {
                    labels: dist.map(i => i.label),
                    datasets: [{
                        data: dist.map(i => i.percentage),
                        backgroundColor: dist.map(i => ST[i.key].c),
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => `${ctx.parsed.x}% (${dist[ctx.dataIndex].count} hari kerja)`
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                font: chartFont,
                                callback: v => v + '%'
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: chartFont
                            }
                        }
                    }
                }
            });

            const da = c.division_attendance;
            const ds = (label, key, color) => ({
                label,
                data: da.map(d => d[key]),
                backgroundColor: color,
                borderRadius: 4
            });
            charts.div = new Chart(document.getElementById('divChart'), {
                type: 'bar',
                data: {
                    labels: da.map(d => d.divisi),
                    datasets: [ds('Hadir', 'hadir', '#059669'), ds('Terlambat', 'terlambat', '#dc2626'), ds(
                        'Izin 3 Jam', 'izin', '#0d9488'), ds('Cuti', 'cuti', '#0284c7'), ds('Cuti Lainnya',
                        'cuti_lainnya', '#0891b2'), ds('Sakit', 'sakit', '#7c3aed'), ds('Izin', 'izin_cuti',
                        '#a16207')]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: chartFont,
                                usePointStyle: true,
                                padding: 14
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => `${ctx.dataset.label}: ${ctx.parsed.y}%`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                font: chartFont,
                                callback: v => v + '%'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: chartFont
                            }
                        }
                    }
                }
            });

            renderNotification(c.late_notification);
        }

        function renderNotification(n) {
            const map = {
                danger: 'Peringatan Berat',
                warning: 'Teguran',
                safe: 'Aman',
                none: 'Tidak ada data'
            };
            $('#notifyBadge').attr('class', 'risk risk-' + n.status).text(map[n.status] || map.none);
            const divs = n.divisions || [];
            const berat = divs.filter(d => d.status === 'danger').length;
            const teguran = divs.filter(d => d.status === 'warning').length;
            $('#notifyText').text(n.total_late > 0 ? `${berat} divisi peringatan berat · ${teguran} divisi teguran` :
                'Tidak ada keterlambatan pada periode ini');

            const list = $('#notifyList').empty();
            if (!divs.length) {
                list.html(emptyState('fa-circle-check', 'Belum ada divisi dengan keterlambatan di atas 50%'));
                return;
            }
            divs.forEach(d => {
                const danger = d.status === 'danger';
                const color = danger ? 'var(--danger)' : 'var(--warning)';
                list.append(`
                    <div class="d-flex gap-3 align-items-start mb-2 p-3" style="border:1px solid var(--g200);border-left:4px solid ${color};border-radius:6px">
                        <i class="fa-solid ${danger ? 'fa-triangle-exclamation' : 'fa-bell'}" style="color:${color};margin-top:3px"></i>
                        <div>
                            <div style="font-size:.82rem;font-weight:600">Divisi ${esc(d.divisi)} melewati batas ${danger ? 70 : 50}% keterlambatan, mohon memberikan ${danger ? 'Peringatan Berat' : 'Teguran Peringatan'}.</div>
                            <div class="sub">Rata-rata keterlambatan harian ${d.percentage}% (${d.late_count} kali terlambat).</div>
                        </div>
                    </div>`);
            });
        }

        function renderOpportunities(opp) {
            const box = $('#oppList').empty();
            if (!opp || !opp.length) {
                box.html(emptyState('fa-lightbulb', 'Tidak ada rekomendasi. Semua metrik dalam kondisi baik.'));
                return;
            }
            const prio = {
                high: 'Tinggi',
                medium: 'Sedang',
                low: 'Rendah'
            };
            opp.forEach(o => box.append(`
                <div class="opp ${esc(o.priority)}">
                    <div class="d-flex justify-content-between align-items-start"><div class="opp-t">${esc(o.title)}</div><span class="risk risk-${esc(o.priority)}">${prio[o.priority] || esc(o.priority)}</span></div>
                    <div class="opp-d">${esc(o.description)}</div>
                    <div class="opp-m"><span><i class="fa-solid fa-chart-line me-1"></i>${esc(o.impact)}</span><span><i class="fa-solid fa-clock me-1"></i>${esc(o.timeline)}</span><span><i class="fa-solid fa-gauge-high me-1"></i>Usaha ${esc(o.effort)}</span></div>
                </div>`));
        }

        function renderPredictions(p) {
            const set = (id, o) => {
                $('#' + id).text(o.estimated_rate === null ? '-' : o.estimated_rate + '%');
                $('#' + id + 'C').text('Keyakinan: ' + o.confidence);
            };
            set('pMonth', p.projections.next_month);
            set('pQuarter', p.projections.next_quarter);
            set('pYear', p.projections.next_year);
            $('#pHistory').text(p.history.length ? 'Berdasarkan tren: ' + p.history.map(h => h + '%').join(' → ') : '');

            const box = $('#milestones').empty();
            if (!p.milestones.length) {
                box.html(emptyState('fa-flag', 'Target kehadiran sudah tercapai'));
                return;
            }
            p.milestones.forEach(m => box.append(`
                <div class="ms">
                    <div class="d-flex justify-content-between align-items-center"><strong><i class="fa-solid fa-bullseye me-2" style="color:var(--pri)"></i>Target ${m.target}%</strong><span class="chip" style="background:var(--pri-light);color:var(--pri)">${esc(m.timeline)}</span></div>
                    <div class="sub mt-1">${m.actions.map(esc).join(' • ')}</div>
                </div>`));
        }

        function loadRecords() {
            $('#recordsBody').html(skeleton(6));
            return $.get(R.records, params({
                view: viewMode
            }), function(res) {
                if (!res.success) {
                    toast(res.message, 'danger');
                    return;
                }
                rec = res;
                $('#periodLabel').text(res.period.display);
                renderRecords();
            }).fail(() => toast('Gagal memuat rekap absensi', 'danger'));
        }

        function filterRows(rows) {
            const cat = $('#recCat').val();
            const q = $('#recSearch').val().toLowerCase();
            return rows.filter(r => CAT[cat](r) && (!q || `${r.nama} ${r.divisi} ${r.jabatan}`.toLowerCase().includes(q)));
        }

        function recHead(first) {
            return `<thead><tr><th>${first}</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Keterangan Masuk</th><th>Keterangan Pulang</th><th>Waktu Keterlambatan</th><th>Izin 3 Jam</th><th>Penjelasan Sistem</th><th>Status</th></tr></thead>`;
        }

        function recordRow(r, withName) {
            const izin = r.izin ?
                `${esc(r.izin.jam_mulai.slice(0, 5))} - ${esc((r.izin.jam_selesai || '').slice(0, 5))}` : '-';
            const late = r.waktu_keterlambatan && r.waktu_keterlambatan !== '00:00:00' ? r.waktu_keterlambatan : '-';
            const first = withName ?
                `<td><a href="#" class="emp-link" data-id="${r.id}"><strong>${esc(r.nama)}</strong></a><div class="sub">${esc(r.jabatan || '-')} · ${esc(r.divisi)}</div></td>` :
                `<td>${fmtDate(r.tanggal, { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' })}</td>`;
            const why = r.status === 'tidak_hadir' ?
                `<span style="color:var(--g700)">${esc(r.penjelasan || '-')}</span>` :
                '<span class="sub">-</span>';
            return `<tr class="${r.issues.length ? 'row-warn' : ''}">${first}<td>${esc(r.jam_masuk || '-')}</td><td>${esc(r.jam_keluar || '-')}</td><td>${esc(r.keterangan || '-')}</td><td>${esc(r.keterangan_pulang || '-')}</td><td>${esc(late)}</td><td>${izin}</td><td style="min-width:240px;white-space:normal">${why}</td><td>${r.konteks.map(k => chip(k.k, k.l)).join(' ')}</td></tr>`;
        }

        function rowsTable(rows, withName) {
            return `<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0 rec-table">${recHead(withName ? 'Karyawan' : 'Tanggal')}<tbody>${rows.map(r => recordRow(r, withName)).join('')}</tbody></table></div>`;
        }

        function renderRecords() {
            if (!rec) return;
            datesLimit = 200;
            if (rec.mode === 'dates') renderDates();
            else if (rec.mode === 'employee') renderEmployee();
            else if (rec.mode === 'matrix_daily') renderMatrixDaily();
            else renderMatrixMonthly();
        }

        function renderDates() {
            const groups = rec.dates.map(d => ({
                d,
                rows: filterRows(d.rows)
            })).filter(x => x.rows.length);
            const box = $('#recordsBody').empty();
            if (!groups.length) {
                box.html(emptyState('fa-inbox', 'Tidak ada data pada periode atau filter ini.'));
                return;
            }
            let total = 0;
            groups.forEach(g => total += g.rows.length);
            let shown = 0;
            let body = '';
            for (const g of groups) {
                if (shown >= datesLimit) break;
                const take = g.rows.slice(0, datesLimit - shown);
                const counts = {};
                g.rows.forEach(r => counts[r.status] = (counts[r.status] || 0) + 1);
                const chips = Object.keys(counts).map(k => chip(k, `${ST[k].l} ${counts[k]}`)).join(' ');
                const label = fmtDate(g.d.date, {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });
                const hol = g.d.holiday ?
                    ` <span class="chip" style="background:#fef3c7;color:#92400e">${esc(g.d.holiday)}</span>` : '';
                body +=
                    `<tr class="date-row"><td colspan="9"><div class="d-flex justify-content-between flex-wrap gap-2"><span><strong>${label}</strong>${hol}</span><span class="d-flex flex-wrap gap-1">${chips}</span></div></td></tr>`;
                body += take.map(r => recordRow(r, true)).join('');
                shown += take.length;
            }
            const more = total > shown ?
                `<div class="text-center mt-3"><button class="btn btn-soft btn-sm" id="btnMoreRows">Tampilkan lebih banyak (${total - shown} baris lagi)</button></div>` :
                '';
            box.html(
                `<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0 rec-table">${recHead('Karyawan')}<tbody>${body}</tbody></table></div>${more}`
            );
        }

        function renderEmployee() {
            const e = rec.employee || {};
            const s = rec.summary;
            const rows = filterRows(rec.items.map(r => r));
            const chips = [
                ['hadir', s.hadir],
                ['telat', s.telat],
                ['izin', s.izin],
                ['cuti', s.cuti],
                ['cuti_lainnya', s.cuti_lainnya],
                ['sakit', s.sakit],
                ['izin_cuti', s.izin_cuti],
                ['spj', s.spj],
                ['tidak_hadir', s.tidak_hadir],
                ['tanpa_pulang', s.tanpa_pulang]
            ].filter(c => c[1] > 0).map(c => chip(c[0], `${ST[c[0]].l} ${c[1]}`)).join(' ');
            const body = rows.length ? rowsTable(rows, false) : emptyState('fa-inbox',
                'Tidak ada data pada periode atau filter ini.');
            $('#recordsBody').html(`
                <div class="d-flex align-items-center gap-3 mb-3">${avatar(e.foto)}<div class="flex-grow-1"><div class="fw-bold">${esc(e.nama || '-')}</div><div class="sub">${esc(e.jabatan || '-')} · ${esc(e.divisi || '-')}</div></div><div class="text-end"><div class="sub">Total keterlambatan</div><div class="fw-bold" style="color:var(--danger)">${esc(s.total_keterlambatan)}</div></div></div>
                <div class="d-flex flex-wrap gap-1 mb-3">${chips}</div>${body}`);
        }

        function matrixFilter(rows) {
            const q = $('#recSearch').val().toLowerCase();
            return rows.filter(r => !q || `${r.nama} ${r.divisi} ${r.jabatan}`.toLowerCase().includes(q));
        }

        function nameCell(r) {
            return `<td class="sticky-col"><a href="#" class="emp-link" data-id="${r.id}"><strong>${esc(r.nama)}</strong></a><div class="sub">${esc(r.jabatan)} · ${esc(r.divisi)}</div></td>`;
        }

        function renderMatrixDaily() {
            const head = rec.days.map(d =>
                `<th class="${d.holiday ? 'hol' : d.weekend ? 'wk' : ''}">${d.day}<small>${DAY_NAMES[new Date(d.date + 'T00:00:00').getDay()].charAt(0)}</small></th>`
            ).join('');
            const tot = ['H', 'L', 'C', 'O', 'S', 'Z', 'I', 'J', 'P', 'T', '!'].map(t => `<th>${t}</th>`).join('');
            const rows = matrixFilter(rec.rows).map(r => {
                const cells = r.cells.map((c, i) => {
                    const k = CODE[c.code];
                    if (k)
                        return `<td class="mc" style="background:${ST[k].b};color:${ST[k].c}" title="${esc(c.tip)}">${esc(c.text)}${c.nc ? '<sup>!</sup>' : ''}</td>`;
                    if (c.code === 'B') return '<td class="mc mc-hol" title="Libur">B</td>';
                    if (c.code === 'X') return '<td class="mc mc-wk">•</td>';
                    if (c.code === '-') return '<td class="mc" style="color:var(--g400)">-</td>';
                    return '<td></td>';
                }).join('');
                const t = r.totals;
                const totals = [t.hadir, t.telat, t.cuti, t.cuti_lainnya, t.sakit, t.izin_cuti, t.izin, t.spj, t
                    .pending, t.tidak_hadir, t.tanpa_pulang
                ].map(v => `<td class="fw-bold">${v}</td>`).join('');
                return `<tr>${nameCell(r)}${cells}${totals}</tr>`;
            }).join('');
            const legend = [
                ['hadir', '✓ Hadir tepat waktu'],
                ['telat', 'Angka = menit telat'],
                ['cuti', 'C Cuti'],
                ['cuti_lainnya', 'O Cuti lainnya'],
                ['sakit', 'S Sakit'],
                ['izin_cuti', 'Z Izin'],
                ['izin', 'I Izin 3 jam'],
                ['spj', 'J SPJ'],
                ['pending', 'P Menunggu'],
                ['tidak_hadir', 'T Tanpa keterangan']
            ].map(l => chip(l[0], l[1])).join(' ');
            $('#recordsBody').html(rows ?
                `<div class="matrix-wrap"><table class="matrix"><thead><tr><th class="sticky-col">Karyawan</th>${head}${tot}</tr></thead><tbody>${rows}</tbody></table></div><div class="d-flex flex-wrap gap-1 mt-3">${legend}${chip('tanpa_pulang', '! Tanpa absen pulang')}<span class="chip" style="background:#fef3c7;color:#b45309">B Libur</span></div>` :
                emptyState('fa-inbox', 'Tidak ada data.'));
        }

        function renderMatrixMonthly() {
            const head = rec.months.map(m => `<th>${esc(m.label)}</th>`).join('');
            const rows = matrixFilter(rec.rows).map(r => {
                const cells = r.cells.map(c =>
                    `<td class="month-cell ${c.state}">${esc(c.text)}${c.count > 0 ? `<div class="sub" style="color:inherit;opacity:.8">${c.count} kali</div>` : ''}</td>`
                ).join('');
                return `<tr>${nameCell(r)}${cells}<td class="fw-bold">${r.totals.late_count} kali<div class="sub">${r.totals.late_minutes} menit</div></td></tr>`;
            }).join('');
            $('#recordsBody').html(rows ?
                `<div class="matrix-wrap"><table class="matrix"><thead><tr><th class="sticky-col">Karyawan</th>${head}<th>Total Telat</th></tr></thead><tbody>${rows}</tbody></table></div>` :
                emptyState('fa-inbox', 'Tidak ada data.'));
        }

        function loadAudit() {
            dirty.audit = false;
            $('#auditBody').html(skeleton(6));
            return $.get(R.audit, params({
                kategori: $('#aCat').val(),
                temuan: $('#aTemuan').val()
            }), function(res) {
                if (!res.success) {
                    toast(res.message, 'danger');
                    return;
                }
                auditData = res;
                renderAuditSummary(res.summary);
                renderAudit();
            }).fail(() => toast('Gagal memuat audit', 'danger'));
        }

        function renderAuditSummary(s) {
            const items = [
                ['Total temuan', s.total_temuan, 'temuan', 'semua'],
                ['Data ganda', s.duplikat, 'temuan', 'duplikat'],
                ['Tidak absen pulang', s.tanpa_pulang, 'temuan', 'tanpa_pulang'],
                ['Telat belum tercatat', s.telat_belum_tercatat, 'temuan', 'telat_belum_tercatat'],
                ['Tanpa pulang + telat belum tercatat', s.kombinasi, 'temuan', 'kombinasi'],
                ['Telat tanpa absen pulang', s.telat_tanpa_pulang, 'telat_tanpa_pulang', 'semua']
            ];
            $('#auditSummary').html(items.map(i =>
                `<div class="sum-chip ${$('#aCat').val() === i[2] && $('#aTemuan').val() === i[3] ? 'active' : ''}" data-cat="${i[2]}" data-temuan="${i[3]}"><div class="n">${i[1]}</div><div class="t">${i[0]}</div></div>`
            ).join(''));
        }

        function renderAudit() {
            if (!auditData) return;
            const q = $('#aSearch').val().toLowerCase();
            const items = auditData.items.filter(r => !q || `${r.nama} ${r.divisi} ${r.jabatan}`.toLowerCase().includes(q));
            $('#auditCount').text(
                `${items.length} dari ${auditData.total} baris${auditData.truncated ? ' (dibatasi 1500 baris, persempit filter)' : ''}`
            );
            if (!items.length) {
                $('#auditBody').html(emptyState('fa-circle-check', 'Tidak ada data untuk filter ini.'));
                return;
            }
            const body = items.map(r => {
                const issues = r.issues.map(i => chip(ISSUE_KEY[i], i === 'duplikat' ?
                    `Data Ganda (${r.duplicate_count})` : null)).join(' ');
                const konteks = r.konteks.map(k => chip(k.k, k.l)).join(' ');
                const izin = r.izin ?
                    `<div class="sub">Izin ${esc(r.izin.jam_mulai.slice(0, 5))} - ${esc((r.izin.jam_selesai || '').slice(0, 5))}</div>` :
                    '';
                const recorded = r.waktu_keterlambatan && r.waktu_keterlambatan !== '00:00:00' ? r
                    .waktu_keterlambatan : '00:00:00';
                const expected = r.expected_late_minutes > 0 ?
                    `<span style="color:var(--danger);font-weight:700">${r.expected_late_minutes} menit</span>` :
                    '-';
                const edits = r.record_ids.map(id =>
                    `<a class="btn btn-soft btn-sm py-0 mb-1" target="_blank" href="${R.editBase}/${id}/edit"><i class="fa-solid fa-pen me-1"></i>#${id}</a>`
                ).join(' ');
                return `<tr class="${r.issues.length ? 'row-warn' : ''}">
                    <td><a href="#" class="emp-link" data-id="${r.id}"><strong>${esc(r.nama)}</strong></a><div class="sub">${esc(r.jabatan || '-')} · ${esc(r.divisi)}</div></td>
                    <td style="white-space:nowrap">${fmtDate(r.tanggal, { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' })}</td>
                    <td>${esc(r.jam_masuk || '-')}</td><td>${esc(r.jam_keluar || '-')}</td>
                    <td>${esc(r.keterangan || '-')}${izin}</td>
                    <td>${esc(recorded)}</td><td>${expected}</td>
                    <td>${konteks}</td><td>${issues || '<span class="sub">-</span>'}</td><td>${edits}</td></tr>`;
            }).join('');
            $('#auditBody').html(
                `<div class="table-responsive"><table class="table table-sm table-hover align-middle rec-table"><thead><tr><th>Karyawan</th><th>Tanggal</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Keterangan</th><th>Terlambat Tercatat</th><th>Seharusnya Terlambat</th><th>Konteks</th><th>Temuan</th><th>Aksi</th></tr></thead><tbody>${body}</tbody></table></div>`
            );
        }

        function loadCalendar(month, year) {
            dirty.calendar = false;
            if (month === undefined) {
                if (calMonth === null)[calMonth, calYear] = calendarTarget();
            } else {
                calMonth = parseInt(month);
                calYear = parseInt(year);
            }
            const label = new Date(calYear, calMonth - 1).toLocaleString('id-ID', {
                month: 'long',
                year: 'numeric'
            });
            $('#calLabel').text(label.charAt(0).toUpperCase() + label.slice(1));
            const grid = $('#calGrid').empty();
            DAY_NAMES.forEach(d => grid.append(`<div class="cal-h">${d}</div>`));
            for (let i = 0; i < 35; i++) grid.append(
                '<div class="cal-d"><span class="skel" style="height:14px;width:40%"></span></div>');
            showHoliday(null);

            return $.get(R.calendar, params({
                month: calMonth,
                year: calYear,
                quarter: ''
            }), function(res) {
                if (!res.success) {
                    toast(res.message, 'danger');
                    return;
                }
                renderCalendar(res.calendar, res.month, res.year);
                renderCalendarSummary(res.totals);
                renderHolidayList(res.calendar);
            }).fail(() => toast('Gagal memuat kalender', 'danger'));
        }

        function renderCalendar(days, month, year) {
            const grid = $('#calGrid').empty();
            const t = new Date();
            const today =
                `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
            DAY_NAMES.forEach(d => grid.append(`<div class="cal-h">${d}</div>`));
            for (let i = 0; i < new Date(year, month - 1, 1).getDay(); i++) grid.append('<div class="cal-empty"></div>');

            days.forEach(d => {
                const cls = ['cal-d'];
                if (d.is_holiday) cls.push('hol');
                else if (d.is_weekend) cls.push('wk');
                if (d.is_future) cls.push('fut');
                if (d.date === today) cls.push('today');
                let dots = '';
                const tips = [];
                if (d.holiday_name) tips.push(d.holiday_name);
                CAL_CATS.forEach(k => {
                    const n = d.counts[k] || 0;
                    if (n > 0) {
                        dots += `<span class="dot" style="background:${ST[k].c}">${n}</span>`;
                        tips.push(`${ST[k].l}: ${n}`);
                    }
                });
                const el = $(
                    `<div class="${cls.join(' ')}" title="${esc(tips.join(' | ') || 'Klik untuk lihat detail')}"><div><span class="n">${d.day}</span>${d.holiday_name ? `<div class="hn">${esc(d.holiday_name)}</div>` : ''}</div><div class="dots">${dots}</div></div>`
                );
                el.on('click', () => {
                    if (d.is_holiday) showHoliday({
                        tanggal: d.date,
                        nama: d.holiday_name,
                        tipe: d.holiday_type
                    });
                    else showDaily(d.date);
                });
                grid.append(el);
            });
        }

        function renderCalendarSummary(t) {
            const box = $('#calSummary').empty();
            CAL_CATS.forEach(k => box.append(
                `<div class="legend-row"><span><span class="sw" style="background:${ST[k].c}"></span>${ST[k].l}</span><strong>${t[k] || 0}</strong></div>`
            ));
            box.append(
                `<div class="legend-row" style="background:#fef3c7;border-color:#fcd34d"><span><span class="sw" style="background:#fcd34d"></span>Libur (hari)</span><strong>${t.libur || 0}</strong></div><div class="legend-row"><span><span class="sw" style="background:var(--g200)"></span>Akhir pekan (hari)</span><strong>${t.weekend || 0}</strong></div><div class="sub mt-2">Angka = jumlah karyawan-hari. Izin 3 Jam dihitung per karyawan yang memakai izin 3 jam, termasuk yang tetap terlambat.</div>`
            );
        }

        function renderHolidayList(days) {
            const list = (days || []).filter(d => d.is_holiday && d.holiday_name);
            const box = $('#holidayList').empty();
            if (!list.length) {
                box.html(emptyState('fa-calendar-xmark', 'Tidak ada hari libur di bulan ini'));
                return;
            }
            list.forEach(h => {
                const el = $(
                    `<div class="d-flex align-items-center gap-3 p-2 mb-2 rounded-3 border" style="cursor:pointer"><span class="chip" style="background:#fef3c7;color:#b45309;font-size:.95rem;min-width:40px;justify-content:center">${new Date(h.date + 'T00:00:00').getDate()}</span><div class="flex-grow-1"><div class="fw-semibold" style="font-size:.85rem">${esc(h.holiday_name)}</div><div class="sub">${fmtDate(h.date, { weekday: 'long' })}</div></div></div>`
                );
                el.on('click', () => showHoliday({
                    tanggal: h.date,
                    nama: h.holiday_name,
                    tipe: h.holiday_type
                }));
                box.append(el);
            });
        }

        function showHoliday(h) {
            const box = $('#holidayDetail');
            if (!h) {
                box.html(emptyState('fa-circle-info', 'Klik tanggal libur di kalender atau daftar.'));
                return;
            }
            box.html(`
                <div class="p-3 rounded-3 border-start border-4 border-warning bg-light">
                    <div class="fw-bold">${esc(h.nama)}</div>
                    <div class="sub">${fmtDate(h.tanggal, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}${h.tipe ? ' · ' + esc(h.tipe) : ''}</div>
                    <div class="text-end mt-3"><button class="btn btn-pri btn-sm" id="btnAnnounce"><i class="fa-regular fa-bell me-1"></i>Buat Pengumuman</button></div>
                </div>`);
            $('#btnAnnounce').on('click', () => {
                $('#nTipe').val('Libur');
                $('#nIsi').val(`Hari Libur: ${h.nama}`);
                $('#nAwal').val(h.tanggal);
                $('#nAkhir').val(h.tanggal);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNotif')).show();
            });
        }

        function showDaily(date) {
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDaily'));
            modal.show();
            $('#dTitle').text('Memuat...');
            $('#dSub').text('');
            $('#dAlert').addClass('d-none');
            $('#dStats').empty();
            $('#dTable').html(skeleton(6));
            dailyFilter = 'all';

            $.get(R.daily, params({
                date
            }), function(res) {
                if (!res.success) {
                    toast(res.message, 'danger');
                    modal.hide();
                    return;
                }
                $('#dTitle').text(res.date);
                $('#dSub').text(res.day_name);
                if (res.is_holiday) $('#dAlert').removeClass('d-none').text('Hari libur: ' + res.holiday_names.join(
                    ', '));
                else if (res.is_weekend) $('#dAlert').removeClass('d-none').text(
                    'Akhir pekan: hanya karyawan yang bekerja di hari Sabtu atau tetap masuk yang tercantum.');
                dailyRows = res.rows;
                const s = res.statistics;
                const keys = ['hadir', 'telat', 'izin', 'cuti', 'cuti_lainnya', 'sakit', 'izin_cuti', 'spj',
                    'pending', 'tidak_hadir', 'tanpa_pulang'
                ];
                $('#dStats').html(
                    `<div class="col-6 col-md"><div class="stat-pill active" data-k="all" style="background:var(--g100)"><div class="n">${s.total}</div><div class="t">Semua</div></div></div>` +
                    keys.map(k =>
                        `<div class="col-6 col-md"><div class="stat-pill" data-k="${k}" style="background:${ST[k].b}"><div class="n">${s[k]}</div><div class="t" style="color:${ST[k].c}">${ST[k].l}</div></div></div>`
                    ).join(''));
                renderDailyTable();
            }).fail(() => {
                toast('Gagal memuat detail kehadiran', 'danger');
                modal.hide();
            });
        }

        function renderDailyTable() {
            const rows = dailyRows.filter(r => dailyFilter === 'all' || (dailyFilter === 'tanpa_pulang' ? r.no_checkout : r
                .status === dailyFilter));
            if (!rows.length) {
                $('#dTable').html(emptyState('fa-inbox', 'Tidak ada karyawan.'));
                return;
            }
            const body = rows.map(r =>
                `<tr class="${r.issues.length ? 'row-warn' : ''}"><td><div class="d-flex align-items-center gap-2">${avatar(r.foto)}<div><div class="fw-semibold">${esc(r.nama)}</div><div class="sub">${esc(r.jabatan || '-')} · ${esc(r.divisi)}</div></div></div></td><td>${esc(r.jam_masuk || '-')}</td><td>${esc(r.jam_keluar || '-')}</td><td>${r.late_minutes > 0 ? `+${r.late_minutes} mnt` : '-'}</td><td style="min-width:220px;white-space:normal">${r.status === 'tidak_hadir' ? esc(r.penjelasan || '-') : '<span class="sub">-</span>'}</td><td>${r.konteks.map(k => chip(k.k, k.l)).join(' ')}</td><td class="sub">${esc((r.alasan || '').slice(0, 60))}</td></tr>`
            ).join('');
            $('#dTable').html(
                `<div class="table-responsive"><table class="table table-sm table-hover align-middle rec-table"><thead><tr><th>Karyawan</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Terlambat</th><th>Penjelasan Sistem</th><th>Status</th><th>Catatan</th></tr></thead><tbody>${body}</tbody></table></div>`
            );
        }

        function selectEmployee(id) {
            $('#fKaryawan').val(String(id));
            viewMode = 'list';
            bootstrap.Tab.getOrCreateInstance(document.querySelector('[data-bs-target="#tabRekap"]')).show();
            applyFilter();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        function exportReport(format) {
            window.location.href = R.exportUrl + '?' + new URLSearchParams(Object.assign(params(), {
                format
            })).toString();
        }

        $(function() {
            initFilters();
            syncViewToggle();
            loadAnalytics();
            loadRecords();

            $('#btnApply, #btnRefresh').on('click', applyFilter);
            $('#btnReset').on('click', function() {
                setDefaultFilters();
                viewMode = 'list';
                applyFilter();
            });
            $('#fTriwulan').on('change', function() {
                $('#fBulan').prop('disabled', !!$(this).val());
            });
            $('#btnExportXlsx').on('click', () => exportReport('xlsx'));
            $('#btnExportPdf').on('click', () => exportReport('pdf'));
            $('#cardLeave').on('click', () => bootstrap.Modal.getOrCreateInstance(document.getElementById(
                'modalLeave')).show());
            $('#cardAudit').on('click', () => bootstrap.Tab.getOrCreateInstance(document.querySelector(
                '[data-bs-target="#tabAudit"]')).show());
            $('#leaveSearch').on('input', function() {
                renderLeaveRecap(this.value);
            });

            $('#vList').on('click', function() {
                viewMode = 'list';
                syncViewToggle();
                loadRecords();
            });
            $('#vMatrix').on('click', function() {
                viewMode = 'matrix';
                syncViewToggle();
                loadRecords();
            });
            $('#recCat').on('change', renderRecords);
            $('#recSearch').on('input', renderRecords);
            $(document).on('click', '#btnMoreRows', function() {
                datesLimit += 200;
                renderDates();
            });

            $(document).on('click', '.emp-link', function(e) {
                e.preventDefault();
                selectEmployee($(this).data('id'));
            });
            $(document).on('click', '.stat-pill', function() {
                dailyFilter = $(this).data('k');
                $('.stat-pill').removeClass('active');
                $(this).addClass('active');
                renderDailyTable();
            });

            $('#aCat, #aTemuan').on('change', loadAudit);
            $('#aSearch').on('input', renderAudit);
            $(document).on('click', '.sum-chip', function() {
                $('#aCat').val($(this).data('cat'));
                $('#aTemuan').val($(this).data('temuan'));
                loadAudit();
            });

            $('#mainTabs button[data-bs-toggle="tab"]').on('shown.bs.tab', refreshActiveTab);
            $('#btnPrev').on('click', () => {
                let m = calMonth - 1,
                    y = calYear;
                if (m < 1) {
                    m = 12;
                    y--;
                }
                loadCalendar(m, y);
            });
            $('#btnNext').on('click', () => {
                let m = calMonth + 1,
                    y = calYear;
                if (m > 12) {
                    m = 1;
                    y++;
                }
                loadCalendar(m, y);
            });

            $('#formHoliday').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveHoliday');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');
                $.ajax({
                    url: R.holiday,
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.success === false) {
                            toast(res.message || 'Gagal menyimpan', 'danger');
                            return;
                        }
                        $('#formHoliday')[0].reset();
                        bootstrap.Modal.getInstance(document.getElementById('modalHoliday'))
                            .hide();
                        toast('Hari libur disimpan', 'success');
                        dirty.audit = true;
                        loadCalendar(calMonth, calYear);
                        loadAnalytics();
                        loadRecords();
                    },
                    error: xhr => toast(xhr.responseJSON?.message ||
                        'Terjadi kesalahan saat menyimpan', 'danger'),
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="fa-solid fa-save me-1"></i>Simpan')
                });
            });

            $('#formNotif').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveNotif');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...');
                $.ajax({
                    url: R.notif,
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.success) {
                            bootstrap.Modal.getInstance(document.getElementById('modalNotif'))
                                .hide();
                            $('#formNotif')[0].reset();
                            toast(res.message || 'Notifikasi berhasil dikirim', 'success');
                        } else {
                            toast(res.message || 'Gagal menyimpan notifikasi', 'danger');
                        }
                    },
                    error: function(xhr) {
                        let msg = 'Terjadi kesalahan';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                        else if (xhr.responseJSON?.errors) msg = Object.values(xhr.responseJSON
                            .errors).flat().join(' ');
                        toast(msg, 'danger');
                    },
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="fa-solid fa-paper-plane me-1"></i>Kirim Notifikasi')
                });
            });
        });
    </script>
@endsection