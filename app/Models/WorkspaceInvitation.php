<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $expires_at
 */
class WorkspaceInvitation extends Model
{
    public const TTL_DAYS = 7;

    protected $fillable = ['workspace_id', 'email', 'role', 'invited_by'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'role' => WorkspaceRole::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Give the invitation a fresh token and expiry (does not save).
     * Returns the plain token, which only ever leaves the server in the e-mail.
     */
    public function refreshToken(): string
    {
        $token = bin2hex(random_bytes(32));

        $this->token_hash = hash('sha256', $token);
        $this->expires_at = now()->addDays(self::TTL_DAYS);

        return $token;
    }

    public static function findByToken(string $token): ?self
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        return static::query()->with('workspace')->where('token_hash', hash('sha256', $token))->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
