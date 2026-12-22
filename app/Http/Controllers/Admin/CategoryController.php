<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\SmartLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function getList(Request $request)
    {
        $query = Category::orderBy('created_at', 'desc');

        if ($request->filled('search_name')) {
            $query->where('name', 'like', $request->search_name . '%');
        }

        $categories = $query->paginate(15);

        return view('admin.categories.list', compact('categories'));
    }

    public function postCreate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'   => 'required|string|max:255|unique:categories,name',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            Category::create($request->only('name', 'status'));
        }
        catch (\Throwable $e) {
            SmartLog::throttledError('Category Creation Error: ' . $e->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to create category.'], 500);
        }
        session()->flash('success', 'Category created successfully.');
        return response()->json(['message' => 'Category created successfully.', 'status' => 'success']);
    }

    public function postUpdate(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'   => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
            'status' => 'required|in:active,inactive',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            $category->update($request->only('name', 'status'));
        } catch (\Throwable $e) {
            SmartLog::throttledError('Category Update Error: ' . $e->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to update category.'], 500);
        }

        session()->flash('success', 'Category updated successfully.');
        return response()->json(['message' => 'Category updated successfully.', 'status' => 'success']);
    }

    public function destroy(Request $request, $id)
    {
        try {
            $category = Category::withCount('events')->findOrFail($id);

            if ($category->events_count > 0) {
                return redirect()->back()->with('error', "Cannot delete this category. It is linked to {$category->events_count} event(s). Please reassign or delete those events first.");
            }

            $category->delete();
        }catch (\Throwable $e) {
            SmartLog::throttledError('Category Deletion Error: ' . $e->getMessage(), [], 60);

            return redirect()->back()->with('error', 'Failed to delete category. Please try again.');
        }
        return redirect()->back()->with('success', 'Category deleted successfully.');
    }
}