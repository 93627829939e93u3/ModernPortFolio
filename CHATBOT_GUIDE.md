# AI-Powered Chatbot for Customer Support

## Overview

A fully functional AI-powered chatbot system that provides 24/7 customer support using Google Gemini API. The chatbot can read company information from the database and provide intelligent responses based on services, projects, skills, and certifications.

## Features

### 1. **Intelligent Responses**
- Uses Google Gemini AI for natural language processing
- Customizable system prompt (e.g., "You are Mr. Ganesh, a support assistant")
- Reads company database to provide accurate information
- Streaming responses with typing effect for better UX

### 2. **Admin Control**
- Enable/disable chatbot with one click
- Customize chatbot name and title
- Define system prompt/personality
- Choose which database tables chatbot can access
- Test chatbot before deploying

### 3. **Database Integration**
- Read Services: Services offered with descriptions and pricing
- Read Projects: Completed projects with technologies used
- Read Skills: Expertise and technical skills
- Read Certificates: Certifications and credentials
- Optional: User information access (disabled by default for privacy)

### 4. **User Interface**
- Floating chat widget on all public pages
- Beautiful UI with purple theme
- Real-time typing effect
- Message history within session
- Mobile responsive

## Architecture

### Database Tables

**chatbot_settings** - Stores all chatbot configuration
```sql
- chatbot_enabled: Boolean (1/0)
- chatbot_name: Assistant name (e.g., "Mr. Ganesh")
- chatbot_title: Status title (e.g., "Support Assistant")
- system_prompt: AI behavior definition
- allow_read_services: Boolean
- allow_read_projects: Boolean
- allow_read_skills: Boolean
- allow_read_certificates: Boolean
- allow_read_users: Boolean
- max_history: Integer (conversation history limit)
```

### Core Files

**1. Chatbot Class** (`/includes/Chatbot.php`)
- Main chatbot logic
- AI integration
- Database context building
- Settings management

**2. Chatbot API** (`/api/chatbot.php`)
- Server-Sent Events (SSE) streaming
- Handles user messages
- Generates AI responses
- Streaming text character-by-character

**3. Chatbot Widget** (`/includes/chatbot_widget.php`)
- Frontend chat interface
- HTML/CSS/JavaScript
- Real-time message display
- Toggle button

**4. Admin Settings** (`/admin/chatbot.php`)
- Configuration management
- Database access control
- System prompt editing
- Test interface

## Installation & Setup

### Step 1: Database Setup
The chatbot table is created automatically on first use. Default settings are:
- Chatbot enabled: Yes
- Name: Mr. Ganesh
- Title: Support Assistant
- Access to: Services, Projects, Skills, Certificates
- No access to: User data

### Step 2: AI Configuration
1. Go to Admin → Settings → AI Integration
2. Select "Google Gemini" platform
3. Enter your API key
4. Click "Save AI Settings"

### Step 3: Configure Chatbot
1. Go to Admin → Chatbot
2. Enable chatbot
3. Set chatbot name (e.g., "Mr. Ganesh")
4. Set system prompt (personality definition)
5. Choose which data the chatbot can access
6. Test with the "Test Chatbot" section
7. Save settings

### Step 4: Deploy
The chatbot widget automatically appears on:
- Home page (index.php)
- Services page (services.php)
- Projects page (projects.php)
- Skills page (skills.php)
- About page (about.php)
- Contact page (contact.php)

## Usage

### For Users

1. **Access the Chatbot**
   - Click the purple chat bubble (bottom-right corner)
   - Chat widget opens

2. **Ask Questions**
   - Type your question or message
   - Press Enter or click Send button
   - Wait for response (typing effect)

3. **Close Chat**
   - Click X button in header
   - Chat bubble reappears

**Example Questions:**
- "What services do you offer?"
- "Tell me about your projects"
- "What are your technical skills?"
- "Do you have any certifications?"
- "How can I contact you?"

### For Admins

#### Configure Chatbot
1. Go to Admin Dashboard → Chatbot
2. Edit settings:
   - Enable/disable toggle
   - Name and title
   - System prompt
   - Database access permissions
3. Save changes

#### Test Chatbot
1. At bottom of Chatbot settings page
2. Type a test message
3. Click "Test" button
4. See response from AI

#### System Prompt Examples

**Professional Support Assistant**
```
You are a professional support assistant named Mr. Ganesh. You are helpful, 
friendly, and knowledgeable. You provide accurate information based on 
company database. Always be polite and professional. If you don't know 
something, suggest contacting support directly.
```

**Casual & Fun**
```
You are a friendly assistant named Ganesh who loves helping customers! 
You're enthusiastic about our services and always happy to answer questions. 
Keep responses conversational and friendly. Use emojis occasionally to keep 
things fun! Always end with how customers can contact for more info.
```

**Expert Consultant**
```
You are an expert consultant with deep knowledge of our services and solutions. 
You provide detailed, technical responses. You analyze customer needs and 
recommend appropriate solutions. You speak with authority and confidence.
```

## API Endpoints

### Chatbot Response Endpoint
**File:** `/api/chatbot.php`

**Type:** Server-Sent Events (SSE)

**Parameters:**
- `message` (GET): User's message

**Response Format:** Streaming JSON
```json
{"char": "H"}
{"char": "e"}
{"char": "l"}
...
{"done": true}
```

**Example Usage:**
```javascript
fetch('/api/chatbot.php?message=Hello')
  .then(response => response.body.getReader())
  .then(reader => {
    // Read streaming response
  });
```

## Configuration Options

### Chatbot Name
Default: "Mr. Ganesh"
- Displayed in chat header
- Used in system prompt
- Visible to end users

### Chatbot Title
Default: "Support Assistant"
- Shows status under name
- Can be "Online", "Support Team", etc.

### System Prompt
Defines AI personality and behavior. Include:
- Name and role
- Communication style
- Knowledge areas
- What to do when uncertain
- Any specific guidelines

### Database Access
Choose what information chatbot can access:
- ✅ **Services** (Recommended) - Show what you offer
- ✅ **Projects** (Recommended) - Showcase portfolio
- ✅ **Skills** (Recommended) - Demonstrate expertise
- ✅ **Certificates** (Recommended) - Show credentials
- ❌ **Users** (Not Recommended) - Privacy risk

### Max History
- Default: 50 messages
- Range: 10-500 messages
- Older messages discarded to save memory

## Security & Privacy

✅ **Security Features**
- CSRF token validation on admin settings
- API authentication required
- SQL injection prevention via parameterized queries
- XSS prevention via htmlspecialchars()
- Sensitive data never logged

⚠️ **Privacy Considerations**
- Disable user data access by default
- Only expose necessary company information
- No sensitive financial data in database
- Monitor for abuse/spam messages

## Troubleshooting

### Chatbot Not Appearing
**Solution:** Check if enabled
1. Go to Admin → Chatbot
2. Verify "Enable Chatbot" checkbox is checked
3. Save if needed
4. Refresh public pages

### AI Responses Not Working
**Solution:** Check AI configuration
1. Go to Admin → Settings → AI Integration
2. Verify API status shows "ACTIVE"
3. Verify Gemini API key is valid
4. Check API quota/credits

### Empty Responses
**Solutions:**
1. Verify database access settings - check if tables are enabled
2. Verify database has data in enabled tables
3. Check system prompt isn't too restrictive
4. Test with simple question like "Hello"

### Slow Responses
**Solutions:**
1. This is normal for first response (AI model loading)
2. Check internet connection speed
3. Verify API provider not overloaded
4. Try simpler questions

### Widget Not Showing on Mobile
**Solution:** Check CSS
1. Widget uses Tailwind classes
2. Verify Font Awesome icon loads
3. Check no custom CSS hiding it
4. Test in different browsers

## Customization

### Change Chat Widget Position
Edit `/includes/chatbot_widget.php`:
```javascript
// Change from bottom-right to another position
// Current: bottom-4 right-4
// Try: bottom-4 left-4 (bottom-left)
```

### Change Chat Widget Color
Edit styling in `/includes/chatbot_widget.php`:
```css
/* Change from purple to blue */
.bg-gradient-to-r from-purple-600 to-purple-700
/* to */
.bg-gradient-to-r from-blue-600 to-blue-700
```

### Custom Response Styling
Modify message bubble colors in `/includes/chatbot_widget.php`:
```css
/* Bot messages */
.bg-purple-100
/* User messages */
.bg-purple-600
```

## Performance Metrics

- **Response Time:** 1-3 seconds (first message), 0.5-1.5 seconds (cached)
- **Token Usage:** ~100-500 tokens per response
- **Database Queries:** 1 per message (context fetch)
- **Streaming Delay:** 20ms per character

## Best Practices

1. **System Prompt**
   - Keep it professional and clear
   - Include name and role
   - Specify knowledge boundaries
   - Tell AI what to do when uncertain

2. **Database Access**
   - Only enable tables with relevant public data
   - Disable user/sensitive tables
   - Keep data current and accurate

3. **Testing**
   - Test chatbot regularly
   - Try edge cases and unusual questions
   - Verify it handles "I don't know" scenarios
   - Check response quality

4. **User Communication**
   - Have clear instructions in chat
   - Provide contact info for escalation
   - Don't overpromise AI capabilities
   - Include human support option

## Future Enhancements

- [ ] Conversation history saving per user
- [ ] Multi-language support
- [ ] Sentiment analysis
- [ ] Message escalation to human agents
- [ ] Admin notification of complex queries
- [ ] Analytics dashboard
- [ ] Custom training data import
- [ ] Response feedback/rating system
- [ ] Integration with support tickets
- [ ] ChatGPT/Claude platform support

## Support & Troubleshooting

For issues or questions:
1. Check Admin → Chatbot test section
2. Verify AI API is configured and active
3. Check browser console for JavaScript errors
4. Review server logs for PHP errors
5. Contact API provider if credentials invalid

---

**Created:** November 2025
**Version:** 1.0
**Status:** Production Ready
