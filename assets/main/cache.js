const clearCacheBtn = document.getElementById('clear-cache-btn');

clearCacheBtn?.addEventListener('click', () => {
    hideAllAlert();
    showClearCacheBtnSpinner();
    const csrf = clearCacheBtn.attributes['data-csrf'].value;
    const request = new XMLHttpRequest();
    request.open('POST', window.location.href);
    request.onload = function () {
        hideClearCacheBtnSpinner();
        if (request.status === 200) {
            document.getElementById('clear-cache-alert-success').classList.remove('d-none');
        } else {
            const alertDanger = document.getElementById('clear-cache-alert-danger');
            alertDanger.classList.remove('d-none');
            alertDanger.innerText = request.responseText;
        }
    };
    request.onerror = function () {
        hideClearCacheBtnSpinner();
    };

    const formData = new FormData();
    formData.append('_csrf', csrf);
    formData.append('clearSiteCache', document.getElementById('clearSiteCache').checked);
    formData.append('clearDoctrineCache', document.getElementById('clearDoctrineCache').checked);
    request.send(formData);
});

function showClearCacheBtnSpinner() {
    clearCacheBtn.disabled = true;
    document.getElementById('clear-cache-btn-spinner').classList.remove('d-none');
}

function hideClearCacheBtnSpinner() {
    document.getElementById('clear-cache-btn-spinner').classList.add('d-none');
    clearCacheBtn.disabled = false;
}

function hideAllAlert() {
    for (const alert of document.getElementsByClassName('alert')) {
        alert.classList.add('d-none');
    }
}

const clearCacheCheckboxList = document.getElementsByClassName('form-check-input');
if (clearCacheCheckboxList !== null) {
    for (const inputEl of clearCacheCheckboxList) {
        inputEl.addEventListener('click', (event) => {
            let isAllUnchecked = true;
            for (const inputEl of clearCacheCheckboxList) {
                if (inputEl.checked) {
                    isAllUnchecked = false;
                    break;
                }
            }
            clearCacheBtn.disabled = isAllUnchecked;
        });
    }
}
