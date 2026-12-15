import FormDialog from "../../components/ui/FormDialog";
import VerificationReadiness from "../../components/verification/VerificationReadiness";
import { documentReadiness } from "../../utils/verificationExperience";

import ActionToast from "../../components/ui/ActionToast";
import ConfirmDialog from "../../components/ui/ConfirmDialog";
import { useState } from "react";

import {
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";

import { useTranslation } from "react-i18next";
import { Link, useParams } from "react-router-dom";

import {
    ArrowLeft,
    ShieldCheck,
    FileText,
    Send,
    XCircle,
    UploadCloud,
    RefreshCw,
} from "lucide-react";

import verificationService from "../../services/verificationService";

import VerificationStatus from "../../components/verification/VerificationStatus";

import VerificationDocumentForm from "../../components/verification/VerificationDocumentForm";

import VerificationDocumentList from "../../components/verification/VerificationDocumentList";

import { normalizeApiError } from "../../utils/apiErrors";

import "../../styles/onboarding.css";
import "../../styles/verification.css";

export default function VerificationDetailsPage() {
    const { publicId } = useParams();
    const { i18n } = useTranslation();
    const queryClient = useQueryClient();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [uploading, setUploading] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [confirmation, setConfirmation] = useState(null);

    const details = useQuery({
        queryKey: ["verification", "details", publicId],

        queryFn: () =>
            verificationService.show(publicId),

        enabled: Boolean(publicId),

        refetchInterval: (query) =>
            ["submitted", "under_review"].includes(
                query.state.data?.status
            ) ? 15000 : false,
    });

    const types = useQuery({
        queryKey: ["verification", "types"],
        queryFn: verificationService.types,
    });

    const documents = useQuery({
        queryKey: ["verification", "documents", publicId],

        queryFn: () =>
            verificationService.documents(publicId),

        enabled: Boolean(
            publicId && details.isSuccess
        ),

        refetchInterval: (query) => {
            const documents = query.state.data;

            if (!Array.isArray(documents)) {
                return false;
            }

            return documents.some(
                (document) =>
                    document.scan_status === "pending" ||
                    document.scan_status === "scanning"
            ) ? 15000 : false;
        },
    });

    const request = details.data;

    const items = Array.isArray(documents.data)
        ? documents.data
        : [];

    const editable = [
        "draft",
        "changes_requested",
    ].includes(request?.status);

    const cancellable = [
        "draft",
        "submitted",
        "changes_requested",
    ].includes(request?.status);

    const { allScanned } = documentReadiness(items);

    const canSubmit =
        editable &&
        documents.isSuccess &&
        allScanned;

    const verificationType = (Array.isArray(types.data) ? types.data : []).find(
        (item) =>
            item.code === request?.verification_type
    );

    const targetLabels = {
        user: t("حساب شخصي", "Personal account"),
        organization: t("مؤسسة", "Organization"),
        partner: t("شريك", "Partner"),
        partner_activity: t("نشاط شريك", "Partner activity"),
    };

    function formatDate(value) {
        if (!value) return "—";

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? "—"
            : date.toLocaleDateString(
                ar ? "ar-JO" : "en-GB"
            );
    }

    async function refresh() {
        await Promise.all([
            queryClient.invalidateQueries({
                queryKey: [
                    "verification",
                    "details",
                    publicId,
                ],
            }),

            queryClient.invalidateQueries({
                queryKey: [
                    "verification",
                    "documents",
                    publicId,
                ],
            }),

            queryClient.invalidateQueries({
                queryKey: [
                    "verification",
                    "requests",
                ],
            }),
        ]);
    }

    async function execute() {
        if (busy || !confirmation) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            if (confirmation === "submit") {
                await verificationService.submit(publicId);

                setSuccess(t(
                    "تم إرسال الطلب للمراجعة.",
                    "Request submitted for review."
                ));
            }

            if (confirmation === "cancel") {
                await verificationService.cancel(publicId);

                setSuccess(t(
                    "تم إلغاء طلب التحقق.",
                    "Verification request cancelled."
                ));
            }

            setConfirmation(null);
            setUploading(false);

            await refresh();
        } catch (exception) {
            const normalized =
                normalizeApiError(exception);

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

    if (!publicId) {
        return (
            <section className="account-panel">
                {t("معرف غير صالح.", "Invalid identifier.")}
            </section>
        );
    }

    if (details.isPending) {
        return (
            <section className="account-panel" role="status">
                {t("جاري التحميل...", "Loading...")}
            </section>
        );
    }

    if (details.isError || !request) {
        return (
            <section className="account-panel">
                <div className="account-error">
                    {details.isError
                        ? normalizeApiError(details.error).message
                        : t("الطلب غير متاح.", "Request unavailable.")}
                </div>

                <button
                    className="account-secondary"
                    onClick={() => details.refetch()}
                >
                    {t("إعادة المحاولة", "Retry")}
                </button>
            </section>
        );
    }

    const fields = [
        [
            t("رقم الطلب", "Request number"),
            request.request_number,
        ],
        [
            t("نوع الجهة", "Target type"),
            targetLabels[request.target_type],
        ],
        [
            t("تاريخ الإنشاء", "Created"),
            formatDate(request.created_at),
        ],
        [
            t("تاريخ الإرسال", "Submitted"),
            formatDate(request.submitted_at),
        ],
        [
            t("تاريخ القرار", "Resolved"),
            formatDate(request.resolved_at),
        ],
        [
            t("تاريخ انتهاء الصلاحية", "Expiry date"),
            formatDate(request.expires_at),
        ],
    ];

    return (
        <div className="account-stack">
            <Link
                className="account-secondary organization-back"
                to="/account/verification"
            >
                <ArrowLeft size={18} />

                {t("طلبات التحقق", "Verification requests")}
            </Link>

            <ActionToast
                message={confirmation ? "" : error || success}
                type={error ? "error" : "success"}
                ar={ar}
                onClose={() => {
                    setError("");
                    setSuccess("");
                }}
            />

            <section className="account-panel">
                <div className="account-panel-heading">
                    <ShieldCheck size={28} />

                    <div>
                        <h2>
                            {verificationType
                                ? ar
                                    ? verificationType.name_ar
                                    : verificationType.name_en
                                : request.verification_type}
                        </h2>

                        <p>{request.request_number}</p>
                    </div>
                </div>

                <VerificationStatus status={request.status} />

                <div className="organization-data-grid">
                    {fields.map(([name, value]) => (
                        <div
                            className="organization-data-item"
                            key={name}
                        >
                            <span>{name}</span>
                            <strong>{value || "—"}</strong>
                        </div>
                    ))}
                </div>

                {request.applicant_notes && (
                    <div className="account-notice">
                        <strong>
                            {t("ملاحظات مقدم الطلب", "Applicant notes")}
                        </strong>

                        <p>{request.applicant_notes}</p>
                    </div>
                )}

                {request.status === "changes_requested" && (
                    <div className="account-notice">
                        {t(
                            "يتطلب الطلب تعديلات قبل إعادة إرساله للمراجعة.",
                            "Changes are required before resubmitting this request."
                        )}
                    </div>
                )}

                <div className="onboarding-actions">
                    {editable && (
                        <button
                            className="account-primary"
                            disabled={busy || !canSubmit}
                            onClick={() =>
                                setConfirmation("submit")
                            }
                        >
                            <Send size={18} />

                            {t("إرسال للمراجعة", "Submit for review")}
                        </button>
                    )}

                    {cancellable && (
                        <button
                            className="account-danger"
                            disabled={busy}
                            onClick={() =>
                                setConfirmation("cancel")
                            }
                        >
                            <XCircle size={18} />

                            {t("إلغاء الطلب", "Cancel request")}
                        </button>
                    )}
                </div>

                {editable && documents.isSuccess && (
                    <VerificationReadiness
                        documents={items}
                        ar={ar}
                    />
                )}
            </section>

            <section className="account-panel">
                <div className="account-panel-heading">
                    <FileText size={26} />

                    <div>
                        <h2>
                            {t("الوثائق المرفقة", "Attached documents")}
                        </h2>

                        <p>
                            {t("عدد الوثائق", "Documents")}:{" "}
                            {items.length} / 10
                        </p>
                    </div>
                </div>

                <div className="onboarding-actions">
                    {editable && items.length < 10 && (
                        <button
                            className="account-primary"
                            disabled={busy}
                            onClick={() =>
                                setUploading(true)
                            }
                        >
                            <UploadCloud size={18} />

                            {t("إضافة وثيقة", "Add document")}
                        </button>
                    )}

                    <button
                        className="account-secondary"
                        disabled={busy || documents.isFetching}
                        onClick={refresh}
                    >
                        <RefreshCw size={17} />

                        {t("تحديث", "Refresh")}
                    </button>
                </div>

                {editable && uploading && (
                    <FormDialog
                        ar={ar}
                        title={t(
                            "إضافة وثيقة",
                            "Add document"
                        )}
                        description={t(
                            "ارفع وثيقة واضحة وسارية المفعول.",
                            "Upload a clear and valid document."
                        )}
                        onClose={() => setUploading(false)}
                    >
                    <VerificationDocumentForm
                        publicId={publicId}
                        onUploaded={() => {
                            setError("");
                            setSuccess(t(
                                "تم رفع الوثيقة بنجاح وهي بانتظار الفحص الأمني.",
                                "Document uploaded successfully and awaiting security scan."
                            ));
                            setUploading(false);
                            refresh();
                        }}
                    />
                    </FormDialog>
                )}

                {documents.isPending && (
                    <p>
                        {t("جاري تحميل الوثائق...", "Loading documents...")}
                    </p>
                )}

                {documents.isError && (
                    <div className="account-error">
                        {normalizeApiError(documents.error).message}

                        <button
                            className="account-secondary"
                            onClick={() => documents.refetch()}
                        >
                            {t("إعادة المحاولة", "Retry")}
                        </button>
                    </div>
                )}

                {documents.isSuccess && (
                    <VerificationDocumentList
                        publicId={publicId}
                        documents={items}
                        editable={editable && !busy}
                        onChanged={refresh}
                    />
                )}
            </section>

            {confirmation && (
                <ConfirmDialog
                    title={confirmation === "submit"
                        ? t("تأكيد إرسال الطلب", "Confirm submission")
                        : t("تأكيد إلغاء الطلب", "Confirm cancellation")}
                    ar={ar}
                    busy={busy}
                    danger={confirmation === "cancel"}
                    error={error}
                    onCancel={() => {
                        setError("");
                        setConfirmation(null);
                    }}
                >

                    <p>
                        {confirmation === "submit"
                            ? t(
                                "هل أنت متأكد من إرسال الطلب؟ لن تستطيع تعديل الوثائق بعد الإرسال إلا إذا طلب المراجع تعديلات.",
                                "Submit this request? Documents cannot be edited after submission unless changes are requested."
                            )
                            : t(
                                "هل أنت متأكد من إلغاء طلب التحقق؟",
                                "Are you sure you want to cancel this verification request?"
                            )}
                    </p>

                    <div className="onboarding-actions">
                        <button
                            className={
                                confirmation === "submit"
                                    ? "account-primary"
                                    : "account-danger"
                            }
                            disabled={busy}
                            onClick={execute}
                        >
                            {busy
                                ? t("جاري التنفيذ...", "Processing...")
                                : t("تأكيد", "Confirm")}
                        </button>

                        <button
                            className="account-secondary"
                            disabled={busy}
                            onClick={() =>
                                setConfirmation(null)
                            }
                        >
                            {t("رجوع", "Back")}
                        </button>
                    </div>
                </ConfirmDialog>
            )}
        </div>
    );
}