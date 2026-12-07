<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'diagnosis' => ['nullable', 'string', 'max:10000'],
            'prescription' => ['nullable', 'string', 'max:10000'],
            'procedures' => ['nullable', 'string', 'max:10000'],
            'doctor_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
