const NAMA_LOKASI = "Kabupaten Kepulauan Selayar";
const LATITUDE = -6.34031;
const LONGITUDE = 120.47169;
const ZONA_WAKTU = "Asia/Makassar";
const METODE = 20;

const DAFTAR_WAKTU = [
    { kunci: "Fajr", nama: "Subuh" },
    { kunci: "Sunrise", nama: "Terbit" },
    { kunci: "Dhuhr", nama: "Dzuhur" },
    { kunci: "Asr", nama: "Ashar" },
    { kunci: "Maghrib", nama: "Maghrib" },
    { kunci: "Isha", nama: "Isya" }
];

const WAKTU_SALAT = ["Fajr", "Dhuhr", "Asr", "Maghrib", "Isha"];

const elTanggal = document.getElementById("tanggal-hari-ini");
const elInfo = document.getElementById("info-jadwal");
const elDaftar = document.getElementById("daftar-waktu");

let jadwalHariIni = null;
let tanggalDimuat = "";

function tanggalApi(d) {
    const hari = String(d.getDate()).padStart(2, "0");
    const bulan = String(d.getMonth() + 1).padStart(2, "0");
    return hari + "-" + bulan + "-" + d.getFullYear();
}

function waktuKeMenit(teks) {
    const bagian = teks.slice(0, 5).split(":");
    return Number(bagian[0]) * 60 + Number(bagian[1]);
}

async function ambilJadwal() {
    const sekarang = new Date();
    const tanggal = tanggalApi(sekarang);
    const kunciCache = "jadwal-" + LATITUDE + "-" + LONGITUDE + "-" + tanggal;

    try {
        const alamat = "https://api.aladhan.com/v1/timings/" + tanggal
            + "?latitude=" + LATITUDE
            + "&longitude=" + LONGITUDE
            + "&method=" + METODE
            + "&timezonestring=" + encodeURIComponent(ZONA_WAKTU);

        const respon = await fetch(alamat);
        if (!respon.ok) throw new Error("Server jadwal tidak merespons");

        const hasil = await respon.json();
        jadwalHariIni = hasil.data.timings;
        localStorage.setItem(kunciCache, JSON.stringify(jadwalHariIni));
        elInfo.textContent = "Perhitungan Kemenag RI untuk " + KABUPATEN_KEPULAUAN_SELAYAR 
        + ". Waktu bisa berbeda satu sampai dua menit dari jadwal cetak.";
    } catch (galat) {
        const tersimpan = localStorage.getItem(kunciCache);

        if (tersimpan) {
            jadwalHariIni = JSON.parse(tersimpan);
            elInfo.textContent = "Gagal terhubung ke server jadwal. Menampilkan jadwal yang tersimpan hari ini.";
        } else {
            elInfo.textContent = "Gagal memuat jadwal. Pastikan perangkat terhubung ke internet.";
            return;
        }
    }

    tanggalDimuat = tanggal;
    tampilkanJadwal();
}

function tampilkanJadwal() {
    if (!jadwalHariIni) return;

    const sekarang = new Date();
    const menitSekarang = sekarang.getHours() * 60 + sekarang.getMinutes();

    const berikutnya = WAKTU_SALAT.find(
        k => waktuKeMenit(jadwalHariIni[k]) > menitSekarang
    ) || "Fajr";

    elTanggal.textContent = sekarang.toLocaleDateString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric"
    });

    elDaftar.innerHTML = "";

    DAFTAR_WAKTU.forEach(w => {
        const kotak = document.createElement("div");
        kotak.className = "waktu" + (w.kunci === berikutnya ? " berikutnya" : "");

        const judul = document.createElement("h3");
        judul.textContent = w.nama;

        const jam = document.createElement("p");
        jam.textContent = jadwalHariIni[w.kunci].slice(0, 5);

        kotak.append(judul, jam);
        elDaftar.appendChild(kotak);
    });
}

setInterval(() => {
    if (tanggalApi(new Date()) !== tanggalDimuat) {
        ambilJadwal();
    } else {
        tampilkanJadwal();
    }
}, 60000);

ambilJadwal();