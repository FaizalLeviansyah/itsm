<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ticket_number', 'public_token', 'title', 'description', 'category_id', 'sub_category_id',
        'submission_key', 'submission_user_id', 'recurring_parent_id',
        'priority_id', 'requester_id', 'assigned_to', 'assigned_by', 'status',
        'impact', 'urgency', 'type', 'location', 'vessel_name', 'vessel_id',
        'company_id', 'vendor_id', 'due_date', 'first_response_at', 'resolved_at', 'closed_at',
        'assigned_at', 'resolution_notes', 'sla_breached',
        // Scheduled Ticket Fields
        'is_scheduled', 'scheduled_date', 'scheduled_end_date', 'schedule_type',
        'schedule_notes', 'schedule_reminder_sent', 'reminder_days_before',
    ];

        // 2. Tambahkan event booted agar token ter-generate otomatis saat pembuatannya
    protected static function booted(): void
    {
        static::creating(function ($ticket) {
            if (empty($ticket->public_token)) {
                $ticket->public_token = \Illuminate\Support\Str::random(40);
            }
        });
    }

    protected $casts = [
        'due_date' => 'datetime',
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'assigned_at' => 'datetime',
        'sla_breached' => 'boolean',
        // Scheduled Ticket Casts
        'is_scheduled' => 'boolean',
        'scheduled_date' => 'datetime',
        'scheduled_end_date' => 'datetime',
        'schedule_reminder_sent' => 'boolean',
    ];

    public static function generateTicketNumber(): string
    {
        $prefix = 'TKT';
        $date = now()->format('Ymd');
        $last = static::withTrashed()->whereDate('created_at', today())->lockForUpdate()->count() + 1;
        return sprintf('%s-%s-%04d', $prefix, $date, $last);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Company::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id')->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by')->withTrashed();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class)->orderByDesc('created_at');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(TicketRating::class);
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class)->withTimestamps();
    }

    public function approval(): HasOne
    {
        return $this->hasOne(TicketApproval::class);
    }

        // app/Models/Ticket.php

    public function approvals()
    {
        return $this->hasMany(TicketApproval::class, 'ticket_id');
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(TicketEscalation::class)->orderByDesc('created_at');
    }

    public function getResolutionTimeAttribute()
    {
        if ($this->assigned_at && $this->resolved_at) {
            return $this->assigned_at->diffInMinutes($this->resolved_at);
        }
        return null;
    }

    public function getIsOverdueAttribute(): bool
    {
        if ($this->due_date && !in_array($this->status, ['resolved', 'closed'])) {
            return now()->greaterThan($this->due_date);
        }
        return false;
    }
    public function assignedTechnicians()
    {
        return $this->belongsToMany(User::class, 'ticket_technicians', 'ticket_id', 'user_id')->withTimestamps();
    }

    /**
     * Relasi ke Vendor / Third-Party
     */
    public function vendor()
    {
        return $this->belongsTo(\App\Models\Vendor::class, 'vendor_id');
    }
}