import { chromium } from "playwright";
import fs from "node:fs";
import path from "node:path";

const base = "http://localhost:5173";
const output = path.resolve("../");
const screenshots = path.join(output, "screenshots");

fs.mkdirSync(screenshots, { recursive: true });

const routes = [
    "/",
    "/auth/login",
    "/auth/register",
    "/catalog",
    "/services-hub",
    "/encyclopedia",
    "/growing-advisor",
    "/my-garden",
    "/experts",
    "/agricultural-services",
    "/equipment-rentals",
    "/membership-plans",
    "/agricultural-ai",
    "/customer-support",
    "/content-center",
    "/discover-services",
    "/workspaces",
    "/account/profile",
    "/account/security",
    "/account/organizations",
    "/account/verification",
    "/account/partner",
    "/customer/dashboard",
    "/customer/cart",
    "/customer/orders",
    "/partner/dashboard",
    "/employee/dashboard",
    "/admin/dashboard",
];

const protectedRoutes = routes.filter(route =>
    /^\/(account|customer|partner|employee|admin)(\/|$)/.test(route)
    || ["/workspaces", "/my-garden", "/agricultural-ai", "/customer-support"].includes(route)
);

const report = {
    startedAt: new Date().toISOString(),
    pages: [],
    issues: [],
    controls: [],
    blockedRequests: [],
    limitations: [
        "Guest browser tests only.",
        "No business mutations were allowed.",
        "Button inventory does not prove button functionality.",
        "Protected routes require authenticated acceptance tests.",
        "External destinations were not visited.",
    ],
};

const browser = await chromium.launch({
    headless: true,
});

function issue(severity, route, type, detail) {
    report.issues.push({
        severity,
        route,
        type,
        detail,
    });

    console.log(`[${severity}] ${route}: ${type} - ${detail}`);
}

function slug(value) {
    return value.replace(/[^a-z0-9]+/gi, "_") || "home";
}

async function inspect(context, route, device) {
    const page = await context.newPage();

    const errors = [];
    const apiErrors = [];
    const failedRequests = [];

    page.on("pageerror", error => {
        errors.push(error.message);
    });

    page.on("console", message => {
        if (message.type() === "error") {
            errors.push(message.text().slice(0, 500));
        }
    });

    page.on("response", response => {
        if (
            response.status() >= 400 &&
            response.url().includes("/api/")
        ) {
            apiErrors.push({
                status: response.status(),
                url: response.url(),
            });
        }
    });

    page.on("requestfailed", request => {
        const error = request.failure()?.errorText;

        if (error !== "net::ERR_ABORTED") {
            failedRequests.push({
                url: request.url(),
                error,
            });
        }
    });

    try {
        const response = await page.goto(base + route, {
            waitUntil: "domcontentloaded",
            timeout: 30000,
        });

        await page.locator("body").waitFor({
            state: "visible",
            timeout: 10000,
        });

        await page.waitForLoadState("networkidle", {
            timeout: 8000,
        }).catch(() => {});

        const result = await page.evaluate(() => {
            const visible = element => {
                const style = getComputedStyle(element);

                return element.getClientRects().length > 0 &&
                    style.visibility !== "hidden" &&
                    style.display !== "none";
            };

            const controls = Array.from(
                document.querySelectorAll(
                    "a, button, [role='button'], input[type='submit']"
                )
            ).filter(visible).map(element => ({
                tag: element.tagName,
                text: (
                    element.innerText ||
                    element.value ||
                    element.getAttribute("aria-label") ||
                    element.getAttribute("title") ||
                    element.querySelector("img")?.alt ||
                    element.querySelector("svg title")?.textContent ||
                    (element.getAttribute("aria-labelledby") || "")
                        .split(/\s+/)
                        .map(id => document.getElementById(id)?.textContent || "")
                        .join(" ").trim() ||
                    ""
                ).trim().slice(0, 150),
                href: element.getAttribute("href"),
                type: element.getAttribute("type"),
                disabled:
                    element.disabled === true ||
                    element.getAttribute("aria-disabled") === "true",
            }));

            return {
                title: document.title,
                language: document.documentElement.lang,
                direction: document.documentElement.dir,
                headings: Array.from(
                    document.querySelectorAll("h1,h2")
                ).filter(visible).map(
                    heading => heading.innerText.trim()
                ),
                body: document.body.innerText.slice(0, 2000),
                controls,
                viewportWidth: window.innerWidth,
                documentWidth: document.documentElement.scrollWidth,
            };
        });

        const finalUrl = page.url();
        const finalPath = new URL(finalUrl).pathname;

        report.pages.push({
            route,
            device,
            finalUrl,
            status: response?.status(),
            title: result.title,
            headings: result.headings,
            controls: result.controls.length,
            errors,
            apiErrors,
            failedRequests,
        });

        for (const error of errors) {
            // HTTP errors are classified by their actual API response below.
            if (/Failed to load resource.*status of 401/.test(error)) {
                continue;
            }

            issue("REVIEW", route, "Browser error", error);
        }

        for (const error of apiErrors) {
            if (!(
                error.status === 401 &&
                new URL(error.url).pathname === "/api/v1/auth/me"
            )) {
                issue(
                    "REVIEW",
                    route,
                    "API response",
                    `${error.status} ${error.url}`
                );
            }
        }

        if (!result.body.trim()) {
            issue("HIGH", route, "Empty page", device);
        }

        if (result.documentWidth > result.viewportWidth + 5) {
            issue("REVIEW", route, "Horizontal overflow", device);
        }

        if (
            protectedRoutes.includes(route) &&
            finalPath === route
        ) {
            issue(
                "HIGH",
                route,
                "Guest route protection review",
                "Protected URL remained active; inspect screenshot."
            );
        }

        for (const control of result.controls) {
            report.controls.push({
                route,
                device,
                ...control,
            });

            if (!control.text) {
                issue(
                    "REVIEW",
                    route,
                    "Unnamed control",
                    JSON.stringify(control)
                );
            }

            if (
                control.href === "#" ||
                control.href?.startsWith("javascript:")
            ) {
                issue(
                    "REVIEW",
                    route,
                    "Placeholder link",
                    control.text
                );
            }
        }

        await page.screenshot({
            path: path.join(
                screenshots,
                `${device}_${slug(route)}.png`
            ),
            fullPage: true,
            timeout: 15000,
        }).catch(error => {
            issue("REVIEW", route, "Screenshot failed", error.message);
        });

        console.log(
            `[VISITED] ${device} ${route} -> ${finalPath}`
        );

    } catch (error) {
        issue("HIGH", route, "Navigation failed", error.message);
    } finally {
        await page.close();
    }
}

try {
    for (const device of ["desktop", "mobile"]) {
        const context = await browser.newContext({
            viewport: device === "desktop"
                ? { width: 1440, height: 900 }
                : { width: 390, height: 844 },
            isMobile: device === "mobile",
            hasTouch: device === "mobile",
        });

        // Prevent business mutations during automated inspection.
        await context.route("**/*", async route => {
            const request = route.request();

            if (!["GET", "HEAD", "OPTIONS"].includes(request.method())) {
                report.blockedRequests.push({
                    method: request.method(),
                    url: request.url(),
                });

                return route.abort();
            }

            return route.continue();
        });

        for (const route of routes) {
            await inspect(context, route, device);
        }

        await context.close();
    }
} finally {
    await browser.close();

    report.finishedAt = new Date().toISOString();

    fs.writeFileSync(
        path.join(output, "KHADRA_BROWSER_AUDIT.json"),
        JSON.stringify(report, null, 2)
    );

    const summary = [
        "KHADRA BROWSER AUDIT",
        `Pages inspected: ${report.pages.length}`,
        `Controls discovered: ${report.controls.length}`,
        `Issues: ${report.issues.length}`,
        `High priority: ${
            report.issues.filter(i => i.severity === "HIGH").length
        }`,
        "",
        ...report.issues.map(issue =>
            `${issue.severity} | ${issue.route} | ${issue.type} | ${issue.detail}`
        ),
        "",
        "LIMITATIONS",
        ...report.limitations,
    ];

    fs.writeFileSync(
        path.join(output, "KHADRA_BROWSER_SUMMARY.txt"),
        summary.join("\n")
    );

    console.log(summary.join("\n"));
}