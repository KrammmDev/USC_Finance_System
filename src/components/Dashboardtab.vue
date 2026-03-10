<!-- src/views/Dashboard.vue -->
<script setup>
import { ref, onMounted, computed } from "vue";

const stats = ref({
  totalCollection: 0,
  totalMembers: 0,
  todayCollections: 0,
  topCollegeDepartment: "N/A",
  topDepartmentCount: 0,
  topDepartmentAmount: 0, // Added to store the amount
});

const recentPayments = ref([]);
const isLoading = ref(true);
const error = ref(null);

// Compute top college department display with amount
const topDepartmentDisplay = computed(() => {
  if (stats.value.topCollegeDepartment === "N/A") {
    return "No data yet";
  }
  return `${stats.value.topCollegeDepartment} (₱${Number(stats.value.topDepartmentAmount).toLocaleString()})`;
});

const fetchDashboardData = async () => {
  isLoading.value = true;
  error.value = null;

  try {
    // ===== FETCH STATS =====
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
        topDepartmentAmount: statsData.data.top_department?.amount || 0, // Get the amount
      };
    } else {
      console.error("Stats API returned success: false", statsData);
    }

    // ===== FETCH PAYMENTS =====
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
      recentPayments.value = paymentsData.data;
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
          <svg
            width="14"
            height="14"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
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

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card stat-green">
        <div class="stat-top">
          <span class="stat-label">Total Collection</span>
          <div class="stat-icon-wrap green">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="12" cy="12" r="10" />
              <path
                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
              />
            </svg>
          </div>
        </div>
        <div class="stat-value">
          ₱{{ Number(stats.totalCollection).toLocaleString() }}
        </div>
        <div class="stat-sub">Membership Fee Collections</div>
        <div class="stat-bar green-bar"></div>
      </div>

      <div class="stat-card stat-blue">
        <div class="stat-top">
          <span class="stat-label">Number of Students</span>
          <div class="stat-icon-wrap blue">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
          </div>
        </div>
        <div class="stat-value">
          {{ Number(stats.totalMembers).toLocaleString() }}
        </div>
        <div class="stat-sub">Active members</div>
        <div class="stat-bar blue-bar"></div>
      </div>

      <div class="stat-card stat-amber">
        <div class="stat-top">
          <span class="stat-label">Today's Collections</span>
          <div class="stat-icon-wrap amber">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <circle cx="12" cy="12" r="10" />
              <polyline points="12 6 12 12 16 14" />
            </svg>
          </div>
        </div>
        <div class="stat-value">
          ₱{{ Number(stats.todayCollections).toLocaleString() }}
        </div>
        <div class="stat-sub">{{ new Date().toLocaleDateString() }}</div>
        <div class="stat-bar amber-bar"></div>
      </div>

      <div class="stat-card stat-rose">
        <div class="stat-top">
          <span class="stat-label">Top College/Department</span>
          <div class="stat-icon-wrap rose">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
              <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
              <line x1="6" y1="8" x2="10" y2="8" />
              <line x1="6" y1="12" x2="10" y2="12" />
              <line x1="14" y1="8" x2="18" y2="8" />
              <line x1="14" y1="12" x2="18" y2="12" />
            </svg>
          </div>
        </div>
        <!-- Changed: Now shows the college with highest sales amount -->
        <div class="stat-value">{{ stats.topCollegeDepartment }}</div>
        <div class="stat-sub">
          Total Sales: ₱{{ Number(stats.topDepartmentAmount).toLocaleString() }}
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
        <button class="export-btn">
          <svg
            width="15"
            height="15"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="7 10 12 15 17 10" />
            <line x1="12" y1="15" x2="12" y2="3" />
          </svg>
          Export
        </button>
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
                  <svg class="spinner" viewBox="0 0 24 24" fill="none">
                    <circle
                      cx="12"
                      cy="12"
                      r="10"
                      stroke="currentColor"
                      stroke-width="3"
                      style="opacity: 0.2"
                    />
                    <path
                      fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                    />
                  </svg>
                  <span>Loading records...</span>
                </div>
              </td>
            </tr>

            <!-- Error State -->
            <tr v-else-if="error">
              <td colspan="10" class="empty-cell">
                <div class="error-state">
                  <svg
                    width="36"
                    height="36"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                  >
                    <circle cx="12" cy="12" r="10" stroke-width="1.5" />
                    <line x1="12" y1="8" x2="12" y2="12" stroke-width="1.5" />
                    <circle cx="12" cy="16" r="1" fill="currentColor" />
                  </svg>
                  <p>{{ error }}</p>
                </div>
              </td>
            </tr>

            <!-- Empty State -->
            <tr v-else-if="!recentPayments || recentPayments.length === 0">
              <td colspan="10" class="empty-cell">
                <div class="empty-state">
                  <svg
                    width="36"
                    height="36"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                  >
                    <path
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                    />
                  </svg>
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
                ₱{{ Number(payment.amount || 0).toLocaleString() }}
              </td>
              <td class="students-cell">
                {{ payment.number_of_students || "0" }}
              </td>
              <td class="section-cell">
                <span class="section-badge">{{ payment.section || "—" }}</span>
              </td>
              <td class="processor-cell">
                <div class="processor-info">
                  <svg
                    width="12"
                    height="12"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                  >
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                  </svg>
                  <span class="processor-name">{{
                    payment.processed_by || "Unknown"
                  }}</span>
                </div>
              </td>
              <td class="date-cell">
                {{
                  payment.date_created
                    ? new Date(payment.date_created).toLocaleDateString(
                        "en-US",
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
  /* background: #f4f6f9; */
  min-height: 100vh;
  padding: 2rem 2.5rem;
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

.export-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: #0f1117;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 0.55rem 1.1rem;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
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

.spinner {
  width: 20px;
  height: 20px;
  animation: spin 0.8s linear infinite;
  color: #17a34a;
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
