<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserReductionCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'reduction_card_id',
        'user_id',
        'abonnement_usager_id',
        'forfait_usager_id',
        'card_code',
        'qr_code',
        'date_debut',
        'date_fin',
        'statut',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'statut' => 'integer',
    ];

    public function usager()
    {
        return $this->belongsTo(Usager::class, 'user_id');
    }

    public function usages()
    {
        return $this->hasMany(ReductionCampaignUsage::class);
    }

    public function scopeValid(Builder $query, ?Carbon $date = null): Builder
    {
        $date = ($date ?: now())->toDateString();

        return $query->where('statut', 1)
            ->where(function (Builder $query) use ($date) {
                $query->whereNull('date_debut')
                    ->orWhereDate('date_debut', '<=', $date);
            })
            ->where(function (Builder $query) use ($date) {
                $query->whereNull('date_fin')
                    ->orWhereDate('date_fin', '>=', $date);
            });
    }
}
