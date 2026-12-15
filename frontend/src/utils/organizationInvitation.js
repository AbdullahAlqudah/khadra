export const invitationPath = "/organization-invitations/accept";

export function validInvitationToken(token) {
    return typeof token === "string" && /^[a-f0-9]{64}$/.test(token);
}

export function authenticatedDestination(state) {
    return validInvitationToken(state?.invitationToken)
        ? invitationPath
        : "/workspaces";
}
