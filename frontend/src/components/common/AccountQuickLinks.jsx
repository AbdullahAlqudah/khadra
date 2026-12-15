import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    UserRound,
    ShieldCheck,
    Building2,
    Sprout,
    FileCheck,
} from "lucide-react";

export default function AccountQuickLinks() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");

    const links = [
        {
            to: "/account/profile",
            icon: UserRound,
            ar: "إعدادات الحساب",
            en: "Account settings",
        },
        {
            to: "/account/security",
            icon: ShieldCheck,
            ar: "الأمان والمصادقة الثنائية",
            en: "Security & two-factor authentication",
        },
        {
            to: "/account/organizations",
            icon: Building2,
            ar: "مؤسساتي",
            en: "My organizations",
        },
        {
            to: "/account/partner",
            icon: Sprout,
            ar: "انضم كشريك",
            en: "Become a partner",
        },
        {
            to: "/account/verification",
            icon: FileCheck,
            ar: "طلبات التحقق",
            en: "Verification requests",
        },
    ];

    return (
        <nav
            className="account-quick-links"
            aria-label={
                ar ? "روابط الحساب" : "Account links"
            }
        >
            {links.map(({ to, icon: Icon, ...label }) => (
                <Link
                    key={to}
                    to={to}
                    className="account-quick-link"
                >
                    <Icon size={20} />

                    <span>
                        {ar ? label.ar : label.en}
                    </span>
                </Link>
            ))}
        </nav>
    );
}