<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterPatientRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterPatientRequest $request)
    {
        $user = User::create([
            ...$request->validated(),
            'password' => Hash::make($request->password),
        ]);
        $user->assignRole('patient');

        return ApiResponse::success('Patient account created successfully.', new UserResource($user), 201);
    }

    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->validated());

        if (!$token) {
            return ApiResponse::error('The email or password is incorrect.', 401);
        }

        return ApiResponse::success('Login successful.', [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => new UserResource(auth('api')->user()),
        ]);
    }

    public function me()
    {
        return ApiResponse::success('Current user loaded.', new UserResource(auth('api')->user()));
    }

    public function logout()
    {
        auth('api')->logout();

        return ApiResponse::success('Logout successful.');
    }

    public function refresh()
    {
        return ApiResponse::success('Token refreshed.', [
            'access_token' => auth('api')->refresh(),
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }
}
