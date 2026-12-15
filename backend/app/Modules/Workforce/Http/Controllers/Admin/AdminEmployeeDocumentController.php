<?php

namespace App\Modules\Workforce\Http\Controllers\Admin;

use App\Modules\Workforce\Services\AdminEmployeeDocumentService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminEmployeeDocumentController
{
    public function __construct(
        private readonly AdminEmployeeDocumentService $documents
    ) {}

    private function authorize(
        Request $request,
        string $action
    ): void {
        abort_unless(
            $request->user()->can('employees.view')
                && $request->user()->can('employees.' . $action),
            403
        );
    }

    public function index(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'view');

        $data = $request->validate([
            'document_type' => ['nullable', 'string', 'max:50'],
            'status' => [
                'nullable',
                Rule::in(['active', 'inactive', 'expired']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->documents->index(
            $organizationPublicId,
            $employeePublicId,
            $data
        );

        return ApiResponse::success(
            $result['items'],
            'Employee documents retrieved successfully.',
            200,
            $result['meta']
        );
    }

    public function show(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $documentId
    ) {
        $this->authorize($request, 'view');

        return ApiResponse::success(
            $this->documents->show(
                $organizationPublicId,
                $employeePublicId,
                $documentId
            ),
            'Employee document retrieved successfully.'
        );
    }

    public function store(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId
    ) {
        $this->authorize($request, 'create');

        $data = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
            'document_type' => [
                'required',
                'string',
                'max:50',
            ],
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'issued_at' => [
                'nullable',
                'date',
            ],
            'expires_at' => [
                'nullable',
                'date',
                'after_or_equal:issued_at',
            ],
        ]);

        $document = $this->documents->upload(
            $organizationPublicId,
            $employeePublicId,
            $request->file('file'),
            $data,
            (int) $request->user()->id
        );

        return ApiResponse::success(
            $document,
            'Employee document uploaded successfully and is awaiting security scanning.',
            201
        );
    }

    public function update(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $documentId
    ) {
        $this->authorize($request, 'update');

        $data = $request->validate([
            'document_type' => [
                'required',
                'string',
                'max:50',
            ],
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'issued_at' => [
                'nullable',
                'date',
            ],
            'expires_at' => [
                'nullable',
                'date',
                'after_or_equal:issued_at',
            ],
        ]);

        return ApiResponse::success(
            $this->documents->update(
                $organizationPublicId,
                $employeePublicId,
                $documentId,
                $data
            ),
            'Employee document updated successfully.'
        );
    }

    public function download(
        Request $request,
        string $organizationPublicId,
        string $employeePublicId,
        int $documentId
    ): StreamedResponse {
        $this->authorize($request, 'view');

        return $this->documents->download(
            $organizationPublicId,
            $employeePublicId,
            $documentId
        );
    }
}
