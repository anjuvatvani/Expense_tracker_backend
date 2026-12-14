<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Category::where(function ($q) use ($user) {
            $q->whereNull('user_id')
              ->orWhere('user_id', $user->id);
        });

        if ($request->filled('type')) {
            $request->validate([
                'type' => 'required|in:expense,income',
            ]);

            $query->where('type', $request->type);
        }

        $categories = $query
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'type' => 'required|in:expense,income',
        ]);

        $name = trim($validated['name']);
        $type = $validated['type'];

        $exists = Category::where('user_id', $user->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->where('type', $type)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'This category already exists.',
            ], 422);
        }

        $category = Category::create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => $type,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category added successfully.',
            'category' => $category,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();

        $category = Category::where('user_id', $user->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'type' => 'required|in:expense,income',
        ]);

        $name = trim($validated['name']);
        $type = $validated['type'];

        $exists = Category::where('user_id', $user->id)
            ->where('id', '!=', $category->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->where('type', $type)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'This category already exists.',
            ], 422);
        }

        $category->update([
            'name' => $name,
            'type' => $type,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully.',
            'category' => $category->fresh(),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $category = Category::where('user_id', $request->user()->id)
            ->findOrFail($id);

        try {
            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'Category deleted successfully.',
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'This category is already used in transactions and cannot be deleted.',
            ], 422);
        }
    }
}
