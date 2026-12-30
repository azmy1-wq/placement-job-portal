<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, AccountService $accounts): JsonResponse
    {
        $user = $accounts->register(
            $request->safe()->only(['name', 'email', 'password']),
            $request->enum('role', UserRole::class),
        );

        return $this->withToken($user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        // Checks the password without starting a session.
        if (! Auth::guard('web')->validate($request->validated())) {
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        /** @var User $user */
        $user = Auth::guard('web')->getLastAttempted();
        abort_unless($user->isActive(), 403, 'This account is suspended.');

        return $this->withToken($user, 200);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    private function withToken(User $user, int $status): JsonResponse
    {
        return UserResource::make($user)
            ->additional(['meta' => ['token' => $user->createToken('api')->plainTextToken, 'token_type' => 'Bearer']])
            ->response()
            ->setStatusCode($status);
    }
}
