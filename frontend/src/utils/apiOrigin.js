// "/" is an explicit production build setting; local defaults stay unchanged.
export function resolveApiOrigin(configured, runtimeOrigin) {
    if (configured === "/") {
        const url = new URL(runtimeOrigin);
        if (!["https:", "http:"].includes(url.protocol) || url.origin !== runtimeOrigin) {
            throw new Error("Invalid application origin.");
        }
        return url.origin;
    }
    return (configured || "http://localhost:8000").replace(/\/+$/, "");
}
