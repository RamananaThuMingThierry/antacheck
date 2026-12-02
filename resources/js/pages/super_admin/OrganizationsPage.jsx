import { useEffect, useMemo, useRef, useState } from "react";
import { Link, useLocation } from "react-router-dom";
import { useLanguage } from "../../hooks/useLanguage";

const organizationsUrl = "/super-admin/organizations";
const archivedStatus = "ARCHIVED";
const perPage = 10;
const organizationActions = {
    archive: {
        method: "DELETE",
        path: "",
        title: "confirmOrganizationArchive",
        description: "organizationArchiveConfirm",
        label: "archiveOrganization",
        notice: "organizationArchived",
        error: "organizationArchiveError",
    },
    restore: {
        method: "PATCH",
        path: "/restore",
        title: "confirmOrganizationRestore",
        description: "organizationRestoreConfirm",
        label: "restoreOrganization",
        notice: "organizationRestored",
        error: "organizationRestoreError",
    },
    forceDelete: {
        method: "DELETE",
        path: "/force-delete",
        title: "forceDeleteOrganization",
        description: "organizationForceDeleteConfirm",
        label: "forceDeleteOrganization",
        notice: "organizationForceDeleted",
        error: "settingsDeleteError",
    },
};

export function OrganizationsPage() {
    const { t } = useLanguage();
    const { state } = useLocation();
    const [organizations, setOrganizations] = useState([]);
    const [statuses, setStatuses] = useState([]);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState(false);
    const [search, setSearch] = useState("");
    const [status, setStatus] = useState("");
    const [page, setPage] = useState(1);
    const [actionTarget, setActionTarget] = useState(null);
    const [submitting, setSubmitting] = useState(false);
    const [actionError, setActionError] = useState(null);
    const [notice, setNotice] = useState(null);
    const actionDialog = useRef(null);
    const action = actionTarget ? organizationActions[actionTarget.type] : null;

    async function loadOrganizations(signal) {
        setLoading(true);
        setLoadError(false);
        try {
            const response = await fetch(`${organizationsUrl}/data`, {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                signal,
            });
            if (!response.ok) throw new Error("Load failed");

            const result = await response.json();
            setOrganizations(result.data);
            setStatuses(result.statuses);
        } catch (error) {
            if (error.name !== "AbortError") setLoadError(true);
        } finally {
            if (!signal?.aborted) setLoading(false);
        }
    }

    useEffect(() => {
        const controller = new AbortController();
        loadOrganizations(controller.signal);
        return () => controller.abort();
    }, []);

    useEffect(() => {
        if (actionTarget) actionDialog.current.showModal();
    }, [actionTarget]);

    function openAction(type, organization) {
        setActionError(null);
        setActionTarget({ type, organization });
    }

    async function submitAction() {
        if (!action || submitting) return;
        setSubmitting(true);
        setActionError(null);

        try {
            const response = await fetch(`${organizationsUrl}/${actionTarget.organization.id}${action.path}`, {
                method: action.method,
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            if (!response.ok) {
                setActionError(response.status === 409 && actionTarget.type === "forceDelete" ? "organizationForceDeleteBlocked" : action.error);
                return;
            }

            setNotice(action.notice);
            actionDialog.current?.close();
            await loadOrganizations();
        } catch {
            setActionError(action.error);
        } finally {
            setSubmitting(false);
        }
    }

    const filtered = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();
        return organizations.filter((organization) => {
            const values = [organization.name, organization.legal_name, organization.code, organization.email, organization.nif, organization.stat, organization.rcs];
            return (!status || organization.status === status)
                && values.some((value) => value?.toLocaleLowerCase().includes(query));
        });
    }, [organizations, search, status]);

    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const firstRow = (currentPage - 1) * perPage;
    const visible = filtered.slice(firstRow, firstRow + perPage);
    const organizationNotice = notice ?? state?.organizationNotice;

    return (
        <div className="settings-page">
            <div className="admin-page-heading">
                <div><h1>{t("organizationsTitle")}</h1></div>
            </div>
            {organizationNotice && <p className="settings-notice" role="status">{t(organizationNotice)}</p>}
            {loadError ? (
                <div className="settings-state settings-error" role="alert">
                    <p>{t("organizationsLoadError")}</p>
                    <button type="button" onClick={() => loadOrganizations()}>{t("retry")}</button>
                </div>
            ) : loading ? (
                <div className="settings-state" role="status">{t("loadingOrganizations")}</div>
            ) : (
                <section className="settings-card" aria-label={t("organizationsTitle")}>
                    <div className="settings-card-heading">
                        <span className="text-sm text-[#526057]">{t(organizations.length === 1 ? "organizationCount" : "organizationsCount", { count: organizations.length })}</span>
                        <Link className="settings-primary-button inline-flex items-center" to="create">{t("createOrganization")}</Link>
                    </div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field">
                            <span className="sr-only">{t("searchOrganizations")}</span>
                            <input type="search" value={search} placeholder={t("searchOrganizations")} onChange={(event) => { setSearch(event.target.value); setPage(1); }} />
                        </label>
                        <label className="modules-per-page">
                            {t("status")}
                            <select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }}>
                                <option value="">{t("organizationAllStatuses")}</option>
                                {statuses.map((value) => <option key={value} value={value}>{t(`organizationStatus_${value}`)}</option>)}
                            </select>
                        </label>
                    </div>
                    {visible.length === 0 ? (
                        <div className="settings-empty">{t(organizations.length ? "noOrganizationMatches" : "noOrganizations")}</div>
                    ) : (
                        <>
                            <div className="settings-table-scroll">
                                <table className="settings-table">
                                    <thead>
                                        <tr>
                                            {["organizationName", "organizationCode", "organizationContact", "organizationLocation", "status", "actions"].map((label) => <th key={label} scope="col">{t(label)}</th>)}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {visible.map((organization) => (
                                            <tr key={organization.id}>
                                                <td>
                                                    <div className="flex items-center gap-3">
                                                        {organization.logo_url && <img className="size-9 shrink-0 rounded-lg border border-[#e8ede9] object-contain" src={organization.logo_url} alt="" />}
                                                        <div>
                                                            <strong>{organization.name}</strong>
                                                            {organization.legal_name && organization.legal_name !== organization.name && <small>{organization.legal_name}</small>}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><code>{organization.code}</code></td>
                                                <td>
                                                    {organization.email || organization.phone || "—"}
                                                    {organization.email && organization.phone && <small>{organization.phone}</small>}
                                                </td>
                                                <td>{[organization.city, organization.country].filter(Boolean).join(", ") || "—"}</td>
                                                <td>
                                                    <span className={`settings-status status-${organization.status === archivedStatus ? "expired" : organization.status.toLowerCase()}`}>
                                                        {statuses.includes(organization.status) ? t(`organizationStatus_${organization.status}`) : organization.status}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div className="settings-row-actions">
                                                        {organization.deleted_at ? (
                                                            <>
                                                                <button type="button" onClick={() => openAction("restore", organization)}>{t("restoreOrganization")}</button>
                                                                <button type="button" onClick={() => openAction("forceDelete", organization)}>{t("forceDeleteOrganization")}</button>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <Link className="inline-flex items-center rounded-md border border-[#e2e8e4] px-2 py-1 text-xs font-semibold text-[#176843] hover:bg-[#f6f8f6]" to={`${organization.id}/manage`}>{t("manageOrganization")}</Link>
                                                                <Link className="inline-flex items-center rounded-md border border-[#e2e8e4] px-2 py-1 text-xs font-semibold text-[#176843] hover:bg-[#f6f8f6]" to={`${organization.id}/edit`}>{t("edit")}</Link>
                                                                <button type="button" onClick={() => openAction("archive", organization)}>{t("delete")}</button>
                                                            </>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {lastPage > 1 && (
                                <footer className="audit-pagination">
                                    <span>{t("showingRows")} {firstRow + 1}–{firstRow + visible.length} {t("of")} {filtered.length}</span>
                                    <div>
                                        <button type="button" disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}>{t("previousPage")}</button>
                                        <button type="button" disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}>{t("nextPage")}</button>
                                    </div>
                                </footer>
                            )}
                        </>
                    )}
                </section>
            )}
            {action && (
                <dialog
                    ref={actionDialog}
                    className="admin-confirm-modal m-auto max-w-[calc(100%-2.5rem)] backdrop:bg-black/50 backdrop:backdrop-blur-[3px]"
                    aria-labelledby="organization-action-title"
                    aria-describedby="organization-action-description"
                    onCancel={(event) => { if (submitting) event.preventDefault(); }}
                    onClose={() => setActionTarget(null)}
                >
                    <span className="admin-modal-icon" aria-hidden="true">!</span>
                    <h2 id="organization-action-title">{t(action.title)}</h2>
                    <p id="organization-action-description">{t(action.description, { name: actionTarget.organization.name })}</p>
                    {actionError && <p className="settings-form-error" role="alert">{t(actionError)}</p>}
                    <div className="admin-modal-actions">
                        <button className="admin-modal-cancel" type="button" disabled={submitting} onClick={() => actionDialog.current.close()}>{t("cancel")}</button>
                        <button className={actionTarget.type === "restore" ? "admin-modal-confirm" : "settings-delete-confirm"} type="button" disabled={submitting} onClick={submitAction}>
                            {submitting && <span className="admin-spinner" aria-hidden="true" />}
                            {t(action.label)}
                        </button>
                    </div>
                </dialog>
            )}
        </div>
    );
}
