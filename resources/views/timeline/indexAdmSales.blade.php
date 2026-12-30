@extends('layouts_crm.app')

@push('styles')
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        important: '#timeline-app',
        corePlugins: { preflight: false }
    };
</script>

<style>
    [x-cloak] { display: none !important; }

    #timeline-app,
    #timeline-app *,
    #timeline-app ::before,
    #timeline-app ::after {
        box-sizing: border-box;
        border-width: 0;
        border-style: solid;
        border-color: #e5e7eb;
    }
    #timeline-app h1,
    #timeline-app h2,
    #timeline-app h3,
    #timeline-app h4,
    #timeline-app p {
        margin: 0;
        font-size: inherit;
        font-weight: inherit;
        color: inherit;
        line-height: inherit;
    }
    #timeline-app a {
        color: inherit;
        text-decoration: none;
    }
    #timeline-app svg {
        display: block;
    }
    #timeline-app textarea,
    #timeline-app input,
    #timeline-app select {
        font-family: inherit;
    }
    #timeline-app table {
        border-collapse: collapse;
    }

    #timeline-app .select2-container--bootstrap-5 .select2-selection,
    #timeline-app .select2-container--bootstrap-5 .select2-dropdown,
    #timeline-app .select2-container--bootstrap-5 .select2-search__field {
        border: 1px solid #cbd5e1;
    }
    #timeline-app .select2-container--bootstrap-5 .select2-selection {
        border-radius: 0.25rem;
    }

    .custom-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
    .custom-scroll::-webkit-scrollbar-thumb { background-color: #94a3b8; border-radius: 4px; }
    .custom-scroll::-webkit-scrollbar-track { background-color: #f1f5f9; }
</style>
@endpush

@section('crm_contents')

@php
    $user = auth()->user();
    $canEditTimeline = $user && $user->can('edit-timeline-item');
@endphp

<div id="timeline-app" class="bg-gray-50 text-slate-800 font-sans"
     x-data="webinarApp({
        canEditTimeline: {{ $canEditTimeline ? 'true' : 'false' }},
        pesertaUrl: '{{ route('crm.timeline-webinar.peserta.index') }}'
     })">
    <div class="max-w-[1800px] mx-auto p-6">

        @if($canEditTimeline)
            <div class="mb-6 flex gap-2 border-b border-gray-200">
                <button type="button" @click="switchTab('timeline')"
                        :class="tab === 'timeline' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
                        class="px-5 py-3 text-sm font-bold border-b-2 -mb-px transition">
                    Timeline
                </button>
                <button type="button" @click="switchTab('peserta')"
                        :class="tab === 'peserta' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
                        class="px-5 py-3 text-sm font-bold border-b-2 -mb-px transition">
                    Data Peserta
                </button>
            </div>
        @endif

        <div x-show="tab === 'timeline'">

            <div class="mb-8 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex flex-col md:flex-row justify-between items-center mb-4">
                    <div>
                        <h1 class="text-2xl font-extrabold text-slate-900 uppercase tracking-tight">Timeline Webinar</h1>
                        <p class="text-slate-500 text-sm mt-1">
                            Tahun {{ $year }} -
                            @if($isSingleView)
                                Bulan {{ $monthsData[request('month')]['name'] }}
                            @else
                                Triwulan {{ $quarter }}
                            @endif
                        </p>
                    </div>

                    <div class="mt-4 md:mt-0 flex items-center gap-3">
                        <div class="flex gap-2 bg-gray-100 p-1 rounded-lg">
                            @foreach(range(1, 4) as $q)
                                <a href="?year={{ $year }}&quarter={{ $q }}"
                                   class="px-4 py-2 text-xs font-bold rounded-md transition {{ $quarter == $q && !$isSingleView ? 'bg-white text-blue-700 shadow' : 'text-slate-500 hover:text-slate-700' }}">
                                    Q{{ $q }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex gap-2 justify-center md:justify-start border-t border-gray-100 pt-4">
                    <a href="?year={{ $year }}&quarter={{ $quarter }}"
                       class="px-3 py-1.5 text-xs font-bold rounded-full border {{ !$isSingleView ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                        Tampilkan Semua (Q{{ $quarter }})
                    </a>

                    @php $startM = ($quarter - 1) * 3 + 1; @endphp
                    @for($i = 0; $i < 3; $i++)
                        @php
                            $mNum = $startM + $i;
                            $mName = Carbon\Carbon::create($year, $mNum, 1)->translatedFormat('F');
                        @endphp
                        <a href="?year={{ $year }}&month={{ $mNum }}"
                           class="px-3 py-1.5 text-xs font-bold rounded-full border {{ request('month') == $mNum ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                            {{ $mName }}
                        </a>
                    @endfor
                </div>
            </div>

            <div class="grid gap-6 {{ $isSingleView ? 'grid-cols-1 w-full' : 'grid-cols-1 xl:grid-cols-3' }}">

                @foreach($monthsData as $monthNum => $data)
                    @php $canEditMonth = $canEditTimeline && !empty($data['mapping_id']); @endphp

                    <div class="bg-white rounded-xl shadow-lg border border-slate-200 flex flex-col h-full overflow-hidden transition-all duration-300">

                        <div class="bg-slate-900 text-white p-4">
                            <h2 class="text-xl font-bold uppercase">{{ $data['name'] }}</h2>
                            <span class="inline-block bg-yellow-500 text-slate-900 text-[10px] font-bold px-2 py-0.5 rounded mt-1">
                                TEMA: {{ strtoupper($data['theme']) }}
                            </span>

                            <div class="mt-3 bg-slate-800 p-3 rounded border border-slate-700">
                                <div class="text-[10px] text-slate-400 uppercase tracking-wider mb-1">Judul Webinar</div>
                                <div class="text-sm font-bold leading-tight text-blue-200">
                                    @if($data['event_title'])
                                        {{ $data['event_title'] }}
                                    @else
                                        Belum ada judul
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-5 bg-gray-100 text-gray-500 text-[10px] font-bold py-3 text-center border-b border-gray-200">
                            <div>SEN</div><div>SEL</div><div>RAB</div><div>KAM</div><div>JUM</div>
                        </div>

                        <div class="grid grid-cols-5 auto-rows-fr bg-white flex-grow">
                            @for($i = 0; $i < $data['start_padding']; $i++)
                                <div class="bg-gray-50/50 border-b border-r border-gray-100"></div>
                            @endfor

                            @foreach($data['dates'] as $date)
                                <div
                                    @if($canEditMonth)
                                        data-date="{{ $date['full_date'] }}"
                                        data-mapping="{{ $data['mapping_id'] }}"
                                        data-content="{{ $date['item']->content ?? '' }}"
                                        @click="openDailyModal($el.dataset.date, $el.dataset.mapping, $el.dataset.content)"
                                    @endif
                                    class="border-b border-r border-gray-100 p-2 relative group flex flex-col justify-between
                                    {{ $canEditMonth ? 'cursor-pointer hover:bg-blue-50' : 'cursor-default' }}
                                    {{ $isSingleView ? 'min-h-[140px]' : 'min-h-[90px]' }}
                                    {{ $date['is_dday'] ? 'bg-blue-600' : 'bg-white' }}">

                                    <div class="text-right text-xs font-bold {{ $date['is_dday'] ? 'text-white' : ($date['item'] ? 'text-blue-600' : 'text-slate-300') }}">
                                        {{ $date['day'] }}
                                    </div>

                                    @if($date['is_dday'])
                                        <div class="flex-grow flex flex-col items-center justify-center text-center">
                                            <span class="text-yellow-300 font-black text-sm tracking-tighter drop-shadow-sm">D-DAY</span>
                                        </div>
                                    @endif

                                    @if($date['item'])
                                        <div class="mt-1 p-1 text-[9px] font-bold leading-tight rounded border
                                            {{ $date['is_dday'] ? 'bg-blue-700 text-white border-blue-400' : 'bg-blue-50 text-blue-800 border-blue-100' }}">
                                            <div class="whitespace-pre-line">{{ $date['item']->content }}</div>
                                        </div>
                                    @endif

                                    @if($canEditMonth && !$date['item'] && !$date['is_dday'])
                                        <div class="hidden group-hover:flex absolute inset-0 items-center justify-center text-blue-300 opacity-40">
                                            <span class="text-xl">+</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if($canEditTimeline)
            <div x-show="tab === 'peserta'" x-cloak>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">

                    <div class="flex flex-col gap-4 mb-6">
                        <div class="w-full md:w-1/2">
                            <h1 class="text-2xl font-extrabold text-slate-900 uppercase tracking-tight mb-3">Data Peserta Webinar</h1>
                            <label class="text-[10px] font-bold text-slate-500 uppercase mb-1 block">Pilih Webinar</label>

                            <p x-show="metaLoaded && webinars.length === 0" class="text-sm text-slate-500">
                                Belum ada webinar (YearMapping).
                            </p>

                            <select x-show="webinars.length > 0" x-model="selectedMapping" @change="page = 1; resetImportResult(); loadPeserta()"
                                    class="w-full border border-slate-300 rounded p-2.5 text-sm bg-white outline-none focus:ring-2 focus:ring-blue-500">
                                <template x-for="w in webinars" :key="w.id">
                                    <option :value="w.id" x-text="w.label"></option>
                                </template>
                            </select>
                        </div>

                        <div class="flex flex-wrap lg:flex-nowrap items-center gap-2 w-full">
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari nama / email / perusahaan..."
                                class="w-full lg:w-auto lg:flex-1 min-w-0 border border-slate-300 rounded p-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500">

                            <a :href="selectedMapping ? `${pesertaUrl}/export?year_mapping_id=${selectedMapping}` : '#'"
                            :class="!selectedMapping ? 'opacity-50 pointer-events-none' : ''"
                            class="px-4 py-2.5 text-sm bg-emerald-600 text-white hover:bg-emerald-700 rounded font-bold shadow whitespace-nowrap">
                                Export Excel
                            </a>

                            <input type="file" x-ref="importFile" accept=".xlsx,.xls,.csv" class="hidden" @change="importPeserta($event)">
                            <button type="button" @click="$refs.importFile.click()" :disabled="!selectedMapping || isImporting"
                                    class="px-4 py-2.5 text-sm bg-amber-500 text-white hover:bg-amber-600 rounded font-bold shadow whitespace-nowrap disabled:opacity-50">
                                <span x-text="isImporting ? 'Mengimport...' : 'Import Excel'"></span>
                            </button>

                            <button type="button" @click="openPesertaModal()" :disabled="!selectedMapping"
                                    class="px-4 py-2.5 text-sm bg-blue-600 text-white hover:bg-blue-700 rounded font-bold shadow whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                                + Tambah Peserta
                            </button>

                            <button type="button" @click="deleteAllPeserta()" :disabled="!selectedMapping || peserta.length === 0 || isDeletingAll"
                                    class="px-4 py-2.5 text-sm bg-red-600 text-white hover:bg-red-700 rounded font-bold shadow whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-text="isDeletingAll ? 'Menghapus...' : 'Hapus Semua'"></span>
                            </button>
                        </div>
                    </div>

                    <div x-show="importResult.rows.length && !importResult.open" x-cloak
                         class="w-full mb-3 p-3 rounded-lg bg-amber-50 text-amber-800 flex flex-wrap items-center justify-between gap-2">
                        <button type="button" @click="importResult.open = true"
                                class="text-sm font-bold text-left hover:underline">
                            ⚠️ <span x-text="importResult.rows.length"></span> baris import belum diperbaiki. Klik untuk membuka.
                        </button>
                        <button type="button" x-show="importResult.importedIds.length > 0"
                                @click="rollbackImport()" :disabled="importResult.rollingBack"
                                class="px-3 py-1.5 text-xs font-bold rounded bg-red-600 text-white hover:bg-red-700 disabled:opacity-50">
                            <span x-text="importResult.rollingBack ? 'Rollback...' : `Rollback Import (${importResult.importedIds.length})`"></span>
                        </button>
                    </div>

                    <div x-show="!importResult.rows.length && importResult.importedIds.length > 0 && !importResult.open" x-cloak
                         class="w-full mb-3 p-3 rounded-lg bg-emerald-50 text-emerald-800 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-semibold">
                            ✓ Terakhir mengimport <span class="font-bold" x-text="importResult.importedIds.length"></span> peserta.
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="rollbackImport()" :disabled="importResult.rollingBack"
                                    class="px-3 py-1.5 text-xs font-bold rounded bg-red-600 text-white hover:bg-red-700 disabled:opacity-50">
                                <span x-text="importResult.rollingBack ? 'Rollback...' : `Rollback Import (${importResult.importedIds.length})`"></span>
                            </button>
                            <button type="button" @click="resetImportResult()"
                                    class="px-2 py-1 text-xs font-bold text-emerald-700 hover:bg-emerald-100 rounded">
                                Tutup
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scroll border border-slate-200 rounded-lg">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">
                                <tr>
                                    <th class="px-4 py-3 w-12">No</th>
                                    <th class="px-4 py-3">Nama</th>
                                    <th class="px-4 py-3">Email</th>
                                    <th class="px-4 py-3">No HP</th>
                                    <th class="px-4 py-3">Domisili</th>
                                    <th class="px-4 py-3">Perusahaan</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Sales</th>
                                    <th class="px-4 py-3">Info</th>
                                    <th class="px-4 py-3">Paket</th>
                                    <th class="px-4 py-3 w-32 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr x-show="isLoadingPeserta">
                                    <td colspan="11" class="px-4 py-8 text-center text-slate-400 animate-pulse">Memuat data...</td>
                                </tr>
                                <tr x-show="!isLoadingPeserta && filteredPeserta.length === 0">
                                    <td colspan="11" class="px-4 py-8 text-center text-slate-400">Belum ada data peserta.</td>
                                </tr>

                                <template x-for="(p, idx) in paginatedPeserta" :key="p.id">
                                    <tr class="border-t border-slate-100 hover:bg-slate-50">
                                        <td class="px-4 py-3 text-slate-400" x-text="pageFrom + idx"></td>
                                        <td class="px-4 py-3 font-semibold text-slate-800">
                                            <span x-text="p.nama_peserta"></span>
                                            <span x-show="p.checked === false"
                                                  class="ml-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800">Belum diperiksa</span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.email_peserta"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.no_hp || '-'"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.domisili || '-'"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.perusahaan_nama || p.nama_perusahaan || (p.id_perusahaan ? ('ID ' + p.id_perusahaan) : '-')"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.kategori_perusahaan || '-'"></td>
                                        <td class="px-4 py-3 text-slate-600"
                                            x-text="p.id_sales ? (p.id_sales + (p.sales_nama ? ' - ' + p.sales_nama : '')) : '-'"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.info || '-'"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="p.paket || '-'"></td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <button type="button" @click="openPesertaModal(p)" class="text-xs font-bold text-blue-600 hover:underline mr-3">Edit</button>
                                            <button type="button" @click="deletePeserta(p)" class="text-xs font-bold text-red-600 hover:underline">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mt-4">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span>
                                Menampilkan
                                <span class="font-bold" x-text="pageFrom"></span>-<span class="font-bold" x-text="pageTo"></span>
                                dari <span class="font-bold" x-text="filteredPeserta.length"></span> peserta
                            </span>
                            <select x-model.number="perPage" @change="page = 1"
                                    class="border border-slate-300 rounded p-1 text-xs bg-white outline-none">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                            <span>per halaman</span>
                        </div>

                        <div class="flex items-center gap-1" x-show="totalPages > 1">
                            <button type="button" @click="goToPage(page - 1)" :disabled="page === 1"
                                    class="px-3 py-1.5 text-xs font-bold rounded border border-slate-300 bg-white text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed">
                                &laquo;
                            </button>

                            <template x-for="n in pageNumbers" :key="n">
                                <button type="button" @click="goToPage(n)"
                                        :class="n === page ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-100'"
                                        class="px-3 py-1.5 text-xs font-bold rounded border" x-text="n"></button>
                            </template>

                            <button type="button" @click="goToPage(page + 1)" :disabled="page === totalPages"
                                    class="px-3 py-1.5 text-xs font-bold rounded border border-slate-300 bg-white text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed">
                                &raquo;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div x-show="modals.daily.open" x-cloak
         class="fixed inset-0 z-[2000] flex items-center justify-center bg-black/60 backdrop-blur-sm" x-transition>
        <div class="bg-white w-full max-w-md rounded-lg shadow-2xl overflow-hidden p-6" @click.away="modals.daily.open = false">
            <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                <span class="bg-blue-100 text-blue-600 p-1 rounded">📅</span>
                Aktivitas Harian
            </h3>
            <div class="mb-4">
                <label class="text-xs font-bold text-slate-500 uppercase">Tanggal</label>
                <div class="text-sm font-bold text-slate-800" x-text="formatDate(modals.daily.date)"></div>
            </div>
            <div class="mb-4">
                <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Rincian Kegiatan</label>
                <textarea x-model="modals.daily.content" class="w-full h-32 border border-slate-300 rounded p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Isi kegiatan..."></textarea>
                <p class="text-[10px] text-slate-400 mt-1">* Kosongkan dan simpan untuk menghapus.</p>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="modals.daily.open = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded">Batal</button>
                <button type="button" @click="saveDailyItem()" class="px-4 py-2 text-sm bg-blue-600 text-white hover:bg-blue-700 rounded font-bold shadow">
                    <span x-show="!isLoading">Simpan</span>
                    <span x-show="isLoading">...</span>
                </button>
            </div>
        </div>
    </div>

    <div x-show="modals.peserta.open" x-cloak
         class="fixed inset-0 z-[2000] overflow-y-auto bg-black/60 backdrop-blur-sm" x-transition>
        <div class="flex min-h-full items-center justify-center p-4">
            <div id="modal-peserta" class="relative bg-white w-full max-w-lg rounded-lg shadow-2xl p-6" @click.away="modals.peserta.open = false">
                <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <span class="bg-blue-100 text-blue-600 p-1 rounded">👤</span>
                    <span x-text="modals.peserta.id ? 'Edit Peserta' : 'Tambah Peserta'"></span>
                </h3>

                <div class="space-y-3 mb-4">
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Nama Peserta *</label>
                        <input type="text" x-model="modals.peserta.form.nama_peserta"
                               class="w-full border border-slate-300 rounded p-2.5 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Email *</label>
                        <input type="email" x-model="modals.peserta.form.email_peserta"
                               class="w-full border border-slate-300 rounded p-2.5 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">No HP</label>
                            <input type="text" x-model="modals.peserta.form.no_hp"
                                   class="w-full border border-slate-300 rounded p-2.5 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                        <div class="min-w-0">
                            <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Domisili</label>
                            <input type="text" x-model="modals.peserta.form.domisili"
                                   class="w-full border border-slate-300 rounded p-2.5 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Perusahaan</label>
                        <select id="peserta-perusahaan" class="w-full"></select>
                        <p class="text-[10px] text-slate-400 mt-1">* Pilih dari daftar atau ketik nama manual lalu tekan Enter.</p>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Kategori Perusahaan</label>
                        <input type="text" readonly tabindex="-1" :value="modals.peserta.kategori || '-'"
                               class="w-full border border-slate-200 rounded p-2.5 text-sm bg-gray-100 text-slate-500 cursor-not-allowed outline-none">
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Sales</label>
                        <select x-model="modals.peserta.form.id_sales"
                                class="w-full border border-slate-300 rounded p-2.5 text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="">- Tidak ada -</option>
                            <template x-for="s in salesList" :key="s.kode">
                                <option :value="s.kode" x-text="s.kode === s.nama ? s.kode : (s.kode + ' - ' + s.nama)"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Info</label>
                            <select id="peserta-info" class="w-full"></select>
                        </div>
                        <div class="min-w-0">
                            <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Paket</label>
                            <select id="peserta-paket" class="w-full"></select>
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400">* Info dan Paket: pilih dari daftar atau ketik sendiri lalu tekan Enter.</p>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="modals.peserta.open = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded">Batal</button>
                    <button type="button" @click="savePeserta()" :disabled="isSavingPeserta"
                            class="px-4 py-2 text-sm bg-blue-600 text-white hover:bg-blue-700 rounded font-bold shadow disabled:opacity-60">
                        <span x-show="!isSavingPeserta">Simpan</span>
                        <span x-show="isSavingPeserta">...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Perbaikan hasil import -->
    <div x-show="importResult.open" x-cloak class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-black/60">
        <div id="modal-import" class="relative flex flex-col w-full max-w-4xl max-h-[90vh] bg-white rounded-xl shadow-2xl">
            <div class="p-5 border-b border-slate-200">
                <h3 class="text-lg font-bold">Periksa Hasil Import</h3>
                <p class="text-sm text-slate-500">
                    <template x-if="importResult.imported > 0">
                        <span>
                            <span x-text="importResult.imported"></span> berhasil diimport,
                        </span>
                    </template>
                    <span x-text="importResult.rows.length"></span> baris perlu diperiksa.
                </p>
            </div>

            <div class="flex-1 overflow-y-auto custom-scroll p-5 space-y-4">
                <template x-for="row in importResult.rows" :key="importResult.key + '-' + row.line">
                    <div class="p-4 rounded-lg border border-slate-200" @input="row.dirty = true" @change="row.dirty = true">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-sm font-bold" x-text="'Baris ' + row.line"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="row.status === 'skipped' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'"
                                  x-text="row.status === 'skipped' ? 'Belum tersimpan' : 'Tersimpan, belum lengkap'"></span>
                        </div>
                        <template x-for="m in row.messages">
                            <p class="text-xs text-red-600" x-text="'• ' + m"></p>
                        </template>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                            <label class="text-xs font-bold text-slate-500">Nama
                                <input x-model="row.data.nama_peserta" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-slate-500">Email
                                <input type="email" x-model="row.data.email_peserta" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-slate-500">No HP
                                <input x-model="row.data.no_hp" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-slate-500">Domisili
                                <input x-model="row.data.domisili" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-slate-500">Info
                                <input x-model="row.data.info" list="list-info" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm">
                            </label>
                            <label class="text-xs font-bold text-slate-500">Paket
                                <input x-model="row.data.paket" list="list-paket" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm">
                            </label>
                            <div class="md:col-span-2 min-w-0">
                                <div class="text-xs font-bold text-slate-500 mb-1">
                                    Perusahaan
                                    <span class="font-normal" x-show="row.perusahaan_file" x-text="'(di file: ' + row.perusahaan_file + ')'"></span>
                                </div>
                                <select class="w-full" x-init="$nextTick(() => initRowPerusahaan($el, row))"></select>
                                <p class="text-[10px] text-slate-400 mt-1">* Pilih dari daftar atau ketik nama perusahaan manual lalu tekan Enter.</p>
                            </div>
                            <label class="text-xs font-bold text-slate-500">Sales
                                <select x-model="row.data.id_sales" class="w-full mt-1 border border-slate-300 rounded p-2 text-sm bg-white">
                                    <option value="">- Tidak ada -</option>
                                    <template x-for="s in salesList" :key="s.kode">
                                        <option :value="s.kode" :selected="s.kode === row.data.id_sales" x-text="s.kode === s.nama ? s.kode : (s.kode + ' - ' + s.nama)"></option>
                                    </template>
                                </select>
                            </label>
                        </div>

                        <p class="mt-2 text-xs font-bold text-red-600" x-show="row.error" x-text="row.error"></p>

                        <div class="flex justify-end gap-2 mt-3">
                            <button type="button" @click="dismissImportRow(row)" class="px-3 py-1.5 text-xs rounded text-slate-600 bg-slate-100"
                                    x-text="row.status === 'skipped' ? 'Abaikan' : 'Biarkan'"></button>
                            <button type="button" @click="saveImportRow(row)" :disabled="row.saving || importResult.saving"
                                    class="px-3 py-1.5 text-xs font-bold rounded bg-blue-600 text-white disabled:opacity-50">Simpan</button>
                        </div>
                    </div>
                </template>
            </div>

            <datalist id="list-info"><template x-for="o in infoOptions"><option :value="o"></option></template></datalist>
            <datalist id="list-paket"><template x-for="o in paketOptions"><option :value="o"></option></template></datalist>

            <div class="flex flex-wrap items-center justify-between gap-2 p-4 border-t border-slate-200">
                <div>
                    <button type="button" x-show="importResult.importedIds.length > 0"
                            @click="rollbackImport()" :disabled="importResult.rollingBack || importResult.saving"
                            class="px-4 py-2 text-sm font-bold rounded bg-red-600 text-white hover:bg-red-700 disabled:opacity-50">
                        <span x-text="importResult.rollingBack ? 'Rollback...' : `Rollback Import (${importResult.importedIds.length} data)`"></span>
                    </button>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="importResult.open = false" class="px-4 py-2 text-sm rounded text-slate-600 bg-slate-100">Tutup</button>
                    <button type="button" @click="saveAllImportRows()" :disabled="importResult.saving || importResult.rollingBack || !importResult.rows.some(r => r.dirty)"
                            class="px-4 py-2 text-sm font-bold rounded bg-blue-600 text-white disabled:opacity-50">
                        Simpan semua yang diperbaiki
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Konfirmasi -->
    <div x-show="confirmBox.open" x-cloak class="fixed inset-0 z-[2100] flex items-center justify-center p-4 bg-black/60">
        <div class="w-full max-w-sm p-6 text-center bg-white rounded-xl shadow-2xl">
            <div class="text-3xl mb-2">🗑️</div>
            <p class="text-sm font-semibold mb-5" x-text="confirmBox.message"></p>
            <div class="flex justify-center gap-2">
                <button type="button" @click="answerConfirm(false)" class="px-4 py-2 text-sm rounded bg-slate-100">Batal</button>
                <button type="button" @click="answerConfirm(true)" class="px-4 py-2 text-sm font-bold rounded bg-red-600 text-white" x-text="confirmBox.confirmText || 'Hapus'"></button>
            </div>
        </div>
    </div>

    <!-- Toast -->
    <div class="fixed top-4 right-4 z-[2200] w-80 space-y-2">
        <template x-for="t in toasts" :key="t.id">
            <div class="p-3 text-sm font-semibold text-white rounded-lg shadow-lg"
                 :class="t.type === 'success' ? 'bg-emerald-600' : 'bg-red-600'"
                 x-text="(t.type === 'success' ? '✓ ' : '✕ ') + t.message"></div>
        </template>
    </div>
</div>

<script>
    function webinarApp(config = {}) {
        return {
            canEditTimeline: config.canEditTimeline ?? false,
            canManageMaster: config.canManageMaster ?? false,
            canUpdateChecklist: config.canUpdateChecklist ?? false,
            isLoading: false,
            isLoadingChecklist: false,
            checklists: [],

            tab: 'timeline',
            pesertaUrl: config.pesertaUrl ?? '',
            webinars: [],
            salesList: [],
            infoOptions: [],
            paketOptions: [],
            selectedMapping: '',
            metaLoaded: false,
            peserta: [],
            isLoadingPeserta: false,
            isSavingPeserta: false,
            isImporting: false,
            isDeletingAll: false,
            search: '',
            page: 1,
            perPage: 10,
            toasts: [],
            confirmBox: { open: false, message: '', confirmText: 'Hapus', resolve: null },
            importResult: { open: false, key: 0, imported: 0, importedIds: [], mappingId: '', rows: [], saving: false, rollingBack: false },

            modals: {
                daily: { open: false, date: null, content: '', mappingId: null },
                event: { open: false, mappingId: null, monthName: '', form: { title: '', speaker: '', desc: '' } },
                peserta: {
                    open: false,
                    id: null,
                    kategori: '',
                    form: { nama_peserta: '', email_peserta: '', no_hp: '', domisili: '', id_perusahaan: '', nama_perusahaan: '', id_sales: '', info: '', paket: '' }
                }
            },

            get selectedWebinarLabel() {
                const w = this.webinars.find(item => String(item.id) === String(this.selectedMapping));
                return w ? w.label : 'webinar ini';
            },

            get progressPercent() {
                if (this.checklists.length === 0) return 0;
                return Math.round((this.checklists.filter(i => i.is_checked).length / this.checklists.length) * 100);
            },
            get groupedChecklists() {
                const groups = {};
                this.checklists.forEach(item => {
                    const cat = item.todo.category || 'Lainnya';
                    if (!groups[cat]) groups[cat] = [];
                    groups[cat].push(item);
                });
                return groups;
            },
            get filteredPeserta() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.peserta;
                return this.peserta.filter(p =>
                    (p.nama_peserta || '').toLowerCase().includes(q) ||
                    (p.email_peserta || '').toLowerCase().includes(q) ||
                    (p.perusahaan_nama || '').toLowerCase().includes(q)
                );
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredPeserta.length / this.perPage));
            },
            get paginatedPeserta() {
                const start = (this.page - 1) * this.perPage;
                return this.filteredPeserta.slice(start, start + this.perPage);
            },
            get pageFrom() {
                return this.filteredPeserta.length === 0 ? 0 : (this.page - 1) * this.perPage + 1;
            },
            get pageTo() {
                return Math.min(this.page * this.perPage, this.filteredPeserta.length);
            },
            get pageNumbers() {
                const total = this.totalPages;
                const end = Math.min(total, Math.max(1, this.page - 2) + 4);
                const start = Math.max(1, end - 4);
                const pages = [];
                for (let i = start; i <= end; i++) pages.push(i);
                return pages;
            },
            goToPage(n) {
                this.page = Math.min(Math.max(1, n), this.totalPages);
            },

            async switchTab(name) {
                this.tab = name;
                if (name === 'peserta' && !this.metaLoaded) {
                    await this.loadMeta();
                    await this.loadPeserta();
                }
            },

            async pesertaRequest(url, method, body) {
                const res = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: body ? JSON.stringify(body) : undefined
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(firstError || data.message || 'Terjadi kesalahan sistem');
                }
                return data;
            },
            async loadMeta() {
                this.isLoadingPeserta = true;
                try {
                    const data = await this.pesertaRequest(`${this.pesertaUrl}/meta`, 'GET');
                    this.webinars = data.webinars;
                    this.salesList = data.sales;
                    this.infoOptions = data.info_options;
                    this.paketOptions = data.paket_options;
                    await this.$nextTick();
                    this.selectedMapping = data.default_mapping_id ?? '';
                    this.metaLoaded = true;
                } catch (e) {
                    this.notify('Gagal memuat data webinar: ' + e.message);
                } finally {
                    this.isLoadingPeserta = false;
                }
            },
            async refreshChoiceOptions() {
                try {
                    const data = await this.pesertaRequest(`${this.pesertaUrl}/meta`, 'GET');
                    this.infoOptions = data.info_options;
                    this.paketOptions = data.paket_options;
                } catch (e) {
                    console.error(e);
                }
            },
            async loadPeserta(preserveLiveImport = false) {
                if (!this.selectedMapping) { this.peserta = []; return; }
                this.isLoadingPeserta = true;
                try {
                    this.peserta = await this.pesertaRequest(
                        `${this.pesertaUrl}?year_mapping_id=${this.selectedMapping}`, 'GET'
                    );
                    if (this.page > this.totalPages) this.page = this.totalPages;
                    if (!preserveLiveImport) {
                        this.syncUncheckedRows();
                    }
                } catch (e) {
                    this.notify('Gagal memuat peserta: ' + e.message);
                } finally {
                    this.isLoadingPeserta = false;
                }
            },
            syncUncheckedRows() {
                const unchecked = this.peserta.filter(p => p.checked === false);
                if (!unchecked.length) {
                    this.resetImportResult();
                    return;
                }

                this.importResult = {
                    open: false,
                    key: Date.now(),
                    imported: 0,
                    importedIds: [],
                    mappingId: this.selectedMapping,
                    saving: false,
                    rollingBack: false,
                    rows: unchecked.map((p, i) => ({
                        line: 'Data #' + (i + 1),
                        status: 'warning',
                        id: p.id,
                        messages: p.unchecked_messages?.length ? p.unchecked_messages : ['Data import belum selesai diperiksa.'],
                        perusahaan_file: p.nama_perusahaan || '',
                        perusahaan_label: p.id_perusahaan
                            ? (p.perusahaan_label || p.perusahaan_nama || ('ID ' + p.id_perusahaan))
                            : (p.nama_perusahaan || ''),
                        sales_file: '',
                        dirty: false,
                        saving: false,
                        error: '',
                        data: {
                            nama_peserta: p.nama_peserta,
                            email_peserta: p.email_peserta,
                            no_hp: p.no_hp || '',
                            domisili: p.domisili || '',
                            id_perusahaan: p.id_perusahaan || '',
                            nama_perusahaan: p.nama_perusahaan || '',
                            id_sales: p.id_sales || '',
                            info: p.info || '',
                            paket: p.paket || ''
                        }
                    }))
                };
            },
            async importPeserta(event) {
                const file = event.target.files[0];
                if (!file) return;

                const body = new FormData();
                body.append('file', file);
                body.append('year_mapping_id', this.selectedMapping);
                this.isImporting = true;

                try {
                    const res = await fetch(`${this.pesertaUrl}/import`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Terjadi kesalahan sistem'));
                    }

                    this.handleImportResult(data, body.get('year_mapping_id'));

                    await this.loadPeserta(true);
                    this.refreshChoiceOptions();
                } catch (e) {
                    this.notify('Gagal import: ' + e.message);
                } finally {
                    this.isImporting = false;
                    event.target.value = '';
                }
            },
                        notify(message, type = 'error') {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message, type });
                setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 5000);
            },
            askConfirm(message, confirmText = 'Hapus') {
                return new Promise(resolve => this.confirmBox = { open: true, message, confirmText, resolve });
            },
            answerConfirm(yes) {
                this.confirmBox.open = false;
                this.confirmBox.resolve(yes);
            },
            resetImportResult() {
                this.importResult = { open: false, key: 0, imported: 0, importedIds: [], mappingId: '', rows: [], saving: false, rollingBack: false };
            },
            handleImportResult(data, mappingId) {
                data.issues.forEach(r => {
                    const code = r.data.id_sales;
                    if (code && !this.salesList.some(s => s.kode === code)) {
                        this.salesList.push({ kode: code, nama: code });
                    }
                });

                this.importResult = {
                    open: data.issues.length > 0,
                    key: Date.now(),
                    imported: data.imported,
                    importedIds: Array.isArray(data.imported_ids) ? data.imported_ids : [],
                    mappingId,
                    saving: false,
                    rollingBack: false,
                    rows: data.issues.map(r => ({ ...r, dirty: false, saving: false, error: '' }))
                };

                this.notify(`${data.imported} peserta berhasil diimport.`, 'success');
            },
            async rollbackImport() {
                if (this.importResult.rollingBack || !this.importResult.importedIds.length) return;
                const total = this.importResult.importedIds.length;
                if (!await this.askConfirm(`Rollback import akan menghapus semua ${total} data peserta yang diimport pada sesi ini. Lanjutkan?`, 'Ya, Rollback')) {
                    return;
                }

                this.importResult.rollingBack = true;
                try {
                    const res = await this.pesertaRequest(`${this.pesertaUrl}/import/rollback`, 'POST', {
                        year_mapping_id: this.importResult.mappingId,
                        ids: this.importResult.importedIds
                    });
                    this.resetImportResult();
                    this.notify(`${res.deleted ?? total} peserta hasil import berhasil di-rollback.`, 'success');
                    await this.loadPeserta();
                    this.refreshChoiceOptions();
                } catch (e) {
                    this.notify('Gagal rollback import: ' + e.message);
                } finally {
                    this.importResult.rollingBack = false;
                }
            },
            buildPerusahaanSelect2($sel, dropdownParent, initial, onSelect, onClear, useLabel = false) {
                const $ = window.jQuery;
                if (!$sel.length || !$.fn.select2) {
                    console.error('jQuery / Select2 belum termuat');
                    return;
                }
                if ($sel.data('select2')) $sel.select2('destroy');
                $sel.off('.perusahaanSelect');

                $sel.empty().append(new Option('', '', false, false));
                if (initial.id_perusahaan) {
                    $sel.append(new Option(initial.label || ('ID ' + initial.id_perusahaan), initial.id_perusahaan, true, true));
                } else if (initial.nama_perusahaan) {
                    $sel.append(new Option(initial.nama_perusahaan, 'manual:' + initial.nama_perusahaan, true, true));
                }

                $sel.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Cari atau ketik perusahaan...',
                    allowClear: true,
                    tags: true,
                    dropdownParent,
                    ajax: {
                        url: `${this.pesertaUrl}/perusahaan`,
                        dataType: 'json',
                        delay: 250,
                        data: params => ({ q: params.term || '', page: params.page || 1 }),
                        processResults: data => ({
                            results: data.results.map(item => ({
                                ...item,
                                rawText: item.text,
                                text: useLabel ? (item.label || item.text) : (item.manual ? item.label : item.text)
                            })),
                            pagination: { more: data.more }
                        })
                    },
                    createTag: params => {
                        const term = (params.term || '').trim().replace(/\s+/g, ' ');
                        if (term === '') return null;
                        const exists = $sel.find('option').toArray().some(o => {
                            const txt = (o.text || '').trim().toLowerCase();
                            return txt === term.toLowerCase();
                        });
                        if (exists) return null;
                        return {
                            id: 'manual:' + term,
                            text: term,
                            rawText: term,
                            kategori: null,
                            manual: true
                        };
                    }
                });

                $sel.on('select2:select.perusahaanSelect', e => {
                    const item = e.params.data;
                    const idStr = String(item.id || '');
                    if (idStr.startsWith('manual:')) {
                        const manualName = (item.rawText || idStr.slice(7)).trim();
                        onSelect({
                            id_perusahaan: '',
                            nama_perusahaan: manualName,
                            label: manualName,
                            kategori: null
                        });
                    } else {
                        onSelect({
                            id_perusahaan: item.id,
                            nama_perusahaan: '',
                            label: item.label || item.text,
                            kategori: item.kategori || '-'
                        });
                    }
                });
                $sel.on('select2:clear.perusahaanSelect', () => onClear());
            },
            initRowPerusahaan(el, row) {
                this.buildPerusahaanSelect2(
                    window.jQuery(el),
                    window.jQuery('#modal-import'),
                    {
                        id_perusahaan: row.data.id_perusahaan,
                        nama_perusahaan: row.data.nama_perusahaan,
                        label: row.perusahaan_label || row.perusahaan_file
                    },
                    selected => {
                        row.data.id_perusahaan = selected.id_perusahaan;
                        row.data.nama_perusahaan = selected.nama_perusahaan;
                        row.perusahaan_label = selected.label;
                        row.dirty = true;
                    },
                    () => {
                        row.data.id_perusahaan = '';
                        row.data.nama_perusahaan = '';
                        row.perusahaan_label = '';
                        row.dirty = true;
                    },
                    true
                );
            },
            removeImportRow(row) {
                this.importResult.rows = this.importResult.rows.filter(r => r.line !== row.line);
                if (!this.importResult.rows.length) this.importResult.open = false;
            },
            async dismissImportRow(row) {
                if (row.id) {
                    try {
                        await this.pesertaRequest(`${this.pesertaUrl}/${row.id}/check`, 'PATCH');
                        const target = this.peserta.find(p => p.id === row.id);
                        if (target) target.checked = true;
                    } catch (e) {
                        row.error = e.message;
                        return;
                    }
                }
                this.removeImportRow(row);
            },
            async saveImportRow(row, reload = true) {
                if (row.saving) return false;
                row.saving = true;
                row.error = '';
                try {
                    if (row.id) {
                        await this.pesertaRequest(`${this.pesertaUrl}/${row.id}`, 'PUT', row.data);
                    } else {
                        const res = await this.pesertaRequest(this.pesertaUrl, 'POST', {
                            ...row.data,
                            year_mapping_id: this.importResult.mappingId
                        });
                        if (res.data && res.data.id && !this.importResult.importedIds.includes(res.data.id)) {
                            this.importResult.importedIds.push(res.data.id);
                        }
                    }
                    this.removeImportRow(row);
                    if (reload) {
                        this.notify('Data berhasil disimpan.', 'success');
                        await this.loadPeserta(true);
                        this.refreshChoiceOptions();
                    }
                    return true;
                } catch (e) {
                    row.error = e.message;
                    return false;
                } finally {
                    row.saving = false;
                }
            },
            async saveAllImportRows() {
                this.importResult.saving = true;
                let saved = 0, failed = 0;
                for (const row of this.importResult.rows.filter(r => r.dirty)) {
                    (await this.saveImportRow(row, false)) ? saved++ : failed++;
                }
                this.importResult.saving = false;
                this.notify(`${saved} data disimpan${failed ? `, ${failed} masih perlu diperbaiki` : ''}.`, failed ? 'error' : 'success');
                await this.loadPeserta(true);
                this.refreshChoiceOptions();
            },
            openPesertaModal(row = null) {
                if (row && row.id_sales && !this.salesList.some(s => s.kode === row.id_sales)) {
                    this.salesList.push({ kode: row.id_sales, nama: row.sales_nama || '(tidak aktif)' });
                }

                this.modals.peserta.id = row ? row.id : null;
                this.modals.peserta.kategori = row && row.id_perusahaan
                    ? (row.kategori_perusahaan || '-')
                    : (row && row.nama_perusahaan ? '-' : 'Personal');
                this.modals.peserta.form = {
                    nama_peserta: row ? row.nama_peserta : '',
                    email_peserta: row ? row.email_peserta : '',
                    no_hp: row ? (row.no_hp || '') : '',
                    domisili: row ? (row.domisili || '') : '',
                    id_perusahaan: row ? (row.id_perusahaan || '') : '',
                    nama_perusahaan: row ? (row.nama_perusahaan || '') : '',
                    id_sales: row ? (row.id_sales || '') : '',
                    info: row ? (row.info || '') : '',
                    paket: row ? (row.paket || '') : ''
                };
                this.modals.peserta.open = true;

                this.$nextTick(() => {
                    this.initPerusahaanSelect(row);
                    this.initTagSelect('#peserta-info', this.infoOptions, this.modals.peserta.form.info, 'info');
                    this.initTagSelect('#peserta-paket', this.paketOptions, this.modals.peserta.form.paket, 'paket');
                });
            },
            initPerusahaanSelect(row) {
                this.buildPerusahaanSelect2(
                    window.jQuery('#peserta-perusahaan'),
                    window.jQuery('#modal-peserta'),
                    {
                        id_perusahaan: row ? row.id_perusahaan : '',
                        nama_perusahaan: row ? row.nama_perusahaan : '',
                        label: row && row.id_perusahaan ? (row.perusahaan_nama || ('ID ' + row.id_perusahaan)) : ''
                    },
                    selected => {
                        this.modals.peserta.form.id_perusahaan = selected.id_perusahaan;
                        this.modals.peserta.form.nama_perusahaan = selected.nama_perusahaan;
                        this.modals.peserta.kategori = selected.nama_perusahaan ? '-' : (selected.kategori || '-');
                    },
                    () => {
                        this.modals.peserta.form.id_perusahaan = '';
                        this.modals.peserta.form.nama_perusahaan = '';
                        this.modals.peserta.kategori = 'Personal';
                    },
                    false
                );
            },
            initTagSelect(selector, options, current, field) {
                const $ = window.jQuery;
                const $sel = $(selector);
                if (!$sel.length || !$.fn.select2) {
                    console.error('jQuery / Select2 belum termuat');
                    return;
                }
                if ($sel.data('select2')) $sel.select2('destroy');
                $sel.off('.peserta');

                $sel.empty().append(new Option('', '', false, false));

                const seen = new Set();
                const addOption = v => {
                    const key = String(v || '').trim().toLowerCase();
                    if (!key || seen.has(key)) return;
                    seen.add(key);
                    $sel.append(new Option(v, v, false, false));
                };
                options.forEach(addOption);
                if (current) addOption(current);

                const match = $sel.find('option').toArray()
                    .find(o => o.value.toLowerCase() === (current || '').toLowerCase());
                $sel.val(match ? match.value : '');

                $sel.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Pilih / ketik sendiri...',
                    allowClear: true,
                    tags: true,
                    dropdownParent: $('#modal-peserta'),
                    createTag: params => {
                        const term = (params.term || '').trim().replace(/\s+/g, ' ');
                        if (term === '') return null;
                        const exists = $sel.find('option').toArray()
                            .some(o => o.value.toLowerCase() === term.toLowerCase());
                        return exists ? null : { id: term, text: term };
                    }
                });

                $sel.on('change.peserta', () => {
                    this.modals.peserta.form[field] = $sel.val() || '';
                });
            },
            async savePeserta() {
                if (this.isSavingPeserta) return;
                this.isSavingPeserta = true;
                try {
                    const id = this.modals.peserta.id;
                    if (id) {
                        await this.pesertaRequest(`${this.pesertaUrl}/${id}`, 'PUT', this.modals.peserta.form);
                    } else {
                        await this.pesertaRequest(this.pesertaUrl, 'POST', {
                            ...this.modals.peserta.form,
                            year_mapping_id: this.selectedMapping
                        });
                    }
                    this.modals.peserta.open = false;
                    await this.loadPeserta();
                    this.refreshChoiceOptions();
                } catch (e) {
                    this.notify('Gagal menyimpan: ' + e.message);
                } finally {
                    this.isSavingPeserta = false;
                }
            },
            async deletePeserta(row) {
                if (!await this.askConfirm(`Hapus peserta "${row.nama_peserta}"?`)) return;
                try {
                    await this.pesertaRequest(`${this.pesertaUrl}/${row.id}`, 'DELETE');
                    this.importResult.rows = this.importResult.rows.filter(r => r.id !== row.id);
                    this.importResult.importedIds = this.importResult.importedIds.filter(id => id !== row.id);
                    const hasLiveImport = this.importResult.importedIds.length > 0 || this.importResult.rows.some(r => !r.id);
                    await this.loadPeserta(hasLiveImport);
                    this.refreshChoiceOptions();
                } catch (e) {
                    this.notify('Gagal menghapus: ' + e.message);
                }
            },
            async deleteAllPeserta() {
                if (!this.selectedMapping || !this.peserta.length || this.isDeletingAll) return;
                if (!await this.askConfirm(`Hapus semua ${this.peserta.length} data peserta pada "${this.selectedWebinarLabel}"?`, 'Ya, Hapus Semua')) {
                    return;
                }

                this.isDeletingAll = true;
                try {
                    const res = await this.pesertaRequest(`${this.pesertaUrl}/all`, 'DELETE', {
                        year_mapping_id: this.selectedMapping
                    });
                    this.resetImportResult();
                    this.page = 1;
                    this.notify(`${res.deleted ?? 0} peserta berhasil dihapus.`, 'success');
                    await this.loadPeserta();
                    this.refreshChoiceOptions();
                } catch (e) {
                    this.notify('Gagal menghapus semua peserta: ' + e.message);
                } finally {
                    this.isDeletingAll = false;
                }
            },

            openDailyModal(date, mappingId, content) {
                if (!this.canEditTimeline) return;
                this.modals.daily.date = date;
                this.modals.daily.mappingId = mappingId;
                this.modals.daily.content = content || '';
                this.modals.daily.open = true;
            },
            async saveDailyItem() {
                if (this.isLoading || !this.canEditTimeline) return;
                this.isLoading = true;

                try {
                    const response = await fetch('/api/timeline-item', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            item_date: this.modals.daily.date,
                            year_mapping_id: this.modals.daily.mappingId,
                            content: this.modals.daily.content
                        })
                    });

                    if (response.ok) {
                        window.location.reload();
                    } else {
                        const error = await response.json();
                        this.notify('Gagal menyimpan: ' + (error.message || 'Terjadi kesalahan sistem'));
                    }
                } catch (e) {
                    console.error(e);
                    this.notify('Koneksi gagal');
                } finally {
                    this.isLoading = false;
                }
            },
            openEventModal(mappingId, monthName, eventData, theme, plannedDate, duration) {
                this.modals.event.mappingId = mappingId;
                this.modals.event.monthName = monthName;
                this.modals.event.open = true;
                this.modals.event.form.theme = theme;
                this.modals.event.form.planned_date = plannedDate;
                this.modals.event.form.duration = duration;
                this.modals.event.form.title = eventData ? eventData.title : '';
                this.modals.event.form.speaker = eventData ? eventData.speaker_name : '';
                this.modals.event.form.desc = eventData ? eventData.description : '';
                this.fetchChecklists(mappingId);
            },
            async saveEventDetails() {
                if (!this.canManageMaster) return;
                const id = this.modals.event.mappingId;
                try {
                    const res = await fetch(`/api/event/${id}/update`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({
                            theme: this.modals.event.form.theme, planned_date: this.modals.event.form.planned_date,
                            duration_minutes: this.modals.event.form.duration, title: this.modals.event.form.title,
                            speaker_name: this.modals.event.form.speaker, description: this.modals.event.form.desc
                        })
                    });
                    if (!res.ok) { this.notify('Gagal menyimpan'); return; }
                    window.location.reload();
                } catch (e) { this.notify('System Error'); }
            },
            async fetchChecklists(mappingId) {
                this.isLoadingChecklist = true;
                try {
                    const res = await fetch(`/api/checklist/${mappingId}`);
                    this.checklists = await res.json();
                } catch (e) { console.error(e); }
                this.isLoadingChecklist = false;
            },
            async toggleChecklist(item) {
                if (!this.canUpdateChecklist) return;
                item.is_checked = !item.is_checked;
                await fetch(`/api/checklist/${item.id}/toggle`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                });
            },
            async updateChecklistDetail(item) {
                if (!this.canUpdateChecklist) return;
                await fetch(`/api/checklist/${item.id}/detail`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ pic: item.pic, notes: item.notes })
                });
            },
            formatDate(dateStr) {
                if (!dateStr) return '';
                return new Date(dateStr).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.Alpine) return;
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js';
        document.head.appendChild(s);
    });
</script>

@endsection