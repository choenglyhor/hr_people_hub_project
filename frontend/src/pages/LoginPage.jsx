import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../app/contexts.jsx";

export default function LoginPage() {
    const { login } = useAuth();
    const navigate = useNavigate();
    const rememberedUsername = localStorage.getItem("peoplehub-remembered-username") || "";
    const [username, setUsername] = useState(rememberedUsername);
    const [password, setPassword] = useState("");
    const [remember, setRemember] = useState(Boolean(rememberedUsername));
    const [showPassword, setShowPassword] = useState(false);
    const [error, setError] = useState("");
    const [busy, setBusy] = useState(false);
    async function submit(event) {
        event.preventDefault();
        setError("");
        setBusy(true);
        try {
            if (remember) localStorage.setItem("peoplehub-remembered-username", username);
            else localStorage.removeItem("peoplehub-remembered-username");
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
            <div className="pointer-events-none fixed inset-0 -z-[1] bg-white/50 [clip-path:polygon(35%_10%,52%_36%,95%_14%,67%_48%,94%_92%,53%_67%,9%_83%,39%_55%)]" aria-hidden="true" />
            <div className="pointer-events-none fixed inset-0 -z-[1] bg-[#ccdbf03b] [clip-path:polygon(0_100%,43%_57%,56%_74%,100%_100%)]" aria-hidden="true" />
            <section className="login-card" aria-labelledby="login-title">
                <header className="login-brand">
                    <span className="login-brand-icon" aria-hidden="true"><svg viewBox="0 0 28 32"><circle cx="14" cy="5" r="4" fill="#4c94e8"/><path d="M7 13a7 7 0 0 1 14 0v2l-5 8h-4l-5-8z" fill="#2454a6"/><path d="m14 11 7 4-7 11-7-11z" fill="#438fe4"/><path d="m14 13 4 2-4 7-4-7z" fill="#f6a91c"/></svg></span>
                    <span>PeopleHub</span>
                </header>
                <div className="login-content">
                    <div className="login-illustration" aria-hidden="true">
                        <svg viewBox="0 0 280 225" role="presentation">
                            <rect x="83" y="20" width="123" height="91" rx="5" fill="#fff"/>
                            <path d="M95 39h56M95 49h75M95 59h48" stroke="#c8d8ed" strokeWidth="3" strokeLinecap="round"/>
                            <rect x="112" y="41" width="122" height="88" rx="6" fill="#4a91e5"/>
                            <circle cx="133" cy="62" r="9" fill="#e9f2ff"/>
                            <path d="M151 58h40M151 68h60M126 86h87M126 96h73" stroke="#d9eaff" strokeWidth="3" strokeLinecap="round"/>
                            <rect x="77" y="125" width="164" height="70" rx="6" fill="#eaf2fc" stroke="#81b6f0"/>
                            <circle cx="101" cy="148" r="9" fill="#fff"/>
                            <path d="M120 145h74M120 156h95M92 177h122" stroke="#fff" strokeWidth="3" strokeLinecap="round"/>
                            <path d="M35 128c0-14 9-24 21-24s21 10 21 24v16H35z" fill="#8cc3f4"/>
                            <circle cx="56" cy="122" r="13" fill="#5ba0e7"/>
                            <path d="M48 123h2m11 0h2M51 130q5 4 10 0" fill="none" stroke="#153c83" strokeWidth="1.7" strokeLinecap="round"/>
                            <path d="M42 143q14-10 28 0l6 35q-19 13-39 0z" fill="#062d79"/>
                            <path d="m42 151-12 17m38-17 17-13" stroke="#0b3b91" strokeWidth="8" strokeLinecap="round"/>
                            <path d="M49 177h8v32h-8zm11 0h8v32h-8z" fill="#438fe4"/>
                            <path d="M45 210h14m3 0h14" stroke="#476988" strokeWidth="2" strokeLinecap="round"/>
                            <path d="M55 94V71" stroke="#b5cae4" strokeWidth="2" strokeDasharray="3 4"/>
                            <circle cx="55" cy="65" r="12" fill="#fff"/>
                            <path d="M55 57a4 4 0 0 1 4 4v1a6 6 0 0 1 4 5l-8 10-8-10a6 6 0 0 1 4-5v-1a4 4 0 0 1 4-4" fill="#327bd1"/>
                            <path d="M36 115q-8 5-6 15m-2 2q0 4 4 4" fill="none" stroke="#265ca0" strokeWidth="2" strokeLinecap="round"/>
                        </svg>
                    </div>
                    <div className="login-form-panel">
                        <div className="login-heading"><h1 id="login-title">Login</h1><span /><span className="absolute top-[33px] left-0.5 h-[3px] w-[27px] rounded-full bg-[#f4ad23]" aria-hidden="true" /></div>
                        {error && <div className="alert alert-error" role="alert">{error}</div>}
                        <form onSubmit={submit} className="login-form">
                            <label className="login-input-wrap">
                                <span className="visually-hidden">Username</span>
                                <input name="username" type="text" placeholder="Username" autoComplete="username" value={username} onChange={(event) => setUsername(event.target.value)} required autoFocus />
                            </label>
                            <label className="login-input-wrap login-password-wrap">
                                <span className="visually-hidden">Password</span>
                                <input name="password" type={showPassword ? "text" : "password"} placeholder="Password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
                                <button type="button" className="password-visibility" aria-label={showPassword ? "Hide password" : "Show password"} onClick={() => setShowPassword((visible) => !visible)}>
                                    {showPassword ? <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3 21 21M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 5.2A10.8 10.8 0 0 1 12 5c5.2 0 8.8 5.2 9.5 6.4a1.1 1.1 0 0 1 0 1.2 16 16 0 0 1-3.2 3.8M6.2 6.2a16 16 0 0 0-3.7 5.2 1.1 1.1 0 0 0 0 1.2C3.2 13.8 6.8 19 12 19a10 10 0 0 0 3-.5" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round"/></svg> : <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" fill="none" stroke="currentColor" strokeWidth="1.7"/><circle cx="12" cy="12" r="2.5" fill="none" stroke="currentColor" strokeWidth="1.7"/></svg>}
                                </button>
                            </label>
                            <label className="login-remember"><input type="checkbox" checked={remember} onChange={(event) => setRemember(event.target.checked)} /><span>Remember</span></label>
                            <button className="button button-full login-submit" disabled={busy}>{busy ? "Signing in…" : "Login"}</button>
                        </form>
                    </div>
                </div>
            </section>
            <footer className="login-footer"><a href="https://westernuniversity.edu.kh/kh" target="_blank" rel="noreferrer">Western University</a><span>version 1.0</span><span>Copyright © 2026–2027&nbsp; HR and Payroll System</span></footer>
        </main>
    );
}
