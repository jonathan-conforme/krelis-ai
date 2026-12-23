<?php

namespace App\Services;

use App\Models\JobPosting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotifier
{
    /**
     * @param  Collection<int, JobPosting>  $jobs
     */
    public function sendSummary(Collection $jobs): bool
    {
        if ($jobs->isEmpty()) {
            return true;
        }

        $token = config('jobradar.telegram.token');
        $chatId = config('jobradar.telegram.chat_id');

        if (empty($token) || empty($chatId)) {
            Log::info('JobRadar TelegramNotifier skipped: missing token or chat_id', [
                'count' => $jobs->count(),
            ]);

            return false;
        }

        $allSent = true;

        foreach ($jobs->chunk(10) as $chunk) {
            $lines = ["🎯 *Job Radar — Nuevas ofertas*"];

            foreach ($chunk as $job) {
                $company = $job->company ? " ({$job->company})" : '';
                $lines[] = "• [{$job->score}] *{$job->title}*{$company}\n  {$job->url}";
            }

            try {
                $response = Http::timeout(15)->post(
                    "https://api.telegram.org/bot{$token}/sendMessage",
                    [
                        'chat_id' => $chatId,
                        'text' => implode("\n", $lines),
                        'parse_mode' => 'Markdown',
                        'disable_web_page_preview' => true,
                    ]
                );

                if (! $response->successful()) {
                    $allSent = false;
                    Log::warning('JobRadar Telegram API error', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (Throwable $e) {
                $allSent = false;
                Log::warning('JobRadar TelegramNotifier exception', ['error' => $e->getMessage()]);
            }
        }

        return $allSent;
    }
}
