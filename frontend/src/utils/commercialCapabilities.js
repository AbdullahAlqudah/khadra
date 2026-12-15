export function commercialCapabilities(workspace, canManage) {
    if (workspace?.type !== "partner") return [];

    const activities = Array.isArray(workspace.activities)
        ? workspace.activities
        : [];

    const definitions = [
        {
            code: "marketplace_seller",
            features: [
                { key: "listings", path: "/partner/listings" },
                { key: "orders", path: "/partner/fulfillment" },
                { key: "returns", path: "/partner/returns" },
                { key: "settlements", path: "/partner/settlements" },
            ],
        },
        {
            code: "supplier",
            features: [
                { key: "supplierProducts", path: "/partner/dashboard#supplier-management" },
                { key: "quotations" },
                { key: "purchaseOrders", path: "/partner/dashboard#supplier-management" },
            ],
        },
        {
            code: "nursery",
            features: [
                { key: "nurseryInventory" },
                { key: "production" },
            ],
        },
        {
            code: "service_provider",
            features: [
                { key: "services" },
                { key: "bookings" },
            ],
        },
        {
            code: "agricultural_expert",
            features: [
                { key: "consultations" },
            ],
        },
    ];

    return definitions.flatMap(definition => {
        const matches = activities.filter(
            activity => activity.code === definition.code
        );

        if (!matches.length) return [];

        const operational = matches.some(
            activity => activity.operational === true
        );

        return definition.features.map(feature => {
            let reason = null;

            if (!canManage) {
                reason = "permission";
            } else if (workspace.operational !== true) {
                reason = "workspace";
            } else if (!operational) {
                reason = "activity";
            } else if (!feature.path) {
                reason = "unavailable";
            }

            return {
                ...feature,
                activity: definition.code,
                enabled: reason === null,
                reason,
            };
        });
    });
}