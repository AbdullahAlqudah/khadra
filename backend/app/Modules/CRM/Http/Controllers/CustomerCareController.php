<?php

namespace App\Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CRM\Services\CustomerCareService;
use App\Modules\CRM\Services\SupportWorkflowService;
use App\Modules\Quality\Services\QualityService;
use App\Modules\Quality\Services\WarrantyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerCareController extends Controller
{
    private const TABLES = [
        'inspections' => 'quality_inspections',
        'corrective-actions' => 'quality_corrective_actions',
        'warranties' => 'product_warranties',
        'claims' => 'warranty_claims',
        'interactions' => 'crm_interactions',
        'tickets' => 'support_tickets',
        'feedback' => 'customer_feedback',
    ];

    public function __construct(
        private QualityService $quality,
        private WarrantyService $warranty,
        private CustomerCareService $care
    ) {}

    private function result($data)
    {
        return response()->json(['data' => $data]);
    }

    public function index(Request $request, string $resource)
    {
        abort_unless(isset(self::TABLES[$resource]), 404);
        if ($resource === 'tickets') {
            return $this->result(app(SupportWorkflowService::class)->tickets((int) $request->user()->id, true, $request->all()));
        }

        return $this->result(
            DB::table(self::TABLES[$resource])->orderByDesc('id')->paginate(25)
        );
    }

    public function store(Request $request, string $resource)
    {
        $actor = (int) $request->user()->id;

        return $this->result(match ($resource) {
            'inspections' => $this->quality->createInspection($request->all()),
            'corrective-actions' => $this->quality->createAction($request->all()),
            'warranties' => $this->warranty->issue($actor, $request->all()),
            'interactions' => $this->care->interaction($actor, $request->all()),
            default => abort(404),
        });
    }

    public function transition(Request $request, string $resource, string $record)
    {
        $actor = (int) $request->user()->id;

        return $this->result(match ($resource) {
            'inspections', 'corrective-actions' =>
                $this->quality->transition($resource, $record, $actor, $request->all()),
            'claims' =>
                $this->warranty->decide($record, $actor, $request->all()),
            'tickets', 'interactions', 'feedback' =>
                $this->care->transition($resource, $record, $actor, $request->all()),
            default => abort(404),
        });
    }

    public function mine(Request $request, string $resource)
    {
        $user = (int) $request->user()->id;

        if ($resource === 'warranties') {
            return $this->result($this->warranty->mine($user));
        }

        abort_unless(in_array($resource, ['tickets', 'claims', 'feedback'], true), 404);
        if ($resource === 'tickets') {
            return $this->result(app(SupportWorkflowService::class)->tickets($user, false, $request->all()));
        }

        return $this->result(
            DB::table(self::TABLES[$resource])
                ->where('user_id', $user)
                ->orderByDesc('id')->paginate(25)
        );
    }

    public function submit(Request $request, string $resource)
    {
        $user = (int) $request->user()->id;

        if ($resource === 'tickets') {
            $ticket = $this->care->createTicket($user, $request->all());
            unset($ticket->assigned_to, $ticket->request_key);
            return $this->result($ticket);
        }
        return $this->result(match ($resource) {
            'claims' => $this->warranty->claim($user, $request->all()),
            'feedback' => $this->care->feedback($user, $request->all()),
            default => abort(404),
        });
    }

    public function adminTicket(string $record)
    {
        return $this->result($this->care->ticket($record));
    }

    public function myTicket(Request $request, string $record)
    {
        return $this->result(
            $this->care->ticket($record, $request->user()->id)
        );
    }

    public function adminReply(Request $request, string $record)
    {
        $this->care->reply(
            $record, $request->user()->id, $request->all(), true
        );

        return $this->result(['saved' => true]);
    }

    public function myReply(Request $request, string $record)
    {
        $this->care->reply(
            $record, $request->user()->id, $request->all()
        );

        return $this->result(['saved' => true]);
    }
}