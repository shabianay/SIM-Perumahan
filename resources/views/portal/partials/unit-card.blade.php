<a href="{{ route('portal.unit', $unit->code) }}" @class(['group card flex flex-col p-4 transition-colors hover:border-forest-300 focus-visible:border-forest-500 sm:p-5', $cardClass ?? null])>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xl leading-tight font-extrabold tracking-tight text-forest-800">{{ $unit->code }}</p>
            <p class="mt-0.5 truncate text-sm text-ink-soft">{{ $unit->houseType->name }} · Blok {{ $unit->block }}</p>
        </div>
        <x-status :status="$unit->sales_status" class="shrink-0" />
    </div>

    <p class="mt-4 text-lg font-extrabold tracking-tight tabular">{{ rupiah($unit->price) }}</p>
    <p class="mt-0.5 text-xs text-ink-soft tabular">
        Tanah {{ (float) $unit->houseType->land_area }} m² · Bangunan {{ (float) $unit->houseType->building_area }} m² · {{ $unit->houseType->bedrooms }} KT
    </p>

    <div class="mt-auto pt-4">
        <div class="mb-1.5 flex items-center justify-between text-xs">
            <span class="font-semibold {{ $unit->stock_status === 'ready' ? 'text-forest-700' : 'text-clay-600' }}">{{ $unit->stockLabel() }}</span>
            <span class="text-ink-soft tabular">{{ $unit->construction_progress }}% dibangun</span>
        </div>
        <x-progress :value="$unit->construction_progress" size="sm" />
    </div>
</a>
