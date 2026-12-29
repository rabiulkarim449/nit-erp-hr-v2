{{--
    Employee ID with Auto (Employee ID Rules): picking Classification (employee_type) · Department (department_id) ·
    Designation (designation_id) in the same form fills the next free ID; typing by hand turns Auto off, the Auto
    button turns it back on. employee_id_auto = 1 lets the server take the next one if this one was taken meanwhile.
    props: value
--}}
@php $autoOn = (string) old('employee_id_auto', '1') === '1'; @endphp
<div class="input-group input-group-sm">
    <input type="text" name="employee_id" value="{{ $value }}" class="form-control form-control-sm emp-id-input" maxlength="100" required
           data-next-url="{{ route('hr-center.employee-id-rules.next') }}">
    <div class="input-group-append">
        <button type="button" class="btn btn-sm {{ $autoOn ? 'btn-primary' : 'btn-outline-primary' }} emp-id-auto" title="Next free ID from the Employee ID Rules">Auto</button>
    </div>
</div>
<input type="hidden" name="employee_id_auto" value="{{ $autoOn ? 1 : 0 }}" class="emp-id-auto-flag">
<small class="d-block text-muted emp-id-hint"></small>

@once
@push('js')
<script>
(function () {
    // One Employee ID box per form: Auto fills it from the rules; a hand-typed ID switches Auto off.
    function parts(form) {
        return {
            input: form.querySelector('.emp-id-input'), flag: form.querySelector('.emp-id-auto-flag'),
            btn: form.querySelector('.emp-id-auto'), hint: form.querySelector('.emp-id-hint'),
        };
    }
    function setAuto(p, on) {
        p.flag.value = on ? 1 : 0;
        p.btn.classList.toggle('btn-primary', on);
        p.btn.classList.toggle('btn-outline-primary', !on);
    }
    function fill(form, force) {
        const p = parts(form);
        if (!p.input || (!force && p.flag.value !== '1')) return;
        const val = n => (form.querySelector('[name="' + n + '"]') || {}).value || '';
        const q = new URLSearchParams({ classification_id: val('employee_type'), department_id: val('department_id'), designation_id: val('designation_id') });
        p.hint.textContent = 'Looking up…';
        fetch(p.input.dataset.nextUrl + '?' + q.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(function (d) {
                // No rule / range full: an ID Auto put in earlier (for other choices) is cleared, not left wrong.
                if (d.id) { p.input.value = d.id; setAuto(p, true); } else if (p.flag.value === '1') { p.input.value = ''; }
                p.hint.textContent = d.message || '';
                p.hint.classList.toggle('text-danger', !d.id);
                p.hint.classList.toggle('text-muted', !!d.id);
            })
            .catch(function () { p.hint.textContent = 'Could not get the next ID — type it.'; });
    }
    document.addEventListener('change', function (e) {
        const form = e.target.closest('form');
        if (form && form.querySelector('.emp-id-input') && ['employee_type', 'department_id', 'designation_id'].includes(e.target.name)) fill(form, false);
    });
    // select2 changes come through jQuery.
    if (window.jQuery) {
        jQuery(document).on('select2:select select2:clear', 'select[name="employee_type"], select[name="department_id"], select[name="designation_id"]', function () {
            const form = this.closest('form');
            if (form && form.querySelector('.emp-id-input')) fill(form, false);
        });
    }
    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('emp-id-input')) setAuto(parts(e.target.closest('form')), false);
    });
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.emp-id-auto');
        if (btn) fill(btn.closest('form'), true);
    });
    // A form that opens with Auto on and no ID yet gets one right away.
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.emp-id-input').forEach(function (input) {
            const form = input.closest('form');
            const picked = ['employee_type', 'department_id', 'designation_id'].some(n => (form && form.querySelector('[name="' + n + '"]') || {}).value);
            if (form && !input.value && picked && parts(form).flag.value === '1') fill(form, true);
        });
    });
})();
</script>
@endpush
@endonce
