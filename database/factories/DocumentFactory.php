<?php

namespace Database\Factories;

use App\Models\ChecklistItem;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        $uuid = (string) Str::uuid();

        return [
            'uuid' => $uuid,
            'checklist_item_id' => ChecklistItem::factory(),
            'client_id' => fn (array $attributes) => ChecklistItem::find($attributes['checklist_item_id'])->client_id,
            'disk' => 'local',
            'path' => "testing/{$uuid}.pdf",
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 2_000_000),
            'checksum' => hash('sha256', $uuid),
            'uploaded_by_type' => 'client',
        ];
    }
}
