<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Specialty;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SpecialtyController extends Controller
{
    public function index()
    {
        $specialties = Specialty::where('is_active', true)->orderBy('name')->get();
        return ApiResponse::success('Specialties loaded.', $specialties);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:specialties,name'],
            'description' => ['nullable', 'string'],
        ]);
        return ApiResponse::success('Specialty created.', Specialty::create($data), 201);
    }

    public function update(Request $request, Specialty $specialty)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150', 'unique:specialties,name,'.$specialty->id],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $specialty->update($data);
        return ApiResponse::success('Specialty updated.', $specialty->refresh());
    }

    public function destroy(Specialty $specialty)
    {
        if ($specialty->doctors()->exists()) {
            return ApiResponse::error('A specialty assigned to doctors cannot be deleted.', 409);
        }
        $specialty->delete();
        return ApiResponse::success('Specialty deleted.');
    }
}
