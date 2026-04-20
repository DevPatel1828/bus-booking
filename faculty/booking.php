<?php
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

// Parallel Session Check: Strictly Faculty Only
if (!isset($_SESSION['faculty_user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$active_user_id = $_SESSION['faculty_user_id'];
$active_name = $_SESSION['faculty_name'] ?? 'Faculty';
$active_id_no = $_SESSION['faculty_id_no'] ?? 'N/A';
$current_role = 'faculty';
?>
<?php
$page_class = '';
$show_nav = true;
$current_page = 'book';
include $root_prefix . 'includes/header.php';
?>

<div id="booking-app" style="padding: 1.5rem; padding-bottom: 100px; min-height: 100vh;">
    <div style="margin-bottom: 2rem;">
        <h2 style="font-size: 1.5rem; font-weight: 800;">Book a Ride</h2>
        <div style="display: flex; gap: 8px; mt: 0.5rem;" id="step-indicator">
            <div style="height: 4px; flex: 1; background: var(--primary-color); border-radius: 2px;"></div>
            <div style="height: 4px; flex: 1; background: #e2e8f0; border-radius: 2px;"></div>
            <div style="height: 4px; flex: 1; background: #e2e8f0; border-radius: 2px;"></div>
        </div>
    </div>

    <!-- Step 1: Locations -->
    <div id="step-1" class="step">
        <div class="glass" style="padding: 1.5rem; border-radius: 1.5rem; margin-bottom: 1.5rem;">
            <div class="input-group">
                <label class="input-label">Pickup Location</label>
                <input type="text" id="pickup" class="input-field" placeholder="Enter pickup location (e.g. Main Gate)">
            </div>
            <div class="input-group">
                <label class="input-label">Destination</label>
                <input type="text" id="drop" class="input-field" placeholder="Enter destination (e.g. Library)">
            </div>
            <div class="input-group">
                <label class="input-label">Passengers (Max 7)</label>
                <input type="number" id="passengers" value="1" min="1" max="7" class="input-field">
            </div>
        </div>
        <button class="btn btn-primary" onclick="nextStep(2)">Next Step <i data-lucide="chevron-right" style="width: 18px;"></i></button>
    </div>

    <!-- Step 2: Vehicles -->
    <div id="step-2" class="step" style="display: none;">
        <h4 style="margin-bottom: 1rem; font-weight: 700;">Choose Vehicle</h4>
        <div id="vehicle-list" style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem;">
            <!-- Render via JS -->
        </div>
        <div style="display: flex; gap: 1rem;">
            <button onclick="nextStep(1)" class="btn btn-outline" style="flex: 1;">Back</button>
            <button id="confirm-v-btn" disabled class="btn btn-primary" style="flex: 2;" onclick="nextStep(3)">Continue</button>
        </div>
    </div>

    <!-- Step 3: Summary -->
    <div id="step-3" class="step" style="display: none;">
         <div class="glass" style="padding: 2rem; border-radius: 1.5rem; text-align: center;">
            <i data-lucide="info" style="width: 40px; height: 40px; color: var(--secondary-color); margin-bottom: 1rem;"></i>
            <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 1rem;">Booking Summary</h3>
            <div id="summary-details" style="text-align: left; margin-bottom: 2rem; display: flex; flex-direction: column; gap: 0.75rem;">
                <!-- Render via JS -->
            </div>
            <button onclick="finalizeBooking()" class="btn btn-primary" style="padding: 1rem;">Confirm Booking</button>
         </div>
    </div>

    <!-- Step 4: Success -->
    <div id="step-4" class="step" style="display: none; text-align: center; padding: 3rem 1rem;">
        <i data-lucide="check-circle" style="width: 80px; height: 80px; color: var(--secondary-color); margin-bottom: 1.5rem;"></i>
        <h2 style="font-size: 1.75rem; font-weight: 800; color: var(--secondary-color);">Booking Success!</h2>
        <p style="margin-top: 1rem; color: var(--text-secondary);">A driver has been automatically assigned to you. Redirecting to live tracking...</p>
    </div>
</div>

<script>
    let currentStep = 1;
    let selectedVehicle = null;
    const vehicleTypes = [
        { id: 'b5', name: 'Buggy (5-Seater)', capacity: 5, price: 'Free', icon: '🚙' },
        { id: 'b7', name: 'Buggy (7-Seater)', capacity: 7, price: 'Free', icon: '🚐' },
        { id: 'r3', name: 'Rickshaw (3-Seater)', capacity: 3, price: 'Free', icon: '🛺' },
        { id: 'e2', name: 'E-Scooter (2-Seater)', capacity: 2, price: 'Free', icon: '🛵' },
        { id: 'c1', name: 'Car (Dzire)', capacity: 4, price: '₹10', icon: '🚗' },
        { id: 'c2', name: 'Car (Xylo)', capacity: 7, price: '₹15', icon: '🏎️' }
    ];

    function nextStep(step) {
        if (step === 2) {
            const pickup = document.getElementById('pickup').value.trim();
            const drop = document.getElementById('drop').value.trim();
            if (!pickup || !drop) {
                alert('Please enter both pickup and destination locations.');
                return;
            }
        }

        document.querySelectorAll('.step').forEach(s => s.style.display = 'none');
        document.getElementById('step-' + step).style.display = 'block';
        
        // Update indicators
        const indicators = document.getElementById('step-indicator').children;
        for(let i=0; i<3; i++) {
            indicators[i].style.background = (i < step) ? 'var(--primary-color)' : '#e2e8f0';
        }

        if(step === 2) renderVehicles();
        if(step === 3) renderSummary();
        currentStep = step;
        lucide.createIcons();
    }

    function renderVehicles() {
        const list = document.getElementById('vehicle-list');
        const pass = document.getElementById('passengers').value;
        list.innerHTML = '';
        vehicleTypes.filter(v => v.capacity >= pass).forEach(v => {
            const div = document.createElement('div');
            div.className = 'glass';
            div.style.padding = '1rem'; div.style.borderRadius = '1.25rem'; div.style.display = 'flex'; div.style.alignItems = 'center'; div.style.gap = '1rem'; div.style.cursor = 'pointer';
            if(selectedVehicle?.id === v.id) div.style.border = '2px solid var(--primary-color)';
            div.onclick = () => { selectedVehicle = v; renderVehicles(); document.getElementById('confirm-v-btn').disabled = false; };
            div.innerHTML = `<div style="font-size: 1.5rem">${v.icon}</div><div style="flex: 1"><div style="font-weight: 700">${v.name}</div><div style="font-size: 0.75rem; color: var(--text-secondary)">Available | Capacity: ${v.capacity}</div></div><div style="font-weight: 800; color: var(--secondary-color)">${v.price}</div>`;
            list.appendChild(div);
        });
    }

    function renderSummary() {
        const details = document.getElementById('summary-details');
        details.innerHTML = `
            <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #f1f5f9"><span style="color: var(--text-secondary)">From</span><span style="font-weight: 600">${document.getElementById('pickup').value}</span></div>
            <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #f1f5f9"><span style="color: var(--text-secondary)">To</span><span style="font-weight: 600">${document.getElementById('drop').value}</span></div>
            <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #f1f5f9"><span style="color: var(--text-secondary)">Vehicle</span><span style="font-weight: 600">${selectedVehicle.name}</span></div>
        `;
    }

    async function finalizeBooking() {
        nextStep(4);
        
        try {
            const payload = {
                pickup: document.getElementById('pickup').value,
                drop: document.getElementById('drop').value,
                passengers: document.getElementById('passengers').value,
                type: selectedVehicle.id,
                role: 'faculty'
            };
            
            const response = await fetch('../api/create_booking.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            
            setTimeout(() => {
                if (data.success) {
                    window.location.href = 'tracking.php?vehicle_id=' + data.vehicle_id;
                } else {
                    alert('Booking failed: ' + (data.error || 'Unknown error'));
                    window.location.href = 'home.php';
                }
            }, 3000);
        } catch(e) {
            console.error(e);
            alert('Failed to connect to dispatch engine.');
        }
    }
</script>

<?php include $root_prefix . 'includes/footer.php'; ?>
