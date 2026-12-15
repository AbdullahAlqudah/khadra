export function businessReadiness(workspace) {
    const activities = Array.isArray(workspace?.activities)
        ? workspace.activities
        : [];

    const checks = [
        {
            key: "partnerVerification",
            value: workspace?.verification_status,
            expected: "verified",
        },
        {
            key: "partnerActivation",
            value: workspace?.status,
            expected: "active",
        },
    ];

    if (workspace?.owner_type === "organization") {
        checks.push(
            {
                key: "organizationVerification",
                value: workspace.organization_verification_status,
                expected: "verified",
            },
            {
                key: "organizationActivation",
                value: workspace.organization_status,
                expected: "active",
            }
        );
    }

    const operationalActivities = activities.filter(
        activity => activity.operational === true
    );

    const completed = checks.filter(
        check => check.value === check.expected
    ).length;

    return {
        checks,
        activities,
        operationalActivities,
        completed,
        total: checks.length,
        percentage: Math.round(completed / checks.length * 100),
        operational: workspace?.operational === true,
    };
}