import { Link } from "react-router-dom";
import { ShieldAlert } from "lucide-react";
import { useTranslation } from "react-i18next";

export default function ForbiddenPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    return (
        <main className="min-h-screen flex items-center justify-center p-6 bg-khadra-cream">
            <section className="max-w-lg text-center bg-white rounded-3xl border border-gray-200 p-10">
                <ShieldAlert
                    size={64}
                    className="mx-auto mb-6 text-amber-600"
                />

                <p className="text-5xl font-bold mb-4">403</p>

                <h1 className="text-2xl font-bold mb-4">
                    {ar ? "الوصول غير مسموح" : "Access forbidden"}
                </h1>

                <p className="text-gray-500 mb-8">
                    {ar
                        ? "لا تملك الصلاحيات اللازمة لهذه العملية."
                        : "You do not have permission to perform this operation."}
                </p>

                <Link to="/workspaces" className="auth-submit">
                    {ar ? "مساحات العمل" : "Back to workspaces"}
                </Link>
            </section>
        </main>
    );
}