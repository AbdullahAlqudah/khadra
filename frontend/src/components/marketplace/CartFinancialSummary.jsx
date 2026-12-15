import {
    ShoppingBag,
    ShieldCheck,
    ReceiptText,
    CircleAlert,
} from "lucide-react";

import { formatMinor } from "../../services/marketplaceService";
import { summarizeCart } from "../../utils/marketplacePricing";

import "../../styles/marketplace-experience.css";

export default function CartFinancialSummary({
    lines,
    language = "en",
    busy = false,
}) {
    const ar = language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const summary = summarizeCart(lines);

    if (!summary.valid) {
        return (
            <section className="kh-cart-warning" role="alert">
                <CircleAlert size={22} />

                <div>
                    <strong>
                        {t(
                            "تعذر التحقق من إجمالي السلة",
                            "Unable to validate cart totals"
                        )}
                    </strong>

                    <p>
                        {summary.reason === "mixed_currency"
                            ? t(
                                "تحتوي السلة على عملات مختلفة.",
                                "The cart contains different currencies."
                            )
                            : t(
                                "راجع الكميات والأسعار ثم حدث السلة.",
                                "Review quantities and prices, then refresh the cart."
                            )}
                    </p>
                </div>
            </section>
        );
    }

    if (summary.lineCount === 0) {
        return null;
    }

    const money = value => formatMinor(
        value,
        summary.currency,
        summary.decimalPlaces,
        language
    );

    return (
        <section
            className="kh-cart-summary"
            aria-busy={busy}
        >
            <header className="kh-cart-summary-header">
                <span className="kh-cart-summary-icon">
                    <ReceiptText size={24} />
                </span>

                <div>
                    <h2>
                        {t("ملخص السلة", "Cart summary")}
                    </h2>

                    <p>
                        {t(
                            "مراجعة المنتجات والتكلفة",
                            "Review products and costs"
                        )}
                    </p>
                </div>
            </header>

            <dl className="kh-cart-summary-details">
                <div>
                    <dt>{t("عدد العروض", "Listings")}</dt>
                    <dd>{summary.lineCount}</dd>
                </div>

                <div>
                    <dt>{t("إجمالي القطع", "Total units")}</dt>
                    <dd>{summary.itemCount}</dd>
                </div>

                <div>
                    <dt>{t("العملة", "Currency")}</dt>
                    <dd>{summary.currency}</dd>
                </div>

                <div className="kh-cart-total">
                    <dt>
                        {t(
                            "المجموع الفرعي للمنتجات",
                            "Products subtotal"
                        )}
                    </dt>

                    <dd>
                        <bdi>{money(summary.subtotalMinor)}</bdi>
                    </dd>
                </div>
            </dl>

            <div className="kh-cart-information">
                <ShoppingBag size={19} />

                <p>
                    {t(
                        "المبلغ المعروض يخص المنتجات فقط. السعر النهائي يخضع للتحقق عند إنشاء الطلب.",
                        "The displayed amount covers products only. Final pricing is validated when the order is created."
                    )}
                </p>
            </div>

            <div className="kh-cart-information">
                <ShieldCheck size={19} />

                <p>
                    {t(
                        "إضافة المنتجات إلى السلة لا تعني حجز المخزون. يتم الحجز عند إنشاء الطلب بنجاح.",
                        "Adding products to the cart does not reserve stock. Stock is reserved when the order is successfully created."
                    )}
                </p>
            </div>
        </section>
    );
}