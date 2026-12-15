import { chromium, firefox, webkit } from "playwright";
import fs from "node:fs/promises";
import path from "node:path";

const output = process.env.KHADRA_AUDIT_DIR;

const report = {
    startedAt: new Date().toISOString(),
    pages: [],
    actions: [],
    errors: [],
    apiErrors: [],
    blockedMutations: [],
};

let sequence = 0;
let contextSequence = 0;

const patchedPages = new WeakSet();
const patchedContexts = new WeakSet();
const patchedBrowsers = new WeakSet();
const expandedContexts = new WeakSet();
const contextRoles = new WeakMap();

const pending = new Set();

function track(promise) {
    pending.add(promise);
    promise.finally(() => pending.delete(promise))
        .catch(() => {});
    return promise;
}

function safeUrl(value) {
    try {
        const url = new URL(value);
        return url.origin + url.pathname;
    } catch {
        return "";
    }
}

function clean(value) {
    return String(value || "")
        .replace(/[\w.+-]+@[\w.-]+\.[a-z]{2,}/gi, "[EMAIL]")
        .replace(/Bearer\s+\S+/gi, "[TOKEN]")
        .slice(0, 500);
}

async function save() {
    await fs.writeFile(
        path.join(output, "EXTENDED_BROWSER_REPORT.json"),
        JSON.stringify(report, null, 2),
    );
}

async function capture(page, label, contextId) {
    if (page.isClosed()) return;

    const id = ++sequence;

    try {
        await page.waitForLoadState("domcontentloaded")
            .catch(() => {});

        await page.waitForTimeout(600);

        const url = new URL(page.url());

        if (url.origin !== "http://localhost:5173") {
            return;
        }

        if (
            /\/auth\/(login|register|two-factor|reset-password)/.test(
                url.pathname,
            )
        ) {
            return;
        }

        const data = await page.evaluate(() => {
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
                ).trim().slice(0, 180),
                disabled:
                    element.disabled === true ||
                    element.getAttribute("aria-disabled") === "true",
                href: element.getAttribute("href")?.split("?")[0] || null,
                type: element.getAttribute("type"),
                required: element.required === true,
            }));

            return {
                title: document.title,
                headings: [
                    ...document.querySelectorAll("h1,h2,h3"),
                ].filter(visible).map(
                    element => element.innerText.slice(0, 200),
                ),
                controls,
                dialogs: [
                    ...document.querySelectorAll(
                        "dialog,[role=dialog],[aria-modal=true]",
                    ),
                ].filter(visible).map(element => ({
                    modal: element.getAttribute("aria-modal"),
                    heading:
                        element.querySelector("h1,h2,h3")?.innerText || "",
                })),
                overflow:
                    document.documentElement.scrollWidth >
                    innerWidth + 3,
                viewport: innerWidth,
                brokenImages: [
                    ...document.images,
                ].filter(
                    image =>
                        visible(image) &&
                        image.complete &&
                        image.naturalWidth === 0,
                ).map(image => image.alt),
            };
        });

        const filename = [
            contextId,
            String(id).padStart(5, "0"),
            label,
            url.pathname.replace(/[^a-zA-Z0-9_-]/g, "_"),
        ].join("_") + ".png";

        await page.screenshot({
            path: path.join(output, filename),
            fullPage: true,
            animations: "disabled",
            timeout: 15000,
            mask: [
                page.locator("input"),
                page.locator("textarea"),
                page.locator("[data-sensitive]"),
                page.locator("[data-secret]"),
                page.locator('a[href^="mailto:"]'),
                page.locator('a[href^="tel:"]'),
            ],
        });

        report.pages.push({
            context: contextId,
            label,
            route: url.pathname,
            screenshot: filename,
            ...data,
        });

        await save();

    } catch (error) {
        report.errors.push({
            context: contextId,
            type: "capture_failed",
            message: clean(error.message),
        });
    }
}

const routes = {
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
    ],

    employee: [
        "/employee/dashboard",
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
};

const commonRoutes = [
    "/",
    "/catalog",
    "/catalog?page=2",
    "/catalog?page=3",
    "/agricultural-services",
    "/growing-advisor",
    "/discover-services",
    "/content-center",
    "/customer-support",
    "/services-hub",
    "/membership-plans",
    "/equipment-rentals",
    "/experts",
    "/encyclopedia",
];

function identifyRole(url) {
    try {
        const pathname = new URL(url).pathname;
        const match = pathname.match(
            /^\/(customer|partner|employee|admin)(?:\/|$)/,
        );

        return match?.[1] || null;
    } catch {
        return null;
    }
}

async function inspectVerification(page, contextId) {
    await capture(page, "verification_initial", contextId);

    const candidates = page.locator(
        'a[href*="/account/verification/"]',
    );

    const links = await candidates.evaluateAll(elements =>
        [...new Set(
            elements.map(element => element.href),
        )].slice(0, 15),
    );

    for (const link of links) {
        if (
            !link.startsWith(
                "http://localhost:5173/account/verification/",
            )
        ) continue;

        await page.goto(link, {
            waitUntil: "domcontentloaded",
            timeout: 30000,
        }).catch(() => {});

        await page.waitForTimeout(1200);

        await capture(
            page,
            "verification_request_details",
            contextId,
        );

        const result = await page.evaluate(() => {
            const buttons = [
                ...document.querySelectorAll("button"),
            ];

            return {
                submit: buttons.filter(button =>
                    /إرسال|submit|send for review/i.test(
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
                        /قيد الانتظار|الفحص الأمني|بانتظار|pending|scan|malware/i.test(
                            line,
                        ),
                    ).slice(0, 40),
            };
        });

        report.actions.push({
            context: contextId,
            type: "verification_readiness",
            ...result,
        });

        await save();
    }
}

async function inspectSafeControls(page, contextId) {
    const patterns = [
        /إضافة وثيقة|add document|upload document/i,
        /عرض التفاصيل|view details|show details/i,
        /عرض الطلب|view request/i,
        /طلبات التحقق|verification requests/i,
        /التحقق من الشريك|partner verification/i,
        /عرض الوثائق|view documents/i,
    ];

    for (const pattern of patterns) {
        const locator = page.getByRole("button", {
            name: pattern,
        }).first();

        if (
            !(await locator.count()) ||
            !(await locator.isVisible()) ||
            !(await locator.isEnabled())
        ) continue;

        const before = page.url();

        try {
            await locator.click({ timeout: 2500 });
            await page.waitForTimeout(700);

            await capture(
                page,
                "safe_control_clicked",
                contextId,
            );

            report.actions.push({
                context: contextId,
                type: "safe_control",
                control: pattern.source,
                before: safeUrl(before),
                after: safeUrl(page.url()),
                dialogs: await page.locator(
                    '[role="dialog"]:visible,dialog:visible,[aria-modal="true"]:visible',
                ).count(),
            });

            await page.keyboard.press("Escape").catch(() => {});

            if (page.url() !== before) {
                await page.goto(before, {
                    waitUntil: "domcontentloaded",
                }).catch(() => {});
            }
        } catch (error) {
            report.errors.push({
                context: contextId,
                type: "control_failed",
                control: pattern.source,
                message: clean(error.message),
            });
        }
    }
}

async function expandedAudit(context, contextId, role) {
    if (
        expandedContexts.has(context) ||
        !role ||
        !routes[role]
    ) return;

    expandedContexts.add(context);

    console.log(
        `\nEXTENDED AUDIT: ${contextId} / ${role}`,
    );

    const page = await context.newPage();

    const guard = async route => {
        const request = route.request();

        if (
            request.url().includes("/api/") &&
            !["GET", "HEAD", "OPTIONS"].includes(
                request.method(),
            )
        ) {
            report.blockedMutations.push({
                context: contextId,
                endpoint: safeUrl(request.url()),
                method: request.method(),
            });

            await route.abort("blockedbyclient");
            return;
        }

        await route.continue();
    };

    await page.route("**/*", guard);

    try {
        const devices = [
            { name: "desktop", width: 1440, height: 1000 },
            { name: "tablet", width: 768, height: 1024 },
            { name: "mobile", width: 390, height: 844 },
        ];

        for (const device of devices) {
            await page.setViewportSize({
                width: device.width,
                height: device.height,
            });

            const selected = [
                ...new Set([
                    ...routes[role],
                    ...commonRoutes,
                ]),
            ];

            for (const route of selected) {
                console.log(
                    `[${contextId}] ${device.name} ${route}`,
                );

                try {
                    await page.goto(
                        "http://localhost:5173" + route,
                        {
                            waitUntil: "domcontentloaded",
                            timeout: 30000,
                        },
                    );

                    await page.waitForTimeout(1000);

                    await capture(
                        page,
                        device.name,
                        contextId,
                    );

                    if (
                        route === "/partner/dashboard" ||
                        route === "/account/verification" ||
                        route === "/admin/verifications"
                    ) {
                        await inspectSafeControls(
                            page,
                            contextId,
                        );
                    }

                    if (
                        role === "partner" &&
                        route === "/account/verification" &&
                        device.name === "desktop"
                    ) {
                        await inspectVerification(
                            page,
                            contextId,
                        );
                    }

                    if (
                        route === "/catalog?page=2" &&
                        device.name === "desktop"
                    ) {
                        const account = page.getByRole(
                            "link",
                            {
                                name: /حسابي|my account/i,
                            },
                        ).first();

                        if (
                            await account.count() &&
                            await account.isVisible()
                        ) {
                            await account.click();
                            await page.waitForTimeout(800);

                            report.actions.push({
                                context: contextId,
                                type: "catalog_account_navigation",
                                expectedRole: role,
                                destination: safeUrl(page.url()),
                            });

                            await capture(
                                page,
                                "catalog_account_destination",
                                contextId,
                            );
                        }
                    }

                    await page.waitForTimeout(1500);

                } catch (error) {
                    report.errors.push({
                        context: contextId,
                        route,
                        type: "extended_navigation_failed",
                        message: clean(error.message),
                    });
                }

                await save();
            }
        }
    } finally {
        await page.close().catch(() => {});
    }
}

function patchPage(page, context, contextId) {
    if (patchedPages.has(page)) return;

    patchedPages.add(page);

    page.on("pageerror", error => {
        report.errors.push({
            context: contextId,
            page: safeUrl(page.url()),
            type: "javascript",
            message: clean(error.message),
        });
    });

    page.on("console", message => {
        if (message.type() !== "error") return;

        report.errors.push({
            context: contextId,
            page: safeUrl(page.url()),
            type: "console",
            message: clean(message.text()),
        });
    });

    page.on("response", response => {
        if (
            !response.url().includes("/api/") ||
            response.status() < 400
        ) return;

        report.apiErrors.push({
            context: contextId,
            page: safeUrl(page.url()),
            endpoint: safeUrl(response.url()),
            status: response.status(),
            method: response.request().method(),
            retryAfter:
                response.headers()["retry-after"] || null,
        });
    });

    const originalGoto = page.goto.bind(page);

    page.goto = async (...args) => {
        const response = await originalGoto(...args);

        const role = identifyRole(page.url());

        if (role) contextRoles.set(context, role);

        await capture(page, "navigation", contextId);

        return response;
    };

    page.on("framenavigated", frame => {
        if (frame !== page.mainFrame()) return;

        const role = identifyRole(frame.url());

        if (role) contextRoles.set(context, role);
    });
}

function patchContext(context) {
    if (patchedContexts.has(context)) return context;

    patchedContexts.add(context);

    const contextId =
        "account_" + (++contextSequence);

    context.on("page", page => {
        patchPage(page, context, contextId);
    });

    for (const page of context.pages()) {
        patchPage(page, context, contextId);
    }

    const originalClose = context.close.bind(context);

    context.close = async (...args) => {
        const role = contextRoles.get(context);

        if (role) {
            try {
                await expandedAudit(
                    context,
                    contextId,
                    role,
                );
            } catch (error) {
                report.errors.push({
                    context: contextId,
                    type: "extended_audit_failed",
                    message: clean(error.message),
                });
            }
        }

        await save();

        return originalClose(...args);
    };

    return context;
}

function patchBrowser(browser) {
    if (patchedBrowsers.has(browser)) return browser;

    patchedBrowsers.add(browser);

    const originalNewContext =
        browser.newContext.bind(browser);

    browser.newContext = async (...args) => {
        const context = await originalNewContext(...args);
        return patchContext(context);
    };

    const originalClose = browser.close.bind(browser);

    browser.close = async (...args) => {
        for (const context of browser.contexts()) {
            if (!expandedContexts.has(context)) {
                await context.close().catch(() => {});
            }
        }

        await Promise.allSettled([...pending]);

        report.finishedAt = new Date().toISOString();

        await save();

        return originalClose(...args);
    };

    return browser;
}

for (const browserType of [chromium, firefox, webkit]) {
    const originalLaunch =
        browserType.launch.bind(browserType);

    browserType.launch = async (...args) => {
        const browser = await originalLaunch(...args);
        return patchBrowser(browser);
    };
}

process.once("beforeExit", async () => {
    report.finishedAt = new Date().toISOString();
    await save();
});

console.log("KHADRA EXTENDED BROWSER AUDIT ENABLED");