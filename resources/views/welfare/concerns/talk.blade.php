<x-app-layout>
    <div class="sm-page"><div class="sm-wrap sm-narrow">
        <div class="sm-header"><div><h1 class="sm-title">Talk to Someone</h1><p class="sm-subtitle">If something is bothering you, you can ask to talk to a counsellor. It is private.</p></div></div>

        @include('fees._alerts')

        <form method="POST" action="{{ route('portal.talk.send') }}" class="sm-panel">
            @csrf
            <div class="sm-panel-head"><div><h2>What would you like to talk about?</h2><p>Pick the one that is closest. You can tell the counsellor more when you meet.</p></div></div>
            <div class="sm-panel-body">
                @error('topic') <p class="sm-error">{{ $message }}</p> @enderror
                @foreach ($topics as $key => [$label])
                    <label class="sm-check" style="display: flex; padding: 10px 0; font-size: 15px;"><input type="radio" name="topic" value="{{ $key }}" @checked(old('topic') === $key) style="margin-right: 10px;"> {{ $label }}</label>
                @endforeach

                <div class="sm-field" style="margin-top: 16px;"><label class="sm-label">Anything you want to tell us now? (optional)</label><textarea name="message" rows="4" maxlength="1500" class="sm-input">{{ old('message') }}</textarea></div>
                <label class="sm-check" style="margin-top: 12px;"><input type="checkbox" name="urgent" value="1"> It is important. I would like to see someone soon.</label>
                <label class="sm-check" style="margin-top: 8px;"><input type="checkbox" name="unsafe" value="1"> <strong>I do not feel safe right now.</strong></label>
            </div>
            <div class="sm-form-footer"><button type="submit" class="sm-btn">Ask to Talk to Someone</button></div>
        </form>

        <div class="sm-panel"><div class="sm-panel-head"><div><h2>You can also call for free</h2></div></div><div class="sm-panel-body">
            @foreach ($helplines as $h)<div class="sm-kv"><span><strong>{{ $h['name'] }}</strong><br><small>{{ $h['note'] }}</small></span><span style="font-size: 22px; font-weight: 800; color: var(--sm-primary);">{{ $h['number'] }}</span></div>@endforeach
        </div></div>
        <p class="sm-hint">Only the school counsellors and the people who look after child safety can see what you send. If you are in danger, we may need to tell someone who can help keep you safe.</p>
    </div></div>
</x-app-layout>