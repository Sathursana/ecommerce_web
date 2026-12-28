<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(private ApiTokenService $tokens)
    {
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'mobile' => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'mobile' => $data['mobile'] ?? null,
            'utype' => User::TYPE_USER,
        ]);

        $token = $this->tokens->createToken($user, 'register');

        return $this->success([
            'user' => $this->userPayload($user),
            'access_token' => $token['token'],
            'token_type' => $token['token_type'],
            'expires_at' => $token['expires_at'],
        ], 'Registered successfully', 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $token = $this->tokens->createToken($user, 'login');

        return $this->success([
            'user' => $this->userPayload($user),
            'access_token' => $token['token'],
            'token_type' => $token['token_type'],
            'expires_at' => $token['expires_at'],
        ], 'Logged in successfully');
    }

    public function me()
    {
        return $this->success($this->userPayload(Auth::user()));
    }

    public function logout(Request $request)
    {
        $this->tokens->revokeCurrentToken($request->attributes->get('api_token_id'));

        return $this->success(null, 'Logged out successfully');
    }

    public function logoutAll()
    {
        $this->tokens->revokeAllTokens(Auth::user());

        return $this->success(null, 'All tokens revoked');
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'utype' => $user->utype,
            'is_admin' => $user->isAdmin(),
        ];
    }
}
