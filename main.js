// Front-end validation for Days per Week in Admin Panel & Phone number in Enrollment
const daysInput = document.querySelector("#days_per_week");
const daysMessage = document.querySelector("#days-message");

function checkDays() {
  let val = Number(daysInput.value);
  if (daysInput.value === "") {
    daysMessage.textContent = "";
    daysInput.classList.remove("invalid");
  } else if (val < 1 || val > 7) {
    daysMessage.textContent = "Days per week must be between 1 and 7";
    daysInput.classList.add("invalid");
  } else {
    daysMessage.textContent = "";
    daysInput.classList.remove("invalid");
  }
}

if (daysInput) {
  daysInput.addEventListener("input", checkDays);
}

const phoneInput = document.querySelector("#phone");
const phoneMessage = document.querySelector("#phone-message");
let phonePattern = /^(\+254|0)[17][0-9]{8}$/;

function checkPhone() {
  let cleaned = phoneInput.value.replace(/\s+/g, "");
  if (cleaned === "" || phonePattern.test(cleaned)) {
    phoneMessage.textContent = "";
    phoneInput.classList.remove("invalid");
  } else {
    phoneMessage.textContent = "Enter a valid Kenyan phone number (e.g. 0720000000)";
    phoneInput.classList.add("invalid");
  }
}

if (phoneInput) {
  phoneInput.addEventListener("blur", checkPhone);
}
