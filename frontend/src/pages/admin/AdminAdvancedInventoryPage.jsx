import { useState } from 'react';
import {
    useQuery,
    useMutation,
    useQueryClient,
} from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Navigate } from 'react-router-dom';

import { useAuthStore } from '../../stores/authStore';
import { adminBusinessService } from '../../services/adminBusinessService';

import {
    advancedInventoryService as inventory,
    canViewAdvancedInventory,
} from '../../services/advancedInventoryService';

const tabs = [
    ['locations', 'Warehouse Locations', 'مواقع التخزين'],
    ['batches', 'Stock Batches', 'دفعات المخزون'],
    ['issues', 'Material Issues', 'صرف المواد'],
    ['returns', 'Material Returns', 'إرجاع المواد'],
    ['write-offs', 'Stock Write-offs', 'التالف والمنتهي'],
    ['reconciliations', 'Stock Reconciliation', 'جرد المخزون'],
];

const lineDefaults = {
    issues: {
        stock_balance_id: '',
        quantity_milli: '',
    },
    returns: {
        material_issue_line_id: '',
        quantity_milli: '',
        condition: 'good',
    },
    reconciliations: {
        stock_balance_id: '',
        counted_milli: '',
        reason: '',
    },
};

const initialForm = (resource) => {
    const request_key = crypto.randomUUID();

    switch (resource) {
        case 'issues':
            return {
                request_key,
                warehouse_id: '',
                purpose: '',
                lines: [{ ...lineDefaults.issues }],
            };

        case 'returns':
            return {
                request_key,
                material_issue_public_id: '',
                lines: [{ ...lineDefaults.returns }],
            };

        case 'write-offs':
            return {
                request_key,
                stock_balance_id: '',
                stock_batch_id: '',
                type: 'damaged',
                quantity_milli: '',
                reason: '',
            };

        default:
            return {
                warehouse_id: '',
                lines: [{ ...lineDefaults.reconciliations }],
            };
    }
};

const fieldLabels = {
    warehouse_id: ['Warehouse', 'المستودع'],
    purpose: ['Purpose', 'الغرض'],
    stock_balance_id: ['Stock balance ID', 'معرف الرصيد'],
    stock_batch_id: ['Batch ID', 'معرف الدفعة'],
    material_issue_public_id: ['Issue reference ID', 'معرف مستند الصرف'],
    material_issue_line_id: ['Issue line ID', 'معرف بند الصرف'],
    quantity_milli: ['Quantity (milli)', 'الكمية بالألف'],
    counted_milli: ['Counted quantity (milli)', 'الكمية المجرودة بالألف'],
    reason: ['Reason', 'السبب'],
    condition: ['Condition', 'الحالة'],
    type: ['Type', 'النوع'],
};

function ErrorMessage({ error }) {
    if (!error) return null;

    const response = error.response?.data;
    const errors = Object.values(response?.errors || {}).flat();

    return (
        <div role="alert">
            <strong>{response?.message || error.message}</strong>
            {errors.map((message, index) => (
                <p key={index}>{message}</p>
            ))}
        </div>
    );
}

function Pager({ page, setPage, meta, t }) {
    return (
        <div style={{ display: 'flex', gap: 12, alignItems: 'center' }}>
            <button
                className="account-secondary"
                type="button"
                disabled={page <= 1}
                onClick={() => setPage(page - 1)}
            >
                {t('Previous', 'السابق')}
            </button>

            <span>{page} / {meta?.last_page || 1}</span>

            <button
                className="account-secondary"
                type="button"
                disabled={page >= (meta?.last_page || 1)}
                onClick={() => setPage(page + 1)}
            >
                {t('Next', 'التالي')}
            </button>
        </div>
    );
}

function DocumentWorkspace({
    organization,
    resource,
    warehouses,
    user,
    t,
}) {
    const client = useQueryClient();

    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState('');
    const [form, setForm] = useState(() => initialForm(resource));

    const canCreate = user.permissions?.includes('inventory.create');

    const canPost =
        user.permissions?.includes('inventory.approve') &&
        user.permissions?.includes('inventory.update');

    const canCancel = user.permissions?.includes('inventory.update');

    const path = `documents/${resource}`;

    const query = useQuery({
        queryKey: ['advanced-inventory', organization, resource, page],
        queryFn: () => inventory.list(organization, path, { page }),
    });

    const details = useQuery({
        queryKey: ['advanced-inventory-detail', organization, resource, selected],
        queryFn: () => inventory.show(organization, resource, selected),
        enabled: Boolean(selected),
    });

    const mutation = useMutation({
        mutationFn: ({ action, id, payload }) =>
            inventory.write(
                organization,
                action === 'create'
                    ? path
                    : `${path}/${id}/${action}`,
                payload
            ),

        onSuccess: (_, variables) => {
            client.invalidateQueries({
                queryKey: ['advanced-inventory', organization],
            });

            client.invalidateQueries({
                queryKey: ['advanced-inventory-detail', organization],
            });

            if (variables.action === 'create') {
                setForm(initialForm(resource));
            }
        },
    });

    function update(key, value) {
        setForm((previous) => ({
            ...previous,
            [key]: value,
        }));
    }

    function updateLine(index, key, value) {
        setForm((previous) => ({
            ...previous,
            lines: previous.lines.map((line, position) =>
                position === index
                    ? { ...line, [key]: value }
                    : line
            ),
        }));
    }

    function field(key, value, onChange) {
        const label = fieldLabels[key] || [key, key];

        return (
            <label className="account-field" key={key}>
                <span>{t(...label)}</span>

                {key === 'warehouse_id' ? (
                    <select
                        required
                        value={value}
                        onChange={(event) => onChange(event.target.value)}
                    >
                        <option value="">
                            {t('Select warehouse', 'اختر المستودع')}
                        </option>

                        {warehouses.filter((item) => item.is_active).map((item) => (
                            <option key={item.id} value={item.id}>
                                {t(item.name_en, item.name_ar)}
                            </option>
                        ))}
                    </select>
                ) : key === 'type' ? (
                    <select
                        value={value}
                        onChange={(event) => onChange(event.target.value)}
                    >
                        <option value="damaged">{t('Damaged', 'تالف')}</option>
                        <option value="expired">{t('Expired', 'منتهي')}</option>
                    </select>
                ) : key === 'condition' ? (
                    <select value={value} onChange={(event) => onChange(event.target.value)}>
                        <option value="good">{t('Good', 'سليم')}</option>
                    </select>
                ) : (
                    <input
                        type={
                            key.endsWith('_milli') ||
                            (key.endsWith('_id') && !key.endsWith('public_id'))
                                ? 'number'
                                : 'text'
                        }
                        min={key === 'counted_milli' ? 0 : 1}
                        value={value}
                        required={
                            key !== 'stock_batch_id' &&
                            !(key === 'reason' && resource === 'reconciliations')
                        }
                        onChange={(event) => onChange(event.target.value)}
                    />
                )}
            </label>
        );
    }

    function submit(event) {
        event.preventDefault();

        const payload = { ...form };

        if (payload.stock_batch_id === '') {
            payload.stock_batch_id = null;
        }

        mutation.mutate({
            action: 'create',
            payload,
        });
    }

    const document = details.data?.document;

    return (
        <div className="account-stack">
            {canCreate && (
                <section className="account-panel">
                    <h2>{t('Create document', 'إنشاء مستند')}</h2>

                    <form className="account-stack" onSubmit={submit}>
                        {Object.entries(form)
                            .filter(([key]) => !['request_key', 'lines'].includes(key))
                            .map(([key, value]) =>
                                field(key, value, (next) => update(key, next))
                            )}

                        {form.lines?.map((line, index) => (
                            <div className="account-panel" key={index}>
                                <h3>{t('Line', 'البند')} {index + 1}</h3>

                                {Object.entries(line).map(([key, value]) =>
                                    field(
                                        key,
                                        value,
                                        (next) => updateLine(index, key, next)
                                    )
                                )}

                                <button
                                    type="button"
                                    className="account-secondary"
                                    disabled={form.lines.length <= 1}
                                    onClick={() =>
                                        update(
                                            'lines',
                                            form.lines.filter((_, i) => i !== index)
                                        )
                                    }
                                >
                                    {t('Remove line', 'حذف البند')}
                                </button>
                            </div>
                        ))}

                        {form.lines && (
                            <button
                                type="button"
                                className="account-secondary"
                                disabled={form.lines.length >= 100}
                                onClick={() =>
                                    update('lines', [
                                        ...form.lines,
                                        { ...lineDefaults[resource] },
                                    ])
                                }
                            >
                                {t('Add line', 'إضافة بند')}
                            </button>
                        )}

                        <small>
                            {t(
                                '1000 milli = 1 unit.',
                                '1000 من الألف تساوي وحدة واحدة.'
                            )}
                        </small>

                        <button className="account-primary" disabled={mutation.isPending}>
                            {t('Create draft', 'إنشاء مسودة')}
                        </button>
                    </form>
                </section>
            )}

            <ErrorMessage error={mutation.error} />

            {mutation.isSuccess && (
                <p role="status">{t('Operation successful', 'تمت العملية بنجاح')}</p>
            )}

            <section className="account-panel">
                <h2>{t('Documents', 'المستندات')}</h2>

                <ErrorMessage error={query.error} />

                {query.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

                <div style={{ overflowX: 'auto' }}>
                    <table>
                        <thead>
                            <tr>
                                <th>{t('Reference', 'المرجع')}</th>
                                <th>{t('Status', 'الحالة')}</th>
                                <th>{t('Date', 'التاريخ')}</th>
                                <th>{t('Action', 'الإجراء')}</th>
                            </tr>
                        </thead>

                        <tbody>
                            {query.data?.items?.map((item) => (
                                <tr key={item.id}>
                                    <td>{item.reference}</td>
                                    <td>{item.status}</td>
                                    <td>{item.created_at}</td>
                                    <td>
                                        <button
                                            className="account-secondary"
                                            onClick={() => setSelected(item.public_id)}
                                        >
                                            {t('View', 'عرض')}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pager page={page} setPage={setPage} meta={query.data?.meta} t={t} />
            </section>

            <ErrorMessage error={details.error} />

            {document && (
                <section className="account-panel">
                    <h2>{document.reference}</h2>

                    <p>{t('Public ID', 'المعرف')}: {document.public_id}</p>
                    <p>{t('Status', 'الحالة')}: {document.status}</p>

                    {Object.entries(document).map(([key, value]) => (
                        <p key={key}>
                            {key}: {String(value ?? '-')}
                        </p>
                    ))}

                    {details.data.lines?.map((line) => (
                        <div className="account-panel" key={line.id}>
                            {Object.entries(line).map(([key, value]) => (
                                <p key={key}>{key}: {String(value ?? '-')}</p>
                            ))}
                        </div>
                    ))}

                    {document.status === 'draft' && (
                        <div style={{ display: 'flex', gap: 10 }}>
                            {canPost && (
                                <button
                                    className="account-primary"
                                    disabled={mutation.isPending}
                                    onClick={() => mutation.mutate({
                                        action: 'post',
                                        id: document.public_id,
                                    })}
                                >
                                    {t('Approve & Post', 'اعتماد وترحيل')}
                                </button>
                            )}

                            {canCancel && (
                                <button
                                    className="account-secondary"
                                    disabled={mutation.isPending}
                                    onClick={() => mutation.mutate({
                                        action: 'cancel',
                                        id: document.public_id,
                                    })}
                                >
                                    {t('Cancel', 'إلغاء')}
                                </button>
                            )}
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}

function LocationWorkspace({ organization, warehouses, user, t }) {
    const client = useQueryClient();
    const [warehouse, setWarehouse] = useState('');
    const [page, setPage] = useState(1);
    const [editing, setEditing] = useState('');

    const empty = {
        code: '',
        name_en: '',
        name_ar: '',
        zone: '',
        aisle: '',
        rack: '',
        shelf: '',
    };

    const [form, setForm] = useState(empty);

    const path = `warehouses/${warehouse}/locations`;

    const query = useQuery({
        queryKey: ['advanced-locations', organization, warehouse, page],
        queryFn: () => inventory.list(organization, path, { page }),
        enabled: Boolean(warehouse),
    });

    const mutation = useMutation({
        mutationFn: ({ endpoint, payload, method }) =>
            inventory.write(organization, endpoint, payload, method),

        onSuccess: () => {
            client.invalidateQueries({
                queryKey: ['advanced-locations', organization, warehouse],
            });

            setForm(empty);
            setEditing('');
        },
    });

    const canCreate = user.permissions?.includes('warehouses.create');
    const canUpdate = user.permissions?.includes('warehouses.update');

    return (
        <section className="account-panel account-stack">
            <h2>{t('Warehouse Locations', 'مواقع التخزين')}</h2>

            <select
                value={warehouse}
                onChange={(event) => {
                    setWarehouse(event.target.value);
                    setPage(1);
                    setEditing('');
                    setForm(empty);
                }}
            >
                <option value="">{t('Select warehouse', 'اختر المستودع')}</option>

                {warehouses.map((item) => (
                    <option key={item.id} value={item.id}>
                        {t(item.name_en, item.name_ar)}
                    </option>
                ))}
            </select>

            {warehouse && (editing ? canUpdate : canCreate) && (
                <form
                    className="account-stack"
                    onSubmit={(event) => {
                        event.preventDefault();

                        mutation.mutate({
                            endpoint: editing ? `${path}/${editing}` : path,
                            payload: form,
                            method: editing ? 'put' : 'post',
                        });
                    }}
                >
                    {Object.entries(form).map(([key, value]) => (
                        <label className="account-field" key={key}>
                            <span>{key}</span>

                            <input
                                required={['code', 'name_en', 'name_ar'].includes(key)}
                                value={value}
                                onChange={(event) =>
                                    setForm({ ...form, [key]: event.target.value })
                                }
                            />
                        </label>
                    ))}

                    <button className="account-primary" disabled={mutation.isPending}>
                        {editing
                            ? t('Update location', 'تعديل الموقع')
                            : t('Create location', 'إضافة موقع')}
                    </button>

                    {editing && (
                        <button
                            type="button"
                            className="account-secondary"
                            onClick={() => {
                                setEditing('');
                                setForm(empty);
                            }}
                        >
                            {t('Cancel edit', 'إلغاء التعديل')}
                        </button>
                    )}
                </form>
            )}

            <ErrorMessage error={query.error || mutation.error} />

            {query.data?.items?.map((item) => (
                <div className="account-panel" key={item.id}>
                    <strong>{item.code} - {t(item.name_en, item.name_ar)}</strong>

                    <p>{[item.zone, item.aisle, item.rack, item.shelf].filter(Boolean).join(' / ')}</p>

                    <p>{item.is_active ? t('Active', 'فعال') : t('Inactive', 'غير فعال')}</p>

                    {canUpdate && (
                        <>
                            <button
                                className="account-secondary"
                                onClick={() => {
                                    setEditing(item.public_id);
                                    setForm(Object.fromEntries(
                                        Object.keys(empty).map((key) => [
                                            key,
                                            item[key] ?? '',
                                        ])
                                    ));
                                }}
                            >
                                {t('Edit', 'تعديل')}
                            </button>

                            <button
                                className="account-secondary"
                                disabled={mutation.isPending}
                                onClick={() => mutation.mutate({
                                    endpoint: `${path}/${item.public_id}/status`,
                                    payload: { is_active: !item.is_active },
                                    method: 'patch',
                                })}
                            >
                                {item.is_active
                                    ? t('Deactivate', 'تعطيل')
                                    : t('Activate', 'تفعيل')}
                            </button>
                        </>
                    )}
                </div>
            ))}

            {warehouse && (
                <Pager page={page} setPage={setPage} meta={query.data?.meta} t={t} />
            )}
        </section>
    );
}

function BatchWorkspace({ organization, t }) {
    const [page, setPage] = useState(1);
    const [expiry, setExpiry] = useState('');

    const query = useQuery({
        queryKey: ['advanced-batches', organization, expiry, page],
        queryFn: () => inventory.list(
            organization,
            'batches',
            { page, expiry: expiry || undefined }
        ),
    });

    return (
        <section className="account-panel account-stack">
            <h2>{t('Stock Batches', 'دفعات المخزون')}</h2>

            <select
                value={expiry}
                onChange={(event) => {
                    setExpiry(event.target.value);
                    setPage(1);
                }}
            >
                <option value="">{t('All batches', 'جميع الدفعات')}</option>
                <option value="expired">{t('Expired', 'منتهية')}</option>
                <option value="expiring">{t('Expiring within 30 days', 'تنتهي خلال 30 يوما')}</option>
                <option value="valid">{t('Valid', 'صالحة')}</option>
            </select>

            <ErrorMessage error={query.error} />

            {query.isPending && <p>{t('Loading...', 'جاري التحميل...')}</p>}

            <div style={{ overflowX: 'auto' }}>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>{t('Batch', 'الدفعة')}</th>
                            <th>{t('Quantity', 'الكمية')}</th>
                            <th>{t('Expiry', 'الانتهاء')}</th>
                            <th>{t('Status', 'الحالة')}</th>
                        </tr>
                    </thead>

                    <tbody>
                        {query.data?.items?.map((item) => (
                            <tr key={item.id}>
                                <td>{item.id}</td>
                                <td>{item.batch_number}</td>
                                <td>{Number(item.quantity_milli) / 1000}</td>
                                <td>{item.expires_at || '-'}</td>
                                <td>{item.status}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <Pager page={page} setPage={setPage} meta={query.data?.meta} t={t} />
        </section>
    );
}

function InventoryDashboard({ user }) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith('ar');
    const t = (english, arabic) => ar ? arabic : english;

    const [organization, setOrganization] = useState('');
    const [organizationPage, setOrganizationPage] = useState(1);
    const [warehousePage, setWarehousePage] = useState(1);
    const [resource, setResource] = useState('locations');

    const organizations = useQuery({
        queryKey: ['advanced-inventory-organizations', organizationPage],
        queryFn: () => adminBusinessService.organizations({
            page: organizationPage,
        }),
    });

    const warehouses = useQuery({
        queryKey: ['advanced-inventory-warehouses', organization, warehousePage],
        queryFn: () => inventory.list(
            organization,
            'warehouses',
            { page: warehousePage }
        ),
        enabled: Boolean(organization),
    });

    const warehouseItems = warehouses.data?.items || [];

    return (
        <div className="account-stack">
            <h1>{t('Advanced Inventory', 'المخزون المتقدم')}</h1>

            <section className="account-panel account-stack">
                <label className="account-field">
                    <span>{t('Organization', 'المؤسسة')}</span>

                    <select
                        value={organization}
                        onChange={(event) => {
                            setOrganization(event.target.value);
                            setWarehousePage(1);
                        }}
                    >
                        <option value="">
                            {t('Select organization', 'اختر المؤسسة')}
                        </option>

                        {organizations.data?.items?.map((item) => (
                            <option key={item.public_id} value={item.public_id}>
                                {item.commercial_name || item.legal_name}
                            </option>
                        ))}
                    </select>
                </label>

                <Pager
                    page={organizationPage}
                    setPage={(next) => {
                        setOrganization('');
                        setOrganizationPage(next);
                    }}
                    meta={organizations.data?.meta}
                    t={t}
                />

                <ErrorMessage error={organizations.error || warehouses.error} />
            </section>

            {organization && (
                <>
                    <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
                        {tabs.map(([key, english, arabic]) => (
                            <button
                                key={key}
                                className={
                                    resource === key
                                        ? 'account-primary'
                                        : 'account-secondary'
                                }
                                onClick={() => setResource(key)}
                            >
                                {t(english, arabic)}
                            </button>
                        ))}
                    </div>

                    {resource !== 'batches' && (
                        <Pager
                            page={warehousePage}
                            setPage={setWarehousePage}
                            meta={warehouses.data?.meta}
                            t={t}
                        />
                    )}

                    {resource === 'locations' ? (
                        <LocationWorkspace
                            key={`${organization}:${warehousePage}`}
                            organization={organization}
                            warehouses={warehouseItems}
                            user={user}
                            t={t}
                        />
                    ) : resource === 'batches' ? (
                        <BatchWorkspace
                            key={organization}
                            organization={organization}
                            t={t}
                        />
                    ) : (
                        <DocumentWorkspace
                            key={`${organization}:${resource}:${warehousePage}`}
                            organization={organization}
                            resource={resource}
                            warehouses={warehouseItems}
                            user={user}
                            t={t}
                        />
                    )}
                </>
            )}
        </div>
    );
}

export default function AdminAdvancedInventoryPage() {
    const user = useAuthStore((state) => state.user);

    if (!canViewAdvancedInventory(user)) {
        return <Navigate to="/forbidden" replace />;
    }

    return <InventoryDashboard user={user} />;
}
