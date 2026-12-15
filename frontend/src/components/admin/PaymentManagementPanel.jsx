import { useState } from "react";
import {
    useMutation,
    useQuery,
    useQueryClient,
} from "@tanstack/react-query";
import { useTranslation } from "react-i18next";

import paymentManagementService from "../../services/paymentManagementService";

import {
    transferStatuses,
    paymentStatusLabel,
    reviewActions,
    validPaymentId,
    displayMinorAmount,
} from "../../utils/paymentManagement";

import "./PaymentManagementPanel.css";
import TransferReviewHistory from "./TransferReviewHistory";
import TransferIntegrityPanel from "./TransferIntegrityPanel";

function TransferReviewForm({
    record,
    language,
    onClose,
    onSubmit,
    pending,
    error,
}) {
    const ar = language === "ar";

    const actions = reviewActions(record.status);

    const [action, setAction] = useState(actions[0] ?? "");
    const [notes, setNotes] = useState("");

    const [statement, setStatement] = useState({
        statement_reference: "",
        reference: "",
        receiving_account_id: "",
        provider: record.provider,
        amount_minor: "",
        currency: record.currency,
    });

    const fields = [
        ["statement_reference", "Bank transaction ID", "رقم حركة البنك"],
        ["reference", "Transfer reference", "مرجع التحويل"],
        ["receiving_account_id", "Receiving account ID", "معرف الحساب المستلم"],
        ["amount_minor", "Amount in minor units", "المبلغ بالوحدة الصغرى"],
        ["currency", "Currency", "العملة"],
    ];

    function submit(event) {
        event.preventDefault();

        const payload = { action, notes };

        if (action === "statement_matched") {
            Object.assign(payload, statement, {
                direction: "credit",
                statement_status: "booked",
            });
        }

        onSubmit(payload);
    }

    return (
        <form className="kpm-form" onSubmit={submit}>
            <h4>
                {ar ? "مراجعة التحويل" : "Review transfer"}
            </h4>

            <p className="kpm-muted">
                {record.public_id}
            </p>

            <label>
                {ar ? "الإجراء" : "Action"}

                <select
                    value={action}
                    onChange={(event) => setAction(event.target.value)}
                    required
                >
                    {actions.map((item) => (
                        <option key={item} value={item}>
                            {paymentStatusLabel(item, language)}
                        </option>
                    ))}
                </select>
            </label>

            {action === "statement_matched" && (
                <>
                    <div className="kpm-notice">
                        {ar
                            ? "أدخل المعلومات من كشف الحساب الرسمي بعد التحقق من الحركة الدائنة، وليس من صورة العميل."
                            : "Enter independently verified booked credit details from the official account statement, not a customer screenshot."}
                    </div>

                    {fields.map(([key, en, arabic]) => (
                        <label key={key}>
                            {ar ? arabic : en}

                            <input
                                value={statement[key]}
                                onChange={(event) => {
                                    setStatement((previous) => ({
                                        ...previous,
                                        [key]: event.target.value,
                                    }));
                                }}
                                maxLength={
                                    key === "statement_reference"
                                        ? 191
                                        : key === "currency"
                                            ? 3
                                            : 100
                                }
                                required
                            />
                        </label>
                    ))}
                </>
            )}

            <label>
                {ar ? "ملاحظات المراجعة" : "Review notes"}

                <textarea
                    value={notes}
                    onChange={(event) => setNotes(event.target.value)}
                    maxLength={1000}
                    required
                    rows={3}
                />
            </label>

            {error && (
                <p role="alert" className="kpm-error">
                    {ar
                        ? "تعذرت المراجعة. تحقق من البيانات والصلاحيات."
                        : "Review failed. Check the submitted data and permissions."}
                </p>
            )}

            <div className="kpm-actions">
                <button
                    type="submit"
                    disabled={pending || !action}
                >
                    {pending
                        ? (ar ? "جاري الحفظ..." : "Saving...")
                        : (ar ? "حفظ المراجعة" : "Save review")}
                </button>

                <button
                    type="button"
                    onClick={onClose}
                    disabled={pending}
                >
                    {ar ? "إلغاء" : "Cancel"}
                </button>
            </div>
        </form>
    );
}

export default function PaymentManagementPanel({ userId }) {
    const { i18n } = useTranslation();
    const language = i18n.language?.startsWith("ar") ? "ar" : "en";
    const ar = language === "ar";

    const queryClient = useQueryClient();

    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const [inspectionId, setInspectionId] = useState(null);

    const overview = useQuery({
        queryKey: ["payment-management", userId, "overview"],
        queryFn: paymentManagementService.overview,
        enabled: Boolean(userId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
    });

    const external = useQuery({
        queryKey: ["payment-management", userId, "external"],
        queryFn: paymentManagementService.externalPayments,
        enabled: Boolean(userId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
    });

    const transfers = useQuery({
        queryKey: ["payment-management", userId, "transfers", status, page],
        queryFn: () => paymentManagementService.transfers({
            page,
            ...(status ? { status } : {}),
        }),
        enabled: Boolean(userId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
    });

    const inspection = useQuery({
        queryKey: [
            "payment-management",
            userId,
            "reconciliation",
            inspectionId,
        ],
        queryFn: () => paymentManagementService.reconcile(inspectionId),
        enabled: Boolean(userId) && validPaymentId(inspectionId),
        retry: false,
        refetchOnWindowFocus: false,
        gcTime: 300000,
        staleTime: 60000,
    });

    const review = useMutation({
        mutationFn: ({ publicId, payload }) =>
            paymentManagementService.review(publicId, payload),

        onSuccess: async () => {
            setSelected(null);

            await queryClient.invalidateQueries({
                queryKey: ["payment-management", userId],
            });
        },
    });

    if (!userId) {
        return null;
    }

    const cards = [
        [
            ar ? "تحويلات تنتظر المراجعة" : "Awaiting review",
            overview.data?.awaiting_review,
        ],
        [
            ar ? "تحويلات تنتظر التسوية" : "Awaiting reconciliation",
            overview.data?.awaiting_reconciliation,
        ],
        [
            ar ? "تحويلات طلبات منتهية" : "Expired order transfers",
            overview.data?.expired_order_transfers,
        ],
        [
            ar ? "أحداث Stripe غير المتحققة" : "Unverified Stripe events",
            external.data?.awaiting_provider_verification,
        ],
        [
            ar ? "أحداث تنتظر مطابقة الطلب" : "Awaiting order matching",
            external.data?.awaiting_order_reconciliation,
        ],
        [
            ar ? "أحداث متأخرة" : "Stale payment events",
            external.data?.stale_events,
        ],
    ];

    const records = transfers.data?.data ?? [];

    return (
        <section
            className="kpm-panel"
            dir={ar ? "rtl" : "ltr"}
        >
            <header className="kpm-header">
                <div>
                    <h2>
                        {ar
                            ? "إدارة المدفوعات والتسويات"
                            : "Payment & Reconciliation Management"}
                    </h2>

                    <p className="kpm-muted">
                        Stripe · CliQ · Orange Money · Bank Transfer
                    </p>
                </div>

                <button
                    type="button"
                    onClick={() => {
                        queryClient.invalidateQueries({
                            queryKey: ["payment-management", userId],
                        });
                    }}
                >
                    {ar ? "تحديث البيانات" : "Refresh"}
                </button>
            </header>

            <div className="kpm-notice">
                {ar
                    ? "المطابقة الإدارية لا تعني تسجيل الإيراد أو اعتماد الطلب كمدفوع. التحصيل النهائي غير مفعل."
                    : "Administrative matching does not post revenue or mark an order as paid. Final capture is disabled."}
            </div>

            <div className="kpm-grid">
                {cards.map(([label, value]) => (
                    <article className="kpm-metric" key={label}>
                        <span>{label}</span>
                        <strong>{value ?? "—"}</strong>
                    </article>
                ))}
            </div>

            {(overview.isError || external.isError) && (
                <p role="alert" className="kpm-error">
                    {ar
                        ? "تعذر تحميل بعض المؤشرات المالية."
                        : "Some financial metrics could not be loaded."}
                </p>
            )}

            <div className="kpm-header">
                <h3>
                    {ar ? "طلبات التحويل" : "Transfer requests"}
                </h3>

                <select
                    aria-label={ar ? "حالة التحويل" : "Transfer status"}
                    value={status}
                    onChange={(event) => {
                        setStatus(event.target.value);
                        setPage(1);
                    }}
                >
                    <option value="">
                        {ar ? "جميع الحالات" : "All statuses"}
                    </option>

                    {transferStatuses.map((item) => (
                        <option key={item} value={item}>
                            {paymentStatusLabel(item, language)}
                        </option>
                    ))}
                </select>
            </div>

            {transfers.isPending ? (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            ) : transfers.isError ? (
                <p role="alert" className="kpm-error">
                    {ar
                        ? "تعذر تحميل التحويلات."
                        : "Unable to load transfers."}
                </p>
            ) : records.length === 0 ? (
                <p className="kpm-muted">
                    {ar
                        ? "لا توجد تحويلات في هذه الحالة."
                        : "No transfers match this filter."}
                </p>
            ) : (
                <div className="kpm-table-wrap">
                    <table className="kpm-table">
                        <thead>
                            <tr>
                                <th>{ar ? "المزود" : "Provider"}</th>
                                <th>{ar ? "المرجع" : "Reference"}</th>
                                <th>{ar ? "المبلغ" : "Amount"}</th>
                                <th>{ar ? "الحالة" : "Status"}</th>
                                <th>{ar ? "الإجراءات" : "Actions"}</th>
                            </tr>
                        </thead>

                        <tbody>
                            {records.map((record) => (
                                <tr key={record.public_id}>
                                    <td>{record.provider}</td>
                                    <td>{record.reference ?? "—"}</td>
                                    <td>
                                        {displayMinorAmount(
                                            record.amount_minor,
                                            record.currency
                                        )}
                                    </td>
                                    <td>
                                        {paymentStatusLabel(
                                            record.status,
                                            language
                                        )}
                                    </td>
                                    <td>
                                        <div className="kpm-actions">
                                            {reviewActions(record.status).length > 0 && (
                                                <button
                                                    type="button"
                                                    disabled={review.isPending}
                                                    onClick={() => {
                                                        review.reset();
                                                        setSelected(record);
                                                    }}
                                                >
                                                    {ar ? "مراجعة" : "Review"}
                                                </button>
                                            )}

                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setInspectionId(record.public_id);
                                                }}
                                            >
                                                {ar ? "فحص التسوية" : "Inspect"}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <div className="kpm-actions">
                <button
                    type="button"
                    disabled={page <= 1}
                    onClick={() => setPage((value) => value - 1)}
                >
                    {ar ? "السابق" : "Previous"}
                </button>

                <span>
                    {page} / {transfers.data?.meta?.last_page ?? 1}
                </span>

                <button
                    type="button"
                    disabled={
                        page >= (transfers.data?.meta?.last_page ?? 1)
                    }
                    onClick={() => setPage((value) => value + 1)}
                >
                    {ar ? "التالي" : "Next"}
                </button>
            </div>

            {selected && (
                <TransferReviewForm
                    key={selected.public_id}
                    record={selected}
                    language={language}
                    pending={review.isPending}
                    error={review.isError}
                    onClose={() => setSelected(null)}
                    onSubmit={(payload) => {
                        review.mutate({
                            publicId: selected.public_id,
                            payload,
                        });
                    }}
                />
            )}

            <TransferIntegrityPanel
                userId={userId}
                language={language}
            />

            {inspectionId && (
                <article className="kpm-form">
                    <div className="kpm-header">
                        <h3>
                            {ar
                                ? "نتيجة فحص التسوية"
                                : "Reconciliation inspection"}
                        </h3>

                        <button
                            type="button"
                            onClick={() => setInspectionId(null)}
                        >
                            {ar ? "إغلاق" : "Close"}
                        </button>
                    </div>

                    {inspection.isPending && (
                        <p>{ar ? "جاري الفحص..." : "Inspecting..."}</p>
                    )}

                    {inspection.isError && (
                        <p role="alert" className="kpm-error">
                            {ar
                                ? "تعذر فحص التسوية."
                                : "Reconciliation inspection failed."}
                        </p>
                    )}

                    <TransferReviewHistory
                        key={inspectionId}
                        userId={userId}
                        publicId={inspectionId}
                        language={language}
                    />

                    {inspection.data && (
                        <>
                            <p>
                                {ar ? "الطلب: " : "Order: "}
                                {inspection.data.order_public_id}
                            </p>

                            <strong>
                                {inspection.data.eligible_for_reconciliation
                                    ? (ar
                                        ? "مؤهل مبدئيا للتسوية"
                                        : "Eligible for reconciliation")
                                    : (ar
                                        ? "غير مؤهل للتسوية"
                                        : "Not eligible for reconciliation")}
                            </strong>

                            <ul>
                                {(inspection.data.violations ?? []).map((item) => (
                                    <li key={item}>{item}</li>
                                ))}
                            </ul>
                        </>
                    )}
                </article>
            )}
        </section>
    );
}