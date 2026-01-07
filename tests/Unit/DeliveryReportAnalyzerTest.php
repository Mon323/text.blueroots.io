<?php

namespace Tests\Unit;

use App\Services\DeliveryReportAnalyzer;
use Tests\TestCase;

class DeliveryReportAnalyzerTest extends TestCase
{
    private DeliveryReportAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyzer = new DeliveryReportAnalyzer();
    }

    /** @test */
    public function detects_landline_from_infobip_error_code()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => [
                        'groupId' => 5,
                        'groupName' => 'REJECTED',
                        'id' => 27,
                        'name' => 'REJECTED_NETWORK',
                        'description' => 'Message rejected by network',
                    ],
                    'error' => [
                        'groupId' => 1,
                        'groupName' => 'HANDSET_ERRORS',
                        'id' => 27,
                        'name' => 'EC_LANDLINE_NOT_SUPPORTED',
                        'description' => 'Destination is a landline',
                        'permanent' => true,
                    ],
                    'to' => '18175551234',
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertEquals('LANDLINE', $result['phone_type']);
        $this->assertTrue($result['should_block']);
        $this->assertEquals('EC_LANDLINE_NOT_SUPPORTED', $result['error_code']);
        $this->assertEquals('18175551234', $result['phone_number']);
    }

    /** @test */
    public function detects_invalid_number_from_infobip_error()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => [
                        'groupId' => 5,
                        'groupName' => 'REJECTED',
                        'id' => 27,
                        'name' => 'REJECTED_DESTINATION',
                        'description' => 'Invalid destination',
                    ],
                    'error' => [
                        'groupId' => 0,
                        'groupName' => 'OK',
                        'id' => 4,
                        'name' => 'EC_INVALID_DESTINATION_ADDRESS',
                        'description' => 'Invalid destination address',
                        'permanent' => true,
                    ],
                    'to' => '11111111111',
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertEquals('INVALID', $result['phone_type']);
        $this->assertTrue($result['should_block']);
        $this->assertEquals('EC_INVALID_DESTINATION_ADDRESS', $result['error_code']);
    }

    /** @test */
    public function detects_voip_number_from_infobip_error()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => [
                        'groupId' => 5,
                        'groupName' => 'REJECTED',
                        'id' => 27,
                        'name' => 'REJECTED_NETWORK',
                    ],
                    'error' => [
                        'groupId' => 1,
                        'groupName' => 'HANDSET_ERRORS',
                        'id' => 50,
                        'name' => 'EC_VOIP_NOT_SUPPORTED',
                        'description' => 'VOIP number not supported',
                        'permanent' => true,
                    ],
                    'to' => '18175559999',
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertEquals('VOIP', $result['phone_type']);
        $this->assertTrue($result['should_block']);
        $this->assertEquals('EC_VOIP_NOT_SUPPORTED', $result['error_code']);
    }

    /** @test */
    public function marks_successful_delivery_as_mobile()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => [
                        'groupId' => 3,
                        'groupName' => 'DELIVERED',
                        'id' => 5,
                        'name' => 'DELIVERED_TO_HANDSET',
                        'description' => 'Message delivered to handset',
                    ],
                    'to' => '18175551234',
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertEquals('MOBILE', $result['phone_type']);
        $this->assertFalse($result['should_block']);
        $this->assertNull($result['error_code']);
        $this->assertTrue($result['success']);
    }

    /** @test */
    public function handles_temporary_errors_without_blocking()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => [
                        'groupId' => 2,
                        'groupName' => 'PENDING',
                        'id' => 26,
                        'name' => 'PENDING_WAITING_DELIVERY',
                        'description' => 'Message sent, waiting for delivery report',
                    ],
                    'error' => [
                        'groupId' => 1,
                        'groupName' => 'HANDSET_ERRORS',
                        'id' => 402,
                        'name' => 'EC_ABSENT_SUBSCRIBER',
                        'description' => 'Absent subscriber',
                        'permanent' => false, // Temporary error
                    ],
                    'to' => '18175551234',
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertEquals('MOBILE', $result['phone_type']); // Assume mobile with temp error
        $this->assertFalse($result['should_block']); // Don't block on temporary errors
        $this->assertEquals('EC_ABSENT_SUBSCRIBER', $result['error_code']);
    }

    /** @test */
    public function handles_empty_delivery_report()
    {
        $deliveryReport = ['results' => []];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertNull($result['phone_type']);
        $this->assertFalse($result['should_block']);
        $this->assertNull($result['error_code']);
    }

    /** @test */
    public function extracts_all_relevant_metadata()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => [
                        'groupId' => 5,
                        'groupName' => 'REJECTED',
                        'id' => 27,
                        'name' => 'REJECTED_NETWORK',
                        'description' => 'Message rejected by network',
                    ],
                    'error' => [
                        'groupId' => 1,
                        'groupName' => 'HANDSET_ERRORS',
                        'id' => 27,
                        'name' => 'EC_LANDLINE_NOT_SUPPORTED',
                        'description' => 'Destination is a landline',
                        'permanent' => true,
                    ],
                    'to' => '18175551234',
                    'messageId' => 'abc123xyz',
                    'price' => [
                        'pricePerMessage' => 0.05,
                        'currency' => 'USD',
                    ],
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        $this->assertEquals('18175551234', $result['phone_number']);
        $this->assertEquals('abc123xyz', $result['message_id']);
        $this->assertEquals('Destination is a landline', $result['error_message']);
        $this->assertArrayHasKey('status_description', $result);
    }

    /** @test */
    public function handles_multiple_results_returns_first()
    {
        $deliveryReport = [
            'results' => [
                [
                    'status' => ['groupId' => 5, 'groupName' => 'REJECTED'],
                    'error' => ['name' => 'EC_LANDLINE_NOT_SUPPORTED', 'permanent' => true],
                    'to' => '18175551111',
                ],
                [
                    'status' => ['groupId' => 3, 'groupName' => 'DELIVERED'],
                    'to' => '18175552222',
                ],
            ],
        ];

        $result = $this->analyzer->analyze($deliveryReport);

        // Should process first result
        $this->assertEquals('18175551111', $result['phone_number']);
        $this->assertEquals('LANDLINE', $result['phone_type']);
    }
}
