<!-- src/components/AddRemittanceTab.vue -->
<script setup>
import { ref, onMounted } from "vue";

const emit = defineEmits(["saved"]);

const emptyForm = () => ({
  reference_number: "",
  officer_name: "", // <-- BINALIK ITO! (kung sino ang nag-remit)
  organization: "",
  college_department: "",
  amount: "",
  number_of_students: "",
  section: "",
});

const form = ref(emptyForm());
const submitting = ref(false);
const success = ref(false);
const error = ref("");
const currentUser = ref(null); // Store logged-in user info (processor)

// Kunin ang logged-in user info sa pag-load ng component
onMounted(() => {
  const userStr = localStorage.getItem("user");
  if (userStr) {
    try {
      currentUser.value = JSON.parse(userStr);
      // console.log("Logged in processor:", currentUser.value);
    } catch (e) {
      console.error("Error parsing user data:", e);
    }
  }
});

const clearForm = () => {
  form.value = emptyForm();
  success.value = false;
  error.value = "";
};

const isValid = () =>
  form.value.officer_name?.trim() && // <-- BINALIK ANG VALIDATION
  form.value.organization?.trim() &&
  form.value.college_department?.trim() &&
  form.value.reference_number?.trim() &&
  form.value.amount &&
  form.value.number_of_students &&
  form.value.section?.trim();

const submit = async () => {
  submitting.value = true;
  success.value = false;
  error.value = "";

  try {
    // console.log("Submitting data:", form.value);
    // console.log("Processed by (from session):", currentUser.value?.username);

    const response = await fetch(
      "http://localhost/usc-membership/backend/add_remittance.php",
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify(form.value), // processed_by HINDI kasama (galing session)
        credentials: "include", // <-- IMPORTANT: Para ma-send ang session
      },
    );

    // console.log("Response status:", response.status);

    const data = await response.json();
    // console.log("Response data:", data);

    if (data.success) {
      success.value = true;
      form.value = emptyForm();
      emit("saved");

      // Auto-hide success message after 3 seconds
      setTimeout(() => {
        success.value = false;
      }, 3000);
    } else {
      error.value = data.message || "Failed to save record.";
    }
  } catch (err) {
    console.error("Fetch error:", err);
    error.value = "Server error. Please try again. " + err.message;
  } finally {
    submitting.value = false;
  }
};
</script>

<template>
  <div class="wrapper">
    <div class="card">
      <!-- Header with Processor Info -->
      <div class="card-header">
        <div class="header-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="1.5"
              d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"
            />
          </svg>
        </div>
        <div>
          <h2>New Remittance Record</h2>
          <p>Fill in the details below to record a new USC fee payment.</p>
          <!-- Display processor info (kung sino ang naka-login) -->
          <div class="processor-indicator" v-if="currentUser">
            <svg
              width="14"
              height="14"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
            >
              <path
                d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"
                stroke-width="1.5"
              />
              <circle cx="12" cy="7" r="4" stroke-width="1.5" />
            </svg>
            <span>
              Processing as: <strong>{{ currentUser.username }}</strong>
            </span>
            <span class="badge">Auto</span>
          </div>
        </div>
      </div>

      <div class="divider"></div>

      <!-- Alerts -->
      <transition name="slide">
        <div v-if="success" class="alert alert--success">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
            />
          </svg>
          Remittance record saved successfully!
        </div>
      </transition>

      <transition name="slide">
        <div v-if="error" class="alert alert--error">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
            />
          </svg>
          {{ error }}
        </div>
      </transition>

      <!-- Section: Payment Details -->
      <div class="section">
        <div class="section-label">Payment Details</div>
        <div class="field-group cols-2">
          <div class="field">
            <label>Reference Number <span class="req">*</span></label>
            <input
              v-model="form.reference_number"
              type="text"
              placeholder="e.g. 987654321123"
              class="mono"
            />
            <span class="hint">Must be unique</span>
          </div>
          <div class="field">
            <label>Amount (₱) <span class="req">*</span></label>
            <div class="input-prefix">
              <span class="prefix">₱</span>
              <input
                v-model="form.amount"
                type="number"
                min="0"
                step="0.01"
                placeholder="0.00"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Section: Remitter Information (BAGONG SECTION - ITO ANG NAGBABAYAD) -->
      <div class="section">
        <div class="section-label">Remitter Information</div>
        <div class="field-group cols-1">
          <div class="field">
            <label>Name of Remitter <span class="req">*</span></label>
            <input
              v-model="form.officer_name"
              type="text"
              placeholder="Full name of person paying"
            />
            <span class="hint">Who made the payment</span>
          </div>
        </div>
      </div>

      <!-- Section: Organization Information -->
      <div class="section">
        <div class="section-label">Organization Information</div>
        <div class="field-group cols-2">
          <div class="field">
            <label>Organization <span class="req">*</span></label>
            <input
              v-model="form.organization"
              type="text"
              placeholder="e.g. University Student Council"
            />
          </div>
          <div class="field">
            <label>College/Department <span class="req">*</span></label>
            <select v-model="form.college_department" class="select-input">
              <option value="" disabled>Select College/Department</option>
              <option value="CITCS">
                College of Information Technology and Computer Studies
              </option>
              <option value="CBA">College of Business and Accountancy</option>
              <option value="CTE">College of Teacher Education</option>
              <option value="IPPG">
                Institute of Public Policy and Governance
              </option>
              <option value="CAS">College of Arts and Sciences</option>
              <option value="CCJ">College of Criminal Justice</option>
              <option value="ISW">Institute of Social Work</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Section: Class Information -->
      <div class="section">
        <div class="section-label">Class Information</div>
        <div class="field-group cols-3">
          <div class="field col-span-2">
            <label>Number of Students <span class="req">*</span></label>
            <input
              v-model="form.number_of_students"
              type="number"
              min="1"
              step="1"
              placeholder="e.g. 30"
            />
          </div>
          <div class="field">
            <label>Section <span class="req">*</span></label>
            <input
              v-model="form.section"
              type="text"
              placeholder="e.g. IT-4A"
            />
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="divider"></div>
      <div class="actions">
        <span class="required-note"
          >Fields marked <span class="req">*</span> are required</span
        >
        <div class="btn-group">
          <button class="btn-clear" @click="clearForm">Clear</button>
          <button
            class="btn-save"
            @click="submit"
            :disabled="submitting || !isValid()"
          >
            <svg
              v-if="submitting"
              class="spinner"
              viewBox="0 0 24 24"
              fill="none"
            >
              <circle
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="4"
                style="opacity: 0.2"
              />
              <path
                fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
              />
            </svg>
            {{ submitting ? "Saving..." : "Save Record" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400&display=swap");

*,
*::before,
*::after {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

.wrapper {
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 2rem 2rem;
  min-height: 100%;
  font-family: "Inter", sans-serif;
}

.card {
  width: 100%;
  max-width: 860px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 2rem 2.25rem;
  display: flex;
  flex-direction: column;
  gap: 0;
  box-shadow:
    0 1px 3px rgba(0, 0, 0, 0.04),
    0 4px 16px rgba(0, 0, 0, 0.04);
}

/* Header */
.card-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.header-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-icon svg {
  width: 22px;
  height: 22px;
  stroke: #16a34a;
}

.card-header h2 {
  font-size: 1.05rem;
  font-weight: 600;
  color: #111827;
}

.card-header p {
  font-size: 0.82rem;
  color: #6b7280;
  margin-top: 0.2rem;
}

/* Processor Indicator */
.processor-indicator {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 0.5rem;
  padding: 0.25rem 0.75rem;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 6px;
  font-size: 0.75rem;
  color: #0369a1;
}

.processor-indicator svg {
  stroke: #0284c7;
}

.processor-indicator .badge {
  background: #0284c7;
  color: white;
  font-size: 0.65rem;
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
}

.divider {
  height: 1px;
  background: #f3f4f6;
}

/* Alerts */
.alert {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  font-size: 0.835rem;
  font-weight: 500;
  margin-top: 1.25rem;
}

.alert svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}
.alert--success {
  background: #f0fdf4;
  color: #15803d;
  border: 1px solid #bbf7d0;
}
.alert--error {
  background: #fef2f2;
  color: #b91c1c;
  border: 1px solid #fecaca;
}

/* Sections */
.section {
  padding: 1.5rem 0;
  border-bottom: 1px solid #f3f4f6;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.section:last-of-type {
  border-bottom: none;
}

.section-label {
  font-size: 0.7rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #9ca3af;
}

/* Field groups */
.field-group {
  display: grid;
  gap: 1.25rem;
}

.cols-2 {
  grid-template-columns: 1fr 1fr;
}
.cols-3 {
  grid-template-columns: 1fr 1fr 1fr;
}
.cols-1 {
  grid-template-columns: 1fr;
}
.col-span-2 {
  grid-column: span 2;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

label {
  font-size: 0.8rem;
  font-weight: 500;
  color: #374151;
}

.req {
  color: #ef4444;
}

input,
.select-input {
  padding: 0.6rem 0.875rem;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 0.875rem;
  font-family: "Inter", sans-serif;
  color: #111827;
  background: #fff;
  transition:
    border-color 0.15s,
    box-shadow 0.15s;
  outline: none;
  width: 100%;
}

.select-input {
  cursor: pointer;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20' stroke='%236b7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 0.75rem center;
  background-size: 1.25rem;
  padding-right: 2.5rem;
}

input::placeholder {
  color: #9ca3af;
}

input:focus,
.select-input:focus {
  border-color: #22c55e;
  box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.12);
}

input.mono {
  font-family: "JetBrains Mono", monospace;
  font-size: 0.83rem;
}

.input-prefix {
  position: relative;
  display: flex;
  align-items: center;
}

.prefix {
  position: absolute;
  left: 0.875rem;
  font-size: 0.875rem;
  color: #6b7280;
  pointer-events: none;
  font-weight: 500;
}

.input-prefix input {
  padding-left: 1.875rem;
}

.hint {
  font-size: 0.73rem;
  color: #9ca3af;
}

/* Actions */
.actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 1.25rem;
}

.required-note {
  font-size: 0.76rem;
  color: #9ca3af;
}

.btn-group {
  display: flex;
  gap: 0.625rem;
}

.btn-clear {
  padding: 0.575rem 1.25rem;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #fff;
  color: #374151;
  font-size: 0.845rem;
  font-family: "Inter", sans-serif;
  font-weight: 500;
  cursor: pointer;
  transition:
    background 0.15s,
    border-color 0.15s;
}

.btn-clear:hover {
  background: #f9fafb;
  border-color: #9ca3af;
}

.btn-save {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.575rem 1.5rem;
  border: none;
  border-radius: 8px;
  background: #16a34a;
  color: #fff;
  font-size: 0.845rem;
  font-family: "Inter", sans-serif;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}

.btn-save:hover:not(:disabled) {
  background: #15803d;
}
.btn-save:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.spinner {
  width: 14px;
  height: 14px;
  animation: spin 0.75s linear infinite;
  flex-shrink: 0;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.slide-enter-active,
.slide-leave-active {
  transition: all 0.2s ease;
}
.slide-enter-from,
.slide-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

@media (max-width: 640px) {
  .cols-2,
  .cols-3 {
    grid-template-columns: 1fr;
  }
  .col-span-2 {
    grid-column: span 1;
  }
  .wrapper {
    padding: 1rem;
  }
  .card {
    padding: 1.25rem;
  }
  .actions {
    flex-direction: column;
    align-items: flex-end;
    gap: 0.75rem;
  }
}
</style>
