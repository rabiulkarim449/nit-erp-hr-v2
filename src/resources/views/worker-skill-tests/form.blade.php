@extends('admin.layouts.app')

@php
    use ME\Hr\Models\HrWorkerSkillTest as T;
    $t = $test;
    $rows = old('processes', $t->processes ?? []);
    if (! $t->exists && ! old('processes')) {
        $rows = [[], [], []];   // a new report starts with three empty process rows
    }
    $processNames = $processList->pluck('name');
    $machineNames = $machineList->pluck('name');
@endphp

@section('title')
<title>{{ $t->exists ? 'Edit' : 'New' }} Worker Skill Test</title>
@endsection

@push('css')
<style>
    .sec-card { border-radius: 12px; border: 1px solid #eef0f4; margin-bottom: 16px; }
    .sec-card .card-header { background: #f8f9fb; font-weight: 700; font-size: 14px; border-radius: 12px 12px 0 0; }
    .wst-rows th { font-size: 12px; text-align: center; vertical-align: middle; white-space: nowrap; }
    .wst-rows td { vertical-align: middle; padding: 3px; }
    .wst-rows input.form-control, .wst-rows select.form-control { padding: 2px 4px; font-size: 13px; }
    .wst-rows .n { width: 64px; text-align: right; }
    .wst-rows .cy { width: 52px; text-align: right; }
    .wst-eff { background: #f1f3f6 !important; font-weight: 700; text-align: right; min-width: 70px; }
    .wst-hint { font-size: 11px; color: #6b7280; }
</style>
@endpush

@section('contents')
<div class="flex-grow-1">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">{{ $t->exists ? 'Edit' : 'New' }} Worker Skill Test
            @if($t->exists)<small class="text-muted">— {{ $t->report_no }} · <span class="badge {{ $t->status_badge }}">{{ $t->status_label }}</span></small>@endif
        </h4>
        <div>
            @if($t->exists)
                @can('hr_worker_skill_test.view')
                    <a href="{{ route('hr-center.worker-skill-tests.print', $t->id) }}" target="_blank" class="btn btn-sm ui-act ui-act-print" title="Print / PDF"><i class="fa-solid fa-print"></i> Print</a>
                @endcan
            @endif
            <a href="{{ route('hr-center.worker-skill-tests.index') }}" class="btn btn-sm btn-icon ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i></a>
        </div>
    </div>

    @if($t->status === 'rejected')
        <div class="alert alert-danger py-2"><strong>Rejected by {{ \ME\Hr\Models\HrWorkerSkillTest::STEPS[$t->rejected_step][0] ?? '' }}:</strong> {{ $t->reject_reason }} — fix and Submit again.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ $t->exists ? route('hr-center.worker-skill-tests.update', $t->id) : route('hr-center.worker-skill-tests.store') }}" id="wstForm">
        @csrf
        @if($t->exists) @method('PUT') @endif

        <div class="card sec-card">
            <div class="card-header">Applicant Information</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Applicant Name <span class="text-danger">*</span></label>
                        <input type="text" name="applicant_name" class="form-control form-control-sm" maxlength="150" value="{{ old('applicant_name', $t->applicant_name) }}" required>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control form-control-sm" maxlength="30" value="{{ old('contact_number', $t->contact_number) }}">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Present Factory Name</label>
                        <input type="text" name="present_factory" class="form-control form-control-sm" maxlength="150" value="{{ old('present_factory', $t->present_factory) }}">
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="form-label mb-1">Present Address</label>
                        <input type="text" name="present_address" class="form-control form-control-sm" maxlength="500" value="{{ old('present_address', $t->present_address) }}">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Job Experience</label>
                        <input type="text" name="job_experience" class="form-control form-control-sm" maxlength="100" placeholder="e.g. 2 years" value="{{ old('job_experience', $t->job_experience) }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Department</label>
                        <select name="department_id" id="wstDept" class="form-control form-control-sm">
                            <option value="">— Select —</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}" @selected((string) old('department_id', $t->department_id) === (string) $d->id)>{{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Section</label>
                        <select name="section_id" id="wstSection" class="form-control form-control-sm">
                            <option value="">— Select —</option>
                            @foreach($sections as $s)<option value="{{ $s->id }}" data-dept="{{ $s->department_id }}" @selected((string) old('section_id', $t->section_id) === (string) $s->id)>{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Designation</label>
                        <select name="designation_id" id="wstDesig" class="form-control form-control-sm">
                            <option value="">— Select —</option>
                            @foreach($designations as $d)<option value="{{ $d->id }}" data-dept="{{ $d->department_id }}" @selected((string) old('designation_id', $t->designation_id) === (string) $d->id)>{{ $d->name }}</option>@endforeach
                        </select>
                        <div class="wst-hint">The employee is added with this after the final approval.</div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Interview Date <span class="text-danger">*</span></label>
                        <input type="date" name="interview_date" class="form-control form-control-sm" value="{{ old('interview_date', optional($t->interview_date)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Date of Joining</label>
                        <input type="date" name="joining_date" class="form-control form-control-sm" value="{{ old('joining_date', optional($t->joining_date)->format('Y-m-d')) }}">
                        <div class="wst-hint">Can stay blank until the worker is selected.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card sec-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Skill Test Details</span>
                <button type="button" class="btn btn-sm ui-act ui-act-create" id="wstAdd" title="Add Row"><i class="fa-solid fa-plus"></i> Add Row</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm wst-rows mb-1">
                        <thead class="thead-light">
                            <tr>
                                <th rowspan="2">#</th>
                                <th rowspan="2" style="min-width:160px">Process Name</th>
                                <th rowspan="2" style="min-width:120px">M/C Name</th>
                                <th rowspan="2">Production<br>Qty</th>
                                <th colspan="{{ T::CYCLES }}">Cycle Time (sec)</th>
                                <th rowspan="2">Avg<br>Time</th>
                                <th rowspan="2">Capacity<br>(pcs/hr)</th>
                                <th rowspan="2">Std Target<br>(pcs/hr)</th>
                                <th rowspan="2">Eff%</th>
                                <th rowspan="2" style="min-width:110px">Remarks</th>
                                <th rowspan="2"></th>
                            </tr>
                            <tr>@for($c = 1; $c <= T::CYCLES; $c++)<th>{{ $c }}</th>@endfor</tr>
                        </thead>
                        <tbody id="wstBody">
                            @foreach($rows as $i => $r)
                                @include('hr::worker-skill-tests.partials.row', ['i' => $i, 'r' => $r])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="wst-hint">Eff% = Capacity ÷ Std Target × 100 (worked out by itself). Avg Time and Capacity are typed in; the grey hint in Avg Time is the average of the five readings.</div>
            </div>
        </div>

        <div class="card sec-card">
            <div class="card-header">Final Assessment</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Overall Grade</label>
                        <input type="text" name="overall_grade" class="form-control form-control-sm" maxlength="20" value="{{ old('overall_grade', $t->overall_grade) }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Salary</label>
                        <input type="number" step="0.01" min="0" name="salary" class="form-control form-control-sm" value="{{ old('salary', $t->salary !== null ? (float) $t->salary : '') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="text-right mb-4">
            <button type="submit" name="action" value="draft" class="btn btn-sm ui-act ui-act-save" formnovalidate><i class="fa-solid fa-floppy-disk"></i> Save Draft</button>
            <button type="submit" name="action" value="submit" class="btn btn-sm btn-primary" onclick="return confirm('Submit this skill test for approval (I.E & Planning first)?');"><i class="fa-solid fa-paper-plane"></i> Submit</button>
        </div>
    </form>

    <template id="wstRowTpl">@include('hr::worker-skill-tests.partials.row', ['i' => '__i__', 'r' => []])</template>
</div>
@endsection

@push('js')
<script>
(function () {
    const num = (el) => el && el.value !== '' && !isNaN(el.value) ? parseFloat(el.value) : null;
    const body = document.getElementById('wstBody');
    let next = {{ count($rows) }};

    function renumber() {
        body.querySelectorAll('tr[data-row]').forEach(function (tr, k) { tr.querySelector('.wst-no').textContent = k + 1; });
    }
    function calcRow(tr) {
        const cap = num(tr.querySelector('.wst-cap')), std = num(tr.querySelector('.wst-std'));
        tr.querySelector('.wst-eff').textContent = cap !== null && std ? (Math.round(cap / std * 10000) / 100).toFixed(2) + '%' : '';
        const cy = Array.from(tr.querySelectorAll('.cy')).map(num).filter(v => v !== null);
        tr.querySelector('.wst-avg').placeholder = cy.length ? (Math.round(cy.reduce((a, b) => a + b, 0) / cy.length * 100) / 100).toString() : '';
    }
    document.getElementById('wstAdd').addEventListener('click', function () {
        const html = document.getElementById('wstRowTpl').innerHTML.replace(/__i__/g, next++);
        body.insertAdjacentHTML('beforeend', html);
        renumber();
    });
    body.addEventListener('click', function (e) {
        const b = e.target.closest('.wst-del');
        if (!b) return;
        if (body.querySelectorAll('tr[data-row]').length > 1) b.closest('tr').remove(); else b.closest('tr').querySelectorAll('input, select').forEach(i => i.value = '');
        renumber();
    });
    body.addEventListener('input', function (e) { const tr = e.target.closest('tr[data-row]'); if (tr) calcRow(tr); });
    body.querySelectorAll('tr[data-row]').forEach(calcRow);

    // Section and designation lists follow the department.
    const dept = document.getElementById('wstDept'), sec = document.getElementById('wstSection');
    const desig = document.getElementById('wstDesig');
    function filterSections() {
        [sec, desig].forEach(function (sel) {
            Array.from(sel.options).forEach(function (o) {
                if (!o.value) return;
                // A designation with no department fits every department.
                const show = !dept.value || !o.dataset.dept || o.dataset.dept === dept.value;
                o.hidden = !show;
                if (!show && o.selected) sel.value = '';
            });
        });
    }
    dept.addEventListener('change', filterSections);
    filterSections();
})();
</script>
@endpush
