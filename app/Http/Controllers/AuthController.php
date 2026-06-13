<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use App\Models\User;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller
{

   public function register(Request $request)
{
    $credentials = $request->validate([
        'name' => ['required'],
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', 'min:8'],
        'role' => ['required', 'in:employer,candidate,admin']
    ]);

    $user = User::create([
        'name' => $credentials['name'],
        'email' => $credentials['email'],
        'password' => Hash::make($credentials['password']),
        'role' => $credentials['role']
    ]);

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'message' => 'Register successful',
        'token' => $token,
        'user' => $user
    ]);
}



    public function login(LoginRequest $request)
{
    $credentials = $request->validated();

    if (!Auth::attempt([
        'email' => $credentials['email'],
        'password' => $credentials['password']
    ])) {
        return response()->json([
            'message' => 'Invalid credentials'
        ], 401);
    }

    $user = Auth::user();

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'message' => 'Login successful',
        'token' => $token,
        'user' => $user
    ]);
}


   public function logout()
{
    auth()->user()->tokens()->delete();

    return response()->json([
        'message' => 'Logged out successfully'
    ]);
}

}
