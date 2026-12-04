<?php

namespace App\Livewire;

use App\Models\PostalCampaignTemplate;
use App\Models\MetaTemplatePreview;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Http\UploadedFile;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MetaMessageTemplates extends Component
{
    use WithFileUploads;
    public array $metaTemplates = [];
    public ?string $metaError = null;
    public bool $metaLoaded = false;
    public bool $showCreateForm = false;
    public string $name = '';
    public string $language = 'es';
    public string $category = 'UTILITY';
    public string $body = '';
    public ?string $success = null;
    public ?string $submissionError = null;
    public int $createStep = 1;
    public string $templateType = 'PREDEFINED';
    public string $header = '';
    public string $footer = '';
    public string $mediaType = 'NONE';
    public $mediaFile = null;
    public string $search = '';
    public string $statusFilter = '';
    public string $categoryFilter = '';
    public string $localFilter = '';
    public ?string $selectedName = null;
    public $previewImageUpload = null;

    public function syncMetaTemplates(WhatsAppCloudApiService $whatsapp): void
    {
        $this->metaError = null;
        try {
            $this->metaTemplates = collect($whatsapp->listMessageTemplates())->map(fn (array $template): array => [
                'id' => (string) ($template['id'] ?? ''), 'name' => (string) ($template['name'] ?? ''),
                'language' => (string) ($template['language'] ?? ''), 'status' => (string) ($template['status'] ?? 'UNKNOWN'),
                'category' => (string) ($template['category'] ?? ''),
                'components' => $template['components'] ?? [],
            ])->filter(fn (array $template): bool => $template['name'] !== '')->sortBy('name')->values()->all();
            $this->metaLoaded = true;
        } catch (\Throwable $exception) {
            report($exception); $this->metaTemplates = []; $this->metaLoaded = false;
            $this->metaError = 'No se pudieron consultar las plantillas de Meta: '.$exception->getMessage();
        }
    }

    public function localTemplateExists(string $name): bool
    {
        return PostalCampaignTemplate::query()->where('name', $name)->exists();
    }

    public function selectTemplate(string $name): void
    {
        if ($this->selectedName !== $name) {
            $this->reset('previewImageUpload');
            $this->resetValidation('previewImageUpload');
        }

        $this->selectedName = $name;
    }

    public function templatePreview(string $templateId): ?MetaTemplatePreview
    {
        return MetaTemplatePreview::query()
            ->where('template_id', $templateId)
            ->first();
    }

    public function saveTemplatePreviewImage(string $templateId): void
    {
        $template = $this->selectedTemplate();
        $header = $template ? $this->templateComponent($template, 'HEADER') : null;

        if (! $template || $template['id'] !== $templateId || ($header['format'] ?? '') !== 'IMAGE') {
            $this->addError('previewImageUpload', 'Selecciona una plantilla con encabezado de imagen.');
            return;
        }

        $this->validate([
            'previewImageUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->storeTemplatePreviewImage($templateId, $template['name'], $this->previewImageUpload);
        $this->reset('previewImageUpload');
        $this->success = 'Imagen de encabezado guardada para esta plantilla.';
    }

    private function storeTemplatePreviewImage(string $templateId, string $templateName, UploadedFile $image): void
    {
        $mimeType = $image->getMimeType();
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new RuntimeException('El formato de imagen no está permitido.'),
        };
        $previousPreview = $this->templatePreview($templateId);
        $path = $image->storeAs(
            'meta-template-previews',
            hash('sha256', $templateId).'-'.bin2hex(random_bytes(8)).'.'.$extension,
            'local',
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('No se pudo guardar la imagen de vista previa.');
        }

        try {
            MetaTemplatePreview::query()->updateOrCreate(
                ['template_id' => $templateId],
                [
                    'template_name' => $templateName,
                    'image_path' => $path,
                    'mime_type' => $mimeType,
                ],
            );
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($previousPreview && $previousPreview->image_path !== $path) {
            Storage::disk('local')->delete($previousPreview->image_path);
        }
    }

    public function filteredTemplates(): array
    {
        return collect($this->metaTemplates)->filter(function (array $template): bool {
            $search = strtolower(trim($this->search));
            $matchesSearch = $search === '' || str_contains(strtolower($template['name'].' '.$template['id']), $search);
            $matchesStatus = $this->statusFilter === '' || $template['status'] === $this->statusFilter;
            $matchesCategory = $this->categoryFilter === '' || $template['category'] === $this->categoryFilter;
            $isLocal = $this->localTemplateExists($template['name']);
            $matchesLocal = $this->localFilter === '' || ($this->localFilter === 'yes' ? $isLocal : ! $isLocal);
            return $matchesSearch && $matchesStatus && $matchesCategory && $matchesLocal;
        })->values()->all();
    }

    public function selectedTemplate(): ?array
    {
        return collect($this->metaTemplates)->firstWhere('name', $this->selectedName) ?: ($this->filteredTemplates()[0] ?? null);
    }

    public function translateStatus(string $status): string
    {
        return ['APPROVED' => 'Aprobada', 'PENDING' => 'Pendiente', 'REJECTED' => 'Rechazada', 'PAUSED' => 'Pausada', 'DISABLED' => 'Deshabilitada'][$status] ?? ucfirst(strtolower($status));
    }

    public function translateCategory(string $category): string
    {
        return ['UTILITY' => 'Utilidad', 'MARKETING' => 'Marketing', 'AUTHENTICATION' => 'Autenticación'][$category] ?? ucfirst(strtolower($category));
    }

    public function translateLanguage(string $language): string
    {
        return ['en_US' => 'Inglés (Estados Unidos)', 'en' => 'Inglés', 'es' => 'Español', 'es_MX' => 'Español (México)', 'es_ES' => 'Español (España)', 'pt_BR' => 'Portugués (Brasil)'][$language] ?? $language;
    }

    public function templateBody(?array $template): string
    {
        foreach (($template['components'] ?? []) as $component) {
            if (($component['type'] ?? '') === 'BODY' && ! empty($component['text'])) return (string) $component['text'];
        }
        return 'Esta plantilla no contiene un mensaje de texto disponible.';
    }

    public function templateComponent(?array $template, string $type): ?array
    {
        foreach (($template['components'] ?? []) as $component) {
            if (($component['type'] ?? '') === $type) return $component;
        }
        return null;
    }

    public function templateButtons(?array $template): array
    {
        return $this->templateComponent($template, 'BUTTONS')['buttons'] ?? [];
    }

    public function selectTemplateCategory(string $category): void
    {
        if (! in_array($category, ['UTILITY', 'MARKETING', 'AUTHENTICATION'], true)) {
            $this->addError('category', 'Selecciona una categoría válida.');
            return;
        }

        $this->category = $category;
        $this->templateType = 'PREDEFINED';
        $this->resetValidation('category');
        $this->resetValidation('templateType');
    }

    public function selectTemplateType(string $type): void
    {
        $availableTypes = $this->category === 'MARKETING'
            ? ['PREDEFINED', 'CATALOG', 'CALL_PERMISSION', 'CAROUSEL']
            : ['PREDEFINED'];

        if (! in_array($type, $availableTypes, true)) {
            $this->addError('templateType', 'Esta opción de ejemplo no está disponible para la categoría seleccionada.');
            return;
        }

        $this->templateType = $type;
        $this->resetValidation('templateType');
    }

    public function createTemplate(WhatsAppCloudApiService $whatsapp): void
    {
        if ($this->templateType !== 'PREDEFINED') {
            $this->addError('templateType', 'Esta vista es solo demostrativa. Selecciona Predeterminado para continuar.');
            $this->createStep = 1;
            return;
        }

        $this->submissionError = null;
        $this->name = strtolower(trim($this->name));
        $data = $this->validate([
            'name' => ['required', 'regex:/^[a-z0-9_]+$/', 'max:512'],
            'language' => ['required', 'string', 'max:20'],
            'category' => ['required', 'in:UTILITY,MARKETING,AUTHENTICATION'],
            'body' => ['required', 'string', 'max:1024'],
            'mediaType' => ['required', 'in:NONE,IMAGE'],
            'header' => ['nullable', 'string', 'max:60'],
            'footer' => ['nullable', 'string', 'max:60'],
            'mediaFile' => [$this->mediaType === 'IMAGE' ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);
        try {
            $headerHandle = $this->header;
            if ($this->mediaType === 'IMAGE') {
                if (! $this->mediaFile) throw new \RuntimeException('Selecciona una imagen antes de enviar la plantilla.');
                $headerHandle = $whatsapp->uploadTemplateMedia(
                    $this->mediaFile->getRealPath(),
                    $this->mediaFile->getMimeType(),
                    $this->mediaFile->getClientOriginalName(),
                );
            }
            $createdTemplate = $whatsapp->createMessageTemplate(
                $data['name'],
                $data['language'],
                $data['category'],
                $data['body'],
                $headerHandle,
                $this->footer,
                $this->mediaType,
            );
            $previewSaved = false;
            if ($this->mediaType === 'IMAGE' && $this->mediaFile) {
                $templateId = (string) data_get($createdTemplate, 'id', '');
                if ($templateId !== '') {
                    try {
                        $this->storeTemplatePreviewImage($templateId, $data['name'], $this->mediaFile);
                        $previewSaved = true;
                    } catch (\Throwable $exception) {
                        report($exception);
                    }
                }
            }

            $this->success = 'Solicitud enviada a Meta. Quedará pendiente de revisión.';
            if ($this->mediaType === 'IMAGE' && ! $previewSaved) {
                $this->success .= ' Meta recibió la imagen, pero no se pudo guardar la vista previa local.';
            }
            $this->showCreateForm = false;
            $this->reset('name', 'body', 'mediaFile');
            $this->syncMetaTemplates($whatsapp);
        } catch (\Throwable $exception) {
            report($exception);
            $this->submissionError = 'No se pudo enviar la solicitud a Meta: '.$exception->getMessage();
            $this->createStep = 3;
            $this->addError('name', $this->submissionError);
        }
    }

    public function nextCreateStep(): void
    {
        if ($this->createStep === 1 && $this->templateType !== 'PREDEFINED') {
            $this->addError('templateType', 'Esta vista es solo demostrativa. Selecciona Predeterminado para continuar.');
            return;
        }

        if ($this->createStep === 2) $this->name = strtolower(trim($this->name));
        $this->validate($this->createStep === 1
            ? ['category' => ['required', 'in:UTILITY,MARKETING,AUTHENTICATION']]
            : ['name' => ['required', 'regex:/^[a-z0-9_]+$/', 'max:512'], 'language' => ['required', 'string', 'max:20'], 'body' => ['required', 'string', 'max:1024']]);
        $this->createStep = min(3, $this->createStep + 1);
    }

    public function previousCreateStep(): void
    {
        $this->createStep = max(1, $this->createStep - 1);
    }

    public function openCreateWizard(): void
    {
        $this->resetValidation();
        $this->createStep = 1;
        $this->templateType = 'PREDEFINED';
        $this->showCreateForm = true;
    }

    public function render() { return view('livewire.meta-message-templates-fresh'); }
}
