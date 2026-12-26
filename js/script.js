$(document).ready(function () {
    const MAX_PHOTO_SIZE = 2 * 1024 * 1024; // 2 MB in bytes
    const ALLOWED_PHOTO_TYPES = ["image/jpeg", "image/png"];
    const ALLOWED_PHOTO_EXT = /\.(jpe?g|png)$/i;

    /**
     * Display an inline validation error message below a field.
     */
    function showError($target, errSelector, message) {
        $target.addClass("is-invalid");
        $(errSelector).text(message).addClass("visible");
        return false;
    }

    /**
     * Clear any existing error styling and message for a field.
     */
    function clearError($target, errSelector) {
        $target.removeClass("is-invalid");
        $(errSelector).text("").removeClass("visible");
        return true;
    }

    function validateFullName() {
        const $el = $("#full_name");
        const val = $.trim($el.val());
        if (!val) {
            return showError($el, "#err-full_name", "Full name is required.");
        }
        if (val.length < 2 || !/^[a-zA-Z.\s'-]+$/.test(val)) {
            return showError($el, "#err-full_name", "Enter a valid name using letters only.");
        }
        return clearError($el, "#err-full_name");
    }

    function validateDob() {
        const $el = $("#dob");
        const val = $el.val();
        if (!val) {
            return showError($el, "#err-dob", "Date of birth is required.");
        }
        const selectedDate = new Date(val + "T00:00:00");
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (isNaN(selectedDate.getTime()) || selectedDate > today) {
            return showError($el, "#err-dob", "Date of birth cannot be in the future.");
        }
        return clearError($el, "#err-dob");
    }

    function validateGender() {
        const $group = $("#gender-group");
        if ($('input[name="gender"]:checked').length === 0) {
            return showError($group, "#err-gender", "Please select your gender.");
        }
        return clearError($group, "#err-gender");
    }

    function validateEmail() {
        const $el = $("#email");
        const val = $.trim($el.val());
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        if (!val) {
            return showError($el, "#err-email", "Email address is required.");
        }
        if (!emailRegex.test(val)) {
            return showError($el, "#err-email", "Enter a valid email address.");
        }
        return clearError($el, "#err-email");
    }

    function validateMobile() {
        const $el = $("#mobile");
        const val = $.trim($el.val());
        if (!val) {
            return showError($el, "#err-mobile", "Mobile number is required.");
        }
        if (!/^\d{10}$/.test(val)) {
            return showError($el, "#err-mobile", "Mobile number must be exactly 10 digits.");
        }
        return clearError($el, "#err-mobile");
    }

    function validateAddress() {
        const $el = $("#address");
        const val = $.trim($el.val());
        if (!val) {
            return showError($el, "#err-address", "Residential address is required.");
        }
        if (val.length < 5) {
            return showError($el, "#err-address", "Please enter a complete address.");
        }
        return clearError($el, "#err-address");
    }

    function validateState() {
        const $el = $("#state");
        const val = $.trim($el.val());
        if (!val) {
            return showError($el, "#err-state", "State is required.");
        }
        if (!/^[a-zA-Z\s&-]+$/.test(val)) {
            return showError($el, "#err-state", "Enter a valid state name.");
        }
        return clearError($el, "#err-state");
    }

    function validatePincode() {
        const $el = $("#pincode");
        const val = $.trim($el.val());
        if (!val) {
            return showError($el, "#err-pincode", "Pincode is required.");
        }
        if (!/^\d{6}$/.test(val)) {
            return showError($el, "#err-pincode", "Pincode must be exactly 6 digits.");
        }
        return clearError($el, "#err-pincode");
    }

    function validateQualification() {
        const $el = $("#qualification");
        if (!$el.val()) {
            return showError($el, "#err-qualification", "Please select your qualification.");
        }
        return clearError($el, "#err-qualification");
    }

    function validateCourse() {
        const $el = $("#course");
        if (!$el.val()) {
            return showError($el, "#err-course", "Please select a course.");
        }
        return clearError($el, "#err-course");
    }

    function validateSkills() {
        const $group = $("#skills-group");
        if ($('input[name="skills[]"]:checked').length === 0) {
            return showError($group, "#err-skills", "Select at least one skill.");
        }
        return clearError($group, "#err-skills");
    }

    function resetPhotoPreview() {
        $("#photoPreview").attr("src", "");
        $("#photoPreviewBox").removeClass("has-image");
    }

    function validatePhoto(renderPreview) {
        const $el = $("#photo");
        const fileInput = $el[0];

        if (!fileInput.files || fileInput.files.length === 0) {
            resetPhotoPreview();
            return showError($el, "#err-photo", "Please upload your passport-size photo.");
        }

        const file = fileInput.files[0];
        const validType = ALLOWED_PHOTO_TYPES.includes(file.type) || ALLOWED_PHOTO_EXT.test(file.name);

        if (!validType) {
            resetPhotoPreview();
            return showError($el, "#err-photo", "Only JPG or PNG images are allowed.");
        }

        if (file.size >= MAX_PHOTO_SIZE) {
            resetPhotoPreview();
            return showError($el, "#err-photo", "Photo size must be under 2 MB.");
        }

        // Render live thumbnail preview when file changes
        if (renderPreview) {
            const reader = new FileReader();
            reader.onload = function (e) {
                $("#photoPreview").attr("src", e.target.result);
                $("#photoPreviewBox").addClass("has-image");
            };
            reader.readAsDataURL(file);
        }

        return clearError($el, "#err-photo");
    }

    function validateDeclaration() {
        const $el = $("#declaration");
        const $box = $el.closest(".declaration-box");
        if (!$el.is(":checked")) {
            return showError($box, "#err-declaration", "You must accept the declaration before submitting.");
        }
        return clearError($box, "#err-declaration");
    }

    // Live field-level validation listeners
    $("#full_name").on("blur input", validateFullName);
    $("#dob").on("blur change", validateDob);
    $('input[name="gender"]').on("change", validateGender);
    $("#email").on("blur input", validateEmail);
    $("#mobile").on("blur input", validateMobile);
    $("#address").on("blur input", validateAddress);
    $("#state").on("blur input", validateState);
    $("#pincode").on("blur input", validatePincode);
    $("#qualification").on("change blur", validateQualification);
    $("#course").on("change blur", validateCourse);
    $('input[name="skills[]"]').on("change", validateSkills);
    $("#photo").on("change", function () {
        validatePhoto(true);
    });
    $("#declaration").on("change", validateDeclaration);

    // Full form validation on submit
    $("#registrationForm").on("submit", function (e) {
        const checks = [
            validateFullName(),
            validateDob(),
            validateGender(),
            validateEmail(),
            validateMobile(),
            validateAddress(),
            validateState(),
            validatePincode(),
            validateQualification(),
            validateCourse(),
            validateSkills(),
            validatePhoto(false),
            validateDeclaration()
        ];

        if (checks.includes(false)) {
            e.preventDefault();
            const $firstError = $(".is-invalid").first();
            if ($firstError.length) {
                $("html, body").animate({
                    scrollTop: $firstError.offset().top - 40
                }, 300);
            }
        }
    });

    // Clear errors and preview when resetting the form
    $("#registrationForm").on("reset", function () {
        setTimeout(function () {
            $(".is-invalid").removeClass("is-invalid");
            $(".error-msg").text("").removeClass("visible");
            resetPhotoPreview();
        }, 0);
    });
});
