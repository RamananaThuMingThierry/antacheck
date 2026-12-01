import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const blankForm = { module_id: "", code: "", name: "", description: "", icon: "", supports_web: true, supports_mobile: false, requires_device: false, identification_methods: [], requires_approval: false, is_active: true, sort_order: 0 };
const methods = ["NFC", "QR_CODE", "PIN", "BIOMETRIC"];

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function ServicesPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [modules, setModules] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(blankForm);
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
            const result = await request("/super-admin/services/data");
            setItems(result.data ?? []);
            setModules(result.modules ?? []);
        } catch {
            setPageError(t("servicesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();
        return query ? items.filter((service) => [service.code, service.name, service.description, service.module?.name].some((value) => String(value ?? "").toLocaleLowerCase().includes(query))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);

    function openEditor(item = null) {
        setActionError("");
        setEditor({ item });
        setForm(item ? {
            module_id: String(item.module_id), code: item.code ?? "", name: item.name ?? "", description: item.description ?? "", icon: item.icon ?? "",
            supports_web: Boolean(item.supports_web), supports_mobile: Boolean(item.supports_mobile), requires_device: Boolean(item.requires_device),
            identification_methods: item.identification_methods ?? [], requires_approval: Boolean(item.requires_approval), is_active: Boolean(item.is_active), sort_order: item.sort_order ?? 0,
        } : { ...blankForm, module_id: modules.length ? String(modules[0].id) : "" });
    }

    function toggleMethod(method) {
        setForm((current) => ({ ...current, identification_methods: current.identification_methods.includes(method) ? current.identification_methods.filter((value) => value !== method) : [...current.identification_methods, method] }));
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            await request(`/super-admin/services${editor.item ? `/${editor.item.id}` : ""}`, {
                method: editor.item ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrf },
                body: JSON.stringify({ ...form, module_id: Number(form.module_id), sort_order: Number(form.sort_order) || 0 }),
            });
            setEditor(null);
            setNotice(t(editor.item ? "serviceUpdated" : "serviceCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("servicesSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/super-admin/services/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("serviceDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("settingsDeleteError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    const modalOpen = Boolean(editor || deleteTarget);
    useEffect(() => {
        if (!modalOpen) return undefined;
        const closeOnEscape = (event) => { if (event.key === "Escape" && !saving) { setEditor(null); setDeleteTarget(null); } };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    return (
        <div className="settings-page services-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("servicesTitle")}</h1><p>{t("servicesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingServices")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("servicesTitle")}</h2><p>{items.length} {t("servicesCount")}</p></div><button className="settings-primary-button" type="button" disabled={!modules.length} onClick={() => openEditor()}>{t("createService")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchServices")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchServices")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noServices") : t("noServiceMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("serviceModule")}</th><th>{t("serviceCode")}</th><th>{t("serviceName")}</th><th>{t("servicePlatforms")}</th><th>{t("serviceRequirements")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((item) => <tr key={item.id}><td>{item.module?.name ?? "—"}</td><td><code>{item.code}</code></td><td><strong>{item.name}</strong><small>{item.description}</small></td><td>{[item.supports_web && t("platformWeb"), item.supports_mobile && t("platformMobile")].filter(Boolean).join(" · ") || "—"}</td><td>{[item.requires_device && t("requiresDevice"), item.requires_approval && t("requiresApproval")].filter(Boolean).join(" · ") || "—"}</td><td><span className={`settings-status ${item.is_active ? "status-active" : "status-inactive"}`}>{t(item.is_active ? "active" : "inactive")}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(item)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(item); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div>
                            <button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m12.5 4.5-5 5.5 5 5.5" /></svg><span>{t("previousPage")}</span></button>
                            <button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m7.5 4.5 5 5.5-5 5.5" /></svg></button>
                        </div></footer>
                    </>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal service-editor-modal" role="dialog" aria-modal="true" aria-labelledby="service-editor-title">
                <div className="settings-modal-heading"><h2 id="service-editor-title">{t(editor.item ? "editService" : "createService")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form" onSubmit={save}>
                    <label>{t("serviceModule")}<select required value={form.module_id} onChange={(event) => setForm({ ...form, module_id: event.target.value })}>{modules.map((module) => <option key={module.id} value={module.id}>{module.name} ({module.code})</option>)}</select></label>
                    <label>{t("serviceCode")}<input required maxLength="100" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} autoFocus /></label>
                    <label>{t("serviceName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label>
                    <label>{t("moduleDescription")}<textarea maxLength="5000" rows="3" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    <label>{t("moduleIcon")}<input maxLength="100" value={form.icon} onChange={(event) => setForm({ ...form, icon: event.target.value })} /></label>
                    <label>{t("sortOrder")}<input type="number" min="0" max="10000" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} /></label>
                    <fieldset className="service-form-options"><legend>{t("servicePlatforms")}</legend><label className="settings-checkbox"><input type="checkbox" checked={form.supports_web} onChange={(event) => setForm({ ...form, supports_web: event.target.checked })} />{t("platformWeb")}</label><label className="settings-checkbox"><input type="checkbox" checked={form.supports_mobile} onChange={(event) => setForm({ ...form, supports_mobile: event.target.checked })} />{t("platformMobile")}</label></fieldset>
                    <fieldset className="service-form-options"><legend>{t("identificationMethods")}</legend><div className="service-method-options">{methods.map((method) => <label className="settings-checkbox" key={method}><input type="checkbox" checked={form.identification_methods.includes(method)} onChange={() => toggleMethod(method)} />{t(`method_${method}`)}</label>)}</div></fieldset>
                    <fieldset className="service-form-options"><legend>{t("serviceRequirements")}</legend><label className="settings-checkbox"><input type="checkbox" checked={form.requires_device} onChange={(event) => setForm({ ...form, requires_device: event.target.checked })} />{t("requiresDevice")}</label><label className="settings-checkbox"><input type="checkbox" checked={form.requires_approval} onChange={(event) => setForm({ ...form, requires_approval: event.target.checked })} />{t("requiresApproval")}</label></fieldset>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />{t("active")}</label>
                    {actionError && <p className="settings-form-error" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="service-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="service-delete-title">{t("confirmDelete")}</h2><p>{t("serviceDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
