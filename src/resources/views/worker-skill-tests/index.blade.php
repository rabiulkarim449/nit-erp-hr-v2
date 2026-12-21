@extends('admin.layouts.app')

@php use ME\Hr\Models\HrWorkerSkillTest as T; @endphp

@section('title')
<title>Worker Skill Test</title>
@endsection

@section('contents')
<div class="flex-grow-1">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Worker Skill Test <small class="text-muted">— Interview</small></h4>
            @can('hr_worker_skill_test.add')
                <a href="{{ route('hr-center.worker-skill-tests.create') }}" class="btn btn-sm ui-act ui-act-create" title="New Skill Test"><i class="fa-solid fa-plus"></i> New Skill Test</a>
            @endcan
        </div>
        <div class="card-body">
            @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
            <form method="GET" class="row mb-3 align-items-end">
                <div class="col-md-3 mb-2">
                    <label class="form-label mb-1">Search</label>
                    <input type="text" name="search" value="{{ $request->search }}" class="form-control form-control-sm" placeholder="Name, contact number or Report No.">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="form-label mb-1">Department</label>
                    <select name="department_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($departments as $d)<option value="{{ $d->id }}" @selected((string) $request->department_id === (string) $d->id)>{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="form-label mb-1">Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach(T::STATUSES as $k => $label)<option value="{{ $k }}" @selected($request->status === $k)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-1 mb-2">
                    <label class="form-label mb-1">From</label>
                    <input type="date" name="from" value="{{ $request->from }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1 mb-2">
                    <label class="form-label mb-1">To</label>
                    <input type="date" name="to" value="{{ $request->to }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 mb-2">
                    <button class="btn btn-sm ui-act ui-act-filter" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('hr-center.worker-skill-tests.index') }}" class="btn btn-sm ui-act ui-act-reset" title="Reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th width="50">SL</th>
                            <th>Report No.</th>
                            <th>Interview Date</th>
                            <th>Applicant</th>
                            <th>Contact</th>
                            <th>Department / Section</th>
                            <th>Processes</th>
                            <th class="text-center">Grade</th>
                            <th class="text-right">Salary</th>
                            <th class="text-center">Status</th>
                            <th width="140">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tests as $i => $t)
                            <tr>
                                <td>{{ $tests->firstItem() + $i }}</td>
                                <td>{{ $t->report_no }}</td>
                                <td>{{ optional($t->interview_date)->format('d M Y') }}</td>
                                <td>{{ $t->applicant_name }}</td>
                                <td>{{ $t->contact_number ?: '-' }}</td>
                                <td>{{ $t->dept_section ?: '-' }}</td>
                                <td>{{ collect($t->processes)->pluck('process')->filter()->implode(', ') ?: '-' }}</td>
                                <td class="text-center">{{ $t->overall_grade ?: '-' }}</td>
                                <td class="text-right">{{ $t->salary !== null ? number_format((float) $t->salary) : '-' }}</td>
                                <td class="text-center"><span class="badge {{ $t->status_badge }}">{{ $t->status_label }}</span>@if($t->employee_code)<div class="small">ID {{ $t->employee_code }}</div>@endif</td>
                                <td class="text-center">
                                    @can('hr_worker_skill_test.view')
                                        <a href="{{ route('hr-center.worker-skill-tests.show', $t->id) }}" class="btn-custom ui-act ui-act-view" title="View / Approve"><i class="fa-solid fa-eye"></i></a>
                                        <a href="{{ route('hr-center.worker-skill-tests.print', $t->id) }}" class="btn-custom ui-act ui-act-print" title="Print / PDF" target="_blank"><i class="fa-solid fa-print"></i></a>
                                    @endcan
                                    @if($t->isEditable())
                                        @can('hr_worker_skill_test.edit')
                                            <a href="{{ route('hr-center.worker-skill-tests.edit', $t->id) }}" class="btn-custom ui-act ui-act-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                        @endcan
                                    @endif
                                    @if($t->isEditable())
                                        @can('hr_worker_skill_test.delete')
                                            <form method="POST" action="{{ route('hr-center.worker-skill-tests.destroy', $t->id) }}" style="display:inline" onsubmit="return confirm('Delete {{ $t->report_no }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-custom ui-act ui-act-delete" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">No skill tests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tests->links() }}
        </div>
    </div>
</div>
@endsection
