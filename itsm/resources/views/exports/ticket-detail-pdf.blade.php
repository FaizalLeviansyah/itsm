<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Ticket Report - {{ $ticket->ticket_number }}</title>
    <style>
        @page { margin: 90px 30px 70px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }

        header { position: fixed; top: -70px; left: 0px; right: 0px; height: 70px; }
        footer { position: fixed; bottom: -50px; left: 0px; right: 0px; height: 40px; font-size: 8px; color: #94a3b8; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 6px; }
        .page-number:before { content: counter(page); }

        .doc-header { border-bottom: 2px solid #1e40af; padding-bottom: 8px; margin-bottom: 4px; }
        .doc-header table { width: 100%; }
        .doc-header .brand { font-size: 15px; font-weight: bold; color: #1e40af; }
        .doc-header .subtitle { font-size: 8px; color: #64748b; }
        .doc-header .meta { text-align: right; font-size: 8px; color: #64748b; }

        .title-block { margin: 14px 0 10px; }
        .ticket-number { font-size: 9px; color: #64748b; letter-spacing: 0.5px; }
        .ticket-title { font-size: 15px; font-weight: bold; color: #0f172a; margin: 3px 0 6px; }

        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 8px; font-weight: bold; margin-right: 4px; text-transform: uppercase; }
        .badge-critical { background: #fee2e2; color: #b91c1c; }
        .badge-high { background: #ffedd5; color: #c2410c; }
        .badge-medium { background: #fef3c7; color: #b45309; }
        .badge-low { background: #f1f5f9; color: #475569; }
        .badge-breach { background: #fee2e2; color: #dc2626; }
        .badge-status { background: #dbeafe; color: #1e40af; }

        .section { margin-bottom: 14px; }
        .section-title { font-size: 11px; font-weight: bold; color: #1e40af; border-left: 3px solid #1e40af; padding-left: 7px; margin-bottom: 7px; }

        .box { border: 1px solid #e2e8f0; border-radius: 4px; padding: 10px 12px; background: #f8fafc; }
        .grid-2 { width: 100%; }
        .grid-2 td { width: 50%; vertical-align: top; padding: 0 6px 0 0; }

        .info-table { width: 100%; }
        .info-table td { padding: 3px 0; font-size: 9.5px; vertical-align: top; }
        .info-label { color: #64748b; width: 38%; }
        .info-value { color: #0f172a; font-weight: 600; }

        .desc-box { border: 1px solid #e2e8f0; border-radius: 4px; padding: 10px 12px; background: #ffffff; white-space: pre-wrap; line-height: 1.5; font-size: 9.5px; }

        .sla-progress-outer { width: 100%; background: #e2e8f0; height: 7px; border-radius: 4px; }
        .sla-progress-inner { height: 7px; border-radius: 4px; }

        .attachment-row { border: 1px solid #e2e8f0; border-radius: 4px; padding: 6px 8px; margin-bottom: 6px; background: #ffffff; }
        .attachment-row .fname { font-size: 9px; font-weight: 600; color: #334155; }
        .attachment-row .fmeta { font-size: 8px; color: #94a3b8; }
        .evidence-img { max-width: 100%; max-height: 320px; border: 1px solid #e2e8f0; border-radius: 4px; margin-top: 4px; }

        .timeline-item { border-left: 2px solid #cbd5e1; padding: 0 0 10px 12px; margin-left: 4px; position: relative; }
        .timeline-item:before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #1e40af; position: absolute; left: -4.5px; top: 3px; }
        .timeline-item.internal:before { background: #d97706; }
        .timeline-item.history:before { background: #64748b; }
        .timeline-card { border: 1px solid #e2e8f0; border-radius: 4px; padding: 8px 10px; background: #ffffff; }
        .timeline-card.internal { background: #fffbeb; border-color: #fde68a; }
        .timeline-card.history { background: #f8fafc; }
        .timeline-meta { font-size: 8px; color: #94a3b8; margin-bottom: 3px; }
        .timeline-user { font-weight: bold; color: #0f172a; font-size: 9.5px; }
        .timeline-content { font-size: 9.5px; color: #334155; line-height: 1.4; white-space: pre-wrap; margin-top: 2px; }
        .tag-internal { font-size: 7.5px; background: #fde68a; color: #92400e; padding: 1px 5px; border-radius: 3px; font-weight: bold; margin-left: 4px; }

        .rating-box { border: 1px solid #bfdbfe; background: #eff6ff; border-radius: 4px; padding: 10px 12px; }
        .stars { color: #f59e0b; font-size: 11px; }

        .signoff-table { width: 100%; margin-top: 24px; }
        .signoff-table td { width: 50%; text-align: center; font-size: 9px; color: #475569; padding-top: 40px; border-top: 1px solid #94a3b8; }
    </style>
</head>
<body>
    <header>
        <div class="doc-header">
            <table>
                <tr>
                    <td style="width: 60%;">
                        <div class="brand">Amarin ITSM - Ticket Report</div>
                        <div class="subtitle">IT Service Management System | Evidence Documentation</div>
                    </td>
                    <td class="meta">
                        Generated: {{ $generatedAt->format('d M Y H:i') }}<br>
                        By: {{ $generatedBy->name }}
                    </td>
                </tr>
            </table>
        </div>
    </header>

    <footer>
        Amarin Ship Management - IT Service Management System | Confidential &bull; Ticket {{ $ticket->ticket_number }} &bull; Page <span class="page-number"></span>
    </footer>

    <div class="title-block">
        <div class="ticket-number">TICKET {{ $ticket->ticket_number }}</div>
        <div class="ticket-title">{{ $ticket->title }}</div>
        <div>
            @php
                $prioritySlug = strtolower($ticket->priority->name ?? 'low');
                $prioBadgeClass = match(true) {
                    str_contains($prioritySlug, 'critical') => 'badge-critical',
                    str_contains($prioritySlug, 'high') => 'badge-high',
                    str_contains($prioritySlug, 'medium') => 'badge-medium',
                    default => 'badge-low',
                };
                $statusLabel = $ticket->status === 'resolved' ? 'Resolved (Waiting Confirmation)' : ucfirst(str_replace('_', ' ', $ticket->status));
            @endphp
            <span class="badge {{ $prioBadgeClass }}">{{ $ticket->priority->name ?? '-' }} Priority</span>
            <span class="badge badge-status">{{ $statusLabel }}</span>
            @if($ticket->is_overdue)
                <span class="badge badge-breach">SLA BREACH</span>
            @elseif($ticket->sla_breached)
                <span class="badge badge-breach">SLA WAS BREACHED</span>
            @endif
        </div>
    </div>

    <!-- Requester & Assignee -->
    <table class="grid-2">
        <tr>
            <td>
                <div class="section-title">Requester Info</div>
                <div class="box">
                    <table class="info-table">
                        <tr><td class="info-label">Name</td><td class="info-value">{{ $ticket->requester->name ?? '-' }}</td></tr>
                        <tr><td class="info-label">Company</td><td class="info-value">{{ $ticket->company->name ?? '-' }}</td></tr>
                        <tr><td class="info-label">Email</td><td class="info-value">{{ $ticket->requester->email ?? '-' }}</td></tr>
                        @if($ticket->vessel_name)
                        <tr><td class="info-label">Vessel</td><td class="info-value">{{ $ticket->vessel_name }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="section-title">Assignee Info</div>
                <div class="box">
                    <table class="info-table">
                        <tr><td class="info-label">Technician/Admin</td><td class="info-value">{{ $ticket->assignee->name ?? 'Unassigned' }}</td></tr>
                        @if($ticket->vendor)
                        <tr><td class="info-label">Vendor</td><td class="info-value">{{ $ticket->vendor->name }}</td></tr>
                        @endif
                        <tr><td class="info-label">Category</td><td class="info-value">{{ $ticket->category->name ?? '-' }}</td></tr>
                        <tr><td class="info-label">Type</td><td class="info-value">{{ ucfirst(str_replace('_',' ', $ticket->type)) }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- SLA Information -->
    <div class="section">
        <div class="section-title">SLA Information</div>
        <div class="box">
            <table class="info-table">
                <tr>
                    <td class="info-label">Created</td>
                    <td class="info-value">{{ $ticket->created_at->format('d M Y H:i') }}</td>
                    <td class="info-label">SLA Target</td>
                    <td class="info-value">{{ $ticket->due_date ? $ticket->due_date->format('d M Y H:i') : '-' }}</td>
                </tr>
                <tr>
                    <td class="info-label">SLA Hours (Resolution)</td>
                    <td class="info-value">{{ $ticket->priority->sla_hours ?? '-' }} hours</td>
                    <td class="info-label">Resolved</td>
                    <td class="info-value">{{ $ticket->resolved_at ? $ticket->resolved_at->format('d M Y H:i') : 'Not Resolved Yet' }}</td>
                </tr>
            </table>
            @if($ticket->due_date)
                @php
                    $totalMinutes = max($ticket->created_at->diffInMinutes($ticket->due_date), 1);
                    $refTime = $ticket->resolved_at ?? now();
                    $usedMinutes = min($ticket->created_at->diffInMinutes($refTime), $totalMinutes * 2);
                    $pct = min(100, round(($usedMinutes / $totalMinutes) * 100));
                    $barColor = $ticket->is_overdue || $ticket->sla_breached ? '#dc2626' : ($pct > 80 ? '#f59e0b' : '#16a34a');
                @endphp
                <div style="margin-top: 8px;">
                    <div class="sla-progress-outer"><div class="sla-progress-inner" style="width: {{ $pct }}%; background: {{ $barColor }};"></div></div>
                    <div style="font-size: 8px; color: #64748b; margin-top: 3px;">
                        {{ $pct }}% of SLA time used
                        @if($ticket->is_overdue) &mdash; <span style="color:#dc2626; font-weight:bold;">OVERDUE</span> @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Description -->
    <div class="section">
        <div class="section-title">Issue Description</div>
        <div class="desc-box">{{ $ticket->description }}</div>
    </div>

    <!-- Attachments / Evidence from issue report -->
    @if($ticket->attachments->count() > 0)
    <div class="section">
        <div class="section-title">Initial Attachments (Evidence)</div>
        @foreach($ticket->attachments as $att)
            @php
                $isImage = str_starts_with($att->mime_type ?? '', 'image/');
                $base64 = null;
                if ($isImage) {
                    try {
                        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($att->path)) {
                            $base64 = base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($att->path));
                        } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($att->path)) {
                            $base64 = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($att->path));
                        }
                    } catch (\Exception $e) { $base64 = null; }
                }
            @endphp
            <div class="attachment-row">
                <div class="fname"><i>&#128206;</i> {{ $att->original_name }}</div>
                <div class="fmeta">{{ number_format(($att->size ?? 0)/1024, 1) }} KB &bull; Uploaded by {{ $att->user->name ?? '-' }} &bull; {{ $att->created_at->format('d M Y H:i') }}</div>
                @if($isImage && $base64)
                    <img src="data:{{ $att->mime_type }};base64,{{ $base64 }}" class="evidence-img">
                @endif
            </div>
        @endforeach
    </div>
    @endif

    <!-- Activity & Conversation Timeline -->
    @if($timeline->count() > 0)
    <div class="section">
        <div class="section-title">Activity & Conversation History</div>
        @foreach($timeline as $item)
            @php
                $itemClass = $item['type'] === 'history' ? 'history' : ($item['type'] === 'internal_note' ? 'internal' : '');
            @endphp
            <div class="timeline-item {{ $itemClass }}">
                <div class="timeline-card {{ $itemClass }}">
                    <div class="timeline-meta">{{ $item['created_at']->format('d M Y H:i') }}</div>
                    <span class="timeline-user">{{ $item['user'] }}</span>
                    @if($item['type'] === 'internal_note')<span class="tag-internal">INTERNAL NOTE</span>@endif
                    @if($item['type'] === 'history')<span class="tag-internal" style="background:#e2e8f0;color:#475569;">SYSTEM LOG</span>@endif
                    <div class="timeline-content">{{ $item['content'] }}</div>
                    @if(!empty($item['attachments']) && $item['attachments']->count() > 0)
                        @foreach($item['attachments'] as $catt)
                            @php
                                $isImg = str_starts_with($catt->mime_type ?? '', 'image/');
                                $cBase64 = null;
                                if ($isImg) {
                                    try {
                                        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($catt->path)) {
                                            $cBase64 = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($catt->path));
                                        } elseif (\Illuminate\Support\Facades\Storage::disk('local')->exists($catt->path)) {
                                            $cBase64 = base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($catt->path));
                                        }
                                    } catch (\Exception $e) { $cBase64 = null; }
                                }
                            @endphp
                            <div style="margin-top: 5px; font-size: 8px; color: #64748b;">&#128206; {{ $catt->original_name }}</div>
                            @if($isImg && $cBase64)
                                <img src="data:{{ $catt->mime_type }};base64,{{ $cBase64 }}" class="evidence-img" style="max-height: 220px;">
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    @endif

    <!-- Resolution & Rating -->
    @if($ticket->resolution_notes || $ticket->rating)
    <div class="section">
        <div class="section-title">Resolution & User Satisfaction</div>
        @if($ticket->resolution_notes)
        <div class="box" style="margin-bottom: 8px;">
            <div class="info-label" style="margin-bottom: 4px;">Resolution Notes:</div>
            <div style="font-size: 9.5px; color: #0f172a; white-space: pre-wrap;">{{ $ticket->resolution_notes }}</div>
        </div>
        @endif
        @if($ticket->rating)
        <div class="rating-box">
            <table class="info-table">
                <tr>
                    <td class="info-label">Overall Rating</td>
                    <td class="info-value stars">
                        @for($i=1; $i<=5; $i++){!! $i <= $ticket->rating->rating ? '&#9733;' : '&#9734;' !!}@endfor
                        ({{ $ticket->rating->rating }}/5)
                    </td>
                </tr>
                @if($ticket->rating->feedback)
                <tr><td class="info-label">Feedback</td><td class="info-value" style="font-weight: normal;">{{ $ticket->rating->feedback }}</td></tr>
                @endif
                @if($ticket->rating->resolution_time_minutes)
                <tr><td class="info-label">Resolution Time</td><td class="info-value">{{ floor($ticket->rating->resolution_time_minutes/60) }}h {{ $ticket->rating->resolution_time_minutes%60 }}m</td></tr>
                @endif
            </table>
        </div>
        @endif
    </div>
    @endif

    <!-- Sign-off -->
    <table class="signoff-table">
        <tr>
            <td>Submitted by<br>({{ $ticket->requester->name ?? '-' }})</td>
            <td>Resolved by<br>({{ $ticket->assignee->name ?? '-' }})</td>
        </tr>
    </table>
</body>
</html>
