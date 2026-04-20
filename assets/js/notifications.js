// Centralized Notification System for MIT SmartRide

let lastNotifCount = 0;

// Synthetic Audio Chime (No external files needed)
function playNotificationSound() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        gain.gain.setValueAtTime(0, ctx.currentTime);
        gain.gain.linearRampToValueAtTime(0.2, ctx.currentTime + 0.1);
        gain.gain.linearRampToValueAtTime(0, ctx.currentTime + 0.5);
        osc.start();
        osc.stop(ctx.currentTime + 0.5);
    } catch(e) { console.log("Audio not allowed yet"); }
}

async function syncNotifications() {
    // Note: globalRiderRole is defined globally in footer.php
    if (typeof globalRiderRole === 'undefined') return;

    try {
        const response = await fetch(`../api/get_notifications.php?role=${globalRiderRole}`);
        const data = await response.json();
        
        const badge = document.getElementById('notif-badge');
        if (data.unread_count > 0) {
            if (badge) {
                badge.style.display = 'block';
                badge.innerText = data.unread_count > 9 ? '9+' : data.unread_count;
            }
            
            // Trigger sound/vibrate only on NEW notifications
            if (data.unread_count > lastNotifCount) {
                playNotificationSound();
                if (navigator.vibrate) navigator.vibrate([100, 50, 100]);
            }
        } else {
            if (badge) badge.style.display = 'none';
        }
        
        lastNotifCount = data.unread_count;
        
        // Render List
        const list = document.getElementById('notif-list');
        if (list) {
            let html = '';
            if (data.notifications.length === 0) {
                html = '<div style="text-align:center; color: var(--text-secondary); padding: 2rem;">No notifications yet.</div>';
            } else {
                data.notifications.forEach(n => {
                    const isUnread = n.is_read == 0;
                    html += `
                    <div style="padding: 1rem; background: ${isUnread ? 'rgba(99, 102, 241, 0.05)' : 'white'}; border: 1px solid ${isUnread ? 'var(--primary-light)' : '#f1f5f9'}; border-radius: 16px; position: relative;">
                        ${isUnread ? '<div style="position: absolute; top: 12px; right: 12px; width: 8px; height: 8px; background: var(--primary-color); border-radius: 50%;"></div>' : ''}
                        <div style="font-weight: 800; font-size: 0.9rem; margin-bottom: 4px;">${n.title}</div>
                        <div style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4;">${n.message}</div>
                        <div style="font-size: 0.65rem; color: #94a3b8; margin-top: 8px;">Just now</div>
                    </div>`;
                });
            }
            list.innerHTML = html;
        }
    } catch(e) { console.error("Notif Sync Error", e); }
}

window.toggleNotif = function(show) {
    const modal = document.getElementById('notif-modal');
    if (modal) {
        modal.style.display = show ? 'flex' : 'none';
    }
    if (show && typeof globalRiderRole !== 'undefined') {
        // Mark all as read when opening
        fetch(`../api/mark_notifications_read.php?role=${globalRiderRole}`).then(() => {
            syncNotifications();
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    // Attach to bell button if it exists
    const bellBtn = document.getElementById('bell-btn');
    if (bellBtn) {
        bellBtn.onclick = () => toggleNotif(true);
    }
    
    // Start Polling
    if (typeof globalRiderRole !== 'undefined') {
        setInterval(syncNotifications, 5000);
        syncNotifications();
    }
});
