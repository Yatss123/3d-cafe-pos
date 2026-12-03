@php
    $c = $item->customization ?? [];
    $size = $c['size'] ?? '';
    $addons = $c['addons'] ?? [];
    $sugar = $c['sugar'] ?? '';
    $ice = $c['ice'] ?? '';
    $notes = $c['notes'] ?? '';
    $addonNames = collect($addons)->pluck('name')->filter()->implode(', ');
    $customBits = collect([$sugar, $ice, $notes])->filter()->implode(' · ');
    $when = $order->ordered_at ?? $order->created_at;
@endphp
<div class="sticker">
  <div class="top">
    <span class="brand">3D CAFÉ</span>
    <span class="orderno">#{{ $order->order_number ?? $order->id }}</span>
  </div>
  <div class="prod">{{ $item->product_name }}</div>
  <div class="size">
    @if($size)<span class="size-tag">{{ $size }}</span>@endif
    @if($addonNames)<span class="addons">{{ $addonNames }}</span>@endif
  </div>
  @if($customBits)<div class="custom">{{ $customBits }}</div>@endif
  <div class="bottom">
    <span class="time">{{ \Carbon\Carbon::parse($when)->format('M d H:i') }}</span>
    <span class="tag">GOOD VIBES EVERY CUP</span>
  </div>
</div>
