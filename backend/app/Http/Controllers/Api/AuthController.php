<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $key = 'peoplehub-login:' . mb_strtolower($credentials['username']) . ':' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Too many failed sign-in attempts. Try again in 15 minutes.',
                'retry_after' => RateLimiter::availableIn($key),
            ], 429);
        }

        $user = User::where('Username', $credentials['username'])
            ->whereNull('DeletedAt')
            ->first();

        if ($user && $user->LockoutUntil && now()->lt($user->LockoutUntil)) {
            return response()->json([
                'message' => 'This account is locked for 15 minutes after repeated failed sign-in attempts.',
                'retry_after' => now()->diffInSeconds($user->LockoutUntil),
            ], 429);
        }

        if ($user && $user->LockoutUntil && now()->gte($user->LockoutUntil)) {
            $user->FailedLoginAttempts = 0;
            $user->LockoutUntil = null;
        }

        if (!$user || !$user->IsActive || !Hash::check($credentials['password'], $user->PasswordHash)) {
            RateLimiter::hit($key, 900);
            if ($user) {
                $user->FailedLoginAttempts = (int) $user->FailedLoginAttempts + 1;
                if ($user->FailedLoginAttempts >= 5) {
                    $user->LockoutUntil = now()->addMinutes(15);
                    $user->save();
                    return response()->json([
                        'message' => 'This account is locked for 15 minutes after 5 failed sign-in attempts.',
                        'retry_after' => 900,
                    ], 429);
                }
                $user->save();
            }

            return response()->json(['message' => 'The username or password is incorrect.'], 401);
        }

        $user->FailedLoginAttempts = 0;
        $user->LockoutUntil = null;
        $user->LastLogin = now();
        $user->save();
        RateLimiter::clear($key);

        $token = $user->createToken('peoplehub-web')->plainTextToken;
        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) $user->MustChangePassword,
            'user' => $this->publicUser($user),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->publicUser($request->user()->load('employee.department'))]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Signed out.']);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->PasswordHash)) {
            return response()->json(['message' => 'Current password is incorrect.', 'errors' => ['current_password' => ['Current password is incorrect.']]], 422);
        }

        $user->PasswordHash = Hash::make($data['password']);
        $user->MustChangePassword = false;
        $user->save();
        $currentTokenId = $user->currentAccessToken()?->getKey();
        $user->tokens()->where('id', '<>', $currentTokenId ?? 0)->delete();

        return response()->json(['message' => 'Password changed.', 'user' => $this->publicUser($user)]);
    }

    private function publicUser(User $user): array
    {
        return [
            'UserID' => $user->UserID,
            'EmpID' => $user->EmpID,
            'Username' => $user->Username,
            'Email' => $user->Email,
            'AvatarUrl' => $user->AvatarUrl,
            'Role' => $user->Role,
            'MustChangePassword' => (bool) $user->MustChangePassword,
            'employee' => $user->employee ? [
                'EmpID' => $user->employee->EmpID,
                'FullName' => $user->employee->FullName,
                'Email' => $user->employee->Email,
                'JobTitle' => $user->employee->JobTitle,
                'DeptName' => $user->employee->department?->DeptName,
            ] : null,
        ];
    }
}
