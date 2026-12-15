import api from "./api";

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

  async renew(publicId, requestKey) {
    const response = await api.post(
      `/my-operations/subscriptions/${publicId}/renew`,
      { request_key: requestKey }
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