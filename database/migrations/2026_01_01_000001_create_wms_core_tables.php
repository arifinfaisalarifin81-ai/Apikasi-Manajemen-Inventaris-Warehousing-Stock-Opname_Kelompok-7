<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 100);
            $t->string('city', 80);
            $t->string('address', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('warehouse_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $t->string('code', 30)->unique();
            $t->string('name', 100);
            $t->string('zone', 50)->nullable();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->timestamps();
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50)->unique();
            $t->string('symbol', 15)->unique();
            $t->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name', 150);
            $t->string('contact_person', 100)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('address', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name', 150);
            $t->foreignId('category_id')->constrained('categories');
            $t->foreignId('unit_id')->constrained('units');
            $t->string('description', 500)->nullable();
            $t->unsignedInteger('min_stock')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('items');
            $t->foreignId('warehouse_id')->constrained('warehouses');
            $t->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete();
            $t->unsignedBigInteger('quantity')->default(0);
            $t->timestamps();
            $t->unique(['item_id', 'warehouse_id']); // stok terpisah per gudang
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('warehouse_id')->nullable()->after('password')->constrained('warehouses')->nullOnDelete();
            $t->string('phone', 20)->nullable()->after('warehouse_id');
            $t->boolean('is_active')->default(true)->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('warehouse_id');
            $t->dropColumn(['phone', 'is_active']);
        });
        foreach (['stocks', 'items', 'suppliers', 'units', 'categories', 'warehouse_locations', 'warehouses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
