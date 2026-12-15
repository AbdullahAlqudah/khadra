import ConfirmDialog from "../ui/ConfirmDialog";
import { useState } from "react";
import { useTranslation } from "react-i18next";

import {
    FileText,
    Download,
    Trash2,
    ShieldCheck,
} from "lucide-react";

import verificationService from "../../services/verificationService";
import VerificationStatus from "./VerificationStatus";
import { normalizeApiError } from "../../utils/apiErrors";

const documentTypes = {
    national_id: ["الهوية الشخصية", "National ID"],
    passport: ["جواز السفر", "Passport"],
    organization_registration: ["تسجيل المؤسسة", "Organization registration"],
    commercial_registration: ["السجل التجاري", "Commercial registration"],
    tax_certificate: ["الشهادة الضريبية", "Tax certificate"],
    professional_license: ["الرخصة المهنية", "Professional license"],
    supplier_license: ["رخصة المورد", "Supplier license"],
    nursery_license: ["رخصة المشتل", "Nursery license"],
    service_provider_license: ["رخصة مقدم الخدمات", "Service provider license"],
    academic_certificate: ["الشهادة الأكاديمية", "Academic certificate"],
    professional_certificate: ["الشهادة المهنية", "Professional certificate"],
    authorization_letter: ["كتاب التفويض", "Authorization letter"],
    other: ["وثيقة أخرى", "Other document"],
};

export default function VerificationDocumentList({
    publicId,
    documents = [],
    editable = false,
    onChanged,
}) {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [confirmation, setConfirmation] = useState(null);

    function typeName(code) {
        const item = documentTypes[code];

        return item
            ? item[ar ? 0 : 1]
            : code;
    }

    function formatSize(bytes) {
        const size = Number(bytes);

        if (!Number.isFinite(size)) return "—";

        if (size < 1024) {
            return `${size} B`;
        }

        if (size < 1024 * 1024) {
            return `${(size / 1024).toFixed(1)} KB`;
        }

        return `${(size / 1024 / 1024).toFixed(2)} MB`;
    }

    async function download(document) {
        if (busy) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            const blob =
                await verificationService.downloadDocument(
                    publicId,
                    document.public_id
                );

            const extensions = {
                "application/pdf": "pdf",
                "image/jpeg": "jpg",
                "image/png": "png",
            };

            const extension =
                extensions[document.mime_type] || "bin";

            const url = URL.createObjectURL(blob);

            const anchor =
                window.document.createElement("a");

            anchor.href = url;

            anchor.download =
                `verification-${document.public_id}.${extension}`;

            window.document.body.appendChild(anchor);

            anchor.click();
            anchor.remove();

            window.setTimeout(
                () => URL.revokeObjectURL(url),
                1000
            );
        } catch (exception) {
            setError(
                normalizeApiError(exception).message
            );
        } finally {
            setBusy(false);
        }
    }

    async function remove() {
        if (busy || !confirmation) return;

        setBusy(true);
        setError("");
        setSuccess("");

        try {
            await verificationService.removeDocument(
                publicId,
                confirmation.public_id
            );

            setConfirmation(null);

            setSuccess(t(
                "تم حذف الوثيقة من الطلب.",
                "Document removed from the request."
            ));

            await onChanged?.();
        } catch (exception) {
            setError(
                normalizeApiError(exception).message
            );
        } finally {
            setBusy(false);
        }
    }

    return (
        <div className="account-stack">
            {error && !confirmation && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            {success && (
                <div className="account-success" role="status">
                    {success}
                </div>
            )}

            {!documents.length && (
                <div className="onboarding-empty">
                    <FileText size={42} />

                    <h3>
                        {t(
                            "لا توجد وثائق مرفقة",
                            "No attached documents"
                        )}
                    </h3>
                </div>
            )}

            {documents.map((document) => (
                <article
                    className="verification-document"
                    key={document.public_id}
                >
                    <div className="onboarding-icon">
                        <FileText size={26} />
                    </div>

                    <div className="verification-document-info">
                        <strong>
                            {typeName(document.document_type)}
                        </strong>

                        <p>{document.original_name}</p>

                        <p>
                            {formatSize(document.size_bytes)}
                        </p>

                        {document.issuing_authority && (
                            <p>
                                {t("الجهة المصدرة", "Issuing authority")}
                                : {document.issuing_authority}
                            </p>
                        )}

                        {document.issued_at && (
                            <p>
                                {t("تاريخ الإصدار", "Issue date")}
                                : {document.issued_at}
                            </p>
                        )}

                        {document.expires_at && (
                            <p>
                                {t("تاريخ الانتهاء", "Expiry date")}
                                : {document.expires_at}
                            </p>
                        )}

                        <div className="onboarding-statuses">
                            <VerificationStatus
                                status={document.status}
                            />

                            <ShieldCheck size={16} />

                            <VerificationStatus
                                status={document.scan_status}
                            />
                        </div>

                        {document.review_notes && (
                            <div className="account-notice">
                                {document.review_notes}
                            </div>
                        )}

                        {document.scan_status === "pending" && (
                            <p>
                                {t(
                                    "بانتظار الفحص الأمني.",
                                    "Awaiting security scan."
                                )}
                            </p>
                        )}
                    </div>

                    <div className="verification-document-actions">
                        <button
                            type="button"
                            className="account-secondary"
                            disabled={
                                busy ||
                                document.scan_status !== "clean"
                            }
                            onClick={() => download(document)}
                        >
                            <Download size={17} />

                            {t("تحميل", "Download")}
                        </button>

                        {editable && (
                            <button
                                type="button"
                                className="account-danger"
                                disabled={busy}
                                onClick={() =>
                                    setConfirmation(document)
                                }
                            >
                                <Trash2 size={17} />

                                {t("حذف", "Remove")}
                            </button>
                        )}
                    </div>
                </article>
            ))}

            {confirmation && (
                <ConfirmDialog
                    title={t("تأكيد حذف الوثيقة", "Confirm document removal")}
                    ar={ar}
                    busy={busy}
                    danger
                    error={error}
                    onCancel={() => {
                        setError("");
                        setConfirmation(null);
                    }}
                >

                    <p>
                        {t(
                            "هل أنت متأكد من إزالة هذه الوثيقة من طلب التحقق؟",
                            "Are you sure you want to remove this document from the verification request?"
                        )}
                    </p>

                    <strong>
                        {confirmation.original_name}
                    </strong>

                    <div className="onboarding-actions">
                        <button
                            type="button"
                            className="account-danger"
                            disabled={busy}
                            onClick={remove}
                        >
                            {busy
                                ? t("جاري الحذف...", "Removing...")
                                : t("تأكيد الحذف", "Confirm removal")}
                        </button>

                        <button
                            type="button"
                            className="account-secondary"
                            disabled={busy}
                            onClick={() => {
                                setError("");
                                setConfirmation(null);
                            }}
                        >
                            {t("رجوع", "Cancel")}
                        </button>
                    </div>
                </ConfirmDialog>
            )}
        </div>
    );
}
