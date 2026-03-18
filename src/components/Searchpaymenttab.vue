<script setup>
import { ref, onMounted, computed, watch, onUnmounted } from "vue";
import ReceiptModal from "./ReceiptModal.vue";
import ViewPaymentModal from "./ViewPaymentModal.vue";
import UpdatePaymentModal from "./UpdatePaymentModal.vue";
import jsPDF from "jspdf";
import autoTable from "jspdf-autotable";
import * as XLSX from "xlsx";

// User role and permissions
const userRole = ref("");
const userName = ref("");
const userId = ref(null);
const userPermissions = ref({
  view: true,
  create: true,
  update: false,
  delete: false,
  export: true,
});

const searchQuery = ref("");
const searchResults = ref([]);
const searchLoading = ref(false);
const errorMessage = ref("");

// Pagination state
const currentPage = ref(1);
const itemsPerPage = ref(10);
const itemsPerPageOptions = [5, 10, 25, 50, 100];

// Export state
const exportLoading = ref(false);

// Receipt modal state
const showReceiptModal = ref(false);
const selectedPayment = ref(null);

// View Modal state
const showViewModal = ref(false);
const selectedViewPayment = ref(null);

// Update Modal state
const showUpdateModal = ref(false);
const selectedUpdatePayment = ref(null);

// Delete state
const deleteConfirmDialog = ref(false);
const paymentToDelete = ref(null);
const deleteLoading = ref(false);

// Restore state
const showRestoreDialog = ref(false);
const paymentToRestore = ref(null);
const restoreLoading = ref(false);
const showDeleted = ref(false);

// Dropdown state
const activeDropdown = ref(null);

// Role-based computed properties
const isSuperAdmin = computed(() => userRole.value === "superadmin");
const isAdmin = computed(() => userRole.value === "admin");
const isFinance = computed(() => userRole.value === "finance");

// Permission-based computed properties
const canUpdate = computed(() => {
  if (isSuperAdmin.value || isAdmin.value) return true;
  return userPermissions.value.update === true;
});

const canDelete = computed(() => {
  if (isSuperAdmin.value || isAdmin.value) return true;
  return userPermissions.value.delete === true;
});

const canExport = computed(() => {
  if (userPermissions.value.export !== undefined) {
    return userPermissions.value.export;
  }
  return true;
});

const canView = computed(() => {
  return userPermissions.value.view || true;
});

// Get role display name
const roleDisplay = computed(() => {
  switch (userRole.value) {
    case "superadmin":
      return "Super Admin";
    case "admin":
      return "Admin";
    case "finance":
      return "Finance";
    default:
      return "User";
  }
});

// Fetch user session and permissions
const fetchUserSession = async () => {
  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/get_user_session.php",
      {
        method: "GET",
        credentials: "include",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      },
    );
    const data = await response.json();

    if (data.success) {
      userRole.value = data.user_role;
      userName.value = data.username || data.full_name || "";
      userId.value = data.user_id;

      await fetchUserPermissions(data.user_id);
    }
  } catch (error) {
    console.error("Error fetching user session:", error);
    userRole.value = "finance";
  }
};

// Fetch user permissions from backend
const fetchUserPermissions = async (id) => {
  try {
    const response = await fetch(
      `http://localhost/usc-membership/backend/get_user_permissions.php?user_id=${id}`,
      {
        method: "GET",
        credentials: "include",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      },
    );

    const data = await response.json();

    if (data.success) {
      userPermissions.value = {
        ...userPermissions.value,
        ...data.permissions,
      };
    }
  } catch (error) {
    console.error("Error fetching permissions:", error);
  }
};

// Public method to refresh permissions
const refreshPermissions = () => {
  if (userId.value) {
    fetchUserPermissions(userId.value);
  } else {
    fetchUserSession();
  }
};

defineExpose({
  refreshPermissions,
});

// Toggle show deleted
const toggleShowDeleted = () => {
  showDeleted.value = !showDeleted.value;
  loadRecentPayments();
};

// Dropdown functions
const toggleDropdown = (paymentId) => {
  if (activeDropdown.value === paymentId) {
    activeDropdown.value = null;
  } else {
    activeDropdown.value = paymentId;
  }
};

const closeDropdown = () => {
  activeDropdown.value = null;
};

// Handle click outside
const handleClickOutside = (event) => {
  if (!event.target.closest(".action-dropdown")) {
    closeDropdown();
  }
};

// View functions
const viewPayment = (payment) => {
  closeDropdown();
  selectedViewPayment.value = payment;
  showViewModal.value = true;
};

const closeViewModal = () => {
  showViewModal.value = false;
  selectedViewPayment.value = null;
};

// Update functions
const updatePayment = (payment) => {
  closeDropdown();
  if (!canUpdate.value) {
    alert("You don't have permission to update records");
    return;
  }
  console.log("Opening update modal for payment:", payment);
  selectedUpdatePayment.value = payment;
  showUpdateModal.value = true;
};

const closeUpdateModal = () => {
  console.log("Closing update modal");
  showUpdateModal.value = false;
  selectedUpdatePayment.value = null;
  loadRecentPayments();
};

// Delete functions (soft delete)
const confirmDelete = (payment) => {
  closeDropdown();
  if (!canDelete.value) {
    alert("You don't have permission to delete records");
    return;
  }
  paymentToDelete.value = payment;
  deleteConfirmDialog.value = true;
};

const cancelDelete = () => {
  deleteConfirmDialog.value = false;
  paymentToDelete.value = null;
};

const softDeletePayment = async () => {
  if (!paymentToDelete.value) return;

  deleteLoading.value = true;

  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/soft_delete_payment.php",
      {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          id: paymentToDelete.value.id,
          deleted_by: userName.value || "Unknown",
        }),
      },
    );

    const data = await response.json();

    if (data.success) {
      if (!showDeleted.value) {
        searchResults.value = searchResults.value.filter(
          (p) => p.id !== paymentToDelete.value.id,
        );
      } else {
        const deletedPayment = searchResults.value.find(
          (p) => p.id === paymentToDelete.value.id,
        );
        if (deletedPayment) {
          deletedPayment.deleted_at = new Date().toISOString();
        }
      }
      deleteConfirmDialog.value = false;
      paymentToDelete.value = null;
      alert("Payment record deleted successfully");
    } else {
      throw new Error(data.message || "Failed to delete record");
    }
  } catch (error) {
    console.error("Error deleting payment:", error);
    alert("Failed to delete payment record. Please try again.");
  } finally {
    deleteLoading.value = false;
  }
};

// RESTORE FUNCTIONS
const confirmRestore = (payment) => {
  closeDropdown();
  paymentToRestore.value = payment;
  showRestoreDialog.value = true;
};

const cancelRestore = () => {
  showRestoreDialog.value = false;
  paymentToRestore.value = null;
};

const restorePayment = async () => {
  if (!paymentToRestore.value) return;

  restoreLoading.value = true;

  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/restore_payment.php",
      {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          id: paymentToRestore.value.id,
          restored_by: userName.value || "Unknown",
        }),
      },
    );

    const data = await response.json();

    if (data.success) {
      if (showDeleted.value) {
        const index = searchResults.value.findIndex(
          (p) => p.id === paymentToRestore.value.id,
        );
        if (index !== -1) {
          searchResults.value[index] = {
            ...searchResults.value[index],
            deleted_at: null,
          };
          searchResults.value = [...searchResults.value];
        }
      } else {
        searchResults.value = searchResults.value.filter(
          (p) => p.id !== paymentToRestore.value.id,
        );
      }

      showRestoreDialog.value = false;
      paymentToRestore.value = null;
      alert("✅ Payment record restored successfully");
    } else {
      throw new Error(data.message || "Failed to restore record");
    }
  } catch (error) {
    console.error("Error restoring payment:", error);
    alert("❌ Failed to restore payment record: " + error.message);
  } finally {
    restoreLoading.value = false;
  }
};

// Computed properties for pagination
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

// Pagination methods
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

// Get visible page numbers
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
    const url = `http://localhost/usc-membership/backend/search_payments.php?show_deleted=${showDeleted.value}`;
    const response = await fetch(url, {
      method: "GET",
      credentials: "include",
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
      if (data.user_role) {
        userRole.value = data.user_role;
      }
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
    const url = `http://localhost/usc-membership/backend/search_payments.php?q=${encodeURIComponent(
      searchQuery.value,
    )}&show_deleted=${showDeleted.value}`;

    const response = await fetch(url, {
      method: "GET",
      credentials: "include",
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
      if (data.user_role) {
        userRole.value = data.user_role;
      }
    } else {
      throw new Error(data.message || "Search failed");
    }
  } catch (error) {
    console.error("Error searching payments:", error);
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

// ==================== EXPORT FUNCTIONS ====================

const formatDateForExport = (dateString) => {
  if (!dateString) return "—";
  try {
    const date = new Date(dateString);
    return date.toLocaleDateString("en-PH", {
      year: "numeric",
      month: "short",
      day: "numeric",
    });
  } catch (e) {
    return "—";
  }
};

// This is the MAIN formatting function for PDF (already exists in your code)
const formatAmountForPDF = (amount) => {
  if (!amount) return "PHP 0.00";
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

// IMPROVED PDF EXPORT FUNCTION
// IMPROVED PDF EXPORT FUNCTION WITH SIGNATORIES
const exportToPDF = () => {
  if (!canExport.value) {
    alert("You don't have permission to export data");
    return;
  }

  exportLoading.value = true;

  try {
    // Create PDF document with proper settings
    const doc = new jsPDF({
      orientation: "landscape",
      unit: "mm",
      format: "a4",
      compress: true,
      putOnlyUsedFonts: true,
      hotfix: true,
    });

    const pageWidth = doc.internal.pageSize.width;
    const pageHeight = doc.internal.pageSize.height;
    const margins = {
      left: 15,
      right: 15,
      top: 25,
      bottom: 20,
    };

    // Add header
    doc.setFont("helvetica", "bold");
    doc.setFontSize(16);
    doc.setTextColor(22, 163, 74);
    doc.text("USC MEMBERSHIP SYSTEM", margins.left, 15);

    doc.setFont("helvetica", "normal");
    doc.setFontSize(14);
    doc.setTextColor(0, 0, 0);
    doc.text("Payment Records Report", margins.left, 22);

    // Add metadata
    doc.setFontSize(8);
    doc.setTextColor(100, 100, 100);
    const dateStr = new Date().toLocaleDateString("en-PH", {
      year: "numeric",
      month: "long",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
    doc.text(
      `Generated: ${dateStr} | By: ${userName.value || "Unknown"} (${roleDisplay.value})`,
      pageWidth - margins.right - 80,
      15,
    );

    let startY = 30;

    // Add filters info
    if (searchQuery.value) {
      doc.setFontSize(9);
      doc.setTextColor(22, 163, 74);
      doc.text(`Search filter: "${searchQuery.value}"`, margins.left, startY);
      startY += 5;
    }

    if (showDeleted.value) {
      doc.setFontSize(9);
      doc.setTextColor(220, 38, 38);
      doc.text("Showing deleted records", margins.left, startY);
      startY += 5;
    }

    // Add record count
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text(`Total Records: ${totalItems.value}`, margins.left, startY);
    startY += 8;

    // Prepare table data
    const tableData = searchResults.value.map((item) => [
      item.id.toString(),
      item.reference_number || "—",
      (item.officer_name || "—").substring(0, 25),
      (item.organization || "—").substring(0, 20),
      (item.college_department || "N/A").substring(0, 15),
      formatAmountForPDF(item.amount),
      (item.number_of_students || "0").toString(),
      (item.section || "—").substring(0, 10),
      (item.processed_by || "Unknown").substring(0, 15),
      formatDateForExport(item.date_created),
    ]);

    // Calculate column widths
    const columnWidths = {
      0: 12, // ID
      1: 30, // Reference No.
      2: 40, // Remitter
      3: 35, // Organization
      4: 28, // College/Dept.
      5: 28, // Amount
      6: 15, // Students
      7: 20, // Section
      8: 30, // Processed By
      9: 28, // Date
    };

    // Add table
    autoTable(doc, {
      head: [
        [
          "ID",
          "Reference No.",
          "Remitter",
          "Organization",
          "College/Dept.",
          "Amount",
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
        fontSize: 8,
        cellPadding: 3,
        lineColor: [200, 200, 200],
        lineWidth: 0.1,
        font: "helvetica",
        textColor: [50, 50, 50],
        valign: "middle",
        overflow: "linebreak",
        cellWidth: "wrap",
        minCellHeight: 8,
      },
      headStyles: {
        fillColor: [22, 163, 74],
        textColor: [255, 255, 255],
        fontStyle: "bold",
        fontSize: 8.5,
        halign: "center",
        valign: "middle",
        cellPadding: 4,
        minCellHeight: 10,
      },
      columnStyles: {
        0: { cellWidth: columnWidths[0], halign: "center" },
        1: { cellWidth: columnWidths[1], halign: "left" },
        2: { cellWidth: columnWidths[2], halign: "left" },
        3: { cellWidth: columnWidths[3], halign: "left" },
        4: { cellWidth: columnWidths[4], halign: "left" },
        5: { cellWidth: columnWidths[5], halign: "right" },
        6: { cellWidth: columnWidths[6], halign: "center" },
        7: { cellWidth: columnWidths[7], halign: "left" },
        8: { cellWidth: columnWidths[8], halign: "left" },
        9: { cellWidth: columnWidths[9], halign: "left" },
      },
      alternateRowStyles: {
        fillColor: [249, 250, 251],
      },
      margin: margins,
      tableWidth: "auto",
      tableLineColor: [200, 200, 200],
      tableLineWidth: 0.2,
      didDrawPage: (data) => {
        // Add footer on each page
        doc.setFontSize(7);
        doc.setTextColor(150, 150, 150);

        doc.text(
          `Page ${data.pageNumber} of ${doc.internal.pages.length - 1}`,
          pageWidth / 2,
          pageHeight - 10,
          { align: "center" },
        );

        doc.text(
          "USC Membership System - Official Payment Records",
          pageWidth - margins.right - 50,
          pageHeight - 10,
          { align: "right" },
        );

        doc.text(
          `Generated: ${new Date().toLocaleDateString()}`,
          margins.left,
          pageHeight - 10,
        );
      },
    });

    // ============ SIGNATORIES SECTION ============
    const finalY = doc.lastAutoTable.finalY + 15;

    // Only add signatures if there's enough space, otherwise add a new page
    if (pageHeight - finalY < 60) {
      doc.addPage();
      var sigY = 30;
    } else {
      var sigY = finalY;
    }

    // Signature lines
    doc.setDrawColor(200, 200, 200);
    doc.setLineWidth(0.5);

    // Prepared by (Left)
    const leftX = pageWidth / 3;
    const rightX = (pageWidth / 3) * 2;

    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    doc.text("_____________________", leftX, sigY + 15, { align: "center" });
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text("Prepared by:", leftX, sigY + 20, { align: "center" });
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text("Mr. John Paul Lagumbay", leftX, sigY + 25, { align: "center" });
    doc.setFontSize(7);
    doc.setTextColor(100, 100, 100);
    doc.text("CBA Councilor, Chairperson", leftX, sigY + 29, {
      align: "center",
    });

    // Reviewed by (Right)
    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    doc.text("_____________________", rightX, sigY + 15, { align: "center" });
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text("Reviewed by:", rightX, sigY + 20, { align: "center" });
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text("Ms. Aeshan Mikaela E. Bautista", rightX, sigY + 25, {
      align: "center",
    });
    doc.setFontSize(7);
    doc.setTextColor(100, 100, 100);
    doc.text("Student Regent", rightX, sigY + 29, { align: "center" });

    // Approved by (Center)
    doc.setFontSize(10);
    doc.setTextColor(0, 0, 0);
    doc.text("_____________________", pageWidth / 2, sigY + 50, {
      align: "center",
    });
    doc.setFontSize(8);
    doc.setTextColor(150, 150, 150);
    doc.text("Approved by:", pageWidth / 2, sigY + 55, { align: "center" });
    doc.setFontSize(9);
    doc.setTextColor(0, 0, 0);
    doc.text("Ms. Karen N. Ponce", pageWidth / 2, sigY + 60, {
      align: "center",
    });
    doc.setFontSize(7);
    doc.setTextColor(100, 100, 100);
    doc.text("USC Adviser", pageWidth / 2, sigY + 64, { align: "center" });

    // Generate filename
    const sanitizedQuery = searchQuery.value
      ? searchQuery.value.replace(/[^a-z0-9]/gi, "_").substring(0, 30)
      : "";
    const filename = `USC_Payments_${new Date().toISOString().split("T")[0]}${
      sanitizedQuery ? `_${sanitizedQuery}` : ""
    }${showDeleted.value ? "_with_deleted" : ""}.pdf`;

    doc.save(filename);
  } catch (error) {
    console.error("Error generating PDF:", error);
    alert("Failed to generate PDF. Please try again. Error: " + error.message);
  } finally {
    exportLoading.value = false;
  }
};

const exportToExcel = () => {
  if (!canExport.value) {
    alert("You don't have permission to export data");
    return;
  }

  exportLoading.value = true;

  try {
    const exportData = prepareExportData();

    const ws = XLSX.utils.json_to_sheet(exportData);

    const colWidths = [
      { wch: 8 },
      { wch: 15 },
      { wch: 20 },
      { wch: 20 },
      { wch: 18 },
      { wch: 15 },
      { wch: 10 },
      { wch: 12 },
      { wch: 15 },
      { wch: 15 },
    ];
    ws["!cols"] = colWidths;

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Payment Records");

    const sanitizedQuery = searchQuery.value
      ? searchQuery.value.replace(/[^a-z0-9]/gi, "_")
      : "";
    const filename = `USC-Payments_${new Date().toISOString().split("T")[0]}${
      sanitizedQuery ? `_search-${sanitizedQuery}` : ""
    }${showDeleted.value ? "_with_deleted" : ""}.xlsx`;

    XLSX.writeFile(wb, filename);
  } catch (error) {
    console.error("Error generating Excel:", error);
    alert("Failed to generate Excel file. Please try again.");
  } finally {
    exportLoading.value = false;
  }
};

// Receipt modal functions
const openReceipt = (payment) => {
  closeDropdown();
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

// WATCHERS
watch(
  () => userPermissions.value,
  (newPerms) => {
    console.log("Permissions changed, UI will update:", newPerms);
  },
  { deep: true },
);

// Lifecycle hooks
onMounted(() => {
  fetchUserSession();
  loadRecentPayments();
  document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener("click", handleClickOutside);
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
          <!-- Role Badge -->
          <span v-if="userRole" class="role-badge" :class="userRole">
            <svg
              class="icon"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                v-if="isSuperAdmin"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"
              />
              <path
                v-else-if="isAdmin"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
              />
              <path
                v-else
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
              />
            </svg>
            {{ roleDisplay }}
          </span>

          <!-- SHOW DELETED TOGGLE - Only for SuperAdmin -->
          <div v-if="isSuperAdmin" class="toggle-container">
            <button
              class="toggle-btn"
              :class="{ active: showDeleted }"
              @click="toggleShowDeleted"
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
                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                />
              </svg>
              {{ showDeleted ? "Showing Deleted" : "Show Deleted" }}
            </button>
          </div>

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
              :disabled="exportLoading || totalItems === 0 || !canExport"
              class="export-btn pdf-btn"
              :class="{ 'permission-denied': !canExport }"
              :title="!canExport ? 'You don\'t have permission to export' : ''"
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
              :disabled="exportLoading || totalItems === 0 || !canExport"
              class="export-btn excel-btn"
              :class="{ 'permission-denied': !canExport }"
              :title="!canExport ? 'You don\'t have permission to export' : ''"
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
          d="M12 9v2m0 4h.01m10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"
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
            <span v-if="showDeleted" class="deleted-label"
              >(including deleted)</span
            >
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

            <!-- Rows -->
            <tr
              v-else
              v-for="result in paginatedResults"
              :key="result.id"
              class="data-row"
              :class="{ 'deleted-row': result.deleted_at }"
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
                <div class="action-dropdown">
                  <button
                    class="dropdown-trigger"
                    @click.stop="toggleDropdown(result.id)"
                    :class="{ active: activeDropdown === result.id }"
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
                        d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"
                      />
                    </svg>
                    Actions
                    <svg
                      class="chevron-icon"
                      :class="{ rotated: activeDropdown === result.id }"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke="currentColor"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M19 9l-7 7-7-7"
                      />
                    </svg>
                  </button>

                  <div
                    v-if="activeDropdown === result.id"
                    class="dropdown-menu"
                    @click.stop
                  >
                    <!-- View Button -->
                    <button
                      class="dropdown-item view-item"
                      @click="viewPayment(result)"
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
                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                        />
                        <path
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="1.5"
                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7 -1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                        />
                      </svg>
                      View Details
                    </button>

                    <!-- RESTORE BUTTON -->
                    <button
                      v-if="result.deleted_at && isSuperAdmin"
                      class="dropdown-item restore-item"
                      @click="confirmRestore(result)"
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
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                        />
                      </svg>
                      Restore Record
                    </button>

                    <!-- Update Button -->
                    <button
                      v-if="!result.deleted_at && canUpdate"
                      class="dropdown-item update-item"
                      @click="updatePayment(result)"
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
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                        />
                      </svg>
                      Update Record
                    </button>

                    <!-- Receipt Button -->
                    <button
                      v-if="!result.deleted_at"
                      class="dropdown-item receipt-item"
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
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586 a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        />
                      </svg>
                      View Receipt
                    </button>

                    <!-- Delete Button -->
                    <button
                      v-if="!result.deleted_at && canDelete"
                      class="dropdown-item delete-item"
                      @click="confirmDelete(result)"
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
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                        />
                      </svg>
                      Delete Record
                    </button>
                  </div>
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

    <!-- Delete Confirmation Dialog -->
    <div
      v-if="deleteConfirmDialog"
      class="modal-overlay"
      @click.self="cancelDelete"
    >
      <div class="modal-dialog delete-modal">
        <div class="modal-header">
          <h3>Confirm Delete</h3>
          <button class="close-btn" @click="cancelDelete">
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
          </button>
        </div>

        <div class="modal-body">
          <div class="delete-warning">
            <svg
              class="warning-icon"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
              />
            </svg>
            <p class="warning-text">
              Are you sure you want to delete this payment record?
              <span class="warning-sub"
                >This action can be undone by an administrator.</span
              >
            </p>
          </div>

          <div class="record-details">
            <p>
              <strong>Reference No.:</strong>
              {{ paymentToDelete?.reference_number }}
            </p>
            <p>
              <strong>Remitter:</strong> {{ paymentToDelete?.officer_name }}
            </p>
            <p>
              <strong>Amount:</strong> ₱{{
                Number(paymentToDelete?.amount || 0).toLocaleString("en-PH", {
                  minimumFractionDigits: 2,
                })
              }}
            </p>
          </div>
        </div>

        <div class="modal-footer">
          <button
            class="cancel-btn"
            @click="cancelDelete"
            :disabled="deleteLoading"
          >
            Cancel
          </button>
          <button
            class="delete-confirm-btn"
            @click="softDeletePayment"
            :disabled="deleteLoading"
          >
            <svg v-if="deleteLoading" class="spin icon" viewBox="0 0 24 24">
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
            {{ deleteLoading ? "Deleting..." : "Yes, Delete Record" }}
          </button>
        </div>
      </div>
    </div>

    <!-- RESTORE CONFIRMATION DIALOG -->
    <div
      v-if="showRestoreDialog"
      class="modal-overlay"
      @click.self="cancelRestore"
    >
      <div class="modal-dialog restore-modal">
        <div class="modal-header">
          <h3>Confirm Restore</h3>
          <button class="close-btn" @click="cancelRestore">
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
          </button>
        </div>

        <div class="modal-body">
          <div class="restore-warning">
            <svg
              class="warning-icon"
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
            <p class="warning-text">
              Are you sure you want to restore this payment record?
              <span class="warning-sub"
                >This will make it visible again in reports and
                statistics.</span
              >
            </p>
          </div>

          <div class="record-details">
            <p>
              <strong>Reference No.:</strong>
              {{ paymentToRestore?.reference_number }}
            </p>
            <p>
              <strong>Remitter:</strong> {{ paymentToRestore?.officer_name }}
            </p>
            <p>
              <strong>Amount:</strong> ₱{{
                Number(paymentToRestore?.amount || 0).toLocaleString("en-PH", {
                  minimumFractionDigits: 2,
                })
              }}
            </p>
            <p v-if="paymentToRestore?.deleted_at">
              <strong>Deleted on:</strong>
              {{
                new Date(paymentToRestore.deleted_at).toLocaleDateString(
                  "en-PH",
                  {
                    year: "numeric",
                    month: "long",
                    day: "numeric",
                    hour: "2-digit",
                    minute: "2-digit",
                  },
                )
              }}
            </p>
          </div>
        </div>

        <div class="modal-footer">
          <button
            class="cancel-btn"
            @click="cancelRestore"
            :disabled="restoreLoading"
          >
            Cancel
          </button>
          <button
            class="restore-confirm-btn"
            @click="restorePayment"
            :disabled="restoreLoading"
          >
            <svg v-if="restoreLoading" class="spin icon" viewBox="0 0 24 24">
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
            {{ restoreLoading ? "Restoring..." : "Yes, Restore Record" }}
          </button>
        </div>
      </div>
    </div>

    <!-- View Modal -->
    <ViewPaymentModal
      :show="showViewModal"
      :payment-data="selectedViewPayment"
      @close="closeViewModal"
      @print="openReceipt"
    />

    <!-- Update Modal -->
    <UpdatePaymentModal
      :show="showUpdateModal"
      :payment-data="selectedUpdatePayment"
      @close="closeUpdateModal"
      @update-success="loadRecentPayments"
    />

    <!-- Receipt Modal -->
    <ReceiptModal
      :show="showReceiptModal"
      :payment-data="selectedPayment"
      @close="closeReceipt"
      @print="printReceipt"
    />
  </div>
</template>

<style>
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap");

/* SIGURADUHIN NA MAY ROOT VARIABLES ITO */
:root {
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

.payments-wrapper {
  font-family: var(--font-body);
  color: var(--text-primary);
  background: var(--surface-2);
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 4px 0;
  min-height: 100%;
  box-sizing: border-box;
}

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
  flex-wrap: wrap;
}

.role-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 10px;
  font-size: 11px;
  font-weight: 600;
  border-radius: 20px;
  letter-spacing: 0.3px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.role-badge.superadmin {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.role-badge.admin {
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
  color: white;
}

.role-badge.finance {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: white;
}

.role-badge .icon {
  width: 12px;
  height: 12px;
}

.toggle-container {
  margin-right: 8px;
}

.toggle-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  color: #4b5563;
  cursor: pointer;
  transition: all 0.2s;
}

.toggle-btn:hover {
  background: #f3f4f6;
  border-color: #9ca3af;
}

.toggle-btn.active {
  background: #dc2626;
  border-color: #b91c1c;
  color: white;
}

.toggle-btn.active:hover {
  background: #b91c1c;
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
  color: #ffffff;
  background: #dc2626;
  border-color: #fecaca;
}
.pdf-btn:hover:not(:disabled) {
  background: #fc000046;
  border-color: #fca5a5;
  color: #dc2626;
}

.excel-btn {
  color: #ffffff;
  background: #16a34a;
  border-color: #dcfce7;
}
.excel-btn:hover:not(:disabled) {
  background: #dcfce7;
  border-color: #86efac;
  color: #16a34a;
}

.permission-denied {
  opacity: 0.5;
  cursor: not-allowed !important;
  pointer-events: none;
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

.deleted-label {
  font-size: 11px;
  color: #dc2626;
  font-weight: 500;
  margin-left: 5px;
  background: #fee2e2;
  padding: 2px 6px;
  border-radius: 4px;
}

.table-divider {
  height: 1px;
  background: var(--border-light);
}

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

.deleted-row {
  background: #fff5f5;
  opacity: 0.8;
}

.deleted-row:hover {
  background: #fee2e2 !important;
}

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

.status-badge {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
}

.status-badge.active {
  background: #dcfce7;
  color: #166534;
}

.status-badge.deleted {
  background: #fee2e2;
  color: #991b1b;
}

/* Dropdown Styles */
.action-dropdown {
  position: relative;
  display: inline-block;
}

.dropdown-trigger {
  display: inline-flex;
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
  min-width: 90px;
  justify-content: center;
}

.dropdown-trigger:hover {
  background: var(--green-50);
  border-color: var(--green-600);
  color: var(--green-700);
}

.dropdown-trigger.active {
  background: var(--green-600);
  border-color: var(--green-600);
  color: white;
}

.dropdown-trigger .chevron-icon {
  width: 14px;
  height: 14px;
  transition: transform 0.2s ease;
}

.dropdown-trigger .chevron-icon.rotated {
  transform: rotate(180deg);
}

.dropdown-menu {
  position: absolute;
  top: calc(100% + 4px);
  right: 0;
  min-width: 180px;
  background: white;
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  z-index: 100;
  overflow: hidden;
  animation: dropdownFade 0.2s ease;
}

.dropdown-item {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  padding: 10px 16px;
  font-family: var(--font-body);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
  background: white;
  border: none;
  border-bottom: 1px solid var(--border-light);
  cursor: pointer;
  transition: all 0.15s ease;
  text-align: left;
}

.dropdown-item:last-child {
  border-bottom: none;
}

.dropdown-item .icon {
  width: 16px;
  height: 16px;
}

/* Dropdown item hover states */
.dropdown-item.view-item:hover {
  background: #f3f4f6;
  color: #4b5563;
}

.dropdown-item.update-item:hover {
  background: #eff6ff;
  color: #2563eb;
}

.dropdown-item.receipt-item:hover {
  background: var(--green-50);
  color: var(--green-700);
}

.dropdown-item.delete-item:hover {
  background: #fef2f2;
  color: #dc2626;
}

.dropdown-item.restore-item:hover {
  background: #fffbeb;
  color: #f59e0b;
}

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

.spin {
  animation: rotate 0.75s linear infinite;
}
.track {
  opacity: 0.15;
}
.fill {
  opacity: 0.8;
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  backdrop-filter: blur(4px);
  animation: fadeIn 0.2s ease;
}

.modal-dialog {
  background: white;
  border-radius: 16px;
  width: 90%;
  max-width: 450px;
  box-shadow:
    0 20px 25px -5px rgba(0, 0, 0, 0.1),
    0 10px 10px -5px rgba(0, 0, 0, 0.04);
  animation: slideUp 0.3s ease;
  overflow: hidden;
}

.delete-modal .modal-header,
.restore-modal .modal-header {
  padding: 20px 24px;
  border-bottom: 1px solid #fecaca;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.delete-modal .modal-header {
  background: #fef2f2;
}
.restore-modal .modal-header {
  background: #fffbeb;
  border-bottom: 1px solid #fcd34d;
}

.delete-modal .modal-header h3 {
  color: #991b1b;
}
.restore-modal .modal-header h3 {
  color: #b45309;
}

.modal-header h3 {
  font-size: 18px;
  font-weight: 600;
  margin: 0;
}

.close-btn {
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
}
.delete-modal .close-btn {
  color: #991b1b;
}
.restore-modal .close-btn {
  color: #b45309;
}
.close-btn:hover {
  background: rgba(0, 0, 0, 0.05);
}

.modal-body {
  padding: 24px;
}

.delete-warning,
.restore-warning {
  display: flex;
  gap: 12px;
  margin-bottom: 20px;
}

.warning-icon {
  width: 24px;
  height: 24px;
  flex-shrink: 0;
}
.delete-warning .warning-icon {
  color: #dc2626;
}
.restore-warning .warning-icon {
  color: #f59e0b;
}

.warning-text {
  font-size: 14px;
  color: #1f2937;
  margin: 0;
}

.warning-sub {
  display: block;
  font-size: 12px;
  color: #6b7280;
  margin-top: 4px;
}

.record-details {
  background: #f9fafb;
  padding: 16px;
  border-radius: 8px;
  font-size: 13px;
}

.record-details p {
  margin: 6px 0;
  color: #374151;
}

.record-details strong {
  color: #111827;
  min-width: 100px;
  display: inline-block;
}

.modal-footer {
  padding: 16px 24px;
  background: #f9fafb;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.cancel-btn {
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 500;
  color: #374151;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.cancel-btn:hover:not(:disabled) {
  background: #f3f4f6;
  border-color: #9ca3af;
}

.delete-confirm-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 500;
  color: white;
  background: #dc2626;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.delete-confirm-btn:hover:not(:disabled) {
  background: #b91c1c;
}
.delete-confirm-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.restore-confirm-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 500;
  color: white;
  background: #f59e0b;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.restore-confirm-btn:hover:not(:disabled) {
  background: #d97706;
}
.restore-confirm-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Animations */
@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes dropdownFade {
  from {
    opacity: 0;
    transform: translateY(-8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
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

/* Responsive */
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

  .header-actions {
    flex-wrap: wrap;
  }

  .toggle-container {
    width: 100%;
    margin-right: 0;
    margin-bottom: 8px;
  }

  .toggle-btn {
    width: 100%;
    justify-content: center;
  }

  /* Mobile dropdown */
  .dropdown-menu {
    position: fixed;
    top: auto;
    bottom: 0;
    left: 0;
    right: 0;
    width: 100%;
    max-width: 100%;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
    animation: slideUp 0.3s ease;
  }

  .dropdown-item {
    padding: 14px 20px;
    font-size: 14px;
  }

  .dropdown-trigger {
    min-width: 100%;
  }
}
</style>
