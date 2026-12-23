<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Services\CatalogImageService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

final class CatalogImageController
{
    public function __construct(private CatalogImageService $media) {}

    private function authorize(Request $request, string $kind, bool $write = false): void
    {
        if ($kind === 'plant') {
            abort_unless($request->user()->can('agriculture.view') && (!$write || $request->user()->can('agriculture.update')), 403);
        }
    }

    public function index(Request $request, string $kind, string $owner)
    {
        $this->authorize($request, $kind);
        return ApiResponse::success($this->media->adminList($kind, $owner));
    }

    public function store(Request $request, string $kind, string $owner)
    {
        $this->authorize($request, $kind, true);
        $data = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt_ar' => ['required', 'string', 'max:200'],
            'alt_en' => ['required', 'string', 'max:200'],
            'credit' => ['required', 'string', 'max:250'],
            'rights' => ['required', 'string', 'max:250'],
        ]);
        return ApiResponse::success($this->media->upload($kind, $owner, $request->user()->id, $request->file('image'), $data), status: 201);
    }

    public function change(Request $request, string $kind, string $owner, string $image)
    {
        $this->authorize($request, $kind, true);
        $data = $request->validate([
            'action' => ['required', 'in:publish,hide,cover'],
            'confirmed' => ['sometimes', 'boolean'],
        ]);
        if ($kind === 'product' && in_array($data['action'], ['publish', 'hide'], true)) {
            abort_unless($request->user()->can('products.approve'), 403);
        }
        return ApiResponse::success($this->media->change($kind, $owner, $image, $request->user()->id, $data['action'], (bool) ($data['confirmed'] ?? false)));
    }

    public function show(string $image, string $size)
    {
        return $this->media->response($image, $size);
    }

    public function preview(Request $request, string $kind, string $owner, string $image)
    {
        $this->authorize($request, $kind);
        abort_unless(collect($this->media->adminList($kind, $owner))->contains('public_id', $image), 404);
        return $this->media->response($image, 'thumb', true);
    }
}
