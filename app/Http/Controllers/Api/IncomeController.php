<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class IncomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = $request->user()->incomes();

        if($request->filled('from')){
            $query->whereData('income_data','>=','$request->form');
        }

        if($request->filled('to')){
            $query->whereData('income_data','<=','$request->to');
        }

        $incomes = $query
            ->orderBy('income_date','desc')
            ->orderBy('id','desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => $incomes,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {


        //
    }

    /**
     * Store a newly created resource in storage.
     */
   public function store(Request $request)
{
    $data = $request->validate([
        'source' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0.01',
        'income_date' => 'required|date',
        'notes' => 'nullable|string',
    ]);

    $income = $request->user()->incomes()->create($data);

    return response()->json([
        'success' => true,
        'message' => 'Income added successfully.',
        'income' => $income,
    ], 201);
}

    /**
     * Display the specified resource.
     */
    public function show(Request $request , string $id)
    {
        $income = $request->user()
            ->incomes()
            ->findorFail($id);

        return response()->json([
            'success' => true,
            'income' => $income,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $id)
{
    $data = $request->validate([
        'source' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0.01',
        'income_date' => 'required|date',
        'notes' => 'nullable|string',
    ]);

    $income = $request->user()->incomes()->findOrFail($id);
    $income->update($data);

    return response()->json([
        'success' => true,
        'message' => 'Income updated successfully.',
        'income' => $income,
    ]);
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request , string $id)
    {
        $income = $request->user()
            ->incomes()
            ->findorFail($id);
        
        $income->delete();


        return response()->json([
            'success' => true,
            'message' => 'Income deleted successfully',
        ]);
    }
}
