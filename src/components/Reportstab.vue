<!-- src/components/ReportsTab.vue -->
<script setup>
import { ref, watch, onMounted, computed } from "vue";
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend,
  ArcElement,
  Filler,
} from "chart.js";
import { Line, Pie } from "vue-chartjs";

// Register ChartJS components
ChartJS.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend,
  ArcElement,
  Filler,
);

const months = [
  { value: 1, label: "January" },
  { value: 2, label: "February" },
  { value: 3, label: "March" },
  { value: 4, label: "April" },
  { value: 5, label: "May" },
  { value: 6, label: "June" },
  { value: 7, label: "July" },
  { value: 8, label: "August" },
  { value: 9, label: "September" },
  { value: 10, label: "October" },
  { value: 11, label: "November" },
  { value: 12, label: "December" },
];

const currentDate = new Date();
const currentDateString = computed(() => {
  return currentDate.toLocaleDateString("en-US", {
    weekday: "long",
    year: "numeric",
    month: "long",
    day: "numeric",
  });
});

const reportType = ref("monthly");
const reportYear = ref(new Date().getFullYear());
const reportMonth = ref(new Date().getMonth() + 1);
const reportData = ref(null);
const reportLoading = ref(false);
const activeChart = ref("both");
const showCharts = ref(true);
const errorMessage = ref("");

const pieChartData = ref(null);
const lineChartData = ref(null);

// Helper function to extract amount from any format
const extractAmount = (amount) => {
  if (amount === null || amount === undefined) return 0;

  // If it's already a number
  if (typeof amount === "number") return amount;

  // If it's a string
  if (typeof amount === "string") {
    const parsed = parseFloat(amount);
    return isNaN(parsed) ? 0 : parsed;
  }

  // If it's an object
  if (typeof amount === "object") {
    // Try common property names
    if (amount.value !== undefined) return parseFloat(amount.value) || 0;
    if (amount.amount !== undefined) return parseFloat(amount.amount) || 0;
    if (amount.total !== undefined) return parseFloat(amount.total) || 0;
    if (amount.raw !== undefined) return parseFloat(amount.raw) || 0;

    // If it has a toString method that returns a number
    if (amount.toString) {
      const parsed = parseFloat(amount.toString());
      if (!isNaN(parsed)) return parsed;
    }
  }

  return 0;
};

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: "bottom",
      labels: {
        font: { size: 11, family: "'DM Sans', sans-serif" },
        color: "#64748b",
        padding: 16,
        usePointStyle: true,
        pointStyleWidth: 8,
      },
    },
    tooltip: {
      backgroundColor: "#0f172a",
      titleColor: "#f1f5f9",
      bodyColor: "#cbd5e1",
      padding: 12,
      cornerRadius: 6,
      callbacks: {
        label: function (context) {
          let label = context.dataset.label || "";
          if (label) label += ": ";
          // Fix: use context.parsed.y for line chart, context.parsed for pie
          const value = context.parsed?.y ?? context.parsed ?? 0;
          label +=
            "₱" +
            Number(value).toLocaleString("en-US", {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2,
            });
          return label;
        },
      },
    },
  },
};

const lineChartOptions = {
  ...chartOptions,
  scales: {
    y: {
      beginAtZero: true,
      grid: { color: "rgba(148,163,184,0.12)", drawBorder: false },
      border: { display: false },
      ticks: {
        callback: (value) => "₱" + value.toLocaleString(),
        color: "#94a3b8",
        font: { size: 11, family: "'DM Sans', sans-serif" },
      },
    },
    x: {
      grid: { display: false },
      border: { display: false },
      ticks: {
        color: "#94a3b8",
        font: { size: 11, family: "'DM Sans', sans-serif" },
      },
    },
  },
};

onMounted(() => {
  generateReport();
});

const generateReport = async () => {
  reportLoading.value = true;
  reportData.value = null;
  pieChartData.value = null;
  lineChartData.value = null;
  errorMessage.value = "";

  try {
    let url = "http://localhost/usc-membership/backend/recent_payments.php";
    url += "?_=" + Date.now();

    const response = await fetch(url, {
      method: "GET",
      headers: { Accept: "application/json" },
    });

    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

    const data = await response.json();

    if (data.success === true) {
      const records = data.data || [];

      // Filter records based on report type
      let filteredRecords = records;

      if (reportType.value === "monthly") {
        filteredRecords = records.filter((record) => {
          const recordDate = new Date(record.date_created);
          return (
            recordDate.getMonth() + 1 === reportMonth.value &&
            recordDate.getFullYear() === reportYear.value
          );
        });
      } else if (reportType.value === "annual") {
        filteredRecords = records.filter((record) => {
          const recordDate = new Date(record.date_created);
          return recordDate.getFullYear() === reportYear.value;
        });
      }

      // Calculate total amount
      let totalAmount = 0;
      filteredRecords.forEach((record) => {
        totalAmount += extractAmount(record.amount);
      });

      reportData.value = {
        records: filteredRecords,
        totalAmount,
        totalCount: filteredRecords.length,
        period: reportLabel(),
      };

      // Generate charts if there are records
      if (filteredRecords.length > 0) {
        generatePieChart(filteredRecords);
        generateLineChart(filteredRecords);
      }
    } else {
      errorMessage.value = data.message || "Error fetching data";
      reportData.value = {
        records: [],
        totalAmount: 0,
        totalCount: 0,
        period: reportLabel(),
      };
    }
  } catch (err) {
    errorMessage.value = err.message;
    reportData.value = {
      records: [],
      totalAmount: 0,
      totalCount: 0,
      period: reportLabel(),
    };
  } finally {
    reportLoading.value = false;
  }
};

const generatePieChart = (records) => {
  const orgGroups = {};

  records.forEach((record) => {
    const org = record.organization || "Unassigned";
    const amount = extractAmount(record.amount);

    if (!orgGroups[org]) {
      orgGroups[org] = 0;
    }
    orgGroups[org] += amount;
  });

  // Sort organizations by amount (highest first)
  const sortedOrgs = Object.entries(orgGroups)
    .sort((a, b) => b[1] - a[1])
    .slice(0, 6); // Limit to top 6

  const orgLabels = sortedOrgs.map((item) => item[0]);
  const orgAmounts = sortedOrgs.map((item) => item[1]);

  // Generate colors
  const backgroundColors = [
    "rgba(14,165,233,0.8)",
    "rgba(16,185,129,0.8)",
    "rgba(99,102,241,0.8)",
    "rgba(245,158,11,0.8)",
    "rgba(239,68,68,0.8)",
    "rgba(20,184,166,0.8)",
  ];

  const borderColors = [
    "#0ea5e9",
    "#10b981",
    "#6366f1",
    "#f59e0b",
    "#ef4444",
    "#14b8a6",
  ];

  pieChartData.value = {
    labels: orgLabels,
    datasets: [
      {
        label: "Collection by Organization",
        data: orgAmounts,
        backgroundColor: backgroundColors.slice(0, orgLabels.length),
        borderColor: borderColors.slice(0, orgLabels.length),
        borderWidth: 2,
        hoverOffset: 4,
      },
    ],
  };
};

const generateLineChart = (records) => {
  if (records.length === 0) return;

  const sortedRecords = [...records].sort(
    (a, b) => new Date(a.date_created) - new Date(b.date_created),
  );

  if (reportType.value === "monthly") {
    // Get the month and year from the first record
    const firstDate = new Date(sortedRecords[0].date_created);
    const year = firstDate.getFullYear();
    const month = firstDate.getMonth();

    // Get the last day of the month
    const lastDay = new Date(year, month + 1, 0).getDate();

    // Initialize ALL days with 0
    const dailyGroups = {};
    for (let day = 1; day <= lastDay; day++) {
      dailyGroups[day] = 0;
    }

    // Fill in actual data
    sortedRecords.forEach((record) => {
      const day = new Date(record.date_created).getDate();
      const amount = extractAmount(record.amount);
      dailyGroups[day] += amount;
    });

    // Create arrays for ALL days
    const days = Array.from({ length: lastDay }, (_, i) => i + 1);
    const chartData = days.map((day) => dailyGroups[day]);

    // Only show days that have data or are within range
    const labels = days.map((day) => {
      // Show actual date instead of "Day X"
      const date = new Date(year, month, day);
      return date.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      });
    });

    lineChartData.value = {
      labels: labels,
      datasets: [
        {
          label: "Daily Collections",
          data: chartData,
          borderColor: "#0ea5e9",
          backgroundColor: "rgba(14,165,233,0.08)",
          tension: 0.4,
          fill: true,
          pointBackgroundColor: "#0284c7",
          pointBorderColor: "#fff",
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 7,
        },
      ],
    };
  } else if (reportType.value === "annual") {
    // Initialize ALL months with 0
    const monthlyGroups = {};
    for (let month = 1; month <= 12; month++) {
      monthlyGroups[month] = 0;
    }

    // Fill in actual data
    sortedRecords.forEach((record) => {
      const month = new Date(record.date_created).getMonth() + 1;
      const amount = extractAmount(record.amount);
      monthlyGroups[month] += amount;
    });

    lineChartData.value = {
      labels: months.map((m) => m.label.substring(0, 3)),
      datasets: [
        {
          label: "Monthly Collections",
          data: months.map((m) => monthlyGroups[m.value]),
          borderColor: "#0ea5e9",
          backgroundColor: "rgba(14,165,233,0.08)",
          tension: 0.4,
          fill: true,
          pointBackgroundColor: "#0284c7",
          pointBorderColor: "#fff",
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 7,
        },
      ],
    };
  } else {
    // For "all" records - group by month-year
    const monthlyGroups = {};
    const monthLabels = [];

    // Sort records by date
    const allDates = [
      ...new Set(
        sortedRecords.map((r) => {
          const d = new Date(r.date_created);
          return `${d.getFullYear()}-${d.getMonth() + 1}`;
        }),
      ),
    ].sort();

    allDates.forEach((dateKey) => {
      const [year, month] = dateKey.split("-").map(Number);
      const label = `${months[month - 1].label.substring(0, 3)} ${year}`;
      monthLabels.push(label);
      monthlyGroups[label] = 0;
    });

    // Fill in actual data
    sortedRecords.forEach((record) => {
      const date = new Date(record.date_created);
      const label = `${months[date.getMonth()].label.substring(0, 3)} ${date.getFullYear()}`;
      const amount = extractAmount(record.amount);
      monthlyGroups[label] += amount;
    });

    lineChartData.value = {
      labels: monthLabels,
      datasets: [
        {
          label: "Monthly Collections",
          data: monthLabels.map((label) => monthlyGroups[label]),
          borderColor: "#0ea5e9",
          backgroundColor: "rgba(14,165,233,0.08)",
          tension: 0.4,
          fill: true,
          pointBackgroundColor: "#0284c7",
          pointBorderColor: "#fff",
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 7,
        },
      ],
    };
  }
};

const reportLabel = () => {
  if (reportType.value === "monthly") {
    return `${months.find((m) => m.value === reportMonth.value)?.label} ${reportYear.value}`;
  }
  if (reportType.value === "annual") return reportYear.value.toString();
  return "All Records";
};

const exportToCSV = () => {
  if (!reportData.value?.records.length) return;

  const records = reportData.value.records;
  const headers = [
    "Reference #",
    "Officer Name",
    "Organization",
    "Amount",
    "Date",
  ];

  const csvData = records.map((r) => [
    r.reference_number || "",
    r.officer_name || "",
    r.organization || "",
    extractAmount(r.amount).toFixed(2),
    new Date(r.date_created).toLocaleDateString(),
  ]);

  // Add total row
  csvData.push([]);
  csvData.push(["TOTAL", "", "", reportData.value.totalAmount.toFixed(2), ""]);

  const csvContent = [
    headers.join(","),
    ...csvData.map((row) => row.map((cell) => `"${cell}"`).join(",")),
  ].join("\n");

  const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
  const link = document.createElement("a");
  link.setAttribute("href", URL.createObjectURL(blob));
  link.setAttribute(
    "download",
    `usc-report-${reportLabel().replace(/\s+/g, "-").toLowerCase()}.csv`,
  );
  link.style.visibility = "hidden";
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

watch([reportType, reportYear, reportMonth], () => {
  generateReport();
});
</script>

<template>
  <div class="reports-root">
    <!-- Page Header -->
    <div class="page-header">
      <div class="page-header-left">
        <div class="page-title-row">
          <span class="page-eyebrow">USC Finance Committee</span>
        </div>
        <h1 class="page-title">Financial Reports</h1>
        <p class="page-subtitle">{{ currentDateString }}</p>
      </div>
      <div class="page-header-right">
        <div class="header-badge">
          <span class="badge-dot"></span>
          Live Data
        </div>
      </div>
    </div>

    <!-- Controls Panel -->
    <div class="panel controls-panel">
      <div class="panel-header">
        <div class="panel-title-row">
          <svg
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <line x1="4" y1="6" x2="20" y2="6" />
            <line x1="4" y1="12" x2="14" y2="12" />
            <line x1="4" y1="18" x2="10" y2="18" />
          </svg>
          <span>Report Parameters</span>
        </div>
      </div>

      <div class="controls-grid">
        <div class="field-group">
          <label class="field-label">Report Type</label>
          <div class="select-wrapper">
            <select v-model="reportType" class="field-select">
              <option value="monthly">Monthly</option>
              <option value="annual">Annual</option>
              <option value="all">All Records</option>
            </select>
            <svg
              class="select-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <polyline points="6 9 12 15 18 9" />
            </svg>
          </div>
        </div>

        <div class="field-group">
          <label class="field-label">Year</label>
          <div class="select-wrapper">
            <select v-model="reportYear" class="field-select">
              <option v-for="y in [2024, 2025, 2026]" :key="y" :value="y">
                {{ y }}
              </option>
            </select>
            <svg
              class="select-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <polyline points="6 9 12 15 18 9" />
            </svg>
          </div>
        </div>

        <div
          class="field-group"
          :style="{
            visibility: reportType === 'monthly' ? 'visible' : 'hidden',
          }"
        >
          <label class="field-label">Month</label>
          <div class="select-wrapper">
            <select v-model="reportMonth" class="field-select">
              <option v-for="m in months" :key="m.value" :value="m.value">
                {{ m.label }}
              </option>
            </select>
            <svg
              class="select-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <polyline points="6 9 12 15 18 9" />
            </svg>
          </div>
        </div>

        <div class="field-group field-action">
          <button
            @click="generateReport"
            :disabled="reportLoading"
            class="btn-generate"
          >
            <svg
              v-if="reportLoading"
              class="spin-icon"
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
            <svg
              v-else
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              width="15"
              height="15"
            >
              <polyline points="1 4 1 10 7 10" />
              <path d="M3.51 15a9 9 0 101.46-4" />
            </svg>
            {{ reportLoading ? "Generating…" : "Generate Report" }}
          </button>
        </div>
      </div>

      <!-- Error -->
      <div v-if="errorMessage" class="error-banner">
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          width="15"
          height="15"
        >
          <circle cx="12" cy="12" r="10" />
          <line x1="12" y1="8" x2="12" y2="12" />
          <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        {{ errorMessage }}
      </div>

      <!-- Chart toggles -->
      <div
        v-if="reportData && reportData.records.length > 0"
        class="chart-toggles"
      >
        <label class="toggle-label">
          <div
            class="toggle-switch"
            :class="{ active: showCharts }"
            @click="showCharts = !showCharts"
          >
            <div class="toggle-knob"></div>
          </div>
          <span>Show Charts</span>
        </label>

        <div v-if="showCharts" class="chart-type-pills">
          <button
            v-for="type in ['both', 'pie', 'line']"
            :key="type"
            @click="activeChart = type"
            :class="['pill-btn', activeChart === type ? 'pill-active' : '']"
          >
            {{ type.charAt(0).toUpperCase() + type.slice(1) }}
          </button>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="reportLoading" class="panel loading-panel">
      <div class="loading-content">
        <div class="loading-spinner"></div>
        <p class="loading-text">Compiling report data…</p>
      </div>
    </div>

    <!-- Report Output -->
    <div v-else-if="reportData" class="panel report-panel">
      <!-- Report Header -->
      <div class="report-panel-header">
        <div>
          <p class="report-meta-label">REPORT PERIOD</p>
          <h2 class="report-period-title">
            {{
              reportType === "monthly"
                ? months.find((m) => m.value === reportMonth)?.label +
                  " " +
                  reportYear
                : reportType === "annual"
                  ? "Year " + reportYear
                  : "All Time"
            }}
          </h2>
          <p class="report-generated">
            Generated on
            {{
              new Date().toLocaleDateString("en-US", {
                year: "numeric",
                month: "long",
                day: "numeric",
              })
            }}
          </p>
        </div>
        <button
          @click="exportToCSV"
          :disabled="!reportData.records || reportData.records.length === 0"
          class="btn-export"
        >
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            width="15"
            height="15"
          >
            <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" />
            <polyline points="7 10 12 15 17 10" />
            <line x1="12" y1="15" x2="12" y2="3" />
          </svg>
          Export CSV
        </button>
      </div>

      <!-- KPI Cards -->
      <div class="kpi-row">
        <div class="kpi-card kpi-green">
          <div class="kpi-icon">
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              width="20"
              height="20"
            >
              <line x1="12" y1="1" x2="12" y2="23" />
              <path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
            </svg>
          </div>
          <div>
            <p class="kpi-label">Total Collected</p>
            <p class="kpi-value">
              ₱{{
                Number(reportData.totalAmount || 0).toLocaleString("en-US", {
                  minimumFractionDigits: 2,
                  maximumFractionDigits: 2,
                })
              }}
            </p>
          </div>
        </div>

        <div class="kpi-card kpi-blue">
          <div class="kpi-icon">
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              width="20"
              height="20"
            >
              <rect x="3" y="4" width="18" height="18" rx="2" />
              <line x1="16" y1="2" x2="16" y2="6" />
              <line x1="8" y1="2" x2="8" y2="6" />
              <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
          </div>
          <div>
            <p class="kpi-label">Total Transactions</p>
            <p class="kpi-value">{{ reportData.totalCount || 0 }}</p>
          </div>
        </div>

        <div class="kpi-card kpi-indigo">
          <div class="kpi-icon">
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              width="20"
              height="20"
            >
              <path
                d="M20 7H4a2 2 0 00-2 2v6a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"
              />
              <path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16" />
            </svg>
          </div>
          <div>
            <p class="kpi-label">Average per Transaction</p>
            <p class="kpi-value">
              ₱{{
                reportData.totalCount > 0
                  ? Number(
                      reportData.totalAmount / reportData.totalCount,
                    ).toLocaleString("en-US", {
                      minimumFractionDigits: 2,
                      maximumFractionDigits: 2,
                    })
                  : "0.00"
              }}
            </p>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div
        v-if="
          showCharts &&
          reportData.records.length > 0 &&
          (pieChartData || lineChartData)
        "
        class="charts-section"
      >
        <div class="charts-section-header">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            width="15"
            height="15"
          >
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
          </svg>
          Visual Analytics
        </div>

        <div v-if="activeChart === 'both'" class="charts-grid">
          <div v-if="pieChartData" class="chart-card">
            <p class="chart-title">Collection by Organization</p>
            <div class="chart-canvas-wrap">
              <Pie :data="pieChartData" :options="chartOptions" />
            </div>
          </div>
          <div v-if="lineChartData" class="chart-card">
            <p class="chart-title">
              {{ reportType === "monthly" ? "Daily" : "Monthly" }} Collection
              Trend
            </p>
            <div class="chart-canvas-wrap">
              <Line :data="lineChartData" :options="lineChartOptions" />
            </div>
          </div>
        </div>

        <div
          v-else-if="activeChart === 'pie' && pieChartData"
          class="chart-single-wrap"
        >
          <div class="chart-card chart-card-single">
            <p class="chart-title">Collection by Organization</p>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Pie :data="pieChartData" :options="chartOptions" />
            </div>
          </div>
        </div>

        <div
          v-else-if="activeChart === 'line' && lineChartData"
          class="chart-single-wrap chart-single-wide"
        >
          <div class="chart-card chart-card-single">
            <p class="chart-title">
              {{ reportType === "monthly" ? "Daily" : "Monthly" }} Collection
              Trend
            </p>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Line :data="lineChartData" :options="lineChartOptions" />
            </div>
          </div>
        </div>
      </div>

      <!-- Table Divider -->
      <div class="table-section-header">
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          width="15"
          height="15"
        >
          <path d="M3 3h18v18H3z" />
          <path d="M3 9h18M3 15h18M9 3v18" />
        </svg>
        Transaction Records
        <span class="record-count"
          >{{ reportData.records.length }} entries</span
        >
      </div>

      <!-- Table -->
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Reference #</th>
              <th>Officer Name</th>
              <th>Organization</th>
              <th>Amount</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!reportData.records || reportData.records.length === 0">
              <td colspan="5" class="empty-row">
                <div class="empty-state">
                  <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    width="32"
                    height="32"
                  >
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                  </svg>
                  <span>No records found for this period</span>
                </div>
              </td>
            </tr>
            <tr v-else v-for="record in reportData.records" :key="record.id">
              <td class="td-ref">{{ record.reference_number }}</td>
              <td class="td-name">{{ record.officer_name }}</td>
              <td>
                <span class="org-badge">{{ record.organization }}</span>
              </td>
              <td class="td-amount">
                ₱{{
                  Number(extractAmount(record.amount)).toLocaleString("en-US", {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                  })
                }}
              </td>
              <td class="td-date">
                {{
                  new Date(record.date_created).toLocaleDateString("en-US", {
                    year: "numeric",
                    month: "short",
                    day: "numeric",
                  })
                }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- No report yet -->
    <div v-else class="panel empty-panel">
      <div class="empty-panel-inner">
        <div class="empty-icon-wrap">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.5"
            width="28"
            height="28"
          >
            <path
              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
            />
          </svg>
        </div>
        <p class="empty-title">No Report Generated</p>
        <p class="empty-body">
          Configure the report parameters above and click
          <strong>Generate Report</strong> to begin.
        </p>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=DM+Mono:wght@400;500&display=swap");

/* ── Root ── */
.reports-root {
  font-family: "DM Sans", sans-serif;
  color: #0f172a;
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 4px 0;
  min-height: 100%;
}

/* ── Page Header ── */
.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  padding-bottom: 6px;
  border-bottom: 1px solid #e2e8f0;
}
.page-eyebrow {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: #0ea5e9;
  display: block;
  margin-bottom: 4px;
}
.page-title {
  font-size: 24px;
  font-weight: 700;
  letter-spacing: -0.5px;
  margin: 0 0 3px;
  color: #0f172a;
}
.page-subtitle {
  font-size: 13px;
  color: #94a3b8;
  margin: 0;
}
.header-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 500;
  color: #10b981;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  padding: 5px 12px;
  border-radius: 20px;
}
.badge-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #10b981;
  animation: pulse 2s infinite;
}
@keyframes pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.4;
  }
}

/* ── Panels ── */
.panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
}

/* ── Controls Panel ── */
.controls-panel {
  padding: 22px 24px;
}
.panel-header {
  margin-bottom: 18px;
}
.panel-title-row {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  letter-spacing: 0.02em;
  text-transform: uppercase;
}
.controls-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  align-items: end;
}
@media (max-width: 768px) {
  .controls-grid {
    grid-template-columns: 1fr 1fr;
  }
}
@media (max-width: 480px) {
  .controls-grid {
    grid-template-columns: 1fr;
  }
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.field-label {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #64748b;
}
.select-wrapper {
  position: relative;
}
.field-select {
  width: 100%;
  padding: 9px 36px 9px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13.5px;
  font-family: "DM Sans", sans-serif;
  color: #1e293b;
  background: #f8fafc;
  appearance: none;
  cursor: pointer;
  transition:
    border-color 0.15s,
    box-shadow 0.15s;
}
.field-select:hover {
  border-color: #cbd5e1;
}
.field-select:focus {
  outline: none;
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
  background: #fff;
}
.select-icon {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  width: 15px;
  height: 15px;
  color: #94a3b8;
  pointer-events: none;
}

.field-action {
  justify-content: flex-end;
}
.btn-generate {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 20px;
  background: #0f172a;
  color: #f1f5f9;
  border: none;
  border-radius: 8px;
  font-size: 13.5px;
  font-family: "DM Sans", sans-serif;
  font-weight: 600;
  cursor: pointer;
  transition:
    background 0.15s,
    transform 0.1s;
  white-space: nowrap;
}
.btn-generate:hover {
  background: #1e293b;
}
.btn-generate:active {
  transform: scale(0.98);
}
.btn-generate:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.spin-icon {
  width: 15px;
  height: 15px;
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* ── Error Banner ── */
.error-banner {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 16px;
  padding: 10px 14px;
  background: #fff1f2;
  border: 1px solid #fecdd3;
  border-radius: 8px;
  font-size: 13px;
  color: #be123c;
}

/* ── Chart Toggles ── */
.chart-toggles {
  display: flex;
  align-items: center;
  gap: 20px;
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid #f1f5f9;
}
.toggle-label {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  font-weight: 500;
  color: #475569;
  cursor: pointer;
  user-select: none;
}
.toggle-switch {
  width: 36px;
  height: 20px;
  border-radius: 10px;
  background: #e2e8f0;
  position: relative;
  cursor: pointer;
  transition: background 0.2s;
}
.toggle-switch.active {
  background: #0ea5e9;
}
.toggle-knob {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: #fff;
  transition: transform 0.2s;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
}
.toggle-switch.active .toggle-knob {
  transform: translateX(16px);
}

.chart-type-pills {
  display: flex;
  gap: 4px;
}
.pill-btn {
  padding: 5px 14px;
  border-radius: 6px;
  font-size: 12px;
  font-family: "DM Sans", sans-serif;
  font-weight: 500;
  border: 1px solid #e2e8f0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s;
}
.pill-btn:hover {
  background: #f8fafc;
  color: #334155;
}
.pill-active {
  background: #0f172a !important;
  color: #f1f5f9 !important;
  border-color: #0f172a !important;
}

/* ── Loading Panel ── */
.loading-panel {
  padding: 64px 24px;
}
.loading-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
}
.loading-spinner {
  width: 36px;
  height: 36px;
  border: 3px solid #e2e8f0;
  border-top-color: #0ea5e9;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}
.loading-text {
  font-size: 14px;
  color: #94a3b8;
  font-weight: 500;
  margin: 0;
}

/* ── Report Panel ── */
.report-panel-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 22px 26px;
  border-bottom: 1px solid #f1f5f9;
  background: #f8fafc;
  gap: 16px;
  flex-wrap: wrap;
}
.report-meta-label {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: #94a3b8;
  margin: 0 0 4px;
}
.report-period-title {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.3px;
  color: #0f172a;
  margin: 0 0 3px;
}
.report-generated {
  font-size: 12.5px;
  color: #94a3b8;
  margin: 0;
}
.btn-export {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 9px 18px;
  background: transparent;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13px;
  font-family: "DM Sans", sans-serif;
  font-weight: 600;
  color: #334155;
  cursor: pointer;
  transition: all 0.15s;
  white-space: nowrap;
}
.btn-export:hover {
  background: #0f172a;
  color: #f1f5f9;
  border-color: #0f172a;
}
.btn-export:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

/* ── KPI Cards ── */
.kpi-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0;
  border-bottom: 1px solid #f1f5f9;
}
@media (max-width: 640px) {
  .kpi-row {
    grid-template-columns: 1fr;
  }
}
.kpi-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 22px 26px;
  border-right: 1px solid #f1f5f9;
  transition: background 0.15s;
}
.kpi-card:last-child {
  border-right: none;
}
.kpi-card:hover {
  background: #f8fafc;
}
.kpi-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.kpi-green .kpi-icon {
  background: #f0fdf4;
  color: #16a34a;
}
.kpi-blue .kpi-icon {
  background: #eff6ff;
  color: #2563eb;
}
.kpi-indigo .kpi-icon {
  background: #eef2ff;
  color: #4f46e5;
}
.kpi-label {
  font-size: 11.5px;
  font-weight: 600;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: #94a3b8;
  margin: 0 0 4px;
}
.kpi-value {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.4px;
  color: #0f172a;
  margin: 0;
}

/* ── Charts Section ── */
.charts-section {
  padding: 22px 26px;
  border-bottom: 1px solid #f1f5f9;
}
.charts-section-header {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.09em;
  text-transform: uppercase;
  color: #64748b;
  margin-bottom: 18px;
}
.charts-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
@media (max-width: 768px) {
  .charts-grid {
    grid-template-columns: 1fr;
  }
}
.chart-card {
  background: #f8fafc;
  border: 1px solid #f1f5f9;
  border-radius: 10px;
  padding: 18px;
}
.chart-title {
  font-size: 12.5px;
  font-weight: 600;
  color: #475569;
  margin: 0 0 14px;
  letter-spacing: 0.01em;
}
.chart-canvas-wrap {
  height: 240px;
}
.chart-single-wrap {
  display: flex;
  justify-content: center;
}
.chart-single-wide {
  display: block;
}
.chart-card-single {
  max-width: 580px;
  margin: 0 auto;
}
.chart-canvas-tall {
  height: 300px;
}

/* ── Table Section ── */
.table-section-header {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.09em;
  text-transform: uppercase;
  color: #64748b;
  padding: 18px 26px 14px;
  border-bottom: 1px solid #f1f5f9;
}
.record-count {
  margin-left: auto;
  font-size: 11px;
  font-weight: 600;
  color: #0ea5e9;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  padding: 2px 10px;
  border-radius: 20px;
  letter-spacing: 0.01em;
  text-transform: none;
}
.table-wrapper {
  overflow-x: auto;
}
.table-wrapper::-webkit-scrollbar {
  height: 5px;
}
.table-wrapper::-webkit-scrollbar-track {
  background: #f8fafc;
}
.table-wrapper::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}
.data-table thead tr {
  background: #f8fafc;
  border-bottom: 2px solid #e2e8f0;
}
.data-table th {
  padding: 11px 20px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.07em;
  text-transform: uppercase;
  color: #94a3b8;
  white-space: nowrap;
}
.data-table tbody tr {
  border-bottom: 1px solid #f1f5f9;
  transition: background 0.1s;
}
.data-table tbody tr:last-child {
  border-bottom: none;
}
.data-table tbody tr:hover {
  background: #f8fafc;
}
.data-table td {
  padding: 13px 20px;
  vertical-align: middle;
}

.td-ref {
  font-family: "DM Mono", monospace;
  font-size: 12.5px;
  color: #64748b;
  white-space: nowrap;
}
.td-name {
  font-weight: 500;
  color: #0f172a;
  white-space: nowrap;
}
.org-badge {
  display: inline-block;
  padding: 3px 10px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 5px;
  font-size: 12px;
  font-weight: 500;
  color: #475569;
  white-space: nowrap;
}
.td-amount {
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  letter-spacing: -0.2px;
}
.td-date {
  color: #94a3b8;
  font-size: 13px;
  white-space: nowrap;
}

/* ── Empty states ── */
.empty-row {
  padding: 0 !important;
}
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 48px 20px;
  color: #94a3b8;
  font-size: 13.5px;
}

.empty-panel {
  padding: 72px 24px;
}
.empty-panel-inner {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  text-align: center;
}
.empty-icon-wrap {
  width: 60px;
  height: 60px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  margin-bottom: 4px;
}
.empty-title {
  font-size: 15px;
  font-weight: 600;
  color: #334155;
  margin: 0;
}
.empty-body {
  font-size: 13.5px;
  color: #94a3b8;
  margin: 0;
  max-width: 340px;
  line-height: 1.6;
}
</style>
