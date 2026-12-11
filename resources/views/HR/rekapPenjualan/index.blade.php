@extends('layout_HR.app')
@section('content_HR')
<div class="container-fluid py-4 rekap">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Rekap Penjualan Kelas</h4>
            <small class="text-muted">Peluang yang pernah merah (termasuk yang kini lost/terhapus), berdasarkan tanggal mulai kelas. Sama dengan perhitungan di Home</small>
        </div>
        <select id="tahun" class="form-select w-auto">
            @for ($y = 2023; $y <= $currentYear + 1; $y++)
                <option value="{{ $y }}" @selected($y == $currentYear)>{{ $y }}</option>
            @endfor
        </select>
    </div>

    <div id="pesan"></div>
    <div class="row g-3 mb-4" id="kartu"></div>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><button class="nav-link active" data-tab="bulanan">Bulanan</button></li>
        <li class="nav-item"><button class="nav-link" data-tab="materi">Materi</button></li>
        <li class="nav-item"><button class="nav-link" data-tab="sales">Sales</button></li>
        <li class="nav-item"><button class="nav-link" data-tab="audit">Audit Data</button></li>
    </ul>
    <div id="filterAudit" class="d-none d-flex flex-wrap align-items-center gap-3 mb-3">
        <input id="cari" class="form-control w-auto" placeholder="Cari materi, perusahaan, sales">
        <label class="form-check mb-0"><input type="checkbox" id="bermasalah" class="form-check-input" checked> Hanya yang bermasalah</label>
        <small class="text-muted" id="jumlahAudit"></small>
    </div>
    <div class="box table-responsive" id="tabel"></div>

    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Detail Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><dl class="row mb-0" id="isiDetail"></dl><div id="aktivitasDetail"></div></div>
            <div class="modal-footer" id="aksiDetail"></div>
        </div></div>
    </div>
</div>

<style>
    .rekap .box { background: #fff; border: 1px solid #e9ecef; border-radius: 12px; padding: 16px; }
    .rekap .nilai { font-size: 1.4rem; font-weight: 700; }
    .rekap table { margin: 0; white-space: nowrap; }
    .rekap th { font-size: .75rem; text-transform: uppercase; color: #6c757d; }
    .rekap tr[data-bulan] { cursor: pointer; }
</style>

<script>
$(function () {
    let data = null, tab = 'bulanan';

    const angka = n => Math.round(n || 0).toLocaleString('id-ID');
    const rp = n => 'Rp ' + angka(n);
    const aman = t => $('<div>').text(t ?? '-').html();
    const kolom = d => `<td class="text-end">${angka(d.kelas)}</td><td class="text-end">${angka(d.pax)}</td>
        <td class="text-end">${rp(d.penawaran)}</td><td class="text-end fw-semibold">${rp(d.pendapatan)}</td>`;
    const kepala = (nama) => `<thead><tr><th>${nama}</th><th class="text-end">Kelas</th><th class="text-end">Pax</th>
        <th class="text-end">Penawaran</th><th class="text-end">Pendapatan</th></tr></thead>`;
    const kartu = (kolomCss, label, nilai, sub = '') => `<div class="${kolomCss}"><div class="box h-100">
        <small class="text-muted">${label}</small><div class="nilai">${nilai}</div><small class="text-muted">${sub}</small></div></div>`;

    function linkWa(d) {
        const isi = d.masalah.length
            ? `mohon bantu cek data kelas berikut:`
            : `saya ingin konfirmasi kelas berikut:`;
        let pesan = `Halo ${d.sales}, ${isi}\n\nMateri: ${d.materi}\nPerusahaan: ${d.perusahaan}\nTanggal: ${d.tanggal}\nPax: ${d.pax}`;
        if (d.masalah.length) pesan += `\n\nYang perlu diperiksa:\n- ${d.masalah.join('\n- ')}`;
        pesan += `\n\nDetail: ${d.link}\nTerima kasih.`;
        return `https://wa.me/${d.wa}?text=${encodeURIComponent(pesan)}`;
    }

    function tabelAudit() {
        const kata = $('#cari').val().toLowerCase();
        const list = data.audit.filter(d => (!$('#bermasalah').prop('checked') || d.masalah.length)
            && `${d.materi} ${d.perusahaan} ${d.sales}`.toLowerCase().includes(kata));
        const baris = list.map(d => `<tr>
            <td class="text-wrap"><div class="fw-semibold">${aman(d.materi)}</div><small class="text-muted">${aman(d.perusahaan)}</small></td>
            <td>${aman(d.tanggal)}</td><td class="text-end">${angka(d.pax)}</td><td>${aman(d.sales)}</td>
            <td class="text-wrap">${d.masalah.map(m => `<span class="badge bg-warning text-dark me-1">${m}</span>`).join('') || '<span class="badge bg-success">Lengkap</span>'}</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary btn-detail" data-id="${d.id}" data-bs-toggle="modal" data-bs-target="#modalDetail">Detail</button>
            ${d.wa ? `<a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="${linkWa(d)}">WhatsApp</a>`
                   : '<button class="btn btn-sm btn-light" disabled>No. telp kosong</button>'}</td></tr>`).join('');
        $('#jumlahAudit').text(`${list.length} dari ${data.audit.length} kelas`);
        $('#tabel').html(`<table class="table table-hover align-middle"><thead><tr><th>Kelas</th><th>Tanggal</th><th class="text-end">Pax</th>
            <th>Sales</th><th>Hasil Audit</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>${baris || '<tr><td colspan="6" class="text-center text-muted">Tidak ada data</td></tr>'}</tbody></table>`);
    }

    function tabel() {
        $('#filterAudit').toggleClass('d-none', tab !== 'audit');
        if (!data) return;
        if (tab === 'audit') return tabelAudit();
        let html;

        if (tab === 'bulanan') {
            const baris = data.bulanan.map((b, i) => `<tr data-bulan="${i}"><td>▸ ${b.bulan}</td>${kolom(b)}</tr>`
                + b.minggu.map(m => `<tr class="table-light d-none minggu-${i}"><td class="ps-4 text-muted">${m.label}</td>${kolom(m)}</tr>`).join('')
            ).join('');
            html = kepala('Bulan')
                + `<tbody>${baris}</tbody><tfoot><tr class="fw-bold"><td>Total</td>${kolom(data.total)}</tr></tfoot>`;
        } else {
            const baris = data[tab].map(d => `<tr><td class="text-wrap">${aman(d.nama)}</td>${kolom(d)}</tr>`).join('');
            html = kepala(tab === 'materi' ? 'Materi' : 'Sales')
                + `<tbody>${baris || '<tr><td colspan="5" class="text-center text-muted">Tidak ada data</td></tr>'}</tbody>`;
        }

        $('#tabel').html(`<table class="table table-hover align-middle">${html}</table>`);
    }

    function muat() {
        data = null;
        $('#kartu, #tabel').empty();
        $('#pesan').html('<div class="text-muted mb-3">Memuat data…</div>');
        const tahun = $('#tahun').val();

        $.getJSON(`{{ url('HR-dashboard/rekapan-penjualan/data') }}/${tahun}`)
            .done(function (res) {
                if (tahun !== $('#tahun').val()) return;
                data = res;
                const t = res.total;
                $('#pesan').empty();
                $('#kartu').html(
                    kartu('col-6 col-lg-3', 'Total Kelas', angka(t.kelas))
                    + kartu('col-6 col-lg-3', 'Total Peserta', angka(t.pax))
                    + kartu('col-6 col-lg-3', 'Penawaran', rp(t.penawaran))
                    + kartu('col-6 col-lg-3', 'Net Sales', rp(t.nett))
                    + kartu('col-6 col-lg-3', 'Pendapatan', rp(t.pendapatan)));
                tabel();
            })
            .fail(() => $('#pesan').html('<div class="alert alert-danger">Gagal memuat data.</div>'));
    }

    $('#tahun').on('change', muat);
    $('#tabel').on('click', '.btn-detail', function () {
        const d = data.audit.find(x => x.id == $(this).data('id'));
        const isi = {
            'Materi': d.materi, 'Perusahaan': d.perusahaan, 'Sales': d.sales,
            'Periode': `${d.tanggal} – ${d.selesai}`, 'Pax': angka(d.pax),
            'Harga per pax': rp(d.harga), 'Net sales per pax': rp(d.nett),
            'Total net sales': rp(d.nett * d.pax), 'Pendapatan (rumus Home)': rp(d.pendapatan), 'Catatan': d.catatan,
            'Hasil audit': d.masalah.join(', ') || 'Lengkap',
            ...d.info
        };
        $('#isiDetail').html(Object.entries(isi).map(([k, v]) =>
            `<dt class="col-sm-4 text-muted fw-normal">${k}</dt><dd class="col-sm-8">${aman(v)}</dd>`).join(''));
        const baris = d.aktivitas.map(a => `<tr><td>${aman(a.waktu)}</td><td>${aman(a.jenis)}</td><td>${aman(a.kontak)}</td><td class="text-wrap">${aman(a.deskripsi)}</td></tr>`).join('');
        $('#aktivitasDetail').html('<h6 class="fw-bold mt-3">Aktivitas</h6>' + (baris
            ? `<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Waktu</th><th>Jenis</th><th>Kontak</th><th>Deskripsi</th></tr></thead><tbody>${baris}</tbody></table></div>`
            : '<p class="text-muted">Belum ada aktivitas.</p>'));
        $('#aksiDetail').html((d.wa ? `<a class="btn btn-success" target="_blank" rel="noopener" href="${linkWa(d)}">WhatsApp</a>` : '')
            + '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>');
    });
    $('#cari').on('input', tabel);
    $('#bermasalah').on('change', tabel);
    $('[data-tab]').on('click', function () {
        $('[data-tab]').removeClass('active');
        $(this).addClass('active');
        tab = $(this).data('tab');
        tabel();
    });
    $('#tabel').on('click', 'tr[data-bulan]', function () {
        $(`.minggu-${$(this).data('bulan')}`).toggleClass('d-none');
    });
    muat();
});
</script>
@endsection