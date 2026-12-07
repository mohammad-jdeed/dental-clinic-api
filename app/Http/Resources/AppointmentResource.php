<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'status' => $this->status?->value,
            'doctor' => [
                'id' => $this->doctor?->id,
                'name' => $this->doctor?->user?->name,
            ],
            'specialty' => [
                'id' => $this->specialty?->id,
                'name' => $this->specialty?->name,
            ],
        ];

        if ($request->user()?->hasAnyRole(['general_manager', 'receptionist', 'doctor'])) {
            $data['patient'] = [
                'id' => $this->patient?->id,
                'name' => $this->patient?->name,
                'phone' => $this->patient?->phone,
            ];
        }

        if ($this->relationLoaded('medicalRecord') && $this->medicalRecord) {
            $data['medical_record'] = new MedicalRecordResource($this->medicalRecord);
        }

        return $data;
    }
}
