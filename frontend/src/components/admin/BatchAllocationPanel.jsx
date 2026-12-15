import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { batchAllocationService } from "../../services/batchAllocationService";
import { allocationHealth } from "../../utils/batchAllocation";

export default function BatchAllocationPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");

  const query = useQuery({
    queryKey: ["batch-allocation-monitor", userId],
    queryFn: batchAllocationService.inspect,
    enabled: Boolean(userId),
    gcTime: 300000,
    staleTime: 60000,
    retry: false,
    refetchOnWindowFocus: false,
  });

  if (!userId) {
    return null;
  }

  const health = allocationHealth(query.data);

  const healthLabels = {
    healthy: ar ? "سليم" : "Healthy",
    warning: ar ? "يحتاج مراجعة" : "Review required",
    attention_required: ar ? "خلل في البيانات" : "Integrity issue",
    unknown: ar ? "غير معروف" : "Unknown",
  };

  const metrics = [
    ["allocations", "All allocations", "جميع التخصيصات"],
    ["held_allocations", "Reserved", "المحجوزة"],
    ["consumed_allocations", "Consumed", "المصروفة"],
    ["released_allocations", "Released", "المحررة"],
    ["expired_allocations", "Expired", "المنتهية"],
  ];

  const warningLabels = {
    unallocated_tracked_reservations: ar
      ? "حجوزات دون تخصيص دفعات"
      : "Tracked reservations without allocations",
    expired_held_allocations: ar
      ? "تخصيصات محجوزة منتهية الصلاحية"
      : "Expired held allocations",
    unavailable_held_allocations: ar
      ? "تخصيصات لدفعات غير متاحة"
      : "Unavailable held allocations",
  };

  return (
    <section className="rounded-xl border border-gray-200 bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-semibold text-gray-900">
            {ar ? "مراقبة تخصيص دفعات المخزون" : "Batch allocation monitor"}
          </h2>

          <p className="mt-1 text-sm text-gray-500">
            {ar
              ? "مراقبة سلامة الحجوزات والصرف والصلاحية"
              : "Reservation, consumption and expiry integrity"}
          </p>
        </div>

        <button
          type="button"
          disabled={query.isFetching}
          onClick={() => query.refetch()}
          className="rounded-lg border px-4 py-2 text-sm disabled:opacity-50"
        >
          {ar ? "تحديث" : "Refresh"}
        </button>
      </div>

      {query.isPending ? (
        <p className="mt-4 text-sm" role="status">
          {ar ? "جار تحميل البيانات..." : "Loading data..."}
        </p>
      ) : query.isError ? (
        <p className="mt-4 text-sm text-red-700" role="alert">
          {ar ? "تعذر تحميل التقرير." : "Unable to load the report."}
        </p>
      ) : (
        <>
          <p className="mt-4 font-medium" role="status">
            {healthLabels[health]}
          </p>

          <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            {metrics.map(([key, en, arabic]) => (
              <div key={key} className="rounded-lg border p-3">
                <p className="text-sm text-gray-500">
                  {ar ? arabic : en}
                </p>

                <p className="mt-2 text-xl font-semibold">
                  {query.data?.counts?.[key] ?? "—"}
                </p>
              </div>
            ))}
          </div>

          {Object.entries(query.data?.warnings ?? {})
            .filter(([, value]) => value > 0)
            .map(([key, value]) => (
              <p key={key} className="mt-3 text-sm text-amber-700">
                {warningLabels[key] ?? key}: {value}
              </p>
            ))}

          {(query.data?.violations ?? []).map((violation, index) => (
            <p
              key={`${violation.type}-${index}`}
              className="mt-3 text-sm text-red-700"
            >
              {violation.type}: {violation.count}
            </p>
          ))}

          <p className="mt-4 text-xs text-gray-500">
            {ar ? "آخر فحص: " : "Last checked: "}
            {query.data?.checked_at
              ? new Date(query.data.checked_at).toLocaleString(
                  ar ? "ar-JO" : "en-GB",
                  { timeZone: "Asia/Amman" }
                )
              : "—"}
          </p>
        </>
      )}
    </section>
  );
}