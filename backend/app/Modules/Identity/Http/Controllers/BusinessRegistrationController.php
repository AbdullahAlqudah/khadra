<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\RegisterCustomerRequest;
use App\Modules\Identity\Services\BusinessRegistrationService;
use App\Modules\Identity\Services\AccountLifecycleService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class BusinessRegistrationController
{
    public function __invoke(
        RegisterCustomerRequest $request,
        BusinessRegistrationService $businesses,
        AccountLifecycleService $accounts
    ): JsonResponse {
        $user = $businesses->register(
            $request,
            $request->validated()
        );

        $accounts->sendVerificationEmail($user);

        return ApiResponse::success([
            'user' => [
                'public_id' => $user->public_id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
            ],
            'email_verification_required' => true,
        ], 'Business account created successfully.', 201);
    }
}