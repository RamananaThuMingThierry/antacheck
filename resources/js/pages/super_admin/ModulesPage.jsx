import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyForm = { code: "", name: "", description: "", icon: "", is_core: false, is_active: true, sort_order: 0 };

async function request(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        credentials: "same-origin",
        headers: { Accept: "application/json", ...options.headers },
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function ModulesPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(emptyForm);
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
            const result = await request("/super-admin/modules/data");
            setItems(result.data ?? []);
        } catch {
            setPageError(t("modulesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        if (!needle) return items;
        return items.filter((item) => [item.code, item.name, item.description, item.icon].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle)));
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);

    function openEditor(item = null) {
        setActionError("");
        setEditor({ item });
        setForm(item ? {
            code: item.code ?? "", name: item.name ?? "", description: item.description ?? "", icon: item.icon ?? "",
            is_core: Boolean(item.is_core), is_active: Boolean(item.is_active), sort_order: item.sort_order ?? 0,
        } : emptyForm);
    }

    async function save(event) {
        event.preventDefault();
        if (saving) return;
        setSaving(true);
        setActionError("");
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            await request(`/super-admin/modules${editor.item ? `/${editor.item.id}` : ""}`, {
                method: editor.item ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrf },
                body: JSON.stringify({ ...form, sort_order: Number(form.sort_order) || 0 }),
            });
            setEditor(null);
            setNotice(t(editor.item ? "moduleUpdated" : "moduleCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("modulesSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/super-admin/modules/${deleteTarget.id}`, {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
            });
            setDeleteTarget(null);
            setNotice(t("moduleDeleted"));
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
        const closeOnEscape = (event) => {
            if (event.key === "Escape" && !saving) { setEditor(null); setDeleteTarget(null); }
        };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    return (
        <div className="settings-page modules-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("modulesTitle")}</h1><p>{t("modulesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingModules")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("modulesTitle")}</h2><p>{items.length} {t("modulesCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()}>{t("createModule")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchModules")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchModules")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noModules") : t("noModuleMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("moduleCode")}</th><th>{t("moduleName")}</th><th>{t("moduleIcon")}</th><th>{t("moduleCore")}</th><th>{t("status")}</th><th>{t("sortOrder")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((item) => <tr key={item.id}><td><code>{item.code}</code></td><td><strong>{item.name}</strong><small>{item.description}</small></td><td>{item.icon || "—"}</td><td><span className={`settings-status ${item.is_core ? "status-active" : "status-inactive"}`}>{t(item.is_core ? "yes" : "no")}</span></td><td><span className={`settings-status ${item.is_active ? "status-active" : "status-inactive"}`}>{t(item.is_active ? "active" : "inactive")}</span></td><td>{item.sort_order}</td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(item)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(item); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div>
                            <button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m12.5 4.5-5 5.5 5 5.5" /></svg><span>{t("previousPage")}</span></button>
                            <button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m7.5 4.5 5 5.5-5 5.5" /></svg></button>
                        </div></footer>
                    </>}
                </section>
            )}
            {editor !== null && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal" role="dialog" aria-modal="true" aria-labelledby="module-editor-title">
                <div className="settings-modal-heading"><h2 id="module-editor-title">{t(editor.item ? "editModule" : "createModule")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form" onSubmit={save}>
                    <label>{t("moduleCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} autoFocus /></label>
                    <label>{t("moduleName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label>
                    <label>{t("moduleDescription")}<textarea maxLength="5000" rows="3" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    <label>{t("moduleIcon")}<input maxLength="100" value={form.icon} onChange={(event) => setForm({ ...form, icon: event.target.value })} /></label>
                    <label>{t("sortOrder")}<input type="number" min="0" max="10000" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} /></label>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_core} onChange={(event) => setForm({ ...form, is_core: event.target.checked })} />{t("moduleCore")}</label>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />{t("active")}</label>
                    {actionError && <p className="settings-form-error" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="module-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="module-delete-title">{t("confirmDelete")}</h2><p>{t("moduleDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
