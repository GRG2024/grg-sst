@extends('layouts.admin')
@section('title', 'Analytics')

@section('content')
<div x-data="analyticsDashboard()" x-init="loadData()">
    {{-- Header with period selector --}}
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Analytics</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Event tracking overview for {{ $site->name }}.</p>
        </div>
        <div class="flex items-center gap-1 rounded-lg bg-zinc-900 p-1 ring-1 ring-white/10">
            <template x-for="p in ['7d', '30d', '90d']">
                <button @click="period = p; loadData()"
                        :class="period === p ? 'bg-white/10 text-white' : 'text-zinc-400 hover:text-zinc-200'"
                        class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                        x-text="p"></button>
            </template>
        </div>
    </div>

    {{-- Loading state --}}
    <div x-show="loading" class="flex items-center justify-center py-24">
        <div class="text-sm text-zinc-500">Loading analytics...</div>
    </div>

    <div x-show="!loading" x-cloak>
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 mb-8">
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-5">
                <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Total Events</p>
                <p class="mt-2 text-2xl font-semibold text-white" x-text="formatNumber(data.kpi?.total_events)"></p>
            </div>
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-5">
                <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Unique Visitors</p>
                <p class="mt-2 text-2xl font-semibold text-white" x-text="formatNumber(data.kpi?.unique_visitors)"></p>
            </div>
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-5">
                <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Events Today</p>
                <p class="mt-2 text-2xl font-semibold text-white">
                    <span x-text="formatNumber(data.kpi?.events_today)"></span>
                    <span class="ml-1.5 text-sm font-medium"
                          :class="(data.kpi?.change_percent || 0) >= 0 ? 'text-emerald-400' : 'text-red-400'"
                          x-text="((data.kpi?.change_percent || 0) >= 0 ? '+' : '') + (data.kpi?.change_percent || 0) + '%'"></span>
                </p>
                <p class="mt-1 text-xs text-zinc-600" x-text="'vs yesterday: ' + formatNumber(data.kpi?.events_yesterday)"></p>
            </div>
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-5">
                <p class="text-xs font-medium text-zinc-500 uppercase tracking-wider">Delivery Rate</p>
                <p class="mt-2 text-2xl font-semibold"
                   :class="(data.kpi?.success_rate || 0) >= 95 ? 'text-emerald-400' : ((data.kpi?.success_rate || 0) >= 80 ? 'text-amber-400' : 'text-red-400')"
                   x-text="(data.kpi?.success_rate || 0) + '%'"></p>
            </div>
        </div>

        {{-- Event Volume Chart --}}
        <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-6 mb-6">
            <h2 class="text-sm font-semibold text-white mb-4">Event Volume</h2>
            <div style="height: 300px;">
                <canvas id="eventVolumeChart"></canvas>
            </div>
        </div>

        {{-- Two column layout --}}
        <div class="grid gap-6 lg:grid-cols-2 mb-6">
            {{-- Delivery Performance --}}
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-6">
                <h2 class="text-sm font-semibold text-white mb-4">Delivery Performance</h2>
                <div style="height: 280px;">
                    <canvas id="deliveryChart"></canvas>
                </div>
            </div>

            {{-- Event Type Distribution --}}
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-6">
                <h2 class="text-sm font-semibold text-white mb-4">Event Types</h2>
                <div style="height: 280px;">
                    <canvas id="eventTypesChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Two column layout --}}
        <div class="grid gap-6 lg:grid-cols-2 mb-6">
            {{-- Traffic Sources --}}
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-6">
                <h2 class="text-sm font-semibold text-white mb-4">Top Traffic Sources</h2>
                <div style="height: 280px;">
                    <canvas id="sourcesChart"></canvas>
                </div>
                <p x-show="!data.sources?.labels?.length" class="text-sm text-zinc-600 text-center py-8">No attribution data yet.</p>
            </div>

            {{-- Top Pages --}}
            <div class="rounded-lg bg-zinc-900 ring-1 ring-white/10 p-6">
                <h2 class="text-sm font-semibold text-white mb-4">Top Pages</h2>
                <div class="overflow-hidden">
                    <template x-if="data.pages?.length">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr>
                                    <th class="text-left text-zinc-500 font-medium pb-2">Page</th>
                                    <th class="text-right text-zinc-500 font-medium pb-2 w-20">Views</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(page, i) in data.pages" :key="i">
                                    <tr class="border-t border-white/5">
                                        <td class="py-2 text-zinc-300 truncate max-w-[250px]" :title="page.url" x-text="shortenUrl(page.url)"></td>
                                        <td class="py-2 text-right text-zinc-400 tabular-nums" x-text="formatNumber(page.count)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </template>
                    <p x-show="!data.pages?.length" class="text-sm text-zinc-600 text-center py-8">No page data yet.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const chartColors = [
    '#a3e635', '#38bdf8', '#818cf8', '#f472b6', '#fb923c',
    '#34d399', '#fbbf24', '#a78bfa', '#f87171', '#22d3ee'
];

Chart.defaults.color = '#71717a';
Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

function analyticsDashboard() {
    return {
        period: '7d',
        loading: true,
        data: {},
        charts: {},

        async loadData() {
            this.loading = true;
            try {
                const resp = await fetch(`/admin/analytics/data?period=${this.period}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                this.data = await resp.json();
                this.$nextTick(() => this.renderCharts());
            } catch (e) {
                console.error('Analytics fetch failed:', e);
            }
            this.loading = false;
        },

        renderCharts() {
            this.renderEventVolume();
            this.renderDelivery();
            this.renderEventTypes();
            this.renderSources();
        },

        destroyChart(name) {
            if (this.charts[name]) {
                this.charts[name].destroy();
                this.charts[name] = null;
            }
        },

        renderEventVolume() {
            this.destroyChart('volume');
            const el = document.getElementById('eventVolumeChart');
            if (!el || !this.data.event_volume?.labels?.length) return;

            const datasets = (this.data.event_volume.datasets || []).map((ds, i) => ({
                label: ds.label,
                data: ds.data,
                borderColor: chartColors[i % chartColors.length],
                backgroundColor: chartColors[i % chartColors.length] + '20',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                pointHoverRadius: 5,
            }));

            this.charts.volume = new Chart(el, {
                type: 'line',
                data: { labels: this.data.event_volume.labels, datasets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.03)' } },
                        x: { grid: { display: false } }
                    },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 16 } } }
                }
            });
        },

        renderDelivery() {
            this.destroyChart('delivery');
            const el = document.getElementById('deliveryChart');
            if (!el || !this.data.delivery?.labels?.length) return;

            const datasets = [];
            (this.data.delivery.datasets || []).forEach((ds, i) => {
                datasets.push({
                    label: ds.connector + ' (sent)',
                    data: ds.sent,
                    backgroundColor: '#10b981' + (i === 0 ? 'cc' : '80'),
                    stack: 'stack' + i,
                });
                datasets.push({
                    label: ds.connector + ' (failed)',
                    data: ds.failed,
                    backgroundColor: '#ef4444' + (i === 0 ? 'cc' : '80'),
                    stack: 'stack' + i,
                });
            });

            this.charts.delivery = new Chart(el, {
                type: 'bar',
                data: { labels: this.data.delivery.labels, datasets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, stacked: true, grid: { color: 'rgba(255,255,255,0.03)' } },
                        x: { stacked: true, grid: { display: false } }
                    },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } } }
                }
            });
        },

        renderEventTypes() {
            this.destroyChart('types');
            const el = document.getElementById('eventTypesChart');
            if (!el || !this.data.event_types?.labels?.length) return;

            this.charts.types = new Chart(el, {
                type: 'doughnut',
                data: {
                    labels: this.data.event_types.labels,
                    datasets: [{
                        data: this.data.event_types.data,
                        backgroundColor: chartColors.slice(0, this.data.event_types.labels.length),
                        borderWidth: 0,
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 12, font: { size: 12 } } } }
                }
            });
        },

        renderSources() {
            this.destroyChart('sources');
            const el = document.getElementById('sourcesChart');
            if (!el || !this.data.sources?.labels?.length) return;

            this.charts.sources = new Chart(el, {
                type: 'bar',
                data: {
                    labels: this.data.sources.labels,
                    datasets: [{
                        data: this.data.sources.data,
                        backgroundColor: '#818cf8cc',
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.03)' } },
                        y: { grid: { display: false } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        },

        formatNumber(n) {
            if (n == null) return '0';
            return new Intl.NumberFormat().format(n);
        },

        shortenUrl(url) {
            if (!url) return '';
            try {
                const u = new URL(url);
                return u.pathname + (u.search || '');
            } catch {
                return url;
            }
        }
    };
}
</script>
@endsection
