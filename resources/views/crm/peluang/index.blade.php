@extends('layouts_crm.app')
@section('crm_contents')
    <div class="content-wrapper">

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        {{-- Modal Restore --}}
        <div class="modal fade" id="modalRestore" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Tabungan Prospek</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="formRestorePeluang">
                            <input type="hidden" id="restore_id_peluang">

                            <div class="mb-3">
                                <label class="form-label">Ubah ke Tahap</label>
                                <select class="form-select" id="restore_tahap" required>
                                    <option value="biru">Biru</option>
                                    <option value="merah">Merah</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Harga (Rp)</label>
                                <input type="number" class="form-control" id="restore_harga" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Pax</label>
                                <input type="number" class="form-control" id="restore_pax" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Periode Mulai</label>
                                <input type="date" class="form-control" id="restore_periode_mulai" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Periode Selesai</label>
                                <input type="date" class="form-control" id="restore_periode_selesai" required>
                            </div>

                            <div class="text-end mt-4">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="button" class="btn btn-success" onclick="prosesRestore()">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tambah Lead Modal -->
        <div class="modal fade" id="opportunityModal" tabindex="-1" aria-labelledby="opportunityModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Lead</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        {{-- 🔹 Pesan informasi / error duplikasi di dalam modal --}}
                        @if(session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <form id="form-data" action="{{ route('store.peluang') }}" method="POST"
                            class="needs-validation" novalidate>
                            @csrf

                            @if(in_array(Auth::user()->jabatan, ['Adm Sales', 'SPV Sales']))
                            <div class="mb-3">
                                <label class="form-label" for="id_sales">Sales Penanggung Jawab</label>
                                <select class="form-select" id="id_sales" name="id_sales" required>
                                    <option value="" disabled selected>Pilih Sales</option>
                                    @foreach ($salesList as $sales)
                                        <option value="{{ $sales->id_sales }}" {{ old('id_sales') == $sales->id_sales ? 'selected' : '' }}>{{ $sales->username }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">Pilih Sales.</div>
                            </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label" for="id_perusahaan">Perusahaan</label>
                                <select class="form-select" id="id_perusahaan" name="id_contact" required>
                                    <option value="" disabled selected>Pilih Perusahaan</option>
                                    <!-- Opsi akan dimuat secara asinkron -->
                                </select>
                                <div class="invalid-feedback">Pilih Perusahaan.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="perusahaan_pendaftar">Perusahaan Pendaftar (Opsional)</label>
                                <input type="text" class="form-control" id="perusahaan_pendaftar" name="perusahaan_pendaftar" value="{{ old('perusahaan_pendaftar') }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="materi">Materi</label>
                                <select class="form-select" id="materi" name="materi" required>
                                    <option value="" disabled selected>Pilih Materi</option>
                                    <!-- Opsi akan dimuat secara asinkron -->
                                </select>
                                <div class="invalid-feedback">Pilih materi.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="catatan">Catatan</label>
                                <textarea class="form-control" id="catatan" name="catatan">{{ old('catatan') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="harga">Harga Penawaran (Rp)</label>
                                <input type="text" class="form-control" id="harga" name="harga" value="{{ old('harga') }}" required>
                                <div class="invalid-feedback">Masukkan harga.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="pax">Jumlah Peserta (Pax)</label>
                                <input type="number" class="form-control" id="pax" name="pax" min="1"
                                    value="{{ old('pax') }}" required>
                                <div class="invalid-feedback">Masukkan jumlah peserta.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="periode_mulai">Periode Mulai</label>
                                <input type="date" class="form-control" id="periode_mulai" name="periode_mulai" value="{{ old('periode_mulai') }}">
                                <div class="invalid-feedback">Pilih tanggal mulai.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="periode_selesai">Periode Selesai</label>
                                <input type="date" class="form-control" id="periode_selesai"
                                    name="periode_selesai" value="{{ old('periode_selesai') }}">
                                <div class="invalid-feedback">Pilih tanggal selesai.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="metode_kelas">Metode Kelas</label>
                                <select class="form-select" id="metode_kelas" name="metode_kelas" required>
                                    <option value="" disabled selected>Pilih Metode Kelas</option>
                                    <option value="Inhouse Bandung" {{ old('metode_kelas') == 'Inhouse Bandung' ? 'selected' : '' }}>Inhouse Bandung</option>
                                    <option value="Inhouse Luar Bandung" {{ old('metode_kelas') == 'Inhouse Luar Bandung' ? 'selected' : '' }}>Inhouse Luar Bandung</option>
                                    <option value="Offline" {{ old('metode_kelas') == 'Offline' ? 'selected' : '' }}>Offline</option>
                                    <option value="Virtual" {{ old('metode_kelas') == 'Virtual' ? 'selected' : '' }}>Virtual</option>
                                </select>
                                <div class="invalid-feedback">Pilih metode kelas.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="event">Event</label>
                                <select class="form-select" id="event" name="event" required>
                                    <option value="" disabled selected>Pilih Event</option>
                                    <option value="Kelas" {{ old('event') == 'Kelas' ? 'selected' : '' }}>Kelas</option>
                                    <option value="Workshop" {{ old('event') == 'Workshop' ? 'selected' : '' }}>Workshop</option>
                                    <option value="Webinar" {{ old('event') == 'Webinar' ? 'selected' : '' }}>Webinar</option>
                                    <option value="Narasumber" {{ old('event') == 'Narasumber' ? 'selected' : '' }}>Narasumber</option>
                                    <option value="Pinjam Instruktur" {{ old('event') == 'Pinjam Instruktur' ? 'selected' : '' }}>Pinjam Instruktur</option>
                                </select>
                                <div class="invalid-feedback">Pilih event.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Exam</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="examToggle" role="switch"
                                        onchange="document.getElementById('exam').value = this.checked ? '1' : '0';"
                                        {{ old('exam', '0') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="examToggle">Aktif</label>
                                </div>
                                <input type="hidden" id="exam" name="exam" value="{{ old('exam', '0') }}">
                                <div class="invalid-feedback">Pilih status exam.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Authorize</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="authorizeToggle"
                                        role="switch"
                                        onchange="document.getElementById('authorize').value = this.checked ? '1' : '0';"
                                        {{ old('authorize', '0') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="authorizeToggle">Aktif</label>
                                </div>
                                <input type="hidden" id="authorize" name="authorize" value="{{ old('authorize', '0') }}">
                                <div class="invalid-feedback">Pilih status authorize.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tentatif</label>
                                <input type="hidden" name="tentatif" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                        id="tentatifSwitch" name="tentatif" value="1"
                                        {{ old('tentatif') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="tentatifSwitch">Tentatif</label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Pilih Aktivitas (Opsional)</label>
                                <div id="aktivitasTableWrapper" class="overflow-auto">
                                    <p class="text-muted">Silakan pilih contact client terlebih dahulu.</p>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold">Prospect Management</h4>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#opportunityModal"
                    onclick="resetForm()" {{ Gate::allows('akses-tambah-lead') ? '' : 'disabled' }}>
                    Tambah Lead
                </button>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-white border-bottom">
                    <h5 class="card-title mb-0 text-primary">Data Prospek</h5>
                </div>
                <div class="card-body mt-3">
                    <div class="table-responsive" style="min-height: 500px;">
                        <table id="peluangTable" class="table table-bordered table-hover w-100 text-nowrap">
                            <thead class="table-primary">
                                <tr>
                                    <th style="text-align:center;">No</th>
                                    <th style="text-align: center;">Materi</th>
                                    <th style="text-align: center;">Client</th>
                                    <th style="text-align: center;">Event</th>
                                    <th style="text-align: center;">Harga (Rp)</th>
                                    <th style="text-align: center;">Pax</th>
                                    <th style="text-align: center;">Periode</th>
                                    <th style="text-align: center;">Exam</th>
                                    <th style="text-align: center;">Tahap</th>
                                    <th style="text-align: center;">Sales</th>
                                    <th style="text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <h5 class="card-title mb-0 text-info">Tabungan Prospek</h5>
                </div>
                <div class="card-body mt-3">
                    <div class="table-responsive">
                        <table id="peluangLostTable" class="table table-bordered table-hover w-100 text-nowrap">
                            <thead class="table-info">
                                <tr>
                                    <th style="text-align:center;">No</th>
                                    <th style="text-align: center;">Materi</th>
                                    <th style="text-align: center;">Client</th>
                                    <th style="text-align: center;">Event</th>
                                    <th style="text-align: center;">Harga (Rp)</th>
                                    <th style="text-align: center;">Pax</th>
                                    <th style="text-align: center;">Periode</th>
                                    <th style="text-align: center;">Exam</th>
                                    <th style="text-align: center;">Tahap</th>
                                    <th style="text-align: center;">Sales</th>
                                    <th style="text-align: center;">Aksi</th>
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
@endsection

@section('scripts')
    <script>
        // Global CSRF token setup for AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        $(document).ready(function() {
            // Otomatis buka kembali modal Tambah Lead jika terjadi error (duplikasi/validasi)
            @if(session('error') || $errors->any())
                var opportunityModal = new bootstrap.Modal(document.getElementById('opportunityModal'));
                opportunityModal.show();
            @endif

            // 1. Konfigurasi Kolom yang digunakan bersama oleh kedua tabel
            const tableColumns = [
                { data: null, className: "text-center", orderable: false, searchable: false },
                {
                    data: null,
                    render: function(data, type, row) {
                        return row.materi_relation?.nama_materi || '-';
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        const namaPerusahaan = row.rkm_data?.perusahaan?.nama_perusahaan || '-';
                        const cp = row.rkm_data?.perusahaan?.cp;
                        return cp ? namaPerusahaan + ' (' + cp + ')' : namaPerusahaan;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        if (row.rkm?.event == null) return '-';
                        return row.rkm.event.charAt(0).toUpperCase() + row.rkm.event.slice(1);
                    }
                },
                {
                    data: 'harga',
                    render: function(data, type, row) {
                        return data ? 'Rp ' + parseInt(data).toLocaleString('id-ID') : 'Rp 0';
                    }
                },
                { data: 'pax' },
                {
                    data: null,
                    render: function(data, type, row) {
                        const startDate = data.periode_mulai ? moment(data.periode_mulai).format('DD-MM-YYYY') : '';
                        const endDate = data.periode_selesai ? moment(data.periode_selesai).format('DD-MM-YYYY') : '';
                        return startDate && endDate ? `${startDate} s/d ${endDate}` : 'Tentatif';
                    }
                },
                {
                    data: 'Exam',
                    render: function(data, type, row) {
                        if (row.rkm?.exam == null) return '-';
                        return row.rkm.exam == 1 ? 'Ya' : 'Tidak';
                    }
                },
                {
                    data: 'tahap',
                    render: function(data, type, row) {
                        return data ? data.charAt(0).toUpperCase() + data.slice(1) : '-';
                    }
                },
                { data: 'id_sales' },
                {
                    data: 'id',
                    render: function(id, type, data) {
                        const rkm = data.rkm_formatted;
                        const isLost = data.tahap?.toLowerCase() === 'lost';
                        const isMerah = data.tahap === 'merah';

                        let rkmButton = '';
                        if (isLost || !rkm) {
                            rkmButton = `<span class="btn btn-sm btn-info disabled w-100" style="pointer-events: none; opacity: 0.5;">RKM</span>`;
                        } else {
                            rkmButton = `<a class="btn btn-sm btn-info w-100" target="_blank" href="/rkm/${rkm.materi_key}ixb${rkm.tanggal_awal_day}ie${rkm.tanggal_awal_year}ie${rkm.tanggal_awal_month}ixb${rkm.metode_kelas}">RKM</a>`;
                        }

                        let actionButtons = `
                            <div class="d-flex flex-column gap-2" style="min-width: 80px;">
                                <a href="/crm/peluang/detail/${id}" class="btn btn-sm btn-warning w-100">Detail</a>
                                ${rkmButton}
                        `;

                        if (isLost) {
                            actionButtons += `<button onclick="bukaModalRestore(${id}, ${data.harga}, ${data.pax}, '${data.periode_mulai}', '${data.periode_selesai}')" class="btn btn-sm btn-success w-100">PULIHKAN</button>`;
                        } else {
                            let lostDisabled = isMerah ? 'disabled' : '';
                            actionButtons += `<button onclick="hapusPeluang(${id})" class="btn btn-sm btn-danger w-100" ${lostDisabled}>LOST</button>`;
                        }

                        actionButtons += `</div>`;
                        return actionButtons;
                    }
                }
            ];

            // 2. Konfigurasi warna baris untuk histori yang digunakan bersama
            const tableCreatedRow = function(row, data, dataIndex) {
                if (data.has_history) {
                    $(row).css('background-color', '#f4f6f8');
                    $(row).attr('title', 'Data ini merupakan hasil pemulihan dari status Lost');

                    $('td:eq(0)', row).css({
                        'background-color': '#fd7e14',
                        'color': '#ffffff',
                        'font-weight': 'bold'
                    });
                }
            };

            // Callback penomoran untuk kedua tabel
            function bindNumbering(tableInstance) {
                tableInstance.on('draw.dt', function() {
                    let info = tableInstance.page.info();
                    tableInstance.column(0, { search: 'applied', order: 'applied' }).nodes().each(function(cell, i) {
                        cell.innerHTML = info.start + i + 1;
                    });

                    // Memaksa DataTables menghitung ulang lebar kolom setelah render
                    setTimeout(function() {
                        tableInstance.columns.adjust();
                    }, 50);
                });
            }

        $('#peluangTable, #peluangLostTable').css('visibility', 'visible');

            // 3. Eksekusi Tabel Aktif
            setTimeout(() => {
                let tableAktif = $('#peluangTable').DataTable({
                    processing: true,
                    serverSide: true,
                    autoWidth: false,
                    deferRender: true,
                    scrollX: true,
                    order: [],
                    ajax: {
                        url: '{{ route("index.peluang.json") }}',
                        type: 'GET',
                        data: function(d) {
                            d.status_filter = 'aktif';
                        },
                        error: function(xhr, error, thrown) {
                            alert('Gagal memuat data peluang aktif: ' + thrown);
                        }
                    },
                    createdRow: tableCreatedRow,
                    columns: tableColumns
                });

                bindNumbering(tableAktif);
            }, 50);

            // 4. Eksekusi Tabel Lost
            setTimeout(() => {
                let tableLost = $('#peluangLostTable').DataTable({
                    processing: true,
                    serverSide: true,
                    autoWidth: false,
                    deferRender: true,
                    scrollX: true,
                    order: [],
                    ajax: {
                        url: '{{ route("index.peluang.json") }}',
                        type: 'GET',
                        data: function(d) {
                            d.status_filter = 'lost';
                        },
                        error: function(xhr, error, thrown) {
                            alert('Gagal memuat data peluang lost: ' + thrown);
                        }
                    },
                    createdRow: tableCreatedRow,
                    columns: tableColumns
                });

                bindNumbering(tableLost);
            }, 250);

            // 5. Penjadwalan inisialisasi Select2 ke antrean makro-task
            setTimeout(() => {
                initPerusahaanSelect2();
                initMateriSelect2();
            }, 100);

            // Saat materi dipilih, isi otomatis input catatan dari catatan materi
            $('#materi').on('select2:select', function (e) {
                $('#catatan').val(e.params.data.catatan ?? '');
            });

            // Saat materi dikosongkan, kosongkan juga catatan
            $('#materi').on('select2:clear', function () {
                $('#catatan').val('');
            });

            // Event listener Select2 untuk perusahaan
            $('#id_perusahaan').on('change', function() {
                const perusahaanId = $(this).val();

                if (!perusahaanId) {
                    $('#aktivitasTableWrapper').html(
                        `<p class="text-muted">Silakan pilih contact client terlebih dahulu.</p>`);
                    return;
                }

                $.ajax({
                    url: `/crm/ambil/aktivitas/${perusahaanId}`,
                    method: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        const activities = data.data || data;

                        if (!Array.isArray(activities) || activities.length === 0) {
                            $('#aktivitasTableWrapper').html(
                                `<p class="text-muted">Tidak ada aktivitas yang tersedia untuk contact ini.</p>`);
                            return;
                        }

                        let table = `
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Pilih</th>
                                            <th>Kontak</th>
                                            <th>Jenis Aktivitas</th>
                                            <th>Subjek</th>
                                            <th>Deskripsi</th>
                                            <th>Waktu Aktivitas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;

                        activities.forEach(a => {
                            const waktu = new Date(a.waktu).toLocaleDateString('id-ID', {
                                day: '2-digit', month: 'long', year: 'numeric'
                            });
                            table += `
                                <tr>
                                    <td><input type="checkbox" name="id_aktivitas[]" value="${window.escapeHtml(a.id)}"></td>
                                    <td>${window.escapeHtml(a.kontak || '-')}</td>
                                    <td>${window.escapeHtml(a.aktivitas || '-')}</td>
                                    <td>${window.escapeHtml(a.subject || '-')}</td>
                                    <td>${window.escapeHtml(a.deskripsi ?? '-')}</td>
                                    <td>${window.escapeHtml(waktu)}</td>
                                </tr>
                            `;
                        });

                        table += `</tbody></table></div>`;
                        $('#aktivitasTableWrapper').html(table);
                    },
                    error: function(err) {
                        console.error('Gagal memuat aktivitas:', err);
                        $('#aktivitasTableWrapper').html(
                            `<p class="text-danger">Terjadi kesalahan saat memuat aktivitas.</p>`);
                    }
                });
            });
        });

        function initPerusahaanSelect2() {
            var $select = $('#id_perusahaan');
            if (typeof $.fn.select2 !== 'function') return;
            var $closestModal = $select.closest('.modal');
            $select.select2({
                width: '100%',
                theme: 'bootstrap-5',
                placeholder: 'Pilih Perusahaan',
                dropdownParent: $closestModal.length ? $closestModal : $(document.body),
                ajax: {
                    url: '/crm/peluang/search-perusahaan',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term };
                    },
                    processResults: function (data) {
                        return { results: data };
                    },
                    cache: true
                },
                minimumInputLength: 1
            });
        }

        function initMateriSelect2() {
            var $select = $('#materi');
            if (typeof $.fn.select2 !== 'function') return;
            var $closestModal = $select.closest('.modal');
            $select.select2({
                width: '100%',
                theme: 'bootstrap-5',
                placeholder: 'Pilih Materi',
                dropdownParent: $closestModal.length ? $closestModal : $(document.body),
                ajax: {
                    url: '/crm/peluang/search-materi',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term };
                    },
                    processResults: function (data) {
                        return { results: data };
                    },
                    cache: true
                },
                minimumInputLength: 1
            });
        }

        function resetForm() {
            const form = document.getElementById('form-data');
            form.reset();
            $('#id_perusahaan').val(null).trigger('change');
            $('#materi').val(null).trigger('change');
            document.getElementById('aktivitasTableWrapper').innerHTML =
                `<p class="text-muted">Silakan pilih contact client terlebih dahulu.</p>`;
            form.classList.remove('was-validated');
        }

        function hapusPeluang(id) {
            if (!confirm("Yakin ingin menghapus peluang ini?")) return;

            fetch(`/crm/peluang/delete/${id}`, {
                    method: 'put',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        return response.json();
                    } else {
                        throw new Error('Gagal mengubah status.');
                    }
                })
                .then(data => {
                    alert(data.message || 'Peluang berhasil diubah statusnya.');
                    $('#peluangTable').DataTable().ajax.reload(null, false);
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert(error.message || 'Terjadi kesalahan saat mengubah status data.');
                });
        }

        function formatRupiah(angka) {
            let numberString = angka.replace(/[^,\d]/g, '').toString();
            let split = numberString.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }

            rupiah = split[1] !== undefined ? rupiah + ',' + split[1] : rupiah;
            return rupiah ? 'Rp ' + rupiah : '';
        }

        function unformatRupiah(rupiah) {
            return rupiah.replace(/[^0-9]/g, '');
        }

        const hargaInput = document.getElementById('harga');
        const netsalesInput = document.getElementById('netsales');

        [hargaInput, netsalesInput].forEach(input => {
            if (input !== null) {
                input.addEventListener('input', function() {
                    this.value = formatRupiah(this.value);
                });
            }
        });

        const formData = document.getElementById('form-data');

        if (formData !== null) {
            formData.addEventListener('submit', function(e) {
                if (!this.checkValidity()) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.classList.add('was-validated');
                    return;
                }

                this.classList.add('was-validated');

                if (hargaInput !== null) {
                    hargaInput.value = unformatRupiah(hargaInput.value);
                }
                if (typeof netsalesInput !== 'undefined' && netsalesInput !== null && netsalesInput.value !== '') {
                    netsalesInput.value = unformatRupiah(netsalesInput.value);
                }
            });
        }

        function bukaModalRestore(id, harga, pax, periodeMulai, periodeSelesai) {
            document.getElementById('restore_id_peluang').value = id;
            document.getElementById('restore_harga').value = harga || 0;
            document.getElementById('restore_pax').value = pax || 1;
            document.getElementById('restore_periode_mulai').value = periodeMulai;
            document.getElementById('restore_periode_selesai').value = periodeSelesai;

            let modal = new bootstrap.Modal(document.getElementById('modalRestore'));
            modal.show();
        }

        function prosesRestore() {
            const id = document.getElementById('restore_id_peluang').value;
            const tahapBaru = document.getElementById('restore_tahap').value;
            const harga = document.getElementById('restore_harga').value;
            const pax = document.getElementById('restore_pax').value;
            const periodeMulai = document.getElementById('restore_periode_mulai').value;
            const periodeSelesai = document.getElementById('restore_periode_selesai').value;

            if(!harga || !pax || !periodeMulai || !periodeSelesai) {
                alert("Semua bidang harus diisi.");
                return;
            }

            fetch(`/crm/peluang/restore/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    tahap_baru: tahapBaru,
                    harga: harga,
                    pax: pax,
                    periode_mulai: periodeMulai,
                    periode_selesai: periodeSelesai
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    const modalElement = document.getElementById('modalRestore');
                    const modalInstance = bootstrap.Modal.getInstance(modalElement);
                    modalInstance.hide();
                    $('#peluangTable').DataTable().ajax.reload(null, false);
                    $('#peluangLostTable').DataTable().ajax.reload(null, false);
                } else {
                    alert(data.message || 'Terjadi kesalahan.');
                }
            })
            .catch(error => {
                console.error("Error:", error);
                alert('Terjadi kesalahan pada server saat memproses permintaan.');
            });
        }
    </script>
@endsection