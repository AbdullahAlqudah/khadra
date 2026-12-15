import { createPortal } from "react-dom";
import { CheckCircle2, AlertCircle, X } from "lucide-react";
import "../../styles/action-feedback.css";

export default function ActionToast({
    message,
    type = "success",
    onClose,
    ar = false,
    insideDialog = false,
}) {
    if (!message) return null;

    const failed = type === "error";
    const Icon = failed ? AlertCircle : CheckCircle2;

    const toast = (
        <div
            className={`kh-action-toast ${failed ? "is-error" : "is-success"}`}
            dir={ar ? "rtl" : "ltr"}
            role={failed ? "alert" : "status"}
        >
            <div className="kh-toast-icon">
                <Icon size={25} />
            </div>

            <div className="kh-toast-content">
                <strong>
                    {failed
                        ? ar ? "تعذر تنفيذ العملية" : "Action failed"
                        : ar ? "تمت العملية بنجاح" : "Success"}
                </strong>

                <p>{message}</p>
            </div>

            <button
                type="button"
                className="kh-toast-close"
                aria-label={ar ? "إغلاق" : "Dismiss"}
                onClick={onClose}
            >
                <X size={19} />
            </button>
        </div>
    );

    return insideDialog ? toast : createPortal(toast, document.body);
}
