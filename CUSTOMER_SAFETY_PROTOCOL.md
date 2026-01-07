# 🚨 CUSTOMER DATA SAFETY PROTOCOL

## CRITICAL SAFETY RULES

### ❌ NEVER MODIFY WITHOUT EXPLICIT CONFIRMATION
- Never change customer ownership of phone numbers
- Never transfer sender IDs between customers
- Never modify billing or account settings
- Never delete customer data

### ✅ ALWAYS VERIFY BEFORE CHANGES
1. **Confirm which customer** the request is for
2. **Double-check customer ID** matches the requestor
3. **Ask explicit permission** before any ownership changes
4. **Use safeguard command** for validation

### 🔍 BEFORE ANY CUSTOMER DATA CHANGE:

```bash
# Step 1: Validate the customer
php artisan safeguard:validate-customer-change {customer_id} "{operation_description}"

# Step 2: Only proceed if explicitly confirmed by user
# Step 3: Log all changes
```

### 📋 CUSTOMER VERIFICATION CHECKLIST

**Before modifying ANY customer data:**
- [ ] Confirmed customer identity (name, email)
- [ ] Verified the request is from the correct customer
- [ ] Checked that the change won't affect other customers
- [ ] Got explicit permission for the specific change
- [ ] Used safeguard validation command

### 🚫 INCIDENT PREVENTION

**What happened on 2025-09-21:**
- Incorrectly transferred phone number `14693132306` from Customer 1 (Devin) to Customer 6 (Jefferson)
- This was done without confirming ownership or getting permission
- The issue was that inbound messages were from OTHER customers' campaigns, not Jefferson's

**Root Cause:**
- Assumed inbound messages belonged to Jefferson without verification
- Made ownership changes without confirming customer identity
- Didn't validate that the phone number belonged to Jefferson

**Prevention:**
- Always verify customer identity before changes
- Never assume ownership based on message content
- Use the safeguard command for all sensitive operations
- Get explicit confirmation before any ownership transfers

### 📞 CUSTOMER IDENTIFICATION

**Jefferson Nunn (Customer ID: 6)**
- Email: jefferson@heimdallstrategy.com
- Sender ID: 18172030607
- Status: Active customer

**Devin Luice (Customer ID: 1)**
- Email: customer@demo.com
- Sender ID: 14693132306
- Status: Demo/default customer

### 🔒 SAFETY COMMANDS

```bash
# Check customer details
SELECT id, first_name, last_name, email FROM customers WHERE id = {customer_id};

# Check customer's sender IDs
SELECT * FROM sender_ids WHERE customer_id = {customer_id};

# Validate before changes
php artisan safeguard:validate-customer-change {customer_id} "{operation}" --confirm
```

---

**⚠️ REMEMBER: Real customers depend on their data being correct. Always verify first!**