$(document).ready(function() {
    $("#tahun").val(new Date().getFullYear());
    loadData();

    $("#tahun").on("change", function() {
        loadData();
    });
});

function loadData() {
    const tahun = $("#tahun").val();
    $('#dataform-penilaian-skeleton-container').show();
    $('#dataform-penilaian-real-container').hide();

    $.ajax({
        url: window.penilaianConfig.routes.getForm,
        type: 'get',
        data: { tahun: tahun },
        success: function(response) {
            const data = response.data ?? [];
            const content = $('#dataform-penilaian-tbody');
            content.empty();

            if ($.fn.DataTable.isDataTable('#table_penilaian')) {
                $('#table_penilaian').DataTable().destroy();
            }

            if (data.length === 0) {
                content.append(`
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center">
                                <i class="fa-solid fa-inbox fa-3x text-muted mb-3"></i>
                                <span class="text-muted">Tidak ada Form!</span>
                            </div>
                        </td>
                    </tr>
                `);
            } else {
                data.forEach(function(item, index) {
                    let evaluatedArr = [];
                    if (Array.isArray(item.evaluated)) {
                        evaluatedArr = item.evaluated.map(e => e.nama);
                    } else if (item.evaluated) {
                        evaluatedArr = [item.evaluated.nama];
                    }

                    let badgesHtml = '';
                    const maxShow = 3;
                    const showList = evaluatedArr.slice(0, maxShow);

                    showList.forEach(nama => {
                        badgesHtml += `<span class="dataform-penilaian-evaluated-badge">${nama}</span>`;
                    });

                    let moreLink = '';
                    if (evaluatedArr.length > maxShow) {
                        moreLink = `<a href="javascript:void(0)" class="dataform-penilaian-show-more-link dataform-penilaian-show-more" data-full='${JSON.stringify(evaluatedArr)}'>+${evaluatedArr.length - maxShow} lainnya</a>`;
                    }

                    content.append(`
                        <tr>
                            <td class="fw-semibold text-muted">${index + 1}</td>
                            <td><code class="bg-light px-2 py-1 rounded">${item.label_kode_form}</code></td>
                            <td>
                                <div class="dataform-penilaian-evaluated-list">
                                    ${badgesHtml}
                                    ${moreLink}
                                </div>
                            </td>
                            <td>${item.tahun}</td>
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    <a class="dataform-penilaian-btn-table-action" href="/penilaian/data-form/edit/${item.kode_form}" title="Edit Form">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <button type="button" class="dataform-penilaian-btn-table-action dataform-penilaian-btn-lihat-evaluator"
                                            data-kode="${item.kode_form}"
                                            data-label="${item.label_kode_form}"
                                            title="Lihat & Perbaiki Evaluator">
                                        <i class="fa-solid fa-users-gear"></i>
                                    </button>
                                    ${window.penilaianConfig.canSusulan ? `
                                        <button type="button" class="dataform-penilaian-btn-table-action dataform-penilaian-btn-susulan"
                                                data-kode="${item.kode_form}"
                                                data-label="${item.label_kode_form}"
                                                title="Tambah Kriteria Susulan">
                                            <i class="fa-solid fa-circle-plus"></i>
                                        </button>` : ''}
                                </div>
                            </td>
                        </tr>
                    `);
                });

                const dataTable = $('#table_penilaian').DataTable({
                    pageLength: 10,
                    lengthMenu: [5, 10, 25, 50, 100],
                    responsive: true,
                    scrollX: true,
                    scrollCollapse: true,
                    autoWidth: false,
                    dom: "<'row mb-2'<'col-md-6 dataform-penilaian-dt-length'l><'col-md-6 text-end dataform-penilaian-dt-search'f>>" +
                        "<'row'<'col-sm-12'tr>>" +
                        "<'row mt-2'<'col-md-5 dataform-penilaian-dt-info'i><'col-md-7 dataform-penilaian-dt-pagination'p>>",
                    language: {
                        search: "",
                        searchPlaceholder: "Cari data...",
                        lengthMenu: "_MENU_ per halaman",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ entri",
                        infoEmpty: "Tidak ada data",
                        zeroRecords: "Data tidak ditemukan",
                        paginate: {
                            first: "Awal",
                            last: "Akhir",
                            next: "›",
                            previous: "‹"
                        }
                    }
                });

                setTimeout(function() {
                    dataTable.columns.adjust().draw(false);
                }, 50);
            }
            $('#dataform-penilaian-skeleton-container').hide();
            $('#dataform-penilaian-real-container').show();
        },
        error: function(xhr, status, error) {
            console.error('Error loading data:', error);
            $('#dataform-penilaian-skeleton-container').hide();
            $('#dataform-penilaian-real-container').show();
            $('#dataform-penilaian-tbody').html(`
                <tr>
                    <td colspan="5" class="text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <i class="fa-solid fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                            <span class="text-danger">Gagal memuat data</span>
                        </div>
                    </td>
                </tr>
            `);
        }
    });
}

$(document).on("click", ".dataform-penilaian-show-more", function() {
    const full = JSON.parse($(this).attr("data-full"));
    let listHtml = '<ul class="dataform-penilaian-evaluated-modal-list">';
    full.forEach((nama, index) => {
        listHtml += `
            <li>
                <span class="dataform-penilaian-badge-number">${index + 1}</span>
                <span class="fw-semibold text-dark">${nama}</span>
            </li>
        `;
    });
    listHtml += "</ul>";
    $("#evaluatedContent").html(listHtml);
    $("#modalEvaluated").modal("show");
});

let currentListDivisi = [];

$(document).on('click', '.dataform-penilaian-btn-lihat-evaluator', function () {
    const kodeForm = $(this).data('kode');
    const label    = $(this).data('label');

    $('#modalKodeFormLabel').text(`(${label})`);
    $('#modalEvaluator').modal('show');

    $('#evaluatorLoading').removeClass('d-none');
    $('#evaluatorContent, #evaluatorEmpty').addClass('d-none');
    $('#bodyEvaluator').empty();

    $.ajax({
        url: window.penilaianConfig.routes.getEvaluators,
        type: 'GET',
        data: { kode_form: kodeForm },
        success: function (res) {
            $('#evaluatorLoading').addClass('d-none');
            currentListDivisi = res.list_divisi || [];

            if (!res.evaluators || res.evaluators.length === 0) {
                $('#evaluatorEmpty').removeClass('d-none');
                return;
            }

            $('#evaluatorContent').removeClass('d-none');

            res.evaluators.forEach((item, index) => {
                let options = `<option value="">-- Pilih Divisi --</option>`;
                currentListDivisi.forEach(div => {
                    const selected = div === item.divisi_evaluator ? 'selected' : '';
                    options += `<option value="${div}" ${selected}>${div}</option>`;
                });

                if (item.divisi_evaluator && !currentListDivisi.includes(item.divisi_evaluator)) {
                    options += `<option value="${item.divisi_evaluator}" selected>${item.divisi_evaluator} (lama)</option>`;
                }

                $('#bodyEvaluator').append(`
                    <tr data-id="${item.id}">
                        <td>${index + 1}</td>
                        <td>
                            <div class="fw-semibold">${item.nama_evaluator}</div>
                            <small class="text-muted">Evaluated: ${item.nama_evaluated}</small>
                        </td>
                        <td><span class="badge bg-secondary">${item.jabatan}</span></td>
                        <td><small>${item.jenis_penilaian}</small></td>
                        <td>
                            <span class="badge bg-primary dataform-penilaian-current-divisi">${item.divisi_evaluator || '-'}</span>
                        </td>
                        <td>
                            <select class="form-select form-select-sm dataform-penilaian-select-divisi">
                                ${options}
                            </select>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-success dataform-penilaian-btn-simpan-divisi" title="Simpan">
                                <i class="fa-solid fa-floppy-disk"></i>
                            </button>
                        </td>
                    </tr>
                `);
            });
        },
        error: function () {
            $('#evaluatorLoading').addClass('d-none');
            Swal.fire('Error', 'Gagal memuat data evaluator', 'error');
        }
    });
});

$(document).on('click', '.dataform-penilaian-btn-simpan-divisi', function () {
    const $row = $(this).closest('tr');
    const id = $row.data('id');
    const newDivisi = $row.find('.dataform-penilaian-select-divisi').val();

    if (!newDivisi) {
        Swal.fire('Peringatan', 'Pilih divisi terlebih dahulu', 'warning');
        return;
    }

    const $btn = $(this);
    $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');

    $.ajax({
        url: window.penilaianConfig.routes.updateDivisiEvaluator,
        type: 'POST',
        data: {
            _token: window.penilaianConfig.csrfToken,
            id: id,
            divisi_evaluator: newDivisi
        },
        success: function (res) {
            if (res.success) {
                $row.find('.dataform-penilaian-current-divisi')
                    .text(newDivisi)
                    .removeClass('bg-primary')
                    .addClass('bg-success');

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message,
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        },
        error: function (xhr) {
            const msg = xhr.responseJSON?.message || 'Gagal menyimpan';
            Swal.fire('Error', msg, 'error');
        },
        complete: function () {
            $btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk"></i>');
        }
    });
});

// ================== KRITERIA SUSULAN ==================
const SUSULAN_TIPE = [
    ['number', 'Angka'],
    ['range', 'Slider 0-100'],
    ['radio', 'Radio (pilihan)'],
    ['select', 'Dropdown'],
    ['checkbox', 'Checkbox'],
    ['text', 'Teks + Nilai'],
    ['textarea', 'Catatan (tanpa nilai)'],
];
const SUSULAN_TIPE_PILIHAN = ['radio', 'select', 'checkbox'];
let susulanKode = null;
let susulanKriteriaAsli = [];

function susEsc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function susOpsiRowHtml() {
    return `
        <div class="input-group input-group-sm mb-1 susulan-opsi-row">
            <input type="text" class="form-control susulan-ket" placeholder="Keterangan (mis. Sangat Baik)">
            <input type="number" class="form-control susulan-nilai-opsi" placeholder="Nilai" style="max-width:110px">
            <button type="button" class="btn btn-outline-danger susulan-remove-opsi"><i class="fa-solid fa-xmark"></i></button>
        </div>`;
}

function susSubHtml() {
    const tipeOpts = SUSULAN_TIPE.map(([v, l]) => `<option value="${v}">${l}</option>`).join('');
    return `
        <div class="susulan-sub row g-2 align-items-start mb-2 p-2 bg-light rounded">
            <div class="col-md-4"><input type="text" class="form-control form-control-sm susulan-judul" placeholder="Judul sub kriteria"></div>
            <div class="col-md-2"><select class="form-select form-select-sm susulan-tipe">${tipeOpts}</select></div>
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
        </div>`;
}

function susPosisiHtml() {
    const n = susulanKriteriaAsli.length;
    let opts = susulanKriteriaAsli.map((nama, i) =>
        `<option value="${i + 1}">Sebelum: ${susEsc(nama)}</option>`).join('');
    opts += `<option value="${n + 1}" selected>Paling bawah</option>`;
    return `
        <div class="d-flex align-items-center gap-2 mb-2">
            <small class="text-muted text-nowrap"><i class="fa-solid fa-arrow-up-wide-short me-1"></i>Posisi di rekap</small>
            <select class="form-select form-select-sm susulan-posisi">${opts}</select>
        </div>`;
}

function susKriteriaHtml() {
    return `
        <div class="susulan-kriteria border rounded p-3 mb-3">
            <div class="d-flex gap-2 mb-2">
                <input type="text" class="form-control susulan-nama" list="susulanKriteriaList"
                       placeholder="Nama kriteria (pilih yang sudah ada atau ketik baru)">
                <button type="button" class="btn btn-outline-danger susulan-remove-kriteria" title="Hapus kriteria">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
            ${susPosisiHtml()}
            <div class="susulan-sub-wrap">${susSubHtml()}</div>
            <button type="button" class="btn btn-sm btn-light susulan-add-sub">
                <i class="fa-solid fa-plus me-1"></i> Sub kriteria
            </button>
        </div>`;
}

$(document).on('click', '.dataform-penilaian-btn-susulan', function () {
    susulanKode = $(this).data('kode');
    $('#susulanKodeLabel').text(`(${$(this).data('label')})`);
    $('#susulanLoading').removeClass('d-none');
    $('#susulanContent').addClass('d-none');
    $('#btnKirimSusulan').prop('disabled', true);
    $('#susulanKriteriaWrap, #susulanEvaluatedList, #susulanKriteriaList').empty();
    $('#susulanCheckAll').prop('checked', false);
    $('#modalSusulan').modal('show');

    $.get(window.penilaianConfig.routes.susulanInfo, { kode_form: susulanKode })
        .done(function (res) {
            res.evaluated.forEach(ev => {
                const info = ev.jumlah_evaluator > 0
                    ? `<span class="badge bg-secondary ms-1">${ev.jumlah_evaluator} evaluator</span>`
                    : `<span class="badge bg-warning text-dark ms-1">belum dibagikan</span>`;
                $('#susulanEvaluatedList').append(`
                    <div class="form-check">
                        <input class="form-check-input susulan-evaluated" type="checkbox" value="${ev.id_karyawan}" id="susEv${ev.id_karyawan}">
                        <label class="form-check-label" for="susEv${ev.id_karyawan}">${susEsc(ev.nama)} ${info}</label>
                    </div>`);
            });
            susulanKriteriaAsli = res.kriteria || [];

            (res.kriteria || []).forEach(k => $('#susulanKriteriaList').append(`<option value="${susEsc(k)}"></option>`));

            $('#susulanKriteriaWrap').append(susKriteriaHtml());
            $('#susulanLoading').addClass('d-none');
            $('#susulanContent').removeClass('d-none');
            $('#btnKirimSusulan').prop('disabled', false);
        })
        .fail(function (xhr) {
            $('#modalSusulan').modal('hide');
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memuat data', 'error');
        });
});

$(document).on('change', '#susulanCheckAll', function () {
    $('.susulan-evaluated').prop('checked', this.checked);
});

$(document).on('click', '#btnAddKriteriaSusulan', () => $('#susulanKriteriaWrap').append(susKriteriaHtml()));
$(document).on('click', '.susulan-remove-kriteria', function () { $(this).closest('.susulan-kriteria').remove(); });
$(document).on('click', '.susulan-add-sub', function () { $(this).siblings('.susulan-sub-wrap').append(susSubHtml()); });
$(document).on('click', '.susulan-remove-sub', function () { $(this).closest('.susulan-sub').remove(); });
$(document).on('click', '.susulan-add-opsi', function () { $(this).siblings('.susulan-opsi-list').append(susOpsiRowHtml()); });
$(document).on('click', '.susulan-remove-opsi', function () { $(this).closest('.susulan-opsi-row').remove(); });

$(document).on('change', '.susulan-tipe', function () {
    const $sub = $(this).closest('.susulan-sub');
    const $opsi = $sub.find('.susulan-opsi');
    if (SUSULAN_TIPE_PILIHAN.includes($(this).val())) {
        $opsi.removeClass('d-none');
        if ($opsi.find('.susulan-opsi-row').length === 0) {
            $opsi.find('.susulan-opsi-list').append(susOpsiRowHtml());
        }
    } else {
        $opsi.addClass('d-none');
    }
});

function collectSusulan() {
    const kriteria = [];
    let error = null;

    $('#susulanKriteriaWrap .susulan-kriteria').each(function () {
        const nama = $(this).find('.susulan-nama').val().trim();
        const subs = [];

        $(this).find('.susulan-sub').each(function () {
            const judul = $(this).find('.susulan-judul').val().trim();
            if (!judul) return;

            const tipe = $(this).find('.susulan-tipe').val();
            const sub = {
                judul_kategori: judul,
                tipe_kategori: tipe,
                level: $(this).find('.susulan-level').val(),
                bobot: parseFloat($(this).find('.susulan-bobot').val()) || 0,
                ket_tipe: [],
                nilai_ket_tipe: [],
            };

            if (SUSULAN_TIPE_PILIHAN.includes(tipe)) {
                $(this).find('.susulan-opsi-row').each(function () {
                    const ket = $(this).find('.susulan-ket').val().trim();
                    const nil = $(this).find('.susulan-nilai-opsi').val().trim();
                    if (ket !== '' && nil !== '') {
                        sub.ket_tipe.push(ket);
                        sub.nilai_ket_tipe.push(nil);
                    }
                });
                if (sub.ket_tipe.length === 0 && !error) {
                    error = `Sub kriteria "${judul}" butuh minimal 1 opsi (keterangan + nilai).`;
                }
            }
            subs.push(sub);
        });

        if (!nama && subs.length === 0) return; // blok kosong diabaikan
        if (!nama && !error) error = 'Nama kriteria wajib diisi.';
        if (subs.length === 0 && !error) error = `Kriteria "${nama}" belum punya sub kriteria.`;
        const posisi = parseInt($(this).find('.susulan-posisi').val(), 10) || 99;
        kriteria.push({ nama_penilaian: nama, posisi: posisi, sub_kriteria: subs });
    });

    if (!error && kriteria.length === 0) error = 'Isi minimal satu kriteria dengan satu sub kriteria.';
    return { kriteria, error };
}

$(document).on('click', '#btnKirimSusulan', function () {
    const idEvaluated = $('.susulan-evaluated:checked').map(function () { return parseInt(this.value, 10); }).get();
    if (idEvaluated.length === 0) {
        Swal.fire('Peringatan', 'Pilih minimal satu karyawan yang dinilai.', 'warning');
        return;
    }

    const { kriteria, error } = collectSusulan();
    if (error) {
        Swal.fire('Peringatan', error, 'warning');
        return;
    }

    const totalSub = kriteria.reduce((n, k) => n + k.sub_kriteria.length, 0);
    const $btn = $(this);

    Swal.fire({
        title: 'Kirim penilaian susulan?',
        html: `${kriteria.length} kriteria / ${totalSub} sub kriteria akan ditambahkan ke <b>${idEvaluated.length}</b> karyawan.<br>Evaluator terdaftar akan diminta mengisi item susulan.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, kirim',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#6366f1',
    }).then(r => {
        if (!r.isConfirmed) return;

        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...');

        $.ajax({
            url: window.penilaianConfig.routes.susulanStore,
            type: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': window.penilaianConfig.csrfToken },
            data: JSON.stringify({ kode_form: susulanKode, id_evaluated: idEvaluated, kriteria: kriteria }),
        }).done(function (res) {
            $('#modalSusulan').modal('hide');
            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, confirmButtonColor: '#6366f1' });
            loadData();
        }).fail(function (xhr) {
            const errs = xhr.responseJSON?.errors;
            const msg = errs ? Object.values(errs).flat().map(susEsc).join('<br>') : susEsc(xhr.responseJSON?.message || 'Gagal menyimpan');
            Swal.fire({ icon: 'error', title: 'Gagal', html: msg, confirmButtonColor: '#ef4444' });
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fa-solid fa-paper-plane me-1"></i> Simpan &amp; Kirim ke Evaluator');
        });
    });
});

$(document).on('input', '.susulan-nama', function () {
    const sama = susulanKriteriaAsli.some(k => k.toLowerCase() === $(this).val().trim().toLowerCase());
    $(this).closest('.susulan-kriteria').find('.susulan-posisi').prop('disabled', sama);
});