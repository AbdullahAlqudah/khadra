import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { erpReadinessService } from "../../services/erpReadinessService";

const moduleNames = {
  inventory: ["Inventory", "المخزون"],
  batch_allocations: ["Batch allocations", "تخصيص الدفعات"],
  workforce: ["Workforce", "الموظفون"],
  commerce_finance: ["Commerce finance", "المالية والتجارة"],
};

export default function ErpReadinessPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");

  const query = useQuery({
    queryKey: ["erp-readiness", userId],
    queryFn: erpReadinessService.inspect,
    enabled: Boolean(userId),
    retry: false,
    gcTime: 300000,
    staleTime: 60000,
    refetchOnWindowFocus: false,
  });

  if (!userId) return null;

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "سلامة أنظمة ERP" : "ERP integrity"}
        </h2>

        <button
          type="button"
          onClick={() => query.refetch()}
          disabled={query.isFetching}
          className="rounded-lg border px-4 py-2"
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
        <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          {Object.entries(query.data?.modules ?? {}).map(
            ([name, module]) => (
              <article key={name} className="rounded-lg border p-4">
                <h3 className="font-medium">
                  {moduleNames[name]?.[ar ? 1 : 0] ?? name}
                </h3>

                <p className={`mt-2 text-sm ${
                  !module.healthy
                    ? "text-red-700"
                    : module.warning_count > 0
                      ? "text-amber-700"
                      : "text-green-700"
                }`}>
                  {!module.healthy
                    ? (ar ? "خلل" : "Integrity issue")
                    : module.warning_count > 0
                      ? (ar ? "يحتاج مراجعة" : "Review required")
                      : (ar ? "سليم" : "Healthy")}
                </p>

                <p className="mt-2 text-sm">
                  {ar ? "أنواع المخالفات" : "Violation types"}:
                  {" "}{module.violation_types}
                </p>

                <p className="text-sm">
                  {ar ? "التحذيرات" : "Warnings"}:
                  {" "}{module.warning_count}
                </p>
              </article>
            )
          )}
        </div>
      )}
    </section>
  );
}