<?php

namespace App\Console\Commands;

use App\Services\ExamSessionService;
use Illuminate\Console\Command;

class CloseExpiredExamAttempts extends Command
{
    protected $signature = 'cbt:close-expired-attempts';

    protected $description = 'Tutup otomatis seluruh sesi ujian (exam_attempts) in_progress yang sudah melewati expires_at + 1 menit dan hitung nilainya.';

    public function handle(ExamSessionService $examSessionService): int
    {
        $closedCount = $examSessionService->closeExpiredAttempts();

        $this->info("Selesai memproses sesi kedaluwarsa. Total ditutup: {$closedCount}.");

        return self::SUCCESS;
    }
}
