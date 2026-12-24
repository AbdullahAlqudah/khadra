import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";

import {
    Package,
    ClipboardList,
    Wallet,
    Warehouse,
    CalendarDays,
    LockKeyhole,
    ArrowRight,
    ShieldCheck,
    RotateCcw,
} from "lucide-react";

import {
    commercialCapabilities,
} from "../../utils/commercialCapabilities";

import "../../styles/commercial-workspace.css";

export default function CommercialWorkspace({
    workspace,
    canManage,
}) {
    const { i18n } = useTranslation();
    const ar = i18n.language.startsWith("ar");
    const t = (a, e) => ar ? a : e;

    const capabilities = commercialCapabilities(
        workspace,
        canManage
    );

    const labels = {
        listings: [t("منتجات السوق", "Marketplace products"), Package],
        orders: [t("طلبات المبيعات", "Sales orders"), ClipboardList],
        returns: [t("المرتجعات", "Returns"), RotateCcw],
        settlements: [t("المستحقات", "Settlements"), Wallet],
        supplierProducts: [t("منتجات التوريد", "Supply products"), Package],
        quotations: [t("عروض أسعار التوريد", "Supply quotations"), ClipboardList],
        purchaseOrders: [t("طلبات التوريد", "Purchase orders"), ClipboardList],
        nurseryInventory: [t("مخزون المشتل", "Nursery inventory"), Warehouse],
        production: [t("الإنتاج الزراعي", "Production"), Package],
        services: [t("طلبات الخدمات وعروضها", "Service requests and quotes"), ClipboardList],
        bookings: [t("المواعيد (عرض فقط)", "Appointments (read only)"), CalendarDays],
        consultations: [t("ملف الخبير والمواعيد", "Expert profile and appointments"), CalendarDays],
    };

    const reasons = {
        permission: t(
            "يتطلب صلاحية إدارة النشاط.",
            "Management permission required."
        ),
        workspace: t(
            "يتطلب استكمال اعتماد الحساب التجاري.",
            "Business account approval required."
        ),
        activity: t(
            "يتطلب اعتماد النشاط وتفعيله.",
            "Activity approval and activation required."
        ),
        organizationScope: t(
            "تتوفر هذه المساحة لمالك أو مدير المؤسسة المؤهل فقط.",
            "This workspace is available to an eligible organization owner or manager only."
        ),
        individualScope: t(
            "إدارة الملف المهني متاحة لحساب الخبير الفردي.",
            "Professional profile management is available to individual expert accounts."
        ),
        supplyQuotations: t(
            "لا توجد عروض توريد مستقلة هنا؛ تابع طلبات الشراء وردودها في إدارة التوريد.",
            "Separate supply quotations are not available here. Manage purchase orders and their responses in supplier management."
        ),
        unavailable: t(
            "لا توجد واجهة تشغيل مستقلة لهذه الوظيفة هنا حاليا.",
            "A dedicated workspace is not currently available here."
        ),
    };

    if (!capabilities.length) return null;

    return (
        <section
            className="cw-panel"
            aria-labelledby="commercial-workspace-title"
        >
            <header className="cw-header">
                <div>
                    <h2 id="commercial-workspace-title">
                        {t("مركز العمليات التجارية", "Commercial workspace")}
                    </h2>
                    <p>
                        {t(
                            "إدارة الوظائف حسب الأنشطة المسجلة والصلاحيات.",
                            "Manage operations according to your activities and permissions."
                        )}
                    </p>
                </div>

                <span className="cw-count">
                    {capabilities.filter(item => item.enabled).length}
                    {" / "}
                    {capabilities.length}
                    {" "}
                    {t("متاحة", "available")}
                </span>
            </header>

            <div className="cw-grid">
                {capabilities.map(item => {
                    const [label, Icon] = labels[item.key];

                    return (
                        <article
                            key={`${item.activity}:${item.key}`}
                            className="cw-card"
                        >
                            <div className="cw-icon">
                                <Icon size={24} aria-hidden="true" />
                            </div>

                            <h3>{label}</h3>

                            {item.enabled ? (
                                <Link
                                    className="cw-link"
                                    to={item.path}
                                    aria-label={t("فتح", "Open") + " — " + label}
                                >
                                    <span>{t("فتح", "Open")}</span>
                                    <ArrowRight size={18} aria-hidden="true" />
                                </Link>
                            ) : (
                                <div className="cw-reason">
                                    <LockKeyhole size={16} aria-hidden="true" />
                                    <span>{item.key === "quotations" && item.reason === "unavailable" ? reasons.supplyQuotations : reasons[item.reason]}</span>
                                </div>
                            )}
                        </article>
                    );
                })}
            </div>

            {canManage && capabilities.some(
                item => ["workspace", "activity"].includes(item.reason)
            ) && (
                <Link
                    to="/account/verification"
                    className="account-secondary cw-verification"
                >
                    <ShieldCheck size={18} aria-hidden="true" />
                    {t("متابعة الاعتماد والتوثيق", "Track approvals")}
                </Link>
            )}
        </section>
    );
}