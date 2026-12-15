import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import api from "../../services/api";

const labels = {
  pending_compensations: [
    "Pending compensations",
    "التعويضات بانتظار الموافقة",
  ],
  pending_attendance: [
    "Pending attendance",
    "سجلات الدوام المعلقة",
  ],
  open_attendance: [
    "Open attendance",
    "سجلات الدوام المفتوحة",
  ],
  draft_work_logs: [
    "Draft work logs",
    "مسودات سجلات العمل",
  ],
};

export default function WorkforceIntegrityPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");

  const query = useQuery({
    queryKey: ["workforce-integrity", userId],
    queryFn: async () => {
      const response = await api.get("/admin/workforce/integrity");
      return response.data.data;
    },
    enabled: Boolean(userId),
    gcTime: 300000,
    staleTime: 60000,
    retry: false,
    refetchOnWindowFocus: false,
  });

  if (!userId) return null;

  const report = query.data;
  const metrics = report?.metrics ?? {};

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "مراقبة الموارد البشرية" : "Workforce monitoring"}
        </h2>

        <button
          type="button"
          disabled={query.isFetching}
          onClick={() => query.refetch()}
          className="rounded-lg border px-4 py-2 disabled:opacity-50"
        >
          {ar ? "تحديث" : "Refresh"}
        </button>
      </div>

      {query.isPending ? (
        <p role="status" className="mt-4">
          {ar ? "جار التحميل..." : "Loading..."}
        </p>
      ) : query.isError ? (
        <p role="alert" className="mt-4 text-red-700">
          {ar ? "تعذر تحميل التقرير" : "Report unavailable"}
        </p>
      ) : (
        <>
          <p
            role="status"
            className={`mt-4 font-medium ${
              report?.healthy === true
                ? "text-green-700"
                : "text-red-700"
            }`}
          >
            {report?.healthy === true
              ? (ar ? "الفحوصات سليمة" : "Integrity checks passed")
              : (ar ? "يحتاج مراجعة" : "Review required")}
          </p>

          <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            {Object.entries(labels).map(([key, label]) => (
              <article key={key} className="rounded-lg border p-4">
                <h3 className="text-sm text-gray-600">
                  {label[ar ? 1 : 0]}
                </h3>

                <p className="mt-2 text-2xl font-semibold">
                  {Number.isSafeInteger(metrics[key])
                    ? metrics[key]
                    : "—"}
                </p>
              </article>
            ))}
          </div>

          {(report?.violations ?? []).map((item, index) => (
            <p
              key={`${item.type}-${index}`}
              className="mt-3 text-sm text-red-700"
            >
              {item.type}: {item.count}
            </p>
          ))}
        </>
      )}
    </section>
  );
}