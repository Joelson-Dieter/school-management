@php
    $notice = \App\Support\Notify\Announcer::boardFor(auth()->user(), 1, 14)->first();
@endphp

@if ($notice)
    <div class="sm-notice">
        <div style="flex: 1; min-width: 240px;">
            <h3>{{ $notice->title }}</h3>
            <p>{{ \Illuminate\Support\Str::limit($notice->rendered, 280) }}</p>
            <small>{{ $notice->published_at->format('d M Y') }} &middot; {{ $notice->sender_label ?: config('notify.school_name') }}</small>
        </div>
        <a href="{{ route('portal.announcements') }}" class="sm-btn sm-btn-sm">Notice Board</a>
    </div>
@endif