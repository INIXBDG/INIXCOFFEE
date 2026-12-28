<?php

namespace App\Services;

use App\Models\activityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;

class ActivityLogRecorder
{
    /**
     * Exact request keys omitted completely from logged payload details.
     */
    private const IGNORED_KEYS = [
        '_token',
        '_method',
    ];

    /**
     * Case-insensitive key fragments whose values must always be redacted.
     */
    private const SENSITIVE_KEY_FRAGMENTS = [
        'password',
        'passwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'otp',
        'pin',
        'credit_card',
        'cvv',
        'signature',
        'ttd',
    ];

    private const MAX_VARCHAR = 255;
    private const MAX_URL_LENGTH = 2000;
    private const MAX_DETAIL_LENGTH = 4000;
    private const MAX_STRING_VALUE = 500;
    private const MAX_ARRAY_ITEMS = 50;
    private const MAX_DEPTH = 5;

    public function record(
        ?Request $request,
        int|string|null $userId,
        string $status,
        ?string $detail = null
    ): ?activityLog {
        $request ??= request();

        $rawUserAgent = $request instanceof Request
            ? (string) ($request->header('User-Agent') ?? '')
            : '';

        $agent = new Agent();
        if ($rawUserAgent !== '') {
            $agent->setUserAgent($rawUserAgent);
        }

        $url = $request instanceof Request ? $request->fullUrl() : null;
        $ip = $request instanceof Request ? $request->ip() : null;
        $method = $request instanceof Request ? strtoupper($request->method()) : null;

        try {
            return activityLog::create([
                'user_id' => $userId !== null ? (string) $userId : null,
                'status' => $this->clampVarchar($status),
                'url' => $url !== null ? Str::limit($url, self::MAX_URL_LENGTH, '...') : null,
                'ip' => $this->clampVarchar($ip),
                'user_agent' => $this->clampVarchar($rawUserAgent),
                'platform' => $this->clampVarchar($agent->platform()),
                'browser' => $this->clampVarchar($agent->browser()),
                'device' => $this->clampVarchar($agent->device()),
                'method' => $this->clampVarchar($method),
                'detail' => $detail !== null ? Str::limit($detail, self::MAX_DETAIL_LENGTH, '...') : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan activity log', [
                'user_id' => $userId,
                'status' => $status,
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function buildRequestDetail(Request $request): ?string
    {
        $method = strtoupper($request->method());

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $sanitized = $this->sanitizeArray($request->all());
            if ($sanitized === []) {
                return null;
            }

            $encoded = json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                return null;
            }

            return Str::limit($encoded, self::MAX_DETAIL_LENGTH, '...');
        }

        if ($method === 'DELETE') {
            return $this->buildDeleteDetail($request);
        }

        return null;
    }

    private function buildDeleteDetail(Request $request): string
    {
        $idParam = $request->route('id');
        if ($idParam !== null && $idParam !== '') {
            return 'Deleted ID: ' . $this->stringifyRouteParameter($idParam);
        }

        $parameters = $request->route()?->parameters() ?? [];
        if (empty($parameters)) {
            return 'Deleted';
        }

        if (count($parameters) === 1) {
            $onlyValue = reset($parameters);

            return 'Deleted ID: ' . $this->stringifyRouteParameter($onlyValue);
        }

        $parts = [];
        foreach ($parameters as $key => $value) {
            $parts[] = $key . ': ' . $this->stringifyRouteParameter($value);
        }

        return 'Deleted (' . implode(', ', $parts) . ')';
    }

    private function stringifyRouteParameter(mixed $value): string
    {
        if ($value instanceof Model) {
            return (string) $value->getKey();
        }

        if (is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))) {
            return (string) $value;
        }

        return '[object]';
    }

    private function sanitizeArray(array $data, int $depth = 0): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return ['_truncated' => true];
        }

        $result = [];
        $count = 0;

        foreach ($data as $key => $value) {
            $keyString = (string) $key;

            if (in_array(strtolower($keyString), self::IGNORED_KEYS, true)) {
                continue;
            }

            if ($count >= self::MAX_ARRAY_ITEMS) {
                $result['_truncated_keys'] = count($data) - $count;
                break;
            }
            $count++;

            if ($this->isSensitiveKey($keyString)) {
                $result[$keyString] = '[REDACTED]';
                continue;
            }

            $result[$keyString] = $this->sanitizeValue($value, $depth + 1);
        }

        return $result;
    }

    private function sanitizeValue(mixed $value, int $depth): mixed
    {
        if ($value instanceof UploadedFile) {
            return '[file: ' . $value->getClientOriginalName() . ']';
        }

        if (is_array($value)) {
            return $this->sanitizeArray($value, $depth);
        }

        if (is_string($value)) {
            if (preg_match('/^data:[^;]+;base64,/i', $value) === 1) {
                return '[omitted base64 data]';
            }

            if (mb_strlen($value) > self::MAX_STRING_VALUE) {
                return Str::limit($value, self::MAX_STRING_VALUE, '...[truncated]');
            }

            return $value;
        }

        if (is_scalar($value) || $value === null) {
            return $value;
        }

        return '[object]';
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function clampVarchar(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return Str::limit($trimmed, self::MAX_VARCHAR, '');
    }
}
