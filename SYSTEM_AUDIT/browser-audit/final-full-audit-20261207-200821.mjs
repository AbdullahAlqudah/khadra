import { chromium as khAuditChromium } from "playwright";
import * as khAuditFs from "node:fs/promises";
import * as khAuditPath from "node:path";

const khOutput = process.env.KHADRA_SCREENSHOTS;

const khReport = {
    startedAt: new Date().toISOString(),
    screenshots: [],
    accounts: [],
    errors: [],
    apiErrors: [],
    verification: [],
    blockedMutations: [],
};

let khSequence = 0;
let khContextSequence = 0;

const khContexts = new WeakSet();
const khPages = new WeakSet();
const khExpanded = new WeakSet();
const khRoles = new WeakMap();

const khRoutes = {
    customer: [
        "/customer/dashboard",
        "/customer/cart",
        "/customer/orders",
        "/my-garden",
        "/agricultural-ai",
        "/customer-support",
        "/equipment-rentals",
        "/membership-plans",
        "/account/profile",
        "/account/security",
        "/account/preferences",
    ],

    partner: [
        "/partner/dashboard",
        "/account/organizations",
        "/account/partner",
        "/account/verification",
        "/partner/listings",
        "/partner/fulfillment",
        "/partner/returns",
        "/partner/settlements",
        "/account/profile",
        "/account/security",
    ],

    admin: [
        "/admin/dashboard",
        "/admin/users",
        "/admin/roles",
        "/admin/organizations",
        "/admin/partners",
        "/admin/verifications",
        "/admin/products",
        "/admin/catalog-management",
        "/admin/nursery",
        "/admin/agricultural-services",
        "/admin/unified-finance",
        "/admin/finance",
        "/admin/commissions",
        "/admin/invoices",
        "/admin/settlements",
        "/admin/journal",
        "/admin/operations",
        "/admin/customer-care",
        "/admin/platform",
        "/admin/procurement",
        "/admin/agriculture",
        "/admin/ai",
        "/admin/inventory",
        "/admin/advanced-inventory",
        "/admin/teams",
        "/admin/projects",
        "/admin/work-logs",
        "/admin/attendance",
        "/admin/experts",
        "/admin/modules",
    ],

    employee: [
        "/employee/dashboard",
        "/account/profile",
        "/account/security",
    ],
};

const khPublicRoutes = [
    "/",
    "/catalog",
    "/catalog?page=2",
    "/catalog?page=3",
    "/agricultural-services",
    "/growing-advisor",
    "/discover-services",
    "/content-center",
    "/services-hub",
    "/membership-plans",
    "/equipment-rentals",
    "/experts",
    "/encyclopedia",
];

function khSafeUrl(value) {
    try {
        const url = new URL(value);
        return url.origin + url.pathname;
    } catch {
        return "";
    }
}

function khClean(value) {
    return String(value || "")
        .replace(/[\w.+-]+@[\w.-]+\.[a-z]{2,}/gi, "[EMAIL]")
        .replace(/Bearer\s+\S+/gi, "[TOKEN]")
        .slice(0, 600);
}

async function khSave() {
    await khAuditFs.writeFile(
        khAuditPath.join(khOutput, "FULL_BROWSER_REPORT.json"),
        JSON.stringify(khReport, null, 2),
    );
}

function khIdentifyRole(value) {
    try {
        const url = new URL(value);

        return url.pathname.match(
            /^\/(customer|partner|admin|employee)(?:\/|$)/,
        )?.[1] || null;
    } catch {
        return null;
    }
}

async function khCapture(page, account, label) {
    if (page.isClosed()) return;

    try {
        await page.waitForLoadState("domcontentloaded")
            .catch(() => {});

        await page.waitForLoadState("networkidle", {
            timeout: 3500,
        }).catch(() => {});

        await page.waitForTimeout(500);

        const url = new URL(page.url());

        if (!["localhost", "127.0.0.1"].includes(url.hostname)) {
            return;
        }

        if (/^\/auth(?:\/|$)/.test(url.pathname)) {
            return;
        }

        const number = ++khSequence;

        const viewport = page.viewportSize();

        const filename = [
            account,
            String(number).padStart(5, "0"),
            viewport?.width || "unknown",
            label,
            url.pathname.replace(/[^a-zA-Z0-9_-]/g, "_"),
        ].join("_") + ".png";

        const details = await page.evaluate(() => {
            const visible = element =>
                element.getClientRects().length > 0 &&
                getComputedStyle(element).visibility !== "hidden";

            const controls = [
                ...document.querySelectorAll(
                    "button,a[href],input,select,textarea,[role=button],[role=tab]",
                ),
            ].filter(visible).map(element => ({
                tag: element.tagName,
                name: (
                    element.getAttribute("aria-label") ||
                    element.innerText ||
                    element.getAttribute("title") ||
                    element.querySelector("img")?.alt ||
                    ""
                ).trim().slice(0, 160),
                disabled:
                    element.disabled === true ||
                    element.getAttribute("aria-disabled") === "true",
                type: element.getAttribute("type"),
            }));

            return {
                title: document.title,
                headings: [
                    ...document.querySelectorAll("h1,h2,h3"),
                ].filter(visible).map(
                    element => element.innerText.slice(0, 160),
                ),
                controls,
                overflow:
                    document.documentElement.scrollWidth >
                    innerWidth + 3,
                dialogs: [
                    ...document.querySelectorAll(
                        "dialog,[role=dialog],[aria-modal=true]",
                    ),
                ].filter(visible).length,
                brokenImages: [
                    ...document.images,
                ].filter(image =>
                    visible(image) &&
                    image.complete &&
                    image.naturalWidth === 0,
                ).length,
            };
        });

        await page.screenshot({
            path: khAuditPath.join(khOutput, filename),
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

        khReport.screenshots.push({
            account,
            label,
            route: url.pathname,
            viewport,
            filename,
            ...details,
        });

        console.log("SCREENSHOT SAVED:", filename);

        await khSave();

    } catch (error) {
        khReport.errors.push({
            account,
            type: "screenshot",
            message: khClean(error.message),
        });

        console.log(
            "SCREENSHOT FAILED:",
            khClean(error.message),
        );
    }
}

async function khVerification(page, account) {

    const links = await page.locator(
        'a[href*="/account/verification/"]',
    ).evaluateAll(elements =>
        [...new Set(elements.map(element => element.href))]
            .slice(0, 20),
    );

    for (const link of links) {

        const url = new URL(link);

        if (
            !["localhost", "127.0.0.1"].includes(url.hostname) ||
            !url.pathname.startsWith("/account/verification/")
        ) continue;

        await page.goto(link, {
            waitUntil: "domcontentloaded",
            timeout: 30000,
        }).catch(() => {});

        await page.waitForTimeout(800);

        await khCapture(
            page,
            account,
            "verification_details",
        );

        const result = await page.evaluate(() => {

            const buttons = [
                ...document.querySelectorAll("button"),
            ];

            return {
                submitButtons: buttons.filter(button =>
                    /submit|send for review|إرسال/i.test(
                        button.innerText,
                    ),
                ).map(button => ({
                    text: button.innerText,
                    disabled:
                        button.disabled ||
                        button.getAttribute("aria-disabled") === "true",
                })),

                documentStatus: document.body.innerText
                    .split("\n")
                    .filter(line =>
                        /pending|scan|security|malware|الفحص الأمني|بانتظار|قيد الانتظار/i.test(line),
                    ).slice(0, 50),
            };
        });

        khReport.verification.push({
            account,
            route: khSafeUrl(page.url()),
            ...result,
        });

        await khSave();
    }
}

async function khInspectControls(page, account) {

    const patterns = [
        /إضافة وثيقة|add document|upload document/i,
        /عرض التفاصيل|view details|show details/i,
        /عرض الطلب|view request/i,
        /طلبات التحقق|verification requests/i,
        /التحقق من الشريك|partner verification/i,
        /عرض الوثائق|view documents/i,
    ];

    for (const pattern of patterns) {

        const control = page.getByRole("button", {
            name: pattern,
        }).first();

        if (
            !(await control.count()) ||
            !(await control.isVisible()) ||
            !(await control.isEnabled())
        ) continue;

        const previous = page.url();

        try {
            await control.click({
                timeout: 3000,
            });

            await page.waitForTimeout(700);

            await khCapture(
                page,
                account,
                "control_details",
            );

            await page.keyboard.press("Escape")
                .catch(() => {});

            if (page.url() !== previous) {
                await page.goto(previous, {
                    waitUntil: "domcontentloaded",
                }).catch(() => {});
            }

        } catch (error) {
            khReport.errors.push({
                account,
                type: "control",
                control: pattern.source,
                message: khClean(error.message),
            });
        }
    }
}

async function khExpand(context, account) {

    if (khExpanded.has(context)) return;

    const role = khRoles.get(context);

    if (!role || !khRoutes[role]) return;

    khExpanded.add(context);

    khReport.accounts.push({
        account,
        observedRole: role,
    });

    console.log(
        "\nEXPANDED ACCOUNT AUDIT:",
        account,
        role,
    );

    const page = await context.newPage();

    await page.route("**/*", async route => {

        const request = route.request();

        if (
            request.url().includes("/api/") &&
            !["GET", "HEAD", "OPTIONS"].includes(
                request.method(),
            )
        ) {
            khReport.blockedMutations.push({
                account,
                method: request.method(),
                endpoint: khSafeUrl(request.url()),
            });

            await route.abort("blockedbyclient");
            return;
        }

        await route.continue();
    });

    try {

        for (const device of [
            { name: "desktop", width: 1440, height: 1000 },
            { name: "tablet", width: 768, height: 1024 },
            { name: "mobile", width: 390, height: 844 },
        ]) {

            await page.setViewportSize({
                width: device.width,
                height: device.height,
            });

            const routes = [
                ...new Set([
                    ...khRoutes[role],
                    ...khPublicRoutes,
                ]),
            ];

            for (const route of routes) {

                console.log(
                    account,
                    role,
                    device.name,
                    route,
                );

                try {

                    await page.goto(
                        "http://localhost:5173" + route,
                        {
                            waitUntil: "domcontentloaded",
                            timeout: 30000,
                        },
                    );

                    await khCapture(
                        page,
                        account,
                        device.name,
                    );

                    if (
                        route === "/partner/dashboard" ||
                        route === "/account/verification" ||
                        route === "/admin/verifications"
                    ) {
                        await khInspectControls(
                            page,
                            account,
                        );
                    }

                    if (
                        route === "/account/verification" &&
                        device.name === "desktop"
                    ) {
                        await khVerification(
                            page,
                            account,
                        );
                    }

                    await page.waitForTimeout(1000);

                } catch (error) {

                    khReport.errors.push({
                        account,
                        route,
                        device: device.name,
                        message: khClean(error.message),
                    });
                }

                await khSave();
            }
        }

    } finally {
        await page.close().catch(() => {});
    }
}

function khAttachPage(page, context, account) {

    if (khPages.has(page)) return page;

    khPages.add(page);

    page.on("pageerror", error => {
        khReport.errors.push({
            account,
            type: "javascript",
            route: khSafeUrl(page.url()),
            message: khClean(error.message),
        });
    });

    page.on("response", response => {

        if (
            response.url().includes("/api/") &&
            response.status() >= 400
        ) {
            khReport.apiErrors.push({
                account,
                route: khSafeUrl(page.url()),
                endpoint: khSafeUrl(response.url()),
                status: response.status(),
                method: response.request().method(),
                retryAfter:
                    response.headers()["retry-after"] || null,
            });
        }
    });

    page.on("framenavigated", frame => {

        if (frame !== page.mainFrame()) return;

        const role = khIdentifyRole(frame.url());

        if (role) {
            khRoles.set(context, role);
        }
    });

    const originalGoto = page.goto.bind(page);

    page.goto = async (...args) => {

        const result = await originalGoto(...args);

        const role = khIdentifyRole(page.url());

        if (role) {
            khRoles.set(context, role);
        }

        if (!khExpanded.has(context)) {
            await khCapture(
                page,
                account,
                "navigation",
            );
        }

        return result;
    };

    return page;
}

function khAttachContext(context) {

    if (khContexts.has(context)) return context;

    khContexts.add(context);

    const account =
        "account_" + (++khContextSequence);

    context.on("page", page => {
        khAttachPage(page, context, account);
    });

    for (const page of context.pages()) {
        khAttachPage(page, context, account);
    }

    const originalNewPage =
        context.newPage.bind(context);

    context.newPage = async (...args) => {

        const page = await originalNewPage(...args);

        return khAttachPage(
            page,
            context,
            account,
        );
    };

    const originalClose =
        context.close.bind(context);

    context.close = async (...args) => {

        try {
            await khExpand(context, account);
        } catch (error) {
            khReport.errors.push({
                account,
                type: "expanded_audit",
                message: khClean(error.message),
            });
        }

        await khSave();

        return originalClose(...args);
    };

    return context;
}

const khOriginalLaunch =
    khAuditChromium.launch.bind(khAuditChromium);

khAuditChromium.launch = async (...args) => {

    const browser = await khOriginalLaunch(...args);

    const originalNewContext =
        browser.newContext.bind(browser);

    browser.newContext = async (...contextArgs) => {

        const context = await originalNewContext(
            ...contextArgs,
        );

        return khAttachContext(context);
    };

    const originalNewPage =
        browser.newPage.bind(browser);

    browser.newPage = async (...pageArgs) => {

        const page = await originalNewPage(...pageArgs);

        khAttachContext(page.context());

        return page;
    };

    const originalClose =
        browser.close.bind(browser);

    browser.close = async (...closeArgs) => {

        for (const context of browser.contexts()) {

            if (!khExpanded.has(context)) {
                await context.close().catch(() => {});
            }
        }

        khReport.finishedAt = new Date().toISOString();

        await khSave();

        return originalClose(...closeArgs);
    };

    return browser;
};

process.once("beforeExit", async () => {
    khReport.finishedAt = new Date().toISOString();
    await khSave();
});

console.log(
    "CONFIGURED ACCOUNTS:",
    JSON.parse(
        process.env.KHADRA_AUDIT_ACCOUNTS || "[]",
    ).length,
);

console.log("FULL SCREENSHOT AUDIT ENABLED");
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