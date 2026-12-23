<?php

namespace App\Modules\Reporting\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class OperationalActivityReport
{
    // Every report reads an explicit event column, not a historical reconstruction
    // from updated_at or a sum of unrelated units.
    private const SECTIONS = [
        'commerce' => ['Marketplace', 'السوق الإلكتروني'],
        'supply' => ['Procurement and inventory', 'المشتريات والمخزون'],
        'services' => ['Agricultural services and projects', 'الخدمات والمشاريع الزراعية'],
        'after_sales' => ['Equipment, quality and customer care', 'المعدات والجودة وخدمة العملاء'],
        'digital' => ['Garden, AI and subscriptions', 'الحدائق والذكاء الاصطناعي والاشتراكات'],
    ];

    // [key, English label, Arabic label, table, event column, optional fixed equality filter]
    private const METRICS = [
        'commerce' => [
            ['orders_created', 'Orders created', 'الطلبات المنشأة', 'marketplace_orders', 'created_at'],
            ['shipments_dispatched', 'Shipments dispatched', 'الشحنات المرسلة', 'marketplace_shipments', 'dispatched_at'],
            ['receipts_confirmed', 'Customer receipts confirmed', 'الشحنات المؤكد استلامها', 'marketplace_shipments', 'delivered_at'],
            ['return_requests', 'Return requests created', 'طلبات الإرجاع المنشأة', 'marketplace_returns', 'created_at'],
            ['recorded_refunds', 'Recorded refund decisions', 'قرارات الاسترداد المسجلة', 'marketplace_returns', 'decided_at', ['status', 'refunded']],
        ],
        'supply' => [
            ['purchase_requests', 'Purchase requests created', 'طلبات الشراء المنشأة', 'purchase_requests', 'created_at'],
            ['purchase_orders', 'Purchase orders created', 'أوامر الشراء المنشأة', 'purchase_orders', 'created_at'],
            ['goods_receipts', 'Posted goods receipts', 'سندات الاستلام المرحلة', 'goods_receipts', 'received_at', ['status', 'posted']],
            ['stock_transfers', 'Stock transfers recorded', 'تحويلات المخزون المسجلة', 'stock_transfers', 'created_at'],
            ['stock_movements', 'Stock movement records', 'سجلات حركات المخزون', 'stock_movements', 'created_at'],
        ],
        'services' => [
            ['service_requests', 'Service requests created', 'طلبات الخدمات المنشأة', 'agricultural_service_requests', 'created_at'],
            ['service_completions', 'Services completed', 'الخدمات المكتملة', 'agricultural_service_requests', 'completed_at', ['status', 'completed']],
            ['appointments_created', 'Appointments created', 'المواعيد المنشأة', 'agricultural_service_appointments', 'created_at'],
            ['appointments_completed', 'Appointments completed', 'المواعيد المكتملة', 'agricultural_service_appointments', 'completed_at', ['status', 'completed']],
            ['projects_created', 'Projects created', 'المشاريع المنشأة', 'agricultural_projects', 'created_at'],
            ['project_tasks_completed', 'Project tasks completed', 'مهام المشاريع المكتملة', 'project_tasks', 'completed_at', ['status', 'completed']],
        ],
        'after_sales' => [
            ['rentals_requested', 'Rental requests created', 'طلبات التأجير المنشأة', 'equipment_rentals', 'created_at'],
            ['rentals_returned', 'Equipment returns recorded', 'عمليات إرجاع المعدات المسجلة', 'equipment_rentals', 'returned_at', ['status', 'returned']],
            ['maintenance_completed', 'Maintenance completed', 'عمليات الصيانة المكتملة', 'equipment_maintenance', 'completed_at', ['status', 'completed']],
            ['fleet_deliveries_completed', 'Fleet deliveries completed', 'عمليات التوصيل المكتملة', 'logistics_deliveries', 'completed_at', ['status', 'delivered']],
            ['warranties_issued', 'Warranties issued', 'الضمانات الصادرة', 'product_warranties', 'created_at'],
            ['claims_submitted', 'Warranty claims created', 'مطالبات الضمان المنشأة', 'warranty_claims', 'created_at'],
            ['tickets_created', 'Support tickets created', 'تذاكر الدعم المنشأة', 'support_tickets', 'created_at'],
            ['tickets_closed', 'Support tickets currently closed in period', 'تذاكر الدعم المغلقة خلال الفترة', 'support_tickets', 'closed_at', ['status', 'closed']],
        ],
        'digital' => [
            ['gardens_created', 'Gardens created', 'الحدائق المنشأة', 'gardens', 'created_at'],
            ['garden_plants_added', 'Garden plant records added', 'سجلات نباتات الحدائق المضافة', 'garden_plants', 'created_at'],
            ['care_tasks_completed', 'Plant care tasks completed', 'مهام العناية المكتملة', 'plant_care_tasks', 'completed_at', ['status', 'completed']],
            ['ai_usage_records', 'AI usage log records', 'سجلات استخدام الذكاء الاصطناعي', 'ai_usage_logs', 'created_at'],
            ['subscription_starts', 'Subscription starts recorded', 'بدايات الاشتراكات المسجلة', 'user_subscriptions', 'starts_at'],
        ],
    ];

    public function build(array $input): array
    {
        $window = ReportWindow::fromInput($input);
        $period = $window->describe();
        return DB::transaction(function () use ($window, $period) {
            $asOf = CarbonImmutable::now('UTC');
            $sections = [];
            foreach (self::SECTIONS as $scope => $label) {
                if ($window->scope !== 'all' && $scope !== $window->scope) continue;
                $metrics = [];
                foreach (self::METRICS[$scope] as $definition) {
                    $metrics[] = $this->metric($definition, $window, $period);
                }
                $sections[] = [
                    'key' => $scope, 'label' => ['en' => $label[0], 'ar' => $label[1]],
                    'metrics' => $metrics, 'queues' => $this->queues($scope, $asOf),
                ];
            }
            return [
                'read_only' => true,
                'generated_at' => $asOf->toISOString(),
                'period' => $period,
                'sections' => $sections,
            ];
        }, 3);
    }

    private function metric(array $definition, ReportWindow $window, array $period): array
    {
        [$key, $en, $ar, $table, $column] = $definition;
        // table/column/filter are constants above, never request parameters.
        $query = DB::table($table)
            ->where($column, '>=', $window->previousFrom->toDateTimeString())
            ->where($column, '<', $window->until->toDateTimeString());
        if (isset($definition[5])) {
            $query->where($definition[5][0], $definition[5][1]);
        }
        $byDate = $query->selectRaw("DATE({$column}) AS event_date, COUNT(*) AS event_count")
            ->groupByRaw("DATE({$column})")->pluck('event_count', 'event_date')->all();

        $daily = array_map(fn ($date) => (int) ($byDate[$date] ?? 0), $period['dates']);
        $previous = array_map(fn ($date) => (int) ($byDate[$date] ?? 0), $period['previous_dates']);
        $count = array_sum($daily);
        $prior = array_sum($previous);
        return [
            'key' => $key, 'label' => ['en' => $en, 'ar' => $ar],
            'count' => $count, 'previous_count' => $prior, 'change' => $count - $prior,
            'daily' => $daily, 'previous_daily' => $previous,
        ];
    }

    private function queues(string $scope, CarbonImmutable $asOf): array
    {
        $date = $asOf->toDateString();
        $time = $asOf->toDateTimeString();
        $definitions = match ($scope) {
            'commerce' => [
                ['orders_pending_payment', 'Orders marked pending payment', 'طلبات بانتظار الدفع', DB::table('marketplace_orders')->where('status', 'pending_payment')],
                ['awaiting_receipt', 'Dispatched shipments awaiting receipt', 'شحنات مرسلة بانتظار الاستلام', DB::table('marketplace_shipments')->whereNotNull('dispatched_at')->whereNull('delivered_at')],
                ['open_returns', 'Requested returns awaiting decision', 'طلبات الإرجاع بانتظار القرار', DB::table('marketplace_returns')->where('status', 'requested')],
            ],
            'supply' => [
                ['purchase_orders_open', 'Issued or partially received purchase orders', 'أوامر شراء صادرة أو مستلمة جزئياً', DB::table('purchase_orders')->whereIn('status', ['ordered', 'partially_received'])],
                ['purchase_orders_overdue', 'Purchase orders past expected delivery date', 'أوامر شراء تجاوزت موعد التوريد', DB::table('purchase_orders')->whereIn('status', ['ordered', 'partially_received'])->where('expected_delivery_at', '<', $date)],
            ],
            'services' => [
                ['service_execution', 'Accepted, scheduled or active service requests', 'خدمات مقبولة أو مجدولة أو قيد التنفيذ', DB::table('agricultural_service_requests')->whereIn('status', ['accepted', 'scheduled', 'in_progress'])],
                ['active_projects', 'Active projects', 'المشاريع النشطة', DB::table('agricultural_projects')->where('status', 'active')],
                ['overdue_project_tasks', 'Overdue incomplete tasks in active projects', 'مهام غير مكتملة ومتأخرة في مشاريع نشطة', DB::table('project_tasks as task')->join('project_phases as phase', 'phase.id', '=', 'task.project_phase_id')->join('agricultural_projects as project', 'project.id', '=', 'phase.project_id')->where('project.status', 'active')->whereIn('task.status', ['pending', 'in_progress'])->where('task.due_on', '<', $date)],
            ],
            'after_sales' => [
                ['open_tickets', 'Open, working or waiting-customer tickets', 'تذاكر مفتوحة أو قيد العمل أو انتظار العميل', DB::table('support_tickets')->whereIn('status', ['open', 'in_progress', 'waiting_customer'])],
                ['open_claims', 'Unresolved warranty claims', 'مطالبات الضمان غير المعالجة', DB::table('warranty_claims')->whereIn('status', ['submitted', 'under_review', 'approved'])],
                ['overdue_rentals', 'Active rentals past return date', 'معدات مستأجرة تجاوزت تاريخ الإرجاع', DB::table('equipment_rentals')->where('status', 'active')->where('ends_on', '<', $date)],
                ['overdue_maintenance', 'Scheduled maintenance past start time', 'صيانة مجدولة تجاوزت موعد البدء', DB::table('equipment_maintenance')->where('status', 'scheduled')->where('scheduled_at', '<', $time)],
            ],
            'digital' => [
                ['pending_care_tasks', 'Pending care tasks past due date', 'مهام العناية المتأخرة', DB::table('plant_care_tasks')->where('status', 'pending')->where('due_on', '<', $date)],
                ['pending_subscriptions', 'Subscriptions pending activation', 'اشتراكات بانتظار التفعيل', DB::table('user_subscriptions')->where('status', 'pending')],
            ],
        };

        return array_map(static fn ($item) => [
            'key' => $item[0], 'label' => ['en' => $item[1], 'ar' => $item[2]],
            'count' => $item[3]->count(),
        ], $definitions);
    }
}
