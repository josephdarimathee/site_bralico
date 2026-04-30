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
</head>
<body class="font-inter text-gray-900 bg-white overflow-x-hidden">

<?php include "includes/nav.php" ?>

<!-- PAGE HERO -->
<div class="relative h-[280px] md:h-[340px] overflow-hidden flex items-end">
  <img src="https://bralico-congo.com/wp-content/uploads/2020/05/banniereBralicoCity-3.jpg" alt="Engagements BRALICO" class="absolute inset-0 w-full h-full object-cover">
  <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/50 to-black/25"></div>
  <div class="relative z-10 w-full px-6 sm:px-10 md:px-16 pb-10 md:pb-12 text-white">
    <span class="inline-block bg-red-700 text-white text-[11px] font-medium tracking-[.1em] uppercase px-3 py-[3px] rounded mb-3">Engagements</span>
    <h1 class="font-syne font-extrabold text-3xl sm:text-4xl md:text-[56px] leading-[1.1] mb-2">Notre vision, nos valeurs</h1>
    <p class="text-white/75 text-sm sm:text-base max-w-lg">BRALICO, filiale du Groupe CASTEL, s'engage pour la qualité, la sécurité et le développement durable au Congo.</p>
  </div>
</div>

<!-- MAIN -->
<div class="max-w-[1280px] mx-auto px-4 sm:px-6 py-14 md:py-20">

  <!-- Politique Qualité -->
  <div class="bg-gray-50 rounded-2xl p-7 md:p-12 mb-14 md:mb-16 grid grid-cols-1 md:grid-cols-[1fr_2fr] gap-8 md:gap-12 items-center">
    <div>
      <span class="inline-block bg-gray-200 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Politique qualité</span>
      <div class="font-syne font-extrabold text-[28px] md:text-[36px] text-red-700 leading-tight">Notre engagement envers l'excellence</div>
    </div>
    <div class="space-y-4 text-[15px] text-gray-500 leading-relaxed">
      <p>Chers Collaborateurs et Partenaires, BRALICO, challenger sur ce marché, s'engage à satisfaire ses clients et ses parties intéressées pertinentes ainsi que leurs exigences respectives, dans le respect des aspects règlementaires applicables au secteur.</p>
      <p>La Vision de BRALICO est de devenir <strong class="text-gray-800">Leader dans l'industrie brassicole au Congo</strong>. Afin de structurer et d'améliorer la valeur ajoutée des prestations délivrées par notre entreprise, nous avons adopté une organisation clairement définie, réactive et souple, fondée sur une stratégie commerciale tournée vers nos clients et consommateurs.</p>
    </div>
  </div>

  <!-- Stats -->
  <div class="bg-red-700 rounded-2xl p-8 md:p-12 grid grid-cols-2 md:grid-cols-4 gap-6 text-center mb-14 md:mb-16">
    <?php foreach([['60+','Années d\'expertise brassicole'],['500+','Employés locaux congolais'],['22','Pays du Groupe CASTEL'],['-30%','Réduction eau (objectif 2030)']] as $s): ?>
    <div>
      <strong class="block font-syne font-extrabold text-4xl md:text-[44px] text-white leading-none mb-2"><?= $s[0] ?></strong>
      <span class="text-[13px] text-white/70"><?= $s[1] ?></span>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- 6 piliers -->
  <div class="mb-14 md:mb-16">
    <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Nos piliers</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[32px] mb-2">Six axes d'engagement</h2>
    <p class="text-gray-500 text-[15px] mb-8 max-w-xl">Notre stratégie repose sur six piliers fondamentaux qui guident chacune de nos décisions.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php
      $piliers = [
        ['M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z','Satisfaction Client','Poursuivre notre orientation client en intégrant ses exigences — besoins et attentes — et prendre les dispositions nécessaires pour les satisfaire au mieux.'],
        ['M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z','Disponibilité des Produits','Assurer la disponibilité de produits conformes aux exigences de nos clients et de la réglementation, tout en améliorant en continu les canaux de distribution.'],
        ['M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z','Capital Humain','Attirer et retenir des ressources compétentes, monter le personnel en compétence et renforcer son implication professionnelle dans un environnement sain et sécurisé.'],
        ['M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm4.24 16L12 15.45 7.77 18l1.12-4.81-3.73-3.23 4.92-.42L12 5l1.92 4.53 4.92.42-3.73 3.23L16.23 18z','Performance','Œuvrer en continu pour améliorer les performances de nos partenaires économiques ainsi que nos performances industrielles et financières.'],
        ['M12 3L2 12h3v8h14v-8h3L12 3zm0 12.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z','Infrastructure & Moyens','Assurer la disponibilité des infrastructures et des moyens adaptés et nécessaires pour soutenir la croissance de BRALICO sur l\'ensemble du territoire.'],
        ['M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z','Management de la Qualité','Piloter et animer le système de management de la qualité afin d\'améliorer en continu nos niveaux de performance à tous les échelons de l\'entreprise.'],
      ];
      foreach($piliers as $p): ?>
      <div class="bg-white rounded-2xl p-7 md:p-8 shadow-[0_4px_24px_rgba(0,0,0,0.06)] border border-gray-100 hover:-translate-y-1 hover:shadow-[0_12px_40px_rgba(0,0,0,0.1)] transition-all duration-300">
        <div class="w-[52px] h-[52px] bg-red-700 rounded-[14px] flex items-center justify-center mb-5">
          <svg viewBox="0 0 24 24" class="w-6 h-6 fill-white"><path d="<?= $p[0] ?>"/></svg>
        </div>
        <h3 class="font-syne font-extrabold text-[18px] mb-3 text-gray-900"><?= $p[1] ?></h3>
        <p class="text-sm text-gray-500 leading-relaxed"><?= $p[2] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Code de Conduite -->
  <div class="bg-gray-900 rounded-2xl p-8 md:p-16 mb-14 md:mb-16 text-white">
    <span class="inline-block bg-red-700 text-white text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Code de conduite</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[36px] mb-4">L'éthique au cœur du Groupe CASTEL</h2>
    <p class="text-white/60 text-[15px] max-w-xl leading-relaxed mb-10">Né de l'ambition d'un homme, depuis plus d'un demi-siècle, le Groupe Castel s'est construit grâce à la passion de son fondateur pour la qualité de ses produits et sa volonté de satisfaire les besoins des consommateurs.</p>
    <div class="border-l-4 border-red-700 pl-6 mb-8">
      <p class="text-white/75 text-[15px] leading-relaxed italic">Opérant dans plusieurs dizaines de pays, riches de leurs différences culturelles, il est apparu nécessaire d'adopter un code de conduite afin de rappeler les règles devant être respectées par tous les collaborateurs du Groupe Castel, quel que soit l'endroit où ils se trouvent.</p>
      <cite class="block mt-3 not-italic text-[13px] font-semibold text-accent">— Message du Président Directeur Général, Groupe CASTEL</cite>
    </div>
    <p class="text-white/45 text-sm leading-relaxed">D'abord dans le vin, puis dans la bière, les boissons gazeuses, l'eau, et plus récemment dans le sucre ou d'autres produits de l'agriculture, ces valeurs qui unissent tous les collaborateurs constituent la clé du succès et de la pérennité du Groupe.</p>
  </div>

  <!-- Sécurité -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center mb-14 md:mb-16">
    <div class="rounded-2xl overflow-hidden h-[280px] md:h-[360px]">
      <img src="https://bralico-congo.com/wp-content/uploads/2020/05/banniereBralicoCity-3.jpg" alt="Sécurité BRALICO" class="w-full h-full object-cover">
    </div>
    <div>
      <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Engagement sécurité</span>
      <h2 class="font-syne font-extrabold text-2xl md:text-[32px] leading-tight mb-4">La sécurité, une priorité absolue</h2>
      <p class="text-[15px] text-gray-500 leading-relaxed mb-4">Nos agents sont soumis à des règles strictes de sécurité et suivent des formations QHSE régulières. Un département QHSE a été mis en place dès 2017 pour structurer notre démarche.</p>
      <p class="text-[15px] text-gray-500 leading-relaxed mb-6">Nos collaborateurs sont tenus de travailler équipés lors d'opérations de manutention ou de production en usine. Nous imposons le port d'EPI et le respect des heures de travail conformes aux lois en vigueur.</p>
      <div class="flex flex-wrap gap-2.5">
        <?php foreach(['Formations QHSE','Port d\'EPI obligatoire','Département QHSE 2017','Normes réglementaires'] as $t): ?>
        <span class="bg-gray-100 rounded-full px-4 py-2 text-[13px] font-semibold text-gray-700"><?= $t ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Timeline -->
  <div class="mb-14 md:mb-16">
    <span class="block text-center mb-4">
      <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded">Dates clés</span>
    </span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[32px] text-center mb-12">Notre parcours</h2>

    <div class="relative max-w-[760px] mx-auto">
      <!-- Vertical line - desktop -->
      <div class="absolute left-1/2 -translate-x-1/2 w-[2px] top-0 bottom-0 bg-gray-200 hidden md:block"></div>
      <!-- Vertical line - mobile -->
      <div class="absolute left-6 w-[2px] top-0 bottom-0 bg-gray-200 md:hidden"></div>

      <?php
      $tl = [
        ['2013','Novembre 2013','Lancement de STÄRK, première bière 100% congolaise premium.'],
        ['2015','Décembre 2015','Extension et modernisation des lignes de production.'],
        ['2016','Juin 2016','STÄRK remporte sa première médaille d\'or au Monde Sélection.'],
        ['2017','Juin 2017','Création du Département QHSE — engagement sécurité et qualité structuré.'],
        ['2018','Juin 2018','Certification aux normes internationales de qualité ISO.'],
        ['2020','Février & Avril 2020','Lancement du plan de transformation digitale et expansion à Pointe-Noire.'],
      ];
      foreach($tl as $i => $t): $even = $i % 2 === 1; ?>
      <!-- Mobile layout -->
      <div class="flex gap-4 mb-8 md:hidden">
        <div class="w-12 h-12 bg-red-700 rounded-full flex items-center justify-center flex-shrink-0 font-syne font-extrabold text-[12px] text-white z-10"><?= $t[0] ?></div>
        <div class="bg-white rounded-xl p-4 shadow-[0_4px_16px_rgba(0,0,0,0.06)] border border-gray-100 flex-1">
          <h4 class="font-syne font-bold text-[15px] text-gray-900 mb-1"><?= $t[1] ?></h4>
          <p class="text-[13px] text-gray-500 leading-snug"><?= $t[2] ?></p>
        </div>
      </div>
      <!-- Desktop layout -->
      <div class="hidden md:grid grid-cols-[1fr_48px_1fr] gap-6 items-center mb-10">
        <div class="<?= $even ? 'order-3' : '' ?> bg-white rounded-xl p-4 shadow-[0_4px_16px_rgba(0,0,0,0.06)] border border-gray-100 <?= $even ? '' : 'text-right' ?>">
          <h4 class="font-syne font-bold text-[15px] text-gray-900 mb-1"><?= $t[1] ?></h4>
          <p class="text-[13px] text-gray-500 leading-snug"><?= $t[2] ?></p>
        </div>
        <div class="w-12 h-12 bg-red-700 rounded-full flex items-center justify-center font-syne font-extrabold text-[12px] text-white z-10 <?= $even ? 'order-2' : '' ?>"><?= $t[0] ?></div>
        <div class="<?= $even ? 'order-1' : 'order-3' ?>"></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<!-- CTA -->
<div class="bg-red-700 py-14 md:py-16 text-center text-white px-4">
  <h2 class="font-syne font-extrabold text-2xl md:text-4xl mb-3">Partagez nos valeurs ? Rejoignez-nous.</h2>
  <p class="text-white/75 text-base mb-7 max-w-lg mx-auto">BRALICO recrute des talents engagés pour construire le Congo de demain. Découvrez nos offres d'emploi.</p>
  <a href="news.php" class="inline-block bg-white text-red-700 font-syne font-bold px-8 py-3.5 rounded-full text-[15px] hover:bg-gray-100 transition-colors">Voir les offres</a>
</div>

<?php include "includes/footer.php" ?>
<?php include "includes/newslatter.php" ?>

<script src="js/js/script.js"></script>
<?php include "includes/chatbot.php" ?>
</body>
</html>
