<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restau_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('num', 20)->nullable()->unique();
            $table->string('status', 20)->default('nouvelle')->index();
            $table->boolean('is_read')->default(false)->index();
            $table->boolean('archived')->default(false)->index();
            $table->string('client_nom', 120);
            $table->string('client_tel', 30);
            $table->string('tel_key', 20)->index();
            $table->string('mode', 20)->index();
            $table->string('lieu', 20)->nullable();
            $table->text('note')->nullable();
            $table->boolean('optin')->default(false);
            $table->json('items');
            $table->decimal('total', 10, 2)->default(0);
            $table->string('updated_by', 120)->nullable();
            $table->timestamp('ordered_at')->index();
            $table->timestamps();
        });

        $this->importJson();
    }

    public function down(): void
    {
        Schema::dropIfExists('restau_orders');
    }

    /** Reprend les commandes reçues avant la table (fichier JSON local). */
    private function importJson(): void
    {
        $path = storage_path('app/hotel_restau_orders.json');
        if (app()->runningUnitTests() || ! is_file($path)) {
            return;
        }
        $data = json_decode((string) file_get_contents($path), true);
        foreach ((array) ($data['items'] ?? []) as $o) {
            if (! is_array($o) || empty($o['id'])) {
                continue;
            }
            $c = (array) ($o['client'] ?? []);
            $at = \Illuminate\Support\Carbon::parse($o['at'] ?? now());
            DB::table('restau_orders')->insert([
                'uuid' => (string) $o['id'],
                'num' => (string) ($o['num'] ?? ''),
                'status' => (string) ($o['status'] ?? 'nouvelle'),
                'is_read' => ! empty($o['read']),
                'archived' => false,
                'client_nom' => mb_substr((string) ($c['nom'] ?? ''), 0, 120),
                'client_tel' => mb_substr((string) ($c['tel'] ?? ''), 0, 30),
                'tel_key' => substr(preg_replace('/\D+/', '', (string) ($c['tel'] ?? '')), -9),
                'mode' => (string) ($c['mode'] ?? 'sur_place'),
                'lieu' => (string) ($c['lieu'] ?? ''),
                'note' => (string) ($c['note'] ?? ''),
                'optin' => false,
                'items' => json_encode(array_values((array) ($o['items'] ?? [])), JSON_UNESCAPED_UNICODE),
                'total' => (float) ($o['total'] ?? 0),
                'updated_by' => $o['updated_by'] ?? null,
                'ordered_at' => $at,
                'created_at' => $at,
                'updated_at' => now(),
            ]);
        }
    }
};
