<?php

namespace Database\Factories;

use App\Enums\ClientStage;
use App\Models\Client;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'company_name' => fake()->optional(0.8)->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
        ];
    }

    public function inStage(ClientStage $stage, ?\DateTimeInterface $since = null): static
    {
        return $this->afterMaking(function (Client $client) use ($stage, $since) {
            $client->stage = $stage;
            $client->stage_changed_at = $since ?? now();
        });
    }

    public function withChecklist(int $required = 2, int $optional = 1): static
    {
        return $this->afterCreating(function (Client $client) use ($required, $optional) {
            $position = 0;

            for ($i = 0; $i < $required; $i++) {
                $client->checklistItems()->create([
                    'title' => fake()->unique()->words(3, true),
                    'description' => fake()->sentence(),
                    'is_required' => true,
                    'position' => $position++,
                ]);
            }

            for ($i = 0; $i < $optional; $i++) {
                $client->checklistItems()->create([
                    'title' => fake()->unique()->words(3, true),
                    'is_required' => false,
                    'position' => $position++,
                ]);
            }
        });
    }
}
