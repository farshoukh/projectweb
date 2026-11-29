const menuToggle = document.querySelector(".menu-toggle");
const navLinks = document.querySelector(".nav-links");

// Click the three horizontal lines: show or hide the links
menuToggle.addEventListener("click", () => {
  const isOpen = navLinks.classList.toggle("open");
  menuToggle.setAttribute("aria-expanded", isOpen);
});

// Click a link: close the menu
document.querySelectorAll(".nav-links a").forEach((link) => {
  link.addEventListener("click", () => {
    navLinks.classList.remove("open");
    menuToggle.setAttribute("aria-expanded", "false");
  });
});

const contactForm = document.getElementById("contact-form");
const formNotice = document.getElementById("form-notice");

contactForm?.addEventListener("submit", (event) => {
  event.preventDefault();
  formNotice.textContent =
    "Thanks! This is a demo form and your message has not been sent.";
});
