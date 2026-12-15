import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { useNavigate, Link } from "react-router-dom";

import {
    Sprout,
    Truck,
    Trees,
    Wrench,
    Store,
    GraduationCap,
    CheckCircle2,
    Building2,
} from "lucide-react";

import partnerService, {
    partnerActivities,
} from "../../services/partnerService";

import { normalizeApiError } from "../../utils/apiErrors";
import { useWorkspaceStore } from "../../stores/workspaceStore";

import { useAuthStore } from "../../stores/authStore";
import "../../styles/onboarding.css";

const icons = {
    supplier: Truck,
    nursery: Trees,
    service_provider: Wrench,
    marketplace_seller: Store,
    agricultural_expert: GraduationCap,
};

const descriptions = {
    supplier: {
        ar: "توريد المنتجات والمستلزمات الزراعية.",
        en: "Supply agricultural products and materials.",
    },

    nursery: {
        ar: "إنتاج وبيع النباتات والأشجار والشتلات.",
        en: "Produce and sell plants, trees and seedlings.",
    },

    service_provider: {
        ar: "تقديم الخدمات الزراعية والصيانة والتنفيذ.",
        en: "Provide agricultural and maintenance services.",
    },

    marketplace_seller: {
        ar: "عرض وبيع المنتجات عبر السوق الإلكتروني.",
        en: "List and sell products through the marketplace.",
    },

    agricultural_expert: {
        ar: "تقديم الاستشارات والخبرات الزراعية.",
        en: "Provide agricultural expertise and consultations.",
    },
};

export default function PartnerRegistrationPage() {
    const { i18n } = useTranslation();
    const navigate = useNavigate();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [activities, setActivities] = useState([]);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [registered, setRegistered] = useState(false);

    const userId = useAuthStore(state => state.user?.id);

    const workspaces = useWorkspaceStore(
        state => state.workspaces
    );

    const loadWorkspaces = useWorkspaceStore(
        state => state.loadWorkspaces
    );

    const existingPartner = workspaces.some(
        workspace => workspace.type === "partner"
    );

    useEffect(() => {
        if (userId) {
            loadWorkspaces().catch(() => {});
        }
    }, [userId, loadWorkspaces]);

    async function continueVerification() {
        if (busy) return;

        setBusy(true);
        setError("");

        try {
            const store = useWorkspaceStore.getState();

            const available = await store.refreshForUser(userId);

            if (useAuthStore.getState().user?.id !== userId) {
                return;
            }

            const partners = available.filter(
                workspace => workspace.type === "partner"
            );

            if (partners.length === 1) {
                const selected = await store.selectWorkspace(
                    partners[0].key
                );

                if (
                    selected?.type === "partner" &&
                    useAuthStore.getState().user?.id === userId
                ) {
                    navigate("/account/verification", {
                        replace: true,
                    });

                    return;
                }
            }

            navigate("/workspaces", {
                replace: true,
                state: { workspaceType: "partner" },
            });
        } catch (failure) {
            setError(normalizeApiError(failure).message);
        } finally {
            setBusy(false);
        }
    }

    function toggleActivity(code) {
        setActivities((previous) =>
            previous.includes(code)
                ? previous.filter((item) => item !== code)
                : [...previous, code]
        );

        setError("");
    }

    async function submit(event) {
        event.preventDefault();

        if (busy || registered || existingPartner) return;

        if (!activities.length) {
            setError(t(
                "اختر نشاطاً واحداً على الأقل.",
                "Select at least one activity."
            ));

            return;
        }

        setBusy(true);
        setError("");

        try {
            await partnerService.register({
                activities,
            });

            setRegistered(true);

            await useWorkspaceStore.getState()
                .refreshForUser(userId)
                .catch(() => {});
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

    if (registered || existingPartner) {
        return (
            <section className="account-panel onboarding-success">
                <CheckCircle2 size={58} />

                <h2>
                    {t(
                        "تم تسجيل طلب الشراكة",
                        "Partner registration completed"
                    )}
                </h2>

                <p>
                    {t(
                        "يمكنك الانتقال إلى مساحة عمل الشريك واستكمال إجراءات التحقق والموافقة المطلوبة.",
                        "You can access your partner workspace and complete the required verification and approval procedures."
                    )}
                </p>

                <div className="khadra-onboarding-steps">
                    <div>
                        <CheckCircle2 size={20} />
                        <span>
                            {t("تسجيل الشريك", "Partner registration")}
                        </span>
                    </div>

                    <div>
                        <span>2</span>
                        <span>
                            {t("التوثيق والوثائق", "Verification and documents")}
                        </span>
                    </div>

                    <div>
                        <span>3</span>
                        <span>
                            {t("مراجعة الإدارة والتفعيل", "Review and activation")}
                        </span>
                    </div>
                </div>

                {error && (
                    <div className="account-error" role="alert">
                        {error}
                    </div>
                )}

                <button
                    type="button"
                    className="account-primary"
                    disabled={busy}
                    onClick={continueVerification}
                >
                    {busy
                        ? t("جاري التحميل...", "Loading...")
                        : t("متابعة التوثيق", "Continue verification")}
                </button>

                <Link
                    className="account-secondary"
                    to="/workspaces"
                >
                    {t("مساحات العمل", "Workspaces")}
                </Link>
            </section>
        );
    }

    return (
        <section className="account-panel">
            <div className="account-panel-heading">
                <Sprout size={28} />

                <div>
                    <h2>
                        {t("انضم كشريك", "Become a partner")}
                    </h2>

                    <p>
                        {t(
                            "اختر الأنشطة التي ترغب بممارستها عبر خضراء.",
                            "Choose the activities you want to perform through Khadra."
                        )}
                    </p>
                </div>
            </div>

            <form className="account-form" onSubmit={submit}>
                {error && (
                    <div className="account-error" role="alert">
                        {error}
                    </div>
                )}

                <div className="onboarding-activities">
                    {partnerActivities.map((activity) => {
                        const Icon = icons[activity.code];
                        const selected =
                            activities.includes(activity.code);

                        return (
                            <label
                                key={activity.code}
                                className={
                                    `onboarding-activity ${
                                        selected ? "selected" : ""
                                    }`
                                }
                            >
                                <div className="onboarding-icon">
                                    <Icon size={25} />
                                </div>

                                <div className="onboarding-activity-text">
                                    <strong>
                                        {ar ? activity.ar : activity.en}
                                    </strong>

                                    <p>
                                        {ar
                                            ? descriptions[activity.code].ar
                                            : descriptions[activity.code].en}
                                    </p>
                                </div>

                                <input
                                    type="checkbox"
                                    checked={selected}
                                    disabled={busy}
                                    onChange={() =>
                                        toggleActivity(activity.code)
                                    }
                                />
                            </label>
                        );
                    })}
                </div>

                <div className="account-notice">
                    {t(
                        "التسجيل لا يعني تفعيل الأنشطة مباشرة. تخضع الأنشطة للتحقق والموافقة والتراخيص المطلوبة.",
                        "Registration does not activate activities automatically. Verification, approval and applicable licenses are required."
                    )}
                </div>

                <button
                    className="account-primary"
                    disabled={busy || !activities.length}
                >
                    {busy
                        ? t("جاري التسجيل...", "Registering...")
                        : t("تسجيل الشراكة", "Register partnership")}
                </button>

                <Link
                    to="/account/organizations"
                    className="onboarding-company-link"
                >
                    <Building2 size={22} />

                    {t(
                        "هل تمثل شركة؟ سجل مؤسسة بدلاً من ذلك.",
                        "Representing a company? Register an organization instead."
                    )}
                </Link>
            </form>
        </section>
    );
}