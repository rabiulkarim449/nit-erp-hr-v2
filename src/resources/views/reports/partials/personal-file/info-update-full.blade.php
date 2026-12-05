{{-- Personal File → "Personal Info Update (Full)" (কর্মীর ব্যক্তিগত তথ্য হালনাগাদ ফর্ম, full version).
     What the system has is filled in; the rest is left blank for the worker to write by hand and sign. --}}
@php
    $iuDesig = optional($employee->designation);
    $iuBasic = optional($employee->basicInfo);
    $iuSalary = optional($employee->salaryInfo);
    $iuNom = optional($employee->nomineeRecord);
    $iuBn = fn ($v) => filled($v) ? en2bnNumber((string) $v) : '';
    $iuPick = fn ($bn, $en) => filled($bn) ? $bn : $en;
    $iuJoin = $employee->joining_date ? bn_date($employee->joining_date, 'd/m/Y') : '';
    $iuDob = $iuBasic->birth_date ? bn_date($iuBasic->birth_date, 'd/m/Y') : '';
    $iuAge = $iuBasic->birth_date ? en2bnNumber((string) \Illuminate\Support\Carbon::parse($iuBasic->birth_date)->age) . ' বছর' : '';
    $iuWorkPlace = collect([
        $iuPick(optional($employee->department)->bn_name, optional($employee->department)->name),
        $iuPick(optional($employee->section)->bn_name, optional($employee->section)->name),
        optional($employee->floorLine)->line_name,
    ])->filter(fn ($v) => filled($v))->implode(' / ');
    $iuSex = $iuBasic->sex_id ? \ME\Hr\Models\HrSex::find($iuBasic->sex_id) : null;
    $iuMarital = $iuBasic->marital_status_id ? \ME\Hr\Models\HrMaritalStatus::find($iuBasic->marital_status_id) : null;
    $iuNation = $iuBasic->nationality_country_id ? \ME\Hr\Models\HrGeoLocation::find($iuBasic->nationality_country_id) : null;
    $iuPay = $iuSalary->payment_method_id ? \ME\Hr\Models\HrPaymentMethod::find($iuSalary->payment_method_id) : null;
    $iuChildren = ($iuBasic->children_boys || $iuBasic->children_girls)
        ? en2bnNumber((string) ((int) $iuBasic->children_boys + (int) $iuBasic->children_girls)) . ' (ছেলে ' . en2bnNumber((string) (int) $iuBasic->children_boys) . ', মেয়ে ' . en2bnNumber((string) (int) $iuBasic->children_girls) . ')'
        : '';
    $iuNomAddress = collect([
        $iuPick($iuNom->bn_village, $iuNom->village),
        $iuPick($iuNom->bn_post_office, $iuNom->post_office),
        $iuPick(optional($iuNom->district)->bn_name, optional($iuNom->district)->name),
    ])->filter(fn ($v) => filled($v))->implode(', ');
    $iuPrevOrg = $iuPick($iuBasic->bn_previous_organization, $iuBasic->previous_organization);
    $iuRefName = $iuPick($iuBasic->bn_reference_name, $iuBasic->reference_name);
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

<div class="iu">
    @include('hr::reports.partials.personal-file.info-update-head')

    <h2>কর্মীর ব্যক্তিগত তথ্য হালনাগাদ ফর্ম</h2>
    <div>ফর্ম নং: ..................... | তারিখ: ......... / ......... / ..................</div>
    <div class="iu-note">নির্দেশনা: ফর্মটি স্পষ্ট অক্ষরে পূরণ করুন। সব তথ্য সত্য ও সঠিক হতে হবে। তথ্যে কোনো পরিবর্তন হলে ৭ দিনের মধ্যে এইচআর বিভাগকে জানাতে হবে।</div>

    <h3>১. কর্মসংক্রান্ত তথ্য</h3>
    <table>
        <tr><th class="iu-sl">ক্রম</th><th class="iu-desc">বিবরণ</th><th>তথ্য</th></tr>
        <tr><td>১</td><td>কর্মীর নাম (বাংলায়)</td><td class="v">{{ $employee->bn_name }}</td></tr>
        <tr><td>২</td><td>কর্মীর নাম (ইংরেজিতে, বড় হাতের অক্ষরে)</td><td class="v">{{ mb_strtoupper((string) $employee->name) }}</td></tr>
        <tr><td>৩</td><td>কর্মী আইডি / কার্ড নং</td><td class="v">{{ $employee->employee_id }}</td></tr>
        <tr><td>৪</td><td>পদবী</td><td class="v">{{ $iuPick($iuDesig->bn_name, $iuDesig->name) }}</td></tr>
        <tr><td>৫</td><td>বিভাগ / সেকশন / লাইন নং</td><td class="v">{{ $iuWorkPlace }}</td></tr>
        <tr><td>৬</td><td>গ্রেড</td><td class="v">{{ $iuBn($employee->grade) }}</td></tr>
        <tr><td>৭</td><td>যোগদানের তারিখ</td><td class="v">{{ $iuJoin }}</td></tr>
        <tr><td>৮</td><td>নিয়োগের ধরন (স্থায়ী / শিক্ষানবিশ / অস্থায়ী)</td><td></td></tr>
    </table>

    <h3>২. ব্যক্তিগত তথ্য</h3>
    <table>
        <tr><th class="iu-sl">ক্রম</th><th class="iu-desc">বিবরণ</th><th>তথ্য</th></tr>
        <tr><td>১</td><td>পিতার নাম</td><td class="v">{{ $iuPick($iuBasic->bn_father_name, $iuBasic->father_name) }}</td></tr>
        <tr><td>২</td><td>মাতার নাম</td><td class="v">{{ $iuPick($iuBasic->bn_mother_name, $iuBasic->mother_name) }}</td></tr>
        <tr><td>৩</td><td>বৈবাহিক অবস্থা</td><td class="v">{{ $iuPick(optional($iuMarital)->bn_name, optional($iuMarital)->name) }}</td></tr>
        <tr><td>৪</td><td>স্বামী / স্ত্রীর নাম</td><td class="v">{{ $iuPick($iuBasic->bn_spouse_name, $iuBasic->spouse_name) }}</td></tr>
        <tr><td>৫</td><td>সন্তানের সংখ্যা</td><td class="v">{{ $iuChildren }}</td></tr>
        <tr><td>৬</td><td>লিঙ্গ</td><td class="v">{{ $iuPick(optional($iuSex)->bn_name, optional($iuSex)->name) }}</td></tr>
        <tr><td>৭</td><td>জন্মতারিখ</td><td class="v">{{ $iuDob }}</td></tr>
        <tr><td>৮</td><td>বয়স</td><td class="v">{{ $iuAge }}</td></tr>
        <tr><td>৯</td><td>রক্তের গ্রুপ</td><td class="v">{{ $iuBasic->blood_group }}</td></tr>
        <tr><td>১০</td><td>জাতীয়তা</td><td class="v">{{ $iuPick(optional($iuNation)->bn_name, optional($iuNation)->name) }}</td></tr>
        <tr><td>১১</td><td>শিক্ষাগত যোগ্যতা</td><td class="v">{{ $iuPick($iuBasic->bn_educational_experience, $iuBasic->educational_experience) }}</td></tr>
        <tr><td>১২</td><td>এন আই ডি নাম্বার</td><td class="v">{{ $iuBn($iuBasic->national_id_no) }}</td></tr>
        <tr><td>১৩</td><td>জন্মনিবন্ধন নম্বর (এনআইডি না থাকলে)</td><td class="v">{{ $iuBn($iuBasic->birth_registration_no) }}</td></tr>
        <tr><td>১৪</td><td>মেশিন অপারেশন / দক্ষতা (যেমন: সুইং, ফিনিশিং, কাটিং, কোয়ালিটি)</td><td></td></tr>
    </table>

    <div class="iu-keep">
        <h3>৩. যোগাযোগের তথ্য</h3>
        <table>
            <tr><th class="iu-sl">ক্রম</th><th class="iu-desc">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>১</td><td>ব্যক্তিগত মোবাইল নাম্বার</td><td class="v">{{ $iuBn($employee->personal_contact) }}</td></tr>
            <tr><td>২</td><td>জরুরী মোবাইল নাম্বার</td><td class="v">{{ $iuBn($employee->emergency_contact) }}</td></tr>
            <tr><td>৩</td><td>জরুরী যোগাযোগকারীর নাম ও সম্পর্ক</td><td></td></tr>
            <tr><td>৪</td><td>ইমেইল (যদি থাকে)</td><td></td></tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>৪. বর্তমান ঠিকানা</h3>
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
        <h3>৫. স্থায়ী ঠিকানা</h3>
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
        <h3>৬. পূর্ববর্তী চাকরির ইতিহাস</h3>
        <table>
            <tr><th class="iu-sl">ক্রম</th><th style="width:24%">প্রতিষ্ঠানের নাম</th><th style="width:16%">পদবী</th><th style="width:18%">কাজের সময়কাল (থেকে - পর্যন্ত)</th><th>চাকরি ছাড়ার কারণ</th></tr>
            <tr><td>১</td><td class="v">{{ $iuPrevOrg }}</td><td></td><td></td><td></td></tr>
            <tr><td>২</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>৩</td><td></td><td></td><td></td><td></td></tr>
        </table>
        <div style="margin-top:3px">পূর্ববর্তী চাকরির অভিজ্ঞতার মোট সময়: ......... বছর ......... মাস</div>
    </div>

    <div class="iu-keep">
        <h3>৭. নমিনীর তথ্য</h3>
        <table>
            <tr><th class="iu-sl">ক্রম</th><th style="width:22%">নমিনীর নাম</th><th style="width:11%">সম্পর্ক</th><th style="width:8%">বয়স</th><th style="width:18%">এনআইডি / জন্মনিবন্ধন নং</th><th style="width:16%">মোবাইল নম্বর</th><th>প্রাপ্য অংশ (%)</th></tr>
            <tr>
                <td>১</td>
                <td class="v">{{ $iuPick($iuNom->bn_name, $iuNom->name) }}</td>
                <td class="v">{{ $iuPick($iuNom->bn_relation, $iuNom->relation) }}</td>
                <td class="v">{{ $iuBn($iuNom->age) }}</td>
                <td class="v">{{ $iuBn($iuNom->nid_no) }}</td>
                <td class="v">{{ $iuBn($iuNom->mobile_no) }}</td>
                <td></td>
            </tr>
            <tr><td>২</td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        </table>
        <div style="margin-top:3px">নমিনীর ঠিকানা: @if($iuNomAddress)<strong>{{ $iuNomAddress }}</strong>@else .................................................................................................. @endif</div>
    </div>

    <div class="iu-keep">
        <h3>৮. পরিবারের সদস্যদের তথ্য</h3>
        <table>
            <tr><th class="iu-sl">ক্রম</th><th style="width:36%">নাম</th><th style="width:18%">সম্পর্ক</th><th style="width:11%">বয়স</th><th>পেশা / পড়াশোনা</th></tr>
            <tr><td>১</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>২</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>৩</td><td></td><td></td><td></td><td></td></tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>৯. বেতন ও ব্যাংক / মোবাইল ব্যাংকিং তথ্য</h3>
        <table>
            <tr><th style="width:62%">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>বেতন গ্রহণের মাধ্যম (ব্যাংক / বিকাশ / নগদ / রকেট / নগদ টাকা)</td><td class="v">{{ $iuPick(optional($iuPay)->bn_name, optional($iuPay)->name) }}</td></tr>
            <tr><td>ব্যাংকের নাম ও শাখা</td><td></td></tr>
            <tr><td>অ্যাকাউন্ট নম্বর / মোবাইল ওয়ালেট নম্বর</td><td class="v">{{ $iuBn($iuSalary->bank_ac_or_phone) }}</td></tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>১০. সংযুক্ত কাগজপত্র (টিক দিন)</h3>
        <ul class="iu-docs">
            @foreach($iuDocs as $doc)<li><span class="iu-box"></span>{{ $doc }}</li>@endforeach
        </ul>
    </div>

    <h3>১১. যাচাই ও নিরাপত্তা</h3>
    <div class="iu-keep">
        <div style="font-weight:700;margin:2px 0 3px">ক. রেফারেন্স (পূর্ববর্তী নিয়োগকর্তা বা পরিচিত ব্যক্তি)</div>
        <table>
            <tr><th class="iu-sl">ক্রম</th><th style="width:30%">নাম</th><th style="width:33%">সম্পর্ক / পদবী ও প্রতিষ্ঠান</th><th>মোবাইল নম্বর</th></tr>
            <tr>
                <td>১</td>
                <td class="v">{{ $iuRefName }}</td>
                <td class="v">{{ $iuPick($iuBasic->bn_reference_designation, $iuBasic->reference_designation) }}</td>
                <td class="v">{{ $iuBn($iuPick($iuBasic->bn_reference_mobile_no, $iuBasic->reference_mobile_no)) }}</td>
            </tr>
            <tr><td>২</td><td></td><td></td><td></td></tr>
        </table>
    </div>
    <div class="iu-keep">
        <div style="font-weight:700;margin:8px 0 3px">খ. চারিত্রিক সনদ (স্থানীয় চেয়ারম্যান / মেম্বার / কাউন্সিলর)</div>
        <table>
            <tr><th style="width:62%">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>সনদ প্রদানকারীর নাম ও পদবী</td><td></td></tr>
            <tr><td>ইউনিয়ন / ওয়ার্ড / সিটি কর্পোরেশন</td><td></td></tr>
            <tr><td>সনদের তারিখ</td><td></td></tr>
            <tr><td>সনদ জমা দেওয়া হয়েছে কি না (হ্যাঁ / না)</td><td></td></tr>
        </table>
    </div>
    <div class="iu-keep">
        <div style="font-weight:700;margin:8px 0 3px">গ. পুলিশ ভেরিফিকেশন (প্রতিষ্ঠানের নীতিতে প্রযোজ্য হলে)</div>
        <table>
            <tr><th style="width:62%">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>ভেরিফিকেশনের অবস্থা (আবেদন করা হয়েছে / সম্পন্ন / প্রযোজ্য নয়)</td><td></td></tr>
            <tr><td>থানা</td><td></td></tr>
            <tr><td>ভেরিফিকেশনের তারিখ ও রেফারেন্স নং</td><td></td></tr>
        </table>
        <ul class="iu-docs" style="columns:1;margin-top:4px">
            <li><span class="iu-box"></span>চারিত্রিক সনদের ফটোকপি সংযুক্ত</li>
            <li><span class="iu-box"></span>পুলিশ ভেরিফিকেশন রিপোর্টের কপি সংযুক্ত (প্রযোজ্য হলে)</li>
        </ul>
    </div>

    <div class="iu-keep">
        <h3>১২. ঘোষণা</h3>
        <div>আমি এই মর্মে ঘোষণা করছি যে, উপরে প্রদত্ত সকল তথ্য আমার জানামতে সত্য ও সঠিক। কোনো তথ্য ভুল বা গোপন প্রমাণিত হলে প্রতিষ্ঠানের নীতিমালা অনুযায়ী আমার বিরুদ্ধে ব্যবস্থা নেওয়া যাবে।</div>
        <table class="iu-sign" style="margin-top:6px">
            <tr>
                <td style="width:58%">কর্মীর স্বাক্ষর / টিপসই: ....................................</td>
                <td>তারিখ: ......... / ......... / .........</td>
            </tr>
        </table>
    </div>

    <div class="iu-keep">
        <h3>১৩. অফিস ব্যবহারের জন্য</h3>
        <table>
            <tr><th style="width:50%">বিবরণ</th><th>তথ্য</th></tr>
            <tr><td>তথ্য যাচাইকারীর নাম ও পদবী</td><td></td></tr>
            <tr><td>ডাটাবেস / ইআরপি-তে এন্ট্রি সম্পন্ন (হ্যাঁ / না)</td><td></td></tr>
            <tr><td>এন্ট্রির তারিখ</td><td></td></tr>
            <tr><td>এইচআর ম্যানেজারের স্বাক্ষর</td><td></td></tr>
            <tr><td>মন্তব্য</td><td></td></tr>
        </table>
    </div>
</div>
