<?php

namespace App\Http\Controllers;

use App\Models\eksam;
use App\Models\RKM;
use App\Services\InixlatteQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class InixlatteQrController extends Controller
{
    private const WEBINAR_COMPANIES = [479, 689];

    public function __construct(private readonly InixlatteQrService $qrService)
    {
        $this->middleware('auth');
    }

    /**
     * Endpoint JSON on-demand untuk dropdown Actions di halaman Index RKM.
     */
    public function rkmGroupData(Request $request): JsonResponse
    {
        $ids = $this->parseRkmIds((string) $request->query('ids', ''));
        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'ID RKM tidak valid.',
            ], 422);
        }

        $rkms = $this->loadAuthorizedRkmGroup($ids);
        $payload = $this->buildPayloadForGroup($rkms);

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    public function showRkm(Request $request, RKM $rkm, ?string $type = null): View
    {
        $requestedIds = $this->parseRkmIds((string) $request->query('ids', ''));
        $ids = empty($requestedIds)
            ? [(int) $rkm->id]
            : array_values(array_unique(array_merge([(int) $rkm->id], $requestedIds)));

        $rkms = $this->loadAuthorizedRkmGroup($ids);
        $payload = $this->buildPayloadForGroup($rkms);
        $activeType = $this->resolveActiveType($payload, $type);

        return view('inixlatte.qr-projector', [
            'qrPayload' => $payload,
            'activeType' => $activeType,
            'backUrl' => url('/rkm'),
        ]);
    }

    public function showExam(eksam $exam, ?string $type = null): View
    {
        $payload = $this->qrService->buildForExam($exam);
        $activeType = $this->resolveActiveType($payload, $type);

        return view('inixlatte.qr-projector', [
            'qrPayload' => $payload,
            'activeType' => $activeType,
            'backUrl' => route('exam.operasional'),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function parseRkmIds(string $raw): array
    {
        return collect(explode(',', $raw))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50)
            ->values()
            ->all();
    }

    /**
     * @param array<int, int> $ids
     * @return Collection<int, RKM>
     */
    private function loadAuthorizedRkmGroup(array $ids): Collection
    {
        $rkms = RKM::with(['materi:id,nama_materi', 'perusahaan:id,nama_perusahaan'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        if ($rkms->isEmpty()) {
            abort(404, 'Data RKM tidak ditemukan.');
        }

        foreach ($rkms as $row) {
            $this->authorizeRkmAccess($row);
        }

        return $rkms;
    }

    /**
     * @param Collection<int, RKM> $rkms
     * @return array<string, mixed>
     */
    private function buildPayloadForGroup(Collection $rkms): array
    {
        $rkmIds = $rkms->pluck('id')->all();
        $exams = eksam::with('kodeeksam:kode_exam,nama_exam')->whereIn('id_rkm', $rkmIds)->orderBy('id')->get();
        // Jika hanya ada 1 exam di grup RKM ini, ikutkan id_exam; jika multi-exam biarkan rkm memfilter
        $singleExam = $exams->count() === 1 ? $exams->first() : null;

        return $this->qrService->buildForRkmGroup($rkms, $exams->isNotEmpty(), $singleExam);
    }

    private function authorizeRkmAccess(RKM $rkm): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }

        $isWebinarAllowed = $user->can('View RKM Webinar')
            && $rkm->event === 'Webinar'
            && in_array((int) $rkm->perusahaan_key, self::WEBINAR_COMPANIES, true);

        abort_unless(
            $user->can('View RKM')
            || $isWebinarAllowed
            || $user->can('Daftar Peserta Exam')
            || $user->can('Fitur Penilaian Exam'),
            403
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveActiveType(array $payload, ?string $requestedType): string
    {
        $items = $payload['items'] ?? [];
        if ($requestedType !== null && $requestedType !== '') {
            if (!in_array($requestedType, InixlatteQrService::VALID_TYPES, true) || !isset($items[$requestedType])) {
                abort(404, 'Jenis QR tidak tersedia untuk sesi ini.');
            }

            return $requestedType;
        }

        return (string) ($payload['default_type'] ?? array_key_first($items) ?? 'feedback');
    }
}
