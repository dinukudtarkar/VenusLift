<?php

namespace App\Services;

use App\DTOs\LoginData;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLoginSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function register(array $data, Request $request): array
    {
        $role = Role::query()->where('slug', 'citizen')->firstOrFail();

        return DB::transaction(function () use ($data, $request, $role): array {
            $user = User::query()->create([
                'role_id' => $role->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return $this->issueToken($user, $data['device_name'] ?? 'api-client', $request);
        });
    }

    public function login(LoginData $data, Request $request): ?array
    {
        $user = User::query()->where('email', $data->email)->first();

        if (! $user || ! Hash::check($data->password, $user->password)) {
            return null;
        }

        return DB::transaction(fn (): array => $this->issueToken($user, $data->deviceName, $request));
    }

    public function logout(User $user, Request $request): void
    {
        $token = $user->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return;
        }

        DB::transaction(function () use ($user, $token): void {
            $loggedOutAt = now();

            $user->loginSessions()
                ->where('personal_access_token_id', $token->getKey())
                ->whereNull('logged_out_at')
                ->update(['logged_out_at' => $loggedOutAt]);

            $user->forceFill(['last_logout_at' => $loggedOutAt])->save();
            $token->delete();
        });
    }

    private function issueToken(User $user, string $deviceName, Request $request): array
    {
        $expiresAt = now()->addMinutes((int) config('sanctum.expiration', 10080));
        $newToken = $user->createToken($deviceName, ['*'], $expiresAt);
        $loggedInAt = now();

        $user->forceFill(['last_login_at' => $loggedInAt])->save();
        $user->loginSessions()->create([
            'personal_access_token_id' => $newToken->accessToken->getKey(),
            'device_name' => $deviceName,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            'logged_in_at' => $loggedInAt,
        ]);

        return [
            'access_token' => $newToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toISOString(),
            'user' => $user->load('role'),
        ];
    }
}
