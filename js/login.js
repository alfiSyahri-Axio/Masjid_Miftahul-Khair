const form = document.getElementById("form-login");
const pesan = document.getElementById("pesan-login");

async function cekSesiAdmin() {
    try {
        const respon = await fetch("php/cek_sesi.php", { cache: "no-store" });
        const sesi = await parseJsonRespon(respon);
        if (sesi.admin_login) {
            window.location.href = "dashboard.html";
        }
    } catch {
        // Biarkan halaman login tetap tampil jika pengecekan sesi gagal
    }
}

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

        await parseJsonRespon(respon);

        window.location.href = "dashboard.html";
    } catch (galat) {
        pesan.textContent = galat.message;
    }
});

cekSesiAdmin();