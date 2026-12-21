@extends('printMaster2')

@php
    use ME\Hr\Models\HrWorkerSkillTest as T;
    $hideGeneratedNote = true;
    $t = $test;
    $rows = collect($t->processes ?? [])->values();
    $total = max(T::PRINT_ROWS, $rows->count());
    // The paper form's heading, as the client asked ("Suhana Fashions Limited").
    $company = 'Suhana Fashions Limited.';
    $n = fn ($v, $d = 0) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, $d, '.', ''), '0'), '.');
    $date = fn ($d) => $d ? $d->format('d-M-Y') : '';
@endphp

@section('title', 'Skill Test Report - ' . $t->report_no)

@push('css')
<style>
    @media print { @page { size: A4 landscape; margin: 8mm; } body { margin: 0; } }
    .wst { font-family: 'Times New Roman', Times, serif; color: #000; max-width: 1100px; margin: auto; font-size: 12px; }
    .wst h2 { text-align: center; margin: 0; font-size: 22px; font-weight: 700; }
    .wst h3 { text-align: center; margin: 0 0 6px; font-size: 15px; font-weight: 700; }
    .wst table { border-collapse: collapse; }
    .wst td, .wst th { border: 1px solid #000; padding: 3px 4px; }
    .wst-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2px; }
    .wst-top table { border: 2px solid #000; }
    .wst-top .l { font-weight: 700; white-space: nowrap; }
    .wst-top .left { width: 43%; } .wst-top .left td.v { width: 62%; }
    .wst-top .right { width: 26%; } .wst-top .right td.v { width: 52%; }
    .wst-top td { height: 26px; }
    .wst-no { align-self: center; text-align: center; font-size: 12px; }
    .wst-main { width: 100%; border: 2px solid #000; }
    .wst-main th { font-weight: 700; text-align: center; vertical-align: middle; font-size: 11.5px; }
    .wst-main td { height: 40px; text-align: center; vertical-align: middle; }
    .wst-main td.t { text-align: left; }
    .wst-main td.big { font-size: 14px; font-weight: 700; }
    .wst-sign { display: flex; justify-content: space-between; margin-top: 60px; }
    .wst-sign div { width: 17%; border-top: 1px solid #000; text-align: center; padding-top: 2px; font-size: 13px; }
</style>
@endpush

@section('contents')
<div class="wst">
    <h2>{{ $company }}</h2>
    <h3>Skill Test Report</h3>

    <div class="wst-top">
        <table class="left">
            <tr><td class="l">Applicant Name:</td><td class="v">{{ $t->applicant_name }}</td></tr>
            <tr><td class="l">Present Factory Name:</td><td class="v">{{ $t->present_factory }}</td></tr>
            <tr><td class="l">Job Experience:</td><td class="v">{{ $t->job_experience }}</td></tr>
            <tr><td class="l">Present Address:</td><td class="v">{{ $t->present_address }}</td></tr>
        </table>
        <div class="wst-no">Report No.<br><strong>{{ $t->report_no }}</strong></div>
        <table class="right">
            <tr><td class="l">Section/Department:</td><td class="v">{{ $t->dept_section }}</td></tr>
            <tr><td class="l">Interview Date:</td><td class="v">{{ $date($t->interview_date) }}</td></tr>
            <tr><td class="l">Date Of Joining:</td><td class="v">{{ $date($t->joining_date) }}</td></tr>
            <tr><td class="l">Contact Number</td><td class="v">{{ $t->contact_number }}</td></tr>
        </table>
    </div>

    <table class="wst-main">
        <thead>
            <tr>
                <th rowspan="2" style="width:15%">Process Name</th>
                <th rowspan="2" style="width:7%">M/C Name</th>
                <th rowspan="2" style="width:6%">Production Qty</th>
                <th rowspan="2" style="width:6%">Sign</th>
                <th colspan="{{ T::CYCLES }}">Cycle Time</th>
                <th rowspan="2" style="width:4.5%">Avg Time</th>
                <th rowspan="2" style="width:4.5%">Capacity</th>
                <th rowspan="2" style="width:4.5%">Std Target</th>
                <th rowspan="2" style="width:4.5%">Eff%</th>
                <th rowspan="2" style="width:5%">Overall Grade</th>
                <th rowspan="2" style="width:6%">Salary</th>
                <th rowspan="2">Remarks</th>
            </tr>
            <tr>@for($c = 1; $c <= T::CYCLES; $c++)<th style="width:3.4%">{{ $c }}</th>@endfor</tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $total; $i++)
                @php $r = $rows[$i] ?? null; @endphp
                <tr>
                    <td class="t">{{ $r['process'] ?? '' }}</td>
                    <td>{{ $r['machine'] ?? '' }}</td>
                    <td>{{ $n($r['production_qty'] ?? null, 2) }}</td>
                    <td></td>
                    @for($c = 0; $c < T::CYCLES; $c++)<td>{{ $n($r['cycles'][$c] ?? null, 2) }}</td>@endfor
                    <td>{{ $n($r['avg_time'] ?? null, 2) }}</td>
                    <td>{{ $n($r['capacity'] ?? null, 2) }}</td>
                    <td>{{ $n($r['std_target'] ?? null, 2) }}</td>
                    <td>{{ isset($r['efficiency']) && $r['efficiency'] !== null ? $n($r['efficiency'], 2) . '%' : '' }}</td>
                    @if($i === 0)
                        <td rowspan="{{ $total }}" class="big">{{ $t->overall_grade }}</td>
                        <td rowspan="{{ $total }}" class="big">{{ $t->salary !== null ? number_format((float) $t->salary) : '' }}</td>
                    @endif
                    <td class="t">{{ $r['remarks'] ?? '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="wst-sign">
        <div>Line Chief</div>
        <div>I.E &amp; Planning</div>
        <div>Production Manager</div>
        <div>General Manager</div>
    </div>
</div>
@endsection
