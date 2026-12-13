@if (session('status'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)" role="status"
        class="mb-5 flex items-start gap-3 rounded-xl border border-forest-200 bg-forest-50 px-4 py-3 text-sm text-forest-800">
        <x-icon name="check" class="mt-0.5 size-4 shrink-0" />
        <p class="flex-1">{{ session('status') }}</p>
        <button type="button" @click="show = false" class="text-forest-600 hover:text-forest-900" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
    </div>
@endif
@if ($errors->any() && ! ($hideErrors ?? false))
    <div role="alert" class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
        <div>
            @if ($errors->count() === 1)
                {{ $errors->first() }}
            @else
                <p class="font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
