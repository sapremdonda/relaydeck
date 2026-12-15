<?php

namespace App\Enums;

enum ChecklistItemStatus: string
{
    case Pending = 'pending';
    case Uploaded = 'uploaded';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * A file is on record and has not been rejected.
     */
    public function hasAcceptableFile(): bool
    {
        return in_array($this, [self::Uploaded, self::Approved], true);
    }

    /**
     * Whether the client may upload (or replace) a file for an item in this status.
     */
    public function acceptsUpload(): bool
    {
        return $this !== self::Approved;
    }
}
