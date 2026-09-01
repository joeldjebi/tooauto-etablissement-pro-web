<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReductionCampaignUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'reduction_campaign_id',
        'user_reduction_card_id',
        'user_id',
        'campaign_name',
        'product_or_service',
        'discount_type',
        'discount_value',
        'normal_price',
        'promotional_price',
        'montant_initial',
        'montant_reduction',
        'montant_final',
        'applied_by_id',
        'establishment_type',
        'establishment_id',
        'notes',
        'used_at',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'normal_price' => 'decimal:2',
        'promotional_price' => 'decimal:2',
        'montant_initial' => 'decimal:2',
        'montant_reduction' => 'decimal:2',
        'montant_final' => 'decimal:2',
        'used_at' => 'datetime',
    ];

    public function campaign()
    {
        return $this->belongsTo(ReductionCampaign::class, 'reduction_campaign_id');
    }

    public function userReductionCard()
    {
        return $this->belongsTo(UserReductionCard::class);
    }

    public function usager()
    {
        return $this->belongsTo(Usager::class, 'user_id');
    }

    public function appliedBy()
    {
        return $this->belongsTo(Professionnel::class, 'applied_by_id');
    }
}
