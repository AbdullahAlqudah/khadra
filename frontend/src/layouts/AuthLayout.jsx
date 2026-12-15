import { Outlet, Link } from "react-router-dom";
import { Leaf, Sprout, Globe2 } from "lucide-react";
import { useTranslation } from "react-i18next";
import "../styles/auth.css";

export default function AuthLayout() {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    return (
        <main className="khadra-auth">
            <aside className="auth-brand">
                <Link to="/" className="auth-logo">
                    <Leaf size={38} />

                    <div>
                        <strong>KHADRA</strong>
                        <span>خضراء</span>
                    </div>
                </Link>

                <div className="auth-brand-content">
                    <Sprout size={90} strokeWidth={1} />

                    <h1>
                        {ar
                            ? "مستقبل أكثر خضرة"
                            : "A Greener Future"}
                    </h1>

                    <p>
                        {ar
                            ? "منصة زراعية متكاملة لحياة أكثر استدامة."
                            : "An integrated agricultural platform for a more sustainable life."}
                    </p>
                </div>

                <small>KHADRA — خضراء</small>
            </aside>

            <section className="auth-main">
                <div className="auth-toolbar">
                    <Link to="/catalog">{ar ? "الكتالوج" : "Catalog"}</Link>
                    <Link to="/">
                        {ar ? "الرئيسية" : "Home"}
                    </Link>

                    <button
                        type="button"
                        onClick={() =>
                            i18n.changeLanguage(ar ? "en" : "ar")
                        }
                    >
                        <Globe2 size={18} />
                        {ar ? "English" : "العربية"}
                    </button>
                </div>

                <div className="auth-card">
                    <Outlet />
                </div>

                <footer className="auth-footer">
                    KHADRA — خضراء
                </footer>
            </section>
        </main>
    );
}
