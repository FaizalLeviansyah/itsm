<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Company;
use App\Models\Priority;
use App\Models\SubCategory;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketHistory;
use App\Models\TicketRating;
use App\Models\User;
use App\Notifications\TicketNotification;
use App\Services\SlaCalculator;
use App\Services\WhatsAppService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    protected WhatsAppService $waService;
    protected SlaCalculator $slaCalculator;

    public function __construct(WhatsAppService $waService, SlaCalculator $slaCalculator)
    {
        $this->waService = $waService;
        $this->slaCalculator = $slaCalculator;
    }

    /**
     * Helper privat untuk menembak notifikasi langsung ke WA Admin
     */
    private function notifyAdminViaWa(Ticket $ticket, string $actionName, string $extraNote = '')
    {
        try {
            // 1. Ambil nomor dari .env (Nomor Anda / Default)
            $defaultAdminPhone = env('WA_DEFAULT_TO', '6287851932416');
            
            // 2. Cari nomor WhatsApp Pak Hendri Setio Prakoso dari database
            // (Mencakup variasi ejaan Hendry atau Hendri)
            $hendriUser = User::where(function($q) {
                $q->where('name', 'like', '%Hendri%')
                  ->orWhere('name', 'like', '%Hendry%');
            })->whereNotNull('phone')->first();

            // Kumpulkan nomor tujuan ke dalam array unik agar tidak terkirim dua kali jika nomornya sama
            $recipients = [$defaultAdminPhone];

            if ($hendriUser && !empty($hendriUser->phone)) {
                $recipients[] = $hendriUser->phone;
            }

            // Format Pesan WhatsApp Lebih Detil
            $message  = "📢 *[ADMIN ALERT - TICKET UPDATE]*\n\n";
            $message .= "• Ticket ID: *{$ticket->ticket_number}*\n";
            $message .= "• Title: {$ticket->title}\n";
            $message .= "• Action: *{$actionName}*\n";
            $message .= "• Created By: " . Auth::user()->name . "\n";
            
            if ($ticket->vendor) {
                $message .= "• Source: *Vendor {$ticket->vendor->name}*\n";
            }
            
            if ($extraNote) {
                $message .= "\n📝 *Details / Notes:*\n{$extraNote}\n";
            }

            // Kirim pesan ke setiap penerima dalam daftar
            foreach (array_unique($recipients) as $phone) {
                if (!empty($phone)) {
                    $this->waService->sendMessage($phone, $message);
                }
            }

        } catch (\Exception $e) {
            Log::error('WA Admin Alert Failed: ' . $e->getMessage());
        }
    }

    /**
     * Helper privat BARU: Mengirim notifikasi ke semua pihak
     */
    private function sendStatusUpdateNotifications(Ticket $ticket, string $oldStatus, string $newStatus)
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $recipients = collect();

        if ($ticket->requester_id && $ticket->requester) {
            $recipients->push($ticket->requester);
        }

        if ($ticket->assigned_to && $ticket->assignee) {
            $recipients->push($ticket->assignee);
        }

        $admins = User::where('role', 'admin')->where('is_active', true)->get();
        $recipients = $recipients->merge($admins);

        $finalRecipients = $recipients->filter()->unique('id');

        foreach ($finalRecipients as $user) {
            try {
                $user->notify(new TicketNotification($ticket, $newStatus));
            } catch (\Exception $e) {
                Log::error("Failed to send email notification to {$user->email}: " . $e->getMessage());
            }
        }
    }

  public function index(Request $request)
    {
        $query = Ticket::with([
            'requester.company',
            'assignee', 
            'assignedTechnicians', 
            'priority', 
            'category', 
            'company',
            'vendor',
            'approvals.requester',
            'attachments' => function ($q) {
                $q->whereNull('ticket_comment_id');
            }
        ]);

        if (Auth::user()->role === 'user') {
            $query->where('requester_id', Auth::id());
        } elseif (Auth::user()->role === 'technician') {
            $query->where(function($q) {
                $q->where('assigned_to', Auth::id())
                  ->orWhereHas('assignedTechnicians', function($t) {
                      $t->where('user_id', Auth::id());
                  })
                  ->orWhereNull('assigned_to');
            });
        }

        // Filter berdasarkan Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        // Filter berdasarkan Priority
        if ($request->filled('priority')) {
            $query->where('priority_id', $request->priority);
        }
        // Filter berdasarkan Category
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        // Filter berdasarkan Type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        
        // Filter berdasarkan Vendor / Third-Party
        if ($request->filled('vendor_id')) {
            if ($request->vendor_id === 'none') {
                $query->whereNull('vendor_id');
            } else {
                $query->where('vendor_id', $request->vendor_id);
            }
        }

        // NEW FILTER: Based on IT Staff / Technician (Assignee / AssignedTechnicians)
        if ($request->filled('technician_id')) {
            $techId = $request->technician_id;
            if ($techId === 'unassigned') {
                $query->whereNull('assigned_to')->whereDoesntHave('assignedTechnicians');
            } else {
                $query->where(function($q) use ($techId) {
                    $q->where('assigned_to', $techId)
                      ->orWhereHas('assignedTechnicians', function($t) use ($techId) {
                          $t->where('user_id', $techId);
                      });
                });
            }
        }

        // FILTER: Scheduled Tickets
        if ($request->filled('scheduled')) {
            if ($request->scheduled === 'scheduled') {
                $query->where('is_scheduled', true);
            } elseif ($request->scheduled === 'not_scheduled') {
                $query->where(function($q) {
                    $q->where('is_scheduled', false)->orWhereNull('is_scheduled');
                });
            }
        }

        if ($request->filled('search')) {
    $search = trim($request->search);
    $query->where(function($q) use ($search) {
        // 1. Search in Main Ticket Columns
        $q->where('ticket_number', 'like', "%{$search}%")
          ->orWhere('title', 'like', "%{$search}%")
          ->orWhere('description', 'like', "%{$search}%")
          ->orWhere('vessel_name', 'like', "%{$search}%")

        // 2. Search in Requester Data (Ticket Creator)
          ->orWhereHas('requester', function($rq) use ($search) {
              $rq->where('full_name', 'like', "%{$search}%")
                 ->orWhere('name', 'like', "%{$search}%")
                 ->orWhere('email', 'like', "%{$search}%")
                 ->orWhere('department', 'like', "%{$search}%")
                 ->orWhere('position', 'like', "%{$search}%")
                 ->orWhere('job_title', 'like', "%{$search}%")
                 ->orWhere('employee_number', 'like', "%{$search}%");
          })

        // 3. Cari di Data Perusahaan (Company)
          ->orWhereHas('company', function($cq) use ($search) {
              $cq->where('name', 'like', "%{$search}%");
          })

        // 4. Cari di Data Kategori & Prioritas
          ->orWhereHas('category', function($catQ) use ($search) {
              $catQ->where('name', 'like', "%{$search}%");
          })
          ->orWhereHas('priority', function($prioQ) use ($search) {
              $prioQ->where('name', 'like', "%{$search}%");
          })

        // 5. Search in Technician / Assignee Data
          // 5. Search in Technician / Assignee Data (Single & Multiple Assignees)
          ->orWhereHas('assignedTechnicians', function($techQ) use ($search) {
              $techQ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
          })
          ->orWhereHas('assignee', function($assigneeQ) use ($search) {
              $assigneeQ->where('full_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
          })

        // 6. Cari di Data Vendor Pihak Ketiga
          ->orWhereHas('vendor', function($vQ) use ($search) {
              $vQ->where('name', 'like', "%{$search}%");
          });
    });
}

        $tickets = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $priorities = Priority::all();
        $categories = Category::where('is_active', true)->get();
        $vendors = \App\Models\Vendor::all();
        // Ambil daftar teknisi & admin yang aktif untuk dropdown filter
        $technicians = User::whereIn('role', ['technician', 'admin'])->where('is_active', true)->orderBy('name')->get();

        return view('tickets.index', compact('tickets', 'priorities', 'categories', 'vendors', 'technicians'));
    }

    public function create()
    {
        $categories = Category::with('subCategories')->where('is_active', true)->get();
        $priorities = Priority::orderBy('sort_order')->get();
        
        // PENAMBAHAN: Buka semua aset & ambil data user jika yang login Admin/Teknisi
        if (Auth::user()->role === 'admin' || Auth::user()->role === 'technician') {
            $assets = Asset::all(); // Admin melihat semua aset dengan cepat
            $users = \App\Models\User::where('is_active', true)->orderBy('name')->get(); // Untuk Dropdown On Behalf Of
        } else {
            $assets = Asset::where('assigned_to', Auth::id())->orWhereNull('assigned_to')->get();
            $users = collect(); // Kosongkan untuk user biasa
        }

        $companies = Company::where('is_active', true)->orderBy('name')->get(); 
        $vendors = \App\Models\Vendor::all(); // Load data vendor

        return view('tickets.create', compact('categories', 'priorities', 'assets', 'companies', 'users', 'vendors'));
    }

    public function store(Request $request)
    {
        // 1. Validasi Input Form (Tambahkan vendor_id & validasi minimal salah satu terisi)
        $validatedData = $request->validate([
            'requester_id' => 'nullable|exists:users,id',
            'vendor_id'    => 'nullable|exists:vendors,id',
            'title'        => 'required|string|max:255',
            'description'  => 'required|string',
            'category_id'  => 'required|exists:categories,id',
            'sub_category_id' => 'nullable|exists:sub_categories,id',
            'priority_id'  => 'required|exists:priorities,id',
            'request_type' => 'required|in:incident,service_request,problem,change_request', 
            'impact'       => 'nullable|string',
            'urgency'      => 'nullable|string',
            'location'     => 'nullable|string|max:255',
            'vessel_name'  => 'nullable|string|max:255',
            'asset_id'     => 'nullable|exists:assets,id',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,mp4,mov,avi|max:20480',
            // Scheduled Ticket Validation
            'is_scheduled'        => 'nullable|boolean',
            'scheduled_date'      => 'nullable|required_if:is_scheduled,1|date|after_or_equal:today',
            'scheduled_end_date'  => 'nullable|date|after:scheduled_date',
            'schedule_type'       => 'nullable|in:one_time,daily,weekly,monthly,yearly',
            'schedule_notes'      => 'nullable|string|max:500',
            'reminder_days_before' => 'nullable|integer|min:0|max:30',
        ], [
            'attachments.*.mimes' => 'Format file lampiran tidak diizinkan.',
            'attachments.*.max' => 'Ukuran file maksimal 20MB.',
            'scheduled_date.required_if' => 'Tanggal jadwal wajib diisi jika request terjadwal.',
            'scheduled_date.after_or_equal' => 'Tanggal jadwal tidak boleh di masa lalu.',
            'scheduled_end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);

        // Pastikan minimal salah satu (requester_id atau vendor_id) terisi jika role admin/technician
        if (in_array(Auth::user()->role, ['admin', 'technician']) && empty($request->requester_id) && empty($request->vendor_id)) {
            // Jika dikosongkan keduanya, default-kan requester ke diri sendiri (internal)
            $actualRequesterId = Auth::id();
        }

        $priority = Priority::find($request->priority_id);
        $ticketType = $validatedData['request_type'];

        // 2. Logika Penentu Requester & Deteksi On Behalf Of
        $actualRequesterId = Auth::id();
        $actualCompanyId   = Auth::user()->company_id;
        $isOnBehalf        = false;

        if (in_array(Auth::user()->role, ['admin', 'technician']) && $request->filled('requester_id') && $request->requester_id != Auth::id()) {
            $actualRequesterId = $request->requester_id;
            $requestedUser = \App\Models\User::find($request->requester_id);
            if ($requestedUser) {
                // Ambil Company ID langsung dari relasi atau property company_id milik requester
                $actualCompanyId = $requestedUser->company_id ?? ($requestedUser->company?->id ?? Auth::user()->company_id);
            }
            $isOnBehalf = true;
        }

        // 3. Penentuan Status Awal & Kebutuhan Approval
        $initialStatus = 'open';
        $needsApproval = false;
        $approvalType  = null;

        if ($ticketType === 'change_request') {
            $initialStatus = 'pending';
            $needsApproval = true;
            $approvalType  = 'change_request';
        } elseif ($isOnBehalf) {
            $initialStatus = 'pending';
            $needsApproval = true;
            $approvalType  = 'on_behalf';
        }

        // 4. Create Ticket Data (Capture vendor_id safely)
        $ticket = Ticket::create([
            'ticket_number' => Ticket::generateTicketNumber(),
            'submission_key' => $request->input('submission_key'),
            'submission_user_id' => Auth::id(),
            'public_token'  => Str::random(40),
            'title'         => $validatedData['title'],
            'description'   => $validatedData['description'],
            'vendor_id'     => $request->filled('vendor_id') ? $request->vendor_id : null,
            'category_id'   => $validatedData['category_id'],
            'sub_category_id' => $validatedData['sub_category_id'] ?? null,
            'priority_id'   => $validatedData['priority_id'],
            'requester_id'  => $request->filled('vendor_id') ? Auth::id() : $actualRequesterId, // Jika vendor, pembuat log perwakilan adalah IT yang login
            'company_id'    => $actualCompanyId,
            'type'          => $validatedData['request_type'],
            'impact'        => $request->impact ?? 'low',
            'urgency'       => $request->urgency ?? 'low',
            'location'      => $request->location,
            'vessel_name'   => $request->vessel_name,
            'status'        => $initialStatus,
            'assigned_to'   => null,
            'assigned_by'   => null,
            'due_date'      => $this->slaCalculator->calculateDueDate(now(), $priority->sla_hours ?? 24),
            // Scheduled Ticket Fields
            'is_scheduled'          => $request->boolean('is_scheduled'),
            'scheduled_date'        => $request->is_scheduled ? $request->scheduled_date : null,
            'scheduled_end_date'    => $request->is_scheduled ? $request->scheduled_end_date : null,
            'schedule_type'         => $request->is_scheduled ? ($request->schedule_type ?? 'one_time') : 'one_time',
            'schedule_notes'        => $request->schedule_notes,
            'reminder_days_before'  => $request->reminder_days_before ?? 1,
            'schedule_reminder_sent' => false,
        ]);

        // 5. Handling Approval atau Auto-Assign Rule
        if ($needsApproval) {
            TicketApproval::create([
                'ticket_id' => $ticket->id,
                'requested_by' => Auth::id(), // User who created ticket (Admin/Technician)
                'justification' => $isOnBehalf ? 'On Behalf Of ticket creation requires Manager/Admin approval.' : $request->description,
                'approval_level' => $approvalType === 'change_request' ? 'it_head' : 'manager',
                'status' => 'pending',
            ]);
        } else {
            $autoAssignee = \App\Models\AutoAssignRule::findAssignee(
                $request->category_id,
                $request->sub_category_id,
                $actualCompanyId,
                $request->vessel_name,
                Auth::user()->source
            );
            
            if ($autoAssignee) {
                $ticket->update([
                    'assigned_to' => $autoAssignee,
                    'assigned_at' => now(),
                    'status' => 'assigned',
                ]);
                TicketHistory::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $autoAssignee,
                    'field' => 'assigned_to',
                    'new_value' => User::find($autoAssignee)->name,
                    'note' => 'Auto-assigned based on rule',
                ]);
            }
        }

        // 6. Simpan Relasi Asset
        if ($request->filled('asset_id')) {
            $ticket->assets()->attach($request->asset_id);
        }

        // 7. Simpan Lampiran (Attachments)
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets/' . $ticket->id, 'local'); 
                
                $ticket->attachments()->create([
                    'user_id' => Auth::id(),
                    'filename' => basename($path),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'path' => $path, 
                ]);
            }
        }

        // 8. Catat History
        $historyNote = 'Ticket created';
        if ($isOnBehalf) {
            $requesterName = User::find($actualRequesterId)?->name ?? 'User';
            $historyNote .= " On Behalf Of {$requesterName} (Menunggu Approval Admin/Atasan)";
        }

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'field' => 'status',
            'new_value' => $ticket->status,
            'note' => $historyNote,
        ]);

        // Send WhatsApp messages individually through the existing queue worker.
        $this->waService->queueMessages();

        // 9. Kirim Notifikasi (Integrasi Lengkap Vendor & On Behalf)
        $ticket->load(['requester', 'priority', 'category', 'company', 'vendor', 'attachments']);
        
        $extraNote = 'Kategori: ' . $ticket->category->name;
        
        // Add Vendor Information If Ticket Originated from Vendor
        if ($ticket->vendor) {
            $extraNote .= "\n\n🏢 *DELEGATED VENDOR SOURCE:*";
            $extraNote .= "\n• Vendor: " . $ticket->vendor->name . ($ticket->vendor->code ? " ({$ticket->vendor->code})" : "");
            $extraNote .= "\n• PIC: " . ($ticket->vendor->contact_person ?? '-');
            $extraNote .= "\n• Telp: " . ($ticket->vendor->phone ?? '-');
        }

        if ($isOnBehalf) {
            $extraNote .= "\n\n⚠️ *MEMBUTUHKAN APPROVAL (ON BEHALF OF)* oleh Admin/Atasan.";
        }
        
        if ($ticket->attachments->count() > 0) {
            $extraNote .= "\n\n*Lampiran:* Tersedia " . $ticket->attachments->count() . " file/video.";
        }
        
        $extraNote .= "\n\n👉 *View Ticket Details:* " . route('tickets.show', $ticket->id);

        try {
            // 1. Notification to Requester (ticket creator)
            $this->waService->notifyTicketCreated($ticket);
            
            // 2. Notifikasi ke Admin default (via WA)
            $actionTitle = $ticket->vendor ? 'Ticket Created via Vendor (' . $ticket->vendor->name . ')' : ($isOnBehalf ? 'Ticket On Behalf Created (Needs Approval)' : 'Ticket Created');
            $this->notifyAdminViaWa($ticket, $actionTitle, $extraNote);

            // 3. BLAST WA ke semua Teknisi & Admin aktif
            $this->waService->blastNewTicketToAllTechnicians($ticket);

            // 4. BLAST Email to all active Technicians & Admins
            $techsAndAdmins = User::whereIn('role', ['admin', 'technician'])
                ->where('is_active', true)
                ->get();
            
            foreach ($techsAndAdmins as $user) {
                try {
                    $user->notify(new TicketNotification($ticket, $isOnBehalf ? 'on_behalf_approval_required' : 'created'));
                } catch (\Exception $e) {
                    Log::error("Email notification failed for {$user->email}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error('Notification Failed: ' . $e->getMessage());
        }

        $successMsg = $isOnBehalf 
            ? 'Ticket successfully created on behalf of another user and is currently awaiting Admin/Manager approval.' 
            : 'Ticket created successfully.';

        return redirect()->route('tickets.show', $ticket)->with('success', $successMsg);
    }

    public function downloadAttachment($ticketId, $attachmentId)
{
    $ticket = \App\Models\Ticket::find($ticketId);
    if (! $ticket) {
        abort(404, 'Ticket not found.');
    }

    $attachment = \App\Models\TicketAttachment::where('id', $attachmentId)
                ->where('ticket_id', $ticket->id)
                ->first();
                
    if (! $attachment) {
        abort(404, 'Berkas lampiran tidak ditemukan.');
    }

    $path = $attachment->path;
    $disk = \Illuminate\Support\Facades\Storage::disk('local')->exists($path) ? 'local' : 'public';

    if (! \Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
        $path = str_replace('storage/', '', $path);
        if (! \Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
            abort(404, 'File fisik lampiran kosong atau tidak ada di server.');
        }
    }

    // Tambahkan kondisi mode view di bawah ini
    if (request()->query('mode') === 'view') {
        return \Illuminate\Support\Facades\Storage::disk($disk)->response($path);
    }

    return \Illuminate\Support\Facades\Storage::disk($disk)->download($path, $attachment->original_name);
}

    public function show(Ticket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $ticket->load([
            'requester',
            'assignee',
            'priority',
            'category',
            'company',
            'attachments' => function ($q) {
                $q->whereNull('ticket_comment_id');
            },
            'comments.user',
            'comments.attachments'
        ]);

        $vendors = \App\Models\Vendor::all();
        $technicians = User::whereIn('role', ['technician', 'admin'])->where('is_active', true)->get();

        $cannedResponses = [];
        if (in_array(Auth::user()->role, ['admin', 'technician'])) {
            $cannedResponses = \App\Models\CannedResponse::where('is_active', true)
                ->where(function ($q) use ($ticket) {
                    $q->where('category_id', $ticket->category_id)->orWhereNull('category_id');
                })
                ->orderByDesc('usage_count')
                ->limit(10)
                ->get();
        }

        return view('tickets.show', compact('ticket', 'technicians', 'cannedResponses', 'vendors'));
    }

  public function assign(Request $request, Ticket $ticket)
    {
        $request->validate([
            'assigned_to' => 'nullable',
            'vendor_id'   => 'nullable|exists:vendors,id', // Validasi vendor_id
            'note'        => 'nullable|string|max:500'
        ]);

        $assignedIds = $request->filled('assigned_to') ? (is_array($request->assigned_to) ? $request->assigned_to : [$request->assigned_to]) : [];

        foreach ($assignedIds as $userId) {
            $targetUser = User::find($userId);
            if (!$targetUser) {
                return back()->with('error', 'User yang dipilih tidak ditemukan.');
            }
            if (Auth::user()->role === 'technician' && $targetUser->role !== 'admin') {
                return back()->with('error', 'Access denied: Technician can only reassign to Admin.');
            }
        }

        $oldAssignee = $ticket->assigned_to;
        $oldVendorId = $ticket->vendor_id;
        
        // AMBIL DATA VENDOR_ID DARI REQUEST (Bisa null jika dilepas atau tidak dipilih)
        $newVendorId = $request->filled('vendor_id') ? $request->vendor_id : null;

        if (count($assignedIds) > 1 && Auth::user()->role === 'admin') {
            $ticket->assignedTechnicians()->sync($assignedIds);
            
            $ticket->update([
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
                'status'      => 'assigned',
                'assigned_to' => null, 
                'vendor_id'   => $newVendorId, // <-- SIMPAN VENDOR ID DI SINI
            ]);

            $technicianNames = User::whereIn('id', $assignedIds)->pluck('name')->implode(', ');
            $historyNote = $request->note ?: "Multiple assigned to: {$technicianNames}" . ($newVendorId ? " | Vendor: " . \App\Models\Vendor::find($newVendorId)?->name : "");

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id'   => Auth::id(),
                'field'     => 'assigned_to',
                'old_value' => $oldAssignee ? User::find($oldAssignee)?->name : null,
                'new_value' => Auth::user()->name,
                'note'      => $historyNote,
            ]);
        } else {
            $singleTargetId = !empty($assignedIds) ? $assignedIds[0] : $ticket->assigned_to;
            $targetUser = $singleTargetId ? User::find($singleTargetId) : null;

            if (method_exists($ticket, 'assignedTechnicians') && !empty($assignedIds)) {
                $ticket->assignedTechnicians()->sync($assignedIds);
            }

            $ticket->update([
                'assigned_to' => $singleTargetId,
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
                'status'      => 'assigned',
                'vendor_id'   => $newVendorId, // <-- SIMPAN VENDOR ID DI SINI
            ]);

            $vendorName = $newVendorId ? (\App\Models\Vendor::find($newVendorId)?->name ?? 'Vendor') : 'Internal IT';
            $historyNote = $request->note ?: ($newVendorId ? "Ticket delegated to vendor: {$vendorName}" : 'Ticket assignment updated');

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id'   => Auth::id(),
                'field'     => 'assigned_to',
                'old_value' => $oldAssignee ? User::find($oldAssignee)?->name : null,
                'new_value' => $targetUser ? $targetUser->name : ($newVendorId ? $vendorName : 'Unassigned'),
                'note'      => $historyNote,
            ]);
        }

        try {
            $this->notifyAdminViaWa($ticket, 'Ticket Assignment / Vendor Updated', $request->note ?? 'Updated via quick action');
        } catch (\Exception $e) {
            Log::error('WA Admin Alert Failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Vendor & assignment updated successfully.');
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        if ($ticket->status === 'closed' && Auth::user()->role !== 'admin') {
            return back()->with('error', 'Closed tickets are permanently locked. Only Admin can modify them.');
        }

        $request->validate([
            'status' => 'required|in:open,assigned,in_progress,pending,resolved,closed,cancelled',
            'resolution_notes' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'required|image|mimes:jpg,jpeg,png|max:20480',
        ]);

        if (Auth::user()->role === 'technician' && $request->status === 'closed') {
            return back()->with('error', 'Access denied: Technicians are not allowed to close tickets.');
        }

        if ($request->status === 'closed' && $ticket->status === 'resolved' && !$ticket->rating) {
            if (Auth::user()->role !== 'admin') {
                return back()->with('error', 'Ticket cannot be closed until the requester provides a rating.');
            }
        }

        // ==========================================
        // TAMBAHAN: AUTO-ASSIGN JIKA MASIH UNASSIGNED & YANG INTERAKSI ADMIN/TEKNISI
        // ==========================================
        // ==========================================
        // AUTO-ASSIGN JIKA MASIH UNASSIGNED & YANG INTERAKSI ADMIN/TEKNISI
        // ==========================================
        if (empty($ticket->assigned_to) && $ticket->assignedTechnicians->isEmpty() && in_array(Auth::user()->role, ['admin', 'technician'])) {
            $ticket->update([
                'assigned_to' => Auth::id(),
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
            ]);
            
            if (method_exists($ticket, 'assignedTechnicians')) {
                $ticket->assignedTechnicians()->sync([Auth::id()]);
            }

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id'   => Auth::id(),
                'field'     => 'assigned_to',
                'new_value' => Auth::user()->name,
                'note'      => 'Auto-assigned based on first status update interaction',
            ]);
        }
        // ==========================================

        $oldStatus = $ticket->status;
        
        // STATUS LOCK: Status follows the active choice of logged in Admin / Technician
        $data = ['status' => $request->status];

        // Jika ada antrean approval pending (Kasus On-Behalf / Change Request), selesaikan otomatis & kirim WhatsApp Alert ke Admin
        if ($ticket->approvals()->where('status', 'pending')->exists()) {
            $approvalStatus = ($request->status === 'cancelled') ? 'rejected' : 'approved';
            
            $ticket->approvals()->where('status', 'pending')->update([
                'status'      => $approvalStatus,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'notes'       => $request->resolution_notes ?? 'Auto-approved via active status transition by ' . Auth::user()->name,
            ]);

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id'   => Auth::id(),
                'field'     => 'status',
                'old_value' => 'pending',
                'new_value' => $request->status,
                'note'      => 'Approval automatically cleared and status locked to ' . $request->status . ' by ' . Auth::user()->name,
            ]);

            // Send WhatsApp Alert to Admin that On-Behalf ticket has been actioned/resolved by technician
            try {
                $waAlert = "🔔 *[TICKET APPROVAL AUTO-CLEARED]*\n\n";
                $waAlert .= "• Ticket ID: *{$ticket->ticket_number}*\n";
                $waAlert .= "• Action By: *" . Auth::user()->name . "*\n";
                $waAlert .= "• Status Locked: *" . strtoupper($request->status) . "*\n\n";
                $waAlert .= "_Previous approval status has been auto-approved because technician directly responded/resolved the ticket._";
                
                $this->notifyAdminViaWa($ticket, 'On-Behalf Status Updated & Approved', $waAlert);
            } catch (\Exception $e) {
                Log::error('WA Approval Clear Notification Failed: ' . $e->getMessage());
            }
        }

        if ($oldStatus === 'resolved' && $request->status !== 'resolved' && $request->status !== 'closed' && Auth::user()->role !== 'admin') {
            return back()->with('error', 'Resolved tickets can only be changed via Reopen button by Requester or modified directly by Admin.');
            $ticket->load(['requester', 'assignee', 'assignedTechnicians']);
            $requesterPhone = $ticket->requester?->phone;

            if ($requesterPhone) {
                try {
                    $techs = $ticket->assignedTechnicians->pluck('name')->join(', ') ?: ($ticket->assignee?->name ?? 'Tim IT');

                    $waMsg  = "⚠️ *[TICKET STATUS UPDATE - REOPENED BY TECH]* ⚠️\n\n";
                    $waMsg .= "Dear *{$ticket->requester->name}*,\n\n";
                    $waMsg .= "Please **DISREGARD** the previous rating link. Your ticket *{$ticket->ticket_number}* (*{$ticket->title}*) has been moved back from *Resolved* to *" . strtoupper(str_replace('_', ' ', $request->status)) . "* by *{$techs}* for further adjustments/fixes.\n\n";
                    
                    if ($request->filled('resolution_notes')) {
                        $waMsg .= "📝 *Technician Note:*\n";
                        $waMsg .= "_{$request->resolution_notes}_\n\n";
                    }
                    
                    $waMsg .= "Our team is still working on your request. We will notify you once it is truly completed.\n\n";
                    $waMsg .= "_Thank you for your understanding!_";

                    $this->waService->sendMessage($requesterPhone, $waMsg);
                } catch (\Exception $e) {
                    Log::error('Failed to send status revert WA notification: ' . $e->getMessage());
                }
            }
        }

        
        if ($request->status === 'resolved') {
            if (empty(trim($request->resolution_notes))) {
                return back()->with('error', 'Resolution notes/comments are required before resolving the ticket.');
            }

            $data['resolved_at'] = now();
            $data['resolution_notes'] = $request->resolution_notes;

            $ticket->load(['requester', 'assignee', 'assignedTechnicians']);
            
            $requesterPhone = $ticket->requester?->phone ?? env('WA_DEFAULT_TO', '628563339320');
            $requesterName  = $ticket->requester?->name ?? 'User';

            if (!empty($requesterPhone)) {
                try {
                    $publicLink = route('ticket.public.review', $ticket->public_token);
                    $techs = $ticket->assignedTechnicians->pluck('name')->join(', ') ?: ($ticket->assignee?->name ?? 'Tim IT');

                    $waMessage  = "⚠️ *[YOUR PROBLEM SOLVED - TICKET RESOLVED - RATING REQUIRED]* ⚠️\n\n";
                    $waMessage .= "Dear *{$requesterName}*,\n\n";
                    $waMessage .= "Your ticket *{$ticket->ticket_number}* (*{$ticket->title}*) has been **RESOLVED** by *{$techs}*.\n\n";
                    $waMessage .= "📋 *Initial Issue:*\n";
                    $waMessage .= "_{$ticket->description}_\n\n";
                    $waMessage .= "📝 *Resolution Notes:*\n";
                    $waMessage .= "_{$request->resolution_notes}_\n\n";
                    $waMessage .= "⭐⭐ *PLEASE RATE OUR SERVICE!* ⭐⭐\n";
                    $waMessage .= "Your feedback is **ESSENTIAL** to evaluate our IT Service performance and formally **CLOSE THIS TICKET**.\n\n";
                    $waMessage .= "👇 **CLICK THE LINK BELOW TO PROVIDE YOUR RATING (NO LOGIN REQUIRED):**\n";
                    $waMessage .= "👉 {$publicLink}\n\n";
                    $waMessage .= "*If the issue is NOT completely resolved, you can choose to REOPEN the ticket via the link above.*\n\n";
                    $waMessage .= "_Thank you for your cooperation!_";

                    $this->waService->sendMessage($requesterPhone, $waMessage);
                } catch (\Exception $e) {
                    Log::error('Failed to send WA Public Review to Requester: ' . $e->getMessage());
                }
            }
        }
        // TAMBAHAN FOKUS: Jika status dicancel, hentikan SLA / kosongkan due_date
        if ($request->status === 'cancelled') {
            $data['due_date'] = null;
        } elseif ($request->status === 'closed') {
            $data['closed_at'] = now();
        } elseif ($request->status === 'in_progress' && !$ticket->first_response_at) {
            $data['first_response_at'] = now();
        }

        $ticket->update($data);

        if ($request->hasFile('attachments')) {
            $comment = $ticket->comments()->create([
                'user_id' => Auth::id(),
                'comment' => $request->resolution_notes ?: 'Status update attachments',
                'is_internal' => false,
            ]);
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets/' . $ticket->id . '/comments', 'local');
                $ticket->attachments()->create([
                    'ticket_comment_id' => $comment->id,
                    'user_id' => Auth::id(),
                    'filename' => basename($path),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'path' => $path,
                ]);
            }
        }

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'field' => 'status',
            'old_value' => $oldStatus,
            'new_value' => $request->status,
            'note' => $request->resolution_notes ?? null,
        ]);

        $ticket->load(['assignee', 'requester', 'priority']);

        $this->notifyAdminViaWa($ticket, 'Status Changed to ' . strtoupper($request->status), $request->resolution_notes ?? '-');
        $this->sendStatusUpdateNotifications($ticket, $oldStatus, $request->status);

        return back()->with('success', 'Ticket status updated successfully.');
    }

    public function addComment(Request $request, Ticket $ticket)
    {
        $request->validate([
            'comment' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,zip,rar,tar,7z,mp4,mov,avi,mkv|max:20480',
        ], [
            'attachments.*.mimes' => 'File format not allowed. Use JPG, PNG, PDF, Office, ZIP, RAR, or Video.',
            'attachments.*.max' => 'Maximum file size is 20MB per attachment.'
        ]);

        $this->waService->queueMessages();

        // ==========================================
        // AUTO-ASSIGN IF STILL UNASSIGNED & COMMENTER IS ADMIN/TECHNICIAN
        // ==========================================
        if (empty($ticket->assigned_to) && $ticket->assignedTechnicians->isEmpty() && in_array(Auth::user()->role, ['admin', 'technician'])) {
            $ticket->update([
                'assigned_to' => Auth::id(),
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
            ]);

            if (method_exists($ticket, 'assignedTechnicians')) {
                $ticket->assignedTechnicians()->sync([Auth::id()]);
            }

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'user_id'   => Auth::id(),
                'field'     => 'assigned_to',
                'new_value' => Auth::user()->name,
                'note'      => 'Auto-assigned based on first comment/reply interaction',
            ]);
        }
        // ==========================================

        // 1. Save comment/reply
        $comment = $ticket->comments()->create([
            'user_id' => auth()->id(),
            'submission_key' => $request->input('submission_key'),
            'comment' => $request->comment,
            'is_internal' => $request->has('is_internal'),
        ]);
        
        // 2. Save attachments if any
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets/' . $ticket->id . '/comments', 'public');
                
                $ticket->attachments()->create([
                    'ticket_comment_id' => $comment->id,
                    'ticket_id' => $ticket->id,
                    'user_id' => Auth::id(),
                    'filename' => basename($path),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'path' => $path, 
                ]);
            }
        }

        // 3. Send Comment Notification (if not internal comment)
        if (!$request->has('is_internal')) {
            $this->sendCommentNotification($ticket, $comment);
        }

        return back()->with('success', 'Comment and attachments added successfully.');
    }

    /**
     * Send notification when a new comment is added to a ticket
     */
    private function sendCommentNotification(Ticket $ticket, $comment)
    {
        $ticket->load(['requester', 'assignee', 'priority']);
        $commenter = Auth::user();
        
        // Build recipients list (exclude commenter)
        $recipients = collect();
        
        // Add requester if not the commenter
        if ($ticket->requester && $ticket->requester->id !== $commenter->id) {
            $recipients->push($ticket->requester);
        }
        
        // Add assignee if not the commenter
        if ($ticket->assignee && $ticket->assignee->id !== $commenter->id) {
            $recipients->push($ticket->assignee);
        }
        
        // Add admins (for visibility)
        $admins = User::where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $commenter->id)
            ->get();
        $recipients = $recipients->merge($admins)->unique('id');

        // Build WA message
        $commentPreview = \Illuminate\Support\Str::limit($comment->comment, 150);
        $waMessage = "*[NEW COMMENT]*\n\n" .
            "Ticket: *{$ticket->ticket_number}*\n" .
            "Title: {$ticket->title}\n" .
            "Comment by: *{$commenter->name}*\n\n" .
            "💬 \"{$commentPreview}\"\n\n" .
            "👉 " . route('tickets.show', $ticket->id);

        foreach ($recipients as $user) {
            try {
                // Send Email
                $user->notify(new TicketNotification($ticket, 'new_comment', "New comment by {$commenter->name}"));
                
                // Send WA
                if ($user->phone) {
                    $this->waService->sendMessage($user->phone, $waMessage);
                }
            } catch (\Exception $e) {
                Log::error("Failed to send comment notification to {$user->email}: " . $e->getMessage());
            }
        }
    }

   public function reopen(Request $request, Ticket $ticket)
    {
        if ($ticket->status !== 'resolved') {
            return back()->with('error', 'Only tickets with Resolved status can be reopened.');
        }

        $request->validate(['reason' => 'required|string|max:500']);

        $ticket->update([
            'status' => 'in_progress',
            'resolved_at' => null, 
        ]);

        $ticket->load('requester');
        $requesterName = $ticket->requester?->name ?? 'Requester';

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $ticket->requester_id,
            'field' => 'status',
            'old_value' => 'resolved',
            'new_value' => 'in_progress',
            'note' => "Reopened oleh Requester ({$requesterName}): " . $request->reason,
        ]);

        $this->notifyAdminViaWa($ticket, 'Ticket Reopened', 'Requester: ' . $requesterName . ' | Reason?: ' . $request->reason);

        if ($ticket->assignee) {
            $ticket->load(['requester', 'priority', 'assignee']);
            $this->waService->sendMessage(
                $ticket->assignee->phone, 
                "*[TICKET REOPENED]*\n\nTiket {$ticket->ticket_number} Open Back by Requester ({$requesterName}) With Reason:\n{$request->reason}\n\nCurrent status changed back to *In Progress*."
            );
            $ticket->assignee->notify(new TicketNotification($ticket, 'reopened', $request->reason));
        }

        $this->sendStatusUpdateNotifications($ticket, 'resolved', 'in_progress');

        return back()->with('success', 'Ticket not Finished yet. Status Back to In Progress and Technician has been notified.');
    }

    public function getSubCategories($categoryId)
    {
        return response()->json(
            SubCategory::where('category_id', $categoryId)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name'])
        );
    }

    public function edit(Ticket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        if (!in_array($ticket->status, ['open', 'assigned'])) {
            return back()->with('error', 'Tickets can only be edited when status is Open or Assigned.');
        }

        $categories = Category::with('subCategories')->where('is_active', true)->get();
        $priorities = Priority::orderBy('sort_order')->get();
        $vendors = \App\Models\Vendor::all(); // Load data vendor untuk edit

        return view('tickets.edit', compact('ticket', 'categories', 'priorities', 'vendors'));
    }

    public function update(Request $request, Ticket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        // Jangan batasi hanya open/assigned jika ingin teks/deskripsi bisa diedit, 
        // tapi pastikan status TIDAK TERUBAH (tetap pada status aslinya seperti resolved/closed).
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        // Pastikan field status tidak tersentuh sama sekali saat update data umum
        $ticket->update($request->only(['title', 'description', 'category_id', 'priority_id', 'vendor_id', 'impact', 'location', 'vessel_name']));

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'field' => 'edited',
            'note' => 'Ticket edited by requester',
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket updated successfully.');
    }

    private function authorizeTicketAccess(Ticket $ticket): void
    {
        $user = Auth::user();
        if ($user->role === 'user' && $ticket->requester_id !== $user->id) {
            abort(403);
        }
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'ticket_ids' => 'required|array',
            'action' => 'required|in:assign,close,cancel',
        ]);

        if ($request->action === 'close' && Auth::user()->role === 'technician') {
            return back()->with('error', 'Access denied: Technicians are not allowed to bulk close tickets.');
        }

        $tickets = Ticket::whereIn('id', $request->ticket_ids)->get();
        $count = 0;

        foreach ($tickets as $ticket) {
            if ($request->action === 'assign' && $request->filled('assign_to')) {
                $ticket->update([
                    'assigned_to' => $request->assign_to,
                    'assigned_at' => now(),
                    'status' => 'assigned',
                ]);
                $count++;
            } elseif ($request->action === 'close') {
                $ticket->update(['status' => 'closed', 'closed_at' => now()]);
                $count++;
            } elseif ($request->action === 'cancel') {
                $ticket->update(['status' => 'cancelled']);
                $count++;
            }
        }

        return back()->with('success', "{$count} tickets updated successfully.");
    }

    public function rateAndClose(Request $request, Ticket $ticket)
    {
        if ($ticket->status !== 'resolved') {
            return back()->with('error', 'Only tickets with Resolved status can be reviewed and closed.');
        }

        $request->validate([
            'ratings'    => 'nullable|array',
            'feedbacks'  => 'nullable|array',
            'feedback'   => 'nullable|string|max:1000'
        ]);

        $ticket->load(['requester', 'assignedTechnicians', 'assignee']);
        $requesterId   = $ticket->requester_id ?? Auth::id();
        $requesterName = $ticket->requester?->name ?? Auth::user()->name ?? 'Requester';

        $ratingsArray = $request->input('ratings', []);
        $feedbacksArray = $request->input('feedbacks', []);

        // Filter hanya nilai rating yang terisi valid (1-5)
        $validRatings = array_filter($ratingsArray, function($v) {
            return is_numeric($v) && $v >= 1 && $v <= 5;
        });

        $avgRating = count($validRatings) > 0 ? array_sum($validRatings) / count($validRatings) : 5;
        
        // Ambil ID teknisi pertama yang ter-assign, fallback ke assigned_to, atau ID user aktif
        $firstTechId = !empty($validRatings) ? array_key_first($validRatings) : ($ticket->assigned_to ?? $ticket->assignedTechnicians->first()?->id ?? Auth::id());

        // Susun detail ulasan per teknisi
        $detailedFeedbackArr = [];
        if (!empty($validRatings)) {
            foreach ($validRatings as $techId => $score) {
                $techModel = User::find($techId);
                $techName = $techModel ? $techModel->name : 'Technician';
                $techComment = !empty($feedbacksArray[$techId]) ? $feedbacksArray[$techId] : 'Layanan sangat baik dan cepat ditangani.';
                $detailedFeedbackArr[] = "{$techName}: {$score}/5 Stars (Note: {$techComment})";
            }
        } else {
            $detailedFeedbackArr[] = "General Rating: " . round($avgRating) . "/5 Stars";
        }
        
        $combinedFeedback = implode(" | ", $detailedFeedbackArr);
        if (!empty($request->feedback)) {
            $combinedFeedback .= " [Overall Feedback: " . $request->feedback . "]";
        }

        // Simpan atau Update Rating di Database
        $ticket->rating()->updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'user_id'                 => $requesterId, 
                'technician_id'           => $firstTechId, 
                'rating'                  => round($avgRating),
                'feedback'                => $combinedFeedback,
                'resolution_time_minutes' => $ticket->resolution_time,
            ]
        );

        // Change Ticket Status to Closed
        $ticket->update([
            'status'    => 'closed',
            'closed_at' => now(),
        ]);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id'   => $requesterId,
            'field'     => 'status',
            'old_value' => 'resolved',
            'new_value' => 'closed',
            'note'      => "Ticket resolved and reviewed by {$requesterName} with rating: " . round($avgRating) . ' Stars',
        ]);

        // Execute WhatsApp Notification
        try {
            $this->waService->notifyTicketClosed($ticket);
            $this->notifyAdminViaWa($ticket, 'Ticket Closed & Rated', "Requester: {$requesterName} | Rating: " . round($avgRating) . "/5\nFeedback: {$combinedFeedback}");

            if ($ticket->assignee) {
                $ticket->assignee->notify(new TicketNotification($ticket, 'closed'));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send WA Rate & Close: ' . $e->getMessage());
        }

        return back()->with('success', 'Thank you! Ticket has been successfully closed and your review has been saved.');
    }

   public function myTickets(Request $request)
    {
        $user = Auth::user();
        
        $query = Ticket::with([
            'requester.company', 
            'assignee', 
            'assignedTechnicians', 
            'priority', 
            'category', 
            'company',
            'vendor',
            'approvals.requester',
            'attachments' => function ($q) {
                $q->whereNull('ticket_comment_id');
            }
        ]);

        if ($user->role === 'user') {
            $query->where('requester_id', $user->id);
        } elseif ($user->role === 'technician' || $user->role === 'admin') {
            // My Tickets shows tickets assigned to the technician OR created by them
            $query->where(function($q) use ($user) {
                $q->where('assigned_to', $user->id)
                  ->orWhereHas('assignedTechnicians', function($t) use ($user) {
                      $t->where('user_id', $user->id);
                  })
                  ->orWhere('requester_id', $user->id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority_id', $request->priority);
        }
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('vendor_id')) {
            if ($request->vendor_id === 'none') {
                $query->whereNull('vendor_id');
            } else {
                $query->where('vendor_id', $request->vendor_id);
            }
        }
        if ($request->filled('search')) {
    $search = trim($request->search);
    $query->where(function($q) use ($search) {
        // 1. Search in Main Ticket Columns
        $q->where('ticket_number', 'like', "%{$search}%")
          ->orWhere('title', 'like', "%{$search}%")
          ->orWhere('description', 'like', "%{$search}%")
          ->orWhere('vessel_name', 'like', "%{$search}%")

        // 2. Search in Requester Data (Ticket Creator)
          ->orWhereHas('requester', function($rq) use ($search) {
              $rq->where('full_name', 'like', "%{$search}%")
                 ->orWhere('name', 'like', "%{$search}%")
                 ->orWhere('email', 'like', "%{$search}%")
                 ->orWhere('department', 'like', "%{$search}%")
                 ->orWhere('position', 'like', "%{$search}%")
                 ->orWhere('job_title', 'like', "%{$search}%")
                 ->orWhere('employee_number', 'like', "%{$search}%");
          })

        // 3. Cari di Data Perusahaan (Company)
          ->orWhereHas('company', function($cq) use ($search) {
              $cq->where('name', 'like', "%{$search}%");
          })

        // 4. Cari di Data Kategori & Prioritas
          ->orWhereHas('category', function($catQ) use ($search) {
              $catQ->where('name', 'like', "%{$search}%");
          })
          ->orWhereHas('priority', function($prioQ) use ($search) {
              $prioQ->where('name', 'like', "%{$search}%");
          })

          // 5. Search in Technician / Assignee Data (Single & Multiple Assignees)
          ->orWhereHas('assignedTechnicians', function($techQ) use ($search) {
              $techQ->where('full_name', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
          })
          ->orWhereHas('assignee', function($assigneeQ) use ($search) {
              $assigneeQ->where('full_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
          })

        // 6. Cari di Data Vendor Pihak Ketiga
          ->orWhereHas('vendor', function($vQ) use ($search) {
              $vQ->where('name', 'like', "%{$search}%");
          });
    });
}

        $tickets = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $priorities = Priority::all();
        $categories = Category::where('is_active', true)->get();
        $vendors = \App\Models\Vendor::all();

        return view('tickets.index', compact('tickets', 'priorities', 'categories', 'vendors'))->with('isMyTickets', true);
    }

    public function updatePriority(Request $request, Ticket $ticket)
    {
        // 1. Pastikan hanya Admin atau Technician yang boleh merubah prioritas/impact
        if (!in_array(Auth::user()->role, ['admin', 'technician'])) {
            return back()->with('error', 'Access denied: Only Admin and Technicians are allowed to adjust Priority & Impact.');
        }

        $request->validate([
            'priority_id' => 'required|exists:priorities,id',
            'impact'      => 'nullable|string|in:low,medium,high,critical',
            'urgency'     => 'nullable|string|in:low,medium,high,critical',
            'reason'      => 'nullable|string|max:255',
        ]);

        $oldPriority = $ticket->priority->name ?? 'None';
        $oldImpact   = $ticket->impact ?? 'low';

        $newPriority = Priority::findOrFail($request->priority_id);

        // 2. Hitung ulang SLA Due Date berdasarkan SLA jam dari prioritas baru
        $newDueDate = $this->slaCalculator->calculateDueDate($ticket->created_at, $newPriority->sla_hours ?? 24);

        // 3. Update ticket data
        $ticket->update([
            'priority_id' => $newPriority->id,
            'impact'      => $request->impact ?? $ticket->impact,
            'urgency'     => $request->urgency ?? $ticket->urgency,
            'due_date'    => $newDueDate,
        ]);

        // 4. Catat riwayat perubahan ke TicketHistory
        $note = "Priority changed from {$oldPriority} to {$newPriority->name}";
        if ($request->impact && $request->impact !== $oldImpact) {
            $note .= " | Impact changed from " . ucfirst($oldImpact) . " to " . ucfirst($request->impact);
        }
        if ($request->filled('reason')) {
            $note .= " (Reason: " . $request->reason . ")";
        }

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id'   => Auth::id(),
            'field'     => 'priority_id',
            'old_value' => $oldPriority,
            'new_value' => $newPriority->name,
            'note'      => $note,
        ]);

        // 5. Kirim Notifikasi WA ke Admin/Teknisi
        $this->notifyAdminViaWa($ticket, 'Priority Adjusted by Admin/Tech', $note);

        return back()->with('success', "Ticket priority successfully adjusted to {$newPriority->name} and the SLA due date has been updated.");
    }

    /**
     * Export single ticket detail as a well-formatted PDF report (for evidence/documentation purposes).
     */
    public function exportPdf(Ticket $ticket)
    {
        $this->authorizeTicketAccess($ticket);

        $ticket->load([
            'requester',
            'assignee',
            'priority',
            'category',
            'company',
            'vendor',
            'assets',
            'rating',
            'attachments' => function ($q) {
                $q->whereNull('ticket_comment_id');
            },
            'histories.user',
            'comments' => function ($q) {
                $q->orderBy('created_at');
            },
            'comments.user',
            'comments.attachments',
        ]);

        // Merge histories & comments into a single chronological timeline for the report
        $timeline = collect();

        foreach ($ticket->histories as $history) {
            $timeline->push([
                'type'       => 'history',
                'user'       => $history->user->name ?? 'System',
                'created_at' => $history->created_at,
                'content'    => $history->note ?: trim("Field '{$history->field}' changed from '{$history->old_value}' to '{$history->new_value}'"),
            ]);
        }

        foreach ($ticket->comments as $comment) {
            $timeline->push([
                'type'       => $comment->is_internal ? 'internal_note' : 'comment',
                'user'       => $comment->user->name ?? 'Unknown',
                'created_at' => $comment->created_at,
                'content'    => $comment->comment,
                'attachments' => $comment->attachments,
            ]);
        }

        $timeline = $timeline->sortBy('created_at')->values();

        $pdf = Pdf::loadView('exports.ticket-detail-pdf', [
            'ticket'      => $ticket,
            'timeline'    => $timeline,
            'generatedAt' => now(),
            'generatedBy' => Auth::user(),
        ])->setPaper('a4', 'portrait');

        $filename = 'Ticket-Report-' . $ticket->ticket_number . '.pdf';

        return $pdf->stream($filename);
    }
}