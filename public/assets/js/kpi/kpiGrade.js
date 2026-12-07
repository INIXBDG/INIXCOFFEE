(function () {
    'use strict';

    const SCALE = [
        { min: 100, grade: 'A', label: 'Sangat Baik',   level: null,       range: '100%',      desc: 'Seluruh target tercapai penuh. Rata-rata capaian semua target mencapai 100%.' },
        { min: 95,  grade: 'B', label: 'Baik',          level: 'High',     range: '95% – 99%', desc: 'Capaian sangat mendekati target penuh. Sedikit lagi menuju grade A.' },
        { min: 90,  grade: 'B', label: 'Baik',          level: 'Mid',      range: '90% – 94%', desc: 'Capaian baik dan stabil, masih ada ruang kecil untuk dioptimalkan.' },
        { min: 85,  grade: 'B', label: 'Baik',          level: 'Standard', range: '85% – 89%', desc: 'Capaian berada di level baik yang standar.' },
        { min: 80,  grade: 'B', label: 'Baik',          level: 'Low',      range: '80% – 84%', desc: 'Capaian baik namun berada di batas bawah kategori Baik. Perlu dijaga agar tidak turun ke Cukup.' },
        { min: 70,  grade: 'C', label: 'Cukup',         level: null,       range: '70% – 79%', desc: 'Capaian cukup. Sebagian target belum terpenuhi dan perlu ditingkatkan.' },
        { min: 60,  grade: 'D', label: 'Kurang',        level: null,       range: '60% – 69%', desc: 'Capaian kurang. Banyak target belum terpenuhi sehingga perlu perhatian dan pendampingan.' },
        { min: 0,   grade: 'E', label: 'Sangat Kurang', level: null,       range: '< 60%',     desc: 'Capaian sangat kurang. Mayoritas target masih jauh dari terpenuhi dan perlu tindak lanjut segera.' }
    ];

    const PALETTE = {
        A: { solid: '#6366f1', soft: '#eef2ff', text: '#4f46e5' },  
        B: { solid: '#818cf8', soft: '#f0f2ff', text: '#5b5fd6' }, 
        C: { solid: '#94a3b8', soft: '#f1f5f9', text: '#475569' },   
        D: { solid: '#f59e0b', soft: '#fef6e7', text: '#a16207' },   
        E: { solid: '#f43f5e', soft: '#fff1f3', text: '#be123c' }    
    };
    const NEUTRAL = { grade: '-', solid: '#cbd5e1', soft: '#f1f5f9', text: '#64748b' };

    function clampScore(score) {
        const v = Math.max(0, Math.min(100, Number(score) || 0));
        return Math.round(v * 10) / 10;
    }
    function rowIndex(score) {
        const value = clampScore(score);
        const i = SCALE.findIndex(r => value >= r.min);
        return i === -1 ? SCALE.length - 1 : i;
    }
    function displayOf(r) {
        return r.grade + ' (' + r.label + (r.level ? ' - ' + r.level : '') + ')';
    }
    function calc(score) {
        const r = SCALE[rowIndex(score)];
        return { grade: r.grade, label: r.label, level: r.level, display: displayOf(r), score: clampScore(score) };
    }
    function color(score) {
        const g = SCALE[rowIndex(score)].grade;
        return Object.assign({ grade: g }, PALETTE[g]);
    }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function injectStyle() {
        if (document.getElementById('kpi-grade-style')) return;
        const style = document.createElement('style');
        style.id = 'kpi-grade-style';
        style.textContent = `
            .kg-A{--kg-c:#4f46e5;--kg-bg:#eef2ff;--kg-bd:#c7d2fe;--kg-dot:#6366f1}
            .kg-B{--kg-c:#5b5fd6;--kg-bg:#f0f2ff;--kg-bd:#d5d9fb;--kg-dot:#818cf8}
            .kg-C{--kg-c:#475569;--kg-bg:#f1f5f9;--kg-bd:#e2e8f0;--kg-dot:#94a3b8}
            .kg-D{--kg-c:#a16207;--kg-bg:#fef6e7;--kg-bd:#fde7b0;--kg-dot:#f59e0b}
            .kg-E{--kg-c:#be123c;--kg-bg:#fff1f3;--kg-bd:#fecdd6;--kg-dot:#f43f5e}
            .kpi-grade-badge{display:inline-flex;align-items:center;justify-content:center;width:1.5rem;height:1.5rem;padding:0;margin-left:.4rem;border-radius:.45rem;border:0;background:var(--kg-bg);color:var(--kg-c);font-size:.75rem;font-weight:700;line-height:1;cursor:pointer;vertical-align:middle;transition:background .12s}
            .kpi-grade-badge:hover{filter:brightness(.96)}
            .kpi-grade-badge:hover{transform:translateY(-1px);box-shadow:0 2px 6px rgba(15,23,42,.15)}
            .kpi-grade-badge:focus-visible{outline:2px solid var(--kg-c);outline-offset:2px}
            .kpi-status-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.2rem .65rem;border-radius:999px;border:0;background:var(--kg-bg);color:var(--kg-c);font-size:.75rem;font-weight:600;white-space:nowrap;cursor:pointer}
            .kpi-status-pill::before{content:"";width:.45rem;height:.45rem;border-radius:50%;background:var(--kg-dot,var(--kg-c))}
            .kpi-grade-info{display:inline-flex;align-items:center;justify-content:center;width:1.3rem;height:1.3rem;margin-left:.4rem;border-radius:50%;border:1px solid #cbd5e1;background:#fff;color:#64748b;font-size:.72rem;font-weight:700;cursor:pointer;vertical-align:middle}
            .kpi-grade-info:hover{background:#f1f5f9}
            .emp-badge{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem}
            .emp-badge .kpi-grade-badge{margin-left:0}
            .kpi-gm .kg-hero{display:flex;align-items:center;gap:1rem;padding:1rem;border-radius:.9rem;background:var(--kg-bg);border:1px solid var(--kg-bd)}
            .kpi-gm .kg-letter{flex:0 0 auto;width:3.4rem;height:3.4rem;border-radius:.9rem;background:#fff;color:var(--kg-c);border:2px solid var(--kg-c);display:flex;align-items:center;justify-content:center;font-size:1.7rem;font-weight:800}
            .kpi-gm .kg-title{font-weight:700;color:#0f172a}
            .kpi-gm .kg-score{color:var(--kg-c);font-weight:600;font-size:.9rem}
            .kpi-gm .kg-meta{color:#64748b;font-size:.8rem;margin-top:.1rem}
            .kpi-gm .kg-desc{margin:1rem 0;color:#334155;font-size:.9rem;line-height:1.55}
            .kpi-gm .kg-scale-title{font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#94a3b8;margin:1rem 0 .4rem}
            .kpi-gm .kg-row{display:flex;align-items:center;gap:.7rem;padding:.4rem .6rem;border-radius:.5rem;font-size:.85rem;color:#475569}
            .kpi-gm .kg-row.is-active{background:#f1f5f9;color:#0f172a;font-weight:600}
            .kpi-gm .kg-row-label{flex:1}
            .kpi-gm .kg-row-label small{color:#94a3b8;font-weight:500}
            .kpi-gm .kg-row-range{font-variant-numeric:tabular-nums;color:#64748b}
            .kpi-gm .kg-chip{width:1.4rem;height:1.4rem;border-radius:.4rem;display:inline-flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;color:var(--kg-c);background:var(--kg-bg);border:1px solid var(--kg-bd)}
            .kpi-gm .kg-rules{margin:0;padding-left:1.1rem;font-size:.82rem;color:#475569;line-height:1.6}
            .kpi-gm .kg-rules li{margin-bottom:.35rem}
            .kpi-gm .kg-note{margin-top:.8rem;font-size:.75rem;color:#94a3b8}
        `;
        document.head.appendChild(style);
    }

    function ensureModal() {
        let el = document.getElementById('kpiGradeModal');
        if (el) return el;
        el = document.createElement('div');
        el.id = 'kpiGradeModal';
        el.className = 'modal fade';
        el.tabIndex = -1;
        el.setAttribute('aria-hidden', 'true');
        el.innerHTML = `
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content kpi-gm">
                    <div class="modal-header border-0 pb-0">
                        <h6 class="modal-title fw-bold">Penjelasan Grade KPI</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body" id="kpiGradeModalBody"></div>
                </div>
            </div>`;
        document.body.appendChild(el);
        return el;
    }

    function rulesHtml() {
        return `
            <div class="kg-scale-title">Apa itu grade?</div>
            <p class="kg-desc" style="margin-top:0">
                Grade adalah huruf <b>A sampai E</b> yang merangkum seberapa jauh target KPI tercapai.
                Semakin dekat capaian ke 100%, semakin baik grade-nya.
            </p>

            <div class="kg-scale-title">Cara membaca tampilan</div>
            <ul class="kg-rules">
                <li><b>Badge huruf</b> (A–E) adalah grade dari angka di sebelahnya. Untuk kartu karyawan, angkanya rata-rata semua target. Untuk satu target, angkanya capaian target itu saja.</li>
                <li><b>Pill status</b> (Selesai, Gagal, Sedang Berjalan, dll.) memakai warna grade yang sama, jadi warna selalu mewakili tingkat capaian.</li>
                <li><b>Warna:</b> ungu untuk A–B (baik), abu-abu untuk C (cukup), kuning untuk D (kurang), merah muda untuk E (sangat kurang). Abu-abu muda berarti belum ada data.</li>
            </ul>

            <div class="kg-scale-title">Cara menghitung capaian</div>
            <ul class="kg-rules">
                <li><b>Target biasa:</b> realisasi ÷ target × 100%, maksimal 100%.<br>
                    Target 30, realisasi 15 → <b>50%</b>. Realisasi 30 atau 31 → <b>100%</b> (kelebihan tidak menambah nilai).</li>
                <li><b>Target batas maksimal</b> (makin kecil makin baik, misalnya gap kompetensi):<br>
                    Target 10, realisasi 8 atau 10 → <b>100%</b>. Realisasi 12 → 10 ÷ 12 × 100 = <b>83,3%</b>.<br>
                    Kalau belum ada penilaian sama sekali, capaian dihitung 0% (belum ada data).</li>
                <li><b>Rata-rata capaian</b> = jumlah capaian semua target ÷ banyak target. Grade karyawan dihitung dari angka ini.</li>
                <li><b>Nilai KPI akhir</b> = 60% Target KPI + 40% Penilaian 360.</li>
                <li><b>Bobot Penilaian 360:</b> GM 35%, Atasan langsung 30%, Rekan satu divisi 20%, Beda divisi 10%, Self appraisal 5%.</li>
            </ul>

            <div class="kg-scale-title">Contoh</div>
            <p class="kg-rules" style="margin:0">
                Seorang karyawan punya 3 target dengan capaian 100%, 80%, dan 60%.
                Rata-ratanya (100 + 80 + 60) ÷ 3 = <b>80%</b>, sehingga grade-nya <b>B (Baik - Low)</b>.
            </p>`;
    }

    function renderBody(score, opt) {
        const hasScore = score !== null && score !== undefined && score !== '' && !isNaN(Number(score));
        const idx = hasScore ? rowIndex(score) : -1;
        const r = hasScore ? SCALE[idx] : null;
        const meta = [opt.nama, opt.total !== '' && opt.total != null ? opt.total + ' target' : null]
            .filter(Boolean).map(esc).join(' · ');
        const label = opt.kind === 'target' ? 'Capaian target ini' : 'Rata-rata capaian';

        const rows = SCALE.map((s, i) => `
            <div class="kg-row ${i === idx ? 'is-active' : ''}">
                <span class="kg-chip kg-${s.grade}">${s.grade}</span>
                <span class="kg-row-label">${s.label}${s.level ? ' <small>· ' + s.level + '</small>' : ''}</span>
                <span class="kg-row-range">${s.range}</span>
            </div>`).join('');

        const hero = hasScore ? `
            <div class="kg-hero kg-${r.grade}">
                <div class="kg-letter">${r.grade}</div>
                <div>
                    <div class="kg-title">${esc(displayOf(r))}</div>
                    <div class="kg-score">${label} ${clampScore(score).toFixed(1)}%</div>
                    ${meta ? `<div class="kg-meta">${meta}</div>` : ''}
                </div>
            </div>
            <p class="kg-desc">${esc(r.desc)}</p>` : '';

        return `${hero}
            <div class="kg-scale-title">Skala grade</div>
            <div class="kg-scale">${rows}</div>
            ${rulesHtml()}
            <div class="kg-note">Warna badge, status, progress bar, dan grafik mengikuti grade di atas. Klik badge atau pill mana pun untuk membuka penjelasan ini.</div>`;
    }

    function showModal(el) {
        if (window.bootstrap && window.bootstrap.Modal) {
            const inst = window.bootstrap.Modal.getInstance(el) || new window.bootstrap.Modal(el, { focus: false });
            el.addEventListener('shown.bs.modal', function lift() {
                el.style.zIndex = 2060;
                const bds = document.querySelectorAll('.modal-backdrop');
                if (bds.length) bds[bds.length - 1].style.zIndex = 2055;
                el.removeEventListener('shown.bs.modal', lift);
            });
            inst.show();
            return;
        }
        el.style.display = 'block';
        el.style.zIndex = 2060;
        el.classList.add('show');
        el.removeAttribute('aria-hidden');
        if (!document.getElementById('kpiGradeBackdrop')) {
            const bd = document.createElement('div');
            bd.id = 'kpiGradeBackdrop';
            bd.className = 'modal-backdrop fade show';
            bd.style.zIndex = 2055;
            bd.addEventListener('click', () => hideModal(el));
            document.body.appendChild(bd);
        }
    }

    function hideModal(el) {
        if (window.bootstrap && window.bootstrap.Modal) {
            const inst = window.bootstrap.Modal.getInstance(el);
            if (inst) { inst.hide(); return; }
        }
        el.classList.remove('show');
        el.style.display = 'none';
        el.setAttribute('aria-hidden', 'true');
        const bd = document.getElementById('kpiGradeBackdrop');
        if (bd) bd.remove();
    }

    function openDetail(score, opt) {
        try {
            injectStyle();
            const el = ensureModal();
            el.querySelector('#kpiGradeModalBody').innerHTML = renderBody(score, opt || {});
            showModal(el);
        } catch (err) {
            console.error('[KpiGrade] gagal membuka modal:', err);
        }
    }

    // Badge huruf (A-E)
    function badge(g, opt) {
        if (!g) return '';
        injectStyle();
        opt = opt || {};
        const r = SCALE[rowIndex(g.score)];
        return `<span role="button" tabindex="0" class="kpi-grade-badge kg-${r.grade}" data-kpi-grade data-score="${esc(g.score)}" data-nama="${esc(opt.nama || '')}" data-total="${opt.total == null ? '' : esc(opt.total)}" data-kind="${esc(opt.kind || '')}" title="Grade ${r.grade}, klik untuk penjelasan" aria-label="Grade ${r.grade}, klik untuk penjelasan">${r.grade}</span>`;    
    }

    // Pill status berwarna grade (untuk "Selesai", "Gagal", "Sedang Berjalan", dst)
    function pill(score, text, opt) {
        injectStyle();
        opt = opt || {};
        const c = opt.neutral ? NEUTRAL : color(score);
        return `<span class="kpi-status-pill" data-kpi-grade data-score="${opt.neutral ? '' : esc(clampScore(score))}" data-nama="${esc(opt.nama || '')}" data-total="${opt.total == null ? '' : esc(opt.total)}" data-kind="${esc(opt.kind || '')}" style="--kg-c:${c.text};--kg-bg:${c.soft};--kg-dot:${c.solid}" title="Klik untuk penjelasan grade">${esc(text)}</span>`;
    }

    // Tombol "?" untuk membuka penjelasan tanpa skor, taruh di judul kartu
    function infoButton() {
        injectStyle();
        return `<button type="button" class="kpi-grade-info" data-kpi-grade data-score="" title="Penjelasan grade KPI" aria-label="Penjelasan grade KPI">?</button>`;
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const el = e.target.closest('[data-kpi-grade][role="button"]');
        if (!el) return;
        e.preventDefault();
        openDetail(el.dataset.score, { nama: el.dataset.nama, total: el.dataset.total, kind: el.dataset.kind });
    });

    window.KpiGrade = { calc, color, badge, pill, infoButton, open: openDetail, scale: SCALE, palette: PALETTE, NEUTRAL };
})();