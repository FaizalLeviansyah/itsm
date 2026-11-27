<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Ticket;
use Carbon\Carbon;

class AutoCloseResolvedTickets extends Command
{
    protected $signature = 'tickets:auto-close';
    protected $description = 'Auto-close resolved tickets that exceed 3 days without response';

    public function handle()
    {
        $threshold = Carbon::now()->subDays(3);

        $affected = Ticket::where('status', 'resolved')
            ->where('updated_at', '<=', $threshold)
            ->update([
                'status' => 'closed',
                'closed_at' => Carbon::now(),
            ]);

        $this->info("Successfully closed {$affected} resolved tickets.");
    }
}