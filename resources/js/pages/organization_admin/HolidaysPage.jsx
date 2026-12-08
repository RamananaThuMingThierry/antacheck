import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyCalendar = () => ({ name: "", country_code: "MG", description: "", is_default: false, is_active: true });
const emptyHoliday = () => ({ name: "", holiday_date: "", type: "NATIONAL", is_paid: true, is_working_day: false, description: "" });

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

export function HolidaysPage() {
    const { t } = useLanguage();
    const [calendars, setCalendars] = useState([]);
    const [selectedCalendarId, setSelectedCalendarId] = useState("");
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [calendarEditor, setCalendarEditor] = useState(null);
    const [calendarForm, setCalendarForm] = useState(emptyCalendar);
    const [holidayEditor, setHolidayEditor] = useState(null);
    const [holidayForm, setHolidayForm] = useState(emptyHoliday);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/holidays");
            const rows = result.data ?? [];
            setCalendars(rows);
            setSelectedCalendarId((current) => rows.some((item) => String(item.id) === String(current))
                ? current
                : String(rows.find((item) => item.is_default)?.id ?? rows[0]?.id ?? ""));
        } catch {
            setPageError(t("holidaysLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const selectedCalendar = calendars.find((calendar) => String(calendar.id) === String(selectedCalendarId)) ?? null;
    const filteredHolidays = useMemo(() => {
        const rows = selectedCalendar?.holidays ?? [];
        const needle = search.trim().toLocaleLowerCase();
        return needle ? rows.filter((holiday) => [holiday.name, holiday.type, holiday.holiday_date, holiday.description].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : rows;
    }, [selectedCalendar, search]);

    function openCalendarEditor(calendar = null) {
        setActionError("");
        setNotice("");
        setCalendarEditor({ calendar });
        setCalendarForm(calendar ? {
            name: calendar.name ?? "",
            country_code: calendar.country_code ?? "MG",
            description: calendar.description ?? "",
            is_default: Boolean(calendar.is_default),
            is_active: Boolean(calendar.is_active),
        } : { ...emptyCalendar(), is_default: calendars.length === 0 });
    }

    function openHolidayEditor(holiday = null) {
        setActionError("");
        setNotice("");
        setHolidayEditor({ holiday });
        setHolidayForm(holiday ? {
            name: holiday.name ?? "",
            holiday_date: holiday.holiday_date ?? "",
            type: holiday.type ?? "NATIONAL",
            is_paid: Boolean(holiday.is_paid),
            is_working_day: Boolean(holiday.is_working_day),
            description: holiday.description ?? "",
        } : emptyHoliday());
    }

    async function saveCalendar(event) {
        event.preventDefault();
        if (!calendarEditor || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            const calendar = calendarEditor.calendar;
            const result = await request(`/admin/holidays/calendars${calendar ? `/${calendar.id}` : ""}`, {
                method: calendar ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ ...calendarForm, country_code: calendarForm.country_code.toUpperCase() }),
            });
            setCalendarEditor(null);
            if (!calendar) setSelectedCalendarId(String(result.data.id));
            setNotice(t(calendar ? "holidayCalendarUpdated" : "holidayCalendarCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("holidayCalendarSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function saveHoliday(event) {
        event.preventDefault();
        if (!holidayEditor || !selectedCalendar || saving) return;
        setSaving(true);
        setActionError("");
        setNotice("");
        try {
            const holiday = holidayEditor.holiday;
            await request(holiday ? `/admin/holidays/${holiday.id}` : `/admin/holidays/calendars/${selectedCalendar.id}/holidays`, {
                method: holiday ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({
                    ...holidayForm,
                    holiday_calendar_id: selectedCalendar.id,
                    description: holidayForm.description || null,
                }),
            });
            setHolidayEditor(null);
            setNotice(t(holiday ? "holidayUpdated" : "holidayCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("holidaySaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function removeHoliday() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/holidays/${deleteTarget.id}`, {
                method: "DELETE",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
            });
            setDeleteTarget(null);
            setNotice(t("holidayDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("holidayDeleteError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    const modalOpen = Boolean(calendarEditor || holidayEditor || deleteTarget);
    useEffect(() => {
        if (!modalOpen) return undefined;
        const closeOnEscape = (event) => {
            if (event.key === "Escape" && !saving) {
                setCalendarEditor(null);
                setHolidayEditor(null);
                setDeleteTarget(null);
            }
        };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving]);

    return (
        <div className="settings-page holidays-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("timeAndAttendance")}</p><h1>{t("holidays")}</h1><p>{t("holidaysIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("holidaysLoading")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("holidays")}</h2><p>{calendars.length} {t("holidayCalendarsCount")}</p></div><div className="holiday-heading-actions"><button className="audit-filter-reset" type="button" onClick={() => openCalendarEditor()}>{t("holidayCalendarCreate")}</button><button className="settings-primary-button" type="button" disabled={!selectedCalendar?.is_active} onClick={() => openHolidayEditor()}>{t("holidayCreate")}</button></div></div>
                    {calendars.length === 0 ? <div className="settings-empty">{t("holidayCalendarsEmpty")}</div> : <>
                        <div className="holiday-calendar-toolbar">
                            <label>{t("holidayCalendarLabel")}<select value={selectedCalendarId} onChange={(event) => { setSelectedCalendarId(event.target.value); setSearch(""); }}>
                                {calendars.map((calendar) => <option key={calendar.id} value={calendar.id}>{calendar.name} · {calendar.country_code}{calendar.is_default ? ` · ${t("holidayCalendarDefault")}` : ""}</option>)}
                            </select></label>
                            {selectedCalendar && <><div className="holiday-calendar-meta"><span className={`settings-status ${selectedCalendar.is_active ? "status-active" : "status-inactive"}`}>{t(selectedCalendar.is_active ? "holidayCalendarActive" : "holidayCalendarInactive")}</span><span>{selectedCalendar.country_code}</span><span>{selectedCalendar.holidays?.length ?? 0} {t("holidaysCount")}</span></div><button type="button" className="audit-filter-reset" onClick={() => openCalendarEditor(selectedCalendar)}>{t("edit")}</button></>}
                        </div>
                        {selectedCalendar?.description && <p className="holiday-calendar-description">{selectedCalendar.description}</p>}
                        {!selectedCalendar?.is_active && <p className="holiday-inactive-notice">{t("holidayCalendarInactiveNotice")}</p>}
                        <div className="audit-table-toolbar modules-toolbar">
                            <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("holidaysSearch")}</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t("holidaysSearch")} /></label>
                            <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => setSearch("")}>{t("resetFilters")}</button>
                        </div>
                        {filteredHolidays.length === 0 ? <div className="settings-empty">{(selectedCalendar.holidays ?? []).length ? t("holidaysNoMatches") : t("holidaysEmpty")}</div> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("holidayDate")}</th><th>{t("holidayName")}</th><th>{t("holidayType")}</th><th>{t("holidayPaid")}</th><th>{t("holidayWorkingDay")}</th><th>{t("actions")}</th></tr></thead><tbody>{filteredHolidays.map((holiday) => <tr key={holiday.id}><td>{holiday.holiday_date}</td><td><strong>{holiday.name}</strong><small>{holiday.description || "—"}</small></td><td>{t(`holidayType_${holiday.type}`)}</td><td>{t(holiday.is_paid ? "yes" : "no")}</td><td>{t(holiday.is_working_day ? "yes" : "no")}</td><td><div className="settings-row-actions"><button type="button" disabled={!selectedCalendar.is_active} onClick={() => openHolidayEditor(holiday)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(holiday); }}>{t("delete")}</button></div></td></tr>)}</tbody></table></div>}
                    </>}
                </section>
            )}
            {calendarEditor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setCalendarEditor(null); }}><section className="admin-confirm-modal settings-editor-modal holiday-calendar-editor-modal" role="dialog" aria-modal="true" aria-labelledby="holiday-calendar-editor-title">
                <div className="settings-modal-heading"><h2 id="holiday-calendar-editor-title">{t(calendarEditor.calendar ? "holidayCalendarEdit" : "holidayCalendarCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setCalendarEditor(null)}>×</button></div>
                <form className="settings-editor-form holiday-editor-form" onSubmit={saveCalendar}>
                    <label>{t("holidayCalendarName")}<input required maxLength="255" value={calendarForm.name} onChange={(event) => setCalendarForm({ ...calendarForm, name: event.target.value })} autoFocus /></label>
                    <label>{t("holidayCalendarCountry")}<input required maxLength="2" minLength="2" pattern="[A-Za-z]{2}" value={calendarForm.country_code} onChange={(event) => setCalendarForm({ ...calendarForm, country_code: event.target.value.toUpperCase() })} /></label>
                    <label className="holiday-editor-wide">{t("description")}<textarea rows="3" value={calendarForm.description} onChange={(event) => setCalendarForm({ ...calendarForm, description: event.target.value })} /></label>
                    <label className="settings-checkbox"><input type="checkbox" checked={calendarForm.is_default} disabled={!calendarForm.is_active} onChange={(event) => setCalendarForm({ ...calendarForm, is_default: event.target.checked })} />{t("holidayCalendarSetDefault")}</label>
                    <label className="settings-checkbox"><input type="checkbox" checked={calendarForm.is_active} onChange={(event) => setCalendarForm({ ...calendarForm, is_active: event.target.checked, is_default: event.target.checked ? calendarForm.is_default : false })} />{t("holidayCalendarActive")}</label>
                    {actionError && <p className="settings-form-error holiday-editor-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions holiday-editor-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setCalendarEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {holidayEditor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setHolidayEditor(null); }}><section className="admin-confirm-modal settings-editor-modal holiday-editor-modal" role="dialog" aria-modal="true" aria-labelledby="holiday-editor-title">
                <div className="settings-modal-heading"><h2 id="holiday-editor-title">{t(holidayEditor.holiday ? "holidayEdit" : "holidayCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setHolidayEditor(null)}>×</button></div>
                <form className="settings-editor-form holiday-editor-form" onSubmit={saveHoliday}>
                    <label>{t("holidayName")}<input required maxLength="255" value={holidayForm.name} onChange={(event) => setHolidayForm({ ...holidayForm, name: event.target.value })} autoFocus /></label>
                    <label>{t("holidayDate")}<input required type="date" value={holidayForm.holiday_date} onChange={(event) => setHolidayForm({ ...holidayForm, holiday_date: event.target.value })} /></label>
                    <label>{t("holidayType")}<select required value={holidayForm.type} onChange={(event) => setHolidayForm({ ...holidayForm, type: event.target.value })}><option value="NATIONAL">{t("holidayType_NATIONAL")}</option><option value="REGIONAL">{t("holidayType_REGIONAL")}</option><option value="COMPANY">{t("holidayType_COMPANY")}</option></select></label>
                    <label className="holiday-editor-wide">{t("description")}<textarea rows="3" value={holidayForm.description} onChange={(event) => setHolidayForm({ ...holidayForm, description: event.target.value })} /></label>
                    <label className="settings-checkbox"><input type="checkbox" checked={holidayForm.is_paid} onChange={(event) => setHolidayForm({ ...holidayForm, is_paid: event.target.checked })} />{t("holidayPaid")}</label>
                    <label className="settings-checkbox"><input type="checkbox" checked={holidayForm.is_working_day} onChange={(event) => setHolidayForm({ ...holidayForm, is_working_day: event.target.checked })} />{t("holidayWorkingDay")}</label>
                    {actionError && <p className="settings-form-error holiday-editor-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions holiday-editor-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setHolidayEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="holiday-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="holiday-delete-title">{t("confirmDelete")}</h2><p>{t("holidayDeleteConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={removeHoliday}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
