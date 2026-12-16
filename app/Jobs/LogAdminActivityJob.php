<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class LogAdminActivityJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $adminName,
        public string $module,
        public string $action,
        public string $itemTitle
    ) {}

    public function handle(): void
    {
        Log::info("[AUDIT LOG] Admin '{$this->adminName}' melakukan aksi '{$this->action}' pada modul {$this->module}: {$this->itemTitle}");
    }
}