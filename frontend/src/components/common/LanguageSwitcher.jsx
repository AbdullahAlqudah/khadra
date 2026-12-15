import { Globe2 } from "lucide-react";
import { useTranslation } from "react-i18next";

export default function LanguageSwitcher() {
    const { i18n } = useTranslation();

    const ar = i18n.language === "ar";

    return (
        <button
            type="button"
            className="flex items-center gap-2 text-sm font-semibold"
            onClick={() =>
                i18n.changeLanguage(ar ? "en" : "ar")
            }
        >
            <Globe2 size={19} />

            {ar ? "English" : "العربية"}
        </button>
    );
}