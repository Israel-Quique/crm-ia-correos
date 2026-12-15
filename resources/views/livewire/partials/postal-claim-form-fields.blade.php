<label>
    Cliente *
    <input class="input" wire:model="customer_name">
    @error('customer_name')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Teléfono
    <input class="input" wire:model="customer_phone">
    @error('customer_phone')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Correo
    <input class="input" wire:model="customer_email">
    @error('customer_email')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Tipo de envío
    <select class="input" wire:model="scope">
        <option value="">Sin especificar</option>
        <option value="nacional">Nacional</option>
        <option value="internacional">Internacional</option>
    </select>
    @error('scope')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    N.º de guía
    <input class="input" wire:model="tracking_number">
    @error('tracking_number')<small class="form-error">{{ $message }}</small>@enderror
    @if($scope === 'nacional')<small>La guía es obligatoria para envíos nacionales.</small>@elseif($scope === 'internacional')<small>Si el envío no tiene guía, deja el campo vacío.</small>@endif
</label>
<label>
    Motivo / detonante *
    <select class="input" wire:model="category">
        <option value="delay">Demora</option>
        <option value="damage">Paquete dañado</option>
        <option value="loss">Pérdida</option>
        <option value="missing">Faltante</option>
        <option value="wrong_delivery">Entrega incorrecta</option>
        <option value="other">Otro</option>
    </select>
    @error('category')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Prioridad
    <select class="input" wire:model="priority">
        <option value="low">Baja</option>
        <option value="normal">Normal</option>
        <option value="high">Alta</option>
        <option value="urgent">Urgente</option>
    </select>
    @error('priority')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Estado
    <select class="input" wire:model="status">
        <option value="open">Abierto</option>
        <option value="in_progress">En gestión</option>
        <option value="resolved">Resuelto</option>
        <option value="closed">Cerrado</option>
    </select>
    @error('status')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Descripción *
    <textarea class="input" wire:model="description" rows="4"></textarea>
    @error('description')<small class="form-error">{{ $message }}</small>@enderror
</label>
<label>
    Resolución
    <textarea class="input" wire:model="resolution" rows="3"></textarea>
    @error('resolution')<small class="form-error">{{ $message }}</small>@enderror
</label>
