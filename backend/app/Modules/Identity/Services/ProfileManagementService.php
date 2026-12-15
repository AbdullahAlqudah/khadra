<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Shared\Services\Security\SecurityEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileManagementService
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $securityEvents
    ) {}

    public function updateProfile(
        Request $request,
        User $user,
        array $data
    ): User {
        return DB::transaction(function () use (
            $request,
            $user,
            $data
        ) {
            $user = $this->lockUser($request, $user);

            $user->forceFill([
                'name' => $data['name'],
            ])->save();

            $this->securityEvents->record(
                $request,
                'account.profile.updated',
                'info',
                'success',
                $user
            );

            return $user;

        }, 3);
    }

    public function getPreferences(User $user): array
    {
        $preferences = DB::table('user_preferences')
            ->where('user_id', $user->id)
            ->first();

        if (!$preferences) {
            return $this->defaultPreferences();
        }

        return [
            'language_id' => $preferences->language_id,

            'currency_id' => $preferences->currency_id,

            'timezone' => $preferences->timezone,

            'theme' => $preferences->theme,

            'email_notifications' =>
                (bool) $preferences->email_notifications,

            'sms_notifications' =>
                (bool) $preferences->sms_notifications,

            'push_notifications' =>
                (bool) $preferences->push_notifications,
        ];
    }

    public function updatePreferences(
        Request $request,
        User $user,
        array $data
    ): array {
        return DB::transaction(function () use (
            $request,
            $user,
            $data
        ) {
            $user = $this->lockUser($request, $user);

            $allowed = [
                'language_id',
                'currency_id',
                'timezone',
                'theme',
                'email_notifications',
                'sms_notifications',
                'push_notifications',
            ];

            $data = array_intersect_key(
                $data,
                array_flip($allowed)
            );

            if ($data === []) {
                throw ValidationException::withMessages([
                    'preferences' =>
                        'Provide at least one preference.',
                ]);
            }

            if (isset($data['language_id'])) {
                $this->ensureReferenceIsActive(
                    'languages',
                    $data['language_id'],
                    'language_id'
                );
            }

            if (isset($data['currency_id'])) {
                $this->ensureReferenceIsActive(
                    'currencies',
                    $data['currency_id'],
                    'currency_id'
                );
            }

            $existing = DB::table('user_preferences')
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                DB::table('user_preferences')
                    ->where('user_id', $user->id)
                    ->update(array_merge($data, [
                        'updated_at' => now(),
                    ]));
            } else {
                DB::table('user_preferences')->insert(
                    array_merge(
                        $this->defaultPreferences(),
                        $data,
                        [
                            'user_id' => $user->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    )
                );
            }

            return $this->getPreferences($user);

        }, 3);
    }

    private function defaultPreferences(): array
    {
        $languageId = DB::table('languages')
            ->where('code', 'ar')
            ->where('is_active', true)
            ->value('id');

        $currencyId = DB::table('currencies')
            ->where('code', 'JOD')
            ->where('is_active', true)
            ->value('id');

        if (!$languageId || !$currencyId) {
            throw new \RuntimeException(
                'Default language or currency is unavailable.'
            );
        }

        return [
            'language_id' => $languageId,
            'currency_id' => $currencyId,
            'timezone' => 'Asia/Amman',
            'theme' => 'system',
            'email_notifications' => true,
            'sms_notifications' => false,
            'push_notifications' => true,
        ];
    }

    private function ensureReferenceIsActive(
        string $table,
        int $id,
        string $field
    ): void {
        $reference = DB::table($table)
            ->where('id', $id)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (!$reference) {
            throw ValidationException::withMessages([
                $field => 'The selected value is unavailable.',
            ]);
        }
    }

    private function lockUser(
        Request $request,
        User $user
    ): User {
        $user = User::query()
            ->whereKey($user->id)
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless(
            $user->isActive()
            && $this->sessionSecurity->isValid(
                $request,
                $user
            ),
            403
        );

        return $user;
    }
}