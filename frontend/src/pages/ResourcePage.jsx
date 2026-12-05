import { useEffect, useState } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import { useApp, useAuth } from "../app/contexts.jsx";
import { api } from "../api/client.js";
import {
    attendanceFields,
    ConfirmModal,
    EmployeeDetailModal,
    employeeFields,
    FormModal,
    leaveFields,
    PageHeading,
    payrollFields,
    ReasonModal,
    renderValue,
    tables,
    userFields,
} from "../components/Common.jsx";

export default function ResourcePage({ kind }) {
    const { user } = useAuth();
    const { notify } = useApp();
    const navigate = useNavigate();
    const [searchParams, setSearchParams] = useSearchParams();
    const routeSearch = searchParams.get("search") || "";
    const config = tables[kind];
    const hasActions = [
        "employees",
        "leaves",
        "users",
        "payroll",
        "payslips",
    ].includes(kind);
    const [result, setResult] = useState(null);
    const [busy, setBusy] = useState(true);
    const [error, setError] = useState("");
    const [searchInput, setSearchInput] = useState(routeSearch);
    const [page, setPage] = useState(1);
    const [modal, setModal] = useState(null);
    const [employeeDetail, setEmployeeDetail] = useState(null);
    const [detailLoading, setDetailLoading] = useState(false);
    const [departments, setDepartments] = useState([]);
    const [leaveTypes, setLeaveTypes] = useState([]);

    async function load() {
        setBusy(true);
        setError("");
        try {
            const query = new URLSearchParams({
                page,
                ...(routeSearch ? { search: routeSearch } : {}),
            });
            const data = await api(`${config.endpoint}?${query}`);
            setResult(data);
        } catch (failure) {
            setError(failure.message);
        } finally {
            setBusy(false);
        }
    }
    useEffect(() => {
        load();
    }, [kind, page, routeSearch]);
    useEffect(() => {
        setSearchInput(routeSearch);
        setPage(1);
    }, [routeSearch]);

    async function openForm(mode = "create", row = null) {
        const forms = {};
        if (kind === "employees") {
            const data = await api("/departments");
            setDepartments(data.departments);
            forms.employee = employeeFields(user, row, data.departments);
        }
        if (kind === "leaves") {
            const data = await api("/leave-types");
            setLeaveTypes(data.leave_types);
            forms.leave = leaveFields(data.leave_types);
        }
        if (kind === "attendance") forms.attendance = attendanceFields();
        if (kind === "payroll") forms.payroll = payrollFields();
        if (kind === "users") forms.user = userFields();
        const initialRow =
            kind === "employees" && row
                ? {
                      ...row,
                      BaseSalary: row.CurrentSalary,
                      SalaryEffectiveDate: new Date()
                          .toISOString()
                          .slice(0, 10),
                  }
                : row;
        setModal({
            type: "form",
            mode,
            row: initialRow,
            fields: forms[
                kind === "employees"
                    ? "employee"
                    : kind === "leaves"
                      ? "leave"
                      : kind === "attendance"
                        ? "attendance"
                        : kind === "payroll"
                          ? "payroll"
                          : "user"
            ],
        });
    }

    async function submitForm(values) {
        const body = Object.fromEntries(
            Object.entries(values).filter(([, value]) => value !== ""),
        );
        if (kind === "employees") {
            const url =
                modal.mode === "edit"
                    ? `/employees/${modal.row.EmpID}`
                    : "/employees";
            await api(url, {
                method: modal.mode === "edit" ? "PUT" : "POST",
                body: JSON.stringify(body),
            });
        } else if (kind === "leaves")
            await api("/leaves", {
                method: "POST",
                body: JSON.stringify(body),
            });
        else if (kind === "attendance")
            await api("/attendance/manual", {
                method: "POST",
                body: JSON.stringify(body),
            });
        else if (kind === "payroll") {
            setModal({ type: "confirm", action: "generate", values: body });
            return;
        } else if (kind === "users")
            await api("/users", { method: "POST", body: JSON.stringify(body) });
        setModal(null);
        notify(
            kind === "payroll"
                ? "Payroll draft generated."
                : `${config.title.replace(/s$/, "")} saved.`,
        );
        load();
    }

    async function action(actionName, row) {
        try {
            if (
                actionName === "approve" ||
                actionName === "reject" ||
                actionName === "cancel"
            ) {
                setModal({ type: "confirm", action: actionName, row });
                return;
            }
            if (actionName === "active") {
                setModal({ type: "confirm", action: actionName, row });
                return;
            }
            if (actionName === "delete-employee") {
                setModal({ type: "confirm", action: "employee-delete", row });
                return;
            }
            if (actionName === "employee-detail") {
                setEmployeeDetail(null);
                setDetailLoading(true);
                const data = await api(`/employees/${row.EmpID}`);
                setEmployeeDetail(data.employee);
                setDetailLoading(false);
                return;
            }
            if (actionName === "edit") {
                await openForm("edit", row);
                return;
            }
            if (actionName === "payroll-detail") {
                navigate(`/payroll/run/${row.RunID}`);
                return;
            }
            if (actionName === "payslip") {
                navigate(`/payslip/${row.PayrollID}`);
                return;
            }
            if (actionName === "lock" || actionName === "unlock") {
                setModal({ type: "reason", action: actionName, row });
                return;
            }
        } catch (failure) {
            setDetailLoading(false);
            notify(failure.message, "error");
        }
    }

    async function submitReason(reason) {
        const { row, action: actionName } = modal;
        try {
            await api(`/payroll/${row.PayYear}/${row.PayMonth}/${actionName}`, {
                method: "POST",
                body: JSON.stringify({ reason }),
            });
            setModal(null);
            notify(`Payroll ${actionName}ed.`);
            load();
        } catch (failure) {
            notify(failure.message, "error");
        }
    }

    async function confirmAction() {
        const confirmation = modal;
        let employeeWasDeleted = false;
        try {
            if (confirmation.action === "generate") {
                await api("/payroll/generate", {
                    method: "POST",
                    body: JSON.stringify(confirmation.values),
                });
                notify("Payroll draft generated.");
            } else if (
                ["approve", "reject", "cancel"].includes(confirmation.action)
            ) {
                await api(
                    `/leaves/${confirmation.row.LeaveID}/${confirmation.action}`,
                    { method: "POST", body: JSON.stringify({}) },
                );
                const result = {
                    approve: "approved",
                    reject: "rejected",
                    cancel: "cancelled",
                }[confirmation.action];
                notify(`Leave request ${result}.`);
            } else if (confirmation.action === "active") {
                await api(`/users/${confirmation.row.UserID}`, {
                    method: "PATCH",
                    body: JSON.stringify({
                        IsActive: !confirmation.row.IsActive,
                    }),
                });
                notify(
                    confirmation.row.IsActive
                        ? "Account deactivated and tokens revoked."
                        : "Account activated.",
                );
            } else if (confirmation.action === "employee-delete") {
                await api(`/employees/${confirmation.row.EmpID}`, {
                    method: "DELETE",
                });
                employeeWasDeleted = true;
                notify("Employee removed from the directory; linked access was disabled.");
            }
            setModal(null);
            if (employeeWasDeleted && rows.length === 1 && page > 1)
                setPage(page - 1);
            else load();
        } catch (failure) {
            setModal(null);
            notify(failure.message, "error");
        }
    }

    const rows = result?.data || [];
    const canAdd =
        config.addRole?.includes(user.Role) &&
        (kind !== "leaves" || Boolean(user.EmpID));
    const canReview = ["Admin", "HR", "Manager"].includes(user.Role);
    const canDeleteEmployee =
        kind === "employees" &&
        ["Admin", "HR"].includes(user.Role);
    return (
        <section className="page-stack">
            <PageHeading
                title={config.title}
                description={config.description}
                action={
                    canAdd ? (
                        <button
                            className="button button-primary"
                            onClick={() => openForm()}
                        >
                            ＋ {config.addLabel}
                        </button>
                    ) : null
                }
            />
            {kind === "attendance" && <AttendanceActions onRefresh={load} />}
            <div className="filter-bar">
                <form
                    className="search-form"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const next = searchInput.trim();
                        setPage(1);
                        setSearchParams(next ? { search: next } : {});
                    }}
                >
                    <label className="search-box">
                        <span aria-hidden="true">⌕</span>
                        <input
                            aria-label={`Search ${config.title}`}
                            placeholder="Search records…"
                            value={searchInput}
                            onChange={(e) => setSearchInput(e.target.value)}
                        />
                    </label>
                    <button className="button button-secondary">Search</button>
                </form>
                <span className="filter-count">
                    {result?.total ?? 0} records
                </span>
            </div>
            {error && (
                <div className="alert alert-error" role="alert">
                    {error}
                </div>
            )}
            <div className="table-card">
                {busy ? (
                    <div className="state-box">
                        <span className="spinner" /> Loading{" "}
                        {config.title.toLowerCase()}…
                    </div>
                ) : rows.length === 0 ? (
                    <div className="state-box">
                        <div className="empty-icon">⌕</div>
                        <strong>No records found</strong>
                        <span>Try another search or add a new record.</span>
                    </div>
                ) : (
                    <div className="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    {config.columns.map(([key, label]) => (
                                        <th key={key}>{label}</th>
                                    ))}
                                    {hasActions && (
                                        <th className="actions-column">Actions</th>
                                    )}
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row, index) => (
                                    <tr
                                        key={
                                            row.EmpID ||
                                            row.LeaveID ||
                                            row.PayrollID ||
                                            row.RunID ||
                                            row.UserID ||
                                            row.AuditLogID ||
                                            index
                                        }
                                    >
                                        {config.columns.map(
                                            ([key, label, format]) => (
                                                <td key={key}>
                                                    {renderValue(
                                                        row[key] ??
                                                            (key === "FullName"
                                                                ? row.employee
                                                                      ?.FullName
                                                                : undefined),
                                                        format,
                                                        row,
                                                    )}
                                                </td>
                                            ),
                                        )}
                                        {hasActions && (
                                            <td className="actions-cell">
                                                <div className="row-actions">
                                                    {kind === "leaves" &&
                                                        canReview &&
                                                        Number(row.EmpID) !==
                                                            Number(user.EmpID) &&
                                                        row.Status === "Pending" && (
                                                            <>
                                                                <button
                                                                    className="button button-small button-success"
                                                                    onClick={() =>
                                                                        action(
                                                                            "approve",
                                                                            row,
                                                                        )
                                                                    }
                                                                >
                                                                    Approve
                                                                </button>
                                                                <button
                                                                    className="button button-small button-danger"
                                                                    onClick={() =>
                                                                        action(
                                                                            "reject",
                                                                            row,
                                                                        )
                                                                    }
                                                                >
                                                                    Reject
                                                                </button>
                                                            </>
                                                        )}
                                                    {kind === "leaves" &&
                                                        Number(row.EmpID) ===
                                                            Number(user.EmpID) &&
                                                        [
                                                            "Pending",
                                                            "Approved",
                                                        ].includes(row.Status) && (
                                                            <button
                                                                className="button button-small button-secondary"
                                                                onClick={() =>
                                                                    action(
                                                                        "cancel",
                                                                        row,
                                                                    )
                                                                }
                                                            >
                                                                Cancel
                                                            </button>
                                                        )}
                                                    {kind === "employees" && (
                                                        <>
                                                            <button
                                                                className="button button-small button-secondary"
                                                                onClick={() => action("employee-detail", row)}
                                                            >
                                                                View
                                                            </button>
                                                            {canAdd && (
                                                                <button
                                                                    className="button button-small button-secondary"
                                                                    onClick={() => action("edit", row)}
                                                                >
                                                                    Edit
                                                                </button>
                                                            )}
                                                            {canDeleteEmployee &&
                                                                (!user.EmpID || Number(row.EmpID) !== Number(user.EmpID)) && (
                                                                    <button
                                                                        className="button button-small button-danger"
                                                                        onClick={() => action("delete-employee", row)}
                                                                    >
                                                                        Delete
                                                                    </button>
                                                                )}
                                                        </>
                                                    )}
                                                    {kind === "users" &&
                                                        user.Role === "Admin" && (
                                                            <button
                                                                className={`button button-small ${row.IsActive ? "button-danger" : "button-success"}`}
                                                                onClick={() =>
                                                                    action(
                                                                        "active",
                                                                        row,
                                                                    )
                                                                }
                                                            >
                                                                {row.IsActive
                                                                    ? "Deactivate"
                                                                    : "Activate"}
                                                            </button>
                                                        )}
                                                    {kind === "payroll" &&
                                                        ["Admin", "HR"].includes(
                                                            user.Role,
                                                        ) && (
                                                            <>
                                                                <button
                                                                    className="button button-small button-secondary"
                                                                    onClick={() =>
                                                                        action(
                                                                            "payroll-detail",
                                                                            row,
                                                                        )
                                                                    }
                                                                >
                                                                    Payslips
                                                                </button>
                                                                {user.Role ===
                                                                    "Admin" && (
                                                                    <button
                                                                        className={`button button-small ${row.Status === "Locked" ? "button-secondary" : "button-primary"}`}
                                                                        onClick={() =>
                                                                            action(
                                                                                row.Status ===
                                                                                    "Locked"
                                                                                    ? "unlock"
                                                                                    : "lock",
                                                                                row,
                                                                            )
                                                                        }
                                                                    >
                                                                        {row.Status ===
                                                                        "Locked"
                                                                            ? "Unlock"
                                                                            : "Lock"}
                                                                    </button>
                                                                )}
                                                            </>
                                                        )}
                                                    {kind === "payslips" &&
                                                        row.PayrollID && (
                                                            <button
                                                                className="button button-small button-secondary"
                                                                onClick={() =>
                                                                    action(
                                                                        "payslip",
                                                                        row,
                                                                    )
                                                                }
                                                            >
                                                                View payslip
                                                            </button>
                                                        )}
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {result && result.last_page > 1 && (
                    <div className="pagination">
                        <span>
                            Page {result.current_page} of {result.last_page}
                        </span>
                        <div>
                            <button
                                className="button button-small button-secondary"
                                disabled={!result.prev_page_url}
                                onClick={() => setPage(page - 1)}
                            >
                                Previous
                            </button>
                            <button
                                className="button button-small button-secondary"
                                disabled={!result.next_page_url}
                                onClick={() => setPage(page + 1)}
                            >
                                Next
                            </button>
                        </div>
                    </div>
                )}
            </div>
            {modal?.type === "form" && (
                <FormModal
                    title={
                        modal.mode === "edit"
                            ? "Edit employee"
                            : config.addLabel || "Add new"
                    }
                    fields={modal.fields}
                    initial={modal.row || {}}
                    onClose={() => setModal(null)}
                    onSubmit={submitForm}
                    submitLabel={kind === "payroll" ? "Generate draft" : "Save"}
                />
            )}
            {modal?.type === "reason" && (
                <ReasonModal
                    title={`${modal.action === "lock" ? "Lock" : "Unlock"} payroll`}
                    action={modal.action}
                    onClose={() => setModal(null)}
                    onSubmit={submitReason}
                />
            )}
            {modal?.type === "confirm" && (
                <ConfirmModal
                    kind={modal.action}
                    row={modal.row}
                    values={modal.values}
                    onClose={() => setModal(null)}
                    onConfirm={confirmAction}
                />
            )}
            {detailLoading && (
                <div className="modal-backdrop">
                    <div className="modal modal-narrow state-box" role="status">
                        <span className="spinner" /> Loading employee details…
                    </div>
                </div>
            )}
            {employeeDetail && (
                <EmployeeDetailModal
                    employee={employeeDetail}
                    onClose={() => setEmployeeDetail(null)}
                />
            )}
        </section>
    );
}

export function AttendanceActions({ onRefresh }) {
    const { user } = useAuth();
    const { notify } = useApp();
    const [busy, setBusy] = useState(false);
    if (!user.EmpID) return null;
    async function send(action) {
        setBusy(true);
        try {
            const data = await api(`/attendance/${action}`, {
                method: "POST",
                body: JSON.stringify({}),
            });
            notify(data.message);
            onRefresh();
        } catch (failure) {
            notify(failure.message, "error");
        } finally {
            setBusy(false);
        }
    }
    return (
        <div className="attendance-actions">
            <div>
                <strong>Today’s attendance</strong>
                <span>Overtime is recorded for review before payroll.</span>
            </div>
            <div>
                <button
                    className="button button-secondary"
                    disabled={busy}
                    onClick={() => send("clock-in")}
                >
                    Clock in
                </button>
                <button
                    className="button button-primary"
                    disabled={busy}
                    onClick={() => send("clock-out")}
                >
                    Clock out
                </button>
            </div>
        </div>
    );
}
