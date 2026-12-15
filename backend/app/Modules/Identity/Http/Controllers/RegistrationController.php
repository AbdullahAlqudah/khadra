<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\RegisterCustomerRequest;
use App\Modules\Identity\Http\Requests\RegisterPartnerRequest;
use App\Modules\Identity\Services\CustomerRegistrationService;
use App\Modules\Identity\Services\PartnerRegistrationService;
use App\Modules\Identity\Services\AccountLifecycleService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class RegistrationController
{
    public function __construct(
        private readonly CustomerRegistrationService $customers,
        private readonly PartnerRegistrationService $partners,
        private readonly AccountLifecycleService $accounts
    ) {}

    public function customer(
        RegisterCustomerRequest $request
    ): JsonResponse {
        $user = $this->customers->register(
            $request,
            $request->validated()
        );

        $this->accounts->sendVerificationEmail($user);

        return ApiResponse::success(
            [
                'user' => [
                    'public_id' => $user->public_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => $user->status,
                ],

                'email_verification_required' => true,
            ],

            'Customer account created successfully.',

            201
        );
    }

    public function partner(
        RegisterPartnerRequest $request
    ): JsonResponse {
        $partner = $this->partners->register(
            $request,
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            [
                'partner' => [
                    'public_id' => $partner->public_id,
                    'partner_number' => $partner->partner_number,
                    'partner_type' => $partner->partner_type,
                    'status' => $partner->status,

                    'verification_status' =>
                        $partner->verification_status,
                ],

                'activities' =>
                    $request->validated('activities'),

                'verification_required' => true,
            ],

            'Partner registration submitted successfully.',

            201
        );
    }
}