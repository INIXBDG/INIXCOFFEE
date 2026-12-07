(function (global) {
    'use strict';

    (function injectCleanCss() {
        if (document.getElementById('kpi-detail-clean')) return;
        const s = document.createElement('style');
        s.id = 'kpi-detail-clean';
        s.textContent = `
            #bodyContentDetailTarget { zoom: .85; }
            #bodyContentDetailTarget .display-4, #bodyContentDetailTarget .display-5 { font-size: 1.9rem !important; }
            #bodyContentDetailTarget .fs-2 { font-size: 1.5rem !important; }
            #bodyContentDetailTarget .fs-3 { font-size: 1.25rem !important; }
            #bodyContentDetailTarget .fs-4 { font-size: 1.1rem !important; }
            #bodyContentDetailTarget .fs-5 { font-size: 1rem !important; }

            .kpi-extra .badge[class*="bg-"]:not(.bg-secondary), .kpi-extra [class*="badge-"] { background:#f1f5f9 !important; color:#475569 !important; border:1px solid #cbd5e1; }
            .kpi-extra [class*="bg-opacity-10"], .kpi-extra [class*="-subtle"] { background:#f1f5f9 !important; }
            .kpi-extra .alert { background:#f8fafc !important; border:1px solid #e2e8f0 !important; color:#475569 !important; }
            .kpi-extra [class*="text-success"], .kpi-extra [class*="text-danger"], .kpi-extra [class*="text-warning"],
            .kpi-extra [class*="text-info"], .kpi-extra [class*="text-primary"] { color:#334155 !important; }
            .kpi-extra .progress-bar { background:#6366f1 !important; }
            .kpi-extra .progress { background:#eef2ff; }
            .kpi-extra .fw-bold, .kpi-extra .fs-2, .kpi-extra .fs-3 { color:#4338ca; }
            .kpi-extra .card, .kpi-extra .bg-white.border { border-color:#e5e7eb !important; border-top-width:1px !important; }
            .kpi-extra .btn-primary, .kpi-extra .btn-outline-primary { color:#334155; border-color:#cbd5e1; background:#fff; }
            .kpi-extra .btn-primary:hover, .kpi-extra .btn-outline-primary:hover { background:#f1f5f9; color:#0f172a; }
            .kpi-extra .card, .kpi-extra .border-top { box-shadow:none !important; }

            .kpi-scroll { overflow-y: scroll; overflow-x: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #94a3b8 #f1f5f9; border-bottom: 1px solid #e2e8f0; }
            .kpi-scroll::-webkit-scrollbar { width: 10px; height: 10px; }
            .kpi-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 8px; }
            .kpi-scroll::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 8px; }
            .kpi-scroll::-webkit-scrollbar-thumb:hover { background: #64748b; }
        `;
        document.head.appendChild(s);
    })();

    const ISTILAH = {
        'Per Bulan': 'Menurut Bulan', 'Per Sales': 'Menurut Sales', 'Per Klien': 'Klien Terbesar', 'Per Materi': 'Materi Terlaris',
        'Data Pembentuk': 'Transaksi Asal', 'Data Bermasalah': 'Transaksi yang Janggal', 'Sumber Data': 'Dari Mana Datanya',
        'Hitung Ulang': 'Cek Keakuratan Angka', 'Kualitas Data': 'Cek Kelengkapan Data',
        'Sebaran Data': 'Pembagian Transaksi', 'Komposisi Biaya': 'Isi Biaya', 'Data Gagal': 'Transaksi Biaya Tinggi',
        'Biaya Kosong': 'Biaya Belum Diisi', 'Peta Keaktifan': 'Rapor Keaktifan Sales', 'Dasar Perhitungan': 'Cara Menghitung',
        'Status Lead': 'Status Calon Project', 'Per Bulan Dibuat': 'Menurut Bulan Masuk', 'Data Asal': 'Daftar Project', 'Lead Terbaru': 'Calon Project Terbaru'
    };
    const istilah = (t) => ISTILAH[t] || t;

    const f1 = (v) => (Number(v) || 0).toFixed(1);
    const f2 = (v) => (Number(v) || 0).toFixed(2);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const namaBulan = (tahunBulan) => {
        if (!tahunBulan) return '-';
        const parts = String(tahunBulan).split('-');
        if (parts.length < 2) return tahunBulan;
        return BULAN[parseInt(parts[1], 10) - 1] || tahunBulan;
    };

    const CFG = {
        personal: {
            manualRoutes: ['dorong inovasi pelayanan', 'inisiatif efisiensi keuangan', 'mengurangi manual work dan error', 'pengeluaran biaya karyawan'],
            rupiahRoutes: ['Pemasukan Kotor', 'meningkatkan revenue perusahaan'],
            trafikRoutes: ['target penjualan tahunan', 'Pemasukan Kotor'],
            updateTargetUrl: () => global.KPI_CONFIG.updateTargetPerSalesRoute
        },
        index: {
            manualRoutes: ['dorong inovasi pelayanan', 'inisiatif efisiensi keuangan', 'mengurangi manual work dan error'],
            rupiahRoutes: ['pemasukan kotor', 'meningkatkan revenue perusahaan', 'target penjualan tahunan', 'target penjualan project tahunan', 'pendapatan penjualan project'],
            trafikRoutes: ['target penjualan tahunan', 'pemasukan kotor'],
            updateTargetUrl: () => global.KPI_CONFIG.updateTargetPerSales
        }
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

    const PP_ROUTE = 'peserta puas dengan pelayanan dan fasilitas training';
    const isPesertaPuasRoute = (condition) => String(condition || '').toLowerCase().trim() === PP_ROUTE;

    function buildKaryawan(data) {
        const list = Array.isArray(data.karyawan) ? data.karyawan.filter(k => k) : (data.karyawan ? [data.karyawan] : []);
        let no = 1;
        const html = list.map(item => `<div class="d-flex align-items-center py-2 participant-item"><div class="avatar me-3">${no++}</div><div class="flex-grow-1"><div class="fw-semibold text-dark small">${item.nama_lengkap || '-'}</div><div class="text-muted small">${item.jabatan || '-'}</div></div></div>`).join('') || '<div class="text-muted small">Tidak ada karyawan</div>';
        return { list, html };
    }

    const NT = { solid: '#94a3b8', soft: '#f1f5f9', text: '#475569' };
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
    const tone = (score) => score <= 30
        ? { grade: '-', solid: '#f43f5e', soft: '#fff1f2', text: '#be123c' }
        : { grade: '-', solid: '#6366f1', soft: '#eef2ff', text: '#4338ca' };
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

    const chip = (teks, c) => `<span class="badge fs-6 fw-semibold px-3 py-2" style="background:#fff;color:${c.text};border:2px solid ${c.solid};">${esc(teks)}</span>`;
    const bar = (persen, c, tinggi) => `<div style="height:${tinggi || 14}px;background:${NT.soft};border-radius:10px;overflow:hidden;"><div style="width:${Math.max(0, Math.min(100, persen))}%;height:100%;background:${c.solid};"></div></div>`;
    const hurufGrade = (c, ukuran) => `<div class="d-flex align-items-center justify-content-center fw-bold flex-shrink-0 bg-white" style="width:${ukuran || 88}px;height:${ukuran || 88}px;border-radius:22px;border:4px solid ${c.solid};color:${c.text};font-size:${(ukuran || 88) * 0.5}px;"><i class="fa-solid ${c.solid === '#6366f1' ? 'fa-check' : 'fa-exclamation'}"></i></div>`;
    const judulBagian = (teks, ket) => `<div class="mb-3"><div class="fs-4 fw-bold">${esc(teks)}</div>${ket ? `<div class="fs-6 text-muted">${esc(ket)}</div>` : ''}</div>`;
    const panel = (isi) => `<div class="bg-white border rounded-4 p-4 h-100">${isi}</div>`;
    const kotakStat = (label, nilai, sub, c, kolom) => `<div class="${kolom || 'col-6 col-xl-3'}"><div class="h-100 bg-white border rounded-4 p-4"><div class="fs-6 text-muted mb-1">${esc(label)}</div><div class="fs-2 fw-bold" style="color:${c.text};">${esc(nilai)}</div>${sub ? `<div class="fs-6 text-muted mt-1">${esc(sub)}</div>` : ''}</div></div>`;

    const tabelBesar = (kolom, baris, kanan, tinggi, foot) => {
        const ka = kanan || [];
        const sel = (c) => (c && typeof c === 'object' && 'h' in c ? c.h : esc(c));
        const head = kolom.map((k, i) => `<th class="${ka.includes(i) ? 'text-end' : ''}" style="position:sticky;top:0;z-index:2;border-bottom:3px solid ${NT.solid};white-space:normal;word-break:normal;overflow-wrap:break-word;vertical-align:bottom;min-width:${i === 0 ? 48 : 90}px;background:#fff;">${esc(k)}</th>`).join('');
        const body = baris.length
            ? baris.map(r => `<tr>${r.map((c, i) => `<td class="${ka.includes(i) ? 'text-end' : ''}">${sel(c)}</td>`).join('')}</tr>`).join('')
            : `<tr><td colspan="${kolom.length}" class="text-center text-muted py-4">Tidak ada data</td></tr>`;
        const tfoot = foot ? `<tfoot><tr>${foot.map((c, i) => `<td class="fw-bold ${ka.includes(i) ? 'text-end' : ''}" style="position:sticky;bottom:0;background:#f8fafc;border-top:2px solid ${NT.solid};">${sel(c)}</td>`).join('')}</tr></tfoot>` : '';
        return `<div class="kpi-scroll" style="max-height:${tinggi || 460}px;"><table class="table align-middle mb-0 fs-6"><thead><tr>${head}</tr></thead><tbody>${body}</tbody>${tfoot}</table></div>`;
    };

    const IND = '#6366f1', IND_S = 'rgba(99,102,241,.78)', MUT = '#e2e8f0', RED = '#f43f5e', RED_S = 'rgba(244,63,94,.8)';

    const seksi = (judul, ket, isi) => `<div class="bg-white border rounded-4 p-3 h-100"><div class="mb-3"><div class="fw-semibold">${esc(judul)}</div>${ket ? `<div class="small text-muted">${esc(ket)}</div>` : ''}</div>${isi}</div>`;

    const ringkasBaris = (arr) => `<div class="d-flex flex-wrap gap-4 small text-muted mb-3">${arr.map(x => `<span>${x}</span>`).join('')}</div>`;

    const batang = (items, tinggi, garis) => `<div class="position-relative" style="height:${tinggi + 44}px;">${garis != null ? `<div style="position:absolute;left:0;right:0;bottom:${20 + Math.round(garis * tinggi)}px;border-top:1px dashed #94a3b8;"></div>` : ''}<div class="d-flex align-items-end gap-2 h-100">${items.map(it => `<div class="flex-fill text-center" style="min-width:0;"><div class="fw-semibold" style="color:#475569;font-size:.7rem;">${esc(it.tampil)}</div><div title="${esc(it.tip || '')}" style="height:${Math.round(it.frac * tinggi)}px;background:${it.warna};border-radius:6px 6px 0 0;margin-top:2px;"></div><div class="text-muted" style="font-size:.7rem;height:20px;">${esc(it.label)}</div></div>`).join('')}</div></div>`;

    const sel = (total, up) => {
        if (!total) return { bg: '#f1f5f9', fg: '#94a3b8' };
        const r = (total - up) / total;
        if (r === 0) return { bg: 'rgba(99,102,241,.22)', fg: '#3730a3' };
        const a = Math.min(0.9, 0.3 + r * 20);
        return { bg: `rgba(244,63,94,${a.toFixed(2)})`, fg: a > 0.5 ? '#fff' : '#9f1239' };
    };

    const gmView = (id, label, warna, judul, kolom, kanan, baris, ket, extra) => ({ id, label, warna, judul, kolom, kanan, baris, ket, ...(extra || {}) });

    const viewMetode = (c, m) => gmView('metode', 'Dasar Perhitungan', c, 'Sumber, Cakupan, dan Rumus Perhitungan',
        ['Aspek', 'Penjelasan'], [],
        [
            ['Sumber data', m.sumber],
            ['Periode data', m.periode],
            ['Data yang dihitung', m.masuk],
            ['Data yang tidak dihitung', m.keluar],
            ['Cara pengelompokan', m.kelompok],
            ['Rumus', m.rumus],
            ['Hasil dengan angka aktual', m.hasil]
        ].filter(r => r[1]),
        ['Menjelaskan dari mana data berasal, apa yang masuk dan tidak masuk hitungan, dan bagaimana angka KPI dibentuk.',
        'Pembaca non-teknis bisa memeriksa prosesnya tanpa membuka database.',
        'Tidak mengubah angka KPI.']);

    const ANALISIS_REG = {};

    const KET_KONTROL = [
        'Menghitung ulang angka KPI dengan cara lain, misalnya langsung dari database, per bulan, dan per sales.',
        'Memastikan angka yang tampil tidak salah hitung.',
        'Jika ada selisih, angka KPI perlu ditelusuri dulu sebelum dipakai untuk penilaian.'
    ];
    const KET_CEK = [
        'Memeriksa kualitas data yang menjadi bahan hitungan.',
        'Menemukan data kosong atau janggal yang bisa menggeser angka KPI.',
        'Temuan berstatus "Perlu dicek" dapat membuat capaian terlihat lebih rendah atau kurang akurat.'
    ];
    const KET_SUMBER = [
        'Menunjukkan berapa data yang ada dan berapa yang benar-benar dipakai KPI.',
        'Memastikan tidak ada data yang tertinggal karena tahun, tanggal, atau status.',
        'Hanya data berstatus valid dengan tanggal mulai di tahun ini yang dihitung. Data belum valid tidak ikut.'
    ];

    function barisKontrol(items, LBL) {
        const fm = { rp: RPF, num: NUM, pc: PCF };
        let salah = 0;
        const baris = (items || []).filter(i => i && i.b !== null && i.b !== undefined).map(i => {
            const m = LBL[i.kunci] || [i.kunci, 'num'];
            const f = fm[m[1]] || NUM;
            const a = Number(i.a) || 0;
            const b = Number(i.b) || 0;
            const ok = Math.abs(a - b) <= (m[1] === 'num' ? 0 : (m[1] === 'pc' ? 0.05 : 1));
            if (!ok) salah++;
            return [m[0], f(a), f(b), ok ? '0' : f(a - b), { h: chip(ok ? 'Cocok' : 'Selisih', tone(ok ? 100 : 0)) }];
        });
        return { salah, baris };
    }

    function barisCek(items, LBL, tambah) {
        let masalah = 0;
        const baris = (items || []).map(i => {
            const m = LBL[i.kunci] || [i.kunci, '', 'info', ''];
            const n = Number(i.jumlah) || 0;
            const status = n === 0 ? ['Aman', tone(100)] : (m[2] === 'masalah' ? ['Perlu dicek', tone(0)] : ['Info', tone(65)]);
            if (n > 0 && m[2] === 'masalah') masalah++;
            const ekstra = tambah && tambah[i.kunci] ? ' (' + tambah[i.kunci] + ')' : '';
            return [m[0], NUM(n), (m[3] === 'rp' && i.nilai) ? RPF(i.nilai) : '-', m[1] + ekstra, { h: chip(status[0], status[1]) }];
        });
        return { masalah, baris };
    }

    function statusAudit(salah, masalah) {
        const ok = salah === 0 && masalah === 0;
        const c = tone(ok ? 100 : (salah > 0 ? 0 : 65));
        const teks = ok ? 'Data dan hitungan sesuai' : (salah > 0 ? salah + ' hitungan tidak cocok' : masalah + ' jenis data perlu dicek');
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

    function susunAnalisis(header, views) {
        const uid = 'an' + Math.random().toString(36).slice(2, 8);
        ANALISIS_REG[uid] = views;
        const opsi = views.map(v => `<option value="${esc(v.id)}">${esc(istilah(v.label))}</option>`).join('');
        return `<div class="mt-4 an-root" data-uid="${uid}">
            ${header}
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <select class="form-select form-select-sm an-pilih" style="width:auto;min-width:220px;">${opsi}</select>
                            <h6 class="fw-semibold mb-0 an-judul"></h6>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <input type="search" class="form-control form-control-sm an-cari" placeholder="Cari di tabel ini..." style="min-width:200px;">
                            <span class="badge bg-secondary an-jumlah"></span>
                        </div>
                    </div>
                    <div class="an-meta small text-muted mb-3"></div>
                    <div class="an-tabel"></div>
                    <div class="an-nav d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3"></div>
                    <div class="an-ket mt-3"></div>
                </div>
            </div>
        </div>`;
    }

    function initAnalisis() {
        document.querySelectorAll('.an-root').forEach(root => {
            if (root.dataset.siap) return;
            root.dataset.siap = '1';
            const views = ANALISIS_REG[root.dataset.uid] || [];
            delete ANALISIS_REG[root.dataset.uid];
            if (!views.length) return;

            const elJudul = root.querySelector('.an-judul');
            const elJumlah = root.querySelector('.an-jumlah');
            const elTabel = root.querySelector('.an-tabel');
            const elNav = root.querySelector('.an-nav');
            const elKet = root.querySelector('.an-ket');
            const state = { id: views[0].id, hal: 1, ukuran: 10, q: '' };
            const elMeta = root.querySelector('.an-meta');
            const teksSel = (c) => (c && typeof c === 'object' && 'h' in c) ? String(c.h).replace(/<[^>]+>/g, '') : String(c ?? '');

            const gambar = () => {
                const v = views.find(x => x.id === state.id) || views[0];
                const semua = v.baris;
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
                elTabel.innerHTML = tabelBesar(kolom, irisan, kanan, 560, foot);

                const dari = total ? mulai + 1 : 0;
                const sampai = Math.min(total, mulai + state.ukuran);
                const info = `<span class="small text-muted">${total ? 'Menampilkan ' + dari + ' - ' + sampai + ' dari ' + total + ' data' + (kata ? ' (hasil pencarian dari ' + semua.length + ' data)' : '') : 'Tidak ada data yang cocok'}</span>`;
                let kontrol = '';
                if (total > 10) {
                    const akhir = Math.min(maks, Math.max(1, state.hal - 2) + 4);
                    const awal = Math.max(1, akhir - 4);
                    let tombol = `<button type="button" class="btn btn-outline-primary an-hal" data-hal="${state.hal - 1}" ${state.hal === 1 ? 'disabled' : ''}>Sebelumnya</button>`;
                    for (let p = awal; p <= akhir; p++) {
                        tombol += `<button type="button" class="btn ${p === state.hal ? 'btn-primary' : 'btn-outline-primary'} an-hal" data-hal="${p}">${p}</button>`;
                    }
                    tombol += `<button type="button" class="btn btn-outline-primary an-hal" data-hal="${state.hal + 1}" ${state.hal === maks ? 'disabled' : ''}>Selanjutnya</button>`;
                    const opsi = [10, 25, 50].map(n => `<option value="${n}" ${n === state.ukuran ? 'selected' : ''}>${n} per halaman</option>`).join('');
                    kontrol = `<div class="d-flex align-items-center gap-2 flex-wrap"><select class="form-select form-select-sm an-ukuran" style="width:auto;">${opsi}</select><div class="btn-group btn-group-sm">${tombol}</div></div>`;
                }
                elNav.innerHTML = info + kontrol;

                const ket = [['Fungsi', v.ket[0]], ['Gunanya', v.ket[1]], ['Pengaruh', v.ket[2]]];
                elKet.innerHTML = `<div class="rounded-3 p-3" style="background:#f8fafc;border-left:5px solid ${v.warna.solid};">${ket.map(r => `<div class="small mb-1"><span class="fw-semibold">${r[0]}:</span> ${esc(r[1])}</div>`).join('')}</div>`;

                const sel = root.querySelector('.an-pilih');
                if (sel) sel.value = v.id;
            };

            const pilih = (k) => {
                state.id = k.dataset.view;
                state.hal = 1;
                gambar();
            };

            root.addEventListener('click', e => {
                const h = e.target.closest('.an-hal');
                if (h && !h.disabled && root.contains(h)) {
                    state.hal = Number(h.dataset.hal) || 1;
                    gambar();
                }
            });

            root.addEventListener('keydown', e => {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                const k = e.target.closest('.an-card');
                if (!k || !root.contains(k)) return;
                e.preventDefault();
                pilih(k);
            });
            root.addEventListener('change', e => {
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

            root.addEventListener('input', e => {
                if (!e.target.classList.contains('an-cari')) return;
                state.q = e.target.value;
                state.hal = 1;
                gambar();
                const kotak = root.querySelector('.an-cari');
                if (kotak) { kotak.focus(); kotak.setSelectionRange(kotak.value.length, kotak.value.length); }
            });

            gambar();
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
            adm_webinar: analisisAdmWebinar
        };
        if (builders[a.tipe]) return (a.tipe === 'gm_kepuasan' ? '' : kotakKesimpulan(CommonExpression(a))) + builders[a.tipe](a);
        const pen = Array.isArray(a.penjelasan) ? a.penjelasan : [];
        const kartu = Array.isArray(a.kartu) ? a.kartu : [];
        const tabel = Array.isArray(a.tabel) ? a.tabel : [];
        const kanan = (v) => /^(Rp\s|-?[\d.,]+%?$)/.test(String(v ?? ''));
        const daftarPen = pen.map(p => `<li class="mb-1">${esc(p)}</li>`).join('');

        const penHtml = pen.length
            ? `<div class="alert alert-info rounded-4 mb-4"><div class="fw-semibold mb-2"><i class="fa-solid fa-circle-info me-2"></i>Cara membaca angka ini</div><ul class="mb-0 small ps-3">${daftarPen}</ul></div>`
            : '';

        const kartuHtml = kartu.length
            ? `<div class="row g-3 mb-4">${kartu.map(k => `<div class="col-6 col-lg-3"><div class="p-3 rounded-3 bg-white border h-100"><div class="text-muted small mb-1">${esc(k.label)}</div><div class="fs-5 fw-bold text-${esc(k.warna || 'dark')}">${esc(k.nilai)}</div><div class="text-muted small">${esc(k.sub)}</div></div></div>`).join('')}</div>`
            : '';

        const tabelHtml = tabel.map(t => {
            const kolom = Array.isArray(t.kolom) ? t.kolom : [];
            const brs = Array.isArray(t.baris) ? t.baris : [];
            const head = kolom.map(c => `<th>${esc(c)}</th>`).join('');
            const body = brs.length
                ? brs.map(r => `<tr>${r.map(c => `<td class="${kanan(c) ? 'text-end' : ''}">${esc(c)}</td>`).join('')}</tr>`).join('')
                : `<tr><td colspan="${kolom.length || 1}" class="text-center text-muted">Belum ada data</td></tr>`;
            return `<div class="p-3 rounded-3 bg-white border mb-3"><div class="fw-semibold mb-1">${esc(t.judul)}</div>${t.catatan ? `<div class="small text-muted mb-2">${esc(t.catatan)}</div>` : ''}<div class="table-responsive" style="max-height:340px;overflow:auto;"><table class="table table-sm table-hover align-middle mb-0"><thead class="table-light"><tr>${head}</tr></thead><tbody>${body}</tbody></table></div></div>`;
        }).join('');

        return `<div class="mt-4"><div class="card border-0 rounded-4" style="background:#f8fafc;"><div class="card-body p-4"><h6 class="fw-semibold mb-3"><i class="fa-solid fa-magnifying-glass-chart me-2 text-primary"></i>${esc(a.judul || 'Analisis Rinci')}</h6>${penHtml}${kartuHtml}${tabelHtml}</div></div></div>`;
    }

    function CommonExpression(a) {
        const d = a.data || {};
        const T = (ok, judul, isi, langkah) => ({ ok, judul, isi, langkah });
        const pct = (v, t) => (t > 0 ? (v / t) * 100 : 0);

        switch (a.tipe) {
            case 'revenue_perusahaan': {
                const tg = +d.target || 0, b = +d.progress || 0, p = pct(b, tg);
                return T(p >= 100, p >= 100 ? 'Target pendapatan sudah tercapai' : 'Pendapatan baru ' + PCF(p) + ' dari target',
                    'Total pendapatan bersih tahun ' + d.tahun + ' adalah <b>' + RPF(b) + '</b>, targetnya <b>' + RPF(tg) + '</b>.' + (p < 100 ? ' Masih kurang <b>' + RPF(tg - b) + '</b>.' : ''),
                    p < 100 ? 'Tambah penjualan baru dan pastikan semua transaksi sudah divalidasi, karena yang belum divalidasi tidak ikut dihitung.' : '');
            }
            case 'target_penjualan': {
                const tg = +d.target_efektif || 0, r = +d.total_sales || 0, p = pct(r, tg);
                return T(p >= 100, p >= 100 ? 'Target penjualan sudah tercapai' : 'Penjualan baru ' + PCF(p) + ' dari target',
                    'Penjualan tahun ' + d.tahun + ' sebesar <b>' + RPF(r) + '</b> dari target <b>' + RPF(tg) + '</b>.' + (p < 100 ? ' Kurang <b>' + RPF(tg - r) + '</b>.' : ''),
                    p < 100 ? 'Cek apakah ada penjualan yang belum divalidasi, lalu kejar sisa target.' : '');
            }
            case 'penjualan_project': {
                const tg = +d.target || 0, r = +d.progress || 0, p = pct(r, tg);
                return T(p >= 100, p >= 100 ? 'Target penjualan project tercapai' : 'Penjualan project baru ' + PCF(p) + ' dari target',
                    'Nilai project yang sudah deal (berhasil dimenangkan) adalah <b>' + RPF(r) + '</b> dari <b>' + (+d.jumlah_won || 0) + '</b> project, targetnya <b>' + RPF(tg) + '</b>.',
                    p < 100 ? 'Tindak lanjuti calon project yang belum deal.' : '');
            }
            case 'leads_project': {
                const tg = +d.target || 0, r = +d.progress || 0, p = pct(r, tg);
                return T(p >= 100, p >= 100 ? 'Jumlah calon project sudah mencapai target' : 'Calon project baru ' + PCF(p) + ' dari target',
                    'Ada <b>' + NUM(r) + '</b> calon project (lead) tahun ' + d.tahun + ', targetnya <b>' + NUM(tg) + '</b>. Semua calon project dihitung, termasuk yang akhirnya gagal.',
                    p < 100 ? 'Perbanyak calon project baru.' : '');
            }
            case 'cac':
            case 'biaya_akuisisi_client': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                return T(ok, ok ? 'Biaya mendapatkan klien masih terkendali' : 'Terlalu banyak transaksi dengan biaya tinggi',
                    'Dari <b>' + NUM(d.total) + '</b> transaksi, <b>' + NUM(d.berhasil) + '</b> memiliki biaya wajar (tidak lebih dari <b>' + (+d.batas || 10) + '%</b> dari nilai penjualan). Persentasenya <b>' + PCF(pr) + '</b>, target <b>' + PCF(tg) + '</b>.',
                    ok ? '' : 'Lihat tab "Transaksi Biaya Tinggi" dan tekan biaya terbesarnya.');
            }
            case 'kinerja_sales': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                return T(ok, ok ? 'Aktivitas sales sudah sesuai target' : 'Aktivitas sales masih di bawah target',
                    'Rata-rata sales mencatat aktivitas di <b>' + PCF(pr) + '</b> dari seluruh hari kerja (Senin sampai Jumat). Targetnya <b>' + PCF(tg) + '</b>. Jumlah sales: <b>' + (+d.jumlah_sales || 0) + '</b>.',
                    ok ? '' : 'Ingatkan sales untuk mencatat aktivitas harian. Lihat tab "Peta Keaktifan" untuk melihat siapa dan bulan apa yang rendah.');
            }
            case 'persiapan_kelas': {
                const tg = +d.target || 0, tot = +d.total_kelas || 0, tun = +d.tuntas || 0, pr = pct(tun, tot);
                const aneh = tun > tot;
                return T(!aneh && pr >= tg, aneh ? 'Angka perlu dicek oleh tim data' : (pr >= tg ? 'Persiapan kelas sudah sesuai target' : 'Persiapan kelas belum sesuai target'),
                    aneh ? 'Jumlah kelas tuntas (<b>' + tun + '</b>) lebih banyak dari jumlah seluruh kelas (<b>' + tot + '</b>). Ini tidak mungkin, kemungkinan ada data yang terhitung ganda.'
                        : '<b>' + tun + '</b> dari <b>' + tot + '</b> kelas sudah lengkap persiapannya (<b>' + PCF(pr) + '</b>), target <b>' + tg + '%</b>.',
                    aneh ? 'Minta tim IT memeriksa perhitungan jumlah kelas.' : (pr < tg ? 'Lengkapi checklist pada tab "Belum Tuntas".' : ''));
            }
            case 'komplain': {
                const tg = +d.target || 0, tot = +d.total || 0, pr = pct(+d.tepat || 0, tot), ok = pr >= tg;
                return T(ok, ok ? 'Komplain ditangani tepat waktu' : 'Banyak komplain yang terlambat ditangani',
                    'Dari <b>' + tot + '</b> komplain, <b>' + (+d.tepat || 0) + '</b> selesai di hari yang sama (<b>' + PCF(pr) + '</b>). Target <b>' + tg + '%</b>.' + ((+d.belum || 0) > 0 ? ' Masih ada <b>' + d.belum + '</b> komplain yang belum selesai.' : ''),
                    ok ? '' : 'Selesaikan komplain yang masih terbuka dan tangani komplain baru di hari yang sama.');
            }
            case 'inovasi': {
                const tg = +d.target || 0, cp = +d.capaian || 0, ok = cp >= tg;
                return T(ok, ok ? 'Target inovasi tercapai' : 'Target inovasi belum tercapai',
                    'Inovasi yang sudah dilaporkan: <b>' + NUM(cp) + '</b> dari target <b>' + NUM(tg) + '</b>. Angka ini diisi manual.' + (d.ada_nilai && !d.ada_dokumen ? ' Dokumen buktinya belum diunggah.' : ''),
                    !d.ada_dokumen ? 'Unggah dokumen bukti inovasi.' : '');
            }
            case 'kepuasan_itsm': {
                const tg = +d.target || 0, tot = +d.total || 0, pr = pct(+d.puas || 0, tot), ok = pr >= tg;
                return T(ok, ok ? 'Mayoritas peserta puas' : 'Tingkat kepuasan peserta di bawah target',
                    'Dari <b>' + NUM(tot) + '</b> peserta yang mengisi survei, <b>' + NUM(d.puas) + '</b> puas (<b>' + PCF(pr) + '</b>). Target <b>' + PCF(tg) + '</b>.',
                    ok ? '' : 'Lihat bulan dengan kepuasan terendah dan pertanyaan yang sering dijawab rendah.');
            }
            case 'availability': {
                const tg = +d.target || 0, tot = +d.total || 0, pr = pct(+d.up || 0, tot), ok = pr >= tg;
                return T(ok, ok ? 'Sistem cukup stabil' : 'Sistem sering tidak bisa diakses',
                    'Sistem diperiksa <b>' + NUM(tot) + '</b> kali dan bisa diakses <b>' + PCF(pr) + '</b> dari waktu itu. Target <b>' + PCF(tg) + '</b>. Gangguan tercatat <b>' + (+d.jumlah_gangguan || 0) + '</b> kali.',
                    ok ? '' : 'Lihat bagian "Gangguan terpanjang" dan "Sistem paling bermasalah".');
            }
            case 'gap_kompetensi': {
                const tg = +d.target || 0, g = +d.gap_tim || 0, ok = g <= tg;
                return T(ok, ok ? 'Kemampuan tim sudah mendekati standar' : 'Kemampuan tim masih jauh dari standar',
                    'Selisih antara kemampuan tim dan standar adalah <b>' + PCF(g) + '</b>. Selisih ini <b>tidak boleh lebih dari ' + PCF(tg) + '</b>, jadi makin kecil makin baik.' + ((d.belum || []).length ? ' Ada <b>' + d.belum.length + '</b> anggota yang belum dinilai.' : ''),
                    ok ? '' : 'Beri pelatihan untuk anggota dengan selisih terbesar.');
            }
            case 'gm_pemasukan_kotor': {
                const tg = +d.target || 0, r = +d.progress || 0, p = pct(r, tg), bv = d.belum_validasi || {};
                return T(p >= 100, p >= 100 ? 'Target pemasukan kotor sudah tercapai' : 'Pemasukan kotor baru ' + PCF(p) + ' dari target',
                    'Total penjualan kotor yang sudah divalidasi tahun ' + d.tahun + ' adalah <b>' + RPF(r) + '</b>, targetnya <b>' + RPF(tg) + '</b>.' + (p < 100 ? ' Masih kurang <b>' + RPF(tg - r) + '</b>.' : '') + ((+bv.jumlah || 0) > 0 ? ' Ada <b>' + NUM(bv.jumlah) + '</b> transaksi berjalan senilai <b>' + RPF(bv.nilai) + '</b> yang belum divalidasi dan belum ikut dihitung.' : ''),
                    p < 100 ? 'Validasi transaksi yang tertunda di menu Approval Pendapatan, lalu kejar sisa target.' : '');
            }
            case 'gm_pemasukan_bersih': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                return T(ok, ok ? 'Margin pemasukan bersih sudah mencapai target' : 'Margin pemasukan bersih di bawah target',
                    'Nilai laporan analisis keuangan tahun ' + d.tahun + ' adalah <b>' + RPF(d.nominal) + '</b> dari pemasukan kotor <b>' + RPF(d.laba_kotor) + '</b>, atau <b>' + PCF(pr) + '</b>. Target <b>' + PCF(tg) + '</b>.',
                    ok ? '' : 'Pastikan laporan setiap bulan sudah diunggah, lalu periksa bulan dengan margin terendah.');
            }
            case 'gm_kepuasan': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                return T(ok, ok ? 'Mayoritas sesi pelatihan dinilai puas' : 'Sesi yang dinilai puas masih di bawah target',
                    '<b>' + NUM(d.puas) + '</b> dari <b>' + NUM(d.total_sesi) + '</b> sesi pelatihan mendapat skor ' + NUM(d.batas) + ' ke atas (<b>' + PCF(pr) + '</b>). Target <b>' + PCF(tg) + '</b>.',
                    ok ? '' : 'Buka tab "Sesi Skor Rendah" dan tinjau materi atau instruktur yang paling sering muncul.');
            }
            case 'gm_rasio_biaya': {
                const tg = +d.target || 0, r = +d.rasio || 0, ok = r <= tg;
                return T(ok, ok ? 'Biaya operasional masih dalam batas' : 'Biaya operasional melewati batas',
                    'Biaya operasional <b>' + RPF(d.biaya) + '</b> adalah <b>' + PCF(r) + '</b> dari pemasukan kotor. Batasnya <b>' + PCF(tg) + '</b>, jadi ' + (ok ? 'masih tersisa ruang <b>' + RPF(d.ruang) + '</b>.' : 'sudah melewati batas sebesar <b>' + RPF(Math.abs(d.ruang)) + '</b>.'),
                    ok ? '' : 'Lihat kode biaya terbesar pada tab "Kode Biaya" dan tekan pos yang paling besar.');
            }
            case 'gm_performa_departemen': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                return T(ok, ok ? 'Rata-rata KPI departemen sudah sesuai target' : 'Rata-rata KPI departemen masih di bawah target',
                    'Rata-rata capaian KPI antar divisi adalah <b>' + PCF(pr) + '</b>. Hanya KPI yang memiliki perhitungan otomatis yang dihitung, sedangkan <b>' + NUM((d.dilewati || []).length) + '</b> KPI dilewati.',
                    ok ? '' : 'Mulai dari divisi dengan rata-rata terendah pada tab "Per Divisi".');
            }
            case 'hrd_kegiatan': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                return T(ok, ok ? 'Kehadiran kegiatan sudah sesuai target' : 'Banyak kegiatan yang kehadirannya kurang',
                    '<b>' + NUM(d.lolos) + '</b> dari <b>' + NUM(d.total) + '</b> kegiatan tahun ' + d.tahun + ' dihadiri minimal 80% peserta (<b>' + PCF(pr) + '</b>). Target <b>' + PCF(tg) + '</b>.' + ((+d.tanpa_peserta || 0) > 0 ? ' Ada <b>' + NUM(d.tanpa_peserta) + '</b> kegiatan tanpa daftar peserta yang tetap ikut dihitung dan menurunkan capaian.' : ''),
                    ok ? '' : 'Buka tab "Kegiatan Tidak Lolos" dan lengkapi daftar peserta pada kegiatan yang masih kosong.');
            }
            case 'hrd_biaya': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                const rendah = (d.komponen || []).filter(k => k.skor < (+d.maks || 25)).map(k => k.nama.toLowerCase());
                return T(ok, ok ? 'Pengelolaan data biaya karyawan sudah sesuai target' : 'Pengelolaan data biaya karyawan belum sesuai target',
                    'Skor total <b>' + NUM(pr) + '</b> dari 100 (target <b>' + NUM(tg) + '</b>). Skor ini jumlah empat komponen yang masing-masing maksimal ' + NUM(d.maks) + '.' + (rendah.length ? ' Komponen yang belum penuh: <b>' + esc(rendah.join(', ')) + '</b>.' : ''),
                    ok ? '' : 'Lengkapi komponen yang belum penuh. Nama karyawan yang datanya kosong ada di tab masing-masing.');
            }
            case 'hrd_administrasi': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg, s = d.sebaran || {};
                const belum = (+s.belum_aktif || 0) + (+s.belum_lewat || 0);
                return T(ok, ok ? 'Tugas administrasi diselesaikan tepat waktu' : 'Banyak tugas administrasi terlambat atau belum selesai',
                    'Dari <b>' + NUM(d.total) + '</b> tugas tahun ' + d.tahun + ', <b>' + NUM(s.tepat) + '</b> selesai tepat waktu dan <b>' + NUM(belum) + '</b> belum selesai (<b>' + NUM(s.belum_lewat) + '</b> sudah lewat tenggat). Skor rata-rata <b>' + PCF(pr) + '</b>, target <b>' + PCF(tg) + '</b>.',
                    ok ? '' : 'Selesaikan tugas yang sudah lewat tenggat lebih dulu. Daftarnya ada di tab "Belum Selesai".');
            }
            case 'adm_mom': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg, s = d.slot || {};
                const kena = (+s.langsung || 0) + (+s.backup || 0);
                return T(ok, ok ? 'Laporan MoM sudah sesuai target' : 'Laporan MoM masih di bawah target',
                    'Meeting wajib Senin, Rabu, Jumat terpenuhi <b>' + NUM(kena) + '</b> dari <b>' + NUM(+s.wajib || 0) + '</b> slot (<b>' + PCF(pr) + '</b>), target <b>' + PCF(tg) + '</b>. <b>' + NUM(+s.backup || 0) + '</b> slot di antaranya ditutup MoM client.',
                    ok ? '' : 'Finalkan MoM yang masih draft dan lengkapi hari wajib yang kosong. Daftarnya ada di tab "Slot Kosong".');
            }
            case 'adm_akurasi': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg, r = d.ringkasan || {};
                return T(ok, ok ? 'Data penjualan Sales dan Finance sudah selaras' : 'Masih banyak data Sales dan Finance yang belum selaras',
                    'Dari <b>' + NUM(r.total) + '</b> RKM yang sudah terdata, <b>' + NUM(r.sama) + '</b> persis sama (<b>' + PCF(pr) + '</b>), target <b>' + PCF(tg) + '</b>. Ada <b>' + NUM(r.selisih) + '</b> RKM dengan selisih angka dan <b>' + NUM((+r.hanya_sales || 0) + (+r.hanya_finance || 0) + (+r.belum_keduanya || 0)) + '</b> RKM yang belum lengkap di salah satu sisi.',
                    ok ? '' : 'Mulai dari tab "Kolom Berbeda" untuk tahu kolom yang paling sering salah, lalu lengkapi RKM di tab "Belum Lengkap".');
            }
            case 'adm_webinar': {
                const tg = +d.target || 0, pr = +d.progress || 0, ok = pr >= tg;
                const kosong = Math.max(0, (+d.total_webinar || 0) - (+d.terisi || 0));
                return T(ok, ok ? 'Data peserta webinar sudah terisi sesuai target' : 'Masih ada webinar yang belum diisi data pesertanya',
                    '<b>' + NUM(d.terisi) + '</b> dari <b>' + NUM(d.total_webinar) + '</b> webinar sampai bulan berjalan sudah ada pesertanya (<b>' + PCF(pr) + '</b>), target <b>' + PCF(tg) + '</b>. Total peserta tercatat <b>' + NUM(d.total_peserta) + '</b>.',
                    ok || kosong === 0 ? '' : 'Isi peserta untuk ' + kosong + ' webinar yang masih kosong. Daftarnya ada di tab "Belum Diisi".');
            }
            default: return null;
        }
    }

    const kotakKesimpulan = (k) => !k ? '' : `<div class="rounded-4 p-3 mb-3" style="background:${k.ok ? '#f5f7ff' : '#fff5f6'};border:1px solid ${k.ok ? '#c7d2fe' : '#fecdd3'};">
        <div class="fw-semibold mb-1">${k.ok ? '✓' : '!'} ${esc(k.judul)}</div>
        <div class="small">${k.isi}</div>
        ${k.langkah ? `<div class="small mt-2"><b>Yang perlu dilakukan:</b> ${esc(k.langkah)}</div>` : ''}
    </div>`;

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
        const nilaiBulan = BULAN.map((_, i) => Number(dataBulan(i + 1).kotor) || 0);
        const rata = bb > 0 ? total / bb : 0;
        const sisa = Math.max(0, target - total);
        const perlu = sisaBulan > 0 ? sisa / sisaBulan : 0;
        const proyeksi = rata * 12;
        const jatah = target / 12;
        const maxB = Math.max(1, jatah, ...nilaiBulan);
        const sb = d.sumber || {};
        const bv = sb.belum_valid || {};
        const bvr = d.belum_validasi || {};
        const kp = d.komponen || {};
        const ya = { h: chip('Ya', tone(100)) };
        const tidak = { h: chip('Tidak', NT) };

        const LBLK = {
            kotor_db: ['Total kotor: hitung ulang dari database', 'rp'],
            kotor_bulan: ['Total kotor: jumlah tabel per bulan', 'rp'],
            jumlah_bulan: ['Jumlah data valid: jumlah tabel per bulan', 'num'],
            jumlah_sales: ['Jumlah data valid: jumlah tabel per sales', 'num'],
            jumlah_klien: ['Jumlah data valid: jumlah tabel per klien', 'num'],
            jumlah_materi: ['Jumlah data valid: jumlah tabel per materi', 'num']
        };
        const LBLC = {
            kotor_nol: ['Data valid dengan penjualan kotor 0', 'Tidak menambah pemasukan kotor.', 'masalah', 'rp'],
            bersih_nol: ['Penjualan kotor ada tetapi bersih 0', 'Bagian perhitungan bersih belum diisi.', 'masalah', 'rp'],
            bersih_lebih_kotor: ['Bersih lebih besar dari kotor', 'Tidak wajar, bersih seharusnya tidak melebihi kotor.', 'masalah', 'rp'],
            kotor_beda_hitung: ['Kotor berbeda dari harga net × pax', 'Kotor diisi manual di form. Selisihnya perlu dipastikan memang disengaja.', 'info', 'rp'],
            tanpa_sales: ['Data tanpa sales', 'Tetap dihitung, tetapi tidak bisa dilacak ke sales.', 'masalah', 'rp'],
            belum_valid: ['Tersimpan tetapi status belum valid', 'Tidak ikut dihitung sampai statusnya valid.', 'info', 'rp'],
            tanpa_tanggal: ['Data valid tanpa tanggal mulai', 'Tidak masuk tahun mana pun, sehingga tidak pernah terhitung.', 'masalah', 'rp'],
            belum_divalidasi_rkm: ['Transaksi berjalan yang belum divalidasi', 'Sudah ada invoice dan kelas sudah dimulai, tetapi belum divalidasi di Approval Pendapatan, sehingga belum ikut dihitung.', 'masalah', 'rp']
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
                ['Selisih yang belum terjelaskan komponen', RPF(total - jumlahKomp - bersihTot), total > 0 ? PCF(((total - jumlahKomp - bersihTot) / total) * 100) : '-']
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

        const batangBulan = batang(nilaiBulan.map((v, i) => ({
            label: BULAN[i].slice(0, 3),
            tampil: i < bb || v > 0 ? RPS(v) : '-',
            frac: v / maxB,
            warna: i >= bb && v === 0 ? 'transparent' : (target > 0 && v < jatah ? RED_S : IND_S),
            tip: BULAN[i] + ': ' + RPF(v)
        })), 130, target > 0 ? Math.min(1, jatah / maxB) : null);

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Realisasi Kotor', RPF(total), target > 0 ? PCF((total / target) * 100) + ' dari target ' + RPF(target) : 'Target belum diisi', c),
            kotakStat('Sisa Target', RPF(sisa), sisa <= 0 ? 'Target terlampaui ' + RPF(total - target) : 'Yang masih harus dikejar', sisa <= 0 ? tone(100) : tone(0)),
            kotakStat('Kebutuhan per Bulan', sisaBulan > 0 ? RPF(perlu) : '-', sisaBulan > 0 ? 'untuk ' + sisaBulan + ' bulan tersisa' : 'Tahun sudah berakhir', NT),
            kotakStat('Proyeksi Akhir Tahun', bb > 0 ? RPF(proyeksi) : '-', bb > 0 && target > 0 ? PCF((proyeksi / target) * 100) + ' dari target, rata-rata ' + RPF(rata) + ' per bulan' : 'Belum ada data', bb > 0 && target > 0 && proyeksi < target ? tone(0) : tone(100))
        ].join('')}</div>
        <div class="mb-3">${seksi('Pemasukan kotor tiap bulan', 'Garis putus-putus = jatah rata-rata per bulan agar target tahunan tercapai (' + RPF(jatah) + '). Merah = di bawah jatah.', batangBulan)}</div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Pemasukan Kotor Tiap Bulan', ['Bulan', 'Data', 'Kotor', 'Bersih', 'Kumulatif Kotor', '% Target'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan penjualan kotor dan bersih tiap bulan, lalu totalnya yang terus bertambah.', 'Melihat bulan yang kuat atau lemah dan seberapa dekat target sudah terkejar.', 'Total kotor seluruh bulan adalah angka KPI. Bulan tanpa data menahan capaian.']),
            gmView('sales', 'Per Sales', c, 'Kontribusi Tiap Sales', ['Sales', 'Data', 'Kotor', 'Bersih', 'Kontribusi'], [1, 2, 3, 4], barisKelompok(d.per_sales),
                ['Memecah pemasukan kotor menurut sales pemegang kelas.', 'Melihat penyumbang terbesar dan sales yang belum berkontribusi.', 'Data tanpa sales tetap dihitung di KPI, tetapi tidak bisa dilacak ke sales mana pun.']),
            gmView('klien', 'Per Klien', c, '15 Klien Terbesar', ['Perusahaan', 'Data', 'Kotor', 'Bersih', 'Kontribusi'], [1, 2, 3, 4], barisKelompok(d.per_klien),
                ['Menampilkan 15 perusahaan dengan penjualan kotor terbesar.', 'Melihat seberapa bergantung pemasukan pada klien tertentu.', 'Jika satu klien terlalu besar, kehilangan klien itu menurunkan KPI dengan tajam.']),
            gmView('materi', 'Per Materi', c, '15 Materi Terbesar', ['Materi', 'Data', 'Kotor', 'Bersih', 'Kontribusi'], [1, 2, 3, 4], barisKelompok(d.per_materi),
                ['Menampilkan 15 materi pelatihan dengan penjualan kotor terbesar.', 'Melihat materi yang paling laku dan paling menghasilkan.', 'Tidak mengubah angka KPI, hanya membantu menentukan materi yang perlu didorong.']),
            gmView('komponen', 'Alur Kotor ke Bersih', c, 'Komponen Pengurang Penjualan', ['Komponen', 'Nilai', '% dari Kotor'], [1, 2], barisKomp,
                ['Menjumlahkan komponen biaya yang tercatat di setiap penjualan valid, dari diskon sampai exam.', 'Melihat komponen yang paling banyak menggerus penjualan kotor.', 'Tidak mengubah angka KPI. Baris selisih dihitung sebagai kotor dikurangi seluruh komponen dan bersih, tanpa mengasumsikan rumus bersih.']),
            gmView('belum', 'Belum Divalidasi', (bvr.jumlah || 0) > 0 ? tone(0) : tone(100), 'Transaksi Berjalan yang Belum Divalidasi', ['Tanggal Kelas', 'Perusahaan', 'Materi', 'Sales', 'Nilai (harga × pax)'], [4], barisBelum,
                ['Menampilkan transaksi dengan invoice yang kelasnya sudah dimulai tetapi belum punya data valid di Approval Pendapatan, 50 terbesar.', 'Menemukan penjualan yang belum terhitung di KPI karena validasinya tertunda.', 'Setelah divalidasi, nilainya masuk ke pemasukan kotor dan capaian naik.']),
            viewMetode(c, {
                sumber: 'Menu Approval Pendapatan.',
                periode: 'Tanggal mulai kelas di tahun ' + tahun + '.',
                masuk: 'Data berstatus valid: ' + NUM(sb.valid) + ' dari ' + NUM(sb.total_tahun) + ' data tahun ' + tahun + '.',
                keluar: NUM(bv.jumlah) + ' data tersimpan tetapi belum valid, ' + NUM(bvr.jumlah) + ' transaksi berjalan belum divalidasi (' + RPF(bvr.nilai) + '), ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal mulai.',
                kelompok: 'Per bulan, sales, klien, dan materi.',
                rumus: 'Pemasukan kotor = jumlah penjualan kotor seluruh data valid.',
                hasil: RPF(total) + (target > 0 ? ' dari target ' + RPF(target) + ' = ' + PCF((total / target) * 100) : '')
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
        const margin = BULAN.map((_, i) => {
            const v = dataBulan(i + 1);
            return v.kotor > 0 && v.laporan > 0 ? (v.nilai / v.kotor) * 100 : null;
        });
        const bulanKosong = BULAN.reduce((s, _, i) => s + (i + 1 <= bb && dataBulan(i + 1).laporan === 0 ? 1 : 0), 0);
        const ada = margin.filter(v => v !== null);
        const maxM = Math.max(1, target * 1.2, ...ada);

        const LBLK = {
            nominal_db: ['Total nilai laporan: hitung ulang dari database', 'rp'],
            nominal_bulan: ['Total nilai laporan: jumlah tabel per bulan', 'rp'],
            kotor_bulan: ['Pemasukan kotor: jumlah tabel per bulan', 'rp']
        };
        const LBLC = {
            bulan_tanpa_laporan: ['Bulan berjalan tanpa laporan', 'Laporan bulan itu belum diunggah sehingga nilainya belum terhitung.', 'masalah'],
            laporan_ganda: ['Bulan dengan lebih dari satu laporan', 'Nilainya dijumlahkan. Pastikan bukan unggahan ganda.', 'info'],
            nilai_kosong: ['Laporan tanpa nilai', 'Tidak ikut terjumlah.', 'masalah'],
            nilai_negatif: ['Laporan bernilai negatif', 'Mengurangi total nilai laporan.', 'info', 'rp'],
            tanpa_file: ['Laporan tanpa file', 'Tidak ada dokumen bukti yang bisa diunduh.', 'info'],
            tanpa_deskripsi: ['Laporan tanpa deskripsi', 'Tidak ada penjelasan untuk pembaca laporan.', 'info'],
            nominal_lebih_kotor: ['Nilai laporan melebihi pemasukan kotor', 'Dalam kondisi ini progress KPI dihitung 0.', 'masalah', 'rp']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        let kumNilai = 0;
        let kumKotor = 0;
        const barisBulan = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            kumNilai += Number(v.nilai) || 0;
            kumKotor += Number(v.kotor) || 0;
            const w = tone(v.laporan > 0 && v.ada_file ? 100 : (i + 1 <= bb ? 0 : 100));
            const bukti = v.laporan === 0 ? (i + 1 <= bb ? 'Belum ada laporan' : '-') : (v.ada_file && v.ada_deskripsi ? 'Lengkap' : 'Kurang');
            return [nm, NUM(v.laporan), RPF(v.nilai), RPF(v.kotor), margin[i] === null ? '-' : PCF(margin[i]), kumKotor > 0 ? PCF((kumNilai / kumKotor) * 100) : '-', { h: chip(bukti, w) }];
        });

        const batangMargin = batang(margin.map((v, i) => ({
            label: BULAN[i].slice(0, 3),
            tampil: v === null ? '-' : v.toFixed(1),
            frac: v === null ? 0 : Math.max(0.02, v / maxM),
            warna: v === null ? 'transparent' : (v >= target ? IND_S : RED_S),
            tip: v === null ? '' : BULAN[i] + ': ' + v.toFixed(2) + '%'
        })), 130, target > 0 ? Math.min(1, target / maxM) : null);

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Margin Tahunan', PCF(progress), 'Target ' + PCF(target), c),
            kotakStat('Nilai Laporan', RPF(nominal), 'Jumlah laporan analisis keuangan', NT),
            kotakStat('Pemasukan Kotor', RPF(kotor), 'Pembagi dari margin', NT),
            kotakStat('Bulan Tanpa Laporan', NUM(bulanKosong), bulanKosong > 0 ? 'Dari bulan yang sudah berjalan' : 'Semua bulan berjalan sudah ada', bulanKosong > 0 ? tone(0) : tone(100))
        ].join('')}</div>
        <div class="mb-3">${seksi('Margin tiap bulan', 'Nilai laporan bulan itu dibagi pemasukan kotor bulan yang sama. Garis putus-putus = target ' + PCF(target) + '. Merah = di bawah target.', batangMargin)}</div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Laporan dan Margin Tiap Bulan', ['Bulan', 'Laporan', 'Nilai Laporan', 'Kotor Bulan', 'Margin Bulan', 'Margin Kumulatif', 'Kelengkapan'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan nilai laporan, pemasukan kotor, dan margin tiap bulan.', 'Melihat bulan yang laporannya belum ada dan bulan dengan margin rendah.', 'Angka KPI memakai total setahun, jadi bulan tanpa laporan menahan margin.']),
            viewMetode(c, {
                sumber: 'Laporan Analisis Keuangan bulanan yang diunggah, dan pemasukan kotor.',
                periode: 'Laporan bulan Januari sampai Desember ' + tahun + '.',
                masuk: 'Seluruh laporan tahun ' + tahun + '. Saat ini ' + NUM(bulanKosong) + ' bulan berjalan belum ada laporannya.',
                keluar: 'Bulan yang belum ada laporan tidak menambah nilai. Bila nilai laporan melebihi pemasukan kotor, capaian dihitung 0.',
                kelompok: 'Per bulan.',
                rumus: 'Margin = jumlah nilai laporan setahun ÷ pemasukan kotor setahun × 100%.',
                hasil: RPF(nominal) + ' ÷ ' + RPF(kotor) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
    }

    function analisisGmKepuasan(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0;
        const batas = Number(d.batas) || 3.5;
        const prog = Number(d.progress) || 0;
        const total = Number(d.total_sesi) || 0;
        const puas = Number(d.puas) || 0;
        const tidak = Math.max(0, total - puas);
        const skala = 4;

        const kategori = Object.keys(d.kategori || {})
            .map(k => ({ kategori: k, avg: Number(d.kategori[k]) || 0 }))
            .filter(k => k.avg > 0);
        const bulan = Object.keys(d.per_bulan || {}).sort().map(k => {
            const b = d.per_bulan[k];
            return { bulan: k, sesi: b.sesi, puas: b.puas, tidak: b.sesi - b.puas, avg: b.avg, pct: b.sesi > 0 ? (b.puas / b.sesi) * 100 : 0 };
        });
        const topList = d.materi_terbaik || [];
        const bottomList = d.materi_terendah || [];
        const mSorted = [...bulan].sort((x, y) => y.pct - x.pct);
        const mBest = mSorted[0], mWorst = mSorted[mSorted.length - 1];

        let kurang = 0;
        if (target < 100 && prog < target) {
            kurang = Math.max(0, Math.ceil((target / 100 * total - puas) / (1 - target / 100)));
        }

        const summaryCard = (view, icon, color, label, value, sub) => `
            <div class="col-6 col-lg">
                <div class="card gk-card border-0 shadow-sm h-100" data-view="${view}" role="button" tabindex="0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold">${label}</span>
                            <span class="rounded-circle bg-${color} bg-opacity-10 d-flex align-items-center justify-content-center" style="width:34px;height:34px;"><i class="fa-solid ${icon} text-${color}"></i></span>
                        </div>
                        <div class="fs-3 fw-bold text-${color}">${value}</div>
                        <div class="text-muted small">${sub}</div>
                        <div class="gk-hint small mt-2 text-primary"><i class="fa-solid fa-table me-1"></i>Klik untuk lihat tabel</div>
                    </div>
                </div>
            </div>`;

        const insight = (icon, color, title, text) => `
            <div class="col-md-6 col-xl-3">
                <div class="p-3 rounded-3 border bg-white h-100">
                    <div class="d-flex align-items-center mb-2"><i class="fa-solid ${icon} text-${color} me-2"></i><span class="small fw-semibold text-muted">${title}</span></div>
                    <div class="small">${text}</div>
                </div>
            </div>`;

        const rankItem = (m, i, warna) => {
            const lebar = Math.min(100, Math.max(0, (Number(m.avg) / skala) * 100));
            return `
                <div class="d-flex align-items-start py-2 ${i > 0 ? 'border-top' : ''}">
                    <span class="badge rounded-pill bg-${warna} me-3 mt-1">${i + 1}</span>
                    <div class="flex-grow-1">
                        <div class="small fw-semibold">${esc(m.nama)}</div>
                        <div class="text-muted small mb-1">${NUM(m.sesi)} sesi &middot; ${NUM(m.peserta)} responden</div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-${warna}" style="width:${lebar}%"></div></div>
                            <small class="fw-bold text-${warna}">${f2(m.avg)}</small>
                        </div>
                        <div class="small text-muted mt-1">${NUM(m.puas)} dari ${NUM(m.sesi)} sesi dinilai puas</div>
                    </div>
                </div>`;
        };

        const rankCard = (judul, sub, icon, warna, list) => `
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
                    <h6 class="fw-semibold mb-1"><i class="fa-solid ${icon} text-${warna} me-2"></i>${judul}</h6>
                    <small class="text-muted d-block mb-2">${sub}</small>
                    ${list.length ? list.map((m, i) => rankItem(m, i, warna)).join('') : '<div class="text-muted small py-3">Belum ada data.</div>'}
                </div></div>
            </div>`;

        const statusBox = prog >= target
            ? `<div class="alert alert-success mb-0 small"><i class="fa-solid fa-circle-check me-1"></i>Target <strong>${target}%</strong> tercapai (lebih tinggi <strong>${f1(prog - target)}%</strong> dari target).</div>`
            : `<div class="alert alert-warning mb-0 small"><i class="fa-solid fa-triangle-exclamation me-1"></i>Target <strong>${target}%</strong> belum tercapai (kurang <strong>${f1(target - prog)}%</strong>). Perlu sekitar <strong>${kurang}</strong> sesi puas tambahan agar target tercapai.</div>`;

        const kategoriText = kategori.length ? kategori.map(k => `${esc(k.kategori)}: <strong>${f2(k.avg)}</strong>`).join('<br>') : '-';
        const rataSesiBulan = bulan.length ? total / bulan.length : 0;

        return `
        <div class="mt-4" id="gkWrapper">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-face-smile me-2 text-primary"></i>Ringkasan Penilaian Sesi Pelatihan Tahun ${esc(d.tahun ?? '')}</h6>
                    <small class="text-muted">Sesi dianggap puas bila nilai rata-ratanya ${NUM(batas)} ke atas (nilai terbaik adalah ${skala})</small>
                </div>
            </div>

            <div class="row g-3 mb-4">
                ${summaryCard('total', 'fa-chalkboard-user', 'primary', 'Jumlah Sesi Dinilai', total, NUM(d.total_feedback) + ' responden tahun ini')}
                ${summaryCard('puas', 'fa-thumbs-up', 'success', 'Sesi Puas', puas, `${total ? f1(puas / total * 100) : '0.0'}% dari seluruh sesi`)}
                ${summaryCard('tidak', 'fa-thumbs-down', 'danger', 'Sesi Belum Puas', tidak, `${total ? f1(tidak / total * 100) : '0.0'}% dari seluruh sesi`)}
                ${summaryCard('kategori', 'fa-list-check', 'info', 'Nilai Tiap Kategori', f2(d.rata_sesi), `Nilai rata-rata dari ${skala} &middot; ${kategori.length} kategori`)}
                ${summaryCard('monthly', 'fa-calendar-check', 'warning', 'Ringkasan Tiap Bulan', bulan.length + ' bulan', 'Sesi puas dan belum puas')}
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h6 class="fw-semibold mb-0" id="gkTableTitle"></h6>
                        <span class="badge bg-secondary" id="gkTableCount"></span>
                    </div>
                    <div class="table-responsive" id="gkTableWrap"></div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                ${rankCard('Nilai Tertinggi', '5 materi dengan nilai rata-rata sesi paling tinggi', 'fa-arrow-trend-up', 'success', topList)}
                ${rankCard('Perlu Diperbaiki', '5 materi dengan nilai rata-rata sesi paling rendah', 'fa-arrow-trend-down', 'danger', bottomList)}
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="fa-solid fa-calculator me-2 text-primary"></i>Cara Menghitung</h6>
                    <div class="row g-3">
                        <div class="col-lg-6">
                            <ol class="small mb-0 ps-3">
                                <li class="mb-2">Kami ambil semua penilaian peserta pada tahun <strong>${esc(d.tahun ?? '-')}</strong> (1 Januari sampai 31 Desember).</li>
                                <li class="mb-2">Penilaian dikelompokkan menjadi satu <strong>sesi</strong> untuk setiap kombinasi materi dan tanggal mulai kelas. Penilaian tanpa materi atau tanggal kelas tidak dihitung.</li>
                                <li class="mb-2">Nilai sesi didapat dari rata-rata kategori <strong>Materi, Pelayanan, Fasilitas, dan Instruktur</strong> (ditambah Instruktur 2 dan Asisten Instruktur bila terisi).</li>
                                <li class="mb-2">Sesi dianggap <span class="badge bg-success">Puas</span> bila nilainya <strong>${NUM(batas)} ke atas</strong>, dan <span class="badge bg-danger">Belum Puas</span> bila di bawah ${NUM(batas)}.</li>
                                <li class="mb-2"><strong>Persentase sesi puas</strong> = jumlah sesi puas &divide; jumlah seluruh sesi &times; 100%.</li>
                                <li class="mb-0"><strong>Selisih dengan target</strong> = persentase sesi puas &minus; target.</li>
                            </ol>
                        </div>
                        <div class="col-lg-6">
                            <div class="p-3 rounded-3 bg-light h-100">
                                <div class="small text-muted mb-2">Contoh dengan data tahun ini</div>
                                <div class="small">
                                    Persentase puas = ${puas} &divide; ${total} &times; 100 = <strong>${f1(prog)}%</strong><br>
                                    Target = <strong>${target}%</strong><br>
                                    Selisih = ${f1(prog)} &minus; ${target} = <strong>${f1(prog - target)}%</strong>
                                </div>
                                <div class="mt-3">${statusBox}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                ${insight('fa-building', 'primary', 'Nilai Rata-rata per Kategori', kategoriText)}
                ${insight('fa-gauge-high', 'warning', 'Rentang Nilai Sesi', `Paling rendah <strong>${f2(d.min_sesi)}</strong> &middot; Paling tinggi <strong>${f2(d.max_sesi)}</strong><br>Rata-rata <strong>${f2(d.rata_sesi)}</strong>`)}
                ${insight('fa-bullseye', 'info', 'Posisi terhadap Target', `Sesi puas <strong>${f1(prog)}%</strong> dari target <strong>${target}%</strong>`)}
                ${insight('fa-users', 'secondary', 'Rata-rata Sesi per Bulan', bulan.length ? `<strong>${f1(rataSesiBulan)}</strong> sesi dinilai tiap bulan` : '-')}
                ${insight('fa-calendar-plus', 'success', 'Bulan Terbaik', mBest ? `<strong>${namaBulan(mBest.bulan)}</strong> &ndash; ${f1(mBest.pct)}% puas (${mBest.puas} dari ${mBest.sesi} sesi)` : '-')}
                ${insight('fa-calendar-minus', 'danger', 'Bulan Terendah', mWorst ? `<strong>${namaBulan(mWorst.bulan)}</strong> &ndash; ${f1(mWorst.pct)}% puas (${mWorst.puas} dari ${mWorst.sesi} sesi)` : '-')}
            </div>

            <div class="row g-4 mb-2">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
                        <h6 class="fw-semibold mb-3">Nilai Rata-rata Tiap Kategori</h6>
                        <div style="height:340px"><canvas id="gkChartKategori"></canvas></div>
                    </div></div>
                </div>
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
                        <h6 class="fw-semibold mb-3">Sebaran Nilai Sesi</h6>
                        <div style="height:340px"><canvas id="gkChartDist"></canvas></div>
                    </div></div>
                </div>
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4"><div class="card-body">
                        <h6 class="fw-semibold mb-3">Perkembangan Tiap Bulan: Sesi Puas dan Belum Puas</h6>
                        <div style="height:300px"><canvas id="gkChartMonthly"></canvas></div>
                    </div></div>
                </div>
            </div>
        </div>
        <style>
            .gk-card { border-radius: 14px; cursor: pointer; transition: all .2s ease; border: 2px solid transparent !important; }
            .gk-card:hover { transform: translateY(-4px); box-shadow: 0 10px 25px rgba(0,0,0,.1) !important; }
            .gk-card.active { border-color: #4e73df !important; background: #f4f7ff; }
            .gk-card:not(.active) .gk-hint { opacity: .6; }
            .gk-card.active .gk-hint { display: none; }
        </style>`;
    }

    function analisisGmRasioBiaya(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const rasio = Number(d.rasio) || 0;
        const biaya = Number(d.biaya) || 0;
        const kotor = Number(d.laba_kotor) || 0;
        const ruang = Number(d.ruang) || 0;
        const bb = Number(d.bulan_berjalan) || 0;
        const ok = rasio <= target;
        const c = tone(ok ? 100 : 0);
        const perBulan = d.per_bulan || {};
        const dataBulan = (m) => perBulan[bulanKey(tahun, m)] || { biaya: 0, kotor: 0 };
        const rasioBulan = BULAN.map((_, i) => {
            const v = dataBulan(i + 1);
            return v.kotor > 0 ? (v.biaya / v.kotor) * 100 : null;
        });
        const adaR = rasioBulan.filter(v => v !== null);
        const maxR = Math.max(1, target * 1.3, ...adaR);

        const LBLK = {
            biaya_kode: ['Total biaya: jumlah tabel per kode', 'rp'],
            biaya_bulan: ['Total biaya: jumlah tabel per bulan', 'rp'],
            kotor_bulan: ['Pemasukan kotor: jumlah tabel per bulan', 'rp']
        };
        const LBLC = {
            kode_kosong: ['Kode biaya tanpa transaksi', 'Kode ini terdaftar sebagai biaya operasional tetapi tahun ini belum ada isinya.', 'info'],
            bulan_tanpa_biaya: ['Bulan berjalan tanpa biaya', 'Biaya bulan itu belum dicatat sehingga rasio terlihat lebih rendah.', 'info'],
            amount_negatif: ['Transaksi biaya bernilai negatif', 'Mengurangi total biaya.', 'masalah', 'rp'],
            bulan_kotor_nol: ['Bulan ada biaya tetapi penjualan kotor 0', 'Rasio bulan itu tidak bisa dihitung.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const batangRasio = batang(rasioBulan.map((v, i) => ({
            label: BULAN[i].slice(0, 3),
            tampil: v === null ? '-' : v.toFixed(1),
            frac: v === null ? 0 : Math.max(0.02, v / maxR),
            warna: v === null ? 'transparent' : (v <= target ? IND_S : RED_S),
            tip: v === null ? '' : BULAN[i] + ': ' + v.toFixed(2) + '%'
        })), 130, target > 0 ? Math.min(1, target / maxR) : null);

        const perKode = d.per_kode || [];
        const kodeAda = perKode.filter(k => k.total > 0);
        const blok = kodeAda.slice(0, 10).map(k => {
            const pp = biaya > 0 ? (k.total / biaya) * 100 : 0;
            return `<div class="bg-white border rounded-3 p-3" style="flex:${Math.max(pp, 8)} 1 0;min-width:130px;border-top:${Math.max(6, Math.round(pp / 4))}px solid ${IND}!important;"><div class="fs-6 fw-semibold">${esc(k.kode)}</div><div class="fs-3 fw-bold" style="color:#4338ca;">${PCF(pp)}</div><div class="fs-6 text-muted">${RPF(k.total)}</div></div>`;
        }).join('') || '<div class="small text-muted">Belum ada biaya tercatat.</div>';

        const barisBulan = BULAN.map((nm, i) => {
            const v = dataBulan(i + 1);
            const r = rasioBulan[i];
            const status = r === null ? ['Belum ada data', NT] : (r <= target ? ['Dalam batas', tone(100)] : ['Melewati batas', tone(0)]);
            return [nm, RPF(v.biaya), RPF(v.kotor), r === null ? '-' : PCF(r), { h: chip(status[0], status[1]) }];
        });

        const barisKode = perKode.map(k => [k.kode, NUM(k.transaksi), RPF(k.total), biaya > 0 ? PCF((k.total / biaya) * 100) : '-']);

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Rasio Biaya', PCF(rasio), 'Batas ' + PCF(target) + ' dari pemasukan kotor', c),
            kotakStat('Biaya Operasional', RPF(biaya), 'Dari ' + NUM(kodeAda.length) + ' kode biaya yang terisi', NT),
            kotakStat('Pemasukan Kotor', RPF(kotor), 'Pembagi rasio', NT),
            kotakStat(ruang >= 0 ? 'Ruang Biaya Tersisa' : 'Melewati Batas', RPF(Math.abs(ruang)), 'Batas biaya ' + RPF(d.batas_biaya), ruang >= 0 ? tone(100) : tone(0))
        ].join('')}</div>
        <div class="row g-3 mb-3">
            <div class="col-lg-7">${seksi('Rasio biaya tiap bulan', 'Biaya bulan itu dibagi pemasukan kotor bulan yang sama. Garis putus-putus = batas ' + PCF(target) + '. Merah = melewati batas.', batangRasio)}</div>
            <div class="col-lg-5">${seksi('Kode biaya terbesar', 'Lebar blok sebanding dengan porsi biaya. Nama biaya tidak tersedia, hanya kode.', `<div class="d-flex gap-2 flex-wrap">${blok}</div>`)}</div>
        </div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Rasio Biaya Tiap Bulan', ['Bulan', 'Biaya', 'Kotor Bulan', 'Rasio', 'Status'], [1, 2, 3], barisBulan,
                ['Membandingkan biaya dan pemasukan kotor di bulan yang sama.', 'Melihat bulan ketika biaya membengkak dibanding penjualan.', 'Angka KPI memakai total setahun, jadi bulan yang tinggi menaikkan rasio tahunan.']),
            gmView('kode', 'Kode Biaya', c, 'Biaya Tiap Kode', ['Kode Biaya', 'Transaksi', 'Total', '% dari Biaya'], [1, 2, 3], barisKode,
                ['Menjumlahkan biaya menurut kode, dari yang terbesar, termasuk kode yang masih kosong.', 'Mengetahui pos biaya yang paling menyedot pemasukan.', 'Pos terbesar paling efektif ditekan untuk memperbaiki rasio.']),
            viewMetode(c, {
                sumber: 'Transaksi biaya operasional menurut kode biaya, dan pemasukan kotor dari penjualan valid.',
                periode: 'Tahun ' + tahun + '.',
                masuk: 'Seluruh transaksi pada kode biaya operasional: ' + NUM(kodeAda.length) + ' kode yang terisi.',
                keluar: 'Kode biaya yang belum ada transaksinya tahun ini tidak menambah biaya.',
                kelompok: 'Per bulan dan per kode biaya.',
                rumus: 'Rasio = total biaya operasional ÷ pemasukan kotor × 100%. Makin kecil makin baik dan harus tidak lebih dari batas.',
                hasil: RPF(biaya) + ' ÷ ' + RPF(kotor) + ' × 100% = ' + PCF(rasio) + ' (batas ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
    }

    function analisisGmPerformaDepartemen(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const divisi = d.divisi || [];
        const kpi = d.kpi || [];
        const dilewati = d.dilewati || [];
        const c = tone(skorOf(progress, target));
        const risiko = divisi.filter(x => x.rata < 70);

        const LBLK = {
            divisi_rata: ['Rata-rata KPI: dihitung ulang dari daftar KPI', 'pc'],
            jumlah_kpi: ['Jumlah KPI terhitung: tabel divisi vs daftar KPI', 'num']
        };
        const LBLC = {
            kpi_dilewati: ['KPI yang dilewati', 'Route KPI ini belum punya perhitungan otomatis, sehingga tidak masuk rata-rata divisi.', 'info'],
            kpi_nol: ['KPI dengan capaian 0', 'Menarik rata-rata divisinya turun.', 'masalah'],
            divisi_tanpa_kpi: ['Divisi tanpa KPI terhitung', 'Divisi punya target, tetapi seluruhnya dilewati sehingga tidak masuk rata-rata.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const uidPeta = 'pt' + Math.random().toString(36).slice(2, 8);

        const statusKpi = (p) => p >= target
            ? ['Sesuai target', tone(100)]
            : (p < 30 ? ['Rendah', tone(0)] : ['Perlu didorong', tone(65)]);

        const petaNav = divisi.map((dv, i) => `<li class="nav-item">
                <button class="nav-link ${i === 0 ? 'active' : ''}" data-bs-toggle="pill" data-bs-target="#${uidPeta}-${i}" type="button">
                    ${esc(dv.nama)} <span class="ms-1 fw-bold">${PCF(dv.rata)}</span>
                </button></li>`).join('');

        const petaPane = divisi.map((dv, i) => {
            const barisDv = kpi
                .filter(k => k.divisi === dv.nama)
                .sort((x, y) => x.progress - y.progress)
                .map((k, n) => {
                    const p = Number(k.progress) || 0;
                    const st = statusKpi(p);
                    return [n + 1, k.judul, PCF(p), { h: chip(st[0], st[1]) }];
                });
            return `<div class="tab-pane fade ${i === 0 ? 'show active' : ''}" id="${uidPeta}-${i}">
                <div class="small text-muted mb-2">${NUM(dv.jumlah)} KPI terhitung · rata-rata ${PCF(dv.rata)}</div>
                ${tabelBesar(['No', 'KPI', 'Capaian', 'Status'], barisDv, [2], 360)}
            </div>`;
        }).join('');

        const peta = divisi.length
            ? `<style>
                    #${uidPeta}-nav { gap: .5rem; }
                    #${uidPeta}-nav .nav-link { color:#334155; background:#fff; border:1px solid #cbd5e1; border-radius:10px; padding:.5rem 1rem; }
                    #${uidPeta}-nav .nav-link:hover { background:#f1f5f9; }
                    #${uidPeta}-nav .nav-link.active { background:#eef2ff; border-color:#6366f1; color:#4338ca; }
                </style>
                <ul id="${uidPeta}-nav" class="nav nav-pills flex-wrap mb-3" role="tablist">${petaNav}</ul>
                <div class="tab-content">${petaPane}</div>`
            : '<div class="small text-muted">Belum ada KPI yang terhitung.</div>';

        const barisDivisi = divisi.map(dv => {
            const w = dv.rata >= target ? tone(100) : (dv.rata < 70 ? tone(0) : tone(65));
            return [dv.nama, NUM(dv.jumlah), PCF(dv.rata), dv.terendah_judul + ' (' + PCF(dv.terendah_nilai) + ')', { h: chip(dv.rata >= target ? 'Sesuai target' : (dv.rata < 70 ? 'Berisiko' : 'Perlu didorong'), w) }];
        });
        const barisKpi = kpi.slice().sort((x, y) => x.progress - y.progress).map(k => [k.divisi, k.judul, k.route, PCF(k.progress)]);
        const barisLewat = dilewati.map(k => [k.divisi, k.judul, k.route, 'Route belum punya perhitungan otomatis di KPI Departemen']);

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Rata-rata Departemen', PCF(progress), 'Target ' + PCF(target), c),
            kotakStat('Divisi Terhitung', NUM(divisi.length), 'Dari seluruh target tahun ' + (d.tahun || ''), NT),
            kotakStat('KPI Terhitung', NUM(kpi.length), NUM(dilewati.length) + ' KPI dilewati', dilewati.length > 0 ? tone(65) : tone(100)),
            kotakStat('Divisi Berisiko', NUM(risiko.length), 'Rata-rata di bawah 70%', risiko.length > 0 ? tone(0) : tone(100))
        ].join('')}</div>
        <div class="mb-3">${seksi('KPI per divisi', 'Pilih tab divisi untuk melihat daftar KPI-nya. Urutan dari capaian terendah.', peta)}</div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const views = [
            gmView('divisi', 'Per Divisi', c, 'Rata-rata KPI Tiap Divisi', ['Divisi', 'KPI Terhitung', 'Rata-rata', 'KPI Terendah', 'Status'], [1, 2], barisDivisi,
                ['Menampilkan rata-rata capaian KPI tiap divisi, dari yang terendah.', 'Menentukan divisi yang perlu ditinjau lebih dulu.', 'Rata-rata semua divisi menjadi angka Performa KPI Departemen.']),
            gmView('kpi', 'Per KPI', c, 'Capaian Tiap KPI (terendah di atas)', ['Divisi', 'KPI', 'Route', 'Capaian'], [3], barisKpi,
                ['Menampilkan seluruh KPI yang ikut dihitung beserta capaiannya.', 'Menelusuri KPI yang menarik rata-rata divisi turun.', 'Capaian tiap KPI dibatasi 0 sampai 100% sebelum dirata-ratakan.']),
            gmView('lewat', 'KPI Dilewati', dilewati.length > 0 ? tone(65) : tone(100), 'KPI yang Tidak Ikut Dihitung', ['Divisi', 'KPI', 'Route', 'Alasan'], [], barisLewat,
                ['Menampilkan target tahun ini yang routenya tidak dikenali perhitungan departemen.', 'Memastikan rata-rata tidak terlihat sempurna hanya karena KPI sulit dilewati.', 'KPI di sini tidak mempengaruhi angka, sehingga rata-rata bisa lebih baik atau lebih buruk dari kenyataan.']),
            viewMetode(c, {
                sumber: 'Target KPI seluruh divisi beserta capaian yang dihitung otomatis.',
                periode: 'Target tahun ' + (d.tahun || '') + '.',
                masuk: NUM(kpi.length) + ' KPI dari ' + NUM(divisi.length) + ' divisi yang punya perhitungan otomatis.',
                keluar: NUM(dilewati.length) + ' KPI dilewati karena belum punya perhitungan otomatis (lihat tab KPI Dilewati).',
                kelompok: 'Per divisi, lalu per KPI.',
                rumus: 'Capaian tiap KPI dibatasi 0 sampai 100%, dirata-ratakan per divisi. Rata-rata seluruh divisi menjadi angka KPI.',
                hasil: 'Rata-rata ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
    }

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
        const pL = total > 0 ? (lolos / total) * 100 : 0;
        const pT = total > 0 ? (tidak / total) * 100 : 0;
        const pN = total > 0 ? (tanpa / total) * 100 : 0;
        const kurangLolos = Math.max(0, Math.ceil((target / 100) * total) - lolos);

        const LBLK = {
            jumlah_db: ['Jumlah kegiatan: hitung ulang dari database', 'num'],
            jumlah_rows: ['Jumlah kegiatan: dengan peserta + tanpa peserta', 'num'],
            dengan_bulan: ['Kegiatan dengan peserta: jumlah tabel per bulan', 'num'],
            lolos_bulan: ['Kegiatan lolos: jumlah tabel per bulan', 'num'],
            persen: ['Persentase lolos: dihitung ulang', 'pc']
        };
        const LBLC = {
            tanpa_peserta: ['Kegiatan tanpa daftar peserta', 'Tetap dihitung di penyebut sehingga menurunkan capaian, tetapi tidak muncul di tabel dan grafik.', 'masalah'],
            tanpa_waktu: ['Kegiatan tanpa waktu pelaksanaan', 'Tanggalnya dianggap hari ini oleh perhitungan, sehingga absensinya salah hari.', 'masalah'],
            absensi_ganda: ['Kegiatan dengan absensi ganda', 'Satu orang punya lebih dari satu absensi "Masuk" pada hari itu, sehingga kehadiran terlihat lebih tinggi.', 'info'],
            beda_tahun: ['Dibuat di tahun ini, dilaksanakan di tahun lain', 'KPI memakai tanggal dibuat, bukan tanggal pelaksanaan.', 'info'],
            tipe_lain: ['Kegiatan bertipe selain "kegiatan"', 'Ikut dihitung di target ini, tetapi tidak di komponen biaya kegiatan.', 'info'],
            tidak_lolos: ['Kegiatan dengan kehadiran di bawah 80%', 'Setiap kegiatan ini menurunkan persentase lolos.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        // Bar bertingkat: lolos / tidak lolos / tanpa peserta, dengan penanda target
        const barBertingkat = `<div class="position-relative mt-4 mb-2" style="height:30px;">
                <div class="d-flex overflow-hidden h-100" style="border-radius:10px;background:${MUT};">
                    <div style="width:${pL}%;background:${IND};"></div>
                    <div style="width:${pT}%;background:${RED};"></div>
                    <div style="width:${pN}%;background:#94a3b8;"></div>
                </div>
                <div style="position:absolute;top:-8px;bottom:-8px;left:${Math.min(100, target)}%;border-left:3px dashed #1e293b;"></div>
            </div>
            <div class="d-flex flex-wrap gap-4 fs-6">
                <span><span class="d-inline-block rounded-circle me-1" style="width:12px;height:12px;background:${IND};"></span><b>${NUM(lolos)}</b> lolos</span>
                <span><span class="d-inline-block rounded-circle me-1" style="width:12px;height:12px;background:${RED};"></span><b>${NUM(tidak)}</b> tidak lolos</span>
                <span><span class="d-inline-block rounded-circle me-1" style="width:12px;height:12px;background:#94a3b8;"></span><b>${NUM(tanpa)}</b> tanpa peserta</span>
                <span class="text-muted">Garis putus-putus = target ${PCF(target)}</span>
            </div>`;

        const hero = `<div class="bg-white border rounded-4 p-4 mb-3" style="border-left:10px solid ${c.solid}!important;">
            <div class="row g-4 align-items-center">
                <div class="col-lg-4">
                    <div class="fs-6 text-muted">Kegiatan dengan kehadiran minimal 80%</div>
                    <div class="display-4 fw-bold" style="color:${c.text};">${PCF(progress)}</div>
                    <div class="fs-6">${NUM(lolos)} dari ${NUM(total)} kegiatan tahun ${tahun}</div>
                    <div class="fs-6 text-muted mt-1">${kurangLolos > 0 ? 'Perlu ' + NUM(kurangLolos) + ' kegiatan lolos lagi untuk mencapai target' : 'Target sudah tercapai'}</div>
                </div>
                <div class="col-lg-8">${barBertingkat}</div>
            </div>
        </div>`;

        // Kotak bulan
        const kotakBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b || !b.total) return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-3 text-center h-100"><div class="fs-6 text-muted">${nm}</div><div class="fs-3 fw-bold text-muted">-</div><div class="small text-muted">Belum ada</div></div></div>`;
            const pp = (b.lolos / b.total) * 100;
            const w = tone(skorOf(pp, target));
            return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-3 text-center h-100" style="border-bottom:6px solid ${w.solid}!important;"><div class="fs-6 text-muted">${nm}</div><div class="fs-3 fw-bold" style="color:${w.text};">${Math.round(pp)}%</div><div class="small text-muted">${NUM(b.lolos)} dari ${NUM(b.total)} lolos</div></div></div>`;
        }).join('');

        // Kegiatan yang perlu ditindak (5 kehadiran terendah)
        const perluTindak = rows.filter(r => !r.lolos).sort((x, y) => x.persen - y.persen).slice(0, 5).map(r => {
            const butuh = Math.max(0, Math.ceil(r.peserta * 0.8) - r.hadir);
            return `<div class="pb-3 mb-3 border-bottom"><div class="d-flex justify-content-between gap-3"><div class="fs-6 fw-semibold">${esc(potongTeks(r.nama, 48))}</div><div class="fs-6 text-muted text-nowrap">${TGLF(r.tanggal)}</div></div>${bar(r.persen, tone(0), 10)}<div class="small text-muted mt-1">Hadir ${NUM(r.hadir)} dari ${NUM(r.peserta)} (${PCF(r.persen)}) · butuh <b>${NUM(butuh)}</b> orang lagi</div></div>`;
        }).join('') || '<div class="fs-6 text-muted">Semua kegiatan berpeserta sudah lolos.</div>';

        // Karyawan dengan kehadiran terendah (5 teratas)
        const orangRendah = orang.slice(0, 5).map(o => {
            const w = tone(o.persen >= 80 ? 100 : 0);
            return `<div class="pb-3 mb-3 border-bottom"><div class="d-flex justify-content-between"><span class="fs-6 fw-semibold">${esc(o.nama)}</span><span class="fs-6 fw-bold" style="color:${w.text};">${PCF(o.persen)}</span></div>${bar(o.persen, w, 10)}<div class="small text-muted mt-1">Hadir ${NUM(o.hadir)} dari ${NUM(o.diundang)} undangan</div></div>`;
        }).join('') || '<div class="fs-6 text-muted">Belum ada data kehadiran karyawan.</div>';

        const stat = `${hero}
        <div class="fs-5 fw-bold mb-2">Hasil tiap bulan</div>
        <div class="row g-3 mb-3">${kotakBulan}</div>
        <div class="row g-3 mb-3">
            <div class="col-lg-7">${seksi('Kegiatan yang perlu ditindak', 'Lima kegiatan dengan kehadiran terendah.', perluTindak)}</div>
            <div class="col-lg-5">${seksi('Karyawan dengan kehadiran terendah', 'Dihitung dari undangan kegiatan.', orangRendah)}</div>
        </div>
        ${tanpa > 0 ? `<div class="rounded-4 p-3 mb-3 fs-6" style="background:#fff5f6;border:1px solid #fecdd3;"><b>${NUM(tanpa)} kegiatan belum punya daftar peserta.</b> Kegiatan ini tetap dihitung dan menurunkan capaian. Daftarnya ada di tab "Tanpa Peserta".</div>` : ''}
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const stKegiatan = (r) => ({ h: chip(r.lolos ? 'Lolos' : 'Tidak lolos', tone(r.lolos ? 100 : 0)) });
        const barisBulan = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b) return [nm, '-', '-', '-', '-', '-'];
            return [nm, NUM(b.total), NUM(b.lolos), NUM(b.total - b.lolos), PCF((b.lolos / b.total) * 100), PCF(b.rata)];
        });
        const barisDaftar = rows.map(r => [TGLF(r.tanggal), r.nama, NUM(r.peserta), NUM(r.hadir), PCF(r.persen), stKegiatan(r)]);
        const barisTidak = rows.filter(r => !r.lolos).sort((x, y) => x.persen - y.persen).map(r => [TGLF(r.tanggal), r.nama, NUM(r.peserta), NUM(r.hadir), PCF(r.persen), NUM(Math.max(0, Math.ceil(r.peserta * 0.8) - r.hadir))]);
        const barisOrang = orang.map(o => [o.nama, NUM(o.diundang), NUM(o.hadir), PCF(o.persen), { h: chip(o.persen >= 80 ? 'Baik' : 'Rendah', tone(o.persen >= 80 ? 100 : 0)) }]);
        const barisTanpa = tanpaList.map(r => [TGLF(r.tanggal), r.nama]);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Kegiatan Tiap Bulan', ['Bulan', 'Kegiatan', 'Lolos', 'Tidak Lolos', '% Lolos', 'Rata-rata Hadir'], [1, 2, 3, 4, 5], barisBulan,
                ['Menampilkan jumlah kegiatan, yang lolos, dan rata-rata kehadiran tiap bulan.', 'Melihat bulan ketika kehadiran kegiatan menurun.', 'Kegiatan tanpa peserta tidak muncul di sini tetapi tetap dihitung di angka KPI.']),
            gmView('daftar', 'Daftar Kegiatan', c, 'Seluruh Kegiatan (terbaru di atas)', ['Tanggal', 'Kegiatan', 'Peserta', 'Hadir', '% Hadir', 'Status'], [2, 3, 4], barisDaftar,
                ['Menampilkan setiap kegiatan beserta jumlah peserta dan yang hadir.', 'Menelusuri angka KPI sampai ke kegiatan asalnya.', 'Kegiatan lolos bila kehadiran minimal 80% dari peserta terdaftar.']),
            gmView('tidak', 'Kegiatan Tidak Lolos', tidak > 0 ? tone(0) : tone(100), 'Kegiatan dengan Kehadiran di Bawah 80%', ['Tanggal', 'Kegiatan', 'Peserta', 'Hadir', '% Hadir', 'Kurang Hadir'], [2, 3, 4, 5], barisTidak,
                ['Menampilkan kegiatan yang tidak lolos, dari kehadiran terendah.', 'Mengetahui berapa orang lagi yang seharusnya hadir agar kegiatan lolos.', 'Setiap kegiatan di sini menurunkan persentase lolos.']),
            gmView('karyawan', 'Per Karyawan', c, 'Kehadiran Tiap Karyawan (terendah di atas)', ['Karyawan', 'Diundang', 'Hadir', '% Hadir', 'Status'], [1, 2, 3], barisOrang,
                ['Menghitung berapa kali tiap karyawan diundang dan hadir, dari daftar peserta kegiatan.', 'Menemukan karyawan yang sering tidak hadir.', 'Tidak mengubah angka KPI, hanya membantu menindaklanjuti kehadiran.']),
            gmView('tanpa', 'Tanpa Peserta', tanpa > 0 ? tone(0) : tone(100), 'Kegiatan Tanpa Daftar Peserta', ['Tanggal', 'Kegiatan'], [], barisTanpa,
                ['Menampilkan kegiatan yang daftar pesertanya kosong.', 'Memastikan daftar peserta dilengkapi.', 'Kegiatan ini tetap dihitung di penyebut sehingga menurunkan capaian.']),
            viewMetode(c, {
                sumber: 'Data kegiatan, daftar peserta, dan absensi.',
                periode: 'Kegiatan yang dibuat di tahun ' + tahun + ' (berdasarkan tanggal dibuat, bukan tanggal pelaksanaan).',
                masuk: 'Seluruh kegiatan tahun ' + tahun + ': ' + NUM(total) + ' kegiatan (' + NUM(dengan) + ' berpeserta, ' + NUM(tanpa) + ' tanpa peserta).',
                keluar: 'Tidak ada yang dikecualikan. Kegiatan tanpa peserta tetap dihitung di penyebut sehingga menurunkan capaian.',
                kelompok: 'Per bulan, per kegiatan, dan per karyawan.',
                rumus: 'Kegiatan lolos bila kehadiran minimal 80% dari peserta terdaftar. Capaian = kegiatan lolos ÷ seluruh kegiatan × 100%.',
                hasil: NUM(lolos) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
            gaji_bulan: ['Bulan gaji dinilai: jumlah tabel per bulan', 'num'],
            bpjs_total: ['Karyawan wajib BPJS: terisi + belum', 'num'],
            rekrutmen_posisi: ['Posisi dibuka: jumlah tabel posisi', 'num'],
            kegiatan_budget: ['Budget kegiatan: jumlah tabel kegiatan', 'rp'],
            kegiatan_realisasi: ['Realisasi kegiatan: jumlah tabel kegiatan', 'rp']
        };
        const LBLC = {
            gaji_belum_dinilai: ['Komponen gaji belum dinilai', 'Untuk tahun berjalan, gaji hanya dinilai sampai bulan sebelum bulan ini. Di bulan Januari skornya otomatis 0.', 'info'],
            gaji_bulan_tidak_lengkap: ['Bulan dengan log gaji belum lengkap', 'Ada karyawan wajib yang belum punya log gaji pada bulan itu.', 'masalah'],
            bpjs_belum: ['Karyawan wajib BPJS tanpa data perhitungan', 'Dihitung belum terisi. Perhitungan tidak memandang tahun, cukup satu baris kapan pun.', 'masalah'],
            rekrutmen_tanpa_posisi: ['Tidak ada posisi dibuka tahun ini', 'Komponen rekrutmen diberi skor penuh bila tidak ada posisi.', 'info'],
            rekrutmen_belum_berjalan: ['Posisi dibuka belum ada yang diterima', 'Menurunkan skor rekrutmen.', 'info'],
            kegiatan_budget_nol: ['Budget kegiatan 0', 'Skor kegiatan 0, walaupun realisasinya juga 0.', 'masalah'],
            kegiatan_lewat_budget: ['Kegiatan melewati budget', 'Selisih lebih menurunkan skor kegiatan.', 'info', 'rp']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const penuh = (k) => k.skor >= maks - 0.05;

        // Meter skor: 4 segmen, tiap segmen = 1 komponen
        const segmen = komponen.map(k => {
            const w = tone(penuh(k) ? 100 : (k.skor <= maks * 0.3 ? 0 : 65));
            return `<div class="flex-fill"><div style="height:22px;background:${MUT};border-radius:8px;overflow:hidden;"><div style="width:${Math.max(0, Math.min(100, (k.skor / maks) * 100))}%;height:100%;background:${w.solid};"></div></div><div class="small text-muted mt-1 text-truncate">${esc(k.nama)}</div></div>`;
        }).join('');

        const hero = `<div class="bg-white border rounded-4 p-4 mb-3" style="border-top:8px solid ${c.solid}!important;">
            <div class="d-flex align-items-end flex-wrap gap-3 mb-3">
                <div class="display-4 fw-bold" style="color:${c.text};">${NUM(progress)}<span class="fs-3 text-muted"> / 100</span></div>
                <div class="fs-6 text-muted pb-2">Target ${NUM(target)} · ${progress >= target ? 'sudah tercapai' : 'kurang ' + NUM(target - progress) + ' poin'}</div>
            </div>
            <div class="d-flex gap-2">${segmen}</div>
            <div class="small text-muted mt-2">Skor total = jumlah empat komponen, masing-masing maksimal ${NUM(maks)}.</div>
        </div>`;

        // Kartu komponen
        const kartuKomp = komponen.map(k => {
            const w = tone(penuh(k) ? 100 : (k.skor <= maks * 0.3 ? 0 : 65));
            return `<div class="col-md-6 col-xl-3"><div class="bg-white border rounded-4 p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2"><div class="fs-5 fw-bold">${esc(k.nama)}</div>${chip(penuh(k) ? 'Penuh' : 'Belum penuh', w)}</div>
                <div class="fs-2 fw-bold" style="color:${w.text};">${NUM(k.skor)} <span class="fs-6 text-muted">dari ${NUM(maks)}</span></div>
                ${bar(k.cakupan, w, 10)}
                <div class="small text-muted mt-2">Cakupan ${PCF(k.cakupan)}</div>
                <div class="small mt-1">${esc(k.ket)}</div>
            </div></div>`;
        }).join('');

        // 12 kotak kelengkapan gaji
        const kotakGaji = BULAN.map((nm, i) => {
            const b = gajiBulan[bulanKey(tahun, i + 1)];
            if (!b || !(b.wajib > 0)) return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-2 text-center"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fs-5 text-muted">-</div></div></div>`;
            const pp = (b.sudah / b.wajib) * 100;
            const w = tone(pp >= 100 ? 100 : 0);
            return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-2 text-center" style="border-bottom:5px solid ${w.solid}!important;" title="${NUM(b.sudah)} dari ${NUM(b.wajib)} karyawan punya log gaji"><div class="small text-muted">${nm.slice(0, 3)}</div><div class="fs-5 fw-bold" style="color:${w.text};">${pp >= 100 ? '✓' : Math.round(pp) + '%'}</div></div></div>`;
        }).join('');

        // Daftar yang perlu dilengkapi
        const belumBpjs = (bpjs.belum || []).length;
        const posisiBelum = posisi.filter(p => !p.berjalan).length;
        const kegLewat = (keg.rows || []).filter(r => r.budget <= 0 || r.realisasi > r.budget).length;
        const todo = [
            [gajiKosong.length, 'karyawan punya bulan dengan log gaji kosong', 'Tab "Gaji Belum Ada"'],
            [belumBpjs, 'karyawan wajib BPJS belum punya data perhitungan', 'Tab "BPJS Belum Terisi"'],
            [posisiBelum, 'posisi dibuka belum ada yang diterima', 'Tab "Rekrutmen per Posisi"'],
            [kegLewat, 'kegiatan dengan budget kosong atau melewati budget', 'Tab "Biaya Kegiatan"']
        ].map(r => {
            const w = tone(r[0] === 0 ? 100 : 0);
            return `<div class="d-flex align-items-center gap-3 py-3 border-bottom"><span class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fs-5" style="width:40px;height:40px;border:3px solid ${w.solid};color:${w.text};"><i class="fa-solid ${r[0] === 0 ? 'fa-check' : 'fa-exclamation'}"></i></span><div class="flex-grow-1 fs-6"><b>${NUM(r[0])}</b> ${r[1]}<div class="small text-muted">${r[2]}</div></div></div>`;
        }).join('');

        const stat = `${hero}
        <div class="row g-3 mb-3">${kartuKomp}</div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6">${seksi('Yang perlu dilengkapi', 'Ringkasan pekerjaan yang masih membuat skor belum penuh.', todo)}</div>
            <div class="col-lg-6">${seksi('Kelengkapan log gaji tiap bulan', 'Tanda ✓ = semua karyawan wajib sudah punya log gaji. Merah = belum lengkap, angka = persen yang sudah ada.', `<div class="row g-2">${kotakGaji}</div>`)}</div>
        </div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const barisKomp = komponen.map(k => [k.nama, NUM(k.skor), NUM(maks), PCF(k.cakupan), k.ket, { h: chip(penuh(k) ? 'Penuh' : 'Belum penuh', tone(penuh(k) ? 100 : (k.skor <= maks * 0.3 ? 0 : 65))) }]);
        const barisGaji = Object.keys(gajiBulan).sort().map(k => {
            const b = gajiBulan[k];
            return [namaBulan(k), NUM(b.wajib), NUM(b.sudah), NUM(b.wajib - b.sudah), PCF(b.wajib > 0 ? (b.sudah / b.wajib) * 100 : 0)];
        });
        const barisKosong = gajiKosong.map(o => [o.nama, NUM(o.bulan.length), o.bulan.map(m => BULAN[m - 1].slice(0, 3)).join(', ')]);
        const barisBpjs = (bpjs.belum || []).map(o => [o.nama, o.jabatan]);
        const barisPosisi = posisi.map(p => [p.divisi, p.jabatan, NUM(p.pelamar), { h: chip(p.berjalan ? 'Sudah ada yang diterima' : 'Belum ada', tone(p.berjalan ? 100 : 0)) }]);
        const barisKeg = (keg.rows || []).map(r => [r.nama, RPF(r.budget), RPF(r.realisasi), RPF(r.realisasi - r.budget), { h: chip(r.budget <= 0 ? 'Budget kosong' : (r.realisasi <= r.budget ? 'Dalam budget' : 'Melewati budget'), tone(r.budget > 0 && r.realisasi <= r.budget ? 100 : 0)) }]);

        const views = [
            gmView('komponen', 'Ringkasan Komponen', c, 'Skor Tiap Komponen', ['Komponen', 'Skor', 'Maksimal', 'Cakupan', 'Keterangan', 'Status'], [1, 2, 3], barisKomp,
                ['Menampilkan skor empat komponen yang dijumlahkan menjadi angka KPI.', 'Melihat komponen yang belum penuh dan paling menahan skor.', 'Skor total adalah jumlah keempat skor komponen.']),
            gmView('gaji', 'Gaji per Bulan', c, 'Kelengkapan Log Gaji Tiap Bulan', ['Bulan', 'Karyawan Wajib', 'Sudah Ada', 'Belum Ada', '% Lengkap'], [1, 2, 3, 4], barisGaji,
                ['Membandingkan karyawan wajib dengan yang sudah punya log gaji tiap bulan.', 'Melihat bulan yang datanya belum lengkap.', 'Cakupan gaji adalah rata-rata persentase tiap bulan yang sudah lewat.']),
            gmView('gajikosong', 'Gaji Belum Ada', gajiKosong.length > 0 ? tone(0) : tone(100), 'Karyawan dengan Log Gaji Kosong (terbanyak di atas)', ['Karyawan', 'Jumlah Bulan Kosong', 'Bulan'], [1], barisKosong,
                ['Menampilkan karyawan yang log gajinya kosong pada bulan yang sudah dinilai, 100 teratas.', 'Menentukan data gaji yang perlu dilengkapi.', 'Melengkapinya menaikkan skor komponen gaji.']),
            gmView('bpjs', 'BPJS Belum Terisi', (bpjs.belum || []).length > 0 ? tone(0) : tone(100), 'Karyawan Wajib BPJS Tanpa Data Perhitungan', ['Karyawan', 'Jabatan'], [], barisBpjs,
                ['Menampilkan karyawan wajib BPJS yang belum punya data perhitungan tunjangan, 100 teratas.', 'Menentukan data yang perlu diisi di menu Perhitungan BPJS.', 'Mengisinya menaikkan skor komponen BPJS.']),
            gmView('rekrutmen', 'Rekrutmen per Posisi', c, 'Posisi yang Dibuka Tahun ' + tahun, ['Divisi', 'Jabatan', 'Pelamar', 'Status'], [2], barisPosisi,
                ['Menampilkan posisi yang dibuka dan apakah sudah ada pelamar yang diterima.', 'Menemukan posisi yang belum terisi.', 'Skor rekrutmen adalah posisi yang sudah ada yang diterima dibagi seluruh posisi dibuka.']),
            gmView('kegiatan', 'Biaya Kegiatan', c, 'Budget dan Realisasi Kegiatan (selisih terbesar di atas)', ['Kegiatan', 'Budget', 'Realisasi', 'Selisih', 'Status'], [1, 2, 3], barisKeg,
                ['Membandingkan budget pengajuan dengan realisasi tiap kegiatan.', 'Menemukan kegiatan yang melewati budget.', 'Skor dihitung dari total seluruh kegiatan, bukan per kegiatan.']),
            viewMetode(c, {
                sumber: 'Log gaji, perhitungan BPJS, data rekrutmen, dan budget serta realisasi kegiatan.',
                periode: 'Tahun ' + tahun + '. Gaji hanya dinilai sampai bulan sebelum bulan ini.',
                masuk: 'Empat komponen: ' + komponen.map(k => k.nama).join(', ') + '.',
                keluar: 'Bulan gaji yang belum berjalan belum dinilai.',
                kelompok: 'Per komponen.',
                rumus: 'Skor total = jumlah skor empat komponen, masing-masing maksimal ' + NUM(maks) + '.',
                hasil: komponen.map(k => k.nama + ' ' + NUM(k.skor)).join(' + ') + ' = ' + NUM(progress) + ' dari 100 (target ' + NUM(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
        const pn = (x) => (total > 0 ? (x / total) * 100 : 0);

        const LBLK = {
            jumlah_bulan: ['Jumlah tugas: jumlah tabel per bulan', 'num'],
            jumlah_sebaran: ['Jumlah tugas: jumlah tabel sebaran', 'num'],
            jumlah_orang: ['Jumlah tugas: jumlah tabel per karyawan', 'num'],
            skor_bulan: ['Total skor: jumlah tabel per bulan', 'num'],
            progress_ulang: ['Skor rata-rata: dihitung ulang dari daftar tugas', 'pc']
        };
        const LBLC = {
            skor_lebih_satu: ['Tugas dengan skor lebih dari 100%', 'Tidak wajar. Biasanya karena hitungan hari telat bernilai negatif akibat versi Carbon.', 'masalah'],
            belum_lewat: ['Tugas belum selesai dan sudah lewat tenggat', 'Bernilai 0 dan menurunkan skor rata-rata.', 'masalah'],
            selesai_tanpa_tanggal: ['Tugas selesai tanpa tenggat atau tanggal selesai', 'Dihitung bernilai 0 walau statusnya selesai.', 'masalah'],
            tanpa_dateline: ['Tugas tanpa tenggat', 'Ketepatan waktunya tidak bisa dinilai.', 'masalah'],
            tanpa_karyawan: ['Tugas tanpa karyawan penanggung jawab', 'Tidak bisa dilacak ke karyawan.', 'info'],
            bulan_beda: ['Tugas selesai di bulan berbeda dari bulan dibuat', 'Grafik harian KPI mengelompokkan menurut bulan dibuat, sedangkan tanggalnya menurut tanggal selesai.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const KAT = {
            tepat: ['Tepat waktu', tone(100)], telat_1_2: ['Telat 1 - 2 hari', tone(65)], telat_3_6: ['Telat 3 - 6 hari', tone(65)], telat_7: ['Telat 7 hari atau lebih', tone(0)],
            belum_aktif: ['Belum selesai', NT], belum_lewat: ['Lewat tenggat', tone(0)], tanpa_tanggal: ['Selesai tanpa tanggal', tone(0)]
        };
        const stKat = (k) => ({ h: chip((KAT[k] || [k])[0], (KAT[k] || [k, NT])[1]) });

        // Skor + 3 angka ringkas di sisi kiri
        const kiri = `<div class="bg-white border rounded-4 p-4 h-100" style="border-top:8px solid ${c.solid}!important;">
            <div class="fs-6 text-muted">Skor rata-rata ketepatan</div>
            <div class="display-4 fw-bold" style="color:${c.text};">${PCF(progress)}</div>
            <div class="fs-6 text-muted mb-3">Target ${PCF(target)} · dari ${NUM(total)} tugas tahun ${tahun}</div>
            ${bar(progress, c, 14)}
            <div class="mt-4">
                <div class="d-flex justify-content-between py-2 border-bottom fs-6"><span class="text-muted">Tepat waktu</span><b>${NUM(s.tepat)}</b></div>
                <div class="d-flex justify-content-between py-2 border-bottom fs-6"><span class="text-muted">Selesai terlambat</span><b>${NUM(telat)}</b></div>
                <div class="d-flex justify-content-between py-2 fs-6"><span class="text-muted">Belum selesai</span><b style="color:${(Number(s.belum_lewat) || 0) > 0 ? '#be123c' : '#334155'};">${NUM(belum)}</b></div>
            </div>
            <div class="small text-muted mt-3">Skor tugas turun 10% tiap hari telat, dan 0 bila telat 7 hari atau lebih.</div>
        </div>`;

        // Sebaran ketepatan: baris bar bertingkat
        const sebaranBaris = Object.keys(KAT).map(k => {
            const n = Number(s[k]) || 0;
            return `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="fw-semibold">${KAT[k][0]}</span><span>${NUM(n)} tugas · ${pr(n)}</span></div>${bar(pn(n), KAT[k][1], 12)}</div>`;
        }).join('');

        // Rincian per bulan: baris horizontal
        const barisBulanVis = BULAN.map((nm, i) => {
            const b = perBulan[bulanKey(tahun, i + 1)];
            if (!b || !b.total) return `<div class="d-flex align-items-center gap-3 py-1 text-muted"><div style="width:90px;">${nm}</div><div class="flex-grow-1 small">Belum ada tugas</div></div>`;
            const pp = Math.min(100, (b.skor / b.total) * 100);
            const w = tone(skorOf(pp, target));
            return `<div class="d-flex align-items-center gap-3 py-1"><div class="fs-6" style="width:90px;">${nm}</div><div class="flex-grow-1">${bar(pp, w, 14)}</div><div class="fs-6 fw-bold text-end" style="width:60px;color:${w.text};">${Math.round(pp)}%</div><div class="small text-muted text-end" style="width:90px;">${NUM(b.selesai)}/${NUM(b.total)} selesai</div></div>`;
        }).join('');

        // Tugas paling lama lewat tenggat
        const lewatList = belumList.filter(r => r.umur_lewat > 0).slice(0, 5).map(r => `<div class="pb-3 mb-3 border-bottom"><div class="d-flex justify-content-between gap-3"><div class="fs-6 fw-semibold">${esc(potongTeks(r.nama, 44))}</div><div class="fs-6 fw-bold text-nowrap" style="color:#be123c;">${NUM(r.umur_lewat)} hari</div></div><div class="small text-muted">${esc(r.karyawan)} · tenggat ${TGLF(r.dateline)}</div></div>`).join('') || '<div class="fs-6 text-muted">Tidak ada tugas yang lewat tenggat.</div>';

        const stat = `<div class="row g-3 mb-3">
            <div class="col-lg-4">${kiri}</div>
            <div class="col-lg-8">${seksi('Sebaran ketepatan tugas', 'Panjang bar = persen dari seluruh tugas.', sebaranBaris)}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-lg-7">${seksi('Skor tiap bulan', 'Menurut bulan tugas dibuat. Merah = di bawah target ' + PCF(target) + '.', barisBulanVis)}</div>
            <div class="col-lg-5">${seksi('Paling lama lewat tenggat', 'Selesaikan dulu tugas di daftar ini.', lewatList)}</div>
        </div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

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
            gmView('bulan', 'Per Bulan', c, 'Tugas Tiap Bulan', ['Bulan', 'Tugas', 'Selesai', 'Belum Selesai', 'Skor Rata-rata'], [1, 2, 3, 4], barisBulan,
                ['Menampilkan jumlah tugas, yang selesai, dan skor rata-rata tiap bulan dibuat.', 'Melihat bulan ketika tugas banyak terlambat.', 'Seluruh bulan digabung menjadi skor KPI tahunan.']),
            gmView('daftar', 'Daftar Tugas', c, 'Seluruh Tugas (skor terendah di atas)', ['Tugas', 'Karyawan', 'Tenggat', 'Selesai', 'Telat', 'Skor', 'Status'], [5], barisDaftar,
                ['Menampilkan setiap tugas beserta tenggat, tanggal selesai, dan skornya.', 'Menelusuri angka KPI sampai ke tugas asalnya.', 'Skor tugas = 100% dikurangi 10% per hari telat, dan 0 bila telat 7 hari atau lebih.']),
            gmView('sebaran', 'Sebaran Keterlambatan', c, 'Pembagian Tugas Menurut Ketepatan', ['Kelompok', 'Tugas', '% dari Seluruh'], [1, 2], barisSebaran,
                ['Mengelompokkan tugas menurut tepat waktu, tingkat keterlambatan, dan belum selesai.', 'Melihat apakah masalah utamanya telat sedikit atau tugas yang terbengkalai.', 'Tugas yang belum selesai bernilai 0 walau tenggatnya belum lewat.']),
            gmView('belum', 'Belum Selesai', (Number(s.belum_lewat) || 0) > 0 ? tone(0) : tone(100), 'Tugas yang Belum Selesai (terlama lewat tenggat di atas)', ['Tugas', 'Karyawan', 'Tenggat', 'Lewat', 'Status'], [3], barisBelum,
                ['Menampilkan tugas yang belum selesai, 100 teratas dari yang paling lama lewat tenggat.', 'Menentukan tugas yang harus diselesaikan lebih dulu.', 'Menyelesaikannya mengubah skor tugas dari 0 menjadi sesuai ketepatannya.']),
            gmView('karyawan', 'Per Karyawan', c, 'Tugas Tiap Karyawan (skor terendah di atas)', ['Karyawan', 'Tugas', 'Selesai', 'Tepat Waktu', 'Skor Rata-rata'], [1, 2, 3, 4], barisOrang,
                ['Membandingkan jumlah tugas dan ketepatan tiap karyawan.', 'Menemukan karyawan yang tugasnya sering terlambat.', 'Tidak mengubah angka KPI, hanya membantu menindaklanjuti.']),
            viewMetode(c, {
                sumber: 'Data tugas administrasi karyawan beserta tenggat dan tanggal selesai.',
                periode: 'Tugas yang dibuat di tahun ' + tahun + '.',
                masuk: 'Seluruh tugas tahun ' + tahun + ': ' + NUM(total) + ' tugas (' + NUM(s.tepat) + ' tepat waktu, ' + NUM(telat) + ' terlambat, ' + NUM(belum) + ' belum selesai).',
                keluar: 'Tidak ada yang dikecualikan. Tugas yang belum selesai dihitung bernilai 0.',
                kelompok: 'Per bulan dibuat dan per karyawan.',
                rumus: 'Skor tugas = 100% dikurangi 10% tiap hari telat, dan 0 bila telat 7 hari atau lebih. Skor KPI = rata-rata skor seluruh tugas.',
                hasil: 'Rata-rata skor ' + NUM(total) + ' tugas = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
    }

    function analisisAdmMom(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const progress = Number(d.progress) || 0;
        const s = d.slot || {};
        const perBulan = d.per_bulan || {};
        const slots = d.slots || [];
        const sm = d.sumber || {};
        const wajib = Number(s.wajib) || 0;
        const langsung = Number(s.langsung) || 0;
        const backup = Number(s.backup) || 0;
        const kosong = Math.max(0, wajib - langsung - backup);
        const c = tone(skorOf(progress, target));
        const pw = (x) => (wajib > 0 ? (x / wajib) * 100 : 0);

        const ST = { langsung: 'Ada MoM', backup: 'Dibackup MoM client', kosong: 'Kosong' };
        const stChip = (st, draft) => ({ h: chip(st === 'kosong' && draft ? 'Kosong (hanya draft)' : (ST[st] || st), st === 'kosong' ? tone(0) : NT) });
        const awalMinggu = (t) => {
            const x = new Date(t + 'T00:00:00');
            x.setDate(x.getDate() - ((x.getDay() + 6) % 7));
            return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0');
        };
        const mingguMap = {};
        slots.forEach(sl => { const k = awalMinggu(sl.tanggal); (mingguMap[k] = mingguMap[k] || {})[sl.hari] = sl; });
        const mingguKey = Object.keys(mingguMap).sort().reverse();
        const sel = (sl) => sl ? stChip(sl.status, sl.draft) : '-';
        const barisMinggu = mingguKey.map(k => [TGLF(k), sel(mingguMap[k].Senin), sel(mingguMap[k].Rabu), sel(mingguMap[k].Jumat)]);

        const LBLK = {
            slot_wajib: ['Slot wajib: tabel per bulan dibanding total', 'num'],
            slot_terpenuhi: ['Slot terpenuhi: tabel per bulan dibanding total', 'num'],
            slot_status: ['Slot wajib: daftar slot dibanding total', 'num'],
            mom_bulan: ['Jumlah MoM final: tabel per bulan dibanding database', 'num']
        };
        const LBLC = {
            slot_kosong: ['Slot wajib tanpa MoM final dan tanpa backup', 'Langsung mengurangi skor.', 'masalah'],
            draft_di_slot_kosong: ['Slot kosong yang sebenarnya sudah ada draft', 'Draft belum difinalkan sehingga tidak terhitung.', 'masalah'],
            draft_total: ['MoM berstatus draft tahun ini', 'Tidak ikut dihitung sampai difinalkan.', 'info'],
            backup_dipakai: ['Slot ditutup MoM client', 'Dihitung terpenuhi.', 'info'],
            client_tak_terpakai: ['MoM client di hari non-wajib yang tidak terpakai', 'Tidak ada slot kosong di minggunya yang perlu ditutup.', 'info'],
            hari_ganda: ['Tanggal dengan lebih dari satu MoM final', 'Tetap dihitung satu slot.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const sebaran = [
            ['Ada MoM langsung', langsung, IND_S],
            ['Dibackup MoM client', backup, NT],
            ['Kosong', kosong, tone(0)]
        ].map(x => {
            const w = x[0] === 'Kosong' ? x[2] : (x[0] === 'Ada MoM langsung' ? tone(100) : NT);
            return `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="fw-semibold">${x[0]}</span><span>${NUM(x[1])} slot · ${PCF(pw(x[1]))}</span></div>${bar(pw(x[1]), w, 12)}</div>`;
        }).join('');

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Meeting Wajib Terpenuhi', PCF(progress), NUM(langsung + backup) + ' dari ' + NUM(wajib) + ' slot · target ' + PCF(target), c),
            kotakStat('Ada MoM Langsung', NUM(langsung), 'Senin, Rabu, Jumat yang punya MoM final', NT),
            kotakStat('Dibackup MoM Client', NUM(backup), NUM(s.client_sisa) + ' MoM client belum terpakai', NT),
            kotakStat('Slot Kosong', NUM(kosong), 'Tanpa MoM dan tanpa backup', kosong > 0 ? tone(0) : NT)
        ].join('')}</div>
        <div class="row g-3 mb-3">
            <div class="col-lg-5">${seksi('Sebaran slot meeting wajib', 'Panjang bar = persen dari seluruh slot wajib.', sebaran)}</div>
            <div class="col-lg-7">${seksi('Dua belas minggu terakhir', 'Status tiga meeting wajib tiap minggu.', tabelBesar(['Minggu (Senin)', 'Senin', 'Rabu', 'Jumat'], barisMinggu.slice(0, 12), [], 380))}</div>
        </div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(v.slot_wajib), NUM(v.langsung), NUM(v.backup), NUM(v.kosong), NUM(v.mom) + ' (' + NUM(v.mom_client) + ' client)', PCF(v.skor)];
        });
        const urut = slots.slice().reverse();
        const barisSlot = urut.map(sl => [TGLF(sl.tanggal), sl.hari, stChip(sl.status, sl.draft), sl.jenis || '-', sl.pengganti ? TGLF(sl.pengganti.tanggal) + ' · ' + (sl.pengganti.klien || '-') : '-']);
        const barisKosong = urut.filter(sl => sl.status === 'kosong').map(sl => [TGLF(sl.tanggal), sl.hari, sl.draft ? 'Ada draft, belum final' : 'Belum ada MoM']);
        const barisDraft = (d.drafts || []).map(r => [TGLF(r.tanggal), r.jenis || '-', r.topic || '-']);
        const jenisList = Object.keys(d.per_jenis || {});
        const finalN = Number(sm.final) || 0;
        const barisJenis = jenisList.map(k => [k, NUM(d.per_jenis[k]), finalN > 0 ? PCF((d.per_jenis[k] / finalN) * 100) : '-']);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Rincian Tiap Bulan', ['Bulan', 'Slot Wajib', 'Ada MoM', 'Backup Client', 'Kosong', 'MoM Final', 'Terpenuhi'], [1, 2, 3, 4, 5, 6], barisBulan,
                ['Menampilkan slot meeting wajib dan MoM tiap bulan.', 'Melihat bulan ketika meeting wajib sering kosong.', 'Persentase bulan memakai rumus yang sama dengan capaian tahunan, hanya untuk satu bulan.']),
            gmView('minggu', 'Per Minggu', c, 'Meeting Wajib Tiap Minggu (terbaru di atas)', ['Minggu (Senin)', 'Senin', 'Rabu', 'Jumat'], [], barisMinggu,
                ['Menampilkan status Senin, Rabu, dan Jumat dalam satu minggu.', 'Melihat pola, misalnya hari tertentu yang sering terlewat.', 'Slot kosong hanya ditutup MoM client di minggu yang sama.']),
            gmView('slot', 'Daftar Slot', c, 'Seluruh Slot Meeting Wajib (terbaru di atas)', ['Tanggal', 'Hari', 'Status', 'Jenis Meeting', 'Ditutup oleh MoM Client'], [], barisSlot,
                ['Menampilkan setiap slot wajib, jenis meeting yang memenuhinya, atau MoM client penggantinya.', 'Menelusuri angka KPI sampai ke tanggal asalnya.', 'Slot berstatus Kosong adalah yang mengurangi capaian.']),
            gmView('kosong', 'Slot Kosong', kosong > 0 ? tone(0) : NT, 'Slot Wajib yang Masih Kosong', ['Tanggal', 'Hari', 'Keterangan'], [], barisKosong,
                ['Menampilkan hari wajib tanpa MoM final dan tanpa backup MoM client.', 'Menentukan MoM yang masih perlu dibuat atau difinalkan.', 'Menyelesaikan satu slot menaikkan capaian sebesar ' + (wajib > 0 ? PCF(100 / wajib) : '-') + '.']),
            gmView('draft', 'MoM Draft', NT, 'MoM yang Masih Draft (30 terbaru)', ['Tanggal', 'Jenis Meeting', 'Topik'], [], barisDraft,
                ['Menampilkan MoM yang belum difinalkan.', 'Menemukan MoM yang sebenarnya sudah dikerjakan tetapi belum dihitung.', 'Draft tidak ikut dihitung sampai statusnya final.']),
            gmView('jenis', 'Jenis Meeting', NT, 'MoM Final Menurut Jenis Meeting', ['Jenis Meeting', 'Jumlah', 'Porsi'], [1, 2], barisJenis,
                ['Mengelompokkan MoM final menurut jenis meeting.', 'Melihat komposisi meeting yang tercatat.', 'Tidak mengubah angka KPI.']),
            viewMetode(c, {
                sumber: 'Laporan MoM harian sales dan catatan client pada MoM.',
                periode: 'Tahun ' + tahun + ', hari kerja Senin, Rabu, Jumat sampai hari ini.',
                masuk: 'MoM final: ' + NUM(sm.final) + ' (' + NUM(sm.client) + ' berisi catatan client).',
                keluar: NUM(sm.draft) + ' MoM draft tidak dihitung.',
                kelompok: 'Per minggu, lalu per bulan.',
                rumus: 'Capaian = slot wajib terpenuhi ÷ slot wajib × 100%. Slot wajib yang kosong dapat ditutup satu MoM client di hari non-wajib pada minggu yang sama.',
                hasil: NUM(langsung + backup) + ' ÷ ' + NUM(wajib) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? NT : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? NT : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
        const perBulan = d.per_bulan || {};
        const sf = d.selisih_field || {};
        const daftar = d.daftar || [];
        const c = tone(skorOf(progress, target));
        const pr = (x) => (total > 0 ? PCF((x / total) * 100) : '-');
        const pn = (x) => (total > 0 ? (x / total) * 100 : 0);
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
            total_status: ['Jumlah RKM: jumlah semua status dibanding total', 'num'],
            total_bulan: ['Jumlah RKM: jumlah tabel per bulan dibanding total', 'num'],
            sama_bulan: ['RKM sama: jumlah tabel per bulan dibanding total', 'num'],
            bermasalah: ['RKM belum sama: daftar dibanding hitungan', 'num']
        };
        const LBLC = {
            selisih: ['RKM dengan angka berbeda antara Sales dan Finance', 'Langsung menurunkan akurasi.', 'masalah'],
            hanya_sales: ['RKM hanya diisi Sales', 'Finance belum mengisi sehingga belum bisa dibandingkan.', 'masalah'],
            hanya_finance: ['RKM hanya diisi Finance', 'Sales belum mengisi sehingga belum bisa dibandingkan.', 'masalah'],
            belum_keduanya: ['RKM punya data PA tetapi belum diisi keduanya', 'Dihitung belum sama.', 'masalah'],
            selisih_banyak: ['RKM dengan tiga kolom berbeda atau lebih', 'Kemungkinan salah input satu blok, bukan salah ketik.', 'info'],
            rkm_tanpa_data: ['RKM tanpa data penjualan apa pun', 'Tidak masuk hitungan sama sekali, bukan dihitung salah.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const barBertingkat = `<div class="position-relative mt-3 mb-2" style="height:28px;">
                <div class="d-flex overflow-hidden h-100" style="border-radius:10px;background:${MUT};">
                    <div style="width:${pn(sama)}%;background:${IND};"></div>
                    <div style="width:${pn(selisih)}%;background:${RED};"></div>
                    <div style="width:${pn(hs + hf)}%;background:#94a3b8;"></div>
                    <div style="width:${pn(bk)}%;background:#cbd5e1;"></div>
                </div>
                <div style="position:absolute;top:-6px;bottom:-6px;left:${Math.min(100, target)}%;border-left:3px dashed #1e293b;"></div>
            </div>
            <div class="d-flex flex-wrap gap-4 small">
                <span><b>${NUM(sama)}</b> sama</span><span><b>${NUM(selisih)}</b> selisih</span>
                <span><b>${NUM(hs + hf)}</b> baru satu sisi</span><span><b>${NUM(bk)}</b> belum keduanya</span>
                <span class="text-muted">Garis putus-putus = target ${PCF(target)}</span>
            </div>`;

        const kolomList = Object.keys(sf).map(k => [k, Number(sf[k]) || 0]).sort((x, y) => y[1] - x[1]);
        const maxK = Math.max(1, ...kolomList.map(x => x[1]));
        const topKolom = kolomList.slice(0, 6).map(x => `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="fw-semibold">${esc(x[0])}</span><span>${NUM(x[1])} RKM</span></div>${bar((x[1] / maxK) * 100, NT, 10)}</div>`).join('') || '<div class="small text-muted">Tidak ada kolom yang berbeda.</div>';

        const pihak = [
            ['Admin Sales perlu mengisi', hf + bk],
            ['Finance perlu mengisi', hs + bk],
            ['Perlu dicocokkan kedua pihak', selisih]
        ].map(x => `<div class="d-flex justify-content-between py-2 border-bottom fs-6"><span class="text-muted">${x[0]}</span><b>${NUM(x[1])} RKM</b></div>`).join('');

        const stat = `<div class="bg-white border rounded-4 p-4 mb-3" style="border-top:8px solid ${c.solid}!important;">
                <div class="fs-6 text-muted">Akurasi data penjualan Sales dibanding Finance ${tahun}</div>
                <div class="display-5 fw-bold" style="color:${c.text};">${PCF(progress)}</div>
                <div class="fs-6">${NUM(sama)} dari ${NUM(total)} RKM persis sama pada ${NUM(d.jumlah_kolom)} kolom · target ${PCF(target)}</div>
                ${barBertingkat}
            </div>
            <div class="row g-3 mb-3">
                <div class="col-lg-7">${seksi('Kolom yang paling sering berbeda', 'Dihitung dari RKM yang kedua sisinya sudah terisi tetapi nilainya tidak sama.', topKolom)}</div>
                <div class="col-lg-5">${seksi('Siapa yang perlu bertindak', 'Berdasarkan status tiap RKM.', pihak)}</div>
            </div>
            <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-', '-', '-', '-'];
            return [nm, NUM(v.total), NUM(v.sama), NUM(v.selisih), NUM(v.hanya_sales), NUM(v.hanya_finance), NUM(v.belum_keduanya), v.total > 0 ? PCF(((v.sama || 0) / v.total) * 100) : '-'];
        });
        const barisKolom = kolomList.map(x => [x[0], NUM(x[1]), selisih > 0 ? PCF((x[1] / selisih) * 100) : '-']);
        const barisSelisih = daftar.filter(x => x.status === 'selisih').map(x => [TGLF(x.tanggal), 'RKM #' + x.id_rkm, NUM((x.beda || []).length), (x.beda || []).map(b => b.kolom + ': Sales ' + fmt(b.sales, b.tipe) + ' ≠ Finance ' + fmt(b.finance, b.tipe)).join(' | ')]);
        const barisBelum = daftar.filter(x => x.status !== 'selisih').map(x => [TGLF(x.tanggal), 'RKM #' + x.id_rkm, (STM[x.status] || [x.status])[0], (STM[x.status] || ['', '-'])[1]]);

        const views = [
            gmView('bulan', 'Per Bulan', c, 'Akurasi Tiap Bulan', ['Bulan', 'RKM Terdata', 'Sama', 'Selisih', 'Hanya Sales', 'Hanya Finance', 'Belum Keduanya', 'Akurasi'], [1, 2, 3, 4, 5, 6, 7], barisBulan,
                ['Menampilkan status kecocokan data Sales dan Finance tiap bulan, berdasarkan tanggal awal RKM.', 'Melihat bulan ketika data paling sering tidak selaras.', 'Akurasi tahunan adalah RKM yang sama dibagi seluruh RKM terdata.']),
            gmView('kolom', 'Kolom Berbeda', c, 'Kolom yang Paling Sering Berbeda', ['Kolom', 'RKM Berbeda', 'Porsi dari Selisih'], [1, 2], barisKolom,
                ['Menghitung berapa RKM yang berbeda pada tiap kolom (materi, pax, harga net, biaya, dan seterusnya).', 'Menemukan kolom yang paling sering salah supaya perbaikannya terfokus.', 'Satu RKM bisa berbeda di beberapa kolom, jadi jumlahnya bisa lebih besar dari jumlah RKM selisih.']),
            gmView('selisih', 'RKM Selisih', selisih > 0 ? tone(0) : NT, 'RKM dengan Angka Berbeda (terbaru di atas)', ['Tanggal Awal', 'RKM', 'Kolom Berbeda', 'Rincian (Sales ≠ Finance)'], [2], barisSelisih,
                ['Menampilkan tiap RKM yang kedua sisinya terisi tetapi ada kolom yang tidak sama, lengkap dengan nilai kedua sisi.', 'Memberi bahan langsung untuk dikoreksi tanpa membuka tiap RKM.', 'Daftar dibatasi 300 baris terbaru. Total RKM belum sama: ' + NUM(d.total_bermasalah) + '.']),
            gmView('belum', 'Belum Lengkap', (hs + hf + bk) > 0 ? tone(0) : NT, 'RKM yang Belum Lengkap di Salah Satu Sisi', ['Tanggal Awal', 'RKM', 'Status', 'Yang Perlu Melengkapi'], [], barisBelum,
                ['Menampilkan RKM yang baru diisi satu pihak, atau belum diisi keduanya walau sudah punya data PA.', 'Menunjukkan siapa yang harus melengkapi.', 'RKM ini dihitung belum sama dan menurunkan akurasi.']),
            viewMetode(c, {
                sumber: 'Data Approval Pendapatan (Finance), Approval Pendapatan Sales, dan perhitungan net sales (PA).',
                periode: 'RKM dengan tanggal awal 1 Januari ' + tahun + ' sampai hari ini.',
                masuk: NUM(total) + ' RKM yang punya data di Sales, Finance, atau PA dari total ' + NUM(d.jumlah_rkm) + ' RKM pada periode itu.',
                keluar: NUM(d.rkm_tanpa_data) + ' RKM tanpa data apa pun tidak dihitung.',
                kelompok: 'Per bulan menurut tanggal awal RKM.',
                rumus: 'RKM dianggap sama bila ' + NUM(d.jumlah_kolom) + ' kolom (materi, perusahaan, tanggal, harga, pax, diskon, PA, biaya, dan lainnya) cocok. Uang dibulatkan ke rupiah, teks dibandingkan tanpa melihat huruf besar atau kecil. Akurasi = RKM sama ÷ RKM terdata × 100%.',
                hasil: NUM(sama) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? NT : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? NT : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
        const kel = d.kelengkapan || {};
        const c = tone(skorOf(progress, target));
        const kosongList = webinar.filter(w => w.status === 'kosong');
        const sudahLewat = kosongList.filter(w => w.hari_lewat !== null && w.hari_lewat !== undefined);
        const pp = (x) => (peserta > 0 ? PCF((x / peserta) * 100) : '-');

        const LBLK = {
            total_webinar: ['Jumlah webinar: daftar dibanding total', 'num'],
            terisi: ['Webinar terisi: tabel per bulan dibanding total', 'num'],
            peserta: ['Jumlah peserta: tabel per bulan dibanding total', 'num']
        };
        const LBLC = {
            webinar_kosong: ['Webinar belum ada pesertanya', 'Menurunkan capaian konsistensi.', 'masalah'],
            kosong_sudah_lewat: ['Dari yang kosong: hari-H sudah lewat', 'Seharusnya data peserta sudah diisi.', 'masalah'],
            bulan_tanpa_jadwal: ['Bulan berjalan tanpa jadwal webinar', 'Tidak dihitung sebagai webinar, jadi tidak menurunkan capaian.', 'info'],
            tanpa_judul: ['Webinar tanpa judul', 'Tetap dihitung selama jadwalnya ada.', 'info'],
            tanpa_hp: ['Peserta tanpa nomor HP', 'Sulit dihubungi untuk tindak lanjut.', 'info'],
            tanpa_perusahaan: ['Peserta tanpa perusahaan', 'Tidak bisa dikaitkan ke klien.', 'info'],
            tanpa_sales: ['Peserta tanpa sales', 'Tidak bisa dilacak ke sales.', 'info'],
            email_ganda: ['Email ganda dalam satu webinar', 'Kemungkinan peserta terinput dua kali.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const kotakBulan = BULAN.map((nm, i) => {
            const list = webinar.filter(w => Number(w.bulan) === i + 1);
            if (!list.length) return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-3 text-center h-100"><div class="fs-6 text-muted">${nm}</div><div class="fs-4 text-muted">-</div><div class="small text-muted">${i + 1 <= bb ? 'Tanpa jadwal' : 'Belum berjalan'}</div></div></div>`;
            const jml = list.reduce((x, w) => x + (Number(w.peserta) || 0), 0);
            const bolong = list.some(w => !(Number(w.peserta) > 0));
            const w = bolong ? tone(0) : NT;
            return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-3 text-center h-100" style="border-bottom:5px solid ${w.solid}!important;"><div class="fs-6 text-muted">${nm}</div><div class="fs-4 fw-bold" style="color:${w.text};">${bolong ? 'Kosong' : NUM(jml)}</div><div class="small text-muted">${bolong ? 'Belum diisi' : 'peserta'}</div></div></div>`;
        }).join('');

        const perluIsi = kosongList.slice().sort((x, y) => (Number(y.hari_lewat) || -1) - (Number(x.hari_lewat) || -1)).slice(0, 5).map(w => `<div class="pb-3 mb-3 border-bottom"><div class="d-flex justify-content-between gap-3"><div class="fs-6 fw-semibold">${esc(potongTeks(w.judul || w.tema || 'Webinar #' + w.id, 48))}</div><div class="fs-6 text-nowrap text-muted">${TGLF(w.planned_date)}</div></div><div class="small text-muted">${w.hari_lewat !== null && w.hari_lewat !== undefined ? 'Sudah lewat ' + NUM(w.hari_lewat) + ' hari' : 'Belum waktunya atau tanpa tanggal'}</div></div>`).join('') || '<div class="fs-6 text-muted">Semua webinar sudah ada pesertanya.</div>';

        const kelBar = [['Nomor HP terisi', peserta - (Number(kel.tanpa_hp) || 0)], ['Perusahaan terisi', peserta - (Number(kel.tanpa_perusahaan) || 0)], ['Sales terisi', peserta - (Number(kel.tanpa_sales) || 0)]]
            .map(x => `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="fw-semibold">${x[0]}</span><span>${NUM(x[1])} dari ${NUM(peserta)} · ${pp(x[1])}</span></div>${bar(peserta > 0 ? (x[1] / peserta) * 100 : 0, NT, 10)}</div>`).join('');
            
        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Webinar Sudah Ada Peserta', PCF(progress), NUM(terisi) + ' dari ' + NUM(total) + ' webinar · target ' + PCF(target), c),
            kotakStat('Belum Diisi', NUM(kosong), NUM(sudahLewat.length) + ' sudah lewat hari-H', kosong > 0 ? tone(0) : NT),
            kotakStat('Total Peserta', NUM(peserta), 'Seluruh webinar sampai bulan berjalan', NT),
            kotakStat('Rata-rata Peserta', NUM(terisi > 0 ? peserta / terisi : 0), 'per webinar yang sudah terisi', NT)
        ].join('')}</div>
        <div class="fs-5 fw-bold mb-2">Peserta tiap bulan ${tahun}</div>
        <div class="row g-3 mb-3">${kotakBulan}</div>
        <div class="row g-3 mb-3">
            <div class="col-lg-6">${seksi('Webinar yang perlu diisi', 'Lima webinar kosong dengan hari-H paling lama lewat.', perluIsi)}</div>
            <div class="col-lg-6">${seksi('Kelengkapan data peserta', 'Persentase peserta dengan kolom terisi.', kelBar)}</div>
        </div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const stW = (w) => ({ h: chip(w.status === 'terisi' ? 'Sudah ada peserta' : 'Belum diisi', w.status === 'terisi' ? NT : tone(0)) });
        const barisWebinar = webinar.map(w => [namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0')), w.tema || '-', w.judul || '-', TGLF(w.planned_date), NUM(w.peserta), stW(w)]);
        const barisKosong = kosongList.slice().sort((x, y) => (Number(y.hari_lewat) || -1) - (Number(x.hari_lewat) || -1)).map(w => [namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0')), w.tema || '-', w.judul || '-', TGLF(w.planned_date), w.hari_lewat !== null && w.hari_lewat !== undefined ? NUM(w.hari_lewat) + ' hari' : '-']);
        const barisKel = webinar.filter(w => w.peserta > 0).map(w => [namaBulan(tahun + '-' + String(w.bulan).padStart(2, '0')), w.judul || w.tema || '-', NUM(w.peserta), NUM(w.tanpa_hp), NUM(w.tanpa_perusahaan), NUM(w.tanpa_sales), NUM(w.email_ganda)]);
        const peta = (o) => Object.keys(o || {}).map(k => [k, NUM(o[k]), pp(o[k])]);

        const views = [
            gmView('webinar', 'Per Webinar', c, 'Seluruh Webinar sampai Bulan Berjalan', ['Bulan', 'Tema', 'Judul', 'Tanggal Hari-H', 'Peserta', 'Status'], [4], barisWebinar,
                ['Menampilkan setiap webinar beserta jumlah peserta yang sudah diinput.', 'Menelusuri angka KPI sampai ke webinar asalnya.', 'Webinar tanpa peserta dihitung belum diisi dan menurunkan capaian.']),
            gmView('kosong', 'Belum Diisi', kosong > 0 ? tone(0) : NT, 'Webinar yang Belum Ada Pesertanya (terlama lewat di atas)', ['Bulan', 'Tema', 'Judul', 'Tanggal Hari-H', 'Lewat'], [4], barisKosong,
                ['Menampilkan webinar yang belum ada satu pun peserta.', 'Menentukan webinar yang harus diisi lebih dulu oleh admin sales.', 'Mengisi satu webinar menaikkan capaian sebesar ' + (total > 0 ? PCF(100 / total) : '-') + '.']),
            gmView('kelengkapan', 'Kelengkapan Peserta', NT, 'Kelengkapan Data Tiap Webinar', ['Bulan', 'Webinar', 'Peserta', 'Tanpa HP', 'Tanpa Perusahaan', 'Tanpa Sales', 'Email Ganda'], [2, 3, 4, 5, 6], barisKel,
                ['Menghitung kolom peserta yang masih kosong pada tiap webinar.', 'Menemukan webinar dengan data peserta yang belum rapi.', 'Tidak mengubah angka KPI, hanya mutu data.']),
            gmView('sales', 'Per Sales', NT, 'Peserta Menurut Sales', ['Kode Sales', 'Peserta', 'Porsi'], [1, 2], peta(d.per_sales),
                ['Mengelompokkan peserta menurut sales yang membawa.', 'Melihat sales penyumbang peserta terbanyak.', 'Peserta tanpa sales tidak muncul di tabel ini.']),
            gmView('info', 'Sumber Info', NT, 'Dari Mana Peserta Tahu Webinar', ['Sumber Info', 'Peserta', 'Porsi'], [1, 2], peta(d.per_info),
                ['Mengelompokkan peserta menurut kolom info.', 'Melihat kanal promosi yang paling efektif.', 'Tidak mengubah angka KPI.']),
            gmView('paket', 'Paket', NT, 'Peserta Menurut Paket', ['Paket', 'Peserta', 'Porsi'], [1, 2], peta(d.per_paket),
                ['Mengelompokkan peserta menurut paket yang dipilih.', 'Melihat paket yang paling diminati.', 'Tidak mengubah angka KPI.']),
            viewMetode(c, {
                sumber: 'Jadwal webinar (Year Mapping) dan Data Peserta Webinar yang diinput admin sales.',
                periode: 'Webinar tahun ' + tahun + ' dari Januari sampai bulan berjalan.',
                masuk: NUM(total) + ' webinar yang jadwalnya sudah dibuat, apa pun status judul dan tanggalnya.',
                keluar: 'Bulan tanpa jadwal webinar (' + NUM(d.bulan_tanpa_jadwal) + ' bulan berjalan) tidak dihitung. Bulan yang belum berjalan tidak dihitung.',
                kelompok: 'Per webinar dan per bulan.',
                rumus: 'Webinar dianggap terisi bila punya minimal satu peserta. Capaian = webinar terisi ÷ seluruh webinar × 100%.',
                hasil: NUM(terisi) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? NT : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? NT : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
    }

    function analisisInovasi(a) {
        const d = a.data || {};
        const target = Number(d.target) || 0;
        const capaian = Number(d.capaian) || 0;
        const skor = skorOf(capaian, target);
        const c = tone(skor);
        const kurang = Math.max(0, target - capaian);

        const langkah = [
            { ok: !!d.ada_nilai, judul: 'Nilai capaian diinput', ket: d.ada_nilai ? 'Nilai ' + NUM(capaian) + ' sudah tersimpan.' : 'Belum ada nilai yang diinput.' },
            { ok: !!d.ada_dokumen, judul: 'Dokumen bukti diunggah', ket: d.ada_dokumen ? d.nama_dokumen : 'Belum ada dokumen pendukung.' },
            { ok: !!d.tercapai, judul: 'Target tahun ' + d.tahun + ' tercapai', ket: d.tercapai ? 'Capaian sudah memenuhi target ' + NUM(target) + '.' : 'Masih kurang ' + NUM(kurang) + ' dari target ' + NUM(target) + '.' }
        ];

        const kolom = langkah.map((l, i) => {
            const w = tone(l.ok ? 100 : 0);
            return `<div class="col-lg-4"><div class="h-100 bg-white border rounded-4 p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 fs-3" style="width:64px;height:64px;border:4px solid ${w.solid};color:${w.text};"><i class="fa-solid ${l.ok ? 'fa-check' : 'fa-minus'}"></i></span>
                    <div class="fs-5 fw-bold">${i + 1}. ${esc(l.judul)}</div>
                </div>
                <div class="fs-6">${esc(l.ket)}</div>
            </div></div>`;
        }).join('');

        const catatan = 'Target ini diisi secara manual, jadi angka capaian berasal dari nilai yang diinput, bukan dihitung otomatis dari data lain. Dokumen pendukung adalah bukti dari nilai yang diinput.' + (d.ada_nilai && !d.ada_dokumen ? ' Nilai sudah terisi tetapi dokumen belum ada, sebaiknya dilengkapi.' : '');

        return `<div class="mt-4"><div class="bg-white border rounded-4 p-4 p-lg-5" style="border-top:8px solid ${c.solid}!important;">
            <div class="d-flex align-items-center gap-4 flex-wrap mb-4">
                ${hurufGrade(c, 104)}
                <div class="flex-grow-1">
                    <div class="fs-5 fw-semibold text-muted">Inovasi Pelayanan Tahun ${esc(d.tahun)}</div>
                    <div class="display-4 fw-bold" style="color:${c.text};">${NUM(capaian)} <span class="fs-3 text-muted">dari ${NUM(target)}</span></div>
                </div>
            </div>
            ${bar(skor, c, 20)}
            <div class="row g-4 mt-1">${kolom}</div>
            <div class="fs-6 text-muted mt-4">${esc(catatan)}</div>
        </div></div>`;
    }

    function analisisPersiapanKelas(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const totalKelas = Number(d.total_kelas) || 0;
        const tuntas = Number(d.tuntas) || 0;
        const totalChecklist = Number(d.total_checklist) || 0;
        const belumTuntas = Math.max(0, totalKelas - tuntas);
        const progress = totalKelas > 0 ? (tuntas / totalKelas) * 100 : 0;
        const HITAM = { grade: '-', solid: '#111827', soft: '#f1f5f9', text: '#111827' };
        const tn = (score) => (score <= 30 ? tone(score) : HITAM);
        const c = tn(skorOf(progress, target));
        const tercapai = progress >= target;
        const kurangKelas = tercapai ? 0 : Math.max(0, Math.ceil((target / 100) * totalKelas - tuntas));
        const perBulan = d.per_bulan || [];
        const tanpa = perBulan.reduce((s, b) => s + (Number(b.tanpa) || 0), 0);
        const rataBulan = perBulan.length ? tuntas / perBulan.length : 0;
        const uid = 'pk' + Math.random().toString(36).slice(2, 8);

        const LABEL = {
            materi: 'Materi', kelas: 'Kelas', cb: 'CB (Coffee Break)', maksi: 'Maksi (Makan Siang)', keperluan_kelas: 'Keperluan Kelas',
            tanggal_keperluan: 'Tanggal keperluan', materi_module: 'Materi - Module', materi_elearning: 'Materi - E-learning',
            cb_instruktur: 'CB - Instruktur', cb_peserta: 'CB - Peserta', maksi_instruktur: 'Maksi - Instruktur', maksi_peserta: 'Maksi - Peserta',
            kelas_ac: 'Kelas - AC', kelas_jam: 'Kelas - Jam', kelas_buku: 'Kelas - Buku', kelas_pulpen: 'Kelas - Pulpen',
            kelas_permen: 'Kelas - Permen', kelas_camilan: 'Kelas - Camilan', kelas_minuman: 'Kelas - Minuman',
            kelas_lampu: 'Kelas - Lampu', kelas_kondisi_kebersihan: 'Kelas - Kondisi Kebersihan'
        };
        const pctOf = (x) => (totalChecklist > 0 ? (x / totalChecklist) * 100 : 0);

        const tab = (id, label, aktif) => `<li class="nav-item flex-fill"><button class="nav-link w-100 fs-5 fw-semibold ${aktif ? 'active' : ''}" data-bs-toggle="pill" data-bs-target="#${uid}-${id}" type="button">${label}</button></li>`;

        const ringkasan = `
            <div class="fs-6 mb-3">${tuntas} dari ${totalKelas} kelas aktif sudah tuntas. Target ${target}% ${tercapai ? 'sudah tercapai.' : 'belum tercapai, perlu ' + kurangKelas + ' kelas lagi.'}</div>
            <div class="row g-3">
                ${kotakStat('Seluruh Kelas Aktif', totalKelas, 'Tahun ' + tahun, HITAM, 'col-6 col-lg-4')}
                ${kotakStat('Belum Tuntas', belumTuntas, 'Persiapan belum lengkap', belumTuntas > 0 ? tone(0) : HITAM, 'col-6 col-lg-4')}
                ${kotakStat('Belum Ada Checklist', tanpa, 'Kelas tanpa checklist', HITAM, 'col-6 col-lg-4')}
                ${kotakStat('Checklist Terdata', totalChecklist, 'Seluruh checklist tahun ' + tahun, HITAM, 'col-6 col-lg-4')}
                ${kotakStat('Rata-rata per Bulan', rataBulan.toFixed(1), 'Kelas tuntas per bulan berjalan', HITAM, 'col-6 col-lg-4')}
                ${kotakStat('Sisa Menuju Target', kurangKelas, tercapai ? 'Target sudah terpenuhi' : 'Kelas lagi yang harus tuntas', tercapai ? HITAM : tone(0), 'col-6 col-lg-4')}
            </div>
            <ul class="fs-6 text-muted ps-3 mt-4 mb-0">
                <li class="mb-1">Kelas dihitung dari seluruh kelas dengan status aktif pada tahun ${tahun} (berdasarkan tanggal mulai kelas).</li>
                <li class="mb-1">Sebuah kelas dianggap tuntas bila tanggal keperluan terisi dan seluruh komponen utama serta sub komponen persiapan sudah ditandai selesai.</li>
                <li>Persentase tuntas = kelas tuntas dibagi seluruh kelas aktif, dikali 100%.</li>
            </ul>`;

        const utama = (d.utama || []).map(r => {
            const p = pctOf(Number(r.ok) || 0);
            const w = tn(p);
            const wBar = tone(p);
            return `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="fw-semibold">${esc(LABEL[r.key] || r.key)}</span><span style="color:${w.text};" class="fw-bold">${p.toFixed(1)}%</span></div>${bar(p, wBar, 14)}</div>`;
        }).join('');

        const sub = (d.sub || []).map(r => {
            const p = pctOf(Number(r.ok) || 0);
            const w = tn(p);
            return `<div class="col-6 col-lg-4"><div class="h-100 bg-white border rounded-4 p-3"><div class="fs-6 text-muted">${esc(LABEL[r.key] || r.key)}</div><div class="fs-4 fw-bold" style="color:${w.text};">${p.toFixed(1)}%</div></div></div>`;
        }).join('');

        const komponen = `<div class="row g-4"><div class="col-lg-5">${judulBagian('Komponen Utama', 'Dihitung dari seluruh checklist tahun ini.')}${utama}</div><div class="col-lg-7">${judulBagian('Sub Komponen', 'Rincian isi persiapan kelas, dari materi sampai kebersihan ruangan.')}<div class="row g-3">${sub}</div></div></div>`;

        const maxK = Math.max(1, ...perBulan.map(b => Number(b.total) || 0));
        const bulan = perBulan.map(b => {
            const t = Number(b.total) || 0;
            const k = Number(b.tuntas) || 0;
            const idx = parseInt(String(b.bulan).split('-')[1], 10) - 1;
            const p = t > 0 ? (k / t) * 100 : 0;
            const w = tn(skorOf(p, target));
            const wBar = tone(skorOf(p, target));
            return [BULAN[idx] || b.bulan, t, k, t - k, Number(b.tanpa) || 0, { h: `<div style="min-width:180px;">${bar((t / maxK) * 100, NT, 14)}<div style="margin-top:-14px;height:14px;width:${(k / maxK) * 100}%;background:${wBar.solid};border-radius:10px;"></div></div>` }, { h: `<b style="color:${w.text};">${p.toFixed(1)}%</b>` }];
        });
        const perBulanHtml = judulBagian('Persiapan Tiap Bulan', 'Bulan dihitung dari tanggal mulai kelas. Batang penuh = jumlah kelas, bagian berwarna = yang tuntas.') + tabelBesar(['Bulan', 'Kelas', 'Tuntas', 'Belum', 'Tanpa Checklist', 'Perbandingan', '% Tuntas'], bulan, [1, 2, 3, 4, 6], 520);

        const belum = (d.belum_list || []).map(r => {
            const w = r.tanpa_checklist ? HITAM : tone(0);
            const chips = r.tanpa_checklist
                ? chip('Checklist belum dibuat', w)
                : (r.kurang || []).map(x => `<span class="d-inline-block me-2 mb-2">${chip(LABEL[x] || x, NT)}</span>`).join('');
            return `<details class="bg-white border rounded-3 p-3 mb-2"><summary class="d-flex justify-content-between align-items-center fs-5" style="cursor:pointer;"><span><i class="fa-regular fa-calendar me-2"></i>${TGLF(r.tanggal)}</span>${chip(r.tanpa_checklist ? 'Tanpa checklist' : (r.kurang || []).length + ' komponen kurang', w)}</summary><div class="pt-3">${chips}</div></details>`;
        }).join('');
        const totalBelum = Number(d.total_belum_list) || 0;
        const belumHtml = judulBagian('Kelas yang Persiapannya Belum Tuntas', totalBelum > 50 ? 'Menampilkan 50 dari ' + totalBelum + ' kelas, diurutkan dari tanggal mulai paling awal.' : 'Seluruh kelas yang belum tuntas (' + totalBelum + '), diurutkan dari tanggal mulai paling awal.') + `<div style="max-height:520px;overflow:auto;">${belum || '<div class="fs-6 text-muted">Semua kelas sudah tuntas.</div>'}</div>`;

        return `<div class="mt-4" id="${uid}-wrap"><style>
                #${uid}-wrap .fw-bold, #${uid}-wrap .fs-4, #${uid}-wrap .fs-2 { color: #111827; }
                #${uid}-nav { gap: .5rem; }
                #${uid}-nav .nav-link { color: #111827; background: #fff; border: 2px solid ${NT.solid}; border-radius: 14px; padding: .9rem 1rem; box-shadow: none; }
                #${uid}-nav .nav-link:focus { box-shadow: none; outline: none; }
                #${uid}-nav .nav-link:hover { background: #f1f5f9; border-color: #94a3b8; color: #111827; }
                #${uid}-nav .nav-link:active, #${uid}-nav .nav-link.active { background: #e5e7eb; border-color: #9ca3af; color: #111827; }
            </style>
            <div class="bg-white border rounded-4 p-4 p-lg-5">
                <ul id="${uid}-nav" class="nav nav-pills mb-4" role="tablist">${tab('a', 'Ringkasan', true)}${tab('b', 'Komponen', false)}${tab('c', 'Per Bulan', false)}${tab('d', 'Belum Tuntas', false)}</ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="${uid}-a">${ringkasan}</div>
                    <div class="tab-pane fade" id="${uid}-b">${komponen}</div>
                    <div class="tab-pane fade" id="${uid}-c">${perBulanHtml}</div>
                    <div class="tab-pane fade" id="${uid}-d">${belumHtml}</div>
                </div>
            </div></div>`;
    }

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
            bersih_db: ['Total bersih: hitung ulang dari database', 'rp'],
            bersih_bulan: ['Total bersih: jumlah tabel per bulan', 'rp'],
            bersih_sales: ['Total bersih: jumlah tabel per sales', 'rp'],
            kotor_db: ['Penjualan kotor: hitung ulang dari database', 'rp'],
            jumlah_db: ['Jumlah data valid: hitung ulang dari database', 'num'],
            jumlah_bulan: ['Jumlah data valid: jumlah tabel per bulan', 'num'],
            jumlah_sales: ['Jumlah data valid: jumlah tabel per sales', 'num'],
            kpi_dibulatkan: ['Angka KPI (dibulatkan) dibanding total database', 'rp']
        };
        const LBLC = {
            bersih_nol: ['Data valid dengan bersih 0', 'Penjualan kotor ada, tetapi bagian Perhitungan belum diisi.', 'masalah', 'rp'],
            bersih_negatif: ['Bersih bernilai negatif', 'Mengurangi total revenue. Periksa input biayanya.', 'masalah'],
            bersih_lebih_kotor: ['Bersih lebih besar dari kotor', 'Tidak wajar, bersih seharusnya tidak melebihi kotor.', 'masalah'],
            bersih_lebih_formula: ['Bersih lebih besar dari kotor dikurangi biaya', 'Kemungkinan perhitungan belum diperbarui setelah biaya diisi.', 'info'],
            kotor_nol: ['Harga net atau pax masih 0', 'Data tidak punya nilai penjualan kotor.', 'masalah'],
            tanpa_sales: ['Data tanpa sales', 'Tidak bisa dilacak ke sales.', 'masalah'],
            tanpa_materi: ['Data tanpa materi', 'Materi tidak ditemukan di master materi.', 'info'],
            tanpa_perusahaan: ['Data tanpa perusahaan', 'Perusahaan tidak ditemukan di master perusahaan.', 'info'],
            belum_valid: ['Data belum divalidasi', 'Tidak ikut dihitung sampai statusnya valid.', 'info', 'rp'],
            tanpa_tanggal: ['Data tanpa tanggal mulai', 'Tidak masuk tahun mana pun, sehingga tidak pernah terhitung.', 'masalah']
        };

        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const persenDari = (n) => (bersih > 0 ? PCF((n / bersih) * 100) : '-');
        const bagianTop = (list) => persenDari(list.reduce((s, x) => s + (Number(x.bersih) || 0), 0));
        const ya = { h: chip('Ya', tone(100)) };
        const tidak = { h: chip('Tidak', NT) };

        let kum = 0;
        let terbaik = null;
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)] || { transaksi: 0, kotor: 0, bersih: 0 };
            const b = Number(v.bersih) || 0;
            kum += b;
            if (v.transaksi && (!terbaik || b > terbaik.nilai)) terbaik = { nama: nm, nilai: b };
            return [nm, NUM(v.transaksi), RPF(v.kotor), RPF(b), RPF(kum), target > 0 ? PCF((kum / target) * 100) : '-'];
        });

        const barisSales = perSales.map(s => [s.nama, NUM(s.transaksi), RPF(s.kotor), RPF(s.bersih), s.kotor > 0 ? PCF((s.bersih / s.kotor) * 100) : '-', persenDari(s.bersih)]);
        const barisKlien = perKlien.map(k => [k.nama, NUM(k.transaksi), RPF(k.bersih), persenDari(k.bersih)]);
        const barisMateri = perMateri.map(k => [k.nama, NUM(k.transaksi), RPF(k.bersih), persenDari(k.bersih)]);
        const barisData = rows.map(r => [TGLF(r.tanggal), r.sales, r.perusahaan || '-', r.materi || '-', NUM(r.pax), RPF(r.harga), RPF(r.kotor), RPF(r.bersih)]);
        const barisAnomali = anomali.map(r => [TGLF(r.tanggal), r.sales, r.perusahaan || '-', RPF(r.kotor), RPF(r.bersih), (r.alasan || []).map(k => (LBLC[k] || [k])[0]).join(', ')]);

        const barisSumber = [
            ['Seluruh data di menu Validasi Penjualan Sales', NUM(sb.total_semua), '-'],
            ['Tanggal mulai di tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['Tanggal mulai di tahun lain', NUM(sb.tahun_lain), tidak],
            ['Tanpa tanggal mulai', NUM(sb.tanpa_tanggal), tidak],
            ['Status valid', NUM(sb.valid), ya],
            ['Belum valid atau kosong (bersih tercatat ' + RPF(bv.bersih) + ')', NUM(bv.jumlah), tidak]
        ].concat((bv.status || []).map(s => ['Status ' + (s.status || 'kosong'), NUM(s.jumlah), tidak]));

        const warnaMasalah = totalAnomali > 0 ? tone(0) : tone(100);
        const views = [
            {
                id: 'bulan', label: 'Per Bulan', nilai: terbaik ? terbaik.nama : '-', sub: terbaik ? 'Tertinggi · ' + RPF(terbaik.nilai) : 'Belum ada data', warna: c,
                judul: 'Revenue Tiap Bulan', kolom: ['Bulan', 'Data', 'Kotor', 'Bersih', 'Kumulatif', '% Kumulatif'], kanan: [1, 2, 3, 4, 5], baris: barisBulan,
                ket: ['Menampilkan revenue kotor dan bersih tiap bulan, lalu totalnya yang terus bertambah.', 'Melihat bulan yang kuat atau lemah dan seberapa dekat target sudah terkejar.', 'Total bersih seluruh bulan adalah angka KPI. Bulan tanpa data menahan capaian.']
            },
            {
                id: 'sales', label: 'Per Sales', nilai: NUM(perSales.length) + ' sales', sub: perSales[0] ? 'Terbesar: ' + perSales[0].nama : 'Belum ada data', warna: c,
                judul: 'Kontribusi Tiap Sales', kolom: ['Sales', 'Data', 'Kotor', 'Bersih', 'Margin', 'Kontribusi'], kanan: [1, 2, 3, 4, 5], baris: barisSales,
                ket: ['Memecah revenue bersih menurut sales pemegang kelas.', 'Melihat penyumbang terbesar dan membandingkan margin antar sales.', 'Data tanpa sales tetap dihitung di KPI, tetapi tidak bisa dilacak ke sales mana pun.']
            },
            {
                id: 'klien', label: 'Per Klien', nilai: bagianTop(perKlien), sub: '10 klien terbesar dari revenue', warna: c,
                judul: '10 Klien Terbesar', kolom: ['Perusahaan', 'Data', 'Bersih', 'Kontribusi'], kanan: [1, 2, 3], baris: barisKlien,
                ket: ['Menampilkan 10 perusahaan dengan revenue bersih terbesar.', 'Melihat seberapa bergantung revenue pada klien tertentu.', 'Jika satu klien terlalu besar, kehilangan klien itu menurunkan KPI dengan tajam.']
            },
            {
                id: 'materi', label: 'Per Materi', nilai: bagianTop(perMateri), sub: '10 materi terbesar dari revenue', warna: c,
                judul: '10 Materi Terbesar', kolom: ['Materi', 'Data', 'Bersih', 'Kontribusi'], kanan: [1, 2, 3], baris: barisMateri,
                ket: ['Menampilkan 10 materi pelatihan dengan revenue bersih terbesar.', 'Melihat materi yang paling laku dan paling menghasilkan.', 'Tidak mengubah angka KPI, hanya membantu menentukan materi yang perlu didorong.']
            },
            {
                id: 'data', label: 'Data Pembentuk', nilai: NUM(rows.length), sub: jml > rows.length ? 'Bersih terbesar dari ' + NUM(jml) + ' data' : 'Seluruh data valid', warna: c,
                judul: 'Data Pembentuk Angka', kolom: ['Tanggal', 'Sales', 'Perusahaan', 'Materi', 'Pax', 'Harga Net', 'Kotor', 'Bersih'], kanan: [4, 5, 6, 7], baris: barisData,
                ket: ['Menampilkan data valid dengan revenue bersih terbesar, maksimal 100 baris.', 'Menelusuri angka KPI sampai ke transaksi asalnya.', 'Nilai bersih setiap data valid dijumlahkan menjadi revenue KPI.']
            },
            {
                id: 'anomali', label: 'Data Bermasalah', nilai: NUM(totalAnomali), sub: totalAnomali > anomali.length ? 'Menampilkan ' + anomali.length + ' teratas' : 'Seluruh data bermasalah', warna: warnaMasalah,
                judul: 'Data Bermasalah', kolom: ['Tanggal', 'Sales', 'Perusahaan', 'Kotor', 'Bersih', 'Masalah'], kanan: [3, 4], baris: barisAnomali,
                ket: ['Menampilkan data valid yang nilainya janggal atau datanya belum lengkap.', 'Menemukan data yang perlu diperbaiki di menu Validasi Penjualan Sales.', 'Bersih 0 atau negatif menurunkan revenue, sedangkan data tanpa sales atau tanggal membuat angka sulit dilacak.']
            },
            viewMetode(c, {
                sumber: 'Menu Validasi Penjualan Sales.',
                periode: 'Tanggal mulai kelas di tahun ' + tahun + ' (1 Januari - 31 Desember).',
                masuk: 'Data berstatus valid: ' + NUM(sb.valid) + ' dari ' + NUM(sb.total_tahun) + ' data tahun ' + tahun + '.',
                keluar: NUM(bv.jumlah) + ' data belum valid atau kosong, ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal mulai, ' + NUM(sb.tahun_lain) + ' di tahun lain.',
                kelompok: 'Dijumlahkan per bulan, sales, klien, dan materi (lihat tab masing-masing).',
                rumus: 'Revenue = jumlah "Total Penjualan Sales (Bersih)" dari seluruh data valid.',
                hasil: RPF(bersih) + ' dari ' + NUM(jml) + ' data valid' + (target > 0 ? ' = ' + PCF(persen) + ' dari target ' + RPF(target) : '')
            }),
            {
                id: 'sumber', label: 'Sumber Data', nilai: NUM(sb.valid), sub: 'valid dari ' + NUM(sb.total_tahun) + ' data tahun ' + tahun, warna: NT,
                judul: 'Sumber Data', kolom: ['Tahap', 'Jumlah Data', 'Dipakai KPI'], kanan: [1], baris: barisSumber, ket: KET_SUMBER
            },
            {
                id: 'kontrol', label: 'Hitung Ulang', nilai: kontrol.salah === 0 ? 'Cocok' : kontrol.salah + ' selisih', sub: kontrol.baris.length + ' pemeriksaan', warna: kontrol.salah === 0 ? tone(100) : tone(0),
                judul: 'Hitung Ulang Angka KPI', kolom: ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], kanan: [1, 2, 3], baris: kontrol.baris, ket: KET_KONTROL
            },
            {
                id: 'cek', label: 'Kualitas Data', nilai: cek.masalah === 0 ? 'Aman' : cek.masalah + ' perlu dicek', sub: cek.baris.length + ' pemeriksaan', warna: cek.masalah === 0 ? tone(100) : tone(0),
                judul: 'Kualitas Data', kolom: ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], kanan: [1, 2], baris: cek.baris, ket: KET_CEK
            }
        ];

        const orang = p ? ' Kontribusi ' + p.nama + ': ' + (p.ada ? RPF(p.bersih) + ' dari ' + NUM(p.transaksi) + ' data (' + (bersih > 0 ? PCF((p.bersih / bersih) * 100) : '0%') + ' dari revenue perusahaan).' : 'belum ada data valid.') : '';
        const header = headerAnalisis(
            c,
            'Revenue Perusahaan ' + tahun,
            esc(RPF(bersih)),
            (target > 0 ? PCF(persen) + ' dari target ' + RPF(target) : 'Target belum diisi') + ' · dari ' + NUM(jml) + ' data valid',
            persen,
            'Revenue = jumlah Total Penjualan Sales (Bersih) dari data berstatus valid.' + orang,
            statusAudit(kontrol.salah, cek.masalah)
        );
        return susunAnalisis(header, views);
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
        const p = d.person;
        const perBulan = d.per_bulan || {};
        const perSales = d.per_sales || [];
        const melewatiList = d.melewati_list || [];
        const kosongList = d.kosong_list || [];
        const dist = d.distribusi || {};
        const KOMP = { total_pa: 'Total PA', oleh_oleh: 'Oleh-oleh', entertainment: 'Entertainment', cashback: 'Cashback', uang_saku: 'Uang saku', akomodasi: 'Akomodasi', transportasi: 'Transportasi' };
        const DIST = { kosong: 'Biaya kosong', '0_5': '0% - 5%', '5_10': '5% - 10%', '10_15': '10% - 15%', '15_20': '15% - 20%', lebih_20: 'Di atas 20%', kotor_nol: 'Kotor 0' };

        const LBLK = {
            lolos_db: ['Data berhasil: hitung ulang dengan query database', 'num'],
            total_db: ['Jumlah data valid: hitung ulang dengan query database', 'num'],
            lolos_status: ['Data berhasil: kosong + dalam batas', 'num'],
            lolos_bulan: ['Data berhasil: jumlah tabel per bulan', 'num'],
            lolos_sales: ['Data berhasil: jumlah tabel per sales', 'num'],
            total_bulan: ['Jumlah data: jumlah tabel per bulan', 'num'],
            total_sales: ['Jumlah data: jumlah tabel per sales', 'num'],
            total_status: ['Jumlah data: jumlah semua status', 'num']
        };
        const LBLC = {
            lolos_kosong: ['Berhasil karena biaya kosong', 'Dihitung berhasil karena belum ada biaya tercatat. Jika biaya belum diinput, capaian terlihat lebih tinggi.', 'masalah'],
            kotor_nol: ['Harga net atau pax 0 dengan biaya ada', 'Rasio tidak bisa dihitung sehingga dihitung gagal.', 'masalah'],
            tanpa_sales: ['Data tanpa sales', 'Kelas terkait tidak punya kode sales.', 'masalah'],
            belum_valid: ['Data belum divalidasi', 'Tidak ikut dihitung sampai statusnya valid.', 'info'],
            tanpa_tanggal: ['Data tanpa tanggal mulai', 'Tidak masuk tahun mana pun.', 'masalah']
        };

        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const pr = (x) => (total > 0 ? PCF((x / total) * 100) : '-');
        const ya = { h: chip('Ya', tone(100)) };
        const tidak = { h: chip('Tidak', NT) };

        let terendah = null;
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) return [nm, '-', '-', '-', '-'];
            const pp = (v.lolos / v.total) * 100;
            const w = tone(skorOf(pp, target));
            if (!terendah || pp < terendah.pp) terendah = { nama: nm, pp };
            return [nm, NUM(v.total), NUM(v.lolos), NUM(v.total - v.lolos), { h: `<b style="color:${w.text};">${PCF(pp)}</b>` }];
        });

        const barisSebaran = [
            ['Status', 'Berhasil: biaya kosong', NUM(st.lolos_kosong), pr(Number(st.lolos_kosong) || 0)],
            ['Status', 'Berhasil: rasio ≤ ' + batas + '%', NUM(st.lolos_batas), pr(Number(st.lolos_batas) || 0)],
            ['Status', 'Gagal: rasio > ' + batas + '%', NUM(st.lewat), pr(Number(st.lewat) || 0)],
            ['Status', 'Gagal: harga net atau pax 0', NUM(st.kotor_nol), pr(Number(st.kotor_nol) || 0)]
        ].concat(Object.keys(DIST).map(k => ['Rasio biaya', DIST[k], NUM(dist[k]), pr(Number(dist[k]) || 0)]));

        const kompList = Object.keys(d.komponen || {}).map(k => ({ k, v: Number(d.komponen[k]) || 0 })).sort((x, y) => y.v - x.v);
        const barisKomp = kompList.map(x => [KOMP[x.k] || x.k, RPF(x.v), biaya > 0 ? PCF((x.v / biaya) * 100) : '-', kotor > 0 ? PCF((x.v / kotor) * 100) : '-']);

        const barisSales = perSales.map(s => [s.nama, NUM(s.transaksi), NUM(s.lolos), NUM(s.kosong), s.transaksi > 0 ? PCF((s.lolos / s.transaksi) * 100) : '-', RPF(s.kotor), RPF(s.biaya), s.kotor > 0 ? PCF((s.biaya / s.kotor) * 100) : '-']);
        const barisGagal = melewatiList.map(t => [TGLF(t.tanggal), t.perusahaan || '-', t.sales, RPF(t.kotor), RPF(t.biaya), t.kotor > 0 ? PCF(t.persen) : '-', t.penyebab ? (KOMP[t.penyebab] || t.penyebab) + ' (' + RPF(t.penyebab_nilai) + ')' : 'Harga net atau pax kosong']);
        const barisKosong = kosongList.map(t => [TGLF(t.tanggal), t.perusahaan || '-', t.sales, RPF(t.kotor)]);

        const barisSumber = [
            ['Seluruh data di menu Validasi Penjualan Sales', NUM(sb.total_semua), '-'],
            ['Tanggal mulai di tahun ' + tahun, NUM(sb.total_tahun), '-'],
            ['Tanggal mulai di tahun lain', NUM(sb.tahun_lain), tidak],
            ['Tanpa tanggal mulai', NUM(sb.tanpa_tanggal), tidak],
            ['Belum valid atau kosong', NUM(sb.belum_valid), tidak],
            ['Status valid', NUM(sb.valid), ya]
        ];

        const kosongN = Number(st.lolos_kosong) || 0;
        const views = [
            {
                id: 'bulan', label: 'Per Bulan', nilai: terendah ? terendah.nama : '-', sub: terendah ? 'Capaian terendah · ' + PCF(terendah.pp) : 'Belum ada data', warna: c,
                judul: 'Capaian Tiap Bulan', kolom: ['Bulan', 'Data', 'Berhasil', 'Gagal', 'Capaian'], kanan: [1, 2, 3, 4], baris: barisBulan,
                ket: ['Menampilkan jumlah data, yang berhasil, dan yang gagal tiap bulan.', 'Melihat bulan ketika biaya akuisisi mulai membengkak.', 'Capaian KPI adalah data berhasil dibagi seluruh data. Bulan dengan banyak gagal menurunkannya.']
            },
            {
                id: 'sebaran', label: 'Sebaran Data', nilai: NUM(melewati) + ' gagal', sub: 'dari ' + NUM(total) + ' data valid', warna: melewati > 0 ? tone(0) : tone(100),
                judul: 'Sebaran Status dan Rasio Biaya', kolom: ['Kelompok', 'Kategori', 'Data', 'Persentase'], kanan: [2, 3], baris: barisSebaran,
                ket: ['Mengelompokkan data menurut status berhasil atau gagal dan besar rasio biayanya.', 'Melihat apakah kegagalan tersebar atau menumpuk di rasio tertentu.', 'Data dengan rasio di atas ' + batas + '% dihitung gagal dan menurunkan capaian.']
            },
            {
                id: 'komponen', label: 'Komposisi Biaya', nilai: RPF(biaya), sub: 'Rasio ' + PCF(rasio) + ' dari penjualan kotor', warna: c,
                judul: 'Komposisi Biaya', kolom: ['Komponen', 'Total', '% dari Biaya', '% dari Kotor'], kanan: [1, 2, 3], baris: barisKomp,
                ket: ['Menjumlahkan biaya menurut jenisnya: PA, oleh-oleh, entertainment, dan lainnya.', 'Mengetahui jenis biaya yang paling banyak menyedot penjualan.', 'Komponen terbesar paling efektif ditekan untuk memperbaiki rasio.']
            },
            {
                id: 'sales', label: 'Per Sales', nilai: NUM(perSales.length) + ' sales', sub: perSales[0] ? 'Rasio tertinggi: ' + perSales[0].nama : 'Belum ada data', warna: c,
                judul: 'Perbandingan Antar Sales', kolom: ['Sales', 'Data', 'Berhasil', 'Biaya Kosong', 'Capaian', 'Kotor', 'Biaya', 'Rasio'], kanan: [1, 2, 3, 4, 5, 6, 7], baris: barisSales,
                ket: ['Membandingkan rasio biaya terhadap penjualan kotor tiap sales, dari yang tertinggi.', 'Menentukan sales yang perlu ditinjau lebih dulu.', 'Tidak mengubah angka KPI, hanya menunjukkan asal biaya yang tinggi.']
            },
            {
                id: 'gagal', label: 'Data Gagal', nilai: NUM(melewati), sub: melewati > melewatiList.length ? 'Menampilkan ' + melewatiList.length + ' teratas' : 'Seluruh data gagal', warna: melewati > 0 ? tone(0) : tone(100),
                judul: 'Data yang Gagal', kolom: ['Tanggal', 'Perusahaan', 'Sales', 'Kotor', 'Biaya', 'Rasio', 'Penyebab Terbesar'], kanan: [3, 4, 5], baris: barisGagal,
                ket: ['Menampilkan data dengan rasio biaya tertinggi, 20 teratas.', 'Menemukan transaksi yang menurunkan capaian beserta biaya penyebab terbesarnya.', 'Setiap data di sini dihitung gagal. Menekan biayanya akan menaikkan capaian.']
            },
            viewMetode(c, {
                sumber: 'Menu Validasi Penjualan Sales (data penjualan beserta komponen biayanya).',
                periode: 'Tanggal mulai kelas di tahun ' + tahun + '.',
                masuk: 'Data berstatus valid: ' + NUM(sb.valid) + ' dari ' + NUM(sb.total_tahun) + ' data tahun ' + tahun + '. Data yang biayanya masih kosong dihitung berhasil (' + NUM(st.lolos_kosong) + ' data).',
                keluar: NUM(sb.belum_valid) + ' data belum valid atau kosong, ' + NUM(sb.tanpa_tanggal) + ' tanpa tanggal mulai, ' + NUM(sb.tahun_lain) + ' di tahun lain.',
                kelompok: 'Per bulan dan per sales.',
                rumus: 'Total biaya = PA + oleh-oleh + entertainment + cashback + uang saku + akomodasi + transport. Data berhasil bila total biaya tidak lebih dari ' + batas + '% penjualan kotor (harga net × pax). Capaian = data berhasil ÷ seluruh data valid × 100%.',
                hasil: NUM(berhasil) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            {
                id: 'kosong', label: 'Biaya Kosong', nilai: NUM(kosongN), sub: kosongN > kosongList.length ? 'Menampilkan ' + kosongList.length + ' terbesar' : 'Berhasil tanpa biaya tercatat', warna: kosongN > 0 ? tone(65) : tone(100),
                judul: 'Berhasil karena Biaya Kosong', kolom: ['Tanggal', 'Perusahaan', 'Sales', 'Kotor'], kanan: [3], baris: barisKosong,
                ket: ['Menampilkan data yang berhasil hanya karena biaya belum tercatat, 20 terbesar.', 'Memeriksa apakah biayanya memang nol atau belum diinput.', 'Jika biaya sebenarnya ada tetapi belum diinput, capaian terlihat lebih tinggi dari kenyataan.']
            },
            {
                id: 'sumber', label: 'Sumber Data', nilai: NUM(sb.valid), sub: 'valid dari ' + NUM(sb.total_tahun) + ' data tahun ' + tahun, warna: NT,
                judul: 'Sumber Data', kolom: ['Tahap', 'Jumlah Data', 'Dipakai KPI'], kanan: [1], baris: barisSumber, ket: KET_SUMBER
            },
            {
                id: 'kontrol', label: 'Hitung Ulang', nilai: kontrol.salah === 0 ? 'Cocok' : kontrol.salah + ' selisih', sub: kontrol.baris.length + ' pemeriksaan', warna: kontrol.salah === 0 ? tone(100) : tone(0),
                judul: 'Hitung Ulang Angka KPI', kolom: ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], kanan: [1, 2, 3], baris: kontrol.baris, ket: KET_KONTROL
            },
            {
                id: 'cek', label: 'Kualitas Data', nilai: cek.masalah === 0 ? 'Aman' : cek.masalah + ' perlu dicek', sub: cek.baris.length + ' pemeriksaan', warna: cek.masalah === 0 ? tone(100) : tone(0),
                judul: 'Kualitas Data', kolom: ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], kanan: [1, 2], baris: cek.baris, ket: KET_CEK
            }
        ];

        const orang = p ? ' Bagian ' + p.nama + ': ' + (p.ada ? NUM(p.lolos) + ' dari ' + NUM(p.transaksi) + ' data berhasil.' : 'belum ada data valid.') : '';
        const header = headerAnalisis(
            c,
            'Biaya Akuisisi ' + tahun,
            esc(PCF(progress)),
            NUM(berhasil) + ' dari ' + NUM(total) + ' data berhasil · target ' + PCF(target),
            skorOf(progress, target),
            'Data berhasil bila biaya tidak lebih dari ' + batas + '% penjualan kotor, atau belum ada biaya tercatat.' + orang,
            statusAudit(kontrol.salah, cek.masalah)
        );
        return susunAnalisis(header, views);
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
            hari_kerja: ['Hari kerja: jumlah tabel per bulan', 'num'],
            kemungkinan: ['Total kemungkinan: jumlah tabel per bulan', 'num'],
            kemungkinan_kali: ['Total kemungkinan: hari kerja × jumlah sales', 'num'],
            aktif_sales: ['Sales-hari aktif: jumlah tabel per sales', 'num'],
            aktif_bulan: ['Sales-hari aktif: jumlah tabel per bulan', 'num'],
            aktif_harian: ['Sales-hari aktif: jumlah hitungan harian', 'num'],
            persen: ['Persentase: aktif ÷ kemungkinan × 100%', 'pc']
        };
        const LBLC = {
            sales_tanpa_aktivitas: ['Sales tanpa aktivitas sepanjang periode', 'Terdaftar aktif tetapi tidak punya satu pun aktivitas.', 'masalah'],
            aktivitas_luar_sales: ['Aktivitas dari kode yang bukan sales aktif', 'Tidak dihitung karena kodenya bukan sales aktif.', 'info'],
            aktivitas_tanpa_sales: ['Aktivitas tanpa kode sales', 'Tidak bisa dihubungkan ke sales mana pun.', 'masalah'],
            aktivitas_akhir_pekan: ['Aktivitas di akhir pekan', 'Tidak dihitung karena KPI hanya menghitung hari kerja.', 'info'],
            aktivitas_ganda: ['Aktivitas ganda di hari yang sama', 'Beberapa aktivitas dalam sehari hanya dihitung satu hari aktif.', 'info']
        };

        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC, { sales_tanpa_aktivitas: tanpa.join(', ') });

        const barisSales = perSales.map(s => {
            const pp = hariKerja > 0 ? (s.hari_aktif / hariKerja) * 100 : 0;
            const w = tone(skorOf(pp, 100));
            return [s.nama, NUM(s.hari_aktif), NUM(hariKerja), { h: `<b style="color:${w.text};">${PCF(pp)}</b>` }, NUM(s.aktivitas), NUM(s.aktivitas_total)];
        });

        let bulanTerendah = null;
        const barisBulan = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v) return [nm, '-', '-', '-', '-'];
            const pp = v.kemungkinan > 0 ? (v.aktif / v.kemungkinan) * 100 : 0;
            if (!bulanTerendah || pp < bulanTerendah.pp) bulanTerendah = { nama: nm, pp };
            return [nm, NUM(v.hari_kerja), NUM(v.kemungkinan), NUM(v.aktif), PCF(pp)];
        });

        const barisPeta = perSales.map(s => [s.nama].concat(BULAN.map((nm, i) => {
            const bk = bulanKey(tahun, i + 1);
            const hk = Number((perBulan[bk] || {}).hari_kerja) || 0;
            if (!hk) return '-';
            const n = Number((matriks[s.kode] || {})[bk]) || 0;
            const pp = (n / hk) * 100;
            const sh = shade(pp);
            return { h: `<span class="d-block text-center rounded-2 fw-bold py-2 px-1" style="background:${sh.bg};color:${sh.fg};min-width:48px;font-size:.85rem;" title="${n} dari ${hk} hari kerja">${pp.toFixed(0)}%</span>` };
        })));

        const barisDasar = [
            ['Periode', tanggalRentang(d)],
            ['Hari kerja (Senin - Jumat)', NUM(hariKerja)],
            ['Jumlah sales aktif', NUM(jmlSales)],
            ['Total kemungkinan (hari kerja × sales)', NUM(kemungkinan)],
            ['Sales-hari aktif (minimal 1 aktivitas)', NUM(aktif)],
            ['Capaian (aktif ÷ kemungkinan × 100%)', PCF(progress)],
            ['Seluruh aktivitas tahun ini', NUM(d.total_aktivitas)],
            ['Aktivitas yang dipakai (sales aktif, hari kerja)', NUM(d.aktivitas_dipakai)]
        ];

        const teratas = perSales[0];
        const terbawah = perSales[perSales.length - 1];
        const ppBawah = terbawah && hariKerja > 0 ? (terbawah.hari_aktif / hariKerja) * 100 : 0;
        const views = [
            {
                id: 'sales', label: 'Per Sales', nilai: teratas ? teratas.nama : '-', sub: teratas ? 'Hari aktif tertinggi · ' + NUM(teratas.hari_aktif) + ' hari' : 'Belum ada data', warna: c,
                judul: 'Keaktifan Tiap Sales', kolom: ['Sales', 'Hari Aktif', 'Hari Kerja', 'Keaktifan', 'Aktivitas (hari kerja)', 'Aktivitas (seluruhnya)'], kanan: [1, 2, 3, 4, 5], baris: barisSales,
                ket: ['Membandingkan hari aktif tiap sales dengan seluruh hari kerja.', 'Melihat sales yang rajin dan yang jarang mencatat aktivitas.', 'Hari aktif semua sales dijumlahkan menjadi angka KPI.']
            },
            {
                id: 'bulan', label: 'Per Bulan', nilai: bulanTerendah ? bulanTerendah.nama : '-', sub: bulanTerendah ? 'Terendah · ' + PCF(bulanTerendah.pp) : 'Belum ada data', warna: c,
                judul: 'Keaktifan Tiap Bulan', kolom: ['Bulan', 'Hari Kerja', 'Kemungkinan', 'Aktif', 'Persentase'], kanan: [1, 2, 3, 4], baris: barisBulan,
                ket: ['Membandingkan total kemungkinan dengan sales-hari aktif tiap bulan.', 'Melihat bulan ketika keaktifan menurun.', 'Seluruh bulan digabung menjadi capaian tahunan, jadi bulan rendah menarik capaian turun.']
            },
            {
                id: 'peta', label: 'Peta Keaktifan', nilai: terbawah ? terbawah.nama : '-', sub: terbawah ? 'Keaktifan terendah · ' + PCF(ppBawah) : 'Belum ada data', warna: c,
                judul: 'Peta Keaktifan per Sales dan Bulan', kolom: ['Sales'].concat(BULAN.map(nm => nm.slice(0, 3))), kanan: [], baris: barisPeta,
                ket: ['Menampilkan persentase hari kerja yang punya aktivitas, per sales dan per bulan.', 'Menemukan pola, misalnya sales atau bulan yang selalu rendah.', 'Warna mengikuti grade. Petak merah menandakan keaktifan rendah dan menarik capaian turun.']
            },
            viewMetode(c, {
                sumber: 'Catatan aktivitas harian sales.',
                periode: tanggalRentang(d) + '.',
                masuk: 'Aktivitas sales aktif pada hari Senin sampai Jumat. Satu sales dengan minimal 1 aktivitas dalam sehari dihitung 1 hari aktif. Aktivitas yang dipakai: ' + NUM(d.aktivitas_dipakai) + ' dari ' + NUM(d.total_aktivitas) + ' aktivitas tahun ini.',
                keluar: 'Aktivitas akhir pekan, aktivitas dari kode yang bukan sales aktif, dan aktivitas tanpa kode sales. Libur nasional dan cuti tetap dihitung sebagai hari kerja.',
                kelompok: 'Per sales dan per bulan.',
                rumus: 'Keaktifan = sales-hari aktif ÷ (hari kerja × jumlah sales) × 100%.',
                hasil: NUM(aktif) + ' ÷ (' + NUM(hariKerja) + ' × ' + NUM(jmlSales) + ' = ' + NUM(kemungkinan) + ') × 100% = ' + PCF(progress) + ' (target ' + PCF(target) + ')'
            }),
            {
                id: 'dasar', label: 'Angka Pembentuk', nilai: NUM(aktif) + ' / ' + NUM(kemungkinan), sub: 'sales-hari aktif', warna: NT,
                judul: 'Dasar Perhitungan', kolom: ['Komponen', 'Nilai'], kanan: [1], baris: barisDasar,
                ket: ['Menampilkan angka pembentuk persentase KPI.', 'Memeriksa rumus: sales-hari aktif dibagi hari kerja dikali jumlah sales.', 'Hanya aktivitas sales aktif di hari Senin sampai Jumat yang dihitung. Libur nasional dan cuti tetap dihitung hari kerja.']
            },
            {
                id: 'kontrol', label: 'Hitung Ulang', nilai: kontrol.salah === 0 ? 'Cocok' : kontrol.salah + ' selisih', sub: kontrol.baris.length + ' pemeriksaan', warna: kontrol.salah === 0 ? tone(100) : tone(0),
                judul: 'Hitung Ulang Angka KPI', kolom: ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], kanan: [1, 2, 3], baris: kontrol.baris, ket: KET_KONTROL
            },
            {
                id: 'cek', label: 'Kualitas Data', nilai: cek.masalah === 0 ? 'Aman' : cek.masalah + ' perlu dicek', sub: cek.baris.length + ' pemeriksaan', warna: cek.masalah === 0 ? tone(100) : tone(0),
                judul: 'Kualitas Data', kolom: ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], kanan: [1, 2], baris: cek.baris, ket: KET_CEK
            }
        ];

        const header = headerAnalisis(
            c,
            'Keaktifan Sales ' + tahun,
            esc(PCF(progress)),
            NUM(aktif) + ' dari ' + NUM(kemungkinan) + ' sales-hari aktif · ' + NUM(jmlSales) + ' sales · target ' + PCF(target),
            skorOf(progress, target),
            'Sales-hari aktif = sales yang punya minimal 1 aktivitas pada hari kerja (Senin - Jumat).',
            statusAudit(kontrol.salah, cek.masalah)
        );
        return susunAnalisis(header, views);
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
        const c = tone(skorOf(total, target));
        const contoh = d.contoh_tahun_periode;
        const hanyaTahun = /^\d{4}$/.test(String(contoh ?? ''));
        const perSales = d.per_sales || [];
        const perBulan = d.per_bulan || {};
        const rows = d.rows || [];

        const LBLK = {
            nilai_db: ['Total nilai won: hitung ulang dari database', 'rp'],
            nilai_rows: ['Total nilai won: jumlah baris data', 'rp'],
            nilai_sales: ['Total nilai won: jumlah tabel per sales', 'rp'],
            nilai_status: ['Total nilai won: tabel sebaran status', 'rp'],
            jumlah_rows: ['Jumlah lead won: jumlah baris dibanding database', 'num'],
            jumlah_sales: ['Jumlah lead won: jumlah tabel per sales', 'num']
        };
        const LBLC = {
            won_tanpa_sales: ['Lead won tanpa sales', 'Tetap dihitung, tetapi tidak bisa dilacak ke sales.', 'masalah'],
            won_nilai_nol: ['Lead won dengan estimasi nilai 0', 'Dihitung won tetapi tidak menambah nilai.', 'masalah'],
            bukan_won: ['Lead bukan won', 'Tidak dihitung. Nilai estimasinya ditampilkan di kolom Nilai.', 'info', 'rp'],
            status_kosong: ['Lead tanpa status', 'Tidak bisa dihitung won maupun tidak.', 'masalah']
        };

        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const namaDari = {};
        perSales.forEach(s => { namaDari[s.kode] = s.nama; });

        const barisStatus = (d.per_status || []).map(s => [s.status || '(kosong)', NUM(s.jumlah), RPF(s.nilai), { h: chip(s.status === 'won' ? 'Dipakai KPI' : 'Tidak dipakai', s.status === 'won' ? tone(100) : NT) }]);
        const barisSales = perSales.map(s => [s.nama, NUM(s.jumlah), RPF(s.nilai), total > 0 ? PCF((s.nilai / total) * 100) : '-']);
        const barisBulan = Object.keys(perBulan).map(k => [namaBulan(k) + ' ' + k.slice(0, 4), NUM(perBulan[k].jumlah), RPF(perBulan[k].nilai)]);
        const barisData = rows.map(r => [namaDari[r.sales_id] || r.sales_id, TGLF(r.dibuat), RPF(r.nilai)]);

        const views = [
            {
                id: 'status', label: 'Status Lead', nilai: NUM(jml) + ' won', sub: 'dari ' + NUM(d.total_tahun) + ' lead tahun ' + tahun, warna: c,
                judul: 'Sebaran Status Lead', kolom: ['Status Lead', 'Jumlah', 'Total Estimasi Nilai', 'Peran'], kanan: [1, 2], baris: barisStatus,
                ket: ['Menampilkan jumlah dan nilai lead untuk tiap status.', 'Melihat berapa lead yang berhasil menjadi won.', 'Hanya lead berstatus won yang nilainya dijumlahkan menjadi angka KPI.']
            },
            {
                id: 'sales', label: 'Per Sales', nilai: NUM(perSales.length) + ' sales', sub: perSales[0] ? 'Terbesar: ' + perSales[0].nama : 'Belum ada data', warna: c,
                judul: 'Lead Won Tiap Sales', kolom: ['Sales', 'Lead Won', 'Nilai', 'Kontribusi'], kanan: [1, 2, 3], baris: barisSales,
                ket: ['Membagi lead won dan nilainya menurut sales.', 'Melihat sales penyumbang terbesar.', 'Lead won tanpa sales tetap dihitung di KPI, tetapi tidak bisa dilacak ke sales.']
            },
            {
                id: 'bulan', label: 'Per Bulan Dibuat', nilai: NUM(Object.keys(perBulan).length) + ' bulan', sub: 'Berdasarkan tanggal dibuat', warna: c,
                judul: 'Lead Won Tiap Bulan Dibuat', kolom: ['Bulan', 'Lead Won', 'Nilai'], kanan: [1, 2], baris: barisBulan,
                ket: ['Menampilkan lead won menurut bulan data dibuat.', 'Melihat bulan ketika lead won paling banyak terbentuk.', hanyaTahun ? 'Tidak mengubah angka KPI. Bulan diambil dari tanggal dibuat karena kolom tahun periode hanya berisi tahun (' + contoh + ').' : 'Tidak mengubah angka KPI, hanya memperlihatkan sebaran waktu.']
            },
            {
                id: 'data', label: 'Data Asal', nilai: NUM(rows.length), sub: jml > rows.length ? 'Won terbesar dari ' + NUM(jml) + ' lead' : 'Seluruh lead won', warna: c,
                judul: 'Data Pembentuk Angka', kolom: ['Sales', 'Dibuat', 'Estimasi Nilai'], kanan: [2], baris: barisData,
                ket: ['Menampilkan lead won dengan nilai terbesar, maksimal 30 baris.', 'Menelusuri angka KPI sampai ke lead asalnya.', 'Estimasi nilai setiap lead won dijumlahkan menjadi angka KPI.']
            },
            viewMetode(c, {
                sumber: 'Data lead project (calon project) beserta status dan estimasi nilainya.',
                periode: 'Lead dengan tahun periode ' + tahun + '.',
                masuk: 'Lead berstatus won: ' + NUM(jml) + ' dari ' + NUM(d.total_tahun) + ' lead tahun ' + tahun + '.' + (d.untuk_person ? ' Hanya lead milik ' + d.nama_orang + '.' : ''),
                keluar: 'Lead dengan status selain won, dan lead tanpa status. Rinciannya ada di tab Status Calon Project.',
                kelompok: 'Per status, per sales, dan per bulan dibuat.',
                rumus: 'Nilai = jumlah estimasi nilai seluruh lead berstatus won.',
                hasil: RPF(total) + ' dari ' + NUM(jml) + ' lead won' + (target > 0 ? ' = ' + PCF((total / target) * 100) + ' dari target ' + RPF(target) : '')
            }),
            {
                id: 'kontrol', label: 'Hitung Ulang', nilai: kontrol.salah === 0 ? 'Cocok' : kontrol.salah + ' selisih', sub: kontrol.baris.length + ' pemeriksaan', warna: kontrol.salah === 0 ? tone(100) : tone(0),
                judul: 'Hitung Ulang Angka KPI', kolom: ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], kanan: [1, 2, 3], baris: kontrol.baris, ket: KET_KONTROL
            },
            {
                id: 'cek', label: 'Kualitas Data', nilai: cek.masalah === 0 ? 'Aman' : cek.masalah + ' perlu dicek', sub: cek.baris.length + ' pemeriksaan', warna: cek.masalah === 0 ? tone(100) : tone(0),
                judul: 'Kualitas Data', kolom: ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], kanan: [1, 2], baris: cek.baris, ket: KET_CEK
            }
        ];

        const orang = d.untuk_person ? ' Hanya lead milik ' + d.nama_orang + ' (' + (d.kode_karyawan || '-') + ').' : '';
        const header = headerAnalisis(
            c,
            'Penjualan Project ' + tahun + (d.untuk_person ? ' · ' + d.nama_orang : ''),
            esc(RPF(total)),
            (target > 0 ? PCF((total / target) * 100) + ' dari target ' + RPF(target) : 'Target belum diisi') + ' · ' + NUM(jml) + ' lead won',
            skorOf(total, target),
            'Nilai = jumlah estimasi nilai lead berstatus won, tahun periode ' + tahun + '.' + orang,
            statusAudit(kontrol.salah, cek.masalah)
        );
        return susunAnalisis(header, views);
    }

    function analisisLeadsProject(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target) || 0;
        const total = Number(d.progress) || 0;
        const c = tone(skorOf(total, target));
        const contoh = d.contoh_tahun_periode;
        const hanyaTahun = /^\d{4}$/.test(String(contoh ?? ''));
        const statusList = d.per_status || [];
        const perSales = d.per_sales || [];
        const perBulan = d.per_bulan || {};
        const terbaru = d.terbaru || [];

        const LBLK = {
            jumlah_db: ['Jumlah lead: hitung ulang dari database', 'num'],
            jumlah_rows: ['Jumlah lead: jumlah baris data', 'num'],
            jumlah_status: ['Jumlah lead: jumlah tabel status', 'num'],
            jumlah_sales: ['Jumlah lead: jumlah tabel per sales', 'num'],
            jumlah_bulan: ['Jumlah lead: jumlah tabel per bulan dibuat', 'num']
        };
        const LBLC = {
            lead_bukan_won: ['Lead yang bukan won', 'KPI menghitung semua lead apa pun statusnya, termasuk yang gagal atau batal.', 'info'],
            tanpa_sales: ['Lead tanpa sales', 'Tetap dihitung, tetapi tidak bisa dilacak ke sales.', 'masalah'],
            status_kosong: ['Lead tanpa status', 'Status belum diisi.', 'masalah'],
            estimasi_kosong: ['Lead tanpa estimasi nilai', 'Dihitung sebagai lead, tetapi nilainya kosong.', 'info'],
            tanpa_created_at: ['Lead tanpa tanggal dibuat', 'Tidak muncul di tabel per bulan.', 'masalah']
        };

        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);
        const namaDari = {};
        perSales.forEach(s => { namaDari[s.kode] = s.nama; });
        const wonJml = (statusList.find(s => s.status === 'won') || {}).jumlah || 0;

        const barisStatus = statusList.map(s => [s.status || '(kosong)', NUM(s.jumlah), total > 0 ? PCF((s.jumlah / total) * 100) : '-', RPF(s.nilai)]);
        const barisSales = perSales.map(s => [s.nama, NUM(s.jumlah), NUM(s.won), s.jumlah > 0 ? PCF((s.won / s.jumlah) * 100) : '-', total > 0 ? PCF((s.jumlah / total) * 100) : '-']);
        const barisBulan = BULAN.map((nm, i) => {
            const n = Number(perBulan[bulanKey(tahun, i + 1)]) || 0;
            return [nm, n ? NUM(n) : '-', n && total > 0 ? PCF((n / total) * 100) : '-'];
        });
        const barisTerbaru = terbaru.map(r => [namaDari[r.sales_id] || r.sales_id, r.status || '(kosong)', RPF(r.estimasi), TGLF(r.dibuat)]);

        const views = [
            {
                id: 'status', label: 'Status Lead', nilai: NUM(total) + ' lead', sub: NUM(wonJml) + ' won', warna: c,
                judul: 'Sebaran Status Lead', kolom: ['Status', 'Jumlah', '% dari Seluruh', 'Total Estimasi'], kanan: [1, 2, 3], baris: barisStatus,
                ket: ['Menampilkan jumlah lead tiap status, termasuk yang tidak won.', 'Melihat komposisi lead yang masuk.', 'KPI menghitung seluruh lead tanpa melihat status, jadi lead gagal pun ikut menambah angka.']
            },
            {
                id: 'sales', label: 'Per Sales', nilai: NUM(perSales.length) + ' sales', sub: perSales[0] ? 'Terbanyak: ' + perSales[0].nama : 'Belum ada data', warna: c,
                judul: 'Lead Tiap Sales', kolom: ['Sales', 'Lead', 'Won', '% Won', 'Kontribusi'], kanan: [1, 2, 3, 4], baris: barisSales,
                ket: ['Menampilkan jumlah lead dan yang won tiap sales.', 'Membandingkan kontribusi dan tingkat keberhasilan sales.', 'Lead tanpa sales tetap dihitung di KPI, tetapi tidak bisa dilacak ke sales.']
            },
            {
                id: 'bulan', label: 'Per Bulan Dibuat', nilai: NUM(Object.keys(perBulan).length) + ' bulan', sub: 'Berdasarkan tanggal dibuat', warna: c,
                judul: 'Lead Tiap Bulan Dibuat', kolom: ['Bulan', 'Lead', '% dari Seluruh'], kanan: [1, 2], baris: barisBulan,
                ket: ['Menampilkan jumlah lead yang dibuat tiap bulan.', 'Melihat bulan ketika lead masuk ramai atau sepi.', hanyaTahun ? 'Tidak mengubah angka KPI. Bulan diambil dari tanggal dibuat karena kolom tahun periode hanya berisi tahun (' + contoh + ').' : 'Tidak mengubah angka KPI, hanya memperlihatkan sebaran waktu.']
            },
            {
                id: 'terbaru', label: 'Lead Terbaru', nilai: NUM(terbaru.length), sub: 'Lead yang terakhir dibuat', warna: c,
                judul: 'Lead Terbaru', kolom: ['Sales', 'Status', 'Estimasi Nilai', 'Dibuat'], kanan: [2], baris: barisTerbaru,
                ket: ['Menampilkan 30 lead yang terakhir dibuat.', 'Mengecek data yang baru masuk dan kelengkapannya.', 'Tidak mengubah angka KPI, hanya untuk pengecekan cepat.']
            },
            viewMetode(c, {
                sumber: 'Data lead project (calon project).',
                periode: 'Lead dengan tahun periode ' + tahun + '.',
                masuk: 'Seluruh lead apa pun statusnya, termasuk yang gagal atau batal: ' + NUM(total) + ' lead (' + NUM(wonJml) + ' di antaranya won).',
                keluar: 'Lead dari tahun periode lain.',
                kelompok: 'Per status, per sales, dan per bulan dibuat.',
                rumus: 'Jumlah lead = banyaknya seluruh lead pada tahun periode. Dibandingkan langsung dengan target jumlah.',
                hasil: NUM(total) + ' lead dari target ' + NUM(target) + (target > 0 ? ' = ' + PCF((total / target) * 100) : '')
            }),
            {
                id: 'kontrol', label: 'Hitung Ulang', nilai: kontrol.salah === 0 ? 'Cocok' : kontrol.salah + ' selisih', sub: kontrol.baris.length + ' pemeriksaan', warna: kontrol.salah === 0 ? tone(100) : tone(0),
                judul: 'Hitung Ulang Angka KPI', kolom: ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], kanan: [1, 2, 3], baris: kontrol.baris, ket: KET_KONTROL
            },
            {
                id: 'cek', label: 'Kualitas Data', nilai: cek.masalah === 0 ? 'Aman' : cek.masalah + ' perlu dicek', sub: cek.baris.length + ' pemeriksaan', warna: cek.masalah === 0 ? tone(100) : tone(0),
                judul: 'Kualitas Data', kolom: ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], kanan: [1, 2], baris: cek.baris, ket: KET_CEK
            }
        ];

        const header = headerAnalisis(
            c,
            'Jumlah Lead Project ' + tahun,
            `${esc(NUM(total))} <span class="fs-4 text-muted">dari target ${esc(NUM(target))}</span>`,
            target > 0 ? PCF((total / target) * 100) + ' dari target' : 'Target belum diisi',
            skorOf(total, target),
            'Jumlah = seluruh lead tahun periode ' + tahun + ', apa pun statusnya.',
            statusAudit(kontrol.salah, cek.masalah)
        );
        return susunAnalisis(header, views);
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
        const ya = { h: chip('Ya', tone(100)) };
        const tdk = { h: chip('Tidak', NT) };
        const urut = perBulan.slice().sort((x, y) => x.pct - y.pct);
        const terendah = urut[0];

        const LBLK = {
            total_db: ['Jumlah responden: hitung ulang dari database', 'num'], total_bulan: ['Jumlah responden: jumlah tabel per bulan', 'num'],
            total_sebaran: ['Jumlah responden: jumlah sebaran skor', 'num'], total_q1: ['Jumlah responden: jawaban Pertanyaan 1', 'num'],
            total_q2: ['Jumlah responden: jawaban Pertanyaan 2', 'num'], total_q4: ['Jumlah responden: jawaban Pertanyaan 4', 'num'],
            puas_bulan: ['Responden puas: jumlah tabel per bulan', 'num'], puas_sebaran: ['Responden puas: jumlah sebaran skor', 'num'],
            persen: ['Persentase puas: dihitung ulang dari tabel per bulan', 'pc']
        };
        const LBLC = {
            semua_kosong: ['Survei dengan semua jawaban kosong', 'Dihitung skor terendah, menurunkan capaian.', 'masalah'],
            sebagian_kosong: ['Survei dengan sebagian jawaban kosong', 'Jawaban kosong dihitung 0 poin.', 'info'],
            jawaban_asing: ['Jawaban di luar pilihan', 'Tidak dikenali, dihitung 0 poin.', 'masalah'],
            tanpa_tanggal: ['Survei tanpa tanggal', 'Tidak masuk tahun mana pun.', 'masalah']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const bm = {};
        perBulan.forEach(b => { bm[b.bulan] = b; });
        const tren = batang(BULAN.map((nm, i) => {
            const b = bm[bulanKey(tahun, i + 1)];
            const p = b ? Number(b.pct) || 0 : 0;
            return { label: nm.slice(0, 3), tampil: b ? Math.round(p) + '%' : '-', frac: p / 100, warna: !b ? 'transparent' : (p >= target ? IND_S : RED_S), tip: b ? b.puas + ' dari ' + b.total + ' responden puas' : '' };
        }), 130, target > 0 ? Math.min(1, target / 100) : null);

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Responden Puas', PCF(pp), NUM(puas) + ' dari ' + NUM(total) + ' responden · target ' + PCF(target), c),
            kotakStat('Belum Puas', NUM(tidak), pr(tidak) + ' dari seluruh responden', tidak > 0 ? tone(65) : tone(100)),
            kotakStat('Skor Rata-rata', NUM(d.avg) + ' / 4', 'Puas bila skor 3,0 ke atas', NT),
            kotakStat('Bulan Terendah', terendah ? namaBulan(terendah.bulan) : '-', terendah ? PCF(terendah.pct) + ' responden puas' : 'Belum ada data', terendah && terendah.pct < target ? tone(0) : NT)
        ].join('')}</div>
        <div class="mb-3">${seksi('Kepuasan tiap bulan', 'Tinggi kolom = persentase responden puas. Garis putus-putus = target ' + PCF(target) + '. Merah = di bawah target.', tren)}</div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const barisBulan = perBulan.map(b => [namaBulan(b.bulan), NUM(b.total), NUM(b.puas), NUM(b.tidak), PCF(b.pct), NUM(b.avg), { h: chip(b.pct >= target ? 'Sesuai target' : 'Di bawah target', tone(b.pct >= target ? 100 : 0)) }]);

        const KS = ['< 2.0', '2.0 - 2.49', '2.5 - 2.99', '3.0 - 3.49', '3.5 - 3.99', '4.0'];
        const barisSebaran = KS.map((k, i) => [k, NUM(sebaran[k]), pr(Number(sebaran[k]) || 0), { h: chip(i >= 3 ? 'Puas' : 'Belum puas', i >= 3 ? tone(100) : tone(0)) }]);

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
                ['Menampilkan jumlah responden puas dan belum puas tiap bulan.', 'Melihat bulan ketika kepuasan turun.', 'Angka KPI memakai seluruh responden setahun, jadi bulan yang rendah menarik capaian turun.']),
            gmView('sebaran', 'Sebaran Skor', c, 'Sebaran Skor Responden', ['Rentang Skor', 'Responden', '% dari Seluruh', 'Status'], [1, 2], barisSebaran,
                ['Mengelompokkan responden menurut skor akhirnya (skala 1 sampai 4).', 'Melihat apakah responden menumpuk di skor tinggi atau rendah.', 'Responden dengan skor 3,0 ke atas dihitung puas.']),
            gmView('jawaban', 'Jawaban Pertanyaan', c, 'Jawaban Tiap Pertanyaan', ['Pertanyaan', 'Jawaban', 'Jumlah', '%'], [2, 3], barisJawab,
                ['Menampilkan berapa responden memilih tiap jawaban.', 'Mencari pertanyaan yang sering dijawab rendah atau dikosongkan.', 'Jawaban kosong atau di luar pilihan dihitung 0 poin dan menurunkan skor responden.']),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            viewMetode(c, {
                sumber: 'Survei kepuasan ITSM yang diisi responden.',
                periode: 'Survei yang dibuat di tahun ' + tahun + '.',
                masuk: 'Seluruh survei tahun ' + tahun + ' (' + NUM(total) + ' responden). Jawaban kosong dihitung 0 poin.',
                keluar: NUM(sb.tahun_lain) + ' survei tahun lain dan ' + NUM(sb.tanpa_tanggal) + ' survei tanpa tanggal.',
                kelompok: 'Per bulan dan menurut rentang skor responden.',
                rumus: 'Persentase puas = responden dengan skor 3,0 ke atas ÷ seluruh responden × 100%.',
                hasil: NUM(puas) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(pp) + ' (target ' + PCF(target) + ')'
            }),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
        const ya = { h: chip('Ya', tone(100)) };
        const tdk = { h: chip('Tidak', NT) };

        const LBLK = {
            total_db: ['Total pengecekan: hitung ulang dari database', 'num'], up_db: ['Pengecekan berhasil: hitung ulang dari database', 'num'],
            total_bulan: ['Total pengecekan: jumlah tabel per bulan', 'num'], up_bulan: ['Pengecekan berhasil: jumlah tabel per bulan', 'num'],
            total_jam: ['Total pengecekan: jumlah tabel per jam', 'num'], total_hari: ['Total pengecekan: jumlah tabel per hari', 'num'],
            total_status: ['Total pengecekan: jumlah tabel per status', 'num'], gagal_gangguan: ['Pengecekan gagal: jumlah di tabel gangguan', 'num'],
            persen: ['Ketersediaan: dihitung ulang dari database', 'pc']
        };
        const LBLC = {
            status_luar: ['Log di luar status 100 - 599', 'Tidak dihitung karena bukan respons HTTP.', 'info'],
            is_up_kosong: ['Pengecekan tanpa status naik atau turun', 'Dihitung gagal karena tidak ditandai naik.', 'masalah'],
            tanpa_waktu: ['Log tanpa waktu pengecekan', 'Tidak terhitung di tahun mana pun.', 'masalah'],
            tanpa_sistem: ['Kolom nama sistem tidak ditemukan', 'Tidak bisa dipisah menurut sistem.', 'info']
        };
        const kontrol = barisKontrol(d.kontrol, LBLK);
        const cek = barisCek(d.cek, LBLC);

        const terpakai = jatah > 0 ? (down / jatah) * 100 : (down > 0 ? 100 : 0);
        const meter = `<div class="d-flex justify-content-between fs-6 mb-2"><span>Gagal terpakai <b>${NUM(down)}</b> dari batas <b>${NUM(jatah)}</b></span><span class="fw-semibold" style="color:${lewat ? '#be123c' : '#334155'};">${lewat ? 'Lewat ' + NUM(down - jatah) : 'Sisa ' + NUM(jatah - down)}</span></div>${bar(Math.min(100, terpakai), lewat ? tone(0) : tone(100), 16)}<div class="small text-muted mt-2">Batas = jumlah pengecekan gagal yang masih boleh terjadi agar target ${PCF(target)} tetap tercapai.</div>`;

        const bm = {};
        (d.per_bulan || []).forEach(b => { bm[b.bulan] = b; });
        const vals = BULAN.map((nm, i) => { const b = bm[bulanKey(tahun, i + 1)]; return b && b.total > 0 ? (b.up / b.total) * 100 : null; });
        const ada = vals.filter(v => v !== null);
        const lo = ada.length ? Math.max(0, Math.floor(Math.min(target, ...ada)) - 2) : 0;
        const fr = (v) => Math.max(0.02, (v - lo) / (100 - lo));
        const bulanan = batang(vals.map((v, i) => ({ label: BULAN[i].slice(0, 3), tampil: v === null ? '-' : v.toFixed(1), frac: v === null ? 0 : fr(v), warna: v === null ? 'transparent' : (v >= target ? IND_S : RED_S), tip: v === null ? '' : BULAN[i] + ': ' + v.toFixed(2) + '%' })), 130, ada.length ? fr(target) : null)
            + `<div class="small text-muted mt-2">Skala dimulai dari ${lo}% supaya selisih kecil tetap terlihat. Garis putus-putus = target ${PCF(target)}.</div>`;

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Ketersediaan', PCF(ketersediaan), NUM(up) + ' dari ' + NUM(total) + ' pengecekan berhasil · target ' + PCF(target), c),
            kotakStat('Pengecekan Gagal', NUM(down), lewat ? 'Melewati batas ' + NUM(jatah) : 'Masih dalam batas ' + NUM(jatah), lewat ? tone(0) : tone(100)),
            kotakStat('Jumlah Gangguan', NUM(d.jumlah_gangguan), 'Gagal beruntun digabung jadi satu gangguan', NT),
            kotakStat('Gangguan Terpanjang', NUM(d.terpanjang) + ' menit', 'Rata-rata ' + NUM(d.rata_gangguan) + ' menit per gangguan', NT)
        ].join('')}</div>
        <div class="row g-3 mb-3">
            <div class="col-lg-7">${seksi('Ketersediaan tiap bulan', '', bulanan)}</div>
            <div class="col-lg-5">${seksi('Batas pengecekan gagal', 'Seberapa banyak batas sudah terpakai', meter)}</div>
        </div>
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const barisBulan = (d.per_bulan || []).map(b => [namaBulan(b.bulan), NUM(b.total), NUM(b.up), NUM(b.total - b.up), pa(b.up, b.total), { h: chip(b.total > 0 && (b.up / b.total) * 100 >= target ? 'Sesuai target' : 'Di bawah target', tone(b.total > 0 && (b.up / b.total) * 100 >= target ? 100 : 0)) }]);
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
            gmView('bulan', 'Per Bulan', c, 'Ketersediaan Tiap Bulan', ['Bulan', 'Pengecekan', 'Berhasil', 'Gagal', 'Ketersediaan', 'Status'], [1, 2, 3, 4], barisBulan,
                ['Membandingkan jumlah pengecekan berhasil dan gagal tiap bulan.', 'Melihat bulan ketika sistem paling sering bermasalah.', 'Seluruh bulan digabung menjadi angka KPI tahunan.']),
            gmView('gangguan', 'Gangguan Terpanjang', c, '10 Gangguan Terpanjang', ['Sistem', 'Mulai', 'Selesai', 'Lama (menit)', 'Pengecekan Gagal'], [3, 4], barisGangguan,
                ['Menggabungkan pengecekan gagal yang beruntun menjadi satu gangguan.', 'Menemukan sistem dan waktu gangguan terlama.', 'Tidak mengubah angka KPI, tetapi menunjukkan sumber kegagalan terbesar.']),
            gmView('sistem', 'Sistem Bermasalah', c, 'Sistem dengan Ketersediaan Terendah', ['Sistem'].concat(KOL), [1, 2, 3], barisSistem,
                ['Menampilkan 20 sistem dengan ketersediaan paling rendah.', 'Menentukan sistem yang perlu diperbaiki lebih dulu.', 'Hanya tersedia bila log menyimpan nama sistem.']),
            gmView('jam', 'Per Jam', c, 'Pengecekan Gagal Menurut Jam', ['Jam', 'Pengecekan', 'Gagal', 'Ketersediaan'], [1, 2, 3], barisJam,
                ['Menampilkan jumlah kegagalan tiap jam dalam sehari.', 'Mencari pola, misalnya sistem sering turun saat jam sibuk.', 'Tidak mengubah angka KPI.']),
            gmView('hari', 'Per Hari', c, 'Pengecekan Gagal Menurut Hari', ['Hari'].concat(KOL), [1, 2, 3], barisHari,
                ['Menampilkan jumlah kegagalan menurut hari dalam seminggu.', 'Mencari hari yang paling sering bermasalah.', 'Tidak mengubah angka KPI.']),
            gmView('buruk', 'Hari Terburuk', c, 'Hari dengan Ketersediaan Terendah', ['Tanggal', 'Pengecekan', 'Gagal', 'Ketersediaan'], [1, 2, 3], barisBuruk,
                ['Menampilkan 8 tanggal dengan ketersediaan paling rendah.', 'Menelusuri kejadian tertentu yang menurunkan capaian.', 'Tidak mengubah angka KPI.']),
            gmView('status', 'Kode Status', NT, 'Pengecekan Menurut Kode Status', ['Kode Status'].concat(KOL), [1, 2, 3], barisStatus,
                ['Mengelompokkan hasil pengecekan menurut kode respons.', 'Membedakan jenis kegagalan, misalnya 500 atau 503.', 'Tidak mengubah angka KPI.']),
            viewMetode(c, {
                sumber: 'Log pengecekan sistem (setiap pengecekan menghasilkan kode respons).',
                periode: 'Pengecekan yang dilakukan di tahun ' + tahun + '.',
                masuk: 'Pengecekan dengan kode respons 100 sampai 599: ' + NUM(sb.dihitung) + ' dari ' + NUM(sb.total_tahun) + ' pengecekan tahun ' + tahun + '.',
                keluar: NUM(sb.tanpa_waktu) + ' log tanpa waktu pengecekan dan ' + NUM(sb.status_luar) + ' log di luar kode 100 sampai 599.',
                kelompok: 'Per bulan, jam, hari, sistem, dan kode status. Pengecekan gagal yang beruntun digabung menjadi satu gangguan.',
                rumus: 'Ketersediaan = pengecekan berhasil ÷ seluruh pengecekan × 100%.',
                hasil: NUM(up) + ' ÷ ' + NUM(total) + ' × 100% = ' + PCF(ketersediaan) + ' (target ' + PCF(target) + '). Gagal ' + NUM(down) + ' dari batas ' + NUM(jatah) + '.'
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah Data', 'Dipakai KPI'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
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
            gap_orang: ['Gap tim: dihitung ulang dari rata-rata per orang', 'pc'], baris_dipakai: ['Baris penilaian dipakai: jumlah tabel per orang', 'num'],
            jumlah_orang: ['Jumlah anggota: dinilai + belum dinilai', 'num'], rata_kemampuan: ['Rata-rata kemampuan: dihitung ulang dari database', 'pc']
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

        const skalaGap = Math.max(target * 2, gapTim * 1.25, 10);
        const posisi = `<div class="row g-4">
            <div class="col-lg-6"><div class="fs-6 fw-semibold mb-2">Kemampuan tim dibanding standar</div>
                <div class="position-relative" style="height:16px;background:${MUT};border-radius:8px;">
                    <div style="width:${Math.min(100, kem)}%;height:100%;background:${IND};border-radius:8px;"></div>
                    <div style="position:absolute;top:-5px;bottom:-5px;left:${Math.min(100, std)}%;border-left:3px solid #1e293b;"></div></div>
                <div class="d-flex justify-content-between small text-muted mt-2"><span>Kemampuan <b>${PCF(kem)}</b></span><span>Standar <b>${PCF(std)}</b> (garis hitam)</span></div></div>
            <div class="col-lg-6"><div class="fs-6 fw-semibold mb-2">Gap tim dibanding batas</div>
                <div class="position-relative" style="height:16px;background:${MUT};border-radius:8px;">
                    <div style="width:${Math.min(100, (gapTim / skalaGap) * 100)}%;height:100%;background:${ok ? IND : RED};border-radius:8px;"></div>
                    <div style="position:absolute;top:-5px;bottom:-5px;left:${Math.min(100, (target / skalaGap) * 100)}%;border-left:3px dashed #1e293b;"></div></div>
                <div class="d-flex justify-content-between small text-muted mt-2"><span>Gap <b>${PCF(gapTim)}</b></span><span>Batas <b>${PCF(target)}</b> (garis putus-putus)</span></div></div>
        </div>`;

        const chips = belum.length
            ? `<div class="d-flex flex-wrap gap-2">${belum.map(o => `<span class="rounded-3 px-3 py-2 small" style="background:#fff1f2;color:#9f1239;">${esc(o.nama)} · ${esc(o.jabatan)}</span>`).join('')}</div>`
            : '<div class="small text-muted">Semua anggota sudah dinilai.</div>';

        const stat = `<div class="row g-3 mb-3">${[
            kotakStat('Gap Tim', PCF(gapTim), (ok ? 'Dalam batas ' : 'Melebihi batas ') + PCF(target) + ' · makin kecil makin baik', c),
            kotakStat('Kemampuan Tim', PCF(kem), 'Standar ' + PCF(std), NT),
            kotakStat('Anggota Dinilai', NUM(anggota.length), 'Rata-rata gap per orang ' + PCF(d.rata_gap_individu), NT),
            kotakStat('Belum Dinilai', NUM(belum.length), belum.length > 0 ? 'Belum ikut dihitung' : 'Semua sudah dinilai', belum.length > 0 ? tone(0) : tone(100))
        ].join('')}</div>
        <div class="mb-3">${seksi('Posisi tim', 'Gap = standar dikurangi kemampuan.', posisi)}</div>
        ${belum.length ? `<div class="mb-3">${seksi('Anggota yang belum dinilai', 'Tidak ikut dihitung sampai kemampuannya diisi', chips)}</div>` : ''}
        <div class="mb-3">${statusAudit(kontrol.salah, cek.masalah)}</div>`;

        const barisAnggota = anggota.map(o => [o.nama, o.jabatan, PCF(o.kemampuan), PCF(o.standar), PCF(o.gap), { h: chip(o.gap <= target ? 'Dalam batas' : 'Melebihi batas', tone(o.gap <= target ? 100 : 0)) }]);
        const barisBelum = belum.map(o => [o.nama, o.jabatan, { h: chip('Belum dinilai', tone(0)) }]);
        const barisSumber = [
            ['Seluruh baris penilaian di target ini', NUM(sb.baris_total)],
            ['Baris milik Koordinator (tidak dihitung)', NUM(sb.baris_koordinator)],
            ['Baris milik anggota tim', NUM(sb.baris_anggota)],
            ['Baris yang dipakai (sudah dinilai)', NUM(sb.baris_dipakai)],
            ['Jumlah orang', NUM(sb.orang)]
        ];

        const views = [
            gmView('anggota', 'Per Anggota', c, 'Gap Tiap Anggota (terbesar di atas)', ['Nama', 'Jabatan', 'Kemampuan', 'Standar', 'Gap', 'Status'], [2, 3, 4], barisAnggota,
                ['Menampilkan kemampuan, standar, dan gap tiap anggota tim.', 'Menentukan anggota yang paling perlu pelatihan.', 'Gap tim dihitung dari rata-rata kemampuan dan standar seluruh anggota.']),
            gmView('belum', 'Belum Dinilai', belum.length > 0 ? tone(0) : tone(100), 'Anggota yang Belum Dinilai', ['Nama', 'Jabatan', 'Status'], [], barisBelum,
                ['Menampilkan anggota yang kemampuannya belum diisi.', 'Memastikan semua anggota ikut dihitung.', 'Anggota di sini tidak masuk perhitungan sampai nilainya diisi.']),
            viewMetode(c, {
                sumber: 'Penilaian kemampuan tiap anggota tim terhadap standar skill.',
                periode: 'Penilaian yang tersimpan pada target ini.',
                masuk: NUM(anggota.length) + ' anggota yang sudah dinilai (' + NUM(sb.baris_dipakai) + ' baris penilaian).',
                keluar: NUM(belum.length) + ' anggota belum dinilai, dan ' + NUM(sb.baris_koordinator) + ' baris milik Koordinator.',
                kelompok: 'Per anggota, lalu digabung menjadi gap tim.',
                rumus: 'Gap = standar dikurangi kemampuan, dirata-ratakan untuk seluruh anggota yang dinilai. Makin kecil makin baik dan harus tidak lebih dari batas.',
                hasil: 'Rata-rata kemampuan ' + PCF(kem) + ', standar ' + PCF(std) + ', gap tim ' + PCF(gapTim) + ' (batas ' + PCF(target) + ')'
            }),
            gmView('sumber', 'Sumber Data', NT, 'Sumber Data', ['Tahap', 'Jumlah'], [1], barisSumber, KET_SUMBER),
            gmView('kontrol', 'Hitung Ulang', kontrol.salah === 0 ? tone(100) : tone(0), 'Hitung Ulang Angka KPI', ['Pemeriksaan', 'Hasil di Detail', 'Pembanding', 'Selisih', 'Status'], [1, 2, 3], kontrol.baris, KET_KONTROL),
            gmView('cek', 'Kualitas Data', cek.masalah === 0 ? tone(100) : tone(0), 'Kualitas Data', ['Temuan', 'Jumlah', 'Nilai', 'Keterangan', 'Status'], [1, 2], cek.baris, KET_CEK)
        ];

        return susunAnalisis(stat, views);
    }

    function analisisTargetPenjualan(a) {
        const d = a.data || {};
        const tahun = Number(d.tahun) || 0;
        const target = Number(d.target_efektif) || 0;
        const targetGm = Number(d.target_gm) || 0;
        const realisasi = Number(d.total_sales) || 0;
        const persen = target > 0 ? (realisasi / target) * 100 : 0;
        const c = tone(skorOf(realisasi, target));
        const kurang = Math.max(0, target - realisasi);
        const bulanBerjalan = Number(d.bulan_berjalan) || 0;
        const sisaBulan = 12 - bulanBerjalan;
        const rataBulan = bulanBerjalan > 0 ? realisasi / bulanBerjalan : 0;
        const jmlTrx = Number(d.jumlah_transaksi) || 0;
        const perBulan = d.per_bulan || {};
        const belumValid = d.belum_valid || {};
        const nama = d.nama_orang || '-';
        const sumber = d.sumber_target;
        const sumberLabel = sumber === 'laporan' ? 'Dari Laporan Penjualan GM' : (sumber === 'manual' ? 'Target manual' : 'Target GM');

        const dataBulan = (m) => perBulan[bulanKey(tahun, m)] || { nilai: 0, transaksi: 0 };
        const maxBulan = Math.max(1, ...Array.from({ length: 12 }, (_, i) => Number(dataBulan(i + 1).nilai) || 0));
        let kum = 0;

        const triwulan = [1, 2, 3, 4].map(q => {
            const bulan = [0, 1, 2].map(i => q * 3 - 2 + i);
            const jumlah = bulan.reduce((s, m) => s + (Number(dataBulan(m).nilai) || 0), 0);
            const baris = bulan.map(m => {
                const v = Number(dataBulan(m).nilai) || 0;
                kum += v;
                return `<div class="mb-4"><div class="d-flex justify-content-between fs-6"><span class="fw-semibold">${BULAN[m - 1]}</span><span>${RPF(v)}</span></div>${bar((v / maxBulan) * 100, c, 12)}<div class="d-flex justify-content-between fs-6 text-muted mt-1"><span>${esc(dataBulan(m).transaksi)} transaksi</span><span>kumulatif ${target > 0 ? PCF((kum / target) * 100) : '-'}</span></div></div>`;
            }).join('');
            return `<div class="col-md-6 col-xl-3"><div class="h-100 bg-white border rounded-4 overflow-hidden"><div class="px-4 py-3 d-flex justify-content-between" style="border-bottom:5px solid ${c.solid};"><span class="fs-5 fw-bold">Triwulan ${q}</span><span class="fs-5 fw-bold" style="color:${c.text};">${target > 0 ? PCF((jumlah / target) * 100) : '-'}</span></div><div class="p-4"><div class="fs-4 fw-bold mb-3">${RPF(jumlah)}</div>${baris}</div></div></div>`;
        }).join('');

        const trx = (d.transaksi || []).slice(0, 6).map(t => `<div class="d-flex gap-3 pb-3 mb-3 border-bottom"><div class="flex-shrink-0 text-center rounded-3 px-3 py-2 fs-6 fw-semibold" style="border:2px solid ${c.solid};color:${c.text};min-width:110px;">${TGLF(t.tanggal)}</div><div class="flex-grow-1"><div class="fs-5 fw-semibold">${esc(t.perusahaan || '-')}</div><div class="fs-6 text-muted">${esc(t.materi)} · ${esc(t.sales)} · ${esc(t.pax)} pax × ${RPF(t.harga)}</div></div><div class="fs-5 fw-bold text-nowrap">${RPF(t.kotor)}</div></div>`).join('');

        const maxMateri = Math.max(1, ...(d.per_materi || []).map(m => Number(m.nilai) || 0));
        const materi = (d.per_materi || []).map((m, i) => `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="text-truncate me-2">${i + 1}. ${esc(m.nama)}</span><span class="text-nowrap">${RPF(m.nilai)} (${realisasi > 0 ? PCF((m.nilai / realisasi) * 100) : '-'})</span></div>${bar((m.nilai / maxMateri) * 100, c, 12)}<div class="fs-6 text-muted">${esc(m.transaksi)} transaksi · ${esc(m.pax)} pax</div></div>`).join('');

        const sales = d.per_sales
            ? panel(judulBagian('Perbandingan Antar Sales', 'Target tiap sales diambil dari Laporan Penjualan GM. Kalau kosong, memakai target manual.') + tabelBesar(['Sales', 'Transaksi', 'Penjualan', 'Target', 'Capaian', 'Kontribusi', 'Status'], d.per_sales.map(s => [s.nama, NUM(s.transaksi), RPF(s.revenue), s.presentase_kemampuan > 0 ? RPF(s.presentase_kemampuan) : 'Belum ada target', s.presentase_kemampuan > 0 ? PCF(s.percentage) : '-', realisasi > 0 ? PCF((s.revenue / realisasi) * 100) : '-', { h: chip(s.status === 'achieved' ? 'Tercapai' : 'Belum tercapai', s.status === 'achieved' ? tone(100) : tone(s.presentase_kemampuan > 0 ? s.percentage : 0)) }]), [1, 2, 3, 4, 5]))
            : '';

        const listBelum = (belumValid.list || []).slice(0, 5).map(r => `<div class="fs-6 mb-1">${TGLF(r.tanggal)} · ${esc(r.perusahaan || '-')} · ${esc(r.sales || '-')} · <b>${RPF(r.nilai)}</b></div>`).join('');

        const penjelasan = [];
        penjelasan.push('Angka ini dihitung dari menu Validasi Penjualan Sales: hanya data berstatus valid dengan tanggal mulai di tahun ' + tahun + '. Nilai tiap data adalah harga net dikali jumlah peserta (pax).');
        penjelasan.push(d.untuk_person ? 'Yang dihitung hanya data milik ' + nama + ' (kode sales ' + (d.kode_karyawan || 'belum ada') + ').' : 'Ini gabungan seluruh sales, dibandingkan dengan target GM.');
        if (d.untuk_person && !d.kode_karyawan) penjelasan.push('Karyawan ini tidak punya kode karyawan, sehingga penjualannya tidak bisa dicocokkan dengan data penjualan. Itu sebabnya angkanya 0.');
        if (target <= 0) penjelasan.push('Target belum ditemukan. Selama target kosong, persentase ditampilkan 0 meskipun ada penjualan.');
        else if (sumber === 'laporan') penjelasan.push('Target ' + nama + ' diambil dari Laporan Penjualan GM sebesar ' + RPF(target) + '.');
        else if (sumber === 'manual') penjelasan.push('Target ' + nama + ' belum ada di Laporan Penjualan GM, jadi dipakai target manual sebesar ' + RPF(target) + '.');
        else penjelasan.push('Target memakai target GM (Pemasukan Kotor) sebesar ' + RPF(targetGm) + '.');
        if (target > 0) {
            if (kurang <= 0) penjelasan.push('Realisasi ' + RPF(realisasi) + ' sudah melewati target sebesar ' + RPF(realisasi - target) + '.');
            else {
                penjelasan.push('Realisasi ' + RPF(realisasi) + ' baru ' + PCF(persen) + ' dari target, masih kurang ' + RPF(kurang) + '.');
                penjelasan.push(sisaBulan > 0 ? 'Sisa ' + sisaBulan + ' bulan, jadi perlu sekitar ' + RPF(kurang / sisaBulan) + ' per bulan. Rata-rata saat ini ' + RPF(rataBulan) + ' per bulan.' : 'Tahun ini sudah berakhir, sehingga kekurangan tidak bisa dikejar lagi.');
            }
        }
        if ((Number(belumValid.jumlah) || 0) > 0) penjelasan.push('Ada ' + belumValid.jumlah + ' data penjualan yang belum divalidasi senilai ' + RPF(belumValid.nilai) + ' (belum ikut dihitung).');
        if (jmlTrx === 0) penjelasan.push('Belum ada data valid pada tahun ' + tahun + '. Data harus dibuat dan divalidasi di menu Validasi Penjualan Sales.');

        return `<div class="mt-4">
            <div class="bg-white border rounded-4 p-4 p-lg-5 mb-4" style="border-top:8px solid ${c.solid}!important;">
                <div class="d-flex align-items-center gap-4 flex-wrap mb-3">
                    ${hurufGrade(c, 104)}
                    <div class="flex-grow-1">
                        <div class="fs-5 fw-semibold text-muted">Target Penjualan ${tahun} · ${esc(sumberLabel)}</div>
                        <div class="display-4 fw-bold" style="color:${c.text};">${RPF(realisasi)}</div>
                        <div class="fs-5">dari ${target > 0 ? RPF(target) : 'target belum ada'} · ${PCF(persen)} · kekurangan ${RPF(kurang)}</div>
                    </div>
                    <div class="fs-5 text-lg-end"><div>${NUM(jmlTrx)} transaksi · ${NUM(d.total_pax)} peserta</div><div>Rata-rata per bulan ${RPF(rataBulan)}</div><div>Rata-rata per transaksi ${RPF(jmlTrx > 0 ? realisasi / jmlTrx : 0)}</div></div>
                </div>
                ${bar(persen, c, 20)}
            </div>
            <div class="row g-3 mb-4">${triwulan}</div>
            <div class="row g-4 mb-4">
                <div class="col-lg-7">${panel(judulBagian('Transaksi Terbesar') + (trx || '<div class="fs-6 text-muted">Belum ada transaksi.</div>'))}</div>
                <div class="col-lg-5">${panel(judulBagian('Penjualan per Materi') + (materi || '<div class="fs-6 text-muted">Belum ada data.</div>'))}</div>
            </div>
            ${sales ? `<div class="mb-4">${sales}</div>` : ''}
            ${listBelum ? `<div class="bg-white rounded-4 p-4 mb-4" style="border:3px solid ${tone(65).solid};"><div class="fs-5 fw-bold mb-2" style="color:${tone(65).text};"><i class="fa-solid fa-triangle-exclamation me-2"></i>Data yang belum divalidasi (10 terbesar)</div>${listBelum}</div>` : ''}
            <details class="bg-white border rounded-4 p-4"><summary class="fs-5 fw-semibold" style="cursor:pointer;">Cara membaca angka ini</summary><ul class="fs-6 mt-3 mb-0 ps-3">${penjelasan.map(x => `<li class="mb-2">${esc(x)}</li>`).join('')}</ul></details>
        </div>`;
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
        const nama = d.nama_orang || '-';
        const c = tone(skorOf(progress, target));

        const stat = [
            ['Capaian', PCF(progress), c],
            ['Target', PCF(target), NT],
            ['Jumlah Data', NUM(total) + ' (' + NUM(berhasil) + ' berhasil)', NT],
            ['Melewati Batas', NUM(melewati), melewati > 0 ? tone(0) : tone(100)],
            ['Penjualan Kotor', RPF(kotor), NT],
            ['Total Biaya', RPF(biaya), NT],
            ['Rasio Biaya', PCF(rasio), rasio > batas ? tone(0) : tone(100)],
            ['Biaya per Data', RPF(total > 0 ? biaya / total : 0), NT],
            ['Belum Divalidasi', NUM(belumValid), belumValid > 0 ? tone(65) : tone(100)]
        ].map(r => `<div class="d-flex justify-content-between align-items-center py-3 border-bottom"><span class="fs-6 text-muted">${r[0]}</span><span class="fs-5 fw-bold text-end" style="color:${r[2].text};">${esc(r[1])}</span></div>`).join('');

        const kompList = Object.entries(d.komponen || {}).map(([k, v]) => ({ k, v: Number(v) || 0 })).sort((x, y) => y.v - x.v);
        const blok = kompList.filter(x => x.v > 0).map(x => {
            const pp = biaya > 0 ? (x.v / biaya) * 100 : 0;
            return `<div class="bg-white border rounded-3 p-3" style="flex:${Math.max(pp, 8)} 1 0;min-width:150px;border-top:${Math.max(6, Math.round(pp / 4))}px solid ${c.solid}!important;"><div class="fs-6 fw-semibold">${KOMP[x.k] || x.k}</div><div class="fs-3 fw-bold" style="color:${c.text};">${PCF(pp)}</div><div class="fs-6 text-muted">${RPF(x.v)}</div></div>`;
        }).join('');

        const perBulan = d.per_bulan || {};
        const strip = BULAN.map((nm, i) => {
            const v = perBulan[bulanKey(tahun, i + 1)];
            if (!v || !v.total) return `<div class="col-4 col-md-3 col-xl-2"><div class="bg-white border rounded-3 p-3 text-center"><div class="fs-6 text-muted">${nm}</div><div class="fs-4 text-muted">-</div></div></div>`;
            const pp = (v.lolos / v.total) * 100;
            const w = tone(skorOf(pp, target));
            return `<div class="col-4 col-md-3 col-xl-2"><div class="rounded-3 p-3 text-center text-white" style="background:${w.solid};" title="${v.lolos} dari ${v.total} data"><div class="fs-6">${nm}</div><div class="fs-4 fw-bold">${pp.toFixed(0)}%</div></div></div>`;
        }).join('');

        const baris = (d.melewati_list || []).map((t, i) => [i + 1, TGLF(t.tanggal), t.perusahaan || '-', t.sales, RPF(t.kotor), RPF(t.biaya), { h: `<b style="color:${tone(0).text};">${t.kotor > 0 ? PCF(t.persen) : '-'}</b>` }, t.penyebab ? (KOMP[t.penyebab] || t.penyebab) : 'Harga net atau pax kosong']);

        const sales = !d.untuk_person
            ? `<div class="mt-4">${judulBagian('Perbandingan Antar Sales', 'Sales dengan rasio biaya tinggi perlu ditinjau lebih dulu.')}${tabelBesar(['Sales', 'Data', 'Berhasil', 'Capaian', 'Kotor', 'Biaya', 'Rasio'], (d.per_sales || []).map(s => [s.nama, NUM(s.transaksi), NUM(s.lolos), s.transaksi > 0 ? PCF((s.lolos / s.transaksi) * 100) : '-', RPF(s.kotor), RPF(s.biaya), { h: `<b style="color:${tone(s.kotor > 0 && (s.biaya / s.kotor) * 100 > batas ? 0 : 100).text};">${s.kotor > 0 ? PCF((s.biaya / s.kotor) * 100) : '-'}</b>` }]), [1, 2, 3, 4, 5, 6])}</div>`
            : '';

        const penjelasan = [];
        penjelasan.push('Data berasal dari menu Validasi Penjualan Sales (status valid, tanggal mulai di tahun ' + tahun + '). Setiap data dihitung satu per satu.');
        penjelasan.push(d.untuk_person ? 'Yang dihitung hanya data milik ' + nama + ' (kode sales ' + (d.kode_karyawan || 'belum ada') + ').' : 'Yang dihitung adalah data seluruh sales.');
        penjelasan.push('Sebuah data dianggap berhasil bila total biayanya tidak lebih dari ' + batas + '% dari penjualan kotor (harga net × pax), atau bila belum ada biaya yang tercatat.');
        penjelasan.push('Biaya yang dijumlahkan: Total PA, Oleh-oleh, Entertainment, Cashback, Uang saku, Akomodasi, dan Biaya transport.');
        penjelasan.push('Capaian = jumlah data berhasil ÷ jumlah seluruh data × 100%.');
        if (d.untuk_person && !d.kode_karyawan) penjelasan.push('Karyawan ini tidak punya kode karyawan, sehingga data penjualannya tidak bisa dicocokkan. Itu sebabnya angkanya 0.');
        else if (total === 0) penjelasan.push('Belum ada data valid pada tahun ' + tahun + ', sehingga capaian 0.');
        else penjelasan.push('Dari ' + total + ' data, ' + berhasil + ' berhasil dan ' + melewati + ' melewati batas. Secara keseluruhan biaya ' + RPF(biaya) + ' dari penjualan kotor ' + RPF(kotor) + ' (' + PCF(rasio) + ').');
        if ((Number(d.kotor_nol) || 0) > 0) penjelasan.push('Ada ' + d.kotor_nol + ' data yang harga net atau pax-nya masih 0, sehingga rasionya tidak bisa dinilai.');
        if (belumValid > 0) penjelasan.push('Ada ' + belumValid + ' data yang belum divalidasi dan belum ikut dihitung.');

        return `<div class="mt-4"><div class="row g-4">
            <div class="col-xl-4"><div class="bg-white border rounded-4 p-4 h-100" style="border-top:8px solid ${c.solid}!important;">
                <div class="d-flex align-items-center gap-3 mb-3">${hurufGrade(c, 88)}<div><div class="fs-6 text-muted">Biaya Akuisisi ${tahun}</div>${d.untuk_person ? `<div class="fs-5 fw-semibold">${esc(nama)}</div>` : ''}<div class="fs-2 fw-bold" style="color:${c.text};">${PCF(progress)}</div></div></div>
                ${stat}
            </div></div>
            <div class="col-xl-8"><div class="bg-white border rounded-4 p-4 h-100">
                ${judulBagian('Komposisi Biaya', 'Ketebalan garis atas dan lebar blok sebanding dengan porsi biaya.')}
                <div class="d-flex gap-3 flex-wrap mb-4">${blok || '<div class="fs-6 text-muted">Belum ada biaya tercatat.</div>'}</div>
                ${judulBagian('Capaian Tiap Bulan', 'Warna mengikuti grade terhadap target.')}
                <div class="row g-3 mb-4">${strip}</div>
                ${judulBagian('Data yang Melewati Batas', 'Diurutkan dari rasio biaya tertinggi, 15 teratas.')}
                ${tabelBesar(['#', 'Tanggal', 'Perusahaan', 'Sales', 'Kotor', 'Biaya', 'Rasio', 'Penyebab'], baris, [4, 5, 6], 400)}
                ${sales}
                <details class="mt-4 border rounded-4 p-4"><summary class="fs-5 fw-semibold" style="cursor:pointer;">Cara membaca angka ini</summary><ul class="fs-6 mt-3 mb-0 ps-3">${penjelasan.map(x => `<li class="mb-2">${esc(x)}</li>`).join('')}</ul></details>
            </div></div>
        </div></div>`;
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
        const pL = pr(terlambat);
        const pB = pr(belum);
        const c = tone(skorOf(pT, target));
        const cT = tone(100);
        const cL = tone(65);
        const cB = tone(0);
        const tercapai = pT >= target;
        const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        const DIST = {
            sama_hari: ['Selesai di hari yang sama', tone(100)],
            '1_hari': ['1 hari', tone(95)],
            '2_3_hari': ['2 - 3 hari', tone(75)],
            '4_7_hari': ['4 - 7 hari', tone(65)],
            lebih_7_hari: ['Lebih dari 7 hari', tone(30)],
            belum: ['Belum selesai', tone(0)]
        };

        const bulanMap = {};
        (d.per_bulan || []).forEach(b => { bulanMap[b.bulan] = b; });

        const heat = BULAN.map((nm, i) => {
            const b = bulanMap[bulanKey(tahun, i + 1)];
            if (!b) {
                return `<div class="col-6 col-md-4 col-xl-2"><div class="h-100 bg-white border rounded-4 p-3 text-center" style="border-bottom:6px solid ${NT.solid}!important;"><div class="fs-6 text-muted">${nm}</div><div class="fs-3 fw-bold text-muted">-</div><div class="text-muted">0 komplain</div></div></div>`;
            }
            const p = (b.total > 0 ? (b.tepat / b.total) * 100 : 0);
            const w = tone(skorOf(p, target));
            return `<div class="col-6 col-md-4 col-xl-2"><div class="h-100 bg-white border rounded-4 p-3 text-center" style="border-bottom:6px solid ${w.solid}!important;"><div class="fs-6 text-muted">${nm}</div><div class="fs-3 fw-bold" style="color:${w.text};">${p.toFixed(0)}%</div><div class="text-muted">${esc(b.total)} komplain</div></div></div>`;
        }).join('');

        const hari = d.per_hari || [];
        const maxH = Math.max(1, ...hari.map(h => Number(h.total) || 0));
        const kolomHari = hari.map(h => {
            const tot = Number(h.total) || 0;
            const ok = Number(h.tepat) || 0;
            return `<div class="text-center flex-fill"><div class="fs-5 fw-semibold">${tot}</div><div class="d-flex flex-column justify-content-end mx-auto" style="height:150px;width:70%;"><div style="height:${((tot - ok) / maxH) * 150}px;background:${cB.solid};"></div><div style="height:${(ok / maxH) * 150}px;background:${cT.solid};"></div></div><div class="fs-6 text-muted mt-1">${HARI[h.hari - 1].slice(0, 3)}</div></div>`;
        }).join('');

        const dist = d.distribusi || {};
        const baris = Object.keys(DIST).map(k => {
            const j = Number(dist[k]) || 0;
            const p = pr(j);
            return `<div class="mb-3"><div class="d-flex justify-content-between fs-6 mb-1"><span class="fw-semibold">${DIST[k][0]}</span><span>${j} komplain · ${p.toFixed(1)}%</span></div>${bar(p, DIST[k][1], 14)}</div>`;
        }).join('');

        const tiket = (d.masalah || []).map(m => {
            const bl = m.status === 'belum';
            const w = bl ? cB : cL;
            return `<div class="col-md-6"><div class="h-100 bg-white border rounded-4 p-4" style="border-left:8px solid ${w.solid}!important;"><div class="d-flex justify-content-between align-items-center mb-2"><span class="fs-5 fw-bold">Komplain #${esc(m.id)}</span>${chip(bl ? 'Belum selesai' : 'Selesai terlambat', w)}</div><div class="fs-6">Masuk ${TGLF(m.masuk)}</div><div class="fs-6">Selesai ${m.selesai ? TGLF(m.selesai) : 'belum ada'}</div><div class="fs-6 fw-semibold mt-1" style="color:${w.text};">Umur ${esc(m.umur)} hari</div></div></div>`;
        }).join('');

        const penjelasan = [
            'Komplain dianggap tepat waktu bila diselesaikan pada hari yang sama dengan hari komplain masuk.',
            'Persentase tepat waktu = komplain tepat waktu dibagi seluruh komplain tahun ' + tahun + ', dikali 100%.',
            'Komplain yang belum punya tanggal selesai dihitung belum tepat waktu, dan lamanya dihitung sampai hari ini.',
            tercapai ? 'Target sudah tercapai.' : 'Perlu sekitar ' + (Number(d.kurang_tepat) || 0) + ' komplain baru yang selesai tepat waktu agar target tercapai.'
        ].map(x => `<li class="mb-2">${esc(x)}</li>`).join('');

        const totalMasalah = Number(d.total_masalah) || 0;

        return `<div class="mt-4">
            <div class="bg-white border rounded-4 p-4 p-lg-5 mb-4" style="border-top:8px solid ${c.solid}!important;">
                <div class="d-flex align-items-center gap-4 flex-wrap mb-4">
                    ${hurufGrade(c, 104)}
                    <div class="flex-grow-1">
                        <div class="fs-5 fw-semibold text-muted">Ketepatan Penanganan Komplain ${tahun}</div>
                        <div class="display-4 fw-bold" style="color:${c.text};">${pT.toFixed(1)}% <span class="fs-4 text-muted">dari target ${target}%</span></div>
                    </div>
                    <div class="fs-5">
                        <div><b>${total}</b> komplain masuk</div>
                        <div>Rata-rata selesai <b>${Number(d.rata_durasi || 0).toFixed(1)}</b> hari</div>
                        <div>Tercepat <b>${esc(d.tercepat)}</b> hari, terlama <b>${esc(d.terlama)}</b> hari</div>
                    </div>
                </div>
                <div class="position-relative" style="height:34px;">
                    <div class="d-flex overflow-hidden h-100" style="border-radius:12px;">
                        <div style="width:${pT}%;background:${cT.solid};"></div><div style="width:${pL}%;background:${cL.solid};"></div><div style="width:${pB}%;background:${cB.solid};"></div>
                    </div>
                    <div style="position:absolute;top:-8px;bottom:-8px;left:${Math.min(100, target)}%;border-left:4px dashed ${c.text};"></div>
                </div>
                <div class="d-flex justify-content-between fs-5 mt-3"><span style="color:${cT.text};"><b>${tepat}</b> tepat waktu</span><span style="color:${cL.text};"><b>${terlambat}</b> terlambat</span><span style="color:${cB.text};"><b>${belum}</b> belum selesai</span></div>
            </div>
            ${judulBagian('Ketepatan Tiap Bulan', 'Warna mengikuti grade dari persentase tepat waktu terhadap target.')}
            <div class="row g-3 mb-4">${heat}</div>
            <div class="row g-4 mb-4">
                <div class="col-lg-6">${panel(judulBagian('Hari Komplain Masuk', 'Bagian bawah = tepat waktu, bagian atas = tidak tepat waktu.') + `<div class="d-flex align-items-end gap-2">${kolomHari}</div>`)}</div>
                <div class="col-lg-6">${panel(judulBagian('Lama Penyelesaian') + baris)}</div>
            </div>
            ${judulBagian('Komplain yang Perlu Perhatian', totalMasalah > 30 ? 'Menampilkan 30 dari ' + totalMasalah + ' komplain, paling lama di atas.' : 'Seluruh komplain yang belum tepat waktu (' + totalMasalah + '), paling lama di atas.')}
            <div class="row g-3 mb-4" style="max-height:520px;overflow:auto;">${tiket || '<div class="col-12 fs-6 text-muted">Semua komplain selesai tepat waktu.</div>'}</div>
            <details class="bg-white border rounded-4 p-4"><summary class="fs-5 fw-semibold" style="cursor:pointer;">Cara membaca angka ini</summary><ul class="fs-6 mt-3 mb-0 ps-3">${penjelasan}</ul></details>
        </div>`;
    }

    function pemasukanBersihHtml(dd, mode) {
        const bulanIndo = BULAN;
        const previousData = dd.previous_quarter?.data || [];
        const dl = (p) => (mode === 'index' ? `download="${p ? 'true' : 'false'}"` : (p ? 'download' : ''));
        const IC = mode === 'index' ? 'menu-icon ' : '';
        return `<div class="mt-4"><div class="row g-4">${previousData.map((item, index) => `<div class="col-12 col-md-6 col-lg-4"><div class="card border-0 shadow-sm h-100 quarter-card"><div class="card-body d-flex flex-column p-4"><div class="d-flex justify-content-between align-items-start mb-3"><div><h6 class="fw-semibold text-muted mb-1">Periode</h6><h5 class="fw-bold mb-0">${bulanIndo[(item.month || 1) - 1] ?? '-'}</h5></div><span class="badge rounded-pill bg-${item.color || 'secondary'} bg-opacity-10 text-${item.color || 'secondary'} px-3 py-2">Laporan</span></div><div class="mb-3"><h3 class="fw-bold text-dark mb-0">Rp ${item.nilai ? Number(item.nilai).toLocaleString('id-ID') : '-'}</h3><small class="text-muted">Total Pemasukan</small></div><div class="flex-grow-1"><p class="text-muted small mb-2 description-text" id="desc-${index}">${item.description ?? '-'}</p>${(item.description && item.description.length > 100) ? `<button class="btn btn-sm btn-link p-0 text-primary btn-toggle-desc" data-target="desc-${index}">Lihat Selengkapnya</button>` : ''}</div><div class="d-flex justify-content-end align-items-center mt-4"><a href="${storage(mode, item.file_paths)}" class="btn btn-sm btn-dark d-flex align-items-center gap-2" ${dl(item.file_paths)}><i class="${IC}fa-solid fa-download"></i> Download</a></div></div></div></div>`).join('')}</div></div><style>.quarter-card { border-radius: 16px; transition: all 0.25s ease; background: #ffffff; }.quarter-card:hover { transform: translateY(-6px) scale(1.01); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }.quarter-card h3 { letter-spacing: 0.5px; }.quarter-card .badge { font-size: 12px; font-weight: 500; }.description-text { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }.description-text.expanded { -webkit-line-clamp: unset; overflow: visible; }.quarter-card .btn { border-radius: 8px; font-size: 13px; }</style>`;
    }

    // Kartu lama (Top/Lowest Performer, status Trend) dihapus untuk KPI yang sudah punya analisis.
    // Jika dd.analisis ada, seluruh tampilan diambil alih oleh analisisGmKepuasan.
    function kepuasanHtml(dd) {
        const item = dd || {};
        if (item.analisis) return '';
        return `<div class="row g-4 mt-1"><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">RINGKASAN</h6><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Feedback</span><span class="fw-bold">${item.total_feedback ?? 0}</span></div><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Sesi</span><span class="fw-bold">${item.total_sessions ?? 0}</span></div><div class="d-flex justify-content-between"><span class="text-muted">Prediksi</span><span class="fw-bold text-primary">${item.prediction ?? 0}</span></div></div></div></div><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">STATUS</h6><div class="mb-2"><span class="badge bg-${item.trend === 'up' ? 'success' : (item.trend === 'down' ? 'danger' : 'secondary')}">Trend: ${item.trend || '-'} (${f1(item.trend_value)})</span></div><div class="mb-2"><span class="badge bg-${item.consistency === 'stable' ? 'success' : 'warning'}">Konsistensi: ${item.consistency || '-'}</span></div><div><span class="badge bg-${item.target_status === 'on_track' ? 'success' : (item.target_status === 'at_risk' ? 'warning' : 'danger')}">Target: ${item.target_status || '-'}</span></div></div></div></div><div class="col-12"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">KATEGORI PENILAIAN</h6><div class="row text-center">${Object.entries(item.category_scores || {}).map(([key, val]) => `<div class="col"><div class="p-2 border rounded-3"><small class="text-muted d-block">${key}</small><h5 class="fw-bold mb-0">${val ?? 0}</h5></div></div>`).join('')}</div></div></div></div><div class="col-12"><div class="alert alert-info rounded-4 shadow-sm mb-0"><i class="fa-solid fa-lightbulb me-2"></i>${item.insight ?? '-'}</div></div></div>`;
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
        const bulanBerjalan = bulan.filter(b => b.bulan <= keyIni);
        const rataBulan = bulanBerjalan.length ? internal / bulanBerjalan.length : 0;
        const urut = [...bulanBerjalan].sort((a, b) => b.internal - a.internal);
        const tertinggi = urut[0];
        const terendah = urut[urut.length - 1];
        const maxBulan = Math.max(1, ...bulan.map(b => b.internal + b.freelance));
        const maxInstruktur = Math.max(1, ...instruktur.map(i => i.jumlah));
        const targetBulanan = target / 12;

        const stat = (label, nilai, sub, warna) => `
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3 bg-white border h-100">
                    <div class="text-muted small mb-1">${label}</div>
                    <div class="fs-3 fw-bold text-${warna}">${nilai}</div>
                    <div class="text-muted small">${sub}</div>
                </div>
            </div>`;

        const barisBulan = bulan.map(b => {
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
        }).join('');

        const barisInstruktur = instruktur.map((i, idx) => `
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
            </tr>`).join('');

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
                    ${stat('Instruktur Terlibat', instruktur.filter(i => i.jumlah > 0).length, `Dari ${instruktur.length} peserta target`, 'warning')}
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
            gagal: ['bg-danger', 'Gagal']
        };
        const badge = (s) => {
            const [cls, label] = statusMap[s] || ['bg-secondary', '-'];
            return `<span class="badge ${cls}">${label}</span>`;
        };
        const selisihCls = (n) => (n < 0 ? 'text-danger' : 'text-success');

        const rows = (kontribusi.rows || []).map((r, i) => `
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
            </tr>`).join('');

        const t = kontribusi.total;
        const footer = t ? `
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
            </tfoot>` : '';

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

    // Pengganti "Top 3 hari tertinggi": bulan terakhir, perubahan vs bulan sebelumnya,
    // rata-rata per bulan, dan jumlah bulan yang terisi.
    function ringkasanBulan(monthlyData, rupiah) {
        const keys = Object.keys(monthlyData || {}).filter(k => k).sort();
        if (!keys.length) return '<div class="small text-muted">Belum ada data bulanan.</div>';
        const val = (k) => Number(monthlyData[k]) || 0;
        const last = keys[keys.length - 1];
        const prev = keys.length > 1 ? keys[keys.length - 2] : null;
        const total = keys.reduce((s, k) => s + val(k), 0);
        const rata = total / keys.length;
        const mom = prev && val(prev) > 0 ? ((val(last) - val(prev)) / val(prev)) * 100 : null;
        const momTeks = mom === null ? '-' : (mom >= 0 ? '+' : '') + mom.toFixed(1).replace('.', ',') + '%';
        const momWarna = mom === null ? '#475569' : (mom >= 0 ? '#4338ca' : '#be123c');
        const baris = [
            ['Perubahan vs bulan sebelumnya', `<span class="fw-bold" style="color:${momWarna};">${momTeks}</span>`],
            ['Rata-rata per bulan', `<span class="fw-semibold">${rupiah(rata)}</span>`],
            ['Bulan yang sudah terisi', `<span class="fw-semibold">${keys.length} bulan</span>`],
            ['Posisi bulan terakhir vs rata-rata', `<span class="fw-semibold">${rata > 0 ? ((val(last) / rata) * 100).toFixed(0) + '%' : '-'}</span>`]
        ];
        return baris.map(r => `<div class="d-flex justify-content-between align-items-center py-2 border-bottom small"><span class="text-muted">${r[0]}</span>${r[1]}</div>`).join('');
    }

    function rupiahSummaryHtml(data, dd, mode, karyawanList) {
        const rupiah = rp(mode);
        const monthlyData = dd.monthly_data || {};

        const monthKeys = Object.keys(monthlyData).filter(k => k).sort();
        const keyTerakhir = monthKeys.length > 0 ? monthKeys[monthKeys.length - 1] : null;
        const nilaiTerakhir = keyTerakhir ? (Number(monthlyData[keyTerakhir]) || 0) : 0;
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
        const keys = Object.keys(monthly).filter(k => k).sort();
        if (!keys.length) return `<div class="mb-3"><h6 class="fw-semibold text-primary mb-1"><i class="fa-solid fa-wallet me-2"></i>${esc(data.judul)}</h6></div><div class="small text-muted">Belum ada data bulanan.</div>`;

        const a = (dd.analisis && dd.analisis.data) ? dd.analisis.data : {};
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
        const dibawah = keys.filter(k => val(k) < jatah).length;
        const orang = karyawanList[0] || null;

        const chart = batang(nilai.map((v, i) => ({
            label: BULAN[i].slice(0, 3),
            tampil: v > 0 ? RPS(v) : '-',
            frac: v / maxB,
            warna: v === 0 ? 'transparent' : (target > 0 && v < jatah ? RED_S : IND_S),
            tip: BULAN[i] + ': ' + RPF(v)
        })), 90, target > 0 ? Math.min(1, jatah / maxB) : null);

        const baris = (label, nilaiHtml) => `<div class="d-flex justify-content-between align-items-center py-2 border-bottom small"><span class="text-muted">${label}</span><span class="fw-semibold text-end">${nilaiHtml}</span></div>`;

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
                        ${dataInovasi.length
                            ? dataInovasi.map(inovasi => `
                                <tr>
                                    <td class="fw-semibold">${inovasi.judul ?? '-'}</td>
                                    <td>${inovasi.deskripsi ?? '-'}</td>
                                </tr>`).join('')
                            : `<tr><td colspan="2" class="text-center text-muted">Tidak ada data inovasi</td></tr>`}
                    </tbody>
                </table>
            </div>`;
    }

    function laporanHtml(dd, mode) {
        const bulanIndo = ['', ...BULAN];
        const IC = mode === 'index' ? 'menu-icon ' : '';
        const analisaData = dd.analisa_data || [];
        return `<div class="row g-4">${analisaData.map(item => {
            const fileUrl = mode === 'index'
                ? (item.file_paths ? global.KPI_CONFIG.storageBase + '/' + item.file_paths : '#')
                : storage(mode, item.file_paths);
            return `<div class="col-md-4 mt-5"><div class="card border-0 shadow-sm h-100"><div class="mb-2 p-3"><h5 class="fw-bold text-primary mb-1">${bulanIndo[item.month] || '-'}</h5><small class="text-muted">Laporan Analisis Bulanan</small></div><div class="card-body d-flex flex-column" style="overflow-y: scroll; max-height: 280px;"><div class="mb-3"><p class="mb-0" style="text-align: justify;">${item.description || ''}</p></div></div><div class="mt-auto p-3"><a href="${fileUrl}" class="btn btn-sm btn-outline-primary w-100" ${item.file_paths ? 'download' : ''}><i class="${IC}fa-solid fa-file-alt"></i></a></div></div></div>`;
        }).join('')}</div>`;
    }

    // Top/Lowest Division dihapus. Bila dd.analisis ada, tampilan diambil alih analisisGmPerformaDepartemen.
    function performaHtml(dd) {
        const item = dd || {};
        if (item.analisis) return '';
        const trend = item.trend ?? 'stable';
        const trendValue = item.trend_value ?? 0;
        const consistency = item.consistency ?? 'stable';
        const targetStatus = item.target_status ?? 'behind';
        const trendColor = trend === 'up' ? 'success' : (trend === 'down' ? 'danger' : 'secondary');
        const consistencyColor = consistency === 'stable' ? 'success' : 'warning';
        const targetColor = targetStatus === 'on_track' ? 'success' : (targetStatus === 'at_risk' ? 'warning' : 'danger');
        const divisionHtml = Object.entries(item.division_breakdown || {}).map(([div, val]) => `<div class="col mb-3"><div class="p-2 border rounded-3"><small class="text-muted d-block">${div}</small><h5 class="fw-bold mb-0">${f1(val)}%</h5></div></div>`).join('');
        const riskHtml = (item.risk_divisions && item.risk_divisions.length > 0) ? `<div class="col-6"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><h6 class="fw-semibold text-danger mb-3">DIVISI BERISIKO</h6><div class="row">${item.risk_divisions.map(risk => `<div class="col mb-2"><div class="p-2 border rounded-3 text-center"><small class="text-muted d-block">${risk.name || '-'}</small><span class="fw-bold text-danger">${f1(risk.value)}%</span></div></div>`).join('')}</div></div></div></div>` : '';
        return `<div class="row g-4 mt-1"><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">RINGKASAN</h6><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total KPI</span><span class="fw-bold">${item.total_kpi ?? 0}</span></div><div class="d-flex justify-content-between mb-2"><span class="text-muted">Total Divisi</span><span class="fw-bold">${item.total_division ?? 0}</span></div><div class="d-flex justify-content-between"><span class="text-muted">Progress</span><span class="fw-bold text-primary">${f1(item.progress)}%</span></div></div></div></div><div class="col-lg-6"><div class="card shadow-sm border-0 rounded-4 h-100"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">STATUS</h6><div class="mb-2"><span class="badge bg-${trendColor}">Trend: ${trend} (${f1(trendValue)})</span></div><div class="mb-2"><span class="badge bg-${consistencyColor}">Konsistensi: ${consistency}</span></div><div><span class="badge bg-${targetColor}">Target: ${targetStatus}</span></div></div></div></div><div class="col-6"><div class="card shadow-sm border-0 rounded-4"><div class="card-body"><h6 class="fw-semibold text-secondary mb-3">BREAKDOWN DIVISI</h6><div class="row text-center">${divisionHtml}</div></div></div></div>${riskHtml}<div class="col-12"><div class="alert alert-info rounded-4 shadow-sm mb-0"><i class="fa-solid fa-lightbulb me-2"></i>${item.insight ?? '-'}</div></div></div>`;
    }

    function buildGapKompetensiForm(data, canEdit, csrfToken) {
        const list = Array.isArray(data.karyawan) ? data.karyawan : [];
        const disabledAttr = canEdit ? '' : 'disabled';
        const targetGap = Number(data.nilai_target ?? 0);

        const rows = list.map((item, i) => {
            const skala = item.skala_kemampuan ?? null;

            let badge;
            if (skala === null) {
                badge = '<span class="badge bg-secondary">Belum dinilai</span>';
            } else {
                const gapIndividu = Math.max(0, 100 - (Number(skala) * 10));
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
        }).join('');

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
            const canEdit = mode === 'index'
                ? data.can_edit === true
                : (data.can_edit ?? ((global.KPI_CONFIG?.userJabatan || '').toLowerCase().trim() === 'koordinator itsm'));
            return buildGapKompetensiForm(data, canEdit, global.KPI_CONFIG.csrfToken);
        }
        if (mode === 'personal' && isPesertaPuas) return pesertaPuas;
        return genericStatisticHtml(cond);
    }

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
            NAMA_HARI.forEach(h => { cellsHtml += `<div class="kal-header">${h}</div>`; });
            for (let i = 0; i < firstDayOfWeek; i++) { cellsHtml += `<div class="kal-cell kal-empty"></div>`; }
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
            const instruktur = global.__instrukturData.find(i => i.id == instrukturId);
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
            if (prevBtn) prevBtn.disabled = (totalBulan <= 1);
            if (nextBtn) nextBtn.disabled = (totalBulan <= 1);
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
                                ${cutiEntries.map(([tgl, dt]) => `
                                    <tr>
                                        <td class="small">${new Date(tgl).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
                                        <td class="small">${dt.tipe || '-'}</td>
                                        <td class="small">${dt.alasan || '-'}</td>
                                    </tr>`).join('')}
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
                        ${liburEntries.map(([tgl, ket]) => `
                            <div class="col-md-6">
                                <div class="small p-2 bg-danger bg-opacity-10 rounded">
                                    <strong>${new Date(tgl).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</strong>
                                    <div class="text-muted">${ket}</div>
                                </div>
                            </div>`).join('')}
                    </div>
                </div>`;
        }

        let accordionItems = '';
        instrukturDetails.forEach((instruktur, idx) => {
            const persentaseColor = instruktur.persentase >= 100 ? 'success' : (instruktur.persentase >= 75 ? 'warning' : 'danger');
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

    function buildPesertaPuasContent(data) {
        const d = data.data_detail || {};
        const s = d.feedback_summary;

        if (!s) {
            return `<div class="alert alert-secondary mt-4 mb-0 small">Belum ada penilaian dari peserta untuk tahun ini.</div>`;
        }

        const thr = s.threshold ?? 3.5;
        const target = Number(s.target ?? data.nilai_target ?? 0);
        const total = s.total || 0;
        const puas = s.puas || 0;
        const tidak = s.tidak_puas || 0;
        const prog = Number(d.progress || 0);
        const qa = d.question_averages || [];
        const ms = d.monthly_summary || [];
        const kategori = d.kategori_summary || [];

        const skala = Number(s.skala_maks || 4);
        const daftarPertanyaan = kategori.map(k => {
            const items = qa.filter(q => q.kategori === k.kategori);
            return `<div class="mb-2"><div class="fw-semibold small">${esc(k.kategori)}</div><ul class="small mb-0 ps-3">${items.map(q => `<li>${esc(q.label)}</li>`).join('')}</ul></div>`;
        }).join('');

        let kurang = 0;
        if (target < 100 && prog < target) {
            kurang = Math.max(0, Math.ceil((target / 100 * total - puas) / (1 - target / 100)));
        }

        const ranked = qa.filter(q => (q.n || 0) > 0).sort((a, b) => b.avg - a.avg);
        const topList = ranked.slice(0, 5);
        const bottomList = [...ranked].reverse().slice(0, 5);

        const mSorted = [...ms].sort((a, b) => b.pct - a.pct);
        const mBest = mSorted[0], mWorst = mSorted[mSorted.length - 1];

        const summaryCard = (view, icon, color, label, value, sub) => `
            <div class="col-6 col-lg">
                <div class="card pp-card border-0 shadow-sm h-100" data-view="${view}" role="button" tabindex="0">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold">${label}</span>
                            <span class="rounded-circle bg-${color} bg-opacity-10 d-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                                <i class="fa-solid ${icon} text-${color}"></i>
                            </span>
                        </div>
                        <div class="fs-3 fw-bold text-${color}">${value}</div>
                        <div class="text-muted small">${sub}</div>
                        <div class="pp-hint small mt-2 text-primary"><i class="fa-solid fa-table me-1"></i>Klik untuk lihat tabel</div>
                    </div>
                </div>
            </div>`;

        const insight = (icon, color, title, text) => `
            <div class="col-md-6 col-xl-3">
                <div class="p-3 rounded-3 border bg-white h-100">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fa-solid ${icon} text-${color} me-2"></i>
                        <span class="small fw-semibold text-muted">${title}</span>
                    </div>
                    <div class="small">${text}</div>
                </div>
            </div>`;

        const rankItem = (q, i, warna, tampilKurang) => {
            const lebar = Math.min(100, Math.max(0, (Number(q.avg) / skala) * 100));
            const jumlahKurang = (Number(q.distribusi?.[1]) || 0) + (Number(q.distribusi?.[2]) || 0);
            return `
                <div class="d-flex align-items-start py-2 ${i > 0 ? 'border-top' : ''}">
                    <span class="badge rounded-pill bg-${warna} me-3 mt-1">${i + 1}</span>
                    <div class="flex-grow-1">
                        <div class="small fw-semibold">${esc(q.label)}</div>
                        <div class="text-muted small mb-1">${esc(q.kategori)}</div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-${warna}" style="width:${lebar}%"></div></div>
                            <small class="fw-bold text-${warna}">${f2(q.avg)}</small>
                        </div>
                        <div class="small text-muted mt-1">${f1(q.pct_tinggi)}% peserta menilai bagus${tampilKurang ? ` &middot; ${jumlahKurang} peserta menilai kurang (nilai 1 atau 2)` : ''}</div>
                    </div>
                </div>`;
        };

        const rankCard = (judul, sub, icon, warna, list, tampilKurang) => `
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <h6 class="fw-semibold mb-1"><i class="fa-solid ${icon} text-${warna} me-2"></i>${judul}</h6>
                        <small class="text-muted d-block mb-2">${sub}</small>
                        ${list.length ? list.map((q, i) => rankItem(q, i, warna, tampilKurang)).join('') : '<div class="text-muted small py-3">Belum ada data.</div>'}
                    </div>
                </div>
            </div>`;

        const statusBox = prog >= target
            ? `<div class="alert alert-success mb-0 small"><i class="fa-solid fa-circle-check me-1"></i>Target <strong>${target}%</strong> tercapai (lebih tinggi <strong>${f1(prog - target)}%</strong> dari target).</div>`
            : `<div class="alert alert-warning mb-0 small"><i class="fa-solid fa-triangle-exclamation me-1"></i>Target <strong>${target}%</strong> belum tercapai (kurang <strong>${f1(target - prog)}%</strong>).
               Perlu sekitar <strong>${kurang}</strong> peserta puas tambahan agar target tercapai.</div>`;

        const kategoriText = kategori.length
            ? kategori.map(k => `${esc(k.kategori)}: <strong>${f2(k.avg)}</strong>`).join('<br>')
            : '-';

        return `
        <div class="mt-4" id="ppWrapper">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-semibold mb-0"><i class="fa-solid fa-face-smile me-2 text-primary"></i>Ringkasan Penilaian Peserta Tahun ${esc(s.tahun ?? '')}</h6>
                    <small class="text-muted">Peserta dianggap puas bila nilai rata-ratanya ${thr} ke atas (nilai terbaik adalah ${skala})</small>
                </div>
            </div>

            <div class="row g-3 mb-4">
                ${summaryCard('total', 'fa-comments', 'primary', 'Jumlah Peserta Menilai', total, 'Seluruh peserta tahun ini')}
                ${summaryCard('puas', 'fa-thumbs-up', 'success', `Peserta Puas`, puas, `${total ? f1(puas / total * 100) : '0.0'}% dari seluruh peserta`)}
                ${summaryCard('tidak', 'fa-thumbs-down', 'danger', `Peserta Belum Puas`, tidak, `${total ? f1(tidak / total * 100) : '0.0'}% dari seluruh peserta`)}
                ${summaryCard('question', 'fa-list-check', 'info', 'Nilai Tiap Pertanyaan', f2(s.avg_overall), `Nilai rata-rata dari ${skala} &middot; ${qa.length} pertanyaan`)}
                ${summaryCard('monthly', 'fa-calendar-check', 'warning', 'Ringkasan Tiap Bulan', ms.length + ' bulan', 'Peserta puas dan belum puas')}
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h6 class="fw-semibold mb-0" id="ppTableTitle"></h6>
                        <span class="badge bg-secondary" id="ppTableCount"></span>
                    </div>
                    <div class="table-responsive" id="ppTableWrap"></div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                ${rankCard('Nilai Tertinggi', '5 pertanyaan yang paling disukai peserta', 'fa-arrow-trend-up', 'success', topList, false)}
                ${rankCard('Perlu Diperbaiki', '5 pertanyaan dengan nilai paling rendah', 'fa-arrow-trend-down', 'danger', bottomList, true)}
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="fa-solid fa-calculator me-2 text-primary"></i>Cara Menghitung</h6>
                    <div class="row g-3">
                        <div class="col-lg-6">
                            <ol class="small mb-0 ps-3">
                                <li class="mb-2">Kami ambil semua penilaian peserta pada tahun <strong>${esc(s.tahun ?? '-')}</strong> (1 Januari sampai 31 Desember).</li>
                                <li class="mb-2">Nilai setiap peserta didapat dengan menjumlahkan nilai dari <strong>${qa.length} pertanyaan</strong> (daftar ada di bawah), lalu dibagi ${qa.length}. Pertanyaan yang tidak diisi dihitung 0.</li>
                                <li class="mb-2">Peserta dianggap <span class="badge bg-success">Puas</span> bila nilainya <strong>${thr} ke atas</strong>, dan <span class="badge bg-danger">Belum Puas</span> bila di bawah ${thr}.</li>
                                <li class="mb-2"><strong>Persentase peserta puas</strong> = jumlah peserta puas &divide; jumlah seluruh peserta &times; 100%.</li>
                                <li class="mb-0"><strong>Selisih dengan target</strong> = persentase peserta puas &minus; target. Bila target sudah tercapai, selisih dianggap 0.</li>
                            </ol>
                        </div>
                        <div class="col-lg-6">
                            <div class="p-3 rounded-3 bg-light h-100">
                                <div class="small text-muted mb-2">Contoh dengan data tahun ini</div>
                                <div class="small">
                                    Persentase puas = ${puas} &divide; ${total} &times; 100 = <strong>${f1(prog)}%</strong><br>
                                    Target = <strong>${target}%</strong><br>
                                    Selisih = ${f1(prog)} &minus; ${target} = <strong>${f1(prog - target)}%</strong>
                                </div>
                                <div class="mt-3">${statusBox}</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="p-3 rounded-3 border">
                                <div class="small fw-semibold mb-2">Pertanyaan yang dinilai</div>
                                ${daftarPertanyaan || '<div class="small text-muted">-</div>'}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                ${insight('fa-building', 'primary', 'Nilai Rata-rata per Kelompok', kategoriText)}
                ${insight('fa-gauge-high', 'warning', 'Rentang Nilai Peserta', `Paling rendah <strong>${f2(s.min_avg)}</strong> &middot; Paling tinggi <strong>${f2(s.max_avg)}</strong><br>Rata-rata <strong>${f2(s.avg_overall)}</strong>`)}
                ${insight('fa-bullseye', 'info', 'Posisi terhadap Target', `Peserta puas <strong>${f1(prog)}%</strong> dari target <strong>${target}%</strong>`)}
                ${insight('fa-users', 'secondary', 'Rata-rata Peserta per Bulan', ms.length ? `<strong>${f1(total / ms.length)}</strong> peserta mengisi penilaian tiap bulan` : '-')}
                ${insight('fa-calendar-plus', 'success', 'Bulan Terbaik', mBest ? `<strong>${namaBulan(mBest.bulan)}</strong> &ndash; ${f1(mBest.pct)}% puas (${mBest.puas} dari ${mBest.total} peserta)` : '-')}
                ${insight('fa-calendar-minus', 'danger', 'Bulan Terendah', mWorst ? `<strong>${namaBulan(mWorst.bulan)}</strong> &ndash; ${f1(mWorst.pct)}% puas (${mWorst.puas} dari ${mWorst.total} peserta)` : '-')}
            </div>

            <div class="row g-4 mb-2">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
                        <h6 class="fw-semibold mb-3">Nilai Rata-rata Tiap Pertanyaan</h6>
                        <div style="height:340px"><canvas id="ppChartQuestion"></canvas></div>
                    </div></div>
                </div>
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
                        <h6 class="fw-semibold mb-3">Sebaran Nilai Peserta</h6>
                        <div style="height:340px"><canvas id="ppChartDist"></canvas></div>
                    </div></div>
                </div>
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4"><div class="card-body">
                        <h6 class="fw-semibold mb-3">Perkembangan Tiap Bulan: Peserta Puas dan Belum Puas</h6>
                        <div style="height:300px"><canvas id="ppChartMonthly"></canvas></div>
                    </div></div>
                </div>
            </div>
        </div>
        <style>
            .pp-card { border-radius: 14px; cursor: pointer; transition: all .2s ease; border: 2px solid transparent !important; }
            .pp-card:hover { transform: translateY(-4px); box-shadow: 0 10px 25px rgba(0,0,0,.1) !important; }
            .pp-card.active { border-color: #4e73df !important; background: #f4f7ff; }
            .pp-card:not(.active) .pp-hint { opacity: .6; }
            .pp-card.active .pp-hint { display: none; }
        </style>`;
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

        const ACCENT = '#6366f1', ACCENT_SOFT = 'rgba(99,102,241,.78)';
        const MUTED = '#e2e8f0', BAD = 'rgba(244,63,94,.8)';

        const potong = (t, n) => potongTeks(t, n);

        const badgeStatus = (puas) => puas
            ? '<span class="badge bg-success">Puas</span>'
            : '<span class="badge bg-danger">Belum Puas</span>';
        const avgCell = (v) => `<strong class="${v >= thr ? 'text-success' : 'text-danger'}">${f2(v)}</strong>`;

        const questionColumns = codes.map(c => {
            const q = qa.find(x => x.kode === c);
            const full = q ? q.label : c;
            return {
                title: `<span style="display:inline-block;white-space:normal;min-width:150px;">${esc(full)}</span>`,
                className: 'text-center'
            };
        });

        const feedbackCols = [
            { title: 'No' },
            { title: 'Tanggal' },
            ...questionColumns,
            { title: 'Nilai Rata-rata', className: 'text-center' },
            { title: 'Status', className: 'text-center' },
            { title: 'Komentar' }
        ];
        const toFeedbackData = (list) => list.map((r, i) => [
            i + 1,
            r.tanggal,
            ...r.scores.map(v => v === null ? '<span class="text-muted">-</span>' : String(Number(v))),
            avgCell(r.avg),
            badgeStatus(r.puas),
            r.komentar ? `<small>${esc(r.komentar)}</small>` : '<span class="text-muted">-</span>'
        ]);

        const views = {
            total: {
                title: '<i class="fa-solid fa-comments text-primary me-2"></i>Semua Penilaian Peserta',
                columns: feedbackCols,
                data: () => toFeedbackData(rows)
            },
            puas: {
                title: `<i class="fa-solid fa-thumbs-up text-success me-2"></i>Peserta Puas (nilai ${thr} ke atas)`,
                columns: feedbackCols,
                data: () => toFeedbackData(rows.filter(r => r.puas))
            },
            tidak: {
                title: `<i class="fa-solid fa-thumbs-down text-danger me-2"></i>Peserta Belum Puas (nilai di bawah ${thr})`,
                columns: feedbackCols,
                data: () => toFeedbackData(rows.filter(r => !r.puas))
            },
            question: {
                title: '<i class="fa-solid fa-list-check text-info me-2"></i>Nilai Rata-rata Tiap Pertanyaan',
                columns: [
                    { title: 'Kelompok' },
                    { title: 'Pertanyaan' },
                    { title: 'Nilai Rata-rata', className: 'text-center' },
                    { title: 'Nilai Terendah', className: 'text-center' },
                    { title: 'Nilai Tertinggi', className: 'text-center' },
                    { title: 'Jumlah Peserta yang Menjawab', className: 'text-center' },
                    { title: `% Peserta Menilai Bagus (${thr} ke atas)`, className: 'text-center' },
                    { title: 'Status', className: 'text-center' }
                ],
                data: () => qa.map(q => [
                    esc(q.kategori), esc(q.label),
                    avgCell(q.avg), q.min, q.max, q.n ?? '-', f1(q.pct_tinggi) + '%', badgeStatus(q.avg >= thr)
                ])
            },
            monthly: {
                title: '<i class="fa-solid fa-calendar-check text-warning me-2"></i>Ringkasan Tiap Bulan',
                columns: [
                    { title: 'Bulan' },
                    { title: 'Jumlah Peserta', className: 'text-center' },
                    { title: 'Peserta Puas', className: 'text-center' },
                    { title: 'Peserta Belum Puas', className: 'text-center' },
                    { title: 'Nilai Rata-rata', className: 'text-center' },
                    { title: '% Peserta Puas', className: 'text-center' }
                ],
                data: () => ms.map(m => [
                    `<strong>${namaBulan(m.bulan)}</strong>`,
                    m.total,
                    `<span class="text-success fw-semibold">${m.puas}</span>`,
                    `<span class="text-danger fw-semibold">${m.tidak}</span>`,
                    avgCell(m.avg),
                    `<div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar ${m.pct >= (s.target || 0) ? 'bg-success' : 'bg-warning'}" style="width:${m.pct}%"></div></div><small class="fw-semibold">${f1(m.pct)}%</small></div>`
                ])
            }
        };

        function renderView(key) {
            const v = views[key];
            if (!v) return;

            if ($.fn.DataTable.isDataTable('#ppTable')) $('#ppTable').DataTable().destroy();
            $('#ppTableWrap').html('<table id="ppTable" class="table table-sm table-hover table-bordered align-middle w-100"></table>');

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
                    paginate: { next: 'Selanjutnya', previous: 'Sebelumnya' }
                }
            });
            setTimeout(() => dt.columns.adjust(), 50);

            $('.pp-card').removeClass('active');
            $(`.pp-card[data-view="${key}"]`).addClass('active');
        }

        $('#bodyContentDetailTarget').off('click.pp keydown.pp')
            .on('click.pp', '.pp-card', function () { renderView($(this).data('view')); })
            .on('keydown.pp', '.pp-card', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); renderView($(this).data('view')); }
            });

        renderView('total');

        if (typeof Chart === 'undefined') return;

        const cq = document.getElementById('ppChartQuestion');
        if (cq) {
            new Chart(cq, {
                type: 'bar',
                data: {
                    labels: qa.map(q => potong(q.label, 32)),
                    datasets: [{ label: 'Nilai rata-rata', data: qa.map(q => q.avg), backgroundColor: qa.map(q => q.avg >= thr ? ACCENT_SOFT : BAD), borderRadius: 6 }]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { title: (i) => qa[i[0].dataIndex].label } }
                    },
                    scales: { x: { min: 0, max: 4 } }
                }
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
                    datasets: [{ label: 'Jumlah Peserta', data: Object.values(dist), backgroundColor: labels.map(l => (l.startsWith('3.5') || l === '4.0') ? ACCENT_SOFT : MUTED), borderRadius: 6 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        const cm = document.getElementById('ppChartMonthly');
        if (cm) {
            new Chart(cm, {
                type: 'bar',
                data: {
                    labels: ms.map(m => namaBulan(m.bulan)),
                    datasets: [
                        { label: 'Puas', data: ms.map(m => m.puas), backgroundColor: ACCENT_SOFT, borderRadius: 4, stack: 's' },
                        { label: 'Belum Puas', data: ms.map(m => m.tidak), backgroundColor: MUTED, borderRadius: 4, stack: 's' },
                        { label: '% Peserta Puas', data: ms.map(m => m.pct), type: 'line', borderColor: '#f59e0b', backgroundColor: 'transparent', borderWidth: 3, tension: .35, yAxisID: 'y1', pointRadius: 5, pointBackgroundColor: '#fff', pointBorderColor: '#f59e0b', pointBorderWidth: 2 }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: {
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah peserta' } },
                        y1: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, ticks: { callback: v => v + '%' } },
                        x: { stacked: true }
                    }
                }
            });
        }
    }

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
            pesertaPuas: wrap(pesertaPuas)
        };
    }

    function bindTargetInputs(mode) {
        document.querySelectorAll('.target-input').forEach(input => {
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
                    if (!idDetailPerson) { el.classList.add('is-invalid'); return; }
                    if (spinner) spinner.style.display = 'inline-block';
                    el.disabled = true;
                    $.ajax({
                        url: CFG[mode].updateTargetUrl(),
                        method: 'POST',
                        data: { _token: global.KPI_CONFIG.csrfToken, id_detailPerson: idDetailPerson, kode_karyawan: kodeKaryawan, presentase_kemampuan: newTarget },
                        success: function (response) {
                            if (spinner) spinner.style.display = 'none';
                            el.disabled = false;
                            if (feedback) { feedback.style.display = 'inline-block'; setTimeout(() => { feedback.style.display = 'none'; }, 2000); }
                            el.classList.remove('is-invalid');
                            el.classList.add('is-valid');
                            setTimeout(() => el.classList.remove('is-valid'), 2000);
                            if (response?.data) {
                                const percentageCell = row.querySelector('td:nth-child(5)');
                                const statusCell = row.querySelector('td:nth-child(6)');
                                if (percentageCell && response.data.percentage) percentageCell.innerHTML = `<strong class="${response.data.status === 'achieved' ? 'text-success' : 'text-warning'}">${f1(response.data.percentage)}%</strong>`;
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
                        }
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
        $(document).off('submit', '#formGapKompetensi').on('submit', '#formGapKompetensi', function (e) {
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
                }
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
            const safeValues = (values || []).map(v => Number(v) || 0);
            const maxValue = safeValues.length > 0 ? Math.max(...safeValues) : 100;
            statisticChart = new Chart(statisticCtx, {
                type: 'line',
                data: { labels: labels || [], datasets: [{ label: label || 'Data', data: safeValues, borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,.10)', borderWidth: 3, pointRadius: 4, tension: 0.4, fill: true }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, suggestedMax: maxValue + 3, ticks: { count: 6, precision: 0, callback: v => Math.round(v) } } } }
            });
        };

        const monthLabels = Object.keys(monthlyData).map(namaBulan);
        const monthValues = Object.values(monthlyData).map(v => Number(v) || 0);
        renderStatistic(monthLabels, monthValues, 'Rata-rata');

        $('#filterType').off('change').on('change', function () {
            if (this.value === 'month') {
                $('#filterMonth').removeClass('d-none').empty().append('<option value="">Pilih Bulan</option>');
                Object.keys(dailyData).forEach(monthKey => { if (monthKey) $('#filterMonth').append(`<option value="${monthKey}">${namaBulan(monthKey)}</option>`); });
                if (statisticChart) statisticChart.destroy();
            } else {
                $('#filterMonth').addClass('d-none');
                renderStatistic(monthLabels, monthValues, 'Rata-rata');
            }
        });

        $('#filterMonth').off('change').on('change', function () {
            const selectedMonth = this.value;
            if (!selectedMonth || !dailyData[selectedMonth]) return;
            const dayLabels = Object.keys(dailyData[selectedMonth]).map(d => (d || '').substring(8));
            const dayValues = Object.values(dailyData[selectedMonth]).map(v => Number(v) || 0);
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
            const kategori = Object.keys(g.kategori || {}).map(k => ({ kategori: k, avg: Number(g.kategori[k]) || 0 })).filter(k => k.avg > 0);
            const bulan = Object.keys(g.per_bulan || {}).sort().map(k => {
                const b = g.per_bulan[k];
                return { bulan: k, sesi: b.sesi, puas: b.puas, tidak: b.sesi - b.puas, avg: b.avg, pct: b.sesi > 0 ? (b.puas / b.sesi) * 100 : 0 };
            });

            const badgeStatus = (p) => p ? '<span class="badge bg-success">Puas</span>' : '<span class="badge bg-danger">Belum Puas</span>';
            const avgCell = (v) => `<strong class="${v >= batas ? 'text-success' : 'text-danger'}">${f2(v)}</strong>`;

            const sesiCols = [
                { title: 'No' }, { title: 'Tanggal Kelas' }, { title: 'Materi' }, { title: 'Instruktur' },
                { title: 'Responden', className: 'text-center' },
                { title: 'Nilai Materi', className: 'text-center' }, { title: 'Nilai Pelayanan', className: 'text-center' },
                { title: 'Nilai Fasilitas', className: 'text-center' }, { title: 'Nilai Instruktur', className: 'text-center' },
                { title: 'Nilai Rata-rata', className: 'text-center' }, { title: 'Status', className: 'text-center' }
            ];
            const toSesi = (list) => list.map((r, i) => [
                i + 1, r.tanggal || '-', esc(r.materi), esc(r.instruktur), r.peserta,
                ...KAT.map(k => f2((r.kat || {})[k])), avgCell(r.avg), badgeStatus(r.puas)
            ]);

            const views = {
                total: { title: '<i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Semua Sesi Pelatihan', columns: sesiCols, data: () => toSesi(sesi) },
                puas: { title: `<i class="fa-solid fa-thumbs-up text-success me-2"></i>Sesi Puas (nilai ${NUM(batas)} ke atas)`, columns: sesiCols, data: () => toSesi(sesi.filter(r => r.puas)) },
                tidak: { title: `<i class="fa-solid fa-thumbs-down text-danger me-2"></i>Sesi Belum Puas (nilai di bawah ${NUM(batas)})`, columns: sesiCols, data: () => toSesi(sesi.filter(r => !r.puas)) },
                kategori: {
                    title: '<i class="fa-solid fa-list-check text-info me-2"></i>Nilai Rata-rata Tiap Kategori',
                    columns: [{ title: 'Kategori' }, { title: 'Nilai Rata-rata', className: 'text-center' }, { title: 'Status', className: 'text-center' }],
                    data: () => kategori.map(k => [esc(k.kategori), avgCell(k.avg), badgeStatus(k.avg >= batas)])
                },
                monthly: {
                    title: '<i class="fa-solid fa-calendar-check text-warning me-2"></i>Ringkasan Tiap Bulan',
                    columns: [{ title: 'Bulan' }, { title: 'Jumlah Sesi', className: 'text-center' }, { title: 'Sesi Puas', className: 'text-center' }, { title: 'Sesi Belum Puas', className: 'text-center' }, { title: 'Nilai Rata-rata', className: 'text-center' }, { title: '% Sesi Puas', className: 'text-center' }],
                    data: () => bulan.map(m => [
                        `<strong>${namaBulan(m.bulan)}</strong>`, m.sesi,
                        `<span class="text-success fw-semibold">${m.puas}</span>`, `<span class="text-danger fw-semibold">${m.tidak}</span>`,
                        avgCell(m.avg),
                        `<div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar ${m.pct >= target ? 'bg-success' : 'bg-warning'}" style="width:${m.pct}%"></div></div><small class="fw-semibold">${f1(m.pct)}%</small></div>`
                    ])
                }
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
                    data: rowsData, columns: v.columns, pageLength: 10, lengthChange: false, deferRender: true, scrollX: true,
                    language: { search: 'Cari:', info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data', infoEmpty: 'Tidak ada data', emptyTable: 'Tidak ada data yang tersedia', zeroRecords: 'Data tidak ditemukan', paginate: { next: 'Selanjutnya', previous: 'Sebelumnya' } }
                });
                setTimeout(() => dt.columns.adjust(), 50);
                $('.gk-card').removeClass('active');
                $(`.gk-card[data-view="${key}"]`).addClass('active');
            };

            $('#bodyContentDetailTarget').off('click.gk keydown.gk')
                .on('click.gk', '.gk-card', function () { renderGk($(this).data('view')); })
                .on('keydown.gk', '.gk-card', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); renderGk($(this).data('view')); }
                });
            renderGk('total');

            if (typeof Chart !== 'undefined') {
                const ck = document.getElementById('gkChartKategori');
                if (ck) new Chart(ck, {
                    type: 'bar',
                    data: { labels: kategori.map(k => k.kategori), datasets: [{ label: 'Nilai rata-rata', data: kategori.map(k => k.avg), backgroundColor: kategori.map(k => k.avg >= batas ? IND_S : RED_S), borderRadius: 6 }] },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { min: 0, max: 4 } } }
                });

                const cdt = document.getElementById('gkChartDist');
                if (cdt) {
                    const dist = g.distribusi || {};
                    const labels = Object.keys(dist);
                    new Chart(cdt, {
                        type: 'bar',
                        data: { labels, datasets: [{ label: 'Jumlah Sesi', data: Object.values(dist), backgroundColor: labels.map(l => (l.startsWith('3.5') || l === '4.0') ? IND_S : MUT), borderRadius: 6 }] },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                    });
                }

                const cmo = document.getElementById('gkChartMonthly');
                if (cmo) new Chart(cmo, {
                    type: 'bar',
                    data: {
                        labels: bulan.map(m => namaBulan(m.bulan)),
                        datasets: [
                            { label: 'Puas', data: bulan.map(m => m.puas), backgroundColor: IND_S, borderRadius: 4, stack: 's' },
                            { label: 'Belum Puas', data: bulan.map(m => m.tidak), backgroundColor: MUT, borderRadius: 4, stack: 's' },
                            { label: '% Sesi Puas', data: bulan.map(m => m.pct), type: 'line', borderColor: '#f59e0b', backgroundColor: 'transparent', borderWidth: 3, tension: .35, yAxisID: 'y1', pointRadius: 5, pointBackgroundColor: '#fff', pointBorderColor: '#f59e0b', pointBorderWidth: 2 }
                        ]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah sesi' } },
                            y1: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, ticks: { callback: v => v + '%' } },
                            x: { stacked: true }
                        }
                    }
                });
            }
        }

        const doughnutCtx = document.getElementById('MyChartDoughtnut');
        if (doughnutCtx && typeof Chart !== 'undefined') {
            const existing = Chart.getChart ? Chart.getChart(doughnutCtx) : null;
            if (existing) existing.destroy();
            const pie = dd.pie_chart || { above: 0, below: 0 };
            const labels = dd.is_inverse === true
                ? ['Dalam batas target', 'Melebihi target']
                : ['Above', 'Below'];
            new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{ label: 'Jumlah', data: [pie.above ?? 0, pie.below ?? 0], backgroundColor: ['#6366f1', '#e2e8f0'], hoverOffset: 4 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } } }
            });
        }

        bindTargetInputs(mode);
        bindGapForm();
        bindStatistic(dd);

        document.querySelectorAll('.btn-toggle-desc').forEach(btn => {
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
        initPesertaPuas
    };
})(window);