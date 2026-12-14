<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {

        //Get all expenses with filters
         $validated = $request->validate([
        'category_id' => ['sometimes', 'nullable', 'integer'],
        'payment_method' => [
            'sometimes',
            'nullable',
            Rule::in(['cash', 'upi', 'card']),
        ],
        'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        'to' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
    ]);

    // Validate date range only when both dates are supplied
    if (
        !empty($validated['from']) &&
        !empty($validated['to']) &&
        $validated['to'] < $validated['from']
    ) {
        return response()->json([
            'success' => false,
            'message' => 'To date must be after or equal to From date.',
        ], 422);
    }


        $query = $request->user()
            ->expenses()
            ->with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if(!empty($validated['payment_method'])){
            $query->where(
                'payment_method',
                $validated['payment_method']
            );
        }

        if ($request->filled('from')) {
            $query->whereDate('expense_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('expense_date', '<=', $request->to);
        }

        $expenses = $query
            ->orderBy('expense_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'expenses' => $expenses,
        ]);
    }
    // Add new expense

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method' => [
                'required',
                Rule::in(['cash', 'upi', 'card']),
            ],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $this->checkCategoryOwnership(
            $request,
            $validated['category_id']
        );

        $expenses = $request->user()
            ->expenses()
            ->create($validated);

        $expenses->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Expense added Successfully',
            'expense' => $expenses,
        ], 201);
    }

    // view one expense
    public function show(Request $request, $id)
    {
        $expense = $request->user()
            ->expenses()
            ->with('category')
            ->findorFail($id);

        return response()->json([
            'success' => true,
            'expense' => $expense,
        ]);
    }

    // Update expense

   public function update(Request $request, $id)
{
    $expense = $request->user()
        ->expenses()
        ->findOrFail($id);

    // Validate expense data
    $validated = $request->validate([
        'category_id' => [
            'sometimes',
            'required',
            'exists:categories,id',
        ],

        'amount' => [
            'sometimes',
            'required',
            'numeric',
            'gt:0',
            'decimal:0,2',
        ],

        'payment_method' => [
            'sometimes',
            'required',
            Rule::in(['cash', 'upi', 'card']),
        ],

        'expense_date' => [
            'sometimes',
            'required',
            'date',
        ],

        'description' => [
            'sometimes',
            'nullable',
            'string',
            'max:255',
        ],
    ]);

    // Check category ownership
    if (isset($validated['category_id'])) {
        $this->checkCategoryOwnership(
            $request,
            $validated['category_id']
        );
    }

    // Update expense
    $expense->update($validated);

    $expense->load('category');

    return response()->json([
        'success' => true,
        'message' => 'Expense updated successfully',
        'expense' => $expense,
    ]);
}

    // Delete Expense

    public function destroy(Request $request, $id)
    {
        $expense = $request->user()
            ->expenses()
            ->findorFail($id);

        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'Expense Deleted Successfully',
        ]);
    }

    // check if category is default or belongs to logged-in user
    private function checkCategoryOwnership(
        Request $request,
        $categoryId
    ) {
        $category = Category::findorFail($categoryId);

        abort_unless(
            $category->user_id === null ||
            $category->user_id === $request->user()->id,
            403,
            'You cannot use this category.'
        );

        abort_unless(
            $category->type === 'expense',
            422,
            'Please Select an expense Category'
        );
    }
}
