<div class="overflow-x-auto">
    <table class="w-full text-xs text-left border-collapse">
        <thead>
            <tr class="bg-zinc-100 dark:bg-zinc-800/80 border-b border-zinc-200 dark:border-white/10">
                <th class="px-3 py-2.5 font-bold text-zinc-700 dark:text-zinc-200 border-r border-zinc-200 dark:border-white/10 sticky left-0 bg-zinc-100 dark:bg-zinc-800 z-10 w-16 text-center">
                    Tgl
                </th>
                @foreach ($this->items as $item)
                    <th class="px-3 py-2.5 font-bold text-center text-zinc-700 dark:text-zinc-200 border-r border-zinc-200 dark:border-white/10 min-w-[90px]">
                        <div>{{ $item->name }}</div>
                        <div class="text-[10px] font-normal text-zinc-400">
                            Selisih {{ $unit === 'kg' ? '(Kg)' : '(Pcs)' }}
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-200 dark:divide-white/5">
            @foreach ($this->circulationData['daily'] as $day => $data)
                <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.02]">
                    <td class="px-3 py-2 font-semibold text-center text-zinc-700 dark:text-zinc-300 border-r border-zinc-200 dark:border-white/10 sticky left-0 bg-white dark:bg-zinc-900 z-10">
                        {{ $day }}
                    </td>
                    @foreach ($this->items as $item)
                        @php
                            $diff = $data['diff'][$item->id] ?? null;
                            $actual = $data['actual'][$item->id] ?? null;
                            $bal = $data['bal'][$item->id] ?? 0;
                            $fmt = fn($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
                            $formattedDiff = $diff === null
                                ? '-'
                                : (abs($diff) < 0.001
                                    ? '0'
                                    : ($diff > 0 ? '+' . $fmt($diff) : $fmt($diff)));
                        @endphp
                        <td class="px-2 py-2 text-center border-r border-zinc-200 dark:border-white/10 font-medium text-zinc-900 dark:text-zinc-100"
                            title="Stok Nyata: {{ $actual !== null ? $fmt($actual) : '-' }} | Stok Buku: {{ $fmt($bal) }}">
                            {{ $formattedDiff }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
