<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = ['user_id','book_id','loaned_at','returned_at','actual_returned_at','status', 'fine_amount', 'fine_paid_at'];

    protected $casts = [
        'loaned_at' => 'datetime',
        'returned_at' => 'datetime',
        'actual_returned_at' => 'datetime',
        'fine_paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function getCalculateFineAttribute()
    {
        // For returned books, return the stored fine amount
        if ($this->status === 'kembali') {
            return $this->fine_amount;
        }

        if ($this->status !== 'pinjam') {
            return 0;
        }

        $dailyFine = 5000;
        $graceDays = 0; // No grace period, fine starts from the day after return date

        $expectedReturn = \Carbon\Carbon::parse($this->returned_at)->addDays($graceDays);
        $returnDate = \Carbon\Carbon::now();

        $daysLate = max(0, $returnDate->diffInDays($expectedReturn, false));

        // Fine starts from 1 day late
        if ($daysLate >= 1) {
            return $daysLate * $dailyFine;
        }

        return 0;
    }

    public function getIsPaidAttribute()
    {
        return $this->fine_paid_at !== null;
    }
}
