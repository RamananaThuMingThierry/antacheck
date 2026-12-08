import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyForm = () => ({ site_id: "", parent_id: "", code: "", name: "", description: "", email: "", phone: "", status: "active", sort_order: 0 });
const statuses = ["active", "inactive", "suspended", "archived"];

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function DepartmentsPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [sites, setSites] = useState([]);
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
            const result = await request("/admin/departments");
            setItems(result.data ?? []);
            setSites(result.sites ?? []);
        } catch {
            setPageError(t("departmentsLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle ? items.filter((department) => [department.code, department.name, department.description, department.site?.name, department.parent?.name].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);
    const possibleParents = items.filter((department) => String(department.site_id) === String(form.site_id) && department.id !== editor?.department?.id && department.status !== "archived");

    function openEditor(department = null) {
        setActionError("");
        setEditor({ department });
        setForm(department ? {
            site_id: String(department.site_id), parent_id: department.parent_id ? String(department.parent_id) : "", code: department.code ?? "",
            name: department.name ?? "", description: department.description ?? "", email: department.email ?? "", phone: department.phone ?? "",
            status: department.status ?? "active", sort_order: department.sort_order ?? 0,
        } : { ...emptyForm(), site_id: sites.length ? String(sites[0].id) : "" });
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/departments${editor.department ? `/${editor.department.id}` : ""}`, {
                method: editor.department ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ ...form, site_id: Number(form.site_id), parent_id: form.parent_id ? Number(form.parent_id) : null, sort_order: Number(form.sort_order) || 0 }),
            });
            setEditor(null);
            setNotice(t(editor.department ? "departmentUpdated" : "departmentCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("departmentsSaveError") : error.message === "A department with children cannot be moved to another site." ? t("departmentMoveChildrenError") : error.message === "A department with positions cannot be moved to another site." ? t("departmentMovePositionsError") : error.message === "A department with active child departments cannot be archived." ? t("departmentHasChildrenError") : error.message === "A department with positions cannot be archived." ? t("departmentHasPositionsError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/departments/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("departmentDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("departmentDeleteError") : error.message === "A department with active child departments cannot be archived." ? t("departmentHasChildrenError") : error.message === "A department with positions cannot be archived." ? t("departmentHasPositionsError") : error.message);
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
        <div className="settings-page departments-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("departmentsTitle")}</h1><p>{t("departmentsIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingDepartments")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("departmentsTitle")}</h2><p>{items.length} {t("departmentsCount")}</p></div><button className="settings-primary-button" type="button" disabled={sites.length === 0} onClick={() => openEditor()}>{t("createDepartment")}</button></div>
                    {sites.length === 0 && <p className="settings-notice">{t("departmentsNeedSite")}</p>}
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchDepartments")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchDepartments")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noDepartments") : t("noDepartmentMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("departmentCode")}</th><th>{t("departmentName")}</th><th>{t("siteName")}</th><th>{t("departmentParent")}</th><th>{t("status")}</th><th>{t("sortOrder")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((department) => <tr key={department.id}><td><code>{department.code}</code></td><td><strong>{department.name}</strong><small>{department.email || department.description || "—"}</small></td><td>{department.site?.name ?? "—"}</td><td>{department.parent?.name ?? "—"}</td><td><span className={`settings-status ${department.status === "active" ? "status-active" : "status-inactive"}`}>{t(`departmentStatus_${department.status}`)}</span></td><td>{department.sort_order}</td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(department)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(department); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div><button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><span>{t("previousPage")}</span></button><button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span></button></div></footer>
                    </>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal department-editor-modal" role="dialog" aria-modal="true" aria-labelledby="department-editor-title">
                <div className="settings-modal-heading"><h2 id="department-editor-title">{t(editor.department ? "editDepartment" : "createDepartment")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form department-form-grid" onSubmit={save}>
                    <label>{t("siteName")}<select required value={form.site_id} onChange={(event) => setForm({ ...form, site_id: event.target.value, parent_id: "" })}>{sites.map((site) => <option key={site.id} value={site.id}>{site.name} ({site.code})</option>)}</select></label>
                    <label>{t("departmentParent")}<select value={form.parent_id} onChange={(event) => setForm({ ...form, parent_id: event.target.value })}><option value="">{t("noDepartmentParent")}</option>{possibleParents.map((department) => <option key={department.id} value={department.id}>{department.name} ({department.code})</option>)}</select></label>
                    <label>{t("departmentCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} autoFocus /></label>
                    <label>{t("departmentName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label>
                    <label>{t("departmentStatusLabel")}<select required value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{statuses.map((status) => <option key={status} value={status}>{t(`departmentStatus_${status}`)}</option>)}</select></label>
                    <label>{t("sortOrder")}<input type="number" required min="0" max="10000" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} /></label>
                    <label>{t("email")}<input type="email" maxLength="255" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} /></label>
                    <label>{t("phone")}<input maxLength="30" value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} /></label>
                    <label className="department-form-wide">{t("description")}<textarea rows="2" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    {actionError && <p className="settings-form-error department-form-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions department-form-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving || sites.length === 0}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="department-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="department-delete-title">{t("confirmDelete")}</h2><p>{t("departmentDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
