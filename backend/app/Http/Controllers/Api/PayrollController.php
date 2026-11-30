<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (in_array($user->Role, ['Admin', 'HR'], true)) {
            $query = DB::table('vw_PayrollRunSummary');
            if ($request->filled('PayYear')) $query->where('PayYear', (int) $request->query('PayYear'));
            if ($request->filled('PayMonth')) $query->where('PayMonth', (int) $request->query('PayMonth'));
            return response()->json($query->orderByDesc('PayYear')->orderByDesc('PayMonth')->paginate(20));
        }

        $query = DB::table('vw_PayslipSummary')->where('EmpID', $user->EmpID);
        if ($user->Role === 'Staff') $query->where('RunStatus', 'Locked');
        if ($request->filled('PayYear')) $query->where('PayYear', (int) $request->query('PayYear'));
        return response()->json($query->orderByDesc('PayYear')->orderByDesc('PayMonth')->paginate(20));
    }

    public function generate(Request $request)
    {
        $this->authorize('run', Payroll::class);
        $data = $request->validate(['PayMonth' => ['required', 'integer', 'between:1,12'], 'PayYear' => ['required', 'integer', 'between:2000,2100']]);
        try {
            DB::statement('EXEC dbo.sp_GenerateMonthlyPayroll @PayMonth = ?, @PayYear = ?, @GeneratedBy = ?', [
                (int) $data['PayMonth'], (int) $data['PayYear'], (int) $request->user()->UserID,
            ]);
        } catch (QueryException $exception) {
            return response()->json(['message' => $this->safeProcedureMessage($exception)], 422);
        }
        return response()->json(['message' => 'Draft payroll generated.', 'PayMonth' => (int) $data['PayMonth'], 'PayYear' => (int) $data['PayYear']]);
    }

    public function lock(Request $request, int $year, int $month)
    {
        $this->authorize('lock', Payroll::class);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        try {
            DB::statement('EXEC dbo.sp_LockPayroll @PayMonth = ?, @PayYear = ?, @LockedBy = ?, @Reason = ?', [
                $month, $year, (int) $request->user()->UserID, $data['reason'] ?? null,
            ]);
        } catch (QueryException $exception) {
            return response()->json(['message' => $this->safeProcedureMessage($exception)], 422);
        }
        return response()->json(['message' => 'Payroll locked.']);
    }

    public function unlock(Request $request, int $year, int $month)
    {
        $this->authorize('lock', Payroll::class);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        try {
            DB::statement('EXEC dbo.sp_UnlockPayroll @PayMonth = ?, @PayYear = ?, @UnlockedBy = ?, @Reason = ?', [
                $month, $year, (int) $request->user()->UserID, $data['reason'],
            ]);
        } catch (QueryException $exception) {
            return response()->json(['message' => $this->safeProcedureMessage($exception)], 422);
        }
        return response()->json(['message' => 'Payroll unlocked.']);
    }

    public function payslip(Request $request, int $id)
    {
        $payroll = Payroll::with('run')->findOrFail($id);
        $this->authorize('view', $payroll);
        $row = DB::table('vw_PayslipSummary')->where('PayrollID', $id)->first();
        return response()->json(['payslip' => $row]);
    }

    public function runDetails(Request $request, int $id)
    {
        abort_unless(in_array($request->user()->Role, ['Admin', 'HR'], true), 403, 'Payroll management access required.');
        $run = DB::table('PayrollRuns')->where('RunID', $id)->whereNull('DeletedAt')->first();
        abort_unless($run, 404);
        $rows = DB::table('vw_PayslipSummary')->where('RunID', $id)->orderBy('EmployeeName')->get();
        return response()->json(['run' => $run, 'payslips' => $rows]);
    }

    private function safeProcedureMessage(QueryException $exception): string
    {
        $message = strtolower($exception->getMessage());
        foreach ([
            'locked payroll cannot be regenerated' => 'This payroll month is locked and cannot be regenerated.',
            'locked payroll' => 'This payroll month is locked.',
            'payroll draft does not exist' => 'Generate a draft before locking payroll.',
            'already locked' => 'This payroll month is already locked.',
            'unlock reason is required' => 'An unlock reason is required.',
            'lock reason is required' => 'A lock reason is required.',
            'could not obtain payroll' => 'Payroll is being processed. Try again shortly.',
        ] as $needle => $response) {
            if (str_contains($message, $needle)) return $response;
        }
        return 'The payroll operation could not be completed. Check the period and database setup.';
    }
}
