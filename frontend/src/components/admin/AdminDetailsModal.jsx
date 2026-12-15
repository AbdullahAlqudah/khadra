import { useEffect, useRef } from "react";

import "../../styles/admin-business-modal.css";

export default function AdminDetailsModal({
    children,
    onClose,
    busy = false,
    title,
    dir = "ltr",
}) {
    const dialogRef = useRef(null);

    useEffect(() => {
        const dialog = dialogRef.current;
        const previousOverflow = document.body.style.overflow;

        if (!dialog.open) {
            dialog.showModal();
        }

        document.body.style.overflow = "hidden";

        return () => {
            if (dialog.open) {
                dialog.close();
            }

            document.body.style.overflow = previousOverflow;
        };
    }, []);

    return (
        <dialog
            ref={dialogRef}
            className="kh-admin-modal"
            aria-label={title}
            dir={dir}
            onCancel={(event) => {
                event.preventDefault();

                if (!busy) {
                    onClose();
                }
            }}
        >
            <div className="admin-management admin-business kh-modal-content">
                {children}
            </div>
        </dialog>
    );
}