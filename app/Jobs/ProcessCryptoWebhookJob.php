<?php

namespace App\Jobs;

use App\Models\CryptoWebhook;
use App\Services\CryptoService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ProcessCryptoWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function middleware(): array
    {
        return [
            new WithoutOverlapping('crypto-webhook-' . $this->webhookId),
        ];
    }

    public function __construct(public int $webhookId) {}

    public function handle(CryptoService $service): void
    {
        $service->process($this->webhookId);
    }
}
