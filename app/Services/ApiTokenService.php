<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ApiTokenService
{
    public function createToken(User $user, string $name = 'api'): array
    {
        $plainTextToken = Str::random(64);

        $token = ApiToken::create([
            'user_id' => $user->id,
            'name' => $name,
            'token' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(30),
        ]);

        return [
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires_at,
        ];
    }

    public function revokeCurrentToken(?int $tokenId): void
    {
        if ($tokenId) {
            ApiToken::where('id', $tokenId)->delete();
        }
    }

    public function revokeAllTokens(User $user): void
    {
        ApiToken::where('user_id', $user->id)->delete();
    }
}
