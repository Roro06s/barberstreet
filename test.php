<?php
/**
 * Page principale - Salon de coiffure BARBER STREET
 * Version moderne avec dashboard SaaS
 */

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Gestion des clients pour un salon de coiffure">
  <meta name="author" content="Romain Sonigo">
  <meta name="keywords" content="salon de coiffure, gestion clients, fidélité, coiffure, salon beauté">
  <meta name="copyright" content="BARBER STREET">
  <meta name="robots" content="index, follow">
  <meta name="googlebot" content="index, follow">
  <meta name="theme-color" content="#6366f1">

  <link rel="icon" type="image/x-icon" href="images/Logo-6.png">

  <title>BarberStreet - Gestion Salon</title>

  <!-- Bootstrap 5.3.0 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>

<!-- CSS MODERNE SAAS -->
<style>
/* =========================================================
   BARBER STREET · Modern SaaS Dashboard Design
   ========================================================= */

:root {
  /* Couleurs principales */
  --primary: #6366f1;
  --primary-dark: #4f46e5;
  --primary-light: #818cf8;
  --secondary: #8b5cf6;
  --accent: #f59e0b;
  --success: #10b981;
  --danger: #ef4444;
  --warning: #f59e0b;
  --info: #3b82f6;
  
  /* Neutres */
  --gray-50: #f9fafb;
  --gray-100: #f3f4f6;
  --gray-200: #e5e7eb;
  --gray-300: #d1d5db;
  --gray-400: #9ca3af;
  --gray-500: #6b7280;
  --gray-600: #4b5563;
  --gray-700: #374151;
  --gray-800: #1f2937;
  --gray-900: #111827;
  
  /* Sidebar */
  --sidebar-bg: #0f172a;
  --sidebar-hover: #1e293b;
  --sidebar-active: #334155;
  --sidebar-width: 280px;
  
  /* Effets */
  --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
  --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
  --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
  --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
  --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  
  --radius-sm: 6px;
  --radius: 8px;
  --radius-lg: 12px;
  --radius-xl: 16px;
  
  --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

/* ===== Reset & Base ===== */
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

html, body {
  height: 100%;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}

body {
  background: var(--gray-50);
  color: var(--gray-900);
  overflow-x: hidden;
}

/* ===== Layout Principal ===== */
.app-container {
  display: flex;
  min-height: 100vh;
}

/* ===== SIDEBAR ===== */
.sidebar {
  width: var(--sidebar-width);
  background: var(--sidebar-bg);
  color: white;
  position: fixed;
  left: 0;
  top: 0;
  bottom: 0;
  z-index: 1000;
  display: flex;
  flex-direction: column;
  transition: var(--transition);
  box-shadow: var(--shadow-lg);
}

.sidebar-header {
  padding: 24px 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  display: flex;
  align-items: center;
  gap: 12px;
}

.sidebar-logo {
  width: 56px;
  height: 56px;
  border-radius: 12px;
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  display: grid;
  place-items: center;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
  overflow: hidden;
}

.sidebar-logo img {
  width: 58px;
  height: 58px;
  object-fit: contain;
  display: block;
}

.sidebar-title {
  font-size: 18px;
  font-weight: 700;
  line-height: 1.2;
}

.sidebar-subtitle {
  font-size: 12px;
  color: var(--gray-400);
  font-weight: 500;
}

.sidebar-nav {
  flex: 1;
  padding: 20px 12px;
  overflow-y: auto;
}

.nav-section {
  margin-bottom: 24px;
}

.nav-section-title {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--gray-400);
  padding: 0 12px;
  margin-bottom: 8px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-radius: var(--radius);
  color: var(--gray-300);
  text-decoration: none;
  font-weight: 500;
  font-size: 14px;
  margin-bottom: 4px;
  transition: var(--transition);
  cursor: pointer;
  border: none;
  background: transparent;
  width: 100%;
  text-align: left;
}

.nav-item:hover {
  background: var(--sidebar-hover);
  color: white;
}

.nav-item.active {
  background: var(--sidebar-active);
  color: white;
}

.nav-item i {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
}

.nav-item .badge {
  margin-left: auto;
  font-size: 11px;
  padding: 2px 8px;
  border-radius: 12px;
}

.sidebar-footer {
  padding: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: rgba(255, 255, 255, 0.05);
  border-radius: var(--radius);
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  display: grid;
  place-items: center;
  font-weight: 700;
  font-size: 16px;
}

.user-details {
  flex: 1;
  min-width: 0;
}

.user-name {
  font-weight: 600;
  font-size: 14px;
  color: white;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-role {
  font-size: 12px;
  color: var(--gray-400);
}

/* ===== MAIN CONTENT ===== */
.main-content {
  flex: 1;
  margin-left: var(--sidebar-width);
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* ===== HEADER ===== */
.main-header {
  background: white;
  border-bottom: 1px solid var(--gray-200);
  padding: 20px 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: var(--shadow-sm);
}

.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.page-title-header {
  font-size: 24px;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0;
}

.breadcrumb-custom {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: var(--gray-500);
}

.header-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.header-search {
  position: relative;
  width: 300px;
  display: flex;
  align-items: center;
}

.header-search input {
  width: 100%;
  padding: 10px 16px 10px 40px;
  border: 1px solid var(--gray-300);
  border-radius: var(--radius-lg);
  font-size: 14px;
  transition: var(--transition);
  background: var(--gray-50);
}

.header-search input:focus {
  outline: none;
  border-color: var(--primary);
  background: white;
  box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.header-search svg {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--gray-400);
  width: 18px;
  height: 18px;
  pointer-events: none;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-icon-btn {
  width: 40px;
  height: 40px;
  border-radius: var(--radius);
  border: none;
  background: var(--gray-100);
  color: var(--gray-600);
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: var(--transition);
  position: relative;
  flex-shrink: 0;
  overflow: hidden;
}

.header-icon-btn:hover {
  background: var(--gray-200);
  color: var(--gray-900);
}

.header-icon-btn .badge {
  position: absolute;
  top: -4px;
  right: -4px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: var(--danger);
  color: white;
  font-size: 10px;
  font-weight: 700;
  display: grid;
  place-items: center;
}

/* Style spécifique pour la météo */
#weather {
  width: auto;
  min-width: 80px;
  padding: 0 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

#weather img {
  width: 24px;
  height: 24px;
  flex-shrink: 0;
}

#weather svg {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
}

/* ===== CONTENT AREA ===== */
.content-area {
  flex: 1;
  padding: 32px;
}

/* ===== STATS CARDS ===== */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 24px;
  margin-bottom: 32px;
}

.stat-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 24px;
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
  opacity: 0;
  transition: var(--transition);
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
}

.stat-card:hover::before {
  opacity: 1;
}

.stat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: var(--radius);
  display: grid;
  place-items: center;
  font-size: 24px;
}

.stat-icon.primary {
  background: rgba(99, 102, 241, 0.1);
  color: var(--primary);
}

.stat-icon.success {
  background: rgba(16, 185, 129, 0.1);
  color: var(--success);
}

.stat-icon.warning {
  background: rgba(245, 158, 11, 0.1);
  color: var(--warning);
}

.stat-icon.info {
  background: rgba(59, 130, 246, 0.1);
  color: var(--info);
}

.stat-icon.secondary {
  background: rgba(139, 92, 246, 0.1);
  color: var(--secondary);
}

.stat-trend {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 6px;
}

.stat-trend.up {
  background: rgba(16, 185, 129, 0.1);
  color: var(--success);
}

.stat-trend.down {
  background: rgba(239, 68, 68, 0.1);
  color: var(--danger);
}

.stat-body {
  margin-bottom: 8px;
}

.stat-value {
  font-size: 32px;
  font-weight: 700;
  color: var(--gray-900);
  line-height: 1.2;
}

.stat-label {
  font-size: 14px;
  color: var(--gray-600);
  font-weight: 500;
  margin-top: 4px;
}

.stat-footer {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--gray-500);
  padding-top: 12px;
  border-top: 1px solid var(--gray-100);
}

/* ===== SECTION CARDS ===== */
.section-card {
  background: white;
  border-radius: var(--radius-lg);
  padding: 24px;
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
  margin-bottom: 24px;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--gray-200);
}

.section-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--gray-900);
  display: flex;
  align-items: center;
  gap: 12px;
}

.section-title i {
  width: 24px;
  height: 24px;
  color: var(--primary);
}

.section-actions {
  display: flex;
  gap: 12px;
}

/* ===== FORMS MODERNES ===== */
.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
  margin-bottom: 24px;
}

.form-group-modern {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-label-modern {
  font-size: 14px;
  font-weight: 600;
  color: var(--gray-700);
  display: flex;
  align-items: center;
  gap: 6px;
}

.form-label-modern.required::after {
  content: '*';
  color: var(--danger);
}

.form-input-modern {
  padding: 12px 16px;
  border: 1px solid var(--gray-300);
  border-radius: var(--radius);
  font-size: 14px;
  transition: var(--transition);
  background: white;
  color: var(--gray-900);
}

.form-input-modern:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.form-input-modern::placeholder {
  color: var(--gray-400);
}

/* ===== BOUTONS MODERNES ===== */
.btn-modern {
  padding: 12px 24px;
  border-radius: var(--radius);
  font-weight: 600;
  font-size: 14px;
  border: none;
  cursor: pointer;
  transition: var(--transition);
  display: inline-flex;
  align-items: center;
  gap: 8px;
  justify-content: center;
  text-decoration: none;
  white-space: nowrap;
}

.btn-modern:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-modern i {
  width: 18px;
  height: 18px;
}

.btn-primary {
  background: var(--primary);
  color: white;
  box-shadow: 0 1px 2px rgba(99, 102, 241, 0.2);
}

.btn-primary:hover:not(:disabled) {
  background: var(--primary-dark);
  box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
  transform: translateY(-1px);
}

.btn-secondary {
  background: var(--gray-200);
  color: var(--gray-700);
}

.btn-secondary:hover:not(:disabled) {
  background: var(--gray-300);
}

.btn-success {
  background: var(--success);
  color: white;
}

.btn-success:hover:not(:disabled) {
  background: #059669;
  transform: translateY(-1px);
}

.btn-danger {
  background: var(--danger);
  color: white;
}

.btn-danger:hover:not(:disabled) {
  background: #dc2626;
  transform: translateY(-1px);
}

.btn-warning {
  background: var(--warning);
  color: white;
}

.btn-warning:hover:not(:disabled) {
  background: #d97706;
  transform: translateY(-1px);
}

.btn-outline {
  background: transparent;
  border: 1px solid var(--gray-300);
  color: var(--gray-700);
}

.btn-outline:hover:not(:disabled) {
  background: var(--gray-50);
  border-color: var(--gray-400);
}

.btn-sm {
  padding: 8px 16px;
  font-size: 13px;
}

.btn-lg {
  padding: 14px 28px;
  font-size: 16px;
}

.btn-group-modern {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  justify-content: center;
}

/* ===== CLIENTS GRID ===== */
.clients-grid-modern {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
  gap: 24px;
}

.client-card-modern {
  background: white;
  border-radius: var(--radius-lg);
  padding: 24px;
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.client-card-modern::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 4px;
  height: 100%;
  background: linear-gradient(180deg, var(--primary), var(--secondary));
  opacity: 0;
  transition: var(--transition);
}

.client-card-modern:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
}

.client-card-modern:hover::before {
  opacity: 1;
}

.client-card-modern.vip {
  border-color: var(--warning);
}

.client-card-modern.vip::before {
  background: linear-gradient(180deg, var(--warning), var(--accent));
  opacity: 1;
}

.client-header-modern {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--gray-100);
}

.client-avatar-modern {
  width: 56px;
  height: 56px;
  border-radius: 12px;
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  display: grid;
  place-items: center;
  font-weight: 700;
  font-size: 20px;
  color: white;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
}

.client-info-header {
  flex: 1;
  min-width: 0;
}

.client-name-modern {
  font-size: 18px;
  font-weight: 700;
  color: var(--gray-900);
  margin-bottom: 4px;
}

.client-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.loyalty-badge-modern {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 12px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
}

.loyalty-badge-modern.gold {
  background: rgba(245, 158, 11, 0.1);
  color: var(--warning);
}

.loyalty-badge-modern.silver {
  background: rgba(156, 163, 175, 0.2);
  color: var(--gray-600);
}

.loyalty-badge-modern.bronze {
  background: rgba(217, 119, 6, 0.1);
  color: #d97706;
}

.loyalty-badge-modern.standard {
  background: rgba(99, 102, 241, 0.1);
  color: var(--primary);
}

.promo-badge-modern {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
  background: rgba(245, 158, 11, 0.1);
  color: var(--warning);
  cursor: pointer;
  transition: var(--transition);
}

.promo-badge-modern:hover {
  background: rgba(245, 158, 11, 0.2);
  transform: scale(1.05);
}

.promo-count {
  background: var(--warning);
  color: white;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 10px;
}

.client-details-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  margin-bottom: 16px;
}

.detail-item-modern {
  background: var(--gray-50);
  padding: 12px;
  border-radius: var(--radius);
  border: 1px solid var(--gray-200);
}

.detail-label {
  font-size: 12px;
  color: var(--gray-600);
  margin-bottom: 4px;
  font-weight: 500;
}

.detail-value {
  font-size: 16px;
  font-weight: 700;
  color: var(--gray-900);
}

.loyalty-progress-modern {
  margin: 16px 0;
}

.progress-label {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  font-size: 13px;
  color: var(--gray-600);
}

.progress-bar-modern {
  height: 8px;
  background: var(--gray-200);
  border-radius: 999px;
  overflow: hidden;
  position: relative;
}

.progress-fill-modern {
  height: 100%;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
  border-radius: 999px;
  transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
}

.progress-fill-modern::after {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
  animation: shimmer 2s infinite;
}

@keyframes shimmer {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(100%);
  }
}

.client-actions-modern {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

/* ===== EMPTY STATE ===== */
.empty-state-modern {
  text-align: center;
  padding: 64px 32px;
  background: white;
  border-radius: var(--radius-lg);
  border: 2px dashed var(--gray-300);
}

.empty-icon {
  width: 80px;
  height: 80px;
  margin: 0 auto 24px;
  background: var(--gray-100);
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 40px;
  color: var(--gray-400);
}

.empty-title {
  font-size: 20px;
  font-weight: 700;
  color: var(--gray-900);
  margin-bottom: 8px;
}

.empty-text {
  font-size: 14px;
  color: var(--gray-600);
  margin-bottom: 24px;
}

/* ===== ALERTS ===== */
.alert-modern {
  position: fixed;
  top: 24px;
  right: 24px;
  max-width: 400px;
  background: white;
  border-radius: var(--radius-lg);
  padding: 16px 20px;
  box-shadow: var(--shadow-xl);
  border-left: 4px solid;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  z-index: 9999;
  transform: translateX(500px);
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.alert-modern.show {
  transform: translateX(0);
}

.alert-modern.success {
  border-left-color: var(--success);
}

.alert-modern.warning {
  border-left-color: var(--warning);
}

.alert-modern.danger {
  border-left-color: var(--danger);
}

.alert-modern.info {
  border-left-color: var(--info);
}

.alert-icon {
  width: 24px;
  height: 24px;
  flex-shrink: 0;
}

.alert-content {
  flex: 1;
}

.alert-title {
  font-weight: 600;
  font-size: 14px;
  margin-bottom: 4px;
  color: var(--gray-900);
}

.alert-message {
  font-size: 13px;
  color: var(--gray-600);
}

/* ===== MODALS MODERNES ===== */
.modal-content {
  border: none;
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-xl);
}

.modal-header {
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  color: white;
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 24px;
  border-bottom: none;
}

.modal-title {
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 12px;
}

.modal-body {
  padding: 24px;
}

.modal-footer {
  padding: 20px 24px;
  border-top: 1px solid var(--gray-200);
  background: var(--gray-50);
  border-radius: 0 0 var(--radius-xl) var(--radius-xl);
}

/* ===== AUTH OVERLAY ===== */
body.locked {
  overflow: hidden;
}

#authOverlay {
  position: fixed;
  inset: 0;
  z-index: 10000;
  background: rgba(15, 23, 42, 0.95);
  backdrop-filter: blur(8px);
  display: none;
  align-items: center;
  justify-content: center;
  animation: fadeIn 0.3s ease;
}

#authOverlay.show {
  display: flex;
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

.auth-card-modern {
  width: min(90vw, 480px);
  background: white;
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-xl);
  overflow: hidden;
  animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(40px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.auth-header-modern {
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  color: white;
  padding: 32px 24px;
  text-align: center;
}

.auth-logo-modern {
  width: 80px;
  height: 80px;
  margin: 0 auto 16px;
  background: white;
  border-radius: 20px;
  display: grid;
  place-items: center;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
}

.auth-logo-modern img {
  width: 60px;
  height: 60px;
  object-fit: contain;
}

.auth-title {
  font-size: 24px;
  font-weight: 700;
  margin-bottom: 8px;
}

.auth-subtitle {
  font-size: 14px;
  opacity: 0.9;
}

.auth-body-modern {
  padding: 32px 24px;
}

.auth-footer-modern {
  padding: 20px 24px;
  background: var(--gray-50);
  border-top: 1px solid var(--gray-200);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

/* ===== SCROLLBAR ===== */
::-webkit-scrollbar {
  width: 10px;
  height: 10px;
}

::-webkit-scrollbar-track {
  background: var(--gray-100);
}

::-webkit-scrollbar-thumb {
  background: var(--gray-400);
  border-radius: 5px;
}

::-webkit-scrollbar-thumb:hover {
  background: var(--gray-500);
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1024px) {
  .sidebar {
    transform: translateX(-100%);
  }
  
  .sidebar.open {
    transform: translateX(0);
  }
  
  .main-content {
    margin-left: 0;
  }
  
  .mobile-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
  }
  
  .mobile-overlay.show {
    display: block;
  }
  
  .mobile-menu-btn {
    display: grid !important;
  }
}

@media (max-width: 768px) {
  .content-area {
    padding: 20px;
  }
  
  .main-header {
    padding: 16px 20px;
  }
  
  .header-search {
    display: none;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .clients-grid-modern {
    grid-template-columns: 1fr;
  }
  
  .form-grid {
    grid-template-columns: 1fr;
  }
}

/* ===== MOBILE MENU BUTTON ===== */
.mobile-menu-btn {
  display: none;
  width: 40px;
  height: 40px;
  border-radius: var(--radius);
  border: none;
  background: var(--gray-100);
  color: var(--gray-600);
  place-items: center;
  cursor: pointer;
}

@media (max-width: 1024px) {
  .mobile-menu-btn {
    display: grid;
  }
}

/* ===== SCROLL TO TOP ===== */
#scrollTopBtn {
  position: fixed;
  bottom: 32px;
  right: 32px;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), var(--secondary));
  color: white;
  border: none;
  box-shadow: var(--shadow-lg);
  cursor: pointer;
  display: grid;
  place-items: center;
  opacity: 0;
  visibility: hidden;
  transition: var(--transition);
  z-index: 100;
}

#scrollTopBtn.show {
  opacity: 1;
  visibility: visible;
}

#scrollTopBtn:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-xl);
}

/* ===== UTILITIES ===== */
.text-muted {
  color: var(--gray-600) !important;
}

.text-success {
  color: var(--success) !important;
}

.text-danger {
  color: var(--danger) !important;
}

.text-warning {
  color: var(--warning) !important;
}

.fw-bold {
  font-weight: 700 !important;
}

.mb-0 {
  margin-bottom: 0 !important;
}

/* ===== IMPRESSION CARTE ===== */
#printArea {
  display: none;
}

@media print {
  @page {
    size: A4;
    margin: 0;
  }
  
  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  
  body * {
    visibility: hidden !important;
  }
  
  #printArea,
  #printArea * {
    visibility: visible !important;
  }
  
  #printArea {
    position: fixed;
    inset: 0;
    display: grid !important;
    place-items: center;
    background: white;
  }
  
  .card-sheet {
    width: 210mm;
    height: 297mm;
    display: grid;
    place-items: center;
  }
  
  .loyalty-card {
    width: 85mm;
    height: 55mm;
    border-radius: 6mm;
    color: #222;
    display: grid;
    grid-template-rows: auto 1fr auto;
    padding: 4mm 6mm;
    background: linear-gradient(135deg, #ffd700 0%, #f6c90e 40%, #d4af37 100%);
    border: 0.9mm solid #d4af37;
    box-shadow: 0 0 0 0.8mm rgba(212, 175, 55, 0.5) inset;
  }
  
  .lc-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-weight: 800;
    font-size: 12pt;
  }
  
  .lc-brand {
    display: flex;
    align-items: center;
    gap: 4mm;
  }
  
  .lc-logo {
    width: 10mm;
    height: 10mm;
    border-radius: 50%;
    background: #111;
    display: grid;
    place-items: center;
  }
  
  .lc-body {
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 3mm;
    margin-top: 2mm;
    font-size: 9pt;
    line-height: 1.28;
  }
  
  .lc-col h6 {
    margin: 0 0 1mm 0;
    font-size: 8pt;
    text-transform: uppercase;
    letter-spacing: 0.6px;
  }
  
  .lc-item b {
    font-weight: 800;
  }
  
  .lc-item + .lc-item {
    margin-top: 0.8mm;
  }
  
  .lc-visit-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 1.2mm;
    margin-top: 1mm;
  }
  
  .lc-stamp {
    height: 8mm;
    border-radius: 2mm;
    display: grid;
    place-items: center;
    font-size: 7pt;
    background: #fff59d;
    border: 0.42mm solid #d4af37;
  }
  
  .lc-footer {
    margin-top: 1.5mm;
    font-size: 8pt;
  }
}

/* ===== ANIMATIONS DÉSACTIVABLES ===== */
.pause-animations,
.pause-animations *,
.pause-animations *::before,
.pause-animations *::after {
  animation: none !important;
  transition: none !important;
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
  }
}
</style>

</head>

<body class="locked">
  <!-- Auth Overlay -->
  <div id="authOverlay" aria-modal="true" role="dialog">
    <div class="auth-card-modern">
      <div class="auth-header-modern">
        <div class="auth-logo-modern">
          <img src="images/Logo-5.png" alt="Barber STREET">
        </div>
        <h2 class="auth-title">BARBER STREET</h2>
        <p class="auth-subtitle">Gestion de salon de coiffure</p>
      </div>
      <div class="auth-body-modern">
        <form id="authForm" autocomplete="off">
          <div class="form-group-modern mb-3">
            <label class="form-label-modern">Identifiant</label>
            <input type="text" class="form-input-modern" id="authUser" placeholder="Votre identifiant" required>
          </div>
          <div class="form-group-modern mb-3">
            <label class="form-label-modern">Mot de passe</label>
            <input type="password" class="form-input-modern" id="authPass" placeholder="Votre mot de passe" required>
          </div>
          <button type="submit" class="btn-modern btn-primary w-100 btn-lg">
            <i data-lucide="lock"></i>
            Se connecter
          </button>
        </form>
      </div>
      <div class="auth-footer-modern">
        <span class="text-muted" style="font-size: 13px;">Accès réservé au personnel</span>
        <button type="button" id="resetAccessBtn" class="btn-modern btn-outline btn-sm">
          <i data-lucide="refresh-cw"></i>
          Réinitialiser
        </button>
      </div>
    </div>
  </div>

  <!-- Overlay mobile -->
  <div class="mobile-overlay" id="mobileOverlay"></div>

  <div class="app-container">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <div class="sidebar-logo">
          <img src="images/Logo-6.png" alt="BARBER STREET">
        </div>
        <div>
          <div class="sidebar-title">BarberStreet</div>
          <div class="sidebar-subtitle">Gestion Salon</div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <div class="nav-section">
          <div class="nav-section-title">Menu Principal</div>
          <button class="nav-item active" data-section="dashboard">
            <i data-lucide="layout-dashboard"></i>
            <span>Tableau de bord</span>
          </button>
          <button class="nav-item" data-section="clients">
            <i data-lucide="users"></i>
            <span>Liste des clients</span>
          </button>
          <button class="nav-item" data-section="add-client">
            <i data-lucide="user-plus"></i>
            <span>Ajouter un client</span>
          </button>
        </div>

        <div class="nav-section">
          <div class="nav-section-title">Actions</div>
          <button class="nav-item" data-bs-toggle="modal" data-bs-target="#topClientsModal">
            <i data-lucide="trophy"></i>
            <span>Top 5 clients</span>
          </button>
          <button class="nav-item" onclick="exportClients()">
            <i data-lucide="download"></i>
            <span>Exporter données</span>
          </button>
          <button class="nav-item" data-bs-toggle="modal" data-bs-target="#modeEmploiModal">
            <i data-lucide="book-open"></i>
            <span>Mode d'emploi</span>
          </button>
        </div>

        <div class="nav-section">
          <div class="nav-section-title">Système</div>
          <button class="nav-item" id="logoutBtn">
            <i data-lucide="log-out"></i>
            <span>Déconnexion</span>
          </button>
        </div>
      </nav>

      <div class="sidebar-footer">
        <div class="user-info">
          <div class="user-avatar">AD</div>
          <div class="user-details">
            <div class="user-name">Admin</div>
            <div class="user-role">Gestionnaire</div>
          </div>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <!-- Header -->
      <header class="main-header">
        <div class="header-left">
          <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i data-lucide="menu"></i>
          </button>
          <div>
            <h1 class="page-title-header mb-0">Tableau de bord</h1>
            <div class="breadcrumb-custom">
              <span>Accueil</span>
              <i data-lucide="chevron-right" style="width: 14px; height: 14px;"></i>
              <span>Dashboard</span>
            </div>
          </div>
        </div>

        <div class="header-right">
          <div class="header-search">
            <i data-lucide="search"></i>
            <input type="text" id="searchInput" placeholder="Rechercher un client...">
          </div>

          <div class="header-actions">
            <button class="header-icon-btn" title="Notifications">
              <i data-lucide="bell"></i>
            </button>
            <div class="header-icon-btn" id="weather" title="Météo">
              <i data-lucide="cloud"></i>
            </div>
          </div>
        </div>
      </header>

      <!-- Content Area -->
      <div class="content-area">
        <!-- Section Dashboard -->
        <div id="section-dashboard" class="content-section">
          <!-- Stats Cards -->
          <div class="stats-grid">
            <div class="stat-card">
              <div class="stat-header">
                <div class="stat-icon primary">
                  <i data-lucide="users"></i>
                </div>
                <div class="stat-trend up">
                  <i data-lucide="trending-up" style="width: 14px; height: 14px;"></i>
                  12%
                </div>
              </div>
              <div class="stat-body">
                <div class="stat-value" id="totalClients">0</div>
                <div class="stat-label">Clients Total</div>
              </div>
              <div class="stat-footer">
                <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                <span id="currentYear"></span>
              </div>
            </div>

            <div class="stat-card">
              <div class="stat-header">
                <div class="stat-icon success">
                  <i data-lucide="crown"></i>
                </div>
                <div class="stat-trend up">
                  <i data-lucide="trending-up" style="width: 14px; height: 14px;"></i>
                  8%
                </div>
              </div>
              <div class="stat-body">
                <div class="stat-value" id="vipClients">0</div>
                <div class="stat-label">Clients VIP</div>
              </div>
              <div class="stat-footer">
                <i data-lucide="star" style="width: 14px; height: 14px;"></i>
                <span>Avec promotions</span>
              </div>
            </div>

            <div class="stat-card">
              <div class="stat-header">
                <div class="stat-icon warning">
                  <i data-lucide="scissors"></i>
                </div>
                <div class="stat-trend up">
                  <i data-lucide="trending-up" style="width: 14px; height: 14px;"></i>
                  15%
                </div>
              </div>
              <div class="stat-body">
                <div class="stat-value" id="totalVisits">0</div>
                <div class="stat-label">Prestations</div>
              </div>
              <div class="stat-footer">
                <i data-lucide="activity" style="width: 14px; height: 14px;"></i>
                <span>Réalisées</span>
              </div>
            </div>

            <div class="stat-card">
              <div class="stat-header">
                <div class="stat-icon info">
                  <i data-lucide="percent"></i>
                </div>
              </div>
              <div class="stat-body">
                <div class="stat-value"><span id="averageLoyalty">0</span>%</div>
                <div class="stat-label">Fidélité Moyenne</div>
              </div>
              <div class="stat-footer">
                <i data-lucide="trending-up" style="width: 14px; height: 14px;"></i>
                <span>Taux global</span>
              </div>
            </div>

            <div class="stat-card">
              <div class="stat-header">
                <div class="stat-icon secondary">
                  <i data-lucide="euro"></i>
                </div>
                <div class="stat-trend up">
                  <i data-lucide="trending-up" style="width: 14px; height: 14px;"></i>
                  23%
                </div>
              </div>
              <div class="stat-body">
                <div class="stat-value" id="totalRevenue">0 €</div>
                <div class="stat-label">Chiffre d'Affaires</div>
              </div>
              <div class="stat-footer">
                <i data-lucide="calendar" style="width: 14px; height: 14px;"></i>
                <span id="currentYear2"></span>
              </div>
            </div>
          </div>

          <!-- Date Time Card -->
          <div class="section-card">
            <div style="text-align: center;">
              <div style="font-size: 32px; font-weight: 700; color: var(--primary); margin-bottom: 8px;">
                <i data-lucide="clock" style="width: 32px; height: 32px;"></i>
              </div>
              <div id="dateTime" style="font-size: 18px; font-weight: 600; color: var(--gray-700);"></div>
            </div>
          </div>
        </div>

        <!-- Section Clients -->
        <div id="section-clients" class="content-section" style="display: none;">
          <div class="section-card">
            <div class="section-header">
              <h2 class="section-title">
                <i data-lucide="users"></i>
                Liste des clients
              </h2>
              <div class="section-actions">
                <div id="searchResults" style="display: none; padding: 8px 16px; background: var(--gray-100); border-radius: var(--radius); font-size: 14px; font-weight: 600; color: var(--gray-700);"></div>
              </div>
            </div>

            <div id="searchResultsGrid" class="clients-grid-modern" style="display: none;"></div>
            <div id="clientsContainer" class="clients-grid-modern"></div>
            
            <div id="emptyState" class="empty-state-modern">
              <div class="empty-icon">
                <i data-lucide="users"></i>
              </div>
              <h3 class="empty-title">Aucun client enregistré</h3>
              <p class="empty-text">Commencez par ajouter votre premier client</p>
              <button class="btn-modern btn-primary" onclick="navigateToSection('add-client')">
                <i data-lucide="user-plus"></i>
                Ajouter un client
              </button>
            </div>
          </div>
        </div>

        <!-- Section Add Client -->
        <div id="section-add-client" class="content-section" style="display: none;">
          <div class="section-card">
            <div class="section-header">
              <h2 class="section-title" id="formTitle">
                <i data-lucide="user-plus"></i>
                Ajouter un nouveau client
              </h2>
            </div>

            <div class="form-grid">
              <div class="form-group-modern">
                <label class="form-label-modern required">Prénom</label>
                <input type="text" id="clientPrenom" class="form-input-modern" placeholder="Prénom du client">
              </div>

              <div class="form-group-modern">
                <label class="form-label-modern required">Nom</label>
                <input type="text" id="clientNom" class="form-input-modern" placeholder="Nom du client">
              </div>

              <div class="form-group-modern">
                <label class="form-label-modern">Email</label>
                <input type="email" id="clientEmail" class="form-input-modern" placeholder="email@exemple.com">
              </div>

              <div class="form-group-modern">
                <label class="form-label-modern">Téléphone</label>
                <input type="tel" id="clientPhone" class="form-input-modern" placeholder="06 12 34 56 78">
              </div>

              <div class="form-group-modern">
                <label class="form-label-modern">Nombre de visites</label>
                <input type="number" id="clientVisits" class="form-input-modern" placeholder="0" min="0">
              </div>

              <div class="form-group-modern">
                <label class="form-label-modern">Montant dépensé (€)</label>
                <input type="number" id="clientSpent" class="form-input-modern" placeholder="0.00" min="0" step="0.01">
              </div>
            </div>

            <div class="btn-group-modern">
              <button onclick="addClient()" type="button" class="btn-modern btn-primary" id="formButton">
                <i data-lucide="user-plus"></i>
                Ajouter le client
              </button>
              <button onclick="cancelEdit()" type="button" class="btn-modern btn-secondary" id="cancelButton" style="display: none;">
                <i data-lucide="x"></i>
                Annuler
              </button>
              <button onclick="clearForm()" type="button" class="btn-modern btn-outline">
                <i data-lucide="eraser"></i>
                Effacer le formulaire
              </button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Alert -->
  <div id="alert" class="alert-modern">
    <div class="alert-icon">
      <i data-lucide="check-circle"></i>
    </div>
    <div class="alert-content">
      <div class="alert-title">Succès</div>
      <div class="alert-message"></div>
    </div>
  </div>

  <!-- Scroll to top -->
  <button type="button" id="scrollTopBtn" title="Retour en haut">
    <i data-lucide="arrow-up"></i>
  </button>

  <!-- Print Area -->
  <div id="printArea" aria-hidden="true"></div>

  <!-- Modal Mode d'emploi -->
  <div class="modal fade" id="modeEmploiModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i data-lucide="book-open"></i>
            Mode d'emploi - BARBER STREET
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" style="background: white; color: var(--gray-800);">
          <div class="mb-4">
            <h6 style="color: var(--primary); font-weight: 700; margin-bottom: 12px;">🎯 Objectifs</h6>
            <ul style="line-height: 1.8;">
              <li>Enregistrer et gérer les clients du salon</li>
              <li>Suivre les visites et les dépenses</li>
              <li>Générer des cartes de fidélité</li>
              <li>Promotion automatique tous les 700€</li>
              <li>Afficher les statistiques du salon</li>
            </ul>
          </div>

          <div class="mb-4">
            <h6 style="color: var(--success); font-weight: 700; margin-bottom: 12px;">📊 Tableau de bord</h6>
            <p>Le tableau de bord affiche en temps réel :</p>
            <ul style="line-height: 1.8;">
              <li>Nombre total de clients</li>
              <li>Clients VIP avec promotions</li>
              <li>Prestations réalisées</li>
              <li>Taux de fidélité moyen</li>
              <li>Chiffre d'affaires annuel</li>
            </ul>
          </div>

          <div class="mb-4">
            <h6 style="color: var(--warning); font-weight: 700; margin-bottom: 12px;">➕ Ajouter un client</h6>
            <p>Remplissez le formulaire avec les informations du client puis cliquez sur "Ajouter le client". Une carte de fidélité sera automatiquement générée.</p>
          </div>

          <div class="mb-4">
            <h6 style="color: var(--info); font-weight: 700; margin-bottom: 12px;">🎁 Système de promotions</h6>
            <p>Une promotion de -50% est automatiquement offerte tous les 700€ dépensés par un client.</p>
          </div>

          <div>
            <h6 style="color: var(--secondary); font-weight: 700; margin-bottom: 12px;">💡 Conseils</h6>
            <ul style="line-height: 1.8;">
              <li>Mettez à jour les prestations après chaque visite</li>
              <li>Exportez régulièrement vos données</li>
              <li>Utilisez le top 5 pour identifier vos meilleurs clients</li>
            </ul>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modern btn-secondary" data-bs-dismiss="modal">
            <i data-lucide="x"></i>
            Fermer
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Top 5 -->
  <div class="modal fade" id="topClientsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i data-lucide="trophy"></i>
            Top 5 - Clients les plus fidèles
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" style="background: var(--gray-50);">
          <p style="color: var(--gray-600); margin-bottom: 20px;">Classement basé sur le montant total dépensé</p>
          <div id="topClientsContent"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modern btn-secondary" data-bs-dismiss="modal">
            <i data-lucide="x"></i>
            Fermer
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Prestation -->
  <div class="modal fade" id="prestationModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="prestationModalLabel">
            <i data-lucide="plus-circle"></i>
            Ajouter une prestation
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" style="background: white;">
          <form id="prestationForm">
            <input type="hidden" id="prestationClientId">
            
            <div class="form-group-modern mb-3">
              <label class="form-label-modern required">Montant (€)</label>
              <input type="number" class="form-input-modern" id="prestationMontant" placeholder="35.00" min="0" step="0.01" required>
            </div>
            
            <div class="form-group-modern mb-3">
              <label class="form-label-modern">Type</label>
              <select class="form-input-modern" id="prestationType">
                <option value="coupe">Coupe</option>
                <option value="couleur">Couleur</option>
                <option value="brushing">Brushing</option>
                <option value="soin">Soin</option>
                <option value="autre">Autre</option>
              </select>
            </div>
            
            <div class="form-group-modern">
              <label class="form-label-modern">Description</label>
              <input type="text" class="form-input-modern" id="prestationDescription" placeholder="Coupe + brushing...">
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modern btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn-modern btn-primary" onclick="submitPrestation()">
            <i data-lucide="check"></i>
            Ajouter
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Visite détaillée -->
  <div class="modal fade" id="clientVisitModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="clientVisitModalLabel">
            <i data-lucide="file-text"></i>
            Ajouter une visite détaillée
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" style="background: white;">
          <form id="clientVisitForm">
            <input type="hidden" id="clientVisitClientId">
            
            <div class="form-group-modern mb-3">
              <label class="form-label-modern required">Montant (€)</label>
              <input type="number" class="form-input-modern" id="clientVisitAmount" placeholder="45.00" min="0" step="0.01" required>
            </div>
            
            <div class="form-group-modern mb-3">
              <label class="form-label-modern">Description</label>
              <input type="text" class="form-input-modern" id="clientVisitDescription" placeholder="Coupe + couleur...">
            </div>
            
            <div style="padding: 12px; background: rgba(59, 130, 246, 0.1); border-radius: var(--radius); border: 1px solid rgba(59, 130, 246, 0.2);">
              <small style="color: var(--info);">
                <strong>Info :</strong> Cette visite sera enregistrée dans l'historique complet.
              </small>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modern btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn-modern btn-primary" onclick="submitClientVisit()">
            <i data-lucide="check"></i>
            Enregistrer
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- Application JavaScript -->
  <script src="js/app.js"></script>

  <!-- Initialize Lucide Icons -->
  <script>
    lucide.createIcons();
  </script>

  <!-- Navigation Script -->
  <script>
    // Navigation entre sections
    function navigateToSection(sectionName) {
      // Cacher toutes les sections
      document.querySelectorAll('.content-section').forEach(section => {
        section.style.display = 'none';
      });
      
      // Afficher la section demandée
      const targetSection = document.getElementById('section-' + sectionName);
      if (targetSection) {
        targetSection.style.display = 'block';
      }
      
      // Mettre à jour la navigation active
      document.querySelectorAll('.nav-item[data-section]').forEach(item => {
        item.classList.remove('active');
      });
      
      const activeNav = document.querySelector(`.nav-item[data-section="${sectionName}"]`);
      if (activeNav) {
        activeNav.classList.add('active');
      }
      
      // Mettre à jour le titre du header
      const titles = {
        'dashboard': 'Tableau de bord',
        'clients': 'Liste des clients',
        'add-client': 'Ajouter un client'
      };
      
      document.querySelector('.page-title-header').textContent = titles[sectionName] || 'Barber Street';
      
      // Fermer le menu mobile si ouvert
      if (window.innerWidth <= 1024) {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('mobileOverlay').classList.remove('show');
      }
      
      // Scroll to top
      window.scrollTo({ top: 0, behavior: 'smooth' });
      
      // Réinitialiser les icônes
      setTimeout(() => {
        lucide.createIcons();
      }, 100);
    }
    
    // Event listeners pour la navigation
    document.querySelectorAll('.nav-item[data-section]').forEach(item => {
      item.addEventListener('click', function() {
        const section = this.getAttribute('data-section');
        navigateToSection(section);
      });
    });
    
    // Menu mobile
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const mobileOverlay = document.getElementById('mobileOverlay');
    
    if (mobileMenuBtn) {
      mobileMenuBtn.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        mobileOverlay.classList.toggle('show');
      });
    }
    
    if (mobileOverlay) {
      mobileOverlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        mobileOverlay.classList.remove('show');
      });
    }
    
    // Fonction globale pour la navigation
    window.navigateToSection = navigateToSection;
    
    // Au chargement, afficher le dashboard
    document.addEventListener('DOMContentLoaded', () => {
      navigateToSection('dashboard');
    });
  </script>
</body>
</html>