<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cdr_call_charge_records', function (Blueprint $table) {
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

            // CRCE CDR fields, absolute positions 24–73

            $table->string('cdr_record_version', 8);
            $table->string('crce_operation', 32);
            $table->string('charge_mode', 32);
            $table->unsignedInteger('cdr_sequence_total')->nullable();

            $table->string('imsi', 32);
            $table->string('calling_msisdn', 32);
            $table->boolean('clip_suppress_number');

            $table->string('called_msisdn', 32)->nullable();
            $table->string('destination_network', 128)->nullable();
            $table->string('destination_zone', 128)->nullable();

            $table->string('traffic_type', 32);
            $table->string('apn', 64)->nullable();
            $table->unsignedInteger('rating_group')->nullable();
            $table->string('message_type_indicator', 32)->nullable();
            $table->string('bearer_type', 32)->nullable();

            $table->boolean('roaming')->nullable();
            $table->string('subscriber_location', 32)->nullable();
            $table->string('location_network', 128)->nullable();
            $table->string('location_zone', 128)->nullable();

            $table->dateTimeTz('answer_time')->nullable();

            $table->bigInteger('max_call_cost')->nullable();
            $table->bigInteger('call_duration')->nullable();
            $table->bigInteger('ticket_call_duration')->nullable();
            $table->bigInteger('charged_duration')->nullable();
            $table->bigInteger('ticket_charged_duration')->nullable();

            $table->bigInteger('number_of_segments')->nullable();
            $table->bigInteger('transferred_units')->nullable();
            $table->bigInteger('transferred_bytes')->nullable();
            $table->bigInteger('ticket_transferred_bytes')->nullable();
            $table->bigInteger('charged_bytes')->nullable();
            $table->bigInteger('ticket_charged_bytes')->nullable();

            $table->bigInteger('number_of_sms')->nullable();
            $table->bigInteger('ticket_number_of_sms')->nullable();

            $table->string('reference_number', 128);
            $table->boolean('charge_free_action');

            $table->unsignedBigInteger('tariff_id');
            $table->unsignedBigInteger('pool_id')->nullable();
            $table->unsignedBigInteger('account_descriptor_id');

            $table->string('account_reference_id', 32)->nullable();

            $table->bigInteger('account_difference');
            $table->bigInteger('charge_amount');
            $table->unsignedBigInteger('account_id')->nullable();

            $table->string('currency', 64);
            $table->bigInteger('closing_balance');
            $table->string('account_type', 32)->nullable();

            $table->string('crce_result_code', 32);
            $table->unsignedBigInteger('rating_filter_id')->nullable();
            $table->string('revenue_code', 128)->nullable();

            $table->string('transparent_data', 2024)->nullable();
            $table->json('additional_rating_info')->nullable();

            $table->timestamps();

            // Constraints and indexes

            $table->unique(['import_batch_id', 'line_number']);

            $table->index('ticket_timestamp');
            $table->index('session_creation_timestamp');
            $table->index('answer_time');

            $table->index('ticket_type_id');
            $table->index('traffic_type');

            $table->index('subscriber_id');
            $table->index('subscriber_address');
            $table->index('imsi');

            $table->index('session_id');
            $table->index('transaction_id');

            $table->index('tariff_id');
            $table->index('account_id');
            $table->index('account_descriptor_id');
            $table->index('crce_result_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cdr_call_charge_records');
    }
};
