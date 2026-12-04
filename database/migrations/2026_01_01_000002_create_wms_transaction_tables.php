<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Barang masuk ----------
        Schema::create('stock_ins', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('warehouse_id')->constrained('warehouses');
            $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $t->date('transaction_date');
            $t->string('notes', 500)->nullable();
            $t->string('status', 20)->default('selesai'); // selesai | dibatalkan
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('cancelled_by')->nullable()->constrained('users');
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 300)->nullable();
            $t->timestamps();
            $t->index(['warehouse_id', 'transaction_date']);
        });
        Schema::create('stock_in_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_in_id')->constrained('stock_ins')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('items');
            $t->foreignId('location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete();
            $t->unsignedInteger('quantity');
        });

        // ---------- Barang keluar ----------
        Schema::create('stock_outs', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('warehouse_id')->constrained('warehouses');
            $t->string('destination', 150);
            $t->date('transaction_date');
            $t->string('notes', 500)->nullable();
            $t->string('status', 20)->default('selesai');
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('cancelled_by')->nullable()->constrained('users');
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 300)->nullable();
            $t->timestamps();
            $t->index(['warehouse_id', 'transaction_date']);
        });
        Schema::create('stock_out_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_out_id')->constrained('stock_outs')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('items');
            $t->unsignedInteger('quantity');
        });

        // ---------- Stock opname ----------
        Schema::create('stock_opnames', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('warehouse_id')->constrained('warehouses');
            $t->date('opname_date');
            $t->string('status', 20)->default('draft'); // draft | diajukan | disetujui | ditolak
            $t->string('notes', 500)->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_notes', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('stock_opname_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('items');
            $t->integer('system_qty');
            $t->integer('physical_qty')->nullable();
            $t->integer('difference')->default(0); // fisik - sistem
            $t->string('note', 300)->nullable();
        });

        // ---------- Transfer antar gudang ----------
        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('from_warehouse_id')->constrained('warehouses');
            $t->foreignId('to_warehouse_id')->constrained('warehouses');
            $t->date('transfer_date');
            // diajukan -> dalam_perjalanan -> diterima | ditolak | dibatalkan
            $t->string('status', 20)->default('diajukan');
            $t->string('notes', 500)->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->string('approval_notes', 500)->nullable();
            $t->foreignId('received_by')->nullable()->constrained('users');
            $t->timestamp('received_at')->nullable();
            $t->string('receive_notes', 500)->nullable();
            $t->boolean('has_discrepancy')->default(false);
            $t->foreignId('cancelled_by')->nullable()->constrained('users');
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason', 300)->nullable();
            $t->timestamps();
            $t->index(['from_warehouse_id', 'status']);
            $t->index(['to_warehouse_id', 'status']);
        });
        Schema::create('stock_transfer_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('items');
            $t->unsignedInteger('quantity_sent');
            $t->unsignedInteger('quantity_received')->nullable();
        });

        // ---------- Riwayat pergerakan stok (ledger) ----------
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('items');
            $t->foreignId('warehouse_id')->constrained('warehouses');
            // in | out | cancel_in | cancel_out | opname_adjust | transfer_out | transfer_in | transfer_cancel
            $t->string('type', 20);
            $t->integer('quantity');       // bertanda (+ / -)
            $t->integer('balance_after');
            $t->string('reference_type', 40)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('reference_code', 30)->nullable();
            $t->string('notes', 500)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['warehouse_id', 'created_at']);
            $t->index(['item_id', 'created_at']);
        });

        // ---------- Log aktivitas ----------
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 50);
            $t->string('description', 500);
            $t->string('subject_type', 50)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        foreach ([
            'activity_logs', 'stock_movements', 'stock_transfer_details', 'stock_transfers',
            'stock_opname_details', 'stock_opnames', 'stock_out_details', 'stock_outs',
            'stock_in_details', 'stock_ins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
