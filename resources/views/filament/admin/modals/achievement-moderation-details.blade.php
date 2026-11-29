@php
    /** @var \App\Models\Achievement $achievement */
    $author = $achievement->user;
    $authorMeta = array_filter([
        $author?->membership_type?->label(),
        $author?->school_graduation_year ? 'Выпуск '.$author->school_graduation_year : null,
        $author?->email,
    ]);
@endphp

<div class="space-y-4 text-sm text-slate-700">
    {{-- Автор и мета-информация --}}
    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Участник</div>
        <div class="mt-1 font-semibold text-slate-900">
            {{ $author?->fullName() ?? '—' }}
        </div>
        @if ($authorMeta !== [])
            <div class="mt-0.5 text-xs text-slate-500">
                {{ implode(' · ', $authorMeta) }}
            </div>
        @endif
    </div>

    {{-- Статус, тип, год --}}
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

    @if ($achievement->moderation_status === \App\Enums\AchievementModerationStatus::Approved && $achievement->verified_at)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs text-emerald-900">
            Одобрено {{ $achievement->verified_at->format('d.m.Y H:i') }}
            @if ($achievement->verifiedByAdmin)
                · модератор: {{ $achievement->verifiedByAdmin->fullName() }}
            @endif
        </div>
    @endif

    @if ($achievement->moderation_status === \App\Enums\AchievementModerationStatus::Rejected)
        <div class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-900">
            <div class="font-semibold text-red-700">
                Отклонено {{ $achievement->rejected_at?->format('d.m.Y H:i') }}
                @if ($achievement->rejectedByAdmin)
                    · модератор: {{ $achievement->rejectedByAdmin->fullName() }}
                @endif
            </div>
            @if ($achievement->rejection_reason)
                <p class="mt-1">{{ $achievement->rejection_reason }}</p>
            @endif
        </div>
    @endif

    {{-- Подкреплённые пруфы --}}
    <div>
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Подкреплённые пруфы</div>
        @if ($achievement->evidence->isNotEmpty())
            <div class="mt-2 space-y-2.5">
                @foreach ($achievement->evidence as $item)
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        @if ($item->url)
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-500">Ссылка:</span>
                                <a
                                    href="{{ $item->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="truncate text-orange-600 underline hover:text-orange-700"
                                >
                                    {{ $item->url }}
                                </a>
                            </div>
                        @endif

                        @if ($item->file_path)
                            @php
                                $fileUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($item->file_path);
                                $extension = strtolower((string) pathinfo($item->file_path, PATHINFO_EXTENSION));
                                $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                            @endphp
                            <div class="{{ $item->url ? 'mt-2 border-t border-slate-100 pt-2' : '' }} space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-500">Прикреплённый файл:</span>
                                    <a
                                        href="{{ $fileUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Открыть файл ({{ basename($item->file_path) }})
                                    </a>
                                </div>

                                @if ($isImage)
                                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="block">
                                        <img
                                            src="{{ $fileUrl }}"
                                            alt="Подтверждающий файл"
                                            class="max-h-64 rounded-lg border border-slate-200 object-contain"
                                        >
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="mt-1 text-xs text-slate-500">Подтверждающие ссылки или файлы не прикреплены.</p>
        @endif
    </div>
</div>
