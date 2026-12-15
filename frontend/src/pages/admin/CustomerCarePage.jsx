import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { ShieldCheck, Headphones, Plus } from 'lucide-react';
import { customerCareService } from '../../services/customerCareService';
import ResourceForm from '../../components/agriculture/ResourceForm';
import {
    resources,
    customerResources,
    fieldsFor,
    actionsFor,
} from '../../components/customerCare/careConfig';

export default function CustomerCarePage({ admin = false }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith('ar');
    const t = (en, arabic) => ar ? arabic : en;
    const client = useQueryClient();

    const [resource, setResource] = useState(admin ? 'inspections' : 'tickets');
    const [page, setPage] = useState(1);
    const [creating, setCreating] = useState(false);
    const [requestKey, setRequestKey] = useState(null);
    const [decision, setDecision] = useState(null);
    const [ticketId, setTicketId] = useState(null);
    const [messagePage, setMessagePage] = useState(1);
    const [message, setMessage] = useState('');
    const [internal, setInternal] = useState(false);

    const records = useQuery({
        queryKey: ['customer-care', admin, resource, page],
        queryFn: () => customerCareService.list(admin, resource, page),
        retry: false,
        gcTime: 0,
    });

    const ticket = useQuery({
        queryKey: ['customer-care-ticket', admin, ticketId, messagePage],
        queryFn: () => customerCareService.ticket(admin, ticketId, messagePage),
        enabled: Boolean(ticketId),
        retry: false,
        gcTime: 0,
    });

    const mutation = useMutation({
        mutationFn: ({ action, payload, id }) => {
            if (action === 'transition') {
                return customerCareService.transition(resource, id, payload);
            }

            if (action === 'reply') {
                return customerCareService.reply(admin, id, payload);
            }

            return customerCareService.create(admin, resource, payload);
        },

        onSuccess: (_, variables) => {
            client.invalidateQueries({ queryKey: ['customer-care'] });
            client.invalidateQueries({ queryKey: ['customer-care-ticket'] });

            if (variables.action === 'reply') {
                setMessage('');
                setInternal(false);
            } else {
                setCreating(false);
                setDecision(null);
                setRequestKey(null);
            }
        },
    });

    const visibleResources = resources.filter(([key]) =>
        admin || customerResources.includes(key)
    );

    const fields = fieldsFor(resource, admin, ar);
    const current = resources.find(([key]) => key === resource);
    const Icon = admin ? ShieldCheck : Headphones;

    function changeResource(next) {
        setResource(next);
        setPage(1);
        setCreating(false);
        setDecision(null);
        setTicketId(null);
        setMessagePage(1);
        setMessage('');
        setInternal(false);
        mutation.reset();
    }

    function submit(payload) {
        mutation.mutate({
            action: 'create',
            payload: !admin && ['tickets', 'claims'].includes(resource)
                ? { ...payload, request_key: requestKey }
                : payload,
        });
    }

    return (
        <main
            className={`account-stack ${admin ? '' : 'mx-auto max-w-7xl p-6'}`}
            dir={ar ? 'rtl' : 'ltr'}
        >
            <header className="rounded-3xl bg-green-950 p-8 text-white">
                <Icon size={40} />
                <h1 className="mt-4 text-3xl font-bold">
                    {admin
                        ? t('Quality & Customer Care', 'الجودة وعلاقات العملاء')
                        : t('Customer Support Center', 'مركز دعم العملاء')}
                </h1>

                <p className="mt-2 text-green-100">
                    {t(
                        'Manage quality, warranties, support and feedback.',
                        'إدارة الجودة والضمانات والدعم والتقييمات.'
                    )}
                </p>
            </header>

            <nav className="account-panel flex flex-wrap gap-2">
                {visibleResources.map(([key, en, arabic]) => (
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
                <div className="flex items-center justify-between gap-3">
                    <h2 className="text-xl font-bold">
                        {t(current[1], current[2])}
                    </h2>

                    {fields.length > 0 && (
                        <button
                            className="account-primary"
                            disabled={mutation.isPending}
                            onClick={() => {
                                setCreating(!creating);
                                setRequestKey(crypto.randomUUID());
                                setDecision(null);
                                mutation.reset();
                            }}
                        >
                            <Plus size={16} />
                            {t('New', 'إضافة')}
                        </button>
                    )}
                </div>

                {mutation.isError && (
                    <div role="alert" className="rounded-xl border border-red-300 p-3 text-red-700">
                        {mutation.error?.response?.data?.message ||
                            t('Operation failed.', 'تعذر تنفيذ العملية.')}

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

                {creating && (
                    <ResourceForm
                        key={`${resource}-${requestKey}`}
                        fields={fields}
                        pending={mutation.isPending}
                        label={t('Submit', 'إرسال')}
                        onSubmit={submit}
                    />
                )}

                {decision && (
                    <section className="rounded-xl border p-4">
                        <h3 className="mb-3 font-bold">
                            {t('New status', 'الحالة الجديدة')}: {decision.status}
                        </h3>

                        <ResourceForm
                            key={`${decision.id}-${decision.status}`}
                            fields={[
                                {
                                    key: 'notes',
                                    label: t('Notes / findings', 'الملاحظات والنتائج'),
                                    type: 'textarea',
                                },
                                ...(resource === 'inspections' &&
                                    ['passed', 'failed'].includes(decision.status)
                                    ? [{
                                        key: 'score',
                                        label: t('Score out of 100', 'النتيجة من 100'),
                                        type: 'number',
                                        min: 0,
                                        max: 100,
                                    }] : []),
                            ]}
                            pending={mutation.isPending}
                            label={t('Confirm', 'تأكيد')}
                            onSubmit={payload => mutation.mutate({
                                action: 'transition',
                                id: decision.id,
                                payload: {
                                    ...payload,
                                    status: decision.status,
                                },
                            })}
                        />
                    </section>
                )}

                {records.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

                {records.isError && (
                    <p role="alert">
                        {records.error?.response?.status === 401
                            ? t('Please sign in.', 'يرجى تسجيل الدخول.')
                            : t('Unable to load records.', 'تعذر تحميل السجلات.')}
                    </p>
                )}

                {(records.data?.data || []).map(record => (
                    <article key={record.public_id} className="rounded-xl border p-4">
                        <div className="flex flex-wrap justify-between gap-3">
                            <h3 className="font-bold">
                                {record.subject ||
                                    (ar ? record.name_ar : record.name_en) ||
                                    record.public_id}
                            </h3>

                            <span className="rounded-full border px-3 py-1 text-sm">
                                {record.status}
                            </span>
                        </div>

                        <dl className="mt-4 grid gap-3 text-sm md:grid-cols-2">
                            {Object.entries(record)
                                .filter(([key, value]) =>
                                    !['request_key', 'created_at', 'updated_at'].includes(key) &&
                                    (admin || ![
                                        'id', 'user_id', 'issued_by',
                                        'decided_by', 'assigned_to',
                                        'moderated_by', 'moderation_note',
                                    ].includes(key)) &&
                                    value !== null &&
                                    typeof value !== 'object'
                                )
                                .map(([key, value]) => (
                                    <div key={key}>
                                        <dt className="opacity-60">
                                            {key.replaceAll('_', ' ')}
                                        </dt>
                                        <dd className="break-words">{String(value)}</dd>
                                    </div>
                                ))}
                        </dl>

                        <div className="mt-4 flex flex-wrap gap-2">
                            {admin && actionsFor(resource, record.status).map(status => (
                                <button
                                    key={status}
                                    className="account-secondary"
                                    disabled={mutation.isPending}
                                    onClick={() => {
                                        setCreating(false);
                                        setDecision({
                                            id: record.public_id,
                                            status,
                                        });
                                    }}
                                >
                                    {status.replaceAll('_', ' ')}
                                </button>
                            ))}

                            {resource === 'tickets' && (
                                <button
                                    className="account-primary"
                                    onClick={() => {
                                        setTicketId(record.public_id);
                                        setMessagePage(1);
                                        setMessage('');
                                        setInternal(false);
                                    }}
                                >
                                    {t('Conversation', 'المحادثة')}
                                </button>
                            )}

                            {!admin && resource === 'warranties' && (
                                <button
                                    className="account-secondary"
                                    onClick={() => navigator.clipboard.writeText(record.public_id)}
                                >
                                    {t('Copy warranty reference', 'نسخ مرجع الضمان')}
                                </button>
                            )}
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
            </section>

            {ticketId && (
                <section className="account-panel account-stack">
                    <div className="flex justify-between">
                        <h2 className="text-xl font-bold">
                            {ticket.data?.ticket?.subject ||
                                t('Ticket conversation', 'محادثة التذكرة')}
                        </h2>

                        <button
                            className="account-secondary"
                            onClick={() => setTicketId(null)}
                        >
                            {t('Close panel', 'إغلاق النافذة')}
                        </button>
                    </div>

                    {ticket.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}
                    {ticket.isError && <p>{t('Unable to load.', 'تعذر التحميل.')}</p>}

                    {[...(ticket.data?.messages?.data || [])].reverse().map(item => (
                        <article
                            key={item.id}
                            className={`rounded-xl border p-4 ${
                                item.is_internal ? 'bg-amber-50 text-amber-950' : ''
                            }`}
                        >
                            <p className="text-xs opacity-60">
                                {item.created_at}
                                {item.is_internal
                                    ? ` - ${t('Internal note', 'ملاحظة داخلية')}`
                                    : ''}
                            </p>

                            <p className="mt-2 whitespace-pre-wrap break-words">
                                {item.message}
                            </p>
                        </article>
                    ))}

                    <div className="flex justify-between">
                        <button
                            className="account-secondary"
                            disabled={messagePage <= 1}
                            onClick={() => setMessagePage(messagePage - 1)}
                        >
                            {t('Newer', 'الأحدث')}
                        </button>

                        <button
                            className="account-secondary"
                            disabled={messagePage >= (ticket.data?.messages?.last_page || 1)}
                            onClick={() => setMessagePage(messagePage + 1)}
                        >
                            {t('Older', 'الأقدم')}
                        </button>
                    </div>

                    {ticket.isSuccess && ticket.data.ticket.status !== 'closed' && (
                        <form
                            className="account-stack"
                            onSubmit={event => {
                                event.preventDefault();

                                mutation.mutate({
                                    action: 'reply',
                                    id: ticketId,
                                    payload: {
                                        message,
                                        is_internal: admin && internal,
                                    },
                                });
                            }}
                        >
                            <textarea
                                className="account-field"
                                required
                                maxLength={5000}
                                value={message}
                                onChange={event => setMessage(event.target.value)}
                            />

                            {admin && (
                                <label className="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={internal}
                                        onChange={event => setInternal(event.target.checked)}
                                    />
                                    {t('Internal note', 'ملاحظة داخلية')}
                                </label>
                            )}

                            <button
                                className="account-primary"
                                disabled={mutation.isPending || !message.trim()}
                                type="submit"
                            >
                                {t('Send reply', 'إرسال الرد')}
                            </button>
                        </form>
                    )}
                </section>
            )}
        </main>
    );
}