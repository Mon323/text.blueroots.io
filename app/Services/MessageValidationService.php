<?php

namespace App\Services;

class MessageValidationService
{
    // SMS segment limits
    const GSM7_SINGLE_LIMIT = 160;
    const GSM7_MULTI_LIMIT = 153;
    const UCS2_SINGLE_LIMIT = 70;
    const UCS2_MULTI_LIMIT = 67;

    // MMS limits
    const MMS_TEXT_LIMIT = 1600;

    /**
     * Validate a message and determine type, encoding, segments
     */
    public function validateMessage(string $message, bool $hasMmsMedia = false): array
    {
        $length = mb_strlen($message);
        $encoding = $this->detectEncoding($message);
        $isUnicode = $encoding === 'UCS-2';

        // MMS with media
        if ($hasMmsMedia) {
            $valid = $length <= self::MMS_TEXT_LIMIT;

            return [
                'valid' => $valid,
                'type' => 'MMS',
                'encoding' => $encoding,
                'length' => $length,
                'limit' => self::MMS_TEXT_LIMIT,
                'segments' => 1,
                'warning' => $valid ? null : "MMS text exceeds {self::MMS_TEXT_LIMIT} character limit"
            ];
        }

        // SMS segmentation
        $segments = $this->calculateSegments($message, $isUnicode);

        return [
            'valid' => true,
            'type' => 'SMS',
            'encoding' => $encoding,
            'length' => $length,
            'segments' => $segments,
            'limit' => $isUnicode ? self::UCS2_SINGLE_LIMIT : self::GSM7_SINGLE_LIMIT,
            'warning' => null
        ];
    }

    /**
     * Detect message encoding (GSM-7 or UCS-2/Unicode)
     */
    public function detectEncoding(string $message): string
    {
        // GSM 7-bit character set
        $gsm7 = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ Æ æßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
        $gsm7Extended = "^{}\\[~]|€";

        $chars = preg_split('//u', $message, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($chars as $char) {
            if (strpos($gsm7 . $gsm7Extended, $char) === false) {
                return 'UCS-2'; // Unicode required
            }
        }

        return 'GSM-7';
    }

    /**
     * Calculate SMS segments required
     */
    public function calculateSegments(string $message, bool $isUnicode): int
    {
        $length = mb_strlen($message);

        if ($isUnicode) {
            if ($length <= self::UCS2_SINGLE_LIMIT) {
                return 1;
            }
            return (int) ceil($length / self::UCS2_MULTI_LIMIT);
        }

        // GSM-7
        if ($length <= self::GSM7_SINGLE_LIMIT) {
            return 1;
        }
        return (int) ceil($length / self::GSM7_MULTI_LIMIT);
    }

    /**
     * Truncate message to specified limit
     */
    public function truncateToLimit(string $message, bool $isMms = false): string
    {
        $limit = $isMms ? self::MMS_TEXT_LIMIT : self::GSM7_SINGLE_LIMIT;

        if (mb_strlen($message) <= $limit) {
            return $message;
        }

        return mb_substr($message, 0, $limit - 3) . '...';
    }
}
