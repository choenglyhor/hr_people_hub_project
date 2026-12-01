import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../app/contexts.jsx";
import { Field } from "../components/Common.jsx";

export default function LoginPage() {
    const { login } = useAuth();
    const navigate = useNavigate();
    const [username, setUsername] = useState("");
    const [password, setPassword] = useState("");
    const [error, setError] = useState("");
    const [busy, setBusy] = useState(false);
    async function submit(event) {
        event.preventDefault();
        setError("");
        setBusy(true);
        try {
            const result = await login(username, password);
            if (result.must_change_password)
                navigate("/change-password", { replace: true });
            else navigate("/", { replace: true });
        } catch (failure) {
            setError(failure.message);
        } finally {
            setBusy(false);
        }
    }
    return (
        <main className="login-screen">
            <section className="login-card" aria-labelledby="login-title">
                <div className="brand-mark">PH</div>
                <p className="eyebrow">PEOPLE OPERATIONS</p>
                <h1 id="login-title">Welcome to PeopleHub</h1>
                <p className="muted">Sign in to manage your work and people.</p>
                {error && (
                    <div className="alert alert-error" role="alert">
                        {error}
                    </div>
                )}
                <form onSubmit={submit} className="stack-form">
                    <Field
                        label="Username"
                        name="username"
                        autoComplete="username"
                        value={username}
                        onChange={setUsername}
                        required
                        autoFocus
                    />
                    <Field
                        label="Password"
                        name="password"
                        type="password"
                        autoComplete="current-password"
                        value={password}
                        onChange={setPassword}
                        required
                    />
                    <button
                        className="button button-primary button-full"
                        disabled={busy}
                    >
                        {busy ? "Signing in…" : "Sign in"}
                    </button>
                </form>
                <p className="login-note">
                    Demo accounts are listed in the project README.
                </p>
            </section>
        </main>
    );
}
