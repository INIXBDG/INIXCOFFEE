<?php

namespace App\Http\Controllers;

use App\Models\ProjectTask;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectAdministration;
use Illuminate\Http\JsonResponse; // ✅ WAJIB

class ProjectKanbanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $this->authorize('viewAny', Project::class);

        // Memuat proyek beserta relasi administrasi dan data Project Manager
        $projects = Project::with('administration.projectManager')->where('phase', 'teknis')->get();
        return view('kanbanproject.index', compact('projects'));
    }

    /**
     * Memperbarui status tugas dari antarmuka Kanban (Drag and Drop).
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:backlog,to_do,in_progress,testing,deploy,validate,evaluasi'
        ]);

        // Memuat tugas beserta struktur relasi ke Project Manager
        $task = ProjectTask::with('project.administration.projectManager')->findOrFail($id);
        $newStatus = $request->status;
        $currentUser = auth()->user();

        // 1. Otorisasi Eksplisit melalui ProjectTaskPolicy
        if ($newStatus === 'validate') {
            if (!$currentUser->can('validateTask', $task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki otoritas untuk memvalidasi tugas ini.'
                ], 403);
            }
        } elseif ($newStatus === 'evaluasi') {
            if (!$currentUser->can('evaluateTask', $task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki otoritas untuk mengevaluasi tugas ini.'
                ], 403);
            }
        } else {
            if (!$currentUser->can('updateProgress', $task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Karyawan yang ditugaskan atau Project Manager yang dapat memindahkan status tugas ini.'
                ], 403);
            }
        }

        // 2. Logika Loop Back (Mencegah Assignee mengembalikan tugas yang sudah masuk fase validasi/evaluasi)
        if (in_array($task->status, ['validate', 'evaluasi'], true) && in_array($newStatus, ['backlog', 'to_do', 'in_progress', 'testing', 'deploy'], true)) {
            if (!$currentUser->can('validateTask', $task) && !$currentUser->can('evaluateTask', $task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tugas ini sedang dalam fase peninjauan. Hanya Project Manager atau validator yang dapat menurunkannya kembali.'
                ], 403);
            }
        }

        try {
            // 3. Eksekusi pembaruan data
            $task->update([
                'status' => $newStatus
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Status task berhasil diperbarui.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui status task.'
            ], 500);
        }
    }

    /**
     * Mengambil daftar karyawan yang dialokasikan pada kolom assignee_id.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function getTeamMembers($id): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        try {
            $projectAdmin = ProjectAdministration::where('project_id', $id)->firstOrFail();
            $assigneeIds = $projectAdmin->assignee_id ?? [];

            // Memuat data karyawan berdasarkan array ID yang tersimpan
            $members = \App\Models\karyawan::whereIn('kode_karyawan', $assigneeIds)
                ->get()
                ->map(function ($karyawan) use ($id) {
                    // PERBAIKAN: Cek langsung ke kolom assignee_id tanpa melalui relasi bersarang
                    $hasTasks = ProjectTask::where('project_id', $id)
                        ->where('assignee_id', $karyawan->kode_karyawan)
                        ->exists();

                    return [
                        'id' => $karyawan->kode_karyawan,
                        'text' => $karyawan->nama_lengkap,
                        'locked' => $hasTasks
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $members
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data tim'
            ], 500);
        }
    }

    /**
     * Memperbarui kolom assignee_id dan memvalidasi penguncian karyawan.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function assignTeam(Request $request, $id): JsonResponse
    {
        $project = Project::with('administration')->findOrFail($id);
        $this->authorize('assignTeam', $project);

        $request->validate([
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:karyawans,kode_karyawan'
        ]);

        try {
            $projectAdmin = ProjectAdministration::where('project_id', $id)->firstOrFail();

            $newEmployeeIds = $request->employee_ids ?? [];
            $currentEmployeeIds = $projectAdmin->assignee_id ?? [];

            $removedEmployeeIds = array_diff($currentEmployeeIds, $newEmployeeIds);

            if (!empty($removedEmployeeIds)) {
                // PERBAIKAN: Cek langsung menggunakan whereIn ke kolom assignee_id
                $tasksExist = ProjectTask::where('project_id', $id)
                    ->whereIn('assignee_id', $removedEmployeeIds)
                    ->exists();

                if ($tasksExist) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak dapat menghapus karyawan yang sudah memiliki tugas pada proyek ini.'
                    ], 422);
                }
            }

            // Memperbarui array karyawan pada tabel project_administrations
            $projectAdmin->update([
                'assignee_id' => $newEmployeeIds
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Alokasi tim berhasil diperbarui.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update tim'
            ], 500);
        }
    }

    public function getTasks(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        $request->validate([
            'project_id' => 'required|exists:projects,id'
        ]);

        try {
            $currentUser = auth()->user();
            $currentKaryawanId = $currentUser->karyawan->kode_karyawan ?? null;

            $project = Project::with('administration.projectManager')
                ->findOrFail($request->project_id);
            $pmId = $project->administration->projectManager->kode_karyawan ?? null;
            $isPM = $currentKaryawanId !== null && $currentKaryawanId !== '' && $currentKaryawanId === $pmId;

            $query = ProjectTask::with(['assignee'])
                ->where('project_id', $request->project_id);

            if (!$isPM && !$currentUser->can('manageAdministration', $project)) {
                if ($currentKaryawanId !== null && $currentKaryawanId !== '') {
                    $query->where('assignee_id', $currentKaryawanId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            $tasks = $query->get();

            return response()->json([
                'success' => true,
                'data' => $tasks,
                'user_role' => ($isPM || $currentUser->can('manageAdministration', $project)) ? 'pm' : 'member'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil task'
            ], 500);
        }
    }

    /**
     * Membuat tugas baru.
     * Hanya Project Manager / pemegang otoritas proyek yang diizinkan (via ProjectTaskPolicy).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function storeTask(Request $request): JsonResponse
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'status' => 'required|in:backlog,to_do,in_progress,testing,deploy,validate,evaluasi',
            'startdate' => 'nullable|date',
            'enddate' => 'nullable|date|after_or_equal:startdate',
            'assignee_id' => 'nullable|exists:karyawans,kode_karyawan',
        ]);

        $project = Project::with('administration.projectManager')->findOrFail($request->project_id);
        $this->authorize('create', [ProjectTask::class, $project]);

        try {
            $task = ProjectTask::create([
                'project_id' => $request->project_id,
                'title' => $request->title,
                'status' => $request->status,
                'startdate' => $request->startdate,
                'enddate' => $request->enddate,
                'assignee_id' => $request->assignee_id
            ]);

            $task->load('assignee');

            return response()->json([
                'success' => true,
                'message' => 'Task berhasil dibuat.',
                'data' => $task
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat task'
            ], 500);
        }
    }

    /**
     * Memperbarui detail tugas.
     * Hanya Project Manager / pemegang otoritas proyek yang diizinkan (via ProjectTaskPolicy).
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateTask(Request $request, $id): JsonResponse
    {
        $task = ProjectTask::with('project.administration.projectManager')->findOrFail($id);
        $this->authorize('update', $task);

        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'startdate' => 'nullable|date',
            'enddate' => 'nullable|date|after_or_equal:startdate',
            'assignee_id' => 'nullable|exists:karyawans,kode_karyawan',
        ]);

        try {
            $task->update($request->only([
                'title',
                'description',
                'startdate',
                'enddate',
                'assignee_id'
            ]));

            $task->load('assignee');

            return response()->json([
                'success' => true,
                'message' => 'Task berhasil diperbarui.',
                'data' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update task'
            ], 500);
        }
    }

    /**
     * Menghapus tugas.
     * Hanya Project Manager / pemegang otoritas proyek yang diizinkan. Tidak bisa dihapus jika status deploy, validate, evaluasi.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function deleteTask($id): JsonResponse
    {
        $task = ProjectTask::with('project.administration.projectManager')->findOrFail($id);
        $this->authorize('deleteTask', $task);

        $restrictedStatuses = ['deploy', 'validate', 'evaluasi'];

        if (in_array($task->status, $restrictedStatuses, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Task tidak dapat dihapus karena berada pada tahap ' . strtoupper($task->status) . '.'
            ], 403);
        }

        try {
            $task->delete();

            return response()->json([
                'success' => true,
                'message' => 'Task berhasil dihapus.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus task'
            ], 500);
        }
    }

    public function storeActivity(Request $request, $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);

        $currentUser = auth()->user();
        $currentKaryawanId = $currentUser->karyawan->kode_karyawan ?? null;

        // Validasi eksplisit: hanya assignee yang valid (tidak null) yang boleh input aktivitas
        if ($currentKaryawanId === null || $currentKaryawanId === '' || (string) $task->assignee_id !== (string) $currentKaryawanId) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya karyawan yang ditugaskan yang dapat mengisi aktivitas.'
            ], 403);
        }

        $request->validate([
            'activity' => 'required|string',
            'status' => 'required|string',
            'doc' => 'nullable|file|mimes:pdf,jpg,png,jpeg,docx|max:5120',
        ]);

        try {
            $docPath = null;
            if ($request->hasFile('doc')) {
                $docPath = $request->file('doc')->store('task_activities', 'public');
            }

            ProjectActivity::create([
                'project_task_id' => $task->id,
                'user_id' => $currentKaryawanId,
                'activity' => $request->activity,
                'status' => $request->status,
                'activity_date' => now(),
                'doc' => $docPath,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Aktivitas berhasil ditambahkan.'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan aktivitas'
            ], 500);
        }
    }

    /**
     * Mengambil daftar riwayat aktivitas harian dari sebuah tugas.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function getActivities($id): JsonResponse
    {
        $task = ProjectTask::with('project.administration.projectManager')->findOrFail($id);
        $this->authorize('view', $task);

        try {
            // PERBAIKAN: Gunakan 'user' saja, karena relasi 'user' sudah merujuk ke model Karyawan
            $activities = ProjectActivity::with('user')
                ->where('project_task_id', $id)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $activities
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil aktivitas'
            ], 500);
        }
    }
}