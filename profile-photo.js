
document.addEventListener("DOMContentLoaded", function () {

    // Find all profile avatars on the current page
    const avatars = document.querySelectorAll(
        ".profile-avatar[data-user-id], .avatar-large[data-user-id]"
    );

    avatars.forEach(function (avatar) {

        const userId = avatar.dataset.userId;

        if (!userId) return;

        // Must match the storage key used in settings.js
        const storageKey = "gastrack_profile_photo_" + userId;

        // Retrieve saved profile photo
        const savedPhoto = localStorage.getItem(storageKey);

        if (!savedPhoto) return;

        // Clear old initials
        avatar.innerHTML = "";

        // Display saved photo
        const img = document.createElement("img");

        img.src = savedPhoto;
        img.alt = "Profile Photo";

        img.style.width = "100%";
        img.style.height = "100%";
        img.style.objectFit = "cover";
        img.style.display = "block";
        img.style.borderRadius = "inherit";

        avatar.appendChild(img);

        // Remove purple background when photo exists
        avatar.style.background = "transparent";
        avatar.style.padding = "0";
        avatar.style.overflow = "hidden";

    });

});
