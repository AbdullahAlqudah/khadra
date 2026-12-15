import api from "./api";

export const workforceIntegrityService = {
  async inspect() {
    const response = await api.get(
      "/admin/workforce/integrity"
    );

    return response.data.data;
  },
};