<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait ServesDocuments
{
    /**
     * Stream a stored document. Only allow-listed types (PDF and raster
     * images) are ever rendered inline; everything else is a download.
     */
    protected function streamDocument(Document $document, bool $preview): StreamedResponse
    {
        $disk = Storage::disk($document->disk);

        abort_unless($disk->exists($document->path), 404);

        $inline = $preview && $document->canPreviewInline();

        $headers = [
            'Content-Type' => $inline ? $document->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        // Lock image previews down completely. (A CSP sandbox would also stop
        // Chromium's built-in PDF viewer, so PDFs rely on nosniff + allow-list.)
        if ($inline && str_starts_with($document->mime_type, 'image/')) {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return $disk->response(
            $document->path,
            $document->original_name,
            $headers,
            $inline ? 'inline' : 'attachment',
        );
    }
}
