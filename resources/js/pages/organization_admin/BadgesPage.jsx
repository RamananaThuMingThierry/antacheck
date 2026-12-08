import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyBadge = () => ({ type: "NFC", card_number: "", nfc_uid: "", expires_at: "", notes: "" });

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

function employeeName(employee) {
    return `${employee?.first_name ?? ""} ${employee?.last_name ?? ""}`.trim();
}

function localizedBadgeError(error, t, fallbackKey) {
    const message = String(error?.message ?? "").toLocaleLowerCase();

    if (message.includes("card number") && (message.includes("already been taken") || message.includes("already in use"))) {
        return t("badgeCardNumberTaken");
    }

    if ((message.includes("nfc uid") || message.includes("nfc identifier")) && (message.includes("already been taken") || message.includes("already in use"))) {
        return t("badgeNfcUidTaken");
    }

    return error?.message === "Request failed" ? t(fallbackKey) : error?.message || t(fallbackKey);
}

export function BadgesPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [employees, setEmployees] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [editor, setEditor] = useState(null);
    const [form, setForm] = useState(emptyBadge);
    const [assignmentEditor, setAssignmentEditor] = useState(null);
    const [employeeId, setEmployeeId] = useState("");
    const [revokeTarget, setRevokeTarget] = useState(null);
    const [revocationReason, setRevocationReason] = useState("");
    const [archiveTarget, setArchiveTarget] = useState(null);
    const [qrToken, setQrToken] = useState("");
    const [tokenCopied, setTokenCopied] = useState(false);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/badges");
            setItems(result.data ?? []);
            setEmployees(result.employees ?? []);
        } catch {
            setPageError(t("badgesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle ? items.filter((badge) => [badge.card_number, badge.nfc_uid, badge.type, badge.status, employeeName(badge.active_assignment?.employee)].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : items;
    }, [items, search]);

    function openEditor(badge = null) {
        setActionError("");
        setNotice("");
        setEditor({ badge });
        setForm(badge ? {
            type: badge.type,
            card_number: badge.card_number ?? "",
            nfc_uid: badge.nfc_uid ?? "",
            expires_at: badge.expires_at ? String(badge.expires_at).slice(0, 10) : "",
            notes: badge.notes ?? "",
        } : emptyBadge());
    }

    async function saveBadge(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            const badge = editor.badge;
            const result = await request(`/admin/badges${badge ? `/${badge.id}` : ""}`, {
                method: badge ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ ...form, expires_at: form.expires_at ? `${form.expires_at}T23:59:59` : null, card_number: form.card_number || null, nfc_uid: form.nfc_uid || null, notes: form.notes || null }),
            });
            setEditor(null);
            if (result.data?.qr_token) {
                setQrToken(result.data.qr_token);
                setTokenCopied(false);
            }
            setNotice(t(badge ? "badgeUpdated" : "badgeCreated"));
            await loadData();
        } catch (error) {
            setActionError(localizedBadgeError(error, t, "badgeSaveError"));
        } finally {
            setSaving(false);
        }
    }

    async function assignBadge(event) {
        event.preventDefault();
        if (!assignmentEditor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/badges/${assignmentEditor.id}/assign`, {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ employee_id: employeeId }),
            });
            setAssignmentEditor(null);
            setEmployeeId("");
            setNotice(t("badgeAssigned"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("badgeAssignError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function revokeBadge(event) {
        event.preventDefault();
        if (!revokeTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/badge-assignments/${revokeTarget.active_assignment.id}/revoke`, {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ revocation_reason: revocationReason || null }),
            });
            setRevokeTarget(null);
            setRevocationReason("");
            setNotice(t("badgeRevoked"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("badgeRevokeError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function archiveBadge() {
        if (!archiveTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/badges/${archiveTarget.id}`, {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
            });
            setArchiveTarget(null);
            setNotice(t("badgeArchived"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("badgeArchiveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function copyQrToken() {
        try {
            await navigator.clipboard.writeText(qrToken);
            setTokenCopied(true);
        } catch {
            setTokenCopied(false);
        }
    }

    const modalOpen = Boolean(editor || assignmentEditor || revokeTarget || archiveTarget || qrToken);
    useEffect(() => {
        if (!modalOpen) return undefined;
        const closeOnEscape = (event) => {
            if (event.key === "Escape" && !saving) {
                setEditor(null);
                setAssignmentEditor(null);
                setRevokeTarget(null);
                setArchiveTarget(null);
                setQrToken("");
            }
        };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    return (
        <div className="settings-page badges-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("timeAndAttendance")}</p><h1>{t("badges")}</h1><p>{t("badgesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("badgesLoading")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("badges")}</h2><p>{items.length} {t("badgesCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()}>{t("badgeCreate")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar"><label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("badgesSearch")}</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t("badgesSearch")} /></label><button className="audit-filter-reset audit-table-reset" type="button" onClick={() => setSearch("")}>{t("resetFilters")}</button></div>
                    {filtered.length === 0 ? <div className="settings-empty">{items.length ? t("badgesNoMatches") : t("badgesEmpty")}</div> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("badgeIdentifiers")}</th><th>{t("badgeType")}</th><th>{t("status")}</th><th>{t("badgeEmployee")}</th><th>{t("badgeExpiresAt")}</th><th>{t("actions")}</th></tr></thead><tbody>{filtered.map((badge) => <tr key={badge.id}><td><strong>{badge.card_number || "—"}</strong><small>{badge.nfc_uid || (badge.type === "QR_CODE" ? t("badgeQrTokenStored") : "—")}</small></td><td>{t(`badgeType_${badge.type}`)}</td><td><span className={`settings-status ${badge.status === "AVAILABLE" ? "status-active" : badge.status === "ASSIGNED" ? "status-active" : "status-inactive"}`}>{t(`badgeStatus_${badge.status}`)}</span></td><td>{badge.active_assignment?.employee ? <><strong>{employeeName(badge.active_assignment.employee)}</strong><small>{badge.active_assignment.employee.cardnumber}</small></> : "—"}</td><td>{badge.expires_at ? String(badge.expires_at).slice(0, 10) : "—"}</td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(badge)}>{t("edit")}</button>{badge.status === "AVAILABLE" && <button type="button" disabled={!employees.length} onClick={() => { setActionError(""); setAssignmentEditor(badge); setEmployeeId(employees[0] ? String(employees[0].id) : ""); }}>{t("badgeAssign")}</button>}{badge.active_assignment && <button type="button" onClick={() => { setActionError(""); setRevokeTarget(badge); }}>{t("badgeRevoke")}</button>}{!badge.active_assignment && badge.status !== "ASSIGNED" && <button type="button" onClick={() => { setActionError(""); setArchiveTarget(badge); }}>{t("delete")}</button>}</div></td></tr>)}</tbody></table></div>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal badge-editor-modal" role="dialog" aria-modal="true" aria-labelledby="badge-editor-title">
                <div className="settings-modal-heading"><h2 id="badge-editor-title">{t(editor.badge ? "badgeEdit" : "badgeCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form badge-editor-form" onSubmit={saveBadge}>
                    <label>{t("badgeType")}<select required disabled={Boolean(editor.badge?.active_assignment)} value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value })}><option value="NFC">{t("badgeType_NFC")}</option><option value="QR_CODE">{t("badgeType_QR_CODE")}</option><option value="HYBRID">{t("badgeType_HYBRID")}</option></select></label>
                    <label>{t("badgeCardNumber")}<input maxLength="255" required={form.type === "HYBRID"} disabled={Boolean(editor.badge?.active_assignment)} value={form.card_number} onChange={(event) => setForm({ ...form, card_number: event.target.value })} /></label>
                    {form.type !== "QR_CODE" && <label>{t("badgeNfcUid")}<input maxLength="255" required disabled={Boolean(editor.badge?.active_assignment)} value={form.nfc_uid} onChange={(event) => setForm({ ...form, nfc_uid: event.target.value })} /></label>}
                    <label>{t("badgeExpiresAt")}<input type="date" value={form.expires_at} onChange={(event) => setForm({ ...form, expires_at: event.target.value })} /></label>
                    <label className="badge-editor-wide">{t("notes")}<textarea rows="3" maxLength="5000" value={form.notes} onChange={(event) => setForm({ ...form, notes: event.target.value })} /></label>
                    {form.type !== "NFC" && <p className="badge-editor-wide badge-qr-notice">{t("badgeQrTokenNotice")}</p>}
                    {actionError && <p className="settings-form-error badge-editor-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions badge-editor-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {assignmentEditor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setAssignmentEditor(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="badge-assign-title"><div className="settings-modal-heading"><h2 id="badge-assign-title">{t("badgeAssign")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setAssignmentEditor(null)}>×</button></div><form className="settings-editor-form" onSubmit={assignBadge}><label>{t("badgeEmployee")}<select required value={employeeId} onChange={(event) => setEmployeeId(event.target.value)}><option value="">{t("selectEmployee")}</option>{employees.map((employee) => <option key={employee.id} value={employee.id}>{employeeName(employee)} · {employee.cardnumber}</option>)}</select></label>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setAssignmentEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t("badgeAssign")}</button></div></form></section></div>}
            {revokeTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setRevokeTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="badge-revoke-title"><div className="settings-modal-heading"><h2 id="badge-revoke-title">{t("badgeRevoke")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setRevokeTarget(null)}>×</button></div><form className="settings-editor-form" onSubmit={revokeBadge}><label>{t("badgeRevocationReason")}<textarea rows="3" maxLength="2000" value={revocationReason} onChange={(event) => setRevocationReason(event.target.value)} /></label>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setRevokeTarget(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t("badgeRevoke")}</button></div></form></section></div>}
            {archiveTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setArchiveTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="badge-archive-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="badge-archive-title">{t("confirmDelete")}</h2><p>{t("badgeArchiveConfirm")}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setArchiveTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={archiveBadge}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t("delete")}</button></div></section></div>}
            {qrToken && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) setQrToken(""); }}><section className="admin-confirm-modal badge-token-modal" role="dialog" aria-modal="true" aria-labelledby="badge-token-title"><span className="admin-modal-icon" aria-hidden="true">✓</span><h2 id="badge-token-title">{t("badgeQrTokenTitle")}</h2><p>{t("badgeQrTokenNotice")}</p><code className="badge-token-value">{qrToken}</code><div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" onClick={() => setQrToken("")}>{t("close")}</button><button className="admin-modal-confirm" type="button" onClick={copyQrToken}>{tokenCopied ? t("copied") : t("copy")}</button></div></section></div>}
        </div>
    );
}
