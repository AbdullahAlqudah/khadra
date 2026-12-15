import { useTranslation } from "react-i18next";
import "../../styles/status-badge.css";

const STATUS_CONFIG = Object.freeze({
    active: ["Active", "نشط", "success"],
    inactive: ["Inactive", "غير نشط", "neutral"],
    verified: ["Verified", "موثق", "success"],
    unverified: ["Unverified", "غير موثق", "warning"],
    approved: ["Approved", "معتمد", "success"],
    rejected: ["Rejected", "مرفوض", "danger"],
    pending: ["Pending", "قيد الانتظار", "warning"],
    draft: ["Draft", "مسودة", "neutral"],
    submitted: ["Submitted", "تم التقديم", "info"],
    under_review: ["Under review", "قيد المراجعة", "info"],
    changes_requested: ["Changes requested", "تعديلات مطلوبة", "warning"],
    suspended: ["Suspended", "موقوف", "danger"],
    banned: ["Banned", "محظور", "danger"],
    expired: ["Expired", "منتهي الصلاحية", "danger"],
    cancelled: ["Cancelled", "ملغى", "neutral"],
    canceled: ["Cancelled", "ملغى", "neutral"],
    clean: ["Clean", "آمن", "success"],
    scanning: ["Scanning", "قيد الفحص", "info"],
    infected: ["Infected", "ملف ضار", "danger"],
    failed: ["Failed", "فشل", "danger"],
    completed: ["Completed", "مكتمل", "success"],
    processing: ["Processing", "قيد المعالجة", "info"],
    paid: ["Paid", "مدفوع", "success"],
    unpaid: ["Unpaid", "غير مدفوع", "warning"],
    partially_paid: ["Partially paid", "مدفوع جزئيا", "warning"],
    refunded: ["Refunded", "مسترد", "info"],
    partially_refunded: ["Partially refunded", "مسترد جزئيا", "info"],
    delivered: ["Delivered", "تم التسليم", "success"],
    shipped: ["Shipped", "تم الشحن", "info"],
    published: ["Published", "منشور", "success"],
    archived: ["Archived", "مؤرشف", "neutral"],
    owner: ["Owner", "مالك", "info"],
    admin: ["Administrator", "مسؤول", "info"],
    super_admin: ["Super administrator", "مسؤول النظام", "info"],
    member: ["Member", "عضو", "neutral"],
    employee: ["Employee", "موظف", "neutral"],
    manager: ["Manager", "مدير", "info"],
    enabled: ["Enabled", "مفعل", "success"],
    disabled: ["Disabled", "معطل", "neutral"],
    accepted: ["Accepted", "مقبول", "success"],
    declined: ["Declined", "مرفوض", "danger"],
    revoked: ["Revoked", "مسحوب", "danger"],
    resolved: ["Resolved", "تم الحل", "success"],
    open: ["Open", "مفتوح", "info"],
    closed: ["Closed", "مغلق", "neutral"],
    available: ["Available", "متاح", "success"],
    unavailable: ["Unavailable", "غير متاح", "neutral"],
    restricted: ["Restricted", "مقيد", "warning"],
    unknown: ["Unknown", "غير معروف", "neutral"],
});

export default function StatusBadge({
    status,
    label,
    className = "",
}) {
    const { i18n } = useTranslation();

    const isArabic = String(
        i18n.resolvedLanguage || i18n.language || "en"
    ).toLowerCase().startsWith("ar");

    const normalized = typeof status === "string"
        ? status.trim().toLowerCase().replace(/[\s-]+/g, "_")
        : "";

    const key = Object.hasOwn(STATUS_CONFIG, normalized)
        ? normalized
        : "unknown";

    const [english, arabic, tone] = STATUS_CONFIG[key];

    const displayLabel = label ?? (
        isArabic ? arabic : english
    );

    return (
        <span
            className={[
                "kh-status-badge",
                `kh-status-badge--${tone}`,
                className,
            ].filter(Boolean).join(" ")}
            data-status={normalized || "unknown"}
        >
            <span
                className="kh-status-badge__dot"
                aria-hidden="true"
            />

            <span className="kh-status-badge__label">
                {displayLabel}
            </span>
        </span>
    );
}