$(document).ready(function(){$("#tahun").val(new Date().getFullYear()),b(),$("#tahun").on("change",function(){b()})});function b(){const t=$("#tahun").val();$("#dataform-penilaian-skeleton-container").show(),$("#dataform-penilaian-real-container").hide(),$.ajax({url:window.penilaianConfig.routes.getForm,type:"get",data:{tahun:t},success:function(a){const s=a.data??[],n=$("#dataform-penilaian-tbody");if(n.empty(),$.fn.DataTable.isDataTable("#table_penilaian")&&$("#table_penilaian").DataTable().destroy(),s.length===0)n.append(`
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center">
                                <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                                <span class="text-muted">Tidak ada Form!</span>
                            </div>
                        </td>
                    </tr>
                `);else{s.forEach(function(i,e){let l=[];Array.isArray(i.evaluated)?l=i.evaluated.map(m=>m.nama):i.evaluated&&(l=[i.evaluated.nama]);let u="";const r=3;l.slice(0,r).forEach(m=>{u+=`<span class="dataform-penilaian-evaluated-badge">${m}</span>`});let v="";l.length>r&&(v=`<a href="javascript:void(0)" class="dataform-penilaian-show-more-link dataform-penilaian-show-more" data-full='${JSON.stringify(l)}'>+${l.length-r} lainnya</a>`),n.append(`
                        <tr>
                            <td class="fw-semibold text-muted">${e+1}</td>
                            <td><code class="bg-light px-2 py-1 rounded">${i.label_kode_form}</code></td>
                            <td>
                                <div class="dataform-penilaian-evaluated-list">
                                    ${u}
                                    ${v}
                                </div>
                            </td>
                            <td>${i.tahun}</td>
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    <a class="dataform-penilaian-btn-table-action" href="/penilaian/data-form/edit/${i.kode_form}" title="Edit Form">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <button type="button" class="dataform-penilaian-btn-table-action dataform-penilaian-btn-lihat-evaluator"
                                            data-kode="${i.kode_form}"
                                            data-label="${i.label_kode_form}"
                                            title="Lihat & Perbaiki Evaluator">
                                        <i class="fa-solid fa-users-gear"></i>
                                    </button>
                                    ${window.penilaianConfig.canSusulan?`
                                        <button type="button" class="dataform-penilaian-btn-table-action dataform-penilaian-btn-susulan"
                                                data-kode="${i.kode_form}"
                                                data-label="${i.label_kode_form}"
                                                title="Tambah Kriteria Susulan">
                                            <i class="fa-solid fa-circle-plus"></i>
                                        </button>`:""}
                                </div>
                            </td>
                        </tr>
                    `)});const o=$("#table_penilaian").DataTable({pageLength:10,lengthMenu:[5,10,25,50,100],responsive:!0,scrollX:!0,scrollCollapse:!0,autoWidth:!1,dom:"<'row mb-2'<'col-md-6 dataform-penilaian-dt-length'l><'col-md-6 text-end dataform-penilaian-dt-search'f>><'row'<'col-sm-12'tr>><'row mt-2'<'col-md-5 dataform-penilaian-dt-info'i><'col-md-7 dataform-penilaian-dt-pagination'p>>",language:{search:"",searchPlaceholder:"Cari data...",lengthMenu:"_MENU_ per halaman",info:"Menampilkan _START_ - _END_ dari _TOTAL_ entri",infoEmpty:"Tidak ada data",zeroRecords:"Data tidak ditemukan",paginate:{first:"Awal",last:"Akhir",next:"›",previous:"‹"}}});setTimeout(function(){o.columns.adjust().draw(!1)},50)}$("#dataform-penilaian-skeleton-container").hide(),$("#dataform-penilaian-real-container").show()},error:function(a,s,n){console.error("Error loading data:",n),$("#dataform-penilaian-skeleton-container").hide(),$("#dataform-penilaian-real-container").show(),$("#dataform-penilaian-tbody").html(`
                <tr>
                    <td colspan="5" class="text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <i class="fa-solid fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                            <span class="text-danger">Gagal memuat data</span>
                        </div>
                    </td>
                </tr>
            `)}})}$(document).on("click",".dataform-penilaian-show-more",function(){const t=JSON.parse($(this).attr("data-full"));let a='<ul class="dataform-penilaian-evaluated-modal-list">';t.forEach((s,n)=>{a+=`
            <li>
                <span class="dataform-penilaian-badge-number">${n+1}</span>
                <span class="fw-semibold text-dark">${s}</span>
            </li>
        `}),a+="</ul>",$("#evaluatedContent").html(a),$("#modalEvaluated").modal("show")});let f=[];$(document).on("click",".dataform-penilaian-btn-lihat-evaluator",function(){const t=$(this).data("kode"),a=$(this).data("label");$("#modalKodeFormLabel").text(`(${a})`),$("#modalEvaluator").modal("show"),$("#evaluatorLoading").removeClass("d-none"),$("#evaluatorContent, #evaluatorEmpty").addClass("d-none"),$("#bodyEvaluator").empty(),$.ajax({url:window.penilaianConfig.routes.getEvaluators,type:"GET",data:{kode_form:t},success:function(s){if($("#evaluatorLoading").addClass("d-none"),f=s.list_divisi||[],!s.evaluators||s.evaluators.length===0){$("#evaluatorEmpty").removeClass("d-none");return}$("#evaluatorContent").removeClass("d-none"),s.evaluators.forEach((n,o)=>{let i='<option value="">-- Pilih Divisi --</option>';f.forEach(e=>{const l=e===n.divisi_evaluator?"selected":"";i+=`<option value="${e}" ${l}>${e}</option>`}),n.divisi_evaluator&&!f.includes(n.divisi_evaluator)&&(i+=`<option value="${n.divisi_evaluator}" selected>${n.divisi_evaluator} (lama)</option>`),$("#bodyEvaluator").append(`
                    <tr data-id="${n.id}">
                        <td>${o+1}</td>
                        <td>
                            <div class="fw-semibold">${n.nama_evaluator}</div>
                            <small class="text-muted">Evaluated: ${n.nama_evaluated}</small>
                        </td>
                        <td><span class="badge bg-secondary">${n.jabatan}</span></td>
                        <td><small>${n.jenis_penilaian}</small></td>
                        <td>
                            <span class="badge bg-primary dataform-penilaian-current-divisi">${n.divisi_evaluator||"-"}</span>
                        </td>
                        <td>
                            <select class="form-select form-select-sm dataform-penilaian-select-divisi">
                                ${i}
                            </select>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-success dataform-penilaian-btn-simpan-divisi" title="Simpan">
                                <i class="fa-solid fa-floppy-disk"></i>
                            </button>
                        </td>
                    </tr>
                `)})},error:function(){$("#evaluatorLoading").addClass("d-none"),Swal.fire("Error","Gagal memuat data evaluator","error")}})});$(document).on("click",".dataform-penilaian-btn-simpan-divisi",function(){const t=$(this).closest("tr"),a=t.data("id"),s=t.find(".dataform-penilaian-select-divisi").val();if(!s){Swal.fire("Peringatan","Pilih divisi terlebih dahulu","warning");return}const n=$(this);n.prop("disabled",!0).html('<i class="fa-solid fa-spinner fa-spin"></i>'),$.ajax({url:window.penilaianConfig.routes.updateDivisiEvaluator,type:"POST",data:{_token:window.penilaianConfig.csrfToken,id:a,divisi_evaluator:s},success:function(o){o.success&&(t.find(".dataform-penilaian-current-divisi").text(s).removeClass("bg-primary").addClass("bg-success"),Swal.fire({icon:"success",title:"Berhasil",text:o.message,timer:1500,showConfirmButton:!1}))},error:function(o){var e;const i=((e=o.responseJSON)==null?void 0:e.message)||"Gagal menyimpan";Swal.fire("Error",i,"error")},complete:function(){n.prop("disabled",!1).html('<i class="fa-solid fa-floppy-disk"></i>')}})});const _=[["number","Angka"],["range","Slider 0-100"],["radio","Radio (pilihan)"],["select","Dropdown"],["checkbox","Checkbox"],["text","Teks + Nilai"],["textarea","Catatan (tanpa nilai)"]],g=["radio","select","checkbox"];let h=null,c=[];function d(t){return String(t??"").replace(/[&<>"']/g,a=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"})[a])}function k(){return`
        <div class="input-group input-group-sm mb-1 susulan-opsi-row">
            <input type="text" class="form-control susulan-ket" placeholder="Keterangan (mis. Sangat Baik)">
            <input type="number" class="form-control susulan-nilai-opsi" placeholder="Nilai" style="max-width:110px">
            <button type="button" class="btn btn-outline-danger susulan-remove-opsi"><i class="fa-solid fa-xmark"></i></button>
        </div>`}function w(){return`
        <div class="susulan-sub row g-2 align-items-start mb-2 p-2 bg-light rounded">
            <div class="col-md-4"><input type="text" class="form-control form-control-sm susulan-judul" placeholder="Judul sub kriteria"></div>
            <div class="col-md-2"><select class="form-select form-select-sm susulan-tipe">${_.map(([a,s])=>`<option value="${a}">${s}</option>`).join("")}</select></div>
            <div class="col-md-2">
                <select class="form-select form-select-sm susulan-level">
                    <option value="required">Wajib</option>
                    <option value="null">Opsional</option>
                </select>
            </div>
            <div class="col-md-2"><input type="number" min="0" step="any" class="form-control form-control-sm susulan-bobot" placeholder="Bobot %"></div>
            <div class="col-md-2 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger susulan-remove-sub"><i class="fa-solid fa-trash"></i></button>
            </div>
            <div class="col-12 susulan-opsi d-none">
                <div class="susulan-opsi-list"></div>
                <button type="button" class="btn btn-link btn-sm p-0 susulan-add-opsi"><i class="fa-solid fa-plus me-1"></i>Tambah opsi</button>
            </div>
        </div>`}function x(){const t=c.length;let a=c.map((s,n)=>`<option value="${n+1}">Sebelum: ${d(s)}</option>`).join("");return a+=`<option value="${t+1}" selected>Paling bawah</option>`,`
        <div class="d-flex align-items-center gap-2 mb-2">
            <small class="text-muted text-nowrap"><i class="fa-solid fa-arrow-up-wide-short me-1"></i>Posisi di rekap</small>
            <select class="form-select form-select-sm susulan-posisi">${a}</select>
        </div>`}function y(){return`
        <div class="susulan-kriteria border rounded p-3 mb-3">
            <div class="d-flex gap-2 mb-2">
                <input type="text" class="form-control susulan-nama" list="susulanKriteriaList"
                       placeholder="Nama kriteria (pilih yang sudah ada atau ketik baru)">
                <button type="button" class="btn btn-outline-danger susulan-remove-kriteria" title="Hapus kriteria">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
            ${x()}
            <div class="susulan-sub-wrap">${w()}</div>
            <button type="button" class="btn btn-sm btn-light susulan-add-sub">
                <i class="fa-solid fa-plus me-1"></i> Sub kriteria
            </button>
        </div>`}$(document).on("click",".dataform-penilaian-btn-susulan",function(){h=$(this).data("kode"),$("#susulanKodeLabel").text(`(${$(this).data("label")})`),$("#susulanLoading").removeClass("d-none"),$("#susulanContent").addClass("d-none"),$("#btnKirimSusulan").prop("disabled",!0),$("#susulanKriteriaWrap, #susulanEvaluatedList, #susulanKriteriaList").empty(),$("#susulanCheckAll").prop("checked",!1),$("#modalSusulan").modal("show"),$.get(window.penilaianConfig.routes.susulanInfo,{kode_form:h}).done(function(t){t.evaluated.forEach(a=>{const s=a.jumlah_evaluator>0?`<span class="badge bg-secondary ms-1">${a.jumlah_evaluator} evaluator</span>`:'<span class="badge bg-warning text-dark ms-1">belum dibagikan</span>';$("#susulanEvaluatedList").append(`
                    <div class="form-check">
                        <input class="form-check-input susulan-evaluated" type="checkbox" value="${a.id_karyawan}" id="susEv${a.id_karyawan}">
                        <label class="form-check-label" for="susEv${a.id_karyawan}">${d(a.nama)} ${s}</label>
                    </div>`)}),c=t.kriteria||[],(t.kriteria||[]).forEach(a=>$("#susulanKriteriaList").append(`<option value="${d(a)}"></option>`)),$("#susulanKriteriaWrap").append(y()),$("#susulanLoading").addClass("d-none"),$("#susulanContent").removeClass("d-none"),$("#btnKirimSusulan").prop("disabled",!1)}).fail(function(t){var a;$("#modalSusulan").modal("hide"),Swal.fire("Error",((a=t.responseJSON)==null?void 0:a.message)||"Gagal memuat data","error")})});$(document).on("change","#susulanCheckAll",function(){$(".susulan-evaluated").prop("checked",this.checked)});$(document).on("click","#btnAddKriteriaSusulan",()=>$("#susulanKriteriaWrap").append(y()));$(document).on("click",".susulan-remove-kriteria",function(){$(this).closest(".susulan-kriteria").remove()});$(document).on("click",".susulan-add-sub",function(){$(this).siblings(".susulan-sub-wrap").append(w())});$(document).on("click",".susulan-remove-sub",function(){$(this).closest(".susulan-sub").remove()});$(document).on("click",".susulan-add-opsi",function(){$(this).siblings(".susulan-opsi-list").append(k())});$(document).on("click",".susulan-remove-opsi",function(){$(this).closest(".susulan-opsi-row").remove()});$(document).on("change",".susulan-tipe",function(){const a=$(this).closest(".susulan-sub").find(".susulan-opsi");g.includes($(this).val())?(a.removeClass("d-none"),a.find(".susulan-opsi-row").length===0&&a.find(".susulan-opsi-list").append(k())):a.addClass("d-none")});function S(){const t=[];let a=null;return $("#susulanKriteriaWrap .susulan-kriteria").each(function(){const s=$(this).find(".susulan-nama").val().trim(),n=[];if($(this).find(".susulan-sub").each(function(){const i=$(this).find(".susulan-judul").val().trim();if(!i)return;const e=$(this).find(".susulan-tipe").val(),l={judul_kategori:i,tipe_kategori:e,level:$(this).find(".susulan-level").val(),bobot:parseFloat($(this).find(".susulan-bobot").val())||0,ket_tipe:[],nilai_ket_tipe:[]};g.includes(e)&&($(this).find(".susulan-opsi-row").each(function(){const u=$(this).find(".susulan-ket").val().trim(),r=$(this).find(".susulan-nilai-opsi").val().trim();u!==""&&r!==""&&(l.ket_tipe.push(u),l.nilai_ket_tipe.push(r))}),l.ket_tipe.length===0&&!a&&(a=`Sub kriteria "${i}" butuh minimal 1 opsi (keterangan + nilai).`)),n.push(l)}),!s&&n.length===0)return;!s&&!a&&(a="Nama kriteria wajib diisi."),n.length===0&&!a&&(a=`Kriteria "${s}" belum punya sub kriteria.`);const o=parseInt($(this).find(".susulan-posisi").val(),10)||99;t.push({nama_penilaian:s,posisi:o,sub_kriteria:n})}),!a&&t.length===0&&(a="Isi minimal satu kriteria dengan satu sub kriteria."),{kriteria:t,error:a}}$(document).on("click","#btnKirimSusulan",function(){const t=$(".susulan-evaluated:checked").map(function(){return parseInt(this.value,10)}).get();if(t.length===0){Swal.fire("Peringatan","Pilih minimal satu karyawan yang dinilai.","warning");return}const{kriteria:a,error:s}=S();if(s){Swal.fire("Peringatan",s,"warning");return}const n=a.reduce((i,e)=>i+e.sub_kriteria.length,0),o=$(this);Swal.fire({title:"Kirim penilaian susulan?",html:`${a.length} kriteria / ${n} sub kriteria akan ditambahkan ke <b>${t.length}</b> karyawan.<br>Evaluator terdaftar akan diminta mengisi item susulan.`,icon:"question",showCancelButton:!0,confirmButtonText:"Ya, kirim",cancelButtonText:"Batal",confirmButtonColor:"#6366f1"}).then(i=>{i.isConfirmed&&(o.prop("disabled",!0).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...'),$.ajax({url:window.penilaianConfig.routes.susulanStore,type:"POST",contentType:"application/json",dataType:"json",headers:{"X-CSRF-TOKEN":window.penilaianConfig.csrfToken},data:JSON.stringify({kode_form:h,id_evaluated:t,kriteria:a})}).done(function(e){$("#modalSusulan").modal("hide"),Swal.fire({icon:"success",title:"Berhasil",text:e.message,confirmButtonColor:"#6366f1"}),b()}).fail(function(e){var r,p;const l=(r=e.responseJSON)==null?void 0:r.errors,u=l?Object.values(l).flat().map(d).join("<br>"):d(((p=e.responseJSON)==null?void 0:p.message)||"Gagal menyimpan");Swal.fire({icon:"error",title:"Gagal",html:u,confirmButtonColor:"#ef4444"})}).always(function(){o.prop("disabled",!1).html('<i class="fa-solid fa-paper-plane me-1"></i> Simpan &amp; Kirim ke Evaluator')}))})});$(document).on("input",".susulan-nama",function(){const t=c.some(a=>a.toLowerCase()===$(this).val().trim().toLowerCase());$(this).closest(".susulan-kriteria").find(".susulan-posisi").prop("disabled",t)});
