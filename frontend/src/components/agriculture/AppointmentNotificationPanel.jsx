import { useState } from "react";
import {
    useQuery,
    useMutation,
    useQueryClient,
} from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { Bell } from "lucide-react";

import { useAuthStore } from "../../stores/authStore";

import {
    appointmentNotificationService as api,
} from "../../services/appointmentNotificationService";

import {
    appointmentNotificationLabel,
    isUnreadNotification,
} from "../../utils/appointmentNotifications";

export default function AppointmentNotificationPanel() {
    const user = useAuthStore(state => state.user);

    if (!user) return null;

    const userId = user.id || user.public_id;

    return (
        <NotificationInbox
            key={userId}
            userId={userId}
        />
    );
}

function NotificationInbox({ userId }) {
    const { i18n } = useTranslation();

    const ar = i18n.language?.startsWith("ar");

    const t = (en, arabic) => ar ? arabic : en;

    const [page, setPage] = useState(1);
    const [unreadOnly, setUnreadOnly] = useState(false);

    const client = useQueryClient();

    const query = useQuery({
        queryKey: [
            "appointment-notifications",
            userId,
            page,
            unreadOnly,
        ],

        queryFn: () => api.list(page, unreadOnly),

        enabled: Boolean(userId),
        gcTime: 0,
        retry: false,
        refetchInterval: 30000,
        refetchIntervalInBackground: false,
    });

    const mutation = useMutation({
        mutationFn: id =>
            id === "all"
                ? api.markAllRead()
                : api.markRead(id),

        onSuccess: async () => {
            await client.invalidateQueries({
                queryKey: [
                    "appointment-notifications",
                    userId,
                ],
            });
        },
    });

    const pagination = query.data?.data;
    const records = pagination?.data ?? [];
    const unread = query.data?.unread_count ?? 0;

    return (
        <section
            dir={ar ? "rtl" : "ltr"}
            className="account-panel account-stack"
        >
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <Bell size={22} />

                    <h2 className="font-bold text-lg">
                        {t(
                            "Appointment notifications",
                            "إشعارات المواعيد"
                        )}
                    </h2>

                    {unread > 0 && (
                        <span className="rounded-full bg-green-100 px-3 py-1 text-green-800">
                            {unread}
                        </span>
                    )}
                </div>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={
                        mutation.isPending ||
                        unread === 0
                    }
                    onClick={() => mutation.mutate("all")}
                >
                    {t(
                        "Mark all as read",
                        "تحديد الكل كمقروء"
                    )}
                </button>
            </header>

            <label className="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={unreadOnly}
                    onChange={event => {
                        setUnreadOnly(event.target.checked);
                        setPage(1);
                    }}
                />

                {t("Unread only", "غير المقروءة فقط")}
            </label>

            {query.isPending && (
                <p role="status">
                    {t("Loading...", "جاري التحميل...")}
                </p>
            )}

            {query.isError && (
                <p role="alert" className="text-red-700">
                    {t(
                        "Unable to load notifications.",
                        "تعذر تحميل الإشعارات."
                    )}

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => query.refetch()}
                    >
                        {t("Retry", "إعادة المحاولة")}
                    </button>
                </p>
            )}

            {mutation.isError && (
                <p role="alert" className="text-red-700">
                    {t(
                        "Unable to update notification.",
                        "تعذر تحديث الإشعار."
                    )}
                </p>
            )}

            {query.isSuccess && records.length === 0 && (
                <p className="text-sm opacity-70">
                    {t(
                        "No notifications.",
                        "لا توجد إشعارات."
                    )}
                </p>
            )}

            {records.map(notification => {
                const isUnread =
                    isUnreadNotification(notification);

                return (
                    <article
                        key={notification.id}
                        className={`rounded-xl border p-4 ${
                            isUnread ? "bg-green-50" : ""
                        }`}
                    >
                        <p className="font-medium">
                            {appointmentNotificationLabel(
                                notification.notification_type,
                                ar ? "ar" : "en"
                            )}
                        </p>

                        <p className="text-xs opacity-70 mt-2">
                            {notification.created_at}
                            {" UTC"}
                        </p>

                        {isUnread && (
                            <button
                                type="button"
                                className="account-secondary mt-3"
                                disabled={mutation.isPending}
                                onClick={() =>
                                    mutation.mutate(notification.id)
                                }
                            >
                                {t(
                                    "Mark as read",
                                    "تحديد كمقروء"
                                )}
                            </button>
                        )}
                    </article>
                );
            })}

            {pagination?.last_page > 1 && (
                <div className="flex items-center justify-between gap-2">
                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page <= 1 || query.isFetching}
                        onClick={() =>
                            setPage(previous => previous - 1)
                        }
                    >
                        {t("Previous", "السابق")}
                    </button>

                    <span>
                        {page} / {pagination.last_page}
                    </span>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={
                            page >= pagination.last_page ||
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
        </section>
    );
}