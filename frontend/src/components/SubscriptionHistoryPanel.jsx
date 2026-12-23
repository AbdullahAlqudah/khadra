import { useRef, useState } from "react";
import PlanBenefits from "./PlanBenefits";
import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import { subscriptionLifecycleService } from "../services/subscriptionLifecycleService";
import {
  subscriptionLabel,
  canRenewSubscription,
  subscriptionMoney,
} from "../utils/subscriptionLifecycle";

export default function SubscriptionHistoryPanel({ userId }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");
  const client = useQueryClient();

  const [page, setPage] = useState(1);
  const [status, setStatus] = useState("");
  const requestKeys = useRef(new Map());
  const [renewing, setRenewing] = useState(null);
  const offer = useQuery({
    queryKey: ["renewal-offer", userId, renewing],
    queryFn: () => subscriptionLifecycleService.renewalOffer(renewing),
    enabled: Boolean(userId && renewing), gcTime: 0, retry: false, staleTime: 0,
  });

  const query = useQuery({
    queryKey: ["subscription-history", userId, page, status],
    queryFn: () => subscriptionLifecycleService.history(page, status),
    enabled: Boolean(userId),
    gcTime: 0,
    retry: false,
  });

  const renewal = useMutation({
    mutationFn: ({ publicId, revision }) => {
      const identity = `${userId}:${publicId}:${revision}`;

      if (!requestKeys.current.has(identity)) {
        requestKeys.current.set(identity, crypto.randomUUID());
      }

      return subscriptionLifecycleService.renew(
        publicId,
        requestKeys.current.get(identity), revision
      );
    },

    onError: error => {
      if (error?.response?.status === 409) offer.refetch();
    },
    onSuccess: async () => {
      setRenewing(null);
      await Promise.all([
        client.invalidateQueries({
          queryKey: ["subscription-history", userId],
        }),
        client.invalidateQueries({
          queryKey: ["subscription-entitlements", userId],
        }),
      ]);
    },
  });

  if (!userId) return null;

  const rows = query.data?.data ?? [];

  return (
    <section className="rounded-xl border bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-semibold">
          {ar ? "سجل الاشتراكات" : "Subscription history"}
        </h2>

        <button
          type="button"
          className="rounded-lg border px-3 py-2"
          disabled={query.isFetching || renewal.isPending}
          onClick={() => query.refetch()}
        >
          {ar ? "تحديث" : "Refresh"}
        </button>

        <select
          className="rounded-lg border p-2"
          aria-label={ar ? "حالة الاشتراك" : "Subscription status"}
          value={status}
          onChange={(event) => {
            setStatus(event.target.value);
            setPage(1);
          }}
        >
          <option value="">{ar ? "الكل" : "All"}</option>

          {["pending", "active", "cancelled", "expired"].map((item) => (
            <option key={item} value={item}>
              {subscriptionLabel(item, ar)}
            </option>
          ))}
        </select>
      </div>

      {renewal.isSuccess && (
        <p role="status" className="mt-3 text-green-700">
          {ar
            ? "تم إرسال طلب التجديد. الاشتراك بانتظار التفعيل."
            : "Renewal requested. Activation is pending."}
        </p>
      )}

      {renewal.isError && (
        <p role="alert" className="mt-3 text-red-700">
          {ar
            ? "تعذر طلب التجديد. تحقق من الاشتراكات المعلقة."
            : "Renewal unavailable. Check pending subscriptions."}
        </p>
      )}

      {query.isPending ? (
        <p role="status">{ar ? "جار التحميل..." : "Loading..."}</p>
      ) : query.isError ? (
        <p role="alert">
          {ar ? "تعذر تحميل الاشتراكات" : "Unable to load subscriptions"}
        </p>
      ) : rows.length === 0 ? (
        <p className="mt-4 text-gray-500">
          {ar ? "لا توجد اشتراكات" : "No subscriptions"}
        </p>
      ) : (
        <div className="mt-4 grid gap-3 md:grid-cols-2">
          {rows.map((record) => (
            <article
              key={record.public_id}
              className="rounded-xl border p-4"
            >
              <div className="flex justify-between gap-2">
                <h3 className="font-semibold">
                  {ar ? record.name_ar : record.name_en}
                </h3>

                <span className="rounded-full bg-gray-100 px-3 py-1 text-sm">
                  {subscriptionLabel(record.status, ar)}
                </span>
              </div>

              <p className="mt-3 text-lg font-semibold">
                {subscriptionMoney(
                  record.price_minor,
                  record.currency,
                  record.currency_decimals
                )}
              </p>

              <p className="mt-2 text-sm text-gray-600">
                {ar ? "الانتهاء: " : "Expires: "}
                {record.ends_at ?? "—"}
              </p>

              {canRenewSubscription(record) && (
                <button
                  type="button"
                  disabled={renewal.isPending}
                  className="mt-4 rounded-lg border px-4 py-2 disabled:opacity-50"
                  onClick={() => { renewal.reset(); setRenewing(record.public_id); }}
                >
                  {ar ? "مراجعة عرض التجديد" : "Review renewal offer"}
                </button>
              )}
              {renewing === record.public_id && (
                <div className="mt-3 space-y-3 rounded-lg border p-3">
                  {offer.isPending && <p role="status">{ar ? "جار تحميل العرض..." : "Loading offer..."}</p>}
                  {offer.isError && <p role="alert">{ar ? "عرض التجديد غير متاح." : "Renewal offer unavailable."}</p>}
                  {offer.isSuccess && (
                    <>
                      <p className="font-medium">{ar ? "السعر والمزايا الحالية للتجديد" : "Current renewal price and benefits"}</p>
                      <PlanBenefits plan={offer.data} ar={ar} showPrice />
                      <button type="button" className="account-primary" disabled={renewal.isPending || offer.isFetching}
                        onClick={() => renewal.mutate({ publicId: record.public_id, revision: offer.data.revision })}>
                        {ar ? "تأكيد طلب التجديد" : "Confirm renewal request"}
                      </button>
                    </>
                  )}
                  <button type="button" className="account-secondary" disabled={renewal.isPending} onClick={() => setRenewing(null)}>{ar ? "إغلاق" : "Close"}</button>
                </div>
              )}
            </article>
          ))}
        </div>
      )}

      <div className="mt-4 flex items-center justify-between">
        <button
          type="button"
          disabled={page <= 1 || query.isFetching}
          onClick={() => setPage((current) => current - 1)}
        >
          {ar ? "السابق" : "Previous"}
        </button>

        <span>{page} / {query.data?.meta?.last_page ?? 1}</span>

        <button
          type="button"
          disabled={
            query.isFetching
            || page >= (query.data?.meta?.last_page ?? 1)
          }
          onClick={() => setPage((current) => current + 1)}
        >
          {ar ? "التالي" : "Next"}
        </button>
      </div>
    </section>
  );
}