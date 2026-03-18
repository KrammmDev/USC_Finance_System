<script setup>
import { ref, onMounted, watch } from "vue";
import { useRouter } from "vue-router";
import AppSidebar from "@/components/Appsidebar.vue";
import DashboardTab from "@/components/Dashboardtab.vue";
import AddRemittanceTab from "@/components/Addremittancetab.vue";
import SearchPaymentTab from "@/components/Searchpaymenttab.vue";
import ReportsTab from "@/components/Reportstab.vue";
import RoleManagement from "@/components/RoleManagement.vue";
// ✅ IMPORT THE NEW BACKUP RESTORE COMPONENT
import BackupRestore from "@/components/BackupRestore.vue";

const router = useRouter();

const activeTab = ref("dashboard");
const sidebarCollapsed = ref(false);
const showLogoutModal = ref(false);
const isLoading = ref(false);
const logoutLoading = ref(false);

const user = ref({});
const userRole = ref("finance");
const sessionLoaded = ref(false);

// ✅ Add ref for SearchPaymentTab
const searchPaymentTabRef = ref(null);

const dashboardStats = ref({
  totalCollection: 0,
  totalMembers: 0,
  todayCollections: 0,
  pendingPayments: 0,
});
const recentPayments = ref([]);

// ✅ Fetch user session from backend
const fetchUserSession = async () => {
  try {
    console.log("Fetching user session...");
    const response = await fetch(
      "http://localhost/usc-membership/backend/get_user_session.php",
      {
        credentials: "include",
      },
    );
    const data = await response.json();

    console.log("Session data:", data);

    if (data.success) {
      user.value = {
        id: data.user_id,
        username: data.username,
        full_name: data.full_name,
        first_name: data.first_name || data.username,
        role: data.user_role,
      };
      userRole.value = data.user_role;

      console.log("User role set to:", userRole.value);

      // Store in localStorage as backup
      localStorage.setItem(
        "user",
        JSON.stringify({
          username: data.username,
          full_name: data.full_name,
          role: data.user_role,
        }),
      );

      sessionLoaded.value = true;
    } else {
      console.log("Not logged in, redirecting...");
      router.push("/login");
    }
  } catch (error) {
    console.error("Error fetching user session:", error);
    router.push("/login");
  }
};

const fetchDashboardData = async () => {
  isLoading.value = true;
  try {
    const [statsRes, paymentsRes] = await Promise.all([
      fetch("http://localhost/usc-membership/backend/dashboard_stats.php", {
        credentials: "include",
      }),
      fetch("http://localhost/usc-membership/backend/recent_payments.php", {
        credentials: "include",
      }),
    ]);

    if (!statsRes.ok || !paymentsRes.ok) {
      throw new Error("Failed to fetch dashboard data");
    }

    dashboardStats.value = await statsRes.json();
    recentPayments.value = await paymentsRes.json();
  } catch (err) {
    console.error("Error fetching dashboard data:", err);
  } finally {
    isLoading.value = false;
  }
};

const logout = async () => {
  logoutLoading.value = true;

  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/logout.php",
      {
        method: "POST",
        credentials: "include",
      },
    );

    if (response.ok) {
      localStorage.removeItem("isAuthenticated");
      localStorage.removeItem("user");
      router.push("/login");
    }
  } catch (error) {
    console.error("Logout error:", error);
  } finally {
    logoutLoading.value = false;
    showLogoutModal.value = false;
  }
};

const tabTitle = {
  dashboard: "Dashboard",
  "add-record": "Add Remittance Record",
  search: "Payment Records",
  reports: "Reports",
  "role-management": "Role Management",
  // ✅ ADD THIS LINE for Backup & Restore
  "backup-restore": "Backup & Restore",
};

// Updated canAccessTab function
const canAccessTab = (tab) => {
  console.log(`Checking access for tab: ${tab}, userRole: ${userRole.value}`);

  // Super admin only tabs
  if (tab === "role-management" || tab === "backup-restore") {
    return userRole.value === "superadmin";
  }
  // All other tabs are accessible to everyone
  return true;
};

// ✅ Handle permissions updated from RoleManagement
const handlePermissionsUpdated = () => {
  console.log(
    "🔄 Permissions updated in RoleManagement, refreshing Search tab...",
  );

  // Call the refresh method on SearchPaymentTab if it exists
  if (searchPaymentTabRef.value) {
    searchPaymentTabRef.value.refreshPermissions();
  } else {
    console.log("SearchPaymentTab ref not available yet");
  }
};

// Watch for changes in userRole
watch(userRole, (newRole) => {
  console.log("User role changed to:", newRole);
});

onMounted(() => {
  fetchUserSession();
  fetchDashboardData();
});
</script>

<template>
  <div class="min-h-screen bg-gray-50 flex">
    <!-- Loading state while session is being fetched -->
    <div
      v-if="!sessionLoaded"
      class="fixed inset-0 bg-white z-50 flex items-center justify-center"
    >
      <div class="text-center">
        <svg
          class="animate-spin h-8 w-8 text-green-600 mx-auto mb-4"
          xmlns="http://www.w3.org/2000/svg"
          fill="none"
          viewBox="0 0 24 24"
        >
          <circle
            class="opacity-25"
            cx="12"
            cy="12"
            r="10"
            stroke="currentColor"
            stroke-width="4"
          ></circle>
          <path
            class="opacity-75"
            fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
          ></path>
        </svg>
        <p class="text-gray-600">Loading session...</p>
      </div>
    </div>

    <template v-else>
      <!-- Sidebar - Pass userRole -->
      <AppSidebar
        :active-tab="activeTab"
        :collapsed="sidebarCollapsed"
        :user="user"
        :user-role="userRole"
        @update:active-tab="activeTab = $event"
        @update:collapsed="sidebarCollapsed = $event"
        @logout="showLogoutModal = true"
      />

      <!-- Main Content -->
      <div class="flex-1 overflow-auto min-w-0">
        <!-- Top Nav -->
        <nav
          class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-20"
        >
          <div
            class="px-4 sm:px-6 lg:px-8 py-3 flex justify-between items-center"
          >
            <div class="flex items-center gap-4">
              <h1 class="text-xl font-semibold text-gray-800">
                {{ tabTitle[activeTab] }}
              </h1>
              <!-- Role Badge -->
              <span
                v-if="user.role"
                class="role-badge"
                :class="{
                  'role-badge-superadmin': user.role === 'superadmin',
                  'role-badge-admin': user.role === 'admin',
                  'role-badge-finance': user.role === 'finance',
                }"
              >
                {{
                  user.role === "superadmin"
                    ? "Super Admin"
                    : user.role === "admin"
                      ? "Admin"
                      : "Finance"
                }}
              </span>
            </div>

            <div class="flex items-center space-x-3">
              <button class="p-2 rounded-lg hover:bg-gray-100 relative">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  class="h-5 w-5 text-gray-600"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                  />
                </svg>
                <span
                  class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"
                ></span>
              </button>
              <button
                @click="fetchDashboardData"
                title="Refresh"
                class="p-2 rounded-lg hover:bg-gray-100"
              >
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  class="h-5 w-5 text-gray-600"
                  :class="{ 'animate-spin': isLoading }"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                  />
                </svg>
              </button>
              <div class="h-6 w-px bg-gray-300 hidden sm:block"></div>
              <span class="text-sm text-gray-600 hidden sm:block">
                {{
                  new Date().toLocaleDateString("en-US", {
                    weekday: "long",
                    year: "numeric",
                    month: "long",
                    day: "numeric",
                  })
                }}
              </span>
            </div>
          </div>
        </nav>

        <!-- Tab Content -->
        <main class="p-6">
          <!-- Show different components based on active tab -->
          <template v-if="canAccessTab(activeTab)">
            <DashboardTab
              v-if="activeTab === 'dashboard'"
              :stats="dashboardStats"
              :recent-payments="recentPayments"
              :is-loading="isLoading"
            />
            <AddRemittanceTab
              v-else-if="activeTab === 'add-record'"
              @saved="fetchDashboardData"
            />

            <!-- SearchPaymentTab with ref for permission refresh -->
            <SearchPaymentTab
              v-else-if="activeTab === 'search'"
              ref="searchPaymentTabRef"
              :user-role="userRole"
            />

            <ReportsTab v-else-if="activeTab === 'reports'" />

            <!-- RoleManagement with event listener for permission updates -->
            <RoleManagement
              v-else-if="
                activeTab === 'role-management' && userRole === 'superadmin'
              "
              @permissions-updated="handlePermissionsUpdated"
            />

            <!-- ✅ ADD THIS BLOCK for Backup & Restore -->
            <BackupRestore
              v-else-if="
                activeTab === 'backup-restore' && userRole === 'superadmin'
              "
            />
          </template>

          <!-- Unauthorized access message -->
          <div v-else class="unauthorized-message">
            <svg
              class="icon"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
              />
            </svg>
            <h2>Access Denied</h2>
            <p>You don't have permission to access this section.</p>
          </div>
        </main>
      </div>
    </template>

    <!-- Logout Modal -->
    <div
      v-if="showLogoutModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
      @click="!logoutLoading && (showLogoutModal = false)"
    >
      <div class="bg-white rounded-xl p-6 max-w-sm w-full mx-4" @click.stop>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Confirm Logout</h3>
        <p class="text-gray-600 mb-6 text-sm">
          Are you sure you want to logout?
        </p>
        <div class="flex justify-end space-x-3">
          <button
            @click="showLogoutModal = false"
            :disabled="logoutLoading"
            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-sm transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Cancel
          </button>
          <button
            @click="logout"
            :disabled="logoutLoading"
            class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm transition-colors duration-200 flex items-center gap-2 disabled:opacity-70 disabled:cursor-not-allowed"
          >
            <svg
              v-if="logoutLoading"
              class="animate-spin"
              width="14"
              height="14"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                stroke-opacity="0.3"
              />
              <path d="M21 12a9 9 0 00-9-9" />
            </svg>
            {{ logoutLoading ? "Logging out…" : "Logout" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.role-badge {
  font-size: 11px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 20px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  white-space: nowrap;
}

.role-badge-superadmin {
  background: #6b21a5;
  color: #f3e8ff;
  border: 1px solid #9333ea;
}

.role-badge-admin {
  background: #854d0e;
  color: #fef9c3;
  border: 1px solid #ca8a04;
}

.role-badge-finance {
  background: #065f46;
  color: #d1fae5;
  border: 1px solid #059669;
}

.unauthorized-message {
  text-align: center;
  padding: 60px 20px;
  background: white;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  max-width: 400px;
  margin: 40px auto;
}

.unauthorized-message .icon {
  width: 48px;
  height: 48px;
  color: #dc2626;
  margin-bottom: 16px;
}

.unauthorized-message h2 {
  font-size: 20px;
  font-weight: 600;
  color: #111827;
  margin: 0 0 8px;
}

.unauthorized-message p {
  font-size: 14px;
  color: #6b7280;
  margin: 0;
}

.animate-spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
