<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A paid entitlement for a student: semester 1, semester 2 or the full year.
 * Created when a payment is verified as PAID; the start/end dates are copied
 * from the term settings at that moment so later term edits do not move it.
 */
class StudentAccessPeriod extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $table = 'student_access_periods';
    protected $primaryKey = 'access_id';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'term_id',
        'period',
        'invoice_id',
        'payment_id',
        'starts_on',
        'ends_on',
        'status',
        'reminded_at',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'reminded_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(UniversityStudent::class, 'student_id', 'student_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'year_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }

    /**
     * The periods this entitlement covers: a full year covers both semesters.
     *
     * @return array<int, string>
     */
    public function coveredPeriods(): array
    {
        return $this->period === TermSetting::PERIOD_YEAR
            ? [TermSetting::PERIOD_SEM1, TermSetting::PERIOD_SEM2]
            : [$this->period];
    }
}
