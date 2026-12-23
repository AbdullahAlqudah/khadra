import { useEffect, useState } from "react";
import { useQuery, useQueryClient, useMutation } from "@tanstack/react-query";
import api from "../../services/api";
import { initializeCsrf } from "../../services/csrfService";
import "../../styles/catalog-media.css";

const empty = { alt_ar: "", alt_en: "", credit: "", rights: "" };

function Preview({ base, row, ar }) {
    const [src, setSrc] = useState("");
    const [failed, setFailed] = useState(false);
    useEffect(() => {
        let active = true;
        let url;
        const controller = new AbortController();
        api.get(`${base}/${row.public_id}/preview`, {
            responseType: "blob", signal: controller.signal,
        }).then(({ data }) => {
            if (!active) return;
            url = URL.createObjectURL(data);
            setSrc(url);
        }).catch(() => { if (active) setFailed(true); });
        return () => {
            active = false;
            controller.abort();
            if (url) URL.revokeObjectURL(url);
        };
    }, [base, row.public_id]);
    return src ? <img src={src} alt={ar ? row.alt_ar : row.alt_en} />
        : <span>{failed ? (ar ? "تعذرت المعاينة" : "Preview unavailable") : (ar ? "تحميل الصورة..." : "Loading image...")}</span>;
}

export default function CatalogImageManager({ kind, owner, ar }) {
    const t = (a, e) => ar ? a : e;
    const client = useQueryClient();
    const base = `/admin/catalog-media/${kind}/${owner}`;
    const key = ["catalog-media", kind, owner];
    const [file, setFile] = useState(null);
    const [fields, setFields] = useState(empty);
    const [confirmation, setConfirmation] = useState(null);
    const [error, setError] = useState("");
    const [notice, setNotice] = useState("");
    const [inputVersion, setInputVersion] = useState(0);

    const query = useQuery({
        queryKey: key,
        queryFn: async () => (await api.get(base)).data.data,
        retry: false,
    });
    const mutation = useMutation({
        mutationFn: async action => {
            await initializeCsrf();
            return action();
        },
        onSuccess: () => {
            setError("");
            setNotice(t("تم حفظ التغيير.", "Change saved."));
            setConfirmation(null);
            client.invalidateQueries({ queryKey: key });
            client.invalidateQueries({ queryKey: ["public-catalog"] });
            client.invalidateQueries({ queryKey: ["plant-encyclopedia"] });
            client.invalidateQueries({ queryKey: ["plant-encyclopedia-detail"] });
        },
        onError: exception => {
            const data = exception.response?.data;
            setError(Object.values(data?.errors || {}).flat().join(" | ") || data?.message || t("تعذر الحفظ.", "Could not save."));
        },
    });
    const rows = query.data || [];
    const execute = action => {
        setError("");
        setNotice("");
        mutation.mutate(action);
    };
    const change = (row, action) => execute(() => api.patch(`${base}/${row.public_id}`, {
        action, confirmed: action === "publish" && confirmation === row.public_id,
    }));
    const upload = event => {
        event.preventDefault();
        if (!file || mutation.isPending) return;
        if (file.size > 5 * 1024 * 1024) {
            setError(t("حجم الصورة أكبر من 5 ميغابايت.", "Image exceeds 5 MB."));
            return;
        }
        const body = new FormData();
        body.append("image", file);
        Object.entries(fields).forEach(([name, value]) => body.append(name, value));
        execute(async () => {
            await api.post(base, body);
            setFields(empty);
            setFile(null);
            setInputVersion(value => value + 1);
        });
    };

    return (
        <section className="kh-media-manager account-panel" dir={ar ? "rtl" : "ltr"}>
            <header><h2>{t("صور ومعرض", "Images & gallery")}</h2>
                <p>{t("ترفع الصور كمسودات. راجع تطابقها مع السجل وحقوق استخدامها قبل النشر.", "Uploads start as drafts. Review identity and usage rights before publishing.")}</p>
            </header>
            {query.isPending && <p>{t("جاري التحميل...", "Loading...")}</p>}
            {query.isError && <p role="alert">{t("تعذر تحميل الصور أو لا تملك الصلاحية.", "Could not load images or access is restricted.")} <button type="button" onClick={() => query.refetch()}>{t("إعادة المحاولة", "Retry")}</button></p>}
            {query.isSuccess && (
                <>
                    <form className="kh-media-form" onSubmit={upload}>
                        <label>{t("الصورة (JPEG, PNG, WebP — 5 MB)", "Image (JPEG, PNG, WebP — 5 MB)")}
                            <input key={inputVersion} type="file" accept="image/jpeg,image/png,image/webp"
                                required disabled={mutation.isPending || rows.length >= 20}
                                onChange={event => setFile(event.target.files?.[0] || null)} />
                        </label>
                        {[
                            ["alt_ar", t("وصف بديل بالعربية", "Arabic alt text"), 200],
                            ["alt_en", t("وصف بديل بالإنجليزية", "English alt text"), 200],
                            ["credit", t("المصدر أو المصور", "Source or photographer"), 250],
                            ["rights", t("الترخيص أو إثبات الملكية", "License or ownership evidence"), 250],
                        ].map(([name, label, max]) => (
                            <label key={name}>{label}
                                <input required maxLength={max} value={fields[name]} disabled={mutation.isPending}
                                    onChange={event => setFields(prev => ({ ...prev, [name]: event.target.value }))} />
                            </label>
                        ))}
                        <button className="account-primary" disabled={mutation.isPending || !file || rows.length >= 20}>
                            {mutation.isPending ? t("جاري الحفظ...", "Saving...") : t("رفع كمسودة", "Upload draft")}
                        </button>
                    </form>
                    {rows.length === 0 && <p>{t("لا توجد صور بعد.", "No images yet.")}</p>}
                    <div className="kh-media-admin-list">
                        {rows.map(row => (
                            <article key={row.public_id}>
                                <Preview base={base} row={row} ar={ar} />
                                <strong>{ar ? row.alt_ar : row.alt_en}</strong>
                                <small>{row.credit} · {row.rights}</small>
                                <span>{({ draft: t("مسودة", "Draft"), published: t("منشورة", "Published"), hidden: t("مخفية", "Hidden") })[row.status]}{row.is_primary ? t(" · الغلاف", " · Cover") : ""}</span>
                                {row.status !== "published" && (
                                    <>
                                        <label className="kh-media-confirm">
                                            <input type="checkbox" checked={confirmation === row.public_id}
                                                onChange={event => setConfirmation(event.target.checked ? row.public_id : null)} />
                                            {t("أؤكد صحة الصورة وحقوق نشرها.", "I confirm the image identity and publication rights.")}
                                        </label>
                                        <button type="button" className="account-primary"
                                            disabled={mutation.isPending || confirmation !== row.public_id}
                                            onClick={() => change(row, "publish")}>{t("نشر الصورة", "Publish image")}</button>
                                    </>
                                )}
                                {row.status === "published" && (
                                    <>
                                        <button type="button" className="account-secondary" disabled={mutation.isPending || row.is_primary}
                                            onClick={() => change(row, "cover")}>{t("تعيين كغلاف", "Set as cover")}</button>
                                        <button type="button" className="account-secondary" disabled={mutation.isPending}
                                            onClick={() => change(row, "hide")}>{t("إخفاء الصورة", "Hide image")}</button>
                                    </>
                                )}
                            </article>
                        ))}
                    </div>
                    <small>{rows.length}/20 {t("صور محفوظة", "stored images")}</small>
                </>
            )}
            {error && <p role="alert">{error}</p>}
            {notice && <p role="status">{notice}</p>}
        </section>
    );
}
