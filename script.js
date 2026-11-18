const restaurants = [
  {
    name: "Olive & Thyme",
    cuisine: "Mediterranean · Casual dining",
    description: "Seasonal plates, fresh ingredients, and all your comfort-food favorites.",
    rating: "★ 4.9",
    image: "https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=900&q=85"
  },
  {
    name: "The Daily Grind",
    cuisine: "Coffee · Bakery",
    description: "Your neighborhood spot for specialty coffee and freshly baked treats.",
    rating: "★ 4.8",
    image: "https://images.unsplash.com/photo-1559925393-8be0ec4767c8?w=900&q=85"
  },
  {
    name: "Bun & Co.",
    cuisine: "Burgers · American",
    description: "Juicy burgers, crispy sides, and deliciously simple ingredients.",
    rating: "★ 4.7",
    image: "https://images.unsplash.com/photo-1550547660-d9450f859349?w=900&q=85"
  }
];

const restaurantGrid = document.getElementById("restaurant-grid");
restaurantGrid.innerHTML = restaurants.map((restaurant) => `
  <article class="restaurant-card">
    <img class="restaurant-image" src="${restaurant.image}" alt="${restaurant.name}" loading="lazy">
    <div class="restaurant-info">
      <div class="restaurant-meta">
        <h3>${restaurant.name}</h3>
        <span class="rating">${restaurant.rating}</span>
      </div>
      <p>${restaurant.description}</p>
      <div class="card-bottom">
        <span class="cuisine">${restaurant.cuisine}</span>
        <a class="view-menu" href="#contact">View menu →</a>
      </div>
    </div>
  </article>
`).join("");

const menuToggle = document.querySelector(".menu-toggle");
const navLinks = document.querySelector(".nav-links");

menuToggle.addEventListener("click", () => {
  const isOpen = navLinks.classList.toggle("open");
  menuToggle.setAttribute("aria-expanded", String(isOpen));
});

document.querySelectorAll(".nav-links a").forEach((link) => {
  link.addEventListener("click", () => {
    navLinks.classList.remove("open");
    menuToggle.setAttribute("aria-expanded", "false");
  });
});

document.getElementById("contact-form").addEventListener("submit", (event) => {
  event.preventDefault();
  document.getElementById("form-notice").textContent =
    "Thanks! This is a demo form and your message has not been sent.";
});

document.getElementById("year").textContent = new Date().getFullYear();
