<!-- src/components/AppSidebar.vue -->
<script setup>
import { ref } from "vue";

const props = defineProps({
  activeTab: { type: String, required: true },
  collapsed: { type: Boolean, default: false },
  user: { type: Object, default: () => ({}) },
});

const emit = defineEmits(["update:activeTab", "update:collapsed", "logout"]);

const tabs = [
  {
    id: "dashboard",
    label: "Dashboard",
    icon: "M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6",
  },
  {
    id: "add-record",
    label: "Add Remittance",
    icon: "M12 6v6m0 0v6m0-6h6m-6 0H6",
  },
  {
    id: "search",
    label: "Payment Records",
    icon: "M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z",
  },
  {
    id: "reports",
    label: "Reports",
    icon: "M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z",
  },
];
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
        <span class="sidebar-brand-name">USC Finance</span>
      </div>
      <button
        class="sidebar-toggle"
        @click="emit('update:collapsed', !collapsed)"
        :title="collapsed ? 'Expand' : 'Collapse'"
      >
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path v-if="!collapsed" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
          <path v-else d="M13 5l7 7-7 7M5 5l7 7-7 7" />
        </svg>
      </button>
    </div>

    <!-- User Info -->
    <div class="sidebar-user">
      <div class="user-avatar">
        <span>{{ user.first_name?.charAt(0)?.toUpperCase() || "O" }}</span>
      </div>
      <div class="user-info">
        <p class="user-name">{{ user.username || "Officer" }}</p>
        <p class="user-role">{{ user.full_name || "Officer" }}</p>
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
        <svg
          class="nav-icon"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path :d="tab.icon" />
        </svg>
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
        <svg
          class="nav-icon"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <path
            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
          />
        </svg>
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
  flex-shrink: 0; /* CRITICAL: prevents sidebar from being squished */
  overflow: hidden;
  background: #0f172a;
  color: #94a3b8;
  transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  /* No min/max-width here — controlled by modifier classes below */
}

.sidebar--expanded {
  width: 240px;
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
  min-width: 0; /* allows text truncation */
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
.sidebar-toggle svg {
  width: 16px;
  height: 16px;
}
.sidebar-toggle:hover {
  background: rgba(255, 255, 255, 0.07);
  color: #94a3b8;
}

/* ── User info ── */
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
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: #1e293b;
  border: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 13px;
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
  width: 160px;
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
  margin: 0;
}
.user-role {
  font-size: 11px;
  color: #475569;
  white-space: nowrap;
  margin: 2px 0 0;
}

/* ── Nav ── */
.sidebar-nav {
  flex: 1;
  padding: 12px 8px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  overflow: hidden;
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
</style>
