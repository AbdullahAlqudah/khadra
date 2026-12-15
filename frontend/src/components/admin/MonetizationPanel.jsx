import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { monetizationService } from "../../services/monetizationService";
import { formatMetric } from "../../utils/monetization";

const metrics = [
  ["commission_policies", "Commission policies", "سياسات العمولات"],
  ["active_founding_windows", "Active founding windows", "فترات الإعفاء السارية"],
  ["active_plans", "Active plans", "الباقات الفعالة"],
  ["active_subscriptions", "Active subscriptions", "الاشتراكات الفعالة"],
  ["pending_subscriptions", "Pending subscriptions", "الاشتراكات المعلقة"],
  ["elapsed_active_records", "Elapsed subscription records", "سجلات الاشتراك المنتهية"],
];

export default function MonetizationPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");

  const query = useQuery({
    queryKey: ["monetization-integrity", userId],
    queryFn: monetizationService.integrity,
    enabled: Boolean(userId),
    gcTime: 300000,
    staleTime: 60000,
    retry: false,
    refetchOnWindowFocus: false,
  });

  if (!userId) return null;

  const report = query.data;

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "الاشتراكات والعمولات" : "Subscriptions and commissions"}
        </h2>

        <button
          type="button"
          disabled={query.isFetching}
          onClick={() => query.refetch()}
          className="rounded-lg border px-3 py-2"
        >
          {ar ? "تحديث" : "Refresh"}
        </button>
      </div>

      {query.isPending ? (
        <p role="status">
          {ar ? "جار التحميل..." : "Loading..."}
        </p>
      ) : query.isError ? (
        <p role="alert">
          {ar ? "تعذر تحميل المؤشرات" : "Metrics unavailable"}
        </p>
      ) : (
        <>
          {report?.healthy === false && (
            <p role="alert" className="mt-3 text-red-700">
              {ar ? "توجد مخالفات تحتاج مراجعة" : "Integrity violations require review"}
            </p>
          )}

          <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            {metrics.map(([key, en, arabic]) => (
              <article key={key} className="rounded-lg border p-4">
                <h3 className="text-sm text-gray-600">
                  {ar ? arabic : en}
                </h3>

                <p className="mt-2 text-2xl font-semibold">
                  {formatMetric(
                    report?.metrics?.[key],
                    ar ? "ar-JO" : "en-JO"
                  )}
                </p>
              </article>
            ))}
          </div>

          {(report?.violations ?? []).map((item) => (
            <p key={item.type} className="mt-2 text-sm text-red-700">
              {item.type}: {item.count}
            </p>
          ))}
        </>
      )}
    </section>
  );
}