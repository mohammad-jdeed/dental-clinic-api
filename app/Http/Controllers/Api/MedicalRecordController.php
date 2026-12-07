<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\Appointment;
use App\Services\MedicalRecordService;
use App\Support\ApiResponse;

class MedicalRecordController extends Controller
{
    public function __construct(private MedicalRecordService $medicalRecordService)
    {
    }

    public function show(Appointment $appointment)
    {
        $this->authorize('view', $appointment);
        abort_unless(auth()->user()->hasAnyRole(['general_manager', 'doctor', 'patient']), 403);

        if (auth()->user()->hasRole('patient') && $appointment->status->value !== 'completed') {
            return ApiResponse::error('Medical details are available after the appointment is completed.', 403);
        }

        $record = $appointment->medicalRecord;
        if (!$record) {
            return ApiResponse::success('No medical record has been added yet.', null);
        }

        return ApiResponse::success('Medical record loaded.', new MedicalRecordResource($record));
    }

    public function storeOrUpdate(StoreMedicalRecordRequest $request, Appointment $appointment)
    {
        $this->authorize('updateMedicalRecord', $appointment);
        $record = $this->medicalRecordService->save($appointment, $request->user(), $request->validated());

        return ApiResponse::success('Medical record saved.', new MedicalRecordResource($record));
    }
}
