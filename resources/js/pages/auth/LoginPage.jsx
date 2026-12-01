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
                                required
                            />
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
                                    required
                                />
                                <button type="button" onClick={() => setPasswordVisible(!passwordVisible)} aria-controls="password">
                                    {t(passwordVisible ? "hidePassword" : "showPassword")}
                                </button>
                            </div>
                        </div>

                        {error && <p id="login-error" className="login-error" role="alert">{t(error)}</p>}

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
