<?php

namespace App\Services;

use App\Models\SenderId;
use App\Models\Number;
use App\Models\CustomerNumber;
use Illuminate\Support\Facades\Log;

class NumberSyncService
{
    /**
     * Automatically create or update Number and CustomerNumber entries
     * when a SenderId is assigned to a customer
     */
    public function syncNumberFromSenderId(SenderId $senderId): void
    {
        try {
            // Only sync when sender ID is approved and has a customer
            if ($senderId->status !== 'approved' || !$senderId->customer_id) {
                return;
            }

            $senderNumber = $senderId->sender_id;
            $customerId = $senderId->customer_id;

            // Check if Number record exists for this sender ID
            $number = Number::where('number', $senderNumber)->first();

            if (!$number) {
                // Create new Number record
                $number = new Number();
                $number->number = $senderNumber;
                $number->admin_id = $customerId;
                $number->sms_capability = 'yes';
                $number->mms_capability = 'yes';
                $number->voice_capability = 'no';
                $number->whatsapp_capability = 'no';
                $number->status = 'active';
                $number->is_default = 'yes';
                $number->dynamic_gateway_id = $senderId->dynamic_gateway_id;
                $number->obj = json_encode(['gateway_id' => $senderId->dynamic_gateway_id, 'type' => 'sms']);
                $number->sell_price = 0.05; // Default price
                $number->save();

                Log::info('NumberSyncService: Created Number record for sender ID', [
                    'number' => $senderNumber,
                    'customer_id' => $customerId
                ]);
            } else {
                // Update existing Number record to assign to customer
                $number->admin_id = $customerId;
                $number->status = 'active';
                $number->dynamic_gateway_id = $senderId->dynamic_gateway_id;
                $number->save();

                Log::info('NumberSyncService: Updated Number record for sender ID', [
                    'number' => $senderNumber,
                    'customer_id' => $customerId
                ]);
            }

            // Check if CustomerNumber record exists
            $customerNumber = CustomerNumber::where('customer_id', $customerId)
                ->where('number', $senderNumber)
                ->first();

            if (!$customerNumber) {
                // Create CustomerNumber record
                $customerNumber = new CustomerNumber();
                $customerNumber->customer_id = $customerId;
                $customerNumber->number_id = $number->id;
                $customerNumber->number = $senderNumber;
                $customerNumber->expire_date = $senderId->expire_date;
                $customerNumber->sms_capability = 'yes';
                $customerNumber->mms_capability = 'yes';
                $customerNumber->voice_capability = 'no';
                $customerNumber->whatsapp_capability = 'no';
                $customerNumber->dynamic_gateway_id = $senderId->dynamic_gateway_id;
                $customerNumber->is_default = 'yes';
                $customerNumber->cost = 0.05; // Default cost
                $customerNumber->save();

                Log::info('NumberSyncService: Created CustomerNumber record for sender ID', [
                    'number' => $senderNumber,
                    'customer_id' => $customerId
                ]);
            } else {
                // Update existing CustomerNumber record
                $customerNumber->expire_date = $senderId->expire_date;
                $customerNumber->dynamic_gateway_id = $senderId->dynamic_gateway_id;
                $customerNumber->save();

                Log::info('NumberSyncService: Updated CustomerNumber record for sender ID', [
                    'number' => $senderNumber,
                    'customer_id' => $customerId
                ]);
            }

        } catch (\Exception $e) {
            Log::error('NumberSyncService: Failed to sync number from sender ID', [
                'sender_id' => $senderId->sender_id,
                'customer_id' => $senderId->customer_id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove Number and CustomerNumber entries when SenderId is removed or rejected
     */
    public function removeSyncedNumber(SenderId $senderId): void
    {
        try {
            $senderNumber = $senderId->sender_id;
            $customerId = $senderId->customer_id;

            // Remove CustomerNumber record
            CustomerNumber::where('customer_id', $customerId)
                ->where('number', $senderNumber)
                ->delete();

            // Only remove Number record if it was created specifically for this customer
            $number = Number::where('number', $senderNumber)
                ->where('admin_id', $customerId)
                ->first();

            if ($number) {
                $number->delete();
            }

            Log::info('NumberSyncService: Removed synced number records', [
                'number' => $senderNumber,
                'customer_id' => $customerId
            ]);

        } catch (\Exception $e) {
            Log::error('NumberSyncService: Failed to remove synced number', [
                'sender_id' => $senderId->sender_id,
                'customer_id' => $senderId->customer_id,
                'error' => $e->getMessage()
            ]);
        }
    }
}