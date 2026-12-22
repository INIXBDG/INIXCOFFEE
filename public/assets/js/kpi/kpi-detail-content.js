(function (global) {
    'use strict';

    (function injectCleanCss() {
        if (document.getElementById('kpi-detail-clean')) return;
        const s = document.createElement('style');
        s.id = 'kpi-detail-clean';
        s.textContent = `
            #bodyContentDetailTarget { zoom: .88; }
            #bodyContentDetailTarget .display-4, #bodyContentDetailTarget .display-5 { font-size: 1.85rem !important; }
            #bodyContentDetailTarget .fs-2 { font-size: 1.45rem !important; }
            #bodyContentDetailTarget .fs-3 { font-size: 1.2rem !important; }
            #bodyContentDetailTarget .fs-4 { font-size: 1.08rem !important; }
            #bodyContentDetailTarget .fs-5 { font-size: .98rem !important; }

            .kpi-extra .card, .kpi-extra .bg-white.border { border-color:#e2e8f0 !important; box-shadow:none !important; }
            .kpi-extra .ux-status-ok { background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; }
            .kpi-extra .ux-status-warn { background:#fffbeb; color:#b45309; border:1px solid #fde68a; }
            .kpi-extra .ux-status-bad { background:#fff1f2; color:#be123c; border:1px solid #fecdd3; }
            .kpi-extra .ux-status-net { background:#f8fafc; color:#475569; border:1px solid #cbd5e1; }

            .kpi-extra .ux-box { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:1.15rem; margin-bottom:1rem; }
            .kpi-extra .ux-title { font-weight:700; font-size:1rem; color:#0f172a; margin-bottom:.2rem; }
            .kpi-extra .ux-sub { font-size:.85rem; color:#64748b; margin-bottom:.9rem; }
            .kpi-extra .ux-trend { font-size:.84rem; color:#475569; margin-top:.85rem; padding-top:.7rem; border-top:1px dashed #e2e8f0; }

            .kpi-extra .ux-act-row { display:flex; justify-content:space-between; align-items:flex-start; gap:.75rem; padding:.6rem 0; border-bottom:1px solid #f1f5f9; }
            .kpi-extra .ux-act-row:last-child { border-bottom:0; padding-bottom:0; }

            .kpi-extra .ux-admin-det summary { cursor:pointer; font-size:.84rem; color:#64748b; font-weight:600; list-style:none; }
            .kpi-extra .ux-admin-det summary::-webkit-details-marker { display:none; }

            .kpi-scroll { overflow-y: scroll; overflow-x: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #94a3b8 #f1f5f9; border-bottom: 1px solid #e2e8f0; }
            .kpi-scroll::-webkit-scrollbar { width: 10px; height: 10px; }
            .kpi-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 8px; }
            .kpi-scroll::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 8px; }
            .kpi-scroll::-webkit-scrollbar-thumb:hover { background: #64748b; }
        `;
        document.head.appendChild(s);
    })();

    (function tampilanTabel() {
        if (document.getElementById('kpi-table-view')) return;

        const style = document.createElement('style');
        style.id = 'kpi-table-view';
        style.textContent = `
            .kpi-extra .kpi-scroll { max-height:75vh !important; }
            .kpi-extra .table-responsive[style*="max-height"],
            .kpi-extra .ux-box [style*="max-height"] { max-height:60vh !important; }

            .kpi-extra table td { white-space:nowrap; vertical-align:top; }
            .kpi-extra table tbody tr { cursor:pointer; }
            .kpi-extra table tbody tr:hover > td { background:#f1f5f9; }
            .kpi-clamp { width:280px; white-space:normal; display:-webkit-box;
                -webkit-box-orient:vertical; -webkit-line-clamp:2; overflow:hidden; }

            .kpi-detail { width:min(640px, 94vw); max-height:85vh; padding:0; border:0; border-radius:14px; }
            .kpi-detail::backdrop { background:rgba(15,23,42,.5); }
            .kpi-detail header { position:sticky; top:0; background:#fff; padding:.8rem 1.2rem;
                display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; }
            .kpi-detail dl { margin:0; padding:.5rem 1.2rem 1.2rem; }
            .kpi-detail dt { margin-top:.7rem; font-size:.8rem; color:#64748b; }
            .kpi-detail dd { margin:0; white-space:pre-line; overflow-wrap:anywhere; }
        `;
        document.head.appendChild(style);

        // Potong teks panjang menjadi 2 baris
        const ringkas = () => {
            document.querySelectorAll('.kpi-extra table tbody td').forEach((td) => {
                if (td.children.length || td.textContent.length <= 50) return;
                const div = document.createElement('div');
                div.className = 'kpi-clamp';
                div.textContent = td.textContent;
                td.replaceChildren(div);
            });
        };

        const bukaDetail = (tr) => {
            const head = tr.closest('table').tHead;
            if (!head || tr.cells.length < 2) return;
            const judul = head.rows[head.rows.length - 1].cells;

            const dialog = document.createElement('dialog');
            dialog.className = 'kpi-detail';
            dialog.innerHTML = '<header><strong>Detail baris</strong><button type="button" class="btn-close" aria-label="Tutup"></button></header><dl></dl>';

            Array.from(tr.cells).forEach((td, i) => {
                const dt = document.createElement('dt');
                const dd = document.createElement('dd');
                dt.textContent = judul[i]?.textContent.trim() || '';
                dd.textContent = td.textContent.trim().split(' | ').join('\n');
                dialog.querySelector('dl').append(dt, dd);
            });

            dialog.querySelector('button').onclick = () => dialog.close();
            dialog.onclick = (e) => { if (e.target === dialog) dialog.close(); };
            dialog.onclose = () => dialog.remove();
            (tr.closest('.modal') || document.body).appendChild(dialog);
            dialog.showModal();
        };

        document.addEventListener('click', (e) => {
            if (e.target.closest('a, button, input, select, label')) return;
            const tr = e.target.closest('.kpi-extra table tbody tr');
            if (tr) bukaDetail(tr);
        });

        new MutationObserver(ringkas).observe(document.documentElement, { childList: true, subtree: true });
        ringkas();
    })();

    // ======================================================================
    // KONSTANTA DAN KONFIGURASI
    // ======================================================================

    const ISTILAH = {
        'Per Bulan': 'Menurut Bulan',
        'Per Sales': 'Menurut Sales',
        'Per Klien': 'Klien Terbesar',
        'Per Materi': 'Materi Terlaris',
        'Data Pembentuk': 'Transaksi Asal',
        'Data Bermasalah': 'Transaksi yang Janggal',
        'Sumber Data': 'Dari Mana Datanya',
        'Hitung Ulang': 'Cek Keakuratan Angka',
        'Kualitas Data': 'Cek Kelengkapan Data',
        'Sebaran Data': 'Pembagian Transaksi',
        'Komposisi Biaya': 'Isi Biaya',
        'Data Gagal': 'Transaksi Biaya Tinggi',
        'Biaya Kosong': 'Biaya Belum Diisi',
        'Peta Keaktifan': 'Rapor Keaktifan Sales',
        'Dasar Perhitungan': 'Cara Menghitung',
        'Status Lead': 'Status Calon Project',
        'Per Bulan Dibuat': 'Menurut Bulan Masuk',
        'Data Asal': 'Daftar Project',
        'Lead Terbaru': 'Calon Project Terbaru',
    };

    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const CFG = {
        personal: {
            manualRoutes: ['dorong inovasi pelayanan', 'inisiatif efisiensi keuangan', 'mengurangi manual work dan error', 'pengeluaran biaya karyawan'],
            rupiahRoutes: ['Pemasukan Kotor', 'meningkatkan revenue perusahaan'],
            trafikRoutes: ['target penjualan tahunan', 'Pemasukan Kotor'],
            updateTargetUrl: () => global.KPI_CONFIG.updateTargetPerSalesRoute,
        },
        index: {
            manualRoutes: ['dorong inovasi pelayanan', 'inisiatif efisiensi keuangan', 'mengurangi manual work dan error'],
            rupiahRoutes: [
                'pemasukan kotor',
                'meningkatkan revenue perusahaan',
                'target penjualan tahunan',
                'target penjualan project tahunan',
                'pendapatan penjualan project',
            ],
            trafikRoutes: ['target penjualan tahunan', 'pemasukan kotor'],
            updateTargetUrl: () => global.KPI_CONFIG.updateTargetPerSales,
        },
    };

    const PP_ROUTE = 'peserta puas dengan pelayanan dan fasilitas training';

    const NT = { solid: '#94a3b8', soft: '#f1f5f9', text: '#475569' };

    const IND = '#6366f1',
        IND_S = 'rgba(99,102,241,.78)',
        MUT = '#e2e8f0',
        RED = '#f43f5e',
        RED_S = 'rgba(244,63,94,.8)';

    const ANALISIS_REG = {};

    const KET_KONTROL = [
        'Menghitung ulang angka KPI dengan cara lain, misalnya langsung dari database, per bulan, dan per sales.',
        'Memastikan angka yang tampil tidak salah hitung.',
        'Jika ada selisih, angka KPI perlu ditelusuri dulu sebelum dipakai untuk penilaian.',
    ];

    const KET_CEK = [
        'Memeriksa kualitas data yang menjadi bahan hitungan.',
        'Menemukan data kosong atau janggal yang bisa menggeser angka KPI.',
        'Temuan berstatus "Perlu dicek" dapat membuat capaian terlihat lebih rendah atau kurang akurat.',
    ];

    const KET_SUMBER = [
        'Menunjukkan berapa data yang ada dan berapa yang benar-benar dipakai KPI.',
        'Memastikan tidak ada data yang tertinggal karena tahun, tanggal, atau status.',
        'Hanya data berstatus valid dengan tanggal mulai di tahun ini yang dihitung. Data belum valid tidak ikut.',
    ];

    const OB_BULAN = {};

    const OB_HARI = {};

    // ======================================================================
    // HELPER FORMAT DAN UTILITAS
    // ======================================================================

    const istilah = (t) => ISTILAH[t] || t;

    const f1 = (v) => (Number(v) || 0).toFixed(1);

    const f2 = (v) => (Number(v) || 0).toFixed(2);

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

    const namaBulan = (tahunBulan) => {
        if (!tahunBulan) return '-';
        const parts = String(tahunBulan).split('-');
        if (parts.length < 2) return tahunBulan;
        return BULAN[parseInt(parts[1], 10) - 1] || tahunBulan;
    };

    const rpPersonal = (a) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(a || 0);

    const rpIndex = (n = 0) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    const rp = (mode) => (mode === 'index' ? rpIndex : rpPersonal);

    const storage = (mode, p) => (mode === 'index' ? `${global.KPI_CONFIG.storageBase}/${p || ''}` : `/storage/${p || ''}`);

    const tanggalSingkat = (t) => {
        if (!t) return '-';
        const d = new Date(t);
        return isNaN(d) ? '-' : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
    };

    const isPesertaPuasRoute = (condition) =>
        String(condition || '')
            .toLowerCase()
            .trim() === PP_ROUTE;

    function buildKaryawan(data) {
        const list = Array.isArray(data.karyawan) ? data.karyawan.filter((k) => k) : data.karyawan ? [data.karyawan] : [];
        let no = 1;
        const html =
            list
                .map(
                    (item) =>
                        `<div class="d-flex align-items-center py-2 participant-item"><div class="avatar me-3">${no++}</div><div class="flex-grow-1"><div class="fw-semibold text-dark small">${item.nama_lengkap || '-'}</div><div class="text-muted small">${item.jabatan || '-'}</div></div></div>`,
                )
                .join('') || '<div class="text-muted small">Tidak ada karyawan</div>';
        return { list, html };
    }

    const RPF = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');

    const RPS = (n) => {
        const v = Number(n) || 0;
        if (Math.abs(v) >= 1e9) return (v / 1e9).toFixed(1).replace('.', ',') + ' M';
        if (Math.abs(v) >= 1e6) return Math.round(v / 1e6) + ' jt';
        return Math.round(v / 1e3) + ' rb';
    };

    const NUM = (n) => (Number(n) || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 });

    const PCF = (n) => (Number(n) || 0).toFixed(1).replace('.', ',') + '%';

    const TGLF = (s) => {
        if (!s) return '-';
        const x = new Date(s);
        return isNaN(x) ? '-' : x.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    const tone = (score) =>
        score <= 30 ? { grade: '-', solid: '#f43f5e', soft: '#fff1f2', text: '#be123c' } : { grade: '-', solid: '#6366f1', soft: '#eef2ff', text: '#4338ca' };

    const shade = (pp) => {
        const v = Math.max(0, Math.min(100, pp));
        if (v < 30) {
            const a = 0.18 + 0.5 * (1 - v / 30);
            return { bg: `rgba(244,63,94,${a.toFixed(2)})`, fg: a > 0.45 ? '#fff' : '#9f1239' };
        }
        const a = 0.12 + 0.88 * ((v - 30) / 70);
        return { bg: `rgba(99,102,241,${a.toFixed(2)})`, fg: a > 0.5 ? '#fff' : '#3730a3' };
    };

    const skorOf = (v, t) => (t > 0 ? Math.max(0, Math.min(100, (v / t) * 100)) : 0);

    const bulanKey = (tahun, m) => tahun + '-' + String(m).padStart(2, '0');

    const potongTeks = (t, n) => {
        const x = String(t ?? '');
        return x.length > n ? x.slice(0, n - 1) + '…' : x;
    };

    const sel = (total, up) => {
        if (!total) return { bg: '#f1f5f9', fg: '#94a3b8' };
        const r = (total - up) / total;
        if (r === 0) return { bg: 'rgba(99,102,241,.22)', fg: '#3730a3' };
        const a = Math.min(0.9, 0.3 + r * 20);
        return { bg: `rgba(244,63,94,${a.toFixed(2)})`, fg: a > 0.5 ? '#fff' : '#9f1239' };
    };

    // ======================================================================
    // KOMPONEN UI
    // ======================================================================

    const chip = (teks, c) =>
        `<span class="badge fs-6 fw-semibold px-3 py-2" style="background:#fff;color:${c.text};border:2px solid ${c.solid};">${esc(teks)}</span>`;

    const bar = (persen, c, tinggi) =>
        `<div style="height:${tinggi || 14}px;background:${NT.soft};border-radius:10px;overflow:hidden;"><div style="width:${Math.max(0, Math.min(100, persen))}%;height:100%;background:${c.solid};"></div></div>`;

    const hurufGrade = (c, ukuran) =>
        `<div class="d-flex align-items-center justify-content-center fw-bold flex-shrink-0 bg-white" style="width:${ukuran || 88}px;height:${ukuran || 88}px;border-radius:22px;border:4px solid ${c.solid};color:${c.text};font-size:${(ukuran || 88) * 0.5}px;"><i class="fa-solid ${c.solid === '#6366f1' ? 'fa-check' : 'fa-exclamation'}"></i></div>`;

    const judulBagian = (teks, ket) =>
        `<div class="mb-3"><div class="fs-4 fw-bold">${esc(teks)}</div>${ket ? `<div class="fs-6 text-muted">${esc(ket)}</div>` : ''}</div>`;

    const panel = (isi) => `<div class="bg-white border rounded-4 p-4 h-100">${isi}</div>`;

    const kotakStat = (label, nilai, sub, c, kolom) =>
        `<div class="${kolom || 'col-6 col-xl-3'}"><div class="h-100 bg-white border rounded-4 p-4"><div class="fs-6 text-muted mb-1">${esc(label)}</div><div class="fs-2 fw-bold" style="color:${c.text};">${esc(nilai)}</div>${sub ? `<div class="fs-6 text-muted mt-1">${esc(sub)}</div>` : ''}</div></div>`;

    const tabelBesar = (kolom, baris, kanan, tinggi, foot) => {
        const ka = kanan || [];
        const sel = (c) => (c && typeof c === 'object' && 'h' in c ? c.h : esc(c));
        const head = kolom
            .map(
                (k, i) =>
                    `<th class="${ka.includes(i) ? 'text-end' : ''}" style="position:sticky;top:0;z-index:2;border-bottom:3px solid ${NT.solid};white-space:normal;word-break:normal;overflow-wrap:break-word;vertical-align:bottom;min-width:${i === 0 ? 48 : 90}px;background:#fff;">${esc(k)}</th>`,
            )
            .join('');
        const body = baris.length
            ? baris.map((r) => `<tr>${r.map((c, i) => `<td class="${ka.includes(i) ? 'text-end' : ''}">${sel(c)}</td>`).join('')}</tr>`).join('')
            : `<tr><td colspan="${kolom.length}" class="text-center text-muted py-4">Tidak ada data</td></tr>`;
        const tfoot = foot
            ? `<tfoot><tr>${foot.map((c, i) => `<td class="fw-bold ${ka.includes(i) ? 'text-end' : ''}" style="position:sticky;bottom:0;background:#f8fafc;border-top:2px solid ${NT.solid};">${sel(c)}</td>`).join('')}</tr></tfoot>`
            : '';
        return `<div class="kpi-scroll" style="max-height:${tinggi || 460}px;"><table class="table align-middle mb-0 fs-6"><thead><tr>${head}</tr></thead><tbody>${body}</tbody>${tfoot}</table></div>`;
    };

    const seksi = (judul, ket, isi) =>
        `<div class="bg-white border rounded-4 p-3 h-100"><div class="mb-3"><div class="fw-semibold">${esc(judul)}</div>${ket ? `<div class="small text-muted">${esc(ket)}</div>` : ''}</div>${isi}</div>`;

    const ringkasBaris = (arr) => `<div class="d-flex flex-wrap gap-4 small text-muted mb-3">${arr.map((x) => `<span>${x}</span>`).join('')}</div>`;

    const batang = (items, tinggi, garis) =>
        `<div class="position-relative" style="height:${tinggi + 44}px;">${garis != null ? `<div style="position:absolute;left:0;right:0;bottom:${20 + Math.round(garis * tinggi)}px;border-top:1px dashed #94a3b8;"></div>` : ''}<div class="d-flex align-items-end gap-2 h-100">${items.map((it) => `<div class="flex-fill text-center" style="min-width:0;"><div class="fw-semibold" style="color:#475569;font-size:.7rem;">${esc(it.tampil)}</div><div title="${esc(it.tip || '')}" style="height:${Math.round(it.frac * tinggi)}px;background:${it.warna};border-radius:6px 6px 0 0;margin-top:2px;"></div><div class="text-muted" style="font-size:.7rem;height:20px;">${esc(it.label)}</div></div>`).join('')}</div></div>`;

    function statusAudit(salah, masalah) {
        const ok = salah === 0 && masalah === 0;
        const c = tone(ok ? 100 : salah > 0 ? 0 : 65);
        const teks = ok ? 'Data dan hitungan sesuai' : salah > 0 ? salah + ' hitungan tidak cocok' : masalah + ' jenis data perlu dicek';
        return `<div class="d-flex align-items-center gap-2 fs-6 fw-semibold" style="color:${c.text};"><i class="fa-solid ${ok ? 'fa-circle-check' : 'fa-triangle-exclamation'}" style="color:${c.solid};"></i>${esc(teks)}</div>`;
    }

    function headerAnalisis(c, judul, nilaiHtml, sub, persen, catatan, status) {
        return `<div class="bg-white border rounded-4 p-4 mb-3" style="border-top:8px solid ${c.solid}!important;">
            <div class="fs-6 text-muted">${esc(judul)}</div>
            <div class="display-5 fw-bold" style="color:${c.text};">${nilaiHtml}</div>
            <div class="fs-6 mb-2">${esc(sub)}</div>
            ${bar(persen, c, 14)}
            <div class="small text-muted mt-2">${esc(catatan)}</div>
            ${status ? `<div class="mt-3">${status}</div>` : ''}
        </div>`;
    }

    // ======================================================================
    // MESIN ANALISIS
    // ======================================================================

    const gmView = (id, label, warna, judul, kolom, kanan, baris, ket, extra) => ({ id, label, warna, judul, kolom, kanan, baris, ket, ...(extra || {}) });

    const viewMetode = (c, m) =>
        gmView(
            'metode',
            'Dasar Perhitungan',
            c,
            'Sumber, Cakupan, dan Rumus Perhitungan',
            ['Aspek', 'Penjelasan'],
            [],
            [
                ['Sumber data', m.sumber],
                ['Periode data', m.periode],
                ['Data yang dihitung', m.masuk],
                ['Data yang tidak dihitung', m.keluar],
                ['Cara pengelompokan', m.kelompok],
                ['Rumus', m.rumus],
                ['Hasil dengan angka aktual', m.hasil],
            ].filter((r) => r[1]),
            [
                'Menjelaskan dari mana data berasal, apa yang masuk dan tidak masuk hitungan, dan bagaimana angka KPI dibentuk.',
                'Pembaca non-teknis bisa memeriksa prosesnya tanpa membuka database.',
                'Tidak mengubah angka KPI.',
            ],
        );

    function barisKontrol(items, LBL) {
        const fm = { rp: RPF, num: NUM, pc: PCF };
        let salah = 0;
        const baris = (items || [])
            .filter((i) => i && i.b !== null && i.b !== undefined)
            .map((i) => {
                const m = LBL[i.kunci] || [i.kunci, 'num'];
                const f = fm[m[1]] || NUM;
                const a = Number(i.a) || 0;
                const b = Number(i.b) || 0;
                const ok = Math.abs(a - b) <= (m[1] === 'num' ? 0 : m[1] === 'pc' ? 0.05 : 1);
                if (!ok) salah++;
                return [m[0], f(a), f(b), ok ? '0' : f(a - b), { h: chip(ok ? 'Cocok' : 'Selisih', tone(ok ? 100 : 0)) }];
            });
        return { salah, baris };
    }

    function barisCek(items, LBL, tambah) {
        let masalah = 0;
        const baris = (items || []).map((i) => {
            const m = LBL[i.kunci] || [i.kunci, '', 'info', ''];
            const n = Number(i.jumlah) || 0;
            const status = n === 0 ? ['Aman', tone(100)] : m[2] === 'masalah' ? ['Perlu dicek', tone(0)] : ['Info', tone(65)];
            if (n > 0 && m[2] === 'masalah') masalah++;
            const ekstra = tambah && tambah[i.kunci] ? ' (' + tambah[i.kunci] + ')' : '';
            return [m[0], NUM(n), m[3] === 'rp' && i.nilai ? RPF(i.nilai) : '-', m[1] + ekstra, { h: chip(status[0], status[1]) }];
        });
        return { masalah, baris };
    }

    const UX_ST = {
        ok: { cls: 'ux-status-ok', solid: '#16a34a', soft: '#f0fdf4', text: '#15803d', icon: 'fa-circle-check', label: 'Aman' },
        warn: { cls: 'ux-status-warn', solid: '#d97706', soft: '#fffbeb', text: '#b45309', icon: 'fa-circle-exclamation', label: 'Perlu perhatian' },
        bad: { cls: 'ux-status-bad', solid: '#e11d48', soft: '#fff1f2', text: '#be123c', icon: 'fa-triangle-exclamation', label: 'Mendesak' },
        net: { cls: 'ux-status-net', solid: '#64748b', soft: '#f8fafc', text: '#475569', icon: 'fa-circle-info', label: 'Info' }
    };

    const uxPill = (teks, tipe) => {
        const s = UX_ST[tipe] || UX_ST.net;
        return `<span class="badge rounded-pill fw-semibold px-2 py-1 ${s.cls}"><i class="fa-solid ${s.icon} me-1"></i>${esc(teks)}</span>`;
    };

    const uxTindakan = (judul, ket, items, kosongTeks) => {
        const isi = items && items.length
            ? items.slice(0, 5).map((it, idx) => `<div class="ux-act-row">
                <div class="d-flex gap-2 align-items-start">
                    <span class="badge rounded-pill ux-status-net mt-1">${idx + 1}</span>
                    <div>
                        <div class="fw-semibold small text-dark">${it.judul}</div>
                        ${it.ket ? `<div class="small text-muted">${it.ket}</div>` : ''}
                    </div>
                </div>
                ${it.kanan ? `<div class="text-end flex-shrink-0 small">${it.kanan}</div>` : ''}
            </div>`).join('')
            : `<div class="small text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>${esc(kosongTeks || 'Tidak ada hal mendesak yang perlu dikerjakan saat ini.')}</div>`;

        return `<div class="ux-box">
            <div class="ux-title"><i class="fa-solid fa-list-check me-2 text-secondary"></i>${esc(judul)}</div>
            ${ket ? `<div class="ux-sub">${esc(ket)}</div>` : ''}
            ${isi}
        </div>`;
    };

    const ADMIN_VIEW_IDS = new Set(['metode', 'sumber', 'kontrol', 'cek']);

    function susunAnalisis(header, views) {
        const uid = 'an' + Math.random().toString(36).slice(2, 8);
        const utama = (views || []).filter(v => !ADMIN_VIEW_IDS.has(v.id));
        const admin = (views || []).filter(v => ADMIN_VIEW_IDS.has(v.id));
        ANALISIS_REG[uid] = { utama, admin };

        const blokTabel = (cls, list) => {
            if (!list.length) return '';
            const opsi = list.map(v => `<option value="${esc(v.id)}">${esc(istilah(v.label))}</option>`).join('');
            return `<div class="${cls} card border rounded-4 mt-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select class="form-select form-select-sm an-pilih" style="width:auto;min-width:210px;">${opsi}</select>
                            <h6 class="fw-semibold mb-0 an-judul"></h6>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <input type="search" class="form-control form-control-sm an-cari" placeholder="Cari di tabel ini..." style="min-width:190px;">
                            <span class="badge bg-secondary an-jumlah"></span>
                        </div>
                    </div>
                    <div class="an-meta small text-muted mb-2"></div>
                    <div class="an-tabel"></div>
                    <div class="an-nav d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3"></div>
                    <div class="an-ket mt-3"></div>
                </div>
            </div>`;
        };

        return `<div class="mt-3 an-root" data-uid="${uid}">
            ${header}
            ${utama.length ? `<div class="mb-3">${blokTabel('an-pane-utama', utama)}</div>` : ''}
            ${admin.length ? `<details class="ux-admin-det mt-2">
                <summary><i class="fa-solid fa-sliders me-1"></i>Pemeriksaan data (untuk admin)</summary>
                <div class="mt-2">${blokTabel('an-pane-admin', admin)}</div>
            </details>` : ''}
        </div>`;
    }

    function initAnalisis() {
        const mountPane = (pane, views) => {
            if (!pane || !views || !views.length) return;
            const elJudul = pane.querySelector('.an-judul');
            const elJumlah = pane.querySelector('.an-jumlah');
            const elTabel = pane.querySelector('.an-tabel');
            const elNav = pane.querySelector('.an-nav');
            const elKet = pane.querySelector('.an-ket');
            const elMeta = pane.querySelector('.an-meta');
            const state = { id: views[0].id, hal: 1, ukuran: 25, q: '' };
            const teksSel = (c) => (c && typeof c === 'object' && 'h' in c) ? String(c.h).replace(/<[^>]+>/g, '') : String(c ?? '');

            const gambar = () => {
                const v = views.find(x => x.id === state.id) || views[0];
                const semua = v.baris || [];
                const kata = state.q.trim().toLowerCase();
                const baris = kata ? semua.filter(r => r.map(teksSel).join(' ').toLowerCase().includes(kata)) : semua;
                const total = baris.length;
                const maks = Math.max(1, Math.ceil(total / state.ukuran));
                if (state.hal > maks) state.hal = maks;
                const mulai = (state.hal - 1) * state.ukuran;
                const irisan = baris.slice(mulai, mulai + state.ukuran).map((r, i) => [mulai + i + 1].concat(r));
                const kolom = ['No'].concat(v.kolom);
                const kanan = (v.kanan || []).map(i => i + 1);
                const foot = v.foot ? [''].concat(v.foot) : null;

                elJudul.textContent = v.judul;
                elJumlah.textContent = kata ? total + ' dari ' + semua.length + ' baris' : semua.length + ' baris';
                elMeta.innerHTML = [v.periode ? '<b>Periode:</b> ' + esc(v.periode) : '', v.sumber ? '<b>Sumber:</b> ' + esc(v.sumber) : ''].filter(Boolean).join(' &nbsp;·&nbsp; ');
                elTabel.innerHTML = tabelBesar(kolom, irisan, kanan, 460, foot);

                const dari = total ? mulai + 1 : 0;
                const sampai = Math.min(total, mulai + state.ukuran);
                const info = `<span class="small text-muted">${total ? 'Menampilkan ' + dari + ' - ' + sampai + ' dari ' + total + ' data' + (kata ? ' (hasil pencarian dari ' + semua.length + ' data)' : '') : 'Tidak ada data yang cocok'}</span>`;
                let kontrol = '';
                if (total > 10) {
                    const akhir = Math.min(maks, Math.max(1, state.hal - 2) + 4);
                    const awal = Math.max(1, akhir - 4);
                    let tombol = `<button type="button" class="btn btn-outline-secondary an-hal" data-hal="${state.hal - 1}" ${state.hal === 1 ? 'disabled' : ''}>Sebelumnya</button>`;
                    for (let p = awal; p <= akhir; p++) {
                        tombol += `<button type="button" class="btn ${p === state.hal ? 'btn-dark' : 'btn-outline-secondary'} an-hal" data-hal="${p}">${p}</button>`;
                    }
                    tombol += `<button type="button" class="btn btn-outline-secondary an-hal" data-hal="${state.hal + 1}" ${state.hal === maks ? 'disabled' : ''}>Selanjutnya</button>`;
                    const opsi = [10, 25, 50].map(n => `<option value="${n}" ${n === state.ukuran ? 'selected' : ''}>${n} per halaman</option>`).join('');
                    kontrol = `<div class="d-flex align-items-center gap-2 flex-wrap"><select class="form-select form-select-sm an-ukuran" style="width:auto;">${opsi}</select><div class="btn-group btn-group-sm">${tombol}</div></div>`;
                }
                elNav.innerHTML = info + kontrol;

                if (v.ket) {
                    const ket = [['Fungsi', v.ket[0]], ['Gunanya', v.ket[1]], ['Pengaruh', v.ket[2]]].filter(r => r[1]);
                    elKet.innerHTML = `<div class="rounded-3 p-3" style="background:#f8fafc;border-left:4px solid #64748b;">${ket.map(r => `<div class="small mb-1"><span class="fw-semibold">${r[0]}:</span> ${esc(r[1])}</div>`).join('')}</div>`;
                } else {
                    elKet.innerHTML = '';
                }
                const selEl = pane.querySelector('.an-pilih');
                if (selEl) selEl.value = v.id;
            };

            pane.addEventListener('click', e => {
                const h = e.target.closest('.an-hal');
                if (h && !h.disabled && pane.contains(h)) {
                    state.hal = Number(h.dataset.hal) || 1;
                    gambar();
                }
            });
            pane.addEventListener('change', e => {
                if (e.target.classList.contains('an-pilih')) {
                    state.id = e.target.value;
                    state.hal = 1;
                    gambar();
                    return;
                }
                if (!e.target.classList.contains('an-ukuran')) return;
                state.ukuran = Number(e.target.value) || 10;
                state.hal = 1;
                gambar();
            });
            pane.addEventListener('input', e => {
                if (!e.target.classList.contains('an-cari')) return;
                state.q = e.target.value;
                state.hal = 1;
                gambar();
                const kotak = pane.querySelector('.an-cari');
                if (kotak) { kotak.focus(); kotak.setSelectionRange(kotak.value.length, kotak.value.length); }
            });

            gambar();
        };

        document.querySelectorAll('.an-root').forEach(root => {
            if (root.dataset.siap) return;
            root.dataset.siap = '1';
            const reg = ANALISIS_REG[root.dataset.uid];
            delete ANALISIS_REG[root.dataset.uid];
            if (!reg) return;

            mountPane(root.querySelector('.an-pane-utama'), reg.utama);
            mountPane(root.querySelector('.an-pane-admin'), reg.admin);
        });
    }

    function buildAnalisis(a) {
        if (!a) return '';
        const builders = {
            inovasi: analisisInovasi,
            komplain: analisisKomplain,
            persiapan_kelas: analisisPersiapanKelas,
            revenue_perusahaan: analisisRevenuePerusahaan,
            cac: analisisCac,
            target_penjualan: analisisTargetPenjualan,
            biaya_akuisisi_client: analisisBiayaAkuisisiClient,
            kinerja_sales: analisisKinerjaSales,
            penjualan_project: analisisPenjualanProject,
            leads_project: analisisLeadsProject,
            kepuasan_itsm: analisisKepuasanItsm,
            availability: analisisAvailability,
            gap_kompetensi: analisisGapKompetensi,
            gm_pemasukan_kotor: analisisGmPemasukanKotor,
            gm_pemasukan_bersih: analisisGmPemasukanBersih,
            gm_kepuasan: analisisGmKepuasan,
            gm_rasio_biaya: analisisGmRasioBiaya,
            gm_performa_departemen: analisisGmPerformaDepartemen,
            hrd_kegiatan: analisisHrdKegiatan,
            hrd_biaya: analisisHrdBiaya,
            hrd_administrasi: analisisHrdAdministrasi,
            adm_mom: analisisAdmMom,
            adm_akurasi: analisisAdmAkurasi,
            adm_webinar: analisisAdmWebinar,
            perbaikan_kendaraan: analisisPerbaikanKendaraan,
            kontrol_transportasi: analisisKontrolTransportasi,
            kondisi_kendaraan: analisisKondisiKendaraan,
            feedback_berkendara: analisisFeedbackBerkendara,
            ob_kebersihan: analisisObKebersihan,
            ob_tugas: analisisObTugas,
            ah_ketepatan_po: analisisAhKetepatanPo,
            ah_dokumentasi_exam: analisisAhDokumentasiExam,
            itsm_kepuasan_client: analisisItsmKepuasanClient,
            itsm_inovasi: analisisItsmInovasi,
            edu_kurikulum: analisisEduKurikulum,
            edu_knowledge_sharing: analisisEduKnowledgeSharing,
            edu_kontribusi_pelatihan: analisisEduKontribusiPelatihan,
            edu_evaluasi_instruktur: analisisEduEvaluasiInstruktur,
            edu_artikel: analisisEduArtikel,
            fin_outstanding: analisisFinOutstanding,
            fin_inisiatif: analisisFinInisiatif,
            fin_manual_work: analisisFinManualWork,
            fin_laporan_analisis: analisisFinLaporanAnalisis,
            fin_pencairan_sla: analisisFinPencairanSla,
            fin_tagihan: analisisFinTagihan,
            fin_akurasi_masuk: analisisFinAkurasiMasuk,
            prog_kualitas_aplikasi: analisisProgKualitasAplikasi,
            prog_ketepatan_fitur: analisisProgKetepatanFitur,
            ins_kinerja: analisisInsKinerja,
            ins_kepuasan: analisisInsKepuasan,
            ins_upselling: analisisInsUpselling,
            ins_sertifikasi: analisisInsSertifikasi,
            ins_pelatihan: analisisInsPelatihan,
            pa_digital_marketing: analisisPaDigitalMarketing,
            pa_webinar: analisisPaWebinar,
            td_campaign_digital: analisisTdCampaignDigital,
        };
        if (builders[a.tipe]) return (['ob_kebersihan', 'ob_tugas'].includes(a.tipe) ? '' : kotakKesimpulan(CommonExpression(a))) + builders[a.tipe](a);
        const kartu = Array.isArray(a.kartu) ? a.kartu : [];
        const tabel = Array.isArray(a.tabel) ? a.tabel : [];
        const angka = (v) => /^(Rp\s|-?[\d.,]+%?$)/.test(String(v ?? ''));

        const views = tabel.map((t, i) => {
            const kolom = Array.isArray(t.kolom) ? t.kolom : [];
            const baris = Array.isArray(t.baris) ? t.baris : [];
            const kanan = kolom.map((_, j) => j).filter((j) => j > 0 && baris.length > 0 && baris.every((r) => angka(r[j])));
            return { id: 'v' + i, label: t.judul, judul: t.judul, kolom, kanan, baris, warna: NT };
        });

        const header = ringkasBaris(
            [a.judul ? '<span class="fw-semibold">' + esc(a.judul) + '</span>' : null]
                .concat(kartu.map((k) => esc(k.label) + ' <b>' + esc(k.nilai) + '</b>' + (k.sub ? ' · ' + esc(k.sub) : '')))
                .filter(Boolean),
        );

        return views.length ? susunAnalisis(header, views) : `<div class="mt-4">${header}</div>`;
    }

    // ======================================================================
    // KESIMPULAN ANALISIS
    // ======================================================================

    function CommonExpression(a) {
        const d = a.data || {};
        const T = (ok, judul, isi, langkah) => ({ ok, judul, isi, langkah });
        const pct = (v, t) => (t > 0 ? (v / t) * 100 : 0);

        switch (a.tipe) {
            case 'fin_outstanding': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Ketepatan pembayaran outstanding sudah memenuhi target' : 'Ketepatan pembayaran outstanding masih di bawah target',
                    'Sebanyak <b>' +
                        NUM(d.tepat) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> outstanding yang dievaluasi lunas tepat waktu (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Selain itu ada <b>' +
                        NUM(d.on_track) +
                        '</b> item masih berstatus on-track (masa tenggang 6 bulan).',
                    ok ? '' : 'Periksa tab "Terlambat" dan "On-Track" untuk menindaklanjuti tagihan yang mendekati atau melewati jatuh tempo.',
                );
            }
            case 'fin_inisiatif': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Target inisiatif efisiensi keuangan sudah tercapai' : 'Inisiatif efisiensi keuangan masih di bawah target',
                    'Tercatat <b>' +
                        NUM(d.diterapkan) +
                        '</b> inisiatif sudah diterapkan di tahun ' +
                        d.tahun +
                        ' dari target <b>' +
                        NUM(tg) +
                        '</b> (masih ada <b>' +
                        NUM(d.belum_diterapkan) +
                        '</b> inisiatif belum diterapkan).',
                    ok ? '' : 'Dorong implementasi inisiatif yang masih berstatus belum diterapkan dan lengkapi dokumen pendukung.',
                );
            }
            case 'fin_manual_work': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Target pengurangan manual work dan error tercapai' : 'Capaian pengurangan manual work dan error masih di bawah target',
                    'Nilai input manual saat ini <b>' + NUM(pr) + '</b> dari target <b>' + NUM(tg) + '</b> pada tahun ' + d.tahun + '.',
                    ok ? '' : 'Lengkapi capaian dan unggah dokumen pendukung sebagai bukti verifikasi.',
                );
            }
            case 'fin_laporan_analisis': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Target jumlah laporan analisis keuangan sudah tercapai' : 'Jumlah laporan analisis keuangan masih kurang dari target',
                    'Tercatat <b>' + NUM(d.total_laporan) + '</b> laporan analisis keuangan tahun ' + d.tahun + ' dari target <b>' + NUM(tg) + '</b>.',
                    ok ? '' : 'Tambahkan <b>' + NUM(d.sisa_target) + '</b> laporan analisis keuangan lagi untuk memenuhi target tahunan.',
                );
            }
            case 'fin_pencairan_sla': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Ketepatan pencairan biaya operasional memenuhi target SLA' : 'Ketepatan pencairan biaya operasional masih di bawah target SLA',
                    'Sebanyak <b>' +
                        NUM(d.berhasil) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> pengajuan cair dalam ≤ ' +
                        d.sla_hari +
                        ' hari (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Rata-rata waktu pencairan <b>' +
                        NUM(d.rata_hari) +
                        ' hari</b>.',
                    ok ? '' : 'Periksa tab "Gagal SLA (> 7 Hari)" untuk melihat pengajuan yang pencairannya paling lama.',
                );
            }
            case 'fin_tagihan': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Penyelesaian tagihan perusahaan sudah mencapai target' : 'Penyelesaian tagihan perusahaan masih di bawah target',
                    'Sebanyak <b>' +
                        NUM(d.selesai) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> tagihan perusahaan berstatus selesai atau on-time (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>).',
                    ok ? '' : 'Tindak lanjuti tagihan yang belum selesai pada tab "Belum Selesai".',
                );
            }
            case 'fin_akurasi_masuk': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Akurasi pencatatan pemasukan sudah memenuhi target' : 'Akurasi pencatatan pemasukan masih di bawah target',
                    'Sebanyak <b>' +
                        NUM(d.akurat) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> transaksi pemasukan tercatat akurat (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>).',
                    ok ? '' : 'Periksa tab "Tidak Akurat" untuk memperbaiki transaksi yang nilai kotor/pembayarannya belum sesuai.',
                );
            }
            case 'edu_kurikulum': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = tg > 0 ? pr >= tg : pr >= 12;
                return T(
                    ok,
                    ok ? 'Pengembangan kurikulum bulanan sudah sesuai target' : 'Masih ada bulan tanpa penambahan materi kurikulum',
                    'Sepanjang tahun ' +
                        d.tahun +
                        ', tercatat penambahan materi pada <b>' +
                        NUM(d.bulan_aktif) +
                        '</b> dari 12 bulan (total <b>' +
                        NUM(d.total_materi) +
                        '</b> materi).' +
                        (tg > 0 ? ' Target: <b>' + NUM(tg) + '</b> bulan.' : ''),
                    ok ? '' : 'Pastikan pembaruan atau penambahan materi dilakukan rutin di bulan-bulan yang masih kosong.',
                );
            }
            case 'edu_knowledge_sharing': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Target mingguan Knowledge Sharing sudah tercapai' : 'Jumlah minggu Knowledge Sharing masih di bawah target',
                    'Tercatat <b>' +
                        NUM(d.total_sesi) +
                        '</b> sesi Sharing Knowledge di <b>' +
                        NUM(d.minggu_terisi) +
                        '</b> minggu unik tahun ' +
                        d.tahun +
                        ' (target <b>' +
                        NUM(tg) +
                        '</b> minggu).',
                    ok ? '' : 'Jadwalkan sesi Sharing Knowledge secara konsisten di minggu-minggu yang masih kosong.',
                );
            }
            case 'edu_kontribusi_pelatihan': {
                const pr = +d.progress || 0,
                    ok = pr >= 100;
                return T(
                    ok,
                    ok ? 'Target kontribusi 357 kelas internal sudah tercapai' : 'Kontribusi kelas internal baru ' + PCF(pr) + ' dari target',
                    'Tercatat <b>' +
                        NUM(d.internal) +
                        '</b> kelas internal dari target <b>' +
                        NUM(d.target_kelas) +
                        '</b> kelas di tahun ' +
                        d.tahun +
                        ' (selain itu ada <b>' +
                        NUM(d.freelance) +
                        '</b> kelas freelance/OL).',
                    ok ? '' : 'Masih kurang <b>' + NUM(d.sisa_target) + '</b> kelas internal lagi untuk mencapai target tahunan.',
                );
            }
            case 'edu_evaluasi_instruktur': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Keaktifan pengisian aktivitas instruktur sudah memenuhi target' : 'Keaktifan harian instruktur masih di bawah target',
                    'Tingkat keaktifan harian rata-rata <b>' +
                        PCF(pr) +
                        '</b> (target <b>' +
                        PCF(tg) +
                        '</b>) dari <b>' +
                        NUM(d.jumlah_instruktur) +
                        '</b> instruktur selama <b>' +
                        NUM(d.total_hari_kerja) +
                        '</b> hari kerja efektif.',
                    ok ? '' : 'Periksa tab "Per Instruktur" dan "Hari Kerja" untuk menindaklanjuti instruktur atau hari dengan pengisian aktivitas rendah.',
                );
            }
            case 'edu_artikel': {
                const pr = +d.progress || 0,
                    ok = pr >= 100;
                return T(
                    ok,
                    ok ? 'Target 24 artikel Education sudah tercapai' : 'Pembuatan artikel baru ' + PCF(pr) + ' dari target 24 artikel',
                    'Tercatat <b>' +
                        NUM(d.total_artikel) +
                        '</b> artikel dari <b>' +
                        NUM(d.jumlah_penulis) +
                        '</b> penulis divisi Education pada tahun ' +
                        d.tahun +
                        '.',
                    ok ? '' : 'Masih kurang <b>' + NUM(d.sisa_target) + '</b> artikel lagi untuk memenuhi target 24 artikel/tahun.',
                );
            }
            case 'perbaikan_kendaraan': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Penyelesaian perbaikan kendaraan sudah mencapai target' : 'Penyelesaian perbaikan kendaraan masih di bawah target',
                    'Sebanyak <b>' +
                        NUM(d.selesai) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> perbaikan kendaraan tahun ' +
                        d.tahun +
                        ' sudah berstatus Selesai (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Masih ada <b>' +
                        NUM(d.belum) +
                        '</b> perbaikan yang belum selesai.',
                    ok ? '' : 'Prioritaskan perbaikan yang paling lama menunggu pada tab "Belum Selesai".',
                );
            }
            case 'kontrol_transportasi': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Pengeluaran transportasi masih terkendali sesuai budget' : 'Pengeluaran transportasi sering melewati budget mingguan',
                    'Dari <b>' +
                        NUM(d.total_minggu) +
                        '</b> minggu di tahun ' +
                        d.tahun +
                        ', sebanyak <b>' +
                        NUM(d.aman) +
                        '</b> minggu masih aman di dalam budget (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Total biaya terpakai <b>' +
                        RPF(d.total_terpakai) +
                        '</b>.',
                    ok ? '' : 'Periksa minggu yang melewati budget pada tab "Minggu Lewat Budget" untuk evaluasi pengeluaran.',
                );
            }
            case 'kondisi_kendaraan': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Pelaporan kondisi kendaraan mingguan sudah mencapai target' : 'Pelaporan kondisi kendaraan mingguan masih di bawah target',
                    'Dari <b>' +
                        NUM(d.total_minggu) +
                        '</b> minggu yang diperiksa, terdapat laporan di <b>' +
                        NUM(d.tepat) +
                        '</b> minggu (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>) dan <b>' +
                        NUM(d.tidak) +
                        '</b> minggu tanpa laporan.',
                    ok ? '' : 'Pastikan pemeriksaan kondisi kendaraan rutin diisi minimal satu kali setiap minggu.',
                );
            }
            case 'feedback_berkendara': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Kepuasan kenyamanan berkendara sudah mencapai target' : 'Kepuasan kenyamanan berkendara masih di bawah target',
                    'Sebanyak <b>' +
                        NUM(d.puas) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> responden tahun ' +
                        d.tahun +
                        ' memberi skor ≥ 3,5 (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Rata-rata skor <b>' +
                        NUM(d.rata) +
                        ' / 4</b>.',
                    ok ? '' : 'Periksa bulan dengan kepuasan rendah pada tab "Per Bulan" dan "Semua Responden".',
                );
            }
            case 'itsm_kepuasan_client': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Kepuasan client ITSM sudah mencapai target' : 'Kepuasan client ITSM masih di bawah target',
                    'Sebanyak <b>' +
                        NUM(d.puas) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> responden tahun ' +
                        d.tahun +
                        ' memberi rata-rata skor 3,0 ke atas (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Rata-rata keseluruhan <b>' +
                        NUM(d.avg) +
                        ' / 4</b>.',
                    ok
                        ? ''
                        : 'Periksa tab "Per Indikator" dan "Semua Responden" untuk melihat indikator F1–F5 atau P1 yang paling sering mendapat nilai rendah.',
                );
            }
            case 'itsm_inovasi': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Target adaptasi inovasi Divisi ITSM tercapai' : 'Adaptasi inovasi Divisi ITSM masih di bawah target',
                    'Tercatat <b>' +
                        NUM(d.total_ide) +
                        '</b> ide inovasi pada <b>' +
                        NUM(d.total_hari) +
                        '</b> hari aktif sepanjang tahun ' +
                        d.tahun +
                        ' dengan capaian <b>' +
                        PCF(pr) +
                        '</b> (target <b>' +
                        PCF(tg) +
                        '</b>).',
                    ok ? '' : 'Dorong pencatatan ide inovasi baru dan lengkapi deskripsi setiap ide.',
                );
            }
            case 'ah_ketepatan_po': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                const tertahan = (+d.belum_upload || 0) + (+d.tanpa_training || 0);
                return T(
                    ok,
                    ok ? 'Ketepatan waktu PO sudah mencapai target' : 'Ketepatan waktu PO masih di bawah target',
                    'Rata-rata skor ketepatan PO tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        PCF(pr) +
                        '</b> dari <b>' +
                        NUM(d.dihitung) +
                        '</b> PO yang sudah dinilai (target <b>' +
                        PCF(tg) +
                        '</b>).' +
                        (tertahan > 0
                            ? ' Selain itu, ada <b>' +
                              NUM(tertahan) +
                              '</b> PO yang belum bisa dinilai (' +
                              NUM(d.belum_upload) +
                              ' belum upload dan ' +
                              NUM(d.tanpa_training) +
                              ' belum ada jadwal training).'
                            : ''),
                    ok
                        ? ''
                        : 'Fokuskan tindak lanjut pada PO dengan skor terendah di tab "Semua PO", lalu lengkapi PO yang tertahan di tab "Belum Upload" dan "Tanpa Jadwal Training".',
                );
            }
            case 'ah_dokumentasi_exam': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                const parsial = (+d.hanya_skor || 0) + (+d.hanya_dok || 0);
                return T(
                    ok,
                    ok ? 'Cakupan dokumentasi exam sudah mencapai target' : 'Cakupan dokumentasi exam masih di bawah target',
                    'Dari <b>' +
                        NUM(d.total_registrasi) +
                        '</b> registrasi exam tahun ' +
                        d.tahun +
                        ', tercatat <b>' +
                        NUM(d.total_dokumentasi) +
                        '</b> dokumentasi valid (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Yang benar-benar lengkap (ada skor sekaligus file) sebanyak <b>' +
                        NUM(d.keduanya) +
                        '</b> catatan (<b>' +
                        PCF(d.rasio_lengkap_penuh) +
                        '</b> dari registrasi).',
                    ok && parsial === 0 && (+d.tanpa_keduanya || 0) === 0
                        ? ''
                        : 'Lengkapi catatan yang masih kosong atau baru terisi sebagian pada tab "Perlu Dilengkapi (Kosong & Parsial)".',
                );
            }
            case 'revenue_perusahaan': {
                const tg = +d.target || 0,
                    b = +d.progress || 0,
                    p = pct(b, tg);
                return T(
                    p >= 100,
                    p >= 100 ? 'Target pendapatan sudah tercapai' : 'Pendapatan baru ' + PCF(p) + ' dari target',
                    'Total pendapatan bersih tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        RPF(b) +
                        '</b>, targetnya <b>' +
                        RPF(tg) +
                        '</b>.' +
                        (p < 100 ? ' Masih kurang <b>' + RPF(tg - b) + '</b>.' : ''),
                    p < 100 ? 'Tambah penjualan baru dan pastikan semua transaksi sudah divalidasi, karena yang belum divalidasi tidak ikut dihitung.' : '',
                );
            }
            case 'target_penjualan': {
                const tg = +d.target_efektif || 0,
                    r = +d.total_sales || 0,
                    p = pct(r, tg);
                return T(
                    p >= 100,
                    p >= 100 ? 'Target penjualan sudah tercapai' : 'Penjualan baru ' + PCF(p) + ' dari target',
                    'Penjualan tahun ' +
                        d.tahun +
                        ' sebesar <b>' +
                        RPF(r) +
                        '</b> dari target <b>' +
                        RPF(tg) +
                        '</b>.' +
                        (p < 100 ? ' Kurang <b>' + RPF(tg - r) + '</b>.' : ''),
                    p < 100 ? 'Cek apakah ada penjualan yang belum divalidasi, lalu kejar sisa target.' : '',
                );
            }
            case 'penjualan_project': {
                const tg = +d.target || 0,
                    r = +d.progress || 0,
                    p = pct(r, tg);
                return T(
                    p >= 100,
                    p >= 100 ? 'Target penjualan project tercapai' : 'Penjualan project baru ' + PCF(p) + ' dari target',
                    'Nilai project yang sudah deal (berhasil dimenangkan) adalah <b>' +
                        RPF(r) +
                        '</b> dari <b>' +
                        (+d.jumlah_won || 0) +
                        '</b> project, targetnya <b>' +
                        RPF(tg) +
                        '</b>.',
                    p < 100 ? 'Tindak lanjuti calon project yang belum deal.' : '',
                );
            }
            case 'leads_project': {
                const tg = +d.target || 0,
                    r = +d.progress || 0,
                    p = pct(r, tg);
                return T(
                    p >= 100,
                    p >= 100 ? 'Jumlah calon project sudah mencapai target' : 'Calon project baru ' + PCF(p) + ' dari target',
                    'Ada <b>' +
                        NUM(r) +
                        '</b> calon project (lead) tahun ' +
                        d.tahun +
                        ', targetnya <b>' +
                        NUM(tg) +
                        '</b>. Semua calon project dihitung, termasuk yang akhirnya gagal.',
                    p < 100 ? 'Perbanyak calon project baru.' : '',
                );
            }
            case 'cac':
            case 'biaya_akuisisi_client': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Biaya mendapatkan klien masih terkendali' : 'Terlalu banyak transaksi dengan biaya tinggi',
                    'Dari <b>' +
                        NUM(d.total) +
                        '</b> transaksi, <b>' +
                        NUM(d.berhasil) +
                        '</b> memiliki biaya wajar (tidak lebih dari <b>' +
                        (+d.batas || 10) +
                        '%</b> dari nilai penjualan). Persentasenya <b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>.',
                    ok ? '' : 'Lihat tab "Transaksi Biaya Tinggi" dan tekan biaya terbesarnya.',
                );
            }
            case 'kinerja_sales': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Aktivitas sales sudah sesuai target' : 'Aktivitas sales masih di bawah target',
                    'Rata-rata sales mencatat aktivitas di <b>' +
                        PCF(pr) +
                        '</b> dari seluruh hari kerja (Senin sampai Jumat). Targetnya <b>' +
                        PCF(tg) +
                        '</b>. Jumlah sales: <b>' +
                        (+d.jumlah_sales || 0) +
                        '</b>.',
                    ok ? '' : 'Ingatkan sales untuk mencatat aktivitas harian. Lihat tab "Peta Keaktifan" untuk melihat siapa dan bulan apa yang rendah.',
                );
            }
            case 'persiapan_kelas': {
                const tg = +d.target || 0,
                    tot = +d.total_kelas || 0,
                    tun = +d.tuntas || 0,
                    pr = pct(tun, tot);
                const aneh = tun > tot;
                return T(
                    !aneh && pr >= tg,
                    aneh ? 'Angka perlu dicek oleh tim data' : pr >= tg ? 'Persiapan kelas sudah sesuai target' : 'Persiapan kelas belum sesuai target',
                    aneh
                        ? 'Jumlah kelas tuntas (<b>' +
                              tun +
                              '</b>) lebih banyak dari jumlah seluruh kelas (<b>' +
                              tot +
                              '</b>). Ini tidak mungkin, kemungkinan ada data yang terhitung ganda.'
                        : '<b>' + tun + '</b> dari <b>' + tot + '</b> kelas sudah lengkap persiapannya (<b>' + PCF(pr) + '</b>), target <b>' + tg + '%</b>.',
                    aneh ? 'Minta tim IT memeriksa perhitungan jumlah kelas.' : pr < tg ? 'Lengkapi checklist pada tab "Belum Tuntas".' : '',
                );
            }
            case 'komplain': {
                const tg = +d.target || 0,
                    tot = +d.total || 0,
                    pr = pct(+d.tepat || 0, tot),
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Komplain ditangani tepat waktu' : 'Banyak komplain yang terlambat ditangani',
                    'Dari <b>' +
                        tot +
                        '</b> komplain, <b>' +
                        (+d.tepat || 0) +
                        '</b> selesai di hari yang sama (<b>' +
                        PCF(pr) +
                        '</b>). Target <b>' +
                        tg +
                        '%</b>.' +
                        ((+d.belum || 0) > 0 ? ' Masih ada <b>' + d.belum + '</b> komplain yang belum selesai.' : ''),
                    ok ? '' : 'Selesaikan komplain yang masih terbuka dan tangani komplain baru di hari yang sama.',
                );
            }
            case 'inovasi': {
                const tg = +d.target || 0,
                    cp = +d.capaian || 0,
                    ok = cp >= tg;
                return T(
                    ok,
                    ok ? 'Target inovasi tercapai' : 'Target inovasi belum tercapai',
                    'Inovasi yang sudah dilaporkan: <b>' +
                        NUM(cp) +
                        '</b> dari target <b>' +
                        NUM(tg) +
                        '</b>. Angka ini diisi manual.' +
                        (d.ada_nilai && !d.ada_dokumen ? ' Dokumen buktinya belum diunggah.' : ''),
                    !d.ada_dokumen ? 'Unggah dokumen bukti inovasi.' : '',
                );
            }
            case 'kepuasan_itsm': {
                const tg = +d.target || 0,
                    tot = +d.total || 0,
                    pr = pct(+d.puas || 0, tot),
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Mayoritas peserta puas' : 'Tingkat kepuasan peserta di bawah target',
                    'Dari <b>' +
                        NUM(tot) +
                        '</b> peserta yang mengisi survei, <b>' +
                        NUM(d.puas) +
                        '</b> puas (<b>' +
                        PCF(pr) +
                        '</b>). Target <b>' +
                        PCF(tg) +
                        '</b>.',
                    ok ? '' : 'Lihat bulan dengan kepuasan terendah dan pertanyaan yang sering dijawab rendah.',
                );
            }
            case 'availability': {
                const tg = +d.target || 0,
                    tot = +d.total || 0,
                    pr = pct(+d.up || 0, tot),
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Sistem cukup stabil' : 'Sistem sering tidak bisa diakses',
                    'Sistem diperiksa <b>' +
                        NUM(tot) +
                        '</b> kali dan bisa diakses <b>' +
                        PCF(pr) +
                        '</b> dari waktu itu. Target <b>' +
                        PCF(tg) +
                        '</b>. Gangguan tercatat <b>' +
                        (+d.jumlah_gangguan || 0) +
                        '</b> kali.',
                    ok ? '' : 'Lihat bagian "Gangguan terpanjang" dan "Sistem paling bermasalah".',
                );
            }
            case 'gap_kompetensi': {
                const tg = +d.target || 0,
                    g = +d.gap_tim || 0,
                    ok = g <= tg;
                return T(
                    ok,
                    ok ? 'Kemampuan tim sudah mendekati standar' : 'Kemampuan tim masih jauh dari standar',
                    'Selisih antara kemampuan tim dan standar adalah <b>' +
                        PCF(g) +
                        '</b>. Selisih ini <b>tidak boleh lebih dari ' +
                        PCF(tg) +
                        '</b>, jadi makin kecil makin baik.' +
                        ((d.belum || []).length ? ' Ada <b>' + d.belum.length + '</b> anggota yang belum dinilai.' : ''),
                    ok ? '' : 'Beri pelatihan untuk anggota dengan selisih terbesar.',
                );
            }
            case 'gm_pemasukan_kotor': {
                const tg = +d.target || 0,
                    r = +d.progress || 0,
                    p = pct(r, tg),
                    bv = d.belum_validasi || {};
                return T(
                    p >= 100,
                    p >= 100 ? 'Target pemasukan kotor sudah tercapai' : 'Pemasukan kotor baru ' + PCF(p) + ' dari target',
                    'Total penjualan kotor yang sudah divalidasi tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        RPF(r) +
                        '</b>, targetnya <b>' +
                        RPF(tg) +
                        '</b>.' +
                        (p < 100 ? ' Masih kurang <b>' + RPF(tg - r) + '</b>.' : '') +
                        ((+bv.jumlah || 0) > 0
                            ? ' Ada <b>' +
                              NUM(bv.jumlah) +
                              '</b> transaksi berjalan senilai <b>' +
                              RPF(bv.nilai) +
                              '</b> yang belum divalidasi dan belum ikut dihitung.'
                            : ''),
                    p < 100 ? 'Validasi transaksi yang tertunda di menu Approval Pendapatan, lalu kejar sisa target.' : '',
                );
            }
            case 'gm_pemasukan_bersih': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Margin pemasukan bersih sudah mencapai target' : 'Margin pemasukan bersih di bawah target',
                    'Nilai laporan analisis keuangan tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        RPF(d.nominal) +
                        '</b> dari pemasukan kotor <b>' +
                        RPF(d.laba_kotor) +
                        '</b>, atau <b>' +
                        PCF(pr) +
                        '</b>. Target <b>' +
                        PCF(tg) +
                        '</b>.',
                    ok ? '' : 'Pastikan laporan setiap bulan sudah diunggah, lalu periksa bulan dengan margin terendah.',
                );
            }
            case 'gm_kepuasan': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Mayoritas sesi pelatihan dinilai puas' : 'Sesi yang dinilai puas masih di bawah target',
                    '<b>' +
                        NUM(d.puas) +
                        '</b> dari <b>' +
                        NUM(d.total_sesi) +
                        '</b> sesi pelatihan mendapat skor ' +
                        NUM(d.batas) +
                        ' ke atas (<b>' +
                        PCF(pr) +
                        '</b>). Target <b>' +
                        PCF(tg) +
                        '</b>.',
                    ok ? '' : 'Buka tab "Sesi Skor Rendah" dan tinjau materi atau instruktur yang paling sering muncul.',
                );
            }
            case 'gm_rasio_biaya': {
                const tg = +d.target || 0,
                    r = +d.rasio || 0,
                    ok = r <= tg;
                return T(
                    ok,
                    ok ? 'Biaya operasional masih dalam batas' : 'Biaya operasional melewati batas',
                    'Biaya operasional <b>' +
                        RPF(d.biaya) +
                        '</b> adalah <b>' +
                        PCF(r) +
                        '</b> dari pemasukan kotor. Batasnya <b>' +
                        PCF(tg) +
                        '</b>, jadi ' +
                        (ok ? 'masih tersisa ruang <b>' + RPF(d.ruang) + '</b>.' : 'sudah melewati batas sebesar <b>' + RPF(Math.abs(d.ruang)) + '</b>.'),
                    ok ? '' : 'Lihat kode biaya terbesar pada tab "Kode Biaya" dan tekan pos yang paling besar.',
                );
            }
            case 'gm_performa_departemen': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Rata-rata KPI departemen sudah sesuai target' : 'Rata-rata KPI departemen masih di bawah target',
                    'Rata-rata capaian KPI antar divisi adalah <b>' +
                        PCF(pr) +
                        '</b>. Hanya KPI yang memiliki perhitungan otomatis yang dihitung, sedangkan <b>' +
                        NUM((d.dilewati || []).length) +
                        '</b> KPI dilewati.',
                    ok ? '' : 'Mulai dari divisi dengan rata-rata terendah pada tab "Per Divisi".',
                );
            }
            case 'hrd_kegiatan': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Kehadiran kegiatan sudah sesuai target' : 'Banyak kegiatan yang kehadirannya kurang',
                    '<b>' +
                        NUM(d.lolos) +
                        '</b> dari <b>' +
                        NUM(d.total) +
                        '</b> kegiatan tahun ' +
                        d.tahun +
                        ' dihadiri minimal 80% peserta (<b>' +
                        PCF(pr) +
                        '</b>). Target <b>' +
                        PCF(tg) +
                        '</b>.' +
                        ((+d.tanpa_peserta || 0) > 0
                            ? ' Ada <b>' + NUM(d.tanpa_peserta) + '</b> kegiatan tanpa daftar peserta yang tetap ikut dihitung dan menurunkan capaian.'
                            : ''),
                    ok ? '' : 'Buka tab "Kegiatan Tidak Lolos" dan lengkapi daftar peserta pada kegiatan yang masih kosong.',
                );
            }
            case 'hrd_biaya': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                const rendah = (d.komponen || []).filter((k) => k.skor < (+d.maks || 25)).map((k) => k.nama.toLowerCase());
                return T(
                    ok,
                    ok ? 'Pengelolaan data biaya karyawan sudah sesuai target' : 'Pengelolaan data biaya karyawan belum sesuai target',
                    'Skor total <b>' +
                        NUM(pr) +
                        '</b> dari 100 (target <b>' +
                        NUM(tg) +
                        '</b>). Skor ini jumlah empat komponen yang masing-masing maksimal ' +
                        NUM(d.maks) +
                        '.' +
                        (rendah.length ? ' Komponen yang belum penuh: <b>' + esc(rendah.join(', ')) + '</b>.' : ''),
                    ok ? '' : 'Lengkapi komponen yang belum penuh. Nama karyawan yang datanya kosong ada di tab masing-masing.',
                );
            }
            case 'hrd_administrasi': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg,
                    s = d.sebaran || {};
                const belum = (+s.belum_aktif || 0) + (+s.belum_lewat || 0);
                return T(
                    ok,
                    ok ? 'Tugas administrasi diselesaikan tepat waktu' : 'Banyak tugas administrasi terlambat atau belum selesai',
                    'Dari <b>' +
                        NUM(d.total) +
                        '</b> tugas tahun ' +
                        d.tahun +
                        ', <b>' +
                        NUM(s.tepat) +
                        '</b> selesai tepat waktu dan <b>' +
                        NUM(belum) +
                        '</b> belum selesai (<b>' +
                        NUM(s.belum_lewat) +
                        '</b> sudah lewat tenggat). Skor rata-rata <b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>.',
                    ok ? '' : 'Selesaikan tugas yang sudah lewat tenggat lebih dulu. Daftarnya ada di tab "Belum Selesai".',
                );
            }
            case 'adm_mom': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg,
                    s = d.slot || {};
                const kena = (+s.langsung || 0) + (+s.backup || 0);
                return T(
                    ok,
                    ok ? 'Laporan MoM sudah sesuai target' : 'Laporan MoM masih di bawah target',
                    'Meeting wajib Senin, Rabu, Jumat terpenuhi <b>' +
                        NUM(kena) +
                        '</b> dari <b>' +
                        NUM(+s.wajib || 0) +
                        '</b> slot (<b>' +
                        PCF(pr) +
                        '</b>), target <b>' +
                        PCF(tg) +
                        '</b>. <b>' +
                        NUM(+s.backup || 0) +
                        '</b> slot di antaranya ditutup MoM client.',
                    ok ? '' : 'Finalkan MoM yang masih draft dan lengkapi hari wajib yang kosong. Daftarnya ada di tab "Slot Kosong".',
                );
            }
            case 'adm_akurasi': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg,
                    r = d.ringkasan || {};
                return T(
                    ok,
                    ok ? 'Data penjualan Sales dan Finance sudah selaras' : 'Masih banyak data Sales dan Finance yang belum selaras',
                    'Dari <b>' +
                        NUM(r.total) +
                        '</b> RKM yang sudah terdata, <b>' +
                        NUM(r.sama) +
                        '</b> persis sama (<b>' +
                        PCF(pr) +
                        '</b>), target <b>' +
                        PCF(tg) +
                        '</b>. Ada <b>' +
                        NUM(r.selisih) +
                        '</b> RKM dengan selisih angka dan <b>' +
                        NUM((+r.hanya_sales || 0) + (+r.hanya_finance || 0) + (+r.belum_keduanya || 0)) +
                        '</b> RKM yang belum lengkap di salah satu sisi.',
                    ok ? '' : 'Mulai dari tab "Kolom Berbeda" untuk tahu kolom yang paling sering salah, lalu lengkapi RKM di tab "Belum Lengkap".',
                );
            }
            case 'adm_webinar': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                const kosong = Math.max(0, (+d.total_webinar || 0) - (+d.terisi || 0));
                return T(
                    ok,
                    ok ? 'Data peserta webinar sudah terisi sesuai target' : 'Masih ada webinar yang belum diisi data pesertanya',
                    '<b>' +
                        NUM(d.terisi) +
                        '</b> dari <b>' +
                        NUM(d.total_webinar) +
                        '</b> webinar sampai bulan berjalan sudah ada pesertanya (<b>' +
                        PCF(pr) +
                        '</b>), target <b>' +
                        PCF(tg) +
                        '</b>. Total peserta tercatat <b>' +
                        NUM(d.total_peserta) +
                        '</b>.',
                    ok || kosong === 0 ? '' : 'Isi peserta untuk ' + kosong + ' webinar yang masih kosong. Daftarnya ada di tab "Belum Diisi".',
                );
            }
            case 'prog_kualitas_aplikasi': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= 100;
                return T(
                    ok,
                    ok ? 'Kualitas aplikasi dan kecepatan perbaikan bug sudah mencapai target' : 'Kualitas aplikasi masih di bawah target',
                    'Skor kualitas gabungan tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        NUM(d.skor_kualitas) +
                        '</b> dari target <b>' +
                        NUM(tg) +
                        '</b> (capaian <b>' +
                        PCF(pr) +
                        '</b>). Terdiri dari 50% rasio Request vs Bug (<b>' +
                        PCF(d.skor_rasio) +
                        '</b>) dan 50% kecepatan perbaikan bug (<b>' +
                        PCF(d.rata_skor_error) +
                        '</b>).',
                    ok ? '' : 'Periksa pilar dengan nilai lebih rendah dan tindak lanjuti tiket bug berdurasi lama pada tab "Semua Tiket Error".',
                );
            }
            case 'prog_ketepatan_fitur': {
                const tg = +d.target || 0,
                    rel = +d.realisasi_persen || 0,
                    ok = rel >= tg;
                return T(
                    ok,
                    ok ? 'Ketepatan waktu penyelesaian fitur sudah mencapai target SLA' : 'Ketepatan waktu penyelesaian fitur masih di bawah target SLA',
                    'Sebanyak <b>' +
                        NUM(d.sla_met_count) +
                        '</b> dari <b>' +
                        NUM(d.total_ticket) +
                        '</b> tiket selesai tahun ' +
                        d.tahun +
                        ' memenuhi batas waktu SLA (<b>' +
                        PCF(rel) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>). Rata-rata waktu penyelesaian <b>' +
                        NUM(d.average_resolution_hours) +
                        ' jam kerja</b>.',
                    ok
                        ? ''
                        : 'Evaluasi tiket yang melampaui batas waktu pada tab "Tiket Melewati SLA" dan prioritaskan level prioritas dengan kepatuhan terendah.',
                );
            }
            case 'ins_kinerja': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Utilisasi jam kerja instruktur sudah mencapai target' : 'Utilisasi jam kerja instruktur masih di bawah target',
                    'Rata-rata jam aktif tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        NUM(d.jam_aktif_rata) +
                        ' jam</b> dari target <b>' +
                        NUM(d.target_jam) +
                        ' jam</b> (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>).',
                    ok ? '' : 'Periksa hari kosong tanpa catatan aktivitas dan lengkapi pengisian ActivityInstruktur.',
                );
            }
            case 'ins_kepuasan': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Kepuasan peserta terhadap instruktur sudah mencapai target' : 'Kepuasan peserta terhadap instruktur masih di bawah target',
                    'Rata-rata skor pengajaran tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        NUM(d.rata_skor) +
                        ' / 4</b> (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>) dari <b>' +
                        NUM(d.total_responden) +
                        '</b> responden. Sebanyak <b>' +
                        NUM(d.puas) +
                        '</b> responden memberi skor ≥ 3,5.',
                    ok ? '' : 'Tinjau indikator I1–I8 dengan nilai rata-rata terendah untuk fokus perbaikan metode mengajar.',
                );
            }
            case 'ins_upselling': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Pengisian rekomendasi lanjutan materi sudah mencapai target' : 'Pengisian rekomendasi lanjutan materi masih di bawah target',
                    'Dari <b>' +
                        NUM(d.total_kelas) +
                        '</b> kelas selesai tahun ' +
                        d.tahun +
                        ', sebanyak <b>' +
                        NUM(d.sudah_rekomendasi) +
                        '</b> kelas sudah memiliki rekomendasi lanjutan (<b>' +
                        PCF(pr) +
                        '</b>, target <b>' +
                        PCF(tg) +
                        '</b>).',
                    ok ? '' : 'Lengkapi catatan rekomendasi pada <b>' + NUM(d.belum_rekomendasi) + '</b> kelas di tab "Belum Ada Rekomendasi".',
                );
            }
            case 'ins_sertifikasi': {
                const tg = d.untuk_person ? +d.target || 0 : +d.total_peserta || 0;
                const pr = +d.progress || 0,
                    ok = tg > 0 && pr >= tg;
                return T(
                    ok,
                    ok ? 'Target sertifikasi kompetensi internal sudah tercapai' : 'Masih ada instruktur yang belum memenuhi sertifikasi aktif',
                    d.untuk_person
                        ? 'Tercatat <b>' +
                              NUM(d.total_sertifikat_aktif) +
                              '</b> sertifikasi aktif di tahun ' +
                              d.tahun +
                              ' (capaian <b>' +
                              NUM(pr) +
                              '</b> dari target <b>' +
                              NUM(d.target) +
                              '</b>).'
                        : 'Sebanyak <b>' +
                              NUM(d.sudah_bersertifikat) +
                              '</b> dari <b>' +
                              NUM(d.total_peserta) +
                              '</b> instruktur memiliki sertifikasi aktif di tahun ' +
                              d.tahun +
                              ' (total <b>' +
                              NUM(d.total_sertifikat_aktif) +
                              '</b> sertifikat).',
                    ok ? '' : 'Prioritaskan sertifikasi bagi instruktur pada tab "Per Instruktur" yang masih berstatus Belum Punya.',
                );
            }
            case 'ins_pelatihan': {
                const tg = d.untuk_person ? +d.target || 0 : +d.total_peserta || 0;
                const pr = +d.progress || 0,
                    ok = tg > 0 && pr >= tg;
                return T(
                    ok,
                    ok ? 'Target pelatihan kompetensi eksternal sudah tercapai' : 'Pelatihan kompetensi eksternal belum memenuhi target',
                    d.untuk_person
                        ? 'Tercatat <b>' +
                              NUM(d.total_pelatihan) +
                              '</b> pelatihan eksternal selesai tahun ' +
                              d.tahun +
                              ' (capaian <b>' +
                              NUM(pr) +
                              '</b> dari target <b>' +
                              NUM(d.target) +
                              '</b>).'
                        : 'Sebanyak <b>' +
                              NUM(d.tercapai_orang) +
                              '</b> dari <b>' +
                              NUM(d.total_peserta) +
                              '</b> instruktur memenuhi target minimal <b>' +
                              NUM(d.target) +
                              '</b> pelatihan eksternal tahun ' +
                              d.tahun +
                              ' (total <b>' +
                              NUM(d.total_pelatihan) +
                              '</b> pelatihan).',
                    ok ? '' : 'Jadwalkan pelatihan eksternal bagi instruktur yang masih memiliki kekurangan pada tab "Per Instruktur".',
                );
            }
            case 'pa_digital_marketing': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = tg > 0 ? pr >= tg : pr >= 4;
                return T(
                    ok,
                    ok
                        ? 'Konsistensi kolaborasi digital marketing per kuartal sudah mencapai target'
                        : 'Masih ada kuartal tanpa catatan kolaborasi digital marketing',
                    'Sepanjang tahun ' +
                        d.tahun +
                        ', tercatat <b>' +
                        NUM(d.total_kolaborator) +
                        '</b> kolaborator pada <b>' +
                        NUM(d.kuartal_terisi) +
                        '</b> dari 4 kuartal (target <b>' +
                        NUM(tg) +
                        '</b> kuartal).',
                    ok ? '' : 'Jadwalkan penambahan kolaborator pada kuartal yang masih kosong agar konsistensi kuartalan terpenuhi.',
                );
            }
            case 'pa_webinar': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Target pelaksanaan webinar tahunan sudah tercapai' : 'Pelaksanaan webinar baru ' + PCF(d.persen_target) + ' dari target',
                    'Tercatat <b>' +
                        NUM(pr) +
                        '</b> pelaksanaan webinar dari target <b>' +
                        NUM(tg) +
                        '</b> webinar di tahun ' +
                        d.tahun +
                        ', tersebar di <b>' +
                        NUM(d.kuartal_terisi) +
                        '</b> dari 4 kuartal.',
                    ok ? '' : 'Masih kurang <b>' + NUM(d.sisa_target) + '</b> webinar lagi untuk mencapai target tahunan.',
                );
            }
            case 'td_campaign_digital': {
                const tg = +d.target || 0,
                    pr = +d.progress || 0,
                    ok = pr >= tg;
                return T(
                    ok,
                    ok ? 'Konsistensi dan produktivitas campaign digital sudah mencapai target' : 'Konsistensi campaign digital masih di bawah target',
                    'Skor gabungan tahun ' +
                        d.tahun +
                        ' adalah <b>' +
                        PCF(pr) +
                        '</b> (target <b>' +
                        PCF(tg) +
                        '</b>), terdiri dari 60% Konsistensi Mingguan (<b>' +
                        PCF(d.consistency_score) +
                        '</b>) dan 40% Produktivitas Tahunan (<b>' +
                        PCF(d.productivity_score) +
                        '</b>). Total <b>' +
                        NUM(d.total_konten) +
                        '</b> konten tayang dari target <b>' +
                        NUM(d.target_total_konten) +
                        '</b> konten.',
                    ok ? '' : 'Fokuskan pemenuhan minimal 3 konten per minggu pada minggu yang masih kurang atau kosong di tab "Minggu Belum Memenuhi Target".',
                );
            }
            default:
                return null;
        }
    }

    const kotakKesimpulan = (k) =>
        !k
            ? ''
            : `<div class="rounded-4 p-3 mb-3" style="background:${k.ok ? '#f5f7ff' : '#fff5f6'};border:1px solid ${k.ok ? '#c7d2fe' : '#fecdd3'};">
        <div class="fw-semibold mb-1">${k.ok ? '✓' : '!'} ${esc(k.judul)}</div>
        <div class="small">${k.isi}</div>
        ${k.langkah ? `<div class="small mt-2"><b>Yang perlu dilakukan:</b> ${esc(k.langkah)}</div>` : ''}
    </div>`;

    // ======================================================================
    // ANALISIS: GENERAL MANAGER
    // ======================================================================

    function analisisGmPemasukanKotor(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const total = Number(d.progress) || 0;
        const bb = Number(d.bulan_berjalan) || 0;
        const sisaBulan = Math.max(0, 12 - bb);
        const c = tone(skorOf(total, target));
        const perBulan = d.per_bulan || {};
        const dataBulan = (m) => perBulan[bulanKey(tahun, m)] || { transaksi: 0, kotor: 0, bersih: 0 };
        const sb = d.sumber || {};
        const bv = sb.belum_valid || {};
        const bvr = d.belum_validasi || {};
        const kp = d.komponen || {};
        const ya = { h: uxPill('Ya', 'ok') };
        const tidak = { h: uxPill('Tidak', 'net') };

        const targetIdeal = target > 0 ? (bb / 12) * target : 0;
        const selisihLaju = total - targetIdeal;
        const sisa = Math.max(0, target - total);
        const perluPerBulan = sisaBulan > 0 ? sisa / sisaBulan : 0;
        const statusTipe = total >= target ? 'ok' : (selisihLaju >= 0 ? 'ok' : (total >= targetIdeal * 0.8 ? 'warn' : 'bad'));

        const bulanAktif = BULAN.map((nm, i) => ({ nama: nm, val: Number(dataBulan(i + 1).kotor) || 0 })).filter((x, i) => i < bb || x.val > 0);
        const sortedBln = bulanAktif.slice().sort((x, y) => y.val - x.val);
        const terkuat = sortedBln[0];
        const terlemah = sortedBln[sortedBln.length - 1];
        const teksTren = terkuat
            ? `Bulan terkuat: <b>${esc(terkuat.nama)}</b> (${RPF(terkuat.val)})` + (terlemah && terlemah.nama !== terkuat.nama ? ` · Paling lemah: <b>${esc(terlemah.nama)}</b> (${RPF(terlemah.val)})` : '')
            : 'Belum ada transaksi tercatat tahun ini.';

        const infoLaju = `<div class="ux-box py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-dark">${teksTren}</div>
                ${uxPill(total >= target ? 'Target tercapai' : (selisihLaju >= 0 ? 'Lebih cepat dari jadwal' : 'Tertinggal ' + RPS(Math.abs(selisihLaju)) + ' dari jadwal'), statusTipe)}
            </div>
            ${sisa > 0 && sisaBulan > 0 ? `<div class="small text-muted mt-2">Kebutuhan rata-rata untuk ${NUM(sisaBulan)} bulan tersisa: <b>${RPF(perluPerBulan)}</b> / bulan.</div>` : ''}
        </div>`;

        const tindakanItems = (bvr.list || []).slice(0, 5).map(r => ({
            judul: `${esc(r.perusahaan || 'Tanpa perusahaan')} · ${esc(potongTeks(r.materi || '-', 45))}`,
            ket: `Sales: <b>${esc(r.sales || '-')}</b> · Kelas mulai ${TGLF(r.tanggal)} (menunggu validasi)`,
            kanan: `<div class="fw-bold text-danger">${RPF(r.nilai)}</div>`
        }));
        const blokTindakan = uxTindakan(
            'Transaksi berjalan yang perlu segera divalidasi',
            'Transaksi terbesar yang sudah berjalan tetapi belum masuk hitungan karena belum divalidasi.',
            tindakanItems,
            'Semua transaksi berjalan sudah divalidasi.'
        );

        const LBLK = {
            kotor_db: ['Total kotor: hitung ulang langsung', 'rp'],
            kotor_bulan: ['Total kotor: jumlah per bulan', 'rp'],
            jumlah_bulan: ['Jumlah data valid: per bulan', 'num'],
            jumlah_sales: ['Jumlah data valid: per sales', 'num'],
            jumlah_klien: ['Jumlah data valid: per klien', 'num'],
            jumlah_materi: ['Jumlah data valid: per materi', 'num']
        };
        const LBLC = {
            kotor_nol: ['Data valid dengan penjualan kotor 0', 'Tidak menambah pemasukan kotor.', 'masalah', 'rp'],
            bersih_nol: ['Penjualan kotor ada tetapi bersih 0', 'Bagian perhitungan bersih belum diisi.', 'masalah', 'rp'],
            bersih_lebih_kotor: ['Bersih lebih besar dari kotor', 'Tidak wajar, bersih seharusnya tidak melebihi kotor.', 'masalah', 'rp'],
            kotor_beda_hitung: ['Kotor berbeda dari harga net × peserta', 'Kotor diisi manual. Pastikan selisihnya memang disengaja.', 'info', 'rp'],
            tanpa_sales: ['Data tanpa sales', 'Tetap dihitung, tetapi tidak bisa dilacak ke sales.', 'masalah', 'rp'],
            belum_valid: ['Tersimpan tetapi status belum valid', 'Tidak ikut dihitung sampai statusnya valid.', 'info', 'rp'],
            tanpa_tanggal: ['Data valid tanpa tanggal mulai', 'Tidak masuk tahun mana pun.', 'masalah', 'rp'],
            belum_divalidasi_rkm: ['Transaksi berjalan yang belum divalidasi', 'Belum divalidasi di Approval Pendapatan sehingga belum ikut dihitung.', 'masalah', 'rp']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        let kum = 0;
        const barisBulan = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            kum += Number(v.kotor) || 0;
            return [nm, NUM(v.transaksi), RPF(v.kotor), RPF(v.bersih), RPF(kum), target > 0 ? PCF((kum / target) * 100) : '-'];
        });
        const barisKelompok = (list) => (list || []).map(s => [s.nama, NUM(s.transaksi), RPF(s.kotor), RPF(s.bersih), total > 0 ? PCF((s.kotor / total) * 100) : '-']);
        const LBLKOMP = { diskon: 'Total diskon', pa: 'Total PA', cashback: 'Cashback', uang_saku: 'Uang saku', akomodasi: 'Akomodasi', oleh_oleh: 'Oleh-oleh peserta', lain: 'Biaya lain-lain', entertainment: 'Entertainment', transport: 'Biaya transport', exam: 'Exam' };
        const kompList = Object.keys(LBLKOMP).map(k => ({ k, v: Number(kp[k]) || 0 })).sort((x, y) => y.v - x.v);
        const jumlahKomp = kompList.reduce((s, x) => s + x.v, 0);
        const bersihTot = Number(kp.bersih) || 0;
        const barisKomp = [['Penjualan kotor', RPF(total), '100,0%']]
            .concat(kompList.map(x => [LBLKOMP[x.k], RPF(x.v), total > 0 ? PCF((x.v / total) * 100) : '-']))
            .concat([
                ['Penjualan bersih tercatat', RPF(bersihTot), total > 0 ? PCF((bersihTot / total) * 100) : '-'],
                ['Selisih belum terjelaskan', RPF(total - jumlahKomp - bersihTot), total > 0 ? PCF(((total - jumlahKomp - bersihTot) / total) * 100) : '-']
            ]);
        const barisBelum = (bvr.list || []).map(r => [TGLF(r.tanggal), r.perusahaan, r.materi, r.sales, RPF(r.nilai)]);
        const barisSumber = [
            ['Seluruh data di Approval Pendapatan', NUM(sb.total_semua), '-'],
            ['Tanggal mulai di tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['Tanggal mulai di tahun lain', NUM(sb.tahun_lain), tidak],
            ['Tanpa tanggal mulai', NUM(sb.tanpa_tanggal), tidak],
            ['Status valid', NUM(sb.valid), ya],
            ['Tersimpan tetapi belum valid (' + RPF(bv.kotor) + ')', NUM(bv.jumlah), tidak],
            ['Transaksi berjalan belum divalidasi (' + RPF(bvr.nilai) + ')', NUM(bvr.jumlah), tidak]
        ];

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Pemasukan Kotor Tiap Bulan', ['Bulan', 'Data', 'Kotor', 'Bersih', 'Kumulatif Kotor', '% Target'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan penjualan kotor dan bersih tiap bulan beserta akumulasinya.', 'Melihat bulan yang kuat atau lemah.', 'Total kotor seluruh bulan menjadi angka KPI.']),
            gmView('sales', 'Per Sales', c, 'Kontribusi Tiap Sales', ['Sales', 'Data', 'Kotor', 'Bersih', 'Kontribusi'], [1, 2, 3, 4], barisKelompok(d.per_sales),
                ['Memecah pemasukan kotor menurut sales.', 'Melihat penyumbang terbesar.', 'Data tanpa sales tetap dihitung di KPI.']),
            gmView('klien', 'Per Klien', c, 'Klien Terbesar', ['Perusahaan', 'Data', 'Kotor', 'Bersih', 'Kontribusi'], [1, 2, 3, 4], barisKelompok(d.per_klien),
                ['Menampilkan perusahaan dengan penjualan kotor terbesar.', 'Melihat ketergantungan pada klien tertentu.', 'Tidak mengubah angka KPI.']),
            gmView('materi', 'Per Materi', c, 'Materi Terlaris', ['Materi', 'Data', 'Kotor', 'Bersih', 'Kontribusi'], [1, 2, 3, 4], barisKelompok(d.per_materi),
                ['Menampilkan materi pelatihan dengan penjualan kotor terbesar.', 'Menentukan materi yang paling diminati.', 'Tidak mengubah angka KPI.']),
            gmView('komponen', 'Alur Kotor ke Bersih', c, 'Komponen Pengurang Penjualan', ['Komponen', 'Nilai', '% dari Kotor'], [1, 2], barisKomp,
                ['Menjumlahkan komponen biaya dari diskon sampai exam.', 'Melihat pengurang terbesar dari penjualan kotor.', 'Tidak mengubah angka KPI.']),
            gmView('belum', 'Belum Divalidasi', (bvr.jumlah || 0) > 0 ? tone(0) : tone(100), 'Transaksi Berjalan yang Belum Divalidasi', ['Tanggal Kelas', 'Perusahaan', 'Materi', 'Sales', 'Nilai'], [4], barisBelum,
                ['Menampilkan transaksi berjalan yang belum divalidasi.', 'Menemukan penjualan yang belum masuk KPI.', 'Setelah divalidasi, nilainya langsung menambah pemasukan kotor.']),
            viewMetode(c, {
                sumber: 'Menu Approval Pendapatan.',
                periode: 'Tanggal mulai kelas di tahun ' + tahun + '.',
                masuk: 'Data berstatus valid: ' + NUM(sb.valid) + ' dari ' + NUM(sb.total_tahun) + ' data tahun ' + tahun + '.',
                keluar: NUM(bv.jumlah) + ' belum valid, ' + NUM(bvr.jumlah) + ' transaksi berjalan belum divalidasi, ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal.',
                kelompok: 'Per bulan, sales, klien, dan materi.',
                rumus: 'Pemasukan kotor = jumlah penjualan kotor seluruh data valid.',
                hasil: RPF(total) + (target > 0 ? ' dari target ' + RPF(target) + ' = ' + PCF((total / target) * 100) : '')
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(infoLaju + blokTindakan, views);
    }
    
    function analisisGmPemasukanBersih(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const kotor = Number(d.laba_kotor) || 0;
        const nominal = Number(d.nominal) || 0;
        const bb = Number(d.bulan_berjalan) || 0;
        const c = tone(skorOf(progress, target));
        const perBulan = d.per_bulan || {};
        const dataBulan = (m) => perBulan[bulanKey(tahun, m)] || { laporan: 0, nilai: 0, kotor: 0, ada_file: false, ada_deskripsi: false };

        const marginList = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            const mg = v.kotor > 0 && v.laporan > 0 ? (v.nilai / v.kotor) * 100 : null;
            return { nama: nm, mg };
        }).filter(x => x.mg !== null);
        const sortedM = marginList.slice().sort((x, y) => y.mg - x.mg);
        const teksTren = sortedM.length
            ? `Margin tertinggi: <b>${esc(sortedM[0].nama)}</b> (${PCF(sortedM[0].mg)})` + (sortedM.length > 1 ? ` · Paling lemah: <b>${esc(sortedM[sortedM.length - 1].nama)}</b> (${PCF(sortedM[sortedM.length - 1].mg)})` : '')
            : 'Belum ada laporan bulanan yang bisa dibandingkan.';

        const gridBulan = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            const mg = v.kotor > 0 && v.laporan > 0 ? (v.nilai / v.kotor) * 100 : null;
            const berjalan = i + 1 <= bb;
            let tipe = 'net', ket = 'Belum berjalan';
            if (v.laporan > 0) {
                if (!v.ada_file || !v.ada_deskripsi) { tipe = 'warn'; ket = 'Dokumen kurang'; }
                else if (mg !== null && mg >= target) { tipe = 'ok'; ket = 'Sesuai target'; }
                else { tipe = 'bad'; ket = 'Di bawah target'; }
            } else if (berjalan) {
                tipe = 'bad'; ket = 'Belum ada laporan';
            }
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${mg !== null ? PCF(mg) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${ket}</div>
            </div></div>`;
        }).join('');

        const ringkasanBulan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Status Laporan & Margin 12 Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Nilai laporan <b>${RPF(nominal)}</b> dari pemasukan kotor <b>${RPF(kotor)}</b> (target margin ${PCF(target)}).</div>
                </div>
                ${uxPill(progress >= target ? 'Sesuai target' : 'Kurang ' + PCF(target - progress), progress >= target ? 'ok' : (progress >= target * 0.8 ? 'warn' : 'bad'))}
            </div>
            <div class="row g-2">${gridBulan}</div>
            <div class="ux-trend">${teksTren}</div>
        </div>`;

        const tindakanItems = [];
        BULAN.forEach((nm, i) => {
            if (i + 1 > bb) return;
            const v = dataBulan(i + 1);
            if (v.laporan === 0) {
                tindakanItems.push({ judul: `Laporan bulan ${esc(nm)} belum diunggah`, ket: 'Nilai bersih bulan ini belum masuk ke hitungan tahunan.', kanan: uxPill('Belum ada', 'bad') });
            } else if (!v.ada_file || !v.ada_deskripsi) {
                tindakanItems.push({ judul: `Laporan bulan ${esc(nm)} belum lengkap`, ket: !v.ada_file ? 'Dokumen laporan belum dilampirkan.' : 'Penjelasan laporan masih kosong.', kanan: uxPill('Kurang lengkap', 'warn') });
            }
        });
        const blokTindakan = uxTindakan(
            'Laporan bulanan yang perlu dilengkapi',
            'Bulan berjalan yang belum diunggah atau belum memiliki dokumen bukti.',
            tindakanItems,
            'Seluruh laporan bulan berjalan sudah diunggah dengan lengkap.'
        );

        const LBLK = {
            nominal_db: ['Total nilai laporan: hitung ulang langsung', 'rp'],
            nominal_bulan: ['Total nilai laporan: jumlah per bulan', 'rp'],
            kotor_bulan: ['Pemasukan kotor: jumlah per bulan', 'rp']
        };
        const LBLC = {
            bulan_tanpa_laporan: ['Bulan berjalan tanpa laporan', 'Laporan bulan itu belum diunggah.', 'masalah'],
            laporan_ganda: ['Bulan dengan lebih dari satu laporan', 'Nilainya dijumlahkan. Pastikan bukan unggahan ganda.', 'info'],
            nilai_kosong: ['Laporan tanpa nilai', 'Tidak ikut terjumlah.', 'masalah'],
            nilai_negatif: ['Laporan bernilai negatif', 'Mengurangi total nilai laporan.', 'info', 'rp'],
            tanpa_file: ['Laporan tanpa file', 'Tidak ada dokumen bukti.', 'info'],
            tanpa_deskripsi: ['Laporan tanpa deskripsi', 'Tidak ada penjelasan laporan.', 'info'],
            nominal_lebih_kotor: ['Nilai laporan melebihi pemasukan kotor', 'Dalam kondisi ini capaian dihitung 0.', 'masalah', 'rp']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        let kumNilai = 0, kumKotor = 0;
        const barisBulan = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            kumNilai += Number(v.nilai) || 0;
            kumKotor += Number(v.kotor) || 0;
            const mg = v.kotor > 0 && v.laporan > 0 ? (v.nilai / v.kotor) * 100 : null;
            const bukti = v.laporan === 0 ? (i + 1 <= bb ? 'Belum ada laporan' : '-') : (v.ada_file && v.ada_deskripsi ? 'Lengkap' : 'Kurang');
            return [nm, NUM(v.laporan), RPF(v.nilai), RPF(v.kotor), mg === null ? '-' : PCF(mg), kumKotor > 0 ? PCF((kumNilai / kumKotor) * 100) : '-', { h: uxPill(bukti, bukti === 'Lengkap' ? 'ok' : (bukti === '-' ? 'net' : 'bad')) }];
        });

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Laporan dan Margin Tiap Bulan', ['Bulan', 'Laporan', 'Nilai Laporan', 'Kotor Bulan', 'Margin Bulan', 'Margin Kumulatif', 'Kelengkapan'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan nilai laporan, pemasukan kotor, dan margin tiap bulan.', 'Melihat bulan yang laporannya belum ada.', 'Bulan tanpa laporan menahan margin tahunan.']),
            viewMetode(c, {
                sumber: 'Laporan Analisis Keuangan bulanan dan pemasukan kotor.',
                periode: 'Januari sampai Desember ' + tahun + '.',
                masuk: 'Seluruh laporan tahun ' + tahun + '.',
                keluar: 'Bulan tanpa laporan tidak menambah nilai.',
                kelompok: 'Per bulan.',
                rumus: 'Margin = jumlah nilai laporan setahun ÷ pemasukan kotor setahun × 100%.',
                hasil: RPF(nominal) + ' ÷ ' + RPF(kotor) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasanBulan + blokTindakan, views);
    }
    function analisisGmRasioBiaya(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const rasio = Number(d.rasio) || 0;
        const biaya = Number(d.biaya) || 0;
        const kotor = Number(d.laba_kotor) || 0;
        const ruang = Number(d.ruang) || 0;
        const ok = rasio <= target;
        const statusTipe = ok ? (rasio >= target * 0.9 ? 'warn' : 'ok') : 'bad';
        const st = UX_ST[statusTipe];
        const c = tone(ok ? 100 : 0);
        const perBulan = d.per_bulan || {};
        const dataBulan = (m) => perBulan[bulanKey(tahun, m)] || { biaya: 0, kotor: 0 };

        const rasioBulanList = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            return { nama: nm, r: v.kotor > 0 ? (v.biaya / v.kotor) * 100 : null };
        }).filter(x => x.r !== null);
        const sortedR = rasioBulanList.slice().sort((x, y) => x.r - y.r);
        const teksTren = sortedR.length
            ? `Paling hemat: <b>${esc(sortedR[0].nama)}</b> (${PCF(sortedR[0].r)})` + (sortedR.length > 1 ? ` · Paling boros: <b>${esc(sortedR[sortedR.length - 1].nama)}</b> (${PCF(sortedR[sortedR.length - 1].r)})` : '')
            : 'Belum ada data rasio biaya bulanan.';

        const infoBiaya = `<div class="ux-box py-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div class="small">
                    Biaya operasional <b>${RPF(biaya)}</b> dari pemasukan kotor <b>${RPF(kotor)}</b> (batas maksimal: <b>${RPF(d.batas_biaya)}</b> / ${PCF(target)}).
                </div>
                ${uxPill(ok ? 'Dalam batas aman' : 'Melewati batas ' + PCF(rasio - target), statusTipe)}
            </div>
            <div class="small fw-semibold" style="color:${st.text};">${ruang >= 0 ? 'Sisa ruang biaya yang masih tersedia: ' + RPF(ruang) + '.' : 'Pengeluaran sudah melewati batas sebesar ' + RPF(Math.abs(ruang)) + '.'}</div>
            <div class="ux-trend">${teksTren}</div>
        </div>`;

        const perKode = d.per_kode || [];
        const kodeAda = perKode.filter(k => k.total > 0);
        const tindakanItems = kodeAda.slice(0, 5).map(k => ({
            judul: esc(k.nama || k.kode),
            ket: `${NUM(k.transaksi)} transaksi · porsi ${biaya > 0 ? PCF((k.total / biaya) * 100) : '-'} dari seluruh biaya`,
            kanan: `<div class="fw-bold text-dark">${RPF(k.total)}</div>`
        }));
        const blokTindakan = uxTindakan(
            '5 Pos biaya terbesar yang perlu dikendalikan',
            'Pos terbesar paling efektif ditekan untuk menjaga rasio biaya.',
            tindakanItems,
            'Belum ada pengeluaran biaya operasional tercatat.'
        );

        const LBLK = {
            biaya_kode: ['Total biaya: jumlah per kode', 'rp'],
            biaya_bulan: ['Total biaya: jumlah per bulan', 'rp'],
            kotor_bulan: ['Pemasukan kotor: jumlah per bulan', 'rp']
        };
        const LBLC = {
            kode_kosong: ['Kode biaya tanpa transaksi', 'Belum ada isinya tahun ini.', 'info'],
            bulan_tanpa_biaya: ['Bulan berjalan tanpa biaya', 'Biaya bulan itu belum dicatat.', 'info'],
            amount_negatif: ['Transaksi biaya bernilai negatif', 'Mengurangi total biaya.', 'masalah', 'rp'],
            bulan_kotor_nol: ['Bulan ada biaya tetapi penjualan kotor 0', 'Rasio bulan itu tidak bisa dihitung.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const barisBulan = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            const r = v.kotor > 0 ? (v.biaya / v.kotor) * 100 : null;
            return [nm, RPF(v.biaya), RPF(v.kotor), r === null ? '-' : PCF(r), { h: uxPill(r === null ? 'Belum ada' : (r <= target ? 'Dalam batas' : 'Melewati batas'), r === null ? 'net' : (r <= target ? 'ok' : 'bad')) }];
        });
        const barisKode = perKode.map(k => [k.nama || k.kode, NUM(k.transaksi), RPF(k.total), biaya > 0 ? PCF((k.total / biaya) * 100) : '-']);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Rasio Biaya Tiap Bulan', ['Bulan', 'Biaya', 'Kotor Bulan', 'Rasio', 'Status'], [1, 2, 3], barisBulan,
                ['Membandingkan biaya dan pemasukan kotor di bulan yang sama.', 'Melihat bulan ketika biaya membengkak.', 'Total setahun membentuk angka KPI.']),
            gmView('kode', 'Pos Biaya', c, 'Biaya Tiap Pos', ['Pos Biaya', 'Transaksi', 'Total', '% dari Biaya'], [1, 2, 3], barisKode,
                ['Menjumlahkan biaya menurut pos dari yang terbesar.', 'Mengetahui pos biaya terbesar.', 'Pos terbesar paling efektif ditekan.']),
            viewMetode(c, {
                sumber: 'Transaksi biaya operasional menurut kode biaya dan pemasukan kotor.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(kodeAda.length) + ' kode biaya yang memiliki transaksi.',
                keluar: 'Kode biaya tanpa transaksi tidak menambah biaya.',
                kelompok: 'Per bulan dan per kode biaya.',
                rumus: 'Rasio = total biaya operasional ÷ pemasukan kotor × 100%.',
                hasil: RPF(biaya) + ' ÷ ' + RPF(kotor) + ' × 100% = ' + PCF(rasio) + ' (batas ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(infoBiaya + blokTindakan, views);
    }

    function analisisGmKepuasan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const batas = Number(d.batas) || 3.5;
        const prog = Number(d.progress) || 0;
        const total = Number(d.total_sesi) || 0;
        const puas = Number(d.puas) || 0;
        const tidak = Math.max(0, total - puas);
        const sesi = d.sesi_rows || [];
        const c = tone(skorOf(prog, target));

        const kategoriList = Object.keys(d.kategori || {})
            .map(k => ({ nama: k, avg: Number(d.kategori[k]) || 0 }))
            .filter(k => k.avg > 0);

        const katCards = kategoriList.length
            ? kategoriList.map(k => {
                const tipe = k.avg >= batas ? 'ok' : (k.avg >= 3.0 ? 'warn' : 'bad');
                const st = UX_ST[tipe];
                return `<div class="col-6 col-md-3"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                    <div class="small text-muted">${esc(k.nama)}</div>
                    <div class="fs-4 fw-bold" style="color:${st.text};">${f1(k.avg)} <span class="small fw-normal text-muted">/ 4</span></div>
                    <div class="small text-muted">${k.avg >= batas ? 'Di atas batas puas' : 'Perlu perbaikan'}</div>
                </div></div>`;
            }).join('')
            : '<div class="col-12 small text-muted">Belum ada nilai per kategori.</div>';

        const bulanList = Object.keys(d.per_bulan || {}).sort().map(k => {
            const b = d.per_bulan[k];
            return { bulan: k, sesi: b.sesi, puas: b.puas, tidak: b.sesi - b.puas, avg: b.avg, pct: b.sesi > 0 ? (b.puas / b.sesi) * 100 : 0 };
        });
        const sortedB = bulanList.slice().sort((x, y) => y.pct - x.pct);
        const teksTren = sortedB.length
            ? `Bulan terbaik: <b>${esc(namaBulan(sortedB[0].bulan))}</b> (${PCF(sortedB[0].pct)})` + (sortedB.length > 1 ? ` · Paling lemah: <b>${esc(namaBulan(sortedB[sortedB.length - 1].bulan))}</b> (${PCF(sortedB[sortedB.length - 1].pct)})` : '')
            : 'Belum ada penilaian bulanan.';

        const ringkasanKategori = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Nilai Rata-rata per Kategori Penilaian (${tahun})</div>
                    <div class="ux-sub mb-0">Batas puas: <b>${NUM(batas)} / 4</b> · Total <b>${NUM(puas)}</b> sesi puas dan <b>${NUM(tidak)}</b> sesi belum puas (rata-rata keseluruhan ${f1(d.rata_sesi)}).</div>
                </div>
                ${uxPill(NUM(d.total_feedback) + ' responden', 'net')}
            </div>
            <div class="row g-2">${katCards}</div>
            <div class="ux-trend">${teksTren}</div>
        </div>`;

        const sesiRendah = sesi.filter(r => !r.puas).sort((x, y) => Number(x.avg) - Number(y.avg)).slice(0, 5);
        const tindakanItems = sesiRendah.map(r => ({
            judul: esc(r.materi || 'Tanpa nama materi'),
            ket: `Instruktur: <b>${esc(r.instruktur || '-')}</b> · ${TGLF(r.tanggal)}${r.tanggal_akhir ? ' s.d. ' + TGLF(r.tanggal_akhir) : ''} · ${NUM(r.peserta)} peserta`,
            kanan: uxPill('Nilai ' + f1(r.avg), 'bad')
        }));
        const blokTindakan = uxTindakan(
            '5 Sesi belum puas dengan nilai terendah',
            'Prioritas evaluasi materi, fasilitas, atau pengajaran.',
            tindakanItems,
            'Semua sesi pelatihan dinilai puas.'
        );

        const KAT = ['Materi', 'Pelayanan', 'Fasilitas', 'Instruktur'];
        const barisSesi = sesi.map(r => [
            TGLF(r.tanggal), TGLF(r.tanggal_akhir), r.materi || '-', r.instruktur || '-', NUM(r.peserta),
            ...KAT.map(k => f1((r.kat || {})[k])), f1(r.avg),
            { h: uxPill(r.puas ? 'Puas' : 'Belum puas', r.puas ? 'ok' : 'bad') }
        ]);
        const barisKat = kategoriList.map(k => [k.nama, f1(k.avg) + ' / 4', { h: uxPill(k.avg >= batas ? 'Puas' : 'Perlu perbaikan', k.avg >= batas ? 'ok' : 'bad') }]);
        const barisBulan = bulanList.map(m => [namaBulan(m.bulan), NUM(m.sesi), NUM(m.puas), NUM(m.tidak), f1(m.avg), PCF(m.pct)]);

        const views = [
            gmView('sesi', 'Semua Sesi', c, 'Daftar Lengkap Sesi Pelatihan Tahun ' + tahun, ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Instruktur', 'Peserta', 'Materi', 'Pelayanan', 'Fasilitas', 'Instruktur', 'Rata-rata', 'Status'], [4, 5, 6, 7, 8, 9], barisSesi,
                ['Menampilkan seluruh sesi pelatihan yang dinilai peserta.', 'Menelusuri nilai tiap kategori pada setiap sesi.', 'Sesi dengan nilai ≥ ' + NUM(batas) + ' dihitung puas.']),
            gmView('kategori', 'Per Kategori', c, 'Nilai Rata-rata Tiap Kategori', ['Kategori', 'Nilai Rata-rata', 'Status'], [1], barisKat,
                ['Membandingkan nilai Materi, Pelayanan, Fasilitas, dan Instruktur.', 'Mengetahui aspek yang paling perlu diperbaiki.', 'Rata-rata kategori membentuk nilai sesi.']),
            gmView('bulan', 'Per Bulan', c, 'Ringkasan Sesi Tiap Bulan', ['Bulan', 'Sesi', 'Puas', 'Belum Puas', 'Rata-rata', '% Puas'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan perkembangan sesi puas tiap bulan.', 'Melihat bulan yang kepuasannya menurun.', 'Seluruh sesi setahun digabung menjadi angka KPI.']),
            viewMetode(c, {
                sumber: 'Penilaian peserta pelatihan tahun ' + tahun + '.',
                periode: '1 Januari sampai 31 Desember ' + tahun + '.',
                masuk: NUM(total) + ' sesi pelatihan (' + NUM(d.total_feedback) + ' peserta).',
                keluar: 'Penilaian tanpa materi atau tanggal kelas tidak dihitung.',
                kelompok: 'Per sesi, per kategori, dan per bulan.',
                rumus: 'Persentase = sesi dengan nilai ≥ ' + NUM(batas) + ' ÷ seluruh sesi × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(prog) + ' (target ' + PCF(target) + ')'
            })
        ];

        return susunAnalisis(ringkasanKategori + blokTindakan, views);
    }

    function analisisGmKepuasan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const batas = Number(d.batas) || 3.5;
        const prog = Number(d.progress) || 0;
        const total = Number(d.total_sesi) || 0;
        const puas = Number(d.puas) || 0;
        const tidak = Math.max(0, total - puas);
        const sesi = d.sesi_rows || [];
        const c = tone(skorOf(prog, target));

        const kategoriList = Object.keys(d.kategori || {})
            .map(k => ({ nama: k, avg: Number(d.kategori[k]) || 0 }))
            .filter(k => k.avg > 0);

        const katCards = kategoriList.length
            ? kategoriList.map(k => {
                const tipe = k.avg >= batas ? 'ok' : (k.avg >= 3.0 ? 'warn' : 'bad');
                const st = UX_ST[tipe];
                return `<div class="col-6 col-md-3"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                    <div class="small text-muted">${esc(k.nama)}</div>
                    <div class="fs-4 fw-bold" style="color:${st.text};">${f2(k.avg)} <span class="small fw-normal text-muted">/ 4</span></div>
                    <div class="small text-muted">${k.avg >= batas ? 'Di atas batas puas' : 'Perlu perbaikan'}</div>
                </div></div>`;
            }).join('')
            : '<div class="col-12 small text-muted">Belum ada nilai per kategori.</div>';

        const bulanList = Object.keys(d.per_bulan || {}).sort().map(k => {
            const b = d.per_bulan[k];
            return { bulan: k, sesi: b.sesi, puas: b.puas, tidak: b.sesi - b.puas, avg: b.avg, pct: b.sesi > 0 ? (b.puas / b.sesi) * 100 : 0 };
        });
        const sortedB = bulanList.slice().sort((x, y) => y.pct - x.pct);
        const teksTren = sortedB.length
            ? `Bulan terbaik: <b>${esc(namaBulan(sortedB[0].bulan))}</b> (${PCF(sortedB[0].pct)})` + (sortedB.length > 1 ? ` · Paling lemah: <b>${esc(namaBulan(sortedB[sortedB.length - 1].bulan))}</b> (${PCF(sortedB[sortedB.length - 1].pct)})` : '')
            : 'Belum ada penilaian bulanan.';

        const ringkasanKategori = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Nilai Rata-rata per Kategori Penilaian (${tahun})</div>
                    <div class="ux-sub mb-0">Batas puas: <b>${NUM(batas)} / 4</b> · Total <b>${NUM(puas)}</b> sesi puas dan <b>${NUM(tidak)}</b> sesi belum puas (rata-rata keseluruhan ${f2(d.rata_sesi)}).</div>
                </div>
                ${uxPill(NUM(d.total_feedback) + ' responden', 'net')}
            </div>
            <div class="row g-2">${katCards}</div>
            <div class="ux-trend">${teksTren}</div>
        </div>`;

        const sesiRendah = sesi.filter(r => !r.puas).sort((x, y) => Number(x.avg) - Number(y.avg)).slice(0, 5);
        const tindakanItems = sesiRendah.map(r => ({
            judul: esc(r.materi || 'Tanpa nama materi'),
            ket: `Instruktur: <b>${esc(r.instruktur || '-')}</b> · ${TGLF(r.tanggal)} · ${NUM(r.peserta)} peserta`,
            kanan: uxPill('Nilai ' + f2(r.avg), 'bad')
        }));
        const blokTindakan = uxTindakan(
            '5 Sesi belum puas dengan nilai terendah',
            'Prioritas evaluasi materi, fasilitas, atau pengajaran.',
            tindakanItems,
            'Semua sesi pelatihan dinilai puas.'
        );

        const KAT = ['Materi', 'Pelayanan', 'Fasilitas', 'Instruktur'];
        const barisSesi = sesi.map(r => [
            TGLF(r.tanggal), r.materi || '-', r.instruktur || '-', NUM(r.peserta),
            ...KAT.map(k => f2((r.kat || {})[k])), f2(r.avg),
            { h: uxPill(r.puas ? 'Puas' : 'Belum puas', r.puas ? 'ok' : 'bad') }
        ]);
        const barisKat = kategoriList.map(k => [k.nama, f2(k.avg) + ' / 4', { h: uxPill(k.avg >= batas ? 'Puas' : 'Perlu perbaikan', k.avg >= batas ? 'ok' : 'bad') }]);
        const barisBulan = bulanList.map(m => [namaBulan(m.bulan), NUM(m.sesi), NUM(m.puas), NUM(m.tidak), f2(m.avg), PCF(m.pct)]);

        const views = [
            gmView('sesi', 'Semua Sesi', c, 'Daftar Lengkap Sesi Pelatihan Tahun ' + tahun, ['Tanggal', 'Materi', 'Instruktur', 'Peserta', 'Materi', 'Pelayanan', 'Fasilitas', 'Instruktur', 'Rata-rata', 'Status'], [3, 4, 5, 6, 7, 8], barisSesi,
                ['Menampilkan seluruh sesi pelatihan yang dinilai peserta.', 'Menelusuri nilai tiap kategori pada setiap sesi.', 'Sesi dengan nilai ≥ ' + NUM(batas) + ' dihitung puas.']),
            gmView('kategori', 'Per Kategori', c, 'Nilai Rata-rata Tiap Kategori', ['Kategori', 'Nilai Rata-rata', 'Status'], [1], barisKat,
                ['Membandingkan nilai Materi, Pelayanan, Fasilitas, dan Instruktur.', 'Mengetahui aspek yang paling perlu diperbaiki.', 'Rata-rata kategori membentuk nilai sesi.']),
            gmView('bulan', 'Per Bulan', c, 'Ringkasan Sesi Tiap Bulan', ['Bulan', 'Sesi', 'Puas', 'Belum Puas', 'Rata-rata', '% Puas'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan perkembangan sesi puas tiap bulan.', 'Melihat bulan yang kepuasannya menurun.', 'Seluruh sesi setahun digabung menjadi angka KPI.']),
            viewMetode(c, {
                sumber: 'Penilaian peserta pelatihan tahun ' + tahun + '.',
                periode: '1 Januari sampai 31 Desember ' + tahun + '.',
                masuk: NUM(total) + ' sesi pelatihan (' + NUM(d.total_feedback) + ' peserta).',
                keluar: 'Penilaian tanpa materi atau tanggal kelas tidak dihitung.',
                kelompok: 'Per sesi, per kategori, dan per bulan.',
                rumus: 'Persentase = sesi dengan nilai ≥ ' + NUM(batas) + ' ÷ seluruh sesi × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(prog) + ' (target ' + PCF(target) + ')'
            })
        ];

        return susunAnalisis(ringkasanKategori + blokTindakan, views);
    }

    function analisisGmPerformaDepartemen(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const divisi = d.divisi || [];
        const kpi = d.kpi || [];
        const dilewati = d.dilewati || [];
        const c = tone(skorOf(progress, target));

        const urutDivisi = divisi.slice().sort((x, y) => Number(y.rata) - Number(x.rata));
        const daftarDivisiHtml = urutDivisi.length
            ? urutDivisi.map((dv, idx) => {
                const tipe = dv.rata >= target ? 'ok' : (dv.rata < 70 ? 'bad' : 'warn');
                const st = UX_ST[tipe];
                return `<div class="d-flex align-items-center justify-content-between gap-3 py-2 ${idx > 0 ? 'border-top' : ''}">
                    <div>
                        <div class="fw-semibold text-dark">${esc(dv.nama)} <span class="small text-muted fw-normal">(${NUM(dv.jumlah)} KPI)</span></div>
                        <div class="small text-muted">KPI terendah: ${esc(potongTeks(dv.terendah_judul || '-', 45))} (${PCF(dv.terendah_nilai)})</div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold" style="color:${st.text};">${PCF(dv.rata)}</div>
                        ${uxPill(dv.rata >= target ? 'Sesuai target' : (dv.rata < 70 ? 'Berisiko' : 'Perlu didorong'), tipe)}
                    </div>
                </div>`;
            }).join('')
            : '<div class="small text-muted">Belum ada divisi yang terhitung.</div>';

        const ringkasanDivisi = `<div class="ux-box">
            <div class="ux-title">Perbandingan Capaian per Divisi (${tahun})</div>
            <div class="ux-sub">Urutan dari rata-rata tertinggi ke terendah (target ${PCF(target)}). ${dilewati.length ? NUM(dilewati.length) + ' KPI belum memiliki hitungan otomatis.' : ''}</div>
            ${daftarDivisiHtml}
        </div>`;

        const kpiRendah = kpi.slice().sort((x, y) => Number(x.progress) - Number(y.progress)).slice(0, 5);
        const tindakanItems = kpiRendah.map(k => ({
            judul: esc(k.judul || '-'),
            ket: `Divisi: <b>${esc(k.divisi || '-')}</b>`,
            kanan: uxPill(PCF(k.progress), k.progress >= target ? 'ok' : (k.progress < 50 ? 'bad' : 'warn'))
        }));
        const blokTindakan = uxTindakan(
            '5 KPI dengan capaian terendah',
            'KPI lintas divisi yang paling menarik turun rata-rata departemen.',
            tindakanItems,
            'Tidak ada KPI yang terhitung.'
        );

        const LBLK = {
            divisi_rata: ['Rata-rata KPI: hitung ulang dari daftar KPI', 'pc'],
            jumlah_kpi: ['Jumlah KPI terhitung: divisi vs daftar KPI', 'num']
        };
        const LBLC = {
            kpi_dilewati: ['KPI belum punya hitungan otomatis', 'Tidak masuk ke rata-rata divisi.', 'info'],
            kpi_nol: ['KPI dengan capaian 0', 'Menarik rata-rata divisinya turun.', 'masalah'],
            divisi_tanpa_kpi: ['Divisi tanpa KPI terhitung', 'Seluruh targetnya belum otomatis.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const barisDivisi = urutDivisi.map(dv => [dv.nama, NUM(dv.jumlah), PCF(dv.rata), dv.terendah_judul + ' (' + PCF(dv.terendah_nilai) + ')', { h: uxPill(dv.rata >= target ? 'Sesuai target' : (dv.rata < 70 ? 'Berisiko' : 'Perlu didorong'), dv.rata >= target ? 'ok' : (dv.rata < 70 ? 'bad' : 'warn')) }]);
        const barisKpi = kpi.slice().sort((x, y) => x.progress - y.progress).map(k => [k.divisi, k.judul, PCF(k.progress)]);
        const barisLewat = dilewati.map(k => [k.divisi, k.judul, 'Belum memiliki perhitungan otomatis']);

        const views = [
            gmView('divisi', 'Per Divisi', c, 'Rata-rata KPI Tiap Divisi', ['Divisi', 'KPI Terhitung', 'Rata-rata', 'KPI Terendah', 'Status'], [1, 2], barisDivisi,
                ['Menampilkan rata-rata capaian tiap divisi.', 'Menentukan divisi yang perlu dibantu lebih dulu.', 'Rata-rata seluruh divisi menjadi angka KPI.']),
            gmView('kpi', 'Per KPI', c, 'Seluruh KPI Terhitung (terendah di atas)', ['Divisi', 'KPI', 'Capaian'], [2], barisKpi,
                ['Menampilkan seluruh KPI yang ikut dihitung.', 'Menelusuri KPI yang menurunkan rata-rata divisi.', 'Capaian tiap KPI dibatasi 0–100%.']),
            gmView('lewat', 'KPI Belum Otomatis', dilewati.length > 0 ? tone(65) : tone(100), 'KPI yang Belum Ikut Dihitung', ['Divisi', 'KPI', 'Alasan'], [], barisLewat,
                ['Menampilkan target yang belum punya perhitungan otomatis.', 'Memastikan rata-rata dibaca dengan konteks lengkap.', 'Tidak mempengaruhi angka saat ini.']),
            viewMetode(c, {
                sumber: 'Target KPI seluruh divisi yang memiliki perhitungan otomatis.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(kpi.length) + ' KPI dari ' + NUM(divisi.length) + ' divisi.',
                keluar: NUM(dilewati.length) + ' KPI belum otomatis.',
                kelompok: 'Per divisi dan per KPI.',
                rumus: 'Rata-rata capaian KPI per divisi, lalu dirata-ratakan antar divisi.',
                hasil: 'Rata-rata ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasanDivisi + blokTindakan, views);
    }

    // ======================================================================
    // ANALISIS: HRD
    // ======================================================================

    function analisisHrdKegiatan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const lolos = Number(d.lolos) || 0;
        const dengan = Number(d.dengan_peserta) || 0;
        const tanpa = Number(d.tanpa_peserta) || 0;
        const tidak = Math.max(0, dengan - lolos);
        const c = tone(skorOf(progress, target));
        const rows = d.rows || [];
        const perBulan = d.per_bulan || {};
        const orang = d.per_karyawan || [];
        const tanpaList = d.tanpa_peserta_list || [];

        const LBLK = {
            jumlah_db: ['Jumlah kegiatan: hitung ulang langsung', 'num'],
            jumlah_rows: ['Jumlah kegiatan: berpeserta + tanpa peserta', 'num'],
            dengan_bulan: ['Kegiatan berpeserta: per bulan', 'num'],
            lolos_bulan: ['Kegiatan lolos: per bulan', 'num'],
            persen: ['Persentase lolos: hitung ulang', 'pc']
        };
        const LBLC = {
            tanpa_peserta: ['Kegiatan tanpa daftar peserta', 'Tetap dihitung di penyebut sehingga menurunkan capaian.', 'masalah'],
            tanpa_waktu: ['Kegiatan tanpa waktu pelaksanaan', 'Tanggalnya dianggap hari ini sehingga absensi tidak cocok.', 'masalah'],
            absensi_ganda: ['Kegiatan dengan absensi ganda', 'Satu orang punya lebih dari satu absensi Masuk di hari itu.', 'info'],
            beda_tahun: ['Dibuat di tahun ini, dilaksanakan di tahun lain', 'KPI memakai tanggal dibuat.', 'info'],
            tipe_lain: ['Kegiatan bertipe selain "kegiatan"', 'Ikut dihitung di target ini.', 'info'],
            tidak_lolos: ['Kegiatan dengan kehadiran < 80%', 'Menurunkan persentase lolos.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 keg</div></div></div>`;
            }
            const pp = (b.lolos / b.total) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.lolos)}/${NUM(b.total)} lolos</div>
            </div></div>`;
        }).join('');

        const orangHtml = orang.slice(0, 5).map((o, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(o.nama)}</span> <span class="text-muted">(hadir ${NUM(o.hadir)}/${NUM(o.diundang)})</span></div>
            <div class="text-end">${uxPill(PCF(o.persen), o.persen >= 80 ? 'ok' : 'bad')}</div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data kehadiran karyawan.</div>';

        const tindakanItems = rows.filter(r => !r.lolos).sort((x, y) => x.persen - y.persen).slice(0, 5).map(r => {
            const butuh = Math.max(0, Math.ceil(r.peserta * 0.8) - r.hadir);
            return {
                judul: esc(potongTeks(r.nama, 48)),
                ket: `${TGLF(r.tanggal)} · Hadir ${NUM(r.hadir)}/${NUM(r.peserta)} · kurang ${NUM(butuh)} orang agar lolos`,
                kanan: uxPill(PCF(r.persen), 'bad')
            };
        });

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kelolosan Kehadiran Kegiatan per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(lolos)}</b> lolos (≥ 80% hadir) · <b>${NUM(tidak)}</b> tidak lolos · <b>${NUM(tanpa)}</b> tanpa daftar peserta (dari total ${NUM(total)} kegiatan).</div>
                    ${tanpa > 0 ? `<div class="small text-danger fw-semibold mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>${NUM(tanpa)} kegiatan tanpa daftar peserta tetap ikut dihitung dan menurunkan capaian.</div>` : ''}
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Karyawan dengan Kehadiran Terendah</div><div class="ux-sub">Dihitung dari undangan kegiatan tahun ${tahun}.</div>${orangHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Kegiatan dengan kehadiran terendah', 'Kegiatan yang belum memenuhi batas kehadiran 80%.', tindakanItems, 'Semua kegiatan berpeserta sudah lolos.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.lolos), NUM(b.total - b.lolos), PCF((b.lolos / b.total) * 100), PCF(b.rata)];
        });
        const barisDaftar = rows.map(r => [TGLF(r.tanggal), r.nama, NUM(r.peserta), NUM(r.hadir), PCF(r.persen), { h: uxPill(r.lolos ? 'Lolos' : 'Tidak lolos', r.lolos ? 'ok' : 'bad') }]);
        const barisTidak = rows.filter(r => !r.lolos).sort((x, y) => x.persen - y.persen).map(r => [TGLF(r.tanggal), r.nama, NUM(r.peserta), NUM(r.hadir), PCF(r.persen), NUM(Math.max(0, Math.ceil(r.peserta * 0.8) - r.hadir))]);
        const barisOrang = orang.map(o => [o.nama, NUM(o.diundang), NUM(o.hadir), PCF(o.persen), { h: uxPill(o.persen >= 80 ? 'Baik' : 'Rendah', o.persen >= 80 ? 'ok' : 'bad') }]);
        const barisTanpa = tanpaList.map(r => [TGLF(r.tanggal), r.nama]);

        const views = [
            gmView('tidak', 'Kegiatan Tidak Lolos', tidak > 0 ? tone(0) : tone(100), 'Kegiatan dengan Kehadiran di Bawah 80%', ['Tanggal', 'Kegiatan', 'Peserta', 'Hadir', '% Hadir', 'Kurang Hadir'], [2, 3, 4, 5], barisTidak,
                ['Menampilkan kegiatan yang tidak lolos dari kehadiran terendah.', 'Mengetahui berapa orang lagi agar lolos.', 'Setiap kegiatan di sini menurunkan capaian.']),
            gmView('daftar', 'Daftar Kegiatan', c, 'Seluruh Kegiatan (terbaru di atas)', ['Tanggal', 'Kegiatan', 'Peserta', 'Hadir', '% Hadir', 'Status'], [2, 3, 4], barisDaftar,
                ['Menampilkan setiap kegiatan beserta peserta dan yang hadir.', 'Menelusuri angka KPI sampai ke kegiatan asalnya.', 'Lolos bila kehadiran ≥ 80%.']),
            gmView('bulan', 'Per Bulan', c, 'Kegiatan Tiap Bulan', ['Bulan', 'Kegiatan', 'Lolos', 'Tidak Lolos', '% Lolos', 'Rata-rata Hadir'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan jumlah kegiatan dan yang lolos tiap bulan.', 'Melihat bulan ketika kehadiran menurun.', 'Kegiatan tanpa peserta tetap dihitung di angka KPI.']),
            gmView('karyawan', 'Per Karyawan', c, 'Kehadiran Tiap Karyawan (terendah di atas)', ['Karyawan', 'Diundang', 'Hadir', '% Hadir', 'Status'], [1, 2, 3], barisOrang,
                ['Menghitung undangan dan kehadiran tiap karyawan.', 'Menemukan karyawan yang sering tidak hadir.', 'Tidak mengubah angka KPI.']),
            gmView('tanpa', 'Tanpa Peserta', tanpa > 0 ? tone(0) : tone(100), 'Kegiatan Tanpa Daftar Peserta', ['Tanggal', 'Kegiatan'], [], barisTanpa,
                ['Menampilkan kegiatan yang daftar pesertanya kosong.', 'Lengkapi daftar peserta agar tidak menurunkan capaian.']),
            viewMetode(c, {
                sumber: 'Data kegiatan, daftar peserta, dan absensi.',
                periode: 'Kegiatan yang dibuat di tahun ' + tahun + '.',
                masuk: NUM(total) + ' kegiatan (' + NUM(dengan) + ' berpeserta, ' + NUM(tanpa) + ' tanpa peserta).',
                keluar: 'Tidak ada yang dikecualikan.',
                kelompok: 'Per bulan, per kegiatan, dan per karyawan.',
                rumus: 'Lolos bila kehadiran ≥ 80% peserta terdaftar. Capaian = lolos ÷ total × 100%.',
                hasil: NUM(lolos) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisHrdBiaya(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const maks = Number(d.maks) || 25;
        const komponen = d.komponen || [];
        const gajiBulan = d.gaji_bulan || {};
        const gajiKosong = d.gaji_kosong || [];
        const bpjs = d.bpjs || {};
        const posisi = d.rekrutmen_posisi || [];
        const keg = d.kegiatan || {};
        const c = tone(skorOf(progress, target));

        const LBLK = {
            gaji_bulan: ['Bulan gaji dinilai: per bulan', 'num'],
            bpjs_total: ['Karyawan wajib BPJS: terisi + belum', 'num'],
            rekrutmen_posisi: ['Posisi dibuka: tabel posisi', 'num'],
            kegiatan_budget: ['Budget kegiatan: tabel kegiatan', 'rp'],
            kegiatan_realisasi: ['Realisasi kegiatan: tabel kegiatan', 'rp']
        };
        const LBLC = {
            gaji_belum_dinilai: ['Komponen gaji belum dinilai', 'Gaji dinilai sampai bulan sebelum bulan ini.', 'info'],
            gaji_bulan_tidak_lengkap: ['Bulan dengan log gaji belum lengkap', 'Ada karyawan wajib yang belum punya log gaji.', 'masalah'],
            bpjs_belum: ['Karyawan wajib BPJS tanpa data perhitungan', 'Dihitung belum terisi.', 'masalah'],
            rekrutmen_tanpa_posisi: ['Tidak ada posisi dibuka tahun ini', 'Komponen rekrutmen diberi skor penuh.', 'info'],
            rekrutmen_belum_berjalan: ['Posisi dibuka belum ada yang diterima', 'Menurunkan skor rekrutmen.', 'info'],
            kegiatan_budget_nol: ['Budget kegiatan 0', 'Skor kegiatan 0.', 'masalah'],
            kegiatan_lewat_budget: ['Kegiatan melewati budget', 'Selisih lebih menurunkan skor kegiatan.', 'info', 'rp']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const penuh = (k) => k.skor >= maks - 0.05;
        const kartuKomp = komponen.map(k => {
            const tipe = penuh(k) ? 'ok' : (k.skor <= maks * 0.3 ? 'bad' : 'warn');
            const st = UX_ST[tipe];
            return `<div class="col-6 col-xl-3"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="d-flex justify-content-between align-items-center mb-1"><span class="fw-bold small">${esc(k.nama)}</span>${uxPill(penuh(k) ? 'Penuh' : 'Kurang', tipe)}</div>
                <div class="fs-4 fw-bold" style="color:${st.text};">${NUM(k.skor)} <span class="small fw-normal text-muted">/ ${NUM(maks)}</span></div>
                <div class="small text-muted">Cakupan ${PCF(k.cakupan)} · ${esc(k.ket)}</div>
            </div></div>`;
        }).join('');

        const gridGaji = BULAN.map((nm, i) => {
            const b = gajiBulan[bulanKey(tahun, i + 1)];
            if (!b || !(b.wajib > 0)) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div></div></div>`;
            }
            const pp = (b.sudah / b.wajib) * 100;
            const tipe = pp >= 100 ? 'ok' : 'bad';
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;" title="${NUM(b.sudah)} dari ${NUM(b.wajib)} karyawan">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${pp >= 100 ? '✓' : Math.round(pp) + '%'}</div>
            </div></div>`;
        }).join('');

        const belumBpjs = (bpjs.belum || []).length;
        const posisiBelum = posisi.filter(p => !p.berjalan).length;
        const kegLewat = (keg.rows || []).filter(r => r.budget <= 0 || r.realisasi > r.budget).length;
        const tindakanItems = [
            { n: gajiKosong.length, judul: 'Log gaji karyawan kosong', ket: 'Lihat tab "Gaji Belum Ada" untuk melengkapi.' },
            { n: belumBpjs, judul: 'Perhitungan BPJS belum diisi', ket: 'Lihat tab "BPJS Belum Terisi".' },
            { n: posisiBelum, judul: 'Posisi dibuka belum ada yang diterima', ket: 'Lihat tab "Rekrutmen per Posisi".' },
            { n: kegLewat, judul: 'Kegiatan tanpa budget / lewat budget', ket: 'Lihat tab "Biaya Kegiatan".' }
        ].filter(x => x.n > 0).map(x => ({ judul: x.judul, ket: x.ket, kanan: uxPill(NUM(x.n) + ' item', 'bad') }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">4 Komponen Pengelolaan Biaya Karyawan (${tahun})</div>
                    <div class="ux-sub mb-0">Skor total <b>${NUM(progress)} / 100</b> merupakan jumlah dari 4 komponen (masing-masing maksimal ${NUM(maks)}).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${kartuKomp}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kelengkapan Log Gaji per Bulan</div><div class="ux-sub">Tanda ✓ = seluruh karyawan wajib sudah punya log gaji.</div><div class="row g-2">${gridGaji}</div></div></div>
            <div class="col-lg-6">${uxTindakan('Yang perlu dilengkapi', 'Pekerjaan yang membuat skor komponen belum penuh.', tindakanItems, 'Seluruh 4 komponen sudah lengkap dan sesuai target.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisKomp = komponen.map(k => [k.nama, NUM(k.skor), NUM(maks), PCF(k.cakupan), k.ket, { h: uxPill(penuh(k) ? 'Penuh' : 'Belum penuh', penuh(k) ? 'ok' : (k.skor <= maks * 0.3 ? 'bad' : 'warn')) }]);
        const barisGaji = Object.keys(gajiBulan).sort().map(k => {
            const b = gajiBulan[k];
            return [namaBulan(k), NUM(b.wajib), NUM(b.sudah), NUM(b.wajib - b.sudah), PCF(b.wajib > 0 ? (b.sudah / b.wajib) * 100 : 0)];
        });
        const barisKosong = gajiKosong.map(o => [o.nama, NUM(o.bulan.length), o.bulan.map(m => BULAN[m - 1].slice(0, 3)).join(', ')]);
        const barisBpjs = (bpjs.belum || []).map(o => [o.nama, o.jabatan]);
        const barisPosisi = posisi.map(p => [p.divisi, p.jabatan, NUM(p.pelamar), { h: uxPill(p.berjalan ? 'Sudah ada diterima' : 'Belum ada', p.berjalan ? 'ok' : 'bad') }]);
        const barisKeg = (keg.rows || []).map(r => [r.nama, RPF(r.budget), RPF(r.realisasi), RPF(r.realisasi - r.budget), { h: uxPill(r.budget <= 0 ? 'Budget kosong' : (r.realisasi <= r.budget ? 'Dalam budget' : 'Lewat budget'), r.budget > 0 && r.realisasi <= r.budget ? 'ok' : 'bad') }]);

        const views = [
            gmView('komponen', 'Ringkasan Komponen', c, 'Skor Tiap Komponen', ['Komponen', 'Skor', 'Maksimal', 'Cakupan', 'Keterangan', 'Status'], [1, 2, 3], barisKomp,
                ['Menampilkan skor 4 komponen pembentuk KPI.', 'Melihat komponen yang paling menahan skor.', 'Skor total = jumlah keempat komponen.']),
            gmView('gaji', 'Gaji per Bulan', c, 'Kelengkapan Log Gaji Tiap Bulan', ['Bulan', 'Karyawan Wajib', 'Sudah Ada', 'Belum Ada', '% Lengkap'], [1, 2, 3, 4], barisGaji,
                ['Membandingkan karyawan wajib dengan log gaji tiap bulan.', 'Melihat bulan yang belum lengkap.']),
            gmView('gajikosong', 'Gaji Belum Ada', gajiKosong.length > 0 ? tone(0) : tone(100), 'Karyawan dengan Log Gaji Kosong', ['Karyawan', 'Jumlah Bulan Kosong', 'Bulan'], [1], barisKosong,
                ['Menampilkan karyawan dengan log gaji kosong.', 'Melengkapinya menaikkan skor komponen gaji.']),
            gmView('bpjs', 'BPJS Belum Terisi', belumBpjs > 0 ? tone(0) : tone(100), 'Karyawan Wajib BPJS Tanpa Perhitungan', ['Karyawan', 'Jabatan'], [], barisBpjs,
                ['Menampilkan karyawan wajib BPJS tanpa data perhitungan.', 'Mengisinya menaikkan skor komponen BPJS.']),
            gmView('rekrutmen', 'Rekrutmen per Posisi', c, 'Posisi Dibuka Tahun ' + tahun, ['Divisi', 'Jabatan', 'Pelamar', 'Status'], [2], barisPosisi,
                ['Menampilkan posisi yang dibuka dan status penerimaannya.']),
            gmView('kegiatan', 'Biaya Kegiatan', c, 'Budget dan Realisasi Kegiatan', ['Kegiatan', 'Budget', 'Realisasi', 'Selisih', 'Status'], [1, 2, 3], barisKeg,
                ['Membandingkan budget dengan realisasi tiap kegiatan.']),
            viewMetode(c, {
                sumber: 'Log gaji, perhitungan BPJS, rekrutmen, dan biaya kegiatan.',
                periode: 'Tahun ' + tahun + '. Gaji dinilai sampai bulan sebelum bulan ini.',
                masuk: '4 komponen: ' + komponen.map(k => k.nama).join(', ') + '.',
                keluar: 'Bulan gaji yang belum berjalan belum dinilai.',
                kelompok: 'Per komponen.',
                rumus: 'Skor total = jumlah skor 4 komponen (masing-masing maks ' + NUM(maks) + ').',
                hasil: komponen.map(k => k.nama + ' ' + NUM(k.skor)).join(' + ') + ' = ' + NUM(progress) + ' (target ' + NUM(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisHrdAdministrasi(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const s = d.sebaran || {};
        const perBulan = d.per_bulan || {};
        const rows = d.rows || [];
        const belumList = d.belum_list || [];
        const orang = d.per_karyawan || [];
        const c = tone(skorOf(progress, target));
        const telat = (Number(s.telat_1_2) || 0) + (Number(s.telat_3_6) || 0) + (Number(s.telat_7) || 0);
        const belum = (Number(s.belum_aktif) || 0) + (Number(s.belum_lewat) || 0);
        const pr = (x) => (total > 0 ? PCF((x / total) * 100) : '-');

        const LBLK = {
            jumlah_bulan: ['Jumlah tugas: per bulan', 'num'],
            jumlah_sebaran: ['Jumlah tugas: tabel sebaran', 'num'],
            jumlah_orang: ['Jumlah tugas: per karyawan', 'num'],
            skor_bulan: ['Total skor: per bulan', 'num'],
            progress_ulang: ['Skor rata-rata: hitung ulang', 'pc']
        };
        const LBLC = {
            skor_lebih_satu: ['Tugas dengan skor > 100%', 'Tidak wajar, perlu dicek tanggalnya.', 'masalah'],
            belum_lewat: ['Tugas belum selesai & lewat tenggat', 'Bernilai 0 dan menurunkan skor rata-rata.', 'masalah'],
            selesai_tanpa_tanggal: ['Tugas selesai tanpa tanggal', 'Dihitung 0 walau statusnya selesai.', 'masalah'],
            tanpa_dateline: ['Tugas tanpa tenggat', 'Ketepatan waktunya tidak bisa dinilai.', 'masalah'],
            tanpa_karyawan: ['Tugas tanpa karyawan penanggung jawab', 'Tidak bisa dilacak ke karyawan.', 'info'],
            bulan_beda: ['Tugas selesai di bulan berbeda dari dibuat', 'Pengelompokan memakai bulan dibuat.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const KAT = {
            tepat: ['Tepat waktu', 'ok'], telat_1_2: ['Telat 1 – 2 hari', 'warn'], telat_3_6: ['Telat 3 – 6 hari', 'warn'], telat_7: ['Telat ≥ 7 hari', 'bad'],
            belum_aktif: ['Belum selesai (masih aktif)', 'net'], belum_lewat: ['Lewat tenggat', 'bad'], tanpa_tanggal: ['Selesai tanpa tanggal', 'bad']
        };

        const gridBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 tugas</div></div></div>`;
            }
            const pp = Math.min(100, (b.skor / b.total) * 100);
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.selesai)}/${NUM(b.total)} selesai</div>
            </div></div>`;
        }).join('');

        const sebaranHtml = Object.keys(KAT).map((k, idx) => {
            const n = Number(s[k]) || 0;
            const st = UX_ST[KAT[k][1]];
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">${KAT[k][0]}</span>
                <div><b style="color:${n > 0 ? st.text : '#64748b'};">${NUM(n)} tugas</b> <span class="text-muted">(${pr(n)})</span></div>
            </div>`;
        }).join('');

        const tindakanItems = belumList.filter(r => r.umur_lewat > 0).slice(0, 5).map(r => ({
            judul: esc(potongTeks(r.nama, 48)),
            ket: `${esc(r.karyawan)} · Tenggat ${TGLF(r.dateline)}`,
            kanan: uxPill('Lewat ' + NUM(r.umur_lewat) + ' hr', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ketepatan Tugas Administrasi per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(s.tepat)}</b> tepat waktu · <b>${NUM(telat)}</b> terlambat · <b>${NUM(belum)}</b> belum selesai (dari ${NUM(total)} tugas). Skor turun 10% per hari telat (0 jika ≥ 7 hari).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Ketepatan Tugas</div><div class="ux-sub">Pembagian seluruh tugas menurut status dan keterlambatan.</div>${sebaranHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Tugas paling lama lewat tenggat', 'Prioritas utama untuk segera diselesaikan.', tindakanItems, 'Tidak ada tugas yang melewati tenggat.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const stKat = (k) => ({ h: uxPill((KAT[k] || [k])[0], (KAT[k] || [k, 'net'])[1]) });
        const barisBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.selesai), NUM(b.total - b.selesai), PCF((b.skor / b.total) * 100)];
        });
        const barisDaftar = rows.map(r => [r.nama, r.karyawan, TGLF(r.dateline), TGLF(r.selesai), r.telat > 0 ? NUM(r.telat) + ' hari' : '-', r.skor + '%', stKat(r.kat)]);
        const barisSebaran = Object.keys(KAT).map(k => [KAT[k][0], NUM(s[k]), pr(Number(s[k]) || 0)]);
        const barisBelum = belumList.map(r => [r.nama, r.karyawan, TGLF(r.dateline), r.umur_lewat > 0 ? NUM(r.umur_lewat) + ' hari' : '-', stKat(r.kat)]);
        const barisOrang = orang.map(o => [o.nama, NUM(o.total), NUM(o.selesai), NUM(o.tepat), PCF(o.rata)]);

        const views = [
            gmView('belum', 'Belum Selesai', (Number(s.belum_lewat) || 0) > 0 ? tone(0) : tone(100), 'Tugas yang Belum Selesai (terlama lewat tenggat di atas)', ['Tugas', 'Karyawan', 'Tenggat', 'Lewat', 'Status'], [3], barisBelum,
                ['Menampilkan tugas yang belum selesai.', 'Menyelesaikannya mengubah skor dari 0 sesuai ketepatannya.']),
            gmView('daftar', 'Daftar Tugas', c, 'Seluruh Tugas (skor terendah di atas)', ['Tugas', 'Karyawan', 'Tenggat', 'Selesai', 'Telat', 'Skor', 'Status'], [5], barisDaftar,
                ['Menampilkan setiap tugas beserta tenggat dan skornya.', 'Menelusuri angka KPI sampai ke tugas asalnya.']),
            gmView('bulan', 'Per Bulan', c, 'Tugas Tiap Bulan', ['Bulan', 'Tugas', 'Selesai', 'Belum Selesai', 'Skor Rata-rata'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan jumlah tugas dan skor rata-rata tiap bulan dibuat.']),
            gmView('sebaran', 'Sebaran Keterlambatan', c, 'Pembagian Tugas Menurut Ketepatan', ['Kelompok', 'Tugas', '% dari Seluruh'], [1, 2], barisSebaran,
                ['Mengelompokkan tugas menurut ketepatan waktu.']),
            gmView('karyawan', 'Per Karyawan', c, 'Tugas Tiap Karyawan (skor terendah di atas)', ['Karyawan', 'Tugas', 'Selesai', 'Tepat Waktu', 'Skor Rata-rata'], [1, 2, 3, 4], barisOrang,
                ['Membandingkan jumlah tugas dan ketepatan tiap karyawan.']),
            viewMetode(c, {
                sumber: 'Data tugas administrasi karyawan.',
                periode: 'Tugas yang dibuat di tahun ' + tahun + '.',
                masuk: NUM(total) + ' tugas.',
                keluar: 'Tidak ada yang dikecualikan. Tugas belum selesai bernilai 0.',
                kelompok: 'Per bulan dibuat dan per karyawan.',
                rumus: 'Skor tugas = 100% − 10% per hari telat (0 bila telat ≥ 7 hari). KPI = rata-rata skor.',
                hasil: 'Rata-rata ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: ADMIN SALES
    // ======================================================================

    function analisisAdmMom(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const s = d.slot || {};
        const perBulan = d.per_bulan || {};
        const perHari = d.per_hari || [];
        const slots = d.slots || [];
        const sm = d.sumber || {};
        const wajib = Number(s.wajib) || 0;
        const langsung = Number(s.langsung) || 0;
        const backup = Number(s.backup) || 0;
        const kosong = Math.max(0, wajib - langsung - backup);
        const draftKosong = Number(d.draft_di_slot_kosong) || 0;
        const potensiDraft = Number(d.potensi_setelah_draft) || progress;
        const c = tone(skorOf(progress, target));

        const LBLK = {
            slot_wajib: ['Slot wajib: per bulan dibanding total', 'num'],
            slot_terpenuhi: ['Slot terpenuhi: per bulan dibanding total', 'num'],
            slot_status: ['Slot wajib: daftar slot dibanding total', 'num'],
            mom_bulan: ['Jumlah MoM final: per bulan dibanding total', 'num']
        };
        const LBLC = {
            slot_kosong: ['Slot wajib tanpa MoM final dan tanpa backup', 'Langsung mengurangi skor.', 'masalah'],
            draft_di_slot_kosong: ['Slot kosong yang sudah ada draft', 'Draft belum difinalkan sehingga belum terhitung.', 'masalah'],
            draft_total: ['MoM berstatus draft tahun ini', 'Belum ikut dihitung sampai difinalkan.', 'info'],
            backup_dipakai: ['Slot ditutup MoM client', 'Dihitung terpenuhi.', 'info'],
            client_tak_terpakai: ['MoM client di hari non-wajib belum terpakai', 'Tidak ada slot kosong di minggunya.', 'info'],
            hari_ganda: ['Tanggal dengan > 1 MoM final', 'Tetap dihitung satu slot.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.slot_wajib) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">Belum jalan</div></div></div>`;
            }
            const skor = Number(v.skor) || 0;
            const tipe = skor >= target ? 'ok' : (skor >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(skor)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.langsung + v.backup)}/${NUM(v.slot_wajib)} slot</div>
            </div></div>`;
        }).join('');

        const hariList = perHari.length ? perHari : ['Senin', 'Rabu', 'Jumat'].map(h => ({ hari: h, wajib: 0, langsung: 0, backup: 0, kosong: 0, skor: 0 }));
        const hariHtml = hariList.map((h, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(h.hari)}</span> <span class="text-muted">(${NUM(h.langsung)} langsung, ${NUM(h.backup)} backup, <b>${NUM(h.kosong)} kosong</b>)</span></div>
            <div class="text-end">${uxPill(PCF(h.skor), h.skor >= target ? 'ok' : (h.skor >= target * 0.8 ? 'warn' : 'bad'))}</div>
        </div>`).join('');

        const urut = slots.slice().reverse();
        const tindakanItems = urut.filter(sl => sl.status === 'kosong').slice(0, 5).map(sl => ({
            judul: `${esc(sl.hari)}, ${TGLF(sl.tanggal)}`,
            ket: sl.draft ? 'Sudah ada draft MoM — segera finalkan agar langsung terhitung.' : 'Belum ada MoM final maupun backup MoM client.',
            kanan: uxPill(sl.draft ? 'Ada draft' : 'Kosong', sl.draft ? 'warn' : 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepatuhan Laporan MoM per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(langsung)}</b> langsung · <b>${NUM(backup)}</b> dibackup MoM client · <b>${NUM(kosong)}</b> kosong (dari ${NUM(wajib)} slot wajib Senin–Rabu–Jumat).</div>
                    ${draftKosong > 0 ? `<div class="small text-warning fw-semibold mt-1"><i class="fa-solid fa-bolt me-1"></i>Potensi cepat: memfinalkan ${NUM(draftKosong)} draft di slot kosong akan menaikkan capaian dari ${PCF(progress)} menjadi ${PCF(potensiDraft)}.</div>` : ''}
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kepatuhan per Hari Wajib</div><div class="ux-sub">Membandingkan kedisiplinan pengisian hari Senin, Rabu, dan Jumat.</div>${hariHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Slot wajib kosong terbaru', 'Slot meeting wajib yang belum punya MoM final maupun backup.', tindakanItems, 'Seluruh slot meeting wajib sudah terpenuhi.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const ST = { langsung: 'Ada MoM', backup: 'Backup client', kosong: 'Kosong' };
        const stChip = (st, draft) => ({ h: uxPill(st === 'kosong' && draft ? 'Kosong (draft)' : (ST[st] || st), st === 'kosong' ? 'bad' : (st === 'langsung' ? 'ok' : 'net')) });
        const awalMinggu = (t) => {
            const x = new Date(t + 'T00:00:00');
            x.setDate(x.getDate() - ((x.getDay() + 6) % 7));
            return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0');
        };
        const mingguMap = {};
        slots.forEach(sl => { const k = awalMinggu(sl.tanggal); (mingguMap[k] = mingguMap[k] || {})[sl.hari] = sl; });
        const mingguKey = Object.keys(mingguMap).sort().reverse();
        const selSlot = (sl) => sl ? stChip(sl.status, sl.draft) : '-';
        const barisMinggu = mingguKey.map(k => [TGLF(k), selSlot(mingguMap[k].Senin), selSlot(mingguMap[k].Rabu), selSlot(mingguMap[k].Jumat)]);
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(v.slot_wajib), NUM(v.langsung), NUM(v.backup), NUM(v.kosong), NUM(v.mom) + ' (' + NUM(v.mom_client) + ' client)', PCF(v.skor)];
        });
        const barisSlot = urut.map(sl => [TGLF(sl.tanggal), sl.hari, stChip(sl.status, sl.draft), sl.jenis || '-', sl.pengganti ? TGLF(sl.pengganti.tanggal) + ' · ' + (sl.pengganti.klien || '-') : '-']);
        const barisKosong = urut.filter(sl => sl.status === 'kosong').map(sl => [TGLF(sl.tanggal), sl.hari, sl.draft ? 'Ada draft, belum final' : 'Belum ada MoM']);
        const barisDraft = (d.drafts || []).map(r => [TGLF(r.tanggal), r.jenis || '-', r.topic || '-']);
        const jenisList = Object.keys(d.per_jenis || {});
        const finalN = Number(sm.final) || 0;
        const barisJenis = jenisList.map(k => [k, NUM(d.per_jenis[k]), finalN > 0 ? PCF((d.per_jenis[k] / finalN) * 100) : '-']);
        const barisClientSisa = (d.client_sisa_list || []).map(r => [TGLF(r.tanggal), r.jenis || '-', r.klien || '-', r.topic || '-']);

        const views = [
            gmView('kosong', 'Slot Kosong', kosong > 0 ? tone(0) : NT, 'Slot Wajib yang Masih Kosong', ['Tanggal', 'Hari', 'Keterangan'], [], barisKosong,
                ['Menampilkan hari wajib tanpa MoM final dan tanpa backup.', 'Menyelesaikan 1 slot menaikkan capaian sebesar ' + (wajib > 0 ? PCF(100 / wajib) : '-') + '.']),
            gmView('minggu', 'Per Minggu', c, 'Meeting Wajib Tiap Minggu (terbaru di atas)', ['Minggu (Senin)', 'Senin', 'Rabu', 'Jumat'], [], barisMinggu,
                ['Menampilkan status Senin, Rabu, dan Jumat per minggu.', 'Slot kosong hanya ditutup MoM client di minggu yang sama.']),
            gmView('slot', 'Daftar Slot', c, 'Seluruh Slot Meeting Wajib (terbaru di atas)', ['Tanggal', 'Hari', 'Status', 'Jenis Meeting', 'Backup MoM Client'], [], barisSlot,
                ['Menampilkan setiap slot wajib beserta pemenuhannya.']),
            gmView('bulan', 'Per Bulan', c, 'Rincian Tiap Bulan', ['Bulan', 'Slot Wajib', 'Ada MoM', 'Backup Client', 'Kosong', 'MoM Final', 'Terpenuhi'], [1, 2, 3, 4, 5, 6], barisBulan,
                ['Menampilkan slot wajib dan MoM tiap bulan.']),
            gmView('draft', 'MoM Draft', NT, 'Seluruh MoM yang Masih Draft', ['Tanggal', 'Jenis Meeting', 'Topik'], [], barisDraft,
                ['Draft tidak ikut dihitung sampai statusnya final.']),
            gmView('client_sisa', 'MoM Client Sisa', NT, 'MoM Client Belum Terpakai Backup', ['Tanggal', 'Jenis Meeting', 'Klien', 'Topik'], [], barisClientSisa,
                ['MoM client pada hari non-wajib yang tidak terpakai menutup slot kosong.', 'Tidak mengubah angka KPI karena slot wajib minggunya sudah terpenuhi.']),
            gmView('jenis', 'Jenis Meeting', NT, 'MoM Final Menurut Jenis Meeting', ['Jenis Meeting', 'Jumlah', 'Porsi'], [1, 2], barisJenis,
                ['Mengelompokkan MoM final menurut jenis meeting.']),
            viewMetode(c, {
                sumber: 'Laporan MoM harian sales dan catatan client.',
                periode: 'Hari kerja Senin, Rabu, Jumat tahun ' + tahun + '.',
                masuk: NUM(sm.final) + ' MoM final (' + NUM(sm.client) + ' berisi catatan client).',
                keluar: NUM(sm.draft) + ' MoM draft tidak dihitung.',
                kelompok: 'Per hari wajib, per minggu, dan per bulan.',
                rumus: 'Capaian = slot wajib terpenuhi ÷ slot wajib × 100%.',
                hasil: NUM(langsung + backup) + ' ÷ ' + NUM(wajib) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? NT : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? NT : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisAdmAkurasi(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const r = d.ringkasan || {};
        const total = Number(r.total) || 0;
        const sama = Number(r.sama) || 0;
        const selisih = Number(r.selisih) || 0;
        const hs = Number(r.hanya_sales) || 0;
        const hf = Number(r.hanya_finance) || 0;
        const bk = Number(r.belum_keduanya) || 0;
        const selisihBanyak = Number(d.selisih_banyak) || 0;
        const perBulan = d.per_bulan || {};
        const sf = d.selisih_field || {};
        const sk = d.selisih_kelompok || {};
        const daftar = d.daftar || [];
        const c = tone(skorOf(progress, target));

        const fmt = (v, tipe) => {
            if (v === '' || v === null || v === undefined) return '(kosong)';
            if (tipe === 'uang') return RPF(v);
            if (tipe === 'angka') return NUM(v);
            if (tipe === 'tanggal') return TGLF(v);
            if (tipe === 'materi' || tipe === 'perusahaan') return 'ID ' + v;
            return String(v);
        };
        const STM = {
            hanya_sales: ['Hanya Sales', 'Finance belum mengisi'],
            hanya_finance: ['Hanya Finance', 'Sales belum mengisi'],
            belum_keduanya: ['Belum keduanya', 'Sales dan Finance belum mengisi']
        };

        const LBLK = {
            total_status: ['Jumlah RKM: semua status dibanding total', 'num'],
            total_bulan: ['Jumlah RKM: per bulan dibanding total', 'num'],
            sama_bulan: ['RKM sama: per bulan dibanding total', 'num'],
            bermasalah: ['RKM belum sama: daftar dibanding hitungan', 'num']
        };
        const LBLC = {
            selisih: ['RKM dengan angka berbeda antara Sales dan Finance', 'Langsung menurunkan akurasi.', 'masalah'],
            hanya_sales: ['RKM hanya diisi Sales', 'Finance belum mengisi sehingga belum bisa dibandingkan.', 'masalah'],
            hanya_finance: ['RKM hanya diisi Finance', 'Sales belum mengisi sehingga belum bisa dibandingkan.', 'masalah'],
            belum_keduanya: ['RKM punya data PA tetapi belum diisi keduanya', 'Dihitung belum sama.', 'masalah'],
            selisih_banyak: ['RKM dengan tiga kolom berbeda atau lebih', 'Kemungkinan salah input satu blok, bukan salah ketik.', 'info'],
            rkm_tanpa_data: ['RKM tanpa data penjualan apa pun', 'Tidak masuk hitungan sama sekali.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 RKM</div></div></div>`;
            }
            const pct = ((v.sama || 0) / v.total) * 100;
            const tipe = pct >= target ? 'ok' : (pct >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pct)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.sama || 0)}/${NUM(v.total)} sama</div>
            </div></div>`;
        }).join('');

        const pihakHtml = [
            ['Admin Sales perlu melengkapi', hf + bk, `${NUM(hf)} hanya Finance + ${NUM(bk)} belum keduanya`, hf + bk > 0 ? 'bad' : 'ok'],
            ['Finance perlu melengkapi', hs + bk, `${NUM(hs)} hanya Sales + ${NUM(bk)} belum keduanya`, hs + bk > 0 ? 'warn' : 'ok'],
            ['Perlu dicocokkan bersama (Selisih)', selisih, selisihBanyak > 0 ? `${NUM(selisihBanyak)} RKM berbeda ≥ 3 kolom` : 'Selisih < 3 kolom per RKM', selisih > 0 ? 'bad' : 'ok']
        ].map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><div class="fw-semibold text-dark">${x[0]}</div><div class="text-muted" style="font-size:.76rem;">${x[2]}</div></div>
            <div class="text-end flex-shrink-0">${uxPill(NUM(x[1]) + ' RKM', x[3])}</div>
        </div>`).join('');

        const kelompokEntries = Object.keys(sk).map(k => [k, Number(sk[k]) || 0]).sort((x, y) => y[1] - x[1]);
        const kelompokHtml = kelompokEntries.length
            ? kelompokEntries.map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">${esc(x[0])}</span>
                <div><b style="color:${x[1] > 0 ? '#be123c' : '#334155'};">${NUM(x[1])} RKM</b> <span class="text-muted">(${selisih > 0 ? PCF((x[1] / selisih) * 100) : '0%'})</span></div>
            </div>`).join('')
            : '<div class="small text-muted">Tidak ada perbedaan kolom.</div>';

        const tindakanItems = daftar.filter(r => !r.ada_rekomendasi).slice(0, 5).map(r => ({
            judul: `${esc(r.nama_materi && r.nama_materi !== '-' ? r.nama_materi : 'RKM #' + r.id_rkm)} · Instruktur: ${esc(r.instruktur_key)}`,
            ket: `Periode kelas ${TGLF(r.tanggal_awal)} s.d. ${TGLF(r.tanggal_akhir)} — belum ada rekomendasi lanjutan`,
            kanan: uxPill('Belum diisi', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Keselarasan Data Sales vs Finance per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(sama)}</b> sama · <b>${NUM(selisih)}</b> selisih · <b>${NUM(hs + hf)}</b> baru satu sisi · <b>${NUM(bk)}</b> belum keduanya (dari ${NUM(total)} RKM terdata pada ${NUM(d.jumlah_kolom)} kolom).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Beban Tindak Lanjut per Pihak</div><div class="ux-sub">Memisahkan pekerjaan melengkapi input dan mencocokkan selisih.</div>${pihakHtml}</div></div>
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sumber Selisih per Kelompok Kolom</div><div class="ux-sub">Kelompok data yang paling sering berbeda antara Sales dan Finance.</div>${kelompokHtml}</div></div>
        </div>
        ${uxTindakan('5 RKM selisih terbaru yang perlu dicocokkan', 'RKM yang kedua sisinya terisi tetapi angkanya tidak sama.', tindakanItems, 'Tidak ada RKM dengan selisih angka antara Sales dan Finance.')}`;

        const kolomList = Object.keys(sf).map(k => [k, Number(sf[k]) || 0]).sort((x, y) => y[1] - x[1]);
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(v.total), NUM(v.sama), NUM(v.selisih), NUM(v.hanya_sales), NUM(v.hanya_finance), NUM(v.belum_keduanya), v.total > 0 ? PCF(((v.sama || 0) / v.total) * 100) : '-'];
        });
        const barisKolom = kolomList.map(x => [x[0], NUM(x[1]), selisih > 0 ? PCF((x[1] / selisih) * 100) : '-']);
        const barisSelisih = daftar.filter(x => x.status === 'selisih').map(x => [TGLF(x.tanggal), 'RKM #' + x.id_rkm, NUM((x.beda || []).length), (x.beda || []).map(b => b.kolom + ': Sales ' + fmt(b.sales, b.tipe) + ' ≠ Finance ' + fmt(b.finance, b.tipe)).join(' | ')]);
        const barisBelum = daftar.filter(x => x.status !== 'selisih').map(x => [TGLF(x.tanggal), 'RKM #' + x.id_rkm, (STM[x.status] || [x.status])[0], (STM[x.status] || ['', '-'])[1]]);

        const views = [
            gmView('selisih', 'RKM Selisih', selisih > 0 ? tone(0) : NT, 'RKM dengan Angka Berbeda (terbaru di atas)', ['Tanggal Awal', 'RKM', 'Kolom Berbeda', 'Rincian (Sales ≠ Finance)'], [2], barisSelisih,
                ['Menampilkan seluruh RKM yang kedua sisinya terisi tetapi ada kolom tidak sama.', 'Bahan langsung untuk dikoreksi bersama.', 'Total RKM belum sama: ' + NUM(d.total_bermasalah) + ' RKM.']),
            gmView('belum', 'Belum Lengkap', (hs + hf + bk) > 0 ? tone(0) : NT, 'RKM yang Belum Lengkap di Salah Satu Sisi', ['Tanggal Awal', 'RKM', 'Status', 'Yang Perlu Melengkapi'], [], barisBelum,
                ['Menampilkan RKM yang baru diisi satu pihak atau belum keduanya.', 'RKM ini dihitung belum sama dan menurunkan akurasi.']),
            gmView('kolom', 'Kolom Berbeda', c, 'Kolom yang Paling Sering Berbeda', ['Kolom', 'RKM Berbeda', 'Porsi dari Selisih'], [1, 2], barisKolom,
                ['Menghitung berapa RKM yang berbeda pada tiap kolom.', 'Menemukan kolom yang paling sering salah input.']),
            gmView('bulan', 'Per Bulan', c, 'Akurasi Tiap Bulan', ['Bulan', 'RKM Terdata', 'Sama', 'Selisih', 'Hanya Sales', 'Hanya Finance', 'Belum Keduanya', 'Akurasi'], [1, 2, 3, 4, 5, 6, 7], barisBulan,
                ['Menampilkan status kecocokan data Sales dan Finance tiap bulan.']),
            viewMetode(c, {
                sumber: 'Data Approval Pendapatan (Finance), Approval Pendapatan Sales, dan PA.',
                periode: 'RKM dengan tanggal awal 1 Januari ' + tahun + ' sampai hari ini.',
                masuk: NUM(total) + ' RKM yang punya data di Sales, Finance, atau PA.',
                keluar: NUM(d.rkm_tanpa_data) + ' RKM tanpa data apa pun tidak dihitung.',
                kelompok: 'Per bulan, per pihak, dan per kelompok kolom.',
                rumus: 'RKM dianggap sama bila ' + NUM(d.jumlah_kolom) + ' kolom cocok. Akurasi = RKM sama ÷ RKM terdata × 100%.',
                hasil: NUM(sama) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? NT : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? NT : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisAdmWebinar(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const bb = Number(d.bulan_berjalan) || 0;
        const total = Number(d.total_webinar) || 0;
        const terisi = Number(d.terisi) || 0;
        const kosong = Math.max(0, total - terisi);
        const peserta = Number(d.total_peserta) || 0;
        const webinar = d.webinar || [];
        const perBulan = d.per_bulan || {};
        const rk = d.ringkasan_kosong || {};
        const kel = d.kelengkapan || {};
        const c = tone(skorOf(progress, target));
        const kosongList = webinar.filter(w => w.status === 'kosong');
        const lewatJml = Number(rk.lewat ?? kosongList.filter(w => w.hari_lewat !== null && w.hari_lewat !== undefined).length) || 0;
        const emailGanda = Number(kel.email_ganda) || 0;
        const pp = (x) => (peserta > 0 ? PCF((x / peserta) * 100) : '-');

        const LBLK = {
            total_webinar: ['Jumlah webinar: daftar dibanding total', 'num'],
            terisi: ['Webinar terisi: per bulan dibanding total', 'num'],
            peserta: ['Jumlah peserta: per bulan dibanding total', 'num']
        };
        const LBLC = {
            webinar_kosong: ['Webinar belum ada pesertanya', 'Menurunkan capaian konsistensi.', 'masalah'],
            kosong_sudah_lewat: ['Dari yang kosong: hari-H sudah lewat', 'Seharusnya data peserta sudah diisi.', 'masalah'],
            bulan_tanpa_jadwal: ['Bulan berjalan tanpa jadwal webinar', 'Tidak dihitung sebagai webinar.', 'info'],
            tanpa_judul: ['Webinar tanpa judul', 'Tetap dihitung selama jadwalnya ada.', 'info'],
            tanpa_hp: ['Peserta tanpa nomor HP', 'Sulit dihubungi untuk tindak lanjut.', 'info'],
            tanpa_perusahaan: ['Peserta tanpa perusahaan', 'Tidak bisa dikaitkan ke klien.', 'info'],
            tanpa_sales: ['Peserta tanpa sales', 'Tidak bisa dilacak ke sales.', 'info'],
            email_ganda: ['Email ganda dalam satu webinar', 'Kemungkinan peserta terinput dua kali.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const m = perBulan[bulanKey(tahun, i + 1)];
            if (!m || !m.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">${i + 1 <= bb ? 'Tanpa jadwal' : 'Belum jalan'}</div></div></div>`;
            }
            const lengkap = m.kosong === 0;
            const st = UX_ST[lengkap ? 'ok' : 'bad'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${NUM(m.terisi)}/${NUM(m.total)}</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(m.peserta)} peserta</div>
            </div></div>`;
        }).join('');

        const kelHtml = [
            ['Nomor HP terisi', peserta - (Number(kel.tanpa_hp) || 0), (Number(kel.tanpa_hp) || 0) > 0 ? 'warn' : 'ok'],
            ['Perusahaan terisi', peserta - (Number(kel.tanpa_perusahaan) || 0), (Number(kel.tanpa_perusahaan) || 0) > 0 ? 'warn' : 'ok'],
            ['Sales terisi', peserta - (Number(kel.tanpa_sales) || 0), (Number(kel.tanpa_sales) || 0) > 0 ? 'warn' : 'ok']
        ].map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${x[0]}</span>
            <div><b>${NUM(x[1])}/${NUM(peserta)}</b> <span class="text-muted">(${pp(x[1])})</span></div>
        </div>`).join('') + `<div class="d-flex justify-content-between align-items-center py-2 border-top small">
            <span class="fw-semibold text-dark">Deteksi email ganda</span>
            ${uxPill(NUM(emailGanda) + ' kasus', emailGanda > 0 ? 'warn' : 'ok')}
        </div>`;

        const tindakanItems = kosongList.slice().sort((x, y) => (Number(y.hari_lewat) || -1) - (Number(x.hari_lewat) || -1)).slice(0, 5).map(w => ({
            judul: esc(potongTeks(w.judul || w.tema || 'Tanpa judul', 48)),
            ket: `Bulan ${namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0'))} · Hari-H ${TGLF(w.planned_date)}`,
            kanan: w.hari_lewat !== null && w.hari_lewat !== undefined ? uxPill('Lewat ' + NUM(w.hari_lewat) + ' hr', 'bad') : uxPill('Belum jatuh tempo', 'net')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Pengisian Peserta Webinar per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(terisi)}</b> dari <b>${NUM(total)}</b> webinar terisi · Total <b>${NUM(peserta)}</b> peserta (rata-rata ${NUM(terisi > 0 ? peserta / terisi : 0)}/webinar) · <b>${NUM(lewatJml)}</b> tunggakan sudah lewat hari-H.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kelengkapan & Kebersihan Data Peserta</div><div class="ux-sub">Memastikan data peserta siap ditindaklanjuti tim sales.</div>${kelHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Webinar belum diisi data pesertanya', 'Diurutkan dari yang paling lama melewati hari-H.', tindakanItems, 'Seluruh webinar sudah memiliki data peserta.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const stW = (w) => ({ h: uxPill(w.status === 'terisi' ? 'Sudah ada peserta' : 'Belum diisi', w.status === 'terisi' ? 'ok' : 'bad') });
        const barisWebinar = webinar.map(w => [namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0')), w.tema || '-', w.judul || '-', TGLF(w.planned_date), NUM(w.peserta), stW(w)]);
        const barisKosong = kosongList.slice().sort((x, y) => (Number(y.hari_lewat) || -1) - (Number(x.hari_lewat) || -1)).map(w => [namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0')), w.tema || '-', w.judul || '-', TGLF(w.planned_date), w.hari_lewat !== null && w.hari_lewat !== undefined ? NUM(w.hari_lewat) + ' hari' : 'Belum jatuh tempo']);
        const barisKel = webinar.filter(w => w.peserta > 0).map(w => [namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0')), w.judul || w.tema || '-', NUM(w.peserta), NUM(w.tanpa_hp), NUM(w.tanpa_perusahaan), NUM(w.tanpa_sales), NUM(w.email_ganda)]);
        const peta = (o) => Object.keys(o || {}).map(k => [k, NUM(o[k]), pp(o[k])]);

        const views = [
            gmView('kosong', 'Belum Diisi', kosong > 0 ? tone(0) : NT, 'Webinar yang Belum Ada Pesertanya (terlama lewat di atas)', ['Bulan', 'Tema', 'Judul', 'Tanggal Hari-H', 'Status Waktu'], [4], barisKosong,
                ['Menampilkan seluruh webinar yang belum memiliki data peserta.', 'Mengisi 1 webinar menaikkan capaian sebesar ' + (total > 0 ? PCF(100 / total) : '-') + '.']),
            gmView('webinar', 'Per Webinar', c, 'Seluruh Webinar sampai Bulan Berjalan', ['Bulan', 'Tema', 'Judul', 'Tanggal Hari-H', 'Peserta', 'Status'], [4], barisWebinar,
                ['Menampilkan setiap webinar beserta jumlah peserta yang diinput.']),
            gmView('kelengkapan', 'Kelengkapan Peserta', NT, 'Kelengkapan Data Tiap Webinar', ['Bulan', 'Webinar', 'Peserta', 'Tanpa HP', 'Tanpa Perusahaan', 'Tanpa Sales', 'Email Ganda'], [2, 3, 4, 5, 6], barisKel,
                ['Menghitung kolom peserta yang masih kosong dan email ganda.']),
            gmView('sales', 'Per Sales', NT, 'Peserta Menurut Sales', ['Kode Sales', 'Peserta', 'Porsi'], [1, 2], peta(d.per_sales),
                ['Mengelompokkan peserta menurut sales pembawa.']),
            gmView('info', 'Sumber Info', NT, 'Dari Mana Peserta Tahu Webinar', ['Sumber Info', 'Peserta', 'Porsi'], [1, 2], peta(d.per_info),
                ['Mengelompokkan peserta menurut sumber informasi.']),
            gmView('paket', 'Paket', NT, 'Peserta Menurut Paket', ['Paket', 'Peserta', 'Porsi'], [1, 2], peta(d.per_paket),
                ['Mengelompokkan peserta menurut paket yang dipilih.']),
            viewMetode(c, {
                sumber: 'Jadwal webinar dan Data Peserta Webinar.',
                periode: 'Webinar tahun ' + tahun + ' dari Januari sampai bulan berjalan.',
                masuk: NUM(total) + ' webinar yang jadwalnya sudah dibuat.',
                keluar: NUM(d.bulan_tanpa_jadwal) + ' bulan berjalan tanpa jadwal tidak dihitung.',
                kelompok: 'Per webinar, per bulan, dan mutu data peserta.',
                rumus: 'Webinar terisi bila punya minimal 1 peserta. Capaian = terisi ÷ total × 100%.',
                hasil: NUM(terisi) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? NT : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? NT : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: SALES, REVENUE, DAN PROJECT
    // ======================================================================

    function analisisRevenuePerusahaan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const bersih = Number(d.progress) || 0;
        const jml = Number(d.jumlah_valid) || 0;
        const persen = target > 0 ? (bersih / target) * 100 : 0;
        const c = tone(skorOf(bersih, target));
        const sb = d.sumber || {};
        const bv = sb.belum_valid || {};
        const p = d.person;
        const perBulan = d.per_bulan || {};
        const perSales = d.per_sales || [];
        const perKlien = d.per_perusahaan || [];
        const perMateri = d.per_materi || [];
        const rows = d.rows || [];
        const anomali = d.anomali || [];
        const totalAnomali = Number(d.total_anomali) || 0;

        const LBLK = {
            bersih_db: ['Total bersih: hitung ulang langsung', 'rp'],
            bersih_bulan: ['Total bersih: jumlah per bulan', 'rp'],
            bersih_sales: ['Total bersih: jumlah per sales', 'rp'],
            kotor_db: ['Penjualan kotor: hitung ulang langsung', 'rp'],
            jumlah_db: ['Jumlah data valid: hitung ulang langsung', 'num'],
            jumlah_bulan: ['Jumlah data valid: per bulan', 'num'],
            jumlah_sales: ['Jumlah data valid: per sales', 'num'],
            kpi_dibulatkan: ['Angka KPI dibanding total asli', 'rp']
        };
        const LBLC = {
            bersih_nol: ['Nilai bersih masih 0', 'Penjualan kotor ada, tetapi perhitungan bersih belum diisi.', 'masalah', 'rp'],
            bersih_negatif: ['Nilai bersih negatif', 'Mengurangi total pendapatan. Periksa input biayanya.', 'masalah'],
            bersih_lebih_kotor: ['Nilai bersih lebih besar dari kotor', 'Tidak wajar, bersih seharusnya tidak melebihi kotor.', 'masalah'],
            bersih_lebih_formula: ['Bersih lebih besar dari kotor dikurangi biaya', 'Perhitungan mungkin belum diperbarui.', 'info'],
            kotor_nol: ['Harga net atau jumlah peserta 0', 'Tidak punya nilai penjualan kotor.', 'masalah'],
            tanpa_sales: ['Transaksi tanpa nama sales', 'Tidak bisa dilacak ke sales.', 'masalah'],
            tanpa_materi: ['Transaksi tanpa materi', 'Materi belum tercatat.', 'info'],
            tanpa_perusahaan: ['Transaksi tanpa perusahaan', 'Perusahaan belum tercatat.', 'info'],
            belum_valid: ['Transaksi belum divalidasi', 'Belum ikut dihitung sampai disetujui.', 'info', 'rp'],
            tanpa_tanggal: ['Transaksi tanpa tanggal mulai', 'Tidak masuk tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const totalKotor = BULAN.reduce((s, _, i) => s + (Number((perBulan[bulanKey(tahun, i + 1)] || {}).kotor) || 0), 0);
        const marginBersih = totalKotor > 0 ? (bersih / totalKotor) * 100 : 0;
        const jatahBln = target > 0 ? target / 12 : 0;

        // 1. Grid 12 Bulan Pendapatan Bersih
        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)] || { transaksi: 0, kotor: 0, bersih: 0 };
            const b = Number(v.bersih) || 0;
            const tipe = b === 0 ? 'net' : (jatahBln > 0 && b >= jatahBln ? 'ok' : 'warn');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold small" style="color:${st.text};">${b > 0 ? RPS(b) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${v.transaksi > 0 ? NUM(v.transaksi) + ' trx' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        // 2. Panel Kontribusi Sales & Klien Teratas
        const salesHtml = perSales.slice(0, 6).map((s, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(s.nama)}</span> <span class="text-muted">(${NUM(s.transaksi)} trx)</span></div>
            <div class="text-end"><b>${RPF(s.bersih)}</b> <span class="text-muted">(${bersih > 0 ? PCF((s.bersih / bersih) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data sales.</div>';

        const klienHtml = perKlien.slice(0, 6).map((k, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div class="text-truncate me-2"><span class="fw-semibold text-dark">${esc(k.nama)}</span> <span class="text-muted">(${NUM(k.transaksi)} trx)</span></div>
            <div class="text-end text-nowrap"><b>${RPF(k.bersih)}</b> <span class="text-muted">(${bersih > 0 ? PCF((k.bersih / bersih) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data klien.</div>';

        const orangInfo = p
            ? `<div class="small text-muted mt-1">Kontribusi <b>${esc(p.nama)}</b>: ${p.ada ? RPF(p.bersih) + ' dari ' + NUM(p.transaksi) + ' transaksi (' + (bersih > 0 ? PCF((p.bersih / bersih) * 100) : '0%') + ')' : 'belum ada transaksi valid'}.</div>`
            : '';

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Gambaran Pendapatan Bersih Tahun ${tahun}</div>
                    <div class="ux-sub mb-0">Dari <b>${NUM(jml)}</b> transaksi valid · Penjualan kotor <b>${RPF(totalKotor)}</b> → Bersih <b>${RPF(bersih)}</b> (margin <b>${PCF(marginBersih)}</b>).</div>
                    ${(Number(bv.jumlah) || 0) > 0 ? `<div class="small text-warning fw-semibold mt-1"><i class="fa-solid fa-clock me-1"></i>${NUM(bv.jumlah)} transaksi belum divalidasi senilai${RPF(bv.bersih)} belum masuk hitungan.</div>` : ''}
                    ${orangInfo}
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="small fw-semibold text-muted mb-2">Pendapatan Bersih per Bulan (patokan rata-rata ${jatahBln > 0 ? RPS(jatahBln) : '-'}/bulan)</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kontribusi per Sales</div><div class="ux-sub">Penyumbang pendapatan bersih terbesar tahun ${tahun}.</div>${salesHtml}</div></div>
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Klien Penyumbang Terbesar</div><div class="ux-sub">Perusahaan dengan total nilai bersih tertinggi.</div>${klienHtml}</div></div>
        </div>`;

        const tindakanItems = anomali.slice(0, 5).map(r => ({
            judul: `${esc(r.perusahaan || 'Tanpa perusahaan')} · Sales: ${esc(r.sales || '-')}`,
            ket: `${TGLF(r.tanggal)} · ${esc((r.alasan || []).map(k => (LBLC[k] || [k])[0]).join(', '))}`,
            kanan: `<div class="fw-bold text-danger">${RPF(r.bersih)}</div><div class="text-muted" style="font-size:.75rem;">Kotor ${RPF(r.kotor)}</div>`
        }));
        const blokTindakan = uxTindakan(
            'Transaksi yang perlu diperiksa segera',
            'Transaksi janggal yang dapat menggeser keakuratan angka pendapatan.',
            tindakanItems,
            'Tidak ada transaksi bermasalah saat ini.'
        );

        const persenDari = (n) => (bersih > 0 ? PCF((n / bersih) * 100) : '-');
        const ya = { h: uxPill('Ya', 'ok') };
        const tidak = { h: uxPill('Tidak', 'net') };

        let kum = 0;
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)] || { transaksi: 0, kotor: 0, bersih: 0 };
            const b = Number(v.bersih) || 0;
            kum += b;
            return [nm, NUM(v.transaksi), RPF(v.kotor), RPF(b), RPF(kum), target > 0 ? PCF((kum / target) * 100) : '-'];
        });
        const barisSales = perSales.map(s => [s.nama, NUM(s.transaksi), RPF(s.kotor), RPF(s.bersih), s.kotor > 0 ? PCF((s.bersih / s.kotor) * 100) : '-', persenDari(s.bersih)]);
        const barisKlien = perKlien.map(k => [k.nama, NUM(k.transaksi), RPF(k.bersih), persenDari(k.bersih)]);
        const barisMateri = perMateri.map(k => [k.nama, NUM(k.transaksi), RPF(k.bersih), persenDari(k.bersih)]);
        const barisData = rows.map(r => [TGLF(r.tanggal), r.sales, r.perusahaan || '-', r.materi || '-', NUM(r.pax), RPF(r.harga), RPF(r.kotor), RPF(r.bersih)]);
        const barisAnomali = anomali.map(r => [TGLF(r.tanggal), r.sales, r.perusahaan || '-', RPF(r.kotor), RPF(r.bersih), (r.alasan || []).map(k => (LBLC[k] || [k])[0]).join(', ')]);
        const barisSumber = [
            ['Seluruh data di Validasi Penjualan Sales', NUM(sb.total_semua), '-'],
            ['Tanggal mulai di tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['Tanggal mulai di tahun lain', NUM(sb.tahun_lain), tidak],
            ['Tanpa tanggal mulai', NUM(sb.tanpa_tanggal), tidak],
            ['Status valid', NUM(sb.valid), ya],
            ['Belum valid (' + RPF(bv.bersih) + ')', NUM(bv.jumlah), tidak]
        ];

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Pendapatan Tiap Bulan', ['Bulan', 'Data', 'Kotor', 'Bersih', 'Kumulatif', '% Kumulatif'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan penjualan kotor dan bersih tiap bulan.', 'Melihat bulan yang kuat atau lemah.', 'Total bersih seluruh bulan menjadi angka KPI.']),
            gmView('sales', 'Per Sales', c, 'Kontribusi Tiap Sales', ['Sales', 'Data', 'Kotor', 'Bersih', 'Margin', 'Kontribusi'], [1, 2, 3, 4, 5], barisSales,
                ['Memecah pendapatan bersih menurut sales.', 'Melihat penyumbang terbesar.', 'Data tanpa sales tetap dihitung di KPI.']),
            gmView('klien', 'Per Klien', c, 'Klien Terbesar', ['Perusahaan', 'Data', 'Bersih', 'Kontribusi'], [1, 2, 3], barisKlien,
                ['Menampilkan perusahaan penyumbang pendapatan terbesar.', 'Melihat ketergantungan pada klien tertentu.', 'Tidak mengubah angka KPI.']),
            gmView('materi', 'Per Materi', c, 'Materi Terlaris', ['Materi', 'Data', 'Bersih', 'Kontribusi'], [1, 2, 3], barisMateri,
                ['Menampilkan materi dengan pendapatan terbesar.', 'Menentukan materi yang paling menghasilkan.', 'Tidak mengubah angka KPI.']),
            gmView('data', 'Data Pembentuk', c, 'Transaksi Asal', ['Tanggal', 'Sales', 'Perusahaan', 'Materi', 'Peserta', 'Harga Net', 'Kotor', 'Bersih'], [4, 5, 6, 7], barisData,
                ['Menampilkan transaksi valid pembentuk angka pendapatan.', 'Menelusuri angka KPI sampai ke transaksi asalnya.', 'Nilai bersih tiap transaksi dijumlahkan menjadi angka KPI.']),
            gmView('anomali', 'Data Bermasalah', totalAnomali > 0 ? tone(0) : tone(100), 'Transaksi yang Janggal', ['Tanggal', 'Sales', 'Perusahaan', 'Kotor', 'Bersih', 'Masalah'], [3, 4], barisAnomali,
                ['Menampilkan transaksi valid yang nilainya janggal atau belum lengkap.', 'Menemukan data yang perlu diperbaiki.', 'Nilai 0 atau negatif menurunkan pendapatan.']),
            viewMetode(c, {
                sumber: 'Menu Validasi Penjualan Sales.',
                periode: 'Tanggal mulai kelas tahun ' + tahun + '.',
                masuk: NUM(sb.valid) + ' data berstatus valid.',
                keluar: NUM(bv.jumlah) + ' belum valid, ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal.',
                kelompok: 'Per bulan, sales, klien, dan materi.',
                rumus: 'Pendapatan = jumlah penjualan bersih seluruh data valid.',
                hasil: RPF(bersih) + (target > 0 ? ' (' + PCF(persen) + ' dari target ' + RPF(target) + ')' : '')
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan + blokTindakan, views);
    }

    function analisisCac(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const batas = Number(d.batas) || 10;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const berhasil = Number(d.berhasil) || 0;
        const melewati = Number(d.melewati) || 0;
        const kotor = Number(d.sum_kotor) || 0;
        const biaya = Number(d.sum_biaya) || 0;
        const rasio = kotor > 0 ? (biaya / kotor) * 100 : 0;
        const c = tone(skorOf(progress, target));
        const sb = d.sumber || {};
        const st = d.status || {};
        const perBulan = d.per_bulan || {};
        const perSales = d.per_sales || [];
        const melewatiList = d.melewati_list || [];
        const kosongList = d.kosong_list || [];
        const dist = d.distribusi || {};
        const KOMP = { total_pa: 'Total PA', oleh_oleh: 'Oleh-oleh', entertainment: 'Entertainment', cashback: 'Cashback', uang_saku: 'Uang saku', akomodasi: 'Akomodasi', transportasi: 'Transportasi' };
        const DIST = { kosong: 'Biaya kosong', '0_5': '0% - 5%', '5_10': '5% - 10%', '10_15': '10% - 15%', '15_20': '15% - 20%', lebih_20: 'Di atas 20%', kotor_nol: 'Kotor 0' };

        const LBLK = {
            lolos_db: ['Data berhasil: hitung ulang langsung', 'num'],
            total_db: ['Jumlah data valid: hitung ulang langsung', 'num'],
            lolos_status: ['Data berhasil: kosong + dalam batas', 'num'],
            lolos_bulan: ['Data berhasil: per bulan', 'num'],
            lolos_sales: ['Data berhasil: per sales', 'num'],
            total_bulan: ['Jumlah data: per bulan', 'num'],
            total_sales: ['Jumlah data: per sales', 'num'],
            total_status: ['Jumlah data: semua status', 'num']
        };
        const LBLC = {
            lolos_kosong: ['Berhasil karena biaya kosong', 'Jika biaya belum diinput, capaian terlihat lebih tinggi.', 'masalah'],
            kotor_nol: ['Harga net atau peserta 0 dengan biaya ada', 'Rasio tidak bisa dihitung sehingga dihitung gagal.', 'masalah'],
            tanpa_sales: ['Data tanpa sales', 'Tidak punya kode sales.', 'masalah'],
            belum_valid: ['Data belum divalidasi', 'Belum ikut dihitung.', 'info'],
            tanpa_tanggal: ['Data tanpa tanggal mulai', 'Tidak masuk tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">Kosong</div></div></div>`;
            }
            const pp = (v.lolos / v.total) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.85 ? 'warn' : 'bad');
            const ux = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${ux.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${ux.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.lolos)}/${NUM(v.total)} wajar</div>
            </div></div>`;
        }).join('');

        const kompList = Object.keys(d.komponen || {}).map(k => ({ k, v: Number(d.komponen[k]) || 0 })).sort((x, y) => y.v - x.v);
        const kompRowsHtml = kompList.filter(x => x.v > 0).map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${esc(KOMP[x.k] || x.k)}</span>
            <div class="text-end"><b>${RPF(x.v)}</b> <span class="text-muted">(${biaya > 0 ? PCF((x.v / biaya) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada biaya akuisisi tercatat tahun ini.</div>';

        const salesRowsHtml = perSales.map((s, idx) => {
            const rs = s.kotor > 0 ? (s.biaya / s.kotor) * 100 : 0;
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(s.nama)}</span> <span class="text-muted">(${NUM(s.lolos)}/${NUM(s.transaksi)} wajar)</span></div>
                <div class="text-end"><b style="color:${rs <= batas ? '#15803d' : '#be123c'};">${PCF(rs)}</b> <span class="text-muted">(${RPF(s.biaya)})</span></div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data sales.</div>';

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kendali Biaya Akuisisi per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Total biaya <b>${RPF(biaya)}</b> dari penjualan kotor <b>${RPF(kotor)}</b> (rasio keseluruhan <b>${PCF(rasio)}</b>, batas wajar ≤ ${batas}%).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Rincian Pos Biaya Akuisisi</div><div class="ux-sub">Pos biaya terbesar paling efektif ditekan.</div>${kompRowsHtml}</div></div>
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Rasio Biaya per Sales</div><div class="ux-sub">Diurutkan dari rasio biaya tertinggi.</div>${salesRowsHtml}</div></div>
        </div>`;

        const tindakanItems = melewatiList.slice(0, 5).map(t => ({
            judul: `${esc(t.perusahaan || 'Tanpa perusahaan')} · Sales: ${esc(t.sales || '-')}`,
            ket: `${TGLF(t.tanggal)} · Penyebab terbesar: <b>${esc(t.penyebab ? (KOMP[t.penyebab] || t.penyebab) : 'Harga/peserta kosong')}</b> (${RPF(t.biaya)})`,
            kanan: uxPill(t.kotor > 0 ? PCF(t.persen) : 'Kotor 0', 'bad')
        }));
        const blokTindakan = uxTindakan(
            '5 Transaksi paling boros yang perlu dievaluasi',
            'Transaksi dengan rasio biaya tertinggi yang melewati batas ' + batas + '%.',
            tindakanItems,
            'Semua transaksi berada dalam batas biaya wajar.'
        );

        const pr = (x) => (total > 0 ? PCF((x / total) * 100) : '-');
        const ya = { h: uxPill('Ya', 'ok') };
        const tidak = { h: uxPill('Tidak', 'net') };

        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(v.total), NUM(v.lolos), NUM(v.total - v.lolos), PCF((v.lolos / v.total) * 100)];
        });
        const barisSebaran = [
            ['Status', 'Berhasil: biaya kosong', NUM(st.lolos_kosong), pr(Number(st.lolos_kosong) || 0)],
            ['Status', 'Berhasil: rasio ≤ ' + batas + '%', NUM(st.lolos_batas), pr(Number(st.lolos_batas) || 0)],
            ['Status', 'Gagal: rasio > ' + batas + '%', NUM(st.lewat), pr(Number(st.lewat) || 0)],
            ['Status', 'Gagal: harga net atau peserta 0', NUM(st.kotor_nol), pr(Number(st.kotor_nol) || 0)]
        ].concat(Object.keys(DIST).map(k => ['Rasio biaya', DIST[k], NUM(dist[k]), pr(Number(dist[k]) || 0)]));
        const barisKomp = kompList.map(x => [KOMP[x.k] || x.k, RPF(x.v), biaya > 0 ? PCF((x.v / biaya) * 100) : '-', kotor > 0 ? PCF((x.v / kotor) * 100) : '-']);
        const barisSales = perSales.map(s => [s.nama, NUM(s.transaksi), NUM(s.lolos), NUM(s.kosong), s.transaksi > 0 ? PCF((s.lolos / s.transaksi) * 100) : '-', RPF(s.kotor), RPF(s.biaya), s.kotor > 0 ? PCF((s.biaya / s.kotor) * 100) : '-']);
        const barisGagal = melewatiList.map(t => [TGLF(t.tanggal), t.perusahaan || '-', t.sales, RPF(t.kotor), RPF(t.biaya), t.kotor > 0 ? PCF(t.persen) : '-', t.penyebab ? (KOMP[t.penyebab] || t.penyebab) + ' (' + RPF(t.penyebab_nilai) + ')' : 'Harga/peserta kosong']);
        const barisKosong = kosongList.map(t => [TGLF(t.tanggal), t.perusahaan || '-', t.sales, RPF(t.kotor)]);
        const barisSumber = [
            ['Seluruh data Validasi Penjualan Sales', NUM(sb.total_semua), '-'],
            ['Tanggal mulai di tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['Tahun lain', NUM(sb.tahun_lain), tidak],
            ['Tanpa tanggal mulai', NUM(sb.tanpa_tanggal), tidak],
            ['Belum valid', NUM(sb.belum_valid), tidak],
            ['Status valid', NUM(sb.valid), ya]
        ];

        const views = [
            gmView('gagal', 'Data Gagal', melewati > 0 ? tone(0) : tone(100), 'Transaksi Biaya Tinggi', ['Tanggal', 'Perusahaan', 'Sales', 'Kotor', 'Biaya', 'Rasio', 'Penyebab Terbesar'], [3, 4, 5], barisGagal,
                ['Menampilkan transaksi yang melewati batas biaya.', 'Menemukan pos biaya yang perlu ditekan.', 'Menekan biaya transaksi ini menaikkan capaian.']),
            gmView('komponen', 'Komposisi Biaya', c, 'Isi Biaya', ['Komponen', 'Total', '% dari Biaya', '% dari Kotor'], [1, 2, 3], barisKomp,
                ['Menjumlahkan biaya menurut jenisnya.', 'Mengetahui pos biaya terbesar.', 'Pos terbesar paling efektif ditekan.']),
            gmView('sales', 'Per Sales', c, 'Perbandingan Antar Sales', ['Sales', 'Data', 'Berhasil', 'Biaya Kosong', 'Capaian', 'Kotor', 'Biaya', 'Rasio'], [1, 2, 3, 4, 5, 6, 7], barisSales,
                ['Membandingkan rasio biaya tiap sales.', 'Menentukan sales yang perlu ditinjau lebih dulu.', 'Tidak mengubah angka KPI.']),
            gmView('bulan', 'Per Bulan', c, 'Capaian Tiap Bulan', ['Bulan', 'Data', 'Berhasil', 'Gagal', 'Capaian'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan jumlah transaksi berhasil dan gagal tiap bulan.', 'Melihat bulan ketika biaya membengkak.', 'Seluruh transaksi setahun membentuk angka KPI.']),
            gmView('sebaran', 'Sebaran Data', c, 'Pembagian Transaksi', ['Kelompok', 'Kategori', 'Data', 'Persentase'], [2, 3], barisSebaran,
                ['Mengelompokkan transaksi menurut status dan besar rasio biayanya.', 'Melihat sebaran kegagalan.', 'Rasio di atas ' + batas + '% dihitung gagal.']),
            gmView('kosong', 'Biaya Kosong', (Number(st.lolos_kosong) || 0) > 0 ? tone(65) : tone(100), 'Berhasil karena Biaya Kosong', ['Tanggal', 'Perusahaan', 'Sales', 'Kotor'], [3], barisKosong,
                ['Menampilkan transaksi yang belum ada catatan biayanya.', 'Memeriksa apakah biaya memang nol atau belum diisi.', 'Biaya belum diisi membuat capaian terlihat lebih tinggi.']),
            viewMetode(c, {
                sumber: 'Menu Validasi Penjualan Sales.',
                periode: 'Tanggal mulai kelas tahun ' + tahun + '.',
                masuk: NUM(sb.valid) + ' data valid.',
                keluar: NUM(sb.belum_valid) + ' belum valid.',
                kelompok: 'Per komponen biaya, per sales, dan per bulan.',
                rumus: 'Berhasil bila total biaya ≤ ' + batas + '% penjualan kotor. Capaian = berhasil ÷ total × 100%.',
                hasil: NUM(berhasil) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan + blokTindakan, views);
    }

    function analisisKinerjaSales(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const jmlSales = Number(d.jumlah_sales) || 0;
        const hariKerja = Number(d.hari_kerja) || 0;
        const kemungkinan = Number(d.kemungkinan) || 0;
        const aktif = Number(d.aktif) || 0;
        const c = tone(skorOf(progress, target));
        const perBulan = d.per_bulan || {};
        const perSales = d.per_sales || [];
        const matriks = d.matriks || {};
        const tanpa = d.sales_tanpa_aktivitas || [];

        const LBLK = {
            hari_kerja: ['Hari kerja: jumlah per bulan', 'num'],
            kemungkinan: ['Total kemungkinan: jumlah per bulan', 'num'],
            kemungkinan_kali: ['Total kemungkinan: hari kerja × jumlah sales', 'num'],
            aktif_sales: ['Sales-hari aktif: jumlah per sales', 'num'],
            aktif_bulan: ['Sales-hari aktif: jumlah per bulan', 'num'],
            aktif_harian: ['Sales-hari aktif: hitungan harian', 'num'],
            persen: ['Persentase: aktif ÷ kemungkinan × 100%', 'pc']
        };
        const LBLC = {
            sales_tanpa_aktivitas: ['Sales tanpa aktivitas sepanjang periode', 'Terdaftar aktif tetapi belum punya satu pun aktivitas.', 'masalah'],
            aktivitas_luar_sales: ['Aktivitas dari kode bukan sales aktif', 'Tidak dihitung karena kodenya bukan sales aktif.', 'info'],
            aktivitas_tanpa_sales: ['Aktivitas tanpa kode sales', 'Tidak bisa dihubungkan ke sales mana pun.', 'masalah'],
            aktivitas_akhir_pekan: ['Aktivitas di akhir pekan', 'Tidak dihitung karena KPI hanya menghitung hari kerja.', 'info'],
            aktivitas_ganda: ['Aktivitas ganda di hari yang sama', 'Beberapa aktivitas dalam sehari dihitung satu hari aktif.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC, { sales_tanpa_aktivitas: tanpa.join(', ') });
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.kemungkinan) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">Kosong</div></div></div>`;
            }
            const pp = (v.aktif / v.kemungkinan) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.aktif)}/${NUM(v.kemungkinan)}</div>
            </div></div>`;
        }).join('');

        const salesUrut = perSales.slice().sort((x, y) => Number(x.hari_aktif) - Number(y.hari_aktif));
        const salesHtml = perSales.map((s, idx) => {
            const pp = hariKerja > 0 ? (s.hari_aktif / hariKerja) * 100 : 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(s.nama)}</span> <span class="text-muted">(${NUM(s.hari_aktif)}/${NUM(hariKerja)} hr)</span></div>
                <div class="text-end">${uxPill(PCF(pp), tipe)}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data sales.</div>';

        const tindakanItems = salesUrut.filter(s => hariKerja > 0 && (s.hari_aktif / hariKerja) * 100 < target).slice(0, 5).map(s => {
            const pp = hariKerja > 0 ? (s.hari_aktif / hariKerja) * 100 : 0;
            const kurangHr = Math.max(0, Math.ceil((target / 100) * hariKerja) - s.hari_aktif);
            return {
                judul: esc(s.nama),
                ket: `Aktif ${NUM(s.hari_aktif)} dari ${NUM(hariKerja)} hari kerja · Kurang sekitar ${NUM(kurangHr)} hari aktif`,
                kanan: uxPill(PCF(pp), pp < target * 0.7 ? 'bad' : 'warn')
            };
        });

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Keaktifan Harian Sales per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Periode ${tanggalRentang(d)} · <b>${NUM(jmlSales)}</b> sales aktif · <b>${NUM(hariKerja)}</b> hari kerja (Senin–Jumat) · <b>${NUM(aktif)}</b> dari <b>${NUM(kemungkinan)}</b> sales-hari aktif.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Rapor Keaktifan Seluruh Sales</div><div class="ux-sub">Persentase hari kerja yang memiliki minimal 1 aktivitas.</div><div style="max-height:260px;overflow:auto;">${salesHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('Sales yang perlu diingatkan', 'Diurutkan dari tingkat keaktifan terendah di bawah target ' + PCF(target) + '.', tindakanItems, 'Seluruh sales sudah memenuhi target keaktifan.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisSales = perSales.map(s => {
            const pp = hariKerja > 0 ? (s.hari_aktif / hariKerja) * 100 : 0;
            return [s.nama, NUM(s.hari_aktif), NUM(hariKerja), { h: uxPill(PCF(pp), pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad')) }, NUM(s.aktivitas), NUM(s.aktivitas_total)];
        });
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(v.hari_kerja), NUM(v.kemungkinan), NUM(v.aktif), v.kemungkinan > 0 ? PCF((v.aktif / v.kemungkinan) * 100) : '-'];
        });
        const barisPeta = perSales.map(s => [s.nama].concat(BULAN.map((nm, i) => {
            const bk = bulanKey(tahun, i + 1);
            const hk = Number((perBulan[bk] || {}).hari_kerja) || 0;
            if (!hk) return '-';
            const n = Number((matriks[s.kode] || {})[bk]) || 0;
            const pp = (n / hk) * 100;
            const sh = shade(pp);
            return { h: `<span class="d-block text-center rounded-2 fw-bold py-1 px-1" style="background:${sh.bg};color:${sh.fg};min-width:44px;font-size:.8rem;" title="${n} dari ${hk} hari kerja">${pp.toFixed(0)}%</span>` };
        })));

        const views = [
            gmView('sales', 'Per Sales', c, 'Keaktifan Tiap Sales', ['Sales', 'Hari Aktif', 'Hari Kerja', 'Keaktifan', 'Aktivitas (hari kerja)', 'Aktivitas (seluruhnya)'], [1, 2, 4, 5], barisSales,
                ['Membandingkan hari aktif tiap sales dengan seluruh hari kerja.', 'Melihat sales yang rajin dan yang jarang mencatat aktivitas.', 'Hari aktif semua sales dijumlahkan menjadi angka KPI.']),
            gmView('peta', 'Peta Keaktifan', c, 'Peta Keaktifan per Sales dan Bulan', ['Sales'].concat(BULAN.map(nm => nm.slice(0, 3))), [], barisPeta,
                ['Menampilkan persentase hari kerja yang punya aktivitas per sales dan per bulan.', 'Menemukan pola sales atau bulan yang selalu rendah.', 'Petak merah menandakan keaktifan rendah.']),
            gmView('bulan', 'Per Bulan', c, 'Keaktifan Tiap Bulan', ['Bulan', 'Hari Kerja', 'Kemungkinan', 'Aktif', 'Persentase'], [1, 2, 3, 4], barisBulan,
                ['Membandingkan total kemungkinan dengan sales-hari aktif tiap bulan.', 'Melihat bulan ketika keaktifan menurun.', 'Seluruh bulan digabung menjadi capaian tahunan.']),
            viewMetode(c, {
                sumber: 'Catatan aktivitas harian sales.',
                periode: tanggalRentang(d) + '.',
                masuk: 'Aktivitas sales aktif pada hari Senin–Jumat (' + NUM(d.aktivitas_dipakai) + ' dari ' + NUM(d.total_aktivitas) + ' aktivitas).',
                keluar: 'Aktivitas akhir pekan, bukan sales aktif, dan tanpa kode sales.',
                kelompok: 'Per sales dan per bulan.',
                rumus: 'Keaktifan = sales-hari aktif ÷ (hari kerja × jumlah sales) × 100%.',
                hasil: NUM(aktif) + ' ÷ ' + NUM(kemungkinan) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function tanggalRentang(d) {
        return TGLF(d.tanggal_awal) + ' sampai ' + TGLF(d.tanggal_akhir);
    }

    function analisisPenjualanProject(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const total = Number(d.progress) || 0;
        const jml = Number(d.jumlah_won) || 0;
        const nilaiTahun = Number(d.nilai_tahun) || 0;
        const rataDeal = Number(d.rata_nilai_won) || (jml > 0 ? total / jml : 0);
        const winValRate = Number(d.win_value_rate) || (nilaiTahun > 0 ? (total / nilaiTahun) * 100 : 0);
        const persen = target > 0 ? (total / target) * 100 : 0;
        const c = tone(skorOf(total, target));
        const contoh = d.contoh_tahun_periode;
        const hanyaTahun = /^\d{4}$/.test(String(contoh ?? ''));
        const perSales = d.per_sales || [];
        const perBulan = d.per_bulan || {};
        const rows = d.rows || [];

        const LBLK = {
            nilai_db: ['Total nilai menang: hitung ulang langsung', 'rp'],
            nilai_rows: ['Total nilai menang: jumlah daftar project', 'rp'],
            nilai_sales: ['Total nilai menang: jumlah per sales', 'rp'],
            nilai_status: ['Total nilai menang: tabel status', 'rp'],
            jumlah_rows: ['Jumlah project menang: daftar dibanding total', 'num'],
            jumlah_sales: ['Jumlah project menang: per sales dibanding total', 'num']
        };
        const LBLC = {
            won_tanpa_sales: ['Project menang tanpa nama sales', 'Tetap dihitung, tetapi tidak bisa dilacak ke sales.', 'masalah'],
            won_nilai_nol: ['Project menang dengan estimasi nilai 0', 'Dihitung menang tetapi tidak menambah rupiah.', 'masalah'],
            bukan_won: ['Calon project bukan menang', 'Tidak dihitung ke pendapatan.', 'info', 'rp'],
            status_kosong: ['Calon project tanpa status', 'Status belum diisi.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const namaDari = {};
        perSales.forEach(s => { namaDari[s.kode] = s.nama; });

        const blnKeys = Object.keys(perBulan);
        const sortedB = blnKeys.map(k => ({ nama: namaBulan(k), val: Number(perBulan[k].nilai) || 0 })).sort((x, y) => y.val - x.val);
        const teksTren = sortedB.length
            ? `Deal terbesar terbentuk di bulan <b>${esc(sortedB[0].nama)}</b> (${RPF(sortedB[0].val)})` + (sortedB.length > 1 ? ` · Terkecil: <b>${esc(sortedB[sortedB.length - 1].nama)}</b> (${RPF(sortedB[sortedB.length - 1].val)})` : '')
            : 'Belum ada deal menang tercatat.';

        const statusHtml = (d.per_status || []).slice().sort((x, y) => y.nilai - x.nilai).map((s, idx) => {
            const isWon = s.status === 'won';
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(s.status || 'Belum diisi')}</span> <span class="text-muted">(${NUM(s.jumlah)} project)</span></div>
                <div class="text-end"><b style="color:${isWon ? '#15803d' : '#334155'};">${RPF(s.nilai)}</b> ${isWon ? uxPill('Masuk KPI', 'ok') : ''}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data status project.</div>';

        const salesHtml = perSales.map((s, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(s.nama)}</span> <span class="text-muted">(${NUM(s.jumlah)} deal)</span></div>
            <div class="text-end"><b>${RPF(s.nilai)}</b> <span class="text-muted">(${total > 0 ? PCF((s.nilai / total) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada sales dengan deal menang.</div>';

        const ringkasan = `<div class="ux-box py-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div class="small text-dark">
                    <b>${NUM(jml)}</b> project menang · Rata-rata nilai per deal <b>${RPF(rataDeal)}</b> · Konversi <b>${PCF(winValRate)}</b> dari seluruh estimasi nilai tahun ${tahun} (${RPF(nilaiTahun)}).
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="ux-trend">${teksTren}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Peta Nilai per Status Project</div><div class="ux-sub">Memisahkan nilai menang dari potensi yang masih berjalan.</div>${statusHtml}</div></div>
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kontribusi Deal Menang per Sales</div><div class="ux-sub">Seluruh sales penyumbang pendapatan project.</div>${salesHtml}</div></div>
        </div>`;

        const barisStatus = (d.per_status || []).map(s => [s.status || '(kosong)', NUM(s.jumlah), RPF(s.nilai), { h: uxPill(s.status === 'won' ? 'Dipakai KPI' : 'Tidak dipakai', s.status === 'won' ? 'ok' : 'net') }]);
        const barisSales = perSales.map(s => [s.nama, NUM(s.jumlah), RPF(s.nilai), total > 0 ? PCF((s.nilai / total) * 100) : '-']);
        const barisBulan = blnKeys.map(k => [namaBulan(k) + ' ' + k.slice(0, 4), NUM(perBulan[k].jumlah), RPF(perBulan[k].nilai)]);
        const barisData = rows.map(r => ['#' + r.id, namaDari[r.sales_id] || r.sales_id, TGLF(r.dibuat), RPF(r.nilai)]);

        const views = [
            gmView('data', 'Daftar Project Menang', c, 'Seluruh Project Menang (nilai terbesar di atas)', ['ID', 'Sales', 'Tanggal Dibuat', 'Estimasi Nilai'], [3], barisData,
                ['Menampilkan seluruh ' + NUM(rows.length) + ' project yang dimenangkan.', 'Menelusuri setiap deal pembentuk angka KPI.', 'Estimasi nilai dijumlahkan menjadi total pendapatan.']),
            gmView('status', 'Status Calon Project', c, 'Sebaran Status Calon Project', ['Status', 'Jumlah', 'Total Estimasi Nilai', 'Peran'], [1, 2], barisStatus,
                ['Menampilkan jumlah dan nilai untuk setiap status.', 'Melihat potensi yang belum dimenangkan.', 'Hanya status menang yang masuk KPI.']),
            gmView('sales', 'Per Sales', c, 'Kontribusi Nilai Menang Tiap Sales', ['Sales', 'Project Menang', 'Nilai', 'Kontribusi'], [1, 2, 3], barisSales,
                ['Membagi project menang menurut sales.', 'Melihat penyumbang terbesar.', 'Project tanpa sales tetap dihitung di KPI.']),
            gmView('bulan', 'Per Bulan Dibuat', c, 'Project Menang Tiap Bulan Dibuat', ['Bulan', 'Project Menang', 'Nilai'], [1, 2], barisBulan,
                ['Menampilkan project menang menurut bulan dibuat.', 'Melihat waktu deal paling banyak terbentuk.', hanyaTahun ? 'Bulan diambil dari tanggal dibuat karena periode hanya berisi tahun (' + contoh + ').' : 'Tidak mengubah angka KPI.']),
            viewMetode(c, {
                sumber: 'Data calon project beserta status dan estimasi nilainya.',
                periode: 'Tahun periode ' + tahun + '.',
                masuk: NUM(jml) + ' project berstatus menang.',
                keluar: 'Status selain menang tidak dihitung.',
                kelompok: 'Per project, per status, per sales, dan per bulan.',
                rumus: 'Pendapatan = jumlah estimasi nilai seluruh project berstatus menang.',
                hasil: RPF(total) + ' (' + PCF(persen) + ' dari target ' + RPF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisLeadsProject(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const total = Number(d.progress) || 0;
        const persen = target > 0 ? (total / target) * 100 : 0;
        const c = tone(skorOf(total, target));
        const contoh = d.contoh_tahun_periode;
        const hanyaTahun = /^\d{4}$/.test(String(contoh ?? ''));
        const statusList = d.per_status || [];
        const perSales = d.per_sales || [];
        const perBulan = d.per_bulan || {};
        const terbaru = d.terbaru || [];
        const wonJml = Number(d.jumlah_won ?? ((statusList.find(s => s.status === 'won') || {}).jumlah || 0)) || 0;
        const winRate = total > 0 ? (wonJml / total) * 100 : 0;
        const rataBulan = Number(d.rata_per_bulan) || 0;

        const LBLK = {
            jumlah_db: ['Jumlah calon project: hitung ulang langsung', 'num'],
            jumlah_rows: ['Jumlah calon project: daftar dibanding total', 'num'],
            jumlah_status: ['Jumlah calon project: tabel status', 'num'],
            jumlah_sales: ['Jumlah calon project: tabel per sales', 'num'],
            jumlah_bulan: ['Jumlah calon project: tabel per bulan', 'num']
        };
        const LBLC = {
            lead_bukan_won: ['Calon project belum/tidak menang', 'Tetap dihitung karena KPI menghitung seluruh calon project.', 'info'],
            tanpa_sales: ['Calon project tanpa sales', 'Tetap dihitung, tetapi tidak bisa dilacak ke sales.', 'masalah'],
            status_kosong: ['Calon project tanpa status', 'Status belum diisi.', 'masalah'],
            estimasi_kosong: ['Calon project tanpa estimasi nilai', 'Tetap dihitung sebagai calon project.', 'info'],
            tanpa_created_at: ['Calon project tanpa tanggal dibuat', 'Tidak muncul di rincian bulanan.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const namaDari = {};
        perSales.forEach(s => { namaDari[s.kode] = s.nama; });

        const jatahBln = target / 12;
        const gridBulan = BULAN.map((nm, i) => {
            const n = Number(perBulan[bulanKey(tahun, i + 1)]) || 0;
            const tipe = n === 0 ? 'net' : (target > 0 && n >= jatahBln ? 'ok' : 'warn');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${n > 0 ? NUM(n) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${n > 0 ? 'calon' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const statusRowsHtml = statusList.slice().sort((x, y) => y.jumlah - x.jumlah).map((s, idx) => {
            const p = total > 0 ? (s.jumlah / total) * 100 : 0;
            const isWon = s.status === 'won';
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(s.status || 'Belum diisi')}</span> <span class="text-muted">(${PCF(p)})</span></div>
                <div class="text-end"><b style="color:${isWon ? '#15803d' : '#0f172a'};">${NUM(s.jumlah)} calon</b> <span class="text-muted">· ${RPF(s.nilai)}</span></div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data status calon project.</div>';

        const salesRowsHtml = perSales.map((s, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(s.nama)}</span> <span class="text-muted">(${NUM(s.won)} menang)</span></div>
            <div class="text-end"><b>${NUM(s.jumlah)} calon</b> <span class="text-muted">(${s.jumlah > 0 ? PCF((s.won / s.jumlah) * 100) : '-'} menang)</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data sales.</div>';

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ritme Masuk Calon Project per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Tingkat keberhasilan (Menang): <b>${PCF(winRate)}</b> (${NUM(wonJml)} dari ${NUM(total)}) · Rata-rata <b>${NUM(rataBulan)}</b> calon/bulan aktif.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Status Calon Project</div><div class="ux-sub">Posisi seluruh calon project yang masuk tahun ${tahun}.</div>${statusRowsHtml}</div></div>
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Keaktifan & Konversi per Sales</div><div class="ux-sub">Jumlah calon project masuk dan rasio menang per sales.</div>${salesRowsHtml}</div></div>
        </div>`;

        const tindakanItems = terbaru.filter(r => r.status !== 'won').slice(0, 5).map(r => ({
            judul: `Project #${esc(r.id)} · Sales: ${esc(namaDari[r.sales_id] || r.sales_id)}`,
            ket: `Status: <b>${esc(r.status || 'Belum diisi')}</b> · Masuk ${TGLF(r.dibuat)}`,
            kanan: `<div class="fw-bold text-dark">${RPF(r.estimasi)}</div>`
        }));
        const blokTindakan = uxTindakan(
            '5 Calon project terbaru yang belum menang',
            'Calon project yang perlu segera ditindaklanjuti tim sales.',
            tindakanItems,
            'Semua calon project terbaru sudah berstatus menang.'
        );

        const barisStatus = statusList.map(s => [s.status || '(kosong)', NUM(s.jumlah), total > 0 ? PCF((s.jumlah / total) * 100) : '-', RPF(s.nilai)]);
        const barisSales = perSales.map(s => [s.nama, NUM(s.jumlah), NUM(s.won), s.jumlah > 0 ? PCF((s.won / s.jumlah) * 100) : '-', total > 0 ? PCF((s.jumlah / total) * 100) : '-']);
        const barisBulan = BULAN.map((nm, i) => {
            const n = Number(perBulan[bulanKey(tahun, i + 1)]) || 0;
            return [nm, n ? NUM(n) : '-', n && total > 0 ? PCF((n / total) * 100) : '-'];
        });
        const barisTerbaru = terbaru.map(r => ['#' + r.id, namaDari[r.sales_id] || r.sales_id, r.status || '(kosong)', RPF(r.estimasi), TGLF(r.dibuat)]);

        const views = [
            gmView('terbaru', 'Semua Calon Project', c, 'Daftar Lengkap Calon Project (terbaru di atas)', ['ID', 'Sales', 'Status', 'Estimasi Nilai', 'Dibuat'], [3], barisTerbaru,
                ['Menampilkan seluruh ' + NUM(terbaru.length) + ' calon project tahun ' + tahun + '.', 'Memudahkan pengecekan status setiap calon project.', 'Seluruh calon project di sini membentuk angka KPI.']),
            gmView('status', 'Status Calon Project', c, 'Sebaran Status Calon Project', ['Status', 'Jumlah', '% dari Seluruh', 'Total Estimasi'], [1, 2, 3], barisStatus,
                ['Menampilkan jumlah calon project tiap status.', 'Melihat perbandingan yang menang dan belum menang.', 'Semua status dihitung ke angka KPI.']),
            gmView('sales', 'Per Sales', c, 'Calon Project Tiap Sales', ['Sales', 'Calon', 'Menang', '% Menang', 'Kontribusi'], [1, 2, 3, 4], barisSales,
                ['Menampilkan jumlah calon project dan yang menang tiap sales.', 'Membandingkan keaktifan dan keberhasilan sales.', 'Calon tanpa sales tetap dihitung di KPI.']),
            gmView('bulan', 'Per Bulan Dibuat', c, 'Calon Project Tiap Bulan Dibuat', ['Bulan', 'Jumlah', '% dari Seluruh'], [1, 2], barisBulan,
                ['Menampilkan jumlah calon project yang masuk tiap bulan.', 'Melihat bulan yang ramai atau sepi.', hanyaTahun ? 'Bulan diambil dari tanggal dibuat karena periode hanya berisi tahun (' + contoh + ').' : 'Tidak mengubah angka KPI.']),
            viewMetode(c, {
                sumber: 'Data calon project tahun periode ' + tahun + '.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' calon project (' + NUM(wonJml) + ' menang).',
                keluar: 'Calon project tahun periode lain.',
                kelompok: 'Per status, per sales, dan per bulan.',
                rumus: 'Capaian = total seluruh calon project dibandingkan target.',
                hasil: NUM(total) + ' dari target ' + NUM(target) + ' (' + PCF(persen) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan + blokTindakan, views);
    }

    function analisisTargetPenjualan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target_efektif) || 0;
        const realisasi = Number(d.total_sales) || 0;
        const persen = target > 0 ? (realisasi / target) * 100 : 0;
        const sisa = Math.max(0, target - realisasi);
        const bb = Number(d.bulan_berjalan) || 0;
        const sisaBulan = Math.max(0, 12 - bb);
        const rataBulan = bb > 0 ? realisasi / bb : 0;
        const proyeksi = rataBulan * 12;
        const perluBulan = sisaBulan > 0 ? sisa / sisaBulan : 0;
        const jmlTrx = Number(d.jumlah_transaksi) || 0;
        const perBulan = d.per_bulan || {};
        const belumValid = d.belum_valid || {};
        const c = tone(skorOf(realisasi, target));
        const dataBulan = (m) => perBulan[bulanKey(tahun, m)] || { nilai: 0, transaksi: 0 };

        const qNow = bb > 0 ? Math.ceil(bb / 3) : 0;
        const targetPerQ = target / 4;

        const qCards = [1, 2, 3, 4].map(q => {
            const blns = [q * 3 - 2, q * 3 - 1, q * 3];
            const jmlNilai = blns.reduce((s, m) => s + (Number(dataBulan(m).nilai) || 0), 0);
            const tipe = q < qNow ? (jmlNilai >= targetPerQ ? 'ok' : 'bad') : (q === qNow ? (jmlNilai >= targetPerQ ? 'ok' : 'warn') : 'net');
            const labelSt = q < qNow ? 'Selesai' : (q === qNow ? 'Berjalan' : 'Belum mulai');
            const st = UX_ST[tipe];
            const rincianBln = blns.map(m => {
                const v = dataBulan(m);
                return `<div class="d-flex justify-content-between py-1 border-top" style="font-size:.78rem;">
                    <span class="text-muted">${BULAN[m - 1].slice(0, 3)} (${NUM(v.transaksi)})</span>
                    <span class="fw-semibold">${Number(v.nilai) > 0 ? RPS(v.nilai) : '-'}</span>
                </div>`;
            }).join('');
            return `<div class="col-6 col-xl-3"><div class="p-3 rounded-3 border h-100" style="border-top:4px solid ${st.solid}!important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold small">Triwulan ${q}</span>
                    <span class="badge rounded-pill ${st.cls}" style="font-size:.7rem;">${labelSt}</span>
                </div>
                <div class="fs-5 fw-bold mb-1" style="color:${st.text};">${RPS(jmlNilai)}</div>
                <div class="small text-muted mb-2">${target > 0 ? PCF((jmlNilai / target) * 100) + ' dari target' : '-'}</div>
                ${rincianBln}
            </div></div>`;
        }).join('');

        const ringkasanTriwulan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Rincian Penjualan per Triwulan & Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">${NUM(jmlTrx)} transaksi (${NUM(d.total_pax)} peserta) · Rata-rata <b>${RPF(rataBulan)}</b>/bulan · Proyeksi akhir tahun <b>${RPF(proyeksi)}</b>${sisa > 0 && sisaBulan > 0 ? ' · Butuh <b>' + RPF(perluBulan) + '</b>/bulan untuk ' + sisaBulan + ' bulan tersisa' : ''}.</div>
                </div>
                ${(Number(belumValid.jumlah) || 0) > 0 ? uxPill(NUM(belumValid.jumlah) + ' belum divalidasi', 'warn') : uxPill('Semua valid', 'ok')}
            </div>
            <div class="row g-2">${qCards}</div>
        </div>`;

        const materiHtml = (d.per_materi || []).slice(0, 5).map((m, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div class="text-truncate me-2"><span class="fw-semibold text-dark">${esc(m.nama || '-')}</span> <span class="text-muted">(${NUM(m.transaksi)} trx · ${NUM(m.pax)} pax)</span></div>
            <div class="text-end text-nowrap"><b>${RPF(m.nilai)}</b> <span class="text-muted">(${realisasi > 0 ? PCF((m.nilai / realisasi) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data materi.</div>';

        let tindakanItems = (belumValid.list || []).slice(0, 5).map(r => ({
            judul: `${esc(r.perusahaan || 'Tanpa perusahaan')} (belum divalidasi)`,
            ket: `Sales: <b>${esc(r.sales || '-')}</b> · Kelas ${TGLF(r.tanggal)}`,
            kanan: `<div class="fw-bold text-warning">${RPF(r.nilai)}</div>`
        }));
        let judulTindakan = 'Penjualan yang menunggu validasi';
        let ketTindakan = 'Transaksi berikut belum masuk ke capaian sebelum disetujui.';

        if (!tindakanItems.length && !d.untuk_person && Array.isArray(d.per_sales) && d.per_sales.length) {
            judulTindakan = '5 Sales dengan capaian terendah';
            ketTindakan = 'Prioritas pendampingan untuk mengejar sisa target.';
            tindakanItems = d.per_sales.slice().sort((x, y) => (Number(x.percentage) || 0) - (Number(y.percentage) || 0)).slice(0, 5).map(s => ({
                judul: esc(s.nama || '-'),
                ket: `${NUM(s.transaksi)} transaksi · Target ${s.presentase_kemampuan > 0 ? RPF(s.presentase_kemampuan) : 'belum diisi'}`,
                kanan: `<div class="fw-bold">${RPF(s.revenue)}</div><div class="small text-muted">${s.presentase_kemampuan > 0 ? PCF(s.percentage) : '-'}</div>`
            }));
        }

        const panelBawah = `<div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">5 Materi Penjualan Terbesar</div><div class="ux-sub">Materi yang paling banyak menyumbang realisasi.</div>${materiHtml}</div></div>
            <div class="col-lg-6">${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Semua transaksi sudah divalidasi dan target terkendali.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisTrx = (d.transaksi || []).map(t => [TGLF(t.tanggal), t.perusahaan || '-', t.materi || '-', t.sales || '-', NUM(t.pax), RPF(t.harga), RPF(t.kotor)]);
        const barisMateri = (d.per_materi || []).map(m => [m.nama || '-', NUM(m.transaksi), NUM(m.pax), RPF(m.nilai), realisasi > 0 ? PCF((m.nilai / realisasi) * 100) : '-']);
        const barisBelum = (belumValid.list || []).map(r => [TGLF(r.tanggal), r.perusahaan || '-', r.sales || '-', RPF(r.nilai)]);

        const views = [
            gmView('trx', 'Transaksi Terbesar', c, 'Daftar Transaksi Penjualan', ['Tanggal', 'Perusahaan', 'Materi', 'Sales', 'Peserta', 'Harga Net', 'Nilai'], [4, 5, 6], barisTrx,
                ['Menampilkan transaksi valid pembentuk penjualan.', 'Menelusuri transaksi terbesar.', 'Nilai dihitung dari harga net × jumlah peserta.']),
            gmView('materi', 'Per Materi', c, 'Penjualan Menurut Materi', ['Materi', 'Transaksi', 'Peserta', 'Nilai', 'Porsi'], [1, 2, 3, 4], barisMateri,
                ['Mengelompokkan penjualan menurut materi pelatihan.', 'Melihat materi yang paling banyak terjual.', 'Tidak mengubah angka KPI.'])
        ];
        if (d.per_sales && d.per_sales.length) {
            views.push(gmView('sales', 'Per Sales', c, 'Perbandingan Antar Sales', ['Sales', 'Transaksi', 'Penjualan', 'Target', 'Capaian', 'Status'], [1, 2, 3, 4],
                d.per_sales.map(s => [s.nama, NUM(s.transaksi), RPF(s.revenue), s.presentase_kemampuan > 0 ? RPF(s.presentase_kemampuan) : 'Belum ada', s.presentase_kemampuan > 0 ? PCF(s.percentage) : '-', { h: uxPill(s.status === 'achieved' ? 'Tercapai' : 'Belum tercapai', s.status === 'achieved' ? 'ok' : 'warn') }]),
                ['Membandingkan penjualan dan target tiap sales.', 'Menemukan sales yang perlu dibantu.', 'Target diambil dari Laporan Penjualan GM atau target manual.']));
        }
        if (barisBelum.length) {
            views.push(gmView('belum', 'Belum Divalidasi', tone(0), 'Transaksi Belum Divalidasi', ['Tanggal', 'Perusahaan', 'Sales', 'Nilai'], [3], barisBelum,
                ['Transaksi yang belum divalidasi.', 'Segera validasi agar masuk capaian.', 'Belum dihitung sebelum berstatus valid.']));
        }
        views.push(viewMetode(c, {
            sumber: 'Menu Validasi Penjualan Sales.',
            periode: 'Tanggal mulai kelas tahun ' + tahun + '.',
            masuk: NUM(jmlTrx) + ' transaksi valid.',
            keluar: NUM(belumValid.jumlah) + ' transaksi belum divalidasi.',
            kelompok: 'Per triwulan, materi, dan sales.',
            rumus: 'Nilai transaksi = harga net × jumlah peserta (pax).',
            hasil: RPF(realisasi) + ' dari target ' + RPF(target) + ' (' + PCF(persen) + ')'
        }));

        return susunAnalisis(ringkasanTriwulan + panelBawah, views);
    }

    function analisisBiayaAkuisisiClient(a) {
        const d = a.data || {};
        const KOMP = { total_pa: 'Total PA', oleh_oleh: 'Oleh-oleh', entertainment: 'Entertainment', cashback: 'Cashback', uang_saku: 'Uang saku', akomodasi: 'Akomodasi', transportasi: 'Transportasi' };
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const batas = Number(d.batas) || 10;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const berhasil = Number(d.berhasil) || 0;
        const melewati = Number(d.melewati) || 0;
        const kotor = Number(d.sum_kotor) || 0;
        const biaya = Number(d.sum_biaya) || 0;
        const rasio = kotor > 0 ? (biaya / kotor) * 100 : 0;
        const belumValid = Number(d.belum_valid) || 0;
        const c = tone(skorOf(progress, target));
        const melewatiList = d.melewati_list || [];
        const perBulan = d.per_bulan || {};
        const kompList = Object.entries(d.komponen || {}).map(([k, v]) => ({ k, v: Number(v) || 0 })).sort((x, y) => y.v - x.v);

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">Kosong</div></div></div>`;
            }
            const pp = (v.lolos / v.total) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.85 ? 'warn' : 'bad');
            const ux = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${ux.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${ux.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.lolos)}/${NUM(v.total)} wajar</div>
            </div></div>`;
        }).join('');

        const kompRowsHtml = kompList.filter(x => x.v > 0).map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${esc(KOMP[x.k] || x.k)}</span>
            <div class="text-end"><b>${RPF(x.v)}</b> <span class="text-muted">(${biaya > 0 ? PCF((x.v / biaya) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada biaya akuisisi tercatat.</div>';

        const ringkasanBulan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kendali Biaya Akuisisi Client per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Total biaya <b>${RPF(biaya)}</b> dari penjualan kotor <b>${RPF(kotor)}</b> (rasio <b>${PCF(rasio)}</b>, batas wajar ≤ ${batas}%)${belumValid > 0 ? ' · ' + NUM(belumValid) + ' transaksi belum divalidasi' : ''}.</div>
                </div>
                ${uxPill(melewati === 0 ? 'Semua dalam batas' : NUM(melewati) + ' transaksi lewat batas', melewati === 0 ? 'ok' : (progress >= target ? 'warn' : 'bad'))}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>`;

        let tindakanItems = [];
        let judulTindakan = '5 Transaksi paling boros';
        let ketTindakan = 'Transaksi yang melampaui batas biaya ' + batas + '%.';

        if (!d.untuk_person && Array.isArray(d.per_sales) && d.per_sales.length) {
            judulTindakan = '5 Sales dengan rasio biaya tertinggi';
            ketTindakan = 'Prioritas pendampingan pengendalian biaya akuisisi.';
            tindakanItems = d.per_sales.slice().sort((x, y) => {
                const rx = x.kotor > 0 ? x.biaya / x.kotor : 0;
                const ry = y.kotor > 0 ? y.biaya / y.kotor : 0;
                return ry - rx;
            }).slice(0, 5).map(s => {
                const rs = s.kotor > 0 ? (s.biaya / s.kotor) * 100 : 0;
                return {
                    judul: esc(s.nama || '-'),
                    ket: `${NUM(s.lolos)} dari ${NUM(s.transaksi)} transaksi wajar · Biaya ${RPF(s.biaya)}`,
                    kanan: uxPill(PCF(rs), rs <= batas ? 'ok' : 'bad')
                };
            });
        } else {
            tindakanItems = melewatiList.slice(0, 5).map(t => ({
                judul: `${esc(t.perusahaan || 'Tanpa perusahaan')} · ${TGLF(t.tanggal)}`,
                ket: `Penyebab utama: <b>${esc(t.penyebab ? (KOMP[t.penyebab] || t.penyebab) : 'Harga/peserta kosong')}</b> · Biaya ${RPF(t.biaya)}`,
                kanan: uxPill(t.kotor > 0 ? PCF(t.persen) : 'Kotor 0', 'bad')
            }));
        }

        const panelBawah = `<div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Rincian Pos Biaya</div><div class="ux-sub">Komponen pengeluaran dari terbesar ke terkecil.</div>${kompRowsHtml}</div></div>
            <div class="col-lg-6">${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Semua transaksi berada dalam batas biaya wajar.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisGagal = melewatiList.map(t => [TGLF(t.tanggal), t.perusahaan || '-', t.sales || '-', RPF(t.kotor), RPF(t.biaya), t.kotor > 0 ? PCF(t.persen) : '-', t.penyebab ? (KOMP[t.penyebab] || t.penyebab) : 'Harga/peserta kosong']);
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) return [nm, '-', '-', '-'];
            return [nm, NUM(v.total), NUM(v.lolos), PCF((v.lolos / v.total) * 100)];
        });
        const barisKomp = kompList.map(x => [KOMP[x.k] || x.k, RPF(x.v), biaya > 0 ? PCF((x.v / biaya) * 100) : '-']);

        const views = [
            gmView('gagal', 'Transaksi Biaya Tinggi', melewati > 0 ? tone(0) : tone(100), 'Seluruh Transaksi yang Melewati Batas', ['Tanggal', 'Perusahaan', 'Sales', 'Kotor', 'Biaya', 'Rasio', 'Penyebab'], [3, 4, 5], barisGagal,
                ['Menampilkan transaksi yang biayanya melebihi ' + batas + '%.', 'Menjadi daftar evaluasi biaya.', 'Menekan biaya transaksi ini menaikkan capaian.']),
            gmView('bulan', 'Per Bulan', c, 'Capaian Tiap Bulan', ['Bulan', 'Data', 'Wajar', 'Capaian'], [1, 2, 3], barisBulan,
                ['Menampilkan jumlah transaksi wajar tiap bulan.', 'Melihat bulan yang paling boros.', 'Seluruh transaksi setahun membentuk angka KPI.']),
            gmView('komponen', 'Isi Biaya', c, 'Komposisi Biaya', ['Komponen', 'Total', 'Porsi'], [1, 2], barisKomp,
                ['Menjumlahkan biaya menurut jenisnya.', 'Mengetahui pos biaya terbesar.', 'Tidak mengubah angka KPI.'])
        ];
        if (!d.untuk_person && Array.isArray(d.per_sales) && d.per_sales.length) {
            views.push(gmView('sales', 'Per Sales', c, 'Perbandingan Antar Sales', ['Sales', 'Data', 'Wajar', 'Capaian', 'Kotor', 'Biaya', 'Rasio'], [1, 2, 3, 4, 5, 6],
                d.per_sales.map(s => [s.nama, NUM(s.transaksi), NUM(s.lolos), s.transaksi > 0 ? PCF((s.lolos / s.transaksi) * 100) : '-', RPF(s.kotor), RPF(s.biaya), s.kotor > 0 ? PCF((s.biaya / s.kotor) * 100) : '-']),
                ['Membandingkan rasio biaya antar sales.', 'Menentukan sales yang perlu dibantu.', 'Tidak mengubah angka KPI.']));
        }
        views.push(viewMetode(c, {
            sumber: 'Menu Validasi Penjualan Sales (status valid).',
            periode: 'Tanggal mulai kelas tahun ' + tahun + '.',
            masuk: NUM(total) + ' transaksi valid (' + NUM(berhasil) + ' wajar, ' + NUM(melewati) + ' melewati batas).',
            keluar: NUM(belumValid) + ' transaksi belum divalidasi.',
            kelompok: 'Per transaksi boros, per bulan, dan per pos biaya.',
            rumus: 'Berhasil bila total biaya ≤ ' + batas + '% penjualan kotor. Capaian = berhasil ÷ total × 100%.',
            hasil: NUM(berhasil) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
        }));

        return susunAnalisis(ringkasanBulan + panelBawah, views);
    }

    // ======================================================================
    // ANALISIS: MARKETING DAN DIGITAL
    // ======================================================================

    function analisisPaDigitalMarketing(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const qTerisi = Number(d.kuartal_terisi) || 0;
        const qKosong = Number(d.kuartal_kosong) || 0;
        const total = Number(d.total_kolaborator) || 0;
        const perKuartal = d.per_kuartal || [];
        const perBulan = d.per_bulan || [];
        const c = tone(target > 0 ? skorOf(progress, target) : skorOf(qTerisi, 4));

        const LBLK = {
            kuartal_terisi: ['Kuartal terisi: tabel kuartal dibanding hasil KPI', 'num'],
            total_kuartal: ['Total kolaborator: tabel kuartal dibanding total', 'num'],
            total_bulan: ['Total kolaborator: tabel bulanan dibanding total', 'num']
        };
        const LBLC = {
            kuartal_kosong: ['Kuartal tanpa catatan kolaborator', 'Setiap kuartal kosong menahan capaian konsistensi kuartalan.', qKosong > 0 ? 'masalah' : 'info'],
            bulan_kosong: ['Bulan tanpa penambahan kolaborator', 'Menunjukkan jeda aktivitas kolaborasi bulanan.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const kartuQ = perKuartal.map(q => {
            const st = UX_ST[q.terisi ? 'ok' : 'bad'];
            const blnTeks = (q.bulan_aktif || []).length ? q.bulan_aktif.map(namaBulan).join(', ') : 'Belum ada data';
            return `<div class="col-6 col-xl-3"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold">${esc(q.kuartal)}</span>
                    ${uxPill(q.terisi ? 'Terisi' : 'Kosong', q.terisi ? 'ok' : 'bad')}
                </div>
                <div class="small text-muted mb-1">${esc(q.rentang)}</div>
                <div class="fs-5 fw-bold" style="color:${st.text};">${NUM(q.jumlah)} <span class="small fw-normal text-muted">kolaborator</span></div>
                <div class="text-muted" style="font-size:.72rem;">${esc(blnTeks)}</div>
            </div></div>`;
        }).join('');

        const gridBulan = perBulan.map(b => {
            const st = UX_ST[b.ada ? 'ok' : 'net'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${esc(namaBulan(b.bulan).slice(0, 3))}</div>
                <div class="fw-bold" style="color:${st.text};">${b.jumlah > 0 ? NUM(b.jumlah) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${esc(b.kuartal)}</div>
            </div></div>`;
        }).join('');

        let tindakanItems = perKuartal.filter(q => !q.terisi).map(q => ({
            judul: `Kuartal ${esc(q.kuartal)} (${esc(q.rentang)})`,
            ket: 'Belum ada kolaborator tercatat. Minimal 1 kolaborator diperlukan agar kuartal ini terisi.',
            kanan: uxPill('Kosong', 'bad')
        }));
        let judulTindakan = 'Kuartal yang masih kosong';
        let ketTindakan = 'Setiap kuartal kosong mengurangi 1 poin capaian konsistensi kuartalan.';

        if (!tindakanItems.length) {
            judulTindakan = 'Bulan tanpa penambahan kolaborator';
            ketTindakan = 'Seluruh 4 kuartal sudah terisi; berikut bulan yang belum memiliki catatan baru.';
            tindakanItems = perBulan.filter(b => !b.ada).slice(0, 5).map(b => ({
                judul: `${esc(namaBulan(b.bulan))} (${esc(b.kuartal)})`,
                ket: 'Tidak ada penambahan kolaborator pada bulan ini.',
                kanan: uxPill('0 data', 'net')
            }));
        }

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Konsistensi Kolaborasi Digital Marketing (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(qTerisi)}</b> dari 4 kuartal terisi (<b>${NUM(qKosong)}</b> kosong) · Total <b>${NUM(total)}</b> kolaborator (rata-rata ${NUM(d.rata_per_kuartal_aktif)}/kuartal aktif) · <b>${NUM(d.bulan_aktif)}</b>/12 bulan aktif.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2 mb-3">${kartuQ}</div>
            <div class="small fw-semibold text-muted mb-2">Sebaran Penambahan Kolaborator per Bulan</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Seluruh 4 kuartal dan 12 bulan sudah memiliki catatan kolaborator.')}`;

        const barisQ = perKuartal.map(q => [q.kuartal, q.rentang, NUM(q.jumlah), (q.bulan_aktif || []).map(namaBulan).join(', ') || '-', { h: uxPill(q.terisi ? 'Terisi' : 'Kosong', q.terisi ? 'ok' : 'bad') }]);
        const barisBulan = perBulan.map(b => [namaBulan(b.bulan), b.kuartal, NUM(b.jumlah), { h: uxPill(b.ada ? 'Aktif' : 'Kosong', b.ada ? 'ok' : 'net') }]);
        const barisDaftar = (d.daftar_kolaborator || []).map(r => ['#' + r.id, TGLF(r.tanggal), namaBulan(r.bulan), r.kuartal]);

        const views = [
            gmView('kuartal', 'Per Kuartal (Q1–Q4)', c, 'Rekap Konsistensi Kolaborator per Kuartal', ['Kuartal', 'Periode', 'Jumlah Kolaborator', 'Bulan Aktif', 'Status'], [2], barisQ,
                ['Menampilkan status keterisian masing-masing kuartal Q1 sampai Q4.', 'Jumlah kuartal berstatus Terisi menjadi angka capaian KPI (0–4).']),
            gmView('bulan', 'Per Bulan', c, 'Volume Kolaborator Tiap Bulan', ['Bulan', 'Kuartal', 'Jumlah Kolaborator', 'Status'], [2], barisBulan,
                ['Menampilkan distribusi bulanan penambahan kolaborator.']),
            gmView('daftar', 'Daftar Kolaborator', NT, 'Seluruh Catatan Kolaborator Tahun ' + tahun, ['ID', 'Tanggal Dibuat', 'Bulan', 'Kuartal'], [], barisDaftar,
                ['Menampilkan seluruh ' + NUM(total) + ' catatan kolaborator tahun ' + tahun + ' tanpa pemotongan.']),
            viewMetode(c, {
                sumber: 'Data kolaborator (tanggal dibuat).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' catatan kolaborator pada ' + NUM(qTerisi) + ' kuartal unik.',
                keluar: 'Catatan di luar tahun ' + tahun + ' tidak dihitung.',
                kelompok: 'Per kuartal (Q1–Q4) dan per bulan.',
                rumus: 'Capaian = jumlah kuartal unik (0–4) yang memiliki minimal 1 kolaborator.',
                hasil: NUM(progress) + ' kuartal (target ' + NUM(target) + ' kuartal)'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisPaWebinar(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const persen = Number(d.persen_target) || 0;
        const sisa = Number(d.sisa_target) || 0;
        const qTerisi = Number(d.kuartal_terisi) || 0;
        const qKosong = Number(d.kuartal_kosong) || 0;
        const perBulan = d.per_bulan || [];
        const perKuartal = d.per_kuartal || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_bulan: ['Total webinar: tabel 12 bulan dibanding total', 'num'],
            total_kuartal: ['Total webinar: tabel kuartal Q1–Q4 dibanding total', 'num'],
            kuartal_terisi: ['Kuartal terisi: tabel kuartal dibanding ringkasan', 'num']
        };
        const LBLC = {
            sisa_target: ['Kekurangan webinar menuju target tahunan', sisa > 0 ? 'Perlu tambahan pelaksanaan webinar tahun ini.' : 'Target tahunan sudah tercapai.', 'info'],
            kuartal_kosong: ['Kuartal tanpa pelaksanaan webinar', 'Menunjukkan kuartal yang belum memiliki event webinar.', 'info'],
            tanpa_mapping: ['Event webinar tanpa relasi pemetaan tahun/bulan', 'Tetap dihitung pada total, tetapi tidak muncul pada peta bulanan.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = perBulan.map(b => {
            const st = UX_ST[b.ada ? 'ok' : 'net'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${esc(namaBulan(b.bulan).slice(0, 3))}</div>
                <div class="fw-bold" style="color:${st.text};">${b.jumlah > 0 ? NUM(b.jumlah) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${b.ada ? 'webinar' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const kuartalHtml = perKuartal.map((q, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(q.kuartal)}</span> <span class="text-muted">(${esc(q.rentang)})</span></div>
            <div class="text-end"><b>${NUM(q.jumlah)} webinar</b> <span class="text-muted">(${PCF(q.porsi)})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data kuartal.</div>';

        let tindakanItems = perKuartal.filter(q => Number(q.jumlah) === 0).map(q => ({
            judul: `Kuartal ${esc(q.kuartal)} (${esc(q.rentang)})`,
            ket: 'Belum ada pelaksanaan webinar pada kuartal ini.',
            kanan: uxPill('0 webinar', 'warn')
        }));
        let judulTindakan = 'Kuartal tanpa pelaksanaan webinar';
        let ketTindakan = 'Kuartal yang masih kosong dan bisa dijadwalkan event webinar.';

        if (!tindakanItems.length) {
            judulTindakan = 'Bulan tanpa pelaksanaan webinar';
            ketTindakan = 'Bulan yang belum memiliki jadwal pelaksanaan webinar.';
            tindakanItems = perBulan.filter(b => !b.ada).slice(0, 5).map(b => ({
                judul: `${esc(namaBulan(b.bulan))} (${esc(b.kuartal)})`,
                ket: 'Belum ada pelaksanaan webinar pada bulan ini.',
                kanan: uxPill('Kosong', 'net')
            }));
        }

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ritme Pelaksanaan Webinar 12 Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(progress)}</b> dari <b>${NUM(target)}</b> webinar terlaksana (${sisa > 0 ? 'kurang ' + NUM(sisa) + ' webinar' : 'target tercapai'}) · Tersebar di <b>${NUM(qTerisi)}</b>/4 kuartal dan <b>${NUM(d.bulan_aktif)}</b>/12 bulan aktif.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Distribusi Pelaksanaan per Kuartal</div><div class="ux-sub">Keseimbangan jadwal webinar sepanjang Q1–Q4.</div>${kuartalHtml}</div></div>
            <div class="col-lg-6">${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Seluruh kuartal dan bulan sudah memiliki pelaksanaan webinar.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = perBulan.map(b => [namaBulan(b.bulan), b.kuartal, NUM(b.jumlah), { h: uxPill(b.ada ? 'Terlaksana' : 'Kosong', b.ada ? 'ok' : 'net') }]);
        const barisQ = perKuartal.map(q => [q.kuartal, q.rentang, NUM(q.jumlah), PCF(q.porsi)]);
        const barisDaftar = (d.daftar_webinar || []).map(r => ['#' + r.id, namaBulan(r.bulan_mapping), r.kuartal, TGLF(r.tanggal_catat)]);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Pelaksanaan Webinar Tiap Bulan', ['Bulan', 'Kuartal', 'Jumlah Webinar', 'Status'], [2], barisBulan,
                ['Menampilkan jumlah webinar yang terlaksana di setiap bulan pemetaan.']),
            gmView('kuartal', 'Per Kuartal', c, 'Distribusi Webinar per Kuartal', ['Kuartal', 'Periode', 'Jumlah Webinar', 'Porsi'], [2, 3], barisQ,
                ['Membandingkan jumlah pelaksanaan webinar antar kuartal Q1–Q4.']),
            gmView('daftar', 'Daftar Webinar', NT, 'Seluruh Pelaksanaan Webinar Tahun ' + tahun, ['ID Event', 'Bulan Pemetaan', 'Kuartal', 'Tanggal Dicatat'], [], barisDaftar,
                ['Menampilkan seluruh ' + NUM(progress) + ' pelaksanaan webinar tahun ' + tahun + ' tanpa pemotongan.']),
            viewMetode(c, {
                sumber: 'Data pelaksanaan webinar (QuarterEvent) dengan pemetaan tahun ' + tahun + '.',
                periode: 'Tahun pemetaan ' + tahun + '.',
                masuk: NUM(progress) + ' pelaksanaan webinar.',
                keluar: 'Event dari tahun pemetaan lain tidak dihitung.',
                kelompok: 'Per bulan pemetaan, per kuartal (Q1–Q4), dan daftar event.',
                rumus: 'Capaian = total pelaksanaan webinar tahun ' + tahun + ' dibandingkan target.',
                hasil: NUM(progress) + ' webinar dari target ' + NUM(target) + ' (' + PCF(persen) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisTdCampaignDigital(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const cs = Number(d.consistency_score) || 0;
        const ps = Number(d.productivity_score) || 0;
        const targetMingguan = Number(d.target_mingguan) || 3;
        const jmlMinggu = Number(d.jumlah_minggu) || 0;
        const targetTotal = Number(d.target_total_konten) || 0;
        const totalKonten = Number(d.total_konten) || 0;
        const sisaKonten = Number(d.sisa_konten) || 0;
        const mAktif = Number(d.minggu_aktif) || 0;
        const mPenuh = Number(d.minggu_terpenuhi) || 0;
        const mKurang = Number(d.minggu_kurang) || 0;
        const mKosong = Number(d.minggu_kosong) || 0;
        const perMinggu = d.per_minggu || [];
        const perBulan = d.per_bulan || [];
        const perHari = d.per_hari || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_minggu: ['Jumlah minggu setahun: daftar minggu dibanding total', 'num'],
            total_konten_minggu: ['Total konten: tabel mingguan dibanding total', 'num'],
            total_konten_bulan: ['Total konten: tabel bulanan dibanding total', 'num'],
            total_konten_hari: ['Total konten: tabel per hari dibanding total', 'num'],
            final_score: ['Skor akhir: (60% Konsistensi + 40% Produktivitas)', 'pc']
        };
        const LBLC = {
            minggu_kosong: ['Minggu tanpa unggahan konten sama sekali (0 konten)', 'Menurunkan skor Produktivitas Tahunan (bobot 40%).', 'info'],
            minggu_kurang: ['Minggu aktif dengan unggahan di bawah ' + targetMingguan + ' konten (1–2 konten)', 'Langsung menurunkan skor Konsistensi Mingguan (bobot 60%).', mKurang > 0 ? 'masalah' : 'info'],
            sisa_konten: ['Kekurangan volume konten menuju target tahunan (' + NUM(targetTotal) + ' konten)', sisaKonten > 0 ? 'Perlu tambahan produksi konten.' : 'Target volume tahunan tercapai.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const warnaW = (st) => st === 'terpenuhi' ? '#16a34a' : (st === 'kurang' ? '#e11d48' : '#e2e8f0');
        const stripMinggu = `<div class="d-flex flex-wrap gap-1 mb-2">${perMinggu.map(m => `<div title="Minggu ${m.minggu_ke} (${TGLF(m.mulai)} – ${TGLF(m.akhir)}): ${NUM(m.jumlah)} konten" style="width:22px;height:22px;border-radius:5px;background:${warnaW(m.status)};color:${m.status === 'kosong' ? '#64748b' : '#fff'};font-size:.66rem;display:flex;align-items:center;justify-content:center;font-weight:600;">${m.jumlah}</div>`).join('')}</div>
            <div class="d-flex flex-wrap gap-3 small text-muted">
                <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#16a34a;"></span>≥ ${targetMingguan} konten (<b>${NUM(mPenuh)}</b> mgg)</span>
                <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#e11d48;"></span>1–2 konten (<b>${NUM(mKurang)}</b> mgg)</span>
                <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#e2e8f0;"></span>Kosong (<b>${NUM(mKosong)}</b> mgg)</span>
            </div>`;

        const gridBulan = perBulan.map(b => {
            const st = UX_ST[b.jumlah > 0 ? 'ok' : 'net'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${esc(namaBulan(b.bulan).slice(0, 3))}</div>
                <div class="fw-bold" style="color:${st.text};">${b.jumlah > 0 ? NUM(b.jumlah) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.minggu_aktif)} mgg aktif</div>
            </div></div>`;
        }).join('');

        const hariHtml = perHari.map((h, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${esc(h.nama)}</span>
            <div><b>${NUM(h.jumlah)} konten</b> <span class="text-muted">(${totalKonten > 0 ? PCF((h.jumlah / totalKonten) * 100) : '0,0%'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data unggahan harian.</div>';

        const urutanM = { kurang: 0, kosong: 1 };
        const tindakanItems = perMinggu.filter(m => m.status !== 'terpenuhi')
            .slice().sort((x, y) => (urutanM[x.status] ?? 9) - (urutanM[y.status] ?? 9) || y.minggu_ke - x.minggu_ke)
            .slice(0, 5)
            .map(m => ({
                judul: `Minggu ${m.minggu_ke} (${TGLF(m.mulai)} – ${TGLF(m.akhir)})`,
                ket: `Tayang ${NUM(m.jumlah)} konten · Kurang <b>${NUM(Math.max(0, targetMingguan - m.jumlah))}</b> konten dari patokan mingguan`,
                kanan: uxPill(m.status === 'kurang' ? 'Kurang' : 'Kosong', m.status === 'kurang' ? 'bad' : 'warn')
            }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Produksi Mingguan & 2 Pilar Campaign Digital (${tahun})</div>
                    <div class="ux-sub mb-0"><b>Pilar 1 (60%):</b> Konsistensi <b>${PCF(cs)}</b> (${NUM(mPenuh)}/${NUM(mAktif)} mgg aktif ≥ ${targetMingguan} konten) · <b>Pilar 2 (40%):</b> Produktivitas <b>${PCF(ps)}</b> (${NUM(totalKonten)}/${NUM(targetTotal)} konten, sisa ${NUM(sisaKonten)}).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            ${stripMinggu}
            <div class="small fw-semibold text-muted mt-3 mb-2 pt-3 border-top">Volume Publikasi Konten per Bulan</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Pola Hari Unggah (Senin – Minggu)</div><div class="ux-sub">Distribusi publikasi konten menurut hari dalam seminggu.</div>${hariHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Minggu yang belum memenuhi target ' + targetMingguan + ' konten', 'Prioritas pada minggu berstatus Kurang (1–2 konten) yang langsung menurunkan bobot 60%.', tindakanItems, 'Seluruh minggu sudah memenuhi target minimal ' + targetMingguan + ' konten.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const ST_W = { terpenuhi: ['Memenuhi Target (≥ ' + targetMingguan + ')', 'ok'], kurang: ['Kurang (1–2 Konten)', 'bad'], kosong: ['Kosong (0 Konten)', 'net'] };
        const stWChip = (st) => { const x = ST_W[st] || [st, 'net']; return { h: uxPill(x[0], x[1]) }; };

        const barisBelum = perMinggu.filter(m => m.status !== 'terpenuhi').map(m => ['Minggu ' + m.minggu_ke, TGLF(m.mulai), TGLF(m.akhir), NUM(m.jumlah), NUM(Math.max(0, targetMingguan - m.jumlah)), stWChip(m.status)]);
        const barisSemua = perMinggu.map(m => ['Minggu ' + m.minggu_ke, TGLF(m.mulai), TGLF(m.akhir), NUM(m.jumlah), stWChip(m.status)]);
        const barisBulan = perBulan.map(b => [namaBulan(b.bulan), NUM(b.jumlah), NUM(b.minggu_aktif), totalKonten > 0 ? PCF((b.jumlah / totalKonten) * 100) : '0,0%']);
        const barisHari = perHari.map(h => [h.nama, NUM(h.jumlah), totalKonten > 0 ? PCF((h.jumlah / totalKonten) * 100) : '0,0%']);

        const views = [
            gmView('belum', 'Minggu Belum Memenuhi Target', (mKurang + mKosong) > 0 ? tone(0) : tone(100), 'Minggu dengan Produksi di Bawah ' + targetMingguan + ' Konten', ['Minggu', 'Mulai (Senin)', 'Akhir (Minggu)', 'Konten Tayang', 'Kurang', 'Status'], [3, 4], barisBelum,
                ['Menampilkan seluruh minggu yang produksinya masih kurang (1–2 konten) atau kosong (0 konten).']),
            gmView('semua', 'Seluruh Minggu (' + NUM(jmlMinggu) + ')', c, 'Rekap Produksi Seluruh Minggu Tahun ' + tahun, ['Minggu', 'Mulai (Senin)', 'Akhir (Minggu)', 'Konten Tayang', 'Status'], [3], barisSemua,
                ['Menampilkan seluruh ' + NUM(jmlMinggu) + ' minggu dari awal hingga akhir tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Volume Publikasi Konten Tiap Bulan', ['Bulan', 'Jumlah Konten', 'Minggu Aktif', 'Porsi Tahunan'], [1, 2, 3], barisBulan,
                ['Menampilkan jumlah konten dan banyaknya minggu aktif pada setiap bulan.']),
            gmView('hari', 'Per Hari dalam Seminggu', NT, 'Distribusi Publikasi Menurut Hari (Senin–Minggu)', ['Hari', 'Jumlah Konten', 'Porsi'], [1, 2], barisHari,
                ['Mengelompokkan unggahan konten berdasarkan hari dalam seminggu.']),
            viewMetode(c, {
                sumber: 'Data jadwal unggah konten (ContentSchedule).',
                periode: 'Konten dengan tanggal unggah tahun ' + tahun + '.',
                masuk: NUM(totalKonten) + ' konten pada ' + NUM(mAktif) + ' minggu aktif.',
                keluar: 'Data tanpa tanggal unggah atau di luar tahun ' + tahun + ' tidak dihitung.',
                kelompok: '2 Pilar (60% Konsistensi + 40% Produktivitas), per minggu, bulan, dan hari.',
                rumus: 'CS = Minggu ≥ 3 konten ÷ Minggu Aktif. PS = min(1, Total Konten ÷ (3 × Total Minggu)). Skor = ((CS × 0,6) + (PS × 0,4)) × 100%.',
                hasil: '(' + PCF(cs) + ' × 60%) + (' + PCF(ps) + ' × 40%) = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: ADMIN HOLDING
    // ======================================================================

    function analisisAhKetepatanPo(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalPo = Number(d.total_po) || 0;
        const dihitung = Number(d.dihitung) || 0;
        const tepatPenuh = Number(d.tepat_penuh) || 0;
        const belumUpload = Number(d.belum_upload) || 0;
        const tanpaTraining = Number(d.tanpa_training) || 0;
        const c = tone(skorOf(progress, target));

        const perBulanMap = {};
        (d.per_bulan || []).forEach(r => { perBulanMap[r.bulan] = r; });
        const perBulanDibuatMap = {};
        (d.per_bulan_dibuat || []).forEach(r => { perBulanDibuatMap[r.bulan] = r; });

        const LBLK = {
            total_po_db: ['Total PO: dinilai + belum upload + tanpa jadwal', 'num'],
            dihitung_bulan: ['Jumlah PO dinilai: per bulan dibanding total', 'num'],
            dihitung_tipe: ['Jumlah PO dinilai: per tipe dibanding total', 'num'],
            skor_rata: ['Rata-rata skor KPI dibanding hitung ulang', 'pc']
        };
        const LBLC = {
            belum_upload: ['PO belum diupload', 'Belum memiliki tanggal upload sehingga belum dinilai.', belumUpload > 0 ? 'masalah' : 'info'],
            tanpa_training: ['PO sudah upload tanpa jadwal awal training', 'Tenggat tidak bisa ditentukan sehingga dilewati.', tanpaTraining > 0 ? 'masalah' : 'info'],
            authorize_tanpa_subscode: ['PO Authorize tanpa tanggal subscode masuk', 'Komponen subscode otomatis bernilai 0.', 'masalah'],
            skor_nol: ['PO mendapat skor akhir 0', 'Terlambat lebih dari 7 hari atau kedua komponen terlambat berat.', 'masalah'],
            upload_sebelum_dibuat: ['Tanggal upload lebih awal dari tanggal dibuat', 'Perlu diperiksa kebenaran tanggal input.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulanMap[bulanKey(tahun, i + 1)];
            if (!v || !v.jumlah) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 PO</div></div></div>`;
            }
            const rata = Number(v.rata) || 0;
            const tipe = rata >= target ? 'ok' : (rata >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(rata)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.tepat)}/${NUM(v.jumlah)} tepat</div>
            </div></div>`;
        }).join('');

        const nonAuth = d.non_authorize || {};
        const auth = d.authorize || {};
        const ket = d.keterlambatan || {};
        const jalurKetHtml = `<div class="d-flex justify-content-between align-items-center py-2 small">
                <div><div class="fw-semibold text-dark">Non-Authorize</div><div class="text-muted" style="font-size:.75rem;">${NUM(nonAuth.total)} PO · ${NUM(nonAuth.tepat)} tepat · rata telat ${NUM(nonAuth.rata_telat)} hr</div></div>
                ${uxPill(PCF(nonAuth.rata), (Number(nonAuth.rata) || 0) >= target ? 'ok' : 'bad')}
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-top small">
                <div><div class="fw-semibold text-dark">Authorize (50% PO + 50% Subscode)</div><div class="text-muted" style="font-size:.75rem;">${NUM(auth.total)} PO · Skor PO ${PCF(auth.rata_po)} · Subscode ${PCF(auth.rata_subscode)} (${NUM(auth.tanpa_subscode)} kosong)</div></div>
                ${uxPill(PCF(auth.rata), (Number(auth.rata) || 0) >= target ? 'ok' : 'bad')}
            </div>
            <div class="pt-2 mt-2 border-top small text-muted">
                Pola telat upload: <b>${NUM(ket.tepat_waktu)}</b> tepat · <b>${NUM(ket.telat_1_3)}</b> telat 1–3 hr · <b>${NUM(ket.telat_4_7)}</b> telat 4–7 hr · <b class="text-danger">${NUM(ket.telat_lebih_7)}</b> telat > 7 hr (maks ${NUM(ket.maks_hari_telat)} hr).
            </div>`;

        let tindakanItems = (d.belum_upload_list || []).slice(0, 5).map(r => ({
            judul: `PO #${esc(r.id)} (${esc(r.tipe || '-')}) — Belum Upload`,
            ket: `Dibuat ${r.dibuat !== '-' ? TGLF(r.dibuat) : '-'} · Awal training ${r.training !== '-' ? TGLF(r.training) : '-'}`,
            kanan: uxPill('Belum upload', 'bad')
        }));
        let judulTindakan = 'PO tertahan yang belum diupload';
        let ketTindakan = 'Segera upload agar PO masuk penilaian dan tidak terlambat.';

        if (!tindakanItems.length && (d.tanpa_training_list || []).length) {
            judulTindakan = 'PO tanpa jadwal awal training';
            ketTindakan = 'Lengkapi jadwal awal training agar tenggat PO bisa dihitung.';
            tindakanItems = (d.tanpa_training_list || []).slice(0, 5).map(r => ({
                judul: `PO #${esc(r.id)} (${esc(r.tipe || '-')})`,
                ket: `Dibuat ${r.dibuat !== '-' ? TGLF(r.dibuat) : '-'} · Upload ${r.upload !== '-' ? TGLF(r.upload) : '-'}`,
                kanan: uxPill('Tanpa jadwal', 'warn')
            }));
        } else if (!tindakanItems.length) {
            judulTindakan = '5 PO dengan skor ketepatan terendah';
            ketTindakan = 'Bahan evaluasi keterlambatan upload PO atau subscode.';
            tindakanItems = (d.semua_po || []).filter(r => Number(r.skor) < 100).slice(0, 5).map(r => ({
                judul: `PO #${esc(r.id)} (${esc(r.tipe || '-')})`,
                ket: `Upload ${r.upload !== '-' ? TGLF(r.upload) : '-'} · Tenggat ${r.tenggat_efektif !== '-' ? TGLF(r.tenggat_efektif) : '-'}`,
                kanan: uxPill('Skor ' + PCF(r.skor), 'bad')
            }));
        }

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ketepatan Waktu PO per Bulan Upload (${tahun})</div>
                    <div class="ux-sub mb-0">Dari <b>${NUM(totalPo)}</b> PO: <b>${NUM(dihitung)}</b> dinilai (<b>${NUM(tepatPenuh)}</b> skor 100) · <b>${NUM(belumUpload)}</b> belum upload · <b>${NUM(tanpaTraining)}</b> tanpa jadwal training.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Perbandingan Jalur & Pola Keterlambatan</div><div class="ux-sub">Memisahkan jalur Non-Authorize dan Authorize (50:50).</div>${jalurKetHtml}</div></div>
            <div class="col-lg-6">${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Seluruh PO sudah diupload dan tepat waktu.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const sebaranObj = d.sebaran || {};
        const sebaranKeys = ['100', '80 - 99', '60 - 79', '1 - 59', '0'];
        const fmtTelat = (v) => v == null ? '-' : (Number(v) <= 0 ? 'Tepat waktu' : '+' + NUM(v) + ' hari');
        const barisSemua = (d.semua_po || []).map(r => [
            '#' + r.id, r.tipe || '-', r.dibuat !== '-' ? TGLF(r.dibuat) : '-', r.upload !== '-' ? TGLF(r.upload) : '-',
            r.subscode !== '-' ? TGLF(r.subscode) : '-', r.training !== '-' ? TGLF(r.training) : '-', r.tenggat_efektif !== '-' ? TGLF(r.tenggat_efektif) : '-',
            fmtTelat(r.telat_po), PCF(r.skor_po), r.tipe === 'Authorize' ? fmtTelat(r.telat_subscode) : '-', r.tipe === 'Authorize' ? PCF(r.skor_subscode) : '-',
            { h: uxPill(PCF(r.skor), Number(r.skor) >= target ? 'ok' : (Number(r.skor) >= 60 ? 'warn' : 'bad')) }
        ]);
        const barisBelum = (d.belum_upload_list || []).map(r => ['#' + r.id, r.tipe || '-', r.dibuat !== '-' ? TGLF(r.dibuat) : '-', r.training !== '-' ? TGLF(r.training) : '-', r.subscode !== '-' ? TGLF(r.subscode) : '-']);
        const barisTanpaTr = (d.tanpa_training_list || []).map(r => ['#' + r.id, r.tipe || '-', r.dibuat !== '-' ? TGLF(r.dibuat) : '-', r.upload !== '-' ? TGLF(r.upload) : '-', r.subscode !== '-' ? TGLF(r.subscode) : '-']);
        const barisBulanUpload = BULAN.map((nm, i) => {
            const v = perBulanMap[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(v.jumlah), NUM(v.tepat), NUM(v.kurang), PCF(v.rata)];
        });
        const barisBulanDibuat = BULAN.map((nm, i) => {
            const v = perBulanDibuatMap[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(v.jumlah), NUM(v.tepat), NUM(v.kurang), PCF(v.rata)];
        });
        const barisTipe = (d.per_tipe || []).map(r => [r.tipe || '-', NUM(r.jumlah), NUM(r.tepat), NUM(r.kurang), PCF(r.rata)]);
        const barisSebaran = sebaranKeys.map(k => ['Skor ' + k, NUM(sebaranObj[k] || 0), dihitung > 0 ? PCF(((Number(sebaranObj[k]) || 0) / dihitung) * 100) : '-']);

        const views = [
            gmView('semua', 'Semua PO', c, 'Seluruh PO yang Dinilai (skor terendah di atas)', ['ID PO', 'Tipe', 'Dibuat', 'Upload', 'Subscode', 'Awal Training', 'Tenggat Efektif', 'Telat PO', 'Skor PO', 'Telat Subscode', 'Skor Subscode', 'Skor Akhir'], [8, 10], barisSemua,
                ['Menampilkan seluruh PO yang sudah diupload dan memiliki jadwal awal training.']),
            gmView('belum_upload', 'Belum Upload', belumUpload > 0 ? tone(0) : NT, 'PO yang Belum Diupload', ['ID PO', 'Tipe', 'Dibuat', 'Awal Training', 'Subscode'], [], barisBelum,
                ['PO tahun ' + tahun + ' yang belum memiliki tanggal upload.']),
            gmView('tanpa_training', 'Tanpa Jadwal Training', tanpaTraining > 0 ? tone(0) : NT, 'PO Sudah Upload Tanpa Jadwal Awal Training', ['ID PO', 'Tipe', 'Dibuat', 'Upload', 'Subscode'], [], barisTanpaTr,
                ['PO yang belum memiliki tanggal awal training pada modul terkait.']),
            gmView('bulan_upload', 'Per Bulan Upload', c, 'Ketepatan PO Menurut Bulan Upload', ['Bulan', 'Jumlah PO', 'Skor 100', 'Skor < 100', 'Rata-rata Skor'], [1, 2, 3, 4], barisBulanUpload,
                ['Mengelompokkan PO berdasarkan bulan saat PO diupload.']),
            gmView('bulan_dibuat', 'Per Bulan Dibuat', NT, 'Ketepatan PO Menurut Bulan Dibuat', ['Bulan', 'Jumlah PO', 'Skor 100', 'Skor < 100', 'Rata-rata Skor'], [1, 2, 3, 4], barisBulanDibuat,
                ['Mengelompokkan PO berdasarkan bulan pembuatan PO.']),
            gmView('tipe', 'Per Tipe PO', NT, 'Perbandingan Menurut Tipe PO', ['Tipe PO', 'Jumlah PO', 'Skor 100', 'Skor < 100', 'Rata-rata Skor'], [1, 2, 3, 4], barisTipe,
                ['Membandingkan performa antar tipe PO (Authorize vs Non-Authorize).']),
            gmView('sebaran', 'Sebaran Skor', NT, 'Distribusi Kelompok Skor Akhir PO', ['Kelompok Skor', 'Jumlah PO', 'Porsi'], [1, 2], barisSebaran,
                ['Menunjukkan jumlah PO pada tiap rentang skor akhir.']),
            viewMetode(c, {
                sumber: 'Data Nomor Modul (PO), jadwal awal training, dan Hari Libur.',
                periode: 'PO dibuat tahun ' + tahun + '.',
                masuk: NUM(dihitung) + ' PO yang sudah diupload dan punya jadwal training.',
                keluar: NUM(belumUpload) + ' belum upload dan ' + NUM(tanpaTraining) + ' tanpa jadwal training.',
                kelompok: 'Per jalur proses, keterlambatan, bulan, dan tipe PO.',
                rumus: 'Skor: tepat = 100, telat 1–3 hr = 80, telat 4–7 hr = 60, > 7 hr = 0. Authorize = (PO + Subscode) ÷ 2.',
                hasil: 'Rata-rata ' + NUM(dihitung) + ' PO = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisAhDokumentasiExam(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalReg = Number(d.total_registrasi) || 0;
        const totalDok = Number(d.total_dokumentasi) || 0;
        const totalDokSemua = Number(d.total_dokumentasi_semua) || 0;
        const keduanya = Number(d.keduanya) || 0;
        const hanyaSkor = Number(d.hanya_skor) || 0;
        const hanyaDok = Number(d.hanya_dok) || 0;
        const tanpaKeduanya = Number(d.tanpa_keduanya) || 0;
        const rasioLengkap = Number(d.rasio_lengkap_penuh) || 0;
        const c = tone(skorOf(progress, target));

        const perBulanMap = {};
        (d.per_bulan || []).forEach(r => { perBulanMap[r.bulan] = r; });

        const LBLK = {
            registrasi_db: ['Total registrasi: per bulan dibanding total', 'num'],
            dokumentasi_db: ['Total dokumentasi valid: per bulan dibanding total', 'num'],
            persen: ['Persentase KPI dibanding hitung ulang', 'pc']
        };
        const LBLC = {
            dokumentasi_kosong: ['Catatan tanpa skor dan tanpa file', 'Tidak ikut dihitung sebagai dokumentasi valid.', tanpaKeduanya > 0 ? 'masalah' : 'info'],
            hanya_skor: ['Catatan hanya berisi skor tanpa file bukti', 'Tetap dihitung valid, tetapi bukti file kosong.', 'info'],
            hanya_dokumentasi: ['Catatan hanya berisi file tanpa nilai skor', 'Tetap dihitung valid, tetapi nilai skor kosong.', 'info'],
            bulan_melebihi_registrasi: ['Bulan dengan dokumentasi melebihi registrasi', 'Terjadi karena perbedaan bulan input dokumentasi.', 'info'],
            dokumentasi_melebihi_registrasi: ['Total dokumentasi melebihi registrasi tahun ini', 'Menyebabkan rasio KPI melebihi 100%.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulanMap[bulanKey(tahun, i + 1)];
            if (!v || (!v.registrasi && !v.dokumentasi)) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 reg</div></div></div>`;
            }
            const pct = Number(v.pct) || 0;
            const tipe = pct >= target ? 'ok' : (pct >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${NUM(v.dokumentasi)}/${NUM(v.registrasi)}</div>
                <div class="text-muted" style="font-size:.7rem;">${Math.round(pct)}%</div>
            </div></div>`;
        }).join('');

        const pOf = (n) => (totalDokSemua > 0 ? PCF((n / totalDokSemua) * 100) : '0,0%');
        const kelHtml = [
            ['Lengkap (Skor + File)', keduanya, 'Dihitung valid & bukti lengkap', 'ok'],
            ['Parsial: Hanya Skor', hanyaSkor, 'Dihitung valid, file bukti masih kosong', hanyaSkor > 0 ? 'warn' : 'net'],
            ['Parsial: Hanya File', hanyaDok, 'Dihitung valid, nilai skor masih kosong', hanyaDok > 0 ? 'warn' : 'net'],
            ['Kosong (Tanpa Keduanya)', tanpaKeduanya, 'Tidak dihitung sebagai dokumentasi valid', tanpaKeduanya > 0 ? 'bad' : 'ok']
        ].map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><div class="fw-semibold text-dark">${x[0]}</div><div class="text-muted" style="font-size:.75rem;">${x[2]}</div></div>
            <div class="text-end flex-shrink-0">${uxPill(NUM(x[1]) + ' (' + pOf(x[1]) + ')', x[3])}</div>
        </div>`).join('');

        const daftarAll = d.daftar_dokumentasi || [];
        const urutanStatus = { kosong: 0, hanya_skor: 1, hanya_dokumentasi: 2 };
        const tindakanItems = daftarAll.filter(r => r.status !== 'lengkap')
            .sort((x, y) => (urutanStatus[x.status] ?? 9) - (urutanStatus[y.status] ?? 9))
            .slice(0, 5)
            .map(r => ({
                judul: `Catatan #${esc(r.id)} · ${TGLF(r.tanggal)}`,
                ket: `Skor: <b>${r.ada_skor ? 'Ada' : 'Kosong'}</b> · File: <b>${r.ada_dokumentasi ? 'Ada' : 'Kosong'}</b>`,
                kanan: uxPill(r.status === 'kosong' ? 'Kosong' : 'Parsial', r.status === 'kosong' ? 'bad' : 'warn')
            }));

        const gapMax = d.bulan_gap_terbesar;
        const teksTren = gapMax
            ? `Tunggakan terbesar: bulan <b>${esc(namaBulan(gapMax.bulan))}</b> (registrasi ${NUM(gapMax.registrasi)}, dokumentasi ${NUM(gapMax.dokumentasi)}, selisih <b>${NUM(gapMax.selisih)}</b>).`
            : 'Tidak ada bulan dengan selisih kurang antara registrasi dan dokumentasi.';

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Dokumentasi Valid vs Registrasi Exam per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(totalDok)}</b> dokumentasi valid dibanding <b>${NUM(totalReg)}</b> registrasi · Kelengkapan penuh (Skor + File): <b>${NUM(keduanya)}</b> catatan (<b>${PCF(rasioLengkap)}</b> dari registrasi).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
            <div class="ux-trend">${teksTren}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kualitas Kelengkapan Bukti</div><div class="ux-sub">Pembagian seluruh ${NUM(totalDokSemua)} catatan dokumentasi exam.</div>${kelHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Catatan yang perlu dilengkapi', 'Prioritas pada catatan kosong dan parsial.', tindakanItems, 'Seluruh catatan dokumentasi sudah lengkap skor dan filenya.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const ST_DOK = { lengkap: ['Lengkap (Skor + File)', 'ok'], hanya_skor: ['Hanya Skor', 'warn'], hanya_dokumentasi: ['Hanya File', 'warn'], kosong: ['Kosong', 'bad'] };
        const stDokChip = (st) => { const x = ST_DOK[st] || [st, 'net']; return { h: uxPill(x[0], x[1]) }; };

        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulanMap[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(v.registrasi), NUM(v.dokumentasi), NUM(v.selisih), NUM(v.keduanya), NUM(v.hanya_skor), NUM(v.hanya_dok), PCF(v.pct)];
        });
        const barisDaftar = daftarAll.map(r => ['#' + r.id, TGLF(r.tanggal), r.ada_skor ? 'Ada' : 'Kosong', r.ada_dokumentasi ? 'Ada' : 'Kosong', stDokChip(r.status)]);
        const barisParsial = daftarAll.filter(r => r.status !== 'lengkap').map(r => ['#' + r.id, TGLF(r.tanggal), r.ada_skor ? 'Ada' : 'Kosong', r.ada_dokumentasi ? 'Ada' : 'Kosong', stDokChip(r.status)]);

        const views = [
            gmView('parsial', 'Perlu Dilengkapi (Kosong & Parsial)', (tanpaKeduanya + hanyaSkor + hanyaDok) > 0 ? tone(0) : NT, 'Catatan Dokumentasi yang Belum Lengkap', ['ID', 'Tanggal', 'Skor', 'File Dokumentasi', 'Status'], [], barisParsial,
                ['Menampilkan seluruh catatan yang masih kosong atau baru terisi sebagian.', 'Melengkapi catatan Kosong langsung menaikkan angka KPI.']),
            gmView('bulan', 'Per Bulan', c, 'Perbandingan Registrasi dan Dokumentasi Tiap Bulan', ['Bulan', 'Registrasi', 'Dokumentasi Valid', 'Selisih', 'Lengkap', 'Hanya Skor', 'Hanya File', 'Rasio (%)'], [1, 2, 3, 4, 5, 6, 7], barisBulan,
                ['Membandingkan volume registrasi exam dengan dokumentasi valid tiap bulan.']),
            gmView('daftar', 'Semua Catatan Dokumentasi', c, 'Seluruh Catatan Dokumentasi Exam Tahun ' + tahun, ['ID', 'Tanggal', 'Skor', 'File Dokumentasi', 'Status'], [], barisDaftar,
                ['Menampilkan seluruh ' + NUM(totalDokSemua) + ' catatan dokumentasi exam tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data registrasi exam dan dokumentasi exam.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(totalDok) + ' dokumentasi valid (memiliki skor atau file) dibanding ' + NUM(totalReg) + ' registrasi.',
                keluar: NUM(tanpaKeduanya) + ' catatan kosong (tanpa skor dan tanpa file).',
                kelompok: 'Per bulan dan per tingkat kelengkapan.',
                rumus: 'Capaian = Total Dokumentasi Valid ÷ Total Registrasi × 100%.',
                hasil: NUM(totalDok) + ' ÷ ' + NUM(totalReg) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: FINANCE
    // ======================================================================

    function analisisFinOutstanding(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const tepat = Number(d.tepat) || 0;
        const terlambat = Number(d.terlambat) || 0;
        const onTrack = Number(d.on_track) || 0;
        const perBulan = d.per_bulan || [];
        const daftar = d.daftar || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_dihitung: ['Outstanding dievaluasi: per bulan dibanding total', 'num'],
            tepat_bulan: ['Lunas tepat waktu: per bulan dibanding total', 'num'],
            persen: ['Persentase tepat waktu: hitung ulang', 'pc']
        };
        const LBLC = {
            terlambat: ['Outstanding berstatus terlambat', 'Langsung menurunkan persentase capaian KPI.', terlambat > 0 ? 'masalah' : 'info'],
            on_track: ['Outstanding masih on-track (tenggang 6 bulan)', 'Dikeluarkan dari pembagi KPI sampai jatuh tempo + 6 bulan atau dilunasi.', 'info'],
            tanpa_due_date: ['Outstanding tanpa tanggal jatuh tempo', 'Otomatis dikategorikan terlambat bila belum lunas.', 'masalah'],
            lunas_tanpa_tgl_bayar: ['Lunas tetapi tanggal bayar kosong', 'Tidak dapat diverifikasi ketepatannya sehingga masuk terlambat.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 item</div></div></div>`;
            }
            const pp = Number(b.pct) || 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.tepat)}/${NUM(b.total)} tepat</div>
            </div></div>`;
        }).join('');

        const fmtSelisih = (v) => v == null ? '-' : (v <= 0 ? Math.abs(v) + ' hr lebih cepat' : '+' + v + ' hr lewat');
        const tindakanItems = daftar.filter(r => r.status === 'terlambat').slice(0, 5).map(r => ({
            judul: `Outstanding #${esc(r.id)} (${r.lunas ? 'Lunas lewat tempo' : 'Belum lunas'})`,
            ket: `Jatuh tempo: ${r.due_date !== '-' ? TGLF(r.due_date) : 'Kosong'} · Bayar: ${r.tanggal_bayar !== '-' ? TGLF(r.tanggal_bayar) : 'Belum'}`,
            kanan: uxPill(fmtSelisih(r.selisih_hari), 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ketepatan Pembayaran Outstanding per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(tepat)}</b> tepat waktu · <b>${NUM(terlambat)}</b> terlambat (dari ${NUM(total)} dievaluasi) · <b>${NUM(onTrack)}</b> masih on-track (masa tenggang 6 bulan, belum masuk pembagi).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Outstanding terlambat yang perlu ditindaklanjuti', 'Tagihan yang melewati jatuh tempo dan menurunkan capaian KPI.', tindakanItems, 'Tidak ada outstanding yang terlambat.')}`;

        const stChip = (st) => st === 'tepat' ? { h: uxPill('Tepat Waktu', 'ok') } : (st === 'on_track' ? { h: uxPill('On-Track', 'net') } : { h: uxPill('Terlambat', 'bad') });
        const barisSemua = daftar.map(r => ['#' + r.id, TGLF(r.dibuat), r.due_date !== '-' ? TGLF(r.due_date) : '-', r.tanggal_bayar !== '-' ? TGLF(r.tanggal_bayar) : '-', fmtSelisih(r.selisih_hari), stChip(r.status)]);
        const barisTerlambat = daftar.filter(r => r.status === 'terlambat').map(r => ['#' + r.id, TGLF(r.dibuat), r.due_date !== '-' ? TGLF(r.due_date) : '-', r.tanggal_bayar !== '-' ? TGLF(r.tanggal_bayar) : '-', r.lunas ? 'Lunas (lewat tempo)' : 'Belum lunas', fmtSelisih(r.selisih_hari)]);
        const barisOnTrack = daftar.filter(r => r.status === 'on_track').map(r => ['#' + r.id, TGLF(r.dibuat), r.due_date !== '-' ? TGLF(r.due_date) : '-', 'Menunggu pelunasan (dalam 6 bulan)']);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.tepat), NUM(b.terlambat), PCF(b.pct)];
        });

        const views = [
            gmView('terlambat', 'Terlambat', terlambat > 0 ? tone(0) : tone(100), 'Outstanding Berstatus Terlambat', ['ID', 'Dibuat', 'Jatuh Tempo', 'Tanggal Bayar', 'Keterangan', 'Selisih'], [], barisTerlambat,
                ['Menampilkan seluruh outstanding berstatus terlambat yang menurunkan capaian.']),
            gmView('semua', 'Semua Data', c, 'Daftar Lengkap Outstanding Tahun ' + tahun, ['ID', 'Dibuat', 'Jatuh Tempo', 'Tanggal Bayar', 'Selisih', 'Status'], [], barisSemua,
                ['Menampilkan seluruh ' + NUM(d.total_semua) + ' item outstanding (termasuk yang masih on-track).']),
            gmView('ontrack', 'On-Track', NT, 'Outstanding Masih dalam Masa Tenggang (6 Bulan)', ['ID', 'Dibuat', 'Jatuh Tempo', 'Keterangan'], [], barisOnTrack,
                ['Item on-track dikecualikan sementara dari pembagi KPI.']),
            gmView('bulan', 'Per Bulan', c, 'Ketepatan Pembayaran Tiap Bulan', ['Bulan', 'Dievaluasi', 'Tepat', 'Terlambat', '% Tepat'], [1, 2, 3, 4], barisBulan,
                ['Rekap bulanan berdasarkan tanggal dibuat.']),
            viewMetode(c, {
                sumber: 'Data outstanding (status pembayaran, tanggal bayar, tanggal jatuh tempo).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' item berstatus tepat (' + NUM(tepat) + ') atau terlambat (' + NUM(terlambat) + ').',
                keluar: NUM(onTrack) + ' item on-track (belum lunas & masih ≤ jatuh tempo + 6 bulan).',
                kelompok: 'Per bulan dan per status pembayaran.',
                rumus: 'Capaian = Tepat Waktu ÷ (Tepat Waktu + Terlambat) × 100%.',
                hasil: NUM(tepat) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisFinInisiatif(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalInisiatif = Number(d.total_inisiatif) || 0;
        const diterapkan = Number(d.diterapkan) || 0;
        const belum = Number(d.belum_diterapkan) || 0;
        const sisa = Number(d.sisa_target) || 0;
        const daftar = d.daftar_inisiatif || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            diterapkan: ['Inisiatif diterapkan: daftar dibanding hasil KPI', 'num'],
            total_inisiatif: ['Total inisiatif: diterapkan + belum dibanding total', 'num']
        };
        const LBLC = {
            belum_diterapkan: ['Inisiatif tercatat tetapi belum diterapkan', 'Belum dihitung sebagai capaian KPI sampai diterapkan.', 'info'],
            tanpa_dokumen_manual: ['Dokumen bukti belum diunggah', 'Sebaiknya lengkapi dokumen pendukung.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const tindakanItems = daftar.filter(r => !r.is_implemented).slice(0, 5).map(r => ({
            judul: `Inisiatif #${esc(r.id)}`,
            ket: `Tanggal input: ${r.tanggal !== '-' ? TGLF(r.tanggal) : '-'} — belum diterapkan`,
            kanan: uxPill('Belum diterapkan', 'warn')
        }));
        if (!d.ada_dokumen) {
            tindakanItems.push({
                judul: 'Dokumen bukti pendukung belum diunggah',
                ket: 'Unggah dokumen bukti agar verifikasi capaian lengkap.',
                kanan: uxPill('Belum ada file', 'warn')
            });
        }

        const ringkasan = `<div class="ux-box py-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div class="small text-dark">
                    <b>${NUM(diterapkan)}</b> dari <b>${NUM(totalInisiatif)}</b> inisiatif tahun ${tahun} sudah diterapkan (<b>${NUM(belum)}</b> belum diterapkan, sisa target <b>${NUM(sisa)}</b>). Dokumen pendukung: <b>${d.ada_dokumen ? esc(d.nama_dokumen) : 'Belum diunggah'}</b>.
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
        </div>
        ${uxTindakan('Tindak lanjut inisiatif efisiensi', 'Inisiatif yang masih menunggu implementasi dan kelengkapan bukti.', tindakanItems, 'Seluruh inisiatif sudah diterapkan dan dokumen bukti tersedia.')}`;

        const barisDaftar = daftar.map(r => ['#' + r.id, r.tanggal !== '-' ? TGLF(r.tanggal) : '-', { h: uxPill(r.is_implemented ? 'Sudah Diterapkan' : 'Belum Diterapkan', r.is_implemented ? 'ok' : 'warn') }]);

        const views = [
            gmView('daftar', 'Daftar Inisiatif', c, 'Seluruh Inisiatif Efisiensi Keuangan Tahun ' + tahun, ['ID', 'Tanggal Input', 'Status Implementasi'], [], barisDaftar,
                ['Menampilkan seluruh ' + NUM(totalInisiatif) + ' inisiatif yang tercatat pada tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data Inisiatif Efisiensi Keuangan dan dokumen pendukung.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(diterapkan) + ' inisiatif berstatus sudah diterapkan.',
                keluar: NUM(belum) + ' inisiatif yang belum diterapkan.',
                kelompok: 'Daftar status implementasi inisiatif.',
                rumus: 'Capaian = jumlah inisiatif tahun ' + tahun + ' yang sudah diterapkan.',
                hasil: NUM(diterapkan) + ' inisiatif (target ' + NUM(target) + ', kurang ' + NUM(sisa) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisFinManualWork(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const kurang = Number(d.kurang) || 0;
        const c = tone(skorOf(progress, target));

        const langkah = [
            { ok: !!d.ada_nilai, judul: '1. Nilai capaian diinput', ket: d.ada_nilai ? 'Nilai ' + NUM(progress) + ' sudah tersimpan.' : 'Belum ada nilai manual yang diinput.' },
            { ok: !!d.ada_dokumen, judul: '2. Dokumen bukti diunggah', ket: d.ada_dokumen ? esc(d.nama_dokumen) : 'Belum ada dokumen pendukung.' },
            { ok: progress >= target, judul: '3. Target tahun ' + tahun + ' tercapai', ket: progress >= target ? 'Capaian memenuhi target ' + NUM(target) + '.' : 'Masih kurang ' + NUM(kurang) + ' dari target ' + NUM(target) + '.' }
        ];

        const langkahHtml = langkah.map((l, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><div class="fw-semibold text-dark">${esc(l.judul)}</div><div class="text-muted">${l.ket}</div></div>
            <div class="text-end flex-shrink-0">${uxPill(l.ok ? 'Lengkap' : 'Belum', l.ok ? 'ok' : 'bad')}</div>
        </div>`).join('');

        const tindakanItems = langkah.filter(l => !l.ok).map(l => ({
            judul: esc(l.judul),
            ket: l.ket,
            kanan: uxPill('Perlu dilengkapi', 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="ux-title">Kelengkapan Target Pengurangan Manual Work & Error (${tahun})</div>
            <div class="ux-sub">Target ini diisi secara manual disertai dokumen bukti pendukung.</div>
            ${langkahHtml}
        </div>
        ${uxTindakan('Yang perlu dilengkapi', 'Lengkapi tahapan di bawah agar penilaian target manual valid.', tindakanItems, 'Nilai capaian, dokumen bukti, dan target tahunan sudah lengkap.')}`;

        const views = [
            viewMetode(c, {
                sumber: 'Input nilai manual dan dokumen bukti pendukung.',
                periode: 'Tahun ' + tahun + '.',
                masuk: 'Nilai manual tercatat: ' + NUM(progress) + '.',
                keluar: 'Tidak ada data otomatis.',
                kelompok: '3 tahap kelengkapan (nilai, dokumen bukti, pencapaian target).',
                rumus: 'Nilai manual dibandingkan langsung dengan target tahunan.',
                hasil: NUM(progress) + ' dari target ' + NUM(target)
            })
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisFinLaporanAnalisis(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total_laporan) || 0;
        const sisa = Number(d.sisa_target) || 0;
        const perBulan = d.per_bulan || [];
        const daftar = d.daftar_laporan || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_laporan: ['Total laporan: daftar dibanding total', 'num'],
            laporan_bulan: ['Total laporan: per bulan + tanpa tanggal dibanding total', 'num']
        };
        const LBLC = {
            tanpa_tanggal: ['Laporan tanpa tanggal dibuat', 'Tetap dihitung selama tahun = ' + tahun + '.', 'info'],
            sisa_target: ['Kekurangan laporan menuju target ' + NUM(target), sisa > 0 ? 'Perlu tambahan laporan tahun ini.' : 'Target tercapai.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { jumlah: 0 };
            const st = UX_ST[b.jumlah > 0 ? 'ok' : 'net'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${b.jumlah > 0 ? NUM(b.jumlah) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${b.jumlah > 0 ? 'laporan' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const tindakanItems = BULAN.map((nm, i) => ({ nama: nm, j: Number((bm[bulanKey(tahun, i + 1)] || {}).jumlah) || 0 }))
            .filter(x => x.j === 0).slice(0, 5).map(x => ({
                judul: `Bulan ${esc(x.nama)} ${tahun}`,
                ket: 'Belum ada laporan analisis keuangan yang dibuat pada bulan ini.',
                kanan: uxPill('Kosong', 'warn')
            }));
        if (!d.ada_dokumen) {
            tindakanItems.unshift({
                judul: 'Dokumen pendukung manual belum diunggah',
                ket: 'Unggah dokumen pendukung pada detail target agar bukti lengkap.',
                kanan: uxPill('Belum ada file', 'warn')
            });
        }

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Pembuatan Laporan Analisis Keuangan per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(total)}</b> dari <b>${NUM(target)}</b> laporan tercatat (${sisa > 0 ? 'kurang ' + NUM(sisa) + ' laporan' : 'target tercapai'}) · Dokumen manual: <b>${d.ada_dokumen ? 'Tersedia' : 'Kosong'}</b>.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('Tindak lanjut laporan analisis keuangan', 'Bulan tanpa laporan dan kelengkapan dokumen pendukung.', tindakanItems, 'Seluruh bulan memiliki laporan dan dokumen pendukung tersedia.')}`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { jumlah: 0 };
            return [nm, NUM(b.jumlah)];
        });
        const barisDaftar = daftar.map(r => ['#' + r.id, String(r.tahun), r.tanggal !== '-' ? TGLF(r.tanggal) : '-']);

        const views = [
            gmView('daftar', 'Daftar Laporan', c, 'Seluruh Laporan Analisis Tahun ' + tahun, ['ID', 'Tahun', 'Tanggal Dibuat'], [], barisDaftar,
                ['Menampilkan seluruh ' + NUM(total) + ' laporan analisis keuangan tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Jumlah Laporan Tiap Bulan', ['Bulan', 'Jumlah Laporan'], [1], barisBulan,
                ['Distribusi bulanan berdasarkan tanggal dibuat.']),
            viewMetode(c, {
                sumber: 'Data Laporan Analisis Keuangan (tahun ' + tahun + ').',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' laporan analisis.',
                keluar: 'Tidak ada data yang dikecualikan.',
                kelompok: 'Per bulan dan daftar laporan.',
                rumus: 'Capaian = jumlah laporan analisis keuangan pada tahun ' + tahun + '.',
                hasil: NUM(total) + ' laporan (target ' + NUM(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisFinPencairanSla(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const slaHari = Number(d.sla_hari) || 7;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const berhasil = Number(d.berhasil) || 0;
        const gagal = Number(d.gagal) || 0;
        const perBulan = d.per_bulan || [];
        const seb = d.sebaran_hari || {};
        const daftar = d.daftar || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_sla: ['Pengajuan dievaluasi SLA: per bulan dibanding total', 'num'],
            berhasil_sla: ['Memenuhi SLA (≤ ' + slaHari + ' hari): per bulan dibanding total', 'num'],
            persen: ['Persentase SLA: hitung ulang', 'pc']
        };
        const LBLC = {
            gagal_sla: ['Pengajuan cair melewati batas SLA (> ' + slaHari + ' hari)', 'Menurunkan persentase pencapaian SLA.', gagal > 0 ? 'masalah' : 'info'],
            tidak_masuk_sla: ['Pengajuan tahun ' + tahun + ' tidak masuk evaluasi SLA', 'Belum ada no_kk / tanggal cair / tanggal terima finance, atau sebelum ' + d.sla_mulai + '.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 data</div></div></div>`;
            }
            const pp = Number(b.pct) || 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.berhasil)}/${NUM(b.total)} · ${NUM(b.rata_hari)} hr</div>
            </div></div>`;
        }).join('');

        const sebKeys = [
            ['≤ 3 hari', 'ok'],
            ['4 - 7 hari', 'ok'],
            ['8 - 14 hari', 'warn'],
            ['> 14 hari', 'bad']
        ];
        const sebHtml = sebKeys.map((k, idx) => {
            const j = Number(seb[k[0]]) || 0;
            const st = UX_ST[k[1]];
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">${esc(k[0])}</span>
                <div><b style="color:${j > 0 ? st.text : '#64748b'};">${NUM(j)} pengajuan</b> <span class="text-muted">(${total > 0 ? PCF((j / total) * 100) : '0%'})</span></div>
            </div>`;
        }).join('');

        const tindakanItems = daftar.filter(r => !r.berhasil).slice(0, 5).map(r => ({
            judul: `Pengajuan #${esc(r.id)} · No KK: ${esc(r.no_kk || '-')}`,
            ket: `Terima finance ${TGLF(r.tanggal_terima)} → Cair ${TGLF(r.tanggal_cair)}`,
            kanan: uxPill(NUM(r.selisih_hari) + ' hari', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepatuhan SLA Pencairan ≤ ${slaHari} Hari per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(berhasil)}</b> sesuai SLA · <b>${NUM(gagal)}</b> lewat SLA (dari ${NUM(total)} dievaluasi) · Rata-rata durasi cair <b>${NUM(d.rata_hari)} hari</b> (maksimum ${NUM(d.maks_hari)} hari).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Kecepatan Pencairan</div><div class="ux-sub">Batas SLA: ≤ ${slaHari} hari sejak tanggal terima finance.</div>${sebHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Pengajuan terlama melewati SLA', 'Pengajuan dengan durasi pencairan paling lama untuk dievaluasi.', tindakanItems, 'Seluruh pengajuan cair sesuai batas SLA ' + slaHari + ' hari.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisGagal = daftar.filter(r => !r.berhasil).map(r => ['#' + r.id, r.no_kk, TGLF(r.tanggal_terima), TGLF(r.tanggal_cair), NUM(r.selisih_hari) + ' hari']);
        const barisSemua = daftar.map(r => ['#' + r.id, r.no_kk, TGLF(r.tanggal_terima), TGLF(r.tanggal_cair), NUM(r.selisih_hari) + ' hari', { h: uxPill(r.berhasil ? 'Sesuai SLA' : 'Lewat SLA', r.berhasil ? 'ok' : 'bad') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.berhasil), NUM(b.gagal), NUM(b.rata_hari) + ' hr', PCF(b.pct)];
        });

        const views = [
            gmView('gagal', 'Gagal SLA (> ' + slaHari + ' Hari)', gagal > 0 ? tone(0) : tone(100), 'Pengajuan yang Melewati SLA ' + slaHari + ' Hari', ['ID', 'No KK', 'Terima Finance', 'Tanggal Cair', 'Durasi'], [], barisGagal,
                ['Menampilkan seluruh pengajuan yang waktu pencairannya melebihi ' + slaHari + ' hari.']),
            gmView('semua', 'Semua Pengajuan SLA', c, 'Daftar Lengkap Evaluasi SLA Pencairan', ['ID', 'No KK', 'Terima Finance', 'Tanggal Cair', 'Durasi', 'Status'], [], barisSemua,
                ['Menampilkan seluruh ' + NUM(total) + ' pengajuan yang masuk evaluasi SLA (diurutkan dari terlama).']),
            gmView('bulan', 'Per Bulan', c, 'Kepatuhan SLA Tiap Bulan', ['Bulan', 'Dievaluasi', 'Berhasil', 'Gagal', 'Rata-rata Durasi', '% SLA'], [1, 2, 3, 5], barisBulan,
                ['Rekap bulanan berdasarkan tanggal pengajuan dibuat.']),
            viewMetode(c, {
                sumber: 'Data PengajuanBarang (no_kk, tanggal terima finance, tanggal pencairan).',
                periode: 'Pengajuan tahun ' + tahun + ' dengan tanggal pencairan mulai ' + d.sla_mulai + '.',
                masuk: NUM(total) + ' pengajuan lengkap yang memenuhi syarat evaluasi SLA.',
                keluar: NUM(Math.max(0, (d.total_pengajuan || 0) - total)) + ' pengajuan sebelum tanggal mulai SLA atau belum lengkap.',
                kelompok: 'Per bulan dan sebaran durasi hari.',
                rumus: 'Berhasil bila durasi pencairan ≤ ' + slaHari + ' hari. Capaian = Berhasil ÷ Total × 100%.',
                hasil: NUM(berhasil) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }
    
    function analisisFinTagihan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const selesai = Number(d.selesai) || 0;
        const belum = Number(d.belum) || 0;
        const daftar = (d.daftar_tagihan || []).slice().sort((x, y) => String(x.due_date).localeCompare(String(y.due_date)));
        const c = tone(skorOf(progress, target));

        const ST = { pending: ['Pending', 'warn'], proses: ['Proses', 'net'], selesai: ['Selesai', 'ok'], on_time: ['On Time', 'ok'], telat: ['Telat', 'bad'] };
        const stInfo = (s) => ST[String(s).toLowerCase()] || [s || '-', 'net'];
        const stChip = (s) => ({ h: uxPill(...stInfo(s)) });
        const nominal = (n) => (n !== null && n !== '' && !isNaN(n) ? RPF(n) : n || '-');

        const kontrol = barisKontrol(d.kontrol, {
            total_tagihan: ['Jumlah tagihan: per bulan dibanding total', 'num'],
            selesai_bulan: ['Tagihan selesai: per bulan dibanding total', 'num'],
            persen: ['Persentase selesai: hitung ulang', 'pc']
        });
        const cek = barisCek(d.cek, {
            belum_selesai: ['Tagihan belum berstatus Selesai / On Time', 'Menurunkan capaian.', 'masalah'],
            tanpa_tgl_mulai: ['Tagihan tanpa tanggal mulai', 'Tidak masuk ke tahun mana pun.', 'info']
        });

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            const pp = b ? Number(b.pct) || 0 : 0;
            const st = UX_ST[!b ? 'net' : (pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad'))];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${b ? Math.round(pp) + '%' : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${b ? NUM(b.selesai) + '/' + NUM(b.total) + ' selesai' : '0 tagihan'}</div>
            </div></div>`;
        }).join('');

        const belumList = daftar.filter(r => !r.selesai);
        const tindakan = belumList.slice(0, 5).map(r => ({
            judul: esc(r.kegiatan || '-'),
            ket: `Due date ${TGLF(r.due_date)} · ${esc(nominal(r.nominal))} · ${esc(r.tracking)}`,
            kanan: uxPill(...stInfo(r.status))
        }));

        const ringkasan = `<div class="ux-box">
            <div class="ux-title">Penyelesaian Tagihan Perusahaan per Bulan (${tahun})</div>
            <div class="ux-sub"><b>${NUM(selesai)}</b> selesai/on time · <b>${NUM(belum)}</b> belum selesai (dari ${NUM(total)} tagihan).</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Tagihan belum selesai dengan due date terlama', 'Prioritas untuk ditindaklanjuti.', tindakan, 'Seluruh tagihan sudah selesai.')}`;

        const kolom = ['Due Date', 'Kegiatan', 'Tipe', 'Nominal', 'Tracking', 'Keterangan', 'Tgl Selesai', 'Status'];
        const baris = (list) => list.map(r => [TGLF(r.due_date), r.kegiatan || '-', r.tipe || '-', nominal(r.nominal), r.tracking, r.keterangan || '-', TGLF(r.tanggal_selesai), stChip(r.status)]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            return b ? [nm, NUM(b.total), NUM(b.selesai), NUM(b.belum), PCF(b.pct)] : [nm, '-', '-', '-', '-'];
        });
        const barisStatus = (d.per_status || []).map(s => [stInfo(s.kombinasi)[0], NUM(s.jumlah), PCF(s.persen)]);

        const views = [
            gmView('belum', 'Belum Selesai', belum > 0 ? tone(0) : tone(100), 'Tagihan yang Belum Selesai', kolom, [3], baris(belumList)),
            gmView('semua', 'Semua Tagihan', c, 'Seluruh Tagihan Tahun ' + tahun, kolom, [3], baris(daftar)),
            gmView('bulan', 'Per Bulan', c, 'Penyelesaian Tagihan Tiap Bulan', ['Bulan', 'Tagihan', 'Selesai', 'Belum', '% Selesai'], [1, 2, 3, 4], barisBulan),
            gmView('status', 'Per Status', NT, 'Sebaran Status Tagihan', ['Status', 'Jumlah', 'Porsi'], [1, 2], barisStatus),
            viewMetode(c, {
                sumber: 'Menu Tagihan Perusahaan.',
                periode: 'Tanggal perkiraan mulai tahun ' + tahun + '.',
                masuk: NUM(total) + ' tagihan.',
                keluar: 'Tagihan tahun lain atau tanpa tanggal mulai.',
                kelompok: 'Per bulan dan per status.',
                rumus: 'Capaian = tagihan berstatus Selesai atau On Time ÷ seluruh tagihan × 100%.',
                hasil: NUM(selesai) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisFinAkurasiMasuk(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const akurat = Number(d.akurat) || 0;
        const tidak = Number(d.tidak_akurat) || 0;
        const perBulan = d.per_bulan || [];
        const daftar = d.daftar || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_transaksi: ['Total transaksi: per bulan dibanding total', 'num'],
            akurat_bulan: ['Transaksi akurat: per bulan dibanding total', 'num'],
            persen: ['Persentase akurat: hitung ulang', 'pc']
        };
        const LBLC = {
            tidak_akurat: ['Transaksi pemasukan yang dinilai tidak akurat', 'Langsung menurunkan persentase akurasi pencatatan.', tidak > 0 ? 'masalah' : 'info'],
            pembayaran_nol: ['Transaksi dengan jumlah pembayaran = 0', 'Diuji kesesuaiannya antara (pembayaran + PPN + PPH) dan pemasukan kotor.', 'info'],
            kotor_kosong: ['Transaksi dengan pemasukan kotor kosong', 'Menyebabkan pencatatan dianggap tidak akurat.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 trx</div></div></div>`;
            }
            const pp = Number(b.pct) || 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.akurat)}/${NUM(b.total)} akurat</div>
            </div></div>`;
        }).join('');

        const tindakanItems = daftar.filter(r => !r.akurat).slice(0, 5).map(r => ({
            judul: `Transaksi #${esc(r.id)} · ${TGLF(r.tanggal)}`,
            ket: `Bayar ${RPF(r.pembayaran)} · PPN ${RPF(r.ppn)} · PPH ${RPF(r.pph)} · Kotor: <b>${r.kotor != null ? RPF(r.kotor) : 'Kosong'}</b>`,
            kanan: uxPill('Tidak akurat', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Akurasi Pencatatan Pemasukan per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(akurat)}</b> akurat · <b>${NUM(tidak)}</b> tidak akurat (dari ${NUM(total)} transaksi) · Total kotor <b>${RPF(d.total_kotor)}</b> · PPN <b>${RPF(d.total_ppn)}</b> · PPH <b>${RPF(d.total_pph)}</b>.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Transaksi tidak akurat yang perlu diperbaiki', 'Transaksi yang gagal validasi nominal atau pemasukan kotornya masih kosong.', tindakanItems, 'Seluruh transaksi pemasukan tercatat akurat.')}`;

        const barisTidak = daftar.filter(r => !r.akurat).map(r => ['#' + r.id, TGLF(r.tanggal), RPF(r.pembayaran), RPF(r.ppn), RPF(r.pph), r.kotor != null ? RPF(r.kotor) : '(kosong)']);
        const barisSemua = daftar.map(r => ['#' + r.id, TGLF(r.tanggal), RPF(r.pembayaran), RPF(r.ppn), RPF(r.pph), r.kotor != null ? RPF(r.kotor) : '(kosong)', { h: uxPill(r.akurat ? 'Akurat' : 'Tidak Akurat', r.akurat ? 'ok' : 'bad') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.akurat), NUM(b.tidak), RPF(b.kotor), PCF(b.pct)];
        });

        const views = [
            gmView('tidak_akurat', 'Tidak Akurat', tidak > 0 ? tone(0) : tone(100), 'Transaksi Pencatatan Masuk yang Tidak Akurat', ['ID', 'Tanggal Mulai', 'Pembayaran', 'PPN', 'PPH', 'Pemasukan Kotor'], [2, 3, 4, 5], barisTidak,
                ['Menampilkan seluruh transaksi yang gagal validasi nominal atau pemasukan kotornya kosong.']),
            gmView('semua', 'Semua Transaksi', c, 'Daftar Lengkap Transaksi Tahun ' + tahun, ['ID', 'Tanggal Mulai', 'Pembayaran', 'PPN', 'PPH', 'Pemasukan Kotor', 'Status'], [2, 3, 4, 5], barisSemua,
                ['Menampilkan seluruh ' + NUM(total) + ' transaksi pada periode pemeriksaan.']),
            gmView('bulan', 'Per Bulan', c, 'Akurasi Pencatatan Masuk Tiap Bulan', ['Bulan', 'Transaksi', 'Akurat', 'Tidak Akurat', 'Total Kotor', '% Akurat'], [1, 2, 3, 4, 5], barisBulan,
                ['Rekap bulanan berdasarkan tanggal mulai.']),
            viewMetode(c, {
                sumber: 'Data Approval Pendapatan (pembayaran, PPN, PPH, pemasukan kotor).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' transaksi.',
                keluar: 'Tidak ada data yang dikecualikan.',
                kelompok: 'Per bulan dan daftar transaksi.',
                rumus: 'Jika pembayaran = 0, diuji kesesuaian (pembayaran + PPN + PPH) ≈ pemasukan kotor. Jika > 0, diuji pemasukan kotor tidak kosong.',
                hasil: NUM(akurat) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: EDUCATION
    // ======================================================================

    function analisisEduKurikulum(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const bulanAktif = Number(d.bulan_aktif) || 0;
        const bulanKosong = Number(d.bulan_kosong) || 0;
        const totalMateri = Number(d.total_materi) || 0;
        const perBulan = d.per_bulan || [];
        const daftarMateri = d.daftar_materi || [];
        const c = tone(target > 0 ? skorOf(progress, target) : (bulanAktif >= 12 ? 100 : 65));

        const LBLK = {
            bulan_aktif: ['Bulan aktif: tabel 12 bulan dibanding hasil KPI', 'num'],
            total_materi: ['Total materi: per bulan dibanding total', 'num']
        };
        const LBLC = {
            bulan_kosong: ['Bulan tanpa penambahan materi baru', 'Menurunkan capaian bulan aktif kurikulum.', bulanKosong > 0 ? 'masalah' : 'info'],
            tanpa_tanggal: ['Catatan materi tanpa tanggal dibuat', 'Tidak masuk ke perhitungan tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(r => { bm[r.bulan] = r; });
        const gridBulan = BULAN.map((nm, i) => {
            const v = bm[bulanKey(tahun, i + 1)] || { ada: false, jumlah_materi: 0 };
            const st = UX_ST[v.ada ? 'ok' : 'bad'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${v.ada ? NUM(v.jumlah_materi) : '0'}</div>
                <div class="text-muted" style="font-size:.7rem;">${v.ada ? 'materi' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const tindakanItems = BULAN.map((nm, i) => ({ nama: nm, v: bm[bulanKey(tahun, i + 1)] || { ada: false } }))
            .filter(x => !x.v.ada)
            .slice(0, 5)
            .map(x => ({
                judul: `Bulan ${esc(x.nama)} ${tahun}`,
                ket: 'Belum ada catatan penambahan materi baru pada bulan ini.',
                kanan: uxPill('Kosong', 'bad')
            }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Konsistensi Penambahan Materi Kurikulum 12 Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(bulanAktif)}</b> dari 12 bulan terisi · <b>${NUM(bulanKosong)}</b> bulan kosong · Total <b>${NUM(totalMateri)}</b> materi baru (rata-rata ${bulanAktif > 0 ? (totalMateri / bulanAktif).toFixed(1) : '0'} materi/bulan aktif).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('Bulan yang masih kosong tanpa materi baru', 'Setiap bulan yang memiliki minimal 1 materi baru dihitung 1 bulan aktif.', tindakanItems, 'Seluruh 12 bulan sudah memiliki penambahan materi baru.')}`;

        const barisBulan = BULAN.map((nm, i) => {
            const v = bm[bulanKey(tahun, i + 1)] || { ada: false, jumlah_materi: 0 };
            return [nm, NUM(v.jumlah_materi), { h: uxPill(v.ada ? 'Terisi' : 'Kosong', v.ada ? 'ok' : 'bad') }];
        });
        const barisMateri = daftarMateri.map(r => ['#' + r.id, TGLF(r.tanggal), namaBulan(r.bulan)]);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Konsistensi Penambahan Materi Tiap Bulan', ['Bulan', 'Jumlah Materi', 'Status'], [1], barisBulan,
                ['Menampilkan jumlah materi baru yang dibuat tiap bulan di tahun ' + tahun + '.']),
            gmView('materi', 'Daftar Materi', c, 'Seluruh Catatan Materi Tahun ' + tahun, ['ID Materi', 'Tanggal Dibuat', 'Bulan'], [], barisMateri,
                ['Menampilkan seluruh ' + NUM(totalMateri) + ' catatan materi di tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data Materi (tanggal dibuat).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(totalMateri) + ' materi pada ' + NUM(bulanAktif) + ' bulan berbeda.',
                keluar: 'Materi tahun lain atau tanpa tanggal.',
                kelompok: 'Per bulan (12 bulan) dan daftar materi.',
                rumus: 'Capaian = jumlah bulan unik yang memiliki minimal 1 materi baru (0–12 bulan).',
                hasil: NUM(bulanAktif) + ' bulan aktif' + (target > 0 ? ' (target ' + NUM(target) + ' bulan)' : '')
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisEduKnowledgeSharing(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalMinggu = Number(d.total_minggu) || 52;
        const terisi = Number(d.minggu_terisi) || 0;
        const kosong = Number(d.minggu_kosong) || 0;
        const totalSesi = Number(d.total_sesi) || 0;
        const perBulan = d.per_bulan || [];
        const mingguPeta = d.minggu_peta || [];
        const perPemateri = d.per_pemateri || [];
        const daftarSesi = d.daftar_sesi || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            minggu_terisi: ['Minggu terisi: peta minggu dibanding hasil KPI', 'num'],
            total_sesi: ['Total sesi: per bulan dibanding total', 'num']
        };
        const LBLC = {
            minggu_kosong: ['Minggu tanpa sesi Sharing Knowledge', 'Menunjukkan minggu yang terlewat.', 'info'],
            minggu_ganda: ['Minggu dengan > 1 sesi Sharing Knowledge', 'Tetap dihitung 1 minggu unik sesuai aturan KPI.', 'info'],
            tanpa_pemateri: ['Sesi tanpa identitas pemateri', 'Tidak dapat dikaitkan ke nama instruktur.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { sesi: 0, minggu_unik: 0 };
            const st = UX_ST[b.sesi > 0 ? 'ok' : 'net'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${b.sesi > 0 ? NUM(b.minggu_unik) + ' mgg' : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.sesi)} sesi</div>
            </div></div>`;
        }).join('');

        const stripMinggu = `<div class="d-flex flex-wrap gap-1 mt-3 pt-3 border-top">${mingguPeta.map(m => `<div title="Minggu ${m.minggu}: ${m.sesi} sesi" style="width:20px;height:20px;border-radius:4px;background:${m.terisi ? '#16a34a' : '#e2e8f0'};color:${m.terisi ? '#fff' : '#64748b'};font-size:.62rem;display:flex;align-items:center;justify-content:center;font-weight:600;">${m.minggu}</div>`).join('')}</div>`;

        const pemateriHtml = perPemateri.map((p, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${esc(p.nama)}</span>
            <div><b>${NUM(p.sesi)} sesi</b> <span class="text-muted">(${PCF(p.persen)})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada pemateri tercatat.</div>';

        const tindakanItems = mingguPeta.filter(m => !m.terisi).slice(0, 5).map(m => ({
            judul: `Minggu ke-${NUM(m.minggu)} (${tahun})`,
            ket: 'Belum ada sesi Sharing Knowledge tercatat pada minggu ini.',
            kanan: uxPill('Kosong', 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Konsistensi Mingguan Knowledge Sharing (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(terisi)}</b> dari <b>${NUM(totalMinggu)}</b> minggu terisi · Total <b>${NUM(totalSesi)}</b> sesi dari <b>${NUM(perPemateri.length)}</b> pemateri (target ${NUM(target)} minggu).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
            ${stripMinggu}
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kontribusi Seluruh Pemateri</div><div class="ux-sub">Daftar kontributor sesi Sharing Knowledge tahun ${tahun}.</div><div style="max-height:240px;overflow:auto;">${pemateriHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('Minggu kosong tanpa sesi', 'Contoh minggu yang belum terisi untuk dijadwalkan rutin.', tindakanItems, 'Seluruh minggu dalam setahun sudah memiliki sesi.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { sesi: 0, minggu_unik: 0 };
            return [nm, NUM(b.sesi), NUM(b.minggu_unik)];
        });
        const barisPemateri = perPemateri.map(p => [p.nama, NUM(p.sesi), PCF(p.persen)]);
        const barisSesi = daftarSesi.map(s => ['#' + s.id, TGLF(s.tanggal), 'Minggu ' + s.minggu_ke, s.pemateri]);

        const views = [
            gmView('sesi', 'Semua Sesi', c, 'Daftar Lengkap Sesi Sharing Knowledge', ['ID', 'Tanggal', 'Minggu Ke', 'Pemateri'], [], barisSesi,
                ['Menampilkan seluruh ' + NUM(totalSesi) + ' sesi Sharing Knowledge tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Aktivitas Sharing Knowledge Tiap Bulan', ['Bulan', 'Jumlah Sesi', 'Minggu Unik'], [1, 2], barisBulan,
                ['Menampilkan jumlah sesi serta banyaknya minggu unik tiap bulan.']),
            gmView('pemateri', 'Per Pemateri', NT, 'Kontribusi Sesi Menurut Pemateri', ['Pemateri', 'Jumlah Sesi', 'Porsi'], [1, 2], barisPemateri,
                ['Menampilkan seluruh pemateri Sharing Knowledge tanpa pemotongan.']),
            viewMetode(c, {
                sumber: 'Aktivitas Instruktur dengan jenis Sharing Knowledge.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(totalSesi) + ' sesi di ' + NUM(terisi) + ' minggu unik.',
                keluar: 'Aktivitas jenis lain tidak dihitung.',
                kelompok: 'Per minggu, per bulan, dan per pemateri.',
                rumus: 'Capaian = jumlah minggu unik yang memiliki minimal 1 sesi Sharing Knowledge.',
                hasil: NUM(terisi) + ' minggu (target ' + NUM(target) + ' minggu)'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisEduKontribusiPelatihan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const targetKelas = Number(d.target_kelas) || 357;
        const progress = Number(d.progress) || 0;
        const internal = Number(d.internal) || 0;
        const freelance = Number(d.freelance) || 0;
        const totalKelas = Number(d.total_kelas) || 0;
        const sisa = Number(d.sisa_target) || 0;
        const perBulan = d.per_bulan || [];
        const perInstruktur = d.per_instruktur || [];
        const daftarKelas = d.daftar_kelas || [];
        const c = tone(skorOf(progress, 100));

        const LBLK = {
            kelas_internal: ['Kelas internal: per bulan dibanding total', 'num'],
            kelas_freelance: ['Kelas freelance (OL): per bulan dibanding total', 'num'],
            persen: ['Persentase terhadap target ' + targetKelas + ' kelas: hitung ulang', 'pc']
        };
        const LBLC = {
            kelas_freelance: ['Kelas dengan instruktur/asisten berkode OL (Freelance)', 'Tidak dihitung sebagai kelas internal.', 'info'],
            instruktur_non_peserta: ['Kelas internal dengan instruktur di luar daftar peserta KPI', 'Tetap dihitung pada total kelas internal.', 'info'],
            sisa_target_kelas: ['Kekurangan kelas internal menuju target ' + targetKelas, sisa > 0 ? 'Perlu penambahan kelas internal.' : 'Target tercapai.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const targetBln = targetKelas / 12;

        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { internal: 0, freelance: 0 };
            const tipe = b.internal === 0 ? 'net' : (b.internal >= targetBln ? 'ok' : 'warn');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${b.internal > 0 ? NUM(b.internal) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.freelance)} OL</div>
            </div></div>`;
        }).join('');

        const insHtml = perInstruktur.map((x, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(x.nama)}</span> <span class="text-muted">(${esc(x.kode || '-')})</span></div>
            <div class="text-end"><b>${NUM(x.jumlah)} kelas</b> <span class="text-muted">(${PCF(x.persen)})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data instruktur peserta.</div>';

        const bulanRendah = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { internal: 0, freelance: 0 };
            return { nama: nm, internal: Number(b.internal) || 0, freelance: Number(b.freelance) || 0 };
        }).filter(x => x.internal > 0 && x.internal < targetBln).sort((x, y) => x.internal - y.internal).slice(0, 5).map(x => ({
            judul: `Bulan ${esc(x.nama)} (${NUM(x.internal)} kelas internal)`,
            ket: `Di bawah patokan rata-rata ${f1(targetBln)} kelas/bulan · Kelas freelance (OL): ${NUM(x.freelance)}`,
            kanan: uxPill('Kurang ' + NUM(Math.ceil(targetBln - x.internal)), 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kontribusi Kelas Internal per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(internal)}</b> kelas internal (target${NUM(targetKelas)}, sisa ${NUM(sisa)}) · <b>${NUM(freelance)}</b> kelas freelance/OL tidak dihitung · Patokan rata-rata <b>${f1(targetBln)}</b> kelas/bulan.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kontribusi Seluruh Instruktur Peserta</div><div class="ux-sub">Jumlah kelas internal yang diampu tiap instruktur.</div><div style="max-height:260px;overflow:auto;">${insHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('Bulan dengan kelas internal di bawah patokan', 'Bulan aktif yang capaiannya di bawah rata-rata ' + f1(targetBln) + ' kelas/bulan.', bulanRendah, 'Seluruh bulan aktif sudah memenuhi patokan rata-rata bulanan.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { internal: 0, freelance: 0 };
            const tot = b.internal + b.freelance;
            return [nm, NUM(b.internal), NUM(b.freelance), NUM(tot), tot > 0 ? PCF((b.internal / tot) * 100) : '-'];
        });
        const barisIns = perInstruktur.map(x => [x.kode || '-', x.nama, NUM(x.jumlah), PCF(x.persen)]);
        const barisKelas = daftarKelas.map(k => ['#' + k.id, TGLF(k.tanggal), k.instruktur_nama, k.instruktur2, k.asisten, { h: uxPill(k.kategori, k.kategori === 'Internal' ? 'ok' : 'net') }]);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Kelas Internal vs Freelance Tiap Bulan', ['Bulan', 'Internal', 'Freelance (OL)', 'Total', '% Internal'], [1, 2, 3, 4], barisBulan,
                ['Membandingkan volume kelas instruktur internal dan freelance tiap bulan.']),
            gmView('instruktur', 'Per Instruktur', c, 'Kontribusi Seluruh Instruktur Peserta', ['Kode', 'Nama Instruktur', 'Jumlah Kelas', 'Porsi dari Internal'], [2, 3], barisIns,
                ['Menampilkan seluruh instruktur peserta beserta jumlah kelas internal yang diampu.']),
            gmView('kelas', 'Semua Kelas (RKM)', NT, 'Daftar Lengkap Kelas Tahun ' + tahun, ['ID RKM', 'Tanggal Awal', 'Instruktur Utama', 'Instruktur 2', 'Asisten', 'Kategori'], [], barisKelas,
                ['Menampilkan seluruh ' + NUM(totalKelas) + ' kelas tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data kelas (RKM) dan daftar peserta KPI.',
                periode: 'Kelas yang beririsan dengan tahun ' + tahun + '.',
                masuk: NUM(internal) + ' kelas internal (bukan kode OL pada instruktur 1, 2, maupun asisten).',
                keluar: NUM(freelance) + ' kelas freelance (OL) tidak dihitung.',
                kelompok: 'Per bulan, per instruktur peserta, dan daftar kelas.',
                rumus: 'Capaian = Total Kelas Internal ÷ ' + targetKelas + ' × 100%.',
                hasil: NUM(internal) + ' ÷ ' + targetKelas + ' × 100% = ' + PCF(progress)
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisEduEvaluasiInstruktur(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const jmlIns = Number(d.jumlah_instruktur) || 0;
        const hariKerja = Number(d.total_hari_kerja) || 0;
        const totalKemungkinan = Number(d.total_kemungkinan) || 0;
        const totalAktif = Number(d.total_aktif) || 0;
        const perBulan = d.per_bulan || [];
        const perInstruktur = d.per_instruktur || [];
        const daftarHari = d.daftar_hari || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            hari_kerja: ['Hari kerja efektif: per bulan dibanding total', 'num'],
            total_aktif: ['Total kehadiran aktivitas: per bulan dibanding total', 'num'],
            persen: ['Persentase keaktifan: hitung ulang', 'pc']
        };
        const LBLC = {
            hari_tanpa_aktivitas: ['Hari kerja tanpa satu pun instruktur mengisi aktivitas', 'Menurunkan capaian keaktifan harian.', 'masalah'],
            instruktur_belum_aktif: ['Instruktur aktif belum mengisi aktivitas sama sekali', 'Perlu pendampingan pengisian aktivitas.', 'masalah'],
            libur_dilewati: ['Hari libur nasional yang dikecualikan', 'Sesuai aturan hari libur.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.hari_kerja) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 hr</div></div></div>`;
            }
            const pp = Number(b.persen) || 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.rata_aktif)}/${NUM(jmlIns)} org</div>
            </div></div>`;
        }).join('');

        const insHtml = perInstruktur.map((r, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(r.nama)}</span> <span class="text-muted">(${NUM(r.hari_aktif)}/${NUM(r.hari_kerja)} hr)</span></div>
            <div class="text-end">${uxPill(PCF(r.persen), Number(r.persen) >= target ? 'ok' : (Number(r.persen) >= target * 0.8 ? 'warn' : 'bad'))}</div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data instruktur.</div>';

        const tindakanItems = perInstruktur.slice().filter(r => Number(r.persen) < target).sort((x, y) => Number(x.persen) - Number(y.persen)).slice(0, 5).map(r => ({
            judul: esc(r.nama),
            ket: `${esc(r.jabatan)} · Aktif ${NUM(r.hari_aktif)} dari ${NUM(r.hari_kerja)} hari kerja (${NUM(r.total_aktivitas)} catatan)`,
            kanan: uxPill(PCF(r.persen), Number(r.persen) < target * 0.7 ? 'bad' : 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Keaktifan Harian Instruktur per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(jmlIns)}</b> instruktur aktif · <b>${NUM(hariKerja)}</b> hari kerja efektif · <b>${NUM(totalAktif)}</b> dari <b>${NUM(totalKemungkinan)}</b> slot terisi (rata-rata ${hariKerja > 0 ? (totalAktif / hariKerja).toFixed(1) : '0'} instruktur/hari).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Keaktifan Seluruh Instruktur</div><div class="ux-sub">Persentase hari kerja yang memiliki catatan aktivitas.</div><div style="max-height:260px;overflow:auto;">${insHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('5 Instruktur dengan keaktifan terendah', 'Instruktur yang pengisian aktivitasnya masih di bawah target ' + PCF(target) + '.', tindakanItems, 'Seluruh instruktur sudah memenuhi target keaktifan.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisIns = perInstruktur.map(r => [r.nama, r.jabatan, NUM(r.hari_aktif) + ' / ' + NUM(r.hari_kerja), NUM(r.total_aktivitas), { h: uxPill(PCF(r.persen), Number(r.persen) >= target ? 'ok' : (Number(r.persen) >= target * 0.8 ? 'warn' : 'bad')) }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(b.hari_kerja), NUM(b.total_aktif), NUM(b.rata_aktif), PCF(b.persen)];
        });
        const barisHari = daftarHari.map(h => [TGLF(h.tanggal), NUM(h.aktif), NUM(h.tidak_aktif), PCF(h.persen)]);

        const views = [
            gmView('instruktur', 'Per Instruktur', c, 'Keaktifan Seluruh Instruktur & Education Manager', ['Nama', 'Jabatan', 'Hari Aktif', 'Total Catatan', 'Keaktifan'], [3], barisIns,
                ['Menampilkan seluruh ' + NUM(jmlIns) + ' instruktur tanpa pemotongan.']),
            gmView('bulan', 'Per Bulan', c, 'Keaktifan Instruktur Tiap Bulan', ['Bulan', 'Hari Kerja', 'Total Aktif', 'Rata-rata Aktif/Hari', '% Keaktifan'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan perkembangan rata-rata keaktifan harian setiap bulan.']),
            gmView('hari', 'Hari Kerja', NT, 'Daftar Lengkap Hari Kerja Efektif (terbaru di atas)', ['Tanggal', 'Instruktur Aktif', 'Tidak Aktif', '% Aktif'], [1, 2, 3], barisHari,
                ['Menampilkan seluruh ' + NUM(hariKerja) + ' hari kerja efektif.']),
            viewMetode(c, {
                sumber: 'Data instruktur aktif (non-OL) dan catatan aktivitas instruktur.',
                periode: 'Hari kerja Senin–Jumat tahun ' + tahun + ' (di luar hari libur nasional).',
                masuk: NUM(hariKerja) + ' hari kerja × ' + NUM(jmlIns) + ' instruktur = ' + NUM(totalKemungkinan) + ' slot.',
                keluar: 'Akhir pekan dan hari libur nasional tidak dihitung.',
                kelompok: 'Per instruktur, per bulan, dan per hari kerja.',
                rumus: 'Capaian = Total Instruktur Aktif Harian ÷ (Hari Kerja × Jumlah Instruktur) × 100%.',
                hasil: NUM(totalAktif) + ' ÷ ' + NUM(totalKemungkinan) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisEduArtikel(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const targetArt = Number(d.target_artikel) || 24;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total_artikel) || 0;
        const sisa = Number(d.sisa_target) || 0;
        const jmlPenulis = Number(d.jumlah_penulis) || 0;
        const perBulan = d.per_bulan || [];
        const perPenulis = d.per_penulis || [];
        const daftarArtikel = d.daftar_artikel || [];
        const c = tone(skorOf(progress, 100));

        const LBLK = {
            total_artikel: ['Total artikel: per bulan dibanding total', 'num'],
            total_penulis: ['Total artikel: per penulis dibanding total', 'num'],
            persen: ['Persentase terhadap target ' + targetArt + ' artikel: hitung ulang', 'pc']
        };
        const LBLC = {
            bulan_tanpa_artikel: ['Bulan tanpa publikasi artikel Education', 'Menunjukkan jeda produksi artikel.', 'info'],
            tanpa_tanggal: ['Artikel tanpa tanggal valid', 'Dilewati dari perhitungan tahunan.', 'masalah'],
            sisa_target_artikel: ['Kekurangan artikel menuju target ' + targetArt, sisa > 0 ? 'Perlu tambahan artikel tahun ini.' : 'Target tercapai.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const targetBln = targetArt / 12;

        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { jumlah: 0 };
            const tipe = b.jumlah === 0 ? 'net' : (b.jumlah >= targetBln ? 'ok' : 'warn');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${b.jumlah > 0 ? NUM(b.jumlah) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${b.jumlah > 0 ? 'artikel' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const penulisHtml = perPenulis.map((p, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${esc(p.nama)}</span>
            <div><b>${NUM(p.jumlah)} artikel</b> <span class="text-muted">(${PCF(p.persen)})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada penulis tercatat.</div>';

        const tindakanItems = BULAN.map((nm, i) => ({ nama: nm, j: Number((bm[bulanKey(tahun, i + 1)] || {}).jumlah) || 0 }))
            .filter(x => x.j === 0).slice(0, 5).map(x => ({
                judul: `Bulan ${esc(x.nama)} ${tahun}`,
                ket: `Belum ada artikel terbit (patokan rata-rata ${f1(targetBln)} artikel/bulan).`,
                kanan: uxPill('0 artikel', 'warn')
            }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Publikasi Artikel Divisi Education per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(total)}</b> dari <b>${NUM(targetArt)}</b> artikel terbit (sisa ${NUM(sisa)}) · <b>${NUM(jmlPenulis)}</b> penulis aktif (rata-rata ${jmlPenulis > 0 ? (total / jmlPenulis).toFixed(1) : '0'} artikel/penulis).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kontribusi Seluruh Penulis</div><div class="ux-sub">Daftar penulis divisi Education tahun ${tahun}.</div><div style="max-height:240px;overflow:auto;">${penulisHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('Bulan kosong tanpa publikasi artikel', 'Patokan rata-rata ' + f1(targetBln) + ' artikel per bulan agar target tercapai.', tindakanItems, 'Seluruh 12 bulan memiliki publikasi artikel.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)] || { jumlah: 0, persen_target: 0 };
            return [nm, NUM(b.jumlah), PCF(b.persen_target)];
        });
        const barisPenulis = perPenulis.map(p => [p.nama, NUM(p.jumlah), PCF(p.persen)]);
        const barisArtikel = daftarArtikel.map((r, i) => [NUM(i + 1), TGLF(r.tanggal), r.penulis, r.judul]);

        const views = [
            gmView('artikel', 'Semua Artikel', c, 'Daftar Lengkap Artikel Divisi Education', ['No', 'Tanggal', 'Penulis', 'Judul'], [0], barisArtikel,
                ['Menampilkan seluruh ' + NUM(total) + ' artikel divisi Education tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Publikasi Artikel Tiap Bulan', ['Bulan', 'Jumlah Artikel', '% dari Target ' + targetArt], [1, 2], barisBulan,
                ['Menampilkan jumlah artikel terbit setiap bulan.']),
            gmView('penulis', 'Per Penulis', NT, 'Kontribusi Artikel Menurut Penulis', ['Penulis', 'Jumlah Artikel', 'Porsi'], [1, 2], barisPenulis,
                ['Menampilkan seluruh penulis divisi Education.']),
            viewMetode(c, {
                sumber: 'Data artikel WebsiteInix yang dicocokkan dengan penulis divisi Education.',
                periode: 'Artikel dengan tanggal di tahun ' + tahun + '.',
                masuk: NUM(total) + ' artikel valid divisi Education.',
                keluar: 'Artikel dari penulis di luar divisi Education atau tanpa tanggal valid.',
                kelompok: 'Per bulan, per penulis, dan daftar artikel.',
                rumus: 'Capaian = Total Artikel ÷ ' + targetArt + ' × 100%.',
                hasil: NUM(total) + ' ÷ ' + targetArt + ' × 100% = ' + PCF(progress)
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: INSTRUKTUR
    // ======================================================================

    function analisisInsKinerja(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const hk = Number(d.hari_kerja_periode) || 0;
        const kh = d.komposisi_hari || {};
        const perInstruktur = d.per_instruktur || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            jumlah_instruktur: ['Jumlah instruktur: daftar dibanding total', 'num'],
            jam_bulan: ['Total jam aktif rata-rata: tabel bulanan dibanding total', 'num'],
            persen_ulang: ['Persentase utilisasi: hitung ulang dari target jam', 'pc']
        };
        const LBLC = {
            instruktur_dibawah_target: ['Instruktur dengan utilisasi di bawah target', 'Menarik turun rata-rata utilisasi tim.', 'info'],
            hari_tanpa_catatan: ['Rata-rata hari kerja tanpa catatan RKM maupun aktivitas', 'Hari kosong ini menurunkan persentase jam aktif.', Number(kh.kosong) > 0 ? 'masalah' : 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.jam_aktif) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 jam</div></div></div>`;
            }
            const st = UX_ST.ok;
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${NUM(b.jam_aktif)} jm</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.hari_setara)} hr</div>
            </div></div>`;
        }).join('');

        const insHtml = perInstruktur.map((r, idx) => {
            const p = Number(r.persentase) || 0;
            const tipe = p >= target ? 'ok' : (p >= target * 0.8 ? 'warn' : 'bad');
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div>
                    <div class="fw-semibold text-dark">${esc(r.nama)} <span class="text-muted fw-normal">(${esc(r.kode)})</span></div>
                    <div class="text-muted" style="font-size:.75rem;">Target ${NUM(r.target_jam)} jam · RKM ${NUM(r.hari_rkm)} hr · Non-RKM ${NUM(r.hari_non_rkm)} hr · Cuti ${NUM(r.hari_cuti)} hr · Kosong ${NUM(r.hari_kosong)} hr</div>
                </div>
                <div class="text-end flex-shrink-0">${uxPill(PCF(p), tipe)}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data instruktur.</div>';

        const tindakanItems = perInstruktur.filter(r => Number(r.persentase) < target || Number(r.hari_kosong) > 0)
            .slice().sort((x, y) => Number(x.persentase) - Number(y.persentase))
            .slice(0, 5)
            .map(r => ({
                judul: `${esc(r.nama)} (${esc(r.kode)})`,
                ket: `Jam aktif ${NUM(r.jam_aktif)} dari target ${NUM(r.target_jam)} jam · <b>${NUM(r.hari_kosong)} hari kerja</b> tanpa catatan RKM/aktivitas`,
                kanan: uxPill(PCF(r.persentase), Number(r.persentase) < target * 0.8 ? 'bad' : 'warn')
            }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Utilisasi Jam Kerja & Komposisi Hari Instruktur (${tahun})</div>
                    <div class="ux-sub mb-0">Rata-rata <b>${NUM(d.jam_aktif_rata)}</b> dari <b>${NUM(d.target_jam)}</b> jam (rata-rata ${NUM(hk)} hari kerja × ${NUM(d.jam_kerja_per_hari)} jm/hr, dihitung sejak tanggal masuk) · Komposisi rata-rata: <b>${NUM(kh.rkm)} hr</b> RKM, <b>${NUM(kh.non_rkm)} hr</b> Non-RKM, <b>${NUM(kh.cuti)} hr</b> Cuti, <b class="${Number(kh.kosong) > 0 ? 'text-danger' : ''}">${NUM(kh.kosong)} hr</b> Tanpa Catatan.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Rincian Utilisasi Seluruh Instruktur</div><div class="ux-sub">Diurutkan dari persentase utilisasi terendah.</div><div style="max-height:260px;overflow:auto;">${insHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('5 Instruktur yang perlu melengkapi catatan', 'Instruktur dengan utilisasi terendah atau hari kerja kosong.', tindakanItems, 'Seluruh instruktur sudah memenuhi target utilisasi tanpa hari kosong.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisIns = perInstruktur.map(r => [
            r.nama, r.kode, NUM(r.hari_rkm), NUM(r.hari_non_rkm), NUM(r.hari_cuti), NUM(r.hari_kosong), NUM(r.target_jam) + ' jam',
            NUM(r.jam_aktif) + ' jam', { h: uxPill(PCF(r.persentase), Number(r.persentase) >= target ? 'ok' : (Number(r.persentase) >= target * 0.8 ? 'warn' : 'bad')) }
        ]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-'];
            return [nm, NUM(b.jam_aktif) + ' jam', NUM(b.hari_setara) + ' hari', PCF(b.kontribusi_target)];
        });

        const views = [
            gmView('instruktur', 'Per Instruktur', c, 'Rincian Utilisasi Jam Kerja per Instruktur (terendah di atas)', ['Nama', 'Kode', 'Hari RKM', 'Non-RKM', 'Cuti', 'Kosong', 'Target Jam', 'Jam Aktif', 'Utilisasi'], [2, 3, 4, 5, 6, 7], barisIns,
                ['Menampilkan target jam, pembagian hari aktif, cuti, dan hari kosong per instruktur.']),
            gmView('bulan', 'Per Bulan', c, 'Jam Aktif Tiap Bulan', ['Bulan', 'Jam Aktif', 'Setara Hari', 'Kontribusi ke Target'], [1, 2, 3], barisBulan,
                ['Menampilkan akumulasi jam aktif per bulan.']),
            viewMetode(c, {
                sumber: 'Data RKM, ActivityInstruktur (non-RKM), pengajuan cuti, hari libur nasional, dan tanggal masuk karyawan.',
                periode: '1 Januari ' + tahun + ' atau tanggal masuk (mana yang lebih akhir) sampai hari ini / akhir tahun.',
                masuk: NUM(d.jumlah_instruktur) + ' instruktur. Setiap hari aktif bernilai ' + NUM(d.jam_kerja_per_hari) + ' jam.',
                keluar: 'Hari sebelum tanggal masuk dan hari cuti.',
                kelompok: 'Per instruktur, per bulan, dan komposisi sumber hari aktif.',
                rumus: 'Utilisasi = Rata-rata Jam Aktif ÷ Rata-rata Target Jam × 100% (maks 100%).',
                hasil: NUM(d.jam_aktif_rata) + ' ÷ ' + NUM(d.target_jam) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisInsKepuasan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total_responden) || 0;
        const puas = Number(d.puas) || 0;
        const belum = Number(d.belum_puas) || 0;
        const perInstruktur = d.per_instruktur || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_bulan: ['Total responden: tabel bulanan dibanding total', 'num'],
            total_sebaran: ['Total responden: sebaran skor dibanding total', 'num'],
            persen_ulang: ['Persentase skor: hitung ulang dari rata-rata skala 4', 'pc']
        };
        const LBLC = {
            dilewati_kosong: ['Feedback dengan seluruh nilai indikator 0 / kosong', 'Dilewati agar tidak merusak rata-rata.', 'info'],
            belum_puas: ['Responden dengan skor rata-rata < 3,5', 'Menarik turun skor rata-rata pengajaran.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const indCards = (d.indikator || []).map(r => {
            const rata = Number(r.rata) || 0;
            const tipe = rata >= 3.5 ? 'ok' : (rata >= 3.0 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-6 col-md-3"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <span class="fw-bold small" title="${esc(r.kode)}">${esc(r.kode)} · ${esc(r.nama || r.kode)}</span>
                    <span class="small fw-semibold flex-shrink-0" style="color:${st.text};">${PCF(r.pct_puas)}</span>
                </div>
                <div class="fs-4 fw-bold" style="color:${st.text};">${NUM(r.rata)} <span class="small fw-normal text-muted">/ 4</span></div>
                <div class="text-muted" style="font-size:.72rem;">${NUM(r.terisi)} penilaian</div>
            </div></div>`;
        }).join('') || '<div class="col-12 small text-muted">Belum ada data indikator.</div>';

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.responden) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 resp</div></div></div>`;
            }
            const pct = Number(b.persen) || 0;
            const tipe = pct >= target ? 'ok' : (pct >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pct)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.rata_skor)}/4 · ${NUM(b.responden)} resp</div>
            </div></div>`;
        }).join('');

        const tindakanItems = (d.daftar_responden || []).filter(r => !r.puas).slice(0, 5).map(r => ({
            judul: `Responden #${NUM(r.no)} · Isi ${TGLF(r.tanggal)}${r.tanggal_awal ? ' (Kelas ' + TGLF(r.tanggal_awal) + (r.tanggal_akhir ? ' s.d. ' + TGLF(r.tanggal_akhir) : '') + ')' : ''}`,
            ket: `F1:${r.f1 != null ? f1(r.f1) : '-'} · F2:${r.f2 != null ? f1(r.f2) : '-'} · F3:${r.f3 != null ? f1(r.f3) : '-'} · F4:${r.f4 != null ? f1(r.f4) : '-'} · F5:${r.f5 != null ? f1(r.f5) : '-'} · P1:${r.p1 != null ? f1(r.p1) : '-'}`,
            kanan: uxPill('Skor ' + f1(r.rata_rata) + '/4', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Rincian 8 Indikator Pengajaran (I1 – I8)</div>
                    <div class="ux-sub mb-0">Rata-rata <b>${NUM(d.rata_skor)} / 4</b> dari <b>${NUM(total)}</b> responden · <b>${NUM(puas)}</b> puas (≥ 3,5) · <b>${NUM(belum)}</b> belum puas (< 3,5).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2 mb-3">${indCards}</div>
            <div class="small fw-semibold text-muted mb-2">Kepuasan Pengajaran per Bulan (${tahun})</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Penilaian belum puas dengan skor terendah', 'Responden dengan rata-rata skor pengajaran di bawah 3,5 untuk bahan evaluasi.', tindakanItems, 'Seluruh responden memberi skor pengajaran ≥ 3,5.')}`;

        const barisInd = (d.indikator || []).map(r => [r.kode + ' · ' + (r.nama || r.kode), NUM(r.terisi), NUM(r.rata) + ' / 4', PCF(r.pct_puas)]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.responden), NUM(b.puas), NUM(b.belum_puas), NUM(b.rata_skor) + ' / 4', PCF(b.persen)];
        });
        const barisResp = (d.daftar_responden || []).map(r => [
            TGLF(r.tanggal), TGLF(r.tanggal_akhir), r.nama_materi || '-', r.perusahaan || '-', r.instruktur || '-', r.peran,
            NUM(r.jumlah_peserta), f1(r.skor) + ' / 4', PCF(r.persen),
            { h: uxPill(r.puas ? 'Puas' : 'Belum puas', r.puas ? 'ok' : 'bad') }
        ]);

        const barisRekap = perInstruktur.map(x => {
            const list = x.feedback || [];
            const jmlPuas = list.filter(f => Number(f.skor) >= 3.5).length;
            const kelas = new Set(list.map(f => f.id_rkm)).size;
            return [
                x.nama, x.kode, NUM(kelas), NUM(x.jumlah_feedback), NUM(jmlPuas), NUM(list.length - jmlPuas), f1(x.rata_skor) + ' / 4', PCF(x.persen),
                { h: uxPill(Number(x.persen) >= target ? 'Sesuai target' : 'Di bawah target', Number(x.persen) >= target ? 'ok' : 'bad') }
            ];
        });

        const KODE_IND = ['I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8'];
        const barisFeedback = perInstruktur.flatMap(x => (x.feedback_gabungan || []).map(f => [
            x.nama, x.kode, TGLF(f.tanggal_awal), TGLF(f.tanggal_akhir), f.nama_materi || '-', f.perusahaan || '-', f.peran, NUM(f.jumlah_peserta), f.email || '-',
            ...KODE_IND.map(k => {
                const v = (f.nilai || {})[k];
                return v === null || v === undefined || v === '' ? '-' : NUM(v);
            }),
            f1(f.skor),
            { h: uxPill(Number(f.skor) >= 3.5 ? 'Puas' : 'Belum puas', Number(f.skor) >= 3.5 ? 'ok' : 'bad') },
            f.pengalaman || '-', f.saran || '-'
        ]));

        const viewsInstruktur = d.untuk_person ? [] : [
            gmView('rekap_instruktur', 'Rekap per Instruktur', c, 'Rekap Feedback per Instruktur Tahun ' + tahun, ['Instruktur', 'Kode', 'Kelas', 'Feedback', 'Puas', 'Belum Puas', 'Rata-rata', 'Capaian', 'Status'], [2, 3, 4, 5, 6, 7], barisRekap,
                ['Menampilkan hasil feedback tiap instruktur utama.', 'Membandingkan capaian antar instruktur.']),
            gmView('feedback_instruktur', 'Feedback Lengkap per Instruktur', c, 'Data Feedback Lengkap per Instruktur Tahun ' + tahun, ['Instruktur', 'Kode', 'Tanggal Awal', 'Tanggal Akhir', 'Materi', 'Perusahaan', 'Peran', 'Peserta', 'Email', ...KODE_IND, 'Skor', 'Status', 'Pengalaman', 'Saran'], [7, 9, 10, 11, 12, 13, 14, 15, 16, 17], barisFeedback,
                ['Menampilkan setiap feedback beserta nilai I1 sampai I8, pengalaman, dan saran peserta.', 'Ketik nama atau kode instruktur di kotak pencarian untuk melihat feedback satu orang.', 'Pengalaman dan saran adalah masukan peserta untuk pelatihan secara umum, bukan khusus untuk instruktur.'])
        ];

        const views = [
            ...viewsInstruktur,
            gmView('indikator', 'Per Indikator (I1–I8)', c, 'Skor Rata-rata 8 Indikator Pengajaran', ['Indikator', 'Jumlah Penilaian', 'Rata-rata Skor', '% Puas (≥ 3,5)'], [1, 2, 3], barisInd,
                ['Membandingkan nilai pada masing-masing indikator I1 sampai I8.']),
            gmView('bulan', 'Per Bulan', c, 'Kepuasan Peserta Tiap Bulan', ['Bulan', 'Responden', 'Puas', 'Belum Puas', 'Rata-rata Skor', 'Capaian (%)'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan perkembangan kepuasan peserta tiap bulan berdasarkan tanggal awal kelas.']),
            gmView('responden', 'Feedback per Kelas', c, 'Penilaian Gabungan per Kelas (skor terendah di atas)', ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Perusahaan', 'Instruktur', 'Peran', 'Peserta', 'Skor', 'Persen', 'Status'], [6, 7, 8], barisResp,
                ['Feedback dengan tanggal awal, tanggal selesai, materi, instruktur, dan perusahaan yang sama digabung menjadi satu baris.']),
            viewMetode(c, {
                sumber: 'Data feedback peserta (I1–I8, I1b–I8b, I1as–I8as) dan RKM.',
                periode: 'Kelas dengan tanggal awal di tahun ' + tahun + '.',
                masuk: NUM(total) + ' responden. Feedback ganda (RKM dan registrasi sama) dihitung satu kali.',
                keluar: d.untuk_person ? 'Penilaian yang seluruh indikatornya kosong atau 0.' : 'Penilaian kosong atau 0. Nilai asisten tampil di tabel instruktur, tetapi tidak masuk angka departemen.',
                kelompok: 'Per instruktur, per indikator, per bulan, dan per responden.',
                rumus: 'Capaian = (Rata-rata Skor Responden ÷ 4) × 100%.',
                hasil: NUM(d.rata_skor) + ' ÷ 4 × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisInsUpselling(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total_kelas) || 0;
        const sudah = Number(d.sudah_rekomendasi) || 0;
        const belum = Number(d.belum_rekomendasi) || 0;
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_bulan: ['Total kelas selesai: tabel bulanan dibanding total', 'num'],
            rekom_bulan: ['Kelas terekomendasi: tabel bulanan dibanding total', 'num'],
            persen_ulang: ['Persentase rekomendasi: hitung ulang dari total kelas', 'pc']
        };
        const LBLC = {
            belum_rekomendasi: ['Kelas selesai tanpa catatan rekomendasi lanjutan', 'Langsung menurunkan persentase capaian upselling.', belum > 0 ? 'masalah' : 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 kelas</div></div></div>`;
            }
            const pct = Number(b.persen) || 0;
            const tipe = pct >= target ? 'ok' : (pct >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pct)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.ada)}/${NUM(b.total)} terisi</div>
            </div></div>`;
        }).join('');

        const daftar = d.daftar_kelas || [];
        const tindakanItems = daftar.filter(r => !r.ada_rekomendasi).slice(0, 5).map(r => ({
            judul: `RKM #${esc(r.id_rkm)} · Instruktur: ${esc(r.instruktur_key)}`,
            ket: `Periode kelas ${TGLF(r.tanggal_awal)} s.d. ${TGLF(r.tanggal_akhir)} — belum ada rekomendasi lanjutan`,
            kanan: uxPill('Belum diisi', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Pengisian Rekomendasi Lanjutan Materi per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(sudah)}</b> kelas sudah diisi rekomendasi · <b>${NUM(belum)}</b> kelas belum diisi (dari ${NUM(total)} kelas selesai).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Kelas selesai yang belum diisi rekomendasi', 'Mengisi 1 kelas menaikkan capaian sebesar ' + (total > 0 ? PCF(100 / total) : '-') + '.', tindakanItems, 'Seluruh kelas selesai sudah dilengkapi rekomendasi lanjutan.')}`;

        const namaMateri = (r) => (r.nama_materi && r.nama_materi !== '-') ? r.nama_materi : 'RKM #' + r.id_rkm;

        const barisBelum = daftar.filter(r => !r.ada_rekomendasi).map(r => [namaMateri(r), r.instruktur_key, TGLF(r.tanggal_awal), TGLF(r.tanggal_akhir), { h: uxPill('Belum Diisi', 'bad') }]);
        const barisSemua = daftar.map(r => [namaMateri(r), r.instruktur_key, TGLF(r.tanggal_awal), TGLF(r.tanggal_akhir), NUM(r.jumlah_rekomendasi), { h: uxPill(r.ada_rekomendasi ? 'Sudah Ada' : 'Belum Diisi', r.ada_rekomendasi ? 'ok' : 'bad') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.ada), NUM(b.belum), PCF(b.persen)];
        });

        const views = [
            gmView('belum', 'Belum Ada Rekomendasi', belum > 0 ? tone(0) : tone(100), 'Kelas Selesai yang Belum Diisi Rekomendasi Lanjutan', ['Materi', 'Kode Instruktur', 'Tanggal Awal', 'Tanggal Akhir', 'Status'], [], barisBelum,
                ['Menampilkan seluruh kelas selesai yang belum memiliki catatan rekomendasi lanjutan.']),
            gmView('semua', 'Semua Kelas Selesai', c, 'Seluruh Kelas Selesai Tahun ' + tahun, ['Materi', 'Kode Instruktur', 'Tanggal Awal', 'Tanggal Akhir', 'Jml Rekomendasi', 'Status'], [4], barisSemua,
                ['Menampilkan seluruh ' + NUM(total) + ' kelas aktif non-tentatif yang sudah selesai.']),
            gmView('bulan', 'Per Bulan', c, 'Pengisian Rekomendasi Tiap Bulan', ['Bulan', 'Kelas Selesai', 'Sudah Ada', 'Belum Ada', '% Terisi'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan rasio pengisian rekomendasi tiap bulan.']),
            viewMetode(c, {
                sumber: 'Data kelas aktif (non-tentatif, sudah melewati tanggal akhir) dan RekomendasiLanjutan.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' kelas selesai (' + NUM(sudah) + ' sudah ada rekomendasi, ' + NUM(belum) + ' belum).',
                keluar: 'Kelas tentatif, non-aktif, atau yang belum selesai tidak dihitung.',
                kelompok: 'Per kelas (RKM) dan per bulan.',
                rumus: 'Capaian = Kelas dengan Rekomendasi ÷ Total Kelas Selesai × 100%.',
                hasil: NUM(sudah) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisInsSertifikasi(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalPeserta = Number(d.total_peserta) || 0;
        const sudah = Number(d.sudah_bersertifikat) || 0;
        const belum = Number(d.belum_bersertifikat) || 0;
        const c = tone(d.untuk_person ? skorOf(progress, target) : skorOf(sudah, totalPeserta));

        const LBLK = {
            total_peserta: ['Jumlah instruktur peserta: tabel dibanding total', 'num'],
            total_sertifikat: ['Total sertifikat aktif: daftar dibanding total', 'num']
        };
        const LBLC = {
            belum_bersertifikat: ['Instruktur belum memiliki sertifikasi aktif di tahun ini', 'Perlu segera dijadwalkan ujian sertifikasi.', belum > 0 ? 'masalah' : 'info'],
            berakhir_tahun_ini: ['Sertifikasi yang masa berlakunya berakhir di tahun ' + tahun, 'Perlu direncanakan perpanjangan agar tetap aktif.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const perIns = d.per_instruktur || [];
        const insHtml = perIns.map((r, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(r.nama)}</span> <span class="text-muted">(${NUM(r.jumlah)} sertifikat aktif)</span></div>
            <div class="text-end">${uxPill(r.memenuhi ? 'Sudah punya' : 'Belum punya', r.memenuhi ? 'ok' : 'bad')}</div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data instruktur peserta.</div>';

        let tindakanItems = perIns.filter(r => !r.memenuhi).slice(0, 5).map(r => ({
            judul: esc(r.nama),
            ket: `Belum memiliki sertifikasi aktif di tahun ${tahun}.`,
            kanan: uxPill('Belum punya', 'bad')
        }));
        let judulTindakan = 'Instruktur yang belum bersertifikat';
        let ketTindakan = 'Prioritas penjadwalan ujian sertifikasi kompetensi internal.';

        if (!tindakanItems.length) {
            judulTindakan = 'Sertifikasi yang berakhir di tahun ' + tahun;
            ketTindakan = 'Perlu direncanakan perpanjangan sebelum masa berlakunya habis.';
            tindakanItems = (d.daftar_sertifikasi || []).filter(r => r.berakhir_tahun_ini).slice(0, 5).map(r => ({
                judul: `${esc(r.nama)} (Sertifikat #${esc(r.id)})`,
                ket: `Berlaku ${TGLF(r.berlaku_dari)} s.d. ${TGLF(r.berlaku_sampai)}`,
                kanan: uxPill('Berakhir ' + tahun, 'warn')
            }));
        }

        const ringkasan = `<div class="ux-box py-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div class="small text-dark">
                    <b>${NUM(sudah)}</b> dari <b>${NUM(totalPeserta)}</b> instruktur memiliki sertifikasi aktif (<b>${NUM(belum)}</b> belum punya) · Total <b>${NUM(d.total_sertifikat_aktif)}</b> sertifikat berlaku tahun ${tahun} (<b>${NUM(d.berakhir_tahun_ini)}</b> berakhir di ${tahun}, <b>${NUM(d.aktif_sepanjang_tahun)}</b> aktif melewati ${tahun}).
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Status Sertifikasi Seluruh Instruktur</div><div class="ux-sub">Peserta KPI sertifikasi kompetensi internal tahun ${tahun}.</div><div style="max-height:260px;overflow:auto;">${insHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Seluruh instruktur sudah bersertifikat dan tidak ada yang berakhir tahun ini.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisIns = perIns.map(r => [r.nama, NUM(r.jumlah), { h: uxPill(r.memenuhi ? 'Sudah Punya' : 'Belum Punya', r.memenuhi ? 'ok' : 'bad') }]);
        const barisSert = (d.daftar_sertifikasi || []).map(r => ['#' + r.id, r.nama, TGLF(r.berlaku_dari), r.berlaku_sampai === 'Tanpa batas' ? 'Tanpa batas' : TGLF(r.berlaku_sampai), { h: uxPill(r.berakhir_tahun_ini ? 'Berakhir di ' + tahun : 'Aktif > ' + tahun, r.berakhir_tahun_ini ? 'warn' : 'ok') }]);

        const views = [
            gmView('instruktur', 'Per Instruktur', c, 'Status Sertifikasi Aktif per Instruktur', ['Nama Instruktur', 'Jumlah Sertifikat Aktif', 'Status'], [1], barisIns,
                ['Menampilkan seluruh instruktur peserta KPI beserta jumlah sertifikat aktifnya.']),
            gmView('sertifikasi', 'Daftar Sertifikasi Aktif', NT, 'Seluruh Sertifikasi yang Berlaku di Tahun ' + tahun, ['ID', 'Instruktur', 'Berlaku Dari', 'Berlaku Sampai', 'Masa Berlaku'], [], barisSert,
                ['Menampilkan seluruh ' + NUM(d.total_sertifikat_aktif) + ' catatan sertifikasi yang berlaku di tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data Sertifikasi dan daftar peserta KPI.',
                periode: 'Masa berlaku sertifikasi beririsan dengan tahun ' + tahun + '.',
                masuk: NUM(d.total_sertifikat_aktif) + ' sertifikasi aktif milik ' + NUM(sudah) + ' instruktur.',
                keluar: 'Sertifikasi yang sudah kedaluwarsa sebelum ' + tahun + ' atau baru berlaku setelah ' + tahun + '.',
                kelompok: 'Per instruktur dan daftar sertifikasi aktif.',
                rumus: d.untuk_person ? 'Capaian = jumlah sertifikasi aktif (dibatasi maksimal target).' : 'Capaian = jumlah instruktur yang memiliki minimal 1 sertifikasi aktif.',
                hasil: NUM(progress) + ' (target per orang: ' + NUM(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisInsPelatihan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalPeserta = Number(d.total_peserta) || 0;
        const tercapai = Number(d.tercapai_orang) || 0;
        const sebagian = Number(d.sebagian_orang) || 0;
        const belum = Number(d.belum_orang) || 0;
        const c = tone(d.untuk_person ? skorOf(progress, target) : skorOf(tercapai, totalPeserta));

        const LBLK = {
            total_peserta: ['Jumlah instruktur peserta: tabel dibanding total', 'num'],
            total_pelatihan: ['Total pelatihan selesai: daftar dibanding total', 'num']
        };
        const LBLC = {
            belum_pelatihan: ['Instruktur belum mengikuti pelatihan eksternal sama sekali', 'Perlu dijadwalkan pelatihan eksternal tahun ini.', belum > 0 ? 'masalah' : 'info'],
            belum_capai_target: ['Instruktur yang pelatihannya masih di bawah target ' + NUM(target), 'Perlu tambahan pelatihan agar memenuhi target.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            const j = b ? Number(b.jumlah) || 0 : 0;
            const st = UX_ST[j > 0 ? 'ok' : 'net'];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${j > 0 ? NUM(j) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${j > 0 ? 'pelatihan' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const ST_PEL = { tercapai: ['Tercapai', 'ok'], sebagian: ['Sebagian', 'warn'], belum: ['Belum Ada', 'bad'] };
        const perIns = d.per_instruktur || [];
        const insHtml = perIns.map((r, idx) => {
            const st = ST_PEL[r.status] || [r.status, 'net'];
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(r.nama)}</span> <span class="text-muted">(${NUM(r.jumlah)}/${NUM(r.target)} selesai)</span></div>
                <div class="text-end">${uxPill(st[0], st[1])}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data instruktur peserta.</div>';

        const tindakanItems = perIns.filter(r => Number(r.kurang) > 0)
            .slice().sort((x, y) => Number(y.kurang) - Number(x.kurang))
            .slice(0, 5)
            .map(r => ({
                judul: esc(r.nama),
                ket: `Selesai ${NUM(r.jumlah)} dari target ${NUM(r.target)} pelatihan eksternal`,
                kanan: uxPill('Kurang ' + NUM(r.kurang), Number(r.jumlah) === 0 ? 'bad' : 'warn')
            }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Penyelesaian Pelatihan Eksternal per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(tercapai)}</b> tercapai · <b>${NUM(sebagian)}</b> sebagian · <b>${NUM(belum)}</b> belum ada (dari ${NUM(totalPeserta)} instruktur, target ≥ ${NUM(target)}/orang) · Total <b>${NUM(d.total_pelatihan)}</b> pelatihan selesai.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Pemenuhan Target Seluruh Instruktur</div><div class="ux-sub">Status pemenuhan pelatihan eksternal tahun ${tahun}.</div><div style="max-height:260px;overflow:auto;">${insHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('5 Instruktur yang masih kurang pelatihan', 'Prioritas penjadwalan pelatihan eksternal tahun ini.', tindakanItems, 'Seluruh instruktur sudah memenuhi target pelatihan eksternal.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisIns = perIns.map(r => {
            const st = ST_PEL[r.status] || [r.status, 'net'];
            return [r.nama, NUM(r.jumlah), NUM(r.target), NUM(r.kurang), { h: uxPill(st[0], st[1]) }];
        });
        const barisPel = (d.daftar_pelatihan || []).map(r => ['#' + r.id, r.nama, TGLF(r.tanggal_selesai), namaBulan(r.bulan)]);

        const views = [
            gmView('instruktur', 'Per Instruktur', c, 'Pemenuhan Target Pelatihan Eksternal per Instruktur', ['Nama Instruktur', 'Selesai', 'Target', 'Kurang', 'Status'], [1, 2, 3], barisIns,
                ['Menampilkan seluruh instruktur peserta KPI beserta kekurangan pelatihannya.']),
            gmView('pelatihan', 'Daftar Pelatihan Selesai', NT, 'Seluruh Pelatihan Eksternal Selesai Tahun ' + tahun, ['ID', 'Instruktur', 'Tanggal Selesai', 'Bulan'], [], barisPel,
                ['Menampilkan seluruh ' + NUM(d.total_pelatihan) + ' pelatihan eksternal selesai tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data Pelatihan (tanggal selesai) dan daftar peserta KPI.',
                periode: 'Tanggal selesai pelatihan tahun ' + tahun + '.',
                masuk: NUM(d.total_pelatihan) + ' pelatihan selesai dari ' + NUM(totalPeserta) + ' instruktur.',
                keluar: 'Pelatihan di luar tahun ' + tahun + ' tidak dihitung.',
                kelompok: 'Per instruktur dan per bulan selesai.',
                rumus: d.untuk_person ? 'Capaian = jumlah pelatihan selesai (dibatasi maksimal target).' : 'Capaian = jumlah instruktur dengan pelatihan selesai ≥ target.',
                hasil: NUM(progress) + ' (target per orang: ' + NUM(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: PROGRAMMER
    // ======================================================================

    function analisisProgKualitasAplikasi(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const skorKualitas = Number(d.skor_kualitas) || 0;
        const skorRasio = Number(d.skor_rasio) || 0;
        const rataSkorError = Number(d.rata_skor_error) || 0;
        const jmlReq = Number(d.jumlah_request) || 0;
        const jmlErr = Number(d.jumlah_error) || 0;
        const errTerbuka = Number(d.jumlah_error_terbuka) || 0;
        const totalTiket = Number(d.total_ticket) || 0;
        const c = tone(skorOf(progress, 100));

        const LBLK = {
            total_tiket: ['Total tiket: Request + Error selesai', 'num'],
            error_bulan: ['Jumlah tiket Error: per bulan dibanding total', 'num'],
            error_pic: ['Jumlah tiket Error: per PIC dibanding total', 'num'],
            skor_kualitas: ['Skor kualitas: 50% rasio + 50% kecepatan perbaikan', 'pc']
        };
        const LBLC = {
            error_terbuka: ['Tiket Error masih terbuka (belum selesai)', 'Belum ikut dihitung sampai tanggal selesai diisi.', errTerbuka > 0 ? 'masalah' : 'info'],
            error_lambat: ['Tiket Error dengan skor akhir < 60 (lambat)', 'Menarik turun rata-rata skor kecepatan perbaikan bug.', 'info'],
            gagal_parse: ['Tiket Error gagal dihitung karena format tanggal tidak valid', 'Dilewati saat menghitung durasi jam kerja.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.jumlah) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 bug</div></div></div>`;
            }
            const skor = Number(b.rata_skor) || 0;
            const tipe = skor >= target ? 'ok' : (skor >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(skor)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.jumlah)} bug · ${NUM(b.rata_jam)} jm</div>
            </div></div>`;
        }).join('');

        const kesRows = d.per_kesulitan || [];
        const kesHtml = kesRows.map((r, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(r.kesulitan)}</span> <span class="text-muted">(${NUM(r.jumlah)} bug · rata ${NUM(r.rata_jam)} jam kerja)</span></div>
            <div class="text-end">${uxPill(PCF(r.rata_skor), Number(r.rata_skor) >= target ? 'ok' : (Number(r.rata_skor) >= 60 ? 'warn' : 'bad'))}</div>
        </div>`).join('') || '<div class="small text-muted">Tidak ada tiket Error (Aplikasi) selesai pada tahun ini.</div>';

        const tindakanItems = (d.daftar_error || []).filter(r => Number(r.skor_akhir) < 100).slice(0, 5).map(r => ({
            judul: `Tiket #${esc(r.id)} (${esc(r.kesulitan)}) · PIC: ${esc(r.pic)}`,
            ket: `Selesai ${TGLF(r.selesai)} · Durasi <b>${NUM(r.durasi_jam)} jam kerja</b> (bobot ${r.bobot}x)`,
            kanan: uxPill('Skor ' + PCF(r.skor_akhir), Number(r.skor_akhir) < 60 ? 'bad' : 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">2 Pilar Kualitas Aplikasi & Skor Bulanan (${tahun})</div>
                    <div class="ux-sub mb-0">Skor gabungan <b>${NUM(skorKualitas)}</b> (target ${NUM(target)}) · <b>Pilar 1 (50%):</b> Rasio Request vs Bug <b>${PCF(skorRasio)}</b> (${NUM(jmlReq)} Request / ${NUM(totalTiket)} tiket) · <b>Pilar 2 (50%):</b> Kecepatan Bug <b>${PCF(rataSkorError)}</b> (rata ${NUM(d.rata_jam_error)} jam kerja, ${NUM(errTerbuka)} error masih terbuka).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Bug Menurut Tingkat Kesulitan</div><div class="ux-sub">Major (batas 40/56/72 jm, bobot 1,5), Moderate (1,2), lainnya (4/8/24 jm, 1,0).</div>${kesHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Tiket bug dengan skor kecepatan terendah', 'Tiket bug yang paling lama ditangani dan menarik turun Pilar 2.', tindakanItems, 'Seluruh tiket bug selesai dengan skor penuh 100.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisError = (d.daftar_error || []).map(r => [
            '#' + r.id, r.pic, r.kesulitan, TGLF(r.dibuat), TGLF(r.selesai),
            NUM(r.durasi_jam) + ' jam', NUM(r.skor_durasi), r.bobot + 'x',
            { h: uxPill(PCF(r.skor_akhir), Number(r.skor_akhir) >= target ? 'ok' : (Number(r.skor_akhir) >= 60 ? 'warn' : 'bad')) }
        ]);
        const barisKes = kesRows.map(r => [r.kesulitan, NUM(r.jumlah), NUM(r.cepat), NUM(r.rata_jam) + ' jam', PCF(r.rata_skor)]);
        const barisPic = (d.per_pic || []).map(r => [r.pic, NUM(r.jumlah), NUM(r.cepat), NUM(r.rata_jam) + ' jam', PCF(r.rata_skor)]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(b.jumlah), NUM(b.cepat), NUM(b.rata_jam) + ' jam', PCF(b.rata_skor)];
        });

        const views = [
            gmView('error', 'Semua Tiket Error', c, 'Daftar Tiket Error (Aplikasi) Selesai (skor terendah di atas)', ['ID', 'PIC', 'Kesulitan', 'Dibuat', 'Selesai', 'Durasi Kerja', 'Skor Durasi', 'Bobot', 'Skor Akhir'], [5, 6, 7], barisError,
                ['Menampilkan seluruh tiket Error (Aplikasi) selesai tahun ' + tahun + '.']),
            gmView('kesulitan', 'Per Tingkat Kesulitan', c, 'Ringkasan Bug per Tingkat Kesulitan', ['Tingkat Kesulitan', 'Jumlah Bug', 'Skor 100', 'Rata-rata Durasi', 'Rata-rata Skor'], [1, 2, 3, 4], barisKes,
                ['Mengelompokkan tiket bug berdasarkan tingkat kesulitan.']),
            gmView('pic', 'Per PIC', c, 'Kecepatan Perbaikan Bug per Programmer', ['PIC', 'Jumlah Bug', 'Skor 100', 'Rata-rata Durasi', 'Rata-rata Skor'], [1, 2, 3, 4], barisPic,
                ['Membandingkan jumlah tiket bug dan rata-rata skor antar PIC.']),
            gmView('bulan', 'Per Bulan', c, 'Kecepatan Perbaikan Bug Tiap Bulan', ['Bulan', 'Jumlah Bug', 'Skor 100', 'Rata-rata Durasi', 'Rata-rata Skor'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan perkembangan penanganan bug menurut bulan penyelesaian.']),
            viewMetode(c, {
                sumber: 'Data Tiket (Request dan Error Aplikasi keperluan Programming).',
                periode: 'Tiket dibuat tahun ' + tahun + '.',
                masuk: NUM(jmlReq) + ' Request dan ' + NUM(jmlErr) + ' Error selesai.',
                keluar: NUM(errTerbuka) + ' Error masih terbuka belum ikut dihitung.',
                kelompok: '2 Pilar (50% Rasio + 50% Kecepatan), per kesulitan, per PIC, dan per bulan.',
                rumus: 'Skor Kualitas = (50% × Rasio Request) + (50% × Rata-rata Skor Error). Capaian = Skor ÷ Target × 100%.',
                hasil: 'Skor ' + NUM(skorKualitas) + ' ÷ Target ' + NUM(target) + ' = ' + PCF(progress)
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisProgKetepatanFitur(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const realisasi = Number(d.realisasi_persen) || 0;
        const total = Number(d.total_ticket) || 0;
        const met = Number(d.sla_met_count) || 0;
        const breach = Number(d.breach_count) || 0;
        const terbuka = Number(d.tiket_terbuka) || 0;
        const c = tone(skorOf(realisasi, target));

        const LBLK = {
            total_prioritas: ['Total tiket: 4 level prioritas dibanding total', 'num'],
            total_bulan: ['Total tiket: per bulan dibanding total', 'num'],
            total_pic: ['Total tiket: per PIC dibanding total', 'num'],
            realisasi_sla: ['Realisasi SLA (%): hitung ulang', 'pc']
        };
        const LBLC = {
            tiket_lewat_sla: ['Tiket selesai melewati batas waktu SLA', 'Langsung menurunkan persentase realisasi SLA.', breach > 0 ? 'masalah' : 'info'],
            tiket_terbuka: ['Tiket masih terbuka (belum selesai)', 'Belum ikut dihitung dalam realisasi SLA sampai diselesaikan.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const prioRows = d.per_prioritas || [];
        const prioCards = prioRows.map(p => {
            const tipe = p.total === 0 ? 'net' : (Number(p.pct) >= target ? 'ok' : (Number(p.pct) >= target * 0.8 ? 'warn' : 'bad'));
            const st = UX_ST[tipe];
            return `<div class="col-6 col-xl-3"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small fw-semibold mb-1">${esc(p.label)}</div>
                <div class="fs-4 fw-bold" style="color:${st.text};">${p.total > 0 ? PCF(p.pct) : '-'}</div>
                <div class="small text-muted">${NUM(p.met)} tepat · <b>${NUM(p.breach)} lewat</b> (${NUM(p.total)} tiket)</div>
                <div class="text-muted" style="font-size:.72rem;">Rata-rata: ${NUM(p.rata_jam)} jam kerja</div>
            </div></div>`;
        }).join('');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 tiket</div></div></div>`;
            }
            const pct = Number(b.pct) || 0;
            const tipe = pct >= target ? 'ok' : (pct >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pct)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.met)}/${NUM(b.total)} tepat</div>
            </div></div>`;
        }).join('');

        const picRows = d.per_pic || [];
        const picHtml = picRows.map((p, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(p.pic)}</span> <span class="text-muted">(${NUM(p.met)}/${NUM(p.total)} tepat · rata ${NUM(p.rata_jam)} jm)</span></div>
            <div class="text-end">${uxPill(PCF(p.pct), Number(p.pct) >= target ? 'ok' : (Number(p.pct) >= target * 0.8 ? 'warn' : 'bad'))}</div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data PIC.</div>';

        const daftar = d.daftar_tiket || [];
        const tindakanItems = daftar.filter(r => !r.sla_met).slice(0, 5).map(r => ({
            judul: `Tiket #${esc(r.id)} (${esc(r.prioritas)}) · PIC: ${esc(r.pic)}`,
            ket: `${esc(r.kategori)} · Durasi <b>${NUM(r.durasi_jam)} jam</b> (batas ≤ ${r.batas_jam} jam)`,
            kanan: uxPill('+' + NUM(r.lewat_jam) + ' jam', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepatuhan SLA per Level Prioritas (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(met)}</b> tepat SLA · <b>${NUM(breach)}</b> lewat SLA (dari ${NUM(total)} tiket selesai, ${NUM(terbuka)} masih terbuka) · Rata-rata <b>${NUM(d.average_resolution_hours)} jam kerja</b> (tercepat ${NUM(d.fastest_resolution)} jm, terlama ${NUM(d.slowest_resolution)} jm).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2 mb-3">${prioCards}</div>
            <div class="small fw-semibold text-muted mb-2">Kepatuhan SLA per Bulan</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kepatuhan SLA per Programmer</div><div class="ux-sub">Diurutkan dari persentase kepatuhan terendah.</div><div style="max-height:240px;overflow:auto;">${picHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('5 Tiket paling melewati batas SLA', 'Tiket dengan selisih keterlambatan terbesar untuk dievaluasi.', tindakanItems, 'Seluruh tiket selesai memenuhi batas SLA.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBreach = daftar.filter(r => !r.sla_met).map(r => ['#' + r.id, r.pic, r.kategori, r.kesulitan, r.prioritas, TGLF(r.dibuat), TGLF(r.selesai), NUM(r.durasi_jam) + ' jam', r.batas_jam ? '≤ ' + r.batas_jam + ' jam' : '-', '+' + NUM(r.lewat_jam) + ' jam']);
        const barisSemua = daftar.map(r => ['#' + r.id, r.pic, r.kategori, r.kesulitan, r.prioritas, TGLF(r.dibuat), TGLF(r.selesai), NUM(r.durasi_jam) + ' jam', r.batas_jam ? '≤ ' + r.batas_jam + ' jam' : 'Otomatis', { h: uxPill(r.sla_met ? 'Tepat SLA' : 'Lewat SLA', r.sla_met ? 'ok' : 'bad') }]);
        const barisPrio = prioRows.map(p => [p.label, NUM(p.total), NUM(p.met), NUM(p.breach), NUM(p.rata_jam) + ' jam', PCF(p.pct)]);
        const barisPic = picRows.map(p => [p.pic, NUM(p.total), NUM(p.met), NUM(p.breach), NUM(p.rata_jam) + ' jam', PCF(p.pct)]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.met), NUM(b.breach), NUM(b.rata_jam) + ' jam', PCF(b.pct)];
        });

        const views = [
            gmView('breach', 'Tiket Melewati SLA', breach > 0 ? tone(0) : tone(100), 'Daftar Tiket yang Melewati Batas SLA (terlama di atas)', ['ID', 'PIC', 'Kategori', 'Kesulitan', 'Prioritas', 'Dibuat', 'Selesai', 'Durasi', 'Batas SLA', 'Lewat'], [7, 9], barisBreach,
                ['Menampilkan seluruh tiket selesai yang melampaui batas jam kerja SLA.']),
            gmView('semua', 'Semua Tiket Selesai', c, 'Seluruh Tiket Selesai Tahun ' + tahun, ['ID', 'PIC', 'Kategori', 'Kesulitan', 'Prioritas', 'Dibuat', 'Selesai', 'Durasi', 'Batas SLA', 'Status'], [7], barisSemua,
                ['Menampilkan seluruh ' + NUM(total) + ' tiket selesai yang dinilai tahun ' + tahun + '.']),
            gmView('prioritas', 'Per Prioritas SLA', c, 'Kepatuhan Menurut Level Prioritas', ['Level Prioritas', 'Total Tiket', 'Tepat SLA', 'Lewat SLA', 'Rata-rata Durasi', '% Tepat SLA'], [1, 2, 3, 4, 5], barisPrio,
                ['Error Major (≤40 jm), High (≤24 jm), Medium (≤40 jm), Low (otomatis terpenuhi).']),
            gmView('pic', 'Per PIC', c, 'Kepatuhan SLA per Programmer', ['PIC', 'Total Tiket', 'Tepat SLA', 'Lewat SLA', 'Rata-rata Durasi', '% Tepat SLA'], [1, 2, 3, 4, 5], barisPic,
                ['Membandingkan jumlah tiket dan kepatuhan SLA antar PIC.']),
            gmView('bulan', 'Per Bulan', c, 'Kepatuhan SLA Tiap Bulan', ['Bulan', 'Total Tiket', 'Tepat SLA', 'Lewat SLA', 'Rata-rata Durasi', '% Tepat SLA'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan volume tiket dan persentase tepat SLA per bulan selesai.']),
            viewMetode(c, {
                sumber: 'Data Tiket selesai sesuai keperluan jabatan dan PIC peserta KPI.',
                periode: 'Tiket dibuat tahun ' + tahun + '.',
                masuk: NUM(total) + ' tiket yang sudah selesai.',
                keluar: NUM(terbuka) + ' tiket masih terbuka belum masuk hitungan.',
                kelompok: 'Per 4 level prioritas SLA, per PIC, dan per bulan.',
                rumus: 'Realisasi SLA = Tiket Tepat SLA ÷ Total Tiket Selesai × 100%. Capaian KPI = Realisasi ÷ Target × 100% (maks 100%).',
                hasil: 'Realisasi ' + PCF(realisasi) + ' ÷ Target ' + PCF(target) + ' = Capaian ' + PCF(progress)
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: ITSM
    // ======================================================================

    function analisisItsmKepuasanClient(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const puas = Number(d.puas) || 0;
        const tidak = Number(d.tidak) || 0;
        const avgAll = Number(d.avg) || 0;
        const sebaran = d.sebaran || {};
        const indikator = d.indikator || [];
        const perBulan = d.per_bulan || [];
        const sb = d.sumber || {};
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_db: ['Jumlah responden: hitung ulang langsung', 'num'],
            total_bulan: ['Jumlah responden: per bulan', 'num'],
            total_sebaran: ['Jumlah responden: sebaran skor', 'num'],
            puas_bulan: ['Responden puas: per bulan', 'num'],
            puas_sebaran: ['Responden puas: sebaran skor ≥ 3,0', 'num'],
            persen: ['Persentase puas: hitung ulang', 'pc']
        };
        const LBLC = {
            semua_kosong: ['Responden dengan seluruh indikator F1–F5 & P1 kosong', 'Nilai dianggap 0 dan dibatasi minimal skor 1.', 'masalah'],
            sebagian_kosong: ['Responden dengan sebagian indikator kosong', 'Kolom kosong dihitung 0 dalam pembagi 6 indikator.', 'info'],
            nilai_luar_skala: ['Nilai indikator di luar rentang 1–4', 'Periksa kebenaran input penilaian.', 'masalah'],
            responden_belum_puas: ['Responden dengan rata-rata skor < 3,0', 'Tidak terhitung sebagai responden puas.', 'info'],
            tanpa_tanggal: ['Penilaian tanpa tanggal', 'Tidak masuk ke tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const indCards = indikator.map(r => {
            const pctP = Number(r.pct_puas) || 0;
            const tipe = pctP >= target ? 'ok' : (pctP >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-6 col-md-4 col-xl-2"><div class="p-3 rounded-3 border h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="d-flex justify-content-between align-items-center mb-1"><span class="fw-bold small" title="${esc(r.kode)}">${esc(potongTeks(r.nama || r.kode, 40))}</span><span class="small fw-semibold" style="color:${st.text};">${PCF(r.pct_puas)}</span></div>
                <div class="fs-4 fw-bold" style="color:${st.text};">${NUM(r.rata_terisi)} <span class="small fw-normal text-muted">/ 4</span></div>
                <div class="text-muted" style="font-size:.72rem;">${NUM(r.puas)} puas · ${NUM(r.kosong)} kosong</div>
            </div></div>`;
        }).join('');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 survei</div></div></div>`;
            }
            const p = Number(b.pct) || 0;
            const tipe = p >= target ? 'ok' : (p >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(p)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.puas)}/${NUM(b.total)} puas</div>
            </div></div>`;
        }).join('');

        const tindakanItems = (d.daftar_responden || []).filter(r => !r.puas).slice(0, 5).map(r => ({
            judul: `${esc(r.nama_materi || '-')} · ${esc(r.perusahaan || '-')}`,
            ket: `${r.tanggal_awal ? TGLF(r.tanggal_awal) + (r.tanggal_akhir ? ' s.d. ' + TGLF(r.tanggal_akhir) : '') : '-'} · ${NUM(r.jumlah_peserta ?? 1)} peserta · F1:${r.f1 != null ? f1(r.f1) : '-'} F2:${r.f2 != null ? f1(r.f2) : '-'} F3:${r.f3 != null ? f1(r.f3) : '-'} F4:${r.f4 != null ? f1(r.f4) : '-'} F5:${r.f5 != null ? f1(r.f5) : '-'} P1:${r.p1 != null ? f1(r.p1) : '-'}`,
            kanan: uxPill('Skor ' + f1(r.rata_rata) + '/4', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Nilai 6 Indikator Kepuasan Client ITSM (F1–F5 & P1)</div>
                    <div class="ux-sub mb-0"><b>${NUM(puas)}</b> puas · <b>${NUM(tidak)}</b> belum puas dari <b>${NUM(total)}</b> responden · Rata-rata <b>${NUM(avgAll)} / 4</b> (puas bila ≥ 3,0).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${indCards}</div>
        </div>
        <div class="ux-box">
            <div class="ux-title">Kepuasan Client per Bulan (${tahun})</div>
            <div class="ux-sub">Persentase responden yang memberi nilai rata-rata ≥ 3,0 tiap bulan.</div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Responden belum puas dengan skor terendah', 'Menunjukkan indikator spesifik yang mendapat nilai rendah.', tindakanItems, 'Semua responden memberi nilai puas (≥ 3,0).')}`;

        const KS = ['< 2.0', '2.0 - 2.49', '2.5 - 2.99', '3.0 - 3.49', '3.5 - 3.99', '4.0'];
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.puas), NUM(b.tidak), PCF(b.pct), NUM(b.avg), NUM(b.f1), NUM(b.f2), NUM(b.f3), NUM(b.f4), NUM(b.f5), NUM(b.p1), { h: uxPill(b.pct >= target ? 'Sesuai target' : 'Di bawah target', b.pct >= target ? 'ok' : 'bad') }];
        });
        const barisIndikator = indikator.map(r => {
            const dist = r.distribusi || {};
            return [r.kode, NUM(r.terisi), NUM(r.kosong), NUM(dist['1'] || 0), NUM(dist['2'] || 0), NUM(dist['3'] || 0), NUM(dist['4'] || 0), NUM(r.rata_terisi), PCF(r.pct_puas)];
        });
        const barisResponden = (d.daftar_responden || []).map(r => [
            TGLF(r.tanggal_awal), TGLF(r.tanggal_akhir), r.nama_materi || '-', r.perusahaan || '-', NUM(r.jumlah_peserta ?? 1),
            r.f1 != null ? f1(r.f1) : '-', r.f2 != null ? f1(r.f2) : '-', r.f3 != null ? f1(r.f3) : '-', r.f4 != null ? f1(r.f4) : '-', r.f5 != null ? f1(r.f5) : '-', r.p1 != null ? f1(r.p1) : '-',
            f1(r.rata_rata), PCF(r.skor_progress), { h: uxPill(r.puas ? 'Puas' : 'Belum puas', r.puas ? 'ok' : 'bad') }
        ]);
        const barisSebaran = KS.map((k, i) => [k, NUM(sebaran[k] || 0), total > 0 ? PCF(((Number(sebaran[k]) || 0) / total) * 100) : '-', { h: uxPill(i >= 3 ? 'Puas' : 'Belum puas', i >= 3 ? 'ok' : 'bad') }]);
        const ya = { h: uxPill('Ya', 'ok') };
        const tdk = { h: uxPill('Tidak', 'net') };
        const barisSumber = [
            ['Seluruh data penilaian', NUM(sb.total_semua), '-'],
            ['Dibuat di tahun ' + tahun, NUM(sb.total_tahun), ya],
            ['Dibuat di tahun lain', NUM(sb.tahun_lain), tdk],
            ['Tanpa tanggal', NUM(sb.tanpa_tanggal), tdk]
        ];

        const views = [
            gmView('indikator', 'Per Indikator', c, 'Analisis Indikator F1–F5 & P1', ['Indikator', 'Terisi', 'Kosong', 'Skor 1', 'Skor 2', 'Skor 3', 'Skor 4', 'Rata-rata', '% ≥ 3,0'], [1, 2, 3, 4, 5, 6, 7, 8], barisIndikator,
                ['Menunjukkan distribusi skor 1–4 pada masing-masing indikator.', 'Mengidentifikasi dimensi layanan yang paling perlu perbaikan.']),
            gmView('bulan', 'Per Bulan', c, 'Kepuasan Client ITSM Tiap Bulan', ['Bulan', 'Responden', 'Puas', 'Belum Puas', '% Puas', 'Rata-rata', 'F1', 'F2', 'F3', 'F4', 'F5', 'P1', 'Status'], [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11], barisBulan,
                ['Menampilkan jumlah responden, persentase puas, dan rata-rata setiap indikator tiap bulan.']),
            gmView('responden', 'Feedback per Kelas', c, 'Penilaian Gabungan per Kelas (skor terendah di atas)', ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Perusahaan', 'Peserta', 'F1', 'F2', 'F3', 'F4', 'F5', 'P1', 'Rata-rata', 'Progress', 'Status'], [4, 5, 6, 7, 8, 9, 10, 11, 12], barisResponden,
                ['Feedback dengan materi dan tanggal awal kelas yang sama digabung menjadi satu baris (' + NUM(total) + ' responden total).']),
            gmView('sebaran', 'Sebaran Skor', c, 'Sebaran Skor Akhir Responden', ['Rentang Skor', 'Responden', '% dari Seluruh', 'Status'], [1, 2], barisSebaran,
                ['Responden dengan rata-rata ≥ 3,0 dihitung puas.']),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            viewMetode(c, {
                sumber: 'Data penilaian kepuasan client (indikator F1–F5 dan P1).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' responden tahun ' + tahun + '.',
                keluar: NUM(sb.tahun_lain) + ' tahun lain dan ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal.',
                kelompok: 'Per indikator, per bulan, dan sebaran skor.',
                rumus: 'Skor responden = rata-rata (F1–F5, P1) dibatasi 1–4. Capaian = responden skor ≥ 3,0 ÷ total × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisItsmInovasi(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const totalIde = Number(d.total_ide) || 0;
        const totalHari = Number(d.total_hari) || 0;
        const bulanAktif = Number(d.bulan_aktif) || 0;
        const denganDesk = Number(d.dengan_deskripsi) || 0;
        const tanpaDesk = Number(d.tanpa_deskripsi) || 0;
        const perBulan = d.per_bulan || [];
        const perKuartal = d.per_kuartal || {};
        const sb = d.sumber || {};
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_ide_db: ['Total ide inovasi: per bulan dibanding total', 'num'],
            ide_kuartal: ['Total ide inovasi: jumlah Q1–Q4 dibanding total', 'num'],
            hari_unik: ['Jumlah hari kontribusi unik: daftar dibanding ringkasan', 'num']
        };
        const LBLC = {
            judul_kosong: ['Ide inovasi tanpa judul', 'Judul kosong menyulitkan identifikasi inovasi.', 'masalah'],
            deskripsi_kosong: ['Ide inovasi tanpa deskripsi', 'Lengkapi deskripsi agar konteks inovasi terdokumentasi.', tanpaDesk > 0 ? 'masalah' : 'info'],
            judul_duplikat: ['Judul ide inovasi yang sama/duplikat', 'Periksa apakah entri terduplikasi atau iterasi lanjutan.', 'info'],
            bulan_tanpa_ide: ['Bulan tanpa catatan ide inovasi', 'Menunjukkan bulan yang belum memiliki kontribusi.', 'info'],
            tanpa_tanggal: ['Catatan tanpa tanggal', 'Tidak masuk ke tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            const j = b ? Number(b.jumlah) || 0 : 0;
            const tipe = j > 0 ? 'ok' : 'net';
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${j > 0 ? NUM(j) : '-'}</div>
                <div class="text-muted" style="font-size:.7rem;">${j > 0 ? 'ide' : 'Kosong'}</div>
            </div></div>`;
        }).join('');

        const qKeys = ['Q1', 'Q2', 'Q3', 'Q4'];
        const qInfo = qKeys.map(q => `<b>${q}:</b> ${NUM(perKuartal[q] || 0)} ide`).join(' · ');

        const ideTanpaDesk = (d.daftar_ide || []).filter(r => !r.ada_deskripsi).slice(0, 5).map(r => ({
            judul: esc(r.judul || 'Tanpa judul'),
            ket: `Dicatat ${TGLF(r.tanggal)} (${esc(r.kuartal || '-')}) — deskripsi masih kosong`,
            kanan: uxPill('Lengkapi', 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kontribusi Ide Inovasi per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Total <b>${NUM(totalIde)}</b> ide pada <b>${NUM(totalHari)}</b> hari aktif (${NUM(bulanAktif)}/12 bulan) · <b>${NUM(denganDesk)}</b> lengkap deskripsi, <b>${NUM(tanpaDesk)}</b> tanpa deskripsi.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
            <div class="ux-trend">Sebaran kuartal: ${qInfo}</div>
        </div>
        ${uxTindakan('Ide inovasi yang perlu dilengkapi deskripsinya', 'Melengkapi deskripsi agar dokumentasi inovasi jelas dan dapat ditindaklanjuti.', ideTanpaDesk, 'Seluruh ide inovasi sudah dilengkapi deskripsi.')}`;

        const barisIde = (d.daftar_ide || []).map(r => [NUM(r.no), TGLF(r.tanggal), r.kuartal || '-', r.judul || '-', r.deskripsi || '-', { h: uxPill(r.ada_deskripsi ? 'Lengkap' : 'Tanpa deskripsi', r.ada_deskripsi ? 'ok' : 'warn') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '0', '0', '0', '0'];
            return [nm, NUM(b.jumlah), NUM(b.hari_aktif), NUM(b.dengan_deskripsi), NUM(b.tanpa_deskripsi)];
        });
        const barisKuartal = qKeys.map(q => {
            const jml = Number(perKuartal[q]) || 0;
            return [q, NUM(jml), totalIde > 0 ? PCF((jml / totalIde) * 100) : '0%'];
        });
        const ya = { h: uxPill('Ya', 'ok') };
        const tdk = { h: uxPill('Tidak', 'net') };
        const barisSumber = [
            ['Seluruh data IdeInovasi', NUM(sb.total_semua), '-'],
            ['Dibuat di tahun ' + tahun, NUM(sb.total_tahun), ya],
            ['Dibuat di tahun lain', NUM(sb.tahun_lain), tdk],
            ['Tanpa tanggal', NUM(sb.tanpa_tanggal), tdk]
        ];

        const views = [
            gmView('daftar', 'Semua Ide Inovasi', c, 'Daftar Lengkap Ide Inovasi (terbaru di atas)', ['No', 'Tanggal', 'Kuartal', 'Judul', 'Deskripsi', 'Kelengkapan'], [0], barisIde,
                ['Menampilkan seluruh ' + NUM(totalIde) + ' ide inovasi tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Aktivitas Ide Inovasi Tiap Bulan', ['Bulan', 'Jumlah Ide', 'Hari Aktif', 'Dengan Deskripsi', 'Tanpa Deskripsi'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan distribusi bulanan jumlah ide inovasi.']),
            gmView('kuartal', 'Per Kuartal', NT, 'Distribusi Ide Inovasi per Kuartal', ['Kuartal', 'Jumlah Ide', 'Porsi'], [1, 2], barisKuartal,
                ['Membandingkan intensitas ide inovasi antar kuartal Q1–Q4.']),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            viewMetode(c, {
                sumber: 'Data IdeInovasi (judul, deskripsi, tanggal).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(totalIde) + ' ide inovasi pada ' + NUM(totalHari) + ' tanggal unik.',
                keluar: NUM(sb.tahun_lain) + ' tahun lain dan ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal.',
                kelompok: 'Per bulan, per kuartal, dan kelengkapan deskripsi.',
                rumus: 'Capaian bernilai 100% apabila terdapat minimal 1 ide inovasi di tahun ' + tahun + ', dan 0% apabila kosong.',
                hasil: NUM(totalIde) + ' ide → ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisInovasi(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0;
        const capaian = Number(d.capaian) || 0;
        const c = tone(skorOf(capaian, target));
        const kurang = Number(d.kurang ?? Math.max(0, target - capaian));

        const langkah = [
            { ok: !!d.ada_nilai, judul: '1. Nilai capaian diinput', ket: d.ada_nilai ? 'Nilai ' + NUM(capaian) + ' sudah tersimpan.' : 'Belum ada nilai yang diinput.' },
            { ok: !!d.ada_dokumen, judul: '2. Dokumen bukti diunggah', ket: d.ada_dokumen ? esc(d.nama_dokumen) + (d.ekstensi_dokumen ? ' (' + esc(String(d.ekstensi_dokumen).toUpperCase()) + ')' : '') : 'Belum ada dokumen pendukung.' },
            { ok: !!d.tercapai, judul: '3. Target tahun ' + esc(d.tahun) + ' tercapai', ket: d.tercapai ? 'Capaian memenuhi target ' + NUM(target) + '.' : 'Masih kurang ' + NUM(kurang) + ' inovasi lagi dari target ' + NUM(target) + '.' }
        ];

        const langkahHtml = langkah.map((l, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><div class="fw-semibold text-dark">${l.judul}</div><div class="text-muted">${l.ket}</div></div>
            <div class="text-end flex-shrink-0">${uxPill(l.ok ? 'Lengkap' : 'Belum', l.ok ? 'ok' : 'bad')}</div>
        </div>`).join('');

        const tindakanItems = langkah.filter(l => !l.ok).map(l => ({
            judul: l.judul,
            ket: l.ket,
            kanan: uxPill('Perlu dilengkapi', 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="ux-title">Kelengkapan Target Inovasi Pelayanan (${esc(d.tahun)})</div>
            <div class="ux-sub">Target ini diisi secara manual disertai dokumen bukti pendukung.</div>
            ${langkahHtml}
        </div>
        ${uxTindakan('Yang perlu dilengkapi', 'Lengkapi tahapan di bawah agar pelaporan inovasi lengkap dan terverifikasi.', tindakanItems, 'Nilai inovasi, dokumen bukti, dan target tahunan sudah lengkap.')}`;

        const views = [
            viewMetode(c, {
                sumber: 'Input nilai manual dan dokumen bukti pada detail target.',
                periode: 'Tahun ' + d.tahun + '.',
                masuk: 'Nilai manual tercatat: ' + NUM(capaian) + '.',
                keluar: 'Tidak ada data otomatis.',
                kelompok: '3 tahap kelengkapan (nilai, dokumen bukti, pencapaian target).',
                rumus: 'Nilai manual dibandingkan langsung dengan target tahunan.',
                hasil: NUM(capaian) + ' dari target ' + NUM(target)
            })
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisKepuasanItsm(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const total = Number(d.total) || 0;
        const puas = Number(d.puas) || 0;
        const tidak = Number(d.tidak) || 0;
        const sebaran = d.sebaran || {};
        const jw = d.jawaban || {};
        const perBulan = d.per_bulan || [];
        const sb = d.sumber || {};
        const pp = total > 0 ? (puas / total) * 100 : 0;
        const c = tone(skorOf(pp, target));
        const pr = (x) => (total > 0 ? PCF((x / total) * 100) : '-');
        const ya = { h: uxPill('Ya', 'ok') };
        const tdk = { h: uxPill('Tidak', 'net') };

        const LBLK = {
            total_db: ['Jumlah responden: hitung ulang langsung', 'num'],
            total_bulan: ['Jumlah responden: per bulan', 'num'],
            total_sebaran: ['Jumlah responden: sebaran skor', 'num'],
            total_q1: ['Jumlah responden: Pertanyaan 1', 'num'],
            total_q2: ['Jumlah responden: Pertanyaan 2', 'num'],
            total_q4: ['Jumlah responden: Pertanyaan 4', 'num'],
            puas_bulan: ['Responden puas: per bulan', 'num'],
            puas_sebaran: ['Responden puas: sebaran skor', 'num'],
            persen: ['Persentase puas: hitung ulang', 'pc']
        };
        const LBLC = {
            semua_kosong: ['Survei dengan semua jawaban kosong', 'Dihitung skor terendah, menurunkan capaian.', 'masalah'],
            sebagian_kosong: ['Survei dengan sebagian jawaban kosong', 'Jawaban kosong dihitung 0 poin.', 'info'],
            jawaban_asing: ['Jawaban di luar pilihan', 'Tidak dikenali, dihitung 0 poin.', 'masalah'],
            tanpa_tanggal: ['Survei tanpa tanggal', 'Tidak masuk tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 survei</div></div></div>`;
            }
            const p = Number(b.pct) || 0;
            const tipe = p >= target ? 'ok' : (p >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(p)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.puas)}/${NUM(b.total)} puas</div>
            </div></div>`;
        }).join('');

        const KS = ['< 2.0', '2.0 - 2.49', '2.5 - 2.99', '3.0 - 3.49', '3.5 - 3.99', '4.0'];
        const sebaranHtml = KS.map((k, i) => {
            const j = Number(sebaran[k]) || 0;
            const isPuas = i >= 3;
            return `<div class="d-flex justify-content-between align-items-center py-2 ${i > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">Skor ${esc(k)} ${isPuas ? '<span class="text-success">(Puas)</span>' : '<span class="text-danger">(Belum puas)</span>'}</span>
                <div><b>${NUM(j)}</b> <span class="text-muted">(${pr(j)})</span></div>
            </div>`;
        }).join('');

        const bulanRendah = perBulan.slice().filter(b => Number(b.pct) < target).sort((x, y) => x.pct - y.pct).slice(0, 5).map(b => ({
            judul: `Bulan ${esc(namaBulan(b.bulan))}`,
            ket: `${NUM(b.tidak)} dari ${NUM(b.total)} responden belum puas · Rata-rata skor ${NUM(b.avg)} / 4`,
            kanan: uxPill(PCF(b.pct), Number(b.pct) < target * 0.8 ? 'bad' : 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepuasan Peserta ITSM per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(puas)}</b> puas · <b>${NUM(tidak)}</b> belum puas dari <b>${NUM(total)}</b> responden · Rata-rata skor <b>${NUM(d.avg)} / 4</b> (batas puas ≥ 3,0).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Skor Responden</div><div class="ux-sub">Pembagian skor akhir dari skala 1 sampai 4.</div>${sebaranHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('Bulan dengan kepuasan di bawah target', 'Urutan bulan yang kepuasannya perlu dievaluasi lebih dulu.', bulanRendah, 'Seluruh bulan yang ada surveinya sudah mencapai target.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = perBulan.map(b => [namaBulan(b.bulan), NUM(b.total), NUM(b.puas), NUM(b.tidak), PCF(b.pct), NUM(b.avg), { h: uxPill(b.pct >= target ? 'Sesuai target' : 'Di bawah target', b.pct >= target ? 'ok' : 'bad') }]);
        const barisSebaran = KS.map((k, i) => [k, NUM(sebaran[k]), pr(Number(sebaran[k]) || 0), { h: uxPill(i >= 3 ? 'Puas' : 'Belum puas', i >= 3 ? 'ok' : 'bad') }]);
        const NQ = { q1: 'Pertanyaan 1', q2: 'Pertanyaan 2 (Ya/Tidak)', q4: 'Pertanyaan 4' };
        const barisJawab = [];
        Object.keys(NQ).forEach(q => {
            Object.keys(jw[q] || {}).forEach(k => {
                const n = Number(jw[q][k]) || 0;
                const lab = k === 'kosong' ? 'Kosong' : (k === 'asing' ? 'Di luar pilihan' : (q === 'q2' ? k : 'Nilai ' + k));
                barisJawab.push([NQ[q], lab, NUM(n), pr(n)]);
            });
        });
        const barisSumber = [
            ['Seluruh data survei', NUM(sb.total_semua), '-'],
            ['Dibuat di tahun ' + tahun, NUM(sb.total_tahun), ya],
            ['Dibuat di tahun lain', NUM(sb.tahun_lain), tdk],
            ['Tanpa tanggal', NUM(sb.tanpa_tanggal), tdk]
        ];

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Kepuasan Tiap Bulan', ['Bulan', 'Responden', 'Puas', 'Belum Puas', '% Puas', 'Skor Rata-rata', 'Status'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan jumlah responden puas dan belum puas tiap bulan.', 'Melihat bulan ketika kepuasan turun.', 'Seluruh responden setahun membentuk angka KPI.']),
            gmView('jawaban', 'Jawaban Pertanyaan', c, 'Jawaban Tiap Pertanyaan', ['Pertanyaan', 'Jawaban', 'Jumlah', '%'], [2, 3], barisJawab,
                ['Menampilkan sebaran jawaban per pertanyaan.', 'Mencari pertanyaan yang sering dijawab rendah atau kosong.', 'Jawaban kosong dihitung 0 poin.']),
            gmView('sebaran', 'Sebaran Skor', c, 'Sebaran Skor Responden', ['Rentang Skor', 'Responden', '% dari Seluruh', 'Status'], [1, 2], barisSebaran,
                ['Mengelompokkan responden menurut skor akhirnya (skala 1–4).', 'Skor 3,0 ke atas dihitung puas.']),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            viewMetode(c, {
                sumber: 'Survei kepuasan ITSM.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' responden tahun ' + tahun + '.',
                keluar: NUM(sb.tahun_lain) + ' tahun lain dan ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal.',
                kelompok: 'Per bulan, per pertanyaan, dan per rentang skor.',
                rumus: 'Persentase puas = responden dengan skor ≥ 3,0 ÷ seluruh responden × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(pp) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisAvailability(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const total = Number(d.total) || 0;
        const up = Number(d.up) || 0;
        const down = Number(d.down) || 0;
        const jatah = Number(d.jatah) || 0;
        const sb = d.sumber || {};
        const pa = (u, t) => (Number(t) > 0 ? PCF((Number(u) / Number(t)) * 100) : '-');
        const ketersediaan = total > 0 ? (up / total) * 100 : 0;
        const lewat = down > jatah;
        const c = tone(ketersediaan >= target ? 100 : 0);
        const HARI = { 2: 'Senin', 3: 'Selasa', 4: 'Rabu', 5: 'Kamis', 6: 'Jumat', 7: 'Sabtu', 1: 'Minggu' };
        const ya = { h: uxPill('Ya', 'ok') };
        const tdk = { h: uxPill('Tidak', 'net') };

        const LBLK = {
            total_db: ['Total pengecekan: hitung ulang langsung', 'num'],
            up_db: ['Pengecekan berhasil: hitung ulang langsung', 'num'],
            total_bulan: ['Total pengecekan: per bulan', 'num'],
            up_bulan: ['Pengecekan berhasil: per bulan', 'num'],
            total_jam: ['Total pengecekan: per jam', 'num'],
            total_hari: ['Total pengecekan: per hari', 'num'],
            total_status: ['Total pengecekan: per status', 'num'],
            gagal_gangguan: ['Pengecekan gagal: tabel gangguan', 'num'],
            persen: ['Ketersediaan: hitung ulang', 'pc']
        };
        const LBLC = {
            status_luar: ['Log di luar status 100 - 599', 'Tidak dihitung karena bukan respons standar.', 'info'],
            is_up_kosong: ['Pengecekan tanpa status naik/turun', 'Dihitung gagal karena tidak ditandai naik.', 'masalah'],
            tanpa_waktu: ['Log tanpa waktu pengecekan', 'Tidak terhitung di tahun mana pun.', 'masalah'],
            tanpa_sistem: ['Nama sistem tidak ditemukan', 'Tidak bisa dipisah menurut sistem.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 cek</div></div></div>`;
            }
            const p = (b.up / b.total) * 100;
            const tipe = p >= target ? 'ok' : 'bad';
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${p.toFixed(2).replace('.', ',')}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.total - b.up)} gagal</div>
            </div></div>`;
        }).join('');

        const sistemHtml = (d.per_sistem || []).slice(0, 5).map((s, idx) => {
            const p = s.total > 0 ? (s.up / s.total) * 100 : 0;
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(s.sistem)}</span> <span class="text-muted">(${NUM(s.total - s.up)} gagal)</span></div>
                <div class="text-end">${uxPill(p.toFixed(2).replace('.', ',') + '%', p >= target ? 'ok' : 'bad')}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Tidak ada data per sistem.</div>';

        const tindakanItems = (d.gangguan || []).slice(0, 5).map(g => ({
            judul: esc(g.sistem || 'Sistem'),
            ket: `${esc(g.awal)} s.d. ${esc(g.akhir)} (${NUM(g.cek)} kali cek gagal)`,
            kanan: uxPill(NUM(g.menit) + ' menit', Number(g.menit) >= 30 ? 'bad' : 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ketersediaan Sistem per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0">Gagal terpakai <b>${NUM(down)}</b> dari batas <b>${NUM(jatah)}</b> (${lewat ? '<span class="text-danger fw-semibold">lewat ' + NUM(down - jatah) + '</span>' : 'sisa ' + NUM(jatah - down)}) · <b>${NUM(d.jumlah_gangguan)}</b> gangguan (terlama ${NUM(d.terpanjang)} menit, rata-rata ${NUM(d.rata_gangguan)} menit).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sistem dengan Ketersediaan Terendah</div><div class="ux-sub">Prioritas pengecekan stabilitas server/aplikasi.</div>${sistemHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Gangguan terpanjang', 'Kejadian tidak bisa diakses paling lama sepanjang tahun ' + tahun + '.', tindakanItems, 'Tidak ada gangguan tercatat.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = (d.per_bulan || []).map(b => [namaBulan(b.bulan), NUM(b.total), NUM(b.up), NUM(b.total - b.up), pa(b.up, b.total), { h: uxPill(b.total > 0 && (b.up / b.total) * 100 >= target ? 'Sesuai target' : 'Di bawah target', b.total > 0 && (b.up / b.total) * 100 >= target ? 'ok' : 'bad') }]);
        const barisJam = (d.per_jam || []).map(j => [String(j.jam).padStart(2, '0') + ':00', NUM(j.total), NUM(j.total - j.up), j.total ? pa(j.up, j.total) : '-']);
        const barisHari = (d.per_hari || []).map(h => [HARI[h.hari] || h.hari, NUM(h.total), NUM(h.total - h.up), h.total ? pa(h.up, h.total) : '-']);
        const barisGangguan = (d.gangguan || []).map(g => [g.sistem, g.awal, g.akhir, NUM(g.menit), NUM(g.cek)]);
        const barisBuruk = (d.hari_buruk || []).map(h => [TGLF(h.tgl), NUM(h.total), NUM(h.gagal), pa(h.total - h.gagal, h.total)]);
        const barisSistem = (d.per_sistem || []).map(s => [s.sistem, NUM(s.total), NUM(s.total - s.up), pa(s.up, s.total)]);
        const barisStatus = (d.per_status || []).map(s => [s.status, NUM(s.total), NUM(s.total - s.up), pa(s.up, s.total)]);
        const barisSumber = [
            ['Seluruh log pengecekan', NUM(sb.total_semua), '-'],
            ['Dicek di tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['Tanpa waktu pengecekan', NUM(sb.tanpa_waktu), tdk],
            ['Status di luar 100 - 599', NUM(sb.status_luar), tdk],
            ['Dihitung KPI', NUM(sb.dihitung), ya]
        ];

        const KOL = ['Pengecekan', 'Gagal', 'Ketersediaan'];
        const views = [
            gmView('gangguan', 'Gangguan Terpanjang', c, '10 Gangguan Terpanjang', ['Sistem', 'Mulai', 'Selesai', 'Lama (menit)', 'Pengecekan Gagal'], [3, 4], barisGangguan,
                ['Menggabungkan pengecekan gagal beruntun menjadi satu gangguan.', 'Menemukan sistem dan waktu gangguan terlama.', 'Menunjukkan sumber kegagalan terbesar.']),
            gmView('sistem', 'Sistem Bermasalah', c, 'Sistem dengan Ketersediaan Terendah', ['Sistem'].concat(KOL), [1, 2, 3], barisSistem,
                ['Menampilkan sistem dengan ketersediaan paling rendah.', 'Menentukan sistem yang perlu diperbaiki lebih dulu.', 'Tersedia bila log menyimpan nama sistem.']),
            gmView('bulan', 'Per Bulan', c, 'Ketersediaan Tiap Bulan', ['Bulan', 'Pengecekan', 'Berhasil', 'Gagal', 'Ketersediaan', 'Status'], [1, 2, 3, 4], barisBulan,
                ['Membandingkan jumlah pengecekan berhasil dan gagal tiap bulan.', 'Melihat bulan ketika sistem paling sering bermasalah.', 'Seluruh bulan digabung menjadi angka KPI.']),
            gmView('jam', 'Per Jam', c, 'Pengecekan Gagal Menurut Jam', ['Jam'].concat(KOL), [1, 2, 3], barisJam,
                ['Menampilkan jumlah kegagalan tiap jam dalam sehari.', 'Mencari pola gangguan pada jam sibuk.', 'Tidak mengubah angka KPI.']),
            gmView('hari', 'Per Hari', c, 'Pengecekan Gagal Menurut Hari', ['Hari'].concat(KOL), [1, 2, 3], barisHari,
                ['Menampilkan jumlah kegagalan menurut hari dalam seminggu.', 'Mencari hari paling sering bermasalah.', 'Tidak mengubah angka KPI.']),
            gmView('buruk', 'Hari Terburuk', c, 'Hari dengan Ketersediaan Terendah', ['Tanggal', 'Pengecekan', 'Gagal', 'Ketersediaan'], [1, 2, 3], barisBuruk,
                ['Menampilkan tanggal dengan ketersediaan paling rendah.', 'Menelusuri kejadian tertentu yang menurunkan capaian.', 'Tidak mengubah angka KPI.']),
            gmView('status', 'Kode Status', NT, 'Pengecekan Menurut Kode Status', ['Kode Status'].concat(KOL), [1, 2, 3], barisStatus,
                ['Mengelompokkan hasil pengecekan menurut kode respons.', 'Membedakan jenis kegagalan (misalnya 500 atau 503).', 'Tidak mengubah angka KPI.']),
            viewMetode(c, {
                sumber: 'Log pengecekan sistem.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(sb.dihitung) + ' pengecekan dengan kode respons 100–599.',
                keluar: NUM(sb.tanpa_waktu) + ' tanpa waktu dan ' + NUM(sb.status_luar) + ' di luar 100–599.',
                kelompok: 'Per bulan, jam, hari, sistem, dan gangguan.',
                rumus: 'Ketersediaan = pengecekan berhasil ÷ seluruh pengecekan × 100%.',
                hasil: NUM(up) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(ketersediaan) + ' (target ' + PCF(target) + ')'
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisGapKompetensi(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0;
        const gapTim = Number(d.gap_tim) || 0;
        const anggota = d.anggota || [];
        const belum = d.belum || [];
        const kem = Number(d.avg_kemampuan) || 0;
        const std = Number(d.avg_standar) || 0;
        const sb = d.sumber || {};
        const ok = gapTim <= target;
        const c = tone(ok ? 100 : 0);

        const LBLK = {
            gap_orang: ['Gap tim: hitung ulang dari rata-rata per orang', 'pc'],
            baris_dipakai: ['Baris penilaian dipakai: tabel per orang', 'num'],
            jumlah_orang: ['Jumlah anggota: dinilai + belum dinilai', 'num'],
            rata_kemampuan: ['Rata-rata kemampuan: hitung ulang langsung', 'pc']
        };
        const LBLC = {
            belum_dinilai: ['Anggota belum dinilai', 'Tidak ikut dihitung sampai kemampuan diisi.', 'masalah'],
            standar_nol: ['Baris dengan standar 0 atau kosong', 'Tidak ikut dihitung.', 'info'],
            kemampuan_kosong: ['Baris dengan kemampuan kosong', 'Tidak ikut dihitung.', 'info'],
            luar_skala: ['Nilai di luar skala 0 - 100', 'Angka tidak wajar, bisa menggeser gap.', 'masalah'],
            orang_ganda: ['Anggota dengan lebih dari satu baris penilaian', 'Nilainya dirata-rata.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const anggotaHtml = anggota.map((o, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <div><span class="fw-semibold text-dark">${esc(o.nama)}</span> <span class="text-muted">· ${esc(o.jabatan)}</span></div>
            <div class="text-end"><span class="text-muted me-2">${PCF(o.kemampuan)} / ${PCF(o.standar)}</span>${uxPill('Gap ' + PCF(o.gap), o.gap <= target ? 'ok' : 'bad')}</div>
        </div>`).join('') || '<div class="small text-muted">Belum ada anggota yang dinilai.</div>';

        const tindakanItems = anggota.filter(o => o.gap > target).slice(0, 5).map(o => ({
            judul: esc(o.nama),
            ket: `${esc(o.jabatan)} · Kemampuan ${PCF(o.kemampuan)} dari standar ${PCF(o.standar)}`,
            kanan: uxPill('Gap ' + PCF(o.gap), 'bad')
        }));

        const chipsBelum = belum.length
            ? `<div class="small text-danger mt-2"><i class="fa-solid fa-triangle-exclamation me-1"></i><b>${NUM(belum.length)} anggota belum dinilai:</b> ${belum.map(o => esc(o.nama)).join(', ')}.</div>`
            : '';

        const ringkasan = `<div class="ux-box py-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div class="small text-dark">
                    Rata-rata kemampuan tim <b>${PCF(kem)}</b> terhadap standar <b>${PCF(std)}</b> (selisih/gap <b>${PCF(gapTim)}</b>, batas maksimal <b>${PCF(target)}</b> — makin kecil makin baik). Dinilai: <b>${NUM(anggota.length)}</b> orang.
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            ${chipsBelum}
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Gap Kemampuan Seluruh Anggota</div><div class="ux-sub">Diurutkan dari selisih terbesar ke terkecil.</div><div style="max-height:260px;overflow:auto;">${anggotaHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan('Anggota yang paling perlu pelatihan', 'Anggota dengan selisih kemampuan melebihi batas ' + PCF(target) + '.', tindakanItems, 'Seluruh anggota yang dinilai sudah berada dalam batas gap.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisAnggota = anggota.map(o => [o.nama, o.jabatan, PCF(o.kemampuan), PCF(o.standar), PCF(o.gap), { h: uxPill(o.gap <= target ? 'Dalam batas' : 'Melebihi batas', o.gap <= target ? 'ok' : 'bad') }]);
        const barisBelum = belum.map(o => [o.nama, o.jabatan, { h: uxPill('Belum dinilai', 'bad') }]);
        const barisSumber = [
            ['Seluruh baris penilaian di target ini', NUM(sb.baris_total)],
            ['Baris milik Koordinator (tidak dihitung)', NUM(sb.baris_koordinator)],
            ['Baris milik anggota tim', NUM(sb.baris_anggota)],
            ['Baris yang dipakai (sudah dinilai)', NUM(sb.baris_dipakai)],
            ['Jumlah orang', NUM(sb.orang)]
        ];

        const views = [
            gmView('anggota', 'Per Anggota', c, 'Gap Tiap Anggota (terbesar di atas)', ['Nama', 'Jabatan', 'Kemampuan', 'Standar', 'Gap', 'Status'], [2, 3, 4], barisAnggota,
                ['Menampilkan kemampuan, standar, dan gap tiap anggota tim.', 'Menentukan anggota yang paling perlu pelatihan.', 'Gap tim dihitung dari rata-rata seluruh anggota.']),
            gmView('belum', 'Belum Dinilai', belum.length > 0 ? tone(0) : tone(100), 'Anggota yang Belum Dinilai', ['Nama', 'Jabatan', 'Status'], [], barisBelum,
                ['Menampilkan anggota yang kemampuannya belum diisi.', 'Memastikan semua anggota ikut dihitung.', 'Anggota di sini belum masuk perhitungan.']),
            viewMetode(c, {
                sumber: 'Penilaian kemampuan anggota tim terhadap standar skill.',
                periode: 'Penilaian tersimpan pada target ini.',
                masuk: NUM(anggota.length) + ' anggota dinilai (' + NUM(sb.baris_dipakai) + ' baris).',
                keluar: NUM(belum.length) + ' belum dinilai dan ' + NUM(sb.baris_koordinator) + ' baris Koordinator.',
                kelompok: 'Per anggota, lalu digabung menjadi gap tim.',
                rumus: 'Gap = standar − kemampuan, dirata-ratakan seluruh anggota. Makin kecil makin baik.',
                hasil: 'Kemampuan ' + PCF(kem) + ', standar ' + PCF(std) + ', gap tim ' + PCF(gapTim) + ' (batas ' + PCF(target) + ')'
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: CUSTOMER CARE
    // ======================================================================

    function analisisPersiapanKelas(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const totalKelas = Number(d.total_kelas) || 0;
        const tuntas = Number(d.tuntas) || 0;
        const totalChecklist = Number(d.total_checklist) || 0;
        const progress = totalKelas > 0 ? (tuntas / totalKelas) * 100 : 0;
        const c = tone(skorOf(progress, target));
        const perBulan = d.per_bulan || [];
        const semuaKelas = d.semua_kelas || [];
        const belumList = d.belum_list || [];

        const LABEL = {
            materi: 'Materi', kelas: 'Kelas', cb: 'Coffee Break', maksi: 'Makan Siang', keperluan_kelas: 'Keperluan Kelas',
            tanggal_keperluan: 'Tanggal keperluan', materi_module: 'Materi - Module', materi_elearning: 'Materi - E-learning',
            cb_instruktur: 'CB - Instruktur', cb_peserta: 'CB - Peserta', maksi_instruktur: 'Maksi - Instruktur', maksi_peserta: 'Maksi - Peserta',
            kelas_ac: 'Kelas - AC', kelas_jam: 'Kelas - Jam', kelas_buku: 'Kelas - Buku', kelas_pulpen: 'Kelas - Pulpen',
            kelas_permen: 'Kelas - Permen', kelas_camilan: 'Kelas - Camilan', kelas_minuman: 'Kelas - Minuman',
            kelas_lampu: 'Kelas - Lampu', kelas_kondisi_kebersihan: 'Kelas - Kebersihan'
        };
        const pctOf = (x) => (totalChecklist > 0 ? (x / totalChecklist) * 100 : 0);

        const LBLK = {
            total_kelas_db: ['Total kelas aktif: per bulan vs total', 'num'],
            tuntas_vs_rkm_aktif: ['Checklist tuntas vs kelas aktif tuntas', 'num'],
            persen: ['Persentase tuntas: hitung ulang', 'pc']
        };
        const LBLC = {
            tanpa_checklist: ['Kelas aktif tanpa checklist sama sekali', 'Kelas belum memiliki catatan persiapan.', 'masalah'],
            checklist_belum_tuntas: ['Kelas aktif dengan checklist belum lengkap', 'Sebagian komponen masih belum dicentang.', 'masalah'],
            tanpa_tanggal_keperluan: ['Checklist tanpa tanggal keperluan', 'Wajib diisi agar checklist dianggap tuntas.', 'masalah'],
            rkm_checklist_ganda: ['Kelas memiliki lebih dari satu checklist', 'Dapat membuat hitungan tuntas melebihi jumlah kelas.', 'masalah'],
            checklist_rkm_nonaktif: ['Checklist pada kelas non-aktif', 'Ikut terhitung pada pembilang tuntas.', 'masalah'],
            tuntas_melebihi_kelas: ['Jumlah tuntas melebihi jumlah kelas aktif', 'Menandakan duplikasi checklist atau kelas non-aktif.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 kelas</div></div></div>`;
            }
            const p = (b.tuntas / b.total) * 100;
            const tipe = p >= target ? 'ok' : (p >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(p)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.tuntas)}/${NUM(b.total)} tuntas</div>
            </div></div>`;
        }).join('');

        const utamaHtml = (d.utama || []).map((r, idx) => {
            const ok = Number(r.ok) || 0;
            const p = pctOf(ok);
            const tipe = p >= target ? 'ok' : (p >= 70 ? 'warn' : 'bad');
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">${esc(LABEL[r.key] || r.key)}</span>
                <div><b>${NUM(ok)}/${NUM(totalChecklist)}</b> ${uxPill(PCF(p), tipe)}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data checklist.</div>';

        const tindakanItems = belumList.slice(0, 5).map(r => ({
            judul: `${esc(r.nama_materi || ('RKM #' + (r.rkm_id || '-')))} · ${TGLF(r.tanggal)}${r.tanggal_akhir ? ' s.d. ' + TGLF(r.tanggal_akhir) : ''}`,
            ket: r.tanpa_checklist ? 'Checklist belum dibuat sama sekali.' : 'Kurang: ' + esc(potongTeks((r.kurang || []).map(x => LABEL[x] || x).join(', '), 65)),
            kanan: uxPill(r.tanpa_checklist ? 'Kosong' : PCF(r.persen_kelengkapan ?? 0), 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ketuntasan Persiapan Kelas per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(tuntas)}</b> dari <b>${NUM(totalKelas)}</b> kelas aktif sudah tuntas · Total <b>${NUM(totalChecklist)}</b> checklist tercatat.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Kelengkapan Komponen Utama</div><div class="ux-sub">Persentase kelengkapan dari ${NUM(totalChecklist)} checklist tahun ${tahun}.</div>${utamaHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Kelas yang belum tuntas', 'Daftar prioritas untuk segera dilengkapi persiapannya.', tindakanItems, 'Semua kelas aktif sudah tuntas persiapannya.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisSemua = semuaKelas.map(r => [
            r.nama_materi || ('RKM #' + r.rkm_id), TGLF(r.tanggal), TGLF(r.tanggal_akhir), r.tanggal_keperluan ? TGLF(r.tanggal_keperluan) : '-', PCF(r.persen_kelengkapan),
            r.tanpa_checklist ? 'Tanpa checklist' : (r.kurang.length ? r.kurang.map(x => LABEL[x] || x).join(', ') : '-'),
            { h: uxPill(r.tuntas ? 'Tuntas' : (r.tanpa_checklist ? 'Tanpa Checklist' : 'Belum Tuntas'), r.tuntas ? 'ok' : 'bad') }
        ]);
        const barisBelum = belumList.map(r => [r.nama_materi || ('RKM #' + (r.rkm_id || '-')), TGLF(r.tanggal), TGLF(r.tanggal_akhir), PCF(r.persen_kelengkapan ?? 0), NUM(r.jumlah_kurang ?? (r.kurang || []).length), r.tanpa_checklist ? 'Checklist belum dibuat' : (r.kurang || []).map(x => LABEL[x] || x).join(', ')]);
        const barisBulan = perBulan.map(b => [namaBulan(b.bulan), NUM(b.total), NUM(b.tuntas), NUM(b.belum ?? (b.total - b.tuntas)), NUM(b.tanpa), PCF(b.total > 0 ? (b.tuntas / b.total) * 100 : 0)]);
        const barisUtama = (d.utama || []).map(r => [LABEL[r.key] || r.key, NUM(r.ok), NUM(Math.max(0, totalChecklist - (Number(r.ok) || 0))), PCF(pctOf(Number(r.ok) || 0))]);
        const barisSub = (d.sub || []).map(r => [LABEL[r.key] || r.key, NUM(r.ok), NUM(Math.max(0, totalChecklist - (Number(r.ok) || 0))), PCF(pctOf(Number(r.ok) || 0))]);

        const views = [
            gmView('belum', 'Belum Tuntas', belumList.length > 0 ? tone(0) : tone(100), 'Seluruh Kelas yang Belum Tuntas', ['Materi', 'Tanggal Awal', 'Tanggal Selesai', 'Kelengkapan', 'Jml Kurang', 'Komponen yang Kurang'], [3, 4], barisBelum,
                ['Menampilkan seluruh kelas yang belum tuntas atau belum punya checklist.', 'Daftar kerja Customer Care untuk melengkapi persiapan.', 'Menyelesaikan 1 kelas menaikkan capaian KPI.']),
            gmView('semua', 'Semua Kelas', c, 'Seluruh Kelas Aktif Tahun ' + tahun, ['Materi', 'Tanggal Awal', 'Tanggal Selesai', 'Tgl Keperluan', 'Kelengkapan', 'Komponen Kurang', 'Status'], [4], barisSemua,
                ['Menampilkan seluruh kelas aktif tahun ' + tahun + '.', 'Memudahkan pencarian status persiapan tiap kelas.', 'Kelas tuntas jika seluruh komponen selesai.']),
            gmView('bulan', 'Per Bulan', c, 'Persiapan Kelas Tiap Bulan', ['Bulan', 'Kelas Aktif', 'Tuntas', 'Belum', 'Tanpa Checklist', '% Tuntas'], [1, 2, 3, 4, 5], barisBulan,
                ['Mengelompokkan kelas aktif menurut bulan mulai.', 'Melihat bulan dengan beban kelas tertinggi.', 'Semua bulan digabung menjadi angka KPI.']),
            gmView('utama', 'Komponen Utama', c, 'Kelengkapan Komponen Utama', ['Komponen', 'Selesai', 'Belum', '% Selesai'], [1, 2, 3], barisUtama,
                ['Menghitung kelengkapan 6 item utama checklist.', 'Menemukan item utama yang paling sering terlewat.', 'Item yang belum selesai menahan status tuntas.']),
            gmView('sub', 'Sub Komponen', c, 'Kelengkapan 15 Sub Komponen', ['Sub Komponen', 'Selesai', 'Belum', '% Selesai'], [1, 2, 3], barisSub,
                ['Menghitung kelengkapan 15 detail fasilitas dan logistik kelas.', 'Menemukan detail yang paling sering belum terpenuhi.', 'Semua sub komponen wajib selesai agar tuntas.']),
            viewMetode(c, {
                sumber: 'Data kelas aktif (RKM), ChecklistKeperluan, dan SubChecklistKeperluan.',
                periode: 'Kelas dengan tanggal mulai tahun ' + tahun + '.',
                masuk: NUM(totalKelas) + ' kelas aktif dan ' + NUM(totalChecklist) + ' checklist.',
                keluar: 'Kelas non-aktif tidak masuk penyebut.',
                kelompok: 'Per kelas, per bulan, per komponen utama, dan sub komponen.',
                rumus: 'Capaian = checklist tuntas ÷ seluruh kelas aktif × 100%.',
                hasil: NUM(tuntas) + ' ÷ ' + NUM(totalKelas) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function analisisKomplain(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const total = Number(d.total) || 0;
        const tepat = Number(d.tepat) || 0;
        const terlambat = Number(d.terlambat) || 0;
        const belum = Number(d.belum) || 0;
        const target = Number(d.target) || 0;
        const pr = (x) => (total > 0 ? (x / total) * 100 : 0);
        const pT = pr(tepat);
        const c = tone(skorOf(pT, target));
        const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        const DIST = {
            sama_hari: ['Selesai di hari yang sama', 'ok'],
            '1_hari': ['1 hari', 'warn'],
            '2_3_hari': ['2 – 3 hari', 'warn'],
            '4_7_hari': ['4 – 7 hari', 'bad'],
            lebih_7_hari: ['Lebih dari 7 hari', 'bad'],
            belum: ['Belum selesai', 'bad']
        };

        const LBLK = {
            total_db: ['Total komplain: hitung ulang langsung', 'num'],
            tepat_db: ['Komplain tepat waktu: hitung ulang langsung', 'num'],
            total_bulan: ['Total komplain: jumlah per bulan', 'num'],
            tepat_bulan: ['Komplain tepat waktu: jumlah per bulan', 'num'],
            total_hari: ['Total komplain: jumlah per hari', 'num'],
            persen: ['Persentase tepat waktu: hitung ulang', 'pc']
        };
        const LBLC = {
            belum_selesai: ['Komplain masih terbuka (belum selesai)', 'Belum memiliki tanggal selesai sehingga dihitung tidak tepat waktu.', 'masalah'],
            selesai_sebelum_masuk: ['Tanggal selesai lebih awal dari tanggal masuk', 'Perlu diperiksa kebenaran tanggal pada data komplain.', 'masalah'],
            durasi_lebih_7_hari: ['Komplain selesai lebih dari 7 hari', 'Menunjukkan hambatan penanganan yang berkepanjangan.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bulanMap = {};
        (d.per_bulan || []).forEach(b => { bulanMap[b.bulan] = b; });

        const gridBulan = BULAN.map((nm, i) => {
            const b = bulanMap[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 komplain</div></div></div>`;
            }
            const p = (b.tepat / b.total) * 100;
            const tipe = p >= target ? 'ok' : (p >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(p)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.tepat)}/${NUM(b.total)} tepat</div>
            </div></div>`;
        }).join('');

        const dist = d.distribusi || {};
        const distHtml = Object.keys(DIST).map((k, idx) => {
            const j = Number(dist[k]) || 0;
            const st = UX_ST[DIST[k][1]];
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">${DIST[k][0]}</span>
                <div><b style="color:${j > 0 ? st.text : '#64748b'};">${NUM(j)} komplain</b> <span class="text-muted">(${PCF(pr(j))})</span></div>
            </div>`;
        }).join('');

        const masalahList = d.masalah || [];
        const belumItems = masalahList.filter(m => m.status === 'belum').slice(0, 5).map(m => ({
            judul: `Komplain #${esc(m.id)} (belum selesai)`,
            ket: `Masuk ${TGLF(m.masuk)}${m.jam_masuk ? ' pukul ' + esc(m.jam_masuk) : ''}`,
            kanan: uxPill('Menunggu ' + NUM(m.umur) + ' hr', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ketepatan Penanganan Komplain per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(tepat)}</b> tepat waktu · <b>${NUM(terlambat)}</b> terlambat · <b>${NUM(belum)}</b> belum selesai · Rata-rata selesai <b>${f1(d.rata_durasi)} hari</b> (tercepat ${NUM(d.tercepat)} hr, terlama ${NUM(d.terlama)} hr).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Lama Penyelesaian</div><div class="ux-sub">Hanya yang selesai di hari yang sama yang dihitung tepat waktu.</div>${distHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('Antrean komplain belum selesai', 'Diurutkan dari yang paling lama menunggu penanganan.', belumItems, 'Tidak ada komplain yang masih terbuka saat ini.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const semuaList = d.semua_list || [];
        const stKomplain = (st) => st === 'tepat' ? { h: uxPill('Tepat Waktu', 'ok') } : (st === 'belum' ? { h: uxPill('Belum Selesai', 'bad') } : { h: uxPill('Terlambat', 'warn') });

        const barisSemua = semuaList.map(r => ['#' + r.id, TGLF(r.masuk), r.jam_masuk || '-', r.selesai ? TGLF(r.selesai) : '-', r.status === 'belum' ? NUM(r.umur) + ' hr (berjalan)' : NUM(r.durasi) + ' hr', stKomplain(r.status)]);
        const barisBelum = masalahList.filter(m => m.status === 'belum').map(m => ['#' + m.id, TGLF(m.masuk), m.jam_masuk || '-', NUM(m.umur) + ' hari', { h: uxPill('Belum Selesai', 'bad') }]);
        const barisTerlambat = masalahList.filter(m => m.status === 'terlambat').map(m => ['#' + m.id, TGLF(m.masuk), m.selesai ? TGLF(m.selesai) : '-', NUM(m.umur) + ' hari']);
        const barisBulan = (d.per_bulan || []).map(b => [namaBulan(b.bulan), NUM(b.total), NUM(b.tepat), NUM(b.terlambat), NUM(b.belum), PCF(b.total > 0 ? (b.tepat / b.total) * 100 : 0), f1(b.rata_durasi) + ' hr']);
        const barisHari = (d.per_hari || []).map(h => [HARI[h.hari - 1] || h.hari, NUM(h.total), NUM(h.tepat), NUM(h.terlambat ?? 0), NUM(h.belum ?? 0), h.total > 0 ? PCF((h.tepat / h.total) * 100) : '-']);
        const barisJam = (d.per_jam || []).map(j => [String(j.jam).padStart(2, '0') + ':00', NUM(j.total), NUM(j.tepat), NUM(j.terlambat), NUM(j.belum), j.total > 0 ? PCF((j.tepat / j.total) * 100) : '-']);
        const barisDist = Object.keys(DIST).map(k => [DIST[k][0], NUM(dist[k]), PCF(pr(Number(dist[k]) || 0))]);

        const views = [
            gmView('belum', 'Belum Selesai', belum > 0 ? tone(0) : tone(100), 'Komplain yang Belum Selesai', ['ID', 'Tgl Masuk', 'Jam Masuk', 'Umur', 'Status'], [], barisBelum,
                ['Menampilkan seluruh komplain yang masih terbuka.', 'Menjadi prioritas tindak lanjut tim Customer Care.', 'Setiap komplain terbuka menurunkan capaian KPI.']),
            gmView('semua', 'Semua Komplain', c, 'Seluruh Komplain Tahun ' + tahun, ['ID', 'Tgl Masuk', 'Jam Masuk', 'Tgl Selesai', 'Durasi / Umur', 'Status'], [], barisSemua,
                ['Menampilkan seluruh komplain tahun ' + tahun + '.', 'Memudahkan pencarian setiap tiket komplain.', 'Tepat waktu bila selesai di hari yang sama.']),
            gmView('terlambat', 'Terlambat Selesai', terlambat > 0 ? tone(65) : tone(100), 'Komplain Selesai Terlambat (> 0 hari)', ['ID', 'Tgl Masuk', 'Tgl Selesai', 'Durasi'], [], barisTerlambat,
                ['Menampilkan komplain yang selesai melewati hari masuk.', 'Menjadi bahan evaluasi keterlambatan.', 'Tidak dapat diubah statusnya, tetapi berguna untuk perbaikan proses.']),
            gmView('bulan', 'Per Bulan', c, 'Ketepatan Penanganan Tiap Bulan', ['Bulan', 'Total', 'Tepat', 'Terlambat', 'Belum', '% Tepat', 'Rata-rata'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan volume dan ketepatan komplain tiap bulan.', 'Melihat bulan dengan lonjakan komplain.', 'Seluruh bulan digabung menjadi angka KPI.']),
            gmView('hari', 'Per Hari', c, 'Komplain Menurut Hari Masuk', ['Hari', 'Total', 'Tepat', 'Terlambat', 'Belum', '% Tepat'], [1, 2, 3, 4, 5], barisHari,
                ['Mengelompokkan komplain menurut hari dalam seminggu.', 'Melihat hari tersibuk.', 'Tidak mengubah angka KPI.']),
            gmView('jam', 'Per Jam Masuk', c, 'Ketepatan Menurut Jam Masuk', ['Jam Masuk', 'Total', 'Tepat', 'Terlambat', 'Belum', '% Tepat'], [1, 2, 3, 4, 5], barisJam,
                ['Mengelompokkan komplain menurut jam masuk.', 'Melihat apakah komplain sore lebih sulit selesai di hari yang sama.', 'Tidak mengubah angka KPI.']),
            gmView('distribusi', 'Sebaran Durasi', c, 'Distribusi Lama Penyelesaian', ['Kelompok Durasi', 'Jumlah', 'Persentase'], [1, 2], barisDist,
                ['Mengelompokkan komplain menurut lama penyelesaian.', 'Hanya selesai di hari yang sama yang dihitung tepat waktu.']),
            viewMetode(c, {
                sumber: 'Data KomplainPeserta (tanggal masuk dan tanggal selesai).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' komplain (' + NUM(tepat) + ' tepat, ' + NUM(terlambat) + ' terlambat, ' + NUM(belum) + ' belum selesai).',
                keluar: 'Tidak ada data yang dikecualikan.',
                kelompok: 'Per bulan, hari, jam masuk, dan durasi.',
                rumus: 'Tepat waktu = tanggal selesai sama dengan tanggal masuk. Capaian = tepat waktu ÷ total × 100%.',
                hasil: NUM(tepat) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(pT) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: DRIVER / KENDARAAN
    // ======================================================================

    // Perbaikan kendaraan: kartu stat + bar status + antrean
    function analisisPerbaikanKendaraan(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0, progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0, selesai = Number(d.selesai) || 0, belum = Number(d.belum) || 0;
        const tahun = Number(d.tahun) || 0;
        const c = tone(skorOf(progress, target));
        const perStatus = d.per_status || {};
        const perBulan = d.per_bulan || {};
        const antreanList = d.antrean || [];
        const semuaList = d.semua_perbaikan || [];

        const LBLK = {
            total_status: ['Total perbaikan: per status dibanding total', 'num'],
            total_bulan: ['Total perbaikan: per bulan dibanding total', 'num'],
            selesai_bulan: ['Perbaikan selesai: per bulan dibanding total', 'num'],
            antrean_count: ['Belum selesai: daftar antrean dibanding total - selesai', 'num'],
            persen: ['Persentase selesai: hitung ulang', 'pc']
        };
        const LBLC = {
            belum_selesai: ['Perbaikan belum berstatus Selesai', 'Menurunkan persentase penyelesaian perbaikan kendaraan.', belum > 0 ? 'masalah' : 'info'],
            antrean_lama_30: ['Perbaikan belum selesai lebih dari 30 hari', 'Perlu tindak lanjut segera agar tidak menumpuk.', 'masalah'],
            status_kosong: ['Data perbaikan dengan status kosong', 'Dihitung belum selesai.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const gridBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 data</div></div></div>`;
            }
            const pp = (v.selesai / v.total) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.selesai)}/${NUM(v.total)} selesai</div>
            </div></div>`;
        }).join('');

        const keys = Object.keys(perStatus);
        const statusHtml = keys.map((k, idx) => `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
            <span class="fw-semibold text-dark">${esc(k)}</span>
            <div><b>${NUM(perStatus[k])}</b> <span class="text-muted">(${total > 0 ? PCF((perStatus[k] / total) * 100) : '-'})</span></div>
        </div>`).join('') || '<div class="small text-muted">Belum ada data status perbaikan.</div>';

        const tindakanItems = antreanList.slice(0, 5).map(r => ({
            judul: `Perbaikan #${esc(r.id)} · Status: ${esc(r.status)}`,
            ket: `Dicatat ${TGLF(r.dibuat)}`,
            kanan: uxPill('Menunggu ' + NUM(r.umur) + ' hr', r.umur > 30 ? 'bad' : 'warn')
        }));

        const lama30 = antreanList.filter(r => r.umur > 30).length;
        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Penyelesaian Perbaikan Kendaraan per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(selesai)}</b> selesai · <b>${NUM(belum)}</b> belum selesai (dari ${NUM(total)} perbaikan)${lama30 > 0 ? ' · <span class="text-danger fw-semibold">' + NUM(lama30) + ' menunggu > 30 hari</span>' : ''}.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Status Perbaikan</div><div class="ux-sub">Porsi setiap status perbaikan tahun ${tahun}.</div>${statusHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Perbaikan paling lama menunggu', 'Prioritas tindak lanjut agar antrean bengkel tidak menumpuk.', tindakanItems, 'Seluruh perbaikan kendaraan sudah selesai.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisAntrean = antreanList.map(r => ['#' + r.id, r.status, TGLF(r.dibuat), NUM(r.umur) + ' hari', { h: uxPill(r.umur > 30 ? 'Lama (> 30 hr)' : 'Dalam antrean', r.umur > 30 ? 'bad' : 'warn') }]);
        const barisSemua = semuaList.map(r => ['#' + r.id, r.status, TGLF(r.dibuat), NUM(r.umur) + ' hari', { h: uxPill(r.selesai ? 'Selesai' : 'Belum selesai', r.selesai ? 'ok' : 'bad') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(v.total), NUM(v.selesai), NUM(v.total - v.selesai), v.total > 0 ? PCF((v.selesai / v.total) * 100) : '-'];
        });
        const barisStatus = keys.map(k => [k, NUM(perStatus[k]), total > 0 ? PCF((perStatus[k] / total) * 100) : '-']);

        const views = [
            gmView('antrean', 'Belum Selesai', belum > 0 ? tone(0) : tone(100), 'Seluruh Perbaikan yang Belum Selesai (terlama di atas)', ['ID', 'Status', 'Tanggal Dibuat', 'Umur', 'Prioritas'], [3], barisAntrean,
                ['Menampilkan seluruh perbaikan yang belum berstatus Selesai.', 'Menyelesaikan 1 perbaikan menaikkan capaian sebesar ' + (total > 0 ? PCF(100 / total) : '-') + '.']),
            gmView('semua', 'Semua Perbaikan', c, 'Daftar Lengkap Perbaikan Kendaraan', ['ID', 'Status', 'Tanggal Dibuat', 'Umur', 'Keterangan'], [3], barisSemua,
                ['Menampilkan seluruh ' + NUM(total) + ' catatan perbaikan kendaraan tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Penyelesaian Perbaikan Tiap Bulan', ['Bulan', 'Total', 'Selesai', 'Belum Selesai', '% Selesai'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan jumlah perbaikan masuk dan selesai tiap bulan.']),
            gmView('status', 'Per Status', NT, 'Sebaran Status Perbaikan', ['Status', 'Jumlah', 'Porsi'], [1, 2], barisStatus,
                ['Mengelompokkan seluruh perbaikan menurut statusnya.']),
            viewMetode(c, {
                sumber: 'Data perbaikanKendaraan.',
                periode: 'Tahun ' + tahun + (d.untuk_person ? ', khusus karyawan ini.' : ', seluruh data.'),
                masuk: NUM(total) + ' catatan perbaikan.',
                keluar: 'Tidak ada data yang dikecualikan.',
                kelompok: 'Per status, per bulan, dan antrean belum selesai.',
                rumus: 'Capaian = perbaikan berstatus Selesai ÷ total perbaikan × 100%.',
                hasil: NUM(selesai) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // Kontrol transportasi: strip minggu + ringkasan bulanan + rincian minggu & transaksi
    function analisisKontrolTransportasi(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0, progress = Number(d.progress) || 0;
        const c = tone(skorOf(progress, target));
        const minggu = d.minggu || [];
        const perBulan = d.per_bulan || [];
        const daftarBiaya = d.daftar_biaya || [];
        const totalMinggu = Number(d.total_minggu) || 0;
        const aman = Number(d.aman) || 0;
        const lewatJml = Number(d.lewat) || 0;

        const LBLK = {
            total_minggu: ['Total minggu: per bulan dibanding total', 'num'],
            minggu_aman: ['Minggu aman: per bulan dibanding total', 'num'],
            total_item_biaya: ['Jumlah catatan biaya: per bulan dibanding total', 'num'],
            persen: ['Persentase minggu aman: hitung ulang', 'pc']
        };
        const LBLC = {
            minggu_lewat_budget: ['Minggu dengan pengeluaran melewati budget', 'Langsung menurunkan persentase capaian KPI.', lewatJml > 0 ? 'masalah' : 'info'],
            minggu_tanpa_budget: ['Minggu aktif tanpa nilai budget awal/tambahan', 'Periksa pengaturan budget mingguan.', 'masalah'],
            tanpa_pickup_spj: ['Catatan biaya tanpa relasi Pickup Driver maupun SPJ', 'Perlu diperiksa sumber pencatatan biayanya.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.minggu) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 mgg</div></div></div>`;
            }
            const tipe = b.lewat === 0 ? 'ok' : (b.aman >= b.lewat ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${NUM(b.aman)}/${NUM(b.minggu)}</div>
                <div class="text-muted" style="font-size:.7rem;">${RPS(b.terpakai)}</div>
            </div></div>`;
        }).join('');

        const tindakanItems = minggu.filter(m => !m.aman).sort((x, y) => x.sisa - y.sisa).slice(0, 5).map(m => ({
            judul: `Minggu mulai ${TGLF(m.mulai)} (${NUM(m.jumlah_item)} catatan biaya)`,
            ket: `Terpakai <b>${RPF(m.terpakai)}</b> dari budget <b>${RPF(m.budget)}</b>`,
            kanan: uxPill('Lewat ' + RPF(Math.abs(m.sisa)), 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kendali Budget Transportasi per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(aman)}</b> minggu aman · <b>${NUM(lewatJml)}</b> minggu lewat budget (dari ${NUM(totalMinggu)} minggu) · Total terpakai <b>${RPF(d.total_terpakai)}</b> dari budget <b>${RPF(d.total_budget)}</b> (sisa bersih <b>${RPF(d.total_sisa)}</b>).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Minggu paling melewati budget', 'Minggu dengan selisih pengeluaran terbesar di atas budget.', tindakanItems, 'Seluruh minggu berada di dalam batas budget.')}`;

        const barisLewat = minggu.filter(m => !m.aman).sort((x, y) => x.sisa - y.sisa).map(m => [TGLF(m.mulai), NUM(m.jumlah_item), RPF(m.budget_awal), RPF(m.tambahan), RPF(m.budget), RPF(m.terpakai), RPF(m.sisa)]);
        const barisSemua = minggu.map(m => [TGLF(m.mulai), NUM(m.jumlah_item), RPF(m.budget), RPF(m.terpakai), RPF(m.sisa), { h: uxPill(m.aman ? 'Aman' : 'Lewat', m.aman ? 'ok' : 'bad') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(b.minggu), NUM(b.aman), NUM(b.lewat), NUM(b.item), RPF(b.budget), RPF(b.terpakai), RPF(b.sisa)];
        });
        const barisBiaya = daftarBiaya.map(r => ['#' + r.id, TGLF(r.tanggal), TGLF(r.minggu), { h: uxPill(r.ada_pickup ? 'Ada' : 'Tidak', r.ada_pickup ? 'ok' : 'net') }, { h: uxPill(r.ada_spj ? 'Ada' : 'Tidak', r.ada_spj ? 'ok' : 'net') }]);

        const views = [
            gmView('lewat', 'Minggu Lewat Budget', lewatJml > 0 ? tone(0) : tone(100), 'Minggu yang Melewati Budget (selisih terbesar di atas)', ['Minggu Mulai', 'Item', 'Budget Awal', 'Tambahan', 'Total Budget', 'Terpakai', 'Selisih'], [1, 2, 3, 4, 5, 6], barisLewat,
                ['Menampilkan seluruh minggu dengan sisa budget negatif.']),
            gmView('minggu', 'Seluruh Minggu', c, 'Ringkasan Budget Seluruh Minggu', ['Minggu Mulai', 'Item', 'Total Budget', 'Terpakai', 'Sisa', 'Status'], [1, 2, 3, 4], barisSemua,
                ['Menampilkan seluruh minggu yang memiliki catatan biaya tahun ' + tahun + '.']),
            gmView('bulan', 'Per Bulan', c, 'Pengeluaran Transportasi Tiap Bulan', ['Bulan', 'Minggu', 'Aman', 'Lewat', 'Item', 'Total Budget', 'Terpakai', 'Sisa'], [1, 2, 3, 4, 5, 6, 7], barisBulan,
                ['Mengelompokkan minggu berdasarkan bulan tanggal mulai minggu.']),
            gmView('biaya', 'Daftar Catatan Biaya', NT, 'Seluruh Catatan Biaya Transportasi', ['ID', 'Tanggal', 'Minggu Mulai', 'Pickup Driver', 'SPJ'], [], barisBiaya,
                ['Menampilkan seluruh ' + NUM(daftarBiaya.length) + ' catatan biaya transportasi tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Data BiayaTransportasiDriver dan perhitungan budget operasional.',
                periode: 'Tahun ' + tahun + (d.untuk_person ? ', khusus karyawan ini.' : ', seluruh data.'),
                masuk: NUM(d.jumlah_biaya) + ' catatan biaya dalam ' + NUM(totalMinggu) + ' minggu aktif.',
                keluar: 'Minggu tanpa catatan biaya tidak dihitung.',
                kelompok: 'Per minggu, per bulan, dan per catatan biaya.',
                rumus: 'Minggu aman bila sisa budget ≥ 0. Capaian = minggu aman ÷ total minggu × 100%.',
                hasil: NUM(aman) + ' ÷ ' + NUM(totalMinggu) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // Kondisi kendaraan: baris bulan berisi sel mingguan + audit lengkap
    function analisisKondisiKendaraan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0, progress = Number(d.progress) || 0;
        const minggu = d.minggu || [];
        const perBulan = d.per_bulan || [];
        const daftarLaporan = d.daftar_laporan || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_minggu: ['Total minggu: per bulan dibanding total', 'num'],
            minggu_tepat: ['Minggu ada laporan: per bulan dibanding total', 'num'],
            persen: ['Persentase mingguan: hitung ulang', 'pc']
        };
        const LBLC = {
            minggu_kosong: ['Minggu tanpa laporan kondisi kendaraan', 'Langsung menurunkan persentase kepatuhan mingguan.', Number(d.tidak) > 0 ? 'masalah' : 'info'],
            laporan_di_libur: ['Laporan yang jatuh pada hari libur nasional', 'Dikecualikan dari perhitungan sesuai aturan.', 'info'],
            tanpa_tanggal: ['Catatan tanpa tanggal pemeriksaan', 'Tidak masuk ke perhitungan minggu mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.minggu) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 mgg</div></div></div>`;
            }
            const pp = (b.tepat / b.minggu) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${NUM(b.tepat)}/${NUM(b.minggu)}</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.laporan)} laporan</div>
            </div></div>`;
        }).join('');

        const tindakanItems = minggu.filter(m => !m.ada).slice().reverse().slice(0, 5).map(m => ({
            judul: `Minggu ${TGLF(m.mulai)} – ${TGLF(m.akhir)}`,
            ket: 'Tidak ada laporan pemeriksaan kondisi kendaraan pada minggu ini.',
            kanan: uxPill('Kosong', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepatuhan Laporan Kondisi Kendaraan per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(d.tepat)}</b> minggu ada laporan · <b>${NUM(d.tidak)}</b> minggu kosong (dari ${NUM(d.total_minggu)} minggu) · Total <b>${NUM(d.total_report)}</b> laporan valid (${TGLF(d.laporan_pertama)} s.d. ${TGLF(d.diperiksa_sampai)}).</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        ${uxTindakan('5 Minggu kosong terbaru tanpa laporan', 'Pastikan pemeriksaan kondisi kendaraan diisi minimal 1 kali setiap minggu.', tindakanItems, 'Seluruh minggu yang diperiksa sudah memiliki laporan.')}`;

        const barisKosong = minggu.filter(m => !m.ada).map(m => [TGLF(m.mulai), TGLF(m.akhir)]);
        const barisSemuaMinggu = minggu.map((m, idx) => [NUM(idx + 1), TGLF(m.mulai), TGLF(m.akhir), NUM(m.jumlah), { h: uxPill(m.ada ? 'Ada laporan' : 'Kosong', m.ada ? 'ok' : 'bad') }]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.minggu), NUM(b.tepat), NUM(b.kosong), NUM(b.laporan), b.minggu > 0 ? PCF((b.tepat / b.minggu) * 100) : '-'];
        });
        const barisLaporan = daftarLaporan.map(r => ['#' + r.id, TGLF(r.tanggal), TGLF(r.minggu_mulai)]);

        const views = [
            gmView('kosong', 'Minggu Kosong', Number(d.tidak) > 0 ? tone(0) : tone(100), 'Minggu Tanpa Laporan Kondisi Kendaraan', ['Mulai Minggu', 'Akhir Minggu'], [], barisKosong,
                ['Menampilkan seluruh minggu tanpa laporan kondisi kendaraan.']),
            gmView('minggu', 'Semua Minggu', c, 'Daftar Seluruh Minggu yang Diperiksa', ['Minggu Ke', 'Mulai', 'Akhir', 'Jumlah Laporan', 'Status'], [0, 3], barisSemuaMinggu,
                ['Menampilkan seluruh ' + NUM(d.total_minggu) + ' minggu yang diperiksa.']),
            gmView('bulan', 'Per Bulan', c, 'Rekap Kepatuhan Mingguan Tiap Bulan', ['Bulan', 'Minggu', 'Tepat', 'Kosong', 'Total Laporan', '% Tepat'], [1, 2, 3, 4, 5], barisBulan,
                ['Mengelompokkan minggu berdasarkan bulan tanggal mulai.']),
            gmView('laporan', 'Daftar Laporan', NT, 'Seluruh Laporan Kondisi Kendaraan Valid', ['ID', 'Tanggal Pemeriksaan', 'Minggu Mulai'], [], barisLaporan,
                ['Menampilkan seluruh ' + NUM(daftarLaporan.length) + ' laporan valid.']),
            viewMetode(c, {
                sumber: 'Data KondisiKendaraan dan HariLibur tahun ' + tahun + '.',
                periode: TGLF(d.laporan_pertama) + ' s.d. ' + TGLF(d.diperiksa_sampai) + '.',
                masuk: NUM(d.total_report) + ' laporan pada ' + NUM(d.total_minggu) + ' minggu.',
                keluar: 'Laporan pada hari libur nasional tidak dihitung.',
                kelompok: 'Per minggu, per bulan, dan daftar laporan.',
                rumus: 'Capaian = minggu ada laporan ÷ total minggu × 100%.',
                hasil: NUM(d.tepat) + ' ÷ ' + NUM(d.total_minggu) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // Feedback kenyamanan berkendara: sebaran skor horizontal + tren + tabel lengkap
    function analisisFeedbackBerkendara(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0, progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const puas = Number(d.puas) || 0;
        const tidak = Number(d.tidak) || 0;
        const tahun = Number(d.tahun) || 0;
        const seb = d.sebaran || {};
        const sb = d.sumber || {};
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_sebaran: ['Jumlah responden: sebaran skor dibanding total', 'num'],
            total_bulan: ['Jumlah responden: per bulan dibanding total', 'num'],
            puas_bulan: ['Responden puas: per bulan dibanding total', 'num'],
            persen: ['Persentase puas: hitung ulang', 'pc']
        };
        const LBLC = {
            responden_belum_puas: ['Responden dengan skor P8 < 3,5', 'Tidak terhitung sebagai responden puas.', 'info'],
            bukan_angka: ['Entri P8 bernilai non-numerik', 'Dilewati dari perhitungan KPI.', 'masalah'],
            p8_kosong: ['Penilaian tahun ini dengan P8 kosong', 'Tidak dihitung sebagai responden kenyamanan berkendara.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const gridBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 resp</div></div></div>`;
            }
            const pp = Number(b.pct) || 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.puas)}/${NUM(b.total)} puas</div>
            </div></div>`;
        }).join('');

        const sebaranHtml = [4, 3, 2, 1].map((k, idx) => {
            const n = Number(seb[k]) || 0;
            const isPuas = k >= 4;
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <span class="fw-semibold text-dark">Skor ${k} ${isPuas ? '<span class="text-success">(Puas)</span>' : '<span class="text-danger">(Belum puas)</span>'}</span>
                <div><b>${NUM(n)}</b> <span class="text-muted">(${total > 0 ? PCF((n / total) * 100) : '-'})</span></div>
            </div>`;
        }).join('');

        const bulanRendah = (d.per_bulan || []).filter(b => Number(b.pct) < target).sort((x, y) => x.pct - y.pct).slice(0, 5).map(b => ({
            judul: `Bulan ${esc(namaBulan(b.bulan))}`,
            ket: `${NUM(b.tidak)} dari ${NUM(b.total)} responden belum puas · Rata-rata skor ${f1(b.avg)} / 4`,
            kanan: uxPill(PCF(b.pct), Number(b.pct) < target * 0.8 ? 'bad' : 'warn')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepuasan Kenyamanan Berkendara per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(puas)}</b> puas (≥ 3,5) · <b>${NUM(tidak)}</b> belum puas dari <b>${NUM(total)}</b> responden · Rata-rata skor <b>${f1(d.rata)} / 4</b>.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Sebaran Skor Penilaian (Skala 1–4)</div><div class="ux-sub">Batas puas kenyamanan berkendara adalah skor ≥ 3,5.</div>${sebaranHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('Bulan dengan kepuasan di bawah target', 'Urutan bulan yang perlu dievaluasi kenyamanan berkendaranya.', bulanRendah, 'Seluruh bulan yang ada penilaiannya sudah mencapai target.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.puas), NUM(b.tidak), f1(b.avg), PCF(b.pct)];
        });
        const barisSebaran = [4, 3, 2, 1].map(k => {
            const n = Number(seb[k]) || 0;
            return ['Skor ' + k, NUM(n), total > 0 ? PCF((n / total) * 100) : '-', { h: uxPill(k >= 4 ? 'Puas (≥ 3,5)' : 'Belum puas (< 3,5)', k >= 4 ? 'ok' : 'bad') }];
        });
        const barisResponden = (d.daftar_responden || []).map(r => [
            r.tanggal_awal ? TGLF(r.tanggal_awal) : '-',
            r.tanggal_akhir ? TGLF(r.tanggal_akhir) : '-',
            r.nama_materi || '-',
            r.perusahaan || '-',
            NUM(r.jumlah_peserta ?? 1),
            f1(r.skor) + ' / 4',
            { h: uxPill(r.puas ? 'Puas' : 'Belum puas', r.puas ? 'ok' : 'bad') }
        ]);
        const barisSumber = [
            ['Seluruh penilaian tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['P8 valid numerik (dipakai KPI)', NUM(sb.valid), { h: uxPill('Ya', 'ok') }],
            ['P8 kosong', NUM(sb.kosong), { h: uxPill('Tidak', 'net') }],
            ['P8 bukan angka', NUM(sb.bukan_angka), { h: uxPill('Tidak', 'net') }]
        ];

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Kepuasan Kenyamanan Berkendara Tiap Bulan', ['Bulan', 'Responden', 'Puas', 'Belum Puas', 'Rata-rata', '% Puas'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan jumlah responden, rata-rata skor, dan persentase puas tiap bulan.']),
            gmView('responden', 'Feedback per Kelas', c, 'Penilaian Gabungan per Kelas (skor terendah di atas)', ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Perusahaan', 'Peserta', 'Skor P8', 'Status'], [4, 5], barisResponden,
                ['Feedback dengan materi dan tanggal awal kelas yang sama digabung menjadi satu baris (' + NUM(total) + ' responden total).']),
            gmView('sebaran', 'Sebaran Skor', c, 'Distribusi Skor (Skala 1–4)', ['Skor', 'Responden', 'Porsi', 'Kategori'], [1, 2], barisSebaran,
                ['Batas puas kenyamanan berkendara adalah skor ≥ 3,5.']),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            viewMetode(c, {
                sumber: 'Penilaian kenyamanan berkendara (P8) pada survei peserta.',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' responden dengan nilai numerik.',
                keluar: NUM(sb.kosong) + ' kosong dan ' + NUM(sb.bukan_angka) + ' bukan angka.',
                kelompok: 'Per bulan dan sebaran skor 1–4.',
                rumus: 'Capaian = responden skor ≥ 3,5 ÷ seluruh responden valid × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // ANALISIS: OFFICE BOY
    // ======================================================================

    function tampilDataBulan(kartu) {
        const { uid, bulan } = kartu.dataset;
        const panelEl = document.getElementById(uid + '-detail');
        const info = OB_BULAN[uid];
        if (!panelEl || !info) return;

        document.querySelectorAll(`.ob-bulan[data-uid="${uid}"]`).forEach((el) => {
            el.style.outline = '';
        });
        kartu.style.outline = '3px solid #1e293b';

        const list = info.data[bulan] || [];
        const puas = list.filter((r) => r.puas).length;
        const judul = namaBulan(bulan) + ' ' + bulan.slice(0, 4);

        const kolom = ['No', 'Tanggal Isi', 'Materi', 'Perusahaan', 'Tanggal Awal Kelas', 'Tanggal Selesai Kelas'].concat(info.aspek, ['Rata-rata', 'Status', 'Kesan', 'Saran']);

        const baris = list.map((r, i) =>
            [i + 1, TGLF(r.tanggal), r.materi, r.perusahaan || '-', TGLF(r.tanggal_kelas), TGLF(r.tanggal_akhir)]
                .concat(r.nilai.map((v) => (v > 0 ? NUM(v) : '-')))
                .concat([f1(r.rata), r.puas ? 'Puas' : 'Belum puas', r.kesan || '-', r.saran || '-']),
        );

        panelEl.innerHTML = `<div class="bg-white border rounded-4 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="fw-semibold">Data penilaian ${esc(judul)}</div>
                    <div class="small text-muted">${NUM(puas)} dari ${NUM(list.length)} peserta puas</div>
                </div>
                <button type="button" class="btn-close ob-bulan-tutup" data-uid="${uid}" aria-label="Tutup"></button>
            </div>
            ${tabelBesar(kolom, baris, [], 460)}
        </div>`;

        panelEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    document.addEventListener('click', (e) => {
        const kartu = e.target.closest('.ob-bulan');
        if (kartu) {
            tampilDataBulan(kartu);
            return;
        }

        const tutup = e.target.closest('.ob-bulan-tutup');
        if (tutup) {
            const uid = tutup.dataset.uid;
            document.getElementById(uid + '-detail').innerHTML = '';
            document.querySelectorAll(`.ob-bulan[data-uid="${uid}"]`).forEach((el) => {
                el.style.outline = '';
            });
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const kartu = e.target.closest('.ob-bulan');
        if (kartu) {
            e.preventDefault();
            tampilDataBulan(kartu);
        }
    });

    function analisisObKebersihan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const puas = Number(d.puas) || 0;
        const batas = Number(d.batas) || 3.5;
        const kurang = Number(d.kurang_puas) || 0;
        const aspek = d.aspek || [];
        const perBulan = d.per_bulan || {};
        const kelas = d.per_kelas || [];
        const c = tone(skorOf(progress, target));
        const tercapai = progress >= target;
        const NAMA = {};
        aspek.forEach(x => { NAMA[x.kunci] = x.label || x.kunci; });

        const LBLK = {
            total_db: ['Jumlah peserta: hitung ulang langsung', 'num'],
            total_bulan: ['Jumlah peserta: per bulan', 'num'],
            total_kelas: ['Jumlah peserta: per kelas', 'num'],
            puas_bulan: ['Peserta puas: per bulan', 'num'],
            persen: ['Persentase puas: hitung ulang', 'pc']
        };
        const LBLC = {
            semua_kosong: ['Peserta tidak mengisi satu pun aspek', 'Tetap dihitung skor terendah (1) sehingga dianggap belum puas.', 'masalah'],
            sebagian_kosong: ['Peserta mengosongkan sebagian aspek', 'Aspek kosong dihitung 0 sebelum rata-rata dibatasi minimal 1.', 'info'],
            tanpa_kelas: ['Penilaian tanpa data kelas', 'Tetap dihitung di KPI, tetapi tidak bisa ditelusuri ke kelas.', 'info'],
            luar_skala: ['Jawaban bernilai di atas 4', 'Nilai dibatasi maksimal 4 saat dihitung.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const uidBln = 'bl' + Math.random().toString(36).slice(2, 8);
        OB_BULAN[uidBln] = { data: d.data_per_bulan || {}, aspek: aspek.map(x => NAMA[x.kunci] || x.kunci) };

        const gridBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b || !b.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 resp</div></div></div>`;
            }
            const pp = (b.puas / b.total) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="ob-bulan p-2 rounded-3 border text-center h-100" data-uid="${uidBln}" data-bulan="${bulanKey(tahun, i + 1)}" role="button" tabindex="0" style="cursor:pointer;border-bottom:3px solid ${st.solid}!important;" title="Klik untuk melihat rincian penilaian ${nm}">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(b.puas)}/${NUM(b.total)} puas</div>
            </div></div>`;
        }).join('');

        const aspekHtml = aspek.map((x, idx) => {
            const dj = Number(x.dijawab) || 0;
            const pb = dj > 0 ? (Number(x.baik) / dj) * 100 : 0;
            const rata = Number(x.rata) || 0;
            const tipe = rata >= batas ? 'ok' : (rata >= 3.0 ? 'warn' : 'bad');
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div><span class="fw-semibold text-dark">${esc(NAMA[x.kunci] || x.kunci)}</span> <span class="text-muted">(${Math.round(pb)}% nilai baik · ${NUM(x.kosong)} kosong)</span></div>
                <div class="text-end">${uxPill(NUM(rata) + ' / 4', tipe)}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data aspek penilaian.</div>';

        const tindakanItems = kelas.filter(k => Number(k.avg) < batas).slice(0, 5).map(k => ({
            judul: `${esc(k.materi || 'Tanpa nama materi')}${k.perusahaan && k.perusahaan !== '-' ? ' · ' + esc(k.perusahaan) : ''}`,
            ket: `${k.tanggal ? TGLF(k.tanggal) + (k.tanggal_akhir ? ' s.d. ' + TGLF(k.tanggal_akhir) : '') : '-'} · ${NUM(k.puas)} dari ${NUM(k.total)} peserta puas`,
            kanan: uxPill('Skor ' + f1(k.avg) + '/4', 'bad')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kepuasan Kebersihan & Kenyamanan per Bulan (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(puas)}</b> dari <b>${NUM(total)}</b> peserta puas (rata-rata 5 aspek ≥ ${NUM(batas)}/4) · ${tercapai ? 'Target ' + PCF(target) + ' tercapai.' : 'Perlu sekitar <b>' + NUM(kurang) + '</b> peserta puas lagi.'} Klik bulan untuk melihat rincian responden.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div id="${uidBln}-detail"></div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Nilai 5 Aspek Kebersihan & Kenyamanan</div><div class="ux-sub">Batas puas: rata-rata ≥ ${NUM(batas)} dari skala 4.</div>${aspekHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Kelas dengan nilai kebersihan terendah', 'Kelas yang rata-rata penilaiannya berada di bawah batas puas.', tindakanItems, 'Seluruh kelas mendapat rata-rata penilaian di atas batas puas.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisKelas = kelas.map(k => [
            k.tanggal ? TGLF(k.tanggal) : '-',
            k.tanggal_akhir ? TGLF(k.tanggal_akhir) : '-',
            k.materi,
            k.perusahaan || '-',
            NUM(k.total),
            NUM(k.puas),
            PCF(k.total > 0 ? (k.puas / k.total) * 100 : 0),
            f1(k.avg) + ' / 4',
            { h: uxPill(k.avg >= batas ? 'Puas' : 'Belum puas', k.avg >= batas ? 'ok' : 'bad') }
        ]);
        const barisBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.puas), NUM(b.total - b.puas), PCF((b.puas / b.total) * 100), f1(b.avg)];
        });
        const barisAspek = aspek.map(x => {
            const dj = Number(x.dijawab) || 0;
            return [NAMA[x.kunci] || x.kunci, NUM(dj), NUM(x.kosong), NUM(x.baik), dj > 0 ? PCF((x.baik / dj) * 100) : '-', f1(x.rata), { h: uxPill(Number(x.rata) >= batas ? 'Di atas batas' : 'Di bawah batas', Number(x.rata) >= batas ? 'ok' : 'bad') }];
        });

        const views = [
            gmView('aspek', 'Per Aspek', c, 'Nilai Tiap Aspek', ['Aspek', 'Peserta Mengisi', 'Tidak Mengisi', 'Menilai Baik', '% Menilai Baik', 'Rata-rata', 'Status'], [1, 2, 3, 4, 5], barisAspek,
                ['Menampilkan hasil aspek kebersihan dan kenyamanan secara lengkap.']),
            gmView('kelas', 'Per Kelas', c, 'Penilaian Tiap Kelas (rata-rata terendah di atas)', ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Perusahaan', 'Peserta', 'Puas', '% Puas', 'Rata-rata', 'Status'], [4, 5, 6, 7], barisKelas,
                ['Menampilkan seluruh kelas beserta jumlah peserta yang puas.']),
            gmView('bulan', 'Per Bulan', c, 'Penilaian Tiap Bulan', ['Bulan', 'Peserta', 'Puas', 'Belum Puas', '% Puas', 'Rata-rata'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan jumlah peserta puas dan belum puas tiap bulan.']),
            viewMetode(c, {
                sumber: 'Penilaian peserta pada kelompok Fasilitas (kebersihan dan kenyamanan).',
                periode: 'Tahun ' + tahun + '.',
                masuk: NUM(total) + ' peserta (termasuk penilaian tanpa data kelas).',
                keluar: 'Tidak ada yang dikecualikan.',
                kelompok: 'Per aspek, per bulan, dan per kelas.',
                rumus: 'Nilai peserta = rata-rata lima aspek (skala 1–4). Puas bila ≥ ' + NUM(batas) + '. Capaian = puas ÷ total × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    function tampilTugasHari(kotak) {
        const uid = kotak.dataset.uid;
        const tgl = kotak.dataset.tgl;
        const panelEl = document.getElementById(uid + '-detail');
        if (!panelEl) return;

        document.querySelectorAll(`.ob-hari[data-uid="${uid}"]`).forEach((el) => {
            el.style.outline = '';
        });
        kotak.style.outline = '3px solid #1e293b';

        const list = (OB_HARI[uid] || {})[tgl] || [];
        const selesai = list.filter((t) => t.selesai).length;

        const baris = list.map((t, i) => [
            i + 1,
            t.kategori,
            t.ob,
            t.tipe,
            t.turunan || '-',
            TGLF(t.deadline),
            { h: chip(t.selesai ? 'Selesai' : 'Belum selesai', tone(t.selesai ? 100 : 0)) },
            { h: t.foto ? `<a href="/storage/${esc(t.foto)}" target="_blank" rel="noopener">Lihat foto</a>` : '<span class="text-muted">-</span>' },
        ]);

        panelEl.innerHTML = `<div class="bg-white border rounded-4 p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="fw-semibold">Daftar tugas ${TGLF(tgl)}</div>
                    <div class="small text-muted">${selesai} dari ${list.length} tugas selesai</div>
                </div>
                <button type="button" class="btn-close ob-tutup" data-uid="${uid}" aria-label="Tutup"></button>
            </div>
            ${tabelBesar(['No', 'Tugas', 'Karyawan', 'Tipe', 'Shift', 'Deadline', 'Status', 'Bukti'], baris, [], 420)}
        </div>`;

        panelEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    document.addEventListener('click', (e) => {
        const kotak = e.target.closest('.ob-hari');
        if (kotak) {
            tampilTugasHari(kotak);
            return;
        }

        const tutup = e.target.closest('.ob-tutup');
        if (tutup) {
            const uid = tutup.dataset.uid;
            document.getElementById(uid + '-detail').innerHTML = '';
            document.querySelectorAll(`.ob-hari[data-uid="${uid}"]`).forEach((el) => {
                el.style.outline = '';
            });
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const kotak = e.target.closest('.ob-hari');
        if (kotak) {
            e.preventDefault();
            tampilTugasHari(kotak);
        }
    });

    function analisisObTugas(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const total = Number(d.total) || 0;
        const selesai = Number(d.selesai) || 0;
        const foto = Number(d.selesai_foto) || 0;
        const tanpaFoto = Number(d.selesai_tanpa_foto) || 0;
        const belum = Number(d.belum) || 0;
        const lewat = Number(d.belum_lewat) || 0;
        const perBulan = d.per_bulan || {};
        const perHari = d.per_hari || {};
        const orang = d.per_karyawan || [];
        const kategori = d.per_kategori || [];
        const perTipe = d.per_tipe || {};
        const belumList = d.belum_list || [];
        const fotoList = d.tanpa_foto_list || [];
        const c = tone(skorOf(progress, target));

        const LBLK = {
            total_db: ['Jumlah tugas: hitung ulang langsung', 'num'],
            selesai_db: ['Tugas selesai: hitung ulang langsung', 'num'],
            total_bulan: ['Jumlah tugas: per bulan', 'num'],
            total_karyawan: ['Jumlah tugas: per karyawan', 'num'],
            total_kategori: ['Jumlah tugas: per kategori', 'num'],
            selesai_foto: ['Tugas selesai: dengan foto + tanpa foto', 'num'],
            persen: ['Persentase selesai: hitung ulang', 'pc']
        };
        const LBLC = {
            selesai_tanpa_foto: ['Tugas selesai tanpa foto bukti', 'Tetap dihitung selesai, tetapi tidak ada foto After.', 'info'],
            belum_lewat: ['Tugas belum selesai dan lewat deadline', 'Menurunkan capaian dan menumpuk.', 'masalah'],
            tanpa_karyawan: ['Tugas tanpa karyawan penanggung jawab', 'Tidak bisa dilacak ke Office Boy.', 'masalah'],
            tanpa_kategori: ['Tugas tanpa kategori', 'Nama tugas tidak ditemukan.', 'info'],
            tanpa_deadline: ['Tugas tanpa deadline', 'Keterlambatannya tidak bisa dinilai.', 'info'],
            deadline_beda_tahun: ['Tahun deadline berbeda dari tahun dibuat', 'KPI memakai tanggal dibuat.', 'info'],
            double_error: ['Kelompok tugas dobel (kategori, karyawan, deadline sama)', 'Menggandakan jumlah tugas.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const auditTipe = kontrol.salah > 0 ? 'bad' : (cek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = kontrol.salah > 0 ? kontrol.salah + ' hitungan selisih' : (cek.masalah > 0 ? cek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const awal = new Date(tahun, 0, 1);
        const hariTahun = Math.round((new Date(tahun, 11, 31) - awal) / 86400000) + 1;
        const geser = (awal.getDay() + 6) % 7;
        const jumlahMinggu = Math.ceil((geser + hariTahun) / 7);

        const uidOb = 'ob' + Math.random().toString(36).slice(2, 8);
        OB_HARI[uidOb] = d.tugas_per_hari || {};
        let kotakHari = '';
        for (let i = 0; i < hariTahun; i++) {
            const t = new Date(tahun, 0, 1 + i);
            const k = t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0');
            const v = perHari[k];
            let bg = '#f1f5f9';
            let tip = TGLF(k) + ': tidak ada tugas';
            if (v && v.total > 0) {
                bg = shade((v.selesai / v.total) * 100).bg;
                tip = TGLF(k) + ': ' + v.selesai + ' dari ' + v.total + ' tugas selesai';
            }
            const kolom = Math.floor((geser + i) / 7) + 2;
            const barisKe = ((geser + i) % 7) + 2;
            kotakHari += `<div class="ob-hari" data-uid="${uidOb}" data-tgl="${k}" role="button" tabindex="0" title="${esc(tip)}" style="grid-column:${kolom};grid-row:${barisKe};border-radius:5px;background:${bg};cursor:pointer;"></div>`;
        }
        const labelBulan = BULAN.map((nm, m) => {
            const hariKe = Math.round((new Date(tahun, m, 1) - awal) / 86400000);
            const kolom = Math.floor((geser + hariKe) / 7) + 2;
            const lebar = Math.min(4, jumlahMinggu + 2 - kolom);
            return `<div class="small text-muted" style="grid-column:${kolom} / span ${lebar};grid-row:1;">${nm.slice(0, 3)}</div>`;
        }).join('');
        const labelHari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']
            .map((h, i) => `<div class="small text-muted d-flex align-items-center" style="grid-column:1;grid-row:${i + 2};">${h}</div>`).join('');

        const kalenderHtml = `<div style="overflow-x:auto;">
            <div style="display:grid;width:100%;min-width:860px;gap:4px;grid-template-columns:36px repeat(${jumlahMinggu}, minmax(0, 1fr));grid-template-rows:22px repeat(7, 24px);">
                ${labelBulan}${labelHari}${kotakHari}
            </div>
        </div>
        <div class="small text-muted mt-2">Klik kotak tanggal untuk melihat rincian tugas hari tersebut. Merah = banyak belum selesai, biru = selesai, abu-abu = tidak ada tugas.</div>`;

        const TIPE = ['Harian', 'Mingguan', 'Bulanan', 'Quartal', 'Semester', 'Tahunan'];
        const gridTipe = TIPE.map(tp => {
            const v = perTipe[tp];
            if (!v || !v.total) {
                return `<div class="col-4 col-md-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${tp}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">Tidak ada</div></div></div>`;
            }
            const pp = (v.selesai / v.total) * 100;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${tp}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pp)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(v.selesai)}/${NUM(v.total)}</div>
            </div></div>`;
        }).join('');

        const obHtml = orang.map((o, idx) => {
            const pp = o.total > 0 ? (o.selesai / o.total) * 100 : 0;
            const tipe = pp >= target ? 'ok' : (pp >= target * 0.8 ? 'warn' : 'bad');
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div>
                    <div class="fw-semibold text-dark">${esc(o.nama)}</div>
                    <div class="text-muted" style="font-size:.75rem;">${NUM(o.selesai)}/${NUM(o.total)} selesai · ${NUM(o.tanpa_foto)} tanpa foto · ${NUM(o.terlambat)} terlambat</div>
                </div>
                <div class="text-end flex-shrink-0">${uxPill(Math.round(pp) + '%', tipe)}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data Office Boy.</div>';

        const tindakanItems = belumList.slice(0, 5).map(r => ({
            judul: `${esc(r.kategori)} (${esc(r.tipe)})`,
            ket: `Petugas: <b>${esc(r.ob)}</b> · Deadline ${r.deadline ? TGLF(r.deadline) : '-'}`,
            kanan: r.hari_lewat > 0 ? uxPill('Lewat ' + NUM(r.hari_lewat) + ' hr', 'bad') : uxPill('Aktif', 'net')
        }));

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Kalender Pengerjaan Tugas Office Boy (${tahun})</div>
                    <div class="ux-sub mb-0"><b>${NUM(foto)}</b> selesai dengan foto · <b>${NUM(tanpaFoto)}</b> selesai tanpa foto · <b>${NUM(belum)}</b> belum selesai (<b>${NUM(lewat)}</b> lewat deadline) dari ${NUM(total)} tugas.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            ${kalenderHtml}
        </div>
        <div id="${uidOb}-detail"></div>
        <div class="ux-box">
            <div class="ux-title">Hasil per Jenis Tugas</div>
            <div class="ux-sub">Persentase penyelesaian menurut frekuensi jadwal tugas.</div>
            <div class="row g-2">${gridTipe}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Hasil per Office Boy</div><div class="ux-sub">Perbandingan penyelesaian, bukti foto, dan keterlambatan.</div>${obHtml}</div></div>
            <div class="col-lg-6">${uxTindakan('5 Tugas belum selesai paling mendesak', 'Diurutkan dari yang paling lama melewati deadline.', tindakanItems, 'Seluruh tugas sudah diselesaikan.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.selesai), NUM(b.total - b.selesai), PCF((b.selesai / b.total) * 100)];
        });
        const barisKategori = kategori.map(k => [k.judul, k.tipe, k.turunan || '-', NUM(k.total), NUM(k.selesai), NUM(k.total - k.selesai), PCF(k.total > 0 ? (k.selesai / k.total) * 100 : 0)]);
        const barisOrang = orang.map(o => [o.nama, NUM(o.total), NUM(o.selesai), NUM(o.tanpa_foto), NUM(o.terlambat), PCF(o.total > 0 ? (o.selesai / o.total) * 100 : 0)]);
        const barisBelum = belumList.map(r => [r.kategori, r.ob, r.tipe, r.deadline ? TGLF(r.deadline) : '-', r.hari_lewat > 0 ? NUM(r.hari_lewat) + ' hari' : '-', { h: uxPill(r.hari_lewat > 0 ? 'Lewat deadline' : 'Belum jatuh tempo', r.hari_lewat > 0 ? 'bad' : 'net') }]);
        const barisFoto = fotoList.map(r => [r.kategori, r.ob, r.tipe, r.deadline ? TGLF(r.deadline) : '-']);

        const views = [
            gmView('belum', 'Belum Selesai', lewat > 0 ? tone(0) : tone(100), 'Tugas yang Belum Selesai (terlama lewat deadline di atas)', ['Tugas', 'Karyawan', 'Tipe', 'Deadline', 'Lewat', 'Status'], [4], barisBelum,
                ['Menampilkan tugas yang belum selesai.', 'Menyelesaikannya langsung menaikkan capaian.']),
            gmView('kategori', 'Per Kategori', c, 'Hasil Tiap Kategori Tugas (selesai terendah di atas)', ['Tugas', 'Tipe', 'Shift', 'Jumlah', 'Selesai', 'Belum', '% Selesai'], [3, 4, 5, 6], barisKategori,
                ['Menampilkan seluruh kategori tugas beserta hasil pengerjaannya.']),
            gmView('karyawan', 'Per Karyawan', c, 'Hasil Tiap Office Boy', ['Karyawan', 'Tugas', 'Selesai', 'Tanpa Foto', 'Terlambat', '% Selesai'], [1, 2, 3, 4, 5], barisOrang,
                ['Membandingkan hasil pengerjaan tiap Office Boy.']),
            gmView('bulan', 'Per Bulan', c, 'Tugas Tiap Bulan', ['Bulan', 'Tugas', 'Selesai', 'Belum Selesai', '% Selesai'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan jumlah tugas dan yang selesai tiap bulan.']),
            gmView('foto', 'Tanpa Foto', tanpaFoto > 0 ? tone(0) : tone(100), 'Tugas Selesai Tanpa Foto Bukti', ['Tugas', 'Karyawan', 'Tipe', 'Deadline'], [], barisFoto,
                ['Menampilkan tugas selesai yang belum memiliki foto After.']),
            viewMetode(c, {
                sumber: 'Data kontrol tugas harian Office Boy.',
                periode: 'Tahun ' + tahun + (d.untuk_person ? ', khusus karyawan ini.' : ', seluruh karyawan.'),
                masuk: NUM(total) + ' tugas (' + NUM(selesai) + ' selesai, ' + NUM(belum) + ' belum).',
                keluar: 'Tidak ada yang dikecualikan.',
                kelompok: 'Per hari, bulan, kategori, jenis tugas, dan karyawan.',
                rumus: 'Capaian = tugas selesai ÷ seluruh tugas × 100%.',
                hasil: NUM(selesai) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(ringkasan, views);
    }

    // ======================================================================
    // KONTEN MODAL: SALES DAN RINGKASAN
    // ======================================================================

    function pemasukanBersihHtml(dd, mode) {
        const bulanIndo = BULAN;
        const previousData = dd.previous_quarter?.data || [];
        const dl = (p) => (mode === 'index' ? `download="${p ? 'true' : 'false'}"` : p ? 'download' : '');
        const IC = mode === 'index' ? 'menu-icon ' : '';
        return `<div class="mt-4"><div class="row g-4">${previousData.map((item, index) => `<div class="col-12 col-md-6 col-lg-4"><div class="card border-0 shadow-sm h-100 quarter-card"><div class="card-body d-flex flex-column p-4"><div class="d-flex justify-content-between align-items-start mb-3"><div><h6 class="fw-semibold text-muted mb-1">Periode</h6><h5 class="fw-bold mb-0">${bulanIndo[(item.month || 1) - 1] ?? '-'}</h5></div><span class="badge rounded-pill bg-${item.color || 'secondary'} bg-opacity-10 text-${item.color || 'secondary'} px-3 py-2">Laporan</span></div><div class="mb-3"><h3 class="fw-bold text-dark mb-0">Rp ${item.nilai ? Number(item.nilai).toLocaleString('id-ID') : '-'}</h3><small class="text-muted">Total Pemasukan</small></div><div class="flex-grow-1"><p class="text-muted small mb-2 description-text" id="desc-${index}">${item.description ?? '-'}</p>${item.description && item.description.length > 100 ? `<button class="btn btn-sm btn-link p-0 text-primary btn-toggle-desc" data-target="desc-${index}">Lihat Selengkapnya</button>` : ''}</div><div class="d-flex justify-content-end align-items-center mt-4"><a href="${storage(mode, item.file_paths)}" class="btn btn-sm btn-dark d-flex align-items-center gap-2" ${dl(item.file_paths)}><i class="${IC}fa-solid fa-download"></i> Download</a></div></div></div></div>`).join('')}</div></div><style>.quarter-card { border-radius: 16px; transition: all 0.25s ease; background: #ffffff; }.quarter-card:hover { transform: translateY(-6px) scale(1.01); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }.quarter-card h3 { letter-spacing: 0.5px; }.quarter-card .badge { font-size: 12px; font-weight: 500; }.description-text { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }.description-text.expanded { -webkit-line-clamp: unset; overflow: visible; }.quarter-card .btn { border-radius: 8px; font-size: 13px; }</style>`;
    }

    // Kartu lama (Top/Lowest Performer, status Trend) dihapus untuk KPI yang sudah punya analisis.
    // Jika dd.analisis ada, seluruh tampilan diambil alih oleh analisisGmKepuasan.
    function kepuasanHtml(dd) {
        const item = dd || {};
        if (item.analisis) return '';
        return `<div class="row g-4 mt-1"><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">RINGKASAN</h6><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Feedback</span><span class="fw-bold">${item.total_feedback ?? 0}</span></div><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Sesi</span><span class="fw-bold">${item.total_sessions ?? 0}</span></div><div class="d-flex justify-content-between"><span class="text-muted">Prediksi</span><span class="fw-bold text-primary">${item.prediction ?? 0}</span></div></div></div></div><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">STATUS</h6><div class="mb-2"><span class="badge bg-${item.trend === 'up' ? 'success' : item.trend === 'down' ? 'danger' : 'secondary'}">Trend: ${item.trend || '-'} (${f1(item.trend_value)})</span></div><div class="mb-2"><span class="badge bg-${item.consistency === 'stable' ? 'success' : 'warning'}">Konsistensi: ${item.consistency || '-'}</span></div><div><span class="badge bg-${item.target_status === 'on_track' ? 'success' : item.target_status === 'at_risk' ? 'warning' : 'danger'}">Target: ${item.target_status || '-'}</span></div></div></div></div><div class="col-12"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">KATEGORI PENILAIAN</h6><div class="row text-center">${Object.entries(
            item.category_scores || {},
        )
            .map(
                ([key, val]) =>
                    `<div class="col"><div class="p-2 border rounded-3"><small class="text-muted d-block">${key}</small><h5 class="fw-bold mb-0">${val ?? 0}</h5></div></div>`,
            )
            .join(
                '',
            )}</div></div></div></div><div class="col-12"><div class="alert alert-info rounded-4 shadow-sm mb-0"><i class="fa-solid fa-lightbulb me-2"></i>${item.insight ?? '-'}</div></div></div>`;
    }

    function kontribusiPelatihanHtml(dd) {
        const cb = dd.class_breakdown || {};
        const internal = Number(cb.internal) || 0;
        const freelance = Number(cb.freelance) || 0;
        const total = internal + freelance;
        const target = Number(cb.target) || 0;
        const sisa = Math.max(0, target - internal);
        const persen = Math.min(100, Number(dd.progress) || 0);
        const bulan = Array.isArray(cb.per_bulan) ? cb.per_bulan : [];
        const instruktur = Array.isArray(cb.per_instruktur) ? cb.per_instruktur : [];

        const now = new Date();
        const keyIni = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        const bulanBerjalan = bulan.filter((b) => b.bulan <= keyIni);
        const rataBulan = bulanBerjalan.length ? internal / bulanBerjalan.length : 0;
        const urut = [...bulanBerjalan].sort((a, b) => b.internal - a.internal);
        const tertinggi = urut[0];
        const terendah = urut[urut.length - 1];
        const maxBulan = Math.max(1, ...bulan.map((b) => b.internal + b.freelance));
        const maxInstruktur = Math.max(1, ...instruktur.map((i) => i.jumlah));
        const targetBulanan = target / 12;

        const stat = (label, nilai, sub, warna) => `
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3 bg-white border h-100">
                    <div class="text-muted small mb-1">${label}</div>
                    <div class="fs-3 fw-bold text-${warna}">${nilai}</div>
                    <div class="text-muted small">${sub}</div>
                </div>
            </div>`;

        const barisBulan = bulan
            .map((b) => {
                const jml = b.internal + b.freelance;
                const wIn = (b.internal / maxBulan) * 100;
                const wOl = (b.freelance / maxBulan) * 100;
                const capai = targetBulanan > 0 ? (b.internal / targetBulanan) * 100 : 0;
                const warna = capai >= 100 ? 'text-success' : 'text-danger';
                return `
                <tr>
                    <td class="fw-semibold">${esc(namaBulan(b.bulan))}</td>
                    <td class="text-center">${b.internal}</td>
                    <td class="text-center">${b.freelance}</td>
                    <td class="text-center fw-semibold">${jml}</td>
                    <td style="min-width:180px;">
                        <div class="progress" style="height:10px;">
                            <div class="progress-bar bg-primary" style="width:${wIn}%"></div>
                            <div class="progress-bar bg-secondary" style="width:${wOl}%"></div>
                        </div>
                    </td>
                    <td class="text-center fw-semibold ${warna}">${f1(capai)}%</td>
                </tr>`;
            })
            .join('');

        const barisInstruktur = instruktur
            .map(
                (i, idx) => `
            <tr>
                <td class="text-center">${idx + 1}</td>
                <td class="fw-semibold">${esc(i.nama)}</td>
                <td class="text-center">${i.jumlah}</td>
                <td style="min-width:160px;">
                    <div class="progress" style="height:10px;">
                        <div class="progress-bar bg-success" style="width:${(i.jumlah / maxInstruktur) * 100}%"></div>
                    </div>
                </td>
                <td class="text-center">${f1(i.persen)}%</td>
            </tr>`,
            )
            .join('');

        return `
        <div class="card mt-4 border-0 rounded-4" style="background:#f8fafc;">
            <div class="card-body p-4">
                <h6 class="fw-semibold mb-1"><i class="fa-solid fa-chalkboard-user me-2 text-primary"></i>Kontribusi Kelas yang Dibawakan Instruktur Inixindo</h6>
                <small class="text-muted d-block mb-3">Kelas yang dibawakan orang luar tidak dihitung dalam pencapaian target.</small>

                <div class="row g-3 mb-4">
                    ${stat('Seluruh Kelas', total, 'Inixindo + orang luar', 'dark')}
                    ${stat('Kelas Instruktur Inixindo', internal, 'Dihitung untuk target', 'primary')}
                    ${stat('Kelas Orang Luar', freelance, 'Tidak dihitung untuk target', 'secondary')}
                    ${stat('Sisa Menuju Target', sisa, `Target ${target} kelas`, sisa === 0 ? 'success' : 'danger')}
                </div>

                <div class="p-3 rounded-3 bg-white border mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small fw-semibold">Pencapaian target tahun ini</span>
                        <span class="small fw-bold text-primary">${internal} dari ${target} kelas (${f1(persen)}%)</span>
                    </div>
                    <div class="progress" style="height:14px;">
                        <div class="progress-bar bg-primary" style="width:${persen}%"></div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    ${stat('Rata-rata per Bulan', f1(rataBulan), `Kelas Inixindo, patokan target ${f1(targetBulanan)} per bulan`, 'info')}
                    ${stat('Bulan Tertinggi', tertinggi ? tertinggi.internal : '-', tertinggi ? esc(namaBulan(tertinggi.bulan)) : '-', 'success')}
                    ${stat('Bulan Terendah', terendah ? terendah.internal : '-', terendah ? esc(namaBulan(terendah.bulan)) : '-', 'danger')}
                    ${stat('Instruktur Terlibat', instruktur.filter((i) => i.jumlah > 0).length, `Dari ${instruktur.length} peserta target`, 'warning')}
                </div>

                <div class="p-3 rounded-3 bg-white border mb-4">
                    <div class="fw-semibold mb-1">Jumlah Kelas Tiap Bulan</div>
                    <div class="small text-muted mb-3">
                        <span class="badge bg-primary me-1">&nbsp;</span>Instruktur Inixindo
                        <span class="badge bg-secondary ms-3 me-1">&nbsp;</span>Orang luar
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Bulan</th>
                                    <th class="text-center">Kelas Inixindo</th>
                                    <th class="text-center">Kelas Orang Luar</th>
                                    <th class="text-center">Seluruhnya</th>
                                    <th>Perbandingan</th>
                                    <th class="text-center">Pencapaian Bulan Ini</th>
                                </tr>
                            </thead>
                            <tbody>${barisBulan || '<tr><td colspan="6" class="text-center text-muted">Belum ada data kelas</td></tr>'}</tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <style>
            .kp-scroll { max-height: 360px; overflow-y: scroll; overflow-x: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #adb5bd #f1f3f5; }
            .kp-scroll::-webkit-scrollbar { width: 10px; height: 10px; }
            .kp-scroll::-webkit-scrollbar-track { background: #f1f3f5; border-radius: 8px; }
            .kp-scroll::-webkit-scrollbar-thumb { background: #adb5bd; border-radius: 8px; }
            .kp-scroll thead th { position: sticky; top: 0; z-index: 1; background: #f8f9fa; }
        </style>`;
    }

    function buildTrafikSales(data, dd, cond, mode) {
        const cfg = CFG[mode];
        const rupiah = rp(mode);
        const IC = mode === 'index' ? 'menu-icon ' : '';

        if (cfg.trafikRoutes.includes(cond)) {
            const salesPerf = dd.sales_performance || {};
            if (!salesPerf.data) return '';

            if (salesPerf.type === 'individual') {
                const s = salesPerf.data;
                const statusClass = s.status === 'achieved' ? 'badge-success' : 'badge-warning';
                const progressColor = s.status === 'achieved' ? '#28a745' : '#ffc107';
                const progressWidth = Math.min(s.percentage ?? 0, 100);
                const sumberTarget = s.target_dari_laporan ? ' <small class="text-muted">(dari Laporan Penjualan GM)</small>' : '';
                return `<div class="card shadow-sm mb-4 mt-2"><div class="card-body"><div class="row"><div class="col-md-6"><p class="mb-2"><strong>Sales:</strong> ${s.nama || '-'}</p><p class="mb-2"><strong>Revenue:</strong> ${rupiah(s.revenue)}</p><p class="mb-3"><strong>Target:</strong> ${rupiah(s.presentase_kemampuan)}${sumberTarget}</p></div><div class="col-md-6"><div class="mb-2"><div class="d-flex justify-content-between"><span>Progress</span><span>${f1(s.percentage)}%</span></div><div class="progress" style="height: 10px;"><div class="progress-bar" role="progressbar" style="width: ${progressWidth}%; background-color: ${progressColor};"></div></div></div><div class="text-end"><span class="badge ${statusClass} p-2">${(s.status || '').toUpperCase()}</span></div></div></div></div></div>`;
            }

            if (salesPerf.type === 'all' && Array.isArray(salesPerf.data)) {
                if (dd.analisis && String(dd.analisis.tipe || '').startsWith('gm_')) return '';
                let rows = '';
                salesPerf.data.forEach((sales, index) => {
                    if (!sales) return;
                    const statusClass = sales.status === 'achieved' ? 'badge-success' : 'badge-warning';
                    const textClass = sales.status === 'achieved' ? 'text-success' : 'text-warning';
                    const targetValue = Number(sales.presentase_kemampuan || 0).toLocaleString('id-ID', { useGrouping: false });
                    const terkunci = !sales.id_detailPerson || sales.target_dari_laporan;
                    const titleTarget = sales.target_dari_laporan ? 'Target diambil dari Laporan Penjualan GM dan diubah di sana' : '';
                    rows += `<tr id="row-${sales.kode_karyawan || index}"><td class="text-center">${index + 1}</td><td><strong>${sales.nama || '-'}</strong></td><td class="text-end">${rupiah(sales.revenue)}</td><td class="text-center"><div class="input-group input-group-sm" style="max-width: 150px; float: right;"><input type="text" class="form-control text-end target-input ${sales.id_detailPerson ? '' : 'is-invalid'}" value="${targetValue}" data-id-detail="${sales.id_detailPerson || ''}" data-kode-karyawan="${sales.kode_karyawan || ''}" placeholder="Target" title="${titleTarget}" ${terkunci ? 'disabled' : ''}></div><div class="loading-spinner" style="display: none; float: right; margin-right: 10px;"><span class="spinner-border spinner-border-sm text-primary" role="status"></span></div><div class="update-feedback" style="display: none; float: right; margin-right: 10px; margin-top: 5px;"><i class="${IC}fa-solid fa-check-circle text-success"></i></div><div class="clearfix"></div></td><td class="text-center ${textClass}"><strong>${f1(sales.percentage)}%</strong></td><td class="text-center"><span class="badge ${statusClass}">${(sales.status || '').toUpperCase()}</span></td></tr>`;
                });
                let htmlTargetTahunanSales = '';
                Object.entries(dd.triwulan_data || {}).forEach(([label, value]) => {
                    const safeLabel = (label || '').toString().replace(/_/g, ' ');
                    htmlTargetTahunanSales += `<div class="col-md-6"><div class="card h-100 shadow-sm border-0"><div class="card-body"><h5 class="card-title">${safeLabel}</h5><p class="card-text">Rp ${Number(value || 0).toLocaleString('id-ID')}</p></div></div></div>`;
                });
                return `<div class="row"><div class="col"><div class="card shadow-sm mt-3"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead class="thead-light"><tr><th class="text-center" width="5%">No</th><th>Sales</th><th class="text-end" width="20%">Revenue</th><th class="text-end" width="20%">Target</th><th class="text-center" width="15%">Persentase</th><th class="text-center" width="15%">Status</th></tr></thead><tbody>${rows || '<tr><td colspan="6" class="text-center">Tidak ada data</td></tr>'}</tbody></table></div></div></div></div><div class="col"><div class="card shadow-sm border-0 mt-3"><div class="card-body"><div class="row g-3">${htmlTargetTahunanSales || '<p class="text-muted">Tidak ada data triwulan</p>'}</div></div><div class="mb-2 text-center"><hr><p>Data Triwulan diambil dari tahun ${data.detail_jangka || '-'}</p></div></div></div></div>`;
            }
            return '';
        }

        if (mode === 'index' && cond === 'pemasukan bersih') return pemasukanBersihHtml(dd, mode);
        if (mode === 'index' && ['Kepuasan Pelanggan', 'kepuasan pelanggan'].includes(cond)) return kepuasanHtml(dd);
        if (cond === 'peningkatan kontribusi pelatihan') return kontribusiPelatihanHtml(dd);
        return '';
    }

    function buildKontribusiSales(dd, cond, mode) {
        const rupiah = rp(mode);
        const kontribusi = dd.kontribusi_sales;
        if (!kontribusi || String(cond).toLowerCase().trim() !== 'pemasukan kotor') return '';

        const statusMap = {
            on_track: ['bg-primary', 'On Track'],
            selesai: ['bg-success', 'Selesai'],
            gagal: ['bg-danger', 'Gagal'],
        };
        const badge = (s) => {
            const [cls, label] = statusMap[s] || ['bg-secondary', '-'];
            return `<span class="badge ${cls}">${label}</span>`;
        };
        const selisihCls = (n) => (n < 0 ? 'text-danger' : 'text-success');

        const rows = (kontribusi.rows || [])
            .map(
                (r, i) => `
            <tr>
                <td class="text-center">${i + 1}</td>
                <td class="fw-semibold">${r.nama || '-'}</td>
                <td class="text-end">${rupiah(r.triwulan[1])}</td>
                <td class="text-end">${rupiah(r.triwulan[2])}</td>
                <td class="text-end">${rupiah(r.triwulan[3])}</td>
                <td class="text-end">${rupiah(r.triwulan[4])}</td>
                <td class="text-end fw-bold text-primary">${rupiah(r.total)}</td>
                <td class="text-end">${rupiah(r.target)}</td>
                <td class="text-end fw-semibold ${selisihCls(r.selisih)}">${rupiah(r.selisih)}</td>
                <td class="text-center">${f1(r.persentase)}%</td>
                <td class="text-center">${badge(r.status)}</td>
            </tr>`,
            )
            .join('');

        const t = kontribusi.total;
        const footer = t
            ? `
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="2" class="text-center">TOTAL</td>
                    <td class="text-end">${rupiah(t.triwulan[1])}</td>
                    <td class="text-end">${rupiah(t.triwulan[2])}</td>
                    <td class="text-end">${rupiah(t.triwulan[3])}</td>
                    <td class="text-end">${rupiah(t.triwulan[4])}</td>
                    <td class="text-end text-primary">${rupiah(t.total)}</td>
                    <td class="text-end">${rupiah(t.target)}</td>
                    <td class="text-end ${selisihCls(t.selisih)}">${rupiah(t.selisih)}</td>
                    <td class="text-center">${f1(t.persentase)}%</td>
                    <td class="text-center">${badge(t.status)}</td>
                </tr>
            </tfoot>`
            : '';

        return `
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="fa-solid fa-users me-2"></i>Kontribusi Sales ${kontribusi.tahun ?? ''}</h6>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0">
                            <thead class="table-light text-center">
                                <tr>
                                    <th width="4%">No</th><th>Sales</th>
                                    <th>Triwulan I</th><th>Triwulan II</th><th>Triwulan III</th><th>Triwulan IV</th>
                                    <th>Total</th><th>Target</th><th>Selisih</th><th>Persentase</th><th>Status</th>
                                </tr>
                            </thead>
                            <tbody>${rows || '<tr><td colspan="11" class="text-center text-muted">Belum ada target penjualan sales untuk tahun ini</td></tr>'}</tbody>
                            ${footer}
                        </table>
                    </div>
                </div>
            </div>`;
    }

    // Pengganti "Top 3 hari tertinggi": bulan terakhir, perubahan vs bulan sebelumnya,
    // rata-rata per bulan, dan jumlah bulan yang terisi.
    function ringkasanBulan(monthlyData, rupiah) {
        const keys = Object.keys(monthlyData || {})
            .filter((k) => k)
            .sort();
        if (!keys.length) return '<div class="small text-muted">Belum ada data bulanan.</div>';
        const val = (k) => Number(monthlyData[k]) || 0;
        const last = keys[keys.length - 1];
        const prev = keys.length > 1 ? keys[keys.length - 2] : null;
        const total = keys.reduce((s, k) => s + val(k), 0);
        const rata = total / keys.length;
        const mom = prev && val(prev) > 0 ? ((val(last) - val(prev)) / val(prev)) * 100 : null;
        const momTeks = mom === null ? '-' : (mom >= 0 ? '+' : '') + mom.toFixed(1).replace('.', ',') + '%';
        const momWarna = mom === null ? '#475569' : mom >= 0 ? '#4338ca' : '#be123c';
        const baris = [
            ['Perubahan vs bulan sebelumnya', `<span class="fw-bold" style="color:${momWarna};">${momTeks}</span>`],
            ['Rata-rata per bulan', `<span class="fw-semibold">${rupiah(rata)}</span>`],
            ['Bulan yang sudah terisi', `<span class="fw-semibold">${keys.length} bulan</span>`],
            ['Posisi bulan terakhir vs rata-rata', `<span class="fw-semibold">${rata > 0 ? ((val(last) / rata) * 100).toFixed(0) + '%' : '-'}</span>`],
        ];
        return baris
            .map(
                (r) =>
                    `<div class="d-flex justify-content-between align-items-center py-2 border-bottom small"><span class="text-muted">${r[0]}</span>${r[1]}</div>`,
            )
            .join('');
    }

    function rupiahSummaryHtml(data, dd, mode, karyawanList) {
        const rupiah = rp(mode);
        const monthlyData = dd.monthly_data || {};

        const monthKeys = Object.keys(monthlyData)
            .filter((k) => k)
            .sort();
        const keyTerakhir = monthKeys.length > 0 ? monthKeys[monthKeys.length - 1] : null;
        const nilaiTerakhir = keyTerakhir ? Number(monthlyData[keyTerakhir]) || 0 : 0;
        const labelTerakhir = keyTerakhir ? namaBulan(keyTerakhir) + ' ' + keyTerakhir.slice(0, 4) : '-';
        const karyawanTerkait = karyawanList[0] || null;

        if (mode === 'personal') {
            return `<div class="mb-4"><h6 class="fw-semibold text-primary mb-1"><i class="fa-solid fa-wallet me-2"></i>${data.judul}</h6><small class="text-muted">Ringkasan performa</small></div><div class="mb-4 p-3 rounded bg-light"><div class="text-muted small mb-1">Bulan Terakhir</div><div class="fw-semibold">${labelTerakhir}</div><div class="fw-bold fs-6 text-dark">${rupiah(nilaiTerakhir)}</div></div><div class="mb-3">${ringkasanBulan(monthlyData, rupiah)}</div><hr class="my-3"><div class="d-flex align-items-center gap-2 text-muted small"><i class="fa-solid fa-user-circle fs-5"></i><span class="fw-semibold text-dark">${karyawanTerkait?.nama_lengkap ?? '-'}</span><span>• ${karyawanTerkait?.jabatan ?? '-'}</span></div>`;
        }

        return `<div class="p-2"><div class="mb-4"><small class="text-muted">Ringkasan performa</small></div><div class="mb-4 p-3 rounded-3 border bg-white shadow-sm"><div class="d-flex justify-content-between align-items-center"><div><div class="text-muted small">Bulan Terakhir</div><div class="fw-semibold">${labelTerakhir}</div></div><div class="text-end"><div class="fw-bold fs-5 text-dark">${rupiah(nilaiTerakhir)}</div></div></div></div><div class="mb-3">${ringkasanBulan(monthlyData, rupiah)}</div><hr class="my-3"><div class="d-flex align-items-center justify-content-between"><div class="d-flex align-items-center gap-2"><i class="bi bi-person-circle fs-4 text-secondary"></i><div><div class="fw-semibold text-dark">${karyawanTerkait?.nama_lengkap ?? '-'}</div><small class="text-muted">${karyawanTerkait?.jabatan ?? '-'}</small></div></div><span class="badge bg-light text-dark border">Karyawan</span></div></div>`;
    }

    function revenuePerusahaanCard(data, dd, mode, karyawanList) {
        const rupiah = rp(mode);
        const monthly = dd.monthly_data || {};
        const keys = Object.keys(monthly)
            .filter((k) => k)
            .sort();
        if (!keys.length)
            return `<div class="mb-3"><h6 class="fw-semibold text-primary mb-1"><i class="fa-solid fa-wallet me-2"></i>${esc(data.judul)}</h6></div><div class="small text-muted">Belum ada data bulanan.</div>`;

        const a = dd.analisis && dd.analisis.data ? dd.analisis.data : {};
        const val = (k) => Number(monthly[k]) || 0;
        const tahun = Number(a.tahun) || parseInt(keys[0].slice(0, 4), 10) || new Date().getFullYear();
        const target = Number(a.target) || Number(data.nilai_target) || 0;
        const total = keys.reduce((s, k) => s + val(k), 0);
        const bulanTerakhir = parseInt(keys[keys.length - 1].split('-')[1], 10) || keys.length;
        const sisaBulan = Math.max(0, 12 - bulanTerakhir);
        const rata = total / keys.length;
        const sisa = Math.max(0, target - total);
        const perlu = sisaBulan > 0 ? sisa / sisaBulan : 0;
        const proyeksi = rata * 12;
        const jatah = target / 12;
        const persen = target > 0 ? (total / target) * 100 : 0;
        const c = tone(skorOf(total, target));
        const nilai = BULAN.map((_, i) => val(bulanKey(tahun, i + 1)));
        const maxB = Math.max(1, jatah, ...nilai);
        const dibawah = keys.filter((k) => val(k) < jatah).length;
        const orang = karyawanList[0] || null;

        const chart = batang(
            nilai.map((v, i) => ({
                label: BULAN[i].slice(0, 3),
                tampil: v > 0 ? RPS(v) : '-',
                frac: v / maxB,
                warna: v === 0 ? 'transparent' : target > 0 && v < jatah ? RED_S : IND_S,
                tip: BULAN[i] + ': ' + RPF(v),
            })),
            90,
            target > 0 ? Math.min(1, jatah / maxB) : null,
        );

        const baris = (label, nilaiHtml) =>
            `<div class="d-flex justify-content-between align-items-center py-2 border-bottom small"><span class="text-muted">${label}</span><span class="fw-semibold text-end">${nilaiHtml}</span></div>`;

        return `<div class="mb-3">
                <h6 class="fw-semibold text-primary mb-1"><i class="fa-solid fa-wallet me-2"></i>${esc(data.judul)}</h6>
                <small class="text-muted">Realisasi tahun ${tahun}</small>
            </div>
            <div class="p-3 rounded-3 mb-3" style="border:2px solid ${c.solid};background:#fff;">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <div class="fs-5 fw-bold" style="color:${c.text};">${rupiah(total)}</div>
                    <div class="fw-bold" style="color:${c.text};">${target > 0 ? PCF(persen) : '-'}</div>
                </div>
                ${bar(persen, c, 12)}
                <div class="small text-muted mt-2">${target > 0 ? 'Target ' + rupiah(target) : 'Target belum diisi'}</div>
            </div>
            <div class="mb-3">
                ${baris('Sisa target', sisa <= 0 ? 'Terlampaui ' + rupiah(total - target) : rupiah(sisa))}
                ${baris('Kebutuhan per bulan', sisaBulan > 0 && sisa > 0 ? rupiah(perlu) + ' <span class="text-muted fw-normal">(' + sisaBulan + ' bln)</span>' : '-')}
                ${baris('Rata-rata per bulan', rupiah(rata))}
                ${baris('Proyeksi akhir tahun', rupiah(proyeksi) + (target > 0 ? ' <span class="fw-normal" style="color:' + (proyeksi >= target ? '#4338ca' : '#be123c') + ';">(' + PCF((proyeksi / target) * 100) + ')</span>' : ''))}
                ${baris('Bulan di bawah jatah', dibawah + ' dari ' + keys.length + ' bulan')}
            </div>
            <div class="small fw-semibold mb-1">Per bulan</div>
            ${chart}
            <div class="text-muted mb-3" style="font-size:.7rem;">Garis putus-putus = jatah rata-rata ${rupiah(jatah)} per bulan. Merah = di bawah jatah.</div>
            <hr class="my-3">
            <div class="d-flex align-items-center gap-2 text-muted small"><i class="fa-solid fa-user-circle fs-5"></i><span class="fw-semibold text-dark">${esc(orang?.nama_lengkap ?? '-')}</span><span>• ${esc(orang?.jabatan ?? '-')}</span></div>`;
    }

    // ======================================================================
    // KONTEN MODAL: PIE, STATISTIK, DAN FORM
    // ======================================================================

    function manualDocumentHtml(dd) {
        const fileUrl = dd.dataManual?.manual_document || '';
        const fileName = fileUrl ? fileUrl.split('/').pop() : '';
        const fileExtension = fileName ? fileName.split('.').pop().toLowerCase() : '';
        const fullFileUrl = fileUrl ? `/storage/${fileUrl}` : '';
        let fileContent = '';
        if (['jpg', 'jpeg', 'png'].includes(fileExtension)) {
            fileContent = `<div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center p-3"><div class="mb-3" style="max-width: 100%; max-height: 300px;"><img src="${fullFileUrl}" alt="${fileName}" class="img-fluid rounded shadow-sm" style="max-width: 100%; max-height: 300px; object-fit: contain;"></div><div class="mt-2 text-center"><a href="${fullFileUrl}" download="${fileName}" class="btn btn-primary btn-sm"><i class="fa-solid fa-download me-1"></i>Download Gambar</a></div><div class="mt-2 small text-muted"><i class="fa-solid fa-file-image me-1"></i>${fileName}</div></div>`;
        } else if (fileExtension === 'pdf') {
            fileContent = `<div class="w-100 h-100 d-flex flex-column"><div class="flex-grow-1 mb-3" style="min-height: 250px;"><iframe src="${fullFileUrl}" class="w-100 h-100" style="border: 1px solid #dee2e6; border-radius: 8px;"></iframe></div><div class="text-center"><a href="${fullFileUrl}" download="${fileName}" class="btn btn-primary btn-sm"><i class="fa-solid fa-download me-1"></i>Download PDF</a></div><div class="mt-2 small text-muted text-center"><i class="fa-solid fa-file-pdf me-1"></i>${fileName}</div></div>`;
        } else {
            fileContent = `<div class="text-center py-5"><div class="mb-3"><i class="fa-solid fa-file text-secondary" style="font-size: 4rem;"></i></div><p class="text-muted mb-3">File tidak dapat ditampilkan</p><p class="text-muted small">Hanya gambar dan PDF yang dapat ditampilkan</p></div>`;
        }
        return `<h6 class="fw-semibold mb-3 text-secondary"><i class="fa-solid fa-file me-2"></i>Dokumen Manual</h6><div class="manual-document-container flex-grow-1 d-flex flex-column align-items-center justify-content-center p-3" style="background-color: #f8f9fa; border-radius: 8px;">${fileContent}</div><div class="mt-3 small text-muted text-center"><i class="fa-solid fa-info-circle me-1"></i>Klik tombol download untuk menyimpan file</div>`;
    }

    function buildPie(data, dd, cond, mode, karyawanList) {
        const cfg = CFG[mode];
        if (cfg.manualRoutes.includes(cond)) return manualDocumentHtml(dd);
        const condNorm = String(cond).toLowerCase().trim();
        if (cfg.rupiahRoutes.includes(cond) && condNorm !== 'meningkatkan revenue perusahaan') return rupiahSummaryHtml(data, dd, mode, karyawanList);
        return `<h6 class="fw-semibold mb-3 text-secondary"><i class="fa-solid fa-chart-pie me-2"></i>Chart ${cond}</h6><div class="chart-container flex-grow-1"><canvas id="MyChartDoughtnut"></canvas></div>`;
    }

    function inovasiHtml(dd) {
        const dataInovasi = dd.dataInovasi || [];
        return `
            <div class="table-responsive mt-3">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30%;">Judul</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${
                            dataInovasi.length
                                ? dataInovasi
                                      .map(
                                          (inovasi) => `
                                <tr>
                                    <td class="fw-semibold">${inovasi.judul ?? '-'}</td>
                                    <td>${inovasi.deskripsi ?? '-'}</td>
                                </tr>`,
                                      )
                                      .join('')
                                : `<tr><td colspan="2" class="text-center text-muted">Tidak ada data inovasi</td></tr>`
                        }
                    </tbody>
                </table>
            </div>`;
    }

    function laporanHtml(dd, mode) {
        const bulanIndo = ['', ...BULAN];
        const IC = mode === 'index' ? 'menu-icon ' : '';
        const analisaData = dd.analisa_data || [];
        return `<div class="row g-4">${analisaData
            .map((item) => {
                const fileUrl =
                    mode === 'index' ? (item.file_paths ? global.KPI_CONFIG.storageBase + '/' + item.file_paths : '#') : storage(mode, item.file_paths);
                return `<div class="col-md-4 mt-5"><div class="card border-0 shadow-sm h-100"><div class="mb-2 p-3"><h5 class="fw-bold text-primary mb-1">${bulanIndo[item.month] || '-'}</h5><small class="text-muted">Laporan Analisis Bulanan</small></div><div class="card-body d-flex flex-column" style="overflow-y: scroll; max-height: 280px;"><div class="mb-3"><p class="mb-0" style="text-align: justify;">${item.description || ''}</p></div></div><div class="mt-auto p-3"><a href="${fileUrl}" class="btn btn-sm btn-outline-primary w-100" ${item.file_paths ? 'download' : ''}><i class="${IC}fa-solid fa-file-alt"></i></a></div></div></div>`;
            })
            .join('')}</div>`;
    }

    // Top/Lowest Division dihapus. Bila dd.analisis ada, tampilan diambil alih analisisGmPerformaDepartemen.
    function performaHtml(dd) {
        const item = dd || {};
        if (item.analisis) return '';
        const trend = item.trend ?? 'stable';
        const trendValue = item.trend_value ?? 0;
        const consistency = item.consistency ?? 'stable';
        const targetStatus = item.target_status ?? 'behind';
        const trendColor = trend === 'up' ? 'success' : trend === 'down' ? 'danger' : 'secondary';
        const consistencyColor = consistency === 'stable' ? 'success' : 'warning';
        const targetColor = targetStatus === 'on_track' ? 'success' : targetStatus === 'at_risk' ? 'warning' : 'danger';
        const divisionHtml = Object.entries(item.division_breakdown || {})
            .map(
                ([div, val]) =>
                    `<div class="col mb-3"><div class="p-2 border rounded-3"><small class="text-muted d-block">${div}</small><h5 class="fw-bold mb-0">${f1(val)}%</h5></div></div>`,
            )
            .join('');
        const riskHtml =
            item.risk_divisions && item.risk_divisions.length > 0
                ? `<div class="col-6"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><h6 class="fw-semibold text-danger mb-3">DIVISI BERISIKO</h6><div class="row">${item.risk_divisions.map((risk) => `<div class="col mb-2"><div class="p-2 border rounded-3 text-center"><small class="text-muted d-block">${risk.name || '-'}</small><span class="fw-bold text-danger">${f1(risk.value)}%</span></div></div>`).join('')}</div></div></div></div>`
                : '';
        return `<div class="row g-4 mt-1"><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">RINGKASAN</h6><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total KPI</span><span class="fw-bold">${item.total_kpi ?? 0}</span></div><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Divisi</span><span class="fw-bold">${item.total_division ?? 0}</span></div><div class="d-flex justify-content-between"><span class="text-muted">Progress</span><span class="fw-bold text-primary">${f1(item.progress)}%</span></div></div></div></div><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">STATUS</h6><div class="mb-2"><span class="badge bg-${trendColor}">Trend: ${trend} (${f1(trendValue)})</span></div><div class="mb-2"><span class="badge bg-${consistencyColor}">Konsistensi: ${consistency}</span></div><div><span class="badge bg-${targetColor}">Target: ${targetStatus}</span></div></div></div></div><div class="col-6"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">BREAKDOWN DIVISI</h6><div class="row text-center">${divisionHtml}</div></div></div></div>${riskHtml}<div class="col-12"><div class="alert alert-info rounded-4 shadow-sm mb-0"><i class="fa-solid fa-lightbulb me-2"></i>${item.insight ?? '-'}</div></div></div>`;
    }

    function buildGapKompetensiForm(data, canEdit, csrfToken) {
        const list = Array.isArray(data.karyawan) ? data.karyawan : [];
        const disabledAttr = canEdit ? '' : 'disabled';
        const targetGap = Number(data.nilai_target ?? 0);

        const rows = list
            .map((item, i) => {
                const skala = item.skala_kemampuan ?? null;

                let badge;
                if (skala === null) {
                    badge = '<span class="badge bg-secondary">Belum dinilai</span>';
                } else {
                    const gapIndividu = Math.max(0, 100 - Number(skala) * 10);
                    const ok = gapIndividu <= targetGap;
                    badge = `<span class="badge bg-${ok ? 'success' : 'danger'}">Gap ${f1(gapIndividu)}%</span>`;
                }

                return `
                <div class="row mb-2 align-items-center p-2 rounded">
                    <div class="col-md-6 d-flex justify-content-between align-items-center">
                        <span>${esc(item.nama_lengkap ?? '-')}</span>${badge}
                    </div>
                    <div class="col-md-6">
                        <input type="number" min="1" max="10" step="0.5" class="form-control"
                            name="data[${i}][kemampuan]" value="${skala ?? ''}"
                            placeholder="1 - 10" ${disabledAttr}>
                    </div>
                    <input type="hidden" name="data[${i}][id_karyawan]" value="${item.id_karyawan}">
                    <input type="hidden" name="data[${i}][detailTargetKey]" value="${item.detailTargetKey}">
                </div>`;
            })
            .join('');

        return `
            <div class="mt-4"><div class="card shadow-sm border-0 rounded-4"><div class="card-body">
                <h6 class="fw-semibold mb-1">Penilaian Kemampuan Tim</h6>
                <small class="text-muted d-block mb-3">Isi skala 1-10 (8 = 80%). Gap dihitung dari rata-rata seluruh anggota tim. Hijau berarti gap individu masih dalam batas target (${f1(targetGap)}%), merah berarti melebihi batas.</small>
                <form id="formGapKompetensi">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <div class="row mb-2 fw-semibold text-muted border-bottom pb-2">
                        <div class="col-md-6">Nama Karyawan</div><div class="col-md-6">Nilai (1-10)</div>
                    </div>
                    ${rows || '<div class="text-muted small">Tidak ada anggota tim.</div>'}
                    ${canEdit ? '<div class="mt-3"><button type="submit" class="btn btn-primary">Simpan</button></div>' : ''}
                </form>
            </div></div></div>`;
    }

    function genericStatisticHtml(cond) {
        return `<div class="mt-4"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><div class="d-flex justify-content-between mb-3"><h6 class="fw-semibold mb-0">Statistik ${cond}</h6><div class="d-flex gap-2"><select class="form-select form-select-sm" id="filterType"><option value="year">Per Tahun</option><option value="month">Per Bulan</option></select><select class="form-select form-select-sm d-none" id="filterMonth"><option value="">Pilih Bulan</option></select></div></div><div style="height:300px"><canvas id="StatisticChart"></canvas></div></div></div></div>`;
    }

    function buildStatistic(data, dd, cond, mode, pesertaPuas, isPesertaPuas) {
        const cfg = CFG[mode];
        if (cfg.manualRoutes.includes(cond)) return '';
        if (mode === 'index' && isPesertaPuas) return '';
        if (mode === 'index' && cond === 'performa kpi departemen') return performaHtml(dd);
        if (cond === 'inovation adaption rate') return inovasiHtml(dd);
        if (cond === 'laporan analisis keuangan') return laporanHtml(dd, mode);
        if (mode === 'personal' && cond === 'pemasukan bersih') return pemasukanBersihHtml(dd, mode);
        if (cond === 'persentase gap kompetensi tim terhadap standar skill') {
            const canEdit =
                mode === 'index'
                    ? data.can_edit === true
                    : (data.can_edit ?? (global.KPI_CONFIG?.userJabatan || '').toLowerCase().trim() === 'koordinator itsm');
            return buildGapKompetensiForm(data, canEdit, global.KPI_CONFIG.csrfToken);
        }
        if (mode === 'personal' && isPesertaPuas) return pesertaPuas;
        return genericStatisticHtml(cond);
    }

    // ======================================================================
    // KONTEN MODAL: KALENDER INSTRUKTUR
    // ======================================================================

    function buildKalender(dd) {
        const instrukturDetails = Array.isArray(dd.instruktur_details) ? dd.instruktur_details : [];
        const hariLiburNasional = dd.hari_libur_nasional || { jumlah: 0, daftar: {} };
        if (instrukturDetails.length === 0) return '';

        const NAMA_BULAN_KAL = BULAN;
        const NAMA_HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        global.__instrukturData = instrukturDetails;
        global.__currentMonthIndex = {};

        function buildKalenderBulanHtml(instruktur, bulanKey) {
            const kalender = instruktur.kalender || {};
            if (!kalender[bulanKey]) return '<div class="text-muted text-center py-4">Tidak ada data untuk bulan ini.</div>';
            const [thn, bln] = bulanKey.split('-');
            const namaBulanKal = NAMA_BULAN_KAL[parseInt(bln, 10) - 1];
            const daysInMonth = new Date(thn, bln, 0).getDate();
            const firstDayOfWeek = new Date(thn, parseInt(bln, 10) - 1, 1).getDay();
            let cellsHtml = '';
            NAMA_HARI.forEach((h) => {
                cellsHtml += `<div class="kal-header">${h}</div>`;
            });
            for (let i = 0; i < firstDayOfWeek; i++) {
                cellsHtml += `<div class="kal-cell kal-empty"></div>`;
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const cellData = kalender[bulanKey][d] || { status: 'empty', keterangan: '' };
                cellsHtml += `<div class="kal-cell kal-${cellData.status}" title="${cellData.keterangan || ''}" data-bs-toggle="tooltip"><div class="kal-day">${d}</div></div>`;
            }
            const monthStats = Object.values(kalender[bulanKey]).reduce((acc, cur) => {
                acc[cur.status] = (acc[cur.status] || 0) + 1;
                return acc;
            }, {});
            return `
                <div class="kalender-bulan-slide" data-bulan="${bulanKey}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-semibold mb-0">${namaBulanKal} ${thn}</h6>
                        <div class="d-flex gap-2 small">
                            <span class="badge bg-success">Aktif: ${monthStats.working || 0}</span>
                            <span class="badge bg-warning text-dark">Cuti: ${monthStats.cuti || 0}</span>
                            <span class="badge bg-danger">Libur: ${monthStats.libur || 0}</span>
                        </div>
                    </div>
                    <div class="kalender-grid">${cellsHtml}</div>
                </div>`;
        }

        global.showKalenderBulan = function (instrukturId, bulanIndex) {
            const instruktur = global.__instrukturData.find((i) => i.id == instrukturId);
            if (!instruktur) return;
            const kalender = instruktur.kalender || {};
            const bulanKeys = Object.keys(kalender).sort();
            const totalBulan = bulanKeys.length;
            if (totalBulan === 0) return;
            if (bulanIndex < 0) bulanIndex = totalBulan - 1;
            if (bulanIndex >= totalBulan) bulanIndex = 0;
            global.__currentMonthIndex[instrukturId] = bulanIndex;
            const bulanKey = bulanKeys[bulanIndex];
            const slideContainer = document.getElementById(`kalenderSlide_${instrukturId}`);
            if (slideContainer) slideContainer.innerHTML = buildKalenderBulanHtml(instruktur, bulanKey);
            const counterEl = document.getElementById(`bulanCounter_${instrukturId}`);
            if (counterEl) counterEl.textContent = `${bulanIndex + 1} dari ${totalBulan} bulan`;
            const prevBtn = document.getElementById(`btnPrevBulan_${instrukturId}`);
            const nextBtn = document.getElementById(`btnNextBulan_${instrukturId}`);
            if (prevBtn) prevBtn.disabled = totalBulan <= 1;
            if (nextBtn) nextBtn.disabled = totalBulan <= 1;
        };

        function buildCutiHtml(instruktur) {
            const cutiEntries = Object.entries(instruktur.daftar_cuti || {});
            if (cutiEntries.length === 0) return '';
            return `
                <div class="mt-3">
                    <h6 class="fw-semibold small text-muted mb-2"><i class="fa-solid fa-suitcase-rolling me-1"></i>Detail Cuti (${cutiEntries.length} hari)</h6>
                    <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-warning"><tr><th>Tanggal</th><th>Tipe</th><th>Alasan</th></tr></thead>
                            <tbody>
                                ${cutiEntries
                                    .map(
                                        ([tgl, dt]) => `
                                    <tr>
                                        <td class="small">${new Date(tgl).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
                                        <td class="small">${dt.tipe || '-'}</td>
                                        <td class="small">${dt.alasan || '-'}</td>
                                    </tr>`,
                                    )
                                    .join('')}
                            </tbody>
                        </table>
                    </div>
                </div>`;
        }

        let liburNasionalHtml = '';
        const liburEntries = Object.entries(hariLiburNasional.daftar || {});
        if (liburEntries.length > 0) {
            liburNasionalHtml = `
                <div class="alert alert-light border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-flag me-2 text-danger"></i>Hari Libur Nasional</h6>
                        <span class="badge bg-danger">${hariLiburNasional.jumlah} Hari</span>
                    </div>
                    <div class="row g-2" style="max-height: 150px; overflow-y: auto;">
                        ${liburEntries
                            .map(
                                ([tgl, ket]) => `
                            <div class="col-md-6">
                                <div class="small p-2 bg-danger bg-opacity-10 rounded">
                                    <strong>${new Date(tgl).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</strong>
                                    <div class="text-muted">${ket}</div>
                                </div>
                            </div>`,
                            )
                            .join('')}
                    </div>
                </div>`;
        }

        let accordionItems = '';
        instrukturDetails.forEach((instruktur, idx) => {
            const persentaseColor = instruktur.persentase >= 100 ? 'success' : instruktur.persentase >= 75 ? 'warning' : 'danger';
            const kalender = instruktur.kalender || {};
            const bulanKeys = Object.keys(kalender).sort();
            const totalBulan = bulanKeys.length;
            global.__currentMonthIndex[instruktur.id] = 0;
            const cutiHtml = buildCutiHtml(instruktur);
            accordionItems += `
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingInstruktur${idx}">
                        <button class="accordion-button ${idx > 0 ? 'collapsed' : ''}" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInstruktur${idx}" aria-expanded="${idx === 0 ? 'true' : 'false'}">
                            <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                <div>
                                    <strong>${instruktur.nama}</strong>
                                    <div class="small text-muted">${instruktur.kode_karyawan} • ${instruktur.jabatan}</div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-${persentaseColor}">${f1(instruktur.persentase)}%</div>
                                    <div class="small text-muted">${instruktur.jam_aktif} / ${instruktur.target_jam} jam</div>
                                </div>
                            </div>
                        </button>
                    </h2>
                    <div id="collapseInstruktur${idx}" class="accordion-collapse collapse ${idx === 0 ? 'show' : ''}" data-bs-parent="#accordionInstruktur">
                        <div class="accordion-body">
                            <div class="row g-2 mb-3">
                                <div class="col-6 col-md-3"><div class="p-2 border rounded text-center bg-success-subtle"><div class="small text-muted">Hari Aktif</div><div class="fw-bold fs-5">${instruktur.total_hari_kerja}</div></div></div>
                                <div class="col-6 col-md-3"><div class="p-2 border rounded text-center bg-warning-subtle"><div class="small text-muted">Hari Cuti</div><div class="fw-bold fs-5">${instruktur.total_hari_cuti}</div></div></div>
                                <div class="col-6 col-md-3"><div class="p-2 border rounded text-center bg-danger-subtle"><div class="small text-muted">Hari Libur</div><div class="fw-bold fs-5">${instruktur.total_hari_libur}</div></div></div>
                                <div class="col-6 col-md-3"><div class="p-2 border rounded text-center bg-primary-subtle"><div class="small text-muted">Jam Aktif</div><div class="fw-bold fs-5">${instruktur.jam_aktif}</div></div></div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-3 small">
                                <span><span class="kal-legend-box kal-working"></span> Hari Aktif</span>
                                <span><span class="kal-legend-box kal-cuti"></span> Cuti</span>
                                <span><span class="kal-legend-box kal-libur"></span> Libur Nasional</span>
                                <span><span class="kal-legend-box kal-weekend"></span> Weekend</span>
                                <span><span class="kal-legend-box kal-empty"></span> Tidak Ada Aktivitas</span>
                            </div>
                            ${cutiHtml}
                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-calendar me-2"></i>Kalender Bulanan</h6>
                                    <span class="badge bg-info" id="bulanCounter_${instruktur.id}">1 dari ${totalBulan} bulan</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-3 p-2 bg-light rounded-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnPrevBulan_${instruktur.id}" onclick="showKalenderBulan(${instruktur.id}, window.__currentMonthIndex[${instruktur.id}] - 1)"><i class="fa-solid fa-chevron-left me-1"></i> Bulan Sebelumnya</button>
                                    <div class="flex-grow-1 text-center"><small class="text-muted">Gunakan tombol atau swipe untuk navigasi</small></div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnNextBulan_${instruktur.id}" onclick="showKalenderBulan(${instruktur.id}, window.__currentMonthIndex[${instruktur.id}] + 1)">Bulan Selanjutnya <i class="fa-solid fa-chevron-right ms-1"></i></button>
                                </div>
                                <div id="kalenderSlide_${instruktur.id}">
                                    ${totalBulan > 0 ? buildKalenderBulanHtml(instruktur, bulanKeys[0]) : '<div class="text-muted text-center py-4">Tidak ada data kalender.</div>'}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
        });

        return `
            <div class="mt-3">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body">
                        <h6 class="fw-semibold mb-3"><i class="fa-solid fa-calendar-days me-2"></i>Kalender Kinerja Instruktur</h6>
                        ${liburNasionalHtml}
                        <div class="accordion" id="accordionInstruktur">
                            ${accordionItems}
                        </div>
                    </div>
                </div>
            </div>
            <style>
                .kalender-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; background: #f8f9fa; padding: 6px; border-radius: 8px; }
                .kal-header { text-align: center; font-size: 11px; font-weight: 600; color: #6c757d; padding: 4px 0; }
                .kal-cell { aspect-ratio: 1; display: flex; align-items: center; justify-content: center; border-radius: 4px; font-size: 12px; cursor: pointer; transition: transform 0.15s; position: relative; }
                .kal-cell:hover { transform: scale(1.1); z-index: 2; }
                .kal-day { font-weight: 500; }
                .kal-empty { background: transparent; }
                .kal-working { background: #d1e7dd; color: #0f5132; }
                .kal-cuti { background: #fff3cd; color: #664d03; }
                .kal-libur { background: #f8d7da; color: #842029; }
                .kal-weekend { background: #e2e3e5; color: #41464b; }
                .kal-legend-box { display: inline-block; width: 14px; height: 14px; border-radius: 3px; vertical-align: middle; margin-right: 4px; }
                .kal-legend-box.kal-working { background: #d1e7dd; }
                .kal-legend-box.kal-cuti { background: #fff3cd; }
                .kal-legend-box.kal-libur { background: #f8d7da; }
                .kal-legend-box.kal-weekend { background: #e2e3e5; }
                .kal-legend-box.kal-empty { background: #f8f9fa; border: 1px dashed #adb5bd; }
                .kalender-bulan-slide { animation: slideInBulan 0.3s ease-out; }
                @keyframes slideInBulan { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
            </style>`;
    }

    // ======================================================================
    // KONTEN MODAL: PESERTA PUAS
    // ======================================================================

    function buildPesertaPuasContent(data) {
        const d = data.data_detail || {};
        const s = d.feedback_summary;

        if (!s) {
            return `<div class="ux-box small text-muted mt-3">Belum ada penilaian dari peserta untuk tahun ini.</div>`;
        }

        const tahun = s.tahun ?? '';
        const thr = Number(s.threshold ?? 3.5);
        const target = Number(s.target ?? data.nilai_target ?? 0);
        const total = Number(s.total) || 0;
        const puas = Number(s.puas) || 0;
        const tidak = Number(s.tidak_puas) || 0;
        const prog = Number(d.progress || 0);
        const skala = Number(s.skala_maks || 4);
        const qa = d.question_averages || [];
        const ms = d.monthly_summary || [];
        const dim = d.dimensi_summary || {};
        const rkmList = d.rkm_summary || [];
        const komRows = d.komentar_rows || [];
        const rows = d.feedback_rows || [];
        const codes = d.question_codes || [];
        const c = tone(skorOf(prog, target));

        let kurang = 0;
        if (target < 100 && prog < target) {
            kurang = Math.max(0, Math.ceil(((target / 100) * total - puas) / (1 - target / 100)));
        }

        const ok = prog >= target;
        const kesimpulan = kotakKesimpulan({
            ok,
            judul: ok ? 'Kepuasan peserta terhadap pelayanan & fasilitas sudah mencapai target' : 'Kepuasan peserta terhadap pelayanan & fasilitas masih di bawah target',
            isi: `Sebanyak <b>${NUM(puas)}</b> dari <b>${NUM(total)}</b> peserta tahun ${esc(tahun)} memberi nilai ≥ ${NUM(thr)} (<b>${PCF(prog)}</b>, target <b>${PCF(target)}</b>). Rata-rata keseluruhan <b>${f1(s.avg_overall)} / ${skala}</b>.`,
            langkah: ok ? '' : `Perlu sekitar ${NUM(kurang)} peserta puas tambahan. Tinjau kelas dan pertanyaan dengan nilai terendah di bawah.`
        });
        const fKontrol = barisKontrol(d.feedback_kontrol || [], {
            total_db: ['Total responden: hitung ulang langsung', 'num'],
            total_bulan: ['Total responden: per bulan vs total', 'num'],
            total_rkm: ['Total responden: per kelas vs total', 'num'],
            puas_bulan: ['Responden puas: per bulan vs total', 'num'],
            persen: ['Persentase puas: hitung ulang', 'pc']
        });
        const fCek = barisCek(d.feedback_cek || [], {
            semua_kosong: ['Responden mengosongkan seluruh 12 pertanyaan', 'Skor dibatasi minimal 1 sehingga dihitung belum puas.', 'masalah'],
            sebagian_kosong: ['Responden mengosongkan sebagian pertanyaan', 'Pertanyaan kosong bernilai 0 dalam rata-rata 12 item.', 'info'],
            luar_skala: ['Jawaban di luar skala 1 - 4', 'Perlu diperiksa kebenaran inputnya.', 'masalah'],
            tanpa_rkm: ['Penilaian tanpa ID RKM', 'Tetap dihitung KPI tetapi tidak terhubung ke kelas.', 'info'],
            tanpa_email: ['Penilaian tanpa email peserta', 'Sulit ditelusuri per peserta.', 'info'],
            tanpa_komentar: ['Responden tanpa komentar teks', 'Tidak mengisi komentar fasilitas maupun pelayanan.', 'info']
        });
        const auditTipe = fKontrol.salah > 0 ? 'bad' : (fCek.masalah > 0 ? 'warn' : 'ok');
        const auditTeks = fKontrol.salah > 0 ? fKontrol.salah + ' hitungan selisih' : (fCek.masalah > 0 ? fCek.masalah + ' jenis data perlu dicek' : 'Data & hitungan sesuai');

        const fAvg = Number(dim.fasilitas?.avg ?? 0);
        const pAvg = Number(dim.pelayanan?.avg ?? 0);
        const kuad = dim.kuadran || {};
        const msMap = {};
        ms.forEach(m => { msMap[m.bulan] = m; });

        const gridBulan = BULAN.map((nm, i) => {
            const m = msMap[bulanKey(Number(tahun) || new Date().getFullYear(), i + 1)];
            if (!m || !m.total) {
                return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fw-bold text-muted">-</div><div class="text-muted" style="font-size:.7rem;">0 resp</div></div></div>`;
            }
            const pct = Number(m.pct) || 0;
            const tipe = pct >= target ? 'ok' : (pct >= target * 0.85 ? 'warn' : 'bad');
            const st = UX_ST[tipe];
            return `<div class="col-4 col-md-3 col-xl-2"><div class="p-2 rounded-3 border text-center h-100" style="border-bottom:3px solid ${st.solid}!important;">
                <div class="small text-muted">${nm.slice(0, 3)}</div>
                <div class="fw-bold" style="color:${st.text};">${Math.round(pct)}%</div>
                <div class="text-muted" style="font-size:.7rem;">${NUM(m.puas)}/${NUM(m.total)} puas</div>
            </div></div>`;
        }).join('');

        const rankedAsc = [...qa].filter(q => (q.n || 0) > 0).sort((x, y) => Number(x.avg) - Number(y.avg));
        const qaHtml = rankedAsc.map((q, idx) => {
            const tipe = Number(q.avg) >= thr ? 'ok' : (Number(q.avg) >= 3.0 ? 'warn' : 'bad');
            return `<div class="d-flex justify-content-between align-items-center py-2 ${idx > 0 ? 'border-top' : ''} small">
                <div class="me-2"><span class="fw-semibold text-dark">${esc(q.kode)}</span> · ${esc(potongTeks(q.label, 42))} <span class="text-muted">(${esc(q.kategori)})</span></div>
                <div class="text-end flex-shrink-0">${uxPill(f1(q.avg) + '/4', tipe)}</div>
            </div>`;
        }).join('') || '<div class="small text-muted">Belum ada data pertanyaan.</div>';

        const kelasRendah = rkmList.filter(r => Number(r.avg) < thr);
        let tindakanItems = kelasRendah.slice(0, 5).map(r => ({
            judul: `${esc(r.nama_materi || 'Tanpa Materi')} · ${esc(r.perusahaan || '-')}`,
            ket: `${r.tanggal_awal ? TGLF(r.tanggal_awal) + (r.tanggal_akhir ? ' s.d. ' + TGLF(r.tanggal_akhir) : '') : '-'} · ${NUM(r.total)} peserta (${NUM(r.puas)} puas) · Fasilitas ${f1(r.avg_f)} · Pelayanan ${f1(r.avg_p)}`,
            kanan: uxPill('Skor ' + f1(r.avg) + '/4', 'bad')
        }));
        let judulTindakan = '5 Kelas belum puas dengan skor terendah';
        let ketTindakan = 'Kelas dengan rata-rata nilai fasilitas & pelayanan di bawah ' + NUM(thr) + ' untuk bahan evaluasi.';

        if (!tindakanItems.length) {
            judulTindakan = '5 Masukan peserta belum puas terbaru';
            ketTindakan = 'Komentar langsung dari peserta dengan rata-rata nilai di bawah ' + NUM(thr) + '.';
            tindakanItems = komRows.filter(k => !k.puas && (k.text_f || k.text_p)).slice(0, 5).map(k => ({
                judul: `${esc(k.nama_materi || 'Tanpa Materi')} · ${esc(k.perusahaan || '-')}`,
                ket: esc(potongTeks([k.text_f ? 'Fasilitas: ' + k.text_f : '', k.text_p ? 'Pelayanan: ' + k.text_p : ''].filter(Boolean).join(' | '), 110)),
                kanan: uxPill('Skor ' + f1(k.avg) + '/4', 'bad')
            }));
        }

        const ringkasan = `<div class="ux-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="ux-title">Ringkasan Dimensi & Kepuasan Bulanan (${esc(tahun)})</div>
                    <div class="ux-sub mb-0"><b>Fasilitas (F1–F5):</b> ${f1(fAvg)}/${skala} · <b>Pelayanan (P1–P7):</b> ${f1(pAvg)}/${skala} · Kuadran: <b>${NUM(kuad.puas_keduanya)}</b> puas keduanya, <b>${NUM(kuad.hanya_fasilitas_puas)}</b> hanya fasilitas, <b>${NUM(kuad.hanya_pelayanan_puas)}</b> hanya pelayanan, <b>${NUM(kuad.belum_puas_keduanya)}</b> belum puas keduanya.</div>
                </div>
                ${uxPill(auditTeks, auditTipe)}
            </div>
            <div class="row g-2">${gridBulan}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6"><div class="ux-box h-100 mb-0"><div class="ux-title">Nilai 12 Pertanyaan (Terendah di Atas)</div><div class="ux-sub">Seluruh item F1–F5 dan P1–P7 (batas puas ≥ ${NUM(thr)}).</div><div style="max-height:280px;overflow:auto;">${qaHtml}</div></div></div>
            <div class="col-lg-6">${uxTindakan(judulTindakan, ketTindakan, tindakanItems, 'Seluruh kelas memberi skor fasilitas & pelayanan ≥ ' + NUM(thr) + '.').replace('class="ux-box"', 'class="ux-box h-100 mb-0"')}</div>
        </div>`;

        const formatBarisKelas = (r) => [
            r.tanggal_awal ? TGLF(r.tanggal_awal) : '-',
            r.tanggal_akhir ? TGLF(r.tanggal_akhir) : '-',
            r.nama_materi || 'Tanpa Materi',
            r.perusahaan || '-',
            NUM(r.total),
            NUM(r.puas),
            NUM(r.tidak),
            f1(r.avg_f) + ' / 4',
            f1(r.avg_p) + ' / 4',
            f1(r.avg) + ' / 4',
            PCF(r.pct),
            { h: uxPill(Number(r.avg) >= thr ? 'Puas' : 'Belum puas', Number(r.avg) >= thr ? 'ok' : 'bad') }
        ];
        const kolKelas = ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Perusahaan', 'Peserta', 'Puas', 'Belum Puas', 'Fasilitas', 'Pelayanan', 'Skor', 'Persen', 'Status'];

        const barisKomentar = komRows.map(k => [
            k.tanggal_awal ? TGLF(k.tanggal_awal) : '-',
            k.tanggal_akhir ? TGLF(k.tanggal_akhir) : '-',
            k.nama_materi || 'Tanpa Materi',
            k.perusahaan || '-',
            f1(k.avg) + ' / 4',
            { h: uxPill(k.puas ? 'Puas' : 'Belum puas', k.puas ? 'ok' : 'bad') },
            k.text_f || '-',
            k.text_p || '-'
        ]);
        const barisQa = qa.map(q => [
            q.kode, q.kategori, q.label, f1(q.avg), q.min, q.max, NUM(q.n), NUM(q.kosong), PCF(q.pct_tinggi),
            { h: uxPill(Number(q.avg) >= thr ? 'Puas' : 'Belum puas', Number(q.avg) >= thr ? 'ok' : 'bad') }
        ]);
        const barisBulan = ms.map(m => [namaBulan(m.bulan), NUM(m.total), NUM(m.puas), NUM(m.tidak), f1(m.avg_f ?? 0), f1(m.avg_p ?? 0), f1(m.avg), NUM(m.komentar ?? 0), PCF(m.pct)]);

        const views = [
            gmView('responden', 'Feedback per Kelas', c, 'Penilaian Gabungan per Kelas (skor terendah di atas)', kolKelas, [4, 5, 6, 7, 8, 9, 10], rkmList.map(formatBarisKelas),
                ['Seluruh penilaian peserta dalam kelas yang sama digabung menjadi satu baris berdasarkan materi, perusahaan, dan tanggal kelas.']),
            gmView('tidak', 'Kelas Belum Puas', kelasRendah.length > 0 ? tone(0) : tone(100), 'Daftar Kelas Belum Puas (nilai < ' + NUM(thr) + ')', kolKelas, [4, 5, 6, 7, 8, 9, 10], kelasRendah.map(formatBarisKelas),
                ['Menampilkan kelas dengan rata-rata skor fasilitas dan pelayanan di bawah ' + NUM(thr) + '.']),
            gmView('question', '12 Pertanyaan (F2– dan P1-P7)', c, 'Nilai Rata-rata Seluruh 12 Pertanyaan', ['Kode', 'Kelompok', 'Pertanyaan', 'Rata-rata', 'Min', 'Max', 'Terisi', 'Kosong', '% Bagus', 'Status'], [3, 4, 5, 6, 7, 8], barisQa,
                ['Menampilkan skor lengkap untuk 5 pertanyaan Fasilitas dan 7 pertanyaan Pelayanan.']),
            gmView('monthly', 'Per Bulan', c, 'Ringkasan Kepuasan Tiap Bulan', ['Bulan', 'Peserta', 'Puas', 'Belum Puas', 'Fasilitas', 'Pelayanan', 'Rata Total', 'Komentar', '% Puas'], [1, 2, 3, 4, 5, 6, 7, 8], barisBulan,
                ['Perkembangan kepuasan peserta setiap bulan.']),
            gmView('komentar', 'Komentar Peserta', c, 'Komentar & Masukan Peserta', ['Tanggal Awal', 'Tanggal Selesai', 'Materi', 'Perusahaan', 'Skor', 'Status', 'Komentar Fasilitas', 'Komentar Pelayanan'], [4], barisKomentar,
                ['Menampilkan seluruh komentar teks dari peserta tahun ' + tahun + '.']),
            viewMetode(c, {
                sumber: 'Survei penilaian peserta (5 pertanyaan Fasilitas F1–F5 dan 7 pertanyaan Pelayanan P1–P7).',
                periode: 'Tahun ' + tahun + ' (1 Januari sampai 31 Desember).',
                masuk: NUM(total) + ' responden (' + NUM(puas) + ' puas, ' + NUM(tidak) + ' belum puas).',
                keluar: 'Tidak ada data yang dikecualikan. Pertanyaan kosong bernilai 0 lalu rata-rata dibatasi 1–4.',
                kelompok: 'Per komentar, per kelas (RKM), per pertanyaan, dan per bulan.',
                rumus: 'Peserta puas bila rata-rata 12 pertanyaan ≥ ' + NUM(thr) + '. Capaian = peserta puas ÷ seluruh peserta × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(prog) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', fKontrol.salah === 0 ? tone(100) : tone(0), 'Cek Keakuratan Angka', ['Pemeriksaan', 'Hasil', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], fKontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', fCek.masalah === 0 ? tone(100) : tone(0), 'Cek Kelengkapan Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], fCek.baris, KET_CEK)
        ];

        return kesimpulan + susunAnalisis(ringkasan, views);
    }

    function initPesertaPuas() {
        initAnalisis();
    }

    function initPesertaPuas(data) {
        const d = data.data_detail || {};
        const s = d.feedback_summary;
        if (!s || !document.getElementById('ppTableWrap')) return;

        const thr = s.threshold ?? 3.5;
        const codes = d.question_codes || [];
        const rows = d.feedback_rows || [];
        const qa = d.question_averages || [];
        const ms = d.monthly_summary || [];
        const rkmList = d.rkm_summary || [];
        const komRows = d.komentar_rows || [];

        const ACCENT = '#6366f1',
            ACCENT_SOFT = 'rgba(99,102,241,.78)';
        const MUTED = '#e2e8f0',
            BAD = 'rgba(244,63,94,.8)';

        const potong = (t, n) => potongTeks(t, n);

        const badgeStatus = (puas) => (puas ? '<span class="badge bg-success">Puas</span>' : '<span class="badge bg-danger">Belum Puas</span>');
        const avgCell = (v) => `<strong class="${v >= thr ? 'text-success' : 'text-danger'}">${f2(v)}</strong>`;

        const questionColumns = codes.map((c) => {
            const q = qa.find((x) => x.kode === c);
            const full = q ? q.label : c;
            return {
                title: `<span style="display:inline-block;white-space:normal;min-width:150px;">${esc(c)}: ${esc(full)}</span>`,
                className: 'text-center',
            };
        });

        const feedbackCols = [
            { title: 'No' },
            { title: 'Tanggal' },
            { title: 'Materi' },
            ...questionColumns,
            { title: 'Fasilitas (F)', className: 'text-center' },
            { title: 'Pelayanan (P)', className: 'text-center' },
            { title: 'Rata-rata', className: 'text-center' },
            { title: 'Status', className: 'text-center' },
            { title: 'Komentar' },
        ];
        const toFeedbackData = (list) =>
            list.map((r, i) => [
                i + 1,
                r.tanggal,
                esc(r.nama_materi || 'Tanpa Materi'),
                ...r.scores.map((v) => (v === null ? '<span class="text-muted">-</span>' : String(Number(v)))),
                f1(r.avg_f ?? 0),
                f1(r.avg_p ?? 0),
                avgCell(r.avg),
                badgeStatus(r.puas),
                r.komentar ? `<small>${esc(r.komentar)}</small>` : '<span class="text-muted">-</span>',
            ]);

        const fKontrol = barisKontrol(d.feedback_kontrol || [], {
            total_db: ['Total responden: database vs hitungan', 'num'],
            total_bulan: ['Total responden: tabel bulan vs total', 'num'],
            total_rkm: ['Total responden: tabel kelas vs total', 'num'],
            puas_bulan: ['Responden puas: tabel bulan vs total', 'num'],
            persen: ['Persentase puas: hitung ulang', 'pc'],
        });
        const fCek = barisCek(d.feedback_cek || [], {
            semua_kosong: ['Responden mengosongkan seluruh 12 pertanyaan', 'Skor dibatasi minimal 1 sehingga dihitung belum puas.', 'masalah'],
            sebagian_kosong: ['Responden mengosongkan sebagian pertanyaan', 'Pertanyaan kosong bernilai 0 dalam rata-rata 12 item.', 'info'],
            luar_skala: ['Jawaban di luar skala 1 - 4', 'Perlu diperiksa validitas inputnya.', 'masalah'],
            tanpa_rkm: ['Feedback tanpa ID RKM', 'Tetap dihitung KPI tetapi tidak terhubung ke kelas.', 'info'],
            tanpa_email: ['Feedback tanpa email peserta', 'Sulit ditelusuri per peserta.', 'info'],
            tanpa_komentar: ['Responden tanpa komentar teks', 'Tidak mengisi TextF maupun TextP.', 'info'],
        });

        let activeFilter = { bulan: '', rkm: '', komType: 'all' };

        const filterFeedbackRows = (base) =>
            base.filter((r) => {
                if (activeFilter.bulan && r.bulan !== activeFilter.bulan) return false;
                if (activeFilter.rkm) {
                    if (activeFilter.rkm === 'tanpa_rkm' && r.id_rkm) return false;
                    if (activeFilter.rkm !== 'tanpa_rkm' && String(r.id_rkm) !== String(activeFilter.rkm)) return false;
                }
                return true;
            });

        const views = {
            total: {
                title: '<i class="fa-solid fa-comments text-primary me-2"></i>Semua Penilaian Peserta',
                columns: feedbackCols,
                data: () => toFeedbackData(filterFeedbackRows(rows)),
            },
            puas: {
                title: `<i class="fa-solid fa-thumbs-up text-success me-2"></i>Peserta Puas (nilai ${thr} ke atas)`,
                columns: feedbackCols,
                data: () => toFeedbackData(filterFeedbackRows(rows.filter((r) => r.puas))),
            },
            tidak: {
                title: `<i class="fa-solid fa-thumbs-down text-danger me-2"></i>Peserta Belum Puas (nilai di bawah ${thr})`,
                columns: feedbackCols,
                data: () => toFeedbackData(filterFeedbackRows(rows.filter((r) => !r.puas))),
            },
            question: {
                title: '<i class="fa-solid fa-list-check text-info me-2"></i>Nilai Rata-rata Seluruh 12 Pertanyaan',
                columns: [
                    { title: 'Kode', className: 'text-center' },
                    { title: 'Kelompok' },
                    { title: 'Pertanyaan' },
                    { title: 'Rata-rata', className: 'text-center' },
                    { title: 'Min', className: 'text-center' },
                    { title: 'Max', className: 'text-center' },
                    { title: 'Terisi', className: 'text-center' },
                    { title: 'Kosong', className: 'text-center' },
                    { title: `% Nilai Bagus (>= ${thr})`, className: 'text-center' },
                    { title: 'Status', className: 'text-center' },
                ],
                data: () =>
                    qa.map((q) => [
                        `<strong>${esc(q.kode)}</strong>`,
                        esc(q.kategori),
                        esc(q.label),
                        avgCell(q.avg),
                        q.min,
                        q.max,
                        q.n ?? '-',
                        q.kosong ?? 0,
                        f1(q.pct_tinggi) + '%',
                        badgeStatus(q.avg >= thr),
                    ]),
            },
            monthly: {
                title: '<i class="fa-solid fa-calendar-check text-warning me-2"></i>Ringkasan Tiap Bulan (klik bulan untuk lihat responden)',
                columns: [
                    { title: 'Bulan' },
                    { title: 'Peserta', className: 'text-center' },
                    { title: 'Puas', className: 'text-center' },
                    { title: 'Belum Puas', className: 'text-center' },
                    { title: 'Rata Fasilitas', className: 'text-center' },
                    { title: 'Rata Pelayanan', className: 'text-center' },
                    { title: 'Rata Total', className: 'text-center' },
                    { title: 'Komentar', className: 'text-center' },
                    { title: '% Peserta Puas', className: 'text-center' },
                ],
                data: () =>
                    ms.map((m) => [
                        `<button type="button" class="btn btn-link btn-sm p-0 fw-semibold pp-drill-bulan" data-bulan="${esc(m.bulan)}">${namaBulan(m.bulan)}</button>`,
                        m.total,
                        `<span class="text-success fw-semibold">${m.puas}</span>`,
                        `<span class="text-danger fw-semibold">${m.tidak}</span>`,
                        f2(m.avg_f ?? 0),
                        f2(m.avg_p ?? 0),
                        avgCell(m.avg),
                        m.komentar ?? 0,
                        `<div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar ${m.pct >= (s.target || 0) ? 'bg-success' : 'bg-warning'}" style="width:${m.pct}%"></div></div><small class="fw-semibold">${f1(m.pct)}%</small></div>`,
                    ]),
            },
            komentar: {
                title: '<i class="fa-solid fa-message text-primary me-2"></i>Komentar & Masukan Peserta',
                columns: [
                    { title: 'No' },
                    { title: 'Tanggal' },
                    { title: 'Materi' },
                    { title: 'Email' },
                    { title: 'Rata-rata', className: 'text-center' },
                    { title: 'Status', className: 'text-center' },
                    { title: 'Komentar Fasilitas (TextF)' },
                    { title: 'Komentar Pelayanan (TextP)' },
                ],
                data: () =>
                    komRows
                        .filter((k) => {
                            if (activeFilter.komType === 'belum') return !k.puas;
                            if (activeFilter.komType === 'puas') return k.puas;
                            if (activeFilter.komType === 'text_f') return !!k.text_f;
                            if (activeFilter.komType === 'text_p') return !!k.text_p;
                            return true;
                        })
                        .map((k, i) => [
                            i + 1,
                            k.tanggal,
                            esc(k.nama_materi || 'Tanpa Materi'),
                            esc(k.email || '-'),
                            avgCell(k.avg),
                            badgeStatus(k.puas),
                            k.text_f ? `<small>${esc(k.text_f)}</small>` : '<span class="text-muted">-</span>',
                            k.text_p ? `<small>${esc(k.text_p)}</small>` : '<span class="text-muted">-</span>',
                        ]),
            },
            rkm: {
                title: '<i class="fa-solid fa-chalkboard text-info me-2"></i>Kepuasan Per Materi / Kelas (klik materi untuk lihat responden)',
                columns: [
                    { title: 'Materi' },
                    { title: 'Tanggal Awal' },
                    { title: 'Tanggal Selesai' },
                    { title: 'Responden', className: 'text-center' },
                    { title: 'Puas', className: 'text-center' },
                    { title: 'Belum Puas', className: 'text-center' },
                    { title: 'Rata Fasilitas', className: 'text-center' },
                    { title: 'Rata Pelayanan', className: 'text-center' },
                    { title: 'Rata Total', className: 'text-center' },
                    { title: '% Puas', className: 'text-center' },
                    { title: 'Komentar', className: 'text-center' },
                ],
                data: () =>
                    rkmList.map((r) => [
                        `<button type="button" class="btn btn-link btn-sm p-0 fw-semibold pp-drill-rkm text-start" data-rkm="${r.id_rkm ? esc(r.id_rkm) : 'tanpa_rkm'}">${esc(r.nama_materi || 'Tanpa Materi')}</button>`,
                        r.tanggal_awal ? TGLF(r.tanggal_awal) : '-',
                        r.tanggal_akhir ? TGLF(r.tanggal_akhir) : '-',
                        r.total,
                        `<span class="text-success fw-semibold">${r.puas}</span>`,
                        `<span class="text-danger fw-semibold">${r.tidak}</span>`,
                        f1(r.avg_f),
                        f1(r.avg_p),
                        avgCell(r.avg),
                        f1(r.pct) + '%',
                        r.jumlah_komentar,
                    ]),
            },
            cek: {
                title: '<i class="fa-solid fa-shield-halved text-primary me-2"></i>Kualitas Data & Hitung Ulang',
                columns: [
                    { title: 'Jenis Pemeriksaan' },
                    { title: 'Item / Temuan' },
                    { title: 'Nilai / Jumlah', className: 'text-center' },
                    { title: 'Keterangan / Pembanding' },
                    { title: 'Status', className: 'text-center' },
                ],
                data: () => [
                    ...fKontrol.baris.map((r) => ['Hitung Ulang', r[0], `${r[1]} vs ${r[2]}`, `Selisih: ${r[3]}`, r[4].h]),
                    ...fCek.baris.map((r) => ['Kualitas Data', r[0], r[1], r[3], r[4].h]),
                ],
            },
        };

        let currentView = 'total';

        function renderFilters() {
            const parts = [];
            if (['total', 'puas', 'tidak'].includes(currentView)) {
                if (activeFilter.bulan) {
                    parts.push(
                        `<button type="button" class="btn btn-sm btn-outline-primary pp-clear-bulan">Bulan: ${esc(namaBulan(activeFilter.bulan))} &times;</button>`,
                    );
                }
                if (activeFilter.rkm) {
                    parts.push(
                        `<button type="button" class="btn btn-sm btn-outline-primary pp-clear-rkm">${activeFilter.rkm === 'tanpa_rkm' ? 'Tanpa RKM' : 'RKM #' + esc(activeFilter.rkm)} &times;</button>`,
                    );
                }
            }
            if (currentView === 'komentar') {
                const opts = [
                    ['all', 'Semua'],
                    ['belum', 'Belum Puas'],
                    ['puas', 'Puas'],
                    ['text_f', 'Ada Komentar Fasilitas'],
                    ['text_p', 'Ada Komentar Pelayanan'],
                ];
                parts.push(
                    `<select class="form-select form-select-sm pp-kom-filter" style="width:auto;">${opts.map(([v, l]) => `<option value="${v}" ${activeFilter.komType === v ? 'selected' : ''}>${l}</option>`).join('')}</select>`,
                );
            }
            parts.push('<span class="badge bg-secondary" id="ppTableCount"></span>');
            $('#ppTableFilters').html(parts.join(''));
        }

        function renderView(key) {
            const v = views[key];
            if (!v) return;
            currentView = key;

            if ($.fn.DataTable.isDataTable('#ppTable')) $('#ppTable').DataTable().destroy();
            $('#ppTableWrap').html('<table id="ppTable" class="table table-sm table-hover table-bordered align-middle w-100"></table>');

            renderFilters();
            const tableData = v.data();
            $('#ppTableTitle').html(v.title);
            $('#ppTableCount').text(tableData.length + ' baris');

            const dt = $('#ppTable').DataTable({
                data: tableData,
                columns: v.columns,
                pageLength: 10,
                lengthChange: false,
                deferRender: true,
                scrollX: true,
                language: {
                    search: 'Cari:',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    emptyTable: 'Tidak ada data yang tersedia',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: { next: 'Selanjutnya', previous: 'Sebelumnya' },
                },
            });
            setTimeout(() => dt.columns.adjust(), 50);

            $('.pp-card').removeClass('active');
            $(`.pp-card[data-view="${key}"]`).addClass('active');
        }

        $('#bodyContentDetailTarget')
            .off('click.pp keydown.pp change.pp')
            .on('click.pp', '.pp-card', function () {
                renderView($(this).data('view'));
            })
            .on('keydown.pp', '.pp-card', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    renderView($(this).data('view'));
                }
            })
            .on('click.pp', '.pp-drill-bulan', function () {
                activeFilter.bulan = $(this).data('bulan');
                renderView('total');
            })
            .on('click.pp', '.pp-drill-rkm', function () {
                activeFilter.rkm = $(this).data('rkm');
                renderView('total');
            })
            .on('click.pp', '.pp-clear-bulan', function () {
                activeFilter.bulan = '';
                renderView(currentView);
            })
            .on('click.pp', '.pp-clear-rkm', function () {
                activeFilter.rkm = '';
                renderView(currentView);
            })
            .on('change.pp', '.pp-kom-filter', function () {
                activeFilter.komType = $(this).val();
                renderView('komentar');
            });

        renderView('total');

        if (typeof Chart === 'undefined') return;

        const cq = document.getElementById('ppChartQuestion');
        if (cq) {
            new Chart(cq, {
                type: 'bar',
                data: {
                    labels: qa.map((q) => q.kode + ': ' + potong(q.label, 28)),
                    datasets: [
                        {
                            label: 'Nilai rata-rata',
                            data: qa.map((q) => q.avg),
                            backgroundColor: qa.map((q) => (q.avg >= thr ? ACCENT_SOFT : BAD)),
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { title: (i) => qa[i[0].dataIndex].kode + ' - ' + qa[i[0].dataIndex].label } },
                    },
                    scales: { x: { min: 0, max: 4 } },
                },
            });
        }

        const cd = document.getElementById('ppChartDist');
        if (cd) {
            const dist = d.rating_distribution || {};
            const labels = Object.keys(dist);
            new Chart(cd, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Jumlah Peserta',
                            data: Object.values(dist),
                            backgroundColor: labels.map((l) => (l.startsWith('3.5') || l === '4.0' ? ACCENT_SOFT : MUTED)),
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });
        }

        const cm = document.getElementById('ppChartMonthly');
        if (cm) {
            new Chart(cm, {
                type: 'bar',
                data: {
                    labels: ms.map((m) => namaBulan(m.bulan)),
                    datasets: [
                        { label: 'Puas', data: ms.map((m) => m.puas), backgroundColor: ACCENT_SOFT, borderRadius: 4, stack: 's' },
                        { label: 'Belum Puas', data: ms.map((m) => m.tidak), backgroundColor: MUTED, borderRadius: 4, stack: 's' },
                        {
                            label: '% Peserta Puas',
                            data: ms.map((m) => m.pct),
                            type: 'line',
                            borderColor: '#f59e0b',
                            backgroundColor: 'transparent',
                            borderWidth: 3,
                            tension: 0.35,
                            yAxisID: 'y1',
                            pointRadius: 5,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#f59e0b',
                            pointBorderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: {
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah peserta' } },
                        y1: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, ticks: { callback: (v) => v + '%' } },
                        x: { stacked: true },
                    },
                },
            });
        }
    }

    // ======================================================================
    // PERAKITAN, EVENT, DAN SKELETON
    // ======================================================================

    function buildContents(data, mode) {
        const dd = data.data_detail || {};
        const cond = data.condition || '';
        const isPesertaPuas = isPesertaPuasRoute(cond);
        const karyawan = buildKaryawan(data);
        const pesertaPuas = isPesertaPuas ? buildPesertaPuasContent(data) : '';
        const wrap = (h) => (h ? `<div class="kpi-extra">${h}</div>` : '');

        return {
            isPesertaPuas,
            karyawanList: karyawan.list,
            karyawanHtml: karyawan.html,
            trafikSales: wrap(buildTrafikSales(data, dd, cond, mode) + buildAnalisis(dd.analisis)),
            kontribusiSales: wrap(buildKontribusiSales(dd, cond, mode)),
            pieChart: buildPie(data, dd, cond, mode, karyawan.list),
            statisticChart: wrap(buildStatistic(data, dd, cond, mode, pesertaPuas, isPesertaPuas)),
            kalenderInstruktur: wrap(buildKalender(dd)),
            pesertaPuas: wrap(pesertaPuas),
        };
    }

    function bindTargetInputs(mode) {
        document.querySelectorAll('.target-input').forEach((input) => {
            if (!input) return;
            let timeout = null;
            input.addEventListener('input', function () {
                const el = this;
                const row = el.closest('tr');
                if (!row) return;
                const spinner = row.querySelector('.loading-spinner');
                const feedback = row.querySelector('.update-feedback');
                clearTimeout(timeout);
                if (feedback) feedback.style.display = 'none';
                timeout = setTimeout(() => {
                    const idDetailPerson = el.dataset.idDetail;
                    const kodeKaryawan = el.dataset.kodeKaryawan;
                    const newTarget = (el.value || '').toString().replace(/\./g, '');
                    if (!idDetailPerson) {
                        el.classList.add('is-invalid');
                        return;
                    }
                    if (spinner) spinner.style.display = 'inline-block';
                    el.disabled = true;
                    $.ajax({
                        url: CFG[mode].updateTargetUrl(),
                        method: 'POST',
                        data: {
                            _token: global.KPI_CONFIG.csrfToken,
                            id_detailPerson: idDetailPerson,
                            kode_karyawan: kodeKaryawan,
                            presentase_kemampuan: newTarget,
                        },
                        success: function (response) {
                            if (spinner) spinner.style.display = 'none';
                            el.disabled = false;
                            if (feedback) {
                                feedback.style.display = 'inline-block';
                                setTimeout(() => {
                                    feedback.style.display = 'none';
                                }, 2000);
                            }
                            el.classList.remove('is-invalid');
                            el.classList.add('is-valid');
                            setTimeout(() => el.classList.remove('is-valid'), 2000);
                            if (response?.data) {
                                const percentageCell = row.querySelector('td:nth-child(5)');
                                const statusCell = row.querySelector('td:nth-child(6)');
                                if (percentageCell && response.data.percentage)
                                    percentageCell.innerHTML = `<strong class="${response.data.status === 'achieved' ? 'text-success' : 'text-warning'}">${f1(response.data.percentage)}%</strong>`;
                                if (statusCell && response.data.status) {
                                    const statusClass = response.data.status === 'achieved' ? 'badge-success' : 'badge-warning';
                                    statusCell.innerHTML = `<span class="badge ${statusClass}">${response.data.status.toUpperCase()}</span>`;
                                }
                            }
                        },
                        error: function () {
                            if (spinner) spinner.style.display = 'none';
                            el.disabled = false;
                            el.classList.add('is-invalid');
                        },
                    });
                }, 1000);
            });
            input.addEventListener('blur', function () {
                const value = (this.value || '').toString().replace(/\./g, '');
                if (value) this.value = Number(value).toLocaleString('id-ID');
            });
            input.addEventListener('focus', function () {
                const value = (this.value || '').toString().replace(/\./g, '');
                if (value) this.value = value;
            });
        });
    }

    function bindGapForm() {
        $(document)
            .off('submit', '#formGapKompetensi')
            .on('submit', '#formGapKompetensi', function (e) {
                e.preventDefault();
                $.ajax({
                    url: global.KPI_CONFIG.updateGapKompetensi,
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function () {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Berhasil diupdate.', timer: 2000, showConfirmButton: false }).then(() => {
                                $('#detailTargetModal').modal('hide');
                                if (typeof global.loadContentForm === 'function') global.loadContentForm();
                            });
                        }
                    },
                    error: function (err) {
                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Gagal!', html: err.responseJSON?.message || 'Terjadi kesalahan' });
                    },
                });
            });
    }

    function bindStatistic(dd) {
        const monthlyData = dd.monthly_data || {};
        const dailyData = dd.daily_breakdown_per_month || {};
        let statisticChart = null;
        const statisticCtx = document.getElementById('StatisticChart');

        const renderStatistic = (labels, values, label) => {
            if (!statisticCtx || typeof Chart === 'undefined') return;
            if (statisticChart) statisticChart.destroy();
            const safeValues = (values || []).map((v) => Number(v) || 0);
            const maxValue = safeValues.length > 0 ? Math.max(...safeValues) : 100;
            statisticChart = new Chart(statisticCtx, {
                type: 'line',
                data: {
                    labels: labels || [],
                    datasets: [
                        {
                            label: label || 'Data',
                            data: safeValues,
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99,102,241,.10)',
                            borderWidth: 3,
                            pointRadius: 4,
                            tension: 0.4,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, suggestedMax: maxValue + 3, ticks: { count: 6, precision: 0, callback: (v) => Math.round(v) } } },
                },
            });
        };

        const monthLabels = Object.keys(monthlyData).map(namaBulan);
        const monthValues = Object.values(monthlyData).map((v) => Number(v) || 0);
        renderStatistic(monthLabels, monthValues, 'Rata-rata');

        $('#filterType')
            .off('change')
            .on('change', function () {
                if (this.value === 'month') {
                    $('#filterMonth').removeClass('d-none').empty().append('<option value="">Pilih Bulan</option>');
                    Object.keys(dailyData).forEach((monthKey) => {
                        if (monthKey) $('#filterMonth').append(`<option value="${monthKey}">${namaBulan(monthKey)}</option>`);
                    });
                    if (statisticChart) statisticChart.destroy();
                } else {
                    $('#filterMonth').addClass('d-none');
                    renderStatistic(monthLabels, monthValues, 'Rata-rata');
                }
            });

        $('#filterMonth')
            .off('change')
            .on('change', function () {
                const selectedMonth = this.value;
                if (!selectedMonth || !dailyData[selectedMonth]) return;
                const dayLabels = Object.keys(dailyData[selectedMonth]).map((d) => (d || '').substring(8));
                const dayValues = Object.values(dailyData[selectedMonth]).map((v) => Number(v) || 0);
                renderStatistic(dayLabels, dayValues, `Tanggal ${namaBulan(selectedMonth)}`);
            });
    }

    function afterRender(data, mode, contents) {
        const dd = data.data_detail || {};

        initAnalisis();

        // BARU
        if (contents && contents.isPesertaPuas) initPesertaPuas(data);

        if (dd.analisis && dd.analisis.tipe === 'gm_kepuasan' && document.getElementById('gkTableWrap')) {
            const g = dd.analisis.data || {};
            const batas = Number(g.batas) || 3.5;
            const target = Number(g.target) || 0;
            const sesi = g.sesi_rows || [];
            const KAT = ['Materi', 'Pelayanan', 'Fasilitas', 'Instruktur'];
            const kategori = Object.keys(g.kategori || {})
                .map((k) => ({ kategori: k, avg: Number(g.kategori[k]) || 0 }))
                .filter((k) => k.avg > 0);
            const bulan = Object.keys(g.per_bulan || {})
                .sort()
                .map((k) => {
                    const b = g.per_bulan[k];
                    return { bulan: k, sesi: b.sesi, puas: b.puas, tidak: b.sesi - b.puas, avg: b.avg, pct: b.sesi > 0 ? (b.puas / b.sesi) * 100 : 0 };
                });

            const badgeStatus = (p) => (p ? '<span class="badge bg-success">Puas</span>' : '<span class="badge bg-danger">Belum Puas</span>');
            const avgCell = (v) => `<strong class="${v >= batas ? 'text-success' : 'text-danger'}">${f2(v)}</strong>`;

            const sesiCols = [
                { title: 'No' },
                { title: 'Tanggal Kelas' },
                { title: 'Materi' },
                { title: 'Instruktur' },
                { title: 'Responden', className: 'text-center' },
                { title: 'Nilai Materi', className: 'text-center' },
                { title: 'Nilai Pelayanan', className: 'text-center' },
                { title: 'Nilai Fasilitas', className: 'text-center' },
                { title: 'Nilai Instruktur', className: 'text-center' },
                { title: 'Nilai Rata-rata', className: 'text-center' },
                { title: 'Status', className: 'text-center' },
            ];
            const toSesi = (list) =>
                list.map((r, i) => [
                    i + 1,
                    r.tanggal || '-',
                    esc(r.materi),
                    esc(r.instruktur),
                    r.peserta,
                    ...KAT.map((k) => f2((r.kat || {})[k])),
                    avgCell(r.avg),
                    badgeStatus(r.puas),
                ]);

            const views = {
                total: {
                    title: '<i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Semua Sesi Pelatihan',
                    columns: sesiCols,
                    data: () => toSesi(sesi),
                },
                puas: {
                    title: `<i class="fa-solid fa-thumbs-up text-success me-2"></i>Sesi Puas (nilai ${NUM(batas)} ke atas)`,
                    columns: sesiCols,
                    data: () => toSesi(sesi.filter((r) => r.puas)),
                },
                tidak: {
                    title: `<i class="fa-solid fa-thumbs-down text-danger me-2"></i>Sesi Belum Puas (nilai di bawah ${NUM(batas)})`,
                    columns: sesiCols,
                    data: () => toSesi(sesi.filter((r) => !r.puas)),
                },
                kategori: {
                    title: '<i class="fa-solid fa-list-check text-info me-2"></i>Nilai Rata-rata Tiap Kategori',
                    columns: [{ title: 'Kategori' }, { title: 'Nilai Rata-rata', className: 'text-center' }, { title: 'Status', className: 'text-center' }],
                    data: () => kategori.map((k) => [esc(k.kategori), avgCell(k.avg), badgeStatus(k.avg >= batas)]),
                },
                monthly: {
                    title: '<i class="fa-solid fa-calendar-check text-warning me-2"></i>Ringkasan Tiap Bulan',
                    columns: [
                        { title: 'Bulan' },
                        { title: 'Jumlah Sesi', className: 'text-center' },
                        { title: 'Sesi Puas', className: 'text-center' },
                        { title: 'Sesi Belum Puas', className: 'text-center' },
                        { title: 'Nilai Rata-rata', className: 'text-center' },
                        { title: '% Sesi Puas', className: 'text-center' },
                    ],
                    data: () =>
                        bulan.map((m) => [
                            `<strong>${namaBulan(m.bulan)}</strong>`,
                            m.sesi,
                            `<span class="text-success fw-semibold">${m.puas}</span>`,
                            `<span class="text-danger fw-semibold">${m.tidak}</span>`,
                            avgCell(m.avg),
                            `<div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar ${m.pct >= target ? 'bg-success' : 'bg-warning'}" style="width:${m.pct}%"></div></div><small class="fw-semibold">${f1(m.pct)}%</small></div>`,
                        ]),
                },
            };

            const renderGk = (key) => {
                const v = views[key];
                if (!v) return;
                if ($.fn.DataTable.isDataTable('#gkTable')) $('#gkTable').DataTable().destroy();
                $('#gkTableWrap').html('<table id="gkTable" class="table table-sm table-hover table-bordered align-middle w-100"></table>');
                const rowsData = v.data();
                $('#gkTableTitle').html(v.title);
                $('#gkTableCount').text(rowsData.length + ' baris');
                const dt = $('#gkTable').DataTable({
                    data: rowsData,
                    columns: v.columns,
                    pageLength: 10,
                    lengthChange: false,
                    deferRender: true,
                    scrollX: true,
                    language: {
                        search: 'Cari:',
                        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        emptyTable: 'Tidak ada data yang tersedia',
                        zeroRecords: 'Data tidak ditemukan',
                        paginate: { next: 'Selanjutnya', previous: 'Sebelumnya' },
                    },
                });
                setTimeout(() => dt.columns.adjust(), 50);
                $('.gk-card').removeClass('active');
                $(`.gk-card[data-view="${key}"]`).addClass('active');
            };

            $('#bodyContentDetailTarget')
                .off('click.gk keydown.gk')
                .on('click.gk', '.gk-card', function () {
                    renderGk($(this).data('view'));
                })
                .on('keydown.gk', '.gk-card', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        renderGk($(this).data('view'));
                    }
                });
            renderGk('total');

            if (typeof Chart !== 'undefined') {
                const ck = document.getElementById('gkChartKategori');
                if (ck)
                    new Chart(ck, {
                        type: 'bar',
                        data: {
                            labels: kategori.map((k) => k.kategori),
                            datasets: [
                                {
                                    label: 'Nilai rata-rata',
                                    data: kategori.map((k) => k.avg),
                                    backgroundColor: kategori.map((k) => (k.avg >= batas ? IND_S : RED_S)),
                                    borderRadius: 6,
                                },
                            ],
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { x: { min: 0, max: 4 } },
                        },
                    });

                const cdt = document.getElementById('gkChartDist');
                if (cdt) {
                    const dist = g.distribusi || {};
                    const labels = Object.keys(dist);
                    new Chart(cdt, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [
                                {
                                    label: 'Jumlah Sesi',
                                    data: Object.values(dist),
                                    backgroundColor: labels.map((l) => (l.startsWith('3.5') || l === '4.0' ? IND_S : MUT)),
                                    borderRadius: 6,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                        },
                    });
                }

                const cmo = document.getElementById('gkChartMonthly');
                if (cmo)
                    new Chart(cmo, {
                        type: 'bar',
                        data: {
                            labels: bulan.map((m) => namaBulan(m.bulan)),
                            datasets: [
                                { label: 'Puas', data: bulan.map((m) => m.puas), backgroundColor: IND_S, borderRadius: 4, stack: 's' },
                                { label: 'Belum Puas', data: bulan.map((m) => m.tidak), backgroundColor: MUT, borderRadius: 4, stack: 's' },
                                {
                                    label: '% Sesi Puas',
                                    data: bulan.map((m) => m.pct),
                                    type: 'line',
                                    borderColor: '#f59e0b',
                                    backgroundColor: 'transparent',
                                    borderWidth: 3,
                                    tension: 0.35,
                                    yAxisID: 'y1',
                                    pointRadius: 5,
                                    pointBackgroundColor: '#fff',
                                    pointBorderColor: '#f59e0b',
                                    pointBorderWidth: 2,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { position: 'bottom' } },
                            scales: {
                                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah sesi' } },
                                y1: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, ticks: { callback: (v) => v + '%' } },
                                x: { stacked: true },
                            },
                        },
                    });
            }
        }

        const doughnutCtx = document.getElementById('MyChartDoughtnut');
        if (doughnutCtx && typeof Chart !== 'undefined') {
            const existing = Chart.getChart ? Chart.getChart(doughnutCtx) : null;
            if (existing) existing.destroy();
            const pie = dd.pie_chart || { above: 0, below: 0 };
            const labels = dd.is_inverse === true ? ['Dalam batas target', 'Melebihi target'] : ['Above', 'Below'];
            new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{ label: 'Jumlah', data: [pie.above ?? 0, pie.below ?? 0], backgroundColor: ['#6366f1', '#e2e8f0'], hoverOffset: 4 }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } } },
            });
        }

        bindTargetInputs(mode);
        bindGapForm();
        bindStatistic(dd);

        document.querySelectorAll('.btn-toggle-desc').forEach((btn) => {
            if (!btn) return;
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');
                const textEl = targetId ? document.getElementById(targetId) : null;
                if (!textEl) return;
                if (textEl.classList.contains('expanded')) {
                    textEl.classList.remove('expanded');
                    this.innerText = 'Lihat Selengkapnya';
                } else {
                    textEl.classList.add('expanded');
                    this.innerText = 'Sembunyikan';
                }
            });
        });
    }

    function skeleton(mode) {
        if (mode === 'index') {
            return `
            <div class="skeleton-modal-content">
                <div class="skeleton-modal-header">
                    <div>
                        <div class="skeleton" style="width: 200px; height: 24px; margin-bottom: 8px;"></div>
                        <div class="skeleton" style="width: 120px; height: 14px;"></div>
                    </div>
                    <div class="skeleton" style="width: 32px; height: 32px; border-radius: 8px;"></div>
                </div>
                <div class="modal-body pt-2">
                    <div class="skeleton-progress-section">
                        <div class="skeleton-progress-header">
                            <div class="skeleton-badge skeleton"></div>
                            <div class="skeleton" style="width: 150px; height: 14px;"></div>
                        </div>
                        <div class="skeleton-progress-stats">
                            <div class="skeleton-stat"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                            <div class="skeleton-stat"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                            <div class="skeleton-stat"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                        </div>
                        <div class="skeleton-progress-bar skeleton"></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="skeleton-info-card">
                                <div class="skeleton-title skeleton"></div>
                                <div class="skeleton-info-row"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                                <div class="skeleton-info-row"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                                <div class="skeleton-info-row"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="skeleton-info-card">
                                <div class="skeleton-title skeleton"></div>
                                <div class="skeleton-employee-list">
                                    <div class="skeleton-employee-item"><div class="skeleton-avatar skeleton"></div><div class="skeleton-employee-info"><div class="skeleton-employee-name skeleton"></div><div class="skeleton-employee-position skeleton"></div></div></div>
                                    <div class="skeleton-employee-item"><div class="skeleton-avatar skeleton"></div><div class="skeleton-employee-info"><div class="skeleton-employee-name skeleton"></div><div class="skeleton-employee-position skeleton"></div></div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 p-3 border rounded-4">
                        <div class="skeleton-chart-container">
                            <div class="skeleton-chart-title skeleton"></div>
                            <div class="skeleton-chart-area skeleton"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <div class="skeleton" style="width: 100px; height: 38px; border-radius: 8px;"></div>
                </div>
            </div>`;
        }
        return `
            <div class="skeleton-modal-content p-4">
                <div class="skeleton-modal-header">
                    <div>
                        <div class="skeleton" style="width: 250px; height: 28px; margin-bottom: 8px;"></div>
                        <div class="skeleton" style="width: 120px; height: 14px;"></div>
                    </div>
                    <div class="skeleton" style="width: 32px; height: 32px; border-radius: 50%;"></div>
                </div>
                <div class="card shadow h-100 border-0 mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <div class="skeleton" style="width: 20%; height: 24px;"></div>
                            <div class="skeleton" style="width: 20%; height: 24px;"></div>
                        </div>
                        <div class="skeleton-modal-stats">
                            <div class="skeleton-modal-stat-item"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                            <div class="skeleton-modal-stat-item"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                            <div class="skeleton-modal-stat-item"><div class="skeleton-label skeleton"></div><div class="skeleton-value skeleton"></div></div>
                        </div>
                        <div class="skeleton mb-4" style="width: 100%; height: 18px; border-radius: 9px;"></div>
                        <div class="skeleton-modal-cards">
                            <div class="skeleton-modal-card skeleton"></div>
                            <div class="skeleton-modal-card skeleton"></div>
                        </div>
                    </div>
                </div>
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card shadow border-0">
                            <div class="card-body">
                                <div class="skeleton mb-3" style="width: 40%; height: 20px;"></div>
                                <div class="skeleton" style="width: 100%; height: 150px;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow border-0">
                            <div class="card-body d-flex flex-column">
                                <div class="skeleton mb-3" style="width: 50%; height: 20px;"></div>
                                <div class="skeleton flex-grow-1" style="width: 100%; height: 200px; border-radius: 50%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
    }

    // ======================================================================
    // EKSPOR GLOBAL
    // ======================================================================

    global.isPesertaPuasRoute = isPesertaPuasRoute;

    global.buildPesertaPuasContent = buildPesertaPuasContent;

    global.initPesertaPuas = initPesertaPuas;

    global.KpiDetail = {
        skeleton,
        buildContents,
        afterRender,
        namaBulan,
        buildGapKompetensiForm,
        isPesertaPuasRoute,
        buildPesertaPuasContent,
        initPesertaPuas,
    };
})(window);