<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$input = json_decode(file_get_contents('php://input'), true);
$reportId = $input['id'] ?? null;
$newStatus = $input['status'] ?? null;

if (!$reportId || !$newStatus) {
    echo json_encode(["success" => false, "message" => "Missing report ID or status."]);
    exit;
}

try {
    // Get the report details
    $stmt = $db->prepare("SELECT category, description, email FROM reports WHERE id = :id");
    $stmt->bindParam(':id', $reportId);
    $stmt->execute();
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$report) {
        echo json_encode(["success" => false, "message" => "Report not found."]);
        exit;
    }

    // Check if the reporter provided an email
    if (empty($report['email'])) {
        echo json_encode(["success" => true, "message" => "No email provided for this report. Notification skipped."]);
        exit;
    }

    // Create email content
    $to = $report['email'];
    $subject = "Update on Your Report: " . $report['category'];
    $message = "
Hello,

The status of your reported issue has been updated.

Category: " . $report['category'] . "
Description: " . $report['description'] . "
New Status: " . $newStatus . "

Thank you for helping improve our community.

- Town Services Team
";

    $headers = "From: noreply@yourtown.org\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Send the email
    if (mail($to, $subject, $message, $headers)) {
        echo json_encode(["success" => true, "message" => "Status updated and email notification sent."]);
    } else {
        echo json_encode(["success" => false, "message" => "Status updated but failed to send email."]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>