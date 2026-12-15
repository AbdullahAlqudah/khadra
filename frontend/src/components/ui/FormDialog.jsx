import { useEffect, useId, useRef } from "react";
import { createPortal } from "react-dom";
import { X } from "lucide-react";

import "../../styles/form-dialog.css";

export default function FormDialog({
    title,
    description,
    children,
    onClose,
    ar = false,
    busy = false,
}) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const descriptionId = useId();

    useEffect(() => {
        const dialog = dialogRef.current;

        if (!dialog) return;

        const previousFocus = document.activeElement;
        const previousOverflow = document.body.style.overflow;

        dialog.showModal();
        document.body.style.overflow = "hidden";

        return () => {
            if (dialog.open) dialog.close();

            document.body.style.overflow = previousOverflow;

            if (
                previousFocus instanceof HTMLElement &&
                previousFocus.isConnected
            ) {
                previousFocus.focus();
            }
        };
    }, []);

    function close() {
        if (!busy) onClose();
    }

    return createPortal(
        <dialog
            ref={dialogRef}
            className="kh-form-dialog"
            dir={ar ? "rtl" : "ltr"}
            aria-labelledby={titleId}
            aria-describedby={
                description ? descriptionId : undefined
            }
            onCancel={event => {
                event.preventDefault();
                close();
            }}
        >
            <header className="kh-form-dialog-header">
                <div>
                    <h2 id={titleId}>{title}</h2>

                    {description && (
                        <p id={descriptionId}>
                            {description}
                        </p>
                    )}
                </div>

                <button
                    type="button"
                    className="kh-form-dialog-close"
                    aria-label={ar ? "إغلاق" : "Close"}
                    disabled={busy}
                    onClick={close}
                >
                    <X size={22} aria-hidden="true" />
                </button>
            </header>

            <div className="kh-form-dialog-content">
                {children}
            </div>
        </dialog>,
        document.body
    );
}