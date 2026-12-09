<?php

namespace App\Jobs;

use App\Mail\TicketNotification;
use App\Models\EmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTicketNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly int $notificationId) {}

    public function handle(): void
    {
        $record = EmailNotification::query()->with(['ticket', 'user'])->find($this->notificationId);

        if (! $record || ! $record->ticket) {
            return;
        }

        $ticket = $record->ticket->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);

        try {
            Mail::to($record->to_email)->send(new TicketNotification(
                $ticket,
                $record->tipe,
                $record->subject,
                $record->body,
            ));

            $record->forceFill(['status' => 'sent', 'sent_at' => now(), 'error_message' => null])->save();
        } catch (Throwable $e) {
            $record->forceFill(['status' => 'failed', 'error_message' => $e->getMessage()])->save();

            throw $e;
        }

        $this->sendTelegram($record);
    }

    public function failed(Throwable $exception): void
    {
        EmailNotification::query()
            ->whereKey($this->notificationId)
            ->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
    }

    private function sendTelegram(EmailNotification $record): void
    {
        $token = config('services.telegram.bot_token');
        $chatId = $record->user?->telegram_chat_id ?: config('services.telegram.chat_id');

        if (! $token || ! $chatId) {
            return;
        }

        try {
            Http::timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $record->subject."\n\n".$record->body,
                    'disable_web_page_preview' => true,
                ])
                ->throw();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
