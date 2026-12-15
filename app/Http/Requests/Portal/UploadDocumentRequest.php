<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Access is granted by the magic-link token (ResolvePortalClient).
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                File::types(config('relaydeck.uploads.allowed_extensions'))
                    ->max(config('relaydeck.uploads.max_kilobytes')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'Files can be at most '.round(config('relaydeck.uploads.max_kilobytes') / 1024).' MB.',
        ];
    }
}
