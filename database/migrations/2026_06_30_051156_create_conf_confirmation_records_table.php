<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conf_confirmation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedInteger('line_number');
            $table->longText('raw_record');

            // XDR Ticket Header fields, absolute positions 1–23

            $table->string('header_version', 8);
            $table->unsignedInteger('ticket_type_id');
            $table->boolean('success');
            $table->unsignedInteger('provider_id');

            $table->string('application', 32);
            $table->string('ticket_type', 32);
            $table->string('node_id', 64);

            $table->dateTimeTz('ticket_timestamp');
            $table->dateTimeTz('session_creation_timestamp');

            $table->string('session_id', 128);
            $table->string('transaction_id', 128)->nullable();
            $table->unsignedInteger('sequence_id')->nullable();

            $table->unsignedBigInteger('subscriber_id')->nullable();
            $table->string('subscriber_address', 32)->nullable();
            $table->string('subscriber_type', 32)->nullable();
            $table->string('subscriber_state', 32)->nullable();
            $table->string('subscriber_state_info', 128)->nullable();

            $table->unsignedInteger('language_id')->nullable();
            $table->string('charge_notification', 32)->nullable();
            $table->string('error_code', 32)->nullable();

            $table->unsignedBigInteger('group_id')->nullable();
            $table->unsignedBigInteger('billing_account_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();

            // CRCE CONF fields, absolute positions 24–59

            $table->string('conf_record_version', 8);
            $table->string('crce_operation', 32);
            $table->string('active_feature', 64)->nullable();
            $table->unsignedInteger('conf_sequence_total')->nullable();

            $table->string('bundle_code', 32)->nullable();
            $table->unsignedBigInteger('opp_id')->nullable();
            $table->string('service_type', 64)->nullable();
            $table->string('customer_care_user', 32)->nullable();

            $table->string('subscriber_language', 64);
            $table->string('imsi', 32);
            $table->string('account_status', 32);

            $table->unsignedBigInteger('tariff_id');
            $table->unsignedBigInteger('next_tariff_id')->nullable();
            $table->unsignedBigInteger('pool_id')->nullable();

            $table->bigInteger('transaction_fee');
            $table->bigInteger('old_value')->nullable();
            $table->bigInteger('new_value')->nullable();

            $table->string('currency', 64)->nullable();
            $table->bigInteger('add_amount')->nullable();
            $table->bigInteger('set_balance')->nullable();
            $table->bigInteger('closing_balance')->nullable();

            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('account_descriptor_id')->nullable();
            $table->string('account_reference_id', 32)->nullable();
            $table->string('account_type', 32)->nullable();

            $table->bigInteger('account_limit')->nullable();

            $table->string('fnf_action', 32)->nullable();
            $table->string('fnf_number', 32)->nullable();

            $table->dateTimeTz('billing_period_start_date')->nullable();
            $table->dateTimeTz('billing_period_end_date')->nullable();
            $table->dateTimeTz('subscriber_activation_date')->nullable();
            $table->dateTimeTz('subscriber_expiry_date')->nullable();

            $table->string('cost_control_limit_name', 32)->nullable();

            $table->string('crce_result_code', 32);
            $table->string('revenue_code', 128)->nullable();
            $table->string('transparent_data', 1024)->nullable();

            $table->timestamps();

            // Constraints and indexes
            $table->unique(['import_batch_id', 'line_number']);

            $table->index('ticket_timestamp');
            $table->index('session_creation_timestamp');

            $table->index('ticket_type_id');
            $table->index('subscriber_id');
            $table->index('subscriber_address');
            $table->index('imsi');

            $table->index('session_id');
            $table->index('transaction_id');

            $table->index('crce_operation');
            $table->index('service_type');
            $table->index('tariff_id');
            $table->index('account_id');
            $table->index('account_descriptor_id');
            $table->index('crce_result_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conf_confirmation_records');
    }
};
