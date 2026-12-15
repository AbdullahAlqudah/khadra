import { useTranslation } from "react-i18next";
import { ShieldCheck, KeyRound, ChevronDown, Smartphone, Info } from "lucide-react";
import ChangePasswordForm from "../../components/account/ChangePasswordForm";
import TwoFactorSettings from "../../components/account/TwoFactorSettings";
import "../../styles/security.css";

export default function SecurityPage() {
    const { i18n } = useTranslation();

    const ar = i18n.language.startsWith("ar");
    const t = (arabic, english) => ar ? arabic : english;

    return (
        <div className="security-page" dir={ar ? "rtl" : "ltr"}>

            <header className="security-hero">
                <div className="security-hero-icon">
                    <ShieldCheck size={30} />
                </div>

                <div>
                    <span className="security-eyebrow">
                        {t("مركز الأمان", "Security Center")}
                    </span>

                    <h1>
                        {t("الأمان وحماية الحساب", "Account Security")}
                    </h1>

                    <p>
                        {t(
                            "تحكم بإعدادات الأمان واحمِ حسابك في خضراء.",
                            "Manage your security settings and protect your Khadra account."
                        )}
                    </p>
                </div>
            </header>

            <section className="security-card">

                <div className="security-card-heading">
                    <div className="security-icon">
                        <ShieldCheck size={25} />
                    </div>

                    <div>
                        <h2>
                            {t(
                                "المصادقة الثنائية",
                                "Two-Factor Authentication"
                            )}
                        </h2>

                        <p>
                            {t(
                                "طبقة حماية إضافية لحسابك.",
                                "An additional layer of protection for your account."
                            )}
                        </p>
                    </div>
                </div>

                <div className="security-notice">
                    <Info size={21} />

                    <div>
                        <strong>
                            {t("حماية الحساب الإداري", "Administrator protection")}
                        </strong>

                        <p>
                            {t(
                                "المصادقة الثنائية إلزامية للحسابات الإدارية قبل الوصول إلى لوحة التحكم.",
                                "Two-factor authentication is required for administrative access."
                            )}
                        </p>
                    </div>
                </div>

                <div className="security-steps">
                    {[
                        t("تأكيد الهوية", "Verify identity"),
                        t("ربط التطبيق", "Connect app"),
                        t("تأكيد الرمز", "Confirm code")
                    ].map((step, index) => (
                        <div className="security-step" key={step}>
                            <span>{index + 1}</span>
                            <strong>{step}</strong>
                        </div>
                    ))}
                </div>

                <div className="security-instructions">
                    <Smartphone size={25} />

                    <div>
                        <strong>
                            {t("طريقة الإعداد", "Setup instructions")}
                        </strong>

                        <ol>
                            <li>
                                {t(
                                    "أدخل كلمة مرور تسجيل الدخول في الحقل أدناه لبدء الإعداد.",
                                    "Enter your current login password below to begin setup."
                                )}
                            </li>

                            <li>
                                {t(
                                    "اربط حسابك بتطبيق Google Authenticator أو Microsoft Authenticator.",
                                    "Connect your account to Google Authenticator or Microsoft Authenticator."
                                )}
                            </li>

                            <li>
                                {t(
                                    "أدخل رمز التحقق المكون من 6 أرقام وأكمل التفعيل.",
                                    "Enter the six-digit verification code to finish setup."
                                )}
                            </li>
                        </ol>
                    </div>
                </div>

                <div className="security-factor-content">
                    <TwoFactorSettings />
                </div>

            </section>

            <details className="security-password-card">
                <summary>
                    <div className="security-icon">
                        <KeyRound size={23} />
                    </div>

                    <div className="security-password-title">
                        <h2>
                            {t("تغيير كلمة المرور", "Change Password")}
                        </h2>

                        <p>
                            {t(
                                "اضغط هنا لتحديث كلمة مرور حسابك.",
                                "Click here to update your account password."
                            )}
                        </p>
                    </div>

                    <ChevronDown
                        className="security-chevron"
                        size={22}
                    />
                </summary>

                <div className="security-password-content">
                    <ChangePasswordForm />
                </div>
            </details>

        </div>
    );
}