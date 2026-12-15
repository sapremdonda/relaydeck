<?php

namespace App\Enums;

/**
 * The five fixed onboarding stages, in board order.
 *
 * The transition map is the single source of truth for the state machine and
 * is shared with the frontend so the board can reject impossible drops
 * instantly. The server always re-validates.
 */
enum ClientStage: string
{
    case Invited = 'invited';
    case DocsPending = 'docs_pending';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Invited',
            self::DocsPending => 'Docs Pending',
            self::UnderReview => 'Under Review',
            self::Approved => 'Approved',
            self::Live => 'Live',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Invited => 'Portal link sent; waiting for the client to open it.',
            self::DocsPending => 'Client is collecting and uploading documents.',
            self::UnderReview => 'All required files are in; the team is reviewing.',
            self::Approved => 'Every required document has been verified.',
            self::Live => 'Handed off to active service delivery.',
        };
    }

    /**
     * Stages a card may move to directly from this stage.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Invited => [self::DocsPending],
            self::DocsPending => [self::Invited, self::UnderReview],
            self::UnderReview => [self::DocsPending, self::Approved],
            self::Approved => [self::UnderReview, self::Live],
            self::Live => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Whether entering this stage requires the checklist guard to pass.
     */
    public function isGuarded(): bool
    {
        return in_array($this, [self::UnderReview, self::Approved], true);
    }

    /**
     * Whether the client may still upload or replace files in this stage.
     */
    public function acceptsUploads(): bool
    {
        return in_array($this, [self::Invited, self::DocsPending, self::UnderReview], true);
    }

    /**
     * Whether the team may still edit or review the checklist in this stage.
     */
    public function checklistIsOpen(): bool
    {
        return $this->acceptsUploads();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $stage) => $stage->value, self::cases());
    }

    /**
     * Serialisable metadata for the Kanban board.
     *
     * @return list<array{value: string, label: string, description: string, transitions: list<string>, guarded: bool}>
     */
    public static function toBoardArray(): array
    {
        return array_map(fn (self $stage) => [
            'value' => $stage->value,
            'label' => $stage->label(),
            'description' => $stage->description(),
            'transitions' => array_map(fn (self $s) => $s->value, $stage->allowedTransitions()),
            'guarded' => $stage->isGuarded(),
        ], self::cases());
    }
}
