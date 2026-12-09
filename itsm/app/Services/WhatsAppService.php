<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $apiUrl;
    protected string $documentApiUrl;
    protected string $session;
    protected string $defaultTo;
    protected string $apiKey;
    protected bool $queueMessages = false;

    public function queueMessages(): void
    {
        $this->queueMessages = true;
    }

    public function __construct()
    {
        $this->apiUrl = config('services.whatsapp.api_url');
        $this->documentApiUrl = config('services.whatsapp.document_api_url');
        $this->session = config('services.whatsapp.session');
        $this->defaultTo = config('services.whatsapp.default_to');
        $this->apiKey = (string) config('services.whatsapp.api_key');
    }

    /**
     * Main method to send message via WhatsApp API
     */
    public function sendMessage(?string $to, string $message)
    {
        if ($this->queueMessages) {
            \App\Jobs\SendWhatsAppMessage::dispatch($to, $message);
            return true;
        }

        $targetNumber = $this->formatPhoneNumber($to);
        
        // Use default number (fallback) if target number is empty
        if (!$targetNumber) {
            $targetNumber = $this->defaultTo;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(8)->post($this->apiUrl . '?' . http_build_query(['key' => $this->apiKey]), [
                'session' => $this->session,
                'to'      => (string) $targetNumber,
                'text'    => $message,
            ]);

            if ($response->failed()) {
                Log::error('WhatsApp Notification HTTP failure', ['status' => $response->status()]);
                return false;
            }
            return $response->json();
        } catch (\Exception $e) {
            Log::error('WhatsApp Notification Error', ['exception' => get_class($e)]);
            return false;
        }
    }

    /**
     * Send a publicly accessible document through the WhatsApp API.
     */
    public function sendDocument(?string $to, string $url, string $documentName, ?string $caption = null)
    {
        $targetNumber = $this->formatPhoneNumber($to) ?: $this->defaultTo;

        try {
            $response = Http::post($this->documentApiUrl . '?' . http_build_query(['key' => $this->apiKey]), array_filter([
                'session'       => $this->session,
                'to'            => (string) $targetNumber,
                'document_url'  => $url,
                'document_name' => $documentName,
                'caption'       => $caption,
            ], fn ($value) => $value !== null && $value !== ''));

            return $response->json();
        } catch (\Exception $e) {
            Log::error('WhatsApp Document Notification Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Notification when new ticket is created
     */
    public function notifyTicketCreated(Ticket $ticket)
    {
        $to = $ticket->requester->phone ?? $this->defaultTo;
        
        $message  = "*[TICKET CREATED]*\n\n";
        $message .= "Ticket Number: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Priority: {$ticket->priority->name}\n";
        $message .= "Status: Open\n\n";
        $message .= "Your ticket has been successfully created and is waiting for IT team assignment.";

        return $this->sendMessage($to, $message);
    }

    /**
     * Notification when ticket is assigned to technician
     */
    public function notifyTicketAssigned(Ticket $ticket)
    {
        $to = $ticket->assignee->phone ?? $this->defaultTo;
        
        $message  = "*[TICKET ASSIGNED]*\n\n";
        $message .= "Ticket Number: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Assigned To: {$ticket->assignee->name}\n\n";
        $message .= "Ticket has been assigned. Please check the system for work details.";

        return $this->sendMessage($to, $message);
    }

    /**
     * Notification when ticket is resolved
     */
    public function notifyTicketResolved(Ticket $ticket)
    {
        $to = $ticket->requester->phone ?? $this->defaultTo;
        
        $message  = "*[TICKET RESOLVED]*\n\n";
        $message .= "Ticket Number: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Resolution Notes:\n{$ticket->resolution_notes}\n\n";
        $message .= "Your ticket has been resolved by the IT team. Please login to the system to give a rating and close your ticket.";

        return $this->sendMessage($to, $message);
    }

    public function notifyTicketClosed(Ticket $ticket)
    {
        // Send notification to technician who worked on this ticket
        $to = $ticket->assignee->phone ?? $this->defaultTo;
        
        // Ambil data rating (asumsikan relasi rating di Model Ticket menggunakan hasOne)
        $ratingData = $ticket->rating;
        $ratingValue = $ratingData ? $ratingData->rating : '-';
        $feedback = ($ratingData && $ratingData->feedback) ? $ratingData->feedback : '-';
        
        $message  = "*[TICKET CLOSED & RATED]*\n\n";
        $message .= "Ticket Number: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Rating: ⭐ {$ratingValue}/5\n";
        $message .= "Feedback: {$feedback}\n\n";
        $message .= "Ticket has been officially closed by Requester. Thank you for the IT team's hard work!";

        return $this->sendMessage($to, $message);
    }

    /**
     * Notification when ticket breaches SLA
     */
    public function notifySlaBreach(Ticket $ticket)
    {
        $to = $ticket->assignee->phone ?? $this->defaultTo;

        $message  = "⚠️ *[SLA BREACH ALERT]*\n\n";
        $message .= "Ticket Number: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Priority: " . ($ticket->priority->name ?? '-') . "\n";
        $message .= "Due Date: " . ($ticket->due_date?->format('d M Y H:i') ?? '-') . "\n\n";
        $message .= "This ticket has exceeded the SLA deadline. Please handle it immediately!";

        return $this->sendMessage($to, $message);
    }

    public function notifyAdminActivity(Ticket $ticket, string $actionName, string $actionBy)
    {
        // Always send to Admin number (defaultTo)
        $to = $this->defaultTo;
        
        $message  = "*[ADMIN ALERT - TICKET UPDATE]*\n\n";
        $message .= "Ticket: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Action: *{$actionName}*\n";
        $message .= "By: {$actionBy}\n";
        $message .= "Current Status: {$ticket->status}\n\n";
        $message .= "Please check ITSM system for more details.";

        return $this->sendMessage($to, $message);
    }

    /**
     * Blast notification to all Technicians and Admins when new ticket is created
     */
    public function blastNewTicketToAllTechnicians(Ticket $ticket)
    {
        $ticket->load(['requester', 'priority', 'category', 'company', 'vendor']);

        // Ambil semua user dengan role admin atau technician yang aktif
        $recipients = \App\Models\User::whereIn('role', ['admin', 'technician'])
            ->where('is_active', true)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get();

        $message  = "📢 *[NEW TICKET ALERT]*\n\n";
        $message .= "Ticket Number: *{$ticket->ticket_number}*\n";
        $message .= "Title: {$ticket->title}\n";
        $message .= "Priority: " . ($ticket->priority->name ?? '-') . "\n";
        $message .= "Category: " . ($ticket->category->name ?? '-') . "\n";
        $message .= "Requester: " . ($ticket->requester->name ?? '-') . "\n";
        $message .= "Company: " . ($ticket->company->name ?? '-') . "\n";
        $message .= "Location: " . ($ticket->vessel_name ?: ($ticket->location ?: 'Office')) . "\n";
        
        if ($ticket->vendor) {
            $message .= "Vendor: " . $ticket->vendor->name . "\n";
        }
        
        $message .= "\n📝 *Description:*\n" . \Illuminate\Support\Str::limit($ticket->description, 200) . "\n";
        $message .= "\n👉 *Detail:* " . route('tickets.show', $ticket->id);
        $message .= "\n\n_This ticket is not yet assigned. Please claim or wait for Admin assignment._";

        $sentCount = 0;
        foreach ($recipients as $user) {
            try {
                $this->sendMessage($user->phone, $message);
                $sentCount++;
                Log::info("WA Blast sent to {$user->name} ({$user->phone})");
            } catch (\Exception $e) {
                Log::error("WA Blast failed for {$user->name}: " . $e->getMessage());
            }
        }

        return $sentCount;
    }

    /**
     * Helper to format phone number (change prefix 0 to 62)
     */
    private function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) return null;

        // Remove non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Replace leading 0 with 62
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }
}