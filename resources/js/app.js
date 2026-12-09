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
    let previewUrls = [];

    const render = () => {
        utama.files = simpan.files;
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];
        preview.innerHTML = '';
        [...simpan.files].forEach((f, index) => {
            const item = document.createElement('div');
            item.className = 'relative h-24 w-24 overflow-hidden rounded-lg';

            const img = document.createElement('img');
            const previewUrl = URL.createObjectURL(f);
            previewUrls.push(previewUrl);
            img.src = previewUrl;
            img.alt = 'Foto ' + (index + 1);
            img.className = 'h-full w-full border border-line object-cover';

            const zoom = document.createElement('a');
            zoom.href = previewUrl;
            zoom.dataset.imagePreview = '';
            zoom.setAttribute('aria-label', 'Perbesar foto ' + (index + 1));
            zoom.className = 'block h-full w-full cursor-zoom-in';
            zoom.appendChild(img);

            const nomor = document.createElement('span');
            nomor.textContent = 'Foto ' + (index + 1);
            nomor.className = 'absolute left-1 top-1 rounded-md bg-brand px-1.5 py-0.5 text-xs font-semibold text-white shadow';

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.dataset.removeIndex = String(index);
            hapus.setAttribute('aria-label', 'Hapus foto ' + (index + 1));
            hapus.title = 'Hapus foto ' + (index + 1);
            hapus.textContent = '×';
            hapus.className = 'absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full bg-red-600 text-base font-bold leading-none text-white shadow transition hover:bg-red-700';

            item.append(zoom, nomor, hapus);
            preview.appendChild(item);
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
    preview.addEventListener('click', (event) => {
        const hapus = event.target.closest('[data-remove-index]');
        if (!hapus) return;

        const indeksHapus = Number(hapus.dataset.removeIndex);
        const files = [...simpan.files];
        if (!Number.isInteger(indeksHapus) || indeksHapus < 0 || indeksHapus >= files.length) return;

        simpan.items.clear();
        files.forEach((file, index) => {
            if (index !== indeksHapus) simpan.items.add(file);
        });
        render();
    });
    root.querySelector('[data-clear]')?.addEventListener('click', () => {
        simpan.items.clear();
        render();
    });
}

document.querySelectorAll('[data-foto-input]').forEach(initFotoInput);

const profilePhotoInput = document.querySelector('[data-profile-photo-input]');
const profilePhotoPreview = document.querySelector('[data-profile-photo-preview]');
const profilePhotoPlaceholder = document.querySelector('[data-profile-photo-placeholder]');
let profilePhotoPreviewUrl;

profilePhotoInput?.addEventListener('change', () => {
    const file = profilePhotoInput.files?.[0];
    if (!file || !file.type.startsWith('image/')) return;

    if (profilePhotoPreviewUrl) URL.revokeObjectURL(profilePhotoPreviewUrl);
    profilePhotoPreviewUrl = URL.createObjectURL(file);
    profilePhotoPreview.src = profilePhotoPreviewUrl;
    profilePhotoPreview.classList.remove('hidden');
    profilePhotoPlaceholder?.classList.add('hidden');
});

window.addEventListener('beforeunload', () => {
    if (profilePhotoPreviewUrl) URL.revokeObjectURL(profilePhotoPreviewUrl);
});

document.querySelectorAll('[data-flash-toast]').forEach((toast) => {
    const duration = Number(toast.dataset.duration || 0);
    let remaining = duration;
    let startedAt = 0;
    let timer = null;
    let dismissed = false;

    const dismiss = () => {
        if (dismissed) return;

        dismissed = true;
        if (timer !== null) window.clearTimeout(timer);
        toast.classList.add('flash-toast--leaving');
        window.setTimeout(() => toast.remove(), 220);
    };

    const resume = () => {
        if (duration === 0 || dismissed || timer !== null) return;

        toast.classList.remove('flash-toast--paused');
        startedAt = Date.now();
        timer = window.setTimeout(dismiss, remaining);
    };

    const pause = () => {
        if (timer === null || dismissed) return;

        window.clearTimeout(timer);
        timer = null;
        remaining = Math.max(0, remaining - (Date.now() - startedAt));
        toast.classList.add('flash-toast--paused');
    };

    toast.querySelector('[data-dismiss-flash]')?.addEventListener('click', dismiss);
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', resume);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', (event) => {
        if (!toast.contains(event.relatedTarget)) resume();
    });
    resume();
});

const scoreCards = document.querySelectorAll('[data-score-animate]');
const reduceScoreMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (scoreCards.length > 0 && !reduceScoreMotion) {
    const showScoreCard = (card) => card.classList.add('score-animate-in');

    if ('IntersectionObserver' in window) {
        const scoreObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                showScoreCard(entry.target);
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });

        scoreCards.forEach((card) => scoreObserver.observe(card));
    } else {
        scoreCards.forEach(showScoreCard);
    }
}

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

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-image-preview]');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        imagePreview.src = link.href;
        imagePreview.alt = link.querySelector('img')?.alt || 'Foto dalam ukuran penuh';
        imagePreviewDialog.showModal();
    });

    imagePreviewDialog.querySelector('[data-image-preview-close]').addEventListener('click', closeImagePreview);
    imagePreviewDialog.addEventListener('click', (event) => {
        if (event.target === imagePreviewDialog) closeImagePreview();
    });
    imagePreviewDialog.addEventListener('close', () => imagePreview.removeAttribute('src'));
}
