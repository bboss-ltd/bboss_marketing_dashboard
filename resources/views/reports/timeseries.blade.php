<x-layouts.app :title="__('Timeseries Report')">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Timeseries Report</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-300">Generate rollup-based timeseries reports.</p>
        </div>

        <form method="get" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs uppercase text-zinc-500 dark:text-zinc-400 mb-1">Sprint</label>
                <select name="sprint_id" id="sprintSelect" class="w-full rounded-md border-zinc-200 dark:border-zinc-700">
                    <option value="0">Select sprint…</option>
                    @foreach($sprints as $sprint)
                        <option value="{{ $sprint->id }}"
                                data-start="{{ optional($sprint->starts_at)?->toDateString() }}"
                                data-end="{{ optional($sprint->ends_at)?->toDateString() }}"
                                @selected((int) request('sprint_id') === $sprint->id)>
                            {{ $sprint->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs uppercase text-zinc-500 dark:text-zinc-400 mb-1">Metrics</label>
                <select name="metric[]" multiple size="6" class="w-full rounded-md border-zinc-200 dark:border-zinc-700">
                    @php($metrics = $meta['metrics'] ?? ['remaining_points'])
                    @foreach(['scope_points','done_points','remaining_points','cards_added','cards_removed','estimate_delta'] as $m)
                        <option value="{{ $m }}" @selected(in_array($m, $metrics, true))>{{ $m }}</option>
                    @endforeach
                </select>
                <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">Cmd/Ctrl-click to select multiple.</div>
            </div>
            <div>
                <label class="block text-xs uppercase text-zinc-500 dark:text-zinc-400 mb-1">Granularity</label>
                @php($gran = $meta['granularity'] ?? 'day')
                <select name="granularity" class="w-full rounded-md border-zinc-200 dark:border-zinc-700">
                    <option value="day" @selected($gran === 'day')>Day</option>
                    <option value="hour" @selected($gran === 'hour')>Hour</option>
                </select>
            </div>
            <div>
                <label class="block text-xs uppercase text-zinc-500 dark:text-zinc-400 mb-1">From</label>
                <input name="from" id="fromInput" type="date" value="{{ $meta['from'] ?? '' }}"
                       class="w-full rounded-md border-zinc-200 dark:border-zinc-700"/>
            </div>
            <div>
                <label class="block text-xs uppercase text-zinc-500 dark:text-zinc-400 mb-1">To</label>
                <input name="to" id="toInput" type="date" value="{{ $meta['to'] ?? '' }}"
                       class="w-full rounded-md border-zinc-200 dark:border-zinc-700"/>
            </div>
            <div class="flex items-end gap-2 md:col-span-5">
                <button class="px-4 py-2 rounded-md bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900">
                    Run report
                </button>
                <button name="refresh" value="1"
                        class="px-4 py-2 rounded-md border border-zinc-200 dark:border-zinc-700">
                    Refresh rollups
                </button>
            </div>
        </form>

        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-4">
            @if($data->isEmpty())
                <div class="text-sm text-zinc-600 dark:text-zinc-300">
                    No data found. Select a sprint and run the report. Use “Refresh rollups” if needed.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                        <tr class="text-left text-zinc-500 dark:text-zinc-400">
                            <th class="py-2 pr-4">Bucket</th>
                            @foreach($meta['metrics'] as $metric)
                                <th class="py-2 pr-4">{{ $metric }}</th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($data as $row)
                            <tr class="border-t border-zinc-100 dark:border-zinc-800">
                                <td class="py-2 pr-4">{{ \Illuminate\Support\Carbon::parse($row->bucket_at)->toDateTimeString() }}</td>
                                @foreach($meta['metrics'] as $metric)
                                    <td class="py-2 pr-4">{{ $row->{$metric} ?? 0 }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const select = document.getElementById('sprintSelect');
                const fromInput = document.getElementById('fromInput');
                const toInput = document.getElementById('toInput');
                if (!select || !fromInput || !toInput) return;

                function applySprintDates() {
                    const opt = select.options[select.selectedIndex];
                    if (!opt) return;
                    const start = opt.getAttribute('data-start');
                    const end = opt.getAttribute('data-end');
                    if (start) fromInput.value = start;
                    if (end) toInput.value = end;
                }

                select.addEventListener('change', applySprintDates);
                applySprintDates();
            })();
        </script>
    @endpush
</x-layouts.app>
