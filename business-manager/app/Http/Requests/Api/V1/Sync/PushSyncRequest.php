<?php

namespace App\Http\Requests\Api\V1\Sync;

use Illuminate\Foundation\Http\FormRequest;

class PushSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_uuid' => ['required', 'string', 'max:255'],
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.table' => ['required', 'string'],
            'changes.*.record_id' => ['required', 'uuid'],
            'changes.*.operation' => ['required', 'string', 'in:create,update,delete'],
            'changes.*.version' => ['required', 'integer', 'min:1'],
            'changes.*.client_updated_at' => ['required', 'date'],
            'changes.*.data' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
