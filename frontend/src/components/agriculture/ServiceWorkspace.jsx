import { useState } from 'react';

export function ServiceForm({
    fields,
    initial = {},
    onSubmit,
    pending,
    label,
}) {
    const [values, setValues] = useState(initial);

    function submit(event) {
        event.preventDefault();

        const payload = {};

        fields.forEach(field => {
            const value = values[field.key] ?? field.default ?? '';

            if (field.type === 'checkbox') {
                payload[field.key] = Boolean(value);
            } else if (value === '') {
                payload[field.key] = null;
            } else if (field.type === 'number') {
                payload[field.key] = Number(value);
            } else {
                payload[field.key] = value;
            }
        });

        onSubmit(payload);
    }

    return (
        <form onSubmit={submit} className="account-panel account-stack">
            <fieldset disabled={pending} className="grid gap-4 md:grid-cols-2">
                {fields.map(field => {
                    const value =
                        values[field.key] ?? field.default ?? '';

                    const change = next => setValues(previous => ({
                        ...previous,
                        [field.key]: next,
                    }));

                    return (
                        <label key={field.key} className="account-field">
                            <span>{field.label}</span>

                            {field.type === 'select' ? (
                                <select
                                    required={field.required}
                                    value={value}
                                    onChange={event => change(event.target.value)}
                                >
                                    <option value="">—</option>

                                    {field.options.map(option => (
                                        <option key={option} value={option}>
                                            {option.replaceAll('_', ' ')}
                                        </option>
                                    ))}
                                </select>
                            ) : field.type === 'textarea' ? (
                                <textarea
                                    rows={4}
                                    required={field.required}
                                    maxLength={field.maxLength}
                                    value={value}
                                    onChange={event => change(event.target.value)}
                                />
                            ) : field.type === 'checkbox' ? (
                                <input
                                    type="checkbox"
                                    checked={Boolean(value)}
                                    onChange={event => change(event.target.checked)}
                                />
                            ) : (
                                <input
                                    type={field.type || 'text'}
                                    value={value}
                                    required={field.required}
                                    readOnly={field.readOnly}
                                    min={field.min}
                                    max={field.max}
                                    step={field.step}
                                    pattern={field.pattern}
                                    maxLength={field.maxLength}
                                    onChange={event => change(event.target.value)}
                                />
                            )}
                        </label>
                    );
                })}
            </fieldset>

            <button
                type="submit"
                disabled={pending}
                className="account-primary"
            >
                {pending ? '...' : label}
            </button>
        </form>
    );
}

export function RecordList({ query, render, t }) {
    if (query.isPending) {
        return <p>{t('Loading...', 'جاري التحميل...')}</p>;
    }

    if (query.isError) {
        return (
            <p role="alert" className="text-red-700">
                {query.error?.response?.data?.message ||
                    t('Unable to load records.', 'تعذر تحميل السجلات.')}
            </p>
        );
    }

    const records = query.data?.data || query.data?.items || [];

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {!records.length && (
                <p>{t('No records.', 'لا توجد سجلات.')}</p>
            )}

            {records.map(record => (
                <article
                    key={record.public_id || record.id}
                    className="account-panel account-stack"
                >
                    {render(record)}
                </article>
            ))}
        </div>
    );
}

export function PageControls({ data, page, setPage, t }) {
    return (
        <div className="flex items-center justify-center gap-4">
            <button
                className="account-secondary"
                disabled={page <= 1}
                onClick={() => setPage(page - 1)}
            >
                {t('Previous', 'السابق')}
            </button>

            <span>{page} / {data?.last_page || 1}</span>

            <button
                className="account-secondary"
                disabled={page >= (data?.last_page || 1)}
                onClick={() => setPage(page + 1)}
            >
                {t('Next', 'التالي')}
            </button>
        </div>
    );
}

export function MutationError({ mutation, t }) {
    if (!mutation.isError) return null;

    const response = mutation.error?.response;
    const errors = response?.data?.errors || {};

    return (
        <div role="alert" className="rounded-xl bg-red-50 p-4 text-red-800">
            <p>
                {response?.data?.message ||
                    t('Request failed.', 'تعذر تنفيذ الطلب.')}
            </p>

            {Object.entries(errors).map(([key, messages]) => (
                <p key={key}>
                    {key}: {Array.isArray(messages)
                        ? messages.join(', ')
                        : messages}
                </p>
            ))}
        </div>
    );
}