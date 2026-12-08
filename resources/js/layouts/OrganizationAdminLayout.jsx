import { useEffect, useState } from "react";
import { useAuth } from "../hooks/useAuth";
import { useLanguage } from "../hooks/useLanguage";
import { SitesPage } from "../pages/organization_admin/SitesPage";
import { DepartmentsPage } from "../pages/organization_admin/DepartmentsPage";
import { PositionsPage } from "../pages/organization_admin/PositionsPage";
import { EmployeesPage } from "../pages/organization_admin/EmployeesPage";
import { AttendancePoliciesPage } from "../pages/organization_admin/AttendancePoliciesPage";
import { WorkSchedulesPage } from "../pages/organization_admin/WorkSchedulesPage";
import { ScheduleAssignmentsPage } from "../pages/organization_admin/ScheduleAssignmentsPage";
import { AttendancePlanningPage } from "../pages/organization_admin/AttendancePlanningPage";
import { HolidaysPage } from "../pages/organization_admin/HolidaysPage";
import { BadgesPage } from "../pages/organization_admin/BadgesPage";
import { AttendanceDevicesPage } from "../pages/organization_admin/AttendanceDevicesPage";
import { AttendanceSessionsPage } from "../pages/organization_admin/AttendanceSessionsPage";

const navigationGroups = [
    {
        label: "workspace",
        items: [
            { id: "dashboard", icon: "dashboard" },
            { id: "sites", icon: "sites" },
            { id: "departments", icon: "departments" },
            { id: "positions", icon: "positions" },
            { id: "employees", icon: "employees" },
        ],
    },
    {
        label: "timeAndAttendance",
        items: [
            { id: "attendancePolicies", icon: "attendance" },
            { id: "schedules", icon: "schedules" },
            { id: "assignments", icon: "leaveRequests" },
            { id: "planning", icon: "dashboard" },
            { id: "attendanceSessions", icon: "attendance" },
            { id: "holidays", icon: "leaveRequests" },
            { id: "badges", icon: "employees" },
            { id: "attendanceDevices", icon: "sites" },
        ],
    },
    {
        items: [
            { id: "reports", icon: "reports" },
            { id: "settings", icon: "settings" },
        ],
    },
];
const navigation = navigationGroups.flatMap((group) => group.items);

function NavigationIcon({ name }) {
    const paths = {
        dashboard: <><rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" /><rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" /></>,
        sites: <><path d="M3 21h18M5 21V6l7-3 7 3v15M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4" /></>,
        departments: <><rect x="3" y="4" width="7" height="6" rx="1" /><rect x="14" y="4" width="7" height="6" rx="1" /><rect x="8.5" y="15" width="7" height="6" rx="1" /><path d="M6.5 10v2h11v-2M12 12v3" /></>,
        positions: <><rect x="3" y="7" width="18" height="14" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2" /></>,
        employees: <><circle cx="9" cy="8" r="3" /><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.6V20" /></>,
        attendance: <><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></>,
        leaveRequests: <><rect x="4" y="4" width="16" height="17" rx="2" /><path d="M8 2v4M16 2v4M4 9h16M8 13h3M8 17h6" /></>,
        schedules: <><circle cx="12" cy="12" r="9" /><path d="M12 7v5l4 2M3 12h2M19 12h2" /></>,
        reports: <><path d="M4 20V10M10 20V4M16 20v-7M22 20H2" /></>,
        settings: <><circle cx="12" cy="12" r="3" /><path d="m19.4 15 .1.1 1.1.9-1.1 1.9-1.4-.5a8 8 0 0 1-1.7 1l-.3 1.5h-2.2l-.3-1.5a8 8 0 0 1-1.7-1l-1.4.5-1.1-1.9 1.1-.9a7 7 0 0 1 0-2l-1.1-.9 1.1-1.9 1.4.5a8 8 0 0 1 1.7-1l.3-1.5h2.2l.3 1.5a8 8 0 0 1 1.7 1l1.4-.5 1.1 1.9-1.1.9a7 7 0 0 1 0 2Z" transform="translate(-1 -1)" /></>,
    };

    return <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round">{paths[name]}</svg>;
}

export function OrganizationAdminLayout() {
    const user = useAuth();
    const { language, setLanguage, t } = useLanguage();
    const [activeSection, setActiveSection] = useState("dashboard");
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [logoutModalOpen, setLogoutModalOpen] = useState(false);
    const [logoutSubmitting, setLogoutSubmitting] = useState(false);
    const [logoutError, setLogoutError] = useState(false);
    const [now, setNow] = useState(() => new Date());
    const currentItem = navigation.find((item) => item.id === activeSection) ?? navigation[0];
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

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
            const response = await fetch(event.currentTarget.action, {
                method: "POST",
                body: new FormData(event.currentTarget),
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
                <a className="admin-brand" href="/admin">
                    <img src="/assets/logo/logo.png" width="38" height="38" alt="" />
                    <span>AntaCheck<span className="admin-brand-subtitle">{t("organizationAdminShort")}</span></span>
                </a>
                <nav className="admin-nav">
                    {navigationGroups.map((group, groupIndex) => (
                        <div className="admin-nav-group" key={group.label ?? `group-${groupIndex}`}>
                            {group.label && <p className="admin-nav-label">{t(group.label)}</p>}
                            {group.items.map((item) => (
                                <button className={`admin-nav-item${activeSection === item.id ? " is-active" : ""}`} key={item.id} type="button" aria-current={activeSection === item.id ? "page" : undefined} onClick={() => { setActiveSection(item.id); setSidebarOpen(false); }}>
                                    <NavigationIcon name={item.icon} />
                                    <span>{t(item.id)}</span>
                                </button>
                            ))}
                        </div>
                    ))}
                </nav>
                <div className="admin-sidebar-footer">
                    <div className="admin-avatar" aria-hidden="true">{(user || "A").charAt(0).toUpperCase()}</div>
                    <div className="admin-user-details"><strong>{user}</strong><span>{t("organizationAdminShort")}</span></div>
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
                    <time className="admin-header-datetime" dateTime={now.toISOString()}>{new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { dateStyle: "full", timeStyle: "medium" }).format(now)}</time>
                    <div className="admin-topbar-actions">
                        <div className="admin-language-switch" role="group" aria-label={t("language")}>
                            <button type="button" lang="fr" aria-pressed={language === "fr"} onClick={() => setLanguage("fr")}>FR</button>
                            <button type="button" lang="en" aria-pressed={language === "en"} onClick={() => setLanguage("en")}>EN</button>
                        </div>
                        <span className="admin-topbar-user">{user}</span>
                    </div>
                </header>
                <main className="admin-content admin-content-wide">
                    {activeSection === "sites" ? <SitesPage /> : activeSection === "departments" ? <DepartmentsPage /> : activeSection === "positions" ? <PositionsPage /> : activeSection === "employees" ? <EmployeesPage /> : activeSection === "attendancePolicies" ? <AttendancePoliciesPage /> : activeSection === "schedules" ? <WorkSchedulesPage /> : activeSection === "assignments" ? <ScheduleAssignmentsPage /> : activeSection === "planning" ? <AttendancePlanningPage /> : activeSection === "attendanceSessions" ? <AttendanceSessionsPage /> : activeSection === "holidays" ? <HolidaysPage /> : activeSection === "badges" ? <BadgesPage /> : activeSection === "attendanceDevices" ? <AttendanceDevicesPage /> : activeSection === "dashboard" ? (
                        <>
                            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("overview")}</p><h1>{t("dashboard")}</h1><p>{t("welcome")}, {user}. {t("organizationDashboardIntro")}</p></div></div>
                            <section className="admin-welcome-card" aria-label={t("organizationDashboard")}>
                                <div className="admin-welcome-copy"><span className="admin-card-kicker">ANTACHECK</span><h2>{t("organizationDashboardTitle")}</h2><p>{t("organizationDashboardDescription")}</p></div>
                                <div className="admin-welcome-art" aria-hidden="true"><span className="admin-art-orbit admin-art-orbit-one" /><span className="admin-art-orbit admin-art-orbit-two" /><span className="admin-art-center">A</span></div>
                            </section>
                            <section className="admin-shortcuts" aria-labelledby="organization-shortcuts-heading">
                                <div className="admin-section-heading"><div><p className="admin-eyebrow">{t("quickAccess")}</p><h2 id="organization-shortcuts-heading">{t("organizationManagement")}</h2></div></div>
                                <div className="admin-shortcut-grid">
                                    {navigation.slice(1, 4).map((item) => <button className="admin-shortcut-card" type="button" key={item.id} onClick={() => setActiveSection(item.id)}><span className="admin-shortcut-icon"><NavigationIcon name={item.icon} /></span><span><strong>{t(item.id)}</strong><small>{t(`${item.id}Description`)}</small></span><span className="admin-shortcut-arrow" aria-hidden="true">→</span></button>)}
                                </div>
                            </section>
                        </>
                    ) : (
                        <section className="admin-placeholder"><span className="admin-placeholder-icon"><NavigationIcon name={currentItem.icon} /></span><p className="admin-eyebrow">{t("workspace")}</p><h1>{t(currentItem.id)}</h1><p>{t("sectionComingSoon")}</p></section>
                    )}
                </main>
            </div>

            {logoutModalOpen && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!logoutSubmitting && event.target === event.currentTarget) setLogoutModalOpen(false); }}>
                <section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="organization-logout-title" aria-describedby="organization-logout-description">
                    <span className="admin-modal-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg></span>
                    <h2 id="organization-logout-title">{t("confirmLogout")}</h2><p id="organization-logout-description">{t("logoutConfirmMessage")}</p>
                    {logoutError && <p className="admin-modal-error" role="alert">{t("logoutError")}</p>}
                    <div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" autoFocus disabled={logoutSubmitting} onClick={() => setLogoutModalOpen(false)}>{t("cancel")}</button><form method="post" action="/logout" onSubmit={handleLogoutSubmit}><input type="hidden" name="_token" value={csrfToken} /><button className="admin-modal-confirm" type="submit" disabled={logoutSubmitting}>{logoutSubmitting && <span className="admin-spinner" aria-hidden="true" />}{t(logoutSubmitting ? "signingOut" : "signOut")}</button></form></div>
                </section>
            </div>}
        </div>
    );
}
