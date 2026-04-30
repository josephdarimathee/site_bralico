<?php
require_once 'auth.php';
include '../config/config.php';

// ── Agents ────────────────────────────────────────────────────────────────────
$agents_result  = $conn->query("SELECT * FROM agents ORDER BY created_at DESC");
$total_agents   = $conn->query("SELECT COUNT(*) as t FROM agents")->fetch_assoc()['t'] ?? 0;

// Contacts
$contacts_result = $conn->query("SELECT * FROM contacts ORDER BY created_at DESC");
$total_contacts  = $conn->query("SELECT COUNT(*) as t FROM contacts")->fetch_assoc()['t'] ?? 0;
$unread_contacts = $conn->query("SELECT COUNT(*) as t FROM contacts WHERE lu=0")->fetch_assoc()['t'] ?? 0;

// Commandes
$commandes_result  = $conn->query("SELECT * FROM commandes ORDER BY created_at DESC");
$total_commandes   = $conn->query("SELECT COUNT(*) as t FROM commandes")->fetch_assoc()['t'] ?? 0;
$pending_commandes = $conn->query("SELECT COUNT(*) as t FROM commandes WHERE statut='en_attente'")->fetch_assoc()['t'] ?? 0;

// Actualités
$total_actus = $conn->query("SELECT COUNT(*) as t FROM actualites")->fetch_assoc()['t'] ?? 0;

// Offres d'emploi
$total_offres = $conn->query("SELECT COUNT(*) as t FROM offres_emploi")->fetch_assoc()['t'] ?? 0;

// ── Actions GET ───────────────────────────────────────────────────────────────
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $conn->query("UPDATE contacts SET lu=1 WHERE id=$id");
    header("Location: dashboard.php?tab=contacts"); exit;
}
if (isset($_GET['statut_cmd'], $_GET['cmd_id'])) {
    $statuts_ok = ['en_attente','confirmee','livree','annulee'];
    $s = $_GET['statut_cmd']; $i = intval($_GET['cmd_id']);
    if (in_array($s, $statuts_ok)) $conn->query("UPDATE commandes SET statut='$s' WHERE id=$i");
    header("Location: dashboard.php?tab=commandes"); exit;
}
if (isset($_GET['del_agent'])) {
    $conn->query("DELETE FROM agents WHERE id=".intval($_GET['del_agent']));
    header("Location: dashboard.php?tab=agents"); exit;
}
if (isset($_GET['toggle_agent'])) {
    $conn->query("UPDATE agents SET actif = NOT actif WHERE id=".intval($_GET['toggle_agent']));
    header("Location: dashboard.php?tab=agents"); exit;
}
// Supprimer une actualité
if (isset($_GET['del_actu'])) {
    $conn->query("DELETE FROM actualites WHERE id=".intval($_GET['del_actu']));
    header("Location: dashboard.php?tab=actualites"); exit;
}
// Supprimer une offre
if (isset($_GET['del_offre'])) {
    $conn->query("DELETE FROM offres_emploi WHERE id=".intval($_GET['del_offre']));
    header("Location: dashboard.php?tab=emploi"); exit;
}
// Toggle publié actualité
if (isset($_GET['toggle_actu'])) {
    $conn->query("UPDATE actualites SET publie = NOT publie WHERE id=".intval($_GET['toggle_actu']));
    header("Location: dashboard.php?tab=actualites"); exit;
}
// Toggle publié offre
if (isset($_GET['toggle_offre'])) {
    $conn->query("UPDATE offres_emploi SET publie = NOT publie WHERE id=".intval($_GET['toggle_offre']));
    header("Location: dashboard.php?tab=emploi"); exit;
}

// ── Actions POST ──────────────────────────────────────────────────────────────
$form_error = $form_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ─ Créer agent ─────────────────────────────────────────────────────────
    if ($action === 'creer_agent') {
        $nom       = trim($_POST['nom']       ?? '');
        $prenom    = trim($_POST['prenom']    ?? '');
        $age       = intval($_POST['age']     ?? 0);
        $email     = trim($_POST['email']     ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $role      = trim($_POST['role']      ?? '');
        $zone      = trim($_POST['zone']      ?? '');
        $ville     = trim($_POST['ville']     ?? '');
        $notes     = trim($_POST['notes']     ?? '');

        if ($nom && $prenom && $email && $role) {
            $chk = $conn->prepare("SELECT id FROM agents WHERE email = ?");
            $chk->bind_param("s", $email); $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $form_error = "Cet email est déjà utilisé par un autre agent.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO agents (nom,prenom,age,email,telephone,role,zone_livraison,ville,notes)
                     VALUES (?,?,?,?,?,?,?,?,?)"
                );
                $stmt->bind_param("ssissssss", $nom,$prenom,$age,$email,$telephone,$role,$zone,$ville,$notes);
                if ($stmt->execute()) {
                    $form_success = "Agent $prenom $nom créé avec succès.";
                    $agents_result = $conn->query("SELECT * FROM agents ORDER BY created_at DESC");
                    $total_agents  = $conn->query("SELECT COUNT(*) as t FROM agents")->fetch_assoc()['t'];
                } else { $form_error = "Erreur lors de la création."; }
                $stmt->close();
            }
        } else { $form_error = "Veuillez remplir tous les champs obligatoires."; }
    }

    // ─ Dispatch commande ────────────────────────────────────────────────────
    if ($action === 'dispatch_commande') {
        $agent_id    = intval($_POST['agent_id']    ?? 0);
        $commande_id = intval($_POST['commande_id'] ?? 0);
        $ag  = $conn->query("SELECT * FROM agents WHERE id=$agent_id")->fetch_assoc();
        $cmd = $conn->query("SELECT * FROM commandes WHERE id=$commande_id")->fetch_assoc();

        if ($ag && $cmd) {
            $gmail_user     = 'serviceexpress.congo@gmail.com';
            $gmail_app_pass = 'k r u d t p m h k n g n b s a s';

            require_once __DIR__ . '/phpmailer/src/Exception.php';
            require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
            require_once __DIR__ . '/phpmailer/src/SMTP.php';

            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $sent = false;
            $mail_error_detail = '';

            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = $gmail_user;
                $mail->Password   = str_replace(' ', '', $gmail_app_pass);
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';
                $mail->Timeout    = 15;
                $mail->SMTPOptions = ['ssl' => ['verify_peer'=>false,'verify_peer_name'=>false,'allow_self_signed'=>true]];

                $mail->setFrom($gmail_user, 'Admin BRALICO');
                $mail->addAddress($ag['email'], $ag['prenom'].' '.$ag['nom']);
                $mail->isHTML(true);
                $mail->Subject = "=?UTF-8?B?".base64_encode("Nouvelle commande #{$commande_id} — ".$cmd['marque'])."?=";

                $paiement_label = $cmd['mode_paiement'] === 'avant_livraison' ? '💳 Avant livraison' : '🚚 Après livraison';
                $notes_row = $cmd['notes'] ? "<tr style='background:#fef2f2'><td style='padding:10px 14px;font-weight:700;color:#374151'>Notes</td><td style='padding:10px 14px;color:#111'>".htmlspecialchars($cmd['notes'])."</td></tr>" : '';

                $mail->Body = "<!DOCTYPE html><html><head><meta charset='UTF-8'></head><body style='font-family:Arial,sans-serif;background:#f4f4f4;padding:20px'>
<div style='max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.1)'>
  <div style='background:#c8102e;padding:24px;text-align:center'>
    <h1 style='color:#fff;margin:0;font-size:20px'>🚀 Nouvelle Commande #".htmlspecialchars($commande_id)."</h1>
    <p style='color:rgba(255,255,255,.8);margin:6px 0 0;font-size:14px'>Bonjour ".htmlspecialchars($ag['prenom'].' '.$ag['nom']).", une commande vous a été assignée</p>
  </div>
  <div style='padding:24px'>
    <table style='width:100%;border-collapse:collapse;font-size:14px'>
      <tr style='background:#fef2f2'><td style='padding:10px 14px;font-weight:700;color:#374151;width:120px'>Client</td><td style='padding:10px 14px;color:#111'>".htmlspecialchars($cmd['client_nom'])."</td></tr>
      <tr><td style='padding:10px 14px;font-weight:700;color:#374151'>Téléphone</td><td style='padding:10px 14px;color:#111'>".htmlspecialchars($cmd['client_telephone'])."</td></tr>
      <tr style='background:#fef2f2'><td style='padding:10px 14px;font-weight:700;color:#374151'>Produit</td><td style='padding:10px 14px;color:#111'><strong>".htmlspecialchars($cmd['marque'])."</strong> — ".htmlspecialchars($cmd['categorie'])."</td></tr>
      <tr><td style='padding:10px 14px;font-weight:700;color:#374151'>Quantité</td><td style='padding:10px 14px;color:#111'>{$cmd['quantite']} unité(s) — {$cmd['nb_casiers']} casier(s)</td></tr>
      <tr style='background:#fef2f2'><td style='padding:10px 14px;font-weight:700;color:#374151'>Livraison</td><td style='padding:10px 14px;color:#111'>".htmlspecialchars($cmd['adresse_livraison']).", ".htmlspecialchars($cmd['ville_livraison'])."</td></tr>
      <tr><td style='padding:10px 14px;font-weight:700;color:#374151'>Paiement</td><td style='padding:10px 14px;color:#111'>{$paiement_label}</td></tr>
      {$notes_row}
    </table>
    <div style='margin-top:20px;padding:14px;background:#fff7ed;border-left:4px solid #f97316;border-radius:0 8px 8px 0;font-size:13px;color:#92400e'> Merci de confirmer la prise en charge rapidement.</div>
  </div>
  <div style='background:#f9fafb;padding:16px;text-align:center;font-size:12px;color:#9ca3af'>Administration BRALICO — Message automatique.</div>
</div></body></html>";

                $mail->AltBody = "Commande #{$commande_id} — ".htmlspecialchars($cmd['marque'])."\n\n"
                    . "Client    : ".htmlspecialchars($cmd['client_nom'])." — ".htmlspecialchars($cmd['client_telephone'])."\n"
                    . "Produit   : ".htmlspecialchars($cmd['marque'])." (".htmlspecialchars($cmd['categorie']).")\n"
                    . "Quantité  : {$cmd['quantite']} unité(s), {$cmd['nb_casiers']} casier(s)\n"
                    . "Livraison : ".htmlspecialchars($cmd['adresse_livraison']).", ".htmlspecialchars($cmd['ville_livraison'])."\n"
                    . "Paiement  : ".htmlspecialchars($cmd['mode_paiement'])."\n"
                    . "Notes     : ".($cmd['notes'] ? htmlspecialchars($cmd['notes']) : 'Aucune')."\n\n"
                    . "— Administration BRALICO";

                $mail->send();
                $sent = true;

            } catch (PHPMailer\PHPMailer\Exception $e) {
                $mail_error_detail = $mail->ErrorInfo;
                error_log("PHPMailer ERREUR [commande #{$commande_id}] : " . $mail->ErrorInfo);
            }

            $conn->query("UPDATE commandes SET agent_id={$agent_id}, statut='confirmee' WHERE id={$commande_id}");

            if ($sent) {
                $form_success = " Commande #{$commande_id} assignée à {$ag['prenom']} {$ag['nom']} — email envoyé avec succès.";
            } else {
                if (str_contains($mail_error_detail, 'Could not authenticate')) {
                    $diag = "Mot de passe d'application Gmail invalide ou révoqué.";
                } elseif (str_contains($mail_error_detail, 'Connection refused') || str_contains($mail_error_detail, 'timed out')) {
                    $diag = "Impossible de joindre smtp.gmail.com:587.";
                } elseif (str_contains($mail_error_detail, 'STARTTLS')) {
                    $diag = "Erreur TLS.";
                } else {
                    $diag = $mail_error_detail;
                }
                $form_success = " Commande #{$commande_id} assignée (BD mise à jour). Email non envoyé — {$diag}";
            }
        } else {
            $form_error = "Agent ou commande introuvable.";
        }
    }

    // ─ Publier une actualité ────────────────────────────────────────────────
    if ($action === 'publier_actu') {
        $titre    = trim($_POST['titre']    ?? '');
        $contenu  = trim($_POST['contenu']  ?? '');
        $categorie= trim($_POST['categorie']?? 'Entreprise');
        $image_url= trim($_POST['image_url']?? '');
        $une      = isset($_POST['une']) ? 1 : 0;

        // ── Upload fichier image (priorité sur l'URL si un fichier est fourni) ──
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/uploads/actualites/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $ext_allowed = ['jpg','jpeg','png','webp','gif'];
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $ext_allowed)) {
                $new_name  = 'actu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest_path = $upload_dir . $new_name;
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $dest_path)) {
                    $image_url = 'admin/uploads/actualites/' . $new_name;
                } else {
                    $form_error = "Erreur lors de l'upload de l'image.";
                }
            } else {
                $form_error = "Format d'image non autorisé (JPG, PNG, WebP, GIF uniquement).";
            }
        }

        if (!$form_error && $titre && $contenu) {
            // S'il est à la une, on retire l'ancien
            if ($une) $conn->query("UPDATE actualites SET une=0");

            $stmt = $conn->prepare(
                "INSERT INTO actualites (titre, contenu, categorie, image_url, une) VALUES (?,?,?,?,?)"
            );
            $stmt->bind_param("ssssi", $titre, $contenu, $categorie, $image_url, $une);
            if ($stmt->execute()) {
                $form_success = "✅ Actualité publiée avec succès.";
                $total_actus = $conn->query("SELECT COUNT(*) as t FROM actualites")->fetch_assoc()['t'];
            } else {
                $form_error = "Erreur lors de la publication de l'actualité.";
            }
            $stmt->close();
        } elseif (!$form_error) {
            $form_error = "Le titre et le contenu sont obligatoires.";
        }
    }

    // ─ Publier une offre d'emploi ───────────────────────────────────────────
    if ($action === 'publier_offre') {
        $titre       = trim($_POST['titre']       ?? '');
        $ville       = trim($_POST['ville']       ?? 'Brazzaville');
        $departement = trim($_POST['departement'] ?? '');
        $image_url   = trim($_POST['image_url']   ?? '');
        $profil      = trim($_POST['profil']      ?? '');
        $date_limite = trim($_POST['date_limite'] ?? 'Ouvert');

        // ── Upload fichier image offre ──────────────────────────────────────
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/uploads/offres/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $ext_allowed = ['jpg','jpeg','png','webp','gif'];
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $ext_allowed)) {
                $new_name  = 'offre_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest_path = $upload_dir . $new_name;
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $dest_path)) {
                    $image_url = 'admin/uploads/offres/' . $new_name;
                } else {
                    $form_error = "Erreur lors de l'upload de l'image.";
                }
            } else {
                $form_error = "Format d'image non autorisé (JPG, PNG, WebP, GIF uniquement).";
            }
        }

        if (!$form_error && $titre && $departement) {
            $stmt = $conn->prepare(
                "INSERT INTO offres_emploi (titre, ville, departement, image_url, profil, date_limite) VALUES (?,?,?,?,?,?)"
            );
            $stmt->bind_param("ssssss", $titre, $ville, $departement, $image_url, $profil, $date_limite);
            if ($stmt->execute()) {
                $form_success = " Offre d'emploi publiée avec succès.";
                $total_offres = $conn->query("SELECT COUNT(*) as t FROM offres_emploi")->fetch_assoc()['t'];
            } else {
                $form_error = "Erreur lors de la publication de l'offre.";
            }
            $stmt->close();
        } elseif (!$form_error) {
            $form_error = "Le titre et le département sont obligatoires.";
        }
    }
}

// ── Config UI ─────────────────────────────────────────────────────────────────
$activeTab = $_GET['tab'] ?? 'dashboard';
$adminName = $_SESSION['admin_username'] ?? 'Admin';
$adminInit = strtoupper(substr($adminName, 0, 1));

$statut_labels = [
  'en_attente' => ['label'=>'En attente', 'bg'=>'bg-yellow-50','text'=>'text-yellow-700'],
  'confirmee'  => ['label'=>'Confirmée',  'bg'=>'bg-blue-50',  'text'=>'text-blue-700'],
  'livree'     => ['label'=>'Livrée',     'bg'=>'bg-green-50', 'text'=>'text-green-700'],
  'annulee'    => ['label'=>'Annulée',    'bg'=>'bg-red-50',   'text'=>'text-red-700'],
];
$role_labels = [
  'livreur'       => ['label'=>'Livreur',       'bg'=>'bg-orange-50', 'text'=>'text-orange-700','icon'=>'fa-truck'],
  'investigateur' => ['label'=>'Investigateur', 'bg'=>'bg-purple-50', 'text'=>'text-purple-700','icon'=>'fa-magnifying-glass'],
  'superviseur'   => ['label'=>'Superviseur',   'bg'=>'bg-blue-50',   'text'=>'text-blue-700',  'icon'=>'fa-user-tie'],
  'commercial'    => ['label'=>'Commercial',    'bg'=>'bg-green-50',  'text'=>'text-green-700', 'icon'=>'fa-handshake'],
  'autre'         => ['label'=>'Autre',         'bg'=>'bg-gray-100',  'text'=>'text-gray-700',  'icon'=>'fa-user'],
];
$agents_actifs = $conn->query("SELECT id,nom,prenom,role FROM agents WHERE actif=1 ORDER BY nom");

// Data actualités & offres pour les onglets
$actus_result  = $conn->query("SELECT * FROM actualites ORDER BY created_at DESC");
$offres_result = $conn->query("SELECT * FROM offres_emploi ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin BRALICO</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .sidebar-link:hover { background: rgba(255,255,255,.08); }
        .sidebar-link.active { background: rgba(59,130,246,.25); border-left: 3px solid #3b82f6; }
        #sidebar-overlay { display: none; }
        #sidebar-overlay.open { display: block; }
        #sidebar.open { transform: translateX(0); }
        .stat-card { transition: transform .2s, box-shadow .2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,.15); }
        .table-row:hover { background: #f8fafc; }
        .tab-btn { padding: 8px 14px; border-radius: 8px; font-weight: 600; font-size: .875rem; cursor: pointer; border: none; background: transparent; color: #6b7280; transition: all .2s; white-space: nowrap; }
        .tab-btn.active { background: #2563eb; color: #fff; }
        .tab-btn:hover:not(.active) { background: #f3f4f6; color: #111; }
        .badge-unread { background: #ef4444; color: #fff; border-radius: 9999px; padding: 1px 7px; font-size: .7rem; font-weight: 700; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
        .modal-overlay.open { display: flex; }
        .modal-box { background: #fff; border-radius: 16px; width: 100%; max-width: 620px; max-height: 92vh; overflow-y: auto; box-shadow: 0 24px 60px rgba(0,0,0,.2); animation: mIn .2s ease; }
        .modal-box.wide { max-width: 720px; }
        @keyframes mIn { from{transform:translateY(20px);opacity:0} to{transform:translateY(0);opacity:1} }
        .fl { display: block; font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: 5px; }
        .fi { width: 100%; border: 1.5px solid #d1d5db; border-radius: 8px; padding: 9px 12px; font-size: .9rem; background: #f9fafb; box-sizing: border-box; transition: border-color .2s; font-family: inherit; }
        .fi:focus { border-color: #2563eb; outline: none; background: #fff; }
        .fg { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
        .fr { margin-bottom: 14px; }
        @media (max-width: 480px) { .fg { grid-template-columns: 1fr; } }
        .data-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; transition: box-shadow .15s; }
        .data-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.08); }
        .tabs-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; }
        .tabs-scroll::-webkit-scrollbar { display: none; }
        /* Preview image */
        #preview_actu_img, #preview_offre_img { max-height: 160px; border-radius: 10px; object-fit: cover; display: none; border: 2px solid #e5e7eb; }
        .actu-card-img { width: 100%; height: 140px; object-fit: cover; border-radius: 10px 10px 0 0; }
        .une-badge { background: #dc2626; color: #fff; font-size: 10px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; padding: 2px 8px; border-radius: 999px; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- ═══════════════════════ SIDEBAR OVERLAY (mobile) ═══════════════════════ -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-30 lg:hidden" onclick="toggleSidebar()"></div>

<!-- ═══════════════════════════════ SIDEBAR ════════════════════════════════ -->
<aside id="sidebar" class="w-64 bg-gray-900 text-white flex flex-col min-h-screen fixed top-0 left-0 z-40 transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
    <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-700">
        <div class="w-9 h-9 bg-red-600 rounded-lg flex items-center justify-center font-bold flex-shrink-0">
            <i class="fa-solid fa-building text-sm"></i>
        </div>
        <span class="text-lg font-bold">Admin BRALICO</span>
        <button onclick="toggleSidebar()" class="ml-auto lg:hidden text-gray-400 hover:text-white p-1">
            <i class="fa-solid fa-xmark text-lg"></i>
        </button>
    </div>

    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        <p class="text-xs text-gray-500 uppercase tracking-widest px-3 mb-2 mt-2">Principal</p>
        <a href="?tab=dashboard" class="sidebar-link <?= $activeTab==='dashboard'?'active':'' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-white font-medium">
            <i class="fa-solid fa-gauge-high w-5 text-blue-400"></i> Dashboard
        </a>
        <a href="?tab=agents" class="sidebar-link <?= $activeTab==='agents'?'active':'' ?> flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
            <span class="flex items-center gap-3"><i class="fa-solid fa-users-gear w-5 text-gray-500"></i> Agents</span>
            <span class="text-xs bg-gray-700 text-gray-300 px-2 py-0.5 rounded-full"><?= $total_agents ?></span>
        </a>
        <p class="text-xs text-gray-500 uppercase tracking-widest px-3 mb-2 mt-5">Gestion</p>
        <a href="?tab=contacts" class="sidebar-link <?= $activeTab==='contacts'?'active':'' ?> flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
            <span class="flex items-center gap-3"><i class="fa-solid fa-envelope w-5 text-gray-500"></i> Messages</span>
            <?php if($unread_contacts>0): ?><span class="badge-unread"><?= $unread_contacts ?></span><?php endif; ?>
        </a>
        <a href="?tab=commandes" class="sidebar-link <?= $activeTab==='commandes'?'active':'' ?> flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
            <span class="flex items-center gap-3"><i class="fa-solid fa-basket-shopping w-5 text-gray-500"></i> Commandes</span>
            <?php if($pending_commandes>0): ?><span class="badge-unread"><?= $pending_commandes ?></span><?php endif; ?>
        </a>
        <p class="text-xs text-gray-500 uppercase tracking-widest px-3 mb-2 mt-5">Contenu Site</p>
        <a href="?tab=actualites" class="sidebar-link <?= $activeTab==='actualites'?'active':'' ?> flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
            <span class="flex items-center gap-3"><i class="fa-solid fa-newspaper w-5 text-gray-500"></i> Actualités</span>
            <span class="text-xs bg-gray-700 text-gray-300 px-2 py-0.5 rounded-full"><?= $total_actus ?></span>
        </a>
        <a href="?tab=emploi" class="sidebar-link <?= $activeTab==='emploi'?'active':'' ?> flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
            <span class="flex items-center gap-3"><i class="fa-solid fa-briefcase w-5 text-gray-500"></i> Offres d'emploi</span>
            <span class="text-xs bg-gray-700 text-gray-300 px-2 py-0.5 rounded-full"><?= $total_offres ?></span>
        </a>
        <div class="pt-4 border-t border-gray-700 mt-4">
            <a href="/index.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
                <i class="fa-solid fa-globe w-5 text-gray-500"></i> Voir le site
            </a>
            <a href="news.php" target="_blank" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
                <i class="fa-solid fa-arrow-up-right-from-square w-5 text-gray-500"></i> Page Actualités
            </a>
        </div>
    </nav>

    <div class="px-4 py-4 border-t border-gray-700 flex items-center gap-3">
        <div class="w-8 h-8 rounded-full bg-red-600 flex items-center justify-center text-sm font-bold flex-shrink-0"><?= $adminInit ?></div>
        <div class="min-w-0">
            <p class="text-sm font-medium text-white truncate"><?= htmlspecialchars($adminName) ?></p>
            <p class="text-xs text-gray-400">Administrateur</p>
        </div>
        <a href="logout.php" class="ml-auto text-gray-500 hover:text-red-400 text-sm flex-shrink-0"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</aside>

<!-- ═══════════════════════════ MAIN WRAPPER ════════════════════════════════ -->
<div class="lg:ml-64 flex-1 flex flex-col min-h-screen">

    <!-- ── HEADER ── -->
    <header class="bg-white border-b border-gray-200 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30">
        <div class="flex items-center gap-3">
            <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100 transition-colors" aria-label="Menu">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
            <div class="hidden sm:flex items-center gap-2 text-sm text-gray-500">
                <a href="/index.php" class="hover:text-red-600">Site</a>
                <span>/</span>
                <span class="text-gray-800 font-medium">Dashboard</span>
            </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-4">
            <button class="relative text-gray-500 hover:text-gray-700 p-1">
                <i class="fa-regular fa-bell text-lg"></i>
                <?php $notif=$unread_contacts+$pending_commandes; if($notif>0): ?>
                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] rounded-full w-4 h-4 flex items-center justify-center"><?= $notif ?></span>
                <?php endif; ?>
            </button>
            <div class="flex items-center gap-2 text-sm font-medium text-gray-700">
                <div class="w-8 h-8 rounded-full bg-red-600 flex items-center justify-center text-white font-bold text-xs flex-shrink-0"><?= $adminInit ?></div>
                <span class="hidden sm:inline"><?= htmlspecialchars($adminName) ?></span>
            </div>
            <a href="logout.php" class="text-xs text-red-500 hover:text-red-700 flex items-center gap-1 font-medium">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="hidden sm:inline">Déconnexion</span>
            </a>
        </div>
    </header>

    <!-- ── MAIN CONTENT ── -->
    <main class="flex-1 p-4 sm:p-6">

        <!-- ── TABS ── -->
        <div class="tabs-scroll mb-6">
            <div class="flex items-center gap-1 bg-white border border-gray-200 rounded-xl p-1.5 w-fit min-w-full sm:min-w-0">
                <a href="?tab=dashboard"><button class="tab-btn <?= $activeTab==='dashboard'?'active':'' ?>"><i class="fa-solid fa-gauge-high mr-1"></i><span class="hidden sm:inline">Vue d'ensemble</span><span class="sm:hidden">Accueil</span></button></a>
                <a href="?tab=agents"><button class="tab-btn <?= $activeTab==='agents'?'active':'' ?>"><i class="fa-solid fa-users-gear mr-1"></i> Agents</button></a>
                <a href="?tab=contacts"><button class="tab-btn <?= $activeTab==='contacts'?'active':'' ?>"><i class="fa-solid fa-envelope mr-1"></i><span class="hidden sm:inline">Messages</span><span class="sm:hidden">Msgs</span><?php if($unread_contacts>0): ?><span class="badge-unread ml-1"><?= $unread_contacts ?></span><?php endif; ?></button></a>
                <a href="?tab=commandes"><button class="tab-btn <?= $activeTab==='commandes'?'active':'' ?>"><i class="fa-solid fa-basket-shopping mr-1"></i><span class="hidden sm:inline">Commandes</span><span class="sm:hidden">Cmds</span><?php if($pending_commandes>0): ?><span class="badge-unread ml-1"><?= $pending_commandes ?></span><?php endif; ?></button></a>
                <a href="?tab=actualites"><button class="tab-btn <?= $activeTab==='actualites'?'active':'' ?>"><i class="fa-solid fa-newspaper mr-1"></i><span class="hidden sm:inline">Actualités</span><span class="sm:hidden">News</span></button></a>
                <a href="?tab=emploi"><button class="tab-btn <?= $activeTab==='emploi'?'active':'' ?>"><i class="fa-solid fa-briefcase mr-1"></i><span class="hidden sm:inline">Emplois</span><span class="sm:hidden">Jobs</span></button></a>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($form_success): ?>
        <div class="mb-5 flex items-start gap-3 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm">
            <i class="fa-solid fa-circle-check mt-0.5 flex-shrink-0"></i>
            <span><?= htmlspecialchars($form_success) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($form_error): ?>
        <div class="mb-5 flex items-start gap-3 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <i class="fa-solid fa-circle-exclamation mt-0.5 flex-shrink-0"></i>
            <span><?= htmlspecialchars($form_error) ?></span>
        </div>
        <?php endif; ?>


        <?php /* ═══════════════════════ DASHBOARD ═══════════════════════ */ if ($activeTab==='dashboard'): ?>

        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 mb-5">Vue d'ensemble</h1>

        <!-- Stat cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-6 sm:mb-8">
            <a href="?tab=agents" class="stat-card bg-blue-500 text-white rounded-xl p-4 sm:p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-2xl sm:text-3xl font-bold"><?= $total_agents ?></p><p class="text-xs sm:text-sm mt-1 text-blue-100">Agents</p></div>
                <div class="opacity-30 text-3xl sm:text-5xl"><i class="fa-solid fa-users-gear"></i></div>
            </a>
            <a href="?tab=contacts" class="stat-card bg-indigo-500 text-white rounded-xl p-4 sm:p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-2xl sm:text-3xl font-bold"><?= $total_contacts ?></p><p class="text-xs sm:text-sm mt-1 text-indigo-100">Messages</p><?php if($unread_contacts>0): ?><p class="text-xs text-indigo-200 mt-1"><?= $unread_contacts ?> non lus</p><?php endif; ?></div>
                <div class="opacity-30 text-3xl sm:text-5xl"><i class="fa-solid fa-envelope"></i></div>
            </a>
            <a href="?tab=commandes" class="stat-card bg-orange-500 text-white rounded-xl p-4 sm:p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-2xl sm:text-3xl font-bold"><?= $total_commandes ?></p><p class="text-xs sm:text-sm mt-1 text-orange-100">Commandes</p><?php if($pending_commandes>0): ?><p class="text-xs text-orange-200 mt-1"><?= $pending_commandes ?> en attente</p><?php endif; ?></div>
                <div class="opacity-30 text-3xl sm:text-5xl"><i class="fa-solid fa-basket-shopping"></i></div>
            </a>
            <div class="stat-card bg-emerald-600 text-white rounded-xl p-4 sm:p-5 flex items-center justify-between shadow-md">
                <?php $livrees=$conn->query("SELECT COUNT(*) as t FROM commandes WHERE statut='livree'")->fetch_assoc()['t']??0; ?>
                <div><p class="text-2xl sm:text-3xl font-bold"><?= $livrees ?></p><p class="text-xs sm:text-sm mt-1 text-emerald-100">Livrées</p></div>
                <div class="opacity-30 text-3xl sm:text-5xl"><i class="fa-solid fa-truck-ramp-box"></i></div>
            </div>
        </div>

        <!-- Contenu site stats -->
        <div class="grid grid-cols-2 gap-3 sm:gap-5 mb-6">
            <a href="?tab=actualites" class="stat-card bg-rose-600 text-white rounded-xl p-4 sm:p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-2xl sm:text-3xl font-bold"><?= $total_actus ?></p><p class="text-xs sm:text-sm mt-1 text-rose-100">Actualités</p></div>
                <div class="opacity-30 text-3xl sm:text-5xl"><i class="fa-solid fa-newspaper"></i></div>
            </a>
            <a href="?tab=emploi" class="stat-card bg-violet-600 text-white rounded-xl p-4 sm:p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-2xl sm:text-3xl font-bold"><?= $total_offres ?></p><p class="text-xs sm:text-sm mt-1 text-violet-100">Offres d'emploi</p></div>
                <div class="opacity-30 text-3xl sm:text-5xl"><i class="fa-solid fa-briefcase"></i></div>
            </a>
        </div>

        <!-- Derniers agents & commandes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center justify-between px-4 sm:px-6 py-4 border-b border-gray-100">
                    <h2 class="text-sm sm:text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-users-gear text-blue-500"></i> Derniers agents</h2>
                    <a href="?tab=agents" class="text-xs text-blue-600 hover:underline whitespace-nowrap">Tout voir</a>
                </div>
                <div class="divide-y divide-gray-50">
                <?php $la=$conn->query("SELECT * FROM agents ORDER BY created_at DESC LIMIT 5"); while($ag=$la->fetch_assoc()): $rl=$role_labels[$ag['role']]??$role_labels['autre']; ?>
                <div class="px-4 sm:px-6 py-3 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full <?= $rl['bg'] ?> <?= $rl['text'] ?> flex items-center justify-center font-bold text-xs flex-shrink-0"><?= strtoupper(substr($ag['prenom'],0,1).substr($ag['nom'],0,1)) ?></div>
                    <div class="flex-1 min-w-0"><p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($ag['prenom'].' '.$ag['nom']) ?></p><p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($ag['email']) ?></p></div>
                    <span class="<?= $rl['bg'] ?> <?= $rl['text'] ?> text-xs font-medium px-2 py-1 rounded-full whitespace-nowrap flex-shrink-0"><i class="fa-solid <?= $rl['icon'] ?> mr-1 hidden sm:inline"></i><?= $rl['label'] ?></span>
                </div>
                <?php endwhile; if($total_agents==0): ?><div class="px-6 py-8 text-center text-gray-400 text-sm">Aucun agent</div><?php endif; ?>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center justify-between px-4 sm:px-6 py-4 border-b border-gray-100">
                    <h2 class="text-sm sm:text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-basket-shopping text-orange-500"></i> Dernières commandes</h2>
                    <a href="?tab=commandes" class="text-xs text-blue-600 hover:underline whitespace-nowrap">Tout voir</a>
                </div>
                <div class="divide-y divide-gray-50">
                <?php $lo=$conn->query("SELECT * FROM commandes ORDER BY created_at DESC LIMIT 5"); while($o=$lo->fetch_assoc()): $sl=$statut_labels[$o['statut']]??$statut_labels['en_attente']; ?>
                <div class="px-4 sm:px-6 py-3 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-xs flex-shrink-0"><?= strtoupper(substr($o['client_nom'],0,1)) ?></div>
                    <div class="flex-1 min-w-0"><p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($o['client_nom']) ?></p><p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($o['marque']) ?> — <?= $o['quantite'] ?> u.</p></div>
                    <span class="<?= $sl['bg'] ?> <?= $sl['text'] ?> text-xs font-medium px-2 py-1 rounded-full whitespace-nowrap flex-shrink-0"><?= $sl['label'] ?></span>
                </div>
                <?php endwhile; if($total_commandes==0): ?><div class="px-6 py-8 text-center text-gray-400 text-sm">Aucune commande</div><?php endif; ?>
                </div>
            </div>
        </div>


        <?php /* ═════════════════════ ACTUALITÉS ═════════════════════ */ elseif ($activeTab==='actualites'): ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Gestion des Actualités</h1>
                <p class="text-sm text-gray-500 mt-0.5">Les articles publiés ici apparaissent sur la page <strong>news.php</strong> du site.</p>
            </div>
            <button onclick="document.getElementById('modalActu').classList.add('open')"
                    class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl flex items-center gap-2 transition-colors shadow-sm self-start sm:self-auto">
                <i class="fa-solid fa-plus"></i> Nouvelle actualité
            </button>
        </div>

        <!-- Info banner -->
        <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 mb-6 text-sm text-amber-800">
            <i class="fa-solid fa-circle-info text-amber-500 mt-0.5 flex-shrink-0"></i>
            <span>L'article marqué <strong>À la une</strong> s'affiche en grand format en haut de la page actualités. Un seul article peut être à la une à la fois.</span>
        </div>

        <?php if($total_actus === 0): ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <i class="fa-solid fa-newspaper text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500 font-medium">Aucune actualité publiée</p>
            <p class="text-sm text-gray-400 mt-1">Cliquez sur "Nouvelle actualité" pour commencer.</p>
        </div>
        <?php else: ?>

        <!-- Articles grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php $actus_result->data_seek(0); while($a = $actus_result->fetch_assoc()): ?>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition-shadow">
            <?php if($a['image_url']): ?>
            <div class="relative">
                <img src="<?= htmlspecialchars($a['image_url']) ?>" alt="<?= htmlspecialchars($a['titre']) ?>" class="actu-card-img">
                <div class="absolute top-2.5 left-2.5 flex gap-1.5">
                    <span class="bg-red-600 text-white text-[10px] font-bold uppercase tracking-wide px-2.5 py-1 rounded-full"><?= htmlspecialchars($a['categorie']) ?></span>
                    <?php if($a['une']): ?><span class="une-badge">⭐ À la une</span><?php endif; ?>
                </div>
                <?php if(!$a['publie']): ?><div class="absolute top-2.5 right-2.5 bg-gray-800/70 text-white text-[10px] font-bold uppercase px-2.5 py-1 rounded-full">Masqué</div><?php endif; ?>
            </div>
            <?php else: ?>
            <div class="h-[80px] bg-gradient-to-r from-red-600 to-red-800 flex items-center justify-center relative">
                <i class="fa-solid fa-newspaper text-white/30 text-4xl"></i>
                <div class="absolute top-2.5 left-2.5 flex gap-1.5">
                    <span class="bg-white/20 text-white text-[10px] font-bold uppercase tracking-wide px-2.5 py-1 rounded-full"><?= htmlspecialchars($a['categorie']) ?></span>
                    <?php if($a['une']): ?><span class="une-badge">⭐ À la une</span><?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="p-5 flex-1 flex flex-col">
                <p class="text-[11px] text-gray-400 mb-1.5"><?= date('d/m/Y à H:i', strtotime($a['created_at'])) ?></p>
                <h3 class="font-bold text-[15px] text-gray-900 leading-snug mb-2 flex-1"><?= htmlspecialchars($a['titre']) ?></h3>
                <p class="text-sm text-gray-500 leading-relaxed line-clamp-2"><?= htmlspecialchars(mb_substr($a['contenu'], 0, 120)) ?>…</p>
                <!-- Actions -->
                <div class="flex items-center gap-2 mt-4 pt-3 border-t border-gray-100">
                    <a href="?tab=actualites&toggle_actu=<?= $a['id'] ?>"
                       class="flex-1 text-center text-xs font-semibold py-1.5 rounded-lg border transition-colors <?= $a['publie'] ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100' ?>">
                       <?= $a['publie'] ? '<i class="fa-solid fa-eye-slash mr-1"></i>Masquer' : '<i class="fa-solid fa-eye mr-1"></i>Publier' ?>
                    </a>
                    <a href="?tab=actualites&del_actu=<?= $a['id'] ?>"
                       onclick="return confirm('Supprimer cette actualité ?')"
                       class="flex-1 text-center text-xs font-semibold py-1.5 rounded-lg border border-red-200 text-red-600 bg-red-50 hover:bg-red-100 transition-colors">
                        <i class="fa-solid fa-trash-can mr-1"></i>Supprimer
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>


        <?php /* ══════════════════════ EMPLOI ══════════════════════ */ elseif ($activeTab==='emploi'): ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Offres d'emploi</h1>
                <p class="text-sm text-gray-500 mt-0.5">Les offres publiées ici apparaissent dans la section <strong>Carrières</strong> de la page news.php.</p>
            </div>
            <button onclick="document.getElementById('modalOffre').classList.add('open')"
                    class="bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl flex items-center gap-2 transition-colors shadow-sm self-start sm:self-auto">
                <i class="fa-solid fa-plus"></i> Nouvelle offre
            </button>
        </div>

        <?php if($total_offres === 0): ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <i class="fa-solid fa-briefcase text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500 font-medium">Aucune offre d'emploi publiée</p>
            <p class="text-sm text-gray-400 mt-1">Cliquez sur "Nouvelle offre" pour commencer.</p>
        </div>
        <?php else: ?>

        <div class="flex flex-col gap-4">
        <?php $offres_result->data_seek(0); while($o = $offres_result->fetch_assoc()):
            $tags = array_filter(array_map('trim', explode('|', $o['profil'] ?? '')));
        ?>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6 flex flex-col sm:flex-row gap-5 items-start hover:shadow-md transition-shadow">
            <?php if($o['image_url']): ?>
            <img src="<?= htmlspecialchars($o['image_url']) ?>" alt="<?= htmlspecialchars($o['titre']) ?>" class="w-20 h-20 object-cover rounded-xl flex-shrink-0 border border-gray-100">
            <?php else: ?>
            <div class="w-20 h-20 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-briefcase text-violet-500 text-2xl"></i>
            </div>
            <?php endif; ?>
            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div>
                        <h3 class="font-bold text-[17px] text-gray-900"><?= htmlspecialchars($o['titre']) ?></h3>
                        <div class="flex gap-2 flex-wrap mt-2">
                            <span class="text-[12px] px-3 py-1 rounded-full bg-red-50 text-red-700 font-medium"><?= htmlspecialchars($o['ville']) ?></span>
                            <span class="text-[12px] px-3 py-1 rounded-full bg-gray-100 text-gray-600 font-medium"><?= htmlspecialchars($o['departement']) ?></span>
                            <?php foreach($tags as $tag): ?>
                            <span class="text-[12px] px-3 py-1 rounded-full bg-gray-100 text-gray-600 font-medium"><?= htmlspecialchars($tag) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <div class="text-[11px] uppercase tracking-wide text-gray-400 font-medium">Date limite</div>
                        <div class="font-bold text-[15px] text-gray-800"><?= htmlspecialchars($o['date_limite']) ?></div>
                    </div>
                </div>
                <div class="flex items-center gap-2 mt-4 pt-3 border-t border-gray-100">
                    <?php if(!$o['publie']): ?>
                    <span class="text-xs bg-gray-100 text-gray-500 px-3 py-1 rounded-full font-medium"><i class="fa-solid fa-eye-slash mr-1"></i>Masqué</span>
                    <?php else: ?>
                    <span class="text-xs bg-green-50 text-green-700 px-3 py-1 rounded-full font-medium"><i class="fa-solid fa-circle-check mr-1"></i>Publié</span>
                    <?php endif; ?>
                    <p class="text-xs text-gray-400 ml-1">Ajouté le <?= date('d/m/Y', strtotime($o['created_at'])) ?></p>
                    <div class="ml-auto flex gap-2">
                        <a href="?tab=emploi&toggle_offre=<?= $o['id'] ?>"
                           class="text-xs font-semibold py-1.5 px-3 rounded-lg border transition-colors <?= $o['publie'] ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100' ?>">
                           <?= $o['publie'] ? '<i class="fa-solid fa-eye-slash mr-1"></i>Masquer' : '<i class="fa-solid fa-eye mr-1"></i>Publier' ?>
                        </a>
                        <a href="?tab=emploi&del_offre=<?= $o['id'] ?>"
                           onclick="return confirm('Supprimer cette offre ?')"
                           class="text-xs font-semibold py-1.5 px-3 rounded-lg border border-red-200 text-red-600 bg-red-50 hover:bg-red-100 transition-colors">
                            <i class="fa-solid fa-trash-can mr-1"></i>Supprimer
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>


        <?php /* ═════════════════════════ AGENTS ═════════════════════════ */ elseif ($activeTab==='agents'): ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Gestion des Agents</h1>
                <p class="text-sm text-gray-500 mt-0.5"><?= $total_agents ?> agent<?= $total_agents>1?'s':'' ?> enregistré<?= $total_agents>1?'s':'' ?></p>
            </div>
            <button onclick="document.getElementById('modalAgent').classList.add('open')"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl flex items-center gap-2 transition-colors shadow-sm self-start sm:self-auto">
                <i class="fa-solid fa-user-plus"></i> Nouvel agent
            </button>
        </div>

        <?php if($total_agents === 0): ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <i class="fa-solid fa-users-gear text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500 font-medium">Aucun agent enregistré</p>
            <p class="text-sm text-gray-400 mt-1">Cliquez sur "Nouvel agent" pour en créer un.</p>
        </div>
        <?php else: ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php $agents_result->data_seek(0); while($ag = $agents_result->fetch_assoc()):
            $rl = $role_labels[$ag['role']] ?? $role_labels['autre'];
        ?>
        <div class="data-card flex flex-col gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full <?= $rl['bg'] ?> <?= $rl['text'] ?> flex items-center justify-center font-bold text-base flex-shrink-0">
                    <?= strtoupper(substr($ag['prenom'],0,1).substr($ag['nom'],0,1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-gray-800 truncate"><?= htmlspecialchars($ag['prenom'].' '.$ag['nom']) ?></p>
                    <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($ag['email']) ?></p>
                </div>
                <span class="<?= $ag['actif'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?> text-[10px] font-bold uppercase px-2 py-0.5 rounded-full flex-shrink-0">
                    <?= $ag['actif'] ? 'Actif' : 'Inactif' ?>
                </span>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="<?= $rl['bg'] ?> <?= $rl['text'] ?> px-2.5 py-1 rounded-full font-medium">
                    <i class="fa-solid <?= $rl['icon'] ?> mr-1"></i><?= $rl['label'] ?>
                </span>
                <?php if($ag['ville']): ?>
                <span class="bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full font-medium">
                    <i class="fa-solid fa-location-dot mr-1"></i><?= htmlspecialchars($ag['ville']) ?>
                </span>
                <?php endif; ?>
                <?php if($ag['zone_livraison']): ?>
                <span class="bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full font-medium truncate max-w-[140px]"><?= htmlspecialchars($ag['zone_livraison']) ?></span>
                <?php endif; ?>
            </div>
            <?php if($ag['telephone']): ?>
            <p class="text-xs text-gray-500"><i class="fa-solid fa-phone mr-1"></i><?= htmlspecialchars($ag['telephone']) ?></p>
            <?php endif; ?>
            <?php if($ag['notes']): ?>
            <p class="text-xs text-gray-400 italic line-clamp-2"><?= htmlspecialchars($ag['notes']) ?></p>
            <?php endif; ?>
            <div class="flex gap-2 pt-2 border-t border-gray-100 mt-auto">
                <a href="?tab=agents&toggle_agent=<?= $ag['id'] ?>"
                   class="flex-1 text-center text-xs font-semibold py-1.5 rounded-lg border transition-colors <?= $ag['actif'] ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100' ?>">
                   <?= $ag['actif'] ? '<i class="fa-solid fa-ban mr-1"></i>Désactiver' : '<i class="fa-solid fa-circle-check mr-1"></i>Activer' ?>
                </a>
                <a href="?tab=agents&del_agent=<?= $ag['id'] ?>"
                   onclick="return confirm('Supprimer cet agent définitivement ?')"
                   class="flex-1 text-center text-xs font-semibold py-1.5 rounded-lg border border-red-200 text-red-600 bg-red-50 hover:bg-red-100 transition-colors">
                    <i class="fa-solid fa-trash-can mr-1"></i>Supprimer
                </a>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>


        <?php /* ═════════════════════════ CONTACTS ═════════════════════════ */ elseif ($activeTab==='contacts'): ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Messages reçus</h1>
                <p class="text-sm text-gray-500 mt-0.5"><?= $total_contacts ?> message<?= $total_contacts>1?'s':'' ?> — <?= $unread_contacts ?> non lu<?= $unread_contacts>1?'s':'' ?></p>
            </div>
        </div>

        <?php if($total_contacts === 0): ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <i class="fa-solid fa-envelope-open text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500 font-medium">Aucun message reçu</p>
        </div>
        <?php else: ?>

        <div class="flex flex-col gap-3">
        <?php $contacts_result->data_seek(0); while($c = $contacts_result->fetch_assoc()): ?>
        <div class="bg-white rounded-xl border <?= !$c['lu'] ? 'border-blue-300 shadow-sm' : 'border-gray-200' ?> p-4 sm:p-5 flex flex-col sm:flex-row gap-4">
            <div class="flex items-start gap-3 flex-1 min-w-0">
                <div class="w-10 h-10 rounded-full <?= !$c['lu'] ? 'bg-blue-600' : 'bg-gray-300' ?> text-white flex items-center justify-center font-bold text-sm flex-shrink-0">
                    <?= strtoupper(substr($c['nom'] ?? 'X', 0, 1)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <p class="font-bold text-gray-800 text-sm"><?= htmlspecialchars($c['nom'] ?? '') ?></p>
                        <?php if(!$c['lu']): ?><span class="text-[10px] bg-blue-100 text-blue-700 font-bold px-2 py-0.5 rounded-full uppercase">Nouveau</span><?php endif; ?>
                    </div>
                    <?php if(!empty($c['email'])): ?>
                    <p class="text-xs text-gray-500 mb-1"><i class="fa-solid fa-envelope mr-1"></i><?= htmlspecialchars($c['email']) ?></p>
                    <?php endif; ?>
                    <?php if(!empty($c['telephone'])): ?>
                    <p class="text-xs text-gray-500 mb-2"><i class="fa-solid fa-phone mr-1"></i><?= htmlspecialchars($c['telephone']) ?></p>
                    <?php endif; ?>
                    <?php if(!empty($c['sujet'])): ?>
                    <p class="text-xs font-semibold text-gray-700 mb-1"><?= htmlspecialchars($c['sujet']) ?></p>
                    <?php endif; ?>
                    <p class="text-sm text-gray-600 leading-relaxed"><?= nl2br(htmlspecialchars($c['message'] ?? '')) ?></p>
                    <p class="text-xs text-gray-400 mt-2"><?= date('d/m/Y à H:i', strtotime($c['created_at'])) ?></p>
                </div>
            </div>
            <?php if(!$c['lu']): ?>
            <div class="flex sm:flex-col justify-end flex-shrink-0">
                <a href="?mark_read=<?= $c['id'] ?>"
                   class="text-xs font-semibold py-1.5 px-3 rounded-lg border border-green-300 text-green-700 bg-green-50 hover:bg-green-100 transition-colors whitespace-nowrap">
                    <i class="fa-solid fa-check mr-1"></i>Marquer lu
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>


        <?php /* ═════════════════════════ COMMANDES ═════════════════════════ */ elseif ($activeTab==='commandes'): ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Commandes</h1>
                <p class="text-sm text-gray-500 mt-0.5"><?= $total_commandes ?> commande<?= $total_commandes>1?'s':'' ?> — <?= $pending_commandes ?> en attente</p>
            </div>
        </div>

        <?php if($total_commandes === 0): ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <i class="fa-solid fa-basket-shopping text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500 font-medium">Aucune commande reçue</p>
        </div>
        <?php else: ?>

        <div class="flex flex-col gap-4">
        <?php $commandes_result->data_seek(0); while($o = $commandes_result->fetch_assoc()):
            $sl = $statut_labels[$o['statut']] ?? $statut_labels['en_attente'];
        ?>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6 hover:shadow-md transition-shadow">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <!-- Info client -->
                <div class="flex items-start gap-3 flex-1 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-sm flex-shrink-0">
                        <?= strtoupper(substr($o['client_nom'] ?? 'C', 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="font-bold text-gray-800"><?= htmlspecialchars($o['client_nom']) ?></p>
                            <span class="text-xs text-gray-400">#<?= $o['id'] ?></span>
                            <span class="<?= $sl['bg'] ?> <?= $sl['text'] ?> text-xs font-semibold px-2.5 py-0.5 rounded-full"><?= $sl['label'] ?></span>
                        </div>
                        <p class="text-xs text-gray-500"><i class="fa-solid fa-phone mr-1"></i><?= htmlspecialchars($o['client_telephone']) ?></p>
                        <?php if(!empty($o['client_email'])): ?>
                        <p class="text-xs text-gray-500"><i class="fa-solid fa-envelope mr-1"></i><?= htmlspecialchars($o['client_email']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Détails produit -->
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($o['marque']) ?></p>
                    <p class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($o['categorie'] ?? '') ?> — <?= $o['quantite'] ?> u. / <?= $o['nb_casiers'] ?> casier(s)</p>
                    <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-location-dot mr-1"></i><?= htmlspecialchars($o['adresse_livraison']) ?>, <?= htmlspecialchars($o['ville_livraison']) ?></p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        <?= $o['mode_paiement'] === 'avant_livraison' ? '💳 Avant livraison' : '🚚 Après livraison' ?>
                    </p>
                    <?php if(!empty($o['notes'])): ?>
                    <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-2 py-1 mt-1.5 line-clamp-2"><i class="fa-solid fa-note-sticky mr-1"></i><?= htmlspecialchars($o['notes']) ?></p>
                    <?php endif; ?>
                    <p class="text-xs text-gray-400 mt-1.5"><?= date('d/m/Y à H:i', strtotime($o['created_at'])) ?></p>
                </div>
            </div>

            <!-- Actions statut + dispatch -->
            <div class="mt-4 pt-3 border-t border-gray-100 flex flex-col sm:flex-row gap-3 items-start sm:items-center">
                <!-- Changer statut -->
                <div class="flex gap-1.5 flex-wrap">
                    <?php foreach($statut_labels as $sk => $sv): ?>
                    <?php if($sk !== $o['statut']): ?>
                    <a href="?tab=commandes&statut_cmd=<?= $sk ?>&cmd_id=<?= $o['id'] ?>"
                       class="text-xs font-semibold py-1.5 px-3 rounded-lg border transition-colors <?= $sv['bg'] ?> <?= $sv['text'] ?> border-gray-200 hover:opacity-80">
                        <?= $sv['label'] ?>
                    </a>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Dispatch agent -->
                <?php $agents_actifs->data_seek(0); $has_agents = ($agents_actifs->num_rows > 0); ?>
                <?php if($has_agents): ?>
                <form method="POST" class="flex gap-2 items-center flex-wrap ml-auto">
                    <input type="hidden" name="action" value="dispatch_commande">
                    <input type="hidden" name="commande_id" value="<?= $o['id'] ?>">
                    <select name="agent_id" class="text-xs border border-gray-300 rounded-lg px-2 py-1.5 bg-white" required>
                        <option value="">— Assigner un agent —</option>
                        <?php $agents_actifs->data_seek(0); while($ag2 = $agents_actifs->fetch_assoc()): ?>
                        <option value="<?= $ag2['id'] ?>" <?= ($o['agent_id'] ?? 0) == $ag2['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ag2['prenom'].' '.$ag2['nom']) ?> (<?= $role_labels[$ag2['role']]['label'] ?? $ag2['role'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" class="text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                        <i class="fa-solid fa-paper-plane"></i> Envoyer
                    </button>
                </form>
                <?php else: ?>
                <p class="text-xs text-gray-400 ml-auto italic">Aucun agent actif disponible</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>

    </main>

    <footer class="text-center text-xs text-gray-400 py-4 border-t border-gray-200 bg-white">
        &copy; <?= date('Y') ?> Admin BRALICO — Connecté en tant que <?= htmlspecialchars($adminName) ?>
    </footer>
</div>


<!-- ═══════════════════════ MODAL CRÉER AGENT ═══════════════════════ -->
<div class="modal-overlay" id="modalAgent">
  <div class="modal-box w-full">
    <div class="flex items-center justify-between px-4 sm:px-6 py-4 border-b border-gray-100">
        <div>
            <h3 class="text-sm sm:text-base font-bold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-user-plus text-blue-500"></i> Créer un agent</h3>
            <p class="text-xs text-gray-500 mt-0.5">L'agent recevra les commandes sur son adresse email</p>
        </div>
        <button onclick="document.getElementById('modalAgent').classList.remove('open')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 flex-shrink-0">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="creer_agent">
      <div class="px-4 sm:px-6 py-5">
        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">Identité</p>
        <div class="fg">
          <div><label class="fl">Prénom <span class="text-red-500">*</span></label><input type="text" name="prenom" placeholder="Joseph" class="fi" required></div>
          <div><label class="fl">Nom <span class="text-red-500">*</span></label><input type="text" name="nom" placeholder="Ombessa" class="fi" required></div>
        </div>
        <div class="fg">
          <div><label class="fl">Âge</label><input type="number" name="age" placeholder="28" min="18" max="70" class="fi"></div>
          <div><label class="fl">Téléphone</label><input type="tel" name="telephone" placeholder="+242 06 000 00 00" class="fi"></div>
        </div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 mt-4">Compte & Rôle</p>
        <div class="fr"><label class="fl">Adresse email <span class="text-red-500">*</span></label><input type="email" name="email" placeholder="agent@exemple.com" class="fi" required><p class="text-xs text-gray-400 mt-1.5">📧 Les commandes seront envoyées à cette adresse</p></div>
        <div class="fr"><label class="fl">Rôle <span class="text-red-500">*</span></label><select name="role" class="fi" required><option value="">Sélectionner un rôle</option><option value="livreur">🚚 Livreur</option><option value="investigateur">🔍 Investigateur</option><option value="superviseur">👔 Superviseur</option><option value="commercial">🤝 Commercial</option><option value="autre">👤 Autre</option></select></div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 mt-4">Zone d'intervention</p>
        <div class="fg">
          <div><label class="fl">Ville</label><select name="ville" class="fi"><option value="">Sélectionner</option><option value="Brazzaville">Brazzaville</option><option value="Pointe-Noire">Pointe-Noire</option><option value="Dolisie">Dolisie</option><option value="Autre">Autre</option></select></div>
          <div><label class="fl">Quartier / Zone</label><input type="text" name="zone" placeholder="Ex: Poto-Poto, Moungali..." class="fi"></div>
        </div>
        <div class="fr mt-2"><label class="fl">Notes</label><textarea name="notes" rows="2" class="fi" style="resize:vertical"></textarea></div>
      </div>
      <div class="flex items-center justify-between px-4 sm:px-6 py-4 border-t border-gray-100 gap-3">
        <button type="button" onclick="document.getElementById('modalAgent').classList.remove('open')" class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 transition-colors">Annuler</button>
        <button type="submit" class="px-5 py-2 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 transition-colors flex items-center gap-2"><i class="fa-solid fa-user-plus"></i> Créer l'agent</button>
      </div>
    </form>
  </div>
</div>


<!-- ═══════════════════════ MODAL NOUVELLE ACTUALITÉ ═══════════════════════ -->
<div class="modal-overlay" id="modalActu">
  <div class="modal-box wide w-full">
    <div class="flex items-center justify-between px-5 sm:px-7 py-4 border-b border-gray-100 sticky top-0 bg-white z-10 rounded-t-2xl">
        <div>
            <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                <span class="w-7 h-7 bg-red-100 rounded-lg flex items-center justify-center"><i class="fa-solid fa-newspaper text-red-600 text-sm"></i></span>
                Nouvelle actualité
            </h3>
            <p class="text-xs text-gray-400 mt-0.5">Cet article sera visible sur la page Actualités du site</p>
        </div>
        <button onclick="document.getElementById('modalActu').classList.remove('open')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 flex-shrink-0">✕</button>
    </div>
    <form method="POST" id="formActu" enctype="multipart/form-data">
      <input type="hidden" name="action" value="publier_actu">
      <div class="px-5 sm:px-7 py-6 space-y-5">

        <!-- Titre -->
        <div class="fr">
            <label class="fl">Titre de l'article <span class="text-red-500">*</span></label>
            <input type="text" name="titre" placeholder="Ex : Lancement de notre nouvelle gamme Gin & Tonic Premium" class="fi" required>
        </div>

        <!-- Catégorie + À la une -->
        <div class="flex gap-4 flex-wrap">
            <div class="flex-1 min-w-[160px]">
                <label class="fl">Catégorie</label>
                <select name="categorie" class="fi">
                    <option value="Nouveau produit">🆕 Nouveau produit</option>
                    <option value="Entreprise" selected>🏢 Entreprise</option>
                    <option value="RSE">🌿 RSE</option>
                    <option value="Événement">🎉 Événement</option>
                    <option value="Produit">🍺 Produit</option>
                </select>
            </div>
            <div class="flex items-end pb-0.5">
                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <div class="relative">
                        <input type="checkbox" name="une" id="chkUne" class="sr-only peer">
                        <div class="w-10 h-5 bg-gray-200 rounded-full peer-checked:bg-red-600 transition-colors"></div>
                        <div class="absolute left-0.5 top-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform peer-checked:translate-x-5"></div>
                    </div>
                    <span class="text-sm font-semibold text-gray-700">⭐ Mettre à la une</span>
                </label>
            </div>
        </div>

        <!-- Image : URL ou fichier local -->
        <div class="fr">
            <label class="fl">Image de l'article</label>
            <!-- Onglets de sélection -->
            <div class="flex gap-1 mb-2.5">
                <button type="button" id="btnActuTabUrl" onclick="switchActuTab('url')"
                    class="tab-img-btn active px-3 py-1.5 text-xs font-semibold rounded-lg border border-red-200 bg-red-50 text-red-700 transition-colors">
                    🔗 URL
                </button>
                <button type="button" id="btnActuTabFile" onclick="switchActuTab('file')"
                    class="tab-img-btn px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 transition-colors">
                    📁 Depuis l'appareil
                </button>
            </div>
            <!-- Champ URL -->
            <div id="actu_url_panel">
                <input type="url" name="image_url" id="inputActuImg" placeholder="https://bralico-congo.com/wp-content/uploads/…" class="fi" oninput="previewImg(this,'preview_actu_img')">
                <p class="text-xs text-gray-400 mt-1.5">💡 Collez l'URL directe d'une image (JPG, PNG, WebP). Recommandé : 1024×576 px.</p>
            </div>
            <!-- Champ fichier local -->
            <div id="actu_file_panel" class="hidden">
                <label class="flex items-center justify-center gap-2 w-full border-2 border-dashed border-gray-300 rounded-xl py-4 px-3 cursor-pointer hover:border-red-400 hover:bg-red-50 transition-colors text-sm text-gray-500" for="inputActuFile">
                    <i class="fa-solid fa-cloud-arrow-up text-red-400 text-lg"></i>
                    <span id="actu_file_label">Cliquez pour choisir une image</span>
                </label>
                <input type="file" name="image_file" id="inputActuFile" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" onchange="previewLocalImg(this,'preview_actu_img','actu_file_label')">
                <p class="text-xs text-gray-400 mt-1.5">💡 JPG, PNG, WebP ou GIF — max 5 Mo. L'image sera stockée sur le serveur.</p>
            </div>
            <!-- Aperçu commun -->
            <div class="mt-2.5">
                <img id="preview_actu_img" src="" alt="Aperçu" style="display:none;max-height:160px;border-radius:10px;object-fit:cover;">
            </div>
        </div>

        <!-- Contenu -->
        <div class="fr">
            <label class="fl">Contenu de l'article <span class="text-red-500">*</span></label>
            <textarea name="contenu" rows="6" placeholder="Rédigez ici le contenu complet de votre article…" class="fi" style="resize:vertical" required></textarea>
        </div>

      </div>
      <div class="flex items-center justify-between px-5 sm:px-7 py-4 border-t border-gray-100 gap-3 bg-gray-50 rounded-b-2xl">
        <button type="button" onclick="document.getElementById('modalActu').classList.remove('open')" class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 bg-white border border-gray-200 hover:bg-gray-100 transition-colors">Annuler</button>
        <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition-colors flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-paper-plane"></i> Publier l'article
        </button>
      </div>
    </form>
  </div>
</div>


<!-- ═══════════════════════ MODAL NOUVELLE OFFRE D'EMPLOI ═══════════════════════ -->
<div class="modal-overlay" id="modalOffre">
  <div class="modal-box wide w-full">
    <div class="flex items-center justify-between px-5 sm:px-7 py-4 border-b border-gray-100 sticky top-0 bg-white z-10 rounded-t-2xl">
        <div>
            <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                <span class="w-7 h-7 bg-violet-100 rounded-lg flex items-center justify-center"><i class="fa-solid fa-briefcase text-violet-600 text-sm"></i></span>
                Nouvelle offre d'emploi
            </h3>
            <p class="text-xs text-gray-400 mt-0.5">Cette offre sera visible dans la section Carrières de la page Actualités</p>
        </div>
        <button onclick="document.getElementById('modalOffre').classList.remove('open')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500 flex-shrink-0">✕</button>
    </div>
    <form method="POST" id="formOffre" enctype="multipart/form-data">
      <input type="hidden" name="action" value="publier_offre">
      <div class="px-5 sm:px-7 py-6 space-y-5">

        <!-- Intitulé -->
        <div class="fr">
            <label class="fl">Intitulé du poste <span class="text-red-500">*</span></label>
            <input type="text" name="titre" placeholder="Ex : Superviseur Analyse Commerciale" class="fi" required>
        </div>

        <!-- Ville + Département -->
        <div class="fg">
            <div>
                <label class="fl">Ville</label>
                <select name="ville" class="fi">
                    <option value="Brazzaville">Brazzaville</option>
                    <option value="Pointe-Noire">Pointe-Noire</option>
                    <option value="Dolisie">Dolisie</option>
                    <option value="Autre">Autre</option>
                </select>
            </div>
            <div>
                <label class="fl">Département <span class="text-red-500">*</span></label>
                <input type="text" name="departement" placeholder="Ex : Département DCM" class="fi" required>
            </div>
        </div>

        <!-- Profil requis -->
        <div class="fr">
            <label class="fl">Profil requis <span class="text-gray-400 font-normal">(séparez chaque critère par un <code>|</code>)</span></label>
            <input type="text" name="profil" placeholder="Ex : Bac+3|3 ans d'expérience|Supply Chain" class="fi">
            <p class="text-xs text-gray-400 mt-1.5">💡 Ces critères s'afficheront sous forme de pastilles colorées dans l'offre.</p>
        </div>

        <!-- Image : URL ou fichier local -->
        <div class="fr">
            <label class="fl">Photo (optionnel)</label>
            <div class="flex gap-1 mb-2.5">
                <button type="button" id="btnOffreTabUrl" onclick="switchOffreTab('url')"
                    class="tab-img-btn active px-3 py-1.5 text-xs font-semibold rounded-lg border border-violet-200 bg-violet-50 text-violet-700 transition-colors">
                    🔗 URL
                </button>
                <button type="button" id="btnOffreTabFile" onclick="switchOffreTab('file')"
                    class="tab-img-btn px-3 py-1.5 text-xs font-semibold rounded-lg border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 transition-colors">
                    📁 Depuis l'appareil
                </button>
            </div>
            <div id="offre_url_panel">
                <input type="url" name="image_url" id="inputOffreImg" placeholder="https://bralico-congo.com/assets/photo.jpg" class="fi" oninput="previewImg(this,'preview_offre_img')">
            </div>
            <div id="offre_file_panel" class="hidden">
                <label class="flex items-center justify-center gap-2 w-full border-2 border-dashed border-gray-300 rounded-xl py-4 px-3 cursor-pointer hover:border-violet-400 hover:bg-violet-50 transition-colors text-sm text-gray-500" for="inputOffreFile">
                    <i class="fa-solid fa-cloud-arrow-up text-violet-400 text-lg"></i>
                    <span id="offre_file_label">Cliquez pour choisir une image</span>
                </label>
                <input type="file" name="image_file" id="inputOffreFile" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" onchange="previewLocalImg(this,'preview_offre_img','offre_file_label')">
                <p class="text-xs text-gray-400 mt-1.5">💡 JPG, PNG, WebP ou GIF — max 5 Mo.</p>
            </div>
            <div class="mt-2.5">
                <img id="preview_offre_img" src="" alt="Aperçu" style="display:none;max-height:160px;border-radius:10px;object-fit:cover;">
            </div>
        </div>

        <!-- Date limite -->
        <div class="fr">
            <label class="fl">Date limite de candidature</label>
            <input type="text" name="date_limite" placeholder="Ex : 31 Jan. 2026 ou Ouvert" class="fi" value="Ouvert">
            <p class="text-xs text-gray-400 mt-1.5">Les candidatures sont reçues à <strong>recrutement@bralico-congo.com</strong></p>
        </div>

      </div>
      <div class="flex items-center justify-between px-5 sm:px-7 py-4 border-t border-gray-100 gap-3 bg-gray-50 rounded-b-2xl">
        <button type="button" onclick="document.getElementById('modalOffre').classList.remove('open')" class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 bg-white border border-gray-200 hover:bg-gray-100 transition-colors">Annuler</button>
        <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-bold text-white bg-violet-600 hover:bg-violet-700 transition-colors flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-paper-plane"></i> Publier l'offre
        </button>
      </div>
    </form>
  </div>
</div>


<script>
// Toggle sidebar mobile
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('open');
    document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
}

// Close modals on overlay click
['modalAgent','modalActu','modalOffre'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
});

// Auto-open modal on form error
<?php if($form_error && $activeTab==='agents'): ?>
document.getElementById('modalAgent').classList.add('open');
<?php endif; ?>
<?php if($form_error && $activeTab==='actualites'): ?>
document.getElementById('modalActu').classList.add('open');
<?php endif; ?>
<?php if($form_error && $activeTab==='emploi'): ?>
document.getElementById('modalOffre').classList.add('open');
<?php endif; ?>

// ── Preview image depuis URL ──────────────────────────────────────────────────
function previewImg(input, previewId) {
    const img = document.getElementById(previewId);
    const url = input.value.trim();
    if (url) {
        img.src = url;
        img.style.display = 'block';
        img.onerror = () => { img.style.display = 'none'; };
        img.onload  = () => { img.style.display = 'block'; };
    } else {
        img.style.display = 'none';
    }
}

// ── Preview image depuis fichier local ───────────────────────────────────────
function previewLocalImg(input, previewId, labelId) {
    const img   = document.getElementById(previewId);
    const label = document.getElementById(labelId);
    const file  = input.files[0];
    if (!file) { img.style.display = 'none'; return; }
    // Vérification taille (5 Mo max)
    if (file.size > 5 * 1024 * 1024) {
        alert('⚠️ Image trop lourde. Maximum autorisé : 5 Mo.');
        input.value = '';
        img.style.display = 'none';
        label.textContent = 'Cliquez pour choisir une image';
        return;
    }
    label.textContent = file.name;
    const reader = new FileReader();
    reader.onload = e => {
        img.src = e.target.result;
        img.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

// ── Basculer onglet image — Actualité ────────────────────────────────────────
function switchActuTab(tab) {
    const urlPanel  = document.getElementById('actu_url_panel');
    const filePanel = document.getElementById('actu_file_panel');
    const btnUrl    = document.getElementById('btnActuTabUrl');
    const btnFile   = document.getElementById('btnActuTabFile');
    const urlInput  = document.getElementById('inputActuImg');
    const fileInput = document.getElementById('inputActuFile');
    const preview   = document.getElementById('preview_actu_img');

    if (tab === 'url') {
        urlPanel.classList.remove('hidden');
        filePanel.classList.add('hidden');
        btnUrl.classList.add('active','bg-red-50','text-red-700','border-red-200');
        btnFile.classList.remove('active','bg-red-50','text-red-700','border-red-200');
        // Désactiver le champ fichier pour ne pas l'envoyer
        fileInput.disabled = true;
        urlInput.disabled  = false;
    } else {
        urlPanel.classList.add('hidden');
        filePanel.classList.remove('hidden');
        btnFile.classList.add('active','bg-violet-50','text-violet-700','border-violet-200');
        btnUrl.classList.remove('active','bg-red-50','text-red-700','border-red-200');
        urlInput.disabled  = true;
        fileInput.disabled = false;
        // Effacer aperçu URL
        preview.style.display = 'none';
        preview.src = '';
    }
}

// ── Basculer onglet image — Offre ────────────────────────────────────────────
function switchOffreTab(tab) {
    const urlPanel  = document.getElementById('offre_url_panel');
    const filePanel = document.getElementById('offre_file_panel');
    const btnUrl    = document.getElementById('btnOffreTabUrl');
    const btnFile   = document.getElementById('btnOffreTabFile');
    const urlInput  = document.getElementById('inputOffreImg');
    const fileInput = document.getElementById('inputOffreFile');
    const preview   = document.getElementById('preview_offre_img');

    if (tab === 'url') {
        urlPanel.classList.remove('hidden');
        filePanel.classList.add('hidden');
        btnUrl.classList.add('active','bg-violet-50','text-violet-700','border-violet-200');
        btnFile.classList.remove('active','bg-violet-50','text-violet-700','border-violet-200');
        fileInput.disabled = true;
        urlInput.disabled  = false;
    } else {
        urlPanel.classList.add('hidden');
        filePanel.classList.remove('hidden');
        btnFile.classList.add('active','bg-violet-50','text-violet-700','border-violet-200');
        btnUrl.classList.remove('active','bg-violet-50','text-violet-700','border-violet-200');
        urlInput.disabled  = true;
        fileInput.disabled = false;
        preview.style.display = 'none';
        preview.src = '';
    }
}

// Init : désactiver les inputs fichier par défaut (onglet URL actif)
document.addEventListener('DOMContentLoaded', () => {
    const af = document.getElementById('inputActuFile');
    const of = document.getElementById('inputOffreFile');
    if (af) af.disabled = true;
    if (of) of.disabled = true;
});
</script>
</body>
</html>
