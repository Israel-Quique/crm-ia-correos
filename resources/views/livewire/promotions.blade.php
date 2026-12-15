<div class="content promotions-page">
    <div class="welcome">
        <div>
            <h1>Promociones</h1>
            <p>Administra beneficios y vincúlalos a una o varias campañas.</p>
        </div>
        @if(!$showForm)
            <button type="button" class="primary-btn" wire:click="$set('showForm', true)">＋ Crear promoción</button>
        @endif
    </div>

    @if (session()->has('promotionSaved'))
        <div class="card" role="status">{{ session('promotionSaved') }}</div>
    @endif

    @if($showForm)
        <section class="card promotion-form-card">
            <h2>{{ $editingPromotionId ? 'Editar promoción' : 'Nueva promoción' }}</h2>
            <form wire:submit="save" class="promotion-form">
                <label>
                    Nombre
                    <input class="input" type="text" wire:model="name" maxlength="120" required>
                    @error('name') <small class="promotion-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    Beneficio
                    <input class="input" type="text" wire:model="benefit" maxlength="300" placeholder="Ej.: 20% de descuento" required>
                    @error('benefit') <small class="promotion-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    Código promocional (opcional)
                    <input class="input" type="text" wire:model="promoCode" maxlength="80">
                    @error('promoCode') <small class="promotion-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    Vigente desde (opcional)
                    <input class="input" type="date" wire:model="startsAt">
                    @error('startsAt') <small class="promotion-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    Vigente hasta (opcional)
                    <input class="input" type="date" wire:model="endsAt">
                    @error('endsAt') <small class="promotion-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    Condiciones (opcional)
                    <input class="input" type="text" wire:model="terms" maxlength="300">
                    @error('terms') <small class="promotion-error">{{ $message }}</small> @enderror
                </label>
                <label class="promotion-active-toggle">
                    <input type="checkbox" wire:model="isActive">
                    Disponible para nuevas campañas
                </label>
                <div class="promotion-form-actions">
                    <button class="primary-btn" type="submit">Guardar promoción</button>
                    <button class="secondary-btn" type="button" wire:click="cancelEdit">Cancelar</button>
                </div>
            </form>
        </section>
    @endif

    <section class="registry-table-card">
        <div class="registry-table-wrap">
            <table class="registry-table">
                <thead>
                    <tr>
                        <th>Promoción</th>
                        <th>Código</th>
                        <th>Vigencia</th>
                        <th>Campañas</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($promotions as $promotion)
                        <tr wire:key="promotion-{{ $promotion->id }}">
                            <td>
                                <strong>{{ $promotion->name }}</strong>
                                <small class="promotion-benefit">{{ $promotion->benefit }}</small>
                                @if($promotion->terms)<small class="promotion-benefit">Condiciones: {{ $promotion->terms }}</small>@endif
                            </td>
                            <td>{{ $promotion->promo_code ?: '—' }}</td>
                            <td>
                                {{ $promotion->starts_at?->format('d/m/Y') ?? 'Sin inicio' }}
                                –
                                {{ $promotion->ends_at?->format('d/m/Y') ?? 'Sin vencimiento' }}
                            </td>
                            <td>{{ $promotion->campaigns_count }}</td>
                            <td>{{ $promotion->is_active ? 'Activa' : 'Inactiva' }}</td>
                            <td>
                                <div class="promotion-actions">
                                    <button type="button" class="secondary-btn" wire:click="edit({{ $promotion->id }})">Editar</button>
                                    <button type="button" class="secondary-btn" wire:click="toggleActive({{ $promotion->id }})">
                                        {{ $promotion->is_active ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Todavía no hay promociones registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $promotions->links() }}
    </section>
</div>

<style>
    .promotions-page{color:#17365d}
    .promotion-form-card{margin-bottom:18px}
    .promotion-form-card h2{margin:0 0 16px;font-size:17px}
    .promotion-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .promotion-form label{display:grid;gap:6px}
    .promotion-form .input{width:100%}
    .promotion-active-toggle{display:flex!important;align-items:center;gap:8px}
    .promotion-form-actions,.promotion-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .promotion-form-actions{grid-column:1/-1}
    .promotion-benefit{display:block;margin-top:4px}
    .promotion-error{color:#dc2626}
    @media(max-width:700px){.promotion-form{grid-template-columns:1fr}.promotion-form-actions{grid-column:1}}
</style>
