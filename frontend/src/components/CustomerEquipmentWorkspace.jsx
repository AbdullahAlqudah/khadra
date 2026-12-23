import { useState } from "react";
import {
    useQuery,
    useMutation,
    useQueryClient,
} from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import api from "../services/api";
import operationsWorkflowService from "../services/operationsWorkflowService";
import EquipmentAvailabilityPanel from "./EquipmentAvailabilityPanel";
import { canCancelRental } from "../utils/operationsWorkflow";
import { formatWalletMoney } from "../utils/walletMoney";

const statuses = {
    requested: ["Requested", "قيد الطلب"],
    confirmed: ["Confirmed", "مؤكد"],
    active: ["Active", "نشط"],
    returned: ["Returned", "تم الإرجاع"],
    cancelled: ["Cancelled", "ملغى"],
};

export default function CustomerEquipmentWorkspace({
    userId,
    selectedEquipment,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const t = (en, arabic) => ar ? arabic : en;

    const client = useQueryClient();
    const [page, setPage] = useState(1);
    const [confirmId, setConfirmId] = useState(null);

    const rentals = useQuery({
        queryKey: ["my-operations", "equipment-workspace", userId, page],
        queryFn: async () => {
            const response = await api.get(
                "/my-operations/rentals",
                { params: { page } }
            );

            return response.data.data;
        },
        enabled: Boolean(userId),
        retry: false,
        gcTime: 0,
    });

    const cancel = useMutation({
        mutationFn: operationsWorkflowService.cancelRental,
        onSuccess: async () => {
            setConfirmId(null);

            await client.invalidateQueries({
                queryKey: ["my-operations"],
            });

            await client.invalidateQueries({
                queryKey: ["operations-catalog", "equipment"],
            });
        },
    });

    if (!userId) {
        return null;
    }

    const rows = rentals.data?.data ?? [];

    return (
        <section className="account-panel account-stack">
            {selectedEquipment && (
                <EquipmentAvailabilityPanel
                    key={selectedEquipment}
                    equipmentPublicId={selectedEquipment}
                />
            )}

            <header className="flex flex-wrap justify-between gap-3">
                <div>
                    <h2 className="text-xl font-bold">
                        {t("My equipment rentals", "حجوزات المعدات الخاصة بي")}
                    </h2>

                    <p className="text-sm opacity-70">
                        {t(
                            "Manage rental requests and track equipment returns.",
                            "إدارة طلبات التأجير ومتابعة إرجاع المعدات."
                        )}
                    </p>
                </div>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={rentals.isFetching}
                    onClick={() => rentals.refetch()}
                >
                    {t("Refresh", "تحديث")}
                </button>
            </header>

            {rentals.isPending && (
                <p role="status">{t("Loading...", "جاري التحميل...")}</p>
            )}

            {rentals.isError && (
                <p role="alert">
                    {t("Unable to load rentals.", "تعذر تحميل الحجوزات.")}
                </p>
            )}

            {rentals.isSuccess && rows.length === 0 && (
                <p>{t("No rentals yet.", "لا توجد حجوزات حتى الآن.")}</p>
            )}

            {cancel.isError && (
                <p role="alert">
                    {t(
                        "Cancellation failed. Refresh and try again.",
                        "تعذر الإلغاء. حدث البيانات وحاول مرة أخرى."
                    )}
                </p>
            )}

            {cancel.isSuccess && (
                <p role="status">
                    {t("Rental cancelled.", "تم إلغاء الحجز.")}
                </p>
            )}

            <div className="grid gap-4 md:grid-cols-2">
                {rows.map((record) => (
                    <article
                        key={record.public_id}
                        className="rounded-xl border p-4 space-y-3"
                    >
                        {(ar ? record.name_ar : record.name_en) && <h3 className="font-semibold">{ar ? record.name_ar : record.name_en}</h3>}
                        <div className="flex flex-wrap justify-between gap-2">
                            <strong>
                                {statuses[record.status]?.[ar ? 1 : 0]
                                    ?? record.status}
                            </strong>

                            <bdi>
                                {formatWalletMoney(
                                    record.total_minor,
                                    record.currency_decimals,
                                    record.currency
                                )}
                            </bdi>
                        </div>

                        <p className="text-xs break-all opacity-70">
                            {record.public_id}
                        </p>

                        <p>
                            {t("Start", "البداية")}:{" "}
                            <bdi>{record.starts_on}</bdi>
                        </p>

                        <p>
                            {t("End", "النهاية")}:{" "}
                            <bdi>{record.ends_on}</bdi>
                        </p>

                        <p>
                            {t("Rental days", "مدة التأجير")}:{" "}
                            {record.rental_days}
                        </p>

                        {record.returned_at && <p>{t("Returned at", "وقت الإرجاع")}: <bdi>{record.returned_at}</bdi></p>}
                        {canCancelRental(record) && (
                            confirmId === record.public_id ? (
                                <div className="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        className="account-primary"
                                        disabled={cancel.isPending}
                                        onClick={() => cancel.mutate(
                                            record.public_id
                                        )}
                                    >
                                        {t("Confirm cancellation", "تأكيد الإلغاء")}
                                    </button>

                                    <button
                                        type="button"
                                        className="account-secondary"
                                        disabled={cancel.isPending}
                                        onClick={() => setConfirmId(null)}
                                    >
                                        {t("Keep rental", "الاحتفاظ بالحجز")}
                                    </button>
                                </div>
                            ) : (
                                <button
                                    type="button"
                                    className="account-secondary"
                                    disabled={cancel.isPending}
                                    onClick={() => {
                                        cancel.reset();
                                        setConfirmId(record.public_id);
                                    }}
                                >
                                    {t("Cancel rental", "إلغاء الحجز")}
                                </button>
                            )
                        )}
                    </article>
                ))}
            </div>

            <div className="flex justify-between items-center">
                <button
                    type="button"
                    className="account-secondary"
                    disabled={page <= 1 || rentals.isFetching}
                    onClick={() => setPage(p => p - 1)}
                >
                    {t("Previous", "السابق")}
                </button>

                <span>{page} / {rentals.data?.last_page ?? 1}</span>

                <button
                    type="button"
                    className="account-secondary"
                    disabled={
                        rentals.isFetching ||
                        page >= (rentals.data?.last_page ?? 1)
                    }
                    onClick={() => setPage(p => p + 1)}
                >
                    {t("Next", "التالي")}
                </button>
            </div>
        </section>
    );
}