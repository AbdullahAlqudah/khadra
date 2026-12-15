import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router-dom";
import { LockKeyhole } from "lucide-react";

import authService from "../../services/authService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";

const initialForm = {
    current_password: "",
    password: "",
    password_confirmation: "",
};

export default function ChangePasswordForm() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const navigate = useNavigate();
    const queryClient = useQueryClient();

    const [form, setForm] = useState(initialForm);
    const [error, setError] = useState("");

    const mutation = useMutation({
        mutationFn: authService.changePassword,

        onSuccess: async () => {
            setForm(initialForm);

            try {
                await authService.logout();
            } catch {
                // Local session state must still be cleared.
            } finally {
                useAuthStore.getState().invalidateSession();
                queryClient.clear();
                navigate("/auth/login", { replace: true });
            }
        },

        onError: (exception) => {
            const normalized = normalizeApiError(exception);

            const messages = Object.values(
                normalized.errors || {}
            ).flat();

            setError(
                messages.length
                    ? messages.join(" — ")
                    : normalized.message
            );
        },
    });

    function submit(event) {
        event.preventDefault();
        setError("");

        if (form.password !== form.password_confirmation) {
            setError(
                ar
                    ? "كلمتا المرور غير متطابقتين"
                    : "Passwords do not match"
            );

            return;
        }

        if (
            form.password.length < 12 ||
            new TextEncoder().encode(form.password).length > 72
        ) {
            setError(
                ar
                    ? "كلمة المرور يجب أن تكون 12 حرفاً على الأقل ولا تتجاوز 72 بايت."
                    : "Password must be at least 12 characters and at most 72 bytes."
            );

            return;
        }

        mutation.mutate(form);
    }

    const fields = [
        {
            name: "current_password",
            label: ar ? "كلمة المرور الحالية" : "Current password",
            autocomplete: "current-password",
        },
        {
            name: "password",
            label: ar ? "كلمة المرور الجديدة" : "New password",
            autocomplete: "new-password",
        },
        {
            name: "password_confirmation",
            label: ar ? "تأكيد كلمة المرور" : "Confirm password",
            autocomplete: "new-password",
        },
    ];

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <LockKeyhole size={24} />

                <div>
                    <h2>
                        {ar ? "تغيير كلمة المرور" : "Change password"}
                    </h2>

                    <p>
                        {ar
                            ? "حافظ على أمان حسابك"
                            : "Keep your account secure"}
                    </p>
                </div>
            </div>

            <form className="account-form" onSubmit={submit}>
                {error && (
                    <div className="account-error" role="alert">
                        {error}
                    </div>
                )}

                {fields.map((field) => (
                    <label
                        className="account-field"
                        key={field.name}
                    >
                        <span>{field.label}</span>

                        <input
                            type="password"
                            required
                            autoComplete={field.autocomplete}
                            value={form[field.name]}
                            onChange={(event) =>
                                setForm((previous) => ({
                                    ...previous,
                                    [field.name]: event.target.value,
                                }))
                            }
                        />
                    </label>
                ))}

                <div className="account-notice">
                    {ar
                        ? "استخدم 12 حرفاً على الأقل، مع أحرف كبيرة وصغيرة وأرقام ورموز."
                        : "Use at least 12 characters, including uppercase, lowercase, numbers and symbols."}
                </div>

                <button
                    className="account-primary"
                    disabled={mutation.isPending}
                >
                    {mutation.isPending
                        ? ar ? "جاري التحديث..." : "Updating..."
                        : ar ? "تغيير كلمة المرور" : "Change password"}
                </button>
            </form>
        </section>
    );
}