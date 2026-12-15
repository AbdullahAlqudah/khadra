import { useEffect } from "react";
import { useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { isArabic } from "../../utils/experienceRules";

export default function RouteExperience() {
    const { pathname, hash } = useLocation();
    const { i18n } = useTranslation();

    const ar = isArabic(i18n.language);

    useEffect(() => {
        document.documentElement.lang = ar ? "ar" : "en";
        document.documentElement.dir = ar ? "rtl" : "ltr";
    }, [ar]);

    useEffect(() => {
        if (!hash) {
            window.scrollTo({
                top: 0,
                behavior: "instant",
            });
        }
    }, [pathname, hash]);

    function skip(event) {
        const main = document.querySelector("main");

        if (!main) return;

        event.preventDefault();

        if (!main.hasAttribute("tabindex")) {
            main.setAttribute("tabindex", "-1");
        }

        main.focus();
        main.scrollIntoView({ block: "start" });
    }

    return (
        <a
            className="kx-skip-link"
            href="#main-content"
            onClick={skip}
        >
            {ar ? "انتقل إلى المحتوى" : "Skip to content"}
        </a>
    );
}