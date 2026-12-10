const token = document.querySelector('meta[name="csrf-token"]').content;
const jsonHeaders = {'Accept':'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':token};

document.querySelectorAll('[data-attachment-picker]').forEach(picker => {
    const input = picker.querySelector('input[type=file]');
    const name = picker.querySelector('[data-attachment-name]');
    const label = picker.querySelector('[data-attachment-label]');
    const clear = picker.querySelector('[data-attachment-clear]');
    const status = picker.querySelector('[data-attachment-status]');
    const max = Number(picker.dataset.maxBytes);
    const format = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
    const refresh = () => {
        const file = input.files[0];
        const unit = file?.size >= 1024 ** 2 ? 'MB' : 'KB';
        const factor = unit === 'MB' ? 1024 ** 2 : 1024;
        name.textContent = file ? file.name + ' · ' + format.format(file.size / factor) + ' ' + unit : '';
        label.textContent = file ? 'Ganti' : 'Tambah lampiran';
        clear.hidden = !file;
        const error = file?.size > max ? 'Ukuran lampiran maksimal 50 MB.' : '';
        input.setCustomValidity(error);
        status.textContent = error;
    };
    input.addEventListener('change', refresh);
    clear.addEventListener('click', () => {
        input.value = '';
        refresh();
        input.focus();
    });
});

document.querySelectorAll('[data-sensitive-attachment]').forEach(details => {
    const reveal = () => {
        if (details.open) {
            details.querySelectorAll('[data-attachment-src]').forEach(media => {
                media.src = media.dataset.attachmentSrc;
                media.removeAttribute('data-attachment-src');
            });
        }
    };
    details.addEventListener('toggle', reveal);
    reveal();
});

const tagDialog = document.querySelector('.tag-dialog');
const tagName = document.querySelector('#tag-dialog-name');
const tagDescription = document.querySelector('#tag-dialog-description');
let activeTag;

document.addEventListener('click', event => {
    const button = event.target.closest('[data-tag-name]');
    if (button) {
        activeTag = button;
        tagName.textContent = button.dataset.tagName;
        tagName.classList.toggle('moderator-tag', button.classList.contains('moderator-tag'));
        for (const property of ['--tag-bg', '--tag-fg']) {
            tagName.style.setProperty(property, button.style.getPropertyValue(property));
        }
        tagDescription.textContent = button.dataset.tagDescription;
        tagDialog.showModal();
    }
});

tagDialog.querySelector('[data-dialog-close]').addEventListener('click', () => tagDialog.close());
tagDialog.addEventListener('close', () => activeTag?.focus({preventScroll: true}));

function tagTextColor(hex) {
    const channels = hex.slice(1).match(/../g).map(pair => {
        const value = parseInt(pair, 16) / 255;
        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
    return luminance > 0.179 ? '#000000' : '#FFFFFF';
}

document.querySelectorAll('[data-tag-color-field]').forEach(field => {
    const picker = field.querySelector('[data-tag-picker]');
    const hex = field.querySelector('[data-tag-hex]');
    const preview = field.querySelector('[data-tag-preview]');
    const name = hex.form.elements.namedItem('name');
    const fallbackName = preview.textContent.trim();

    const showName = () => {
        const value = name.value.trim().replace(/^#/, '').toLowerCase();
        preview.textContent = /^[a-z0-9_]{1,24}$/.test(value) ? '#' + value : fallbackName;
    };
    if (name) {
        name.addEventListener('input', showName);
        showName();
    }

    const showColor = () => {
        if (/^#[0-9a-f]{6}$/i.test(hex.value)) {
            picker.value = hex.value;
            preview.style.setProperty('--tag-bg', hex.value);
            preview.style.setProperty('--tag-fg', tagTextColor(hex.value));
        } else if (hex.value === '') {
            picker.value = field.dataset.defaultColor;
            preview.style.removeProperty('--tag-bg');
            preview.style.removeProperty('--tag-fg');
        }
    };
    picker.addEventListener('input', () => {
        hex.value = picker.value.toUpperCase();
        showColor();
    });
    hex.addEventListener('input', showColor);
    showColor();
});

function showAvatarFace(avatar, {faceUrl, spriteCell}) {
    avatar.toggleAttribute('data-avatar-image', Boolean(faceUrl));
    if (faceUrl) {
        avatar.style.setProperty('--avatar-image', 'url("' + faceUrl + '")');
        delete avatar.dataset.expression;
    } else {
        avatar.style.removeProperty('--avatar-image');
        avatar.dataset.expression = spriteCell;
    }
}

const profileDialog = document.querySelector('#profile-dialog');
const profileName = profileDialog.querySelector('#profile-name');
const profileAvatar = profileDialog.querySelector('[data-profile-avatar]');
const profileTag = profileDialog.querySelector('[data-profile-tag]');
const profileCard = profileDialog.querySelector('.profile-card');
const profileEdit = profileDialog.querySelector('[data-profile-edit]');
const profileForm = profileDialog.querySelector('[data-profile-editor]');
const profileClose = profileDialog.querySelector('[data-profile-close]');
const profileStatus = profileDialog.querySelector('[data-profile-status]');
let profileTrigger;

function showProfileIdentity(trigger) {
    const identity = trigger.closest('.account-identity');
    const avatar = identity.querySelector('.avatar').cloneNode(true);
    const tag = identity.querySelector('.identity-tag');
    const canEdit = profileForm?.dataset.profileEditor === trigger.dataset.profileUsername;
    profileName.textContent = trigger.textContent;
    profileAvatar.replaceChildren(avatar);
    profileCard.style.setProperty('--profile-color', avatar.style.getPropertyValue('--avatar-color'));
    profileTag.replaceChildren(...(tag ? [tag.cloneNode(true)] : []));
    profileTag.hidden = !tag;
    profileEdit.hidden = !canEdit;
    if (profileForm) profileForm.hidden = true;
}

document.querySelectorAll('[data-profile-username]').forEach(trigger => {
    trigger.addEventListener('click', () => {
        profileTrigger = trigger;
        profileStatus.textContent = '';
        showProfileIdentity(trigger);
        profileDialog.showModal();
        profileDialog.scrollTop = 0;
    });
});

profileClose.addEventListener('click', () => {
    if (!profileForm?.hasAttribute('aria-busy')) profileDialog.close();
});
profileDialog.addEventListener('cancel', event => {
    if (profileForm?.hasAttribute('aria-busy')) event.preventDefault();
});
profileDialog.addEventListener('close', () => profileTrigger?.focus({preventScroll: true}));

if (profileForm) {
    const error = profileForm.querySelector('[data-profile-error]');
    const save = profileForm.querySelector('[type=submit]');
    const cancel = profileForm.querySelector('[data-profile-cancel]');
    const options = profileForm.querySelectorAll('fieldset');
    profileEdit.addEventListener('click', () => {
        profileForm.reset();
        profileStatus.textContent = '';
        error.hidden = true;
        profileEdit.hidden = true;
        profileForm.hidden = false;
        profileForm.querySelector('h3').focus();
    });
    const finishEdit = () => {
        showProfileIdentity(profileTrigger);
        profileEdit.focus();
        profileDialog.scrollTop = 0;
    };
    cancel.addEventListener('click', finishEdit);
    profileForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (profileForm.hasAttribute('aria-busy')) return;
        const body = new FormData(profileForm);
        profileForm.setAttribute('aria-busy', 'true');
        profileClose.setAttribute('aria-disabled', 'true');
        save.setAttribute('aria-disabled', 'true');
        save.textContent = 'Menyimpan…';
        profileStatus.textContent = save.textContent;
        cancel.disabled = true;
        options.forEach(group => group.disabled = true);
        error.hidden = true;
        try {
            const response = await fetch(profileForm.action, {
                method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': token}, body,
            });
            if (!response.ok) {
                const result = response.status === 422 ? await response.json() : null;
                throw new Error(result?.message || 'Avatar gagal disimpan. Coba lagi.');
            }
            const avatar = await response.json();
            for (const trigger of document.querySelectorAll('[data-profile-username]')) {
                if (trigger.dataset.profileUsername !== profileForm.dataset.profileEditor) continue;
                const thumbnail = trigger.closest('.account-identity').querySelector('.avatar');
                showAvatarFace(thumbnail, avatar);
                thumbnail.style.setProperty('--avatar-color', avatar.avatarColor);
            }
            for (const [name, id] of [['avatar_expression_id', avatar.expressionId], ['avatar_color_id', avatar.colorId]]) {
                for (const choice of profileForm.querySelectorAll('input[name="' + name + '"]')) {
                    choice.defaultChecked = choice.value === String(id);
                }
            }
            finishEdit();
            profileStatus.textContent = 'Avatar berhasil disimpan.';
        } catch (failure) {
            error.textContent = failure instanceof TypeError ? 'Koneksi gagal. Coba simpan lagi.' : failure.message;
            error.hidden = false;
            profileStatus.textContent = '';
        } finally {
            profileForm.removeAttribute('aria-busy');
            profileClose.removeAttribute('aria-disabled');
            save.removeAttribute('aria-disabled');
            save.textContent = 'Simpan avatar';
            cancel.disabled = false;
            options.forEach(group => group.disabled = false);
        }
    });
}

document.querySelectorAll('[data-avatar-editor]').forEach(editor => {
    const isProfile = editor === profileForm;
    editor.addEventListener('change', ({target}) => {
        const avatar = isProfile ? profileAvatar.querySelector('.avatar') : editor.closest('.avatar-editor').querySelector('.avatar-preview');
        if (target.name === 'avatar_expression_id') {
            showAvatarFace(avatar, target.dataset);
        } else if (target.name === 'avatar_color_id') {
            avatar.style.setProperty('--avatar-color', target.dataset.avatarColor);
            if (isProfile) profileCard.style.setProperty('--profile-color', target.dataset.avatarColor);
        }
    });
});

const avatarCatalogForm = document.querySelector('[data-avatar-catalog-form]');
if (avatarCatalogForm) {
    const avatarPreview = avatarCatalogForm.closest('.avatar-editor').querySelector('.avatar-preview');
    const picker = avatarCatalogForm.querySelector('[data-avatar-picker]');
    if (picker) {
        const hex = avatarCatalogForm.elements.hex;
        const showHex = () => {
            if (/^#[a-f0-9]{6}$/i.test(hex.value)) {
                picker.value = hex.value;
                avatarPreview.style.setProperty('--avatar-color', hex.value);
            }
        };
        picker.addEventListener('input', () => {
            hex.value = picker.value.toUpperCase();
            showHex();
        });
        hex.addEventListener('input', showHex);
        showHex();
    } else {
        const image = avatarCatalogForm.elements.image;
        const originalImage = avatarPreview.style.getPropertyValue('--avatar-image');
        let previewUrl;
        image.addEventListener('change', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const file = image.files[0];
            previewUrl = file ? URL.createObjectURL(file) : null;
            avatarPreview.toggleAttribute('data-avatar-image', Boolean(previewUrl || originalImage));
            avatarPreview.style.setProperty('--avatar-image', previewUrl ? 'url("' + previewUrl + '")' : originalImage);
        });
    }
}

const root = document.documentElement;
const themeToggle = document.querySelector('[data-theme-toggle]');
const syncTheme = () => themeToggle.setAttribute('aria-pressed', root.dataset.theme === 'dark');
syncTheme();
themeToggle.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    syncTheme();
    try { localStorage.setItem('sepens-theme', root.dataset.theme); } catch {}
});

const menuToggle = document.querySelector('[data-nav-toggle]');
const nav = menuToggle.closest('nav');
const mobileNav = matchMedia('(max-width: 52rem)');
function setMenu(open) {
    menuToggle.setAttribute('aria-expanded', String(open));
    document.getElementById(menuToggle.getAttribute('aria-controls')).hidden = mobileNav.matches && !open;
}
function resizeMenu() {
    const focusInLinks = document.querySelector('.navlinks').contains(document.activeElement);
    menuToggle.hidden = !mobileNav.matches;
    setMenu(focusInLinks && mobileNav.matches);
}
resizeMenu();
mobileNav.addEventListener('change', resizeMenu);
menuToggle.addEventListener('click', () => setMenu(menuToggle.getAttribute('aria-expanded') !== 'true'));
nav.addEventListener('keydown', event => {
    if (event.key === 'Escape' && mobileNav.matches && menuToggle.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        menuToggle.focus();
    }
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
    if (button.getAttribute('aria-busy') === 'true') return;
    button.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(button.dataset.likeUrl, {
            method:'POST', headers:jsonHeaders,
            body:JSON.stringify({liked:button.getAttribute('aria-pressed') !== 'true'})
        });
        if (!response.ok) throw new Error();
        const result = await response.json();
        button.setAttribute('aria-pressed', result.liked);
        button.querySelector('[data-like-count]').textContent = result.count;
    } catch {
        window.alert('Reaksi gagal disimpan. Coba lagi.');
    } finally {
        button.removeAttribute('aria-busy');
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

// Keep the submitter enabled so named moderation actions are included in the POST.
document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented) return;
    const button = event.submitter;
    if (form.hasAttribute('aria-busy') || (button?.dataset.confirm && !window.confirm(button.dataset.confirm))) {
        event.preventDefault();
        return;
    }
    form.setAttribute('aria-busy', 'true');
    const uploading = [...form.querySelectorAll('input[type=file]')].some(input => input.files.length);
    const status = uploading ? 'Mengunggah…' : 'Memproses…';
    document.querySelector('#action-status').textContent = status;
    form.querySelectorAll('button[type=submit]').forEach(control => control.setAttribute('aria-disabled', 'true'));
    if (button) {
        button.dataset.idleLabel = button.textContent;
        button.textContent = status;
    }
});
window.addEventListener('pageshow', () => {
    document.querySelector('#action-status').textContent = '';
    document.querySelectorAll('form[aria-busy]').forEach(form => {
        form.removeAttribute('aria-busy');
        form.querySelectorAll('button[aria-disabled]').forEach(control => control.removeAttribute('aria-disabled'));
        const button = form.querySelector('[data-idle-label]');
        if (button) {
            button.textContent = button.dataset.idleLabel;
            delete button.dataset.idleLabel;
        }
    });
});
