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
