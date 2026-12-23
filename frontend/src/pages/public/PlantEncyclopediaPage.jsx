import CatalogGallery from "../../components/media/CatalogGallery";
import GrowingJourneyNavigation from "../../components/common/GrowingJourneyNavigation";
import AgriculturalJourney from "../../components/agriculture/AgriculturalJourney";
import GardenAdoption from "../../components/agriculture/GardenAdoption";

import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Leaf, Search, ArrowLeft } from 'lucide-react';
import { useSearchParams } from 'react-router-dom';
import PlantSeasonCalendar from '../../components/agriculture/PlantSeasonCalendar';
import ScientificReferences from '../../components/agriculture/ScientificReferences';
import {
    normalizePlantSlug,
    normalizePage,
} from '../../utils/encyclopediaRules';
import '../../styles/plant-encyclopedia.css';
import api from '../../services/api';

const sections = [
    ['varieties', 'Varieties', 'الأصناف'],
    ['growing_profiles', 'Growing conditions', 'ظروف النمو'],
    ['seasons', 'Growing seasons', 'المواسم الزراعية'],
    ['irrigation', 'Irrigation', 'الري'],
    ['nutrition', 'Nutrition', 'التغذية والتسميد'],
    ['conditions', 'Plant health', 'صحة النبات'],
    ['treatments', 'Treatments', 'العلاجات'],
];

export default function PlantEncyclopediaPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const [search, setSearch] = useState('');
    const [type, setType] = useState('');
    const [params, setParams] = useSearchParams();

    const page = normalizePage(params.get('page'));
    const slug = normalizePlantSlug(params.get('plant'));

    const setPage = value => {
        setParams(previous => {
            const next = new URLSearchParams(previous);

            if (value === 1) {
                next.delete('page');
            } else {
                next.set('page', String(value));
            }

            return next;
        }, { replace: true });
    };

    const setSlug = value => {
        setParams(previous => {
            const next = new URLSearchParams(previous);
            const normalized = normalizePlantSlug(value);

            if (normalized) {
                next.set('plant', normalized);
            } else {
                next.delete('plant');
            }

            return next;
        });
    };

    const plants = useQuery({
        queryKey: ['plant-encyclopedia', search.trim(), type, page],
        enabled: !slug,
        staleTime: 30000,
        retry: false,
        queryFn: async () => {
            const { data } = await api.get(
                '/agriculture/encyclopedia',
                {
                    params: {
                        search: search.trim() || undefined,
                        plant_type: type || undefined,
                        page,
                    },
                }
            );

            return data.data;
        },
    });

    const detail = useQuery({
        queryKey: ['plant-encyclopedia-detail', slug],
        enabled: Boolean(slug),
        staleTime: 0,
        refetchOnMount: 'always',
        refetchOnWindowFocus: true,
        retry: false,
        queryFn: async () => {
            const { data } = await api.get(
                `/agriculture/encyclopedia/${encodeURIComponent(slug)}`
            );

            return data.data;
        },
    });

    const localized = (row, field) =>
        row[`${field}_${ar ? 'ar' : 'en'}`] ||
        row[`${field}_${ar ? 'en' : 'ar'}`];

    const range = (min, max, unit) => {
        if (min == null && max == null) return null;
        if (min == null) return `${t('Up to', 'حتى')} ${max} ${unit}`;
        if (max == null) return `${t('From', 'من')} ${min} ${unit}`;
        return `${min} - ${max} ${unit}`;
    };

    const metric = (label, value) => value == null ? null : (
        <div className="flex justify-between gap-3 border-b py-2">
            <span>{label}</span>
            <strong>{value}</strong>
        </div>
    );

    return (
        <main
            dir={ar ? 'rtl' : 'ltr'}
            className="mx-auto max-w-7xl space-y-6 px-4 py-10"
        >
<GrowingJourneyNavigation />

            <section className="rounded-3xl bg-green-950 p-8 text-white md:p-14">
                <Leaf size={40} />

                <h1 className="mt-4 text-3xl font-bold md:text-5xl">
                    {t('Plant Encyclopedia', 'الموسوعة النباتية')}
                </h1>

                <p className="mt-3 max-w-2xl text-green-100">
                    {t(
                        'Explore plants and reviewed agricultural knowledge.',
                        'اكتشف النباتات والمعلومات الزراعية التي خضعت للمراجعة.'
                    )}
                </p>
            </section>

            {!slug ? (
                <>
                    <section className="account-panel flex flex-wrap items-center gap-3">
                        <Search size={20} />

                        <input
                            className="account-field flex-1"
                            placeholder={t('Search plants...', 'ابحث عن نبات...')}
                            aria-label={t('Search plants', 'البحث عن النباتات')}
                            maxLength={150}
                            value={search}
                            onChange={(event) => {
                                setSearch(event.target.value);
                                setPage(1);
                            }}
                        />

                        <select
                            className="account-field"
                            value={type}
                            aria-label={t('Plant type', 'نوع النبات')}
                            onChange={(event) => {
                                setType(event.target.value);
                                setPage(1);
                            }}
                        >
                            <option value="">
                                {t('All plant types', 'جميع أنواع النباتات')}
                            </option>

                            {[
                                ['vegetable', 'Vegetables', 'الخضروات'],
                                ['fruit', 'Fruits', 'الفواكه'],
                                ['herb', 'Herbs', 'الأعشاب'],
                                ['tree', 'Trees', 'الأشجار'],
                                ['flower', 'Flowers', 'الأزهار'],
                                ['field_crop', 'Field crops', 'المحاصيل الحقلية'],
                                ['ornamental', 'Ornamental', 'نباتات الزينة'],
                                ['succulent', 'Succulents', 'العصاريات'],
                                ['other', 'Other', 'أخرى'],
                            ].map(([value, en, arabic]) => (
                                <option key={value} value={value}>
                                    {t(en, arabic)}
                                </option>
                            ))}
                        </select>
                    </section>

                    {plants.isPending ? (
                        <p>{t('Loading...', 'جاري التحميل...')}</p>
                    ) : plants.isError ? (
                        <p role="alert">
                            {t('Unable to load plants.', 'تعذر تحميل النباتات.')}
                        </p>
                    ) : (
                        <>
                            <div className="kh-encyclopedia-results">
                                <span aria-live="polite">
                                    {t('Published plants', 'النباتات المنشورة')}: {plants.data?.total ?? 0}
                                </span>

                                <button
                                    type="button"
                                    className="account-secondary"
                                    onClick={() => {
                                        setSearch('');
                                        setType('');
                                        setPage(1);
                                    }}
                                >
                                    {t('Clear filters', 'مسح الفلاتر')}
                                </button>
                            </div>

                            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {(plants.data?.data || []).map((plant) => (
                                    <button
                                        type="button"
                                        key={plant.public_id}
                                        onClick={() => setSlug(plant.slug)}
                                        className="account-panel text-start transition hover:shadow-lg"
                                    >
                                        <CatalogGallery images={plant.images} ar={ar} plant />

                                        <h2 className="mt-4 text-xl font-bold">
                                            {localized(plant, 'name')}
                                        </h2>

                                        <p className="italic opacity-70">
                                            {plant.scientific_name}
                                        </p>

                                        <p className="mt-2">
                                            {ar ? plant.family_ar : plant.family_en}
                                        </p>

                                        <span className="kh-encyclopedia-reviewed">
                                            {t('Reviewed knowledge', 'معلومات مراجعة')}
                                        </span>
                                    </button>
                                ))}
                            </div>

                            {!plants.data?.data?.length && (
                                <section className="account-panel text-center">
                                    {t(
                                        'No published plants found.',
                                        'لا توجد نباتات منشورة مطابقة للبحث.'
                                    )}
                                </section>
                            )}

                            <div className="flex items-center justify-between">
                                <button
                                    className="account-secondary"
                                    disabled={page <= 1}
                                    onClick={() => setPage(page - 1)}
                                >
                                    {t('Previous', 'السابق')}
                                </button>

                                <span>{page} / {plants.data?.last_page || 1}</span>

                                <button
                                    className="account-secondary"
                                    disabled={page >= (plants.data?.last_page || 1)}
                                    onClick={() => setPage(page + 1)}
                                >
                                    {t('Next', 'التالي')}
                                </button>
                            </div>
                        </>
                    )}
                </>
            ) : (
                <>
                    <button
                        className="account-secondary"
                        onClick={() => setSlug(null)}
                    >
                        <ArrowLeft size={18} />
                        {t('Back to plants', 'العودة للنباتات')}
                    </button>

                    {detail.isPending ? (
                        <p>{t('Loading...', 'جاري التحميل...')}</p>
                    ) : detail.isError ? (
                        <p role="alert">
                            {t('Plant information unavailable.', 'معلومات النبات غير متاحة.')}
                        </p>
                    ) : detail.data && (
                        <>
                            <section className="account-panel">
                                <CatalogGallery key={detail.data.species.public_id} images={detail.data.species.images} ar={ar} detail plant />
                                <h2 className="text-3xl font-bold">
                                    {localized(detail.data.species, 'name')}
                                </h2>

                                <p className="italic opacity-70">
                                    {detail.data.species.scientific_name}
                                </p>

                                <p className="mt-4 whitespace-pre-wrap">
                                    {localized(detail.data.species, 'description')}
                                </p>
                                <GardenAdoption key={detail.data.species.public_id} species={detail.data.species} ar={ar} />
                            </section>

                            {sections.map(([key, en, arabic]) => (
                                <section key={key} className="account-panel space-y-4">
                                    <h3 className="text-xl font-bold">{t(en, arabic)}</h3>

                                    {!detail.data[key]?.length && (
                                        <p className="opacity-60">
                                            {t('No reviewed information available.', 'لا توجد معلومات مراجعة متاحة.')}
                                        </p>
                                    )}

                                    {(detail.data[key] || []).map((row) => (
                                        <article
                                            key={row.public_id}
                                            className="rounded-xl border p-4"
                                        >
                                            <h4 className="font-semibold">
                                                {localized(row, 'name') ||
                                                    row.growth_stage ||
                                                    row.growing_environment ||
                                                    row.cultivar_name}
                                            </h4>

                                            {metric(t('Temperature', 'الحرارة'),
                                                range(row.temperature_min_c, row.temperature_max_c, 'C'))}

                                            {metric('pH',
                                                range(row.soil_ph_min, row.soil_ph_max, ''))}

                                            {metric(t('Humidity', 'الرطوبة'),
                                                range(row.humidity_min_percent, row.humidity_max_percent, '%'))}

                                            {metric(t('Sunlight', 'الشمس'),
                                                range(row.sunlight_hours_min, row.sunlight_hours_max, t('hours', 'ساعة')))}

                                            {metric(t('Planting months', 'أشهر الزراعة'),
                                                range(row.planting_start_month, row.planting_end_month, ''))}

                                            {metric(t('Harvest months', 'أشهر الحصاد'),
                                                range(row.harvest_start_month, row.harvest_end_month, ''))}

                                            {key === 'seasons' && (
                                                <PlantSeasonCalendar season={row} />
                                            )}

                                            {metric(t('Region', 'المنطقة'), row.region)}
                                            {metric(t('Country', 'الدولة'), row.country_code)}

                                            {metric(t('Water', 'المياه'),
                                                range(row.water_min_mm_per_day, row.water_max_mm_per_day, 'mm/day'))}

                                            {metric('N (kg/ha)', row.nitrogen_kg_per_hectare)}
                                            {metric('P2O5 (kg/ha)', row.phosphorus_p2o5_kg_per_hectare)}
                                            {metric('K2O (kg/ha)', row.potassium_k2o_kg_per_hectare)}

                                            {metric(
                                                t('Optimal temperature', 'الحرارة المثلى'),
                                                row.temperature_optimal_c == null
                                                    ? null
                                                    : `${row.temperature_optimal_c} °C`
                                            )}

                                            {metric(
                                                t('Plant spacing (cm)', 'المسافة بين النباتات (سم)'),
                                                row.plant_spacing_cm
                                            )}

                                            {metric(
                                                t('Row spacing (cm)', 'المسافة بين الصفوف (سم)'),
                                                row.row_spacing_cm
                                            )}

                                            {metric(
                                                t('Growing environment', 'بيئة الزراعة'),
                                                row.growing_environment
                                            )}

                                            {metric(
                                                t('Irrigation method', 'طريقة الري'),
                                                row.irrigation_method
                                            )}

                                            {metric(
                                                t('Crop coefficient', 'معامل المحصول'),
                                                row.crop_coefficient
                                            )}

                                            {metric(
                                                t('Condition type', 'نوع الإصابة'),
                                                row.condition_type
                                            )}

                                            {metric(
                                                t('Severity', 'شدة الإصابة'),
                                                row.severity
                                            )}

                                            {metric(
                                                t('Susceptibility', 'قابلية الإصابة'),
                                                row.susceptibility
                                            )}

                                            {[
                                                'description', 'notes', 'instructions',
                                                'symptoms', 'causes', 'prevention', 'warnings',
                                            ].map((field) => localized(row, field) && (
                                                <p key={field} className="mt-3 whitespace-pre-wrap">
                                                    {localized(row, field)}
                                                </p>
                                            ))}

                                            {key !== 'varieties' && (
                                                <ScientificReferences
                                                    references={row.references}
                                                    compact
                                                />
                                            )}
                                        </article>
                                    ))}
                                </section>
                            ))}

                            <section className="account-panel">
                                <ScientificReferences
                                    references={detail.data.references}
                                />
                            </section>

                            <p className="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
                                {t(
                                    'Agricultural information is educational. Actual irrigation, fertilizer and treatment requirements depend on local conditions and professional assessment.',
                                    'المعلومات الزراعية تعليمية، وتختلف احتياجات الري والتسميد والعلاج حسب الظروف المحلية وتقييم المختص.'
                                )}
                            </p>
                        </>
                    )}
                </>
            )}
            <AgriculturalJourney
        species={slug ? detail.data?.species : null}
        current="encyclopedia"
    />
</main>
    );
}
