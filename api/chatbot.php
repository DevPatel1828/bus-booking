include '../includes/auth_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) {
    echo json_encode(['reply' => "I'm sorry, I can't help you if you're not logged in properly."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$message = isset($data['message']) ? strtolower(trim($data['message'])) : '';

if (!$message) {
    echo json_encode(['reply' => "I'm here! What can I help you with today?"]);
    exit;
}

$reply = "I'm still learning about the MIT campus! You can ask me about vehicles, drivers, how to book, or safety features.";

// 1. Fleet & Vehicle Intelligent Queries
if (preg_match('/\b(vehicle|buggy|car|rickshaw|scooter|available)\b/', $message)) {
    try {
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM vehicles GROUP BY status");
        $stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $available = $stats['available'] ?? 0;
        $active = ($stats['available'] ?? 0) + ($stats['assigned'] ?? 0) + ($stats['on_way'] ?? 0);
        
        $reply = "We currently have {$active} active vehicles in the fleet. Right now, **{$available} are available** for immediate booking. You can choose from Buggies, Swift Dzires, or E-scooters!";
    } catch (Exception $e) { $reply = "I'm having trouble seeing the fleet right now, but usually we have 5-7 vehicles active!"; }
}

// 2. Driver Related Queries
elseif (preg_match('/\b(driver|pilot|who is driving)\b/', $message)) {
    try {
        $stmt = $pdo->query("SELECT name FROM users WHERE role = 'driver' LIMIT 3");
        $drivers = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $names = implode(', ', $drivers);
        $reply = "Our professional driver team includes {$names}, and others. They are all trained for campus safety and eco-friendly driving!";
    } catch (Exception $e) { $reply = "All our drivers are certified MIT campus staff members."; }
}

// 3. Routing & Location Knowledge
elseif (preg_match('/\b(where|route|go|location|pickup|drop)\b/', $message)) {
    $reply = "MIT SmartRide covers the entire campus! Popular routes include **Main Gate to Library**, **Hostel Blocks to Academic Block**, and the **Sports Complex**. Just enter your landmarks in the booking tab!";
}

// 4. Booking & Process
elseif (preg_match('/\b(book|how to|reserve|request)\b/', $message)) {
    $reply = "It's easy! Go to the 'Book' tab, enter your pickup/drop points, select your preferred vehicle type, and hit 'Confirm'. The system will automatically dispatch the nearest driver.";
}

// 5. Security & SOS
elseif (preg_match('/\b(sos|emergency|safety|danger|help|panic)\b/', $message)) {
    $reply = "Your safety is our priority. If you feel unsafe, tap the **Red Shield Icon** on the bottom left. It will instantly send your GPS coordinates to Campus Security and alert all nearby drivers.";
}

// 6. Cost & Policy
elseif (preg_match('/\b(cost|price|free|pay|money)\b/', $message)) {
    $reply = "MIT SmartRide is a **100% Free Service** for all students and faculty. No hidden charges, just eco-friendly campus travel!";
}

// 7. General Greetings
elseif (preg_match('/\b(hi|hello|hey|who are you)\b/', $message)) {
    $salutation = ($auth['role'] == 'faculty') ? "Professor" : "Student";
    $reply = "Hello {$salutation}! 👋 I'm the MIT SmartRide Assistant. I can help you with vehicle availability, driver info, and campus routing. What's on your mind?";
}

echo json_encode(['reply' => $reply]);
