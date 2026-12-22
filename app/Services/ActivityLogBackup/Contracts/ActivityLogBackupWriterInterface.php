<?php

namespace App\Services\ActivityLogBackup\Contracts;

use App\Services\ActivityLogBackup\BackupWriteResult;

interface ActivityLogBackupWriterInterface
{
    public function driverName(): string;

    /**
     * Write a backup dataset for a period & log type using a chunked row producer.
     *
     * @param  array<int, string>  $headers
     * @param  callable(callable(array<int, array<int, mixed>>): void): int  $rowChunkProducer
     */
    public function write(string $period, string $logType, array $headers, callable $rowChunkProducer): BackupWriteResult;
}
