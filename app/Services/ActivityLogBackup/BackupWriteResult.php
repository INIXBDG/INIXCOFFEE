<?php

namespace App\Services\ActivityLogBackup;

class BackupWriteResult
{
    public function __construct(
        public readonly string $driver,
        public readonly int $rowsWritten,
        public readonly ?string $spreadsheetId = null,
        public readonly ?string $sheetName = null,
        public readonly ?string $localFilePath = null,
    ) {
    }
}
