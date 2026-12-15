import api from "./api";
import { initializeCsrf } from "./csrfService";

export const expertPublicationService = {
    async updatePublication(isPublic) {
        await initializeCsrf();

        const response = await api.patch(
            "/expert-profile/publication",
            {
                is_public: Boolean(isPublic),
            }
        );

        return response.data.data;
    },
};

export default expertPublicationService;