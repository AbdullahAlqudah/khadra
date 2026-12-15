import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import paymentManagementService from "../../services/paymentManagementService";
import { paymentStatusLabel } from "../../utils/paymentManagement";

export default function TransferReviewHistory({
    userId,
    publicId,
    language,
}) {
    const ar = language === "ar";
    const [page, setPage] = useState(1);

    const history = useQuery({
        queryKey: [
            "payment-management",
            userId,
            "history",
            publicId,
            page,
        ],
        queryFn: () =>
            paymentManagementService.history(publicId, page),
        enabled: Boolean(userId && publicId),
        retry: false,
        gcTime: 0,
    });

    const records = history.data?.data ?? [];
    const lastPage = history.data?.meta?.last_page ?? 1;

    return (
        <section className="kpm-form">
            <h4>
                {ar ? "سجل المراجعات المالية" : "Financial review history"}
            </h4>

            {history.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {history.isError && (
                <p role="alert" className="kpm-error">
                    {ar
                        ? "تعذر تحميل سجل المراجعات."
                        : "Unable to load review history."}
                </p>
            )}

            {history.isSuccess && records.length === 0 && (
                <p className="kpm-muted">
                    {ar ? "لا توجد مراجعات مسجلة." : "No recorded reviews."}
                </p>
            )}

            {records.map((record) => (
                <article
                    className="kpm-metric"
                    key={record.id}
                >
                    <strong style={{ fontSize: "1rem" }}>
                        {paymentStatusLabel(
                            record.previous_status,
                            language
                        )}
                        {" → "}
                        {paymentStatusLabel(
                            record.next_status,
                            language
                        )}
                    </strong>

                    <span>
                        {ar ? "معرف المراجع: " : "Reviewer ID: "}
                        {record.actor_id}
                    </span>

                    <p>{record.notes}</p>

                    <time>{record.created_at}</time>
                </article>
            ))}

            {history.data?.historical_reviews_may_be_incomplete && (
                <p className="kpm-muted">
                    {ar
                        ? "قد لا يتضمن السجل المراجعات السابقة لإنشاء نظام التدقيق."
                        : "Reviews made before audit logging may be missing."}
                </p>
            )}

            <div className="kpm-actions">
                <button
                    type="button"
                    disabled={page <= 1 || history.isFetching}
                    onClick={() => setPage((value) => value - 1)}
                >
                    {ar ? "السابق" : "Previous"}
                </button>

                <span>{page} / {lastPage}</span>

                <button
                    type="button"
                    disabled={page >= lastPage || history.isFetching}
                    onClick={() => setPage((value) => value + 1)}
                >
                    {ar ? "التالي" : "Next"}
                </button>
            </div>
        </section>
    );
}