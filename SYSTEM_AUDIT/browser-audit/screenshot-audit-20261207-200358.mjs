import { chromium as auditChromium } from "playwright";
import * as auditFs from "node:fs/promises";
import * as auditPath from "node:path";

const screenshotDirectory = process.env.KHADRA_SCREENSHOTS;

let screenshotCount = 0;
let accountCount = 0;

const auditPages = new WeakSet();
const auditContexts = new WeakSet();
const screenshotResults = [];

async function captureAuditScreenshot(page, account, label) {
    try {
        if (page.isClosed()) return;

        await page.waitForLoadState("domcontentloaded")
            .catch(() => {});

        await page.waitForLoadState("networkidle", {
            timeout: 5000,
        }).catch(() => {});

        await page.waitForTimeout(700);

        const url = new URL(page.url());

        if (url.hostname !== "localhost") return;

        if (/^\/auth(?:\/|$)/.test(url.pathname)) return;

        const number = ++screenshotCount;

        const route = (
            url.pathname + url.search
        ).replace(/[^a-zA-Z0-9_-]/g, "_");

        const viewport = page.viewportSize();

        const filename = [
            account,
            String(number).padStart(5, "0"),
            viewport?.width || "unknown",
            label,
            route,
        ].join("_") + ".png";

        await page.screenshot({
            path: auditPath.join(
                screenshotDirectory,
                filename,
            ),
            fullPage: true,
            animations: "disabled",
            timeout: 20000,
            mask: [
                page.locator("input"),
                page.locator("textarea"),
                page.locator("[data-sensitive]"),
                page.locator("[data-secret]"),
                page.locator('a[href^="mailto:"]'),
                page.locator('a[href^="tel:"]'),
            ],
        });

        screenshotResults.push({
            account,
            route: url.pathname,
            viewport,
            filename,
        });

        await auditFs.writeFile(
            auditPath.join(
                screenshotDirectory,
                "SCREENSHOT_INDEX.json",
            ),
            JSON.stringify(screenshotResults, null, 2),
        );

        console.log("SCREENSHOT SAVED:", filename);

    } catch (error) {
        console.log(
            "SCREENSHOT FAILED:",
            error.message,
        );
    }
}

function attachAuditPage(page, account) {
    if (auditPages.has(page)) return page;

    auditPages.add(page);

    const originalGoto = page.goto.bind(page);

    page.goto = async (...args) => {
        const result = await originalGoto(...args);

        await captureAuditScreenshot(
            page,
            account,
            "navigation",
        );

        return result;
    };

    return page;
}

function attachAuditContext(context) {
    if (auditContexts.has(context)) return context;

    auditContexts.add(context);

    const account = "account_" + (++accountCount);

    context.on("page", page => {
        attachAuditPage(page, account);
    });

    const originalNewPage = context.newPage.bind(context);

    context.newPage = async (...args) => {
        const page = await originalNewPage(...args);
        return attachAuditPage(page, account);
    };

    const originalClose = context.close.bind(context);

    context.close = async (...args) => {
        for (const page of context.pages()) {
            await captureAuditScreenshot(
                page,
                account,
                "final",
            );
        }

        return originalClose(...args);
    };

    return context;
}

const originalAuditLaunch =
    auditChromium.launch.bind(auditChromium);

auditChromium.launch = async (...args) => {
    const browser = await originalAuditLaunch(...args);

    const originalNewContext =
        browser.newContext.bind(browser);

    browser.newContext = async (...contextArgs) => {
        const context = await originalNewContext(
            ...contextArgs,
        );

        return attachAuditContext(context);
    };

    const originalNewPage =
        browser.newPage.bind(browser);

    browser.newPage = async (...pageArgs) => {
        const page = await originalNewPage(...pageArgs);

        attachAuditContext(page.context());

        return page;
    };

    const originalClose = browser.close.bind(browser);

    browser.close = async (...closeArgs) => {
        for (const context of browser.contexts()) {
            for (const page of context.pages()) {
                await captureAuditScreenshot(
                    page,
                    "final_browser",
                    "before_close",
                );
            }
        }

        return originalClose(...closeArgs);
    };

    return browser;
};

console.log("SCREENSHOT CAPTURE ENABLED");
import { chromium } from "playwright";
import fs from "node:fs";
import path from "node:path";

const base = "http://localhost:5173";
const backend = "http://localhost:8000";
const accounts = JSON.parse(
    process.env.KHADRA_AUDIT_ACCOUNTS || "[]"
);

const output = path.resolve("../");
const screenshots = path.join(
    output,
    "regression-screenshots"
);

fs.mkdirSync(screenshots, { recursive: true });

const routes = {
    customer: [
        "/customer/dashboard",
        "/customer/cart",
        "/customer/orders",
        "/catalog",
        "/services-hub",
        "/my-garden",
        "/growing-advisor",
        "/encyclopedia",
        "/agricultural-ai",
        "/agricultural-services",
        "/customer-support",
        "/membership-plans",
        "/equipment-rentals",
        "/account/profile",
        "/account/security",
        "/account/preferences",
    ],

    partner: [
        "/partner/dashboard",
        "/partner/listings",
        "/partner/fulfillment",
        "/partner/returns",
        "/partner/settlements",
        "/account/organizations",
        "/account/verification",
        "/account/partner",
        "/account/profile",
        "/account/security",
        "/account/preferences",
    ],

    admin: [
        "/admin/dashboard",
        "/admin/users",
        "/admin/roles",
        "/admin/organizations",
        "/admin/partners",
        "/admin/verifications",
        "/admin/finance",
        "/admin/inventory",
        "/admin/workforce",
        "/admin/operations",
        "/admin/platform",
        "/admin/projects",
        "/account/profile",
        "/account/security",
    ],
};

const report = {
    startedAt: new Date().toISOString(),
    accounts: [],
    skipped: [],
    pages: [],
    issues: [],
    links: [],
    controls: [],
    blockedMutations: [],
    securityChecks: [],
    workspaceChecks: [],
    rateLimitEvents: [],
};

const browser = await chromium.launch({
    headless: false,
});

function issue(account, route, type, detail) {
    report.issues.push({
        account: account.email,
        role: account.role,
        route,
        type,
        detail,
    });

    console.log(
        `[REVIEW] ${account.email} ${route}: ${type}`
    );
}

function currentPath(page) {
    return new URL(page.url()).pathname;
}

async function settle(page) {
    await page.waitForLoadState("networkidle", {
        timeout: 5000,
    }).catch(() => {});

    await page.waitForTimeout(2500);
}

async function identity(page) {
    return page.evaluate(async backend => {
        const response = await fetch(
            backend + "/api/v1/auth/me",
            {
                credentials: "include",
                headers: {
                    Accept: "application/json",
                },
            }
        );

        if (!response.ok) {
            return {
                status: response.status,
                email: null,
                roles: [],
            };
        }

        const body = await response.json();

        const user =
            body.data?.user ??
            body.user ??
            body.data ??
            body;

        return {
            status: response.status,
            email: user.email ?? null,
            roles: Array.isArray(user.roles)
                ? user.roles.map(item =>
                    typeof item === "string"
                        ? item
                        : item.name ?? item.code
                )
                : [],
        };
    }, backend);
}

async function selectWorkspace(page, account) {
    const patterns = {
        customer: /customer|عميل|العميل/i,
        partner: /partner|شريك|الشريك/i,
        admin: /admin|الإدارة|الادارة|مدير/i,
    };

    const buttons = page.getByRole("button", {
        name: patterns[account.role],
    });

    const links = page.getByRole("link", {
        name: patterns[account.role],
    });

    const candidates = buttons.or(links);

    if (await candidates.count() === 1) {
        await candidates.first().click();
        await settle(page);
        return true;
    }

    return false;
}

async function login(page, account) {
    const expected = `/${account.role}/dashboard`;

    await page.goto(base + "/auth/login", {
        waitUntil: "domcontentloaded",
    });

    const email = page.locator(
        'input[type="email"], input[name="email"]'
    ).first();

    const password = page.locator(
        'input[type="password"]'
    ).first();

    await email.waitFor({
        state: "visible",
        timeout: 20000,
    });

    await email.fill(account.email);
    await password.fill(account.password);

    await page.locator(
        'button[type="submit"], input[type="submit"]'
    ).first().click();

    await page.waitForURL(
        url => url.pathname !== "/auth/login",
        { timeout: 15000 }
    ).catch(() => {});

    await settle(page);

    let location = currentPath(page);

    if (location === "/auth/login") {
        throw new Error(
            "Login did not complete. Check account credentials or login validation."
        );
    }

    let workspaceAttempted = false;
    let securityNotice = false;

    const deadline = Date.now() + 180000;

    while (Date.now() < deadline) {
        location = currentPath(page);

        if (location === expected) {
            break;
        }

        if (
            location === "/workspaces" &&
            !workspaceAttempted
        ) {
            workspaceAttempted = true;

            const selected = await selectWorkspace(
                page,
                account
            );

            if (!selected) {
                console.log(
                    "Workspace selection is ambiguous.",
                    "Select the correct workspace in the browser."
                );
            }
        }

        if (
            /two-factor|2fa|account\/security|legal|verify-email/.test(location) &&
            !securityNotice
        ) {
            securityNotice = true;

            console.log(
                "Complete the required security or account verification in the browser."
            );
        }

        await page.waitForTimeout(1000);
    }

    if (currentPath(page) !== expected) {
        throw new Error(
            `Expected ${expected}, reached ${currentPath(page)}`
        );
    }

    const user = await identity(page);

    if (user.status !== 200) {
        throw new Error(
            `Identity endpoint returned ${user.status}`
        );
    }

    if (
        !user.email ||
        user.email.toLowerCase() !== account.email.toLowerCase()
    ) {
        throw new Error(
            "Authenticated account identity could not be verified."
        );
    }

    return user;
}

async function checkWorkspace(page, account) {
    const expected = `/${account.role}/dashboard`;

    await page.goto(base + expected);
    await settle(page);

    const before = currentPath(page);

    await page.reload({
        waitUntil: "domcontentloaded",
    });

    await settle(page);

    const after = currentPath(page);

    const passed =
        before === expected &&
        after === expected;

    report.workspaceChecks.push({
        account: account.email,
        expected,
        before,
        after,
        passed,
    });

    if (!passed) {
        issue(
            account,
            expected,
            "Workspace persistence failed",
            { before, after }
        );
    }

    console.log(
        `[WORKSPACE] ${account.email}: ${passed ? "PASS" : "FAIL"}`
    );
}

async function checkAdministrativeAccess(page, account) {
    if (account.role === "admin") return;

    const endpoints = [
        "/api/v1/admin/dashboard/overview",
        "/api/v1/admin/users",
        "/api/v1/admin/organizations",
        "/api/v1/admin/partners",
        "/api/v1/admin/finance/overview",
    ];

    for (const endpoint of endpoints) {
        try {
            const status = await page.evaluate(
                async ({ backend, endpoint }) => {
                    const response = await fetch(
                        backend + endpoint,
                        {
                            credentials: "include",
                            headers: {
                                Accept: "application/json",
                            },
                            cache: "no-store",
                        }
                    );

                    return response.status;
                },
                { backend, endpoint }
            );

            const passed = status === 403;

            report.securityChecks.push({
                account: account.email,
                endpoint,
                status,
                passed,
            });

            if (!passed) {
                issue(
                    account,
                    endpoint,
                    status >= 200 && status < 300
                        ? "CRITICAL: Unexpected administrative API access"
                        : "Administrative access check inconclusive",
                    status
                );
            }

            console.log(
                `[SECURITY] ${account.email} ${endpoint}: ${status}`
            );

            await page.waitForTimeout(2000);

        } catch (error) {
            issue(
                account,
                endpoint,
                "Security check failed",
                error.message
            );
        }
    }
}

async function inspect(page, account, route, device) {
    const errors = [];
    const apiErrors = [];

    const onError = error => {
        errors.push(error.message);
    };

    const onResponse = response => {
        if (
            response.url().includes("/api/") &&
            response.status() >= 400
        ) {
            apiErrors.push({
                status: response.status(),
                path: new URL(response.url()).pathname,
            });
        }
    };

    page.on("pageerror", onError);
    page.on("response", onResponse);

    try {
        const response = await page.goto(base + route, {
            waitUntil: "domcontentloaded",
            timeout: 30000,
        });

        await settle(page);

        const data = await page.evaluate(() => {
            const visible = element =>
                element.getClientRects().length > 0 &&
                getComputedStyle(element).visibility !== "hidden";

            const controls = Array.from(
                document.querySelectorAll(
                    "button,a,[role='button'],input[type='submit']"
                )
            ).filter(visible).map(element => ({
                tag: element.tagName,
                name: (
                    element.getAttribute("aria-label") ||
                    element.innerText ||
                    element.getAttribute("title") ||
                    element.value ||
                    element.querySelector("img")?.alt ||
                    element.querySelector("svg title")?.textContent ||
                    ""
                ).trim().slice(0, 150),
                href: element.getAttribute("href"),
                disabled:
                    element.disabled === true ||
                    element.getAttribute("aria-disabled") === "true",
            }));

            return {
                headings: Array.from(
                    document.querySelectorAll("h1,h2")
                ).filter(visible).map(
                    element => element.innerText.trim()
                ),
                controls,
                empty: !document.body.innerText.trim(),
                overflow:
                    document.documentElement.scrollWidth >
                    window.innerWidth + 5,
            };
        });

        const finalPath = currentPath(page);

        report.pages.push({
            account: account.email,
            role: account.role,
            device,
            route,
            finalPath,
            status: response?.status(),
            headings: data.headings,
            controls: data.controls.length,
            errors,
            apiErrors,
        });

        for (const error of errors) {
            issue(account, route, "JavaScript error", error);
        }

        for (const error of apiErrors) {
            if (error.status === 429) {
                report.rateLimitEvents.push({
                    account: account.email,
                    route,
                    device,
                    path: error.path,
                });
            }
            issue(account, route, "API error", error);
        }

        if (data.empty) {
            issue(account, route, "Empty page", device);
        }

        if (data.overflow) {
            issue(account, route, "Horizontal overflow", device);
        }

        if (finalPath !== route) {
            issue(
                account,
                route,
                "Redirect review",
                finalPath
            );
        }

        for (const control of data.controls) {
            report.controls.push({
                account: account.email,
                route,
                device,
                ...control,
            });

            if (control.tag === "A") {
                report.links.push({
                    account: account.email,
                    route,
                    device,
                    ...control,
                });
            }

            if (!control.name) {
                issue(
                    account,
                    route,
                    "Unnamed control",
                    control
                );
            }
        }

        console.log(
            `[VISITED] ${account.email} ${device} ${route} -> ${finalPath}`
        );

    } catch (error) {
        issue(
            account,
            route,
            "Navigation failure",
            error.message
        );
    } finally {
        page.off("pageerror", onError);
        page.off("response", onResponse);
    }
}

try {
    for (const account of accounts) {

        if (report.accounts.length || report.skipped.length) {
            console.log("[COOLDOWN] Starting next account in 65 seconds.");
            await new Promise(resolve => setTimeout(resolve, 65000));
        }
        console.log(
            `\n========== ${account.email} ==========`
        );

        const context = await browser.newContext({
            viewport: {
                width: 1440,
                height: 900,
            },
            serviceWorkers: "block",
        });

        const page = await context.newPage();

        try {
            const user = await login(page, account);

            report.accounts.push({
                email: account.email,
                requestedRole: account.role,
                actualRoles: user.roles,
                dashboard: currentPath(page),
            });

            console.log(
                "[LOGIN VERIFIED]",
                account.email
            );

            // Read-only inspection after successful login.
            await context.route("**/*", async intercepted => {
                const request = intercepted.request();

                if (
                    !["GET", "HEAD", "OPTIONS"].includes(
                        request.method()
                    )
                ) {
                    report.blockedMutations.push({
                        account: account.email,
                        method: request.method(),
                        path: new URL(request.url()).pathname,
                    });

                    return intercepted.abort();
                }

                return intercepted.continue();
            });

            await checkWorkspace(page, account);

            await checkAdministrativeAccess(page, account);

            await page.waitForTimeout(15000);

            for (const device of ["desktop", "mobile"]) {
                await page.setViewportSize(
                    device === "desktop"
                        ? { width: 1440, height: 900 }
                        : { width: 390, height: 844 }
                );

                for (const route of routes[account.role]) {
                    const previous429 = report.rateLimitEvents.length;

                    await inspect(
                        page,
                        account,
                        route,
                        device
                    );

                    if (report.rateLimitEvents.length > previous429) {
                        console.log(
                            "[RATE LIMIT] Waiting 65 seconds before continuing."
                        );

                        await page.waitForTimeout(65000);
                    } else {
                        await page.waitForTimeout(3500);
                    }
                }
            }

            const restricted = account.role === "customer"
                ? [
                    "/admin/dashboard",
                    "/partner/listings",
                    "/employee/dashboard",
                ]
                : account.role === "partner"
                    ? ["/admin/dashboard"]
                    : [];

            for (const route of restricted) {
                await page.goto(base + route);
                await settle(page);

                if (currentPath(page) === route) {
                    issue(
                        account,
                        route,
                        "Cross-role access review",
                        "Requested route remained active."
                    );
                }
            }

        } catch (error) {
            report.skipped.push({
                email: account.email,
                reason: error.message,
            });

            issue(
                account,
                "/auth/login",
                "Account audit incomplete",
                error.message
            );
        } finally {
            await context.close();
        }
    }
} finally {
    await browser.close();

    report.finishedAt = new Date().toISOString();

    fs.writeFileSync(
        path.join(
            output,
            "KHADRA_REGRESSION_AUDIT.json"
        ),
        JSON.stringify(report, null, 2)
    );

    const summary = [
        "KHADRA AUTOMATED ACCOUNT AUDIT",
        `Verified accounts: ${report.accounts.length}/${accounts.length}`,
        `Pages inspected: ${report.pages.length}`,
        `Controls discovered: ${report.controls.length}`,
        `Links discovered: ${report.links.length}`,
        `Issues: ${report.issues.length}`,
        `Blocked mutations: ${report.blockedMutations.length}`,
        "",
        "ACCOUNTS:",
        ...report.accounts.map(item => JSON.stringify(item)),
        "",
        "INCOMPLETE ACCOUNTS:",
        ...report.skipped.map(item => JSON.stringify(item)),
        "",
        "ISSUES:",
        ...report.issues.map(item => JSON.stringify(item)),
        "",
        "WORKSPACE REGRESSION:",
        ...report.workspaceChecks.map(item => JSON.stringify(item)),
        "",
        "SECURITY CHECKS:",
        ...report.securityChecks.map(item => JSON.stringify(item)),
        "",
        "RATE LIMIT EVENTS:",
        ...report.rateLimitEvents.map(item => JSON.stringify(item)),
        "",
        "LIMITATIONS:",
        "Read-only navigation after authentication.",
        "Business mutations were not tested.",
        "Cross-organization data isolation not fully verified.",
        "Mobile viewport simulation only.",
    ];

    fs.writeFileSync(
        path.join(
            output,
            "KHADRA_REGRESSION_SUMMARY.txt"
        ),
        summary.join("\n")
    );

    console.log(summary.join("\n"));
}