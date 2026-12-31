<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_services_pauses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedInteger('days_left');
            $table->dateTime('until');
            // The day written into the service while it rests, to notice when somebody else changed it.
            $table->date('held_to');
            $table->dateTime('ended_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->index(['service_id', 'ended_at']);
        });
        Schema::create('ext_bloxent_services_moves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedInteger('days');
            $table->decimal('price', 17, 2);
            $table->string('state', 20)->default('open');
            $table->timestamps();
        });
        Schema::create('ext_bloxent_services_early', function (Blueprint $table): void {
            $table->foreignId('invoice_id')->primary()->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_services_seats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->json('rights');
            $table->string('token', 64)->nullable()->unique();
            $table->dateTime('dies_at')->nullable();
            $table->timestamps();
            $table->unique(['service_id', 'user_id']);
        });
        Schema::create('ext_bloxent_services_reasons', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 30)->nullable()->unique();
            $table->string('name', 120)->nullable();
            $table->string('offer', 20)->default('none');
            $table->unsignedTinyInteger('percent')->default(0);
            $table->unsignedTinyInteger('bills')->default(0);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_on')->default(true);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_services_leavings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reason_id')->nullable()->constrained('ext_bloxent_services_reasons')->nullOnDelete();
            $table->string('said', 200)->nullable();
            $table->string('result', 20);
            $table->unsignedTinyInteger('percent')->default(0);
            $table->unsignedTinyInteger('bills_left')->default(0);
            $table->timestamps();
            $table->index(['service_id', 'bills_left']);
        });
        foreach ([['price', 'percent', 20, 3], ['break', 'pause', 0, 0], ['problem', 'ticket', 0, 0], ['missing', 'ticket', 0, 0], ['elsewhere', 'none', 0, 0], ['done', 'none', 0, 0]] as $at => [$key, $offer, $percent, $bills]) {
            DB::table('ext_bloxent_services_reasons')->insert(['key' => $key, 'offer' => $offer, 'percent' => $percent, 'bills' => $bills, 'sort' => $at, 'is_on' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (['leavings', 'reasons', 'seats', 'early', 'moves', 'pauses'] as $one) {
            Schema::dropIfExists("ext_bloxent_services_$one");
        }
    }
};
