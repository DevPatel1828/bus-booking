    </div> <!-- End Container -->

    <?php if (isset($show_nav) && $show_nav): ?>
    <nav class="bottom-tab-bar">
        <a href="<?php echo $root_prefix; ?>student/home.php" class="tab-item <?php echo $current_page == 'home' ? 'active' : ''; ?>">
            <i data-lucide="home"></i>
            <span>Home</span>
        </a>
        <a href="<?php echo $root_prefix; ?>student/booking.php" class="tab-item <?php echo $current_page == 'book' ? 'active' : ''; ?>">
            <i data-lucide="map-pin"></i>
            <span>Book</span>
        </a>
        <a href="<?php echo $root_prefix; ?>student/history.php" class="tab-item <?php echo $current_page == 'history' ? 'active' : ''; ?>">
            <i data-lucide="history"></i>
            <span>Trips</span>
        </a>
        <a href="<?php echo $root_prefix; ?>student/profile.php" class="tab-item <?php echo $current_page == 'profile' ? 'active' : ''; ?>">
            <i data-lucide="user"></i>
            <span>Profile</span>
        </a>
    </nav>
    <?php endif; ?>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();
    </script>
    <script src="<?php echo $root_prefix; ?>assets/js/app.js"></script>
    <!-- Leaflet Maps JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- SmartRide AI Chatbot & SOS Button (STUDENT & FACULTY ONLY) -->
    <?php if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && in_array($_SESSION['role'], ['student', 'faculty']) && !isset($is_admin_panel) && !isset($is_driver_panel)): ?>
    
    <!-- GLOBAL SOS & CHATBOT LAUNCHERS (STUDENT & FACULTY ONLY) -->
    <div id="sos-launcher" onclick="globalSOSDeployment()" style="position: fixed; bottom: 100px; left: 20px; width: 64px; height: 64px; background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); border-radius: 50%; box-shadow: 0 8px 25px rgba(239, 68, 68, 0.5); display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 2000; animation: sosPulse 2s infinite; border: 2px solid rgba(255,255,255,0.3);">
        <i data-lucide="shield-alert" style="color: white; width: 32px; height: 32px;"></i>
    </div>

    <div id="ai-chat-launcher" onclick="toggleChat()" style="position: fixed; bottom: 100px; right: 20px; width: 64px; height: 64px; background: linear-gradient(135deg, #4f46e5 0%, #312e81 100%); border-radius: 50%; box-shadow: 0 8px 25px rgba(79, 70, 229, 0.4); display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 2000; transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); border: 2px solid rgba(255,255,255,0.2);">
        <i data-lucide="bot-message-square" style="color: white; width: 32px; height: 32px;"></i>
    </div>

    <style>
        @keyframes sosPulse { 0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); } 70% { box-shadow: 0 0 0 15px rgba(239, 68, 68, 0); } 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }
        #ai-chat-launcher:hover { transform: scale(1.1) rotate(5deg); box-shadow: 0 12px 30px rgba(79, 70, 229, 0.6); }
        #sos-launcher:hover { transform: scale(1.1); }
    </style>

    <script>
    // Global Access to role context for all APIs
    const globalRiderRole = '<?php echo $_SESSION['role'] ?? "unknown"; ?>';

    function globalSOSDeployment() {
        if(confirm("🚨 CRITICAL ALERT 🚨\nDeploying SOS will alert Campus Security to your location immediately. Proceed?")) {
            if(navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((pos) => {
                    fetch('<?php echo $root_prefix; ?>api/sos.php?role=' + globalRiderRole, { 
                        method: 'POST', 
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({lat: pos.coords.latitude, lng: pos.coords.longitude}) 
                    })
                    .then(r => r.json()).then(d => { if(d.success) alert('SOS ACTIVE. Security forces dispatching to your coordinates.'); });
                }, () => {
                    fetch('<?php echo $root_prefix; ?>api/sos.php?role=' + globalRiderRole, { 
                        method: 'POST', 
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({}) 
                    });
                    alert('SOS ACTIVE. GPS Tracking disabled - Routing security to your last known booking.');
                });
            }
        }
    }

    function toggleChat() {
        const modal = document.getElementById('ai-chat-modal');
        modal.style.display = (modal.style.display === 'none' || modal.style.display === '') ? 'flex' : 'none';
        if (modal.style.display === 'flex') {
            document.getElementById('chat-input').focus();
        }
    }
    </script>

    <div id="ai-chat-modal" style="display: none; position: fixed; bottom: 150px; right: 20px; width: 320px; height: 450px; background: white; border-radius: 1.25rem; box-shadow: 0 20px 40px rgba(0,0,0,0.15); z-index: 1000; flex-direction: column; overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); padding: 1.25rem; color: white; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="background: rgba(255,255,255,0.2); padding: 6px; border-radius: 50%;"><i data-lucide="bot" style="width: 20px; height: 20px;"></i></div>
                <div>
                    <h4 style="margin: 0; font-size: 1rem; font-weight: 800;">MIT Rider Chat Bot</h4>
                    <p style="margin: 0; font-size: 0.7rem; opacity: 0.8;">Online 24/7</p>
                </div>
            </div>
            <button onclick="toggleChat()" style="background: none; border: none; color: white; cursor: pointer;"><i data-lucide="x" style="width: 20px; height: 20px;"></i></button>
        </div>
        
        <div id="chat-messages" style="flex: 1; padding: 1rem; overflow-y: auto; background: #f8fafc; display: flex; flex-direction: column; gap: 10px;">
            <div style="align-self: flex-start; max-width: 80%; background: white; padding: 10px 14px; border-radius: 12px; border-bottom-left-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); font-size: 0.85rem; color: #334155;">
                Hi there! 👋 I'm the official MIT Rider Chat Bot. Ask me how to book a ride, track your buggy, or if you're wondering why a driver hasn't been assigned yet!
            </div>
        </div>
        
        <div style="padding: 1rem; background: white; border-top: 1px solid #e2e8f0; display: flex; gap: 10px;">
            <input type="text" id="chat-input" placeholder="Type a message..." style="flex: 1; padding: 10px 14px; border-radius: 20px; border: 1px solid #cbd5e1; font-size: 0.85rem; outline: none;" onkeypress="if(event.key === 'Enter') sendChatMessage()">
            <button onclick="sendChatMessage()" style="width: 40px; height: 40px; border-radius: 50%; background: var(--primary-color); border: none; color: white; display: flex; align-items: center; justify-content: center; cursor: pointer;"><i data-lucide="send" style="width: 18px; height: 18px; margin-left: -2px;"></i></button>
        </div>
    </div>

    <script>
    function toggleChat() {
        const modal = document.getElementById('ai-chat-modal');
        modal.style.display = modal.style.display === 'none' ? 'flex' : 'none';
        if (modal.style.display === 'flex') {
            lucide.createIcons(); // refresh icons inside AI
        }
    }

    function sendChatMessage() {
        const input = document.getElementById('chat-input');
        const text = input.value.trim();
        if(!text) return;
        
        appendMessage(text, 'user');
        input.value = '';
        
        // Show typing indicator
        const typingDiv = document.createElement('div');
        typingDiv.id = 'bot-typing';
        typingDiv.style.alignSelf = 'flex-start';
        typingDiv.style.fontSize = '0.75rem';
        typingDiv.style.color = '#94a3b8';
        typingDiv.style.padding = '5px 10px';
        typingDiv.textContent = 'Smart Assistant is thinking...';
        document.getElementById('chat-messages').appendChild(typingDiv);
        
        fetch('<?php echo $root_prefix; ?>api/chatbot.php?role=' + globalRiderRole, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text })
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('bot-typing').remove();
            appendMessage(data.reply, 'bot');
        })
        .catch(err => {
            if(document.getElementById('bot-typing')) document.getElementById('bot-typing').remove();
            appendMessage("I'm having connection issues. Please try again later!", 'bot');
        });
    }

    function appendMessage(text, sender) {
        const container = document.getElementById('chat-messages');
        const msgDiv = document.createElement('div');
        msgDiv.style.maxWidth = '80%';
        msgDiv.style.padding = '10px 14px';
        msgDiv.style.fontSize = '0.85rem';
        msgDiv.style.boxShadow = '0 2px 5px rgba(0,0,0,0.05)';
        
        if (sender === 'user') {
            msgDiv.style.alignSelf = 'flex-end';
            msgDiv.style.background = 'var(--primary-color)';
            msgDiv.style.color = 'white';
            msgDiv.style.borderRadius = '12px 12px 4px 12px';
        } else {
            msgDiv.style.alignSelf = 'flex-start';
            msgDiv.style.background = 'white';
            msgDiv.style.color = '#334155';
            msgDiv.style.borderRadius = '12px 12px 12px 4px';
        }
        
        msgDiv.textContent = text;
        container.appendChild(msgDiv);
        container.scrollTop = container.scrollHeight;
    }
    </script>
    
    <!-- Centralized Notifications Component -->
    <div id="notif-modal" style="display: none; position: fixed; inset: 0; z-index: 2100; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1.5rem;">
        <div class="glass" style="width: 100%; max-width: 400px; max-height: 80vh; overflow-y: auto; border-radius: 24px; padding: 1.5rem; position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="font-weight: 800; font-size: 1.25rem;">Notifications</h3>
                <button onclick="toggleNotif(false)" style="background: none; border: none; cursor: pointer;"><i data-lucide="x" style="color: var(--text-secondary);"></i></button>
            </div>
            <div id="notif-list" style="display: flex; flex-direction: column; gap: 12px;">
                <!-- Notifications loaded here -->
            </div>
        </div>
    </div>
    <script src="<?php echo $root_prefix; ?>assets/js/notifications.js?v=<?php echo time(); ?>"></script>
    
    <?php endif; ?>
</body>
</html>
