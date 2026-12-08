import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const types = ["FIXED", "FLEXIBLE", "ROTATING"];
const createDefaultDays = () => Array.from({ length: 7 }, (_, index) => ({
    day_of_week: index + 1,
    week_number: 1,
    is_working_day: index < 5,
    start_time: "",
    end_time: "",
    ends_next_day: false,
    expected_work_minutes: 0,
    flexible_start_from: "",
    flexible_start_until: "",
    breaks: [],
}));
const emptySchedule = () => ({
    attendance_policy_id: "",
    name: "",
    code: "",
    description: "",
    type: "FIXED",
    timezone: "Indian/Antananarivo",
    weekly_work_minutes: "",
    is_default: false,
    is_active: true,
    days: createDefaultDays(),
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

export function WorkSchedulesPage() {
    const { language, t } = useLanguage();
    const [items, setItems] = useState([]);
    const [policies, setPolicies] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [form, setForm] = useState(emptySchedule);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/work-schedules");
            setItems(result.data ?? []);
            setPolicies(result.policies ?? []);
        } catch {
            setPageError(t("workSchedulesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle
            ? items.filter((schedule) => [schedule.name, schedule.code, schedule.description, schedule.type, schedule.attendance_policy?.name].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle)))
            : items;
    }, [items, search]);

    function openEditor(schedule = null) {
        setActionError("");
        setEditor({ schedule });
        setForm(schedule ? {
            attendance_policy_id: schedule.attendance_policy_id ? String(schedule.attendance_policy_id) : "",
            name: schedule.name ?? "",
            code: schedule.code ?? "",
            description: schedule.description ?? "",
            type: schedule.type ?? "FIXED",
            timezone: schedule.timezone ?? "Indian/Antananarivo",
            weekly_work_minutes: schedule.weekly_work_minutes ?? "",
            is_default: Boolean(schedule.is_default),
            is_active: Boolean(schedule.is_active),
            days: schedule.days?.length ? schedule.days.map((day) => ({
                ...day,
                breaks: (day.breaks ?? []).map((item) => ({
                    ...item,
                    start_time: item.start_time ?? "",
                    end_time: item.end_time ?? "",
                })),
            })) : createDefaultDays(),
        } : emptySchedule());
    }

    function updateDay(dayIndex, updates) {
        setForm((current) => ({
            ...current,
            days: current.days.map((day, index) => index === dayIndex ? { ...day, ...updates } : day),
        }));
    }

    function updateBreak(dayIndex, breakIndex, updates) {
        setForm((current) => ({
            ...current,
            days: current.days.map((day, index) => index !== dayIndex ? day : {
                ...day,
                breaks: day.breaks.map((item, index) => index === breakIndex ? { ...item, ...updates } : item),
            }),
        }));
    }

    function addBreak(dayIndex) {
        setForm((current) => ({
            ...current,
            days: current.days.map((day, index) => index !== dayIndex ? day : {
                ...day,
                breaks: [...day.breaks, {
                    name: language === "fr" ? "Pause" : "Break",
                    type: "FLEXIBLE",
                    start_time: "",
                    end_time: "",
                    ends_next_day: false,
                    duration_minutes: 60,
                    is_paid: false,
                    is_mandatory: true,
                    sort_order: day.breaks.length,
                }],
            }),
        }));
    }

    function removeBreak(dayIndex, breakIndex) {
        setForm((current) => ({
            ...current,
            days: current.days.map((day, index) => index !== dayIndex ? day : {
                ...day,
                breaks: day.breaks.filter((_, index) => index !== breakIndex),
            }),
        }));
    }

    function removeRotationWeek(weekNumber) {
        setForm((current) => ({
            ...current,
            days: current.days.filter((day) => day.week_number !== weekNumber),
        }));
    }

    function addRotationWeek() {
        setForm((current) => {
            const nextWeek = Math.max(...current.days.map((day) => day.week_number)) + 1;
            const template = current.days.filter((day) => day.week_number === 1);
            if (nextWeek > 52 || template.length !== 7 || current.days.length + 7 > 364) return current;

            return {
                ...current,
                days: [...current.days, ...template.map((day) => ({
                    ...day,
                    week_number: nextWeek,
                    breaks: day.breaks.map((item) => ({ ...item })),
                }))],
            };
        });
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            await request(`/admin/work-schedules${editor.schedule ? `/${editor.schedule.id}` : ""}`, {
                method: editor.schedule ? "PUT" : "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({
                    ...form,
                    attendance_policy_id: form.attendance_policy_id || null,
                    weekly_work_minutes: form.weekly_work_minutes === "" ? null : Number(form.weekly_work_minutes),
                }),
            });
            setEditor(null);
            setNotice(t(editor.schedule ? "workScheduleUpdated" : "workScheduleCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("workSchedulesSaveError") : error.message);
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
            await request(`/admin/work-schedules/${deleteTarget.id}`, {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
            });
            setDeleteTarget(null);
            setNotice(t("workScheduleDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("workScheduleDeleteError") : error.message);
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
        <div className="settings-page work-schedules-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("schedules")}</p><h1>{t("workSchedulesTitle")}</h1><p>{t("workSchedulesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("workSchedulesLoading")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("workSchedulesTitle")}</h2><p>{items.length} {t("workSchedulesCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()}>{t("workScheduleCreate")}</button></div>
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("workSchedulesSearch")}</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t("workSchedulesSearch")} /></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => setSearch("")}>{t("resetFilters")}</button>
                    </div>
                    {filtered.length === 0 ? <div className="settings-empty">{items.length ? t("workSchedulesNoMatches") : t("workSchedulesEmpty")}</div> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("workScheduleCode")}</th><th>{t("workScheduleName")}</th><th>{t("workScheduleType")}</th><th>{t("attendancePolicyName")}</th><th>{t("timezone")}</th><th>{t("workScheduleWeeklyMinutes")}</th><th>{t("workScheduleDefault")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead><tbody>{filtered.map((schedule) => <tr key={schedule.id}><td><code>{schedule.code}</code></td><td><strong>{schedule.name}</strong><small>{schedule.description || "—"}</small></td><td>{t(`workScheduleType_${schedule.type}`)}</td><td>{schedule.attendance_policy?.name ?? "—"}</td><td>{schedule.timezone}</td><td>{schedule.weekly_work_minutes == null ? "—" : `${schedule.weekly_work_minutes} ${t("minutesShort")}`}</td><td>{t(schedule.is_default ? "yes" : "no")}</td><td><span className={`settings-status ${schedule.is_active ? "status-active" : "status-inactive"}`}>{t(schedule.is_active ? "workScheduleActive" : "workScheduleInactive")}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => openEditor(schedule)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(schedule); }}>{t("delete")}</button></div></td></tr>)}</tbody></table></div>}
                </section>
            )}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal work-schedule-editor-modal" role="dialog" aria-modal="true" aria-labelledby="work-schedule-editor-title">
                <div className="settings-modal-heading"><h2 id="work-schedule-editor-title">{t(editor.schedule ? "workScheduleEdit" : "workScheduleCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form work-schedule-form" onSubmit={save}>
                    <label>{t("workScheduleName")}<input required maxLength="150" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} autoFocus /></label>
                    <label>{t("workScheduleCode")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} /></label>
                    <label>{t("workScheduleType")}<select required value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value, days: event.target.value === "ROTATING" ? form.days : form.days.filter((day) => day.week_number === 1) })}>{types.map((type) => <option key={type} value={type}>{t(`workScheduleType_${type}`)}</option>)}</select></label>
                    <label>{t("attendancePolicyName")}<select value={form.attendance_policy_id} onChange={(event) => setForm({ ...form, attendance_policy_id: event.target.value })}><option value="">{t("workScheduleNoPolicy")}</option>{policies.map((policy) => <option key={policy.id} value={policy.id}>{policy.name} ({policy.code})</option>)}</select></label>
                    <label>{t("timezone")}<input required maxLength="100" value={form.timezone} onChange={(event) => setForm({ ...form, timezone: event.target.value })} /></label>
                    <label>{t("workScheduleWeeklyMinutes")}<input type="number" min="0" max="10080" value={form.weekly_work_minutes} onChange={(event) => setForm({ ...form, weekly_work_minutes: event.target.value })} /></label>
                    <fieldset className="work-schedule-days work-schedule-wide"><legend>{t("workScheduleDays")}</legend>
                        {[...new Set(form.days.map((day) => day.week_number))].sort((a, b) => a - b).map((weekNumber) => <div className="work-schedule-week" key={weekNumber}>
                            <div className="work-schedule-week-heading"><h3>{t("workScheduleWeek", { number: weekNumber })}</h3>{weekNumber > 1 && <button type="button" className="settings-row-action-danger" onClick={() => removeRotationWeek(weekNumber)}>{t("delete")}</button>}</div>
                            {form.days.map((day, dayIndex) => day.week_number !== weekNumber ? null : <div className="work-schedule-day-editor" key={`${day.week_number}-${day.day_of_week}`}>
                                <label className="settings-checkbox work-schedule-day-toggle"><input type="checkbox" checked={day.is_working_day} onChange={(event) => updateDay(dayIndex, { is_working_day: event.target.checked })} />{t(`workScheduleDay${day.day_of_week}`)}</label>
                                {day.is_working_day && <div className="work-schedule-day-fields">
                                    <label>{t("workScheduleStartTime")}<input type="time" required={form.type !== "FLEXIBLE"} value={day.start_time ?? ""} onChange={(event) => updateDay(dayIndex, { start_time: event.target.value })} /></label>
                                    <label>{t("workScheduleEndTime")}<input type="time" required={form.type !== "FLEXIBLE"} value={day.end_time ?? ""} onChange={(event) => updateDay(dayIndex, { end_time: event.target.value })} /></label>
                                    <label className="settings-checkbox work-schedule-next-day"><input type="checkbox" checked={day.ends_next_day} onChange={(event) => updateDay(dayIndex, { ends_next_day: event.target.checked })} />{t("workScheduleEndsNextDay")}</label>
                                    <label>{t("workScheduleExpectedMinutes")}<input type="number" required min="1" max="65535" value={day.expected_work_minutes} onChange={(event) => updateDay(dayIndex, { expected_work_minutes: Number(event.target.value) })} /></label>
                                    {form.type === "FLEXIBLE" && <>
                                        <label>{t("workScheduleFlexibleStartFrom")}<input type="time" required value={day.flexible_start_from ?? ""} onChange={(event) => updateDay(dayIndex, { flexible_start_from: event.target.value })} /></label>
                                        <label>{t("workScheduleFlexibleStartUntil")}<input type="time" required value={day.flexible_start_until ?? ""} onChange={(event) => updateDay(dayIndex, { flexible_start_until: event.target.value })} /></label>
                                    </>}
                                    <div className="work-schedule-break-list">
                                        <div className="work-schedule-break-heading"><strong>{t("workScheduleBreaks")}</strong><button type="button" onClick={() => addBreak(dayIndex)}>{t("workScheduleAddBreak")}</button></div>
                                        {day.breaks.map((item, breakIndex) => <div className="work-schedule-break-editor" key={`${day.week_number}-${day.day_of_week}-break-${breakIndex}`}>
                                            <label>{t("workScheduleBreakName")}<input required maxLength="255" value={item.name} onChange={(event) => updateBreak(dayIndex, breakIndex, { name: event.target.value })} /></label>
                                            <label>{t("workScheduleBreakDuration")}<input type="number" min="1" max="65535" value={item.duration_minutes} onChange={(event) => updateBreak(dayIndex, breakIndex, { duration_minutes: Number(event.target.value) })} /></label>
                                            <label>{t("workScheduleBreakType")}<select value={item.type} onChange={(event) => updateBreak(dayIndex, breakIndex, { type: event.target.value })}><option value="FIXED">{t("workScheduleTypeFixedBreak")}</option><option value="FLEXIBLE">{t("workScheduleTypeFlexibleBreak")}</option></select></label>
                                            {item.type === "FIXED" && <><label>{t("workScheduleStartTime")}<input type="time" required value={item.start_time ?? ""} onChange={(event) => updateBreak(dayIndex, breakIndex, { start_time: event.target.value })} /></label><label>{t("workScheduleEndTime")}<input type="time" required value={item.end_time ?? ""} onChange={(event) => updateBreak(dayIndex, breakIndex, { end_time: event.target.value })} /></label></>}
                                            <label className="settings-checkbox"><input type="checkbox" checked={item.is_paid} onChange={(event) => updateBreak(dayIndex, breakIndex, { is_paid: event.target.checked })} />{t("workScheduleBreakPaid")}</label>
                                            <label className="settings-checkbox"><input type="checkbox" checked={item.is_mandatory} onChange={(event) => updateBreak(dayIndex, breakIndex, { is_mandatory: event.target.checked })} />{t("workScheduleBreakMandatory")}</label>
                                            <button type="button" className="settings-row-action-danger" onClick={() => removeBreak(dayIndex, breakIndex)}>{t("delete")}</button>
                                        </div>)}
                                    </div>
                                </div>}
                            </div>)}
                        </div>)}
                        {form.type === "ROTATING" && form.days.length + 7 <= 364 && <button type="button" className="settings-primary-button work-schedule-add-week" onClick={addRotationWeek}>{t("workScheduleAddRotationWeek")}</button>}
                    </fieldset>
                    <label className="work-schedule-description">{t("description")}<textarea rows="2" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_default} disabled={!form.is_active} onChange={(event) => setForm({ ...form, is_default: event.target.checked })} />{t("workScheduleSetDefault")}</label>
                    <label className="settings-checkbox"><input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked, is_default: event.target.checked ? form.is_default : false })} />{t("workScheduleActive")}</label>
                    {actionError && <p className="settings-form-error work-schedule-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions work-schedule-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="work-schedule-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="work-schedule-delete-title">{t("confirmDelete")}</h2><p>{t("workScheduleDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
