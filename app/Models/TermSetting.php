<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TermSetting extends Model
{
    use HasFactory;

    /** The three periods a student can pay for. */
    public const PERIOD_SEM1 = 'sem1';
    public const PERIOD_SEM2 = 'sem2';
    public const PERIOD_YEAR = 'year';

    public const PERIODS = [
        self::PERIOD_SEM1 => 'Semester 1',
        self::PERIOD_SEM2 => 'Semester 2',
        self::PERIOD_YEAR => 'Full Year',
    ];

    protected $table = 'term_settings';
    protected $primaryKey = 'term_id';

    protected $fillable = [
        'academic_year_id',
        'period',
        'months',
        'start_date',
        'end_date',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'months' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'year_id');
    }

    public function prices()
    {
        return $this->hasMany(TermPrice::class, 'term_id', 'term_id');
    }

    /**
     * Price for a student: an exact class price wins over the program (major)
     * price, which wins over the default ("all") price.
     */
    public function priceFor(?int $majorId, array $classIds = []): ?float
    {
        $prices = $this->relationLoaded('prices') ? $this->prices : $this->prices()->get();

        $lookup = function (string $type, ?int $targetId) use ($prices): ?float {
            $row = $prices->first(fn (TermPrice $price) => $price->target_type === $type
                && (int) $price->target_id === (int) $targetId);

            return $row ? round((float) $row->amount, 2) : null;
        };

        foreach ($classIds as $classId) {
            $amount = $lookup(TermPrice::TARGET_CLASS, (int) $classId);

            if ($amount !== null) {
                return $amount;
            }
        }

        if ($majorId) {
            $amount = $lookup(TermPrice::TARGET_MAJOR, $majorId);

            if ($amount !== null) {
                return $amount;
            }
        }

        return $lookup(TermPrice::TARGET_ALL, null);
    }

    public function label(): string
    {
        return self::PERIODS[$this->period] ?? (string) $this->period;
    }
}
