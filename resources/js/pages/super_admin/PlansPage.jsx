import { useEffect, useMemo, useRef, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const limitFields = ["employees", "users", "sites", "devices", "cooperatives", "counters"];
const today = () => {
    const date = new Date();
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
};
const emptyPrice = (billing_cycle) => ({ billing_cycle, amount: "", currency: "MGA", effective_from: today(), effective_until: "", is_active: false });
const emptyPlan = () => ({ code: "", name: "", description: "", max_employees: "", max_users: "", max_sites: "", max_devices: "", max_cooperatives: "", max_counters: "", trial_days: 14, is_custom: false, is_public: true, is_active: true, sort_order: 0, module_ids: [], prices: [emptyPrice("monthly"), emptyPrice("yearly")] });

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function PlansPage() {
    const { language, t } = useLanguage();
    const [items, setItems] = useState([]);
    const [modules, setModules] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [creating, setCreating] = useState(false);
    const [createStep, setCreateStep] = useState(0);
    const wizardFormRef = useRef(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(emptyPlan());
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
            const result = await request("/super-admin/plans/data");
            setItems(result.data ?? []);
            setModules(result.modules ?? []);
        } catch {
            setPageError(t("plansLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();
        return query ? items.filter((plan) => [plan.code, plan.name, plan.description].some((value) => String(value ?? "").toLocaleLowerCase().includes(query))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);

    function openEditor(plan) {
        setActionError("");
        setCreating(true);
        setCreateStep(0);
        setEditor({ item: plan });
        const prices = ["monthly", "yearly"].map((cycle) => {
            const entry = [...(plan.prices ?? [])].filter((price) => price.billing_cycle === cycle).sort((a, b) => new Date(b.effective_from) - new Date(a.effective_from))[0];
            return entry ? {
                billing_cycle: cycle,
                amount: String(entry.amount),
                currency: entry.currency ?? "MGA",
                effective_from: String(entry.effective_from).slice(0, 10),
                effective_until: entry.effective_until ? String(entry.effective_until).slice(0, 10) : "",
                is_active: Boolean(entry.is_active),
            } : emptyPrice(cycle);
        });
        setForm({
            code: plan.code ?? "", name: plan.name ?? "", description: plan.description ?? "",
            ...Object.fromEntries(limitFields.map((field) => [`max_${field}`, plan[`max_${field}`] ?? ""])),
            trial_days: plan.trial_days ?? 0, is_custom: Boolean(plan.is_custom), is_public: Boolean(plan.is_public), is_active: Boolean(plan.is_active), sort_order: plan.sort_order ?? 0,
            module_ids: (plan.modules ?? []).map((module) => Number(module.id)), prices,
        });
    }

    function startCreate() {
        setEditor(null);
        setDeleteTarget(null);
        setActionError("");
        setForm(emptyPlan());
        setCreateStep(0);
        setCreating(true);
    }

    function closeWizard() {
        setCreating(false);
        setEditor(null);
        setActionError("");
    }

    function advanceCreateStep() {
        setActionError("");
        const invalidField = wizardFormRef.current?.querySelector(":invalid");
        if (invalidField) {
            invalidField.reportValidity();
            return;
        }
        if (createStep === 1 && !editor?.item && !form.is_custom && !form.prices.some((price) => price.amount !== "" && price.is_active)) {
            setActionError(t("planPriceRequired"));
            return;
        }
        if (createStep === 2 && form.module_ids.length === 0) {
            setActionError(t("planModuleRequired"));
            return;
        }
        setCreateStep((current) => Math.min(current + 1, 2));
    }

    function updatePrice(index, key, value) {
        setForm((current) => ({ ...current, prices: current.prices.map((price, priceIndex) => priceIndex === index ? { ...price, [key]: value } : price) }));
    }

    function toggleModule(moduleId) {
        setForm((current) => ({ ...current, module_ids: current.module_ids.includes(Number(moduleId)) ? current.module_ids.filter((id) => id !== Number(moduleId)) : [...current.module_ids, Number(moduleId)] }));
    }

    async function save(event) {
        event?.preventDefault();
        if ((!editor?.item && !creating) || saving) return;
        if (creating && createStep !== 2) {
            return;
        }
        if (creating && form.module_ids.length === 0) {
            setActionError(t("planModuleRequired"));
            return;
        }
        setSaving(true);
        setActionError("");
        const payload = {
            ...form,
            ...Object.fromEntries(limitFields.map((field) => [`max_${field}`, form[`max_${field}`] === "" ? null : Number(form[`max_${field}`])])),
            trial_days: Number(form.trial_days),
            sort_order: Number(form.sort_order) || 0,
            module_ids: form.module_ids,
            prices: form.prices.filter((price) => price.amount !== "").map((price) => ({ ...price, amount: Number(price.amount), effective_until: price.effective_until || null })),
        };
        try {
            await request(`/super-admin/plans${editor?.item ? `/${editor.item.id}` : ""}`, {
                method: editor?.item ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify(payload),
            });
            setEditor(null);
            setCreating(false);
            setNotice(t(editor?.item ? "planUpdated" : "planCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("plansSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/super-admin/plans/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("planDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("settingsDeleteError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    const modalOpen = Boolean((editor && !creating) || deleteTarget);
    useEffect(() => {
        if (!modalOpen) return undefined;
        const closeOnEscape = (event) => { if (event.key === "Escape" && !saving) { setEditor(null); setDeleteTarget(null); } };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    function displayPrice(plan, cycle) {
        const price = [...(plan.prices ?? [])].filter((item) => item.billing_cycle === cycle && item.is_active).sort((a, b) => new Date(b.effective_from) - new Date(a.effective_from))[0];
        return price ? new Intl.NumberFormat(language === "fr" ? "fr-FR" : "en-US", { style: "currency", currency: price.currency, maximumFractionDigits: 0 }).format(Number(price.amount)) : "—";
    }

    return (
        <div className="settings-page plans-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{creating ? t(editor?.item ? "editPlan" : "createPlan") : t("plansTitle")}</h1><p>{creating ? t(editor?.item ? "editPlanIntro" : "createPlanIntro") : t("plansIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {creating ? (
                <section className="plan-creation-page">
                    <div className="plan-creation-top"><button className="admin-modal-cancel" type="button" onClick={closeWizard}>{t("backToPlans")}</button></div>
                    <nav className="plan-stepper" aria-label={t("planCreationSteps")}>
                        {["plan", "price", "modules"].map((stepName, index) => <div className={`plan-stepper-item${createStep === index ? " is-current" : ""}${createStep > index ? " is-complete" : ""}`} key={stepName} aria-current={createStep === index ? "step" : undefined}><span>{createStep > index ? "✓" : index + 1}</span><strong>{t(`planStep_${stepName}`)}</strong></div>)}
                    </nav>
                    <section className="settings-card plan-wizard-card" ref={wizardFormRef}>
                        <div className="plan-wizard-heading"><h2>{t(`planStep_${["plan", "price", "modules"][createStep]}`)}</h2><p>{t(`planStepDescription_${["plan", "price", "modules"][createStep]}`)}</p></div>
                        {createStep === 0 && <div className="plan-wizard-content">
                            <div className="plan-form-identity"><label>{t("planCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} autoFocus /></label><label>{t("planName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label></div>
                            <label className="plan-wizard-field">{t("description")}<textarea maxLength="5000" rows="3" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                            <div className="plan-form-section"><h3>{t("planLimits")}</h3><div className="plan-limits-grid">{limitFields.map((field) => <label key={field}>{t(`limit_${field}`)}<input type="number" min="0" value={form[`max_${field}`]} onChange={(event) => setForm({ ...form, [`max_${field}`]: event.target.value })} />{form[`max_${field}`] === "" && <small>{t("unlimitedPlaceholder")}</small>}</label>)}<label>{t("trialDays")}<input type="number" min="0" max="365" value={form.trial_days} onChange={(event) => setForm({ ...form, trial_days: event.target.value })} /></label><label>{t("sortOrder")}<input type="number" min="0" max="10000" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} /></label></div></div>
                            <div className="plan-form-section plan-form-flags"><label className="settings-checkbox"><input type="checkbox" checked={form.is_custom} onChange={(event) => setForm({ ...form, is_custom: event.target.checked })} />{t("customPlan")}</label><label className="settings-checkbox"><input type="checkbox" checked={form.is_public} onChange={(event) => setForm({ ...form, is_public: event.target.checked })} />{t("publicPlan")}</label><label className="settings-checkbox"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />{t("active")}</label></div>
                        </div>}
                        {createStep === 1 && <div className="plan-wizard-content"><div className="plan-price-grid">{form.prices.map((price, index) => <fieldset className="plan-price-card" key={price.billing_cycle}><legend>{t(`billing_${price.billing_cycle}`)}</legend><label>{t("priceAmount")}<input type="number" min="0" step="0.01" value={price.amount} onChange={(event) => updatePrice(index, "amount", event.target.value)} /></label><div className="plan-form-grid"><label>{t("priceCurrency")}<input required={price.amount !== ""} maxLength="3" value={price.currency} onChange={(event) => updatePrice(index, "currency", event.target.value.toUpperCase())} /></label><label>{t("priceEffectiveFrom")}<input required={price.amount !== ""} type="date" value={price.effective_from} onChange={(event) => updatePrice(index, "effective_from", event.target.value)} /></label></div><label className="settings-checkbox"><input type="checkbox" checked={price.is_active} disabled={price.amount === ""} onChange={(event) => updatePrice(index, "is_active", event.target.checked)} />{t("active")}</label></fieldset>)}</div>{form.is_custom && <p className="plan-wizard-hint">{t("customPlanPriceHint")}</p>}</div>}
                        {createStep === 2 && <div className="plan-wizard-content"><div className="plan-module-grid">{modules.map((module) => <label className="settings-checkbox" key={module.id}><input type="checkbox" checked={form.module_ids.includes(Number(module.id))} onChange={() => toggleModule(module.id)} /><span>{module.name}<small>{module.code}</small></span></label>)}</div></div>}
                        {actionError && <p className="settings-form-error plan-wizard-error" role="alert">{actionError}</p>}
                        <footer className="plan-wizard-footer"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => createStep === 0 ? closeWizard() : setCreateStep((current) => current - 1)}>{createStep === 0 ? t("cancel") : t("previousPage")}</button>{createStep < 2 ? <button className="admin-modal-confirm" type="button" onClick={advanceCreateStep}>{t("nextStep")}</button> : <button className="admin-modal-confirm" type="button" onClick={() => save()} disabled={saving || !modules.length || form.module_ids.length === 0}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : (editor?.item ? "save" : "createPlan"))}</button>}</footer>
                    </section>
                </section>
            ) : pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingPlans")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("plansTitle")}</h2><p>{items.length} {t("plansCount")}</p></div><button className="settings-primary-button" type="button" onClick={startCreate}>{t("createPlan")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchPlans")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchPlans")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noPlans") : t("noPlanMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("planName")}</th><th>{t("planCode")}</th><th>{t("planPricing")}</th><th>{t("planLimits")}</th><th>{t("planModules")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((plan) => <tr key={plan.id}><td><strong>{plan.name}</strong><small>{plan.description}</small></td><td><code>{plan.code}</code></td><td><span>{t("billingMonthlyShort")}: {displayPrice(plan, "monthly")}</span><small>{t("billingYearlyShort")}: {displayPrice(plan, "yearly")}</small></td><td><span>{t("limitEmployees")}: {plan.max_employees ?? "∞"}</span><small>{t("limitSites")}: {plan.max_sites ?? "∞"} · {t("limitUsers")}: {plan.max_users ?? "∞"}</small></td><td><span className="settings-count">{plan.modules?.length ?? 0}</span></td><td><span className={`settings-status ${plan.is_active ? "status-active" : "status-inactive"}`}>{t(plan.is_active ? "active" : "inactive")}</span>{plan.is_custom && <small>{t("customPlan")}</small>}</td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(plan)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(plan); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div><button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m12.5 4.5-5 5.5 5 5.5" /></svg><span>{t("previousPage")}</span></button><button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m7.5 4.5 5 5.5-5 5.5" /></svg></button></div></footer>
                    </>}
                </section>
            )}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="plan-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="plan-delete-title">{t("confirmDelete")}</h2><p>{t("planDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
