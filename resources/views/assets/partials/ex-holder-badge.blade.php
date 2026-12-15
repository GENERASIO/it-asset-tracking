{{-- Penanda "pemegang sebelumnya" yang cocok dengan kata pencarian. Tag persegi rata kiri,
     rapi walau nama panjang (membungkus di dalam kotak, bukan balon). --}}
@if (!empty($asset->matched_ex_holders))
    <span data-ex-badge title="Pemegang sebelumnya (dari riwayat)"
          class="mt-1 flex w-fit max-w-[200px] items-start gap-1 rounded-md border border-red-100 bg-red-50 px-1.5 py-0.5 text-[11px] font-medium leading-snug text-red-600 dark:border-red-900/50 dark:bg-red-900/30 dark:text-red-300">
        <svg class="mt-[1px] h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
        </svg>
        <span class="break-words"><span class="opacity-70">Ex:</span> {{ implode(', ', $asset->matched_ex_holders) }}</span>
    </span>
@endif
