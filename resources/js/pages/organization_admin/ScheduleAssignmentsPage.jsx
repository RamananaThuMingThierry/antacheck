import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const today = () => new Date().toISOString().slice(0, 10);
const emptyAssignment = () => ({ employee_id: "", work_schedule_id: "", effective_from: today(), effective_until: "", rotation_start_date: "", reason: "" });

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

function assignmentStatus(assignment) {
    const currentDate = today();
    if (assignment.effective_from > currentDate) return "assignmentUpcoming";
    if (assignment.effective_until && assignment.effective_until < currentDate) return "assignmentEnded";
    return "assignmentActive";
}

export function ScheduleAssignmentsPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [employees, setEmployees] = useState([]);
    const [schedules, setSchedules] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [editor, setEditor] = useState(null);
    const [form, setForm] = useState(emptyAssignment);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/schedule-assignments");
            setItems(result.data ?? []);
            setEmployees(result.employees ?? []);
            setSchedules(result.schedules ?? []);
        } catch {
            setPageError(t("assignmentsLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        if (!needle) return items;
        return items.filter((assignment) => [
            employeeName(assignment.employee), assignment.employee?.cardnumber,
            assignment.work_schedule?.name, assignment.work_schedule?.code,
            assignment.reason, assignment.effective_from, assignment.effective_until,
        ].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle)));
    }, [items, search]);

    function openEditor(assignment = null) {
        setActionError("");
        setNotice("");
        setEditor({ assignment });
        setForm(assignment ? {
            employee_id: String(assignment.employee_id),
            work_schedule_id: String(assignment.work_schedule_id),
            effective_from: assignment.effective_from ?? "",
            effective_until: assignment.effective_until ?? "",
            rotation_start_date: assignment.rotation_start_date ?? "",
            reason: assignment.reason ?? "",
        } : {
            ...emptyAssignment(),
            employee_id: employees[0] ? String(employees[0].id) : "",
            work_schedule_id: schedules[0] ? String(schedules[0].id) : "",
        });
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            await request(`/admin/schedule-assignments${editor.assignment ? `/${editor.assignment.id}` : ""}`, {
                method: editor.assignment ? "PUT" : "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({
                    ...form,
                    effective_until: form.effective_until || null,
                    rotation_start_date: form.rotation_start_date || null,
                    reason: form.reason || null,
                }),
            });
            setEditor(null);
            setNotice(t(editor.assignment ? "assignmentUpdated" : "assignmentCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("assignmentsSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    useEffect(() => {
        if (!editor) return undefined;
        const closeOnEscape = (event) => {
            if (event.key === "Escape" && !saving) setEditor(null);
        };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [editor, saving]);

    return (
        <div className="settings-page schedule-assignments-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("timeAndAttendance")}</p><h1>{t("assignments")}</h1><p>{t("assignmentsIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("assignmentsLoading")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("assignments")}</h2><p>{items.length} {t("assignmentsCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()} disabled={!employees.length || !schedules.length}>{t("assignmentCreate")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("assignmentsSearch")}</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t("assignmentsSearch")} /></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => setSearch("")}>{t("resetFilters")}</button>
                    </div>
                    {filtered.length === 0 ? <div className="settings-empty">{items.length ? t("assignmentsNoMatches") : t("assignmentsEmpty")}</div> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("assignmentEmployee")}</th><th>{t("workScheduleName")}</th><th>{t("assignmentEffectiveFrom")}</th><th>{t("assignmentEffectiveUntil")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead><tbody>{filtered.map((assignment) => <tr key={assignment.id}><td><strong>{employeeName(assignment.employee) || "—"}</strong><small>{assignment.employee?.cardnumber}</small></td><td><strong>{assignment.work_schedule?.name ?? "—"}</strong><small>{assignment.work_schedule?.code}</small></td><td>{assignment.effective_from}</td><td>{assignment.effective_until ?? "—"}</td><td><span className={`settings-status ${assignmentStatus(assignment) === "assignmentActive" ? "status-active" : "status-inactive"}`}>{t(assignmentStatus(assignment))}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(assignment)}>{t("edit")}</button></div></td></tr>)}</tbody></table></div>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal assignment-editor-modal" role="dialog" aria-modal="true" aria-labelledby="assignment-editor-title">
                <div className="settings-modal-heading"><h2 id="assignment-editor-title">{t(editor.assignment ? "assignmentEdit" : "assignmentCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form assignment-form" onSubmit={save}>
                    <label>{t("assignmentEmployee")}<select required value={form.employee_id} onChange={(event) => setForm({ ...form, employee_id: event.target.value })}><option value="">{t("selectEmployee")}</option>{employees.map((employee) => <option key={employee.id} value={employee.id}>{employeeName(employee)} · {employee.cardnumber}</option>)}</select></label>
                    <label>{t("workScheduleName")}<select required value={form.work_schedule_id} onChange={(event) => setForm({ ...form, work_schedule_id: event.target.value })}><option value="">{t("selectWorkSchedule")}</option>{schedules.map((schedule) => <option key={schedule.id} value={schedule.id}>{schedule.name} ({schedule.code})</option>)}</select></label>
                    <label>{t("assignmentEffectiveFrom")}<input type="date" required value={form.effective_from} onChange={(event) => setForm({ ...form, effective_from: event.target.value })} /></label>
                    <label>{t("assignmentEffectiveUntil")}<input type="date" min={form.effective_from} value={form.effective_until} onChange={(event) => setForm({ ...form, effective_until: event.target.value })} /></label>
                    {schedules.find((schedule) => String(schedule.id) === String(form.work_schedule_id))?.type === "ROTATING" && <label>{t("assignmentRotationStart")}<input type="date" value={form.rotation_start_date} onChange={(event) => setForm({ ...form, rotation_start_date: event.target.value })} /></label>}
                    <label className="assignment-reason">{t("assignmentReason")}<textarea rows="3" maxLength="2000" value={form.reason} onChange={(event) => setForm({ ...form, reason: event.target.value })} /></label>
                    {actionError && <p className="settings-form-error assignment-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions assignment-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
        </div>
    );
}
