import api from "./api";

export const monetizationService = {
  async entitlements() {
    const response = await api.get(
      "/my-operations/entitlements"
    );

    return response.data.data;
  },

  async integrity() {
    const response = await api.get(
      "/admin/finance/monetization-integrity"
    );

    return response.data.data;
  },
};