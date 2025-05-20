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