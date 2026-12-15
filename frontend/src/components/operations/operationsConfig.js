const field = (key, label, type = 'text', extra = {}) => ({
    key, label, type, ...extra,
});

const select = (key, label, values) =>
    field(key, label, 'select', {
        options: values.map(value => ({ value, label: value })),
    });

export const resources = [
    ['plans', 'Subscription plans', 'خطط الاشتراك'],
    ['subscriptions', 'Subscriptions', 'الاشتراكات'],
    ['vehicles', 'Vehicles', 'المركبات'],
    ['drivers', 'Drivers', 'السائقون'],
    ['deliveries', 'Deliveries', 'عمليات النقل'],
    ['equipment', 'Equipment', 'المعدات'],
    ['maintenance', 'Maintenance', 'الصيانة'],
    ['rentals', 'Rentals', 'التأجير'],
];

export function resourceFields(resource, ar, currencies = []) {
    const t = (en, arabic) => ar ? arabic : en;

    const organization = field(
        'organization_id', t('Organization ID', 'معرف المؤسسة'), 'number'
    );

    const currency = field(
        'currency_id', t('Currency', 'العملة'), 'select', {
            options: currencies.map(c => ({
                value: c.id,
                label: c.code,
            })),
        }
    );

    const names = [
        field('name_ar', 'الاسم بالعربية'),
        field('name_en', 'English name'),
    ];

    const config = {
        plans: [
            field('code', t('Code', 'الرمز')),
            ...names,
            currency,
            field('price_minor', t('Price in minor units', 'السعر بأصغر وحدة نقدية'), 'number'),
            select('billing_interval', t('Billing interval', 'مدة الاشتراك'), ['monthly', 'yearly']),
            field('is_active', t('Active', 'نشط'), 'checkbox'),
        ],

        vehicles: [
            organization,
            field('registration_number', t('Registration number', 'رقم المركبة')),
            field('vehicle_type', t('Vehicle type', 'نوع المركبة')),
            field('capacity_kg', t('Capacity KG', 'الحمولة بالكيلوغرام'), 'number'),
        ],

        drivers: [
            organization,
            field('user_id', t('User ID', 'معرف المستخدم'), 'number'),
            field('license_expires_on', t('License expiry', 'انتهاء الرخصة'), 'date'),
        ],

        deliveries: [
            organization,
            field('fleet_vehicle_id', t('Vehicle ID', 'معرف المركبة'), 'number'),
            field('fleet_driver_id', t('Driver ID', 'معرف السائق'), 'number'),
            field('origin', t('Origin', 'نقطة الانطلاق')),
            field('destination', t('Destination', 'الوجهة')),
            field('scheduled_at', t('Scheduled time', 'موعد النقل'), 'datetime-local'),
        ],

        equipment: [
            organization,
            currency,
            field('code', t('Equipment code', 'رمز المعدة')),
            ...names,
            field('equipment_type', t('Equipment type', 'نوع المعدة')),
            field('daily_rate_minor', t('Daily rate in minor units', 'السعر اليومي بأصغر وحدة نقدية'), 'number'),
            field('is_rentable', t('Available for rent', 'متاحة للتأجير'), 'checkbox'),
        ],

        maintenance: [
            field('equipment_id', t('Equipment ID', 'معرف المعدة'), 'number'),
            select('maintenance_type', t('Maintenance type', 'نوع الصيانة'), [
                'preventive', 'corrective', 'inspection',
            ]),
            field('description', t('Description', 'الوصف'), 'textarea'),
            field('scheduled_at', t('Scheduled time', 'الموعد'), 'datetime-local'),
        ],
    };

    return config[resource] || [];
}

export function availableActions(resource, record) {
    const transitions = {
        subscriptions: {
            pending: Number(record.price_minor) === 0 ? ['active'] : [],
        },

        deliveries: {
            scheduled: ['in_transit', 'cancelled'],
            in_transit: ['delivered'],
        },

        maintenance: {
            scheduled: ['in_progress', 'cancelled'],
            in_progress: ['completed'],
        },

        rentals: {
            requested: Number(record.total_minor) === 0
                ? ['confirmed', 'cancelled']
                : ['cancelled'],
            confirmed: ['active', 'cancelled'],
            active: ['returned'],
        },
    };

    return transitions[resource]?.[record.status] || [];
}