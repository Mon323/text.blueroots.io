<?php

namespace App\Services;

class DeliveryReportAnalyzer
{
    /**
     * Error codes that indicate landline numbers
     */
    const LANDLINE_ERROR_CODES = [
        'EC_LANDLINE_NOT_SUPPORTED',
        'EC_FIXED_LINE_NUMBER',
    ];

    /**
     * Error codes that indicate invalid/non-existent numbers
     */
    const INVALID_ERROR_CODES = [
        'EC_INVALID_DESTINATION_ADDRESS',
        'EC_UNIDENTIFIED_SUBSCRIBER',
        'EC_NUMBER_PORTABILITY_STATUS',
        'EC_NO_ROUTE_TO_DESTINATION',
    ];

    /**
     * Error codes that indicate VOIP numbers
     */
    const VOIP_ERROR_CODES = [
        'EC_VOIP_NOT_SUPPORTED',
    ];

    /**
     * Status groups that indicate successful delivery
     */
    const SUCCESS_STATUS_GROUPS = [
        'DELIVERED',
    ];

    /**
     * Analyze Infobip delivery report webhook payload
     *
     * @param array $deliveryReport The webhook payload from Infobip
     * @return array Analysis result with phone type, blocking recommendation, etc.
     */
    public function analyze(array $deliveryReport): array
    {
        // Initialize default result
        $result = [
            'phone_type' => null,
            'should_block' => false,
            'error_code' => null,
            'error_message' => null,
            'phone_number' => null,
            'message_id' => null,
            'success' => false,
            'status_description' => null,
        ];

        // Check if results array exists and is not empty
        if (!isset($deliveryReport['results']) || empty($deliveryReport['results'])) {
            return $result;
        }

        // Process first result (most common case)
        $firstResult = $deliveryReport['results'][0];

        // Extract basic info
        $result['phone_number'] = $firstResult['to'] ?? null;
        $result['message_id'] = $firstResult['messageId'] ?? null;

        // Extract status information
        $statusGroup = $firstResult['status']['groupName'] ?? null;
        $result['status_description'] = $firstResult['status']['description'] ?? null;

        // Check if delivery was successful
        if (in_array($statusGroup, self::SUCCESS_STATUS_GROUPS)) {
            $result['phone_type'] = 'MOBILE';
            $result['success'] = true;
            return $result;
        }

        // Extract error information if present
        $errorCode = $firstResult['error']['name'] ?? null;
        $errorMessage = $firstResult['error']['description'] ?? null;
        $isPermanentError = $firstResult['error']['permanent'] ?? false;

        $result['error_code'] = $errorCode;
        $result['error_message'] = $errorMessage;

        // Analyze error code to determine phone type
        if ($errorCode) {
            if (in_array($errorCode, self::LANDLINE_ERROR_CODES)) {
                $result['phone_type'] = 'LANDLINE';
                $result['should_block'] = $isPermanentError;
            } elseif (in_array($errorCode, self::INVALID_ERROR_CODES)) {
                $result['phone_type'] = 'INVALID';
                $result['should_block'] = $isPermanentError;
            } elseif (in_array($errorCode, self::VOIP_ERROR_CODES)) {
                $result['phone_type'] = 'VOIP';
                $result['should_block'] = $isPermanentError;
            } else {
                // Unknown error code - assume mobile with temporary issue
                $result['phone_type'] = 'MOBILE';
                $result['should_block'] = false; // Don't block on unknown/temporary errors
            }
        }

        return $result;
    }

    /**
     * Check if an error code indicates a permanent failure
     *
     * @param string $errorCode
     * @return bool
     */
    public function isPermanentError(string $errorCode): bool
    {
        return in_array($errorCode, array_merge(
            self::LANDLINE_ERROR_CODES,
            self::INVALID_ERROR_CODES,
            self::VOIP_ERROR_CODES
        ));
    }

    /**
     * Get human-readable description of phone type
     *
     * @param string $phoneType
     * @return string
     */
    public function getPhoneTypeDescription(string $phoneType): string
    {
        return match ($phoneType) {
            'LANDLINE' => 'Landline number - cannot receive SMS',
            'INVALID' => 'Invalid or non-existent number',
            'VOIP' => 'VOIP number - may not support SMS',
            'MOBILE' => 'Mobile number - SMS capable',
            default => 'Unknown phone type',
        };
    }
}
