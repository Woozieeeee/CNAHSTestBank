<!-- Chatbot FAB -->
<style>
    .chatbot-fab {
        display: flex !important;
        visibility: visible !important;
        opacity: 1 !important;
        z-index: 99999 !important;
    }
    .chatbot-modal {
        z-index: 100000 !important;
    }
</style>
<button class="chatbot-fab" id="chatbotFab">
    <i class="fas fa-robot"></i>
</button>

<!-- Chatbot Modal -->
<div class="chatbot-modal" id="chatbotModal">
    <div class="chatbot-header">
        <div class="chatbot-header-left">
            <div class="chatbot-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="chatbot-status">
                <div class="chatbot-name">Faculty AI Assistant</div>
                <div class="chatbot-online">
                    <span class="status-dot"></span>
                    Always here to help
                </div>
            </div>
        </div>
        <button class="chatbot-close" id="chatbotClose">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="chatbot-messages" id="chatbotMessages">
        <div class="chat-message bot">
            <div class="message-avatar bot">
                <i class="fas fa-robot"></i>
            </div>
            <div class="message-content">
                <div class="message-bubble bot">
                    Hi! I'm your Faculty AI Assistant. I'm here to help you navigate the examination system and answer any questions you have. How can I assist you today?
                </div>
            </div>
        </div>
    </div>

    <div class="quick-replies active" id="quickReplies">
        <!-- Quick replies will be injected by JavaScript -->
    </div>
</div>
