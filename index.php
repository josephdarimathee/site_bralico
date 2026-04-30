<!DOCTYPE html>
<html lang="fr">
<head>
<?php include "includes/header.php" ?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        fontFamily: { syne: ['Syne','sans-serif'], inter: ['Inter','sans-serif'] },
        colors: { primary: '#cc0000', 'primary-dark': '#990000', accent: '#f5c518' }
      }
    }
  }
</script>
<style>
  /* Carousel transitions */
  .slide { position:absolute; inset:0; opacity:0; transition:opacity .8s ease; }
  .slide.active { opacity:1; }
  /* Ticker */
  .ticker-track { display:flex; white-space:nowrap; animation:ticker 28s linear infinite; }
  @keyframes ticker { 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }
  /* Dot pill */
  .dot.active { width:24px; border-radius:4px; }
  /* Inspiration overlay */
  .inspi-overlay { position:absolute; inset:0; background:linear-gradient(to top,rgba(0,0,0,.7) 0%,transparent 60%); display:flex; flex-direction:column; justify-content:flex-end; padding:20px; opacity:0; transition:opacity .3s; }
  .inspi-card:hover .inspi-overlay { opacity:1; }
</style>
</head>
<body class="font-inter text-gray-900 bg-white overflow-x-hidden">

<?php include "includes/nav.php" ?>

<!-- ══════ HERO CAROUSEL ══════ -->
<section class="relative overflow-hidden" style="height:calc(100vh - 104px); min-height:480px;">
  <?php
  $slides = [
    ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-GIN-TONIC-1-1024x576.jpg','Nouveau','L\'excellence brassicole du Congo','Découvrir nos boissons','#products'],
    ['https://bralico-congo.com/wp-content/uploads/2021/06/Chill-1024x576.jpg','Nos marques','Chill — La fraîcheur qui vous ressemble','Voir la gamme','#brands'],
    ['assets/SITE-COVER-1536x857 (1).jpg','Nos marques','WOCO — Brassé avec passion depuis des décennies','Voir la gamme','#brands'],
    ['assets/SITE-COVER-BG-1536x857.jpg','Nos marques','WOCO — Brassé avec passion depuis des décennies','Voir la gamme','#brands'],
    ['assets/SITE-COVER-CASTEL-1536x857.jpg','Nos marques','Castel — La qualité qui fait la différence','Voir la gamme','#brands'],
    ['assets/SITE-COVER-STARK-1536x857 (1).jpg','Nos marques','STARK — Le goût audacieux pour les esprits libres','Voir la gamme','#brands'],
    ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-WOCO-1024x576.jpg','Tradition','WOCO — Brassé avec passion depuis des décennies','En savoir plus','#brands'],
    ['https://bralico-congo.com/wp-content/uploads/2022/07/STARK-1-1024x576.jpg','Premium','STARK — Le goût audacieux pour les esprits libres','Découvrir','#products'],
  ];
  foreach($slides as $i => $s): ?>
  <div class="slide <?= $i===0?'active':'' ?>" id="slide<?= $i ?>">
    <img src="<?= $s[0] ?>" alt="<?= $s[2] ?>" class="absolute inset-0 w-full h-full object-cover">
    <div class="absolute inset-0 bg-gradient-to-r from-black/65 via-black/30 to-transparent"></div>
    <div class="absolute bottom-16 sm:bottom-20 left-6 sm:left-16 text-white max-w-[520px]">
      <span class="inline-block bg-red-700 text-white text-[11px] font-medium tracking-[.1em] uppercase px-3 py-[3px] rounded mb-4"><?= $s[1] ?></span>
      <h1 class="font-syne font-bold text-[clamp(2rem,5vw,3.75rem)] leading-[1.1] mb-5"><?= $s[2] ?></h1>
      <a href="<?= $s[4] ?>" class="inline-block bg-red-700 hover:bg-red-800 text-white font-semibold text-[15px] px-8 py-3.5 rounded-full transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_8px_24px_rgba(204,0,0,0.35)]"><?= $s[3] ?></a>
    </div>
  </div>
  <?php endforeach; ?>

  <button id="prevBtn" class="absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/15 border border-white/30 text-white text-xl flex items-center justify-center hover:bg-white/25 transition-colors backdrop-blur-sm">&#8592;</button>
  <button id="nextBtn" class="absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/15 border border-white/30 text-white text-xl flex items-center justify-center hover:bg-white/25 transition-colors backdrop-blur-sm">&#8594;</button>

  <div class="absolute bottom-8 left-6 sm:left-16 flex gap-2.5" id="dotsNav">
    <?php for($i=0;$i<8;$i++): ?>
    <div class="dot w-2 h-2 rounded-full bg-white/40 cursor-pointer transition-all duration-300 <?= $i===0?'active !bg-white':'' ?>" data-i="<?= $i ?>"></div>
    <?php endfor; ?>
  </div>
</section>

<!-- ══════ ABOUT ══════ -->
<section id="about" class="max-w-[1280px] mx-auto px-4 sm:px-6 py-16 md:py-20">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-10 md:gap-16 items-center">
    <div>
      <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">À propos</span>
      <h2 class="font-syne font-extrabold text-2xl md:text-[36px] leading-tight mb-4">La brasserie congolaise de référence</h2>
      <p class="text-gray-500 text-[15px] leading-relaxed mb-8">Depuis 1960, BRALICO assure la production, la distribution et la promotion d'un large portefeuille de boissons au Congo. Nous favorisons la qualité, l'innovation locale et la proximité avec nos consommateurs.</p>
      <div class="grid grid-cols-3 gap-4">
        <?php foreach([['60+','Années d\'expertise'],['10+','Marques distribuées'],['500+','Employés locaux']] as $st): ?>
        <div class="bg-gray-50 rounded-2xl p-4 text-center">
          <strong class="block font-syne font-extrabold text-2xl text-red-700"><?= $st[0] ?></strong>
          <span class="text-[12px] text-gray-500 mt-1 block leading-tight"><?= $st[1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="rounded-2xl overflow-hidden h-[280px] md:h-[380px]">
      <img src="https://bralico-congo.com/wp-content/uploads/2020/05/banniereBralicoCity-3.jpg" alt="Brasserie BRALICO" class="w-full h-full object-cover">
    </div>
  </div>
</section>

<!-- ══════ BRANDS ══════ -->
<div id="brands" class="bg-gray-50 py-14 md:py-16">
  <div class="max-w-[1280px] mx-auto px-4 sm:px-6">
    <span class="inline-block bg-white text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Nos marques</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[32px] mb-8">Un portefeuille de boissons iconiques</h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-5">
      <?php
      $brands = [
        ['https://bralico-congo.com/wp-content/uploads/2020/05/PictoBiere-1.png','Bière Nationale','La bière emblématique du Congo'],
        ['https://bralico-congo.com/wp-content/uploads/2021/06/DOPPEL-1024x576.jpg','DOPPEL','Bière double maltée premium'],
        ['https://bralico-congo.com/wp-content/uploads/2022/07/STARK-1-1024x576.jpg','STARK','La bière audacieuse et caractérielle'],
        ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-GIN-TONIC-1-1024x576.jpg','Gin & Tonic','Spiritueux premium rafraîchissant'],
      ];
      foreach($brands as $b): ?>
      <div class="bg-white rounded-2xl p-5 text-center shadow-[0_4px_16px_rgba(0,0,0,0.06)] border border-gray-100 hover:-translate-y-1 hover:shadow-[0_10px_32px_rgba(0,0,0,0.1)] transition-all duration-300">
        <div class="h-20 flex items-center justify-center mb-3 overflow-hidden rounded-xl">
          <img src="<?= $b[0] ?>" alt="<?= $b[1] ?>" class="w-full h-full object-cover">
        </div>
        <h4 class="font-syne font-bold text-[15px] mb-1 text-gray-900"><?= $b[1] ?></h4>
        <p class="text-[12px] text-gray-500"><?= $b[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ══════ PRODUITS ══════ -->
<section id="products" class="max-w-[1280px] mx-auto px-4 sm:px-6 py-16 md:py-20">
  <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Nos produits</span>
  <h2 class="font-syne font-extrabold text-2xl md:text-[32px] mb-2">Vous n'avez pas encore tout bu !</h2>
  <p class="text-gray-500 text-[15px] mb-8 max-w-xl">Bières artisanales, lagers classiques, boissons rafraîchissantes — découvrez toute notre gamme brassée avec passion.</p>
  <div class="flex gap-2 mb-8 flex-wrap">
    <?php foreach(['Bières','Softs','Spiritueux'] as $t): ?>
    <button class="tab-product px-5 py-2.5 rounded-full border-[1.5px] text-sm font-medium transition-all duration-200 cursor-pointer
      <?= $t==='Bières' ? 'bg-red-700 text-white border-red-700' : 'bg-white text-gray-600 border-gray-300 hover:bg-red-700 hover:text-white hover:border-red-700' ?>"><?= $t ?></button>
    <?php endforeach; ?>
  </div>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php
    $products = [
      ['https://bralico-congo.com/wp-content/uploads/2021/06/DOPPEL-1024x576.jpg',['Blonde','Premium'],'DOPPEL — Bière Double Malt','Richesse aromatique et amertume équilibrée pour les amateurs de bières premium.'],
      ['https://bralico-congo.com/wp-content/uploads/2022/07/STARK-1-1024x576.jpg',['Forte','Caractère'],'STARK — Bière Caractérielle','Pour les esprits audacieux — une bière forte avec du caractère et de la personnalité.'],
      ['https://bralico-congo.com/wp-content/uploads/2021/06/Chill-1024x576.jpg',['Légère','Fraîche'],'Chill — Bière Fraîcheur','Légère et désaltérante, idéale pour les moments de détente et de convivialité.'],
    ];
    foreach($products as $p): ?>
    <div class="bg-white rounded-2xl overflow-hidden shadow-[0_4px_24px_rgba(0,0,0,0.07)] border border-gray-100 hover:-translate-y-1 hover:shadow-[0_12px_40px_rgba(0,0,0,0.1)] transition-all duration-300 group">
      <div class="h-[180px] overflow-hidden">
        <img src="<?= $p[0] ?>" alt="<?= $p[2] ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-400">
      </div>
      <div class="p-5">
        <div class="flex gap-2 mb-2">
          <?php foreach($p[1] as $tag): ?>
          <span class="text-[11px] font-semibold uppercase tracking-[.06em] px-2.5 py-1 rounded bg-gray-100 text-red-700"><?= $tag ?></span>
          <?php endforeach; ?>
        </div>
        <h4 class="font-syne font-bold text-[17px] mb-1.5 text-gray-900"><?= $p[2] ?></h4>
        <p class="text-sm text-gray-500 leading-relaxed"><?= $p[3] ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ══════ INSPIRATIONS ══════ -->
<section id="engagements" class="max-w-[1280px] mx-auto px-4 sm:px-6 pb-16 md:pb-20">
  <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Nos inspirations</span>
  <h2 class="font-syne font-extrabold text-2xl md:text-[32px] mb-2">Vivez l'expérience BRALICO</h2>
  <p class="text-gray-500 text-[15px] mb-8 max-w-xl">Bien plus qu'une brasserie — un art de vivre congolais, des moments partagés et un engagement pour la qualité.</p>
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 h-auto sm:h-[340px]">
    <?php
    $inspirations = [
      ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-GIN-TONIC-1-1024x576.jpg','Inspirations','Apéro, fête, célébrations — toutes nos inspirations','sm:row-span-2 sm:h-full h-[220px]'],
      ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-RACINES-1024x576.jpg','Thèmes','Boissons congolaises, prestige, sélection exclusive','h-[160px] sm:h-full'],
      ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-33-1024x576.jpg','À table','Accords boissons et gastronomie locale','h-[160px] sm:h-full'],
    ];
    foreach($inspirations as $insp): ?>
    <div class="inspi-card relative rounded-2xl overflow-hidden cursor-pointer <?= $insp[3] ?>">
      <img src="<?= $insp[0] ?>" alt="<?= $insp[1] ?>" class="w-full h-full object-cover hover:scale-105 transition-transform duration-400">
      <div class="inspi-overlay rounded-2xl text-white">
        <h4 class="font-syne font-bold text-lg"><?= $insp[1] ?></h4>
        <p class="text-sm text-white/80"><?= $insp[2] ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ══════ TESTIMONIALS ══════ -->
<div class="bg-gray-900 py-16 md:py-20">
  <div class="max-w-[1280px] mx-auto px-4 sm:px-6">
    <span class="inline-block bg-gray-700 text-accent text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Avis clients</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[36px] text-white mb-2">Ils en parlent mieux que nous.</h2>
    <p class="text-gray-400 text-[15px] mb-10">4,7/5 sur +300 avis vérifiés</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php
      $testis = [
        ['J','Jean-Claude M.','Brazzaville','★★★★★','« Une qualité inégalée sur le marché congolais. Les bières BRALICO ont toujours une saveur authentique qui me rappelle nos traditions. »'],
        ['M','Marie-Louise N.','Pointe-Noire','★★★★★','« BRALICO c\'est la fierté du Congo. Des boissons de qualité, une distribution rapide et un service professionnel à chaque commande. »'],
        ['P','Patrick O.','Dolisie','★★★★☆','« La gamme STARK est juste exceptionnelle. Un vrai caractère congolais dans chaque gorgée. Je recommande vivement ! »'],
      ];
      foreach($testis as $t): ?>
      <div class="bg-white/5 border border-white/10 rounded-2xl p-7 hover:bg-white/8 transition-colors">
        <div class="text-accent text-xl mb-4"><?= $t[3] ?></div>
        <p class="text-gray-300 text-[15px] leading-relaxed mb-6"><?= $t[4] ?></p>
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-full bg-red-700 flex items-center justify-center font-syne font-bold text-white"><?= $t[0] ?></div>
          <div>
            <div class="text-white font-semibold text-sm"><?= $t[1] ?></div>
            <div class="text-gray-500 text-[12px]"><?= $t[2] ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ══════ CTA ══════ -->
<div class="bg-red-700 py-14 md:py-16 text-center text-white px-4">
  <h2 class="font-syne font-extrabold text-2xl md:text-[36px] mb-3">L'ivresse du goût, 100% Made in Congo</h2>
  <p class="text-white/75 text-base mb-7 max-w-lg mx-auto">Partenaire de restaurants, hôtels et événements à travers tout le Congo. Contactez-nous pour un devis personnalisé.</p>
  <a href="contact.php" class="inline-block bg-white text-red-700 font-syne font-bold px-8 py-3.5 rounded-full text-[15px] hover:bg-gray-100 transition-colors">Nous contacter</a>
</div>

<!-- ══════ ACTUALITÉS ══════ -->
<section id="news" class="max-w-[1280px] mx-auto px-4 sm:px-6 py-16 md:py-20">
  <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Actualités</span>
  <h2 class="font-syne font-extrabold text-2xl md:text-[32px] mb-8">Les dernières nouvelles de BRALICO</h2>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php
    $news = [
      ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-GIN-TONIC-1-1024x576.jpg','Mars 2026','Lancement de notre nouvelle gamme Gin & Tonic Premium','Découvrez notre nouvelle gamme de spiritueux raffinés, brassés avec des botaniques sélectionnées.'],
      ['https://bralico-congo.com/wp-content/uploads/2021/06/DOPPEL-1024x576.jpg','Février 2026','Ouverture d\'une nouvelle unité de production à Pointe-Noire','Un investissement majeur pour augmenter notre capacité de production et créer 200 emplois locaux.'],
      ['https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-WOCO-1024x576.jpg','Janvier 2026','BRALICO s\'engage pour la réduction de son empreinte carbone','Notre plan durabilité 2026–2030 : réduction de 30% de consommation d\'eau et énergie renouvelable.'],
    ];
    foreach($news as $n): ?>
    <article class="bg-white rounded-2xl overflow-hidden shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-gray-100 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.1)] transition-all duration-300 group">
      <div class="h-[180px] overflow-hidden">
        <img src="<?= $n[0] ?>" alt="<?= $n[2] ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-400">
      </div>
      <div class="p-5">
        <div class="text-[12px] text-gray-400 mb-2"><?= $n[1] ?></div>
        <h4 class="font-syne font-bold text-[16px] leading-snug mb-2 text-gray-900"><?= $n[2] ?></h4>
        <p class="text-sm text-gray-500 leading-relaxed mb-3"><?= $n[3] ?></p>
        <a href="news.php" class="text-[13px] font-semibold text-red-700 hover:gap-2 inline-flex items-center gap-1 transition-all">Lire la suite →</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<!-- ══════ CONTACT ══════ -->
<div class="bg-gray-900 py-16 md:py-20" id="contact">
  <div class="max-w-[1280px] mx-auto px-4 sm:px-6 grid grid-cols-1 md:grid-cols-2 gap-10 md:gap-16 items-start">
    <div>
      <span class="inline-block bg-gray-700 text-red-400 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Contactez-nous</span>
      <h3 class="font-syne font-extrabold text-2xl md:text-[28px] text-white mb-3">Parlons de votre projet</h3>
      <p class="text-gray-400 text-[15px] leading-relaxed mb-8">Que vous soyez restaurateur, hôtelier, organisateur d'événements ou distributeur, notre équipe est à votre écoute pour trouver la solution idéale.</p>
      <?php foreach([['M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z','Adresse','Avenue de la Brasserie, Brazzaville, Congo'],['M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z','Téléphone','+242 06 000 00 00'],['M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z','Email','contact@bralico-congo.com']] as $r): ?>
      <div class="flex items-start gap-4 mb-5">
        <div class="w-10 h-10 bg-red-700 rounded-xl flex items-center justify-center flex-shrink-0">
          <svg viewBox="0 0 24 24" class="w-5 h-5 fill-white"><path d="<?= $r[0] ?>"/></svg>
        </div>
        <div>
          <strong class="block text-white text-sm font-semibold mb-0.5"><?= $r[1] ?></strong>
          <span class="text-gray-400 text-sm"><?= $r[2] ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="bg-white rounded-2xl p-7 md:p-8 shadow-[0_8px_40px_rgba(0,0,0,0.3)]">
      <h3 class="font-syne font-bold text-xl mb-6">Envoyez-nous un message</h3>
      <?php $ci = "w-full px-4 py-3 border-[1.5px] border-gray-200 rounded-xl text-sm bg-white outline-none focus:border-red-600 focus:ring-2 focus:ring-red-600/10 transition-all font-inter mb-4 block"; ?>
      <div>
        <label class="block text-[13px] font-semibold text-gray-700 mb-2">Nom complet</label>
        <input type="text" placeholder="Votre nom" class="<?= $ci ?>">
      </div>
      <div>
        <label class="block text-[13px] font-semibold text-gray-700 mb-2">Email</label>
        <input type="email" placeholder="votre@email.com" class="<?= $ci ?>">
      </div>
      <div>
        <label class="block text-[13px] font-semibold text-gray-700 mb-2">Objet</label>
        <select class="<?= $ci ?> appearance-none cursor-pointer">
          <?php foreach(['Partenariat commercial','Distribution','Événements','Autre'] as $o): ?>
          <option><?= $o ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-[13px] font-semibold text-gray-700 mb-2">Message</label>
        <textarea placeholder="Votre message..." rows="4" class="<?= $ci ?> resize-y min-h-[100px]"></textarea>
      </div>
      <button type="button" class="w-full bg-red-700 hover:bg-red-800 text-white font-syne font-bold py-3.5 rounded-xl transition-colors mt-2">Envoyer le message</button>
    </div>
  </div>
</div>

<?php include "includes/footer.php" ?>
<?php include "includes/newslatter.php" ?>

<script src="js/js/script.js"></script>
<?php include "includes/chatbot.php" ?>
<script>
// Carousel
const slides = document.querySelectorAll('.slide');
const dots = document.querySelectorAll('.dot');
let cur = 0, timer;
function goTo(n) {
  slides[cur].classList.remove('active');
  dots[cur].classList.remove('active','!bg-white');
  dots[cur].style.width = '8px';
  cur = (n + slides.length) % slides.length;
  slides[cur].classList.add('active');
  dots[cur].classList.add('active','!bg-white');
  dots[cur].style.width = '24px';
}
function autoPlay() { timer = setInterval(() => goTo(cur+1), 5000); }
document.getElementById('prevBtn').onclick = () => { clearInterval(timer); goTo(cur-1); autoPlay(); };
document.getElementById('nextBtn').onclick = () => { clearInterval(timer); goTo(cur+1); autoPlay(); };
dots.forEach(d => d.addEventListener('click', () => { clearInterval(timer); goTo(+d.dataset.i); autoPlay(); }));
autoPlay();
// Tab products (visual only)
document.querySelectorAll('.tab-product').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.tab-product').forEach(b => {
      b.classList.remove('bg-red-700','text-white','border-red-700');
      b.classList.add('bg-white','text-gray-600','border-gray-300');
    });
    this.classList.add('bg-red-700','text-white','border-red-700');
    this.classList.remove('bg-white','text-gray-600','border-gray-300');
  });
});
</script>
</body>
</html>
