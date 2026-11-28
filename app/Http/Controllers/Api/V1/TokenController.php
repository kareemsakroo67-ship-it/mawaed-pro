<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    /**
     * Issue an API token. Abilities mirror the account role, so a client
     * token can never call admin endpoints even if it knows the URL.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:60'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']);
        }

        $abilities = match (true) {
            $user->isAdmin() => ['admin', 'appointments:read', 'appointments:write'],
            $user->isStaff() => ['appointments:read', 'appointments:write'],
            default => ['appointments:read', 'appointments:write'],
        };

        $token = $user->createToken($data['device_name'], $abilities);

        return response()->json(['token' => $token->plainTextToken, 'role' => $user->role->value], 201);
    }
}
