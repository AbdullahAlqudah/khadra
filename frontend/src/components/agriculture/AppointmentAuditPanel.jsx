import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { History } from "lucide-react";

import { useAuthStore } from "../../stores/authStore";

import {
    appointmentAuditService as api,
} from "../../services/appointmentAuditService";

import {
    appointmentNotificationLabel,
} from "../../utils/appointmentNotifications";

export default function AppointmentAuditPanel({
    appointmentId,
}) {
    const user = useAuthStore(state => state.user);

    const [expanded, setExpanded] = useState(false);

    const [page, setPage] = useState(1);

    const { i18n } = useTranslation();

    const ar = i18n.language?.startsWith("ar");

    const t = (en, arabic) => ar ? arabic : en;

    const userId = user?.id || user?.public_id;

    const query = useQuery({
        queryKey: [
            "appointment-audit",
            userId,
            appointmentId,
            page,
        ],

        queryFn: () => api.list(
            appointmentId,
            page
        ),

        enabled:
            Boolean(userId && appointmentId) &&
            expanded,

        gcTime: 0,
        retry: false,
        refetchInterval: expanded ? 30000 : false,
        refetchIntervalInBackground: false,
    });

    if (!userId || !appointmentId) {
        return null;
    }

    const records = query.data?.data ?? [];

    function formatDate(value) {
        if (!value) return "—";

        const normalized = value.includes("T")
            ? value
            : value.replace(" ", "T") + "Z";

        const date = new Date(normalized);

        if (!Number.isFinite(date.getTime())) {
            return "—";
        }

        return new Intl.DateTimeFormat(
            ar ? "ar-JO" : "en-GB",
            {
                dateStyle: "medium",
                timeStyle: "short",
                timeZone: "Asia/Amman",
            }
        ).format(date);
    }

    return (
        <section className="rounded-xl border p-3">
            <button
                type="button"
                aria-expanded={expanded}
                className="account-secondary flex items-center gap-2"
                onClick={() =>
                    setExpanded(previous => !previous)
                }
            >
                <History size={17} />

                {expanded
                    ? t("Hide audit history", "إخفاء سجل الأحداث")
                    : t("View audit history", "عرض سجل الأحداث")}
            </button>

            {expanded && (
                <div className="space-y-3 mt-4">
                    {query.isPending && (
                        <p role="status">
                            {t("Loading history...", "جاري تحميل السجل...")}
                        </p>
                    )}

                    {query.isError && (
                        <div role="alert" className="text-red-700">
                            <p>
                                {t(
                                    "Unable to load audit history.",
                                    "تعذر تحميل سجل الأحداث."
                                )}
                            </p>

                            <button
                                type="button"
                                className="account-secondary"
                                onClick={() => query.refetch()}
                            >
                                {t("Retry", "إعادة المحاولة")}
                            </button>
                        </div>
                    )}

                    {query.isSuccess && records.length === 0 && (
                        <p className="text-sm opacity-70">
                            {t(
                                "No recorded events.",
                                "لا توجد أحداث مسجلة."
                            )}
                        </p>
                    )}

                    {records.map(event => (
                        <article
                            key={event.id}
                            className="rounded-lg border p-3"
                        >
                            <p className="font-medium text-sm">
                                {appointmentNotificationLabel(
                                    event.event_type,
                                    ar ? "ar" : "en"
                                )}
                            </p>

                            {event.previous_status !== event.current_status && (
                                <p className="text-xs opacity-70">
                                    {event.previous_status ?? "—"}
                                    {" → "}
                                    {event.current_status ?? "—"}
                                </p>
                            )}

                            <p className="text-xs opacity-70">
                                {formatDate(event.occurred_at)}
                            </p>
                        </article>
                    ))}

                    {query.data?.last_page > 1 && (
                        <div className="flex justify-between items-center gap-2">
                            <button
                                type="button"
                                className="account-secondary"
                                disabled={
                                    page <= 1 ||
                                    query.isFetching
                                }
                                onClick={() =>
                                    setPage(previous => previous - 1)
                                }
                            >
                                {t("Previous", "السابق")}
                            </button>

                            <span>
                                {page} / {query.data.last_page}
                            </span>

                            <button
                                type="button"
                                className="account-secondary"
                                disabled={
                                    page >= query.data.last_page ||
                                    query.isFetching
                                }
                                onClick={() =>
                                    setPage(previous => previous + 1)
                                }
                            >
                                {t("Next", "التالي")}
                            </button>
                        </div>
                    )}
                </div>
            )}
        </section>
    );
}