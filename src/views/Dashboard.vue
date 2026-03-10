<!-- src/views/Dashboard.vue -->
<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import AppSidebar from "@/components/Appsidebar.vue";
import DashboardTab from "@/components/Dashboardtab.vue";
import AddRemittanceTab from "@/components/Addremittancetab.vue";
import SearchPaymentTab from "@/components/Searchpaymenttab.vue";
import ReportsTab from "@/components/Reportstab.vue";

const router = useRouter();

const activeTab = ref("dashboard");
const sidebarCollapsed = ref(false);
const showLogoutModal = ref(false);
const isLoading = ref(false);
const logoutLoading = ref(false);

const user = ref(JSON.parse(localStorage.getItem("user") || "{}"));

const dashboardStats = ref({
  totalCollection: 0,
  totalMembers: 0,
  todayCollections: 0,
  pendingPayments: 0,
});
const recentPayments = ref([]);

const fetchDashboardData = async () => {
  isLoading.value = true;
  try {
    const [statsRes, paymentsRes] = await Promise.all([
      fetch("http://localhost/usc-attendance/backend/dashboard_stats.php"),
      fetch("http://localhost/usc-attendance/backend/recent_payments.php"),
    ]);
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
  await new Promise((r) => setTimeout(r, 900));
  localStorage.removeItem("isAuthenticated");
  localStorage.removeItem("user");
  router.push("/login");
};

const tabTitle = {
  dashboard: "Dashboard",
  "add-record": "Add Remittance Record",
  search: "Search Payment",
  reports: "Reports",
};

onMounted(fetchDashboardData);
</script>

<template>
  <div class="min-h-screen bg-gray-50 flex">
    <!-- Sidebar -->
    <AppSidebar
      :active-tab="activeTab"
      :collapsed="sidebarCollapsed"
      :user="user"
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
          <h1 class="text-xl font-semibold text-gray-800">
            {{ tabTitle[activeTab] }}
          </h1>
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
        <SearchPaymentTab v-else-if="activeTab === 'search'" />
        <ReportsTab v-else-if="activeTab === 'reports'" />
      </main>
    </div>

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
