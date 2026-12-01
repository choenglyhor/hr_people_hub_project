import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { useAuth } from "../app/contexts.jsx";
import { api } from "../api/client.js";
import { monthName, money } from "../components/Common.jsx";

export default function DashboardPage() {
    const { user } = useAuth();
    const [data, setData] = useState(null);
    const [error, setError] = useState("");
    const [recentLeaves, setRecentLeaves] = useState([]);
    const [leaveError, setLeaveError] = useState("");
    useEffect(() => {
        api("/dashboard")
            .then(setData)
            .catch((failure) => setError(failure.message));
        api("/leaves?page=1")
            .then((result) => setRecentLeaves((result.data || []).slice(0, 5)))
            .catch((failure) => setLeaveError(failure.message));
    }, []);
    const roleActions = {
        Admin: [
            ["Payroll", "/payroll"],
            ["Users & Roles", "/users"],
            ["Employee directory", "/employees"],
        ],
        HR: [
            ["Run payroll", "/payroll"],
            ["Review leave", "/leaves"],
            ["Employee directory", "/employees"],
        ],
        Manager: [
            ["Review team leave", "/leaves"],
            ["My team", "/team"],
            ["Team attendance", "/attendance"],
        ],
        Staff: [
            ["Request leave", "/leaves"],
            ["Clock attendance", "/attendance"],
            ["View payslips", "/payslip"],
        ],
    };
    const cards = data
        ? user.Role === "Admin" || user.Role === "HR"
            ? [
                  [
                      "Active employees",
                      data.employee_count,
                      "People in the directory",
                  ],
                  [
                      "Pending leave",
                      data.pending_leaves,
                      "Requests waiting for review",
                  ],
                  ["Departments", data.departments, "Organizational units"],
                  [
                      "Payroll run",
                      data.latest_run?.Status || "Not started",
                      data.latest_run
                          ? `${monthName(data.latest_run.PayMonth)} ${data.latest_run.PayYear}`
                          : "No payroll run yet",
                  ],
              ]
            : user.Role === "Manager"
              ? [
                    ["Team members", data.team_count, "Direct reports"],
                    [
                        "Pending leave",
                        data.pending_leaves,
                        "Team requests waiting",
                    ],
                ]
              : [
                    [
                        "Available leave",
                        `${data.leave_balance} days`,
                        "Current balance",
                    ],
                    ["Pending leave", data.pending_leaves, "Your requests"],
                    [
                        "Latest payslip",
                        data.latest_payslip
                            ? `${monthName(data.latest_payslip.PayMonth)} ${data.latest_payslip.PayYear}`
                            : "—",
                        data.latest_payslip
                            ? "Locked and ready to view"
                            : "No locked payslip yet",
                    ],
                ]
        : [];
    const dateRange = (leave) => {
        const format = (value) =>
            value
                ? new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
                      month: "short",
                      day: "numeric",
                  })
                : "—";
        return `${format(leave.StartDate)} – ${format(leave.EndDate)}`;
    };
    return (
        <div className="page-stack">
            <div className="welcome-banner">
                <div>
                    <p className="eyebrow">YOUR WORKSPACE</p>
                    <h1>
                        Good day,{" "}
                        {data?.greeting ||
                            user.employee?.FullName ||
                            user.Username}
                    </h1>
                    <p>Here’s what needs your attention.</p>
                </div>
                <span className="welcome-badge">{user.Role}</span>
            </div>
            {error && (
                <div className="alert alert-error" role="alert">
                    {error}
                </div>
            )}
            <div className="stat-grid">
                {cards.map(([title, value, note]) => (
                    <article className="stat-card" key={title}>
                        <span>{title}</span>
                        <strong>{value ?? "—"}</strong>
                        <small>{note}</small>
                    </article>
                ))}
            </div>
            {user.Role === "Staff" && data?.today_attendance && (
                <section className="card attendance-card">
                    <div>
                        <p className="eyebrow">TODAY</p>
                        <h2>Attendance recorded</h2>
                    </div>
                    <div className="attendance-times">
                        <span>
                            <small>Clock in</small>
                            <strong>
                                {data.today_attendance.CheckIn || "—"}
                            </strong>
                        </span>
                        <span>
                            <small>Clock out</small>
                            <strong>
                                {data.today_attendance.CheckOut ||
                                    "In progress"}
                            </strong>
                        </span>
                    </div>
                </section>
            )}
            {user.Role === "Admin" || user.Role === "HR" ? (
                <section className="card run-card">
                    <div>
                        <div>
                            <p className="eyebrow">PAYROLL</p>
                            <h2>
                                {data?.latest_run
                                    ? `${monthName(data.latest_run.PayMonth)} ${data.latest_run.PayYear}`
                                    : "No payroll run yet"}
                            </h2>
                            <p className="muted">
                                {data?.latest_run
                                    ? `${data.latest_run.Status} · ${money(data.latest_run.TotalNetPay)} net pay`
                                    : "Start with a draft monthly run."}
                            </p>
                        </div>
                        <Link className="button button-primary" to="/payroll">
                            Open payroll
                        </Link>
                    </div>
                </section>
            ) : null}
            <div className="dashboard-lower-grid">
                <section className="quick-actions">
                    <div className="section-heading">
                        <div>
                            <p className="eyebrow">QUICK LINKS</p>
                            <h2>Get things done</h2>
                        </div>
                    </div>
                    <div className="action-grid">
                        {(roleActions[user.Role] || roleActions.Staff).map(
                            ([label, href]) => (
                                <Link
                                    className="action-card"
                                    to={href}
                                    key={href}
                                >
                                    <span>{label}</span>
                                    <span aria-hidden="true">›</span>
                                </Link>
                            ),
                        )}
                    </div>
                </section>
                <section className="recent-leaves">
                    <div className="section-heading">
                        <div>
                            <p className="eyebrow">LEAVE MANAGEMENT</p>
                            <h2>Recent leave requests</h2>
                        </div>
                        <Link className="text-link" to="/leaves">
                            View all
                        </Link>
                    </div>
                    {leaveError ? (
                        <div className="alert alert-error" role="alert">
                            {leaveError}
                        </div>
                    ) : (
                        <div className="table-card">
                            <div className="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Type</th>
                                            <th>Dates</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {recentLeaves.length ? (
                                            recentLeaves.map((leave) => (
                                                <tr key={leave.LeaveID}>
                                                    <td>
                                                        <strong>
                                                            {leave.FullName}
                                                        </strong>
                                                    </td>
                                                    <td>
                                                        {leave.LeaveTypeName}
                                                    </td>
                                                    <td>{dateRange(leave)}</td>
                                                    <td>
                                                        <span
                                                            className={`status-pill status-${String(leave.Status || "").toLowerCase()}`}
                                                        >
                                                            {leave.Status}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <Link
                                                            className="button button-small button-secondary"
                                                            to="/leaves"
                                                        >
                                                            Open
                                                        </Link>
                                                    </td>
                                                </tr>
                                            ))
                                        ) : (
                                            <tr>
                                                <td
                                                    colSpan="5"
                                                    className="empty-table-cell"
                                                >
                                                    No leave requests to show.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </div>
    );
}
