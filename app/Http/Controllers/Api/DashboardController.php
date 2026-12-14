<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1.validate selected month

        $validated = $request->validate([
            'month' => 'sometimes|required|date_format:Y-m',
        ]);

        // if month is not provided, use current month

        $month = $validated['month'] ?? now()->format('Y-m');

        $startDate = Carbon::createFromFormat('Y-m', $month)
            ->startOfMonth()
            ->toDateString();

        $endDate = Carbon::createFromFormat('Y-m', $month)
            ->endOfMonth()
            ->toDateString();

        $user = $request->user();

        // calculate total income
        $totalIncome = $user->incomes()
            ->whereBetween('income_date', [$startDate, $endDate])
            ->sum('amount');

        // calculate totla expenss
        $totalExpense = $user->expenses()
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        // 4.get monthly budget
        $budget = $user->budgets()
            ->where('month', $month)
            ->first();

        $budgetAmount = $budget?->amount ?? 0;

        // 5.Convert amount to paise

        $incomePaise = $this->toPaise($totalIncome);
        $expensePaise = $this->toPaise($totalExpense);
        $budgetPaise = $this->toPaise($budgetAmount);

        // 6.calculate balances
        $remainingBalance = $incomePaise - $expensePaise;
        $budgetRemaining = $budgetPaise - $expensePaise;

        $budgetUsagePercentage = $budgetPaise > 0
            ? round(($expensePaise / $budgetPaise) * 100, 2)
            : 0;

        $savingPercentage = $incomePaise > 0
            ? round(($remainingBalance / $incomePaise) * 100, 2)
            : 0;

        // Category wise expense breakdown

        $categoryExpense = $user->expenses()
            ->with('category:id,name')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->select('category_id')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('category_id')
            ->get()
            ->map(function ($item) {
                return [
                    'category_id' => $item->category_id,
                    'category_name' => $item->category?->name ?? 'uncategorized',
                    'total' => $item->total,
                ];
            });

        // Get recent expenses
        $recentExpenses = $user->expenses()
            ->with('category:id,name')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function ($expense) {
                return [
                    'id' => $expense->id,
                    'type' => 'expense',
                    'title' => $expense->category?->name ?? 'Expense',
                    'amount' => $expense->amount,
                    'date' => $expense->expense_date?->format('Y-m-d'),
                    'payment_method' => $expense->payment_method,
                    'description' => $expense->description,
                ];
            });

        // Get recent incomes
        $recentIncomes = $user->incomes()
            ->whereBetween('income_date', [$startDate, $endDate])
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function ($income) {
                return [
                    'id' => $income->id,
                    'type' => 'income',
                    'title' => $income->source,
                    'amount' => $income->amount,
                    'date' => $income->income_date?->format('Y-m-d'),
                    'notes' => $income->notes,
                ];
            });

        // 10.combine and sort recent transactions

        $recentTransactions = $recentExpenses
            ->concat($recentIncomes)
            ->sortBy([
                ['date', 'desc'],
                ['id', 'desc'],
            ])
            ->take(5)
            ->values();

        return response()->json([
            'success' => true,
            'month' => $month,

            'summary' => [
                'total_income' => $this->formatMoney($incomePaise),
                'total_expenses' => $this->formatMoney($expensePaise),
                'remaining_balance' => $this->formatMoney($remainingBalance),
                'monthly_budget' => $this->formatMoney($budgetPaise),
                'budget_remaining' => $this->formatMoney($budgetRemaining),
                'budget_exceeded' => $budgetRemaining < 0,
                'budget_usage_percentage' => $budgetUsagePercentage,
                'savings_percentage' => $savingPercentage,
            ],

            'category_wise_expenses' => $categoryExpense,

            'recent_transactions' => $recentTransactions,
        ]);

    }

    // convert decimal rupees to integer paise

    private function toPaise($amount): int
    {
        $amount = (string) $amount;

        [$rupees, $paise] = array_pad(
            explode('.', $amount, 2),
            2,
            '0'
        );

        return ((int) $rupees * 100)
            + (int) str_pad($paise, 2, '0');
    }

    private function formatMoney(int $paise): string
    {
        $rupees = intdiv(abs($paise), 100);
        $remainingPaise = abs($paise) % 100;

        return ($paise < 0 ? '-' : '')
                .$rupees.'.'
                .str_pad((string) $remainingPaise, 2, '0', STR_PAD_LEFT);
    }
}
