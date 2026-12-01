import { useEffect, useState } from "react";
import { useNavigate, useOutlet } from "react-router-dom";
import { useAuth } from "../hooks/useAuth";
import { useLanguage } from "../hooks/useLanguage";
import { AuditLogsPage } from "../pages/super_admin/AuditLogsPage";
import { SettingsPage } from "../pages/super_admin/SettingsPage";
import { ModulesPage } from "../pages/super_admin/ModulesPage";
import { ServicesPage } from "../pages/super_admin/ServicesPage";
import { PlansPage } from "../pages/super_admin/PlansPage";
import { SubscriptionsPage } from "../pages/super_admin/SubscriptionsPage";

const navigation = [
    { id: "dashboard", label: "dashboard", icon: "dashboard" },
    { id: "company", label: "company", icon: "company" },
    { id: "modules", label: "modules", icon: "modules" },
    { id: "services", label: "services", icon: "services" },
    { id: "offers", label: "offers", icon: "offers" },
    { id: "subscriptions", label: "subscriptions", icon: "subscriptions" },
    { id: "notifications", label: "notifications", icon: "notifications" },
    { id: "settings", label: "settings", icon: "settings" },
    { id: "auditLogs", label: "auditLogs", icon: "audit" },
];

function NavigationIcon({ name }) {
    const paths = {
        dashboard: <><rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" /><rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" /></>,
        settings: <><circle cx="12" cy="12" r="3" /><path d="m19.4 15 .1.1 1.1.9-1.1 1.9-1.4-.5a8 8 0 0 1-1.7 1l-.3 1.5h-2.2l-.3-1.5a8 8 0 0 1-1.7-1l-1.4.5-1.1-1.9 1.1-.9a7 7 0 0 1 0-2l-1.1-.9 1.1-1.9 1.4.5a8 8 0 0 1 1.7-1l.3-1.5h2.2l.3 1.5a8 8 0 0 1 1.7 1l1.4-.5 1.1 1.9-1.1.9a7 7 0 0 1 0 2Z" transform="translate(-1 -1)" /></>,
        company: <><path d="M3 21h18M5 21V6l7-3 7 3v15M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4" /></>,
        offers: <><path d="m20.6 13.4-7.2 7.2a2 2 0 0 1-2.8 0l-7.2-7.2a2 2 0 0 1 0-2.8l7.2-7.2A2 2 0 0 1 12 3h7a2 2 0 0 1 2 2v7a2 2 0 0 1-.4 1.4Z" /><circle cx="16" cy="8" r="1" /></>,
        modules: <><rect x="3" y="3" width="8" height="8" rx="2" /><rect x="13" y="3" width="8" height="8" rx="2" /><rect x="3" y="13" width="8" height="8" rx="2" /><rect x="13" y="13" width="8" height="8" rx="2" /></>,
        services: <><path d="M12 3v3M12 18v3M3 12h3M18 12h3" /><circle cx="12" cy="12" r="6" /><path d="m9.5 12 1.7 1.7 3.5-3.5" /></>,
        subscriptions: <><rect x="3" y="5" width="18" height="15" rx="2" /><path d="M7 3v4M17 3v4M3 10h18M7 14h3M7 17h6" /></>,
        notifications: <><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></>,
        audit: <><path d="M8 4H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3" /><rect x="8" y="2" width="8" height="4" rx="1" /><path d="M8 11h8M8 15h8M8 19h4" /></>,
    };

    return <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round">{paths[name]}</svg>;
}

export function SuperAdminLayout() {
    const user = useAuth();
    const { language, setLanguage, t } = useLanguage();
    const navigate = useNavigate();
    const organizationPage = useOutlet();
    const [selectedSection, setSelectedSection] = useState("dashboard");
    const activeSection = organizationPage ? "company" : selectedSection;
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [logoutModalOpen, setLogoutModalOpen] = useState(false);
    const [logoutSubmitting, setLogoutSubmitting] = useState(false);
    const [logoutError, setLogoutError] = useState(false);
    const [now, setNow] = useState(() => new Date());
    const currentItem = navigation.find((item) => item.id === activeSection) ?? navigation[0];
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function openSection(section) {
        setSidebarOpen(false);
        if (section === "company") {
            navigate("/super-admin/organizations");
            return;
        }

        setSelectedSection(section);
        if (organizationPage) navigate("/super-admin");
    }

    useEffect(() => {
        const timer = window.setInterval(() => setNow(new Date()), 1_000);
        return () => window.clearInterval(timer);
    }, []);

    useEffect(() => {
        if (!logoutModalOpen) return undefined;

        const closeOnEscape = (event) => {
            if (event.key === "Escape" && !logoutSubmitting) setLogoutModalOpen(false);
        };

        document.body.style.overflow = "hidden";
        window.addEventListener("keydown", closeOnEscape);

        return () => {
            document.body.style.overflow = "";
            window.removeEventListener("keydown", closeOnEscape);
        };
    }, [logoutModalOpen, logoutSubmitting]);

    async function handleLogoutSubmit(event) {
        event.preventDefault();

        if (logoutSubmitting) return;

        setLogoutSubmitting(true);
        setLogoutError(false);

        try {
            const form = event.currentTarget;
            const response = await fetch(form.action, {
                method: "POST",
                body: new FormData(form),
                credentials: "same-origin",
                headers: { Accept: "text/html" },
            });

            if (!response.ok) throw new Error("Logout failed");
            window.location.replace(response.url || "/login");
        } catch {
            setLogoutSubmitting(false);
            setLogoutError(true);
        }
    }

    return (
        <div className="admin-shell">
            {sidebarOpen && <button className="admin-overlay" type="button" aria-label={t("closeMenu")} onClick={() => setSidebarOpen(false)} />}

            <aside className={`admin-sidebar${sidebarOpen ? " is-open" : ""}`} aria-label={t("mainNavigation")}>
                <a className="admin-brand" href="/super-admin">
                    <img src="/assets/logo/logo.png" width="38" height="38" alt="" />
                    <span>AntaCheck<span className="admin-brand-subtitle">{t("superAdminShort")}</span></span>
                </a>

                <p className="admin-nav-label">{t("workspace")}</p>
                <nav className="admin-nav">
                    {navigation.map((item) => (
                        <button
                            className={`admin-nav-item${activeSection === item.id ? " is-active" : ""}`}
                            key={item.id}
                            type="button"
                            aria-current={activeSection === item.id ? "page" : undefined}
                            onClick={() => openSection(item.id)}
                        >
                            <NavigationIcon name={item.icon} />
                            <span>{t(item.label)}</span>
                            {item.id === "notifications" && <span className="admin-nav-dot" aria-hidden="true" />}
                        </button>
                    ))}
                </nav>

                <div className="admin-sidebar-footer">
                    <div className="admin-avatar" aria-hidden="true">{(user || "A").charAt(0).toUpperCase()}</div>
                    <div className="admin-user-details"><strong>{user}</strong><span>{t("superAdminShort")}</span></div>
                    <button className="admin-signout" type="button" aria-label={t("signOut")} title={t("signOut")} onClick={() => setLogoutModalOpen(true)}>
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
                    </button>
                </div>
            </aside>

            <div className="admin-main">
                <header className="admin-topbar">
                    <button className="admin-menu-toggle" type="button" aria-label={t("openMenu")} aria-expanded={sidebarOpen} onClick={() => setSidebarOpen(!sidebarOpen)}>
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                    <time className="admin-header-datetime" dateTime={now.toISOString()}>
                        {new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { dateStyle: "full", timeStyle: "medium" }).format(now)}
                    </time>
                    <div className="admin-topbar-actions">
                        <div className="admin-language-switch" role="group" aria-label={t("language")}>
                            <button type="button" lang="fr" aria-pressed={language === "fr"} onClick={() => setLanguage("fr")}>FR</button>
                            <button type="button" lang="en" aria-pressed={language === "en"} onClick={() => setLanguage("en")}>EN</button>
                        </div>
                        <span className="admin-topbar-user">{user}</span>
                    </div>
                </header>

                <main className={`admin-content${["company", "auditLogs", "settings", "modules", "services", "offers", "subscriptions"].includes(activeSection) ? " admin-content-wide" : ""}`}>
                    {organizationPage ?? (activeSection === "auditLogs" ? (
                        <AuditLogsPage />
                    ) : activeSection === "settings" ? (
                        <SettingsPage />
                    ) : activeSection === "modules" ? (
                        <ModulesPage />
                    ) : activeSection === "services" ? (
                        <ServicesPage />
                    ) : activeSection === "offers" ? (
                        <PlansPage />
                    ) : activeSection === "subscriptions" ? (
                        <SubscriptionsPage />
                    ) : activeSection === "dashboard" ? (
                        <>
                            <div className="admin-page-heading">
                                <div>
                                    <p className="admin-eyebrow">{t("overview")}</p>
                                    <h1>{t("dashboard")}</h1>
                                    <p>{t("welcome")}, {user}. {t("dashboardIntro")}</p>
                                </div>
                            </div>
                            <section className="admin-welcome-card" aria-label={t("platformOverview")}>
                                <div className="admin-welcome-copy">
                                    <span className="admin-card-kicker">ANTACHECK</span>
                                    <h2>{t("platformTitle")}</h2>
                                    <p>{t("platformDescription")}</p>
                                </div>
                                <div className="admin-welcome-art" aria-hidden="true">
                                    <span className="admin-art-orbit admin-art-orbit-one" />
                                    <span className="admin-art-orbit admin-art-orbit-two" />
                                    <span className="admin-art-center">A</span>
                                </div>
                            </section>
                            <section className="admin-shortcuts" aria-labelledby="shortcuts-heading">
                                <div className="admin-section-heading">
                                    <div><p className="admin-eyebrow">{t("quickAccess")}</p><h2 id="shortcuts-heading">{t("managePlatform")}</h2></div>
                                </div>
                                <div className="admin-shortcut-grid">
                                    {[navigation[2], navigation[5], navigation[8]].map((item) => (
                                        <button className="admin-shortcut-card" type="button" key={item.id} onClick={() => openSection(item.id)}>
                                            <span className="admin-shortcut-icon"><NavigationIcon name={item.icon} /></span>
                                            <span><strong>{t(item.label)}</strong><small>{t(`${item.id}Description`)}</small></span>
                                            <span className="admin-shortcut-arrow" aria-hidden="true">→</span>
                                        </button>
                                    ))}
                                </div>
                            </section>
                        </>
                    ) : (
                        <section className="admin-placeholder">
                            <span className="admin-placeholder-icon"><NavigationIcon name={currentItem.icon} /></span>
                            <p className="admin-eyebrow">{t("workspace")}</p>
                            <h1>{t(currentItem.label)}</h1>
                            <p>{t("sectionComingSoon")}</p>
                        </section>
                    ))}
                </main>
            </div>

            {logoutModalOpen && (
                <div className="admin-modal-backdrop" onMouseDown={(event) => {
                    if (!logoutSubmitting && event.target === event.currentTarget) setLogoutModalOpen(false);
                }}>
                    <section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title" aria-describedby="logout-modal-description">
                        <span className="admin-modal-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
                        </span>
                        <h2 id="logout-modal-title">{t("confirmLogout")}</h2>
                        <p id="logout-modal-description">{t("logoutConfirmMessage")}</p>
                        {logoutError && <p className="admin-modal-error" role="alert">{t("logoutError")}</p>}
                        <div className="admin-modal-actions">
                            <button className="admin-modal-cancel" type="button" autoFocus disabled={logoutSubmitting} onClick={() => setLogoutModalOpen(false)}>{t("cancel")}</button>
                            <form method="post" action="/logout" onSubmit={handleLogoutSubmit}>
                                <input type="hidden" name="_token" value={csrfToken} />
                                <button className="admin-modal-confirm" type="submit" disabled={logoutSubmitting}>
                                    {logoutSubmitting && <span className="admin-spinner" aria-hidden="true" />}
                                    {t(logoutSubmitting ? "signingOut" : "signOut")}
                                </button>
                            </form>
                        </div>
                    </section>
                </div>
            )}
        </div>
    );
}
