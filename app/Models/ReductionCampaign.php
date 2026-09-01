<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReductionCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'establishment_type',
        'establishment_id',
        'name',
        'image',
        'description',
        'product_or_service',
        'discount_type',
        'discount_value',
        'normal_price',
        'promotional_price',
        'date_debut',
        'date_fin',
        'quantity_available',
        'quantity_used',
        'conditions',
        'statut',
        'created_by',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'normal_price' => 'decimal:2',
        'promotional_price' => 'decimal:2',
        'date_debut' => 'date',
        'date_fin' => 'date',
        'quantity_available' => 'integer',
        'quantity_used' => 'integer',
        'statut' => 'integer',
    ];

    public function usages()
    {
        return $this->hasMany(ReductionCampaignUsage::class);
    }

    public function creator()
    {
        return $this->belongsTo(Professionnel::class, 'created_by');
    }

    public function scopeForEstablishment(Builder $query, string $type, int $id): Builder
    {
        return $query->where('establishment_type', $type)
            ->where('establishment_id', $id);
    }

    public function scopeApplicable(Builder $query, ?Carbon $date = null): Builder
    {
        $date = ($date ?: now())->toDateString();

        return $query->where('statut', 1)
            ->whereDate('date_debut', '<=', $date)
            ->whereDate('date_fin', '>=', $date)
            ->where(function (Builder $query) {
                $query->whereNull('quantity_available')
                    ->orWhereColumn('quantity_used', '<', 'quantity_available');
            });
    }
}
