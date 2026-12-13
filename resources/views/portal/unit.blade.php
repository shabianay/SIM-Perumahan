@extends('layouts.public', ['title' => 'Unit '.$unit->code, 'description' => $unit->houseType->name.' di Blok '.$unit->block.', '.rupiah($unit->price).', '.$unit->salesLabel().'.'])

@push('head')
    @vite(['resources/js/unit-live.js', 'resources/js/map.js'])
@endpush

@section('footer-class', 'pb-20 lg:pb-0')

@section('content')
    @php $type = $unit->houseType; @endphp
    <div class="shell pt-6 sm:pt-8"
        x-data="unitLive(@js($unit->publicPayload()), '{{ route('portal.units.status') }}')">
        <nav class="text-sm text-ink-soft" aria-label="Remah roti">
            <a href="{{ route('portal.catalog') }}" class="hover:text-ink">Katalog</a> <span class="mx-1">/</span>
            <a href="{{ route('portal.catalog', ['block' => $unit->block]) }}" class="hover:text-ink">Blok {{ $unit->block }}</a> <span class="mx-1">/</span>
            <span class="text-ink">{{ $unit->code }}</span>
        </nav>

        <div x-show="flash" x-cloak x-transition class="mt-4 flex items-center gap-2 rounded-xl border border-clay-100 bg-clay-50 px-4 py-3 text-sm font-semibold text-clay-700" role="status">
            <x-icon name="info" class="size-4" /> Data unit ini baru saja diperbarui oleh pengelola.
        </div>

        <div class="mt-5 grid gap-8 lg:grid-cols-[minmax(0,1fr)_400px] xl:gap-12">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-[2.25rem] leading-none font-extrabold tracking-tight sm:text-5xl">Unit {{ $unit->code }}</h1>
                    <span class="chip px-3 py-1 text-sm"
                        :class="{ 'bg-avail-soft text-avail': unit.sales_status === 'tersedia', 'bg-booked-soft text-[#8a6208]': unit.sales_status === 'dipesan', 'bg-sold-soft text-ink-soft': unit.sales_status === 'terjual' }"
                        x-text="unit.sales_label">{{ $unit->salesLabel() }}</span>
                    <x-badge :color="$unit->stock_status === 'ready' ? 'green' : 'clay'"><span x-text="unit.stock_label">{{ $unit->stockLabel() }}</span></x-badge>
                </div>
                <p class="mt-2 text-lg text-ink-soft">{{ $type->name }} · Blok {{ $unit->block }} No. {{ $unit->number }}</p>

                <dl class="mt-6 grid grid-cols-2 border-y border-line sm:mt-8 sm:grid-cols-4">
                    @foreach ([['ruler', 'Luas tanah', (float) $type->land_area.' m²'], ['house', 'Luas bangunan', (float) $type->building_area.' m²'], ['bed', 'Kamar tidur', $type->bedrooms], ['bath', 'Kamar mandi', $type->bathrooms]] as $i => [$icon, $label, $value])
                        <div @class(['py-4 sm:px-5 sm:first:pl-0', 'border-l border-line pl-4' => $i % 2 === 1, 'sm:border-l sm:border-line' => $i > 0, 'border-t border-line sm:border-t-0' => $i >= 2])>
                            <dt class="flex items-center gap-1.5 text-xs font-semibold text-ink-soft"><x-icon :name="$icon" class="size-3.5" /> {{ $label }}</dt>
                            <dd class="mt-1 text-xl font-extrabold tabular">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($type->description)
                    <p class="mt-6 max-w-[65ch] leading-relaxed text-ink-soft">{{ $type->description }}</p>
                @endif

                {{-- Progres pembangunan (F-15) --}}
                <section class="mt-10" aria-labelledby="progres">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <h2 id="progres" class="section-title">Progres pembangunan</h2>
                        <p class="text-xs text-ink-soft">Diperbarui {{ tanggal($unit->progress_updated_at ?? $unit->updated_at, 'j F Y') }}</p>
                    </div>
                    <div class="card card-pad mt-3">
                        <div class="flex items-baseline justify-between">
                            <span class="text-4xl font-extrabold tabular" x-text="unit.progress + '%'">{{ $unit->construction_progress }}%</span>
                            <span class="text-sm font-semibold text-ink-soft" x-text="unit.progress >= 100 ? 'Bangunan selesai' : 'Sedang dibangun'">{{ $unit->construction_progress >= 100 ? 'Bangunan selesai' : 'Sedang dibangun' }}</span>
                        </div>
                        <div class="mt-3 h-3 overflow-hidden rounded-full bg-paper-2">
                            <div class="h-full rounded-full transition-all duration-700" :class="unit.progress >= 100 ? 'bg-avail' : 'bg-clay-500'" :style="`width: ${unit.progress}%`" style="width: {{ $unit->construction_progress }}%"></div>
                        </div>

                        @if ($unit->constructionUpdates->isNotEmpty())
                            <ol class="mt-6 space-y-4 border-l-2 border-line pl-5">
                                @foreach ($unit->constructionUpdates as $update)
                                    <li class="relative">
                                        <span class="absolute top-1 -left-[27px] size-3 rounded-full border-2 border-white bg-clay-500 ring-2 ring-clay-100"></span>
                                        <div class="flex flex-wrap items-baseline gap-x-3">
                                            <span class="font-bold tabular">{{ $update->percent }}%</span>
                                            <span class="text-sm text-ink">{{ $update->note }}</span>
                                            <span class="text-xs text-ink-soft">{{ tanggal($update->reported_at, 'j M Y') }}</span>
                                        </div>
                                        @if ($update->photo_path)
                                            <a href="{{ Storage::url($update->photo_path) }}" target="_blank" class="mt-2 block w-fit">
                                                <img src="{{ Storage::url($update->photo_path) }}" alt="Foto progres {{ $update->percent }}% unit {{ $unit->code }}" loading="lazy" class="h-36 rounded-xl border border-line object-cover">
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @elseif ($unit->construction_progress >= 100)
                            <p class="mt-4 text-sm text-ink-soft">Unit ready stock — bangunan sudah selesai dan bisa disurvei.</p>
                        @endif
                    </div>
                </section>

                {{-- Posisi di site plan & peta --}}
                <section class="mt-10" aria-labelledby="posisi">
                    <h2 id="posisi" class="section-title">Posisi unit</h2>
                    <div class="mt-3 grid gap-4 md:grid-cols-2">
                        <a href="{{ route('portal.siteplan') }}#{{ $unit->code }}" class="card block overflow-hidden p-2" aria-label="Lihat di site plan">
                            @include('portal.partials.siteplan-svg', ['units' => $siteUnits, 'highlight' => $unit->code, 'class' => 'h-auto w-full rounded-xl'])
                        </a>
                        @if ($unit->latitude)
                            <div class="card overflow-hidden">
                                <div class="h-full min-h-64" data-map data-zoom="18"
                                    data-center="{{ json_encode([$unit->latitude, $unit->longitude]) }}"
                                    data-units="{{ json_encode([['code' => $unit->code, 'latitude' => $unit->latitude, 'longitude' => $unit->longitude, 'sales_status' => $unit->sales_status, 'label' => $type->name, 'url' => '#', 'highlight' => true]]) }}"></div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Panel harga & minat (F-13, F-16) --}}
            <aside id="minat" class="scroll-mt-20 lg:sticky lg:top-24 lg:self-start">
                <div class="card card-pad">
                    <p class="text-sm font-semibold text-ink-soft">Harga unit</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight tabular" x-text="unit.price_label">{{ rupiah($unit->price) }}</p>
                    <p class="mt-1 text-xs text-ink-soft">Harga dapat berubah; yang tampil di sini adalah data terbaru dari pengelola.</p>

                    @if (session('lead_sent'))
                        <div class="mt-5 rounded-xl bg-forest-50 p-4 text-sm font-semibold text-forest-800" role="status">
                            <x-icon name="check" class="mb-1 size-5" /> {{ session('lead_sent') }}
                        </div>
                    @else
                        <form method="POST" action="{{ route('portal.lead', $unit->code) }}" class="mt-5 space-y-3" x-data="{ consent: {{ old('consent') ? 'true' : 'false' }} }">
                            @csrf
                            <p class="font-bold">Tertarik dengan unit ini?</p>
                            <x-field name="name">
                                <input id="name" name="name" value="{{ old('name') }}" class="input @error('name') input-error @enderror" placeholder="Nama lengkap" required autocomplete="name">
                            </x-field>
                            <x-field name="phone">
                                <input id="phone" name="phone" value="{{ old('phone') }}" class="input @error('phone') input-error @enderror" placeholder="Nomor HP / WhatsApp" inputmode="tel" required autocomplete="tel">
                            </x-field>
                            <x-field name="message">
                                <textarea id="message" name="message" rows="2" class="input" placeholder="Pesan (opsional), mis. jadwal survei">{{ old('message') }}</textarea>
                            </x-field>
                            <label class="flex items-start gap-2.5 text-xs leading-relaxed text-ink-soft">
                                <input type="checkbox" name="consent" value="1" x-model="consent" class="mt-0.5 size-4 rounded border-line text-forest-700 focus:ring-forest-500">
                                <span>Saya setuju nama dan nomor HP saya disimpan dan dipakai tim pemasaran untuk menghubungi saya terkait unit ini, sesuai <a href="{{ route('portal.privacy') }}" class="font-semibold underline" target="_blank">kebijakan privasi</a>.</span>
                            </label>
                            @error('consent') <p class="error">{{ $message }}</p> @enderror
                            <div class="grid gap-2 pt-1">
                                <button name="channel" value="formulir" class="btn btn-primary w-full" :disabled="!consent">Minta dihubungi</button>
                                <button name="channel" value="whatsapp" class="btn btn-secondary w-full" :disabled="!consent"><x-icon name="whatsapp" class="size-4 text-avail" /> Lanjut chat WhatsApp</button>
                            </div>
                        </form>
                    @endif
                </div>
                <p class="mt-3 px-1 text-xs leading-relaxed text-ink-soft">Portal ini hanya menyajikan informasi. Pemesanan, pembayaran unit, dan KPR diurus langsung bersama tim pemasaran.</p>
            </aside>
        </div>

        {{-- bilah harga lengket di ponsel --}}
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur lg:hidden">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs text-ink-soft">Unit {{ $unit->code }} · <span x-text="unit.sales_label">{{ $unit->salesLabel() }}</span></p>
                    <p class="truncate text-lg font-extrabold tracking-tight tabular" x-text="unit.price_label">{{ rupiah($unit->price) }}</p>
                </div>
                <a href="#minat" class="btn btn-primary shrink-0">Tanya unit ini</a>
            </div>
        </div>
    </div>
@endsection
