<?php
/**
 * Envoi automatique d'emails - Comptes Gmail
 * Nécessite PHPMailer : composer require phpmailer/phpmailer
 * Lancer avec : php email_sender_gmail.php
 */

require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ─────────────────────────────────────────
// CONFIGURATION - À MODIFIER
// ─────────────────────────────────────────

// Vos comptes Gmail avec mot de passe d'application Google
$comptes = [
    ['email' => 'compte1@gmail.com', 'mot_de_passe' => 'abcdabcdabcdabcd'],
    ['email' => 'compte2@gmail.com', 'mot_de_passe' => 'efghefghefghefgh'],
    ['email' => 'compte3@gmail.com', 'mot_de_passe' => 'ijklijklijklijkl'],
    // Ajoutez vos autres comptes ici...
];

// Limite d'envois par boite par jour
$LIMITE_PAR_BOITE = 20;

// Objet de l'email
$sujet = "Information importante pour nos clients";

// Votre lettre (utilisez {prenom} pour personnaliser)
$lettre = "Bonjour {prenom},

[Votre lettre ici...]

Cordialement,
[Votre nom]";

// Vos destinataires
$destinataires = [
    ['prenom' => 'Jean',  'email' => 'jean.dupont@gmail.com'],
    ['prenom' => 'Marie', 'email' => 'marie.martin@gmail.com'],
    ['prenom' => 'Paul',  'email' => 'paul.bernard@gmail.com'],
    // Ajoutez vos destinataires ici...
];

// ─────────────────────────────────────────
// FONCTIONS
// ─────────────────────────────────────────

function log_message($message) {
    $date = date('Y-m-d H:i:s');
    echo "[$date] $message\n";
    file_put_contents('envois_' . date('Ymd') . '.log', "[$date] $message\n", FILE_APPEND);
}

function envoyer_email($compte, $destinataire, $sujet, $lettre) {
    $mail = new PHPMailer(true);

    try {
        // Configuration SMTP Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $compte['email'];
        $mail->Password   = $compte['mot_de_passe'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Expéditeur et destinataire
        $mail->setFrom($compte['email']);
        $mail->addAddress($destinataire['email'], $destinataire['prenom']);

        // Contenu
        $mail->Subject = $sujet;
        $corps = str_replace('{prenom}', $destinataire['prenom'], $lettre);
        $mail->Body = $corps;

        $mail->send();
        return true;

    } catch (Exception $e) {
        log_message("  Erreur : " . $mail->ErrorInfo);
        return false;
    }
}

// ─────────────────────────────────────────
// ENVOI
// ─────────────────────────────────────────

log_message("=== Démarrage de l'envoi ===");

$total_envoye = 0;
$index = 0;

foreach ($comptes as $compte) {
    if ($index >= count($destinataires)) {
        log_message("Tous les destinataires ont été traités.");
        break;
    }

    $batch = array_slice($destinataires, $index, $LIMITE_PAR_BOITE);
    log_message("\n--- Compte : {$compte['email']} (" . count($batch) . " destinataires) ---");

    $envoyes = 0;
    foreach ($batch as $dest) {
        $succes = envoyer_email($compte, $dest, $sujet, $lettre);

        if ($succes) {
            log_message("  OK Envoyé à {$dest['prenom']} ({$dest['email']})");
            $envoyes++;
            $total_envoye++;
            $index++;

            // Délai aléatoire entre chaque email (30 à 90 secondes)
            $delai = rand(30, 90);
            log_message("  Attente {$delai}s...");
            sleep($delai);
        } else {
            log_message("  Echec pour {$dest['email']}");
            $index++;
        }
    }

    log_message("  → {$envoyes} email(s) envoyés avec {$compte['email']}");

    // Pause entre les comptes (2 à 5 minutes)
    if ($index < count($destinataires)) {
        $pause = rand(120, 300);
        log_message("\nPause {$pause}s avant le prochain compte...");
        sleep($pause);
    }
}

log_message("\n=== Terminé : {$total_envoye} email(s) envoyés au total ===");
