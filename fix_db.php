<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=smartride_db', 'root', '');
    
    echo "Checking bookings table...\n";
    $stmt = $pdo->query("DESCRIBE bookings");
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($cols);

    if (!in_array('driver_id', $cols)) {
        echo "Adding driver_id to bookings...\n";
        $pdo->exec("ALTER TABLE bookings ADD COLUMN driver_id INT NULL");
        $pdo->exec("ALTER TABLE bookings ADD CONSTRAINT fk_driver_booking FOREIGN KEY (driver_id) REFERENCES users(id)");
    }

    echo "Checking users table...\n";
    $stmt = $pdo->query("DESCRIBE users");
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($cols);

    if (!in_array('is_verified', $cols)) {
        echo "Adding is_verified to users...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN is_verified BOOLEAN DEFAULT FALSE");
    }
    if (!in_array('otp_code', $cols)) {
        echo "Adding otp_code to users...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN otp_code VARCHAR(6) NULL");
    }

    echo "Syncing seed data for driver_id...\n";
    // Set some default driver_ids for the completed bookings in seed data
    $pdo->exec("UPDATE bookings SET driver_id = (SELECT id FROM users WHERE role = 'driver' LIMIT 1) WHERE driver_id IS NULL");

    echo "DONE";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
