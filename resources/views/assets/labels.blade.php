<x-app-layout>
    <div class="sm-page"><div class="sm-wrap">
        <div class="sm-header no-print"><div><h1 class="sm-title">Asset Labels</h1><p class="sm-subtitle">{{ $assets->count() }} {{ $assets->count() === 1 ? 'label' : 'labels' }}. Print on sticky paper. The code opens the asset when scanned with a phone and signed in.</p></div><button type="button" class="sm-btn" onclick="window.print()">Print</button></div>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px;">
            @foreach ($assets as $a)
                <div style="border: 1.5px solid #043f77; border-radius: 8px; padding: 10px 12px; display: flex; gap: 10px; align-items: center; page-break-inside: avoid; background: #fff;">
                    <div class="qr" data-url="{{ route('assets.show', $a) }}" style="width: 72px; height: 72px; flex: none;"></div>
                    <div style="min-width: 0;"><div style="font-size: 18px; font-weight: 800; color: #043f77; letter-spacing: .5px;">{{ $a->tag }}</div><div style="font-size: 12px; line-height: 1.3;">{{ \Illuminate\Support\Str::limit($a->name, 40) }}</div><div style="font-size: 10px; color: #5b6b7b; margin-top: 2px;">{{ config('app.name') }}</div></div>
                </div>
            @endforeach
        </div>
    </div></div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>document.querySelectorAll('.qr').forEach(function (el) { try { new QRCode(el, { text: el.dataset.url, width: 72, height: 72 }); } catch (e) {} });</script>
</x-app-layout>