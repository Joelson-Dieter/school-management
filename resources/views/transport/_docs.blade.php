{{-- Needs: $rows (compliance rows), $owner (vehicle|staff), $ownerId, $types, $canManage --}}
<div class="sm-panel"><div class="sm-panel-head"><div><h2>Documents</h2><p>Required documents are marked *. Expired ones stop trips from starting.</p></div></div>
    <div class="sm-table-wrap"><table class="sm-table" style="min-width: 640px;">
        <thead><tr><th>Document</th><th>Status</th><th>Number</th><th>Expires</th><th></th></tr></thead>
        <tbody>
            @foreach ($rows as $r)
                @php $badge = ['valid' => 'sm-badge-graduated', 'expiring' => 'sm-badge-transferred', 'expired' => 'sm-badge-active', 'missing' => 'sm-badge-active', 'none' => 'sm-badge-suspended'][$r['state']]; $text = ['valid' => 'Valid', 'expiring' => 'Expires in ' . $r['days'] . ' days', 'expired' => 'Expired', 'missing' => 'Not recorded', 'none' => 'Not recorded'][$r['state']]; @endphp
                <tr><td><strong>{{ $r['label'] }}{{ $r['required'] ? ' *' : '' }}</strong></td><td><span class="sm-badge {{ $badge }}">{{ $text }}</span></td><td>{{ $r['doc']?->number ?: '-' }}</td><td>{{ $r['doc']?->expires_on?->format('d M Y') ?? ($r['doc'] ? 'No end date' : '-') }}</td>
                    <td style="white-space: nowrap;">@if ($r['doc']?->path)<a href="{{ route('transport.docs.file', $r['doc']) }}" target="_blank" class="sm-btn sm-btn-sm sm-btn-outline">View</a>@endif
                        @if ($canManage && $r['doc'])<form method="POST" action="{{ route('transport.docs.destroy', $r['doc']) }}" style="display: inline;" onsubmit="return confirm('Remove this record?')">@csrf @method('DELETE')<button type="submit" class="sm-btn sm-btn-sm sm-btn-outline">Remove</button></form>@endif</td></tr>
            @endforeach
        </tbody></table></div>
    @if ($canManage)
        <details style="border-top: 1px solid var(--sm-border);"><summary class="sm-panel-summary">Record a new or renewed document</summary>
            <form method="POST" action="{{ route('transport.docs.store') }}" enctype="multipart/form-data" class="sm-inline-form" style="border-bottom: none;">@csrf<input type="hidden" name="owner" value="{{ $owner }}"><input type="hidden" name="owner_id" value="{{ $ownerId }}">
                <div class="sm-grid-2">
                    <div class="sm-field"><label class="sm-label">Document</label><select name="type" class="sm-input">@foreach ($types as $k => [$label])<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
                    <div class="sm-field"><label class="sm-label">Number</label><input type="text" name="number" maxlength="60" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Issued</label><input type="date" name="issued_on" class="sm-input"></div>
                    <div class="sm-field"><label class="sm-label">Expires</label><input type="date" name="expires_on" class="sm-input"></div>
                    <div class="sm-field sm-field-full"><label class="sm-label">Photo or PDF (optional)</label><input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sm-input" style="height: auto; padding: 9px 12px;"></div>
                </div><div class="sm-inline-actions"><button type="submit" class="sm-btn">Save Document</button></div></form></details>
    @endif
</div>