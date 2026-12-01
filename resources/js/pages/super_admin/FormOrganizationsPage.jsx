import { useEffect, useState } from "react";
import { Link, useLoaderData, useNavigate, useRevalidator } from "react-router-dom";
import { useLanguage } from "../../hooks/useLanguage";

const organizationsUrl = "/super-admin/organizations";
const defaults = { country: "MG", timezone: "Indian/Antananarivo", currency: "MGA", status: "PENDING" };
const fieldGroups = [
    {
        title: "organizationIdentity",
        fields: [
            { name: "name", label: "organizationName", required: true, maxLength: 150 },
            { name: "code", label: "organizationCode", required: true, maxLength: 50 },
            { name: "legal_name", label: "organizationLegalName", maxLength: 255 },
            { name: "slug", label: "organizationSlug", maxLength: 255 },
            { name: "nif", label: "NIF", maxLength: 50 },
            { name: "stat", label: "STAT", maxLength: 50 },
            { name: "rcs", label: "RCS", maxLength: 50 },
            { name: "status", label: "status", required: true },
        ],
    },
    {
        title: "organizationContact",
        fields: [
            { name: "email", label: "email", type: "email", maxLength: 255 },
            { name: "phone", label: "organizationPhone", type: "tel", maxLength: 30 },
            { name: "secondary_phone", label: "organizationSecondaryPhone", type: "tel", maxLength: 30 },
            { name: "website", label: "organizationWebsite", type: "url", maxLength: 255 },
            { name: "city", label: "organizationCity", maxLength: 100 },
            { name: "country", label: "organizationCountry", required: true, maxLength: 2 },
            { name: "address", label: "organizationAddress", maxLength: 5000 },
        ],
    },
    {
        title: "organizationRegionalSettings",
        fields: [
            { name: "timezone", label: "platform_timezone", required: true, maxLength: 255 },
            { name: "currency", label: "priceCurrency", required: true, maxLength: 3 },
        ],
    },
];

export async function loadOrganizationForm({ request }) {
    try {
        const response = await fetch(new URL(request.url).pathname, {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
            signal: request.signal,
        });

        return response.ok ? await response.json() : null;
    } catch {
        return null;
    }
}

export function FormOrganizationsPage() {
    const { t } = useLanguage();
    const details = useLoaderData();
    const revalidator = useRevalidator();

    if (!details) {
        return (
            <div className="settings-page">
                <Link className="audit-filter-reset inline-block" to={organizationsUrl}>{t("backToOrganizations")}</Link>
                <div className="settings-state settings-error" role="alert">
                    <p>{t("organizationFormLoadError")}</p>
                    <button type="button" disabled={revalidator.state !== "idle"} onClick={() => revalidator.revalidate()}>{t("retry")}</button>
                </div>
            </div>
        );
    }

    return <OrganizationForm key={details.data?.id ?? "create"} organization={details.data} statuses={details.statuses} />;
}

function OrganizationForm({ organization, statuses }) {
    const { t } = useLanguage();
    const navigate = useNavigate();
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});
    const [saveError, setSaveError] = useState(false);
    const [logoFile, setLogoFile] = useState(null);
    const [previewUrl, setPreviewUrl] = useState(null);
    const title = t(organization ? "editOrganization" : "createOrganization");

    useEffect(() => {
        if (!logoFile) {
            setPreviewUrl(null);
            return;
        }

        const url = URL.createObjectURL(logoFile);
        setPreviewUrl(url);
        return () => URL.revokeObjectURL(url);
    }, [logoFile]);

    async function save(event) {
        event.preventDefault();
        if (saving) return;

        const data = new FormData();
        for (const [name, value] of new FormData(event.currentTarget)) {
            if (value instanceof File) {
                if (value.name) data.append(name, value);
                continue;
            }

            const text = value.trim();
            if (!organization || text !== String(organization[name] ?? "")) data.append(name, text);
        }

        if (organization) data.set("_method", "PATCH");

        setSaving(true);
        setErrors({});
        setSaveError(false);

        try {
            const response = await fetch(organization ? `${organizationsUrl}/${organization.id}` : organizationsUrl, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                },
                body: data,
            });

            if (response.status === 422) {
                const result = await response.json();
                setErrors(result.errors ?? {});
                setSaveError(true);
                return;
            }

            if (!response.ok) throw new Error("Save failed");

            navigate(organizationsUrl, {
                replace: true,
                state: { organizationNotice: organization ? "organizationUpdated" : "organizationCreated" },
            });
        } catch {
            setSaveError(true);
        } finally {
            setSaving(false);
        }
    }

    const logoUrl = previewUrl ?? organization?.logo_url;

    return (
        <div className="settings-page">
            <div className="admin-page-heading">
                <div>
                    <Link className="audit-filter-reset mb-3 inline-block" to={organizationsUrl}>{t("backToOrganizations")}</Link>
                    <h1>{title}</h1>
                </div>
            </div>

            <form className="settings-editor-form settings-card p-4 sm:p-6" onSubmit={save} encType="multipart/form-data" noValidate>
                <fieldset className="grid gap-3 border-b border-[#edf0ee] pb-4" disabled={saving}>
                    <legend className="mb-2 text-sm font-semibold text-[#26342c]">{t("organizationLogo")}</legend>
                    {logoUrl && (
                        <img className="size-20 rounded-xl border border-[#e8ede9] bg-white object-contain" src={logoUrl} alt={t("organizationLogo")} />
                    )}
                    <label className="grid max-w-md gap-1.5 text-xs font-semibold text-[#526057]">
                        {t(organization?.logo_url ? "replaceOrganizationLogo" : "uploadOrganizationLogo")}
                        <input
                            name="logo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            aria-invalid={Boolean(errors.logo)}
                            aria-describedby={errors.logo ? "organization-logo-help organization-logo-error" : "organization-logo-help"}
                            onChange={(event) => setLogoFile(event.currentTarget.files[0] ?? null)}
                        />
                    </label>
                    <p className="text-xs text-[#526057]" id="organization-logo-help">{t("organizationLogoHelp")}</p>
                    {errors.logo && <p className="settings-form-error" id="organization-logo-error">{errors.logo[0]}</p>}
                </fieldset>

                {fieldGroups.map(({ title, fields }) => (
                    <fieldset key={title} className="grid min-w-0 gap-3 border-b border-[#edf0ee] pb-4 sm:grid-cols-2 lg:grid-cols-3" disabled={saving}>
                        <legend className="mb-2 pr-2 text-sm font-semibold text-[#26342c]">{t(title)}</legend>
                        {fields.map(({ name, label, type = "text", required, maxLength }) => {
                            const value = organization ? (organization[name] ?? "") : (defaults[name] ?? "");
                            const error = errors[name]?.[0];
                            const errorId = error ? `organization-error-${name}` : undefined;
                            const accessibleProps = { "aria-invalid": Boolean(error), "aria-describedby": errorId };
                            return (
                                <label key={name} className={`grid min-w-0 content-start gap-1.5 text-xs font-semibold text-[#526057]${name === "address" ? " sm:col-span-2" : ""}`}>
                                    {t(label)}
                                    {name === "status" ? (
                                        <select name={name} defaultValue={value} required {...accessibleProps}>
                                            {value && !statuses.includes(value) && <option value={value}>{value}</option>}
                                            {statuses.map((status) => <option key={status} value={status}>{t(`organizationStatus_${status}`)}</option>)}
                                        </select>
                                    ) : name === "address" ? (
                                        <textarea name={name} defaultValue={value} rows={2} maxLength={maxLength} {...accessibleProps} />
                                    ) : (
                                        <input
                                            name={name}
                                            type={type}
                                            defaultValue={value}
                                            required={required || (name === "slug" && Boolean(organization))}
                                            maxLength={maxLength}
                                            placeholder={name === "slug" && !organization ? t("organizationSlugPlaceholder") : undefined}
                                            {...accessibleProps}
                                        />
                                    )}
                                    {error && <span className="settings-form-error" id={errorId}>{error}</span>}
                                </label>
                            );
                        })}
                    </fieldset>
                ))}

                {saveError && <p className="settings-form-error" role="alert">{t("organizationSaveError")}</p>}
                <div className="admin-modal-actions">
                    <button className="admin-modal-cancel" type="button" disabled={saving} onClick={() => navigate(organizationsUrl)}>{t("cancel")}</button>
                    <button className="admin-modal-confirm" type="submit" disabled={saving}>{t(saving ? "saving" : "save")}</button>
                </div>
            </form>
        </div>
    );
}
