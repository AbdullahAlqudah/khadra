import { useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useQuery } from "@tanstack/react-query";
import {
    Search,
    ShieldCheck,
    GraduationCap,
    Video,
    MapPin,
    UserRound,
    ChevronLeft,
    ChevronRight,
} from "lucide-react";

import { publicExpertDirectoryService } from "../../services/publicExpertDirectoryService";
import "../../styles/public-expert-directory.css";

function localized(item, field, ar) {
    return (
        item?.[`${field}_${ar ? "ar" : "en"}`] ||
        item?.[`${field}_${ar ? "en" : "ar"}`] ||
        ""
    );
}

function ExpertCard({ expert, ar }) {
    const [expanded, setExpanded] = useState(false);
    const bio = localized(expert, "bio", ar);

    return (
        <article className="kh-expert-card">
            <div className="kh-expert-card-header">
                <div className="kh-expert-avatar" aria-hidden="true">
                    <UserRound size={28} />
                </div>

                <div>
                    <h2>{expert.name}</h2>
                    <p>{localized(expert, "professional_title", ar)}</p>

                    <span className="kh-expert-verified">
                        <ShieldCheck size={15} />
                        {ar ? "خبير موثق" : "Verified expert"}
                    </span>
                </div>
            </div>

            <div className="kh-expert-experience">
                <GraduationCap size={18} />
                {expert.years_of_experience}
                {" "}
                {ar ? "سنوات الخبرة" : "years of experience"}
            </div>

            <div className="kh-expert-tags">
                {(expert.specializations ?? []).map((spec) => (
                    <span
                        key={spec.code}
                        className={spec.is_primary ? "is-primary" : ""}
                    >
                        {localized(spec, "name", ar)}
                    </span>
                ))}
            </div>

            {bio && (
                <div>
                    <p className={expanded ? "" : "kh-expert-bio"}>
                        {bio}
                    </p>

                    {bio.length > 150 && (
                        <button
                            type="button"
                            className="kh-expert-text-button"
                            aria-expanded={expanded}
                            onClick={() => setExpanded((value) => !value)}
                        >
                            {expanded
                                ? (ar ? "عرض أقل" : "Show less")
                                : (ar ? "اقرأ المزيد" : "Read more")}
                        </button>
                    )}
                </div>
            )}

            <div className="kh-expert-modes">
                {expert.offers_online_consultations && (
                    <span>
                        <Video size={16} />
                        {ar ? "استشارات إلكترونية" : "Online consultations"}
                    </span>
                )}

                {expert.offers_field_consultations && (
                    <span>
                        <MapPin size={16} />
                        {ar ? "استشارات ميدانية" : "Field consultations"}
                    </span>
                )}

                {!expert.offers_online_consultations &&
                    !expert.offers_field_consultations && (
                        <span>
                            {ar
                                ? "لم يحدد الخبير نوع الاستشارات"
                                : "Consultation modes not specified"}
                        </span>
                    )}
            </div>
        </article>
    );
}

function DirectorySearch({ initialSearch, onSearch, ar }) {
    const [search, setSearch] = useState(initialSearch);

    return (
        <form
            className="kh-expert-search"
            onSubmit={(event) => {
                event.preventDefault();
                onSearch(search.trim());
            }}
        >
            <Search size={19} aria-hidden="true" />

            <input
                aria-label={ar ? "البحث عن خبير" : "Search experts"}
                value={search}
                maxLength={100}
                placeholder={ar
                    ? "اسم الخبير أو التخصص"
                    : "Expert name or specialization"}
                onChange={(event) => setSearch(event.target.value)}
            />

            <button type="submit">
                {ar ? "بحث" : "Search"}
            </button>
        </form>
    );
}

export default function PublicExpertDirectoryPage() {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");

    const [params, setParams] = useSearchParams();

    const search = (params.get("search") ?? "").slice(0, 100);
    const specialization = (params.get("specialization") ?? "").slice(0, 50);
    const rawMode = params.get("consultation") ?? "";
    const consultation = ["online", "field"].includes(rawMode)
        ? rawMode
        : "";

    const rawPage = Number(params.get("page") ?? 1);

    const page = Number.isSafeInteger(rawPage) && rawPage >= 1
        ? Math.min(rawPage, 10000)
        : 1;

    const filters = {
        ...(search ? { search } : {}),
        ...(specialization ? { specialization } : {}),
        ...(consultation ? { consultation } : {}),
        page,
        per_page: 12,
    };

    const directory = useQuery({
        queryKey: ["public-experts", filters],
        queryFn: ({ signal }) =>
            publicExpertDirectoryService.list(filters, signal),
        staleTime: 0,
        refetchOnWindowFocus: true,
        refetchOnMount: "always",
        retry: 1,
    });

    const specs = useQuery({
        queryKey: ["public-expert-specializations"],
        queryFn: ({ signal }) =>
            publicExpertDirectoryService.specializations(signal),
        staleTime: 60000,
    });

    function update(name, value) {
        const next = new URLSearchParams(params);

        if (value) {
            next.set(name, String(value));
        } else {
            next.delete(name);
        }

        if (name !== "page") {
            next.delete("page");
        }

        setParams(next);
    }

    const items = directory.data?.data ?? [];
    const lastPage = directory.data?.last_page ?? 1;

    return (
        <section className="kh-expert-directory" dir={ar ? "rtl" : "ltr"}>
            <header className="kh-expert-hero">
                <span>{ar ? "خضراء | المعرفة الزراعية" : "Khadra | Agricultural knowledge"}</span>

                <h1>{ar ? "دليل الخبراء الزراعيين" : "Agricultural Expert Directory"}</h1>

                <p>
                    {ar
                        ? "تعرف على الخبراء الزراعيين الموثقين واستكشف تخصصاتهم وخبراتهم."
                        : "Discover verified agricultural experts, their specializations and professional experience."}
                </p>
            </header>

            <div className="kh-expert-content">
                <div className="kh-expert-filters">
                    <DirectorySearch
                        key={search}
                        initialSearch={search}
                        onSearch={(value) => update("search", value)}
                        ar={ar}
                    />

                    <label>
                        {ar ? "التخصص" : "Specialization"}

                        <select
                            value={specialization}
                            onChange={(event) =>
                                update("specialization", event.target.value)
                            }
                            disabled={specs.isPending || specs.isError}
                        >
                            <option value="">
                                {ar ? "جميع التخصصات" : "All specializations"}
                            </option>

                            {(specs.data ?? []).map((spec) => (
                                <option key={spec.code} value={spec.code}>
                                    {localized(spec, "name", ar)}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label>
                        {ar ? "نوع الاستشارة" : "Consultation mode"}

                        <select
                            value={consultation}
                            onChange={(event) =>
                                update("consultation", event.target.value)
                            }
                        >
                            <option value="">{ar ? "الكل" : "All modes"}</option>
                            <option value="online">{ar ? "إلكترونية" : "Online"}</option>
                            <option value="field">{ar ? "ميدانية" : "Field"}</option>
                        </select>
                    </label>

                    <button
                        type="button"
                        className="kh-expert-reset"
                        onClick={() => setParams({})}
                    >
                        {ar ? "إعادة ضبط" : "Reset filters"}
                    </button>
                </div>

                {specs.isError && (
                    <p role="alert">
                        {ar
                            ? "تعذر تحميل التخصصات."
                            : "Specializations could not be loaded."}
                        {" "}
                        <button type="button" onClick={() => specs.refetch()}>
                            {ar ? "إعادة المحاولة" : "Retry"}
                        </button>
                    </p>
                )}

                {directory.isPending ? (
                    <div role="status" className="kh-expert-empty">
                        {ar ? "جاري تحميل الخبراء..." : "Loading experts..."}
                    </div>
                ) : directory.isError ? (
                    <div role="alert" className="kh-expert-empty">
                        <p>{ar ? "تعذر تحميل دليل الخبراء." : "Unable to load experts."}</p>

                        <button type="button" onClick={() => directory.refetch()}>
                            {ar ? "إعادة المحاولة" : "Try again"}
                        </button>
                    </div>
                ) : (
                    <>
                        <p role="status" className="kh-expert-count">
                            {directory.data?.total ?? 0}
                            {" "}
                            {ar ? "خبير" : "experts"}
                        </p>

                        {items.length === 0 ? (
                            <div className="kh-expert-empty">
                                <UserRound size={36} />
                                <h2>{ar ? "لا توجد نتائج" : "No experts found"}</h2>
                                <p>
                                    {ar
                                        ? "لا يوجد خبراء منشورون يطابقون معايير البحث حاليا."
                                        : "No published experts currently match your filters."}
                                </p>
                            </div>
                        ) : (
                            <div className="kh-expert-grid">
                                {items.map((expert) => (
                                    <ExpertCard
                                        key={expert.public_id}
                                        expert={expert}
                                        ar={ar}
                                    />
                                ))}
                            </div>
                        )}

                        {(lastPage > 1 || page > 1) && (
                            <nav
                                className="kh-expert-pagination"
                                aria-label={ar ? "صفحات النتائج" : "Result pages"}
                            >
                                <button
                                    type="button"
                                    disabled={page <= 1}
                                    onClick={() => update("page", page - 1)}
                                >
                                    {ar ? <ChevronRight size={18} /> : <ChevronLeft size={18} />}
                                    {ar ? "السابق" : "Previous"}
                                </button>

                                <span>{page} / {lastPage}</span>

                                <button
                                    type="button"
                                    disabled={page >= lastPage}
                                    onClick={() => update("page", page + 1)}
                                >
                                    {ar ? "التالي" : "Next"}
                                    {ar ? <ChevronLeft size={18} /> : <ChevronRight size={18} />}
                                </button>
                            </nav>
                        )}
                    </>
                )}

                <aside className="kh-expert-services">
                    <div>
                        <h2>{ar ? "هل تحتاج إلى خدمة زراعية؟" : "Need an agricultural service?"}</h2>

                        <p>
                            {ar
                                ? "استكشف الخدمات الزراعية المتاحة. طلب الخدمة لا يعني حجز خبير محدد."
                                : "Explore available agricultural services. A service request does not book a specific expert."}
                        </p>
                    </div>

                    <Link to="/agricultural-services">
                        {ar ? "استكشف الخدمات" : "Explore services"}
                    </Link>
                </aside>
            </div>
        </section>
    );
}