# Infobip Custom Gateway with Prefix Support

## Overview

The Infobip Custom gateway has been enhanced with prefix support functionality that allows you to:

1. **Differentiate between regular Infobip and Infobip Custom gateways** - You can now have both Infobip and Infobip Custom gateways configured separately
2. **Configure country-specific prefixes** - Set which phone number prefixes (country codes) this gateway should handle
3. **Global/All Countries option** - Configure the gateway to handle all phone numbers regardless of prefix

## Features Added

### 1. Database Enhancements

- **New columns in `dynamic_gateways` table:**
  - `prefixes` (JSON): Stores country-specific prefix configurations
  - `global_prefix` (Boolean): Indicates if gateway handles all prefixes

- **New gateway prefill:** "Infobip Custom" is now available as a separate gateway option

### 2. Prefix Configuration Options

#### Global Prefix Mode
- **Description:** Gateway handles all phone numbers regardless of country code
- **Usage:** Check the "Global/All Countries" checkbox in the gateway configuration
- **Best for:** General-purpose gateways that should handle international traffic

#### Country-Specific Prefixes
- **Description:** Gateway only handles phone numbers with specific country prefixes
- **Usage:** Add individual country-prefix combinations
- **Examples:**
  - United States: +1
  - United Kingdom: +44
  - Germany: +49
- **Best for:** Region-specific gateways or cost-optimized routing

### 3. Enhanced Gateway Management

#### Gateway Controller Updates
- Added prefix handling in create/edit/update operations
- Added country list with 100+ countries and their prefixes
- Enhanced data validation for prefix configurations

#### Model Enhancements
- `DynamicGateway` model now includes:
  - `canHandlePrefix($phoneNumber)`: Checks if gateway can handle a specific number
  - `getFormattedPrefixes()`: Returns human-readable prefix list for display
  - Proper casting for JSON and boolean fields

#### UI Improvements
- Interactive prefix configuration in gateway forms
- Dynamic country selection with auto-populated prefix codes
- Add/remove prefix functionality
- Visual indicators for global vs. specific prefix modes

### 4. InfobipCustom Provider

A new `InfobipCustom` class extends the original `Infobip` provider with:
- Prefix validation before sending messages
- Automatic filtering of incompatible phone numbers
- Enhanced logging for prefix mismatches
- Gateway-specific configuration support

## Usage Instructions

### Setting Up Infobip Custom Gateway

1. **Navigate to Admin > Gateways**
2. **Click "Create New Gateway"**
3. **Select "Infobip Custom" from the prefill options**
4. **Configure basic settings:**
   - Gateway name (e.g., "Infobip US Only")
   - API credentials
   - Sending limits and schedules

### Configuring Prefixes

#### For Global Coverage:
1. Check the "Global/All Countries" checkbox
2. Save the gateway

#### For Specific Countries:
1. Ensure "Global/All Countries" is unchecked
2. Click "Add Prefix" to add country-prefix combinations
3. Select countries from the dropdown (auto-fills prefix codes)
4. Add multiple countries as needed
5. Save the gateway

### Examples

#### US-Only Gateway
```
Gateway Name: Infobip US Only
Prefix Configuration: 
- Country: United States
- Code: +1
```

#### European Gateway
```
Gateway Name: Infobip Europe
Prefix Configuration:
- Country: United Kingdom, Code: +44
- Country: Germany, Code: +49
- Country: France, Code: +33
- Country: Spain, Code: +34
```

#### Global Gateway
```
Gateway Name: Infobip Global
Prefix Configuration: ✓ Global/All Countries
```

## Migration Instructions

### Database Migration
Run the following migrations to add prefix support:
```bash
php artisan migrate
```

This will execute:
1. `add_prefix_support_to_dynamic_gateways` - Adds prefix columns
2. `add_infobip_custom_to_gateway_prefills` - Adds Infobip Custom prefill

### Existing Gateway Update
Existing Infobip gateways will continue to work normally. To add prefix support:
1. Edit the existing gateway
2. Configure prefixes as needed
3. Save changes

## Benefits

1. **Better Traffic Routing:** Route messages through region-specific gateways for better delivery rates
2. **Cost Optimization:** Use different gateways for different regions based on pricing
3. **Compliance:** Ensure messages are sent through appropriate regional gateways
4. **Scalability:** Easily manage multiple Infobip configurations for different use cases
5. **Reliability:** Automatic filtering prevents sending to incompatible number prefixes

## Troubleshooting

### Common Issues

1. **"No phone numbers match configured prefixes" error:**
   - Check that your gateway has correct prefix configuration
   - Verify phone numbers include country codes
   - Consider using Global prefix mode for testing

2. **Numbers being filtered out:**
   - Check logs for "prefix mismatch" warnings
   - Verify country codes in your phone number list
   - Update gateway prefix configuration as needed

3. **Gateway not appearing in list:**
   - Run database migrations
   - Check that "Infobip Custom" prefill was added
   - Clear application cache if needed

### Logging
The system logs prefix-related activities:
- Prefix mismatches
- Number filtering
- Gateway selection decisions

Check application logs for detailed information when troubleshooting.

## Technical Details

### Database Schema Changes
```sql
-- Added to dynamic_gateways table
ALTER TABLE dynamic_gateways ADD COLUMN prefixes JSON NULL;
ALTER TABLE dynamic_gateways ADD COLUMN global_prefix BOOLEAN DEFAULT FALSE;

-- New gateway prefill record
INSERT INTO gateway_prefills (name, description, ...) VALUES ('Infobip Custom', ...);
```

### API Changes
- `DynamicGateway::canHandlePrefix(string $phoneNumber): bool`
- `DynamicGateway::getFormattedPrefixes(): string`
- `InfobipCustom::createWithGateway($credentials, DynamicGateway $gateway)`

This enhancement provides flexible prefix-based routing while maintaining backward compatibility with existing configurations.