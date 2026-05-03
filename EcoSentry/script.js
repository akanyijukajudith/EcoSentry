function showToast(message, type = 'success') {
  const existing = document.querySelector('.toast-message');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.className = `toast-message toast-${type}`;
  toast.textContent = message;
  document.body.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('visible');
  }, 50);
  setTimeout(() => {
    toast.classList.remove('visible');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

function setupPickupForm() {
  const form = document.querySelector('#pickupForm');
  if (!form) return;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const name = form.querySelector('#full_name').value.trim();
    const phone = form.querySelector('#phone').value.trim();
    const location = form.querySelector('#location').value.trim();
    const wasteType = form.querySelector('#category').value;

    if (!name || !phone || !location || !wasteType) {
      return showToast('Please complete all required fields.', 'error');
    }

    showToast('Submitting your pickup request...', 'success');

    const formData = new FormData(form);
    try {
      const response = await fetch('submit.php', {
        method: 'POST',
        body: formData
      });
      if (response.ok) {
        showToast('Your pickup request has been submitted successfully!', 'success');
        form.reset();
      } else {
        showToast('There was an error submitting your request. Please try again.', 'error');
      }
    } catch (error) {
      showToast('Network error. Please check your connection and try again.', 'error');
    }
  });
}

function setupRequestSearch() {
  const search = document.querySelector('#requestSearch');
  const table = document.querySelector('#requestsTable');
  if (!search || !table) return;

  search.addEventListener('input', () => {
    const query = search.value.toLowerCase();
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach((row) => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(query) ? '' : 'none';
    });
  });
}

function animateCards() {
  const cards = Array.from(document.querySelectorAll('.cards .card'));
  cards.forEach((card, index) => {
    card.style.opacity = 0;
    setTimeout(() => {
      card.style.opacity = 1;
      card.style.transform = 'translateY(0)';
    }, 150 * index);
  });
}

function startImageSlideshow() {
  const hero = document.querySelector('.hero');
  const slides = Array.from(document.querySelectorAll('.hero-slide'));
  if (!hero || slides.length < 2) return;

  const images = [
    'images/647729.jpg',
    'images/Disposal (2).jpg',
    'images/Disposal.jpg',
    'images/Pickup.jpg',
    'images/Pickup2.jpg',
    'images/Pickup3.jpg',
    'images/Recyclin 2.jpg',
    'images/Recycling.jpg'
  ];

  let currentIndex = 0;
  let activeSlide = 0;
  slides[0].style.backgroundImage = `url(${images[currentIndex]})`;
  slides[0].classList.add('active');

  setInterval(() => {
    const nextIndex = (currentIndex + 1) % images.length;
    const nextSlide = slides[1 - activeSlide];

    nextSlide.style.backgroundImage = `url(${images[nextIndex]})`;
    nextSlide.classList.add('active');
    slides[activeSlide].classList.remove('active');

    activeSlide = 1 - activeSlide;
    currentIndex = nextIndex;
  }, 5000);
}

document.addEventListener('DOMContentLoaded', () => {
  setupPickupForm();
  setupRequestSearch();
  animateCards();
  startImageSlideshow();

  // Check for success message in URL
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('status') === 'success') {
    showToast('Your pickup request has been submitted successfully!', 'success');
    // Remove the query param from URL
    window.history.replaceState(null, null, window.location.pathname);
  }
});