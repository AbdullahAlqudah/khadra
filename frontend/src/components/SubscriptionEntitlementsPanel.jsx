import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { monetizationService } from "../services/monetizationService";
import { formatMetric } from "../utils/monetization";

export default function SubscriptionEntitlementsPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");

  const query = useQuery({
    queryKey: ["subscription-entitlements", userId],
    queryFn: monetizationService.entitlements,
    enabled: Boolean(userId),
    gcTime: 0,
    staleTime: 0,
    retry: false,
  });

  if (!userId) return null;

  const report = query.data;

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "مميزات اشتراكك" : "Your subscription benefits"}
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
          {ar ? "تعذر تحميل الاشتراك" : "Subscription unavailable"}
        </p>
      ) : report?.conflict ? (
        <p role="alert">
          {ar ? "توجد مشكلة في الاشتراك. تواصل مع الدعم." : "Subscription conflict. Contact support."}
        </p>
      ) : report?.active !== true ? (
        <p className="mt-4 text-gray-600">
          {ar ? "لا يوجد اشتراك فعال حاليا" : "No active subscription"}
        </p>
      ) : (
        <div className="mt-4 space-y-3">
          <p className="font-medium text-green-700">
            {ar ? "اشتراك فعال" : "Active subscription"}
          </p>

          <p>
            {ar ? "تاريخ الانتهاء: " : "Expires: "}
            {report.subscription?.ends_at ?? "—"}
          </p>

          {Object.entries(report.features ?? {}).map(([code, limit]) => (
            <div
              key={code}
              className="flex justify-between rounded-lg border p-3"
            >
              <span>{code}</span>

              <strong>
                {limit === null
                  ? (ar ? "غير محدود" : "Unlimited")
                  : formatMetric(limit, ar ? "ar-JO" : "en-JO")}
              </strong>
            </div>
          ))}
        </div>
      )}
    </section>
  );
}