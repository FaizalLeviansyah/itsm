<?php

namespace Tests\Feature;

use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.whatsapp.api_url', 'https://wa.example.test/message/send-text');
        config()->set('services.whatsapp.document_api_url', 'https://wa.example.test/message/send-document');
        config()->set('services.whatsapp.session', 'notification');
        config()->set('services.whatsapp.default_to', '628563339320');
        config()->set('services.whatsapp.api_key', 'test-api-key');
    }

    public function test_text_message_contains_the_api_key(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        $result = app(WhatsAppService::class)->sendMessage('0856-3339-320', 'Hello notif');

        $this->assertSame(['success' => true], $result);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://wa.example.test/message/send-text?key=test-api-key'
                && $request['session'] === 'notification'
                && $request['to'] === '628563339320'
                && $request['text'] === 'Hello notif';
        });
    }

    public function test_document_message_contains_the_api_key(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        $result = app(WhatsAppService::class)->sendDocument(
            '628563339320',
            'https://example.test/document.pdf',
            'document.pdf',
            'Test document'
        );

        $this->assertSame(['success' => true], $result);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://wa.example.test/message/send-document?key=test-api-key'
                && $request['session'] === 'notification'
                && $request['to'] === '628563339320'
                && $request['document_url'] === 'https://example.test/document.pdf'
                && $request['document_name'] === 'document.pdf'
                && $request['caption'] === 'Test document';
        });
    }
}
