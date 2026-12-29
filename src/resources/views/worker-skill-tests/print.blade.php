@extends('printMaster2')

@php
    use ME\Hr\Models\HrWorkerSkillTest as T;
    $hideGeneratedNote = true;
    $t = $test;
    $rows = collect($t->processes ?? [])->values();
    // The last two rows of the paper form are the Note box with the worker's signature.
    $total = max(T::PRINT_ROWS - 2, $rows->count());
    $noteCols = 4 + T::CYCLES; // Avg Time … Eff% (4 columns) hold the worker's signature box
    // The paper form's heading, as the client asked ("Suhana Fashions Limited").
    $company = 'Suhana Fashions Limited.';
    $n = fn ($v, $d = 0) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, $d, '.', ''), '0'), '.');
    $date = fn ($d) => $d ? $d->format('d-M-Y') : '';
    $trail = $t->approvalTrail();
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
    .wst-main td.note { height: 80px; padding: 6px 8px 4px; text-align: left; vertical-align: top; font-size: 18px; }
    .wst-main td.note .dots { display: block; border-bottom: 2px dotted #000; height: 26px; }
    .wst-main td.note .dots + .dots { margin-top: 10px; }
    .wst-main td.wsig { height: 80px; padding: 0 10px 4px; vertical-align: bottom; }
    .wst-main td.wsig span { display: block; border-top: 1px solid #000; padding-top: 2px; font-size: 13px; }
    .wst-sign { display: flex; justify-content: space-between; margin-top: 30px; }
    .wst-sign > div { width: 17%; text-align: center; font-size: 13px; }
    .wst-sign .who { display: block; min-height: 32px; font-size: 11px; line-height: 1.25; padding-bottom: 2px; }
    .wst-sign .lbl { display: block; border-top: 1px solid #000; padding-top: 2px; }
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
                        <td rowspan="{{ $total + 2 }}" class="big">{{ $t->overall_grade }}</td>
                        <td rowspan="{{ $total + 2 }}" class="big">{{ $t->salary !== null ? number_format((float) $t->salary) : '' }}</td>
                    @endif
                    <td class="t">{{ $r['remarks'] ?? '' }}</td>
                </tr>
            @endfor
            <tr>
                <td colspan="{{ $noteCols }}" rowspan="2" class="note"><span class="dots">Note</span><span class="dots"></span></td>
                <td colspan="4" rowspan="2" class="wsig"><span>Worker Signature</span></td>
                <td></td>
            </tr>
            <tr><td></td></tr>
        </tbody>
    </table>

    {{-- Same order as the paper; an approved step shows who approved it and when, above the line. --}}
    <div class="wst-sign">
        @foreach(['lc', 'ie', 'pm', 'gm'] as $k)
            <div>
                <span class="who">@if($trail[$k]['at']){{ $trail[$k]['name'] }}<br>{{ $trail[$k]['at']->format('d-M-Y h:i A') }}@endif</span>
                <span class="lbl">{{ $trail[$k]['label'] }}</span>
            </div>
        @endforeach
    </div>
</div>
@endsection

@if($autoPrint ?? false)
    @push('js')
    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
    @endpush
@endif
