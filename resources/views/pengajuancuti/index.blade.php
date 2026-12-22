@extends('layouts.app')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">


@section('content')
<div class="container-fluid">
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

    <!-- Modal Edit Pengajuan -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Pengajuan Cuti</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editForm" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="jenis_update" value="edit_data">

                        <div id="edit-warning-container"></div>

                        <div class="mb-3">
                            <label for="edit_tanggal_awal" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="edit_tanggal_awal" name="tanggal_awal" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tanggal_akhir" class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control" id="edit_tanggal_akhir" name="tanggal_akhir" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_durasi" class="form-label">Durasi (Hari)</label>
                            <input type="number" class="form-control" id="edit_durasi" name="durasi" required readonly>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tipe" class="form-label">Jenis Cuti</label>
                            <select name="tipe" id="edit_tipe" class="form-select" required>
                                <option value="{{ $emptySelection }}">Pilih Jenis Cuti</option>
                                @foreach ($leaveTypes as $typeValue => $typeMeta)
                                    <option value="{{ $typeValue }}">{{ $typeMeta['label'] ?? $typeValue }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_alasan" class="form-label">Alasan Cuti</label>
                            <textarea class="form-control" id="edit_alasan" name="alasan" rows="3" required></textarea>
                        </div>
                        <div class="mb-3" id="edit_surat_sakit_row" style="display: none;">
                            <label for="edit_surat_sakit" class="form-label">Surat Sakit</label>
                            <input type="file" class="form-control" id="edit_surat_sakit" name="surat_sakit" accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-muted">*Kosongkan jika tidak ingin mengubah surat sakit saat ini.</small>

                            <div id="current_surat_sakit_container" class="mt-2" style="display: none;">
                                <a href="#" target="_blank" id="link_current_surat_sakit" class="btn btn-sm btn-info text-white">
                                    <i class="bi bi-eye"></i> Lihat Surat Sakit Saat Ini
                                </a>
                            </div>
                        </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" id="btnSimpanEdit">Simpan Perubahan</button>
                        </div>
                    </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="approveModalLabel">Confirm Approval</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="approveForm" method="POST">
                        @csrf
                        @method('PUT')
                        <p>Apakah Disetujui?</p>
                        <div id="manager-row">
                            <div class="btn-group" role="group" aria-label="Approval Options">
                                <input type="radio" class="btn-check" name="approval" id="approveYes" value="{{ $approvalStatuses['approved'] }}" autocomplete="off" checked>
                                <label class="btn btn-outline-primary" for="approveYes" onclick="toggleAlasanManager(false)">Ya</label>

                                <input type="radio" class="btn-check" name="approval" id="approveNo" value="{{ $approvalStatuses['rejected'] }}" autocomplete="off">
                                <label class="btn btn-outline-danger" for="approveNo" onclick="toggleAlasanManager(true)">Tidak</label>
                            </div>

                            <div class="mt-3" id="alasanManagerInput" style="display: none;">
                                <label for="alasan_manager" class="form-label">Alasan Penolakan</label>
                                <textarea class="form-control" id="alasan_manager" name="alasan" rows="3"></textarea>
                            </div>
                        </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="d-flex justify-content-end">
                @can('Rekap Cuti')
                    <a href="{{ route('pengajuancuti.rekap') }}" class="btn btn-md click-primary mx-4" data-toggle="tooltip" data-placement="top" title="Rekap Pengajuan Cuti">Rekap Pengajuan Cuti</a>
                @endcan
                <a href="{{ route('pengajuancuti.create') }}" class="btn btn-md click-primary mx-4" data-toggle="tooltip" data-placement="top" title="Ajukan Cuti"><img src="{{ asset('icon/plus.svg') }}" class="" width="30px"> Ajukan Cuti</a>
            </div>
            <div class="card m-4">
                <div class="card-body table-responsive">
                    <h3 class="card-title text-center my-1">{{ __('Data Pengajuan Cuti') }}</h3>
                    <table class="table table-striped" id="jabatantable">
                        <thead>
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Nama Karyawan</th>
                                <th scope="col">Divisi</th>
                                <th scope="col">KODE</th>
                                <th scope="col">Kontak</th>
                                <th scope="col">Tipe</th>
                                <th scope="col">Alasan</th>
                                <th scope="col">Durasi</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Status</th>
                                <th scope="col">Alasan Manager</th>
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
<script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js"></script>
<script>
    const leaveTypesConfig = @json($leaveTypes);
    const defaultExcludedWeekdays = @json($excludedWeekdays);
    const approvalStatuses = @json($approvalStatuses);
    const postApprovalAllowedTypes = Object.keys(leaveTypesConfig).filter(
        (key) => Boolean(leaveTypesConfig[key] && leaveTypesConfig[key].allow_post_approval_switch)
    );
    const postApprovalLabelList = postApprovalAllowedTypes
        .map((key) => (leaveTypesConfig[key] && leaveTypesConfig[key].label) || key)
        .join(', ');

    function parseIsoDate(dateStr) {
        if (!dateStr) return null;
        const parts = String(dateStr).split(' ')[0].split('-');
        if (parts.length !== 3) return null;
        const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        return isNaN(date.getTime()) ? null : date;
    }

    function formatIsoDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function escapeHtml(text) {
        return $('<div>').text(text ?? '').html();
    }

    function getEditExcludedWeekdays() {
        const rowDays = $('#editForm').data('excluded_weekdays');
        return Array.isArray(rowDays) ? rowDays : defaultExcludedWeekdays;
    }

    function hitungDurasiCutiEdit() {
        const excludedWeekdays = getEditExcludedWeekdays();
        const startDate = parseIsoDate($('#edit_tanggal_awal').val());
        const endDate = parseIsoDate($('#edit_tanggal_akhir').val());

        if (!startDate || !endDate) {
            $('#edit_durasi').val(0);
            return;
        }

        let daysDifference = 0;
        const currentDate = new Date(startDate.getTime());

        while (currentDate <= endDate) {
            const dayOfWeek = currentDate.getDay();
            if (!excludedWeekdays.includes(dayOfWeek)) {
                daysDifference++;
            }
            currentDate.setDate(currentDate.getDate() + 1);
        }

        $('#edit_durasi').val(daysDifference > 0 ? daysDifference : 0);
    }

    function calculateEditFixedDuration(meta, isUserEvent) {
        const fixedDays = Number(meta.fixed_duration_days);
        const startDateStr = $('#edit_tanggal_awal').val();
        $('#edit_durasi').val(fixedDays);

        if (!startDateStr) {
            $('#edit_tanggal_akhir').val('');
            return;
        }

        const startDate = parseIsoDate(startDateStr);
        if (!startDate) {
            $('#edit_tanggal_akhir').val('');
            return;
        }

        if (meta.disallow_past_start_date && isUserEvent) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            if (startDate < today) {
                alert('Tanggal awal tidak boleh kurang dari hari ini!');
                $('#edit_tanggal_akhir').val('');
                return;
            }
        }

        const endDate = new Date(startDate.getTime());
        if (meta.fixed_duration_mode === 'calendar') {
            endDate.setDate(endDate.getDate() + (fixedDays - 1));
        } else {
            let daysCounted = 0;
            while (daysCounted < fixedDays) {
                const dayOfWeek = endDate.getDay();
                if (dayOfWeek !== 6 && dayOfWeek !== 0) {
                    daysCounted++;
                }
                if (daysCounted < fixedDays) {
                    endDate.setDate(endDate.getDate() + 1);
                }
            }
        }

        $('#edit_tanggal_akhir').val(formatIsoDate(endDate));
    }

    function openApproveModal(updateUrl) {
        $('#approveForm').attr('action', updateUrl);
        $('#approveYes').prop('checked', true);
        toggleAlasanManager(false);
        $('#approveModal').modal('show');
    }

    function toggleAlasanManager(show) {
        if (show) {
            document.getElementById('alasanManagerInput').style.display = 'block';
        } else {
            document.getElementById('alasanManagerInput').style.display = 'none';
            document.getElementById('alasan_manager').value = '';
        }
    }

    function openEditModalFromRow(row) {
        const approvalStatus = String(row.approval_manager ?? approvalStatuses.pending);
        const isProcessed = approvalStatus === approvalStatuses.approved || approvalStatus === approvalStatuses.rejected;

        $('#editForm').attr('action', row.update_url);
        $('#editForm').data('approval_status', approvalStatus);
        $('#editForm').data('excluded_weekdays', row.requester_excluded_weekdays || defaultExcludedWeekdays);

        if (isProcessed) {
            $('#edit_tipe option').each(function () {
                const optVal = $(this).val();
                const isAllowed = postApprovalAllowedTypes.includes(optVal) || optVal === row.tipe;
                $(this).prop('disabled', !isAllowed).toggle(isAllowed);
            });
        } else {
            $('#edit_tipe option').prop('disabled', false).show();
        }

        $('#edit_tipe').val(row.tipe);
        $('#edit_tanggal_awal').val(String(row.tanggal_awal || '').split(' ')[0]);
        $('#edit_tanggal_akhir').val(String(row.tanggal_akhir || '').split(' ')[0]);
        $('#edit_durasi').val(row.durasi);
        $('#edit_alasan').val(row.alasan || '');
        $('#edit_surat_sakit').val('');

        if (row.surat_sakit_url) {
            $('#current_surat_sakit_container').show();
            $('#link_current_surat_sakit').attr('href', row.surat_sakit_url);
        } else {
            $('#current_surat_sakit_container').hide();
        }

        $('#edit_tipe').css({ 'pointer-events': 'auto', 'background-color': '' });
        $('#edit_tipe').trigger('change');
        $('#editModal').modal('show');
    }

    $(document).ready(function () {
        const iconDoc = @json(asset('icon/assept-document.svg'));
        const iconApprove = @json(asset('icon/clipboard-primary.svg'));
        const iconTrash = @json(asset('icon/trash-danger.svg'));
        const csrfToken = @json(csrf_token());

        var table = $('#jabatantable').DataTable({
            "ajax": {
                "url": "{{ route('getPengajuanCuti') }}",
                "type": "GET",
                "beforeSend": function () {
                    $('#loadingModal').modal('show');
                    $('#loadingModal').on('show.bs.modal', function () {
                        $('#loadingModal').removeAttr('inert');
                    });
                },
                "complete": function () {
                    setTimeout(() => {
                        $('#loadingModal').modal('hide');
                        $('#loadingModal').on('hidden.bs.modal', function () {
                            $('#loadingModal').attr('inert', true);
                        });
                    }, 1000);
                }
            },
            "columns": [
                {"data": "tanggal_awal", "visible": false},
                {"data": "karyawan.nama_lengkap"},
                {"data": "karyawan.divisi"},
                {"data": "karyawan.jabatan", "visible": false},
                {"data": "kontak"},
                {"data": "tipe"},
                {"data": "alasan"},
                {
                    "data": null,
                    "render": function(data) {
                        return data.durasi + ' Hari';
                    }
                },
                {
                    "data": null,
                    "render": function(data) {
                        moment.locale('id');
                        return moment(data.tanggal_awal).format('DD MMMM YYYY') + ' s/d ' + moment(data.tanggal_akhir).format('DD MMMM YYYY');
                    }
                },
                {
                    "data": null,
                    "render": function(data) {
                        const status = String(data.approval_manager ?? '');
                        const label = escapeHtml(data.status_badge_label || data.status_label || '-');
                        if (status === approvalStatuses.pending) {
                            return `
                                <span class="badge rounded-pill bg-warning text-dark">
                                    <i class="bi bi-hourglass-split me-1"></i> ${label}
                                </span>`;
                        } else if (status === approvalStatuses.approved) {
                            return `
                                <span class="badge rounded-pill bg-success">
                                    <i class="bi bi-check-circle me-1"></i> ${label}
                                </span>`;
                        } else if (status === approvalStatuses.rejected) {
                            return `
                                <span class="badge rounded-pill bg-danger">
                                    <i class="bi bi-x-circle me-1"></i> ${label}
                                </span>`;
                        }
                        return `<span class="badge rounded-pill bg-secondary">${label}</span>`;
                    }
                },
                {
                    "data": null,
                    "render": function(data) {
                        return data.alasan_manager == null ? '-' : escapeHtml(data.alasan_manager);
                    }
                },
                {
                    "data": null,
                    "render": function(data) {
                        let actions = '<div class="dropdown">';
                        actions += '<button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>';
                        actions += '<div class="dropdown-menu">';

                        if (data.can_view_pdf) {
                            actions += `<a class="dropdown-item" href="${escapeHtml(data.pdf_url)}"><img src="${iconDoc}" style="width:24px" class=""> Form PDF</a>`;
                        }

                        if (data.surat_sakit_url) {
                            actions += `<a class="dropdown-item" href="${escapeHtml(data.surat_sakit_url)}" target="_blank"><img src="${iconDoc}" style="width:24px" class=""> View Surat Sakit</a>`;
                        }

                        if (data.can_edit) {
                            actions += '<button type="button" class="dropdown-item btn-edit-cuti">';
                            actions += '<i class="bi bi-pencil-square" style="font-size: 1.1rem; margin-right:5px; color:#0d6efd;"></i> Edit Data';
                            actions += '</button>';
                        }

                        if (data.show_approve_action) {
                            if (data.can_approve) {
                                actions += `<button type="button" class="dropdown-item btn-approve-cuti" data-url="${escapeHtml(data.update_url)}"><img src="${iconApprove}" class=""> Approve</button>`;
                            } else {
                                actions += `<button type="button" class="dropdown-item disabled"><img src="${iconApprove}" class=""> Approve</button>`;
                            }
                        }

                        actions += `<form onsubmit="return confirm('Apakah Anda Yakin ?');" action="${escapeHtml(data.delete_url)}" method="POST">`;
                        actions += `<input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">`;
                        actions += '<input type="hidden" name="_method" value="DELETE">';
                        if (data.can_delete) {
                            actions += `<button type="submit" class="dropdown-item"><img src="${iconTrash}" class=""> Hapus</button>`;
                        } else {
                            actions += `<button type="submit" class="dropdown-item disabled"><img src="${iconTrash}" class=""> Hapus</button>`;
                        }
                        actions += '</form>';

                        actions += '</div></div>';
                        return actions;
                    }
                }
            ],
            "order": [[0, 'desc']],
            "columnDefs": [{"targets": [0], "type": "date"}],
        });

        $('#jabatantable tbody').on('click', '.btn-edit-cuti', function () {
            const rowData = table.row($(this).closest('tr')).data();
            if (rowData) {
                openEditModalFromRow(rowData);
            }
        });

        $('#jabatantable tbody').on('click', '.btn-approve-cuti', function () {
            const updateUrl = $(this).data('url');
            if (updateUrl) {
                openApproveModal(updateUrl);
            }
        });

        $('#approveForm').on('submit', function(e) {
            e.preventDefault();

            var form = $(this);
            var url = form.attr('action');

            $.ajax({
                type: "POST",
                url: url,
                data: form.serialize(),
                success: function() {
                    $('#approveModal').modal('hide');
                    $('#jabatantable').DataTable().ajax.reload(null, false);
                    $('#alert-success').remove();
                    $('#content-wrapper').prepend(`
                        <div id="alert-success" class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                            Data berhasil disetujui!
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    `);
                },
                error: function(xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Gagal menyimpan data!';
                    alert(msg);
                }
            });
        });

        $('#editForm').on('submit', function(e) {
            e.preventDefault();

            var form = $(this)[0];
            var formData = new FormData(form);
            var url = $(this).attr('action');

            $('#edit-warning-container .alert-danger').remove();

            $.ajax({
                type: "POST",
                url: url,
                data: formData,
                contentType: false,
                processData: false,
                success: function() {
                    $('#editModal').modal('hide');
                    $('#jabatantable').DataTable().ajax.reload(null, false);
                    $('#alert-success').remove();
                    $('#content-wrapper').prepend(`
                        <div id="alert-success" class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                            Data berhasil diubah!
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    `);
                },
                error: function(xhr) {
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        var errors = xhr.responseJSON.errors;
                        var errorMsg = '<ul class="mb-0" style="padding-left: 20px;">';
                        $.each(errors, function(key, value) {
                            errorMsg += '<li>' + escapeHtml(value[0]) + '</li>';
                        });
                        errorMsg += '</ul>';

                        $('#edit-warning-container').prepend(`
                            <div class="alert alert-danger py-2" role="alert">
                                <small><strong>Gagal menyimpan:</strong><br>${errorMsg}</small>
                            </div>
                        `);
                    } else {
                        alert('Gagal menyimpan data! Terjadi kesalahan sistem.');
                    }
                }
            });
        });

        $('#edit_tanggal_awal, #edit_tanggal_akhir').on('change', function (eventDate) {
            const selectedType = $('#edit_tipe').val();
            const meta = leaveTypesConfig[selectedType] || null;

            if (meta && meta.fixed_duration_days) {
                if (this.id === 'edit_tanggal_awal') {
                    calculateEditFixedDuration(meta, eventDate.isTrigger !== true);
                }
                return;
            }

            hitungDurasiCutiEdit();
        });

        $('#edit_tipe').on('change', function (e) {
            const selectedType = $(this).val();
            const meta = leaveTypesConfig[selectedType] || null;
            const approvalStatus = String($('#editForm').data('approval_status') ?? approvalStatuses.pending);
            const isProcessed = approvalStatus === approvalStatuses.approved || approvalStatus === approvalStatuses.rejected;

            $('#edit_surat_sakit_row').hide();
            $('#btnSimpanEdit').show();
            $('#edit-warning-container').html('');

            $('#edit_tanggal_awal').prop('readonly', false);
            $('#edit_tanggal_akhir').prop('readonly', false);
            $('#edit_alasan').prop('readonly', false);

            if (isProcessed) {
                if (meta && meta.allow_post_approval_switch) {
                    if (meta.requires_attachment_field) {
                        $('#edit_surat_sakit_row').show();
                        $('#edit_surat_sakit').prop('disabled', false);
                    }
                    if (e.isTrigger !== true) {
                        hitungDurasiCutiEdit();
                    }

                    $('#edit-warning-container').html(`
                        <div class="alert alert-info py-2" role="alert">
                            <small><i class="bi bi-info-circle"></i> Status sudah diproses. Anda hanya diizinkan mengubah menjadi <strong>${escapeHtml(meta.label || selectedType)}</strong> (Anda dapat menyesuaikan tanggal &amp; melampirkan surat).</small>
                        </div>
                    `);
                } else {
                    $('#edit_tanggal_awal').prop('readonly', true);
                    $('#edit_tanggal_akhir').prop('readonly', true);
                    $('#edit_alasan').prop('readonly', true);
                    $('#btnSimpanEdit').hide();

                    $('#edit-warning-container').html(`
                        <div class="alert alert-warning py-2" role="alert">
                            <small><i class="bi bi-info-circle"></i> Status sudah diproses. Anda hanya dapat mengubah data jika mengubah tipe menjadi <strong>${escapeHtml(postApprovalLabelList)}</strong>.</small>
                        </div>
                    `);
                }
                return;
            }

            if (!meta) {
                $('#edit_durasi').val('');
                return;
            }

            if (meta.requires_attachment_field) {
                $('#edit_surat_sakit_row').show();
            }

            if (meta.fixed_duration_days) {
                $('#edit_tanggal_akhir').prop('readonly', true);
                if (e.isTrigger !== true) {
                    calculateEditFixedDuration(meta, true);
                } else {
                    $('#edit_durasi').val(meta.fixed_duration_days);
                }
                return;
            }

            if (meta.clear_duration_on_select && e.isTrigger !== true) {
                $('#edit_durasi').val('');
                return;
            }

            if (e.isTrigger !== true) {
                hitungDurasiCutiEdit();
            }
        });
    });
</script>
@endpush
@endsection
