import { useEffect, useRef, useState } from "react";
import { Link } from "react-router-dom";
import { useAuth } from "../app/contexts.jsx";

export default function LogoutPage() {
    const { user, logout } = useAuth();
    const started = useRef(false);
    const [complete, setComplete] = useState(!user);

    useEffect(() => {
        if (!user || started.current) return;
        started.current = true;
        logout().finally(() => setComplete(true));
    }, [user, logout]);

    return (
        <main className="login-screen">
            <section
                className="login-card"
                aria-live="polite"
                aria-labelledby="logout-title"
            >
                <div className="brand-mark">PH</div>
                <p className="eyebrow">
                    {complete ? "SESSION ENDED" : "SIGNING OUT"}
                </p>
                <h1 id="logout-title">
                    {complete ? "You’re signed out" : "Ending your session…"}
                </h1>
                <p className="muted">
                    {complete
                        ? "Your PeopleHub session has been closed."
                        : "We’re securely closing your PeopleHub session."}
                </p>
                {complete ? (
                    <Link
                        className="button button-primary button-full"
                        to="/login"
                    >
                        Return to sign in
                    </Link>
                ) : (
                    <div className="app-loading">
                        <span className="spinner" /> Please wait
                    </div>
                )}
            </section>
        </main>
    );
}
