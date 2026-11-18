@extends('layouts.app')

@section('title', 'Employee Directory & Management')

@section('content')
<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2>Personnel Directory</h2>
        <p>Manage company employees, adjust compensations (audited via SQL Trigger), and administer staff status.</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-modal-target="addEmployeeModal">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            + Add New Employee
        </button>
    </div>
</div>

<!-- Search & Filtering Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 240px;">
        <label for="empSearch">Search:</label>
        <input type="text" id="empSearch" class="form-control table-search-input" data-table="employeesTable" placeholder="Type name, email, or job title...">
    </div>

    <div class="filter-group">
        <label for="deptFilter">Department:</label>
        <select id="deptFilter" class="form-control table-select-filter" data-table="employeesTable" data-col-index="2" style="width: 200px;">
            <option value="">All Departments</option>
            @foreach($departments as $dept)
                <option value="{{ $dept->DeptName }}">{{ $dept->DeptName }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-group">
        <label for="statusFilter">Status:</label>
        <select id="statusFilter" class="form-control table-select-filter" data-table="employeesTable" data-col-index="5" style="width: 140px;">
            <option value="">All Statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Terminated">Terminated</option>
            <option value="On Leave">On Leave</option>
        </select>
    </div>
</div>

<!-- Employees Data Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="employeesTable">
            <thead>
                <tr>
                    <th>Emp ID</th>
                    <th>Employee Details</th>
                    <th>Department</th>
                    <th>Job Title</th>
                    <th>Base Salary</th>
                    <th>Status</th>
                    <th>Leave Balance</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                    <tr>
                        <td>
                            <span style="font-family: monospace; font-weight: 700; color: #64748b;">
                                #{{ str_pad($emp->EmpID, 4, '0', STR_PAD_LEFT) }}
                            </span>
                        </td>
                        <td>
                            <strong style="font-size: 13.5px;">{{ $emp->FullName }}</strong>
                            <div style="font-size: 11.5px; color: var(--text-muted);">{{ $emp->Email }}</div>
                            @if($emp->Phone)
                                <div style="font-size: 11px; color: #94a3b8;">{{ $emp->Phone }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $emp->department ? $emp->department->DeptName : '-' }}
                            @if($emp->department && $emp->department->manager)
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    Mgr: {{ $emp->department->manager->FullName }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $emp->JobTitle }}</td>
                        <td style="font-family: monospace; font-weight: 700; color: var(--text-primary);">
                            ${{ number_format($emp->BaseSalary, 2) }}
                        </td>
                        <td>
                            <span class="badge badge-{{ strtolower(str_replace(' ', '-', $emp->Status)) }}">
                                {{ $emp->Status }}
                            </span>
                        </td>
                        <td>
                            <strong>{{ $emp->LeaveBalance }}</strong> days
                        </td>
                        <td style="text-align: right;">
                            <div class="action-btn-group" style="justify-content: flex-end;">
                                <!-- Edit Button (Loads Modal) -->
                                <button type="button" 
                                        class="btn btn-sm btn-secondary"
                                        onclick='populateEditModal({{ json_encode($emp) }})'
                                        title="Edit Employee">
                                    Edit
                                </button>

                                <!-- Status Toggle Form -->
                                <form method="POST" action="{{ route('employees.toggleStatus', $emp->EmpID) }}" style="display: inline;" onsubmit="return confirm('Change status for {{ $emp->FullName }}?');">
                                    @csrf
                                    @if($emp->Status === 'Active')
                                        <input type="hidden" name="target_status" value="Inactive">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Deactivate Employee">Deactivate</button>
                                    @else
                                        <input type="hidden" name="target_status" value="Active">
                                        <button type="submit" class="btn btn-sm btn-success" title="Activate Employee">Activate</button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="data-table-empty">No employees found in directory.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: ADD NEW EMPLOYEE                                                  -->
<!-- ======================================================================== -->
<div class="modal-overlay" id="addEmployeeModal">
    <div class="modal-content modal-content-lg">
        <div class="modal-header">
            <h3>Add New Employee</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('employees.store') }}">
            @csrf

            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_fullname">Full Name *</label>
                        <input type="text" name="FullName" id="add_fullname" class="form-control" placeholder="e.g. Alexander Hamilton" required>
                    </div>
                    <div class="form-group">
                        <label for="add_email">Company Email *</label>
                        <input type="email" name="Email" id="add_email" class="form-control" placeholder="alex@peoplehub.internal" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_phone">Phone Number</label>
                        <input type="text" name="Phone" id="add_phone" class="form-control" placeholder="+1 (519) 555-0199">
                    </div>
                    <div class="form-group">
                        <label for="add_dept_id">Department *</label>
                        <select name="DeptID" id="add_dept_id" class="form-control" required>
                            <option value="">Select Department...</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->DeptID }}">{{ $dept->DeptName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_job_title">Job Title *</label>
                        <input type="text" name="JobTitle" id="add_job_title" class="form-control" placeholder="e.g. Senior Software Architect" required>
                    </div>
                    <div class="form-group">
                        <label for="add_hire_date">Hire Date *</label>
                        <input type="date" name="HireDate" id="add_hire_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_base_salary">Base Monthly Salary ($) *</label>
                        <input type="number" step="0.01" min="0" name="BaseSalary" id="add_base_salary" class="form-control" placeholder="7500.00" required>
                    </div>
                    <div class="form-group">
                        <label for="add_leave_balance">Initial Leave Balance (Days) *</label>
                        <input type="number" min="0" max="60" name="LeaveBalance" id="add_leave_balance" class="form-control" value="18" required>
                    </div>
                    <div class="form-group">
                        <label for="add_status">Status *</label>
                        <select name="Status" id="add_status" class="form-control" required>
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="On Leave">On Leave</option>
                        </select>
                    </div>
                </div>

                <!-- Optional Portal Login Credentials -->
                <div style="background: #f8fafc; border: 1px dashed var(--border-color); border-radius: 6px; padding: 14px; margin-top: 14px;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <input type="checkbox" id="create_login" name="create_login" value="1" onchange="document.getElementById('loginCredentialsRow').style.display = this.checked ? 'grid' : 'none';">
                        <label for="create_login" style="margin: 0; font-weight: 700; cursor: pointer; color: var(--text-primary);">
                            Generate Portal Login Account for this Employee
                        </label>
                    </div>

                    <div id="loginCredentialsRow" class="form-row" style="display: none;">
                        <div class="form-group">
                            <label for="add_username">Username</label>
                            <input type="text" name="username" id="add_username" class="form-control" placeholder="e.g. alex_h">
                        </div>
                        <div class="form-group">
                            <label for="add_user_role">Portal Role</label>
                            <select name="user_role" id="add_user_role" class="form-control">
                                <option value="Employee" selected>Employee (Self-Service)</option>
                                <option value="HR">HR Specialist</option>
                                <option value="Admin">System Administrator</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="add_user_password">Temporary Password</label>
                            <input type="password" name="user_password" id="add_user_password" class="form-control" placeholder="Min 6 characters">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: EDIT EMPLOYEE (Triggers SQL Server Salary Audit if altered)       -->
<!-- ======================================================================== -->
<div class="modal-overlay" id="editEmployeeModal">
    <div class="modal-content modal-content-lg">
        <div class="modal-header">
            <h3>Edit Employee Record</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="editEmployeeForm" action="">
            @csrf

            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_fullname">Full Name *</label>
                        <input type="text" name="FullName" id="edit_fullname" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email Address *</label>
                        <input type="email" name="Email" id="edit_email" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="text" name="Phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_dept_id">Department *</label>
                        <select name="DeptID" id="edit_dept_id" class="form-control" required>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->DeptID }}">{{ $dept->DeptName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_job_title">Job Title *</label>
                        <input type="text" name="JobTitle" id="edit_job_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status *</label>
                        <select name="Status" id="edit_status" class="form-control" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Terminated">Terminated</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_base_salary">Base Monthly Salary ($) *</label>
                        <input type="number" step="0.01" min="0" name="BaseSalary" id="edit_base_salary" class="form-control" required>
                        <small style="color: var(--primary); font-size: 11px;">
                            Note: Modifying salary fires the SQL Server trigger <code>trg_AuditSalaryChange</code> automatically.
                        </small>
                    </div>
                    <div class="form-group">
                        <label for="edit_leave_balance">Leave Balance (Days) *</label>
                        <input type="number" min="0" max="60" name="LeaveBalance" id="edit_leave_balance" class="form-control" required>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function populateEditModal(emp) {
    document.getElementById('editEmployeeForm').action = '/employees/' + emp.EmpID;
    document.getElementById('edit_fullname').value = emp.FullName;
    document.getElementById('edit_email').value = emp.Email;
    document.getElementById('edit_phone').value = emp.Phone || '';
    document.getElementById('edit_dept_id').value = emp.DeptID;
    document.getElementById('edit_job_title').value = emp.JobTitle;
    document.getElementById('edit_base_salary').value = emp.BaseSalary;
    document.getElementById('edit_leave_balance').value = emp.LeaveBalance;
    document.getElementById('edit_status').value = emp.Status;

    openModal('editEmployeeModal');
}
</script>
@endpush
