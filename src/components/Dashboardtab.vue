<!-- src/views/Dashboard.vue -->
<script setup>
import { ref, onMounted, computed } from "vue";

// ✅ IMPORT FONT AWESOME
import { library } from "@fortawesome/fontawesome-svg-core";
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import {
  faPesoSign,
  faUsers,
  faClock,
  faBuildingColumns,
  faCalendarDay,
  faUser,
  faCircleExclamation,
  faFileLines,
  faSpinner,
} from "@fortawesome/free-solid-svg-icons";

// Add icons to library
library.add(
  faPesoSign,
  faUsers,
  faClock,
  faBuildingColumns,
  faCalendarDay,
  faUser,
  faCircleExclamation,
  faFileLines,
  faSpinner,
);

const stats = ref({
  totalCollection: 0,
  totalMembers: 0,
  todayCollections: 0,
  topCollegeDepartment: "N/A",
  topDepartmentCount: 0,
  topDepartmentAmount: 0,
});

const recentPayments = ref([]);
const isLoading = ref(true);
const error = ref(null);

const fetchDashboardData = async () => {
  isLoading.value = true;
  error.value = null;

  try {
    // ===== FETCH STATS (EXCLUDING DELETED RECORDS) =====
    const statsResponse = await fetch(
      "http://localhost/usc-membership/backend/dashboard_stats.php",
      {
        credentials: "include",
        mode: "cors",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      },
    );

    if (!statsResponse.ok) {
      throw new Error(`Stats HTTP error! status: ${statsResponse.status}`);
    }

    const statsText = await statsResponse.text();

    let statsData;
    try {
      statsData = JSON.parse(statsText);
    } catch (e) {
      console.error("Stats JSON parse error:", e);
      throw new Error("Invalid JSON response from stats server");
    }

    // ===== UPDATE STATS =====
    if (statsData.success) {
      stats.value = {
        totalCollection: statsData.data.total_amount || 0,
        totalMembers: statsData.data.total_students || 0,
        todayCollections: statsData.data.today_collections || 0,
        topCollegeDepartment: statsData.data.top_department?.name || "N/A",
        topDepartmentCount: statsData.data.top_department?.count || 0,
        topDepartmentAmount: statsData.data.top_department?.amount || 0,
      };
    } else {
      console.error("Stats API returned success: false", statsData);
    }

    // ===== FETCH PAYMENTS (EXCLUDING DELETED RECORDS) =====
    const paymentsResponse = await fetch(
      "http://localhost/usc-membership/backend/recent_payments.php",
      {
        credentials: "include",
        mode: "cors",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      },
    );

    if (!paymentsResponse.ok) {
      throw new Error(
        `Payments HTTP error! status: ${paymentsResponse.status}`,
      );
    }

    const paymentsText = await paymentsResponse.text();

    let paymentsData;
    try {
      paymentsData = JSON.parse(paymentsText);
    } catch (e) {
      console.error("Payments JSON parse error:", e);
      throw new Error("Invalid JSON response from payments server");
    }

    if (paymentsData.success) {
      // Filter out any records that might have slipped through (double-check)
      recentPayments.value = (paymentsData.data || []).filter(
        (payment) => !payment.deleted_at, // Safety filter
      );
    } else {
      throw new Error(paymentsData.message || "Failed to load payments");
    }
  } catch (err) {
    console.error("Fetch error:", err);
    error.value = err.message;
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => {
  fetchDashboardData();
});
</script>

<template>
  <div class="dashboard-root">
    <!-- Page Header -->
    <div class="page-header">
      <div class="header-left">
        <p class="header-label">Overview</p>
        <h1 class="header-title">Membership Fee Dashboard</h1>
      </div>
      <div class="header-right">
        <span class="date-badge">
          <FontAwesomeIcon :icon="['fas', 'calendar-day']" class="icon-sm" />
          {{
            new Date().toLocaleDateString("en-PH", {
              weekday: "long",
              year: "numeric",
              month: "long",
              day: "numeric",
            })
          }}
        </span>
      </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card stat-green">
        <div class="stat-top">
          <span class="stat-label">Total Collection</span>
          <div class="stat-icon-wrap green">
            <FontAwesomeIcon :icon="['fas', 'peso-sign']" class="icon-md" />
          </div>
        </div>
        <div class="stat-value">
          ₱{{ Number(stats.totalCollection).toLocaleString("en-PH") }}
        </div>
        <div class="stat-sub">Membership Fee Collections</div>
        <div class="stat-bar green-bar"></div>
      </div>

      <div class="stat-card stat-blue">
        <div class="stat-top">
          <span class="stat-label">Number of Students</span>
          <div class="stat-icon-wrap blue">
            <FontAwesomeIcon :icon="['fas', 'users']" class="icon-md" />
          </div>
        </div>
        <div class="stat-value">
          {{ Number(stats.totalMembers).toLocaleString("en-PH") }}
        </div>
        <div class="stat-sub">Active members</div>
        <div class="stat-bar blue-bar"></div>
      </div>

      <div class="stat-card stat-amber">
        <div class="stat-top">
          <span class="stat-label">Today's Collections</span>
          <div class="stat-icon-wrap amber">
            <FontAwesomeIcon :icon="['fas', 'clock']" class="icon-md" />
          </div>
        </div>
        <div class="stat-value">
          ₱{{ Number(stats.todayCollections).toLocaleString("en-PH") }}
        </div>
        <div class="stat-sub">{{ new Date().toLocaleDateString("en-PH") }}</div>
        <div class="stat-bar amber-bar"></div>
      </div>

      <div class="stat-card stat-rose">
        <div class="stat-top">
          <span class="stat-label">Top College/Department</span>
          <div class="stat-icon-wrap rose">
            <FontAwesomeIcon
              :icon="['fas', 'building-columns']"
              class="icon-md"
            />
          </div>
        </div>
        <div class="stat-value">{{ stats.topCollegeDepartment }}</div>
        <div class="stat-sub">
          Total Sales: ₱{{
            Number(stats.topDepartmentAmount).toLocaleString("en-PH")
          }}
        </div>
        <div class="stat-bar rose-bar"></div>
      </div>
    </div>

    <!-- Recent Payments Table -->
    <div class="table-card">
      <div class="table-header">
        <div class="table-title-group">
          <h2 class="table-title">Recent Payments</h2>
          <span class="table-subtitle">Latest transaction records</span>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Reference No.</th>
              <th>Remitter</th>
              <th>Organization</th>
              <th>College/Dept</th>
              <th>Amount</th>
              <th>Students</th>
              <th>Section</th>
              <th>Processed By</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <!-- Loading State -->
            <tr v-if="isLoading">
              <td colspan="10" class="empty-cell">
                <div class="loading-state">
                  <FontAwesomeIcon
                    :icon="['fas', 'spinner']"
                    class="icon-md spinner"
                    spin
                  />
                  <span>Loading records...</span>
                </div>
              </td>
            </tr>

            <!-- Error State -->
            <tr v-else-if="error">
              <td colspan="10" class="empty-cell">
                <div class="error-state">
                  <FontAwesomeIcon
                    :icon="['fas', 'circle-exclamation']"
                    class="icon-xl"
                  />
                  <p>{{ error }}</p>
                </div>
              </td>
            </tr>

            <!-- Empty State -->
            <tr v-else-if="!recentPayments || recentPayments.length === 0">
              <td colspan="10" class="empty-cell">
                <div class="empty-state">
                  <FontAwesomeIcon
                    :icon="['fas', 'file-lines']"
                    class="icon-xl"
                  />
                  <p>No recent payments found</p>
                </div>
              </td>
            </tr>

            <!-- Data Rows -->
            <tr
              v-else
              v-for="payment in recentPayments"
              :key="payment.id"
              class="data-row"
            >
              <td class="id-cell">{{ payment.id }}</td>
              <td class="ref-cell">{{ payment.reference_number }}</td>
              <td class="remitter-cell">
                <span class="remitter-badge">{{
                  payment.officer_name || "—"
                }}</span>
              </td>
              <td class="org-cell">
                <span class="org-badge">{{ payment.organization || "—" }}</span>
              </td>
              <td class="dept-cell">
                <span class="dept-badge">{{
                  payment.college_department || "N/A"
                }}</span>
              </td>
              <td class="amount-cell">
                ₱{{ Number(payment.amount || 0).toLocaleString("en-PH") }}
              </td>
              <td class="students-cell">
                {{ payment.number_of_students || "0" }}
              </td>
              <td class="section-cell">
                <span class="section-badge">{{ payment.section || "—" }}</span>
              </td>
              <td class="processor-cell">
                <div class="processor-info">
                  <FontAwesomeIcon :icon="['fas', 'user']" class="icon-xs" />
                  <span class="processor-name">{{
                    payment.processed_by || "Unknown"
                  }}</span>
                </div>
              </td>
              <td class="date-cell">
                {{
                  payment.date_created
                    ? new Date(payment.date_created).toLocaleDateString(
                        "en-PH",
                        {
                          year: "numeric",
                          month: "short",
                          day: "numeric",
                        },
                      )
                    : "—"
                }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap");

.dashboard-root {
  font-family: "DM Sans", sans-serif;
  min-height: 100vh;
  padding: 4px 0;
  color: #1a1d23;
}

/* Header */
.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  margin-bottom: 2rem;
}

.header-label {
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: #7c8494;
  margin: 0 0 0.25rem;
}

.header-title {
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.03em;
  color: #0f1117;
  margin: 0;
}

.date-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #fff;
  border: 1px solid #e2e5eb;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.8rem;
  font-weight: 500;
  color: #555c6e;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.25rem;
  margin-bottom: 1.75rem;
}

.stat-card {
  background: #fff;
  border-radius: 14px;
  padding: 1.4rem 1.5rem 1.2rem;
  border: 1px solid #e8eaf0;
  position: relative;
  overflow: hidden;
}

.stat-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 1rem;
}

.stat-label {
  font-size: 0.78rem;
  font-weight: 600;
  text-transform: uppercase;
  color: #8891a4;
}

.stat-icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.stat-icon-wrap.green {
  background: #e8f7ee;
  color: #17a34a;
}
.stat-icon-wrap.blue {
  background: #e8f0fd;
  color: #2563eb;
}
.stat-icon-wrap.amber {
  background: #fef3e2;
  color: #d97706;
}
.stat-icon-wrap.rose {
  background: #fde8e8;
  color: #dc2626;
}

.stat-value {
  font-size: 1.7rem;
  font-weight: 700;
  color: #0f1117;
  line-height: 1;
  margin-bottom: 0.35rem;
}

.stat-sub {
  font-size: 0.76rem;
  color: #a0a8b8;
  margin-bottom: 1.1rem;
}

.stat-bar {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 3px;
}

.green-bar {
  background: linear-gradient(90deg, #22c55e, #16a34a);
}
.blue-bar {
  background: linear-gradient(90deg, #60a5fa, #2563eb);
}
.amber-bar {
  background: linear-gradient(90deg, #fbbf24, #d97706);
}
.rose-bar {
  background: linear-gradient(90deg, #f87171, #dc2626);
}

/* Table Card */
.table-card {
  background: #fff;
  border-radius: 14px;
  border: 1px solid #e8eaf0;
  overflow: hidden;
  margin-bottom: 2rem;
}

.table-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.75rem;
  border-bottom: 1px solid #f0f2f7;
}

.table-title {
  font-size: 1rem;
  font-weight: 700;
  color: #0f1117;
  margin: 0 0 0.15rem;
}

.table-subtitle {
  font-size: 0.76rem;
  color: #a0a8b8;
}

/* Table */
.table-wrap {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
}

.data-table th {
  padding: 0.75rem 1.5rem;
  text-align: left;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #8891a4;
  border-bottom: 1px solid #eef0f6;
  white-space: nowrap;
  background: #f8f9fc;
}

.data-row {
  border-bottom: 1px solid #f4f6f9;
}

.data-table td {
  padding: 1rem 1.5rem;
  vertical-align: middle;
}

.id-cell {
  font-family: "DM Mono", monospace;
  font-size: 0.75rem;
  color: #b0b8cc;
}

.ref-cell {
  font-family: "DM Mono", monospace;
  font-size: 0.78rem;
  color: #555c6e;
}

/* Badges */
.remitter-badge {
  display: inline-block;
  background: #e8f0fe;
  color: #1e40af;
  font-size: 0.8rem;
  font-weight: 500;
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
}

.org-badge {
  display: inline-block;
  background: #eef1f8;
  color: #4a5578;
  font-size: 0.73rem;
  font-weight: 600;
  padding: 0.25rem 0.65rem;
  border-radius: 5px;
}

.section-badge {
  display: inline-block;
  background: #f0f4ff;
  color: #3b5bdb;
  font-size: 0.73rem;
  font-weight: 700;
  padding: 0.22rem 0.6rem;
  border-radius: 5px;
  text-transform: uppercase;
}

.dept-badge {
  display: inline-block;
  background: #f0e7ff;
  color: #6d28d9;
  font-size: 0.73rem;
  font-weight: 600;
  padding: 0.25rem 0.65rem;
  border-radius: 5px;
}

.amount-cell {
  font-weight: 700;
  color: #17a34a;
  font-size: 0.88rem;
}

/* Processor */
.processor-info {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  background: #f3f4f6;
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
  width: fit-content;
}

.processor-info svg {
  stroke: #6b7280;
}

.processor-name {
  font-size: 0.8rem;
  font-weight: 600;
  color: #1f2937;
}

.date-cell {
  color: #8891a4;
  font-size: 0.8rem;
}

/* States */
.empty-cell {
  padding: 3.5rem 1.5rem !important;
  text-align: center;
}

.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.6rem;
  color: #8891a4;
}

.error-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.6rem;
  color: #dc2626;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.6rem;
  color: #b0b8cc;
}

/* Icon size utilities */
.icon-xs {
  width: 12px;
  height: 12px;
}

.icon-sm {
  width: 14px;
  height: 14px;
}

.icon-md {
  width: 18px;
  height: 18px;
}

.icon-lg {
  width: 24px;
  height: 24px;
}

.icon-xl {
  width: 36px;
  height: 36px;
}

/* Spinner animation */
.spinner {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* Responsive */
@media (max-width: 1100px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 600px) {
  .dashboard-root {
    padding: 1.25rem 1rem;
  }
  .stats-grid {
    grid-template-columns: 1fr;
  }
}
</style>
