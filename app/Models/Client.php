<?php

namespace App\Models;

use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property ClientStage $stage
 * @property Carbon $stage_changed_at
 * @property Carbon|null $portal_token_expires_at
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = [
        'workspace_id', 'created_by', 'name', 'company_name', 'email', 'phone', 'notes',
    ];

    protected $hidden = ['portal_token', 'portal_token_hash'];

    protected function casts(): array
    {
        return [
            'stage' => ClientStage::class,
            'position' => 'integer',
            'stage_changed_at' => 'datetime',
            'portal_token' => 'encrypted',
            'portal_token_expires_at' => 'datetime',
            'portal_last_viewed_at' => 'datetime',
            'last_reminder_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Client $client) {
            $client->stage ??= ClientStage::Invited;
            $client->stage_changed_at ??= now();

            if (! $client->portal_token_hash) {
                $client->fillPortalToken();
            }
        });
    }

    // ---------------------------------------------------------------------
    // Magic-link portal tokens
    // ---------------------------------------------------------------------

    public static function generatePortalToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hashPortalToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Assign a fresh token (does not save). Returns the plain token.
     */
    public function fillPortalToken(): string
    {
        $token = static::generatePortalToken();

        $this->portal_token = $token;
        $this->portal_token_hash = static::hashPortalToken($token);
        $this->portal_token_expires_at = now()->addDays(config('relaydeck.portal.token_ttl_days'));

        return $token;
    }

    /**
     * Push the expiry forward, e.g. when the invitation is re-sent.
     */
    public function extendPortalToken(): void
    {
        $this->portal_token_expires_at = now()->addDays(config('relaydeck.portal.token_ttl_days'));
    }

    public static function findByPortalToken(string $token): ?self
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        return static::query()->where('portal_token_hash', static::hashPortalToken($token))->first();
    }

    public function portalTokenIsExpired(): bool
    {
        return $this->portal_token_expires_at !== null && $this->portal_token_expires_at->isPast();
    }

    public function portalUrl(): string
    {
        return route('portal.show', ['token' => $this->portal_token]);
    }

    // ---------------------------------------------------------------------
    // Checklist helpers
    // ---------------------------------------------------------------------

    /**
     * Required items that still need an acceptable (non-rejected) file.
     *
     * @return Collection<int, ChecklistItem>
     */
    public function missingRequiredItems()
    {
        return $this->checklistItems()
            ->where('is_required', true)
            ->whereNotIn('status', [ChecklistItemStatus::Uploaded->value, ChecklistItemStatus::Approved->value])
            ->orderBy('position')
            ->get();
    }

    /**
     * Required items that have not yet been approved by the team.
     *
     * @return Collection<int, ChecklistItem>
     */
    public function unapprovedRequiredItems()
    {
        return $this->checklistItems()
            ->where('is_required', true)
            ->where('status', '!=', ChecklistItemStatus::Approved->value)
            ->orderBy('position')
            ->get();
    }

    public function hasAllRequiredUploads(): bool
    {
        return $this->missingRequiredItems()->isEmpty();
    }

    /**
     * Eager-load the counters the board cards display.
     *
     * @param  Builder<Client>  $query
     */
    public function scopeWithChecklistSummary(Builder $query): void
    {
        $query->withCount([
            'checklistItems as items_total',
            'checklistItems as required_total' => fn (Builder $q) => $q->where('is_required', true),
            'checklistItems as required_ready' => fn (Builder $q) => $q->where('is_required', true)
                ->whereIn('status', [ChecklistItemStatus::Uploaded->value, ChecklistItemStatus::Approved->value]),
            'checklistItems as required_approved' => fn (Builder $q) => $q->where('is_required', true)
                ->where('status', ChecklistItemStatus::Approved->value),
            'checklistItems as rejected_total' => fn (Builder $q) => $q->where('status', ChecklistItemStatus::Rejected->value),
        ]);
    }

    /**
     * Clients sitting in docs_pending long enough to deserve a reminder.
     *
     * @param  Builder<Client>  $query
     */
    public function scopeDueForReminder(Builder $query, ?Carbon $now = null): void
    {
        $now ??= now();
        $cutoff = $now->copy()->subHours(config('relaydeck.reminders.stale_after_hours'));

        $query->where('stage', ClientStage::DocsPending->value)
            ->where('stage_changed_at', '<=', $cutoff)
            ->where(fn (Builder $q) => $q
                ->whereNull('last_reminder_sent_at')
                ->orWhere('last_reminder_sent_at', '<=', $cutoff));
    }

    // ---------------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------------

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ChecklistItem, $this> */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position');
    }

    /** @return HasMany<Document, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
    }
}
