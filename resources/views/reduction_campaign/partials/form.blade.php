<form action="{{ $action }}" method="post" enctype="multipart/form-data">
    @csrf
    @php
        $campaign = $campaign ?? null;
        $lockedPrices = $lockedPrices ?? false;
        $prestationOptions = $prestationOptions ?? collect();
        $selectedProducts = old('product_or_service', $campaign ? array_map('trim', explode(',', $campaign->product_or_service)) : []);
        $selectedProducts = is_array($selectedProducts) ? $selectedProducts : [$selectedProducts];
    @endphp

    @if($lockedPrices)
        <div class="alert alert-warning">Cette campagne a déjà été utilisée. Les prix et la réduction ne sont plus modifiables.</div>
        <input type="hidden" name="discount_type" value="{{ $campaign->discount_type }}">
        <input type="hidden" name="normal_price" value="{{ $campaign->normal_price }}">
        <input type="hidden" name="promotional_price" value="{{ $campaign->promotional_price }}">
    @endif

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Nom de la campagne</label>
                <input type="text" class="form-control" name="name" value="{{ old('name', $campaign->name ?? '') }}" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group input-select">
                <label>Produit ou service</label>
                @if($prestationOptions->isNotEmpty())
                    <select name="product_or_service[]" multiple class="selectpicker" data-live-search="true" required>
                        @foreach($prestationOptions as $prestation)
                            <option value="{{ $prestation->libelle }}" {{ in_array($prestation->libelle, $selectedProducts) ? 'selected' : '' }}>
                                {{ $prestation->libelle }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <div class="alert alert-warning mb-0">Veuillez d'abord renseigner les types de prestation de l'établissement.</div>
                @endif
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Type de réduction</label>
                <select class="form-control" name="discount_type" {{ $lockedPrices ? 'disabled' : '' }} required>
                    <option value="percentage" {{ old('discount_type', $campaign->discount_type ?? '') === 'percentage' ? 'selected' : '' }}>Pourcentage</option>
                    <option value="fixed" {{ old('discount_type', $campaign->discount_type ?? '') === 'fixed' ? 'selected' : '' }}>Montant fixe</option>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Prix normal</label>
                <div class="input-group">
                    <span class="input-group-text">F CFA</span>
                    <input type="number" step="0.01" min="0" class="form-control" name="normal_price" value="{{ old('normal_price', $campaign->normal_price ?? '') }}" {{ $lockedPrices ? 'readonly' : '' }} required>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Prix promotionnel</label>
                <div class="input-group">
                    <span class="input-group-text">F CFA</span>
                    <input type="number" step="0.01" min="0" class="form-control" name="promotional_price" value="{{ old('promotional_price', $campaign->promotional_price ?? '') }}" {{ $lockedPrices ? 'readonly' : '' }} required>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date de début</label>
                <input type="date" class="form-control" name="date_debut" value="{{ old('date_debut', optional($campaign?->date_debut)->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date de fin</label>
                <input type="date" class="form-control" name="date_fin" value="{{ old('date_fin', optional($campaign?->date_fin)->format('Y-m-d')) }}" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Quantité disponible</label>
                <input type="number" min="1" class="form-control" name="quantity_available" value="{{ old('quantity_available', $campaign->quantity_available ?? '') }}" placeholder="Illimité si vide">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Statut</label>
                <select class="form-control" name="statut" required>
                    <option value="1" {{ (string) old('statut', $campaign->statut ?? 1) === '1' ? 'selected' : '' }}>Actif</option>
                    <option value="0" {{ (string) old('statut', $campaign->statut ?? 1) === '0' ? 'selected' : '' }}>Inactif</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Image</label>
                <input type="file" class="form-control" name="image">
            </div>
            @if($campaign?->image_url)
                <img src="{{ $campaign->image_url }}" class="img-fluid mb-3" alt="{{ $campaign->name }}">
            @endif
        </div>
        <div class="col-md-12">
            <div class="form-group">
                <label>Conditions</label>
                <textarea name="conditions" class="form-control" rows="2">{{ old('conditions', $campaign->conditions ?? '') }}</textarea>
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $campaign->description ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="modal-footer text-center">
        <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Fermé</button>
        <button class="btn btn-submit">Envoyé</button>
    </div>
</form>
