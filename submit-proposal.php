<?php
/**
 * ROCK6 Global R&D Group — Proposal Form Handler
 * 
 * Place this file at: /api/submit-proposal.php
 * 
 * Requirements:
 *   - PHP 7.4+
 *   - PHPMailer (composer require phpmailer/phpmailer) OR configure sendmail
 *   - MySQL/MariaDB for database storage
 *   - Set environment variables in .env or server config
 * 
 * Update your frontend JS fetch() call:
 *   await fetch('/api/submit-proposal.php', { method: 'POST', body: formData });
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// ---- CONFIGURATION ----
define('ADMIN_EMAIL',    getenv('ROCK6_ADMIN_EMAIL')    ?: 'admin@rock6global.com');
define('FROM_EMAIL',     getenv('ROCK6_FROM_EMAIL')     ?: 'noreply@rock6global.com');
define('FROM_NAME',      'ROCK6 Global R&D Group');
define('DB_HOST',        getenv('DB_HOST')              ?: 'localhost');
define('DB_NAME',        getenv('DB_NAME')              ?: 'rock6_db');
define('DB_USER',        getenv('DB_USER')              ?: 'rock6_user');
define('DB_PASS',        getenv('DB_PASS')              ?: '');
define('UPLOAD_DIR',     __DIR__ . '/../uploads/proposals/');
define('MAX_FILE_SIZE',  20 * 1024 * 1024); // 20MB
define('RATE_LIMIT_KEY', 'rl_' . md5($_SERVER['REMOTE_ADDR']));
define('RATE_LIMIT_MAX', 3); // max 3 submissions per hour per IP

// ---- HELPERS ----
function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function validateEmail(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function respondError(string $message, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

function respondSuccess(string $message): void {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => $message]);
    exit;
}

// ---- HONEYPOT CHECK ----
if (!empty($_POST['website'])) {
    // Silent success to fool bots
    respondSuccess('Proposal received successfully.');
}

// ---- RATE LIMITING (session-based; use Redis for production) ----
session_start();
$now = time();
if (!isset($_SESSION[RATE_LIMIT_KEY])) {
    $_SESSION[RATE_LIMIT_KEY] = ['count' => 0, 'window_start' => $now];
}
$rl = &$_SESSION[RATE_LIMIT_KEY];
if ($now - $rl['window_start'] > 3600) {
    $rl = ['count' => 0, 'window_start' => $now];
}
$rl['count']++;
if ($rl['count'] > RATE_LIMIT_MAX) {
    respondError('Too many submissions. Please try again in an hour.', 429);
}

// ---- VALIDATE REQUIRED FIELDS ----
$required = ['fullName', 'companyName', 'email', 'industry', 'investment', 'businessDescription'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        respondError("Missing required field: $field");
    }
}

// ---- SANITIZE INPUTS ----
$fullName            = sanitize($_POST['fullName']);
$companyName         = sanitize($_POST['companyName']);
$email               = sanitize($_POST['email']);
$phone               = sanitize($_POST['phone'] ?? '');
$industry            = sanitize($_POST['industry']);
$investment          = sanitize($_POST['investment']);
$businessDescription = sanitize($_POST['businessDescription']);
$message             = sanitize($_POST['message'] ?? '');

// ---- VALIDATE EMAIL ----
if (!validateEmail($email)) {
    respondError('Invalid email address provided.');
}

// ---- VALIDATE INDUSTRY WHITELIST ----
$validIndustries = ['energy','health','ai','infrastructure','fintech','edtech','logistics','cyber','other'];
if (!in_array($industry, $validIndustries, true)) {
    respondError('Invalid industry selected.');
}

// ---- VALIDATE INVESTMENT WHITELIST ----
$validInvestments = ['under-100k','100k-500k','500k-1m','1m-5m','5m-20m','over-20m'];
if (!in_array($investment, $validInvestments, true)) {
    respondError('Invalid investment range selected.');
}

// ---- HANDLE FILE UPLOAD ----
$uploadedFilePath = null;
$uploadedFileName = null;

if (!empty($_FILES['pitchDeck']['name'])) {
    $file = $_FILES['pitchDeck'];
    $allowedTypes = [
        'application/pdf',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation'
    ];
    $allowedExts = ['pdf', 'ppt', 'pptx'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        respondError('File upload failed. Please try again.');
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        respondError('File exceeds maximum size of 20MB.');
    }
    if (!in_array($mimeType, $allowedTypes) || !in_array($ext, $allowedExts)) {
        respondError('Invalid file type. Please upload a PDF or PPTX file.');
    }

    // Create upload dir if needed
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0750, true);
    }

    $safeFilename = date('Y-m-d_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = UPLOAD_DIR . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        respondError('Failed to save uploaded file.');
    }

    $uploadedFilePath = $destPath;
    $uploadedFileName = $file['name'];
}

// ---- STORE IN DATABASE ----
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Create table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS proposals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(255) NOT NULL,
            company_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            industry VARCHAR(100) NOT NULL,
            investment VARCHAR(50) NOT NULL,
            business_description TEXT NOT NULL,
            message TEXT,
            pitch_deck_path VARCHAR(500),
            pitch_deck_name VARCHAR(255),
            ip_address VARCHAR(45),
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('new','reviewed','shortlisted','declined') DEFAULT 'new',
            INDEX idx_email (email),
            INDEX idx_status (status),
            INDEX idx_submitted (submitted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $stmt = $pdo->prepare("
        INSERT INTO proposals 
            (full_name, company_name, email, phone, industry, investment, 
             business_description, message, pitch_deck_path, pitch_deck_name, ip_address)
        VALUES 
            (:full_name, :company_name, :email, :phone, :industry, :investment,
             :business_description, :message, :pitch_deck_path, :pitch_deck_name, :ip)
    ");

    $stmt->execute([
        ':full_name'             => $fullName,
        ':company_name'          => $companyName,
        ':email'                 => $email,
        ':phone'                 => $phone,
        ':industry'              => $industry,
        ':investment'            => $investment,
        ':business_description'  => $businessDescription,
        ':message'               => $message,
        ':pitch_deck_path'       => $uploadedFilePath,
        ':pitch_deck_name'       => $uploadedFileName,
        ':ip'                    => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $proposalId = $pdo->lastInsertId();

} catch (PDOException $e) {
    error_log('ROCK6 DB Error: ' . $e->getMessage());
    respondError('Database error. Please try again later.', 500);
}

// ---- SEND EMAILS ----
// Using PHP's built-in mail() function.
// For production, replace with PHPMailer or SendGrid for reliability.

$industryLabels = [
    'energy' => 'Energy & CleanTech',
    'health' => 'HealthTech & BioScience',
    'ai' => 'AI & Deep Tech',
    'infrastructure' => 'Infrastructure & Real Estate',
    'fintech' => 'Fintech & Finance',
    'edtech' => 'EdTech & Human Capital',
    'logistics' => 'Logistics & Supply Chain',
    'cyber' => 'Cybersecurity & Defense Tech',
    'other' => 'Other / Emerging Sector',
];
$investmentLabels = [
    'under-100k' => 'Under $100K',
    '100k-500k'  => '$100K – $500K',
    '500k-1m'    => '$500K – $1M',
    '1m-5m'      => '$1M – $5M',
    '5m-20m'     => '$5M – $20M',
    'over-20m'   => '$20M+',
];

$industryLabel  = $industryLabels[$industry] ?? $industry;
$investmentLabel = $investmentLabels[$investment] ?? $investment;

// Admin notification email
$adminSubject = "[ROCK6 Proposal #$proposalId] New Submission — $companyName ($industryLabel)";
$adminBody = "
New investment proposal received.

Proposal ID:  #$proposalId
Submitted:    " . date('Y-m-d H:i:s') . "

— APPLICANT DETAILS —
Full Name:    $fullName
Company:      $companyName
Email:        $email
Phone:        " . ($phone ?: 'Not provided') . "
Industry:     $industryLabel
Investment:   $investmentLabel

— BUSINESS DESCRIPTION —
$businessDescription

— ADDITIONAL MESSAGE —
" . ($message ?: 'None') . "

— PITCH DECK —
" . ($uploadedFileName ? "Uploaded: $uploadedFileName" : "Not uploaded") . "

— REVIEW THIS PROPOSAL —
Please log in to the admin panel or reply directly to this email.
";

$adminHeaders = [
    'From: ' . FROM_NAME . ' <' . FROM_EMAIL . '>',
    'Reply-To: ' . $fullName . ' <' . $email . '>',
    'X-Mailer: PHP/' . phpversion(),
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
];

@mail(ADMIN_EMAIL, $adminSubject, $adminBody, implode("\r\n", $adminHeaders));

// Confirmation email to applicant
$applicantSubject = "We've received your proposal — ROCK6 Global R&D Group";
$applicantBody = "
Dear $fullName,

Thank you for submitting your proposal to ROCK6 Global Research and Development Group.

We've received your application for $companyName in the $industryLabel sector and our team will review it carefully.

Here's a summary of your submission:

  Proposal ID:  #$proposalId
  Company:      $companyName
  Industry:     $industryLabel
  Investment:   $investmentLabel

What happens next:
  1. Our team will review your proposal within 5–7 business days.
  2. Shortlisted applicants will receive an invitation for a discovery call.
  3. We will communicate our decision with full transparency.

If you have any additional documents or information you'd like to share, feel free to reply to this email.

We look forward to learning more about what you're building.

Warm regards,
The ROCK6 Global Investment Team

—
ROCK6 Global Research and Development Group
proposals@rock6global.com
www.rock6global.com
";

$applicantHeaders = [
    'From: ' . FROM_NAME . ' <' . FROM_EMAIL . '>',
    'Reply-To: ' . FROM_EMAIL,
    'X-Mailer: PHP/' . phpversion(),
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
];

@mail($email, $applicantSubject, $applicantBody, implode("\r\n", $applicantHeaders));

// ---- SUCCESS ----
respondSuccess('Your proposal has been received. Check your email for confirmation.');
