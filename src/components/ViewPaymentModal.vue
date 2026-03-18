<!-- src/components/ViewPaymentModal.vue -->
<script setup>
import { library } from "@fortawesome/fontawesome-svg-core";
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import {
  faTimes,
  faUser,
  faBuilding,
  faUniversity,
  faMoneyBill,
  faUsers,
  faLayerGroup,
  faCalendarAlt,
  faPrint,
  faIdCard,
  faCoins,
} from "@fortawesome/free-solid-svg-icons";

// Add icons to library
library.add(
  faTimes,
  faUser,
  faBuilding,
  faUniversity,
  faMoneyBill,
  faUsers,
  faLayerGroup,
  faCalendarAlt,
  faPrint,
  faIdCard,
  faCoins,
);

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  paymentData: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(["close", "print"]);

const closeModal = () => {
  emit("close");
};

const printReceipt = () => {
  emit("print", props.paymentData);
  closeModal();
};

// Format currency
const formatAmount = (amount) => {
  if (!amount) return "₱0.00";
  return `₱${Number(amount).toLocaleString("en-PH", { minimumFractionDigits: 2 })}`;
};

// Format date
const formatDate = (dateString) => {
  if (!dateString) return "—";
  return new Date(dateString).toLocaleDateString("en-PH", {
    year: "numeric",
    month: "long",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
};
</script>

<template>
  <div v-if="show" class="modal-overlay" @click.self="closeModal">
    <div class="modal-container">
      <!-- Header -->
      <div class="modal-header">
        <div class="header-left">
          <span class="header-badge">Payment Details</span>
          <h2 class="header-title">Transaction Information</h2>
        </div>
        <button @click="closeModal" class="close-btn">
          <font-awesome-icon :icon="['fas', 'times']" size="lg" />
        </button>
      </div>

      <!-- Body -->
      <div class="modal-body" v-if="paymentData">
        <!-- Reference Card -->
        <div class="reference-card">
          <font-awesome-icon
            :icon="['fas', 'id-card']"
            size="2x"
            class="ref-icon"
          />
          <span class="ref-label">Reference Number</span>
          <div class="ref-number">{{ paymentData.reference_number }}</div>
        </div>

        <!-- Details Grid -->
        <div class="details-grid">
          <!-- Remitter -->
          <div class="detail-card">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'user']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Remitter / Officer</span>
              <span class="detail-value">{{
                paymentData.officer_name || "—"
              }}</span>
            </div>
          </div>

          <!-- Organization -->
          <div class="detail-card">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'building']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Organization</span>
              <span class="detail-value">{{
                paymentData.organization || "—"
              }}</span>
            </div>
          </div>

          <!-- College/Department -->
          <div class="detail-card">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'university']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">College/Department</span>
              <span class="detail-value">
                <span class="badge badge-purple">{{
                  paymentData.college_department || "N/A"
                }}</span>
              </span>
            </div>
          </div>

          <!-- Amount -->
          <div class="detail-card highlight">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'money-bill']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Amount Paid</span>
              <span class="detail-value amount">{{
                formatAmount(paymentData.amount)
              }}</span>
            </div>
          </div>

          <!-- Students -->
          <div class="detail-card">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'users']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Number of Students</span>
              <span class="detail-value">{{
                paymentData.number_of_students || "0"
              }}</span>
            </div>
          </div>

          <!-- Section -->
          <div class="detail-card">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'layer-group']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Section</span>
              <span class="detail-value">
                <span class="badge badge-blue">{{
                  paymentData.section || "—"
                }}</span>
              </span>
            </div>
          </div>

          <!-- Processed By -->
          <div class="detail-card">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'user']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Processed By</span>
              <span class="detail-value">{{
                paymentData.processed_by || "Unknown"
              }}</span>
            </div>
          </div>

          <!-- Date -->
          <div class="detail-card full-width">
            <div class="detail-icon">
              <font-awesome-icon :icon="['fas', 'calendar-alt']" />
            </div>
            <div class="detail-content">
              <span class="detail-label">Date Created</span>
              <span class="detail-value">{{
                formatDate(paymentData.date_created)
              }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="modal-footer">
        <button @click="closeModal" class="btn btn-secondary">
          <font-awesome-icon :icon="['fas', 'times']" />
          Close
        </button>
        <button @click="printReceipt" class="btn btn-primary">
          <font-awesome-icon :icon="['fas', 'print']" />
          View Receipt
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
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

.modal-container {
  background: white;
  border-radius: 20px;
  width: 90%;
  max-width: 650px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  animation: slideUp 0.3s ease;
}

/* Header */
.modal-header {
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: linear-gradient(to right, #f8fafc, #ffffff);
  position: sticky;
  top: 0;
  z-index: 10;
}

.header-left {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.header-badge {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.05em;
  color: #16a34a;
  text-transform: uppercase;
}

.header-title {
  font-size: 18px;
  font-weight: 600;
  color: #0f172a;
  margin: 0;
}

.close-btn {
  background: none;
  border: none;
  cursor: pointer;
  color: #94a3b8;
  padding: 8px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}
.close-btn:hover {
  background: #f1f5f9;
  color: #475569;
}

/* Body */
.modal-body {
  padding: 24px;
}

/* Reference Card */
.reference-card {
  background: linear-gradient(135deg, #f0fdf4, #f8fafc);
  border: 1px solid #dcfce7;
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}

.ref-icon {
  color: #16a34a;
  margin-bottom: 4px;
}

.ref-label {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.05em;
  color: #16a34a;
  text-transform: uppercase;
  display: block;
}

.ref-number {
  font-family: "DM Mono", monospace;
  font-size: 24px;
  font-weight: 600;
  color: #15803d;
  letter-spacing: 0.5px;
}

/* Details Grid */
.details-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

.detail-card {
  display: flex;
  gap: 12px;
  padding: 16px;
  background: #f8fafc;
  border-radius: 14px;
  border: 1px solid #f1f5f9;
  transition: all 0.2s ease;
}

.detail-card:hover {
  background: #ffffff;
  border-color: #e2e8f0;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.detail-card.highlight {
  background: #f0fdf4;
  border-color: #dcfce7;
}

.detail-card.full-width {
  grid-column: span 2;
}

.detail-icon {
  color: #94a3b8;
  flex-shrink: 0;
  font-size: 1.2rem;
}

.detail-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.detail-label {
  font-size: 11px;
  font-weight: 500;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.detail-value {
  font-size: 14px;
  font-weight: 500;
  color: #0f172a;
  word-break: break-word;
}

.detail-value.amount {
  color: #16a34a;
  font-size: 16px;
  font-weight: 600;
}

/* Badges */
.badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 500;
}

.badge-purple {
  background: #f3e8ff;
  color: #9333ea;
}

.badge-blue {
  background: #dbeafe;
  color: #2563eb;
}

/* Footer */
.modal-footer {
  padding: 16px 24px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  background: #f8fafc;
  position: sticky;
  bottom: 0;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
  border: none;
}

.btn-secondary {
  background: white;
  border: 1px solid #e2e8f0;
  color: #475569;
}
.btn-secondary:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.btn-primary {
  background: #16a34a;
  color: white;
}
.btn-primary:hover {
  background: #15803d;
  transform: translateY(-1px);
  box-shadow: 0 4px 6px -1px rgba(22, 163, 74, 0.2);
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

/* Responsive */
@media (max-width: 640px) {
  .details-grid {
    grid-template-columns: 1fr;
  }

  .detail-card.full-width {
    grid-column: span 1;
  }

  .modal-footer {
    flex-direction: column-reverse;
  }

  .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
