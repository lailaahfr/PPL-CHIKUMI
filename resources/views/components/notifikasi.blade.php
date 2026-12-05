<!-- WADAH TOAST -->
<div id="wadahToast" aria-live="polite"
    class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex flex-col items-center gap-2 px-4 font-['Poppins']">
</div>

<!-- MODAL KONFIRMASI -->
<div id="modalKonfirmasi" role="dialog" aria-modal="true" aria-labelledby="konfirmasiJudul"
    class="fixed inset-0 z-[110] hidden items-center justify-center bg-black/40 px-5 font-['Poppins']">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl">
        <span id="konfirmasiIkon"
            class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-[#FFF3E6] text-[#FF8000]">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                stroke="currentColor" class="h-6 w-6">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
        </span>
        <h3 id="konfirmasiJudul" class="mt-4 text-lg font-bold text-[#1E1B18]">Yakin?</h3>
        <p id="konfirmasiPesan" class="mt-1.5 text-sm text-[#6B645D]"></p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" id="konfirmasiBatal"
                class="rounded-xl border border-[#EDE6DF] bg-white px-4 py-3 text-sm font-semibold text-[#1E1B18] transition hover:bg-[#F7F3EF]">
                Batal
            </button>
            <button type="button" id="konfirmasiYa"
                class="rounded-xl bg-[#FF8000] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#D96C00]">
                Ya
            </button>
        </div>
    </div>
</div>

<script>
    (() => {
        const GAYA = {
            sukses: { warna: 'bg-[#E8F7EE] text-[#16A34A]', ikon: 'm4.5 12.75 6 6 9-13.5' },
            gagal: { warna: 'bg-[#FDECEC] text-[#DC2626]', ikon: 'M6 18 18 6M6 6l12 12' },
            peringatan: { warna: 'bg-[#FFF3E6] text-[#FF8000]', ikon: 'M12 9v3.75m0 3.75h.008v.008H12v-.008Z' },
        };

        window.notif = function (pesan, tipe = 'peringatan', durasi = 3000) {
            const gaya = GAYA[tipe] || GAYA.peringatan;
            const toast = document.createElement('div');
            toast.setAttribute('role', tipe === 'gagal' ? 'alert' : 'status');
            toast.className = 'pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-2xl border border-[#EDE6DF] bg-white px-4 py-3 shadow-lg transition duration-300 -translate-y-3 opacity-0';
            toast.innerHTML = `
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full ${gaya.warna}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="h-4 w-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="${gaya.ikon}" />
                    </svg>
                </span>
                <p class="flex-1 text-sm font-medium text-[#1E1B18]"></p>
                <button type="button" aria-label="Tutup" class="text-[#A39B93] transition hover:text-[#1E1B18]">✕</button>`;
            toast.querySelector('p').textContent = String(pesan ?? '');

            const tutup = () => {
                toast.classList.add('-translate-y-3', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            };
            toast.querySelector('button').addEventListener('click', tutup);

            document.getElementById('wadahToast').appendChild(toast);
            requestAnimationFrame(() => toast.classList.remove('-translate-y-3', 'opacity-0'));
            setTimeout(tutup, durasi);
        };

        window.konfirmasi = function (pesan, opsi = {}) {
            const modal = document.getElementById('modalKonfirmasi');
            const ya = document.getElementById('konfirmasiYa');
            const batal = document.getElementById('konfirmasiBatal');
            const ikon = document.getElementById('konfirmasiIkon');

            document.getElementById('konfirmasiJudul').textContent = opsi.judul || 'Yakin?';
            document.getElementById('konfirmasiPesan').textContent = pesan;
            ya.textContent = opsi.tombolYa || 'Ya';
            ya.className = 'rounded-xl px-4 py-3 text-sm font-semibold text-white transition '
                + (opsi.bahaya ? 'bg-[#DC2626] hover:bg-[#B91C1C]' : 'bg-[#FF8000] hover:bg-[#D96C00]');
            ikon.className = 'mx-auto grid h-12 w-12 place-items-center rounded-full '
                + (opsi.bahaya ? 'bg-[#FDECEC] text-[#DC2626]' : 'bg-[#FFF3E6] text-[#FF8000]');

            modal.classList.replace('hidden', 'flex');
            batal.focus();

            return new Promise(selesai => {
                const akhiri = hasil => {
                    modal.classList.replace('flex', 'hidden');
                    ya.removeEventListener('click', klikYa);
                    batal.removeEventListener('click', klikBatal);
                    modal.removeEventListener('click', klikLuar);
                    document.removeEventListener('keydown', tombolEsc);
                    selesai(hasil);
                };
                const klikYa = () => akhiri(true);
                const klikBatal = () => akhiri(false);
                const klikLuar = e => { if (e.target === modal) akhiri(false); };
                const tombolEsc = e => { if (e.key === 'Escape') akhiri(false); };

                ya.addEventListener('click', klikYa);
                batal.addEventListener('click', klikBatal);
                modal.addEventListener('click', klikLuar);
                document.addEventListener('keydown', tombolEsc);
            });
        };
    })();
</script>