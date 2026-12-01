import { useEffect, useMemo, useState } from "react";
import { Navigate, Route, Routes } from "react-router-dom";
import { AppContext, AuthContext } from "./app/contexts.jsx";
import { api, tokenKey } from "./api/client.js";
import ProtectedLayout from "./layout/ProtectedLayout.jsx";
import ChangePasswordPage from "./pages/ChangePasswordPage.jsx";
import DashboardPage from "./pages/DashboardPage.jsx";
import LoginPage from "./pages/LoginPage.jsx";
import LogoutPage from "./pages/LogoutPage.jsx";
import PayrollRunPage from "./pages/PayrollRunPage.jsx";
import PayslipPage from "./pages/PayslipPage.jsx";
import ProfilePage from "./pages/ProfilePage.jsx";
import ResourcePage from "./pages/ResourcePage.jsx";

export default function PeopleHub() {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);
    const [toasts, setToasts] = useState([]);
    const notify = (message, kind = "success") => {
        const id = `${Date.now()}-${Math.random()}`;
        setToasts((items) => [...items, { id, message, kind }]);
        window.setTimeout(
            () => setToasts((items) => items.filter((item) => item.id !== id)),
            4200,
        );
    };

    useEffect(() => {
        if (!localStorage.getItem(tokenKey)) {
            setLoading(false);
            return;
        }
        api("/me")
            .then((data) => setUser(data.user))
            .catch(() => localStorage.removeItem(tokenKey))
            .finally(() => setLoading(false));
    }, []);

    useEffect(() => {
        const clearExpiredSession = () => setUser(null);
        window.addEventListener("peoplehub:unauthorized", clearExpiredSession);
        return () =>
            window.removeEventListener(
                "peoplehub:unauthorized",
                clearExpiredSession,
            );
    }, []);

    const auth = useMemo(
        () => ({
            user,
            async login(username, password) {
                const data = await api("/login", {
                    method: "POST",
                    body: JSON.stringify({ username, password }),
                });
                localStorage.setItem(tokenKey, data.token);
                setUser(data.user);
                return data;
            },
            async logout() {
                try {
                    await api("/logout", { method: "POST" });
                } catch {
                    /* local token is still cleared */
                }
                localStorage.removeItem(tokenKey);
                setUser(null);
            },
            setUser,
        }),
        [user],
    );

    return (
        <AuthContext.Provider value={auth}>
            <AppContext.Provider value={{ notify }}>
                {loading ? (
                    <div className="app-loading">
                        <span className="spinner" /> Loading PeopleHub…
                    </div>
                ) : (
                    <Routes>
                        <Route
                            path="/login"
                            element={
                                user ? (
                                    <Navigate
                                        to={
                                            user.MustChangePassword
                                                ? "/change-password"
                                                : "/"
                                        }
                                        replace
                                    />
                                ) : (
                                    <LoginPage />
                                )
                            }
                        />
                        <Route path="/logout" element={<LogoutPage />} />
                        <Route
                            path="/change-password"
                            element={
                                user ? (
                                    <ChangePasswordPage />
                                ) : (
                                    <Navigate to="/login" replace />
                                )
                            }
                        />
                        <Route
                            element={
                                user ? (
                                    <ProtectedLayout />
                                ) : (
                                    <Navigate to="/login" replace />
                                )
                            }
                        >
                            <Route index element={<DashboardPage />} />
                            <Route
                                path="employees"
                                element={<ResourcePage kind="employees" />}
                            />
                            <Route
                                path="attendance"
                                element={<ResourcePage kind="attendance" />}
                            />
                            <Route
                                path="leaves"
                                element={<ResourcePage kind="leaves" />}
                            />
                            <Route
                                path="payroll"
                                element={<ResourcePage kind="payroll" />}
                            />
                            <Route
                                path="payroll/run/:id"
                                element={<PayrollRunPage />}
                            />
                            <Route
                                path="payslip"
                                element={<ResourcePage kind="payslips" />}
                            />
                            <Route
                                path="payslip/:id"
                                element={<PayslipPage />}
                            />
                            <Route
                                path="audit-logs"
                                element={<ResourcePage kind="audit" />}
                            />
                            <Route
                                path="users"
                                element={<ResourcePage kind="users" />}
                            />
                            <Route path="profile" element={<ProfilePage />} />
                            <Route
                                path="team"
                                element={<ResourcePage kind="team" />}
                            />
                            <Route
                                path="*"
                                element={<Navigate to="/" replace />}
                            />
                        </Route>
                    </Routes>
                )}
                <div
                    className="toast-stack"
                    aria-live="polite"
                    aria-atomic="false"
                >
                    {toasts.map((toast) => (
                        <div
                            key={toast.id}
                            className={`toast toast-${toast.kind}`}
                            role="status"
                        >
                            {toast.message}
                        </div>
                    ))}
                </div>
            </AppContext.Provider>
        </AuthContext.Provider>
    );
}
