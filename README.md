# PeopleHub

PeopleHub is a Year 3 HR and payroll portal built around SQL Server business rules, a Laravel 11 REST API, and a React 18 single page frontend.

## Stack

- SQL Server and T-SQL are the source of truth for the schema, payroll rules, leave balance rules, auditing, and payroll locking.
- Laravel 11 provides API business logic, Sanctum bearer tokens, validation, policies, and role middleware for database requests.
- React 18, Vite, React Router, Tailwind CSS v4, and `fetch` provide the UI and page styling.
- The schema is installed with `database/schema.sql`; Laravel migrations are not used for PeopleHub tables.

## Role access

| Capability | Admin | HR | Manager | Staff |
|---|---:|---:|---:|---:|
| Users and roles | Manage | — | — | — |
| Employee records and salary | All | All | — | Own record |
| Attendance | All | All | Direct reports | Own |
| Leave review | All except own | All except own | Direct reports | — |
| Draft payroll generation | — | Yes | — | — |
| Payroll lock and unlock | Yes | — | — | — |
| Payslips | All | All | Own | Own after lock |
| Audit logs | All | Read | — | — |

API authorization is enforced server-side. The React sidebar only hides pages the API also protects. Salary edits and leave reviews reject self-actions.

## Project map

| Requirement | Files |
|---|---|
| 3NF tables, keys, checks, indexes, SQL functions, payroll procedures, triggers, and views | `database/schema.sql` |
| Three departments, demo accounts, managers and staff, attendance, holidays, tax bands, and all leave statuses | `database/seed.sql` |
| Database behavior checks and API authorization smoke-check instructions | `database/tests.sql`, `backend/tests/Feature/ApiAuthorizationTest.php` |
| Bearer login, password change, throttling, and token revocation | `backend/app/Http/Controllers/Api/AuthController.php`, `backend/app/Http/Middleware/EnsureActiveAccount.php` |
| Role checks and salary, leave, payroll, and user policies | `backend/app/Policies/`, `backend/app/Http/Middleware/RoleMiddleware.php` |
| SQL Server user context for trigger audit attribution | `backend/app/Http/Middleware/SetSqlServerSessionContext.php` |
| REST endpoints | `backend/routes/api.php`, `backend/app/Http/Controllers/Api/` |
| Login, password, dashboard, employee, attendance, leave, payroll, payslip, and profile screens | `frontend/src/pages/` |
| Shared navigation, dialogs, form fields, and page layout | `frontend/src/layout/ProtectedLayout.jsx`, `frontend/src/components/Common.jsx` |
| Tailwind utilities, theme variables, and page design styles | `frontend/src/style.css`, `frontend/vite.config.js` |
| Standalone React/Vite application and Laravel API entry point | `frontend/vite.config.js`, `frontend/index.html`, `backend/routes/web.php` |

The repository keeps the three application layers in separate folders:

```text
hr_people_hub/
├── backend/    Laravel API and configuration
├── frontend/   React 18 source, Vite config, and build output
└── database/   SQL Server schema, seed, and test scripts
```

The React UI and page styling live in `frontend/`. The Laravel backend contains API routes, authorization, validation, and business logic that requests or updates data through the SQL Server schema in `database/`. The inactive Blade and standalone PHP UI copies have been removed from the backend.

## Frontend pages

| URL | Page file |
|---|---|
| `/login` | `frontend/src/pages/LoginPage.jsx` |
| `/logout` | `frontend/src/pages/LogoutPage.jsx` |
| `/change-password` | `frontend/src/pages/ChangePasswordPage.jsx` |
| `/` | `frontend/src/pages/DashboardPage.jsx` |
| `/employees`, `/attendance`, `/leaves`, `/payroll`, `/payslip`, `/audit-logs`, `/users`, `/team` | `frontend/src/pages/ResourcePage.jsx` |
| `/payroll/run/:id` | `frontend/src/pages/PayrollRunPage.jsx` |
| `/payslip/:id` | `frontend/src/pages/PayslipPage.jsx` |
| `/profile` | `frontend/src/pages/ProfilePage.jsx` |

The shared navigation opens `/logout`, which revokes the API token, displays a signed-out confirmation, and links back to `/login`.

## Requirements

- PHP 8.2+, Composer, Node.js 18+, SQL Server 2019+ (or Azure SQL), and the PHP `pdo_sqlsrv` driver.
- A SQL Server account with permission to create `HR_PeopleHub` for the first schema install. The LocalDB setup below uses your Windows account.
- To use a different database name, update the database name in the first part of `database/schema.sql` and `DB_DATABASE` in `backend/.env`.

## Setup

1. Install PHP dependencies and prepare the environment:

   ```powershell
   Set-Location backend
   composer install
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   php artisan key:generate
   Set-Location ..
   ```

2. Set SQL Server connection details in `backend/.env`:

   ```env
   DB_CONNECTION=sqlsrv
   DB_HOST=(localdb)\MSSQLLocalDB
   DB_PORT=
   DB_DATABASE=HR_PeopleHub
   DB_USERNAME=
   DB_PASSWORD=
   DB_ENCRYPT=no
   DB_TRUST_SERVER_CERTIFICATE=true
   ```

   These values use the **Server Name** `(localdb)\MSSQLLocalDB` and Windows Authentication shown in the SSMS connection dialog. Use this stable LocalDB alias, not the generated **Instance Name** value such as `LOCALDB#D20671A3`. Run Laravel under the same Windows account that owns the LocalDB instance. LocalDB is a local transport rather than a remote TLS endpoint, so set `DB_ENCRYPT=no`; if LocalDB is stopped, start it with `sqllocaldb start MSSQLLocalDB`. The screenshot is connected to `master`; the app targets `HR_PeopleHub`, created by `database/schema.sql`.

   For the XAMPP PHP 8.3.36 thread-safe x64 runtime used by this workspace, PHP also needs Microsoft `PDO_SQLSRV` 5.13.3. The Microsoft ODBC Driver 17 is installed. Use the matching Windows DLL `php_pdo_sqlsrv_83_ts_x64.dll` in `C:\xampp\php\ext`, add `extension=php_pdo_sqlsrv_83_ts_x64.dll` to `C:\xampp\php\php.ini`, and restart `php artisan serve`. Confirm with `php -m | findstr /I pdo_sqlsrv`. Driver 5.14 doesn't support PHP 8.3; use 5.13.3 for this PHP version. See [Microsoft's Windows installation guide](https://learn.microsoft.com/en-us/sql/connect/php/windows-install?view=sql-server-ver17).

3. Run `database/schema.sql`, then `database/seed.sql` in SQL Server Management Studio or with `sqlcmd`. The schema script targets a fresh database. Re-run neither script against a database containing data you need to keep. For LocalDB from PowerShell, run these commands from the project root:

   ```powershell
   sqlcmd -b -I -S "(localdb)\MSSQLLocalDB" -E -C -i ".\database\schema.sql"
   sqlcmd -b -I -S "(localdb)\MSSQLLocalDB" -E -C -i ".\database\seed.sql"
   ```

   If `HR_PeopleHub` was created with the older `dbo.PersonalAccessTokens` name, update it for Sanctum with:

   ```powershell
   sqlcmd -b -I -S "(localdb)\MSSQLLocalDB" -E -C -d HR_PeopleHub -i ".\database\fix_sanctum_tokens.sql"
   ```

   If demo users seeded with an older release cannot sign in with the temporary password, repair only accounts that still have the old seed hash and are marked for a first password change:

   ```powershell
   sqlcmd -b -I -S "(localdb)\MSSQLLocalDB" -E -C -d HR_PeopleHub -i ".\database\fix_demo_passwords.sql"
   ```

   If the schema run fails on a brand-new install, it may leave a partial database. Delete that partial `HR_PeopleHub` database only if it contains no data you need, then run the schema and seed commands again. The schema script isn't a migration and can't be rerun over partially created tables.

4. Start the backend in one terminal:

   ```powershell
   Set-Location backend
   php artisan serve
   ```

5. Start the separate frontend in another terminal. Tailwind is installed with the frontend dependencies:

   ```powershell
   Set-Location frontend
   npm install
   npm run dev
   ```

   Open `http://localhost:5173`. Vite proxies `/api` requests to Laravel at `http://127.0.0.1:8000`.

### Production frontend

From `frontend/`, run `npm run build`; Vite and the Tailwind plugin compile the page styles into `frontend/dist`. Serve that directory as the static frontend and route `/api` and `/avatars` to Laravel. If the API uses another origin, set `VITE_API_BASE_URL` before building.

## Demo accounts

All seeded accounts use the temporary password `password` and have `MustChangePassword` enabled. Sign in and choose a new password of at least 12 characters.

| Username | Role | Linked employee |
|---|---|---|
| `admin` | Admin | None |
| `hr` | HR | Harper Reed |
| `manager1` | Manager | Jordan Lee |
| `manager2` | Manager | Riley Morgan |
| `staff1` | Staff | Avery Chen |
| `staff2` | Staff | Noah Patel |
| `staff3` | Staff | Mia Wilson |
| `staff4` | Staff | Ethan Brown |
| `staff5` | Staff | Sophia Davis |
| `staff6` | Staff | Liam Garcia |

The seed script assigns staff1–staff3 to manager1 and staff4–staff6 to manager2. HR, the managers, and staff have linked employee records.

## SQL business rules

- `fn_WorkingDays` counts weekdays and subtracts active holidays. `fn_CalcIncomeTax` applies progressive tax bands. `fn_GetSalaryOn` resolves historical salary for a date.
- `sp_GenerateMonthlyPayroll` uses a transaction and `sp_getapplock`, replaces only draft runs, prorates employment periods, pays approved overtime only, and floors net pay at zero.
- `sp_LockPayroll` and `sp_UnlockPayroll` require a reason and audit each state change. Triggers reject attendance and payroll edits for locked months.
- Leave triggers reject overlapping pending/approved requests, reject approvals beyond the available balance, deduct on approval, and restore on cancellation.
- Employee triggers audit salary, department, title, and status changes and maintain salary history. User role changes are audited.

## Checks

Run `database/tests.sql` after schema and seed installation to check proration, leave working days and balance transitions, overlap rejection, salary history, overtime approval, payroll totals, net pay flooring, and locked-run behavior. From `backend/`, run `php artisan test --filter=ApiAuthorizationTest` against the seeded SQL Server database for Staff salary isolation, manager report boundaries, HR payroll locking, and unauthenticated access.

Example API calls use JSON and bearer tokens:

```text
POST /api/login
GET  /api/me
POST /api/password
GET  /api/employees
GET  /api/leaves
POST /api/payroll/generate
```

Invalid input and SQL rule conflicts return `422`; unauthenticated requests return `401`; unauthorized roles or records return `403`.
