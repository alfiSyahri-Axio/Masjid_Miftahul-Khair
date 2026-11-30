function formatRupiah(angka) {
    return "Rp " + Number(angka).toLocaleString("id-ID");
}

async function parseJsonRespon(respon) {
    const teks = await respon.text();
    let hasil = null;

    if (teks) {
        try {
            hasil = JSON.parse(teks);
        } catch {
            throw new Error(`Respon server tidak valid (HTTP ${respon.status}). Pastikan dibuka melalui server PHP/XAMPP.`);
        }
    }

    if (!respon.ok) {
        throw new Error(hasil?.error || `Permintaan gagal (HTTP ${respon.status}). Pastikan dibuka melalui server PHP/XAMPP.`);
    }

    if (!hasil) {
        throw new Error("Respon server kosong.");
    }

    return hasil;
}

async function bacaRespon(respon) {
    if (respon.status === 401) {
        window.location.href = "login.html";
        throw new Error("Silakan login terlebih dahulu");
    }

    return parseJsonRespon(respon);
}

async function ambilData(url) {
    return bacaRespon(await fetch(url));
}

async function kirimData(url, data, metode = "POST", id = null) {
    const alamat = id === null ? url : url + "?id=" + id;

    return bacaRespon(await fetch(alamat, {
        method: metode,
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data)
    }));
}

async function hapusData(url, id) {
    return bacaRespon(await fetch(url + "?id=" + id, { method: "DELETE" }));
}

async function keluar() {
    await fetch("php/logout.php");
    window.location.href = "login.html";
}

function buatItem(teksUtama, teksKecil, idData, saatHapus, saatEdit) {
    const item = document.createElement("div");
    item.className = "item";

    const info = document.createElement("div");
    const judul = document.createElement("strong");
    judul.textContent = teksUtama;
    const detail = document.createElement("small");
    detail.textContent = teksKecil;
    info.append(judul, document.createElement("br"), detail);

    const aksi = document.createElement("div");
    aksi.className = "aksi";

    if (saatEdit) {
        const tombolEdit = document.createElement("button");
        tombolEdit.className = "btn-edit";
        tombolEdit.textContent = "Edit";
        tombolEdit.addEventListener("click", saatEdit);
        aksi.appendChild(tombolEdit);
    }

    const tombolHapus = document.createElement("button");
    tombolHapus.className = "btn-hapus";
    tombolHapus.textContent = "Hapus";
    tombolHapus.addEventListener("click", () => saatHapus(idData));
    aksi.appendChild(tombolHapus);

    item.append(info, aksi);
    return item;
}

const tombolKeluar = document.getElementById("btn-keluar");

if (tombolKeluar) {
    tombolKeluar.addEventListener("click", (e) => {
        e.preventDefault();
        keluar();
    });
}