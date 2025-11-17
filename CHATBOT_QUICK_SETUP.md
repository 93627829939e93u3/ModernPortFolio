# Chatbot Quick Setup Guide

## What Was Created

A complete AI-powered customer support chatbot system with:

✅ **Chatbot Engine** (`/includes/Chatbot.php`)
- Integrates with Google Gemini AI
- Reads company database (services, projects, skills, certificates)
- Customizable personality and behavior
- Admin controls for configuration

✅ **Chat Widget** (`/includes/chatbot_widget.php`)
- Beautiful floating chat interface
- Appears on all public pages
- Real-time typing effect
- Mobile responsive

✅ **API Endpoint** (`/api/chatbot.php`)
- Server-Sent Events (SSE) streaming
- Character-by-character response streaming
- Seamless integration with frontend

✅ **Admin Settings** (`/admin/chatbot.php`)
- Enable/disable chatbot
- Configure chatbot name and title
- Edit system prompt (personality)
- Choose database access permissions
- Test chatbot functionality

✅ **Database Table** (`chatbot_settings`)
- 10 settings pre-configured
- Automatic activation

## Quick Start (5 Minutes)

### Step 1: Verify AI is Configured
1. Go to Admin Dashboard
2. Click Settings → AI Integration
3. Verify status shows "ACTIVE" (green box)
4. If not active, configure API key first

### Step 2: Enable Chatbot
1. Go to Admin Dashboard
2. Click **Chatbot** in navigation
3. Check "Enable Chatbot" box
4. Review system prompt (or keep default)
5. Click "Save Chatbot Settings"

### Step 3: Test It Works
1. Stay on Chatbot settings page
2. At bottom, find "Test Chatbot" section
3. Type: "Hello, what services do you offer?"
4. Click "Test" button
5. Wait for response

### Step 4: Deploy to Public Site
1. Visit any public page (services.php, projects.php, etc.)
2. Look for purple chat bubble (bottom-right)
3. Click it to open chat
4. Start chatting!

## Configuration Explained

### Chatbot Settings
- **Name**: Who the chatbot is (default: Mr. Ganesh)
- **Title**: Status/role (default: Support Assistant)
- **System Prompt**: Personality definition
- **Enabled**: On/Off toggle

### Database Access (What Chatbot Can See)
- ✅ **Services** - Recommended (show what you offer)
- ✅ **Projects** - Recommended (show portfolio)
- ✅ **Skills** - Recommended (show expertise)
- ✅ **Certificates** - Recommended (show credentials)
- ❌ **Users** - Not recommended (privacy)

## Example Configurations

### Configuration 1: Professional Support Agent (Default)
```
Name: Mr. Ganesh
Title: Support Assistant
System Prompt:
"You are a professional support assistant named Mr. Ganesh. 
You are helpful, friendly, and knowledgeable. You provide 
accurate information based on company database. Always be 
polite and professional."

Enabled: Services, Projects, Skills, Certificates
```

### Configuration 2: Casual & Friendly
```
Name: Ganesh
Title: Your Friend!
System Prompt:
"You're Ganesh, a friendly assistant who loves helping! 
You're enthusiastic about our work and always happy to chat. 
Keep responses conversational and fun. Use occasional emojis!"

Enabled: Services, Projects, Skills, Certificates
```

### Configuration 3: Expert Consultant
```
Name: Mr. Ganesh
Title: Expert Consultant
System Prompt:
"You are an expert consultant with deep knowledge of our 
services. Provide detailed, technical responses. Analyze 
needs and recommend solutions with authority."

Enabled: Services, Projects, Skills, Certificates
```

## Testing the Chatbot

### Test Questions to Try
1. "What services do you offer?"
   - Should list services from database
   
2. "Tell me about your projects"
   - Should describe projects with technologies
   
3. "What are your skills?"
   - Should list skills by category
   
4. "Do you have certifications?"
   - Should list certificates and issuers
   
5. "How can I contact you?"
   - Should respond professionally

### Expected Behavior
- First response takes 1-3 seconds
- Subsequent responses are faster
- Text streams character-by-character
- Widget closes when clicking X button
- Works on mobile and desktop

## Customization Ideas

### Change Chatbot Personality
1. Go to Admin → Chatbot
2. Modify "System Prompt" field
3. Click Save
4. Test with new prompt

### Change Chat Widget Color
Edit `/includes/chatbot_widget.php`
- Find all `purple-600` and `purple-700`
- Replace with desired color (e.g., `blue-600`)

### Add Custom Knowledge
Add information to database tables:
- Services: Add descriptions/prices
- Projects: Add technologies/descriptions
- Skills: Add skill categories
- Certificates: Add credential details

## Troubleshooting

### Problem: Widget not visible
**Solution:** 
1. Check Admin → Chatbot → "Enable Chatbot" is checked
2. Save settings
3. Refresh public page (Ctrl+F5)

### Problem: Chatbot not responding
**Solution:**
1. Check Admin → Settings → AI Integration
2. Verify API status is ACTIVE (green)
3. If not active, verify Gemini API key is correct
4. Test with simple message like "Hi"

### Problem: Empty responses
**Solution:**
1. Verify database has content in enabled tables
2. Check if System Prompt is too restrictive
3. Test "Hello" to verify basic functionality
4. Check browser console for errors (F12)

### Problem: Slow responses
**Solution:**
- First response is always slow (model warming up)
- Second+ responses should be fast
- Check internet connection
- Try again in 30 seconds

## Files Created/Modified

**New Files:**
- `/includes/Chatbot.php` - Core chatbot class
- `/includes/chatbot_widget.php` - Chat UI
- `/api/chatbot.php` - API endpoint
- `/admin/chatbot.php` - Admin settings
- `chatbot_settings` database table

**Modified Files:**
- `/index.php` - Added widget
- `/services.php` - Added widget
- `/projects.php` - Added widget
- `/skills.php` - Added widget
- `/about.php` - Added widget
- `/contact.php` - Added widget
- `/admin/includes/header.php` - Added navigation link

**Documentation:**
- `CHATBOT_GUIDE.md` - Full documentation
- `CHATBOT_QUICK_SETUP.md` - This file

## Next Steps

1. **Customize Your Chatbot**
   - Update system prompt with your info
   - Test with different questions
   - Adjust if needed

2. **Monitor & Improve**
   - Regularly test chatbot
   - Collect user feedback
   - Refine system prompt based on questions

3. **Expand Knowledge**
   - Keep database up-to-date
   - Add more projects/services
   - Update skill descriptions

4. **Scale Up**
   - Track user satisfaction
   - Consider saving conversation history
   - Plan for integrating with support tickets

## Support Features

The chatbot can now:
- Answer questions 24/7
- Provide service information
- Showcase portfolio
- Explain expertise
- Share certifications
- Direct to contact form

## Dashboard

Access chatbot from:
- **Admin Panel**: Dashboard → Chatbot
- **Users**: Click purple chat bubble on any public page

---

**Status**: ✅ Ready to Use
**Version**: 1.0
**Date**: November 2025

Questions? Check `CHATBOT_GUIDE.md` for detailed documentation.
