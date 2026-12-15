import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { ShieldCheck, X } from "lucide-react";
import "../../styles/scientific-catalog.css";

export default function ScientificCatalogNotice({
    filters,
    onClear,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const t = (en, arabic) => ar ? arabic : en;

    if (!filters.active && !filters.invalid) {
        return null;
    }

    return (
        <section
            className="kh-scientific-identity"
            role={filters.invalid ? "alert" : "status"}
        >
            <div className="kh-scientific-heading">
                <ShieldCheck size={20} aria-hidden="true" />

                <strong>
                    {filters.invalid
                        ? t("Invalid plant filter", "فلتر نباتي غير صالح")
                        : t(
                            "Verified plant products",
                            "المنتجات المرتبطة علميا بالنبات"
                        )}
                </strong>

                <button
                    type="button"
                    onClick={onClear}
                    className="kh-scientific-clear"
                >
                    <X size={16} aria-hidden="true" />
                    {t("Clear filter", "إلغاء الفلتر")}
                </button>
            </div>

            {!filters.invalid && (
                <>
                    <p>
                        {t(
                            "Only published products with verified botanical links are included.",
                            "تعرض فقط المنتجات المنشورة ذات العلاقات النباتية المعتمدة."
                        )}
                    </p>

                    {filters.species && (
                        <Link
                            to={`/encyclopedia?plant=${encodeURIComponent(filters.species)}`}
                        >
                            {t("View plant information", "عرض معلومات النبات")}
                        </Link>
                    )}

                    <small>
                        {t(
                            "Product availability and environmental suitability must be checked separately.",
                            "يجب التحقق من توفر المنتج وملاءمة الظروف الزراعية بشكل مستقل."
                        )}
                    </small>
                </>
            )}
        </section>
    );
}