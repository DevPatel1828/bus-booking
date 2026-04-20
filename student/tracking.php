<?php
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

// Parallel Session Check: Strictly Student Only
if (!isset($_SESSION['student_user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$active_user_id = $_SESSION['student_user_id'];
$active_name = $_SESSION['student_name'] ?? 'Student';
$active_id_no = $_SESSION['student_id_no'] ?? 'N/A';
$current_role = 'student';

// Find active booking for the user
$booking = null;
$stmt = $pdo->prepare("
    SELECT b.*, v.vehicle_number, v.type as v_type, u.name as driver_name, u.phone as driver_phone
    FROM bookings b
    LEFT JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN users u ON v.driver_id = u.id
    WHERE b.user_id = ? AND b.status IN ('assigned', 'on_way')
    ORDER BY b.id DESC LIMIT 1
");
$stmt->execute([$active_user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: home.php');
    exit;
}

$show_nav = false; 
include $root_prefix . 'includes/header.php';
?>

<!-- Leaflet Routing Machine -->
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css" />
<script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>

<div style="height: 100vh; position: relative; overflow: hidden; display: flex; flex-direction: column;">
    <!-- Map Container -->
    <div id="map" style="flex: 1; width: 100%; z-index: 1;"></div>

    <!-- Floating ETA Badge -->
    <div style="position: absolute; top: 100px; left: 20px; z-index: 1000;">
        <div class="glass animate-fade-in" style="padding: 1rem; border-radius: 1.5rem; display: flex; align-items: center; gap: 12px; border: 1px solid rgba(255,255,255,0.4); box-shadow: var(--shadow-lg);">
            <div style="background: var(--primary-color); width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white;">
                <i data-lucide="clock" style="width: 24px;"></i>
            </div>
            <div>
                <div id="eta-text" style="font-size: 1.25rem; font-weight: 800; color: var(--text-primary);">Calculating...</div>
                <div id="distance-text" style="font-size: 0.75rem; color: var(--text-secondary); font-weight: 600;">Mapping best route</div>
            </div>
        </div>
    </div>

    <!-- Ride Status Header -->
    <div style="position: absolute; top: 20px; left: 20px; right: 20px; z-index: 1000;">
        <div class="glass" style="padding: 0.85rem 1.25rem; border-radius: 1.25rem; display: flex; align-items: center; justify-content: space-between; border: 1px solid rgba(255,255,255,0.3);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div id="pulsating-dot" style="background: #10b981; width: 10px; height: 10px; border-radius: 50%; animation: pulse 2s infinite;"></div>
                <span id="status-label" style="font-weight: 800; font-size: 0.9rem; letter-spacing: 0.5px;">DRIVER EN ROUTE</span>
            </div>
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-secondary);"><?php echo $booking['vehicle_number']; ?></div>
        </div>
    </div>

    <!-- Bottom Driver Info Panel -->
    <div class="glass" style="position: absolute; bottom: 0; left: 0; right: 0; padding: 2rem 1.5rem; border-top-left-radius: 2.5rem; border-top-right-radius: 2.5rem; z-index: 1001; box-shadow: 0 -10px 40px rgba(0,0,0,0.1);">
        <div style="width: 50px; height: 5px; background: rgba(0,0,0,0.1); border-radius: 50px; margin: -1rem auto 1.5rem;"></div>
        
        <div style="display: flex; align-items: center; gap: 1.25rem; margin-bottom: 2rem;">
            <div style="width: 70px; height: 70px; border-radius: 1.25rem; overflow: hidden; border: 3px solid white; box-shadow: var(--shadow-md);">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($booking['driver_name']); ?>&background=4f46e5&color=fff&size=128" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div style="flex: 1;">
                <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 2px;"><?php echo htmlspecialchars($booking['driver_name']); ?></h3>
                <div style="display: flex; align-items: center; gap: 6px; font-size: 0.85rem; color: var(--text-secondary);">
                    <div style="display: flex; color: #fbbf24;"><i data-lucide="star" style="width: 14px; fill: currentColor;"></i></div>
                    <span style="font-weight: 700; color: var(--text-primary);">4.9</span> 
                    <span>• Verified Professional</span>
                </div>
            </div>
            <div style="text-align: right;">
                <div style="background: #f1f5f9; padding: 6px 12px; border-radius: 10px; font-family: monospace; font-weight: 800; border: 1px solid #e2e8f0;"><?php echo $booking['vehicle_number']; ?></div>
                <div style="font-size: 0.7rem; color: var(--text-secondary); margin-top: 4px; font-weight: 600; text-transform: uppercase;"><?php echo str_replace('_', ' ', $booking['v_type']); ?></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
            <a href="tel:<?php echo $booking['driver_phone']; ?>" class="btn btn-outline" style="border-radius: 1rem; padding: 1rem;"><i data-lucide="phone"></i> Call Driver</a>
            <button onclick="toggleDriverChat(true)" class="btn btn-primary" style="border-radius: 1rem; padding: 1rem; background: var(--secondary-color); position: relative;">
                <i data-lucide="message-square"></i> Chat
                <div id="unread-badge" style="display: none; position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; width: 22px; height: 22px; border-radius: 50%; font-size: 0.7rem; align-items: center; justify-content: center; border: 2px solid white; font-weight: 800;">0</div>
            </button>
        </div>

        <div style="background: rgba(79, 70, 229, 0.05); padding: 1.25rem; border-radius: 1.5rem; border: 1px dashed var(--primary-color);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="font-size: 0.7rem; font-weight: 800; color: var(--primary-color); text-transform: uppercase;">Ride Security PIN</div>
                    <div style="font-size: 1.75rem; font-weight: 900; letter-spacing: 5px; color: var(--primary-color);" id="ride-pin">7A29</div>
                </div>
                <div style="text-align: right; max-width: 150px; font-size: 0.75rem; color: var(--text-secondary); line-height: 1.4;">
                    Share this PIN with the driver to safely start your trip.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let map;
    let driverMarker, userMarker, dropMarker;
    let routingControl;
    let isTracking = true;

    const icons = {
        user: L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/1673/1673221.png', iconSize: [35, 35], iconAnchor: [17, 35] }),
        driver: L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/3063/3063822.png', iconSize: [45, 45], iconAnchor: [22, 22] }),
        destination: L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png', iconSize: [35, 35], iconAnchor: [17, 35] })
    };

    function initMap() {
        map = L.map('map', { zoomControl: false }).setView([18.5204, 73.8567], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        // Initialize markers
        userMarker = L.marker([0,0], {icon: icons.user}).addTo(map);
        driverMarker = L.marker([0,0], {icon: icons.driver}).addTo(map);
        dropMarker = L.marker([0,0], {icon: icons.destination}).addTo(map);

        // Initialize Routing with premium MIT theme
        routingControl = L.Routing.control({
            waypoints: [],
            routeWhileDragging: false,
            addWaypoints: false,
            draggableWaypoints: false,
            fitSelectedRoutes: false,
            show: false, // Hide the text instructions
            lineOptions: {
                styles: [{ color: '#4f46e5', opacity: 0.6, weight: 6 }]
            }
        }).addTo(map);

        pollTrackingData();
        setInterval(pollTrackingData, 3000);
    }

    async function pollTrackingData() {
        if (!isTracking) return;
        try {
            const response = await fetch(`../api/get_tracking_data.php?role=${currentRole}`);
            const data = await response.json();

            if (data.status === 'completed') {
                isTracking = false;
                window.location.href = 'history.php';
                return;
            }

            if (data.status === 'no_active_ride') {
                window.location.href = 'home.php';
                return;
            }

            // Update Positions
            const dPos = [data.driver.lat, data.driver.lng];
            const pPos = [data.pickup.lat, data.pickup.lng];
            const dropPos = [data.drop.lat, data.drop.lng];

            // Update Markers
            driverMarker.setLatLng(dPos);
            userMarker.setLatLng(pPos);
            dropMarker.setLatLng(dropPos);

            // Update Routing Path
            const target = data.status === 'assigned' ? pPos : dropPos;
            document.getElementById('status-label').innerText = data.status === 'assigned' ? 'DRIVER ARRIVING' : 'EN ROUTE TO DESTINATION';
            
            routingControl.setWaypoints([
                L.latLng(dPos[0], dPos[1]),
                L.latLng(target[0], target[1])
            ]);

            // ETA and Distance Calculation
            routingControl.on('routesfound', function(e) {
                const routes = e.routes;
                const summary = routes[0].summary;
                const distKm = summary.totalDistance / 1000;
                const timeMin = Math.round(summary.totalTime / 60) + 2; // +2 for buffer
                
                document.getElementById('eta-text').innerText = timeMin + ' min';
                document.getElementById('distance-text').innerText = distKm.toFixed(1) + ' km away';
            });

            // Smooth Map Zooming
            const bounds = L.latLngBounds([dPos, target]);
            map.fitBounds(bounds, { padding: [100, 100], maxZoom: 17 });

        } catch (error) {
            console.error('Tracking Error:', error);
        }
    }


    const currentRole = 'student';
    const bookingId = <?php echo $booking['id']; ?>;
    let lastMsgId = 0;
    let isDriverChatOpen = false;

    function toggleDriverChat(open) {
        isDriverChatOpen = open;
        const modal = document.getElementById('driver-chat-modal');
        modal.style.transform = open ? 'translateY(0)' : 'translateY(100%)';
        if (open) {
            document.getElementById('unread-badge').style.display = 'none';
            document.getElementById('unread-badge').innerText = '0';
            scrollToBottom();
        }
    }

    async function sendMessage() {
        const input = document.getElementById('driver-chat-input');
        const text = input.value.trim();
        if (!text) return;

        input.value = '';
        try {
            const response = await fetch('../api/send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ booking_id: bookingId, message: text, role: currentRole })
            });
            const result = await response.json();
            if (result.success) {
                pollChat(); // Immediate poll to show sent message
            }
        } catch (e) { console.error('Chat error:', e); }
    }

    async function pollChat() {
        try {
            const response = await fetch(`../api/get_messages.php?booking_id=${bookingId}&last_id=${lastMsgId}&role=${currentRole}`);
            const data = await response.json();
            
            if (data.success && data.messages.length > 0) {
                const container = document.getElementById('driver-chat-feed');
                let newMsgs = 0;

                data.messages.forEach(msg => {
                    const isMe = msg.sender_id == data.current_uid;
                    const div = document.createElement('div');
                    div.style.display = 'flex';
                    div.style.justifyContent = isMe ? 'flex-end' : 'flex-start';
                    div.style.marginBottom = '12px';
                    
                    div.innerHTML = `
                        <div style="max-width: 80%; padding: 10px 14px; border-radius: 16px; font-size: 0.9rem; 
                             ${isMe ? 'background: var(--primary-color); color: white; border-bottom-right-radius: 4px;' : 'background: #f1f5f9; color: var(--text-primary); border-bottom-left-radius: 4px;'}">
                            ${msg.message}
                            <div style="font-size: 0.65rem; margin-top: 4px; opacity: 0.7; text-align: ${isMe ? 'right' : 'left'}">
                                ${new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                            </div>
                        </div>
                    `;
                    container.appendChild(div);
                    lastMsgId = Math.max(lastMsgId, msg.id);
                    if (!isMe) newMsgs++;
                });

                if (!isDriverChatOpen && newMsgs > 0) {
                    const badge = document.getElementById('unread-badge');
                    badge.style.display = 'flex';
                    badge.innerText = parseInt(badge.innerText) + newMsgs;
                }
                
                scrollToBottom();
            }
        } catch (e) { console.error('Poll error:', e); }
    }

    function scrollToBottom() {
        const container = document.getElementById('driver-chat-feed');
        container.scrollTop = container.scrollHeight;
    }

    // Initialize polling
    setInterval(pollChat, 3000);
    pollChat();

    // Prevent enter from refreshing page
    document.getElementById('driver-chat-input')?.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            sendMessage();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        initMap();
        lucide.createIcons();
    });
</script>

<!-- Chat Modal Overlay -->
<div id="driver-chat-modal" class="glass" style="position: fixed; inset: 0; z-index: 2000; transform: translateY(100%); transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column;">
    <div style="padding: 1.5rem; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(0,0,0,0.05);">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 40px; height: 40px; border-radius: 12px; overflow: hidden; border: 2px solid white;">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($booking['driver_name']); ?>&background=4f46e5&color=fff" style="width: 100%; height: 100%;">
            </div>
            <div>
                <div style="font-weight: 800; font-size: 1rem;"><?php echo htmlspecialchars($booking['driver_name']); ?></div>
                <div style="font-size: 0.7rem; color: #10b981; font-weight: 700;">Online • Driver</div>
            </div>
        </div>
        <button onclick="toggleDriverChat(false)" style="background: rgba(0,0,0,0.05); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: none; color: var(--text-primary);">
            <i data-lucide="x" style="width: 20px;"></i>
        </button>
    </div>

    <div id="driver-chat-feed" style="flex: 1; overflow-y: auto; padding: 1.5rem; scroll-behavior: smooth;">
        <!-- Messages will be injected here -->
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="font-size: 0.7rem; color: var(--text-secondary); background: rgba(0,0,0,0.03); display: inline-block; padding: 4px 12px; border-radius: 12px; font-weight: 600;">
                Chat started with your driver
            </div>
        </div>
    </div>

    <div style="padding: 1.5rem; padding-bottom: calc(1.5rem + env(safe-area-inset-bottom)); border-top: 1px solid rgba(0,0,0,0.05); background: white;">
        <div style="display: flex; gap: 10px; align-items: center; background: #f8fafc; padding: 8px; border-radius: 1.25rem; border: 1px solid #e2e8f0;">
            <input id="driver-chat-input" type="text" placeholder="Type a message..." style="flex: 1; background: transparent; border: none; padding: 8px 12px; font-size: 0.9rem; outline: none; font-weight: 600;">
            <button onclick="sendMessage()" style="background: var(--primary-color); color: white; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: none; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);">
                <i data-lucide="send" style="width: 20px;"></i>
            </button>
        </div>
    </div>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>

