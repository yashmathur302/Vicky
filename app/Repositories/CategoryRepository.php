<?php

namespace App\Repositories;

use App\Models\Category;

class CategoryRepository extends BaseRepository
{
    public function __construct(Category $category)
    {
        parent::__construct($category);
    }

    // Newest first; search matches the start of the name
    public function list(?string $search)
    {
        return Category::when($search, fn ($query) => $query->where('name', 'like', escape_like($search) . '%'))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    // For dropdowns, e.g. the event form
    public function active()
    {
        return Category::active()->get();
    }

    /*
     * Active categories plus the one already selected, even if it was made inactive since.
     * Without it, the dropdown would show a different category and saving would silently change it.
     */
    public function forDropdown(?int $selectedId)
    {
        return Category::active()
            ->when($selectedId, fn ($query) => $query->orWhere('id', $selectedId))
            ->orderBy('name')
            ->get();
    }

    public function findWithEventCount(int $id): Category
    {
        return Category::withCount('events')->findOrFail($id);
    }
}
