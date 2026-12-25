<?php

namespace App\Services;

use App\Models\MarketingSetting;

/** First answer in the store help chat, from the training text the admin writes. Same OpenAI key as the website bot. */
class HelpBot
{
    public static function answer(string $question, array $history = []): ?string
    {
        $training = trim((string) MarketingSetting::getVal('helpbot_training'));
        if ($training === '') return null;
        $system = "You are the Ambons help assistant for medical store owners using their Ambons store panel. Answer only from the notes below, in the owner's language (English, Hindi or Hinglish), in 1 to 4 short sentences. "
            . "If the notes do not answer it, say that the support team will reply here. Never ask for passwords or codes.\n\n=== NOTES ===\n" . $training;
        $a = OpenAiChatService::reply($question, $history, $system);

        return $a === null ? null : mb_substr($a, 0, 1000);
    }
}
