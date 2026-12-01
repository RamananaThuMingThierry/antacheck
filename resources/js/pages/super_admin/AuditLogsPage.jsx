import { useEffect, useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const emptyFilters = { search: "", from: "", to: "" };

function formatDate(value, language) {
    if (!value) return "—";

    return new Intl.DateTimeFormat(language === "fr" ? "fr-FR" : "en-US", {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(new Date(value));
}

function formatAction(action) {
    return (action || "—").replaceAll("_", " ").toLowerCase();
}

function DetailValue({ label, value }) {
    if (value === null || value === undefined || value === "") return null;
    const formatted = typeof value === "object" ? JSON.stringify(value, null, 2) : String(value);

    return (
        <div className="audit-detail-item">
            <dt>{label}</dt>
            <dd><pre>{formatted}</pre></dd>
        </div>
    );
}

export function AuditLogsPage() {
    const { language, t } = useLanguage();
    const [filters, setFilters] = useState(emptyFilters);
    const [query, setQuery] = useState({ ...emptyFilters, page: 1, perPage: 10 });
    const [logs, setLogs] = useState([]);
    const [pagination, setPagination] = useState({ currentPage: 1, lastPage: 1, total: 0 });
    const [selectedLog, setSelectedLog] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(false);
    const [filterModalOpen, setFilterModalOpen] = useState(false);

    useEffect(() => {
        if (!filterModalOpen) return undefined;

        const closeOnEscape = (event) => {
            if (event.key === "Escape") setFilterModalOpen(false);
        };

        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [filterModalOpen]);

    useEffect(() => {
        if (!selectedLog) return undefined;

        const closeOnEscape = (event) => {
            if (event.key === "Escape") setSelectedLog(null);
        };

        window.addEventListener("keydown", closeOnEscape);
        return () => window.removeEventListener("keydown", closeOnEscape);
    }, [selectedLog]);

    useEffect(() => {
        const controller = new AbortController();
        const params = new URLSearchParams({ page: String(query.page), per_page: String(query.perPage) });
        ["search", "from", "to"].forEach((key) => {
            if (query[key]) params.set(key, query[key]);
        });

        setLoading(true);
        setError(false);

        fetch(`/super-admin/audit-logs/data?${params}`, {
            headers: { Accept: "application/json" },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error("Audit log request failed");
                return response.json();
            })
            .then((result) => {
                setLogs(result.data ?? []);
                setPagination({
                    currentPage: result.current_page ?? 1,
                    lastPage: result.last_page ?? 1,
                    total: result.total ?? 0,
                });
            })
            .catch((requestError) => {
                if (requestError.name !== "AbortError") setError(true);
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });

        return () => controller.abort();
    }, [query]);

    function applyFilters(event) {
        event.preventDefault();
        setSelectedLog(null);
        setQuery({ ...filters, page: 1, perPage: query.perPage });
        setFilterModalOpen(false);
    }

    function resetFilters() {
        setFilters(emptyFilters);
        setQuery({ ...emptyFilters, page: 1, perPage: 10 });
        setSelectedLog(null);
    }

    const dateLanguage = language === "fr" ? "fr-FR" : "en-US";

    return (
        <div className="audit-logs-page">
            <div className="admin-page-heading">
                <div>
                    <h1>{t("auditLogsTitle")}</h1>
                    <p>{t("auditLogsIntro")}</p>
                </div>
                <button className="audit-open-filter" type="button" onClick={() => setFilterModalOpen(true)}>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="M4 7h16M7 12h10m-7 5h4" /><circle cx="8" cy="7" r="2" fill="currentColor" stroke="none" /><circle cx="15" cy="12" r="2" fill="currentColor" stroke="none" /><circle cx="11" cy="17" r="2" fill="currentColor" stroke="none" /></svg>
                    {t("openFilters")}
                </button>
            </div>

            <section className="audit-table-card" aria-label={t("auditLogsTitle")}>
                <div className="audit-table-toolbar">
                        <label className="audit-page-size"><span>{t("rowsPerPage")}</span>
                    <select value={query.perPage} onChange={(event) => setQuery({ ...query, perPage: Number(event.target.value), page: 1 })}>
                            {[10, 20, 50, 100].map((size) => <option value={size} key={size}>{size}</option>)}
                        </select>
                    </label>
                    <form className="audit-table-search" onSubmit={applyFilters}>
                        <label className="audit-search-field">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
                            <span className="sr-only">{t("searchAuditLogs")}</span>
                            <input
                                type="search"
                                value={filters.search}
                                onChange={(event) => {
                                    const search = event.target.value;
                                    setFilters((current) => ({ ...current, search }));
                                    setQuery((current) => ({ ...current, search, page: 1 }));
                                    setSelectedLog(null);
                                }}
                                placeholder={t("searchAuditLogs")}
                            />
                        </label>
                    </form>
               
                    <button className="audit-filter-reset audit-table-reset" type="button" onClick={resetFilters}>{t("resetFilters")}</button>
                </div>

                {error ? (
                    <div className="audit-state audit-error" role="alert">
                        <strong>{t("auditLoadError")}</strong>
                        <button type="button" onClick={() => setQuery({ ...query })}>{t("retry")}</button>
                    </div>
                ) : loading ? (
                    <div className="audit-state" role="status">{t("loadingAuditLogs")}</div>
                ) : logs.length === 0 ? (
                    <div className="audit-state audit-empty">
                        <span className="audit-empty-icon" aria-hidden="true">⌕</span>
                        <strong>{t("noAuditLogs")}</strong>
                        <p>{t("noAuditLogsHint")}</p>
                    </div>
                ) : (
                    <>
                        <div className="audit-table-scroll">
                            <table className="audit-table">
                                <thead>
                                    <tr>
                                        <th scope="col">{t("dateColumn")}</th>
                                        <th scope="col">{t("actionColumn")}</th>
                                        <th scope="col">{t("actorColumn")}</th>
                                        <th scope="col">{t("entityColumn")}</th>
                                        <th scope="col">{t("organizationColumn")}</th>
                                        <th scope="col"><span className="sr-only">{t("detailsColumn")}</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {logs.map((log) => {
                                        const logKey = log.uuid ?? log.id;
                                        const entityName = log.entity_type?.split("\\").pop() ?? "—";

                                        return (
                                            <AuditLogRow
                                                key={logKey}
                                                log={log}
                                                entityName={entityName}
                                                language={dateLanguage}
                                                t={t}
                                                onOpen={() => setSelectedLog(log)}
                                            />
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                        <footer className="audit-pagination">
                            <span>{t("showingRows")} {((pagination.currentPage - 1) * query.perPage) + 1}–{Math.min(pagination.currentPage * query.perPage, pagination.total)} {t("of")} {pagination.total}</span>
                            <div>
                                <button type="button" aria-label={t("previousPage")} disabled={pagination.currentPage <= 1} onClick={() => setQuery({ ...query, page: pagination.currentPage - 1 })}>
                                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m12.5 4.5-5 5.5 5 5.5" /></svg>
                                    <span>{t("previousPage")}</span>
                                </button>
                                <button type="button" aria-label={t("nextPage")} disabled={pagination.currentPage >= pagination.lastPage} onClick={() => setQuery({ ...query, page: pagination.currentPage + 1 })}>
                                    <span>{t("nextPage")}</span>
                                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="m7.5 4.5 5 5.5-5 5.5" /></svg>
                                </button>
                            </div>
                        </footer>
                    </>
                )}
            </section>

            {filterModalOpen && (
                <div className="admin-modal-backdrop audit-filter-backdrop" onMouseDown={(event) => {
                    if (event.target === event.currentTarget) setFilterModalOpen(false);
                }}>
                    <section className="audit-filter-modal" role="dialog" aria-modal="true" aria-labelledby="audit-filter-title">
                        <div className="audit-filter-modal-heading">
                            <div><p className="admin-eyebrow">{t("auditLogs")}</p><h2 id="audit-filter-title">{t("filterModalTitle")}</h2></div>
                            <button className="audit-filter-close" type="button" aria-label={t("closeFilterModal")} onClick={() => setFilterModalOpen(false)}>×</button>
                        </div>
                        <form className="audit-filter-modal-form" onSubmit={applyFilters}>
                            <div className="audit-filter-dates">
                                <label className="audit-date-field"><span>{t("fromDate")}</span><input type="date" value={filters.from} max={filters.to || undefined} onChange={(event) => setFilters({ ...filters, from: event.target.value })} /></label>
                                <label className="audit-date-field"><span>{t("toDate")}</span><input type="date" value={filters.to} min={filters.from || undefined} onChange={(event) => setFilters({ ...filters, to: event.target.value })} /></label>
                            </div>
                            <div className="audit-filter-modal-actions">
                                <button className="audit-filter-reset" type="button" onClick={() => { resetFilters(); setFilterModalOpen(false); }}>{t("resetFilters")}</button>
                                <button className="audit-filter-submit" type="submit">{t("filter")}</button>
                            </div>
                        </form>
                    </section>
                </div>
            )}

            {selectedLog && (
                <div className="admin-modal-backdrop audit-detail-backdrop" onMouseDown={(event) => {
                    if (event.target === event.currentTarget) setSelectedLog(null);
                }}>
                    <section className="audit-detail-modal" role="dialog" aria-modal="true" aria-labelledby="audit-detail-title">
                        <div className="audit-filter-modal-heading">
                            <div>
                                <p className="admin-eyebrow">{t("auditLogsTitle")}</p>
                                <h2 id="audit-detail-title">{t("auditDetailsTitle")}</h2>
                            </div>
                            <button className="audit-filter-close" type="button" aria-label={t("closeAuditDetails")} onClick={() => setSelectedLog(null)}>×</button>
                        </div>
                        <dl className="audit-detail-grid">
                            <DetailValue label={t("auditActionLabel")} value={selectedLog.action} />
                            <DetailValue label={t("performedAtLabel")} value={formatDate(selectedLog.performed_at, dateLanguage)} />
                            <DetailValue label={t("actorColumn")} value={selectedLog.user?.pseudo ?? t("systemActor")} />
                            <DetailValue label={t("actorEmailLabel")} value={selectedLog.user?.email} />
                            <DetailValue label={t("entityTypeLabel")} value={selectedLog.entity_type} />
                            <DetailValue label={t("entityIdLabel")} value={selectedLog.entity_uuid} />
                            <DetailValue label={t("organizationLabel")} value={selectedLog.organization?.name} />
                            <DetailValue label={t("ipAddressLabel")} value={selectedLog.ip_address} />
                            <DetailValue label={t("userAgentLabel")} value={selectedLog.user_agent} />
                            <DetailValue label={t("metadataLabel")} value={selectedLog.metadata} />
                            <DetailValue label={t("oldValuesLabel")} value={selectedLog.old_values} />
                            <DetailValue label={t("newValuesLabel")} value={selectedLog.new_values} />
                        </dl>
                    </section>
                </div>
            )}
        </div>
    );
}

function AuditLogRow({ log, entityName, language, t, onOpen }) {
    return (
        <tr>
            <td className="audit-date-cell">{formatDate(log.performed_at, language)}</td>
            <td><span className="audit-action-badge">{formatAction(log.action)}</span></td>
            <td><strong className="audit-primary-cell">{log.user?.pseudo ?? log.user?.email ?? t("systemActor")}</strong><small className="audit-secondary-cell">{log.user?.email ?? ""}</small></td>
            <td><strong className="audit-primary-cell">{entityName}</strong><small className="audit-secondary-cell audit-uuid">{log.entity_uuid ?? "—"}</small></td>
            <td>{log.organization?.name ?? "—"}</td>
            <td><button className="audit-detail-toggle" type="button" aria-haspopup="dialog" onClick={onOpen}>{t("viewDetails")}</button></td>
        </tr>
    );
}
