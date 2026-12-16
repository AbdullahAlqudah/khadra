import { adminBusinessService } from '../../services/adminBusinessService';
import { useState } from 'react';
import ProcurementFinancePanel from '../../components/admin/ProcurementFinancePanel';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { adminProcurementService as service } from '../../services/adminProcurementService';

const labels = {
    requests: ['طلبات الشراء', 'Purchase Requests'],
    orders: ['أوامر الشراء', 'Purchase Orders'],
    receipts: ['استلام البضائع', 'Goods Receipts'],
};

const initialLine = (resource) => {
    if (resource === 'requests') {
        return {
            product_variant_id: '',
            quantity_milli: '',
        };
    }

    if (resource === 'orders') {
        return {
            purchase_request_line_id: '',
            quantity_milli: '',
            unit_price: '',
        };
    }

    return {
        purchase_order_line_id: '',
        received_milli: '',
        accepted_milli: '',
        rejected_milli: '0',
        inspection_notes: '',
    };
};

function initialForm(resource) {
    return {
        request_key: crypto.randomUUID(),
        lines: [initialLine(resource)],
    };
}

function ProcurementWorkspace({ organization, resource, ar }) {
    const t = (a, e) => ar ? a : e;
    const queryClient = useQueryClient();

    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState('');
    const [form, setForm] = useState(() => initialForm(resource));
    const [reason, setReason] = useState('');
    const [error, setError] = useState('');
    const [success, setSuccess] = useState('');

    const list = useQuery({
        queryKey: ['procurement', organization, resource, page],
        queryFn: () => service.list(organization, resource, page),
    });

    const options = useQuery({
        queryKey: ['procurement-options', organization],
        queryFn: () => service.options(organization),
    });

    const details = useQuery({
        queryKey: ['procurement-detail', organization, resource, selected],
        queryFn: () => service.show(organization, resource, selected),
        enabled: Boolean(selected),
    });

    const mutation = useMutation({
        mutationFn: ({ action, id, payload }) =>
            action === 'create'
                ? service.create(organization, resource, payload)
                : service.action(organization, resource, id, action, payload),

        onSuccess: async (_, variables) => {
            setError('');
            setSuccess(t('تم تنفيذ العملية بنجاح', 'Operation completed successfully'));

            if (variables.action === 'create') {
                setForm(initialForm(resource));
            }

            await Promise.all([
                queryClient.invalidateQueries({
                    queryKey: ['procurement', organization],
                }),
                queryClient.invalidateQueries({
                    queryKey: ['procurement-detail', organization],
                }),
            ]);
        },

        onError: (err) => {
            setSuccess('');

            const errors = err.response?.data?.errors;

            setError(
                errors
                    ? Object.values(errors).flat().join(' | ')
                    : err.response?.data?.message || err.message
            );
        },
    });

    const update = (key, value) => {
        setForm((previous) => ({
            ...previous,
            [key]: value,
        }));
    };

    const updateLine = (index, key, value) => {
        setForm((previous) => ({
            ...previous,
            lines: previous.lines.map((line, i) =>
                i === index ? { ...line, [key]: value } : line
            ),
        }));
    };

    const addLine = () => {
        setForm((previous) => ({
            ...previous,
            lines: [...previous.lines, initialLine(resource)],
        }));
    };

    const removeLine = (index) => {
        setForm((previous) => ({
            ...previous,
            lines: previous.lines.filter((_, i) => i !== index),
        }));
    };

    const field = (key, label, type = 'text') => (
        <label className="account-field">
            <span>{label}</span>
            <input
                type={type}
                value={form[key] ?? ''}
                onChange={(event) => update(key, event.target.value)}
                required
            />
        </label>
    );

    const selectField = (key, label, items, display) => (
        <label className="account-field">
            <span>{label}</span>
            <select required value={form[key] ?? ''} onChange={(event) => update(key, event.target.value)}>
                <option value="">{t('اختر', 'Select')}</option>
                {(items ?? []).map(item => <option key={item.id} value={item.id}>{display(item)}</option>)}
            </select>
        </label>
    );

    const runAction = (action, id, payload = {}) => {
        setError('');
        setSuccess('');
        mutation.mutate({ action, id, payload });
    };

    const record = details.data?.request
        || details.data?.order
        || details.data?.receipt;

    return (
        <div className="account-stack">

            {error && <p role="alert" style={{ color: '#b91c1c' }}>{error}</p>}
            {success && <p role="status" style={{ color: '#15803d' }}>{success}</p>}

            <section className="account-panel account-stack">
                <h2>{t('إنشاء سجل جديد', 'Create New Record')}</h2>

                <form
                    className="account-stack"
                    onSubmit={(event) => {
                        event.preventDefault();
                        runAction('create', null, form);
                    }}
                >
                    {resource === 'orders' && options.isError && <p role="alert">{t('تعذر تحميل الخيارات', 'Unable to load options')} <button type="button" onClick={() => options.refetch()}>{t('إعادة المحاولة', 'Retry')}</button></p>}
                    {resource === 'orders' && (
                        <>
                            {field('purchase_request_public_id', 'Purchase Request ULID')}
                            {selectField('supplier_profile_id', t('المورد', 'Supplier'), options.data?.suppliers, item => item.name)}
                            {selectField('warehouse_id', t('المستودع', 'Warehouse'), options.data?.warehouses, item => (ar ? item.name_ar : item.name_en) || item.code)}
                            {selectField('currency_id', t('العملة', 'Currency'), options.data?.currencies, item => item.code)}
                        </>
                    )}

                    {resource === 'receipts' &&
                        field('purchase_order_public_id', 'Purchase Order ULID')
                    }

                    {resource === 'requests' && (
                        <label className="account-field">
                            <span>{t('التاريخ المطلوب', 'Required Date')}</span>
                            <input
                                type="date"
                                value={form.required_at || ''}
                                onChange={(event) =>
                                    update('required_at', event.target.value || null)
                                }
                            />
                        </label>
                    )}

                    {form.lines.map((line, index) => (
                        <fieldset
                            key={index}
                            className="account-stack"
                            style={{
                                padding: 16,
                                border: '1px solid #d1d5db',
                                borderRadius: 10,
                            }}
                        >
                            <legend>{t('البند', 'Line')} {index + 1}</legend>

                            {Object.entries(line).map(([key, value]) => {
                                const isText = key === 'inspection_notes';

                                return (
                                    <label className="account-field" key={key}>
                                        <span>{key.replaceAll('_', ' ')}</span>
                                        <input
                                            type={isText ? 'text' : 'number'}
                                            min={isText ? undefined : 0}
                                            step={key === 'unit_price' ? '0.000001' : '1'}
                                            value={value}
                                            required={!isText}
                                            onChange={(event) =>
                                                updateLine(index, key, event.target.value)
                                            }
                                        />
                                    </label>
                                );
                            })}

                            {form.lines.length > 1 && (
                                <button
                                    type="button"
                                    className="account-secondary"
                                    onClick={() => removeLine(index)}
                                >
                                    {t('حذف البند', 'Remove Line')}
                                </button>
                            )}
                        </fieldset>
                    ))}

                    <small>
                        {t(
                            'الكميات بوحدة milli: كل 1000 تساوي وحدة واحدة.',
                            'Quantities use milli-units: 1000 equals one unit.'
                        )}
                    </small>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={form.lines.length >= 100}
                        onClick={addLine}
                    >
                        {t('إضافة بند', 'Add Line')}
                    </button>

                    <label className="account-field">
                        <span>{t('ملاحظات', 'Notes')}</span>
                        <textarea
                            value={form.notes || ''}
                            onChange={(event) => update('notes', event.target.value)}
                        />
                    </label>

                    <button
                        type="submit"
                        className="account-primary"
                        disabled={mutation.isPending}
                    >
                        {mutation.isPending
                            ? t('جاري التنفيذ...', 'Processing...')
                            : t('حفظ', 'Save')}
                    </button>
                </form>
            </section>

            <section className="account-panel account-stack">
                <h2>{t(...labels[resource])}</h2>

                {list.isPending && <p>{t('جاري التحميل...', 'Loading...')}</p>}

                {list.isError && (
                    <p role="alert">
                        {list.error.response?.data?.message || list.error.message}
                    </p>
                )}

                {list.data?.items?.length === 0 && (
                    <p>{t('لا توجد سجلات', 'No records found')}</p>
                )}

                <div style={{ overflowX: 'auto' }}>
                    <table style={{ width: '100%', textAlign: 'start' }}>
                        <thead>
                            <tr>
                                <th>{t('الرقم المرجعي', 'Reference')}</th>
                                <th>{t('الحالة', 'Status')}</th>
                                <th>{t('التاريخ', 'Date')}</th>
                                <th>{t('التفاصيل', 'Details')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {list.data?.items?.map((item) => (
                                <tr key={item.id}>
                                    <td>{item.reference}</td>
                                    <td>{item.status}</td>
                                    <td>{item.created_at}</td>
                                    <td>
                                        <button
                                            type="button"
                                            className="account-secondary"
                                            onClick={() => setSelected(item.public_id)}
                                        >
                                            {t('عرض', 'View')}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div style={{ display: 'flex', gap: 12 }}>
                    <button
                        className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage((value) => value - 1)}
                    >
                        {t('السابق', 'Previous')}
                    </button>

                    <span>{page} / {list.data?.meta?.last_page || 1}</span>

                    <button
                        className="account-secondary"
                        disabled={page >= (list.data?.meta?.last_page || 1)}
                        onClick={() => setPage((value) => value + 1)}
                    >
                        {t('التالي', 'Next')}
                    </button>
                </div>
            </section>

            {selected && details.isPending && <p>Loading details...</p>}

            {selected && details.isError && (
                <p role="alert">
                    {details.error.response?.data?.message || details.error.message}
                </p>
            )}

            {record && (
                <section className="account-panel account-stack">
                    <h2>{record.reference}</h2>
                    <p>Status: {record.status}</p>
                    <p>Public ID: {record.public_id}</p>

                    {record.grand_total !== undefined && (
                        <p>Total: {record.grand_total}</p>
                    )}

                    {resource === 'orders' && (
                        <ProcurementFinancePanel
                            key={`${organization}:${record.public_id}`}
                            organization={organization}
                            order={record}
                            summary={details.data.financial_summary}
                            ar={ar}
                        />
                    )}

                    {details.data.lines.map((line) => (
                        <div key={line.id}>
                            {Object.entries(line).map(([key, value]) => (
                                <p key={key}>
                                    {key}: {String(value ?? '-')}
                                </p>
                            ))}
                            <hr />
                        </div>
                    ))}

                    {resource === 'requests' && record.status === 'draft' && (
                        <button
                            className="account-primary"
                            disabled={mutation.isPending}
                            onClick={() => runAction('submit', selected)}
                        >
                            {t('إرسال للمراجعة', 'Submit')}
                        </button>
                    )}

                    {resource === 'requests' && record.status === 'submitted' && (
                        <>
                            <label className="account-field">
                                <span>{t('سبب القرار', 'Decision Reason')}</span>
                                <textarea
                                    value={reason}
                                    onChange={(event) => setReason(event.target.value)}
                                />
                            </label>

                            <button
                                className="account-primary"
                                disabled={mutation.isPending}
                                onClick={() => runAction('decision', selected, {
                                    decision: 'approved',
                                    reason: reason || null,
                                })}
                            >
                                {t('اعتماد', 'Approve')}
                            </button>

                            <button
                                className="account-secondary"
                                disabled={mutation.isPending || !reason.trim()}
                                onClick={() => runAction('decision', selected, {
                                    decision: 'rejected',
                                    reason,
                                })}
                            >
                                {t('رفض', 'Reject')}
                            </button>
                        </>
                    )}

                    {resource === 'orders' && record.status === 'draft' && (
                        <button
                            className="account-primary"
                            disabled={mutation.isPending}
                            onClick={() => runAction('issue', selected)}
                        >
                            {t('إصدار أمر الشراء', 'Issue Order')}
                        </button>
                    )}

                    {(
                        (resource === 'requests' &&
                            ['draft', 'submitted'].includes(record.status)) ||
                        (resource === 'orders' &&
                            details.data.workflow?.can_cancel === true)
                    ) && (
                        <button
                            className="account-secondary"
                            disabled={mutation.isPending}
                            onClick={() => runAction('cancel', selected)}
                        >
                            {t('إلغاء', 'Cancel')}
                        </button>
                    )}
                </section>
            )}
        </div>
    );
}

export default function AdminProcurementPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith('ar');
    const t = (a, e) => ar ? a : e;

    const [organizationInput, setOrganizationInput] = useState('');
    const [organizationPage, setOrganizationPage] = useState(1);

    const organizations = useQuery({
        queryKey: ['procurement-organizations', organizationPage],
        queryFn: () => adminBusinessService.organizations({
            page: organizationPage,
        }),
    });
    const [organization, setOrganization] = useState('');
    const [resource, setResource] = useState('requests');

    return (
        <main className="account-stack" dir={ar ? 'rtl' : 'ltr'}>
            <header className="account-panel">
                <h1>{t('إدارة المشتريات', 'Procurement Management')}</h1>
                <p>{t(
                    'طلبات الشراء وأوامر الشراء واستلام البضائع',
                    'Purchase requests, purchase orders and goods receipts'
                )}</p>
            </header>

            <form
                className="account-panel account-stack"
                onSubmit={(event) => {
                    event.preventDefault();
                    setOrganization(organizationInput.trim());
                }}
            >
                <label className="account-field">
                    <span>{t('معرف المؤسسة', 'Organization Public ID')}</span>
                    <select
    value={organizationInput}
    onChange={(event) =>
        setOrganizationInput(event.target.value)
    }
    required
>
    <option value="">
        {t('اختر المؤسسة', 'Select Organization')}
    </option>

    {organizations.data?.items?.map((item) => (
        <option key={item.public_id} value={item.public_id}>
            {item.commercial_name || item.legal_name}
        </option>
    ))}
</select>

{organizations.isPending && (
    <small>{t('جاري التحميل...', 'Loading organizations...')}</small>
)}

{organizations.isError && (
    <small role="alert">
        {organizations.error.response?.data?.message
            || organizations.error.message}
    </small>
)}

<div style={{ display: 'flex', gap: 8 }}>
    <button
        type="button"
        className="account-secondary"
        disabled={organizationPage <= 1}
        onClick={() => setOrganizationPage((value) => value - 1)}
    >
        {t('السابق', 'Previous')}
    </button>

    <span>
        {organizationPage} / {organizations.data?.meta?.last_page || 1}
    </span>

    <button
        type="button"
        className="account-secondary"
        disabled={
            organizationPage >=
            (organizations.data?.meta?.last_page || 1)
        }
        onClick={() => setOrganizationPage((value) => value + 1)}
    >
        {t('التالي', 'Next')}
    </button>
</div>
                </label>

                <button className="account-primary">
                    {t('تحميل المؤسسة', 'Load Organization')}
                </button>
            </form>

            <nav style={{ display: 'flex', gap: 12, flexWrap: 'wrap' }}>
                {Object.keys(labels).map((key) => (
                    <button
                        key={key}
                        className={resource === key ? 'account-primary' : 'account-secondary'}
                        onClick={() => setResource(key)}
                    >
                        {t(...labels[key])}
                    </button>
                ))}
            </nav>

            {organization && (
                <ProcurementWorkspace
                    key={`${organization}-${resource}`}
                    organization={organization}
                    resource={resource}
                    ar={ar}
                />
            )}
        </main>
    );
}
