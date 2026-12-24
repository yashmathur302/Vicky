<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Category\CategoryRequest;
use App\Repositories\CategoryRepository;
use App\Support\SmartLog;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private CategoryRepository $categories)
    {
    }

    public function index(Request $request)
    {
        $categories = $this->categories->list($request->search_name);

        return view('admin.categories.list', compact('categories'));
    }

    public function store(CategoryRequest $request)
    {
        try {
            $this->categories->create($request->validated());
        } catch (\Throwable $e) {
            SmartLog::throttledError('Category Creation Error: ' . $e->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to create category.'], 500);
        }

        session()->flash('success', 'Category created successfully.');

        return response()->json(['message' => 'Category created successfully.', 'status' => 'success']);
    }

    public function update(CategoryRequest $request, $id)
    {
        $category = $this->categories->findOrFail((int) $id);

        try {
            $this->categories->update($category, $request->validated());
        } catch (\Throwable $e) {
            SmartLog::throttledError('Category Update Error: ' . $e->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to update category.'], 500);
        }

        session()->flash('success', 'Category updated successfully.');

        return response()->json(['message' => 'Category updated successfully.', 'status' => 'success']);
    }

    // A category that still has events can't be deleted
    public function destroy($id)
    {
        try {
            $category = $this->categories->findWithEventCount((int) $id);

            if ($category->events_count > 0) {
                return redirect()->back()->with('error', "Cannot delete this category. It is linked to {$category->events_count} event(s). Please reassign or delete those events first.");
            }

            $this->categories->delete($category);
        } catch (\Throwable $e) {
            SmartLog::throttledError('Category Deletion Error: ' . $e->getMessage(), [], 60);

            return redirect()->back()->with('error', 'Failed to delete category. Please try again.');
        }

        return redirect()->back()->with('success', 'Category deleted successfully.');
    }
}
