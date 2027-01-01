<?php

use App\Models\NotificationTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        NotificationTemplate::firstOrNew(['key' => 'bxservices_answer'])->forceFill([
            'subject' => '{{ $title }}', 'body' => "# {{ \$title }}\n\n**{{ \$service }}**\n\n{{ \$text }}\n\n<div class=\"action\">\n<a class=\"button button-blue\" href=\"{{ \$url }}\">\nOpen\n</a>\n</div>",
            'enabled' => true, 'mail_enabled' => 'choice_on', 'in_app_enabled' => 'choice_on', 'in_app_title' => '{{ $title }}', 'in_app_body' => '{{ $service }}', 'in_app_url' => '{{ $url }}', 'edit_preference_message' => 'Tell me what became of my wishes for a service',
        ])->save();
        Schema::table('ext_bloxent_services_pauses', fn (Blueprint $table) => $table->unsignedTinyInteger('share')->default(0)->after('days_left'));
        Schema::create('ext_bloxent_services_asks', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('token', 64)->nullable()->unique();
            $table->string('state', 10)->default('open');
            $table->json('what')->nullable();
            $table->string('answer', 500)->nullable();
            $table->dateTime('dies_at')->nullable();
            $table->timestamps();
            $table->index(['service_id', 'state']);
            $table->index(['kind', 'state', 'dies_at']);
        });
    }

    public function down(): void
    {
        NotificationTemplate::where('key', 'bxservices_answer')->delete();
        Schema::dropIfExists('ext_bloxent_services_asks');
        if (Schema::hasColumn('ext_bloxent_services_pauses', 'share')) {
            Schema::table('ext_bloxent_services_pauses', fn (Blueprint $table) => $table->dropColumn('share'));
        }
    }
};
