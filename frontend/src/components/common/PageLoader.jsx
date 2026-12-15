import { LoaderCircle } from "lucide-react";
import { useTranslation } from "react-i18next";

export default function PageLoader() {
    const { i18n } = useTranslation();

    const isArabic = i18n.language.startsWith("ar");

    return (
        <div
            className="min-h-screen flex items-center justify-center bg-stone-50"
            role="status"
            aria-live="polite"
        >
            <div className="flex flex-col items-center gap-4">
                <LoaderCircle
                    className="w-10 h-10 animate-spin text-green-700"
                    aria-hidden="true"
                />

                <span className="text-stone-600">
                    {isArabic
                        ? "جاري التحميل..."
                        : "Loading..."}
                </span>
            </div>
        </div>
    );
}