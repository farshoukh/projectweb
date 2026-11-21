const restaurants = [
  {
    name: "Olive & Thyme", // Restaurant name
    cuisine: "Mediterranean · Casual dining",  // Restaurant cuisine and category
    description: "Seasonal plates, fresh ingredients, and all your comfort-food favorites.", // Restaurant description
    rating: "★ 4.9", // Restaurant rating
    image: "https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=900&q=85" // Restaurant image URL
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


// Get the restaurant grid element from the HTML
const restaurantGrid = document.getElementById("restaurant-grid");

let cardsHTML = ""; // 1. Create an empty string


// Loop through all restaurants in the restaurants array
for (let i = 0; i < restaurants.length; i++) {

  // Get the current restaurant using its index
  const restaurant = restaurants[i];


  // 2. Append to the string in memory (fast, no DOM re-rendering)
  cardsHTML +=
    // Add a restaurant card to the grid using its information
    `
    <div class="restaurant-card">
      <img class="restaurant-image" src="${restaurant.image}" alt="${restaurant.name}">

      <div class="restaurant-info">
        <div class="restaurant-meta">
          <h3>${restaurant.name}</h3>
          <span class="rating">${restaurant.rating}</span>
        </div>

        <p>${restaurant.description}</p>

        <div class="card-bottom">
          <span class="cuisine">${restaurant.cuisine}</span>
          <a class="view-menu" href="#">View menu →</a>
        </div>
      </div>
    </div>
  `;
}

// 3. Inject into the DOM once
restaurantGrid.innerHTML = cardsHTML;

const menuToggle = document.querySelector(".menu-toggle");
const navLinks = document.querySelector(".nav-links");

// Click the three horizontal lines: show or hide the links
menuToggle.addEventListener("click", () => {
  navLinks.classList.toggle("open");
});

// Click a link: close the menu
document.querySelectorAll(".nav-links a").forEach((link) => {
  link.addEventListener("click", () => {
    navLinks.classList.remove("open");
  });
});

document.getElementById("contact-form").addEventListener("submit", (event) => {
  document.getElementById("form-notice").textContent =
    "Thanks! This is a demo form and your message has not been sent.";
});

