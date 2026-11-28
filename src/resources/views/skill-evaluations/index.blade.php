@extends('admin.layouts.app')

@php use ME\Hr\Models\HrSkillEvaluation as Ev; @endphp

@section('title')
<title>Operator Skill Evaluation</title>
@endsection

@section('contents')
<div class="flex-grow-1">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Operator Skill Evaluation <small class="text-muted">— অপারেটরের দক্ষতা মূল্যায়ন</small></h4>
            <div class="d-flex" style="gap:6px;">
                @can('hr_skill_evaluation.edit')
                    <button type="button" class="btn btn-sm ui-act ui-act-filter" data-toggle="collapse" data-target="#seScale" title="Grade Scale"><i class="fa-solid fa-sliders"></i> Grade Scale</button>
                @endcan
                @can('hr_skill_evaluation.add')
                    <a href="{{ route('hr-center.skill-evaluations.create') }}" class="btn btn-sm ui-act ui-act-create" title="New Evaluation"><i class="fa-solid fa-plus"></i> New Evaluation</a>
                @endcan
            </div>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
            @endif

            @can('hr_skill_evaluation.edit')
                <div class="collapse {{ $errors->has('scale') ? 'show' : '' }} mb-3" id="seScale">
                    <form method="POST" action="{{ route('hr-center.skill-evaluations.scale') }}" class="border rounded p-3 bg-light">
                        @csrf
                        <div class="font-weight-bold mb-2">Grade Scale (গ্রেড স্কেল) — minimum total marks</div>
                        <div class="d-flex flex-wrap align-items-end" style="gap:12px;">
                            @foreach($scale as $g => $min)
                                <div>
                                    <label class="form-label mb-1">Grade {{ $g }}</label>
                                    <input type="number" name="scale[{{ $g }}]" min="0" max="100" class="form-control form-control-sm" style="width:90px" value="{{ old('scale.' . $g, $min) }}">
                                </div>
                            @endforeach
                            <button class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save Scale</button>
                        </div>
                        <div class="small text-muted mt-2">A total at or above a grade's minimum gets that grade. Saved evaluations keep the grade they were given; a new scale applies to evaluations saved from now on.</div>
                    </form>
                </div>
            @endcan

            <form method="GET" class="row mb-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label mb-1">Search</label>
                    <input type="text" name="search" value="{{ $request->search }}" class="form-control form-control-sm" placeholder="Name or Employee ID...">
                </div>
                <div class="col-md-3">
                    <label class="form-label mb-1">Employee</label>
                    <select name="employee_id" class="form-control form-control-sm select2">
                        <option value="">All</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected((string) $request->employee_id === (string) $emp->id)>{{ $emp->employee_id }} — {{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label mb-1">Type</label>
                    <select name="eval_type" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach(Ev::TYPES as $k => $label)<option value="{{ $k }}" @selected($request->eval_type === $k)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label mb-1">Grade</label>
                    <select name="grade" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($scale as $g => $min)<option value="{{ $g }}" @selected($request->grade === $g)>{{ $g }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label mb-1">From</label>
                    <input type="date" name="from" value="{{ $request->from }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1">
                    <label class="form-label mb-1">To</label>
                    <input type="date" name="to" value="{{ $request->to }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm ui-act ui-act-filter" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('hr-center.skill-evaluations.index') }}" class="btn btn-sm ui-act ui-act-reset" title="Reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th width="50">SL</th>
                            <th>Test Date</th>
                            <th>Operator</th>
                            <th>Department / Line</th>
                            <th>Type</th>
                            <th>Operations</th>
                            <th class="text-right">Avg Efficiency</th>
                            <th class="text-right">Total Marks</th>
                            <th class="text-center">Grade</th>
                            <th class="text-center">Previous</th>
                            <th width="120">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($evaluations as $i => $ev)
                            <tr>
                                <td>{{ $evaluations->firstItem() + $i }}</td>
                                <td>{{ optional($ev->eval_date)->format('d M Y') }}</td>
                                <td>{{ $ev->employee_code ? $ev->employee_code . ' — ' : '' }}{{ $ev->operator_name }}@unless($ev->employee_id) <span class="badge badge-light">candidate</span>@endunless</td>
                                <td>{{ $ev->dept_line ?: '-' }}</td>
                                <td>{{ $ev->type_label }}</td>
                                <td>{{ collect($ev->operations)->pluck('name')->filter()->implode(', ') ?: '-' }}</td>
                                <td class="text-right">{{ $ev->avg_efficiency !== null ? number_format((float) $ev->avg_efficiency, 1) . '%' : '-' }}</td>
                                <td class="text-right">{{ $ev->total_score ?? '-' }}</td>
                                <td class="text-center">@if($ev->grade)<span class="badge {{ ['A' => 'badge-success', 'B' => 'badge-primary', 'C' => 'badge-warning'][$ev->grade] ?? 'badge-danger' }}" style="font-size:12px">{{ $ev->grade }}</span>@else - @endif</td>
                                <td class="text-center">{{ $ev->previous_grade ?: '-' }}</td>
                                <td class="text-center">
                                    @can('hr_skill_evaluation.view')
                                        <a href="{{ route('hr-center.skill-evaluations.print', $ev->id) }}" class="btn-custom ui-act ui-act-print" title="Print" target="_blank"><i class="fa-solid fa-print"></i></a>
                                    @endcan
                                    @can('hr_skill_evaluation.edit')
                                        <a href="{{ route('hr-center.skill-evaluations.edit', $ev->id) }}" class="btn-custom ui-act ui-act-edit" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endcan
                                    @can('hr_skill_evaluation.delete')
                                        <form method="POST" action="{{ route('hr-center.skill-evaluations.destroy', $ev->id) }}" style="display:inline" onsubmit="return confirm('Delete this evaluation?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-custom ui-act ui-act-delete" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">No evaluations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $evaluations->links() }}
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$('.select2').select2({ placeholder: 'All', allowClear: true, width: '100%' });

@if(session('printed_evaluation_id'))
    window.open('{{ route("hr-center.skill-evaluations.print", session("printed_evaluation_id")) }}', '_blank');
@endif
</script>
@endpush
