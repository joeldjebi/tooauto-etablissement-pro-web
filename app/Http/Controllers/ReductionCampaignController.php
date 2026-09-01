<?php

namespace App\Http\Controllers;

use App\Models\Etablissement;
use App\Models\ReductionCampaign;
use App\Models\ReductionCampaignUsage;
use App\Models\Type_de_prestation;
use App\Models\UserReductionCard;
use App\Services\WasabiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ReductionCampaignController extends Controller
{
    protected string $establishmentType = 'etablissement';

    public function __construct(
        protected WasabiService $wasabiService
    ) {}

    public function index(Request $request)
    {
        $context = $this->establishmentContext();

        if ($context instanceof \Illuminate\Http\RedirectResponse) {
            return $context;
        }

        [$user, $etablissement] = $context;

        $campaigns = ReductionCampaign::query()
            ->withCount('usages')
            ->forEstablishment($this->establishmentType, $etablissement->id)
            ->latest()
            ->get()
            ->map(function (ReductionCampaign $campaign) {
                $campaign->image_url = $this->signedImageUrl($campaign->image);
                $campaign->montant_reduction = max(0, (float) $campaign->normal_price - (float) $campaign->promotional_price);

                return $campaign;
            });

        $activeCampaign = ReductionCampaign::query()
            ->forEstablishment($this->establishmentType, $etablissement->id)
            ->applicable()
            ->first();

        if ($activeCampaign) {
            $activeCampaign->image_url = $this->signedImageUrl($activeCampaign->image);
        }

        $prestationOptions = $this->establishmentPrestationOptions($etablissement);

        $usages = $this->usageQuery($request, $etablissement->id)
            ->latest('used_at')
            ->paginate((int) $request->input('per_page', 15))
            ->withQueryString();

        return view('reduction_campaign.index', [
            'title' => 'Campagnes de reduction',
            'menu' => 'reduction-campaigns',
            'user' => $user,
            'etablissement' => $etablissement,
            'campaigns' => $campaigns,
            'activeCampaign' => $activeCampaign,
            'prestationOptions' => $prestationOptions,
            'usages' => $usages,
            'verifiedData' => session('verifiedData'),
        ]);
    }

    public function store(Request $request)
    {
        $context = $this->establishmentContext();

        if ($context instanceof \Illuminate\Http\RedirectResponse) {
            return $context;
        }

        [$user, $etablissement] = $context;
        $allowedPrestations = $this->establishmentPrestationOptions($etablissement)->pluck('libelle')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'description' => ['nullable', 'string'],
            'product_or_service' => ['required', 'array', 'min:1'],
            'product_or_service.*' => ['required', 'string', 'max:255', Rule::in($allowedPrestations)],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'normal_price' => ['required', 'numeric', 'gt:0'],
            'promotional_price' => ['required', 'numeric', 'min:0', 'lte:normal_price'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'quantity_available' => ['nullable', 'integer', 'min:1'],
            'conditions' => ['nullable', 'string'],
            'statut' => ['nullable', Rule::in([0, 1, '0', '1'])],
        ]);

        $validated['establishment_type'] = $this->establishmentType;
        $validated['establishment_id'] = $etablissement->id;
        $validated['product_or_service'] = $this->normalizeProductOrService($validated['product_or_service']);

        if (strlen($validated['product_or_service']) > 255) {
            return back()->withErrors(['product_or_service' => 'La liste des produits ou services selectionnes est trop longue.'])->withInput();
        }

        $validated['statut'] = (int) ($validated['statut'] ?? 1);
        $validated['quantity_used'] = 0;
        $validated['created_by'] = $user->id;
        $validated['discount_value'] = $this->calculateDiscountValue(
            $validated['discount_type'],
            (float) $validated['normal_price'],
            (float) $validated['promotional_price']
        );

        if ($request->hasFile('image')) {
            $validated['image'] = $this->wasabiService->uploadFile(
                $request->file('image'),
                config('wasabi.reduction_campaign_image_directory', 'reduction-campaigns/images'),
                'campaign'
            );
        }

        DB::transaction(function () use ($validated, $etablissement) {
            if ((int) $validated['statut'] === 1) {
                $this->disableOtherActiveCampaigns($etablissement->id);
            }

            ReductionCampaign::create($validated);
        });

        session()->flash('type', 'alert-success');
        session()->flash('message', 'Campagne creee avec succes.');

        return redirect()->route('reduction-campaign.index');
    }

    public function update(Request $request, $id)
    {
        $context = $this->establishmentContext();

        if ($context instanceof \Illuminate\Http\RedirectResponse) {
            return $context;
        }

        [$user, $etablissement] = $context;
        $allowedPrestations = $this->establishmentPrestationOptions($etablissement)->pluck('libelle')->all();

        $campaign = ReductionCampaign::query()
            ->withCount('usages')
            ->forEstablishment($this->establishmentType, $etablissement->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
            'description' => ['nullable', 'string'],
            'product_or_service' => ['required', 'array', 'min:1'],
            'product_or_service.*' => ['required', 'string', 'max:255', Rule::in($allowedPrestations)],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'normal_price' => ['required', 'numeric', 'gt:0'],
            'promotional_price' => ['required', 'numeric', 'min:0', 'lte:normal_price'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'quantity_available' => ['nullable', 'integer', 'min:1'],
            'conditions' => ['nullable', 'string'],
            'statut' => ['required', Rule::in([0, 1, '0', '1'])],
        ]);

        if ($campaign->usages_count > 0) {
            unset($validated['discount_type'], $validated['normal_price'], $validated['promotional_price']);
        } else {
            $validated['discount_value'] = $this->calculateDiscountValue(
                $validated['discount_type'],
                (float) $validated['normal_price'],
                (float) $validated['promotional_price']
            );
        }

        $validated['product_or_service'] = $this->normalizeProductOrService($validated['product_or_service']);

        if (strlen($validated['product_or_service']) > 255) {
            return back()->withErrors(['product_or_service' => 'La liste des produits ou services selectionnes est trop longue.'])->withInput();
        }

        $validated['statut'] = (int) $validated['statut'];

        if ($request->hasFile('image')) {
            $this->wasabiService->deleteFile($campaign->image);
            $validated['image'] = $this->wasabiService->uploadFile(
                $request->file('image'),
                config('wasabi.reduction_campaign_image_directory', 'reduction-campaigns/images'),
                'campaign'
            );
        }

        DB::transaction(function () use ($campaign, $validated, $etablissement) {
            $campaign->fill($validated);

            if ((int) $campaign->statut === 1) {
                $this->disableOtherActiveCampaigns($etablissement->id, $campaign->id);
            }

            $campaign->save();
        });

        session()->flash('type', 'alert-success');
        session()->flash('message', 'Campagne modifiee avec succes.');

        return redirect()->route('reduction-campaign.index');
    }

    public function destroy($id)
    {
        $context = $this->establishmentContext();

        if ($context instanceof \Illuminate\Http\RedirectResponse) {
            return $context;
        }

        [, $etablissement] = $context;

        $campaign = ReductionCampaign::query()
            ->forEstablishment($this->establishmentType, $etablissement->id)
            ->findOrFail($id);

        $this->wasabiService->deleteFile($campaign->image);
        $campaign->delete();

        session()->flash('type', 'alert-success');
        session()->flash('message', 'Campagne supprimee avec succes.');

        return redirect()->route('reduction-campaign.index');
    }

    public function verifyCard(Request $request)
    {
        $context = $this->establishmentContext();

        if ($context instanceof \Illuminate\Http\RedirectResponse) {
            return $context;
        }

        [, $etablissement] = $context;

        $request->validate([
            'card_code' => ['nullable', 'required_without:qr_code', 'string'],
            'qr_code' => ['nullable', 'required_without:card_code', 'string'],
        ]);

        $card = $this->validCardFromRequest($request);
        $campaign = $this->activeCampaign($etablissement->id);

        if (!$card) {
            session()->flash('type', 'alert-danger');
            session()->flash('message', 'Carte usager introuvable, inactive ou expiree.');

            return redirect()->route('reduction-campaign.index');
        }

        if (!$campaign) {
            session()->flash('type', 'alert-danger');
            session()->flash('message', 'Aucune campagne active disponible pour cet etablissement.');

            return redirect()->route('reduction-campaign.index');
        }

        $campaign->image_url = $this->signedImageUrl($campaign->image);

        return redirect()
            ->route('reduction-campaign.index')
            ->with('verifiedData', [
                'card' => $card,
                'usager' => $card->usager,
                'campaign' => $campaign,
                'amounts' => $this->amountPayload($campaign),
                'card_code' => $request->card_code,
                'qr_code' => $request->qr_code,
            ]);
    }

    public function apply(Request $request)
    {
        $context = $this->establishmentContext();

        if ($context instanceof \Illuminate\Http\RedirectResponse) {
            return $context;
        }

        [, $etablissement] = $context;

        $request->validate([
            'card_code' => ['nullable', 'required_without:qr_code', 'string'],
            'qr_code' => ['nullable', 'required_without:card_code', 'string'],
            'applied_by_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
        ]);

        $result = DB::transaction(function () use ($request, $etablissement) {
            $card = $this->validCardFromRequest($request);

            if (!$card) {
                return ['type' => 'alert-danger', 'message' => 'Carte usager introuvable, inactive ou expiree.'];
            }

            $campaign = ReductionCampaign::query()
                ->forEstablishment($this->establishmentType, $etablissement->id)
                ->lockForUpdate()
                ->applicable()
                ->first();

            if (!$campaign) {
                return ['type' => 'alert-danger', 'message' => 'Aucune campagne active disponible pour cet etablissement.'];
            }

            if ($campaign->quantity_available !== null && (int) $campaign->quantity_used >= (int) $campaign->quantity_available) {
                return ['type' => 'alert-danger', 'message' => 'La quantite disponible de cette campagne est epuisee.'];
            }

            $amounts = $this->amountPayload($campaign);

            ReductionCampaignUsage::create([
                'reduction_campaign_id' => $campaign->id,
                'user_reduction_card_id' => $card->id,
                'user_id' => $card->user_id,
                'campaign_name' => $campaign->name,
                'product_or_service' => $campaign->product_or_service,
                'discount_type' => $campaign->discount_type,
                'discount_value' => $campaign->discount_value,
                'normal_price' => $campaign->normal_price,
                'promotional_price' => $campaign->promotional_price,
                'montant_initial' => $amounts['montant_initial'],
                'montant_reduction' => $amounts['montant_reduction'],
                'montant_final' => $amounts['montant_final'],
                'applied_by_id' => $request->applied_by_id ?: Auth::id(),
                'establishment_type' => $campaign->establishment_type,
                'establishment_id' => $campaign->establishment_id,
                'notes' => $request->notes,
                'used_at' => now(),
            ]);

            $campaign->increment('quantity_used');

            return ['type' => 'alert-success', 'message' => 'Reduction appliquee avec succes. Montant final a payer: ' . number_format($amounts['montant_final'], 0, ',', ' ') . ' F CFA.'];
        });

        session()->flash('type', $result['type']);
        session()->flash('message', $result['message']);

        return redirect()->route('reduction-campaign.index');
    }

    protected function establishmentContext()
    {
        $user = Auth::user();

        if (!$user) {
            session()->flash('type', 'alert-danger');
            session()->flash('message', "L'utilisateur est introuvable.");

            return back();
        }

        $etablissement = Etablissement::where('professionnel_id', $user->id)
            ->orWhere('professionnel_id', $user->created_by)
            ->first();

        if (!$etablissement) {
            session()->flash('type', 'alert-danger');
            session()->flash('message', "L'etablissement est introuvable.");

            return back();
        }

        return [$user, $etablissement];
    }

    protected function usageQuery(Request $request, int $establishmentId): Builder
    {
        return ReductionCampaignUsage::query()
            ->with(['userReductionCard', 'usager', 'appliedBy'])
            ->where('establishment_type', $this->establishmentType)
            ->where('establishment_id', $establishmentId)
            ->when($request->filled('date_debut'), fn (Builder $query) => $query->whereDate('used_at', '>=', $request->date_debut))
            ->when($request->filled('date_fin'), fn (Builder $query) => $query->whereDate('used_at', '<=', $request->date_fin))
            ->when($request->filled('user_id'), fn (Builder $query) => $query->where('user_id', (int) $request->user_id))
            ->when($request->filled('campaign_id'), fn (Builder $query) => $query->where('reduction_campaign_id', (int) $request->campaign_id))
            ->when($request->filled('campaign'), fn (Builder $query) => $query->where('campaign_name', 'like', '%' . $request->campaign . '%'))
            ->when($request->filled('montant_min'), fn (Builder $query) => $query->where('montant_final', '>=', $request->montant_min))
            ->when($request->filled('montant_max'), fn (Builder $query) => $query->where('montant_final', '<=', $request->montant_max))
            ->when($request->filled('usager'), function (Builder $query) use ($request) {
                $columns = $this->searchableUsagerColumns();

                if (empty($columns)) {
                    return;
                }

                $search = '%' . $request->usager . '%';
                $query->whereHas('usager', function (Builder $query) use ($columns, $search) {
                    foreach ($columns as $index => $column) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $query->{$method}($column, 'like', $search);
                    }
                });
            });
    }

    protected function validCardFromRequest(Request $request): ?UserReductionCard
    {
        return UserReductionCard::query()
            ->with('usager')
            ->where(function (Builder $query) use ($request) {
                if ($request->filled('card_code')) {
                    $query->orWhere('card_code', $request->card_code);
                }

                if ($request->filled('qr_code')) {
                    $query->orWhere('qr_code', $request->qr_code);
                }
            })
            ->valid()
            ->first();
    }

    protected function activeCampaign(int $establishmentId): ?ReductionCampaign
    {
        return ReductionCampaign::query()
            ->forEstablishment($this->establishmentType, $establishmentId)
            ->applicable()
            ->first();
    }

    protected function disableOtherActiveCampaigns(int $establishmentId, ?int $exceptId = null): void
    {
        ReductionCampaign::query()
            ->forEstablishment($this->establishmentType, $establishmentId)
            ->where('statut', 1)
            ->when($exceptId, fn (Builder $query) => $query->where('id', '!=', $exceptId))
            ->update(['statut' => 0]);
    }

    protected function calculateDiscountValue(string $discountType, float $normalPrice, float $promotionalPrice): float
    {
        $discount = max(0, $normalPrice - $promotionalPrice);

        if ($discountType === 'percentage') {
            return round(($discount / $normalPrice) * 100, 2);
        }

        return round($discount, 2);
    }

    protected function establishmentPrestationOptions(Etablissement $etablissement)
    {
        $ids = json_decode($etablissement->type_de_prestations ?? '[]', true);

        if (!is_array($ids) || empty($ids)) {
            return collect();
        }

        return Type_de_prestation::query()
            ->whereIn('id', array_map('intval', $ids))
            ->orderBy('libelle')
            ->get();
    }

    protected function normalizeProductOrService(array $values): string
    {
        $values = array_values(array_unique(array_filter(array_map('trim', $values))));

        return implode(', ', $values);
    }

    protected function amountPayload(ReductionCampaign $campaign): array
    {
        $montantInitial = (float) $campaign->normal_price;
        $montantFinal = min((float) $campaign->promotional_price, $montantInitial);
        $montantReduction = max(0, $montantInitial - $montantFinal);

        return [
            'montant_initial' => round($montantInitial, 2),
            'montant_reduction' => round($montantReduction, 2),
            'montant_final' => round($montantFinal, 2),
            'discount_type' => $campaign->discount_type,
            'discount_value' => (float) $campaign->discount_value,
        ];
    }

    protected function signedImageUrl(?string $image): ?string
    {
        if (!$image) {
            return null;
        }

        return $this->wasabiService->temporaryUrl($image);
    }

    protected function searchableUsagerColumns(): array
    {
        return array_values(array_filter(
            ['nom', 'prenoms', 'name', 'mobile', 'email'],
            fn (string $column) => Schema::hasColumn('usagers', $column)
        ));
    }
}
