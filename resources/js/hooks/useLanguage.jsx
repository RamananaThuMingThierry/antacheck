import { createContext, useContext, useEffect, useState } from "react";
import { translations } from "../utils/i18n";

const LanguageContext = createContext(null);
const storageKey = "antacheck.language";

export function LanguageProvider({ children }) {
    const [language, setLanguage] = useState(() => {
        try {
            return localStorage.getItem(storageKey) === "en" ? "en" : "fr";
        } catch {
            return "fr";
        }
    });

    useEffect(() => {
        document.documentElement.lang = language;

        try {
            localStorage.setItem(storageKey, language);
        } catch {
            // The current language still applies when browser storage is unavailable.
        }
    }, [language]);

    const t = (key, values = {}) => {
        const message = translations[language][key] ?? key;
        return Object.entries(values).reduce((text, [name, value]) => text.replaceAll(`{${name}}`, String(value)), message);
    };

    return (
        <LanguageContext.Provider value={{ language, setLanguage, t }}>
            {children}
        </LanguageContext.Provider>
    );
}

export function useLanguage() {
    return useContext(LanguageContext);
}
