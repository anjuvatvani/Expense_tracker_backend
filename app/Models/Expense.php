<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Expense extends Model
{
    protected $fillable = [
        'category_id',
        'amount',
        'payment_method',
        'expense_date',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date'
    ]; 

    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function  category() : BelongsTo {
        return $this->belongsTo(Category::class);

    }
}
