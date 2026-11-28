@extends('printMaster2')

@php
    use ME\Hr\Models\HrSkillEvaluation as Ev;
    $hideGeneratedNote = true;
    $e = $evaluation;
    $rows = $e->operationRows();
    $bn = fn ($v) => $v === null || $v === '' ? '' : en2bnNumber((string) $v);
    $pct = fn ($v) => $v === null ? '' : number_format((float) $v, 1) . '%';
    $company = hr_factory('bn_name') ?? hr_factory('name') ?? 'সুহানা ফ্যাশনস লিমিটেড';
    $machines = collect($rows)->pluck('machine')->filter()->unique()->implode(', ');
    $opNames = collect($rows)->pluck('name')->filter()->implode(', ');
@endphp

@section('title', 'Operator Skill Evaluation - ' . ($e->employee_code ?: $e->operator_name))

@push('css')
<style>
    @media print { @page { size: A4; margin: 12mm; } body { margin: 0; } }
    .se { font-family: 'Nikosh', 'SolaimanLipi', Arial, sans-serif; max-width: 780px; margin: auto; color: #000; font-size: 13px; }
    .se h2 { text-align: center; margin: 0; font-size: 20px; }
    .se .co { text-align: center; font-size: 15px; font-weight: 700; margin-bottom: 10px; }
    .se table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .se td, .se th { border: 1px solid #000; padding: 3px 6px; }
    .se th, .se td.l { background: #e7e6e6 !important; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .se td.c, .se th.c { text-align: center; }
    .se td.calc { background: #f2f2f2 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; text-align: center; }
    .se .sec { font-weight: 700; font-size: 14px; margin: 8px 0 3px; }
    .se .grade { font-size: 18px; font-weight: 800; text-align: center; }
    .se .sign { display: flex; justify-content: space-between; margin-top: 50px; }
    .se .sign div { width: 30%; border-top: 1px solid #000; text-align: center; padding-top: 3px; }
</style>
@endpush

@section('contents')
<div class="se">
    @if(report_logo_url())<img src="{{ report_logo_url() }}" alt="" style="display:block;height:44px;margin:0 auto 4px;object-fit:contain;">@endif
    <h2>অপারেটরের দক্ষতা মূল্যায়ন ফরম</h2>
    <div class="co">{{ $company }}</div>

    <table>
        <colgroup><col style="width:20%"><col style="width:30%"><col style="width:20%"><col style="width:30%"></colgroup>
        <tr><td class="l">অপারেটরের নাম</td><td>{{ $e->operator_name }}</td><td class="l">কর্মী আইডি</td><td>{{ $e->employee_code }}</td></tr>
        <tr><td class="l">বিভাগ ও লাইন</td><td>{{ $e->dept_line }}</td><td class="l">পরীক্ষার তারিখ</td><td>{{ $e->eval_date ? bn_date($e->eval_date, 'd-m-Y') : '' }}</td></tr>
        <tr><td class="l">পূর্ব অভিজ্ঞতা</td><td>{{ $e->experience }}</td><td class="l">পণ্যের ধরন</td><td>{{ $e->product_type }}</td></tr>
        <tr><td class="l">পরীক্ষিত মেশিন</td><td>{{ $machines }}</td><td class="l">পরীক্ষিত অপারেশন</td><td>{{ $opNames }}</td></tr>
        <tr><td class="l">মূল্যায়নের ধরন</td><td>{{ $e->type_label }}</td><td class="l">পূর্ববর্তী গ্রেড</td><td>{{ $e->previous_grade }}</td></tr>
    </table>

    <div class="sec">ব্যবহারিক পরীক্ষার ফল</div>
    <table>
        <tr><th class="c" width="40">ক্রম</th><th>অপারেশন</th><th class="c">SMV</th><th class="c">সময় (মিনিট)</th><th class="c">মোট পিস</th><th class="c">ভালো পিস</th><th class="c">ত্রুটি পিস</th><th class="c">দক্ষতা %</th></tr>
        @for($i = 0; $i < Ev::OPERATION_ROWS; $i++)
            @php $r = $rows[$i] ?? []; @endphp
            <tr>
                <td class="c">{{ $bn($i + 1) }}</td>
                <td>{{ $r['name'] ?? '' }}</td>
                <td class="c">{{ isset($r['smv']) ? number_format((float) $r['smv'], 2) : '' }}</td>
                <td class="c">{{ isset($r['minutes']) ? rtrim(rtrim(number_format((float) $r['minutes'], 1), '0'), '.') : '' }}</td>
                <td class="c">{{ $r['total'] ?? '' }}</td>
                <td class="c">{{ $r['good'] ?? '' }}</td>
                <td class="calc">{{ $r['defective'] ?? '' }}</td>
                <td class="calc">{{ $pct($r['efficiency'] ?? null) }}</td>
            </tr>
        @endfor
        <tr><td class="l" colspan="7">গড় দক্ষতা %</td><td class="calc"><strong>{{ $pct($e->avg_efficiency) }}</strong></td></tr>
    </table>

    <div class="sec">স্কোর ও গ্রেড</div>
    <table>
        <tr><th>মূল্যায়নের বিষয়</th><th class="c" width="130">সর্বোচ্চ নম্বর</th><th class="c" width="130">প্রাপ্ত নম্বর</th></tr>
        @foreach(Ev::CRITERIA as $k => [$label, $max])
            @php $v = $e->scores[$k] ?? null; @endphp
            <tr><td>{{ $label }}</td><td class="c">{{ $max }}</td><td class="c">{{ $v === null ? '' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.') }}</td></tr>
        @endforeach
        <tr><td class="l">মোট নম্বর</td><td class="l c">{{ collect(Ev::CRITERIA)->sum(fn ($c) => $c[1]) }}</td><td class="calc"><strong>{{ $e->total_score }}</strong></td></tr>
        <tr><td class="l">চূড়ান্ত গ্রেড</td><td colspan="2" class="grade">{{ $e->grade }}</td></tr>
    </table>

    @if($e->remarks)
        <div><strong>মন্তব্য:</strong> {!! nl2br(e($e->remarks)) !!}</div>
    @endif

    <table style="width:45%;margin-top:8px;">
        <tr><th class="c">গ্রেড</th><th class="c">ন্যূনতম নম্বর</th></tr>
        @foreach($scale as $g => $min)<tr><td class="c">{{ $g }}</td><td class="c">{{ $min }}</td></tr>@endforeach
    </table>

    <div class="sign"><div>মূল্যায়নকারী</div><div>প্রোডাকশন ম্যানেজার</div><div>এইচআর / অনুমোদনকারী</div></div>
</div>
@endsection
