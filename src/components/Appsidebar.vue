<!-- src/components/AppSidebar.vue -->
<script setup>
import { ref, computed } from "vue";

// ✅ IMPORT FONT AWESOME
import { library } from "@fortawesome/fontawesome-svg-core";
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import {
  faHouse, // Dashboard
  faPlusCircle, // Add Remittance
  faMagnifyingGlass, // Payment Records (Search)
  faChartSimple, // Reports (Chart)
  faArrowRightFromBracket, // Logout
  faChevronLeft, // Collapse toggle
  faChevronRight, // Expand toggle
  faUser, // User avatar fallback
  faGear, // Settings/Role Management
  faUsers, // For Role Management
  // ✅ ADD THESE ICONS for Backup & Restore
  faDatabase, // Backup & Restore icon
  faDownload, // Export
  faUpload, // Restore
  faCircleNotch, // Loading spinner
  faFileExport, // Alternative export icon
  faFileImport, // Alternative import icon
} from "@fortawesome/free-solid-svg-icons";

// Add icons to library
library.add(
  faHouse,
  faPlusCircle,
  faMagnifyingGlass,
  faChartSimple,
  faArrowRightFromBracket,
  faChevronLeft,
  faChevronRight,
  faUser,
  faGear,
  faUsers,
  // ✅ ADD THESE
  faDatabase,
  faDownload,
  faUpload,
  faCircleNotch,
  faFileExport,
  faFileImport,
);

const props = defineProps({
  activeTab: { type: String, required: true },
  collapsed: { type: Boolean, default: false },
  user: { type: Object, default: () => ({}) },
  userRole: { type: String, default: "finance" }, // ← ADD THIS
});

const emit = defineEmits(["update:activeTab", "update:collapsed", "logout"]);

// Base tabs available to all users
const baseTabs = [
  {
    id: "dashboard",
    label: "Dashboard",
    icon: "house",
  },
  {
    id: "add-record",
    label: "Add Remittance",
    icon: "plus-circle",
  },
  {
    id: "search",
    label: "Payment Records",
    icon: "magnifying-glass",
  },
  {
    id: "reports",
    label: "Reports",
    icon: "chart-simple",
  },
];

// Role Management tab - only for superadmin
const roleManagementTab = {
  id: "role-management",
  label: "Role Management",
  icon: "users",
};

// ✅ Backup & Restore tab - only for superadmin
const backupRestoreTab = {
  id: "backup-restore",
  label: "Backup & Restore",
  icon: "database", // faDatabase icon
};

// Computed tabs based on user role - with specific order
const tabs = computed(() => {
  const tabsList = [];

  // Base tabs in specific order
  const dashboardTab = baseTabs.find((t) => t.id === "dashboard");
  const addRecordTab = baseTabs.find((t) => t.id === "add-record");
  const searchTab = baseTabs.find((t) => t.id === "search");
  const reportsTab = baseTabs.find((t) => t.id === "reports");

  // Add base tabs in order
  if (dashboardTab) tabsList.push(dashboardTab);
  if (addRecordTab) tabsList.push(addRecordTab);
  if (searchTab) tabsList.push(searchTab);
  if (reportsTab) tabsList.push(reportsTab);

  // Add superadmin-only tabs at the bottom
  if (props.userRole === "superadmin") {
    tabsList.push(roleManagementTab);
    tabsList.push(backupRestoreTab); // ✅ Add Backup & Restore
  }

  return tabsList;
});

// Get role display name
const roleDisplay = computed(() => {
  const roles = {
    superadmin: "superadmin",
    admin: "admin",
    finance: "finance",
  };
  return roles[props.userRole] || props.userRole;
});

// Get role badge color
const roleBadgeClass = computed(() => {
  return (
    {
      superadmin: "role-badge-superadmin",
      admin: "role-badge-admin",
      finance: "role-badge-finance",
    }[props.userRole] || ""
  );
});
</script>

<template>
  <aside
    :class="['sidebar', collapsed ? 'sidebar--collapsed' : 'sidebar--expanded']"
  >
    <!-- Header -->
    <div class="sidebar-header">
      <div class="sidebar-brand">
        <img
          src="/src/assets/USC_LOGO.png"
          alt="USC"
          class="sidebar-logo"
          onerror="
            this.onerror = null;
            this.src =
              'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0id2hpdGUiPjxwYXRoIGQ9Ik0xMiAyQzYuNDggMiAyIDYuNDggMiAxMnM0LjQ4IDEwIDEwIDEwIDEwLTQuNDggMTAtMTBTMTcuNTIgMiAxMiAyem0xIDE1aC0ydi0yaDJ2MnptMC00aC0yVjdoMnY2eiIvPjwvc3ZnPg==';
          "
        />
        <span class="sidebar-brand-name">USC Finance System</span>
      </div>
      <button
        class="sidebar-toggle"
        @click="emit('update:collapsed', !collapsed)"
        :title="collapsed ? 'Expand' : 'Collapse'"
      >
        <FontAwesomeIcon
          :icon="['fas', collapsed ? 'chevron-right' : 'chevron-left']"
          class="icon-sm"
        />
      </button>
    </div>

    <!-- User Info with Role Badge -->
    <div class="sidebar-user">
      <div class="user-avatar">
        <span v-if="user.first_name?.charAt(0)">
          {{ user.first_name.charAt(0).toUpperCase() }}
        </span>
        <FontAwesomeIcon v-else :icon="['fas', 'user']" class="icon-sm" />
      </div>
      <div class="user-info">
        <p class="user-name">{{ user.username || "Officer" }}</p>
        <div class="user-role-container">
          <p class="user-role">{{ user.full_name || "Officer" }}</p>
          <span class="role-badge" :class="roleBadgeClass">{{
            roleDisplay
          }}</span>
        </div>
      </div>
    </div>

    <!-- Nav -->
    <nav class="sidebar-nav">
      <p class="nav-section-label">Menu</p>
      <button
        v-for="tab in tabs"
        :key="tab.id"
        @click="emit('update:activeTab', tab.id)"
        :class="['nav-item', activeTab === tab.id ? 'nav-item--active' : '']"
        :title="collapsed ? tab.label : ''"
      >
        <span class="nav-item-indicator" v-if="activeTab === tab.id"></span>
        <FontAwesomeIcon :icon="['fas', tab.icon]" class="nav-icon icon-md" />
        <span class="nav-label">{{ tab.label }}</span>
        <!-- Tooltip for collapsed -->
        <span class="nav-tooltip">{{ tab.label }}</span>
      </button>
    </nav>

    <!-- Logout -->
    <div class="sidebar-footer">
      <button
        class="nav-item logout-btn"
        @click="emit('logout')"
        :title="collapsed ? 'Logout' : ''"
      >
        <FontAwesomeIcon
          :icon="['fas', 'arrow-right-from-bracket']"
          class="nav-icon icon-md"
        />
        <span class="nav-label">Logout</span>
        <span class="nav-tooltip">Logout</span>
      </button>
    </div>
  </aside>
</template>

<style scoped>
/* ── Sidebar shell ── */
.sidebar {
  display: flex;
  flex-direction: column;
  height: 100vh;
  position: sticky;
  top: 0;
  flex-shrink: 0;
  overflow: hidden;
  background: #0f172a;
  color: #94a3b8;
  transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar--expanded {
  width: 260px; /* Slightly wider to accommodate role badge */
}
.sidebar--collapsed {
  width: 64px;
}

/* ── Header ── */
.sidebar-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 12px;
  height: 56px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  flex-shrink: 0;
  overflow: hidden;
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.sidebar-logo {
  width: 30px;
  height: 30px;
  object-fit: contain;
  flex-shrink: 0;
  border-radius: 6px;
}

.sidebar-brand-name {
  font-size: 13.5px;
  font-weight: 600;
  color: #e2e8f0;
  white-space: nowrap;
  overflow: hidden;
  opacity: 1;
  transition:
    opacity 0.2s,
    width 0.25s;
  width: 140px;
}

.sidebar--collapsed .sidebar-brand-name {
  opacity: 0;
  width: 0;
  pointer-events: none;
}

.sidebar-toggle {
  flex-shrink: 0;
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: #475569;
  cursor: pointer;
  transition:
    background 0.15s,
    color 0.15s;
}
.sidebar-toggle:hover {
  background: rgba(255, 255, 255, 0.07);
  color: #94a3b8;
}

/* ── User info with role badge ── */
.sidebar-user {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  flex-shrink: 0;
  overflow: hidden;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  background: #1e293b;
  border: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 14px;
  font-weight: 600;
  color: #94a3b8;
}

.user-info {
  min-width: 0;
  overflow: hidden;
  opacity: 1;
  transition:
    opacity 0.2s,
    width 0.25s;
  width: 180px;
}
.sidebar--collapsed .user-info {
  opacity: 0;
  width: 0;
  pointer-events: none;
}

.user-name {
  font-size: 13px;
  font-weight: 500;
  color: #e2e8f0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin: 0 0 2px;
}

.user-role-container {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.user-role {
  font-size: 11px;
  color: #64748b;
  white-space: nowrap;
  margin: 0;
}

.role-badge {
  font-size: 9px;
  font-weight: 600;
  padding: 2px 6px;
  border-radius: 4px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  white-space: nowrap;
}

.role-badge-superadmin {
  background: #6b21a5;
  color: #f3e8ff;
  border: 1px solid #9333ea;
}

.role-badge-admin {
  background: #854d0e;
  color: #fef9c3;
  border: 1px solid #ca8a04;
}

.role-badge-finance {
  background: #065f46;
  color: #d1fae5;
  border: 1px solid #059669;
}

/* ── Nav ── */
.sidebar-nav {
  flex: 1;
  padding: 12px 8px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  overflow-y: auto;
  overflow-x: hidden;
}

.nav-section-label {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: #334155;
  padding: 0 8px;
  margin: 0 0 8px;
  white-space: nowrap;
  overflow: hidden;
  opacity: 1;
  transition: opacity 0.2s;
}
.sidebar--collapsed .nav-section-label {
  opacity: 0;
}

.nav-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 9px 8px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  font-size: 13.5px;
  font-family: inherit;
  font-weight: 500;
  text-align: left;
  transition:
    background 0.15s,
    color 0.15s;
  overflow: hidden;
  white-space: nowrap;
}
.nav-item:hover {
  background: rgba(255, 255, 255, 0.06);
  color: #cbd5e1;
}
.nav-item--active {
  background: rgba(14, 165, 233, 0.12);
  color: #38bdf8;
}

/* Active left-border indicator */
.nav-item-indicator {
  position: absolute;
  left: 0;
  top: 6px;
  bottom: 6px;
  width: 3px;
  border-radius: 0 3px 3px 0;
  background: #0ea5e9;
}

.nav-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

.nav-label {
  overflow: hidden;
  opacity: 1;
  transition:
    opacity 0.2s,
    width 0.25s;
  width: 160px;
}
.sidebar--collapsed .nav-label {
  opacity: 0;
  width: 0;
  pointer-events: none;
}

/* Tooltip shown on collapsed hover */
.nav-tooltip {
  display: none;
  position: absolute;
  left: calc(100% + 10px);
  top: 50%;
  transform: translateY(-50%);
  background: #1e293b;
  color: #e2e8f0;
  font-size: 12px;
  font-weight: 500;
  padding: 5px 10px;
  border-radius: 6px;
  white-space: nowrap;
  border: 1px solid rgba(255, 255, 255, 0.08);
  pointer-events: none;
  z-index: 100;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}
.nav-tooltip::before {
  content: "";
  position: absolute;
  right: 100%;
  top: 50%;
  transform: translateY(-50%);
  border: 5px solid transparent;
  border-right-color: #1e293b;
}
.sidebar--collapsed .nav-item:hover .nav-tooltip {
  display: block;
}

/* ── Footer ── */
.sidebar-footer {
  padding: 8px 8px 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
  flex-shrink: 0;
}

.logout-btn {
  color: #475569;
}
.logout-btn:hover {
  color: #f87171;
  background: rgba(248, 113, 113, 0.08);
}

/* Icon size utilities */
.icon-sm {
  width: 16px;
  height: 16px;
}

.icon-md {
  width: 18px;
  height: 18px;
}

.icon-lg {
  width: 24px;
  height: 24px;
}

/* Scrollbar styling */
.sidebar-nav::-webkit-scrollbar {
  width: 4px;
}

.sidebar-nav::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar-nav::-webkit-scrollbar-thumb {
  background: #334155;
  border-radius: 4px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
  background: #475569;
}
</style>
