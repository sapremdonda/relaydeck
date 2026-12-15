<?php

namespace Database\Factories;

use App\Enums\ChecklistItemStatus;
use App\Models\ChecklistItem;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistItem>
 */
class ChecklistItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'is_required' => true,
            'position' => 0,
        ];
    }

    public function optional(): static
    {
        return $this->state(fn () => ['is_required' => false]);
    }

    public function status(ChecklistItemStatus $status): static
    {
        return $this->afterMaking(fn ($item) => $item->status = $status);
    }
}
