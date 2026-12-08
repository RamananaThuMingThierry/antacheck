import { useEffect, useMemo, useRef, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const genders = ["male", "female", "other", "not_specified"];
const statuses = ["pending", "active", "inactive", "suspended", "terminated"];
const emptyForm = () => ({
    site_id: "", department_id: "", position_id: "", manager_id: "", cardnumber: "", first_name: "", last_name: "", gender: "", adelya_image_url: "",
    birth_date: "", birth_place: "", nationality: "", cin: "", cin_issued_at: "", cin_issued_place: "", email: "", personal_email: "",
    phone: "", secondary_phone: "", address: "", city: "", region: "", country: "MG", hired_at: new Date().toISOString().slice(0, 10),
    terminated_at: "", termination_reason: "", status: "active", notes: "",
});

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationError = body.errors ? Object.values(body.errors).flat()[0] : null;
        throw new Error(validationError ?? body.message ?? "Request failed");
    }
    return body;
}

function dateInput(value) {
    return value ? String(value).slice(0, 10) : "";
}

export function EmployeesPage() {
    const { t } = useLanguage();
    const [items, setItems] = useState([]);
    const [sites, setSites] = useState([]);
    const [departments, setDepartments] = useState([]);
    const [positions, setPositions] = useState([]);
    const [managers, setManagers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [editor, setEditor] = useState(null);
    const [detailTarget, setDetailTarget] = useState(null);
    const [photoModalEmployee, setPhotoModalEmployee] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [copyDialogOpen, setCopyDialogOpen] = useState(false);
    const [lookupCardNumber, setLookupCardNumber] = useState("");
    const [lookupLoading, setLookupLoading] = useState(false);
    const [lookupError, setLookupError] = useState("");
    const lookupRequestRef = useRef(null);
    const [form, setForm] = useState(emptyForm);
    const [photoFile, setPhotoFile] = useState(null);
    const [photoPreview, setPhotoPreview] = useState("");
    const [removePhoto, setRemovePhoto] = useState(false);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [perPage, setPerPage] = useState(10);
    const [page, setPage] = useState(1);

    useEffect(() => {
        if (!photoPreview.startsWith("blob:")) return undefined;
        return () => URL.revokeObjectURL(photoPreview);
    }, [photoPreview]);

    useEffect(() => () => lookupRequestRef.current?.abort(), []);

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/employees");
            setItems(result.data ?? []);
            setSites(result.sites ?? []);
            setDepartments(result.departments ?? []);
            setPositions(result.positions ?? []);
            setManagers(result.managers ?? []);
        } catch {
            setPageError(t("employeesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle ? items.filter((employee) => [employee.cardnumber, employee.first_name, employee.last_name, employee.email, employee.phone, employee.site?.name, employee.department?.name, employee.position?.name].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : items;
    }, [items, search]);
    const lastPage = Math.max(1, Math.ceil(filtered.length / perPage));
    const currentPage = Math.min(page, lastPage);
    const visible = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);
    const availableDepartments = departments.filter((department) => String(department.site_id) === String(form.site_id));
    const availablePositions = positions.filter((position) => String(position.site_id) === String(form.site_id) && String(position.department_id) === String(form.department_id));
    const availableManagers = managers.filter((manager) => manager.id !== editor?.employee?.id);

    function openEditor(employee = null) {
        setActionError("");
        setEditor({ employee });
        setPhotoFile(null);
        setPhotoPreview(employee?.photo_url ?? "");
        setRemovePhoto(false);
        setForm(employee ? {
            site_id: String(employee.site_id), department_id: String(employee.department_id), position_id: String(employee.position_id),
            manager_id: employee.manager_id ? String(employee.manager_id) : "", cardnumber: employee.cardnumber ?? "", first_name: employee.first_name ?? "",
            last_name: employee.last_name ?? "", gender: employee.gender ?? "", birth_date: dateInput(employee.birth_date), birth_place: employee.birth_place ?? "",
            nationality: employee.nationality ?? "", cin: employee.cin ?? "", cin_issued_at: dateInput(employee.cin_issued_at), cin_issued_place: employee.cin_issued_place ?? "",
            email: employee.email ?? "", personal_email: employee.personal_email ?? "", phone: employee.phone ?? "", secondary_phone: employee.secondary_phone ?? "",
            address: employee.address ?? "", city: employee.city ?? "", region: employee.region ?? "", country: employee.country ?? "MG",
            hired_at: dateInput(employee.hired_at), terminated_at: dateInput(employee.terminated_at), termination_reason: employee.termination_reason ?? "",
            status: employee.status ?? "active", notes: employee.notes ?? "",
        } : { ...emptyForm(), site_id: sites.length ? String(sites[0].id) : "" });
    }

    async function save(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            const payload = new FormData();
            Object.entries(form).forEach(([key, value]) => payload.append(key, value ?? ""));
            if (photoFile) payload.append("photo", photoFile);
            if (editor.employee) {
                payload.append("remove_photo", removePhoto ? "1" : "0");
                payload.append("_method", "PUT");
            }
            await request(`/admin/employees${editor.employee ? `/${editor.employee.id}` : ""}`, {
                method: "POST",
                headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: payload,
            });
            setEditor(null);
            setNotice(t(editor.employee ? "employeeUpdated" : "employeeCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("employeesSaveError") : error.message === "An employee cannot be their own manager or report." ? t("employeeManagerCycleError") : error.message === "The active plan employee limit has been reached." ? t("employeeLimitReached") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function copyFromAdelya(event) {
        event.preventDefault();
        const cardNumber = lookupCardNumber.trim();
        if (!cardNumber || lookupLoading) return;

        const controller = new AbortController();
        lookupRequestRef.current = controller;
        setLookupLoading(true);
        setLookupError("");

        try {
            const response = await fetch("/admin/employees/copy-from-adelya", {
                method: "POST",
                credentials: "same-origin",
                signal: controller.signal,
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({ cardNumber }),
            });
            const body = await response.json().catch(() => ({}));

            if (lookupRequestRef.current !== controller) return;
            if (!response.ok) {
                const errorKey = body.code === "member_not_found" ? "adelyaMemberNotFound"
                    : body.code === "employee_already_exists" ? "employeeCardAlreadyExists"
                        : body.code === "adelya_unavailable" ? "adelyaUnavailable"
                            : body.errors?.cardNumber ? "adelyaCardNumberInvalid" : "adelyaLookupFailed";
                setLookupError(t(errorKey));
                return;
            }

            const candidate = body.data;
            if (!candidate?.cardNumber) {
                setLookupError(t("adelyaLookupFailed"));
                return;
            }

            openEditor();
            setForm({
                ...emptyForm(),
                cardnumber: candidate.cardNumber,
                first_name: candidate.firstname,
                last_name: candidate.name,
                email: candidate.email,
                phone: candidate.mobile,
                gender: candidate.gender === "Masculin" ? "male" : candidate.gender === "Féminin" ? "female" : "",
                birth_date: candidate.birth_date ?? "",
                address: candidate.address,
                cin: candidate.cin,
                adelya_image_url: candidate.photo ?? "",
                site_id: sites.length ? String(sites[0].id) : "",
            });
            setPhotoFile(null);
            setPhotoPreview(candidate.photo ?? "");
            setRemovePhoto(false);
            setCopyDialogOpen(false);
        } catch (error) {
            if (!controller.signal.aborted && lookupRequestRef.current === controller) {
                setLookupError(t("adelyaLookupFailed"));
            }
        } finally {
            if (lookupRequestRef.current === controller) {
                lookupRequestRef.current = null;
                setLookupLoading(false);
            }
        }
    }

    async function remove() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/employees/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("employeeDeleted"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("employeeDeleteError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    const modalOpen = Boolean(deleteTarget || copyDialogOpen || photoModalEmployee);
    useEffect(() => {
        if (!modalOpen) return undefined;
        const closeOnEscape = (event) => { if (event.key === "Escape" && !saving && !lookupLoading) { setEditor(null); setDeleteTarget(null); setCopyDialogOpen(false); setPhotoModalEmployee(null); } };
        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [modalOpen, saving, lookupLoading]);

    return (
        <div className={`settings-page employees-page${editor || detailTarget ? " is-editing" : ""}`}>
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("workspace")}</p><h1>{t("employeesTitle")}</h1><p>{t("employeesPageIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("loadingEmployees")}</div> : (
                <section className="settings-card">
                    <div className="settings-card-heading"><div><h2>{t("employeesTitle")}</h2><p>{items.length} {t("employeesCount")}</p></div><div className="employee-heading-actions"><button className="settings-primary-button" type="button" disabled={!sites.length || !departments.length || !positions.length} onClick={() => openEditor()}>{t("createEmployee")}</button><button className="employee-copy-button" type="button" onClick={() => { setLookupCardNumber(""); setLookupError(""); setCopyDialogOpen(true); }}><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3" /></svg>{t("copyFromAdelya")}</button></div></div>
                    {(!sites.length || !departments.length || !positions.length) && <p className="settings-notice">{t("employeesNeedPosition")}</p>}
                    <div className="audit-table-toolbar modules-toolbar">
                        <label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("searchEmployees")}</span><input type="search" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1); }} placeholder={t("searchEmployees")} /></label>
                        <label className="modules-per-page">{t("rowsPerPage")}<select value={perPage} onChange={(event) => { setPerPage(Number(event.target.value)); setPage(1); }}><option>10</option><option>20</option><option>50</option><option>100</option></select></label>
                        <button className="audit-filter-reset audit-table-reset" type="button" onClick={() => { setSearch(""); setPerPage(10); setPage(1); }}>{t("resetFilters")}</button>
                    </div>
                    {visible.length === 0 ? <div className="settings-empty">{items.length === 0 ? t("noEmployees") : t("noEmployeeMatches")}</div> : <>
                        <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("employeePhotoColumn")}</th><th>{t("employeeCardnumber")}</th><th>{t("employeeName")}</th><th>{t("positionName")}</th><th>{t("siteName")}</th><th>{t("departmentName")}</th><th>{t("employeeHiredAt")}</th><th>{t("status")}</th><th>{t("actions")}</th></tr></thead>
                            <tbody>{visible.map((employee) => <tr key={employee.id}><td><div className="employee-table-photo">{employee.photo_url ? <img src={employee.photo_url} alt={`${employee.first_name} ${employee.last_name}`} loading="lazy" /> : <span aria-label={t("employeePhoto")}>{`${employee.first_name?.[0] ?? ""}${employee.last_name?.[0] ?? ""}`.toUpperCase() || "—"}</span>}</div></td><td><code>{employee.cardnumber}</code></td><td><strong>{employee.first_name} {employee.last_name}</strong><small>{employee.email || employee.phone || "—"}</small></td><td>{employee.position?.name ?? "—"}</td><td>{employee.site?.name ?? "—"}</td><td>{employee.department?.name ?? "—"}</td><td>{employee.hired_at ? new Intl.DateTimeFormat().format(new Date(`${dateInput(employee.hired_at)}T00:00:00`)) : "—"}</td><td><span className={`settings-status ${employee.status === "active" ? "status-active" : "status-inactive"}`}>{t(`employeeStatus_${employee.status}`)}</span></td><td><div className="settings-row-actions"><button type="button" onClick={() => setDetailTarget(employee)}>{t("details")}</button><button type="button" onClick={() => openEditor(employee)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(employee); }}>{t("delete")}</button></div></td></tr>)}</tbody>
                        </table></div>
                        <footer className="audit-pagination"><span>{t("showingRows")} {(currentPage - 1) * perPage + 1}–{Math.min(currentPage * perPage, filtered.length)} {t("of")} {filtered.length}</span><div><button type="button" aria-label={t("previousPage")} disabled={currentPage <= 1} onClick={() => setPage(currentPage - 1)}><span>{t("previousPage")}</span></button><button type="button" aria-label={t("nextPage")} disabled={currentPage >= lastPage} onClick={() => setPage(currentPage + 1)}><span>{t("nextPage")}</span></button></div></footer>
                    </>}
                </section>
            )}
            {copyDialogOpen && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!lookupLoading && event.target === event.currentTarget) setCopyDialogOpen(false); }}><section className="admin-confirm-modal adelya-copy-modal" role="dialog" aria-modal="true" aria-labelledby="adelya-copy-title"><div className="settings-modal-heading"><h2 id="adelya-copy-title">{t("copyFromAdelyaTitle")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={lookupLoading} onClick={() => setCopyDialogOpen(false)}>×</button></div><p>{t("adelyaCopyIntro")}</p><form onSubmit={copyFromAdelya}><label>{t("employeeCardnumber")}<input autoFocus required maxLength="50" pattern="[A-Za-z0-9_-]+" value={lookupCardNumber} onChange={(event) => { lookupRequestRef.current?.abort(); lookupRequestRef.current = null; setLookupLoading(false); setLookupError(""); setLookupCardNumber(event.target.value); }} /></label>{lookupError && <p className="settings-form-error" role="alert">{lookupError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={lookupLoading} onClick={() => setCopyDialogOpen(false)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={!lookupCardNumber.trim() || lookupLoading}>{lookupLoading && <span className="admin-spinner" aria-hidden="true" />}{t(lookupLoading ? "searchingAdelya" : "copyFromAdelya")}</button></div></form></section></div>}
            {detailTarget && <section className="settings-card employee-details-page" aria-labelledby="employee-details-title">
                <div className="admin-page-heading employee-editor-page-heading"><div><p className="admin-eyebrow">{t("employeesTitle")}</p><h1 id="employee-details-title">{detailTarget.first_name} {detailTarget.last_name}</h1><p><code>{detailTarget.cardnumber}</code> <span className={`settings-status ${detailTarget.status === "active" ? "status-active" : "status-inactive"}`}>{t(`employeeStatus_${detailTarget.status}`)}</span></p></div><div className="employee-details-actions"><button className="admin-modal-cancel" type="button" onClick={() => setDetailTarget(null)}>{t("employeesTitle")}</button><button className="settings-primary-button" type="button" onClick={() => { const employee = detailTarget; setDetailTarget(null); openEditor(employee); }}>{t("edit")}</button></div></div>
                {detailTarget.photo_url && <button className="employee-details-photo-button" type="button" aria-label={t("viewEmployeePhoto")} onClick={() => setPhotoModalEmployee(detailTarget)}><img src={detailTarget.photo_url} alt={`${detailTarget.first_name} ${detailTarget.last_name}`} /><span>{t("viewEmployeePhoto")}</span></button>}
                <div className="employee-details-sections">
                    {[
                        [t("employeeProfessionalInfo"), [[t("employeeCardnumber"), detailTarget.cardnumber], [t("employeeStatusLabel"), t(`employeeStatus_${detailTarget.status}`)], [t("siteName"), detailTarget.site?.name], [t("departmentName"), detailTarget.department?.name], [t("positionName"), detailTarget.position?.name], [t("employeeManager"), detailTarget.manager ? `${detailTarget.manager.first_name} ${detailTarget.manager.last_name} (${detailTarget.manager.cardnumber})` : t("noEmployeeManager")], [t("employeeHiredAt"), dateInput(detailTarget.hired_at)], [t("employeeTerminatedAt"), dateInput(detailTarget.terminated_at)], [t("employeeTerminationReason"), detailTarget.termination_reason]]],
                        [t("employeePersonalInfo"), [[t("firstName"), detailTarget.first_name], [t("lastName"), detailTarget.last_name], [t("gender"), detailTarget.gender ? t(`gender_${detailTarget.gender}`) : t("notSpecified")], [t("birthDate"), dateInput(detailTarget.birth_date)], [t("birthPlace"), detailTarget.birth_place], [t("nationality"), detailTarget.nationality], [t("employeeCin"), detailTarget.cin], [t("employeeCinIssuedAt"), dateInput(detailTarget.cin_issued_at)], [t("employeeCinIssuedPlace"), detailTarget.cin_issued_place]]],
                        [t("employeeContactInfo"), [[t("email"), detailTarget.email], [t("personalEmail"), detailTarget.personal_email], [t("phone"), detailTarget.phone], [t("secondaryPhone"), detailTarget.secondary_phone], [t("address"), detailTarget.address], [t("city"), detailTarget.city], [t("region"), detailTarget.region], [t("countryCode"), detailTarget.country], [t("notes"), detailTarget.notes]]],
                    ].map(([heading, fields]) => <section className="employee-details-card" key={heading}><h2>{heading}</h2><dl>{fields.map(([label, value]) => <div className="employee-details-field" key={label}><dt>{label}</dt><dd>{value || "—"}</dd></div>)}</dl></section>)}
                </div>
            </section>}
            {photoModalEmployee?.photo_url && <div className="admin-modal-backdrop employee-photo-modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) setPhotoModalEmployee(null); }}><section className="admin-confirm-modal employee-photo-modal" role="dialog" aria-modal="true" aria-labelledby="employee-photo-modal-title"><div className="settings-modal-heading"><h2 id="employee-photo-modal-title">{photoModalEmployee.first_name} {photoModalEmployee.last_name}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} onClick={() => setPhotoModalEmployee(null)}>×</button></div><img src={photoModalEmployee.photo_url} alt={`${photoModalEmployee.first_name} ${photoModalEmployee.last_name}`} /></section></div>}
            {editor && <section className="settings-card employee-editor-page" aria-labelledby="employee-editor-title">
                <div className="admin-page-heading employee-editor-page-heading"><div><p className="admin-eyebrow">{t("employeesTitle")}</p><h1 id="employee-editor-title">{t(editor.employee ? "editEmployee" : "createEmployee")}</h1></div><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("employeesTitle")}</button></div>
                <form className="settings-editor-form employee-form-grid" onSubmit={save}>
                    <h3 className="employee-form-section">{t("employeeProfessionalInfo")}</h3>
                    <label>{t("siteName")}<select required value={form.site_id} onChange={(event) => setForm({ ...form, site_id: event.target.value, department_id: "", position_id: "" })}><option value="">{t("selectSite")}</option>{sites.map((site) => <option key={site.id} value={site.id}>{site.name} ({site.code})</option>)}</select></label>
                    <label>{t("departmentName")}<select required value={form.department_id} onChange={(event) => setForm({ ...form, department_id: event.target.value, position_id: "" })}><option value="">{t("selectDepartment")}</option>{availableDepartments.map((department) => <option key={department.id} value={department.id}>{department.name} ({department.code})</option>)}</select></label>
                    <label>{t("positionName")}<select required value={form.position_id} onChange={(event) => setForm({ ...form, position_id: event.target.value })}><option value="">{t("selectPosition")}</option>{availablePositions.map((position) => <option key={position.id} value={position.id}>{position.name} ({position.code})</option>)}</select></label>
                    <label>{t("employeeManager")}<select value={form.manager_id} onChange={(event) => setForm({ ...form, manager_id: event.target.value })}><option value="">{t("noEmployeeManager")}</option>{availableManagers.map((manager) => <option key={manager.id} value={manager.id}>{manager.first_name} {manager.last_name} ({manager.cardnumber})</option>)}</select></label>
                    <label>{t("employeeCardnumber")}<input required maxLength="50" pattern="[A-Za-z0-9_-]+" value={form.cardnumber} onChange={(event) => { const cardnumber = event.target.value; setForm((current) => ({ ...current, cardnumber, adelya_image_url: "" })); if (!photoFile) setPhotoPreview(""); }} /></label>
                    <label>{t("employeeStatusLabel")}<select required value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{statuses.map((status) => <option key={status} value={status}>{t(`employeeStatus_${status}`)}</option>)}</select></label>
                    <label>{t("employeeHiredAt")}<input type="date" required value={form.hired_at} onChange={(event) => setForm({ ...form, hired_at: event.target.value })} /></label>
                    <label>{t("employeeTerminatedAt")}<input type="date" required={form.status === "terminated"} value={form.terminated_at} onChange={(event) => setForm({ ...form, terminated_at: event.target.value })} /></label>
                    <label className="employee-form-wide">{t("employeeTerminationReason")}<textarea rows="2" value={form.termination_reason} onChange={(event) => setForm({ ...form, termination_reason: event.target.value })} /></label>

                    <h3 className="employee-form-section">{t("employeePersonalInfo")}</h3>
                    <div className="employee-photo-upload employee-form-wide"><div><label htmlFor="employee-photo">{t("employeePhoto")}</label><p>{t("employeePhotoHint")}</p><input id="employee-photo" type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => { const file = event.target.files?.[0] ?? null; setPhotoFile(file); setPhotoPreview(file ? URL.createObjectURL(file) : ""); setForm((current) => ({ ...current, adelya_image_url: "" })); setRemovePhoto(false); }} /></div>{photoPreview && <img className="employee-photo-preview" src={photoPreview} alt={t("employeePhoto")} />}{(photoPreview || photoFile) && <button className="admin-modal-cancel" type="button" onClick={() => { setPhotoFile(null); setPhotoPreview(""); setForm((current) => ({ ...current, adelya_image_url: "" })); setRemovePhoto(Boolean(editor.employee?.photo)); }}>{t("removeEmployeePhoto")}</button>}</div>
                    <label>{t("firstName")}<input required maxLength="150" value={form.first_name} onChange={(event) => setForm({ ...form, first_name: event.target.value })} autoFocus /></label>
                    <label>{t("lastName")}<input required maxLength="150" value={form.last_name} onChange={(event) => setForm({ ...form, last_name: event.target.value })} /></label>
                    <label>{t("gender")}<select value={form.gender} onChange={(event) => setForm({ ...form, gender: event.target.value })}><option value="">{t("notSpecified")}</option>{genders.map((gender) => <option key={gender} value={gender}>{t(`gender_${gender}`)}</option>)}</select></label>
                    <label>{t("birthDate")}<input type="date" value={form.birth_date} onChange={(event) => setForm({ ...form, birth_date: event.target.value })} /></label>
                    <label>{t("birthPlace")}<input maxLength="150" value={form.birth_place} onChange={(event) => setForm({ ...form, birth_place: event.target.value })} /></label>
                    <label>{t("nationality")}<input minLength="2" maxLength="2" pattern="[A-Za-z]{2}" value={form.nationality} onChange={(event) => setForm({ ...form, nationality: event.target.value.toUpperCase() })} /></label>
                    <label>{t("employeeCin")}<input maxLength="50" value={form.cin} onChange={(event) => setForm({ ...form, cin: event.target.value })} /></label>
                    <label>{t("employeeCinIssuedAt")}<input type="date" value={form.cin_issued_at} onChange={(event) => setForm({ ...form, cin_issued_at: event.target.value })} /></label>
                    <label className="employee-form-wide">{t("employeeCinIssuedPlace")}<input maxLength="150" value={form.cin_issued_place} onChange={(event) => setForm({ ...form, cin_issued_place: event.target.value })} /></label>

                    <h3 className="employee-form-section">{t("employeeContactInfo")}</h3>
                    <label>{t("email")}<input type="email" maxLength="255" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} /></label>
                    <label>{t("personalEmail")}<input type="email" maxLength="255" value={form.personal_email} onChange={(event) => setForm({ ...form, personal_email: event.target.value })} /></label>
                    <label>{t("phone")}<input maxLength="30" value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} /></label>
                    <label>{t("secondaryPhone")}<input maxLength="30" value={form.secondary_phone} onChange={(event) => setForm({ ...form, secondary_phone: event.target.value })} /></label>
                    <label className="employee-form-wide">{t("address")}<textarea rows="2" value={form.address} onChange={(event) => setForm({ ...form, address: event.target.value })} /></label>
                    <label>{t("city")}<input maxLength="100" value={form.city} onChange={(event) => setForm({ ...form, city: event.target.value })} /></label>
                    <label>{t("region")}<input maxLength="100" value={form.region} onChange={(event) => setForm({ ...form, region: event.target.value })} /></label>
                    <label>{t("countryCode")}<input required minLength="2" maxLength="2" pattern="[A-Za-z]{2}" value={form.country} onChange={(event) => setForm({ ...form, country: event.target.value.toUpperCase() })} /></label>
                    <label className="employee-form-wide">{t("notes")}<textarea rows="3" value={form.notes} onChange={(event) => setForm({ ...form, notes: event.target.value })} /></label>
                    {actionError && <p className="settings-form-error employee-form-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions employee-form-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving || !availableDepartments.length || !availablePositions.length}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="employee-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="employee-delete-title">{t("confirmDelete")}</h2><p>{t("employeeDeleteConfirm", { name: `${deleteTarget.first_name} ${deleteTarget.last_name}` })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={remove}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "deleting" : "delete")}</button></div></section></div>}
        </div>
    );
}
