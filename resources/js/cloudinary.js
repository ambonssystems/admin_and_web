/** Admin > Brand > Cloudinary: cloud name, API key, API secret (shown masked), folder, connection test. */
export function initAmbonsCloudinary() {
    const card = document.getElementById('cldCard');
    if (!card) return;
    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const api = async (url, method = 'GET', body = null) => {
        const res = await fetch('/api/admin' + url, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body ? { 'Content-Type': 'application/json' } : {}) }, body: body ? JSON.stringify(body) : null });
        const d = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(d.errors || {}).flat()[0] || d.message || 'Request failed');
        return d;
    };
    const say = (t, ok) => { const m = $('cldMsg'); m.textContent = t; m.className = 'sm:col-span-2 text-xs min-h-[16px] ' + (ok === false ? 'text-danger' : ok ? 'text-green-700' : 'text-mute'); };
    const fill = (d) => {
        $('cldCloud').value = d.cloud || ''; $('cldKey').value = d.key || ''; $('cldFolder').value = d.folder || '';
        $('cldSecret').value = ''; $('cldSecret').placeholder = d.secret_set ? d.secret_mask : '';
        $('cldState').textContent = d.enabled ? 'Active: new uploads go to Cloudinary' : 'Not set up: uploads stay on our server';
    };
    const form = () => ({ cloud: $('cldCloud').value.trim(), key: $('cldKey').value.trim(), secret: $('cldSecret').value, folder: $('cldFolder').value.trim() });
    const busy = (b, on) => { b.disabled = on; };

    api('/cloudinary').then(fill).catch((e) => say(e.message, false));
    $('cldForm').addEventListener('submit', (e) => e.preventDefault());
    $('cldSave').addEventListener('click', async (e) => {
        busy(e.currentTarget, true);
        try { const d = await api('/cloudinary', 'PUT', form()); fill(d); say(d.message, true); } catch (x) { say(x.message, false); }
        busy(e.currentTarget, false);
    });
    $('cldTest').addEventListener('click', async (e) => {
        busy(e.currentTarget, true); say('Checking...');
        try { const d = await api('/cloudinary/test', 'POST', form()); say(d.message, d.ok); } catch (x) { say(x.message, false); }
        busy(e.currentTarget, false);
    });
}
