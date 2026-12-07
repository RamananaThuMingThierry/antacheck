import { useEffect, useState } from "react";
import { Link, useLoaderData, useParams, useRevalidator } from "react-router-dom";
import { useLanguage } from "../../hooks/useLanguage";

const organizationsUrl = "/super-admin/organizations";
const tabs = ["information", "admins", "offer", "subscriptions", "subscription_history", "invoices"];
const availablePaymentAmount = (invoice) => Math.max(0, Number(invoice.remaining_amount ?? 0) - (invoice.payments ?? []).filter((payment) => ["pending", "processing"].includes(payment.status)).reduce((total, payment) => total + Number(payment.amount ?? 0), 0));
const priceForCycle = (prices = [], cycle) => prices
    .filter((price) => price.billing_cycle === cycle)
    .sort((a, b) => String(b.effective_from ?? "").localeCompare(String(a.effective_from ?? "")) || Number(b.id) - Number(a.id))[0] ?? null;

export function ManageOrganizationPage() {
    const { language, t } = useLanguage();
    const details = useLoaderData();
    const revalidator = useRevalidator();
    const { organizationId: organizationToken } = useParams();
    const [activeTab, setActiveTab] = useState("information");
    const [administrators, setAdministrators] = useState([]);
    const [administratorsLoading, setAdministratorsLoading] = useState(false);
    const [administratorsError, setAdministratorsError] = useState(false);
    const [administratorForm, setAdministratorForm] = useState({ pseudo: "", email: "", password: "", password_confirmation: "" });
    const [administratorErrors, setAdministratorErrors] = useState({});
    const [administratorSaving, setAdministratorSaving] = useState(false);
    const [administratorNotice, setAdministratorNotice] = useState(false);
    const [offerData, setOfferData] = useState(null);
    const [offerLoading, setOfferLoading] = useState(false);
    const [offerSaving, setOfferSaving] = useState(false);
    const [offerError, setOfferError] = useState(false);
    const [offerNotice, setOfferNotice] = useState(false);
    const [selectedPlanId, setSelectedPlanId] = useState("");
    const [billingCycle, setBillingCycle] = useState("monthly");
    const [selectedModuleItems, setSelectedModuleItems] = useState([]);
    const [subscriptionHistory, setSubscriptionHistory] = useState([]);
    const [subscriptionHistoryLoading, setSubscriptionHistoryLoading] = useState(false);
    const [subscriptionHistoryError, setSubscriptionHistoryError] = useState(false);
    const [invoices, setInvoices] = useState([]);
    const [invoicesLoading, setInvoicesLoading] = useState(false);
    const [invoicesError, setInvoicesError] = useState(false);
    const [invoiceSearch, setInvoiceSearch] = useState("");
    const [invoicePage, setInvoicePage] = useState(1);
    const [selectedInvoice, setSelectedInvoice] = useState(null);
    const [paymentInvoice, setPaymentInvoice] = useState(null);
    const [paymentMethods, setPaymentMethods] = useState([]);
    const [paymentMethodsError, setPaymentMethodsError] = useState(false);
    const [invoiceGenerating, setInvoiceGenerating] = useState(false);
    const [invoiceGenerateError, setInvoiceGenerateError] = useState(false);

    useEffect(() => {
        if (activeTab === "admins") loadAdministrators();
    }, [activeTab, organizationToken]);

    useEffect(() => {
        if (activeTab === "subscription_history") loadSubscriptionHistory();
    }, [activeTab, organizationToken]);

    useEffect(() => {
        if (["invoices", "subscriptions"].includes(activeTab)) {
            loadInvoices();
            if (activeTab === "invoices") loadPaymentMethods();
        }
    }, [activeTab, organizationToken]);

    useEffect(() => {
        if (["offer", "subscriptions"].includes(activeTab) && !offerData) loadOffer();
    }, [activeTab, organizationToken, offerData]);

    if (!details?.data) {
        return <div className="settings-page"><Link className="audit-filter-reset inline-block" to={organizationsUrl}>{t("backToOrganizations")}</Link><div className="settings-state settings-error" role="alert"><p>{t("organizationFormLoadError")}</p><button type="button" disabled={revalidator.state !== "idle"} onClick={() => revalidator.revalidate()}>{t("retry")}</button></div></div>;
    }

    const organization = details.data;

    async function loadAdministrators() {
        setAdministratorsLoading(true);
        setAdministratorsError(false);
        try {
            const response = await fetch(`${organizationsUrl}/${organizationToken}/administrators`, { credentials: "same-origin", headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Load failed");
            const result = await response.json();
            setAdministrators(result.data ?? []);
        } catch {
            setAdministratorsError(true);
        } finally {
            setAdministratorsLoading(false);
        }
    }

    async function loadSubscriptionHistory() {
        setSubscriptionHistoryLoading(true);
        setSubscriptionHistoryError(false);
        try {
            const response = await fetch(`${organizationsUrl}/${organizationToken}/subscription-history`, { credentials: "same-origin", headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Load failed");
            const result = await response.json();
            setSubscriptionHistory(result.data ?? []);
        } catch {
            setSubscriptionHistoryError(true);
        } finally {
            setSubscriptionHistoryLoading(false);
        }
    }

    async function loadInvoices() {
        setInvoicesLoading(true);
        setInvoicesError(false);
        try {
            const response = await fetch(`${organizationsUrl}/${organizationToken}/invoices`, { credentials: "same-origin", headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Load failed");
            const result = await response.json();
            const rows = result.data ?? [];
            setInvoices(rows);
            return rows;
        } catch {
            setInvoicesError(true);
        } finally {
            setInvoicesLoading(false);
        }
    }

    async function loadPaymentMethods() {
        setPaymentMethodsError(false);
        try {
            const response = await fetch("/super-admin/settings/payment-methods", { credentials: "same-origin", headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Load failed");
            const result = await response.json();
            setPaymentMethods((result.data ?? []).filter((method) => method.is_active));
        } catch {
            setPaymentMethodsError(true);
        }
    }

    async function createInvoicePayment(invoice, values) {
        const body = new FormData();
        Object.entries(values).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== "") body.append(key, value);
        });
        const response = await fetch(`${organizationsUrl}/${organizationToken}/invoices/${invoice.id}/payments`, {
            method: "POST",
            credentials: "same-origin",
            headers: { Accept: "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
            body,
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? t("organizationInvoicePaymentError"));
        const rows = await loadInvoices();
        const updatedInvoice = rows?.find((item) => Number(item.id) === Number(invoice.id)) ?? null;
        setSelectedInvoice((current) => current && Number(current.id) === Number(invoice.id) ? updatedInvoice : current);
        setPaymentInvoice((current) => current && Number(current.id) === Number(invoice.id) ? updatedInvoice : current);
    }

    async function verifyInvoicePayment(invoice, paymentId) {
        const response = await fetch(`${organizationsUrl}/${organizationToken}/invoices/${invoice.id}/payments/${paymentId}/verify`, {
            method: "PATCH",
            credentials: "same-origin",
            headers: { Accept: "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? t("organizationInvoicePaymentError"));
        const rows = await loadInvoices();
        const updatedInvoice = rows?.find((item) => Number(item.id) === Number(invoice.id)) ?? null;
        setSelectedInvoice((current) => current && Number(current.id) === Number(invoice.id) ? updatedInvoice : current);
        setPaymentInvoice((current) => current && Number(current.id) === Number(invoice.id) ? updatedInvoice : current);
    }

    async function rejectInvoicePayment(invoice, paymentId, reason) {
        const response = await fetch(`${organizationsUrl}/${organizationToken}/invoices/${invoice.id}/payments/${paymentId}/reject`, {
            method: "PATCH",
            credentials: "same-origin",
            headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ rejection_reason: reason }),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? t("organizationInvoicePaymentError"));
        const rows = await loadInvoices();
        const updatedInvoice = rows?.find((item) => Number(item.id) === Number(invoice.id)) ?? null;
        setSelectedInvoice((current) => current && Number(current.id) === Number(invoice.id) ? updatedInvoice : current);
        setPaymentInvoice((current) => current && Number(current.id) === Number(invoice.id) ? updatedInvoice : current);
    }

    async function generateInvoice(subscriptionId) {
        if (invoiceGenerating) return;
        setInvoiceGenerating(true);
        setInvoiceGenerateError(false);
        try {
            const response = await fetch(`${organizationsUrl}/${organizationToken}/subscriptions/${subscriptionId}/invoice`, {
                method: "POST",
                credentials: "same-origin",
                headers: { Accept: "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
            });
            if (!response.ok) throw new Error("Generate failed");
            await loadInvoices();
        } catch {
            setInvoiceGenerateError(true);
        } finally {
            setInvoiceGenerating(false);
        }
    }

    async function createAdministrator(event) {
        event.preventDefault();
        if (administratorSaving) return;
        setAdministratorSaving(true);
        setAdministratorErrors({});
        setAdministratorNotice(false);

        try {
            const response = await fetch(`${organizationsUrl}/${organizationToken}/administrators`, {
                method: "POST",
                credentials: "same-origin",
                headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify(administratorForm),
            });
            const result = await response.json().catch(() => ({}));
            if (response.status === 422) {
                setAdministratorErrors(result.errors ?? {});
                return;
            }
            if (!response.ok) throw new Error("Save failed");
            setAdministratorForm({ pseudo: "", email: "", password: "", password_confirmation: "" });
            setAdministratorNotice(true);
            await loadAdministrators();
        } catch {
            setAdministratorErrors({ form: [t("organizationAdministratorSaveError")] });
        } finally {
            setAdministratorSaving(false);
        }
    }

    async function loadOffer() {
        setOfferLoading(true);
        setOfferError(false);
        try {
            const response = await fetch(`${organizationsUrl}/${organizationToken}/offer`, { credentials: "same-origin", headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Load failed");
            const result = await response.json();
            setOfferData(result);
            const planId = result.subscription?.plan_id ? String(result.subscription.plan_id) : "";
            const plan = result.plans?.find((item) => String(item.id) === planId);
            const savedCycle = result.subscription?.billing_cycle ?? "monthly";
            setSelectedPlanId(planId);
            setBillingCycle(priceForCycle(plan?.prices, savedCycle) ? savedCycle : (priceForCycle(plan?.prices, "monthly") ? "monthly" : (priceForCycle(plan?.prices, "yearly") ? "yearly" : savedCycle)));
            setSelectedModuleItems(result.selected_modules ?? []);
        } catch {
            setOfferError(true);
        } finally {
            setOfferLoading(false);
        }
    }

    function choosePlan(planId) {
        if (selectedPlanId === String(planId)) return;
        setSelectedPlanId(planId);
        const plan = offerData?.plans?.find((item) => String(item.id) === String(planId));
        const cycle = priceForCycle(plan?.prices, billingCycle) ? billingCycle : (priceForCycle(plan?.prices, "monthly") ? "monthly" : (priceForCycle(plan?.prices, "yearly") ? "yearly" : billingCycle));
        setBillingCycle(cycle);
        if (offerData?.subscription?.is_locked) {
            const includedIds = new Set((plan?.modules ?? []).map((module) => Number(module.id)));
            setSelectedModuleItems((current) => current.filter((item) => !includedIds.has(Number(item.module_id))));
        } else {
            setSelectedModuleItems([]);
        }
    }

    function changeBillingCycle(cycle) {
        setBillingCycle(cycle);
    }

    function toggleAddonModule(moduleId) {
        const id = Number(moduleId);
        const services = offerData?.services ?? [];
        setSelectedModuleItems((current) => current.some((item) => Number(item.module_id) === id)
            ? current.filter((item) => Number(item.module_id) !== id)
            : [...current, { module_id: id, unit_price: "0", service_ids: services.filter((service) => Number(service.module_id) === id).map((service) => Number(service.id)) }]);
    }

    function updateAddon(moduleId, changes) {
        setSelectedModuleItems((current) => current.map((item) => Number(item.module_id) === Number(moduleId) ? { ...item, ...changes } : item));
    }

    function toggleAddonService(moduleId, serviceId) {
        const service = Number(serviceId);
        const item = selectedModuleItems.find((entry) => Number(entry.module_id) === Number(moduleId));
        const serviceIds = item?.service_ids ?? [];
        updateAddon(moduleId, { service_ids: serviceIds.includes(service) ? serviceIds.filter((id) => id !== service) : [...serviceIds, service] });
    }

    async function saveOffer(event, includeAddons = false) {
        event.preventDefault();
        if (!selectedPlanId || offerSaving) return;
        setOfferSaving(true);
        setOfferError(false);
        setOfferNotice(false);
        try {
            const modulesToSave = includeAddons || offerData?.subscription?.is_locked || offerData?.subscription?.plan_id === Number(selectedPlanId) ? selectedModuleItems : [];
            const response = await fetch(`${organizationsUrl}/${organizationToken}/offer`, {
                method: "PUT",
                credentials: "same-origin",
                headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ plan_id: Number(selectedPlanId), billing_cycle: billingCycle, plan_price_id: selectedPlanPrice?.id ?? null, modules: modulesToSave.map((item) => ({ ...item, module_id: Number(item.module_id), unit_price: Number(item.unit_price) || 0, service_ids: item.service_ids.map(Number) })) }),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.errors ? Object.values(result.errors).flat()[0] : "Save failed");
            setOfferNotice(true);
            await loadOffer();
            await loadInvoices();
            if (!includeAddons) setActiveTab("subscriptions");
        } catch {
            setOfferError(true);
        } finally {
            setOfferSaving(false);
        }
    }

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
    const selectedPlan = offerData?.plans?.find((plan) => String(plan.id) === selectedPlanId);
    const currentPlan = offerData?.plans?.find((plan) => Number(plan.id) === Number(offerData?.subscription?.plan_id));
    const selectedPlanPrice = priceForCycle(selectedPlan?.prices, billingCycle);
    const baseModuleIds = new Set((selectedPlan?.modules ?? []).map((module) => Number(module.id)));
    const addonModules = (offerData?.modules ?? []).filter((module) => !baseModuleIds.has(Number(module.id)));
    const estimatedTotal = Number(selectedPlanPrice?.amount ?? 0) + selectedModuleItems.reduce((total, item) => total + (Number(item.unit_price) || 0), 0);
    const estimateCurrency = selectedPlanPrice?.currency ?? organization.currency;
    const formatAmount = (amount, currency) => {
        try {
            return new Intl.NumberFormat(language === "fr" ? "fr-FR" : "en-US", { style: "currency", currency, maximumFractionDigits: 2 }).format(Number(amount));
        } catch {
            return `${amount} ${currency}`;
        }
    };
    const filteredInvoices = invoices.filter((invoice) => [invoice.invoice_number, invoice.invoice_type, invoice.status, invoice.subscription_reference]
        .some((value) => String(value ?? "").toLowerCase().includes(invoiceSearch.trim().toLowerCase())));
    const invoiceRowsPerPage = 10;
    const invoiceLastPage = Math.max(1, Math.ceil(filteredInvoices.length / invoiceRowsPerPage));
    const visibleInvoices = filteredInvoices.slice((invoicePage - 1) * invoiceRowsPerPage, invoicePage * invoiceRowsPerPage);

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
                    ) : activeTab === "admins" ? (
                        <div className="grid gap-6">
                            <div>
                                <div className="settings-card-heading"><div><h2>{t("organizationAdministratorsTitle")}</h2><p>{t("organizationAdministratorsIntro", { name: organization.name })}</p></div></div>
                                {administratorsError ? <div className="settings-state settings-error" role="alert"><p>{t("organizationAdministratorsLoadError")}</p><button type="button" onClick={loadAdministrators}>{t("retry")}</button></div> : administratorsLoading ? <div className="settings-state" role="status">{t("loadingOrganizationAdministrators")}</div> : administrators.length === 0 ? <div className="settings-empty">{t("noOrganizationAdministrators")}</div> : (
                                    <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("name")}</th><th>{t("email")}</th><th>{t("status")}</th></tr></thead><tbody>{administrators.map((administrator) => <tr key={administrator.id}><td><strong>{administrator.name}</strong></td><td>{administrator.email}</td><td><span className={`settings-status status-${String(administrator.status).toLowerCase()}`}>{t(`userStatus_${administrator.status}`)}</span></td></tr>)}</tbody></table></div>
                                )}
                            </div>
                            <form className="settings-editor-form border-t border-[#edf0ee] pt-5" onSubmit={createAdministrator}>
                                <div><h2>{t("createOrganizationAdministrator")}</h2><p className="mt-1 text-sm text-[#526057]">{t("organizationAdministratorRoleNotice")}</p></div>
                                {administratorNotice && <p className="settings-notice" role="status">{t("organizationAdministratorCreated")}</p>}
                                {administratorErrors.form && <p className="settings-form-error" role="alert">{administratorErrors.form[0]}</p>}
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <label>{t("name")}<input required maxLength={255} value={administratorForm.pseudo} onChange={(event) => setAdministratorForm({ ...administratorForm, pseudo: event.target.value })} aria-invalid={Boolean(administratorErrors.pseudo)} />{administratorErrors.pseudo && <span className="settings-form-error">{administratorErrors.pseudo[0]}</span>}</label>
                                    <label>{t("email")}<input required type="email" maxLength={255} value={administratorForm.email} onChange={(event) => setAdministratorForm({ ...administratorForm, email: event.target.value })} aria-invalid={Boolean(administratorErrors.email)} />{administratorErrors.email && <span className="settings-form-error">{administratorErrors.email[0]}</span>}</label>
                                    <label>{t("password")}<input required type="password" minLength={8} autoComplete="new-password" value={administratorForm.password} onChange={(event) => setAdministratorForm({ ...administratorForm, password: event.target.value })} aria-invalid={Boolean(administratorErrors.password)} />{administratorErrors.password && <span className="settings-form-error">{administratorErrors.password[0]}</span>}</label>
                                    <label>{t("passwordConfirmation")}<input required type="password" minLength={8} autoComplete="new-password" value={administratorForm.password_confirmation} onChange={(event) => setAdministratorForm({ ...administratorForm, password_confirmation: event.target.value })} /></label>
                                </div>
                                <div className="admin-modal-actions"><button className="admin-modal-confirm" type="submit" disabled={administratorSaving}>{administratorSaving && <span className="admin-spinner" aria-hidden="true" />}{t(administratorSaving ? "saving" : "createOrganizationAdministrator")}</button></div>
                            </form>
                        </div>
                    ) : activeTab === "offer" ? (
                        offerLoading ? <div className="settings-state" role="status">{t("loadingOrganizationOffer")}</div> : offerError && !offerData ? <div className="settings-state settings-error" role="alert"><p>{t("organizationOfferLoadError")}</p><button type="button" onClick={loadOffer}>{t("retry")}</button></div> : offerData?.plans?.length ? (
                            <form className="settings-editor-form" onSubmit={(event) => saveOffer(event, false)}>
                                <div><h2>{t("chooseOrganizationOffer")}</h2><p className="mt-1 text-sm text-[#526057]">{t("organizationOfferIntro")}</p></div>
                                {offerNotice && <p className="settings-notice" role="status">{t("organizationOfferSaved")}</p>}
                                {offerError && <p className="settings-form-error" role="alert">{t("organizationOfferSaveError")}</p>}
                                {offerData?.subscription?.is_locked && <p className="settings-notice" role="status">{t("paidSubscriptionUpgradeNotice", { plan: currentPlan?.name ?? "" })}</p>}
                                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                    {offerData.plans.map((plan) => {
                                        const downgradeBlocked = offerData.subscription?.is_locked && Number(plan.id) !== Number(currentPlan?.id) && Number(plan.sort_order) <= Number(currentPlan?.sort_order);
                                        return <button key={plan.id} type="button" aria-pressed={selectedPlanId === String(plan.id)} disabled={downgradeBlocked} onClick={() => choosePlan(String(plan.id))} className={`grid content-start gap-3 rounded-xl border p-4 text-left transition ${downgradeBlocked ? "cursor-not-allowed border-[#e2e8e4] bg-[#f4f5f4] opacity-50" : selectedPlanId === String(plan.id) ? "border-[#176843] bg-[#f0f7f2] ring-2 ring-[#176843]/15" : "border-[#e2e8e4] bg-white hover:border-[#9eb7a6]"}`}>
                                        <span className="flex items-start justify-between gap-3"><span><strong className="block text-base text-[#26342c]">{plan.name}</strong><small className="text-[#526057]">{plan.code}</small></span><span className="size-4 rounded-full border border-[#9aa79e]" aria-hidden="true">{selectedPlanId === String(plan.id) && <span className="m-1 block size-2 rounded-full bg-[#176843]" />}</span></span>
                                        {plan.description && <span className="text-sm text-[#526057]">{plan.description}</span>}
                                        <span className="grid gap-1 border-y border-[#e8ede9] py-2 text-sm">{["monthly", "yearly"].map((cycle) => {
                                            const price = priceForCycle(plan.prices, cycle);
                                            return price ? <span key={cycle} className="flex justify-between gap-2"><span>{t(`billing_${cycle}`)}</span><strong>{formatAmount(price.amount, price.currency)}</strong></span> : null;
                                        }).filter(Boolean)}{!plan.prices?.length && <strong>{t(plan.is_custom ? "customPrice" : "noOfferPrice")}</strong>}</span>
                                        {plan.trial_days > 0 && <small className="text-[#526057]">{t("offerTrialDays", { count: plan.trial_days })}</small>}
                                        <span><small className="font-semibold text-[#526057]">{t("offerModulesIncluded")}</small><span className="mt-1 flex flex-wrap gap-1">{plan.modules?.length ? plan.modules.map((module) => <small key={module.id} className="rounded-full bg-[#edf2ee] px-2 py-1 text-[#35443a]">{module.name}</small>) : <small>{t("offerHasNoModules")}</small>}</span></span>
                                        </button>;
                                    })}
                                </div>
                                <div className="admin-modal-actions"><button className="admin-modal-confirm" type="submit" disabled={offerSaving || !selectedPlanId}>{offerSaving && <span className="admin-spinner" aria-hidden="true" />}{t(offerSaving ? "saving" : "saveOrganizationOffer")}</button></div>
                            </form>
                        ) : <div className="settings-empty">{t("noOrganizationOffers")}</div>
                    ) : activeTab === "subscriptions" ? (
                        offerLoading ? <div className="settings-state" role="status">{t("loadingOrganizationOffer")}</div> : offerError && !offerData ? <div className="settings-state settings-error" role="alert"><p>{t("organizationOfferLoadError")}</p><button type="button" onClick={loadOffer}>{t("retry")}</button></div> : offerData?.subscription && selectedPlan ? (
                            <AddonSubscriptionForm
                                t={t}
                                plan={selectedPlan}
                                subscription={offerData.subscription}
                                modules={addonModules}
                                services={offerData.services ?? []}
                                cycle={billingCycle}
                                planPrice={selectedPlanPrice}
                                onCycleChange={changeBillingCycle}
                                items={selectedModuleItems}
                                saving={offerSaving}
                                error={offerError}
                                notice={offerNotice}
                                invoice={invoices.find((invoice) => Number(invoice.subscription_id) === Number(offerData.subscription.id)) ?? null}
                                invoiceGenerating={invoiceGenerating}
                                invoiceGenerateError={invoiceGenerateError}
                                onGenerateInvoice={() => generateInvoice(offerData.subscription.id)}
                                onShowInvoices={() => setActiveTab("invoices")}
                                formatAmount={formatAmount}
                                onSubmit={(event) => saveOffer(event, true)}
                                locked={offerData.subscription.is_locked}
                                onToggleModule={toggleAddonModule}
                                onUpdateModule={updateAddon}
                                onToggleService={toggleAddonService}
                            />
                        ) : <div className="settings-empty grid gap-3"><p>{t("chooseOfferBeforeModules")}</p><button type="button" className="settings-primary-button justify-self-center" onClick={() => setActiveTab("offer")}>{t("goToChooseOffer")}</button></div>
                    ) : activeTab === "subscription_history" ? (
                        subscriptionHistoryLoading ? <div className="settings-state" role="status">{t("loadingSubscriptionHistory")}</div> : subscriptionHistoryError ? <div className="settings-state settings-error" role="alert"><p>{t("subscriptionHistoryLoadError")}</p><button type="button" onClick={loadSubscriptionHistory}>{t("retry")}</button></div> : subscriptionHistory.length === 0 ? <div className="settings-empty">{t("noSubscriptionHistory")}</div> : (
                            <div className="grid gap-4">
                                <h2 className="text-lg font-semibold text-[#26342c]">{t("subscriptionHistoryTitle")}</h2>
                                {subscriptionHistory.map((subscription) => <SubscriptionHistoryCard key={subscription.id} subscription={subscription} t={t} language={language} formatAmount={formatAmount} />)}
                            </div>
                        )
                    ) : activeTab === "invoices" ? (
                        <div className="grid gap-4">
                            <div className="flex flex-wrap items-end justify-between gap-3"><div><h2 className="text-lg font-semibold text-[#26342c]">{t("organizationInvoicesTitle")}</h2><p className="mt-1 text-sm text-[#69766d]">{t("organizationInvoicesIntro")}</p></div><label className="min-w-60 text-sm">{t("searchInvoices")}<input type="search" value={invoiceSearch} onChange={(event) => { setInvoiceSearch(event.target.value); setInvoicePage(1); }} /></label></div>
                            {invoicesLoading ? <div className="settings-state" role="status">{t("loadingOrganizationInvoices")}</div> : invoicesError ? <div className="settings-state settings-error" role="alert"><p>{t("organizationInvoicesLoadError")}</p><button type="button" onClick={loadInvoices}>{t("retry")}</button></div> : filteredInvoices.length === 0 ? <div className="settings-empty">{invoices.length ? t("noInvoiceMatches") : t("noOrganizationInvoices")}</div> : <>
                                <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("invoiceNumber")}</th><th>{t("invoiceTypeLabel")}</th><th>{t("invoiceIssuedAt")}</th><th>{t("invoiceDueAt")}</th><th>{t("invoiceTotal")}</th><th>{t("invoiceRemainingAmount")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead><tbody>{visibleInvoices.map((invoice) => <tr key={invoice.id}>
                                    <td><strong>{invoice.invoice_number ?? `${t("invoiceDraft")} #${invoice.id}`}</strong><small>{invoice.subscription_reference}</small></td>
                                    <td>{t(`invoiceType_${invoice.invoice_type}`)}</td>
                                    <td>{formatInvoiceDate(invoice.issued_at, language)}</td>
                                    <td>{formatInvoiceDate(invoice.due_at, language)}</td>
                                    <td>{formatAmount(invoice.total_amount, invoice.currency ?? "MGA")}</td>
                                    <td>{formatAmount(invoice.remaining_amount, invoice.currency ?? "MGA")}</td>
                                    <td><span className={`settings-status status-${String(invoice.status).toLowerCase()}`}>{t(`invoiceStatus_${invoice.status}`)}</span></td>
                                    <td><div className="settings-row-actions"><button type="button" onClick={() => setSelectedInvoice(invoice)}>{t("invoiceDetails")}</button>{availablePaymentAmount(invoice) > 0 && invoice.status !== "cancelled" && <button type="button" onClick={() => setPaymentInvoice(invoice)}>{t("makePayment")}</button>}</div></td>
                                </tr>)}</tbody></table></div>
                                <footer className="audit-pagination"><span>{t("showingRows")} {(invoicePage - 1) * invoiceRowsPerPage + 1}–{Math.min(invoicePage * invoiceRowsPerPage, filteredInvoices.length)} {t("of")} {filteredInvoices.length}</span><div><button type="button" aria-label={t("previousPage")} disabled={invoicePage <= 1} onClick={() => setInvoicePage(invoicePage - 1)}><span>{t("previousPage")}</span></button><button type="button" aria-label={t("nextPage")} disabled={invoicePage >= invoiceLastPage} onClick={() => setInvoicePage(invoicePage + 1)}><span>{t("nextPage")}</span></button></div></footer>
                            </>}
                        </div>
                    ) : <div className="settings-empty">{t("organizationTabComingSoon", { tab: t(`organizationTab_${activeTab}`) })}</div>}
                </div>
            </section>
            {selectedInvoice && <InvoiceDetailsModal key={selectedInvoice.id} invoice={selectedInvoice} t={t} language={language} formatAmount={formatAmount} onClose={() => setSelectedInvoice(null)} onMakePayment={() => { setPaymentInvoice(selectedInvoice); setSelectedInvoice(null); }} onVerifyPayment={(paymentId) => verifyInvoicePayment(selectedInvoice, paymentId)} onRejectPayment={(paymentId, reason) => rejectInvoicePayment(selectedInvoice, paymentId, reason)} />}
            {paymentInvoice && <InvoicePaymentModal key={paymentInvoice.id} invoice={paymentInvoice} t={t} formatAmount={formatAmount} paymentMethods={paymentMethods} paymentMethodsError={paymentMethodsError} onClose={() => setPaymentInvoice(null)} onSubmit={(values) => createInvoicePayment(paymentInvoice, values)} />}
        </div>
    );
}

function InvoiceDetailsModal({ invoice, t, language, formatAmount, onClose, onMakePayment, onVerifyPayment, onRejectPayment }) {
    const [verifyingPaymentId, setVerifyingPaymentId] = useState(null);
    const [rejectingPaymentId, setRejectingPaymentId] = useState(null);
    const [rejectionReason, setRejectionReason] = useState("");
    const [error, setError] = useState("");
    const status = String(invoice.status ?? "draft").toLowerCase();

    async function verify(paymentId) {
        if (verifyingPaymentId) return;
        setVerifyingPaymentId(paymentId);
        setError("");
        try {
            await onVerifyPayment(paymentId);
        } catch (exception) {
            setError(exception.message || t("organizationInvoicePaymentError"));
        } finally {
            setVerifyingPaymentId(null);
        }
    }

    async function reject(paymentId) {
        if (verifyingPaymentId || !rejectionReason.trim()) return;
        setVerifyingPaymentId(paymentId);
        setError("");
        try {
            await onRejectPayment(paymentId, rejectionReason.trim());
            setRejectingPaymentId(null);
            setRejectionReason("");
        } catch (exception) {
            setError(exception.message || t("organizationInvoicePaymentError"));
        } finally {
            setVerifyingPaymentId(null);
        }
    }

    const billingDetails = [
        [t("invoiceBillingName"), invoice.billing_name],
        [t("organizationAddress"), invoice.billing_address],
        [t("email"), invoice.billing_email],
        [t("organizationPhone"), invoice.billing_phone],
        [t("NIF"), invoice.billing_nif],
        [t("STAT"), invoice.billing_stat],
        [t("RCS"), invoice.billing_rcs],
        [t("subscriptionReference"), invoice.subscription_reference],
    ].filter(([, value]) => value);

    return <div className="admin-modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget && !verifyingPaymentId) onClose(); }}>
        <section className="admin-confirm-modal settings-editor-modal plan-editor-modal subscription-modal-xl max-h-[90vh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="invoice-detail-title">
            <div className="settings-modal-heading"><div><h2 id="invoice-detail-title">{t("invoiceDetails")} · {invoice.invoice_number ?? `${t("invoiceDraft")} #${invoice.id}`}</h2><p className="text-sm text-[#69766d]">{t(`invoiceType_${invoice.invoice_type}`)}</p></div><button type="button" className="audit-filter-close" aria-label={t("closeModal")} onClick={onClose} disabled={Boolean(verifyingPaymentId)}>×</button></div>
            {error && <p className="settings-form-error" role="alert">{error}</p>}
            <div className="grid gap-4 p-4 sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3"><span className={`settings-status status-${status}`}>{t(`invoiceStatus_${status}`)}</span><div className="flex flex-wrap gap-2">{availablePaymentAmount(invoice) > 0 && invoice.status !== "cancelled" && <button type="button" className="settings-primary-button" onClick={onMakePayment}>{t("makePayment")}</button>}</div></div>
                <dl className="grid gap-3 rounded-lg bg-[#f6f8f6] p-4 sm:grid-cols-2 lg:grid-cols-3">{billingDetails.map(([label, value]) => <InvoiceValue key={label} label={label} value={value} />)}</dl>
                <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <InvoiceValue label={t("invoiceSubtotal")} value={formatAmount(invoice.subtotal, invoice.currency ?? "MGA")} />
                    <InvoiceValue label={t("invoiceDiscount")} value={formatAmount(invoice.discount_amount, invoice.currency ?? "MGA")} />
                    <InvoiceValue label={t("invoiceTax")} value={formatAmount(invoice.tax_amount, invoice.currency ?? "MGA")} />
                    <InvoiceValue label={t("invoiceTotal")} value={formatAmount(invoice.total_amount, invoice.currency ?? "MGA")} />
                    <InvoiceValue label={t("invoicePaidAmount")} value={formatAmount(invoice.paid_amount, invoice.currency ?? "MGA")} />
                    <InvoiceValue label={t("invoiceRemainingAmount")} value={formatAmount(invoice.remaining_amount, invoice.currency ?? "MGA")} />
                    <InvoiceValue label={t("invoiceIssuedAt")} value={formatInvoiceDate(invoice.issued_at, language, true)} />
                    <InvoiceValue label={t("invoiceDueAt")} value={formatInvoiceDate(invoice.due_at, language, true)} />
                    <InvoiceValue label={t("invoicePeriod")} value={`${formatInvoiceDate(invoice.period_start, language)} – ${formatInvoiceDate(invoice.period_end, language)}`} />
                    {invoice.paid_at && <InvoiceValue label={t("invoicePaidAt")} value={formatInvoiceDate(invoice.paid_at, language, true)} />}
                    {invoice.cancelled_at && <InvoiceValue label={t("invoiceCancelledAt")} value={formatInvoiceDate(invoice.cancelled_at, language, true)} />}
                </dl>
                {invoice.issuer_snapshot && <section className="grid gap-2"><h3 className="font-semibold text-[#26342c]">{t("invoiceIssuer")}</h3><dl className="grid gap-3 rounded-lg bg-[#f6f8f6] p-4 sm:grid-cols-2">{Object.entries(invoice.issuer_snapshot).filter(([, value]) => value !== null && value !== "").map(([key, value]) => <InvoiceValue key={key} label={t(`invoiceIssuer_${key}`) === `invoiceIssuer_${key}` ? key : t(`invoiceIssuer_${key}`)} value={String(value)} />)}</dl></section>}
                {invoice.items?.length > 0 && <section className="grid gap-2"><h3 className="font-semibold text-[#26342c]">{t("invoiceLines")}</h3><div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("serviceName")}</th><th>{t("invoiceTypeLabel")}</th><th>{t("quantity")}</th><th>{t("unitPrice")}</th><th>{t("invoiceSubtotal")}</th><th>{t("invoiceDiscount")}</th><th>{t("invoiceTax")}</th><th>{t("totalAmount")}</th></tr></thead><tbody>{invoice.items.map((item) => <tr key={item.id}><td><strong>{item.name}</strong><small>{item.code}{item.description ? ` · ${item.description}` : ""}</small></td><td>{t(`subscriptionItemType_${item.item_type}`)}</td><td>{item.quantity}</td><td>{formatAmount(item.unit_price, invoice.currency ?? "MGA")}</td><td>{formatAmount(item.subtotal, invoice.currency ?? "MGA")}</td><td>{formatAmount(item.discount_amount, invoice.currency ?? "MGA")}</td><td>{formatAmount(item.tax_amount, invoice.currency ?? "MGA")}{Number(item.tax_rate) > 0 ? ` (${item.tax_rate}%)` : ""}</td><td>{formatAmount(item.total_amount, invoice.currency ?? "MGA")}</td></tr>)}</tbody></table></div></section>}
                {(invoice.notes || invoice.cancellation_reason) && <div className="grid gap-2">{invoice.cancellation_reason && <p className="text-sm text-[#526057]"><strong>{t("invoiceCancellationReason")}</strong> {invoice.cancellation_reason}</p>}{invoice.notes && <p className="text-sm text-[#526057]"><strong>{t("notes")}</strong> {invoice.notes}</p>}</div>}
                <section className="grid gap-2"><h3 className="font-semibold text-[#26342c]">{t("invoicePaymentsTitle")}</h3>{invoice.payments?.length ? <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("paymentReference")}</th><th>{t("paymentMethod")}</th><th>{t("totalAmount")}</th><th>{t("status")}</th><th>{t("paymentDate")}</th><th>{t("actions")}</th></tr></thead><tbody>{invoice.payments.map((payment) => <tr key={payment.id}><td><strong>{payment.reference}</strong><small>{payment.external_reference}</small>{payment.notes && <small>{payment.notes}</small>}{payment.rejection_reason && <small className="settings-form-error">{payment.rejection_reason}</small>}</td><td>{payment.payment_method_name}<small>{payment.payer_name} {payment.payer_phone}</small></td><td>{formatAmount(payment.amount, payment.currency ?? invoice.currency)}</td><td><span className={`settings-status status-${payment.status}`}>{t(`paymentStatus_${payment.status}`)}</span></td><td>{formatInvoiceDate(payment.verified_at ?? payment.paid_at ?? payment.created_at, language, true)}</td><td><div className="grid gap-1">{payment.proof_url && <a href={payment.proof_url} target="_blank" rel="noreferrer">{t("viewPaymentProof")}</a>}{["pending", "processing"].includes(payment.status) && <><button type="button" className="audit-filter-reset" disabled={Boolean(verifyingPaymentId)} onClick={() => verify(payment.id)}>{verifyingPaymentId === payment.id ? t("verifyingPayment") : t("verifyPayment")}</button>{rejectingPaymentId === payment.id ? <div className="grid gap-1"><input aria-label={t("paymentRejectionReason")} value={rejectionReason} onChange={(event) => setRejectionReason(event.target.value)} maxLength={2000} /><button type="button" className="audit-filter-reset" disabled={Boolean(verifyingPaymentId) || !rejectionReason.trim()} onClick={() => reject(payment.id)}>{verifyingPaymentId === payment.id ? t("rejectingPayment") : t("rejectPayment")}</button></div> : <button type="button" className="audit-filter-reset" disabled={Boolean(verifyingPaymentId)} onClick={() => { setRejectingPaymentId(payment.id); setRejectionReason(""); }}>{t("rejectPayment")}</button>}</>}</div></td></tr>)}</tbody></table></div> : <p className="settings-empty">{t("noInvoicePayments")}</p>}</section>
            </div>
            <div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" onClick={onClose} disabled={Boolean(verifyingPaymentId)}>{t("closeModal")}</button></div>
        </section>
    </div>;
}

function InvoicePaymentModal({ invoice, t, formatAmount, paymentMethods, paymentMethodsError, onClose, onSubmit }) {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const [proof, setProof] = useState(null);
    const paymentAvailable = availablePaymentAmount(invoice);
    const [paymentForm, setPaymentForm] = useState({ payment_method_id: "", amount: String(paymentAvailable), external_reference: "", payer_name: invoice.billing_name ?? "", payer_phone: invoice.billing_phone ?? "", notes: "" });

    useEffect(() => {
        setPaymentForm((current) => ({ ...current, payment_method_id: current.payment_method_id || String(paymentMethods[0]?.id ?? ""), amount: String(paymentAvailable) }));
    }, [invoice.id, paymentAvailable, paymentMethods]);

    async function submit(event) {
        event.preventDefault();
        if (saving) return;
        setSaving(true);
        setError("");
        try {
            await onSubmit({ ...paymentForm, proof });
            onClose();
        } catch (exception) {
            setError(exception.message || t("organizationInvoicePaymentError"));
        } finally {
            setSaving(false);
        }
    }

    return <div className="admin-modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget && !saving) onClose(); }}>
        <section className="admin-confirm-modal settings-editor-modal plan-editor-modal subscription-modal-xl max-h-[90vh] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="invoice-payment-title">
            <div className="settings-modal-heading"><div><h2 id="invoice-payment-title">{t("makePayment")}</h2><p className="text-sm text-[#69766d]">{invoice.invoice_number ?? `${t("invoiceDraft")} #${invoice.id}`}</p></div><button type="button" className="audit-filter-close" aria-label={t("closeModal")} onClick={onClose} disabled={saving}>×</button></div>
            {error && <p className="settings-form-error" role="alert">{error}</p>}
            <form className="settings-editor-form p-4 sm:p-6" onSubmit={submit}>
                <p className="rounded-lg bg-[#f6f8f6] p-3 text-sm">{t("paymentAvailableBalance", { amount: formatAmount(paymentAvailable, invoice.currency ?? "MGA") })}</p>
                <p className="text-sm text-[#526057]">{t("recordInvoicePaymentIntro")}</p>
                {paymentMethodsError && <p className="settings-form-error" role="alert">{t("paymentMethodsLoadError")}</p>}
                <label>{t("paymentMethod")}<select required value={paymentForm.payment_method_id} onChange={(event) => setPaymentForm({ ...paymentForm, payment_method_id: event.target.value })}><option value="">{t("selectPaymentMethod")}</option>{paymentMethods.map((method) => <option key={method.id} value={method.id}>{method.name}</option>)}</select></label>
                {paymentMethods.find((method) => String(method.id) === String(paymentForm.payment_method_id))?.description && <p className="text-sm text-[#526057]">{paymentMethods.find((method) => String(method.id) === String(paymentForm.payment_method_id)).description}</p>}
                <label>{t("paymentAmount")}<input required type="number" min="0.01" max={paymentAvailable} step="0.01" value={paymentForm.amount} onChange={(event) => setPaymentForm({ ...paymentForm, amount: event.target.value })} /></label>
                <label>{t("externalPaymentReference")}<input maxLength={150} value={paymentForm.external_reference} onChange={(event) => setPaymentForm({ ...paymentForm, external_reference: event.target.value })} /></label>
                <div className="grid gap-3 sm:grid-cols-2"><label>{t("payerName")}<input maxLength={150} value={paymentForm.payer_name} onChange={(event) => setPaymentForm({ ...paymentForm, payer_name: event.target.value })} /></label><label>{t("payerPhone")}<input maxLength={30} value={paymentForm.payer_phone} onChange={(event) => setPaymentForm({ ...paymentForm, payer_phone: event.target.value })} /></label></div>
                <label>{t("paymentProof")}<input type="file" accept=".jpg,.jpeg,.png,.pdf" onChange={(event) => setProof(event.target.files?.[0] ?? null)} /><small>{t("paymentProofHelp")}</small></label>
                <label>{t("notes")}<textarea rows="3" maxLength={5000} value={paymentForm.notes} onChange={(event) => setPaymentForm({ ...paymentForm, notes: event.target.value })} /></label>
                {!paymentMethodsError && paymentMethods.length === 0 && <p className="settings-form-error" role="alert">{t("noActivePaymentMethods")}</p>}
                <div className="admin-modal-actions"><button type="button" className="admin-modal-cancel" disabled={saving} onClick={onClose}>{t("cancel")}</button><button type="submit" className="admin-modal-confirm" disabled={saving || paymentMethods.length === 0 || paymentAvailable <= 0}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "recordingPayment" : "recordInvoicePayment")}</button></div>
            </form>
        </section>
    </div>;
}

function formatInvoiceDate(value, language, includeTime = false) {
    return value ? new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", includeTime ? { dateStyle: "medium", timeStyle: "short" } : { dateStyle: "medium" }).format(new Date(value)) : "—";
}

function InvoiceValue({ label, value }) {
    return <div><p className="text-xs font-semibold text-[#69766d]">{label}</p><p className="mt-1 text-sm text-[#26342c]">{value}</p></div>;
}

function SubscriptionHistoryCard({ subscription, t, language, formatAmount }) {
    const formatDate = (value) => value ? new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { dateStyle: "medium" }).format(new Date(value)) : "—";
    const status = String(subscription.status ?? "").toLowerCase();
    const dates = [
        ["subscriptionStartedAt", subscription.started_at],
        ["trialStartedAt", subscription.trial_started_at],
        ["trialEndsAt", subscription.trial_ends_at],
        ["subscriptionPeriodStart", subscription.current_period_start],
        ["subscriptionPeriodEnd", subscription.current_period_end],
        ["nextBillingAt", subscription.next_billing_at],
        ["subscriptionEndedAt", subscription.ended_at ?? subscription.cancelled_at],
    ];

    return <article className="grid gap-4 rounded-xl border border-[#e2e8e4] bg-white p-4 sm:p-5">
        <div className="flex flex-wrap items-start justify-between gap-3">
            <div><h3 className="font-semibold text-[#26342c]">{subscription.plan_name ?? t("unknownOffer")}</h3><p className="text-sm text-[#69766d]">{subscription.reference}</p></div>
            <span className={`settings-status status-${status}`}>{t(`subscriptionStatus_${status}`)}</span>
        </div>
        <div className="flex flex-wrap gap-x-6 gap-y-2 text-sm"><span>{t("billingCycle")} <strong>{t(`billing_${subscription.billing_cycle}`)}</strong></span><span>{t("totalAmount")} <strong>{formatAmount(subscription.total_amount ?? 0, subscription.currency ?? "MGA")}</strong></span></div>
        <dl className="grid gap-3 border-t border-[#edf0ee] pt-3 sm:grid-cols-2 lg:grid-cols-3">{dates.map(([label, value]) => <div key={label}><dt className="text-xs font-semibold text-[#69766d]">{t(label)}</dt><dd className="mt-1 text-sm text-[#26342c]">{formatDate(value)}</dd></div>)}</dl>
        <div className="border-t border-[#edf0ee] pt-3"><h4 className="mb-2 text-sm font-semibold text-[#26342c]">{t("subscriptionAdditionalModules")}</h4>{subscription.modules?.length ? <div className="grid gap-2 sm:grid-cols-2">{subscription.modules.map((module) => <div key={`${subscription.id}-${module.id}-${module.code}`} className="rounded-lg bg-[#f6f8f6] p-3 text-sm"><div className="flex justify-between gap-3"><strong>{module.name}</strong><span>{formatAmount(module.unit_price, subscription.currency ?? "MGA")}</span></div>{module.services?.length > 0 && <p className="mt-1 text-xs text-[#69766d]">{module.services.map((service) => service.name).join(", ")}</p>}</div>)}</div> : <p className="text-sm text-[#69766d]">{t("noSubscriptionAdditionalModules")}</p>}</div>
    </article>;
}

function AddonSubscriptionForm({ t, plan, subscription, modules, services, cycle, planPrice, items, saving, error, notice, invoice, invoiceGenerating, invoiceGenerateError, onGenerateInvoice, onShowInvoices, formatAmount, onSubmit, onCycleChange, locked, onToggleModule, onUpdateModule, onToggleService }) {
    const currency = planPrice?.currency ?? subscription.currency;
    const total = Number(planPrice?.amount ?? 0) + items.reduce((amount, item) => amount + (Number(item.unit_price) || 0), 0);

    return (
        <form className="settings-editor-form" onSubmit={onSubmit}>
            <div><h2>{t("subscriptionAddonsTitle")}</h2><p className="mt-1 text-sm text-[#526057]">{t("subscriptionAddonsIntro", { reference: subscription.reference, plan: plan.name })}</p></div>
            <label>{t("billingCycle")}<select value={cycle} onChange={(event) => onCycleChange(event.target.value)}>{["monthly", "yearly"].map((option) => <option key={option} value={option} disabled={!priceForCycle(plan.prices, option)}>{t(`billing_${option}`)}{priceForCycle(plan.prices, option) ? ` · ${formatAmount(priceForCycle(plan.prices, option).amount, priceForCycle(plan.prices, option).currency)}` : ""}</option>)}</select></label>
            <div className="flex flex-wrap items-center gap-3 rounded-lg bg-[#f6f8f6] p-3 text-sm"><span>{t("subscriptionReference")} <strong>{subscription.reference}</strong></span><span>{t("status")} <strong>{t(`subscriptionStatus_${subscription.status}`)}</strong></span><span>{t("billingCycle")} <strong>{t(`billing_${cycle}`)}</strong></span></div>
            {locked && <p className="settings-notice" role="status">{t("paidAddonsCannotBeRemoved")}</p>}
            {notice && <p className="settings-notice" role="status">{t("organizationOfferSaved")}</p>}
            {error && <p className="settings-form-error" role="alert">{t("organizationOfferSaveError")}</p>}
            <section className="grid gap-3"><div><h3 className="text-sm font-semibold text-[#26342c]">{t("customizeOffer")}</h3><p className="mt-1 text-sm text-[#526057]">{t("addonModulesIntro")}</p></div>
                {modules.length === 0 ? <p className="settings-empty">{t("noAdditionalModules")}</p> : <div className="grid gap-3 sm:grid-cols-2">{modules.map((module) => {
                    const item = items.find((entry) => Number(entry.module_id) === Number(module.id));
                    const moduleServices = services.filter((service) => Number(service.module_id) === Number(module.id));
                    return <section key={module.id} className={`grid content-start gap-3 rounded-xl border p-4 ${item ? "border-[#176843] bg-[#f8fbf8]" : "border-[#e2e8e4]"}`}>
                        <label className="flex items-start gap-2"><input type="checkbox" checked={Boolean(item)} disabled={locked && Boolean(item)} onChange={() => onToggleModule(module.id)} /><span><strong className="block">{module.name}</strong><small className="text-[#526057]">{module.code}</small></span></label>
                        {item && <>
                            <label>{t("moduleAddonPrice")}<input type="number" min={locked ? item.unit_price : "0"} step="0.01" required value={item.unit_price} onChange={(event) => onUpdateModule(module.id, { unit_price: event.target.value })} /><small className="text-[#526057]">{t("moduleAddonPriceHelp", { currency })}</small></label>
                            <div className="grid gap-2"><p className="text-xs font-semibold text-[#526057]">{t("servicesForModule")}</p>{moduleServices.length ? moduleServices.map((service) => <label key={service.id} className="flex items-start gap-2 text-sm"><input type="checkbox" checked={item.service_ids.includes(Number(service.id))} disabled={locked && item.service_ids.includes(Number(service.id))} onChange={() => onToggleService(module.id, service.id)} /><span>{service.name}<small className="block text-[#69766d]">{service.code}</small></span></label>) : <small className="text-[#526057]">{t("noOfferServices")}</small>}</div>
                        </>}
                    </section>;
                })}</div>}
            </section>
            <div className="flex items-center justify-between rounded-lg bg-[#edf6f0] px-4 py-3"><span className="text-sm font-semibold text-[#26342c]">{t("estimatedSubscriptionTotal")}</span><strong className="text-lg text-[#176843]">{formatAmount(total, currency)} / {t(`billing_${cycle}`)}</strong></div>
            {subscription.status === "pending" && <section className="grid gap-2 rounded-lg border border-[#e2e8e4] p-4">
                {invoice ? <p className="text-sm text-[#26342c]">{t("subscriptionInvoiceCreated", { number: invoice.invoice_number, amount: formatAmount(invoice.total_amount, invoice.currency ?? currency) })}</p> : <p className="text-sm text-[#526057]">{t("subscriptionInvoiceMissing")}</p>}
                {invoiceGenerateError && <p className="settings-form-error" role="alert">{t("organizationInvoiceGenerateError")}</p>}
                {!invoice && <button type="button" className="settings-primary-button justify-self-start" onClick={onGenerateInvoice} disabled={invoiceGenerating}>{invoiceGenerating && <span className="admin-spinner" aria-hidden="true" />}{t(invoiceGenerating ? "generatingInvoice" : "generateInvoice")}</button>}
                {invoice && <button type="button" className="audit-filter-reset justify-self-start" onClick={onShowInvoices}>{t("organizationTab_invoices")}</button>}
            </section>}
            {subscription.status !== "pending" && <p className="text-sm text-[#526057]">{t("addonSaveCreatesPending")}</p>}
            <div className="admin-modal-actions"><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "saveSubscriptionAddons")}</button></div>
        </form>
    );
}
