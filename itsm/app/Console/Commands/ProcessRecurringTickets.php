<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProcessRecurringTickets extends Command
{
    protected $signature = 'tickets:process-recurring';
    protected $description = 'Create new tickets for recurring scheduled tickets';

    public function handle(WhatsAppService $waService): void
    {
        $today = Carbon::today();
        $recurringTickets = Ticket::where('is_scheduled', true)
            ->whereIn('schedule_type', ['daily', 'weekly', 'monthly', 'yearly'])
            ->whereIn('status', ['closed', 'resolved'])
            ->whereNotNull('scheduled_date')
            ->get();

        $createdCount = 0;
        foreach ($recurringTickets as $oldTicket) {
            $lastDate = Carbon::parse($oldTicket->scheduled_date);
            $nextDate = $this->getNextDate($lastDate, $oldTicket->schedule_type);

            if ($nextDate->lessThanOrEqualTo($today)) {
                $newTicket = $this->createTicket($oldTicket, $nextDate);
                if ($newTicket) {
                    $createdCount++;
                    $this->notifyTicket($newTicket, $waService);
                    $this->info("Created: {$newTicket->ticket_number}");
                }
            }
        }
        $this->info("Total created: {$createdCount}");
    }

    private function getNextDate(Carbon $date, string $freq): Carbon
    {
        return match($freq) {
            'daily' => $date->copy()->addDay(),
            'weekly' => $date->copy()->addWeek(),
            'monthly' => $date->copy()->addMonth(),
            'yearly' => $date->copy()->addYear(),
            default => $date->copy()->addDay(),
        };
    }

    private function createTicket(Ticket $old, Carbon $schedDate): ?Ticket
    {
        try {
            $endDate = $old->scheduled_end_date 
                ? $schedDate->copy()->addMinutes(Carbon::parse($old->scheduled_date)->diffInMinutes($old->scheduled_end_date))
                : null;

            $ticket = DB::transaction(function () use ($old, $schedDate, $endDate) {
                // Serialize workers for this parent, including independently started commands.
                Ticket::whereKey($old->id)->lockForUpdate()->firstOrFail();
                if (Ticket::withTrashed()->where('recurring_parent_id', $old->id)->exists()
                    || TicketHistory::where('note', "Auto-created recurring from {$old->ticket_number}")->exists()) {
                    return null;
                }

                $ticket = Ticket::create([
                'recurring_parent_id' => $old->id,
                'ticket_number' => Ticket::generateTicketNumber(),
                'public_token' => Str::random(40),
                'title' => $old->title,
                'description' => $old->description . "\n\n---\n_[Recurring: {$old->ticket_number}]_",
                'vendor_id' => $old->vendor_id, 'category_id' => $old->category_id,
                'sub_category_id' => $old->sub_category_id, 'priority_id' => $old->priority_id,
                'requester_id' => $old->requester_id, 'company_id' => $old->company_id,
                'type' => $old->type, 'impact' => $old->impact, 'urgency' => $old->urgency,
                'location' => $old->location, 'vessel_name' => $old->vessel_name,
                'status' => 'open', 'assigned_to' => $old->assigned_to,
                'due_date' => $schedDate->copy()->addHours(24),
                'is_scheduled' => true, 'scheduled_date' => $schedDate,
                'scheduled_end_date' => $endDate, 'schedule_type' => $old->schedule_type,
                'schedule_notes' => $old->schedule_notes, 'reminder_days_before' => $old->reminder_days_before,
                'schedule_reminder_sent' => false,
            ]);

            TicketHistory::create([
                'ticket_id' => $ticket->id, 'user_id' => $old->requester_id,
                'field' => 'status', 'new_value' => 'open',
                'note' => "Auto-created recurring from {$old->ticket_number}",
            ]);
                return $ticket;
            });
            return $ticket;
        } catch (\Exception $e) {
            Log::error("Recurring ticket error: " . $e->getMessage());
            return null;
        }
    }

    private function notifyTicket(Ticket $ticket, WhatsAppService $wa): void
    {
        $ticket->load(['requester', 'assignee']);
        $msg = "🔄 *[RECURRING TICKET]*\n\nTicket: *{$ticket->ticket_number}*\nTitle: {$ticket->title}\nSchedule: " 
            . Carbon::parse($ticket->scheduled_date)->format('d M Y, H:i') . "\n\n👉 " . route('tickets.show', $ticket->id);
        
        if ($ticket->requester?->phone) $wa->sendMessage($ticket->requester->phone, $msg);
        if ($ticket->assignee?->phone) $wa->sendMessage($ticket->assignee->phone, $msg);
    }
}
