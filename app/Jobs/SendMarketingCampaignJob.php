<?php

namespace App\Jobs;

use App\Models\EmailSubscriber;
use App\Models\EmailTemplate;
use App\Models\MarketingSetting;
use App\Services\EmailBuilderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendMarketingCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $templateId) {}

    public function handle(): void
    {
        $template = EmailTemplate::find($this->templateId);
        if (!$template) {
            return;
        }

        $subscribers = EmailSubscriber::where('status', 'active')->get();
        if ($subscribers->isEmpty()) {
            return;
        }

        $fromEmail = MarketingSetting::getValue('smtp_from_email', 'info@ambons.com');
        $fromName = MarketingSetting::getValue('smtp_from_name', 'Ambons Systems');

        foreach ($subscribers as $sub) {
            try {
                $assembled = EmailBuilderService::assembleHtml($template, $sub->name, $sub->email);
                Mail::html($assembled, function ($msg) use ($sub, $template, $fromEmail, $fromName) {
                    $msg->to($sub->email, $sub->name ?: null)
                        ->from($fromEmail, $fromName)
                        ->subject($template->subject);
                });
            } catch (\Throwable $e) {
                Log::warning("Campaign email skipped for {$sub->email}: " . $e->getMessage());
            }
        }
    }
}

