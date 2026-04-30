<!DOCTYPE html>
<html lang="fr">
<head>
<?php
include "includes/header.php";
include "./config/config.php"; // Connexion à la BD

// ── Récupération des données ────────────────────────────────────────────────
// Article à la une
$actu_une = $conn->query("SELECT * FROM actualites WHERE une=1 AND publie=1 ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// Autres articles (sans la une, publiés)
$id_une = $actu_une ? intval($actu_une['id']) : 0;
$actus_sql = "SELECT * FROM actualites WHERE publie=1 AND id != $id_une ORDER BY created_at DESC LIMIT 12";
$actus_result = $conn->query($actus_sql);

// Offres d'emploi publiées
$offres_result = $conn->query("SELECT * FROM offres_emploi WHERE publie=1 ORDER BY created_at DESC");

// Couleurs par catégorie
$cat_colors = [
    'Nouveau produit' => '#cc0000',
    'Entreprise'      => '#1d4ed8',
    'RSE'             => '#1a6b3c',
    'Événement'       => '#c27d00',
    'Produit'         => '#cc0000',
    'default'         => '#374151',
];
function catColor($cat, $map) { return $map[$cat] ?? $map['default']; }

// Noms de mois en français
function dateFr($datetime) {
    $mois = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    $d = new DateTime($datetime);
    return $mois[(int)$d->format('n')].' '.$d->format('Y');
}
?>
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
<div class="relative h-[280px] md:h-[320px] overflow-hidden flex items-end">
  <img src="https://bralico-congo.com/wp-content/uploads/2024/01/SITE-INTERNET-GIN-TONIC-1-1024x576.jpg" alt="Actualités BRALICO" class="absolute inset-0 w-full h-full object-cover">
  <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/50 to-black/25"></div>
  <div class="relative z-10 w-full px-6 sm:px-10 md:px-16 pb-10 md:pb-12 text-white">
    <span class="inline-block bg-red-700 text-white text-[11px] font-medium tracking-[.1em] uppercase px-3 py-[3px] rounded mb-3">Actualités</span>
    <h1 class="font-syne font-extrabold text-3xl sm:text-4xl md:text-[52px] leading-[1.1]">Les dernières nouvelles de BRALICO</h1>
  </div>
</div>

<!-- MAIN -->
<div class="max-w-[1280px] mx-auto px-4 sm:px-6 py-14 md:py-16">

  <!-- ── À la une ─────────────────────────────────────────────────────────── -->
  <?php if ($actu_une): ?>
  <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-5">À la une</span>
  <div class="grid grid-cols-1 md:grid-cols-[1.4fr_1fr] bg-white rounded-2xl overflow-hidden shadow-[0_8px_40px_rgba(0,0,0,0.08)] border border-gray-100 mb-16 group">
    <div class="h-[240px] md:h-[420px] overflow-hidden">
      <?php if($actu_une['image_url']): ?>
      <img src="<?= htmlspecialchars($actu_une['image_url']) ?>" alt="<?= htmlspecialchars($actu_une['titre']) ?>" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
      <?php else: ?>
      <div class="w-full h-full bg-gradient-to-br from-red-700 to-red-900 flex items-center justify-center">
        <i class="fa-solid fa-newspaper text-white/20 text-[80px]"></i>
      </div>
      <?php endif; ?>
    </div>
    <div class="p-7 md:p-12 flex flex-col justify-center">
      <span class="inline-block text-white text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4 self-start"
            style="background:<?= catColor($actu_une['categorie'], $cat_colors) ?>">
        <?= htmlspecialchars($actu_une['categorie']) ?>
      </span>
      <div class="flex items-center gap-2 text-[13px] text-gray-400 mb-4">
        <svg viewBox="0 0 24 24" class="w-3.5 h-3.5 fill-gray-400"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>
        <?= dateFr($actu_une['created_at']) ?>
      </div>
      <h2 class="font-syne font-extrabold text-xl md:text-[28px] leading-tight mb-4 text-gray-900">
        <?= htmlspecialchars($actu_une['titre']) ?>
      </h2>
      <p class="text-[15px] text-gray-500 leading-relaxed mb-7">
        <?= nl2br(htmlspecialchars(mb_substr($actu_une['contenu'], 0, 220))) ?>…
      </p>
      <a href="#actu-<?= $actu_une['id'] ?>" class="inline-flex items-center gap-2 bg-red-700 hover:bg-red-800 text-white font-semibold text-sm px-6 py-3 rounded-full transition-all duration-200 self-start hover:translate-x-1">Lire l'article →</a>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Grille des articles ──────────────────────────────────────────────── -->
  <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
    <div>
      <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-2">Toutes les actualités</span>
      <h2 class="font-syne font-extrabold text-xl md:text-[26px]">Restez informés</h2>
    </div>
    <div class="flex gap-2 flex-wrap" id="newsFilters">
      <?php foreach(['Tout','Produits','Entreprise','RSE','Emploi'] as $f): ?>
      <button onclick="filterNews(this,'<?= $f ?>')" class="news-filter-btn px-4 py-2 rounded-full border-[1.5px] text-[13px] font-medium transition-all duration-200 cursor-pointer
        <?= $f==='Tout' ? 'bg-red-700 text-white border-red-700' : 'bg-white text-gray-600 border-gray-300 hover:bg-red-700 hover:text-white hover:border-red-700' ?>">
        <?= $f ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ── Articles DB ─────────────────────────────────────────────────────── -->
  <?php
  // On rewind + collecte pour pouvoir répéter
  $actus_list = [];
  if ($actus_result) {
      while($a = $actus_result->fetch_assoc()) $actus_list[] = $a;
  }
  ?>

  <?php if (empty($actus_list) && !$actu_une): ?>
  <div class="text-center py-16 text-gray-400">
    <i class="fa-solid fa-newspaper text-4xl mb-3"></i>
    <p class="text-sm">Aucune actualité disponible pour le moment.</p>
  </div>
  <?php else: ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-7 mb-16" id="newsGrid">
    <?php foreach($actus_list as $a):
      $bgColor = catColor($a['categorie'], $cat_colors);
    ?>
    <article id="actu-<?= $a['id'] ?>"
             data-cat="<?= htmlspecialchars($a['categorie']) ?>"
             class="news-article bg-white rounded-[20px] overflow-hidden shadow-[0_4px_20px_rgba(0,0,0,0.06)] border border-gray-100 hover:-translate-y-1.5 hover:shadow-[0_16px_40px_rgba(0,0,0,0.1)] transition-all duration-300 group">
      <div class="h-[200px] overflow-hidden relative">
        <?php if($a['image_url']): ?>
        <img src="<?= htmlspecialchars($a['image_url']) ?>" alt="<?= htmlspecialchars($a['titre']) ?>" class="w-full h-full object-cover group-hover:scale-[1.05] transition-transform duration-400">
        <?php else: ?>
        <div class="w-full h-full bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center">
          <i class="fa-solid fa-newspaper text-gray-400 text-4xl"></i>
        </div>
        <?php endif; ?>
        <span class="absolute top-3.5 left-3.5 text-white text-[11px] font-semibold uppercase tracking-[.08em] px-3 py-1 rounded"
              style="background:<?= $bgColor ?>;">
          <?= htmlspecialchars($a['categorie']) ?>
        </span>
      </div>
      <div class="p-6">
        <div class="flex items-center gap-1.5 text-[12px] text-gray-400 mb-2.5">
          <svg viewBox="0 0 24 24" class="w-3 h-3 fill-gray-300"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>
          <?= dateFr($a['created_at']) ?>
        </div>
        <h3 class="font-syne font-bold text-[17px] leading-[1.3] mb-2.5 text-gray-900"><?= htmlspecialchars($a['titre']) ?></h3>
        <p class="text-sm text-gray-500 leading-relaxed mb-4"><?= nl2br(htmlspecialchars(mb_substr($a['contenu'], 0, 130))) ?>…</p>

        <!-- Lecteur d'article (accordéon) -->
        <button onclick="toggleArticle(<?= $a['id'] ?>)"
                class="text-[13px] font-semibold text-red-700 hover:gap-2 inline-flex items-center gap-1 transition-all duration-200">
          <span id="lbl-<?= $a['id'] ?>">Lire la suite</span> <span id="arr-<?= $a['id'] ?>">→</span>
        </button>
        <div id="body-<?= $a['id'] ?>" class="hidden mt-4 pt-4 border-t border-gray-100 text-sm text-gray-600 leading-relaxed">
          <?= nl2br(htmlspecialchars($a['contenu'])) ?>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <?php endif; ?>

  <!-- ── Offres d'emploi ─────────────────────────────────────────────────── -->
  <?php
  $offres_list = [];
  if ($offres_result) {
      while($o = $offres_result->fetch_assoc()) $offres_list[] = $o;
  }
  ?>

  <?php if (!empty($offres_list)): ?>
  <div class="bg-gray-50 rounded-2xl p-7 md:p-12 mb-16">
    <span class="inline-block bg-gray-200 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Carrières</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[28px] mb-2">Offres d'emploi</h2>
    <p class="text-[15px] text-gray-500 mb-8">BRALICO SA, filiale du Groupe CASTEL présent dans 22 pays d'Afrique, recrute des talents pour renforcer ses équipes.</p>

    <div class="flex flex-col gap-4">
      <?php foreach($offres_list as $j):
        $tags = array_filter(array_map('trim', explode('|', $j['profil'] ?? '')));
      ?>
      <div class="bg-white rounded-2xl overflow-hidden shadow-[0_2px_12px_rgba(0,0,0,0.06)] border border-gray-100 hover:shadow-[0_8px_28px_rgba(0,0,0,0.11)] transition-shadow flex flex-col sm:flex-row">

        <!-- Image -->
        <?php if($j['image_url']): ?>
        <div class="w-full sm:w-40 flex-shrink-0">
          <img src="<?= htmlspecialchars($j['image_url']) ?>"
               alt="<?= htmlspecialchars($j['titre']) ?>"
               class="w-full h-[200px] sm:h-full  object-cover">
        </div>
        <?php else: ?>
        <div class="w-full sm:w-[200px] h-[140px] sm:h-auto flex-shrink-0 bg-red-50 flex items-center justify-center">
          <i class="fa-solid fa-briefcase text-red-200 text-4xl"></i>
        </div>
        <?php endif; ?>

        <!-- Contenu -->
        <div class="flex flex-col sm:flex-row flex-1 gap-4 p-5 md:p-7 items-start sm:items-center justify-between">
          <div class="flex-1 min-w-0">
            <h4 class="font-syne font-bold text-[17px] mb-2.5 text-gray-900 leading-snug"><?= htmlspecialchars($j['titre']) ?></h4>
            <div class="flex gap-2 flex-wrap">
              <span class="text-[12px] px-3 py-1 rounded-full bg-red-50 text-red-700 font-medium"><?= htmlspecialchars($j['ville']) ?></span>
              <span class="text-[12px] px-3 py-1 rounded-full bg-gray-100 text-gray-600 font-medium"><?= htmlspecialchars($j['departement']) ?></span>
              <?php foreach($tags as $tag): ?>
              <span class="text-[12px] px-3 py-1 rounded-full bg-gray-100 text-gray-600 font-medium"><?= htmlspecialchars($tag) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="flex sm:flex-col items-center sm:items-end gap-4 sm:gap-2 sm:text-right flex-shrink-0 mt-1 sm:mt-0">
            <div>
              <div class="text-[11px] uppercase tracking-[.05em] text-gray-400 font-medium">Date limite</div>
              <div class="font-syne font-bold text-[16px] text-gray-900"><?= htmlspecialchars($j['date_limite']) ?></div>
            </div>
            <a href="mailto:recrutement@bralico-congo.com?subject=Candidature — <?= urlencode($j['titre']) ?>"
              class="inline-block bg-red-700 hover:bg-red-800 text-white text-[13px] font-semibold px-5 py-2 rounded-full transition-colors whitespace-nowrap">Postuler</a>
          </div>
        </div>

      </div>
      <?php endforeach; ?>
    </div>
    <p class="text-[13px] text-gray-400 mt-6">Pour postuler, adressez votre CV et lettre de motivation à <strong class="text-gray-600">recrutement@bralico-congo.com</strong> en indiquant en objet l'intitulé du poste.</p>
  </div>
  <?php endif; ?>

</div><!-- /max-w -->

<?php include "includes/footer.php" ?>
<?php include "includes/newslatter.php" ?>

<script src="js/js/script.js"></script>
<?php include "includes/chatbot.php" ?>

<script>
// ── Filtre par catégorie ────────────────────────────────────────────────────
function filterNews(btn, cat) {
  document.querySelectorAll('.news-filter-btn').forEach(b => {
    b.classList.remove('bg-red-700','text-white','border-red-700');
    b.classList.add('bg-white','text-gray-600','border-gray-300');
  });
  btn.classList.add('bg-red-700','text-white','border-red-700');
  btn.classList.remove('bg-white','text-gray-600','border-gray-300');

  document.querySelectorAll('.news-article').forEach(article => {
    if (cat === 'Tout') {
      article.style.display = '';
    } else {
      const dataCat = article.dataset.cat || '';
      article.style.display = dataCat.toLowerCase().includes(cat.toLowerCase()) ? '' : 'none';
    }
  });
}

// ── Accordéon de lecture ───────────────────────────────────────────────────
function toggleArticle(id) {
  const body = document.getElementById('body-' + id);
  const lbl  = document.getElementById('lbl-'  + id);
  const arr  = document.getElementById('arr-'  + id);
  const open = body.classList.toggle('hidden');
  lbl.textContent = open ? 'Lire la suite' : 'Réduire';
  arr.textContent = open ? '→' : '↑';
}
</script>
</body>
</html>
