import GrowingJourneyNavigation from "../../components/common/GrowingJourneyNavigation";
import AgriculturalJourney from "../../components/agriculture/AgriculturalJourney";
import GardenPlanPanel from "../../components/agriculture/GardenPlanPanel";
import GardenAiHealthPanel from "../../components/agriculture/GardenAiHealthPanel";
import { useAuthStore } from "../../stores/authStore";

import { useState } from 'react';
import {
    useQuery,
    useMutation,
    useQueryClient,
} from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import {
    Sprout,
    Leaf,
    CalendarDays,
    AlertTriangle,
    Activity,
} from 'lucide-react';
import { gardenService } from '../../services/gardenService';
import api from '../../services/api';

const localDate = () => {
    const date = new Date();
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
};

function Pagination({ page, setPage, lastPage, t }) {
    return (
        <div className="flex justify-between gap-3">
            <button
                className="account-secondary"
                disabled={page <= 1}
                onClick={() => setPage(page - 1)}
            >
                {t('Previous', 'السابق')}
            </button>

            <span>{page} / {lastPage || 1}</span>

            <button
                className="account-secondary"
                disabled={page >= (lastPage || 1)}
                onClick={() => setPage(page + 1)}
            >
                {t('Next', 'التالي')}
            </button>
        </div>
    );
}

export default function MyGardenPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();
    const userId = useAuthStore(state => state.user?.id);

    const [garden, setGarden] = useState(null);
    const [plant, setPlant] = useState(null);
    const [tab, setTab] = useState('tasks');
    const [gardenPage, setGardenPage] = useState(1);
    const [plantPage, setPlantPage] = useState(1);
    const [recordPage, setRecordPage] = useState(1);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');

    const [gardenName, setGardenName] = useState('');
    const [environment, setEnvironment] = useState('outdoor');
    const [plantName, setPlantName] = useState('');
    const [quantity, setQuantity] = useState(1);
    const [species, setSpecies] = useState('');
    const [speciesSearch, setSpeciesSearch] = useState('');

    const [title, setTitle] = useState('');
    const [taskType, setTaskType] = useState('watering');
    const [date, setDate] = useState(localDate);
    const [repeat, setRepeat] = useState('');
    const [height, setHeight] = useState('');
    const [leaves, setLeaves] = useState('');
    const [symptoms, setSymptoms] = useState('');
    const [severity, setSeverity] = useState('moderate');
    const [notes, setNotes] = useState('');
    const [resolution, setResolution] = useState('');

    const dashboard = useQuery({
        queryKey: ['garden', userId, 'dashboard'],
        queryFn: gardenService.dashboard,
        retry: false,
    });

    const gardens = useQuery({
        queryKey: ['garden', userId, 'gardens', gardenPage],
        queryFn: () => gardenService.gardens(gardenPage),
        enabled: dashboard.isSuccess,
    });

    const plants = useQuery({
        queryKey: ['garden', userId, 'plants', garden, plantPage],
        queryFn: () => gardenService.plants(garden, plantPage),
        enabled: Boolean(garden),
    });

    const records = useQuery({
        queryKey: ['garden', userId, 'records', plant, tab, recordPage],
        queryFn: () => gardenService.records(plant, tab, recordPage),
        enabled: Boolean(plant),
    });

    const linkedHealth = useQuery({
        queryKey: ['garden', 'ai-health-links', userId, plant],
        queryFn: () => gardenService.aiHealthLinks(plant),
        enabled: Boolean(plant) && tab === 'health',
        retry: false,
    });

    const speciesList = useQuery({
        queryKey: ['garden', userId, 'species', speciesSearch],
        enabled: Boolean(garden),
        queryFn: async () => {
            const response = await api.get(
                '/agriculture/encyclopedia',
                { params: { search: speciesSearch } }
            );

            return response.data.data;
        },
    });

    const mutation = useMutation({
        mutationFn: (action) => action(),

        onSuccess: () => {
            setError('');
            setNotice(t('Saved successfully.', 'تم الحفظ بنجاح.'));

            client.invalidateQueries({
                queryKey: ['garden'],
            });
        },

        onError: (exception) => {
            const data = exception.response?.data;

            setNotice('');
            setError(
                Object.values(data?.errors || {}).flat().join(' | ') ||
                data?.message ||
                exception.message
            );
        },
    });

    const run = (action) => {
        setError('');
        setNotice('');
        mutation.mutate(action);
    };

    const activeGarden = gardens.data?.data?.find(
        (row) => row.public_id === garden
    );

    const activePlant = plants.data?.data?.find(
        (row) => row.public_id === plant
    );

    const editable = activeGarden?.status === 'active';
    const plantEditable = editable && activePlant?.status === 'active';

    const selectGarden = (id) => {
        setGarden(id);
        setPlant(null);
        setPlantPage(1);
        setRecordPage(1);
    };

    const selectPlant = (id) => {
        setPlant(id);
        setRecordPage(1);
    };

    const createGarden = (event) => {
        event.preventDefault();

        run(async () => {
            await gardenService.createGarden({
                name: gardenName,
                environment,
            });

            setGardenName('');
            setGardenPage(1);
        });
    };

    const createPlant = (event) => {
        event.preventDefault();

        run(async () => {
            await gardenService.createPlant(garden, {
                name: plantName,
                quantity: Number(quantity),
                plant_species_id: species ? Number(species) : null,
            });

            setPlantName('');
            setSpecies('');
            setQuantity(1);
            setPlantPage(1);
        });
    };

    const createRecord = (event) => {
        event.preventDefault();

        let payload;

        if (tab === 'tasks') {
            payload = {
                title,
                task_type: taskType,
                due_on: date,
                repeat_every_days: repeat ? Number(repeat) : null,
                notes,
            };
        } else if (tab === 'growth') {
            payload = {
                observed_on: date,
                height_cm: height === '' ? null : Number(height),
                leaf_count: leaves === '' ? null : Number(leaves),
                notes,
            };
        } else {
            payload = {
                observed_on: date,
                symptoms,
                severity,
                actions_taken: notes,
            };
        }

        run(async () => {
            await gardenService.createRecord(plant, tab, payload);

            setTitle('');
            setNotes('');
            setHeight('');
            setLeaves('');
            setSymptoms('');
            setRecordPage(1);
        });
    };

    const environments = [
        ['outdoor', 'Outdoor', 'خارجية'],
        ['indoor', 'Indoor', 'داخلية'],
        ['greenhouse', 'Greenhouse', 'بيت بلاستيكي'],
        ['hydroponic', 'Hydroponic', 'زراعة مائية'],
        ['container', 'Container', 'أصص'],
    ];

    const taskTypes = [
        ['watering', 'Watering', 'الري'],
        ['fertilizing', 'Fertilizing', 'التسميد'],
        ['pruning', 'Pruning', 'التقليم'],
        ['inspection', 'Inspection', 'الفحص'],
        ['repotting', 'Repotting', 'تغيير الأصيص'],
        ['harvest', 'Harvest', 'الحصاد'],
        ['other', 'Other', 'أخرى'],
    ];

    return (
        <main
            dir={ar ? 'rtl' : 'ltr'}
            className="mx-auto max-w-7xl space-y-6 px-4 py-10"
        >
<GrowingJourneyNavigation />

            <section className="rounded-3xl bg-green-950 p-10 text-white">
                <Sprout size={44} />
                <h1 className="mt-4 text-4xl font-bold">
                    {t('My Garden', 'حديقتي')}
                </h1>
                <p className="mt-3 text-green-100">
                    {t(
                        'Manage your plants, care schedules and growth observations.',
                        'أدر نباتاتك ومواعيد العناية وملاحظات النمو.'
                    )}
                </p>
            </section>

            {dashboard.isPending && (
                <p>{t('Loading...', 'جاري التحميل...')}</p>
            )}

            {dashboard.isError && (
                <p role="alert" className="account-panel">
                    {dashboard.error?.response?.status === 401
                        ? t('Sign in to manage your garden.', 'سجل الدخول لإدارة حديقتك.')
                        : t('Unable to load your garden.', 'تعذر تحميل الحديقة.')}
                </p>
            )}

            {dashboard.isSuccess && (
                <>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        {[
                            [Sprout, 'gardens', 'Gardens', 'الحدائق'],
                            [Leaf, 'plants', 'Plants', 'النباتات'],
                            [CalendarDays, 'due_today', 'Due today', 'مهام اليوم'],
                            [AlertTriangle, 'overdue', 'Overdue', 'متأخرة'],
                            [Activity, 'open_health_cases', 'Health cases', 'مشاكل صحية'],
                        ].map(([Icon, key, en, arabic]) => (
                            <section key={key} className="account-panel">
                                <Icon size={22} className="text-green-700" />
                                <p>{t(en, arabic)}</p>
                                <strong className="text-3xl">
                                    {dashboard.data[key]}
                                </strong>
                            </section>
                        ))}
                    </div>

                    {error && <p role="alert" className="text-red-600">{error}</p>}
                    {notice && <p role="status" className="text-green-700">{notice}</p>}

                    <section className="account-panel account-stack">
                        <h2 className="text-xl font-bold">
                            {t('Care calendar', 'تقويم العناية')}
                        </h2>

                        {dashboard.data.upcoming_tasks.map((task) => (
                            <div key={task.public_id} className="flex flex-wrap justify-between gap-3 border-b py-2">
                                <span>{task.plant?.name} - {task.title}</span>
                                <strong>{task.due_on}</strong>
                            </div>
                        ))}

                        {!dashboard.data.upcoming_tasks.length && (
                            <p>{t('No pending tasks.', 'لا توجد مهام معلقة.')}</p>
                        )}
                    </section>

                    <section className="account-panel account-stack">
                        <h2 className="text-xl font-bold">
                            {t('My gardens', 'حدائقي')}
                        </h2>

                        <form className="flex flex-wrap gap-3" onSubmit={createGarden}>
                            <input
                                className="account-field"
                                required
                                maxLength={150}
                                value={gardenName}
                                placeholder={t('Garden name', 'اسم الحديقة')}
                                onChange={(event) => setGardenName(event.target.value)}
                            />

                            <select
                                className="account-field"
                                value={environment}
                                onChange={(event) => setEnvironment(event.target.value)}
                            >
                                {environments.map(([value, en, arabic]) => (
                                    <option key={value} value={value}>
                                        {t(en, arabic)}
                                    </option>
                                ))}
                            </select>

                            <button className="account-primary" disabled={mutation.isPending}>
                                {t('Add garden', 'إضافة حديقة')}
                            </button>
                        </form>

                        {gardens.isError && (
                            <p role="alert">{t('Unable to load gardens.', 'تعذر تحميل الحدائق.')}</p>
                        )}

                        <div className="grid gap-3 md:grid-cols-3">
                            {(gardens.data?.data || []).map((row) => (
                                <article key={row.public_id} className="rounded-xl border p-4">
                                    <button
                                        className="font-bold text-green-700"
                                        onClick={() => selectGarden(row.public_id)}
                                    >
                                        {row.name}
                                    </button>

                                    <p>{row.status}</p>
                                    <p>{row.plants_count} {t('plants', 'نباتات')}</p>

                                    {row.status === 'active' && (
                                        <button
                                            className="mt-2 text-sm underline"
                                            disabled={mutation.isPending}
                                            onClick={() => {
                                                if (window.confirm(t('Archive this garden?', 'أرشفة هذه الحديقة؟'))) {
                                                    run(() => gardenService.archiveGarden(row.public_id));
                                                }
                                            }}
                                        >
                                            {t('Archive', 'أرشفة')}
                                        </button>
                                    )}
                                </article>
                            ))}
                        </div>

                        <Pagination
                            page={gardenPage}
                            setPage={(page) => {
                                setGardenPage(page);
                                setGarden(null);
                                setPlant(null);
                            }}
                            lastPage={gardens.data?.last_page}
                            t={t}
                        />
                    </section>

                    {garden && (
                        <section className="account-panel account-stack">
                            <h2 className="text-xl font-bold">
                                {activeGarden?.name} - {t('Plants', 'النباتات')}
                            </h2>

                            {editable && (
                                <form className="account-stack" onSubmit={createPlant}>
                                    <input
                                        className="account-field"
                                        required
                                        maxLength={150}
                                        placeholder={t('Plant name', 'اسم النبات')}
                                        value={plantName}
                                        onChange={(event) => setPlantName(event.target.value)}
                                    />

                                    <label>
                                        {t('Quantity', 'العدد')}
                                        <input
                                            className="account-field"
                                            type="number"
                                            min={1}
                                            max={1000000}
                                            required
                                            value={quantity}
                                            onChange={(event) => setQuantity(event.target.value)}
                                        />
                                    </label>

                                    <input
                                        className="account-field"
                                        placeholder={t('Search encyclopedia', 'البحث في الموسوعة')}
                                        value={speciesSearch}
                                        onChange={(event) => {
                                            setSpeciesSearch(event.target.value);
                                            setSpecies('');
                                        }}
                                    />

                                    <select
                                        className="account-field"
                                        value={species}
                                        onChange={(event) => setSpecies(event.target.value)}
                                    >
                                        <option value="">
                                            {t('Unspecified species', 'نوع غير محدد')}
                                        </option>

                                        {(speciesList.data?.data || []).map((row) => (
                                            <option key={row.public_id} value={row.id}>
                                                {ar ? row.name_ar : row.name_en}
                                            </option>
                                        ))}
                                    </select>

                                    <button className="account-primary" disabled={mutation.isPending}>
                                        {t('Add plant', 'إضافة نبات')}
                                    </button>
                                </form>
                            )}

                            {plants.isError && (
                                <p role="alert">{t('Unable to load plants.', 'تعذر تحميل النباتات.')}</p>
                            )}

                            {(plants.data?.data || []).map((row) => (
                                <article key={row.public_id} className="flex flex-wrap justify-between gap-3 rounded-xl border p-4">
                                    <button
                                        className="font-semibold"
                                        onClick={() => selectPlant(row.public_id)}
                                    >
                                        {row.name} - {row.quantity}
                                    </button>

                                    <span>{row.status}</span>

                                    {editable && row.status === 'active' && (
                                        <button
                                            className="account-secondary"
                                            disabled={mutation.isPending}
                                            onClick={() => {
                                                if (window.confirm(t('Archive this plant?', 'أرشفة هذا النبات؟'))) {
                                                    run(() => gardenService.archivePlant(row.public_id));
                                                }
                                            }}
                                        >
                                            {t('Archive', 'أرشفة')}
                                        </button>
                                    )}
                                </article>
                            ))}

                            <Pagination
                                page={plantPage}
                                setPage={(page) => {
                                    setPlantPage(page);
                                    setPlant(null);
                                }}
                                lastPage={plants.data?.last_page}
                                t={t}
                            />
                        </section>
                    )}

                    {plant && (
                        <section className="account-panel account-stack">
                            <h2 className="text-xl font-bold">{activePlant?.name}</h2>
                            <GardenPlanPanel key={plant} plant={plant} editable={plantEditable} speciesId={activePlant?.plant_species_id} ar={ar} />

                            <div className="flex flex-wrap gap-3">
                                {[
                                    ['tasks', 'Care tasks', 'مهام العناية'],
                                    ['growth', 'Growth logs', 'سجلات النمو'],
                                    ['health', 'Plant health', 'صحة النبات'],
                                ].map(([key, en, arabic]) => (
                                    <button
                                        key={key}
                                        className={tab === key ? 'account-primary' : 'account-secondary'}
                                        onClick={() => {
                                            setTab(key);
                                            setRecordPage(1);
                                            setNotes('');
                                            setDate(localDate());
                                        }}
                                    >
                                        {t(en, arabic)}
                                    </button>
                                ))}
                            </div>

                            {plantEditable && (
                                <form className="account-stack" onSubmit={createRecord}>
                                    <input
                                        className="account-field"
                                        type="date"
                                        required
                                        value={date}
                                        onChange={(event) => setDate(event.target.value)}
                                    />

                                    {tab === 'tasks' && (
                                        <>
                                            <input
                                                className="account-field"
                                                required
                                                maxLength={150}
                                                placeholder={t('Task title', 'عنوان المهمة')}
                                                value={title}
                                                onChange={(event) => setTitle(event.target.value)}
                                            />

                                            <select
                                                className="account-field"
                                                value={taskType}
                                                onChange={(event) => setTaskType(event.target.value)}
                                            >
                                                {taskTypes.map(([key, en, arabic]) => (
                                                    <option key={key} value={key}>{t(en, arabic)}</option>
                                                ))}
                                            </select>

                                            <label>
                                                {t('Repeat every N days (optional)', 'التكرار كل عدد من الأيام (اختياري)')}
                                                <input
                                                    className="account-field"
                                                    type="number"
                                                    min={1}
                                                    max={365}
                                                    value={repeat}
                                                    onChange={(event) => setRepeat(event.target.value)}
                                                />
                                            </label>
                                        </>
                                    )}

                                    {tab === 'growth' && (
                                        <>
                                            <input
                                                className="account-field"
                                                type="number"
                                                min={0}
                                                step="0.01"
                                                placeholder={t('Height in cm', 'الطول بالسنتيمتر')}
                                                value={height}
                                                onChange={(event) => setHeight(event.target.value)}
                                            />

                                            <input
                                                className="account-field"
                                                type="number"
                                                min={0}
                                                placeholder={t('Leaf count', 'عدد الأوراق')}
                                                value={leaves}
                                                onChange={(event) => setLeaves(event.target.value)}
                                            />
                                        </>
                                    )}

                                    {tab === 'health' && (
                                        <>
                                            <textarea
                                                className="account-field"
                                                required
                                                maxLength={5000}
                                                placeholder={t('Observed symptoms', 'الأعراض الملاحظة')}
                                                value={symptoms}
                                                onChange={(event) => setSymptoms(event.target.value)}
                                            />

                                            <select
                                                className="account-field"
                                                value={severity}
                                                onChange={(event) => setSeverity(event.target.value)}
                                            >
                                                {[
                                                    ['low', 'Low', 'خفيفة'],
                                                    ['moderate', 'Moderate', 'متوسطة'],
                                                    ['high', 'High', 'مرتفعة'],
                                                    ['critical', 'Critical', 'حرجة'],
                                                ].map(([key, en, arabic]) => (
                                                    <option key={key} value={key}>{t(en, arabic)}</option>
                                                ))}
                                            </select>
                                        </>
                                    )}

                                    <textarea
                                        className="account-field"
                                        maxLength={5000}
                                        placeholder={t('Notes or actions taken', 'الملاحظات أو الإجراءات المتخذة')}
                                        value={notes}
                                        onChange={(event) => setNotes(event.target.value)}
                                    />

                                    <button className="account-primary" disabled={mutation.isPending}>
                                        {t('Save record', 'حفظ السجل')}
                                    </button>
                                </form>
                            )}

                            {records.isError && (
                                <p role="alert">{t('Unable to load records.', 'تعذر تحميل السجلات.')}</p>
                            )}

                            {tab === 'health' && <GardenAiHealthPanel key={plant} plant={plant} editable={plantEditable} ar={ar} />}

                            {tab === 'health' && plantEditable && (
                                <input
                                    className="account-field"
                                    placeholder={t('Resolution notes', 'ملاحظات معالجة المشكلة')}
                                    value={resolution}
                                    onChange={(event) => setResolution(event.target.value)}
                                />
                            )}

                            {(records.data?.data || []).map((row) => (
                                <article key={row.public_id} className="rounded-xl border p-4 space-y-2">
                                    <strong>{row.title || row.symptoms || row.observed_on}</strong>
                                    {tab === 'health' && linkedHealth.data?.some(link => link.health_public_id === row.public_id) && (
                                        <p className="font-semibold">{t('Linked preliminary AI assessment — not a confirmed diagnosis.', 'مرتبط بتقييم ذكاء اصطناعي أولي — وليس تشخيصاً مؤكداً.')}</p>
                                    )}
                                    <p>{row.due_on || row.observed_on}</p>
                                    <p>{row.status || row.growth_stage}</p>
                                    <p>{row.notes || row.actions_taken}</p>

                                    {row.height_cm != null && <p>{row.height_cm} cm</p>}
                                    {row.leaf_count != null && <p>{t('Leaves', 'الأوراق')}: {row.leaf_count}</p>}
                                    {row.severity && <p>{t('Severity', 'الشدة')}: {row.severity}</p>}

                                    {plantEditable && tab === 'tasks' && row.status === 'pending' && (
                                        <div className="flex flex-wrap gap-3">
                                            <button
                                                className="account-primary"
                                                disabled={mutation.isPending}
                                                onClick={() => run(() =>
                                                    gardenService.completeTask(plant, row.public_id)
                                                )}
                                            >
                                                {t('Complete', 'إكمال')}
                                            </button>

                                            <button
                                                className="account-secondary"
                                                disabled={mutation.isPending}
                                                onClick={() => run(() =>
                                                    gardenService.cancelTask(plant, row.public_id)
                                                )}
                                            >
                                                {t('Cancel', 'إلغاء')}
                                            </button>
                                        </div>
                                    )}

                                    {plantEditable && tab === 'health' && row.status === 'open' && (
                                        <button
                                            className="account-primary"
                                            disabled={!resolution.trim() || mutation.isPending}
                                            onClick={() => run(async () => {
                                                await gardenService.resolveHealth(
                                                    plant,
                                                    row.public_id,
                                                    { actions_taken: resolution }
                                                );

                                                setResolution('');
                                            })}
                                        >
                                            {t('Mark resolved', 'تسجيل معالجة المشكلة')}
                                        </button>
                                    )}
                                </article>
                            ))}

                            <Pagination
                                page={recordPage}
                                setPage={setRecordPage}
                                lastPage={records.data?.last_page}
                                t={t}
                            />
                        </section>
                    )}
                </>
            )}
        
                <AgriculturalJourney current="garden" />
</main>
    );
}