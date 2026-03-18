<!-- UpdatePaymentModal.vue -->
<script setup>
import { ref, watch } from "vue";

const props = defineProps({
  show: Boolean,
  paymentData: Object,
});

const emit = defineEmits(["close", "update-success"]);

const formData = ref({
  id: null,
  officer_name: "",
  organization: "",
  college_department: "",
  amount: 0,
  number_of_students: 0,
  section: "",
  reference_number: "",
});

const loading = ref(false);
const error = ref("");

// Watch for changes in paymentData
watch(
  () => props.paymentData,
  (newData) => {
    if (newData) {
      console.log("Setting form data:", newData);
      formData.value = { ...newData };
    }
  },
  { immediate: true, deep: true },
);

// Also watch for show prop to reset form when modal opens
watch(
  () => props.show,
  (newVal) => {
    if (newVal && props.paymentData) {
      formData.value = { ...props.paymentData };
      error.value = "";
    }
  },
);

const closeModal = () => {
  if (!loading.value) {
    emit("close");
  }
};

const updatePayment = async () => {
  // Validate required fields
  if (
    !formData.value.officer_name ||
    !formData.value.organization ||
    !formData.value.amount ||
    !formData.value.number_of_students
  ) {
    error.value = "Please fill in all required fields";
    return;
  }

  loading.value = true;
  error.value = "";

  try {
    console.log("Updating payment with data:", formData.value);

    const response = await fetch(
      "http://localhost/usc-membership/backend/update_payment.php",
      {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(formData.value),
      },
    );

    // Get the response text first
    const responseText = await response.text();
    console.log("Raw response:", responseText.substring(0, 500)); // Log first 500 chars

    // Try to parse as JSON
    try {
      const data = JSON.parse(responseText);
      console.log("Parsed response:", data);

      if (data.success) {
        alert("✅ Payment record updated successfully!");
        emit("update-success");
        closeModal();
      } else {
        error.value = data.message || "Failed to update record";
      }
    } catch (parseError) {
      console.error("JSON Parse Error:", parseError);
      console.error("Response was not JSON:", responseText.substring(0, 200));

      // Check if it's a PHP error
      if (responseText.includes("<b>") || responseText.includes("<br />")) {
        error.value = "Server returned PHP error. Check the backend file.";
      } else {
        error.value =
          "Invalid response from server. Check console for details.";
      }
    }
  } catch (err) {
    console.error("Error updating payment:", err);
    error.value = err.message;
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div v-if="show" class="modal-overlay" @click.self="closeModal">
    <div class="modal-dialog update-modal">
      <div class="modal-header">
        <h3>Update Payment Record</h3>
        <button class="close-btn" @click="closeModal" :disabled="loading">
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
        <div v-if="error" class="error-message">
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
              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
            />
          </svg>
          <span>{{ error }}</span>
        </div>

        <form @submit.prevent="updatePayment" class="update-form">
          <div class="form-group">
            <label>Reference Number</label>
            <input
              v-model="formData.reference_number"
              type="text"
              class="form-input"
              readonly
              disabled
            />
            <small class="field-note">Reference number cannot be changed</small>
          </div>

          <div class="form-group">
            <label>Remitter Name <span class="required">*</span></label>
            <input
              v-model="formData.officer_name"
              type="text"
              class="form-input"
              placeholder="Enter remitter name"
              required
              :disabled="loading"
            />
          </div>

          <div class="form-group">
            <label>Organization <span class="required">*</span></label>
            <input
              v-model="formData.organization"
              type="text"
              class="form-input"
              placeholder="Enter organization name"
              required
              :disabled="loading"
            />
          </div>

          <div class="form-group">
            <label>College/Department</label>
            <input
              v-model="formData.college_department"
              type="text"
              class="form-input"
              placeholder="Enter college or department"
              :disabled="loading"
            />
          </div>

          <div class="form-row">
            <div class="form-group half">
              <label>Amount (₱) <span class="required">*</span></label>
              <input
                v-model.number="formData.amount"
                type="number"
                step="0.01"
                min="0"
                class="form-input"
                placeholder="0.00"
                required
                :disabled="loading"
              />
            </div>

            <div class="form-group half">
              <label>No. of Students <span class="required">*</span></label>
              <input
                v-model.number="formData.number_of_students"
                type="number"
                min="1"
                class="form-input"
                placeholder="0"
                required
                :disabled="loading"
              />
            </div>
          </div>

          <div class="form-group">
            <label>Section</label>
            <input
              v-model="formData.section"
              type="text"
              class="form-input"
              placeholder="Enter section (optional)"
              :disabled="loading"
            />
          </div>

          <!-- Hidden field for ID -->
          <input type="hidden" v-model="formData.id" />
        </form>
      </div>

      <div class="modal-footer">
        <button
          type="button"
          class="cancel-btn"
          @click="closeModal"
          :disabled="loading"
        >
          Cancel
        </button>
        <button
          type="submit"
          class="update-confirm-btn"
          @click="updatePayment"
          :disabled="loading"
        >
          <svg v-if="loading" class="spin icon" viewBox="0 0 24 24">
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
          {{ loading ? "Updating..." : "Update Record" }}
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

.modal-dialog {
  background: white;
  border-radius: 16px;
  width: 90%;
  max-width: 550px;
  box-shadow:
    0 20px 25px -5px rgba(0, 0, 0, 0.1),
    0 10px 10px -5px rgba(0, 0, 0, 0.04);
  animation: slideUp 0.3s ease;
  overflow: hidden;
}

.update-modal {
  max-width: 500px;
}

.modal-header {
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f8fafc;
}

.modal-header h3 {
  font-size: 18px;
  font-weight: 600;
  color: #1e293b;
  margin: 0;
}

.close-btn {
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  color: #64748b;
  transition: all 0.15s ease;
}
.close-btn:hover:not(:disabled) {
  background: #e2e8f0;
  color: #334155;
}
.close-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.modal-body {
  padding: 24px;
  max-height: 70vh;
  overflow-y: auto;
}

.error-message {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  background: #fef2f2;
  border: 1px solid #fee2e2;
  border-radius: 6px;
  color: #dc2626;
  font-size: 13px;
  margin-bottom: 20px;
}

.update-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.form-group label {
  font-size: 13px;
  font-weight: 500;
  color: #475569;
}

.required {
  color: #dc2626;
  margin-left: 2px;
}

.form-input {
  padding: 10px 12px;
  font-size: 14px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  transition: all 0.15s;
  background: white;
  font-family: inherit;
}
.form-input:focus {
  outline: none;
  border-color: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
}
.form-input:disabled {
  background: #f1f5f9;
  cursor: not-allowed;
  opacity: 0.7;
}
.form-input[readonly] {
  background: #f1f5f9;
  cursor: not-allowed;
  color: #64748b;
}

.field-note {
  font-size: 11px;
  color: #94a3b8;
  margin-top: 2px;
}

.form-row {
  display: flex;
  gap: 12px;
}

.form-row .half {
  flex: 1;
}

.modal-footer {
  padding: 16px 24px;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.cancel-btn {
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 500;
  color: #475569;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.cancel-btn:hover:not(:disabled) {
  background: #f1f5f9;
  border-color: #cbd5e1;
}
.cancel-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.update-confirm-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 500;
  color: white;
  background: #16a34a;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s ease;
}
.update-confirm-btn:hover:not(:disabled) {
  background: #15803d;
  transform: translateY(-1px);
}
.update-confirm-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
}

.icon {
  width: 16px;
  height: 16px;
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

@keyframes rotate {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 640px) {
  .modal-dialog {
    width: 95%;
    margin: 10px;
  }

  .form-row {
    flex-direction: column;
    gap: 16px;
  }

  .modal-footer {
    flex-direction: column-reverse;
  }

  .cancel-btn,
  .update-confirm-btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
