<?php

namespace App\Modules\Events\Http\Controllers\Admin;

use App\Modules\Core\Base\BaseController;
use App\Modules\Events\Models\EventCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryManagementController extends BaseController
{
    public function index(): View
    {
        $categories = EventCategory::withCount('events')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('events::admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('events::admin.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:event_categories,name',
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:20',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        EventCategory::create($validated);

        return redirect()
            ->route('admin.events.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(EventCategory $category): View
    {
        return view('events::admin.categories.edit', compact('category'));
    }

    public function update(Request $request, EventCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:event_categories,name,' . $category->id,
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:20',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $category->update($validated);

        return redirect()
            ->route('admin.events.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(EventCategory $category): RedirectResponse
    {
        if ($category->events()->exists()) {
            return redirect()
                ->route('admin.events.categories.index')
                ->with('error', 'Cannot delete category with existing events.');
        }

        $category->delete();

        return redirect()
            ->route('admin.events.categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}
