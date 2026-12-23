import AppointmentWorkspace from "../../components/agriculture/AppointmentWorkspace";
import ServiceExecutionPanel from "../../components/agriculture/ServiceExecutionPanel";
import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Sprout, Tractor } from 'lucide-react';
import { useAuthStore } from '../../stores/authStore';
import { agriculturalServicesService as api } from '../../services/agriculturalServicesService';

import {
    ServiceForm,
    RecordList,
    PageControls,
    MutationError,
} from '../../components/agriculture/ServiceWorkspace';

import {
    serviceTypes,
    propagationMethods,
    requestActions,
    nurseryActions,
    nextStage,
    dateOnly,
} from '../../components/agriculture/serviceWorkflow';

export default function AdminAgriculturalOperationsPage({ nursery = false }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;
    const user = useAuthStore(state => state.user);

    if (!user?.roles?.includes('super_admin')) {
        return <p>{t('Access denied.', 'غير مصرح بالوصول.')}</p>;
    }

    return (
        <Workspace
            key={`${user.id}-${nursery}`}
            user={user}
            nursery={nursery}
            t={t}
            ar={ar}
        />
    );
}

function Workspace({ user, nursery, t, ar }) {
    const client = useQueryClient();

    const [tab, setTab] = useState(nursery ? 'batches' : 'catalog');
    const [page, setPage] = useState(1);
    const [detail, setDetail] = useState(null);
    const [form, setForm] = useState(null);
    const [eventPage, setEventPage] = useState(1);

    const prefix = ['admin-agricultural-operations', user.id];

    const list = useQuery({
        queryKey: [...prefix, tab, page],
        queryFn: () => ({
            catalog: api.adminCatalog,
            requests: api.adminRequests,
            batches: api.batches,
        })[tab](page),
        gcTime: 0,
        retry: false,
    });

    const details = useQuery({
        queryKey: [...prefix, 'details', tab, detail, eventPage],
        queryFn: () => nursery
            ? api.batchDetails(detail, eventPage)
            : api.adminDetails(detail),
        enabled: Boolean(detail),
        gcTime: 0,
        retry: false,
    });

    const mutation = useMutation({
        mutationFn: ({ method, args }) => api[method](...args),

        onSuccess: async () => {
            setForm(null);
            await client.invalidateQueries({ queryKey: prefix });
        },
    });

    function openForm(value) {
        mutation.reset();
        setForm(value);
    }

    function changeTab(value) {
        setTab(value);
        setPage(1);
        setDetail(null);
        setForm(null);
        mutation.reset();
    }

    function openDetail(id) {
        setDetail(id);
        setEventPage(1);
        setForm(null);
        mutation.reset();
    }

    const field = (key, en, arabic, extra = {}) => ({
        key,
        label: t(en, arabic),
        required: true,
        ...extra,
    });

    const catalogFields = [
        field('organization_id', 'Organization ID', 'رقم المؤسسة', {
            type: 'number', min: 1, step: 1,
            readOnly: Boolean(form?.record),
        }),
        field('name_ar', 'Arabic name', 'الاسم بالعربية', { maxLength: 150 }),
        field('name_en', 'English name', 'الاسم بالإنجليزية', { maxLength: 150 }),
        field('description_ar', 'Arabic description', 'الوصف بالعربية', {
            type: 'textarea', required: false, maxLength: 10000,
        }),
        field('description_en', 'English description', 'الوصف بالإنجليزية', {
            type: 'textarea', required: false, maxLength: 10000,
        }),
        field('service_type', 'Service type', 'نوع الخدمة', {
            type: 'select', options: serviceTypes,
        }),
        field('is_active', 'Active', 'نشط', {
            type: 'checkbox', default: true, required: false,
        }),
    ];

    const batchFields = [
        field('organization_id', 'Organization ID', 'رقم المؤسسة', {
            type: 'number', min: 1, step: 1,
        }),
        field('plant_species_id', 'Published plant species ID', 'رقم النبات المنشور', {
            type: 'number', min: 1, step: 1,
        }),
        field('reference', 'Batch reference', 'مرجع الدفعة', { maxLength: 80 }),
        field('propagation_method', 'Propagation method', 'طريقة الإكثار', {
            type: 'select', options: propagationMethods,
        }),
        field('initial_quantity', 'Initial quantity', 'الكمية الأولية', {
            type: 'number', min: 1, max: 10000000, step: 1,
        }),
        field('started_on', 'Start date', 'تاريخ البداية', { type: 'date' }),
        field('expected_ready_on', 'Expected ready date', 'تاريخ الجاهزية المتوقع', {
            type: 'date', required: false,
        }),
        field('notes', 'Notes', 'ملاحظات', {
            type: 'textarea', required: false, maxLength: 5000,
        }),
    ];

    const quoteFields = [
        field('amount', 'Amount', 'المبلغ', {
            type: 'number', min: 0.001, max: 999999999999, step: 0.001,
        }),
        field('currency_code', 'Currency code', 'رمز العملة', {
            default: 'JOD', pattern: '[A-Z]{3}',
        }),
        field('scope', 'Scope of work', 'نطاق العمل', {
            type: 'textarea', maxLength: 10000,
        }),
        field('valid_until', 'Valid until', 'صالح حتى', { type: 'date' }),
    ];

    const batch = details.data?.batch;

    const eventFields = [
        ...(form?.action === 'loss' ? [
            field('quantity', 'Lost quantity', 'الكمية المفقودة', {
                type: 'number',
                min: 1,
                max: details.data?.remaining_quantity,
                step: 1,
            }),
        ] : []),

        field('notes', 'Event notes', 'ملاحظات الحدث', {
            type: 'textarea', maxLength: 5000,
        }),
    ];

    const activeFields = ({
        catalog: catalogFields,
        batch: batchFields,
        quote: quoteFields,
        schedule: [
            field('scheduled_date', 'Scheduled date', 'تاريخ التنفيذ', {
                type: 'date',
            }),
        ],
        event: eventFields,
    })[form?.type] || [];

    function submit(payload) {
        if (form.type === 'catalog') {
            mutation.mutate({
                method: form.record ? 'updateService' : 'createService',
                args: form.record
                    ? [form.record.public_id, payload]
                    : [payload],
            });
        } else if (form.type === 'batch') {
            mutation.mutate({
                method: 'createBatch',
                args: [payload],
            });
        } else if (form.type === 'quote') {
            mutation.mutate({
                method: 'quote',
                args: [detail, payload],
            });
        } else if (form.type === 'schedule') {
            mutation.mutate({
                method: 'transition',
                args: [detail, { action: 'schedule', ...payload }],
            });
        } else if (form.type === 'event') {
            mutation.mutate({
                method: 'event',
                args: [detail, {
                    ...payload,
                    event_type: form.action,
                    request_key: form.requestKey,
                    ...(form.action === 'stage_change'
                        ? { stage: form.stage }
                        : {}),
                }],
            });
        }
    }

    function action(value) {
        if (value === 'quote' || value === 'schedule') {
            openForm({ type: value });
            return;
        }

        if (window.confirm(t(`Confirm ${value}?`, 'تأكيد العملية؟'))) {
            mutation.mutate({
                method: 'transition',
                args: [detail, { action: value }],
            });
        }
    }

    const Icon = nursery ? Sprout : Tractor;

    return (
        <main dir={ar ? 'rtl' : 'ltr'} className="account-stack">
            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <Icon size={40} />

                <h1 className="mt-4 text-3xl font-bold">
                    {nursery
                        ? t('Nursery production', 'إنتاج المشاتل')
                        : t('Agricultural operations', 'العمليات الزراعية')}
                </h1>
            </header>

            <div className="flex flex-wrap gap-3">
                {!nursery && (
                    <>
                        <button className="account-secondary" disabled={mutation.isPending} onClick={() => changeTab('catalog')}>
                            {t('Catalog', 'دليل الخدمات')}
                        </button>

                        <button className="account-secondary" disabled={mutation.isPending} onClick={() => changeTab('requests')}>
                            {t('Requests', 'الطلبات')}
                        </button>
                    </>
                )}

                {tab !== 'requests' && (
                    <button
                        className="account-primary"
                        disabled={mutation.isPending}
                        onClick={() => openForm({
                            type: nursery ? 'batch' : 'catalog',
                        })}
                    >
                        {nursery
                            ? t('Create production batch', 'إنشاء دفعة إنتاج')
                            : t('Create service', 'إنشاء خدمة')}
                    </button>
                )}
            </div>

            <MutationError mutation={mutation} t={t} />

            {mutation.isSuccess && (
                <p className="text-green-700">
                    {t('Operation completed.', 'تم تنفيذ العملية.')}
                </p>
            )}

            <RecordList query={list} t={t} render={record => (
                <>
                    <h2 className="text-xl font-bold">
                        {record.reference ||
                            (ar ? record.name_ar : record.name_en) ||
                            record.public_id}
                    </h2>

                    <p>{record.description || record.service_type || record.stage}</p>

                    <p className="text-sm">
                        {record.status ||
                            (record.is_active ? t('Active', 'نشط') : t('Inactive', 'غير نشط'))}
                    </p>

                    {nursery && (
                        <p>
                            {t('Remaining plants', 'النباتات المتبقية')}:
                            {' '}{Number(record.initial_quantity) - Number(record.lost_quantity)}
                        </p>
                    )}

                    <button
                        className="account-secondary"
                        disabled={mutation.isPending}
                        onClick={() => tab === 'catalog'
                            ? openForm({
                                type: 'catalog',
                                record: {
                                    ...record,
                                    is_active: Boolean(record.is_active),
                                },
                            })
                            : openDetail(record.public_id)}
                    >
                        {tab === 'catalog'
                            ? t('Edit', 'تعديل')
                            : t('View details', 'عرض التفاصيل')}
                    </button>
                </>
            )} />

            <PageControls data={list.data} page={page} setPage={setPage} t={t} />

            {detail && details.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

            {details.isError && (
                <p role="alert">{t('Unable to load details.', 'تعذر تحميل التفاصيل.')}</p>
            )}

            {detail && details.data && !nursery && (
                <section className="account-panel account-stack">
                    <h2 className="text-xl font-bold">
                        {ar ? details.data.service.name_ar : details.data.service.name_en}
                    </h2>

                    <p>{details.data.request.description}</p>
                    <p>{details.data.request.status}</p>
                    <p>{details.data.request.region}</p>

                    <AppointmentWorkspace
                        key={detail}
                        scope="admin"
                        requestId={detail}
                        requestStatus={details.data.request.status}
                    />

                    <ServiceExecutionPanel
                        key={detail}
                        data={details.data}
                        ar={ar}
                        admin
                        user={user}
                    />

                    {(details.data.quotes || []).map(quote => (
                        <article key={quote.public_id} className="rounded-xl border p-4">
                            <p className="font-bold">{quote.amount} {quote.currency_code}</p>
                            <p>{quote.scope}</p>
                            <p>{quote.status}</p>
                            <p>{dateOnly(quote.valid_until)}</p>
                        </article>
                    ))}

                    <div className="flex flex-wrap gap-3">
                        {requestActions(details.data.request.status, true).map(value => (
                            <button
                                key={value}
                                className="account-primary"
                                disabled={mutation.isPending}
                                onClick={() => action(value)}
                            >
                                {({
                                    quote: t('Create quotation', 'إنشاء عرض سعر'),
                                    schedule: t('Schedule', 'جدولة'),
                                    start: t('Start', 'بدء التنفيذ'),
                                    complete: t('Complete', 'إكمال'),
                                })[value]}
                            </button>
                        ))}
                    </div>
                </section>
            )}

            {detail && batch && nursery && (
                <section className="account-panel account-stack">
                    <h2 className="text-xl font-bold">{batch.reference}</h2>

                    <div className="grid gap-3 md:grid-cols-3">
                        <p>{t('Initial', 'الكمية الأولية')}: {batch.initial_quantity}</p>
                        <p>{t('Lost', 'الفاقد')}: {batch.lost_quantity}</p>
                        <p>{t('Remaining', 'المتبقي')}: {details.data.remaining_quantity}</p>
                    </div>

                    <p>{t('Stage', 'المرحلة')}: {batch.stage}</p>
                    <p>{t('Status', 'الحالة')}: {batch.status}</p>

                    <div className="flex flex-wrap gap-3">
                        {nurseryActions(batch).map(value => (
                            <button
                                key={value}
                                className="account-secondary"
                                disabled={mutation.isPending}
                                onClick={() => openForm({
                                    type: 'event',
                                    action: value,
                                    stage: nextStage(batch.stage),
                                    requestKey: crypto.randomUUID(),
                                })}
                            >
                                {({
                                    loss: t('Record loss', 'تسجيل فاقد'),
                                    observation: t('Observation', 'تسجيل ملاحظة'),
                                    stage_change: t('Next stage', 'المرحلة التالية'),
                                    close: t('Close batch', 'إغلاق الدفعة'),
                                })[value]}
                            </button>
                        ))}
                    </div>

                    <h3 className="font-bold">{t('Event history', 'سجل الأحداث')}</h3>

                    {(details.data.events?.data || []).map(event => (
                        <article key={event.id} className="rounded-xl border p-4">
                            <p className="font-semibold">{event.event_type}</p>
                            <p>{event.notes}</p>
                            {event.quantity !== null && <p>{event.quantity}</p>}
                            {event.stage && <p>{event.stage}</p>}
                            <p>{event.created_at}</p>
                        </article>
                    ))}

                    <PageControls
                        data={details.data.events}
                        page={eventPage}
                        setPage={setEventPage}
                        t={t}
                    />
                </section>
            )}

            {form && (
                <section className="account-stack">
                    <h2 className="text-xl font-bold">
                        {t('Operation details', 'تفاصيل العملية')}
                    </h2>

                    {form.action === 'stage_change' && (
                        <p>{t('Next stage', 'المرحلة التالية')}: {form.stage}</p>
                    )}

                    <ServiceForm
                        key={`${form.type}-${form.record?.public_id || detail || 'new'}-${form.requestKey || ''}`}
                        fields={activeFields}
                        initial={form.record || {}}
                        pending={mutation.isPending}
                        label={t('Save', 'حفظ')}
                        onSubmit={submit}
                    />

                    <button
                        className="account-secondary"
                        disabled={mutation.isPending}
                        onClick={() => setForm(null)}
                    >
                        {t('Cancel', 'إلغاء')}
                    </button>
                </section>
            )}
        </main>
    );
}