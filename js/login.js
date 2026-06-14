$(document).ready(function () {
    $("#loginForm").on("submit", function (e) {
        e.preventDefault();

        const email = $("#email").val().trim();
        const password = $("#password").val().trim();

        $.ajax({
            url: "php/login.php",
            type: "POST",
            dataType: "json",
            data: {
                email: email,
                password: password
            },
            success: function (res) {
                if (res.status === "error") {
                    alert(res.message);
                    return;
                }

                localStorage.setItem("token", res.token);
                alert(res.message);
                window.location.href = "profile.html";
            },
            error: function (xhr) {
                console.log(xhr.responseText);
                alert("Unable to log in");
            }
        });
    });
});
//nFcrIU03b11MD0wb
//