import DeliveryHistoryPanel from "../../components/admin/DeliveryHistoryPanel";
import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Settings, Plus, RefreshCw } from 'lucide-react';
import { operationsService } from '../../services/operationsService';
import ResourceForm from '../../components/agriculture/ResourceForm';
import {
    resources,
    resourceFields,
    availableActions,
} from '../../components/operations/operationsConfig';

export default function AdminOperationsPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();
    const [resource, setResource] = useState('plans');
    const [page, setPage] = useState(1);
    const [creating, setCreating] = useState(false);
    const [selectedPlan, setSelectedPlan] = useState(null);

    const currencies = useQuery({
        queryKey: ['operations-currencies'],
        queryFn: operationsService.currencies,
    });

    const records = useQuery({
        queryKey: ['admin-operations', resource, page],
        queryFn: () => operationsService.adminList(resource, page),
        retry: false,
        gcTime: 0,
    });

    const mutation = useMutation({
        mutationFn: ({ action, payload, id, status }) => {
            if (action === 'feature') {
                return operationsService.feature(id, payload);
            }

            if (action === 'transition') {
                return operationsService.transition(resource, id, status);
            }

            return operationsService.create(resource, payload);
        },

        onSuccess: () => {
            client.invalidateQueries({
                queryKey: ['admin-operations'],
            });

            setCreating(false);
            setSelectedPlan(null);
        },
    });

    const fields = resourceFields(resource, ar, currencies.data || []);

    function changeResource(next) {
        setResource(next);
        setPage(1);
        setCreating(false);
        setSelectedPlan(null);
        mutation.reset();
    }

    function transition(record, status) {
        if (!window.confirm(t(
            `Change status to ${status}?`,
            `تغيير الحالة إلى ${status}؟`
        ))) return;

        mutation.mutate({
            action: 'transition',
            id: record.public_id,
            status,
        });
    }

    const current = resources.find(item => item[0] === resource);

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <Settings size={38} />

                <h1 className="mt-4 text-3xl font-bold">
                    {t('Operations Center', 'مركز إدارة العمليات')}
                </h1>

                <p className="mt-2 text-green-100">
                    {t(
                        'Subscriptions, logistics and agricultural equipment.',
                        'إدارة الاشتراكات والنقل والمعدات الزراعية.'
                    )}
                </p>
            </header>

            <section className="account-panel flex flex-wrap gap-2">
                {resources.map(([key, en, arabic]) => (
                    <button
                        key={key}
                        disabled={mutation.isPending}
                        className={resource === key
                            ? 'account-primary'
                            : 'account-secondary'}
                        onClick={() => changeResource(key)}
                    >
                        {t(en, arabic)}
                    </button>
                ))}
            </section>

            <section className="account-panel account-stack">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-bold">
                        {t(current[1], current[2])}
                    </h2>

                    <div className="flex gap-2">
                        <button
                            className="account-secondary"
                            aria-label={t('Refresh records', 'تحديث السجلات')}
                            onClick={() => records.refetch()}
                        >
                            <RefreshCw size={16} />
                        </button>

                        {fields.length > 0 && (
                            <button
                                className="account-primary"
                                disabled={mutation.isPending}
                                onClick={() => setCreating(!creating)}
                            >
                                <Plus size={16} />
                                {t('Create', 'إضافة')}
                            </button>
                        )}
                    </div>
                </div>

                {mutation.isError && (
                    <div role="alert" className="rounded border border-red-300 p-3 text-red-700">
                        {mutation.error?.response?.data?.message ||
                            t('Operation failed.', 'فشلت العملية.')}

                        {Object.values(
                            mutation.error?.response?.data?.errors || {}
                        ).flat().map((message, index) => (
                            <p key={index}>{message}</p>
                        ))}
                    </div>
                )}

                {mutation.isSuccess && (
                    <p role="status" className="text-green-700">
                        {t('Operation completed.', 'تمت العملية بنجاح.')}
                    </p>
                )}

                {creating && (
                    <ResourceForm
                        key={resource}
                        fields={fields}
                        pending={mutation.isPending}
                        label={t('Save', 'حفظ')}
                        onSubmit={payload => mutation.mutate({
                            action: 'create',
                            payload,
                        })}
                    />
                )}

                {selectedPlan && (
                    <div className="rounded-xl border p-4">
                        <h3 className="mb-4 font-bold">
                            {t('Add or update plan feature', 'إضافة أو تعديل ميزة الاشتراك')}
                        </h3>

                        <ResourceForm
                            key={selectedPlan}
                            fields={[
                                {
                                    key: 'feature_code',
                                    label: t('Feature code', 'رمز الميزة'),
                                    type: 'text',
                                },
                                {
                                    key: 'feature_limit',
                                    label: t('Feature limit', 'حد الاستخدام'),
                                    type: 'number',
                                },
                            ]}
                            pending={mutation.isPending}
                            label={t('Save feature', 'حفظ الميزة')}
                            onSubmit={payload => mutation.mutate({
                                action: 'feature',
                                id: selectedPlan,
                                payload,
                            })}
                        />
                    </div>
                )}

                {records.isPending && (
                    <p>{t('Loading...', 'جاري التحميل...')}</p>
                )}

                {records.isError && (
                    <p role="alert">
                        {t('Unable to load records.', 'تعذر تحميل السجلات.')}
                    </p>
                )}

                {(records.data?.data || []).map(record => (
                    <article key={record.public_id} className="rounded-xl border p-4">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 className="font-bold">
                                    {(ar ? record.name_ar : record.name_en) ||
                                        record.registration_number ||
                                        record.public_id}
                                </h3>

                                <p className="text-sm opacity-70">
                                    ID: {record.id}
                                </p>
                            </div>

                            <span className="rounded-full border px-3 py-1 text-sm">
                                {record.status ||
                                    (record.is_active ? 'active' : 'inactive')}
                            </span>
                        </div>

                        <dl className="mt-4 grid gap-3 text-sm md:grid-cols-3">
                            {Object.entries(record)
                                .filter(([key, value]) =>
                                    ![
                                        'id', 'public_id', 'name_ar', 'name_en',
                                        'status', 'request_key', 'features_snapshot',
                                        'created_at', 'updated_at',
                                    ].includes(key) &&
                                    value !== null &&
                                    typeof value !== 'object'
                                )
                                .map(([key, value]) => (
                                    <div key={key}>
                                        <dt className="opacity-60">
                                            {key.replaceAll('_', ' ')}
                                        </dt>
                                        <dd className="break-words font-medium">
                                            {String(value)}
                                        </dd>
                                    </div>
                                ))}
                        </dl>

                        <div className="mt-4 flex flex-wrap gap-2">
                            {availableActions(resource, record).map(status => (
                                <button
                                    key={status}
                                    className="account-secondary"
                                    disabled={mutation.isPending}
                                    onClick={() => transition(record, status)}
                                >
                                    {status.replaceAll('_', ' ')}
                                </button>
                            ))}

                            {resource === 'plans' && (
                                <button
                                    className="account-secondary"
                                    disabled={mutation.isPending}
                                    onClick={() => setSelectedPlan(record.public_id)}
                                >
                                    {t('Manage features', 'إدارة المزايا')}
                                </button>
                            )}
                        </div>
                    </article>
                ))}

                {records.isSuccess && !records.data?.data?.length && (
                    <p>{t('No records yet.', 'لا توجد سجلات بعد.')}</p>
                )}

                <div className="flex items-center justify-between">
                    <button
                        className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(page - 1)}
                    >
                        {t('Previous', 'السابق')}
                    </button>

                    <span>{page} / {records.data?.last_page || 1}</span>

                    <button
                        className="account-secondary"
                        disabled={page >= (records.data?.last_page || 1)}
                        onClick={() => setPage(page + 1)}
                    >
                        {t('Next', 'التالي')}
                    </button>
                </div>
            </section>
        
            {resource === 'deliveries' && (
                <DeliveryHistoryPanel />
            )}
</main>
    );
}