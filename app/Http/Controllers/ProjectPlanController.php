<?php

namespace App\Http\Controllers;

use App\Models\ProjectPlan;
use Illuminate\Http\Request;

class ProjectPlanController extends Controller
{
    /**
     * Roles yang diizinkan untuk menambah/edit/delete rencana proyek
     */
    private function canManageProjectPlans(): bool
    {
        $user = auth()->user()?->loadMissing('role');
        if (! $user || ! $user->role) {
            return false;
        }

        if ($user->isSuperuser()) {
            return true;
        }

        $allowedSlugs = ['supervisor-it', 'admin-it', 'admin', 'supervisor', 'yayasan', 'dekan'];
        if (in_array($user->role->slug, $allowedSlugs, true)) {
            return true;
        }

        $itSlugs = ['supervisor-it', 'admin-it', 'admin'];
        if ($user->isHeadOfRole() && in_array($user->role->slug, $itSlugs, true)) {
            return true;
        }

        $division = $user->division();
        if ($division && $user->isDivisionLeader($division)) {
            $haystack = strtolower(($division->slug ?? '').' '.($division->name ?? ''));
            if (str_contains($haystack, 'it') || str_contains($haystack, 'teknologi')) {
                return true;
            }
        }

        return false;
    }

    public function index()
    {
        $canManage = $this->canManageProjectPlans();
        $plans = ProjectPlan::active()->ordered()->get();
        $categories = ProjectPlan::active()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->filter();

        $dated = $plans->filter(fn (ProjectPlan $plan) => $plan->start_date);
        $timelineStart = $dated->min('start_date')?->copy()->startOfMonth() ?? now()->startOfMonth();
        $timelineEnd = $dated->max(fn (ProjectPlan $plan) => $plan->end_date ?? $plan->start_date)?->copy()->endOfMonth()
            ?? $timelineStart->copy()->addMonths(10)->endOfMonth();
        if ($timelineEnd->lt($timelineStart)) {
            $timelineEnd = $timelineStart->copy()->endOfMonth();
        }

        $planRows = $plans->map(fn (ProjectPlan $plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'category' => $plan->category,
            'pic' => $plan->pic,
            'status' => $plan->status,
            'progress' => (int) $plan->progress,
            'notes' => $plan->notes,
            'sort_order' => (int) $plan->sort_order,
            'start_date' => $plan->start_date?->toDateString(),
            'end_date' => $plan->end_date?->toDateString(),
        ])->values();

        return view('project-plans.index', compact('plans', 'planRows', 'categories', 'canManage', 'timelineStart', 'timelineEnd'));
    }

    public function create()
    {
        if (!$this->canManageProjectPlans()) {
            return redirect()->route('project-plans.index')->with('error', 'Anda tidak memiliki izin untuk menambah rencana proyek.');
        }

        return view('project-plans.create');
    }

    public function store(Request $request)
    {
        if (!$this->canManageProjectPlans()) {
            return redirect()->route('project-plans.index')->with('error', 'Anda tidak memiliki izin untuk menambah rencana proyek.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:180'],
            'pic' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:not_started,in_progress,completed,blocked'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'progress' => ['required', 'integer', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        ProjectPlan::create([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'pic' => $validated['pic'],
            'status' => $validated['status'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'progress' => $validated['progress'],
            'notes' => $validated['notes'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('project-plans.index')->with('success', 'Rencana proyek berhasil ditambahkan.');
    }

    public function edit(ProjectPlan $projectPlan)
    {
        if (!$this->canManageProjectPlans()) {
            return redirect()->route('project-plans.index')->with('error', 'Anda tidak memiliki izin untuk mengedit rencana proyek.');
        }

        return view('project-plans.edit', compact('projectPlan'));
    }

    public function update(Request $request, ProjectPlan $projectPlan)
    {
        if (!$this->canManageProjectPlans()) {
            return redirect()->route('project-plans.index')->with('error', 'Anda tidak memiliki izin untuk mengedit rencana proyek.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:180'],
            'pic' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:not_started,in_progress,completed,blocked'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'progress' => ['required', 'integer', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $projectPlan->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'pic' => $validated['pic'],
            'status' => $validated['status'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'progress' => $validated['progress'],
            'notes' => $validated['notes'],
            'sort_order' => $validated['sort_order'] ?? $projectPlan->sort_order,
            'is_active' => $validated['is_active'] ?? $projectPlan->is_active,
        ]);

        return redirect()->route('project-plans.index')->with('success', 'Rencana proyek berhasil diperbarui.');
    }

    public function destroy(ProjectPlan $projectPlan)
    {
        if (!$this->canManageProjectPlans()) {
            return redirect()->route('project-plans.index')->with('error', 'Anda tidak memiliki izin untuk menghapus rencana proyek.');
        }

        $projectPlan->delete();

        return redirect()->route('project-plans.index')->with('success', 'Rencana proyek berhasil dihapus.');
    }
}
