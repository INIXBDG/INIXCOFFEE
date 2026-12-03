<?php

namespace App\Http\Controllers\Crm;

use App\Exports\ContactClientExport;
use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use Illuminate\Http\Request;
use App\Models\Contact;
use App\Models\karyawan;
use App\Models\Perusahaan;
use App\Models\Peserta;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

use function Symfony\Component\VarDumper\Dumper\esc;

class PicController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View PIC CRM', ['only' => ['index', 'indexJson', 'exportData']]);
        $this->middleware('permission:Store PIC CRM', ['only' => ['store']]);
        $this->middleware('permission:Update PIC CRM', ['only' => ['updatePIC']]);
        $this->middleware('permission:Delete PIC CRM', ['only' => ['deletePIC']]);
    }

    private function isSalesOnly(User $user): bool
    {
        return $user->hasRole('Sales') && !$user->hasAnyRole([
            'Adm Sales',
            'SPV Sales',
            'GM',
            'Direktur Utama',
            'Direktur',
            'Finance & Accounting',
            'HRD',
            'Super Admin',
        ]);
    }

    private function ensureCanAccessContact(User $user, Contact $contact): void
    {
        if (!$this->isSalesOnly($user)) {
            return;
        }

        $ownerSalesKey = $contact->perusahaan?->sales_key ?? $contact->sales_key;
        if ((string) $ownerSalesKey !== (string) $user->id_sales) {
            abort(403, 'Anda tidak memiliki akses ke kontak/PIC milik sales lain.');
        }
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        if ($this->isSalesOnly($user)) {
            $salesKey = $user->id_sales;
            $perusahaans = Perusahaan::where('sales_key', $salesKey)->get();
        } else {
            $perusahaans = Perusahaan::all();
        }
        $sales = karyawan::where('jabatan', 'Sales')->where('status_aktif', '1')->get();

        return view('crm.pic.index', compact('perusahaans', 'sales'));
    }

    public function indexJson(Request $request)
    {
        try {
            $user = Auth::user();
            $isSalesOnly = $this->isSalesOnly($user);
            $salesFilter = $isSalesOnly ? $user->id_sales : null;

            $pesertaQuery = DB::table('pesertas as p')
                ->selectRaw('
                2 AS source_type,
                p.id AS peserta_id,
                NULL AS contact_id,
                p.nama,
                p.email,
                p.no_hp AS cp,
                p.perusahaan_key,
                NULL AS divisi,
                pr.nama_perusahaan,
                pr.sales_key,
                p.updated_at AS created_at,
                NULL AS contact_status,
                "Peserta Regist" AS status_text
            ')
                ->join('perusahaans as pr', 'p.perusahaan_key', '=', 'pr.id');

            if ($isSalesOnly) {
                $pesertaQuery->where('pr.sales_key', $salesFilter);
            }

            // 2. Tambahkan "1 AS source_type" untuk Contact
            $contactQuery = DB::table('contacts as c')
                ->selectRaw('
                1 AS source_type,
                NULL AS peserta_id,
                c.id AS contact_id,
                c.nama,
                c.email,
                c.cp,
                c.id_perusahaan AS perusahaan_key,
                c.divisi,
                pr.nama_perusahaan,
                pr.sales_key,
                c.updated_at AS created_at,
                c.status AS contact_status,
                CASE
                    WHEN c.status = "1" THEN "Contact Baru"
                    WHEN c.status = "0" THEN "Contact"
                    ELSE "Unknown"
                END AS status_text
            ')
                ->join('perusahaans as pr', 'c.id_perusahaan', '=', 'pr.id');

            if ($isSalesOnly) {
                $contactQuery->where('pr.sales_key', $salesFilter);
            }

            // =================================================================
            // PERBAIKAN: Hapus toSql() dan getBindings()
            // =================================================================

            // 3. (PENTING) CONTACT DULU BARU PESERTA DI UNION
            $unionQuery = clone $contactQuery;
            $unionQuery->unionAll($pesertaQuery);

            // Gunakan fromSub() untuk menggantikan DB::table(DB::raw(...))
            $masterQuery = DB::query()->fromSub($unionQuery, 'master');

            // =================================================================

            $draw = $request->get('draw', 1);
            $start = $request->get('start', 0);
            $length = $request->get('length', 10);
            $searchValue = $request->get('search')['value'] ?? '';
            $salesFilterDropdown = $request->input('sales_filter');

            if (!empty($searchValue)) {
                $masterQuery->where(function ($q) use ($searchValue) {
                    $searchValueLower = strtolower($searchValue);
                    $q->whereRaw('LOWER(nama) LIKE ?', ["%{$searchValueLower}%"])
                        ->orWhereRaw('LOWER(email) LIKE ?', ["%{$searchValueLower}%"])
                        ->orWhereRaw('LOWER(cp) LIKE ?', ["%{$searchValueLower}%"])
                        ->orWhereRaw('LOWER(nama_perusahaan) LIKE ?', ["%{$searchValueLower}%"])
                        ->orWhereRaw('LOWER(sales_key) LIKE ?', ["%{$searchValueLower}%"])
                        ->orWhereRaw('LOWER(status_text) LIKE ?', ["%{$searchValueLower}%"]);
                });
            }

            if (!$isSalesOnly && !empty($salesFilterDropdown)) {
                $masterQuery->where('sales_key', $salesFilterDropdown);
            }

            $totalFiltered = $masterQuery->count();

            // 4. MAPPING KOLOM (Kolom 0 diabaikan karena hanya nomor urut)
            $orderColumns = [
                1 => 'nama',
                2 => 'nama_perusahaan',
                3 => 'sales_key',
                4 => 'status_text',
                5 => 'email',
                6 => 'cp',
                7 => 'divisi',
            ];

            $orderReq = $request->input('order');
            $isSortingApplied = false;

            // 5. PENGECEKAN PENGURUTAN (SORTING) YANG KETAT
            if (!empty($orderReq) && isset($orderReq[0]['column'])) {
                $orderColumnIndex = (int) $orderReq[0]['column'];

                // JIKA INDEXNYA > 0 (Artinya bukan kolom nomor urut), maka terapkan pengurutan
                if ($orderColumnIndex > 0 && array_key_exists($orderColumnIndex, $orderColumns)) {
                    $orderDirection = strtolower((string) ($orderReq[0]['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
                    $orderColumn = $orderColumns[$orderColumnIndex];
                    $masterQuery->orderBy($orderColumn, $orderDirection);

                    $isSortingApplied = true; // Tandai bahwa user nge-klik kolom khusus
                }
            }

            if (!$isSortingApplied) {
                $masterQuery->orderBy('source_type', 'asc')->orderBy('created_at', 'desc');
            }

            $rawData = $masterQuery
                ->offset($start)
                ->limit($length)
                ->get();

            // =================================================================
            // PERBAIKAN TOTAL RECORDS: Gunakan kembali $unionQuery dengan fromSub()
            // =================================================================
            $totalRecords = DB::query()->fromSub($unionQuery, 'master')->count();
            // =================================================================

            $data = $rawData->map(function ($item) {
                if ($item->contact_status === '1' || $item->contact_status === 1) {
                    $statusText = 'Contact Baru';
                } elseif ($item->contact_status === '0' || $item->contact_status === 0) {
                    $statusText = 'Contact';
                } else {
                    $statusText = 'Peserta Regist';
                }

                return [
                    'peserta_id' => $item->peserta_id,
                    'contact_id' => $item->contact_id,
                    'nama' => $item->nama,
                    'perusahaan' => $item->nama_perusahaan,
                    'sales_key' => $item->sales_key,
                    'status' => $statusText,
                    'email' => $item->email,
                    'cp' => $item->cp,
                    'divisi' => $item->divisi,
                    'id_perusahaan' => $item->perusahaan_key,
                ];
            });

            return response()->json([
                'draw' => intval($draw),
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $totalFiltered,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            Log::error('PesertaController@indexJson Error: ' . $e->getMessage(), [
                'user_id' => Auth::id() ?? 'unknown',
                'user_jabatan' => $user->jabatan ?? 'unknown',
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Terjadi kesalahan pada server. Silakan hubungi administrator.',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'id_perusahaan' => 'required',
                'nama'          => 'required|string',
                'email'         => [
                    'nullable',
                    'email',
                    Rule::unique('contacts')->where(function ($query) use ($request) {
                        return $query->where('email', $request->email);
                    }),
                    function ($attribute, $value, $fail) {
                        $existsInPeserta = DB::table('pesertas')
                            ->where('email', $value)
                            ->exists();
                    },
                ],
                'cp'            => 'nullable|string',
                'divisi'        => 'nullable|string',
                'sales_key'     => 'nullable|string'
            ]);

            $user = Auth::user();

            if ($this->isSalesOnly($user)) {
                $perusahaan = Perusahaan::findOrFail($validated['id_perusahaan']);
                if ((string) $perusahaan->sales_key !== (string) $user->id_sales) {
                    abort(403, 'Anda tidak dapat menambahkan PIC ke perusahaan milik sales lain.');
                }
            }

            if ($user->hasAnyRole(['Adm Sales', 'SPV Sales']) && $request->filled('sales_key')) {
                $validated['sales_key'] = $request->input('sales_key');
            } else {
                $validated['sales_key'] = $user->id_sales ?? null;
            }

            $validated['status'] = '1';

            $contact = Contact::create($validated);

            Aktivitas::create([
                'id_sales'        => $validated['sales_key'],
                'id_contact'      => $contact->id,
                'aktivitas'       => 'Contact',
                'deskripsi'       => 'Contact baru berhasil ditambahkan',
                'waktu_aktivitas' => Carbon::now(),
            ]);

            return redirect()->back()->with('success', 'Contact berhasil ditambahkan.');

        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error saat menambahkan contact: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat menambahkan contact.')
                ->with('open_modal', true);
        }
    }


    public function updatePIC(Request $request)
    {
        $validated = $request->validate([
            'contact_id'    => ['required', 'integer', 'exists:contacts,id'],
            'id_perusahaan' => ['required', 'integer', 'exists:perusahaans,id'],
            'nama'          => ['required', 'string', 'max:255'],
            'email'         => ['nullable', 'email', 'max:255'],
            'cp'            => ['nullable', 'string', 'max:50'],
            'divisi'        => ['nullable', 'string', 'max:255'],
        ]);

        $user = Auth::user();
        $contact = Contact::with('perusahaan')->findOrFail($validated['contact_id']);
        $this->ensureCanAccessContact($user, $contact);

        if ($this->isSalesOnly($user)) {
            $targetCompany = Perusahaan::findOrFail($validated['id_perusahaan']);
            if ((string) $targetCompany->sales_key !== (string) $user->id_sales) {
                abort(403, 'Anda tidak dapat memindahkan kontak ke perusahaan milik sales lain.');
            }
        }

        $contact->id_perusahaan = $validated['id_perusahaan'];
        $contact->nama = $validated['nama'];
        $contact->email = $validated['email'] ?? null;
        $contact->cp = $validated['cp'] ?? null;
        $contact->divisi = $validated['divisi'] ?? null;
        $contact->save();

        return back();
    }

    public function deletePIC($id)
    {
        $contact = Contact::with('perusahaan')->findOrFail($id);
        $this->ensureCanAccessContact(Auth::user(), $contact);
        $contact->delete();

        return response()->json(['success' => true, 'message' => 'Contact berhasil dihapus.']);
    }

    public function exportData(Request $request)
    {
        $user = Auth::user();

        if ($this->isSalesOnly($user)) {
            $salesKey = $user->id_sales;
        } elseif ($user->hasAnyRole(['Adm Sales', 'SPV Sales', 'GM', 'Direktur Utama', 'Direktur', 'Super Admin'])) {
            $salesKey = $request->input('sales_key');
        } else {
            abort(403, 'Unauthorized access.');
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $status = $request->input('status', []);
        $idPerusahaan = $request->input('id_perusahaan', []);

        $filename = 'contact_client_export_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new ContactClientExport($startDate, $endDate, $status, $salesKey, $idPerusahaan),
            $filename
        );
    }
}
