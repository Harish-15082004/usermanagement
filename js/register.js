$(document).ready(function () {
    $("#registerForm").on("submit", function (e) {
        e.preventDefault();

        const password = $("#password").val();
        const confirmPassword = $("#confirmPassword").val();

        if (password !== confirmPassword) {
            alert("Passwords do not match");
            return;
        }

        $.ajax({
            url: "php/register.php",
            type: "POST",
            dataType: "json",
            data: {
                name: $("#name").val().trim(),
                email: $("#email").val().trim(),
                password: password
            },
            success: function (response) {
                alert(response.message);
                if (response.status === "success") {
                    window.location.href = "login.html";
                }
            },
            error: function () {
                alert("Request failed");
            }
        });
    });
});