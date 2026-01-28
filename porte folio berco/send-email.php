<?php
// Activer le rapport d'erreurs en développement
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Réponse JSON
header('Content-Type: application/json; charset=utf-8');

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupérer et nettoyer les données
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation des données
$errors = [];

if (empty($name)) {
    $errors[] = 'Le nom est requis';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email invalide';
}

if (empty($subject)) {
    $errors[] = 'Le sujet est requis';
}

if (empty($message)) {
    $errors[] = 'Le message est requis';
}

// Vérifier la longueur minimum
if (strlen($message) < 10) {
    $errors[] = 'Le message doit contenir au moins 10 caractères';
}

// Retourner les erreurs si validation échouée
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Protection contre le spam (vérifier les headers)
if (!empty($_POST['website'])) {
    // Champ caché pour piéger les bots
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide']);
    exit;
}

// Votre email
$to = 'ersanbercan13@gmail.com';

// En-têtes de l'email
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=UTF-8\r\n";
$headers .= "From: " . filter_var($email, FILTER_SANITIZE_EMAIL) . "\r\n";
$headers .= "Reply-To: " . filter_var($email, FILTER_SANITIZE_EMAIL) . "\r\n";

// Corps de l'email
$email_body = "
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5; }
        .header { background: linear-gradient(135deg, #00ff00, #00ff88); color: #000; padding: 20px; border-radius: 5px; }
        .content { background: white; padding: 20px; margin: 20px 0; border-radius: 5px; }
        .field { margin-bottom: 15px; }
        .label { font-weight: bold; color: #00ff00; }
        .footer { font-size: 12px; color: #666; text-align: center; padding-top: 20px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>📧 Nouveau message du portfolio</h2>
        </div>
        <div class='content'>
            <div class='field'>
                <span class='label'>Nom:</span><br>
                " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "
            </div>
            <div class='field'>
                <span class='label'>Email:</span><br>
                " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "
            </div>
            <div class='field'>
                <span class='label'>Sujet:</span><br>
                " . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "
            </div>
            <div class='field'>
                <span class='label'>Message:</span><br>
                " . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . "
            </div>
        </div>
        <div class='footer'>
            <p>Message envoyé via le formulaire de contact du portfolio</p>
        </div>
    </div>
</body>
</html>
";

// Envoyer l'email
if (mail($to, "[Portfolio] " . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'), $email_body, $headers)) {
    // Envoyer aussi une copie au visiteur
    $reply_headers = "MIME-Version: 1.0\r\n";
    $reply_headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $reply_headers .= "From: noreply@portfolio.local\r\n";
    
    $reply_body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .success { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='success'>
                <h3>✅ Message reçu</h3>
                <p>Merci pour votre message! Je vous répondrai dans les plus brefs délais.</p>
                <p><strong>Cordialement,<br>Ersan Bercan</strong></p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    mail($email, "Confirmation: Votre message a été reçu", $reply_body, $reply_headers);
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Votre message a été envoyé avec succès!'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'envoi. Veuillez réessayer.'
    ]);
}
?>
