<script setup>
import { ref, onMounted, computed } from "vue";
import ReceiptModal from "./ReceiptModal.vue";
import jsPDF from "jspdf";
import autoTable from "jspdf-autotable";
import * as XLSX from "xlsx";

const searchQuery = ref("");
const searchResults = ref([]);
const searchLoading = ref(false);
const errorMessage = ref("");

// ✅ Pagination state
const currentPage = ref(1);
const itemsPerPage = ref(10);
const itemsPerPageOptions = [5, 10, 25, 50, 100];

// ✅ Export state
const exportLoading = ref(false);

// ✅ Receipt modal state
const showReceiptModal = ref(false);
const selectedPayment = ref(null);

// ✅ Computed properties for pagination
const totalItems = computed(() => searchResults.value.length);
const totalPages = computed(() =>
  Math.ceil(totalItems.value / itemsPerPage.value),
);

const paginatedResults = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value;
  const end = start + itemsPerPage.value;
  return searchResults.value.slice(start, end);
});

const startItem = computed(() => {
  if (totalItems.value === 0) return 0;
  return (currentPage.value - 1) * itemsPerPage.value + 1;
});

const endItem = computed(() => {
  return Math.min(currentPage.value * itemsPerPage.value, totalItems.value);
});

// ✅ Pagination methods
const changePage = (page) => {
  if (page >= 1 && page <= totalPages.value) {
    currentPage.value = page;
  }
};

const changeItemsPerPage = (newValue) => {
  itemsPerPage.value = newValue;
  currentPage.value = 1;
};

const nextPage = () => {
  if (currentPage.value < totalPages.value) {
    currentPage.value++;
  }
};

const prevPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--;
  }
};

// Get visible page numbers (show max 5 pages)
const visiblePages = computed(() => {
  const delta = 2;
  const range = [];
  const rangeWithDots = [];
  let l;

  for (let i = 1; i <= totalPages.value; i++) {
    if (
      i === 1 ||
      i === totalPages.value ||
      (i >= currentPage.value - delta && i <= currentPage.value + delta)
    ) {
      range.push(i);
    }
  }

  range.forEach((i) => {
    if (l) {
      if (i - l === 2) {
        rangeWithDots.push(l + 1);
      } else if (i - l !== 1) {
        rangeWithDots.push("...");
      }
    }
    rangeWithDots.push(i);
    l = i;
  });

  return rangeWithDots;
});

const loadRecentPayments = async () => {
  searchLoading.value = true;
  errorMessage.value = "";
  currentPage.value = 1;

  try {
    const url = "http://localhost/usc-membership/backend/search_payments.php";
    const response = await fetch(url, {
      method: "GET",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
    });
    if (!response.ok)
      throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    const data = await response.json();
    if (data.success) {
      searchResults.value = data.data || [];
    } else {
      throw new Error(data.message || "Failed to load records");
    }
  } catch (error) {
    errorMessage.value = error.message;
    searchResults.value = [];
  } finally {
    searchLoading.value = false;
  }
};

const searchPayments = async () => {
  if (!searchQuery.value.trim()) {
    loadRecentPayments();
    return;
  }
  searchLoading.value = true;
  errorMessage.value = "";
  currentPage.value = 1;

  try {
    const url = `http://localhost/usc-membership/backend/search_payments.php?q=${encodeURIComponent(searchQuery.value)}`;
    const response = await fetch(url, {
      method: "GET",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
    });
    if (!response.ok)
      throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    const data = await response.json();
    if (data.success) {
      searchResults.value = data.data || [];
    } else {
      throw new Error(data.message || "Search failed");
    }
  } catch (error) {
    errorMessage.value = error.message;
    searchResults.value = [];
  } finally {
    searchLoading.value = false;
  }
};

const clearSearch = () => {
  searchQuery.value = "";
  loadRecentPayments();
};

// ✅ Export functions
const formatDateForExport = (dateString) => {
  if (!dateString) return "—";
  return new Date(dateString).toLocaleDateString("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
  });
};

const formatAmountForPDF = (amount) => {
  if (!amount) return "PHP 0.00";
  // Use "PHP" instead of peso sign to avoid encoding issues
  const numAmount = Number(amount);
  return `PHP ${numAmount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",")}`;
};

const formatAmountForExcel = (amount) => {
  if (!amount) return "₱0.00";
  const numAmount = Number(amount);
  return `₱${numAmount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",")}`;
};

const prepareExportData = () => {
  return searchResults.value.map((item) => ({
    ID: item.id,
    "Reference No.": item.reference_number || "—",
    Remitter: item.officer_name || "—",
    Organization: item.organization || "—",
    "College/Dept.": item.college_department || "N/A",
    Amount: formatAmountForExcel(item.amount),
    Students: item.number_of_students || "0",
    Section: item.section || "—",
    "Processed By": item.processed_by || "Unknown",
    Date: formatDateForExport(item.date_created),
  }));
};

const exportToPDF = () => {
  exportLoading.value = true;

  try {
    // Create PDF with proper dimensions for A4 landscape
    const doc = new jsPDF({
      orientation: "landscape",
      unit: "mm",
      format: "a4",
      putOnlyUsedFonts: true,
      hotfix: true,
    });

    // Set margins (left, top, right)
    const margins = {
      left: 10,
      right: 10,
      top: 20,
      bottom: 15,
    };

    // Page width in mm (A4 landscape = 297mm)
    const pageWidth = doc.internal.pageSize.width;

    // Set font
    doc.setFont("helvetica", "normal");

    // Add header section
    doc.setFontSize(14);
    doc.setTextColor(22, 163, 74);
    doc.text("USC MEMBERSHIP SYSTEM", margins.left, margins.top - 5);

    doc.setFontSize(18);
    doc.setTextColor(0, 0, 0);
    doc.text("Payment Records Report", margins.left, margins.top + 3);

    // Add generation info
    doc.setFontSize(9);
    doc.setTextColor(100, 116, 139);
    const dateStr = new Date().toLocaleDateString("en-PH", {
      year: "numeric",
      month: "long",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
    doc.text(
      `Generated on: ${dateStr}`,
      pageWidth - margins.right - 50,
      margins.top - 2,
    );

    // Add search query if any
    let startY = margins.top + 12;
    if (searchQuery.value) {
      doc.setTextColor(22, 163, 74);
      doc.text(`Search filter: "${searchQuery.value}"`, margins.left, startY);
      startY += 5;
    }

    // Add record count
    doc.setTextColor(0, 0, 0);
    doc.setFontSize(10);
    doc.text(`Total Records: ${totalItems.value}`, margins.left, startY);
    startY += 8;

    // Prepare table data with proper formatting
    const tableData = searchResults.value.map((item) => [
      item.id.toString(),
      item.reference_number || "—",
      (item.officer_name || "—").substring(0, 20), // Limit length
      (item.organization || "—").substring(0, 15),
      (item.college_department || "N/A").substring(0, 10),
      formatAmountForPDF(item.amount),
      (item.number_of_students || "0").toString(),
      (item.section || "—").substring(0, 8),
      (item.processed_by || "Unknown").substring(0, 12),
      formatDateForExport(item.date_created),
    ]);

    const columnWidths = {
      0: 12, // ID
      1: 35, // Reference No.
      2: 38, // Remitter
      3: 34, // Organization
      4: 28, // College
      5: 30, // Amount
      6: 18, // Students
      7: 18, // Section
      8: 32, // Processed By
      9: 32, // Date
    };

    // Generate table with optimal spacing
    autoTable(doc, {
      head: [
        [
          "ID",
          "Reference No.",
          "Remitter",
          "Organization",
          "College/Dept.",
          "Amount (PHP)",
          "Students",
          "Section",
          "Processed By",
          "Date",
        ],
      ],
      body: tableData,
      startY: startY,
      theme: "grid",
      styles: {
        fontSize: 7.5,
        cellPadding: 3,
        lineColor: [200, 200, 200],
        lineWidth: 0.1,
        font: "helvetica",
        textColor: [50, 50, 50],
        valign: "middle",
        minCellHeight: 8,
      },
      headStyles: {
        fillColor: [22, 163, 74],
        textColor: [255, 255, 255],
        fontStyle: "bold",
        fontSize: 8,
        halign: "center",
        valign: "middle",
        cellPadding: 4,
        minCellHeight: 10,
      },
      alternateRowStyles: {
        fillColor: [249, 250, 251],
      },
      columnStyles: {
        0: { cellWidth: columnWidths[0], halign: "center" },
        1: { cellWidth: columnWidths[1], halign: "left" },
        2: { cellWidth: columnWidths[2], halign: "left" },
        3: { cellWidth: columnWidths[3], halign: "left" },
        4: { cellWidth: columnWidths[4], halign: "left" },
        5: { cellWidth: columnWidths[5], halign: "right", fontStyle: "bold" },
        6: { cellWidth: columnWidths[6], halign: "center" },
        7: { cellWidth: columnWidths[7], halign: "left" },
        8: { cellWidth: columnWidths[8], halign: "left" },
        9: { cellWidth: columnWidths[9], halign: "left" },
      },
      margin: { left: 10, right: 10, top: 20, bottom: 15 },
      tableWidth: 277,
      tableLineColor: [200, 200, 200],
      tableLineWidth: 0.2,
      didDrawPage: (data) => {
        // Add footer with page number and timestamp
        doc.setFontSize(7);
        doc.setTextColor(150, 150, 150);

        // Left footer - timestamp
        doc.text(
          `Generated: ${new Date().toLocaleString()}`,
          margins.left,
          doc.internal.pageSize.height - 8,
        );

        // Center footer - page number
        doc.text(
          `Page ${data.pageNumber} of ${doc.internal.pages.length - 1}`,
          pageWidth / 2,
          doc.internal.pageSize.height - 8,
          { align: "center" },
        );

        // Right footer - USC Membership System
        doc.text(
          "USC Membership System",
          pageWidth - margins.right,
          doc.internal.pageSize.height - 8,
          { align: "right" },
        );
      },
    });

    // ===== ADD SIGNATORIES SECTION =====
    // Get the final Y position after the table
    const finalY = doc.lastAutoTable.finalY + 15;

    // Add signature section
    doc.setDrawColor(200, 200, 200);
    doc.setLineWidth(0.5);

    doc.setFontSize(10);
    doc.setTextColor(100, 100, 100);

    // First row - Two signatures side by side
    const sigY1 = finalY + 15;
    const leftPos = pageWidth / 3;
    const rightPos = (pageWidth / 3) * 2;

    // Prepared by (left) with name and position
    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    doc.text("_____________________", leftPos, sigY1, { align: "center" });
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text("Prepared by:", leftPos, sigY1 + 5, { align: "center" });

    // NAME - Mr. John Paul Lagumbay
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text("Mr. John Paul Lagumbay", leftPos, sigY1 + 10, {
      align: "center",
    });

    // POSITION - CBA Councilor (smaller font, lighter color)
    doc.setFontSize(7);
    doc.setTextColor(100, 100, 100);
    doc.text("CBA Councilor, Chairperson", leftPos, sigY1 + 14, {
      align: "center",
    });

    // Reviewed by (right) with name and position
    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    doc.text("_____________________", rightPos, sigY1, { align: "center" });
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text("Reviewed by:", rightPos, sigY1 + 5, { align: "center" });

    // NAME
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text("Ms. Aeshan Mikaela E. Bautista", rightPos, sigY1 + 10, {
      align: "center",
    });

    // POSITION
    doc.setFontSize(7);
    doc.setTextColor(100, 100, 100);
    doc.text("Student Regent", rightPos, sigY1 + 14, { align: "center" });

    // Second row - One signature centered (Approved by)
    const sigY2 = finalY + 50;

    // Approved by (centered) with name and position
    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    doc.text("_____________________", pageWidth / 2, sigY2, {
      align: "center",
    });
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text("Approved by:", pageWidth / 2, sigY2 + 5, { align: "center" });

    // NAME
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text("Ms. Karen N. Ponce", pageWidth / 2, sigY2 + 10, {
      align: "center",
    });

    // POSITION
    doc.setFontSize(7);
    doc.setTextColor(100, 100, 100);
    doc.text("USC Adviser", pageWidth / 2, sigY2 + 14, { align: "center" });

    // Optional: Add received by at the very bottom if needed
    // const sigY3 = finalY + 75;
    // doc.text("_____________________", pageWidth / 2, sigY3, { align: "center" });
    // doc.setFontSize(8);
    // doc.setTextColor(150, 150, 150);
    // doc.text("Received by:", pageWidth / 2, sigY3 + 5, { align: "center" });
    // doc.setFontSize(9);
    // doc.setTextColor(0, 0, 0);
    // doc.text("(Remitter)", pageWidth / 2, sigY3 + 10, { align: "center" });

    // ===== END SIGNATORIES SECTION =====

    // Save PDF
    const sanitizedQuery = searchQuery.value
      ? searchQuery.value.replace(/[^a-z0-9]/gi, "_")
      : "";
    const filename = `USC-Payments_${new Date().toISOString().split("T")[0]}${
      sanitizedQuery ? `_${sanitizedQuery}` : ""
    }.pdf`;

    doc.save(filename);
  } catch (error) {
    console.error("Error generating PDF:", error);
    alert("Failed to generate PDF. Please try again.");
  } finally {
    exportLoading.value = false;
  }
};

const exportToExcel = () => {
  exportLoading.value = true;

  try {
    const exportData = prepareExportData();

    // Create worksheet
    const ws = XLSX.utils.json_to_sheet(exportData);

    // Set column widths
    const colWidths = [
      { wch: 8 }, // ID
      { wch: 15 }, // Reference No.
      { wch: 20 }, // Remitter
      { wch: 20 }, // Organization
      { wch: 18 }, // College/Dept.
      { wch: 15 }, // Amount
      { wch: 10 }, // Students
      { wch: 12 }, // Section
      { wch: 15 }, // Processed By
      { wch: 15 }, // Date
    ];
    ws["!cols"] = colWidths;

    // Create workbook
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Payment Records");

    // Generate filename
    const sanitizedQuery = searchQuery.value
      ? searchQuery.value.replace(/[^a-z0-9]/gi, "_")
      : "";
    const filename = `USC-Payments_${new Date().toISOString().split("T")[0]}${
      sanitizedQuery ? `_search-${sanitizedQuery}` : ""
    }.xlsx`;

    // Save file
    XLSX.writeFile(wb, filename);
  } catch (error) {
    console.error("Error generating Excel:", error);
    alert("Failed to generate Excel file. Please try again.");
  } finally {
    exportLoading.value = false;
  }
};

// ✅ Receipt modal functions
const openReceipt = (payment) => {
  selectedPayment.value = payment;
  showReceiptModal.value = true;
};

const closeReceipt = () => {
  showReceiptModal.value = false;
  selectedPayment.value = null;
};

const printReceipt = (payment) => {
  console.log("Printing receipt for:", payment);
};

onMounted(() => {
  loadRecentPayments();
});
</script>

<template>
  <div class="payments-wrapper">
    <!-- Search Panel -->
    <div class="search-panel">
      <div class="panel-header">
        <div class="panel-title-group">
          <span class="panel-eyebrow">USC MEMBERSHIP SYSTEM</span>
          <h2 class="panel-title">Payment Records</h2>
        </div>
        <div class="header-actions">
          <button v-if="searchQuery" @click="clearSearch" class="clear-btn">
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
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
            Clear Filter
          </button>

          <!-- Export Buttons -->
          <div class="export-group">
            <button
              @click="exportToPDF"
              :disabled="exportLoading || totalItems === 0"
              class="export-btn pdf-btn"
            >
              <svg v-if="exportLoading" class="spin icon" viewBox="0 0 24 24">
                <circle
                  class="track"
                  cx="12"
                  cy="12"
                  r="10"
                  stroke="currentColor"
                  stroke-width="3"
                  fill="none"
                />
                <path
                  class="fill"
                  fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                />
              </svg>
              <svg
                v-else
                class="icon"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                />
              </svg>
              PDF
            </button>
            <button
              @click="exportToExcel"
              :disabled="exportLoading || totalItems === 0"
              class="export-btn excel-btn"
            >
              <svg v-if="exportLoading" class="spin icon" viewBox="0 0 24 24">
                <circle
                  class="track"
                  cx="12"
                  cy="12"
                  r="10"
                  stroke="currentColor"
                  stroke-width="3"
                  fill="none"
                />
                <path
                  class="fill"
                  fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                />
              </svg>
              <svg
                v-else
                class="icon"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"
                />
              </svg>
              Excel
            </button>
          </div>
        </div>
      </div>

      <div class="search-row">
        <div class="search-input-wrap">
          <svg
            class="search-icon"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="1.5"
              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
            />
          </svg>
          <input
            v-model="searchQuery"
            @keyup.enter="searchPayments"
            type="text"
            placeholder="Search by name, organization, or reference number…"
            class="search-input"
          />
        </div>
        <button
          @click="searchPayments"
          :disabled="searchLoading"
          class="search-btn"
        >
          <svg v-if="searchLoading" class="spin icon" viewBox="0 0 24 24">
            <circle
              class="track"
              cx="12"
              cy="12"
              r="10"
              stroke="currentColor"
              stroke-width="3"
              fill="none"
            />
            <path
              class="fill"
              fill="currentColor"
              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
            />
          </svg>
          <svg
            v-else
            class="icon"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
            />
          </svg>
          {{ searchLoading ? "Searching…" : "Search" }}
        </button>
      </div>

      <p class="search-hint">
        Leave the field empty and press Search to display the most recent
        transactions.
      </p>
    </div>

    <!-- Error -->
    <div v-if="errorMessage && !searchLoading" class="error-banner">
      <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"
        />
      </svg>
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Results Table -->
    <div class="table-panel">
      <div class="table-header">
        <div class="result-meta">
          <span class="result-count">{{ totalItems }}</span>
          <span class="result-label">
            {{ totalItems !== 1 ? "records" : "record" }}
            <template v-if="searchQuery">
              matching <em>"{{ searchQuery }}"</em>
            </template>
            <template v-else> — most recent </template>
          </span>
        </div>
        <div class="table-divider"></div>
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Reference No.</th>
              <th>Remitter</th>
              <th>Organization</th>
              <th>College / Dept.</th>
              <th>Amount</th>
              <th class="center">Students</th>
              <th>Section</th>
              <th>Processed By</th>
              <th>Date</th>
              <th class="center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <!-- Loading -->
            <tr v-if="searchLoading">
              <td colspan="11" class="state-cell">
                <div class="state-inner">
                  <svg class="spin state-icon" viewBox="0 0 24 24">
                    <circle
                      class="track"
                      cx="12"
                      cy="12"
                      r="10"
                      stroke="currentColor"
                      stroke-width="3"
                      fill="none"
                    />
                    <path
                      class="fill"
                      fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                    />
                  </svg>
                  <span>Retrieving payment records…</span>
                </div>
              </td>
            </tr>

            <!-- Empty -->
            <tr v-else-if="totalItems === 0">
              <td colspan="11" class="state-cell">
                <div class="state-inner col">
                  <svg
                    class="empty-icon"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="1"
                      d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586
                     a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                    />
                  </svg>
                  <p class="empty-title">No payment records found</p>
                  <p class="empty-sub">
                    Add a remittance record to begin tracking transactions.
                  </p>
                </div>
              </td>
            </tr>

            <!-- Rows - Paginated -->
            <tr
              v-else
              v-for="result in paginatedResults"
              :key="result.id"
              class="data-row"
            >
              <td>
                <span class="id-badge">{{ result.id }}</span>
              </td>
              <td>
                <span class="ref-badge">{{ result.reference_number }}</span>
              </td>
              <td class="name-cell">{{ result.officer_name || "—" }}</td>
              <td>
                <span class="tag tag-gray">{{
                  result.organization || "—"
                }}</span>
              </td>
              <td>
                <span class="tag tag-indigo">{{
                  result.college_department || "N/A"
                }}</span>
              </td>
              <td class="amount-cell">
                ₱{{
                  Number(result.amount || 0).toLocaleString("en-PH", {
                    minimumFractionDigits: 2,
                  })
                }}
              </td>
              <td class="center">
                <span class="student-count">{{
                  result.number_of_students || "0"
                }}</span>
              </td>
              <td>
                <span class="tag tag-teal">{{ result.section || "—" }}</span>
              </td>
              <td class="processor-cell">
                <svg
                  class="mini-icon"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                  />
                </svg>
                {{ result.processed_by || "Unknown" }}
              </td>
              <td class="date-cell">
                {{
                  result.date_created
                    ? new Date(result.date_created).toLocaleDateString(
                        "en-PH",
                        { year: "numeric", month: "short", day: "numeric" },
                      )
                    : "—"
                }}
              </td>
              <td class="center">
                <div class="action-group">
                  <button class="action-btn view-btn">
                    <svg
                      class="icon"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke="currentColor"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                      />
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7
                       -1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                      />
                    </svg>
                    View
                  </button>
                  <button
                    class="action-btn receipt-btn"
                    @click="openReceipt(result)"
                  >
                    <svg
                      class="icon"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke="currentColor"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586
                       a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                      />
                    </svg>
                    Receipt
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Controls -->
      <div v-if="totalItems > 0" class="pagination-wrapper">
        <div class="pagination-info">
          Showing {{ startItem }} to {{ endItem }} of {{ totalItems }} entries
        </div>

        <div class="pagination-controls">
          <!-- Items per page selector -->
          <div class="items-per-page">
            <span class="items-label">Show:</span>
            <select
              v-model="itemsPerPage"
              @change="changeItemsPerPage(itemsPerPage)"
              class="items-select"
            >
              <option
                v-for="option in itemsPerPageOptions"
                :key="option"
                :value="option"
              >
                {{ option }}
              </option>
            </select>
          </div>

          <!-- Page navigation -->
          <div class="page-nav">
            <button
              @click="prevPage"
              :disabled="currentPage === 1"
              class="page-btn prev-btn"
              :class="{ disabled: currentPage === 1 }"
            >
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
                  d="M15 19l-7-7 7-7"
                />
              </svg>
              Previous
            </button>

            <div class="page-numbers">
              <button
                v-for="page in visiblePages"
                :key="page"
                @click="changePage(page)"
                class="page-number"
                :class="{
                  active: currentPage === page,
                  dots: page === '...',
                }"
                :disabled="page === '...'"
              >
                {{ page }}
              </button>
            </div>

            <button
              @click="nextPage"
              :disabled="currentPage === totalPages"
              class="page-btn next-btn"
              :class="{ disabled: currentPage === totalPages }"
            >
              Next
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
                  d="M9 5l7 7-7 7"
                />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Receipt Modal -->
    <ReceiptModal
      :show="showReceiptModal"
      :payment-data="selectedPayment"
      @close="closeReceipt"
      @print="printReceipt"
    />
  </div>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap");

/* Add this with the other badge styles */
.id-badge {
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 500;
  color: var(--text-secondary);
  padding: 2px 7px;
  letter-spacing: 0.02em;
  display: inline-block;
  min-width: 30px;
  text-align: center;
}

/* ─── Tokens ─────────────────────────────────────────────── */
.payments-wrapper {
  --green-700: #15803d;
  --green-600: #16a34a;
  --green-500: #22c55e;
  --green-100: #dcfce7;
  --green-50: #f0fdf4;
  --surface: #ffffff;
  --surface-2: #fafafa;
  --border: #e5e7eb;
  --border-light: #f3f4f6;
  --text-primary: #111827;
  --text-secondary: #374151;
  --text-muted: #9ca3af;
  --red-fg: #dc2626;
  --red-bg: #fef2f2;
  --red-border: #fecaca;
  --radius-sm: 4px;
  --radius: 8px;
  --radius-lg: 12px;
  --shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
  --font-body: "Inter", sans-serif;
  --font-mono: "DM Mono", monospace;
}

/* ─── Wrapper ────────────────────────────────────────────── */
.payments-wrapper {
  font-family: var(--font-body);
  color: var(--text-primary);
  background: var(--surface-2);
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 24px;
  min-height: 100%;
  box-sizing: border-box;
}

/* ─── Search Panel ───────────────────────────────────────── */
.search-panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 24px 28px 20px;
  position: relative;
  overflow: hidden;
  box-shadow: var(--shadow);
}

.search-panel::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 2px;
  background: var(--green-600);
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 18px;
}

.panel-title-group {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.panel-eyebrow {
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.12em;
  color: var(--green-600);
  text-transform: uppercase;
}

.panel-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--text-primary);
  letter-spacing: -0.01em;
  margin: 0;
}

.header-actions {
  display: flex;
  gap: 8px;
  align-items: center;
}

.clear-btn {
  display: flex;
  align-items: center;
  gap: 5px;
  font-family: var(--font-body);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
  background: transparent;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 5px 10px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.clear-btn:hover {
  color: var(--text-secondary);
  border-color: #d1d5db;
  background: var(--surface-2);
}

.export-group {
  display: flex;
  gap: 6px;
}

.export-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 12px;
  font-family: var(--font-body);
  font-size: 12px;
  font-weight: 500;
  border-radius: var(--radius-sm);
  border: 1px solid;
  cursor: pointer;
  transition: all 0.15s ease;
}
.export-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  pointer-events: none;
}
.export-btn .icon {
  width: 14px;
  height: 14px;
}

.pdf-btn {
  color: #dc2626;
  background: #fef2f2;
  border-color: #fecaca;
}
.pdf-btn:hover:not(:disabled) {
  background: #fee2e2;
  border-color: #fca5a5;
}

.excel-btn {
  color: #16a34a;
  background: #f0fdf4;
  border-color: #dcfce7;
}
.excel-btn:hover:not(:disabled) {
  background: #dcfce7;
  border-color: #86efac;
}

.search-row {
  display: flex;
  gap: 10px;
}

.search-input-wrap {
  position: relative;
  flex: 1;
}

.search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  width: 15px;
  height: 15px;
  color: var(--text-muted);
  pointer-events: none;
}

.search-input {
  width: 100%;
  padding: 10px 14px 10px 38px;
  font-family: var(--font-body);
  font-size: 13.5px;
  font-weight: 400;
  color: var(--text-primary);
  background: var(--surface-2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  outline: none;
  transition:
    border-color 0.15s,
    box-shadow 0.15s;
  box-sizing: border-box;
}
.search-input::placeholder {
  color: var(--text-muted);
}
.search-input:focus {
  border-color: var(--green-600);
  background: var(--surface);
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
}

.search-btn {
  display: flex;
  align-items: center;
  gap: 7px;
  padding: 10px 20px;
  font-family: var(--font-body);
  font-size: 13px;
  font-weight: 500;
  color: #fff;
  background: var(--green-600);
  border: none;
  border-radius: var(--radius);
  cursor: pointer;
  transition:
    background 0.15s,
    transform 0.15s;
  white-space: nowrap;
  min-width: 110px;
  justify-content: center;
}
.search-btn:hover:not(:disabled) {
  background: var(--green-700);
  transform: translateY(-1px);
}
.search-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  transform: none;
}

.search-hint {
  margin-top: 9px;
  font-size: 11.5px;
  color: var(--text-muted);
}

/* ─── Error ──────────────────────────────────────────────── */
.error-banner {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 12px 16px;
  background: var(--red-bg);
  border: 1px solid var(--red-border);
  border-radius: var(--radius);
  font-size: 13px;
  font-weight: 500;
  color: var(--red-fg);
}

/* ─── Table Panel ────────────────────────────────────────── */
.table-panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow);
  overflow: hidden;
}

.table-header {
  padding: 16px 24px 0;
}

.result-meta {
  display: flex;
  align-items: baseline;
  gap: 5px;
  padding-bottom: 12px;
}

.result-count {
  font-size: 18px;
  font-weight: 600;
  color: var(--green-600);
}

.result-label {
  font-size: 13px;
  color: var(--text-muted);
}
.result-label em {
  font-style: normal;
  font-weight: 500;
  color: var(--text-secondary);
}

.table-divider {
  height: 1px;
  background: var(--border-light);
}

/* ─── Table ──────────────────────────────────────────────── */
.table-scroll {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.data-table thead tr {
  background: var(--surface-2);
}

.data-table th {
  padding: 11px 18px;
  text-align: left;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.07em;
  color: var(--text-muted);
  text-transform: uppercase;
  white-space: nowrap;
  border-bottom: 1px solid var(--border);
}
.data-table th.center,
.data-table td.center {
  text-align: center;
}

.data-table tbody tr {
  border-bottom: 1px solid var(--border-light);
  transition: background 0.1s;
}
.data-table tbody tr:last-child {
  border-bottom: none;
}
.data-table tbody tr.data-row:hover {
  background: var(--green-50);
}

.data-table td {
  padding: 13px 18px;
  vertical-align: middle;
  color: var(--text-primary);
  white-space: nowrap;
}

/* ─── Cell Variants ──────────────────────────────────────── */
.ref-badge {
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 500;
  color: var(--text-secondary);
  background: var(--surface-2);
  border: 1px solid var(--border);
  padding: 2px 7px;
  border-radius: var(--radius-sm);
  letter-spacing: 0.02em;
}

.name-cell {
  font-weight: 500;
  color: var(--text-primary);
}

.tag {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 11.5px;
  font-weight: 500;
}
.tag-gray {
  background: #f3f4f6;
  color: #4b5563;
}
.tag-indigo {
  background: #eff6ff;
  color: #1d4ed8;
}
.tag-teal {
  background: var(--green-50);
  color: var(--green-700);
}

.amount-cell {
  font-size: 13px;
  font-weight: 600;
  color: var(--green-700);
}

.student-count {
  font-weight: 500;
  color: var(--text-secondary);
}

.processor-cell {
  display: flex;
  align-items: center;
  gap: 5px;
  color: var(--text-secondary);
}

.date-cell {
  color: var(--text-muted);
  font-size: 12px;
}

/* ─── Actions ────────────────────────────────────────────── */
.action-group {
  display: flex;
  gap: 5px;
  justify-content: center;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  font-family: var(--font-body);
  font-size: 12px;
  font-weight: 500;
  border-radius: var(--radius-sm);
  border: 1px solid;
  cursor: pointer;
  transition: all 0.13s ease;
}
.view-btn {
  color: var(--text-secondary);
  background: var(--surface);
  border-color: var(--border);
}
.view-btn:hover {
  background: var(--surface-2);
  border-color: #d1d5db;
}
.receipt-btn {
  color: var(--green-700);
  background: var(--green-50);
  border-color: var(--green-100);
}
.receipt-btn:hover {
  background: var(--green-100);
  border-color: #bbf7d0;
}

/* ─── State Cells ────────────────────────────────────────── */
.state-cell {
  padding: 52px 24px !important;
  text-align: center;
}
.state-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  color: var(--text-muted);
  font-size: 13.5px;
}
.state-inner.col {
  flex-direction: column;
  gap: 6px;
}
.state-icon {
  width: 18px;
  height: 18px;
}
.empty-icon {
  width: 36px;
  height: 36px;
  color: #d1d5db;
}
.empty-title {
  font-size: 14px;
  font-weight: 500;
  color: var(--text-secondary);
  margin: 0;
}
.empty-sub {
  font-size: 12.5px;
  color: var(--text-muted);
  margin: 0;
}

/* ─── Pagination Styles ──────────────────────────────────── */
.pagination-wrapper {
  padding: 16px 24px;
  border-top: 1px solid var(--border-light);
  background: var(--surface-2);
}

.pagination-info {
  font-size: 12px;
  color: var(--text-muted);
  margin-bottom: 12px;
}

.pagination-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
}

.items-per-page {
  display: flex;
  align-items: center;
  gap: 8px;
}

.items-label {
  font-size: 12px;
  color: var(--text-muted);
}

.items-select {
  padding: 6px 10px;
  font-family: var(--font-body);
  font-size: 12px;
  color: var(--text-secondary);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  cursor: pointer;
  outline: none;
  transition: all 0.15s ease;
}
.items-select:hover {
  border-color: var(--green-600);
}
.items-select:focus {
  border-color: var(--green-600);
  box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.1);
}

.page-nav {
  display: flex;
  align-items: center;
  gap: 8px;
}

.page-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  font-family: var(--font-body);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  cursor: pointer;
  transition: all 0.15s ease;
}
.page-btn:hover:not(.disabled) {
  background: var(--green-50);
  border-color: var(--green-600);
  color: var(--green-700);
}
.page-btn.disabled,
.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  pointer-events: none;
}

.prev-btn .icon,
.next-btn .icon {
  width: 12px;
  height: 12px;
}

.page-numbers {
  display: flex;
  gap: 4px;
}

.page-number {
  min-width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 6px;
  font-family: var(--font-body);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  cursor: pointer;
  transition: all 0.15s ease;
}
.page-number:hover:not(.dots):not(.active) {
  background: var(--green-50);
  border-color: var(--green-600);
  color: var(--green-700);
}
.page-number.active {
  background: var(--green-600);
  border-color: var(--green-600);
  color: white;
}
.page-number.dots {
  border: none;
  background: transparent;
  cursor: default;
  color: var(--text-muted);
  min-width: 24px;
}
.page-number.dots:hover {
  background: transparent;
  border-color: transparent;
}
.page-number:disabled {
  cursor: default;
}

/* ─── Icons ──────────────────────────────────────────────── */
.icon {
  width: 14px;
  height: 14px;
}
.mini-icon {
  width: 13px;
  height: 13px;
  color: var(--text-muted);
  flex-shrink: 0;
}

/* ─── Spinner ────────────────────────────────────────────── */
.spin {
  animation: rotate 0.75s linear infinite;
}
.track {
  opacity: 0.15;
}
.fill {
  opacity: 0.8;
}

/* ─── Responsive Adjustments ─────────────────────────────── */
@media (max-width: 768px) {
  .pagination-controls {
    flex-direction: column;
    align-items: flex-start;
  }

  .page-nav {
    width: 100%;
    justify-content: space-between;
  }

  .page-numbers {
    order: 1;
    width: 100%;
    justify-content: center;
    margin: 8px 0;
  }
}

@keyframes rotate {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
