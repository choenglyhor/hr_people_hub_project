import { useState } from "react";
export const tables = {
    employees: {
        title: "Employee directory",
        description:
            "Employee records, reporting lines, and compensation history.",
        endpoint: "/employees",
        columns: [
            ["EmpID", "Employee ID", "employeeId"],
            ["FullName", "Employee"],
            ["JobTitle", "Job title"],
            ["DeptName", "Department"],
            ["Email", "Email"],
            ["CurrentSalary", "Salary", "money"],
            ["Status", "Status"],
        ],
        addRole: ["Admin", "HR"],
        addLabel: "Add employee",
    },
    attendance: {
        title: "Attendance",
        description: "Daily attendance and overtime approval records.",
        endpoint: "/attendance",
        columns: [
            ["WorkDate", "Work date", "date"],
            ["FullName", "Employee"],
            ["DeptName", "Department"],
            ["CheckIn", "Clock in"],
            ["CheckOut", "Clock out"],
            ["OvertimeHours", "Overtime", "hours"],
            ["OvertimeApproved", "OT approved", "boolean"],
        ],
        addRole: ["Admin", "HR"],
        addLabel: "Add attendance",
    },
    leaves: {
        title: "Leave requests",
        description: "Working day calculations exclude weekends and holidays.",
        endpoint: "/leaves",
        columns: [
            ["FullName", "Employee"],
            ["LeaveTypeName", "Type"],
            ["StartDate", "Start", "date"],
            ["EndDate", "End", "date"],
            ["DaysCount", "Working days"],
            ["Status", "Status", "status"],
            ["Reason", "Reason"],
        ],
        addRole: ["Admin", "HR", "Manager", "Staff"],
        addLabel: "Apply for leave",
    },
    payroll: {
        title: "Payroll",
        description: "Generate monthly drafts, then lock a reviewed run.",
        endpoint: "/payroll/runs",
        columns: [
            ["PayYear", "Year"],
            ["PayMonth", "Month", "month"],
            ["Status", "Status", "status"],
            ["EmployeeCount", "Employees"],
            ["TotalBaseSalary", "Base pay", "money"],
            ["TotalOvertime", "Overtime", "money"],
            ["TotalDeductions", "Deductions", "money"],
            ["TotalNetPay", "Net pay", "money"],
        ],
        addRole: ["HR"],
        addLabel: "Run payroll",
    },
    payslips: {
        title: "Payslips",
        description: "Your available monthly payslips.",
        endpoint: "/payroll/runs",
        columns: [
            ["PayYear", "Year"],
            ["PayMonth", "Month", "month"],
            ["EmployeeName", "Employee"],
            ["GrossPay", "Gross pay", "money"],
            ["Deductions", "Deductions", "money"],
            ["NetPay", "Net pay", "money"],
            ["RunStatus", "Status", "status"],
        ],
    },
    audit: {
        title: "Audit logs",
        description: "Read-only history of sensitive HR and payroll changes.",
        endpoint: "/audit-logs",
        columns: [
            ["ChangedAt", "Date", "datetime"],
            ["ChangedBy", "Changed by"],
            ["Action", "Action"],
            ["TableName", "Area"],
            ["RecordID", "Record"],
            ["OldValue", "Before"],
            ["NewValue", "After"],
        ],
    },
    users: {
        title: "Users & roles",
        description: "Manage sign-in access and role assignments.",
        endpoint: "/users",
        columns: [
            ["Username", "Username"],
            ["Email", "Email"],
            ["FullName", "Employee"],
            ["Role", "Role", "status"],
            ["IsActive", "Account", "active"],
            ["LastLogin", "Last sign-in", "datetime"],
        ],
        addRole: ["Admin"],
        addLabel: "Add user",
    },
    team: {
        title: "My team",
        description: "Your direct reports and their current assignments.",
        endpoint: "/team",
        columns: [
            ["FullName", "Employee"],
            ["JobTitle", "Job title"],
            ["DeptName", "Department"],
            ["Email", "Email"],
            ["HireDate", "Hire date", "date"],
            ["Status", "Status", "status"],
        ],
    },
};

export function FormModal({
    title,
    fields,
    initial,
    onClose,
    onSubmit,
    submitLabel,
}) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    async function handle(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const data = new FormData(form);
        const values = {};
        fields.forEach((field) => {
            if (field.type === "checkbox")
                values[field.name] = data.get(field.name) === "on";
            else values[field.name] = data.get(field.name) ?? "";
        });
        setBusy(true);
        setError("");
        try {
            await onSubmit(values);
        } catch (failure) {
            setError(failure.message);
        } finally {
            setBusy(false);
        }
    }
    return (
        <div
            className="modal-backdrop"
            role="presentation"
            onMouseDown={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <section
                className="modal"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-title"
            >
                <div className="modal-heading">
                    <div>
                        <p className="eyebrow">PEOPLEHUB</p>
                        <h2 id="modal-title">{title}</h2>
                    </div>
                    <button
                        className="icon-button"
                        aria-label="Close"
                        onClick={onClose}
                    >
                        ×
                    </button>
                </div>
                {error && (
                    <div className="alert alert-error" role="alert">
                        {error}
                    </div>
                )}
                <form onSubmit={handle}>
                    <div className="form-grid">
                        {fields.map((field) => (
                            <Field
                                key={field.name}
                                {...field}
                                value={
                                    initial?.[field.name] ?? field.value ?? ""
                                }
                            />
                        ))}
                    </div>
                    <div className="modal-footer">
                        <button
                            type="button"
                            className="button button-secondary"
                            onClick={onClose}
                        >
                            Cancel
                        </button>
                        <button
                            className="button button-primary"
                            disabled={busy}
                        >
                            {busy ? "Saving…" : submitLabel}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    );
}

export function ReasonModal({ title, action, onClose, onSubmit }) {
    const [reason, setReason] = useState("");
    const unlock = action === "unlock";
    return (
        <div className="modal-backdrop">
            <section
                className="modal modal-narrow"
                role="dialog"
                aria-modal="true"
                aria-labelledby="reason-title"
            >
                <div className="modal-heading">
                    <div>
                        <p className="eyebrow">PAYROLL REVIEW</p>
                        <h2 id="reason-title">{title}</h2>
                    </div>
                    <button
                        className="icon-button"
                        onClick={onClose}
                        aria-label="Close"
                    >
                        ×
                    </button>
                </div>
                <p className="muted">
                    Provide a reason. The action will be recorded in the audit
                    log.
                </p>
                <label className="field">
                    <span>Reason (required)</span>
                    <textarea
                        rows="3"
                        maxLength="500"
                        value={reason}
                        onChange={(e) => setReason(e.target.value)}
                        required
                    />
                </label>
                <div className="modal-footer">
                    <button
                        className="button button-secondary"
                        onClick={onClose}
                    >
                        Cancel
                    </button>
                    <button
                        className="button button-primary"
                        disabled={!reason.trim()}
                        onClick={() => onSubmit(reason)}
                    >
                        {unlock ? "Unlock payroll" : "Lock payroll"}
                    </button>
                </div>
            </section>
        </div>
    );
}

export function ConfirmModal({ kind, row, values, onClose, onConfirm }) {
    const descriptions = {
        generate: () =>
            values?.PayMonth && values?.PayYear
                ? [
                      `Generate ${monthName(values.PayMonth)} ${values.PayYear} payroll?`,
                      "This creates or replaces the draft for the selected month.",
                  ]
                : [
                      "Generate payroll draft?",
                      "This creates a draft payroll run.",
                  ],
        approve: () => [
            "Approve this leave request?",
            row
                ? `${row.FullName} · ${row.LeaveTypeName} · ${row.DaysCount} working days. The leave balance will be checked.`
                : "The leave request will be reviewed.",
        ],
        reject: () => [
            "Reject this leave request?",
            row
                ? `${row.FullName} · ${row.LeaveTypeName} · ${row.StartDate} to ${row.EndDate}.`
                : "The leave request will be rejected.",
        ],
        cancel: () => [
            "Cancel this leave request?",
            "If it was approved, the deducted leave balance will be restored.",
        ],
        active: () =>
            row?.IsActive
                ? [
                      "Deactivate this account?",
                      "All active sign-in tokens will be revoked.",
                  ]
                : [
                      "Activate this account?",
                      "The user will be able to sign in again.",
                  ],
        "employee-delete": () => [
            `Remove ${row?.FullName || "this employee"} from the directory?`,
            "The employee record will be archived, related history preserved, and any linked sign-in account deactivated.",
        ],
    };
    const [title, description] = descriptions[kind]?.() || [
        "Confirm this action?",
        "This change will be recorded.",
    ];
    const destructive =
        ["reject", "cancel", "employee-delete"].includes(kind) ||
        (kind === "active" && row?.IsActive);
    const confirmLabel =
        {
            generate: "Generate draft",
            approve: "Approve leave",
            reject: "Reject leave",
            cancel: "Cancel leave",
            active: row?.IsActive ? "Deactivate account" : "Activate account",
            "employee-delete": "Delete employee",
        }[kind] || "Confirm";
    return (
        <div className="modal-backdrop">
            <section
                className="modal modal-narrow"
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="confirm-title"
            >
                <div className="modal-heading">
                    <div>
                        <p className="eyebrow">CONFIRM ACTION</p>
                        <h2 id="confirm-title">{title}</h2>
                    </div>
                    <button
                        className="icon-button"
                        onClick={onClose}
                        aria-label="Close"
                    >
                        ×
                    </button>
                </div>
                <p className="muted">{description}</p>
                <div className="modal-footer">
                    <button
                        className="button button-secondary"
                        onClick={onClose}
                    >
                        Go back
                    </button>
                    <button
                        className={`button ${destructive ? "button-danger" : "button-primary"}`}
                        onClick={onConfirm}
                    >
                        {confirmLabel}
                    </button>
                </div>
            </section>
        </div>
    );
}

export function EmployeeDetailModal({ employee, onClose }) {
    const details = [
        ["Job title", renderValue(employee.JobTitle)],
        ["Department", renderValue(employee.DeptName)],
        ["Manager", renderValue(employee.ManagerName)],
        ["Email", renderValue(employee.Email)],
        ["Phone", renderValue(employee.Phone)],
        ["Hire date", renderValue(employee.HireDate, "date")],
        ["Leave balance", employee.LeaveBalance == null ? renderValue(null) : `${employee.LeaveBalance} days`],
    ];

    return (
        <div className="modal-backdrop" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
            <section className="modal employee-detail-modal" role="dialog" aria-modal="true" aria-labelledby="employee-detail-title">
                <div className="modal-heading employee-summary-heading">
                    <div><p className="eyebrow">EMPLOYEE SUMMARY</p><h2 id="employee-detail-title">{employee.FullName}</h2><span className="employee-summary-id">{renderValue(employee.EmpID, "employeeId")}</span></div>
                    {renderValue(employee.Status, "status")}
                    <button className="icon-button" onClick={onClose} aria-label="Close">×</button>
                </div>
                <div className="employee-details-grid">
                    {details.map(([label, value]) => <div className="employee-detail-item" key={label}><span>{label}</span><strong>{value}</strong></div>)}
                </div>
                <div className="modal-footer"><button className="button button-secondary" onClick={onClose}>Close</button></div>
            </section>
        </div>
    );
}

export function Field({
    label,
    name,
    type = "text",
    value,
    onChange,
    options,
    required,
    min,
    max,
    minLength,
    step,
    autoComplete,
    autoFocus,
    disabled,
    placeholder,
}) {
    const isControlled = typeof onChange === "function";
    const inputProps = {
        id: name,
        name,
        type,
        required,
        min,
        max,
        minLength,
        step,
        autoComplete,
        autoFocus,
        disabled,
        placeholder,
    };
    return (
        <label
            className={`field ${type === "checkbox" ? "field-check" : ""}`}
            htmlFor={name}
        >
            <span>
                {label}
                {required && <b aria-hidden="true"> *</b>}
            </span>
            {type === "select" ? (
                <select
                    {...inputProps}
                    value={isControlled ? value : undefined}
                    defaultValue={isControlled ? undefined : value}
                    onChange={
                        onChange ? (e) => onChange(e.target.value) : undefined
                    }
                >
                    <option value="">Choose…</option>
                    {options?.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            ) : type === "textarea" ? (
                <textarea
                    {...inputProps}
                    value={isControlled ? value : undefined}
                    defaultValue={isControlled ? undefined : value}
                    onChange={
                        onChange ? (e) => onChange(e.target.value) : undefined
                    }
                />
            ) : type === "checkbox" ? (
                <input
                    {...inputProps}
                    checked={isControlled ? Boolean(value) : undefined}
                    defaultChecked={isControlled ? undefined : Boolean(value)}
                    onChange={
                        onChange ? (e) => onChange(e.target.checked) : undefined
                    }
                />
            ) : (
                <input
                    {...inputProps}
                    value={isControlled ? value : undefined}
                    defaultValue={isControlled ? undefined : value}
                    onChange={
                        onChange ? (e) => onChange(e.target.value) : undefined
                    }
                />
            )}
        </label>
    );
}

export function PageHeading({ title, description, action }) {
    return (
        <div className="page-heading">
            <div>
                <p className="eyebrow">PEOPLEHUB</p>
                <h1>{title}</h1>
                <p>{description}</p>
            </div>
            {action}
        </div>
    );
}

export function TableState({ busy, error, rows, columns }) {
    if (busy)
        return (
            <div className="table-card state-box">
                <span className="spinner" /> Loading…
            </div>
        );
    if (error) return <div className="alert alert-error">{error}</div>;
    if (!rows.length)
        return <div className="table-card state-box">No records found.</div>;
    return (
        <div className="table-card table-scroll">
            <table>
                <thead>
                    <tr>
                        {columns.map(([key, label]) => (
                            <th key={key}>{label}</th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, i) => (
                        <tr key={row.PayrollID || i}>
                            {columns.map(([key, , format]) => (
                                <td key={key}>
                                    {renderValue(row[key], format, row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export function employeeFields(user, row, departments) {
    const fields = [
        { name: "FullName", label: "Full name", required: true },
        { name: "Email", label: "Email", type: "email", required: true },
        { name: "Phone", label: "Phone" },
        {
            name: "DeptID",
            label: "Department",
            type: "select",
            required: true,
            options: departments.map((d) => ({
                value: d.DeptID,
                label: d.DeptName,
            })),
        },
        {
            name: "ManagerEmpID",
            label: "Manager employee ID",
            type: "number",
            min: 1,
        },
        { name: "JobTitle", label: "Job title", required: true },
        { name: "HireDate", label: "Hire date", type: "date", required: true },
        { name: "EndDate", label: "End date", type: "date" },
        {
            name: "BaseSalary",
            label: "Monthly base salary",
            type: "number",
            min: 0,
            step: "0.01",
            required: !row,
        },
        {
            name: "LeaveBalance",
            label: "Leave balance (days)",
            type: "number",
            min: 0,
            step: "0.5",
        },
        {
            name: "Status",
            label: "Status",
            type: "select",
            required: true,
            options: ["Active", "Inactive", "Terminated"].map((s) => ({
                value: s,
                label: s,
            })),
        },
    ];
    if (row && Number(user.EmpID) === Number(row.EmpID))
        return fields.filter((f) => f.name !== "BaseSalary");
    if (row)
        fields.push({
            name: "SalaryEffectiveDate",
            label: "Salary effective date",
            type: "date",
        });
    return fields;
}

export function leaveFields(types) {
    return [
        {
            name: "LeaveTypeID",
            label: "Leave type",
            type: "select",
            required: true,
            options: types.map((t) => ({
                value: t.LeaveTypeID,
                label: t.Name,
            })),
        },
        {
            name: "StartDate",
            label: "Start date",
            type: "date",
            required: true,
        },
        { name: "EndDate", label: "End date", type: "date", required: true },
        { name: "Reason", label: "Reason", type: "textarea" },
    ];
}

export function attendanceFields() {
    return [
        {
            name: "EmpID",
            label: "Employee ID",
            type: "number",
            required: true,
            min: 1,
        },
        { name: "WorkDate", label: "Work date", type: "date", required: true },
        { name: "CheckIn", label: "Clock in", type: "time" },
        { name: "CheckOut", label: "Clock out", type: "time" },
        {
            name: "OvertimeHours",
            label: "Overtime hours",
            type: "number",
            min: 0,
            max: 24,
            step: "0.25",
            value: 0,
        },
        {
            name: "OvertimeApproved",
            label: "Approve overtime",
            type: "checkbox",
        },
        {
            name: "IsUnexcusedAbsence",
            label: "Unexcused absence",
            type: "checkbox",
        },
        { name: "Notes", label: "Notes", type: "textarea" },
    ];
}

export function payrollFields() {
    return [
        {
            name: "PayMonth",
            label: "Pay month",
            type: "select",
            required: true,
            options: Array.from({ length: 12 }, (_, i) => ({
                value: i + 1,
                label: monthName(i + 1),
            })),
        },
        {
            name: "PayYear",
            label: "Pay year",
            type: "number",
            min: 2000,
            max: 2100,
            required: true,
            value: new Date().getFullYear(),
        },
    ];
}

export function userFields() {
    return [
        {
            name: "EmpID",
            label: "Employee ID (optional)",
            type: "number",
            min: 1,
        },
        { name: "Username", label: "Username", required: true },
        { name: "Email", label: "Email", type: "email", required: true },
        {
            name: "Role",
            label: "Role",
            type: "select",
            required: true,
            options: ["Admin", "HR", "Manager", "Staff"].map((v) => ({
                value: v,
                label: v,
            })),
        },
        {
            name: "Password",
            label: "Temporary password (12+ chars)",
            type: "password",
            minLength: 12,
            required: true,
        },
    ];
}

export function renderValue(value, format, row) {
    if (value === null || value === undefined || value === "")
        return <span className="muted">—</span>;
    if (format === "employeeId")
        return `EMP-${String(value).padStart(4, "0")}`;
    if (format === "money") return money(value);
    if (format === "date") return formatDate(value);
    if (format === "datetime") return formatDate(value, true);
    if (format === "month") return monthName(value);
    if (format === "hours") return `${Number(value).toFixed(2)} h`;
    if (format === "boolean")
        return (
            <span
                className={`status-pill ${value ? "status-approved" : "status-muted"}`}
            >
                {value ? "Approved" : "No"}
            </span>
        );
    if (format === "active")
        return (
            <span
                className={`status-pill ${value ? "status-active" : "status-muted"}`}
            >
                {value ? "Active" : "Inactive"}
            </span>
        );
    if (format === "status")
        return (
            <span
                className={`status-pill status-${String(value).toLowerCase().replaceAll(" ", "-")}`}
            >
                {value}
            </span>
        );
    if (format === "month") return monthName(Number(value));
    if (keyDate(value)) return formatDate(value);
    return (
        <span className="cell-truncate" title={String(value)}>
            {String(value)}
        </span>
    );
}

export function keyDate(value) {
    return typeof value === "string" && /^\d{4}-\d\d-\d\d(?:T|$)/.test(value);
}

export function formatDate(value, time = false) {
    if (!value) return "—";
    const date = new Date(value);
    if (Number.isNaN(date.valueOf())) return String(value);
    return new Intl.DateTimeFormat(
        undefined,
        time
            ? { dateStyle: "medium", timeStyle: "short" }
            : { dateStyle: "medium", timeZone: "UTC" },
    ).format(date);
}

export function money(value) {
    const amount = Number(value || 0);
    return new Intl.NumberFormat(undefined, {
        style: "currency",
        currency: "CAD",
        minimumFractionDigits: 2,
    }).format(amount);
}

export function monthName(month) {
    return new Date(2000, Number(month) - 1, 1).toLocaleString(undefined, {
        month: "long",
    });
}
