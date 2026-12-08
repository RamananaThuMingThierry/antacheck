import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyForm = () => ({ code: "", name: "", type: "branch", description: "", email: "", phone: "", secondary_phone: "", address: "", city: "", region: "", country: "MG", latitude: "", longitude: "", timezone: "Indian/Antananarivo", is_main: false, status: "active" });
const siteTypes = ["headquarters", "branch", "office", "warehouse", "operational", "other"];
const siteStatuses = ["active", "inactive", "suspended", "closed"];

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

export function SitesPage() {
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
            const result = await request("/admin/sites");
            setItems(result.data ?? []);
        } catch {
            setPageError(t("sitesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle ? items.filter((site) => [site.code, site.name, site.city, site.region, site.address, site.email, site.phone].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);

    function openEditor(site = null) {
        setActionError("");
        setEditor({ site });
        setForm(site ? {
            code: site.code ?? "", name: site.name ?? "", type: site.type ?? "branch", description: site.description ?? "", email: site.email ?? "",
            phone: site.phone ?? "", secondary_phone: site.secondary_phone ?? "", address: site.address ?? "", city: site.city ?? "", region: site.region ?? "",
            country: site.country ?? "MG", latitude: site.latitude ?? "", longitude: site.longitude ?? "", timezone: site.timezone ?? "Indian/Antananarivo",
            is_main: Boolean(site.is_main), status: site.status ?? "active",
        } : { ...emptyForm(), is_main: items.length === 0 });
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/sites${editor.site ? `/${editor.site.id}` : ""}`, {
                method: editor.site ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ ...form, latitude: form.latitude === "" ? null : Number(form.latitude), longitude: form.longitude === "" ? null : Number(form.longitude) }),
            });
            setEditor(null);
            setNotice(t(editor.site ? "siteUpdated" : "siteCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("sitesSaveError") : error.message === "The active plan site limit has been reached." ? t("siteLimitReached") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/sites/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("siteDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("siteDeleteError") : error.message === "Archive or move this site’s departments before archiving the site." ? t("siteHasDepartmentsError") : error.message);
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
        <div className="settings-page sites-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("sitesTitle")}</h1><p>{t("sitesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingSites")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("sitesTitle")}</h2><p>{items.length} {t("sitesCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()}>{t("createSite")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchSites")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchSites")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noSites") : t("noSiteMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("siteCode")}</th><th>{t("siteName")}</th><th>{t("siteType")}</th><th>{t("siteLocation")}</th><th>{t("siteMain")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((site) => <tr key={site.id}><td><code>{site.code}</code></td><td><strong>{site.name}</strong><small>{site.email || site.phone || site.description || "—"}</small></td><td>{t(`siteType_${site.type}`)}</td><td>{[site.city, site.region, site.country].filter(Boolean).join(", ") || "—"}</td><td>{site.is_main ? <span className="settings-status status-active">{t("siteMain")}</span> : "—"}</td><td><span className={`settings-status ${site.status === "active" ? "status-active" : "status-inactive"}`}>{t(`siteStatus_${site.status}`)}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(site)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(site); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div>
                            <button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><span>{t("previousPage")}</span></button>
                            <button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span></button>
                        </div></footer>
                    </>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal site-editor-modal" role="dialog" aria-modal="true" aria-labelledby="site-editor-title">
                <div className="settings-modal-heading"><h2 id="site-editor-title">{t(editor.site ? "editSite" : "createSite")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form site-form-grid" onSubmit={save}>
                    <label>{t("siteCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} autoFocus /></label>
                    <label>{t("siteName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label>
                    <label>{t("siteType")}<select required value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value })}>{siteTypes.map((type) => <option key={type} value={type}>{t(`siteType_${type}`)}</option>)}</select></label>
                    <label>{t("siteStatusLabel")}<select required value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{siteStatuses.map((status) => <option key={status} value={status}>{t(`siteStatus_${status}`)}</option>)}</select></label>
                    <label className="site-form-wide">{t("description")}<textarea rows="2" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    <label>{t("email")}<input type="email" maxLength="255" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} /></label>
                    <label>{t("phone")}<input maxLength="30" value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} /></label>
                    <label>{t("secondaryPhone")}<input maxLength="30" value={form.secondary_phone} onChange={(event) => setForm({ ...form, secondary_phone: event.target.value })} /></label>
                    <label className="site-form-wide">{t("siteAddress")}<input value={form.address} onChange={(event) => setForm({ ...form, address: event.target.value })} /></label>
                    <label>{t("city")}<input maxLength="100" value={form.city} onChange={(event) => setForm({ ...form, city: event.target.value })} /></label>
                    <label>{t("region")}<input maxLength="100" value={form.region} onChange={(event) => setForm({ ...form, region: event.target.value })} /></label>
                    <label>{t("countryCode")}<input required minLength="2" maxLength="2" pattern="[A-Za-z]{2}" value={form.country} onChange={(event) => setForm({ ...form, country: event.target.value.toUpperCase() })} /></label>
                    <label>{t("timezone")}<input required maxLength="100" value={form.timezone} onChange={(event) => setForm({ ...form, timezone: event.target.value })} /></label>
                    <label>{t("latitude")}<input type="number" step="any" min="-90" max="90" value={form.latitude} onChange={(event) => setForm({ ...form, latitude: event.target.value })} /></label>
                    <label>{t("longitude")}<input type="number" step="any" min="-180" max="180" value={form.longitude} onChange={(event) => setForm({ ...form, longitude: event.target.value })} /></label>
                    <label className="settings-checkbox site-form-wide"><input type="checkbox" checked={form.is_main} onChange={(event) => setForm({ ...form, is_main: event.target.checked })} />{t("siteMainDescription")}</label>
                    {actionError && <p className="settings-form-error site-form-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions site-form-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="site-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="site-delete-title">{t("confirmDelete")}</h2><p>{t("siteDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
