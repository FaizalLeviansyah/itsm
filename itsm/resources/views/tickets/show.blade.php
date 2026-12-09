@extends('layouts.app')
@section('title', $ticket->ticket_number)

@section('content')
<!-- Ticket Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-3 mb-2">
            <span class="text-sm text-gray-500">TICKET {{ $ticket->ticket_number }}</span>
            @php $priorityBg = ['Critical'=>'bg-red-100 text-red-700','High'=>'bg-orange-100 text-orange-700','Medium'=>'bg-amber-100 text-amber-700','Low'=>'bg-gray-100 text-gray-600']; @endphp
            <span class="text-xs font-bold uppercase px-2 py-0.5 rounded {{ $priorityBg[$ticket->priority->name] ?? 'bg-gray-100 text-gray-600' }}">{{ $ticket->priority->name }} Priority</span>
            @if($ticket->is_scheduled)
            <span class="text-xs font-bold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded flex items-center gap-1"><i class="fas fa-calendar-alt text-[10px]"></i> Scheduled</span>
            @endif
            @if($ticket->is_overdue)
            <span class="text-xs font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded animate-pulse">⚠️ SLA BREACH</span>
            @endif
        </div>
        <h1 class="text-xl font-bold text-gray-900">{{ $ticket->title }}</h1>
    </div>

    <div class="flex items-center gap-2 flex-wrap">
        @if(in_array($ticket->status, ['open', 'assigned']) && $ticket->requester_id === Auth::id())
        <a href="{{ route('tickets.edit', $ticket) }}" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
            <i class="fas fa-edit text-xs text-gray-400"></i> Edit
        </a>
        @endif
        @can('manageTickets')
            @if(Auth::user()->role === 'admin')
            <button onclick="document.getElementById('assign-modal').classList.toggle('hidden')" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                <i class="fas fa-{{ $ticket->assigned_to ? 'exchange-alt' : 'user-plus' }} text-xs text-gray-400"></i> 
                {{ $ticket->assigned_to ? 'Reassign' : 'Assign' }}
            </button>
            @elseif(Auth::user()->role === 'technician')
            <button onclick="document.getElementById('assign-modal').classList.toggle('hidden')" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                <i class="fas fa-share text-xs text-gray-400"></i> Reassign to Admin
            </button>
            @endif

            <button onclick="document.getElementById('status-modal').classList.toggle('hidden')" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                <i class="fas fa-tasks text-xs text-gray-400"></i> Change Status
            </button>
            <button onclick="document.getElementById('priority-modal').classList.toggle('hidden')" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                <i class="fas fa-sliders-h text-xs text-gray-400"></i> Adjust Priority/SLA
            </button>
        @endcan
        <a href="{{ route('tickets.export.pdf', $ticket) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-900 rounded-lg text-sm font-medium text-white transition">
            <i class="fas fa-file-pdf text-xs text-red-400"></i> Export PDF
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main Content -->
    <div class="lg:col-span-2 space-y-6">
        <!-- START TAMBAHAN: BANNER & ACTION APPROVAL ADMIN / ATASAN -->
        @if($ticket->status === 'pending' && $ticket->approvals->where('status', 'pending')->count() > 0)
            <div class="bg-amber-50 border-2 border-amber-300 rounded-xl p-5 mb-6 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center shrink-0">
                            <i class="fas fa-exclamation-triangle text-amber-600 text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-amber-900">Tiket Menunggu Approval</h3>
                            <p class="text-xs text-amber-800 mt-0.5">
                                Tiket ini dibuat oleh <strong>{{ $ticket->histories->first()?->user->name ?? 'Admin/Teknisi' }}</strong> 
                                atas nama <strong>@php
                                    $obReq = $ticket->requester;
                                    $obName = $obReq->name ?? 'Unknown';
                                    $obJob = $obReq->job_title ?? '';
                                    $obEmp = $obReq->employee_number ?? $obName;
                                    if (preg_match('/^[P]?\d+$/', $obName) && $obJob) {
                                        echo strtoupper($obJob) . ' (' . $obEmp . ')';
                                    } else {
                                        echo $obName;
                                    }
                                @endphp</strong>. Membutuhkan verifikasi Admin/Atasan agar dapat dijalankan.
                            </p>
                        </div>
                    </div>

                    @if(auth()->user()->role === 'admin')
                        <div class="flex items-center gap-2 shrink-0">
                            <!-- Form Reject -->
                            <form action="{{ route('tickets.status', $ticket) }}" method="POST" onsubmit="return confirm('Tolak tiket ini?')">
                                @csrf
                                <input type="hidden" name="status" value="cancelled">
                                <input type="hidden" name="resolution_notes" value="Ditolak oleh Admin/Atasan saat tahapan Approval On Behalf.">
                                <button type="submit" class="px-3.5 py-2 bg-red-100 hover:bg-red-200 text-red-700 rounded-lg text-xs font-semibold transition flex items-center gap-1.5">
                                    <i class="fas fa-times"></i> Tolak
                                </button>
                            </form>

                            <!-- Form Approve -->
                            <form action="{{ route('tickets.status', $ticket) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="open">
                                <input type="hidden" name="resolution_notes" value="Disetujui oleh Admin/Atasan (Approved On Behalf).">
                                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition shadow flex items-center gap-1.5">
                                    <i class="fas fa-check"></i> Approve & Process
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        <!-- END TAMBAHAN: BANNER & ACTION APPROVAL -->

        <!-- SCHEDULED TICKET INFO BANNER -->
        @if($ticket->is_scheduled)
        <div class="bg-indigo-50 border-2 border-indigo-200 rounded-xl p-5 mb-6">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center shrink-0">
                    <i class="fas fa-calendar-alt text-indigo-600 text-lg"></i>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <h3 class="text-base font-bold text-indigo-900">Scheduled Request</h3>
                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full 
                            {{ $ticket->schedule_type === 'one_time' ? 'bg-indigo-100 text-indigo-700' : 'bg-purple-100 text-purple-700' }}">
                            {{ $ticket->schedule_type === 'one_time' ? 'One-Time' : ucfirst($ticket->schedule_type) }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
                        <div class="flex items-center gap-2 text-sm">
                            <i class="fas fa-play-circle text-indigo-500 w-4"></i>
                            <span class="text-gray-600">Start:</span>
                            <span class="font-semibold text-gray-900">{{ $ticket->scheduled_date ? $ticket->scheduled_date->format('d M Y, H:i') : '-' }}</span>
                        </div>
                        @if($ticket->scheduled_end_date)
                        <div class="flex items-center gap-2 text-sm">
                            <i class="fas fa-stop-circle text-indigo-500 w-4"></i>
                            <span class="text-gray-600">End:</span>
                            <span class="font-semibold text-gray-900">{{ $ticket->scheduled_end_date->format('d M Y, H:i') }}</span>
                        </div>
                        @endif
                        @if($ticket->reminder_days_before > 0)
                        <div class="flex items-center gap-2 text-sm">
                            <i class="fas fa-bell text-indigo-500 w-4"></i>
                            <span class="text-gray-600">Reminder:</span>
                            <span class="font-semibold text-gray-900">H-{{ $ticket->reminder_days_before }}</span>
                            @if($ticket->schedule_reminder_sent)
                                <span class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded">Sent</span>
                            @endif
                        </div>
                        @endif
                    </div>
                    @if($ticket->schedule_notes)
                    <div class="mt-3 pt-3 border-t border-indigo-200">
                        <p class="text-xs text-indigo-800"><i class="fas fa-sticky-note mr-1"></i> <strong>Notes:</strong> {{ $ticket->schedule_notes }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
        <!-- END SCHEDULED TICKET INFO -->

        <!-- Description -->
        <div class="bg-white rounded-xl border border-gray-100 p-6">
            <div class="flex items-center gap-2 mb-4">
                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-alt text-gray-500 text-sm"></i>
                </div>
                <h3 class="text-base font-semibold text-gray-900">Issue Description</h3>
            </div>
            <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $ticket->description }}</div>


            @php
                $mainAttachments = $ticket->attachments->whereNull('ticket_comment_id');
            @endphp
            @if($mainAttachments->count() > 0)
            <div class="mt-5 pt-5 border-t border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Attachments ({{ $mainAttachments->count() }})</p>
                <div class="space-y-2">
                    @foreach($mainAttachments as $att)
                        @php
                            $ext = pathinfo($att->path, PATHINFO_EXTENSION);
                            $viewUrl = route('tickets.attachment.download', ['ticketId' => $ticket->id, 'attachmentId' => $att->id, 'mode' => 'view']);
                            $downloadUrl = route('tickets.attachment.download', ['ticketId' => $ticket->id, 'attachmentId' => $att->id]);
                            $isImg = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $isVideo = in_array(strtolower($ext), ['mp4', 'webm', 'mov']);
                        @endphp

                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <!-- Klik area teks/ikon untuk membuka Preview Modal -->
                            <div onclick="openPreviewModal('{{ $viewUrl }}', '{{ $downloadUrl }}', '{{ addslashes($att->original_name) }}', '{{ $ext }}')" 
                                class="flex items-center gap-3 flex-1 cursor-pointer pr-4">
                                <div class="w-8 h-8 bg-white border rounded flex items-center justify-center shrink-0">
                                    @if($isImg)
                                        <i class="fas fa-image text-blue-500 text-xs"></i>
                                    @elseif($isVideo)
                                        <i class="fas fa-video text-purple-500 text-xs"></i>
                                    @else
                                        <i class="fas fa-file text-gray-400 text-xs"></i>
                                    @endif
                                </div>
                                <span class="text-sm text-gray-700 flex-1 truncate" title="{{ $att->original_name }}">{{ $att->original_name }}</span>
                            </div>

                            <!-- Tombol khusus untuk Download Fisik File -->
                            <a href="{{ $downloadUrl }}" class="p-2 text-gray-400 hover:text-gray-700 hover:bg-gray-200 rounded transition" title="Unduh File">
                                <i class="fas fa-download text-xs"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <!-- ========================================== -->
        <!-- RATING & REOPEN CONTAINER (DENGAN DECODER MULTI-TEKNISI) -->
        <!-- ========================================== -->
        @php
            $assignedTechs = $ticket->assignedTechnicians;
            if ($assignedTechs->isEmpty() && $ticket->assignee) {
                $assignedTechs = collect([$ticket->assignee]);
            }
        @endphp

        @if($ticket->requester_id === Auth::id() && $ticket->status === 'resolved' && !$ticket->rating)
            <!-- RATING FORM: HANYA MUNCUL JIKA STATUS RESOLVED, BELUM ADA RATING, DAN DIAKSES OLEH REQUESTER -->
            <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200 rounded-2xl p-6 shadow-sm mb-6 space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-600 text-white rounded-xl flex items-center justify-center font-bold text-lg shadow-md">
                        <i class="fas fa-star"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Your Ticket Has Been Resolved</h3>
                        <p class="text-xs text-gray-600">Please rate each assigned technician's performance below to officially close this ticket.</p>
                    </div>
                </div>

                <!-- Multi-Technician Rating Form -->
                <form action="{{ route('tickets.rateAndClose', $ticket) }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($assignedTechs as $tech)
                            <div class="bg-white p-5 rounded-xl border border-blue-100 shadow-xs space-y-3">
                                <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs">
                                        {{ strtoupper(substr($tech->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-900">{{ $tech->name }}</h4>
                                        <span class="text-[10px] text-gray-500 capitalize">{{ $tech->role ?? 'Technician' }}</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Rate Performance *</label>
                                    <div class="flex items-center gap-1" id="star-container-{{ $tech->id }}">
                                        @for($i = 1; $i <= 5; $i++)
                                            <button type="button" onclick="setTechRating({{ $tech->id }}, {{ $i }})" 
                                                    class="star-btn-{{ $tech->id }} text-2xl text-gray-300 hover:text-amber-400 focus:outline-none transition-transform hover:scale-110 cursor-pointer" 
                                                    data-value="{{ $i }}">★</button>
                                        @endfor
                                    </div>
                                    <input type="hidden" name="ratings[{{ $tech->id }}]" id="rating-value-{{ $tech->id }}" required>
                                    <p id="rating-text-{{ $tech->id }}" class="text-[10px] font-semibold text-amber-600 mt-1 min-h-[14px]"></p>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold text-gray-700 uppercase mb-1">Feedback for {{ explode(' ', $tech->name)[0] }} (Opt)</label>
                                    <input type="text" name="feedbacks[{{ $tech->id }}]" class="w-full border border-gray-200 rounded-lg p-2 text-xs focus:ring-2 focus:ring-blue-500" placeholder="Optional comment...">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="bg-white p-4 rounded-xl border border-blue-100 shadow-xs">
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Additional Overall Feedback (Optional)</label>
                        <textarea name="feedback" rows="2" class="w-full border border-gray-200 rounded-lg p-3 text-xs focus:ring-2 focus:ring-blue-500" placeholder="Write overall comments regarding the technical service..."></textarea>
                    </div>

                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition shadow flex items-center justify-center gap-2">
                        <i class="fas fa-paperplane"></i> Submit Ratings & Close Ticket
                    </button>
                </form>

                <!-- Reopen Accordion Form -->
                <div class="border border-red-200 rounded-xl bg-red-50/50 p-4">
                    <details class="group">
                        <summary class="flex justify-between items-center font-bold text-xs text-red-700 cursor-pointer list-none">
                            <span class="flex items-center gap-2"><i class="fas fa-exclamation-triangle"></i> Issue Not Resolved Yet? Click to Reopen</span>
                            <span class="transition group-open:rotate-180"><i class="fas fa-chevron-down"></i></span>
                        </summary>
                        <form action="{{ route('tickets.reopen', $ticket) }}" method="POST" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Explain what is still not working *</label>
                                <textarea name="reason" rows="2" required class="w-full border border-red-200 rounded-lg p-2.5 text-xs bg-white focus:ring-2 focus:ring-red-500" placeholder="Describe the remaining issue..."></textarea>
                            </div>
                            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 rounded-lg text-xs transition">
                                Request Reopen Ticket
                            </button>
                        </form>
                    </details>
                </div>
            </div>

        @elseif($ticket->rating)
            <!-- RATING DISPLAY MULTI-TEKNISI BERJEJER (GRID RESPONSIVE) -->
            @php
                $rawFeedback = $ticket->rating->feedback ?? '';
                
                // Ambil daftar teknisi yang ditugaskan di tiket ini
                $displayTechs = $ticket->assignedTechnicians;
                if ($displayTechs->isEmpty() && $ticket->assignee) {
                    $displayTechs = collect([$ticket->assignee]);
                }
                if ($displayTechs->isEmpty() && $ticket->rating->technician) {
                    $displayTechs = collect([$ticket->rating->technician]);
                }

                // Cek apakah ada Overall Feedback tambahan di bagian akhir string
                $overallFeedback = null;
                if (str_contains($rawFeedback, 'Overall Feedback:')) {
                    $parts = explode('Overall Feedback:', $rawFeedback);
                    $overallFeedback = trim(end($parts));
                }
            @endphp

            <div class="bg-white rounded-xl border border-blue-100 p-5 mb-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                            {{ strtoupper(substr($ticket->requester->name ?? 'User', 0, 2)) }}
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-gray-900">Rated by: {{ $ticket->requester->name ?? 'Requester' }}</h4>
                            <span class="text-[10px] text-gray-400">{{ $ticket->rating->created_at?->format('d M Y, H:i') ?? '' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg">
                        <i class="fas fa-check-circle mr-1"></i> Ticket Closed
                    </span>
                </div>

                <!-- Detail Performa Teknisi (Layout Grid Responsive) -->
                <!-- Detail Performa Teknisi (Layout Grid Responsive) -->
                <div class="space-y-2">
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Technician Performance Review:</p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($displayTechs as $tech)
                            @php
                                $techName = $tech->name;
                                $techRatingValue = $ticket->rating->rating ?? 5;
                                $techNote = null;

                                if (preg_match('/' . preg_quote($techName, '/') . ':\s*(\d)\/5\s*Stars(?:\s*[\(\[]?(?:Note|Ulasan)?:\s*([^\)\|]+)[\)\]]?)?/i', $rawFeedback, $m)) {
                                    $techRatingValue = (int)$m[1];
                                    if (!empty($m[2])) {
                                        $techNote = trim($m[2], " ()[]");
                                    }
                                } elseif (preg_match('/' . preg_quote($techName, '/') . '[^\|]*?\((.*?)\)/i', $rawFeedback, $m)) {
                                    if (!empty($m[1])) {
                                        $techNote = trim($m[1]);
                                    }
                                }
                            @endphp

                            <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-100 space-y-2.5 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-800 flex items-center gap-1.5 truncate pr-2">
                                        <i class="fas fa-user-shield text-blue-600 shrink-0"></i> 
                                        <span class="truncate">{{ $techName }}</span>
                                    </span>
                                    <span class="text-amber-400 text-xs font-bold flex items-center gap-1 shrink-0">
                                        @for($i=1; $i<=5; $i++)
                                            {!! $i <= $techRatingValue ? '★' : '<span class="text-gray-200">★</span>' !!}
                                        @endfor
                                        <span class="text-gray-700 text-xs ml-1 font-semibold">{{ $techRatingValue }}/5</span>
                                    </span>
                                </div>

                                {{-- Komentar Direct ke Teknisi --}}
                                <div class="text-xs text-gray-700 bg-white p-2.5 rounded-lg border border-gray-100 space-y-0.5 shadow-xs mt-2">
                                    <p class="font-semibold text-[10px] text-gray-400 uppercase">Ulasan / Feedback:</p>
                                    <p class="italic {{ $techNote ? 'text-gray-700 font-medium' : 'text-gray-400' }} leading-relaxed">
                                        "{{ $techNote ?: 'Tidak ada ulasan tertulis untuk teknisi ini.' }}"
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- TAMBAHAN CARD OVERALL FEEDBACK DI BAWAH GRID TEKNISI & DI ATAS RESOLUTION TIME --}}
                @php
                    $overallComment = null;
                    if (str_contains($rawFeedback, 'Overall Feedback:')) {
                        $exp = explode('Overall Feedback:', $rawFeedback);
                        $overallComment = trim(end($exp));
                    } elseif (!str_contains($rawFeedback, 'Stars') && !empty($rawFeedback)) {
                        $overallComment = $rawFeedback;
                    }
                @endphp

                @if($overallComment)
                    <div class="bg-blue-50/70 p-3.5 rounded-xl border border-blue-200 space-y-1 mt-4">
                        <p class="font-bold text-[10px] text-blue-800 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-comment-dots text-blue-600"></i> Additional Overall Feedback:
                        </p>
                        <p class="text-xs italic text-gray-700 leading-relaxed pl-4 border-l-2 border-blue-400">
                            "{{ $overallComment }}"
                        </p>
                    </div>
                @endif

                @if($ticket->rating->resolution_time_minutes)
                    <div class="text-[11px] text-gray-400 pt-3 border-t border-gray-100 flex items-center gap-1 mt-4">
                        <i class="far fa-clock"></i> Resolution time: {{ floor($ticket->rating->resolution_time_minutes/60) }}h {{ $ticket->rating->resolution_time_minutes%60 }}m
                    </div>
                @endif
            </div>
        @endif

        <!-- Activity & Comments -->
       <!-- Activity & Comments -->
        <div class="bg-white rounded-xl border border-gray-100 p-6 overflow-hidden">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center"><i class="fas fa-history text-gray-500 text-sm"></i></div>
                    <h3 class="text-base font-semibold text-gray-900">Activity & Conversation</h3>
                </div>
                <!-- Opsi Toggle Filter Urutan -->
                <div class="flex items-center gap-1 bg-gray-100 p-1 rounded-lg text-xs font-semibold">
                    <button type="button" id="btn-newest" onclick="setActivityOrder('newest')" class="px-2.5 py-1 rounded-md bg-white text-gray-800 shadow-xs transition">Newest</button>
                    <button type="button" id="btn-oldest" onclick="setActivityOrder('oldest')" class="px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition">Oldest</button>
                </div>
            </div>

            @php
    if (!function_exists('formatCommentWithSmartLinks')) {
        function formatCommentWithSmartLinks(?string $text): string {
            if (!$text) return '';

            $pattern = '/(https?:\/\/[^\s<"]+)/i';
            $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
            $html = '';

            foreach ($parts as $part) {
                if (preg_match($pattern, $part)) {
                    // Pisahkan tanda baca di akhir kalimat jika ada (misal titik atau koma)
                    preg_match('/^(.*?)([.,;:!?)]*)$/', $part, $m);
                    $url = $m[1] ?? $part;
                    $trailing = $m[2] ?? '';

                    $parsed = parse_url($url);
                    $host = $parsed['host'] ?? 'External Link';
                    $path = $parsed['path'] ?? '';
                    $cleanPath = trim($path, '/');
                    $segments = $cleanPath ? explode('/', $cleanPath) : [];
                    $lastSeg = end($segments) ?: $host;

                    // Potong nama file/segmen agar tampil singkat & rapi
                    if (strlen($lastSeg) > 28) {
                        $shortLabel = substr($lastSeg, 0, 14) . '…' . substr($lastSeg, -10);
                    } else {
                        $shortLabel = $lastSeg;
                    }

                    $shortHost = str_replace('www.', '', $host);
                    if (strlen($shortHost) > 22) {
                        $shortHost = substr($shortHost, 0, 19) . '…';
                    }

                    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                    $safeLabel = htmlspecialchars($shortLabel, ENT_QUOTES, 'UTF-8');
                    $safeHost = htmlspecialchars($shortHost, ENT_QUOTES, 'UTF-8');

                    $html .= '<a href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer" title="' . $safeUrl . '" '
                           . 'class="inline-flex items-center gap-2 align-middle my-1 px-2.5 py-1 rounded-lg bg-blue-50/90 hover:bg-blue-100/90 border border-blue-200/80 text-blue-700 transition group max-w-full">'
                           . '<i class="fas fa-arrow-up-right-from-square text-[10px] text-blue-500 shrink-0"></i>'
                           . '<span class="font-semibold text-xs truncate">' . $safeLabel . '</span>'
                           . '<span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-white/80 text-slate-500 border border-blue-100 shrink-0">' . $safeHost . '</span>'
                           . '</a>' . e($trailing);
                } else {
                    $html .= e($part);
                }
            }

            return $html;
        }
    }
@endphp
            <div id="activity-container" class="space-y-4 mb-6" data-order="newest">
                @php
                    $combinedActivities = collect();
                    
                    foreach($ticket->histories as $history) {
                        $combinedActivities->push([
                            'type' => 'history',
                            'time' => $history->created_at,
                            'data' => $history
                        ]);
                    }
                    
                    foreach($ticket->comments as $comment) {
                        $combinedActivities->push([
                            'type' => 'comment',
                            'time' => $comment->created_at,
                            'data' => $comment
                        ]);
                    }
                    
                    // Default awal load: Newest first (terbaru di atas)
                    $sortedActivities = $combinedActivities->sortByDesc('time');
                    $totalActivities = $sortedActivities->count();
                @endphp

                @foreach($sortedActivities as $index => $activity)
                    @php
                        // Hitung nomor urut: Jika newest, nomor terbesar di atas. Jika oldest, nomor 1 dari atas.
                        $itemNumber = $totalActivities - $index; 
                    @endphp

                    @if($activity['type'] === 'history')
                        @php $history = $activity['data']; @endphp
                        <div class="activity-item flex gap-3" data-timestamp="{{ $history->created_at->timestamp }}">
                            <!-- Badge Nomor Urut -->
                            <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold text-xs shrink-0 mt-0.5 shadow-xs">
                                <span class="activity-num">{{ $itemNumber }}</span>
                            </div>
                            <div class="flex-1 bg-blue-50/50 border border-blue-100 rounded-lg p-3">
                                <p class="text-sm text-gray-700">
                                    <span class="font-medium">{{ $history->user?->name ?? 'System / User Terhapus' }}</span> •
                                    @if($history->field === 'status') changed status to 
                                        <span class="font-medium">
                                            {{ $history->new_value === 'resolved' ? 'Resolved (waiting User Confirmation)' : ucfirst(str_replace('_',' ',$history->new_value)) }}
                                        </span>
                                    @elseif($history->field === 'assigned_to') assigned to <span class="font-medium">{{ $history->new_value }}</span>
                                    @else {{ $history->note ?? "updated {$history->field}" }}
                                    @endif
                                </p>
                                <p class="text-xs text-gray-400 mt-1">{{ $history->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                   @else
                        @php $comment = $activity['data']; @endphp
                        <div class="activity-item flex gap-3 min-w-0" data-timestamp="{{ $comment->created_at->timestamp }}">
                            <!-- Badge Nomor Urut Komentar -->
                            <div class="w-8 h-8 {{ $comment->is_internal ? 'bg-amber-600' : 'bg-gray-700' }} text-white rounded-full flex items-center justify-center font-bold text-xs shrink-0 mt-0.5 shadow-xs">
                                <span class="activity-num">{{ $itemNumber }}</span>
                            </div>
                            <div class="flex-1 min-w-0 {{ $comment->is_internal ? 'bg-amber-50 border-amber-100' : 'bg-gray-50 border-gray-100' }} border rounded-lg p-3">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-medium text-gray-800">{{ $comment->user?->name ?? 'User Non-Aktif' }}</span>
                                    @if($comment->is_internal)<span class="text-[10px] bg-amber-200 text-amber-800 px-1.5 py-0.5 rounded font-medium">Internal</span>@endif
                                    <span class="text-xs text-gray-400">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-sm text-gray-700 whitespace-pre-wrap break-words mb-2 leading-relaxed" style="overflow-wrap: anywhere; word-break: break-word;">{!! formatCommentWithSmartLinks($comment->comment) !!}</div>
                                
                                @if($comment->attachments && $comment->attachments->count() > 0)
                                <div class="mt-2 pt-2 border-t border-gray-200/60 flex flex-wrap gap-2">
                                    @foreach($comment->attachments as $att)
                                        @php
                                            $ext = strtolower(pathinfo($att->path, PATHINFO_EXTENSION));
                                            $viewUrl = route('tickets.attachment.download', ['ticketId' => $ticket->id, 'attachmentId' => $att->id, 'mode' => 'view']);
                                            $downloadUrl = route('tickets.attachment.download', ['ticketId' => $ticket->id, 'attachmentId' => $att->id]);
                                            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                        @endphp
                                        <div class="relative group bg-white border border-gray-200 rounded-md p-1.5 flex items-center gap-2 shadow-sm">
                                            @if($isImg)
                                                <a href="{{ $viewUrl }}" target="_blank" class="block w-10 h-10 overflow-hidden rounded flex-shrink-0">
                                                    <img src="{{ $viewUrl }}" class="w-full h-full object-cover">
                                                </a>
                                            @else
                                                <div class="w-10 h-10 bg-gray-50 rounded flex items-center justify-center text-gray-500 flex-shrink-0">
                                                    <i class="fas fa-file-archive text-xs"></i>
                                                </div>
                                            @endif
                                            <div class="text-xs pr-1">
                                                <a href="{{ $downloadUrl }}" class="font-medium text-gray-700 hover:text-blue-600 truncate max-w-[130px] block" title="{{ $att->original_name }}">
                                                    {{ $att->original_name }}
                                                </a>
                                                <span class="text-[10px] uppercase text-gray-400">(.{{ $ext }})</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <!-- Add Comment -->
            @if(!in_array($ticket->status, ['closed', 'cancelled']))
            <form action="{{ route('tickets.comment', $ticket) }}" method="POST" class="border-t border-gray-100 pt-5" enctype="multipart/form-data" data-prevent-double-submit>
                @csrf
                <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) \Illuminate\Support\Str::uuid()) }}">
                @can('manageTickets')
                @if(isset($cannedResponses) && $cannedResponses->count() > 0)
                <div class="mb-3 flex flex-wrap gap-1.5">
                    <span class="text-[10px] font-semibold text-gray-400 uppercase mr-1 self-center">Quick:</span>
                    @foreach($cannedResponses as $canned)
                    <button type="button" onclick="document.getElementById('comment-box').value='{{ addslashes($canned->content) }}'" class="text-[11px] px-2.5 py-1 bg-gray-100 hover:bg-brand-50 hover:text-brand-700 text-gray-600 rounded-full transition">{{ $canned->title }}</button>
                    @endforeach
                </div>
                @endif
                @endcan
                <div class="flex gap-3">
                    <div class="w-8 h-8 bg-brand-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-[10px] font-bold text-brand-700">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <!-- Wrapper Composer Modern dengan Drag & Drop -->
                        <div id="comment-composer-wrap" class="border border-gray-200 rounded-xl bg-white focus-within:ring-2 focus-within:ring-brand-500/20 focus-within:border-brand-500 transition overflow-hidden">
                            <textarea name="comment" id="comment-box" rows="3" required
                                class="w-full border-0 px-4 pt-3 pb-2 text-sm focus:ring-0 resize-y"
                                placeholder="Write a note or reply... (Drag files, Ctrl+V paste image, or insert URL below)"></textarea>

                            <!-- Inline URL Builder Bar (Hidden by default) -->
                            <div id="url-inserter-bar" class="hidden mx-3 mb-2 p-2.5 rounded-lg bg-blue-50/70 border border-blue-200/80 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                <div class="flex items-center gap-1.5 flex-1 min-w-0 bg-white border border-blue-200 rounded-md px-2.5 py-1.5">
                                    <i class="fas fa-link text-blue-500 text-xs shrink-0"></i>
                                    <input type="url" id="quick-url-input" placeholder="https://example.com/file-or-link..." class="w-full text-xs border-0 p-0 focus:ring-0 text-gray-800">
                                </div>
                                <div class="flex items-center gap-1.5 sm:w-44 bg-white border border-gray-200 rounded-md px-2.5 py-1.5">
                                    <i class="fas fa-tag text-gray-400 text-[10px] shrink-0"></i>
                                    <input type="text" id="quick-url-label" placeholder="Label (optional)" class="w-full text-xs border-0 p-0 focus:ring-0 text-gray-700">
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" onclick="insertQuickUrl()" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition cursor-pointer">
                                        Insert
                                    </button>
                                    <button type="button" onclick="toggleUrlInserter(false)" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-md transition cursor-pointer" title="Close">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Preview File Terpilih -->
                            <div id="comment-file-preview-container" class="px-3 pb-2.5 flex flex-wrap gap-2 hidden"></div>

                           <!-- Bottom Mini Toolbar (Attach Icon + URL Icon + Shortcut Info) -->
                            <div class="px-3 py-2 bg-gray-50/80 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <!-- Hidden File Input -->
                                    <input type="file" id="comment-file-upload" name="attachments[]" multiple class="hidden" onchange="previewCommentFiles()">

                                    <!-- Tombol Attach File Logo Kecil -->
                                    <button type="button" onclick="document.getElementById('comment-file-upload').click()"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-600 hover:text-brand-700 hover:bg-brand-50 border border-transparent hover:border-brand-200 transition cursor-pointer"
                                        title="Attach files (IMG, PDF, ZIP, RAR, Doc, Video)">
                                        <i class="fas fa-paperclip text-xs text-gray-500"></i>
                                        <span>Attach</span>
                                        <span id="comment-file-badge" class="hidden ml-0.5 px-1.5 py-0.2 bg-brand-600 text-white text-[10px] font-bold rounded-full">0</span>
                                    </button>

                                    <span class="h-4 w-px bg-gray-200"></span>

                                    <!-- Tombol Insert URL / Link -->
                                    <button type="button" onclick="toggleUrlInserter()"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-600 hover:text-blue-700 hover:bg-blue-50 border border-transparent hover:border-blue-200 transition cursor-pointer"
                                        title="Insert URL / Hyperlink">
                                        <i class="fas fa-link text-xs text-blue-500"></i>
                                        <span>URL</span>
                                    </button>
                                </div>

                                <span class="text-[10px] text-gray-400 hidden sm:inline">
                                    <i class="fas fa-bolt text-amber-400 mr-0.5"></i> Drag & drop or <kbd class="px-1 py-0.5 bg-white border border-gray-200 rounded text-[9px] text-gray-600">Ctrl+V</kbd> image
                                </span>
                            </div>
                        </div>

                        <!-- Hint Lengkap Ctrl+V & Format File -->
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mt-1.5 px-0.5">
                            <p class="text-[10px] text-brand-600 font-medium">
                                💡 Tips: Press immediately <strong>Ctrl + V</strong> in the reply box to attach images (IMG, PDF, etc.) without even having to download them first from WhatsApp Desktop.
                            </p>
                            <span class="text-[10px] text-gray-400">Support IMG, PDF, ZIP, RAR, Photo, Video, Document</span>
                        </div>

                        <!-- Baris Internal Note & Submit -->

                        <!-- Baris Internal Note & Submit -->
                        <div class="flex items-center justify-between mt-3">
                            @can('manageTickets')
                            <label class="flex items-center gap-2 text-sm text-gray-500 cursor-pointer">
                                <input type="checkbox" name="is_internal" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                Internal note
                            </label>
                            @else<div></div>@endcan
                            <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-5 py-2 rounded-lg text-sm font-semibold transition flex items-center gap-2 cursor-pointer shadow-xs">
                                <i class="fas fa-paper-plane text-xs"></i> Send Reply
                            </button>
                        </div>
                    </div>
                </div>
            </form>
            @endif
        </div>
    </div>

    <!-- Sidebar -->
    <div class="space-y-5">
        <!-- Requester Info -->
       <!-- Requester Info (After) -->
<div class="bg-white rounded-xl border border-gray-100 p-5">
    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-4">Requester Info</p>
    <div class="flex items-center gap-3 mb-4">
       @php
            $reqUser = $ticket->requester;
            $detailReqName = $reqUser?->name ?? 'Unknown User';
            
            // 1. Ambil dari kolom vessel_name tiket
            $vesselInfo = $ticket->vessel_name;
            
            // 2. Jika kosong, cek dari position user (misal "Vessel - MT Queen Protocol")
            if (!$vesselInfo && str_contains($reqUser?->position ?? '', 'Vessel - ')) {
                $vesselInfo = str_replace('Vessel - ', '', $reqUser->position);
            }

            // 3. Jika masih kosong, ekstrasi otomatis nama kapal dari Judul atau Deskripsi Tiket
            if (!$vesselInfo) {
                $textToScan = $ticket->title . ' ' . $ticket->description;
                if (preg_match('/(Queen Protocol|Queen Century|Queen Majesty|Geraldine|Soviana|Eternal Oil \d?|EO2|QC|QM)/i', $textToScan, $matches)) {
                    $vesselInfo = 'MT ' . ucwords(strtolower($matches[1]));
                }
            }
        @endphp

        <div class="w-12 h-12 bg-brand-50 rounded-full flex items-center justify-center text-brand-600 font-bold text-sm shrink-0">
            {{ strtoupper(substr($detailReqName, 0, 2)) }}
        </div>
        <div class="overflow-hidden">
            <p class="text-sm font-bold text-gray-900 truncate">{{ $detailReqName }}</p>
            <p class="text-xs text-gray-500 truncate">{{ $reqUser?->job_title ?? ($reqUser?->position ?? 'Cadet') }}</p>
            
            <!-- BADGE VESSEL OTOMATIS MUNCUL -->
            @if($vesselInfo)
                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded mt-1">
                    <i class="fas fa-ship text-[9px] text-amber-600"></i> Vessel: {{ $vesselInfo }}
                </span>
            @endif
        </div>
    </div>
            
           <div class="space-y-2 text-sm pt-3 border-t border-gray-100">
                @php
                    $compName = $ticket->company->name ?? ($reqUser?->company?->name ?? 'PT Amarin Ship Management');
                    $lowerName = strtolower($compName);
                    
                    $compColor = 'text-blue-600';
                    if ($ticket->vendor || str_contains($lowerName, 'vendor')) {
                        $compColor = 'text-emerald-600';
                    } elseif (str_contains($lowerName, 'caraka')) {
                        $compColor = 'text-red-600';
                    } elseif (str_contains($lowerName, 'crewing')) {
                        $compColor = 'text-amber-500';
                    }
                @endphp
                <!-- Tambahkan di dalam file resources/views/tickets/show.blade.php pada bagian Sidebar Additional Info -->
            <div class="space-y-2 text-sm pt-3 border-t border-gray-100">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 text-xs">From Company</span>
                    <span class="font-bold text-xs text-right {{ $compColor }}">
                        {{ $compName }}
                    </span>
                </div>

                <!-- INFORMASI VENDOR / THIRD-PARTY (Pemisahan KPI & Tracking Masa Depan) -->
                @if($ticket->vendor)
                <div class="bg-amber-50 p-3 rounded-xl border-2 border-amber-300 shadow-xs my-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-900 uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fas fa-building-user text-amber-600"></i> Delegated Vendor KPI
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-200 text-amber-900">3RD PARTY</span>
                    </div>
                    <div class="text-sm font-bold text-gray-900 mt-1 flex items-center justify-between">
                        <span>{{ $ticket->vendor->name }}</span>
                        @if($ticket->vendor->code)
                            <span class="text-xs font-semibold text-amber-800">({{ $ticket->vendor->code }})</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-amber-800 mt-1 pt-1 border-t border-amber-200/60">
                        PIC: {{ $ticket->vendor->contact_person ?? '-' }} ({{ $ticket->vendor->phone ?? '-' }})
                    </div>
                    <p class="text-[10px] text-amber-700 italic mt-1.5">
                        ℹ️ This ticket is separated from the Technician's Internal KPIs (included in vendor performance metrics).
                    </p>
                </div>
                @endif
                @if($reqUser?->department)
                <div class="flex justify-between">
                    <span class="text-gray-500 text-xs">Department</span>
                    <span class="text-gray-800 font-medium text-xs">{{ $reqUser->department }}</span>
                </div>
                @endif
                @if($ticket->location)
                <div class="flex justify-between">
                    <span class="text-gray-500 text-xs">Location</span>
                    <span class="text-gray-800 font-medium text-xs">{{ $ticket->location }}</span>
                </div>
                @endif
                @if($reqUser?->phone)
                <div class="flex justify-between">
                    <span class="text-gray-500 text-xs">Contact</span>
                    <span class="text-brand-600 font-medium text-xs">{{ $reqUser->phone }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- ASSIGNEE INFO -->
        <div class="bg-white rounded-xl border border-gray-100 p-6 mb-6">
            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Assignee Info</h3>
            
            @if($ticket->assignedTechnicians && $ticket->assignedTechnicians->count() > 0)
                <div class="space-y-3">
                    @foreach($ticket->assignedTechnicians as $tech)
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                                {{ strtoupper(substr($tech->name, 0, 2)) }}
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">{{ $tech->name }}</div>
                                <div class="text-xs text-gray-500 capitalize">{{ $tech->role ?? 'Technician' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif($ticket->assignee)
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                        {{ strtoupper(substr($ticket->assignee->name, 0, 2)) }}
                    </div>
                    <div>
                        <div class="font-semibold text-gray-900">{{ $ticket->assignee->name }}</div>
                        <div class="text-xs text-gray-500 capitalize">{{ $ticket->assignee->role ?? 'Technician' }}</div>
                    </div>
                </div>
            @else
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-gray-50 text-gray-400 border border-gray-200 border-dashed flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <div class="font-medium text-gray-500">Unassigned</div>
                        <div class="text-xs text-gray-400">Belum ada teknisi</div>
                    </div>
                </div>
            @endif

            @php
                // Urutkan dari yang terlama (pertama kali assign) ke terbaru agar nomor 1 adalah awal
                $assignmentHistories = $ticket->histories->where('field', 'assigned_to')->sortBy('created_at');
            @endphp
            
          @if($assignmentHistories->count() > 0)
                <div class="mt-6 pt-5 border-t border-gray-100">
                    <details class="group">
                        <summary class="flex justify-between items-center cursor-pointer list-none">
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                                Assignment Trail ({{ $assignmentHistories->count() }})
                            </h4>
                            <span class="text-xs text-brand-600 font-semibold group-open:hidden">Show More ▼</span>
                            <span class="text-xs text-brand-600 font-semibold hidden group-open:inline">Show Less ▲</span>
                        </summary>

                        <div class="space-y-4 pl-2 border-l-2 border-gray-100 ml-2 mt-4">
                            @foreach($assignmentHistories->values() as $index => $history)
                                <div class="relative pl-5">
                                    <!-- Nomor Urut Timeline -->
                                    <div class="absolute -left-[27px] top-0 w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white shadow-xs">
                                        {{ $index + 1 }}
                                    </div>

                                    <div class="text-xs text-gray-600 mb-1">
                                        <span class="font-semibold text-gray-800">{{ $history->user->name ?? 'System' }}</span> 
                                        assigned to 
                                        <span class="font-semibold text-blue-600">{{ $history->new_value }}</span>
                                    </div>

                                    @if($history->note)
                                        <div class="text-xs text-gray-600 italic bg-blue-50/50 p-2 rounded border border-blue-100/50 mt-1 mb-1">
                                            <i class="fas fa-quote-left text-blue-300 mr-1"></i> {{ $history->note }}
                                        </div>
                                    @endif

                                    <div class="text-[10px] font-medium text-gray-400 flex items-center gap-1 mt-1">
                                        <i class="far fa-clock"></i> {{ $history->created_at->format('d M Y, H:i') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </details>
                </div>
            @endif
        </div>

        <!-- WIDGET VENDOR DELEGATION (Hanya Tampil untuk Admin & Teknisi) -->
    <!-- WIDGET VENDOR DELEGATION (Hanya Tampil untuk Admin & Teknisi) -->
    @if(in_array(auth()->user()->role, ['admin', 'technician']))
        <div class="bg-emerald-50/70 rounded-xl border border-emerald-200 p-4 shadow-sm mt-4">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-bold text-emerald-900 uppercase tracking-wide flex items-center gap-1.5">
                    <i class="fas fa-building-user text-emerald-600"></i> Vendor Delegation
                </h4>
                <span class="text-[10px] font-semibold bg-emerald-200 text-emerald-800 px-2 py-0.5 rounded">3rd Party KPI</span>
            </div>

            @if($ticket->vendor)
                <!-- KONDISI 1: VENDOR SUDAH DI-ASSIGN -> TAMPILKAN CARD INFO LENGKAP -->
                <div class="bg-white p-3 rounded-lg border border-emerald-300 shadow-xs space-y-2 mb-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-900">{{ $ticket->vendor->name }}</span>
                        @if($ticket->vendor->code)
                            <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded">({{ $ticket->vendor->code }})</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-gray-600 space-y-0.5 pt-1 border-t border-gray-100">
                        <p><strong>PIC:</strong> {{ $ticket->vendor->contact_person ?? '-' }}</p>
                        <p><strong>Phone:</strong> {{ $ticket->vendor->phone ?? '-' }}</p>
                    </div>
                    <div class="bg-emerald-100/60 text-emerald-900 text-[10px] font-medium p-1.5 rounded flex items-center gap-1.5">
                        <i class="fas fa-shield-alt text-emerald-700 shrink-0"></i> 
                        <span><strong>KPI Split:</strong> Isolated from internal technical metrics.</span>
                    </div>
                </div>

                <!-- Tombol Cepat Lepas Vendor -->
                <form action="{{ route('tickets.assign', $ticket->id) }}" method="POST">
                    @csrf
                    @foreach($ticket->assignedTechnicians as $tech)
                        <input type="hidden" name="assigned_to[]" value="{{ $tech->id }}">
                    @endforeach
                    @if($ticket->assignee_id && $ticket->assignedTechnicians->isEmpty())
                        <input type="hidden" name="assigned_to[]" value="{{ $ticket->assignee_id }}">
                    @endif
                    <input type="hidden" name="vendor_id" value="">
                    <input type="hidden" name="note" value="Vendor removed via sidebar quick action">

                    <button type="submit" class="w-full bg-red-50 hover:bg-red-100 text-red-700 font-semibold py-1.5 px-3 rounded-lg text-xs transition border border-red-200 flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fas fa-unlink text-xs"></i> Terminate Vendor Contract (Return to Internal IT)
                    </button>
                </form>

            @else
                <!-- KONDISI 2: BELUM ADA VENDOR -> TAMPILKAN DROPDOWN OPSIONAL -->
                <form action="{{ route('tickets.assign', $ticket->id) }}" method="POST" class="space-y-3">
                    @csrf
                    @foreach($ticket->assignedTechnicians as $tech)
                        <input type="hidden" name="assigned_to[]" value="{{ $tech->id }}">
                    @endforeach
                    @if($ticket->assignee_id && $ticket->assignedTechnicians->isEmpty())
                        <input type="hidden" name="assigned_to[]" value="{{ $ticket->assignee_id }}">
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Select Vendor (Optional)</label>
                        <select name="vendor_id" class="w-full text-xs border border-emerald-300 rounded-lg px-2.5 py-2 bg-white focus:ring-2 focus:ring-emerald-500">
                            <option value="">-- Tanpa Vendor (Internal IT) --</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}">
                                    {{ $v->name }} {{ $v->code ? '('.$v->code.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="note" value="Vendor assigned via sidebar quick action">

                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2 px-3 rounded-lg text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fas fa-check text-xs"></i> Assign to Vendor
                    </button>
                </form>
            @endif
        </div>
    @endif

        <!-- Assets -->
        @if($ticket->assets->count() > 0)
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Device Details</p>
            @foreach($ticket->assets as $asset)
            <a href="{{ route('assets.show', $asset) }}" class="block p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition mb-2">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-purple-100 rounded flex items-center justify-center"><i class="fas fa-server text-purple-600 text-xs"></i></div>
                    <div>
                        <p class="text-sm font-medium text-gray-800">{{ $asset->name }}</p>
                        <p class="text-xs text-gray-500">{{ $asset->asset_tag }}</p>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
        @endif

        <!-- SLA Info -->
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">SLA Target</p>
            <div class="space-y-3">
                <div class="flex justify-between items-center">
                    <span class="text-sm text-gray-500">Resolution Time</span>
                    @if($ticket->due_date && !in_array($ticket->status, ['resolved','closed']))
                        @if($ticket->is_overdue)
                        <span class="text-sm font-bold text-red-600">Overdue</span>
                        @else
                        <span class="text-sm font-bold text-green-600">{{ $ticket->due_date->diffForHumans(null, true) }} remaining</span>
                        @endif
                    @else
                        <span class="text-sm text-gray-600">-</span>
                    @endif
                </div>
                @if($ticket->due_date)
                <div class="w-full bg-gray-100 rounded-full h-2">
                    @php
                        $totalTime = $ticket->created_at->diffInMinutes($ticket->due_date);
                        $elapsed = $ticket->created_at->diffInMinutes(now());
                        $progress = $totalTime > 0 ? min(100, ($elapsed / $totalTime) * 100) : 0;
                    @endphp
                    <div class="h-2 rounded-full {{ $progress > 90 ? 'bg-red-500' : ($progress > 70 ? 'bg-amber-500' : 'bg-brand-500') }}" style="width: {{ $progress }}%"></div>
                </div>
                @endif
                <div class="flex justify-between text-xs">
                    <span class="text-gray-500">SLA Level</span>
                    <span class="text-gray-700 font-medium">{{ $ticket->priority->name }} ({{ $ticket->priority->sla_hours }}h Resolution)</span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-gray-500">Status</span>
                    @php $sc = ['open'=>'text-blue-600','assigned'=>'text-sky-600','in_progress'=>'text-indigo-600','pending'=>'text-amber-600','resolved'=>'text-yellow-600','closed'=>'text-gray-500','cancelled'=>'text-red-600']; @endphp
                    <span class="font-medium {{ $sc[$ticket->status] ?? '' }}">
                        {{ $ticket->status === 'resolved' ? 'Resolved (waiting User Confirmation)' : ucfirst(str_replace('_',' ',$ticket->status)) }}
                    </span>
                </div>
                @if($ticket->assignee)
                <div class="flex justify-between text-xs">
                    <span class="text-gray-500">Assignee</span>
                    <span class="text-gray-700 font-medium">{{ $ticket->assignee?->name ?? 'Teknisi Non-Aktif' }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Ticket Meta -->
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Ticket Details</p>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between"><span class="text-gray-500">Created</span><span class="text-gray-700">{{ $ticket->created_at->format('d M Y H:i') }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Type</span><span class="text-gray-700">{{ ucfirst(str_replace('_',' ',$ticket->type)) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Category</span><span class="text-gray-700">{{ $ticket->category->name }}</span></div>
                @if($ticket->vessel_name)<div class="flex justify-between"><span class="text-gray-500">Vessel</span><span class="text-gray-700">{{ $ticket->vessel_name }}</span></div>@endif
                @if($ticket->resolved_at)<div class="flex justify-between"><span class="text-gray-500">Resolved</span><span class="text-green-600">{{ $ticket->resolved_at->format('d M Y H:i') }}</span></div>@endif
            </div>
        </div>
    </div>
</div>

<!-- Assign Modal -->
@can('manageTickets')
<div id="assign-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/30" onclick="if(event.target===this)this.classList.add('hidden')">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            @if(Auth::user()->role === 'admin')
                {{ $ticket->assigned_to ? 'Reassign Ticket' : 'Assign Ticket' }}
            @else
                Reassign to Admin
            @endif
        </h3>
        <form action="{{ route('tickets.assign', $ticket) }}" method="POST">
            @csrf
            
            <div class="mb-3">
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Pilih Teknisi / Admin</label>
                <p class="text-[11px] text-brand-600 font-medium">💡 Tips: Anda dapat memilih lebih dari 1 teknisi untuk penugasan kolaboratif (independent).</p>
            </div>
            
           <select name="assigned_to[]" {{ Auth::user()->role === 'admin' ? 'multiple="multiple"' : '' }} required class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm mb-3 select2-multiple">
                @if(Auth::user()->role === 'admin')
                    @foreach($technicians as $tech)
                    <option value="{{ $tech->id }}" {{ $ticket->assignedTechnicians->contains($tech->id) ? 'selected' : '' }}>{{ $tech->name }} ({{ ucfirst($tech->role) }})</option>
                    @endforeach
                @else
                    <option value="">Pilih Admin untuk Reassign</option>
                    @foreach(\App\Models\User::where('role', 'admin')->get() as $admin)
                    <option value="{{ $admin->id }}">{{ $admin->name }} (Admin)</option>
                    @endforeach
                @endif
            </select>

            <!-- DROPDOWN VENDOR -->
            <div class="mb-3">
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Delegasikan ke Vendor (Opsional)</label>
                <select name="vendor_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="">-- Tanpa Vendor Eksternal (Internal IT) --</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ $ticket->vendor_id == $v->id ? 'selected' : '' }}>{{ $v->name }} ({{ $v->code }})</option>
                    @endforeach
                </select>
            </div>

            <textarea name="note" rows="2" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm mb-4" placeholder="Catatan..."></textarea>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('assign-modal').classList.add('hidden')" class="px-4 py-2 border border-gray-200 rounded-lg text-sm">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-brand-500 text-white rounded-lg text-sm font-semibold">
                    @if(Auth::user()->role === 'admin')
                        {{ $ticket->assigned_to || $ticket->assignedTechnicians()->count() > 0 ? 'Reassign' : 'Assign' }}
                    @else
                        Reassign
                    @endif
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Status Modal -->
<div id="status-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/30" onclick="if(event.target===this)this.classList.add('hidden')">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Change Status</h3>
        <form action="{{ route('tickets.status', $ticket) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <select name="status" required class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm mb-3">
                @php
                    $statuses = ['open','assigned','in_progress','pending','resolved','cancelled'];
                    if(Auth::user()->role === 'admin') {
                        $statuses[] = 'closed';
                    }
                    if(!in_array($ticket->status, $statuses)) {
                        $statuses[] = $ticket->status;
                    }
                @endphp
                @foreach($statuses as $s)
                <option value="{{ $s }}" {{ $ticket->status == $s ? 'selected' : '' }}>
                    {{ $s === 'resolved' ? 'Resolved (waiting User Confirmation)' : ucfirst(str_replace('_',' ',$s)) }}
                </option>
                @endforeach
            </select>
            <textarea id="status-notes" name="resolution_notes" rows="3" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm" placeholder="Resolution notes (required when resolved)..."></textarea>
            <div id="status-dropzone" class="my-3 rounded-lg border-2 border-dashed border-gray-300 p-3 text-sm text-gray-600">
                <label for="status-files" class="cursor-pointer text-blue-600 font-medium">Choose images</label> or drag and drop here. You can also paste a screenshot in the notes.
                <input id="status-files" name="attachments[]" type="file" accept="image/jpeg,image/png" multiple class="block w-full text-xs mt-2">
                <p class="text-xs text-gray-500 mt-1">JPG or PNG, maximum 20 MB per image.</p>
                <ul id="status-file-list" class="mt-2 space-y-1"></ul>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('status-modal').classList.add('hidden')" class="px-4 py-2 border border-gray-200 rounded-lg text-sm">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-brand-500 text-white rounded-lg text-sm font-semibold">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Priority/SLA Modal -->
<div id="priority-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/30" onclick="if(event.target===this)this.classList.add('hidden')">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-1">Adjust Priority / SLA</h3>
        <p class="text-xs text-gray-500 mb-4">Use this if the initial priority was set incorrectly (e.g. the user set the SLA too high). The SLA due date will be automatically recalculated.</p>
        <form action="{{ route('tickets.updatePriority', $ticket) }}" method="POST">
            @csrf
            <div class="mb-3">
                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Priority</label>
                <select name="priority_id" required class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm">
                    @foreach(\App\Models\Priority::orderBy('sort_order')->get() as $p)
                    <option value="{{ $p->id }}" {{ $ticket->priority_id == $p->id ? 'selected' : '' }}>
                        {{ $p->name }} ({{ $p->sla_hours }}h Resolution)
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Impact</label>
                    <select name="impact" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                        @foreach(['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'] as $val => $label)
                        <option value="{{ $val }}" {{ $ticket->impact === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Urgency</label>
                    <select name="urgency" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm">
                        @foreach(['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'] as $val => $label)
                        <option value="{{ $val }}" {{ $ticket->urgency === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <textarea name="reason" rows="2" maxlength="255" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm mb-4" placeholder="Reason for adjustment (optional, e.g. SLA was set incorrectly by the user)..."></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('priority-modal').classList.add('hidden')" class="px-4 py-2 border border-gray-200 rounded-lg text-sm">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-brand-500 text-white rounded-lg text-sm font-semibold">Update Priority & SLA</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('scripts')
<script>
let selectedCommentFiles = [];

function previewCommentFiles() {
    const input = document.getElementById('comment-file-upload');
    
    Array.from(input.files).forEach(file => {
        selectedCommentFiles.push(file);
    });

    updateCommentFileInputAndPreview();
}

function removeCommentFile(index) {
    selectedCommentFiles.splice(index, 1);
    updateCommentFileInputAndPreview();
}

function updateCommentFileInputAndPreview() {
    const container = document.getElementById('comment-file-preview-container');
    const input = document.getElementById('comment-file-upload');
    
    const dataTransfer = new DataTransfer();
    selectedCommentFiles.forEach(file => dataTransfer.items.add(file));
    input.files = dataTransfer.files;

    container.innerHTML = '';
    if (selectedCommentFiles.length > 0) {
        container.classList.remove('hidden');
        selectedCommentFiles.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const isImage = file.type.startsWith('image/');
                const previewContent = isImage 
                    ? `<img src="${e.target.result}" class="w-full h-full object-cover rounded-md">`
                    : `<div class="w-full h-full bg-gray-100 rounded-md flex flex-col items-center justify-center p-1 text-center">
                           <i class="fas fa-file-alt text-gray-400 text-sm mb-1"></i>
                           <span class="text-[8px] text-gray-500 truncate w-full">${file.name}</span>
                       </div>`;

                const card = document.createElement('div');
                card.className = 'relative w-16 h-16 group/item bg-white p-0.5 rounded-md border border-gray-200 shrink-0 shadow-sm';
                card.innerHTML = `
                    ${previewContent}
                    <button type="button" onclick="removeCommentFile(${index})" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px] shadow hover:bg-red-600 transition">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                container.appendChild(card);
            }
            reader.readAsDataURL(file);
        });
    } else {
        container.classList.add('hidden');
    }

    updateCommentFileBadge();
}
</script>
<script>
function setTechRating(techId, value) {
    const inputEl = document.getElementById(`rating-value-${techId}`);
    if (inputEl) {
        inputEl.value = value;
    }

    const stars = document.querySelectorAll(`.star-btn-${techId}`);
    const label = document.getElementById(`rating-text-${techId}`);
    
    const labels = {
        1: '1/5 - Poor',
        2: '2/5 - Unsatisfactory',
        3: '3/5 - Average',
        4: '4/5 - Good & Fast',
        5: '5/5 - Excellent'
    };

    stars.forEach((star, index) => {
        if (index < value) {
            star.classList.remove('text-gray-300');
            star.classList.add('text-amber-400');
        } else {
            star.classList.remove('text-amber-400');
            star.classList.add('text-gray-300');
        }
    });

    if (label) {
        label.innerText = labels[value] || '';
    }
}
</script>
<script>
function setActivityOrder(order) {
    const container = document.getElementById('activity-container');
    const items = Array.from(container.getElementsByClassName('activity-item'));
    const btnNewest = document.getElementById('btn-newest');
    const btnOldest = document.getElementById('btn-oldest');

    items.sort((a, b) => {
        const timeA = parseInt(a.getAttribute('data-timestamp'));
        const timeB = parseInt(b.getAttribute('data-timestamp'));
        return order === 'newest' ? timeB - timeA : timeA - timeB;
    });

    const total = items.length;
    items.forEach((item, index) => {
        container.appendChild(item);
        // Perbarui nomor urut di dalam badge secara dinamis
        const numSpan = item.querySelector('.activity-num');
        if (numSpan) {
            numSpan.innerText = order === 'newest' ? (total - index) : (index + 1);
        }
    });

    container.setAttribute('data-order', order);

    if (order === 'newest') {
        btnNewest.className = "px-2.5 py-1 rounded-md bg-white text-gray-800 shadow-xs transition";
        btnOldest.className = "px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition";
    } else {
        btnOldest.className = "px-2.5 py-1 rounded-md bg-white text-gray-800 shadow-xs transition";
        btnNewest.className = "px-2.5 py-1 rounded-md text-gray-500 hover:text-gray-800 transition";
    }
}
</script>
<script>
// Status image attachments: preserve selections from picker, drag/drop and clipboard.
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('status-files');
    const dropzone = document.getElementById('status-dropzone');
    const notes = document.getElementById('status-notes');
    const list = document.getElementById('status-file-list');
    if (!input || !dropzone || !notes || !list) return;
    let files = [];
    function render() {
        const transfer = new DataTransfer();
        files.forEach(file => transfer.items.add(file));
        input.files = transfer.files;
        list.replaceChildren();
        files.forEach((file, index) => {
            const item = document.createElement('li');
            item.textContent = file.name + ' ';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'text-red-600';
            remove.textContent = 'Remove';
            remove.addEventListener('click', () => { files.splice(index, 1); render(); });
            item.appendChild(remove);
            list.appendChild(item);
        });
    }
    function add(incoming) {
        const valid = Array.from(incoming).filter(file => ['image/jpeg', 'image/png'].includes(file.type) && file.size <= 20 * 1024 * 1024);
        if (valid.length !== incoming.length) alert('Only JPG/PNG images up to 20 MB are allowed.');
        files.push(...valid);
        render();
    }
    input.addEventListener('change', () => add(input.files));
    dropzone.addEventListener('dragover', event => event.preventDefault());
    dropzone.addEventListener('drop', event => { event.preventDefault(); add(event.dataTransfer.files); });
    notes.addEventListener('paste', event => {
        const images = Array.from(event.clipboardData.files).filter(file => file.type.startsWith('image/'));
        if (images.length) { event.preventDefault(); add(images); }
    });
});

// Fitur Paste Gambar Langsung dari Clipboard (WhatsApp Desktop / Snipping Tool / File Explorer)
document.addEventListener('DOMContentLoaded', function() {
    const commentBox = document.getElementById('comment-box');
    if (commentBox) {
        commentBox.addEventListener('paste', function(event) {
            const items = (event.clipboardData || event.originalEvent.clipboardData).items;
            for (let i = 0; i < items.length; i++) {
                // Mendeteksi jika yang dipaste berupa file gambar atau file umum dari clipboard
                if (items[i].type.indexOf('image') !== -1 || items[i].kind === 'file') {
                    const blob = items[i].getAsFile();
                    if (blob) {
                        const timestamp = new Date().toISOString().slice(0,19).replace(/[-:]/g,"");
                        const extension = blob.type.split('/')[1] || 'png';
                        const file = new File([blob], `pasted-whatsapp-${timestamp}.${extension}`, { type: blob.type });
                        
                        selectedCommentFiles.push(file);
                        updateCommentFileInputAndPreview();
                        
                        event.preventDefault();
                    }
                }
            }
        });
    }
});

// Update juga badge angka file di tombol Attach kecil
function updateCommentFileBadge() {
    const badge = document.getElementById('comment-file-badge');
    if (!badge) return;
    if (selectedCommentFiles.length > 0) {
        badge.textContent = selectedCommentFiles.length;
        badge.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
    }
}

// Panggil updateCommentFileBadge() di akhir updateCommentFileInputAndPreview()

// Toggle bar input URL cepat
function toggleUrlInserter(forceState = null) {
    const bar = document.getElementById('url-inserter-bar');
    const urlInput = document.getElementById('quick-url-input');
    if (!bar) return;

    const shouldShow = forceState !== null ? forceState : bar.classList.contains('hidden');
    bar.classList.toggle('hidden', !shouldShow);
    if (shouldShow && urlInput) {
        urlInput.focus();
    }
}

// Sisipkan URL (dengan label opsional) ke posisi kursor di textarea
function insertQuickUrl() {
    const textarea = document.getElementById('comment-box');
    const urlInput = document.getElementById('quick-url-input');
    const labelInput = document.getElementById('quick-url-label');
    if (!textarea || !urlInput) return;

    let rawUrl = urlInput.value.trim();
    if (!rawUrl) {
        urlInput.focus();
        return;
    }
    if (!/^https?:\/\//i.test(rawUrl)) {
        rawUrl = 'https://' + rawUrl;
    }

    const label = labelInput ? labelInput.value.trim() : '';
    const snippet = label ? `${label}: ${rawUrl}` : rawUrl;

    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? textarea.value.length;
    const before = textarea.value.substring(0, start);
    const after = textarea.value.substring(end);
    const prefix = before && !before.endsWith('\n') && !before.endsWith(' ') ? ' ' : '';

    textarea.value = before + prefix + snippet + ' ' + after;
    textarea.focus();

    urlInput.value = '';
    if (labelInput) labelInput.value = '';
    toggleUrlInserter(false);
}

// Support Enter di input URL & Drag-and-Drop file langsung di composer
document.addEventListener('DOMContentLoaded', function() {
    const urlInput = document.getElementById('quick-url-input');
    const labelInput = document.getElementById('quick-url-label');
    [urlInput, labelInput].forEach(el => {
        if (el) {
            el.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    insertQuickUrl();
                }
            });
        }
    });

    const composer = document.getElementById('comment-composer-wrap');
    if (composer) {
        composer.addEventListener('dragover', function(e) {
            e.preventDefault();
            composer.classList.add('border-brand-500', 'bg-brand-50/20');
        });
        composer.addEventListener('dragleave', function() {
            composer.classList.remove('border-brand-500', 'bg-brand-50/20');
        });
        composer.addEventListener('drop', function(e) {
            e.preventDefault();
            composer.classList.remove('border-brand-500', 'bg-brand-50/20');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                Array.from(e.dataTransfer.files).forEach(file => selectedCommentFiles.push(file));
                updateCommentFileInputAndPreview();
                updateCommentFileBadge();
            }
        });
    }
});
</script>
@endpush