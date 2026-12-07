import { createBrowserRouter, Navigate } from "react-router-dom";
import { useLanguage } from "../hooks/useLanguage";
import { RootLayout } from "../layouts/RootLayout";
import { SuperAdminLayout } from "../layouts/SuperAdminLayout";
import { OrganizationAdminLayout } from "../layouts/OrganizationAdminLayout";
import { LoginPage } from "../pages/auth/LoginPage";
import { FormOrganizationsPage, loadOrganizationForm } from "../pages/super_admin/FormOrganizationsPage";
import { OrganizationsPage } from "../pages/super_admin/OrganizationsPage";
import { ManageOrganizationPage } from "../pages/super_admin/ManageOrganizationPage";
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
                children: [
                    { path: "/admin", element: <OrganizationAdminLayout /> },
                    {
                        path: "/super-admin",
                        element: <SuperAdminLayout />,
                        children: [
                            {
                                path: "organizations",
                                children: [
                                    { index: true, element: <OrganizationsPage /> },
                                    { path: "create", element: <FormOrganizationsPage />, loader: loadOrganizationForm },
                                    { path: ":organizationId/edit", element: <FormOrganizationsPage />, loader: loadOrganizationForm },
                                    { path: ":organizationId/manage", element: <ManageOrganizationPage />, loader: loadOrganizationForm },
                                ],
                            },
                        ],
                    },
                ],
            },
            { path: "*", element: <NotFound /> },
        ],
    },
]);
