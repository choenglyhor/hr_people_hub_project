@extends('layouts.app')

@section('title', 'My Personnel Profile')

@section('content')
<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2>My Personnel Profile</h2>
        <p>Review your personal job placement, department manager, compensation tier, and update your direct contact numbers.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
    <!-- Profile Card Summary -->
    <div class="card">
        <div class="card-body" style="text-align: center; padding: 30px 20px;">
            <div style="width: 80px; height: 80px; border-radius: 50%; background: #2563eb; color: white; display: inline-flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; margin-bottom: 14px;">
                {{ strtoupper(substr($employee->FullName, 0, 1)) }}
            </div>
            <h3 style="font-size: 18px; font-weight: 800; color: var(--text-primary);">{{ $employee->FullName }}</h3>
            <div style="font-size: 13px; color: var(--primary); font-weight: 600; margin-top: 2px;">{{ $employee->JobTitle }}</div>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $employee->department ? $employee->department->DeptName : '-' }}</div>

            <div style="margin-top: 16px;">
                <span class="badge badge-{{ strtolower(str_replace(' ', '-', $employee->Status)) }}" style="padding: 6px 14px; font-size: 12px;">
                    {{ $employee->Status }} Employee
                </span>
            </div>

            <div style="border-top: 1px solid var(--border-color); margin-top: 24px; padding-top: 18px; text-align: left; font-size: 12.5px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted);">Employee ID:</span>
                    <strong>#EMP-{{ str_pad($employee->EmpID, 4, '0', STR_PAD_LEFT) }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted);">Portal Username:</span>
                    <strong>{{ $user->Username }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted);">Assigned Role:</span>
                    <strong>{{ $user->Role }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">Hire Date:</span>
                    <strong>{{ $employee->HireDate ? $employee->HireDate->format('M d, Y') : '-' }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Details and Editable Contact Form -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">Employment &amp; Contact Details</div>
            <div class="card-subtitle">Read-only employment information &amp; editable contact number</div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf

                <div class="form-row">
                    <div class="form-group">
                        <label>Full Legal Name</label>
                        <input type="text" class="form-control" value="{{ $employee->FullName }}" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Corporate Email</label>
                        <input type="text" class="form-control" value="{{ $employee->Email }}" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" class="form-control" value="{{ $employee->department ? $employee->department->DeptName : '-' }}" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Reporting Manager</label>
                        <input type="text" class="form-control" value="{{ $employee->department && $employee->department->manager ? $employee->department->manager->FullName : 'Executive Leadership' }}" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Base Monthly Compensation</label>
                        <input type="text" class="form-control" value="${{ number_format($employee->BaseSalary, 2) }}" readonly style="background-color: #f8fafc; cursor: not-allowed; font-weight: 700;">
                        <small style="color: var(--text-muted); font-size: 11px;">Salary adjustments are restricted to HR &amp; audited via SQL Trigger.</small>
                    </div>
                    <div class="form-group">
                        <label>Available Leave Balance</label>
                        <input type="text" class="form-control" value="{{ $employee->LeaveBalance }} Days" readonly style="background-color: #f8fafc; cursor: not-allowed; font-weight: 700;">
                        <small style="color: var(--text-muted); font-size: 11px;">Auto-deducted upon leave request approval.</small>
                    </div>
                </div>

                <div style="border-top: 1px dashed var(--border-color); margin: 20px 0 16px;"></div>

                <div class="form-group">
                    <label for="Phone">Personal Phone / Mobile Contact (Editable)</label>
                    <input type="text" name="Phone" id="Phone" class="form-control" value="{{ old('Phone', $employee->Phone) }}" placeholder="+1 (519) 555-0100">
                    <small style="color: var(--text-muted); font-size: 11px;">You may freely update your phone number for internal emergency communications.</small>
                </div>

                <div style="margin-top: 24px; text-align: right;">
                    <button type="submit" class="btn btn-primary">
                        Update Contact Information
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
