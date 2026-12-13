<ol class="space-y-5 border-l-2 border-line pl-5">
    @foreach ($ticket->activities as $act)
        <li class="relative">
            <span @class([
                'absolute top-1 -left-[27px] size-3 rounded-full border-2 border-white ring-2',
                'bg-clay-500 ring-clay-100' => $act->action === 'dibuka_ulang',
                'bg-avail ring-avail-soft' => in_array($act->action, ['dikonfirmasi', 'selesai_dikerjakan', 'ditutup']),
                'bg-forest-300 ring-forest-50' => ! in_array($act->action, ['dibuka_ulang', 'dikonfirmasi', 'selesai_dikerjakan', 'ditutup']),
            ])></span>
            <p class="text-sm font-bold">{{ $act->actionLabel() }}</p>
            <p class="text-xs text-ink-soft">{{ $act->user?->name ?? 'Sistem' }} · {{ tanggal($act->created_at, 'j M Y, H:i') }}</p>
            @if ($act->note)
                <p class="mt-1.5 rounded-lg bg-paper px-3 py-2 text-sm">{{ $act->note }}</p>
            @endif
            @if ($act->photo_path)
                <a href="{{ route('files.ticket-activity', [$act->ticket_id, $act]) }}" target="_blank" class="mt-2 block w-fit">
                    <img src="{{ route('files.ticket-activity', [$act->ticket_id, $act]) }}" alt="Foto lampiran" loading="lazy" class="h-28 rounded-lg border border-line object-cover">
                </a>
            @endif
        </li>
    @endforeach
</ol>
