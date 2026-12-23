const v=b=>(Number(b)||0).toFixed(1);(function(){function b(e){return new Promise((t,a)=>{const n=document.createElement("script");n.src=e,n.async=!0,n.onload=t,n.onerror=a,document.head.appendChild(n)})}let L=!1,D=!1,x=null,T=null;function y(){return L?Promise.resolve():(x||(x=b("https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js").then(()=>{L=!0})),x)}function B(){return D?Promise.resolve():(T||(T=b("https://cdn.jsdelivr.net/npm/sweetalert2@11").then(()=>{D=!0})),T)}"requestIdleCallback"in window?requestIdleCallback(()=>y(),{timeout:2e3}):setTimeout(()=>y(),1500);let h=null,w=null,k={},_=null;function K(){return _||(_=new bootstrap.Modal(document.getElementById("exportFilterModal"))),_}function G(){const e=document.getElementById("filterTahun");if(!e)return;const t=new Date().getFullYear();e.innerHTML='<option value="">Semua Tahun</option>';for(let a=t;a>=t-4;a--)e.insertAdjacentHTML("beforeend",`<option value="${a}">${a}</option>`)}function N(e){return(e||"?").split(" ").slice(0,2).map(t=>t[0]).join("").toUpperCase()}function O(e,t){return t===12?{label:e>=80?"Top":e>=60?"Cukup":"Kurang"}:e===0?t<=3?{label:"Baru",neutral:!0}:{label:"Perlu Bimbingan"}:{label:e>=80?"On Track":"Dalam Proses"}}const E="Office";function M(e){const t=document.getElementById("selectDivisi"),a=Array.from(t.options).filter(r=>!r.disabled&&r.value.trim()!==""),n=r=>a.find(s=>s.value.trim().toLowerCase()===(r||"").trim().toLowerCase());let i=n(e)||n(E);return i||(i=new Option(E,E),t.add(i)),i.selected=!0,i.value}function j(){const e=document.getElementById("overview-skeleton-view"),t=document.getElementById("overview-real-view");e&&e.classList.remove("d-none"),t&&(t.classList.add("d-none"),t.classList.remove("fade-in-content"));const a=M(document.getElementById("selectDivisi").value),n=document.getElementById("selectTahun").value||window.KPI_CONFIG.currentYear,i=document.getElementById("inputIdKaryawan").value||window.KPI_CONFIG.userId;window.KPI_CONFIG.userName,document.getElementById("overviewTitle").textContent=`Overview Divisi ${a||"-"} ${n}`,document.getElementById("employeeTitle").innerHTML='<i class="fa-solid fa-users" aria-hidden="true"></i> Karyawan di Departemen';const r=new FormData(document.getElementById("FormFilter"));!r.has("id_karyawan")&&i&&r.append("id_karyawan",i);const s=new URLSearchParams(r);fetch(`${window.KPI_CONFIG.getOverview}?${s}`,{headers:{"X-Requested-With":"XMLHttpRequest"}}).then(o=>{if(!o.ok)throw new Error(`HTTP ${o.status}`);return o.json()}).then(o=>{e&&e.classList.add("d-none"),t&&(t.classList.remove("d-none"),t.offsetWidth,t.classList.add("fade-in-content")),A(o),H(o.karyawan_departemen),R(o.karyawan_departemen),q(o.statistik_karyawan,o.distribusi_nilai),U(o.daftar_target_kpi)}).catch(o=>{console.error("Load error:",o),e&&e.classList.add("d-none"),t&&t.classList.remove("d-none"),B().then(()=>{Swal.fire({icon:"error",title:"Gagal",text:"Tidak dapat memuat data. Coba lagi."})})})}function A(e){const t=document.getElementById("totalTarget"),a=document.getElementById("rataProgress"),n=document.getElementById("kpiAktif"),i=document.getElementById("kpiSelesai");t&&(t.textContent=(e.total_target||0)+" Target"),a&&(a.innerHTML=(e.rata_rata_progress||0).toFixed(1)+"%"+KpiGrade.infoButton()),n&&(n.textContent=e.kpi_aktif||0),i&&(i.textContent=e.kpi_selesai||0)}function H(e){const t=document.getElementById("employeeList");if(!e||!e.length){t.innerHTML='<div class="empty-state"><i class="fa-solid fa-users-slash" aria-hidden="true"></i><p>Tidak ada data karyawan</p></div>';return}const a=new Date().getMonth()+1,n=new Date().getFullYear();let i='<div class="emp-grid">';e.forEach(r=>{const s=parseFloat(r.rata_rata_progress??0),o=s.toFixed(1),d=O(s,a),l=N(r.nama);i+=`
                <div class="emp-card" data-id="${r.id_karyawan}">
                    <div class="emp-avatar" style="background:#eef2ff;color:#4f46e5">${l}</div>
                                <div class="emp-info">
                        <div class="emp-name">${r.nama}</div>
                        <div class="emp-jabatan">${r.jabatan}</div>
                        <div class="emp-progress-wrapper">
                            <div class="emp-progress-val" style="color:#1e293b">${o}%</div>
                            <div class="emp-badge">${KpiGrade.pill(s,d.label,{neutral:d.neutral,nama:r.nama,total:r.jumlah_target})}${r.grade&&s>0?KpiGrade.badge(r.grade,{nama:r.nama,total:r.jumlah_target}):""}</div>
                        </div>
                    </div>
                    <div class="emp-actions">
                        <button class="btn btn-sm btn-outline-primary emp-export-btn" type="button" data-id="${r.id_karyawan}" data-tahun="${n}">
                            <i class="fas fa-download" aria-hidden="true"></i>
                        </button>
                        <div class="emp-export-menu" style="display:none;">
                            <a class="dropdown-item btn-export-emp" href="#" data-type="excel" data-id="${r.id_karyawan}" data-tahun="${n}">
                                <i class="fas fa-file-excel text-success me-1" aria-hidden="true"></i> Excel
                            </a>
                            <a class="dropdown-item btn-export-emp" href="#" data-type="pdf" data-id="${r.id_karyawan}" data-tahun="${n}">
                                <i class="fas fa-file-pdf text-danger me-1" aria-hidden="true"></i> PDF
                            </a>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-primary emp-detail-btn me-1" type="button" data-id="${r.id_karyawan}" title="Lihat detail KPI">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>`}),i+="</div>",t.innerHTML=i}function R(e){const t=document.getElementById("lowPerformanceList"),a=(e||[]).filter(n=>(n.rata_rata_progress||0)<50);if(!a.length){t.innerHTML='<div class="empty-state"><i class="fa-solid fa-circle-check text-success" aria-hidden="true"></i><p>Semua karyawan dalam performa baik</p></div>';return}t.innerHTML=a.map(n=>`
            <div class="low-perf-item d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div class="lp-name">${n.nama}</div>
                    <div class="lp-jabatan">${n.jabatan}</div>
                </div>
                <div class="lp-val">${(n.rata_rata_progress||0).toFixed(1)}%</div>
            </div>`).join("")}function q(e,t){y().then(()=>{h&&(h.destroy(),h=null),w&&(w.destroy(),w=null);const a=(e||[]).map(l=>l.nama),n=(e||[]).map(l=>(l.rata_rata_progress||0).toFixed(1)),i=(e||[]).map(l=>l.jumlah_target||0),r=n.map(l=>KpiGrade.color(Number(l)).solid),s=r.map(l=>l+"a6");h=new Chart(document.getElementById("kpiChart"),{type:"bar",data:{labels:a,datasets:[{label:"Progress (%)",data:n,backgroundColor:s,borderColor:r,borderWidth:2,borderRadius:8,yAxisID:"y"},{label:"Total Target",data:i,type:"line",borderColor:"#6366f1",backgroundColor:"transparent",borderWidth:3,pointBackgroundColor:"#6366f1",pointRadius:5,fill:!1,yAxisID:"y1",tension:.4}]},options:{responsive:!0,maintainAspectRatio:!1,plugins:{legend:{position:"top",labels:{usePointStyle:!0,padding:15}},tooltip:{backgroundColor:"rgba(15,23,42,.9)",padding:12,cornerRadius:8,callbacks:{label:l=>l.dataset.label==="Progress (%)"?`Progress: ${Number(l.parsed.y).toFixed(1)}%`:`Total Target: ${l.parsed.y}`}}},scales:{y:{type:"linear",position:"left",min:0,ticks:{callback:l=>l+"%"},grid:{drawOnChartArea:!1},title:{display:!0,text:"Progress (%)",font:{weight:"600"}}},y1:{type:"linear",position:"right",min:0,grid:{drawOnChartArea:!1},title:{display:!0,text:"Total Target",font:{weight:"600"}}},x:{grid:{display:!1},title:{display:!0,text:"Karyawan",font:{weight:"600"}}}}}});const o=Object.keys(t||{}),d=Object.values(t||{});w=new Chart(document.getElementById("kpiPieChart"),{type:"doughnut",data:{labels:o,datasets:[{data:d,backgroundColor:["#6366f1","#818cf8","#94a3b8","#f59e0b","#f43f5e"],borderWidth:0,hoverOffset:8}]},options:{responsive:!0,maintainAspectRatio:!1,cutout:"65%",plugins:{legend:{position:"bottom",labels:{usePointStyle:!0,padding:15}},tooltip:{backgroundColor:"rgba(15,23,42,.9)",padding:12,cornerRadius:8,callbacks:{label:l=>{const m=l.dataset.data.reduce((z,Z)=>z+Z,0),P=m?Math.round(l.parsed/m*100):0;return`${l.label}: ${l.parsed} (${P}%)`}}}}}})})}function U(e){const t=$("#targetTable"),a=document.querySelector("#targetTableBody");if($.fn.DataTable.isDataTable(t)&&t.DataTable().clear().destroy(),a.innerHTML="",!e||!e.length){a.innerHTML=`
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                        Tidak ada data target
                    </td>
                </tr>`;return}const n=e.map(i=>{const r=Number(i.progress??0).toFixed(1),s=KpiGrade.color(Number(r)).solid;return[`<strong>${i.judul}</strong>`,i.periode,i.target,`<div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height:8px;border-radius:4px;">
                        <div class="progress-bar" style="width:${r}%;background:${s};"></div>
                    </div>
                    <small class="fw-semibold">${r}%</small>
                </div>`,KpiGrade.pill(Number(r),i.status,{nama:i.judul,kind:"target"})]});t.DataTable({data:n,columns:[{title:"Judul"},{title:"Periode"},{title:"Target"},{title:"Progress"},{title:"Status"}],language:{search:"Cari:",lengthMenu:"Tampilkan _MENU_ data",info:"Menampilkan _START_ sampai _END_ dari _TOTAL_ data",infoEmpty:"Menampilkan 0 sampai 0 dari 0 data",infoFiltered:"(difilter dari _MAX_ total data)",paginate:{first:"Pertama",last:"Terakhir",next:"Selanjutnya",previous:"Sebelumnya"},emptyTable:"Tidak ada data yang tersedia"},pageLength:10,lengthChange:!1,ordering:!0,responsive:!0,deferRender:!0,scrollCollapse:!1})}function W(e,t){e.preventDefault();const a=document.getElementById("selectDivisi").value,n=document.getElementById("selectTahun").value||window.KPI_CONFIG.currentYear,i=document.getElementById("inputIdKaryawan").value||window.KPI_CONFIG.userId;if(!a){B().then(()=>{Swal.fire({icon:"warning",title:"Perhatian",text:"Pilih Departemen terlebih dahulu."})});return}const r=t==="excel"?window.KPI_CONFIG.exportDeptExcel:window.KPI_CONFIG.exportDeptPdf;window.location.href=`${r}?divisi=${encodeURIComponent(a)}&tahun=${n}&id_karyawan=${i}`}let I=null,C=[],c=0;const u=()=>document.getElementById("bodyContentDetailTarget");function p(e,t,a){return`
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    ${a?'<button type="button" class="btn btn-sm btn-outline-secondary ov-back"><i class="fas fa-arrow-left"></i> Kembali</button>':""}
                    <h5 class="modal-title fw-bold">${e}</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">${t}</div>`}const g=e=>`<div class="text-center text-muted py-5">${e}</div>`,F='<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';function f(e,t){return e==="rupiah"?"Rp "+Number(t||0).toLocaleString("id-ID"):e==="persen"?v(t)+"%":t??"-"}function Y(e){const t=String(window.KPI_CONFIG.userJabatan||"").toLowerCase().trim();return t.includes("koordinator")||["gm","hrd","direktur utama","direktur"].includes(t)?e:e.filter(a=>{const n=String(a.asistant_route||a.assistant_route||a.condition||"").toLowerCase(),i=String(a.judul||"").toLowerCase();return!n.includes("gap kompetensi")&&!n.includes("persentase gap")&&!i.includes("gap performa")&&!i.includes("gap kompetensi")})}function S(){const e=C.map(t=>{const a=Number(t.achievement_percent??0);return`
                <button type="button" class="list-group-item list-group-item-action ov-target" data-id="${t.id}">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <div class="fw-semibold text-dark">${t.judul}</div>
                            <div class="small text-muted">${t.periode} · ${t.status}</div>
                            <div class="small">Realisasi <strong>${f(t.tipe_target,t.progress)}</strong> dari target <strong>${f(t.tipe_target,t.target)}</strong></div>
                        </div>
                        <div class="fw-bold fs-5 flex-shrink-0" style="color:${KpiGrade.color(a).text}">${v(a)}%</div>
                    </div>
                </button>`}).join("");u().innerHTML=p(I.nama,e?`<div class="list-group">${e}</div>`:g("Belum ada target KPI"))}function J(e,t){const a=++c;I={id:e,nama:t},C=[],u().innerHTML=p(t,F),bootstrap.Modal.getOrCreateInstance(document.getElementById("detailTargetModal")).show();const n=document.getElementById("selectTahun").value||window.KPI_CONFIG.currentYear;$.ajax({url:window.KPI_CONFIG.dataPersonal,data:{tahun:n,id_karyawan:e},dataType:"json",success(i){if(a===c){if(!i.success){u().innerHTML=p(t,g(i.message||"Gagal memuat data"));return}C=Y(i.daftar_target_pribadi||[]),S()}},error(){a===c&&(u().innerHTML=p(t,g("Gagal memuat data. Silakan coba lagi.")))}})}function Q(e){const t=++c;u().innerHTML=p("Detail Target",F,!0),$.ajax({url:window.KPI_CONFIG.detailRoute,data:{id:e,idUser:I.id},dataType:"json",success(a){var i,r;if(t!==c)return;const n=(r=(i=a.detail)==null?void 0:i[0])==null?void 0:r.data;if(!n){u().innerHTML=p("Detail Target",g("Belum ada data"),!0);return}y().then(()=>{t===c&&V(n)})},error(){t===c&&(u().innerHTML=p("Detail Target",g("Gagal memuat data. Silakan coba lagi."),!0))}})}function V(e){const t=KpiDetail.buildContents(e,"personal"),a=Number(e.achievement??0),n=KpiGrade.color(a),r=new Date().toISOString().split("T")[0]>=e.tenggat_waktu,s=a>=100?"Mencapai Target":r?"Target Gagal":"Sedang Berjalan",o=e.data_detail||{};let d=e.nilai_target,l=o.progress,m=o.gap;e.tipe_target==="persen"?(d=e.nilai_target+" %",l=v(o.progress)+" %",m=v(o.gap)+" %"):e.tipe_target==="rupiah"&&(d=f("rupiah",e.nilai_target),l=f("rupiah",o.progress),m=f("rupiah",Math.abs(o.gap)));const P=`
            <div class="container-fluid p-3">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge bg-primary">${e.jangka_target}</span>
                                    ${KpiGrade.pill(a,s,{nama:e.judul,kind:"target"})}
                                </div>
                                <div class="row text-center mb-3">
                                    <div class="col"><small class="text-muted d-block">Target</small><h4 class="fw-bold mb-0">${d}</h4></div>
                                    <div class="col"><small class="text-muted d-block">Realisasi</small><h1 class="fw-bold mb-0" style="color:${n.text}">${l}</h1></div>
                                    <div class="col"><small class="text-muted d-block">Gap</small><h4 class="fw-bold text-danger mb-0">${e.is_inverse===!0?m:`-${m}`}</h4></div>
                                </div>
                                <div class="mb-1"><span class="text-muted small">Pencapaian</span> <span class="fw-bold fs-5" style="color:${n.text}">${v(a)}%</span></div>
                                <div class="progress mb-3" style="height:18px;"><div class="progress-bar progress-bar-striped" style="width:${Math.min(100,a)}%;background:${n.solid}"></div></div>
                                <div class="text-muted mb-4"><i class="fas fa-calendar-days me-1"></i> Deadline: <strong>${e.tenggat_waktu}</strong></div>
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <h6 class="fw-semibold text-secondary">INFORMASI KPI</h6>
                                        <div class="small mb-1">KPI Divisi: <strong>${e.divisi_kpi||"-"}</strong></div>
                                        <div class="small mb-1">KPI Jabatan: <strong>${e.jabatan_kpi||"-"}</strong></div>
                                        <div class="small">Pembuat: <strong>${e.pembuat||"-"}</strong></div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-semibold text-secondary">KARYAWAN</h6>
                                        <div style="overflow-y:auto;max-height:140px;">${t.karyawanHtml}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow h-100 border-0 rounded-4">
                            <div class="card-body d-flex flex-column">${t.pieChart}</div>
                        </div>
                    </div>
                </div>
                ${t.trafikSales}
                ${t.kontribusiSales}
                ${t.statisticChart}
                ${t.kalenderInstruktur}
            </div>`;u().innerHTML=p(`${e.judul} · ${I.nama}`,P,!0),setTimeout(()=>KpiDetail.afterRender(e,"personal",t),50)}document.getElementById("bodyContentDetailTarget").addEventListener("click",e=>{const t=e.target.closest(".ov-target");if(t)return Q(t.dataset.id);e.target.closest(".ov-back")&&(c++,S())}),document.getElementById("detailTargetModal").addEventListener("hidden.bs.modal",()=>{c++,u().innerHTML=""});function X(e,t,a){k={type:e,id:t,tahun:a},document.getElementById("filterTahun").value=a,document.getElementById("filterPeriode").value="all",document.getElementById("filterQuarterWrap").classList.add("d-none"),K().show()}document.getElementById("filterPeriode").addEventListener("change",function(){document.getElementById("filterQuarterWrap").classList.toggle("d-none",this.value!=="kuartalan")}),document.getElementById("btnApplyExport").addEventListener("click",function(){const e=new URLSearchParams({id_karyawan:k.id,tahun:document.getElementById("filterTahun").value||k.tahun,periode:document.getElementById("filterPeriode").value,quarter:document.getElementById("filterQuarterWrap").classList.contains("d-none")?"":document.getElementById("filterQuarter").value}),t=k.type==="pdf"?window.KPI_CONFIG.exportMonitoringPdf:window.KPI_CONFIG.exportMonitoringExcel;window.open(`${t}?${e}`),K().hide()}),document.addEventListener("click",function(e){e.target.closest(".filter-bar .dropdown")||document.querySelectorAll(".filter-bar .dropdown-menu").forEach(s=>s.classList.remove("show")),e.target.closest(".emp-actions")||document.querySelectorAll(".emp-export-menu").forEach(s=>s.style.display="none");const t=e.target.closest(".btn-export-dept");if(t){e.preventDefault(),W(e,t.dataset.type);return}const a=e.target.closest(".emp-export-btn");if(a){e.stopPropagation();const s=a.nextElementSibling,o=s.style.display==="block";document.querySelectorAll(".emp-export-menu").forEach(d=>d.style.display="none"),s.style.display=o?"none":"block";return}const n=e.target.closest(".emp-detail-btn");if(n){const s=n.closest(".emp-card").querySelector(".emp-name").textContent;J(n.dataset.id,s);return}const i=e.target.closest(".btn-export-emp");if(i){e.preventDefault(),e.stopPropagation(),document.querySelectorAll(".emp-export-menu").forEach(s=>s.style.display="none"),X(i.dataset.type,i.dataset.id,i.dataset.tahun);return}const r=e.target.closest(".emp-card");if(r&&!e.target.closest(".emp-actions")){const s=r.dataset.id;s&&(window.location.href=`/kpi-data/overview/index/personal/${s}`)}}),document.getElementById("FormFilter").addEventListener("submit",function(e){e.preventDefault(),j()}),G(),M(window.KPI_CONFIG.userDivisi),j()})();
