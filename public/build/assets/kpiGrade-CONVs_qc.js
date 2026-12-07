(function(){const r=[{min:100,grade:"A",label:"Sangat Baik",level:null,range:"100%",desc:"Seluruh target tercapai penuh. Rata-rata capaian semua target mencapai 100%."},{min:95,grade:"B",label:"Baik",level:"High",range:"95% – 99%",desc:"Capaian sangat mendekati target penuh. Sedikit lagi menuju grade A."},{min:90,grade:"B",label:"Baik",level:"Mid",range:"90% – 94%",desc:"Capaian baik dan stabil, masih ada ruang kecil untuk dioptimalkan."},{min:85,grade:"B",label:"Baik",level:"Standard",range:"85% – 89%",desc:"Capaian berada di level baik yang standar."},{min:80,grade:"B",label:"Baik",level:"Low",range:"80% – 84%",desc:"Capaian baik namun berada di batas bawah kategori Baik. Perlu dijaga agar tidak turun ke Cukup."},{min:70,grade:"C",label:"Cukup",level:null,range:"70% – 79%",desc:"Capaian cukup. Sebagian target belum terpenuhi dan perlu ditingkatkan."},{min:60,grade:"D",label:"Kurang",level:null,range:"60% – 69%",desc:"Capaian kurang. Banyak target belum terpenuhi sehingga perlu perhatian dan pendampingan."},{min:0,grade:"E",label:"Sangat Kurang",level:null,range:"< 60%",desc:"Capaian sangat kurang. Mayoritas target masih jauh dari terpenuhi dan perlu tindak lanjut segera."}],c={A:{solid:"#6366f1",soft:"#eef2ff",text:"#4f46e5"},B:{solid:"#818cf8",soft:"#f0f2ff",text:"#5b5fd6"},C:{solid:"#94a3b8",soft:"#f1f5f9",text:"#475569"},D:{solid:"#f59e0b",soft:"#fef6e7",text:"#a16207"},E:{solid:"#f43f5e",soft:"#fff1f3",text:"#be123c"}},k={grade:"-",solid:"#cbd5e1",soft:"#f1f5f9",text:"#64748b"};function d(a){const e=Math.max(0,Math.min(100,Number(a)||0));return Math.round(e*10)/10}function s(a){const e=d(a),t=r.findIndex(n=>e>=n.min);return t===-1?r.length-1:t}function u(a){return a.grade+" ("+a.label+(a.level?" - "+a.level:"")+")"}function f(a){const e=r[s(a)];return{grade:e.grade,label:e.label,level:e.level,display:u(e),score:d(a)}}function m(a){const e=r[s(a)].grade;return Object.assign({grade:e},c[e])}function i(a){return String(a??"").replace(/[&<>"']/g,e=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"})[e])}function o(){if(document.getElementById("kpi-grade-style"))return;const a=document.createElement("style");a.id="kpi-grade-style",a.textContent=`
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
        `,document.head.appendChild(a)}function h(){let a=document.getElementById("kpiGradeModal");return a||(a=document.createElement("div"),a.id="kpiGradeModal",a.className="modal fade",a.tabIndex=-1,a.setAttribute("aria-hidden","true"),a.innerHTML=`
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content kpi-gm">
                    <div class="modal-header border-0 pb-0">
                        <h6 class="modal-title fw-bold">Penjelasan Grade KPI</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body" id="kpiGradeModalBody"></div>
                </div>
            </div>`,document.body.appendChild(a),a)}function v(){return`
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
            </p>`}function w(a,e){const t=a!=null&&a!==""&&!isNaN(Number(a)),n=t?s(a):-1,g=t?r[n]:null,p=[e.nama,e.total!==""&&e.total!=null?e.total+" target":null].filter(Boolean).map(i).join(" · "),C=e.kind==="target"?"Capaian target ini":"Rata-rata capaian",E=r.map((l,M)=>`
            <div class="kg-row ${M===n?"is-active":""}">
                <span class="kg-chip kg-${l.grade}">${l.grade}</span>
                <span class="kg-row-label">${l.label}${l.level?" <small>· "+l.level+"</small>":""}</span>
                <span class="kg-row-range">${l.range}</span>
            </div>`).join("");return`${t?`
            <div class="kg-hero kg-${g.grade}">
                <div class="kg-letter">${g.grade}</div>
                <div>
                    <div class="kg-title">${i(u(g))}</div>
                    <div class="kg-score">${C} ${d(a).toFixed(1)}%</div>
                    ${p?`<div class="kg-meta">${p}</div>`:""}
                </div>
            </div>
            <p class="kg-desc">${i(g.desc)}</p>`:""}
            <div class="kg-scale-title">Skala grade</div>
            <div class="kg-scale">${E}</div>
            ${v()}
            <div class="kg-note">Warna badge, status, progress bar, dan grafik mengikuti grade di atas. Klik badge atau pill mana pun untuk membuka penjelasan ini.</div>`}function y(a){if(window.bootstrap&&window.bootstrap.Modal){const e=window.bootstrap.Modal.getInstance(a)||new window.bootstrap.Modal(a,{focus:!1});a.addEventListener("shown.bs.modal",function t(){a.style.zIndex=2060;const n=document.querySelectorAll(".modal-backdrop");n.length&&(n[n.length-1].style.zIndex=2055),a.removeEventListener("shown.bs.modal",t)}),e.show();return}if(a.style.display="block",a.style.zIndex=2060,a.classList.add("show"),a.removeAttribute("aria-hidden"),!document.getElementById("kpiGradeBackdrop")){const e=document.createElement("div");e.id="kpiGradeBackdrop",e.className="modal-backdrop fade show",e.style.zIndex=2055,e.addEventListener("click",()=>x(a)),document.body.appendChild(e)}}function x(a){if(window.bootstrap&&window.bootstrap.Modal){const t=window.bootstrap.Modal.getInstance(a);if(t){t.hide();return}}a.classList.remove("show"),a.style.display="none",a.setAttribute("aria-hidden","true");const e=document.getElementById("kpiGradeBackdrop");e&&e.remove()}function b(a,e){try{o();const t=h();t.querySelector("#kpiGradeModalBody").innerHTML=w(a,e||{}),y(t)}catch(t){console.error("[KpiGrade] gagal membuka modal:",t)}}function $(a,e){if(!a)return"";o(),e=e||{};const t=r[s(a.score)];return`<span role="button" tabindex="0" class="kpi-grade-badge kg-${t.grade}" data-kpi-grade data-score="${i(a.score)}" data-nama="${i(e.nama||"")}" data-total="${e.total==null?"":i(e.total)}" data-kind="${i(e.kind||"")}" title="Grade ${t.grade}, klik untuk penjelasan" aria-label="Grade ${t.grade}, klik untuk penjelasan">${t.grade}</span>`}function B(a,e,t){o(),t=t||{};const n=t.neutral?k:m(a);return`<span class="kpi-status-pill" data-kpi-grade data-score="${t.neutral?"":i(d(a))}" data-nama="${i(t.nama||"")}" data-total="${t.total==null?"":i(t.total)}" data-kind="${i(t.kind||"")}" style="--kg-c:${n.text};--kg-bg:${n.soft};--kg-dot:${n.solid}" title="Klik untuk penjelasan grade">${i(e)}</span>`}function j(){return o(),'<button type="button" class="kpi-grade-info" data-kpi-grade data-score="" title="Penjelasan grade KPI" aria-label="Penjelasan grade KPI">?</button>'}document.addEventListener("keydown",function(a){if(a.key!=="Enter"&&a.key!==" ")return;const e=a.target.closest('[data-kpi-grade][role="button"]');e&&(a.preventDefault(),b(e.dataset.score,{nama:e.dataset.nama,total:e.dataset.total,kind:e.dataset.kind}))}),window.KpiGrade={calc:f,color:m,badge:$,pill:B,infoButton:j,open:b,scale:r,palette:c,NEUTRAL:k}})();
