import api from "./api";

export const erpReadinessService = {
  async inspect() {
    const response = await api.get("/admin/erp/readiness");
    return response.data.data;
  },
};