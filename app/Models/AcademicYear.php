<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasFactory;

    protected $table = 'academic_years';
    protected $primaryKey = 'year_id';

    protected $fillable = [
        'name',
        'is_current',
    ];

    protected $casts = [
        'is_current' => 'boolean',
    ];

    public function terms()
    {
        return $this->hasMany(TermSetting::class, 'academic_year_id', 'year_id');
    }

    public function term(string $period): ?TermSetting
    {
        return $this->terms->firstWhere('period', strtolower($period));
    }

    /**
     * The academic year used when a student pays: the one flagged as current,
     * otherwise the most recently created year.
     */
    public static function current(): ?self
    {
        return static::query()->where('is_current', true)->orderByDesc('year_id')->first()
            ?? static::query()->orderByDesc('year_id')->first();
    }
}
