{{-- Personal Info Update (Short / Full): shared styles and the company header. Opens nothing. --}}
@php
    $iuCompany = hr_factory('bn_name') ?? hr_factory('name') ?? general()->name;
    $iuAddress = hr_factory('bn_address') ?? hr_factory('address') ?? general()->address;
@endphp
<style>
    .iu { font-family: 'Nikosh', 'SolaimanLipi', Arial, sans-serif; color: #000; font-size: 13px; line-height: 1.35; }
    .iu .iu-head { display: flex; align-items: center; justify-content: center; gap: 14px; margin-bottom: 10px; }
    .iu .iu-head img { height: 62px; max-width: 110px; object-fit: contain; }
    .iu .iu-head h1 { margin: 0; font-size: 26px; font-weight: 800; }
    .iu .iu-head p { margin: 2px 0 0; font-size: 13px; }
    .iu h2 { font-size: 16px; font-weight: 800; margin: 6px 0 2px; }
    .iu h3 { font-size: 14.5px; font-weight: 800; margin: 10px 0 4px; }
    .iu .iu-note { font-style: italic; margin: 4px 0 4px; }
    .iu table { width: 100% !important; border-collapse: collapse !important; table-layout: fixed; box-sizing: border-box; }
    .iu th, .iu td { border: 1px solid #000 !important; padding: 3px 6px !important; height: 22px; vertical-align: top; text-align: left; word-wrap: break-word; }
    .iu th { background: #eee !important; font-weight: 600; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .iu td.v { font-weight: 600; }
    .iu .iu-sl { width: 9%; }
    .iu .iu-desc { width: 33%; }
    .iu .iu-docs { list-style: none; padding-left: 6px; margin: 0; columns: 2; column-gap: 18px; }
    .iu .iu-docs li { margin-bottom: 2px; break-inside: avoid; }
    .iu .iu-box { display: inline-block; width: 11px; height: 11px; border: 1px solid #000; margin-right: 5px; vertical-align: -1px; }
    .iu .iu-sign td { height: 46px; vertical-align: bottom; }
    .iu .iu-keep { page-break-inside: avoid; break-inside: avoid; }
</style>

    <div class="iu-head">
        @if(report_logo_url())<img src="{{ report_logo_url() }}" alt="Logo">@endif
        <div>
            <h1>{{ $iuCompany }}</h1>
            <p>{{ $iuAddress }}</p>
        </div>
    </div>
