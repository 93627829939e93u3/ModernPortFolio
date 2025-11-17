<!-- Chatbot Widget -->
<div id="chatbot-widget" class="fixed bottom-4 right-4 w-96 h-96 bg-white rounded-lg shadow-2xl border border-gray-200 flex flex-col z-50" style="display: none;">
    <!-- Header -->
    <div class="bg-gradient-to-r from-purple-600 to-purple-700 text-white px-4 py-3 rounded-t-lg flex justify-between items-center">
        <div>
            <h3 id="chatbot-name" class="font-semibold">Support Assistant</h3>
            <p id="chatbot-title" class="text-xs text-purple-100">Online</p>
        </div>
        <button id="chatbot-close" class="text-white hover:bg-purple-800 p-2 rounded-md transition">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <!-- Messages -->
    <div id="chatbot-messages" class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50">
        <div class="flex justify-start">
            <div class="bg-purple-100 text-gray-800 px-4 py-2 rounded-lg max-w-xs text-sm">
                <p id="chatbot-greeting">Hi! How can I help you today?</p>
            </div>
        </div>
    </div>
    
    <!-- Input -->
    <div class="border-t border-gray-200 p-3 bg-white rounded-b-lg">
        <div class="flex gap-2">
            <input type="text" id="chatbot-input" placeholder="Type your message..." class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-purple-500 focus:border-purple-500">
            <button id="chatbot-send" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<!-- Chatbot Toggle Button -->
<button id="chatbot-toggle" class="fixed bottom-4 right-4 w-14 h-14 bg-gradient-to-r from-purple-600 to-purple-700 text-white rounded-full shadow-lg hover:shadow-xl transition flex items-center justify-center z-40" title="Open Chat">
    <i class="fas fa-comments text-xl"></i>
</button>

<style>
#chatbot-widget {
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.chatbot-message {
    animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var toggle = document.getElementById('chatbot-toggle');
    var widget = document.getElementById('chatbot-widget');
    var closeBtn = document.getElementById('chatbot-close');
    var sendBtn = document.getElementById('chatbot-send');
    var input = document.getElementById('chatbot-input');
    var messagesContainer = document.getElementById('chatbot-messages');
    var isLoading = false;
    
    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatResponse(text) {
        // Process markdown BEFORE escaping HTML
        var html = text;
        
        // Convert headers FIRST (before other replacements)
        html = html.replace(/^# (.+?)$/gm, '<h3 class="font-bold text-lg mt-4 mb-2">$1</h3>');
        html = html.replace(/^## (.+?)$/gm, '<h4 class="font-bold text-base mt-3 mb-2">$1</h4>');
        html = html.replace(/^### (.+?)$/gm, '<h5 class="font-bold text-sm mt-2 mb-1">$1</h5>');
        
        // Convert unordered lists
        html = html.replace(/^- (.+?)$/gm, '<li class="ml-4">$1</li>');
        html = html.replace(/(<li[^>]*>[\s\S]*?<\/li>)/s, '<ul class="list-disc space-y-1 my-2">$1</ul>');
        
        // Now escape HTML in remaining text (but not in our tags)
        var parts = html.split(/(<[^>]+>)/); // Split on HTML tags we already created
        for (var i = 0; i < parts.length; i++) {
            if (!parts[i].startsWith('<')) {
                parts[i] = escapeHtml(parts[i]);
            }
        }
        html = parts.join('');
        
        // Convert bash code blocks
        html = html.replace(/```bash\n([\s\S]+?)\n```/g, function(m, code) {
            return '<div class="bg-gray-900 text-green-400 p-3 rounded font-mono text-xs overflow-x-auto my-2 border border-gray-700"><div class="flex justify-between items-center mb-2"><span class="text-gray-500">bash</span><button onclick="navigator.clipboard.writeText(' + JSON.stringify(code.trim()) + '); alert(\'Copied!\')" class="text-gray-400 hover:text-white text-xs px-2 py-1">Copy</button></div><pre class="m-0">' + escapeHtml(code.trim()) + '</pre></div>';
        });
        
        // Convert cmd/powershell code blocks
        html = html.replace(/```(cmd|powershell|ps|sql)\n([\s\S]+?)\n```/g, function(m, lang, code) {
            var displayLang = lang === 'ps' ? 'powershell' : lang;
            return '<div class="bg-gray-900 text-blue-400 p-3 rounded font-mono text-xs overflow-x-auto my-2 border border-gray-700"><div class="flex justify-between items-center mb-2"><span class="text-gray-500">' + displayLang + '</span><button onclick="navigator.clipboard.writeText(' + JSON.stringify(code.trim()) + '); alert(\'Copied!\')" class="text-gray-400 hover:text-white text-xs px-2 py-1">Copy</button></div><pre class="m-0">' + escapeHtml(code.trim()) + '</pre></div>';
        });
        
        // Convert generic code blocks
        html = html.replace(/```\n([\s\S]+?)\n```/g, function(m, code) {
            return '<div class="bg-gray-900 text-gray-300 p-3 rounded font-mono text-xs overflow-x-auto my-2 border border-gray-700"><div class="flex justify-between items-center mb-2"><span class="text-gray-500">code</span><button onclick="navigator.clipboard.writeText(' + JSON.stringify(code.trim()) + '); alert(\'Copied!\')" class="text-gray-400 hover:text-white text-xs px-2 py-1">Copy</button></div><pre class="m-0">' + escapeHtml(code.trim()) + '</pre></div>';
        });
        
        // Convert inline code
        html = html.replace(/`([^`]+)`/g, '<code class="bg-gray-200 px-2 py-1 rounded font-mono text-xs">$1</code>');
        
        // Convert bold
        html = html.replace(/\*\*([^*]+?)\*\*/g, '<strong class="font-bold">$1</strong>');
        
        // Convert italic
        html = html.replace(/\*([^*]+?)\*/g, '<em class="italic">$1</em>');
        html = html.replace(/_([^_]+?)_/g, '<em class="italic">$1</em>');
        
        // Convert links
        html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" class="text-blue-600 hover:text-blue-800 underline">$1</a>');
        
        // Convert tables
        html = html.replace(/(\|.+\|\n)+/g, function(table) {
            var rows = table.trim().split('\n');
            var tableHtml = '<table class="border-collapse border border-gray-300 my-2 text-xs"><tbody>';
            rows.forEach(function(row) {
                var cells = row.split('|').filter(function(c) { return c.trim(); });
                tableHtml += '<tr>';
                cells.forEach(function(cell) {
                    tableHtml += '<td class="border border-gray-300 px-2 py-1">' + cell.trim() + '</td>';
                });
                tableHtml += '</tr>';
            });
            tableHtml += '</tbody></table>';
            return tableHtml;
        });
        
        // Convert line breaks
        html = html.replace(/\n/g, '<br>');
        
        return html;
    }
    
    toggle.addEventListener('click', function() {
        widget.style.display = widget.style.display === 'none' ? 'flex' : 'none';
        toggle.style.display = widget.style.display === 'none' ? 'flex' : 'none';
        if (widget.style.display === 'flex') {
            input.focus();
        }
    });
    
    closeBtn.addEventListener('click', function() {
        widget.style.display = 'none';
        toggle.style.display = 'flex';
    });
    
    function sendMessage() {
        var message = input.value.trim();
        if (!message || isLoading) return;
        
        var userMsgDiv = document.createElement('div');
        userMsgDiv.className = 'flex justify-end chatbot-message';
        userMsgDiv.innerHTML = '<div class="bg-purple-600 text-white px-4 py-2 rounded-lg max-w-xs text-sm">' + escapeHtml(message) + '</div>';
        messagesContainer.appendChild(userMsgDiv);
        
        input.value = '';
        isLoading = true;
        
        var loadingDiv = document.createElement('div');
        loadingDiv.id = 'chatbot-loading';
        loadingDiv.className = 'flex justify-start chatbot-message';
        loadingDiv.innerHTML = '<div class="bg-gray-200 text-gray-800 px-4 py-2 rounded-lg text-sm"><span>Typing</span><span class="animate-bounce ml-1">.</span><span class="animate-bounce ml-1" style="animation-delay: 0.1s">.</span><span class="animate-bounce ml-1" style="animation-delay: 0.2s">.</span></div>';
        messagesContainer.appendChild(loadingDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
        
        var pathname = window.location.pathname;
        var pathParts = pathname.split('/').filter(function(p) { return p; });
        var baseUrl = '/' + pathParts[0];
        var url = baseUrl + '/api/chatbot.php?message=' + encodeURIComponent(message);
        
        fetch(url)
            .then(function(response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response;
            })
            .then(function(response) {
                var loading = document.getElementById('chatbot-loading');
                if (loading) loading.remove();
                
                var botMsgDiv = document.createElement('div');
                botMsgDiv.className = 'flex justify-start chatbot-message';
                botMsgDiv.innerHTML = '<div class="bg-purple-100 text-gray-800 px-4 py-3 rounded-lg max-w-md text-sm overflow-hidden" id="bot-response" style="word-break: break-word;"></div>';
                messagesContainer.appendChild(botMsgDiv);
                
                var responseDiv = botMsgDiv.querySelector('#bot-response');
                var fullResponse = '';
                var reader = response.body.getReader();
                var decoder = new TextDecoder();
                var buffer = '';
                
                function read() {
                    reader.read().then(function(result) {
                        if (result.done) {
                            isLoading = false;
                            return;
                        }
                        
                        buffer += decoder.decode(result.value, { stream: true });
                        var lines = buffer.split('\n');
                        buffer = lines.pop();
                        
                        lines.forEach(function(line) {
                            if (line.startsWith('data: ')) {
                                try {
                                    var data = JSON.parse(line.slice(6));
                                    if (data.char) {
                                        fullResponse += data.char;
                                        responseDiv.innerHTML = formatResponse(fullResponse);
                                    }
                                } catch(e) {}
                            }
                        });
                        
                        read();
                    });
                }
                read();
            })
            .catch(function(error) {
                var loading = document.getElementById('chatbot-loading');
                if (loading) loading.remove();
                
                var errorDiv = document.createElement('div');
                errorDiv.className = 'flex justify-start chatbot-message';
                errorDiv.innerHTML = '<div class="bg-red-100 text-red-800 px-4 py-2 rounded-lg max-w-xs text-sm">Error: ' + error.message + '</div>';
                messagesContainer.appendChild(errorDiv);
                isLoading = false;
            });
    }
    
    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') sendMessage();
    });
});
</script>
