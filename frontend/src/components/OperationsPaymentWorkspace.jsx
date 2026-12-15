import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { CreditCard, ShieldCheck, Wallet } from "lucide-react";
import { operationsService } from "../services/operationsService";
import api from "../services/api";
import { formatWalletMoney } from "../utils/walletMoney";
import "../styles/operations-payment.css";

const labels = {
    invalid_record: ["بيانات مالية غير صالحة", "Invalid financial record"],
    closed: ["العملية مغلقة", "Operation closed"],
    verification_required: ["تحتاج إلى تحقق مالي", "Financial verification required"],
    verified_payment_unavailable: [
        "بانتظار توفر وسيلة دفع معتمدة",
        "Awaiting a verified payment method",
    ],
    free_active: ["اشتراك أو خدمة مجانية مفعلة", "Active free service"],
    free_workflow: ["لا تتطلب دفعا", "No payment required"],
};

export default function OperationsPaymentWorkspace({
    userId,
    equipment = false,
    language = "en",
}) {
    const ar = language.startsWith("ar");
    const t = (arabic, english) => ar ? arabic : english;
    const [page, setPage] = useState(1);
    const [selected, setSelected] = useState(null);
    const resource = equipment ? "rentals" : "subscriptions";

    const records = useQuery({
        queryKey: ["my-operations", "payment-workspace", userId, resource, page],
        queryFn: () => operationsService.myRecords(resource, page),
        enabled: Boolean(userId),
        retry: false,
    });

    const readiness = useQuery({
        queryKey: ["subscription-payment-readiness", userId, selected],
        queryFn: async () => {
            const response = await api.get(
                `/my-operations/subscriptions/${selected}/payment-readiness`
            );

            return response.data.data;
        },
        enabled: Boolean(userId && selected && !equipment),
        retry: false,
    });

    if (!userId) return null;

    const rows = Array.isArray(records.data?.data)
        ? records.data.data
        : Array.isArray(records.data)
            ? records.data
            : [];

    return (
        <section className="kop-panel" dir={ar ? "rtl" : "ltr"}>
            <header className="kop-header">
                <CreditCard size={25} aria-hidden="true" />

                <div>
                    <h2>
                        {equipment
                            ? t("مدفوعات المعدات", "Equipment payments")
                            : t("مدفوعات الاشتراكات", "Subscription payments")}
                    </h2>

                    <p>
                        {t(
                            "تابع طلباتك والتزاماتك المالية.",
                            "Track your requests and financial obligations."
                        )}
                    </p>
                </div>
            </header>

            <div className="kop-notice">
                <ShieldCheck size={22} aria-hidden="true" />

                <p>
                    {t(
                        "لا يتم تفعيل الخدمات المدفوعة بناء على دفعات غير موثقة.",
                        "Paid services are not activated using unverified payments."
                    )}
                </p>
            </div>

            {records.isPending && (
                <p role="status">
                    {t("جار تحميل السجلات", "Loading records")}
                </p>
            )}

            {records.isError && (
                <div role="alert">
                    <p>{t("تعذر تحميل السجلات", "Unable to load records")}</p>

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => records.refetch()}
                    >
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </div>
            )}

            {records.isSuccess && rows.length === 0 && (
                <p className="kop-empty">
                    {t("لا توجد سجلات حاليا", "No records yet")}
                </p>
            )}

            {rows.map(record => {
                const amount = equipment
                    ? record.total_minor
                    : record.price_minor;

                const money = formatWalletMoney(
                    amount,
                    record.currency_decimals ?? record.decimal_places,
                    record.currency
                );

                return (
                    <article className="kop-record" key={record.public_id}>
                        <div>
                            <strong>
                                {ar
                                    ? record.name_ar ?? record.plan_name_ar
                                    : record.name_en ?? record.plan_name_en}
                            </strong>

                            <small dir="ltr">{record.public_id}</small>
                            <p>{record.status}</p>
                        </div>

                        <strong dir="ltr">{money}</strong>

                        {!equipment && (
                            <button
                                type="button"
                                className="account-secondary"
                                onClick={() => setSelected(record.public_id)}
                            >
                                {t("حالة الدفع", "Payment details")}
                            </button>
                        )}
                    </article>
                );
            })}

            {selected && !equipment && (
                <div className="kop-details">
                    <h3>{t("تفاصيل الدفع", "Payment details")}</h3>

                    {readiness.isPending && (
                        <p role="status">{t("جار التحميل", "Loading")}</p>
                    )}

                    {readiness.isError && (
                        <p role="alert">
                            {t("تعذر التحقق من حالة الدفع", "Unable to verify payment status")}
                        </p>
                    )}

                    {readiness.data && (
                        <>
                            <strong>
                                {(labels[readiness.data.state]
                                    ?? labels.verification_required)[ar ? 0 : 1]}
                            </strong>

                            <p dir="ltr">
                                {formatWalletMoney(
                                    readiness.data.price_minor,
                                    readiness.data.decimal_places,
                                    readiness.data.currency
                                )}
                            </p>
                        </>
                    )}

                    <button
                        type="button"
                        className="account-secondary"
                        onClick={() => setSelected(null)}
                    >
                        {t("إغلاق", "Close")}
                    </button>
                </div>
            )}

            {records.data?.last_page > 1 && (
                <div className="kop-pagination">
                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page <= 1}
                        onClick={() => setPage(value => value - 1)}
                    >
                        {t("السابق", "Previous")}
                    </button>

                    <span>{page} / {records.data.last_page}</span>

                    <button
                        type="button"
                        className="account-secondary"
                        disabled={page >= records.data.last_page}
                        onClick={() => setPage(value => value + 1)}
                    >
                        {t("التالي", "Next")}
                    </button>
                </div>
            )}

            <footer className="kop-notice">
                <Wallet size={21} aria-hidden="true" />

                <p>
                    {t(
                        "الدفع من المحفظة والتحصيل الحقيقي غير متاحين حاليا.",
                        "Wallet checkout and real payment collection are currently unavailable."
                    )}
                </p>
            </footer>
        </section>
    );
}