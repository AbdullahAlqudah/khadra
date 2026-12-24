import { useEffect } from "react";
import { useLocation } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { isArabic } from "../../utils/experienceRules";

export default function RouteExperience() {
    const { pathname, hash, key } = useLocation();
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

    // Only known workspace anchors are handled here. Native fragments on other pages are unchanged.
    useEffect(() => {
        if (!["/employee/dashboard", "/partner/dashboard"].includes(pathname) ||
            !(pathname === "/employee/dashboard"
                ? hash === "#kh-workspace-employee"
                : /^(#kh-workspace-(nursery(?:-stock|-batches)?|services(?:-requests|-appointments)?)|#kh-expert-profile)$/.test(hash))) return;
        const id = hash.slice(1);
        const focusTarget = () => {
            const target = document.getElementById(id);
            if (!target) return false;
            target.focus({ preventScroll: true });
            target.scrollIntoView?.({ block: "start" });
            return true;
        };
        let observer;
        let timer;
        const frame = window.requestAnimationFrame(() => {
            if (focusTarget()) return;
            observer = new MutationObserver(() => {
                if (focusTarget()) observer?.disconnect();
            });
            observer.observe(document.body, { childList: true, subtree: true });
            timer = window.setTimeout(() => observer?.disconnect(), 10000);
        });
        return () => {
            window.cancelAnimationFrame(frame);
            observer?.disconnect();
            if (timer) window.clearTimeout(timer);
        };
    }, [pathname, hash, key]);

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