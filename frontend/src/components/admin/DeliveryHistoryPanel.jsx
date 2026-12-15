import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { useAuthStore } from "../../stores/authStore";
import operationsWorkflowService from "../../services/operationsWorkflowService";

const labels = {
    scheduled: ["Scheduled", "مجدول"],
    in_transit: ["In transit", "قيد النقل"],
    delivered: ["Delivered", "تم التسليم"],
    cancelled: ["Cancelled", "ملغى"],
};

export default function DeliveryHistoryPanel() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const t = (en, arabic) => ar ? arabic : en;

    const userId = useAuthStore(state => state.user?.id);

    const [input, setInput] = useState("");
    const [delivery, setDelivery] = useState("");
    const [page, setPage] = useState(1);

    const valid = /^[0-9A-HJKMNP-TV-Z]{26}$/.test(input);

    const history = useQuery({
        queryKey: ["delivery-history", userId, delivery, page],
        queryFn: () => operationsWorkflowService.deliveryHistory(
            delivery,
            page
        ),
        enabled: Boolean(userId && delivery),
        retry: false,
        gcTime: 0,
    });

    function submit(event) {
        event.preventDefault();

        if (!valid) {
            return;
        }

        if (delivery === input && page === 1) {
            history.refetch();
            return;
        }

        setDelivery(input);
        setPage(1);
    }

    return (
        <section className="account-panel account-stack">
            <h2 className="text-xl font-bold">
                {t("Delivery tracking history", "سجل تتبع عمليات التوصيل")}
            </h2>

            <form
                className="flex flex-wrap gap-3"
                onSubmit={submit}
            >
                <label className="account-field flex-1">
                    {t("Delivery reference", "معرف عملية التوصيل")}

                    <input
                        dir="ltr"
                        value={input}
                        maxLength={26}
                        required
                        onChange={event => setInput(
                            event.target.value.trim().toUpperCase()
                        )}
                    />
                </label>

                <button
                    type="submit"
                    className="account-primary"
                    disabled={!valid || history.isFetching}
                >
                    {t("View history", "عرض السجل")}
                </button>
            </form>

            {history.isFetching && (
                <p role="status">{t("Loading...", "جاري التحميل...")}</p>
            )}

            {history.isError && (
                <p role="alert">
                    {t(
                        "Delivery not found or access denied.",
                        "عملية التوصيل غير موجودة أو الوصول غير مسموح."
                    )}
                </p>
            )}

            {history.isSuccess && (
                <>
                    <div className="space-y-3">
                        {(history.data?.data ?? []).map(event => (
                            <article
                                key={event.id}
                                className="rounded-xl border p-4"
                            >
                                <strong>
                                    {labels[event.status]?.[ar ? 1 : 0]
                                        ?? event.status}
                                </strong>

                                <p className="text-sm opacity-70">
                                    <bdi>{event.occurred_at}</bdi>
                                </p>

                                {event.notes && <p>{event.notes}</p>}
                            </article>
                        ))}
                    </div>

                    {history.data?.data?.length === 0 && (
                        <p>{t("No events.", "لا توجد أحداث.")}</p>
                    )}

                    <div className="flex justify-between">
                        <button
                            type="button"
                            className="account-secondary"
                            disabled={page <= 1 || history.isFetching}
                            onClick={() => setPage(p => p - 1)}
                        >
                            {t("Previous", "السابق")}
                        </button>

                        <span>
                            {page} / {history.data?.meta?.last_page ?? 1}
                        </span>

                        <button
                            type="button"
                            className="account-secondary"
                            disabled={
                                history.isFetching ||
                                page >= (history.data?.meta?.last_page ?? 1)
                            }
                            onClick={() => setPage(p => p + 1)}
                        >
                            {t("Next", "التالي")}
                        </button>
                    </div>
                </>
            )}
        </section>
    );
}