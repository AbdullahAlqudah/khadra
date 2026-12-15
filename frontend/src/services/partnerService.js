import api from "./api";
import authService from "./authService";
import initializeCsrf from "./csrfService";

export const partnerActivities = [
    {
        code: "supplier",
        ar: "مورد زراعي",
        en: "Agricultural Supplier",
    },
    {
        code: "nursery",
        ar: "مشتل",
        en: "Nursery",
    },
    {
        code: "service_provider",
        ar: "مقدم خدمات زراعية",
        en: "Agricultural Service Provider",
    },
    {
        code: "marketplace_seller",
        ar: "بائع في السوق الإلكتروني",
        en: "Marketplace Seller",
    },
    {
        code: "agricultural_expert",
        ar: "خبير زراعي",
        en: "Agricultural Expert",
    },
];

function activityPath(partnerId, activityId, profileType) {
    return [
        "/partners",
        encodeURIComponent(partnerId),
        "activities",
        encodeURIComponent(activityId),
        "profiles",
        encodeURIComponent(profileType),
    ].join("/");
}

export const partnerService = {
    register(payload) {
        return authService.registerPartner(payload);
    },

    async getActivityProfile(
        partnerId,
        activityId,
        profileType
    ) {
        const response = await api.get(
            activityPath(
                partnerId,
                activityId,
                profileType
            )
        );

        return response.data.data;
    },

    async updateActivityProfile(
        partnerId,
        activityId,
        profileType,
        payload
    ) {
        await initializeCsrf();

        const response = await api.patch(
            activityPath(
                partnerId,
                activityId,
                profileType
            ),
            payload
        );

        return response.data.data;
    },
};

export default partnerService;