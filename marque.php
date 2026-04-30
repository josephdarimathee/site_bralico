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

<?php
$order_success = false; $order_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_commande'])) {
    include_once './config/config.php';
    $client_nom = trim($_POST['client_nom'] ?? ''); $client_telephone = trim($_POST['client_telephone'] ?? '');
    $client_email = trim($_POST['client_email'] ?? ''); $marque = trim($_POST['marque'] ?? '');
    $categorie = trim($_POST['categorie'] ?? ''); $quantite = intval($_POST['quantite'] ?? 1);
    $nb_casiers = intval($_POST['nb_casiers'] ?? 0); $adresse = trim($_POST['adresse_livraison'] ?? '');
    $ville = trim($_POST['ville_livraison'] ?? '');
    $paiement = in_array($_POST['mode_paiement'] ?? '', ['avant_livraison','apres_livraison']) ? $_POST['mode_paiement'] : 'apres_livraison';
    $notes = trim($_POST['notes'] ?? '');
    if ($client_nom && $client_telephone && $marque && $adresse && $ville) {
        $stmt = $conn->prepare("INSERT INTO commandes (client_nom,client_telephone,client_email,marque,categorie,quantite,nb_casiers,adresse_livraison,ville_livraison,mode_paiement,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssiissss",$client_nom,$client_telephone,$client_email,$marque,$categorie,$quantite,$nb_casiers,$adresse,$ville,$paiement,$notes);
        if ($stmt->execute()) { $order_success = true; } else { $order_error = "Erreur. Veuillez réessayer."; }
        $stmt->close();
    } else { $order_error = "Veuillez remplir tous les champs obligatoires."; }
}
?>

<!-- PAGE HERO -->
<div class="relative h-[280px] md:h-[340px] overflow-hidden flex items-end">
  <img src="https://bralico-congo.com/wp-content/uploads/2021/06/DOPPEL-1024x576.jpg" alt="Nos marques BRALICO" class="absolute inset-0 w-full h-full object-cover">
  <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/50 to-black/25"></div>
  <div class="relative z-10 w-full px-6 sm:px-10 md:px-16 pb-10 md:pb-12 text-white">
    <span class="inline-block bg-red-700 text-white text-[11px] font-medium tracking-[.1em] uppercase px-3 py-[3px] rounded mb-3">Nos marques</span>
    <h1 class="font-syne font-extrabold text-3xl sm:text-4xl md:text-[56px] leading-[1.1] mb-2">Un portefeuille de boissons iconiques</h1>
    <p class="text-white/75 text-sm sm:text-base max-w-lg">Une gamme variée de produits locaux et internationaux, produite au Congo par des Congolais et pour des Congolais.</p>
  </div>
</div>

<!-- MAIN -->
<div class="max-w-[1280px] mx-auto px-4 sm:px-6 py-14 md:py-16">

  <?php if ($order_success): ?>
  <div class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 px-6 py-4 rounded-xl mb-8 max-w-2xl mx-auto text-sm">
    <svg viewBox="0 0 24 24" class="w-6 h-6 fill-green-600 flex-shrink-0"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
    <div><strong>Commande envoyée !</strong> Notre équipe vous contactera très prochainement pour confirmer votre commande.</div>
  </div>
  <?php elseif ($order_error): ?>
  <div class="bg-red-50 border border-red-200 text-red-800 px-6 py-4 rounded-xl mb-8 max-w-2xl mx-auto text-sm"><?= htmlspecialchars($order_error) ?></div>
  <?php endif; ?>

  <!-- Filter -->
  <div class="flex gap-2 flex-wrap mb-12" id="filters">
    <?php foreach(['all'=>'Tout voir','biere'=>'Bières','panache'=>'Panachés','alcool-mix'=>'Alcool Mix','gazeuse'=>'Boissons gazeuses'] as $k=>$v): ?>
    <button onclick="filterCat('<?= $k ?>')" data-filter="<?= $k ?>"
      class="filter-pill px-5 py-2.5 rounded-full border-[1.5px] text-sm font-medium transition-all duration-200 cursor-pointer
             <?= $k==='all' ? 'bg-red-700 text-white border-red-700' : 'bg-white text-gray-700 border-gray-300 hover:bg-red-700 hover:text-white hover:border-red-700' ?>">
      <?= $v ?>
    </button>
    <?php endforeach; ?>
  </div>

  <?php
  $categories = [
    'biere' => [
      'label'=>'Bières', 'title'=>'Nos bières', 'sub'=>'Brunes ou blondes, découvrez 6 bières fortes en personnalité.',
      'items' => [
        ['BEAUFORT LAGER',['Blonde','Premium'],'4,9%','50cl','Blonde légère','1952','Bière premium alliant fraîcheur, raffinement et excellence.','https://bralico-congo.com/wp-content/uploads/2020/05/banniereBralicoCity-3.jpg'],
        ['CASTEL BEER',['Blonde','Panafricaine'],'5,2%','65cl','Rafraîchissante','1952','Bière blonde panafricaine produite dans 18 pays africains.','https://bralico-congo.com/wp-content/uploads/2021/06/Chill-1024x576.jpg'],
        ['STÄRK',['Blonde','100% Congolaise','Médaille d\'or'],'5,1%','50cl','Blonde élégante','2013','100% malt et 100% Congolaise. 2 médailles d\'or Monde Sélection 2016 & 2017.','https://bralico-congo.com/wp-content/uploads/2022/07/STARK-1-1024x576.jpg'],
        ['33 EXPORT',['Blonde','Légère'],'5,1%','50cl','Légère, savoureuse','1875','Bière blonde de haute tradition au goût subtil et amer.','https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-33-1024x576.jpg'],
        ['DOPPEL MUNICH',['Brune','Puissante'],'6,5%','50cl','Brune ambrée','1998','Bière brune et puissante, bière de caractère au goût fort.','https://bralico-congo.com/wp-content/uploads/2021/06/DOPPEL-1024x576.jpg'],
        ['BLACK NZOKO',['Noire','Congolaise'],'6%','50cl','Brune élégante','2013','Brassée dans la plus pure tradition brassicole. Noire ébène, pleine de caractère.','https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-WOCO-1024x576.jpg'],
      ]
    ],
    'panache' => [
      'label'=>'Panachés', 'title'=>'Nos panachés', 'sub'=>'La rencontre parfaite d\'une bière blonde désaltérante et d\'une véritable limonade.',
      'items' => [
        ['CHILL CITRON',['Panaché','Citron'],'2%','50cl','Panaché frais','—','Attaque au citron vive, rondeur et légèreté pour les amateurs de qualité.','https://bralico-congo.com/wp-content/uploads/2021/06/Chill-1024x576.jpg'],
      ]
    ],
    'alcool-mix' => [
      'label'=>'Alcool Mix', 'title'=>'Nos alcool mix', 'sub'=>'Nouvelles saveurs et sensations fortes pour de nouvelles expériences.',
      'items' => [
        ['GIN & TONIC',['Spiritueux','Premium'],'—','33cl','Premium','—','Spiritueux premium élaboré avec des botaniques soigneusement sélectionnées.','https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-GIN-TONIC-1-1024x576.jpg'],
        ['RACINES',['Traditionnel','Local'],'—','33cl','Traditionnel','—','Ancrée dans la tradition congolaise, Racines célèbre l\'identité et le savoir-faire local.','https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-RACINES-1024x576.jpg'],
      ]
    ],
  ];

  foreach($categories as $catKey => $cat): ?>
  <div class="cat-section mb-14 md:mb-16" data-cat="<?= $catKey ?>">
    <!-- Category header -->
    <div class="flex items-center gap-4 mb-6">
      <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded"><?= $cat['label'] ?></span>
      <h2 class="font-syne font-extrabold text-2xl md:text-[28px]"><?= $cat['title'] ?></h2>
      <div class="flex-1 h-px bg-gray-200 hidden sm:block"></div>
    </div>
    <p class="text-gray-500 text-[15px] mb-8"><?= $cat['sub'] ?></p>

    <!-- Cards grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6 md:gap-8">
      <?php foreach($cat['items'] as $b): ?>
      <div class="bg-white rounded-[20px] overflow-hidden shadow-[0_4px_24px_rgba(0,0,0,0.07)] border border-gray-100 hover:-translate-y-1.5 hover:shadow-[0_16px_48px_rgba(0,0,0,0.12)] transition-all duration-300 group">
        <!-- Image -->
        <div class="h-48 overflow-hidden">
          <img src="<?= $b[7] ?>" alt="<?= $b[0] ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-400">
        </div>
        <!-- Body -->
        <div class="p-6 md:p-7">
          <!-- Tags -->
          <div class="flex gap-2 flex-wrap mb-3">
            <?php foreach($b[1] as $tag): ?>
            <span class="text-[11px] font-semibold uppercase tracking-[.06em] px-3 py-1 rounded bg-gray-100 text-red-700"><?= $tag ?></span>
            <?php endforeach; ?>
          </div>
          <h3 class="font-syne font-extrabold text-xl md:text-[22px] mb-2 text-gray-900"><?= $b[0] ?></h3>
          <p class="text-sm text-gray-500 leading-relaxed mb-5"><?= $b[6] ?></p>
          <!-- Specs grid -->
          <div class="grid grid-cols-2 gap-2 mb-5">
            <?php foreach([['Taux d\'alcool',$b[2]],['Format',$b[3]],['Style',$b[4]],['Création',$b[5]]] as $sp): ?>
            <div class="bg-gray-50 rounded-xl px-3 py-2.5">
              <div class="text-[10px] uppercase tracking-[.05em] text-gray-400 font-medium mb-0.5"><?= $sp[0] ?></div>
              <div class="font-syne font-bold text-[15px] text-gray-900"><?= $sp[1] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <!-- Price + Order -->
          <div class="flex items-center gap-3 mb-4">
            <span class="bg-red-700 text-white font-syne font-bold text-[15px] px-4 py-2 rounded-xl">500 FCFA</span>
            <span class="bg-gray-100 text-gray-700 font-syne font-bold text-[15px] px-4 py-2 rounded-xl">8 000 FCFA (gros)</span>
          </div>
          <button onclick="openModal('<?= addslashes($b[0]) ?>','<?= $cat['label'] ?>','<?= $b[3] ?>')"
            class="w-full inline-flex items-center justify-center gap-2 bg-red-700 hover:bg-red-800 text-white font-syne font-bold text-sm px-5 py-3 rounded-xl transition-all duration-200 hover:shadow-[0_6px_20px_rgba(204,0,0,0.3)]">
            <svg viewBox="0 0 24 24" class="w-4 h-4 fill-white"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2zm-8.9-5h7.45c.75 0 1.41-.41 1.75-1.03L21 4H5.21l-.94-2H1v2h2l3.6 7.59L5.25 14c-.16.28-.25.61-.25.96C5 16.1 5.9 17 7 17h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63z"/></svg>
            Commander
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>

</div>

<!-- CTA -->
<div class="bg-red-700 py-14 md:py-16 text-center text-white px-4">
  <h2 class="font-syne font-extrabold text-2xl md:text-4xl mb-3">Envie de distribuer nos marques ?</h2>
  <p class="text-white/75 text-base mb-7 max-w-lg mx-auto">Rejoignez notre réseau de partenaires et proposez les meilleures boissons du Congo à votre clientèle.</p>
  <a href="contact.php" class="inline-block bg-white text-red-700 font-syne font-bold px-8 py-3.5 rounded-full text-[15px] hover:bg-gray-100 transition-colors duration-200">Devenir partenaire</a>
</div>

<!-- ════════════════════════════════
     MODAL COMMANDE
════════════════════════════════ -->
<div id="orderModal" class="fixed inset-0 bg-black/55 z-[9999] hidden items-center justify-center p-4" onclick="if(event.target===this)closeModal()">
  <div class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-[0_24px_60px_rgba(0,0,0,0.25)] animate-[modalIn_.25s_ease]">

    <!-- Header -->
    <div class="flex items-center justify-between px-6 py-5 border-b border-gray-100">
      <div>
        <h3 class="font-syne font-bold text-lg text-gray-900">Passer une commande</h3>
        <p id="modalMarqueName" class="text-red-700 text-sm font-semibold mt-0.5"></p>
      </div>
      <button onclick="closeModal()" class="w-9 h-9 bg-gray-100 hover:bg-gray-200 rounded-full flex items-center justify-center text-gray-500 transition-colors text-lg leading-none">✕</button>
    </div>

    <form method="POST" action="">
      <input type="hidden" name="send_commande" value="1">
      <input type="hidden" name="marque" id="inputMarque">
      <input type="hidden" name="categorie" id="inputCategorie">

      <?php $mi = "w-full px-4 py-3 border-[1.5px] border-gray-200 rounded-xl text-sm outline-none focus:border-red-600 focus:ring-2 focus:ring-red-600/10 transition-all bg-gray-50 font-inter"; ?>

      <div class="p-6 space-y-5">

        <!-- Client info -->
        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-[.08em]">Vos informations</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Nom complet <span class="text-red-600">*</span></label>
            <input type="text" name="client_nom" placeholder="Jean Mouamba" required class="<?= $mi ?>">
          </div>
          <div>
            <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Téléphone <span class="text-red-600">*</span></label>
            <input type="tel" name="client_telephone" placeholder="+242 06 000 00 00" required class="<?= $mi ?>">
          </div>
        </div>
        <div>
          <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Email</label>
          <input type="email" name="client_email" placeholder="jean@exemple.com" class="<?= $mi ?>">
        </div>

        <!-- Quantités -->
        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-[.08em] pt-2">Quantité</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Nombre de boissons <span class="text-red-600">*</span></label>
            <div class="flex items-center gap-2">
              <button type="button" onclick="changeQty('quantite',-1)" class="w-9 h-9 rounded-lg border-[1.5px] border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-lg flex items-center justify-center transition-colors flex-shrink-0">−</button>
              <input type="number" name="quantite" id="quantite" value="1" min="1" required class="<?= $mi ?> text-center w-full">
              <button type="button" onclick="changeQty('quantite',1)" class="w-9 h-9 rounded-lg border-[1.5px] border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-lg flex items-center justify-center transition-colors flex-shrink-0">+</button>
            </div>
          </div>
          <div>
            <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Nombre de casiers</label>
            <div class="flex items-center gap-2">
              <button type="button" onclick="changeQty('nb_casiers',-1)" class="w-9 h-9 rounded-lg border-[1.5px] border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-lg flex items-center justify-center transition-colors flex-shrink-0">−</button>
              <input type="number" name="nb_casiers" id="nb_casiers" value="0" min="0" class="<?= $mi ?> text-center w-full">
              <button type="button" onclick="changeQty('nb_casiers',1)" class="w-9 h-9 rounded-lg border-[1.5px] border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-lg flex items-center justify-center transition-colors flex-shrink-0">+</button>
            </div>
          </div>
        </div>

        <!-- Livraison -->
        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-[.08em] pt-2">Livraison</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Ville <span class="text-red-600">*</span></label>
            <select name="ville_livraison" required class="<?= $mi ?> appearance-none cursor-pointer">
              <option value="">Sélectionner</option>
              <?php foreach(['Brazzaville','Pointe-Noire','Dolisie','Autre'] as $v): ?>
              <option><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Quartier / Adresse <span class="text-red-600">*</span></label>
            <input type="text" name="adresse_livraison" placeholder="Ex: Poto-Poto, Av. de la Paix" required class="<?= $mi ?>">
          </div>
        </div>

        <!-- Paiement -->
        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-[.08em] pt-2">Mode de paiement</p>
        <div class="grid grid-cols-2 gap-3">
          <label id="pay-apres" onclick="selectPayment('apres_livraison')"
            class="pay-opt border-2 border-red-600 bg-red-50 rounded-xl p-3 cursor-pointer transition-all">
            <input type="radio" name="mode_paiement" value="apres_livraison" checked class="hidden">
            <span class="text-xl block mb-1 fa fa-cars"></span>
            <span class="block text-sm font-bold text-gray-900">Après livraison</span>
            <span class="block text-[11px] text-gray-500">Payez à la réception</span>
          </label>
          <label id="pay-avant" onclick="selectPayment('avant_livraison')"
            class="pay-opt border-2 border-gray-200 bg-white rounded-xl p-3 cursor-pointer transition-all hover:border-red-300 hover:bg-red-50/40">
            <input type="radio" name="mode_paiement" value="avant_livraison" class="hidden">
            <span class="text-xl block mb-1 fa fa-card"></span>
            <span class="block text-sm font-bold text-gray-900">Avant livraison</span>
            <span class="block text-[11px] text-gray-500">Mobile Money / virement</span>
          </label>
        </div>

        <!-- Notes -->
        <div>
          <label class="block text-[12px] font-semibold text-gray-700 mb-1.5">Notes / Instructions spéciales</label>
          <textarea name="notes" placeholder="Horaires de livraison préférés, instructions..." rows="3"
            class="<?= $mi ?> resize-none"></textarea>
        </div>

      </div>

      <!-- Footer -->
      <div class="flex items-center justify-between gap-3 px-6 py-4 border-t border-gray-100">
        <button type="button" onclick="closeModal()"
          class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 font-semibold rounded-xl text-sm transition-colors">Annuler</button>
        <button type="submit"
          class="inline-flex items-center gap-2 bg-red-700 hover:bg-red-800 text-white font-syne font-bold text-sm px-7 py-2.5 rounded-xl transition-all hover:shadow-[0_4px_16px_rgba(204,0,0,0.3)]">
          <svg viewBox="0 0 24 24" class="w-4 h-4 fill-white"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
          Confirmer la commande
        </button>
      </div>
    </form>
  </div>
</div>

<style>
@keyframes modalIn { from { transform:translateY(24px); opacity:0; } to { transform:translateY(0); opacity:1; } }
</style>

<?php include "includes/footer.php" ?>
<?php include "includes/newslatter.php" ?>

<script src="js/js/script.js"></script>
<?php include "includes/chatbot.php" ?>
<script>
// Filter
function filterCat(val) {
  document.querySelectorAll('.filter-pill').forEach(b => {
    const active = b.dataset.filter === val;
    b.classList.toggle('bg-red-700', active);
    b.classList.toggle('text-white', active);
    b.classList.toggle('border-red-700', active);
    b.classList.toggle('bg-white', !active);
    b.classList.toggle('text-gray-700', !active);
    b.classList.toggle('border-gray-300', !active);
  });
  document.querySelectorAll('.cat-section').forEach(s => {
    s.style.display = (val === 'all' || s.dataset.cat === val) ? '' : 'none';
  });
}

// Modal
function openModal(marque, categorie, format) {
  document.getElementById('inputMarque').value    = marque;
  document.getElementById('inputCategorie').value = categorie;
  document.getElementById('modalMarqueName').textContent = marque + ' — ' + format;
  const m = document.getElementById('orderModal');
  m.classList.remove('hidden');
  m.classList.add('flex');
  document.body.style.overflow = 'hidden';
}
function closeModal() {
  const m = document.getElementById('orderModal');
  m.classList.add('hidden');
  m.classList.remove('flex');
  document.body.style.overflow = '';
}
function selectPayment(val) {
  const apres = document.getElementById('pay-apres');
  const avant = document.getElementById('pay-avant');
  const sel = 'border-red-600 bg-red-50';
  const unsel = 'border-gray-200 bg-white hover:border-red-300 hover:bg-red-50/40';
  if (val === 'apres_livraison') {
    apres.className = apres.className.replace(/border-gray-200 bg-white.*/,'') + ' border-2 border-red-600 bg-red-50 rounded-xl p-3 cursor-pointer transition-all pay-opt';
    avant.className = 'pay-opt border-2 border-gray-200 bg-white rounded-xl p-3 cursor-pointer transition-all hover:border-red-300 hover:bg-red-50/40';
  } else {
    avant.className = avant.className.replace(/border-gray-200 bg-white.*/,'') + ' border-2 border-red-600 bg-red-50 rounded-xl p-3 cursor-pointer transition-all pay-opt';
    apres.className = 'pay-opt border-2 border-gray-200 bg-white rounded-xl p-3 cursor-pointer transition-all hover:border-red-300 hover:bg-red-50/40';
  }
}
function changeQty(id, delta) {
  const el = document.getElementById(id);
  el.value = Math.max(parseInt(el.min)||0, parseInt(el.value||0) + delta);
}
<?php if ($order_error): ?>
openModal('', '', '');
<?php endif; ?>
</script>
</body>
</html>
