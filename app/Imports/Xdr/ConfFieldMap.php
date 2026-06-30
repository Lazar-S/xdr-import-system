<?php

namespace App\Imports\Xdr;

final class ConfFieldMap
{
    public const EXPECTED_FIELD_COUNT = 59;

    /**
     * Maps 1-based source field positions to local database column names.
     */
    public static function columns(): array
    {
        return [
            // XDR Ticket Header, positions 1–23
            1 => 'header_version',
            2 => 'ticket_type_id',
            3 => 'success',
            4 => 'provider_id',
            5 => 'application',
            6 => 'ticket_type',
            7 => 'node_id',
            8 => 'ticket_timestamp',
            9 => 'session_creation_timestamp',
            10 => 'session_id',
            11 => 'transaction_id',
            12 => 'sequence_id',
            13 => 'subscriber_id',
            14 => 'subscriber_address',
            15 => 'subscriber_type',
            16 => 'subscriber_state',
            17 => 'subscriber_state_info',
            18 => 'language_id',
            19 => 'charge_notification',
            20 => 'error_code',
            21 => 'group_id',
            22 => 'billing_account_id',
            23 => 'customer_id',

            // CRCE CONF fields, positions 24–59
            24 => 'conf_record_version',
            25 => 'crce_operation',
            26 => 'active_feature',
            27 => 'conf_sequence_total',
            28 => 'bundle_code',
            29 => 'opp_id',
            30 => 'service_type',
            31 => 'customer_care_user',
            32 => 'subscriber_language',
            33 => 'imsi',
            34 => 'account_status',
            35 => 'tariff_id',
            36 => 'next_tariff_id',
            37 => 'pool_id',
            38 => 'transaction_fee',
            39 => 'old_value',
            40 => 'new_value',
            41 => 'currency',
            42 => 'add_amount',
            43 => 'set_balance',
            44 => 'closing_balance',
            45 => 'account_id',
            46 => 'account_descriptor_id',
            47 => 'account_reference_id',
            48 => 'account_type',
            49 => 'account_limit',
            50 => 'fnf_action',
            51 => 'fnf_number',
            52 => 'billing_period_start_date',
            53 => 'billing_period_end_date',
            54 => 'subscriber_activation_date',
            55 => 'subscriber_expiry_date',
            56 => 'cost_control_limit_name',
            57 => 'crce_result_code',
            58 => 'revenue_code',
            59 => 'transparent_data',
        ];
    }

    public static function booleanColumns(): array
    {
        return [
            'success',
        ];
    }

    public static function integerColumns(): array
    {
        return [
            'ticket_type_id',
            'provider_id',
            'sequence_id',
            'language_id',
            'conf_sequence_total',
        ];
    }

    public static function bigIntegerColumns(): array
    {
        return [
            'subscriber_id',
            'group_id',
            'billing_account_id',
            'customer_id',
            'opp_id',
            'tariff_id',
            'next_tariff_id',
            'pool_id',
            'transaction_fee',
            'old_value',
            'new_value',
            'add_amount',
            'set_balance',
            'closing_balance',
            'account_id',
            'account_descriptor_id',
            'account_limit',
        ];
    }

    public static function timestampColumns(): array
    {
        return [
            'ticket_timestamp',
            'session_creation_timestamp',
            'billing_period_start_date',
            'billing_period_end_date',
            'subscriber_activation_date',
            'subscriber_expiry_date',
        ];
    }
}
