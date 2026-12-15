@extends('layouts_office.app')

@section('office_contents')
    @include('layouts_office.skeleton_table')
    <div id="real-dashboard" class="container-fluid py-4 d-none">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h4 class="mb-0 fw-bold text-dark">Generate Sertifikat</h4>
            <div class="d-flex align-items-center gap-3">
                <small class="text-muted fw-medium">{{ now()->translatedFormat('l, d F Y') }}</small>
                <a href="{{ route('office.certificate.certificateSummary') }}" class="btn btn-primary shadow-sm hover-scale">
                    Rekap Sertifikat
                </a>
            </div>
        </div>

        <!-- Alert Success -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-3 border-0" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bx bx-check-circle me-2" style="font-size: 1.5rem;"></i>
                    <div>{{ session('success') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="rkm-tab" data-bs-toggle="tab" data-bs-target="#rkm-pane" type="button" role="tab">Daftar RKM</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="participants-tab" data-bs-toggle="tab" data-bs-target="#participants-pane" type="button" role="tab">Peserta Registrasi</button>
            </li>
        </ul>
        <div class="tab-content">
        <div class="tab-pane fade show active" id="rkm-pane" role="tabpanel">
        <!-- Filters (Hanya Search + Tanggal) -->
        <div class="row g-3 mb-4">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="text" id="searchInput" class="form-control"
                        placeholder="Cari materi, kode, atau perusahaan...">
                </div>
            </div>
            <div class="col-md-5">
                <div class="row g-2">
                    <div class="col-6">
                        <input type="date" id="startDate" class="form-control" title="Tanggal Mulai">
                    </div>
                    <div class="col-6">
                        <input type="date" id="endDate" class="form-control" title="Tanggal Selesai">
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Table -->
        <div class="card h-100 shadow-lg border-0 rounded-4 overflow-hidden glass-force">
            <div class="card-header border-bottom py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0 fw-semibold">
                        <i class="bx bx-list-ul text-primary me-2" style="font-size: 1.5rem;"></i>
                        Daftar RKM untuk Generate Sertifikat
                    </h5>
                    <span class="badge bg-primary-subtle text-primary" id="totalData">0 Data</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="sticky-top">
                            <tr>
                                <th class="border-0 ps-4" style="min-width: 60px;">No</th>
                                <th class="border-0" style="min-width: 250px;">Materi</th>
                                <th class="border-0" style="min-width: 200px;">Perusahaan</th>
                                <th class="border-0" style="min-width: 200px;">Tanggal Pelatihan</th>
                                <th class="border-0 text-center pe-4" style="min-width: 180px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <!-- Diisi oleh JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Pagination -->
            <div class="card-footer border-top py-3" id="paginationContainer">
                <!-- Diisi oleh JavaScript -->
            </div>
        </div>

        <!-- Loading -->
        <div id="loading" class="text-center py-5 d-none">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 text-muted">Memuat data...</p>
        </div>
        </div>
        <div class="tab-pane fade" id="participants-pane" role="tabpanel">
            <div class="input-group mb-4">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input id="participantSearch" class="form-control" type="search"
                    placeholder="Cari nomor sertifikat, nama peserta, atau materi...">
            </div>
            <div class="card h-100 shadow-lg border-0 rounded-4 overflow-hidden glass-force">
                <div class="card-header border-bottom py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="card-title mb-0 fw-semibold">
                            <i class="bx bx-user-check text-primary me-2" style="font-size: 1.5rem;"></i>
                            Daftar Peserta Registrasi
                        </h5>
                        <span class="badge bg-primary-subtle text-primary" id="participantTotal">0 Data</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="sticky-top">
                                <tr>
                                    <th class="border-0 ps-4" style="min-width: 60px;">No</th>
                                    <th class="border-0" style="min-width: 250px;">Nama Peserta</th>
                                    <th class="border-0" style="min-width: 250px;">Materi</th>
                                    <th class="border-0" style="min-width: 180px;">Nomor Sertifikat</th>
                                    <th class="border-0 text-center" style="min-width: 150px;">Status</th>
                                    <th class="border-0 text-center pe-4" style="min-width: 180px;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="participantBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer border-top py-3" id="participantPagination"></div>
            </div>
        </div>
        </div>
    </div>

    <style>
        /* Style kamu tetap sama (tidak diubah) */
        .hover-bg:hover {
            background-color: rgba(91, 115, 232, 0.05) !important;
            transition: all 0.3s ease;
        }

        .hover-scale {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover-scale:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .avatar-sm {
            width: 38px;
            height: 38px;
            font-size: 1rem;
        }

        .table> :not(caption)>*>* {
            padding: 1rem 0.75rem;
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
            font-weight: 500;
        }

        .table-responsive::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        .sticky-top {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
    </style>

    <script>
        let currentPage = 1;
        let debounceTimer = null;

        function loadRkm(page = 1) {
            currentPage = page;
            document.getElementById('loading').classList.remove('d-none');
            document.getElementById('tableBody').innerHTML = '';

            const params = new URLSearchParams({
                page: page,
                per_page: 15,
                search: document.getElementById('searchInput').value.trim(),
                start_date: document.getElementById('startDate').value,
                end_date: document.getElementById('endDate').value
            });

            fetch(`{{ route('office.certificate.getData') }}?${params}`)
                .then(res => res.json())
                .then(result => {
                    document.getElementById('loading').classList.add('d-none');
                    renderTable(result.data, result.pagination);
                    renderPagination(result.pagination);
                    document.getElementById('totalData').textContent = `${result.pagination.total} Data`;
                })
                .catch(() => {
                    document.getElementById('loading').classList.add('d-none');
                    document.getElementById('tableBody').innerHTML = `
                        <tr><td colspan="5" class="text-center py-5 text-danger">
                            <i class="bx bx-error-circle" style="font-size:3rem"></i><br>
                            Gagal memuat data
                        </td></tr>`;
                });
        }

   function renderTable(data, pagination) {
            const tbody = document.getElementById('tableBody');
            tbody.innerHTML = '';

            if (data.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <i class="bx bx-info-circle text-muted" style="font-size: 4rem; opacity: 0.5;"></i>
                            <p class="text-muted mt-3 mb-0">Tidak ada data yang sesuai filter</p>
                        </td>
                    </tr>`;
                return;
            }

            const seen = new Set();

            const uniqueData = data.filter(item => {
                const key = `${item.materi_nama}-${item.perusahaan_nama}-${item.tanggal_awal}`;

                if (seen.has(key)) {
                    return false;
                }

                seen.add(key);
                return true;
            });

            uniqueData.forEach((item, idx) => {
                const no = pagination.from + idx;

                const row = `
                    <tr class="border-bottom hover-bg">
                        <td class="ps-4"><span class="fw-medium text-muted">${no}</span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm bg-opacity-15 rounded-circle me-3">
                                    <i class="bx bx-book-open text-primary"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">${item.materi_nama}</div>
                                    <small class="text-muted">${item.materi_kode}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width:200px" data-bs-toggle="tooltip" title="${item.perusahaan_nama}">
                                <i class="bx bx-buildings text-muted me-1"></i>${item.perusahaan_nama}
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="text-muted small">
                                ${item.tanggal_awal} → ${item.tanggal_akhir}
                            </span>
                        </td>
                        <td class="text-center pe-4">
                            <a href="/office/certificate/detail/${item.id}" 
                            class="btn btn-sm btn-info shadow-sm hover-scale">
                                <i class="bx bx-detail me-1"></i>Lihat Detail
                            </a>
                        </td>
                    </tr>`;

                tbody.innerHTML += row;
            });
        }


        function renderPagination(p) {
            let html = `<div class="d-flex justify-content-between align-items-center">
                <div class="text-muted small">Menampilkan ${p.from} - ${p.to} dari ${p.total} data</div>
                <nav><ul class="pagination pagination-sm mb-0">`;

            html += `<li class="page-item ${p.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="loadRkm(${p.current_page-1});return false">‹ Prev</a>
            </li>`;

            for (let i = 1; i <= p.last_page; i++) {
                if (i === p.current_page) {
                    html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                } else if (i === 1 || i === p.last_page || (i >= p.current_page - 2 && i <= p.current_page + 2)) {
                    html +=
                        `<li class="page-item"><a class="page-link" href="#" onclick="loadRkm(${i});return false">${i}</a></li>`;
                }
            }

            html += `<li class="page-item ${p.current_page === p.last_page ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="loadRkm(${p.current_page+1});return false">Next ›</a>
            </li>`;

            html += `</ul></nav></div>`;
            document.getElementById('paginationContainer').innerHTML = html;
        }



        let participantRequest;
        let participantTimer;
        let participantsLoaded = false;

        async function loadParticipants(page = 1) {
            participantRequest?.abort();
            const controller = new AbortController();
            participantRequest = controller;
            const body = document.getElementById('participantBody');
            const footer = document.getElementById('participantPagination');
            body.innerHTML = '<tr><td colspan="6" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted mb-0">Memuat data...</p></td></tr>';
            footer.replaceChildren();
            const params = new URLSearchParams({
                page, per_page: 15,
                search: document.getElementById('participantSearch').value.trim()
            });
            try {
                const response = await fetch(`{{ route('office.certificate.getParticipants') }}?${params}`, {
                    signal: controller.signal, headers: {'Accept': 'application/json'}
                });
                if (!response.ok) throw new Error('Gagal memuat data');
                const {data, pagination: p} = await response.json();
                if (controller.signal.aborted) return;
                body.replaceChildren();
                document.getElementById('participantTotal').textContent = `${p.total} Data`;
                data.forEach((item, idx) => {
                    const tr = body.insertRow();
                    tr.className = 'border-bottom hover-bg';
                    const cell = (value) => {
                        const td = tr.insertCell();
                        td.textContent = value;
                        return td;
                    };
                    const no = cell(p.from + idx);
                    no.className = 'ps-4 fw-medium text-muted';
                    const name = cell('');
                    const identity = document.createElement('div');
                    identity.className = 'd-flex align-items-center';
                    const avatar = document.createElement('div');
                    avatar.className = 'avatar avatar-sm rounded-circle me-3 flex-shrink-0 text-primary';
                    avatar.textContent = (item.nama || '?').charAt(0).toUpperCase();
                    const profile = document.createElement('div');
                    const fullName = document.createElement('div');
                    fullName.className = 'fw-semibold text-dark';
                    fullName.textContent = item.nama || '-';
                    const email = document.createElement('small');
                    email.className = 'd-block text-muted';
                    email.textContent = item.email || '-';
                    profile.append(fullName, email);
                    identity.append(avatar, profile);
                    name.append(identity);
                    const material = cell('');
                    const materialWrap = document.createElement('div');
                    materialWrap.className = 'd-flex align-items-center';
                    const book = document.createElement('i');
                    book.className = 'bx bx-book-open text-primary me-3';
                    const materialName = document.createElement('span');
                    materialName.className = 'fw-semibold text-dark';
                    materialName.textContent = item.materi || '-';
                    materialWrap.append(book, materialName);
                    material.append(materialWrap);
                    const numbers = cell('');
                    (item.nomor_sertifikat.length ? item.nomor_sertifikat : ['-']).forEach(number => {
                        const line = document.createElement('div');
                        line.className = 'text-muted small text-break';
                        line.textContent = number;
                        numbers.append(line);
                    });
                    const status = cell('');
                    status.className = 'text-center';
                    const badge = document.createElement('span');
                    badge.className = item.generated ? 'badge bg-success-subtle text-success' : 'badge bg-warning-subtle text-warning';
                    badge.classList.add('px-3', 'py-2', 'text-nowrap');
                    const statusIcon = document.createElement('i');
                    statusIcon.className = item.generated ? 'bx bx-check-circle me-1' : 'bx bx-time-five me-1';
                    badge.append(statusIcon, document.createTextNode(item.generated ? 'Sudah Generate' : 'Belum Generate'));
                    status.append(badge);
                    const action = cell('');
                    action.className = 'text-center pe-4';
                    const link = document.createElement('a');
                    link.href = item.detail_url;
                    link.className = 'btn btn-sm btn-info shadow-sm hover-scale';
                    link.classList.add('text-nowrap');
                    const detailIcon = document.createElement('i');
                    detailIcon.className = 'bx bx-detail me-1';
                    link.append(detailIcon, document.createTextNode('Lihat Detail'));
                    action.append(link);
                });
                if (!data.length) body.innerHTML = '<tr><td colspan="6" class="text-center py-5"><i class="bx bx-info-circle text-muted" style="font-size: 4rem; opacity: 0.5;"></i><p class="text-muted mt-3 mb-0">Tidak ada data yang sesuai filter</p></td></tr>';
                const wrapper = document.createElement('div');
                wrapper.className = 'd-flex flex-wrap gap-2 justify-content-between align-items-center';
                const info = document.createElement('small');
                info.className = 'text-muted small';
                info.textContent = `Menampilkan ${p.from ?? 0} - ${p.to ?? 0} dari ${p.total} data`;
                wrapper.append(info);
                const nav = document.createElement('nav');
                nav.setAttribute('aria-label', 'Pagination peserta');
                const list = document.createElement('ul');
                list.className = 'pagination pagination-sm mb-0';
                nav.append(list);
                const add = (label, target, disabled, active = false) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    const li = document.createElement('li');
                    li.className = 'page-item' + (active ? ' active' : disabled ? ' disabled' : '');
                    button.className = 'page-link';
                    if (active) button.setAttribute('aria-current', 'page');
                    button.textContent = label;
                    button.disabled = disabled;
                    button.addEventListener('click', () => loadParticipants(target));
                    li.append(button);
                    list.append(li);
                };
                add('‹ Prev', p.current_page - 1, p.current_page <= 1);
                const pages = [...new Set([1, p.current_page - 2, p.current_page - 1, p.current_page, p.current_page + 1, p.current_page + 2, p.last_page])].filter(n => n >= 1 && n <= p.last_page).sort((a,b) => a-b);
                pages.forEach(n => add(n, n, n === p.current_page, n === p.current_page));
                add('Next ›', p.current_page + 1, p.current_page >= p.last_page);
                wrapper.append(nav);
                footer.append(wrapper);
                participantsLoaded = true;
            } catch (error) {
                if (error.name === 'AbortError') return;
                body.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-5"><i class="bx bx-error-circle" style="font-size: 3rem;"></i><p class="mt-2 mb-0">Gagal memuat data</p></td></tr>';
                participantsLoaded = false;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const tab = document.getElementById('participants-tab');
            tab.addEventListener('shown.bs.tab', () => {
                if (!participantsLoaded) loadParticipants();
            });
            document.getElementById('participantSearch').addEventListener('input', () => {
                clearTimeout(participantTimer);
                participantRequest?.abort();
                participantTimer = setTimeout(() => loadParticipants(), 350);
            });
            if (new URLSearchParams(location.search).get('tab') === 'participants') {
                bootstrap.Tab.getOrCreateInstance(tab).show();
            }
        });

        // Event Listeners
        document.addEventListener('DOMContentLoaded', () => {
            const debounced = () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => loadRkm(1), 350);
            };

            document.getElementById('searchInput').addEventListener('input', debounced);
            document.getElementById('startDate').addEventListener('change', () => loadRkm(1));
            document.getElementById('endDate').addEventListener('change', () => loadRkm(1));

            // Load pertama kali
            loadRkm(1);

            new bootstrap.Tooltip(document.body, {
                selector: '[data-bs-toggle="tooltip"]'
            });
        });
    </script>
    </div> <!-- End of real-dashboard -->
@endsection
