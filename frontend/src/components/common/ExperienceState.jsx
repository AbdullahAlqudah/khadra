import {
    AlertCircle,
    LoaderCircle,
    PackageOpen,
    RefreshCw,
} from "lucide-react";

import { useTranslation } from "react-i18next";
import { errorCategory, isArabic } from "../../utils/experienceRules";

const messages = {
    connection: [
        "Unable to connect. Check your connection.",
        "تعذر الاتصال. تحقق من اتصالك بالإنترنت.",
    ],
    authentication: [
        "Please sign in again.",
        "يرجى تسجيل الدخول مجددا.",
    ],
    permission: [
        "You do not have permission for this action.",
        "لا تملك صلاحية تنفيذ هذه العملية.",
    ],
    not_found: [
        "The requested record was not found.",
        "السجل المطلوب غير موجود.",
    ],
    session: [
        "Your session needs to be refreshed.",
        "تحتاج جلسة الدخول إلى التحديث.",
    ],
    validation: [
        "Check the submitted information.",
        "تحقق من المعلومات المدخلة.",
    ],
    rate_limit: [
        "Too many requests. Please wait before retrying.",
        "عدد الطلبات كبير. انتظر قبل المحاولة مجددا.",
    ],
    server: [
        "The service is temporarily unavailable.",
        "الخدمة غير متاحة مؤقتا.",
    ],
    unknown: [
        "Unable to complete the request.",
        "تعذر إكمال الطلب.",
    ],
};

export default function ExperienceState({
    loading = false,
    error = null,
    empty = false,
    emptyMessage,
    onRetry,
}) {
    const { i18n } = useTranslation();
    const ar = isArabic(i18n.language);

    if (loading) {
        return (
            <div
                className="kx-state"
                role="status"
                aria-live="polite"
            >
                <LoaderCircle
                    className="kx-spinner"
                    size={28}
                    aria-hidden="true"
                />

                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            </div>
        );
    }

    if (error) {
        const category = errorCategory(error);
        const message = messages[category][ar ? 1 : 0];

        return (
            <div className="kx-state kx-error" role="alert">
                <AlertCircle size={28} aria-hidden="true" />

                <p>{message}</p>

                {onRetry && ![
                    "permission",
                    "authentication",
                    "rate_limit",
                ].includes(category) && (
                    <button
                        type="button"
                        className="kx-button kx-secondary"
                        onClick={onRetry}
                    >
                        <RefreshCw size={16} aria-hidden="true" />
                        {ar ? "إعادة المحاولة" : "Try again"}
                    </button>
                )}
            </div>
        );
    }

    if (empty) {
        return (
            <div className="kx-state" role="status">
                <PackageOpen size={32} aria-hidden="true" />

                <p>
                    {emptyMessage ??
                        (ar ? "لا توجد نتائج." : "No results found.")}
                </p>
            </div>
        );
    }

    return null;
}