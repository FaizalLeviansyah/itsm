<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TicketSubmissionSafetyTest extends TestCase
{
    public function test_queued_messages_are_dispatched_individually_without_http_requests(): void
    {
        Queue::fake();
        Http::fake();
        $service = app(WhatsAppService::class);
        $service->queueMessages();
        $service->sendMessage('08123456789', 'Test message');

        Queue::assertPushed(SendWhatsAppMessage::class, fn ($job) => $job->phone === '08123456789' && $job->message === 'Test message');
        Http::assertNothingSent();
    }

    public function test_create_and_comment_routes_use_duplicate_submission_middleware(): void
    {
        foreach (['tickets.store', 'tickets.comment'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertContains(\App\Http\Middleware\PreventDuplicateTicketSubmission::class, $route->gatherMiddleware());
        }
    }
}
