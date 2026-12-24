import { hasControlCharacters } from "./controlCharacters.js";

const workspaceTypes = [
    "customer",
    "partner",
    "employee",
    "admin",
];

export function validWorkspaceType(type) {
    return workspaceTypes.includes(type);
}

export function safeWorkspaceReturn(value, type) {
    if (!validWorkspaceType(type)) {
        return null;
    }

    if (
        typeof value !== "string" ||
        !value.startsWith(`/${type}/`) ||
        (hasControlCharacters(value, true) || value.includes("\\") || value.includes("%"))
    ) {
        return null;
    }

    const pathname = value.split(/[?#]/, 1)[0];

    if (
        pathname.includes("//") ||
        pathname.split("/").some(
            segment => segment === "." || segment === ".."
        )
    ) {
        return null;
    }

    return value;
}

export function workspaceDestination(workspace, returnTo) {
    if (!workspace || !validWorkspaceType(workspace.type)) {
        return "/workspaces";
    }

    if (
        workspace.type === "admin" &&
        workspace.operational !== true
    ) {
        return "/account/security";
    }

    return safeWorkspaceReturn(
        returnTo,
        workspace.type
    ) || `/${workspace.type}/dashboard`;
}

export function hasBusinessAccountAccess(roles) {
    if (!Array.isArray(roles)) {
        return false;
    }

    return roles.some(role =>
        ["partner", "agricultural_expert"].includes(role)
    );
}

export function canContinuePartnerOnboarding(roles, workspaces) {
    return hasBusinessAccountAccess(roles) &&
        !roles.some(role => ["admin", "super_admin", "employee"].includes(role)) &&
        Array.isArray(workspaces) &&
        !workspaces.some(workspace => workspace?.type === "partner");
}

export function verifiedWorkspace(candidate, selected) {
    return Boolean(
        candidate &&
        selected &&
        validWorkspaceType(candidate.type) &&
        selected.key === candidate.key &&
        selected.type === candidate.type &&
        selected.operational === true
    );
}