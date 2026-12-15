<?php

namespace App\Http\Controllers\Board;

use App\Http\Controllers\Concerns\ServesDocuments;
use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    use ServesDocuments;

    public function show(Request $request, Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->streamDocument($document, $request->boolean('preview'));
    }
}
