@props([
    'href',
    'icon',
    'title',
    'description',
])

<a
    href="{{ $href }}"
    data-navbar-item
    class="navbar-item group/item relative z-10 flex items-center gap-3.5 rounded-[10px] px-3 py-2.5 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-500"
>
    <x-front::navbar-icon :name="$icon" class="text-gray-500 transition-colors group-hover/item:text-gray-950 dark:text-slate-300 dark:group-hover/item:text-white" />
    <span class="min-w-0">
        <span class="block font-medium">{{ $title }}</span>
        <span class="block text-[13.5px] leading-snug text-gray-600 dark:text-slate-300">{{ $description }}</span>
    </span>
</a>
