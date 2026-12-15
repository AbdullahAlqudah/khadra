const common = [
    {
        name: "description_ar",
        type: "textarea",
        ar: "الوصف بالعربية",
        en: "Arabic description",
        maxLength: 5000,
    },
    {
        name: "description_en",
        type: "textarea",
        ar: "الوصف بالإنجليزية",
        en: "English description",
        maxLength: 5000,
    },
];

const toggle = (name, ar, en) => ({
    name,
    ar,
    en,
    type: "boolean",
});

const number = (
    name,
    ar,
    en,
    max,
    required = false
) => ({
    name,
    ar,
    en,
    type: "number",
    min: 0,
    max,
    required,
});

export const activityProfileFields = {
    supplier: [
        ...common,
        {
            name: "supplier_type",
            type: "select",
            ar: "نوع المورد",
            en: "Supplier type",
            required: true,
            options: [
                {
                    value: "local",
                    ar: "محلي",
                    en: "Local",
                },
                {
                    value: "importer",
                    ar: "مستورد",
                    en: "Importer",
                },
                {
                    value: "both",
                    ar: "محلي ومستورد",
                    en: "Both",
                },
            ],
        },

        number(
            "default_lead_time_days",
            "مدة التوريد بالأيام",
            "Lead time in days",
            365
        ),

        number(
            "default_payment_term_days",
            "مدة السداد بالأيام",
            "Payment term in days",
            365,
            true
        ),

        toggle(
            "supports_wholesale",
            "يدعم البيع بالجملة",
            "Supports wholesale"
        ),

        toggle(
            "supports_import",
            "يدعم الاستيراد",
            "Supports import"
        ),

        toggle(
            "provides_delivery",
            "يوفر التوصيل",
            "Provides delivery"
        ),
    ],

    nursery: [
        ...common,

        toggle(
            "produces_plants",
            "ينتج النباتات",
            "Produces plants"
        ),

        toggle(
            "sells_retail",
            "البيع بالتجزئة",
            "Retail sales"
        ),

        toggle(
            "sells_wholesale",
            "البيع بالجملة",
            "Wholesale sales"
        ),

        toggle(
            "supports_custom_production",
            "الإنتاج حسب الطلب",
            "Custom production"
        ),

        toggle(
            "provides_delivery",
            "يوفر التوصيل",
            "Provides delivery"
        ),

        toggle(
            "allows_customer_visits",
            "يسمح بزيارات العملاء",
            "Allows customer visits"
        ),
    ],

    service_provider: [
        ...common,

        number(
            "years_of_experience",
            "سنوات الخبرة",
            "Years of experience",
            80
        ),

        toggle(
            "provides_on_site_services",
            "الخدمات الميدانية",
            "On-site services"
        ),

        toggle(
            "provides_remote_services",
            "الخدمات عن بعد",
            "Remote services"
        ),

        toggle(
            "supports_maintenance_contracts",
            "عقود الصيانة",
            "Maintenance contracts"
        ),

        toggle(
            "supports_custom_quotations",
            "عروض الأسعار المخصصة",
            "Custom quotations"
        ),

        toggle(
            "supports_emergency_services",
            "خدمات الطوارئ",
            "Emergency services"
        ),
    ],
};

export function buildProfileForm(fields, profile) {
    return Object.fromEntries(
        fields.map((field) => {
            const value = profile?.[field.name];

            if (field.type === "boolean") {
                return [
                    field.name,
                    value === true ||
                    value === 1 ||
                    value === "1",
                ];
            }

            return [field.name, value ?? ""];
        })
    );
}

export function buildProfilePayload(fields, form) {
    return Object.fromEntries(
        fields.map((field) => {
            const value = form[field.name];

            if (field.type === "boolean") {
                return [field.name, Boolean(value)];
            }

            if (field.type === "number") {
                return [
                    field.name,
                    value === "" ? null : Number(value),
                ];
            }

            return [
                field.name,
                String(value ?? "").trim() || null,
            ];
        })
    );
}