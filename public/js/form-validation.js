/**
 * Validasi form ala Tuntas: ganti popup bawaan browser dengan pesan di bawah kolom.
 * Pakai: tambahkan atribut data-validate pada <form>. Pesan khusus bisa lewat data-msg="..." di kolom.
 */
(function () {
    function labelOf(field) {
        const label = field.id ? document.querySelector('label[for="' + field.id + '"]') : null;
        if (field.type === 'radio') {
            const group = field.closest('[data-field-group]');
            return group ? group.dataset.fieldGroup : 'Pilihan ini';
        }
        return label ? label.textContent.trim().replace(/\s*\(opsional\)$/i, '') : 'Kolom ini';
    }

    function messageFor(field) {
        if (field.dataset.msg && field.validity.valueMissing) {
            return field.dataset.msg;
        }
        if (field.validity.valueMissing) {
            if (field.type === 'radio') {
                return 'Pilih salah satu ' + labelOf(field).toLowerCase() + '.';
            }
            if (field.type === 'file') {
                return 'Foto wajib dilampirkan.';
            }
            return labelOf(field) + ' wajib diisi.';
        }
        if (field.validity.typeMismatch && field.type === 'email') {
            return 'Format email belum benar, contoh: nama@email.com';
        }
        if (field.validity.tooShort) {
            return labelOf(field) + ' minimal ' + field.minLength + ' karakter.';
        }
        if (field.validity.patternMismatch && field.dataset.msgPattern) {
            return field.dataset.msgPattern;
        }
        if (field.validity.customError) {
            return field.validationMessage; // pesan khusus yang sudah diset dalam bahasa Indonesia
        }
        return labelOf(field) + ' belum sesuai.';
    }

    /** Tempat pesan: setelah grup radio, label foto, atau kolomnya sendiri. */
    function anchorOf(field) {
        if (field.dataset.anchor && document.getElementById(field.dataset.anchor)) {
            return document.getElementById(field.dataset.anchor);
        }
        if (field.type === 'radio') {
            return field.closest('[data-field-group]') || field.parentElement;
        }
        if ((field.type === 'file' || field.type === 'checkbox') && field.id) {
            return document.querySelector('label[for="' + field.id + '"]') || field;
        }
        return field;
    }

    function clearError(field) {
        const anchor = anchorOf(field);
        const fields = field.type === 'radio' ? field.form.querySelectorAll('input[name="' + field.name + '"]') : [field];
        fields.forEach(function (f) { f.classList.remove('is-invalid'); });
        anchor.classList.remove('is-invalid-group');
        const next = anchor.nextElementSibling;
        if (next && next.classList.contains('js-error')) {
            next.remove();
        }
    }

    function showError(field) {
        clearError(field);
        const anchor = anchorOf(field);
        if (field.type === 'checkbox') {
            field.classList.add('is-invalid');
        } else if (field.type === 'radio' || field.type === 'file') {
            anchor.classList.add('is-invalid-group');
        } else {
            field.classList.add('is-invalid');
        }
        const error = document.createElement('div');
        error.className = 'field-error js-error';
        error.setAttribute('role', 'alert');
        error.innerHTML = '<i class="ph-bold ph-warning-circle"></i><span></span>';
        error.querySelector('span').textContent = messageFor(field);
        anchor.insertAdjacentElement('afterend', error);
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.noValidate = true;

        form.addEventListener('submit', function (event) {
            let firstInvalid = null;
            const checkedRadioGroups = {};

            form.querySelectorAll('input, select, textarea').forEach(function (field) {
                if (field.type === 'radio') {
                    if (checkedRadioGroups[field.name]) {
                        return;
                    }
                    checkedRadioGroups[field.name] = true;
                }
                if (field.checkValidity()) {
                    clearError(field);
                    return;
                }
                showError(field);
                firstInvalid = firstInvalid || field;
            });

            if (firstInvalid) {
                event.preventDefault();
                const target = anchorOf(firstInvalid);
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (firstInvalid.type !== 'file') {
                    firstInvalid.focus({ preventScroll: true });
                }
            }
        });

        // Hapus pesan begitu pengguna mulai memperbaiki
        form.addEventListener('input', function (event) {
            if (event.target.checkValidity && event.target.checkValidity()) {
                clearError(event.target);
            }
        });
        form.addEventListener('change', function (event) {
            if (event.target.checkValidity && event.target.checkValidity()) {
                clearError(event.target);
            }
        });
    });
})();
