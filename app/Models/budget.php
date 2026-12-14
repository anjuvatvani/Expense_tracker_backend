<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class budget extends Model
{
        protected $fillable = [
            'month',
            'amount',
        ];

        protected $casts = [
            'amount' => 'decimal:2',
        ];

        public function user(): BelongsTo
        {
            return $this->belongsTo(User::class);
        }

}
