<?php

namespace App\Http\Controllers;

use App\Exports\RegistrasiExport;
use App\Exports\RegistrasiPerSalesExport;
use App\Models\karyawan;
use App\Models\Nilaifeedback;
use App\Models\Peserta;
use App\Models\Registrasi;
use App\Models\RKM;
use App\Models\souvenir;
use App\Models\souvenirpeserta;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class RegistrasiController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View Registrasi', ['only' => ['index']]);
        $this->middleware('permission:Create Registrasi', ['only' => ['create', 'store']]);
        $this->middleware('permission:Edit Registrasi', ['only' => ['update', 'edit']]);
        $this->middleware('permission:Delete Registrasi', ['only' => ['destroy']]);
    }

    public function index()
    {
        $listSouvenir = souvenir::select('id', 'nama_souvenir')
            ->where('stok', '>', 0)
            ->orderBy('nama_souvenir')
            ->get();

        return view('registrasi.index', compact('listSouvenir'));
    }

    public function getRegistrasiall(Request $request)
    {
        if (!Gate::allows('view-registrasi')) {
            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        // 1. Kueri dasar + eager loading spesifik kolom (menghindari blob_foto & kolom tak terpakai)
        $query = Registrasi::with([
            'peserta:id,nama,perusahaan_key',
            'peserta.perusahaan:id,nama_perusahaan',
            'materi:id,nama_materi',
            'rkm:id,tanggal_awal,tanggal_akhir',
            'souvenirpeserta:id,id_regist,id_souvenir',
            'souvenirpeserta.souvenir:id,nama_souvenir',
        ])->select('id', 'id_peserta', 'id_materi', 'id_rkm', 'id_instruktur', 'id_sales', 'created_at');

        // 2. Filter Role di backend
        $idInstruktur = Auth::user()->id_instruktur;
        $idSales = Auth::user()->id_sales;

        if ($idInstruktur && $idInstruktur !== 'AD') {
            $query->where('id_instruktur', $idInstruktur);
        }
        if ($idSales && $idSales !== 'AM') {
            $query->where('id_sales', $idSales);
        }

        // 3. Hitung total data sebelum pencarian
        $recordsTotal = (clone $query)->count();

        // 4. Pencarian teroptimasi via pre-resolved indexed IDs (menghindari 4x correlated orWhereHas full-scan)
        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $like = "%{$searchValue}%";

            $matchingPerusahaanIds = DB::table('perusahaans')
                ->whereNull('deleted_at')
                ->where('nama_perusahaan', 'like', $like)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();

            $pesertaQuery = DB::table('pesertas')->where('nama', 'like', $like);
            if (!empty($matchingPerusahaanIds)) {
                $pesertaQuery->orWhereIn('perusahaan_key', $matchingPerusahaanIds);
            }
            $matchingPesertaIds = $pesertaQuery
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();

            $matchingMateriIds = DB::table('materis')
                ->where('nama_materi', 'like', $like)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();

            $matchingSouvenirIds = DB::table('souvenirs')
                ->whereNull('deleted_at')
                ->where('nama_souvenir', 'like', $like)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();

            $matchingRegistIdsFromSouvenir = [];
            if (!empty($matchingSouvenirIds)) {
                $matchingRegistIdsFromSouvenir = DB::table('souvenirpesertas')
                    ->whereIn('id_souvenir', $matchingSouvenirIds)
                    ->pluck('id_regist')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->unique()
                    ->values()
                    ->all();
            }

            $query->where(function ($q) use ($matchingPesertaIds, $matchingMateriIds, $matchingRegistIdsFromSouvenir, $like) {
                $q->where('id_instruktur', 'like', $like)
                    ->orWhere('id_sales', 'like', $like);

                if (!empty($matchingPesertaIds)) {
                    $q->orWhereIn('id_peserta', $matchingPesertaIds);
                }
                if (!empty($matchingMateriIds)) {
                    $q->orWhereIn('id_materi', $matchingMateriIds);
                }
                if (!empty($matchingRegistIdsFromSouvenir)) {
                    $q->orWhereIn('id', $matchingRegistIdsFromSouvenir);
                }
            });

            $recordsFiltered = (clone $query)->count();
        } else {
            $recordsFiltered = $recordsTotal;
        }

        // 5. Sorting & Paginasi
        $sortableColumns = [
            4 => 'id_instruktur',
            5 => 'id_sales',
            7 => 'created_at',
        ];
        $orderColIdx = (int) $request->input('order.0.column', 7);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderCol = $sortableColumns[$orderColIdx] ?? 'created_at';

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length <= 0) {
            $length = 25;
        }
        $length = min($length, 200);

        $data = $query->orderBy($orderCol, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        // 6. Format respons dengan Null-Safe operator (?->)
        $responseData = $data->map(function ($row) {
            $tglAwal = $row->rkm?->tanggal_awal
                ? Carbon::parse($row->rkm->tanggal_awal)->locale('id')->isoFormat('DD MMMM YYYY')
                : null;
            $tglAkhir = $row->rkm?->tanggal_akhir
                ? Carbon::parse($row->rkm->tanggal_akhir)->locale('id')->isoFormat('DD MMMM YYYY')
                : null;

            return [
                'id' => $row->id,
                'id_rkm' => $row->id_rkm,
                'nama_peserta' => $row->peserta?->nama ?? '-',
                'nama_perusahaan' => $row->peserta?->perusahaan?->nama_perusahaan ?? '-',
                'nama_materi' => $row->materi?->nama_materi ?? '-',
                'periode' => ($tglAwal && $tglAkhir) ? "{$tglAwal} s/d {$tglAkhir}" : '-',
                'id_instruktur' => $row->id_instruktur ?? '-',
                'id_sales' => $row->id_sales ?? '-',
                'nama_souvenir' => $row->souvenirpeserta?->souvenir?->nama_souvenir ?? null,
                'created_at' => $row->created_at ? $row->created_at->format('Y-m-d') : '-',
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $responseData,
        ]);
    }

    public function create()
    {
        $maxId = Peserta::max('id');
        $countPeserta = $maxId ? $maxId + 1 : 1;

        return view('registrasi.create', compact('countPeserta'));
    }

    public function storeSouvenir(Request $request)
    {
        $request->validate([
            'id_regist' => 'required|exists:registrasis,id',
            'id_rkm' => 'required',
            'id_souvenir' => 'required|exists:souvenirs,id',
        ]);

        try {
            DB::beginTransaction();

            $souvenir = souvenir::select(['id', 'stok'])->lockForUpdate()->find($request->id_souvenir);

            if (!$souvenir || (int) $souvenir->stok <= 0) {
                DB::rollBack();

                return redirect()->back()->with(['error' => 'Stok souvenir habis atau tidak mencukupi!']);
            }

            souvenirpeserta::create([
                'id_regist' => $request->id_regist,
                'id_rkm' => $request->id_rkm,
                'id_souvenir' => $request->id_souvenir,
            ]);

            $souvenir->decrement('stok');

            DB::commit();

            return redirect()->back()->with(['success' => 'Souvenir berhasil ditambahkan dan stok telah dikurangi!']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saving souvenir: ' . $e->getMessage());

            return redirect()->back()->with(['error' => 'Gagal menyimpan souvenir.']);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_rkm' => 'required',
            'perusahaan_key' => 'required',
        ]);

        $outcome = DB::transaction(function () use ($request) {
            $rkms = RKM::where('id', $request->id_rkm)
                ->where('perusahaan_key', (string) $request->perusahaan_key)
                ->lockForUpdate()
                ->first();

            if ($rkms === null) {
                return ['type' => 'error', 'message' => 'Mohon maaf peserta ini daftar dikelas yang salah!'];
            }

            if ((int) $rkms->isi_pax <= 0) {
                return ['type' => 'error', 'message' => 'Mohon maaf kapasitas kelas sudah penuh!'];
            }

            $peserta = $request->id_peserta
                ? Peserta::where('id', $request->id_peserta)->first()
                : null;

            if ($peserta !== null) {
                $existingRegistrasi = Registrasi::where('id_peserta', (string) $peserta->id)
                    ->where('id_rkm', (string) $request->id_rkm)
                    ->exists();

                if ($existingRegistrasi) {
                    return ['type' => 'error', 'message' => 'Mohon maaf anda sudah mendaftar kelas ini!'];
                }
            } else {
                $peserta = Peserta::create([
                    'nama' => $request->nama,
                    'jenis_kelamin' => $request->jenis_kelamin,
                    'email' => $request->email,
                    'no_hp' => $request->no_hp,
                    'alamat' => $request->alamat,
                    'perusahaan_key' => $request->perusahaan_key,
                    'tanggal_lahir' => $request->tanggal_lahir,
                ]);
            }

            Registrasi::create([
                'id_rkm' => $request->id_rkm,
                'id_peserta' => $peserta->id,
                'id_materi' => $rkms->materi_key,
                'id_instruktur' => $rkms->instruktur_key,
                'id_sales' => $rkms->sales_key,
            ]);

            $rkms->decrement('isi_pax');

            return ['type' => 'success', 'message' => 'Data Berhasil Disimpan!'];
        });

        return redirect()->route('registrasi.index')->with([$outcome['type'] => $outcome['message']]);
    }

    public function edit(string $id)
    {
        $peserta = Registrasi::with([
            'peserta:id,nama,email,perusahaan_key',
            'rkm:id,perusahaan_key,materi_key,tanggal_awal,tanggal_akhir',
        ])->findOrFail($id);

        $rkm = $peserta->rkm
            ? RKM::where('perusahaan_key', (string) $peserta->rkm->perusahaan_key)
                ->where('materi_key', $peserta->rkm->materi_key)
                ->whereBetween('tanggal_awal', [$peserta->rkm->tanggal_awal, $peserta->rkm->tanggal_akhir])
                ->get()
            : collect();

        return view('registrasi.edit', compact('peserta', 'rkm'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $this->validate($request, [
            'id_rkm' => 'required',
            'id_peserta' => 'required',
        ]);

        $post = Registrasi::findOrFail($id);

        $post->update([
            'id_rkm' => $request->id_rkm,
            'id_peserta' => $request->id_peserta,
        ]);

        return redirect()->route('registrasi.index')->with(['success' => 'Data Berhasil Diubah!']);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $post = Registrasi::findOrFail($id);

            if ($post->id_rkm) {
                $rkm = RKM::where('id', $post->id_rkm)->lockForUpdate()->first();
                if ($rkm) {
                    $rkm->increment('isi_pax');
                }
            }

            Nilaifeedback::where('id_regist', $id)->delete();
            $post->delete();
        });

        return redirect()->back()->with(['success' => 'Data Berhasil Dihapus!']);
    }

    /**
     * Kueri teroptimasi bersama untuk export Excel/PDF (menghindari blob_foto MEDIUMBLOB & N+1).
     */
    private function buildExportQuery(?string $kodeKaryawan = null)
    {
        $query = Registrasi::query()
            ->select(['id', 'id_peserta', 'id_materi', 'id_rkm', 'id_instruktur', 'id_sales', 'created_at'])
            ->with([
                'rkm:id,tanggal_awal,tanggal_akhir',
                'peserta:id,nama,perusahaan_key',
                'peserta.perusahaan:id,nama_perusahaan',
                'materi:id,nama_materi',
                'karyawan:kode_karyawan',
                'sales:kode_karyawan',
                'souvenirpeserta:id,id_regist,id_souvenir',
                'souvenirpeserta.souvenir:id,nama_souvenir',
            ])
            ->latest('created_at');

        if ($kodeKaryawan !== null) {
            if ($kodeKaryawan === '') {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($q) use ($kodeKaryawan) {
                    $q->where('id_instruktur', $kodeKaryawan)
                        ->orWhere('id_sales', $kodeKaryawan);
                });
            }
        }

        return $query;
    }

    private function formatExportRows($registrasi)
    {
        return $registrasi->values()->map(function ($row, $index) {
            $tglAwal = $row->rkm?->tanggal_awal ?? '-';
            $tglAkhir = $row->rkm?->tanggal_akhir ?? '-';

            return [
                'No' => $index + 1,
                'Nama Peserta' => $row->peserta?->nama ?? '-',
                'Perusahaan' => $row->peserta?->perusahaan?->nama_perusahaan ?? '-',
                'Materi Pelatihan' => $row->materi?->nama_materi ?? '-',
                'Periode Pelatihan' => ($tglAwal !== '-' || $tglAkhir !== '-') ? "{$tglAwal} s/d {$tglAkhir}" : '-',
                'Instruktur' => $row->karyawan?->kode_karyawan ?? ($row->id_instruktur ?? '-'),
                'Sales' => $row->sales?->kode_karyawan ?? ($row->id_sales ?? '-'),
                'Souvenir' => $row->souvenirpeserta?->souvenir?->nama_souvenir ?? '-',
            ];
        });
    }

    public function exportExcel()
    {
        $registrasi = $this->buildExportQuery()->get();
        $data = $this->formatExportRows($registrasi);

        return Excel::download(new RegistrasiExport($data), 'Data_Registrasi.xlsx');
    }

    public function exportPDF()
    {
        $registrasi = $this->buildExportQuery()->get();
        $pdf = Pdf::loadView('exports.registrasi-pdf', compact('registrasi'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Data_Registrasi.pdf');
    }

    public function exportExcelKhusus()
    {
        $kodeKaryawan = (string) (karyawan::where('id', auth()->user()->karyawan_id)->value('kode_karyawan') ?? '');
        $registrasi = $this->buildExportQuery($kodeKaryawan)->get();
        $data = $this->formatExportRows($registrasi);

        return Excel::download(new RegistrasiPerSalesExport($data), 'Data_Registrasi.xlsx');
    }

    public function exportPDFKhusus()
    {
        $kodeKaryawan = (string) (karyawan::where('id', auth()->user()->karyawan_id)->value('kode_karyawan') ?? '');
        $registrasi = $this->buildExportQuery($kodeKaryawan)->get();
        $pdf = Pdf::loadView('exports.registrasi-pdf', compact('registrasi'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Data_Registrasi.pdf');
    }
}
