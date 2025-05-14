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