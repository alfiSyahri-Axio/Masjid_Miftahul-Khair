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
const elNama = document.getElementById("nama-berikutnya");
const elJam = document.getElementById("jam-berikutnya");
const elHitung = document.getElementById("hitung-mundur");
const elInfo = document.getElementById("info-jadwal");
const elDaftarWaktu = document.getElementById("daftar-waktu");
const elKegiatan = document.getElementById("daftar-kegiatan");

let jadwalHariIni = null;
let tanggalDimuat = "";
let kunciTersorot = "";
let sedangMemuat = false;
let dariCache = false;

function formatRupiah(angka) {
    return "Rp " + Number(angka).toLocaleString("id-ID");
}

function tanggalApi(d) {
    const hari = String(d.getDate()).padStart(2, "0");
    const bulan = String(d.getMonth() + 1).padStart(2, "0");
    return hari + "-" + bulan + "-" + d.getFullYear();
}

function buatWaktu(teks, tambahHari) {
    const bagian = teks.slice(0, 5).split(":");
    const d = new Date();
    d.setDate(d.getDate() + tambahHari);
    d.setHours(Number(bagian[0]), Number(bagian[1]), 0, 0);
    return d;
}

function namaWaktu(kunci) {
    return DAFTAR_WAKTU.find(w => w.kunci === kunci).nama;
}

function formatDurasi(detik) {
    const jam = String(Math.floor(detik / 3600)).padStart(2, "0");
    const menit = String(Math.floor((detik % 3600) / 60)).padStart(2, "0");
    const sisa = String(detik % 60).padStart(2, "0");
    return jam + ":" + menit + ":" + sisa;
}

function cariBerikutnya() {
    const sekarang = new Date();

    for (const kunci of WAKTU_SALAT) {
        const waktu = buatWaktu(jadwalHariIni[kunci], 0);
        if (waktu > sekarang) return { kunci, waktu };
    }

    return { kunci: "Fajr", waktu: buatWaktu(jadwalHariIni.Fajr, 1) };
}

async function ambilJadwal() {
    sedangMemuat = true;

    const sekarang = new Date();
    const tanggal = tanggalApi(sekarang);
    const kunciCache = "jadwal-" + LATITUDE + "-" + LONGITUDE + "-" + tanggal;
    const infoResmi = "Perhitungan Kemenag RI untuk " + NAMA_LOKASI
        + ". Waktu bisa berbeda satu sampai dua menit dari jadwal cetak.";

    const tersimpan = localStorage.getItem(kunciCache);
    if (tersimpan) {
        jadwalHariIni = JSON.parse(tersimpan);
        dariCache = false;
        elInfo.textContent = infoResmi;
    } else {
        try {
            const alamatApi = "https://api.aladhan.com/v1/timings/" + tanggal
                + "?latitude=" + LATITUDE
                + "&longitude=" + LONGITUDE
                + "&method=" + METODE
                + "&timezonestring=" + encodeURIComponent(ZONA_WAKTU);

            let respon = await fetch(alamatApi).catch(() => null);
            if (!respon || !respon.ok) {
                respon = await fetch("php/jadwal.php?tanggal=" + encodeURIComponent(tanggal));
            }
            if (!respon.ok) throw new Error("Server jadwal membalas status " + respon.status);

            const hasil = await respon.json();
            jadwalHariIni = hasil.data.timings;
            dariCache = false;
            localStorage.setItem(kunciCache, JSON.stringify(jadwalHariIni));
            elInfo.textContent = infoResmi;
        } catch (galat) {
            console.error("Gagal mengambil jadwal:", galat);
            jadwalHariIni = null;
            tanggalDimuat = tanggal;
            elInfo.textContent = "Jadwal belum bisa dimuat. Periksa koneksi internet lalu muat ulang halaman.";
            elNama.textContent = "-";
            elJam.textContent = "--:--";
            elHitung.textContent = "--:--:--";
            elDaftarWaktu.innerHTML = "";
            sedangMemuat = false;
            return;
        }
    }

    tanggalDimuat = tanggal;
    kunciTersorot = "";

    elTanggal.textContent = sekarang.toLocaleDateString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric"
    });

    sedangMemuat = false;
    tick();
}

function tampilkanDaftarWaktu() {
    elDaftarWaktu.innerHTML = "";

    DAFTAR_WAKTU.forEach(w => {
        const kotak = document.createElement("div");
        kotak.className = "waktu" + (w.kunci === kunciTersorot ? " berikutnya" : "");

        const judul = document.createElement("h3");
        judul.textContent = w.nama;

        const jam = document.createElement("p");
        jam.textContent = jadwalHariIni[w.kunci].slice(0, 5);

        kotak.append(judul, jam);
        elDaftarWaktu.appendChild(kotak);
    });
}

function tick() {
    if (!jadwalHariIni) return;

    if (tanggalApi(new Date()) !== tanggalDimuat) {
        if (!sedangMemuat) ambilJadwal();
        return;
    }

    const berikutnya = cariBerikutnya();
    const selisih = Math.max(0, Math.floor((berikutnya.waktu - new Date()) / 1000));
    const besok = berikutnya.waktu.toDateString() !== new Date().toDateString();

    elNama.textContent = namaWaktu(berikutnya.kunci) + (besok ? " (besok)" : "");
    elJam.textContent = jadwalHariIni[berikutnya.kunci].slice(0, 5);
    elHitung.textContent = formatDurasi(selisih);

    if (berikutnya.kunci !== kunciTersorot) {
        kunciTersorot = berikutnya.kunci;
        tampilkanDaftarWaktu();
    }
}

function tampilkanKegiatan(daftar) {
    elKegiatan.innerHTML = "";

    if (daftar.length === 0) {
        const kosong = document.createElement("p");
        kosong.className = "kosong";
        kosong.textContent = "Belum ada kegiatan yang dijadwalkan.";
        elKegiatan.appendChild(kosong);
        return;
    }

    daftar.forEach(k => {
        const tgl = new Date(k.tanggal + "T00:00:00");

        const kartu = document.createElement("div");
        kartu.className = "kegiatan-kartu";

        const lencana = document.createElement("div");
        lencana.className = "lencana-tanggal";
        const angka = document.createElement("strong");
        angka.textContent = tgl.getDate();
        const bulan = document.createElement("span");
        bulan.textContent = tgl.toLocaleDateString("id-ID", { month: "short" });
        lencana.append(angka, bulan);

        const isi = document.createElement("div");
        const judul = document.createElement("h3");
        judul.textContent = k.nama_kegiatan;
        const detail = document.createElement("p");
        const hari = tgl.toLocaleDateString("id-ID", { weekday: "long" });
        detail.textContent = hari + (k.tempat ? " | " + k.tempat : "");
        isi.append(judul, detail);

        kartu.append(lencana, isi);
        elKegiatan.appendChild(kartu);
    });
}

function tampilkanJamaah(totalJamaah, daftar) {
    document.getElementById("total-jamaah-publik").textContent = totalJamaah;

    const wadah = document.getElementById("daftar-jamaah-publik");
    wadah.innerHTML = "";

    if (daftar.length === 0) {
        const kosong = document.createElement("p");
        kosong.className = "kosong";
        kosong.textContent = "Belum ada data jamaah terdaftar.";
        wadah.appendChild(kosong);
        return;
    }

    daftar.forEach((j, i) => {
        const kartu = document.createElement("div");
        kartu.className = "jamaah-kartu";

        const nomor = document.createElement("div");
        nomor.className = "jamaah-nomor";
        nomor.textContent = i + 1;

        const info = document.createElement("div");
        info.className = "jamaah-info";

        const nama = document.createElement("h3");
        nama.textContent = j.nama;

        const detail = document.createElement("p");
        const bagian = [];
        if (j.alamat) bagian.push("📍 " + j.alamat);
        if (j.no_hp) bagian.push("📱 " + j.no_hp);
        detail.textContent = bagian.join("  •  ") || "-";

        info.append(nama, detail);
        kartu.append(nomor, info);
        wadah.appendChild(kartu);
    });
}

function tampilkanKeuangan(data) {
    document.getElementById("kas-saldo").textContent = formatRupiah(data.saldo);
    document.getElementById("kas-masuk").textContent = formatRupiah(data.pemasukan_bulan_ini);
    document.getElementById("kas-keluar").textContent = formatRupiah(data.pengeluaran_bulan_ini);

    const namaBulan = new Date().toLocaleDateString("id-ID", { month: "long", year: "numeric" });
    document.getElementById("kas-bulan").textContent = "Ringkasan " + namaBulan;
}

async function muatPublik() {
    try {
        const respon = await fetch("php/publik.php");
        if (!respon.ok) throw new Error("Gagal memuat data");

        const data = await respon.json();
        tampilkanKegiatan(data.kegiatan);
        tampilkanKeuangan(data);
        tampilkanJamaah(data.total_jamaah, data.jamaah);
    } catch (galat) {
        elKegiatan.textContent = "Data kegiatan belum bisa dimuat.";
        const elJamaah = document.getElementById("daftar-jamaah-publik");
        if (elJamaah) {
            elJamaah.textContent = "Data jamaah belum bisa dimuat.";
        }
    }
}

async function muatStatusSesi() {
    try {
        const respon = await fetch("php/cek_sesi.php", { cache: "no-store" });
        if (!respon.ok) return;
        const sesi = await respon.json();

        if (sesi.admin_login) {
            ["tombol-login-pengurus", "footer-login-pengurus"].forEach((id) => {
                const el = document.getElementById(id);
                if (el) {
                    el.href = "dashboard.html";
                    el.textContent = "Dashboard Pengurus";
                }
            });
        }
    } catch {
        // Abaikan jika pengecekan sesi gagal
    }
}

ambilJadwal();
muatPublik();
muatStatusSesi();

setInterval(tick, 1000);

setInterval(() => {
    if ((!jadwalHariIni || dariCache) && !sedangMemuat) ambilJadwal();
}, 300000);