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

// ── Actions POST ──────────────────────────────────────────────────────────────
$form_error = $form_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Créer agent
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

    // Assigner commande à un agent
    if ($action === 'dispatch_commande') {
        $agent_id    = intval($_POST['agent_id']    ?? 0);
        $commande_id = intval($_POST['commande_id'] ?? 0);
        $ag  = $conn->query("SELECT * FROM agents WHERE id=$agent_id")->fetch_assoc();
        $cmd = $conn->query("SELECT * FROM commandes WHERE id=$commande_id")->fetch_assoc();

        if ($ag && $cmd) {

            // ════════════════════════════════════════════════════════════════
            //  CONFIGURATION GMAIL — MOT DE PASSE D'APPLICATION
            //
            //  CAUSE DE L'ERREUR "Could not authenticate" :
            //  Le mot de passe d'application Gmail a expiré ou a été révoqué.
            //
            //  COMMENT EN OBTENIR UN NOUVEAU :
            //  1. Allez sur https://myaccount.google.com/apppasswords
            //  2. La vérification en 2 étapes doit être ACTIVÉE sur ce compte
            //  3. Nom de l'appli : "BRALICO" → cliquez Créer
            //  4. Copiez le code 16 caractères (ex: abcd efgh ijkl mnop)
            //  5. Collez-le dans GMAIL_APP_PASSWORD ci-dessous
            // ════════════════════════════════════════════════════════════════
            $gmail_user     = 'serviceexpress.congo@gmail.com';
            $gmail_app_pass = 'k r u d t p m h k n g n b s a s';   // ← REMPLACER PAR LE NOUVEAU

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
                // Supprimer les espaces du mot de passe d'application Gmail
                $mail->Password   = str_replace(' ', '', $gmail_app_pass);
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';
                $mail->Timeout    = 15;

                // Nécessaire sur XAMPP/WAMP (certificats locaux non valides)
                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer'       => false,
                        'verify_peer_name'  => false,
                        'allow_self_signed' => true,
                    ],
                ];

                $mail->setFrom($gmail_user, 'Admin BRALICO');
                $mail->addAddress($ag['email'], $ag['prenom'].' '.$ag['nom']);
                $mail->isHTML(true);
                $mail->Subject = "=?UTF-8?B?".base64_encode("Nouvelle commande #{$commande_id} — ".$cmd['marque'])."?=";

                // Corps email HTML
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
    <div style='margin-top:20px;padding:14px;background:#fff7ed;border-left:4px solid #f97316;border-radius:0 8px 8px 0;font-size:13px;color:#92400e'>
      ⚠️ Merci de confirmer la prise en charge rapidement.
    </div>
  </div>
  <div style='background:#f9fafb;padding:16px;text-align:center;font-size:12px;color:#9ca3af'>
    Administration BRALICO — Message automatique.
  </div>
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

            // Mettre à jour la commande en BD dans tous les cas
            $conn->query("UPDATE commandes SET agent_id={$agent_id}, statut='confirmee' WHERE id={$commande_id}");

            if ($sent) {
                $form_success = "✅ Commande #{$commande_id} assignée à {$ag['prenom']} {$ag['nom']} — email envoyé avec succès.";
            } else {
                // Diagnostic automatique de la cause d'échec
                if (str_contains($mail_error_detail, 'Could not authenticate')) {
                    $diag = "Mot de passe d'application Gmail invalide ou révoqué. Allez sur https://myaccount.google.com/apppasswords, générez un nouveau code 16 caractères et mettez à jour \$gmail_app_pass dans dashboard.php.";
                } elseif (str_contains($mail_error_detail, 'Connection refused') || str_contains($mail_error_detail, 'timed out')) {
                    $diag = "Impossible de joindre smtp.gmail.com:587. Vérifiez que le port 587 n'est pas bloqué par votre pare-feu ou antivirus.";
                } elseif (str_contains($mail_error_detail, 'STARTTLS')) {
                    $diag = "Erreur TLS. Essayez SMTPSecure = 'ssl' avec Port = 465 dans dashboard.php.";
                } else {
                    $diag = $mail_error_detail;
                }
                $form_success = "⚠️ Commande #{$commande_id} assignée (BD mise à jour). Email non envoyé — {$diag}";
            }

        } else {
            $form_error = "Agent ou commande introuvable.";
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body{font-family:'DM Sans',sans-serif;}
        .sidebar-link:hover{background:rgba(255,255,255,.08);}
        .sidebar-link.active{background:rgba(59,130,246,.25);border-left:3px solid #3b82f6;}
        .stat-card{transition:transform .2s,box-shadow .2s;}
        .stat-card:hover{transform:translateY(-2px);box-shadow:0 8px 25px rgba(0,0,0,.15);}
        .table-row:hover{background:#f8fafc;}
        .tab-btn{padding:8px 20px;border-radius:8px;font-weight:600;font-size:.875rem;cursor:pointer;border:none;background:transparent;color:#6b7280;transition:all .2s;}
        .tab-btn.active{background:#2563eb;color:#fff;}
        .tab-btn:hover:not(.active){background:#f3f4f6;color:#111;}
        .badge-unread{background:#ef4444;color:#fff;border-radius:9999px;padding:1px 7px;font-size:.7rem;font-weight:700;}
        /* Modal */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;padding:16px;}
        .modal-overlay.open{display:flex;}
        .modal-box{background:#fff;border-radius:16px;width:100%;max-width:580px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 60px rgba(0,0,0,.2);animation:mIn .2s ease;}
        @keyframes mIn{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .fl{display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:5px;}
        .fi{width:100%;border:1.5px solid #d1d5db;border-radius:8px;padding:9px 12px;font-size:.9rem;background:#f9fafb;box-sizing:border-box;transition:border-color .2s;font-family:inherit;}
        .fi:focus{border-color:#2563eb;outline:none;background:#fff;}
        .fg{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;}
        .fr{margin-bottom:14px;}
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex">

<!-- SIDEBAR -->
<aside class="w-64 bg-gray-900 text-white flex flex-col min-h-screen fixed top-0 left-0 z-40">
    <div class="flex items-center gap-3 px-5 py-4 border-b border-gray-700">
        <div class="w-9 h-9 bg-blue-500 rounded-lg flex items-center justify-center font-bold"><i class="fa-solid fa-building text-sm"></i></div>
        <span class="text-lg font-bold">Admin</span>
    </div>
    <nav class="flex-1 px-3 py-4 space-y-1">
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
        <a href="#" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
            <i class="fa-solid fa-gear w-5 text-gray-500"></i> Paramètres
        </a>
        <div class="pt-4 border-t border-gray-700 mt-4">
            <a href="/index.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white font-medium">
                <i class="fa-solid fa-globe w-5 text-gray-500"></i> Voir le site
            </a>
        </div>
    </nav>
    <div class="px-4 py-4 border-t border-gray-700 flex items-center gap-3">
        <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-sm font-bold"><?= $adminInit ?></div>
        <div>
            <p class="text-sm font-medium text-white"><?= htmlspecialchars($adminName) ?></p>
            <p class="text-xs text-gray-400">Administrateur</p>
        </div>
        <a href="logout.php" class="ml-auto text-gray-500 hover:text-red-400 text-sm"><i class="fa-solid fa-right-from-bracket"></i></a>
    </div>
</aside>

<!-- MAIN -->
<div class="ml-64 flex-1 flex flex-col min-h-screen">
    <header class="bg-white border-b border-gray-200 px-6 py-3 flex items-center justify-between sticky top-0 z-30">
        <div class="flex items-center gap-2 text-sm text-gray-500">
            <a href="/index.php" class="hover:text-blue-600">Site</a><span>/</span>
            <span class="text-gray-800 font-medium">Dashboard</span>
        </div>
        <div class="flex items-center gap-4">
            <button class="relative text-gray-500 hover:text-gray-700">
                <i class="fa-regular fa-bell text-lg"></i>
                <?php $notif=$unread_contacts+$pending_commandes; if($notif>0): ?>
                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] rounded-full w-4 h-4 flex items-center justify-center"><?= $notif ?></span>
                <?php endif; ?>
            </button>
            <div class="flex items-center gap-2 text-sm font-medium text-gray-700">
                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold text-xs"><?= $adminInit ?></div>
                <?= htmlspecialchars($adminName) ?>
            </div>
            <a href="logout.php" class="text-xs text-red-500 hover:text-red-700 flex items-center gap-1 font-medium"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
        </div>
    </header>

    <main class="flex-1 p-6">
        <!-- Tabs -->
        <div class="flex items-center gap-2 mb-6 bg-white border border-gray-200 rounded-xl p-1.5 w-fit flex-wrap">
            <a href="?tab=dashboard"><button class="tab-btn <?= $activeTab==='dashboard'?'active':'' ?>"><i class="fa-solid fa-gauge-high mr-1"></i> Vue d'ensemble</button></a>
            <a href="?tab=agents"><button class="tab-btn <?= $activeTab==='agents'?'active':'' ?>"><i class="fa-solid fa-users-gear mr-1"></i> Agents</button></a>
            <a href="?tab=contacts"><button class="tab-btn <?= $activeTab==='contacts'?'active':'' ?>"><i class="fa-solid fa-envelope mr-1"></i> Messages <?php if($unread_contacts>0): ?><span class="badge-unread ml-1"><?= $unread_contacts ?></span><?php endif; ?></button></a>
            <a href="?tab=commandes"><button class="tab-btn <?= $activeTab==='commandes'?'active':'' ?>"><i class="fa-solid fa-basket-shopping mr-1"></i> Commandes <?php if($pending_commandes>0): ?><span class="badge-unread ml-1"><?= $pending_commandes ?></span><?php endif; ?></button></a>
        </div>

        <?php if ($form_success): ?>
        <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($form_success) ?></div>
        <?php endif; ?>
        <?php if ($form_error): ?>
        <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($form_error) ?></div>
        <?php endif; ?>

        <?php /* ══ DASHBOARD ══ */ if ($activeTab==='dashboard'): ?>
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Vue d'ensemble</h1>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <a href="?tab=agents" class="stat-card bg-blue-500 text-white rounded-xl p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-3xl font-bold"><?= $total_agents ?></p><p class="text-sm mt-1 text-blue-100">Agents</p></div>
                <div class="opacity-30 text-5xl"><i class="fa-solid fa-users-gear"></i></div>
            </a>
            <a href="?tab=contacts" class="stat-card bg-indigo-500 text-white rounded-xl p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-3xl font-bold"><?= $total_contacts ?></p><p class="text-sm mt-1 text-indigo-100">Messages reçus</p><?php if($unread_contacts>0): ?><p class="text-xs text-indigo-200 mt-1"><?= $unread_contacts ?> non lus</p><?php endif; ?></div>
                <div class="opacity-30 text-5xl"><i class="fa-solid fa-envelope"></i></div>
            </a>
            <a href="?tab=commandes" class="stat-card bg-orange-500 text-white rounded-xl p-5 flex items-center justify-between shadow-md block">
                <div><p class="text-3xl font-bold"><?= $total_commandes ?></p><p class="text-sm mt-1 text-orange-100">Commandes</p><?php if($pending_commandes>0): ?><p class="text-xs text-orange-200 mt-1"><?= $pending_commandes ?> en attente</p><?php endif; ?></div>
                <div class="opacity-30 text-5xl"><i class="fa-solid fa-basket-shopping"></i></div>
            </a>
            <div class="stat-card bg-emerald-600 text-white rounded-xl p-5 flex items-center justify-between shadow-md">
                <?php $livrees=$conn->query("SELECT COUNT(*) as t FROM commandes WHERE statut='livree'")->fetch_assoc()['t']??0; ?>
                <div><p class="text-3xl font-bold"><?= $livrees ?></p><p class="text-sm mt-1 text-emerald-100">Livrées</p></div>
                <div class="opacity-30 text-5xl"><i class="fa-solid fa-truck-ramp-box"></i></div>
            </div>
        </div>
        <!-- Derniers agents & commandes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <h2 class="text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-users-gear text-blue-500"></i> Derniers agents</h2>
                    <a href="?tab=agents" class="text-xs text-blue-600 hover:underline">Tout voir</a>
                </div>
                <div class="divide-y divide-gray-50">
                <?php $la=$conn->query("SELECT * FROM agents ORDER BY created_at DESC LIMIT 5"); while($ag=$la->fetch_assoc()): $rl=$role_labels[$ag['role']]??$role_labels['autre']; ?>
                <div class="px-6 py-3 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full <?= $rl['bg'] ?> <?= $rl['text'] ?> flex items-center justify-center font-bold text-xs flex-shrink-0"><?= strtoupper(substr($ag['prenom'],0,1).substr($ag['nom'],0,1)) ?></div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($ag['prenom'].' '.$ag['nom']) ?></p>
                        <p class="text-xs text-gray-500"><?= htmlspecialchars($ag['email']) ?></p>
                    </div>
                    <span class="<?= $rl['bg'] ?> <?= $rl['text'] ?> text-xs font-medium px-2.5 py-1 rounded-full whitespace-nowrap"><i class="fa-solid <?= $rl['icon'] ?> mr-1"></i><?= $rl['label'] ?></span>
                </div>
                <?php endwhile; if($total_agents==0): ?><div class="px-6 py-8 text-center text-gray-400 text-sm">Aucun agent</div><?php endif; ?>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <h2 class="text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-basket-shopping text-orange-500"></i> Dernières commandes</h2>
                    <a href="?tab=commandes" class="text-xs text-blue-600 hover:underline">Tout voir</a>
                </div>
                <div class="divide-y divide-gray-50">
                <?php $lo=$conn->query("SELECT * FROM commandes ORDER BY created_at DESC LIMIT 5"); while($o=$lo->fetch_assoc()): $sl=$statut_labels[$o['statut']]??$statut_labels['en_attente']; ?>
                <div class="px-6 py-3 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-xs flex-shrink-0"><?= strtoupper(substr($o['client_nom'],0,1)) ?></div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($o['client_nom']) ?></p>
                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($o['marque']) ?> — <?= $o['quantite'] ?> unité(s)</p>
                    </div>
                    <span class="<?= $sl['bg'] ?> <?= $sl['text'] ?> text-xs font-medium px-2.5 py-1 rounded-full whitespace-nowrap"><?= $sl['label'] ?></span>
                </div>
                <?php endwhile; if($total_commandes==0): ?><div class="px-6 py-8 text-center text-gray-400 text-sm">Aucune commande</div><?php endif; ?>
                </div>
            </div>
        </div>

        <?php /* ══ AGENTS ══ */ elseif ($activeTab==='agents'): ?>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Gestion des Agents</h1>
            <button onclick="document.getElementById('modalAgent').classList.add('open')"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl flex items-center gap-2 transition-colors shadow-sm">
                <i class="fa-solid fa-user-plus"></i> Créer un agent
            </button>
        </div>
        <!-- Mini stats par rôle -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
        <?php
        $rc_res = $conn->query("SELECT role, COUNT(*) as c FROM agents GROUP BY role");
        $rc = [];
        while($r=$rc_res->fetch_assoc()) $rc[$r['role']]=$r['c'];
        foreach ($role_labels as $key=>$rl):
            $count=$rc[$key]??0;
        ?>
        <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 flex items-center gap-3 shadow-sm">
            <div class="w-9 h-9 rounded-lg <?= $rl['bg'] ?> flex items-center justify-center"><i class="fa-solid <?= $rl['icon'] ?> <?= $rl['text'] ?>"></i></div>
            <div><p class="text-xl font-bold text-gray-800"><?= $count ?></p><p class="text-xs text-gray-500"><?= $rl['label'] ?></p></div>
        </div>
        <?php endforeach; ?>
        </div>
        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-users-gear text-blue-500"></i> Liste des agents <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"><?= $total_agents ?></span></h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left">#</th>
                            <th class="px-5 py-3 text-left">Agent</th>
                            <th class="px-5 py-3 text-left">Email / Tél</th>
                            <th class="px-5 py-3 text-left">Rôle</th>
                            <th class="px-5 py-3 text-left">Zone / Ville</th>
                            <th class="px-5 py-3 text-left">Notes</th>
                            <th class="px-5 py-3 text-left">Statut</th>
                            <th class="px-5 py-3 text-left">Créé le</th>
                            <th class="px-5 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php $agents_result->data_seek(0); while($ag=$agents_result->fetch_assoc()): $rl=$role_labels[$ag['role']]??$role_labels['autre']; ?>
                    <tr class="table-row transition-colors">
                        <td class="px-5 py-3 text-gray-400 font-mono text-xs">#<?= $ag['id'] ?></td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full <?= $rl['bg'] ?> <?= $rl['text'] ?> flex items-center justify-center font-bold text-sm flex-shrink-0"><?= strtoupper(substr($ag['prenom'],0,1).substr($ag['nom'],0,1)) ?></div>
                                <div>
                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($ag['prenom'].' '.$ag['nom']) ?></p>
                                    <p class="text-xs text-gray-400"><?= $ag['age'] ? $ag['age'].' ans' : '—' ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-xs">
                            <p class="font-medium text-gray-700"><?= htmlspecialchars($ag['email']) ?></p>
                            <p class="text-gray-400"><?= htmlspecialchars($ag['telephone']?:'—') ?></p>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center gap-1.5 <?= $rl['bg'] ?> <?= $rl['text'] ?> text-xs font-semibold px-2.5 py-1 rounded-full">
                                <i class="fa-solid <?= $rl['icon'] ?>"></i> <?= $rl['label'] ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-xs">
                            <p class="font-medium text-gray-700"><?= htmlspecialchars($ag['zone_livraison']?:'—') ?></p>
                            <p class="text-gray-400"><?= htmlspecialchars($ag['ville']?:'—') ?></p>
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-500 max-w-[150px]">
                            <p class="truncate" title="<?= htmlspecialchars($ag['notes']??'') ?>"><?= htmlspecialchars(substr($ag['notes']??'',0,50)) ?: '—' ?></p>
                        </td>
                        <td class="px-5 py-3">
                            <?php if($ag['actif']): ?>
                            <span class="inline-flex items-center gap-1 bg-green-50 text-green-700 text-xs font-semibold px-2.5 py-1 rounded-full"><span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Actif</span>
                            <?php else: ?>
                            <span class="inline-flex items-center gap-1 bg-gray-100 text-gray-500 text-xs font-semibold px-2.5 py-1 rounded-full"><span class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span> Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3 text-gray-400 text-xs whitespace-nowrap"><?= date('d/m/Y', strtotime($ag['created_at'])) ?></td>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-1.5">
                                <a href="mailto:<?= htmlspecialchars($ag['email']) ?>" title="Envoyer email" class="bg-blue-50 text-blue-600 hover:bg-blue-100 p-1.5 rounded-lg text-xs transition-colors"><i class="fa-solid fa-envelope"></i></a>
                                <a href="?tab=agents&toggle_agent=<?= $ag['id'] ?>" title="<?= $ag['actif']?'Désactiver':'Activer' ?>"
                                   class="<?= $ag['actif']?'bg-yellow-50 text-yellow-600 hover:bg-yellow-100':'bg-green-50 text-green-600 hover:bg-green-100' ?> p-1.5 rounded-lg text-xs transition-colors">
                                    <i class="fa-solid <?= $ag['actif']?'fa-toggle-on':'fa-toggle-off' ?>"></i>
                                </a>
                                <a href="?tab=agents&del_agent=<?= $ag['id'] ?>" onclick="return confirm('Supprimer cet agent ?')" class="bg-red-50 text-red-600 hover:bg-red-100 p-1.5 rounded-lg text-xs transition-colors"><i class="fa-solid fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <?php if ($total_agents==0): ?>
                <div class="text-center py-14 text-gray-400">
                    <i class="fa-solid fa-users-slash text-4xl mb-3"></i>
                    <p class="text-sm mb-3">Aucun agent enregistré</p>
                    <button onclick="document.getElementById('modalAgent').classList.add('open')" class="text-blue-600 text-sm hover:underline">Créer le premier agent</button>
                </div>
                <?php endif; ?>
            </div>
            <div class="px-6 py-3 border-t border-gray-100 text-xs text-gray-400"><?= $total_agents ?> agent(s) au total</div>
        </div>

        <?php /* ══ CONTACTS ══ */ elseif ($activeTab==='contacts'): ?>
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Messages reçus</h1>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-envelope text-indigo-500"></i> Tous les messages <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"><?= $total_contacts ?></span></h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">
                        <tr><th class="px-5 py-3 text-left">Expéditeur</th><th class="px-5 py-3 text-left">Objet</th><th class="px-5 py-3 text-left">Message</th><th class="px-5 py-3 text-left">Contact</th><th class="px-5 py-3 text-left">Date</th><th class="px-5 py-3 text-left">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php $contacts_result->data_seek(0); while($c=$contacts_result->fetch_assoc()): ?>
                    <tr class="table-row transition-colors <?= $c['lu']==0?'bg-indigo-50':'' ?>">
                        <td class="px-5 py-3"><div class="flex items-center gap-2"><div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs"><?= strtoupper(substr($c['prenom'],0,1)) ?></div><div><p class="font-medium text-gray-800"><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></p><?php if($c['societe']): ?><p class="text-xs text-gray-500"><?= htmlspecialchars($c['societe']) ?></p><?php endif; ?></div></div></td>
                        <td class="px-5 py-3"><span class="bg-indigo-50 text-indigo-700 text-xs font-medium px-2.5 py-1 rounded-full"><?= htmlspecialchars($c['objet']) ?></span><?php if($c['lu']==0): ?><span class="ml-1 text-[10px] bg-red-500 text-white px-1.5 py-0.5 rounded-full">Nouveau</span><?php endif; ?></td>
                        <td class="px-5 py-3 text-gray-600 max-w-xs"><p class="truncate"><?= htmlspecialchars(substr($c['message'],0,80)) ?>...</p></td>
                        <td class="px-5 py-3 text-gray-500 text-xs"><p><?= htmlspecialchars($c['email']) ?></p><?php if($c['telephone']): ?><p><?= htmlspecialchars($c['telephone']) ?></p><?php endif; ?></td>
                        <td class="px-5 py-3 text-gray-400 text-xs whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                        <td class="px-5 py-3"><div class="flex items-center gap-2"><?php if($c['lu']==0): ?><a href="?mark_read=<?= $c['id'] ?>" class="bg-green-50 text-green-700 hover:bg-green-100 px-3 py-1.5 rounded-lg text-xs font-medium flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-check"></i> Lu</a><?php endif; ?><a href="mailto:<?= htmlspecialchars($c['email']) ?>" class="bg-blue-50 text-blue-700 hover:bg-blue-100 px-3 py-1.5 rounded-lg text-xs font-medium flex items-center gap-1"><i class="fa-solid fa-reply"></i> Répondre</a></div></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <?php if($total_contacts==0): ?><div class="text-center py-12 text-gray-400"><i class="fa-solid fa-envelope-open text-4xl mb-3"></i><p class="text-sm">Aucun message reçu</p></div><?php endif; ?>
            </div>
            <div class="px-6 py-3 border-t border-gray-100 text-xs text-gray-400"><?= $total_contacts ?> message(s) — <?= $unread_contacts ?> non lu(s)</div>
        </div>

        <?php /* ══ COMMANDES ══ */ elseif ($activeTab==='commandes'): ?>
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Commandes</h1>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-basket-shopping text-orange-500"></i> Toutes les commandes <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"><?= $total_commandes ?></span></h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left">#</th><th class="px-5 py-3 text-left">Client</th><th class="px-5 py-3 text-left">Produit</th>
                            <th class="px-5 py-3 text-left">Qté</th><th class="px-5 py-3 text-left">Livraison</th><th class="px-5 py-3 text-left">Paiement</th>
                            <th class="px-5 py-3 text-left">Agent assigné</th><th class="px-5 py-3 text-left">Statut</th><th class="px-5 py-3 text-left">Date</th><th class="px-5 py-3 text-left">Changer statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php
                    $cf=$conn->query("SELECT c.*,a.nom as ag_nom,a.prenom as ag_prenom,a.role as ag_role FROM commandes c LEFT JOIN agents a ON c.agent_id=a.id ORDER BY c.created_at DESC");
                    while($o=$cf->fetch_assoc()): $sl=$statut_labels[$o['statut']]??$statut_labels['en_attente'];
                    ?>
                    <tr class="table-row transition-colors">
                        <td class="px-5 py-3 text-gray-400 font-mono text-xs">#<?= $o['id'] ?></td>
                        <td class="px-5 py-3"><p class="font-medium text-gray-800"><?= htmlspecialchars($o['client_nom']) ?></p><p class="text-xs text-gray-500"><?= htmlspecialchars($o['client_telephone']) ?></p></td>
                        <td class="px-5 py-3"><p class="font-semibold text-gray-800"><?= htmlspecialchars($o['marque']) ?></p><p class="text-xs text-gray-500"><?= htmlspecialchars($o['categorie']) ?></p></td>
                        <td class="px-5 py-3 text-center"><p class="font-bold"><?= $o['quantite'] ?> <span class="text-xs text-gray-400">u.</span></p><p class="text-xs text-gray-400"><?= $o['nb_casiers'] ?> cas.</p></td>
                        <td class="px-5 py-3"><p class="font-medium text-gray-800"><?= htmlspecialchars($o['ville_livraison']) ?></p><p class="text-xs text-gray-500 max-w-[110px] truncate"><?= htmlspecialchars($o['adresse_livraison']) ?></p></td>
                        <td class="px-5 py-3"><?php if($o['mode_paiement']==='avant_livraison'): ?><span class="bg-purple-50 text-purple-700 text-xs font-medium px-2 py-1 rounded-full">💳 Avant</span><?php else: ?><span class="bg-teal-50 text-teal-700 text-xs font-medium px-2 py-1 rounded-full">🚚 Après</span><?php endif; ?></td>
                        <td class="px-5 py-3">
                            <?php if($o['ag_nom']): ?>
                            <p class="text-xs font-semibold text-gray-800"><?= htmlspecialchars($o['ag_prenom'].' '.$o['ag_nom']) ?></p>
                            <p class="text-xs text-gray-400"><?= $role_labels[$o['ag_role']]['label']??'' ?></p>
                            <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="dispatch_commande">
                                <input type="hidden" name="commande_id" value="<?= $o['id'] ?>">
                                <select name="agent_id" onchange="this.form.submit()" class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 text-gray-600 bg-white max-w-[130px]">
                                    <option value="">— Assigner —</option>
                                    <?php $agents_actifs->data_seek(0); while($aa=$agents_actifs->fetch_assoc()): ?>
                                    <option value="<?= $aa['id'] ?>"><?= htmlspecialchars($aa['prenom'].' '.$aa['nom']) ?> (<?= $role_labels[$aa['role']]['label']??$aa['role'] ?>)</option>
                                    <?php endwhile; ?>
                                </select>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3"><span class="<?= $sl['bg'] ?> <?= $sl['text'] ?> text-xs font-medium px-2.5 py-1 rounded-full"><?= $sl['label'] ?></span></td>
                        <td class="px-5 py-3 text-gray-400 text-xs whitespace-nowrap"><?= date('d/m/Y H:i',strtotime($o['created_at'])) ?></td>
                        <td class="px-5 py-3">
                            <select onchange="window.location.href='?tab=commandes&cmd_id=<?= $o['id'] ?>&statut_cmd='+this.value" class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 text-gray-700 bg-white">
                                <option value="en_attente" <?= $o['statut']==='en_attente'?'selected':'' ?>>En attente</option>
                                <option value="confirmee"  <?= $o['statut']==='confirmee'?'selected':'' ?>>Confirmée</option>
                                <option value="livree"     <?= $o['statut']==='livree'?'selected':'' ?>>Livrée</option>
                                <option value="annulee"    <?= $o['statut']==='annulee'?'selected':'' ?>>Annulée</option>
                            </select>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <?php if($total_commandes==0): ?><div class="text-center py-12 text-gray-400"><i class="fa-solid fa-basket-shopping text-4xl mb-3"></i><p class="text-sm">Aucune commande reçue</p></div><?php endif; ?>
            </div>
            <div class="px-6 py-3 border-t border-gray-100 text-xs text-gray-400"><?= $total_commandes ?> commande(s) — <?= $pending_commandes ?> en attente</div>
        </div>
        <?php endif; ?>

    </main>
    <footer class="text-center text-xs text-gray-400 py-4 border-t border-gray-200 bg-white">
        &copy; <?= date('Y') ?> Admin — Connecté en tant que <?= htmlspecialchars($adminName) ?>
    </footer>
</div>

<!-- MODAL CRÉER AGENT -->
<div class="modal-overlay" id="modalAgent">
  <div class="modal-box">
    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
        <div>
            <h3 class="text-base font-bold text-gray-800 flex items-center gap-2"><i class="fa-solid fa-user-plus text-blue-500"></i> Créer un agent</h3>
            <p class="text-xs text-gray-500 mt-0.5">L'agent recevra les commandes sur son adresse email</p>
        </div>
        <button onclick="document.getElementById('modalAgent').classList.remove('open')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 flex items-center justify-center text-gray-500">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="creer_agent">
      <div class="px-6 py-5">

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
        <div class="fr">
          <label class="fl">Adresse email <span class="text-red-500">*</span></label>
          <input type="email" name="email" placeholder="agent@exemple.com" class="fi" required>
          <p class="text-xs text-gray-400 mt-1.5">📧 Les commandes seront envoyées à cette adresse</p>
        </div>
        <div class="fr">
          <label class="fl">Rôle <span class="text-red-500">*</span></label>
          <select name="role" class="fi" required>
            <option value="">Sélectionner un rôle</option>
            <option value="livreur">🚚 Livreur — Livraison des commandes</option>
            <option value="investigateur">🔍 Investigateur — Enquête & vérification terrain</option>
            <option value="superviseur">👔 Superviseur — Contrôle et coordination</option>
            <option value="commercial">🤝 Commercial — Prospection et vente</option>
            <option value="autre">👤 Autre</option>
          </select>
        </div>

        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 mt-4">Zone d'intervention</p>
        <div class="fg">
          <div>
            <label class="fl">Ville</label>
            <select name="ville" class="fi">
              <option value="">Sélectionner</option>
              <option value="Brazzaville">Brazzaville</option>
              <option value="Pointe-Noire">Pointe-Noire</option>
              <option value="Dolisie">Dolisie</option>
              <option value="Autre">Autre</option>
            </select>
          </div>
          <div><label class="fl">Quartier / Zone</label><input type="text" name="zone" placeholder="Ex: Poto-Poto, Moungali..." class="fi"></div>
        </div>
        <div class="fr mt-2">
          <label class="fl">Notes / Informations complémentaires</label>
          <textarea name="notes" rows="2" placeholder="Expérience, compétences, disponibilités..." class="fi" style="resize:vertical"></textarea>
        </div>
      </div>
      <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100 gap-3">
        <button type="button" onclick="document.getElementById('modalAgent').classList.remove('open')" class="px-4 py-2 rounded-xl text-sm font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 transition-colors">Annuler</button>
        <button type="submit" class="px-5 py-2 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 transition-colors flex items-center gap-2"><i class="fa-solid fa-user-plus"></i> Créer l'agent</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('modalAgent').addEventListener('click', function(e){ if(e.target===this) this.classList.remove('open'); });
<?php if($form_error && $activeTab==='agents'): ?>
document.getElementById('modalAgent').classList.add('open');
<?php endif; ?>
</script>
</body>
</html>
