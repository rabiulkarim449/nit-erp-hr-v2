{{-- Personal File → "Personal Info Update" (কর্মীর ব্যক্তিগত তথ্য হালনাগাদ ফর্ম).
     What the system has is filled in; the rest is left blank for the worker to write by hand and sign. --}}
@php
    $iuCompany = hr_factory('bn_name') ?? hr_factory('name') ?? general()->name;
    $iuAddress = hr_factory('bn_address') ?? hr_factory('address') ?? general()->address;
    $iuDesig = optional($employee->designation);
    $iuBasic = $employee->basicInfo;
    $iuJoin = $employee->joining_date ? bn_date($employee->joining_date, 'd/m/Y') : '';
    $iuBn = fn ($v) => filled($v) ? en2bnNumber((string) $v) : '';
    $iuPrevOrg = optional($iuBasic)->bn_previous_organization ?: optional($iuBasic)->previous_organization;
    $iuDocs = [
        'এনআইডি কার্ডের ফটোকপি।',
        'জন্মনিবন্ধন সনদের ফটোকপি।',
        'পাসপোর্ট সাইজ ছবি (৪ কপি), স্ট্যাম্প সাইজ ছবি (২ কপি)।',
        'নমিনীর ছবি (২ কপি) ও এনআইডি-র ফটোকপি।',
        'শিক্ষাগত সনদের ফটোকপি।',
        'পূর্ববর্তী চাকরির অভিজ্ঞতার সনদ / ছাড়পত্র।',
        'স্বাস্থ্য পরীক্ষার সনদ (ফিটনেস সার্টিফিকেট)।',
        'বর্তমান ঠিকানার প্রমাণ (বাড়িভাড়ার চুক্তি / ইউটিলিটি বিল)।',
    ];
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

<div class="iu">
    <div class="iu-head">
        @if(report_logo_url())<img src="{{ report_logo_url() }}" alt="Logo">@endif
        <div>
            <h1>{{ $iuCompany }}</h1>
            <p>{{ $iuAddress }}</p>
        </div>
    </div>

    <h2>কর্মীর ব্যক্তিগত তথ্য হালনাগাদ ফর্ম</h2>
    <div>ফর্ম নং: ..................... | তারিখ: ......... / ......... / ..................</div>
    <div class="iu-note">নির্দেশনা: ফর্মটি স্পষ্ট অক্ষরে পূরণ করুন। সব তথ্য সত্য ও সঠিক হতে হবে। তথ্যে কোনো পরিবর্তন হলে ৭ দিনের মধ্যে এইচআর বিভাগকে জানাতে হবে।</div>

    <h3>১. কর্মসংক্রান্ত তথ্য</h3>
    <table>
        <tr><th class="iu-sl">ক্রম</th><th class="iu-desc">বিবরণ</th><th>তথ্য</th></tr>
        <tr><td>১</td><td>কর্মীর নাম (বাংলায়)</td><td class="v">{{ $employee->bn_name }}</td></tr>
        <tr><td>২</td><td>কর্মীর নাম (ইংরেজিতে, বড় হাতের অক্ষরে)</td><td class="v">{{ mb_strtoupper((string) $employee->name) }}</td></tr>
        <tr><td>৩</td><td>কর্মী আইডি / কার্ড নং</td><td class="v">{{ $employee->employee_id }}</td></tr>
        <tr><td>৪</td><td>পদবী</td><td class="v">{{ $iuDesig->bn_name ?: $iuDesig->name }}</td></tr>
        <tr><td>৫</td><td>যোগদানের তারিখ</td><td class="v">{{ $iuJoin }}</td></tr>
    </table>

    <h3>২. যোগাযোগের তথ্য</h3>
    <table>
        <tr><th class="iu-sl">ক্রম</th><th class="iu-desc">বিবরণ</th><th>তথ্য</th></tr>
        <tr><td>১</td><td>ব্যক্তিগত মোবাইল নাম্বার</td><td class="v">{{ $iuBn($employee->personal_contact) }}</td></tr>
        <tr><td>২</td><td>জরুরী মোবাইল নাম্বার</td><td class="v">{{ $iuBn($employee->emergency_contact) }}</td></tr>
        <tr><td>৩</td><td>জরুরী যোগাযোগকারীর নাম ও সম্পর্ক</td><td></td></tr>
        <tr><td>৪</td><td>ইমেইল (যদি থাকে)</td><td></td></tr>
    </table>

    <div class="iu-keep">
        <h3>৩. বর্তমান ঠিকানা</h3>
        <table>
            <tr><th style="width:42%">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>বাসা / হোল্ডিং নং ও গ্রাম / মহল্লা</td><td class="v">{{ $employee->present_village_bn ?: $employee->present_village }}</td></tr>
            <tr><td>ইউনিয়ন / ওয়ার্ড</td><td></td></tr>
            <tr><td>থানা / উপজেলা</td><td class="v">{{ $employee->present_upazila_bn ?: $employee->present_upazila }}</td></tr>
            <tr><td>জেলা</td><td class="v">{{ $employee->present_district_bn ?: $employee->present_district }}</td></tr>
            <tr><td>বর্তমান বাড়ি মালিকের নাম</td><td></td></tr>
            <tr><td>বাড়ি মালিকের মোবাইল নম্বর</td><td></td></tr>
            <tr><td>এই ঠিকানায় বসবাসের সময়কাল</td><td></td></tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>৪. স্থায়ী ঠিকানা</h3>
        <table>
            <tr><th style="width:42%">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>গ্রাম / মহল্লা</td><td class="v">{{ $employee->permanent_village_bn ?: $employee->permanent_village }}</td></tr>
            <tr><td>ডাকঘর ও পোস্ট কোড</td><td class="v">{{ $employee->permanent_post_office_bn ?: $employee->permanent_post_office }}</td></tr>
            <tr><td>ইউনিয়ন / ওয়ার্ড</td><td></td></tr>
            <tr><td>থানা / উপজেলা</td><td class="v">{{ $employee->permanent_upazila_bn ?: $employee->permanent_upazila }}</td></tr>
            <tr><td>জেলা</td><td class="v">{{ $employee->permanent_district_bn ?: $employee->permanent_district }}</td></tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>৫. পূর্ববর্তী চাকরির ইতিহাস</h3>
        <table>
            <tr><th class="iu-sl">ক্রম</th><th style="width:24%">প্রতিষ্ঠানের নাম</th><th style="width:16%">পদবী</th><th style="width:18%">কাজের সময়কাল (থেকে - পর্যন্ত)</th><th>চাকরি ছাড়ার কারণ</th></tr>
            <tr><td>১</td><td class="v">{{ $iuPrevOrg }}</td><td></td><td></td><td></td></tr>
            <tr><td>২</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>৩</td><td></td><td></td><td></td><td></td></tr>
        </table>
        <div style="margin-top:3px">পূর্ববর্তী চাকরির অভিজ্ঞতার মোট সময়: ......... বছর ......... মাস</div>
    </div>

    <div class="iu-keep">
        <h3>৬. সংযুক্ত কাগজপত্র (টিক দিন)</h3>
        <ul class="iu-docs">
            @foreach($iuDocs as $doc)<li><span class="iu-box"></span>{{ $doc }}</li>@endforeach
        </ul>
    </div>

    <div class="iu-keep">
        <h3>৭. ঘোষণা</h3>
        <div>আমি এই মর্মে ঘোষণা করছি যে, উপরে প্রদত্ত সকল তথ্য আমার জানামতে সত্য ও সঠিক। কোনো তথ্য ভুল বা গোপন প্রমাণিত হলে প্রতিষ্ঠানের নীতিমালা অনুযায়ী আমার বিরুদ্ধে ব্যবস্থা নেওয়া যাবে।</div>
        <table class="iu-sign" style="margin-top:6px">
            <tr>
                <td style="width:58%">কর্মীর স্বাক্ষর / টিপসই: ....................................</td>
                <td>তারিখ: ......... / ......... / .........</td>
            </tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>৮. অফিস ব্যবহারের জন্য</h3>
        <table class="iu-sign">
            <tr>
                <td style="width:58%;vertical-align:top;height:60px">তথ্য যাচাইকারীর নাম ও স্বাক্ষর</td>
                <td style="vertical-align:top">এইচআর ম্যানেজারের স্বাক্ষর</td>
            </tr>
        </table>
    </div>
</div>
