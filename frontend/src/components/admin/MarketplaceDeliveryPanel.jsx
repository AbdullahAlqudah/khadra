import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import api from "../../services/api";
import { useAuthStore } from "../../stores/authStore";

const metrics = [
    ["paid_without_destination", "Paid orders missing destination", "طلبات مدفوعة دون عنوان"],
    ["seller_dispatch_pending", "Seller consignments awaiting dispatch", "شحنات البائعين بانتظار الإرسال"],
    ["awaiting_customer_receipt", "Awaiting customer receipt", "بانتظار تأكيد المستلم"],
    ["open_returns", "Open return requests", "طلبات الإرجاع المفتوحة"],
    ["fleet_scheduled", "Scheduled fleet deliveries", "عمليات النقل المجدولة"],
    ["fleet_in_transit", "Fleet deliveries in transit", "عمليات النقل قيد التوصيل"],
    ["fleet_past_scheduled_time", "Scheduled time passed", "عمليات نقل تجاوزت موعد الانطلاق"],
];

export default function MarketplaceDeliveryPanel() {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");
    const t = (en, arabic) => ar ? arabic : en;
    const userId = useAuthStore(state => state.user?.id);
    const query = useQuery({
        queryKey: ["marketplace-delivery-monitor", userId],
        queryFn: async () => (await api.get("/admin/operations/marketplace-delivery-monitor")).data.data,
        enabled: Boolean(userId),
        retry: false,
        gcTime: 0,
    });

    return <section className="account-panel account-stack">
        <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-xl font-bold">{t("Delivery and returns monitor", "متابعة التوصيل والإرجاع")}</h2>
            <button type="button" className="account-secondary" onClick={() => query.refetch()} disabled={query.isFetching || !userId}>
                {t("Refresh", "تحديث")}
            </button>
        </div>
        {query.isPending && <p role="status">{t("Loading…", "جارٍ التحميل…")}</p>}
        {query.isError && <p role="alert">{t("Unable to load operational figures.", "تعذر تحميل المؤشرات التشغيلية.")}</p>}
        {query.isSuccess && <>
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {metrics.map(([key, en, arabic]) => <div className="rounded-xl border border-slate-200 p-4" key={key}>
                    <dt className="text-sm">{t(en, arabic)}</dt>
                    <dd className="mt-2 text-2xl font-semibold">{query.data[key]}</dd>
                </div>)}
            </dl>
            <p>{t("Oldest unconfirmed dispatch", "أقدم شحنة غير مؤكدة")}: <bdi>{query.data.oldest_unconfirmed_dispatch || "—"}</bdi></p>
            <p>{t("Oldest open return", "أقدم طلب إرجاع مفتوح")}: <bdi>{query.data.oldest_open_return || "—"}</bdi></p>
            <p className="text-sm">{t("Fleet delivery and customer receipt are separate milestones. This monitor does not record a receipt or a refund.", "التوصيل عبر الأسطول وتأكيد الاستلام من العميل مرحلتان مختلفتان. هذه الشاشة لا تسجل استلاماً أو استرداداً.")}</p>
        </>}
    </section>;
}
