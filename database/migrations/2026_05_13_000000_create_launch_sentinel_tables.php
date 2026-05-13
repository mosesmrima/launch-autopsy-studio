<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('queued');
            $table->string('chain')->default('solana');
            $table->string('source_preset')->default('standard');
            $table->unsignedInteger('target_calls')->default(50);
            $table->unsignedInteger('attempted_calls')->default(0);
            $table->unsignedInteger('successful_calls')->default(0);
            $table->unsignedInteger('token_count')->default(0);
            $table->json('endpoint_mix')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('api_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('chain')->default('solana');
            $table->string('endpoint');
            $table->json('params')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('response_hash')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('called_at');
            $table->timestamps();

            $table->index(['endpoint', 'called_at']);
        });

        Schema::create('tokens', function (Blueprint $table) {
            $table->id();
            $table->string('chain')->default('solana');
            $table->string('address');
            $table->string('symbol')->nullable();
            $table->string('name')->nullable();
            $table->string('logo_uri')->nullable();
            $table->unsignedSmallInteger('decimals')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('latest_listing_time')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['chain', 'address']);
        });

        Schema::create('scan_run_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('rank')->nullable();
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('classification')->default('needs_more_data');
            $table->json('components')->nullable();
            $table->timestamps();

            $table->unique(['scan_run_id', 'token_id']);
        });

        Schema::create('token_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('price', 30, 12)->nullable();
            $table->decimal('liquidity', 24, 4)->nullable();
            $table->decimal('market_cap', 24, 4)->nullable();
            $table->decimal('fdv', 24, 4)->nullable();
            $table->decimal('volume_5m', 24, 4)->nullable();
            $table->decimal('volume_1h', 24, 4)->nullable();
            $table->decimal('volume_24h', 24, 4)->nullable();
            $table->integer('trade_count_1h')->nullable();
            $table->integer('trade_count_24h')->nullable();
            $table->integer('buyer_count_1h')->nullable();
            $table->integer('seller_count_1h')->nullable();
            $table->integer('holder_count')->nullable();
            $table->decimal('price_change_1h', 12, 4)->nullable();
            $table->decimal('price_change_24h', 12, 4)->nullable();
            $table->json('raw_json')->nullable();
            $table->timestamp('captured_at');
            $table->timestamps();

            $table->index(['token_id', 'captured_at']);
        });

        Schema::create('ohlcv_candles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->string('interval')->default('1m');
            $table->decimal('open', 30, 12)->nullable();
            $table->decimal('high', 30, 12)->nullable();
            $table->decimal('low', 30, 12)->nullable();
            $table->decimal('close', 30, 12)->nullable();
            $table->decimal('volume', 24, 4)->nullable();
            $table->unsignedBigInteger('unix_time');
            $table->timestamps();

            $table->unique(['token_id', 'interval', 'unix_time']);
        });

        Schema::create('token_trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tx_hash')->nullable();
            $table->string('owner')->nullable();
            $table->string('side')->default('unknown');
            $table->decimal('amount', 30, 8)->nullable();
            $table->decimal('value_usd', 24, 4)->nullable();
            $table->decimal('price', 30, 12)->nullable();
            $table->unsignedBigInteger('block_time')->nullable();
            $table->json('raw_json')->nullable();
            $table->timestamps();

            $table->index(['token_id', 'scan_run_id', 'block_time']);
            $table->unique(['scan_run_id', 'token_id', 'tx_hash']);
        });

        Schema::create('holder_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('holder_address')->nullable();
            $table->decimal('amount', 36, 8)->nullable();
            $table->decimal('ui_amount', 36, 8)->nullable();
            $table->decimal('percentage', 10, 4)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->timestamp('captured_at');
            $table->timestamps();

            $table->index(['token_id', 'scan_run_id', 'captured_at']);
        });

        Schema::create('token_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('band')->default('needs_more_data');
            $table->json('components')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->index(['token_id', 'calculated_at']);
        });

        Schema::create('risk_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('flag_type');
            $table->string('severity')->default('info');
            $table->string('title');
            $table->text('explanation');
            $table->json('evidence')->nullable();
            $table->timestamps();
        });

        Schema::create('watchlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('watching');
            $table->text('notes')->nullable();
            $table->json('alert_config')->nullable();
            $table->timestamps();

            $table->unique('token_id');
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_run_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('watchlist_items');
        Schema::dropIfExists('risk_flags');
        Schema::dropIfExists('token_scores');
        Schema::dropIfExists('holder_snapshots');
        Schema::dropIfExists('token_trades');
        Schema::dropIfExists('ohlcv_candles');
        Schema::dropIfExists('token_snapshots');
        Schema::dropIfExists('scan_run_tokens');
        Schema::dropIfExists('tokens');
        Schema::dropIfExists('api_calls');
        Schema::dropIfExists('scan_runs');
    }
};
