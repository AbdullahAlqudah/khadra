import api from "./api";
import { initializeCsrf } from "./csrfService";

export const subscriptionLifecycleService = {
  async history(page = 1, status = "") {
    const response = await api.get(
      "/my-operations/subscription-history",
      {
        params: {
          page,
          ...(status ? { status } : {}),
        },
      }
    );

    return response.data;
  },

  async renewalOffer(publicId) {
    return (await api.get(`/my-operations/subscriptions/${publicId}/renewal-offer`)).data.data;
  },

  async renew(publicId, requestKey, revision) {
    await initializeCsrf();
    const response = await api.post(
      `/my-operations/subscriptions/${publicId}/renew`,
      { request_key: requestKey, plan_revision: revision }
    );

    return response.data.data;
  },

  async financialReport() {
    const response = await api.get(
      "/admin/finance/subscription-report"
    );

    return response.data.data;
  },
};