import { normalizeApiError } from "./apiErrors";

const modes = ["employee", "nursery", "services"];

export function roleOperationModes(workspace, canManage = true) {
    if (!workspace?.key || workspace.operational !== true) return [];
    if (workspace.type === "employee") return ["employee"];
    if (workspace.type !== "partner" || !canManage || workspace.owner_type !== "organization" ||
        !["owner", "manager"].includes(workspace.membership_role)) return [];
    const activities = Array.isArray(workspace.activities) ? workspace.activities : [];
    const active = code => activities.some(a => a.code === code && a.operational === true);
    return [active("nursery") && "nursery", active("service_provider") && "services"].filter(Boolean);
}

export function roleOperationAnchor(mode) {
    return modes.includes(mode) ? "kh-workspace-" + mode : null;
}

export function roleOperationLabel(mode, ar) {
    const labels = {
        employee: ["مساحة عملي", "My work"],
        nursery: ["إنتاج المشتل والمخزون", "Nursery production and stock"],
        services: ["طلبات الخدمات والمواعيد", "Service requests and appointments"],
    };
    return labels[mode]?.[ar ? 0 : 1] ?? "";
}

export function roleOperationError(error, ar = false) {
    const failure = normalizeApiError(error);
    const t = (a, e) => ar ? a : e;
    const messages = {
        401: t("انتهت جلسة الدخول. سجل الدخول مجدداً.", "Your session has ended. Sign in again."),
        403: t("هذه العملية غير متاحة لصلاحيات مساحة عملك.", "This operation is unavailable for your workspace permissions."),
        404: t("لم يعد السجل متاحاً. حدّث القائمة.", "This record is no longer available. Refresh the list."),
        409: t("تغيّرت حالة السجل أو يتعارض الطلب مع سجل موجود. حدّث القائمة قبل إعادة الإرسال.", "The record changed or overlaps an existing record. Refresh before submitting again."),
        419: t("انتهت جلسة الحماية. حدّث الصفحة قبل إعادة الإرسال.", "The security session expired. Reload the page before submitting again."),
        422: t("تحقق من المعلومات المدخلة والشروط الموضحة.", "Check the entered information and the stated requirements."),
        429: t("تم الوصول إلى حد الطلبات. انتظر قبل المحاولة مجدداً.", "Request limit reached. Wait before trying again."),
    };
    let message = messages[failure.status] ?? (failure.status >= 500
        ? t("الخدمة غير متاحة مؤقتاً. حاول لاحقاً.", "The service is temporarily unavailable. Try again later.")
        : t("تعذر الاتصال بالخدمة. تحقق من الاتصال ثم حاول مجدداً.", "Unable to reach the service. Check your connection and try again."));
    const seconds = Number(failure.retryAfter);
    if (failure.status === 429 && Number.isFinite(seconds) && seconds > 0 && seconds <= 86400) {
        message += " " + t(`انتظر على الأقل ${Math.ceil(seconds)} ثانية.`, `Wait at least ${Math.ceil(seconds)} seconds.`);
    }
    const fields = failure.status === 422 && failure.errors && typeof failure.errors === "object"
        ? Object.keys(failure.errors) : [];
    return { message, fields, status: failure.status };
}

export function matchesRoleRecord(record, search) {
    const normalize = value => String(value ?? "").normalize("NFKC").toLowerCase()
        .replace(/[\u064b-\u065f\u0670]/g, "").replace(/[أإآ]/g, "ا").replace(/ى/g, "ي").trim();
    const query = normalize(search);
    if (!query) return true;
    const text = normalize(Object.values(record ?? {}).filter(value => ["string", "number"].includes(typeof value)).join(" "));
    return query.split(/\s+/).every(word => text.includes(word));
}

export function formatRoleDate(value, ar, dateOnly = false) {
    if (value == null || value === "") return "—";
    const text = String(value);
    const normalized = /^\d{4}-\d{2}-\d{2}$/.test(text) ? text + "T00:00:00Z"
        : /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?$/.test(text)
            ? text.replace(" ", "T") + "Z" : text;
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return text;
    return new Intl.DateTimeFormat(ar ? "ar-JO" : "en-GB", {
        timeZone: "UTC", year: "numeric", month: "short", day: "numeric",
        ...(dateOnly ? {} : { hour: "2-digit", minute: "2-digit", hourCycle: "h23" }),
    }).format(date);
}
