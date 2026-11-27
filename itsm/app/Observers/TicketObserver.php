<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Models\User;
use App\Models\SlaPolicy;
use App\Notifications\TicketNotification;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TicketObserver
{
    protected WhatsAppService $waService;

    public function __construct(WhatsAppService $waService)
    {
        $this->waService = $waService;
    }

    /**
     * Handle the Ticket "creating" event.
     */
    public function creating(Ticket $ticket): void
    {
        // Resolve the priority name from the priority_id relationship
        if ($ticket->priority_id) {
            $priority = \App\Models\Priority::find($ticket->priority_id);
            if ($priority) {
                $sla = SlaPolicy::where('priority', $priority->name)->first();
                if ($sla) {
                    $ticket->due_date = Carbon::now()->addMinutes($sla->resolution_time_minutes);
                }
            }
        }
    }

    /**
     * Handle the Ticket "updated" event.
     */
    public function updated(Ticket $ticket): void
    {
        // 1. If Assignee changed (Assign / Reassign)
        if ($ticket->isDirty('assigned_to')) {
            $ticket->load(['assignee', 'requester', 'priority']);
            
            // 1. Notify new Technician (WA + Email)
            if ($ticket->assignee) {
                try {
                    $this->waService->sendMessage(
                        $ticket->assignee->phone,
                        "*[TICKET ASSIGNED]*\n\nA new ticket has been assigned to you:\n" .
                        "Ticket: *{$ticket->ticket_number}*\n" .
                        "Title: {$ticket->title}\n" .
                        "Priority: " . ($ticket->priority->name ?? '-') . "\n" .
                        "Please check the ITSM system to process."
                    );
                    $ticket->assignee->notify(new TicketNotification($ticket, 'assigned'));
                } catch (\Exception $e) {
                    Log::error('Failed to send assign notification to technician: ' . $e->getMessage());
                }
            }

            // 2. Notify Requester (WA + Email)
            if ($ticket->requester && $ticket->requester->phone) {
                try {
                    $techName = $ticket->assignee->name ?? 'Technician';
                    $this->waService->sendMessage(
                        $ticket->requester->phone,
                        "*[TICKET UPDATE]*\n\nYour ticket *{$ticket->ticket_number}* has been assigned and is now being handled by *{$techName}*."
                    );
                    $ticket->requester->notify(new TicketNotification($ticket, 'assigned'));
                } catch (\Exception $e) {
                    Log::error('Failed to send assign notification to requester: ' . $e->getMessage());
                }
            }
        }

        // 2. If Status changed - Send WA + Email
        if ($ticket->isDirty('status')) {
            $ticket->load(['assignee', 'requester', 'priority']);
            $newStatus = $ticket->status;

            $recipients = collect();
            if ($ticket->requester) $recipients->push($ticket->requester);
            if ($ticket->assignee) $recipients->push($ticket->assignee);
            
            // Include admins to monitor
            $admins = User::where('role', 'admin')->where('is_active', true)->get();
            $recipients = $recipients->merge($admins)->unique('id');

            // Build WA message for status change
            $statusLabel = ucfirst(str_replace('_', ' ', $newStatus));
            $waMessage = "*[TICKET STATUS UPDATE]*\n\n" .
                "Ticket: *{$ticket->ticket_number}*\n" .
                "Title: {$ticket->title}\n" .
                "New Status: *{$statusLabel}*\n" .
                "Priority: " . ($ticket->priority->name ?? '-') . "\n\n" .
                "👉 " . route('tickets.show', $ticket->id);

            foreach ($recipients as $user) {
                try {
                    // Send Email
                    $user->notify(new TicketNotification($ticket, $newStatus));
                    
                    // Send WA
                    if ($user->phone) {
                        $this->waService->sendMessage($user->phone, $waMessage);
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to send status update to {$user->email}: " . $e->getMessage());
                }
            }
        }
    }

    public function deleted(Ticket $ticket): void {}
    public function restored(Ticket $ticket): void {}
    public function forceDeleted(Ticket $ticket): void {}
}