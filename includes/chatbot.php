<!-- ══════════════ CHATBOT BRALICO ══════════════ -->

<style>
/* ── Bubble flottante ── */
.chatbot-bubble {
  position: fixed;
  bottom: 24px;
  right: 24px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 12px;
  font-family: 'Inter', sans-serif;
}

/* ── Bouton toggle ── */
.chat-toggle {
  width: 58px;
  height: 58px;
  border-radius: 50%;
  background: #cc0000;
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 6px 24px rgba(204,0,0,0.40);
  transition: transform .2s, box-shadow .2s;
  flex-shrink: 0;
  position: relative;
}
.chat-toggle:hover {
  transform: scale(1.08);
  box-shadow: 0 10px 32px rgba(204,0,0,0.50);
}
.chat-toggle i {
  font-size: 22px;
  color: #fff;
  transition: opacity .15s;
  position: absolute;
}
.chat-toggle .icon-open  { opacity: 1; }
.chat-toggle .icon-close { opacity: 0; }
.chat-toggle.open .icon-open  { opacity: 0; }
.chat-toggle.open .icon-close { opacity: 1; }

/* ── Badge ── */
.chat-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: #f5c518;
  color: #111;
  font-size: 11px;
  font-weight: 700;
  min-width: 20px;
  height: 20px;
  border-radius: 10px;
  padding: 0 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
  transition: opacity .2s;
  z-index: 1;
}
.chat-badge.hidden { opacity: 0; pointer-events: none; }

/* ── Fenêtre chat ── */
.chat-window {
  width: 360px;
  max-width: calc(100vw - 32px);
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 16px 60px rgba(0,0,0,0.18);
  border: 1px solid #f0f0f0;
  overflow: hidden;
  display: none;
  flex-direction: column;
  max-height: 520px;
}
.chat-window.open {
  display: flex;
  animation: chatIn .25s ease;
}
@keyframes chatIn {
  from { opacity:0; transform: translateY(16px) scale(.97); }
  to   { opacity:1; transform: translateY(0)   scale(1);    }
}

/* ── Header ── */
.chat-header {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #cc0000;
  padding: 14px 18px;
  flex-shrink: 0;
}
.chat-avatar {
  width: 38px;
  height: 38px;
  background: rgba(255,255,255,.2);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  flex-shrink: 0;
}
.chat-header-info strong {
  display: block;
  color: #fff;
  font-size: 14px;
  font-weight: 700;
  line-height: 1.2;
}
.chat-header-info span {
  font-size: 11px;
  color: rgba(255,255,255,.75);
}
.chat-header-info span::before {
  content: '';
  display: inline-block;
  width: 7px;
  height: 7px;
  background: #4ade80;
  border-radius: 50%;
  margin-right: 5px;
  vertical-align: middle;
}

/* ── Zone messages ── */
.chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  scroll-behavior: smooth;
}
.chat-messages::-webkit-scrollbar { width: 4px; }
.chat-messages::-webkit-scrollbar-track { background: transparent; }
.chat-messages::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 4px; }

/* ── Messages ── */
.msg { display: flex; flex-direction: column; }
.msg.bot  { align-items: flex-start; }
.msg.user { align-items: flex-end; }
.msg-bubble {
  max-width: 82%;
  padding: 10px 14px;
  border-radius: 16px;
  font-size: 13.5px;
  line-height: 1.5;
}
.msg.bot  .msg-bubble { background: #f3f4f6; color: #111; border-bottom-left-radius: 4px; }
.msg.user .msg-bubble { background: #cc0000; color: #fff; border-bottom-right-radius: 4px; }
.msg-time { font-size: 10px; color: #9ca3af; margin-top: 3px; padding: 0 4px; }

/* ── Typing indicator ── */
.typing-dots span {
  display: inline-block;
  width: 7px; height: 7px;
  background: #9ca3af;
  border-radius: 50%;
  margin: 0 2px;
  animation: dot-bounce .9s infinite ease-in-out;
}
.typing-dots span:nth-child(2) { animation-delay: .15s; }
.typing-dots span:nth-child(3) { animation-delay: .30s; }
@keyframes dot-bounce {
  0%,80%,100% { transform: translateY(0); }
  40%         { transform: translateY(-7px); }
}

/* ── Quick replies ── */
.chat-quick-replies {
  padding: 8px 14px 10px;
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  border-top: 1px solid #f0f0f0;
  background: #fafafa;
}
.quick-btn {
  padding: 6px 12px;
  border-radius: 20px;
  border: 1.5px solid #e5e7eb;
  background: #fff;
  color: #374151;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: background .15s, border-color .15s, color .15s;
  font-family: inherit;
  display: flex;
  align-items: center;
  gap: 5px;
}
.quick-btn i { font-size: 11px; }
.quick-btn:hover {
  background: #cc0000;
  border-color: #cc0000;
  color: #fff;
}

/* ── Input row ── */
.chat-input-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px 14px;
  border-top: 1px solid #f0f0f0;
  background: #fff;
  flex-shrink: 0;
}
.chat-input {
  flex: 1;
  padding: 9px 14px;
  border: 1.5px solid #e5e7eb;
  border-radius: 24px;
  font-size: 13px;
  outline: none;
  transition: border-color .2s;
  font-family: inherit;
  background: #f9fafb;
}
.chat-input:focus { border-color: #cc0000; background: #fff; }
.chat-send {
  width: 38px; height: 38px;
  border-radius: 50%;
  background: #cc0000;
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: background .15s;
}
.chat-send:hover { background: #990000; }
.chat-send i { color: #fff; font-size: 15px; }

/* ── Mobile ── */
@media (max-width: 480px) {
  .chatbot-bubble { bottom: 16px; right: 16px; }
  .chat-window { width: calc(100vw - 32px); max-height: 460px; }
}
</style>

<!-- ── Markup ── -->
<div class="chatbot-bubble">
  
  <div class="chat-window" id="chatWindow">
    <div class="chat-header">
      <div class="chat-avatar"><i class="fa-solid fa-message" style="color:#fff;font-size:18px" style="background-image: url('/assets/33.png');"></i></div>
      <div class="chat-header-info">
        <strong>Assistant BRALICO</strong>
        <span>En ligne</span>
      </div>
    </div>
    <div class="chat-messages" id="chatMessages">
      <div class="msg bot">
        <div class="msg-bubble">Bonjour&nbsp;!  Bienvenue chez BRALICO. Comment puis-je vous aider aujourd'hui&nbsp;?</div>
        <div class="msg-time">Maintenant</div>
      </div>
    </div>
    <div class="chat-quick-replies" id="quickReplies">
      <button class="quick-btn" data-msg="Quelles sont vos marques ?"><i class="fa-solid fa-star"></i> Nos marques</button>
      <button class="quick-btn" data-msg="Comment passer une commande ?"><i class="fa-solid fa-basket-shopping"></i> Commander</button>
      <button class="quick-btn" data-msg="Où êtes-vous situés ?"><i class="fa-solid fa-location-dot"></i> Localisation</button>
      <button class="quick-btn" data-msg="Je voudrais un partenariat"><i class="fa-solid fa-handshake"></i> Partenariat</button>
    </div>
    <div class="chat-input-row">
      <input class="chat-input" id="chatInput" type="text" placeholder="Écrivez un message...">
      <button class="chat-send" id="chatSend">
        <i class="fa-solid fa-paper-plane"></i>
      </button>
    </div>
  </div>

  <div style="position:relative;display:inline-block;">
    <div class="chat-badge" id="chatBadge">1</div>
    <button class="chat-toggle" id="chatToggle" aria-label="Ouvrir le chat">
      <i class="fa-solid fa-comment-dots icon-open"></i>
      <i class="fa-solid fa-xmark icon-close"></i>
    </button>
  </div>
</div>

<!-- ── Script autonome — init directe, zéro dépendance externe ── -->
<script>
(function () {
  'use strict';

  /* ─── Sécurité : si les éléments ne sont pas encore dans le DOM
         (cas très rare), on réessaie après 50ms ─── */
  function init() {
    var toggle  = document.getElementById('chatToggle');
    var win     = document.getElementById('chatWindow');
    var badge   = document.getElementById('chatBadge');
    var input   = document.getElementById('chatInput');
    var send    = document.getElementById('chatSend');
    var qr      = document.getElementById('quickReplies');
    var msgs    = document.getElementById('chatMessages');

    /* Si les éléments ne sont pas encore présents, réessayer */
    if (!toggle || !win || !input) {
      setTimeout(init, 50);
      return;
    }

    /* ─── Base de réponses ─── */
    var faq = [
      { keys: ['marque','biere','bière','produit','gamme','boisson','stark','woco','castel','chill','doppel','racines','gin','beaufort','export','black','nzoko'],
        rep: '<i class="fa-solid fa-beer-mug-empty" style="color:#cc0000"></i> <strong>Nos marques :</strong><br>🍺 Bières : BEAUFORT LAGER, CASTEL BEER, STÄRK, 33 EXPORT, DOPPEL MUNICH, BLACK NZOKO<br>🍋 Panaché : CHILL CITRON<br>🍸 Alcool Mix : GIN & TONIC, RACINES<br><a href="marque.php" style="color:#cc0000;font-weight:700">→ Voir toutes nos marques</a>' },
      { keys: ['commander','commande','acheter','livraison','livrer','prix','tarif','livrer'],
        rep: '<i class="fa-solid fa-basket-shopping" style="color:#cc0000"></i> Pour commander, rendez-vous sur <a href="marque.php" style="color:#cc0000;font-weight:700">notre page marques</a>, choisissez un produit et cliquez sur <strong>"Commander"</strong>.<br>📍 Livraison à Brazzaville & Pointe-Noire.<br>💳 Paiement avant ou après livraison.' },
      { keys: ['partenariat','distributeur','distribuer','revendeur','revendre','grossiste'],
        rep: '<i class="fa-solid fa-handshake" style="color:#cc0000"></i> Vous souhaitez distribuer nos produits ? Remplissez le <a href="contact.php" style="color:#cc0000;font-weight:700">formulaire de contact</a> en choisissant <em>"Partenariat commercial"</em>. Notre équipe vous recontacte sous 24h.' },
      { keys: ['situe','situé','adresse','localisation','trouver','brazzaville','pointe-noire','pn','brazza','ou','où'],
        rep: '<i class="fa-solid fa-location-dot" style="color:#cc0000"></i> <strong>Siège social :</strong> Avenue de la Brasserie, Brazzaville.<br><strong>Production :</strong> Base industrielle, Pointe-Noire.<br><a href="contact.php" style="color:#cc0000;font-weight:700">→ Voir la carte interactive</a>' },
      { keys: ['horaire','heure','ouverture','ouvert','ferme','fermé','disponible'],
        rep: '<i class="fa-solid fa-clock" style="color:#cc0000"></i> <strong>Horaires :</strong><br>• Lun–Ven : 08h00–17h00<br>• Samedi : 08h00–12h00<br>• Dimanche & fériés : Fermé' },
      { keys: ['telephone','téléphone','appeler','numero','numéro','tel','contact','email','mail','ecrire','écrire'],
        rep: '<i class="fa-solid fa-phone" style="color:#cc0000"></i> <strong>+242 06 000 00 00</strong><br><i class="fa-solid fa-envelope" style="color:#cc0000"></i> <a href="mailto:contact@bralico-congo.com" style="color:#cc0000;font-weight:700">contact@bralico-congo.com</a><br><a href="contact.php" style="color:#cc0000;font-weight:700">→ Formulaire de contact</a>' },
      { keys: ['emploi','recrutement','recrute','travail','poste','candidature','cv','job'],
        rep: '<i class="fa-solid fa-briefcase" style="color:#cc0000"></i> BRALICO recrute ! Consultez nos <a href="news.php" style="color:#cc0000;font-weight:700">offres d\'emploi</a> ou envoyez votre CV à <a href="mailto:recrutement@bralico-congo.com" style="color:#cc0000;font-weight:700">recrutement@bralico-congo.com</a>.' },
      { keys: ['engagement','qualite','qualité','rse','environnement','durabilite','durabilité','valeur','ethique','éthique'],
        rep: '<i class="fa-solid fa-leaf" style="color:#cc0000"></i> BRALICO s\'engage pour la qualité (QHSE depuis 2017) et le développement durable. Objectif : <strong>−30% de consommation d\'eau d\'ici 2030</strong>.<br><a href="engage.php" style="color:#cc0000;font-weight:700">→ Nos engagements</a>' },
      { keys: ['actualite','actualité','news','nouveaute','nouveauté','lancement','evenement','événement'],
        rep: '<i class="fa-solid fa-newspaper" style="color:#cc0000"></i> Retrouvez toutes nos <a href="news.php" style="color:#cc0000;font-weight:700">actualités</a> : nouveaux produits, événements, offres d\'emploi et engagements RSE.' },
      { keys: ['bonjour','salut','bonsoir','hello','allo','allô','bjr','coucou','hi'],
        rep: 'Bonjour ! 😊 Je suis l\'assistant BRALICO. Posez-moi une question sur nos <strong>marques</strong>, <strong>commandes</strong>, <strong>partenariats</strong> ou nos <strong>coordonnées</strong>.' },
      { keys: ['merci','super','parfait','cool','ok','bravo','bien','nickel'],
        rep: 'Avec plaisir ! 😊 N\'hésitez pas si vous avez d\'autres questions. À bientôt !' },
    ];

    function getResponse(msg) {
      var lower = msg.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      for (var i = 0; i < faq.length; i++) {
        for (var j = 0; j < faq[i].keys.length; j++) {
          if (lower.indexOf(faq[i].keys[j]) !== -1) return faq[i].rep;
        }
      }
      return '<i class="fa-solid fa-circle-question" style="color:#cc0000"></i> Je n\'ai pas bien compris 🤔. Essayez de me demander nos <strong>marques</strong>, une <strong>commande</strong>, un <strong>partenariat</strong> ou nos <strong>horaires</strong>.<br><a href="contact.php" style="color:#cc0000;font-weight:700">→ Contacter l\'équipe</a>';
    }

    /* ─── Helpers DOM ─── */
    function nowTime() {
      var d = new Date();
      return d.getHours() + ':' + ('0' + d.getMinutes()).slice(-2);
    }

    function appendMsg(text, role) {
      var div = document.createElement('div');
      div.className = 'msg ' + role;
      var bubble = document.createElement('div');
      bubble.className = 'msg-bubble';
      bubble.innerHTML = text;
      var time = document.createElement('div');
      time.className = 'msg-time';
      time.textContent = nowTime();
      div.appendChild(bubble);
      div.appendChild(time);
      msgs.appendChild(div);
      msgs.scrollTop = msgs.scrollHeight;
    }

    function showTyping() {
      var div = document.createElement('div');
      div.className = 'msg bot';
      div.id = 'chatTyping';
      var bubble = document.createElement('div');
      bubble.className = 'msg-bubble typing-dots';
      bubble.innerHTML = '<span></span><span></span><span></span>';
      div.appendChild(bubble);
      msgs.appendChild(div);
      msgs.scrollTop = msgs.scrollHeight;
    }

    function removeTyping() {
      var el = document.getElementById('chatTyping');
      if (el) el.parentNode.removeChild(el);
    }

    function sendMessage(text) {
      if (!text || !text.trim()) return;
      text = text.trim();
      if (qr) qr.style.display = 'none';
      appendMsg(text, 'user');
      input.value = '';
      showTyping();
      setTimeout(function () {
        removeTyping();
        appendMsg(getResponse(text), 'bot');
      }, 800 + Math.random() * 500);
    }

    /* ─── Événements ─── */
    toggle.addEventListener('click', function () {
      var isOpen = win.classList.toggle('open');
      toggle.classList.toggle('open', isOpen);
      if (badge) badge.classList.add('hidden');
      if (isOpen) {
        msgs.scrollTop = msgs.scrollHeight;
        setTimeout(function () { input.focus(); }, 200);
      }
    });

    send.addEventListener('click', function () { sendMessage(input.value); });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage(input.value);
      }
    });

    if (qr) {
      qr.querySelectorAll('.quick-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          sendMessage(btn.getAttribute('data-msg'));
        });
      });
    }
  }

  /* ─── Lancement : immédiat si le DOM est prêt, sinon attendre ─── */
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init(); /* DOM déjà prêt (script en bas de page) */
  }

})();
</script>
