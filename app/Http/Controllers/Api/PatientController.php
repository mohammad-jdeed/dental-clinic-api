<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['general_manager', 'receptionist']), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
        ]);

        $patient = User::create([
            ...$data,
            'email' => $data['email'] ?? ($data['phone'].'@walk-in.local'),
            'password' => Hash::make(Str::random(32)),
            'is_active' => true,
        ]);
        $patient->assignRole('patient');

        return ApiResponse::success('Patient created by clinic staff.', new UserResource($patient), 201);
    }

    public function unrestrict(User $user)
    {
        abort_unless($user->hasRole('patient'), 422, 'The selected user is not a patient.');

        $user->update([
            'is_restricted' => false,
            'restricted_until' => null,
        ]);

        return ApiResponse::success('Patient restriction released.', new UserResource($user));
    }
}
