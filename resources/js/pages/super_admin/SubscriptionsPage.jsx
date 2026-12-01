import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const today = () => {
    const date = new Date();
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
};
const dateInput = (value) => value ? String(value).slice(0, 10) : "";
const blankForm = () => ({ organization_id: "", plan_id: "", plan_price_id: "", billing_cycle: "monthly", currency: "MGA", discount_amount: "0", status: "pending", started_at: today(), trial_started_at: "", trial_ends_at: "", current_period_start: today(), current_period_end: "", next_billing_at: "", auto_renew: true, cancel_at_period_end: false, notes: "" });

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function SubscriptionsPage() {
    const { language, t } = useLanguage();
    const [items, setItems] = useState([]);
    const [organizations, setOrganizations] = useState([]);
    const [plans, setPlans] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [details, setDetails] = useState(null);
    const [form, setForm] = useState(blankForm());
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/super-admin/subscriptions/data");
            setItems(result.data ?? []);
            setOrganizations(result.organizations ?? []);
            setPlans(result.plans ?? []);
        } catch {
            setPageError(t("subscriptionsLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();
        return query ? items.filter((item) => [item.reference, item.organization?.name, item.organization?.code, item.plan_name, item.status].some((value) => String(value ?? "").toLocaleLowerCase().includes(query))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);

    function currentPrice(planId, cycle) {
        const plan = plans.find((entry) => String(entry.id) === String(planId));
        return [...(plan?.prices ?? [])].filter((price) => price.billing_cycle === cycle && price.is_active).sort((a, b) => new Date(b.effective_from) - new Date(a.effective_from))[0] ?? null;
    }

    function openEditor(subscription = null) {
        setActionError("");
        if (!subscription) {
            const initial = blankForm();
            initial.organization_id = organizations[0]?.id ? String(organizations[0].id) : "";
            initial.plan_id = plans[0]?.id ? String(plans[0].id) : "";
            const price = currentPrice(initial.plan_id, initial.billing_cycle);
            initial.plan_price_id = price ? String(price.id) : "";
            initial.currency = price?.currency ?? "MGA";
            setForm(initial);
        } else {
            setForm({
                organization_id: String(subscription.organization_id), plan_id: String(subscription.plan_id),
                plan_price_id: subscription.plan_price_id ? String(subscription.plan_price_id) : "",
                billing_cycle: subscription.billing_cycle ?? "monthly", currency: subscription.currency ?? "MGA",
                discount_amount: String(subscription.discount_amount ?? 0), status: subscription.status,
                started_at: dateInput(subscription.started_at), trial_started_at: dateInput(subscription.trial_started_at), trial_ends_at: dateInput(subscription.trial_ends_at),
                current_period_start: dateInput(subscription.current_period_start), current_period_end: dateInput(subscription.current_period_end),
                next_billing_at: dateInput(subscription.next_billing_at), auto_renew: Boolean(subscription.auto_renew),
                cancel_at_period_end: Boolean(subscription.cancel_at_period_end), notes: subscription.notes ?? "",
            });
        }
        setEditor({ item: subscription });
    }

    function changePlan(planId) {
        const price = currentPrice(planId, form.billing_cycle);
        const plan = plans.find((item) => String(item.id) === String(planId));
        setForm((current) => ({ ...current, plan_id: planId, plan_price_id: price ? String(price.id) : "", currency: price?.currency ?? current.currency, trial_ends_at: plan?.trial_days ? dateInput(new Date(Date.now() + plan.trial_days * 86400000).toISOString()) : current.trial_ends_at }));
    }

    function changeCycle(cycle) {
        const price = currentPrice(form.plan_id, cycle);
        setForm((current) => ({ ...current, billing_cycle: cycle, plan_price_id: price ? String(price.id) : "", currency: price?.currency ?? current.currency }));
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        const payload = { ...form, organization_id: Number(form.organization_id), plan_id: Number(form.plan_id), plan_price_id: form.plan_price_id ? Number(form.plan_price_id) : null, discount_amount: Number(form.discount_amount) || 0 };
        try {
            await request(`/super-admin/subscriptions${editor.item ? `/${editor.item.id}` : ""}`, {
                method: editor.item ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify(payload),
            });
            setEditor(null);
            setNotice(t(editor.item ? "subscriptionUpdated" : "subscriptionCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("subscriptionsSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    const modalOpen = Boolean(editor || details);
    useEffect(() => {
        if (!modalOpen) return undefined;
        const closeOnEscape = (event) => { if (event.key === "Escape" && !saving) { setEditor(null); setDetails(null); } };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    function formatAmount(amount, currency) {
        return new Intl.NumberFormat(language === "fr" ? "fr-FR" : "en-US", { style: "currency", currency, maximumFractionDigits: 0 }).format(Number(amount ?? 0));
    }

    const selectedPlan = plans.find((plan) => String(plan.id) === String(form.plan_id));
    const selectedPrices = (selectedPlan?.prices ?? []).filter((price) => price.billing_cycle === form.billing_cycle && price.is_active);
    const previousPrice = editor?.item?.planPrice;
    const includePreviousPrice = previousPrice && String(previousPrice.id) === String(form.plan_price_id) && !selectedPrices.some((price) => String(price.id) === String(previousPrice.id));

    return (
        <div className="settings-page subscriptions-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("subscriptionsTitle")}</h1><p>{t("subscriptionsIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingSubscriptions")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("subscriptionsTitle")}</h2><p>{items.length} {t("subscriptionsCount")}</p></div></div>
                    <div className="audit-table-toolbar modules-toolbar"><label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchSubscriptions")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchSubscriptions")} /></label><label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label><button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button></div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noSubscriptions") : t("noSubscriptionMatches")}</div> : <><div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("subscriptionReference")}</th><th>{t("organization")}</th><th>{t("planName")}</th><th>{t("billingCycle")}</th><th>{t("totalAmount")}</th><th>{t("subscriptionPeriodEnd")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead><tbody>{visible.map((item) => <tr key={item.id}><td><code>{item.reference}</code></td><td><strong>{item.organization?.name ?? "—"}</strong><small>{item.organization?.code}</small></td><td>{item.plan_name}</td><td>{t(`billing_${item.billing_cycle}`)}</td><td>{formatAmount(item.total_amount, item.currency)}</td><td>{item.current_period_end ? new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { dateStyle: "medium" }).format(new Date(item.current_period_end)) : "—"}</td><td><span className={`settings-status status-${item.status}`}>{t(`subscriptionStatus_${item.status}`)}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => setDetails(item)}>{t("subscriptionItems")}</button><button type="button" onClick={() => openEditor(item)}>{t("edit")}</button></div></td></tr>)}</tbody></table></div><footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div><button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m12.5 4.5-5 5.5 5 5.5" /></svg><span>{t("previousPage")}</span></button><button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m7.5 4.5 5 5.5-5 5.5" /></svg></button></div></footer></>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal plan-editor-modal subscription-modal-xl" role="dialog" aria-modal="true" aria-labelledby="subscription-editor-title"><div className="settings-modal-heading"><h2 id="subscription-editor-title">{t(editor.item ? "editSubscription" : "createSubscription")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div><form className="settings-editor-form" onSubmit={save}>
                <label>{t("organization")}<select required value={form.organization_id} onChange={(event) => setForm({ ...form, organization_id: event.target.value })}>{organizations.map((org) => <option key={org.id} value={org.id}>{org.name} ({org.code})</option>)}</select></label>
                <label>{t("planName")}<select required value={form.plan_id} onChange={(event) => changePlan(event.target.value)}>{plans.map((plan) => <option key={plan.id} value={plan.id}>{plan.name}</option>)}</select></label>
                <div className="plan-form-grid"><label>{t("billingCycle")}<select value={form.billing_cycle} onChange={(event) => changeCycle(event.target.value)}><option value="monthly">{t("billing_monthly")}</option><option value="yearly">{t("billing_yearly")}</option></select></label><label>{t("subscriptionPrice")}<select value={form.plan_price_id} onChange={(event) => { const price = selectedPrices.find((row) => String(row.id) === event.target.value) ?? (includePreviousPrice && String(previousPrice.id) === event.target.value ? previousPrice : null); setForm({ ...form, plan_price_id: event.target.value, currency: price?.currency ?? form.currency }); }}><option value="">{t("customPrice")}</option>{includePreviousPrice && <option value={previousPrice.id}>{formatAmount(previousPrice.amount, previousPrice.currency)} · {previousPrice.currency} ({t("historicalPrice")})</option>}{selectedPrices.map((price) => <option key={price.id} value={price.id}>{formatAmount(price.amount, price.currency)} · {price.currency}</option>)}</select></label></div>
                {!form.plan_price_id && <label>{t("priceCurrency")}<input required maxLength="3" value={form.currency} onChange={(event) => setForm({ ...form, currency: event.target.value.toUpperCase() })} /></label>}
                <div className="plan-form-grid"><label>{t("discountAmount")}<input type="number" min="0" step="0.01" value={form.discount_amount} onChange={(event) => setForm({ ...form, discount_amount: event.target.value })} /></label><label>{t("status")}<select value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{["pending", "trial", "active", "past_due", "suspended", "expired", "cancelled"].map((status) => <option value={status} key={status}>{t(`subscriptionStatus_${status}`)}</option>)}</select></label></div>
                <div className="plan-form-grid"><label>{t("subscriptionStartedAt")}<input type="date" value={form.started_at} onChange={(event) => setForm({ ...form, started_at: event.target.value })} /></label><label>{t("subscriptionPeriodStart")}<input type="date" value={form.current_period_start} onChange={(event) => setForm({ ...form, current_period_start: event.target.value })} /></label><label>{t("subscriptionPeriodEnd")}<input type="date" value={form.current_period_end} onChange={(event) => setForm({ ...form, current_period_end: event.target.value })} /></label><label>{t("nextBillingAt")}<input type="date" value={form.next_billing_at} onChange={(event) => setForm({ ...form, next_billing_at: event.target.value })} /></label></div>
                <div className="plan-form-grid"><label>{t("trialStartedAt")}<input type="date" value={form.trial_started_at} onChange={(event) => setForm({ ...form, trial_started_at: event.target.value })} /></label><label>{t("trialEndsAt")}<input type="date" value={form.trial_ends_at} onChange={(event) => setForm({ ...form, trial_ends_at: event.target.value })} /></label></div>
                <label>{t("description")}<textarea rows="3" maxLength="10000" value={form.notes} onChange={(event) => setForm({ ...form, notes: event.target.value })} /></label>
                <label className="settings-checkbox"><input type="checkbox" checked={form.auto_renew} onChange={(event) => setForm({ ...form, auto_renew: event.target.checked })} />{t("autoRenew")}</label><label className="settings-checkbox"><input type="checkbox" checked={form.cancel_at_period_end} onChange={(event) => setForm({ ...form, cancel_at_period_end: event.target.checked })} />{t("cancelAtPeriodEnd")}</label>
                {actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
            </form></section></div>}
            {details && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) setDetails(null); }}><section className="admin-confirm-modal plan-editor-modal subscription-modal-xl" role="dialog" aria-modal="true" aria-labelledby="subscription-items-title"><div className="settings-modal-heading"><h2 id="subscription-items-title">{t("subscriptionItems")} · {details.reference}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} onClick={() => setDetails(null)}>×</button></div><div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("subscriptionItemType")}</th><th>{t("serviceName")}</th><th>{t("quantity")}</th><th>{t("unitPrice")}</th><th>{t("totalAmount")}</th><th>{t("status")}</th></tr></thead><tbody>{(details.items ?? []).map((item) => <tr key={item.id}><td>{t(`subscriptionItemType_${item.item_type}`)}</td><td><strong>{item.name}</strong><small>{item.code}</small></td><td>{item.quantity}</td><td>{formatAmount(item.unit_price, details.currency)}{item.is_included && <small>{t("includedInPlan")}</small>}</td><td>{formatAmount(item.total_amount, details.currency)}</td><td><span className={`settings-status ${item.is_active ? "status-active" : "status-inactive"}`}>{t(item.is_active ? "active" : "inactive")}</span></td></tr>)}</tbody></table></div><div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" onClick={() => setDetails(null)}>{t("closeModal")}</button></div></section></div>}
        </div>
    );
}
