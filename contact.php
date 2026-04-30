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
$success = false; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_contact'])) {
    include_once './config/config.php';
    $prenom = trim($_POST['prenom'] ?? ''); $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? ''); $telephone = trim($_POST['telephone'] ?? '');
    $societe = trim($_POST['societe'] ?? ''); $objet = trim($_POST['objet'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($prenom && $nom && $email && $objet && $message) {
        $stmt = $conn->prepare("INSERT INTO contacts (prenom, nom, email, telephone, societe, objet, message) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssss", $prenom, $nom, $email, $telephone, $societe, $objet, $message);
        if ($stmt->execute()) { $success = true; } else { $error = "Erreur lors de l'envoi. Veuillez réessayer."; }
        $stmt->close();
    } else { $error = "Veuillez remplir tous les champs obligatoires."; }
}
?>

<!-- PAGE HERO -->
<div class="relative h-[280px] md:h-[340px] overflow-hidden flex items-end">
  <img src="https://bralico-congo.com/wp-content/uploads/2020/05/banniereBralicoCity-3.jpg" alt="Contact BRALICO" class="absolute inset-0 w-full h-full object-cover">
  <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/50 to-black/25"></div>
  <div class="relative z-10 w-full px-6 sm:px-10 md:px-16 pb-10 md:pb-12 text-white">
    <span class="inline-block bg-red-700 text-white text-[11px] font-medium tracking-[.1em] uppercase px-3 py-[3px] rounded mb-3">Contact</span>
    <h1 class="font-syne font-extrabold text-3xl sm:text-4xl md:text-[52px] leading-[1.1] mb-2">Parlons de votre projet</h1>
    <p class="text-white/75 text-sm sm:text-base max-w-lg">Que vous soyez restaurateur, hôtelier ou distributeur, notre équipe est à votre écoute.</p>
  </div>
</div>

<!-- MAIN -->
<div class="max-w-[1280px] mx-auto px-4 sm:px-6 py-14 md:py-20">

  <!-- Layout grid -->
  <div class="grid grid-cols-1 lg:grid-cols-[1fr_1.4fr] gap-10 lg:gap-14 mb-16 md:mb-20 items-start">

    <!-- ── Info side ── -->
    <div>
      <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Nos coordonnées</span>
      <h2 class="font-syne font-extrabold text-[28px] md:text-[32px] leading-tight mb-3">Nous sommes là pour vous</h2>
      <p class="text-gray-500 text-[15px] leading-relaxed mb-8">Notre équipe commerciale répond à toutes vos questions concernant nos produits, partenariats, livraisons et événements.</p>

      <div class="flex flex-col gap-4 mb-8">
        <?php
        $infoCards = [
          ['M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z','Siège social — Brazzaville','Avenue de la Brasserie, Brazzaville, Congo',false],
          ['M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z','Unité de production — Pointe-Noire',"Base industrielle, non loin de l'ancienne foire de Pointe-Noire",false],
          ['M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z','Téléphone','+242 06 000 00 00',false],
          ['M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z','Email','contact@bralico-congo.com',true],
        ];
        foreach($infoCards as $c): ?>
        <div class="bg-white rounded-2xl p-5 flex items-start gap-4 shadow-[0_4px_16px_rgba(0,0,0,0.06)] border border-gray-100 hover:translate-x-1 transition-transform duration-200">
          <div class="w-11 h-11 bg-red-700 rounded-xl flex items-center justify-center flex-shrink-0">
            <svg viewBox="0 0 24 24" class="w-5 h-5 fill-white"><path d="<?= $c[0] ?>"/></svg>
          </div>
          <div>
            <strong class="block text-sm font-bold text-gray-900 mb-1"><?= $c[1] ?></strong>
            <?php if($c[3]): ?>
            <a href="mailto:<?= $c[2] ?>" class="text-sm text-red-700 hover:underline"><?= $c[2] ?></a>
            <?php else: ?>
            <span class="text-sm text-gray-500 leading-snug"><?= $c[2] ?></span>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="bg-gray-50 rounded-2xl p-6">
        <h4 class="font-syne font-bold text-base mb-4">Horaires d'ouverture</h4>
        <?php foreach([['Lundi – Vendredi','08h00 – 17h00'],['Samedi','08h00 – 12h00'],['Dimanche & Jours fériés','Fermé']] as $h): ?>
        <div class="flex justify-between items-center text-sm py-2 border-b border-gray-200 last:border-0 text-gray-500">
          <span><?= htmlspecialchars($h[0]) ?></span><span class="font-semibold text-gray-900"><?= $h[1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ── Form side ── -->
    <div class="bg-white rounded-3xl p-7 md:p-12 shadow-[0_8px_40px_rgba(0,0,0,0.08)] border border-gray-100">
      <h3 class="font-syne font-extrabold text-2xl mb-2">Envoyez-nous un message</h3>
      <p class="text-sm text-gray-400 mb-8">Notre équipe vous répondra dans les 24 heures ouvrées.</p>

      <?php if ($success): ?>
      <div class="flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 px-5 py-4 rounded-xl mb-6 text-sm">
        <svg viewBox="0 0 24 24" class="w-5 h-5 fill-green-600 flex-shrink-0"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
        <span><strong>Message envoyé !</strong> Notre équipe vous contactera dans les 24h ouvrées.</span>
      </div>
      <?php elseif ($error): ?>
      <div class="bg-red-50 border border-red-200 text-red-800 px-5 py-4 rounded-xl mb-6 text-sm"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php $inp = "w-full px-4 py-3 border-[1.5px] border-gray-200 rounded-xl text-sm bg-white outline-none focus:border-red-600 focus:ring-2 focus:ring-red-600/10 transition-all font-inter"; ?>

      <form method="POST" action="">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
          <div>
            <label class="block text-[13px] font-semibold text-gray-800 mb-2">Prénom <span class="text-red-600">*</span></label>
            <input type="text" name="prenom" placeholder="Jean" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required class="<?= $inp ?>">
          </div>
          <div>
            <label class="block text-[13px] font-semibold text-gray-800 mb-2">Nom <span class="text-red-600">*</span></label>
            <input type="text" name="nom" placeholder="Mouamba" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required class="<?= $inp ?>">
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
          <div>
            <label class="block text-[13px] font-semibold text-gray-800 mb-2">Email <span class="text-red-600">*</span></label>
            <input type="email" name="email" placeholder="jean@exemple.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required class="<?= $inp ?>">
          </div>
          <div>
            <label class="block text-[13px] font-semibold text-gray-800 mb-2">Téléphone</label>
            <input type="tel" name="telephone" placeholder="+242 06 000 00 00" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>" class="<?= $inp ?>">
          </div>
        </div>
        <div class="mb-4">
          <label class="block text-[13px] font-semibold text-gray-800 mb-2">Société / Organisation</label>
          <input type="text" name="societe" placeholder="Nom de votre entreprise (optionnel)" value="<?= htmlspecialchars($_POST['societe'] ?? '') ?>" class="<?= $inp ?>">
        </div>
        <div class="mb-4">
          <label class="block text-[13px] font-semibold text-gray-800 mb-2">Objet de la demande <span class="text-red-600">*</span></label>
          <select name="objet" required class="<?= $inp ?> appearance-none cursor-pointer pr-10 bg-[url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2212%22 height=%2212%22 viewBox=%220 0 24 24%22%3E%3Cpath fill=%22%23999%22 d=%22M7 10l5 5 5-5z%22/%3E%3C/svg%3E')] bg-no-repeat bg-[right_14px_center]">
            <option value="">Sélectionnez un motif</option>
            <?php foreach(['Partenariat commercial','Distribution & livraison','Événements & traiteur','Presse & communication','Recrutement','Question générale','Autre'] as $opt): ?>
            <option <?= ($_POST['objet'] ?? '') === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-6">
          <label class="block text-[13px] font-semibold text-gray-800 mb-2">Votre message <span class="text-red-600">*</span></label>
          <textarea name="message" placeholder="Décrivez votre projet ou votre demande en détail..." required rows="5" class="<?= $inp ?> resize-y min-h-[120px]"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
        </div>
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 flex-wrap">
          <span class="text-[12px] text-gray-400">En soumettant ce formulaire, vous acceptez notre politique de confidentialité.</span>
          <button type="submit" name="send_contact"
            class="inline-flex items-center gap-2 bg-red-700 hover:bg-red-800 text-white font-syne font-bold text-[15px] px-8 py-4 rounded-full transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_8px_24px_rgba(204,0,0,0.3)] whitespace-nowrap">
            Envoyer le message
            <svg viewBox="0 0 24 24" class="w-4 h-4 fill-white"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Map -->
  <div class="mb-16 md:mb-20">
    <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">Localisation</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[28px] mb-6">Retrouvez-nous à Brazzaville</h2>
    <div class="w-full h-[320px] md:h-[420px] rounded-[20px] overflow-hidden border border-gray-200">
      <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d127621.2!2d15.2662931!3d-4.2693847!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x1a6a33e70b6e4f65%3A0x7a3b0d3b0a0e0e0e!2sBrazzaville%2C%20Congo!5e0!3m2!1sfr!2sfr!4v1612345678901"
        class="w-full h-full border-0" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
  </div>

  <!-- FAQ -->
  <div class="mb-16">
    <span class="inline-block bg-gray-100 text-red-700 text-[11px] font-semibold tracking-[.08em] uppercase px-3 py-1 rounded mb-4">FAQ</span>
    <h2 class="font-syne font-extrabold text-2xl md:text-[28px] mb-8">Questions fréquentes</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <?php
      $faqs = [
        ["Dans quelles villes livrez-vous ?","Nous livrons actuellement à Brazzaville et Pointe-Noire. Pour les autres localités, contactez-nous pour étudier votre demande."],
        ["Comment devenir distributeur de nos produits ?","Remplissez le formulaire de contact en sélectionnant \"Partenariat commercial\". Notre équipe commerciale vous contactera sous 24h."],
        ["Proposez-vous des offres pour les événements ?","Oui, nous avons des offres dédiées pour les restaurateurs, hôteliers et organisateurs d'événements. Contactez-nous pour un devis personnalisé."],
        ["Quel est le délai de réponse habituel ?","Notre équipe répond à tous les messages dans les 24 heures ouvrées. Pour les urgences, appelez-nous directement au +242 06 000 00 00."],
        ["Où envoyer ma candidature pour un emploi ?","Consultez notre page Actualités pour les offres d'emploi en cours. Envoyez votre CV à recrutement@bralico-congo.com en mentionnant le poste visé."],
        ["Puis-je visiter la brasserie ?","Des visites de nos installations peuvent être organisées sur demande pour les professionnels et les groupes. Contactez-nous pour planifier votre visite."],
      ];
      foreach($faqs as $f): ?>
      <div class="bg-white rounded-2xl px-6 py-6 shadow-[0_4px_16px_rgba(0,0,0,0.05)] border border-gray-100 hover:shadow-[0_8px_28px_rgba(0,0,0,0.1)] transition-shadow cursor-default">
        <div class="flex items-start gap-2 font-syne font-bold text-[15px] text-gray-900 mb-3">
          <span class="text-red-700 flex-shrink-0 text-sm mt-0.5">Q.</span><?= $f[0] ?>
        </div>
        <p class="text-sm text-gray-500 leading-relaxed pl-5"><?= $f[1] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<?php include "includes/footer.php" ?>
<?php include "includes/newslatter.php" ?>

<script src="js/js/script.js"></script>
<?php include "includes/chatbot.php" ?>
</body>
</html>
