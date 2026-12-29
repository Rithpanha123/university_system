<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TermPrice extends Model
{
    use HasFactory;

    /** Default price for every student. */
    public const TARGET_ALL = 'all';
    /** Price for a program (majors.major_id). */
    public const TARGET_MAJOR = 'major';
    /** Price for a single class (classes.class_id). */
    public const TARGET_CLASS = 'class';

    protected $table = 'term_prices';
    protected $primaryKey = 'price_id';

    protected $fillable = [
        'term_id',
        'target_type',
        'target_id',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function term()
    {
        return $this->belongsTo(TermSetting::class, 'term_id', 'term_id');
    }
}
