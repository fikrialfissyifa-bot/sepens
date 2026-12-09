const token = document.querySelector('meta[name="csrf-token"]').content;
const jsonHeaders = {'Accept':'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':token};

document.querySelector('[data-theme-toggle]').addEventListener('click', () => {
    const root = document.documentElement;
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('sepens-theme', root.dataset.theme); } catch {}
});

document.querySelectorAll('[data-show-password]').forEach(toggle => {
    toggle.addEventListener('change', () => {
        toggle.form.querySelectorAll('[autocomplete$="-password"]').forEach(field => {
            field.type = toggle.checked ? 'text' : 'password';
        });
    });
});

const registration = document.querySelector('[data-alias-url]');
if (registration) {
    const {real_name: name, username: alias, password} = registration.elements;
    const hint = document.querySelector('[data-alias-message]');
    const normalize = text => text.normalize('NFD').toLowerCase().replace(/[^a-z0-9]/g, '');
    let timer, request;
    const check = () => {
        clearTimeout(timer);
        request?.abort();
        alias.setCustomValidity('');
        if (!name.value || !alias.value || !alias.validity.valid) {
            hint.textContent = '3–24 karakter. Gunakan huruf kecil, angka, atau garis bawah.';
            return;
        }
        const key = normalize(alias.value);
        const parts = (name.value.match(/[\p{L}\p{N}]+/gu) || []).map(normalize);
        if (parts.some(part => part && (part === key || (part.length >= 2 && key.includes(part))))) {
            hint.textContent = 'Pilih samaran yang tidak mengandung bagian nama asli.';
            alias.setCustomValidity(hint.textContent);
            return;
        }
        hint.textContent = 'Memeriksa ketersediaan…';
        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const response = await fetch(registration.dataset.aliasUrl, {
                    method:'POST', headers:jsonHeaders, signal:request.signal,
                    body:JSON.stringify({real_name:name.value, username:alias.value})
                });
                if (!response.ok) throw new Error();
                const result = await response.json();
                hint.textContent = result.message;
                alias.setCustomValidity(result.ok ? '' : result.message);
            } catch (error) {
                if (error.name !== 'AbortError') hint.textContent = 'Nama samaran akan diperiksa saat mendaftar.';
            }
        }, 350);
    };
    [name, alias].forEach(field => field.addEventListener('input', check));
    password.addEventListener('input', () => {
        const value = password.value;
        const varied = [/[a-z]/, /[A-Z]/, /\d/, /[^a-z0-9]/i].filter(pattern => pattern.test(value)).length;
        document.querySelector('[data-strength]').textContent =
            value.length < 8 ? 'Minimal 8 karakter.' : value.length >= 12 && varied >= 3 ? 'Estimasi kekuatan: kuat.' : 'Estimasi kekuatan: sedang.';
    });
}

document.querySelectorAll('[data-drop]').forEach(zone => {
    const input = zone.querySelector('input');
    const preview = zone.querySelector('img');
    const name = zone.querySelector('[data-file-name]');
    let objectUrl;
    const render = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        const file = input.files[0];
        input.setCustomValidity(file && file.size > 3 * 1024 * 1024 ? 'Ukuran KTM melebihi 3 MB.' : '');
        name.hidden = !file;
        name.textContent = file ? file.name + (input.validationMessage ? ' · ' + input.validationMessage : '') : '';
        preview.hidden = !file || !['image/png','image/jpeg'].includes(file.type) || !!input.validationMessage;
        if (!preview.hidden) preview.src = objectUrl = URL.createObjectURL(file);
        else preview.removeAttribute('src');
    };
    input.addEventListener('change', render);
    zone.addEventListener('dragover', event => { event.preventDefault(); zone.classList.add('drag'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag'));
    zone.addEventListener('drop', event => {
        event.preventDefault();
        zone.classList.remove('drag');
        const file = event.dataTransfer.files[0];
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
        render();
    });
});

document.querySelectorAll('[data-counter]').forEach(text => {
    const render = () => text.form.querySelector('[data-remaining]').textContent =
        'Sisa ' + (text.maxLength - text.value.length) + ' karakter';
    text.addEventListener('input', render);
    render();
});

document.querySelectorAll('[data-like-url]').forEach(button => button.addEventListener('click', async () => {
    button.disabled = true;
    try {
        const response = await fetch(button.dataset.likeUrl, {
            method:'POST', headers:jsonHeaders,
            body:JSON.stringify({liked:button.getAttribute('aria-pressed') !== 'true'})
        });
        if (!response.ok) throw new Error();
        const result = await response.json();
        button.setAttribute('aria-pressed', result.liked);
        button.querySelector('span').textContent = result.count;
    } catch {
        window.alert('Reaksi gagal disimpan. Coba lagi.');
    } finally {
        button.disabled = false;
    }
}));

document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = 'Tersalin';
    } catch {
        window.prompt('Salin link menfess', button.dataset.copy);
    }
}));

document.querySelectorAll('[data-confirm]').forEach(button => button.addEventListener('click', event => {
    if (!window.confirm(button.dataset.confirm)) event.preventDefault();
}));