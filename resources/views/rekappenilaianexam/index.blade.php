@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="modal fade" id="detailPenilaianModal" tabindex="-1" aria-labelledby="detailPenilaianModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailPenilaianModalLabel">Detail Feedback Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 id="modalNamaMateri" class="text-center mb-3 fw-bold"></h6>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Peserta Di-assign:</span>
                        <span id="modalPesertaDiassign" class="badge bg-info text-dark"></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Responden:</span>
                        <span id="modalTotalResponden" class="badge bg-primary"></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Nilai:</span>
                        <span id="modalTotalNilai" class="badge bg-secondary"></span>
                    </div>
                    <hr>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>😍 (4) Sangat Baik</span>
                            <span class="text-dark fw-bold" id="modalSangatBaik">0</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>🙂 (3) Baik</span>
                            <span class="text-dark fw-bold" id="modalBaik">0</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>😐 (2) Cukup</span>
                            <span class="text-dark fw-bold" id="modalCukup">0</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>🙁 (1) Kurang</span>
                            <span class="text-dark fw-bold" id="modalBuruk">0</span>
                        </li>
                    </ul>

                    <div id="modalKomentarSection" class="d-none">
                        <hr>
                        <h6 class="fw-bold mb-2">Saran / Komentar Peserta (Anonim)</h6>
                        <div id="modalKomentarList" class="list-group" style="max-height: 220px; overflow-y: auto;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="loadingModal" tabindex="-1" aria-labelledby="spinnerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="cube">
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_y"></div>
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_z"></div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-12 d-flex my-2 justify-content-end">
            <a class="btn click-primary mx-1" href="{{ route('exam.index') }}">Kembali ke Data Exam</a>
        </div>
        <div class="col-md-12">
            <div class="card m-4" style="width: 96%">
                <div class="card-body d-flex justify-content-center flex-wrap gap-2">
                    <div class="col-md-4 mx-1">
                        <label for="tahun" class="form-label">Tahun</label>
                        <select id="tahun" class="form-select">
                            @php
                            $tahun_sekarang = now()->year;
                            for ($tahun = 2020; $tahun <= $tahun_sekarang + 2; $tahun++) {
                                $selected = $tahun == $tahun_sekarang ? 'selected' : '';
                                echo "<option value=\"$tahun\" $selected>$tahun</option>";
                            }
                            @endphp
                        </select>
                    </div>
                    <div class="col-md-4 mx-1">
                        <label for="bulan" class="form-label">Bulan</label>
                        <select id="bulan" class="form-select">
                            @php
                            $bulan_sekarang = now()->month;
                            $nama_bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                            for ($bulan = 1; $bulan <= 12; $bulan++) {
                                $selected = $bulan == $bulan_sekarang ? 'selected' : '';
                                echo "<option value=\"$bulan\" $selected>{$nama_bulan[$bulan - 1]}</option>";
                            }
                            @endphp
                        </select>
                    </div>
                    <div class="col-md-2 mx-1">
                        <button type="button" onclick="filterData()" class="btn click-primary" style="margin-top: 32px">Cari Data</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12">
            <div class="card m-4">
                <div class="card-body table-responsive">
                    <h3 class="card-title text-center my-1">{{ __('Data Feedback Exam') }}</h3>
                    <div id="rekapErrorAlert" class="alert alert-danger d-none mt-2" role="alert"></div>
                    <table class="table table-striped" id="rekappenilaiantable">
                        <thead>
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Kode Exam</th>
                                <th scope="col">Nama Materi</th>
                                <th scope="col">Tanggal Pengajuan</th>
                                <th scope="col">Tanggal Pelaksanaan</th>
                                <th scope="col">Nama Perusahaan</th>
                                <th scope="col">Pax</th>
                                <th scope="col">Responden</th>
                                <th scope="col">Total Nilai</th>
                                <th scope="col">Rata-rata Penilaian</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .loader {
        position: relative;
        text-align: center;
        margin: 15px auto 35px auto;
        z-index: 9999;
        display: block;
        width: 80px;
        height: 80px;
        border: 10px solid rgba(0, 0, 0, .3);
        border-radius: 50%;
        border-top-color: #000;
        animation: spin 1s ease-in-out infinite;
        -webkit-animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
        to {
            -webkit-transform: rotate(360deg);
        }
    }

    @-webkit-keyframes spin {
        to {
            -webkit-transform: rotate(360deg);
        }
    }
    .modal-content {
        border-radius: 0px;
        box-shadow: 0 0 20px 8px rgba(0, 0, 0, 0.7);
    }

    .modal-backdrop.show {
        opacity: 0.75;
    }

    .loader-txt p {
        font-size: 13px;
        color: #666;
    }
    .loader-txt small {
        font-size: 11.5px;
        color: #999;
    }
</style>

@push('js')
<script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/locale/id.min.js"></script>

<script>
    var table;
    var rowDataMap = {};

    function formatIsoDate(dateStr) {
        if (!dateStr) return '-';
        var m = moment(String(dateStr).substring(0, 10), 'YYYY-MM-DD');
        return m.isValid() ? m.format('LL') : '-';
    }

    function scoreEmoji(score) {
        var map = { 4: '😍 (4)', 3: '🙂 (3)', 2: '😐 (2)', 1: '🙁 (1)' };
        return map[score] || String(score);
    }

    $(document).ready(function(){
        moment.locale('id');

        $('#loadingModal')
            .on('show.bs.modal', function () {
                $(this).removeAttr('inert');
            })
            .on('hidden.bs.modal', function () {
                $(this).attr('inert', true);
            });

        table = $('#rekappenilaiantable').DataTable({
            "ajax": {
                "url": "{{ route('exam.rekap-penilaian.data') }}",
                "type": "GET",
                "dataSrc": function (json) {
                    $('#rekapErrorAlert').addClass('d-none').text('');
                    rowDataMap = {};
                    var rows = (json && Array.isArray(json.data)) ? json.data : [];
                    rows.forEach(function (r) {
                        rowDataMap[r.id] = r;
                    });
                    return rows;
                },
                "data": function (d) {
                    d.tahun = $('#tahun').val();
                    d.bulan = $('#bulan').val();
                },
                "beforeSend": function () {
                    $('#loadingModal').modal('show');
                },
                "complete": function () {
                    setTimeout(function () {
                        $('#loadingModal').modal('hide');
                    }, 400);
                },
                "error": function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Gagal memuat data rekap penilaian exam.';
                    $('#rekapErrorAlert').removeClass('d-none').text(msg);
                }
            },
            "columns": [
                {
                    "data": null,
                    "orderable": false,
                    "render": function (data, type, row, meta) {
                        return meta.row + 1;
                    }
                },
                {
                    "data": "kode_exam",
                    "render": $.fn.dataTable.render.text()
                },
                {
                    "data": "nama_materi",
                    "render": $.fn.dataTable.render.text()
                },
                {
                    "data": "tanggal_pengajuan",
                    "render": function (data, type) {
                        if (type === 'sort' || type === 'type') {
                            return data ? String(data).substring(0, 10) : '';
                        }
                        return formatIsoDate(data);
                    }
                },
                {
                    "data": null,
                    "render": function (data, type) {
                        if (type === 'sort' || type === 'type') {
                            return data.tanggal_mulai ? String(data.tanggal_mulai).substring(0, 10) : '';
                        }
                        if (data.tanggal_mulai && data.tanggal_selesai) {
                            return formatIsoDate(data.tanggal_mulai) + ' s/d ' + formatIsoDate(data.tanggal_selesai);
                        }
                        return '-';
                    }
                },
                {
                    "data": "nama_perusahaan",
                    "render": $.fn.dataTable.render.text()
                },
                {
                    "data": "pax",
                    "render": function (data) {
                        return parseInt(data ?? 0, 10);
                    }
                },
                {
                    "data": null,
                    "render": function (data, type) {
                        var responden = parseInt(data.total_responden ?? 0, 10);
                        var assigned = parseInt(data.peserta_diassign ?? 0, 10);
                        var pax = parseInt(data.pax ?? 0, 10);
                        if (type === 'sort' || type === 'type') {
                            return responden;
                        }
                        var target = assigned > 0 ? assigned : pax;
                        var badgeClass = responden === 0
                            ? 'bg-secondary'
                            : (target > 0 && responden >= target ? 'bg-success' : 'bg-warning text-dark');
                        return `<span class="badge ${badgeClass}">${responden} / ${target}</span>`
                            + (assigned > 0 ? `<br><small class="text-muted">Assigned: ${assigned}</small>` : '');
                    }
                },
                {
                    "data": "total_nilai",
                    "render": function (data) {
                        return parseInt(data ?? 0, 10);
                    }
                },
                {
                    "data": "rata_rata",
                    "render": function (data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            return parseFloat(data ?? 0);
                        }
                        if (parseInt(row.total_responden ?? 0, 10) === 0) {
                            return '<span class="text-muted">Belum ada</span>';
                        }
                        return '<strong>' + parseFloat(data).toFixed(2) + '</strong> / 4';
                    }
                },
                {
                    "data": null,
                    "orderable": false,
                    "render": function (data, type, row) {
                        return `<button type="button" class="btn btn-sm click-primary btn-lihat-detail" data-exam-id="${row.id}"><i class="fa-solid fa-clipboard-check"></i> Detail</button>`;
                    }
                }
            ],
            "order": [[4, 'desc']]
        });

        $('#rekappenilaiantable tbody').on('click', '.btn-lihat-detail', function () {
            var examId = $(this).data('exam-id');
            var row = rowDataMap[examId];
            if (!row) return;

            var detail = row.detail || {};

            $('#modalNamaMateri').text('Materi: ' + (row.nama_materi || '-'));
            $('#modalPesertaDiassign').text((detail.peserta_diassign ?? 0) + ' Orang');
            $('#modalTotalResponden').text((detail.total_responden ?? 0) + ' Orang');
            $('#modalTotalNilai').text(row.total_nilai ?? 0);
            $('#modalSangatBaik').text(detail.sangat_baik ?? 0);
            $('#modalBaik').text(detail.baik ?? 0);
            $('#modalCukup').text(detail.cukup ?? 0);
            $('#modalBuruk').text(detail.buruk ?? 0);

            var komentarList = Array.isArray(detail.komentar_list) ? detail.komentar_list : [];
            var $komentarContainer = $('#modalKomentarList').empty();
            if (komentarList.length > 0) {
                $('#modalKomentarSection').removeClass('d-none');
                komentarList.forEach(function (item) {
                    var $itemEl = $('<div></div>').addClass('list-group-item');
                    var $meta = $('<div></div>').addClass('d-flex justify-content-between small text-muted mb-1');
                    $meta.append($('<span></span>').addClass('fw-semibold text-dark').text(scoreEmoji(item.nilai_emote)));
                    $meta.append($('<span></span>').text(item.created_at || '-'));
                    var $body = $('<div></div>').addClass('small').text(item.komentar || '');
                    $itemEl.append($meta, $body);
                    $komentarContainer.append($itemEl);
                });
            } else {
                $('#modalKomentarSection').addClass('d-none');
            }

            $('#detailPenilaianModal').modal('show');
        });
    });

    function filterData() {
        table.ajax.reload();
    }
</script>
@endpush
@endsection
