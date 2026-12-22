<?php

namespace App\Http\Controllers;

use App\Exports\PesertaExport;
use App\Exports\PesertaPerSalesExport;
use App\Models\karyawan;
use App\Models\Peserta;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class PesertaController extends Controller
{
    private const ALLOWED_VIEW_ROLES = [
        'Sales',
        'Adm Sales',
        'GM',
        'SPV Sales',
        'Instruktur',
        'Education Manager',
        'Office Manager',
        'Customer Care',
        'Customer Service',
        'Admin Holding',
        'Finance & Accounting',
        'Koordinator Office',
        'HRD',
        'Programmer',
        'Direktur Utama',
        'Direktur',
        'Technical Support',
    ];

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View Peserta', ['only' => ['index']]);
        $this->middleware('permission:Create Peserta', ['only' => ['create', 'store']]);
        $this->middleware('permission:Edit Peserta', ['only' => ['update', 'edit']]);
    }

    private function getSalesKey(): ?string
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        if (!empty($user->id_sales)) {
            return (string) $user->id_sales;
        }
        if (!empty($user->karyawan_id)) {
            $kode = karyawan::where('id', $user->karyawan_id)->value('kode_karyawan');

            return $kode ? (string) $kode : null;
        }

        return null;
    }

    /**
     * Ambil daftar ID perusahaan milik sales dalam bentuk string (cocok dengan pesertas.perusahaan_key VARCHAR).
     */
    private function getSalesPerusahaanIds(?string $salesKey): array
    {
        if (!$salesKey) {
            return [];
        }

        return DB::table('perusahaans')
            ->whereNull('deleted_at')
            ->where('sales_key', $salesKey)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    /**
     * Ambil daftar ID peserta yang registrasi terakhirnya diajar oleh instruktur tertentu.
     */
    private function getInstrukturPesertaIds(string $idInstruktur): array
    {
        return DB::table('registrasis as r1')
            ->join(
                DB::raw('(SELECT id_peserta, MAX(id) as max_id FROM registrasis GROUP BY id_peserta) as r2'),
                'r1.id',
                '=',
                'r2.max_id'
            )
            ->where('r1.id_instruktur', $idInstruktur)
            ->pluck('r1.id_peserta')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function applySalesScope($query): void
    {
        $user = Auth::user();
        if ($user && $user->jabatan === 'Sales') {
            $perusahaanIds = $this->getSalesPerusahaanIds($this->getSalesKey());
            if (empty($perusahaanIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('perusahaan_key', $perusahaanIds);
            }
        }
    }

    public function index(): View
    {
        return view('peserta.index');
    }

    public function getPesertaall(Request $request)
    {
        $user = Auth::user();
        $jabatan = $user?->jabatan;
        $isServerSide = $request->has('draw');

        // Cek otorisasi SEBELUM menjalankan query DB
        if (!$user || !in_array($jabatan, self::ALLOWED_VIEW_ROLES, true)) {
            if ($isServerSide) {
                return response()->json([
                    'draw' => (int) $request->input('draw', 1),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'List Peserta',
                'data' => '',
            ]);
        }

        $isInstrukturScoped = !empty($user->id_instruktur)
            && !in_array($jabatan, ['Education Manager', 'Technical Support'], true);

        $query = Peserta::query()
            ->select([
                'id',
                'nama',
                'email',
                'jenis_kelamin',
                'no_hp',
                'alamat',
                'perusahaan_key',
                'tanggal_lahir',
                'created_at',
            ])
            ->with(['perusahaan:id,nama_perusahaan,sales_key']);

        // Scoping role langsung di SQL (tidak lagi mengirim 3.25 MB lalu filter di client JS)
        if ($jabatan === 'Sales') {
            $perusahaanIds = $this->getSalesPerusahaanIds($this->getSalesKey());
            if (empty($perusahaanIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('perusahaan_key', $perusahaanIds);
            }
        } elseif ($isInstrukturScoped) {
            $pesertaIds = $this->getInstrukturPesertaIds((string) $user->id_instruktur);
            if (empty($pesertaIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('id', $pesertaIds);
            }
        }

        // Mode Server-Side DataTables
        if ($isServerSide) {
            $recordsTotal = (clone $query)->count();

            $searchValue = trim((string) $request->input('search.value', ''));
            if ($searchValue !== '') {
                $like = "%{$searchValue}%";
                $matchingPerusahaanIds = DB::table('perusahaans')
                    ->whereNull('deleted_at')
                    ->where('nama_perusahaan', 'like', $like)
                    ->pluck('id')
                    ->map(fn ($id) => (string) $id)
                    ->all();

                $query->where(function ($q) use ($like, $matchingPerusahaanIds) {
                    $q->where('nama', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('no_hp', 'like', $like)
                        ->orWhere('alamat', 'like', $like);

                    if (!empty($matchingPerusahaanIds)) {
                        $q->orWhereIn('perusahaan_key', $matchingPerusahaanIds);
                    }
                });

                $recordsFiltered = (clone $query)->count();
            } else {
                $recordsFiltered = $recordsTotal;
            }

            $sortableColumns = [
                0 => 'nama',
                1 => 'email',
                2 => 'jenis_kelamin',
                3 => 'no_hp',
                4 => 'alamat',
                6 => 'tanggal_lahir',
                7 => 'created_at',
            ];
            $orderColIdx = (int) $request->input('order.0.column', 7);
            $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            $orderCol = $sortableColumns[$orderColIdx] ?? 'created_at';

            $query->orderBy($orderCol, $orderDir);

            $start = max(0, (int) $request->input('start', 0));
            $length = (int) $request->input('length', 25);
            if ($length > 0) {
                $query->skip($start)->take(min($length, 500));
            }

            $rows = $query->get();

            $data = $rows->map(function ($item) {
                return [
                    'id' => $item->id,
                    'nama' => $item->nama,
                    'email' => $item->email,
                    'jenis_kelamin' => $item->jenis_kelamin,
                    'no_hp' => $item->no_hp,
                    'alamat' => $item->alamat,
                    'perusahaan_key' => $item->perusahaan_key,
                    'tanggal_lahir' => $item->tanggal_lahir,
                    'created_at' => $item->created_at ? $item->created_at->toDateTimeString() : null,
                    'perusahaan' => $item->perusahaan ? [
                        'id' => $item->perusahaan->id,
                        'nama_perusahaan' => $item->perusahaan->nama_perusahaan,
                        'sales_key' => $item->perusahaan->sales_key,
                    ] : null,
                ];
            })->values();

            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data,
            ]);
        }

        // Fallback backward-compatible tanpa parameter `draw` (tetap hemat kolom & tanpa latestRegistrasi yang tidak diperlukan)
        $peserta = $query->latest('created_at')->get();

        return response()->json([
            'success' => true,
            'message' => 'List Peserta',
            'data' => $peserta,
        ]);
    }

    public function getPesertaById($id)
    {
        $query = Peserta::with('perusahaan:id,nama_perusahaan,kategori_perusahaan,lokasi,sales_key');
        $this->applySalesScope($query);
        $peserta = $query->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'List Registrasi',
            'data' => $peserta,
        ]);
    }

    public function create(): View
    {
        return view('peserta.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->validate($request, [
            'nama' => 'required',
            'jenis_kelamin' => 'required',
            'email' => 'required',
            'no_hp' => 'required',
            'alamat' => 'nullable',
            'perusahaan_key' => 'required',
            'tanggal_lahir' => 'nullable',
        ]);

        Peserta::create([
            'nama' => $request->nama,
            'jenis_kelamin' => $request->jenis_kelamin,
            'email' => $request->email,
            'no_hp' => $request->no_hp,
            'alamat' => $request->alamat,
            'perusahaan_key' => $request->perusahaan_key,
            'tanggal_lahir' => $request->tanggal_lahir,
        ]);

        return redirect()->route('peserta.index')->with(['success' => 'Data Berhasil Disimpan!']);
    }

    public function edit(string $id)
    {
        $query = Peserta::with('perusahaan:id,nama_perusahaan,sales_key');
        $this->applySalesScope($query);
        $peserta = $query->findOrFail($id);

        return view('peserta.edit', compact('peserta'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $query = Peserta::query();
        $this->applySalesScope($query);
        $post = $query->findOrFail($id);

        $this->validate($request, [
            'nama' => 'required',
            'jenis_kelamin' => 'required',
            'email' => 'required',
            'no_hp' => 'required',
            'alamat' => 'required',
            'tanggal_lahir' => 'required',
            'perusahaan_key' => 'required',
        ]);

        $post->update([
            'nama' => $request->nama,
            'jenis_kelamin' => $request->jenis_kelamin,
            'email' => $request->email,
            'no_hp' => $request->no_hp,
            'alamat' => $request->alamat,
            'tanggal_lahir' => $request->tanggal_lahir,
            'perusahaan_key' => $request->perusahaan_key,
        ]);

        return redirect()->route('peserta.index')->with(['success' => 'Data Berhasil Diubah!']);
    }

    public function destroy($id): RedirectResponse
    {
        $query = Peserta::query();
        $this->applySalesScope($query);
        $post = $query->findOrFail($id);
        $post->delete();

        return redirect()->route('peserta.index')->with(['success' => 'Data Berhasil Dihapus!']);
    }

    private function buildExportQuery(?string $salesKey = null)
    {
        $query = Peserta::query()
            ->select([
                'id',
                'nama',
                'email',
                'jenis_kelamin',
                'no_hp',
                'alamat',
                'perusahaan_key',
                'tanggal_lahir',
                'created_at',
            ])
            ->with(['perusahaan:id,nama_perusahaan,sales_key']);

        if ($salesKey !== null) {
            $perusahaanIds = $this->getSalesPerusahaanIds($salesKey);
            if (empty($perusahaanIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('perusahaan_key', $perusahaanIds);
            }
            $query->latest('created_at');
        }

        return $query;
    }

    public function exportExcel()
    {
        $user = Auth::user();
        if ($user && $user->jabatan === 'Sales') {
            return $this->exportExcelKhusus();
        }

        $dataPeserta = $this->buildExportQuery()->get();

        $data = $dataPeserta->map(function ($peserta, $index) {
            return [
                'No' => $index + 1,
                'Nama' => $peserta->nama ?? '-',
                'Email' => $peserta->email ?? '-',
                'Jenis Kelamin' => $peserta->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan',
                'Nomor Handphone' => $peserta->no_hp ?? '-',
                'Alamat' => $peserta->alamat ?? '-',
                'Perusahaan' => $peserta->perusahaan?->nama_perusahaan ?? '-',
                'Tanggal Lahir' => $peserta->tanggal_lahir ? Carbon::parse($peserta->tanggal_lahir)->format('d F Y') : '-',
            ];
        });

        return Excel::download(new PesertaExport($data), 'Data_Peserta.xlsx');
    }

    public function exportPDF()
    {
        $user = Auth::user();
        if ($user && $user->jabatan === 'Sales') {
            return $this->exportPDFKhusus();
        }

        $dataPeserta = $this->buildExportQuery()->get();
        $pdf = Pdf::loadView('exports.peserta-pdf', compact('dataPeserta'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Data_Peserta.pdf');
    }

    public function exportExcelKhusus()
    {
        $salesKey = $this->getSalesKey() ?? '';
        $dataPeserta = $this->buildExportQuery($salesKey)->get();

        $data = $dataPeserta->map(function ($peserta, $index) {
            return [
                'No' => $index + 1,
                'Nama' => $peserta->nama ?? '-',
                'Email' => $peserta->email ?? '-',
                'Jenis Kelamin' => $peserta->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan',
                'Nomor Handphone' => $peserta->no_hp ?? '-',
                'Alamat' => $peserta->alamat ?? '-',
                'Perusahaan' => $peserta->perusahaan?->nama_perusahaan ?? '-',
                'Sales' => $peserta->perusahaan?->sales_key ?? '-',
                'Tanggal Lahir' => $peserta->tanggal_lahir ? Carbon::parse($peserta->tanggal_lahir)->format('d F Y') : '-',
            ];
        });

        return Excel::download(new PesertaPerSalesExport($data), 'Data_Peserta.xlsx');
    }

    public function exportPDFKhusus()
    {
        $salesKey = $this->getSalesKey() ?? '';
        $dataPeserta = $this->buildExportQuery($salesKey)->get();

        $pdf = Pdf::loadView('exports.peserta-pdf', compact('dataPeserta'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Data_Peserta.pdf');
    }
}
