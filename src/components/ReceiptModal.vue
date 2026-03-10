<script setup>
import { defineProps, defineEmits, computed, ref } from "vue";
import html2canvas from "html2canvas";

const props = defineProps({
  show: { type: Boolean, default: false },
  paymentData: { type: Object, default: () => ({}) },
});

const emit = defineEmits(["close", "download"]);

const receiptContent = ref(null);
const isDownloading = ref(false);

const formatDate = (dateString) => {
  if (!dateString) return "—";
  return new Date(dateString).toLocaleDateString("en-PH", {
    year: "numeric",
    month: "long",
    day: "numeric",
  });
};

const formatTime = (dateString) => {
  if (!dateString) return "—";
  return new Date(dateString).toLocaleTimeString("en-PH", {
    hour: "2-digit",
    minute: "2-digit",
  });
};

const formatAmount = (amount) => {
  return new Intl.NumberFormat("en-PH", {
    style: "currency",
    currency: "PHP",
    minimumFractionDigits: 2,
  }).format(amount || 0);
};

const receiptNumber = computed(
  () => props.paymentData?.reference_number || "N/A",
);

const closeModal = () => emit("close");

const downloadAsPNG = async () => {
  if (!receiptContent.value) return;

  isDownloading.value = true;
  emit("download", props.paymentData);

  try {
    // Store original title
    const originalTitle = document.title;
    document.title = `Receipt-${receiptNumber.value}`;

    // Temporarily remove max-height and overflow to capture full content
    const modalBody = receiptContent.value;
    const originalMaxHeight = modalBody.style.maxHeight;
    const originalOverflow = modalBody.style.overflow;

    modalBody.style.maxHeight = "none";
    modalBody.style.overflow = "visible";

    // Capture the receipt content with full height
    const canvas = await html2canvas(modalBody, {
      scale: 2, // Higher quality
      backgroundColor: "#ffffff",
      allowTaint: false,
      useCORS: true,
      logging: false,
      windowWidth: modalBody.scrollWidth,
      height: modalBody.scrollHeight, // Capture full height
    });

    // Restore original styles
    modalBody.style.maxHeight = originalMaxHeight;
    modalBody.style.overflow = originalOverflow;

    // Create download link
    const link = document.createElement("a");
    link.download = `USC-Receipt-${receiptNumber.value}.png`;
    link.href = canvas.toDataURL("image/png");
    link.click();

    // Restore title
    document.title = originalTitle;
  } catch (error) {
    console.error("Error generating PNG:", error);
    alert("Failed to download receipt. Please try again.");
  } finally {
    isDownloading.value = false;
  }
};

const onBackdropClick = (e) => {
  if (e.target === e.currentTarget) closeModal();
};

// Function to convert number to words
const numberToWords = (num) => {
  if (!num) return "Zero";

  const ones = [
    "",
    "One",
    "Two",
    "Three",
    "Four",
    "Five",
    "Six",
    "Seven",
    "Eight",
    "Nine",
  ];
  const tens = [
    "",
    "",
    "Twenty",
    "Thirty",
    "Forty",
    "Fifty",
    "Sixty",
    "Seventy",
    "Eighty",
    "Ninety",
  ];
  const teens = [
    "Ten",
    "Eleven",
    "Twelve",
    "Thirteen",
    "Fourteen",
    "Fifteen",
    "Sixteen",
    "Seventeen",
    "Eighteen",
    "Nineteen",
  ];
  const thousands = ["", "Thousand", "Million", "Billion"];

  const convert = (n) => {
    if (n === 0) return "";
    if (n < 10) return ones[n];
    if (n < 20) return teens[n - 10];
    if (n < 100)
      return tens[Math.floor(n / 10)] + (n % 10 ? " " + ones[n % 10] : "");
    if (n < 1000)
      return (
        ones[Math.floor(n / 100)] +
        " Hundred" +
        (n % 100 ? " " + convert(n % 100) : "")
      );
    return "";
  };

  const convertLarge = (n) => {
    if (n === 0) return "";
    let result = "";
    let groupIndex = 0;
    while (n > 0) {
      const group = n % 1000;
      if (group !== 0) {
        const groupWords = convert(group);
        const suffix = thousands[groupIndex] ? " " + thousands[groupIndex] : "";
        result = groupWords + suffix + (result ? " " + result : "");
      }
      n = Math.floor(n / 1000);
      groupIndex++;
    }
    return result;
  };

  const rounded = Math.round(num * 100) / 100;
  const pesos = Math.floor(rounded);
  const centavos = Math.round((rounded - pesos) * 100);

  let result = convertLarge(pesos) + " Peso" + (pesos !== 1 ? "s" : "");
  if (centavos > 0) {
    result +=
      " and " + convert(centavos) + " Centavo" + (centavos !== 1 ? "s" : "");
  }
  return result;
};
</script>

<template>
  <Teleport to="body">
    <Transition name="modal-fade">
      <div
        v-if="show"
        class="backdrop"
        @click="onBackdropClick"
        role="dialog"
        aria-modal="true"
        :aria-label="`Receipt for ${receiptNumber}`"
      >
        <div class="modal">
          <!-- Header -->
          <div class="modal-head">
            <div class="head-left">
              <div class="head-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                  />
                </svg>
              </div>
              <div>
                <p class="head-eyebrow">USC MEMBERSHIP SYSTEM</p>
                <h3 class="head-title">Official Receipt</h3>
              </div>
            </div>
            <div class="head-right">
              <span class="ref-chip">{{ receiptNumber }}</span>
              <button class="close-btn" @click="closeModal" aria-label="Close">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M6 18L18 6M6 6l12 12"
                  />
                </svg>
              </button>
            </div>
          </div>

          <!-- Body - This is what will be captured for PNG -->
          <div class="modal-body" ref="receiptContent" id="receipt-content">
            <!-- Org Header -->
            <div class="org-header">
              <div class="org-logo">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"
                  />
                </svg>
              </div>
              <div class="org-text">
                <h2 class="org-name">University Student Council</h2>
                <p class="org-sub">USC Finance Committee</p>
                <p class="org-addr">
                  University Rd, Poblacion, Muntinlupa City, Metro Manila,
                  Philippines
                </p>
              </div>
            </div>

            <div class="rule"></div>

            <!-- Transaction Meta -->
            <div class="meta-grid">
              <div class="meta-item">
                <span class="meta-label">Receipt No.</span>
                <span class="meta-value mono green">{{
                  paymentData.reference_number || "—"
                }}</span>
              </div>
              <div class="meta-item">
                <span class="meta-label">Date Issued</span>
                <span class="meta-value">{{
                  formatDate(paymentData.date_created)
                }}</span>
              </div>
              <div class="meta-item">
                <span class="meta-label">Time</span>
                <span class="meta-value">{{
                  formatTime(paymentData.date_created)
                }}</span>
              </div>
              <div class="meta-item">
                <span class="meta-label">Processed By</span>
                <span class="meta-value">{{
                  paymentData.processed_by || "Unknown"
                }}</span>
              </div>
            </div>

            <div class="rule"></div>

            <!-- Payer Information -->
            <div class="section">
              <h4 class="section-title">
                <span class="section-dot"></span>
                Payer Information
              </h4>
              <div class="payer-grid">
                <div class="payer-item">
                  <span class="payer-label">Full Name</span>
                  <span class="payer-value">{{
                    paymentData.officer_name || "—"
                  }}</span>
                </div>
                <div class="payer-item">
                  <span class="payer-label">Organization</span>
                  <span class="payer-value">{{
                    paymentData.organization || "—"
                  }}</span>
                </div>
                <div class="payer-item">
                  <span class="payer-label">College / Department</span>
                  <span class="payer-value">{{
                    paymentData.college_department || "N/A"
                  }}</span>
                </div>
                <div class="payer-item">
                  <span class="payer-label">Section</span>
                  <span class="payer-value">{{
                    paymentData.section || "—"
                  }}</span>
                </div>
              </div>
            </div>

            <div class="rule"></div>

            <!-- Payment Table -->
            <div class="section">
              <h4 class="section-title">
                <span class="section-dot"></span>
                Payment Breakdown
              </h4>
              <table class="breakdown-table">
                <thead>
                  <tr>
                    <th>Description</th>
                    <th class="center">No. of Students</th>
                    <th class="right">Amount</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>USC Membership Fee</td>
                    <td class="center">
                      {{ paymentData.number_of_students || "0" }}
                    </td>
                    <td class="right mono">
                      {{ formatAmount(paymentData.amount) }}
                    </td>
                  </tr>
                  <tr v-if="paymentData.other_fees">
                    <td>Other Fees</td>
                    <td class="center">—</td>
                    <td class="right mono">
                      {{ formatAmount(paymentData.other_fees) }}
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="2" class="total-label">Total Amount Due</td>
                    <td class="total-amt mono">
                      {{ formatAmount(paymentData.amount) }}
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- Amount in Words -->
            <div class="words-box" v-if="paymentData.amount">
              <span class="words-label">Amount in Words:</span>
              <span class="words-val"
                >{{ numberToWords(paymentData.amount) }} Only</span
              >
            </div>

            <!-- Footer Note -->
            <div class="receipt-foot">
              <div class="foot-line"></div>
              <p class="foot-note">
                This receipt is system-generated and valid without signature.
              </p>
              <p class="foot-thanks">Thank you for your payment.</p>
            </div>
          </div>

          <!-- Footer Actions -->
          <div class="modal-foot">
            <button class="btn btn-ghost" @click="closeModal">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                />
              </svg>
              Close
            </button>
            <button
              class="btn btn-primary"
              @click="downloadAsPNG"
              :disabled="isDownloading"
            >
              <svg
                v-if="isDownloading"
                class="spin"
                viewBox="0 0 24 24"
                fill="none"
              >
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
              <svg v-else fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 8l-4-4-4 4m4-4v12"
                />
              </svg>
              {{ isDownloading ? "Generating..." : "Download PNG" }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap");

/* ─── Transitions ────────────────────────────────────────── */
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.2s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

/* ─── Backdrop ───────────────────────────────────────────── */
.backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.35);
  backdrop-filter: blur(3px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
  font-family: "Inter", sans-serif;
}

/* ─── Modal ──────────────────────────────────────────────── */
.modal {
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  box-shadow:
    0 20px 60px rgba(0, 0, 0, 0.12),
    0 4px 16px rgba(0, 0, 0, 0.06);
  width: 100%;
  max-width: 580px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  animation: slide-up 0.22s ease;
  overflow: hidden;
}

@keyframes slide-up {
  from {
    transform: translateY(16px);
    opacity: 0;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}

/* ─── Modal Header ───────────────────────────────────────── */
.modal-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  border-bottom: 1px solid #f3f4f6;
  background: #fafafa;
  border-radius: 12px 12px 0 0;
  flex-shrink: 0;
}

.head-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.head-icon {
  width: 36px;
  height: 36px;
  background: #f0fdf4;
  border: 1px solid #dcfce7;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.head-icon svg {
  width: 18px;
  height: 18px;
  color: #16a34a;
}

.head-eyebrow {
  font-size: 9.5px;
  font-weight: 600;
  letter-spacing: 0.1em;
  color: #9ca3af;
  text-transform: uppercase;
  margin: 0 0 2px;
}

.head-title {
  font-size: 15px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.head-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.ref-chip {
  font-family: "DM Mono", monospace;
  font-size: 11px;
  font-weight: 500;
  color: #15803d;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  padding: 3px 9px;
  border-radius: 4px;
  letter-spacing: 0.03em;
}

.close-btn {
  background: transparent;
  border: none;
  color: #9ca3af;
  cursor: pointer;
  padding: 5px;
  display: flex;
  align-items: center;
  border-radius: 6px;
  transition: all 0.15s;
}
.close-btn:hover {
  color: #374151;
  background: #f3f4f6;
}
.close-btn svg {
  width: 17px;
  height: 17px;
}

/* ─── Modal Body ─────────────────────────────────────────── */
.modal-body {
  padding: 24px 28px;
  overflow-y: auto;
  flex: 1;
  max-height: calc(90vh - 130px); /* Adjust based on header + footer height */
}

/* ─── Org Header ─────────────────────────────────────────── */
.org-header {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
}

.org-logo {
  width: 48px;
  height: 48px;
  background: #16a34a;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.org-logo svg {
  width: 24px;
  height: 24px;
  color: #ffffff;
}

.org-name {
  font-size: 16px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 2px;
  letter-spacing: -0.01em;
}

.org-sub {
  font-size: 12px;
  font-weight: 500;
  color: #16a34a;
  margin: 0 0 2px;
}

.org-addr {
  font-size: 11.5px;
  color: #9ca3af;
  margin: 0;
}

/* ─── Rule ───────────────────────────────────────────────── */
.rule {
  height: 1px;
  background: #f3f4f6;
  margin: 20px 0;
}

/* ─── Meta Grid ──────────────────────────────────────────── */
.meta-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}

.meta-item {
  padding: 12px 16px;
  display: flex;
  flex-direction: column;
  gap: 3px;
  background: #ffffff;
  border-right: 1px solid #f3f4f6;
  border-bottom: 1px solid #f3f4f6;
}
.meta-item:nth-child(even) {
  border-right: none;
}
.meta-item:nth-last-child(-n + 2) {
  border-bottom: none;
}

.meta-label {
  font-size: 10px;
  font-weight: 600;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.meta-value {
  font-size: 13px;
  font-weight: 500;
  color: #111827;
}
.meta-value.mono {
  font-family: "DM Mono", monospace;
  font-size: 12.5px;
}
.meta-value.green {
  color: #15803d;
}

/* ─── Section ────────────────────────────────────────────── */
.section {
  margin-bottom: 4px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  margin: 0 0 14px;
}

.section-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #16a34a;
  flex-shrink: 0;
}

/* ─── Payer Grid ─────────────────────────────────────────── */
.payer-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  background: #fafafa;
  border: 1px solid #f3f4f6;
  border-radius: 8px;
  padding: 16px;
}

.payer-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.payer-label {
  font-size: 10px;
  font-weight: 600;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.payer-value {
  font-size: 13px;
  font-weight: 500;
  color: #111827;
}

/* ─── Breakdown Table ────────────────────────────────────── */
.breakdown-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}

.breakdown-table thead tr {
  background: #f9fafb;
}

.breakdown-table th {
  padding: 10px 14px;
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  text-align: left;
  border-bottom: 1px solid #e5e7eb;
}

.breakdown-table td {
  padding: 12px 14px;
  color: #374151;
  border-bottom: 1px solid #f3f4f6;
}

.breakdown-table tbody tr:last-child td {
  border-bottom: none;
}

.breakdown-table .center {
  text-align: center;
}
.breakdown-table .right {
  text-align: right;
}
.breakdown-table .mono {
  font-family: "DM Mono", monospace;
  font-size: 12.5px;
}

.breakdown-table tfoot tr {
  background: #f9fafb;
}

.breakdown-table .total-label {
  text-align: right;
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  border-top: 1px solid #e5e7eb;
}

.breakdown-table .total-amt {
  text-align: right;
  font-family: "DM Mono", monospace;
  font-size: 14px;
  font-weight: 600;
  color: #15803d;
  border-top: 1px solid #e5e7eb;
}

/* ─── Words Box ──────────────────────────────────────────── */
.words-box {
  margin-top: 16px;
  padding: 12px 16px;
  background: #f0fdf4;
  border: 1px solid #dcfce7;
  border-radius: 6px;
  font-size: 12.5px;
  line-height: 1.5;
}

.words-label {
  font-weight: 600;
  color: #15803d;
  margin-right: 6px;
}

.words-val {
  color: #374151;
  font-style: italic;
}

/* ─── Receipt Footer ─────────────────────────────────────── */
.receipt-foot {
  margin-top: 24px;
  text-align: center;
}

.foot-line {
  height: 1px;
  background: repeating-linear-gradient(
    90deg,
    #d1d5db 0px,
    #d1d5db 6px,
    transparent 6px,
    transparent 12px
  );
  margin-bottom: 14px;
}

.foot-note {
  font-size: 11px;
  color: #9ca3af;
  margin: 0 0 4px;
}

.foot-thanks {
  font-size: 12px;
  font-weight: 600;
  color: #16a34a;
  margin: 0;
}

/* ─── Modal Footer ───────────────────────────────────────── */
.modal-foot {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 14px 20px;
  border-top: 1px solid #f3f4f6;
  background: #fafafa;
  border-radius: 0 0 12px 12px;
  flex-shrink: 0;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  font-family: "Inter", sans-serif;
  font-size: 13px;
  font-weight: 500;
  border-radius: 6px;
  border: 1px solid transparent;
  cursor: pointer;
  transition: all 0.15s;
}
.btn svg {
  width: 15px;
  height: 15px;
}
.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-primary {
  background: #16a34a;
  color: #ffffff;
  border-color: #15803d;
}
.btn-primary:hover:not(:disabled) {
  background: #15803d;
}

.btn-ghost {
  background: #ffffff;
  color: #374151;
  border-color: #e5e7eb;
}
.btn-ghost:hover:not(:disabled) {
  background: #f9fafb;
  border-color: #d1d5db;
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

@keyframes rotate {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
