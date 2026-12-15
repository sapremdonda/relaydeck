<?php

namespace App\Http\Requests\Board;

use App\Enums\ClientStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('client');

        if (! $this->user()->can('update', $client)) {
            return false;
        }

        return ! $this->boolean('force_override') || $this->user()->can('forceTransition', $client);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::enum(ClientStage::class)],
            'position' => ['nullable', 'integer', 'min:0'],
            'force_override' => ['sometimes', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function stage(): ClientStage
    {
        return ClientStage::from($this->validated('stage'));
    }
}
