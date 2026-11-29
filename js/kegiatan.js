const URL_API = "php/kegiatan.php";
const daftar = document.getElementById("daftar-kegiatan");
const form = document.getElementById("form-kegiatan");
const tombolSimpan = document.getElementById("btn-simpan");
const tombolBatal = document.getElementById("btn-batal");

let idDiedit = null;

async function muatKegiatan() {
    const data = await ambilData(URL_API);

    daftar.innerHTML = "";

    if (data.length === 0) {
        daftar.textContent = "Belum ada kegiatan.";
        return;
    }

    data.forEach(k => {
        const detail = k.tanggal + " | " + k.tempat;
        daftar.appendChild(
            buatItem(k.nama_kegiatan, detail, k.id, hapusKegiatan, () => mulaiEdit(k))
        );
    });
}

function mulaiEdit(k) {
    idDiedit = k.id;
    document.getElementById("nama_kegiatan").value = k.nama_kegiatan;
    document.getElementById("tanggal").value = k.tanggal;
    document.getElementById("tempat").value = k.tempat;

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

async function hapusKegiatan(id) {
    if (!confirm("Hapus kegiatan ini?")) return;
    await hapusData(URL_API, id);

    if (idDiedit === id) selesaiEdit();
    muatKegiatan();
}

form.addEventListener("submit", async (e) => {
    e.preventDefault();

    const data = {
        nama_kegiatan: document.getElementById("nama_kegiatan").value.trim(),
        tanggal: document.getElementById("tanggal").value,
        tempat: document.getElementById("tempat").value.trim()
    };

    try {
        if (idDiedit === null) {
            await kirimData(URL_API, data);
        } else {
            await kirimData(URL_API, data, "PUT", idDiedit);
        }

        selesaiEdit();
        muatKegiatan();
    } catch (galat) {
        alert("Gagal menyimpan: " + galat.message);
    }
});

tombolBatal.addEventListener("click", selesaiEdit);

muatKegiatan();