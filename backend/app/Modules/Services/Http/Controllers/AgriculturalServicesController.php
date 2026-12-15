<?php

namespace App\Modules\Services\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Services\Services\AgriculturalServiceManager;
use Illuminate\Http\Request;

class AgriculturalServicesController extends Controller
{
    public function __construct(
        private AgriculturalServiceManager $service
    ) {}

    private function result($data, int $status = 200)
    {
        return response()->json(['data' => $data], $status);
    }

    public function catalog()
    {
        return $this->result($this->service->catalog());
    }

    public function adminCatalog()
    {
        return $this->result($this->service->catalog(true));
    }

    public function store(Request $request)
    {
        return $this->result(
            $this->service->saveService($request->all()), 201
        );
    }

    public function update(Request $request, string $service)
    {
        return $this->result(
            $this->service->saveService($request->all(), $service)
        );
    }

    public function myRequests(Request $request)
    {
        return $this->result(
            $this->service->requests($request->user()->id)
        );
    }

    public function allRequests()
    {
        return $this->result($this->service->requests());
    }

    public function requestService(Request $request, string $service)
    {
        return $this->result(
            $this->service->createRequest(
                $request->user()->id,
                $service,
                $request->all()
            ), 201
        );
    }

    public function myDetails(Request $request, string $record)
    {
        return $this->result(
            $this->service->details($record, $request->user()->id)
        );
    }

    public function adminDetails(string $record)
    {
        return $this->result($this->service->details($record));
    }

    public function quote(Request $request, string $record)
    {
        return $this->result(
            $this->service->quote(
                $request->user()->id,
                $record,
                $request->all()
            ), 201
        );
    }

    public function accept(
        Request $request,
        string $record,
        string $quote
    ) {
        return $this->result(
            $this->service->accept(
                $request->user()->id, $record, $quote
            )
        );
    }

    public function cancel(Request $request, string $record)
    {
        return $this->result(
            $this->service->cancel($request->user()->id, $record)
        );
    }

    public function transition(Request $request, string $record)
    {
        return $this->result(
            $this->service->transition($record, $request->all())
        );
    }
}