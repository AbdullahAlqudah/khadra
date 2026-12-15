<?php

namespace App\Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Services\PlatformManagementService;
use App\Modules\Content\Services\PublicContentService;
use App\Modules\Sustainability\Services\SustainabilityReportService;
use Illuminate\Http\Request;

class PlatformController extends Controller
{
    public function __construct(
        private PlatformManagementService $management,
        private PublicContentService $content,
        private SustainabilityReportService $sustainability
    ) {}

    private function result($data)
    {
        return response()->json(['data' => $data]);
    }

    public function index(string $resource)
    {
        return $this->result($this->management->index($resource));
    }

    public function store(Request $request, string $resource)
    {
        return $this->result($this->management->save(
            $resource,
            (int) $request->user()->id,
            $request->all()
        ));
    }

    public function update(Request $request, string $resource, string $record)
    {
        return $this->result($this->management->save(
            $resource,
            (int) $request->user()->id,
            $request->all(),
            $record
        ));
    }

    public function transition(Request $request, string $resource, string $record)
    {
        return $this->result($this->management->transition(
            $resource,
            $record,
            (int) $request->user()->id,
            $request->all()
        ));
    }

    public function options()
    {
        return $this->result($this->management->options());
    }

    public function report(Request $request)
    {
        return $this->result(
            $this->sustainability->report($request->all())
        );
    }

    public function publicIndex(string $resource)
    {
        return $this->result($this->content->index($resource));
    }

    public function article(string $slug)
    {
        return $this->result($this->content->article($slug));
    }
}