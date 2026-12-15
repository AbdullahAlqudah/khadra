import {
    hasBusinessAccountAccess,
    validWorkspaceType,
} from "./workspaceAccessRules";

export function accountNavigationPolicy(user, workspace) {
    const roles = Array.isArray(user?.roles)
        ? user.roles
        : [];

    const business = hasBusinessAccountAccess(roles);

    const partnerWorkspace =
        workspace?.type === "partner" && business;

    return {
        organizations: partnerWorkspace,
        verification: partnerWorkspace,
        partnerRegistration: partnerWorkspace,
        dashboard:
            workspace?.operational === true &&
            validWorkspaceType(workspace.type)
                ? `/${workspace.type}/dashboard`
                : "/workspaces",
    };
}

export function visibleAccountLinks(links, policy) {
    const restrictions = {
        "/account/organizations": "organizations",
        "/account/verification": "verification",
        "/account/partner": "partnerRegistration",
    };

    return links.filter(link => {
        const restriction = restrictions[link.to];

        return !restriction ||
            policy[restriction] === true;
    });
}