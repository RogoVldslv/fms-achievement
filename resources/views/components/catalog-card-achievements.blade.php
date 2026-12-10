@props([
    'visible',
    'peek' => null,
    'remainingCount' => 0,
    'emptyText' => null,
])

@if ($visible->isNotEmpty())
    <ul class="space-y-1.5 text-xs">
        @foreach ($visible as $achievement)
            <li class="rounded-lg border border-slate-100 bg-slate-50/70 px-2.5 py-1.5">
                <div class="truncate font-semibold text-slate-900">
                    {{ $achievement->title }}
                </div>
                @if ($achievement->detail?->result)
                    <div class="truncate font-medium text-emerald-700">
                        {{ $achievement->detail->result }}
                    </div>
                @endif
            </li>
        @endforeach

        @if ($peek !== null && $remainingCount > 0)
            <li class="relative max-h-10 overflow-hidden rounded-lg border border-slate-100 bg-slate-50/70 px-2.5 py-1.5">
                <div class="select-none blur-[1.5px] opacity-55" aria-hidden="true">
                    <div class="truncate font-semibold text-slate-900">
                        {{ $peek->title }}
                    </div>
                    @if ($peek->detail?->result)
                        <div class="truncate font-medium text-emerald-700">
                            {{ $peek->detail->result }}
                        </div>
                    @endif
                </div>
                <div class="pointer-events-none absolute inset-0 flex items-end justify-center bg-gradient-to-b from-transparent via-white/75 to-white pb-0.5">
                    <span class="rounded-full border border-slate-200 bg-white/95 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                        … ещё {{ $remainingCount }}
                    </span>
                </div>
            </li>
        @endif
    </ul>
@elseif ($emptyText)
    <p class="text-xs text-slate-500">
        {{ $emptyText }}
    </p>
@endif
