import { useState } from "react";
import { useLanguage } from "../../hooks/useLanguage";

const responseErrors = {
    419: "sessionExpired",
    422: "invalidCredentials",
    429: "tooManyAttempts",
};

export function LoginPage() {
    const { language, setLanguage, t } = useLanguage();
    const [passwordVisible, setPasswordVisible] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState("");

    async function handleSubmit(event) {
        event.preventDefault();

        if (submitting) {
            return;
        }

        const form = event.currentTarget;
        const email = form.elements.namedItem("email");
        const password = form.elements.namedItem("password");

        if (!email.validity.valid) {
            setError("emailRequired");
            email.focus();
            return;
        }

        if (!password.validity.valid) {
            setError("passwordRequired");
            password.focus();
            return;
        }

        setError("");
        setSubmitting(true);

        try {
            const response = await fetch(form.action, {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ email: email.value, password: password.value }),
            });

            if (response.ok) {
                const { redirect } = await response.json();
                window.location.replace(redirect);
                return;
            }

            setError(responseErrors[response.status] ?? "loginError");
        } catch {
            setError("loginError");
        }

        setSubmitting(false);
    }

    return (
        <main className="login-page">
            <header className="login-header">
                <div className="auth-brand">
                    <img src="/assets/logo/logo.png" width="40" height="40" alt="" />
                    <span>AntaCheck</span>
                </div>

                <div className="language-switch" role="group" aria-label={t("language")}>
                    <button type="button" lang="fr" aria-label="Français" aria-pressed={language === "fr"} onClick={() => setLanguage("fr")}>
                        FR
                    </button>
                    <button type="button" lang="en" aria-label="English" aria-pressed={language === "en"} onClick={() => setLanguage("en")}>
                        EN
                    </button>
                </div>
            </header>

            <aside className="login-photo">
                <img className="login-photo-image" src="/attendance-login.jpg" alt="" />
                <p>{t("attendance")}</p>
            </aside>

            <section className="login-body" aria-labelledby="login-heading">
                <div className="login-content">
                    <h1 id="login-heading">{t("login")}</h1>
                    <p className="login-intro">{t("loginIntro")}</p>

                    <form className="login-form" method="post" action="/login" onSubmit={handleSubmit} noValidate>
                        <div className="login-field">
                            <label htmlFor="email">{t("email")}</label>
                            <input
                                className="login-input"
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="username"
                                placeholder={t("emailExample")}
                                maxLength={255}
                                aria-invalid={error === "emailRequired"}
                                aria-describedby={error === "emailRequired" ? "login-error" : undefined}
                                onChange={() => setError("")}
                                required
                            />
                            {error === "emailRequired" && <p id="login-error" className="login-field-error" role="alert">{t(error)}</p>}
                        </div>

                        <div className="login-field">
                            <label htmlFor="password">{t("password")}</label>
                            <div className="login-password">
                                <input
                                    className="login-input"
                                    id="password"
                                    name="password"
                                    type={passwordVisible ? "text" : "password"}
                                    autoComplete="current-password"
                                    aria-invalid={error === "passwordRequired"}
                                    aria-describedby={error === "passwordRequired" ? "login-error" : undefined}
                                    onChange={() => setError("")}
                                    required
                                />
                                <button
                                    type="button"
                                    onClick={() => setPasswordVisible(!passwordVisible)}
                                    aria-label={t(passwordVisible ? "hidePassword" : "showPassword")}
                                    aria-pressed={passwordVisible}
                                    aria-controls="password"
                                >
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
                                        {passwordVisible ? (
                                            <>
                                                <path d="M3 3l18 18" />
                                                <path d="M10.6 10.6a2 2 0 002.8 2.8" />
                                                <path d="M9.9 5.2A10.8 10.8 0 0112 5c5 0 8.5 4.5 9.5 7-.4 1-1.2 2.1-2.3 3.1" />
                                                <path d="M6.2 6.2C3.9 7.7 2.7 10 2.5 12c.5 1.3 1.7 3 3.5 4.3A10 10 0 0012 19c1.1 0 2.1-.2 3-.5" />
                                            </>
                                        ) : (
                                            <>
                                                <path d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </>
                                        )}
                                    </svg>
                                </button>
                            </div>
                            {error === "passwordRequired" && <p id="login-error" className="login-field-error" role="alert">{t(error)}</p>}
                        </div>

                        {error && error !== "emailRequired" && error !== "passwordRequired" && <p id="login-error" className="login-error" role="alert">{t(error)}</p>}

                        <button className="login-submit" type="submit" disabled={submitting}>
                            {t(submitting ? "signingIn" : "signIn")}
                            <span aria-hidden="true">→</span>
                        </button>
                    </form>
                </div>
            </section>
        </main>
    );
}
