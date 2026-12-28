<?php

namespace App\Services\ActivityLogBackup;

use App\Models\ActivityLogBackup;
use Carbon\Carbon;

class ActivityLogSpreadsheetFormatter
{
    /**
     * @return array<int, string>
     */
    public function headersFor(string $logType): array
    {
        if ($logType === ActivityLogBackup::TYPE_UPTIME) {
            return [
                'ID',
                'Waktu Cek',
                'Created At',
                'URL',
                'HTTP Status',
                'Kondisi',
                'Response Time (ms)',
                'Detail',
                'IP Server',
            ];
        }

        return [
            'ID',
            'Waktu',
            'User ID',
            'Nama Karyawan',
            'Jabatan',
            'Divisi',
            'Status',
            'Method',
            'URL',
            'IP',
            'Platform',
            'Browser',
            'Device',
            'User Agent',
            'Detail',
        ];
    }

    public function sheetName(string $period, string $logType): string
    {
        $prefix = $logType === ActivityLogBackup::TYPE_UPTIME
            ? (string) config('activity-log-backup.google_sheets.uptime_sheet_prefix', 'Uptime_')
            : (string) config('activity-log-backup.google_sheets.activity_sheet_prefix', 'Activity_');

        $raw = $prefix . $period;
        // Strip characters disallowed in Excel & Google Sheets worksheet names
        $cleaned = preg_replace('/[\\\\\/\?\*\[\]\:]/', '-', $raw) ?? $raw;

        // Excel worksheet tab names are capped at 31 characters
        return mb_substr(trim($cleaned), 0, 31);
    }

    /**
     * @return array<int, mixed>
     */
    public function formatActivityRow(object $log, ?object $karyawan): array
    {
        return [
            (int) $log->id,
            $this->formatTimestamp($log->created_at ?? null),
            $this->sanitizeString($log->user_id ?? ''),
            $this->sanitizeString($karyawan->nama_lengkap ?? '-'),
            $this->sanitizeString($karyawan->jabatan ?? '-'),
            $this->sanitizeString($karyawan->divisi ?? '-'),
            $this->sanitizeString($log->status ?? ''),
            $this->sanitizeString($log->method ?? ''),
            $this->sanitizeString($log->url ?? ''),
            $this->sanitizeString($log->ip ?? ''),
            $this->sanitizeString($log->platform ?? ''),
            $this->sanitizeString($log->browser ?? ''),
            $this->sanitizeString($log->device ?? ''),
            $this->sanitizeString($log->user_agent ?? ''),
            $this->sanitizeString($log->detail ?? ''),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function formatUptimeRow(object $log): array
    {
        $kondisi = 'UNKNOWN';
        if ($log->is_up !== null) {
            $kondisi = ((int) $log->is_up === 1) ? 'UP' : 'DOWN';
        } elseif (is_numeric($log->status ?? null)) {
            $code = (int) $log->status;
            $kondisi = ($code >= 200 && $code < 300) ? 'UP' : 'DOWN';
        }

        return [
            (int) $log->id,
            $this->formatTimestamp($log->checked_at ?? $log->created_at ?? null),
            $this->formatTimestamp($log->created_at ?? null),
            $this->sanitizeString($log->url ?? ''),
            $this->sanitizeString($log->status ?? ''),
            $kondisi,
            $log->response_time_ms !== null ? (int) $log->response_time_ms : '',
            $this->sanitizeString($log->detail ?? ''),
            $this->sanitizeString($log->ip ?? ''),
        ];
    }

    /**
     * Neutralize Excel/CSV formula injection prefixes (=, +, -, @, tab, CR).
     */
    public function sanitizeString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        // Preserve single hyphen placeholder "-" safely without breaking display
        if ($str === '-') {
            return '-';
        }

        if (preg_match('/^[\=\+\-\@\t\r]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    private function formatTimestamp(mixed $timestamp): string
    {
        if (empty($timestamp)) {
            return '';
        }

        try {
            return Carbon::parse($timestamp)->timezone('Asia/Jakarta')->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return (string) $timestamp;
        }
    }
}
