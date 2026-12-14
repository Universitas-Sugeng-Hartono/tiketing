<div>
    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama rencana</label>
    <input type="text" name="name" required maxlength="255"
           @if($bound) x-model="form.name" @else value="{{ old('name') }}" @endif
           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
</div>
<div>
    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori</label>
    <input type="text" name="category" maxlength="180" list="plan-categories"
           @if($bound) x-model="form.category" @else value="{{ old('category') }}" @endif
           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
    <datalist id="plan-categories">
        @foreach($categories as $category)
            <option value="{{ $category }}"></option>
        @endforeach
    </datalist>
</div>
<div>
    <label class="block text-xs font-semibold text-slate-700 mb-1">PIC</label>
    <input type="text" name="pic" maxlength="100"
           @if($bound) x-model="form.pic" @else value="{{ old('pic') }}" @endif
           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
</div>
<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Mulai</label>
        <input type="date" name="start_date"
               @if($bound) x-model="form.start_date" @else value="{{ old('start_date') }}" @endif
               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Selesai</label>
        <input type="date" name="end_date"
               @if($bound) x-model="form.end_date" @else value="{{ old('end_date') }}" @endif
               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
    </div>
</div>
<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
        <select name="status" required
                @if($bound) x-model="form.status" @endif
                class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
            <option value="not_started" @selected(! $bound && old('status', 'not_started') === 'not_started')>Belum mulai</option>
            <option value="in_progress" @selected(! $bound && old('status') === 'in_progress')>Diproses</option>
            <option value="completed" @selected(! $bound && old('status') === 'completed')>Selesai</option>
            <option value="blocked" @selected(! $bound && old('status') === 'blocked')>Blocked</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Progress (%)</label>
        <input type="number" name="progress" min="0" max="100" required
               @if($bound) x-model="form.progress" @else value="{{ old('progress', 0) }}" @endif
               class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
    </div>
</div>
<div>
    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
    <textarea name="notes" rows="2" maxlength="1000"
              @if($bound) x-model="form.notes" @endif
              class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">@unless($bound){{ old('notes') }}@endunless</textarea>
</div>
<input type="hidden" name="sort_order" @if($bound) x-model="form.sort_order" @else value="{{ old('sort_order', 0) }}" @endif>
