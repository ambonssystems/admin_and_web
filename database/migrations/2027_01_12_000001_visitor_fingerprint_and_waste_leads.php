<?php

use App\Models\CustomPage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const NOTE = "Cookies, analytics and device fingerprint\nWith your consent on the cookie notice we set a first-party visitor cookie and read a few technical signals from your browser and device (such as time zone, language, screen, graphics, audio and canvas rendering, installed fonts, and storage and media support). We combine them into a device fingerprint so that repeat visits are counted per visitor even if you are not logged in or you clear cookies. We do not read your passwords, files, contacts or location. If you do not accept, we run no fingerprint and no visitor cookie; only anonymous page counts are kept. We also check the browser and network signals of every visit to tell real people from crawlers, bots and VPN or spam traffic; that traffic is kept apart and never added to our visitor or lead records. You can ask us to delete your visitor data at any time by writing to info@ambons.com.";

    public function up(): void
    {
        // Device fingerprint per consented visitor: the hash recognises a returning browser whose cookie is gone.
        Schema::create('visitor_fingerprints', function (Blueprint $t) {
            $t->id();
            $t->string('fp_hash', 64)->unique();
            $t->string('visitor_id', 64)->index();
            $t->json('signals');
            $t->timestamps();
        });

        // Bots, crawlers, VPN/mismatch and spam kept away from the visitor and lead tables.
        Schema::create('waste_leads', function (Blueprint $t) {
            $t->id();
            $t->string('source_type', 20)->default('visit')->index(); // visit | chat_lead
            $t->string('kind', 10)->index();                          // bot | vpn
            $t->string('reasons', 255)->nullable();
            $t->string('session_id', 80)->nullable()->index();
            $t->string('visitor_id', 64)->nullable();
            $t->string('event_type', 20)->nullable();
            $t->string('page_url', 500)->nullable();
            $t->string('referrer', 500)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->string('ip_address', 64)->nullable();
            $t->string('country', 100)->nullable();
            $t->string('city', 100)->nullable();
            $t->text('message')->nullable();
            $t->boolean('consent')->default(false);
            $t->timestamp('created_at')->useCurrent()->index();
        });

        $p = CustomPage::where('slug', 'privacy-policy')->first();
        if ($p && !str_contains((string) $p->content, 'device fingerprint')) {
            $n = preg_match_all('/^\d+\. /m', (string) $p->content) + 1;
            $p->update(['content' => rtrim($p->content) . "\n\n" . $n . '. ' . self::NOTE]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_leads');
        Schema::dropIfExists('visitor_fingerprints');
    }
};
