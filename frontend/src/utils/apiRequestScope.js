// The configured API origin is trusted application configuration. Individual
// requests must not override it or turn a cookie/CSRF request into an external URL.
export function assertApiRequestTarget(config, expectedBaseURL) {
    const url = config?.url;
    const reject = () => {
        const error = new Error("Request outside the configured API is not allowed.");
        error.code = "ERR_KHADRA_REQUEST_SCOPE";
        throw error;
    };
    if (
        config?.baseURL !== expectedBaseURL ||
        typeof url !== "string" ||
        !url ||
        url !== url.trim() ||
        /^[a-z][a-z\d+.-]*:/i.test(url) ||
        url.startsWith("//") ||
        url.includes("\\") ||
        [...url].some(char => char.charCodeAt(0) < 32 || char.charCodeAt(0) === 127)
    ) reject();

    let path;
    try {
        path = decodeURIComponent(url.split(/[?#]/, 1)[0]);
    } catch {
        reject();
    }
    if (
        !path ||
        path.includes("\\") ||
        path.startsWith("//") ||
        path.split("/").some(segment => segment === "." || segment === "..")
    ) reject();
    return config;
}

export function captureRequestScope(auth, workspace) {
    if (auth.status !== "authenticated" || !auth.user) return null;
    return { user: auth.user, workspace: workspace ?? null };
}

export function sameRequestSession(scope, auth) {
    return scope !== null && scope !== undefined &&
        auth.status === "authenticated" && auth.user === scope.user;
}

export function sameRequestScope(scope, auth, workspace) {
    return sameRequestSession(scope, auth) &&
        scope.workspace === (workspace ?? null);
}

// Authentication and workspace-selection requests intentionally change scope.
// Only old reads are discarded: an already-submitted mutation may have succeeded.
export function isScopedRead(config) {
    const method = String(config?.method ?? "get").toLowerCase();
    const path = String(config?.url ?? "").split(/[?#]/, 1)[0];
    return ["get", "head"].includes(method) &&
        !/^\/?(?:auth|workspaces)(?:\/|$)/.test(path);
}

export function staleRead(config, scope, auth, workspace) {
    return Boolean(scope && isScopedRead(config) &&
        !sameRequestScope(scope, auth, workspace));
}

// One controller per active authenticated scope, not one per request.
// Existing caller-supplied signals remain untouched.
export function createScopedReadCancellation() {
    let active = null;
    return {
        signalFor(config, scope, auth, workspace) {
            if (config.signal || !scope || !isScopedRead(config)) return config.signal;
            this.cancelObsolete(auth, workspace);
            if (!sameRequestScope(scope, auth, workspace)) {
                const obsolete = new AbortController();
                obsolete.abort();
                return obsolete.signal;
            }
            if (!active) active = { scope, controller: new AbortController() };
            return active.controller.signal;
        },
        cancelObsolete(auth, workspace) {
            if (active && !sameRequestScope(active.scope, auth, workspace)) {
                active.controller.abort();
                active = null;
            }
        },
    };
}
