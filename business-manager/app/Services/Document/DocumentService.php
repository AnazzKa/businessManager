<?php

namespace App\Services\Document;

use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    public function upload(array $data, UploadedFile $file): Document
    {
        $userId = $data['user_id'] ?? request()->user()->id;
        $year = now()->year;
        $month = now()->format('m');

        $path = $file->store("documents/{$userId}/{$year}/{$month}", 'local');

        return Document::create([
            'user_id' => $userId,
            'project_id' => $data['project_id'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'employee_id' => $data['employee_id'] ?? null,
            'document_type' => $data['document_type'] ?? null,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'local_reference' => $data['local_reference'] ?? null,
            'upload_status' => 'completed',
        ]);
    }

    public function list(array $filters)
    {
        $query = Document::query();

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if (!empty($filters['document_type'])) {
            $query->where('document_type', $filters['document_type']);
        }

        return $query->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 20);
    }

    public function show(Document $document): Document
    {
        return $document;
    }

    public function delete(Document $document): void
    {
        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();
    }

    public function download(Document $document): StreamedResponse
    {
        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File not found');
        }

        return Storage::disk('local')->download(
            $document->file_path,
            $document->file_name
        );
    }
}
