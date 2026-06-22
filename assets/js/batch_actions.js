/**
 * Shared batch select & delete utilities.
 *
 * Usage:
 *   toggleSelectAll(masterCheckbox, '.item-checkbox')
 *   batchDelete('.item-checkbox:checked', 'api/delete_endpoint.php', 'Hapus item yang dipilih?', 'Gagal menghapus.')
 */

/**
 * Toggle all checkboxes matching the given selector.
 * @param {HTMLInputElement} master - The "select all" checkbox
 * @param {string} selector - CSS selector for item checkboxes
 */
function toggleSelectAll(master, selector) {
    var checks = document.querySelectorAll(selector);
    checks.forEach(function(ch) {
        ch.checked = master.checked;
    });
}

/**
 * Collect checked IDs, confirm, and POST a batch delete request.
 * Reloads the page on success.
 *
 * @param {string} checkboxSelector - CSS selector for checked checkboxes (e.g. '.hutang-checkbox:checked')
 * @param {string} apiUrl - The API endpoint to POST to
 * @param {string} confirmMsg - Confirmation dialog message
 * @param {string} errorMsg - Error alert message on failure
 * @param {string} [emptyMsg] - Alert when nothing is selected
 */
function batchDelete(checkboxSelector, apiUrl, confirmMsg, errorMsg, emptyMsg) {
    var checks = document.querySelectorAll(checkboxSelector);
    if (!checks.length) {
        alert(emptyMsg || 'Silakan pilih minimal satu item yang akan dihapus.');
        return;
    }
    if (!confirm(confirmMsg)) {
        return;
    }
    var ids = [];
    checks.forEach(function(ch) {
        ids.push(ch.value);
    });
    fetch(apiUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ ids: ids })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.status === 'success') {
            location.reload();
        } else {
            alert(errorMsg || 'Terjadi kesalahan.');
        }
    })
    .catch(function() {
        alert('Terjadi kesalahan saat menghapus data.');
    });
}
