<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use App\Models\Perusahaan;
use App\Models\karyawan;
use App\Models\Peserta;
use App\Models\comment;
use App\Models\Contact;
use App\Models\eksam;
use App\Models\lokasi;
use App\Models\Registrasi;
use App\Models\Nilaifeedback;
use App\Models\Peluang;
use Carbon\CarbonImmutable;
use App\Models\RKM;
use App\Models\SopPerusahaan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PerusahaanController extends Controller
{
    private const SOP_FILTER_CACHE_KEY = 'perusahaan:sop_filter_options';

    private function forgetSopFilterCache(): void
    {
        Cache::forget(self::SOP_FILTER_CACHE_KEY);
    }
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View Perusahaan', ['only' => ['index']]);
        $this->middleware('permission:Create Perusahaan', ['only' => ['create','store']]);
        $this->middleware('permission:Edit Perusahaan', ['only' => ['update','edit']]);
        $this->middleware('permission:Delete Perusahaan', ['only' => ['destroy']]);
        
        $this->middleware('permission:View SOP Perusahaan', ['only' => ['indexSop', 'detailSop']]);
        $this->middleware('permission:Store SOP Perusahaan', ['only' => ['storeSop']]);
        $this->middleware('permission:Update SOP Perusahaan', ['only' => ['updateSop']]);
        $this->middleware('permission:Delete SOP Perusahaan', ['only' => ['deleteSop']]);
    }
    public function index(): View
    {
        return view('perusahaan.index');
    }

    public function getPerusahaanById()
    {
        $jabatan = auth()->user()->jabatan;
        $idSales = auth()->user()->id_sales;
        $q = trim((string) request('q', ''));

        $query = Perusahaan::query()
            ->select(['id', 'nama_perusahaan', 'sales_key', 'lokasi'])
            ->when($q !== '', fn ($builder) => $builder->where('nama_perusahaan', 'LIKE', "%{$q}%"));

        if ($idSales !== 'VN' && !in_array($jabatan, ['Customer Care', 'Admin Holding'], true)) {
            $query->where('sales_key', $idSales);
        }

        return response()->json($query->orderBy('nama_perusahaan')->paginate(20));
    }

    public function create(): View
    {
        $lokasi = lokasi::select(['id', 'lokasi'])->orderBy('lokasi')->get();
        $sales = karyawan::select(['id', 'kode_karyawan', 'nama_lengkap'])->where('jabatan', 'sales')->get();

        return view('perusahaan.create', compact('sales', 'lokasi'));
    }

    /**
     * store
     *
     * @param  mixed $request
     * @return RedirectResponse
     */
    public function store(Request $request)
    {
        // Validate the request
        $this->validate($request, [
            'nama_perusahaan' => 'required',
            'kategori_perusahaan' => 'nullable',
            'lokasi' => 'nullable',
            'sales_key' => 'nullable',
            'status' => 'nullable',
            'npwp' => 'nullable',
            'alamat' => 'nullable',
            'cp' => 'nullable',
            'no_telp' => 'nullable',
            'foto_npwp' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        // Check for existing record with the same data
        $existingRecord = Perusahaan::where('nama_perusahaan', $request->nama_perusahaan)
            ->where('kategori_perusahaan', $request->kategori_perusahaan)
            // ->where('lokasi', $request->lokasi)
            // ->where('sales_key', $request->sales_key)
            // ->where('status', $request->status)
            // ->where('npwp', $request->npwp)
            // ->where('alamat', $request->alamat)
            // ->where('no_telp', $request->no_telp)
            // ->where('cp', $request->cp)
            ->first();
        // return $existingRecord;
        // If a record exists, return an error response
        if ($existingRecord) {
            return redirect()->back()->withErrors(['error' => 'Data ini duplikat! Mohon cari dan edit jika ingin diubah.']);
        }

        // Handle file upload for 'foto_npwp'
        $filename = null;
        if ($request->hasFile('foto_npwp')) {
            $file = $request->file('foto_npwp');
            $extension = $file->getClientOriginalExtension();
            $filename = $request->nama_perusahaan . '_npwp.' . $extension;
            $file->storeAs('public/npwp', $filename);
        }

        // Create a new record
        Perusahaan::create([
            'nama_perusahaan' => $request->nama_perusahaan,
            'kategori_perusahaan' => $request->kategori_perusahaan,
            'lokasi' => $request->lokasi,
            'sales_key' => $request->sales_key,
            'status' => $request->status,
            'npwp' => $request->npwp,
            'alamat' => $request->alamat,
            'no_telp' => $request->no_telp,
            'cp' => $request->cp,
            'foto_npwp' => $filename,
        ]);

        $this->forgetSopFilterCache();

        // Redirect with success message
        return redirect()->route('perusahaan.index')->with(['success' => 'Data Berhasil Disimpan!']);
    }


    //

    /**
     * show
     *
     * @param  mixed $id
     * @return View
     */
    public function show(string $id)
    {
        $post = Perusahaan::with('karyawan:id,kode_karyawan,nama_lengkap')->findOrFail($id);
        $peserta = Peserta::select(['id', 'nama', 'email', 'perusahaan_key'])
            ->where('perusahaan_key', (string) $id)
            ->orderBy('nama')
            ->get();

        return view('perusahaan.show', compact('post', 'peserta'));
    }

    /**
     * edit
     *
     * @param  mixed $id
     * @return View
     */
    public function edit(string $id): View
    {
        $perusahaans = Perusahaan::findOrFail($id);
        $sales = karyawan::select(['id', 'kode_karyawan', 'nama_lengkap'])->where('jabatan', 'sales')->get();

        return view('perusahaan.edit', compact('perusahaans', 'sales'));
    }

    /**
     * update
     *
     * @param  mixed $request
     * @param  mixed $id
     * @return RedirectResponse
     */
    public function update(Request $request, $id): RedirectResponse
    {
        // dd($request->all());
        //validate form
        $this->validate($request, [
            'nama_perusahaan' => 'required',
            'kategori_perusahaan' => 'nullable',
            'lokasi' => 'nullable',
            'sales_key' => 'nullable',
            'status' => 'nullable',
            'npwp' => 'nullable',
            'alamat' => 'nullable',
            'cp' => 'nullable',
            'no_telp' => 'nullable',
            'foto_npwp' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        $post = Perusahaan::findOrFail($id);

        if ($request->hasFile('foto_npwp')) {

            Storage::delete('public/npwp/'.$post->foto_npwp);

            $file = $request->file('foto_npwp');
            $filename = $request->nama_perusahaan . '_npwp.' . $file->getClientOriginalExtension();
            $file->storeAs('public/npwp', $filename);

            //update post with new image
            $post->update([
                'nama_perusahaan' => $request->nama_perusahaan,
                'kategori_perusahaan' => $request->kategori_perusahaan,
                'lokasi' => $request->lokasi,
                'sales_key' => $request->sales_key,
                'status' => $request->status,
                'npwp' => $request->npwp,
                'alamat' => $request->alamat,
                'no_telp' => $request->no_telp,
                'cp' => $request->cp,
                'foto_npwp' => $filename,
            ]);

        } else {
            $post->update([
                'nama_perusahaan' => $request->nama_perusahaan,
                'kategori_perusahaan' => $request->kategori_perusahaan,
                'lokasi' => $request->lokasi,
                'sales_key' => $request->sales_key,
                'status' => $request->status,
                'npwp' => $request->npwp,
                'alamat' => $request->alamat,
                'no_telp' => $request->no_telp,
                'cp' => $request->cp,
            ]);
        }

        $this->forgetSopFilterCache();

        return redirect()->route('perusahaan.index')->with(['success' => 'Data Berhasil Diubah!']);
    }

    /**
     * destroy
     *
     * @param  mixed $id
     * @return RedirectResponse
     */
    public function destroy($id): RedirectResponse
    {
        $post = Perusahaan::findOrFail($id);
        $fotoNpwp = $post->foto_npwp;

        DB::transaction(function () use ($post, $id) {
            $idStr = (string) $id;
            $rkmIds = RKM::where('perusahaan_key', $idStr)->pluck('id')->all();

            if (!empty($rkmIds)) {
                $rkmIdStrings = array_map('strval', $rkmIds);
                Registrasi::whereIn('id_rkm', $rkmIdStrings)->delete();
                Nilaifeedback::whereIn('id_rkm', $rkmIds)->delete();
                eksam::whereIn('id_rkm', $rkmIds)->delete();
                comment::whereIn('rkm_key', $rkmIds)->delete();
                RKM::whereIn('id', $rkmIds)->delete();
            }

            Peserta::where('perusahaan_key', $idStr)->delete();
            $post->delete();
        });

        if ($fotoNpwp) {
            Storage::delete('public/npwp/' . $fotoNpwp);
        }

        $this->forgetSopFilterCache();

        return redirect()->route('perusahaan.index')->with(['success' => 'Data Berhasil Dihapus!']);
    }

    public function datas($tahun, $bulan)
    {
        $startDate = sprintf('%04d-%02d-01', (int) $tahun, (int) $bulan);
        $endDate = date('Y-m-t', strtotime($startDate));

        $rkms = RKM::with(['materi:id,nama_materi,kode_materi,kategori_materi'])
            ->whereBetween('tanggal_awal', [$startDate, $endDate])
            ->whereBetween('tanggal_akhir', [$startDate, $endDate])
            ->select(
                'r_k_m_s.materi_key',
                'r_k_m_s.ruang',
                'r_k_m_s.metode_kelas',
                'r_k_m_s.event',
                DB::raw('GROUP_CONCAT(DISTINCT r_k_m_s.instruktur_key SEPARATOR ", ") AS instruktur_all'),
                DB::raw('GROUP_CONCAT(DISTINCT r_k_m_s.perusahaan_key SEPARATOR ", ") AS perusahaan_all'),
                DB::raw('GROUP_CONCAT(DISTINCT r_k_m_s.sales_key SEPARATOR ", ") AS sales_all'),
                DB::raw('SUM(r_k_m_s.pax) AS total_pax')
            )
            ->groupBy('r_k_m_s.materi_key', 'r_k_m_s.ruang', 'r_k_m_s.metode_kelas', 'r_k_m_s.event')
            ->get();

        // Kumpulkan semua ID unik untuk batch query (menghilangkan 3xN N+1 queries)
        $parseCsv = static fn (?string $val): array => $val
            ? array_values(array_unique(array_filter(array_map('trim', explode(',', $val)))))
            : [];

        $allKaryawanCodes = [];
        $allPerusahaanIds = [];
        $rowMeta = [];

        foreach ($rkms as $idx => $row) {
            $instIds = $parseCsv($row->instruktur_all);
            $salesIds = $parseCsv($row->sales_all);
            $perIds = $parseCsv($row->perusahaan_all);

            $rowMeta[$idx] = [$instIds, $salesIds, $perIds];
            foreach ($instIds as $c) {
                $allKaryawanCodes[$c] = true;
            }
            foreach ($salesIds as $c) {
                $allKaryawanCodes[$c] = true;
            }
            foreach ($perIds as $p) {
                $allPerusahaanIds[$p] = true;
            }
        }

        $karyawanMap = !empty($allKaryawanCodes)
            ? karyawan::select(['id', 'kode_karyawan', 'nama_lengkap', 'jabatan', 'divisi'])
                ->whereIn('kode_karyawan', array_keys($allKaryawanCodes))
                ->get()
                ->keyBy('kode_karyawan')
            : collect();

        $perusahaanMap = !empty($allPerusahaanIds)
            ? Perusahaan::select(['id', 'nama_perusahaan', 'kategori_perusahaan', 'lokasi', 'sales_key'])
                ->whereIn('id', array_keys($allPerusahaanIds))
                ->get()
                ->keyBy('id')
            : collect();

        foreach ($rkms as $idx => $row) {
            [$instIds, $salesIds, $perIds] = $rowMeta[$idx];
            $row->instruktur = collect($instIds)->map(fn ($c) => $karyawanMap->get($c))->filter()->values();
            $row->sales = collect($salesIds)->map(fn ($c) => $karyawanMap->get($c))->filter()->values();
            $row->perusahaan = collect($perIds)->map(fn ($p) => $perusahaanMap->get((int) $p))->filter()->values();
        }

        return response()->json(['data' => $rkms]);
    }

    public function merge(Request $request)
    {
        $request->validate([
            'primary_id' => 'required|exists:perusahaans,id',
            'duplicate_id' => 'required|exists:perusahaans,id|different:primary_id',
        ]);

        DB::beginTransaction();
        try {
            $primaryId = $request->primary_id;
            $duplicateId = $request->duplicate_id;
            $primaryIdStr = (string) $primaryId;
            $duplicateIdStr = (string) $duplicateId;

            // 1. Pembaruan Relasi RKM (string binding agar memakai idx_rkms_perusahaan_deleted)
            RKM::where('perusahaan_key', $duplicateIdStr)
                ->update(['perusahaan_key' => $primaryIdStr]);

            // 2. Pembaruan Relasi Peserta (string binding agar memakai idx_pesertas_perusahaan_key)
            Peserta::where('perusahaan_key', $duplicateIdStr)
                ->update(['perusahaan_key' => $primaryIdStr]);

            // 3. Pembaruan Relasi Contact
            Contact::where('id_perusahaan', $duplicateId)
                ->update(['id_perusahaan' => $primaryId]);

            // 4. Pembaruan Relasi Peluang
            Peluang::where('id_contact', $duplicateId)
                ->update(['id_contact' => $primaryId]);

            // 5. Penghapusan Data Perusahaan Duplikat
            Perusahaan::where('id', $duplicateId)->delete();

            DB::commit();
            $this->forgetSopFilterCache();

            return response()->json([
                'status' => 'success',
                'message' => 'Data perusahaan beserta relasi berhasil digabungkan.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function indexSop(Request $request)
    {
        $query = Perusahaan::query()
            ->select(['id', 'nama_perusahaan', 'kategori_perusahaan', 'status', 'sales_key'])
            ->when($request->kategori, fn ($q, $value) => $q->where('kategori_perusahaan', $value))
            ->when($request->status, fn ($q, $value) => $q->where('status', $value))
            ->when($request->sales_key, fn ($q, $value) => $q->where('sales_key', $value))
            ->orderBy('nama_perusahaan');

        $perusahaan = $query->paginate(20)->withQueryString();

        $filterOptions = Cache::remember(self::SOP_FILTER_CACHE_KEY, now()->addMinutes(10), function () {
            return [
                'kategori' => Perusahaan::whereNotNull('kategori_perusahaan')
                    ->distinct()
                    ->orderBy('kategori_perusahaan')
                    ->pluck('kategori_perusahaan')
                    ->all(),
                'status' => Perusahaan::whereNotNull('status')
                    ->distinct()
                    ->orderBy('status')
                    ->pluck('status')
                    ->all(),
                'sales_key' => Perusahaan::whereNotNull('sales_key')
                    ->distinct()
                    ->orderBy('sales_key')
                    ->pluck('sales_key')
                    ->all(),
            ];
        });

        $kategoriOptions = collect($filterOptions['kategori']);
        $statusOptions = collect($filterOptions['status']);
        $salesKeyOptions = collect($filterOptions['sales_key']);

        return view('office.sop.index', compact(
            'perusahaan',
            'kategoriOptions',
            'statusOptions',
            'salesKeyOptions'
        ));
    }

    public function detailSop($id){
        $perusahaan = Perusahaan::with('sop', 'picPenagihan')->findOrFail($id);
        // dd($perusahaan);

        return view('office.sop.detail', compact('perusahaan'));
    }

    public function storeSop(Request $request){
        $request->validate([
            'judul' => 'required|string',
            'sop' => 'required|array',
            'sop.*' => 'required|string',
        ]);

        SopPerusahaan::create([
            'id_perusahaan' => $request->id_perusahaan,
            'judul' => $request->judul,
            'sop' => json_encode($request->sop),
        ]);

        return redirect()->route('sop.perusahaan.detail', $request->id_perusahaan)->with('success', 'SOP berhasil ditambahkan!');
    }

    public function updateSop(Request $request, $id){
        $request->validate([
            'judul' => 'required|string',
            'sop' => 'required|array',
            'sop.*' => 'required|string',
        ]);

        $sop = SopPerusahaan::findOrFail($id);
        $sop->update([
            'judul' => $request->judul,
            'sop' => json_encode($request->sop),
        ]);

        return redirect()->route('sop.perusahaan.detail', $sop->id_perusahaan)->with('success', 'SOP berhasil diperbarui!');
    }

    public function deleteSop($id){
        $sop = SopPerusahaan::findOrFail($id);
        $perusahaanId = $sop->id_perusahaan;
        $sop->delete();

        return redirect()->route('sop.perusahaan.detail', $perusahaanId)->with('success', 'SOP berhasil dihapus!');
    }

}
