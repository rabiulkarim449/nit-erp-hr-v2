@extends('admin.layouts.app')

@section('title')
<title>HR Employees</title>
@endsection

@section('contents')
<div class="flex-grow-1">
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Employees</h4>
            <div class="d-flex" style="gap:6px">
                @can('hr_employee.restore')
                    <a href="{{ route('hr-center.employees.deleted') }}" class="btn btn-sm ui-act ui-act-nav" title="Deleted Employees — restore"><i class="fa-solid fa-trash-arrow-up"></i> Deleted Employees</a>
                @endcan
                <a href="javascript:void(0)" class="btn btn-sm ui-act ui-act-create" data-toggle="modal" data-target="#CreateEmployeeModal" title="Create Employee"><i class="fa-solid fa-plus"></i> Create Employee</a>
            </div>
        </div>
        <div class="card-body">

            @php
                $classificationMap = collect($options['classifications'] ?? [])->pluck('name', 'id');
                $departmentMap = collect($options['departments'] ?? [])->pluck('name', 'id');
                $sectionMap = collect($options['sections'] ?? [])->pluck('name', 'id');
                $subSectionMap = collect($options['subSections'] ?? [])->pluck('name', 'id');
                $designationMap = collect($options['designations'] ?? [])->pluck('name', 'id');
                $shiftMap = collect($options['shifts'] ?? [])->pluck('name', 'id');
                $workingPlaceMap = collect($options['workingPlaces'] ?? [])->pluck('name', 'id');
                $lineMap = collect($options['lines'] ?? [])->mapWithKeys(fn ($row) => [
                    $row->id => trim(($row->name ?? '') . (filled($row->slug ?? null) ? ' - ' . $row->slug : '')),
                ]);
            @endphp

            <form method="get" class="row g-2 mb-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label mb-1">Emp ID</label>
                    <input type="text" name="emp_id" value="{{ $request->emp_id }}" class="form-control form-control-sm" placeholder="Emp ID">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Name</label>
                    <input type="text" name="name_filter" value="{{ $request->name_filter }}" class="form-control form-control-sm" placeholder="Name">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Joining Date</label>
                    <input type="date" name="joining_date" value="{{ $request->joining_date }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Contact</label>
                    <input type="text" name="contact" value="{{ $request->contact }}" class="form-control form-control-sm" placeholder="Mobile">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Classification</label>
                    <select name="classification_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['classifications'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->classification_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Department</label>
                    <select name="department_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['departments'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->department_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                @unless(hr_hide_section_line())
                <div class="col-md-2">
                    <label class="form-label mb-1">Section</label>
                    <select name="section_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['sections'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->section_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Sub Section</label>
                    <select name="sub_section_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['subSections'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->sub_section_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endunless
                <div class="col-md-2">
                    <label class="form-label mb-1">Designation</label>
                    <select name="designation_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['designations'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->designation_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Shift</label>
                    <select name="shift_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['shifts'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->shift_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Working Place</label>
                    <select name="working_place_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['workingPlaces'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->working_place_id === (string) $row->id)>{{ $row->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Line</label>
                    <select name="line_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($options['lines'] as $row)
                            <option value="{{ $row->id }}" @selected((string) $request->line_id === (string) $row->id)>{{ trim(($row->name ?? '') . (filled($row->slug ?? null) ? ' - ' . $row->slug : '')) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Weekend</label>
                    <select name="weekend" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day)
                            <option value="{{ $day }}" @selected($request->weekend === $day)>{{ $day }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="regular" @selected($request->status === 'regular')>Regular</option>
                        <option value="lefty" @selected($request->status === 'lefty')>Lefty</option>
                        <option value="resign" @selected($request->status === 'resign')>Resign</option>
                        <option value="termination" @selected($request->status === 'termination')>Termination</option>
                        <option value="transfer" @selected($request->status === 'transfer')>Transfer</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Is Active</label>
                    <select name="is_active" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="active" @selected($request->is_active === 'active')>Active</option>
                        <option value="inactive" @selected($request->is_active === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button title="Filter" class="btn btn-sm ui-act ui-act-filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a title="Reset" href="{{ route('hr-center.employees.index') }}" class="btn btn-sm ui-act ui-act-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>

            {{-- Regular / Lefty / Resign / Transfer kept apart: one tab each (same as the Status filter). --}}
            @php
                $statusTabs = ['' => ['All', 'secondary'], 'regular' => ['Regular', 'success'], 'lefty' => ['Lefty', 'warning'], 'resign' => ['Resign', 'danger'], 'termination' => ['Termination', 'dark'], 'transfer' => ['Transfer', 'info']];
                $currentStatus = (string) $request->status;
            @endphp
            <ul class="nav nav-tabs mb-2 emp-status-tabs">
                @foreach($statusTabs as $key => [$label, $color])
                    @php $count = $key === '' ? ($statusCounts ?? collect())->sum() : (int) (($statusCounts ?? collect())[$key] ?? 0); @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ $currentStatus === $key ? 'active font-weight-bold' : '' }}"
                           href="{{ request()->fullUrlWithQuery(['status' => $key ?: null, 'page' => null]) }}">
                            {{ $label }} <span class="badge badge-{{ $color }}">{{ $count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <style>
                /* Freeze Emp ID + Name while the list scrolls sideways. */
                .emp-freeze-table { border-collapse: separate; border-spacing: 0; }
                .emp-freeze-table .emp-freeze-id,
                .emp-freeze-table .emp-freeze-name { position: sticky; z-index: 2; background-color: inherit; }
                .emp-freeze-table tr { background-color: #fff; }
                .emp-freeze-table thead tr { background-color: #f8f9fa; }
                .emp-freeze-table .emp-freeze-id { left: 0; width: 90px; min-width: 90px; max-width: 90px; }
                .emp-freeze-table .emp-freeze-name { left: 90px; min-width: 180px; box-shadow: 2px 0 3px -1px rgba(0,0,0,.15); }
                .emp-freeze-table thead .emp-freeze-id,
                .emp-freeze-table thead .emp-freeze-name { z-index: 3; }
                .emp-drag-scroll { cursor: grab; }
                .emp-drag-scroll a, .emp-drag-scroll button, .emp-drag-scroll .btn-custom { cursor: pointer; }
                .emp-drag-scroll.is-dragging, .emp-drag-scroll.is-dragging * { cursor: grabbing !important; user-select: none; }
            </style>
            <script>
                /* Hold the left or right mouse button on the list and move sideways to scroll it.
                   Drags that start on a button, link or field are left alone; a click without
                   movement still works as normal (left: select text / click, right: the menu). */
                (function () {
                    document.addEventListener('DOMContentLoaded', function () {
                        document.querySelectorAll('.emp-drag-scroll').forEach(function (box) {
                            var startX = 0, startLeft = 0, button = null, moved = false;
                            box.addEventListener('mousedown', function (e) {
                                if (e.button !== 0 && e.button !== 2) { return; }
                                if (e.target.closest('a, button, input, select, textarea, label, .btn-custom')) { return; }
                                button = e.button; moved = false;
                                startX = e.pageX; startLeft = box.scrollLeft;
                            });
                            document.addEventListener('mousemove', function (e) {
                                if (button === null) { return; }
                                var dx = e.pageX - startX;
                                if (!moved && Math.abs(dx) < 5) { return; }
                                if (!moved) {
                                    moved = true;
                                    box.classList.add('is-dragging');
                                    if (window.getSelection) { window.getSelection().removeAllRanges(); }
                                }
                                box.scrollLeft = startLeft - dx;
                                e.preventDefault();
                            });
                            document.addEventListener('mouseup', function (e) {
                                if (button === null || e.button !== button) { return; }
                                button = null;
                                box.classList.remove('is-dragging');
                            });
                            // After a drag, swallow the click / menu it would otherwise trigger.
                            box.addEventListener('click', function (e) {
                                if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; }
                            }, true);
                            box.addEventListener('contextmenu', function (e) {
                                if (moved) { e.preventDefault(); moved = false; }
                            });
                        });
                    });
                })();
            </script>
            <div class="table-responsive emp-drag-scroll">
                <table class="table table-bordered table-sm emp-freeze-table">
                    <thead>
                        <tr>
                            <th class="emp-freeze-id">Emp ID</th>
                            <th class="emp-freeze-name">Name</th>
                            <th>Joining Date</th>
                            <th>Contact</th>
                            <th>Classification</th>
                            <th>Department</th>
                            @unless(hr_hide_section_line())
                            <th>Section</th>
                            <th>Sub Section</th>
                            @endunless
                            <th>Designation</th>
                            <th>Shift</th>
                            <th>Working Place</th>
                            <th>Line</th>
                            <th>Weekend</th>
                            <th>Status</th>
                            <th>Is Active</th>
                            <th style="width: 12rem;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $employee)
                            @php
                                $other = is_array($employee->other_information) ? $employee->other_information : json_decode($employee->other_information, true);
                                $profile = is_array($other) ? data_get($other, 'profile', []) : [];
                                $weekend = $employee->weekend ?? data_get($profile, 'weekend');
                                $employmentStatus = (string) ($employee->employment_status ?? 'regular');
                                if ($employmentStatus === '') {
                                    $employmentStatus = 'regular';
                                }
                                if ($employmentStatus === 'left') {
                                    $employmentStatus = 'lefty';
                                }
                                if ($employmentStatus === 'resigned') {
                                    $employmentStatus = 'resign';
                                }
                                $isActive = (string) ($employee->status ?? '') === '1' || (string) ($employee->status ?? '') === 'active';
                            @endphp
                            <tr @if($employmentStatus === 'resign') style="background-color:#fde8e8;" @elseif($employmentStatus === 'lefty') style="background-color:#fff3dc;" @elseif($employmentStatus === 'termination') style="background-color:#eceff3;" @endif>

                                <td class="emp-freeze-id">{{ $employee->employee_id }}</td>
                                <td class="emp-freeze-name">{{ $employee->name }}</td>
                                <td>{{ optional($employee->joining_date)->format('d-M-Y') }}</td>
                                <td>{{ $employee->mobile }}</td>
                                <td>{{ $classificationMap->get($employee->employee_type) }}</td>
                                <td>{{ $departmentMap->get($employee->department_id) }}</td>
                                @unless(hr_hide_section_line())
                                <td>{{ $sectionMap->get($employee->section_id) }}</td>
                                <td>{{ $subSectionMap->get($employee->sub_section_id ?? data_get($profile, 'sub_section_id')) }}</td>
                                @endunless
                                <td>{{ $designationMap->get($employee->designation_id) }}</td>
                                <td>{{ $shiftMap->get($employee->shift_id) }}</td>
                                <td>{{ $workingPlaceMap->get($employee->working_place_id ?? data_get($profile, 'working_place_id')) }}</td>
                                <td>{{ $lineMap->get($employee->line_number) }}</td>
                                <td>{{ $weekend }}</td>
                                <td><span class="badge badge-{{ ['lefty' => 'warning', 'resign' => 'danger', 'termination' => 'dark', 'transfer' => 'info'][$employmentStatus] ?? 'success' }}">{{ ucfirst($employmentStatus) }}</span></td>
                                <td>{{ $isActive ? 'Active' : 'Inactive' }}</td>
                                <td >
                                    <a href="{{ route('hr-center.employees.show', $employee->id) }}" class="btn-custom ui-act ui-act-view" title="View Full Profile"><i class="fa-solid fa-eye"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-edit" data-toggle="modal" data-target="#EditEmployeeModal_{{ $employee->id }}" title="Edit Profile"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-basic" data-toggle="modal" data-target="#BasicInfoModal_{{ $employee->id }}" title="Basic Info"><i class="fa-solid fa-circle-info"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-salary" data-toggle="modal" data-target="#SalaryModal_{{ $employee->id }}" title="Salary Info"><i class="fa-solid fa-money-bill-wave"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-address" data-toggle="modal" data-target="#AddressModal_{{ $employee->id }}" title="Address"><i class="fa-solid fa-location-dot"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-nominee" data-toggle="modal" data-target="#NomineeModal_{{ $employee->id }}" title="Nominee Information"><i class="fa-solid fa-people-arrows"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-age" data-toggle="modal" data-target="#AgeModal_{{ $employee->id }}" title="Age Verification"><i class="fa-solid fa-id-card"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-lefty" data-toggle="modal" data-target="#LeftyModal_{{ $employee->id }}" title="Lefty"><i class="fa-solid fa-user-clock"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-separation" data-toggle="modal" data-target="#ResignModal_{{ $employee->id }}" title="Resign"><i class="fa-solid fa-person-walking-arrow-right"></i></a>
                                    <a href="javascript:void(0)" class="btn-custom ui-act ui-act-emp-settlement" data-toggle="modal" data-target="#FinalSettlementModal_{{ $employee->id }}" title="Final Settlement Info"><i class="fa-solid fa-file-invoice-dollar"></i></a>
                                    <a href="{{ route('hr-center.employees.increments.page', $employee->id) }}" class="btn-custom ui-act ui-act-emp-increment" title="Salary Increment Info"><i class="fa-solid fa-arrow-trend-up"></i></a>
                                    <a href="{{ route('hr-center.employees.earnings.page', $employee->id) }}" class="btn-custom ui-act ui-act-emp-earning" title="Earnings &amp; Deductions"><i class="fa-solid fa-scale-balanced"></i></a>
                                    <a href="{{ route('hr-center.employees.leaves.page', $employee->id) }}" class="btn-custom ui-act ui-act-emp-leave" title="Leave Table"><i class="fa-solid fa-calendar-days"></i></a>
                                    <a href="{{ route('hr-center.employees.documents.page', $employee->id) }}" class="btn-custom ui-act ui-act-emp-document" title="Documents"><i class="fa-solid fa-folder-open"></i></a>
                                    <form method="post" action="{{ route('hr-center.employees.destroy', $employee->id) }}" style="display:inline" class="no-loader">@csrf @method('delete')<button type="button" class="btn-custom ui-act ui-act-delete" title="Delete Employee" style="" onclick="if(confirm('Are you sure you want to delete this employee?')){if(typeof XLoader!=='undefined')XLoader.show();this.closest('form').submit();}"><i class="fa-solid fa-trash"></i></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ hr_hide_section_line() ? 14 : 16 }}" class="text-center">No employee found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $employees->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<div class="modal fade" id="CreateEmployeeModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form method="post" action="{{ route('hr-center.employees.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create Employee</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    @include('hr::employees.partials.profile-fields', ['employee' => $newEmployee, 'options' => $options])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button>
                    <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($employees as $employee)
<div class="modal fade" id="EditEmployeeModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form method="post" action="{{ route('hr-center.employees.profile.update', $employee->id) }}" enctype="multipart/form-data">
                @csrf
                @method('put')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Employee</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">@include('hr::employees.partials.profile-fields', ['employee' => $employee, 'options' => $options])</div>
                <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Update"><i class="fa-solid fa-floppy-disk"></i> Update</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="SalaryModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.salary.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Salary Info</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.salary-fields', ['employee' => $employee])</div>
        <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
    </form></div></div>
</div>

<div class="modal fade" id="AddressModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.address.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Address</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.address-fields', ['employee' => $employee, 'options' => $options])</div>
        <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
    </form></div></div>
</div>

<div class="modal fade" id="NomineeModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.nominee.update', $employee->id) }}" enctype="multipart/form-data">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Nominee Information</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.nominee-fields', ['employee' => $employee, 'options' => $options])</div>
        <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
    </form></div></div>
</div>

<div class="modal fade" id="AgeModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.age.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Age Verification Information</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.age-fields', ['employee' => $employee])</div>
        <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
    </form></div></div>
</div>

<div class="modal fade" id="LeftyModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.resign.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Lefty Information</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.resign-fields', ['employee' => $employee, 'mode' => 'lefty'])</div>
        <div class="modal-footer">
            <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button>
            <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </div>
    </form></div></div>
</div>

<div class="modal fade" id="ResignModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.resign.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Resign Information</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.resign-fields', ['employee' => $employee, 'mode' => 'resign'])</div>
        <div class="modal-footer">
            @if($employee->employment_status === 'resign')
                <a href="{{ route('hr-center.employees.resign.print.show', $employee->id) }}" target="_blank" class="btn btn-sm mr-auto ui-act ui-act-print" title="Print Resign"><i class="fa-solid fa-print"></i> Print Resign</a>
            @endif
            <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button>
            <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </div>
    </form></div></div>
</div>

<div class="modal fade" id="FinalSettlementModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.final-settlement.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Final Settlement Information</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.final-settlement-fields', ['employee' => $employee])</div>
        <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
    </form></div></div>
</div>

<div class="modal fade" id="BasicInfoModal_{{ $employee->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md" role="document"><div class="modal-content"><form method="post" action="{{ route('hr-center.employees.basic-info.update', $employee->id) }}">@csrf @method('put')
        <div class="modal-header"><h5 class="modal-title">Basic Info — {{ $employee->name }}</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">@include('hr::employees.partials.basic-info-fields', ['employee' => $employee, 'basicInfoOptions' => $basicInfoOptions ?? [], 'options' => $options ?? []])</div>
        <div class="modal-footer"><button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button><button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button></div>
    </form></div></div>
</div>
@endforeach
@endsection
