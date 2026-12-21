{{-- One process row of the Worker Skill Test form. props: $i (row index or '__i__'), $r (saved / old row) --}}
@php
    use ME\Hr\Models\HrWorkerSkillTest as T;
    $v = fn ($k) => $r[$k] ?? '';
    $cycles = $r['cycles'] ?? [];
    $proc = $r['process'] ?? '';
    $mc = $r['machine'] ?? '';
    $eff = T::efficiency(isset($r['capacity']) && $r['capacity'] !== '' ? (float) $r['capacity'] : null, isset($r['std_target']) && $r['std_target'] !== '' ? (float) $r['std_target'] : null);
@endphp
<tr data-row>
    <td class="text-center wst-no">{{ is_int($i) ? $i + 1 : '' }}</td>
    <td>
        <select name="processes[{{ $i }}][process]" class="form-control form-control-sm">
            <option value="">— Process —</option>
            @foreach($processNames as $name)<option value="{{ $name }}" @selected($proc === $name)>{{ $name }}</option>@endforeach
            @if($proc !== '' && ! $processNames->contains($proc))<option value="{{ $proc }}" selected>{{ $proc }}</option>@endif
        </select>
    </td>
    <td>
        <select name="processes[{{ $i }}][machine]" class="form-control form-control-sm">
            <option value="">— Machine —</option>
            @foreach($machineNames as $name)<option value="{{ $name }}" @selected($mc === $name)>{{ $name }}</option>@endforeach
            @if($mc !== '' && ! $machineNames->contains($mc))<option value="{{ $mc }}" selected>{{ $mc }}</option>@endif
        </select>
    </td>
    <td><input type="number" step="any" min="0" name="processes[{{ $i }}][production_qty]" class="form-control form-control-sm n" value="{{ $v('production_qty') }}"></td>
    @for($c = 0; $c < T::CYCLES; $c++)
        <td><input type="number" step="any" min="0" name="processes[{{ $i }}][cycles][{{ $c }}]" class="form-control form-control-sm cy" value="{{ $cycles[$c] ?? '' }}"></td>
    @endfor
    <td><input type="number" step="any" min="0" name="processes[{{ $i }}][avg_time]" class="form-control form-control-sm n wst-avg" value="{{ $v('avg_time') }}"></td>
    <td><input type="number" step="any" min="0" name="processes[{{ $i }}][capacity]" class="form-control form-control-sm n wst-cap" value="{{ $v('capacity') }}"></td>
    <td><input type="number" step="any" min="0" name="processes[{{ $i }}][std_target]" class="form-control form-control-sm n wst-std" value="{{ $v('std_target') }}"></td>
    <td class="wst-eff">{{ $eff !== null ? number_format($eff, 2) . '%' : '' }}</td>
    <td><input type="text" name="processes[{{ $i }}][remarks]" class="form-control form-control-sm" maxlength="255" value="{{ $v('remarks') }}"></td>
    <td class="text-center"><button type="button" class="btn-custom ui-act ui-act-delete wst-del" title="Remove row"><i class="fa-solid fa-xmark"></i></button></td>
</tr>
