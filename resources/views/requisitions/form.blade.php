<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div><h1 class="sm-title">New Request</h1><p class="sm-subtitle">List what you need. The headteacher approves it, and the bursar buys it.</p></div>
                <a href="{{ route('requisitions.index') }}" class="sm-btn sm-btn-outline">Back</a>
            </div>

            @include('fees._alerts')

            <form method="POST" action="{{ route('requisitions.store') }}">
                @csrf
                @if ($requisition->lesson_plan_id)<input type="hidden" name="lesson_plan_id" value="{{ $requisition->lesson_plan_id }}">@endif
                @if ($requisition->remedial_group_id)<input type="hidden" name="remedial_group_id" value="{{ $requisition->remedial_group_id }}">@endif

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>What and Why</h2></div></div>
                    <div class="sm-panel-body">
                        <div class="sm-form-grid">
                            <div class="sm-field sm-field-wide"><label for="title" class="sm-label">What do you need? <span>*</span></label><input type="text" id="title" name="title" required maxlength="200" value="{{ old('title', $requisition->title) }}" placeholder="e.g. Materials for the Grade 4 water cycle experiment" class="sm-input @error('title') sm-input-error @enderror">@error('title') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field"><label for="needed_by" class="sm-label">Needed by</label><input type="date" id="needed_by" name="needed_by" min="{{ today()->format('Y-m-d') }}" value="{{ old('needed_by', $requisition->needed_by?->format('Y-m-d')) }}" class="sm-input @error('needed_by') sm-input-error @enderror">@error('needed_by') <p class="sm-error">{{ $message }}</p> @enderror</div>
                            <div class="sm-field"><label for="school_class_id" class="sm-label">Grade</label><select id="school_class_id" name="school_class_id" class="sm-input"><option value="">Not specific</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((int) old('school_class_id', $requisition->school_class_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                            <div class="sm-field"><label for="subject_id" class="sm-label">Learning area</label><select id="subject_id" name="subject_id" class="sm-input"><option value="">Not specific</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) old('subject_id', $requisition->subject_id) === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                            <div class="sm-field sm-field-wide"><label for="reason" class="sm-label">Why is it needed?</label><textarea id="reason" name="reason" rows="3" maxlength="3000" class="sm-input">{{ old('reason', $requisition->reason) }}</textarea></div>
                        </div>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel-head"><div><h2>Items and Estimated Cost</h2><p>A rough price is fine. The bursar records the real cost.</p></div></div>
                    <div class="sm-panel-body">
                        @error('items') <p class="sm-error" style="margin-bottom: 8px;">{{ $message }}</p> @enderror
                        @include('finance._lines', ['rows' => $rows])
                    </div>
                    <div class="sm-form-footer"><a href="{{ route('requisitions.index') }}" class="sm-btn sm-btn-outline">Cancel</a><button type="submit" class="sm-btn">Submit Request</button></div>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>