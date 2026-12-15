import ActionToast from "../ui/ActionToast";
import ConfirmDialog from "../ui/ConfirmDialog";
import { useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import AdminDetailsModal from "./AdminDetailsModal";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { RefreshCw, Search, X } from "lucide-react";

import useAuthStore from "../../stores/authStore";
import adminBusinessService from "../../services/adminBusinessService";

import "../../styles/admin-management.css";
import "../../styles/admin-business.css";

const service = adminBusinessService;

const configurations = {
    organizations: {
        title: ["إدارة المؤسسات", "Organizations Management"],
        description: [
            "عرض المؤسسات ومراجعة بياناتها وتفعيلها.",
            "Manage organizations, review details and activate accounts.",
        ],
        permission: "organizations",
        list: service.organizations,
        detail: service.organization,
        search: true,
        statuses: ["pending", "active", "suspended"],
        columns: [
            ["legal_name", "الاسم القانوني", "Legal name"],
            ["commercial_name", "الاسم التجاري", "Commercial name"],
            ["organization_kind", "النوع", "Type"],
            ["status", "الحالة", "Status"],
            ["verification_status", "التحقق", "Verification"],
        ],
    },

    partners: {
        title: ["إدارة الشركاء", "Partners Management"],
        description: [
            "إدارة حسابات الشركاء والأنشطة المعتمدة.",
            "Manage partner accounts and approved activities.",
        ],
        permission: "partners",
        list: service.partners,
        detail: service.partner,
        search: true,
        statuses: ["pending", "active", "suspended"],
        columns: [
            ["partner_number", "رقم الشريك", "Partner number"],
            ["name", "الاسم", "Name"],
            ["partner_type", "النوع", "Type"],
            ["status", "الحالة", "Status"],
            ["verification_status", "التحقق", "Verification"],
        ],
    },

    verifications: {
        title: ["طلبات التحقق", "Verification Requests"],
        description: [
            "مراجعة المستندات واتخاذ قرارات الاعتماد.",
            "Review documents and record verification decisions.",
        ],
        permission: "verifications",
        list: service.verifications,
        detail: service.verification,
        search: false,
        statuses: [
            "submitted",
            "under_review",
            "changes_requested",
            "approved",
            "rejected",
            "cancelled",
            "expired",
        ],
        columns: [
            ["target_name", "\u0627\u0644\u062c\u0647\u0629", "Target name"],
            ["request_number", "رقم الطلب", "Request number"],
            ["verification_type", "نوع التحقق", "Verification type"],
            ["target_type", "نوع الحساب", "Target type"],
            ["status", "الحالة", "Status"],
            ["submitted_at", "تاريخ التقديم", "Submitted at"],
        ],
    },

    experts: {
        title: ["اعتماد الخبراء", "Expert Approvals"],
        description: [
            "مراجعة واعتماد الخبراء الزراعيين المؤهلين.",
            "Review and approve qualified agricultural experts.",
        ],
        permission: "verifications",
        list: service.experts,
        search: false,
        statuses: [],
        columns: [
            ["name", "الاسم", "Name"],
            ["professional_title", "المسمى المهني", "Professional title"],
            ["years_of_experience", "سنوات الخبرة", "Experience"],
            ["verification_status", "التحقق", "Verification"],
            ["status", "الحالة", "Status"],
        ],
    },
};

const translations = {
    active: "نشط",
    pending: "قيد الانتظار",
    inactive: "غير نشط",
    suspended: "موقوف",
    verified: "موثق",
    unverified: "غير موثق",
    submitted: "مقدم",
    under_review: "قيد المراجعة",
    changes_requested: "مطلوب تعديلات",
    approved: "معتمد",
    rejected: "مرفوض",
    cancelled: "ملغى",
    expired: "منتهي الصلاحية",
    individual: "فرد",
    organization: "مؤسسة",
    company: "شركة",
    user: "مستخدم",
    partner: "شريك",
    partner_activity: "نشاط شريك",
    identity: "الهوية الشخصية",
    organization_registration: "تسجيل المؤسسة",
    partner_verification: "توثيق الشريك",
    supplier_license: "رخصة المورد",
    nursery_license: "رخصة المشتل",
    service_provider_license: "رخصة مقدم الخدمة",
    marketplace_seller_verification: "توثيق البائع",
    agricultural_expert_verification: "توثيق الخبير الزراعي",
    professional_qualification: "المؤهل المهني",
    clean: "آمن",
    owner: "مالك",
    manager: "مدير",
    member: "عضو",
};

const labels = {
    public_id: ["المعرف العام", "Public ID"],
    legal_name: ["الاسم القانوني", "Legal name"],
    commercial_name: ["الاسم التجاري", "Commercial name"],
    registration_number: ["رقم التسجيل", "Registration number"],
    tax_number: ["الرقم الضريبي", "Tax number"],
    legal_structure: ["الهيكل القانوني", "Legal structure"],
    country_id: ["الدولة (المعرف)", "Country ID"],
    business_email: ["البريد الإلكتروني", "Business email"],
    business_phone: ["الهاتف", "Business phone"],
    organization_kind: ["نوع المؤسسة", "Organization kind"],
    status: ["الحالة", "Status"],
    verification_status: ["حالة التحقق", "Verification status"],
    created_at: ["تاريخ الإنشاء", "Created at"],
    updated_at: ["آخر تحديث", "Updated at"],
    partner_number: ["رقم الشريك", "Partner number"],
    partner_type: ["نوع الشريك", "Partner type"],
    individual_name: ["اسم الشريك", "Individual name"],
    individual_email: ["البريد الإلكتروني", "Email"],
    organization_name: ["اسم المؤسسة", "Organization name"],
    organization_public_id: ["معرف المؤسسة", "Organization ID"],
    verified_at: ["تاريخ التوثيق", "Verified at"],
    request_number: ["رقم الطلب", "Request number"],
    verification_type: ["نوع التحقق", "Verification type"],
    target_type: ["نوع الحساب", "Target type"],
    applicant_notes: ["ملاحظات مقدم الطلب", "Applicant notes"],
    submitted_at: ["تاريخ التقديم", "Submitted at"],
    resolved_at: ["تاريخ القرار", "Resolved at"],
    expires_at: ["تاريخ الانتهاء", "Expires at"],
};

function normalizePage(data) {
    return {
        items: data?.items || data?.data || [],
        currentPage:
            data?.meta?.current_page ||
            data?.current_page ||
            1,
        lastPage:
            data?.meta?.last_page ||
            data?.last_page ||
            1,
        total:
            data?.meta?.total ??
            data?.total ??
            0,
    };
}

function errorMessage(error) {
    const data = error?.response?.data;

    const errors = Object.values(data?.errors || {})
        .flat()
        .filter(Boolean);

    return (
        errors.join(" — ") ||
        data?.message ||
        error?.message ||
        "Request failed."
    );
}

import StatusBadge from "../common/StatusBadge";

export default function AdminBusinessPanel({ module }) {
    const config = configurations[module];
    const [urlParams, setUrlParams] = useSearchParams();

    const targetType = module === "verifications"
        ? urlParams.get("target_type") : null;

    const targetPublicId = module === "verifications"
        ? urlParams.get("target_public_id") : null;

    const verificationLink = (type, id) =>
        `/admin/verifications?${new URLSearchParams({
            target_type: type,
            target_public_id: id
        }).toString()}`;

    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const t = (arabic, english) => ar ? arabic : english;

    const user = useAuthStore((state) => state.user);

    const queryClient = useQueryClient();

    const [page, setPage] = useState(1);
    const [search, setSearch] = useState("");
    const [appliedSearch, setAppliedSearch] = useState("");
    const [status, setStatus] = useState("");
    const [selected, setSelected] = useState(null);
    const [notes, setNotes] = useState("");
    const [busy, setBusy] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [pendingAction, setPendingAction] = useState(null);
    const [memberPage, setMemberPage] = useState(1);

    const roles = (user?.roles || []).map(
        (role) => typeof role === "string" ? role : role.name
    );

    const permissions = (user?.permissions || []).map(
        (permission) =>
            typeof permission === "string"
                ? permission
                : permission.name
    );

    const superAdmin = roles.includes("super_admin");

    const canView =
        superAdmin ||
        permissions.includes(`${config.permission}.view`);

    const canApprove =
        superAdmin ||
        permissions.includes(`${config.permission}.approve`);

    const listQuery = useQuery({
        queryKey: [
            "admin",
            module,
            page,
            appliedSearch,
            status,
            targetType,
            targetPublicId,
        ],
        queryFn: () =>
            config.list({
                page,
                ...(config.search && appliedSearch
                    ? { search: appliedSearch }
                    : {}),
                ...(status ? { status } : {}),
                ...(targetType && targetPublicId
                    ? {
                        target_type: targetType,
                        target_public_id: targetPublicId
                    }
                    : {}),
            }),
        enabled: canView,
    });

    const detailQuery = useQuery({
        queryKey: [
            "admin",
            module,
            "detail",
            selected,
            memberPage,
        ],
        queryFn: () =>
            config.detail(selected, { page: memberPage }),
        enabled:
            canView &&
            Boolean(selected) &&
            Boolean(config.detail),
    });

    const result = normalizePage(listQuery.data);

    const detail = detailQuery.data;

    const verification = detail?.request;

    const organizationId =
        detail?.partner?.organization_public_id;

    const organizationQuery = useQuery({
        queryKey: ["admin", "organizations", "activation-check", organizationId],
        queryFn: () => service.organization(organizationId),
        enabled: module === "partners" &&
            Boolean(organizationId) &&
            (superAdmin || permissions.includes("organizations.view")),
    });

    const linkedOrganization =
        organizationQuery.data?.organization;

    const documents = detail?.documents || [];

    const assignedToMe =
        verification?.assigned_to_me === true;

    const documentsReady =
        documents.length > 0 &&
        documents.every(
            (document) =>
                document.scan_status === "clean" &&
                document.status !== "rejected"
        );

    function display(value) {
        if (value === null || value === undefined || value === "") {
            return "—";
        }

        if (typeof value === "boolean") {
            return value ? t("نعم", "Yes") : t("لا", "No");
        }

        if (typeof value === "object") {
            return JSON.stringify(value);
        }

        return ar
            ? translations[value] || String(value)
            : String(value).replaceAll("_", " ");
    }

    function cellValue(row, key) {
        if (module === "partners" && key === "name") {
            return (
                row.commercial_name ||
                row.organization_name ||
                row.individual_name
            );
        }

        if (key === "professional_title") {
            return ar
                ? row.professional_title_ar || row.professional_title_en
                : row.professional_title_en || row.professional_title_ar;
        }

        return row[key];
    }

    function statusBadge(value) {
        return (
            <StatusBadge
                status={value}
                label={display(value)}
            />
        );
    }

    function openDetails(publicId) {
        setSelected(publicId);
        setMemberPage(1);
        setNotes("");
        setFeedback(null);
    }

    function closeDetails() {
        if (busy) return;

        setSelected(null);
        setNotes("");
        setFeedback(null);
    }

    async function refresh() {
        await Promise.all([
            queryClient.invalidateQueries({
                queryKey: ["admin"],
            }),
            queryClient.invalidateQueries({
                queryKey: ["admin", "dashboard"],
            }),
        ]);
    }

    async function execute(action, confirmation) {
        if (!canApprove || busy) return;

        if (confirmation) {
            setPendingAction({ action, message: confirmation });
            return;
        }

        setBusy(true);
        setFeedback(null);

        try {
            await action();
            await refresh();

            setFeedback({
                type: "success",
                message: t(
                    "تم تنفيذ العملية بنجاح.",
                    "Operation completed successfully."
                ),
            });
        } catch (error) {
            setFeedback({
                type: "error",
                message: errorMessage(error),
            });
        } finally {
            setBusy(false);
        }
    }

    async function decide(decision) {
        if (!assignedToMe) return;

        if (decision !== "approved" && !notes.trim()) {
            setFeedback({
                type: "error",
                message: t(
                    "يجب كتابة ملاحظات القرار.",
                    "Decision notes are required."
                ),
            });

            return;
        }

        await execute(
            () =>
                service.decideVerification(selected, {
                    decision,
                    notes: notes.trim() || null,
                }),
            t(
                "هل أنت متأكد من تسجيل هذا القرار؟",
                "Are you sure you want to record this decision?"
            )
        );
    }

    async function downloadDocument(document) {
        if (!canApprove || !assignedToMe || busy) return;

        setBusy(true);
        setFeedback(null);

        try {
            const blob = await service.downloadVerificationDocument(
                selected,
                document.public_id
            );

            const url = URL.createObjectURL(blob);

            const link = window.document.createElement("a");

            link.href = url;
            link.download = document.original_name || "document";

            window.document.body.appendChild(link);
            link.click();
            link.remove();

            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (error) {
            setFeedback({
                type: "error",
                message: errorMessage(error),
            });
        } finally {
            setBusy(false);
        }
    }

    function renderDetails(record) {
        if (!record) return null;

        return (
            <div className="business-details-grid">
                {Object.entries(record)
                    .filter(([key]) => labels[key])
                    .map(([key, value]) => (
                        <div className="business-detail-field" key={key}>
                            <span>{t(...labels[key])}</span>

                            <strong>
                                {key.includes("status")
                                    ? statusBadge(value)
                                    : display(value)}
                            </strong>
                        </div>
                    ))}
            </div>
        );
    }

    if (!canView) {
        return (
            <div className="business-panel">
                <div className="business-alert error">
                    {t(
                        "لا تمتلك صلاحية الوصول لهذه الصفحة.",
                        "You do not have permission to access this page."
                    )}
                </div>
            </div>
        );
    }

    const feedbackToast = (
        <ActionToast
            message={feedback?.message}
            type={feedback?.type}
            ar={ar}
            insideDialog={Boolean(selected)}
            onClose={() => setFeedback(null)}
        />
    );

    return (
        <div className="admin-management admin-business">
            {!selected && feedbackToast}

            {pendingAction && (
                <ConfirmDialog
                    title={t("تأكيد العملية", "Confirm action")}
                    ar={ar}
                    busy={busy}
                    onCancel={() => setPendingAction(null)}
                >
                    <p>{pendingAction.message}</p>

                    <div className="business-actions">
                        <button
                            type="button"
                            className="business-button"
                            disabled={busy}
                            onClick={() => {
                                const action = pendingAction.action;
                                setPendingAction(null);
                                execute(action);
                            }}
                        >
                            {t("تأكيد العملية", "Confirm action")}
                        </button>

                        <button
                            type="button"
                            className="business-button secondary"
                            onClick={() => setPendingAction(null)}
                        >
                            {t("رجوع", "Back")}
                        </button>
                    </div>
                </ConfirmDialog>
            )}
            {module === "verifications" &&
                targetType &&
                targetPublicId && (
                    <div className="kh-verification-notice">
                        <strong>
                            {t("طلبات التحقق للجهة المحددة", "Verification requests for selected target")}
                        </strong>

                        <p>{display(targetType)}</p>
                        <p>{targetPublicId}</p>

                        <button
                            type="button"
                            className="business-button secondary"
                            onClick={() => {
                                setPage(1);
                                setUrlParams({});
                            }}
                        >
                            {t("عرض جميع الطلبات", "Show all requests")}
                        </button>
                    </div>
                )}

            <header className="business-header">
                <div>
                    <h1>{t(...config.title)}</h1>
                    <p>{t(...config.description)}</p>
                </div>

                <button
                    type="button"
                    className="business-button secondary"
                    disabled={listQuery.isFetching || busy}
                    onClick={refresh}
                >
                    <RefreshCw size={17} />
                    {t("تحديث", "Refresh")}
                </button>
            </header>

            

            <section className="business-panel">
                <form
                    className="business-filters"
                    onSubmit={(event) => {
                        event.preventDefault();
                        setPage(1);
                        setAppliedSearch(search.trim());
                    }}
                >
                    {config.search && (
                        <>
                            <input
                                value={search}
                                maxLength={150}
                                placeholder={t("بحث...", "Search...")}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                            />

                            <button
                                type="submit"
                                className="business-button"
                            >
                                <Search size={16} />
                                {t("بحث", "Search")}
                            </button>
                        </>
                    )}

                    {config.statuses.length > 0 && (
                        <select
                            value={status}
                            onChange={(event) => {
                                setPage(1);
                                setStatus(event.target.value);
                            }}
                        >
                            <option value="">
                                {t("جميع الحالات", "All statuses")}
                            </option>

                            {config.statuses.map((value) => (
                                <option key={value} value={value}>
                                    {display(value)}
                                </option>
                            ))}
                        </select>
                    )}
                </form>

                <div className="business-total">
                    {t("إجمالي النتائج", "Total results")}: {result.total}
                </div>

                {listQuery.isPending ? (
                    <div className="business-empty">
                        {t("جاري التحميل...", "Loading...")}
                    </div>
                ) : listQuery.isError ? (
                    <div className="business-alert error">
                        {errorMessage(listQuery.error)}
                    </div>
                ) : result.items.length === 0 ? (
                    <div className="business-empty">
                        {t("لا توجد نتائج.", "No records found.")}
                    </div>
                ) : (
                    <div className="business-table-wrapper">
                        <table className="business-table">
                            <thead>
                                <tr>
                                    {config.columns.map(([key, arabic, english]) => (
                                        <th key={key}>{t(arabic, english)}</th>
                                    ))}

                                    <th>{t("الإجراءات", "Actions")}</th>
                                </tr>
                            </thead>

                            <tbody>
                                {result.items.map((row) => (
                                    <tr key={row.public_id}>
                                        {config.columns.map(([key]) => (
                                            <td key={key}>
                                                {key.includes("status")
                                                    ? statusBadge(row[key])
                                                    : display(cellValue(row, key))}
                                            </td>
                                        ))}

                                        <td>
                                            {module === "experts" ? (
                                                canApprove && (
                                                    <button
                                                        type="button"
                                                        className="business-button"
                                                        disabled={busy}
                                                        onClick={() =>
                                                            execute(
                                                                () => service.approveExpert(row.public_id),
                                                                t(
                                                                    "هل تريد اعتماد هذا الخبير؟",
                                                                    "Approve this expert?"
                                                                )
                                                            )
                                                        }
                                                    >
                                                        {t("اعتماد", "Approve")}
                                                    </button>
                                                )
                                            ) : (
                                                <button
                                                    type="button"
                                                    className="business-button secondary"
                                                    disabled={busy}
                                                    onClick={() => openDetails(row.public_id)}
                                                >
                                                    {t("التفاصيل", "Details")}
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <div className="business-pagination">
                    <button
                        type="button"
                        className="business-button secondary"
                        disabled={page <= 1 || listQuery.isFetching}
                        onClick={() => setPage((value) => value - 1)}
                    >
                        {t("السابق", "Previous")}
                    </button>

                    <span>{result.currentPage} / {result.lastPage}</span>

                    <button
                        type="button"
                        className="business-button secondary"
                        disabled={page >= result.lastPage || listQuery.isFetching}
                        onClick={() => setPage((value) => value + 1)}
                    >
                        {t("التالي", "Next")}
                    </button>
                </div>
            </section>

            {selected && (
                <AdminDetailsModal
                    title={t("التفاصيل", "Details")}
                    onClose={closeDetails}
                    busy={busy}
                    dir={ar ? "rtl" : "ltr"}
                >
                {feedbackToast}
                <section className="business-panel business-detail-panel">
                    <div className="business-section-heading">
                        <h2>{t("التفاصيل", "Details")}</h2>

                        <button
                            type="button"
                            className="business-icon-button"
                            aria-label={t("إغلاق", "Close")}
                            disabled={busy}
                            onClick={closeDetails}
                        >
                            <X size={22} />
                        </button>
                    </div>

                    

                    {detailQuery.isPending ? (
                        <div className="business-empty">
                            {t("جاري تحميل التفاصيل...", "Loading details...")}
                        </div>
                    ) : detailQuery.isError ? (
                        <div className="business-alert error">
                            {errorMessage(detailQuery.error)}
                        </div>
                    ) : (
                        <>
                            {module === "organizations" && (
                                <>
                                    {renderDetails(detail?.organization)}

                                    {detail?.organization?.verification_status !== "verified" && (
                                        <div className="kh-verification-notice">
                                            <strong>
                                                {t("المؤسسة غير موثقة", "Organization not verified")}
                                            </strong>

                                            {t(
                                                "يجب اعتماد طلب تسجيل المؤسسة قبل تفعيلها.",
                                                "Approve the organization registration request before activation."
                                            )}

                                            {canApprove && (
                                                <div className="kh-activation-actions">
                                                    <button
                                                        type="button"
                                                        className="business-button"
                                                        disabled
                                                    >
                                                        {t("تفعيل المؤسسة", "Activate organization")}
                                                    </button>
                                                </div>
                                            )}

                                            <Link to={verificationLink("organization", selected)}>
                                                {t("طلبات التحقق", "Verification requests")}
                                            </Link>
                                        </div>
                                    )}

                                    {canApprove &&
                                        detail?.organization?.status === "pending" &&
                                        detail?.organization?.verification_status === "verified" && (
                                            <button
                                                type="button"
                                                className="business-button"
                                                disabled={busy || detail?.organization?.verification_status !== "verified"}
                                                onClick={() =>
                                                    execute(
                                                        () => service.activateOrganization(selected),
                                                        t(
                                                            "هل تريد تفعيل المؤسسة؟",
                                                            "Activate this organization?"
                                                        )
                                                    )
                                                }
                                            >
                                                {t("تفعيل المؤسسة", "Activate organization")}
                                            </button>
                                        )}

                                    <h3>{t("الأعضاء", "Members")}</h3>

                                    {(detail?.members?.data || []).map((member) => (
                                        <div className="business-item" key={member.public_id}>
                                            <div>
                                                <strong>{member.name}</strong>
                                                <p>{member.email}</p>
                                            </div>

                                            {statusBadge(member.membership_role)}
                                        </div>
                                    ))}

                                    <div className="business-pagination">
                                        <button
                                            type="button"
                                            className="business-button secondary"
                                            disabled={memberPage <= 1 || busy}
                                            onClick={() => setMemberPage((value) => value - 1)}
                                        >
                                            {t("السابق", "Previous")}
                                        </button>

                                        <span>
                                            {memberPage} / {detail?.members?.last_page || 1}
                                        </span>

                                        <button
                                            type="button"
                                            className="business-button secondary"
                                            disabled={
                                                busy ||
                                                memberPage >= (detail?.members?.last_page || 1)
                                            }
                                            onClick={() => setMemberPage((value) => value + 1)}
                                        >
                                            {t("التالي", "Next")}
                                        </button>
                                    </div>
                                </>
                            )}

                            {module === "partners" && (
                                <>
                                    {renderDetails(detail?.partner)}

                                    {detail?.partner?.partner_type === "organization" && (
                                        <div className="kh-verification-notice">
                                            <strong>
                                                {t("متطلبات تفعيل المؤسسة المرتبطة", "Linked organization requirements")}
                                            </strong>

                                            {organizationQuery.isLoading && (
                                                <p>{t("جاري التحميل", "Loading organization...")}</p>
                                            )}

                                            {linkedOrganization && (
                                                <>
                                                    <p>
                                                        {linkedOrganization.commercial_name ||
                                                            linkedOrganization.legal_name}
                                                    </p>

                                                    <div className="business-tags">
                                                        {statusBadge(linkedOrganization.status)}
                                                        {statusBadge(linkedOrganization.verification_status)}
                                                    </div>
                                                </>
                                            )}

                                            {(!linkedOrganization ||
                                                linkedOrganization.status !== "active" ||
                                                linkedOrganization.verification_status !== "verified") && (
                                                <p>
                                                    {t(
                                                        "يجب توثيق المؤسسة وتفعيلها قبل تفعيل الشريك.",
                                                        "The organization must be verified and activated before partner activation."
                                                    )}
                                                </p>
                                            )}

                                            {organizationId && (
                                                <div className="business-actions">
                                                    <Link
                                                        className="business-button secondary"
                                                        to={verificationLink("organization", organizationId)}
                                                    >
                                                        {t("طلبات تحقق المؤسسة", "Organization verification requests")}
                                                    </Link>

                                                    <Link
                                                        className="business-button secondary"
                                                        to="/admin/organizations"
                                                    >
                                                        {t("إدارة المؤسسات", "Manage organizations")}
                                                    </Link>
                                                </div>
                                            )}
                                        </div>
                                    )}

{detail?.partner?.organization_public_id && (
    <div className="kh-verification-notice">
        <strong>
            {t(
                "\u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u0627\u0644\u0645\u0631\u062a\u0628\u0637\u0629",
                "Linked organization"
            )}
        </strong>
        <p>{detail.partner.organization_name}</p>
        <Link to={verificationLink(
            "organization",
            detail.partner.organization_public_id
        )}>
            {t(
                "\u0637\u0644\u0628\u0627\u062a \u062a\u0648\u062b\u064a\u0642 \u0627\u0644\u0645\u0624\u0633\u0633\u0629",
                "Organization verification requests"
            )}
        </Link>
        <div>
            <Link to="/admin/organizations">
                {t(
                    "\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0645\u0624\u0633\u0633\u0627\u062a",
                    "Manage organizations"
                )}
            </Link>
        </div>
    </div>
)}

<Link to={verificationLink("partner", selected)}>
    {t(
        "\u0637\u0644\u0628\u0627\u062a \u062a\u0648\u062b\u064a\u0642 \u0647\u0630\u0627 \u0627\u0644\u0634\u0631\u064a\u0643",
        "This partner's verification requests"
    )}
</Link>

                                    {detail?.partner?.verification_status !== "verified" && (
                                        <div className="kh-verification-notice">
                                            <strong>
                                                {t("الشريك غير موثق", "Partner not verified")}
                                            </strong>

                                            {t(
                                                "يجب اعتماد طلب توثيق الشريك واستكمال متطلبات المؤسسة قبل التفعيل.",
                                                "Partner verification and organization requirements must be completed before activation."
                                            )}

                                            {canApprove && (
                                                <div className="kh-activation-actions">
                                                    <button
                                                        type="button"
                                                        className="business-button"
                                                        disabled
                                                    >
                                                        {t("تفعيل الشريك", "Activate partner")}
                                                    </button>
                                                </div>
                                            )}

                                            <Link to={verificationLink("partner", selected)}>
                                                {t("مراجعة طلبات التحقق", "Review verification requests")}
                                            </Link>
                                        </div>
                                    )}

                                    {canApprove &&
                                        detail?.partner?.status === "pending" &&
                                        detail?.partner?.verification_status === "verified" && (
                                            <button
                                                type="button"
                                                className="business-button"
                                                disabled={busy || detail?.partner?.verification_status !== "verified" || (detail?.partner?.partner_type === "organization" && (linkedOrganization?.status !== "active" || linkedOrganization?.verification_status !== "verified"))}
                                                onClick={() =>
                                                    execute(
                                                        () => service.activatePartner(selected),
                                                        t(
                                                            "هل تريد تفعيل الشريك؟",
                                                            "Activate this partner?"
                                                        )
                                                    )
                                                }
                                            >
                                                {t("تفعيل الشريك", "Activate partner")}
                                            </button>
                                        )}

                                    <h3>{t("أنشطة الشريك", "Partner activities")}</h3>

                                    {(detail?.activities || []).map((activity) => (
                                        <div className="business-activity" key={activity.public_id}>
                                            <h4>
                                                {ar ? activity.name_ar : activity.name_en}
                                            </h4>

                                            <div className="business-tags">
                                                {statusBadge(activity.status)}
                                                {statusBadge(activity.verification_status)}
                                                {statusBadge(activity.approval_status)}
                                            </div>

                                            <p>
                                                {t("انتهاء الرخصة", "License expiry")}:{" "}
                                                {display(activity.license_expires_at)}
                                            </p>

                                            {canApprove &&
                                                activity.approval_status === "pending" &&
                                                (
                                                    detail?.partner?.status !== "active" ||
                                                    activity.verification_status !== "verified" ||
                                                    Boolean(activity.suspended_at)
                                                ) && (
                                                    <div className="kh-verification-notice">
                                                        <strong>
                                                            {t("متطلبات تفعيل النشاط", "Activity activation requirements")}
                                                        </strong>

                                                        {detail?.partner?.status !== "active" && (
                                                            <p>{t("يجب تفعيل الشريك أولا.", "Activate the partner first.")}</p>
                                                        )}

                                                        {activity.verification_status !== "verified" && (
                                                            <p>{t("يجب توثيق النشاط والرخصة المطلوبة.", "Verify the activity and required license.")}</p>
                                                        )}

                                                        {activity.suspended_at && (
                                                            <p>{t("النشاط موقوف.", "Activity is suspended.")}</p>
                                                        )}

                                                        <button
                                                            type="button"
                                                            className="business-button"
                                                            disabled
                                                        >
                                                            {t("اعتماد وتفعيل النشاط", "Approve and activate")}
                                                        </button>

                                                        <div>
                                                            <Link to={verificationLink("partner_activity", activity.public_id)}>
                                                                {t("طلبات التحقق", "Verification requests")}
                                                            </Link>
                                                        </div>
                                                    </div>
                                                )}

                                            {activity.suspension_reason && (
                                                <p>{activity.suspension_reason}</p>
                                            )}

                                            {canApprove &&
                                                detail?.partner?.status === "active" &&
                                                activity.verification_status === "verified" &&
                                                activity.approval_status === "pending" &&
                                                !activity.suspended_at && (
                                                    <button
                                                        type="button"
                                                        className="business-button"
                                                        disabled={busy || detail?.partner?.status !== "active" || detail?.partner?.verification_status !== "verified"}
                                                        onClick={() =>
                                                            execute(
                                                                () => service.activateActivity(
                                                                    selected,
                                                                    activity.public_id
                                                                ),
                                                                t(
                                                                    "هل تريد تفعيل النشاط؟",
                                                                    "Activate this activity?"
                                                                )
                                                            )
                                                        }
                                                    >
                                                        {t("اعتماد وتفعيل النشاط", "Approve and activate")}
                                                    </button>
                                                )}
                                        </div>
                                    ))}
                                </>
                            )}

                            {module === "verifications" && (
                                <>
                                    {renderDetails(verification)}

                                    {verification && (
                                        <div className="kh-verification-notice">
                                            <strong>
                                                {t("حالة مراجعة الطلب", "Review workflow")}
                                            </strong>

                                            {!canApprove ? (
                                                <p>
                                                    {t("لا تمتلك صلاحية اتخاذ القرار.", "You do not have approval permission.")}
                                                </p>
                                            ) : verification.status === "submitted" ? (
                                                <p>
                                                    {t("استلم الطلب للمراجعة حتى تظهر إجراءات الاعتماد والرفض.", "Claim the request to access approval and rejection actions.")}
                                                </p>
                                            ) : verification.status === "under_review" && !assignedToMe ? (
                                                <p>
                                                    {t("الطلب مسند إلى مراجع آخر.", "The request is assigned to another reviewer.")}
                                                </p>
                                            ) : verification.status === "under_review" ? (
                                                <p>
                                                    {t("راجع المستندات ثم سجل القرار.", "Review the documents and record your decision.")}
                                                </p>
                                            ) : (
                                                <p>
                                                    {t("حالة الطلب الحالية", "Current request status")}: {display(verification.status)}
                                                </p>
                                            )}
                                        </div>
                                    )}

                                    {canApprove && verification?.status === "submitted" && (
                                        <button
                                            type="button"
                                            className="business-button"
                                            disabled={busy}
                                            onClick={() =>
                                                execute(
                                                    () => service.claimVerification(selected),
                                                    t(
                                                        "هل تريد استلام الطلب للمراجعة؟",
                                                        "Claim this request for review?"
                                                    )
                                                )
                                            }
                                        >
                                            {t("استلام للمراجعة", "Claim request")}
                                        </button>
                                    )}

                                    <h3>{t("المستندات", "Documents")}</h3>

                                    {documents.length === 0 && (
                                        <p>{t("لا توجد مستندات.", "No documents.")}</p>
                                    )}

                                    {documents.map((document) => (
                                        <div className="business-item" key={document.public_id}>
                                            <div>
                                                <strong>{document.original_name}</strong>

                                                <p>{display(document.document_type)}</p>

                                                <p>
                                                    {t("جهة الإصدار", "Issuer")}:{" "}
                                                    {display(document.issuing_authority)}
                                                </p>

                                                <p>
                                                    {t("تاريخ الانتهاء", "Expiry")}:{" "}
                                                    {display(document.expires_at)}
                                                </p>

                                                <div className="business-tags">
                                                    {statusBadge(document.status)}
                                                    {statusBadge(document.scan_status)}
                                                </div>
                                            </div>

                                            {canApprove &&
                                                assignedToMe &&
                                                document.scan_status === "clean" && (
                                                    <button
                                                        type="button"
                                                        className="business-button secondary"
                                                        disabled={busy}
                                                        onClick={() => downloadDocument(document)}
                                                    >
                                                        {t("تحميل", "Download")}
                                                    </button>
                                                )}
                                        </div>
                                    ))}

                                    {canApprove &&
                                        assignedToMe &&
                                        verification?.status === "under_review" && (
                                            <div className="business-decision">
                                                <h3>{t("قرار المراجعة", "Review decision")}</h3>

                                                <textarea
                                                    rows={5}
                                                    maxLength={5000}
                                                    value={notes}
                                                    disabled={busy}
                                                    placeholder={t(
                                                        "اكتب ملاحظات المراجعة...",
                                                        "Enter review notes..."
                                                    )}
                                                    onChange={(event) => setNotes(event.target.value)}
                                                />

                                                {!documentsReady && (
                                                    <div className="business-alert error">
                                                        {t(
                                                            "المستندات غير جاهزة للاعتماد الأمني.",
                                                            "Documents have not passed the required checks."
                                                        )}
                                                    </div>
                                                )}

                                                <div className="business-actions">
                                                    <button
                                                        type="button"
                                                        className="business-button"
                                                        disabled={busy || !documentsReady}
                                                        onClick={() => decide("approved")}
                                                    >
                                                        {t("اعتماد", "Approve")}
                                                    </button>

                                                    <button
                                                        type="button"
                                                        className="business-button secondary"
                                                        disabled={busy}
                                                        onClick={() => decide("changes_requested")}
                                                    >
                                                        {t("طلب تعديلات", "Request changes")}
                                                    </button>

                                                    <button
                                                        type="button"
                                                        className="business-button danger"
                                                        disabled={busy}
                                                        onClick={() => decide("rejected")}
                                                    >
                                                        {t("رفض", "Reject")}
                                                    </button>
                                                </div>
                                            </div>
                                        )}

                                    {canApprove &&
                                        verification?.status === "under_review" &&
                                        (assignedToMe || superAdmin) && (
                                            <button
                                                type="button"
                                                className="business-button secondary"
                                                disabled={busy}
                                                onClick={() =>
                                                    execute(
                                                        () => service.releaseVerification(selected),
                                                        t(
                                                            "هل تريد تحرير الطلب من المراجع؟",
                                                            "Release the assigned reviewer?"
                                                        )
                                                    )
                                                }
                                            >
                                                {t("تحرير الطلب", "Release request")}
                                            </button>
                                        )}

                                    <h3>{t("سجل المراجعات", "Review history")}</h3>

                                    {(detail?.reviews || []).map((review, index) => (
                                        <div className="business-item" key={index}>
                                            <div>
                                                {statusBadge(review.decision)}
                                                <p>{display(review.notes)}</p>
                                                <small>{display(review.reviewed_at)}</small>
                                            </div>
                                        </div>
                                    ))}
                                </>
                            )}
                        </>
                    )}
                </section>
                </AdminDetailsModal>
            )}
        </div>
    );
}
