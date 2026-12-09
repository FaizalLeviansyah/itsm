<?php

namespace App\Http\Middleware;

use App\Models\Ticket;
use App\Models\TicketComment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateTicketSubmission
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->validate(['submission_key' => 'nullable|uuid']);
        $key = $request->input('submission_key');
        if (!$key) {
            return $next($request);
        }

        $lock = Cache::lock('ticket-submission:'.$key, 120);
        if (!$lock->get()) {
            return back()->with('error', 'This submission is still processing. Please check the ticket list before trying again.');
        }

        try {
            if ($request->routeIs('tickets.store')) {
                $ticket = Ticket::withTrashed()->where('submission_key', $key)->first();
                if ($ticket) {
                    abort_unless((int) $ticket->submission_user_id === (int) $request->user()->id, 409);
                    return redirect()->route('tickets.show', $ticket->id)->with('success', 'This ticket was already submitted.');
                }
            } else {
                $comment = TicketComment::where('submission_key', $key)->first();
                if ($comment) {
                    abort_unless((int) $comment->user_id === (int) $request->user()->id && (int) $comment->ticket_id === (int) $request->route('ticket')->id, 409);
                    return redirect()->route('tickets.show', $comment->ticket_id)->with('success', 'This comment was already submitted.');
                }
            }
            return $next($request);
        } finally {
            $lock->release();
        }
    }
}
