import { useAuth } from "../hooks/useAuth";
import { useLanguage } from "../hooks/useLanguage";

export function SuperAdminLayout() {
    const user = useAuth();
    const { t } = useLanguage();
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    return (
        <main className="admin-page">
            <header className="admin-header">
                <div className="auth-brand">
                    <img src="/assets/logo/logo.png" width="36" height="36" alt="" />
                    <span>AntaCheck</span>
                </div>

                <form method="post" action="/logout">
                    <input type="hidden" name="_token" value={csrfToken} />
                    <button className="admin-logout" type="submit">{t("signOut")}</button>
                </form>
            </header>
            <section className="admin-content">
                <h1>{t("superAdmin")}</h1>
                <p>{t("welcome")}, {user}.</p>
            </section>
        </main>
    );
}
