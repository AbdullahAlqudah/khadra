import api from "./api";
import { initializeCsrf } from "./csrfService";

export async function registerBusiness(data) {
    await initializeCsrf();

    const response = await api.post(
        "/auth/register/business",
        data
    );

    return response.data;
}