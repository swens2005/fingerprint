<?php

namespace App\Http\Controllers;

use App\Categorize\Group;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule as Validate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('categories/index', [
            'categories' => Category::query()
                ->ordered()
                ->withCount(['transactions', 'rules'])
                ->get()
                ->map(fn (Category $category): array => [
                    ...$this->present($category),
                    'transactions' => $category->transactions_count,
                    'rules' => $category->rules_count,
                ])
                ->all(),
            'groups' => Group::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::query()->create([
            ...$this->validated($request),
            'position' => Category::nextPosition(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$category->name} added."]);

        return to_route('categories.index');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('categories/edit', [
            'category' => $this->present($category),
            'groups' => Group::options(),
            'transactions' => $category->transactions()->count(),
            'rules' => $category->rules()->count(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$category->name} saved."]);

        return to_route('categories.index');
    }

    /**
     * Removes the category and its rules. Its transactions become
     * unsorted, also the ones that were sorted by hand.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;

        $category->transactions()->update(['category_source' => null]);
        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$name} removed."]);

        return to_route('categories.index');
    }

    /**
     * @return array{name: string, group: string, is_one_off: bool}
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        /** @var array{name: string, group: string, is_one_off?: bool} $data */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Validate::unique('categories', 'name')->ignore($category)],
            'group' => ['required', Validate::enum(Group::class)],
            'is_one_off' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Give the category a name.',
            'name.unique' => 'There is a category with this name already.',
            'group.required' => 'Choose a group.',
        ]);

        return [
            'name' => $data['name'],
            'group' => $data['group'],
            'is_one_off' => (bool) ($data['is_one_off'] ?? false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'group' => $category->group->value,
            'groupLabel' => $category->group->label(),
            'isOneOff' => $category->is_one_off,
        ];
    }
}
