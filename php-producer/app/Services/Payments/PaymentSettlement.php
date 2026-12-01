<?php

namespace App\Services\Payments;

use App\Jobs\SendBotReply;
use App\Models\Document;
use App\Models\Payment;
use App\Support\BotTexts;
use Illuminate\Support\Facades\Log;

final class PaymentSettlement
{
    /** Возвращает true, если статус действительно изменился */
    public function markPaid(Payment $payment, ?string $providerPaymentId = null): bool
    {
        $document = $payment->document;

        if ($document === null) {
            Log::warning('Оплата по счёту без заказа', ['payment_id' => $payment->id]);

            return false;
        }

        if ($document->status === Document::STATUS_PAID) {
            return false;   // повторное уведомление ничего не меняет
        }

        $providerPaymentId = $providerPaymentId ?: (string) $payment->provider_payment_id;

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'provider_payment_id' => $providerPaymentId,
        ]);

        $document->markPaid($providerPaymentId);

        // Отправка — в очередь: банку нужен быстрый ответ на уведомление,
        // а клиенту сообщение уходит воркером со своими ретраями
        $userId = (int) ($document->external_user_id ?? 0);
        $chatId = (int) ($document->chat_id ?? 0);

        if ($userId > 0 || $chatId > 0) {
            $text = BotTexts::orderPaid($document->id);

            dispatch(match (true) {
                $document->platform === 'max' && $chatId > 0 => SendBotReply::max(null, $chatId, $text),
                $document->platform === 'max' => SendBotReply::max($userId, null, $text),
                $chatId > 0 => SendBotReply::vk($chatId, $text),
                default => SendBotReply::vk($userId, $text),
            });
        }

        Log::info('Заказ оплачен', [
            'document_id' => $document->id,
            'payment_id' => $payment->id,
            'provider_payment_id' => $providerPaymentId,
        ]);

        return true;
    }
}