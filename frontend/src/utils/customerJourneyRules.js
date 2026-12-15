function baseCustomerJourneyGroups(shoppingEnabled) {
    return [
        {
            id: "shopping",
            en: "Shop and manage orders",
            ar: "التسوق وإدارة الطلبات",
            actions: [
                {
                    path: "/catalog",
                    en: "Browse products",
                    ar: "تصفح المنتجات",
                    icon: "store",
                },
                ...(shoppingEnabled ? [
                    {
                        path: "/customer/cart",
                        en: "Shopping cart",
                        ar: "سلة المشتريات",
                        icon: "cart",
                    },
                    {
                        path: "/customer/orders",
                        en: "My orders",
                        ar: "طلباتي",
                        icon: "orders",
                    },
                ] : []),
            ],
        },
        {
            id: "growing",
            en: "Grow and care for plants",
            ar: "الزراعة والعناية بالنباتات",
            actions: [
                {
                    path: "/growing-advisor",
                    en: "Plan what to grow",
                    ar: "خطط لما تريد زراعته",
                    icon: "advisor",
                },
                {
                    path: "/encyclopedia",
                    en: "Learn about plants",
                    ar: "تعرف على النباتات",
                    icon: "book",
                },
                {
                    path: "/my-garden",
                    en: "Manage my garden",
                    ar: "إدارة حديقتي",
                    icon: "garden",
                },
            ],
        },
        {
            id: "services",
            en: "Get professional assistance",
            ar: "احصل على مساعدة متخصصة",
            actions: [
                {
                    path: "/experts",
                    en: "Find an expert",
                    ar: "ابحث عن خبير",
                    icon: "expert",
                },
                {
                    path: "/agricultural-services",
                    en: "Book agricultural services",
                    ar: "احجز الخدمات الزراعية",
                    icon: "calendar",
                },
                {
                    path: "/equipment-rentals",
                    en: "Rent equipment",
                    ar: "استأجر المعدات",
                    icon: "equipment",
                },
            ],
        },
        {
            id: "membership",
            en: "Manage your experience",
            ar: "إدارة تجربتك",
            actions: [
                {
                    path: "/membership-plans",
                    en: "Membership and wallet",
                    ar: "الاشتراكات والمحفظة",
                    icon: "wallet",
                },
                {
                    path: "/customer-support",
                    en: "Customer support",
                    ar: "دعم العملاء",
                    icon: "support",
                },
                {
                    path: "/account/profile",
                    en: "My profile",
                    ar: "ملفي الشخصي",
                    icon: "profile",
                },
            ],
        },
    ];
}

export function cartLineCount(lines) {
    return Array.isArray(lines) ? lines.length : null;
}

export function commerceStage(pathname) {
    if (pathname === "/customer/cart") {
        return "cart";
    }

    if (
        pathname === "/customer/orders" ||
        pathname.startsWith("/customer/orders/")
    ) {
        return "orders";
    }

    if (
        pathname === "/catalog" ||
        pathname.startsWith("/catalog/")
    ) {
        return "catalog";
    }

    return null;
}

export function growingStage(pathname) {
    const stages = {
        "/growing-advisor": "advisor",
        "/encyclopedia": "encyclopedia",
        "/my-garden": "garden",
        "/agricultural-services": "services",
    };

    return stages[pathname] ?? null;
}

export function customerJourneyGroups(shoppingEnabled) {
    const groups = baseCustomerJourneyGroups(shoppingEnabled);

    return groups.map(group => {
        if (!Array.isArray(group.actions)) return group;

        if (!group.actions.some(action =>
            Object.values(action).includes("/growing-advisor")
        )) return group;

        const example = group.actions.find(action =>
            Object.values(action).includes("/growing-advisor")
        );

        const ai = { ...example };

        for (const key of Object.keys(ai)) {
            if (ai[key] === "/growing-advisor") {
                ai[key] = "/agricultural-ai";
            }
        }

        ai.id = "agricultural-ai";
        ai.icon = "ai";
        ai.ar = "المساعد الزراعي الذكي";
        ai.en = "Agricultural AI";

        return {
            ...group,
            actions: [...group.actions, ai],
        };
    });
}