<x-app-layout>
    <div class="sm-page">
        <div class="sm-wrap">

            <div class="sm-header">
                <div>
                    <h1 class="sm-title">Notice Board</h1>
                    <p class="sm-subtitle">Announcements from the school and your children's class teachers.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="sm-btn sm-btn-outline">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Dashboard
                </a>
            </div>

            <div class="sm-panel">
                @forelse ($announcements as $a)
                    <div class="sm-board-item">
                        <h3>{{ $a->title }}</h3>
                        <p class="sm-board-meta">
                            {{ $a->published_at->format('l, d F Y') }}
                            &middot; {{ $a->sender_label ?: config('notify.school_name') }}
                            @if ($a->urgent) &middot; <strong>Urgent</strong> @endif
                        </p>
                        <p class="sm-board-text">{{ $a->rendered }}</p>
                    </div>
                @empty
                    <div class="sm-empty">
                        <h3>No announcements yet</h3>
                        <p>When the school or your child's class teacher posts a notice, it appears here.</p>
                    </div>
                @endforelse
            </div>

        </div>
    </div>
</x-app-layout>