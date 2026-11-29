const URL_API = "php/keuangan.php";
const daftar = document.getElementById("daftar-keuangan");
const form = document.getElementById("form-keuangan");
const saldoHalaman = document.getElementById("saldo-halaman");
const tombolSimpan = document.getElementById("btn-simpan");
const tombolBatal = document.getElementById("btn-batal");

let idDiedit = null;

async function muatKeuangan() {
    const data = await ambilData(URL_API);

    daftar.innerHTML = "";
    let saldo = 0;

    data.forEach(k => {
        const jumlah = Number(k.jumlah);
        saldo += k.jenis === "pemasukan" ? jumlah : -jumlah;

        const detail = k.tanggal + " | " + k.jenis + " | " + formatRupiah(jumlah);
        daftar.appendChild(
            buatItem(k.keterangan, detail, k.id, hapusKeuangan, () => mulaiEdit(k))
        );
    });

    saldoHalaman.textContent = formatRupiah(saldo);
}

function mulaiEdit(k) {
    idDiedit = k.id;
    document.getElementById("tanggal").value = k.tanggal;
    document.getElementById("jenis").value = k.jenis;
    document.getElementById("keterangan").value = k.keterangan;
    document.getElementById("jumlah").value = Number(k.jumlah);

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

async function hapusKeuangan(id) {
    if (!confirm("Hapus catatan ini?")) return;
    await hapusData(URL_API, id);

    if (idDiedit === id) selesaiEdit();
    muatKeuangan();
}

form.addEventListener("submit", async (e) => {
    e.preventDefault();

    const data = {
        tanggal: document.getElementById("tanggal").value,
        jenis: document.getElementById("jenis").value,
        keterangan: document.getElementById("keterangan").value.trim(),
        jumlah: document.getElementById("jumlah").value
    };

    try {
        if (idDiedit === null) {
            await kirimData(URL_API, data);
        } else {
            await kirimData(URL_API, data, "PUT", idDiedit);
        }

        selesaiEdit();
        muatKeuangan();
    } catch (galat) {
        alert("Gagal menyimpan: " + galat.message);
    }
});

tombolBatal.addEventListener("click", selesaiEdit);

muatKeuangan();