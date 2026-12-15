<div class="content operations-page">
    <div class="welcome">
        <div>
            <h1>Reclamos registrados</h1>
            <p>Consulta, filtra y actualiza el estado de los reclamos postales.</p>
        </div>
    </div>

    @if(session('claimNotice'))
        <div class="card" role="status">{{ session('claimNotice') }}</div>
    @endif

    <section class="card">
        <div class="claims-filters" aria-label="Filtros de reclamos">
            <label>
                Buscar
                <input class="input" wire:model.live="search" placeholder="N.º, cliente o guía">
            </label>
            <label>
                Estado
                <select class="input" wire:model.live="statusFilter">
                    <option value="">Todos</option>
                    <option value="open">Abierto</option>
                    <option value="in_progress">En gestión</option>
                    <option value="resolved">Resuelto</option>
                    <option value="closed">Cerrado</option>
                </select>
            </label>
            <label>
                Tipo
                <select class="input" wire:model.live="categoryFilter">
                    <option value="">Todos</option>
                    <option value="delay">Demora</option>
                    <option value="damage">Paquete dañado</option>
                    <option value="loss">Pérdida</option>
                    <option value="missing">Faltante</option>
                    <option value="wrong_delivery">Entrega incorrecta</option>
                    <option value="other">Otro</option>
                </select>
            </label>
        </div>

        <div class="table-wrap">
            <table class="operations-table claims-table">
                <thead>
                    <tr>
                        <th>Reclamo</th>
                        <th>Cliente / guía</th>
                        <th>Tipo</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($claims as $claim)
                        <tr>
                            <td>
                                <strong>{{ $claim->claim_number }}</strong><br>
                                <small>{{ Str::limit($claim->description, 65) }}</small>
                            </td>
                            <td>
                                {{ $claim->customer_name }}<br>
                                <small>{{ $claim->tracking_number ?: 'Sin guía' }}</small>
                                <small>{{ ['nacional' => 'Nacional', 'internacional' => 'Internacional'][$claim->scope] ?? 'Tipo sin especificar' }}</small>
                            </td>
                            <td>{{ ['delay'=>'Demora','damage'=>'Paquete dañado','loss'=>'Pérdida','missing'=>'Faltante','wrong_delivery'=>'Entrega incorrecta','other'=>'Otro'][$claim->category] ?? $claim->category }}</td>
                            <td><span class="claim-pill priority-{{ $claim->priority }}">{{ ['low'=>'Baja','normal'=>'Normal','high'=>'Alta','urgent'=>'Urgente'][$claim->priority] ?? $claim->priority }}</span></td>
                            <td><span class="claim-pill status-{{ $claim->status }}">{{ ['open'=>'Abierto','in_progress'=>'En gestión','resolved'=>'Resuelto','closed'=>'Cerrado'][$claim->status] ?? $claim->status }}</span></td>
                            <td class="claim-date">{{ $claim->created_at->format('d/m/Y') }}</td>
                            <td><button class="secondary-btn claim-edit" aria-label="Editar reclamo {{ $claim->claim_number }}" wire:click="edit({{ $claim->id }})">Editar</button></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-row">No hay reclamos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $claims->links() }}
    </section>

    @if($modalOpen)
        <div class="tracking-overlay">
            <section class="card tracking-sync-modal">
                <div class="modal-head">
                    <h2>Editar reclamo</h2>
                    <button class="modal-close" wire:click="$set('modalOpen', false)" aria-label="Cerrar">×</button>
                </div>
                <form wire:submit="save" class="tracking-sync-form">
                    @include('livewire.partials.postal-claim-form-fields')
                    <div class="tracking-sync-actions">
                        <button type="button" class="secondary-btn" wire:click="$set('modalOpen', false)">Cancelar</button>
                        <button class="primary-btn" wire:loading.attr="disabled">Guardar cambios</button>
                    </div>
                </form>
            </section>
        </div>
    @endif
</div>
