{{-- A search box that finds learners as you type. Needs $student (or null) and an input name. --}}
<div style="position: relative;" id="picker">
    <input type="hidden" name="student_id" id="student_id" value="{{ old('student_id', $student?->id) }}">
    <input type="text" id="student_search" autocomplete="off" placeholder="Type a name or admission number..."
           value="{{ $student ? $student->full_name . ' (' . $student->admission_no . ')' : '' }}" class="sm-input @error('student_id') sm-input-error @enderror">
    <div id="student_results" style="display: none; position: absolute; z-index: 20; left: 0; right: 0; top: 100%; background: #fff; border: 1px solid var(--sm-border); border-radius: 10px; box-shadow: var(--sm-shadow); max-height: 260px; overflow-y: auto;"></div>
</div>
@error('student_id') <p class="sm-error">{{ $message }}</p> @enderror
<script>
    (function () {
        var box = document.getElementById('student_search'), out = document.getElementById('student_results'), id = document.getElementById('student_id'), timer;
        box.addEventListener('input', function () {
            id.value = ''; clearTimeout(timer);
            var q = box.value.trim();
            if (q.length < 2) { out.style.display = 'none'; return; }
            timer = setTimeout(function () {
                fetch('{{ route('welfare.learners') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (rows) {
                    out.innerHTML = rows.length ? '' : '<div style="padding: 10px 14px; color: #5b6b7b;">No learner found</div>';
                    rows.forEach(function (row) {
                        var d = document.createElement('div'); d.textContent = row.label; d.style.cssText = 'padding: 10px 14px; cursor: pointer; border-bottom: 1px solid #edf1f5;';
                        d.addEventListener('mousedown', function () { id.value = row.id; box.value = row.label; out.style.display = 'none'; });
                        out.appendChild(d);
                    });
                    out.style.display = 'block';
                });
            }, 250);
        });
        box.addEventListener('blur', function () { setTimeout(function () { out.style.display = 'none'; }, 150); });
    })();
</script>