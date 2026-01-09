<?php

namespace App\Services;

/**
 * SMS Segment Calculator Service
 *
 * Calculates SMS message segments based on encoding (GSM-7 or UCS-2/Unicode)
 * and provides accurate character counting for billing purposes.
 *
 * @version 2.3.0
 * @package App\Services
 */
class SmsSegmentCalculator
{
    /**
     * Get GSM-7 Basic Character Set
     * Standard 128 characters that fit in 7-bit encoding
     *
     * @return string
     */
    private static function getGSM7Basic(): string
    {
        return "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ\x1BÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    }

    /**
     * Get GSM-7 Extended Character Set
     * These characters require escape sequence (count as 2 characters)
     *
     * @return string
     */
    private static function getGSM7Extended(): string
    {
        return "^{}\\[~]|€";
    }

    /**
     * Single message limits
     */
    const GSM7_SINGLE_LIMIT = 160;
    const UCS2_SINGLE_LIMIT = 70;

    /**
     * Multi-part message limits (reduced due to UDH header)
     */
    const GSM7_MULTI_LIMIT = 153;
    const UCS2_MULTI_LIMIT = 67;

    /**
     * Calculate message segments and encoding information
     *
     * @param string $message The SMS message to analyze
     * @param float|null $costPerSegment Optional cost per segment for billing
     * @return array {
     *     segments: int - Number of message segments
     *     encoding: string - GSM-7 or UCS-2
     *     length: int - Character count (accounting for extended chars)
     *     per_segment: int - Characters per segment for this encoding
     *     remaining: int - Characters remaining in current segment
     *     cost: float|null - Total cost if costPerSegment provided
     * }
     */
    public function calculate(string $message, ?float $costPerSegment = null): array
    {
        if (empty($message)) {
            return [
                'segments' => 0,
                'encoding' => 'GSM-7',
                'length' => 0,
                'per_segment' => self::GSM7_SINGLE_LIMIT,
                'remaining' => self::GSM7_SINGLE_LIMIT,
                'cost' => 0,
            ];
        }

        $encoding = $this->getEncoding($message);
        $length = $this->getMessageLength($message, $encoding);

        if ($encoding === 'GSM-7') {
            $singleLimit = self::GSM7_SINGLE_LIMIT;
            $multiLimit = self::GSM7_MULTI_LIMIT;
        } else {
            $singleLimit = self::UCS2_SINGLE_LIMIT;
            $multiLimit = self::UCS2_MULTI_LIMIT;
        }

        // Calculate segments
        if ($length <= $singleLimit) {
            $segments = 1;
            $perSegment = $singleLimit;
            $remaining = $singleLimit - $length;
        } else {
            $segments = (int)ceil($length / $multiLimit);
            $perSegment = $multiLimit;
            $remaining = ($segments * $multiLimit) - $length;
        }

        $result = [
            'segments' => $segments,
            'encoding' => $encoding,
            'length' => $length,
            'per_segment' => $perSegment,
            'remaining' => $remaining,
        ];

        if ($costPerSegment !== null) {
            $result['cost'] = round($segments * $costPerSegment, 2);
        }

        return $result;
    }

    /**
     * Detect message encoding
     *
     * @param string $message
     * @return string 'GSM-7' or 'UCS-2'
     */
    public function getEncoding(string $message): string
    {
        $length = mb_strlen($message, 'UTF-8');

        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($message, $i, 1, 'UTF-8');

            // Check if character is in GSM-7 basic or extended set
            if (!$this->isGsm7Character($char)) {
                return 'UCS-2';
            }
        }

        return 'GSM-7';
    }

    /**
     * Get message length accounting for extended characters
     *
     * @param string $message
     * @param string $encoding
     * @return int
     */
    protected function getMessageLength(string $message, string $encoding): int
    {
        if ($encoding === 'UCS-2') {
            return mb_strlen($message, 'UTF-8');
        }

        // For GSM-7, count extended characters as 2
        $length = 0;
        $messageLength = mb_strlen($message, 'UTF-8');

        for ($i = 0; $i < $messageLength; $i++) {
            $char = mb_substr($message, $i, 1, 'UTF-8');

            if ($this->isGsm7ExtendedCharacter($char)) {
                $length += 2; // Extended characters take 2 characters (escape + char)
            } else {
                $length += 1;
            }
        }

        return $length;
    }

    /**
     * Check if character is valid in GSM-7 encoding
     *
     * @param string $char Single character
     * @return bool
     */
    protected function isGsm7Character(string $char): bool
    {
        return $this->isGsm7BasicCharacter($char) || $this->isGsm7ExtendedCharacter($char);
    }

    /**
     * Check if character is in GSM-7 basic set
     *
     * @param string $char Single character
     * @return bool
     */
    protected function isGsm7BasicCharacter(string $char): bool
    {
        return mb_strpos(self::getGSM7Basic(), $char, 0, 'UTF-8') !== false;
    }

    /**
     * Check if character is in GSM-7 extended set
     *
     * @param string $char Single character
     * @return bool
     */
    protected function isGsm7ExtendedCharacter(string $char): bool
    {
        return mb_strpos(self::getGSM7Extended(), $char, 0, 'UTF-8') !== false;
    }

    /**
     * Get segment size for encoding
     *
     * @param string $encoding 'GSM-7' or 'UCS-2'
     * @param bool $isMultipart Whether this is a multi-part message
     * @return int Characters per segment
     */
    public function getSegmentSize(string $encoding, bool $isMultipart = false): int
    {
        if ($encoding === 'GSM-7') {
            return $isMultipart ? self::GSM7_MULTI_LIMIT : self::GSM7_SINGLE_LIMIT;
        }

        return $isMultipart ? self::UCS2_MULTI_LIMIT : self::UCS2_SINGLE_LIMIT;
    }

    /**
     * Calculate total segments for a given message
     *
     * @param string $message
     * @return int Number of segments
     */
    public function getTotalSegments(string $message): int
    {
        $result = $this->calculate($message);
        return $result['segments'];
    }
}
