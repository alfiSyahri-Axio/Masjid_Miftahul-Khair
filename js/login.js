const pesan = document.getElementById("pesan-login");
const statusFirebase = document.getElementById("status-firebase");
const tombolAuth = document.querySelectorAll("#masuk-google, #kirim-kode, #verifikasi-kode, #masuk-email, #daftar-email, #lupa-sandi");
const peranAkun = document.getElementById("peran-akun");
let autentikasi;
let hasilKonfirmasiTelepon;
let recaptchaVerifier;

function tampilkanPesan(teks, jenis = "galat") {
    pesan.textContent = teks;
    pesan.className = jenis === "info" ? "pesan-info" : "pesan-galat";
}

function pesanGalatFirebase(galat) {
    const pesanError = {
        "auth/invalid-phone-number": "Nomor HP harus memakai format internasional, misalnya +628123456789.",
        "auth/too-many-requests": "Terlalu banyak percobaan. Silakan coba lagi nanti.",
        "auth/invalid-credential": "Email atau kata sandi salah.",
        "auth/weak-password": "Kata sandi minimal 6 karakter.",
        "auth/email-already-in-use": "Email sudah terdaftar. Silakan masuk atau gunakan fitur lupa sandi.",
        "auth/popup-closed-by-user": "Jendela login Google ditutup sebelum selesai."
    };
    return pesanError[galat.code] || galat.message || "Autentikasi gagal. Silakan coba lagi.";
}

async function selesaikanLogin(pengguna) {
    const idToken = await pengguna.getIdToken();
    const respon = await fetch("php/firebase-session.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            idToken,
            role: peranAkun.value,
            name: document.getElementById("nama-akun").value.trim()
        })
    });
    const hasil = await parseJsonRespon(respon);
    window.location.href = hasil.redirect;
}

function tanganiGalat(galat) {
    tampilkanPesan(pesanGalatFirebase(galat));
}

document.getElementById("masuk-google").addEventListener("click", async () => {
    tampilkanPesan("");
    try {
        const penyedia = new firebase.auth.GoogleAuthProvider();
        const hasil = await autentikasi.signInWithPopup(penyedia);
        await selesaikanLogin(hasil.user);
    } catch (galat) {
        tanganiGalat(galat);
    }
});

document.getElementById("kirim-kode").addEventListener("click", async () => {
    tampilkanPesan("");
    try {
        if (!recaptchaVerifier) {
            recaptchaVerifier = new firebase.auth.RecaptchaVerifier("recaptcha-container", { size: "invisible" });
        }
        hasilKonfirmasiTelepon = await autentikasi.signInWithPhoneNumber(
            document.getElementById("nomor-hp").value.trim(),
            recaptchaVerifier
        );
        document.getElementById("verifikasi-otp").hidden = false;
        tampilkanPesan("Kode OTP telah dikirim. Masukkan kode untuk melanjutkan.", "info");
    } catch (galat) {
        tanganiGalat(galat);
        if (recaptchaVerifier) {
            recaptchaVerifier.clear();
            recaptchaVerifier = null;
        }
    }
});

document.getElementById("verifikasi-kode").addEventListener("click", async () => {
    tampilkanPesan("");
    try {
        const hasil = await hasilKonfirmasiTelepon.confirm(document.getElementById("kode-otp").value.trim());
        await selesaikanLogin(hasil.user);
    } catch (galat) {
        tanganiGalat(galat);
    }
});

document.getElementById("masuk-email").addEventListener("click", async () => {
    tampilkanPesan("");
    try {
        const hasil = await autentikasi.signInWithEmailAndPassword(
            document.getElementById("email-akun").value.trim(),
            document.getElementById("password-akun").value
        );
        await selesaikanLogin(hasil.user);
    } catch (galat) {
        tanganiGalat(galat);
    }
});

document.getElementById("daftar-email").addEventListener("click", async () => {
    tampilkanPesan("");
    if (peranAkun.value !== "jamaah") {
        tampilkanPesan("Pendaftaran mandiri hanya tersedia untuk jamaah. Akun pengurus harus disiapkan oleh pengurus utama.");
        return;
    }

    try {
        const nama = document.getElementById("nama-akun").value.trim();
        if (!nama) {
            tampilkanPesan("Nama jamaah wajib diisi untuk membuat akun.");
            return;
        }
        const hasil = await autentikasi.createUserWithEmailAndPassword(
            document.getElementById("email-akun").value.trim(),
            document.getElementById("password-akun").value
        );
        await hasil.user.updateProfile({ displayName: nama });
        await hasil.user.sendEmailVerification();
        await autentikasi.signOut();
        tampilkanPesan("Tautan verifikasi telah dikirim ke email. Verifikasi dahulu, lalu masuk kembali.", "info");
    } catch (galat) {
        tanganiGalat(galat);
    }
});

document.getElementById("lupa-sandi").addEventListener("click", async () => {
    tampilkanPesan("");
    try {
        await autentikasi.sendPasswordResetEmail(document.getElementById("email-akun").value.trim());
        tampilkanPesan("Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.", "info");
    } catch (galat) {
        if (galat.code === "auth/user-not-found") {
            tampilkanPesan("Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.", "info");
        } else {
            tanganiGalat(galat);
        }
    }
});

document.getElementById("form-login").addEventListener("submit", async (e) => {
    e.preventDefault();
    tampilkanPesan("");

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
        tampilkanPesan(galat.message);
    }
});

async function siapkanFirebase() {
    try {
        const respon = await fetch("php/firebase-config.php");
        const konfigurasi = await parseJsonRespon(respon);
        if (!konfigurasi.configured) {
            statusFirebase.textContent = "Login Google, HP, dan email belum aktif. Pengurus perlu mengisi konfigurasi Firebase pada server.";
            statusFirebase.className = "pesan-info";
            return;
        }

        if (!window.firebase) {
            throw new Error("Firebase SDK tidak dapat dimuat. Periksa koneksi internet atau pemblokir konten.");
        }

        firebase.initializeApp(konfigurasi.firebase);
        autentikasi = firebase.auth();
        tombolAuth.forEach((tombol) => {
            tombol.disabled = false;
        });
        statusFirebase.textContent = "Autentikasi Google, nomor HP, dan email siap digunakan.";
        statusFirebase.className = "pesan-info";
    } catch (galat) {
        statusFirebase.textContent = galat.message;
        statusFirebase.className = "pesan-galat";
    }
}

siapkanFirebase();
