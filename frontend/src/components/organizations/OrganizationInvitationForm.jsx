import { useState } from "react";
import { useTranslation } from "react-i18next";

import organizationService from "../../services/organizationService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function OrganizationInvitationForm({
    initialToken = "",
    onAccepted,
    onCancel,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [token, setToken] = useState(initialToken);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    async function submit(event) {
        event.preventDefault();

        if (busy) return;

        setError("");

        if (!/^[a-f0-9]{64}$/.test(token.trim())) {
            setError(t(
                "رمز الدعوة غير صالح.",
                "Invalid invitation token."
            ));

            return;
        }

        setBusy(true);

        try {
            const result =
                await organizationService.acceptInvitation(
                    token.trim()
                );

            setToken("");
            onAccepted?.(result);
        } catch (exception) {
            setError(
                normalizeApiError(exception).message
            );
        } finally {
            setBusy(false);
        }
    }

    return (
        <form className="account-form" onSubmit={submit}>
            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            <label className="account-field">
                <span>
                    {t("رمز الدعوة", "Invitation token")}
                </span>

                <input
                    required
                    dir="ltr"
                    minLength={64}
                    maxLength={64}
                    autoComplete="off"
                    value={token}
                    disabled={busy}
                    onChange={(event) =>
                        setToken(event.target.value)
                    }
                />
            </label>

            <div className="account-notice">
                {t(
                    "استخدم رمز الدعوة المرسل إلى بريدك الإلكتروني.",
                    "Use the invitation token sent to your email."
                )}
            </div>

            <div className="onboarding-actions">
                <button
                    className="account-primary"
                    disabled={busy || token.length !== 64}
                >
                    {busy
                        ? t("جاري القبول...", "Accepting...")
                        : t("قبول الدعوة", "Accept invitation")}
                </button>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={busy}
                    onClick={onCancel}
                >
                    {t("إلغاء", "Cancel")}
                </button>
            </div>
        </form>
    );
}
