@once
<script>
window.PNSafe = Object.freeze({
  text(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[character]));
  },
  url(value) {
    try { const url = new URL(String(value), location.origin); return ['http:', 'https:'].includes(url.protocol) ? url.href : ''; } catch { return ''; }
  },
  id(value) { const number = Number(value); return Number.isSafeInteger(number) && number > 0 ? number : 0; }
});
</script>
@endonce
