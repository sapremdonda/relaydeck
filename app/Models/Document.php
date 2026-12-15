<?php

namespace App\Models;

use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid', 'checklist_item_id', 'client_id', 'disk', 'path', 'original_name',
        'mime_type', 'size', 'checksum', 'uploaded_by_type', 'uploaded_by_user_id', 'uploader_ip',
    ];

    protected $hidden = ['disk', 'path', 'uploader_ip', 'checksum'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Remove the stored file together with the row (e.g. when an item is deleted
        // through Eloquent). Database cascades bypass this, so callers that delete
        // whole clients purge files explicitly.
        static::deleted(function (Document $document) {
            Storage::disk($document->disk)->delete($document->path);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function canPreviewInline(): bool
    {
        return in_array($this->mime_type, config('relaydeck.uploads.inline_mime_types'), true);
    }

    /** @return BelongsTo<ChecklistItem, $this> */
    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class);
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
