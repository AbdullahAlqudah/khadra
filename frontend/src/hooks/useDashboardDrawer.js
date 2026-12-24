import { useEffect, useRef } from "react";

const focusSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

function focusableElements(root) {
    return Array.from(root.querySelectorAll(focusSelector)).filter(element => {
        if (element.tabIndex < 0 || element.closest("[hidden], [inert], [aria-hidden='true']")) return false;
        for (let node = element; node && node !== root; node = node.parentElement) {
            const style = window.getComputedStyle(node);
            if (style.display === "none" || style.visibility === "hidden") return false;
        }
        return true;
    });
}

export default function useDashboardDrawer(open, setOpen) {
    const sidebarRef = useRef(null);
    const menuRef = useRef(null);
    useEffect(() => {
        if (!open) return;
        const media = typeof window.matchMedia === "function" ? window.matchMedia("(max-width: 850px)") : null;
        const mobile = () => media ? media.matches : window.innerWidth <= 850;
        const sidebar = sidebarRef.current;
        if (!sidebar || !mobile()) {
            setOpen(false);
            return;
        }
        const oldOverflow = document.body.style.overflow;
        document.body.style.overflow = "hidden";
        const frame = window.requestAnimationFrame(() => {
            const close = sidebar.querySelector(".dashboard-close");
            (close || focusableElements(sidebar)[0] || sidebar).focus();
        });
        function keydown(event) {
            if (event.key === "Escape") {
                event.preventDefault();
                setOpen(false);
                return;
            }
            if (event.key !== "Tab") return;
            const items = focusableElements(sidebar);
            if (!items.length) {
                event.preventDefault(); sidebar.focus(); return;
            }
            const first = items[0];
            const last = items[items.length - 1];
            if (!sidebar.contains(document.activeElement) || (event.shiftKey && document.activeElement === first) ||
                (!event.shiftKey && document.activeElement === last)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            }
        }
        const resize = () => { if (!mobile()) setOpen(false); };
        document.addEventListener("keydown", keydown);
        if (media?.addEventListener) media.addEventListener("change", resize);
        else if (media?.addListener) media.addListener(resize);
        else window.addEventListener("resize", resize);
        return () => {
            window.cancelAnimationFrame(frame);
            document.removeEventListener("keydown", keydown);
            if (media?.removeEventListener) media.removeEventListener("change", resize);
            else if (media?.removeListener) media.removeListener(resize);
            else window.removeEventListener("resize", resize);
            document.body.style.overflow = oldOverflow;
            if (mobile() && menuRef.current?.isConnected) menuRef.current.focus();
        };
    }, [open, setOpen]);
    return { sidebarRef, menuRef };
}
