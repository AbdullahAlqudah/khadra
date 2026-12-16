import { useState } from 'react';
import {
    useQuery,
    useMutation,
    useQueryClient,
} from '@tanstack/react-query';

import {
    procurementFinanceService as service,
} from '../../services/procurementFinanceService';

import { useAuthStore } from '../../stores/authStore';
import { decimalToMinor, minorToDecimal } from '../../utils/paymentMoney';
import { normalizeApiError } from '../../utils/apiErrors';
import './ProcurementFinancePanel.css';

const initialForm = () => ({
    amount: '',
    payment_channel: 'direct',
    external_reference: '',
    notes: '',
    request_key: crypto.randomUUID(),
});

export default function ProcurementFinancePanel({
    organization,
    order,
    summary,
    ar,
}) {
    const t = (a, e) => ar ? a : e;
    const client = useQueryClient();
    const actor = useAuthStore(state => state.user);
    const canView = actor?.roles?.includes('super_admin') && actor?.permissions?.includes('procurement.view');
    const canCreate = canView && actor.permissions.includes('procurement.create');
    const canApprove = canView && actor.permissions.includes('procurement.approve');

    const [form, setForm] = useState(initialForm);
    const [reviewNotes, setReviewNotes] = useState({});
    const [verifiedEvidence, setVerifiedEvidence] = useState({});
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');

    const payable = summary?.public_id;

    const queryKey = [
        'procurement-finance',
        organization,
        payable,
    ];

    const query = useQuery({
        queryKey,
        queryFn: () => service.show(organization, payable),
        enabled: Boolean(canView && payable),
        retry: false,
    });

    const mutation = useMutation({
        mutationFn: ({ type, payment, payload }) => {
            if (type === 'synchronize') {
                if (!canApprove) throw new Error('Access denied.');
                return service.synchronize(
                    organization,
                    order.public_id
                );
            }

            if (type === 'confirm-external') {
                if (!canApprove || !payload?.evidence_verified) {
                    throw new Error('Independent verified review required.');
                }

                return service.confirmExternal(
                    organization,
                    payable,
                    payment,
                    payload
                );
            }

            if (type === 'reject') {
                if (!canApprove) throw new Error('Access denied.');
                return service.reject(
                    organization,
                    payable,
                    payment,
                    reviewNotes[payment].trim()
                );
            }

            if (type !== 'submit' || !canCreate || !payload) throw new Error('Access denied.');
            return service.submit(organization, payable, payload);
        },

        onSuccess: async (_, variables) => {
            setError('');

            setMessage(t(
                'تم تسجيل العملية بنجاح',
                'Operation recorded successfully'
            ));

            if (variables.payment) {
                setReviewNotes(previous => ({
                    ...previous,
                    [variables.payment]: '',
                }));

                setVerifiedEvidence(previous => ({
                    ...previous,
                    [variables.payment]: false,
                }));
            }

            if (variables.type === 'submit') {
                setForm(initialForm());
            }

            await Promise.all([
                client.invalidateQueries({ queryKey }),
                client.invalidateQueries({
                    queryKey: ['procurement-detail', organization],
                }),
                client.invalidateQueries({
                    queryKey: ['procurement', organization],
                }),
            ]);
        },

        onError: (err) => {
            setMessage('');

            const failure = normalizeApiError(err);
            setError(Object.values(failure.errors).flat().join(' | ') || failure.message);
        },
    });

    const statusLabels = {
        unpaid: t('غير مدفوع', 'Unpaid'),
        partially_paid: t('مدفوع جزئيا', 'Partially paid'),
        paid: t('مدفوع', 'Paid'),
        not_due: t('لا توجد مستحقات', 'Not due'),
        pending_review: t('بانتظار المراجعة', 'Pending review'),
        rejected: t('مرفوض', 'Rejected'),
        confirmed: t('مؤكد', 'Confirmed'),
    };

    const current = query.data?.payable || summary;
    const currency = query.data?.currency;

    const scale = currency?.decimal_places == null ? null : Number(currency.decimal_places);
    const currencyValid = Number.isInteger(scale) && scale >= 0 && scale <= 6 && Boolean(currency?.code);
    function readMinor(value) {
        if (typeof value === 'number' && !Number.isSafeInteger(value)) return null;
        if (!/^(0|[1-9]\d{0,14})$/.test(String(value ?? ''))) return null;
        return BigInt(value);
    }

    function formatAmount(value) {
        const minor = readMinor(value);
        if (minor === null) return '—';
        if (!currencyValid) return `${minor} ${t('وحدة صغرى', 'minor units')}`;
        return `${minorToDecimal(minor.toString(), scale)} ${currency.code}`;
    }

    function update(field, value) {
        setForm(previous => ({
            ...previous,
            [field]: value,
        }));
    }

    const payments = Array.isArray(query.data?.payments) ? query.data.payments : [];
    const pendingValues = payments.filter(payment => payment.status === 'pending_review')
        .map(payment => readMinor(payment.amount_minor));
    const pending = !query.isSuccess || !Array.isArray(query.data?.payments) || pendingValues.some(value => value === null) ? null
        : pendingValues.reduce((total, value) => total + value, 0n);
    const outstanding = readMinor(current?.outstanding_amount_minor);
    const accepted = readMinor(current?.accepted_amount_minor);
    const paid = readMinor(current?.paid_amount_minor);
    const payableMatches = query.data?.payable?.public_id === payable && Boolean(payable);
    const balancesValid = payableMatches && accepted !== null && paid !== null && outstanding !== null &&
        paid <= accepted && outstanding === accepted - paid &&
        pending !== null && pending <= outstanding;
    const available = balancesValid
        ? outstanding - pending : null;
    const canSubmitPayment = Boolean(canCreate && query.isSuccess && Array.isArray(query.data?.payments) &&
        currencyValid && available !== null && available > 0n);

    function submitPayment(event) {
        event.preventDefault();
        if (mutation.isPending || !canSubmitPayment) return;
        const amount = decimalToMinor(form.amount.trim(), scale);
        if (!amount || BigInt(amount) > available || BigInt(amount) > 1000000000000n ||
            (form.payment_channel === 'direct' && !form.external_reference.trim())) {
            setMessage('');
            setError(t('تحقق من المبلغ والرصيد ومرجع الدفع.', 'Check amount, available balance and payment reference.'));
            return;
        }
        setError('');
        setMessage('');
        mutation.mutate({ type: 'submit', payload: {
            amount_minor: Number(amount),
            payment_channel: form.payment_channel,
            external_reference: form.external_reference.trim() || null,
            notes: form.notes.trim() || null,
            request_key: form.request_key,
        }});
    }

    if (!canView) return null;

    return (
        <section
            className="procurement-finance"
            dir={ar ? 'rtl' : 'ltr'}
        >
            <header>
                <h3>{t('المستحقات والمدفوعات', 'Payables & Payments')}</h3>

                <p className="procurement-finance-notice">
                    {t(
                        'تسجيل الدفعات الخارجية بعد التحقق منها فقط. التحويل عبر المنصة غير مفعل.',
                        'Record verified external payments only. Platform transfers remain disabled.'
                    )}
                </p>
            </header>

            {message && <p role="status">{message}</p>}
            {error && <p role="alert">{error}</p>}

            {!payable && (
                <>
                    <p>{t(
                        'لا يوجد مستحق مالي مسجل لهذا الطلب.',
                        'No payable is recorded for this order.'
                    )}</p>

                    {canApprove && ['received', 'partially_received'].includes(order.status) && (
                        <button
                            type="button"
                            className="account-secondary"
                            disabled={mutation.isPending}
                            onClick={() => mutation.mutate({
                                type: 'synchronize',
                            })}
                        >
                            {t('مزامنة المستحقات', 'Synchronize payable')}
                        </button>
                    )}
                </>
            )}

            {payable && query.isPending && (
                <p role="status">{t('جاري التحميل...', 'Loading...')}</p>
            )}

            {query.isError && (
                <div role="alert">
                    <p>{t(
                        'تعذر تحميل البيانات المالية.',
                        'Unable to load financial information.'
                    )}</p>

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => query.refetch()}
                    >
                        {t('إعادة المحاولة', 'Retry')}
                    </button>
                </div>
            )}

            {current && (
                <div className="procurement-finance-grid">
                    {[
                        [
                            t('قيمة البضائع المقبولة', 'Accepted goods'),
                            current.accepted_amount_minor,
                        ],
                        [
                            t('المدفوع المؤكد', 'Confirmed paid'),
                            current.paid_amount_minor,
                        ],
                        [
                            t('المبلغ المستحق', 'Outstanding'),
                            current.outstanding_amount_minor,
                        ],
                        [
                            t('بانتظار المراجعة', 'Pending review'),
                            pending,
                        ],
                    ].map(([label, value]) => (
                        <article key={label}>
                            <span>{label}</span>
                            <strong>{formatAmount(value)}</strong>
                        </article>
                    ))}
                </div>
            )}

            {current && (
                <p>
                    {t('الحالة:', 'Status:')}{' '}
                    {statusLabels[current.status] || current.status}
                </p>
            )}

            {query.isSuccess && !balancesValid && <p role="alert">{t(
                'تعذر التحقق من تطابق الأرصدة. راجع التسوية المالية قبل تسجيل أي دفع.',
                'Balances could not be reconciled. Review financial reconciliation before submitting payment.'
            )}</p>}
            {query.isSuccess && balancesValid && <p>{t('المتاح بعد الطلبات المعلقة:', 'Available after pending requests:')} <bdi>{formatAmount(available)}</bdi></p>}
            {canSubmitPayment && (
                <form
                    className="procurement-finance-form"
                    onSubmit={submitPayment}
                >
                    <h4>{t('تسجيل طلب دفع', 'Submit payment request')}</h4>

                    <label className="account-field">
                        <span>{t(
                            `المبلغ (${currency.code})`,
                            `Amount (${currency.code})`
                        )}</span>

                        <input
                            type="text"
                            inputMode="decimal"
                            maxLength={22}
                            required
                            disabled={mutation.isPending}
                            value={form.amount}
                            placeholder={minorToDecimal("0", scale)}
                            onChange={event => update('amount', event.target.value)}
                        />
                    </label>

                    <label className="account-field">
                        <span>{t('طريقة الدفع', 'Payment channel')}</span>

                        <select
                            disabled={mutation.isPending}
                            value={form.payment_channel}
                            onChange={event => update(
                                'payment_channel',
                                event.target.value
                            )}
                        >
                            <option value="direct">
                                {t('دفع مباشر', 'Direct payment')}
                            </option>

                            <option value="platform">
                                {t(
                                    'طلب دفع عبر المنصة - غير منفذ',
                                    'Platform payment request - not executed'
                                )}
                            </option>
                        </select>
                    </label>

                    <label className="account-field">
                        <span>{t('مرجع الدفع', 'Payment reference')}</span>

                        <input
                            maxLength={150}
                            required={form.payment_channel === 'direct'}
                            disabled={mutation.isPending}
                            value={form.external_reference}
                            onChange={event => update(
                                'external_reference',
                                event.target.value
                            )}
                        />
                    </label>

                    <label className="account-field">
                        <span>{t('ملاحظات', 'Notes')}</span>

                        <textarea
                            maxLength={3000}
                            disabled={mutation.isPending}
                            value={form.notes}
                            onChange={event => update(
                                'notes',
                                event.target.value
                            )}
                        />
                    </label>

                    <button
                        type="submit"
                        className="account-primary"
                        disabled={mutation.isPending}
                    >
                        {t('إرسال للمراجعة', 'Submit for review')}
                    </button>
                </form>
            )}

            {query.isSuccess && (
                <section className="procurement-finance-history">
                    <h4>{t('سجل المدفوعات', 'Payment history')}</h4>

                    {!payments.length && (
                        <p>{t(
                            'لا توجد طلبات دفع.',
                            'No payment requests.'
                        )}</p>
                    )}

                    {payments.map(payment => (
                        <article key={payment.public_id}>
                            <strong>
                                {formatAmount(payment.amount_minor)}
                            </strong>

                            <p>
                                {statusLabels[payment.status] || payment.status}
                            </p>

                            <p>
                                {t('المرجع:', 'Reference:')}{' '}
                                {payment.external_reference || '-'}
                            </p>

                            <p>
                                {t('طريقة الدفع:', 'Channel:')}{' '}
                                {payment.payment_channel === 'direct'
                                    ? t('مباشر', 'Direct')
                                    : t('المنصة', 'Platform')}
                            </p>

                            {payment.review_notes && (
                                <p>{payment.review_notes}</p>
                            )}

                                                        {canApprove && payableMatches
                                && payment.status === 'pending_review'
                                && payment.can_review !== true && (
                                <p>{t(
                                    'لا يمكنك مراجعة هذا الطلب.',
                                    'You cannot review this request.'
                                )}</p>
                            )}

                            {canApprove && payableMatches
                                && payment.status === 'pending_review'
                                && payment.can_review === true && (
                                <>
                                    <p>{t('لا يجوز لصاحب الطلب مراجعة طلبه بنفسه.', 'The submitter cannot review their own request.')}</p>
                                    <label className="account-field">
                                        <span>{t(
                                            'ملاحظات المراجعة',
                                            'Review notes'
                                        )}</span>

                                        <textarea
                                            maxLength={3000}
                                            value={
                                                reviewNotes[payment.public_id] || ''
                                            }
                                            onChange={event => setReviewNotes(
                                                previous => ({
                                                    ...previous,
                                                    [payment.public_id]:
                                                        event.target.value,
                                                })
                                            )}
                                        />
                                    </label>

                                    {payment.can_confirm_external === true
                                        && balancesValid && (
                                        <div className="account-stack">
                                            <label>
                                                <input
                                                    type="checkbox"
                                                    disabled={mutation.isPending}
                                                    checked={verifiedEvidence[payment.public_id] === true}
                                                    onChange={event => setVerifiedEvidence(previous => ({
                                                        ...previous,
                                                        [payment.public_id]: event.target.checked,
                                                    }))}
                                                />
                                                {' '}
                                                {t(
                                                    'تحققت من تنفيذ التحويل الخارجي ومطابقته للمبلغ والمرجع.',
                                                    'I verified the completed external transfer, amount and reference.'
                                                )}
                                            </label>
                                            <button
                                                type="button"
                                                className="account-primary"
                                                disabled={mutation.isPending
                                                    || verifiedEvidence[payment.public_id] !== true
                                                    || (reviewNotes[payment.public_id] || '').trim().length < 3}
                                                onClick={() => mutation.mutate({
                                                    type: 'confirm-external',
                                                    payment: payment.public_id,
                                                    payload: {
                                                        review_notes: reviewNotes[payment.public_id].trim(),
                                                        evidence_verified: true,
                                                    },
                                                })}
                                            >
                                                {t(
                                                    'اعتماد الدفعة الخارجية',
                                                    'Confirm external payment'
                                                )}
                                            </button>
                                        </div>
                                    )}

                                    <button
                                        type="button"
                                        className="account-secondary"
                                        disabled={
                                            mutation.isPending ||
                                            (
                                                reviewNotes[payment.public_id] || ''
                                            ).trim().length < 3
                                        }
                                        onClick={() => mutation.mutate({
                                            type: 'reject',
                                            payment: payment.public_id,
                                        })}
                                    >
                                        {t('رفض الطلب', 'Reject request')}
                                    </button>
                                </>
                            )}
                        </article>
                    ))}
                </section>
            )}
        </section>
    );
}