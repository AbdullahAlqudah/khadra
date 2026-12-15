import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { erpOperationsService } from "../../services/erpOperationsService";
import {
  formatOperationalCount,
  formatOperationalRate,
  operationalHealth,
} from "../../utils/erpOperations";

export default function ErpOperationsPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");
  const locale = ar ? "ar-JO" : "en-JO";

  const query = useQuery({
    queryKey: ["erp-operations", userId],
    queryFn: erpOperationsService.inspect,
    enabled: Boolean(userId),
    gcTime: 300000,
    staleTime: 60000,
    retry: false,
    refetchOnWindowFocus: false,
  });

  if (!userId) return null;

  const report = query.data;
  const procurement = report?.procurement ?? {};
  const tracking = report?.tracking ?? {};

  const count = (value) =>
    formatOperationalCount(value, locale);

  const rate = (value) =>
    formatOperationalRate(value, locale);

  const cards = [
    [
      "Open purchase orders",
      "أوامر الشراء المفتوحة",
      count(procurement.open_orders),
    ],
    [
      "Overdue purchase orders",
      "أوامر الشراء المتأخرة",
      count(procurement.overdue_orders),
    ],
    [
      "Completed purchase orders",
      "أوامر الشراء المكتملة",
      count(procurement.completed_orders),
    ],
    [
      "Posted receipts",
      "سندات الاستلام المرحلة",
      count(procurement.posted_receipts),
    ],
    [
      "Acceptance rate",
      "نسبة قبول البضائع",
      rate(procurement.acceptance_rate),
    ],
    [
      "Rejection rate",
      "نسبة رفض البضائع",
      rate(procurement.rejection_rate),
    ],
    [
      "Stock tracking mismatches",
      "اختلافات تتبع المخزون",
      count(tracking.mixed_balances),
    ],
    [
      "Reservation tracking mismatches",
      "اختلافات تتبع الحجوزات",
      count(tracking.unallocated_balances),
    ],
  ];

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "جودة العمليات والمشتريات" : "Operations and procurement quality"}
        </h2>

        <button
          type="button"
          disabled={query.isFetching}
          onClick={() => query.refetch()}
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
          {ar ? "تعذر تحميل المؤشرات" : "Metrics unavailable"}
        </p>
      ) : (
        <>
          <p className="mt-3 text-sm text-gray-600">
            {ar
              ? "مؤشرات تراكمية على مستوى المنصة"
              : "Cumulative platform-wide metrics"}
          </p>

          {operationalHealth(report) === "attention_required" && (
            <p role="alert" className="mt-3 text-red-700">
              {ar
                ? "توجد اختلافات تتطلب مراجعة."
                : "Operational inconsistencies require review."}
            </p>
          )}

          <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            {cards.map(([en, arabic, value]) => (
              <article key={en} className="rounded-lg border p-4">
                <h3 className="text-sm text-gray-600">
                  {ar ? arabic : en}
                </h3>

                <p className="mt-2 text-2xl font-semibold">
                  {value}
                </p>
              </article>
            ))}
          </div>
        </>
      )}
    </section>
  );
}