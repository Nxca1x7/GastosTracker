document.addEventListener("DOMContentLoaded", () => {
  if (typeof lucide !== "undefined") {
    lucide.createIcons();
  }
});

// Function to handle switching tabs
function switchTab(tabId, element) {
  // 1. Remove 'active' class from all sidebar links
  const sidebarLinks = document.querySelectorAll(".sidebar-link");
  sidebarLinks.forEach((link) => {
    // Don't remove active from logout just in case
    if (!link.classList.contains("logout")) {
      link.classList.remove("active");
    }
  });

  // 2. Add 'active' class to the clicked link
  element.classList.add("active");

  // 3. Hide all tab contents
  const tabContents = document.querySelectorAll(".tab-content");
  tabContents.forEach((content) => {
    content.classList.remove("active");
  });

  // 4. Show the correct tab content
  const targetTab = document.getElementById(`tab-${tabId}`);
  if (targetTab) {
    targetTab.classList.add("active");
  }
}

// ==========================================
// PROFILE PHOTO CHANGE FUNCTIONALITY
// ==========================================

document.addEventListener("DOMContentLoaded", function () {
  const changePhotoBtn = document.getElementById("changePhotoBtn");
  const photoInput = document.getElementById("photoInput");
  const profileAvatar = document.getElementById("profileAvatar");
  const headerAvatar = document.getElementById("headerProfileAvatar");
  const removePhotoBtn = document.getElementById("removePhotoBtn");

  if (!changePhotoBtn || !photoInput || !profileAvatar) {
    return;
  }

  // Unique storage key for each logged-in user
  const userId = profileAvatar.dataset.userId;
  const storageKey = "gastrack_profile_photo_" + userId;

  // Save the original initials
  const originalInitials = profileAvatar.dataset.initials;

  // Load previously saved photo
  const savedPhoto = localStorage.getItem(storageKey);

  // Display selected photo
  function displayPhoto(photo) {
    profileAvatar.innerHTML = "";

    const image = document.createElement("img");
    image.src = photo;
    image.alt = "Profile Photo";

    image.style.width = "100%";
    image.style.height = "100%";
    image.style.objectFit = "cover";
    image.style.borderRadius = "20px";

    profileAvatar.appendChild(image);

    // Update small avatar in navigation
    if (headerAvatar) {
      headerAvatar.innerHTML = "";

      const headerImage = document.createElement("img");
      headerImage.src = photo;
      headerImage.alt = "Profile Photo";

      headerImage.style.display = "block";

      headerImage.style.width = "100%";
      headerImage.style.height = "100%";
      headerImage.style.objectFit = "cover";
      headerImage.style.borderRadius = "inherit";

      headerAvatar.style.background = "transparent";
      headerAvatar.style.padding = "0";
      headerAvatar.style.overflow = "hidden";

      headerAvatar.appendChild(headerImage);
    }

    removePhotoBtn.style.display = "inline-block";
  }

  // Restore saved photo when page loads
  if (savedPhoto) {
    displayPhoto(savedPhoto);
  }

  // Open computer file explorer
  changePhotoBtn.addEventListener("click", function () {
    photoInput.click();
  });

  // Select and preview image
  photoInput.addEventListener("change", function (event) {
    const file = event.target.files[0];

    if (!file) return;

    // Validate image format
    const allowedTypes = ["image/jpeg", "image/png"];

    if (!allowedTypes.includes(file.type)) {
      alert("Please select a JPG or PNG image.");
      photoInput.value = "";
      return;
    }

    // Validate image size (2MB maximum)
    if (file.size > 2 * 1024 * 1024) {
      alert("Image size must not exceed 2MB.");
      photoInput.value = "";
      return;
    }

    const reader = new FileReader();

    reader.onload = function (e) {
      const imageData = e.target.result;

      try {
        localStorage.setItem(storageKey, imageData);
        displayPhoto(imageData);
        alert("Profile photo updated successfully!");
      } catch (error) {
        alert("Unable to save this photo. Please choose a smaller image.");
      }
    };

    reader.readAsDataURL(file);
  });

  // Remove selected profile photo
  removePhotoBtn.addEventListener("click", function () {
    const confirmRemove = confirm(
      "Are you sure you want to remove your profile photo?",
    );

    if (!confirmRemove) return;

    localStorage.removeItem(storageKey);

    // Restore large avatar initials
    profileAvatar.innerHTML = originalInitials;

    // Restore small navigation avatar initials
    if (headerAvatar) {
      headerAvatar.innerHTML = headerAvatar.dataset.initials;
    }

    removePhotoBtn.style.display = "none";
    photoInput.value = "";

    alert("Profile photo removed successfully!");
  });
});



// ==========================================
// PASSWORD VISIBILITY TOGGLE
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    const toggleButtons = document.querySelectorAll(".toggle-pass");

    toggleButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const wrapper = button.closest(".password-wrapper");

            if (!wrapper) return;

            const passwordInput = wrapper.querySelector("input");

            if (!passwordInput) return;

            // If currently hidden, show the password
            if (passwordInput.type === "password") {

                passwordInput.type = "text";

                // Eye ON: password is visible
                button.classList.add("is-visible");
                button.setAttribute("aria-label", "Hide password");
                button.setAttribute("aria-pressed", "true");

            } else {

                // Eye OFF: password is hidden
                passwordInput.type = "password";

                button.classList.remove("is-visible");
                button.setAttribute("aria-label", "Show password");
                button.setAttribute("aria-pressed", "false");

            }

        });

    });

});

document.addEventListener("DOMContentLoaded", function() {
    // Silently run the bill checker every time the user loads a page
    fetch('check_bills.php')
        .then(response => response.text())
        .then(data => {
            // Optional: Log to console to see it working during your demo
            console.log("Background Bill Check:", data);
            
            // Refresh the notification bell count immediately after checking!
            if (typeof refreshUnreadCount === 'function') {
                refreshUnreadCount();
            }
        })
        .catch(error => console.error('Error checking bills:', error));
});