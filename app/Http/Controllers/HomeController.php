<?php

namespace App\Http\Controllers;

use App\Models\BrandLogo;
use App\Models\ChatLead;
use App\Models\CustomPage;
use App\Models\MarketingSetting;
use App\Models\Review;
use App\Models\SeoPage;
use App\Services\MetaCapiService;
use App\Services\OpenAiChatService;
use Database\Seeders\AmbonsCmsSeeder;
use Database\Seeders\MarketingSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $site = AmbonsCmsSeeder::ensureSeeded();
        MarketingSeeder::ensureSeeded();

        return view('website.home', [
            'site' => $site,
            'marketing' => MarketingSetting::getMap(),
            'seoPage' => SeoPage::where('page_key', 'home')->first(),
            'brandLogos' => BrandLogo::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(),
            'reviews' => Review::where('is_active', true)->orderByDesc('created_at')->get(),
            'footerPages' => CustomPage::where('is_active', true)->where('show_in_footer', true)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function storeChat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000', new \App\Rules\Plain('text')],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:1000', new \App\Rules\Plain('text')],
        ]);

        $userMsg = trim($validated['message']);
        // Crawlers and datacenter/VPN IPs: keep the message in waste_leads, no lead and no AI reply cost.
        $geo = \App\Services\VisitorTracker::geo($request->ip());
        $g = \App\Services\TrafficGuard::check($request, [], $geo);
        if ($g['kind'] !== 'human') {
            \App\Services\TrafficGuard::toWaste($request, ['event_type' => 'chat_lead', 'page_url' => '/'], $g, $geo, 'chat_lead', $userMsg);

            return response()->json(['id' => 0, 'reply' => 'Thanks! We received your message.', 'ai_powered' => false], 201);
        }
        $lead = ChatLead::create([
            'message' => $userMsg,
            'status' => 'new',
            'visitor_ip' => $request->ip(),
        ]);

        \App\Services\VisitorTracker::linkLead('chat', $lead->id, 'Chat lead: ' . \Illuminate\Support\Str::limit($userMsg, 60));

        MetaCapiService::sendEvent('Lead', ['ip' => $request->ip(), 'ua' => (string) $request->userAgent()], ['source' => 'website_chat'], url('/'));

        $site = AmbonsCmsSeeder::ensureSeeded();
        $aiReply = OpenAiChatService::reply($userMsg, $validated['history'] ?? []);
        $reply = $aiReply ?: ($site->chat_section['auto_reply'] ?? 'Thanks! We received your message.');

        return response()->json([
            'id' => $lead->id,
            'reply' => $reply,
            'ai_powered' => $aiReply !== null,
        ], 201);
    }
}
