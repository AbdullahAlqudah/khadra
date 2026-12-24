import { Link as OnboardingLink } from "react-router-dom";
import { useTranslation as useOnboardingTranslation } from "react-i18next";
import { useAuthStore as useOnboardingAuthStore } from "../../stores/authStore";
import { useWorkspaceStore as useOnboardingWorkspaceStore } from "../../stores/workspaceStore";

import { useEffect, useState } from "react";
import { useNavigate, useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useQueryClient } from "@tanstack/react-query";

import {
    ShoppingBag,
    Handshake,
    BriefcaseBusiness,
    ShieldCheck,
    ArrowRight,
    LoaderCircle,
    LogOut,
} from "lucide-react";

import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";

import FormError from "../../components/common/FormError";
import LanguageSwitcher from "../../components/common/LanguageSwitcher";

import { normalizeApiError } from "../../utils/apiErrors";
import {
    canContinuePartnerOnboarding,
    validWorkspaceType,
    verifiedWorkspace,
    workspaceDestination,
} from "../../utils/workspaceAccessRules";

import "../../styles/account.css";

const types = {
    customer: {
        icon: ShoppingBag,
        ar: "حساب العميل",
        en: "Customer",
    },
    partner: {
        icon: Handshake,
        ar: "حساب الشريك",
        en: "Partner",
    },
    employee: {
        icon: BriefcaseBusiness,
        ar: "مساحة الموظف",
        en: "Employee",
    },
    admin: {
        icon: ShieldCheck,
        ar: "لوحة الإدارة",
        en: "Administration",
    },
};

function WorkspaceSelectionPageContent() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const navigate = useNavigate();
    const location = useLocation();

    const returnTo = location.state?.returnTo;
    const requestedType = location.state?.workspaceType;
    const queryClient = useQueryClient();

    const user = useAuthStore((state) => state.user);
    const logout = useAuthStore((state) => state.logout);

    const workspaces = useWorkspaceStore(
        (state) => state.workspaces
    );

    const load = useWorkspaceStore(
        (state) => state.loadWorkspaces
    );

    const select = useWorkspaceStore(
        (state) => state.selectWorkspace
    );

    const loading = useWorkspaceStore(
        (state) => state.loading
    );

    const error = useWorkspaceStore(
        (state) => state.error
    );

    const [actionError, setActionError] = useState(null);
    const [signingOut, setSigningOut] = useState(false);
    const [initializing, setInitializing] = useState(true);

        // KHADRA_AUTO_WORKSPACE_V2

    useEffect(() => {
        let cancelled = false;

        async function initializeWorkspaces() {
            try {
                const available = await load();

                if (
                    cancelled ||
                    useAuthStore.getState().status !== "authenticated"
                ) {
                    return;
                }

                if (!Array.isArray(available)) {
                    throw new Error("Invalid workspace response.");
                }

                const eligible = available.filter(
                    workspace => validWorkspaceType(workspace.type)
                );

                const candidates = requestedType
                    ? eligible.filter(
                        workspace => workspace.type === requestedType
                    )
                    : eligible;

                const current =
                    useWorkspaceStore.getState().activeWorkspace;

                // Keep manual workspace switching available.
                if (current && !requestedType) {
                    return;
                }

                if (candidates.length !== 1) {
                    return;
                }

                const candidate = candidates[0];

                if (candidate.operational !== true) {
                    return;
                }
                const selected = await select(candidate.key);

                if (
                    cancelled ||
                    useAuthStore.getState().status !== "authenticated"
                ) {
                    return;
                }

                if (!verifiedWorkspace(candidate, selected)) {
                    throw new Error(
                        "Workspace could not be verified. Select it again."
                    );
                }

                navigate(
                    workspaceDestination(selected, returnTo),
                    { replace: true }
                );
            } catch (failure) {
                if (!cancelled) {
                    setActionError(normalizeApiError(failure));
                }
            } finally {
                if (!cancelled) {
                    setInitializing(false);
                }
            }
        }

        initializeWorkspaces();

        return () => {
            cancelled = true;
        };
    }, [load, select, navigate, returnTo, requestedType]);

    async function open(key) {
        if (loading || signingOut || initializing) return;

        setActionError(null);

        try {
            const candidate = workspaces.find(
                item => item.key === key
            );

            if (!candidate || !validWorkspaceType(candidate.type)) {
                throw new Error("Invalid workspace.");
            }

            const workspace = await select(key);

            if (
                useAuthStore.getState().status !== "authenticated"
            ) {
                return;
            }

            if (
                !workspace ||
                workspace.key !== candidate.key ||
                workspace.type !== candidate.type
            ) {
                throw new Error(
                    "Workspace could not be verified. Please retry."
                );
            }

            navigate(
                workspaceDestination(workspace, returnTo),
                { replace: true }
            );
        } catch (failure) {
            setActionError(normalizeApiError(failure));
        }
    }

    async function signOut() {
        if (signingOut || loading) return;

        setSigningOut(true);
        setActionError(null);

        try {
            await logout();

            queryClient.clear();

            navigate("/auth/login", {
                replace: true,
            });
        } catch (failure) {
            setActionError(normalizeApiError(failure));
        } finally {
            setSigningOut(false);
        }
    }

    if (initializing) {
        return (
            <main
                className="min-h-screen bg-khadra-cream flex items-center justify-center"
                aria-busy="true"
            >
                <div className="flex flex-col items-center gap-4 text-green-800"
                    role="status">
                    <LoaderCircle
                        size={38}
                        className="animate-spin"
                        aria-hidden="true"
                    />
                    <p className="font-medium">
                        {t(
                            "جار تجهيز حسابك...",
                            "Preparing your account..."
                        )}
                    </p>
                </div>
            </main>
        );
    }

    return (
        <main className="min-h-screen bg-khadra-cream p-4 sm:p-6 md:p-12">
            <div className="mx-auto max-w-5xl">
                {/* Header */}

                <header className="flex flex-wrap items-center justify-between gap-4 mb-12">
                    <div>
                        <h1 className="text-2xl font-bold text-khadra-forest">
                            KHADRA — خضراء
                        </h1>

                        <p className="text-gray-500">
                            {t("مرحباً، ", "Welcome, ")}
                            {user?.name}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-5">
                        <LanguageSwitcher />

                        <button
                            type="button"
                            onClick={signOut}
                            disabled={signingOut || loading}
                            className="flex items-center gap-2 text-red-700"
                        >
                            <LogOut size={18} />

                            {signingOut
                                ? t(
                                    "جاري تسجيل الخروج...",
                                    "Signing out..."
                                )
                                : t(
                                    "تسجيل الخروج",
                                    "Sign out"
                                )}
                        </button>
                    </div>
                </header>

                {/* Workspace heading */}

                <h2 className="text-2xl md:text-3xl font-bold mb-3">
                    {t(
                        "اختر مساحة العمل",
                        "Select your workspace"
                    )}
                </h2>

                <p className="text-gray-500 mb-8">
                    {t(
                        "اختر الحساب الذي تريد العمل من خلاله.",
                        "Choose the account you want to work with."
                    )}
                </p>

                <FormError
                    message={
                        actionError?.message ||
                        error?.message
                    }
                />

                <PartnerOnboardingEntry />

                {/* Loading */}

                {loading && (
                    <div
                        className="flex justify-center p-10"
                        role="status"
                        aria-label={t(
                            "جاري التحميل",
                            "Loading"
                        )}
                    >
                        <LoaderCircle
                            size={32}
                            className="animate-spin text-green-700"
                        />
                    </div>
                )}

                {/* Retry */}

                {!loading && error && (
                    <button
                        type="button"
                        className="auth-link my-4"
                        onClick={() =>
                            load().catch(() => {})
                        }
                    >
                        {t(
                            "إعادة المحاولة",
                            "Retry"
                        )}
                    </button>
                )}

                {/* Empty state */}

                {!loading &&
                    !error &&
                    workspaces.length === 0 && (
                        <div className="bg-white rounded-2xl p-8 border border-gray-200">
                            <h3 className="text-lg font-semibold">{t("لا توجد مساحة عمل نشطة", "No active workspace yet")}</h3>
                            <p className="mt-2 text-sm text-gray-600">
                                {canContinuePartnerOnboarding(user?.roles, workspaces)
                                    ? t("أكمل التسجيل والتوثيق من الخطوة الموضحة أعلاه. لن يتم منح صلاحيات تشغيلية قبل الاعتماد.",
                                        "Continue registration and verification above. Operational access remains subject to approval.")
                                    : t("راجع ملفك وحالة حسابك أو أعد تحميل مساحات العمل بعد استكمال الاعتماد.",
                                        "Review your account profile or refresh workspaces after any outstanding approval.")}
                            </p>
                            <div className="flex flex-wrap gap-4 mt-4">
                                <OnboardingLink to="/account/profile" className="auth-link">{t("ملفي الشخصي", "My profile")}</OnboardingLink>
                                <button type="button" className="auth-link" disabled={signingOut}
                                    onClick={() => load().catch(() => {})}>{t("تحديث مساحات العمل", "Refresh workspaces")}</button>
                            </div>
                        </div>
                    )}

                {/* Available workspaces */}

                <div className="grid grid-cols-1 md:grid-cols-2 gap-5 mt-6">
                    {workspaces.map((workspace) => {
                        const type = types[workspace.type];

                        if (!type) return null;

                        const Icon = type.icon;

                        const operational =
                            workspace.operational === true;

                        const requiresSecurity =
                            workspace.type === "admin" &&
                            !operational;

                        return (
                            <button
                                type="button"
                                key={workspace.key}
                                disabled={loading || signingOut}
                                onClick={() =>
                                    open(workspace.key)
                                }
                                className="min-w-0 break-words text-start bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:border-green-600 hover:shadow-md focus-visible:outline-2 focus-visible:outline-green-700 transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                                <div className="w-14 h-14 rounded-xl bg-green-50 flex items-center justify-center text-green-700 mb-5">
                                    <Icon size={28} />
                                </div>

                                <h3 className="text-xl font-bold mb-2">
                                    {ar ? type.ar : type.en}
                                </h3>

                                <p className="text-sm text-gray-500">
                                    {workspace.name ||
                                        workspace.reference ||
                                        workspace.key}
                                </p>

                                {workspace.type === "partner" && !operational && (
                                    <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                                        <strong className="block mb-2">
                                            {t(
                                                "استكمال تجهيز حساب الشريك",
                                                "Complete partner onboarding"
                                            )}
                                        </strong>

                                        {t(
                                            "ادخل لمتابعة التوثيق والتفعيل. بعض الخدمات تتطلب الموافقة أولا.",
                                            "Continue verification and activation. Some services require approval first."
                                        )}
                                    </div>
                                )}

                                {requiresSecurity && (
                                    <div className="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                        {t(
                                            "يجب استكمال إعدادات الأمان قبل الدخول إلى لوحة الإدارة.",
                                            "Complete security settings before accessing administration."
                                        )}
                                    </div>
                                )}

                                <div className="flex items-center justify-between border-t border-gray-100 mt-5 pt-4">
                                    <span
                                        className={
                                            operational
                                                ? "text-green-700 text-sm"
                                                : "text-amber-700 text-sm"
                                        }
                                    >
                                        {operational
                                            ? t(
                                                "جاهز للعمل",
                                                "Operational"
                                            )
                                            : t(
                                                "وصول محدود",
                                                "Limited access"
                                            )}
                                    </span>

                                    <ArrowRight
                                        size={20}
                                        className={
                                            ar ? "rotate-180" : ""
                                        }
                                    />
                                </div>
                            </button>
                        );
                    })}
                </div>

            </div>
        </main>
    );
}

function PartnerOnboardingEntry() {
    const user = useOnboardingAuthStore((state) => state.user);
    const workspaces = useOnboardingWorkspaceStore((state) => state.workspaces);
    const loading = useOnboardingWorkspaceStore((state) => state.loading);
    const error = useOnboardingWorkspaceStore((state) => state.error);
    const { i18n } = useOnboardingTranslation();

    const roles = Array.isArray(user?.roles) ? user.roles : [];
    const arabic = i18n.language?.startsWith("ar");
    const expert = roles.includes("agricultural_expert");

    if (
        loading ||
        error ||
        !canContinuePartnerOnboarding(roles, workspaces)
    ) {
        return null;
    }

    return (
        <section
            aria-labelledby="partner-onboarding-title"
            dir={arabic ? "rtl" : "ltr"}
            style={{
                width: "100%",
                maxWidth: "1100px",
                margin: "24px auto",
                padding: "24px",
                boxSizing: "border-box",
                border: "1px solid #dce7dc",
                borderRadius: "16px",
                background: "#ffffff",
                color: "#194536",
                lineHeight: 1.8,
            }}
        >
            <h2 id="partner-onboarding-title">
                {expert ? (arabic ? "استكمال تسجيل الخبير الزراعي" : "Complete agricultural expert registration") : arabic
                    ? "\u0627\u0633\u062a\u0643\u0645\u0627\u0644 \u062a\u0633\u062c\u064a\u0644 \u0627\u0644\u0634\u0631\u064a\u0643"
                    : "Complete your partner registration"}
            </h2>

            <p>
                {expert ? (arabic
                    ? "تابع تسجيل الشريك واختر النشاط المهني المناسب، ثم استكمل التوثيق. تبقى الاستشارات خاضعة للاعتماد."
                    : "Continue partner registration, choose the professional activity, then complete verification. Consultation access remains subject to approval.") : arabic
                    ? "\u0623\u0646\u0634\u0626 \u0645\u0644\u0641 \u0627\u0644\u0634\u0631\u064a\u0643 \u0648\u062d\u062f\u062f \u0623\u0646\u0634\u0637\u062a\u0643 \u0644\u0628\u062f\u0621 \u0631\u062d\u0644\u0629 \u0627\u0644\u0627\u0639\u062a\u0645\u0627\u062f."
                    : "Create your partner profile and select your activities to begin the approval process."}
            </p>

            <OnboardingLink
                to="/account/partner"
                style={{
                    display: "inline-flex",
                    alignItems: "center",
                    justifyContent: "center",
                    minHeight: "44px",
                    padding: "10px 24px",
                    borderRadius: "10px",
                    background: "#194536",
                    color: "#ffffff",
                    textDecoration: "none",
                    fontWeight: 600,
                }}
            >
                {arabic
                    ? "\u0627\u0633\u062a\u0643\u0645\u0627\u0644 \u0627\u0644\u062a\u0633\u062c\u064a\u0644"
                    : "Continue registration"}
            </OnboardingLink>
        </section>
    );
}


export default function WorkspaceSelectionPage() {
    return (
        <>
            <WorkspaceSelectionPageContent />
            
        </>
    );
}
