<?php
/**
 * Markdown Formatter Helper
 * Converts markdown-style text to HTML for display
 * Supports: headers, bold, italic, lists, inline code, code blocks, links, etc.
 */

function formatMarkdown($text) {
    if (empty($text)) {
        return '';
    }
    
    // Store code blocks in an array and replace them with unique placeholders
    $codeBlocks = [];
    $blockIndex = 0;
    
    $text = preg_replace_callback(
        '/```([a-z]*)\s*(.*?)\s*```/s',
        function($matches) use (&$codeBlocks, &$blockIndex) {
            $language = trim($matches[1]) ?: 'bash';
            $code = trim($matches[2]);
            
            // First escape HTML entities
            $highlightedCode = htmlspecialchars($code, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            
            if ($language === 'bash' || $language === 'sh') {
                // Store placeholders for already highlighted sections to avoid double-processing
                $placeholders = [];
                $placeholderIndex = 0;
                
                // Highlight comments (gray, italic) - but preserve the escaped content
                $highlightedCode = preg_replace_callback(
                    '/(#[^\n]*)/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___COMMENT_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #6B7280; font-style: italic;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight strings in double quotes (light green)
                $highlightedCode = preg_replace_callback(
                    '/(&quot;[^&]*&quot;)/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___STRING_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #86EFAC;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight variables (cyan)
                $highlightedCode = preg_replace_callback(
                    '/(\$[a-zA-Z_][a-zA-Z0-9_]*)/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___VAR_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #22D3EE; font-weight: bold;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight flags/options (bright cyan)
                $highlightedCode = preg_replace_callback(
                    '/(\s)(--?[a-zA-Z0-9\-]+)/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___FLAG_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #06B6D4; font-weight: bold;">' . $m[2] . '</span>';
                        return $m[1] . $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight common bash commands (orange/yellow)
                $highlightedCode = preg_replace_callback(
                    '/\b(git|python|pip|npm|php|npx|cd|ls|mkdir|echo|bash|sh|source|venv|python3|composer|node|yarn|docker|sudo|apt|brew|curl|wget|tar|zip|unzip|cat|grep|sed|awk|find|chmod|chown|rm|cp|mv|touch|nano|vi|vim|make|java|javac|ruby|go|rust|cargo)\b/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___CMD_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #FBBF24; font-weight: bold;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight paths/filenames (light blue)
                $highlightedCode = preg_replace_callback(
                    '/([a-zA-Z0-9_\-\.\/]+\.[a-z]+)/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___PATH_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #93C5FD;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight URLs (light blue)
                $highlightedCode = preg_replace_callback(
                    '/(https?:\/\/[^\s&]+)/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___URL_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #60A5FA;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight numbers (magenta)
                $highlightedCode = preg_replace_callback(
                    '/\b(\d+)\b/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___NUM_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #D946EF;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Highlight pipes and redirects (red)
                $highlightedCode = preg_replace_callback(
                    '/([\|><&;])/',
                    function($m) use (&$placeholders, &$placeholderIndex) {
                        $placeholder = '___PIPE_' . ($placeholderIndex++) . '___';
                        $placeholders[$placeholder] = '<span style="color: #F87171;">' . $m[1] . '</span>';
                        return $placeholder;
                    },
                    $highlightedCode
                );
                
                // Restore all placeholders
                foreach ($placeholders as $placeholder => $html) {
                    $highlightedCode = str_replace($placeholder, $html, $highlightedCode);
                }
            }

            $codeId = 'code-' . uniqid();
            
            $html = '<div class="relative mb-6 mt-4">
<div class="flex justify-between items-center bg-gray-800 px-4 py-2 rounded-t-lg border-b border-gray-600">
<span class="text-xs font-mono text-gray-300 font-semibold uppercase tracking-wider">' . htmlspecialchars($language) . '</span>
<button onclick="copyCode(this, \'' . base64_encode($code) . '\')" class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1 rounded flex items-center gap-1 transition">
<i class="fas fa-copy"></i> Copy
</button>
</div>
<pre class="bg-gray-900 text-gray-100 p-4 rounded-b-lg overflow-x-auto border border-t-0 border-gray-600 shadow-lg m-0"><code id="' . $codeId . '" class="language-' . htmlspecialchars($language) . ' text-sm font-mono leading-relaxed">' . $highlightedCode . '</code></pre>
</div>';
            
            // Use a unique placeholder that won't be escaped
            $placeholder = '___CODE_BLOCK_' . ($blockIndex++) . '___';
            $codeBlocks[$placeholder] = $html;
            return $placeholder;
        },
        $text
    );

    // Now, process the rest of the markdown
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = nl2br($text);
    
    // Headers, Bold, Italic, Links, etc.
    $text = preg_replace('/^# (.*?)$/m', '<h1 class="font-bold text-3xl mt-6 mb-3 text-white border-b-2 border-blue-400 pb-2">$1</h1>', $text);
    $text = preg_replace('/^## (.*?)$/m', '<h2 class="font-bold text-2xl mt-5 mb-3 text-white border-b-2 border-blue-400 pb-2">$1</h2>', $text);
    $text = preg_replace('/^### (.*?)$/m', '<h3 class="font-bold text-xl mt-4 mb-2 text-white border-b border-blue-300 pb-1">$1</h3>', $text);
    $text = preg_replace('/\[(.*?)\]\((.*?)\)/s', '<a href="$2" target="_blank" class="text-blue-400 hover:text-blue-300 hover:underline">$1</a>', $text);
    $text = preg_replace('/\*\*(.*?)\*\*/s', '<strong class="font-bold text-white">$1</strong>', $text);
    $text = preg_replace('/`(.*?)`/s', '<code class="bg-gray-800 px-2 py-1 rounded text-green-400 font-mono text-sm border border-gray-700">$1</code>', $text);
    
    // Add text color to regular paragraphs
    $text = preg_replace('/^(?!<h|<pre|<div|<ul|<ol|<li|<a|<strong|<code|<br)(.+)$/m', '<p class="text-gray-200 leading-relaxed mb-3">$1</p>', $text);

    // Restore the code blocks
    foreach ($codeBlocks as $placeholder => $html) {
        $text = str_replace($placeholder, $html, $text);
    }

    return $text;
}
?>
