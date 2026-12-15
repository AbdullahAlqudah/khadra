import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Leaf, Plus } from 'lucide-react';
import ResourceForm from '../../components/agriculture/ResourceForm';
import { platformService } from '../../services/platformService';
import {
    resources, fieldsFor, actionsFor, editable,
} from '../../components/platform/platformConfig';

export default function AdminPlatformPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();

    const [resource, setResource] = useState('initiatives');
    const [page, setPage] = useState(1);
    const [form, setForm] = useState(null);
    const [reportParams, setReportParams] = useState(null);

    const options = useQuery({
        queryKey: ['platform-options'],
        queryFn: platformService.options,
        gcTime: 0,
    });

    const records = useQuery({
        queryKey: ['platform-records', resource, page],
        queryFn: () => platformService.list(resource, page),
        enabled: resource !== 'report',
        gcTime: 0,
        retry: false,
    });

    const report = useQuery({
        queryKey: ['platform-report', reportParams],
        queryFn: () => platformService.report(reportParams),
        enabled: resource === 'report' && Boolean(reportParams),
        gcTime: 0,
    });

    const mutation = useMutation({
        mutationFn: ({ action, id, payload, status }) => {
            if (action === 'transition') {
                return platformService.transition(resource, id, status);
            }

            if (action === 'update') {
                return platformService.update(resource, id, payload);
            }

            return platformService.create(resource, payload);
        },

        onSuccess: () => {
            client.invalidateQueries({ queryKey: ['platform-records'] });
            client.invalidateQueries({ queryKey: ['platform-options'] });
            client.invalidateQueries({ queryKey: ['platform-report'] });
            setForm(null);
        },
    });

    const current = resources.find(([key]) => key === resource);

    const fields = fieldsFor(resource, ar, options.data);

    function changeResource(next) {
        setResource(next);
        setPage(1);
        setForm(null);
        setReportParams(null);
        mutation.reset();
    }

    function submit(payload) {
        mutation.mutate({
            action: form?.public_id ? 'update' : 'create',
            id: form?.public_id,
            payload,
        });
    }

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <Leaf size={42} />
                <h1 className="mt-4 text-3xl font-bold">
                    {t('Platform & Sustainability', 'إدارة المنصة والاستدامة')}
                </h1>
                <p className="mt-2 text-green-100">
                    {t(
                        'Corporate initiatives, environmental performance and content.',
                        'المبادرات المؤسسية والأداء البيئي وإدارة المحتوى.'
                    )}
                </p>
            </header>

            <nav className="account-panel flex flex-wrap gap-2">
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
            </nav>

            <section className="account-panel account-stack">
                <div className="flex justify-between gap-3">
                    <h2 className="text-xl font-bold">
                        {t(current[1], current[2])}
                    </h2>

                    {resource !== 'report' && (
                        <button
                            className="account-primary"
                            disabled={mutation.isPending || options.isPending}
                            onClick={() => setForm(form ? null : {})}
                        >
                            <Plus size={16} />
                            {t('Create', 'إضافة')}
                        </button>
                    )}
                </div>

                {options.isError && (
                    <p role="alert">
                        {t('Unable to load options.', 'تعذر تحميل الخيارات.')}
                    </p>
                )}

                {mutation.isError && (
                    <div role="alert" className="rounded border border-red-300 p-3 text-red-700">
                        {mutation.error?.response?.data?.message ||
                            t('Operation failed.', 'فشلت العملية.')}

                        {Object.values(
                            mutation.error?.response?.data?.errors || {}
                        ).flat().map((error, index) => (
                            <p key={index}>{error}</p>
                        ))}
                    </div>
                )}

                {mutation.isSuccess && (
                    <p role="status" className="text-green-700">
                        {t('Saved successfully.', 'تم الحفظ بنجاح.')}
                    </p>
                )}

                {resource === 'report' ? (
                    <>
                        <ResourceForm
                            key="report"
                            fields={fields}
                            pending={report.isFetching}
                            label={t('Generate report', 'إنشاء التقرير')}
                            onSubmit={setReportParams}
                        />

                        {report.isError && (
                            <p role="alert">
                                {t('Report failed.', 'تعذر إنشاء التقرير.')}
                            </p>
                        )}

                        <div className="grid gap-4 md:grid-cols-3">
                            {(report.data?.totals || []).map(metric => (
                                <article key={metric.id} className="rounded-xl border p-5">
                                    <p>{ar ? metric.name_ar : metric.name_en}</p>
                                    <p className="mt-2 text-2xl font-bold text-green-700">
                                        {metric.total} {metric.unit}
                                    </p>
                                    <p className="text-sm opacity-70">
                                        {metric.record_count} {t('verified records', 'قياسات معتمدة')}
                                    </p>
                                </article>
                            ))}
                        </div>

                        {(report.data?.targets?.data || []).map(target => (
                            <article key={target.public_id} className="rounded-xl border p-4">
                                <h3 className="font-bold">
                                    {ar ? target.name_ar : target.name_en}
                                </h3>

                                <p>{target.starts_on} - {target.ends_on}</p>

                                <p>
                                    {t('Actual', 'الفعلي')}: {target.actual_value} {target.unit}
                                </p>

                                <p>
                                    {t('Target', 'المستهدف')}: {target.target_value} {target.unit}
                                </p>

                                <p>{target.assessment.replaceAll('_', ' ')}</p>
                            </article>
                        ))}

                        {report.isSuccess && (
                            <p className="text-sm opacity-70">
                                {t(
                                    'Only verified records are included. Missing measurements are not treated as zero consumption.',
                                    'التقرير يعتمد القياسات المعتمدة فقط، ولا يعتبر القياسات المفقودة استهلاكاً صفرياً.'
                                )}
                            </p>
                        )}
                    </>
                ) : (
                    <>
                        {form && (
                            <ResourceForm
                                key={`${resource}-${form.public_id || 'new'}`}
                                fields={fields}
                                initial={form}
                                pending={mutation.isPending}
                                label={t('Save', 'حفظ')}
                                onSubmit={submit}
                            />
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
                                <div className="flex flex-wrap justify-between gap-3">
                                    <h3 className="font-bold">
                                        {(ar ? record.name_ar : record.name_en) ||
                                            (ar ? record.title_ar : record.title_en) ||
                                            (ar ? record.question_ar : record.question_en) ||
                                            record.title ||
                                            record.public_id}
                                    </h3>

                                    <span className="rounded-full border px-3 py-1 text-sm">
                                        {record.status ||
                                            (record.is_active ? 'active' : 'inactive')}
                                    </span>
                                </div>

                                <dl className="mt-4 grid gap-3 text-sm md:grid-cols-2">
                                    {Object.entries(record)
                                        .filter(([key, value]) =>
                                            ![
                                                'created_at', 'updated_at',
                                                'public_id', 'status',
                                            ].includes(key) &&
                                            value !== null &&
                                            typeof value !== 'object'
                                        )
                                        .map(([key, value]) => (
                                            <div key={key}>
                                                <dt className="opacity-60">
                                                    {key.replaceAll('_', ' ')}
                                                </dt>
                                                <dd className="whitespace-pre-wrap break-words">
                                                    {String(value)}
                                                </dd>
                                            </div>
                                        ))}
                                </dl>

                                <div className="mt-4 flex flex-wrap gap-2">
                                    {editable(resource, record) && (
                                        <button
                                            className="account-secondary"
                                            disabled={mutation.isPending}
                                            onClick={() => setForm(record)}
                                        >
                                            {t('Edit', 'تعديل')}
                                        </button>
                                    )}

                                    {actionsFor(resource, record.status).map(status => (
                                        <button
                                            key={status}
                                            className="account-secondary"
                                            disabled={mutation.isPending}
                                            onClick={() => {
                                                if (!window.confirm(t(
                                                    `Change status to ${status}?`,
                                                    `تغيير الحالة إلى ${status}؟`
                                                ))) return;

                                                mutation.mutate({
                                                    action: 'transition',
                                                    id: record.public_id,
                                                    status,
                                                });
                                            }}
                                        >
                                            {status.replaceAll('_', ' ')}
                                        </button>
                                    ))}
                                </div>
                            </article>
                        ))}

                        {records.isSuccess && !records.data?.data?.length && (
                            <p>{t('No records yet.', 'لا توجد سجلات بعد.')}</p>
                        )}

                        <div className="flex justify-between">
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
                    </>
                )}
            </section>
        </main>
    );
}