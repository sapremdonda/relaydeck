<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Str;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'owner_id', 'trial_ends_at'];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Workspace $workspace) {
            $workspace->slug ??= static::uniqueSlug($workspace->name);
            $workspace->trial_ends_at ??= now()->addDays(config('relaydeck.billing.trial_days'));
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $slug = $base;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    /**
     * Client e-mails come from the app's mail address but show the agency's
     * name, so clients recognise who is writing to them.
     */
    public function senderAddress(): Address
    {
        return new Address(config('mail.from.address'), $this->name);
    }

    /**
     * Replies from clients go to the workspace owner rather than a no-reply inbox.
     *
     * @return list<Address>
     */
    public function replyToAddresses(): array
    {
        $owner = $this->owner;

        return $owner ? [new Address($owner->email, $owner->name)] : [];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<User, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Client, $this> */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    // ---------------------------------------------------------------------
    // Billing
    // ---------------------------------------------------------------------

    public function onTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    public function trialDaysLeft(): int
    {
        return $this->onTrial() ? (int) ceil(now()->diffInHours($this->trial_ends_at) / 24) : 0;
    }

    /**
     * The newest subscription that has not been abandoned at checkout.
     */
    public function currentSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where('status', '!=', 'created')
            ->latest('id')
            ->first();
    }

    /**
     * Whether the team may use the board: billing is off, the trial is
     * running, or a subscription covers today.
     */
    public function hasAccess(): bool
    {
        if (! config('relaydeck.billing.enabled')) {
            return true;
        }

        return $this->onTrial() || (bool) $this->currentSubscription()?->grantsAccess();
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<WorkspaceInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(WorkspaceInvitation::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
