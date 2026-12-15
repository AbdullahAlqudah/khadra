import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { LayoutGrid } from "lucide-react";
import { isArabic } from "../../utils/experienceRules";

export default function ServicesHubLink() {
    const { i18n } = useTranslation();
    const ar = isArabic(i18n.language);

    return (
        <Link
            to="/services-hub"
            className="kx-button kx-secondary"
        >
            <LayoutGrid size={18} aria-hidden="true" />

            {ar ? "جميع خدمات خضراء" : "Explore Khadra services"}
        </Link>
    );
}