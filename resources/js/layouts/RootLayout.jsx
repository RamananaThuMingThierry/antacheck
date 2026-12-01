import { Outlet } from "react-router-dom";
import { AuthProvider } from "../hooks/useAuth";
import { LanguageProvider } from "../hooks/useLanguage";

export function RootLayout() {
    return (
        <LanguageProvider>
            <AuthProvider>
                <Outlet />
            </AuthProvider>
        </LanguageProvider>
    );
}
