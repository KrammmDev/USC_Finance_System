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
  BarElement,
  RadialLinearScale,
} from "chart.js";
import { Line, Pie, Bar, Radar } from "vue-chartjs";
import html2canvas from "html2canvas";
import jsPDF from "jspdf";

import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import { library } from "@fortawesome/fontawesome-svg-core";
import {
  faPesoSign,
  faFileLines,
  faCalculator,
  faChartLine,
  faTable,
  faDownload,
  faMagnifyingGlass,
  faCircleExclamation,
  faSliders,
  faChevronDown,
  faArrowsRotate,
  faCalendarDays,
  faTrophy,
  faChartGantt,
  faChartSimple,
  faDiagramProject,
  faChartPie,
  faChevronLeft,
  faChevronRight,
  faFilePdf,
  faPrint,
  faEnvelope,
} from "@fortawesome/free-solid-svg-icons";

// Add icons to library
library.add(
  faPesoSign,
  faFileLines,
  faCalculator,
  faChartLine,
  faTable,
  faDownload,
  faMagnifyingGlass,
  faCircleExclamation,
  faSliders,
  faChevronDown,
  faArrowsRotate,
  faCalendarDays,
  faTrophy,
  faChartGantt,
  faChartSimple,
  faDiagramProject,
  faChartPie,
  faChevronLeft,
  faChevronRight,
  faFilePdf,
  faPrint,
  faEnvelope,
);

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
  BarElement,
  RadialLinearScale,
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
const activeChart = ref("pie");
const showCharts = ref(true);
const errorMessage = ref("");
const pdfGenerating = ref(false);

// Week navigation
const weekOffset = ref(0);
const currentWeekInfo = ref({
  start: "",
  end: "",
  year: 0,
  hasData: false,
});

// Chart data refs
const pieChartData = ref(null);
const lineChartData = ref(null);
const weekdayChartData = ref(null);
const topOrgsChartData = ref(null);
const cumulativeChartData = ref(null);
const histogramChartData = ref(null);
const radarChartData = ref(null);

// PDF generation ref
const reportContentRef = ref(null);

// Helper function to extract amount from any format
const extractAmount = (amount) => {
  if (amount === null || amount === undefined) return 0;
  if (typeof amount === "number") return amount;
  if (typeof amount === "string") {
    const parsed = parseFloat(amount);
    return isNaN(parsed) ? 0 : parsed;
  }
  if (typeof amount === "object") {
    if (amount.value !== undefined) return parseFloat(amount.value) || 0;
    if (amount.amount !== undefined) return parseFloat(amount.amount) || 0;
    if (amount.total !== undefined) return parseFloat(amount.total) || 0;
    if (amount.raw !== undefined) return parseFloat(amount.raw) || 0;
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
          const value = context.parsed?.y ?? context.parsed ?? 0;

          if (context.dataset.isCount) {
            label += Number(value).toLocaleString() + " transactions";
          } else {
            label +=
              "₱" +
              Number(value).toLocaleString("en-US", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
              });
          }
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

const barChartOptions = {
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
        maxRotation: 45,
        minRotation: 45,
      },
    },
  },
};

const countBarChartOptions = {
  ...barChartOptions,
  scales: {
    y: {
      ...barChartOptions.scales.y,
      ticks: {
        callback: (value) => value.toLocaleString(),
        color: "#94a3b8",
        font: { size: 11, family: "'DM Sans', sans-serif" },
      },
    },
    x: barChartOptions.scales.x,
  },
};

const radarOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: "bottom",
      labels: {
        font: { size: 11, family: "'DM Sans', sans-serif" },
        color: "#64748b",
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
          return `₱${Number(context.raw).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
          })}`;
        },
      },
    },
  },
  scales: {
    r: {
      beginAtZero: true,
      grid: { color: "rgba(148,163,184,0.12)" },
      pointLabels: { color: "#64748b", font: { size: 11 } },
      ticks: {
        color: "#94a3b8",
        backdropColor: "transparent",
        callback: (value) => "₱" + value.toLocaleString(),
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

  // Reset all chart data
  pieChartData.value = null;
  lineChartData.value = null;
  weekdayChartData.value = null;
  topOrgsChartData.value = null;
  cumulativeChartData.value = null;
  histogramChartData.value = null;
  radarChartData.value = null;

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

      // Generate ALL charts if there are records
      if (filteredRecords.length > 0) {
        generatePieChart(filteredRecords);
        generateLineChart(filteredRecords);
        generateWeekdayChart(filteredRecords);
        generateTopOrgsChart(filteredRecords);
        generateCumulativeChart(filteredRecords);
        generateHistogram(filteredRecords);
        generateRadarChart(filteredRecords);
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
  const deptGroups = {};

  records.forEach((record) => {
    const dept = record.college_department || "Unassigned";
    const amount = extractAmount(record.amount);

    if (!deptGroups[dept]) {
      deptGroups[dept] = 0;
    }
    deptGroups[dept] += amount;
  });

  const sortedDepts = Object.entries(deptGroups)
    .sort((a, b) => b[1] - a[1])
    .slice(0, 6);

  const deptLabels = sortedDepts.map((item) => item[0]);
  const deptAmounts = sortedDepts.map((item) => item[1]);

  const backgroundColors = [
    "rgba(14,165,233,0.8)",
    "rgba(16,185,129,0.8)",
    "rgba(99,102,241,0.8)",
    "rgba(245,158,11,0.8)",
    "rgba(239,68,68,0.8)",
    "rgba(20,184,166,0.8)",
  ];

  pieChartData.value = {
    labels: deptLabels,
    datasets: [
      {
        label: "Collection by College/Department",
        data: deptAmounts,
        backgroundColor: backgroundColors.slice(0, deptLabels.length),
        borderColor: backgroundColors.map((c) => c.replace("0.8", "1")),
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
    const firstDate = new Date(sortedRecords[0].date_created);
    const year = firstDate.getFullYear();
    const month = firstDate.getMonth();
    const lastDay = new Date(year, month + 1, 0).getDate();

    const dailyGroups = {};
    for (let day = 1; day <= lastDay; day++) {
      dailyGroups[day] = 0;
    }

    sortedRecords.forEach((record) => {
      const day = new Date(record.date_created).getDate();
      const amount = extractAmount(record.amount);
      dailyGroups[day] += amount;
    });

    const days = Array.from({ length: lastDay }, (_, i) => i + 1);
    const chartData = days.map((day) => dailyGroups[day]);

    const labels = days.map((day) => {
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
  } else {
    const monthlyGroups = {};
    for (let month = 1; month <= 12; month++) {
      monthlyGroups[month] = 0;
    }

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
  }
};

const generateWeekdayChart = (records) => {
  const weekdays = [
    "Sunday",
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
  ];

  let baseDate;
  if (records.length > 0) {
    const sortedRecords = [...records].sort(
      (a, b) => new Date(b.date_created) - new Date(a.date_created),
    );
    baseDate = new Date(sortedRecords[0].date_created);
  } else {
    baseDate = new Date();
  }

  const targetDate = new Date(baseDate);
  targetDate.setDate(baseDate.getDate() + weekOffset.value * 7);

  const currentDay = targetDate.getDay();
  const sunday = new Date(targetDate);
  sunday.setDate(targetDate.getDate() - currentDay);
  sunday.setHours(0, 0, 0, 0);

  const saturday = new Date(sunday);
  saturday.setDate(sunday.getDate() + 6);
  saturday.setHours(23, 59, 59, 999);

  const weekDates = [];
  for (let i = 0; i < 7; i++) {
    const date = new Date(sunday);
    date.setDate(sunday.getDate() + i);
    weekDates.push(date);
  }

  const dayAmounts = Array(7).fill(0);
  const dayCounts = Array(7).fill(0);

  const weekRecords = records.filter((record) => {
    const recordDate = new Date(record.date_created);
    return recordDate >= sunday && recordDate <= saturday;
  });

  weekRecords.forEach((record) => {
    const recordDate = new Date(record.date_created);
    const dayOfWeek = recordDate.getDay();
    const amount = extractAmount(record.amount);

    dayAmounts[dayOfWeek] += amount;
    dayCounts[dayOfWeek]++;
  });

  weekdayChartData.value = {
    labels: weekDates.map((date, index) => {
      const dayName = weekdays[index].substring(0, 3);
      return `${dayName} ${date.getMonth() + 1}/${date.getDate()}`;
    }),
    datasets: [
      {
        label: "Total Collection",
        data: dayAmounts,
        backgroundColor: "rgba(14,165,233,0.8)",
        borderRadius: 6,
        yAxisID: "y",
      },
      {
        label: "Number of Transactions",
        data: dayCounts,
        backgroundColor: "rgba(16,185,129,0.8)",
        borderRadius: 6,
        yAxisID: "y1",
        isCount: true,
      },
    ],
  };

  currentWeekInfo.value = {
    start: `${sunday.getMonth() + 1}/${sunday.getDate()}`,
    end: `${saturday.getMonth() + 1}/${saturday.getDate()}`,
    year: sunday.getFullYear(),
    hasData: weekRecords.length > 0,
  };
};

const previousWeek = () => {
  weekOffset.value--;
  generateReport();
};

const nextWeek = () => {
  weekOffset.value++;
  generateReport();
};

const currentWeek = () => {
  weekOffset.value = 0;
  generateReport();
};

const generateTopOrgsChart = (records) => {
  const orgTotals = {};

  records.forEach((record) => {
    const org = record.organization || "Unassigned";
    const amount = extractAmount(record.amount);
    orgTotals[org] = (orgTotals[org] || 0) + amount;
  });

  const topOrgs = Object.entries(orgTotals)
    .sort((a, b) => b[1] - a[1])
    .slice(0, 10);

  topOrgsChartData.value = {
    labels: topOrgs.map((item) => item[0]),
    datasets: [
      {
        label: "Total Collection",
        data: topOrgs.map((item) => item[1]),
        backgroundColor: "rgba(99,102,241,0.8)",
        borderRadius: 6,
      },
    ],
  };
};

const generateCumulativeChart = (records) => {
  const sorted = [...records].sort(
    (a, b) => new Date(a.date_created) - new Date(b.date_created),
  );

  let runningTotal = 0;
  const dates = [];
  const cumulativeData = [];

  sorted.forEach((record) => {
    runningTotal += extractAmount(record.amount);
    cumulativeData.push(runningTotal);
    dates.push(
      new Date(record.date_created).toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
      }),
    );
  });

  cumulativeChartData.value = {
    labels: dates,
    datasets: [
      {
        label: "Cumulative Collections",
        data: cumulativeData,
        borderColor: "#10b981",
        backgroundColor: "rgba(16,185,129,0.08)",
        tension: 0.4,
        fill: true,
        pointBackgroundColor: "#059669",
        pointBorderColor: "#fff",
        pointBorderWidth: 2,
        pointRadius: 3,
        pointHoverRadius: 6,
      },
    ],
  };
};

const generateHistogram = (records) => {
  const bins = [0, 500, 1000, 2500, 5000, 10000, 25000, 50000, 100000];
  const binLabels = [
    "₱0 - ₱500",
    "₱501 - ₱1,000",
    "₱1,001 - ₱2,500",
    "₱2,501 - ₱5,000",
    "₱5,001 - ₱10,000",
    "₱10,001 - ₱25,000",
    "₱25,001 - ₱50,000",
    "₱50,001 - ₱100,000",
    "₱100,001+",
  ];

  const counts = Array(bins.length).fill(0);

  records.forEach((record) => {
    const amount = extractAmount(record.amount);
    let placed = false;

    for (let i = 0; i < bins.length - 1; i++) {
      if (amount >= bins[i] && amount < bins[i + 1]) {
        counts[i]++;
        placed = true;
        break;
      }
    }

    if (!placed) {
      counts[bins.length - 1]++;
    }
  });

  histogramChartData.value = {
    labels: binLabels,
    datasets: [
      {
        label: "Number of Transactions",
        data: counts,
        backgroundColor: "rgba(245,158,11,0.8)",
        borderRadius: 6,
        yAxisID: "y",
        isCount: true,
      },
    ],
  };
};

const generateRadarChart = (records) => {
  const deptMetrics = {};

  records.forEach((record) => {
    const dept = record.college_department || "Unassigned";
    const amount = extractAmount(record.amount);

    if (!deptMetrics[dept]) {
      deptMetrics[dept] = {
        total: 0,
        count: 0,
        avg: 0,
      };
    }

    deptMetrics[dept].total += amount;
    deptMetrics[dept].count++;
  });

  Object.keys(deptMetrics).forEach((dept) => {
    deptMetrics[dept].avg = deptMetrics[dept].total / deptMetrics[dept].count;
  });

  const topDepts = Object.entries(deptMetrics)
    .sort((a, b) => b[1].total - a[1].total)
    .slice(0, 6)
    .map((item) => item[0]);

  radarChartData.value = {
    labels: topDepts,
    datasets: [
      {
        label: "Total Collection",
        data: topDepts.map((dept) => deptMetrics[dept].total),
        backgroundColor: "rgba(14,165,233,0.2)",
        borderColor: "#0ea5e9",
        pointBackgroundColor: "#0ea5e9",
        pointBorderColor: "#fff",
        pointHoverBackgroundColor: "#fff",
        pointHoverBorderColor: "#0ea5e9",
      },
      {
        label: "Average Transaction",
        data: topDepts.map((dept) => deptMetrics[dept].avg),
        backgroundColor: "rgba(16,185,129,0.2)",
        borderColor: "#10b981",
        pointBackgroundColor: "#10b981",
        pointBorderColor: "#fff",
        pointHoverBackgroundColor: "#fff",
        pointHoverBorderColor: "#10b981",
      },
    ],
  };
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
    "College/Department",
    "Amount",
    "Date",
  ];

  const csvData = records.map((r) => [
    r.reference_number || "",
    r.officer_name || "",
    r.organization || "",
    r.college_department || "",
    extractAmount(r.amount).toFixed(2),
    new Date(r.date_created).toLocaleDateString(),
  ]);

  csvData.push([]);
  csvData.push([
    "TOTAL",
    "",
    "",
    "",
    reportData.value.totalAmount.toFixed(2),
    "",
  ]);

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

// PDF Generation Function - WITHOUT TRANSACTION RECORDS
const generatePDF = async () => {
  if (!reportData.value?.records.length) {
    alert("No data to generate PDF");
    return;
  }

  pdfGenerating.value = true;

  try {
    // Show loading message
    const loadingMsg = document.createElement("div");
    loadingMsg.style.position = "fixed";
    loadingMsg.style.top = "50%";
    loadingMsg.style.left = "50%";
    loadingMsg.style.transform = "translate(-50%, -50%)";
    loadingMsg.style.background = "#0f172a";
    loadingMsg.style.color = "white";
    loadingMsg.style.padding = "20px 40px";
    loadingMsg.style.borderRadius = "8px";
    loadingMsg.style.zIndex = "9999";
    loadingMsg.style.fontFamily = "DM Sans, sans-serif";
    loadingMsg.style.boxShadow = "0 10px 25px rgba(0,0,0,0.2)";
    loadingMsg.innerHTML = "📄 Generating PDF... Please wait.";
    document.body.appendChild(loadingMsg);

    // Create a container for PDF content
    const pdfContainer = document.createElement("div");
    pdfContainer.id = "pdf-content";
    pdfContainer.style.width = "1100px";
    pdfContainer.style.padding = "40px";
    pdfContainer.style.background = "white";
    pdfContainer.style.fontFamily = "DM Sans, Arial, sans-serif";
    pdfContainer.style.color = "#0f172a";
    pdfContainer.style.position = "absolute";
    pdfContainer.style.left = "-9999px";
    pdfContainer.style.top = "0";
    pdfContainer.style.lineHeight = "1.5";
    pdfContainer.style.boxSizing = "border-box";
    document.body.appendChild(pdfContainer);

    // Build the complete HTML content - NO TRANSACTION RECORDS TABLE
    pdfContainer.innerHTML = `
      <div style="margin-bottom: 30px; border-bottom: 2px solid #0ea5e9; padding-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <h1 style="font-size: 28px; font-weight: 700; color: #0f172a; margin: 0;">USC Finance Committee</h1>
            <p style="font-size: 16px; color: #64748b; margin: 5px 0 0;">Financial Report</p>
          </div>
          <div style="text-align: right;">
            <p style="font-size: 14px; color: #475569; margin: 0;">Report Period: <strong>${reportLabel()}</strong></p>
            <p style="font-size: 14px; color: #475569; margin: 5px 0 0;">Generated: ${new Date().toLocaleDateString("en-US", { year: "numeric", month: "long", day: "numeric" })}</p>
          </div>
        </div>
      </div>
      
      <!-- KPI Cards -->
      <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; text-align: center;">
          <p style="font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; margin: 0 0 10px;">Total Collected</p>
          <p style="font-size: 32px; font-weight: 700; color: #0f172a; margin: 0;">₱${Number(reportData.value.totalAmount || 0).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</p>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; text-align: center;">
          <p style="font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; margin: 0 0 10px;">Total Transactions</p>
          <p style="font-size: 32px; font-weight: 700; color: #0f172a; margin: 0;">${reportData.value.totalCount || 0}</p>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; text-align: center;">
          <p style="font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; margin: 0 0 10px;">Average per Transaction</p>
          <p style="font-size: 32px; font-weight: 700; color: #0f172a; margin: 0;">₱${reportData.value.totalCount > 0 ? Number(reportData.value.totalAmount / reportData.value.totalCount).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : "0.00"}</p>
        </div>
      </div>
      
      <!-- Executive Summary Table -->
      <div style="margin-bottom: 40px;">
        <h2 style="font-size: 20px; font-weight: 600; color: #0f172a; margin: 0 0 15px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px;">Executive Summary</h2>
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
          <tr>
            <td style="padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; width: 20%;"><strong>Report Type:</strong></td>
            <td style="padding: 12px; border: 1px solid #e2e8f0; width: 30%;">${reportType.value.charAt(0).toUpperCase() + reportType.value.slice(1)}</td>
            <td style="padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; width: 20%;"><strong>Period:</strong></td>
            <td style="padding: 12px; border: 1px solid #e2e8f0; width: 30%;">${reportLabel()}</td>
          </tr>
          <tr>
            <td style="padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0;"><strong>Total Amount:</strong></td>
            <td style="padding: 12px; border: 1px solid #e2e8f0; font-weight: 600;">₱${Number(reportData.value.totalAmount || 0).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
            <td style="padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0;"><strong>Total Transactions:</strong></td>
            <td style="padding: 12px; border: 1px solid #e2e8f0;">${reportData.value.totalCount || 0}</td>
          </tr>
          <tr>
            <td style="padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0;"><strong>Average:</strong></td>
            <td style="padding: 12px; border: 1px solid #e2e8f0;">₱${reportData.value.totalCount > 0 ? Number(reportData.value.totalAmount / reportData.value.totalCount).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : "0.00"}</td>
            <td style="padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0;"><strong>Date Generated:</strong></td>
            <td style="padding: 12px; border: 1px solid #e2e8f0;">${new Date().toLocaleDateString()}</td>
          </tr>
        </table>
      </div>
      
      <!-- Visual Analytics Section - ALL CHARTS INCLUDED -->
      <div style="margin-bottom: 40px;">
        <h2 style="font-size: 20px; font-weight: 600; color: #0f172a; margin: 0 0 20px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px;">Visual Analytics</h2>
        
        <!-- Row 1: Pie and Line Charts -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
          <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; background: #ffffff;">
            <p style="font-size: 16px; font-weight: 600; color: #475569; margin: 0 0 15px;">Collection by College/Department</p>
            <div id="pdf-pie-chart" style="height: 250px; width: 100%;"></div>
          </div>
          <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; background: #ffffff;">
            <p style="font-size: 16px; font-weight: 600; color: #475569; margin: 0 0 15px;">${reportType.value === "monthly" ? "Daily" : "Monthly"} Collection Trend</p>
            <div id="pdf-line-chart" style="height: 250px; width: 100%;"></div>
          </div>
        </div>
        
        <!-- Row 2: Weekday and Top Orgs Charts -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
          <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; background: #ffffff;">
            <p style="font-size: 16px; font-weight: 600; color: #475569; margin: 0 0 15px;">Weekly Collection Analysis</p>
            <div id="pdf-weekday-chart" style="height: 250px; width: 100%;"></div>
          </div>
          <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; background: #ffffff;">
            <p style="font-size: 16px; font-weight: 600; color: #475569; margin: 0 0 15px;">Top 10 Organizations by Collection</p>
            <div id="pdf-top-orgs-chart" style="height: 250px; width: 100%;"></div>
          </div>
        </div>
        
        <!-- Row 3: Cumulative Chart (Full Width) -->
        <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; background: #ffffff; margin-bottom: 20px;">
          <p style="font-size: 16px; font-weight: 600; color: #475569; margin: 0 0 15px;">Cumulative Collection Growth</p>
          <div id="pdf-cumulative-chart" style="height: 250px; width: 100%;"></div>
        </div>
      </div>
      
      <!-- NO TRANSACTION RECORDS TABLE - REMOVED AS REQUESTED -->
      
      <!-- Footer -->
      <div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #e2e8f0; font-size: 11px; color: #94a3b8; text-align: center;">
        <p>This is a computer-generated document. No signature is required.</p>
        <p>University Student Council - Finance Committee • Generated on ${new Date().toLocaleString()}</p>
      </div>
    `;

    // Get chart divs
    const pieDiv = pdfContainer.querySelector("#pdf-pie-chart");
    const lineDiv = pdfContainer.querySelector("#pdf-line-chart");
    const weekdayDiv = pdfContainer.querySelector("#pdf-weekday-chart");
    const topOrgsDiv = pdfContainer.querySelector("#pdf-top-orgs-chart");
    const cumulativeDiv = pdfContainer.querySelector("#pdf-cumulative-chart");

    // Function to create canvas with proper dimensions
    const createCanvas = (parent, id) => {
      const canvas = document.createElement("canvas");
      canvas.id = id;
      canvas.width = 500;
      canvas.height = 250;
      canvas.style.width = "100%";
      canvas.style.height = "250px";
      canvas.style.display = "block";
      parent.innerHTML = ""; // Clear any existing content
      parent.appendChild(canvas);
      return canvas;
    };

    // Create canvases
    const pieCanvas = createCanvas(pieDiv, "pdf-pie-canvas");
    const lineCanvas = createCanvas(lineDiv, "pdf-line-canvas");
    const weekdayCanvas = createCanvas(weekdayDiv, "pdf-weekday-canvas");
    const topOrgsCanvas = createCanvas(topOrgsDiv, "pdf-top-orgs-canvas");
    const cumulativeCanvas = createCanvas(
      cumulativeDiv,
      "pdf-cumulative-canvas",
    );

    // Function to create chart with error handling
    const createPDFChart = (canvas, type, data) => {
      if (!data || !data.datasets || !data.datasets.length) return null;

      try {
        // Prepare options based on chart type
        const options = {
          responsive: false,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: type === "pie" ? true : false,
              position: "bottom",
              labels: {
                boxWidth: 12,
                font: { size: 10 },
                color: "#475569",
              },
            },
            tooltip: { enabled: false },
          },
        };

        // Add scales for non-pie charts
        if (type !== "pie") {
          options.scales = {
            y: {
              beginAtZero: true,
              ticks: {
                callback: (value) => "₱" + value.toLocaleString(),
                font: { size: 9 },
                color: "#64748b",
              },
              grid: { color: "#e2e8f0" },
            },
            x: {
              ticks: {
                maxRotation: 45,
                minRotation: 45,
                font: { size: 9 },
                color: "#64748b",
              },
              grid: { display: false },
            },
          };

          // Add second y-axis for weekday chart
          if (type === "bar" && canvas.id.includes("weekday")) {
            options.scales.y1 = {
              position: "right",
              beginAtZero: true,
              ticks: {
                callback: (value) => value.toLocaleString(),
                font: { size: 9 },
                color: "#10b981",
              },
              grid: { drawOnChartArea: false },
            };
          }
        }

        return new ChartJS(canvas, {
          type: type,
          data: data,
          options: options,
        });
      } catch (err) {
        console.error(`Error creating ${type} chart:`, err);
        return null;
      }
    };

    // Create all charts with the chart data
    const charts = [];

    if (pieChartData.value) {
      charts.push(createPDFChart(pieCanvas, "pie", pieChartData.value));
    }

    if (lineChartData.value) {
      charts.push(createPDFChart(lineCanvas, "line", lineChartData.value));
    }

    if (weekdayChartData.value) {
      charts.push(createPDFChart(weekdayCanvas, "bar", weekdayChartData.value));
    }

    if (topOrgsChartData.value) {
      charts.push(createPDFChart(topOrgsCanvas, "bar", topOrgsChartData.value));
    }

    if (cumulativeChartData.value) {
      charts.push(
        createPDFChart(cumulativeCanvas, "line", cumulativeChartData.value),
      );
    }

    // Wait for charts to render
    await new Promise((resolve) => setTimeout(resolve, 2000));

    // Ensure all charts are rendered
    charts.forEach((chart) => {
      if (chart) chart.update();
    });

    await new Promise((resolve) => setTimeout(resolve, 500));

    // Capture the PDF container
    const canvas = await html2canvas(pdfContainer, {
      scale: 2,
      logging: false,
      useCORS: true,
      allowTaint: false,
      backgroundColor: "#ffffff",
      windowWidth: 1200,
      onclone: (clonedDoc) => {
        // Ensure canvases are properly rendered in the clone
        const canvases = clonedDoc.querySelectorAll("canvas");
        canvases.forEach((c) => {
          c.style.width = "100%";
          c.style.height = "250px";
        });
      },
    });

    // Create PDF - LEGAL size
    const imgData = canvas.toDataURL("image/png");
    const pdf = new jsPDF({
      orientation: "portrait",
      unit: "in",
      format: "legal",
    });

    const imgWidth = 8.5;
    const imgHeight = (canvas.height * imgWidth) / canvas.width;
    let heightLeft = imgHeight;
    let position = 0;

    // Add first page
    pdf.addImage(
      imgData,
      "PNG",
      0,
      position,
      imgWidth,
      imgHeight,
      undefined,
      "FAST",
    );
    heightLeft -= 14; // Legal page height in inches

    // Add subsequent pages if needed
    let page = 1;
    while (heightLeft > 0) {
      position = -page * 14 + (imgHeight - heightLeft);
      pdf.addPage();
      pdf.addImage(
        imgData,
        "PNG",
        0,
        position,
        imgWidth,
        imgHeight,
        undefined,
        "FAST",
      );
      heightLeft -= 14;
      page++;
    }

    // Save PDF
    const filename = `usc-financial-report-${reportLabel()
      .replace(/[^a-z0-9]/gi, "-")
      .toLowerCase()}.pdf`;
    pdf.save(filename);

    // Clean up
    document.body.removeChild(pdfContainer);
    document.body.removeChild(loadingMsg);

    alert("PDF generated successfully!");
  } catch (error) {
    console.error("PDF generation error:", error);
    alert("Error generating PDF. Please try again. Error: " + error.message);
  } finally {
    pdfGenerating.value = false;
  }
};

watch([reportType, reportYear, reportMonth], () => {
  weekOffset.value = 0;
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
          <span>Live Data</span>
        </div>
      </div>
    </div>

    <!-- Controls Panel -->
    <div class="panel controls-panel">
      <div class="panel-header">
        <div class="panel-title-row">
          <FontAwesomeIcon :icon="['fas', 'sliders']" class="icon-sm" />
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
            <FontAwesomeIcon
              :icon="['fas', 'chevron-down']"
              class="select-icon icon-sm"
            />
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
            <FontAwesomeIcon
              :icon="['fas', 'chevron-down']"
              class="select-icon icon-sm"
            />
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
            <FontAwesomeIcon
              :icon="['fas', 'chevron-down']"
              class="select-icon icon-sm"
            />
          </div>
        </div>

        <div class="field-group field-action">
          <button
            @click="generateReport"
            :disabled="reportLoading"
            class="btn-generate"
          >
            <FontAwesomeIcon
              v-if="reportLoading"
              :icon="['fas', 'arrows-rotate']"
              class="icon-sm spin-icon"
              spin
            />
            <FontAwesomeIcon
              v-else
              :icon="['fas', 'download']"
              class="icon-sm"
            />
            {{ reportLoading ? "Generating…" : "Generate Report" }}
          </button>
        </div>
      </div>

      <!-- Export Actions -->
      <div
        v-if="reportData && reportData.records.length > 0"
        class="export-actions"
      >
        <button @click="exportToCSV" class="action-btn csv-btn">
          <FontAwesomeIcon :icon="['fas', 'table']" class="icon-sm" />
          Export CSV
        </button>
        <button
          @click="generatePDF"
          :disabled="pdfGenerating"
          class="action-btn pdf-btn"
        >
          <FontAwesomeIcon
            :icon="['fas', 'file-pdf']"
            class="icon-sm"
            :class="{ 'spin-icon': pdfGenerating }"
            :spin="pdfGenerating"
          />
          {{ pdfGenerating ? "Generating PDF..." : "Export PDF (Legal)" }}
        </button>
      </div>

      <!-- Error -->
      <div v-if="errorMessage" class="error-banner">
        <FontAwesomeIcon
          :icon="['fas', 'circle-exclamation']"
          class="icon-sm"
        />
        {{ errorMessage }}
      </div>

      <!-- Chart Selector -->
      <div
        v-if="reportData && reportData.records.length > 0"
        class="chart-controls"
      >
        <label class="toggle-label">
          <div
            class="toggle-switch"
            :class="{ active: showCharts }"
            @click="showCharts = !showCharts"
          >
            <div class="toggle-knob"></div>
          </div>
          <span>Show Visualizations</span>
        </label>

        <div v-if="showCharts" class="chart-type-selector">
          <button
            v-for="type in [
              { value: 'pie', label: 'By Dept', icon: 'chart-pie' },
              { value: 'line', label: 'Trend', icon: 'chart-line' },
              { value: 'weekday', label: 'Weekdays', icon: 'calendar-days' },
              { value: 'topOrgs', label: 'Top Orgs', icon: 'trophy' },
              { value: 'cumulative', label: 'Growth', icon: 'chart-gantt' },
              {
                value: 'histogram',
                label: 'Distribution',
                icon: 'chart-simple',
              },
              { value: 'radar', label: 'Dept Radar', icon: 'diagram-project' },
            ]"
            :key="type.value"
            @click="activeChart = type.value"
            :class="[
              'chart-selector-btn',
              activeChart === type.value ? 'selector-active' : '',
            ]"
          >
            <FontAwesomeIcon :icon="['fas', type.icon]" class="icon-sm" />
            <span>{{ type.label }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="reportLoading" class="panel loading-panel">
      <div class="loading-content">
        <FontAwesomeIcon
          :icon="['fas', 'arrows-rotate']"
          class="loading-spinner"
          spin
          size="2x"
        />
        <p class="loading-text">Compiling report data…</p>
      </div>
    </div>

    <!-- Report Output -->
    <div
      v-else-if="reportData"
      ref="reportContentRef"
      class="panel report-panel"
    >
      <!-- Report Header -->
      <div class="report-panel-header">
        <div>
          <p class="report-meta-label">REPORT PERIOD</p>
          <h2 class="report-period-title">{{ reportLabel() }}</h2>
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
        <div class="header-actions">
          <button @click="exportToCSV" class="btn-icon" title="Export to CSV">
            <FontAwesomeIcon :icon="['fas', 'table']" class="icon-sm" />
          </button>
          <button
            @click="generatePDF"
            :disabled="pdfGenerating"
            class="btn-icon"
            title="Export to PDF (Legal Size)"
          >
            <FontAwesomeIcon
              :icon="['fas', 'file-pdf']"
              class="icon-sm"
              :class="{ 'spin-icon': pdfGenerating }"
            />
          </button>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="kpi-row">
        <div class="kpi-card kpi-green">
          <div class="kpi-icon">
            <FontAwesomeIcon :icon="['fas', 'peso-sign']" class="icon-lg" />
          </div>
          <div>
            <p class="kpi-label">Total Collected</p>
            <p class="kpi-value">
              ₱{{
                Number(reportData.totalAmount || 0).toLocaleString("en-PH", {
                  minimumFractionDigits: 2,
                  maximumFractionDigits: 2,
                })
              }}
            </p>
          </div>
        </div>

        <div class="kpi-card kpi-blue">
          <div class="kpi-icon">
            <FontAwesomeIcon :icon="['fas', 'file-lines']" class="icon-lg" />
          </div>
          <div>
            <p class="kpi-label">Total Transactions</p>
            <p class="kpi-value">{{ reportData.totalCount || 0 }}</p>
          </div>
        </div>

        <div class="kpi-card kpi-indigo">
          <div class="kpi-icon">
            <FontAwesomeIcon :icon="['fas', 'calculator']" class="icon-lg" />
          </div>
          <div>
            <p class="kpi-label">Average per Transaction</p>
            <p class="kpi-value">
              ₱{{
                reportData.totalCount > 0
                  ? Number(
                      reportData.totalAmount / reportData.totalCount,
                    ).toLocaleString("en-PH", {
                      minimumFractionDigits: 2,
                      maximumFractionDigits: 2,
                    })
                  : "0.00"
              }}
            </p>
          </div>
        </div>
      </div>

      <!-- Active Chart -->
      <div
        v-if="showCharts && reportData.records.length > 0"
        class="charts-section"
      >
        <!-- Pie Chart -->
        <div
          v-if="activeChart === 'pie' && pieChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <h3 class="chart-title">
              <FontAwesomeIcon :icon="['fas', 'chart-pie']" class="icon-sm" />
              Collection by College/Department
            </h3>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Pie :data="pieChartData" :options="chartOptions" />
            </div>
          </div>
        </div>

        <!-- Line Chart (Trend) -->
        <div
          v-else-if="activeChart === 'line' && lineChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <h3 class="chart-title">
              <FontAwesomeIcon :icon="['fas', 'chart-line']" class="icon-sm" />
              {{ reportType === "monthly" ? "Daily" : "Monthly" }} Collection
              Trend
            </h3>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Line :data="lineChartData" :options="lineChartOptions" />
            </div>
          </div>
        </div>

        <!-- Weekday Analysis -->
        <div
          v-else-if="activeChart === 'weekday' && weekdayChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <div class="chart-header-with-controls">
              <h3 class="chart-title">
                <FontAwesomeIcon
                  :icon="['fas', 'calendar-days']"
                  class="icon-sm"
                />
                Weekly Collection Analysis
              </h3>
              <div class="week-navigation">
                <button
                  @click="previousWeek"
                  class="week-nav-btn"
                  title="Previous Week"
                >
                  <FontAwesomeIcon
                    :icon="['fas', 'chevron-left']"
                    class="icon-sm"
                  />
                </button>
                <span class="week-display">
                  Week of {{ currentWeekInfo?.start }} -
                  {{ currentWeekInfo?.end }}, {{ currentWeekInfo?.year }}
                  <span v-if="!currentWeekInfo?.hasData" class="no-data-badge"
                    >No data</span
                  >
                </span>
                <button
                  @click="nextWeek"
                  class="week-nav-btn"
                  title="Next Week"
                >
                  <FontAwesomeIcon
                    :icon="['fas', 'chevron-right']"
                    class="icon-sm"
                  />
                </button>
                <button @click="currentWeek" class="week-today-btn">
                  Today
                </button>
              </div>
            </div>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Bar
                :data="weekdayChartData"
                :options="{
                  ...barChartOptions,
                  scales: {
                    y: {
                      type: 'linear',
                      display: true,
                      position: 'left',
                      beginAtZero: true,
                      grid: {
                        color: 'rgba(148,163,184,0.12)',
                        drawBorder: false,
                      },
                      border: { display: false },
                      ticks: {
                        callback: (value) => '₱' + value.toLocaleString(),
                        color: '#94a3b8',
                        font: { size: 11 },
                      },
                    },
                    y1: {
                      type: 'linear',
                      display: true,
                      position: 'right',
                      beginAtZero: true,
                      grid: { drawOnChartArea: false },
                      border: { display: false },
                      ticks: {
                        callback: (value) => value.toLocaleString(),
                        color: '#94a3b8',
                        font: { size: 11 },
                      },
                    },
                  },
                }"
              />
            </div>
          </div>
        </div>

        <!-- Top Organizations -->
        <div
          v-else-if="activeChart === 'topOrgs' && topOrgsChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <h3 class="chart-title">
              <FontAwesomeIcon :icon="['fas', 'trophy']" class="icon-sm" />
              Top 10 Organizations by Collection
            </h3>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Bar :data="topOrgsChartData" :options="barChartOptions" />
            </div>
          </div>
        </div>

        <!-- Cumulative Growth -->
        <div
          v-else-if="activeChart === 'cumulative' && cumulativeChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <h3 class="chart-title">
              <FontAwesomeIcon :icon="['fas', 'chart-gantt']" class="icon-sm" />
              Cumulative Collection Growth
            </h3>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Line :data="cumulativeChartData" :options="lineChartOptions" />
            </div>
          </div>
        </div>

        <!-- Histogram -->
        <div
          v-else-if="activeChart === 'histogram' && histogramChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <h3 class="chart-title">
              <FontAwesomeIcon
                :icon="['fas', 'chart-simple']"
                class="icon-sm"
              />
              Transaction Amount Distribution
            </h3>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Bar :data="histogramChartData" :options="countBarChartOptions" />
            </div>
          </div>
        </div>

        <!-- Radar Chart -->
        <div
          v-else-if="activeChart === 'radar' && radarChartData"
          class="chart-container"
        >
          <div class="chart-card">
            <h3 class="chart-title">
              <FontAwesomeIcon
                :icon="['fas', 'diagram-project']"
                class="icon-sm"
              />
              Department Performance Comparison
            </h3>
            <div class="chart-canvas-wrap chart-canvas-tall">
              <Radar :data="radarChartData" :options="radarOptions" />
            </div>
          </div>
        </div>
      </div>

      <!-- Table Section -->
      <div class="table-section">
        <div class="table-section-header">
          <FontAwesomeIcon :icon="['fas', 'table']" class="icon-sm" />
          Transaction Records
          <span class="record-count"
            >{{ reportData.records.length }} entries</span
          >
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Reference #</th>
                <th>Officer Name</th>
                <th>Organization</th>
                <th>College/Dept</th>
                <th>Amount</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!reportData.records || reportData.records.length === 0">
                <td colspan="6" class="empty-row">
                  <div class="empty-state">
                    <FontAwesomeIcon
                      :icon="['fas', 'magnifying-glass']"
                      class="icon-xl"
                    />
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
                <td>{{ record.college_department || "—" }}</td>
                <td class="td-amount">
                  ₱{{
                    Number(extractAmount(record.amount)).toLocaleString(
                      "en-PH",
                      {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                      },
                    )
                  }}
                </td>
                <td class="td-date">
                  {{
                    new Date(record.date_created).toLocaleDateString("en-PH", {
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
    </div>

    <!-- No report yet -->
    <div v-else class="panel empty-panel">
      <div class="empty-panel-inner">
        <div class="empty-icon-wrap">
          <FontAwesomeIcon
            :icon="['fas', 'magnifying-glass']"
            class="icon-lg"
          />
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

/* Root */
.reports-root {
  font-family: "DM Sans", sans-serif;
  color: #0f172a;
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 4px 0;
  min-height: 100%;
}

/* Page Header */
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

/* Panels */
.panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
}

/* Controls Panel */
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

/* Export Actions */
.export-actions {
  display: flex;
  gap: 10px;
  margin-top: 15px;
  padding-top: 15px;
  border-top: 1px solid #f1f5f9;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  border-radius: 6px;
  font-size: 12px;
  font-family: "DM Sans", sans-serif;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s;
}

.csv-btn {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
}

.csv-btn:hover {
  background: #dcfce7;
  border-color: #86efac;
}

.pdf-btn {
  background: #fff1f2;
  border: 1px solid #fecdd3;
  color: #9f1239;
}

.pdf-btn:hover {
  background: #ffe4e6;
  border-color: #fda4af;
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Chart Controls */
.chart-controls {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 20px;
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

.chart-type-selector {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  flex: 1;
}
.chart-selector-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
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
.chart-selector-btn:hover {
  background: #f8fafc;
  color: #334155;
}
.selector-active {
  background: #0f172a !important;
  color: #f1f5f9 !important;
  border-color: #0f172a !important;
}

/* Error Banner */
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

/* Loading Panel */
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
  color: #0ea5e9;
}
.loading-text {
  font-size: 14px;
  color: #94a3b8;
  font-weight: 500;
  margin: 0;
}

/* Report Panel */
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

.header-actions {
  display: flex;
  gap: 8px;
}

.btn-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s;
}

.btn-icon:hover {
  background: #0f172a;
  color: white;
  border-color: #0f172a;
}

.btn-icon:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* KPI Cards */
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

/* Charts Section */
.charts-section {
  padding: 22px 26px;
}
.chart-container {
  margin-bottom: 20px;
}
.chart-card {
  background: #f8fafc;
  border: 1px solid #f1f5f9;
  border-radius: 10px;
  padding: 18px;
}
.chart-title {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  margin: 0 0 16px;
  letter-spacing: 0.01em;
  display: flex;
  align-items: center;
  gap: 8px;
}
.chart-canvas-wrap {
  height: 240px;
}
.chart-canvas-tall {
  height: 300px;
}

/* Week navigation styles */
.chart-header-with-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;
}

.week-navigation {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #f1f5f9;
  padding: 4px;
  border-radius: 8px;
}

.week-nav-btn {
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s;
}

.week-nav-btn:hover {
  background: #0f172a;
  color: white;
  border-color: #0f172a;
}

.week-display {
  font-size: 12px;
  font-weight: 500;
  color: #334155;
  padding: 0 4px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.week-today-btn {
  padding: 4px 10px;
  font-size: 11px;
  font-weight: 600;
  background: #0ea5e9;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: background 0.15s;
}

.week-today-btn:hover {
  background: #0284c7;
}

.no-data-badge {
  font-size: 10px;
  font-weight: 600;
  background: #fff1f2;
  color: #be123c;
  padding: 2px 6px;
  border-radius: 4px;
}

/* Table Section */
.table-section {
  border-top: 1px solid #f1f5f9;
}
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
  border-top: 1px solid #f1f5f9;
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

/* Empty states */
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
.empty-icon-wrap :deep(svg) {
  width: 28px;
  height: 28px;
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

/* Icon utilities */
.icon-sm {
  width: 16px;
  height: 16px;
}
.icon-lg {
  width: 24px;
  height: 24px;
}
.icon-xl {
  width: 32px;
  height: 32px;
}

.spin-icon {
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
