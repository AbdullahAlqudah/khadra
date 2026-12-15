import { chromium } from "playwright";
import fs from "node:fs/promises";
import path from "node:path";
import readline from "node:readline/promises";
import { stdin, stdout } from "node:process";

const BASE = "http://localhost:5173";
const OUTPUT = process.env.KHADRA_AUDIT_DIR;

const rl = readline.createInterface({
    input: stdin,
    output: stdout,
});

const browser = await chromium.launch({
    headless: false,
    slowMo: 100,
});

const report = {
    startedAt: new Date().toISOString(),
    accounts: [],
    pages: [],
    issues: [],
    apiErrors: [],
    consoleErrors: [],
    manualFlows: [],
};

const publicRoutes = [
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
    "/my-garden",
    "/agricultural-ai",
    "/experts",
    "/encyclopedia",
];

const accountRoutes = [
    "/account/profile",
    "/account/security",
    "/account/preferences",
    "/workspaces",
];

const routes = {
    guest: [
        "/auth/login",
        "/auth/register",
        "/auth/forgot-password",
    ],

    customer: [
        "/customer/dashboard",
        "/customer/cart",
        "/customer/orders",
    ],

    partner: [
        "/partner/dashboard",
        "/partner/listings",
        "/partner/fulfillment",
        "/partner/returns",
        "/partner/settlements",
        "/account/organizations",
        "/account/partner",
        "/account/verification",
    ],

    employee: [
        "/employee/dashboard",
    ],

    admin: [
        "/admin/dashboard",
        "/admin/users",
        "/admin/roles",
        "/admin/attendance",
        "/admin/products",
        "/admin/catalog-management",
        "/admin/nursery",
        "/admin/agricultural-services",
        "/admin/unified-finance",
        "/admin/modules",
        "/admin/settlements",
        "/admin/journal",
        "/admin/finance",
        "/admin/commissions",
        "/admin/invoices",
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
        "/admin/organizations",
        "/admin/partners",
        "/admin/verifications",
        "/admin/experts",
    ],
};

const devices = [
    {
        name: "desktop",
        width: 1440,
        height: 1000,
    },
    {
        name: "tablet",
        width: 768,
        height: 1024,
    },
    {
        name: "mobile",
        width: 390,
        height: 844,
    },
];

function safeName(value) {
    return value.replace(/[^a-zA-Z0-9_-]/g, "_");
}

function safeUrl(value) {
    try {
        const url = new URL(value);
        return url.origin + url.pathname;
    } catch {
        return "";
    }
}

async function saveReport() {
    await fs.writeFile(
        path.join(OUTPUT, "AUDIT_REPORT.json"),
        JSON.stringify(report, null, 2),
    );
}

async function settle(page) {
    await page.waitForLoadState("domcontentloaded")
        .catch(() => {});

    await page.waitForLoadState("networkidle", {
        timeout: 7000,
    }).catch(() => {});

    await page.waitForTimeout(700);
}

async function screenshot(page, file) {
    // Mask form values and common sensitive fields.
    await page.screenshot({
        path: file,
        fullPage: true,
        animations: "disabled",
        timeout: 20000,
        mask: [
            page.locator("input"),
            page.locator("textarea"),
            page.locator("[data-sensitive]"),
            page.locator("[data-secret]"),
        ],
    });
}

function attachListeners(page, account) {
    page.on("pageerror", error => {
        report.consoleErrors.push({
            account,
            page: safeUrl(page.url()),
            type: "javascript",
            message: error.message,
        });
    });

    page.on("console", message => {
        if (message.type() === "error") {
            report.consoleErrors.push({
                account,
                page: safeUrl(page.url()),
                type: "console",
                message: message.text().slice(0, 1000),
            });
        }
    });

    page.on("response", response => {
        const url = response.url();

        if (
            !url.includes("/api/") ||
            response.status() < 400
        ) {
            return;
        }

        report.apiErrors.push({
            account,
            page: safeUrl(page.url()),
            method: response.request().method(),
            endpoint: safeUrl(url),
            status: response.status(),
            retryAfter:
                response.headers()["retry-after"] ?? null,
        });
    });

    page.on("requestfailed", request => {
        report.issues.push({
            account,
            page: safeUrl(page.url()),
            type: "request_failed",
            endpoint: safeUrl(request.url()),
            error: request.failure()?.errorText,
        });
    });
}

async function inspectPage(
    page,
    account,
    role,
    device,
    route,
    folder,
) {
    const started = Date.now();

    console.log(
        `[${account}] [${device.name}] ${route}`,
    );

    try {
        const response = await page.goto(
            BASE + route,
            {
                waitUntil: "domcontentloaded",
                timeout: 30000,
            },
        );

        await settle(page);

        const data = await page.evaluate(() => {
            function visible(element) {
                const style = getComputedStyle(element);

                return (
                    element.getClientRects().length > 0 &&
                    style.visibility !== "hidden" &&
                    style.display !== "none"
                );
            }

            function accessibleName(element) {
                const ids = (
                    element.getAttribute("aria-labelledby") || ""
                ).split(/\s+/).filter(Boolean);

                const labelled = ids.map(
                    id => document.getElementById(id)?.textContent || "",
                ).join(" ");

                return (
                    element.getAttribute("aria-label") ||
                    labelled ||
                    element.innerText ||
                    element.getAttribute("title") ||
                    element.querySelector("img")?.alt ||
                    element.querySelector("svg title")?.textContent ||
                    ""
                ).trim();
            }

            const controls = [
                ...document.querySelectorAll(
                    "button, a[href], [role=button], [role=tab], input, select, textarea",
                ),
            ].filter(visible).map(element => ({
                tag: element.tagName,
                name: accessibleName(element),
                role: element.getAttribute("role"),
                type: element.getAttribute("type"),
                disabled:
                    element.disabled === true ||
                    element.getAttribute("aria-disabled") === "true",
                href: element.getAttribute("href")?.split("?")[0] || null,
                required: element.required === true,
                hasLabel: Boolean(
                    element.labels?.length ||
                    element.getAttribute("aria-label") ||
                    element.getAttribute("aria-labelledby"),
                ),
            }));

            const dialogs = [
                ...document.querySelectorAll(
                    "dialog, [role=dialog], [aria-modal=true]",
                ),
            ].filter(visible).map(element => ({
                role: element.getAttribute("role"),
                modal: element.getAttribute("aria-modal"),
                heading:
                    element.querySelector("h1,h2,h3")?.innerText || "",
            }));

            return {
                title: document.title,
                language: document.documentElement.lang,
                direction: document.documentElement.dir,
                viewport: window.innerWidth,
                documentWidth: document.documentElement.scrollWidth,
                horizontalOverflow:
                    document.documentElement.scrollWidth >
                    window.innerWidth + 3,
                headings: [
                    ...document.querySelectorAll("h1,h2,h3"),
                ].filter(visible).map(
                    element => element.innerText.trim(),
                ),
                controls,
                dialogs,
                forms: document.querySelectorAll("form").length,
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

        const finalUrl = new URL(page.url());

        const entry = {
            account,
            role,
            device: device.name,
            requested: route,
            finalPath: finalUrl.pathname + finalUrl.search,
            status: response?.status(),
            durationMs: Date.now() - started,
            ...data,
        };

        const filename = safeName(
            device.name + "_" + route,
        ) + ".png";

        entry.screenshot = path.join(
            account,
            filename,
        );

        await screenshot(
            page,
            path.join(folder, filename),
        );

        report.pages.push(entry);

        if (entry.finalPath !== route) {
            report.issues.push({
                account,
                device: device.name,
                route,
                type: "redirect_requires_review",
                destination: entry.finalPath,
            });
        }

        if (data.horizontalOverflow) {
            report.issues.push({
                account,
                device: device.name,
                route,
                type: "horizontal_overflow",
                viewport: data.viewport,
                actual: data.documentWidth,
            });
        }

        for (const control of data.controls) {
            if (
                ["BUTTON", "A"].includes(control.tag) &&
                !control.name
            ) {
                report.issues.push({
                    account,
                    device: device.name,
                    route,
                    type: "unnamed_control",
                    control,
                });
            }
        }

        if (data.brokenImages.length) {
            report.issues.push({
                account,
                device: device.name,
                route,
                type: "broken_images",
                images: data.brokenImages,
            });
        }

        await saveReport();

        // Avoid creating artificial rate-limit failures.
        await page.waitForTimeout(1200);

    } catch (error) {
        report.issues.push({
            account,
            device: device.name,
            route,
            type: "page_inspection_failed",
            message: error.message,
        });

        await saveReport();
    }
}

async function manualFlow(page, account, role, folder) {
    const scenarios = {
        customer: [
            "Open catalog, pagination, product details and account icon.",
            "Check cart, checkout and order history.",
            "Check services, equipment, experts and AI.",
        ],

        partner: [
            "Open partner dashboard and verification request.",
            "Check whether verification opens as a modal.",
            "Inspect document upload, scan status and submit button.",
            "Check organization and partner activation.",
            "Check listings, fulfillment, returns and settlements.",
        ],

        admin: [
            "Open verification requests and inspect document status.",
            "Inspect partner and organization approval workflow.",
            "Inspect finance, inventory, operations and customer care.",
            "Check disabled buttons and incorrect navigation.",
        ],

        employee: [
            "Check employee dashboard and assigned operations.",
            "Check attendance and permissions.",
        ],
    };

    console.log("\nMANUAL FLOW:", role);

    for (const scenario of scenarios[role] || []) {
        console.log("- " + scenario);
    }

    console.log(
        "\nUse the browser to perform the flow.",
    );

    console.log(
        "Do not enter passwords, OTP codes or payment secrets during tracing.",
    );

    console.log(
        "Do not approve, delete, pay or modify real business records.",
    );

    let counter = 0;

    while (true) {
        const command = (
            await rl.question(
                "\nEnter = capture current screen | done = finish: ",
            )
        ).trim().toLowerCase();

        if (command === "done") {
            break;
        }

        counter++;

        const filename = `manual_${counter}.png`;

        await screenshot(
            page,
            path.join(folder, filename),
        );

        report.manualFlows.push({
            account,
            role,
            page: safeUrl(page.url()),
            screenshot: path.join(account, filename),
            capturedAt: new Date().toISOString(),
        });

        await saveReport();
    }
}

async function auditAccount(role, index) {
    const account = `${role}_${index}`;
    const folder = path.join(OUTPUT, account);

    await fs.mkdir(folder, {
        recursive: true,
    });

    const context = await browser.newContext({
        viewport: {
            width: 1440,
            height: 1000,
        },
    });

    const page = await context.newPage();

    if (role !== "guest") {
        await page.goto(BASE + "/auth/login");

        console.log(
            `\nLOGIN REQUIRED: ${account}`,
        );

        console.log(
            "Log in manually, complete 2FA if needed, and select the correct workspace.",
        );

        await rl.question(
            "Press Enter after reaching the dashboard: ",
        );

        report.accounts.push({
            account,
            role,
            initialPage: safeUrl(page.url()),
        });
    }

    attachListeners(page, account);

    // Block business mutations during automated inspection.
    // Authentication and workspace selection are done before this.
    const readOnly = async route => {
        const request = route.request();

        if (
            request.url().includes("/api/") &&
            !["GET", "HEAD", "OPTIONS"].includes(
                request.method(),
            )
        ) {
            report.issues.push({
                account,
                type: "mutation_blocked_during_readonly_audit",
                method: request.method(),
                endpoint: safeUrl(request.url()),
            });

            await route.abort("blockedbyclient");
            return;
        }

        await route.continue();
    };

    await context.route("**/*", readOnly);

    const selectedRoutes = [
        ...new Set([
            ...publicRoutes,
            ...(role === "guest" ? [] : accountRoutes),
            ...(routes[role] || []),
        ]),
    ];

    for (const device of devices) {
        await page.setViewportSize({
            width: device.width,
            height: device.height,
        });

        for (const route of selectedRoutes) {
            await inspectPage(
                page,
                account,
                role,
                device,
                route,
                folder,
            );
        }
    }

    if (role !== "guest") {
        await page.setViewportSize({
            width: 1440,
            height: 1000,
        });

        await context.tracing.start({
            screenshots: true,
            snapshots: true,
            sources: false,
        });

        try {
            await manualFlow(
                page,
                account,
                role,
                folder,
            );
        } finally {
            await context.tracing.stop({
                path: path.join(
                    folder,
                    "PRIVATE_FLOW_TRACE.zip",
                ),
            });
        }
    }

    await context.close();
    await saveReport();
}

try {
    await auditAccount("guest", 1);

    for (const role of [
        "customer",
        "partner",
        "admin",
        "employee",
    ]) {
        const answer = await rl.question(
            `How many ${role} accounts to audit? `,
        );

        const count = Math.min(
            10,
            Math.max(0, parseInt(answer, 10) || 0),
        );

        for (let index = 1; index <= count; index++) {
            await auditAccount(role, index);
        }
    }
} finally {
    report.finishedAt = new Date().toISOString();

    await saveReport();

    const summary = [
        "KHADRA FULL SYSTEM AUDIT",
        `Accounts: ${report.accounts.length}`,
        `Page visits: ${report.pages.length}`,
        `Controls: ${report.pages.reduce(
            (sum, page) => sum + page.controls.length, 0,
        )}`,
        `Findings requiring review: ${report.issues.length}`,
        `API errors: ${report.apiErrors.length}`,
        `Console errors: ${report.consoleErrors.length}`,
        `Manual captures: ${report.manualFlows.length}`,
        "",
        ...report.issues.map(
            issue => JSON.stringify(issue),
        ),
        "",
        "API ERRORS",
        ...report.apiErrors.map(
            error => JSON.stringify(error),
        ),
    ].join("\n");

    await fs.writeFile(
        path.join(OUTPUT, "AUDIT_SUMMARY.txt"),
        summary,
    );

    await browser.close();
    rl.close();

    console.log("\nAUDIT COMPLETED:", OUTPUT);
}