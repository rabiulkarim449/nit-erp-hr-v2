@php
    $cell = 'border:1px solid #ccc;padding:5px 6px;text-align:center;';
    $pct = fn ($n) => ($grand['manpower_total'] ?? 0) > 0 ? number_format($n * 100 / $grand['manpower_total'], 2) : '0.00';
@endphp
<!doctype html>
<html><head><meta charset="utf-8"></head>
<body style="font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;padding:16px;background:#fff;">
    <div style="max-width:900px;margin:0 auto;">
        <div style="text-align:center;border-bottom:2px solid #1a3c8c;padding-bottom:6px;margin-bottom:10px;">
            <div style="font-size:18px;font-weight:bold;">{{ hr_factory('name') ?: (class_exists(\App\Models\General::class) ? \App\Models\General::query()->value('title') : config('app.name')) }}</div>
            <div style="font-size:15px;font-weight:bold;margin-top:6px;">Daily Manpower SFL — {{ $date->format('d M Y') }}</div>
        </div>
        <p style="font-size:13px;margin:0 0 8px;">
            <strong>Day Present</strong> = {{ $pct($grand['present_total'] ?? 0) }}% &nbsp;&nbsp;&nbsp;
            <strong>Day Absent</strong> = {{ $pct($grand['absent'] ?? 0) }}%
        </p>
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead>
                <tr style="background:#eef2f9;">
                    <th rowspan="2" style="{{ $cell }}text-align:left;">Department</th>
                    <th colspan="2" style="{{ $cell }}">Man power</th>
                    <th rowspan="2" style="{{ $cell }}">Total</th>
                    <th colspan="3" style="{{ $cell }}">Present</th>
                    <th colspan="2" style="{{ $cell }}">Others</th>
                    <th rowspan="2" style="{{ $cell }}">Remarks</th>
                </tr>
                <tr style="background:#eef2f9;">
                    @foreach(['Female', 'Male', 'Leave', 'Present', 'Total', 'Absent', 'Total'] as $h)<th style="{{ $cell }}">{{ $h }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td style="{{ $cell }}text-align:left;">{{ $row['section'] }}</td>
                        <td style="{{ $cell }}">{{ $row['female'] }}</td>
                        <td style="{{ $cell }}">{{ $row['male'] }}</td>
                        <td style="{{ $cell }}font-weight:bold;">{{ $row['manpower_total'] }}</td>
                        <td style="{{ $cell }}">{{ $row['leave'] }}</td>
                        <td style="{{ $cell }}">{{ $row['present'] }}</td>
                        <td style="{{ $cell }}font-weight:bold;">{{ $row['present_total'] }}</td>
                        <td style="{{ $cell }}">{{ $row['absent'] }}</td>
                        <td style="{{ $cell }}font-weight:bold;">{{ $row['others_total'] }}</td>
                        <td style="{{ $cell }}text-align:left;font-size:11px;">{{ $row['remarks'] ?? '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="{{ $cell }}">No employees found.</td></tr>
                @endforelse
            </tbody>
            @if(count($rows))
                <tfoot>
                    <tr style="background:#f4f6fa;font-weight:bold;">
                        <td style="{{ $cell }}text-align:left;">Grand Total</td>
                        <td style="{{ $cell }}">{{ $grand['female'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['male'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['manpower_total'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['leave'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['present'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['present_total'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['absent'] }}</td>
                        <td style="{{ $cell }}">{{ $grand['others_total'] }}</td>
                        <td style="{{ $cell }}text-align:left;font-size:11px;">{{ collect(['Off day' => $grand['off_day'] ?? 0, 'Gender not set' => $grand['gender_unset'] ?? 0])->filter()->map(fn ($n, $k) => $k . ': ' . $n)->implode(', ') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
        <p style="font-size:12px;color:#555;margin-top:12px;">
            Full report online: <a href="{{ $link }}">{{ $link }}</a><br>
            This mail is sent automatically every morning. Recipients are set in Settings &rarr; Mail Notifications.
        </p>
    </div>
</body></html>
