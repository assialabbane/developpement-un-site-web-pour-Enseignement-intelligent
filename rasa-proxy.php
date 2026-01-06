<?php
// Active la journalisation des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 0); // Ne pas afficher les erreurs aux utilisateurs
ini_set('log_errors', 1);
ini_set('error_log', 'rasa_proxy_errors.log');

// Autorise CORS pour les requêtes
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Journaliser la requête pour le débogage
$logFile = 'rasa_requests.log';
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Nouvelle requête reçue\n", FILE_APPEND);

// Gestion des requêtes OPTIONS (pre-flight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Récupère le contenu JSON envoyé par le client
$inputJSON = file_get_contents('php://input');
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Données reçues: " . $inputJSON . "\n", FILE_APPEND);

$input = json_decode($inputJSON, true);

// Vérification de la validité des données reçues
if (!$input || !isset($input['message']) || !isset($input['sessionId'])) {
    $errorMsg = 'Données requises manquantes';
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - ERREUR: " . $errorMsg . "\n", FILE_APPEND);
    echo json_encode(['error' => $errorMsg]);
    exit;
}

$message = $input['message'];
$sessionId = $input['sessionId'];

// Configuration de l'URL du serveur Rasa - AJUSTEZ CETTE URL SELON VOTRE CONFIGURATION
// Si votre serveur Rasa est sur un autre hôte/port, modifiez cette URL
$rasaEndpoint = "http://localhost:5005/webhooks/rest/webhook";

file_put_contents($logFile, date('Y-m-d H:i:s') . " - Tentative de connexion à: " . $rasaEndpoint . "\n", FILE_APPEND);

// Préparation de la requête à envoyer à Rasa
$rasaData = [
    'sender' => $sessionId,
    'message' => $message
];

// Initialisation de cURL avec un timeout raisonnable
$ch = curl_init($rasaEndpoint);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($rasaData));
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Timeout de 10 secondes
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); // Timeout de connexion de 5 secondes

// En environnement de développement, on peut ignorer les erreurs SSL
// À RETIRER EN PRODUCTION !
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

// Exécution de la requête
$rasaResponse = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Journalisation de la réponse/erreur
if ($error) {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - ERREUR cURL: " . $error . "\n", FILE_APPEND);
}
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Code HTTP: " . $httpCode . "\n", FILE_APPEND);
if ($rasaResponse) {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Réponse: " . $rasaResponse . "\n", FILE_APPEND);
}

// Gestion des erreurs
if ($error) {
    // Vérifier si c'est une erreur de connexion - serveur Rasa probablement éteint
    if (strpos($error, "Failed to connect") !== false || strpos($error, "Connection refused") !== false) {
        // Réponse de secours en mode développement
        $fallbackResponse = [
            'reply' => "Le serveur Rasa n'est pas disponible actuellement. Veuillez réessayer plus tard ou contacter l'administrateur du site."
        ];
        echo json_encode($fallbackResponse);
    } else {
        echo json_encode(['error' => 'Erreur de connexion: ' . $error]);
    }
    exit;
}

if ($httpCode != 200) {
    echo json_encode(['error' => 'Erreur Rasa: Code HTTP ' . $httpCode]);
    exit;
}

// Traitement de la réponse de Rasa
$responseData = json_decode($rasaResponse, true);
$reply = "";

if (is_array($responseData) && count($responseData) > 0) {
    foreach ($responseData as $response) {
        if (isset($response['text'])) {
            $reply .= $response['text'] . " ";
        }
    }
    $reply = trim($reply);
} else {
    $reply = "Je suis désolé, je n'ai pas compris votre demande. Pourriez-vous reformuler?";
}

// Renvoie la réponse au client
echo json_encode(['reply' => $reply]);

// Journalisation finale
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Requête traitée avec succès\n\n", FILE_APPEND);
?>
