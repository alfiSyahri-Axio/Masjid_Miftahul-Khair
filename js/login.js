const form = document.getElementById("form-login");
const pesan = document.getElementById("pesan-login");

form.addEventListener("submit", async (e) => {
    e.preventDefault();
    pesan.textContent = "";

    try {
        const respon = await fetch("php/login.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                username: document.getElementById("username").value.trim(),
                password: document.getElementById("password").value
            })
        });

        const hasil = await respon.json();

        if (!respon.ok) {
            throw new Error(hasil.error || "Gagal masuk");
        }

        window.location.href = "dashboard.html";
    } catch (galat) {
        pesan.textContent = galat.message;
    }
});