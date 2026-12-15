<?php

namespace App\Services;

use App\Enums\ActivityEvent;
use App\Enums\ActorType;
use App\Enums\ChecklistItemStatus;
use App\Events\DocumentUploaded;
use App\Exceptions\ChecklistLockedException;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores a file against a checklist item and lets the state machine react.
 *
 * The file is written to the private disk first, then the database work
 * happens in one transaction; if anything in the transaction fails the
 * stored file is removed again so no orphans are left behind.
 */
class DocumentUploadService
{
    public function __construct(
        private readonly ClientOnboardingStateService $state,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @throws ChecklistLockedException
     */
    public function upload(
        ChecklistItem $item,
        UploadedFile $file,
        ActorType $actorType,
        ?User $user = null,
        ?string $ip = null,
    ): Document {
        $client = $item->client;
        $this->assertUploadable($client, $item);

        $disk = config('relaydeck.uploads.disk');
        $uuid = (string) Str::uuid();
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $directory = sprintf('workspaces/%d/clients/%d', $client->workspace_id, $client->id);
        $checksum = hash_file('sha256', $file->getRealPath());

        $path = $file->storeAs($directory, "{$uuid}.{$extension}", ['disk' => $disk]);

        if ($path === false) {
            throw new \RuntimeException('The uploaded file could not be stored.');
        }

        try {
            return DB::transaction(function () use ($item, $client, $file, $actorType, $user, $ip, $disk, $path, $uuid, $checksum) {
                /** @var ChecklistItem $locked */
                $locked = ChecklistItem::query()->lockForUpdate()->findOrFail($item->getKey());

                // Re-check under the lock: the item may have been approved
                // between the request starting and now.
                $this->assertUploadable($client, $locked);

                $previousStatus = $locked->status;
                $replacing = $locked->documents()->exists();

                $document = $locked->documents()->create([
                    'uuid' => $uuid,
                    'client_id' => $client->id,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => Str::limit($this->safeFilename($file), 250, ''),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                    'checksum' => $checksum,
                    'uploaded_by_type' => $actorType->value,
                    'uploaded_by_user_id' => $user?->id,
                    'uploader_ip' => $ip,
                ]);

                $locked->forceFill([
                    'status' => ChecklistItemStatus::Uploaded,
                    'rejection_note' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ])->save();

                $who = $actorType === ActorType::Client ? $client->name : ($user?->name ?? 'A team member');

                $this->activity->log(
                    $client,
                    ActivityEvent::DocumentUploaded,
                    sprintf(
                        '%s %s "%s" for "%s" (%s).',
                        $who,
                        $replacing ? 're-uploaded' : 'uploaded',
                        $document->original_name,
                        $locked->title,
                        Number::fileSize($document->size),
                    ),
                    user: $user,
                    actorType: $actorType,
                    item: $locked,
                    properties: [
                        'document' => $document->uuid,
                        'original_name' => $document->original_name,
                        'size' => $document->size,
                        'replaced' => $replacing,
                        'previous_status' => $previousStatus->value,
                    ],
                );

                event(new DocumentUploaded($document, $actorType, $replacing));

                $this->state->reconcileChecklist($client, $actorType, $user);

                return $document;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }
    }

    private function assertUploadable(Client $client, ChecklistItem $item): void
    {
        if (! $client->stage->acceptsUploads()) {
            throw new ChecklistLockedException('This onboarding has been completed, so documents can no longer be changed.');
        }

        if (! $item->status->acceptsUpload()) {
            throw new ChecklistLockedException(sprintf('"%s" has already been approved and cannot be replaced.', $item->title));
        }
    }

    private function safeFilename(UploadedFile $file): string
    {
        $name = str_replace(['/', '\\', "\0"], '-', $file->getClientOriginalName());
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';

        return trim($name) !== '' ? trim($name) : 'document.'.$file->extension();
    }
}
