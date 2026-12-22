const m=f=>(Number(f)||0).toFixed(1);(function(){let f=null,T=null,h=[];const E=["dorong inovasi pelayanan","inisiatif efisiensi keuangan","mengurangi manual work dan error"],O=window.allowedDoubleManualRoutes||[];function y(a){if(!a&&a!=="0")return"";const t=String(a).replace(/[^0-9]/g,"");return t?new Intl.NumberFormat("id-ID").format(t):""}function _(a){return a?String(a).replace(/[^0-9]/g,""):""}const j=[{min:100,grade:"A",label:"Sangat Baik",level:null,badge:"success"},{min:95,grade:"B",label:"Baik",level:"High",badge:"primary"},{min:90,grade:"B",label:"Baik",level:"Mid",badge:"primary"},{min:85,grade:"B",label:"Baik",level:"Standard",badge:"primary"},{min:80,grade:"B",label:"Baik",level:"Low",badge:"primary"},{min:70,grade:"C",label:"Cukup",level:null,badge:"warning text-dark"},{min:60,grade:"D",label:"Kurang",level:null,badge:"danger"},{min:0,grade:"E",label:"Sangat Kurang",level:null,badge:"dark"}];function M(a){const t=Number(m(Math.max(0,Math.min(100,Number(a)||0)))),e=j.find(i=>t>=i.min)||j[j.length-1];return{grade:e.grade,label:e.label,level:e.level,badge:e.badge,display:e.grade+" ("+e.label+(e.level?" - "+e.level:"")+")",score:t}}function L(){$("#manual_value_display").off("input.formatting").on("input.formatting",function(){const a=_($(this).val());$("#manual_value").val(a);const t=$("#manual_format").val();let e=y(a);t==="rupiah"&&a?e="Rp "+e:t==="persen"&&a&&(e=e+"%"),$(this).val(e)}),["biaya_gaji","biaya_bpjs","biaya_rekrutmen"].forEach(a=>{$(`#${a}_display`).off("input.formatting").on("input.formatting",function(){const t=_($(this).val());$(`#${a}_tahunan`).val(t),$(this).val(t?"Rp "+y(t):"")})})}function D(){$("#formManualValue")[0].reset(),$("#documentPreview").html(""),$("#singleInputArea").show(),$("#doubleInputArea").hide(),$("#manual_value_display").val("").trigger("input"),$("#manual_value").val(""),["biaya_gaji","biaya_bpjs","biaya_rekrutmen"].forEach(a=>{$(`#${a}_display`).val("").trigger("input"),$(`#${a}_tahunan`).val("")}),$("#manualValueId").val("")}function R(a){typeof Swal<"u"?Swal.fire({icon:"error",title:"Error",text:a,confirmButtonText:"OK"}):alert(a)}function I(a){const t=a?"block":"none";document.querySelectorAll(".skeleton-overlay").forEach(e=>{e.style.display=t})}function B(){I(!0),$("#targetCardContainer").css("opacity","0.5");const a=window.KPI_CONFIG;$.ajax({url:a.dataPersonalRoute,type:"GET",data:{tahun:a.currentYear,id_karyawan:a.targetId},dataType:"json",success:function(t){var e,i,n;if(t.success){I(!1),$("#targetCardContainer").css("opacity","1");const s=(((e=window.KPI_CONFIG)==null?void 0:e.userJabatan)||((i=window.authUser)==null?void 0:i.jabatan)||((n=window.authUser)==null?void 0:n.jabatan_user_table)||"").toLowerCase().trim(),d=["gm","hrd","direktur utama","direktur"],c=s.includes("koordinator itsm")||s==="koordinator itsm"||s.includes("koordinator")||d.includes(s);let r=t.daftar_target_pribadi||[],u=t.statistik_per_target||[];if(!c){const o=l=>{const b=(l.asistant_route||l.assistant_route||l.condition||"").toLowerCase(),p=(l.judul||"").toLowerCase();return b.includes("gap kompetensi")||b.includes("persentase gap")||p.includes("gap performa")||p.includes("gap kompetensi")};r=r.filter(l=>!o(l)),u=u.filter(l=>!o(l)),t.total_target=r.length,t.kpi_aktif=r.filter(l=>["Aktif","Sedang Berjalan"].includes(l.status)).length,t.kpi_selesai=r.filter(l=>["Selesai","Mencapai Target"].includes(l.status)).length,t.grade=r.length?KpiGrade.calc(t.rata_rata_progress):null}V(t),U(t),z(u,t.distribusi_status),F(r),h=r}else I(!1),R(t.message||"Terjadi kesalahan saat memuat data")},error:function(){I(!1),R("Gagal memuat data. Silakan coba lagi.")}})}function V(a){var t,e,i;$("#userName").text(((t=a.user_info)==null?void 0:t.nama)||"User"),$("#userJabatan").text(((e=a.user_info)==null?void 0:e.jabatan)||"-"),$("#userDivisi").text(((i=a.user_info)==null?void 0:i.divisi)||"-")}function U(a){var t;$("#stat0").text(a.total_target+" Target"),$("#stat1").html(m(a.rata_rata_progress)+"%"+KpiGrade.badge(a.grade,{nama:(t=a.user_info)==null?void 0:t.nama,total:a.total_target})),$("#stat2").text(a.kpi_aktif),$("#stat3").text(a.kpi_selesai)}function z(a,t){f&&f.destroy(),T&&T.destroy();const e=a.map(l=>l.judul.length>20?l.judul.substring(0,20)+"...":l.judul),i=a.map(l=>Number(m(l.achievement_percent??0))),n=a.map(l=>{const b=Number(l.achievement_percent??0);return b===0?"#94a3b8":KpiGrade.color(b).solid}),s=n.map(l=>l+"b3"),d=n,c=document.getElementById("performanceChart");c&&(f=new Chart(c.getContext("2d"),{type:"bar",data:{labels:e,datasets:[{label:"Progress (%)",data:i,backgroundColor:s,borderColor:d,borderWidth:1,borderRadius:6}]},options:{responsive:!0,maintainAspectRatio:!1,plugins:{legend:{display:!1},tooltip:{callbacks:{label:l=>"Progress: "+m(l.parsed.y)+"%"}}},scales:{y:{beginAtZero:!0,ticks:{callback:l=>l+"%"}}}}}));const r=Object.keys(t),u=Object.values(t),o=document.getElementById("statusPieChart");o&&(T=new Chart(o.getContext("2d"),{type:"doughnut",data:{labels:r,datasets:[{data:u,backgroundColor:["#6366f1","#f43f5e","#a5b4fc","#cbd5e1"],borderWidth:0,hoverOffset:8}]},options:{responsive:!0,maintainAspectRatio:!1,plugins:{legend:{position:"bottom"}},cutout:"65%"}}))}const K=a=>m(a).replace(".",",");function A(a){return a.tipe_target==="rupiah"?"Rp "+Number(a.target).toLocaleString("id-ID"):a.tipe_target==="persen"?a.target+"%":a.target}function G(a){return a.tipe_target==="rupiah"?"Rp "+Number(a.progress).toLocaleString("id-ID"):a.tipe_target==="angka"?a.progress:m(a.progress)+"%"}function H(){document.getElementById("modalPenjelasanProgress")||document.body.insertAdjacentHTML("beforeend",`
            <div class="modal fade" id="modalPenjelasanProgress" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 rounded-4">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold">Cara membaca pencapaian</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" id="penjelasanProgressBody"></div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Mengerti</button>
                        </div>
                    </div>
                </div>
            </div>`)}function J(a){const t=h.find(d=>String(d.id)===String(a));if(!t)return;H();const e=Number(t.achievement_percent??0),i=M(e),n=KpiGrade.color(e),s=j.map(d=>`<li>${d.grade}${d.level?" ("+d.level+")":""}: capaian ${d.min}% ke atas, ${d.label}</li>`).join("");document.getElementById("penjelasanProgressBody").innerHTML=`
            <div class="fw-semibold mb-3">${t.judul}</div>
            <div class="row g-2 mb-3 text-center">
                <div class="col-4"><div class="border rounded-3 p-2"><div class="small text-muted">Target</div><div class="fw-bold">${A(t)}</div></div></div>
                <div class="col-4"><div class="border rounded-3 p-2"><div class="small text-muted">Realisasi</div><div class="fw-bold">${G(t)}</div></div></div>
                <div class="col-4"><div class="border rounded-3 p-2"><div class="small text-muted">Capaian</div><div class="fw-bold" style="color:${n.text}">${K(e)}%</div></div></div>
            </div>
            <ul class="small ps-3 mb-3">
                <li class="mb-1"><b>Target</b>: angka yang ingin dicapai pada periode ini.</li>
                <li class="mb-1"><b>Realisasi</b>: angka yang sudah tercapai sampai hari ini.</li>
                <li class="mb-1"><b>Capaian</b>: seberapa dekat realisasi dengan target. 100% berarti target terpenuhi.</li>
                <li><b>Grade</b>: nilai huruf dari capaian. Untuk target ini grade-nya <b>${i.grade}</b> (${i.label}).</li>
            </ul>
            <div class="small fw-semibold mb-1">Skala grade</div>
            <ul class="small ps-3 mb-3">${s}</ul>
            <div class="small text-muted">Untuk target yang makin kecil makin baik (misalnya batas biaya) atau yang hitungannya khusus, capaian tidak selalu sama dengan realisasi dibagi target. Buka detail target untuk melihat rumus lengkapnya.</div>`,bootstrap.Modal.getOrCreateInstance(document.getElementById("modalPenjelasanProgress")).show()}document.addEventListener("click",function(a){const t=a.target.closest(".info-progress");t&&(a.preventDefault(),a.stopPropagation(),J(t.dataset.id))},!0);function F(a){const t=$("#targetCardContainer");if(!a||a.length===0){t.html('<div class="col-12"><div class="content-card"><div class="card-body text-center py-5"><i class="fa-solid fa-inbox fa-4x text-muted mb-3"></i><h5 class="text-muted">Belum ada target KPI</h5></div></div></div>');return}let e="";a.forEach(i=>{const n=Number(i.achievement_percent??0),s=KpiGrade.color(n),d=M(n),c=KpiGrade.badge(KpiGrade.calc(n),{nama:i.judul,kind:"target"}),r=E.includes(i.asistant_route)?"true":"",u=Math.max(0,Math.min(100,n)),o=String(i.deskripsi||"").trim(),l=o.length>1;e+=`
                <div class="col-12 col-sm-6 col-lg-4 mb-4">
                    <div class="target-card">
                        ${r?`<button type="button" class="action-btn buttonForm" data-id="${i.id}" data-value="${i.manual_value}" data-route="${i.asistant_route}" data-bs-toggle="modal" data-bs-target="#modalFormManual" title="Isi Data"><i class="fa-solid fa-file-pen"></i></button>`:""}
                        <button type="button" class="btn btn-link p-0 text-start w-100 h-100 text-decoration-none buttonDetailTarget" data-id="${i.id}" data-bs-toggle="modal" data-bs-target="#detailTargetModal" style="outline:none;">
                            <div class="card-body-inner">
                                <div class="small text-secondary mb-2">${i.periode} · ${i.status}</div>
                                <h6 class="fw-bold text-dark lh-base mb-2" style="min-height:2.6em;">${i.judul}</h6>
                                ${l?`<p class="text-secondary small mb-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${o}</p>`:""}

                                <div class="mt-auto pt-3">
                                    <div class="d-flex justify-content-between align-items-end mb-2">
                                        <div>
                                            <div class="small text-secondary">Realisasi</div>
                                            <div class="fw-bold" style="font-size:1.75rem;line-height:1.1;color:${s.text};">${G(i)}</div>
                                        </div>
                                        <div class="text-end">
                                            ${c}
                                            <div class="small text-secondary mt-1">${d.label}</div>
                                        </div>
                                    </div>
                                    <div class="progress mb-3" style="height:8px;">
                                        <div class="progress-bar" role="progressbar" style="width:${u}%;background:${s.solid};"></div>
                                    </div>
                                    <div class="d-flex justify-content-between small">
                                        <div><span class="text-secondary">Target</span> <strong class="text-dark ms-1">${A(i)}</strong></div>
                                        <div>
                                            <span class="text-secondary">Pencapaian</span>
                                            <span class="info-progress ms-1" role="button" tabindex="0" data-id="${i.id}" title="Apa artinya?" style="cursor:pointer;"><i class="fa-regular fa-circle-question"></i></span>
                                            <strong class="ms-1" style="color:${s.text};">${K(n)}%</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </button>
                    </div>
                </div>`}),t.html(e)}$(document).ready(function(){L(),B(),$("#modalFormManual").on("show.bs.modal",D),$("#modalFormManual").on("hidden.bs.modal",D),$(document).on("click",".filter-btn-group .btn",function(){$(".filter-btn-group .btn").removeClass("active"),$(this).addClass("active");let a=$(this).data("filter"),t=h;a==="active"?t=h.filter(e=>["Aktif","Sedang Berjalan"].includes(e.status)):a==="completed"&&(t=h.filter(e=>e.status==="Selesai")),F(t)}),$(document).on("click",".buttonForm",function(){const a=$(this).data("route"),t=$(this).data("value")||"",e=$(this).data("id");if($("#manualValueId").val(e),O.includes(a)){$("#singleInputArea").hide(),$("#doubleInputArea").show();let i=t&&t.includes(",")?t.split(","):[t,"",""];["biaya_gaji","biaya_bpjs","biaya_rekrutmen"].forEach((n,s)=>{const d=_(i[s]);$(`#${n}_display`).val(d?"Rp "+y(d):"").trigger("input"),$(`#${n}_tahunan`).val(d)})}else{$("#singleInputArea").show(),$("#doubleInputArea").hide();const i=$("#manual_format").val(),n=_(t);let s=y(n);i==="rupiah"&&n?s="Rp "+s:i==="persen"&&n&&(s=s+"%"),$("#manual_value_display").val(s),$("#manual_value").val(n)}}),$(document).on("change","#manual_format",function(){if($("#doubleInputArea").is(":visible"))return;const a=$(this).val(),t=_($("#manual_value").val());let e=y(t);a==="rupiah"&&t?e="Rp "+e:a==="persen"&&t&&(e=e+"%"),$("#manual_value_display").val(e)}),$("#formManualValue").on("submit",function(a){a.preventDefault();const t=$(this).find('button[type="submit"]'),e=t.html();t.prop("disabled",!0).html('<i class="fa-solid fa-spinner fa-spin me-2"></i>Menyimpan...');const i=new FormData(this);$("#doubleInputArea").is(":visible")?(i.set("biaya_gaji_tahunan",$("#biaya_gaji_tahunan").val()),i.set("biaya_bpjs_tahunan",$("#biaya_bpjs_tahunan").val()),i.set("biaya_rekrutmen_tahunan",$("#biaya_rekrutmen_tahunan").val())):(i.set("manual_value",$("#manual_value").val()),i.set("manual_format",$("#manual_format").val())),$.ajax({url:window.KPI_CONFIG.manualValueRoute,type:"POST",data:i,contentType:!1,processData:!1,success:function(){$("#modalFormManual").modal("hide"),D(),t.prop("disabled",!1).html(e),B()},error:function(n){var s;if(t.prop("disabled",!1).html(e),n.status===422){const d=((s=n.responseJSON)==null?void 0:s.errors)||{};alert(Object.values(d).map(c=>c[0]).join(`
`))}else alert("Terjadi kesalahan sistem.")}})}),$(document).on("click",".buttonDetailTarget",function(){let a=$(this).data("id");const t=$("#bodyContentDetailTarget");t.html(KpiDetail.skeleton("personal"));const e=document.getElementById("detailTargetModal");e&&new bootstrap.Modal(e).show(),$.ajax({url:window.KPI_CONFIG.detailRoute,method:"GET",data:{id:a,idUser:window.KPI_CONFIG.targetId},dataType:"json",success:function(i){t.empty();let n=i.detail,s=n&&n.length>0?n[0].data:null;if(!s)t.append(`
                            <div class="modal-header"><h5 class="modal-title">Detail Target</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body text-center py-5">Belum ada data</div>
                            <div class="modal-footer"><button class="btn btn-danger" data-bs-dismiss="modal">Tutup</button></div>
                        `);else{let l=function(v,S){return new Date(v)<new Date(S)},b=function(v,S){return new Date(v)>new Date(S)};var d=l,c=b;const r=new Date().toISOString().split("T")[0],u=new Date(new Date().getFullYear(),0,1).toISOString().split("T")[0],o=s.tenggat_waktu;s.data_detail;const p=Number(s.achievement??0),W=s.is_inverse===!0,N=p>=100,P=KpiGrade.color(p);let C;l(r,u)?C="Belum Dimulai":b(r,o)||r===o?C=N?"Mencapai Target":"Target Gagal":C=N?"Mencapai Target":"Sedang Berjalan";let w,k,x;if(s.tipe_target==="persen")w=s.nilai_target+" %",k=m(s.data_detail.progress)+" %",x=m(s.data_detail.gap)+" %";else if(s.tipe_target==="rupiah"){const v=new Intl.NumberFormat("id-ID",{style:"currency",currency:"IDR",minimumFractionDigits:0,maximumFractionDigits:0});w=v.format(s.nilai_target),k=v.format(s.data_detail.progress),x=v.format(Math.abs(s.data_detail.gap))}else w=s.nilai_target,k=s.data_detail.progress,x=s.data_detail.gap;const Y=Math.min(100,p).toFixed(1),g=KpiDetail.buildContents(s,"personal");t.append(`
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold">${s.judul}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body pt-3">
                                <div class="container-fluid p-3">
                                    <div class="row g-4">
                                        <div class="col-lg-8">
                                            <div class="card shadow h-100">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                                        <span class="badge bg-primary">${s.jangka_target}</span>
                                                        ${KpiGrade.pill(p,C,{nama:s.judul,kind:"target"})}
                                                    </div>
                                                    <div class="row text-center mb-3">
                                                        <div class="col"><small class="text-muted d-block">Target</small><h4 class="fw-bold mb-0" style="font-size: 25px">${w}</h4></div>
                                                        <div class="col"><small class="text-muted d-block">Realisasi</small><h1 class="fw-bold mb-0" style="font-size: 55px;color:${P.text}">${k}</h1></div>
                                                        <div class="col"><small class="text-muted d-block">Gap</small><h4 class="fw-bold text-danger mb-0" style="font-size: 25px">${W?x:`-${x}`}</h4></div>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-end mb-1 flex-wrap gap-1">
                                                        <div>
                                                            <span class="text-muted small">Pencapaian</span>
                                                            <span class="fw-bold fs-5 ms-1" style="color:${P.text}">${m(p)}%</span>
                                                        </div>
                                                        <div class="small text-muted">
                                                            Realisasi <strong class="text-dark">${k}</strong>
                                                            dari target <strong class="text-dark">${w}</strong>
                                                        </div>
                                                    </div>
                                                    <div class="position-relative mb-3">
                                                    <div class="progress" style="height:18px;"><div class="progress-bar progress-bar-striped" style="width:${Y}%;background:${P.solid}"></div></div>                                                    </div>
                                                    <div class="text-muted mb-4"><i class="fa-solid fa-calendar-days me-1"></i> Deadline: <strong>${s.tenggat_waktu}</strong></div>
                                                    <div class="row g-4">
                                                        <div class="col-md-6">
                                                            <div class="card border-0 shadow-sm rounded-4 kpi-card">
                                                                <div class="card-body px-4 py-3">
                                                                    <div class="d-flex align-items-center mb-3"><div class="me-2 rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="fa-solid fa-chart-line text-primary"></i></div><h6 class="mb-0 fw-semibold text-secondary">INFORMASI KPI</h6></div>
                                                                    <div class="row mb-3"><div class="col-4 label">KPI Divisi</div><div class="col-8 value">${s.divisi_kpi||"-"}</div></div>
                                                                    <div class="row mb-3"><div class="col-4 label">KPI Jabatan</div><div class="col-8 value">${s.jabatan_kpi||"-"}</div></div>
                                                                    <div class="row"><div class="col-4 label">Pembuat</div><div class="col-8 value">${s.pembuat||"-"}</div></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="card border-0 shadow-sm rounded-4 participant-card h-100">
                                                                <div class="card-body px-4 py-3">
                                                                    <div class="d-flex align-items-center mb-3"><div class="me-2 rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="fa-solid fa-users text-success"></i></div><h6 class="mb-0 fw-semibold text-secondary">KARYAWAN</h6></div>
                                                                    <div class="participant-list" style="overflow-y: scroll; max-height: 140px;">
                                                                        ${g.karyawanHtml}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-4">
                                            <div class="card shadow h-100 border-0 rounded-4">
                                                <div class="card-body d-flex flex-column">${g.pieChart}</div>
                                            </div>
                                        </div>
                                    </div>
                                    ${g.trafikSales}
                                    ${g.kontribusiSales}
                                    ${g.statisticChart}
                                    ${g.kalenderInstruktur}
                                </div>
                            </div>
                            <div class="modal-footer border-0"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Tutup</button></div>
                        `),setTimeout(()=>{t.addClass("modal-content-loaded"),KpiDetail.afterRender(s,"personal",g)},50)}},error:function(){t.empty(),t.html(`
                        <div class="modal-header border-0 pb-2">
                            <h5 class="modal-title fw-bold mb-1 text-danger">Gagal Memuat</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body text-center py-4">
                            <i class="fa-solid fa-circle-exclamation text-danger" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <h6 class="fw-semibold">Terjadi Kesalahan Jaringan</h6>
                            <p class="text-muted small">Silakan coba lagi nanti.</p>
                        </div>
                        <div class="modal-footer border-0">
                            <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    `),t.addClass("modal-content-loaded")}})})})})();
