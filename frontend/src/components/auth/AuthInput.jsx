import { useId, useState } from "react";
import { Eye, EyeOff } from "lucide-react";
import { useTranslation } from "react-i18next";

export default function AuthInput({
    label,
    error,
    type = "text",
    ...props
}) {
    const id = useId();
    const [visible, setVisible] = useState(false);
    const { i18n } = useTranslation();

    const ar = i18n.language?.startsWith("ar");
    const password = type === "password";

    const input = (
        <input
            {...props}
            id={id}
            className="auth-input"
            type={password && visible ? "text" : type}
            aria-invalid={Boolean(error)}
            aria-describedby={error ? `${id}-error` : undefined}
        />
    );

    return (
        <div className="auth-field">
            <label htmlFor={id}>{label}</label>

            {password ? (
                <div className="auth-password">
                    {input}

                    <button
                        type="button"
                        aria-label={
                            visible
                                ? ar ? "إخفاء كلمة المرور" : "Hide password"
                                : ar ? "إظهار كلمة المرور" : "Show password"
                        }
                        onClick={() => setVisible(previous => !previous)}
                    >
                        {visible
                            ? <EyeOff size={19} />
                            : <Eye size={19} />}
                    </button>
                </div>
            ) : input}

            {error && (
                <span
                    id={`${id}-error`}
                    className="auth-field-error"
                    role="alert"
                >
                    {error}
                </span>
            )}
        </div>
    );
}