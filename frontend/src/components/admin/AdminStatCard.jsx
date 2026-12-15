import { useTranslation } from "react-i18next";

export default function AdminStatCard({
    title,
    value,
    icon: Icon,
    description,
    tone = "green",
}) {
    const { i18n } = useTranslation();

    const locale = i18n.language.startsWith("ar")
        ? "ar-JO"
        : "en-US";

    return (
        <article className={`admin-stat-card tone-${tone}`}>
            <div className="admin-stat-top">
                <span>{title}</span>

                {Icon && (
                    <div className="admin-stat-icon">
                        <Icon size={23} />
                    </div>
                )}
            </div>

            <strong className="admin-stat-value">
                {value == null
                    ? "—"
                    : new Intl.NumberFormat(locale).format(value)}
            </strong>

            {description && (
                <p className="admin-stat-description">
                    {description}
                </p>
            )}
        </article>
    );
}