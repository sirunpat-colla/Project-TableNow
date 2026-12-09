document.addEventListener('DOMContentLoaded', () => {
  const hamburger = document.getElementById('hamburgerBtn');
  const mobileNav = document.getElementById('mobileNav');

  if (hamburger && mobileNav) {
    hamburger.addEventListener('click', () => {
      mobileNav.classList.toggle('show');
    });
  }

  document.querySelectorAll(".faq-item").forEach(item => {
    const btn = item.querySelector(".faq-question");

    btn.addEventListener("click", () => {
      item.classList.toggle("active");
      const answer = item.querySelector(".faq-answer");

      if (item.classList.contains("active")) {
        answer.style.maxHeight = answer.scrollHeight + "px";
        answer.style.paddingTop = "0.8rem";
      } else {
        answer.style.maxHeight = 0;
        answer.style.paddingTop = 0;
      }
    });
  });
});
