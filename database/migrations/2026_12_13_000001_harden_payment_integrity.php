<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: no rows are changed or removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // MySQL/MariaDB gave these columns an implicit ON UPDATE CURRENT_TIMESTAMP, so editing
        // a payment or bill row silently moved it to today's date.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE collection_summaries MODIFY collection_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
            DB::statement('ALTER TABLE payment_summaries MODIFY summary_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }

        // Locked counter for CollectionSummary::nextInvoiceNumber().
        Schema::create('invoice_sequences', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->unsignedBigInteger('value');
        });
        DB::table('invoice_sequences')->insert([
            'name' => 'collection',
            'value' => max(100000, (int) DB::table('collection_summaries')->max('invoice_no')),
        ]);

        // What we asked a gateway to charge, so a callback is matched to a customer and an
        // amount we recorded, never to values supplied in the callback itself.
        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('gateway_reference')->nullable()->index();
            $table->foreignId('customer_id')->constrained('customers_infos')->cascadeOnDelete();
            $table->string('gateway');
            $table->string('source')->default('portal');
            $table->decimal('amount', 11, 2);
            $table->string('status')->default('pending')->index();
            $table->string('transaction_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::table('billing_infos', function (Blueprint $table) {
            $table->date('last_rollover_month')->nullable();
        });

        $this->uniqueUnlessDuplicated('collection_summaries', ['transaction_id'], 'collection_summaries_transaction_id_unique');
        $this->uniqueUnlessDuplicated('payment_summaries', ['customer_payment_unique_id', 'summary_date'], 'payment_summaries_customer_month_unique');

        Schema::table('collection_summaries', function (Blueprint $table) {
            $table->index(['customer_collection_unique_id', 'collection_date'], 'collection_summaries_customer_date_index');
            $table->index('collection_date', 'collection_summaries_date_index');
        });
        Schema::table('customers_infos', function (Blueprint $table) {
            $table->index('status', 'customers_infos_status_index');
            $table->index('mobile', 'customers_infos_mobile_index');
        });
    }

    /**
     * An installation that already holds duplicates must still be able to upgrade; its
     * duplicates need a person to reconcile them, so report and carry on.
     */
    private function uniqueUnlessDuplicated(string $table, array $columns, string $name): void
    {
        $query = DB::table($table)->select($columns)->groupBy($columns)->havingRaw('COUNT(*) > 1');
        foreach ($columns as $column) {
            $query->whereNotNull($column);
        }

        if ($query->exists()) {
            Log::warning("Unique index {$name} was not created: {$table} already contains duplicates on ".implode(', ', $columns).'. Reconcile them and add the index.');
            Schema::table($table, fn (Blueprint $t) => $t->index($columns, str_replace('_unique', '_index', $name)));

            return;
        }

        Schema::table($table, fn (Blueprint $t) => $t->unique($columns, $name));
    }

    public function down(): void
    {
        Schema::table('customers_infos', function (Blueprint $table) {
            $table->dropIndex('customers_infos_status_index');
            $table->dropIndex('customers_infos_mobile_index');
        });
        Schema::table('collection_summaries', function (Blueprint $table) {
            $table->dropIndex('collection_summaries_customer_date_index');
            $table->dropIndex('collection_summaries_date_index');
        });
        foreach ([
            'collection_summaries' => 'collection_summaries_transaction_id',
            'payment_summaries' => 'payment_summaries_customer_month',
        ] as $table => $prefix) {
            foreach (Schema::getIndexes($table) as $index) {
                if (in_array($index['name'], [$prefix.'_unique', $prefix.'_index'], true)) {
                    Schema::table($table, fn (Blueprint $t) => $index['unique'] ? $t->dropUnique($index['name']) : $t->dropIndex($index['name']));
                }
            }
        }
        Schema::table('billing_infos', fn (Blueprint $table) => $table->dropColumn('last_rollover_month'));
        Schema::dropIfExists('payment_intents');
        Schema::dropIfExists('invoice_sequences');
    }
};
