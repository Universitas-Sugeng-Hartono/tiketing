<form action="{{ $action }}" method="POST" class="p-5 space-y-3">
    @csrf
    @if(($method ?? 'POST') !== 'POST')
        @method($method)
    @endif
    @include('project-plans.partials.fields', ['bound' => false])
    <div class="flex justify-end gap-2 pt-1">
        <button type="button" @click="addPlanModal = false" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Simpan</button>
    </div>
</form>
