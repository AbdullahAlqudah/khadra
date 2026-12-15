import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { BookOpen, ShieldCheck } from "lucide-react";
import { normalizeSpeciesSlug } from "../../utils/agriculturalJourney";
import "../../styles/scientific-catalog.css";

export default function ScientificProductIdentity({ identity }) {
    const { i18n } = useTranslation();
    const ar = i18n.language?.startsWith("ar");

    const t = (en, arabic) => ar ? arabic : en;

    const slug = normalizeSpeciesSlug(identity?.species_slug);

    if (!slug || identity?.verification_status !== "verified") {
        return null;
    }

    const species = ar
        ? identity.species_name_ar || identity.species_name_en
        : identity.species_name_en || identity.species_name_ar;

    const variety = ar
        ? identity.variety_name_ar || identity.variety_name_en
        : identity.variety_name_en || identity.variety_name_ar;

    return (
        <section className="kh-scientific-identity">
            <div className="kh-scientific-heading">
                <ShieldCheck size={20} aria-hidden="true" />

                <strong>
                    {t(
                        "Verified botanical identity",
                        "الهوية النباتية المعتمدة"
                    )}
                </strong>
            </div>

            <dl>
                <dt>{t("Species", "النوع النباتي")}</dt>
                <dd>{species || identity.scientific_name}</dd>

                {identity.scientific_name && (
                    <>
                        <dt>{t("Scientific name", "الاسم العلمي")}</dt>
                        <dd>
                            <i lang="la" dir="ltr">
                                {identity.scientific_name}
                            </i>
                        </dd>
                    </>
                )}

                {variety && (
                    <>
                        <dt>{t("Variety", "الصنف")}</dt>
                        <dd>{variety}</dd>
                    </>
                )}
            </dl>

            <Link to={`/encyclopedia?plant=${encodeURIComponent(slug)}`}>
                <BookOpen size={18} aria-hidden="true" />

                {t(
                    "View scientific plant information",
                    "عرض المعلومات العلمية للنبات"
                )}
            </Link>

            <small>
                {t(
                    "Botanical identity verification does not guarantee suitability for your growing conditions or current stock availability.",
                    "اعتماد الهوية النباتية لا يضمن ملاءمة النبات لظروف زراعتك أو توفره حاليا."
                )}
            </small>
        </section>
    );
}