<?php

namespace App\Imports\Xdr;

final class CdrFieldMap
{
    public const EXPECTED_FIELD_COUNT = 73;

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

            // CRCE CDR fields, positions 24–73
            24 => 'cdr_record_version',
            25 => 'crce_operation',
            26 => 'charge_mode',
            27 => 'cdr_sequence_total',
            28 => 'imsi',
            29 => 'calling_msisdn',
            30 => 'clip_suppress_number',
            31 => 'called_msisdn',
            32 => 'destination_network',
            33 => 'destination_zone',
            34 => 'traffic_type',
            35 => 'apn',
            36 => 'rating_group',
            37 => 'message_type_indicator',
            38 => 'bearer_type',
            39 => 'roaming',
            40 => 'subscriber_location',
            41 => 'location_network',
            42 => 'location_zone',
            43 => 'answer_time',
            44 => 'max_call_cost',
            45 => 'call_duration',
            46 => 'ticket_call_duration',
            47 => 'charged_duration',
            48 => 'ticket_charged_duration',
            49 => 'number_of_segments',
            50 => 'transferred_units',
            51 => 'transferred_bytes',
            52 => 'ticket_transferred_bytes',
            53 => 'charged_bytes',
            54 => 'ticket_charged_bytes',
            55 => 'number_of_sms',
            56 => 'ticket_number_of_sms',
            57 => 'reference_number',
            58 => 'charge_free_action',
            59 => 'tariff_id',
            60 => 'pool_id',
            61 => 'account_descriptor_id',
            62 => 'account_reference_id',
            63 => 'account_difference',
            64 => 'charge_amount',
            65 => 'account_id',
            66 => 'currency',
            67 => 'closing_balance',
            68 => 'account_type',
            69 => 'crce_result_code',
            70 => 'rating_filter_id',
            71 => 'revenue_code',
            72 => 'transparent_data',
            73 => 'additional_rating_info',
        ];
    }

    public static function booleanColumns(): array
    {
        return [
            'success',
            'clip_suppress_number',
            'roaming',
            'charge_free_action',
        ];
    }

    public static function integerColumns(): array
    {
        return [
            'ticket_type_id',
            'provider_id',
            'sequence_id',
            'language_id',
            'cdr_sequence_total',
            'rating_group',
        ];
    }

    public static function bigIntegerColumns(): array
    {
        return [
            'subscriber_id',
            'group_id',
            'billing_account_id',
            'customer_id',
            'max_call_cost',
            'call_duration',
            'ticket_call_duration',
            'charged_duration',
            'ticket_charged_duration',
            'number_of_segments',
            'transferred_units',
            'transferred_bytes',
            'ticket_transferred_bytes',
            'charged_bytes',
            'ticket_charged_bytes',
            'number_of_sms',
            'ticket_number_of_sms',
            'tariff_id',
            'pool_id',
            'account_descriptor_id',
            'account_difference',
            'charge_amount',
            'account_id',
            'closing_balance',
            'rating_filter_id',
        ];
    }

    public static function timestampColumns(): array
    {
        return [
            'ticket_timestamp',
            'session_creation_timestamp',
            'answer_time',
        ];
    }

    public static function jsonColumns(): array
    {
        return [
            'additional_rating_info',
        ];
    }
}
