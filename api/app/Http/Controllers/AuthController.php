<?php

namespace App\Http\Controllers;

use App\Enums\SightingStatus;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Insect;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        return $this->respondWithToken(User::create($request->validated()), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $guard = Auth::guard('web');

        // validate() checks the password without starting a session, and takes
        // equally long for an unknown email.
        if (! $guard->validate($request->validated())) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $this->respondWithToken($guard->getLastAttempted());
    }

    /** Ends the login on this device only. */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            ...(new UserResource($user))->resolve($request),
            'found_count' => $user->sightings()
                ->where('status', SightingStatus::Identified)
                ->distinct()
                ->count('insect_id'),
            'total_count' => Insect::count(),
        ]]);
    }

    /** The app stores the token and sends it with every request. */
    private function respondWithToken(User $user, int $status = 200): JsonResponse
    {
        return (new UserResource($user))
            ->additional(['token' => $user->createToken('android')->plainTextToken])
            ->response()
            ->setStatusCode($status);
    }
}
