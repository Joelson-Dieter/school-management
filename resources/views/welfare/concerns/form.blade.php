<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">Raise a Concern</h1><p class="sm-subtitle">Tell the welfare team about a learner you are worried about.</p></div><a href="{{ route('concerns.mine') }}" class="sm-btn sm-btn-outline">Back</a></div>

        @include('fees._alerts')

        <div class="sm-alert"><div><strong>If a child is in immediate danger right now,</strong> call the police or Childline Kenya on <strong>116</strong> first, then record it here.</div></div>

        <form method="POST" action="{{ route('concerns.store') }}">
            @csrf
            <div class="sm-panel"><div class="sm-panel-body">
                <div class="sm-field" style="margin-bottom: 14px;"><label class="sm-label">Learner <span>*</span></label>@include('welfare._learner_picker', ['student' => $student])</div>

                <div class="sm-form-grid">
                    <div class="sm-field sm-field-half"><label class="sm-label">What is it about? <span>*</span></label>
                        <select name="category" id="category" required class="sm-input @error('category') sm-input-error @enderror"><option value="">Choose</option>@foreach (config('welfare.categories') as $k => $l)<option value="{{ $k }}" @selected(old('category', $category) === $k)>{{ $l }}</option>@endforeach</select>@error('category') <p class="sm-error">{{ $message }}</p> @enderror</div>
                    <div class="sm-field"><label class="sm-label">How soon?</label><select name="urgency" class="sm-input">@foreach (\App\Models\WelfareConcern::URGENCY as $k => $l)<option value="{{ $k }}" @selected(old('urgency', 'routine') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">When did you see or hear it?</label><input type="date" name="observed_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('observed_on', today()->format('Y-m-d')) }}" class="sm-input @error('observed_on') sm-input-error @enderror">@error('observed_on') <p class="sm-error">{{ $message }}</p> @enderror</div>
                </div>

                <div class="sm-field" style="margin-top: 14px;"><label class="sm-label">What did you see or hear? <span>*</span></label>
                    <textarea name="description" rows="7" required maxlength="4000" class="sm-input @error('description') sm-input-error @enderror" placeholder="Facts only. What happened, what was said (in the learner's own words if you can), when and where.">{{ old('description', $note) }}</textarea>@error('description') <p class="sm-error">{{ $message }}</p> @enderror
                    <p class="sm-hint">Write what you saw and heard, not what you think it means. Do not investigate, and do not ask leading questions.</p></div>

                <div class="sm-note" id="disclose" style="display: none; margin-top: 14px;"><strong>If a child has told you about abuse:</strong> listen calmly, do not promise to keep it secret, do not question them for details, write down what they said in their own words, and tell the designated safeguarding lead today. Do not talk to the family.</div>

                <label class="sm-check" style="margin-top: 16px;"><input type="checkbox" name="immediate_danger" value="1" @checked(old('immediate_danger'))> <strong>A child is in immediate danger right now.</strong> This alerts the safeguarding lead and the headteacher at once.</label>
            </div>
            <div class="sm-form-footer"><a href="{{ route('concerns.mine') }}" class="sm-btn sm-btn-outline">Cancel</a><button type="submit" class="sm-btn">Send to the Welfare Team</button></div></div>
        </form>
        <p class="sm-hint">Only the welfare team, and for child protection concerns only the safeguarding lead and headteacher, can read what you write. You will be told when it has been reviewed.</p>
    </div></div>
    <script>
        var cat = document.getElementById('category'), box = document.getElementById('disclose');
        function s() { box.style.display = cat.value === 'safeguarding' ? '' : 'none'; } cat.addEventListener('change', s); s();
    </script>
</x-app-layout>