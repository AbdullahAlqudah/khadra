export const resources = [
    ['initiatives', 'Corporate initiatives', 'المبادرات المؤسسية'],
    ['partnerships', 'Partnerships', 'الشراكات'],
    ['metrics', 'Environmental metrics', 'المؤشرات البيئية'],
    ['records', 'Environmental records', 'القياسات البيئية'],
    ['targets', 'Sustainability targets', 'أهداف الاستدامة'],
    ['categories', 'Content categories', 'تصنيفات المحتوى'],
    ['entries', 'Articles and pages', 'المقالات والصفحات'],
    ['faqs', 'FAQs', 'الأسئلة الشائعة'],
    ['announcements', 'Announcements', 'الإعلانات'],
    ['campaigns', 'Campaigns', 'الحملات'],
    ['report', 'Sustainability report', 'تقرير الاستدامة'],
];

export function fieldsFor(resource, ar, options = {}) {
    const t = (en, arabic) => ar ? arabic : en;

    const field = (key, label, type = 'text', extra = {}) => ({
        key, label, type, ...extra,
    });

    const select = (key, label, values) =>
        field(key, label, 'select', {
            options: values.map(value => ({ value, label: value })),
        });

    const relation = (key, label, records) =>
        field(key, label, 'select', {
            options: (records || []).map(record => ({
                value: record.id,
                label: record.commercial_name ||
                    record.legal_name ||
                    (ar ? record.name_ar : record.name_en),
            })),
        });

    const names = [
        field('name_ar', 'الاسم بالعربية'),
        field('name_en', 'English name'),
    ];

    const titles = [
        field('title_ar', 'العنوان بالعربية'),
        field('title_en', 'English title'),
    ];

    const body = [
        field('body_ar', 'المحتوى بالعربية', 'textarea'),
        field('body_en', 'English content', 'textarea'),
    ];

    const dates = [
        field('starts_on', t('Start date', 'تاريخ البداية'), 'date'),
        field('ends_on', t('End date', 'تاريخ النهاية'), 'date'),
    ];

    const window = [
        field('starts_at', t('Starts at', 'بداية العرض'), 'datetime-local'),
        field('ends_at', t('Ends at', 'نهاية العرض'), 'datetime-local'),
    ];

    const organization = relation(
        'organization_id',
        t('Organization', 'المؤسسة'),
        options.organizations
    );

    const metric = relation(
        'sustainability_metric_id',
        t('Metric', 'المؤشر'),
        options.metrics
    );

    return {
        initiatives: [
            organization, ...names, ...dates,
            field('description_ar', 'الوصف بالعربية', 'textarea'),
            field('description_en', 'English description', 'textarea'),
            select('initiative_type', t('Type', 'النوع'), [
                'education', 'community', 'environment',
                'research', 'development',
            ]),
        ],
        partnerships: [
            organization,
            relation(
                'partner_organization_id',
                t('Partner organization', 'المؤسسة الشريكة'),
                options.organizations
            ),
            field('title', t('Title', 'العنوان')),
            field('scope', t('Scope', 'نطاق الشراكة'), 'textarea'),
            ...dates,
        ],
        metrics: [
            ...names,
            field('code', t('Code', 'الرمز')),
            select('unit', t('Unit', 'الوحدة'), [
                'm3', 'liter', 'kwh', 'kg', 'tonne', 'count',
            ]),
            select('direction', t('Target direction', 'اتجاه الهدف'), [
                'at_most', 'at_least',
            ]),
        ],
        records: [
            organization, metric,
            field('recorded_on', t('Date', 'التاريخ'), 'date'),
            field('value', t('Measured value', 'القيمة المقاسة'), 'number', {
                min: 0, step: 0.001,
            }),
            field('source', t('Data source', 'مصدر البيانات')),
            field('notes', t('Notes', 'ملاحظات'), 'textarea'),
        ],
        targets: [
            organization, metric, ...dates,
            field('target_value', t('Target value', 'القيمة المستهدفة'), 'number', {
                min: 0, step: 0.001,
            }),
        ],
        categories: [
            ...names,
            field('slug', 'Slug'),
        ],
        entries: [
            ...titles,
            field('slug', 'Slug'),
            select('content_type', t('Type', 'النوع'), [
                'article', 'news', 'page',
            ]),
            relation(
                'content_category_id',
                t('Category', 'التصنيف'),
                options.categories
            ),
            field('summary_ar', 'الملخص بالعربية', 'textarea'),
            field('summary_en', 'English summary', 'textarea'),
            ...body,
        ],
        faqs: [
            field('question_ar', 'السؤال بالعربية'),
            field('question_en', 'English question'),
            field('answer_ar', 'الإجابة بالعربية', 'textarea'),
            field('answer_en', 'English answer', 'textarea'),
            field('sort_order', t('Sort order', 'الترتيب'), 'number', {
                min: 0, default: 0,
            }),
        ],
        announcements: [...titles, ...body, ...window],
        campaigns: [
            ...titles, ...body, ...window,
            select('campaign_type', t('Type', 'النوع'), [
                'awareness', 'education', 'community',
            ]),
        ],
        report: [
            organization,
            field('from', t('From', 'من'), 'date'),
            field('to', t('To', 'إلى'), 'date'),
        ],
    }[resource] || [];
}

export function actionsFor(resource, status) {
    if (['entries', 'faqs', 'announcements', 'campaigns'].includes(resource)) {
        return {
            draft: ['published', 'archived'],
            published: ['draft', 'archived'],
            archived: ['draft'],
        }[status] || [];
    }

    if (['initiatives', 'partnerships'].includes(resource)) {
        return {
            draft: ['active', 'cancelled'],
            active: ['completed', 'cancelled'],
        }[status] || [];
    }

    if (resource === 'records' && status === 'pending') {
        return ['verified', 'rejected'];
    }

    if (resource === 'targets' && status === 'active') {
        return ['closed', 'cancelled'];
    }

    return [];
}

export function editable(resource, record) {
    return resource === 'categories' || record.status === 'draft';
}