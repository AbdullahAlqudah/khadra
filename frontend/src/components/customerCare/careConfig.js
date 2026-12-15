const field = (key, label, type = 'text', extra = {}) => ({
    key, label, type, ...extra,
});

const select = (key, label, values) =>
    field(key, label, 'select', {
        options: values.map(value => ({ value, label: value })),
    });

export const resources = [
    ['inspections', 'Quality inspections', 'فحص الجودة'],
    ['corrective-actions', 'Corrective actions', 'الإجراءات التصحيحية'],
    ['warranties', 'Warranties', 'الضمانات'],
    ['claims', 'Warranty claims', 'مطالبات الضمان'],
    ['interactions', 'CRM interactions', 'متابعة العملاء'],
    ['tickets', 'Support & complaints', 'الدعم والشكاوى'],
    ['feedback', 'Customer feedback', 'تقييمات العملاء'],
];

export const customerResources = [
    'tickets', 'warranties', 'claims', 'feedback',
];

export function fieldsFor(resource, admin, ar) {
    const t = (en, arabic) => ar ? arabic : en;
    const subject = field('subject', t('Subject', 'الموضوع'));
    const description = field('description', t('Description', 'الوصف'), 'textarea');

    if (!admin) {
        return {
            tickets: [
                select('category', t('Category', 'التصنيف'), [
                    'technical', 'order', 'payment',
                    'service', 'complaint', 'other',
                ]),
                subject,
                field('message', t('Message', 'الرسالة'), 'textarea'),
            ],
            claims: [
                field('warranty', t('Warranty reference', 'مرجع الضمان')),
                description,
            ],
            feedback: [
                field('order', t('Order reference', 'مرجع الطلب')),
                field('rating', t('Rating', 'التقييم'), 'number', { min: 1, max: 5 }),
                field('comment', t('Comment', 'التعليق'), 'textarea'),
            ],
        }[resource] || [];
    }

    return {
        inspections: [
            field('organization_id', t('Organization ID', 'معرف المؤسسة'), 'number'),
            field('inspector_user_id', t('Inspector ID', 'معرف المفتش'), 'number'),
            select('inspection_type', t('Type', 'النوع'), [
                'product', 'warehouse', 'service', 'equipment', 'project',
            ]),
            subject,
            field('scheduled_at', t('Scheduled time', 'الموعد'), 'datetime-local'),
        ],
        'corrective-actions': [
            field('quality_inspection_id', t('Inspection ID', 'معرف الفحص'), 'number'),
            field('assigned_to', t('Assigned user ID', 'معرف المسؤول'), 'number'),
            description,
            field('due_on', t('Due date', 'الموعد النهائي'), 'date'),
        ],
        warranties: [
            field('marketplace_order_line_id', t('Order line ID', 'معرف بند الطلب'), 'number'),
            field('terms', t('Warranty terms', 'شروط الضمان'), 'textarea'),
            field('starts_on', t('Start date', 'البداية'), 'date'),
            field('ends_on', t('End date', 'النهاية'), 'date'),
        ],
        interactions: [
            field('customer_id', t('Customer ID', 'معرف العميل'), 'number'),
            select('channel', t('Channel', 'قناة التواصل'), [
                'phone', 'email', 'meeting', 'chat', 'other',
            ]),
            subject,
            field('notes', t('Notes', 'الملاحظات'), 'textarea'),
            field('follow_up_at', t('Follow-up time', 'موعد المتابعة'), 'datetime-local'),
        ],
    }[resource] || [];
}

export function actionsFor(resource, status) {
    return {
        inspections: {
            scheduled: ['in_progress', 'cancelled'],
            in_progress: ['passed', 'failed'],
        },
        'corrective-actions': {
            open: ['in_progress'],
            in_progress: ['resolved'],
            resolved: ['verified', 'in_progress'],
        },
        claims: {
            submitted: ['under_review', 'rejected'],
            under_review: ['approved', 'rejected'],
            approved: ['resolved'],
        },
        interactions: {
            open: ['completed', 'cancelled'],
        },
        tickets: {
            open: ['in_progress', 'resolved'],
            in_progress: ['waiting_customer', 'resolved'],
            waiting_customer: ['in_progress', 'resolved'],
            resolved: ['closed', 'in_progress'],
        },
        feedback: {
            pending: ['approved', 'rejected'],
            approved: ['rejected'],
            rejected: ['approved'],
        },
    }[resource]?.[status] || [];
}