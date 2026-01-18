# Database Models

## Overview

The application has **86 Eloquent models** organized by domain.

## Core Models

### Customer & Authentication

| Model | Table | Description |
|-------|-------|-------------|
| `Customer` | customers | Multi-tenant customer accounts |
| `User` | users | Admin users |
| `CustomerSettings` | customer_settings | Per-customer configuration |
| `CustomerPlan` | customer_plans | Subscription assignments |
| `AuthorizationToken` | authorization_tokens | API tokens |

### Campaigns & Messaging

| Model | Table | Description |
|-------|-------|-------------|
| `Campaign` | campaigns | SMS/MMS campaign definitions |
| `DLTCampaign` | dlt_campaigns | DLT template campaigns |
| `Message` | messages | Individual message records |
| `MessageLog` | message_logs | Delivery logs & status |
| `SmsQueue` | sms_queues | Queue items for processing |
| `Draft` | drafts | Saved message drafts |

### Contacts

| Model | Table | Description |
|-------|-------|-------------|
| `Contact` | contacts | Individual contacts |
| `ContactGroup` | contact_groups | Contact groupings |
| `Group` | groups | Group definitions |
| `FlagContact` | flag_contacts | Flagged/special contacts |
| `TrashContact` | trash_contacts | Deleted contacts |
| `OptOutNumber` | opt_out_numbers | Unsubscribed numbers |

### Two-Way Messaging

| Model | Table | Description |
|-------|-------|-------------|
| `InboundMessage` | inbound_messages | Received SMS/MMS |
| `ConversationThread` | conversation_threads | Unified conversations |
| `ChatResponse` | chat_responses | Chat interface responses |

### Phone Numbers

| Model | Table | Description |
|-------|-------|-------------|
| `Number` | numbers | Available phone numbers |
| `CustomerNumber` | customer_numbers | Customer-assigned numbers |
| `InfobipNumber` | infobip_numbers | Infobip provisioned numbers |
| `SenderId` | sender_ids | Sender ID registrations |
| `SenderIdDetail` | sender_id_details | Sender ID metadata |

### Keywords & Auto-Reply

| Model | Table | Description |
|-------|-------|-------------|
| `Keyword` | keywords | Keyword definitions |
| `KeywordGroup` | keyword_groups | Keyword groupings |
| `KeywordContact` | keyword_contacts | Keyword-contact links |
| `KeywordText` | keyword_texts | Keyword response texts |
| `Responder` | responders | Auto-responder configs |
| `ResponderDetail` | responder_details | Responder rules |
| `ResponseScript` | response_scripts | Response templates |
| `ResponseGroup` | response_groups | Response groupings |

### Billing & Transactions

| Model | Table | Description |
|-------|-------|-------------|
| `Plan` | plans | Subscription plans |
| `Invoice` | invoices | Customer invoices |
| `Transactions` | transactions | Payment records |
| `Wallet` | wallets | Customer balance |
| `TopUpRequest` | top_up_requests | Balance top-up requests |
| `BillingRequest` | billing_requests | Billing inquiries |
| `Expense` | expenses | System expenses |

### Workflows

| Model | Table | Description |
|-------|-------|-------------|
| `WorkFlow` | workflows | Automation workflows |
| `WorkFlowDetail` | workflow_details | Workflow steps |
| `WorkFlowSetting` | workflow_settings | Workflow configuration |
| `WorkFlowChat` | workflow_chats | Workflow chat integration |

### Administration

| Model | Table | Description |
|-------|-------|-------------|
| `Settings` | settings | Global settings |
| `Server` | servers | Server configurations |
| `Coverage` | coverages | Geographic coverage |
| `Domain` | domains | Custom domains |
| `Notice` | notices | System notices |
| `FAQ` | faqs | FAQ entries |
| `Page` | pages | CMS pages |

### Monitoring & Analytics

| Model | Table | Description |
|-------|-------|-------------|
| `Report` | reports | Generated reports |
| `MessageReport` | message_reports | Message analytics |
| `UserAnalytics` | user_analytics | User activity tracking |
| `SystemHealthMetric` | system_health_metrics | System monitoring |
| `PerformanceBenchmark` | performance_benchmarks | Performance data |
| `OptimizationRecommendation` | optimization_recommendations | System suggestions |

### Support

| Model | Table | Description |
|-------|-------|-------------|
| `Ticket` | tickets | Support tickets |
| `TicketDescription` | ticket_descriptions | Ticket details |

### Templates

| Model | Table | Description |
|-------|-------|-------------|
| `SmsTemplate` | sms_templates | Message templates |
| `DLTTemplate` | dlt_templates | DLT registered templates |
| `DynamicTemplate` | dynamic_templates | Dynamic content templates |
| `EmailTemplate` | email_templates | Email templates |

## Key Relationships

### Customer Relationships
```php
Customer hasMany Campaign
Customer hasMany Contact
Customer hasMany ContactGroup
Customer hasMany Number (through CustomerNumber)
Customer hasOne CustomerSettings
Customer hasOne CustomerPlan
Customer hasMany Transactions
```

### Campaign Relationships
```php
Campaign belongsTo Customer
Campaign hasMany Message
Campaign hasMany MessageLog
Campaign hasMany SmsQueue
Campaign belongsTo ContactGroup
```

### Contact Relationships
```php
Contact belongsTo Customer
Contact belongsTo ContactGroup
Contact hasMany MessageLog
Contact hasMany ConversationThread
```

### Message Flow Relationships
```php
SmsQueue belongsTo Campaign
SmsQueue belongsTo Customer
MessageLog belongsTo Campaign
MessageLog belongsTo Contact
InboundMessage belongsTo Customer
InboundMessage hasOne ConversationThread
```

## Database Indexes

### Performance Indexes
```sql
-- sms_queues (high-traffic table)
INDEX idx_status_created (status, created_at)
INDEX idx_customer_status (customer_id, status)
INDEX idx_campaign_status (campaign_id, status)

-- message_logs
INDEX idx_customer_created (customer_id, created_at)
INDEX idx_campaign_status (campaign_id, status)
INDEX idx_phone_created (to, created_at)

-- contacts
INDEX idx_customer_group (customer_id, contact_group_id)
INDEX idx_phone (phone)
```

## Soft Deletes

Models with soft deletes (`deleted_at` column):
- Contact
- ContactGroup
- Campaign
- Customer
- Number
- Keyword

## Additional Models

### System & Configuration

| Model | Table | Description |
|-------|-------|-------------|
| `AlertConfiguration` | alert_configurations | Alert settings |
| `AlertHistory` | alert_history | Alert log entries |
| `AssignStaffContact` | assign_staff_contacts | Staff-contact assignments |
| `BecameReseller` | became_resellers | Reseller applications |
| `DbBackup` | db_backups | Database backup records |
| `DynamicGateway` | dynamic_gateways | Dynamic gateway configs |
| `Exception` | exceptions | Error log entries |
| `GatewayPrefill` | gateway_prefills | Gateway default values |
| `VerifyAdmin` | verify_admins | Admin verification tokens |
| `VerifyCustomer` | verify_customers | Customer verification tokens |

### Campaign Extensions

| Model | Table | Description |
|-------|-------|-------------|
| `CampaignStaff` | campaign_staffs | Campaign staff assignments |
| `FromGroup` | from_groups | Sender number groups |
| `FromGroupNumber` | from_group_numbers | Numbers in sender groups |
| `SentFail` | sent_fails | Failed send records |
| `ShortLink` | short_links | Shortened URLs |
| `ShortLinkOverView` | short_link_overviews | Link click analytics |

### Communication Channels

| Model | Table | Description |
|-------|-------|-------------|
| `UserMessage` | user_messages | Internal user messages |
| `Label` | labels | Contact/conversation labels |
| `Subscribe` | subscribes | Newsletter subscriptions |
| `NumberRequest` | number_requests | Phone number requests |
| `WhatsAppNumber` | whatsapp_numbers | WhatsApp business numbers |
| `WhatsAppNumberRequest` | whatsapp_number_requests | WhatsApp number requests |
| `CustomerWhatsAppNumber` | customer_whatsapp_numbers | Customer WhatsApp assignments |

## Timestamps

All models use Laravel timestamps:
- `created_at`
- `updated_at`

Some models have additional timestamps:
- `sent_at` (MessageLog)
- `delivered_at` (MessageLog)
- `read_at` (InboundMessage)

---

*Last Updated: January 7, 2026*
