@php
    $colors = ['baru' => 'clay', 'ditugaskan' => 'blue', 'dikerjakan' => 'amber', 'menunggu_konfirmasi' => 'green', 'ditutup' => 'gray'];
@endphp
<x-badge :color="$colors[$ticket->status] ?? 'gray'">{{ $ticket->statusLabel() }}</x-badge>
