document.addEventListener('DOMContentLoaded', function () {
    const categoryButtons = document.querySelectorAll('.category-card');
    const categoryFilter = document.getElementById('categoryFilter');
  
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
  fetch(`search.php?term=${encodeURIComponent(term)}&category=${encodeURIComponent(cat)}&price=${encodeURIComponent(pri)}`)
  .then(response => response.json())
  .then(data => {
    console.log("Fetched data:", data); // Add this
    const results = document.getElementById("results");
    results.innerHTML = "";
    if (data.length === 0) {
      results.innerHTML = "<p>No results found.</p>";
    } else {
      data.forEach(item => {
        const div = document.createElement("div");
        div.innerHTML = `<strong>${item.name}</strong><br>Category: ${item.category}<br>Price: ${item.price}`;
        results.appendChild(div);
      });
    }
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
    // Get user ID from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    this.otherUserId = urlParams.get('user_id');
    
    if (!this.otherUserId) {
      this.showError('No user specified in URL');
      return;
    }
    
    this.receiverIdInput.value = this.otherUserId;
    
    // Set up form submission
    this.messageForm.addEventListener('submit', (e) => this.sendMessage(e));
    
    // Auto-resize textarea
    this.textArea.addEventListener('input', () => this.autoResizeTextarea());
    
    // Load initial messages
    this.loadMessages();
    
    // Set up auto-refresh every 3 seconds
    this.refreshInterval = setInterval(() => this.loadMessages(), 3000);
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
      
      messageDiv.innerHTML = `
        <div class="message-content">${this.escapeHtml(message.content)}</div>
        <div class="message-meta">${timestamp}</div>
      `;
      
      this.messageList.appendChild(messageDiv);
    });
    
    // Scroll to bottom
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
    
    // Disable form while sending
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
        this.loadMessages(); // Refresh messages immediately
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
    
    // Remove existing errors
    const existingError = document.querySelector('.error');
    if (existingError) {
      existingError.remove();
    }
    
    this.messageList.parentNode.insertBefore(errorDiv, this.messageList);
    
    // Auto-remove after 5 seconds
    setTimeout(() => errorDiv.remove(), 5000);
  }
  
  escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
  
  destroy() {
    if (this.refreshInterval) {
      clearInterval(this.refreshInterval);
    }
  }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', () => {
  window.messageSystem = new MessageSystem();
});

// Clean up on page unload
window.addEventListener('beforeunload', () => {
  if (window.messageSystem) {
    window.messageSystem.destroy();
  }
});
//Pop-up functionality for the user to change their profile picture
document.querySelectorAll('.editable-link').forEach(link => {
  link.addEventListener('click', event => {
    event.preventDefault();  // prevent default navigation

    // The div inside the link
    const div = link.querySelector('div');

    // Current text inside the div
    const currentText = div.textContent;

    // Prompt user for new value
    const newValue = prompt("Edit this field:", currentText);

    if (newValue !== null && newValue.trim() !== '') {
      div.textContent = newValue.trim();
    }
  });

  // Update account type display based on localStorage value on My Profile page
  // POR TESTAR!!!!!!
    window.addEventListener("DOMContentLoaded", () => {
    const accountTypeElement = document.getElementById("account-type");
    const userType = localStorage.getItem("accountType");

    if (accountTypeElement) {
      if (userType === "freelancer") {
        accountTypeElement.textContent = "Freelancer Account";
      } else {
        accountTypeElement.textContent = "Client Profile";
      }
    }
  });
});

// Replace your current JavaScript with this

function changeProfileImage() {
    const fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'image/*';
    
    fileInput.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
            const profileImage = document.querySelector('.imagem');
            
            // Show image immediately
            const reader = new FileReader();
            reader.onload = function(e) {
                profileImage.style.backgroundImage = `url(${e.target.result})`;
                profileImage.style.backgroundSize = 'cover';
                profileImage.style.backgroundPosition = 'center';
            };
            reader.readAsDataURL(file);
            
            // Upload to database
            const formData = new FormData();
            formData.append('profile_image', file);
            
            fetch('upload_profile_image.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Image saved to database!');
                } else {
                    alert('Failed to save image: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Upload error:', error);
                alert('Failed to upload image');
            });
        }
    };
    
    fileInput.click();
}