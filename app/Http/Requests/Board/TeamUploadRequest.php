<?php

namespace App\Http\Requests\Board;

use App\Http\Requests\Portal\UploadDocumentRequest;

/**
 * A team member uploading a file on the client's behalf (e.g. received by
 * e-mail). Same file rules as the portal, but requires board access.
 */
class TeamUploadRequest extends UploadDocumentRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('client'));
    }
}
