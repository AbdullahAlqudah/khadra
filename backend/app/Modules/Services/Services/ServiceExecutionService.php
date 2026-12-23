<?php

namespace App\Modules\Services\Services;

use App\Modules\Projects\Services\ProjectService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class ServiceExecutionService
{
    private const LINKS = 'agricultural_service_execution_links';
    private const REPORTS = 'agricultural_service_execution_reports';

    private function request(
        string $publicId,
        ?int $owner = null
    ): object {
        $request = DB::table('agricultural_service_requests')
            ->where('public_id', $publicId)
            ->when($owner !== null, fn ($q) => $q->where('user_id', $owner))
            ->lockForUpdate()->first();

        abort_unless($request, 404);

        return $request;
    }

    private function linkedProject(object $link): object
    {
        $project = DB::table('agricultural_projects')
            ->where('id', $link->project_id)
            ->lockForUpdate()->first();

        abort_unless($project, 409);

        $valid = DB::table('agricultural_service_requests as request')
            ->join(
                'agricultural_services as service',
                'service.id',
                '=',
                'request.agricultural_service_id'
            )
            ->join(
                'agricultural_service_quotes as quote',
                'quote.agricultural_service_request_id',
                '=',
                'request.id'
            )
            ->where('request.id', $link->service_request_id)
            ->where('service.organization_id', $project->organization_id)
            ->where('quote.id', $link->quote_id)
            ->where('quote.status', 'accepted')
            ->where('quote.currency_code', $project->currency_code)
            ->exists();

        abort_unless($valid, 409, 'Execution scope mismatch.');

        return $project;
    }

    public function create(
        string $requestId,
        int $actor,
        array $input
    ): array {
        $data = Validator::make($input, [
            'budget' => [
                'required', 'numeric', 'min:0',
                'max:999999999999', 'decimal:0,3',
            ],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:starts_on',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $requestId, $actor, $data
        ): array {
            $request = $this->request($requestId);

            $existing = DB::table(self::LINKS)
                ->where('service_request_id', $request->id)
                ->first();

            if ($existing) {
                $this->linkedProject($existing);

                return $this->details($request->id, true);
            }

            abort_unless(in_array($request->status, [
                'accepted', 'scheduled', 'in_progress',
            ], true), 409);

            $service = DB::table('agricultural_services')
                ->where('id', $request->agricultural_service_id)
                ->first();

            abort_unless($service, 404);

            app(ServiceProviderEligibility::class)
                ->ensureEligible((int) $service->organization_id);

            $quotes = DB::table('agricultural_service_quotes')
                ->where('agricultural_service_request_id', $request->id)
                ->where('status', 'accepted')
                ->lockForUpdate()->get();

            abort_unless($quotes->count() === 1, 409);

            $quote = $quotes->first();

            app(ServiceQuotationRules::class)->validate(
                (string) $quote->amount,
                $quote->currency_code
            );

            if ((float) $data['budget'] > 0) {
                app(ServiceQuotationRules::class)->validate(
                    (string) $data['budget'],
                    $quote->currency_code
                );
            }

            $type = match ($service->service_type) {
                'landscaping' => 'landscaping',
                'irrigation' => 'irrigation',
                'maintenance', 'plant_care' => 'maintenance',
                default => 'other',
            };

            $project = app(ProjectService::class)->create($actor, [
                ...$data,
                'organization_id' => $service->organization_id,
                'reference' => 'SR-'.$request->public_id,
                'name_ar' => $service->name_ar,
                'name_en' => $service->name_en,
                'description' => $quote->scope,
                'project_type' => $type,
                'currency_code' => $quote->currency_code,
            ]);

            DB::table(self::LINKS)->insert([
                'public_id' => (string) Str::ulid(),
                'service_request_id' => $request->id,
                'quote_id' => $quote->id,
                'project_id' => $project->id,
                'created_by' => $actor,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->details($request->id, true);
        }, 3);
    }

    public function details(
        int $requestId,
        bool $admin = false
    ): ?array {
        $link = DB::table(self::LINKS.' as link')
            ->join(
                'agricultural_projects as project',
                'project.id', '=', 'link.project_id'
            )
            ->join(
                'agricultural_service_requests as request',
                'request.id', '=', 'link.service_request_id'
            )
            ->join(
                'agricultural_services as service',
                'service.id', '=', 'request.agricultural_service_id'
            )
            ->join(
                'agricultural_service_quotes as quote',
                'quote.id', '=', 'link.quote_id'
            )
            ->whereColumn('service.organization_id', 'project.organization_id')
            ->whereColumn('quote.agricultural_service_request_id', 'request.id')
            ->whereColumn('quote.currency_code', 'project.currency_code')
            ->where('quote.status', 'accepted')
            ->where('link.service_request_id', $requestId)
            ->first([
                'link.id',
                'link.public_id',
                'project.public_id as project_public_id',
                'project.status as project_status',
                'quote.currency_code',
            ]);

        if (!$link) {
            return null;
        }

        $reports = DB::table(self::REPORTS)
            ->where('execution_id', $link->id)
            ->orderByDesc('version')
            ->limit(20)
            ->get([
                'public_id',
                'version',
                'summary',
                'status',
                'customer_comment',
                'decided_at',
                'created_at',
            ]);

        return [
            'public_id' => $link->public_id,
            'project_status' => $link->project_status,
            'currency_code' => $link->currency_code,
            'reports' => $reports,
            'latest_report' => $reports->first(),
            ...($admin ? [
                'project_public_id' => $link->project_public_id,
            ] : []),
        ];
    }

    public function report(
        string $requestId,
        int $actor,
        array $input
    ): array {
        $data = Validator::make($input, [
            'summary' => ['required', 'string', 'min:10', 'max:10000'],
            'request_key' => ['required', 'uuid'],
        ])->validate();

        $summary = trim($data['summary']);

        abort_unless(mb_strlen($summary) >= 10, 422);

        return DB::transaction(function () use (
            $requestId, $actor, $data, $summary
        ): array {
            $request = $this->request($requestId);

            $link = DB::table(self::LINKS)
                ->where('service_request_id', $request->id)
                ->lockForUpdate()->first();

            abort_unless($link, 404);

            $project = $this->linkedProject($link);

            $existing = DB::table(self::REPORTS)
                ->where('execution_id', $link->id)
                ->where('request_key', $data['request_key'])
                ->first();

            if ($existing) {
                abort_unless(
                    (int) $existing->submitted_by === $actor
                    && $existing->summary === $summary,
                    409
                );

                return $this->details($request->id, true);
            }

            abort_unless(
                $request->status === 'in_progress'
                && $project->status === 'completed',
                409,
                'Complete the linked project before submitting delivery.'
            );

            $latest = DB::table(self::REPORTS)
                ->where('execution_id', $link->id)
                ->orderByDesc('version')
                ->lockForUpdate()->first();

            abort_if(
                $latest && $latest->status !== 'changes_requested',
                409,
                'An active or accepted report already exists.'
            );

            DB::table(self::REPORTS)->insert([
                'public_id' => (string) Str::ulid(),
                'execution_id' => $link->id,
                'version' => ((int) ($latest->version ?? 0)) + 1,
                'request_key' => $data['request_key'],
                'summary' => $summary,
                'status' => 'submitted',
                'submitted_by' => $actor,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->details($request->id, true);
        }, 3);
    }

    public function decide(
        string $requestId,
        string $reportId,
        int $customer,
        array $input
    ): array {
        $data = Validator::make($input, [
            'decision' => [
                'required',
                'in:accepted,changes_requested',
            ],
            'comment' => [
                'nullable', 'string', 'max:3000',
                'required_if:decision,changes_requested',
            ],
        ])->validate();

        $comment = trim((string) ($data['comment'] ?? ''));

        abort_if(
            $data['decision'] === 'changes_requested' && $comment === '',
            422
        );

        return DB::transaction(function () use (
            $requestId, $reportId, $customer, $data, $comment
        ): array {
            $request = $this->request($requestId, $customer);

            $link = DB::table(self::LINKS)
                ->where('service_request_id', $request->id)
                ->lockForUpdate()->first();

            abort_unless($link, 404);

            $project = $this->linkedProject($link);

            $report = DB::table(self::REPORTS)
                ->where('execution_id', $link->id)
                ->where('public_id', $reportId)
                ->lockForUpdate()->first();

            abort_unless($report, 404);

            $lastVersion = DB::table(self::REPORTS)
                ->where('execution_id', $link->id)
                ->max('version');

            abort_unless((int) $lastVersion === (int) $report->version, 409);

            if (
                $report->status === $data['decision']
                && (int) $report->decided_by === $customer
                && (string) $report->customer_comment === $comment
            ) {
                return $this->details($request->id);
            }

            abort_unless(
                $request->status === 'in_progress'
                && $project->status === 'completed'
                && $report->status === 'submitted',
                409
            );

            abort_if((int) $report->submitted_by === $customer, 403);

            DB::table(self::REPORTS)
                ->where('id', $report->id)
                ->update([
                    'status' => $data['decision'],
                    'customer_comment' => $comment ?: null,
                    'decided_by' => $customer,
                    'decided_at' => now(),
                    'updated_at' => now(),
                ]);

            return $this->details($request->id);
        }, 3);
    }

    public function assertCanComplete(int $requestId): void
    {
        $link = DB::table(self::LINKS)
            ->where('service_request_id', $requestId)
            ->lockForUpdate()->first();

        if (!$link) {
            return;
        }

        $project = $this->linkedProject($link);

        $report = DB::table(self::REPORTS)
            ->where('execution_id', $link->id)
            ->orderByDesc('version')
            ->lockForUpdate()->first();

        abort_unless(
            $project->status === 'completed'
            && $report
            && $report->status === 'accepted',
            409,
            'Project completion and customer delivery acceptance are required.'
        );
    }

    public function projectContext(int $projectId): ?object
    {
        return DB::table(self::LINKS.' as link')
            ->join(
                'agricultural_service_requests as request',
                'request.id', '=', 'link.service_request_id'
            )
            ->where('link.project_id', $projectId)
            ->first([
                'request.public_id as request_public_id',
                'request.status as request_status',
            ]);
    }

    public function assertProjectStatus(
        int $projectId,
        string $status
    ): void {
        $context = $this->projectContext($projectId);

        if (!$context) {
            return;
        }

        abort_if(
            $status === 'cancelled',
            409,
            'Linked service projects require a coordinated cancellation workflow.'
        );

        abort_if(
            $status === 'active'
            && $context->request_status !== 'in_progress',
            409,
            'Start the linked agricultural service first.'
        );
    }
}