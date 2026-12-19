<?php

namespace Database\Seeders;

use App\Services\EmailBuilderService;
use App\Services\OpenAiChatService;
use App\Services\WhatsappCloudService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AmbonsCmsSeeder::ensureSeeded();
        MarketingSeeder::ensureSeeded();
        EmailBuilderService::ensureDefaultsSeeded();
        WhatsappCloudService::ensureDefaultsSeeded();
        OpenAiChatService::ensureDefaultsSeeded();
    }
}
