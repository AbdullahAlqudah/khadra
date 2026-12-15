<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Customers\Models\Customer;
use App\Shared\Services\Legal\RegistrationConsentService;
use App\Shared\Services\Security\SecurityEventService;
use App\Shared\Services\Transactions\DocumentSequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerRegistrationService
{
    public function __construct(
        private readonly DocumentSequenceService $sequences,
        private readonly SecurityEventService $securityEvents,
        private readonly RegistrationConsentService $consents
    ) {}

    public function register(
        Request $request,
        array $data
    ): User {
        $setting = DB::table('system_settings')
            ->where('key', 'registration.customer_enabled')
            ->value('value');

        if (
            $setting === null
            || json_decode($setting, true) !== true
        ) {
            throw ValidationException::withMessages([
                'registration' =>
                'Customer registration is currently unavailable.',
            ]);
        }

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages([
                'password' =>
                'The password must not exceed 72 bytes.',
            ]);
        }

        return DB::transaction(function () use (
            $request,
            $data
        ): User {
            $user = new User();

            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make(
                    $data['password']
                ),
                'status' => 'pending',
            ])->save();

            $this->consents->record(
                $request,
                $user,
                $data['consents'] ?? []
            );

            $user->assignRole('customer');

            $customer = new Customer();

            $customer->forceFill([
                'public_id' => (string) Str::ulid(),

                'customer_number' =>
                $this->sequences->next('customer'),

                'customer_type' => 'individual',

                'user_id' => $user->getKey(),

                'organization_id' => null,

                'status' => 'active',
            ])->save();

            $this->securityEvents->record(
                $request,
                'auth.customer.registered',
                'info',
                'success',
                $user
            );

            return $user;
        }, 3);
    }
}
