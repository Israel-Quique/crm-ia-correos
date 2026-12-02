<?php

namespace App\Services;

use App\Models\WhatsAppMessage;
use App\Models\WhatsAppConversationSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class WhatsAppAutoReplyService
{
    public function __construct(
        private readonly AutomaticResponseMatcher $responseMatcher,
        private readonly OllamaService $ollama,
        private readonly WhatsAppCloudApiService $whatsapp,
        private readonly WhatsAppTestNumberRegistry $testNumbers,
        private readonly LanguageService $language,
        private readonly WhatsAppDecisionTreeService $decisionTree,
    ) {
    }

    public function replyTo(WhatsAppMessage $incoming): void
    {
        $incomingPhone = $this->normalizePhone((string) $incoming->phone);
        $testMode = $this->settingEnabled('test_mode');
        $automaticResponsesEnabled = $this->settingEnabled('automatic_responses_enabled');
        $aiEnabled = $this->settingEnabled('ai_enabled');
        $conversationMode = WhatsAppConversationSetting::where('phone', $incomingPhone)->value('mode') ?: 'global';
        if ($incoming->message_type !== 'text'
            || trim((string) $incoming->message) === '') {
            return;
        }

        if ($conversationMode === 'manual') {
            $incoming->forceFill(['auto_reply_status' => 'ignored'])->save();
            return;
        }

        // Si ambos automatismos están apagados, el mensaje queda disponible
        // para que un usuario responda manualmente desde el CRM.
        if ($conversationMode === 'ai') {
            $aiEnabled = true;
            $automaticResponsesEnabled = false;
        } elseif ($conversationMode === 'automatic') {
            $aiEnabled = false;
            $automaticResponsesEnabled = true;
        }

        if (! $automaticResponsesEnabled && ! $aiEnabled) {
            $incoming->forceFill(['auto_reply_status' => 'ignored'])->save();
            return;
        }

        $replyRecipient = $incomingPhone;
        if ($replyRecipient === '') {
            Log::error('No se pudo responder automáticamente: el destinatario de WhatsApp no está configurado.');
            return;
        }

        $isRegisteredInbound = WhatsAppMessage::query()
            ->where('phone', $incomingPhone)
            ->where('direction', 'inbound')
            ->exists();

        if ($testMode && ! $this->testNumbers->contains($incomingPhone) && ! $isRegisteredInbound) {
            $incoming->forceFill(['auto_reply_status' => 'ignored'])->save();
            return;
        }

        $incomingAt = $incoming->received_at ?? now();
        $replyWindowEnd = $incomingAt->copy()->addMinute();
        $pendingMessages = WhatsAppMessage::query()
            ->where('phone', $incoming->phone)
            ->where('direction', 'inbound')
            ->where('message_type', 'text')
            ->whereNotNull('message')
            ->where('message', '!=', '')
            ->whereNull('auto_reply_status')
            ->where('received_at', '>=', $incomingAt)
            ->where('received_at', '<', $replyWindowEnd)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        $claimedIds = $pendingMessages->modelKeys();
        if ($claimedIds === []) {
            return;
        }

        $latestMessageAt = $pendingMessages->last()->received_at ?? $incomingAt;
        if ($latestMessageAt->lte(now()->subDay())) {
            WhatsAppMessage::query()
                ->whereKey($pendingMessages->modelKeys())
                ->whereNull('auto_reply_status')
                ->update(['auto_reply_status' => 'ignored', 'updated_at' => now()]);
            Log::info('Respuesta automática omitida: la ventana de conversación de WhatsApp expiró.', [
                'message_id' => $incoming->provider_message_id,
                'latest_inbound_at' => $latestMessageAt->toDateTimeString(),
            ]);

            return;
        }

        $claimedCount = WhatsAppMessage::query()
            ->whereKey($claimedIds)
            ->whereNull('auto_reply_status')
            ->update(['auto_reply_status' => 'processing', 'updated_at' => now()]);

        if ($claimedCount === 0) {
            return;
        }

        $claimedMessages = WhatsAppMessage::query()
            ->whereKey($claimedIds)
            ->where('auto_reply_status', 'processing')
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        if ($claimedMessages->isEmpty()) {
            return;
        }

        $combinedMessage = $claimedMessages->pluck('message')->implode("\n");
        $responseLanguage = $this->language->detect($combinedMessage);
        $spanishMessage = $this->translateToSpanish($combinedMessage, $responseLanguage);
        $claimedIds = $claimedMessages->modelKeys();
        $history = WhatsAppMessage::query()
            ->where('phone', $incoming->phone)
            ->whereIn('direction', ['inbound', 'outbound'])
            ->where('message_type', 'text')
            ->whereNotNull('message')
            ->whereNotIn('id', $claimedIds)
            ->latest('received_at')
            ->limit(16)
            ->get()
            ->reverse()
            ->map(fn (WhatsAppMessage $message) => [
                'role' => $message->direction === 'inbound' ? 'user' : 'assistant',
                'text' => $message->message,
                'source' => $message->source,
            ])
            ->values()
            ->all();
        $history = array_map(
            fn (array $message): array => [
                ...$message,
                'text' => $this->translateToSpanish(
                    (string) ($message['text'] ?? ''),
                    $this->language->detect((string) ($message['text'] ?? '')),
                ),
            ],
            $history,
        );

        try {
            $reply = null;
            $replySource = 'ai_agent';
            $matchedResponse = null;
            $matchedWorkflow = null;

            if ($automaticResponsesEnabled) {
                foreach ($claimedMessages->reverse() as $message) {
                    $candidate = $this->responseMatcher->match($this->translateToSpanish(
                        $message->message,
                        $this->language->detect($message->message),
                    ));
                    $matchedResponse ??= $candidate;
                    if (in_array($candidate?->type, ['quote', 'tracking'], true)) {
                        $matchedWorkflow = $candidate;
                        break;
                    }
                }

                $reply = $this->decisionTree->replyTo(
                    $replyRecipient,
                    $spanishMessage,
                    $matchedWorkflow ?? $matchedResponse,
                );
                if ($reply !== null) {
                    $replySource = 'automatic_decision_tree';
                }
            }

            if ($reply === null
                && $automaticResponsesEnabled
                && $matchedResponse?->type === 'event'
                && $matchedResponse->scope === 'general'
                && trim($matchedResponse->template) !== '') {
                $reply = trim($matchedResponse->template);
                $replySource = 'automatic';
            }

            if ($reply === null && $aiEnabled) {
                $reply = $responseLanguage === 'es'
                    ? $this->ollama->chat($spanishMessage, $history, 'general')
                    : $this->ollama->chat($spanishMessage, $history, 'general', 'es');
            } elseif ($reply === null && $automaticResponsesEnabled) {
                $replySource = 'automatic';

                if ($matchedWorkflow || $this->isPostalWorkflowContinuation($history)) {
                    $reply = $responseLanguage === 'es'
                        ? $this->ollama->chat($spanishMessage, $history, 'general')
                        : $this->ollama->chat($spanishMessage, $history, 'general', 'es');
                    $replySource = 'automatic_workflow';
                } else {
                    foreach ($claimedMessages->reverse() as $message) {
                        $messageSpanish = $this->translateToSpanish(
                            $message->message,
                            $this->language->detect($message->message),
                        );
                        $reply = $this->responseMatcher->match($messageSpanish)?->template;
                        if ($reply !== null) {
                            break;
                        }
                    }
                }
            }

            if ($reply === null) {
                WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'ignored']);
                return;
            }

            $reply = trim($reply);
            if ($reply === '') {
                throw new RuntimeException('El agente devolvió una respuesta vacía.');
            }

            if ($responseLanguage !== 'es') {
                $reply = $this->ollama->translate($reply, $responseLanguage);
            }
            $result = $this->whatsapp->sendText($replyRecipient, $reply, false);
            WhatsAppMessage::create([
                'provider_message_id' => data_get($result, 'messages.0.id'),
                'phone' => $replyRecipient,
                'contact_name' => $incoming->contact_name,
                'direction' => 'outbound',
                'message_type' => 'text',
                'message' => $reply,
                'status' => 'sent', 'source' => $replySource, 'language_code' => $responseLanguage,
                'raw_payload' => $result,
                'received_at' => now(),
            ]);
            WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'sent']);
        } catch (Throwable $exception) {
            WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'failed']);
            Log::error('No se pudo responder automáticamente al mensaje de WhatsApp', [
                'message_id' => $incoming->provider_message_id,
                'message_ids' => $claimedIds,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function settingEnabled(string $key): bool
    {
        $value = DB::table('app_settings')->where('key', $key)->value('value');

        return filter_var($value ?? '1', FILTER_VALIDATE_BOOLEAN);
    }

    private function translateToSpanish(string $text, string $language): string
    {
        $text = trim($text);
        if ($text === '' || $language === 'es') {
            return $text;
        }

        try {
            return $this->ollama->translateToSpanish($text);
        } catch (Throwable $exception) {
            Log::warning('No se pudo traducir el mensaje entrante al español.', [
                'language' => $language,
                'exception' => $exception->getMessage(),
            ]);

            return $text;
        }
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    private function isPostalWorkflowContinuation(array $history): bool
    {
        $lastAssistantMessage = collect($history)
            ->reverse()
            ->first(fn (array $message) => $message['role'] === 'assistant');

        if (! $lastAssistantMessage
            || $lastAssistantMessage['source'] !== 'automatic_workflow'
            || ! preg_match('/\?|¿/u', $lastAssistantMessage['text'])) {
            return false;
        }

        if (preg_match(
            '/(?:ciudad|origen|destino|ems|delivery|modalidad|pesa|peso|gu[ií]a|n[uú]mero|pa[ií]s|kg)/iu',
            $lastAssistantMessage['text'],
        ) !== 1) {
            return false;
        }

        foreach (array_reverse($history) as $message) {
            if ($message['role'] !== 'user') {
                continue;
            }

            $response = $this->responseMatcher->match($message['text']);
            if (in_array($response?->type, ['quote', 'tracking'], true)) {
                return true;
            }
        }

        return false;
    }
}
