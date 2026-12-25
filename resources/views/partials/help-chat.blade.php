{{-- "Ask for help": button + popup chat with our team. For a logged-in store. --}}
<button type="button" id="helpOpen" data-modal-open="helpModal" class="btn !min-h-[42px] border-line bg-paper text-ink hover:border-blue hover:text-bluetext">Ask for help</button>
<style>
    /* chat: messages scroll above, the typing row stays at the bottom */
    #helpModal[open] { height: min(640px, calc(100dvh - 16px)); }
    #helpModal > div:nth-child(2) { display: flex; flex-direction: column; overflow: hidden; }
</style>
<x-modal id="helpModal" title="Ask for help" :footer="false">
    <div class="flex flex-col gap-3 flex-1 min-h-0">
        <p id="helpState" class="rounded-2xl bg-lav text-bluetext text-sm px-4 py-3" aria-live="polite">Loading...</p>
        <div id="helpThread" class="flex-1 min-h-0 overflow-y-auto overscroll-contain grid content-start gap-2" role="log" aria-live="polite"></div>
        <div id="helpPerm" class="hidden shrink-0 rounded-2xl border border-line px-4 py-3 gap-2" aria-live="polite">
            <p class="text-sm text-ink"></p>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" data-perm="no" class="btn !min-h-[40px] border border-line bg-paper text-ink">Do not allow</button>
                <button type="button" data-perm="allow" class="btn !min-h-[40px] bg-blue text-blueink">Allow</button>
                <button type="button" data-perm="stop" class="btn !min-h-[40px] border border-danger/40 bg-paper text-danger">Stop now</button>
            </div>
        </div>
        <form id="helpForm" class="grid gap-2 shrink-0" novalidate>
            <p id="helpPicked" class="hidden items-center gap-2 text-sm text-ink"><span class="min-w-0 truncate"></span>
                <button type="button" id="helpDrop" aria-label="Remove file" class="w-8 h-8 shrink-0 rounded-full grid place-items-center hover:text-bluetext cursor-pointer"><x-icon name="cancel-01" size="text-[16px]" /></button></p>
            <div class="flex items-end gap-2">
                <button type="button" id="helpAttach" aria-label="Attach a file (image or PDF, max 2 MB)" title="Image or PDF, max 2 MB" class="btn !min-h-[48px] !w-12 !px-0 shrink-0 bg-lav text-bluetext"><x-icon name="attachment-01" /></button>
                <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden">
                <textarea name="message" rows="1" maxlength="1000" aria-label="Your message" placeholder="Describe your problem" class="min-w-0 flex-1 resize-none max-h-[140px] rounded-2xl border border-line bg-lav/40 px-4 py-3 text-base text-ink focus:border-blue focus:bg-paper focus:outline-none"></textarea>
                <button type="submit" aria-label="Send" title="Send" class="btn !min-h-[48px] !w-12 !px-0 shrink-0 bg-blue text-blueink hover:bg-ink hover:text-paper"><x-icon name="sent" /></button>
            </div>
        </form>
    </div>
</x-modal>
<script>
(function () {
  var modal = document.getElementById('helpModal'), form = document.getElementById('helpForm'), box = form.elements.message;
  var thread = document.getElementById('helpThread'), state = document.getElementById('helpState'), csrf = document.querySelector('meta[name="csrf-token"]').content, timer = null, count = -1;
  function paint(t) {
    state.textContent = !t ? 'Tell us what you need help with. You get a help token and our team replies right here.'
      : !t.open ? 'Chat ' + t.token + ' is closed. Send a new message to get a new token.'
      : t.position ? 'Your help token is ' + t.token + '. You are number ' + t.position + ' in the queue. Our team may be busy; the reply will show here.'
      : 'Help token ' + t.token + '. Our team has replied.';
    permission(t);
    var list = t ? t.messages : [];
    if (list.length === count) return;
    count = list.length; thread.textContent = '';
    list.forEach(function (m) {
      var d = document.createElement('div'), p = document.createElement('p'), s = document.createElement('p');
      d.className = 'rounded-2xl px-3 py-2 max-w-[85%] ' + (m.from === 'user' ? 'justify-self-end bg-lav text-bluetext' : 'justify-self-start border border-line text-ink');
      p.className = 'whitespace-pre-wrap break-words text-[15px]'; p.textContent = m.text;
      s.className = 'text-xs text-mute'; s.textContent = (m.from === 'user' ? 'You' : m.from === 'bot' ? 'Assistant (automatic)' : 'Ambons team') + ' · ' + m.at;
      d.appendChild(p);
      if (m.file) {
        var a = document.createElement('a');
        a.href = '/store/help/file/' + Number(m.id); a.textContent = m.file; a.className = 'block underline break-all text-[15px]';
        d.appendChild(a);
      }
      d.appendChild(s); thread.appendChild(d);
    });
    if (thread.lastChild) thread.lastChild.scrollIntoView({ block: 'nearest' });
  }
  var perm = document.getElementById('helpPerm'), opener = document.getElementById('helpOpen');
  function permission(t) {
    var asked = !!(t && t.asked), on = !!(t && t.allowed_until);
    perm.classList.toggle('hidden', !asked && !on); perm.classList.toggle('grid', asked || on);
    perm.querySelector('p').textContent = asked ? 'Ambons support is asking for your permission. Read the request above.'
      : on ? 'Support may open your panel until ' + new Date(t.allowed_until.replace(' ', 'T') + 'Z').toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' }) + ' or until this chat is closed.' : '';
    perm.querySelector('[data-perm=allow]').hidden = perm.querySelector('[data-perm=no]').hidden = !asked;
    perm.querySelector('[data-perm=stop]').hidden = asked || !on;
    opener.textContent = asked ? 'Support needs your permission' : 'Ask for help';
  }
  perm.addEventListener('click', function (e) {
    var b = e.target.closest('[data-perm]'); if (!b) return;
    var data = new FormData(); data.append('answer', b.dataset.perm); b.disabled = true;
    call(data, '/store/help/permission').catch(function (x) { state.textContent = x.message; }).then(function () { b.disabled = false; });
  });
  function call(body, url) {
    return fetch(url || '/store/help', body ? { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: body } : { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error((j.errors && Object.values(j.errors)[0][0]) || j.message || 'Could not send. Try again.'); paint(j.ticket); }); });
  }
  function load() { call().catch(function () { state.textContent = 'Could not load the chat. Please try again.'; }); }
  document.getElementById('helpOpen').addEventListener('click', function () { clearInterval(timer); load(); timer = setInterval(function () { if (!modal.open) return clearInterval(timer); if (!document.hidden) load(); }, 5000); });
  modal.addEventListener('close', function () { clearInterval(timer); });
  call().catch(function () {});   // a waiting request shows on the button
  var file = form.elements.file, picked = document.getElementById('helpPicked');
  function showFile() {
    var f = file.files[0];
    picked.classList.toggle('hidden', !f); picked.classList.toggle('flex', !!f);
    picked.querySelector('span').textContent = f ? f.name : '';
  }
  document.getElementById('helpAttach').addEventListener('click', function () { file.click(); });
  document.getElementById('helpDrop').addEventListener('click', function () { file.value = ''; showFile(); });
  file.addEventListener('change', function () {
    FieldErr.begin(form);
    if (file.files[0] && file.files[0].size > 2 * 1024 * 1024) { file.value = ''; FieldErr.set(box, 'The file must be 2 MB or smaller.'); }
    showFile();
  });
  function grow() { box.style.height = 'auto'; if (box.value) box.style.height = Math.min(box.scrollHeight + 2, 140) + 'px'; }
  box.addEventListener('input', grow);
  box.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); } });
  form.addEventListener('submit', function (e) {
    e.preventDefault(); FieldErr.begin(form);
    if (!box.value.trim() && !file.files[0]) return FieldErr.set(box, 'Write your message or attach a file.');
    var b = form.querySelector('[type=submit]'); b.disabled = true;
    call(new FormData(form)).then(function () { form.reset(); showFile(); grow(); }).catch(function (x) { FieldErr.set(box, x.message); }).then(function () { b.disabled = false; });
  });
})();
</script>
