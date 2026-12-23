import CatalogImageManager from "../../components/media/CatalogImageManager";
import { useEffect as useDialogEffect, useRef as useDialogRef } from "react";

import { useState } from 'react';
import {
    useQuery,
    useMutation,
    useQueryClient,
} from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import {
    Leaf,
    Sprout,
    Droplets,
    BookOpen,
    Plus,
    Search,
    Pencil,
    CheckCircle,
    X,
} from 'lucide-react';
import { agricultureService } from '../../services/agricultureService';
import KnowledgePackPanel from '../../components/agriculture/KnowledgePackPanel';
import CuratedPlantMediaPanel from '../../components/agriculture/CuratedPlantMediaPanel';
import AgriculturalExpansionPanel from '../../components/agriculture/AgriculturalExpansionPanel';

const field = (key, en, ar, type = 'text', required = false, options = []) =>
    ({ key, en, ar, type, required, options });

const names = [
    field('name_en', 'English name', 'الاسم بالإنجليزية', 'text', true),
    field('name_ar', 'Arabic name', 'الاسم بالعربية', 'text', true),
];

const descriptions = [
    field('description_en', 'English description', 'الوصف بالإنجليزية', 'textarea'),
    field('description_ar', 'Arabic description', 'الوصف بالعربية', 'textarea'),
];

const notes = [
    field('notes_en', 'English notes', 'الملاحظات بالإنجليزية', 'textarea'),
    field('notes_ar', 'Arabic notes', 'الملاحظات بالعربية', 'textarea'),
];

const instructions = [
    field('instructions_en', 'English instructions', 'التعليمات بالإنجليزية', 'textarea'),
    field('instructions_ar', 'Arabic instructions', 'التعليمات بالعربية', 'textarea'),
];

const speciesField = field(
    'plant_species_id', 'Plant species', 'النوع النباتي', 'species', true
);

const environment = field(
    'growing_environment',
    'Growing environment',
    'بيئة الزراعة',
    'select',
    true,
    ['outdoor', 'indoor', 'greenhouse', 'hydroponic', 'container']
);

const resources = {
    families: {
        en: 'Plant families',
        ar: 'العائلات النباتية',
        fields: [
            ...names,
            field('scientific_name', 'Scientific name', 'الاسم العلمي', 'text', true),
            ...descriptions,
        ],
    },

    species: {
        en: 'Plant species',
        ar: 'الأنواع النباتية',
        publishable: true,
        fields: [
            ...names,
            field('plant_family_id', 'Family', 'العائلة', 'families', true),
            field('scientific_name', 'Scientific name', 'الاسم العلمي', 'text', true),
            field('slug', 'Slug', 'الرابط المختصر', 'text', true),
            field('plant_type', 'Plant type', 'نوع النبات', 'select', true, [
                'vegetable', 'fruit', 'herb', 'tree', 'flower',
                'field_crop', 'ornamental', 'succulent', 'other',
            ]),
            field('life_cycle', 'Life cycle', 'دورة الحياة', 'select', false, [
                'annual', 'biennial', 'perennial',
            ]),
            ...descriptions,
        ],
    },

    varieties: {
        en: 'Plant varieties',
        ar: 'الأصناف النباتية',
        fields: [
            ...names,
            speciesField,
            field('cultivar_name', 'Cultivar', 'اسم الصنف', 'text', true),
            field('maturity_days', 'Maturity days', 'أيام النضج', 'number'),
            ...descriptions,
        ],
    },

    soils: {
        en: 'Soil types',
        ar: 'أنواع التربة',
        fields: [
            ...names,
            field('code', 'Code', 'الرمز', 'text', true),
            ...descriptions,
        ],
    },

    climates: {
        en: 'Climate zones',
        ar: 'المناطق المناخية',
        fields: [
            ...names,
            field('code', 'Code', 'الرمز', 'text', true),
            field('classification_system', 'Classification', 'نظام التصنيف'),
            ...descriptions,
        ],
    },

    'growing-profiles': {
        en: 'Growing profiles',
        ar: 'ظروف النمو',
        publishable: true,
        fields: [
            speciesField,
            field('plant_variety_id', 'Variety', 'الصنف', 'varieties'),
            field('soil_type_id', 'Soil type', 'التربة', 'soils'),
            field('climate_zone_id', 'Climate zone', 'المناخ', 'climates'),
            environment,
            field('temperature_min_c', 'Minimum temperature (C)', 'الحرارة الدنيا', 'number'),
            field('temperature_max_c', 'Maximum temperature (C)', 'الحرارة العليا', 'number'),
            field('temperature_optimal_c', 'Optimal temperature (C)', 'الحرارة المثلى', 'number'),
            field('soil_ph_min', 'Minimum pH', 'حموضة التربة الدنيا', 'number'),
            field('soil_ph_max', 'Maximum pH', 'حموضة التربة العليا', 'number'),
            field('humidity_min_percent', 'Minimum humidity (%)', 'الرطوبة الدنيا', 'number'),
            field('humidity_max_percent', 'Maximum humidity (%)', 'الرطوبة العليا', 'number'),
            field('sunlight_hours_min', 'Minimum sunlight hours', 'ساعات الشمس الدنيا', 'number'),
            field('sunlight_hours_max', 'Maximum sunlight hours', 'ساعات الشمس العليا', 'number'),
            field('plant_spacing_cm', 'Plant spacing (cm)', 'المسافة بين النباتات', 'number'),
            field('row_spacing_cm', 'Row spacing (cm)', 'المسافة بين الصفوف', 'number'),
            field('requires_good_drainage', 'Requires drainage', 'يتطلب تصريفاً جيداً', 'boolean'),
            field('frost_tolerant', 'Frost tolerant', 'مقاوم للصقيع', 'boolean'),
            ...notes,
        ],
    },

    seasons: {
        en: 'Growing seasons',
        ar: 'المواسم الزراعية',
        publishable: true,
        fields: [
            speciesField,
            field('climate_zone_id', 'Climate zone', 'المناخ', 'climates'),
            field('country_code', 'Country code', 'رمز الدولة'),
            field('region', 'Region', 'المنطقة'),
            environment,
            field('planting_start_month', 'Planting start month', 'شهر بداية الزراعة', 'number', true),
            field('planting_end_month', 'Planting end month', 'شهر نهاية الزراعة', 'number', true),
            field('harvest_start_month', 'Harvest start month', 'شهر بداية الحصاد', 'number'),
            field('harvest_end_month', 'Harvest end month', 'شهر نهاية الحصاد', 'number'),
            ...notes,
        ],
    },

    irrigation: {
        en: 'Irrigation',
        ar: 'الري',
        publishable: true,
        fields: [
            speciesField,
            field('plant_growing_profile_id', 'Growing profile', 'ظروف النمو', 'growing-profiles'),
            field('growth_stage', 'Growth stage', 'مرحلة النمو', 'text', true),
            field('irrigation_method', 'Irrigation method', 'طريقة الري'),
            field('crop_coefficient', 'Crop coefficient', 'معامل المحصول', 'number'),
            field('water_min_mm_per_day', 'Minimum water (mm/day)', 'الري الأدنى', 'number'),
            field('water_max_mm_per_day', 'Maximum water (mm/day)', 'الري الأعلى', 'number'),
            ...instructions,
        ],
    },

    nutrition: {
        en: 'Nutrition',
        ar: 'التغذية والتسميد',
        publishable: true,
        fields: [
            speciesField,
            field('plant_growing_profile_id', 'Growing profile', 'ظروف النمو', 'growing-profiles'),
            field('growth_stage', 'Growth stage', 'مرحلة النمو', 'text', true),
            field('nitrogen_kg_per_hectare', 'Nitrogen (kg/ha)', 'النيتروجين', 'number'),
            field('phosphorus_p2o5_kg_per_hectare', 'P2O5 (kg/ha)', 'الفوسفور', 'number'),
            field('potassium_k2o_kg_per_hectare', 'K2O (kg/ha)', 'البوتاسيوم', 'number'),
            ...instructions,
        ],
    },

    conditions: {
        en: 'Plant health conditions',
        ar: 'الأمراض والمشكلات النباتية',
        publishable: true,
        fields: [
            ...names,
            field('slug', 'Slug', 'الرابط المختصر', 'text', true),
            field('scientific_name', 'Scientific name', 'الاسم العلمي'),
            field('condition_type', 'Condition type', 'نوع المشكلة', 'select', true, [
                'fungal', 'bacterial', 'viral', 'pest',
                'nutrient_deficiency', 'environmental', 'other',
            ]),
            field('severity', 'Severity', 'الخطورة', 'select', false, [
                'low', 'moderate', 'high', 'critical',
            ]),
            ...descriptions,
            field('symptoms_en', 'English symptoms', 'الأعراض بالإنجليزية', 'textarea'),
            field('symptoms_ar', 'Arabic symptoms', 'الأعراض بالعربية', 'textarea'),
            field('causes_en', 'English causes', 'الأسباب بالإنجليزية', 'textarea'),
            field('causes_ar', 'Arabic causes', 'الأسباب بالعربية', 'textarea'),
            field('prevention_en', 'English prevention', 'الوقاية بالإنجليزية', 'textarea'),
            field('prevention_ar', 'Arabic prevention', 'الوقاية بالعربية', 'textarea'),
        ],
    },

    treatments: {
        en: 'Treatments',
        ar: 'العلاجات',
        publishable: true,
        fields: [
            ...names,
            field('plant_health_condition_id', 'Condition', 'المشكلة النباتية', 'conditions', true),
            { ...speciesField, required: false },
            field('treatment_type', 'Treatment type', 'نوع العلاج', 'select', true, [
                'cultural', 'biological', 'mechanical',
                'chemical', 'preventive', 'other',
            ]),
            ...instructions,
            field('warnings_en', 'English warnings', 'التحذيرات بالإنجليزية', 'textarea'),
            field('warnings_ar', 'Arabic warnings', 'التحذيرات بالعربية', 'textarea'),
            field('requires_specialist', 'Requires specialist', 'يتطلب مختصاً', 'boolean', true),
        ],
    },

    sources: {
        en: 'Scientific sources',
        ar: 'المراجع العلمية',
        fields: [
            field('title', 'Title', 'عنوان المرجع', 'text', true),
            field('publisher', 'Publisher', 'الناشر'),
            field('authors', 'Authors', 'المؤلفون', 'textarea'),
            field('source_type', 'Source type', 'نوع المرجع', 'select', true, [
                'research_paper', 'book', 'government', 'university',
                'international_organization', 'technical_report', 'other',
            ]),
            field('language', 'Language', 'اللغة'),
            field('url', 'URL', 'رابط المصدر', 'url'),
            field('doi', 'DOI', 'المعرف الرقمي'),
            field('published_on', 'Published on', 'تاريخ النشر', 'date'),
            field('accessed_on', 'Accessed on', 'تاريخ الاطلاع', 'date'),
        ],
    },
};

const relationTypes = [
    'families', 'species', 'varieties', 'soils',
    'climates', 'conditions', 'growing-profiles', 'sources',
];

const rowName = (row, ar) =>
    (ar ? row.name_ar : row.name_en) ||
    row.title ||
    row.scientific_name ||
    `${row.species?.name_en || 'Record'} #${row.id}`;

function RelationSelect({ definition, value, onChange, ar }) {
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);

    const query = useQuery({
        queryKey: ['agriculture-options', definition.type, search, page],
        queryFn: () => agricultureService.list(definition.type, {
            search,
            page,
            per_page: 50,
        }),
    });

    const options = query.data?.data || [];

    return (
        <div className="account-stack">
            <input
                className="account-field"
                placeholder={ar ? 'بحث عن سجل' : 'Search records'}
                value={search}
                onChange={(event) => {
                    setSearch(event.target.value);
                    setPage(1);
                }}
            />

            <select
                className="account-field"
                value={value ?? ''}
                required={definition.required}
                onChange={(event) => onChange(event.target.value)}
            >
                <option value="">{ar ? 'اختر' : 'Select'}</option>

                {value && !options.some((row) => String(row.id) === String(value)) && (
                    <option value={value}>#{value}</option>
                )}

                {options.map((row) => (
                    <option key={row.id} value={row.id}>
                        {rowName(row, ar)} #{row.id}
                    </option>
                ))}
            </select>

            {query.isError && (
                <small>{ar ? 'تعذر تحميل الخيارات' : 'Could not load options'}</small>
            )}

            <div className="flex gap-2">
                <button type="button" disabled={page <= 1}
                    onClick={() => setPage(page - 1)}>
                    {ar ? 'السابق' : 'Previous'}
                </button>

                <button type="button"
                    disabled={page >= (query.data?.last_page || 1)}
                    onClick={() => setPage(page + 1)}>
                    {ar ? 'التالي' : 'Next'}
                </button>
            </div>
        </div>
    );
}

function FormField({ definition, value, onChange, ar }) {
    const label = ar ? definition.ar : definition.en;

    return (
        <label className="account-stack">
            <span>{label}{definition.required ? ' *' : ''}</span>

            {relationTypes.includes(definition.type) ? (
                <RelationSelect
                    definition={definition}
                    value={value}
                    onChange={onChange}
                    ar={ar}
                />
            ) : definition.type === 'textarea' ? (
                <textarea
                    className="account-field"
                    rows={4}
                    value={value ?? ''}
                    required={definition.required}
                    onChange={(event) => onChange(event.target.value)}
                />
            ) : definition.type === 'select' || definition.type === 'boolean' ? (
                <select
                    className="account-field"
                    value={value == null ? '' : String(value)}
                    required={definition.required}
                    onChange={(event) => onChange(event.target.value)}
                >
                    <option value="">{ar ? 'اختر' : 'Select'}</option>

                    {definition.type === 'boolean' ? (
                        <>
                            <option value="true">{ar ? 'نعم' : 'Yes'}</option>
                            <option value="false">{ar ? 'لا' : 'No'}</option>
                        </>
                    ) : definition.options.map((option) => (
                        <option key={option} value={option}>
                            {option.replaceAll('_', ' ')}
                        </option>
                    ))}
                </select>
            ) : (
                <input
                    className="account-field"
                    type={definition.type}
                    step={definition.type === 'number' ? 'any' : undefined}
                    required={definition.required}
                    value={value ?? ''}
                    onChange={(event) => onChange(event.target.value)}
                />
            )}
        </label>
    );
}

function payloadFor(definitions, values) {
    return Object.fromEntries(definitions.map((definition) => {
        const value = values[definition.key];

        if (value === '' || value == null) {
            return [definition.key, null];
        }

        if (definition.type === 'boolean') {
            return [definition.key, value === true || value === 'true' || value === 1];
        }

        if (definition.type === 'number' || relationTypes.includes(definition.type)) {
            return [definition.key, Number(value)];
        }

        return [definition.key, value];
    }));
}

/* KHADRA_AGRICULTURE_MODAL_V1 */

function AgricultureModal({ children, onClose, busy, ar }) {
    const dialog = useDialogRef(null);

    useDialogEffect(() => {
        const element = dialog.current;
        const overflow = document.body.style.overflow;

        element.showModal();
        document.body.style.overflow = "hidden";

        return () => {
            element.close();
            document.body.style.overflow = overflow;
        };
    }, []);

    return (
        <dialog
            ref={dialog}
            dir={ar ? "rtl" : "ltr"}
            aria-label={ar ? "\u0627\u0644\u0645\u0648\u0633\u0648\u0639\u0629 \u0627\u0644\u0632\u0631\u0627\u0639\u064a\u0629" : "Agricultural encyclopedia"}
            onCancel={(event) => {
                event.preventDefault();
                if (!busy) onClose();
            }}
            style={{
                width: "min(1100px, 94vw)",
                maxWidth: "94vw",
                maxHeight: "92vh",
                margin: "auto",
                padding: "20px",
                border: "1px solid #dce6df",
                borderRadius: "20px",
                background: "#f4f7f3",
                color: "#20382b",
                overflow: "auto",
                boxShadow: "0 24px 90px #0005"
            }}
            className="kh-agriculture-dialog"
        >
            <style>{`
                .kh-agriculture-dialog::backdrop {
                    background: rgba(15,35,24,.65);
                    backdrop-filter: blur(3px);
                }
                .kh-agriculture-dialog .account-panel {
                    margin: 0;
                }
                .kh-agriculture-dialog input,
                .kh-agriculture-dialog select,
                .kh-agriculture-dialog textarea {
                    width: 100%;
                }
            `}</style>

            {children}
        </dialog>
    );
}

export default function AdminAgriculturePage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (english, arabic) => ar ? arabic : english;

    const client = useQueryClient();

    const [resource, setResource] = useState('species');
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [editing, setEditing] = useState(null);
    const [values, setValues] = useState({});
    const [reviewing, setReviewing] = useState(null);
    const [sourceId, setSourceId] = useState('');
    const [speciesId, setSpeciesId] = useState('');
    const [reference, setReference] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');

    const config = resources[resource];

    const query = useQuery({
        queryKey: ['agriculture', resource, page, search],
        queryFn: () => agricultureService.list(resource, {
            page,
            search,
            per_page: 20,
        }),
    });

    const detail = useQuery({
        queryKey: ['agriculture-detail', resource, reviewing?.public_id],
        queryFn: () => agricultureService.show(
            resource,
            reviewing.public_id
        ),
        enabled: Boolean(reviewing),
    });

    const mutation = useMutation({
        mutationFn: (action) => action(),
        onSuccess: () => {
            setError('');
            setMessage(t('Saved successfully.', 'تم الحفظ بنجاح.'));
            client.invalidateQueries({ queryKey: ['agriculture'] });
            client.invalidateQueries({ queryKey: ['agriculture-options'] });
            client.invalidateQueries({ queryKey: ['agriculture-detail'] });
            client.invalidateQueries({ queryKey: ['product-species'] });
        },
        onError: (exception) => {
            const data = exception.response?.data;
            const errors = Object.values(data?.errors || {}).flat();

            setMessage('');
            setError(
                errors.join(' | ') ||
                data?.message ||
                exception.message
            );
        },
    });

    const run = (action) => {
        setError('');
        setMessage('');
        mutation.mutate(action);
    };

    const changeResource = (next) => {
        setResource(next);
        setPage(1);
        setSearch('');
        setEditing(null);
        setReviewing(null);
        setError('');
        setMessage('');
    };

    const openForm = (row = null) => {
        setEditing(row || {});
        setReviewing(null);
        setValues(row ? { ...row } : {});
        setError('');
        setMessage('');
    };

    const save = (event) => {
        event.preventDefault();

        const payload = payloadFor(config.fields, values);

        run(async () => {
            if (editing.public_id) {
                await agricultureService.update(
                    resource, editing.public_id, payload
                );
            } else {
                await agricultureService.create(resource, payload);
            }

            setEditing(null);
        });
    };

    const confirmAction = (question, action) => {
        if (window.confirm(question)) {
            run(action);
        }
    };

    const rows = query.data?.data || [];
    const currentReview = detail.data || reviewing;

    return (
        <div className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <section className="account-panel">
                <div className="flex items-center gap-3">
                    <Leaf size={32} className="text-green-600" />

                    <div>
                        <h1 className="text-2xl font-bold">
                            {t('Agricultural Knowledge', 'المعرفة الزراعية')}
                        </h1>
                        <p className="text-sm opacity-70">
                            {t(
                                'Manage plant knowledge and scientific references.',
                                'إدارة المعرفة النباتية والمراجع العلمية.'
                            )}
                        </p>
                    </div>
                </div>
            </section>

            <AgriculturalExpansionPanel ar={ar} onBrowse={(target, term) => {
                changeResource(target);
                setSearch(term);
            }} />

            <CuratedPlantMediaPanel ar={ar} onBrowse={(target, term) => {
                changeResource(target);
                setSearch(term);
            }} />

            <KnowledgePackPanel ar={ar} onBrowse={(target, term) => {
                changeResource(target);
                setSearch(term);
            }} />

            <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
                {[
                    [Sprout, 'Plant resources', 'الموارد النباتية', 'species'],
                    [Droplets, 'Growing and irrigation', 'النمو والري', 'irrigation'],
                    [BookOpen, 'Scientific references', 'المراجع العلمية', 'sources'],
                ].map(([Icon, en, arabic, target]) => (
                    <button
                        key={target}
                        type="button"
                        className="account-panel flex items-center gap-3 text-start"
                        onClick={() => changeResource(target)}
                    >
                        <Icon size={24} className="text-green-600" />
                        <strong>{t(en, arabic)}</strong>
                    </button>
                ))}
            </div>

            <section className="account-panel account-stack">
                <div className="flex flex-wrap gap-2">
                    {Object.entries(resources).map(([key, item]) => (
                        <button
                            key={key}
                            type="button"
                            className={resource === key ? 'account-primary' : 'account-secondary'}
                            onClick={() => changeResource(key)}
                        >
                            {t(item.en, item.ar)}
                        </button>
                    ))}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold">
                        {t(config.en, config.ar)}
                    </h2>

                    <button
                        type="button"
                        className="account-primary"
                        onClick={() => openForm()}
                    >
                        <Plus size={16} />
                        {t('Add record', 'إضافة سجل')}
                    </button>
                </div>

                {!['growing-profiles', 'seasons', 'irrigation', 'nutrition', 'treatments'].includes(resource) && (
                    <div className="flex items-center gap-2">
                        <Search size={18} />

                        <input
                            className="account-field"
                            placeholder={t('Search...', 'بحث...')}
                            value={search}
                            onChange={(event) => {
                                setSearch(event.target.value);
                                setPage(1);
                            }}
                        />
                    </div>
                )}

                {message && <p role="status" className="text-green-700">{message}</p>}
                {error && <p role="alert" className="text-red-600">{error}</p>}

                {query.isPending ? (
                    <p>{t('Loading...', 'جاري التحميل...')}</p>
                ) : query.isError ? (
                    <p role="alert">
                        {query.error?.response?.data?.message ||
                            t('Could not load records.', 'تعذر تحميل البيانات.')}
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-start">
                            <thead>
                                <tr className="border-b">
                                    <th className="p-3 text-start">ID</th>
                                    <th className="p-3 text-start">{t('Record', 'السجل')}</th>
                                    <th className="p-3 text-start">{t('Status', 'الحالة')}</th>
                                    <th className="p-3 text-start">{t('Actions', 'الإجراءات')}</th>
                                </tr>
                            </thead>

                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.public_id} className="border-b">
                                        <td className="p-3">{row.id}</td>
                                        <td className="p-3">{rowName(row, ar)}</td>
                                        <td className="p-3">
                                            {row.publication_status ||
                                                row.verification_status ||
                                                (row.is_active ? 'Active' : 'Inactive')}
                                        </td>
                                        <td className="p-3">
                                            <div className="flex flex-wrap gap-2">
                                                <button
                                                    className="account-secondary"
                                                    onClick={() => openForm(row)}
                                                    disabled={mutation.isPending}
                                                >
                                                    <Pencil size={14} />
                                                    {t('Edit', 'تعديل')}
                                                </button>

                                                {'is_active' in row && (
                                                    <button
                                                        className="account-secondary"
                                                        disabled={mutation.isPending}
                                                        onClick={() => confirmAction(
                                                            t('Change record status?', 'تغيير حالة السجل؟'),
                                                            () => agricultureService.setActive(
                                                                resource,
                                                                row.public_id,
                                                                !row.is_active
                                                            )
                                                        )}
                                                    >
                                                        {row.is_active
                                                            ? t('Deactivate', 'تعطيل')
                                                            : t('Activate', 'تفعيل')}
                                                    </button>
                                                )}

                                                {(config.publishable || resource === 'sources') && (
                                                    <button
                                                        className="account-secondary"
                                                        onClick={() => {
                                                            setReviewing(row);
                                                            setEditing(null);
                                                            setSourceId('');
                                                            setSpeciesId('');
                                                            setReference('');
                                                        }}
                                                    >
                                                        <BookOpen size={14} />
                                                        {t('Review', 'مراجعة')}
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}

                                {!rows.length && (
                                    <tr>
                                        <td colSpan={4} className="p-6 text-center">
                                            {t('No records yet.', 'لا توجد سجلات بعد.')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}

                <div className="flex items-center justify-between">
                    <button
                        className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(page - 1)}
                    >
                        {t('Previous', 'السابق')}
                    </button>

                    <span>{page} / {query.data?.last_page || 1}</span>

                    <button
                        className="account-secondary"
                        disabled={page >= (query.data?.last_page || 1)}
                        onClick={() => setPage(page + 1)}
                    >
                        {t('Next', 'التالي')}
                    </button>
                </div>
            </section>

            {editing && (
                <AgricultureModal
                    ar={ar}
                    busy={mutation.isPending}
                    onClose={() => setEditing(null)}
                >
                <section className="account-panel account-stack">
                    <div className="flex justify-between">
                        <h2 className="text-lg font-bold">
                            {editing.public_id
                                ? t('Edit record', 'تعديل السجل')
                                : t('New record', 'سجل جديد')}
                        </h2>

                        <button type="button" disabled={mutation.isPending} aria-label="Close" onClick={() => setEditing(null)}>
                            <X size={20} />
                        </button>
                    </div>

                    <form onSubmit={save} className="account-stack">
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            {config.fields.map((definition) => (
                                <FormField
                                    key={definition.key}
                                    definition={definition}
                                    value={values[definition.key]}
                                    ar={ar}
                                    onChange={(value) => setValues((previous) => ({
                                        ...previous,
                                        [definition.key]: value,
                                    }))}
                                />
                            ))}
                        </div>

                        {error && <p role="alert" className="text-red-600">{error}</p>}

                        <button
                            type="submit"
                            className="account-primary"
                            disabled={mutation.isPending}
                        >
                            {mutation.isPending
                                ? t('Saving...', 'جاري الحفظ...')
                                : t('Save', 'حفظ')}
                        </button>
                    </form>
                </section>
                </AgricultureModal>
            )}

            {reviewing && (
                <AgricultureModal
                    ar={ar}
                    busy={mutation.isPending}
                    onClose={() => setReviewing(null)}
                >
                <section className="account-panel account-stack">
                    <div className="flex justify-between">
                        <h2 className="text-lg font-bold">
                            {t('Scientific review', 'المراجعة العلمية')}
                        </h2>

                        <button type="button" disabled={mutation.isPending} aria-label="Close" onClick={() => setReviewing(null)}>
                            <X size={20} />
                        </button>
                    </div>

                    <strong>{rowName(currentReview, ar)}</strong>

                    {resource === 'species' && reviewing.public_id && (
                        <CatalogImageManager key={reviewing.public_id} kind="plant" owner={reviewing.public_id} ar={ar} />
                    )}

                    {resource === 'sources' ? (
                        <>
                            <p>{currentReview.publisher}</p>
                            <p>{currentReview.doi}</p>

                            {/^https?:\/\//i.test(currentReview.url || '') && (
                                <a
                                    href={currentReview.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="underline"
                                >
                                    {t('Open reference', 'فتح المرجع')}
                                </a>
                            )}

                            <button
                                className="account-primary"
                                disabled={mutation.isPending}
                                onClick={() => confirmAction(
                                    t(
                                        'Confirm that you have manually reviewed this source?',
                                        'هل راجعت هذا المصدر علمياً؟'
                                    ),
                                    () => agricultureService.verifySource(
                                        reviewing.public_id
                                    )
                                )}
                            >
                                <CheckCircle size={16} />
                                {t('Verify source', 'اعتماد المرجع')}
                            </button>
                        </>
                    ) : (
                        <>
                            <FormField
                                definition={field(
                                    'scientific_source_id',
                                    'Scientific source',
                                    'المرجع العلمي',
                                    'sources',
                                    true
                                )}
                                value={sourceId}
                                onChange={setSourceId}
                                ar={ar}
                            />

                            <input
                                className="account-field"
                                placeholder={t('Page reference', 'رقم الصفحة أو القسم')}
                                value={reference}
                                onChange={(event) => setReference(event.target.value)}
                            />

                            <button
                                className="account-secondary"
                                disabled={!sourceId || mutation.isPending}
                                onClick={() => run(() => agricultureService.cite(
                                    resource,
                                    reviewing.public_id,
                                    {
                                        scientific_source_id: Number(sourceId),
                                        page_reference: reference || null,
                                    }
                                ))}
                            >
                                {t('Attach citation', 'ربط المرجع')}
                            </button>

                            {resource === 'conditions' && (
                                <>
                                    <FormField
                                        definition={speciesField}
                                        value={speciesId}
                                        onChange={setSpeciesId}
                                        ar={ar}
                                    />

                                    <button
                                        className="account-secondary"
                                        disabled={!speciesId || mutation.isPending}
                                        onClick={() => run(() => agricultureService.linkCondition(
                                            reviewing.public_id,
                                            {
                                                plant_species_id: Number(speciesId),
                                                susceptibility: 'unknown',
                                            }
                                        ))}
                                    >
                                        {t('Link species', 'ربط النوع النباتي')}
                                    </button>
                                </>
                            )}

                            <div className="flex flex-wrap gap-2">
                                <button
                                    className="account-primary"
                                    disabled={mutation.isPending}
                                    onClick={() => confirmAction(
                                        t(
                                            'Confirm scientific review and publish?',
                                            'هل تؤكد المراجعة العلمية والنشر؟'
                                        ),
                                        () => agricultureService.publish(
                                            resource,
                                            reviewing.public_id
                                        )
                                    )}
                                >
                                    {t('Publish', 'نشر')}
                                </button>

                                <button
                                    className="account-secondary"
                                    disabled={mutation.isPending}
                                    onClick={() => confirmAction(
                                        t('Unpublish this record?', 'إلغاء نشر السجل؟'),
                                        () => agricultureService.unpublish(
                                            resource,
                                            reviewing.public_id
                                        )
                                    )}
                                >
                                    {t('Unpublish', 'إلغاء النشر')}
                                </button>
                            </div>
                        </>
                    )}

                    {error && <p role="alert" className="text-red-600">{error}</p>}
                    {message && <p role="status" className="text-green-700">{message}</p>}
                </section>
                </AgricultureModal>
            )}
        </div>
    );
}
