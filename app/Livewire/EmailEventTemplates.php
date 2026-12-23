<?php

namespace App\Livewire;

use App\Models\EmailEventTemplate;
use App\Services\EmailEventEmailRenderer;
use App\Services\EmailHtmlSanitizer;
use App\Services\PostalEventPresenter;
use DOMDocument;
use DOMElement;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class EmailEventTemplates extends Component
{
    private const TAGS = [
        '{recipient}',
        '{tracking_number}',
        '{current_event}',
        '{campaign_name}',
        '{destination_branch}',
    ];

    public string $scope = 'nacional';
    public string $selectedCategory = '';
    public string $name = '';
    public string $subject = '';
    public string $body = '';
    public string $badgeLabel = '';
    public string $headline = '';
    public string $greeting = '';
    public string $messageText = '';
    public string $detailsHeading = '';
    public string $closingMessage = '';
    public bool $isNewTemplate = false;
    public bool $showEditorModal = false;
    public string $editorStep = 'form';
    public string $editorMode = 'form';
    public ?string $feedback = null;

    public function mount(string $scope = 'nacional'): void
    {
        $this->scope = in_array($scope, ['nacional', 'internacional'], true) ? $scope : 'nacional';
        $this->selectFirstTemplate();
    }

    public function categories(): array
    {
        return app(PostalEventPresenter::class)->categories($this->scope);
    }

    public function updatedScope(): void
    {
        $this->selectFirstTemplate();
    }

    public function selectTemplate(string $category): void
    {
        if (in_array($category, $this->categories(), true)) {
            $this->selectedCategory = $category;
        }
    }

    public function startNewTemplate(): void
    {
        $this->resetValidation();
        $this->isNewTemplate = true;
        $this->selectedCategory = $this->selectedCategory ?: ($this->categories()[0] ?? '');
        $this->name = '';
        $this->subject = '';
        $this->body = '';
        $this->resetContentFields();
        $this->feedback = null;
        $this->editorStep = 'form';
        $this->editorMode = 'form';
        $this->showEditorModal = true;
    }

    public function editTemplate(string $category): void
    {
        if (! in_array($category, $this->categories(), true)) {
            return;
        }

        $this->resetValidation();
        $this->selectedCategory = $category;
        $this->loadSelectedTemplate();
        $this->feedback = null;
        $this->editorStep = 'form';
        $this->editorMode = 'form';
        $this->showEditorModal = true;
    }

    public function setEditorMode(string $mode): void
    {
        if (! in_array($mode, ['form', 'html'], true)) {
            throw ValidationException::withMessages([
                'editorMode' => 'Selecciona un modo de edición válido.',
            ]);
        }

        if ($mode === $this->editorMode) {
            return;
        }

        if ($mode === 'html') {
            $this->body = $this->buildBody([
                'badgeLabel' => $this->badgeLabel,
                'headline' => $this->headline,
                'greeting' => $this->greeting,
                'messageText' => $this->messageText,
                'detailsHeading' => $this->detailsHeading,
                'closingMessage' => $this->closingMessage,
            ]);
        } else {
            $this->loadContentFields(app(EmailHtmlSanitizer::class)->sanitize($this->body));
        }

        $this->editorMode = $mode;
    }

    public function showPreview(): void
    {
        $this->validateTemplateData();
        $this->editorStep = 'preview';
    }

    public function backToForm(): void
    {
        $this->editorStep = 'form';
    }

    public function deleteTemplate(string $category): void
    {
        if (! in_array($category, $this->categories(), true)) {
            return;
        }

        EmailEventTemplate::query()
            ->where('scope', $this->scope)
            ->where('category', $category)
            ->delete();

        if ($this->selectedCategory === $category) {
            $this->selectFirstTemplate();
        }

        $this->feedback = 'Correo eliminado para el evento '.$category.'.';
    }

    public function appendTag(string $tag): void
    {
        if (! in_array($tag, self::TAGS, true)) {
            return;
        }

        if ($this->editorMode === 'html') {
            $this->body .= $tag;

            return;
        }

        $this->messageText .= $tag;
    }

    public function save(): void
    {
        if ($this->editorStep !== 'preview') {
            $this->showPreview();

            return;
        }

        $validated = $this->validateTemplateData();

        EmailEventTemplate::updateOrCreate(
            [
                'scope' => $validated['scope'],
                'category' => $validated['selectedCategory'],
            ],
            [
                'name' => trim($validated['name']),
                'subject' => trim($validated['subject']),
                'body' => $validated['body'],
                'user_id' => auth()->id(),
            ],
        );

        $this->body = $validated['body'];
        $this->isNewTemplate = false;
        $this->feedback = 'Correo guardado para el evento '.$this->selectedCategory.'.';
        $this->showEditorModal = false;
        $this->editorStep = 'form';
        $this->dispatch('email-template-modal-close');
    }

    private function validateTemplateData(): array
    {
        $rules = [
            'scope' => ['required', Rule::in(['nacional', 'internacional'])],
            'selectedCategory' => ['required', Rule::in($this->categories())],
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:255'],
        ];

        if ($this->editorMode === 'form') {
            $rules += [
                'badgeLabel' => ['required', 'string', 'max:80'],
                'headline' => ['required', 'string', 'max:160'],
                'greeting' => ['required', 'string', 'max:255'],
                'messageText' => ['required', 'string', 'max:5000'],
                'detailsHeading' => ['required', 'string', 'max:120'],
                'closingMessage' => ['nullable', 'string', 'max:2000'],
            ];
        } else {
            $rules['body'] = ['required', 'string', 'max:50000'];
        }

        $validated = $this->validate($rules);
        $sourceBody = $this->editorMode === 'form' ? $this->buildBody($validated) : $validated['body'];
        $body = app(EmailHtmlSanitizer::class)->sanitize($sourceBody);
        if (trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
            throw ValidationException::withMessages([
                $this->editorMode === 'form' ? 'messageText' : 'body' => 'Escribe contenido visible para el correo.',
            ]);
        }

        $this->body = $body;
        $validated['body'] = $body;

        return $validated;
    }

    private function selectFirstTemplate(): void
    {
        $firstTemplate = EmailEventTemplate::query()
            ->where('scope', $this->scope)
            ->orderBy('name')
            ->first();

        $this->selectedCategory = $firstTemplate?->category ?? ($this->categories()[0] ?? '');
    }

    private function loadSelectedTemplate(): void
    {
        $template = EmailEventTemplate::query()
            ->where('scope', $this->scope)
            ->where('category', $this->selectedCategory)
            ->first();

        $this->name = $template?->name ?? '';
        $this->subject = $template?->subject ?? '';
        $this->body = $template?->body ?? '';
        $this->loadContentFields($this->body);
        $this->isNewTemplate = false;
    }

    private function resetContentFields(): void
    {
        $this->badgeLabel = 'ACTUALIZACIÓN DE ENVÍO';
        $this->headline = '¡Tu paquete tiene una actualización!';
        $this->greeting = 'Estimado/a {recipient}:';
        $this->messageText = 'Te informamos que tu paquete con código {tracking_number} tiene una actualización: {current_event}.';
        $this->detailsHeading = 'Detalles del paquete';
        $this->closingMessage = 'Para consultar el estado actualizado de tu envío, visita los canales oficiales de Correos de Bolivia y utiliza el código {tracking_number}.';
    }

    private function buildBody(array $fields): string
    {
        $escape = static fn (string $value): string => e(trim($value));
        $message = nl2br($escape($fields['messageText']));
        $closingMessage = (string) ($fields['closingMessage'] ?? '');
        $closing = trim($closingMessage) === ''
            ? ''
            : '<p style="margin-top: 20px">'.$escape($closingMessage).'</p>';

        return '<div style="color: #1f2937; font-family: arial,sans-serif; font-size: 15px; line-height: 1.6">'
            .'<p style="display: inline-block; background-color: #ffcf00; color: #111827; padding: 6px 12px; border-radius: 16px; font-size: 12px; font-weight: 700; text-transform: uppercase">'.$escape($fields['badgeLabel']).'</p>'
            .'<h2 style="color: #06214c; font-size: 22px; font-weight: 700; text-transform: uppercase">'.$escape($fields['headline']).'</h2>'
            .'<p>'.$escape($fields['greeting']).'</p>'
            .'<div style="background-color: #f1f4f8; border-left: 6px solid #06214c; border-radius: 8px; padding: 16px; line-height: 1.6">'.$message.'</div>'
            .'<div style="background-color: #fafbfc; border-radius: 10px; padding: 16px; margin-top: 20px">'
            .'<h3 style="color: #06214c; font-size: 16px; font-weight: 700">'.$escape($fields['detailsHeading']).'</h3>'
            .'<p><strong>Código de rastreo:</strong> {tracking_number}</p>'
            .'<p><strong>Ubicación actual:</strong> {destination_branch}</p>'
            .'<p><strong>Estado:</strong> <strong style="color: #047857">{current_event}</strong></p>'
            .'</div>'.$closing.'</div>';
    }

    private function loadContentFields(string $body): void
    {
        $this->resetContentFields();
        $this->closingMessage = '';

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$body.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        $wrapper = $document->getElementsByTagName('div')->item(0);
        $root = null;
        foreach ($wrapper?->childNodes ?? [] as $child) {
            if ($child instanceof DOMElement) {
                $root = $child;
                break;
            }
        }

        if (! $root) {
            $this->messageText = trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return;
        }

        $children = [];
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $children[] = $child;
            }
        }

        $headingIndex = null;
        foreach ($children as $index => $child) {
            if (in_array(strtolower($child->tagName), ['h1', 'h2', 'h3'], true)) {
                $headingIndex = $index;
                $this->headline = $this->elementText($child);
                break;
            }
        }

        if ($headingIndex === null) {
            $this->messageText = trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return;
        }

        if ($headingIndex > 0 && strtolower($children[0]->tagName) === 'p') {
            $this->badgeLabel = $this->elementText($children[0]);
        }

        $greetingIndex = null;
        for ($index = $headingIndex + 1; $index < count($children); $index++) {
            if (strtolower($children[$index]->tagName) === 'p') {
                $greetingIndex = $index;
                $this->greeting = $this->elementText($children[$index]);
                break;
            }
        }

        $messageIndex = null;
        if ($greetingIndex !== null) {
            for ($index = $greetingIndex + 1; $index < count($children); $index++) {
                if (strtolower($children[$index]->tagName) === 'div') {
                    $messageIndex = $index;
                    $this->messageText = $this->elementText($children[$index]);
                    break;
                }
            }
        }

        if ($messageIndex !== null) {
            for ($index = $messageIndex + 1; $index < count($children); $index++) {
                if (strtolower($children[$index]->tagName) === 'div') {
                    $detailsHeading = $children[$index]->getElementsByTagName('h3')->item(0);
                    if ($detailsHeading instanceof DOMElement) {
                        $this->detailsHeading = $this->elementText($detailsHeading);
                    }

                    continue;
                }

                if (strtolower($children[$index]->tagName) === 'p') {
                    $this->closingMessage = $this->elementText($children[$index]);
                }
            }
        }
    }

    private function elementText(DOMElement $element): string
    {
        return trim(preg_replace('/\s+/', ' ', $element->textContent) ?? '');
    }

    public function render()
    {
        $templates = EmailEventTemplate::query()
            ->where('scope', $this->scope)
            ->orderBy('name')
            ->get();
        $previewTemplate = $templates->firstWhere('category', $this->selectedCategory);
        $previewSubject = $this->showEditorModal ? $this->subject : ($previewTemplate?->subject ?? '');
        $previewBody = app(EmailHtmlSanitizer::class)->sanitize(
            $this->showEditorModal ? $this->body : ($previewTemplate?->body ?? '')
        );
        $previewBody = strtr($previewBody, [
            '{recipient}' => 'Juan Pérez',
            '{tracking_number}' => 'BO-847291',
            '{current_event}' => $this->selectedCategory,
            '{campaign_name}' => 'Campaña postal',
            '{destination_branch}' => 'Sucursal Central',
        ]);
        $previewSubject = strtr($previewSubject, [
            '{recipient}' => 'Juan Pérez',
            '{tracking_number}' => 'BO-847291',
            '{current_event}' => $this->selectedCategory,
            '{campaign_name}' => 'Campaña postal',
            '{destination_branch}' => 'Sucursal Central',
        ]);
        $previewHtml = app(EmailEventEmailRenderer::class)->render($previewSubject, $previewBody, true);

        return view('livewire.email-event-templates', [
            'categories' => $this->categories(),
            'templates' => $templates,
            'previewTemplate' => $previewTemplate,
            'previewSubject' => $previewSubject,
            'previewBody' => $previewBody,
            'previewHtml' => $previewHtml,
        ]);
    }
}
