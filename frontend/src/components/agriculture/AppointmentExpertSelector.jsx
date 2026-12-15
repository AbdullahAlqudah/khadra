import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Search, UserRoundCheck } from "lucide-react";

import { useAuthStore } from "../../stores/authStore";

import {
    appointmentExpertService as api,
} from "../../services/appointmentExpertService";

export default function AppointmentExpertSelector({
    requestId,
    mode,
    value,
    onChange,
    t,
}) {
    const user = useAuthStore(state => state.user);

    const userId = user?.id || user?.public_id;

    const [search, setSearch] = useState("");
    const [page, setPage] = useState(1);

    const query = useQuery({
        queryKey: [
            "appointment-experts",
            userId,
            requestId,
            mode,
            search,
            page,
        ],

        queryFn: () => api.list(
            requestId,
            mode,
            search,
            page
        ),

        enabled: Boolean(userId && requestId && mode),
        retry: false,
        gcTime: 0,
        staleTime: 0,
    });

    const records = query.data?.data ?? [];

    return (
        <div className="account-stack rounded-xl border p-4 md:col-span-2">
            <div className="flex items-center gap-2">
                <UserRoundCheck size={20} />

                <strong>
                    {t(
                        "Eligible experts",
                        "الخبراء المؤهلون"
                    )}
                </strong>
            </div>

            <label className="account-field">
                <span className="flex items-center gap-2">
                    <Search size={16} />
                    {t("Search by name", "البحث بالاسم")}
                </span>

                <input
                    type="search"
                    value={search}
                    maxLength={100}
                    onChange={event => {
                        setSearch(event.target.value);
                        setPage(1);
                        onChange("");
                    }}
                />
            </label>

            {query.isPending && (
                <p role="status">
                    {t(
                        "Loading experts...",
                        "جاري تحميل الخبراء..."
                    )}
                </p>
            )}

            {query.isError && (
                <div role="alert">
                    <p className="text-red-700">
                        {t(
                            "Unable to load eligible experts.",
                            "تعذر تحميل الخبراء المؤهلين."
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
                <p>
                    {t(
                        "No eligible experts found for this consultation mode.",
                        "لا يوجد خبراء مؤهلون لهذا النوع من الاستشارات."
                    )}
                </p>
            )}

            <label className="account-field">
                <span>
                    {t("Choose an expert", "اختر الخبير")}
                </span>

                <select
                    required
                    value={value}
                    disabled={
                        query.isFetching ||
                        query.isError ||
                        records.length === 0
                    }
                    onChange={event =>
                        onChange(event.target.value)
                    }
                >
                    <option value="">
                        {t("Select expert", "اختر خبيرا")}
                    </option>

                    {records.map(expert => (
                        <option
                            key={expert.public_id}
                            value={expert.public_id}
                        >
                            {expert.name}
                        </option>
                    ))}
                </select>
            </label>

            {query.data?.last_page > 1 && (
                <div className="flex items-center justify-between gap-2">
                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page <= 1 || query.isFetching}
                        onClick={() => {
                            onChange("");
                            setPage(previous => previous - 1);
                        }}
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
                        onClick={() => {
                            onChange("");
                            setPage(previous => previous + 1);
                        }}
                    >
                        {t("Next", "التالي")}
                    </button>
                </div>
            )}

            <p className="text-xs opacity-70">
                {t(
                    "Eligibility is checked again when the appointment is submitted. Schedule conflicts may still prevent booking.",
                    "يتم التحقق من الأهلية مجددا عند الحجز، وقد يمنع تعارض المواعيد إتمام العملية."
                )}
            </p>
        </div>
    );
}