import GrowingJourneyNavigation from "../../components/common/GrowingJourneyNavigation";
import AgriculturalJourney from "../../components/agriculture/AgriculturalJourney";
import GardenAdoption from "../../components/agriculture/GardenAdoption";
import SavedAdvisor from "../../components/agriculture/SavedAdvisor";

import { useRef, useState } from 'react';
import GrowingRecommendationDetails from '../../components/agriculture/GrowingRecommendationDetails';
import { validateGrowingInput } from '../../utils/growingAdvisorRules';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Sprout, Thermometer, Sun, Droplets } from 'lucide-react';
import api from '../../services/api';
import { initializeCsrf } from '../../services/csrfService';

const fields = [
    ['temperature_c', 'Temperature (°C)', 'درجة الحرارة', -80, 80, Thermometer],
    ['soil_ph', 'Soil pH', 'حموضة التربة', 0, 14, Sprout],
    ['humidity_percent', 'Humidity (%)', 'الرطوبة', 0, 100, Droplets],
    ['sunlight_hours', 'Sunlight hours', 'ساعات الشمس', 0, 24, Sun],
];

const environments = [
    ['outdoor', 'Outdoor', 'زراعة خارجية'],
    ['indoor', 'Indoor', 'زراعة داخلية'],
    ['greenhouse', 'Greenhouse', 'بيت بلاستيكي'],
    ['hydroponic', 'Hydroponic', 'زراعة مائية'],
    ['container', 'Container', 'زراعة في أصص'],
];

export default function GrowingAdvisorPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();

    const [form, setForm] = useState(() => ({
        temperature_c: '',
        soil_ph: '',
        humidity_percent: '',
        sunlight_hours: '',
        growing_environment: 'outdoor',
        month: new Date().getMonth() + 1,
    }));

    const submitLock = useRef(false);
    const saveLock = useRef(false);

    const validation = validateGrowingInput(form);

    const mutation = useMutation({
        onSettled() {
            submitLock.current = false;
        },
        mutationFn: async payload => {
            await initializeCsrf();

            const response = await api.post(
                '/agriculture/advisor/recommend',
                payload
            );

            return response.data.data ?? response.data;
        },
    });

    const saveMutation = useMutation({
        onSuccess() {
            client.invalidateQueries({ queryKey: ['advisor-history'] });
        },
        onSettled() {
            saveLock.current = false;
        },
        mutationFn: async payload => {
            await initializeCsrf();

            const response = await api.post(
                '/agriculture/advisor/sessions',
                payload
            );

            return response.data;
        },
    });

    function update(key, value) {
        setForm(previous => ({
            ...previous,
            [key]: value,
        }));

        mutation.reset();
        saveMutation.reset();
    }

    function submit(event) {
        event.preventDefault();

        if (
            !validation.valid ||
            submitLock.current ||
            mutation.isPending ||
            saveMutation.isPending
        ) {
            return;
        }

        submitLock.current = true;

        saveMutation.reset();
        mutation.mutate(validation.payload);
    }

    function saveRecommendations() {
        if (
            saveLock.current ||
            saveMutation.isPending ||
            saveMutation.isSuccess ||
            !mutation.data?.input
        ) {
            return;
        }

        saveLock.current = true;

        saveMutation.mutate(mutation.data.input);
    }

    const savedSession = saveMutation.data?.data;
    const records = savedSession?.recommendations ?? mutation.data?.recommendations ?? [];

    const valid = validation.valid;

    return (
        <main
            dir={ar ? 'rtl' : 'ltr'}
            className="mx-auto max-w-6xl space-y-8 px-6 py-10"
        >
<GrowingJourneyNavigation />

            <header className="rounded-3xl bg-green-950 p-10 text-white">
                <Sprout size={48} />

                <h1 className="mt-4 text-4xl font-bold">
                    {t('Growing Advisor', 'المستشار الزراعي')}
                </h1>

                <p className="mt-4 text-green-100">
                    {t(
                        'Find suitable plants for your growing conditions.',
                        'اكتشف النباتات المناسبة لظروف الزراعة لديك.'
                    )}
                </p>
            </header>

            <form
                onSubmit={submit}
                className="account-panel account-stack"
            >
                <fieldset
                    disabled={mutation.isPending || saveMutation.isPending}
                    className="grid gap-5 md:grid-cols-2"
                >
                    {fields.map(([key, en, arabic, min, max, Icon]) => (
                        <label key={key} className="account-field">
                            <span className="flex items-center gap-2">
                                <Icon size={18} />
                                {t(en, arabic)}
                            </span>

                            <input
                                type="number"
                                step="any"
                                min={min}
                                max={max}
                                value={form[key]}
                                onChange={event =>
                                    update(key, event.target.value)
                                }
                            />
                        </label>
                    ))}

                    <label className="account-field">
                        {t('Growing environment', 'بيئة الزراعة')}

                        <select
                            value={form.growing_environment}
                            onChange={event =>
                                update(
                                    'growing_environment',
                                    event.target.value
                                )
                            }
                        >
                            {environments.map(([value, en, arabic]) => (
                                <option key={value} value={value}>
                                    {t(en, arabic)}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="account-field">
                        {t('Growing month', 'شهر الزراعة')}

                        <select
                            value={form.month}
                            onChange={event =>
                                update('month', event.target.value)
                            }
                        >
                            {Array.from({ length: 12 }, (_, index) => (
                                <option key={index} value={index + 1}>
                                    {new Intl.DateTimeFormat(
                                        ar ? 'ar-JO' : 'en-JO',
                                        { month: 'long', timeZone: 'UTC' }
                                    ).format(new Date(Date.UTC(2026, index, 1)))}
                                </option>
                            ))}
                        </select>
                    </label>
                </fieldset>

                <div className="kh-growing-input-summary" role="status">
                    <span>
                        {t(
                            'Environmental conditions provided',
                            'الظروف البيئية المدخلة'
                        )}
                    </span>

                    <strong>{validation.provided} / 4</strong>

                    <progress
                        max={4}
                        value={validation.provided}
                        aria-label={t('Input completeness', 'اكتمال المدخلات')}
                    />

                    <p>
                        {t(
                            'Provide at least two conditions. More complete inputs help evaluate suitability more thoroughly.',
                            'أدخل شرطين على الأقل. زيادة البيانات تساعد على تقييم ملاءمة النباتات بصورة أشمل.'
                        )}
                    </p>
                </div>

                <button
                    type="submit"
                    className="account-primary"
                    disabled={
                        !valid ||
                        mutation.isPending ||
                        saveMutation.isPending
                    }
                >
                    {mutation.isPending
                        ? t('Analyzing...', 'جاري التحليل...')
                        : t('Find suitable plants', 'ابحث عن النباتات المناسبة')}
                </button>

                {mutation.isError && (
                    <p role="alert" className="text-red-700">
                        {mutation.error?.response?.data?.message ||
                            t('Request failed.', 'تعذر تنفيذ الطلب.')}
                    </p>
                )}
            </form>

            {mutation.isSuccess && (
                <section className="account-panel account-stack">
                    <h2 className="text-2xl font-bold">
                        {t('Recommendations', 'التوصيات')}
                    </h2>

                    {!records.length && (
                        <p>
                            {t(
                                'No matching published plants.',
                                'لا توجد نباتات منشورة مطابقة.'
                            )}
                        </p>
                    )}

                    <div className="grid gap-5 md:grid-cols-2">
                        {records.map(record => (
                            <article
                                key={record.public_id}
                                className="rounded-2xl border p-6"
                            >
                                <h3 className="text-xl font-bold">
                                    {ar
                                        ? record.name_ar || record.name_en
                                        : record.name_en || record.name_ar}
                                </h3>

                                <p className="text-sm italic opacity-70">
                                    {record.scientific_name}
                                </p>

                                <GrowingRecommendationDetails
                                    evaluation={record.evaluation}
                                    arabic={ar}
                                />

                                <div className="mt-5 space-y-3">

                                    <p>
                                        {t('Ranking score', 'درجة الترتيب')}:
                                        {' '}{record.ranking_score}
                                    </p>

                                    <p>
                                        {t('Season', 'الموسم')}:
                                        {' '}
                                        {record.season === 'in_season'
                                            ? t('In season', 'ضمن الموسم')
                                            : record.season === 'outside_season'
                                                ? t('Outside season', 'خارج الموسم')
                                                : t('Unknown', 'غير محدد')}
                                    </p>
                                </div>

                                {!!record.references?.length && (
                                    <div className="mt-5 border-t pt-4">
                                        <h4 className="font-semibold">
                                            {t('Scientific references', 'المراجع العلمية')}
                                        </h4>

                                        {record.references.map((reference, index) => (
                                            <p key={index} className="mt-2 text-sm">
                                                {reference.title}
                                                {reference.publisher &&
                                                    ` — ${reference.publisher}`}
                                            </p>
                                        ))}
                                    </div>
                                )}
                                {savedSession?.public_id && <GardenAdoption key={savedSession.public_id + record.public_id}
                                    species={record} session={savedSession} ar={ar} />}
                                <AgriculturalJourney
                                    species={record}
                                    current="advisor"
                                    compact
                                />
                            </article>
                        ))}
                    </div>

                    {!savedSession && records.length > 0 && <p>{t('Save the assessment to create a linked garden plan.', 'احفظ التقييم لتتمكن من إنشاء خطة مرتبطة به في الحديقة.')}</p>}
                    <button
                        type="button"
                        className="account-secondary"
                        disabled={
                            saveMutation.isPending ||
                            saveMutation.isSuccess ||
                            !mutation.data?.input
                        }
                        onClick={saveRecommendations}
                    >
                        {saveMutation.isPending
                            ? t('Saving...', 'جاري الحفظ...')
                            : t('Save recommendations', 'حفظ التوصيات')}
                    </button>

                    {saveMutation.isSuccess && (
                        <p className="text-green-700">
                            {t('Saved successfully.', 'تم الحفظ بنجاح.')}
                        </p>
                    )}

                    {saveMutation.isError && (
                        <p role="alert" className="text-red-700">
                            {saveMutation.error?.response?.status === 401
                                ? t('Please log in first.', 'يرجى تسجيل الدخول أولاً.')
                                : t('Unable to save.', 'تعذر الحفظ.')}
                        </p>
                    )}

                    <p className="text-sm opacity-70">
                        {t(
                            'Compatibility is a rule-based estimate, not a probability of successful cultivation.',
                            'التوافق تقدير مبني على قواعد زراعية، وليس احتمال نجاح الزراعة.'
                        )}
                    </p>
                </section>
            )}
            <SavedAdvisor ar={ar} />
        </main>
    );
}
