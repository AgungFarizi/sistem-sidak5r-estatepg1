// Kompres foto di sisi klien (maks. 1600px, JPEG 80%) sebelum diunggah
async function kompres(file, max = 1600, mutu = 0.8) {
    if (!file.type.startsWith('image/') || !window.createImageBitmap) return file;
    try {
        const img = await createImageBitmap(file);
        const skala = Math.min(1, max / Math.max(img.width, img.height));
        const c = document.createElement('canvas');
        c.width = Math.round(img.width * skala);
        c.height = Math.round(img.height * skala);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        const blob = await new Promise((res) => c.toBlob(res, 'image/jpeg', mutu));
        if (!blob) return file;
        return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch (e) {
        return file;
    }
}

function initFotoInput(root) {
    const utama = root.querySelector('[data-main]');
    const preview = root.querySelector('[data-preview]');
    const hitung = root.querySelector('[data-count]');
    const batas = parseInt(root.dataset.max || '5', 10);
    const simpan = new DataTransfer();

    const render = () => {
        utama.files = simpan.files;
        preview.innerHTML = '';
        [...simpan.files].forEach((f) => {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.className = 'h-24 w-24 rounded-lg border border-line object-cover';
            preview.appendChild(img);
        });
        hitung.textContent = simpan.files.length ? simpan.files.length + ' foto dipilih (maks. ' + batas + ')' : 'Belum ada foto (maks. ' + batas + ')';
    };

    root.querySelectorAll('[data-source]').forEach((el) => {
        el.addEventListener('change', async () => {
            for (const f of [...el.files]) {
                if (simpan.items.length >= batas) break;
                simpan.items.add(await kompres(f));
            }
            el.value = '';
            render();
        });
    });
    root.querySelector('[data-clear]')?.addEventListener('click', () => {
        simpan.items.clear();
        render();
    });
}

document.querySelectorAll('[data-foto-input]').forEach(initFotoInput);

// Tutup menu header saat klik di luar
document.addEventListener('click', (e) => {
    document.querySelectorAll('details[data-menu][open]').forEach((d) => {
        if (!d.contains(e.target)) d.removeAttribute('open');
    });
});

// Tombol salin
document.querySelectorAll('[data-copy]').forEach((b) => {
    b.addEventListener('click', async () => {
        await navigator.clipboard.writeText(document.querySelector(b.dataset.copy).value);
        const t = b.textContent;
        b.textContent = 'Tersalin';
        setTimeout(() => (b.textContent = t), 1500);
    });
});

// Pratinjau foto dalam dialog agar pengguna bisa menutupnya tanpa meninggalkan halaman
const imagePreviewDialog = document.querySelector('[data-image-preview-dialog]');
if (imagePreviewDialog) {
    const imagePreview = imagePreviewDialog.querySelector('[data-image-preview-image]');
    const closeImagePreview = () => imagePreviewDialog.close();

    document.querySelectorAll('[data-image-preview]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            event.preventDefault();
            imagePreview.src = link.href;
            imagePreview.alt = link.querySelector('img')?.alt || 'Foto dalam ukuran penuh';
            imagePreviewDialog.showModal();
        });
    });

    imagePreviewDialog.querySelector('[data-image-preview-close]').addEventListener('click', closeImagePreview);
    imagePreviewDialog.addEventListener('click', (event) => {
        if (event.target === imagePreviewDialog) closeImagePreview();
    });
    imagePreviewDialog.addEventListener('close', () => imagePreview.removeAttribute('src'));
}
