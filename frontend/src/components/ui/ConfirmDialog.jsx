import { useEffect, useRef, useId } from "react";
import { createPortal } from "react-dom";
import { ShieldCheck, AlertTriangle, X } from "lucide-react";
import "../../styles/action-feedback.css";

export default function ConfirmDialog({
    title,
    children,
    onCancel,
    busy = false,
    danger = false,
    ar = false,
    error,
}) {
    const ref = useRef(null);
    const titleId = useId();
    const Icon = danger ? AlertTriangle : ShieldCheck;

    useEffect(() => {
        const dialog = ref.current;
        if (!dialog) return;

        if (!dialog.open) dialog.showModal();

        return () => {
            if (dialog.open) dialog.close();
        };
    }, []);

    return createPortal(
        <dialog
            ref={ref}
            className={`kh-confirm-dialog ${danger ? "is-danger" : ""}`}
            dir={ar ? "rtl" : "ltr"}
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                if (!busy) onCancel();
            }}
        >
            <div className="kh-confirm-header">
                <h2 id={titleId}>{title}</h2>

                <button
                    type="button"
                    className="kh-toast-close"
                    disabled={busy}
                    aria-label={ar ? "إغلاق" : "Close"}
                    onClick={onCancel}
                >
                    <X size={21} />
                </button>
            </div>

            <div className="kh-confirm-body">
                <div className="kh-confirm-icon">
                    <Icon size={32} />
                </div>

                {children}

                {error && (
                    <div className="kh-confirm-error" role="alert">
                        {error}
                    </div>
                )}
            </div>
        </dialog>,
        document.body
    );
}