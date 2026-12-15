<?php

namespace Database\Seeders;

use App\Enums\ChecklistItemStatus;
use App\Enums\ClientStage;
use App\Enums\WorkspaceRole;
use App\Models\ChecklistItem;
use App\Models\Client;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a demo agency with one card per stage.
     * Sign in as owner@relaydeck.test / password.
     */
    public function run(): void
    {
        $workspace = Workspace::create(['name' => 'Northwind Advisory']);

        $owner = User::create([
            'workspace_id' => $workspace->id,
            'role' => WorkspaceRole::Owner,
            'name' => 'Olivia Owner',
            'email' => 'owner@relaydeck.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $workspace->update(['owner_id' => $owner->id]);

        User::create([
            'workspace_id' => $workspace->id,
            'role' => WorkspaceRole::Member,
            'name' => 'Max Member',
            'email' => 'member@relaydeck.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $scenarios = [
            [ClientStage::Invited, 'Ada Lovelace', 'Analytical Engines Ltd', 2, []],
            [ClientStage::DocsPending, 'Grace Hopper', 'Compiler Co.', 50, [ChecklistItemStatus::Uploaded]],
            [ClientStage::DocsPending, 'Alan Turing', null, 6, [ChecklistItemStatus::Uploaded, ChecklistItemStatus::Rejected]],
            [ClientStage::UnderReview, 'Katherine Johnson', 'Orbital Maths LLC', 20, [ChecklistItemStatus::Uploaded, ChecklistItemStatus::Approved, ChecklistItemStatus::Uploaded]],
            [ClientStage::Approved, 'Margaret Hamilton', 'Apollo Software', 72, [ChecklistItemStatus::Approved, ChecklistItemStatus::Approved, ChecklistItemStatus::Approved]],
            [ClientStage::Live, 'Tim Berners-Lee', 'WWW Partners', 240, [ChecklistItemStatus::Approved, ChecklistItemStatus::Approved, ChecklistItemStatus::Approved]],
        ];

        $positions = [];

        foreach ($scenarios as [$stage, $name, $company, $hoursAgo, $statuses]) {
            $client = new Client([
                'workspace_id' => $workspace->id,
                'created_by' => $owner->id,
                'name' => $name,
                'company_name' => $company,
                'email' => str($name)->slug('.').'@example.com',
            ]);
            $client->stage = $stage;
            $client->stage_changed_at = now()->subHours($hoursAgo);
            $client->position = $positions[$stage->value] = ($positions[$stage->value] ?? -1) + 1;
            $client->save();

            foreach (config('relaydeck.default_checklist') as $index => $item) {
                $checklistItem = $client->checklistItems()->create([...$item, 'position' => $index]);
                $status = $statuses[$index] ?? ChecklistItemStatus::Pending;

                if ($status !== ChecklistItemStatus::Pending) {
                    $this->attachSampleDocument($client, $checklistItem);

                    $checklistItem->forceFill([
                        'status' => $status,
                        'rejection_note' => $status === ChecklistItemStatus::Rejected ? 'The scan is cropped; please upload all pages.' : null,
                        'reviewed_by' => in_array($status, [ChecklistItemStatus::Approved, ChecklistItemStatus::Rejected], true) ? $owner->id : null,
                        'reviewed_at' => in_array($status, [ChecklistItemStatus::Approved, ChecklistItemStatus::Rejected], true) ? now() : null,
                    ])->save();
                }
            }
        }
    }

    /**
     * Store a tiny placeholder PDF so seeded items can be previewed and downloaded.
     */
    private function attachSampleDocument(Client $client, ChecklistItem $item): void
    {
        $disk = config('relaydeck.uploads.disk');
        $uuid = (string) Str::uuid();
        $path = sprintf('workspaces/%d/clients/%d/%s.pdf', $client->workspace_id, $client->id, $uuid);
        $contents = $this->samplePdf($item->title);

        Storage::disk($disk)->put($path, $contents);

        $item->documents()->create([
            'uuid' => $uuid,
            'client_id' => $client->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::slug($item->title).'.pdf',
            'mime_type' => 'application/pdf',
            'size' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'uploaded_by_type' => 'client',
        ]);
    }

    private function samplePdf(string $title): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], "RelayDeck sample: {$title}");
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
