import { useState } from "react";
import { Link, useLoaderData, useRevalidator } from "react-router-dom";
import { useLanguage } from "../../hooks/useLanguage";

const organizationsUrl = "/super-admin/organizations";
const tabs = ["information", "admins", "offer", "subscriptions", "invoices"];

export function ManageOrganizationPage() {
    const { t } = useLanguage();
    const details = useLoaderData();
    const revalidator = useRevalidator();
    const [activeTab, setActiveTab] = useState("information");

    if (!details?.data) {
        return <div className="settings-page"><Link className="audit-filter-reset inline-block" to={organizationsUrl}>{t("backToOrganizations")}</Link><div className="settings-state settings-error" role="alert"><p>{t("organizationFormLoadError")}</p><button type="button" disabled={revalidator.state !== "idle"} onClick={() => revalidator.revalidate()}>{t("retry")}</button></div></div>;
    }

    const organization = details.data;
    const information = [
        ["organizationName", organization.name],
        ["organizationLegalName", organization.legal_name],
        ["organizationCode", organization.code],
        ["organizationSlug", organization.slug],
        ["NIF", organization.nif],
        ["STAT", organization.stat],
        ["RCS", organization.rcs],
        ["email", organization.email],
        ["organizationPhone", organization.phone],
        ["organizationSecondaryPhone", organization.secondary_phone],
        ["organizationWebsite", organization.website],
        ["organizationAddress", organization.address],
        ["organizationCity", organization.city],
        ["organizationCountry", organization.country],
        ["platform_timezone", organization.timezone],
        ["priceCurrency", organization.currency],
        ["status", organization.status ? t(`organizationStatus_${organization.status}`) : null],
    ];

    return (
        <div className="settings-page">
            <div className="admin-page-heading"><div><Link className="audit-filter-reset mb-3 inline-block" to={organizationsUrl}>{t("backToOrganizations")}</Link><p className="admin-eyebrow">{t("manageOrganization")}</p><h1>{organization.name}</h1><p>{organization.code}</p></div></div>
            <section className="settings-card" aria-label={t("organizationManagementTabs")}>
                <div className="settings-card-heading"><div className="flex flex-wrap gap-2" role="tablist" aria-label={t("organizationManagementTabs")}>
                    {tabs.map((tab) => <button key={tab} id={`organization-tab-${tab}`} type="button" role="tab" aria-selected={activeTab === tab} aria-controls="organization-tab-panel" className={`rounded-md border px-3 py-2 text-sm font-semibold ${activeTab === tab ? "border-[#176843] bg-[#edf6f0] text-[#176843]" : "border-[#e2e8e4] text-[#526057] hover:bg-[#f6f8f6]"}`} onClick={() => setActiveTab(tab)}>{t(`organizationTab_${tab}`)}</button>)}
                </div></div>
                <div id="organization-tab-panel" role="tabpanel" aria-labelledby={`organization-tab-${activeTab}`} className="p-4 sm:p-6">
                    {activeTab === "information" ? (
                        <>
                            <div className="mb-6 flex items-center gap-4 border-b border-[#edf0ee] pb-5">
                                {organization.logo_url ? <img className="size-24 rounded-xl border border-[#e8ede9] bg-white object-contain p-2" src={organization.logo_url} alt={t("organizationLogo")} /> : <div className="flex size-24 items-center justify-center rounded-xl border border-dashed border-[#cbd5ce] text-xs text-[#526057]">{t("noOrganizationLogo")}</div>}
                                <div><h2 className="text-lg font-semibold text-[#26342c]">{organization.name}</h2><p className="text-sm text-[#526057]">{organization.code}</p></div>
                            </div>
                            <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {information.map(([label, value]) => <div key={label}><dt className="text-xs font-semibold text-[#526057]">{t(label)}</dt><dd className="mt-1 whitespace-pre-wrap break-words text-sm text-[#26342c]">{value || "—"}</dd></div>)}
                            </dl>
                            <div className="mt-6"><Link className="settings-primary-button inline-flex items-center" to={`${organizationsUrl}/${organization.id}/edit`}>{t("editOrganization")}</Link></div>
                        </>
                    ) : <div className="settings-empty">{t("organizationTabComingSoon", { tab: t(`organizationTab_${activeTab}`) })}</div>}
                </div>
            </section>
        </div>
    );
}
