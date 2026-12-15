<?php

namespace App\Modules\Services\Services;

use App\Models\User;
use App\Modules\Services\Models\AgriculturalService;
use App\Modules\Services\Models\AgriculturalServiceRequest;
use App\Modules\Services\Models\AgriculturalServiceAppointment;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AgriculturalAppointmentManager
{
    public function __construct(
        private readonly AppointmentBookingPolicy $policy,
        private readonly ExpertAssignmentEligibility $experts,
        private readonly ExpertProviderMembership $memberships,
        private readonly ServiceProviderEligibility $providers,
        private readonly AppointmentConflictService $conflicts
    ) {}

    private function request(
        string $publicId,
        bool $lock = false
    ): AgriculturalServiceRequest {
        return AgriculturalServiceRequest::query()
            ->where('public_id', $publicId)
            ->when(
                $lock,
                fn ($query) => $query->lockForUpdate()
            )
            ->firstOrFail();
    }

    private function appointment(
        string $publicId,
        bool $lock = false
    ): AgriculturalServiceAppointment {
        return AgriculturalServiceAppointment::query()
            ->where('public_id', $publicId)
            ->when(
                $lock,
                fn ($query) => $query->lockForUpdate()
            )
            ->firstOrFail();
    }

    private function provider(
        AgriculturalServiceRequest $request
    ): AgriculturalService {
        return AgriculturalService::query()
            ->whereKey($request->agricultural_service_id)
            ->firstOrFail();
    }

    private function lockParticipants(
        int $customerId,
        int $expertId
    ): void {
        $ids = array_unique([$customerId, $expertId]);

        sort($ids);

        foreach ($ids as $id) {
            User::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();
        }
    }

    private function window(array $data): AppointmentWindow
    {
        try {
            $window = new AppointmentWindow(
                new DateTimeImmutable($data['starts_at']),
                new DateTimeImmutable($data['ends_at'])
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'ends_at' => $exception->getMessage(),
            ]);
        } catch (\Exception) {
            throw ValidationException::withMessages([
                'starts_at' => 'Invalid appointment timestamps.',
            ]);
        }

        if (!$window->isFuture(now()->toDateTimeImmutable())) {
            throw ValidationException::withMessages([
                'starts_at' => 'Appointment must start in the future.',
            ]);
        }

        return $window;
    }

    private function ensureCustomerAvailable(
        int $customerId,
        AppointmentWindow $window,
        ?int $excluded = null
    ): void {
        $this->conflicts->ensureParticipantAvailable(
            $customerId,
            $window,
            $excluded
        );
    }

    private function expertPublicId(int $userId): string
    {
        $publicId = DB::table('expert_profiles')
            ->where('user_id', $userId)
            ->value('public_id');

        abort_unless($publicId, 404);

        return (string) $publicId;
    }

    private function ensureAdministrator(User $actor): void
    {
        abort_unless(
            $actor->hasRole('super_admin')
            && $actor->isActive()
            && $actor->email_verified_at !== null,
            403
        );
    }

    private function serialize(
        AgriculturalServiceAppointment $appointment
    ): array {
        $request = $appointment->serviceRequest;

        return [
            'public_id' => $appointment->public_id,
            'request_public_id' => $request->public_id,
            'expert_public_id' => DB::table('expert_profiles')
                ->where('user_id', $appointment->expert_user_id)
                ->value('public_id'),
            'consultation_mode' => $appointment->consultation_mode,
            'status' => $appointment->status,
            'request_status' => $appointment->serviceRequest->status,
            'responses' => app(
                AppointmentConsentService::class
            )->decisions($appointment),
            'starts_at' => $appointment->starts_at?->toISOString(),
            'ends_at' => $appointment->ends_at?->toISOString(),
            'responded_at' => $appointment->responded_at?->toISOString(),
            'cancelled_at' => $appointment->cancelled_at?->toISOString(),
            'completed_at' => $appointment->completed_at?->toISOString(),
        ];
    }

    public function propose(
        User $actor,
        string $requestId,
        array $input
    ): array {
        $this->ensureAdministrator($actor);

        $data = Validator::make($input, [
            'expert_public_id' => ['required', 'ulid'],
            'consultation_mode' => ['required', 'in:online,field'],
            'starts_at' => [
                'required',
                'string',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'ends_at' => [
                'required',
                'string',
                'date_format:Y-m-d\TH:i:sP',
            ],
        ])->validate();

        $window = $this->window($data);

        return DB::transaction(function () use (
            $actor,
            $requestId,
            $data,
            $window
        ) {
            $request = $this->request($requestId, true);

            abort_unless(
                $this->policy->canPropose($request->status),
                409
            );

            $provider = $this->provider($request);

            $this->providers->ensureEligible(
                (int) $provider->organization_id
            );

            $expert = $this->experts->resolve(
                $data['expert_public_id'],
                $data['consultation_mode'],
                (int) $request->user_id
            );

            $this->lockParticipants(
                (int) $request->user_id,
                (int) $expert->id
            );

            $expert = $this->experts->resolve(
                $data['expert_public_id'],
                $data['consultation_mode'],
                (int) $request->user_id
            );

            $this->memberships->ensureActiveMembership(
                (int) $provider->organization_id,
                (int) $expert->id
            );

            if (!$window->isFuture(now()->toDateTimeImmutable())) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Appointment must start in the future.',
                ]);
            }

            app(AppointmentRequestSynchronization::class)
                ->expireForRequest($request);

            $acceptedQuote = \App\Modules\Services\Models\AgriculturalServiceQuote::query()
                ->where('agricultural_service_request_id', $request->id)
                ->where('status', 'accepted')
                ->lockForUpdate()
                ->first(['id']);

            abort_unless(
                $acceptedQuote,
                409,
                'An accepted quotation is required.'
            );

            $active = AgriculturalServiceAppointment::query()
                ->where(
                    'agricultural_service_request_id',
                    $request->id
                )
                ->whereIn(
                    'status',
                    AppointmentLifecycle::BLOCKING_STATES
                )
                ->lockForUpdate()
                ->first();

            abort_if($active, 409, 'An active appointment already exists.');

            $this->conflicts->ensureAvailable(
                (int) $expert->id,
                $window
            );

            $this->ensureCustomerAvailable(
                (int) $request->user_id,
                $window
            );

            $appointment = AgriculturalServiceAppointment::create([
                'agricultural_service_request_id' => $request->id,
                'expert_user_id' => $expert->id,
                'created_by_user_id' => $actor->id,
                'consultation_mode' => $data['consultation_mode'],
                'starts_at' => $window->startsAt->format('Y-m-d H:i:s'),
                'ends_at' => $window->endsAt->format('Y-m-d H:i:s'),
                'status' => 'proposed',
            ]);

            return $this->serialize($appointment->refresh());

        }, 3);
    }

    public function respond(
        User $actor,
        string $publicId,
        string $decision
    ): array {
        abort_unless(
            in_array($decision, ['confirmed', 'declined'], true),
            422
        );

        return DB::transaction(function () use (
            $actor,
            $publicId,
            $decision
        ) {
            $initial = $this->appointment($publicId);

            $consentPolicy = app(
                AppointmentConsentPolicy::class
            );

            $consent = app(
                AppointmentConsentService::class
            );

            $request = AgriculturalServiceRequest::query()
                ->whereKey($initial->agricultural_service_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            $role = $consentPolicy->actorRole(
                (int) $actor->id,
                (int) $request->user_id,
                (int) $initial->expert_user_id
            );

            abort_unless($role !== null, 404);

            $this->lockParticipants(
                (int) $request->user_id,
                (int) $initial->expert_user_id
            );

            $appointment = $this->appointment($publicId, true);

            abort_unless(
                $this->policy->canRespond(
                    $request->status,
                    $appointment->status
                ),
                409
            );

            abort_unless(
                $appointment->starts_at->getTimestamp()
                    > now()->getTimestamp(),
                409,
                'Appointment proposal has expired.'
            );

            $decision = $consent->record(
                $appointment,
                (int) $actor->id,
                $role,
                $decision
            );

            if ($decision === 'proposed') {
                return $this->serialize(
                    $appointment->refresh()
                );
            }

            if ($decision === 'confirmed') {

                $provider = $this->provider($request);

                $this->providers->ensureEligible(
                    (int) $provider->organization_id
                );

                $this->experts->resolve(
                    $this->expertPublicId((int) $appointment->expert_user_id),
                    $appointment->consultation_mode,
                    (int) $request->user_id
                );

                $this->memberships->ensureActiveMembership(
                    (int) $provider->organization_id,
                    (int) $appointment->expert_user_id
                );

                $window = new AppointmentWindow(
                    $appointment->starts_at,
                    $appointment->ends_at
                );

                abort_unless(
                    $window->isFuture(now()->toDateTimeImmutable()),
                    409,
                    'The appointment start time has passed.'
                );

                $this->conflicts->ensureAvailable(
                    (int) $appointment->expert_user_id,
                    $window,
                    (int) $appointment->id
                );

                $this->ensureCustomerAvailable(
                    (int) $request->user_id,
                    $window,
                    (int) $appointment->id
                );

                $request->update([
                    'status' => 'scheduled',
                    'scheduled_date' => $appointment->starts_at
                        ->setTimezone(config('app.workforce_timezone', 'UTC'))
                        ->toDateString(),
                ]);
            }

            $appointment->update([
                'status' => $decision,
                'responded_at' => now(),
            ]);

            return $this->serialize($appointment->refresh());

        }, 3);
    }

    public function cancel(
        User $actor,
        string $publicId,
        bool $administrator = false
    ): array {
        if ($administrator) {
            $this->ensureAdministrator($actor);
        }

        return DB::transaction(function () use (
            $actor,
            $publicId,
            $administrator
        ) {
            $initial = $this->appointment($publicId);

            $request = AgriculturalServiceRequest::query()
                ->whereKey($initial->agricultural_service_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->policy->canRead(
                    (int) $actor->id,
                    (int) $request->user_id,
                    (int) $initial->expert_user_id,
                    $administrator
                ),
                404
            );

            $this->lockParticipants(
                (int) $request->user_id,
                (int) $initial->expert_user_id
            );

            $appointment = $this->appointment($publicId, true);

            if ($appointment->status === 'cancelled') {
                return $this->serialize($appointment);
            }

            abort_unless(
                $this->policy->canCancel(
                    $request->status,
                    $appointment->status
                ),
                409
            );

            if ($appointment->status === 'confirmed') {
                $request->update([
                    'status' => 'accepted',
                    'scheduled_date' => null,
                ]);
            }

            $appointment->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            return $this->serialize($appointment->refresh());

        }, 3);
    }

    public function forRequest(
        User $actor,
        string $requestId,
        bool $administrator = false
    ): array {
        if ($administrator) {
            $this->ensureAdministrator($actor);
        }

        $request = $this->request($requestId);

        abort_unless(
            $administrator
            || (int) $request->user_id === (int) $actor->id,
            404
        );

        $page = AgriculturalServiceAppointment::query()
            ->where(
                'agricultural_service_request_id',
                $request->id
            )
            ->with('serviceRequest')
            ->latest('id')
            ->paginate(20);

        $page->through(
            fn ($appointment) => $this->serialize($appointment)
        );

        return $page->toArray();
    }

    public function forExpert(User $actor): array
    {
        $page = AgriculturalServiceAppointment::query()
            ->where('expert_user_id', $actor->id)
            ->with('serviceRequest')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20);

        $page->through(
            fn ($appointment) => $this->serialize($appointment)
        );

        return $page->toArray();
    }
}