<?php

namespace App\Http\Requests\Board;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Client::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'checklist' => ['required', 'array', 'min:1', 'max:50'],
            'checklist.*.title' => ['required', 'string', 'max:160'],
            'checklist.*.description' => ['nullable', 'string', 'max:1000'],
            'checklist.*.is_required' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'checklist.*.title' => 'document title',
        ];
    }
}
