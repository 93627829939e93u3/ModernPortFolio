# AI Configuration Setup Guide

## Overview
The AI Settings page has been updated to make setup easier. You now:
1. **Select your AI platform** from a dropdown (Gemini, OpenAI, or Claude)
2. **Enter only the API key** - the API URL is generated automatically

## Supported Platforms

### 1. Google Gemini (Recommended - Free Tier Available)
**Setup Steps:**
1. Visit: https://aistudio.google.com/apikey
2. Click "Get API Key" button
3. Create a new API key (or use existing)
4. Copy the API key
5. In Admin Settings:
   - Select "Google Gemini" from dropdown
   - Paste the API key
   - Click "Save AI Settings"

**Model Used:** Gemini 2.0 Flash

---

### 2. OpenAI (GPT-3.5 / GPT-4)
**Setup Steps:**
1. Visit: https://platform.openai.com/api-keys
2. Login with your OpenAI account
3. Click "Create new secret key"
4. Copy the API key
5. In Admin Settings:
   - Select "OpenAI (GPT-3.5 / GPT-4)" from dropdown
   - Paste the API key
   - Click "Save AI Settings"

**Requirements:**
- OpenAI account with API access
- Credit/payment method on file
- API key with at least $0.01 credit

**Models Supported:**
- GPT-3.5 Turbo (faster, cheaper)
- GPT-4 (more capable, slower, expensive)

---

### 3. Anthropic Claude (Advanced)
**Setup Steps:**
1. Visit: https://console.anthropic.com/account/keys
2. Login with your Anthropic account
3. Click "Create Key"
4. Copy the API key
5. In Admin Settings:
   - Select "Anthropic Claude" from dropdown
   - Paste the API key
   - Click "Save AI Settings"

**Requirements:**
- Anthropic account with API access
- Payment method on file

**Models Supported:**
- Claude 3 Opus (most capable, most expensive)
- Claude 3 Sonnet (balanced)
- Claude 3 Haiku (faster, cheaper)

---

## Feature Information

When an API key is properly configured, the following features become available:

### Admin Features
- **Generate Descriptions**: When adding services, projects, skills, or certificates, click the "Generate with AI" button
- **Real-time Streaming**: Watch as the AI generates descriptions in real-time
- **Custom Prompts**: Descriptions are tailored to each content type

### Public Features
- **AI Summaries**: All public pages (Services, Projects, Skills) display AI-generated summaries
- **Professional Formatting**: Summaries are formatted with markdown styling
- **Automatic Generation**: Summaries are created automatically when admins add new content

---

## Testing Your Configuration

After saving settings:

1. **Quick Test:**
   - Go to Admin > Services
   - Try adding a new service
   - Click "Generate with AI" button
   - If successful, you'll see streaming text appear

2. **Check Settings:**
   - Go to Admin > Settings > AI Integration
   - Verify the platform shows correct selection
   - API URL is generated automatically (hidden from view)

---

## Troubleshooting

### "AI not configured" Error
- Ensure you've selected a platform AND entered an API key
- Check that you clicked "Save AI Settings"
- Refresh the page and try again

### Generation Fails / Times Out
- Check your API key is valid
- Verify you have credits/quota remaining with your provider
- Check your internet connection
- Try a different platform if first choice fails

### Invalid API Key Error
- Double-check the key was copied correctly (no extra spaces)
- Ensure the key hasn't been revoked in provider settings
- Generate a fresh key if needed

---

## Security Notes

✅ API keys are securely stored in the database
✅ API keys are never displayed after saving (except in password fields)
✅ Only admins can access settings pages
✅ All API calls go directly from your server (no intermediary)

---

## Cost Estimates

### Google Gemini
- Free tier: Up to 60 requests/minute
- Paid: ~$0.075 per 1M input tokens, ~$0.30 per 1M output tokens

### OpenAI
- GPT-3.5 Turbo: ~$0.0005 per 1K input tokens, ~$0.0015 per 1K output tokens
- GPT-4: ~$0.03 per 1K input tokens, ~$0.06 per 1K output tokens

### Anthropic Claude
- Claude 3 Haiku: ~$0.00025 per 1K input tokens, ~$0.00125 per 1K output tokens
- Claude 3 Sonnet: ~$0.003 per 1K input tokens, ~$0.015 per 1K output tokens
- Claude 3 Opus: ~$0.015 per 1K input tokens, ~$0.075 per 1K output tokens

---

## For Developers

The system stores:
- `ai_platform`: Selected platform (gemini, openai, claude)
- `ai_api_key`: Your API key
- `ai_api_url`: Generated automatically based on platform + key

Legacy format (URL with embedded key) is still supported for backward compatibility.

