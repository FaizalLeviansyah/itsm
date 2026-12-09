<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    // A timeout may occur after the provider accepted a message. Do not retry
    // automatically without provider-side idempotency support.
    public int $tries = 1;
    public int $timeout = 20;

    public function __construct(public ?string $phone, public string $message) {}

    public function handle(WhatsAppService $service): void
    {
        if ($service->sendMessage($this->phone, $this->message) === false) {
            throw new \RuntimeException('WhatsApp delivery failed; check the service log before retrying.');
        }
    }
}
