import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useApp, useAuth } from "../app/contexts.jsx";
import { api } from "../api/client.js";
import { Field } from "../components/Common.jsx";

export default function ChangePasswordPage() {
    const { user, setUser, logout } = useAuth();
    const { notify } = useApp();
    const navigate = useNavigate();
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    async function submit(event) {
        event.preventDefault();
        setBusy(true);
        setError("");
        const values = Object.fromEntries(new FormData(event.currentTarget));
        try {
            await api("/password", {
                method: "POST",
                body: JSON.stringify({
                    current_password: values.current_password,
                    password: values.password,
                    password_confirmation: values.password_confirmation,
                }),
            });
            setUser({ ...user, MustChangePassword: false });
            notify("Your password has been changed.");
            navigate("/", { replace: true });
        } catch (failure) {
            setError(failure.message);
        } finally {
            setBusy(false);
        }
    }
    return (
        <main className="login-screen">
            <section className="login-card password-card">
                <div className="brand-mark">PH</div>
                <p className="eyebrow">ACCOUNT SECURITY</p>
                <h1>Choose a new password</h1>
                <p className="muted">
                    Your first sign-in requires a password change. Use at least
                    12 characters.
                </p>
                {error && (
                    <div className="alert alert-error" role="alert">
                        {error}
                    </div>
                )}
                <form onSubmit={submit} className="stack-form">
                    <Field
                        label="Current password"
                        name="current_password"
                        type="password"
                        required
                        autoComplete="current-password"
                    />
                    <Field
                        label="New password"
                        name="password"
                        type="password"
                        required
                        autoComplete="new-password"
                        minLength="12"
                    />
                    <Field
                        label="Confirm new password"
                        name="password_confirmation"
                        type="password"
                        required
                        autoComplete="new-password"
                        minLength="12"
                    />
                    <button
                        className="button button-primary button-full"
                        disabled={busy}
                    >
                        {busy ? "Saving…" : "Update password"}
                    </button>
                    <button
                        type="button"
                        className="button button-quiet"
                        onClick={logout}
                    >
                        Sign out
                    </button>
                </form>
            </section>
        </main>
    );
}
