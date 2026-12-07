<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MarkingScheme extends Model
{
    use HasUlids, BelongsToSchool;

    protected $table = 'marking_schemes';

    protected $fillable = [
        'school_id',
        'name',
        'ca1_max',
        'ca2_max',
        'ca3_max',
        'ca4_max',
        'exam_max',
    ];

    protected function casts(): array
    {
        return [
            'ca1_max' => 'integer',
            'ca2_max' => 'integer',
            'ca3_max' => 'integer',
            'ca4_max' => 'integer',
            'exam_max' => 'integer',
        ];
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'marking_scheme_class', 'marking_scheme_id', 'class_id');
    }

    /** @return array{ca1: int, ca2: int, ca3: int, ca4: int, exam: int, total: int, name: string} */
    public function limits(): array
    {
        return [
            'ca1' => $this->ca1_max,
            'ca2' => $this->ca2_max,
            'ca3' => $this->ca3_max,
            'ca4' => $this->ca4_max,
            'exam' => $this->exam_max,
            'total' => \App\Services\ExamsService::MAX_TOTAL,
            'name' => $this->name,
        ];
    }
}
