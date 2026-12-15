<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Concerns\ServesDocuments;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolvePortalClient;
use App\Models\Client;
use App\Models\Document;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalDocumentController extends Controller
{
    use ServesDocuments;

    public function show(Request $request, Document $document): StreamedResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get(ResolvePortalClient::ATTRIBUTE);

        abort_unless((int) $document->client_id === $client->id, 404);

        return $this->streamDocument($document, $request->boolean('preview'));
    }
}
