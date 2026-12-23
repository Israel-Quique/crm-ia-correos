<button type="button" class="primary-btn campaign-create-trigger" onclick="document.getElementById('campaignCreateModal').showModal()">＋ Crear campaña</button>
<dialog id="campaignCreateModal" class="campaign-history-modal campaign-create-modal">
    <form wire:submit="prepareCampaign">
        <div class="modal-head">
            <div>
                <h2>Crear campaña {{ $scope }}</h2>
                <p>Se utilizarán los paquetes que coincidan con los filtros.</p>
            </div>
            <button type="button" class="modal-close" onclick="this.closest('dialog').close()">×</button>
        </div>
        <div class="campaign-modal-body">
            <label>
                Nombre de la campaña
                <input wire:model="campaignName" class="input" placeholder="Campaña postal">
            </label>
            <label>
                Duración total de la campaña (segundos)
                <input wire:model="intervalSeconds" type="number" min="30" class="input">
                <small>Mínimo 30 segundos; se calcula el ritmo por mensaje.</small>
            </label>
            <label>
                Tipo de campaña
                <select wire:model.live="campaignType" class="input">
                    <option value="operativa">Operativa (mensaje personalizado)</option>
                    <option value="promocional">Promocional (plantilla de Meta)</option>
                </select>
            </label>
            @if($campaignType === 'promocional')
                <label>
                    Plantilla aprobada de Meta
                    <select wire:model="selectedMetaTemplate" class="input" required>
                        <option value="">Selecciona una plantilla</option>
                        @foreach($metaTemplates as $templateName => $templateLabel)
                            <option value="{{ $templateName }}">{{ $templateLabel }}</option>
                        @endforeach
                    </select>
                    @if(count($metaTemplates) === 0)
                        <small>No se encontraron plantillas aprobadas. Verifica la conexión con Meta.</small>
                    @endif
                </label>
                <label>
                    Promoción (opcional)
                    <select wire:model="selectedPromotionId" class="input">
                        <option value="">Sin promoción asociada</option>
                        @foreach($this->availablePromotions as $promotion)
                            <option value="{{ $promotion->id }}">
                                {{ $promotion->name }} · {{ $promotion->benefit }}{{ $promotion->promo_code ? ' · Código: '.$promotion->promo_code : '' }}
                            </option>
                        @endforeach
                    </select>
                    <small>Si eliges una promoción, la plantilla aprobada debe tener el parámetro 6. Los parámetros 1–5 conservan sus datos actuales.</small>
                    @error('selectedPromotionId') <small role="alert">{{ $message }}</small> @enderror
                    @if($this->availablePromotions->isEmpty())
                        <small>No hay promociones activas y vigentes. Puedes crearlas desde el menú Promociones.</small>
                    @endif
                </label>
            @endif
            <label class="campaign-test-toggle">
                <input type="checkbox" wire:model.live="testMode">
                Modo prueba
            </label>
            @if($testMode)
                <small class="campaign-mode-help campaign-mode-test">Modo prueba activo: solo se incluirán paquetes con un teléfono registrado en Números de prueba. Cada mensaje irá al teléfono de ese paquete; los demás se excluirán.</small>
            @else
                <small class="campaign-mode-help campaign-mode-live">Modo real activo: se incluirán todos los paquetes que coincidan con los filtros y los mensajes irán a sus teléfonos, aunque no estén registrados en Números de prueba.</small>
            @endif
            <label>
                Mensaje que se registrará
                <textarea wire:model="template" class="input" rows="4"></textarea>
            </label>
            @if($channel === 'email')
            <div class="campaign-import-box">
                <strong>Importar Excel</strong>
                <small>Selecciona un archivo .xlsx, .xls o .csv. El formato de columnas se configurará cuando lo envíes.</small>
                <input id="campaignFileInput" wire:model="campaignFile" type="file" accept=".xlsx,.xls,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" class="input">
                <div wire:loading wire:target="campaignFile">Validando archivo...</div>
                @if($campaignFileMessage)<small class="campaign-import-success">{{ $campaignFileMessage }}</small>@endif
                @error('campaignFile')<small class="campaign-import-error">{{ $message }}</small>@enderror
                <button type="button" class="secondary-btn" wire:click="previewCampaignImport">Previsualizar importación</button>
            </div>
            @endif
            <button class="primary-btn" type="submit">Crear campaña</button>
        </div>
    </form>
</dialog>
@if($showImportPreview)
<dialog open class="campaign-history-modal campaign-import-preview">
    <div class="modal-head"><div><h2>Confirmar importación</h2><p>Se revisaron {{ $importRows }} registros. Se encontraron {{ $importEmails }} correos válidos.</p></div><button type="button" class="modal-close" wire:click="$set('showImportPreview', false)">×</button></div>
    @if($importEmails === 0)<div class="card" role="alert">No hay correos electrónicos en el archivo. Se identificaron los nombres de Consignee, pero no se puede enviar correo hasta incluir una columna Email o Correo.</div>@endif
    <label>Texto personalizado del mensaje
        <textarea wire:model="template" class="input" rows="6" placeholder="Escribe el mensaje que recibirán los destinatarios"></textarea>
    </label>
    <p>Se mandarán estos mensajes:</p>
    <pre class="campaign-message-preview">{{ $template }}</pre>
    <div class="campaign-import-preview-table"><table><thead><tr><th>Nombre</th><th>Primer apellido</th><th>Correo</th></tr></thead><tbody>@foreach($importPreview as $row)<tr><td>{{ $row['first_name'] }}</td><td>{{ $row['first_surname'] }}</td><td>{{ $row['email'] ?: 'Sin correo' }}</td></tr>@endforeach</tbody></table></div>
    <div class="campaign-modal-actions"><button type="button" class="secondary-btn" wire:click="$set('showImportPreview', false)">Cerrar</button></div>
</dialog>
@endif
