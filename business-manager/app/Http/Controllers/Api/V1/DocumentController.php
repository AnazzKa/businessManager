<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Document\UploadDocumentRequest;
use App\Http\Resources\Api\V1\DocumentResource;
use App\Models\Document;
use App\Services\Document\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends BaseController
{
    public function __construct(private DocumentService $documentService)
    {
    }

    public function upload(UploadDocumentRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), ['user_id' => $request->user()->id]);
        $document = $this->documentService->upload(
            $data,
            $request->file('file')
        );

        return $this->success(
            new DocumentResource($document),
            'Document uploaded successfully',
            201
        );
    }

    public function index(Request $request): JsonResponse
    {
        $documents = $this->documentService->list($request->only([
            'project_id', 'customer_id', 'employee_id', 'document_type', 'per_page',
        ]));

        return $this->paginatedResponse(
            $documents->through(fn ($d) => new DocumentResource($d)),
            'Documents retrieved'
        );
    }

    public function show(string $id): JsonResponse
    {
        $document = Document::findOrFail($id);

        return $this->success(
            new DocumentResource($document),
            'Document retrieved'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $document = Document::findOrFail($id);
        $this->documentService->delete($document);

        return $this->success(null, 'Document deleted successfully');
    }

    public function download(string $id)
    {
        $document = Document::findOrFail($id);

        return $this->documentService->download($document);
    }
}
