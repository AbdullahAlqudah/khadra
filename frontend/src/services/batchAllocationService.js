import api from "./api";

export const batchAllocationService = {
  async inspect() {
    const response = await api.get(
      "/admin/inventory/batch-allocations"
    );

    return response.data.data;
  },
};