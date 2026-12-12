<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Http\Requests\StoreUserRequest;
use App\Http\Traits\Helper;
use App\Jobs\EmailUserWelcomeEmail;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    use Helper;

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreUserRequest  $request
     * @return  \Illuminate\Http\JsonResponse
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $user = User::create([
                'role_id' => 2,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            EmailUserWelcomeEmail::dispatch($user);

            return $this->onSuccess([], 'User registered successfully');
        } catch (\Throwable $e) {
            Log::error('Error registering user', ['error' => $e->getMessage()]);

            return $this->onError(500, 'Failed to register user');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return  \Illuminate\Http\JsonResponse
     */
    public function show(Request $request): JsonResponse
    {
        try {
            return (new UserResource($request->user()))->response()->setStatusCode(200);
        } catch (\Throwable $e) {
            Log::error('Error retrieving user', ['error' => $e->getMessage()]);

            return $this->onError(500, 'Failed to retrieve user');
        }
    }
}
