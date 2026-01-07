<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\DynamicGateway;
use App\Models\GatewayPrefill;
use App\Models\Number;
use App\Models\SenderId;

class CleanupInfobipGateways extends Command
{
    protected $signature = 'gateway:cleanup-infobip {--dry-run : Show what would be done without making changes}';
    protected $description = 'Remove regular Infobip gateway and configure Infobip Custom as global gateway';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->info('DRY RUN MODE - No changes will be made');
        }

        try {
            DB::beginTransaction();

            // Find existing gateways
            $infobipGateway = DynamicGateway::where('name', 'Infobip')->first();
            $infobipCustomGateway = DynamicGateway::where('name', 'Infobip Custom')->first();

            if ($infobipGateway) {
                $this->info("Found regular Infobip gateway (ID: {$infobipGateway->id})");
                
                // Check dependencies
                $numbersCount = Number::where('dynamic_gateway_id', $infobipGateway->id)->count();
                $senderIdsCount = SenderId::where('dynamic_gateway_id', $infobipGateway->id)->count();
                
                $this->info("Dependencies found: {$numbersCount} numbers, {$senderIdsCount} sender IDs");

                if ($numbersCount > 0 || $senderIdsCount > 0) {
                    if (!$infobipCustomGateway) {
                        $this->info('Creating Infobip Custom gateway to transfer dependencies...');
                        
                        if (!$dryRun) {
                            $infobipCustomGateway = new DynamicGateway();
                            $infobipCustomGateway->admin_id = $infobipGateway->admin_id ?? 1;
                            $infobipCustomGateway->name = 'Infobip Custom';
                            $infobipCustomGateway->weblink = $infobipGateway->weblink ?? json_encode(['method' => 'POST', 'url' => 'https://api.infobip.com/sms/2/text/advanced']);
                            $infobipCustomGateway->message_key = $infobipGateway->message_key ?? 'text';
                            $infobipCustomGateway->to_mobile_key = $infobipGateway->to_mobile_key ?? 'to';
                            $infobipCustomGateway->from_mobile_key = $infobipGateway->from_mobile_key ?? 'from';
                            $infobipCustomGateway->headers = $infobipGateway->headers ?? json_encode(['Authorization' => 'App {api_key}', 'Content-Type' => 'application/json']);
                            $infobipCustomGateway->others = $infobipGateway->others ?? json_encode([]);
                            $infobipCustomGateway->offdays = $infobipGateway->offdays ?? json_encode([]);
                            $infobipCustomGateway->status = $infobipGateway->status ?? 'active';
                            $infobipCustomGateway->updated_from_gateway_prefill = 'true';
                            $infobipCustomGateway->prefixes = json_encode([]);
                            $infobipCustomGateway->global_prefix = true;
                            $infobipCustomGateway->save();
                        }
                    } else {
                        $this->info("Found existing Infobip Custom gateway (ID: {$infobipCustomGateway->id})");
                    }

                    // Transfer dependencies
                    if ($numbersCount > 0) {
                        $this->info("Transferring {$numbersCount} numbers to Infobip Custom...");
                        if (!$dryRun) {
                            Number::where('dynamic_gateway_id', $infobipGateway->id)
                                ->update(['dynamic_gateway_id' => $infobipCustomGateway->id]);
                        }
                    }

                    if ($senderIdsCount > 0) {
                        $this->info("Transferring {$senderIdsCount} sender IDs to Infobip Custom...");
                        if (!$dryRun) {
                            SenderId::where('dynamic_gateway_id', $infobipGateway->id)
                                ->update(['dynamic_gateway_id' => $infobipCustomGateway->id]);
                        }
                    }
                }

                // Delete regular Infobip gateway
                $this->info('Deleting regular Infobip gateway...');
                if (!$dryRun) {
                    $infobipGateway->delete();
                }
            } else {
                $this->info('No regular Infobip gateway found');
            }

            // Configure Infobip Custom as global
            if ($infobipCustomGateway) {
                $this->info('Configuring Infobip Custom as global gateway...');
                if (!$dryRun) {
                    $infobipCustomGateway->global_prefix = true;
                    $infobipCustomGateway->prefixes = json_encode([]);
                    $infobipCustomGateway->save();
                }
            } else if (!$dryRun) {
                $this->info('Creating new Infobip Custom gateway as global...');
                $infobipCustomGateway = new DynamicGateway();
                $infobipCustomGateway->admin_id = 1;
                $infobipCustomGateway->name = 'Infobip Custom';
                $infobipCustomGateway->weblink = json_encode(['method' => 'POST', 'url' => 'https://api.infobip.com/sms/2/text/advanced']);
                $infobipCustomGateway->message_key = 'text';
                $infobipCustomGateway->to_mobile_key = 'to';
                $infobipCustomGateway->from_mobile_key = 'from';
                $infobipCustomGateway->headers = json_encode(['Authorization' => 'App {api_key}', 'Content-Type' => 'application/json']);
                $infobipCustomGateway->others = json_encode([]);
                $infobipCustomGateway->offdays = json_encode([]);
                $infobipCustomGateway->status = 'active';
                $infobipCustomGateway->updated_from_gateway_prefill = 'true';
                $infobipCustomGateway->prefixes = json_encode([]);
                $infobipCustomGateway->global_prefix = true;
                $infobipCustomGateway->save();
            }

            // Remove regular Infobip from prefills
            $infobipPrefill = GatewayPrefill::where('name', 'Infobip')->first();
            if ($infobipPrefill) {
                $this->info('Removing regular Infobip from gateway prefills...');
                if (!$dryRun) {
                    $infobipPrefill->delete();
                }
            }

            // Ensure Infobip Custom prefill exists
            $infobipCustomPrefill = GatewayPrefill::where('name', 'Infobip Custom')->first();
            if (!$infobipCustomPrefill) {
                $this->info('Adding Infobip Custom to gateway prefills...');
                if (!$dryRun) {
                    GatewayPrefill::create([
                        'name' => 'Infobip Custom',
                        'description' => 'Infobip Custom SMS Gateway with prefix support',
                        'weblink' => json_encode(['method' => 'POST', 'url' => '{infobip_url}/sms/2/text/advanced']),
                        'message_key' => 'text',
                        'to_mobile_key' => 'to',
                        'from_mobile_key' => 'from',
                        'headers' => json_encode(['Authorization' => 'App {infobip_api_key}', 'Content-Type' => 'application/json', 'Accept' => 'application/json']),
                        'others' => json_encode([]),
                        'inputs' => json_encode(['infobip_url', 'infobip_api_key']),
                    ]);
                }
            }

            if ($dryRun) {
                DB::rollback();
                $this->info('DRY RUN COMPLETE - No changes were made');
            } else {
                DB::commit();
                $this->info('Cleanup completed successfully!');
            }

            // Show final status
            $this->table(['Item', 'Count'], [
                ['Regular Infobip Gateways', DynamicGateway::where('name', 'Infobip')->count()],
                ['Infobip Custom Gateways', DynamicGateway::where('name', 'Infobip Custom')->count()],
                ['Infobip Custom is Global', DynamicGateway::where('name', 'Infobip Custom')->where('global_prefix', true)->count() > 0 ? 'Yes' : 'No'],
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            $this->error('Error during cleanup: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}