<?php
session_start();
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}
include '../config/config.php';

$error = '';

/**
 * Vérifie le mot de passe en supportant deux formats :
 * 1. bcrypt  → créé via password_hash(..., PASSWORD_BCRYPT)  [recommandé]
 * 2. SHA-256 hex → hash('sha256', $password)                [legacy]
 */
function verifyPassword(string $plain, string $stored): bool {
    // --- Format bcrypt (commence toujours par $2y$ ou $2b$) ---
    if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2b$')) {
        return password_verify($plain, $stored);
    }
    // --- Format SHA-256 hex (64 caractères hexadécimaux) ---
    if (strlen($stored) === 64 && ctype_xdigit($stored)) {
        return hash_equals($stored, hash('sha256', $plain));
    }
    // --- Fallback : comparaison directe (non recommandé) ---
    return hash_equals($stored, $plain);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nom) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM admin WHERE nom = ? LIMIT 1");
        $stmt->bind_param("s", $nom);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin  = $result->fetch_assoc();

        if ($admin && verifyPassword($password, $admin['password'])) {
            // Optionnel : migrer automatiquement vers bcrypt si le hash est en SHA-256
            if (strlen($admin['password']) === 64 && ctype_xdigit($admin['password'])) {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $upd->bind_param("si", $newHash, $admin['id']);
                $upd->execute();
            }

            $_SESSION['admin_logged_in']  = true;
            $_SESSION['admin_nom']   = $admin['nom'];
            $_SESSION['admin_id']         = $admin['id'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Identifiant ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BRALICO — Connexion Administration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,wght@0,700;0,900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root{--green:#1a5c38;--gold:#c9a84c;}
        body{font-family:'Inter',sans-serif;}
        .font-serif{font-family:'Merriweather',serif;}
        .input-field:focus{outline:none;border-color:var(--red);box-shadow:0 0 0 3px rgba(26,92,56,0.1);}
        .fade-in{animation:fadeIn .6s ease forwards;}
        @keyframes fadeIn{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
    </style>
</head>
<body class="min-h-screen flex" style="background:#f5f0e8">

<!-- Left decorative panel -->
<div class="hidden lg:flex lg:w-1/2 flex-col items-center justify-center px-16 text-white relative overflow-hidden" style="background:var(--green)">
    <div class="absolute top-0 right-0 w-72 h-72 rounded-full opacity-10" style="background:var(--gold);transform:translate(30%,-30%)"></div>
    <div class="absolute bottom-0 left-0 w-56 h-56 rounded-full opacity-10" style="background:var(--gold);transform:translate(-30%,30%)"></div>

    <div class="relative z-10 text-center max-w-md">
        <div class="w-20 h-20 rounded-full border-4 flex items-center justify-center mx-auto mb-8" style="border-color:var(--gold)">
            <i class="fa-solid fa-graduation-cap text-3xl" style="color:var(--gold)"></i>
        </div>
        <h1 class="font-serif text-4xl font-black mb-4">BRALICO</h1>
        <div class="w-12 h-0.5 mx-auto mb-6" style="background:var(--gold)"></div>
        <p class="text-white/70 text-sm leading-relaxed mb-10">
            Espace réservé à l'administration de BRALICO. Connectez-vous pour gérer les clients, les employés et les informations des services.
        </p>
        <div class="grid grid-cols-3 gap-6 text-center">
            <div><p class="font-serif text-2xl font-black" style="color:var(--gold)">1200+</p><p class="text-white/50 text-xs mt-1">client</p></div>
            <div><p class="font-serif text-2xl font-black" style="color:var(--gold)">85</p><p class="text-white/50 text-xs mt-1">Employés</p></div>
            <div><p class="font-serif text-2xl font-black" style="color:var(--gold)">30+</p><p class="text-white/50 text-xs mt-1">Services</p></div>
        </div>
    </div>

    <div class="absolute bottom-6 text-xs text-white/30">
        <a href="/index.php" class="hover:text-white/60 transition-colors flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i> Retour au site
        </a>
    </div>
</div>

<!-- Right login form -->
<div class="flex-1 flex items-center justify-center px-8 py-12">
    <div class="w-full max-w-md fade-in">

        <!-- Mobile logo -->
        <div class="lg:hidden text-center mb-8">
            <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background:var(--green)">
                <i class="fa-solid fa-graduation-cap text-white text-xl"></i>
            </div>
            <h1 class="font-serif text-2xl font-black" style="color:var(--green)">BRALICO</h1>
        </div>

        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-8">
            <div class="mb-8">
                <h2 class="font-serif text-2xl font-black" style="color:var(--green)">Connexion</h2>
                <p class="text-sm text-gray-500 mt-1">Espace Administration — Accès sécurisé</p>
                <div class="w-10 h-0.5 mt-3" style="background:var(--gold)"></div>
            </div>

            <?php if ($error): ?>
            <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <i class="fa-solid fa-circle-exclamation text-red-400 flex-shrink-0"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5 uppercase tracking-wider">Identifiant</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input type="text" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                            placeholder="admin"
                            class="input-field w-full border border-gray-200 rounded-xl pl-10 pr-4 py-3 text-sm bg-gray-50 transition-all"
                            autocomplete="username" autofocus>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5 uppercase tracking-wider">Mot de passe</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" name="password" id="pwd" placeholder="••••••••"
                            class="input-field w-full border border-gray-200 rounded-xl pl-10 pr-12 py-3 text-sm bg-gray-50 transition-all"
                            autocomplete="current-password">
                        <button type="button" onclick="togglePwd()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                            <i id="pwd-icon" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                        <input type="checkbox" class="rounded border-gray-300 accent-green-700"> Se souvenir de moi
                    </label>
                    <a href="#" class="text-xs font-medium hover:underline" style="color:var(--green)">Mot de passe oublié ?</a>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl text-sm font-semibold text-white transition-opacity hover:opacity-90 flex items-center justify-center gap-2 mt-2" style="background:var(--green)">
                    <i class="fa-solid fa-right-to-bracket"></i> Se connecter
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                <a href="index.php" class="inline-flex items-center gap-2 text-xs text-gray-400 hover:text-gray-600 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i> Retour au site de l'école
                </a>
            </div>
        </div>

        <p class="text-center text-xs text-gray-400 mt-6">
            &copy; <?= date('Y') ?> EduPro — Tous droits réservés
        </p>
    </div>
</div>

<script>
function togglePwd() {
    const f  = document.getElementById('pwd');
    const ic = document.getElementById('pwd-icon');
    if (f.type === 'password') {
        f.type = 'text';
        ic.className = 'fa-solid fa-eye-slash text-sm';
    } else {
        f.type = 'password';
        ic.className = 'fa-solid fa-eye text-sm';
    }
}
</script>
</body>
</html>
