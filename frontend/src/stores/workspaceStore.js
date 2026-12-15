import { create } from "zustand";
import workspaceService from "../services/workspaceService";
import { normalizeApiError } from "../utils/apiErrors";

const workspaceTypes = [
    "customer",
    "partner",
    "employee",
    "admin",
];

const storageKey = "khadra.workspace.selection.v1";

let requestVersion = 0;
let pendingLoad = null;

function readSelection() {
    try {
        const value = JSON.parse(
            sessionStorage.getItem(storageKey) || "null"
        );

        return value &&
            typeof value.userId === "string" &&
            typeof value.key === "string"
            ? value
            : null;
    } catch {
        return null;
    }
}

function saveSelection(userId, key) {
    if (!userId || !key) return;

    try {
        sessionStorage.setItem(
            storageKey,
            JSON.stringify({ userId, key })
        );
    } catch {
        // Storage is optional.
    }
}

function removeSelection() {
    try {
        sessionStorage.removeItem(storageKey);
    } catch {
        // Storage is optional.
    }
}

export const useWorkspaceStore = create((set, get) => ({
    workspaces: [],
    activeWorkspace: null,
    ownerId: null,
    loading: false,
    error: null,

    async loadWorkspaces() {
        if (pendingLoad) return pendingLoad;

        const version = ++requestVersion;

        set({
            loading: true,
            error: null,
        });

        const task = (async () => {
            try {
                const data = await workspaceService.list();

                if (version !== requestVersion) {
                    return [];
                }

                const workspaces = (
                    Array.isArray(data?.workspaces)
                        ? data.workspaces
                        : []
                ).filter(workspace =>
                    workspace &&
                    typeof workspace.key === "string" &&
                    workspaceTypes.includes(workspace.type)
                );

                const previousKey =
                    get().activeWorkspace?.key;

                const activeWorkspace =
                    workspaces.find(
                        workspace => workspace.key === previousKey
                    ) ?? null;

                set({
                    workspaces,
                    activeWorkspace,
                    loading: false,
                });

                return workspaces;
            } catch (error) {
                if (version !== requestVersion) {
                    return [];
                }

                set({
                    loading: false,
                    error: normalizeApiError(error),
                    workspaces: [],
                    activeWorkspace: null,
                });

                throw error;
            }
        })();

        pendingLoad = task;

        try {
            return await task;
        } finally {
            if (pendingLoad === task) {
                pendingLoad = null;
            }
        }
    },

    async refreshForUser(userId) {
        if (!userId || get().ownerId !== userId) {
            return [];
        }

        requestVersion++;
        pendingLoad = null;

        return await get().loadWorkspaces();
    },

    async restore(userId) {
        if (!userId) return null;

        set({ ownerId: userId });

        const saved = readSelection();

        if (!saved || saved.userId !== userId) {
            removeSelection();
            return null;
        }

        try {
            const available = await get().loadWorkspaces();

            if (get().ownerId !== userId) {
                return null;
            }

            const candidate = available.find(
                item => item.key === saved.key
            );

            if (!candidate) {
                removeSelection();
                return null;
            }

            return await get().selectWorkspace(candidate.key);
        } catch {
            return null;
        }
    },

    async selectWorkspace(key) {
        const workspace = get().workspaces.find(
            item => item.key === key
        );

        if (!workspace) {
            throw new Error("Invalid workspace.");
        }

        const version = ++requestVersion;

        set({
            loading: true,
            error: null,
            activeWorkspace: null,
        });

        try {
            const verifiedWorkspace =
                await workspaceService.show(key);

            if (version !== requestVersion) {
                return null;
            }

            if (
                verifiedWorkspace?.key !== key ||
                verifiedWorkspace?.type !== workspace.type ||
                !workspaceTypes.includes(verifiedWorkspace?.type)
            ) {
                throw new Error("Invalid workspace response.");
            }

            set({
                activeWorkspace: verifiedWorkspace,
                loading: false,
            });

            saveSelection(get().ownerId, key);

            return verifiedWorkspace;
        } catch (error) {
            if (version === requestVersion) {
                removeSelection();

                set({
                    activeWorkspace: null,
                    loading: false,
                    error: normalizeApiError(error),
                });
            }

            throw error;
        }
    },

    clear() {
        requestVersion++;
        pendingLoad = null;
        removeSelection();

        set({
            workspaces: [],
            activeWorkspace: null,
            ownerId: null,
            loading: false,
            error: null,
        });
    },
}));

export default useWorkspaceStore;