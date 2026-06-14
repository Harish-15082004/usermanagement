$(document).ready(function () {
    function redirectToLogin() {
        localStorage.removeItem("token");
        window.location.href = "login.html";
    }

    const token = localStorage.getItem("token");

    if (!token) {
        alert("Login required");
        redirectToLogin();
        return;
    }

    function loadProfile() {
        $.ajax({
            url: "php/profile.php",
            type: "GET",
            dataType: "json",
            data: { token: token },
            success: function (response) {
                if (response.status === "error") {
                    alert(response.message);
                    redirectToLogin();
                    return;
                }

                if (response.data) {
                    $("#name").val(response.data.name || "");
                    $("#email").val(response.data.email || "");
                    $("#age").val(response.data.age || "");
                    $("#dob").val(response.data.dob || "");
                    $("#phone").val(response.data.phone || "");
                }
            },
            error: function () {
                alert("Unable to load profile");
            }
        });
    }

    $("#logoutBtn").on("click", function () {
        if (confirm("Are you sure you want to logout?")) {
            redirectToLogin();
        }
    });

    $("#profileForm").on("submit", function (e) {
        e.preventDefault();

        $.ajax({
            url: "php/profile.php?token=" + encodeURIComponent(token),
            type: "POST",
            contentType: "application/json",
            dataType: "json",
            data: JSON.stringify({
                name: $("#name").val().trim(),
                age: $("#age").val(),
                dob: $("#dob").val(),
                phone: $("#phone").val().trim()
            }),
            success: function (response) {
                alert(response.message);
                if (response.status === "success") {
                    loadProfile();
                }
            },
            error: function () {
                alert("Unable to update profile");
            }
        });
    });

    loadProfile();
});