<?php

namespace App\Modules\Services\Services;

use App\Modules\Services\Models\AgriculturalService;
use App\Modules\Services\Models\AgriculturalServiceRequest;
use App\Modules\Services\Models\AgriculturalServiceQuote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AgriculturalServiceManager
{
    public function __construct(
        private readonly ServiceProviderEligibility $providers,
        private readonly AgriculturalServiceWorkflow $workflow,
        private readonly ServiceQuotationRules $quotationRules
    ) {}

    public function catalog(bool $admin = false)
    {
        $query = AgriculturalService::query();

        if (!$admin) {
            $query->where('is_active', true);

            $this->providers->scope($query);
        }

        return $query
            ->latest('id')
            ->paginate(20);
    }

    public function saveService(array $input, ?string $id = null)
    {
        $data = Validator::make($input, [
            'organization_id' => [
                'required', 'integer', 'exists:organizations,id',
            ],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:10000'],
            'description_en' => ['nullable', 'string', 'max:10000'],
            'service_type' => [
                'required',
                'in:consultation,landscaping,irrigation,maintenance,soil_testing,plant_care,other',
            ],
            'is_active' => ['required', 'boolean'],
        ])->validate();

        return DB::transaction(function () use ($data, $id) {
            if ($data['is_active']) {
                $this->providers->ensureEligible(
                    (int) $data['organization_id']
                );
            }

            if ($id === null) {
                return AgriculturalService::create($data);
            }

            $service = AgriculturalService::query()
                ->where('public_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $service->organization_id ===
                (int) $data['organization_id'],
                422,
                'Service organization cannot be changed.'
            );

            $service->update($data);

            return $service->refresh();
        });
    }

    public function requests(?int $userId = null)
    {
        return AgriculturalServiceRequest::query()
            ->when(
                $userId !== null,
                fn ($q) => $q->where('user_id', $userId)
            )
            ->latest('id')
            ->paginate(20);
    }

    public function createRequest(
        int $userId,
        string $serviceId,
        array $input
    ) {
        $data = Validator::make($input, [
            'description' => ['required', 'string', 'max:5000'],
            'country_code' => [
                'required', 'regex:/^[A-Z]{2}$/',
            ],
            'region' => ['required', 'string', 'max:150'],
            'preferred_date' => [
                'nullable', 'date_format:Y-m-d',
                'after_or_equal:today',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $userId, $serviceId, $data
        ) {
            $service = AgriculturalService::query()
                ->where('public_id', $serviceId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            $this->providers->ensureEligible(
                (int) $service->organization_id
            );

            return AgriculturalServiceRequest::create([
                ...$data,
                'agricultural_service_id' => $service->id,
                'user_id' => $userId,
                'status' => 'requested',
            ]);
        });
    }

    private function request(
        string $id,
        ?int $userId = null,
        bool $lock = false
    ): AgriculturalServiceRequest {
        return AgriculturalServiceRequest::query()
            ->where('public_id', $id)
            ->when(
                $userId !== null,
                fn ($q) => $q->where('user_id', $userId)
            )
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->firstOrFail();
    }

    public function details(string $id, ?int $userId = null): array
    {
        $request = $this->request($id, $userId);

        return [
            'request' => $request,
            'execution' => app(ServiceExecutionService::class)->details(
                (int) $request->id,
                $userId === null
            ),
            'service' => AgriculturalService::findOrFail(
                $request->agricultural_service_id
            ),
            'quotes' => AgriculturalServiceQuote::query()
                ->where('agricultural_service_request_id', $request->id)
                ->latest('id')
                ->get(),
        ];
    }

    public function quote(
        int $actor,
        string $id,
        array $input
    ) {
        $data = Validator::make($input, [
            'amount' => [
                'required', 'numeric',
                'min:0.001', 'max:999999999999',
                'decimal:0,3',
            ],
            'currency_code' => [
                'required', 'regex:/^[A-Z]{3}$/',
            ],
            'scope' => ['required', 'string', 'max:10000'],
            'valid_until' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:today',
            ],
        ])->validate();

        return DB::transaction(function () use ($actor, $id, $data) {
            $request = $this->request($id, null, true);

            abort_unless(
                $this->workflow->canQuote($request->status),
                409
            );

            $service = AgriculturalService::query()
                ->whereKey($request->agricultural_service_id)
                ->firstOrFail();

            $this->providers->ensureEligible(
                (int) $service->organization_id
            );

            $this->quotationRules->validate(
                (string) $data['amount'],
                $data['currency_code']
            );

            AgriculturalServiceQuote::query()
                ->where('agricultural_service_request_id', $request->id)
                ->where('status', 'offered')
                ->update(['status' => 'superseded']);

            $quote = AgriculturalServiceQuote::create([
                ...$data,
                'agricultural_service_request_id' => $request->id,
                'created_by' => $actor,
                'status' => 'offered',
            ]);

            $request->update(['status' => 'quoted']);

            return $quote;
        }, 3);
    }

    public function accept(
        int $userId,
        string $id,
        string $quoteId
    ) {
        return DB::transaction(function () use (
            $userId, $id, $quoteId
        ) {
            $request = $this->request($id, $userId, true);

            $quote = AgriculturalServiceQuote::query()
                ->where('agricultural_service_request_id', $request->id)
                ->where('public_id', $quoteId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($quote->status === 'accepted') {
                return $quote;
            }

            abort_unless(
                $this->workflow->canAccept(
                    $request->status,
                    $quote->status
                ),
                409
            );

            $service = AgriculturalService::query()
                ->whereKey($request->agricultural_service_id)
                ->firstOrFail();

            $this->providers->ensureEligible(
                (int) $service->organization_id
            );

            $this->quotationRules->validate(
                (string) $quote->amount,
                $quote->currency_code
            );

            if ($quote->valid_until < now()->toDateString()) {
                throw ValidationException::withMessages([
                    'quote' => 'The quotation has expired.',
                ]);
            }

            $quote->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            $request->update(['status' => 'accepted']);

            return $quote;
        }, 3);
    }

    public function cancel(int $userId, string $id)
    {
        return DB::transaction(function () use ($userId, $id) {
            $request = $this->request($id, $userId, true);

            if ($request->status === 'cancelled') {
                return $request;
            }

            abort_unless(
                $this->workflow->canCancel($request->status),
                409
            );

            AgriculturalServiceQuote::query()
                ->where('agricultural_service_request_id', $request->id)
                ->where('status', 'offered')
                ->update(['status' => 'cancelled']);

            app(AppointmentRequestSynchronization::class)
                ->cancelForRequest($request);

            $request->update(['status' => 'cancelled']);

            return $request;
        });
    }

    public function transition(string $id, array $input)
    {
        $data = Validator::make($input, [
            'action' => ['required', 'in:schedule,start,complete'],
            'scheduled_date' => [
                'required_if:action,schedule',
                'nullable', 'date_format:Y-m-d',
                'after_or_equal:today',
            ],
        ])->validate();

        return DB::transaction(function () use ($id, $data) {
            $request = $this->request($id, null, true);

            $action = $data['action'];

            abort_unless(
                $this->workflow->canTransition(
                    $request->status,
                    $action
                ),
                409
            );

            if (in_array($action, ['schedule', 'start'], true)) {
                $service = AgriculturalService::query()
                    ->whereKey($request->agricultural_service_id)
                    ->firstOrFail();

                $this->providers->ensureEligible(
                    (int) $service->organization_id
                );
            }

            if (
                $action === 'start'
                && !$this->workflow->canStartOn(
                    $request->scheduled_date,
                    now()->toDateString()
                )
            ) {
                throw ValidationException::withMessages([
                    'scheduled_date' =>
                        'The service cannot start before its scheduled date.',
                ]);
            }

            $appointment = \App\Modules\Services\Models\AgriculturalServiceAppointment::query()
                ->where('agricultural_service_request_id', $request->id)
                ->whereIn('status', ['proposed', 'confirmed'])
                ->lockForUpdate()
                ->first();

            $hasAppointmentHistory = app(
                AppointmentRequestSynchronization::class
            )->hasAppointmentHistory($request);

            if ($hasAppointmentHistory && $action === 'schedule') {
                abort(
                    409,
                    'Scheduling requires expert appointment confirmation.'
                );
            }

            if (
                $hasAppointmentHistory
                && in_array($action, ['start', 'complete'], true)
            ) {
                abort_unless(
                    $appointment
                    && $appointment->status === 'confirmed',
                    409,
                    'A confirmed appointment is required.'
                );
            }

            if ($appointment && $action === 'start') {
                abort_unless(
                    $appointment->status === 'confirmed'
                    && $appointment->starts_at->lessThanOrEqualTo(now()),
                    409,
                    'The confirmed appointment has not started.'
                );

                $provider = AgriculturalService::query()
                    ->whereKey($request->agricultural_service_id)
                    ->firstOrFail();

                $expertPublicId = DB::table('expert_profiles')
                    ->where('user_id', $appointment->expert_user_id)
                    ->value('public_id');

                abort_unless($expertPublicId, 409);

                app(ExpertAssignmentEligibility::class)->resolve(
                    $expertPublicId,
                    $appointment->consultation_mode,
                    (int) $request->user_id
                );

                app(ExpertProviderMembership::class)
                    ->ensureActiveMembership(
                        (int) $provider->organization_id,
                        (int) $appointment->expert_user_id
                    );
            }

            if ($action === 'complete') {
                app(ServiceExecutionService::class)
                    ->assertCanComplete((int) $request->id);
            }

            if ($appointment && $action === 'complete') {
                abort_unless(
                    $appointment->status === 'confirmed',
                    409
                );

                $appointment->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
            }

            $changes = match ($action) {
                'schedule' => [
                    'status' => 'scheduled',
                    'scheduled_date' => $data['scheduled_date'],
                ],
                'start' => [
                    'status' => 'in_progress',
                    'started_at' => now(),
                ],
                'complete' => [
                    'status' => 'completed',
                    'completed_at' => now(),
                ],
            };

            $request->update($changes);

            return $request->refresh();
        }, 3);
    }
}