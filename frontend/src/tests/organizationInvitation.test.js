import { describe, expect, it } from "vitest";
import {
    authenticatedDestination,
    invitationPath,
    validInvitationToken,
} from "../utils/organizationInvitation";

describe("organization invitation navigation", () => {
    it("resumes a pending invitation after authentication", () => {
        expect(authenticatedDestination({ invitationToken: "a".repeat(64) })).toBe(invitationPath);
    });

    it("defaults to workspace selection without a valid invitation token", () => {
        expect(authenticatedDestination()).toBe("/workspaces");
        expect(authenticatedDestination({ invitationToken: "https://example.test/" })).toBe("/workspaces");
        expect(validInvitationToken("a".repeat(63))).toBe(false);
    });
});
