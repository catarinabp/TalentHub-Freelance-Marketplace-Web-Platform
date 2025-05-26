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
    this.otherUserId = urlParams.get('user_id');
    
    const profileLink = document.getElementById('profileLink');

if (userId) {
    profileLink.href = `myprofile.html?user_id=${userId}`;
} else {
    profileLink.addEventListener('click', function(e) {
        e.preventDefault();
        alert('Please log in to access your profile');
        window.location.href = 'login.html';
      });
    }
    
    this.receiverIdInput.value = this.otherUserId;
    
    this.messageForm.addEventListener('submit', (e) => this.sendMessage(e));
    
    this.textArea.addEventListener('input', () => this.autoResizeTextarea());
    
    this.loadMessages();
    
    this.refreshInterval = setInterval(() => this.loadMessages(), 3000); // Poll every 3 seconds
  }
  
async loadMessages() {
  try {
    const response = await fetch(`get_messages.php?user_id=${this.otherUserId}`);
    const data = await response.json();
    
    if (data.success) {
      this.currentUserId = data.current_user_id;
      this.displayMessages(data.messages);
      this.updateHeader(data.other_user);
    } else {
      this.showError(data.error || 'Failed to load messages');
    }
  } catch (error) {
    this.showError('Network error loading messages');
  }
}
  
displayMessages(messages) {
  if (messages.length === 0) {
    this.messageList.innerHTML = '<div class="no-messages">No messages yet. Start the conversation!</div>';
    return;
  }
  
  this.messageList.innerHTML = '';
  
  messages.forEach(message => {
    const messageDiv = document.createElement('div');
    const isSent = message.sender_id == this.currentUserId;
    
    messageDiv.className = `message ${isSent ? 'sent' : 'received'}`;
    
    const timestamp = new Date(message.timestamp).toLocaleString();
    
    // Escape message content to prevent XSS
    messageDiv.innerHTML = `
      <div class="message-content">${this.escapeHtml(message.content)}</div>
      <div class="message-meta">${timestamp}</div>
    `;
    
    this.messageList.appendChild(messageDiv);
  });
  
  this.messageList.scrollTop = this.messageList.scrollHeight;
}
  
updateHeader(otherUser) {
  if (otherUser) {
    this.conversationTitle.textContent = `Chat with ${otherUser.full_name}`;
    this.userInfo.textContent = `@${otherUser.username}`;
  }
}

async sendMessage(e) {
  e.preventDefault();
  
  const content = this.textArea.value.trim();
  if (!content) return;
  
  // Disable inputs to prevent double submission
  this.submitBtn.disabled = true;
  this.textArea.disabled = true;
  
  try {
    const formData = new FormData(this.messageForm);
    const response = await fetch('send_message.php', {
      method: 'POST',
      body: formData
    });
    
    const data = await response.json();
    
    if (data.success) {
      this.textArea.value = '';
      this.autoResizeTextarea();
      this.loadMessages();
    } else {
      this.showError(data.error || 'Failed to send message');
    }
  } catch (error) {
    this.showError('Network error sending message');
  } finally {
    this.submitBtn.disabled = false;
    this.textArea.disabled = false;
    this.textArea.focus();
  }
}

autoResizeTextarea() {
  this.textArea.style.height = 'auto';
  this.textArea.style.height = Math.min(this.textArea.scrollHeight, 100) + 'px';
}

showError(message) {
  const errorDiv = document.createElement('div');
  errorDiv.className = 'error';
  errorDiv.textContent = message;
  
  const existingError = document.querySelector('.error');
  if (existingError) {
    existingError.remove();
  }
  
  this.messageList.parentNode.insertBefore(errorDiv, this.messageList);
  
  setTimeout(() => errorDiv.remove(), 5000);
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

