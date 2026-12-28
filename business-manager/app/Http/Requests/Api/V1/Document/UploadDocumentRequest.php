<?php

namespace App\Http\Requests\Api\V1\Document;

use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx'],
            'project_id' => ['sometimes', 'nullable', 'uuid'],
            'customer_id' => ['sometimes', 'nullable', 'uuid'],
            'employee_id' => ['sometimes', 'nullable', 'uuid'],
            'document_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'local_reference' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
