import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import walletService from "../services/walletService";
import { formatWalletMoney } from "../utils/walletMoney";

const reasons = {
    subscription_not_pending: [
        "This subscription is not awaiting payment.",
        "هذا الاشتراك ليس بانتظار الدفع.",
    ],
    free_activation_required: [
        "This free subscription requires activation.",
        "هذا الاشتراك مجاني ويتطلب التفعيل.",
    ],
    verified_payment_unavailable: [
        "Verified payment is not currently available.",
        "الدفع الموثق غير متاح حاليا.",
    ],
};

export default function SubscriptionPaymentStatus({
    userId,
    publicId,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const query = useQuery({
        queryKey: [
            "subscription-payment-readiness",
            userId,
            publicId,
        ],
        queryFn: () =>
            walletService.subscriptionReadiness(publicId),
        enabled: Boolean(userId && publicId),
        retry: false,
        gcTime: 0,
    });

    if (query.isPending) {
        return <p>{ar ? "جاري التحميل..." : "Loading..."}</p>;
    }

    if (query.isError) {
        return (
            <p role="alert">
                {ar ? "تعذر تحميل حالة الدفع." : "Unable to load payment status."}
            </p>
        );
    }

    const record = query.data;

    return (
        <div className="kw-notice">
            <strong>
                {formatWalletMoney(
                    record.price_minor,
                    record.decimal_places,
                    record.currency
                )}
            </strong>

            <p>
                {reasons[record.reason]?.[ar ? 1 : 0]}
            </p>
        </div>
    );
}