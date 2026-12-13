@if ($bill->isPaid())
    <x-badge color="green">Lunas</x-badge>
@elseif ($bill->isOverdue())
    <x-badge color="red">Menunggak</x-badge>
@else
    <x-badge color="amber">Belum bayar</x-badge>
@endif
