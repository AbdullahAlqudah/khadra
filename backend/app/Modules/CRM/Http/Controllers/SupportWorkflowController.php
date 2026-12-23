<?php

namespace App\Modules\CRM\Http\Controllers;

use App\Modules\CRM\Services\SupportWorkflowService;
use Illuminate\Http\Request;

final class SupportWorkflowController
{
    public function __construct(private SupportWorkflowService $service) {}

    private function result($data)
    {
        return response()->json(['data' => $data]);
    }

    public function customerInbox(Request $request)
    {
        return $this->result($this->service->inbox((int) $request->user()->id, false, $request->all()));
    }

    public function staffInbox(Request $request)
    {
        return $this->result($this->service->inbox((int) $request->user()->id, true, $request->all()));
    }

    public function customerRead(Request $request, string $notification)
    {
        $this->service->markRead((int) $request->user()->id, false, $notification);
        return $this->result(['read' => true]);
    }

    public function staffRead(Request $request, string $notification)
    {
        $this->service->markRead((int) $request->user()->id, true, $notification);
        return $this->result(['read' => true]);
    }

    public function customerReadAll(Request $request)
    {
        return $this->result(['updated' => $this->service->markAllRead((int) $request->user()->id, false)]);
    }

    public function staffReadAll(Request $request)
    {
        return $this->result(['updated' => $this->service->markAllRead((int) $request->user()->id, true)]);
    }

    public function triage(Request $request, string $record)
    {
        return $this->result($this->service->triage($record, (int) $request->user()->id, $request->all()));
    }

    public function summary(Request $request)
    {
        return $this->result($this->service->summary((int) $request->user()->id));
    }
}
