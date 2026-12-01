import { createBrowserRouter, Navigate } from "react-router-dom";
import { useLanguage } from "../hooks/useLanguage";
import { RootLayout } from "../layouts/RootLayout";
import { SuperAdminLayout } from "../layouts/SuperAdminLayout";
import { LoginPage } from "../pages/auth/LoginPage";
import { RequireAuth } from "./RequireAuth";

function NotFound() {
    const { t } = useLanguage();

    return (
        <main className="admin-content">
            <h1>{t("notFound")}</h1>
            <a href="/login">{t("backToLogin")}</a>
        </main>
    );
}

export const router = createBrowserRouter([
    {
        element: <RootLayout />,
        children: [
            { path: "/", element: <Navigate to="/login" replace /> },
            { path: "/login", element: <LoginPage /> },
            {
                element: <RequireAuth />,
                children: [{ path: "/super-admin", element: <SuperAdminLayout /> }],
            },
            { path: "*", element: <NotFound /> },
        ],
    },
]);
