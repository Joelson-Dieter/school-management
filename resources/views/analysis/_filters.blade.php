<form method="GET" action="{{ $action }}" class="sm-panel no-print">
    <div class="sm-filters" style="grid-template-columns: .7fr .8fr 1.2fr 1.2fr auto;">
        <select name="year" class="sm-input">
            @foreach ($years as $y)
                <option value="{{ $y }}" @selected((int) $f['year'] === (int) $y)>{{ $y }}</option>
            @endforeach
        </select>

        <select name="term" class="sm-input">
            <option value="">All terms</option>
            @foreach ([1, 2, 3] as $t)
                <option value="{{ $t }}" @selected($f['term'] === $t)>Term {{ $t }}</option>
            @endforeach
        </select>

        <select name="school_class_id" id="fClass" class="sm-input">
            <option value="">All grades</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected($f['class_id'] === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>

        <select name="section_id" id="fSection" class="sm-input">
            <option value="">All sections</option>
            @foreach ($classes as $c)
                @foreach ($c->sections as $s)
                    <option value="{{ $s->id }}" data-class="{{ $c->id }}" @selected($f['section_id'] === $s->id)>
                        {{ $c->name }} - {{ $s->name }}
                    </option>
                @endforeach
            @endforeach
        </select>

        <button type="submit" class="sm-btn">Analyse</button>
    </div>
</form>

<script>
    (function () {
        var cls = document.getElementById('fClass');
        var sec = document.getElementById('fSection');

        function sync() {
            Array.prototype.forEach.call(sec.options, function (o) {
                if (!o.value) return;
                var hide = !cls.value || o.dataset.class !== cls.value;
                o.hidden = hide;
                o.disabled = hide;
            });
            if (sec.selectedOptions[0] && sec.selectedOptions[0].disabled) sec.value = '';
        }

        cls.addEventListener('change', sync);
        sync();
    })();
</script>