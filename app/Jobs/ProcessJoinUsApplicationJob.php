<?php

namespace App\Jobs;

use App\Models\JoinUsApplication;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessJoinUsApplicationJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public JoinUsApplication $application)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // throw new \Exception('Simulasi gagal proses job');
        Log::info('Form kontak Join Us berhasil diproses.', [
            'name' => $this->application->name,
            'email' => $this->application->email,
        ]);
    }
}
