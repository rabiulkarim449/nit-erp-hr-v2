@extends('admin.layouts.app')

@section('title')
<title>Deleted Employee</title>
@endsection

@section('contents')
<div class="flex-grow-1">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Deleted Employee <small class="text-muted">tick and restore</small></h4>
            <a href="{{ route('hr-center.employees.index') }}" class="btn btn-sm ui-act ui-act-nav"><i class="fa-solid fa-users"></i> Employees</a>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger py-2 mb-3"><ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <form method="GET" class="row mb-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label mb-1">Search</label>
                    <input type="text" name="search" value="{{ $request->search }}" class="form-control form-control-sm" placeholder="Employee ID or Name...">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm ui-act ui-act-filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('hr-center.employees.deleted') }}" class="btn btn-sm ui-act ui-act-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>

            <form method="POST" action="{{ route('hr-center.employees.deleted.restore') }}" id="restoreForm">
                @csrf
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th style="width:36px" class="text-center"><input type="checkbox" id="tickAll" title="Tick all"></th>
                                <th>ID</th><th>Name</th><th>Designation</th><th>Department</th><th>Join Date</th>
                                <th>Deleted At</th><th>Deleted By</th><th class="text-right" title="Attendance rows still kept under this employee">Attendance rows</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                <tr>
                                    <td class="text-center"><input type="checkbox" name="logs[]" value="{{ $r['log_id'] }}" class="tick"></td>
                                    <td><strong>{{ $r['code'] ?: '—' }}</strong></td>
                                    <td>{{ $r['name'] ?: '—' }}</td>
                                    <td>{{ $r['designation'] ?? '—' }}</td>
                                    <td>{{ $r['department'] ?? '—' }}</td>
                                    <td class="text-nowrap">{{ $r['join_date'] ? \Carbon\Carbon::parse($r['join_date'])->format('d-M-Y') : '—' }}</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($r['deleted_at'])->format('d-M-Y h:i A') }}</td>
                                    <td>{{ $r['deleted_by'] ?? '—' }}</td>
                                    <td class="text-right">{{ number_format($r['attendance']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">No deleted employee to restore.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($rows->isNotEmpty())
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted"><span id="tickCount">0</span> ticked</span>
                        <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-trash-arrow-up"></i> Restore</button>
                    </div>
                @endif
            </form>
            <p class="small text-muted mt-2 mb-0">
                A deleted employee comes back with the same record and all the data they had (ID, name, department, designation, line, salary grade, joining date …),
                and their attendance, salary, leave and other records kept under them belong to them again. Tick the ones to bring back and press <strong>Restore</strong>.
            </p>
        </div>
    </div>
</div>
<script>
    (function () {
        var all = document.getElementById('tickAll'), count = document.getElementById('tickCount'), form = document.getElementById('restoreForm');
        var ticks = function () { return document.querySelectorAll('.tick'); };
        var show = function () { if (count) count.textContent = document.querySelectorAll('.tick:checked').length; };
        if (all) all.addEventListener('change', function () { ticks().forEach(function (t) { t.checked = all.checked; }); show(); });
        form.addEventListener('change', function (e) { if (e.target.classList.contains('tick')) show(); });
        form.addEventListener('submit', function (e) {
            var n = document.querySelectorAll('.tick:checked').length;
            if (!n) { e.preventDefault(); alert('Tick at least one employee to restore.'); return; }
            if (!confirm('Restore ' + n + ' employee(s)?')) e.preventDefault();
        });
    })();
</script>
@endsection
