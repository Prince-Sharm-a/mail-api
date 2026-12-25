<?php
date_default_timezone_set('Asia/Kolkata');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS'){
    http_response_code(200);
    exit();
}

header('Content-Type: application/json');

$envFile = __DIR__ . '/.env';

if (file_exists($envFile)) {
    $env = parse_ini_file($envFile);

    foreach ($env as $key => $value) {
        putenv("$key=$value");
    }
}

$mail_to = getenv('MAIL_TO');

try {

    $input = json_decode(file_get_contents("php://input"), true);

    $field_first_name = $input['name'] ?? $_POST['name'] ?? '';
    $field_email = $input['email'] ?? $_POST['email'] ?? '';
    $field_phone = $input['phone'] ?? $_POST['phone'] ?? '';
    $field_company = $input['company'] ?? $_POST['company'] ?? '';
    $field_products = $input['products'] ?? $_POST['products'] ?? '';
    $field_subject = $input['subject'] ?? $_POST['subject'] ?? '';
    $field_message = $input['message'] ?? $_POST['message'] ?? '';

    if (empty($field_email) || empty($field_phone)) {
        throw new Exception("Phone and Email are required");
    }
    
    if (isset($_POST['from'])) {
        $subject = 'Forge Apps '.$_POST['from'].' '.(empty($field_subject) ? 'Query' : '').' Message - '.$field_first_name;
    } else {
        $subject = 'Forge Apps Website '.(empty($field_subject) ? 'Query' : '').' Message - '.$field_first_name;
    }

    $body_message = "From: $field_first_name\n";
    $body_message .= "E-mail: $field_email\n";
    $body_message .= "Phone: $field_phone\n";
    $body_message .= "Company: $field_company\n";

    if (!empty($field_products)) {
        $body_message .= "Products: $field_products\n";
    }

    if (!empty($field_subject)) {
        $body_message .= "Subject: $field_subject\n";
    }

    if (!empty($field_message)) {
        $body_message .= "Message: $field_message\n";
    }

    $log  = "----------------------\n";
    $log .= date("Y-m-d H:i:s")."\n";
    $log .= $body_message;

    // if (!file_put_contents("leads.txt", $log, FILE_APPEND)) {
    //     throw new Exception("Failed to write log file");
    // }
    $senderEmail = getenv('MAIL_FROM');

    $headers = "From: Forge Apps Contact <$senderEmail>\r\n";
    $headers .= "Reply-To: $field_email\r\n";

    // Send mail
    if (!mail($mail_to, $subject, $body_message, $headers)) {
        throw new Exception("Mail sending failed");
    }

    // Success response
    echo json_encode([
        "success" => true,
        "message" => ""
    ]);
    exit();

} catch (Exception $e) {

    // Error response
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
    exit();
}
?>