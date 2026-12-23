<?php

use App\Models\AiPromptSection;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        $prompt = AiPromptSection::where('slug', 'seguimiento_nacional_ia')->value('content');
        if (! $prompt) {
            return;
        }

        $catalog = <<<'PROMPT'
### Clasificación nacional SIOP

Clasifica cada código exactamente en una categoría:

- **Recibido Origen:** 2242, 295, 297, 318, 2238.
- **En Camino:** 168, 2239, 2240, 2241, 240, 296, 4400, 4401.
- **Recibido Destino:** 183, 2103, 310, 4410, 4468, 4469, 4471, 4476, 4403, 173, 172.
- **Ventanilla:** 312, 4478.
- **Cartero:** 315, 4409, 4477, 4479, 4475, 4407.
- **Entregado:** 316.
- **Cancelado:** 3345, 4402, 4404, 4405, 4470, 4472, 4473, 4481.
- **Sin clasificación confiable:** 4408.

El código 297 siempre se clasifica como Recibido Origen.
PROMPT;
        $prompt = preg_replace(
            '/### Catálogo oficial de eventos nacionales.*?(?=\r?\n### Redacción obligatoria para el cliente)/s',
            $catalog,
            $prompt,
            1,
        ) ?? $prompt;
        $prompt = str_replace(
            "- Para **Recibido Destino** —especialmente código 312— responde que el paquete ya llegó al departamento/oficina de destino y está en ventanilla listo para la entrega o recojo, si el sistema lo indica.",
            "- Para **Ventanilla**, informa que el paquete llegó a una oficina de entrega o ventanilla; afirma que está disponible para recojo solo si el evento lo indica.\n- Para **Recibido Destino**, informa que el paquete llegó a la oficina o destino, sin asumir que ya está disponible para recojo.",
            $prompt,
        );
        $prompt = str_replace(
            "- Si el evento dice 'Paquete recibido en oficina de entrega', 'Listo para entregar' o corresponde al código 312, clasifícalo como recibido en destino/oficina de entrega. Responde: 'Tu paquete ya llegó a la oficina de entrega o destino y está listo para entregar o recoger, según indique el sistema.' No lo describas como si apenas hubiera sido recibido por el remitente. No pidas ciudad de origen ni ofrezcas servicios adicionales si el usuario solo preguntó dónde está.",
            "- Si el evento corresponde al código 312 o indica ventanilla/recojo, clasifícalo como Ventanilla. Afirma que está listo para recoger solo si el evento lo confirma.",
            $prompt,
        );

        AiPromptSection::where('slug', 'seguimiento_nacional_ia')->update(['content' => $prompt]);
    }

    public function down(): void {}
};
