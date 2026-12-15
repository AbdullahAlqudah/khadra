import { CircleAlert } from "lucide-react";

export default function FormError({ message }) {
    if (!message) {
        return null;
    }

    return (
        <div
            role="alert"
            className="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
            <CircleAlert
                className="w-5 h-5 shrink-0"
                aria-hidden="true"
            />

            <span>{message}</span>
        </div>
    );
}