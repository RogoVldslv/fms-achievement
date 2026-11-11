@php
    /** @var \App\Models\Achievement $achievement */
@endphp

<div class="space-y-4 text-sm text-slate-700">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-1 font-medium text-orange-700 ring-1 ring-orange-200">
            {{ $achievement->kind->label() }}
        </span>

        @if ($achievement->year)
            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-700">
                {{ $achievement->year }}
            </span>
        @endif

        <span @class([
            'inline-flex items-center rounded-full px-2.5 py-1 font-medium',
            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $achievement->moderation_status === \App\Enums\AchievementModerationStatus::Approved,
            'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $achievement->moderation_status === \App\Enums\AchievementModerationStatus::Pending,
            'bg-red-50 text-red-700 ring-1 ring-red-200' => $achievement->moderation_status === \App\Enums\AchievementModerationStatus::Rejected,
        ])>
            {{ $achievement->moderation_status->label() }}
        </span>
    </div>

    @if ($achievement->detail?->result)
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Результат</div>
            <p class="mt-1 font-medium text-slate-900">{{ $achievement->detail->result }}</p>
        </div>
    @endif

    @if ($achievement->description)
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Описание</div>
            <p class="mt-1 whitespace-pre-line text-slate-700">{{ $achievement->description }}</p>
        </div>
    @endif

    @if ($achievement->moderation_status === \App\Enums\AchievementModerationStatus::Rejected && $achievement->rejection_reason)
        <div class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-red-800">
            <div class="text-xs font-semibold uppercase tracking-wide text-red-600">Причина отклонения</div>
            <p class="mt-1">{{ $achievement->rejection_reason }}</p>
        </div>
    @endif

    @if ($achievement->evidence->isNotEmpty())
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Подтверждения</div>
            <ul class="mt-2 space-y-1.5">
                @foreach ($achievement->evidence as $item)
                    <li class="flex flex-wrap items-center gap-3">
                        @if ($item->url)
                            <a
                                href="{{ $item->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-orange-600 underline hover:text-orange-700"
                            >
                                {{ $item->url }}
                            </a>
                        @endif
                        @if ($item->file_path)
                            <a
                                href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->file_path) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                            >
                                Открыть файл
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
