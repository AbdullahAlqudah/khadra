import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { subscriptionLifecycleService } from "../../services/subscriptionLifecycleService";
import { subscriptionMoney } from "../../utils/subscriptionLifecycle";

export default function SubscriptionFinancialPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");

  const query = useQuery({
    queryKey: ["subscription-financial-report", userId],
    queryFn: subscriptionLifecycleService.financialReport,
    enabled: Boolean(userId),
    gcTime: 0,
    retry: false,
    staleTime: 30000,
  });

  if (!userId) return null;

  const report = query.data;

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "التقرير المالي للاشتراكات" : "Subscription financial report"}
        </h2>

        <button
          type="button"
          className="rounded-lg border px-3 py-2"
          disabled={query.isFetching}
          onClick={() => query.refetch()}
        >
          {ar ? "تحديث" : "Refresh"}
        </button>
      </div>

      {query.isPending ? (
        <p role="status">{ar ? "جار التحميل..." : "Loading..."}</p>
      ) : query.isError ? (
        <p role="alert">{ar ? "تعذر تحميل التقرير" : "Report unavailable"}</p>
      ) : (
        <>
          <p className="mt-3 rounded-lg border p-3 text-sm">
            {ar
              ? "الطلبات المعلقة ليست إيرادات محصلة. الدفع الفعلي غير مربوط بعد."
              : "Pending requests are not collected revenue. Live payment integration is not available yet."}
          </p>

          <div className="mt-4 grid gap-3 sm:grid-cols-2">
            <article className="rounded-lg border p-4">
              <h3>{ar ? "الاشتراكات المجانية الفعالة" : "Active free subscriptions"}</h3>

              <p className="mt-2 text-2xl font-semibold">
                {report?.active_free_subscriptions ?? "—"}
              </p>
            </article>

            <article className="rounded-lg border p-4">
              <h3>{ar ? "سجلات مدفوعة تحتاج تحقق" : "Paid records requiring verification"}</h3>

              <p className="mt-2 text-2xl font-semibold">
                {report?.paid_active_records_requiring_verification ?? "—"}
              </p>
            </article>
          </div>

          <h3 className="mt-5 font-semibold">
            {ar ? "قيمة الطلبات المعلقة حسب العملة" : "Pending request value by currency"}
          </h3>

          {(report?.pending_paid_requests ?? []).map((row) => (
            <div
              key={`${row.currency}:${row.currency_decimals}`}
              className="mt-2 flex justify-between rounded-lg border p-3"
            >
              <span>{row.currency} · {row.request_count}</span>

              <strong>
                {subscriptionMoney(
                  row.requested_minor,
                  row.currency,
                  Number(row.currency_decimals)
                )}
              </strong>
            </div>
          ))}

          {report?.pending_paid_requests?.length === 0 && (
            <p className="mt-2 text-gray-500">
              {ar ? "لا توجد طلبات مدفوعة معلقة" : "No pending paid requests"}
            </p>
          )}
        </>
      )}
    </section>
  );
}