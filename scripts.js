// Wait until the DOM is fully loaded
document.addEventListener('DOMContentLoaded', function () {
    const categoryButtons = document.querySelectorAll('.category-card');
    const categoryFilter = document.getElementById('categoryFilter');
  
    // Add click listener to each category button to trigger filter form submission
    categoryButtons.forEach(button => {
      button.addEventListener('click', () => {
        const category = button.getAttribute('data-category');
        if (categoryFilter) {
          categoryFilter.value = category;
          document.getElementById('filterForm').submit();
        }
      });
    });
  });
  
class MessageSystem {
  constructor() {
    this.messageList = document.getElementById('message-list');
    this.messageForm = document.getElementById('message-form');
    this.receiverIdInput = document.getElementById('receiver-id');
    this.textArea = this.messageForm.querySelector('textarea');
    this.submitBtn = this.messageForm.querySelector('button');
    this.conversationTitle = document.getElementById('conversation-title');
    this.userInfo = document.getElementById('user-info');
    
    this.currentUserId = null;
    this.otherUserId = null;
    this.refreshInterval = null;
    
    this.init();
  }
  
  init() {
    const urlParams = new URLSearchParams(window.location.search);
    // Try to get user_id first, then fall back to receiver_id for backwards compatibility
    this.otherUserId = urlParams.get('user_id') || urlParams.get('receiver_id');
    
    if (!this.otherUserId) {
      this.showError('No recipient specified in URL');
      return;
    }
    
    // Set the receiver_id in the hidden form input
    this.receiverIdInput.value = this.otherUserId;
    
    // Profile link handling (if userId is defined elsewhere)
    const profileLink = document.getElementById('profileLink');
    if (profileLink) {
      if (typeof userId !== 'undefined' && userId) {
        profileLink.href = `myprofile.html?user_id=${userId}`;
      } else {
        profileLink.addEventListener('click', function(e) {
          e.preventDefault();
          alert('Please log in to access your profile');
          window.location.href = 'login.html';
        });
      }
    }
    
    this.messageForm.addEventListener('submit', (e) => this.sendMessage(e));
    this.textArea.addEventListener('input', () => this.autoResizeTextarea());
    
    // Load messages immediately
    this.loadMessages();
    
    // Set up auto-refresh every 3 seconds
    this.refreshInterval = setInterval(() => this.loadMessages(), 3000);
  }
  
  async loadMessages() {
    try {
      // Fixed: Use ReceiveM.php instead of get_messages.php
      const response = await fetch(`ReceiveM.php?user_id=${this.otherUserId}`);
      const data = await response.json();
      
      if (data.success) {
        this.currentUserId = data.current_user_id;
        this.displayMessages(data.messages);
        this.updateHeader(data.other_user);
      } else {
        this.showError(data.error || 'Failed to load messages');
      }
    } catch (error) {
      console.error('Error loading messages:', error);
      this.showError('Network error loading messages');
    }
  }
  
  displayMessages(messages) {
    if (messages.length === 0) {
      this.messageList.innerHTML = '<div class="no-messages">No messages yet. Start the conversation!</div>';
      return;
    }
    
    // Store current scroll position and existing message IDs to prevent animation on refresh
    const currentMessages = Array.from(this.messageList.querySelectorAll('.message')).map(msg => msg.dataset.messageId);
    const wasScrolledToBottom = this.messageList.scrollHeight - this.messageList.scrollTop <= this.messageList.clientHeight + 50;
    
    this.messageList.innerHTML = '';
    
    messages.forEach(message => {
      const messageDiv = document.createElement('div');
      const isSent = message.sender_id == this.currentUserId;
      
      messageDiv.className = `message ${isSent ? 'sent' : 'received'}`;
      messageDiv.dataset.messageId = message.message_id || message.id;
      
      // Format timestamp to show only date and hour:minute (no seconds)
      const date = new Date(message.timestamp);
      const timestamp = date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
      
      // Escape message content to prevent XSS
      messageDiv.innerHTML = `
        <div class="message-content">${this.escapeHtml(message.content)}</div>
        <div class="message-meta">
          <span class="time">${timestamp}</span>
        </div>
      `;
      
      // Add a class to prevent animation for existing messages
      if (currentMessages.includes(messageDiv.dataset.messageId)) {
        messageDiv.classList.add('no-animation');
      }
      
      this.messageList.appendChild(messageDiv);
    });
    
    // Only scroll to bottom if user was already at bottom or if there are new messages
    if (wasScrolledToBottom || currentMessages.length < messages.length) {
      this.messageList.scrollTop = this.messageList.scrollHeight;
    }
  }
  
  updateHeader(otherUser) {
    if (otherUser) {
      this.conversationTitle.textContent = `Chat with ${otherUser.full_name || otherUser.username}`;
      this.userInfo.textContent = `@${otherUser.username}`;
    } else {
      this.conversationTitle.textContent = 'Chat';
      this.userInfo.textContent = '';
    }
  }

  async sendMessage(e) {
    e.preventDefault();
    
    const content = this.textArea.value.trim();
    if (!content) {
      this.showError('Please enter a message');
      return;
    }
    
    // Disable inputs to prevent double submission
    this.submitBtn.disabled = true;
    this.textArea.disabled = true;
    this.submitBtn.textContent = 'Sending...';
    
    try {
      // Create FormData manually to ensure all data is included
      const formData = new FormData();
      formData.append('receiver_id', this.otherUserId);
      formData.append('content', content);
      
      const response = await fetch('SendM.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        this.textArea.value = '';
        this.autoResizeTextarea();
        // Immediately reload messages to show the new message
        this.loadMessages();
      } else {
        this.showError(data.error || 'Failed to send message');
      }
    } catch (error) {
      console.error('Error sending message:', error);
      this.showError('Network error sending message');
    } finally {
      this.submitBtn.disabled = false;
      this.textArea.disabled = false;
      this.submitBtn.textContent = 'Send';
      this.textArea.focus();
    }
  }

  autoResizeTextarea() {
    this.textArea.style.height = 'auto';
    this.textArea.style.height = Math.min(this.textArea.scrollHeight, 100) + 'px';
  }

  showError(message) {
    console.error('Message System Error:', message);
    
    // Remove existing errors
    const existingErrors = document.querySelectorAll('.message-error');
    existingErrors.forEach(error => error.remove());
    
    // Create new error message
    const errorDiv = document.createElement('div');
    errorDiv.className = 'message-error';
    errorDiv.style.cssText = `
      background: #ff4444;
      color: white;
      padding: 10px;
      margin: 10px 0;
      border-radius: 5px;
      text-align: center;
    `;
    errorDiv.textContent = message;
    
    // Insert error before message list
    this.messageList.parentNode.insertBefore(errorDiv, this.messageList);
    
    // Auto-remove error after 5 seconds
    setTimeout(() => {
      if (errorDiv.parentNode) {
        errorDiv.remove();
      }
    }, 5000);
  }

  // Escapes HTML to prevent XSS attacks
  escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  destroy() {
    // Clear polling interval to avoid memory leaks
    if (this.refreshInterval) {
      clearInterval(this.refreshInterval);
      this.refreshInterval = null;
    }
  }
}

// Initialize the message system
document.addEventListener('DOMContentLoaded', () => { 
  window.messageSystem = new MessageSystem();
});

// Clean up the message system on page unload
window.addEventListener('beforeunload', () => { 
  if (window.messageSystem) {
    window.messageSystem.destroy();
  }
});

// Function to mark order as completed
function markAsCompleted(orderId) {
    if (confirm('Are you sure you want to mark this order as completed?')) {
        // Show loading state
        const button = document.querySelector(`button[data-order-id="${orderId}"]`);
        button.disabled = true;
        button.textContent = 'Processing...';
        
        // Send request to server
        fetch('update_order_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `order_id=${orderId}&new_status=completed&csrf_token=${document.querySelector('meta[name="csrf-token"]').content}`
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Update the UI
                const orderItem = button.closest('.order-item');
                orderItem.querySelector('.order-status').textContent = 'completed';
                orderItem.querySelector('.order-status').className = 'order-status status-completed';
                button.remove();
            } else {
                throw new Error(data.message || 'Unknown error occurred');
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            button.disabled = false;
            button.textContent = 'Complete Order';
        });
    }
}

// Event delegation for dynamically loaded buttons
document.addEventListener('DOMContentLoaded', function() {
    document.body.addEventListener('click', function(e) {
        if (e.target.classList.contains('complete-order-btn')) {
            const orderId = e.target.getAttribute('data-order-id');
            markAsCompleted(orderId);
        }
    });
});