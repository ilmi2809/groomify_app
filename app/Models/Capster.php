<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Capster extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'role',
        'experience_years',
        'rating',
        'specialty',
        'availability_note',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:1',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'capster_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'capster_id');
    }

    public function getAverageRatingAttribute(): float
    {
        if ($this->relationLoaded('reviews')) {
            $avg = $this->reviews->avg('rating');
            return $avg !== null ? (float) number_format($avg, 1) : (float) $this->rating;
        }
        $avg = $this->reviews()->avg('rating');
        return $avg !== null ? (float) number_format($avg, 1) : (float) $this->rating;
    }

    public function getReviewsCountAttribute(): int
    {
        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }
        return $this->reviews()->count();
    }
}
