import { useEffect, useState } from "react";
import { useParams } from "react-router-dom";
import { api } from "../api/client.js";
import { PageHeading, TableState, tables } from "../components/Common.jsx";

export default function PayrollRunPage() {
    const { id } = useParams();
    const [rows, setRows] = useState([]);
    const [error, setError] = useState("");
    const [busy, setBusy] = useState(true);
    useEffect(() => {
        api(`/payroll/runs/${id}`)
            .then((data) => setRows(data.payslips || []))
            .catch((e) => setError(e.message))
            .finally(() => setBusy(false));
    }, [id]);
    return (
        <section className="page-stack">
            <PageHeading
                title="Run payslips"
                description="Payslip detail for this payroll period."
            />
            <TableState
                busy={busy}
                error={error}
                rows={rows}
                columns={tables.payslips.columns}
            />
            <div className="print-controls">
                <button
                    className="button button-secondary"
                    onClick={() => window.print()}
                >
                    Print page
                </button>
            </div>
        </section>
    );
}
