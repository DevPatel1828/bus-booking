<?php
session_start();
$root_prefix = '../';
include $root_prefix . 'includes/db.php';
$is_driver_panel = true;

if (!isset($_SESSION['driver_user_id']) || $_SESSION['driver_role'] != 'driver') {
    header('Location: ../auth/driver_login.php');
    exit;
}

// Find vehicle assigned to this driver
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE driver_id = ?");
$stmt->execute([$_SESSION['driver_user_id']]);
$vehicle = $stmt->fetch();

$page_class = 'full-width-panel driver-page';
$show_nav = false; 
include $root_prefix . 'includes/header.php';
?>

<style>
    .driver-header {
        position: absolute;
        top: 20px;
        left: 20px;
        right: 20px;
        z-index: 1100;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 1.5rem;
        border-radius: 1.25rem;
        border: 1px solid rgba(255,255,255,0.3);
    }
    .driver-panel-card {
        position: absolute;
        bottom: 20px;
        left: 20px;
        right: 20px;
        z-index: 1050;
        border-radius: 2rem;
        padding: 1.5rem;
        max-height: 45vh;
        overflow-y: auto;
        border: 1px solid rgba(255,255,255,0.4);
    }
    .ride-card {
        background: rgba(255, 255, 255, 0.4);
        border: 1px solid rgba(255,255,255,0.5);
        border-radius: 1.25rem;
        padding: 1.25rem;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
    }
    .ride-card:hover { border-color: var(--primary-color); transform: translateY(-2px); }
</style>

<div style="height: 100vh; width: 100vw; position: relative; overflow: hidden; background: #0f172a;">
    <!-- Floating Luxury Header -->
    <div class="glass driver-header">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="background: var(--primary-color); padding: 8px; border-radius: 10px; color: white;">
                <i data-lucide="shield-check" style="width: 20px;"></i>
            </div>
            <div>
                <h3 style="font-weight: 800; font-size: 1rem; color: var(--text-primary); margin: 0;">Driver Command</h3>
                <div style="font-size: 0.65rem; color: var(--text-secondary); font-weight: 600; text-transform: uppercase;"><?php echo $vehicle ? $vehicle['vehicle_number'] : "Awaiting Vehicle"; ?></div>
            </div>
        </div>
        
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div id="sync-indicator" style="display: flex; align-items: center; gap: 6px; background: rgba(16, 185, 129, 0.1); padding: 6px 12px; border-radius: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <div style="width: 6px; height: 6px; background: #10b981; border-radius: 50%; animation: pulse 2s infinite;"></div>
                <span id="sync-text" style="font-size: 0.7rem; font-weight: 800; color: #10b981;">LIVE</span>
            </div>
            <a href="../auth/driver_logout.php" style="color: var(--text-secondary);"><i data-lucide="log-out" style="width: 20px;"></i></a>
        </div>
    </div>

    <!-- Background Map -->
    <div id="driver-map" style="position: absolute; inset: 0; z-index: 1;"></div>

    <!-- Responsive Interface Panel -->
    <div class="glass driver-panel-card animate-fade-in">
        <div style="width: 40px; height: 4px; background: rgba(0,0,0,0.1); border-radius: 10px; margin: -0.5rem auto 1.5rem;"></div>
        
        <?php if (!$vehicle): ?>
            <div style="text-align: center; padding: 2rem 0;">
                <i data-lucide="alert-circle" style="width: 48px; height: 48px; color: #ef4444; margin-bottom: 1rem;"></i>
                <h3 style="font-weight: 800;">System Offline</h3>
                <p style="color: var(--text-secondary); font-size: 0.85rem;">Assign a vehicle in the Admin Panel to begin.</p>
            </div>
        <?php else: ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h4 style="font-weight: 800; font-size: 1.1rem;">Incoming Operations</h4>
                <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-secondary);" id="last-ping">Syncing GPS...</div>
            </div>

            <div id="rides-container" style="display: flex; flex-direction: column; gap: 1rem;">
                <!-- Rides loaded here via polling -->
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    let map, marker;
    let currentLat = 18.5204;
    let currentLng = 73.8567;
    let watchId;
    const vehicleId = <?php echo $vehicle ? $vehicle['id'] : 'null'; ?>;

    document.addEventListener('DOMContentLoaded', () => {
        lucide.createIcons();

        // Init Map
        map = L.map('driver-map', { zoomControl: false }).setView([currentLat, currentLng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
        
        setTimeout(() => { map.invalidateSize(); }, 500); // Force map to recalculate its container size

        const buggyIcon = L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/3063/3063822.png', iconSize: [40, 40] });
        marker = L.marker([currentLat, currentLng], {icon: buggyIcon}).addTo(map);

        // Geolocation Engine
        if (navigator.geolocation && vehicleId) {
            watchId = navigator.geolocation.watchPosition((position) => {
                currentLat = position.coords.latitude;
                currentLng = position.coords.longitude;
                
                // Update map
                marker.setLatLng([currentLat, currentLng]);
                map.panTo([currentLat, currentLng]);

                // Send to backend
                fetch('../api/update_location.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ lat: currentLat, lng: currentLng })
                })
                .then(r => r.json())
                .then(res => {
                    document.getElementById('last-ping').innerText = 'Last Sync: ' + res.sync_time;
                    document.getElementById('sync-indicator').style.background = 'rgba(16, 185, 129, 0.2)';
                })
                .catch(err => {
                    document.getElementById('sync-text').innerText = 'OFFLINE';
                    document.getElementById('sync-indicator').style.background = 'rgba(239, 68, 68, 0.2)';
                });

            }, (error) => {
                console.error("GPS Error: ", error);
            }, { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 });
        }

        // Poll for Rides
        if (vehicleId) {
            setInterval(fetchRides, 3000);
            fetchRides();
        }
    });

    async function fetchRides() {
        if (!vehicleId) return;
        try {
            const response = await fetch('../api/sync_driver.php');
            const data = await response.json();
            const container = document.getElementById('rides-container');
            
            let html = '';
            
            // 1. ALL Active Rides Section
            if (data.assigned && data.assigned.length > 0) {
                html += '<div style="font-weight: 800; font-size: 0.7rem; color: var(--primary-color); margin-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Active Missions</div>';
                data.assigned.forEach(r => {
                    html += `
                    <div class="ride-card" style="border-left: 4px solid var(--primary-color);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                            <div>
                                <div style="font-weight: 800; font-size: 1rem;">${r.user_name}</div>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);">${r.vehicle_number || 'SYNCING...'}</div>
                            </div>
                            <div class="badge" style="background: rgba(79, 102, 241, 0.1); color: var(--primary-color); border: 1px solid rgba(79, 102, 241, 0.2);">${r.status.toUpperCase()}</div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 1.25rem;">
                            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem;">
                                <i data-lucide="navigation" style="width: 14px; color: var(--secondary-color);"></i>
                                <span style="font-weight: 600;">Pickup: ${r.pickup_loc}</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem;">
                                <i data-lucide="map-pin" style="width: 14px; color: var(--accent-color);"></i>
                                <span style="font-weight: 600;">Drop: ${r.drop_loc}</span>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 8px;">
                            ${r.status == 'assigned' ? `<button onclick="handleAction(${r.id}, 'arrive')" class="btn btn-secondary" style="flex: 1; padding: 0.6rem; font-size: 0.8rem;">Arrived</button>` : ''}
                            <button onclick="handleAction(${r.id}, 'complete')" class="btn btn-primary" style="flex: 1; padding: 0.6rem; font-size: 0.8rem;">Finish</button>
                            <button onclick="openDriverChat(${r.id}, '${r.user_name}')" class="btn btn-outline" style="width: 42px; height: 38px; display: flex; align-items: center; justify-content: center; position: relative;">
                                <i data-lucide="message-square" style="width: 18px;"></i>
                                <div id="badge-ride-${r.id}" style="display: none; position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; width: 18px; height: 18px; border-radius: 50%; font-size: 0.6rem; align-items: center; justify-content: center; border: 2px solid white; font-weight: 800;"></div>
                            </button>
                        </div>
                    </div>`;
                });
            }

            if (data.global_queue && data.global_queue.length > 0) {
                html += '<div style="font-weight: 800; font-size: 0.7rem; color: var(--secondary-color); margin-top: 1rem; margin-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Pending Requests</div>';
                data.global_queue.forEach(r => {
                    html += `
                    <div class="ride-card" style="border-left: 4px solid var(--secondary-color);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                            <div>
                                <div style="font-weight: 800; font-size: 1rem;">${r.user_name}</div>
                                <div style="font-size: 0.7rem; color: var(--text-secondary);">Capacity: ${r.passengers} pax</div>
                            </div>
                            <div class="badge" style="background: rgba(16, 185, 129, 0.1); color: var(--secondary-color); border: 1px solid rgba(16, 185, 129, 0.2);">AWAITING</div>
                        </div>
                        <div style="font-size: 0.85rem; margin-bottom: 1.25rem; color: var(--text-primary);">
                             <b>Route:</b> ${r.pickup_loc} → ${r.drop_loc}
                        </div>
                        <button onclick="handleAction(${r.id}, 'accept')" class="btn btn-secondary" style="width:100%; padding: 0.6rem;">ACCEPT RIDE</button>
                    </div>`;
                });
            }

            if (html === '') {
                html = '<div style="text-align: center; padding: 3rem 1rem; color: var(--text-secondary);"><i data-lucide="inbox" style="width: 40px; height: 40px; margin-bottom: 1rem; opacity: 0.3; display: block; margin-left: auto; margin-right: auto;"></i><span style="font-size: 0.85rem; font-weight: 600;">No active requests on campus.</span></div>';
            }
            
            container.innerHTML = html;
            lucide.createIcons();
        } catch(e) {
            console.error("Sync Error:", e);
        }
    }

    async function handleAction(bookingId, action) {
        const fd = new FormData();
        fd.append('booking_id', bookingId);
        fd.append('action', action);
        await fetch('../api/driver_action.php', { method: 'POST', body: fd });
        fetchRides();
    }


    // --- Driver Chat System Logic ---
    let activeBookingId = null;
    let lastMsgIdMap = {};
    let isChatOpen = false;

    function openDriverChat(bookingId, userName) {
        activeBookingId = bookingId;
        isChatOpen = true;
        document.getElementById('chat-user-name').innerText = userName;
        document.getElementById('driver-chat-feed').innerHTML = '<div style=\"text-align: center; margin-bottom: 2rem;\"><div style=\"font-size: 0.75rem; color: var(--text-secondary); background: rgba(0,0,0,0.03); display: inline-block; padding: 6px 16px; border-radius: 20px; font-weight: 600;\">Secure Mission Chat • ' + userName + '</div></div>';
        
        lastMsgIdMap[bookingId] = 0;
        const modal = document.getElementById('driver-chat-modal');
        modal.style.transform = 'translateY(0)';
        
        const badge = document.getElementById('badge-ride-' + bookingId);
        if (badge) badge.style.display = 'none';
        
        pollDriverChat();
    }

    function closeDriverChat() {
        isChatOpen = false;
        activeBookingId = null;
        document.getElementById('driver-chat-modal').style.transform = 'translateY(100%)';
    }

    async function sendDriverMessage() {
        if (!activeBookingId) return;
        const input = document.getElementById('driver-chat-input');
        const text = input.value.trim();
        if (!text) return;

        input.value = '';
        try {
            await fetch('../api/send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ booking_id: activeBookingId, message: text })
            });
            pollDriverChat();
        } catch (e) { console.error('Driver send error:', e); }
    }

    async function pollDriverChat() {
        if (!activeBookingId) return;
        try {
            const lastId = lastMsgIdMap[activeBookingId] || 0;
            const res = await fetch(`../api/get_messages.php?booking_id=${activeBookingId}&last_id=${lastId}`);
            const data = await res.json();
            
            if (data.success && data.messages.length > 0) {
                const container = document.getElementById('driver-chat-feed');
                data.messages.forEach(msg => {
                    const isMe = msg.sender_id == data.current_uid;
                    const div = document.createElement('div');
                    div.style.cssText = `display: flex; justify-content: ${isMe ? 'flex-end' : 'flex-start'}; margin-bottom: 12px;`;
                    div.innerHTML = `
                        <div style="max-width: 80%; padding: 10px 14px; border-radius: 16px; font-size: 0.9rem; 
                             ${isMe ? 'background: var(--primary-color); color: white; border-bottom-right-radius: 4px;' : 'background: #f1f5f9; color: var(--text-primary); border-bottom-left-radius: 4px;'}">
                            ${msg.message}
                            <div style="font-size: 0.65rem; margin-top: 4px; opacity: 0.7; text-align: ${isMe ? 'right' : 'left'}">
                                ${new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                            </div>
                        </div>`;
                    container.appendChild(div);
                    lastMsgIdMap[activeBookingId] = Math.max(lastMsgIdMap[activeBookingId] || 0, msg.id);
                });
                container.scrollTop = container.scrollHeight;
            }
        } catch (e) { console.error('Driver poll error:', e); }
    }

    // Driver side polling handles all active rooms via sync_driver (optional implementation)
    // For standard polling, open chat handles its own.

    document.getElementById('driver-chat-input')?.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') { sendDriverMessage(); }
    });
</script>

<!-- Driver Chat Overlay -->
<div id="driver-chat-modal" class="glass" style="position: fixed; inset: 0; z-index: 2000; transform: translateY(100%); transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column; background: white;">
    <div style="padding: 1.5rem; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(0,0,0,0.05);">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 40px; height: 40px; border-radius: 12px; background: var(--primary-color); display: flex; align-items: center; justify-content: center; color: white;">
                <i data-lucide="user" style="width: 20px;"></i>
            </div>
            <div>
                <div id="chat-user-name" style="font-weight: 800; font-size: 1rem;">User</div>
                <div style="font-size: 0.7rem; color: #10b981; font-weight: 700;">Live Rider • MIT SmartRide</div>
            </div>
        </div>
        <button onclick="closeDriverChat()" style="background: rgba(0,0,0,0.05); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: none; color: var(--text-primary);">
            <i data-lucide="x" style="width: 20px;"></i>
        </button>
    </div>

    <div id="driver-chat-feed" style="flex: 1; overflow-y: auto; padding: 1.5rem; scroll-behavior: smooth;"></div>

    <div style="padding: 1.5rem; border-top: 1px solid rgba(0,0,0,0.05);">
        <div style="display: flex; gap: 10px; align-items: center; background: #f8fafc; padding: 8px; border-radius: 1.25rem; border: 1px solid #e2e8f0;">
            <input id="driver-chat-input" type="text" placeholder="Reply to rider..." style="flex: 1; background: transparent; border: none; padding: 8px 12px; font-size: 0.9rem; outline: none; font-weight: 600;">
            <button onclick="sendDriverMessage()" style="background: var(--primary-color); color: white; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: none; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);">
                <i data-lucide="send" style="width: 20px;"></i>
            </button>
        </div>
    </div>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
