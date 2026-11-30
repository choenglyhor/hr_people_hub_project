<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetSqlServerSessionContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && DB::getDriverName() === 'sqlsrv') {
            DB::statement("EXEC sys.sp_set_session_context @key=N'CurrentUserID', @value=?", [(int) $user->UserID]);
            DB::statement("EXEC sys.sp_set_session_context @key=N'CurrentUserName', @value=?", [$user->Username]);
        }

        try {
            return $next($request);
        } finally {
            if ($user && DB::getDriverName() === 'sqlsrv') {
                DB::statement("EXEC sys.sp_set_session_context @key=N'CurrentUserID', @value=NULL");
                DB::statement("EXEC sys.sp_set_session_context @key=N'CurrentUserName', @value=NULL");
                DB::statement("EXEC sys.sp_set_session_context @key=N'SalaryEffectiveDate', @value=NULL");
            }
        }
    }
}
