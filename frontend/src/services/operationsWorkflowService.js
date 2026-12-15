import api from "./api";
import { initializeCsrf } from "./csrfService";

const operationsWorkflowService = {
    async availability(publicId, startsOn, endsOn) {
        const response = await api.get(
            `/my-operations/equipment/${publicId}/availability`,
            {
                params: {
                    starts_on: startsOn,
                    ends_on: endsOn,
                },
            }
        );

        return response.data.data;
    },

    async cancelRental(publicId) {
        await initializeCsrf();

        const response = await api.post(
            `/my-operations/rentals/${publicId}/cancel`
        );

        return response.data.data;
    },

    async audit() {
        const response = await api.get(
            "/admin/erp/workflow-audit"
        );

        return response.data.data;
    },

    async deliveryHistory(publicId, page = 1) {
        const response = await api.get(
            `/admin/operations/deliveries/${publicId}/history`,
            { params: { page } }
        );

        return response.data;
    },
};

export default operationsWorkflowService;