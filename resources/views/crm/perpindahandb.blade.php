@extends('layouts_crm.app')

@php
    $canTransferPerusahaan = auth()->user()->can('Transfer CRM Perpindahan Perusahaan');
    $canTransferRkm = auth()->user()->can('Transfer CRM Perpindahan RKM');
@endphp

@section('crm_contents')
    <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y">

        <div class="modal fade" id="loadingModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="cube">
                    <div class="cube_item cube_x"></div>
                    <div class="cube_item cube_y"></div>
                    <div class="cube_item cube_x"></div>
                    <div class="cube_item cube_z"></div>
                </div>
            </div>
        </div>

        @if($canTransferPerusahaan || $canTransferRkm)
        <div class="modal fade" id="transferModal" tabindex="-1">
            <div class="modal-dialog">
                <form id="formTransfer" action="{{ route('perpindahan-db.transfer') }}" method="POST">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="transferTitle">Transfer Database</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="perusahaan_id" id="transferPerusahaanId">
                            <input type="hidden" name="rkm_id" id="transferRkmId" disabled>
                            <div class="mb-3 d-none" id="transferMateriGroup">
                                <label>Materi RKM</label>
                                <input type="text" id="transferMateri" class="form-control" readonly>
                            </div>

                            <div class="mb-3">
                                <label>Perusahaan</label>
                                <input type="text" id="transferNamaPerusahaan" class="form-control" readonly>
                            </div>

                            <div class="mb-3">
                                <label>Sales Saat Ini</label>
                                <input type="text" id="transferSalesLama" class="form-control" readonly>
                            </div>

                            <div class="mb-3">
                                <label>Sales Tujuan</label>
                                <select name="sales_baru" id="selectSalesBaru" class="form-select" required></select>
                            </div>

                            <div class="mb-3">
                                <label>Alasan</label>
                                <textarea name="alasan" maxlength="500" class="form-control"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary">Transfer</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @endif

        <div class="modal fade" id="historyModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5>Riwayat Transfer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <h6 id="historyNamaPerusahaan"></h6>
                        <div id="historyContent"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row justify-content-center m-1">
            <div class="card h-100 shadow-sm border-0 rounded-4">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-primary">Perpindahan Database</h5>
                    <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Cari..."
                        style="width:250px;">
                </div>

                <div class="card-body p-3">
                    @foreach (['success', 'error'] as $flash)
                        @if (session($flash))
                            <div class="alert alert-{{ $flash === 'success' ? 'success' : 'danger' }}">{{ session($flash) }}</div>
                        @endif
                    @endforeach
                    @if ($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link active" id="perusahaan-tab" data-bs-toggle="tab" data-bs-target="#perusahaan-pane" role="tab" aria-controls="perusahaan-pane" aria-selected="true">Perusahaan</button></li>
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="rkm-tab" data-bs-toggle="tab" data-bs-target="#rkm-pane" role="tab" aria-controls="rkm-pane" aria-selected="false">RKM</button></li>
                    </ul>
                    <div class="tab-content p-0">
                    <div class="tab-pane fade show active" id="perusahaan-pane" role="tabpanel" aria-labelledby="perusahaan-tab">
                    <div class="table-responsive">
                        <table id="perusahaanTable" class="table table-striped w-100">
                            <thead class="table-primary">
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Kategori</th>
                                    <th>Lokasi</th>
                                    <th>Sales</th>
                                    <th>Status</th>
                                    <th>History</th>
                                    @if($canTransferPerusahaan)<th>Aksi</th>@endif
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    </div>
                    <div class="tab-pane fade" id="rkm-pane" role="tabpanel" aria-labelledby="rkm-tab">
                        <div class="row g-2 mb-3 align-items-end">
                            <div class="col-6 col-md-3">
                                <label for="filterTahunRkm" class="form-label">Tahun Mulai</label>
                                <select id="filterTahunRkm" class="form-select">
                                    <option value="all">Semua Tahun</option>
                                    @for ($tahun = now('Asia/Jakarta')->year + 5; $tahun >= now('Asia/Jakarta')->year - 10; $tahun--)
                                        <option value="{{ $tahun }}" @selected($tahun === now('Asia/Jakarta')->year)>{{ $tahun }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="filterBulanRkm" class="form-label">Bulan Mulai</label>
                                <select id="filterBulanRkm" class="form-select">
                                    <option value="all">Semua Bulan</option>
                                    @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $bulan)
                                        <option value="{{ sprintf('%02d', $index + 1) }}" @selected($index + 1 === (int) now('Asia/Jakarta')->month)>{{ $bulan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-auto">
                                <button type="button" id="resetFilterRkm" class="btn btn-outline-secondary">Reset Filter</button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table id="rkmTable" class="table table-striped w-100">
                                <thead class="table-primary"><tr>
                                    <th>No</th><th>Perusahaan</th><th>Materi</th><th>Metode</th>
                                    <th>Tanggal Awal</th><th>Tanggal Akhir</th><th>Pax</th><th>Sales</th><th>Status</th><th>History</th>@if($canTransferRkm)<th>Aksi</th>@endif
                                </tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<style>
    .table-primary th {
        background-color: #e3e9ff !important;
        color: #000 !important;
    }

    .modal-content {
        border-radius: 0px;
        box-shadow: 0 0 20px 8px rgba(0, 0, 0, 0.7);
    }
</style>

@section('scripts')
<script>
    $(function () {
        const canTransferPerusahaan = @json($canTransferPerusahaan);
        const canTransferRkm = @json($canTransferRkm);
        const urls = {
            perusahaan: @json(route('perpindahan-db.data')),
            rkm: @json(route('perpindahan-db.data.rkm')),
            transferPerusahaan: @json(route('perpindahan-db.transfer')),
            transferRkm: @json(route('perpindahan-db.transfer.rkm')),
            sales: @json(route('perpindahan-db.sales')),
            history: @json(route('perpindahan-db.history', ['id' => '__ID__']))
        };
        const text = $.fn.dataTable.render.text();
        const safe = value => $('<div>').text(value ?? '-').html();
        const badge = color => (d, type) => type === 'display' ? `<span class="badge bg-${color}">${safe(d || '-')}</span>` : d;
        const number = { data: null, orderable: false, searchable: false, render: (d,t,r,m) => m.settings._iDisplayStart + m.row + 1 };
        const action = { data: null, orderable: false, searchable: false, defaultContent: '<button type="button" class="btn btn-sm btn-warning js-transfer">Transfer</button>' };
        const field = data => ({ data, defaultContent: '-', render: text });
        const options = (url, columns) => ({ processing: true, ajax: {url, dataSrc: 'data'}, dom: 'rtip', searching: true, columns, order: [], pageLength: 10, serverSide: true, deferRender: true, ordering: false, search: {search: $('#searchInput').val()} });
        let perusahaan;
        function initPerusahaan() {
            if (!perusahaan) perusahaan = $('#perusahaanTable').DataTable(options(urls.perusahaan, [
            number, field('nama_perusahaan'), {data:'kategori_perusahaan', render:badge('info')}, field('lokasi'),
            {data:'sales_key', render:badge('primary')}, {data:'status', render:badge('success')},
            {data:'history_sales', orderable:false, searchable:false, render: function(d) {
                try { const h = Array.isArray(d) ? d : JSON.parse(d || '[]'); return Array.isArray(h) && h.length ? `<button type="button" class="btn btn-sm btn-outline-primary js-history">${h.length}x</button>` : '-'; } catch(e) { return '-'; }
            }}, ...(canTransferPerusahaan ? [action] : [])
            ]));
            return perusahaan;
        }
        let rkm;
        // Gunakan tanggal kalender WIB untuk tampilan, sorting, dan filter RKM.
        const dateFormatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit'
        });
        function rkmDateKey(value) {
            if (!value) return '';
            const raw = String(value);
            if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;
            // Timestamp tanpa offset dianggap tanggal/waktu lokal dari database.
            const local = raw.match(/^(\d{4}-\d{2}-\d{2})[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/);
            if (local) return local[1];
            const date = new Date(raw);
            if (Number.isNaN(date.getTime())) return '';
            const parts = Object.fromEntries(dateFormatter.formatToParts(date).map(p => [p.type, p.value]));
            return `${parts.year}-${parts.month}-${parts.day}`;
        }
        function renderRkmDate(value, type) {
            const key = rkmDateKey(value);
            if (!key) return type === 'display' ? '-' : '';
            const formatted = key.split('-').reverse().join('-');
            if (type === 'display') return formatted;
            if (type === 'filter') return `${formatted} ${key}`;
            return key;
        }
        $('#filterTahunRkm, #filterBulanRkm').on('change', function () {
            if (rkm) rkm.ajax.reload(null, true);
        });
        $('#resetFilterRkm').on('click', function () {
            $('#filterTahunRkm').val(@json(now('Asia/Jakarta')->format('Y')));
            $('#filterBulanRkm').val(@json(now('Asia/Jakarta')->format('m')));
            if (rkm) rkm.ajax.reload(null, true);
        });
        function initRkm() {
            if (!rkm) rkm = $('#rkmTable').DataTable({ ...options(urls.rkm, [
                number, field('perusahaan.nama_perusahaan'), field('materi.nama_materi'), field('metode_kelas'),
                {data:'tanggal_awal', render:renderRkmDate}, {data:'tanggal_akhir', render:renderRkmDate}, field('pax'),
                {data:'sales_key', render:(d,t,row) => badge('primary')(row.sales?.nama_lengkap || d,t)},
                {data:'status', render:(d,t) => {
                    const label = String(d) === '0' ? 'Merah' : (d ?? '-');
                    return badge(String(d) === '0' ? 'danger' : 'secondary')(label,t);
                }}, {data:'history_sales', defaultContent:'-', orderable:false, searchable:false, render: function(d, type) {
                    const history = parseHistory(d);
                    return type === 'display' ? (history.length ? `<button type="button" class="btn btn-sm btn-outline-primary js-history">${history.length}x</button>` : '-') : history.length;
                }}, ...(canTransferRkm ? [action] : [])
            ]), serverSide: true, deferRender: true, ordering: false,
                search: {search: $('#searchInput').val()},
                ajax: {url: urls.rkm, type: 'GET', data: function(d) {
                    d.tahun = $('#filterTahunRkm').val();
                    d.bulan = $('#filterBulanRkm').val();
                }}
            });
            return rkm;
        }
        let active = 'perusahaan';
        $('#rkm-tab, #perusahaan-tab').on('shown.bs.tab', function () {
            active = this.id === 'rkm-tab' ? 'rkm' : 'perusahaan';
            sessionStorage.setItem('perpindahan-db-tab', active);
            const table = active === 'rkm' ? initRkm() : initPerusahaan();
            if (table.search() !== $('#searchInput').val()) table.search($('#searchInput').val()).draw();
            table.columns.adjust();
        });
        let searchTimer;
        $('#searchInput').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                const table = active === 'rkm' ? initRkm() : initPerusahaan();
                if (table.search() !== this.value) table.search(this.value).draw();
            }, 400);
        });
        if (sessionStorage.getItem('perpindahan-db-tab') === 'rkm') {
            bootstrap.Tab.getOrCreateInstance(document.getElementById('rkm-tab')).show();
        } else {
            initPerusahaan();
        }

        @if($canTransferPerusahaan || $canTransferRkm)
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('transferModal'));
        const select = $('#selectSalesBaru');
        let salesReady = false;
        const submit = $('#formTransfer button[type=submit]');
        submit.prop('disabled', true);
        select.empty().append(new Option('-- Pilih Sales --', ''));
        $.get(urls.sales).done(res => {
            (res.sales || []).forEach(s => { if (s.kode_karyawan) select.append(new Option(s.nama_lengkap, s.kode_karyawan)); });
            salesReady = true;
            submit.prop('disabled', false);
        }).fail(() => { select.empty().append(new Option('Gagal memuat sales', '')); });

        function openTransfer(row, isRkm) {
            if (!row || !(isRkm ? canTransferRkm : canTransferPerusahaan)) return;
            const form = $('#formTransfer');
            form[0].reset();
            form.attr('action', isRkm ? urls.transferRkm : urls.transferPerusahaan);
            $('#transferPerusahaanId').prop('disabled', isRkm).val(isRkm ? '' : row.id);
            $('#transferRkmId').prop('disabled', !isRkm).val(isRkm ? row.id : '');
            $('#transferTitle').text(isRkm ? 'Transfer RKM' : 'Transfer Database Perusahaan');
            $('#transferMateriGroup').toggleClass('d-none', !isRkm);
            $('#transferMateri').val(row.materi?.nama_materi || '-');
            $('#transferNamaPerusahaan').val(isRkm ? (row.perusahaan?.nama_perusahaan || '-') : row.nama_perusahaan);
            $('#transferSalesLama').val(row.sales?.nama_lengkap || row.sales_key || '-');
            select.find('option').prop('disabled', false).filter(function () { return this.value && this.value === String(row.sales_key ?? ''); }).prop('disabled', true);
            select.val('');
            submit.prop('disabled', !salesReady);
            modal.show();
        }
        $('#perusahaanTable').on('click', '.js-transfer', function () { openTransfer(perusahaan.row($(this).closest('tr')).data(), false); });
        $('#rkmTable').on('click', '.js-transfer', function () { openTransfer(rkm.row($(this).closest('tr')).data(), true); });
        $('#formTransfer').on('submit', function () { submit.prop('disabled', true); });
        @endif

        function parseHistory(value) {
            try {
                const history = Array.isArray(value) ? value : JSON.parse(value || '[]');
                return Array.isArray(history) ? history.filter(h => h && typeof h === 'object') : [];
            } catch (e) { return []; }
        }

        // History RKM menggunakan data dari halaman DataTables yang sedang dibuka.
        $('#rkmTable').on('click', '.js-history', function () {
            const row = rkm.row($(this).closest('tr')).data();
            if (!row) return;
            $('#historyNamaPerusahaan').text(`${row.perusahaan?.nama_perusahaan || '-'} - ${row.materi?.nama_materi || '-'}`);
            const content = $('#historyContent').empty();
            parseHistory(row.history_sales).slice().reverse().forEach(h => {
                const item = $('<div>').addClass('border-bottom pb-2 mb-2');
                item.append($('<div>').addClass('fw-semibold').text(`${h.dari ?? '-'} → ${h.ke ?? '-'}`));
                item.append($('<div>').text(`Tanggal: ${h.tanggal ?? '-'}`));
                item.append($('<div>').text(`Oleh: ${h.oleh ?? '-'}`));
                item.append($('<div>').text(`Alasan: ${h.alasan || '-'}`));
                content.append(item);
            });
            if (!content.children().length) content.text('Belum ada riwayat transfer.');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('historyModal')).show();
        });

        // History Perusahaan tetap menggunakan endpoint lama.
        $('#perusahaanTable').on('click', '.js-history', function () {
            const row = perusahaan.row($(this).closest('tr')).data();
            $.get(urls.history.replace('__ID__', encodeURIComponent(row.id))).done(res => {
                $('#historyNamaPerusahaan').text(res.perusahaan);
                const content = $('#historyContent').empty();
                (res.history || []).forEach(h => content.append($('<div>').text(`${h.tanggal} : ${h.dari} → ${h.ke}`)));
                bootstrap.Modal.getOrCreateInstance(document.getElementById('historyModal')).show();
            }).fail(() => alert('Gagal memuat riwayat transfer.'));
        });
    });
</script>
@endsection
