<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSlaBreach extends Command
{
    protected $signature = 'tickets:check-sla';
    protected $description = 'Check for SLA breaches and send notifications';

    public function handle(WhatsAppService $waService): void
    {
        $breachedTickets = Ticket::with(['priority', 'requester', 'assignee'])
            ->whereNotIn('status', ['resolved', 'closed', 'cancelled'])
            ->where('sla_breached', false)
            ->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->get();

        foreach ($breachedTickets as $ticket) {
            $ticket->update(['sla_breached' => true]);
            
            // Send WA notification
            $waService->notifySlaBreach($ticket);
            
            // Send Email notification to assignee, requester, and admins
            $this->sendSlaBreachEmailNotification($ticket, $waService);
            
            $this->info("SLA breached: {$ticket->ticket_number}");
        }

        $this->info("Checked. {$breachedTickets->count()} tickets breached SLA.");
    }

    /**
     * Send SLA Breach email notification to relevant parties
     */
    private function sendSlaBreachEmailNotification(Ticket $ticket, WhatsAppService $waService): void
    {
        $recipients = collect();

        // Add assignee
        if ($ticket->assignee) {
            $recipients->push($ticket->assignee);
        }

        // Add requester
        if ($ticket->requester) {
            $recipients->push($ticket->requester);
        }

        // Add all active admins
        $admins = User::where('role', 'admin')->where('is_active', true)->get();
        $recipients = $recipients->merge($admins)->unique('id');

        $dueDate = $ticket->due_date ? $ticket->due_date->format('d M Y, H:i') : '-';

        foreach ($recipients as $user) {
            try {
                // Send Email
                $user->notify(new TicketNotification(
                    $ticket,
                    'sla_breach',
                    "SLA deadline was {$dueDate}"
                ));

                // Send WA to admins who might not have received via notifySlaBreach
                if ($user->role === 'admin' && $user->phone && $user->id !== $ticket->assigned_to) {
                    $waService->sendMessage(
                        $user->phone,
                        "🚨 *[SLA BREACH ALERT]*\n\n" .
                        "Ticket: *{$ticket->ticket_number}*\n" .
                        "Title: {$ticket->title}\n" .
                        "Priority: " . ($ticket->priority->name ?? '-') . "\n" .
                        "Due Date: {$dueDate}\n" .
                        "Assignee: " . ($ticket->assignee->name ?? 'Unassigned') . "\n\n" .
                        "This ticket has exceeded the SLA deadline!"
                    );
                }
            } catch (\Exception $e) {
                Log::error("Failed to send SLA breach notification to {$user->email}: " . $e->getMessage());
            }
        }
    }
}
