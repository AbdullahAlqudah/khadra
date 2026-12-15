import { useQuery } from "@tanstack/react-query";
import paymentManagementService from "../../services/paymentManagementService";
import {
    paymentStateLabel,
    sandboxPaymentAllowed,
} from "../../utils/orderPaymentState";

export default function OrderPaymentStatus({
    customer,
    order,
    paymentState,
    arabic,
}) {
    const t = (ar, en) => arabic ? ar : en;

    const methods = useQuery({
        queryKey: ["order-payment-methods", customer, order],
        queryFn: () => paymentManagementService.methods(),
        enabled: sandboxPaymentAllowed(paymentState),
        staleTime: 15000,
        retry: false,
    });

    const available = Array.isArray(methods.data)
        ? methods.data.filter(
            (method) => method.provider === "sandbox"
                && method.available === true
                && method.simulation === true
        )
        : [];

    return (
        <section className="account-panel account-stack"
            aria-label={t("حالة الدفع", "Payment status")}>
            <h2 className="font-bold">
                {t("حالة الدفع", "Payment status")}
            </h2>

            <p role="status">
                {paymentStateLabel(paymentState.state, arabic)}
            </p>

            {methods.isFetching && (
                <p role="status">
                    {t("جار تحميل وسائل الدفع", "Loading payment methods")}
                </p>
            )}

            {methods.isError && (
                <div>
                    <p>
                        {t(
                            "تعذر تحميل وسائل الدفع",
                            "Unable to load payment methods"
                        )}
                    </p>
                    <button type="button"
                        className="account-secondary"
                        onClick={() => methods.refetch()}>
                        {t("إعادة المحاولة", "Retry")}
                    </button>
                </div>
            )}

            {available.map((method) => (
                <div key={method.provider}>
                    <strong>
                        {arabic ? method.name_ar : method.name_en}
                    </strong>
                    <p>
                        {t(
                            "للاختبار فقط. لا يتم خصم أموال.",
                            "For testing only. No money is charged."
                        )}
                    </p>
                </div>
            ))}

            {paymentState.requires_review && (
                <p>
                    {t(
                        "لا تبدأ عملية دفع أخرى قبل مراجعة الحالة.",
                        "Do not initiate another payment before review."
                    )}
                </p>
            )}

            <p>
                {t(
                    "الدفع الحقيقي غير مفعل حاليا.",
                    "Real payments are currently disabled."
                )}
            </p>
        </section>
    );
}