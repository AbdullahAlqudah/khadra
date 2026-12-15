import api from "./api";

export const erpOperationsService = {
  async inspect() {
    const response = await api.get("/admin/erp/operations");
    return response.data.data;
  },
};