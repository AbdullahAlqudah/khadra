import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";

import {
    Sprout,
    Monitor,
    Server,
    Database,
    CheckCircle2,
    XCircle,
    LoaderCircle,
    Languages,
    RefreshCw,
    CircleHelp,
} from "lucide-react";

import { healthService } from "../../services/healthService";

function StatusCard({ icon: Icon, title, status, loading }) {
    const { t } = useTranslation();

    return (
        <div className="rounded-2xl border border-green-100 bg-white p-6 shadow-sm">

            <div className="mb-5 flex items-center justify-between">

                <div className="rounded-xl bg-green-50 p-3">
                    <Icon
                        size={26}
                        className="text-khadra-primary"
                    />
                </div>

                {loading ? (
                    <LoaderCircle
                        size={23}
                        className="animate-spin text-gray-400"
                    />
                ) : status === true ? (
                    <CheckCircle2
                        size={23}
                        className="text-green-600"
                    />
                ) : status === false ? (
                    <XCircle
                        size={23}
                        className="text-red-500"
                    />
                ) : (
                    <CircleHelp
                        size={23}
                        className="text-gray-400"
                    />
                )}

            </div>

            <h3 className="text-lg font-bold">
                {title}
            </h3>

            <p
                role="status"
                className={`mt-2 text-sm ${
                    loading || status === null
                        ? "text-gray-500"
                        : status
                          ? "text-green-700"
                          : "text-red-600"
                }`}
            >
                {loading
                    ? t("loading")
                    : status === null
                      ? t("unknown")
                      : status
                        ? t("connected")
                        : t("disconnected")}
            </p>

        </div>
    );
}

export default function SystemHealthPage() {
    const { t, i18n } = useTranslation();

    const {
        data,
        isFetching,
        isError,
        refetch,
    } = useQuery({
        queryKey: ["system-health"],
        queryFn: healthService.check,
        staleTime: 0,
        refetchInterval: 30000,
    });

    const backendConnected =
        isError ? false : data ? true : null;

    const databaseConnected =
        isError || !data
            ? null
            : data?.data?.database === "connected";

    function changeLanguage() {
        i18n.changeLanguage(
            i18n.language === "ar" ? "en" : "ar"
        );
    }

    return (
        <main className="min-h-screen bg-khadra-cream px-6 py-8">

            <div className="mx-auto max-w-5xl">

                <header className="flex items-center justify-between">

                    <div className="flex items-center gap-3">

                        <div className="rounded-xl bg-khadra-forest p-3 text-white">
                            <Sprout size={28} />
                        </div>

                        <span className="text-2xl font-bold">
                            KHADRA
                        </span>

                    </div>

                    <button
                        type="button"
                        onClick={changeLanguage}
                        className="flex items-center gap-2 rounded-xl border border-green-200 bg-white px-4 py-2 transition hover:bg-green-50"
                    >
                        <Languages size={18} />
                        {t("language")}
                    </button>

                </header>

                <section className="py-20 text-center">

                    <div className="mx-auto mb-6 flex h-24 w-24 items-center justify-center rounded-3xl bg-khadra-forest text-white">
                        <Sprout size={54} />
                    </div>

                    <h1 className="text-5xl font-bold text-khadra-forest md:text-7xl">
                        {t("appName")}
                    </h1>

                    <p className="mt-5 text-lg text-gray-600">
                        {t("tagline")}
                    </p>

                    <span className="mt-6 inline-block rounded-full bg-green-100 px-5 py-2 text-sm font-medium text-khadra-primary">
                        {t("initialization")}
                    </span>

                </section>

                <section>

                    <div className="mb-6 flex flex-wrap items-center justify-between gap-4">

                        <h2 className="text-2xl font-bold">
                            {t("systemStatus")}
                        </h2>

                        <button
                            type="button"
                            onClick={() => refetch()}
                            disabled={isFetching}
                            className="flex items-center gap-2 rounded-xl bg-khadra-primary px-4 py-3 text-white transition hover:bg-khadra-forest"
                        >
                            <RefreshCw
                                size={17}
                                className={
                                    isFetching
                                        ? "animate-spin"
                                        : ""
                                }
                            />

                            {t("retry")}

                        </button>

                    </div>

                    <div className="grid gap-5 md:grid-cols-3">

                        <StatusCard
                            icon={Monitor}
                            title={t("frontend")}
                            status={true}
                            loading={false}
                        />

                        <StatusCard
                            icon={Server}
                            title={t("backend")}
                            status={backendConnected}
                            loading={isFetching}
                        />

                        <StatusCard
                            icon={Database}
                            title={t("database")}
                            status={databaseConnected}
                            loading={isFetching}
                        />

                    </div>

                </section>

                <footer className="mt-16 border-t border-green-200 py-6 text-center text-sm text-gray-500">
                    © {new Date().getFullYear()} KHADRA — خضراء
                </footer>

            </div>

        </main>
    );
}