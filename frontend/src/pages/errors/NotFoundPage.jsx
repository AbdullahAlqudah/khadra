import { Link } from "react-router-dom";
import { SearchX } from "lucide-react";
import { useTranslation } from "react-i18next";

export default function NotFoundPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    return (
        <main className="min-h-screen flex items-center justify-center p-6 bg-khadra-cream">
            <section className="max-w-lg text-center bg-white rounded-3xl border border-gray-200 p-10">
                <SearchX
                    size={64}
                    className="mx-auto mb-6 text-green-700"
                />

                <p className="text-5xl font-bold mb-4">404</p>

                <h1 className="text-2xl font-bold mb-4">
                    {ar ? "الصفحة غير موجودة" : "Page not found"}
                </h1>

                <p className="text-gray-500 mb-8">
                    {ar
                        ? "لم نتمكن من العثور على الصفحة المطلوبة."
                        : "The requested page could not be found."}
                </p>

                <Link to="/" className="auth-submit">
                    {ar ? "العودة للرئيسية" : "Back to home"}
                </Link>
            </section>
        </main>
    );
}