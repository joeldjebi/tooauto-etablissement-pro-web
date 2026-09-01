@include('layouts.header')
@include('layouts.menu')

@php
    $formatMoney = fn ($amount) => number_format((float) $amount, 0, ',', ' ') . ' F CFA';
    $formatDate = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('d/m/Y') : '';
@endphp

<div class="page-wrapper">
    <div class="content">
        @include('layouts.fileariane')

        @if(session()->has('message'))
            <div style="padding: 10px" class="alert {{ session()->get('type') }}">{{ session()->get('message') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row mb-3">
            <div class="col-md-8">
                <h5 class="card-title">Campagnes de réduction</h5>
            </div>
            <div class="col-md-4 text-end">
                <a href="" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCampaign">Nouvelle campagne</a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Campagne active</h6>
                            @if($activeCampaign)
                                <span class="badge bg-outline-success">Active</span>
                            @else
                                <span class="badge bg-outline-danger">Aucune</span>
                            @endif
                        </div>

                        @if($activeCampaign)
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    @if($activeCampaign->image_url)
                                        <img src="{{ $activeCampaign->image_url }}" alt="{{ $activeCampaign->name }}" class="img-fluid rounded">
                                    @else
                                        <div class="text-muted">Aucune image</div>
                                    @endif
                                </div>
                                <div class="col-md-9">
                                    <h5>{{ $activeCampaign->name }}</h5>
                                    <p class="mb-1">{{ $activeCampaign->product_or_service }}</p>
                                    <p class="mb-1">
                                        <strong>{{ $formatMoney($activeCampaign->promotional_price) }}</strong>
                                        <span class="text-muted">au lieu de {{ $formatMoney($activeCampaign->normal_price) }}</span>
                                    </p>
                                    <p class="mb-0">
                                        {{ $activeCampaign->discount_type === 'percentage' ? number_format((float) $activeCampaign->discount_value, 2, ',', ' ') . ' %' : $formatMoney($activeCampaign->discount_value) }}
                                        de réduction
                                    </p>
                                </div>
                            </div>
                        @else
                            <p class="mb-0">Aucune campagne active applicable pour cet établissement.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h6>Scanner une carte</h6>
                        <form action="{{ route('reduction-campaign.verify-card') }}" method="post">
                            @csrf
                            <div class="form-group">
                                <label>Code carte</label>
                                <input type="text" class="form-control" name="card_code" value="{{ old('card_code') }}" placeholder="card_code">
                            </div>
                            <div class="form-group">
                                <label>QR code</label>
                                <input type="text" class="form-control" name="qr_code" value="{{ old('qr_code') }}" placeholder="qr_code">
                            </div>
                            <button class="btn btn-submit w-100">Vérifier</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if($verifiedData)
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6>Carte vérifiée</h6>
                            <p class="mb-1">Campagne: <strong>{{ $verifiedData['campaign']->name }}</strong></p>
                            <p class="mb-1">Produit ou service: {{ $verifiedData['campaign']->product_or_service }}</p>
                            <p class="mb-1">Montant initial: {{ $formatMoney($verifiedData['amounts']['montant_initial']) }}</p>
                            <p class="mb-1">Réduction: {{ $formatMoney($verifiedData['amounts']['montant_reduction']) }}</p>
                            <p class="mb-0">Montant final à payer: <strong>{{ $formatMoney($verifiedData['amounts']['montant_final']) }}</strong></p>
                        </div>
                        <div class="col-md-4">
                            <form action="{{ route('reduction-campaign.apply') }}" method="post">
                                @csrf
                                <input type="hidden" name="card_code" value="{{ $verifiedData['card_code'] }}">
                                <input type="hidden" name="qr_code" value="{{ $verifiedData['qr_code'] }}">
                                <input type="hidden" name="applied_by_id" value="{{ auth()->id() }}">
                                <div class="form-group">
                                    <label>Notes</label>
                                    <textarea name="notes" class="form-control" rows="3"></textarea>
                                </div>
                                <button class="btn btn-success w-100">Appliquer la réduction</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <ul class="nav nav-tabs nav-tabs-bottom mb-3">
                    <li class="nav-item">
                        <a class="nav-link active" href="#campaigns-tab" data-bs-toggle="tab">Campagnes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#usages-tab" data-bs-toggle="tab">Historique</a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane show active" id="campaigns-tab">
                        @if($campaigns->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table datanew">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Image</th>
                                            <th>Nom</th>
                                            <th>Produit / service</th>
                                            <th>Prix normal</th>
                                            <th>Prix promo</th>
                                            <th>Réduction</th>
                                            <th>Quantité</th>
                                            <th>Période</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($campaigns as $key => $campaign)
                                            <tr>
                                                <td>{{ $key + 1 }}</td>
                                                <td>
                                                    @if($campaign->image_url)
                                                        <img width="50" height="50" src="{{ $campaign->image_url }}" alt="{{ $campaign->name }}">
                                                    @endif
                                                </td>
                                                <td>{{ $campaign->name }}</td>
                                                <td>{{ $campaign->product_or_service }}</td>
                                                <td>{{ $formatMoney($campaign->normal_price) }}</td>
                                                <td>{{ $formatMoney($campaign->promotional_price) }}</td>
                                                <td>
                                                    {{ $campaign->discount_type === 'percentage' ? number_format((float) $campaign->discount_value, 2, ',', ' ') . ' %' : $formatMoney($campaign->discount_value) }}
                                                </td>
                                                <td>{{ $campaign->quantity_used }} / {{ $campaign->quantity_available ?? 'Illimité' }}</td>
                                                <td>{{ $formatDate($campaign->date_debut) }} - {{ $formatDate($campaign->date_fin) }}</td>
                                                <td>
                                                    <span class="badge bg-outline-{{ $campaign->statut == 1 ? 'success' : 'danger' }}">
                                                        {{ $campaign->statut == 1 ? 'Actif' : 'Inactif' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex justify-content-between">
                                                        <a href="" class="mt-2" data-bs-toggle="modal" data-bs-target="#editCampaign-{{ $campaign->id }}">
                                                            <img src="../assets/img/icons/edit.svg" alt="Modifier">
                                                        </a>
                                                        <a class="me-3" data-bs-toggle="modal" data-bs-target="#showCampaign-{{ $campaign->id }}">
                                                            <img src="../assets/img/icons/eye.svg" alt="Voir">
                                                        </a>
                                                        <form id="deleteForm{{ $campaign->id }}" action="{{ route('reduction-campaign.destroy', $campaign->id) }}" method="POST" style="display:inline;">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="button" class="btn btn-link" onclick="confirmDelete({{ $campaign->id }})">
                                                                <img src="../assets/img/icons/delete.svg" alt="Supprimer">
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p>Aucune campagne enregistrée pour le moment.</p>
                        @endif
                    </div>

                    <div class="tab-pane" id="usages-tab">
                        <form action="{{ route('reduction-campaign.index') }}" method="get" class="row mb-3">
                            <div class="col-md-2">
                                <input type="date" class="form-control" name="date_debut" value="{{ request('date_debut') }}">
                            </div>
                            <div class="col-md-2">
                                <input type="date" class="form-control" name="date_fin" value="{{ request('date_fin') }}">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control" name="usager" value="{{ request('usager') }}" placeholder="Usager">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control" name="campaign" value="{{ request('campaign') }}" placeholder="Campagne">
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control" name="montant_min" value="{{ request('montant_min') }}" placeholder="Min">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-submit w-100">Filtrer</button>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Usager</th>
                                        <th>Carte</th>
                                        <th>Campagne</th>
                                        <th>Produit / service</th>
                                        <th>Initial</th>
                                        <th>Réduction</th>
                                        <th>Final</th>
                                        <th>Appliqué par</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($usages as $usage)
                                        <tr>
                                            <td>{{ $usage->used_at ? $usage->used_at->format('d/m/Y H:i') : '' }}</td>
                                            <td>
                                                {{ trim(($usage->usager->prenoms ?? '') . ' ' . ($usage->usager->nom ?? '')) ?: ($usage->usager->name ?? 'Usager #' . $usage->user_id) }}
                                            </td>
                                            <td>{{ $usage->userReductionCard->card_code ?? $usage->userReductionCard->qr_code ?? '' }}</td>
                                            <td>{{ $usage->campaign_name }}</td>
                                            <td>{{ $usage->product_or_service }}</td>
                                            <td>{{ $formatMoney($usage->montant_initial) }}</td>
                                            <td>{{ $formatMoney($usage->montant_reduction) }}</td>
                                            <td>{{ $formatMoney($usage->montant_final) }}</td>
                                            <td>{{ trim(($usage->appliedBy->prenoms ?? '') . ' ' . ($usage->appliedBy->nom ?? '')) ?: '' }}</td>
                                            <td>{{ $usage->notes }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10">Aucune réduction appliquée pour le moment.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{ $usages->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addCampaign" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une campagne</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @include('reduction_campaign.partials.form', [
                        'action' => route('reduction-campaign.store'),
                        'campaign' => null,
                        'lockedPrices' => false,
                        'prestationOptions' => $prestationOptions,
                    ])
                </div>
            </div>
        </div>
    </div>

    @foreach($campaigns as $campaign)
        <div class="modal fade" id="editCampaign-{{ $campaign->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier la campagne</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        @include('reduction_campaign.partials.form', [
                            'action' => route('reduction-campaign.update', $campaign->id),
                            'campaign' => $campaign,
                            'lockedPrices' => $campaign->usages_count > 0,
                            'prestationOptions' => $prestationOptions,
                        ])
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="showCampaign-{{ $campaign->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Détails de la campagne</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="productdetails">
                            <ul class="product-bar">
                                <li>
                                    <h4>Image</h4>
                                    <h6>
                                        @if($campaign->image_url)
                                            <img width="150" height="150" src="{{ $campaign->image_url }}" alt="{{ $campaign->name }}">
                                        @else
                                            Aucune image
                                        @endif
                                    </h6>
                                </li>
                                <li><h4>Nom</h4><h6>{{ $campaign->name }}</h6></li>
                                <li><h4>Produit / service</h4><h6>{{ $campaign->product_or_service }}</h6></li>
                                <li><h4>Prix normal</h4><h6>{{ $formatMoney($campaign->normal_price) }}</h6></li>
                                <li><h4>Prix promotionnel</h4><h6>{{ $formatMoney($campaign->promotional_price) }}</h6></li>
                                <li><h4>Réduction</h4><h6>{{ $campaign->discount_type === 'percentage' ? number_format((float) $campaign->discount_value, 2, ',', ' ') . ' %' : $formatMoney($campaign->discount_value) }}</h6></li>
                                <li><h4>Quantité</h4><h6>{{ $campaign->quantity_used }} / {{ $campaign->quantity_available ?? 'Illimité' }}</h6></li>
                                <li><h4>Période</h4><h6>{{ $formatDate($campaign->date_debut) }} - {{ $formatDate($campaign->date_fin) }}</h6></li>
                                <li><h4>Conditions</h4><h6>{{ $campaign->conditions }}</h6></li>
                                <li><h4>Description</h4><h6>{!! $campaign->description !!}</h6></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@include('layouts.footer')
