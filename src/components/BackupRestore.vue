<template>
  <div class="backup-restore">
    <div class="page-header">
      <h1 class="page-title">Backup & Restore</h1>
      <p class="page-subtitle">Export or restore database (Super Admin only)</p>
    </div>

    <div class="warning-banner" v-if="!isSuperAdmin">
      <!-- fa-exclamation-triangle -->
      <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        width="18"
        height="18"
      >
        <path
          d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
        />
        <line x1="12" y1="9" x2="12" y2="13" />
        <line x1="12" y1="17" x2="12.01" y2="17" />
      </svg>
      <span>You don't have permission to access this page.</span>
    </div>

    <div v-else class="content-grid">
      <!-- Export Section -->
      <div class="card">
        <div class="card-header">
          <!-- fa-download -->
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            width="24"
            height="24"
          >
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="7 10 12 15 17 10" />
            <line x1="12" y1="15" x2="12" y2="3" />
          </svg>
          <h2>Export Database</h2>
        </div>
        <div class="card-body">
          <p>
            Download a complete backup of the database including all tables and
            data.
          </p>
          <div class="info-box">
            <!-- fa-info-circle -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="16"
              height="16"
              style="flex-shrink: 0"
            >
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="16" x2="12" y2="12" />
              <line x1="12" y1="8" x2="12.01" y2="8" />
            </svg>
            <span
              >This will create a .sql file that you can use to restore
              later.</span
            >
          </div>
          <button
            class="btn-primary btn-large"
            @click="exportDatabase"
            :disabled="exporting"
          >
            <!-- fa-circle-notch spin / fa-download -->
            <svg
              v-if="exporting"
              class="spin"
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="18"
              height="18"
            >
              <path d="M21 12a9 9 0 1 1-6.219-8.56" />
            </svg>
            <svg
              v-else
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="18"
              height="18"
            >
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
              <polyline points="7 10 12 15 17 10" />
              <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            {{ exporting ? "Exporting..." : "Export Database" }}
          </button>
        </div>
      </div>

      <!-- Restore Section -->
      <div class="card">
        <div class="card-header">
          <!-- fa-upload -->
          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            width="24"
            height="24"
          >
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="17 8 12 3 7 8" />
            <line x1="12" y1="3" x2="12" y2="15" />
          </svg>
          <h2>Restore Database</h2>
        </div>
        <div class="card-body">
          <p>Upload a previous backup file to restore the database.</p>

          <div class="warning-box">
            <!-- fa-exclamation-triangle -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="16"
              height="16"
              style="flex-shrink: 0"
            >
              <path
                d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
              />
              <line x1="12" y1="9" x2="12" y2="13" />
              <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            <span
              ><strong>Warning:</strong> This will overwrite all current
              data!</span
            >
          </div>

          <form @submit.prevent="restoreDatabase">
            <div class="file-input-wrapper">
              <label for="backup-file" class="file-label">
                <!-- fa-file-upload -->
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  width="18"
                  height="18"
                  style="flex-shrink: 0"
                >
                  <path
                    d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                  />
                  <polyline points="14 2 14 8 20 8" />
                  <line x1="12" y1="18" x2="12" y2="12" />
                  <line x1="9" y1="15" x2="15" y2="15" />
                </svg>
                <span>{{
                  selectedFile ? selectedFile.name : "Choose SQL file"
                }}</span>
              </label>
              <input
                type="file"
                id="backup-file"
                accept=".sql"
                @change="handleFileSelect"
                ref="fileInput"
                class="file-input"
              />
            </div>

            <button
              type="button"
              class="btn-secondary btn-block"
              @click="confirmRestore"
              :disabled="!selectedFile || restoring"
            >
              <!-- fa-circle-notch spin / fa-upload -->
              <svg
                v-if="restoring"
                class="spin"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                width="16"
                height="16"
              >
                <path d="M21 12a9 9 0 1 1-6.219-8.56" />
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                width="16"
                height="16"
              >
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="17 8 12 3 7 8" />
                <line x1="12" y1="3" x2="12" y2="15" />
              </svg>
              {{ restoring ? "Restoring..." : "Restore Database" }}
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Confirmation Modal -->
    <div v-if="showConfirmModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container delete-modal">
        <div class="modal-header">
          <h2>
            <!-- fa-exclamation-triangle -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="20"
              height="20"
              class="text-danger"
            >
              <path
                d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
              />
              <line x1="12" y1="9" x2="12" y2="13" />
              <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            Confirm Restore
          </h2>
          <button class="close-btn" @click="closeModal">
            <!-- fa-times -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.5"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="16"
              height="16"
            >
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <div class="modal-body">
          <div class="warning-icon-container">
            <!-- fa-database -->
            <svg
              class="warning-icon"
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.5"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <ellipse cx="12" cy="5" rx="9" ry="3" />
              <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3" />
              <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5" />
            </svg>
          </div>
          <p class="delete-message">
            Are you sure you want to restore from
            <strong>{{ selectedFile?.name }}</strong
            >?
          </p>
          <p class="delete-warning">
            <!-- fa-exclamation-triangle -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="13"
              height="13"
              style="flex-shrink: 0"
            >
              <path
                d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
              />
              <line x1="12" y1="9" x2="12" y2="13" />
              <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            This will replace ALL current data. This action cannot be undone.
          </p>
          <p class="delete-confirm">
            Type <strong>RESTORE</strong> to confirm:
          </p>
          <input
            v-model="confirmText"
            type="text"
            class="confirm-input"
            placeholder="Type RESTORE here"
          />
        </div>

        <div class="modal-footer">
          <button class="btn-secondary" @click="closeModal">
            <!-- fa-times -->
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.5"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="14"
              height="14"
            >
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
            Cancel
          </button>
          <button
            class="btn-delete"
            @click="restoreDatabase"
            :disabled="confirmText !== 'RESTORE' || restoring"
          >
            <!-- fa-circle-notch spin / fa-check-circle -->
            <svg
              v-if="restoring"
              class="spin"
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="14"
              height="14"
            >
              <path d="M21 12a9 9 0 1 1-6.219-8.56" />
            </svg>
            <svg
              v-else
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="14"
              height="14"
            >
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
              <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            {{ restoring ? "Restoring..." : "Confirm Restore" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";

const exporting = ref(false);
const restoring = ref(false);
const selectedFile = ref(null);
const showConfirmModal = ref(false);
const confirmText = ref("");
const fileInput = ref(null);
const userRole = ref("");

const isSuperAdmin = computed(() => userRole.value === "superadmin");

onMounted(() => {
  const user = JSON.parse(localStorage.getItem("user") || "{}");
  userRole.value = user.role || "";
});

const handleFileSelect = (event) => {
  const file = event.target.files[0];
  if (file) selectedFile.value = file;
};

const exportDatabase = async () => {
  exporting.value = true;
  try {
    window.location.href = "http://localhost/usc-membership/backend/backup.php";
  } catch (error) {
    console.error("Export failed:", error);
    alert("Failed to export database");
  } finally {
    exporting.value = false;
  }
};

const confirmRestore = () => {
  if (!selectedFile.value) return;
  showConfirmModal.value = true;
};

const closeModal = () => {
  showConfirmModal.value = false;
  confirmText.value = "";
};

const restoreDatabase = async () => {
  if (!selectedFile.value) return;
  restoring.value = true;
  const formData = new FormData();
  formData.append("backup_file", selectedFile.value);
  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/restore.php",
      {
        method: "POST",
        body: formData,
        credentials: "include",
      },
    );
    const data = await response.json();
    if (data.success) {
      alert("Database restored successfully!");
      closeModal();
      selectedFile.value = null;
      fileInput.value.value = "";
    } else {
      alert(data.message || "Restore failed");
    }
  } catch (error) {
    console.error("Restore failed:", error);
    alert("Failed to restore database");
  } finally {
    restoring.value = false;
  }
};
</script>

<style scoped>
.text-danger {
  color: #dc2626;
}

.spin {
  animation: spin 1s infinite linear;
}
@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.backup-restore {
  padding: 4px 0;
  background: #f8fafc;
  min-height: 100vh;
}

.page-header {
  margin-bottom: 32px;
}
.page-title {
  font-size: 28px;
  font-weight: 600;
  color: #0f172a;
  margin: 0 0 8px 0;
}
.page-subtitle {
  font-size: 16px;
  color: #64748b;
  margin: 0;
}

.warning-banner {
  background: #fee2e2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  padding: 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  color: #991b1b;
  font-size: 16px;
}

.content-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 24px;
}

.card {
  background: white;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.card-header {
  padding: 20px 24px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  gap: 12px;
}
.card-header svg {
  color: #16a34a;
}
.card-header h2 {
  font-size: 20px;
  font-weight: 600;
  color: #0f172a;
  margin: 0;
}

.card-body {
  padding: 24px;
}
.card-body p {
  color: #334155;
  margin-bottom: 16px;
  line-height: 1.5;
}

.info-box {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  padding: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
  color: #1e40af;
  margin-bottom: 20px;
}

.warning-box {
  background: #fef3c7;
  border: 1px solid #fde68a;
  border-radius: 8px;
  padding: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
  color: #92400e;
  margin-bottom: 20px;
}

.btn-primary {
  background: #16a34a;
  color: white;
  border: none;
  border-radius: 8px;
  padding: 12px 24px;
  font-size: 16px;
  font-weight: 500;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: all 0.2s;
}
.btn-primary:hover {
  background: #15803d;
  transform: translateY(-1px);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}
.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
}

.btn-secondary {
  background: white;
  color: #334155;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 12px 24px;
  font-size: 16px;
  font-weight: 500;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: all 0.2s;
}
.btn-secondary:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #cbd5e1;
}
.btn-secondary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-delete {
  background: #dc2626;
  color: white;
  border: none;
  border-radius: 8px;
  padding: 12px 24px;
  font-size: 16px;
  font-weight: 500;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  transition: all 0.2s;
}
.btn-delete:hover:not(:disabled) {
  background: #b91c1c;
}
.btn-delete:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-large {
  width: 100%;
  justify-content: center;
  padding: 14px;
  font-size: 18px;
}
.btn-block {
  width: 100%;
  justify-content: center;
}

.file-input-wrapper {
  margin-bottom: 16px;
}
.file-input {
  display: none;
}
.file-label {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px;
  background: #f8fafc;
  border: 2px dashed #cbd5e1;
  border-radius: 8px;
  cursor: pointer;
  color: #334155;
  transition: all 0.2s;
}
.file-label:hover {
  border-color: #16a34a;
  background: #f0fdf4;
}

/* Modal */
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
}
.modal-container {
  background: white;
  border-radius: 12px;
  width: 90%;
  max-width: 450px;
  max-height: 90vh;
  overflow-y: auto;
}
.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid #e2e8f0;
}
.modal-header h2 {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 20px;
  font-weight: 600;
  color: #0f172a;
  margin: 0;
}
.close-btn {
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  color: #64748b;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.close-btn:hover {
  background: #f1f5f9;
  color: #334155;
}

.delete-modal .modal-body {
  padding: 24px;
  text-align: center;
}
.warning-icon-container {
  margin-bottom: 16px;
}
.warning-icon {
  width: 48px;
  height: 48px;
  color: #dc2626;
}
.delete-message {
  font-size: 18px;
  color: #1e293b;
  margin-bottom: 8px;
}
.delete-warning {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  color: #dc2626;
  font-size: 14px;
  margin-bottom: 16px;
}
.delete-confirm {
  color: #334155;
  margin-bottom: 8px;
}
.confirm-input {
  width: 100%;
  padding: 10px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  font-size: 14px;
  text-align: center;
  box-sizing: border-box;
}
.confirm-input:focus {
  outline: none;
  border-color: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
}

.modal-footer {
  padding: 20px 24px;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

@media (max-width: 768px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
}
</style>
