import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { ShieldCheck, ShieldAlert } from "lucide-react";

import authService from "../../services/authService";
import { normalizeApiError } from "../../utils/apiErrors";

export default function TwoFactorSettings() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const t = (arabic, english) => ar ? arabic : english;

    const [password, setPassword] = useState("");
    const [code, setCode] = useState("");
    const [recoveryCode, setRecoveryCode] = useState("");
    const [useRecovery, setUseRecovery] = useState(false);

    const [setup, setSetup] = useState(null);
    const [recoveryCodes, setRecoveryCodes] = useState([]);

    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");

    const status = useQuery({
        queryKey: ["account", "two-factor"],
        queryFn: async () => {
            const response = await authService.twoFactorStatus();
            return response.data;
        },
        staleTime: 0,
        retry: false,
    });

    const enabled =
        status.data?.enabled ??
        status.data?.two_factor_enabled ??
        status.data?.is_enabled;

    function clearCredentials() {
        setPassword("");
        setCode("");
        setRecoveryCode("");
    }

    async function execute(action, message, refresh = true) {
        if (busy) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            await action();

            if (refresh) {
                await status.refetch();
            }

            setSuccess(message);
        } catch (exception) {
            const normalized = normalizeApiError(exception);

            const messages = Object.values(
                normalized.errors || {}
            ).flat();

            setError(
                messages.length
                    ? messages.join(" — ")
                    : normalized.message
            );
        } finally {
            setBusy(false);
        }
    }

    function startSetup(event) {
        event.preventDefault();

        execute(async () => {
            const response = await authService.setupTwoFactor({
                password,
            });

            setSetup(response.data);
            clearCredentials();
        }, t(
            "تم بدء إعداد المصادقة الثنائية",
            "Two-factor setup initiated"
        ), false);
    }

    function confirmSetup(event) {
        event.preventDefault();

        execute(async () => {
            const response = await authService.confirmTwoFactor({
                password,
                code,
            });

            setRecoveryCodes(
                response.data?.recovery_codes || []
            );

            setSetup(null);
            clearCredentials();
        }, t(
            "تم تفعيل المصادقة الثنائية",
            "Two-factor authentication enabled"
        ));
    }

    function managementPayload() {
        return {
            password,
            ...(useRecovery
                ? { recovery_code: recoveryCode.trim() }
                : { code }),
        };
    }

    function regenerateCodes() {
        if (!window.confirm(t(
            "سيتم إلغاء رموز الاسترداد السابقة. هل تريد المتابعة؟",
            "Previous recovery codes will become invalid. Continue?"
        ))) return;

        execute(async () => {
            const response =
                await authService.regenerateRecoveryCodes(
                    managementPayload()
                );

            setRecoveryCodes(
                response.data?.recovery_codes || []
            );

            clearCredentials();
        }, t(
            "تم تجديد رموز الاسترداد",
            "Recovery codes regenerated"
        ));
    }

    function disableTwoFactor() {
        if (!window.confirm(t(
            "هل تريد إلغاء المصادقة الثنائية؟",
            "Disable two-factor authentication?"
        ))) return;

        execute(async () => {
            await authService.disableTwoFactor(
                managementPayload()
            );

            setSetup(null);
            setRecoveryCodes([]);
            clearCredentials();
        }, t(
            "تم إلغاء المصادقة الثنائية",
            "Two-factor authentication disabled"
        ));
    }

    const validManagement =
        password.length > 0 &&
        (useRecovery
            ? recoveryCode.trim().length > 0
            : /^[0-9]{6}$/.test(code));

    if (status.isPending) {
        return (
            <section className="account-panel" role="status">
                {t("جاري التحميل...", "Loading...")}
            </section>
        );
    }

    if (status.isError || typeof enabled !== "boolean") {
        return (
            <section className="account-panel">
                <div className="account-error" role="alert">
                    {status.isError
                        ? normalizeApiError(status.error).message
                        : t(
                            "تعذر تحديد حالة المصادقة الثنائية",
                            "Unable to determine two-factor status"
                        )}
                </div>

                <button
                    className="account-secondary"
                    onClick={() => status.refetch()}
                >
                    {t("إعادة المحاولة", "Retry")}
                </button>
            </section>
        );
    }

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <ShieldCheck size={25} />

                <div>
                    <h2>
                        {t(
                            "المصادقة الثنائية",
                            "Two-factor authentication"
                        )}
                    </h2>

                    <p>
                        {t(
                            "أضف طبقة حماية إضافية لحسابك",
                            "Add an extra layer of account protection"
                        )}
                    </p>
                </div>
            </div>

            <div className="account-form">
                <div className={
                    enabled ? "account-success" : "account-notice"
                }>
                    {enabled
                        ? t("المصادقة الثنائية مفعلة", "Two-factor enabled")
                        : t("المصادقة الثنائية غير مفعلة", "Two-factor disabled")}
                </div>

                {error && (
                    <div className="account-error" role="alert">
                        {error}
                    </div>
                )}

                {success && (
                    <div className="account-success" role="status">
                        {success}
                    </div>
                )}

                {!enabled && !setup && (
                    <form
                        className="account-form"
                        onSubmit={startSetup}
                    >
                        <label className="account-field">
                            <span>
                                {t("كلمة المرور الحالية", "Current password")}
                            </span>

                            <input
                                type="password"
                                required
                                autoComplete="current-password"
                                value={password}
                                onChange={(event) =>
                                    setPassword(event.target.value)
                                }
                            />
                        </label>

                        <button
                            className="account-primary"
                            disabled={busy || !password}
                        >
                            {t("إعداد المصادقة الثنائية", "Set up two-factor")}
                        </button>
                    </form>
                )}

                {!enabled && setup && (
                    <form
                        className="account-form"
                        onSubmit={confirmSetup}
                    >
                        <div className="account-notice">
                            {t(
                                "أضف مفتاح الإعداد إلى تطبيق المصادقة مثل Google Authenticator أو Microsoft Authenticator.",
                                "Add the setup key to an authenticator app such as Google Authenticator or Microsoft Authenticator."
                            )}
                        </div>

                        {(setup.secret || setup.manual_key) ? (
                            <label className="account-field">
                                <span>
                                    {t("مفتاح الإعداد", "Setup key")}
                                </span>

                                <input
                                    readOnly
                                    dir="ltr"
                                    value={
                                        setup.secret ||
                                        setup.manual_key
                                    }
                                />
                            </label>
                        ) : (
                            <div className="account-error">
                                {t(
                                    "مفتاح الإعداد غير متاح في استجابة الخادم.",
                                    "Setup key is unavailable in the server response."
                                )}
                            </div>
                        )}

                        <label className="account-field">
                            <span>
                                {t("كلمة المرور الحالية", "Current password")}
                            </span>

                            <input
                                type="password"
                                required
                                autoComplete="current-password"
                                value={password}
                                onChange={(event) =>
                                    setPassword(event.target.value)
                                }
                            />
                        </label>

                        <label className="account-field">
                            <span>
                                {t("رمز التحقق", "Verification code")}
                            </span>

                            <input
                                required
                                dir="ltr"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={6}
                                pattern="[0-9]{6}"
                                value={code}
                                onChange={(event) =>
                                    setCode(
                                        event.target.value
                                            .replace(/\D/g, "")
                                            .slice(0, 6)
                                    )
                                }
                            />
                        </label>

                        <button
                            className="account-primary"
                            disabled={
                                busy ||
                                !password ||
                                !/^[0-9]{6}$/.test(code)
                            }
                        >
                            {t("تأكيد التفعيل", "Confirm activation")}
                        </button>

                        <button
                            type="button"
                            className="account-secondary"
                            disabled={busy}
                            onClick={() => {
                                setSetup(null);
                                clearCredentials();
                            }}
                        >
                            {t("رجوع", "Back")}
                        </button>
                    </form>
                )}

                {enabled && (
                    <div className="account-form">
                        <label className="account-field">
                            <span>
                                {t("كلمة المرور الحالية", "Current password")}
                            </span>

                            <input
                                type="password"
                                autoComplete="current-password"
                                value={password}
                                onChange={(event) =>
                                    setPassword(event.target.value)
                                }
                            />
                        </label>

                        <label className="account-toggle">
                            <span>
                                {t(
                                    "استخدام رمز استرداد",
                                    "Use a recovery code"
                                )}
                            </span>

                            <input
                                type="checkbox"
                                checked={useRecovery}
                                onChange={(event) => {
                                    setUseRecovery(event.target.checked);
                                    setCode("");
                                    setRecoveryCode("");
                                }}
                            />
                        </label>

                        <label className="account-field">
                            <span>
                                {useRecovery
                                    ? t("رمز الاسترداد", "Recovery code")
                                    : t("رمز التحقق", "Verification code")}
                            </span>

                            <input
                                dir="ltr"
                                inputMode={useRecovery ? "text" : "numeric"}
                                maxLength={useRecovery ? 32 : 6}
                                autoComplete="one-time-code"
                                value={useRecovery ? recoveryCode : code}
                                onChange={(event) => {
                                    if (useRecovery) {
                                        setRecoveryCode(event.target.value);
                                    } else {
                                        setCode(
                                            event.target.value
                                                .replace(/\D/g, "")
                                                .slice(0, 6)
                                        );
                                    }
                                }}
                            />
                        </label>

                        <button
                            className="account-secondary"
                            disabled={busy || !validManagement}
                            onClick={regenerateCodes}
                        >
                            {t(
                                "تجديد رموز الاسترداد",
                                "Regenerate recovery codes"
                            )}
                        </button>

                        <button
                            className="account-danger"
                            disabled={busy || !validManagement}
                            onClick={disableTwoFactor}
                        >
                            {t(
                                "إلغاء المصادقة الثنائية",
                                "Disable two-factor authentication"
                            )}
                        </button>
                    </div>
                )}

                {recoveryCodes.length > 0 && (
                    <div className="account-recovery">
                        <div className="account-section-heading">
                            <ShieldAlert size={22} />

                            <h3>
                                {t("رموز الاسترداد", "Recovery codes")}
                            </h3>
                        </div>

                        <p>
                            {t(
                                "احفظ هذه الرموز في مكان آمن. لا تشاركها مع أي شخص.",
                                "Store these codes securely. Never share them."
                            )}
                        </p>

                        <div className="account-recovery-grid" dir="ltr">
                            {recoveryCodes.map((item) => (
                                <code key={item}>{item}</code>
                            ))}
                        </div>

                        <button
                            className="account-secondary"
                            onClick={() => setRecoveryCodes([])}
                        >
                            {t("تم حفظ الرموز", "I saved the codes")}
                        </button>
                    </div>
                )}
            </div>
        </section>
    );
}