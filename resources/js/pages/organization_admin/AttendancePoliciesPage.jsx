import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyPolicy = () => ({
    name: "",
    code: "",
    description: "",
    late_tolerance_minutes: 0,
    early_departure_tolerance_minutes: 0,
    overtime_threshold_minutes: 0,
    allow_early_clock_in: true,
    allow_late_clock_out: true,
    allow_manual_clocking: false,
    allow_multiple_sessions: false,
    break_required: false,
    deduct_break_duration: true,
    overtime_enabled: false,
    overtime_requires_approval: true,
    is_default: false,
    is_active: true,
});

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

export function AttendancePoliciesPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(emptyPolicy);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/attendance-policies");
            setItems(result.data ?? []);
        } catch {
            setPageError(t("attendancePoliciesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle
            ? items.filter((policy) => [policy.name, policy.code, policy.description].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle)))
            : items;
    }, [items, search]);

    function openEditor(policy = null) {
        setActionError("");
        setEditor({ policy });
        setForm(policy ? {
            name: policy.name ?? "",
            code: policy.code ?? "",
            description: policy.description ?? "",
            late_tolerance_minutes: policy.late_tolerance_minutes ?? 0,
            early_departure_tolerance_minutes: policy.early_departure_tolerance_minutes ?? 0,
            overtime_threshold_minutes: policy.overtime_threshold_minutes ?? 0,
            allow_early_clock_in: Boolean(policy.allow_early_clock_in),
            allow_late_clock_out: Boolean(policy.allow_late_clock_out),
            allow_manual_clocking: Boolean(policy.allow_manual_clocking),
            allow_multiple_sessions: Boolean(policy.allow_multiple_sessions),
            break_required: Boolean(policy.break_required),
            deduct_break_duration: Boolean(policy.deduct_break_duration),
            overtime_enabled: Boolean(policy.overtime_enabled),
            overtime_requires_approval: Boolean(policy.overtime_requires_approval),
            is_default: Boolean(policy.is_default),
            is_active: Boolean(policy.is_active),
        } : emptyPolicy());
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            await request(`/admin/attendance-policies${editor.policy ? `/${editor.policy.id}` : ""}`, {
                method: editor.policy ? "PUT" : "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify(form),
            });
            setEditor(null);
            setNotice(t(editor.policy ? "attendancePolicyUpdated" : "attendancePolicyCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("attendancePoliciesSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            await request(`/admin/attendance-policies/${deleteTarget.id}`, {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
            });
            setDeleteTarget(null);
            setNotice(t("attendancePolicyDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("attendancePolicyDeleteError") : error.message);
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

    const policyFlags = [
        ["allow_early_clock_in", "attendanceAllowEarlyClockIn"],
        ["allow_late_clock_out", "attendanceAllowLateClockOut"],
        ["allow_manual_clocking", "attendanceAllowManualClocking"],
        ["allow_multiple_sessions", "attendanceAllowMultipleSessions"],
        ["break_required", "attendanceBreakRequired"],
        ["deduct_break_duration", "attendanceDeductBreakDuration"],
        ["overtime_enabled", "attendanceOvertimeEnabled"],
        ["overtime_requires_approval", "attendanceOvertimeRequiresApproval"],
    ];

    return (
        <div className="settings-page attendance-policies-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("organizationAttendance")}</p><h1>{t("attendancePoliciesTitle")}</h1><p>{t("attendancePoliciesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("attendancePoliciesLoading")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("attendancePoliciesTitle")}</h2><p>{items.length} {t("attendancePoliciesCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()}>{t("attendancePolicyCreate")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("attendancePoliciesSearch")}</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t("attendancePoliciesSearch")} /></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => setSearch("")}>{t("resetFilters")}</button>
                    </div>
                    {filtered.length === 0 ? <div className="settings-empty">{items.length ? t("attendancePoliciesNoMatches") : t("attendancePoliciesEmpty")}</div> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("attendancePolicyCode")}</th><th>{t("attendancePolicyName")}</th><th>{t("attendanceLateTolerance")}</th><th>{t("attendanceOvertimeThreshold")}</th><th>{t("attendancePolicyDefaultLabel")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead><tbody>{filtered.map((policy) => <tr key={policy.id}><td><code>{policy.code}</code></td><td><strong>{policy.name}</strong><small>{policy.description || "—"}</small></td><td>{policy.late_tolerance_minutes} {t("minutesShort")}</td><td>{policy.overtime_threshold_minutes} {t("minutesShort")}</td><td>{policy.is_default ? t("yes") : t("no")}</td><td><span className={`settings-status ${policy.is_active ? "status-active" : "status-inactive"}`}>{t(policy.is_active ? "attendancePolicyActive" : "attendancePolicyInactive")}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(policy)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(policy); }}>{t("delete")}</button></div></td></tr>)}</tbody></table></div>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal attendance-policy-editor-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-policy-editor-title">
                <div className="settings-modal-heading"><h2 id="attendance-policy-editor-title">{t(editor.policy ? "attendancePolicyEdit" : "attendancePolicyCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form attendance-policy-form" onSubmit={save}>
                    <label>{t("attendancePolicyName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} autoFocus /></label>
                    <label>{t("attendancePolicyCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} /></label>
                    <label>{t("attendanceLateTolerance")}<input type="number" required min="0" max="65535" value={form.late_tolerance_minutes} onChange={(event) => setForm({ ...form, late_tolerance_minutes: Number(event.target.value) })} /></label>
                    <label>{t("attendanceEarlyDepartureTolerance")}<input type="number" required min="0" max="65535" value={form.early_departure_tolerance_minutes} onChange={(event) => setForm({ ...form, early_departure_tolerance_minutes: Number(event.target.value) })} /></label>
                    <label>{t("attendanceOvertimeThreshold")}<input type="number" required min="0" max="65535" value={form.overtime_threshold_minutes} onChange={(event) => setForm({ ...form, overtime_threshold_minutes: Number(event.target.value) })} /></label>
                    <label className="attendance-policy-description">{t("description")}<textarea rows="2" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    <fieldset className="attendance-policy-options"><legend>{t("attendancePolicyRules")}</legend>{policyFlags.map(([key, label]) => <label className="settings-checkbox" key={key}><input type="checkbox" checked={form[key]} onChange={(event) => setForm({ ...form, [key]: event.target.checked })} />{t(label)}</label>)}</fieldset>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_default} disabled={!form.is_active} onChange={(event) => setForm({ ...form, is_default: event.target.checked })} />{t("attendancePolicySetDefault")}</label>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked, is_default: event.target.checked ? form.is_default : false })} />{t("attendancePolicyActive")}</label>
                    {actionError && <p className="settings-form-error attendance-policy-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions attendance-policy-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-policy-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="attendance-policy-delete-title">{t("confirmDelete")}</h2><p>{t("attendancePolicyDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
