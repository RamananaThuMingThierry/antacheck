import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

function localDateKey(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
}

function employeeName(employee) {
    return `${employee?.first_name ?? ""} ${employee?.last_name ?? ""}`.trim();
}

function scheduleDayForDate(assignment, date) {
    const schedule = assignment.work_schedule;
    if (!schedule?.days?.length) return null;

    const dayOfWeek = ((date.getDay() + 6) % 7) + 1;
    let weekNumber = 1;

    if (schedule.type === "ROTATING") {
        const cycleWeeks = Math.max(...schedule.days.map((day) => day.week_number));
        const anchorParts = (assignment.rotation_start_date || assignment.effective_from).split("-").map(Number);
        const anchor = new Date(anchorParts[0], anchorParts[1] - 1, anchorParts[2]);
        const anchorMonday = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate() - ((anchor.getDay() + 6) % 7));
        const targetMonday = new Date(date.getFullYear(), date.getMonth(), date.getDate() - ((date.getDay() + 6) % 7));
        const weeksBetween = Math.round((targetMonday - anchorMonday) / (7 * 24 * 60 * 60 * 1000));
        weekNumber = ((weeksBetween % cycleWeeks) + cycleWeeks) % cycleWeeks + 1;
    }

    return schedule.days.find((day) => day.day_of_week === dayOfWeek && day.week_number === weekNumber) ?? null;
}

function formatMinutes(minutes) {
    if (!minutes) return "";
    const hours = Math.floor(minutes / 60);
    const remaining = minutes % 60;
    return `${hours ? `${hours} h` : ""}${hours && remaining ? " " : ""}${remaining ? `${remaining} min` : ""}`;
}

async function loadAssignments() {
    const response = await fetch("/admin/schedule-assignments", {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(body.message ?? "Request failed");
    return body.data ?? [];
}

async function loadHolidayCalendars() {
    const response = await fetch("/admin/holidays", {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(body.message ?? "Request failed");
    return body.data ?? [];
}

export function AttendancePlanningPage() {
    const { language, t } = useLanguage();
    const [month, setMonth] = useState(() => new Date(new Date().getFullYear(), new Date().getMonth(), 1));
    const [assignments, setAssignments] = useState([]);
    const [holidayCalendars, setHolidayCalendars] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    async function refresh() {
        setLoading(true);
        setError("");
        try {
            const [assignmentResult, holidayResult] = await Promise.allSettled([loadAssignments(), loadHolidayCalendars()]);
            if (assignmentResult.status === "rejected") throw assignmentResult.reason;
            setAssignments(assignmentResult.value);
            setHolidayCalendars(holidayResult.status === "fulfilled" ? holidayResult.value : []);
        } catch {
            setError(t("planningLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { refresh(); }, []);

    const monthStart = new Date(month.getFullYear(), month.getMonth(), 1);
    const monthEnd = new Date(month.getFullYear(), month.getMonth() + 1, 0);
    const monthStartKey = localDateKey(monthStart);
    const monthEndKey = localDateKey(monthEnd);
    const monthAssignments = useMemo(() => assignments.filter((assignment) =>
        assignment.effective_from <= monthEndKey && (!assignment.effective_until || assignment.effective_until >= monthStartKey),
    ), [assignments, monthEndKey, monthStartKey]);
    const monthEmployeeCount = new Set(monthAssignments.map((assignment) => assignment.employee_id)).size;
    const monthScheduleCount = new Set(monthAssignments.map((assignment) => assignment.work_schedule_id)).size;
    const activeHolidayCalendar = holidayCalendars.find((calendar) => calendar.is_active && calendar.is_default)
        ?? holidayCalendars.find((calendar) => calendar.is_active)
        ?? null;
    const monthHolidays = (activeHolidayCalendar?.holidays ?? []).filter((holiday) => holiday.holiday_date >= monthStartKey && holiday.holiday_date <= monthEndKey);

    const calendarDays = useMemo(() => {
        const mondayOffset = (monthStart.getDay() + 6) % 7;
        const cellCount = Math.ceil((mondayOffset + monthEnd.getDate()) / 7) * 7;
        const todayKey = localDateKey(new Date());

        return Array.from({ length: cellCount }, (_, index) => {
            const dayNumber = index - mondayOffset + 1;
            if (dayNumber < 1 || dayNumber > monthEnd.getDate()) return null;
            const date = new Date(month.getFullYear(), month.getMonth(), dayNumber);
            const dateKey = localDateKey(date);
            const holiday = monthHolidays.find((item) => item.holiday_date === dateKey) ?? null;
            const dayAssignments = monthAssignments
                .filter((assignment) => assignment.effective_from <= dateKey && (!assignment.effective_until || assignment.effective_until >= dateKey))
                .map((assignment) => ({ ...assignment, schedule_day: scheduleDayForDate(assignment, date) }))
                .filter((assignment) => (!assignment.work_schedule?.days?.length || assignment.schedule_day?.is_working_day)
                    && (!holiday || holiday.is_working_day))
                .sort((left, right) => employeeName(left.employee).localeCompare(employeeName(right.employee), language));

            return { date, dateKey, dayAssignments, holiday, isToday: dateKey === todayKey };
        });
    }, [language, month, monthAssignments, monthEnd, monthHolidays, monthStart]);

    const monthLabel = new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { month: "long", year: "numeric" }).format(month);
    const weekdayLabels = Array.from({ length: 7 }, (_, index) => {
        const weekday = new Date(2026, 0, 5 + index);
        return new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", { weekday: "short" }).format(weekday);
    });

    function changeMonth(offset) {
        setMonth((current) => new Date(current.getFullYear(), current.getMonth() + offset, 1));
    }

    return (
        <div className="settings-page attendance-planning-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("timeAndAttendance")}</p><h1>{t("planning")}</h1><p>{t("planningIntro")}</p></div></div>
            <section className="settings-card">
                <div className="planning-toolbar">
                    <div className="planning-month-controls"><button type="button" className="audit-filter-reset" aria-label={t("planningPreviousMonth")} onClick={() => changeMonth(-1)}>‹</button><h2>{monthLabel}</h2><button type="button" className="audit-filter-reset" aria-label={t("planningNextMonth")} onClick={() => changeMonth(1)}>›</button><button type="button" className="audit-filter-reset planning-today-button" onClick={() => setMonth(new Date(new Date().getFullYear(), new Date().getMonth(), 1))}>{t("planningToday")}</button></div>
                    <div className="planning-summary"><span>{monthEmployeeCount} {t("planningEmployees")}</span><span>{monthScheduleCount} {t("planningSchedules")}</span><span>{monthHolidays.length} {t("planningHolidaysCount")}</span></div>
                </div>
                {error ? <div className="settings-state settings-error" role="alert"><p>{error}</p><button type="button" onClick={refresh}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("planningLoading")}</div> : monthAssignments.length === 0 && monthHolidays.length === 0 ? <div className="settings-empty">{t("planningEmpty")}</div> : (
                    <div className="planning-calendar-scroll">
                        <div className="planning-calendar" role="grid" aria-label={`${t("planning")} ${monthLabel}`}>
                            {weekdayLabels.map((weekday, index) => <div className="planning-weekday" role="columnheader" key={`${weekday}-${index}`}>{weekday}</div>)}
                            {calendarDays.map((day, index) => day ? (
                                <div className={`planning-day${day.isToday ? " is-today" : ""}${day.holiday ? " has-holiday" : ""}`} role="gridcell" key={day.dateKey} aria-label={`${day.date.toLocaleDateString(language === "fr" ? "fr-FR" : "en-US")}, ${day.dayAssignments.length} ${t("planningAssignments")}${day.holiday ? `, ${day.holiday.name}` : ""}`}>
                                    <span className="planning-day-number">{day.date.getDate()}</span>
                                    {day.holiday && <span className="planning-holiday-label" title={day.holiday.name}>{day.holiday.name}</span>}
                                    <div className="planning-day-assignments">
                                        {day.dayAssignments.slice(0, 4).map((assignment) => {
                                            const shift = assignment.schedule_day;
                                            const shiftTime = shift?.start_time && shift?.end_time
                                                ? `${shift.start_time}–${shift.end_time}${shift.ends_next_day ? " (+1)" : ""}`
                                                : shift?.flexible_start_from && shift?.flexible_start_until
                                                    ? `${shift.flexible_start_from}–${shift.flexible_start_until}`
                                                    : "";

                                            return <div className="planning-assignment-chip" key={assignment.id} title={`${employeeName(assignment.employee)} · ${assignment.work_schedule?.name ?? ""}`}>
                                                <strong>{employeeName(assignment.employee) || "—"}</strong>
                                                {shiftTime && <span>{shiftTime}</span>}
                                                <span>{assignment.work_schedule?.name ?? "—"}{shift?.expected_work_minutes ? ` · ${formatMinutes(shift.expected_work_minutes)}` : ""}</span>
                                            </div>;
                                        })}
                                        {day.dayAssignments.length > 4 && <span className="planning-overflow">+{day.dayAssignments.length - 4} {t("planningMore")}</span>}
                                    </div>
                                </div>
                            ) : <div className="planning-day is-outside" role="presentation" key={`empty-${index}`} />)}
                        </div>
                    </div>
                )}
            </section>
        </div>
    );
}
