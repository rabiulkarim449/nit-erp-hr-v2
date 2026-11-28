@extends('admin.layouts.app')

@php
    use ME\Hr\Models\HrSkillEvaluation as Ev;
    $e = $evaluation;
    $ops = old('operations', $e->operations ?? []);
    $scores = old('scores', $e->scores ?? []);
@endphp

@section('title')
<title>{{ $e->exists ? 'Edit' : 'New' }} Operator Skill Evaluation</title>
@endsection

@push('css')
<style>
    .sec-card { border-radius: 12px; border: 1px solid #eef0f4; margin-bottom: 16px; }
    .sec-card .card-header { background: #f8f9fb; font-weight: 700; font-size: 14px; border-radius: 12px 12px 0 0; }
    .se-calc { background: #f1f3f6 !important; font-weight: 600; text-align: right; }
    .se-ops td, .se-ops th, .se-score td, .se-score th { vertical-align: middle; }
    .se-ops input, .se-score input { min-width: 60px; }
    .se-grade { font-size: 22px; font-weight: 800; }
    .se-hint { font-size: 11px; color: #6b7280; }
</style>
@endpush

@section('contents')
<div class="flex-grow-1">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">{{ $e->exists ? 'Edit' : 'New' }} Operator Skill Evaluation <small class="text-muted">— অপারেটরের দক্ষতা মূল্যায়ন</small></h4>
        <a href="{{ route('hr-center.skill-evaluations.index') }}" class="btn btn-sm btn-icon ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i></a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ $e->exists ? route('hr-center.skill-evaluations.update', $e->id) : route('hr-center.skill-evaluations.store') }}" id="seForm">
        @csrf
        @if($e->exists) @method('PUT') @endif

        <div class="card sec-card">
            <div class="card-header">Operator</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label mb-1">Employee</label>
                        <select name="employee_id" id="seEmployee" class="form-control form-control-sm">
                            <option value="">— New candidate (no ID yet) —</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp['id'] }}" @selected((string) old('employee_id', $e->employee_id) === (string) $emp['id'])>{{ $emp['code'] }} — {{ $emp['name'] }}</option>
                            @endforeach
                        </select>
                        <div class="se-hint">Pick the employee — name, ID, department / line and previous grade fill in. For a new-hire candidate leave it blank and type the name.</div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Test Date (পরীক্ষার তারিখ) <span class="text-danger">*</span></label>
                        <input type="date" name="eval_date" class="form-control form-control-sm" value="{{ old('eval_date', optional($e->eval_date)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Evaluation Type (মূল্যায়নের ধরন) <span class="text-danger">*</span></label>
                        <select name="eval_type" class="form-control form-control-sm" required>
                            @foreach(Ev::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('eval_type', $e->eval_type) === $k)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Operator Name (অপারেটরের নাম) <span class="text-danger">*</span></label>
                        <input type="text" name="operator_name" id="seName" class="form-control form-control-sm" maxlength="150" value="{{ old('operator_name', $e->operator_name) }}" required>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="form-label mb-1">Employee ID (কর্মী আইডি)</label>
                        <input type="text" name="employee_code" id="seCode" class="form-control form-control-sm" maxlength="50" value="{{ old('employee_code', $e->employee_code) }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Department / Line (বিভাগ ও লাইন)</label>
                        <input type="text" name="dept_line" id="seLine" class="form-control form-control-sm" maxlength="150" value="{{ old('dept_line', $e->dept_line) }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label mb-1">Previous Grade (পূর্ববর্তী গ্রেড)</label>
                        <input type="text" name="previous_grade" id="sePrev" class="form-control form-control-sm" maxlength="5" value="{{ old('previous_grade', $e->previous_grade) }}">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Prior Experience (পূর্ব অভিজ্ঞতা)</label>
                        <input type="text" name="experience" class="form-control form-control-sm" maxlength="100" placeholder="e.g. ৩ বছর" value="{{ old('experience', $e->experience) }}">
                        <div class="se-hint" id="seService"></div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label mb-1">Product Type (পণ্যের ধরন)</label>
                        <input type="text" name="product_type" class="form-control form-control-sm" maxlength="100" placeholder="e.g. পোলো শার্ট" value="{{ old('product_type', $e->product_type) }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card sec-card">
            <div class="card-header">Practical Test (ব্যবহারিক পরীক্ষার ফল)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm se-ops mb-1">
                        <thead class="thead-light">
                            <tr>
                                <th width="30">#</th><th style="min-width:260px">Operation (অপারেশন)</th><th style="min-width:150px">Machine (মেশিন)</th>
                                <th width="90">SMV</th><th width="90">Time (min)</th><th width="90">Total Pcs</th><th width="90">Good Pcs</th>
                                <th width="90">Defective</th><th width="100">Efficiency %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @for($i = 0; $i < Ev::OPERATION_ROWS; $i++)
                                @php $r = $ops[$i] ?? []; @endphp
                                <tr data-row>
                                    <td class="text-center">{{ $i + 1 }}</td>
                                    <td>
                                        @if($operations->isNotEmpty())
                                            <select name="operations[{{ $i }}][operation_id]" class="form-control form-control-sm mb-1 se-op">
                                                <option value="">— From Operations Library —</option>
                                                @foreach($operations as $op)
                                                    <option value="{{ $op->id }}" data-name="{{ $op->name }}" data-smv="{{ (float) $op->smv }}" data-machine="{{ $op->machine }}" @selected((string) ($r['operation_id'] ?? '') === (string) $op->id)>{{ $op->code ? $op->code . ' — ' : '' }}{{ $op->name }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <input type="text" name="operations[{{ $i }}][name]" class="form-control form-control-sm se-name" maxlength="150" placeholder="Operation name" value="{{ $r['name'] ?? '' }}">
                                    </td>
                                    <td><input type="text" name="operations[{{ $i }}][machine]" class="form-control form-control-sm se-machine" maxlength="150" value="{{ $r['machine'] ?? '' }}"></td>
                                    <td><input type="number" step="0.001" min="0" max="99" name="operations[{{ $i }}][smv]" class="form-control form-control-sm se-smv" value="{{ $r['smv'] ?? '' }}"></td>
                                    <td><input type="number" step="0.1" min="1" max="600" name="operations[{{ $i }}][minutes]" class="form-control form-control-sm se-min" value="{{ $r['minutes'] ?? '' }}"></td>
                                    <td><input type="number" step="1" min="0" name="operations[{{ $i }}][total]" class="form-control form-control-sm se-total" value="{{ $r['total'] ?? '' }}"></td>
                                    <td><input type="number" step="1" min="0" name="operations[{{ $i }}][good]" class="form-control form-control-sm se-good" value="{{ $r['good'] ?? '' }}"></td>
                                    <td class="se-calc se-def"></td>
                                    <td class="se-calc se-eff"></td>
                                </tr>
                            @endfor
                        </tbody>
                        <tfoot><tr><th colspan="8" class="text-right">Average Efficiency (গড় দক্ষতা %)</th><th class="se-calc" id="seAvg"></th></tr></tfoot>
                    </table>
                </div>
                <div class="se-hint">Efficiency % = SMV × Good Pcs ÷ Time (minutes) × 100. Defective = Total − Good. Picking an operation fills its name, SMV and machine.</div>
            </div>
        </div>

        <div class="card sec-card">
            <div class="card-header">Score &amp; Grade (স্কোর ও গ্রেড)</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-8">
                        <table class="table table-bordered table-sm se-score mb-0">
                            <thead class="thead-light"><tr><th>মূল্যায়নের বিষয়</th><th width="110" class="text-center">সর্বোচ্চ নম্বর</th><th width="130">প্রাপ্ত নম্বর</th></tr></thead>
                            <tbody>
                                @foreach(Ev::CRITERIA as $k => [$label, $max])
                                    <tr>
                                        <td>{{ $label }}</td>
                                        <td class="text-center">{{ $max }}</td>
                                        <td><input type="number" step="0.5" min="0" max="{{ $max }}" name="scores[{{ $k }}]" class="form-control form-control-sm se-score-in" value="{{ $scores[$k] ?? '' }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr><th>মোট নম্বর</th><th class="text-center">{{ collect(Ev::CRITERIA)->sum(fn ($c) => $c[1]) }}</th><th class="se-calc" id="seTotal"></th></tr></tfoot>
                        </table>
                    </div>
                    <div class="col-lg-4">
                        <div class="border rounded p-3 text-center mb-2">
                            <div class="text-muted small">চূড়ান্ত গ্রেড</div>
                            <div class="se-grade" id="seGrade">—</div>
                        </div>
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light"><tr><th>Grade</th><th>Min Marks</th></tr></thead>
                            <tbody>@foreach($scale as $g => $min)<tr><td>{{ $g }}</td><td>{{ $min }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label mb-1">Remarks (মন্তব্য)</label>
                    <textarea name="remarks" class="form-control form-control-sm" rows="2" maxlength="2000">{{ old('remarks', $e->remarks) }}</textarea>
                </div>
            </div>
        </div>

        <div class="text-right mb-4">
            <button type="submit" class="btn btn-sm ui-act ui-act-save"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </div>
    </form>
</div>
@endsection

@push('js')
<script>
(function () {
    const employees = @json($employees->keyBy('id'));
    const scale = @json($scale);
    const fmt = (n, d) => (Math.round(n * Math.pow(10, d)) / Math.pow(10, d)).toFixed(d);
    const num = (el) => el && el.value !== '' && !isNaN(el.value) ? parseFloat(el.value) : null;

    // Employee → name, ID, department / line, previous grade, service length.
    const $emp = $('#seEmployee');
    $emp.select2({ placeholder: '— New candidate (no ID yet) —', allowClear: true, width: '100%' });
    function showService() {
        const e = employees[$emp.val()];
        document.getElementById('seService').textContent = e && e.service ? 'Service here: ' + e.service : '';
    }
    $emp.on('change', function () {
        const e = employees[this.value];
        if (e) {
            document.getElementById('seName').value = e.name || '';
            document.getElementById('seCode').value = e.code || '';
            document.getElementById('seLine').value = e.line || '';
            document.getElementById('sePrev').value = e.prev || '';
        }
        showService();
    });
    showService();

    // Operations Library → name, SMV, machine.
    document.querySelectorAll('.se-op').forEach(function (sel) {
        sel.addEventListener('change', function () {
            const o = this.selectedOptions[0], tr = this.closest('tr');
            if (!this.value) { return; }
            tr.querySelector('.se-name').value = o.dataset.name || '';
            tr.querySelector('.se-smv').value = o.dataset.smv || '';
            tr.querySelector('.se-machine').value = o.dataset.machine || '';
            calc();
        });
    });

    function calc() {
        const effs = [];
        document.querySelectorAll('tr[data-row]').forEach(function (tr) {
            const smv = num(tr.querySelector('.se-smv')), min = num(tr.querySelector('.se-min')),
                  total = num(tr.querySelector('.se-total')), good = num(tr.querySelector('.se-good'));
            tr.querySelector('.se-def').textContent = total !== null && good !== null ? (total - good) : '';
            const eff = smv !== null && min && good !== null ? smv * good / min * 100 : null;
            tr.querySelector('.se-eff').textContent = eff !== null ? fmt(eff, 1) + '%' : '';
            if (eff !== null) { effs.push(eff); }
        });
        document.getElementById('seAvg').textContent = effs.length ? fmt(effs.reduce((a, b) => a + b, 0) / effs.length, 1) + '%' : '';

        let any = false, total = 0;
        document.querySelectorAll('.se-score-in').forEach(function (i) { const v = num(i); if (v !== null) { any = true; total += v; } });
        document.getElementById('seTotal').textContent = any ? Math.round(total) : '';
        let grade = '—';
        if (any) { for (const [g, m] of Object.entries(scale).sort((a, b) => b[1] - a[1])) { if (Math.round(total) >= m) { grade = g; break; } } }
        document.getElementById('seGrade').textContent = grade;
    }
    document.getElementById('seForm').addEventListener('input', calc);
    calc();
})();
</script>
@endpush
