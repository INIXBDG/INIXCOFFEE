@extends('layouts.app')

@section('content')
@php
    $user = auth()->user();
    $jabatan = $user->jabatan;
    $isInstrukturOnly = !empty($user->id_instruktur) && !in_array($jabatan, ['Education Manager', 'Technical Support'], true);
    $isSalesScoped = !empty($user->id_sales) && !in_array($jabatan, ['SPV Sales', 'Adm Sales'], true);
@endphp
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="d-flex justify-content-end gap-2">
                @can('Create Peserta')
                    <a href="{{ route('peserta.create') }}" class="btn btn-md click-primary mx-2" data-toggle="tooltip" data-placement="top" title="Tambah peserta"><img src="{{ asset('icon/plus.svg') }}" class="" width="30px"> Data Peserta</a>
                @endcan
                @if (in_array($jabatan, ['Customer Care', 'Admin Holding', 'Education Manager', 'Office Manager', 'Koordinator Office', 'SPV Sales', 'Adm Sales', 'GM'], true))
                    <a href="{{ route('peserta.exportExcel') }}" class="btn btn-success">Export to Excel</a>
                    <a href="{{ route('peserta.exportPDF') }}" class="btn btn-danger">Export to PDF</a>
                @endif
                @if ($jabatan === 'Sales')
                    <a href="{{ route('peserta.exportExcels') }}" class="btn btn-success">Export to Excel</a>
                    <a href="{{ route('peserta.exportPDFs') }}" class="btn btn-danger">Export to PDF</a>
                @endif
            </div>

            <div class="card m-4">
                <div class="card-body table-responsive">
                    <h3 class="card-title text-center my-1">{{ __('Data Peserta') }}</h3>
                    <table class="table table-striped" id="pesertaTable">
                        <thead>
                          <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Email</th>
                            <th scope="col">Jenis Kelamin</th>
                            <th scope="col">Nomor Handphone</th>
                            <th scope="col">Alamat</th>
                            <th scope="col">Perusahaan/Instansi</th>
                            <th scope="col">Tanggal Lahir</th>
                            @if (!$isInstrukturOnly)
                                <th scope="col">Created_at</th>
                                <th scope="col">Aksi</th>
                            @endif
                          </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js"></script>

<script>
    $(document).ready(function(){
        moment.locale('id');

        var isInstrukturOnly = @json($isInstrukturOnly);
        var isSalesScoped = @json($isSalesScoped);
        var esc = window.escapeHtml || function(v) {
            if (v === null || v === undefined) return '';
            return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };

        var columns = [
            { "data": "nama", "render": $.fn.dataTable.render.text() },
            { "data": "email", "render": $.fn.dataTable.render.text() },
            {
                "data": "jenis_kelamin",
                "render": function(data) {
                    return data === 'L' ? 'Laki-laki' : 'Perempuan';
                }
            },
            { "data": "no_hp", "render": $.fn.dataTable.render.text() },
            { "data": "alamat", "render": $.fn.dataTable.render.text() },
            {
                "data": "perusahaan",
                "orderable": false,
                "render": function(data) {
                    return data && data.nama_perusahaan ? esc(data.nama_perusahaan) : '-';
                }
            },
            {
                "data": "tanggal_lahir",
                "render": function(data) {
                    if (!data) return '-';
                    var m = moment(data);
                    return m.isValid() ? m.format('DD MMMM YYYY') : '-';
                }
            }
        ];

        if (!isInstrukturOnly) {
            columns.push({
                "data": "created_at",
                "visible": isSalesScoped,
                "render": function(data) {
                    if (!data) return '-';
                    var m = moment(data);
                    return m.isValid() ? m.format('DD MMMM YYYY') : esc(data);
                }
            });
            columns.push({
                "data": null,
                "orderable": false,
                "searchable": false,
                "render": function(data, type, row) {
                    var actions = "";
                    @if (auth()->user()->can('Edit Peserta'))
                        actions += '<div class="dropdown">';
                        actions += '<button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>';
                        actions += '<div class="dropdown-menu">';
                        actions += '<a class="dropdown-item" href="{{ url('/peserta') }}/' + row.id + '/edit" data-toggle="tooltip" title="Edit Peserta"><img src="{{ asset('icon/edit-warning.svg') }}" class=""> Edit</a>';
                        actions += '</div>';
                        actions += '</div>';
                    @else
                        actions += '<div class="dropdown">';
                        actions += '<button class="btn dropdown-toggle disabled" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Actions</button>';
                        actions += '</div>';
                    @endif
                    return actions;
                }
            });
        }

        var tableConfig = {
            "processing": true,
            "serverSide": true,
            "searchDelay": 350,
            "pageLength": 25,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
            "ajax": {
                "url": "{{ route('getPesertaall') }}",
                "type": "GET"
            },
            "columns": columns,
            "order": isInstrukturOnly ? [[0, 'asc']] : [[7, 'desc']]
        };

        if (isSalesScoped) {
            tableConfig.dom = 'Blfrtip';
            tableConfig.buttons = [
                {
                    extend: 'excel',
                    text: 'Export to Excel',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] },
                    filename: 'Inixindo E-office Data Peserta'
                },
                {
                    extend: 'pdf',
                    text: 'Export to PDF',
                    exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] },
                    customize: function(doc) {
                        doc.content[1].table.widths = ['*', '*', '*', '*', '*', '*', '*'];
                        doc.content.splice(0, 1, {
                            text: 'Inixindo E-Office Data Peserta',
                            fontSize: 12,
                            alignment: 'center',
                            margin: [0, 0, 0, 12]
                        });
                        doc['footer'] = function(currentPage, pageCount) {
                            return {
                                text: 'Data Peserta ' + currentPage.toString() + ' of ' + pageCount,
                                alignment: 'center',
                                margin: [0, 0, 0, 12]
                            };
                        };
                    }
                }
            ];
        }

        $('#pesertaTable').DataTable(tableConfig);
    });
</script>
@endpush
@endsection
