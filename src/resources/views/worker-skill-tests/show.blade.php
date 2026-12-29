@extends('admin.layouts.app')

@php
    use ME\Hr\Models\HrWorkerSkillTest as T;
    $t = $test;
    $trail = $t->approvalTrail();
    $n = fn ($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $stepKeys = array_keys(T::STEPS);
@endphp

@section('title')
<title>Worker Skill Test {{ $t->report_no }}</title>
@endsection

@push('css')
<style>
    .sec-card { border-radius: 12px; border: 1px solid #eef0f4; margin-bottom: 16px; }
    .sec-card .card-header { background: #f8f9fb; font-weight: 700; font-size: 14px; border-radius: 12px 12px 0 0; }
    .wst-info th { width: 170px; background: #f8f9fb; font-weight: 600; }
    .wst-steps { display: flex; gap: 10px; flex-wrap: wrap; }
    .wst-step { flex: 1 1 200px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px; background: #fff; }
    .wst-step .t { font-weight: 700; font-size: 13px; }
    .wst-step .s { font-size: 12px; color: #6b7280; margin-top: 3px; }
    .wst-step.done { border-color: #86efac; background: #f0fdf4; }
    .wst-step.now { border-color: #fbbf24; background: #fffbeb; }
    .wst-step.rej { border-color: #fca5a5; background: #fef2f2; }
    .wst-proc th, .wst-proc td { text-align: center; vertical-align: middle; font-size: 13px; }
    .wst-proc td.t { text-align: left; }
</style>
@endpush

@section('contents')
<div class="flex-grow-1">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h4 class="mb-0">Worker Skill Test — {{ $t->report_no }} <span class="badge {{ $t->status_badge }}" style="font-size:12px">{{ $t->status_label }}</span></h4>
        <div class="d-flex" style="gap:6px;">
            @can('hr_worker_skill_test.view')
                <a href="{{ route('hr-center.worker-skill-tests.print', $t->id) }}" target="_blank" class="btn btn-sm ui-act ui-act-print" title="Print"><i class="fa-solid fa-print"></i> Print</a>
                <a href="{{ route('hr-center.worker-skill-tests.print', [$t->id, 'pdf' => 1]) }}" target="_blank" class="btn btn-sm ui-act ui-act-print" title="Export PDF (choose “Save as PDF” in the print window)"><i class="fa-solid fa-file-pdf"></i> PDF</a>
            @endcan
            @if($t->isEditable())
                @can('hr_worker_skill_test.edit')
                    <a href="{{ route('hr-center.worker-skill-tests.edit', $t->id) }}" class="btn btn-sm ui-act ui-act-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                @endcan
            @endif
            <a href="{{ route('hr-center.worker-skill-tests.index') }}" class="btn btn-sm btn-icon ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i></a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    {{-- Approval steps --}}
    <div class="card sec-card">
        <div class="card-header">Approval</div>
        <div class="card-body">
            @if($t->status === 'rejected')
                <div class="alert alert-danger py-2">
                    <strong>Rejected by {{ T::STEPS[$t->rejected_step][0] ?? '' }}</strong>
                    ({{ $t->rejecter->name ?? '—' }}, {{ optional($t->rejected_at)->format('d M Y h:i A') }}):
                    {{ $t->reject_reason }}
                    <div class="small mt-1">Fix the report (Edit) and Submit again — the approval starts again from I.E &amp; Planning.</div>
                </div>
            @elseif($t->isDraft())
                <div class="alert alert-secondary py-2 mb-3">Draft — not submitted yet. Edit and press <strong>Submit</strong> to send it to I.E &amp; Planning.</div>
            @endif

            <div class="wst-steps">
                @foreach($trail as $k => $s)
                    @php
                        $i = array_search($k, $stepKeys, true);
                        $cls = $s['at'] ? 'done' : ($step === $k ? 'now' : ($t->status === 'rejected' && $t->rejected_step === $k ? 'rej' : ''));
                    @endphp
                    <div class="wst-step {{ $cls }}">
                        <div class="t">{{ $i + 1 }}. {{ $s['label'] }}</div>
                        <div class="s">
                            @if($s['at'])
                                <i class="fa-solid fa-circle-check text-success"></i> {{ $s['name'] }}<br>{{ $s['at']->format('d M Y h:i A') }}
                            @elseif($step === $k)
                                <i class="fa-solid fa-hourglass-half text-warning"></i> Waiting
                            @elseif($t->status === 'rejected' && $t->rejected_step === $k)
                                <i class="fa-solid fa-circle-xmark text-danger"></i> Rejected
                            @else
                                —
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($t->isApproved() && $t->employee)
                <div class="alert alert-success py-2 mt-3 mb-0">
                    <i class="fa-solid fa-user-plus"></i> Employee added: <strong>{{ $t->employee->employee_id }} — {{ $t->employee->name }}</strong>
                    ({{ $t->designation->name ?? '' }}{{ $t->dept_section ? ', ' . $t->dept_section : '' }}).
                    <a href="{{ route('hr-center.employees.show', $t->employee->id) }}">Open employee</a>
                    <div class="small">The report is locked.</div>
                </div>
            @endif

            @if($canAct)
                <hr>
                <div class="row">
                    <div class="col-lg-7 mb-2">
                        <form method="POST" action="{{ route('hr-center.worker-skill-tests.approve', $t->id) }}" onsubmit="return confirm('{{ $step === 'gm' ? 'Final approval: this locks the report and adds the employee. Continue?' : 'Approve as ' . T::STEPS[$step][0] . '?' }}');">
                            @csrf
                            @if($step === 'gm')
                                <div class="font-weight-bold mb-2">Final approval — the employee is added with:</div>
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label mb-1">Classification</label>
                                        <select name="employee_type" class="form-control form-control-sm">
                                            <option value="">— Select —</option>
                                            @foreach($classifications as $c)
                                                <option value="{{ $c->id }}" @selected((string) old('employee_type', $workerClass) === (string) $c->id)>{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="department_id" value="{{ $t->department_id }}">
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label mb-1">Employee ID <span class="text-danger">*</span></label>
                                        @include('hr::employees.partials.employee-id-auto', ['value' => old('employee_id', $suggestedId)])
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label mb-1">Date of Joining <span class="text-danger">*</span></label>
                                        <input type="date" name="joining_date" class="form-control form-control-sm" value="{{ old('joining_date', optional($t->joining_date)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label mb-1">Designation <span class="text-danger">*</span></label>
                                        <select name="designation_id" class="form-control form-control-sm" required>
                                            <option value="">— Select —</option>
                                            @foreach($designations as $d)
                                                <option value="{{ $d->id }}" @selected((string) old('designation_id', $t->designation_id) === (string) $d->id)>{{ $d->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="small text-muted mb-2">Department / Section: {{ $t->dept_section ?: '—' }} · Salary: {{ $t->salary !== null ? number_format((float) $t->salary) : 'from the designation' }} · Mobile: {{ $t->contact_number ?: '—' }}</div>
                            @endif
                            <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Approve as {{ T::STEPS[$step][0] }}</button>
                        </form>
                    </div>
                    <div class="col-lg-5 mb-2">
                        <form method="POST" action="{{ route('hr-center.worker-skill-tests.reject', $t->id) }}" onsubmit="return confirm('Reject this report?');">
                            @csrf
                            <label class="form-label mb-1">Reject — reason <span class="text-danger">*</span></label>
                            <textarea name="reject_reason" class="form-control form-control-sm mb-2" rows="2" maxlength="500" required>{{ old('reject_reason') }}</textarea>
                            <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-xmark"></i> Reject</button>
                        </form>
                    </div>
                </div>
            @elseif($step)
                <div class="small text-muted mt-3">Waiting for {{ T::STEPS[$step][0] }} — only a user with the “Approve: {{ T::STEPS[$step][0] }}” permission can approve or reject this step.</div>
            @endif
        </div>
    </div>

    {{-- Applicant --}}
    <div class="card sec-card">
        <div class="card-header">Applicant Information</div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-6">
                    <table class="table table-bordered table-sm wst-info mb-2">
                        <tr><th>Applicant Name</th><td>{{ $t->applicant_name }}</td></tr>
                        <tr><th>Present Factory Name</th><td>{{ $t->present_factory ?: '—' }}</td></tr>
                        <tr><th>Job Experience</th><td>{{ $t->job_experience ?: '—' }}</td></tr>
                        <tr><th>Present Address</th><td>{{ $t->present_address ?: '—' }}</td></tr>
                    </table>
                </div>
                <div class="col-lg-6">
                    <table class="table table-bordered table-sm wst-info mb-2">
                        <tr><th>Section / Department</th><td>{{ $t->dept_section ?: '—' }}</td></tr>
                        <tr><th>Designation</th><td>{{ $t->designation->name ?? '—' }}</td></tr>
                        <tr><th>Interview Date</th><td>{{ optional($t->interview_date)->format('d M Y') }}</td></tr>
                        <tr><th>Date of Joining</th><td>{{ optional($t->joining_date)->format('d M Y') ?: '—' }}</td></tr>
                        <tr><th>Contact Number</th><td>{{ $t->contact_number ?: '—' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Process rows --}}
    <div class="card sec-card">
        <div class="card-header">Skill Test Details</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm wst-proc mb-2">
                    <thead class="thead-light">
                        <tr>
                            <th rowspan="2">Process Name</th><th rowspan="2">M/C Name</th><th rowspan="2">Production Qty</th>
                            <th colspan="{{ T::CYCLES }}">Cycle Time (sec)</th>
                            <th rowspan="2">Avg Time</th><th rowspan="2">Capacity</th><th rowspan="2">Std Target</th><th rowspan="2">Eff%</th><th rowspan="2">Remarks</th>
                        </tr>
                        <tr>@for($c = 1; $c <= T::CYCLES; $c++)<th>{{ $c }}</th>@endfor</tr>
                    </thead>
                    <tbody>
                        @forelse($t->processes ?? [] as $r)
                            <tr>
                                <td class="t">{{ $r['process'] ?? '' }}</td>
                                <td>{{ $r['machine'] ?? '' }}</td>
                                <td>{{ $n($r['production_qty'] ?? null) }}</td>
                                @for($c = 0; $c < T::CYCLES; $c++)<td>{{ $n($r['cycles'][$c] ?? null) }}</td>@endfor
                                <td>{{ $n($r['avg_time'] ?? null) }}</td>
                                <td>{{ $n($r['capacity'] ?? null) }}</td>
                                <td>{{ $n($r['std_target'] ?? null) }}</td>
                                <td><strong>{{ isset($r['efficiency']) && $r['efficiency'] !== null ? $n($r['efficiency']) . '%' : '' }}</strong></td>
                                <td class="t">{{ $r['remarks'] ?? '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ 9 + T::CYCLES }}" class="text-muted">No process rows.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div><strong>Overall Grade:</strong> {{ $t->overall_grade ?: '—' }} &nbsp; · &nbsp; <strong>Salary:</strong> {{ $t->salary !== null ? number_format((float) $t->salary) : '—' }}</div>
        </div>
    </div>
</div>
@endsection
