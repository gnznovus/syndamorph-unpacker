(() => {
    'use strict';
    const button = document.getElementById('smup-install-plugin-update');
    const status = document.getElementById('smup-plugin-update-progress');
    if (!button || !status) return;
    const check = document.querySelector('#smup-force-update-check [type="submit"]');
    let busy = false;
    const setBusy = value => {
        busy = value;
        button.disabled = value;
        if (check) check.disabled = value;
        button.setAttribute('aria-busy', String(value));
    };
    button.addEventListener('click', () => {
        if (busy) return;
        if (!window.wp?.updates?.ajax || !window.wp?.updates?.ajaxNonce) {
            status.textContent = 'Native updater unavailable. Use the Plugins page.';
            return;
        }
        setBusy(true);
        status.textContent = 'Downloading and installing the update…';
        // Core owns the nonce, capability checks, plugin identity, upgrade, and filesystem handling.
        // Never send a package URL or a client-supplied version to the installer.
        try {
            window.wp.updates.ajax('update-plugin', {
                plugin: button.dataset.plugin,
                slug: button.dataset.slug,
                success: response => {
                    status.textContent = 'Update installed. Reloading…';
                    window.location.assign(button.dataset.reload);
                },
                error: response => {
                    const detail = response?.errorMessage || response?.message || '';
                    status.textContent = 'Update failed. ' + (typeof detail === 'string' ? detail : '') +
                        ' If filesystem credentials are required, use the Plugins page.';
                    setBusy(false);
                }
            });
        } catch {
            status.textContent = 'Could not start the native updater. Use the Plugins page.';
            setBusy(false);
        }
    });
})();
