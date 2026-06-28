<script setup>
import { ref, computed, onMounted, watch, onUnmounted } from "vue";
import { usePage, router } from "@inertiajs/vue3";
import SessionIdle from '@/Components/SessionIdle.vue'
import AdminPanelSidebar from "@/Components/AdminPanelSidebar.vue";
import AdminPanelNavbar from "@/Components/AdminPanelNavbar.vue";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import AiChatbot from "@/Components/AiChatbot.vue";
import axios from 'axios';

const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const page = usePage();
const showAiChatbot = computed(() => String(page.component ?? '').toLowerCase() !== 'wms/ai/chatbot');

// Tenure warning modal
const showTenureWarning = ref(false);
const tenureWarningData = ref({ days: 0, expiry_date: '', user_date: '', tenure: 0 });
const reminderTimer = ref(null);
const reminderTimeLeft = ref(0); // Track remaining time for UI

const toggleSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
};

const toggleMobileSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value;
};

const closeSidebar = () => {
    sidebarOpen.value = false;
};

// Clear reminder timer
const clearReminderTimer = () => {
    if (reminderTimer.value) {
        clearInterval(reminderTimer.value);
        reminderTimer.value = null;
    }
};

// Update countdown display (optional - for showing remaining time)
const updateCountdown = (remainingMs) => {
    const minutes = Math.floor(remainingMs / 60000);
    const seconds = Math.floor((remainingMs % 60000) / 1000);
    reminderTimeLeft.value = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    console.log(`⏰ Reminder will trigger in ${minutes} minutes ${seconds} seconds`);
};

// Set reminder to show warning again after specified time
const setReminder = (minutes = 30) => {
    clearReminderTimer();

    const userId = page.props.auth?.user?.id;
    if (!userId) return;

    const reminderKey = `tenure_warning_reminder_${userId}`;
    const reminderTime = Date.now() + (minutes * 60 * 1000);

    // Store in session storage (persists across page reloads)
    sessionStorage.setItem(reminderKey, reminderTime.toString());
    sessionStorage.setItem(`tenure_warning_reminder_minutes_${userId}`, minutes.toString());

    console.log(`⏰ Reminder set for ${minutes} minutes from now at ${new Date(reminderTime).toLocaleTimeString()}`);

    // Calculate time left
    const timeLeft = reminderTime - Date.now();
    updateCountdown(timeLeft);

    // Set timer to show warning
    reminderTimer.value = setTimeout(() => {
        console.log('⏰ Reminder triggered - showing warning again');

        // Check if user is still logged in and still has warning condition
        const user = page.props.auth?.user;
        if (user && user.user_date && user.tenure && user.tenure > 0) {
            const userDate = new Date(user.user_date);
            const expiryDate = new Date(userDate);
            expiryDate.setDate(expiryDate.getDate() + parseInt(user.tenure));

            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const diffTime = expiryDate - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            // Only show if still within 7 days
            if (diffDays <= 7 && diffDays >= 0) {
                // Clear the stored reminder first
                sessionStorage.removeItem(reminderKey);
                sessionStorage.removeItem(`tenure_warning_reminder_minutes_${userId}`);

                showWarningModal(
                    diffDays,
                    expiryDate.toISOString().split('T')[0],
                    user.user_date,
                    user.tenure
                );
            }
        }

        reminderTimer.value = null;
        reminderTimeLeft.value = 0;
    }, timeLeft);
};

// Check if there's an active reminder from previous page load
const checkExistingReminder = () => {
    const userId = page.props.auth?.user?.id;
    if (!userId) return false;

    const reminderKey = `tenure_warning_reminder_${userId}`;
    const reminderTimeStr = sessionStorage.getItem(reminderKey);

    if (reminderTimeStr) {
        const reminderTime = parseInt(reminderTimeStr);
        const now = Date.now();
        const timeLeft = reminderTime - now;

        if (timeLeft > 0) {
            // Reminder is still active, set timer for remaining time
            const minutesRemaining = Math.ceil(timeLeft / 60000);
            console.log(`⏰ Existing reminder found with ${minutesRemaining} minutes remaining`);
            console.log(`⏰ Will trigger at ${new Date(reminderTime).toLocaleTimeString()}`);

            updateCountdown(timeLeft);

            // Set timer for remaining time
            reminderTimer.value = setTimeout(() => {
                console.log('⏰ Reminder triggered from existing timer');
                const user = page.props.auth?.user;
                if (user && user.user_date && user.tenure && user.tenure > 0) {
                    const userDate = new Date(user.user_date);
                    const expiryDate = new Date(userDate);
                    expiryDate.setDate(expiryDate.getDate() + parseInt(user.tenure));

                    const today = new Date();
                    today.setHours(0, 0, 0, 0);

                    const diffTime = expiryDate - today;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                    if (diffDays <= 7 && diffDays >= 0) {
                        sessionStorage.removeItem(reminderKey);
                        sessionStorage.removeItem(`tenure_warning_reminder_minutes_${userId}`);

                        showWarningModal(
                            diffDays,
                            expiryDate.toISOString().split('T')[0],
                            user.user_date,
                            user.tenure
                        );
                    }
                }
                reminderTimer.value = null;
                reminderTimeLeft.value = 0;
            }, timeLeft);

            return true;
        } else {
            // Reminder has expired, clear it
            console.log('⏰ Existing reminder has expired, clearing');
            sessionStorage.removeItem(reminderKey);
            sessionStorage.removeItem(`tenure_warning_reminder_minutes_${userId}`);
        }
    }

    return false;
};

// Check if warning has been acknowledged in this session
const isWarningAcknowledged = () => {
    // Check Laravel session via props
    if (page.props.tenure_warning_acknowledged) {
        return true;
    }

    // Check session storage as backup
    const userId = page.props.auth?.user?.id;
    if (userId && sessionStorage.getItem(`tenure_warning_acknowledged_${userId}`)) {
        return true;
    }

    return false;
};

// Check if warning is in reminder mode (reminder set but not yet shown)
const isInReminderMode = () => {
    const userId = page.props.auth?.user?.id;
    if (!userId) return false;

    const reminderKey = `tenure_warning_reminder_${userId}`;
    const reminderTimeStr = sessionStorage.getItem(reminderKey);

    if (reminderTimeStr) {
        const reminderTime = parseInt(reminderTimeStr);
        const now = Date.now();
        return reminderTime > now; // Only in reminder mode if time hasn't passed
    }

    return false;
};

// Get remaining time for display
const getRemainingTimeText = () => {
    const userId = page.props.auth?.user?.id;
    if (!userId) return '';

    const reminderKey = `tenure_warning_reminder_${userId}`;
    const reminderTimeStr = sessionStorage.getItem(reminderKey);

    if (reminderTimeStr) {
        const reminderTime = parseInt(reminderTimeStr);
        const now = Date.now();
        const timeLeft = reminderTime - now;

        if (timeLeft > 0) {
            const minutes = Math.floor(timeLeft / 60000);
            const seconds = Math.floor((timeLeft % 60000) / 1000);
            return `${minutes}m ${seconds}s`;
        }
    }

    return '';
};

// Function to show warning modal
const showWarningModal = (days, expiryDate, userDate, tenure) => {
    // Check if already acknowledged
    if (isWarningAcknowledged()) {
        console.log('Warning already acknowledged, not showing');
        return;
    }

    // Check if in reminder mode
    if (isInReminderMode()) {
        const remainingTime = getRemainingTimeText();
        console.log(`Warning in reminder mode, will show again in ${remainingTime}`);
        return;
    }

    console.log('🎯 SHOWING TENURE WARNING MODAL - Days remaining:', days);
    tenureWarningData.value = {
        days: days,
        expiry_date: expiryDate,
        user_date: userDate,
        tenure: tenure
    };
    showTenureWarning.value = true;
};

// Check for tenure warning
const checkTenureWarning = () => {
    // Don't check if already acknowledged
    if (isWarningAcknowledged()) {
        console.log('Warning already acknowledged, skipping check');
        return false;
    }

    // Don't show if in reminder mode
    if (isInReminderMode()) {
        const remainingTime = getRemainingTimeText();
        console.log(`In reminder mode, will show again in ${remainingTime}`);
        return false;
    }

    // Check user data directly
    const user = page.props.auth?.user;
    if (user && user.user_date && user.tenure && user.tenure > 0) {
        const userDate = new Date(user.user_date);
        const expiryDate = new Date(userDate);
        expiryDate.setDate(expiryDate.getDate() + parseInt(user.tenure));

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        const diffTime = expiryDate - today;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));



        if (diffDays <= 7 && diffDays >= 0) {
            showWarningModal(
                diffDays,
                expiryDate.toISOString().split('T')[0],
                user.user_date,
                user.tenure
            );
            return true;
        }
    }
    return false;
};

// Acknowledge warning - call this when user clicks "I Understand"
const acknowledgeWarning = async () => {
    try {
        const userId = page.props.auth?.user?.id;

        // Clear any existing reminder
        clearReminderTimer();

        // Remove reminder from storage
        if (userId) {
            sessionStorage.removeItem(`tenure_warning_reminder_${userId}`);
            sessionStorage.removeItem(`tenure_warning_reminder_minutes_${userId}`);
            sessionStorage.setItem(`tenure_warning_acknowledged_${userId}`, 'true');
        }

        // Call backend to store in Laravel session
        await axios.post('/acknowledge-tenure-warning');

        console.log('✅ Warning acknowledged permanently');
        return true;
    } catch (error) {
        console.error('Error acknowledging warning:', error);
        return false;
    }
};

// Handle "Remind Me Later" - set 30-minute reminder
const handleRemindLater = () => {
    console.log('⏰ User clicked "Remind Me Later" - setting 30-minute reminder');

    // Close the modal
    showTenureWarning.value = false;

    // Set reminder for 30 minutes
    setReminder(30);
};

// Watch for auth user changes
watch(() => page.props.auth?.user, (newUser) => {
    if (newUser) {
        // Check for existing reminder when user loads
        const hasReminder = checkExistingReminder();

        // If no reminder, check for warning
        if (!hasReminder) {
            setTimeout(() => {
                checkTenureWarning();
            }, 100);
        } else {
            console.log('Reminder active, not showing warning immediately');
        }
    }
}, { immediate: true, deep: true });

// Watch for tenure warning acknowledged prop
watch(() => page.props.tenure_warning_acknowledged, (newValue) => {
    if (newValue) {
        showTenureWarning.value = false;
        clearReminderTimer();
    }
});

// Watch for page URL changes
watch(() => page.url, (newUrl) => {
    if (newUrl && !newUrl.includes('login') && !isWarningAcknowledged()) {
        // Check if in reminder mode
        if (isInReminderMode()) {
            const remainingTime = getRemainingTimeText();
            console.log(`In reminder mode, will show again in ${remainingTime}`);
        } else {
            setTimeout(() => {
                checkTenureWarning();
            }, 200);
        }
    }
});

onMounted(() => {
    const sidebar = document.querySelector(".admin-sidebar");
    if (sidebar) {
        sidebar.classList.add("animate-slide-in");
    }

    // Check for existing reminder first
    const hasReminder = checkExistingReminder();

    // If no reminder, check for warning
    if (!hasReminder) {
        setTimeout(() => {
            checkTenureWarning();
        }, 100);
    }
});

onUnmounted(() => {
    // Don't clear timer on unmount - it should continue
    // Only clear if it's a timeout that will trigger
    if (reminderTimer.value) {
        // Keep the timer, don't clear
        console.log('Component unmounting but reminder timer continues');
    }
});

const handleTenureWarningConfirm = async () => {
    // Acknowledge the warning permanently
    await acknowledgeWarning();

    // Close the modal
    showTenureWarning.value = false;
};

const handleTenureWarningCancel = () => {
    // User clicked "Remind Me Later"
    handleRemindLater();
};

// Warning text with reminder info
const warningText = computed(() => {
    const days = tenureWarningData.value.days;
    const expiryDate = tenureWarningData.value.expiry_date;
    const remainingTime = getRemainingTimeText();

    if (!days && days !== 0) {
        return 'Your account is about to expire. Please contact administrator.';
    }

    let message = '';
    if (days === 0) {
        message = `URGENT: Your account expires TODAY (${expiryDate}).\n\n`;
    } else if (days === 1) {
        message = `URGENT: Your account expires in 1 day (${expiryDate}).\n\n`;
    } else if (days <= 3) {
        message = `Your account expires in ${days} days (${expiryDate}).\n\n`;
    } else {
        message = `ℹ️ Your account will expire in ${days} days (${expiryDate}).\n\n`;
    }

    message += 'Please contact the administrator to renew your access before it expires.';

    // Add reminder info if in reminder mode
    if (isInReminderMode() && remainingTime) {
        message += `\n\n⏰ You will be reminded again in ${remainingTime}.`;
    }

    return message;
});
</script>

<template>
    <div class="min-h-screen bg-backgroundPrimary dark:bg-backgroundPrimary">
        <SessionIdle :lifetime="Number(page.props.session?.lifetime ?? 15)" :warning-seconds="30" />
        <AiChatbot v-if="showAiChatbot" />

        <AdminPanelSidebar
            :sidebar-open="sidebarOpen"
            :sidebar-collapsed="sidebarCollapsed"
            :title="'WMS'"
            :subtitle="'Warehouse Management System'"
            :home-route="route('wms.dashboard')"
            @toggle-sidebar="toggleSidebar"
            @close-sidebar="closeSidebar"
            class="admin-sidebar"
        />

        <div
            :class="[
                'transition-all duration-300 ease-in-out min-h-screen flex flex-col',
                sidebarCollapsed ? 'lg:ml-20' : 'lg:ml-72',
            ]"
        >
            <AdminPanelNavbar
                :sidebar-collapsed="sidebarCollapsed"
                :home-route="route('wms.dashboard')"
                @toggle-mobile-sidebar="toggleMobileSidebar"
                @toggle-collapse="toggleSidebar"
            />

            <main class="flex-1 p-6 overflow-auto">
                <slot />
            </main>

            <footer class="bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 p-4 mt-auto">
                <div class="flex flex-col md:flex-row justify-between items-center text-sm text-gray-600 dark:text-gray-400">
                    <p>&copy; {{ new Date().getFullYear() }} Safexpress WMS. All rights reserved.</p>
                    <div class="flex space-x-4 mt-2 md:mt-0">
                        <a href="#" class="hover:text-blue-600 dark:hover:text-blue-400">Privacy Policy</a>
                        <a href="#" class="hover:text-blue-600 dark:hover:text-blue-400">Terms of Service</a>
                        <a href="#" class="hover:text-blue-600 dark:hover:text-blue-400">Support</a>
                    </div>
                </div>
            </footer>
        </div>

        <!-- Tenure Warning Modal -->
        <SwalConfirm
            v-model="showTenureWarning"
            type="warning"
            title="Account Expiry Notice"
            :text="warningText"
            confirmText="I Understand"
            cancelText="Remind Me Later"
            @confirm="handleTenureWarningConfirm"
            @cancel="handleTenureWarningCancel"
        />
    </div>
</template>

<style scoped>
@keyframes slide-in {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slide-in 0.3s ease-out;
}
</style>
