import { Component } from "react";
import { useTranslation } from "react-i18next";

function RouteRecovery() {
    const { i18n } = useTranslation();
    const arabic = i18n.language.startsWith("ar");

    return (
        <main className="mx-auto max-w-lg p-8">
            <h1 className="mb-4 text-2xl font-bold" role="alert">
                {arabic ? "تعذّر عرض الصفحة" : "Unable to display this page"}
            </h1>
            <button type="button" className="account-primary" onClick={() => window.location.reload()}>
                {arabic ? "إعادة تحميل الصفحة" : "Reload page"}
            </button>
        </main>
    );
}

export default class RouteErrorBoundary extends Component {
    state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        return this.state.failed ? <RouteRecovery /> : this.props.children;
    }
}
