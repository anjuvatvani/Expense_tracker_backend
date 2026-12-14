<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\validation\Rule;

class BudgetController extends Controller
{
    //
    public function index(Request $request)
    {
        $budgets = $request->user()
            ->budgets()
            ->orderBy('month', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'budgets' => $budgets,
        ]);
    }

    // create monthly budget
    public function store(Request $request)
    {
        $validated = $request->validate([
            'month' => [
                'required',
                'date_format:Y-m',
                function ($attribute, $value, $fail) {
                    $month = (int) substr($value, 5, 2);

                    if ($month < 1 || $month > 12) {
                        $fail('Please enter a valid month.');
                    }
                },
                Rule::unique('budgets', 'month')
                    ->where('user_id', $request->user()->id),
            ],
            'amount' => 'required|numeric|gt:0|decimal:0,2',
        ]);

        $budget = $request->user()
            ->budgets()
            ->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Mothly budget created successfully',
        ], 201);
    }

    // get single budget
    public function show(Request $request, string $id)
    {
        $budget = $request->user()
            ->budgets()
            ->findorFail($id);

        return response()->json([
            'success' => true,
            'budget' => $budget,
        ]);
    }

    // update monthly budget
    public function update(Request $request, string $id)
    {
        $budget = $request->user()
            ->budgets()
            ->findorFail($id);

        $validated = $request->validate([
            'month' => [
                'sometimes',
                'required',
                'date_format:Y-m',
                function ($attribute, $value, $fail) {
                    $month = (int) substr($value, 5, 2);

                    if ($month < 1 || $month > 12) {
                        $fail('Please enter a valid month.');
                    }
                },
                Rule::unique('budgets', 'month')
                    ->where('user_id', $request->user()->id)
                    ->ignore($budget->id),
            ],
            'amount' => 'sometimes|required|numeric|gt:0|decimal:0,2',
        ]);

        $budget->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Budget update successfully',
            'budget' => $budget,
        ]);
    }

    // Delete budget

    public function destroy(Request $request, string $id)
    {
        $budget = $request->user()
            ->budgets()
            ->findorfail($id);

        $budget->delete();

        return response()->json([
            'success' => true,
            'message' => 'Budget deleted successfully',
        ]);
    }
}
