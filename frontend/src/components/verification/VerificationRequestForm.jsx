import { useState, useRef } from "react";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import {
    ShieldCheck,
    UploadCloud,
    FileText,
    Plus,
    Trash2,
    Send,
    CheckCircle2
} from "lucide-react";

import verificationService from "../../services/verificationService";
import { useAuthStore } from "../../stores/authStore";
import { normalizeApiError } from "../../utils/apiErrors";

const requirements = {
    identity: ["national_id", "passport"],

    organization_registration: [
        "organization_registration",
        "commercial_registration"
    ],

    partner_verification: [
        "national_id",
        "passport",
        "organization_registration",
        "commercial_registration"
    ],

    supplier_license: ["supplier_license"],

    nursery_license: ["nursery_license"],

    service_provider_license: ["service_provider_license"],

    marketplace_seller_verification: [
        "national_id",
        "commercial_registration",
        "organization_registration",
        "professional_license"
    ],

    agricultural_expert_verification: [
        "academic_certificate",
        "professional_certificate",
        "professional_license"
    ]
};

const labels = {
    national_id: ["الهوية الشخصية", "National ID"],
    passport: ["جواز السفر", "Passport"],
    organization_registration: ["تسجيل المؤسسة", "Organization registration"],
    commercial_registration: ["السجل التجاري", "Commercial registration"],
    supplier_license: ["رخصة المورد", "Supplier license"],
    nursery_license: ["رخصة المشتل", "Nursery license"],
    service_provider_license: ["رخصة مقدم الخدمات", "Service provider license"],
    professional_license: ["الرخصة المهنية", "Professional license"],
    academic_certificate: ["الشهادة الأكاديمية", "Academic certificate"],
    professional_certificate: ["الشهادة المهنية", "Professional certificate"],
    authorization_letter: ["كتاب التفويض", "Authorization letter"],
    tax_certificate: ["الشهادة الضريبية", "Tax certificate"],
    other: ["وثيقة إضافية", "Other document"]
};

const newDocument = (type = "") => ({
    document_type: type,
    document_number: "",
    issuing_authority: "",
    issued_at: "",
    expires_at: "",
    file: null,
    uploaded: false
});

export default function VerificationRequestForm({
    onCreated,
    onCancel,
    target = null
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const user = useAuthStore(state => state.user);

    const targetType = target?.type || "user";
    const targetPublicId = target?.public_id ||
        user?.public_id ||
        user?.id;

    const targetLabels = {
        user: t("الحساب الشخصي", "Personal account"),
        organization: t("المؤسسة", "Organization"),
        partner: t("الشريك", "Partner"),
        partner_activity: t("النشاط التجاري", "Business activity"),
    };

    const [selectedType, setSelectedType] = useState("");
    const [notes, setNotes] = useState("");
    const [documents, setDocuments] = useState([]);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [progress, setProgress] = useState("");
    const [draft, setDraft] = useState(null);

    const submitting = useRef(false);
    const sequence = useRef(0);

    const types = useQuery({
        queryKey: ["verification", "types"],
        queryFn: verificationService.types
    });

    const availableTypes = (types.data || []).filter(
        item =>
            item.target_type === targetType &&
            item.code !== "professional_qualification"
    );

    const selected = availableTypes.find(
        item => item.code === selectedType
    );

    const requiredTypes = requirements[selectedType] || [];

    const expiryRequired = Boolean(
        selected?.requires_expiry_date
    );

    function documentLabel(code) {
        const label = labels[code];

        return label ? label[ar ? 0 : 1] : code;
    }

    function chooseType(code) {
        if (draft || busy) return;

        setSelectedType(code);
        setError("");

        const allowed = requirements[code] || [];

        setDocuments(code ? [{
            ...newDocument(
                allowed.length === 1 ? allowed[0] : ""
            ),
            key: ++sequence.current
        }] : []);
    }

    function updateDocument(key, field, value) {
        setDocuments(previous =>
            previous.map(document =>
                document.key === key && !document.uploaded
                    ? { ...document, [field]: value }
                    : document
            )
        );
    }

    function addDocument() {
        if (busy || documents.length >= 10) return;

        setDocuments(previous => [
            ...previous,
            {
                ...newDocument(),
                key: ++sequence.current
            }
        ]);
    }

    function removeDocument(key) {
        if (busy) return;

        setDocuments(previous =>
            previous.filter(document =>
                document.key !== key || document.uploaded
            )
        );
    }

    function selectFile(key, event) {
        const file = event.target.files?.[0];

        setError("");

        if (!file) {
            updateDocument(key, "file", null);
            return;
        }

        const allowed = [
            "application/pdf",
            "image/jpeg",
            "image/png"
        ];

        if (
            !allowed.includes(file.type) ||
            !/\.(pdf|jpg|jpeg|png)$/i.test(file.name) ||
            file.size > 10 * 1024 * 1024
        ) {
            setError(t(
                "اختر ملف PDF أو JPG أو PNG بحجم لا يتجاوز 10MB.",
                "Choose a PDF, JPG or PNG file up to 10MB."
            ));

            event.target.value = "";
            updateDocument(key, "file", null);
            return;
        }

        updateDocument(key, "file", file);
    }

    async function submit(event) {
        event.preventDefault();

        if (
            submitting.current ||
            !selected ||
            !targetPublicId
        ) return;

        setError("");

        const matching = documents.filter(document =>
            requiredTypes.includes(document.document_type)
        );

        if (
            !matching.length ||
            documents.some(document =>
                !document.document_type ||
                (!document.file && !document.uploaded)
            )
        ) {
            setError(t(
                "أرفق الوثائق المطلوبة قبل تقديم الطلب.",
                "Attach the required documents before continuing."
            ));
            return;
        }

        if (
            expiryRequired &&
            !matching.some(document => document.expires_at)
        ) {
            setError(t(
                "يجب إدخال تاريخ انتهاء الوثيقة المطلوبة.",
                "A required document must have an expiry date."
            ));
            return;
        }

        submitting.current = true;
        setBusy(true);

        try {
            let result = draft;

            if (!result) {
                setProgress(t(
                    "جاري تجهيز الطلب...",
                    "Preparing request..."
                ));

                result = await verificationService.create({
                    verification_type: selected.code,
                    target_type: targetType,
                    target_public_id: targetPublicId,
                    applicant_notes: notes
                });

                if (!result?.public_id) {
                    throw new Error("Missing request identifier.");
                }

                setDraft(result);
            }

            for (let index = 0; index < documents.length; index++) {
                const document = documents[index];

                if (document.uploaded) continue;

                setProgress(
                    `${t("جاري رفع الوثائق", "Uploading documents")} ${index + 1}/${documents.length}`
                );

                await verificationService.uploadDocument(
                    result.public_id,
                    document
                );

                setDocuments(previous =>
                    previous.map(item =>
                        item.key === document.key
                            ? { ...item, uploaded: true }
                            : item
                    )
                );
            }

            setProgress(t(
                "تم رفع الوثائق وهي بانتظار الفحص الأمني.",
                "Documents uploaded and awaiting security scanning."
            ));

            await onCreated?.(result);

        } catch (exception) {
            const normalized = normalizeApiError(exception);

            const messages = Object.values(
                normalized.errors || {}
            ).flat();

            setError(
                messages.length
                    ? messages.join(" — ")
                    : normalized.message || exception.message
            );

        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }

    return (
        <form
            className="account-form"
            onSubmit={submit}
        >
                <div className="kh-target-notice">
                    <strong>
                        {t("الجهة المراد توثيقها", "Verification target")}
                    </strong>

                    <span>
                        {targetLabels[targetType] || targetType}
                    </span>

                    {target?.name && <span>{target.name}</span>}

                    <small>{targetPublicId}</small>
                </div>

            <div className="account-panel-heading">
                <ShieldCheck size={28} />

                <div>
                    <h2>
                        {t("تقديم طلب تحقق", "Verification application")}
                    </h2>

                    <p>
                        {t(
                            "أكمل البيانات وأرفق الوثائق من نفس النموذج.",
                            "Complete the application and attach documents in one form."
                        )}
                    </p>
                </div>
            </div>

            {error && (
                <div className="account-error" role="alert">
                    {error}
                </div>
            )}

            {progress && (
                <div className="account-notice" role="status">
                    {progress}
                </div>
            )}

            <div className="account-notice">
                <strong>
                    {t("الجهة المراد توثيقها", "Verification target")}
                </strong>

                <p>{target?.name || user?.name || "—"}</p>

                <small>
                    {{
                        user: t("حساب شخصي", "Personal account"),
                        organization: t("مؤسسة", "Organization"),
                        partner: t("شريك", "Partner"),
                        partner_activity: t("نشاط تجاري", "Business activity")
                    }[targetType]}
                </small>
            </div>

            <label className="account-field">
                <span>
                    {t("نوع التحقق", "Verification type")} *
                </span>

                <select
                    required
                    value={selectedType}
                    disabled={busy || Boolean(draft) || types.isPending}
                    onChange={event => chooseType(event.target.value)}
                >
                    <option value="">
                        {types.isPending
                            ? t("جاري التحميل...", "Loading...")
                            : t("اختر نوع التحقق", "Select verification type")}
                    </option>

                    {availableTypes.map(item => (
                        <option key={item.code} value={item.code}>
                            {ar ? item.name_ar : item.name_en}
                        </option>
                    ))}
                </select>
            </label>

            {types.isError && (
                <div className="account-error">
                    {normalizeApiError(types.error).message}

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => types.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </div>
            )}

            {selected && (
                <>
                    <div className="account-notice">
                        {ar
                            ? selected.description_ar
                            : selected.description_en}

                        <p>
                            <strong>
                                {t("أرفق وثيقة واحدة على الأقل من الأنواع التالية:", "Attach at least one of the following:")}
                            </strong>
                        </p>

                        <p>
                            {requiredTypes.map(documentLabel).join(" / ")}
                        </p>

                        {expiryRequired && (
                            <p>
                                {t(
                                    "تاريخ انتهاء الوثيقة مطلوب.",
                                    "A document expiry date is required."
                                )}
                            </p>
                        )}
                    </div>

                    <div className="account-panel-heading">
                        <FileText size={24} />

                        <div>
                            <h3>{t("الوثائق المرفقة", "Documents")}</h3>
                            <p>{documents.length} / 10</p>
                        </div>
                    </div>

                    {documents.map((document, index) => (
                        <section
                            key={document.key}
                            className="account-panel account-stack"
                        >
                            <div className="onboarding-actions">
                                <strong>
                                    {t("وثيقة", "Document")} {index + 1}
                                </strong>

                                {document.uploaded ? (
                                    <span>
                                        <CheckCircle2 size={18} />
                                        {t("تم الرفع", "Uploaded")}
                                    </span>
                                ) : (
                                    <button
                                        type="button"
                                        className="account-secondary"
                                        disabled={busy}
                                        onClick={() => removeDocument(document.key)}
                                    >
                                        <Trash2 size={17} />
                                        {t("إزالة", "Remove")}
                                    </button>
                                )}
                            </div>

                            <label className="account-field">
                                <span>{t("نوع الوثيقة", "Document type")} *</span>

                                <select
                                    required
                                    disabled={busy || document.uploaded}
                                    value={document.document_type}
                                    onChange={event =>
                                        updateDocument(
                                            document.key,
                                            "document_type",
                                            event.target.value
                                        )
                                    }
                                >
                                    <option value="">
                                        {t("اختر الوثيقة", "Select document")}
                                    </option>

                                    {[...new Set([
                                        ...requiredTypes,
                                        "authorization_letter",
                                        "tax_certificate",
                                        "other"
                                    ])].map(code => (
                                        <option key={code} value={code}>
                                            {documentLabel(code)}
                                        </option>
                                    ))}
                                </select>
                            </label>

                            <label className="verification-upload">
                                {document.file
                                    ? <FileText size={30} />
                                    : <UploadCloud size={30} />}

                                <strong>
                                    {document.file?.name ||
                                        t("اختر الملف", "Choose file")}
                                </strong>

                                <span>PDF, JPG, PNG — Max 10MB</span>

                                <input
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    disabled={busy || document.uploaded}
                                    onChange={event =>
                                        selectFile(document.key, event)
                                    }
                                />
                            </label>

                            <div className="account-grid">
                                {[
                                    ["document_number", "رقم الوثيقة", "Document number", "text"],
                                    ["issuing_authority", "الجهة المصدرة", "Issuing authority", "text"],
                                    ["issued_at", "تاريخ الإصدار", "Issue date", "date"],
                                    ["expires_at", "تاريخ الانتهاء", "Expiry date", "date"]
                                ].map(([field, arabic, english, type]) => (
                                    <label
                                        className="account-field"
                                        key={field}
                                    >
                                        <span>{t(arabic, english)}</span>

                                        <input
                                            type={type}
                                            maxLength={type === "text" ? 255 : undefined}
                                            disabled={busy || document.uploaded}
                                            value={document[field]}
                                            onChange={event =>
                                                updateDocument(
                                                    document.key,
                                                    field,
                                                    event.target.value
                                                )
                                            }
                                        />
                                    </label>
                                ))}
                            </div>
                        </section>
                    ))}

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={busy || documents.length >= 10}
                        onClick={addDocument}
                    >
                        <Plus size={18} />
                        {t("إضافة وثيقة", "Add document")}
                    </button>
                </>
            )}

            <label className="account-field">
                <span>
                    {t("ملاحظات إضافية (اختياري)", "Additional notes (optional)")}
                </span>

                <textarea
                    rows={3}
                    maxLength={5000}
                    disabled={busy || Boolean(draft)}
                    value={notes}
                    onChange={event => setNotes(event.target.value)}
                />
            </label>

            <div className="account-notice">
                <ShieldCheck size={20} />

                <p>
                    {t(
                        "تحفظ الوثائق بشكل خاص. بعد رفعها يجب اجتياز الفحص الأمني قبل إرسال الطلب للمراجعة.",
                        "Documents are stored privately and must pass security scanning before submission for review."
                    )}
                </p>
            </div>

            <div className="onboarding-actions">
                <button
                    type="submit"
                    className="account-primary"
                    disabled={
                        busy ||
                        !selected ||
                        !targetPublicId ||
                        !documents.length ||
                        types.isError
                    }
                >
                    <Send size={18} />

                    {busy
                        ? t("جاري تجهيز الطلب...", "Processing...")
                        : draft
                            ? t("استكمال رفع الوثائق", "Resume uploads")
                            : t("تقديم طلب التحقق", "Create application")}
                </button>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={busy}
                    onClick={() =>
                        draft ? onCreated?.(draft) : onCancel?.()
                    }
                >
                    {draft
                        ? t("متابعة الطلب", "View application")
                        : t("إلغاء", "Cancel")}
                </button>
            </div>
        </form>
    );
}