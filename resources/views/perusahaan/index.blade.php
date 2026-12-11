@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="modal fade" id="loadingModal" tabindex="-1" aria-labelledby="spinnerModalLabel" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="cube">
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_y"></div>
                <div class="cube_item cube_x"></div>
                <div class="cube_item cube_z"></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="mergeModal" tabindex="-1" aria-labelledby="mergeModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="mergeModalLabel">Penggabungan Data Perusahaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formMergeData">
                        <div class="mb-3">
                            <label for="primary_id" class="form-label">Perusahaan Utama (Dipertahankan)</label>
                            <select class="form-select" id="primary_id" name="primary_id" style="width: 100%;" required>
                                <option value="">Pilih Perusahaan Utama</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="duplicate_id" class="form-label">Perusahaan Duplikat (Digabungkan & Dihapus)</label>
                            <select class="form-select" id="duplicate_id" name="duplicate_id" style="width: 100%;" required>
                                <option value="">Pilih Perusahaan Duplikat</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btnProsesMerge">Proses Penggabungan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="d-flex justify-content-end align-items-center">
                @can('Edit Perusahaan')
                    <button type="button" class="btn btn-md btn-warning mx-2" data-bs-toggle="modal" data-bs-target="#mergeModal">
                        Gabungkan Duplikat
                    </button>
                @endcan
                @can('Create Perusahaan')
                    <a href="{{ route('perusahaan.create') }}" class="btn btn-md click-primary mx-4" data-toggle="tooltip" data-placement="top" title="Tambah Perusahaan"><img src="{{ asset('icon/plus.svg') }}" class="" width="30px"> Data Perusahaan</a>
                @endcan
            </div>
            <div class="card m-4">
                <div class="card-body table-responsive">
                    <h3 class="card-title text-center my-1">{{ __('Data Perusahaan') }}</h3>
                    <table class="table table-striped" id="perusahaantable">
                        <thead>
                          <tr>
                            <th scope="col">No</th>
                            <th scope="col">Nama Perusahaan</th>
                            <th scope="col">Kategori Perusahaan</th>
                            <th scope="col">Wilayah</th>
                            <th scope="col">Sales</th>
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

    .loader-txt {
    p {
        font-size: 13px;
        color: #666;
        small {
        font-size: 11.5px;
        color: #999;
        }
    }
    }
</style>
@push('js')
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/1.5.6/css/buttons.dataTables.min.css">
<script src="https://cdn.datatables.net/buttons/1.5.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.6/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function(){
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        var esc = window.escapeHtml || function(v) {
            if (v === null || v === undefined) return '';
            return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };

        // Helper modal loading aman terhadap race condition transisi Bootstrap 5
        var loadingTargetVisible = false;
        var loadingTransitioning = false;
        var loadingEl = document.getElementById('loadingModal');
        function getLoadingModal() {
            if (!loadingEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return null;
            return bootstrap.Modal.getInstance(loadingEl) || new bootstrap.Modal(loadingEl, { backdrop: 'static', keyboard: false });
        }
        if (loadingEl) {
            loadingEl.addEventListener('show.bs.modal', function() { loadingTransitioning = true; loadingEl.removeAttribute('inert'); });
            loadingEl.addEventListener('shown.bs.modal', function() {
                loadingTransitioning = false;
                if (!loadingTargetVisible) { var m = getLoadingModal(); if (m) m.hide(); }
            });
            loadingEl.addEventListener('hide.bs.modal', function() { loadingTransitioning = true; });
            loadingEl.addEventListener('hidden.bs.modal', function() {
                loadingTransitioning = false;
                loadingEl.setAttribute('inert', true);
                if (loadingTargetVisible) { var m = getLoadingModal(); if (m) m.show(); }
            });
        }
        function showLoading() {
            loadingTargetVisible = true;
            var m = getLoadingModal();
            if (m && !loadingTransitioning && !m._isShown) m.show();
        }
        function hideLoading() {
            loadingTargetVisible = false;
            var m = getLoadingModal();
            if (m && !loadingTransitioning && m._isShown) m.hide();
        }

        var table = $('#perusahaantable').DataTable({
            "processing": true,
            "serverSide": true,
            "searchDelay": 350,
            "pageLength": 25,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
            "dom": 'Blfrtip',
            "buttons": [
                {
                    extend: 'excel',
                    text: 'Export to Excel',
                    exportOptions: {
                        columns: [ 1, 2, 3, 4 ]
                    },
                    filename: 'Inixindo E-office Data Perusahaan',
                },
                {
                    extend: 'pdf',
                    text: 'Export to PDF',
                    exportOptions: {
                        columns: [ 1, 2, 3, 4 ]
                    },
                    filename: 'Inixindo E-office Data Perusahaan',
                    customize: function(doc) {
                        doc.content[1].table.widths = ['*', '*', '*', '*'];
                        doc.content.splice(0, 1, {
                            text: 'Inixindo E-Office Data Perusahaan',
                            fontSize: 12,
                            alignment: 'center',
                            margin: [0, 0, 0, 12]
                        });
                        doc['footer'] = function(currentPage, pageCount) {
                            return {
                                text: 'Data Perusahaan ' + currentPage.toString() + ' of ' + pageCount,
                                alignment: 'center',
                                margin: [0, 0, 0, 12]
                            };
                        };
                    }
                }
            ],
            "ajax": {
                "url": "{{ route('getPerusahaanall') }}",
                "type": "GET"
            },
            "columns": [
                {
                    "data": null,
                    "orderable": false,
                    "searchable": false,
                    "render": function(data, type, row, meta) {
                        return meta.settings._iDisplayStart + meta.row + 1;
                    }
                },
                {
                    "data": "nama_perusahaan",
                    "render": function(data, type, row) {
                        var safeNama = esc(data);
                        if (type !== 'display') {
                            return data || '';
                        }
                        var countRkms = row.rkms_count || 0;
                        var countPeserta = row.peserta_count || 0;
                        var countContacts = row.contacts_count || 0;
                        var countPeluang = row.peluang_count || 0;

                        var countBadge = `<br><small class="text-muted">
                            [RKM: ${countRkms}]
                            [Peserta: ${countPeserta}]
                            [Contact: ${countContacts}]
                            [Peluang: ${countPeluang}]
                        </small>`;

                        if (row.isDuplicate) {
                            return `<span class="text-danger fw-bold">${safeNama} (Duplikat)</span>` + countBadge;
                        }
                        return `<span class="fw-bold">${safeNama}</span>` + countBadge;
                    }
                },
                { "data": "kategori_perusahaan", "render": $.fn.dataTable.render.text() },
                { "data": "lokasi", "render": $.fn.dataTable.render.text() },
                { "data": "sales_key", "render": $.fn.dataTable.render.text() },
                {
                    "data": null,
                    "orderable": false,
                    "searchable": false,
                    "render": function(data, type, row) {
                        var actions = "";
                        @if (auth()->user()->can('Edit Perusahaan') || auth()->user()->can('Delete Perusahaan'))
                            actions += '<div class="dropdown">';
                            actions += '<button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>';
                            actions += '<div class="dropdown-menu">';
                            actions += '<a class="dropdown-item" href="{{ url('/perusahaan') }}/' + row.id + '" data-toggle="tooltip" data-placement="top" title="Detail Perusahaan"><img src="{{ asset('icon/clipboard-primary.svg') }}" class=""> Detail</a>';
                            @can('Edit Perusahaan')
                            actions += '<a class="dropdown-item" href="{{ url('/perusahaan') }}/' + row.id + '/edit"><img src="{{ asset('icon/edit-warning.svg') }}" class=""> Edit</a>';
                            @endcan
                            @can('Delete Perusahaan')
                            actions += '<form onsubmit="return confirm(\'Apakah Anda Yakin ?\');" action="{{ url('/perusahaan') }}/' + row.id + '" method="POST">';
                            actions += '@csrf';
                            actions += '@method('DELETE')';
                            actions += '<button type="submit" class="dropdown-item"><img src="{{ asset('icon/trash-danger.svg') }}" class=""> Hapus</button>';
                            actions += '</form>';
                            @endcan
                            actions += '</div>';
                            actions += '</div>';
                        @else
                            actions += '<div class="dropdown">';
                            actions += '<button class="btn dropdown-toggle disabled" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>';
                            actions += '<div class="dropdown-menu">';
                            actions += '<a class="dropdown-item" href="{{ url('/perusahaan') }}/' + row.id + '"><img src="{{ asset('icon/clipboard-primary.svg') }}" class=""> Detail</a>';
                            actions += '</div>';
                            actions += '</div>';
                        @endif
                        return actions;
                    }
                }
            ],
            "order": [[1, 'asc']]
        });

        // Select2 AJAX untuk Modal Merge (default tampilkan duplikat, ketik untuk cari semua perusahaan)
        var mergeSelectInitialized = false;
        $('#mergeModal').on('shown.bs.modal', function () {
            if (!mergeSelectInitialized) {
                $('#primary_id, #duplicate_id').select2({
                    dropdownParent: $('#mergeModal'),
                    placeholder: "Kosong = tampilkan duplikat, atau ketik nama perusahaan...",
                    allowClear: true,
                    ajax: {
                        url: "{{ route('getPerusahaanall') }}",
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                mode: 'merge',
                                q: params.term || '',
                                page: params.page || 1
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: data.results || [],
                                pagination: data.pagination || { more: false }
                            };
                        },
                        cache: true
                    }
                });
                mergeSelectInitialized = true;
            }
            $('#primary_id').val(null).trigger('change');
            $('#duplicate_id').val(null).trigger('change');
        });

        // Eksekusi proses penggabungan via AJAX
        $('#btnProsesMerge').on('click', function() {
            var primaryId = $('#primary_id').val();
            var duplicateId = $('#duplicate_id').val();

            if (!primaryId || !duplicateId) {
                alert('Pilih data perusahaan utama dan duplikat terlebih dahulu.');
                return;
            }

            if (primaryId === duplicateId) {
                alert('Perusahaan utama dan duplikat tidak boleh sama.');
                return;
            }

            if(confirm('Aksi ini akan memindahkan semua data relasi dan menghapus perusahaan duplikat secara permanen. Proses ini tidak dapat dibatalkan. Lanjutkan?')) {
                $('#mergeModal').modal('hide');
                showLoading();

                $.ajax({
                    url: "{{ route('perusahaan.merge') }}",
                    type: "POST",
                    data: {
                        primary_id: primaryId,
                        duplicate_id: duplicateId
                    },
                    success: function(response) {
                        hideLoading();
                        if(response.status === 'success') {
                            alert(response.message);
                            $('#formMergeData')[0].reset();
                            table.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        hideLoading();
                        var errorMsg = xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan internal server.';
                        alert('Kesalahan Sistem: ' + errorMsg);
                        table.ajax.reload(null, false);
                    }
                });
            }
        });
    });
</script>
@endpush
@endsection