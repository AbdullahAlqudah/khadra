import { chromium } from "playwright";
import fs from "node:fs/promises";
import path from "node:path";

const base = "http://localhost:5173";
const output = process.env.KHADRA_AUDIT_OUTPUT;

const accounts = JSON.parse(
    process.env.KHADRA_AUDIT_ACCOUNTS || "[]"
);

delete process.env.KHADRA_AUDIT_ACCOUNTS;

if (accounts.length !== 4) {
    throw new Error("Four accounts are required.");
}

const report = {
    startedAt: new Date().toISOString(),
    accounts: [],
    pages: [],
    errors: [],
    apiErrors: [],
    verification: [],
    security: [],
    blockedMutations: [],
    screenshots: [],
};

const devices = [
    { name: "desktop", width: 1440, height: 1000 },
    { name: "tablet", width: 768, height: 1024 },
    { name: "mobile", width: 390, height: 844 },
];

const publicRoutes = [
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
    "/customer-support",
    "/system-health",
];

const routes = {

    admin: [
        "/admin/dashboard",
        "/admin/verifications",
        "/admin/organizations",
        "/admin/partners",
        "/admin/users",
        "/admin/roles",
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
        "/account/profile",
        "/account/security",
        "/account/preferences",
    ],

    partner: [
        "/partner/dashboard",
        "/account/organizations",
        "/account/verification",
        "/account/partner",
        "/partner/listings",
        "/partner/fulfillment",
        "/partner/returns",
        "/partner/settlements",
        "/account/profile",
        "/account/security",
        "/account/preferences",
        "/membership-plans",
        "/services-hub",
    ],

    customer: [
        "/customer/dashboard",
        "/customer/cart",
        "/customer/orders",
        "/catalog",
        "/my-garden",
        "/agricultural-ai",
        "/growing-advisor",
        "/customer-support",
        "/discover-services",
        "/equipment-rentals",
        "/membership-plans",
        "/account/profile",
        "/account/security",
        "/account/preferences",
    ],
};

let sequence = 0;

function clean(value) {
    return String(value || "")
        .replace(/Bearer\s+\S+/gi, "[TOKEN]")
        .replace(/[\w.+-]+@[\w.-]+\.[a-z]{2,}/gi, "[EMAIL]")
        .slice(0, 500);
}

function pathname(value) {
    try {
        return new URL(value).pathname;
    } catch {
        return "";
    }
}

async function save() {

    await fs.writeFile(
        path.join(output, "MASTER_BROWSER_REPORT.json"),
        JSON.stringify(report, null, 2)
    );
}

async function settle(page) {

    await page.waitForLoadState("domcontentloaded")
        .catch(() => {});

    await page.waitForLoadState("networkidle", {
        timeout: 4000,
    }).catch(() => {});

    await page.waitForTimeout(600);
}

async function capture(page, account, label) {

    if (page.isClosed()) return;

    const url = new URL(page.url());

    if (url.origin !== base) return;

    // Never capture authentication or 2FA enrollment screens.
    if (
        url.pathname.startsWith("/auth/") ||
        url.pathname === "/account/security"
    ) {
        return;
    }

    const filename = [
        account,
        String(++sequence).padStart(5, "0"),
        label,
        url.pathname.replace(/[^a-zA-Z0-9_-]/g, "_"),
    ].join("_") + ".png";

    await page.screenshot({
        path: path.join(output, filename),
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
            page.locator("canvas"),
            page.locator('img[alt*="QR" i]'),
        ],
    });

    report.screenshots.push({
        account,
        route: url.pathname,
        label,
        filename,
    });

    console.log("SCREENSHOT:", filename);
}

async function inspect(page) {

    return page.evaluate(() => {

        const visible = element =>
            element.getClientRects().length > 0 &&
            getComputedStyle(element).visibility !== "hidden";

        const controls = [
            ...document.querySelectorAll(
                "button,a[href],input,select,textarea,[role=button],[role=tab]"
            ),
        ].filter(visible).map(element => ({

            tag: element.tagName,

            name: (
                element.getAttribute("aria-label") ||
                element.innerText ||
                element.getAttribute("title") ||
                element.querySelector("img")?.alt ||
                element.querySelector("svg title")?.textContent ||
                ""
            ).trim().slice(0, 150),

            disabled:
                element.disabled === true ||
                element.getAttribute("aria-disabled") === "true",

            href: element.tagName === "A"
                ? element.getAttribute("href")
                : null,

            type: element.getAttribute("type"),
        }));

        return {
            title: document.title,

            headings: [
                ...document.querySelectorAll("h1,h2,h3"),
            ].filter(visible).map(
                element => element.innerText.slice(0, 150)
            ),

            controls,

            unnamedControls: controls.filter(
                control =>
                    !control.name &&
                    ["BUTTON", "A"].includes(control.tag)
            ).length,

            dialogs: [
                ...document.querySelectorAll(
                    "dialog,[role=dialog],[aria-modal=true]"
                ),
            ].filter(visible).length,

            overflow:
                document.documentElement.scrollWidth >
                innerWidth + 3,

            brokenImages: [
                ...document.images,
            ].filter(image =>
                visible(image) &&
                image.complete &&
                image.naturalWidth === 0
            ).length,
        };
    });
}

function attachEvents(page, account) {

    page.on("pageerror", error => {
        report.errors.push({
            account,
            route: pathname(page.url()),
            type: "javascript",
            message: clean(error.message),
        });
    });

    page.on("response", response => {

        if (
            response.url().includes("/api/") &&
            response.status() >= 400
        ) {

            report.apiErrors.push({
                account,
                route: pathname(page.url()),
                endpoint: pathname(response.url()),
                status: response.status(),
                method: response.request().method(),
                retryAfter:
                    response.headers()["retry-after"] || null,
            });
        }
    });
}

async function visit(page, account, route, device) {

    console.log(account, device, route);

    try {

        const response = await page.goto(base + route, {
            waitUntil: "domcontentloaded",
            timeout: 30000,
        });

        await settle(page);

        const final = pathname(page.url());

        const details = await inspect(page);

        report.pages.push({
            account,
            device,
            requested: route,
            final,
            status: response?.status(),
            redirected:
                pathname(base + route) !== final,
            ...details,
        });

        await capture(page, account, device);

    } catch (error) {

        report.errors.push({
            account,
            route,
            device,
            type: "navigation",
            message: clean(error.message),
        });
    }

    await save();
}

async function login(page, account) {

    await page.goto(base + "/auth/login");

    await settle(page);

    const email = page.locator(
        'input[type="email"],input[name="email"]'
    ).first();

    const password = page.locator(
        'input[type="password"]'
    ).first();

    await email.fill(account.email);
    await password.fill(account.password);

    account.password = "";

    const submit = page.locator(
        'button[type="submit"]'
    ).first();

    const loginResponse = page.waitForResponse(
        response =>
            pathname(response.url()) === "/api/v1/auth/login" &&
            response.request().method() === "POST",
        { timeout: 30000 }
    ).catch(() => null);

    await submit.click();

    const response = await loginResponse;

    if (!response || response.status() >= 400) {
        throw new Error(
            "Login failed: " + (response?.status() || "no response")
        );
    }

    await settle(page);

    if (
        response.status() === 202 ||
        pathname(page.url()).includes("two-factor")
    ) {

        console.log("\n====================================");
        console.log("ENTER THE 2FA CODE IN CHROMIUM NOW");
        console.log("Waiting up to 5 minutes...");
        console.log("====================================\n");

        await page.waitForURL(
            url => !url.pathname.startsWith("/auth/"),
            { timeout: 300000 }
        );
    }

    await settle(page);

    // Verify authenticated identity using the real session.
    const identity = await page.evaluate(async () => {

        const response = await fetch(
            "http://localhost:8000/api/v1/auth/me",
            {
                credentials: "include",
                headers: { Accept: "application/json" },
            }
        );

        if (!response.ok) {
            return { status: response.status };
        }

        const body = await response.json();

        return {
            status: response.status,
            email: body.data?.user?.email || body.data?.email,
        };
    });

    if (
        identity.status !== 200 ||
        identity.email?.toLowerCase() !== account.email.toLowerCase()
    ) {
        throw new Error("Authenticated identity could not be verified.");
    }

    console.log("LOGIN VERIFIED:", account.name);

    if (
        pathname(page.url()) === "/workspaces" ||
        pathname(page.url()) === "/legal/consent"
    ) {

        console.log(
            "Select the correct workspace or complete required consent in Chromium."
        );

        await page.waitForURL(
            url => url.pathname.startsWith("/" + account.role + "/"),
            { timeout: 300000 }
        );
    }

    await settle(page);
}

async function verificationAudit(page, account) {

    const start = account.role === "admin"
        ? "/admin/verifications"
        : "/account/verification";

    await page.goto(base + start);

    await settle(page);

    await capture(page, account.name, "verification_list");

    const links = await page.locator("a[href]").evaluateAll(
        elements => [...new Set(
            elements.map(element => element.href)
        )].filter(href => {
            const url = new URL(href);

            return url.origin === location.origin &&
                (
                    url.pathname.startsWith("/account/verification/") ||
                    url.pathname.startsWith("/admin/verifications/")
                );
        }).slice(0, 30)
    );

    const safeButtons = [
        /عرض التفاصيل|view details|show details/i,
        /عرض الطلب|view request/i,
        /عرض الوثائق|view documents/i,
        /إضافة وثيقة|add document|upload document/i,
    ];

    for (const pattern of safeButtons) {

        const button = page.getByRole("button", {
            name: pattern,
        }).first();

        if (
            !(await button.count()) ||
            !(await button.isVisible()) ||
            !(await button.isEnabled())
        ) continue;

        try {

            await button.click({ timeout: 3000 });

            await settle(page);

            await capture(
                page,
                account.name,
                "verification_control"
            );

            report.verification.push({
                account: account.name,
                action: pattern.source,
                route: pathname(page.url()),
                ...(await inspect(page)),
            });

        } catch (error) {

            report.errors.push({
                account: account.name,
                type: "verification_control",
                message: clean(error.message),
            });
        }

        await page.goto(base + start);
        await settle(page);
    }

    for (const link of links) {

        await page.goto(link);

        await settle(page);

        await capture(
            page,
            account.name,
            "verification_details"
        );

        const details = await page.evaluate(() => ({

            statusLines: document.body.innerText
                .split("\n")
                .filter(line =>
                    /pending|scan|security|malware|approved|rejected|الفحص|بانتظار|قيد الانتظار|مقبول|مرفوض/i.test(line)
                ).slice(0, 50),

            buttons: [
                ...document.querySelectorAll("button"),
            ].map(button => ({
                text: button.innerText,
                disabled:
                    button.disabled ||
                    button.getAttribute("aria-disabled") === "true",
            })),

            fileInputs: document.querySelectorAll(
                'input[type="file"]'
            ).length,

            dialogs: document.querySelectorAll(
                "dialog,[role=dialog],[aria-modal=true]"
            ).length,
        }));

        report.verification.push({
            account: account.name,
            route: pathname(page.url()),
            ...details,
        });

        await save();
    }
}

async function securityAudit(page, account) {

    if (account.role === "admin") return;

    for (const endpoint of [
        "/api/v1/admin/dashboard/overview",
        "/api/v1/admin/users",
        "/api/v1/admin/organizations",
        "/api/v1/admin/partners",
    ]) {

        const status = await page.evaluate(async endpoint => {

            const response = await fetch(
                "http://localhost:8000" + endpoint,
                {
                    credentials: "include",
                    headers: { Accept: "application/json" },
                }
            );

            return response.status;

        }, endpoint).catch(() => 0);

        report.security.push({
            account: account.name,
            endpoint,
            status,
            result:
                status === 401 || status === 403
                    ? "ACCESS_DENIED"
                    : status >= 200 && status < 300
                        ? "UNEXPECTED_ACCESS"
                        : "INCONCLUSIVE",
        });
    }
}

const browser = await chromium.launch({
    headless: false,
    slowMo: 50,
});

try {

    // ADMIN IS ALWAYS FIRST.
    for (const account of accounts) {

        const context = await browser.newContext({
            viewport: { width: 1440, height: 1000 },
        });

        const page = await context.newPage();

        attachEvents(page, account.name);

        let authenticated = false;

        try {

            console.log("\nACCOUNT:", account.name);

            await login(page, account);

            authenticated = true;

            report.accounts.push({
                account: account.name,
                role: account.role,
                authenticated: true,
            });

            // Protect original business records.
            // Allow authentication and workspace selection only.
            await page.route("**/*", async route => {

                const request = route.request();
                const url = new URL(request.url());

                const api =
                    url.origin === "http://localhost:8000" &&
                    url.pathname.startsWith("/api/");

                const mutation =
                    !["GET", "HEAD", "OPTIONS"].includes(
                        request.method()
                    );

                const workspace =
                    /\/workspaces?\/(?:select|activate)$/.test(
                        url.pathname
                    );

                if (api && mutation && !workspace) {

                    report.blockedMutations.push({
                        account: account.name,
                        method: request.method(),
                        endpoint: url.pathname,
                    });

                    await route.abort("blockedbyclient");
                    return;
                }

                await route.continue();
            });

            // Verification is inspected immediately.
            if (
                account.role === "admin" ||
                account.role === "partner"
            ) {
                await verificationAudit(page, account)
                    .catch(error => {
                        report.errors.push({
                            account: account.name,
                            type: "verification",
                            message: clean(error.message),
                        });
                    });
            }

            // Keep the SAME page to preserve sessionStorage.
            for (const device of devices) {

                await page.setViewportSize({
                    width: device.width,
                    height: device.height,
                });

                for (const route of routes[account.role]) {

                    await visit(
                        page,
                        account.name,
                        route,
                        device.name
                    );

                    await page.waitForTimeout(800);
                }
            }

            await securityAudit(page, account);

        } catch (error) {

            if (!authenticated) {
                report.accounts.push({
                    account: account.name,
                    role: account.role,
                    authenticated: false,
                });
            }

            report.errors.push({
                account: account.name,
                type: "account_audit",
                message: clean(error.message),
            });

            console.error(
                "ACCOUNT FAILED:",
                account.name,
                clean(error.message)
            );

        } finally {

            await save();
            await context.close();
        }
    }

    // PUBLIC PAGES AFTER ALL ACCOUNTS.
    const context = await browser.newContext();
    const page = await context.newPage();

    attachEvents(page, "guest");

    await page.route("**/*", async route => {

        const request = route.request();

        if (
            request.url().includes("/api/") &&
            !["GET", "HEAD", "OPTIONS"].includes(
                request.method()
            )
        ) {
            await route.abort("blockedbyclient");
            return;
        }

        await route.continue();
    });

    for (const device of devices) {

        await page.setViewportSize({
            width: device.width,
            height: device.height,
        });

        for (const route of publicRoutes) {

            await visit(
                page,
                "guest",
                route,
                device.name
            );
        }
    }

    await context.close();

} finally {

    report.finishedAt = new Date().toISOString();

    await save();

    await browser.close();

    console.log("\n====================================");
    console.log(
        "VERIFIED ACCOUNTS:",
        report.accounts.filter(a => a.authenticated).length,
        "/",
        accounts.length
    );
    console.log("PAGES:", report.pages.length);
    console.log("SCREENSHOTS:", report.screenshots.length);
    console.log("API ERRORS:", report.apiErrors.length);
    console.log("BROWSER ERRORS:", report.errors.length);
    console.log("VERIFICATION:", report.verification.length);
    console.log("====================================");

    if (
        report.accounts.filter(a => a.authenticated).length !==
        accounts.length
    ) {
        process.exitCode = 1;
    }
}