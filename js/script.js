// ── CAROUSEL ──
const slides = document.querySelectorAll('.slide');
const dots = document.querySelectorAll('.dot');
let current = 0, autoInterval;

function goTo(i) {
  slides[current].classList.remove('active');
  dots[current].classList.remove('active');
  current = (i + slides.length) % slides.length;
  slides[current].classList.add('active');
  dots[current].classList.add('active');
}

function startAuto() {
  autoInterval = setInterval(() => goTo(current + 1), 5000);
}

document.getElementById('prevBtn').addEventListener('click', () => { clearInterval(autoInterval); goTo(current - 1); startAuto(); });
document.getElementById('nextBtn').addEventListener('click', () => { clearInterval(autoInterval); goTo(current + 1); startAuto(); });
dots.forEach(d => d.addEventListener('click', () => { clearInterval(autoInterval); goTo(+d.dataset.i); startAuto(); }));
startAuto();

// ── MOBILE NAV ──
const hamburger = document.getElementById('hamburger');
const mobileNav = document.getElementById('mobileNav');
hamburger.addEventListener('click', () => mobileNav.classList.add('active'));
document.getElementById('closeMobile').addEventListener('click', () => mobileNav.classList.remove('active'));
mobileNav.addEventListener('click', e => { if (e.target === mobileNav) mobileNav.classList.remove('active'); });
mobileNav.querySelectorAll('a').forEach(a => a.addEventListener('click', () => mobileNav.classList.remove('active')));

// ── TABS ──
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
  });
});

// ── POPUP ──
const popup = document.getElementById('popupOverlay');
const closePopup = () => { popup.classList.remove('show'); localStorage.setItem('bralico_popup_closed', '1'); };
if (!sessionStorage.getItem('bralico_popup_done')) {
  setTimeout(() => { popup.classList.add('show'); }, 4000);
}
document.getElementById('popupClose').addEventListener('click', closePopup);
document.getElementById('popupSkip').addEventListener('click', closePopup);
popup.addEventListener('click', e => { if (e.target === popup) closePopup(); });
popup.querySelector('.popup-btn').addEventListener('click', () => {
  const email = popup.querySelector('.popup-input').value;
  if (email) { alert('Merci ! Votre code a été envoyé à ' + email); sessionStorage.setItem('bralico_popup_done', '1'); closePopup(); }
  else { popup.querySelector('.popup-input').focus(); }
});

// ── CHATBOT ──
const chatResponses = {
  'marques': 'Nous distribuons plusieurs marques iconiques : <strong>Bière Nationale, DOPPEL, STARK, Chill, WOCO, Racines, ISO</strong> et bien d\'autres. Visitez notre section "Nos marques" pour en savoir plus !',
  'commander': 'Pour passer une commande, contactez-nous par téléphone au <strong>+242 06 000 00 00</strong> ou via le formulaire de contact. Nous livrons à Brazzaville et Pointe-Noire.',
  'localisation': 'Nous sommes situés <strong>Avenue de la Brasserie, Brazzaville, Congo</strong>. Nous avons également une unité de production à Pointe-Noire.',
  'partenariat': 'Nous serions ravis de discuter d\'un partenariat avec vous ! Envoyez-nous vos coordonnées via le <strong>formulaire de contact</strong> et notre équipe commerciale vous répondra sous 24h.',
  'default': 'Merci pour votre message ! Notre équipe vous répondra rapidement. Vous pouvez aussi nous joindre directement au <strong>+242 06 000 00 00</strong>.'
};

function addMsg(text, from='bot') {
  const msgs = document.getElementById('chatMessages');
  const div = document.createElement('div');
  div.className = 'msg ' + from;
  div.innerHTML = `<div class="msg-bubble">${text}</div><div class="msg-time">Maintenant</div>`;
  msgs.appendChild(div);
  msgs.scrollTop = msgs.scrollHeight;
}

function botReply(userMsg) {
  const lower = userMsg.toLowerCase();
  let reply = chatResponses.default;
  if (lower.includes('marque') || lower.includes('bière') || lower.includes('produit')) reply = chatResponses.marques;
  else if (lower.includes('command') || lower.includes('achat') || lower.includes('livr')) reply = chatResponses.commander;
  else if (lower.includes('local') || lower.includes('adress') || lower.includes('situé') || lower.includes('où')) reply = chatResponses.localisation;
  else if (lower.includes('partenariat') || lower.includes('partner') || lower.includes('distribut')) reply = chatResponses.partenariat;
  setTimeout(() => addMsg(reply, 'bot'), 800);
}

document.getElementById('chatToggle').addEventListener('click', () => {
  const win = document.getElementById('chatWindow');
  const btn = document.getElementById('chatToggle');
  win.classList.toggle('open');
  btn.classList.toggle('open');
  document.getElementById('chatBadge').style.display = 'none';
});

document.getElementById('chatSend').addEventListener('click', () => {
  const input = document.getElementById('chatInput');
  const val = input.value.trim();
  if (!val) return;
  addMsg(val, 'user');
  input.value = '';
  botReply(val);
});

document.getElementById('chatInput').addEventListener('keypress', e => {
  if (e.key === 'Enter') document.getElementById('chatSend').click();
});

document.querySelectorAll('.quick-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const msg = btn.dataset.msg;
    addMsg(msg, 'user');
    botReply(msg);
    document.getElementById('quickReplies').style.display = 'none';
  });
});