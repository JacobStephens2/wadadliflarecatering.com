<?php
/**
 * Quote lead inspection CLI report.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/includes/db.php';

/** Replace each C0 control and DEL so a stored field cannot change the terminal. */
function neutralize_lead_field(mixed $value): string
{
    $printed = preg_replace('/[\x00-\x1F\x7F]/', ' ', (string) $value);
    if (!is_string($printed)) {
        throw new RuntimeException('Stored lead field could not be printed');
    }
    return $printed;
}

try {
    $pdo = open_database();
    // Count total leads
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM quote_requests");
    $count = $stmt->fetch();
    $total = $count['total'] ?? 0;

    echo "Total leads in quote_requests table: " . $total . "\n\n";

    if ($total > 0) {
        // Get all leads
        $stmt = $pdo->query("SELECT id, name, email, phone, event_type, event_date, guest_count, location, submitted_at FROM quote_requests ORDER BY submitted_at DESC");
        $leads = $stmt->fetchAll();

        echo "Leads:\n";
        echo str_repeat("=", 80) . "\n";
        foreach ($leads as $lead) {
            echo "ID: " . neutralize_lead_field($lead['id']) . "\n";
            echo "Name: " . neutralize_lead_field($lead['name']) . "\n";
            echo "Email: " . neutralize_lead_field($lead['email']) . "\n";
            echo "Phone: " . neutralize_lead_field($lead['phone'] ?: 'N/A') . "\n";
            echo "Event Type: " . neutralize_lead_field($lead['event_type'] ?: 'N/A') . "\n";
            echo "Event Date: " . neutralize_lead_field($lead['event_date'] ?: 'N/A') . "\n";
            echo "Guest Count: " . neutralize_lead_field($lead['guest_count'] ?: 'N/A') . "\n";
            echo "Location: " . neutralize_lead_field($lead['location'] ?: 'N/A') . "\n";
            echo "Submitted: " . neutralize_lead_field($lead['submitted_at']) . "\n";
            echo str_repeat("-", 80) . "\n";
        }
    } else {
        echo "No leads found in the quote_requests table.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
