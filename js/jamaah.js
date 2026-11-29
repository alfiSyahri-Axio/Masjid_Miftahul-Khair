const URL_API = "php/jamaah.php";
const daftar = document.getElementById("daftar-jamaah");
const form = document.getElementById("form-jamaah");
const kolomCari = document.getElementById("cari");
const tombolSimpan = document.getElementById("btn-simpan");
const tombolBatal = document.getElementById("btn-batal");

let idDiedit = null;
let waktuTunda = null;

async function muatJamaah() {
    const kata = kolomCari.value.trim();
    const data = await ambilData(URL_API + "?cari=" + encodeURIComponent(kata));

    daftar.innerHTML = "";

    if (data.length === 0) {
        daftar.textContent = kata === "" ? "Belum ada data jamaah." : "Data tidak ditemukan.";
        return;
    }

    data.forEach(j => {
        const detail = j.alamat + " | " + j.no_hp;
        daftar.appendChild(
            buatItem(j.nama, detail, j.id, hapusJamaah, () => mulaiEdit(j))
        );
    });
}

function mulaiEdit(j) {
    idDiedit = j.id;
    document.getElementById("nama").value = j.nama;
    document.getElementById("alamat").value = j.alamat;
    document.getElementById("no_hp").value = j.no_hp;

    tombolSimpan.textContent = "Simpan Perubahan";
    tombolBatal.style.display = "block";
    form.scrollIntoView({ behavior: "smooth" });
}

function selesaiEdit() {
    idDiedit = null;
    form.reset();
    tombolSimpan.textContent = "Simpan";
    tombolBatal.style.display = "none";
}

async function hapusJamaah(id) {
    if (!confirm("Hapus data ini?")) return;
    await hapusData(URL_API, id);

    if (idDiedit === id) selesaiEdit();
    muatJamaah();
}

form.addEventListener("submit", async (e) => {
    e.preventDefault();

    const data = {
        nama: document.getElementById("nama").value.trim(),
        alamat: document.getElementById("alamat").value.trim(),
        no_hp: document.getElementById("no_hp").value.trim()
    };

    try {
        if (idDiedit === null) {
            await kirimData(URL_API, data);
        } else {
            await kirimData(URL_API, data, "PUT", idDiedit);
        }

        selesaiEdit();
        muatJamaah();
    } catch (galat) {
        alert("Gagal menyimpan: " + galat.message);
    }
});

tombolBatal.addEventListener("click", selesaiEdit);

kolomCari.addEventListener("input", () => {
    clearTimeout(waktuTunda);
    waktuTunda = setTimeout(muatJamaah, 300);
});

muatJamaah();