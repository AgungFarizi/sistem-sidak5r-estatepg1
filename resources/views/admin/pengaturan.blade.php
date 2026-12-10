@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')

<style>
    /* Palet logo GGF: hijau #197B40 · oranye #FBA919 · hijau muda #A6CE39 · biru #25AAE1 · putih */
    .st-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.75rem; padding: .55rem 1.25rem;
        border-radius: .8rem; font-size: .9rem; font-weight: 700; line-height: 1.2; border: 1px solid transparent; cursor: pointer;
        transition: transform .15s ease, box-shadow .2s ease, background-color .2s ease; }
    .st-btn:hover { transform: translateY(-1px); }
    .st-btn:active { transform: translateY(0); }
    .st-btn:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .st-btn-solid { background: #197B40; color: #fff; box-shadow: 0 8px 18px -8px rgba(25,123,64,.75); }
    .st-btn-solid:hover { background: #146534; }

    .st-card { position: relative; border-radius: 1.25rem; background: #fff; border: 1px solid #E1EBE4; overflow: hidden;
        box-shadow: 0 1px 2px rgba(15,60,35,.04), 0 12px 32px -22px rgba(15,60,35,.35); animation: st-rise .5s cubic-bezier(.22, 1, .36, 1) backwards; }
    .st-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #197B40 0%, #A6CE39 55%, #FBA919 100%); }
    .st-card:nth-of-type(2) { animation-delay: .08s; }
    @keyframes st-rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

    .st-head { display: flex; align-items: flex-start; gap: .85rem; }
    .st-ico { display: grid; place-items: center; flex: 0 0 auto; width: 2.5rem; height: 2.5rem; border-radius: .85rem; }
    .st-ico svg { width: 1.2rem; height: 1.2rem; }
    .st-ico-green { background: #E6F3EA; color: #197B40; }
    .st-ico-blue { background: #E1F4FC; color: #0B7DAF; }

    .st-field { border: 1px solid #E5EDE8; border-radius: 1rem; background: #FAFCFB; padding: .9rem; transition: border-color .2s ease, background-color .2s ease; }
    .st-field:focus-within { border-color: #197B40; background: #fff; }

    .st-num { display: flex; align-items: stretch; margin-top: .4rem; border: 1px solid #DCE8E0; border-radius: .8rem; background: #fff; overflow: hidden;
        transition: border-color .2s ease, box-shadow .2s ease; }
    .st-num:focus-within { border-color: #197B40; box-shadow: 0 0 0 3px rgba(37,170,225,.22); }
    .st-num input.input { flex: 1; min-width: 0; border: 0; border-radius: 0; box-shadow: none !important; text-align: center; font-weight: 700; font-size: 1.05rem; -moz-appearance: textfield; background: transparent; }
    .st-num input.input::-webkit-outer-spin-button, .st-num input.input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .st-step { flex: 0 0 auto; width: 2.9rem; display: grid; place-items: center; background: #F2F8F4; color: #197B40; font-size: 1.25rem; font-weight: 700; cursor: pointer;
        border: 0; transition: background-color .15s ease, color .15s ease; user-select: none; }
    .st-step:hover { background: #197B40; color: #fff; }
    .st-step:focus-visible { outline: 2px solid #25AAE1; outline-offset: -2px; }

    .st-recipient { display: inline-flex; align-items: center; gap: .5rem; border-radius: 999px; padding: .3rem .8rem; font-size: .85rem; font-weight: 700; }
    .st-recipient::before { content: ""; width: .5rem; height: .5rem; border-radius: 50%; background: currentColor; }
    .st-recipient-pic { background: #E6F3EA; color: #197B40; }
    .st-recipient-kabag { background: #E1F4FC; color: #0B7DAF; }

    .st-tpl { border: 1px solid #E1EBE4; border-radius: 1rem; background: #fff; padding: 1rem; transition: border-color .2s ease, box-shadow .2s ease; }
    .st-tpl:focus-within { border-color: #197B40; box-shadow: 0 10px 26px -18px rgba(25,123,64,.55); }
    .st-tpl textarea.input { border-radius: .8rem; background: #F8FBF9; resize: vertical; transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease; }
    .st-tpl textarea.input:focus { border-color: #197B40; background: #fff; box-shadow: 0 0 0 3px rgba(37,170,225,.22); outline: none; }
    .st-counter { font-size: .7rem; font-variant-numeric: tabular-nums; color: #6C8176; }

    .st-var { display: inline-flex; align-items: center; border-radius: .5rem; border: 1px dashed #B9D6C3; background: #F2F8F4; color: #146534; cursor: pointer;
        padding: .15rem .5rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .72rem; transition: all .15s ease; }
    .st-var:hover { background: #197B40; border-color: #197B40; border-style: solid; color: #fff; transform: translateY(-1px); }
    .st-var:focus-visible { outline: 2px solid #25AAE1; outline-offset: 2px; }
    .st-var.is-done { background: #A6CE39; border-color: #A6CE39; color: #1B3A0E; }

    .st-link-note { display: flex; align-items: flex-start; gap: .45rem; margin-top: .6rem; border-radius: .7rem; background: #FFF6E0; color: #7A4B00; padding: .5rem .65rem; font-size: .75rem; line-height: 1.4; }
    .st-link-note svg { flex: 0 0 auto; width: .95rem; height: .95rem; margin-top: .1rem; color: #E8890C; }

    .st-save { position: sticky; bottom: calc(.75rem + env(safe-area-inset-bottom, 0px)); z-index: 30; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem;
        border-radius: 1.1rem; border: 1px solid #DCE8E0; background: rgba(255,255,255,.92); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
        padding: .7rem .85rem .7rem 1.1rem; box-shadow: 0 18px 40px -20px rgba(15,60,35,.5); }
    .st-state { display: inline-flex; align-items: center; gap: .55rem; font-size: .85rem; color: #5F6F66; }
    .st-state::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: #A6CE39; transition: background-color .2s ease; }
    .st-save.is-dirty .st-state { color: #7A4B00; font-weight: 600; }
    .st-save.is-dirty .st-state::before { background: #FBA919; animation: st-pulse 1.6s ease-in-out infinite; }
    @keyframes st-pulse { 0%, 100% { box-shadow: 0 0 0 0 rgba(251,169,25,.5); } 50% { box-shadow: 0 0 0 6px rgba(251,169,25,0); } }
    @media (max-width: 479px) { .st-save .st-btn { width: 100%; } }

    @media (prefers-reduced-motion: reduce) {
        .st-card, .st-save.is-dirty .st-state::before { animation: none !important; }
        .st-btn, .st-var { transition: none; }
    }
</style>

<x-page-heading title="Pengaturan" subtitle="Atur durasi deadline, masa simpan foto, dan template pesan WhatsApp." />

<form method="POST" action="{{ route('pengaturan.update') }}" class="mt-6 space-y-6" data-pengaturan-form>
    @csrf
    <section class="st-card p-5 sm:p-6">
        <div class="st-head">
            <span class="st-ico st-ico-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M9 2h6"/></svg></span>
            <div>
                <h2 class="font-semibold leading-tight">Deadline dan masa simpan foto</h2>
                <p class="mt-0.5 text-xs text-muted">Gunakan tombol − dan + atau ketik langsung.</p>
            </div>
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            @foreach($fields as $k => [$label])
                <div class="st-field">
                    <label class="label" for="s-{{ $k }}">{{ $label }}</label>
                    <div class="st-num">
                        <button type="button" class="st-step" data-step="-1" aria-label="Kurangi {{ $label }}">−</button>
                        <input id="s-{{ $k }}" type="number" step="{{ $k === 'retensi_foto_bulan' ? 1 : 0.5 }}" min="{{ $k === 'retensi_foto_bulan' ? 1 : 0 }}" name="{{ $k }}" value="{{ old($k, $nilai[$k]) }}" class="input" required>
                        <button type="button" class="st-step" data-step="1" aria-label="Tambah {{ $label }}">+</button>
                    </div>
                    @error($k)<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="st-card p-5 sm:p-6" aria-labelledby="judul-template-pesan">
        <div class="st-head">
            <span class="st-ico st-ico-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.2A8 8 0 1 1 21 12z"/><path d="M8.5 11h7M8.5 14h4"/></svg></span>
            <div>
                <h2 id="judul-template-pesan" class="text-lg font-bold leading-tight">Template Pesan WhatsApp</h2>
                <p class="mt-1 text-sm text-muted">Ubah narasi pesan untuk PIC dan Kabag. Pesan baru akan memakai perubahan setelah disimpan; pesan yang sudah masuk antrean tidak berubah. Untuk temuan risiko berat, salinan eskalasi Kabag juga dikirim ke Admin.</p>
            </div>
        </div>

        <div class="mt-6 space-y-8">
            @foreach(['PIC', 'Kabag'] as $recipient)
                <div>
                    <h3><span class="st-recipient {{ $recipient === 'PIC' ? 'st-recipient-pic' : 'st-recipient-kabag' }}">Pesan untuk {{ $recipient }}</span></h3>
                    <div class="mt-3 grid gap-4 lg:grid-cols-2">
                        @foreach($messageTemplates as $key => $template)
                            @if($template['recipient'] === $recipient)
                                @php $isiTemplate = old('templates.'.$key, $template['content']); @endphp
                                <section class="st-tpl">
                                    <label for="template-{{ $key }}" class="label">{{ $template['label'] }}</label>
                                    <p class="mb-3 text-xs text-muted">{{ $template['trigger'] }}</p>
                                    <textarea id="template-{{ $key }}" name="templates[{{ $key }}]" rows="9" maxlength="5000" class="input font-mono text-xs leading-relaxed" required data-template>{{ $isiTemplate }}</textarea>
                                    <div class="mt-1 flex justify-end"><span class="st-counter" data-counter-for="template-{{ $key }}">{{ mb_strlen((string) $isiTemplate) }}/5000</span></div>
                                    @error('templates.'.$key)
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                        <span>Klik variabel untuk menyisipkannya:</span>
                                        @foreach($template['placeholders'] as $placeholder)
                                            <button type="button" class="st-var" data-insert="{{ $placeholder }}" data-target="template-{{ $key }}" title="Sisipkan {{ $placeholder }}">{{ $placeholder }}</button>
                                        @endforeach
                                    </div>
                                    <p class="st-link-note">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg>
                                        <span>Tautan pada pesan wajib dipertahankan agar penerima dapat membuka tindak lanjut.</span>
                                    </p>
                                </section>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="st-save" data-save-bar>
        <span class="st-state" data-save-state role="status" aria-live="polite">Belum ada perubahan</span>
        <button class="st-btn st-btn-solid">Simpan pengaturan</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.querySelector('[data-pengaturan-form]');
    if (!form) return;

    // Tombol − / + pada kolom angka (mengikuti step & min dari input)
    form.querySelectorAll('.st-num').forEach((box) => {
        const input = box.querySelector('input');
        const desimal = (String(input.step).split('.')[1] || '').length;
        box.querySelectorAll('[data-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const langkah = parseFloat(input.step) || 1;
                const min = input.min === '' ? -Infinity : parseFloat(input.min);
                const sekarang = parseFloat(input.value) || 0;
                const baru = Math.max(min, sekarang + langkah * parseInt(btn.dataset.step, 10));
                input.value = baru.toFixed(desimal);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });

    // Penghitung karakter
    const perbaruiHitung = (ta) => {
        const el = form.querySelector('[data-counter-for="' + ta.id + '"]');
        if (el) el.textContent = ta.value.length + '/' + (ta.maxLength > 0 ? ta.maxLength : 5000);
    };
    form.querySelectorAll('[data-template]').forEach((ta) => {
        ta.addEventListener('input', () => perbaruiHitung(ta));
    });

    // Sisipkan variabel di posisi kursor
    form.querySelectorAll('[data-insert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const ta = document.getElementById(btn.dataset.target);
            if (!ta) return;
            const teks = btn.dataset.insert;
            const awal = ta.selectionStart ?? ta.value.length;
            const akhir = ta.selectionEnd ?? ta.value.length;
            ta.value = ta.value.slice(0, awal) + teks + ta.value.slice(akhir);
            const posisi = awal + teks.length;
            ta.focus();
            ta.setSelectionRange(posisi, posisi);
            ta.dispatchEvent(new Event('input', { bubbles: true }));
            btn.classList.add('is-done');
            setTimeout(() => btn.classList.remove('is-done'), 700);
        });
    });

    // Penanda perubahan belum disimpan
    const bar = form.querySelector('[data-save-bar]');
    const status = form.querySelector('[data-save-state]');
    const snapshot = () => JSON.stringify([...new FormData(form).entries()].filter(([k]) => k !== '_token'));
    const awal = snapshot();
    let kirim = false;
    const cek = () => {
        const kotor = snapshot() !== awal;
        bar.classList.toggle('is-dirty', kotor);
        status.textContent = kotor ? 'Ada perubahan yang belum disimpan' : 'Belum ada perubahan';
    };
    form.addEventListener('input', cek);
    form.addEventListener('change', cek);
    form.addEventListener('submit', () => { kirim = true; });
    window.addEventListener('beforeunload', (e) => {
        if (!kirim && snapshot() !== awal) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
})();
</script>
@endpush