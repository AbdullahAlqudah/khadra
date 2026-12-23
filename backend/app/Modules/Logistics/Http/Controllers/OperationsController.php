<?php

namespace App\Modules\Logistics\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Modules\Logistics\Services\LogisticsService;
use App\Modules\Equipment\Services\EquipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private LogisticsService $logistics,
        private EquipmentService $equipment
    ) {}

    private function result($data)
    {
        return response()->json(['data' => $data]);
    }

    public function currencies()
    {
        return $this->result(
            DB::table('currencies')->where('is_active', true)
                ->get(['id', 'code', 'decimal_places'])
        );
    }

    public function plans()
    {
        return $this->result($this->subscriptions->plans(true));
    }

    public function catalog()
    {
        return $this->result($this->equipment->index(true));
    }

    public function mySubscriptions(Request $request)
    {
        return $this->result(
            $this->subscriptions->subscriptions($request->user()->id)
        );
    }

    public function subscribe(Request $request)
    {
        return $this->result(
            $this->subscriptions->requestPlan(
                $request->user()->id, $request->validate([
                    'plan' => ['required', 'ulid'], 'request_key' => ['required', 'uuid'],
                    'plan_revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
                ])
            )
        );
    }

    public function cancelSubscription(Request $request, string $record)
    {
        $this->subscriptions->cancel($request->user()->id, $record);

        return $this->result(['cancelled' => true]);
    }

    public function myRentals(Request $request)
    {
        return $this->result(
            $this->equipment->rentals($request->user()->id)
        );
    }

    public function rent(Request $request)
    {
        return $this->result(
            $this->equipment->rent($request->user()->id, $request->all())
        );
    }

    public function index(string $resource)
    {
        return $this->result(match ($resource) {
            'plans' => $this->subscriptions->plans(),
            'subscriptions' => $this->subscriptions->subscriptions(),
            'equipment' => $this->equipment->index(),
            'maintenance' => $this->equipment->maintenance(),
            'rentals' => $this->equipment->rentals(),
            'vehicles', 'drivers', 'deliveries' => $this->logistics->index($resource),
            default => abort(404),
        });
    }

    public function store(Request $request, string $resource)
    {
        $actor = (int) $request->user()->id;

        return $this->result(match ($resource) {
            'plans' => $this->subscriptions->createPlan($request->all(), $actor),
            'equipment' => $this->equipment->create($request->all()),
            'maintenance' => $this->equipment->scheduleMaintenance($actor, $request->all()),
            'vehicles', 'drivers', 'deliveries' => $this->logistics->create(
                $resource, $request->all(), $actor
            ),
            default => abort(404),
        });
    }

    public function transition(Request $request, string $resource, string $record)
    {
        $data = $request->validate([
            'status' => 'required|string|max:30',
            'expected_status' => 'nullable|string|max:30',
        ]);

        return $this->result(match ($resource) {
            'subscriptions' => $data['status'] === 'active'
                ? $this->subscriptions->activateFree($record, $request->user()->id)
                : abort(422),
            'rentals' => $this->equipment->rentalTransition($record, $data['status'], $data['expected_status'] ?? null),
            'maintenance' => $this->equipment->maintenanceTransition($record, $data['status'], $data['expected_status'] ?? null),
            'deliveries' => $this->logistics->transition(
                $record, $request->user()->id, $request->all()
            ),
            default => abort(404),
        });
    }

    public function feature(Request $request, string $record)
    {
        $this->subscriptions->setFeature($record, $request->all(), (int) $request->user()->id);

        return $this->result(['saved' => true]);
    }
}