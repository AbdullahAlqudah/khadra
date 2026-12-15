import BusinessJourneyWorkspace from "./BusinessJourneyWorkspace";
import CustomerJourneyWorkspace from "./CustomerJourneyWorkspace";
import { useTranslation } from "react-i18next";

import {
    Sprout,
    UserRound,
    ShieldCheck,
    BriefcaseBusiness,
} from "lucide-react";

import { useAuthStore } from "../../stores/authStore";
import { useWorkspaceStore } from "../../stores/workspaceStore";

export default function DashboardOverview({ type }) {
    const { i18n } = useTranslation();
    const ar = i18n.language === "ar";

    const user = useAuthStore((state) => state.user);

    const workspace = useWorkspaceStore(
        (state) => state.activeWorkspace
    );

    const descriptions = {
        customer: ar
            ? "مساحتك لإدارة احتياجاتك وتجاربك الزراعية."
            : "Your workspace for managing your agricultural needs.",

        partner: ar
            ? "مساحتك لإدارة أنشطتك وشراكتك مع خضراء."
            : "Manage your activities and partnership with KHADRA.",

        employee: ar
            ? "مساحتك لإدارة مهامك ومسؤولياتك الوظيفية."
            : "Manage your tasks and professional responsibilities.",

        admin: ar
            ? "مساحة إدارة ومتابعة أنظمة منصة خضراء."
            : "Manage and monitor the KHADRA platform.",
    };

    const names = {
        customer: ar ? "عميل" : "Customer",
        partner: ar ? "شريك" : "Partner",
        employee: ar ? "موظف" : "Employee",
        admin: ar ? "إدارة" : "Administration",
    };

    const cards = [
        {
            icon: UserRound,
            label: ar ? "نوع مساحة العمل" : "Workspace type",
            value: names[type],
        },
        {
            icon: ShieldCheck,
            label: ar ? "حالة الوصول" : "Access status",
            value: workspace?.operational
                ? ar ? "جاهز للعمل" : "Operational"
                : ar ? "وصول محدود" : "Limited access",
        },
        {
            icon: BriefcaseBusiness,
            label: ar ? "مساحة العمل" : "Workspace",
            value:
                workspace?.name ||
                workspace?.reference ||
                names[type],
        },
    ];

    return (
        <>
            <section className="dashboard-hero">
                <div>
                    <h2>
                        {ar ? "مرحباً، " : "Welcome, "}
                        {user?.name}
                    </h2>

                    <p>{descriptions[type]}</p>
                </div>

                <Sprout size={94} strokeWidth={1.2} />
            </section>

            <section className="dashboard-grid">
                {cards.map((card) => {
                    const Icon = card.icon;

                    return (
                        <article
                            key={card.label}
                            className="dashboard-card"
                        >
                            <div className="dashboard-card-icon">
                                <Icon size={22} />
                            </div>

                            <p className="dashboard-card-label">
                                {card.label}
                            </p>

                            <h3 className="dashboard-card-value">
                                {card.value}
                            </h3>
                        </article>
                    );
                })}
            </section>

            {["partner", "employee", "admin"].includes(type) ? (
                <BusinessJourneyWorkspace type={type} />
            ) : (
                <CustomerJourneyWorkspace />
            )}
            <section className="dashboard-card">
                <h2 className="text-lg font-bold mb-5">
                    {ar ? "معلومات الحساب" : "Account information"}
                </h2>

                <dl className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <dt className="dashboard-card-label">
                            {ar ? "الاسم" : "Name"}
                        </dt>

                        <dd>{user?.name}</dd>
                    </div>

                    <div>
                        <dt className="dashboard-card-label">
                            {ar ? "البريد الإلكتروني" : "Email"}
                        </dt>

                        <dd className="break-all">
                            {user?.email}
                        </dd>
                    </div>

                    <div>
                        <dt className="dashboard-card-label">
                            {ar ? "التحقق من البريد" : "Email verification"}
                        </dt>

                        <dd>
                            {user?.email_verified
                                ? ar ? "تم التحقق" : "Verified"
                                : ar ? "غير محقق" : "Unverified"}
                        </dd>
                    </div>

                    <div>
                        <dt className="dashboard-card-label">
                            {ar ? "مرجع مساحة العمل" : "Workspace reference"}
                        </dt>

                        <dd className="break-all">
                            {workspace?.reference || workspace?.key}
                        </dd>
                    </div>
                </dl>
            </section>
        </>
    );
}