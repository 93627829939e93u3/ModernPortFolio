# AI API Status & Testing Feature

## Overview
The admin settings page now displays real-time AI API status information, allowing admins to quickly verify if their API is working correctly.

## Features Added

### 1. **Real-Time API Status Display**
Located at the top of the AI Integration section in Admin Settings:

**ACTIVE Status (Green)**
- Shows when API is working correctly
- Displays: "API is working correctly"
- Shows platform being used (Gemini, OpenAI, Claude)
- Shows last checked timestamp

**INACTIVE Status (Red)**
- Shows when API is not working
- Displays error message (e.g., "Invalid or expired API key")
- Shows specific error details (e.g., "Authentication failed (HTTP 401)")
- Shows last checked timestamp

### 2. **Status Information Displayed**
Each status card shows:
- ✅ **Status Badge**: ACTIVE or INACTIVE
- 📊 **Status Message**: Detailed explanation
- 🔧 **Platform**: Which AI platform is configured
- 🕐 **Last Checked**: Exact date and time of status check
- ⚠️ **Error Details**: If inactive, shows why (optional)

### 3. **How Status is Determined**

The system automatically tests the API connection when:
- Admin visits the Settings page
- Admin saves new API settings (tests the new key)

Tests include:
- **Connectivity**: Can reach the API endpoint
- **Authentication**: API key is valid
- **Rate Limiting**: Check if hitting rate limits
- **Response**: Server responds with proper HTTP status

### 4. **HTTP Status Codes Handled**

| Code | Meaning | Status | Action |
|------|---------|--------|--------|
| 200/201 | Success | ✅ ACTIVE | API is working |
| 401/403 | Invalid key | ❌ INACTIVE | Update API key |
| 429 | Rate limited | ⚠️ ACTIVE (limited) | Wait before retrying |
| Other | Error | ❌ INACTIVE | Check error details |

### 5. **API Test Endpoint**

New endpoint available at: `/admin/api/test_ai.php`

**Usage:**
```
GET /admin/api/test_ai.php
```

**Response Example:**
```json
{
  "success": true,
  "status": "ACTIVE",
  "message": "API is working correctly",
  "platform": "gemini",
  "timestamp": "2025-11-16 15:30:45"
}
```

**Error Response:**
```json
{
  "success": false,
  "status": "INACTIVE",
  "message": "Invalid or expired API key",
  "error": "Authentication failed (HTTP 401)",
  "platform": "gemini",
  "timestamp": "2025-11-16 15:30:45"
}
```

## How to Use

### Checking API Status
1. Go to **Admin Dashboard → Settings**
2. Scroll to **AI Integration** section
3. View the status box at the top:
   - 🟢 **Green box** = API is working
   - 🔴 **Red box** = API has issues

### What to Do if Status is INACTIVE

**If you see "Invalid or expired API key":**
1. Check your API key in the provider's dashboard
2. Verify the key hasn't been revoked
3. Generate a new key if needed
4. Paste the new key in the "API Key" field
5. Click "Save AI Settings" to test

**If you see "Connection error":**
1. Check your internet connection
2. Verify the API platform is available
3. Try again in a few moments
4. Contact your API provider if issue persists

**If you see "API test failed (HTTP 5xx)":**
1. This is a server-side error with the API provider
2. Wait a few minutes and refresh the page
3. Check the API provider's status page
4. Contact their support if issue continues

### After Saving New Settings
- Page automatically displays API status
- If green ✅ = Your new key works!
- If red ❌ = There's an issue with the key

## Technical Details

### Test Parameters
- **Timeout**: 15 seconds (allows time for slow connections)
- **Request Size**: Minimal (just a test prompt)
- **Response Time**: Measured but not displayed
- **Retry**: Not automatic (manual refresh required)

### Supported Platforms
- **Google Gemini**: Tests with Gemini API endpoint
- **OpenAI**: Tests with GPT-3.5 Turbo
- **Anthropic Claude**: Tests with Claude 3 Haiku

### What Gets Tested
✅ Network connectivity to API endpoint
✅ API key validity
✅ Authentication headers
✅ Server response time
✅ HTTP status code interpretation

### What Doesn't Get Tested
❌ Model availability (just tests connectivity)
❌ Rate limit details (only shows if rate limited)
❌ Specific model pricing
❌ Real generation quality

## Security

✅ **Secure by Design**
- API keys are never logged in test results
- Tests only send minimal test prompts
- No sensitive data in responses
- Only accessible to authenticated admins
- CSRF token validation required

## Troubleshooting

### Status Not Updating
**Solution:** Refresh the page (F5)

### Always Shows "INACTIVE" Even With Valid Key
**Check:**
1. Verify API key is correct (no extra spaces)
2. Verify platform is correctly selected
3. Verify internet connection is working
4. Check if API provider is having issues
5. Try with a fresh API key from provider

### Shows "ACTIVE" But AI Generation Still Fails
**Possible causes:**
1. Rate limit exceeded (use API more slowly)
2. Quota exhausted (add credits/payment method)
3. Wrong model for platform
4. Network issues during actual generation

## For Developers

### Adding New Platform Support
Edit `/admin/settings.php` in the `testAIAPI()` function to add new platform tests.

### Customizing Test Prompts
Edit test prompts in `/admin/api/test_ai.php` for different validation messages.

### Integrating With Other Systems
The test endpoint returns JSON, making it easy to integrate with:
- External monitoring systems
- Slack/Discord webhooks
- Email alerts
- Admin dashboards

