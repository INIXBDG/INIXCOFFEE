<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectHandover;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProjectHandoverController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Menampilkan antarmuka daftar Serah Terima Proyek.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $this->authorize('viewAny', Project::class);

        return view('handover_project.index');
    }

    /**
     * Mengambil daftar proyek yang siap untuk diserahterimakan (AJAX).
     * Syarat: Berada pada fase 'teknis' dan seluruh/mayoritas tugasnya telah dievaluasi.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getHandovers(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        try {
            // Memuat proyek beserta relasi tugas, serah terima, klien, dan PM
            $projects = Project::with([
                'tasks',
                'handover',
                'client',
                'administration.projectManager'
            ])
                ->whereIn('phase', ['teknis', 'selesai']) // Mengambil fase yang relevan
                ->get()
                ->filter(function ($project) {
                    $totalTasks = $project->tasks->count();

                    // Abaikan proyek yang belum memiliki tugas sama sekali
                    if ($totalTasks === 0) {
                        return false;
                    }

                    // Menghitung tugas yang sudah selesai (validate atau evaluasi)
                    $completedTasks = $project->tasks->whereIn('status', ['validate', 'evaluasi'])->count();

                    // Logika: Proyek dianggap "Siap Serah Terima" jika 100% tugas telah dievaluasi/divalidasi.
                    // Anda dapat mengubah angka 1 menjadi 0.9 jika mendefinisikan "mayoritas" sebagai 90%.
                    $completionRate = $completedTasks / $totalTasks;

                    return $completionRate === 1;
                })
                ->values(); // Mengurutkan ulang indeks array untuk respons JSON

            return response()->json([
                'success' => true,
                'data' => $projects
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data serah terima proyek.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function uploadBast(Request $request, $id): JsonResponse
    {
        // 1. Ambil data proyek & validasi otorisasi lewat ProjectPolicy (Spatie / PM)
        $project = Project::with('administration.projectManager')->findOrFail($id);
        $this->authorize('uploadBast', $project);

        // 2. Validasi Dokumen
        $request->validate([
            'bast_file' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120',
        ]);

        try {
            // 3. Eksekusi Penyimpanan
            $filePath = $request->file('bast_file')->store('project_handovers', 'public');

            ProjectHandover::updateOrCreate(
                ['project_id' => $id],
                [
                    'bast_file' => $filePath,
                    'handover_date' => now(),
                    'status' => 'selesai'
                ]
            );

            Project::where('id', $id)->update(['phase' => 'selesai']);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen BAST berhasil diunggah. Proyek dinyatakan selesai.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengunggah dokumen BAST.'
            ], 500);
        }
    }
}
