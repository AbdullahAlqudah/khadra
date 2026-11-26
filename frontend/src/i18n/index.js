import i18n from "i18next";
import { initReactI18next } from "react-i18next";

import ar from "./locales/ar/common.json";
import en from "./locales/en/common.json";

const savedLocale = localStorage.getItem("khadra_locale");

const defaultLocale = ["ar", "en"].includes(savedLocale)
    ? savedLocale
    : "ar";

function updateDocumentLanguage(language) {
    document.documentElement.lang = language;

    document.documentElement.dir =
        language === "ar" ? "rtl" : "ltr";

    localStorage.setItem("khadra_locale", language);
}

i18n.use(initReactI18next).init({
    resources: {
        ar: {
            translation: ar,
        },
        en: {
            translation: en,
        },
    },

    lng: defaultLocale,
    fallbackLng: "en",
    supportedLngs: ["ar", "en"],

    interpolation: {
        escapeValue: false,
    },
});

updateDocumentLanguage(defaultLocale);

i18n.on("languageChanged", updateDocumentLanguage);

export default i18n;