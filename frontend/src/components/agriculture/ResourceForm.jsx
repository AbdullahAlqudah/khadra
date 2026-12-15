import { useState } from 'react';

export default function ResourceForm({
    fields,
    onSubmit,
    pending = false,
    label = 'Save',
    initial = {},
}) {
    const [values, setValues] = useState(initial);

    function submit(event) {
        event.preventDefault();

        const payload = {};

        for (const field of fields) {
            const value =
                values[field.key] ?? field.default ?? '';

            if (field.type === 'checkbox') {
                payload[field.key] = Boolean(value);
            } else if (value === '') {
                payload[field.key] = null;
            } else if (field.type === 'number') {
                payload[field.key] = Number(value);
            } else {
                payload[field.key] = value;
            }
        }

        onSubmit(payload);
    }

    return (
        <form className="account-stack" onSubmit={submit}>
            {fields.map((field) => {
                const value =
                    values[field.key] ?? field.default ?? '';

                const change = (next) => {
                    setValues((previous) => ({
                        ...previous,
                        [field.key]: next,
                    }));
                };

                return (
                    <label
                        key={field.key}
                        className="account-stack"
                    >
                        <span>
                            {field.label}
                            {field.required && ' *'}
                        </span>

                        {field.type === 'select' ? (
                            <select
                                className="account-field"
                                value={value}
                                required={field.required}
                                disabled={pending}
                                onChange={(event) =>
                                    change(event.target.value)
                                }
                            >
                                <option value="">--</option>

                                {(field.options || []).map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        ) : field.type === 'textarea' ? (
                            <textarea
                                className="account-field"
                                value={value}
                                required={field.required}
                                disabled={pending}
                                maxLength={field.maxLength || 5000}
                                onChange={(event) =>
                                    change(event.target.value)
                                }
                            />
                        ) : field.type === 'checkbox' ? (
                            <input
                                type="checkbox"
                                checked={Boolean(value)}
                                disabled={pending}
                                onChange={(event) =>
                                    change(event.target.checked)
                                }
                            />
                        ) : (
                            <input
                                className="account-field"
                                type={field.type || 'text'}
                                value={value}
                                required={field.required}
                                disabled={pending}
                                min={field.min}
                                max={field.max}
                                step={field.step}
                                maxLength={field.maxLength}
                                onChange={(event) =>
                                    change(event.target.value)
                                }
                            />
                        )}
                    </label>
                );
            })}

            <button
                type="submit"
                className="account-primary"
                disabled={pending}
            >
                {pending ? '...' : label}
            </button>
        </form>
    );
}