import { useEffect, useMemo, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyDevice = () => ({ site_id: "", name: "", code: "", device_identifier: "", serial_number: "", type: "TPE", manufacturer: "", model: "", os_version: "", app_version: "", supports_nfc: false, supports_qr: false, offline_enabled: false, status: "PENDING" });

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: "same-origin", headers: { Accept: "application/json", ...options.headers } });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(body.errors ? Object.values(body.errors).flat()[0] : body.message ?? "Request failed");
    return body;
}

export function AttendanceDevicesPage() {
    const { t } = useLanguage();
    const [devices, setDevices] = useState([]);
    const [sites, setSites] = useState([]);
    const [loading, setLoading] = useState(true);
    const [pageError, setPageError] = useState("");
    const [notice, setNotice] = useState("");
    const [search, setSearch] = useState("");
    const [editor, setEditor] = useState(null);
    const [form, setForm] = useState(emptyDevice);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [serviceEditor, setServiceEditor] = useState(null);
    const [serviceRows, setServiceRows] = useState([]);
    const [loadingServices, setLoadingServices] = useState(false);
    const [saving, setSaving] = useState(false);
    const [actionError, setActionError] = useState("");

    async function loadData() {
        setLoading(true);
        setPageError("");
        try {
            const result = await request("/admin/attendance-devices");
            setDevices(result.data ?? []);
            setSites(result.sites ?? []);
        } catch {
            setPageError(t("attendanceDevicesLoadError"));
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => { loadData(); }, []);

    const filtered = useMemo(() => {
        const needle = search.trim().toLocaleLowerCase();
        return needle ? devices.filter((device) => [device.name, device.code, device.device_identifier, device.serial_number, device.type, device.status, device.site?.name].some((value) => String(value ?? "").toLocaleLowerCase().includes(needle))) : devices;
    }, [devices, search]);

    function openEditor(device = null) {
        setActionError("");
        setNotice("");
        setEditor({ device });
        setForm(device ? { site_id: device.site_id ? String(device.site_id) : "", name: device.name, code: device.code, device_identifier: device.device_identifier, serial_number: device.serial_number ?? "", type: device.type, manufacturer: device.manufacturer ?? "", model: device.model ?? "", os_version: device.os_version ?? "", app_version: device.app_version ?? "", supports_nfc: device.supports_nfc, supports_qr: device.supports_qr, offline_enabled: device.offline_enabled, status: device.status } : emptyDevice());
    }

    async function saveDevice(event) {
        event.preventDefault();
        if (!editor || saving) return;
        setSaving(true);
        setActionError("");
        try {
            const device = editor.device;
            await request(`/admin/attendance-devices${device ? `/${device.id}` : ""}`, {
                method: device ? "PUT" : "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ ...form, site_id: form.site_id || null, serial_number: form.serial_number || null, manufacturer: form.manufacturer || null, model: form.model || null, os_version: form.os_version || null, app_version: form.app_version || null }),
            });
            setEditor(null);
            setNotice(t(device ? "attendanceDeviceUpdated" : "attendanceDeviceCreated"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("attendanceDeviceSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function archiveDevice() {
        if (!deleteTarget || saving) return;
        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/attendance-devices/${deleteTarget.id}`, { method: "DELETE", headers: { "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content } });
            setDeleteTarget(null);
            setNotice(t("attendanceDeviceArchived"));
            await loadData();
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("attendanceDeviceArchiveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    async function openServices(device) {
        setServiceEditor(device);
        setServiceRows([]);
        setActionError("");
        setLoadingServices(true);
        try {
            const result = await request(`/admin/attendance-devices/${device.id}/services`);
            setServiceRows((result.data ?? []).map((row) => ({ ...row, settings_text: JSON.stringify(row.settings ?? {}, null, 2) })));
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("deviceServicesLoadError") : error.message);
        } finally {
            setLoadingServices(false);
        }
    }

    async function saveServices(event) {
        event.preventDefault();
        if (!serviceEditor || saving) return;
        let services;
        try {
            services = serviceRows.map((row) => ({
                organization_service_id: row.organization_service_id,
                is_assigned: row.is_assigned,
                is_active: row.is_active,
                settings: row.is_assigned ? (row.settings_text.trim() ? JSON.parse(row.settings_text) : {}) : null,
            }));
            if (services.some((row) => row.is_assigned && (row.settings === null || typeof row.settings !== "object" || Array.isArray(row.settings)))) {
                throw new Error("settings-object");
            }
        } catch {
            setActionError(t("deviceServiceSettingsInvalid"));
            return;
        }

        setSaving(true);
        setActionError("");
        try {
            await request(`/admin/attendance-devices/${serviceEditor.id}/services`, {
                method: "PUT",
                headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content },
                body: JSON.stringify({ services }),
            });
            setServiceEditor(null);
            setNotice(t("deviceServicesUpdated"));
        } catch (error) {
            setActionError(error.message === "Request failed" ? t("deviceServicesSaveError") : error.message);
        } finally {
            setSaving(false);
        }
    }

    return (
        <div className="settings-page attendance-devices-page">
            <div className="admin-page-heading"><div><p className="admin-eyebrow">{t("timeAndAttendance")}</p><h1>{t("attendanceDevices")}</h1><p>{t("attendanceDevicesIntro")}</p></div></div>
            {notice && <p className="settings-notice" role="status">{notice}</p>}
            {pageError ? <div className="settings-state settings-error" role="alert"><p>{pageError}</p><button type="button" onClick={loadData}>{t("retry")}</button></div> : loading ? <div className="settings-state" role="status">{t("attendanceDevicesLoading")}</div> : <section className="settings-card">
                <div className="settings-card-heading"><div><h2>{t("attendanceDevices")}</h2><p>{devices.length} {t("attendanceDevicesCount")}</p></div><button className="settings-primary-button" type="button" onClick={() => openEditor()}>{t("attendanceDeviceCreate")}</button></div>
                <div className="audit-table-toolbar modules-toolbar"><label className="audit-search-field"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span className="sr-only">{t("attendanceDevicesSearch")}</span><input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t("attendanceDevicesSearch")} /></label><button className="audit-filter-reset audit-table-reset" type="button" onClick={() => setSearch("")}>{t("resetFilters")}</button></div>
                {filtered.length === 0 ? <div className="settings-empty">{devices.length ? t("attendanceDevicesNoMatches") : t("attendanceDevicesEmpty")}</div> : <div className="settings-table-scroll"><table className="settings-table"><thead><tr><th>{t("attendanceDeviceName")}</th><th>{t("attendanceDeviceType")}</th><th>{t("siteName")}</th><th>{t("attendanceDeviceStatus")}</th><th>{t("attendanceDeviceLastSeen")}</th><th>{t("actions")}</th></tr></thead><tbody>{filtered.map((device) => <tr key={device.id}><td><strong>{device.name}</strong><small>{device.code} · {device.device_identifier}</small></td><td>{t(`attendanceDeviceType_${device.type}`)}</td><td>{device.site?.name ?? "—"}</td><td><span className={`settings-status ${device.status === "ACTIVE" ? "status-active" : "status-inactive"}`}>{t(`attendanceDeviceStatus_${device.status}`)}</span></td><td>{device.last_seen_at ? new Intl.DateTimeFormat().format(new Date(device.last_seen_at)) : "—"}</td><td><div className="settings-row-actions"><button type="button" onClick={() => openServices(device)}>{t("deviceServicesManage")}</button><button type="button" onClick={() => openEditor(device)}>{t("edit")}</button><button type="button" onClick={() => { setActionError(""); setDeleteTarget(device); }}>{t("delete")}</button></div></td></tr>)}</tbody></table></div>}
            </section>}
            {editor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setEditor(null); }}><section className="admin-confirm-modal settings-editor-modal attendance-device-editor-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-device-editor-title">
                <div className="settings-modal-heading"><h2 id="attendance-device-editor-title">{t(editor.device ? "attendanceDeviceEdit" : "attendanceDeviceCreate")}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving} onClick={() => setEditor(null)}>×</button></div>
                <form className="settings-editor-form attendance-device-form" onSubmit={saveDevice}>
                    <label>{t("attendanceDeviceName")}<input required maxLength="255" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} /></label>
                    <label>{t("attendanceDeviceCode")}<input required maxLength="100" value={form.code} onChange={(event) => setForm({ ...form, code: event.target.value })} /></label>
                    <label>{t("attendanceDeviceIdentifier")}<input required maxLength="255" value={form.device_identifier} onChange={(event) => setForm({ ...form, device_identifier: event.target.value })} /></label>
                    <label>{t("attendanceDeviceSerialNumber")}<input maxLength="255" value={form.serial_number} onChange={(event) => setForm({ ...form, serial_number: event.target.value })} /></label>
                    <label>{t("attendanceDeviceType")}<select required value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value })}><option value="TPE">{t("attendanceDeviceType_TPE")}</option><option value="TABLET">{t("attendanceDeviceType_TABLET")}</option><option value="SMARTPHONE">{t("attendanceDeviceType_SMARTPHONE")}</option></select></label>
                    <label>{t("siteName")}<select value={form.site_id} onChange={(event) => setForm({ ...form, site_id: event.target.value })}><option value="">{t("noSite")}</option>{sites.map((site) => <option key={site.id} value={site.id}>{site.name} · {site.code}</option>)}</select></label>
                    <label>{t("attendanceDeviceManufacturer")}<input maxLength="255" value={form.manufacturer} onChange={(event) => setForm({ ...form, manufacturer: event.target.value })} /></label>
                    <label>{t("attendanceDeviceModel")}<input maxLength="255" value={form.model} onChange={(event) => setForm({ ...form, model: event.target.value })} /></label>
                    <label>{t("attendanceDeviceOsVersion")}<input maxLength="100" value={form.os_version} onChange={(event) => setForm({ ...form, os_version: event.target.value })} /></label>
                    <label>{t("attendanceDeviceAppVersion")}<input maxLength="100" value={form.app_version} onChange={(event) => setForm({ ...form, app_version: event.target.value })} /></label>
                    <label>{t("attendanceDeviceStatus")}<select required value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{["PENDING", "ACTIVE", "BLOCKED", "INACTIVE"].map((status) => <option key={status} value={status}>{t(`attendanceDeviceStatus_${status}`)}</option>)}</select></label>
                    <div className="attendance-device-capabilities attendance-device-wide">
                        <label className="settings-checkbox"><input type="checkbox" checked={form.supports_nfc} onChange={(event) => setForm({ ...form, supports_nfc: event.target.checked })} />{t("attendanceDeviceSupportsNfc")}</label>
                        <label className="settings-checkbox"><input type="checkbox" checked={form.supports_qr} onChange={(event) => setForm({ ...form, supports_qr: event.target.checked })} />{t("attendanceDeviceSupportsQr")}</label>
                        <label className="settings-checkbox"><input type="checkbox" checked={form.offline_enabled} onChange={(event) => setForm({ ...form, offline_enabled: event.target.checked })} />{t("attendanceDeviceOfflineEnabled")}</label>
                    </div>
                    {actionError && <p className="settings-form-error attendance-device-wide" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions attendance-device-wide"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>
            </section></div>}
            {serviceEditor && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && !loadingServices && event.target === event.currentTarget) setServiceEditor(null); }}><section className="admin-confirm-modal device-services-editor-modal" role="dialog" aria-modal="true" aria-labelledby="device-services-title">
                <div className="settings-modal-heading"><h2 id="device-services-title">{t("deviceServicesFor", { name: serviceEditor.name })}</h2><button type="button" className="audit-filter-close" aria-label={t("closeModal")} disabled={saving || loadingServices} onClick={() => setServiceEditor(null)}>×</button></div>
                {loadingServices ? <div className="settings-state" role="status">{t("deviceServicesLoading")}</div> : <form className="device-services-form" onSubmit={saveServices}>
                    {serviceRows.length === 0 ? <div className="settings-empty">{t("deviceServicesEmpty")}</div> : <div className="device-service-list">{serviceRows.map((row, index) => <article className="device-service-card" key={row.organization_service_id}>
                        <div className="device-service-heading"><label className="settings-checkbox"><input type="checkbox" checked={row.is_assigned} onChange={(event) => setServiceRows((current) => current.map((item, i) => i === index ? { ...item, is_assigned: event.target.checked } : item))} /><span><strong>{row.service.name}</strong><small>{row.service.module ? `${row.service.module} · ` : ""}{row.service.code}</small></span></label><label className="settings-checkbox"><input type="checkbox" disabled={!row.is_assigned} checked={row.is_active} onChange={(event) => setServiceRows((current) => current.map((item, i) => i === index ? { ...item, is_active: event.target.checked } : item))} />{t("deviceServiceActive")}</label></div>
                        {row.service.description && <p>{row.service.description}</p>}
                        {row.is_assigned && <label className="device-service-settings">{t("deviceServiceSettings")}<textarea rows="3" spellCheck="false" value={row.settings_text} onChange={(event) => setServiceRows((current) => current.map((item, i) => i === index ? { ...item, settings_text: event.target.value } : item))} /></label>}
                    </article>)}</div>}
                    {actionError && <p className="settings-form-error" role="alert">{actionError}</p>}
                    <div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setServiceEditor(null)}>{t("cancel")}</button><button className="admin-modal-confirm" type="submit" disabled={saving || loadingServices}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t(saving ? "saving" : "save")}</button></div>
                </form>}
            </section></div>}
            {deleteTarget && <div className="admin-modal-backdrop" onMouseDown={(event) => { if (!saving && event.target === event.currentTarget) setDeleteTarget(null); }}><section className="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="attendance-device-delete-title"><span className="admin-modal-icon" aria-hidden="true">!</span><h2 id="attendance-device-delete-title">{t("confirmDelete")}</h2><p>{t("attendanceDeviceArchiveConfirm", { name: deleteTarget.name })}</p>{actionError && <p className="settings-form-error" role="alert">{actionError}</p>}<div className="admin-modal-actions"><button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => setDeleteTarget(null)}>{t("cancel")}</button><button className="settings-delete-confirm" type="button" disabled={saving} onClick={archiveDevice}>{saving && <span className="admin-spinner" aria-hidden="true" />}{t("delete")}</button></div></section></div>}
        </div>
    );
}
