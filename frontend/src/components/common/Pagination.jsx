import { useTranslation } from "react-i18next";

export default function Pagination({
    meta,
    onChange,
    disabled = false,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    if (!meta || meta.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className="onboarding-pagination"
            aria-label={ar ? "ترقيم الصفحات" : "Pagination"}
        >
            <button
                type="button"
                className="account-secondary"
                disabled={
                    disabled || meta.current_page <= 1
                }
                onClick={() =>
                    onChange(meta.current_page - 1)
                }
            >
                {ar ? "السابق" : "Previous"}
            </button>

            <span>
                {meta.current_page} / {meta.last_page}
            </span>

            <button
                type="button"
                className="account-secondary"
                disabled={
                    disabled ||
                    meta.current_page >= meta.last_page
                }
                onClick={() =>
                    onChange(meta.current_page + 1)
                }
            >
                {ar ? "التالي" : "Next"}
            </button>
        </nav>
    );
}