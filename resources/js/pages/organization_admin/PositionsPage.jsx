import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const levels = ["executive", "director", "manager", "supervisor", "senior", "intermediate", "junior", "operational", "intern"];
const statuses = ["active", "inactive"];
const emptyForm = () => ({ site_id: "", department_id: "", code: "", name: "", description: "", responsibilities: "", requirements: "", level: "", is_managerial: false, status: "active", sort_order: 0 });

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function PositionsPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [sites, setSites] = useState([]);
    const [departments, setDepartments] = useState([]);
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
            const result = await request("/admin/positions");
            setItems(result.data ?? []);
            setSites(result.sites ?? []);
            setDepartments(result.departments ?? []);
        } catch {
            setPageError(t("positionsLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle ? items.filter((position) => [position.code, position.name, position.description, position.site?.name, position.department?.name, position.level].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);
    const availableDepartments = departments.filter((department) => String(department.site_id) === String(form.site_id));

    function openEditor(position = null) {
        setActionError("");
        setEditor({ position });
        setForm(position ? {
            site_id: String(position.site_id), department_id: String(position.department_id), code: position.code ?? "", name: position.name ?? "",
            description: position.description ?? "", responsibilities: position.responsibilities ?? "", requirements: position.requirements ?? "",
            level: position.level ?? "", is_managerial: Boolean(position.is_managerial), status: position.status ?? "active", sort_order: position.sort_order ?? 0,
        } : { ...emptyForm(), site_id: sites.length ? String(sites[0].id) : "" });
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/positions${editor.position ? `/${editor.position.id}` : ""}`, {
                method: editor.position ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ ...form, site_id: Number(form.site_id), department_id: Number(form.department_id), level: form.level || null, sort_order: Number(form.sort_order) || 0 }),
            });
            setEditor(null);
            setNotice(t(editor.position ? "positionUpdated" : "positionCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("positionsSaveError") : error.message === "A position assigned to employees cannot be moved to another department." ? t("positionAssignedMoveError") : error.message === "A position assigned to employees cannot be archived." ? t("positionAssignedArchiveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/positions/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("positionDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("positionDeleteError") : error.message === "A position assigned to employees cannot be archived." ? t("positionAssignedArchiveError") : error.message);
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
        <div className="settings-page positions-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("positionsTitle")}</h1><p>{t("positionsIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingPositions")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("positionsTitle")}</h2><p>{items.length} {t("positionsCount")}</p></div><button className="settings-primary-button" type="button" disabled={!departments.length} onClick={() => openEditor()}>{t("createPosition")}</button></div>
                    {departments.length === 0 && <p className="settings-notice">{t("positionsNeedDepartment")}</p>}
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchPositions")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchPositions")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noPositions") : t("noPositionMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("positionCode")}</th><th>{t("positionName")}</th><th>{t("siteName")}</th><th>{t("departmentName")}</th><th>{t("positionLevel")}</th><th>{t("positionManagerial")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((position) => <tr key={position.id}><td><code>{position.code}</code></td><td><strong>{position.name}</strong><small>{position.description}</small></td><td>{position.site?.name ?? "—"}</td><td>{position.department?.name ?? "—"}</td><td>{position.level ? t(`positionLevel_${position.level}`) : "—"}</td><td>{t(position.is_managerial ? "yes" : "no")}</td><td><span className={`settings-status ${position.status === "active" ? "status-active" : "status-inactive"}`}>{t(`positionStatus_${position.status}`)}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(position)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(position); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div><button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><span>{t("previousPage")}</span></button><button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span></button></div></footer>
                    </>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal position-editor-modal" role="dialog" aria-modal="true" aria-labelledby="position-editor-title">
                <div className="settings-modal-heading"><h2 id="position-editor-title">{t(editor.position ? "editPosition" : "createPosition")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form position-form-grid" onSubmit={save}>
                    <label>{t("siteName")}<select required value={form.site_id} onChange={(event) => setForm({ ...form, site_id: event.target.value, department_id: "" })}>{sites.map((site) => <option key={site.id} value={site.id}>{site.name} ({site.code})</option>)}</select></label>
                    <label>{t("departmentName")}<select required value={form.department_id} onChange={(event) => setForm({ ...form, department_id: event.target.value })}><option value="">{t("selectDepartment")}</option>{availableDepartments.map((department) => <option key={department.id} value={department.id}>{department.name} ({department.code})</option>)}</select></label>
                    <label>{t("positionCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} autoFocus /></label>
                    <label>{t("positionName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label>
                    <label>{t("positionLevel")}<select value={form.level} onChange={(event) => setForm({ ...form, level: event.target.value })}><option value="">{t("noPositionLevel")}</option>{levels.map((level) => <option key={level} value={level}>{t(`positionLevel_${level}`)}</option>)}</select></label>
                    <label>{t("positionStatusLabel")}<select required value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{statuses.map((status) => <option key={status} value={status}>{t(`positionStatus_${status}`)}</option>)}</select></label>
                    <label>{t("sortOrder")}<input type="number" required min="0" max="10000" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} /></label>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_managerial} onChange={(event) => setForm({ ...form, is_managerial: event.target.checked })} />{t("positionManagerial")}</label>
                    <label className="position-form-wide">{t("description")}<textarea rows="2" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    {actionError && <p className="settings-form-error position-form-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions position-form-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving || availableDepartments.length === 0}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="position-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="position-delete-title">{t("confirmDelete")}</h2><p>{t("positionDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
