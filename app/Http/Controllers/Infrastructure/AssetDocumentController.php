<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\AssetDocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\StoreAssetDocumentRequest;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Services\AssetDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetDocumentController extends Controller
{
    public function __construct(
        private readonly AssetDocumentService $documentService,
    ) {}

    public function store(StoreAssetDocumentRequest $request, Asset $asset): RedirectResponse
    {
        $this->authorize('manageDocuments', $asset);

        $this->documentService->store(
            actor: $request->user(),
            asset: $asset,
            file: $request->file('file'),
            documentType: AssetDocumentType::from($request->string('document_type')->toString()),
            title: $request->string('title')->toString(),
            isPublic: $request->boolean('is_public', false),
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', 'Document uploaded to private asset vault.');
    }

    public function download(Asset $asset, AssetDocument $document): StreamedResponse
    {
        $this->authorize('viewDocument', [$asset, $document]);

        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }
}
