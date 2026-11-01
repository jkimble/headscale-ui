<x-mail::message>
# Expiring in the next {{ $days }} days

<x-mail::table>
| What | Name | Expires |
|:---|:---|:---|
@foreach ($items as $item)
| {{ match ($item->kind) {
    App\Enums\AttentionKind::ExpiringNode => 'Device',
    App\Enums\AttentionKind::ExpiringApiKey => 'API key',
    default => 'Pre-auth key',
} }} | {{ $item->title }} | {{ Illuminate\Support\Carbon::parse($item->at)->toDayDateTimeString() }} |
@endforeach
</x-mail::table>

@foreach ($items as $item)
@if ($item->detail && $item->kind === App\Enums\AttentionKind::ExpiringApiKey)
**{{ $item->detail }}**

@endif
@endforeach
</x-mail::message>
