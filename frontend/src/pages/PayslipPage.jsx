import { useEffect, useState } from "react";
import { useParams } from "react-router-dom";
import { useApp, useAuth } from "../app/contexts.jsx";
import { api } from "../api/client.js";
import {
    formatDate,
    monthName,
    money,
    PageHeading,
} from "../components/Common.jsx";

export default function PayslipPage() {
    const { id } = useParams();
    const { user } = useAuth();
    const { notify } = useApp();
    const [slip, setSlip] = useState(null);
    const [error, setError] = useState("");
    const [busy, setBusy] = useState(true);
    useEffect(() => {
        api(`/payroll/payslips/${id}`)
            .then((data) => setSlip(data.payslip))
            .catch((e) => setError(e.message))
            .finally(() => setBusy(false));
    }, [id]);
    if (busy)
        return (
            <div className="state-box">
                <span className="spinner" /> Loading payslip…
            </div>
        );
    if (error || !slip)
        return (
            <div className="page-stack">
                <PageHeading
                    title="Payslip"
                    description="Monthly pay summary."
                />
                <div className="alert alert-error">
                    {error || "Payslip not found."}
                </div>
            </div>
        );
    return (
        <section className="page-stack">
            <PageHeading
                title="Payslip"
                description="Monthly pay statement."
                action={
                    <button
                        className="button button-secondary print-hide"
                        onClick={() => window.print()}
                    >
                        Print payslip
                    </button>
                }
            />
            <article className="payslip card">
                <div className="payslip-header">
                    <div>
                        <div className="brand-mark">PH</div>
                        <p className="eyebrow">PAY STATEMENT</p>
                        <h1>
                            {monthName(slip.PayMonth)} {slip.PayYear}
                        </h1>
                    </div>
                    <span className="status-pill status-locked">
                        {slip.RunStatus}
                    </span>
                </div>
                <div className="payslip-employee">
                    <div>
                        <small>Employee</small>
                        <strong>{slip.EmployeeName}</strong>
                    </div>
                    <div>
                        <small>Job title</small>
                        <strong>{slip.JobTitle}</strong>
                    </div>
                    <div>
                        <small>Department</small>
                        <strong>{slip.DeptName}</strong>
                    </div>
                    <div>
                        <small>Email</small>
                        <strong>{slip.EmployeeEmail}</strong>
                    </div>
                </div>
                <div className="pay-lines">
                    <div>
                        <span>Base salary</span>
                        <strong>{money(slip.BaseSalary)}</strong>
                    </div>
                    <div>
                        <span>Allowances</span>
                        <strong>{money(slip.Allowances)}</strong>
                    </div>
                    <div>
                        <span>Approved overtime</span>
                        <strong>{money(slip.OvertimePay)}</strong>
                    </div>
                    <div className="pay-subtotal">
                        <span>Gross pay</span>
                        <strong>{money(slip.GrossPay)}</strong>
                    </div>
                    <div>
                        <span>Income tax</span>
                        <strong>− {money(slip.TaxAmount)}</strong>
                    </div>
                    <div>
                        <span>Unpaid leave</span>
                        <strong>− {money(slip.UnpaidLeaveDeduction)}</strong>
                    </div>
                    <div>
                        <span>Unexcused absence</span>
                        <strong>− {money(slip.AbsenceDeduction)}</strong>
                    </div>
                    <div className="pay-total">
                        <span>Net pay</span>
                        <strong>{money(slip.NetPay)}</strong>
                    </div>
                </div>
                <p className="payslip-footnote">
                    Generated {formatDate(slip.GeneratedAt)} · {user.Username}
                </p>
            </article>
        </section>
    );
}
