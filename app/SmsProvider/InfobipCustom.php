<?php

namespace App\SmsProvider;

use App\Models\MessageLog;
use App\Models\DynamicGateway;
use Illuminate\Support\Facades\Log;

class InfobipCustom extends Infobip
{
    private $gateway;

    public function __construct($credentials, $gateway = null)
    {
        parent::__construct($credentials);
        $this->gateway = $gateway;
    }

    public function send()
    {
        try {
            // Check prefix compatibility if gateway is provided
            if ($this->gateway && $this->to_numbers) {
                $compatibleNumbers = [];
                $incompatibleNumbers = [];
                
                foreach ($this->to_numbers as $number) {
                    if ($this->gateway->canHandlePrefix($number)) {
                        $compatibleNumbers[] = $number;
                    } else {
                        $incompatibleNumbers[] = $number;
                        Log::warning('InfobipCustom: Number rejected due to prefix mismatch', [
                            'number' => $number,
                            'gateway_id' => $this->gateway->id,
                            'gateway_name' => $this->gateway->name,
                            'configured_prefixes' => $this->gateway->getFormattedPrefixes()
                        ]);
                    }
                }
                
                // If no compatible numbers, reject the entire send
                if (empty($compatibleNumbers)) {
                    throw new \Exception('No phone numbers match the configured prefixes for this gateway. Configured prefixes: ' . $this->gateway->getFormattedPrefixes());
                }
                
                // Log incompatible numbers for debugging
                if (!empty($incompatibleNumbers)) {
                    Log::info('InfobipCustom: Some numbers filtered out due to prefix mismatch', [
                        'total_numbers' => count($this->to_numbers),
                        'compatible_numbers' => count($compatibleNumbers),
                        'incompatible_numbers' => count($incompatibleNumbers),
                        'gateway_prefixes' => $this->gateway->getFormattedPrefixes()
                    ]);
                }
                
                // Update to_numbers to only include compatible ones
                $this->to_numbers = $compatibleNumbers;
            }
            
            // Call parent send method with filtered numbers
            return parent::send();
            
        } catch (\Exception $ex) {
            Log::error('InfobipCustom Send - Exception Caught', [
                'error_message' => $ex->getMessage(),
                'gateway_id' => $this->gateway ? $this->gateway->id : 'unknown',
                'gateway_name' => $this->gateway ? $this->gateway->name : 'unknown',
                'configured_prefixes' => $this->gateway ? $this->gateway->getFormattedPrefixes() : 'unknown',
                'to_numbers' => $this->to_numbers,
                'from_number' => $this->from_number
            ]);
            
            throw $ex;
        }
    }
    
    /**
     * Get the last Infobip message ID from the parent class
     */
    public function getMessageId()
    {
        return $this->message_id ?? null;
    }
    
    /**
     * Static method to create InfobipCustom instance with gateway
     */
    public static function createWithGateway($credentials, DynamicGateway $gateway)
    {
        return new self($credentials, $gateway);
    }
}