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

  document.addEventListener("DOMContentLoaded", () => {
  const urlParams = new URLSearchParams(window.location.search);
  const receiverId = urlParams.get('receiver_id');
  document.getElementById("receiver-id").value = receiverId;

  const messageList = document.getElementById("message-list");

  function loadMessages() {
    fetch(`get_messages.php?other_user_id=${receiverId}`)
      .then(res => res.json())
      .then(messages => {
        messageList.innerHTML = '';
        messages.forEach(msg => {
          const div = document.createElement('div');
          div.classList.add('message');
          div.classList.add(msg.sender_id == receiverId ? 'them' : 'me');
          div.textContent = msg.content;
          messageList.appendChild(div);
        });
        messageList.scrollTop = messageList.scrollHeight;
      });
  }

  document.getElementById('message-form').addEventListener('submit', e => {
    e.preventDefault();
    const formData = new FormData(e.target);

    fetch('send_message.php', {
      method: 'POST',
      body: formData
    })
      .then(res => res.text())
      .then(response => {
        if (response.includes("Message sent")) {
          e.target.reset();
          loadMessages();
        } else {
          alert("Failed to send: " + response);
        }
      });
  });

  loadMessages();
});