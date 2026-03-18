<template>
  <div class="role-management">
    <!-- Header -->
    <div class="page-header">
      <div class="header-left">
        <h1 class="page-title">Role Management</h1>
        <p class="page-subtitle">Manage user roles and permissions</p>
      </div>
      <div class="header-right">
        <button class="btn-primary" @click="openAddUserModal">
          <!-- fa-plus -->
          <svg
            class="btn-icon"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          Add New User
        </button>
      </div>
    </div>

    <!-- Search and Filter -->
    <div class="search-section">
      <div class="search-wrapper">
        <!-- fa-search -->
        <svg
          class="search-icon"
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
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search users..."
          class="search-input"
          @input="searchUsers"
        />
      </div>
      <select v-model="roleFilter" class="filter-select" @change="filterUsers">
        <option value="">All Roles</option>
        <option value="superadmin">Super Admin</option>
        <option value="admin">Admin</option>
        <option value="finance">Finance</option>
      </select>
    </div>

    <!-- Users Table -->
    <div class="table-container">
      <table class="users-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Username</th>
            <th>Current Role</th>
            <th>Update Permission</th>
            <th>Delete Permission</th>
            <th>Status</th>
            <th>Last Login</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <!-- Loading State -->
          <tr v-if="loading">
            <td colspan="9" class="loading-cell">
              <div class="loading-spinner">
                <!-- fa-circle-notch fa-spin -->
                <svg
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
                Loading users...
              </div>
            </td>
          </tr>

          <!-- Empty State -->
          <tr v-else-if="filteredUsers.length === 0">
            <td colspan="9" class="empty-cell">
              <div class="empty-state">
                <!-- fa-users -->
                <svg
                  class="empty-icon"
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.5"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                  <circle cx="9" cy="7" r="4" />
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                  <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                <p class="empty-title">No users found</p>
                <p class="empty-sub">Click "Add New User" to create one</p>
              </div>
            </td>
          </tr>

          <!-- User Rows -->
          <tr v-for="user in paginatedUsers" :key="user.id" class="user-row">
            <td>
              <span class="id-badge">{{ user.id }}</span>
            </td>
            <td class="name-cell">{{ user.full_name }}</td>
            <td>{{ user.username }}</td>
            <td>
              <span class="role-badge" :class="user.role">
                {{ formatRole(user.role) }}
              </span>
            </td>
            <td>
              <div class="permission-cell">
                <span
                  class="permission-badge"
                  :class="{
                    enabled: getUpdatePermission(user),
                    disabled: !getUpdatePermission(user),
                  }"
                >
                  <!-- fa-edit -->
                  <svg
                    class="permission-icon"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path
                      d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                    />
                    <path
                      d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                    />
                  </svg>
                  {{
                    getUpdatePermission(user) ? "Can Update" : "Cannot Update"
                  }}
                </span>
                <span
                  v-if="user.permissions?.update !== undefined"
                  class="custom-indicator"
                  title="Custom permission"
                >
                  <!-- fa-bolt -->
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    width="12"
                    height="12"
                  >
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                  </svg>
                </span>
              </div>
            </td>
            <td>
              <div class="permission-cell">
                <span
                  class="permission-badge"
                  :class="{
                    enabled: getDeletePermission(user),
                    disabled: !getDeletePermission(user),
                  }"
                >
                  <!-- fa-trash-alt -->
                  <svg
                    class="permission-icon"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <polyline points="3 6 5 6 21 6" />
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    <path d="M10 11v6" />
                    <path d="M14 11v6" />
                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                  </svg>
                  {{
                    getDeletePermission(user) ? "Can Delete" : "Cannot Delete"
                  }}
                </span>
                <span
                  v-if="user.permissions?.delete !== undefined"
                  class="custom-indicator"
                  title="Custom permission"
                >
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    width="12"
                    height="12"
                  >
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                  </svg>
                </span>
              </div>
            </td>
            <td>
              <span
                class="status-badge"
                :class="user.is_active ? 'active' : 'inactive'"
              >
                <!-- fa-check-circle / fa-times-circle -->
                <svg
                  v-if="user.is_active"
                  class="status-icon"
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                  <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                <svg
                  v-else
                  class="status-icon"
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <circle cx="12" cy="12" r="10" />
                  <line x1="15" y1="9" x2="9" y2="15" />
                  <line x1="9" y1="9" x2="15" y2="15" />
                </svg>
                {{ user.is_active ? "Active" : "Inactive" }}
              </span>
            </td>
            <td class="date-cell">{{ formatDate(user.last_login) }}</td>
            <td>
              <div class="action-buttons">
                <button
                  class="icon-btn edit"
                  @click="openEditModal(user)"
                  title="Edit User"
                >
                  <!-- fa-edit -->
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    width="15"
                    height="15"
                  >
                    <path
                      d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                    />
                    <path
                      d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                    />
                  </svg>
                </button>
                <button
                  class="icon-btn toggle"
                  :class="user.is_active ? 'deactivate' : 'activate'"
                  @click="toggleUserStatus(user)"
                  :title="user.is_active ? 'Deactivate' : 'Activate'"
                >
                  <!-- fa-ban / fa-check-circle -->
                  <svg
                    v-if="user.is_active"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    width="15"
                    height="15"
                  >
                    <circle cx="12" cy="12" r="10" />
                    <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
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
                    width="15"
                    height="15"
                  >
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                  </svg>
                </button>
                <button
                  class="icon-btn delete"
                  @click="confirmDeleteUser(user)"
                  title="Delete User"
                >
                  <!-- fa-trash-alt -->
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    width="15"
                    height="15"
                  >
                    <polyline points="3 6 5 6 21 6" />
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    <path d="M10 11v6" />
                    <path d="M14 11v6" />
                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                  </svg>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-section" v-if="filteredUsers.length > 0">
      <div class="pagination-info">
        <!-- fa-list-ul -->
        <svg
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
          <line x1="8" y1="6" x2="21" y2="6" />
          <line x1="8" y1="12" x2="21" y2="12" />
          <line x1="8" y1="18" x2="21" y2="18" />
          <line x1="3" y1="6" x2="3.01" y2="6" />
          <line x1="3" y1="12" x2="3.01" y2="12" />
          <line x1="3" y1="18" x2="3.01" y2="18" />
        </svg>
        Showing {{ startItem }} to {{ endItem }} of
        {{ filteredUsers.length }} users
      </div>
      <div class="pagination-controls">
        <button
          @click="prevPage"
          :disabled="currentPage === 1"
          class="page-btn"
        >
          <!-- fa-chevron-left -->
          <svg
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
            <polyline points="15 18 9 12 15 6" />
          </svg>
          Previous
        </button>
        <span class="page-info"
          >Page {{ currentPage }} of {{ totalPages }}</span
        >
        <button
          @click="nextPage"
          :disabled="currentPage === totalPages"
          class="page-btn"
        >
          Next
          <!-- fa-chevron-right -->
          <svg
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
            <polyline points="9 18 15 12 9 6" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div v-if="showUserModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal-container">
        <div class="modal-header">
          <h2>
            <!-- fa-user-plus / fa-user-edit -->
            <svg
              v-if="modalMode === 'add'"
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              width="20"
              height="20"
            >
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
              <circle cx="8.5" cy="7" r="4" />
              <line x1="20" y1="8" x2="20" y2="14" />
              <line x1="23" y1="11" x2="17" y2="11" />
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
              width="20"
              height="20"
            >
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
              <circle cx="12" cy="7" r="4" />
            </svg>
            {{ modalMode === "add" ? "Add New User" : "Edit User" }}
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

        <form @submit.prevent="saveUser" class="modal-form">
          <div class="form-row">
            <div class="form-group">
              <label>
                <!-- fa-user -->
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
                >
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
                First Name *
              </label>
              <input
                v-model="formData.first_name"
                type="text"
                required
                class="form-input"
                placeholder="Enter first name"
              />
            </div>
            <div class="form-group">
              <label>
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
                >
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
                Middle Name
              </label>
              <input
                v-model="formData.middle_name"
                type="text"
                class="form-input"
                placeholder="Enter middle name"
              />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>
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
                >
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
                Last Name *
              </label>
              <input
                v-model="formData.last_name"
                type="text"
                required
                class="form-input"
                placeholder="Enter last name"
              />
            </div>
            <div class="form-group">
              <label>
                <!-- fa-at -->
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
                >
                  <circle cx="12" cy="12" r="4" />
                  <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94" />
                </svg>
                Username *
              </label>
              <input
                v-model="formData.username"
                type="text"
                required
                class="form-input"
                placeholder="Enter username"
              />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>
                <!-- fa-lock -->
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
                >
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                Password {{ modalMode === "add" ? "*" : "" }}
              </label>
              <input
                v-model="formData.password"
                type="password"
                :required="modalMode === 'add'"
                class="form-input"
                :placeholder="
                  modalMode === 'add'
                    ? 'Enter password'
                    : 'Leave blank to keep current'
                "
              />
              <small v-if="modalMode === 'edit'" class="field-hint">
                <!-- fa-info-circle -->
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  width="11"
                  height="11"
                >
                  <circle cx="12" cy="12" r="10" />
                  <line x1="12" y1="16" x2="12" y2="12" />
                  <line x1="12" y1="8" x2="12.01" y2="8" />
                </svg>
                Leave blank to keep current password
              </small>
            </div>
            <div class="form-group">
              <label>
                <!-- fa-tag -->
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
                >
                  <path
                    d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"
                  />
                  <line x1="7" y1="7" x2="7.01" y2="7" />
                </svg>
                Role *
              </label>
              <select
                v-model="formData.role"
                required
                class="form-select"
                @change="updatePermissionsByRole"
              >
                <option value="superadmin">Super Admin</option>
                <option value="admin">Admin</option>
                <option value="finance">Finance</option>
              </select>
            </div>
          </div>

          <!-- Custom Permissions Section with Toggle Switches -->
          <div class="permissions-section">
            <h3>
              <!-- fa-key -->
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
              >
                <path
                  d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"
                />
              </svg>
              Custom Permissions
            </h3>
            <p class="section-hint">
              <!-- fa-info-circle -->
              <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                width="12"
                height="12"
              >
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="16" x2="12" y2="12" />
                <line x1="12" y1="8" x2="12.01" y2="8" />
              </svg>
              Override default role permissions for Update and Delete
            </p>

            <div class="permissions-grid">
              <!-- Update Permission Toggle -->
              <div class="permission-item">
                <div class="permission-info">
                  <span class="permission-name">
                    <!-- fa-edit -->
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
                    >
                      <path
                        d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                      />
                      <path
                        d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                      />
                    </svg>
                    Update Records
                  </span>
                  <span class="default-hint">
                    Default:
                    <span
                      :class="
                        getDefaultPermission('update', formData.role)
                          ? 'text-success'
                          : 'text-danger'
                      "
                    >
                      {{
                        getDefaultPermission("update", formData.role)
                          ? "Allowed"
                          : "Denied"
                      }}
                    </span>
                  </span>
                </div>
                <label class="switch">
                  <input
                    type="checkbox"
                    v-model="formData.permissions.update"
                  />
                  <span class="slider round"></span>
                </label>
              </div>

              <!-- Delete Permission Toggle -->
              <div class="permission-item">
                <div class="permission-info">
                  <span class="permission-name">
                    <!-- fa-trash-alt -->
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
                    >
                      <polyline points="3 6 5 6 21 6" />
                      <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                      <path d="M10 11v6" />
                      <path d="M14 11v6" />
                      <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                    </svg>
                    Delete Records
                  </span>
                  <span class="default-hint">
                    Default:
                    <span
                      :class="
                        getDefaultPermission('delete', formData.role)
                          ? 'text-success'
                          : 'text-danger'
                      "
                    >
                      {{
                        getDefaultPermission("delete", formData.role)
                          ? "Allowed"
                          : "Denied"
                      }}
                    </span>
                  </span>
                </div>
                <label class="switch">
                  <input
                    type="checkbox"
                    v-model="formData.permissions.delete"
                  />
                  <span class="slider round"></span>
                </label>
              </div>
            </div>

            <!-- Status Badge for Custom Permissions -->
            <div v-if="hasCustomPermissions" class="custom-permissions-badge">
              <!-- fa-bolt -->
              <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="currentColor"
                width="14"
                height="14"
              >
                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
              </svg>
              Custom permissions set
            </div>

            <!-- Info Message -->
            <div class="info-message">
              <!-- fa-info-circle -->
              <svg
                class="info-icon"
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
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="16" x2="12" y2="12" />
                <line x1="12" y1="8" x2="12.01" y2="8" />
              </svg>
              <span
                >View, Create, and Export permissions are fixed based on
                role.</span
              >
            </div>
          </div>

          <div class="form-actions">
            <button type="button" class="btn-secondary" @click="closeModal">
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
            <button type="submit" class="btn-primary" :disabled="saving">
              <!-- fa-circle-notch spin / fa-save -->
              <svg
                v-if="saving"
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
                <path
                  d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"
                />
                <polyline points="17 21 17 13 7 13 7 21" />
                <polyline points="7 3 7 8 15 8" />
              </svg>
              {{ saving ? "Saving..." : "Save User" }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div
      v-if="showDeleteModal"
      class="modal-overlay"
      @click.self="closeDeleteModal"
    >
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
            Confirm Delete
          </h2>
          <button class="close-btn" @click="closeDeleteModal">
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
            <!-- fa-exclamation-circle -->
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
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
          </div>
          <p class="delete-message">
            Are you sure you want to delete user
            <strong>{{ userToDelete?.full_name }}</strong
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
            >
              <path
                d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
              />
              <line x1="12" y1="9" x2="12" y2="13" />
              <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            This action cannot be undone.
          </p>
        </div>

        <div class="modal-footer">
          <button class="btn-secondary" @click="closeDeleteModal">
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
          <button class="btn-delete" @click="deleteUser" :disabled="deleting">
            <svg
              v-if="deleting"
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
              <polyline points="3 6 5 6 21 6" />
              <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
              <path d="M10 11v6" />
              <path d="M14 11v6" />
              <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
            </svg>
            {{ deleting ? "Deleting..." : "Yes, Delete User" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";

const emit = defineEmits(["permissions-updated"]);

const users = ref([]);
const loading = ref(false);
const saving = ref(false);
const deleting = ref(false);
const searchQuery = ref("");
const roleFilter = ref("");
const currentPage = ref(1);
const itemsPerPage = ref(10);

const showUserModal = ref(false);
const showDeleteModal = ref(false);
const modalMode = ref("add");
const userToDelete = ref(null);
const selectedUser = ref(null);

const rolePermissions = {
  superadmin: {
    view: true,
    create: true,
    update: true,
    delete: true,
    export: true,
    manage_users: true,
  },
  admin: {
    view: true,
    create: true,
    update: true,
    delete: true,
    export: true,
    manage_users: false,
  },
  finance: {
    view: true,
    create: true,
    update: false,
    delete: false,
    export: true,
    manage_users: false,
  },
};

const formData = ref({
  first_name: "",
  middle_name: "",
  last_name: "",
  username: "",
  password: "",
  role: "finance",
  permissions: { update: false, delete: false },
});

// Computed property to check if there are any custom permissions
const hasCustomPermissions = computed(() => {
  if (!selectedUser.value) return false;
  const defaultUpdate = rolePermissions[formData.value.role]?.update || false;
  const defaultDelete = rolePermissions[formData.value.role]?.delete || false;
  return (
    formData.value.permissions.update !== defaultUpdate ||
    formData.value.permissions.delete !== defaultDelete
  );
});

const filteredUsers = computed(() => {
  let result = [...users.value];
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase();
    result = result.filter(
      (user) =>
        user.full_name?.toLowerCase().includes(query) ||
        user.username?.toLowerCase().includes(query),
    );
  }
  if (roleFilter.value) {
    result = result.filter((user) => user.role === roleFilter.value);
  }
  return result;
});

const totalPages = computed(() =>
  Math.ceil(filteredUsers.value.length / itemsPerPage.value),
);
const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value;
  return filteredUsers.value.slice(start, start + itemsPerPage.value);
});
const startItem = computed(() =>
  filteredUsers.value.length === 0
    ? 0
    : (currentPage.value - 1) * itemsPerPage.value + 1,
);
const endItem = computed(() =>
  Math.min(currentPage.value * itemsPerPage.value, filteredUsers.value.length),
);

const formatRole = (role) =>
  ({ superadmin: "Super Admin", admin: "Admin", finance: "Finance" })[role] ||
  role;

const formatDate = (dateString) => {
  if (!dateString) return "Never";
  return new Date(dateString).toLocaleDateString("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
};

const getDefaultPermission = (permission, role) =>
  rolePermissions[role]?.[permission] || false;
const getUpdatePermission = (user) =>
  user.permissions?.update !== undefined
    ? user.permissions.update
    : rolePermissions[user.role]?.update || false;
const getDeletePermission = (user) =>
  user.permissions?.delete !== undefined
    ? user.permissions.delete
    : rolePermissions[user.role]?.delete || false;

const updatePermissionsByRole = () => {
  if (!selectedUser.value) {
    formData.value.permissions = {
      update: rolePermissions[formData.value.role]?.update || false,
      delete: rolePermissions[formData.value.role]?.delete || false,
    };
  }
};

const fetchUsers = async () => {
  loading.value = true;
  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/get_users.php",
      { credentials: "include" },
    );
    const data = await response.json();
    if (data.success) {
      users.value = data.users.map((user) => ({
        ...user,
        permissions: user.permissions ? JSON.parse(user.permissions) : {},
      }));
    }
  } catch (error) {
    console.error("Error fetching users:", error);
  } finally {
    loading.value = false;
  }
};

const searchUsers = () => {
  currentPage.value = 1;
};
const filterUsers = () => {
  currentPage.value = 1;
};
const prevPage = () => {
  if (currentPage.value > 1) currentPage.value--;
};
const nextPage = () => {
  if (currentPage.value < totalPages.value) currentPage.value++;
};

const openAddUserModal = () => {
  modalMode.value = "add";
  selectedUser.value = null;
  formData.value = {
    first_name: "",
    middle_name: "",
    last_name: "",
    username: "",
    password: "",
    role: "finance",
    permissions: {
      update: rolePermissions.finance.update,
      delete: rolePermissions.finance.delete,
    },
  };
  showUserModal.value = true;
};

const openEditModal = (user) => {
  modalMode.value = "edit";
  selectedUser.value = user;
  const userPermissions = user.permissions || {};
  formData.value = {
    first_name: user.first_name,
    middle_name: user.middle_name || "",
    last_name: user.last_name,
    username: user.username,
    password: "",
    role: user.role,
    permissions: {
      update:
        userPermissions.update !== undefined
          ? userPermissions.update
          : rolePermissions[user.role]?.update || false,
      delete:
        userPermissions.delete !== undefined
          ? userPermissions.delete
          : rolePermissions[user.role]?.delete || false,
    },
  };
  showUserModal.value = true;
};

const closeModal = () => {
  showUserModal.value = false;
  selectedUser.value = null;
};

const saveUser = async () => {
  saving.value = true;
  try {
    const permissionsToSave = {
      update: formData.value.permissions.update,
      delete: formData.value.permissions.delete,
    };
    const userData = {
      first_name: formData.value.first_name,
      middle_name: formData.value.middle_name,
      last_name: formData.value.last_name,
      username: formData.value.username,
      role: formData.value.role,
      permissions: JSON.stringify(permissionsToSave),
    };
    if (formData.value.password) userData.password = formData.value.password;
    if (selectedUser.value?.id) userData.id = selectedUser.value.id;

    const url =
      modalMode.value === "add"
        ? "http://localhost/usc-membership/backend/create_user.php"
        : "http://localhost/usc-membership/backend/update_user.php";

    console.log("Sending request to:", url);
    console.log("With data:", userData);

    const response = await fetch(url, {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(userData),
    });

    // ✅ Kunin ang response bilang TEXT para makita ang actual error
    const responseText = await response.text();

    // ✅ I-print sa console ang actual response
    console.log("=== SERVER RESPONSE (RAW) ===");
    console.log(responseText);
    console.log("=== END SERVER RESPONSE ===");

    // ✅ I-check kung may laman
    if (!responseText) {
      throw new Error("Empty response from server");
    }

    // ✅ I-check kung HTML ang response
    if (responseText.trim().startsWith("<")) {
      console.error("Server returned HTML instead of JSON");
      console.error("First 200 characters:", responseText.substring(0, 200));
      throw new Error("Server returned HTML - check PHP errors");
    }

    // ✅ Subukang i-parse
    let data;
    try {
      data = JSON.parse(responseText);
    } catch (parseError) {
      console.error("JSON Parse Error:", parseError);
      console.error("Response that caused error:", responseText);
      throw new Error(
        `Invalid JSON response: ${responseText.substring(0, 100)}`,
      );
    }

    if (data.success) {
      await fetchUsers();
      closeModal();
      emit("permissions-updated");
      alert("User saved successfully!");
    } else {
      alert(data.message || "Error saving user");
    }
  } catch (error) {
    // Line 1377 - eto ang nakikita mong error
    console.error("Error saving user:", error);
    alert("Failed to save user. Check console for details (F12)");
  } finally {
    saving.value = false;
  }
};

const toggleUserStatus = async (user) => {
  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/toggle_user_status.php",
      {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: user.id, is_active: !user.is_active }),
      },
    );
    const data = await response.json();
    if (data.success) {
      user.is_active = !user.is_active;
      emit("permissions-updated");
    }
  } catch (error) {
    console.error("Error toggling user status:", error);
  }
};

const confirmDeleteUser = (user) => {
  userToDelete.value = user;
  showDeleteModal.value = true;
};
const closeDeleteModal = () => {
  showDeleteModal.value = false;
  userToDelete.value = null;
};

const deleteUser = async () => {
  if (!userToDelete.value) return;
  deleting.value = true;
  try {
    const response = await fetch(
      "http://localhost/usc-membership/backend/delete_user.php",
      {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id: userToDelete.value.id }),
      },
    );
    const data = await response.json();
    if (data.success) {
      await fetchUsers();
      closeDeleteModal();
      emit("permissions-updated");
      alert("User deleted successfully!");
    } else {
      alert(data.message || "Error deleting user");
    }
  } catch (error) {
    console.error("Error deleting user:", error);
    alert("Failed to delete user");
  } finally {
    deleting.value = false;
  }
};

watch(
  () => formData.value.role,
  (newRole) => {
    if (!selectedUser.value && modalMode.value === "add") {
      formData.value.permissions = {
        update: rolePermissions[newRole]?.update || false,
        delete: rolePermissions[newRole]?.delete || false,
      };
    }
  },
);

onMounted(() => {
  fetchUsers();
});
</script>

<style scoped>
.text-success {
  color: #16a34a;
}
.text-danger {
  color: #dc2626;
}

.status-icon {
  margin-right: 4px;
  width: 12px;
  height: 12px;
}
.permission-icon {
  margin-right: 4px;
  width: 12px;
  height: 12px;
}
.btn-icon {
  width: 16px;
  height: 16px;
}

/* Spin animation */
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

.role-management {
  padding: 4px 0;
  background: #f8fafc;
  min-height: 100vh;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}
.page-title {
  font-size: 24px;
  font-weight: 600;
  color: #0f172a;
  margin: 0 0 4px 0;
}
.page-subtitle {
  font-size: 14px;
  color: #64748b;
  margin: 0;
}

.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: #16a34a;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}
.btn-primary:hover {
  background: #15803d;
  transform: translateY(-1px);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.btn-secondary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: white;
  color: #334155;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}
.btn-secondary:hover {
  background: #f8fafc;
  border-color: #cbd5e1;
}

.btn-delete {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: #dc2626;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}
.btn-delete:hover {
  background: #b91c1c;
}

.search-section {
  display: flex;
  gap: 12px;
  margin-bottom: 24px;
}
.search-wrapper {
  flex: 1;
  position: relative;
}
.search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  width: 14px;
  height: 14px;
  flex-shrink: 0;
}
.search-input {
  width: 100%;
  padding: 10px 12px 10px 36px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.2s;
  box-sizing: border-box;
}
.search-input:focus {
  outline: none;
  border-color: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
}
.filter-select {
  padding: 10px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  background: white;
  cursor: pointer;
  min-width: 150px;
}

.table-container {
  background: white;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  overflow-x: auto;
  margin-bottom: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.users-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}
.users-table th {
  text-align: left;
  padding: 16px;
  background: #f8fafc;
  font-weight: 600;
  color: #475569;
  border-bottom: 2px solid #e2e8f0;
  white-space: nowrap;
}
.users-table td {
  padding: 16px;
  border-bottom: 1px solid #e2e8f0;
  color: #1e293b;
}
.user-row:hover {
  background: #f8fafc;
}

.id-badge {
  font-family: monospace;
  font-size: 12px;
  color: #64748b;
  background: #f1f5f9;
  padding: 4px 8px;
  border-radius: 4px;
}
.name-cell {
  font-weight: 500;
}

.role-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 500;
}
.role-badge.superadmin {
  background: #ede9fe;
  color: #6d28d9;
}
.role-badge.admin {
  background: #fef3c7;
  color: #b45309;
}
.role-badge.finance {
  background: #dcfce7;
  color: #166534;
}

.permission-cell {
  display: flex;
  align-items: center;
  gap: 4px;
}
.permission-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 500;
}
.permission-badge.enabled {
  background: #dcfce7;
  color: #166534;
  border: 1px solid #86efac;
}
.permission-badge.disabled {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
  opacity: 0.8;
}
.custom-indicator {
  font-size: 14px;
  cursor: help;
  color: #f59e0b;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
}
.status-badge.active {
  background: #dcfce7;
  color: #166534;
}
.status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.date-cell {
  color: #64748b;
  font-size: 12px;
  white-space: nowrap;
}

.action-buttons {
  display: flex;
  gap: 6px;
}
.icon-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s;
  background: transparent;
}
.icon-btn.edit {
  color: #2563eb;
}
.icon-btn.edit:hover {
  background: #dbeafe;
}
.icon-btn.activate {
  color: #16a34a;
}
.icon-btn.activate:hover {
  background: #dcfce7;
}
.icon-btn.deactivate {
  color: #dc2626;
}
.icon-btn.deactivate:hover {
  background: #fee2e2;
}
.icon-btn.delete {
  color: #dc2626;
}
.icon-btn.delete:hover {
  background: #fee2e2;
}

.loading-cell,
.empty-cell {
  text-align: center;
  padding: 60px !important;
}
.loading-spinner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #64748b;
}
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}
.empty-icon {
  width: 48px;
  height: 48px;
  color: #cbd5e1;
}
.empty-title {
  font-size: 16px;
  font-weight: 500;
  color: #334155;
  margin: 0;
}
.empty-sub {
  font-size: 14px;
  color: #64748b;
  margin: 0;
}

.pagination-section {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 0;
}
.pagination-info {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: #64748b;
}
.pagination-controls {
  display: flex;
  align-items: center;
  gap: 16px;
}
.page-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  font-size: 13px;
  color: #334155;
  cursor: pointer;
  transition: all 0.2s;
}
.page-btn:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #cbd5e1;
}
.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.page-info {
  font-size: 14px;
  color: #475569;
}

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
}
.modal-container {
  background: white;
  border-radius: 16px;
  width: 90%;
  max-width: 600px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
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

.modal-form {
  padding: 24px;
}
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-bottom: 16px;
}
.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.form-group label {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  font-weight: 500;
  color: #334155;
}
.form-input,
.form-select {
  padding: 10px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.2s;
}
.form-input:focus,
.form-select:focus {
  outline: none;
  border-color: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
}
.field-hint {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  color: #64748b;
}

.permissions-section {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid #e2e8f0;
}
.permissions-section h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 16px;
  font-weight: 600;
  color: #0f172a;
  margin: 0 0 4px 0;
}
.section-hint {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #64748b;
  margin: 0 0 16px 0;
}
.permissions-grid {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 16px;
}
.permission-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px;
  background: #f8fafc;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
}
.permission-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.permission-name {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 500;
  color: #1e293b;
}
.default-hint {
  font-size: 12px;
  color: #64748b;
  margin-left: 24px;
}

/* Toggle Switch Styles */
/* Toggle Switch Styles - Smaller Version */
.switch {
  position: relative;
  display: inline-block;
  width: 40px;
  height: 22px;
  margin-left: 12px;
  flex-shrink: 0;
}

.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #e2e8f0;
  transition: 0.3s;
  border-radius: 34px;
  border: 1px solid #cbd5e1;
}

.slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 2px;
  bottom: 1px;
  background-color: white;
  transition: 0.3s;
  border-radius: 50%;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

input:checked + .slider {
  background-color: #16a34a;
  border-color: #15803d;
}

input:checked + .slider:before {
  transform: translateX(18px);
  background-color: white;
}

input:focus + .slider {
  box-shadow: 0 0 1px #16a34a;
}

.slider.round {
  border-radius: 34px;
}

.slider.round:before {
  border-radius: 50%;
}

/* Hover effect */
.switch:hover .slider {
  background-color: #cbd5e1;
}

.switch:hover input:checked + .slider {
  background-color: #15803d;
}

/* Disabled state */
.switch input:disabled + .slider {
  opacity: 0.5;
  cursor: not-allowed;
}

.custom-permissions-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  background: #fef3c7;
  color: #b45309;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 500;
  margin-bottom: 12px;
}

.info-message {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px;
  background: #eff6ff;
  border-radius: 8px;
  border: 1px solid #bfdbfe;
  color: #1e40af;
  font-size: 13px;
  margin-top: 16px;
}
.info-icon {
  color: #2563eb;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid #e2e8f0;
}

.delete-modal {
  max-width: 400px;
}
.modal-body {
  padding: 32px 24px;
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
  font-size: 16px;
  color: #1e293b;
  margin: 0 0 8px 0;
}
.delete-warning {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  font-size: 14px;
  color: #64748b;
  margin: 0;
}
.modal-footer {
  padding: 20px 24px;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    gap: 16px;
    align-items: flex-start;
  }
  .search-section {
    flex-direction: column;
  }
  .form-row {
    grid-template-columns: 1fr;
  }
  .pagination-section {
    flex-direction: column;
    gap: 16px;
    align-items: flex-start;
  }
  .permission-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .switch {
    margin-left: 0;
  }
}
</style>
