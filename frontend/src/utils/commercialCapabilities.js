import { roleOperationModes, roleOperationAnchor } from "./roleOperationsExperience";

export function commercialCapabilities(workspace, canManage) {
    if (workspace?.type !== "partner") return [];

    const activities = Array.isArray(workspace.activities)
        ? workspace.activities
        : [];

    const modes = roleOperationModes(workspace, canManage);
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
                { key: "nurseryInventory", mode: "nursery", section: "stock" },
                { key: "production", mode: "nursery", section: "batches" },
            ],
        },
        {
            code: "service_provider",
            features: [
                { key: "services", mode: "services", section: "requests" },
                { key: "bookings", mode: "services", section: "appointments" },
            ],
        },
        {
            code: "agricultural_expert",
            features: [
                { key: "consultations", individualOnly: true, path: "/partner/dashboard#kh-expert-profile" },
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
            const path = feature.mode
                ? (modes.includes(feature.mode)
                    ? "/partner/dashboard#" + roleOperationAnchor(feature.mode) + "-" + feature.section
                    : undefined)
                : feature.individualOnly && workspace.owner_type !== "individual"
                    ? undefined : feature.path;
            let reason = null;

            if (!canManage) {
                reason = "permission";
            } else if (workspace.operational !== true) {
                reason = "workspace";
            } else if (!operational) {
                reason = "activity";
            } else if (!path) {
                reason = feature.mode ? "organizationScope"
                    : feature.individualOnly ? "individualScope" : "unavailable";
            }

            return {
                ...feature,
                path,
                activity: definition.code,
                enabled: reason === null,
                reason,
            };
        });
    });
}