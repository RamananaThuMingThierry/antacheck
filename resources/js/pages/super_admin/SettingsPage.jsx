import { useEffect, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const tabs = ["platform", "managements", "roles", "permissions", "paymentMethods"];

async function fetchJson(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        credentials: "same-origin",
        headers: { Accept: "application/json", ...options.headers },
    });
    const body = await response.json().catch(() => ({}));

    if (!response.ok) throw new Error(body.message ?? "Request failed");
    return body;
}

export function SettingsPage() {
    const { t } = useLanguage();
    const [activeTab, setActiveTab] = useState("platform");
    const [platform, setPlatform] = useState([]);
    const [managements, setManagements] = useState([]);
    const [roles, setRoles] = useState([]);
    const [permissions, setPermissions] = useState([]);
    const [paymentMethods, setPaymentMethods] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");
    const [notice, setNotice] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");

        try {
            const [platformResult, managementResult, roleResult, permissionResult, paymentResult] = await Promise.all([
                fetchJson("/super-admin/settings/platform"),
                fetchJson("/super-admin/settings/managements"),
                fetchJson("/super-admin/settings/roles"),
                fetchJson("/super-admin/settings/permissions"),
                fetchJson("/super-admin/settings/payment-methods"),
            ]);

            setPlatform(platformResult.data ?? []);
            setManagements(managementResult.data ?? []);
            setRoles(roleResult.data ?? []);
            setPermissions(permissionResult.data ?? []);
            setPaymentMethods(paymentResult.data ?? []);
        } catch {
            setPageError(t("settingsLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    function openEditor(type, item = null) {
        setActionError("");
        setNotice("");
        setEditor({ type, item });
    }

    async function saveItem(event) {
        event.preventDefault();
        if (!editor || saving) return;

        const form = new FormData(event.currentTarget);
        const isPermission = editor.type === "permission";
        const payload = isPermission ? { name: form.get("name") } : form;
        if (!isPermission) {
            payload.set("is_active", form.get("is_active") === "on" ? "1" : "0");
            if (editor.item) payload.set("_method", "PUT");
        }
        const endpoint = isPermission ? "permissions" : "payment-methods";
        const url = `/super-admin/settings/${endpoint}${editor.item ? `/${editor.item.id}` : ""}`;

        setSaving(true);
        setActionError("");

        try {
            const headers = { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content };
            const options = {
                method: isPermission && editor.item ? "PUT" : "POST",
                headers,
                body: isPermission ? JSON.stringify(payload) : payload,
            };
            if (isPermission) headers["Content-Type"] = "application/json";

            await fetchJson(url, options);
            setEditor(null);
            setNotice(t(isPermission ? "permissionSaved" : "paymentMethodSaved"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("settingsSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function deleteItem() {
        if (!deleteTarget || saving) return;

        const isPermission = deleteTarget.type === "permission";
        const endpoint = isPermission ? "permissions" : "payment-methods";
        setSaving(true);
        setActionError("");

        try {
            await fetchJson(`/super-admin/settings/${endpoint}/${deleteTarget.item.id}`, {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
            });
            setDeleteTarget(null);
            setNotice(t(isPermission ? "permissionDeleted" : "paymentMethodDeleted"));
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
            if (event.key === "Escape" && !saving) {
                setEditor(null);
                setDeleteTarget(null);
            }
        };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    return (
        <div className="settings-page">
            <div className="admin-page-heading">
                <div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("settings")}</h1><p>{t("settingsIntro")}</p></div>
            </div>

            <div className="settings-tabs" role="tablist" aria-label={t("settingsTabs")}>
                {tabs.map((tab) => (
                    <button className={activeTab === tab ? "is-active" : ""} type="button" role="tab" aria-selected={activeTab === tab} key={tab} onClick={() => { setActiveTab(tab); setNotice(""); }}>
                        {t(`settingsTab_${tab}`)}
                    </button>
                ))}
            </div>

            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? (
                <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div>
            ) : loading ? (
                <div className="settings-state" role="status">{t("loadingSettings")}</div>
            ) : (
                <>
                    {activeTab === "platform" && <PlatformInformation data={platform} t={t} />}
                    {activeTab === "managements" && <ManagementList users={managements} t={t} />}
                    {activeTab === "roles" && <RolesList items={roles} t={t} />}
                    {activeTab === "permissions" && <PermissionsList items={permissions} t={t} onCreate={() => openEditor("permission")} onEdit={(item) => openEditor("permission", item)} onDelete={(item) => setDeleteTarget({ type: "permission", item })} />}
                    {activeTab === "paymentMethods" && <PaymentMethodsList items={paymentMethods} t={t} onCreate={() => openEditor("paymentMethod")} onEdit={(item) => openEditor("paymentMethod", item)} onDelete={(item) => setDeleteTarget({ type: "paymentMethod", item })} />}
                </>
            )}

            {editor && (
                <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}>
                    <section className="admin-confirm-modal settings-editor-modal" role="dialog" aria-modal="true" aria-labelledby="settings-editor-title">
                        <div className="settings-modal-heading">
                            <h2 id="settings-editor-title">{t(editor.type === "permission" ? (editor.item ? "editPermission" : "createPermission") : (editor.item ? "editPaymentMethod" : "createPaymentMethod"))}</h2>
                            <button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button>
                        </div>
                        <form className="settings-editor-form" onSubmit={saveItem}>
                            {editor.type === "permission" ? (
                                <label>{t("permissionName")}<input name="name" required maxLength="255" defaultValue={editor.item?.name ?? ""} autoFocus /></label>
                            ) : (
                                <>
                                    <label>{t("paymentCode")}<input name="code" required maxLength="50" pattern="[A-Za-z0-9_-]+" defaultValue={editor.item?.code ?? ""} autoFocus /></label>
                                    <label>{t("paymentName")}<input name="name" required maxLength="120" defaultValue={editor.item?.name ?? ""} /></label>
                                    {editor.item?.logo_url && <div className="settings-current-logo"><img src={editor.item.logo_url} alt="" /><span>{t("currentPaymentLogo")}</span></div>}
                                    <label>{t("paymentLogo")}<input name="logo" type="file" accept="image/jpeg,image/png,image/webp" /></label>
                                    <small className="settings-upload-hint">{t("paymentLogoHelp")}</small>
                                    <label>{t("description")}<textarea name="description" maxLength="2000" rows="3" defaultValue={editor.item?.description ?? ""} /></label>
                                    <label>{t("sortOrder")}<input name="sort_order" type="number" min="0" max="10000" defaultValue={editor.item?.sort_order ?? 0} /></label>
                                    <label className="settings-checkbox"><input name="is_active" type="checkbox" defaultChecked={editor.item?.is_active ?? true} />{t("active")}</label>
                                </>
                            )}
                            {actionError && <p className="settings-form-error" role="alert">{actionError}</p>}
                            <div className="admin-modal-actions">
                                <button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button>
                                <button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button>
                            </div>
                        </form>
                    </section>
                </div>
            )}

            {deleteTarget && (
                <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}>
                    <section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="settings-delete-title">
                        <span className="admin-modal-icon" aria-hidden="true">!</span>
                        <h2 id="settings-delete-title">{t("confirmDelete")}</h2>
                        <p>{t("settingsDeleteConfirm")}</p>
                        {actionError && <p className="settings-form-error" role="alert">{actionError}</p>}
                        <div className="admin-modal-actions">
                            <button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button>
                            <button className="settings-delete-confirm" type="button" disabled={saving} onClick={deleteItem}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button>
                        </div>
                    </section>
                </div>
            )}
        </div>
    );
}

function PlatformInformation({ data, t }) {
    return (
        <section className="settings-card">
            <div className="settings-card-heading"><div><h2>{t("platformInformation")}</h2><p>{t("platformInformationIntro")}</p></div></div>
            <dl className="settings-info-list">
                {data.map((item) => <div className="settings-info-row" key={item.key}><dt>{t(`platform_${item.key}`)}</dt><dd>{item.value || "—"}</dd></div>)}
            </dl>
        </section>
    );
}

function ManagementList({ users, t }) {
    return (
        <section className="settings-card">
            <div className="settings-card-heading"><div><h2>{t("managementsTitle")}</h2><p>{t("managementsReadOnly")}</p></div><span className="settings-count">{users.length}</span></div>
            {users.length === 0 ? <div className="settings-empty">{t("noManagements")}</div> : (
                <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("name")}</th><th>{t("email")}</th><th>{t("roleColumn")}</th><th>{t("status")}</th><th>{t("createdAt")}</th></tr></thead>
                    <tbody>{users.map((user) => <tr key={user.id}><td><strong>{user.name}</strong></td><td>{user.email}</td><td>{user.roles.join(", ") || "—"}</td><td><span className={`settings-status status-${String(user.status).toLowerCase()}`}>{t(`userStatus_${user.status}`) || user.status}</span></td><td>{user.created_at ? new Intl.DateTimeFormat(document.documentElement.lang === "fr" ? "fr-FR" : "en-US", { dateStyle: "medium" }).format(new Date(user.created_at)) : "—"}</td></tr>)}</tbody>
                </table></div>
            )}
        </section>
    );
}

function RolesList({ items, t }) {
    return (
        <section className="settings-card">
            <div className="settings-card-heading"><div><h2>{t("rolesTitle")}</h2><p>{t("rolesReadOnly")}</p></div><span className="settings-count">{items.length}</span></div>
            {items.length === 0 ? <div className="settings-empty">{t("noRoles")}</div> : (
                <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("roleName")}</th><th>{t("guard")}</th><th>{t("permissionCount")}</th><th>{t("createdAt")}</th></tr></thead>
                    <tbody>{items.map((role) => <tr key={role.id}><td><strong>{role.name}</strong></td><td>{role.guard_name}</td><td>{role.permissions_count}</td><td>{role.created_at ? new Intl.DateTimeFormat(document.documentElement.lang === "fr" ? "fr-FR" : "en-US", { dateStyle: "medium" }).format(new Date(role.created_at)) : "—"}</td></tr>)}</tbody>
                </table></div>
            )}
        </section>
    );
}

function PermissionsList({ items, t, onCreate, onEdit, onDelete }) {
    const [search, setSearch] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);
    const normalizedSearch = search.trim().toLocaleLowerCase();
    const filteredItems = items.filter((item) => `${item.name} ${item.guard_name}`.toLocaleLowerCase().includes(normalizedSearch));
    const lastPage = Math.max(1, Math.ceil(filteredItems.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visibleItems = filteredItems.slice((currentPage - 1) * perPage, currentPage * perPage);

    return (
        <section className="settings-card">
            <div className="settings-card-heading"><div><h2>{t("permissionsTitle")}</h2><p>{t("permissionsIntro")}</p></div><button className="settings-primary-button" type="button" onClick={onCreate}>{t("createPermission")}</button></div>
            <div className="audit-table-toolbar">
                <label className="audit-page-size"><span>{t("rowsPerPage")}</span>
                    <select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}>
                        {[10, 20, 50, 100].map((size) => <option value={size} key={size}>{size}</option>)}
                    </select>
                </label>
                <label className="audit-search-field settings-permission-search">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
                    <span className="sr-only">{t("searchPermissions")}</span>
                    <input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchPermissions")} />
                </label>
                <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
            </div>
            {filteredItems.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noPermissions") : t("noPermissionMatches")}</div> : (
                <>
                    <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("permissionName")}</th><th>{t("guard")}</th><th>{t("actions")}</th></tr></thead>
                        <tbody>{visibleItems.map((item) => <tr key={item.id}><td><strong>{item.name}</strong></td><td>{item.guard_name}</td><td><RowActions item={item} t={t} onEdit={onEdit} onDelete={onDelete} /></td></tr>)}</tbody>
                    </table></div>
                    <footer className="audit-pagination">
                        <span>{t("showingRows")} {((currentPage - 1) * perPage) + 1}–{Math.min(currentPage * perPage, filteredItems.length)} {t("of")} {filteredItems.length}</span>
                        <div>
                            <button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m12.5 4.5-5 5.5 5 5.5" /></svg><span>{t("previousPage")}</span>
                            </button>
                            <button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}>
                                <span>{t("nextPage")}</span><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m7.5 4.5 5 5.5-5 5.5" /></svg>
                            </button>
                        </div>
                    </footer>
                </>
            )}
        </section>
    );
}

function PaymentMethodsList({ items, t, onCreate, onEdit, onDelete }) {
    return (
        <section className="settings-card">
            <div className="settings-card-heading"><div><h2>{t("paymentMethodsTitle")}</h2><p>{t("paymentMethodsIntro")}</p></div><button className="settings-primary-button" type="button" onClick={onCreate}>{t("createPaymentMethod")}</button></div>
            {items.length === 0 ? <div className="settings-empty">{t("noPaymentMethods")}</div> : (
                <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("paymentCode")}</th><th>{t("paymentName")}</th><th>{t("status")}</th><th>{t("sortOrder")}</th><th>{t("actions")}</th></tr></thead>
                    <tbody>{items.map((item) => <tr key={item.id}><td><code>{item.code}</code></td><td><div className="settings-payment-name">{item.logo_url && <img src={item.logo_url} alt="" />}<span><strong>{item.name}</strong><small>{item.description}</small></span></div></td><td><span className={`settings-status ${item.is_active ? "status-active" : "status-inactive"}`}>{t(item.is_active ? "active" : "inactive")}</span></td><td>{item.sort_order}</td><td><RowActions item={item} t={t} onEdit={onEdit} onDelete={onDelete} /></td></tr>)}</tbody>
                </table></div>
            )}
        </section>
    );
}

function RowActions({ item, t, onEdit, onDelete }) {
    return <div className="settings-row-actions"><button type="button" onClick={() => onEdit(item)}>{t("edit")}</button><button type="button" onClick={() => onDelete(item)}>{t("delete")}</button></div>;
}
