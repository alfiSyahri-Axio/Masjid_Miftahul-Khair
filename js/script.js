async function muatRingkasan() {
    try {
        const data = await ambilData("php/ringkasan.php");

        document.getElementById("total-jamaah").textContent = data.jamaah;
        document.getElementById("saldo-kas").textContent = formatRupiah(data.saldo);
        document.getElementById("total-kegiatan").textContent = data.kegiatan;
    } catch (galat) {
        console.error("Gagal memuat ringkasan:", galat);
    }
}

muatRingkasan();