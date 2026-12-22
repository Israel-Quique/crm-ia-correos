<?php

namespace Tests\Feature;

use App\Livewire\EmailInbox;
use App\Livewire\EmailTest;
use App\Models\EmailDraft;
use App\Models\EmailMessage;
use App\Models\User;
use App\Services\EmailHtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class EmailAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['mail.from.address' => 'crm@example.test']);
    }

    public function test_composer_suggests_unique_recipients_from_successful_crm_emails(): void
    {
        EmailMessage::create([
            'direction' => 'sent',
            'recipient' => 'cliente@example.test, equipo@example.test',
            'subject' => 'Enviado',
            'body' => 'Mensaje',
            'status' => 'sent',
        ]);
        EmailMessage::create([
            'direction' => 'sent',
            'recipient' => 'cliente@example.test',
            'subject' => 'Fallido',
            'body' => 'Mensaje',
            'status' => 'failed',
        ]);
        EmailMessage::create([
            'direction' => 'received',
            'recipient' => 'externo@example.test',
            'subject' => 'Recibido',
            'body' => 'Mensaje',
            'status' => 'received',
        ]);

        $component = Livewire::test(EmailTest::class)
            ->assertSee('list="sent-email-recipients"', false)
            ->assertSee('value="cliente@example.test"', false)
            ->assertSee('value="equipo@example.test"', false)
            ->assertDontSee('value="externo@example.test"', false);

        $this->assertSame(1, substr_count(
            $component->html(),
            'value="cliente@example.test"',
        ));
    }

    public function test_email_test_sends_and_persists_multiple_allowed_attachments(): void
    {
        $image = UploadedFile::fake()->image('paquete.png');
        $pdf = UploadedFile::fake()->createWithContent('comprobante.pdf', "%PDF-1.4\narchivo de prueba");
        $attachedNames = [];

        Mail::shouldReceive('html')->once()->withArgs(function (string $body, callable $callback) use (&$attachedNames): bool {
            $mail = $this->mockMailMessage(['cliente@example.test'], 'Prueba con adjuntos');
            $mail->shouldReceive('attach')->twice()->andReturnUsing(function (string $path, array $options) use (&$attachedNames, $mail) {
                $this->assertFileExists($path);
                $attachedNames[] = $options['as'];

                return $mail;
            });

            $callback($mail);
            $this->assertStringContainsString('Mensaje de prueba', strip_tags($body));
            $this->assertStringContainsString('Prueba con adjuntos', strip_tags($body));
            $this->assertStringContainsString('Documento Oficial Adjunto', strip_tags($body));

            return true;
        });

        $component = Livewire::test(EmailTest::class)
            ->set('recipient', 'cliente@example.test')
            ->set('subject', 'Prueba con adjuntos')
            ->set('message', 'Mensaje de prueba')
            ->set('attachments', [$image, $pdf])
            ->assertSee('Abrir vista previa de paquete.png')
            ->assertSee('email-compose-image-modal')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertNull($component->get('error'), (string) $component->get('error'));
        $this->assertSame('Correo enviado correctamente a cliente@example.test.', $component->get('success'));

        $this->assertEqualsCanonicalizing(['paquete.png', 'comprobante.pdf'], $attachedNames);

        $email = EmailMessage::query()->firstOrFail();
        $this->assertSame('sent', $email->status);
        $this->assertCount(2, $email->attachments);
        $this->assertSame(['paquete.png', 'comprobante.pdf'], array_column($email->attachments, 'name'));
        foreach ($email->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment['path']);
        }

        Livewire::test(EmailInbox::class)
            ->call('setFolder', 'sent')
            ->call('selectMessage', $email->id)
            ->assertSee('paquete.png')
            ->assertSee('comprobante.pdf');
    }

    public function test_email_test_rejects_unsupported_executable_attachments(): void
    {
        Livewire::test(EmailTest::class)
            ->set('recipient', 'cliente@example.test')
            ->set('subject', 'Prueba')
            ->set('message', 'Mensaje')
            ->set('attachments', [UploadedFile::fake()->createWithContent('program.exe', 'not an executable')])
            ->call('send')
            ->assertHasErrors(['attachments.0']);

        $this->assertDatabaseCount('email_messages', 0);
    }

    public function test_composer_rejects_incomplete_added_action_buttons(): void
    {
        Livewire::test(EmailTest::class)
            ->set('recipient', 'cliente@example.test')
            ->set('subject', 'Aviso')
            ->set('message', '<p>Mensaje seguro</p>')
            ->set('actionButtons', [
                ['label' => 'Portal', 'url' => 'https://example.test/portal'],
                ['label' => 'Zimbra', 'url' => ''],
            ])
            ->call('send')
            ->assertHasErrors(['actionButtons.1.url']);

        $this->assertDatabaseCount('email_messages', 0);
    }

    public function test_composer_sends_multiple_action_buttons(): void
    {
        Mail::shouldReceive('html')->once()->withArgs(function (string $body, callable $callback): bool {
            $this->assertStringContainsString('href="https://example.test/portal"', $body);
            $this->assertStringContainsString('href="https://zimbra.correos.gob.bo/"', $body);
            $this->assertStringContainsString('Abrir portal', strip_tags($body));
            $this->assertStringContainsString('Zimbra', strip_tags($body));

            $callback($this->mockMailMessage(['cliente@example.test'], 'Accesos'));

            return true;
        });

        Livewire::test(EmailTest::class)
            ->set('recipient', 'cliente@example.test')
            ->set('subject', 'Accesos')
            ->set('message', '<p>Selecciona un sistema.</p>')
            ->set('actionButtons', [
                ['label' => 'Abrir portal', 'url' => 'https://example.test/portal'],
                ['label' => 'Zimbra', 'url' => 'https://zimbra.correos.gob.bo/'],
            ])
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('success', 'Correo enviado correctamente a cliente@example.test.');
    }

    public function test_composer_rejects_non_http_action_links(): void
    {
        Livewire::test(EmailTest::class)
            ->set('recipient', 'cliente@example.test')
            ->set('subject', 'Aviso')
            ->set('message', '<p>Mensaje seguro</p>')
            ->set('actionLabel', 'Abrir portal')
            ->set('actionUrl', 'javascript:alert(1)')
            ->call('send')
            ->assertHasErrors(['actionUrl']);

        $this->assertDatabaseCount('email_messages', 0);
    }

    public function test_plain_style_sends_only_the_sanitized_message(): void
    {
        Mail::shouldReceive('html')->once()->withArgs(function (string $body, callable $callback): bool {
            $this->assertStringContainsString('<p>Un mensaje <strong>sin plantilla</strong></p>', $body);
            $this->assertStringNotContainsString('MENSAJE INSTITUCIONAL', $body);
            $this->assertStringNotContainsString('Conversa OS', $body);

            $mail = $this->mockMailMessage(['cliente@example.test'], 'Aviso sencillo');
            $callback($mail);

            return true;
        });

        Livewire::test(EmailTest::class)
            ->set('recipient', 'cliente@example.test')
            ->set('subject', 'Aviso sencillo')
            ->set('emailStyle', 'plain')
            ->set('greeting', '')
            ->set('actionLabel', 'Botón oculto')
            ->set('actionUrl', 'javascript:alert(1)')
            ->set('message', '<p>Un mensaje <strong>sin plantilla</strong></p>')
            ->call('send')
            ->assertHasNoErrors();

        $email = EmailMessage::query()->firstOrFail();
        $this->assertStringContainsString('<strong>sin plantilla</strong>', $email->body);
        $this->assertStringNotContainsString('MENSAJE INSTITUCIONAL', $email->body);
        $this->assertSame('sent', $email->status);
    }

    public function test_branded_preview_shows_attachment_and_button_placeholders_without_faking_sent_content(): void
    {
        Livewire::test(EmailTest::class)
            ->assertSee('AVISO T')
            ->assertSee('Los documentos adjuntos aparecer')
            ->assertSee('Acceder a la Intranet AGBC')
            ->assertSee('Completa el enlace del')
            ->assertSee('email-preview-open-button')
            ->assertSee('email-preview-modal')
            ->assertSee('sandbox="allow-popups allow-popups-to-escape-sandbox"', false);
    }

    public function test_preview_action_links_open_separately(): void
    {
        $html = view('emails.composed-message', [
            'brandName' => 'Correos de Bolivia',
            'senderName' => 'Correos de Bolivia',
            'senderAddress' => 'crm@example.test',
            'subject' => 'Aviso',
            'greeting' => 'Hola',
            'message' => '<p>Contenido</p>',
            'attachments' => [],
            'actionButtons' => [['label' => 'Abrir portal', 'url' => 'https://example.test/portal']],
            'headerTagline' => 'INTRANET INSTITUCIONAL',
            'noticeLabel' => 'AVISO',
            'isPreview' => true,
        ])->render();

        $this->assertStringContainsString('href="https://example.test/portal"', $html);
        $this->assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
    }

    public function test_private_image_attachment_can_only_be_previewed_by_a_signed_in_user(): void
    {
        $file = UploadedFile::fake()->image('comprobante.png');
        $path = $file->storeAs('email-attachments', 'comprobante.png', 'local');
        $email = EmailMessage::create([
            'direction' => 'sent',
            'recipient' => 'cliente@example.test',
            'subject' => 'Comprobante',
            'body' => 'Adjunto',
            'attachments' => [[
                'name' => 'comprobante.png',
                'path' => $path,
                'mime' => 'image/png',
                'size' => 100,
            ]],
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $this->get(route('email.attachments.show', [$email->id, 0]))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('email.attachments.show', [$email->id, 0]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_saved_draft_image_preview_is_private_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $path = UploadedFile::fake()->image('borrador.png')->storeAs('email-attachments', 'borrador.png', 'local');
        $draft = EmailDraft::create([
            'user_id' => $owner->id,
            'subject' => 'Borrador con imagen',
            'attachments' => [[
                'name' => 'borrador.png',
                'path' => $path,
                'mime' => 'image/png',
                'size' => 100,
            ]],
        ]);

        $this->actingAs($owner)
            ->get(route('email.drafts.attachments.show', [$draft->id, 0]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        Livewire::test(EmailTest::class)
            ->call('loadDraft', $draft->id)
            ->assertSee(route('email.drafts.attachments.show', [$draft->id, 0]), false)
            ->assertSee('Abrir vista previa de borrador.png')
            ->assertSee('email-compose-image-modal');

        $this->actingAs(User::factory()->create())
            ->get(route('email.drafts.attachments.show', [$draft->id, 0]))
            ->assertNotFound();
    }

    public function test_html_email_is_shown_in_an_isolated_frame_in_the_inbox(): void
    {
        $body = view('emails.composed-message', [
            'brandName' => 'Conversa OS',
            'senderName' => 'Conversa OS',
            'senderAddress' => 'crm@example.test',
            'subject' => 'Aviso institucional',
            'greeting' => 'Hola, equipo',
            'message' => '<p>Contenido del correo</p>',
            'attachments' => [],
            'actionLabel' => '',
            'actionUrl' => '',
            'headerTagline' => 'INTRANET · INSTITUCIONAL · MENSAJERÍA OFICIAL',
            'noticeLabel' => 'AVISO TÉCNICO DE SISTEMA',
            'isPreview' => false,
        ])->render();

        $this->assertSame(1, substr_count($body, '</body>'));
        $this->assertGreaterThan(strpos($body, 'Emitido por:'), strrpos($body, '</body>'));

        $email = EmailMessage::create([
            'direction' => 'sent',
            'sender' => 'crm@example.test',
            'recipient' => 'cliente@example.test',
            'subject' => 'Aviso institucional',
            'body' => $body,
            'body_format' => 'html',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        Livewire::test(EmailInbox::class)
            ->call('setFolder', 'sent')
            ->call('selectMessage', $email->id)
            ->assertSee('email-body-frame')
            ->assertSee('sandbox="allow-popups"', false)
            ->assertSee('&lt;!doctype html&gt;', false)
            ->assertSee('AVISO TÉCNICO DE SISTEMA', false);
    }

    public function test_deleting_a_message_removes_its_private_attachments(): void
    {
        $path = UploadedFile::fake()->image('adjunto.png')->storeAs('email-attachments', 'adjunto.png', 'local');
        $email = EmailMessage::create([
            'direction' => 'sent',
            'recipient' => 'cliente@example.test',
            'subject' => 'Correo con imagen',
            'body' => 'Mensaje',
            'attachments' => [[
                'name' => 'adjunto.png',
                'path' => $path,
                'mime' => 'image/png',
                'size' => 100,
            ]],
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        Livewire::test(EmailInbox::class)
            ->call('selectMessage', $email->id)
            ->call('deleteMessage')
            ->assertSet('selectedId', null);

        $this->assertDatabaseMissing('email_messages', ['id' => $email->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_compose_saves_and_reloads_a_draft(): void
    {
        $component = Livewire::test(EmailTest::class)
            ->set('recipient', 'uno@example.test, dos@example.test')
            ->set('subject', 'Borrador')
            ->set('greeting', 'Hola, equipo')
            ->set('message', '<p>Texto <strong>importante</strong></p>')
            ->set('actionButtons', [
                ['label' => 'Abrir portal', 'url' => 'https://example.test/portal'],
                ['label' => 'Zimbra', 'url' => 'https://zimbra.correos.gob.bo/'],
            ])
            ->call('saveDraft')
            ->assertSet('success', 'Borrador guardado.');

        $draft = EmailDraft::query()->findOrFail($component->get('draftId'));
        $this->assertSame('uno@example.test, dos@example.test', $draft->recipient);
        $this->assertSame('branded', $draft->email_style);
        $this->assertStringContainsString('<strong>importante</strong>', $draft->body);
        $this->assertSame('Hola, equipo', $draft->greeting);
        $this->assertSame('Abrir portal', $draft->action_label);
        $this->assertSame('https://example.test/portal', $draft->action_url);
        $this->assertSame([
            ['label' => 'Abrir portal', 'url' => 'https://example.test/portal'],
            ['label' => 'Zimbra', 'url' => 'https://zimbra.correos.gob.bo/'],
        ], $draft->action_buttons);

        Livewire::test(EmailTest::class)
            ->call('loadDraft', $draft->id)
            ->assertSet('recipient', 'uno@example.test, dos@example.test')
            ->assertSet('subject', 'Borrador')
            ->assertSet('emailStyle', 'branded')
            ->assertSet('greeting', 'Hola, equipo')
            ->assertSet('actionButtons', [
                ['label' => 'Abrir portal', 'url' => 'https://example.test/portal'],
                ['label' => 'Zimbra', 'url' => 'https://zimbra.correos.gob.bo/'],
            ])
            ->assertSet('message', $draft->body);
    }

    public function test_plain_style_is_saved_and_restored_with_a_draft(): void
    {
        $component = Livewire::test(EmailTest::class)
            ->set('emailStyle', 'plain')
            ->set('greeting', '')
            ->set('actionUrl', 'not-used-in-plain-style')
            ->set('message', '<p>Texto sencillo</p>')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $draft = EmailDraft::query()->findOrFail($component->get('draftId'));
        $this->assertSame('plain', $draft->email_style);

        Livewire::test(EmailTest::class)
            ->call('loadDraft', $draft->id)
            ->assertSet('emailStyle', 'plain');
    }

    public function test_legacy_draft_action_fields_load_as_one_button(): void
    {
        $draft = EmailDraft::create([
            'recipient' => 'cliente@example.test',
            'subject' => 'Borrador anterior',
            'email_style' => 'branded',
            'greeting' => 'Hola',
            'body' => '<p>Mensaje</p>',
            'action_label' => 'Abrir portal',
            'action_url' => 'https://example.test/portal',
            'action_buttons' => null,
        ]);

        Livewire::test(EmailTest::class)
            ->call('loadDraft', $draft->id)
            ->assertSet('actionButtons', [
                ['label' => 'Abrir portal', 'url' => 'https://example.test/portal'],
            ]);
    }

    public function test_html_body_sanitizer_removes_unsafe_markup_and_links(): void
    {
        $safe = app(EmailHtmlSanitizer::class)->sanitize(
            '<p onclick="alert(1)">Hola <strong>mundo</strong><script>alert(1)</script><a href="javascript:alert(1)">enlace</a><a href="https://example.test">seguro</a></p>',
        );

        $this->assertStringContainsString('<strong>mundo</strong>', $safe);
        $this->assertStringNotContainsString('onclick', $safe);
        $this->assertStringNotContainsString('<script', $safe);
        $this->assertStringNotContainsString('javascript:', $safe);
        $this->assertStringContainsString('href="https://example.test"', $safe);
    }

    private function mockMailMessage(array $recipients, string $subject): Message
    {
        $symfonyMessage = Mockery::mock(\Symfony\Component\Mime\Email::class);
        $symfonyMessage->shouldReceive('html')->once()->with(Mockery::type('string'))->andReturnSelf();

        $mail = Mockery::mock(Message::class);
        $mail->shouldReceive('embed')
            ->times(4)
            ->andReturn('header-cid', 'footer-cid', 'diagonal-cid', 'wave-cid');
        $mail->shouldReceive('getSymfonyMessage')->once()->andReturn($symfonyMessage);
        $mail->shouldReceive('to')->once()->with($recipients)->andReturnSelf();
        $mail->shouldReceive('subject')->once()->with($subject)->andReturnSelf();

        return $mail;
    }

    public function test_composer_sends_formatted_html_to_multiple_recipients_safely(): void
    {
        Mail::shouldReceive('html')->once()->withArgs(function (string $body, callable $callback): bool {
            $this->assertStringContainsString('<strong>equipo</strong>', $body);
            $this->assertStringNotContainsString('<script', $body);
            $this->assertStringNotContainsString('javascript:', $body);

            $mail = $this->mockMailMessage(['uno@example.test', 'dos@example.test'], 'Mensaje formateado');
            $callback($mail);

            return true;
        });

        Livewire::test(EmailTest::class)
            ->set('recipient', 'uno@example.test, dos@example.test')
            ->set('subject', 'Mensaje formateado')
            ->set('message', '<p>Hola <strong>equipo</strong><script>alert(1)</script><a href="javascript:alert(1)">enlace</a></p>')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('success', 'Correo enviado correctamente a uno@example.test, dos@example.test.');

        $this->assertDatabaseHas('email_messages', [
            'recipient' => 'uno@example.test, dos@example.test',
            'body_format' => 'html',
            'status' => 'sent',
        ]);
    }

    public function test_composer_renders_the_same_branded_email_and_safe_action_link(): void
    {
        config(['mail.from.address' => 'notificaciones@example.test']);

        Mail::shouldReceive('html')->once()->withArgs(function (string $body, callable $callback): bool {
            $this->assertStringContainsString('Aviso técnico de sistema', strip_tags($body));
            $this->assertStringContainsString('Estimado/a Marco', strip_tags($body));
            $this->assertStringContainsString('La actualización está lista.', strip_tags($body));
            $this->assertStringContainsString('href="https://example.test/intranet"', $body);
            $this->assertStringNotContainsString('javascript:', $body);
            $this->assertStringNotContainsString('Los documentos adjuntos aparecerán aquí.', $body);
            $this->assertStringNotContainsString('Completa el enlace del botón para incluirlo en el correo enviado.', $body);

            $mail = $this->mockMailMessage(['marco@example.test'], 'Aviso técnico de sistema');
            $callback($mail);

            return true;
        });

        Livewire::test(EmailTest::class)
            ->set('recipient', 'marco@example.test')
            ->set('subject', 'Aviso técnico de sistema')
            ->set('greeting', 'Estimado/a Marco')
            ->set('message', '<p>La actualización está lista.<script>alert(1)</script></p>')
            ->set('actionLabel', 'Acceder a Intranet')
            ->set('actionUrl', 'https://example.test/intranet')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('success', 'Correo enviado correctamente a marco@example.test.');

        $sentMessage = EmailMessage::query()->firstOrFail();
        $displayedBody = app(EmailHtmlSanitizer::class)->sanitize($sentMessage->body);
        $this->assertStringContainsString('background-color: #ffcf18', $displayedBody);
        $this->assertStringContainsString('MENSAJERÍA OFICIAL', $displayedBody);
        $this->assertStringContainsString('Emitido por:', $displayedBody);
        $this->assertStringContainsString('notificaciones@example.test', $displayedBody);
        $this->assertSame(1, substr_count($displayedBody, 'MENSAJERÍA OFICIAL'));
        $this->assertStringContainsString('Acceder a Intranet', $displayedBody);
        $this->assertStringNotContainsString('<svg', $sentMessage->body);
        $this->assertStringNotContainsString('clip-path', $sentMessage->body);
        $this->assertStringNotContainsString('<script', $displayedBody);
    }

    public function test_sanitizer_keeps_safe_email_layout_styles_but_drops_css_urls(): void
    {
        $safe = app(EmailHtmlSanitizer::class)->sanitize(
            '<table role="presentation" width="100%" style="width:100%;background-color:#f1f5f9;background-image:url(https://example.test/x)"><tr><td style="padding:20px;border-left:4px solid #153b67;border-bottom-right-radius:9px">Correo</td></tr></table>',
        );

        $this->assertStringContainsString('background-color: #f1f5f9', $safe);
        $this->assertStringContainsString('border-left: 4px solid #153b67', $safe);
        $this->assertStringContainsString('border-bottom-right-radius: 9px', $safe);
        $this->assertStringNotContainsString('background-image', $safe);
        $this->assertStringNotContainsString('https://example.test/x', $safe);
    }
}
