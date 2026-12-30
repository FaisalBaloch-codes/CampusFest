const $$ = s => document.querySelectorAll(s);
const rules = {name:/^[\p{L} .'-]{3,80}$/u, reg_no:/^[A-Za-z0-9\/-]{4,30}$/, email:/^[^\s@]+@[^\s@]+\.[^\s@]+$/, phone:/^\+?\d{10,15}$/, password:/^.{8,}$/};
function toast(msg) { const t = document.getElementById('toast'); t.textContent = msg; t.style.display = 'block'; setTimeout(() => t.style.display = 'none', 3500); }
async function send(body) {
  try {
    const res = await fetch('api.php', {method:'POST', body, headers:{'X-CSRF': document.querySelector('[name=csrf]').content}});
    const data = await res.json(); toast(data.msg);
    if (data.ok) setTimeout(() => location.search.includes('edit=') ? location.href = location.pathname : location.reload(), 900);
  } catch { toast('Network error. Try again.'); }
}
$$('form.ajax').forEach(f => f.onsubmit = e => { e.preventDefault(); send(new FormData(f)); });
$$('[data-action]').forEach(b => b.onclick = () => { if (confirm(b.textContent + '?')) send(new URLSearchParams(b.dataset)); });
// Regex check before the register form is submitted
$$('form.validate').forEach(f => f.onsubmit = e => {
  if (!f.elements.confirm) return;
  let ok = true;
  for (const [name, rule] of Object.entries(rules)) {
    const el = f.elements[name], good = rule.test(el.value.trim()); el.classList.toggle('bad', !good); ok &&= good;
  }
  if (!ok || f.elements.password.value !== f.elements.confirm.value) { e.preventDefault(); toast('Check the marked fields and matching passwords.'); }
});
// Search and category filter
const search = document.getElementById('search'), filter = document.getElementById('filter');
const apply = () => $$('article.card').forEach(c => c.hidden = !(c.textContent.toLowerCase().includes(search.value.toLowerCase()) && (!filter.value || c.dataset.cat === filter.value)));
if (search) search.oninput = filter.onchange = apply;
// Mobile menu
document.getElementById('menu').onclick = () => document.getElementById('links').classList.toggle('open');
// Password visibility and strength
$$('input[type=password]').forEach(el => {
  const b = document.createElement('button'); b.type = 'button'; b.textContent = 'Show password';
  b.onclick = () => { el.type = el.type === 'password' ? 'text' : 'password'; b.textContent = el.type === 'password' ? 'Show password' : 'Hide password'; };
  el.parentNode.after(b);
  if (el.name === 'password' && el.form.elements.confirm) {
    const m = document.createElement('meter'); m.max = 4; el.after(m);
    el.oninput = () => m.value = [/.{8,}/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter(r => r.test(el.value)).length;
  }
});
// Animated counters and countdowns
$$('[data-count]').forEach(el => { const end = +el.textContent; let i = 0; const step = () => { el.textContent = Math.round(end * ++i / 40); if (i < 40) requestAnimationFrame(step); }; step(); });
$$('[data-until]').forEach(el => { const tick = () => { const s = Math.max(0, (new Date(el.dataset.until) - Date.now()) / 1000); el.textContent = `${Math.floor(s / 86400)} days ${Math.floor(s / 3600 % 24)} hours ${Math.floor(s / 60 % 60)} minutes`; }; tick(); setInterval(tick, 60000); });
// Bar chart on Canvas
const cv = document.getElementById('chart');
if (cv) { const g = cv.getContext('2d'), data = Object.entries(JSON.parse(cv.dataset.values)), max = Math.max(1, ...data.map(d => +d[1])), w = cv.width / data.length;
  g.font = '15px sans-serif'; g.textAlign = 'center';
  data.forEach(([name, n], i) => { const h = n / max * 190; g.fillStyle = '#d4af37'; g.fillRect(i * w + 30, 225 - h, w - 60, h); g.fillStyle = '#fff'; g.fillText(n, i * w + w / 2, 218 - h); g.fillText(name, i * w + w / 2, 248); });
}
$$('[data-filter]').forEach(i => i.oninput = () => i.nextElementSibling.querySelectorAll('tr:has(td)').forEach(r => r.hidden = !r.textContent.toLowerCase().includes(i.value.toLowerCase())));
const fs = [...$$('[data-f]')];
fs.forEach(f => f.oninput = () => $$('[data-row]').forEach(r => { const [q, c, s] = fs.map(x => x.value);
  r.hidden = !(r.textContent.toLowerCase().includes(q.toLowerCase()) && (!c || r.dataset.c === c) && (!s || r.dataset.s === s)); }));
// Homepage slideshow
const slides = $$('.slides figure'); let shown = 0;
if (slides.length) setInterval(() => { slides[shown].classList.remove('on'); shown = (shown + 1) % slides.length; slides[shown].classList.add('on'); }, 3500);
// Sections fade in when scrolled into view
const watcher = new IntersectionObserver(list => list.forEach(x => { if (x.isIntersecting) { x.target.classList.add('seen'); watcher.unobserve(x.target); } }));
$$('main > h2, main > video, main > ol').forEach(el => { el.classList.add('reveal'); watcher.observe(el); });
// Back to top button
const up = document.body.appendChild(Object.assign(document.createElement('button'), {id: 'top', type: 'button', textContent: '↑ Top', hidden: true}));
up.onclick = () => scrollTo({top: 0, behavior: 'smooth'});
addEventListener('scroll', () => up.hidden = scrollY < 500, {passive: true});
// Gallery images open large in a dialog
$$('figure.card > a').forEach(a => a.onclick = e => {
  e.preventDefault();
  const box = document.body.appendChild(document.createElement('dialog'));
  box.appendChild(Object.assign(document.createElement('img'), {src: a.href, alt: a.firstElementChild.alt}));
  box.onclick = () => box.close(); box.onclose = () => box.remove(); box.showModal();
});
