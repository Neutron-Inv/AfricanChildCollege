<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use HasUlids;

    protected $table = 'schools';

    protected $fillable = [
        'name',
        'slug',
        'subdomain',
        'address',
        'email',
        'phone',
        'motto',
        'primary_color',
        'logo_file_id',
        'principal_signature_file_id',
        'principal_signature_label',
        'second_signature_file_id',
        'second_signature_label',
        'show_positions',
    ];

    protected function casts(): array
    {
        return [
            'show_positions' => 'boolean',
        ];
    }

    /**
     * Comment heading that follows the first signature label.
     * "Principal's signature" stays "Principal's comment".
     */
    public function commentHeading(): string
    {
        $label = trim((string) $this->principal_signature_label);
        if ($label === '') {
            return "Principal's comment";
        }

        if (preg_match('/signature$/i', $label)) {
            return trim((string) preg_replace('/signature$/i', 'comment', $label));
        }

        return str_ends_with(strtolower($label), 's') ? $label.' comment' : $label."'s comment";
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'logo_file_id');
    }

    public function principalSignature(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'principal_signature_file_id');
    }

    public function secondSignature(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'second_signature_file_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    public function academicSessions(): HasMany
    {
        return $this->hasMany(AcademicSession::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
