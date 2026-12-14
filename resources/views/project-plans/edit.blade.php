@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('project-plans.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Timeline
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <div class="mb-6">
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">Edit Rencana Proyek</h1>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui detail rencana proyek yang ada.</p>
        </div>

        <form action="{{ route('project-plans.update', $projectPlan) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Rencana / Tugas</label>
                <input type="text" name="name" value="{{ old('name', $projectPlan->name) }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-900">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                <input type="text" name="category" value="{{ old('category', $projectPlan->category) }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-900">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">PIC (Person In Charge)</label>
                <input type="text" name="pic" value="{{ old('pic', $projectPlan->pic) }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-900">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ old('start_date', $projectPlan->start_date?->format('Y-m-d')) }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Selesai</label>
                    <input type="date" name="end_date" value="{{ old('end_date', $projectPlan->end_date?->format('Y-m-d')) }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-900">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                    <select name="status" required
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:border-slate-900">
                        <option value="not_started" {{ old('status', $projectPlan->status) === 'not_started' ? 'selected' : '' }}>Belum Mulai</option>
                        <option value="in_progress" {{ old('status', $projectPlan->status) === 'in_progress' ? 'selected' : '' }}>Diproses</option>
                        <option value="completed" {{ old('status', $projectPlan->status) === 'completed' ? 'selected' : '' }}>Selesai</option>
                        <option value="blocked" {{ old('status', $projectPlan->status) === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Progress (%)</label>
                    <input type="number" name="progress" min="0" max="100" value="{{ old('progress', $projectPlan->progress) }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-900">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan</label>
                <textarea name="notes" rows="2"
                          placeholder="Catatan tambahan...">{{ old('notes', $projectPlan->notes) }}</textarea>
            </div>
            <div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" {{ $projectPlan->is_active ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                    <span class="text-xs font-medium text-slate-700">Aktif</span>
                </label>
            </div>
            <div class="flex items-center justify-between gap-4 pt-4 border-t border-slate-100">
                <form action="{{ route('project-plans.destroy', $projectPlan) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus rencana ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold transition">
                        Hapus
                    </button>
                </form>
                <div class="flex items-center gap-2">
                    <a href="{{ route('project-plans.index') }}"
                       class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold transition">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
