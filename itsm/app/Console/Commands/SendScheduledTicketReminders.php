<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendScheduledTicketReminders extends Command
{
    protected $signature = 'tickets:send-schedule-reminders';
    protected $description = 'Send reminder notifications for scheduled tickets based on reminder_days_before setting';

    public function handle(WhatsAppService $waService): void
    {
        $today = Carbon::today();

        // Get scheduled tickets that haven't sent reminder and not closed/resolved
        $tickets = Ticket::where('is_scheduled', true)
            ->where('schedule_reminder_sent', false)
            ->whereNotIn('status', ['closed', 'resolved', 'cancelled'])
            ->whereNotNull('scheduled_date')
            ->where('reminder_days_before', '>', 0)
            ->get();

        $sentCount = 0;

        foreach ($tickets as $ticket) {
            $scheduledDate = Carbon::parse($ticket->scheduled_date)->startOfDay();
            $reminderDate = $scheduledDate->copy()->subDays($ticket->reminder_days_before);

            // If today is the reminder day or past it (but before scheduled date)
            if ($today->greaterThanOrEqualTo($reminderDate) && $today->lessThan($scheduledDate)) {
                $this->sendReminder($ticket, $waService);
                
                $ticket->update(['schedule_reminder_sent' => true]);
                $sentCount++;
                
                $this->info("Reminder sent for ticket: {$ticket->ticket_number}");
            }
        }

        $this->info("Total reminders sent: {$sentCount}");
        Log::info("Scheduled Ticket Reminders: {$sentCount} reminders sent.");
    }

    private function sendReminder(Ticket $ticket, WhatsAppService $waService): void
    {
        $ticket->load(['requester', 'assignee', 'priority', 'category']);

        $daysUntil = Carbon::today()->diffInDays(Carbon::parse($ticket->scheduled_date));
        $scheduleInfo = $daysUntil == 0 ? 'TODAY' : "D-{$daysUntil}";

        $message = "🔔 *[SCHEDULED TICKET REMINDER]*\n\n";
        $message .= "📅 *{$scheduleInfo}* - Schedule is approaching!\n\n";
        $message .= "• Ticket: *{$ticket->ticket_number}*\n";
        $message .= "• Title: {$ticket->title}\n";
        $message .= "• Category: " . ($ticket->category->name ?? '-') . "\n";
        $message .= "• Priority: " . ($ticket->priority->name ?? '-') . "\n";
        $message .= "• Scheduled: " . Carbon::parse($ticket->scheduled_date)->format('d M Y, H:i') . "\n";
        
        if ($ticket->scheduled_end_date) {
            $message .= "• End Time: " . Carbon::parse($ticket->scheduled_end_date)->format('d M Y, H:i') . "\n";
        }
        
        if ($ticket->schedule_notes) {
            $message .= "\n📝 *Notes:* {$ticket->schedule_notes}\n";
        }
        
        $message .= "\n👉 *Detail:* " . route('tickets.show', $ticket->id);

        // Send to Requester (WA + Email)
        if ($ticket->requester) {
            try {
                if ($ticket->requester->phone) {
                    $waService->sendMessage($ticket->requester->phone, $message);
                }
                $ticket->requester->notify(new TicketNotification($ticket, 'schedule_reminder', "Reminder: Ticket schedule {$scheduleInfo}"));
            } catch (\Exception $e) {
                Log::error("Failed to send reminder to requester: " . $e->getMessage());
            }
        }

        // Send to Assignee (WA + Email)
        if ($ticket->assignee) {
            try {
                if ($ticket->assignee->phone) {
                    $waService->sendMessage($ticket->assignee->phone, $message);
                }
                $ticket->assignee->notify(new TicketNotification($ticket, 'schedule_reminder', "Reminder: Ticket schedule {$scheduleInfo}"));
            } catch (\Exception $e) {
                Log::error("Failed to send reminder to assignee: " . $e->getMessage());
            }
        }

        // Send to all Admins (WA + Email)
        $admins = User::where('role', 'admin')->where('is_active', true)->get();
        foreach ($admins as $admin) {
            try {
                if ($admin->phone) {
                    $waService->sendMessage($admin->phone, $message);
                }
                $admin->notify(new TicketNotification($ticket, 'schedule_reminder', "Reminder: Ticket schedule {$scheduleInfo}"));
            } catch (\Exception $e) {
                Log::error("Failed to send reminder to admin {$admin->email}: " . $e->getMessage());
            }
        }
    }
}
