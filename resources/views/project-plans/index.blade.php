@extends('layouts.app')

@section('content')
@php
    $statusBadges = [
        'not_started' => ['label' => 'Belum mulai', 'bar' => 'bg-slate-400', 'chip' => 'bg-slate-100 text-slate-700'],
        'in_progress' => ['label' => 'Diproses', 'bar' => 'bg-sky-500', 'chip' => 'bg-sky-50 text-sky-800'],
        'completed' => ['label' => 'Selesai', 'bar' => 'bg-emerald-500', 'chip' => 'bg-emerald-50 text-emerald-800'],
        'blocked' => ['label' => 'Blocked', 'bar' => 'bg-rose-500', 'chip' => 'bg-rose-50 text-rose-800'],
    ];

    $weekBlueprint = [
        ['label' => 'Jun 2026', 'weeks' => 4],
        ['label' => 'Jul 2026', 'weeks' => 5],
        ['label' => 'Agu 2026', 'weeks' => 4],
        ['label' => 'Sep 2026', 'weeks' => 5],
        ['label' => 'Okt 2026', 'weeks' => 4],
        ['label' => 'Nov 2026', 'weeks' => 5],
        ['label' => 'Des 2026', 'weeks' => 4],
        ['label' => 'Jan 2027', 'weeks' => 5],
        ['label' => 'Feb 2027', 'weeks' => 4],
        ['label' => 'Mar 2027', 'weeks' => 5],
        ['label' => 'Apr 2027', 'weeks' => 4],
    ];
    $weeks = [];
    foreach ($weekBlueprint as $month) {
        for ($week = 1; $week <= $month['weeks']; $week++) {
            $weeks[] = [
                'month' => $month['label'],
                'label' => 'W'.$week,
                'first' => $week === 1,
                'last' => $week === $month['weeks'],
            ];
        }
    }
    $weekCount = count($weeks);
    $ganttOrigin = '2026-06-01';
    $totalDays = $weekCount * 7;
    $rangeStart = \Carbon\Carbon::parse($ganttOrigin);
    $rangeEnd = $rangeStart->copy()->addDays($totalDays - 1);

    $counts = [
        'total' => $plans->count(),
        'completed' => $plans->where('status', 'completed')->count(),
        'in_progress' => $plans->where('status', 'in_progress')->count(),
        'blocked' => $plans->where('status', 'blocked')->count(),
        'not_started' => $plans->where('status', 'not_started')->count(),
    ];
@endphp

<script>
    function projectPlanPage() {
        return {
            canManage: @json($canManage),
            addPlanModal: @json($errors->any() && ! old('_editing')),
            editPlanModal: @json($errors->any() && (bool) old('_editing')),
            deleteConfirm: false,
            selectedPlan: null,
            filterCategory: '',
            filterStatus: '',
            viewMode: 'list',
            csrf: @json(csrf_token()),
            form: {
                id: null,
                name: @json(old('name', '')),
                category: @json(old('category', '')),
                pic: @json(old('pic', '')),
                status: @json(old('status', 'not_started')),
                start_date: @json(old('start_date', '')),
                end_date: @json(old('end_date', '')),
                progress: @json(old('progress', 0)),
                notes: @json(old('notes', '')),
                sort_order: @json(old('sort_order', 0)),
            },
            plans: @json($planRows),
            rangeStart: @json($ganttOrigin),
            totalDays: {{ $totalDays }},
            get filteredPlans() {
                return this.plans.filter(plan => {
                    if (this.filterCategory && plan.category !== this.filterCategory) return false;
                    if (this.filterStatus && plan.status !== this.filterStatus) return false;
                    return true;
                });
            },
            get groupedPlans() {
                const groups = {};
                this.filteredPlans.forEach(plan => {
                    const cat = plan.category || 'Tanpa kategori';
                    if (!groups[cat]) groups[cat] = [];
                    groups[cat].push(plan);
                });
                return groups;
            },
            get scheduled() {
                return this.filteredPlans.filter(plan => plan.start_date);
            },
            get unscheduled() {
                return this.filteredPlans.filter(plan => !plan.start_date);
            },
            barStyle(plan) {
                const start = new Date(plan.start_date + 'T00:00:00');
                const end = new Date((plan.end_date || plan.start_date) + 'T00:00:00');
                const origin = new Date(this.rangeStart + 'T00:00:00');
                const day = 86400000;
                const left = Math.max(0, Math.round((start - origin) / day));
                const width = Math.max(1, Math.round((end - start) / day) + 1);
                return 'left:' + ((left / this.totalDays) * 100) + '%;width:' + ((width / this.totalDays) * 100) + '%';
            },
            openEdit(plan) {
                this.form = {
                    id: plan.id,
                    name: plan.name || '',
                    category: plan.category || '',
                    pic: plan.pic || '',
                    status: plan.status || 'not_started',
                    start_date: plan.start_date || '',
                    end_date: plan.end_date || '',
                    progress: plan.progress ?? 0,
                    notes: plan.notes || '',
                    sort_order: plan.sort_order ?? 0,
                };
                this.editPlanModal = true;
            },
            openDelete(plan) {
                this.selectedPlan = plan;
                this.deleteConfirm = true;
            },
            syncingScroll: false,
            syncScroll(from) {
                const top = this.$refs.topScroll;
                const body = this.$refs.bodyScroll;
                if (!top || !body || this.syncingScroll) return;
                this.syncingScroll = true;
                if (from === 'top') {
                    body.scrollLeft = top.scrollLeft;
                } else {
                    top.scrollLeft = body.scrollLeft;
                }
                this.syncingScroll = false;
            },
            confirmDelete() {
                if (!this.selectedPlan) return;
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/project-plans/' + this.selectedPlan.id;
                const token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = this.csrf;
                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'DELETE';
                form.appendChild(token);
                form.appendChild(method);
                document.body.appendChild(form);
                form.submit();
            }
        };
    }
</script>

<div x-data="projectPlanPage()" class="space-y-5 pb-10">

    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Timeline Rencana</h1>
            <p class="text-xs text-slate-500 mt-0.5">Planning Digital Transformation USH. Kepala IT dan Admin IT bisa menambah atau mengubah item.</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5">
                <button type="button" @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-50'"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold">Daftar</button>
                <button type="button" @click="viewMode = 'timeline'"
                        :class="viewMode === 'timeline' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-50'"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold">Timeline</button>
            </div>
            <template x-if="canManage">
                <button type="button" @click="addPlanModal = true"
                        class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    Tambah rencana
                </button>
            </template>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        @foreach([
            ['Total', $counts['total'], 'text-slate-900'],
            ['Selesai', $counts['completed'], 'text-emerald-700'],
            ['Diproses', $counts['in_progress'], 'text-sky-700'],
            ['Blocked', $counts['blocked'], 'text-rose-700'],
            ['Belum mulai', $counts['not_started'], 'text-slate-600'],
        ] as [$label, $value, $tone])
            <div class="bg-white border border-slate-200 rounded-xl px-3 py-2.5">
                <p class="text-[10px] uppercase tracking-wide font-semibold text-slate-400">{{ $label }}</p>
                <p class="text-lg font-bold {{ $tone }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-slate-200 rounded-xl px-3 py-2.5 flex flex-wrap items-center gap-3">
        <label class="text-xs text-slate-500">Kategori
            <select x-model="filterCategory" class="ml-1 px-2 py-1.5 rounded-lg border border-slate-200 text-xs bg-white">
                <option value="">Semua</option>
                @foreach($categories as $category)
                    <option value="{{ $category }}">{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs text-slate-500">Status
            <select x-model="filterStatus" class="ml-1 px-2 py-1.5 rounded-lg border border-slate-200 text-xs bg-white">
                <option value="">Semua</option>
                @foreach($statusBadges as $key => $badge)
                    <option value="{{ $key }}">{{ $badge['label'] }}</option>
                @endforeach
            </select>
        </label>
        <span class="text-xs text-slate-400 ml-auto"><span x-text="filteredPlans.length"></span> item</span>
    </div>

    <div x-show="viewMode === 'list'" class="space-y-5">
        <template x-if="filteredPlans.length === 0">
            <div class="bg-white border border-slate-200 rounded-xl px-6 py-10 text-center text-xs text-slate-500">
                Belum ada rencana pada filter ini.
            </div>
        </template>
        <template x-for="(items, category) in groupedPlans" :key="category">
            <section>
                <div class="flex items-baseline justify-between mb-2">
                    <h2 class="text-sm font-bold text-slate-900" x-text="category"></h2>
                    <span class="text-[11px] text-slate-400" x-text="items.length + ' item'"></span>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-100">
                    <template x-for="plan in items" :key="plan.id">
                        <div class="px-3 py-2.5 flex items-start gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-slate-900" x-text="plan.name"></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    <span x-text="plan.pic || 'Tanpa PIC'"></span>
                                    <span class="text-slate-300"> · </span>
                                    <span x-text="plan.start_date ? plan.start_date : 'Belum dijadwalkan'"></span>
                                    <template x-if="plan.end_date"><span x-text="' → ' + plan.end_date"></span></template>
                                </p>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <div class="h-1.5 flex-1 max-w-[180px] bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full"
                                             :class="{
                                                'bg-slate-400': plan.status === 'not_started',
                                                'bg-sky-500': plan.status === 'in_progress',
                                                'bg-emerald-500': plan.status === 'completed',
                                                'bg-rose-500': plan.status === 'blocked'
                                             }"
                                             :style="'width:' + plan.progress + '%'"></div>
                                    </div>
                                    <span class="text-[10px] font-semibold text-slate-500" x-text="plan.progress + '%'"></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                          :class="{
                                              'bg-slate-100 text-slate-700': plan.status === 'not_started',
                                              'bg-sky-50 text-sky-800': plan.status === 'in_progress',
                                              'bg-emerald-50 text-emerald-800': plan.status === 'completed',
                                              'bg-rose-50 text-rose-800': plan.status === 'blocked'
                                          }"
                                          x-text="{not_started:'Belum mulai',in_progress:'Diproses',completed:'Selesai',blocked:'Blocked'}[plan.status]"></span>
                                </div>
                            </div>
                            <template x-if="canManage">
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button" @click="openEdit(plan)" class="px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 rounded-md">Edit</button>
                                    <button type="button" @click="openDelete(plan)" class="px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 rounded-md">Hapus</button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </section>
        </template>
    </div>

    <div x-show="viewMode === 'timeline'" x-cloak class="space-y-4">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-100 text-[11px] text-slate-500">
                Jun 2026 – Apr 2027 · sekat W1–W4/W5 mengikuti bulan di Excel
            </div>
            <div x-ref="topScroll" @scroll="syncScroll('top')" class="overflow-x-scroll overflow-y-hidden border-b border-slate-200" style="height:16px">
                <div class="h-px min-w-[1880px]"></div>
            </div>
            <div class="overflow-hidden">
            <div x-ref="bodyScroll" @scroll="syncScroll('body')" class="max-h-[calc(100vh-260px)] overflow-auto" style="margin-bottom: -16px; padding-bottom: 16px;">
                <div class="min-w-[1880px]">
                    <div class="sticky top-0 z-20 bg-white shadow-[0_1px_0_0_rgb(226,232,240)]">
                        <div class="grid border-b border-slate-200" style="grid-template-columns: 220px repeat({{ $weekCount }}, minmax(32px, 1fr));">
                            <div class="sticky left-0 z-30 bg-slate-50 border-r border-slate-200 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">Rencana</div>
                            @foreach($weekBlueprint as $month)
                                <div class="px-1 py-1.5 text-[10px] font-bold text-slate-700 text-center border-l-2 border-slate-300 bg-slate-50 truncate" style="grid-column: span {{ $month['weeks'] }};">{{ $month['label'] }}</div>
                            @endforeach
                        </div>
                        <div class="grid border-b border-slate-200" style="grid-template-columns: 220px repeat({{ $weekCount }}, minmax(32px, 1fr));">
                            <div class="sticky left-0 z-30 bg-slate-50 border-r border-slate-200"></div>
                            @foreach($weeks as $week)
                                <div class="py-1 text-center text-[9px] font-semibold text-slate-400 bg-white {{ $week['first'] ? 'border-l-2 border-slate-300' : 'border-l border-slate-200' }}">{{ $week['label'] }}</div>
                            @endforeach
                        </div>
                    </div>
                    <template x-if="scheduled.length === 0">
                        <p class="px-3 py-6 text-xs text-slate-400">Belum ada item yang punya tanggal mulai. Isi tanggal lewat Edit, lalu timeline akan muncul.</p>
                    </template>
                    <template x-for="plan in scheduled" :key="'gantt-'+plan.id">
                        <div class="grid border-b border-slate-100" style="grid-template-columns: 220px repeat({{ $weekCount }}, minmax(32px, 1fr));">
                            <button type="button" class="sticky left-0 z-10 bg-white text-left px-3 py-2 border-r border-slate-200 min-w-0" @click="canManage && openEdit(plan)">
                                <p class="text-[11px] font-semibold text-slate-800 truncate" x-text="plan.name"></p>
                                <p class="text-[10px] text-slate-400 truncate" x-text="plan.pic || plan.category || ''"></p>
                            </button>
                            <div class="relative h-10" style="grid-column: span {{ $weekCount }};">
                                <div class="absolute inset-0 grid" style="grid-template-columns: repeat({{ $weekCount }}, minmax(0, 1fr));">
                                    @foreach($weeks as $week)
                                        <div class="{{ $week['first'] ? 'border-l-2 border-slate-300' : 'border-l border-slate-100' }}"></div>
                                    @endforeach
                                </div>
                                <div class="absolute top-1/2 -translate-y-1/2 h-2.5 rounded-sm"
                                     :class="{
                                        'bg-slate-400': plan.status === 'not_started',
                                        'bg-sky-500': plan.status === 'in_progress',
                                        'bg-emerald-500': plan.status === 'completed',
                                        'bg-rose-500': plan.status === 'blocked'
                                     }"
                                     :style="barStyle(plan)"
                                     :title="plan.name"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            </div>
        </div>

        <template x-if="unscheduled.length">
            <div class="bg-white border border-slate-200 rounded-xl p-3">
                <h3 class="text-xs font-bold text-slate-800 mb-2">Belum dijadwalkan</h3>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="plan in unscheduled" :key="'open-'+plan.id">
                        <button type="button" @click="canManage && openEdit(plan)"
                                class="px-2 py-1 rounded-md bg-slate-50 border border-slate-200 text-[11px] text-slate-700 max-w-full truncate"
                                x-text="plan.name"></button>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <div x-show="deleteConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.outside="deleteConfirm = false" class="bg-white rounded-2xl border border-slate-200 max-w-sm w-full p-5">
            <h3 class="text-sm font-bold text-slate-900">Hapus rencana?</h3>
            <p class="text-xs text-slate-500 mt-1" x-text="selectedPlan?.name"></p>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" @click="deleteConfirm = false" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                <button type="button" @click="confirmDelete()" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold">Hapus</button>
            </div>
        </div>
    </div>

    <div x-show="addPlanModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.outside="addPlanModal = false" class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Tambah rencana</h2>
                <button type="button" @click="addPlanModal = false" class="text-slate-400">✕</button>
            </div>
            @include('project-plans.partials.form', ['action' => route('project-plans.store'), 'method' => 'POST', 'editing' => false])
        </div>
    </div>

    <div x-show="editPlanModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
        <div @click.outside="editPlanModal = false" class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Edit rencana</h2>
                <button type="button" @click="editPlanModal = false" class="text-slate-400">✕</button>
            </div>
            <form method="POST" :action="'/project-plans/' + form.id" class="p-5 space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="_editing" value="1">
                @include('project-plans.partials.fields', ['bound' => true])
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="editPlanModal = false" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
