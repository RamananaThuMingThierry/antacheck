import { useEffect, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

function dateKey(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
}

function formatTime(value, language) {
    if (!value) return "—";
    return new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { hour: "2-digit", minute: "2-digit" }).format(new Date(value));
}

function formatMinutes(value, t) {
    if (value === null || value === undefined) return t("attendanceSessionsUnavailable");
    const minutes = Number(value);
    const hours = Math.floor(minutes / 60);
    const remainder = minutes % 60;
    return [hours ? `${hours} ${t("attendanceSessionsHoursShort")}` : "", remainder ? `${remainder} ${t("attendanceSessionsMinutesShort")}` : ""].filter(Boolean).join(" ") || `0 ${t("attendanceSessionsMinutesShort")}`;
}

async function request(url) {
    const response = await fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(body.message ?? "Request failed");
    return body;
}

export function AttendanceSessionsPage() {
    const { language, t } = useLanguage();
    const today = new Date();
    const [filters, setFilters] = useState({ date_from: dateKey(new Date(today.getFullYear(), today.getMonth(), 1)), date_to: dateKey(today), employee_id: "", status: "" });
    const [draft, setDraft] = useState(filters);
    const [sessions, setSessions] = useState([]);
    const [employees, setEmployees] = useState([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [selected, setSelected] = useState(null);

    async function loadData(currentFilters = filters, currentPage = page) {
        setLoading(true);
        setError("");
        try {
            const query = new URLSearchParams({ ...currentFilters, page: String(currentPage) });
            const result = await request(`/admin/attendance-sessions?${query}`);
            setSessions(result.data ?? []);
            setEmployees(result.employees ?? []);
            setMeta(result.meta ?? { current_page: 1, last_page: 1, total: 0 });
        } catch {
            setError(t("attendanceSessionsLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(filters, page); }, [filters, page]);

    function applyFilters(event) {
        event.preventDefault();
        setFilters(draft);
        setPage(1);
    }

    function clearFilters() {
        const reset = { date_from: "", date_to: "", employee_id: "", status: "" };
        setDraft(reset);
        setFilters(reset);
        setPage(1);
    }

    return (
        <div className="settings-page attendance-sessions-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("timeAndAttendance")}</p><h1>{t("attendanceSessions")}</h1><p>{t("attendanceSessionsIntro")}</p></div></div>
            <section className="settings-card">
                <div className="settings-card-heading"><div><h2>{t("attendanceSessions")}</h2><p>{meta.total} {t("attendanceSessionsCount")}</p></div></div>
                <form className="attendance-session-filters" onSubmit={applyFilters}>
                    <label>{t("attendanceSessionsDateFrom")}<input type="date" value={draft.date_from} onChange={(event) => setDraft({ ...draft, date_from: event.target.value })} /></label>
                    <label>{t("attendanceSessionsDateTo")}<input type="date" min={draft.date_from || undefined} value={draft.date_to} onChange={(event) => setDraft({ ...draft, date_to: event.target.value })} /></label>
                    <label>{t("attendanceSessionsEmployee")}<select value={draft.employee_id} onChange={(event) => setDraft({ ...draft, employee_id: event.target.value })}><option value="">{t("attendanceSessionsAllEmployees")}</option>{employees.map((employee) => <option key={employee.id} value={employee.id}>{employee.name} · {employee.cardnumber}</option>)}</select></label>
                    <label>{t("attendanceSessionStatus")}<select value={draft.status} onChange={(event) => setDraft({ ...draft, status: event.target.value })}><option value="">{t("attendanceSessionsAllStatuses")}</option>{["OPEN", "ON_BREAK", "CLOSED", "INCOMPLETE", "CANCELLED"].map((status) => <option key={status} value={status}>{t(`attendanceSessionStatus_${status}`)}</option>)}</select></label>
                    <div className="attendance-session-filter-actions"><button className="settings-primary-button" type="submit">{t("attendanceSessionsApplyFilters")}</button><button className="audit-filter-reset" type="button" onClick={clearFilters}>{t("resetFilters")}</button></div>
                </form>
                {error ? <div className="settings-state settings-error" role="alert"><p>{error}</p><button type="button" onClick={() => loadData()}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("attendanceSessionsLoading")}</div> : sessions.length === 0 ? <div className="settings-empty">{t("attendanceSessionsEmpty")}</div> : <>
                    <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("attendanceSessionsWorkDate")}</th><th>{t("attendanceSessionsEmployee")}</th><th>{t("attendanceSessionClockIn")}</th><th>{t("attendanceSessionClockOut")}</th><th>{t("attendanceSessionWorked")}</th><th>{t("attendanceSessionStatus")}</th><th>{t("actions")}</th></tr></thead><tbody>{sessions.map((session) => <tr key={session.id}><td>{new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { dateStyle: "medium" }).format(new Date(`${session.work_date}T00:00:00`))}</td><td><strong>{session.employee ? `${session.employee.first_name} ${session.employee.last_name}` : t("attendanceSessionsEmployeeUnavailable")}</strong><small>{session.employee?.cardnumber ?? "—"}{session.site?.name ? ` · ${session.site.name}` : ""}</small></td><td>{formatTime(session.clock_in_at, language)}</td><td>{formatTime(session.clock_out_at, language)}</td><td>{formatMinutes(session.worked_minutes, t)}</td><td><span className={`settings-status ${session.status === "CLOSED" ? "status-active" : "status-inactive"}`}>{t(`attendanceSessionStatus_${session.status}`)}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => setSelected(session)}>{t("details")}</button></div></td></tr>)}</tbody></table></div>
                    <div className="attendance-session-pagination"><span>{t("attendanceSessionsPage", { current: meta.current_page, total: meta.last_page })}</span><div><button className="audit-filter-reset" type="button" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>{t("attendanceSessionsPrevious")}</button><button className="audit-filter-reset" type="button" disabled={page >= meta.last_page} onClick={() => setPage((value) => value + 1)}>{t("attendanceSessionsNext")}</button></div></div>
                </>}
            </section>
            {selected && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) setSelected(null); }}><section className="admin-confirm-modal attendance-session-detail-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-session-detail-title">
                <div className="settings-modal-heading"><h2 id="attendance-session-detail-title">{t("attendanceSessionDetails")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} onClick={() => setSelected(null)}>×</button></div>
                <div className="attendance-session-detail-grid"><div><small>{t("attendanceSessionsEmployee")}</small><strong>{selected.employee ? `${selected.employee.first_name} ${selected.employee.last_name}` : t("attendanceSessionsEmployeeUnavailable")}</strong></div><div><small>{t("attendanceSessionsWorkDate")}</small><strong>{selected.work_date}</strong></div><div><small>{t("attendanceSessionClockIn")}</small><strong>{formatTime(selected.clock_in_at, language)}</strong></div><div><small>{t("attendanceSessionClockOut")}</small><strong>{formatTime(selected.clock_out_at, language)}</strong></div><div><small>{t("attendanceSessionExpected")}</small><strong>{formatMinutes(selected.expected_work_minutes, t)}</strong></div><div><small>{t("attendanceSessionPresence")}</small><strong>{formatMinutes(selected.presence_minutes, t)}</strong></div><div><small>{t("attendanceSessionBreak")}</small><strong>{formatMinutes(selected.break_minutes, t)}</strong></div><div><small>{t("attendanceSessionWorked")}</small><strong>{formatMinutes(selected.worked_minutes, t)}</strong></div><div><small>{t("attendanceSessionLate")}</small><strong>{formatMinutes(selected.late_minutes, t)}</strong></div><div><small>{t("attendanceSessionEarlyDeparture")}</small><strong>{formatMinutes(selected.early_departure_minutes, t)}</strong></div><div><small>{t("attendanceSessionOvertime")}</small><strong>{formatMinutes(selected.overtime_minutes, t)}</strong></div><div><small>{t("attendanceSessionStatus")}</small><strong>{t(`attendanceSessionStatus_${selected.status}`)}</strong></div></div>
                <h3 className="attendance-session-events-title">{t("attendanceSessionEvents")}</h3>
                {!selected.events?.length ? <p className="attendance-session-no-events">{t("attendanceSessionNoEvents")}</p> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("time")}</th><th>{t("attendanceEventType")}</th><th>{t("attendanceEventMethod")}</th><th>{t("attendanceEventSource")}</th><th>{t("attendanceEventStatus")}</th></tr></thead><tbody>{selected.events.map((event) => <tr key={event.id}><td>{formatTime(event.occurred_at, language)}</td><td>{t(`attendanceEventType_${event.event_type}`)}</td><td>{t(`attendanceEventMethod_${event.method}`)}</td><td>{t(`attendanceEventSource_${event.source}`)}</td><td>{t(`attendanceEventStatus_${event.status}`)}{event.rejection_reason && <small>{event.rejection_reason}</small>}</td></tr>)}</tbody></table></div>}
                <div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" onClick={() => setSelected(null)}>{t("close")}</button></div>
            </section></div>}
        </div>
    );
}
