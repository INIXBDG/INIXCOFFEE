@extends('layouts.app')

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

        <!-- Modal Exam EC-Council -->
        <div class="modal fade" id="examEcCouncilModal" tabindex="-1" aria-labelledby="examEcCouncilModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="examEcCouncilModalLabel">Generate Absensi Exam EC-Council</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="formExamEcCouncil" action="{{ route('absensi.exam') }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf

                        <div class="modal-body">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="materi_id" class="form-label">Pilih Materi Exam</label>
                                    <select name="materi_id" id="materi_id" class="form-select select2" required>
                                        <option value="">-- Pilih Materi --</option>
                                        @foreach ($materi as $item)
                                            <option value="{{ $item->id }}">{{ $item->nama_materi }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="tgl_exam" class="form-label">Tanggal Exam</label>
                                    <input type="date" name="tgl_exam" id="tgl_exam" class="form-control" required>
                                </div>
                            </div>

                            <div class="card mt-4">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">Daftar Peserta Exam</h6>
                                </div>
                                <div class="card-body" id="peserta-container">
                                    <div class="row peserta-row mb-3 align-items-end" data-index="0">
                                        <div class="col-md-5">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" name="peserta[0][nama]" class="form-control" required
                                                placeholder="Nama lengkap peserta">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Email</label>
                                            <input type="email" name="peserta[0][email]" class="form-control" required
                                                placeholder="email@contoh.com">
                                        </div>
                                        <div class="col-md-2">
                                            <button type="button" class="btn btn-danger btn-sm remove-peserta"
                                                style="margin-top: 32px;">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-footer">
                                    <button type="button" id="btn-tambah-peserta" class="btn btn-primary btn-sm">
                                        <i class="bi bi-plus-lg"></i> Tambah Peserta
                                    </button>
                                </div>
                            </div>

                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            <button type="submit" class="btn btn-primary">Generate Absensi Exam</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-12 d-flex my-2 justify-content-end">
                @can('Create RKM')
                    <a class="btn click-primary mx-1" href="{{ route('rkm.create') }}">Tambah RKM</a>
                @endcan
            </div>
            <div class="col-md-12">
                <div class="card" style="width: 100%">
                    <div class="card-body d-flex justify-content-center">
                        <div class="col-md-4 mx-1">
                            <label for="tahun" class="form-label">Tahun</label>
                            <select id="tahun" class="form-select" aria-label="tahun">
                                <option disabled>Pilih Tahun</option>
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
                            <select id="bulan" class="form-select" aria-label="bulan">
                                <option disabled>Pilih Bulan</option>
                                @php
                                    $bulan_sekarang = now()->month;
                                    $nama_bulan = [
                                        'Januari',
                                        'Februari',
                                        'Maret',
                                        'April',
                                        'Mei',
                                        'Juni',
                                        'Juli',
                                        'Agustus',
                                        'September',
                                        'Oktober',
                                        'November',
                                        'Desember',
                                    ];
                                    for ($bulan = 1; $bulan <= 12; $bulan++) {
                                        $bulan_awal = $nama_bulan[$bulan - 1];
                                        $bulan_akhir = $nama_bulan[$bulan % 12];
                                        $selected = $bulan == $bulan_sekarang ? 'selected' : '';
                                        echo "<option value=\"$bulan\" $selected>$bulan_awal - $bulan_akhir</option>";
                                    }
                                @endphp
                            </select>
                        </div>

                        <div class="col-md-4 mx-1">
                            <button type="submit" onclick="getDataRKM()" class="btn click-primary"
                                style="margin-top: 37px">Cari Data</button>

                            <button type="button" class="btn click-primary btn-exam-ec-council"
                                style="margin-top: 37px">Exam EC-Council</button>
                        </div>
                    </div>
                </div>
                <div class="row my-2">
                    <div class="col-md-12" id="content">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modalNoResi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold">Upload No Resi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formNoResi">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="resi_rkm_id" name="id_rkm">
                        <div class="mb-3">
                            <label for="input_no_resi" class="form-label text-muted small">No Resi</label>
                            <input type="text" class="form-control" id="input_no_resi" name="no_resi" placeholder="Masukkan No Resi..." required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <style>
        #content {
            overflow-y: hidden;
        }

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

        .peserta-row {
            border-bottom: 1px dashed #dee2e6;
            padding-bottom: 1rem;
        }

        .select2-container--default .select2-selection--single {
            height: 38px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px !important;
        }
    </style>

    @push('js')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            $(document).ready(function() {
                getDataRKM();

                $('#examEcCouncilModal').on('shown.bs.modal', function() {
                    $('#materi_id').select2({
                        placeholder: "-- Pilih Materi --",
                        allowClear: true,
                        width: '100%',
                        dropdownParent: $('#examEcCouncilModal')
                    });
                });

                $('.btn-exam-ec-council').on('click', function(e) {
                    e.preventDefault();
                    $('#examEcCouncilModal').modal('show');
                });

                $('#formExamEcCouncil').on('submit', function(e) {
                    e.preventDefault(); // Cegah form submit biasa
                    
                    let $form = $(this);
                    let $submitBtn = $form.find('button[type="submit"]');
                    let originalBtnText = $submitBtn.text();
                    
                    // Ubah tombol jadi loading (Opsional tapi bagus untuk UX)
                    $submitBtn.text('Generating PDF...').prop('disabled', true);

                    $.ajax({
                        url: $form.attr('action'),
                        method: $form.attr('method'),
                        data: $form.serialize(),
                        xhrFields: {
                            responseType: 'blob'
                        },
                        success: function(data, status, xhr) {
                            let filename = "Absensi_Exam.pdf"; 
                            let disposition = xhr.getResponseHeader('Content-Disposition');
                            if (disposition && disposition.indexOf('attachment') !== -1) {
                                let filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                                let matches = filenameRegex.exec(disposition);
                                if (matches != null && matches[1]) {
                                    filename = matches[1].replace(/['"]/g, '');
                                }
                            }

                            let blob = new Blob([data], { type: 'application/pdf' });
                            let url = window.URL.createObjectURL(blob);
                            let a = document.createElement('a');
                            a.href = url;
                            a.download = filename;
                            document.body.appendChild(a);
                            a.click();
                            window.URL.revokeObjectURL(url);
                            
                            $('#examEcCouncilModal').modal('hide');
                            location.reload(); 
                        },
                        error: function(xhr) {
                            alert('Gagal menggenerate PDF.');
                            $submitBtn.text(originalBtnText).prop('disabled', false);
                        }
                    });
                });

                let pesertaIndex = 1;

                $('#btn-tambah-peserta').on('click', function() {
                    const newRow = `
                    <div class="row peserta-row mb-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="peserta[${pesertaIndex}][nama]" class="form-control" required placeholder="Nama lengkap peserta">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Email</label>
                            <input type="email" name="peserta[${pesertaIndex}][email]" class="form-control" required placeholder="email@contoh.com">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm remove-peserta" style="margin-top: 32px;">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>
                    </div>
                `;

                    $('#peserta-container').append(newRow);
                    pesertaIndex++;
                });

                $(document).on('click', '.remove-peserta', function() {
                    if ($('.peserta-row').length > 1) {
                        $(this).closest('.peserta-row').remove();
                    } else {
                        alert('Minimal harus ada 1 peserta');
                    }
                });
            });

            function getDataRKM() {
                var tahun = document.getElementById('tahun').value;
                var bulan = document.getElementById('bulan').value;
                const baseRkmApiUrl = @json(route('RKMAPIabsensi', ['year' => 'YEAR', 'month' => 'MONTH']));

                var apiUrl = baseRkmApiUrl
                    .replace('YEAR', tahun)
                    .replace('MONTH', bulan);

                // console.log(tahun);
                // console.log(bulan);

                // Show loading modal
                $('#loadingModal').modal('show');

                $.ajax({
                    url: apiUrl,
                    method: 'GET',
                    dataType: 'json',
                    beforeSend: function() {
                        $('#loadingModal').modal('show');
                        $('#loadingModal').on('show.bs.modal', function() {
                            $('#loadingModal').removeAttr('inert');
                        });
                    },
                    complete: function() {
                        setTimeout(() => {
                            $('#loadingModal').modal('hide');
                            $('#loadingModal').on('hidden.bs.modal', function() {
                                $('#loadingModal').attr('inert', true);
                            });
                        }, 1000);
                    },
                    success: function(response) {
                        // console.log(response);
                        var html = ''; // Define html as an empty string here
                        var count = 1;
                        var jabatan = "{{ auth()->user()->jabatan }}";
                        // console.log(jabatan);
                        response.data.forEach(function(monthData) {
                            monthData.weeksData.forEach(function(weekData) {
                                // console.log(weekData);
                                var bulanKosong = moment(weekData.start).format('M')
                                // console.log(bulanKosong);
                                html += '<div class="card my-1">';
                                html += '<div class="card-body table-responsive">';
                                html += '<h3 class="card-title my-1">Rencana Kelas Mingguan</h3>';
                                moment.locale('id');
                                var startOfWeek = moment(weekData.start) // Mulai dari Senin
                                var endOfWeek = startOfWeek.clone().add(4,
                                    'days'); // Akhiri di Jumat
                                html += '<p class="card-title my-1">Periode : ' + moment(
                                    startOfWeek).format('DD MMMM YYYY') + ' - ' + moment(
                                    endOfWeek).format('DD MMMM YYYY') + '</p>';
                                html += '<table class="table table-responsive table-striped">';
                                html += '<thead>';
                                html += '<tr>';
                                html += '<th scope="col">No</th>';
                                html += '<th scope="col">Materi</th>';
                                html += '<th scope="col">Tanggal Training</th>';
                                html += '<th scope="col">Perusahaan</th>';
                                html += '<th scope="col">Kode Sales</th>';
                                html += '<th scope="col">Instruktur</th>';
                                html += '<th scope="col">Metode Kelas</th>';
                                html += '<th scope="col">Event</th>';
                                html += '<th scope="col">Ruang</th>';
                                html += '<th scope="col">Pax</th>';
                                if (jabatan == 'SPV Sales' || jabatan == 'GM' || jabatan ==
                                    'Sales' || jabatan == 'Adm Sales' || jabatan ==
                                    'Education Manager' || jabatan == 'Instruktur' || jabatan ==
                                    'Direktur' || jabatan == 'Office Manager' || jabatan ==
                                    'Customer Care' || jabatan == 'Customer Service' || jabatan ==
                                    'Admin Holding' || jabatan == 'Technical Support' || jabatan ===
                                    'Direktur Utama' || jabatan === 'Direktur' || jabatan ===
                                    'HRD' || jabatan === 'Koordinator Office' || jabatan ===
                                    'Finance &amp; Accounting') {
                                    html += '<th scope="col">Aksi</th>';
                                }
                                html += '</tr>';
                                html += '</thead>';
                                html += '<tbody>';
                                if (weekData.data.length === 0) {
                                    html += '<tr>';
                                    html +=
                                        '<td colspan="10" class="text-center">Tidak Ada Kelas Mingguan</td>';
                                    html += '</tr>';
                                } else {
                                    weekData.data.forEach(function(rkm, index) {
                                        if (rkm.status_all == 0) {
                                            var tanggal = moment(rkm.tanggal_awal).format(
                                                'D')
                                            var lanbu = moment(rkm.tanggal_awal).format('M')
                                            var hunta = moment(rkm.tanggal_awal).format('Y')
                                            // console.log(tanggal,lanbu,hunta);
                                            //console.log(rkm.metode_kelas);
                                            if (rkm.metode_kelas == 'Offline') {
                                                var kelas = "off"
                                            } else if (rkm.metode_kelas ==
                                                'Inhouse Bandung') {
                                                var kelas = "inhb"
                                            } else if (rkm.metode_kelas ==
                                                'Inhouse Luar Bandung') {
                                                var kelas = "inhlb"
                                            } else {
                                                var kelas = "vir"
                                            }
                                            var rowStyle = '';
                                            if (rkm.absensi_status === 'green' || rkm
                                                .absensi_pdf) {
                                                rowStyle =
                                                    'background-color: rgba(0, 255, 0, 0.4); color: #000';
                                            } else if (rkm.status_all == '0') {
                                                rowStyle =
                                                    'background-color: rgba(255, 0, 0, 0.5); color: #fff';
                                            } else if (rkm.status_all == '1') {
                                                rowStyle =
                                                    'background-color: rgba(0, 0, 255, 0.5); color: #fff';
                                            } else {
                                                rowStyle =
                                                    'background-color: rgba(0, 0, 0, 0.5); color: #fff';
                                            }

                                            html += `<tr style="${rowStyle}">`;

                                            html += '<td>' + (index + 1) + '</td>';
                                            html += '<td>' + window.escapeHtml(rkm.materi.nama_materi) +
                                                '</td>';
                                            if (rkm.tanggal_awal == rkm.tanggal_akhir) {
                                                html += '<td>' + window.escapeHtml(moment(rkm.tanggal_awal)
                                                    .format('DD MMMM YYYY')) + '</td>'
                                            } else {
                                                html += '<td>' + window.escapeHtml(moment(rkm.tanggal_awal)
                                                    .format('DD MMMM YYYY')) + ' s/d ' +
                                                    window.escapeHtml(moment(rkm.tanggal_akhir).format(
                                                        'DD MMMM YYYY')) + '</td>';
                                            }
                                            html += '<td>';
                                            rkm.perusahaan.forEach(function(perusahaan) {
                                                html += window.escapeHtml(perusahaan.nama_perusahaan) +
                                                    ', ';
                                            });
                                            html += '</td>';
                                            html += '<td>';
                                            rkm.sales.forEach(function(sales) {
                                                html += window.escapeHtml(sales.kode_karyawan) + ', ';
                                            });
                                            html += '</td>';
                                            html += '<td>';
                                            if (rkm.instruktur_all && rkm.instruktur_all
                                                .trim() !== '') {
                                                var instruktur_array = rkm.instruktur_all
                                                    .split(', ');
                                                html += window.escapeHtml(instruktur_array[0]);
                                            } else {
                                                html += 'Belum Ditentukan';
                                            }
                                            html += '</td>';
                                            html += '<td>' + window.escapeHtml(rkm.metode_kelas) + '</td>';
                                            html += '<td>' + window.escapeHtml(rkm.event) + '</td>';
                                            if (rkm.ruang == null || rkm.ruang == "-") {
                                                html += '<td>Belum Ditentukan</td>';
                                            } else {
                                                html += '<td>' + window.escapeHtml(rkm.ruang) + '</td>';
                                            }
                                            html += '<td>' + window.escapeHtml(rkm.total_pax) + '</td>';
                                            if (jabatan == 'SPV Sales' || jabatan == 'GM' ||
                                                jabatan == 'Sales' || jabatan ==
                                                'Adm Sales' || jabatan ==
                                                'Education Manager' || jabatan ==
                                                'Instruktur' || jabatan ==
                                                'Office Manager' || jabatan ==
                                                'Customer Care' || jabatan ==
                                                'Customer Service' || jabatan ==
                                                'Admin Holding' || jabatan ==
                                                'Technical Support' || jabatan ===
                                                'Direktur Utama' || jabatan ===
                                                'Direktur' || jabatan === 'HRD' ||
                                                jabatan === 'Koordinator Office' ||
                                                jabatan === 'Finance &amp; Accounting') {
                                                html += '<td>';
                                                html += '<div class="btn-group dropup">';
                                                html +=
                                                    '<button type="button" class="btn dropdown-toggle text-white" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">';
                                                html += 'Actions';
                                                html += '</button>';
                                                html += '<div class="dropdown-menu">';
                                                html +=
                                                    '<a class="dropdown-item"" href="/rkm/' +
                                                    rkm.materi_key + 'ixb' + tanggal +
                                                    'ie' + hunta + 'ie' + lanbu + 'ixb' +
                                                    kelas +
                                                    '" data-toggle="tooltip" data-placement="top" title="Detail RKM"><img src="{{ asset('icon/clipboard-primary.svg') }}" class=""> Detail RKM</a>';
                                                html +=
                                                    '<a class="dropdown-item" href="/rkm/uploadAbsensi/' +
                                                    rkm.materi_key + 'ixb' + tanggal +
                                                    'ie' + hunta + 'ie' + lanbu + 'ixb' +
                                                    kelas +
                                                    '" data-toggle="tooltip" data-placement="top" title="Detail RKM"><img src="{{ asset('icon/upload.svg') }}" class=""> Upload Absensi</a>';
                                                html +=
                                                    '<a class="dropdown-item" href="/rkm/uploadSertifikat/' +
                                                    rkm.id +
                                                    '" data-toggle="tooltip" data-placement="top" title="Upload Sertifikat"><img src="{{ asset('icon/upload.svg') }}" class=""> Upload Sertifikat</a>';
                                                html += '<a class="dropdown-item btn-upload-resi" href="javascript:void(0)" data-id="' + rkm.id + '" data-bs-toggle="modal" data-bs-target="#modalNoResi" data-toggle="tooltip" data-placement="top" title="Upload No Resi"><img src="{{ asset('icon/upload.svg') }}" class=""> Upload No Resi</a>';
                                                html += '</div>';
                                                html += '</div>';
                                                html += '</td>';
                                            }
                                            html += '</tr>';
                                        }
                                    });
                                }
                                html += '</tbody>';
                                html += '</table>';
                                html += '</div>';
                                html += '</div>';
                            });
                        });
                        setTimeout(() => {
                            $('#loadingModal').modal('hide');
                            $('#content').html(html);
                        }, 1000);
                    }
                });
            }

            $(document).on('click', '.btn-upload-resi', function() {
                let rkmId = $(this).data('id');
                $('#resi_rkm_id').val(rkmId);
                $('#input_no_resi').val(''); 
            });

            $('#formNoResi').on('submit', function(e) {
                e.preventDefault();
                let rkmId = $('#resi_rkm_id').val();
                let noResi = $('#input_no_resi').val();
                let $btn = $(this).find('button[type="submit"]');

                $.ajax({
                    url: '/rkm/upload-no-resi/' + rkmId,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        no_resi: noResi
                    },
                    beforeSend: function() {
                        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#modalNoResi').modal('hide');
                            alert('No resi berhasil disimpan!'); 
                        }
                    },
                    error: function(xhr) {
                        alert('Gagal menyimpan no resi. Silakan coba lagi.');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html('Simpan');
                    }
                });
            });
        </script>
    @endpush
@endsection
