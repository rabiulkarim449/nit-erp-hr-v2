@extends('admin.layouts.app')

@section('title')
<title>Employee ID Rules</title>
@endsection

@php
    $names = fn ($ids, $map) => $ids ? collect($ids)->map(fn ($id) => $map[$id] ?? ('#' . $id))->implode(', ') : null;
@endphp

@section('contents')
<div class="flex-grow-1">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Employee ID Rules <small class="text-muted">— Auto Employee ID</small></h4>
            @can('hr_employee_id_rule.add')
                <a href="javascript:void(0)" class="btn btn-sm ui-act ui-act-create" data-toggle="modal" data-target="#ruleModal_new" title="New Rule"><i class="fa-solid fa-plus"></i> New Rule</a>
            @endcan
        </div>
        <div class="card-body">
            @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
            <p class="small text-muted mb-2">
                On the Employee form, picking Classification · Department · Designation fills the Employee ID with the next free number of the matching rule
                (the narrowest rule wins: one with designations before one for the whole department, before one for all departments).
                The ID can still be typed by hand. A range used up moves on to the rule's next range — add one with <strong>+ Range</strong>.
                Empty Classification / Department / Designation = All.
            </p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="thead-light">
                        <tr><th>#</th><th>Classification</th><th>Department</th><th>Designation</th><th>Range(s)</th><th class="text-right">Next ID</th><th>Status</th><th>Remarks</th><th class="text-center">Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $r)
                            <tr class="{{ $r->is_active ? '' : 'text-muted' }}">
                                <td>{{ $r->sort }}</td>
                                <td>{{ $names($r->classification_ids, $classes) ?? 'All' }}</td>
                                <td>{{ $r->department->name ?? 'All' }}</td>
                                <td>{{ $names($r->designation_ids, $designations) ?? 'All' }}</td>
                                <td class="text-nowrap">{{ $r->rangesText() }}</td>
                                <td class="text-right">@if($next[$r->id] !== null)<strong>{{ $next[$r->id] }}</strong>@else<span class="text-danger">Full</span>@endif</td>
                                <td>{!! $r->is_active ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Off</span>' !!}</td>
                                <td class="small">{{ $r->remarks }}</td>
                                <td class="text-center text-nowrap">
                                    @can('hr_employee_id_rule.edit')
                                        <a href="javascript:void(0)" class="btn-custom ui-act ui-act-edit" data-toggle="modal" data-target="#ruleModal_{{ $r->id }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endcan
                                    @can('hr_employee_id_rule.delete')
                                        <form method="POST" action="{{ route('hr-center.employee-id-rules.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('Delete rule #{{ $r->sort }}?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-custom ui-act ui-act-delete" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">No rules yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach(array_merge(auth()->user()?->can('hr_employee_id_rule.add') ? [null] : [], auth()->user()?->can('hr_employee_id_rule.edit') ? $rules->all() : []) as $r)
    @php
        $key = $r ? $r->id : 'new';
        $ranges = $r ? $r->ranges : [['start' => '', 'end' => '']];
    @endphp
    <div class="modal fade" id="ruleModal_{{ $key }}" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ $r ? route('hr-center.employee-id-rules.update', $r->id) : route('hr-center.employee-id-rules.store') }}">
                    @csrf
                    @if($r) @method('PUT') @endif
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $r ? 'Edit Rule #' . $r->sort : 'New Rule' }}</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="mb-1">Classification <small class="text-muted">(empty = All)</small></label>
                                <select name="classification_ids[]" class="form-control form-control-sm rule-select2" multiple data-placeholder="All">
                                    @foreach($classes as $id => $name)<option value="{{ $id }}" @selected(in_array($id, $r?->classification_ids ?? []))>{{ $name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="mb-1">Department</label>
                                <select name="department_id" class="form-control form-control-sm">
                                    <option value="">All</option>
                                    @foreach($departments as $id => $name)<option value="{{ $id }}" @selected((int) ($r?->department_id) === (int) $id)>{{ $name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-12 mb-2">
                                <label class="mb-1">Designation <small class="text-muted">(empty = All)</small></label>
                                <select name="designation_ids[]" class="form-control form-control-sm rule-select2" multiple data-placeholder="All">
                                    @foreach($designations as $id => $name)<option value="{{ $id }}" @selected(in_array($id, $r?->designation_ids ?? []))>{{ $name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-12 mb-2">
                                <label class="mb-1">Range(s) <small class="text-muted">— used in order; the next one once a range is full</small></label>
                                <div class="rule-ranges">
                                    @foreach($ranges as $i => $range)
                                        <div class="form-row mb-1 rule-range">
                                            <div class="col-5"><input type="number" min="1" name="ranges[{{ $i }}][start]" value="{{ $range['start'] }}" class="form-control form-control-sm" placeholder="Start e.g. 4000"></div>
                                            <div class="col-5"><input type="number" min="1" name="ranges[{{ $i }}][end]" value="{{ $range['end'] }}" class="form-control form-control-sm" placeholder="End e.g. 4999"></div>
                                            <div class="col-2"><button type="button" class="btn btn-sm btn-outline-danger rule-range-del" title="Remove"><i class="fa-solid fa-xmark"></i></button></div>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary rule-range-add"><i class="fa-solid fa-plus"></i> Range</button>
                            </div>
                            <div class="col-md-8 mb-2">
                                <label class="mb-1">Remarks</label>
                                <input type="text" name="remarks" maxlength="255" value="{{ $r?->remarks }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mb-1 d-block">Status</label>
                                <input type="hidden" name="is_active" value="0">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="ruleActive_{{ $key }}" name="is_active" value="1" @checked($r ? $r->is_active : true)>
                                    <label class="custom-control-label" for="ruleActive_{{ $key }}">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal"><i class="fa-solid fa-ban"></i> Close</button>
                        <button type="submit" class="btn btn-sm ui-act ui-act-save"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('js')
<script>
$(function () {
    $('.rule-select2').each(function () {
        if ($.fn.select2) { $(this).select2({ dropdownParent: $(this).closest('.modal'), width: '100%', placeholder: this.dataset.placeholder, allowClear: true }); }
    });
    // + Range / remove a range row (names renumbered so the rows stay in order).
    function renumber(box) {
        $(box).find('.rule-range').each(function (i) {
            $(this).find('input').eq(0).attr('name', 'ranges[' + i + '][start]');
            $(this).find('input').eq(1).attr('name', 'ranges[' + i + '][end]');
        });
    }
    $(document).on('click', '.rule-range-add', function () {
        const box = $(this).siblings('.rule-ranges');
        const row = box.find('.rule-range').first().clone();
        row.find('input').val('');
        box.append(row);
        renumber(box);
    });
    $(document).on('click', '.rule-range-del', function () {
        const box = $(this).closest('.rule-ranges');
        if (box.find('.rule-range').length > 1) { $(this).closest('.rule-range').remove(); } else { $(this).closest('.rule-range').find('input').val(''); }
        renumber(box);
    });
});
</script>
@endpush
