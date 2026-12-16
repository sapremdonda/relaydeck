<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property SubscriptionStatus $status
 * @property Carbon|null $current_period_end
 */
class Subscription extends Model
{
    protected $fillable = [
        'workspace_id', 'razorpay_subscription_id', 'razorpay_plan_id', 'status',
        'current_period_start', 'current_period_end', 'charge_at', 'cancel_at_period_end', 'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'charge_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Whether this subscription currently entitles the workspace to use RelayDeck.
     * A cancelled subscription keeps access until the end of the paid period.
     * `halted` (every retry of a failed charge exhausted) ends access; Razorpay
     * has already spent days in `pending` retrying before it gets there.
     */
    public function grantsAccess(): bool
    {
        if ($this->status->grantsAccess()) {
            return true;
        }

        return $this->status === SubscriptionStatus::Cancelled
            && $this->current_period_end?->isFuture();
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
