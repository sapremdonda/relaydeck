<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'workspace_id',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => WorkspaceRole::class,
        ];
    }

    /**
     * E-mail verification can be switched off (RELAYDECK_VERIFY_EMAILS=false),
     * which is handy for local development where mail goes to the log.
     */
    public function hasVerifiedEmail(): bool
    {
        return ! config('relaydeck.verify_emails') || $this->email_verified_at !== null;
    }

    public function sendEmailVerificationNotification(): void
    {
        if (config('relaydeck.verify_emails')) {
            parent::sendEmailVerificationNotification();
        }
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function isWorkspaceOwner(): bool
    {
        return $this->role === WorkspaceRole::Owner;
    }

    public function belongsToWorkspace(int $workspaceId): bool
    {
        return $this->workspace_id !== null && (int) $this->workspace_id === $workspaceId;
    }
}
