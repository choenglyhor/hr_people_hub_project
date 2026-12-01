import { useEffect, useState } from "react";
import {
    Link,
    Navigate,
    NavLink,
    Outlet,
    useLocation,
    useNavigate,
} from "react-router-dom";
import { useApp, useAuth } from "../app/contexts.jsx";
import { api } from "../api/client.js";
import AvatarPicker, { UserAvatar } from "../components/AvatarPicker.jsx";

export const roleLinks = {
    Admin: [
        ["Dashboard", "/", "⌂"],
        ["Employees", "/employees", "♙"],
        ["Attendance", "/attendance", "◷"],
        ["Leaves", "/leaves", "▤"],
        ["Payroll", "/payroll", "$"],
        ["Audit Logs", "/audit-logs", "⌕"],
        ["Users & Roles", "/users", "♧"],
        ["My Profile", "/profile", "○"],
    ],
    HR: [
        ["Dashboard", "/", "⌂"],
        ["Employees", "/employees", "♙"],
        ["Attendance", "/attendance", "◷"],
        ["Leaves", "/leaves", "▤"],
        ["Payroll", "/payroll", "$"],
        ["Audit Logs", "/audit-logs", "⌕"],
        ["My Profile", "/profile", "○"],
    ],
    Manager: [
        ["Dashboard", "/", "⌂"],
        ["My Team", "/team", "♙"],
        ["Attendance", "/attendance", "◷"],
        ["Leaves", "/leaves", "▤"],
        ["Payslips", "/payslip", "$"],
        ["My Profile", "/profile", "○"],
    ],
    Staff: [
        ["Dashboard", "/", "⌂"],
        ["My Record", "/employees", "♙"],
        ["Attendance", "/attendance", "◷"],
        ["Leaves", "/leaves", "▤"],
        ["Payslips", "/payslip", "$"],
        ["My Profile", "/profile", "○"],
    ],
};

export default function ProtectedLayout() {
    const { user, setUser } = useAuth();
    const { notify } = useApp();
    const location = useLocation();
    const navigate = useNavigate();
    const [drawer, setDrawer] = useState(false);
    const [profileMenu, setProfileMenu] = useState(false);
    const [globalSearch, setGlobalSearch] = useState("");
    const displayName = user.employee?.FullName || user.Username;
    useEffect(() => {
        if (!profileMenu) return undefined;
        const closeMenu = (event) => {
            if (
                !event.target.closest(".profile-menu-wrap") &&
                !event.target.closest(".avatar-crop-backdrop")
            )
                setProfileMenu(false);
        };
        const closeOnEscape = (event) => {
            if (event.key === "Escape") setProfileMenu(false);
        };
        document.addEventListener("pointerdown", closeMenu);
        document.addEventListener("keydown", closeOnEscape);
        return () => {
            document.removeEventListener("pointerdown", closeMenu);
            document.removeEventListener("keydown", closeOnEscape);
        };
    }, [profileMenu]);
    if (user.MustChangePassword && location.pathname !== "/change-password")
        return <Navigate to="/change-password" replace />;
    const links = roleLinks[user.Role] || roleLinks.Staff;
    function signOut() {
        navigate("/logout");
    }
    async function uploadAvatar(file) {
        const body = new FormData();
        body.append("avatar", file, "profile.jpg");
        const data = await api("/profile/avatar", { method: "POST", body });
        setUser((current) => ({ ...current, AvatarUrl: data.user.AvatarUrl }));
        notify("Profile photo updated.");
    }
    return (
        <div className="app-shell">
            <button
                className="scrim"
                aria-label="Close navigation"
                hidden={!drawer}
                onClick={() => setDrawer(false)}
            />
            <aside
                className={`sidebar ${drawer ? "sidebar-open" : ""}`}
                aria-label="Main navigation"
            >
                <div className="sidebar-brand">
                    <div className="brand-mark brand-small">PH</div>
                    <div>
                        <strong>PeopleHub</strong>
                        <span>HR & Payroll</span>
                    </div>
                </div>
                <div className="sidebar-label">WORKSPACE</div>
                <nav className="nav-list">
                    {links.map(([label, href, icon]) => (
                        <NavLink
                            key={href}
                            to={href}
                            end={href === "/"}
                            onClick={() => setDrawer(false)}
                            className={({ isActive }) =>
                                `nav-link ${isActive ? "nav-active" : ""}`
                            }
                        >
                            <span className="nav-icon" aria-hidden="true">
                                {icon}
                            </span>
                            <span>{label}</span>
                        </NavLink>
                    ))}
                </nav>
                <div className="sidebar-footer">
                    <span className="status-dot" /> Secure workspace
                </div>
            </aside>
            <div className="main-column">
                <header className="topbar">
                    <button
                        className="icon-button menu-button"
                        aria-label="Open navigation"
                        onClick={() => setDrawer(true)}
                    >
                        ☰
                    </button>
                    <div className="topbar-context">
                        <span className="context-overline">
                            PEOPLE OPERATIONS
                        </span>
                        <span className="context-title">Workspace</span>
                    </div>
                    <form
                        className="global-search"
                        role="search"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const destination =
                                user.Role === "Manager"
                                    ? "/team"
                                    : "/employees";
                            navigate(
                                `${destination}?search=${encodeURIComponent(globalSearch.trim())}`,
                            );
                        }}
                    >
                        <span aria-hidden="true">⌕</span>
                        <input
                            aria-label="Search people"
                            placeholder="Search anything…"
                            value={globalSearch}
                            onChange={(event) =>
                                setGlobalSearch(event.target.value)
                            }
                        />
                    </form>
                    <div className="topbar-actions">
                        <button
                            className="icon-button notification-button"
                            aria-label="Open leave requests"
                            title="Leave requests"
                            onClick={() => navigate("/leaves")}
                        >
                            ♧<span className="notification-dot" />
                        </button>
                        <div className="profile-menu-wrap">
                            <button
                                className={`profile-trigger ${profileMenu ? "profile-trigger-open" : ""}`}
                                aria-expanded={profileMenu}
                                aria-haspopup="menu"
                                onClick={() => setProfileMenu((open) => !open)}
                            >
                                <UserAvatar
                                    name={displayName}
                                    src={user.AvatarUrl}
                                    className="avatar-header"
                                />
                                <div className="user-chip-copy">
                                    <strong>{displayName}</strong>
                                    <span>{user.Role}</span>
                                </div>
                                <span
                                    className="profile-chevron"
                                    aria-hidden="true"
                                >
                                    ⌄
                                </span>
                            </button>
                            {profileMenu && (
                                <>
                                    <div className="profile-menu" role="menu">
                                        <div className="profile-menu-identity">
                                            <UserAvatar
                                                name={displayName}
                                                src={user.AvatarUrl}
                                                className="avatar-large"
                                            />
                                            <div className="profile-menu-identity-copy">
                                                <strong>{displayName}</strong>
                                                <span>
                                                    {user.Email ||
                                                        user.Username}
                                                </span>
                                                <AvatarPicker
                                                    compact
                                                    onUpload={uploadAvatar}
                                                />
                                            </div>
                                        </div>
                                        <Link
                                            role="menuitem"
                                            to="/profile"
                                            onClick={() =>
                                                setProfileMenu(false)
                                            }
                                        >
                                            <span>♙</span>My Profile
                                        </Link>
                                        <div className="profile-menu-theme">
                                            <span>☾</span>
                                            <span>Dark Mode</span>
                                            <ThemeToggle compact />
                                        </div>
                                        <Link
                                            role="menuitem"
                                            to="/change-password"
                                            onClick={() =>
                                                setProfileMenu(false)
                                            }
                                        >
                                            <span>▣</span>Change Password
                                        </Link>
                                        <button
                                            className="profile-logout"
                                            role="menuitem"
                                            onClick={() => {
                                                setProfileMenu(false);
                                                signOut();
                                            }}
                                        >
                                            <span>↪</span>Logout
                                        </button>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                </header>
                <main className="page-content">
                    <Outlet />
                </main>
                <footer className="app-footer">
                    <span>PeopleHub</span>
                    <span>HR &amp; Payroll Portal</span>
                </footer>
            </div>
        </div>
    );
}

export function ThemeToggle({ compact = false } = {}) {
    const [theme, setTheme] = useState(
        document.documentElement.dataset.theme || "light",
    );
    function toggle() {
        const next = theme === "dark" ? "light" : "dark";
        document.documentElement.dataset.theme = next;
        localStorage.setItem("peoplehub-theme", next);
        setTheme(next);
    }
    return (
        <button
            className={`theme-button ${compact ? "theme-button-compact" : ""}`}
            onClick={toggle}
            role={compact ? "switch" : undefined}
            aria-checked={compact ? theme === "dark" : undefined}
            aria-label={`Switch to ${theme === "dark" ? "light" : "dark"} theme`}
            title="Toggle appearance"
        >
            <span aria-hidden="true">{theme === "dark" ? "☼" : "☾"}</span>
            {!compact && (
                <span className="theme-label">
                    {theme === "dark" ? "Light" : "Dark"}
                </span>
            )}
        </button>
    );
}
