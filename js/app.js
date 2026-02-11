/**
 * Application JavaScript - Salon MD COLOR
 * Version PHP avec API REST - Corrigée pour le chiffre d'affaires avec support client_visits
 */

// Variables globales
let clients = [];
let editingId = null;
let alertSound = null;
let searchActive = false;

// Configuration API
const API_BASE = 'api/';

// ==================== UTILITAIRES ====================

/**
 * Fonction pour faire des appels API
 */
async function apiCall(endpoint, options = {}) {
    const config = {
        headers: {
            'Content-Type': 'application/json',
            ...options.headers
        },
        ...options
    };

    if (config.body && typeof config.body === 'object') {
        config.body = JSON.stringify(config.body);
    }

    try {
        const response = await fetch(API_BASE + endpoint, config);
        
        if (response.status === 401) {
            // Session expirée - rediriger vers la connexion
            window.location.reload();
            return;
        }

        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'Erreur API');
        }

        return data;
    } catch (error) {
        console.error('Erreur API:', error);
        throw error;
    }
}

/**
 * Mise à jour date/heure
 */
function updateDateTime() {
    const now = new Date();
    const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    };
    
    const formatted = now.toLocaleDateString('fr-FR', options);
    document.getElementById('dateTime').textContent = formatted;
}

/**
 * Initialisation audio
 */
function initAudio() {
    if (!alertSound) {
        try {
            const AC = window.AudioContext || window.webkitAudioContext;
            if (AC) alertSound = new AC();
        } catch (e) {
            alertSound = null;
        }
    }
}

/**
 * Jouer notification sonore
 */
function playNotification() {
    initAudio();
    if (!alertSound) return;
    try {
        const osc = alertSound.createOscillator();
        const g = alertSound.createGain();
        osc.connect(g);
        g.connect(alertSound.destination);
        osc.frequency.setValueAtTime(700, alertSound.currentTime);
        g.gain.setValueAtTime(0.15, alertSound.currentTime);
        g.gain.exponentialRampToValueAtTime(0.01, alertSound.currentTime + 0.25);
        osc.start();
        osc.stop(alertSound.currentTime + 0.25);
    } catch (e) {}
}

/**
 * Afficher une alerte
 */
function showAlert(msg, type = 'success') {
    const el = document.getElementById('alert');
    if (!el) return;
    el.textContent = msg;
    el.className = `alert alert-${type} show`;
    setTimeout(() => el.classList.remove('show'), 4500);
}

/**
 * Calculer le niveau de fidélité
 */
function getLoyaltyLevel(visits, spent) {
    visits = +visits || 0;
    spent = +spent || 0;
    if (visits >= 20 && spent >= 500) return { level: 'gold', label: 'Or', icon: '🥇' };
    if (visits >= 10 && spent >= 250) return { level: 'silver', label: 'Argent', icon: '🥈' };
    if (visits >= 5 && spent >= 100) return { level: 'bronze', label: 'Bronze', icon: '🥉' };
    return { level: 'standard', label: 'Standard', icon: '⭐' };
}

/**
 * Calculer le pourcentage de fidélité
 */
function getLoyaltyPercentage(visits, spent) {
    visits = +visits || 0;
    spent = +spent || 0;
    const maxPoints = Math.max(visits * 5, spent / 5);
    return Math.min(100, Math.max(0, (maxPoints / 100) * 100));
}

/**
 * Générer les initiales
 */
function getInitials(p, n) {
    const P = (p || '').trim(), N = (n || '').trim();
    return ((P[0] || '') + (N[0] || '') || '??').toUpperCase();
}

/**
 * Formater une date
 */
function formatDateFrench(iso) {
    try {
        const d = new Date(iso);
        if (isNaN(d)) return '—';
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const yy = d.getFullYear();
        const hh = String(d.getHours()).padStart(2, '0');
        const mi = String(d.getMinutes()).padStart(2, '0');
        const ss = String(d.getSeconds()).padStart(2, '0');
        return `${dd}/${mm}/${yy} ${hh}:${mi}:${ss}`;
    } catch {
        return '—';
    }
}

/**
 * Formater un montant en euros
 */
function euros(x) {
    return (+(x || 0)).toFixed(2) + ' €';
}

// ==================== AUTHENTIFICATION ====================

/**
 * Vérifier le statut de connexion
 */
async function checkAuthStatus() {
    try {
        const result = await apiCall('auth.php');
        return result.logged_in;
    } catch (error) {
        return false;
    }
}

/**
 * Connexion
 */
async function login(username, password) {
    try {
        const result = await apiCall('auth.php', {
            method: 'POST',
            body: {
                action: 'login',
                username,
                password
            }
        });

        if (result.success) {
            unlockUI();
            showAlert('Connexion réussie ✅', 'success');
            playNotification();
            loadData();
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur de connexion', 'warning');
    }
}

/**
 * Déconnexion
 */
async function logout() {
    try {
        await apiCall('auth.php', { method: 'DELETE' });
        lockUI();
        showAlert('Vous êtes déconnecté(e).', 'success');
    } catch (error) {
        showAlert('Erreur lors de la déconnexion', 'warning');
    }
}

/**
 * Verrouiller l'interface
 */
function lockUI() {
    document.body.classList.add('locked');
    const overlay = document.getElementById('authOverlay');
    if (overlay) {
        overlay.classList.add('show');
        overlay.style.display = 'flex';
    }
}

/**
 * Déverrouiller l'interface
 */
function unlockUI() {
    document.body.classList.remove('locked');
    const overlay = document.getElementById('authOverlay');
    if (overlay) {
        overlay.classList.remove('show');
        overlay.style.display = 'none';
    }
}

/**
 * Réinitialiser l'accès
 */
async function resetAccess() {
    try {
        await apiCall('auth.php', {
            method: 'POST',
            body: { action: 'reset' }
        });
        lockUI();
        document.getElementById('authForm')?.reset();
    } catch (error) {
        showAlert('Erreur lors de la réinitialisation', 'warning');
    }
}

// ==================== GESTION DES DONNÉES ====================

/**
 * Charger les données
 */
async function loadData() {
    try {
        const result = await apiCall('clients.php?action=list');
        if (result.success) {
            clients = result.clients || [];
            renderAll();
        }
    } catch (error) {
        showAlert('Erreur lors du chargement des données', 'warning');
        clients = [];
        renderAll();
    }
}

/**
 * CORRIGÉ: Rafraîchir les statistiques - Toujours utiliser total_revenue
 */
async function refreshStats() {
    try {
        const result = await apiCall('clients.php?action=stats');
        if (result.success) {
            const stats = result.stats;
            document.getElementById('totalClients').textContent = stats.total_clients;
            document.getElementById('vipClients').textContent = stats.vip_clients;
            document.getElementById('totalVisits').textContent = stats.total_visits;
            document.getElementById('averageLoyalty').textContent = stats.average_loyalty + "%";
            
            const revEl = document.getElementById('totalRevenue');
            if (revEl) {
                // CORRECTION : Toujours utiliser total_revenue qui se met à jour
                revEl.textContent = parseFloat(stats.total_revenue).toFixed(2) + " €";
            }
        }
    } catch (error) {
        console.error('Erreur lors du chargement des stats:', error);
    }
}

// ==================== RENDU DE L'INTERFACE ====================
function renderClientsInContainer(list, container) {
    if (!container) return;
    
    container.innerHTML = list.map(client => {
        const lvl = getLoyaltyLevel(client.visits, client.spent);
        const pct = getLoyaltyPercentage(client.visits, client.spent);
        const initials = getInitials(client.prenom, client.nom);
        const spentFmt = (+client.spent || 0).toFixed(2);
        const isVip = lvl.level !== 'standard';

        const promoTotal = Math.max(0, +client.promo_total || 0);
        const promoUsed = Math.max(0, +client.promo_used || 0);
        const promoCount = Math.max(0, promoTotal - promoUsed);

        const promoBadge = promoCount
            ? `<div class="promo-badge-modern" onclick="usePromotion(${client.id})" title="Utiliser une promo">
                 <i data-lucide="gift"></i>
                 <span>-50%</span>
                 <span class="promo-count">${promoCount}</span>
               </div>`
            : '';

        return `
            <div class="client-card-modern ${isVip ? 'vip' : ''}">
                <div class="client-header-modern">
                    <div class="client-avatar-modern">${initials}</div>
                    <div class="client-info-header">
                        <div class="client-name-modern">${client.prenom || ''} ${client.nom || ''}</div>
                        <div class="client-meta">
                            <span class="loyalty-badge-modern ${lvl.level}">
                                <span>${lvl.icon}</span>
                                <span>${lvl.label}</span>
                            </span>
                            ${promoBadge}
                        </div>
                    </div>
                </div>

                <div class="client-details-grid">
                    <div class="detail-item-modern">
                        <div class="detail-label">Email</div>
                        <div class="detail-value" style="font-size: 13px; word-break: break-word;">${client.email || '—'}</div>
                    </div>
                    <div class="detail-item-modern">
                        <div class="detail-label">Téléphone</div>
                        <div class="detail-value" style="font-size: 14px;">${client.phone || '—'}</div>
                    </div>
                    <div class="detail-item-modern">
                        <div class="detail-label">Visites</div>
                        <div class="detail-value">${client.visits || 0}</div>
                    </div>
                    <div class="detail-item-modern">
                        <div class="detail-label">Dépensé</div>
                        <div class="detail-value">${spentFmt} €</div>
                    </div>
                </div>

                <div class="loyalty-progress-modern">
                    <div class="progress-label">
                        <span>Fidélité</span>
                        <span>${pct.toFixed(0)}%</span>
                    </div>
                    <div class="progress-bar-modern">
                        <div class="progress-fill-modern" style="width: ${pct}%"></div>
                    </div>
                </div>

                <div class="client-actions-modern">
                    <button class="btn-modern btn-sm btn-primary" onclick="startEdit(${client.id})" title="Modifier">
                        <i data-lucide="edit-2"></i>
                        Modifier
                    </button>
                    <button class="btn-modern btn-sm btn-warning" onclick="openPrestationModal(${client.id})" title="Ajouter prestation">
                        <i data-lucide="plus-circle"></i>
                        Prestation
                    </button>
                    <button class="btn-modern btn-sm btn-success" onclick="openClientVisitModal(${client.id})" title="Visite détaillée">
                        <i data-lucide="file-text"></i>
                        Visite
                    </button>
                    <button class="btn-modern btn-sm btn-outline" onclick="incrementVisit(${client.id})" title="Visite simple">
                        <i data-lucide="plus"></i>
                        +1
                    </button>
                    <button class="btn-modern btn-sm btn-danger" onclick="removeClient(${client.id})" title="Supprimer">
                        <i data-lucide="trash-2"></i>
                    </button>
                    <button class="btn-modern btn-sm btn-secondary" onclick="printLoyaltyCard(${client.id})" title="Imprimer carte">
                        <i data-lucide="printer"></i>
                        Carte
                    </button>
                </div>
            </div>
        `;
    }).join('');
    
    // Réinitialiser les icônes Lucide après le rendu
    setTimeout(() => {
        lucide.createIcons();
    }, 100);
}

/**
 * Rendre toute l'interface
 */
function renderAll() {
    const container = document.getElementById('clientsContainer');
    const empty = document.getElementById('emptyState');
    
    if (!clients.length) {
        container.innerHTML = '';
        empty.style.display = 'block';
    } else {
        empty.style.display = 'none';
        renderClientsInContainer(clients, container);
    }
    
    refreshStats();
}

// ==================== ACTIONS CLIENTS ====================

/**
 * Vider le formulaire - Version améliorée
 */
function clearForm() {
    document.getElementById('clientPrenom').value = '';
    document.getElementById('clientNom').value = '';
    document.getElementById('clientEmail').value = '';
    document.getElementById('clientPhone').value = '';
    document.getElementById('clientVisits').value = '';
    document.getElementById('clientSpent').value = '';
    
    // Nettoyer aussi le brouillon en session storage
    clearDraft();
}

/**
 * Démarrer l'édition d'un client
 */
function startEdit(id) {
    const c = clients.find(x => x.id === id);
    if (!c) return;
    
    editingId = id;
    document.getElementById('formTitle').textContent = '✏️ Modifier le client';
    document.getElementById('formButton').textContent = 'Enregistrer';
    document.getElementById('cancelButton').style.display = 'inline-block';
    document.getElementById('clientPrenom').value = c.prenom || '';
    document.getElementById('clientNom').value = c.nom || '';
    document.getElementById('clientEmail').value = c.email || '';
    document.getElementById('clientPhone').value = c.phone || '';
    document.getElementById('clientVisits').value = c.visits || 0;
    document.getElementById('clientSpent').value = c.spent || 0;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * Annuler l'édition
 */
function cancelEdit() {
    editingId = null;
    document.getElementById('formTitle').textContent = '➕ Ajouter un nouveau client';
    document.getElementById('formButton').textContent = 'Ajouter Client';
    document.getElementById('cancelButton').style.display = 'none';
    clearForm();
}

/**
 * Ajouter ou modifier un client - Version modifiée
 */
async function addClient() {
    const prenom = (document.getElementById('clientPrenom').value || '').trim();
    const nom = (document.getElementById('clientNom').value || '').trim();
    const email = (document.getElementById('clientEmail').value || '').trim();
    const phone = (document.getElementById('clientPhone').value || '').trim();
    const visits = +(document.getElementById('clientVisits').value || 0);
    const spent = +(document.getElementById('clientSpent').value || 0);

    if (!prenom || !nom) {
        showAlert('Merci de renseigner au minimum le prénom et le nom.', 'warning');
        return;
    }

    try {
        if (editingId) {
            // Modification
            const result = await apiCall('clients.php', {
                method: 'PUT',
                body: {
                    id: editingId,
                    prenom,
                    nom,
                    email,
                    phone,
                    visits,
                    spent
                }
            });

            if (result.success) {
                showAlert('Client modifié.', 'success');
                playNotification();
                if (result.promo_message) {
                    setTimeout(() => showAlert(result.promo_message, 'success'), 1000);
                }
                cancelEdit();
                loadData();
            } else {
                showAlert(result.message, 'warning');
            }
        } else {
            // Ajout
            const result = await apiCall('clients.php', {
                method: 'POST',
                body: {
                    action: 'add',
                    prenom,
                    nom,
                    email,
                    phone,
                    visits,
                    spent
                }
            });

            if (result.success) {
                // MODIFICATION PRINCIPALE : Vider le formulaire immédiatement après succès
                clearForm();
                loadData();
                
                if (result.has_initial_promos) {
                    showAlert(result.promo_message, 'success');
                } else {
                    showAlert('Client ajouté avec succès. Génération de la carte…', 'success');
                }
                
                playNotification();
                
                // Attendre que les données soient rechargées pour imprimer la carte
                setTimeout(() => {
                    if (result.client_id) {
                        printLoyaltyCard(result.client_id, true);
                    }
                }, 500);
            } else {
                showAlert(result.message, 'warning');
            }
        }
    } catch (error) {
        showAlert('Erreur lors de la sauvegarde', 'warning');
    }
}

/**
 * Supprimer un client
 */
async function removeClient(id) {
    if (!confirm('Confirmez-vous la suppression de ce client ?\nCette action sera irréversible.')) return;

    try {
        const result = await apiCall('clients.php', {
            method: 'DELETE',
            body: { id }
        });

        if (result.success) {
            showAlert('Client supprimé.', 'success');
            loadData();
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors de la suppression', 'warning');
    }
}

/**
 * Incrémenter les visites (sans montant)
 */
async function incrementVisit(id) {
    try {
        const result = await apiCall('clients.php', {
            method: 'POST',
            body: {
                action: 'increment_visit',
                id
            }
        });

        if (result.success) {
            showAlert('Une visite a été ajoutée.', 'success');
            loadData();
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors de l\'ajout de la visite', 'warning');
    }
}

/**
 * NOUVEAU: Ouvrir modal prestation avec montant
 */
function openPrestationModal(clientId) {
    const client = clients.find(c => c.id === clientId);
    if (!client) return;
    
    document.getElementById('prestationClientId').value = clientId;
    document.getElementById('prestationMontant').value = '';
    document.getElementById('prestationType').value = 'coupe';
    document.getElementById('prestationDescription').value = '';
    
    // Mettre à jour le titre du modal avec le nom du client
    const modalTitle = document.getElementById('prestationModalLabel');
    if (modalTitle) {
        modalTitle.textContent = `➕ Ajouter une prestation - ${client.prenom} ${client.nom}`;
    }
    
    const modal = new bootstrap.Modal(document.getElementById('prestationModal'));
    modal.show();
    
    // Focus sur le champ montant
    setTimeout(() => {
        document.getElementById('prestationMontant').focus();
    }, 300);
}

/**
 * NOUVEAU: Soumettre prestation avec montant
 */
async function submitPrestation() {
    const clientId = document.getElementById('prestationClientId').value;
    const montant = parseFloat(document.getElementById('prestationMontant').value);
    const type = document.getElementById('prestationType').value;
    const description = document.getElementById('prestationDescription').value;
    
    if (!clientId || !montant || montant <= 0) {
        showAlert('Veuillez saisir un montant valide', 'warning');
        return;
    }
    
    try {
        const result = await apiCall('clients.php', {
            method: 'POST',
            body: {
                action: 'add_prestation',
                id: parseInt(clientId),
                montant: montant,
                type: type,
                description: description
            }
        });

        if (result.success) {
            // Fermer le modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('prestationModal'));
            modal.hide();
            
            showAlert(`Prestation de ${montant}€ ajoutée avec succès`, 'success');
            playNotification();
            
            if (result.promo_message) {
                setTimeout(() => showAlert(result.promo_message, 'success'), 1000);
            }
            
            loadData(); // Recharger les données
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors de l\'ajout de la prestation', 'warning');
    }
}

/**
 * NOUVEAU: Ouvrir modal pour ajouter une visite détaillée (client_visits)
 */
function openClientVisitModal(clientId) {
    const client = clients.find(c => c.id === clientId);
    if (!client) return;
    
    document.getElementById('clientVisitClientId').value = clientId;
    document.getElementById('clientVisitAmount').value = '';
    document.getElementById('clientVisitDescription').value = '';
    
    // Mettre à jour le titre du modal avec le nom du client
    const modalTitle = document.getElementById('clientVisitModalLabel');
    if (modalTitle) {
        modalTitle.textContent = `📝 Ajouter une visite détaillée - ${client.prenom} ${client.nom}`;
    }
    
    const modal = new bootstrap.Modal(document.getElementById('clientVisitModal'));
    modal.show();
    
    // Focus sur le champ montant
    setTimeout(() => {
        document.getElementById('clientVisitAmount').focus();
    }, 300);
}

/**
 * NOUVEAU: Soumettre visite détaillée (client_visits)
 */
async function submitClientVisit() {
    const clientId = document.getElementById('clientVisitClientId').value;
    const amount = parseFloat(document.getElementById('clientVisitAmount').value);
    const description = document.getElementById('clientVisitDescription').value;
    
    if (!clientId || !amount || amount <= 0) {
        showAlert('Veuillez saisir un montant valide', 'warning');
        return;
    }
    
    try {
        const result = await apiCall('clients.php', {
            method: 'POST',
            body: {
                action: 'add_client_visit',
                id: parseInt(clientId),
                amount: amount,
                description: description
            }
        });

        if (result.success) {
            // Fermer le modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('clientVisitModal'));
            modal.hide();
            
            showAlert(`Visite de ${amount}€ enregistrée avec succès`, 'success');
            playNotification();
            
            if (result.promo_message) {
                setTimeout(() => showAlert(result.promo_message, 'success'), 1000);
            }
            
            loadData(); // Recharger les données
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors de l\'enregistrement de la visite', 'warning');
    }
}

/**
 * NOUVEAU: Ajouter une visite avec montant via client_visits
 */
async function addClientVisit(clientId, amount, description = '') {
    try {
        const result = await apiCall('clients.php', {
            method: 'POST',
            body: {
                action: 'add_client_visit',
                id: parseInt(clientId),
                amount: parseFloat(amount),
                description: description
            }
        });

        if (result.success) {
            showAlert(`Visite de ${amount}€ enregistrée`, 'success');
            playNotification();
            
            if (result.promo_message) {
                setTimeout(() => showAlert(result.promo_message, 'success'), 1000);
            }
            
            loadData();
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors de l\'enregistrement', 'warning');
    }
}

/**
 * NOUVEAU: Voir l'historique des visites d'un client
 */
async function viewClientVisits(clientId) {
    try {
        const result = await apiCall(`clients.php?action=client_visits&client_id=${clientId}`);
        
        if (result.success) {
            const visits = result.visits;
            const client = clients.find(c => c.id === clientId);
            showClientVisitsModal(client, visits);
        } else {
            showAlert('Impossible de charger l\'historique des visites', 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors du chargement de l\'historique', 'warning');
    }
}

/**
 * NOUVEAU: Afficher l'historique des visites dans une modal
 */
function showClientVisitsModal(client, visits) {
    const modalContent = `
        <div class="modal fade" id="clientVisitsModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header gradient-mdcolor">
                        <h5 class="modal-title text-white">
                            📋 Historique des visites - ${client.prenom} ${client.nom}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <strong>Total des visites:</strong> ${visits.length}
                            <br>
                            <strong>Montant total:</strong> ${euros(visits.reduce((sum, v) => sum + parseFloat(v.amount || 0), 0))}
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Montant</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${visits.map(visit => `
                                        <tr>
                                            <td>${formatDateFrench(visit.visit_date)}</td>
                                            <td>${euros(visit.amount)}</td>
                                            <td>${visit.description || '—'}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                        
                        ${visits.length === 0 ? '<p class="text-muted">Aucune visite enregistrée pour ce client.</p>' : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Injecter et afficher la modal
    document.body.insertAdjacentHTML('beforeend', modalContent);
    const modal = new bootstrap.Modal(document.getElementById('clientVisitsModal'));
    modal.show();
    
    // Nettoyer après fermeture
    modal._element.addEventListener('hidden.bs.modal', () => {
        modal._element.remove();
    });
}

/**
 * NOUVEAU: Recalculer les totaux des clients
 */
async function recalculateClientTotals(clientId = null) {
    try {
        const result = await apiCall('clients.php', {
            method: 'POST',
            body: {
                action: 'recalculate_totals',
                client_id: clientId
            }
        });

        if (result.success) {
            showAlert(result.message, 'success');
            loadData(); // Recharger les données
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors du recalcul', 'warning');
    }
}

/**
 * Utiliser une promotion
 */
async function usePromotion(id) {
    try {
        const result = await apiCall('clients.php', {
            method: 'POST',
            body: {
                action: 'use_promotion',
                id
            }
        });

        if (result.success) {
            showAlert(result.message, 'success');
            playNotification();
            loadData();
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors de l\'utilisation de la promotion', 'warning');
    }
}

// ==================== RECHERCHE ====================

/**
 * Appliquer la recherche
 */
async function applySearch() {
    const q = (document.getElementById('searchInput').value || '').trim();
    const resBox = document.getElementById('searchResults');
    const resGrid = document.getElementById('searchResultsGrid');
    const mainGrid = document.getElementById('clientsContainer');

    if (!q) {
        searchActive = false;
        resBox.style.display = 'none';
        resGrid.style.display = 'none';
        mainGrid.style.display = '';
        renderAll();
        return;
    }

    try {
        searchActive = true;
        const result = await apiCall(`clients.php?action=search&q=${encodeURIComponent(q)}`);
        
        if (result.success) {
            const results = result.clients || [];
            resBox.textContent = results.length ? `${results.length} résultat(s)` : 'Aucun résultat';
            resBox.style.display = 'block';
            resGrid.style.display = 'block';
            mainGrid.style.display = 'none';
            renderClientsInContainer(results, resGrid);
        }
    } catch (error) {
        showAlert('Erreur lors de la recherche', 'warning');
    }
}

// ==================== EXPORT ====================

/**
 * Exporter les clients en CSV
 */
async function exportClients() {
    try {
        // Créer un lien temporaire pour télécharger le fichier
        const link = document.createElement('a');
        link.href = API_BASE + 'export.php';
        link.download = ''; // Le nom sera défini par le serveur
        link.style.display = 'none';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        showAlert(`Téléchargement réussi ! ${clients.length} client(s)`, 'success');
        playNotification();
    } catch (error) {
        showAlert('Erreur lors du téléchargement', 'warning');
    }
}

// ==================== MÉTÉO ====================

/**
 * Charger la météo
 */
async function loadWeather() {
    try {
        const result = await apiCall('weather.php');
        
        if (result.success) {
            const weather = result.weather;
            document.getElementById("weather").innerHTML = `
                <img src="${weather.icon_url}" alt="${weather.icon_alt}" title="${weather.description}">
                <span>${weather.temperature}°C — ${weather.description}</span>
            `;
        } else {
            document.getElementById("weather").textContent = "⚠ Météo indisponible";
        }
    } catch (error) {
        console.error('Erreur météo:', error);
        document.getElementById("weather").textContent = "⚠ Météo indisponible";
    }
}

// ==================== TOP CLIENTS ====================

/**
 * Afficher le top 5 des clients
 */
async function renderTopClients() {
    const holder = document.getElementById('topClientsContent');
    if (!holder) return;

    try {
        const result = await apiCall('clients.php?action=top');
        
        if (!result.success || !result.clients.length) {
            holder.innerHTML = `<div class="alert alert-warning">Aucun client enregistré pour le moment.</div>`;
            return;
        }

        const top = result.clients;
        holder.innerHTML = top.map((c, idx) => {
            const rank = idx + 1;
            const rankClass = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : '';
            const promosDispo = Math.max(0, (+c.promo_total || 0) - (+c.promo_used || 0));
            
            return `
                <div class="topcard p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rank-badge ${rankClass}">${rank}</div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1 fw-bold text-dark">${c.prenom || ''} ${c.nom || ''}</h6>
                            <div class="small text-muted">
                                <span class="me-3">📧 ${c.email || '—'}</span>
                                <span>📞 ${c.phone || '—'}</span>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold fs-5 text-dark">💶 ${euros(c.spent)}</div>
                            <div class="small text-muted">✂️ ${c.visits || 0} visite(s)</div>
                            <div class="mt-1"><span class="badge text-bg-warning text-dark">🎁 Promos dispo : ${promosDispo}</span></div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    } catch (error) {
        holder.innerHTML = `<div class="alert alert-danger">Erreur lors du chargement du top 5</div>`;
    }
}

// ==================== IMPRESSION CARTE ====================

/**
 * Générer le HTML de la carte de fidélité
 */
function loyaltyCardHTML(client) {
    const fullName = `${client.prenom || ''} ${client.nom || ''}`.trim();
    const today = formatDateFrench(client.date_created || new Date().toISOString());
    const lvl = getLoyaltyLevel(client.visits, client.spent);

    return `
        <div class="card-sheet">
            <div class="loyalty-card" role="region" aria-label="Carte de fidélité">
                <div class="lc-header">
                    <div class="lc-brand">
                        <div class="lc-logo" aria-hidden="true"></div>
                        <div>Salon de Coiffure — MD COLOR</div>
                    </div>
                    <div>${lvl.icon} ${lvl.label}</div>
                </div>

                <div class="lc-body">
                    <div class="lc-col">
                        <h6>Client</h6>
                        <div class="lc-item"><b>Nom :</b> ${fullName || '—'}</div>
                        <div class="lc-item"><b>Adresse mail :</b> ${client.email || '—'}</div>
                        <div class="lc-item"><b>Téléphone :</b> ${client.phone || '—'}</div>
                        <div class="lc-item"><b>Créée le :</b> <br> ${today}</div>
                    </div>
                    <div class="lc-col">
                        <h6>Visites & Avantages</h6>
                        <div class="lc-visit-grid">
                            ${Array.from({length: 10}).map((_, i) => `<div class="lc-stamp">${i + 1}</div>`).join('')}
                        </div>
                    </div>
                </div>
                <br>
                <div class="lc-footer">
                    <div>Présentez cette carte à chaque visite pour cumuler vos avantages.</div>
                </div>
            </div>
        </div>
    `;
}

/**
 * Imprimer la carte de fidélité
 */
function printLoyaltyCard(id, autoFromAdd = false) {
    const client = clients.find(c => c.id === id);
    if (!client) return;
    
    const printArea = document.getElementById('printArea');
    printArea.innerHTML = loyaltyCardHTML(client);
    
    setTimeout(() => {
        window.print();
        if (autoFromAdd) {
            showAlert('Carte de fidélité générée pour le nouveau client.', 'success');
        }
    }, 50);
}

// ==================== SCROLL TOP ====================

/**
 * Configuration du bouton retour en haut
 */
(function setupScrollTop() {
    const btn = document.getElementById('scrollTopBtn');
    if (!btn) return;
    
    const onScroll = () => {
        if (window.scrollY > 300) {
            btn.classList.add('show');
        } else {
            btn.classList.remove('show');
        }
    };
    
    window.addEventListener('scroll', onScroll, { passive: true });
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
})();

// ==================== ANIMATIONS ====================




// ==================== FONCTIONNALITÉS AVANCÉES ====================

/**
 * NOUVEAU: Voir les détails d'un client
 */
async function viewClientDetails(clientId) {
    try {
        const result = await apiCall(`clients.php?action=client_details&id=${clientId}`);
        
        if (result.success) {
            const clientStats = result.client_stats;
            const client = clientStats.client;
            const prestations = clientStats.prestations;
            
            // Afficher dans une modal ou une nouvelle section
            showClientDetailsModal(clientStats);
        } else {
            showAlert('Impossible de charger les détails du client', 'warning');
        }
    } catch (error) {
        showAlert('Erreur lors du chargement des détails', 'warning');
    }
}

/**
 * NOUVEAU: Afficher les détails du client dans une modal
 */
function showClientDetailsModal(clientStats) {
    const client = clientStats.client;
    const prestations = clientStats.prestations;
    const loyalty = clientStats.loyalty;
    
    // Créer le contenu de la modal
    const modalContent = `
        <div class="modal fade" id="clientDetailsModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header gradient-mdcolor">
                        <h5 class="modal-title text-white">
                            📊 Détails - ${client.prenom} ${client.nom}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Informations générales</h6>
                                <p><strong>Email:</strong> ${client.email || '—'}</p>
                                <p><strong>Téléphone:</strong> ${client.phone || '—'}</p>
                                <p><strong>Visites:</strong> ${client.visits}</p>
                                <p><strong>Total dépensé:</strong> ${euros(client.spent)}</p>
                                <p><strong>Moyenne par visite:</strong> ${euros(clientStats.average_per_visit)}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Fidélité</h6>
                                <p><strong>Niveau:</strong> ${loyalty.icon} ${loyalty.label}</p>
                                <p><strong>Progression:</strong> ${clientStats.loyalty_percentage}%</p>
                                <p><strong>Promos disponibles:</strong> ${clientStats.promos_available}</p>
                                <div class="mt-3">
                                    <button class="btn btn-info btn-sm" onclick="viewClientVisits(${client.id})">
                                        📋 Voir historique complet
                                    </button>
                                    <button class="btn btn-warning btn-sm" onclick="recalculateClientTotals(${client.id})">
                                        🔄 Recalculer totaux
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <h6 class="mt-4">Historique des prestations/visites</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type/Montant</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${prestations.map(p => `
                                        <tr>
                                            <td>${formatDateFrench(p.date_prestation || p.visit_date)}</td>
                                            <td>${p.type_prestation || euros(p.amount)}</td>
                                            <td>${p.description || '—'}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Injecter et afficher la modal
    document.body.insertAdjacentHTML('beforeend', modalContent);
    const modal = new bootstrap.Modal(document.getElementById('clientDetailsModal'));
    modal.show();
    
    // Nettoyer après fermeture
    modal._element.addEventListener('hidden.bs.modal', () => {
        modal._element.remove();
    });
}

/**
 * NOUVEAU: Validation côté client
 */
function validateClientForm() {
    const prenom = document.getElementById('clientPrenom').value.trim();
    const nom = document.getElementById('clientNom').value.trim();
    const email = document.getElementById('clientEmail').value.trim();
    const phone = document.getElementById('clientPhone').value.trim();
    const visits = document.getElementById('clientVisits').value;
    const spent = document.getElementById('clientSpent').value;
    
    const errors = [];
    
    if (!prenom) errors.push('Le prénom est obligatoire');
    if (!nom) errors.push('Le nom est obligatoire');
    
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.push('Format d\'email invalide');
    }
    
    if (phone && !/^[\d\s\-\+\(\)]{10,}$/.test(phone)) {
        errors.push('Format de téléphone invalide');
    }
    
    if (visits && (parseInt(visits) < 0 || parseInt(visits) > 10000)) {
        errors.push('Nombre de visites invalide (0-10000)');
    }
    
    if (spent && (parseFloat(spent) < 0 || parseFloat(spent) > 1000000)) {
        errors.push('Montant invalide (0-1M€)');
    }
    
    return errors;
}

/**
 * NOUVEAU: Raccourcis clavier
 */
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', (e) => {
        // Ctrl/Cmd + S = Sauvegarder le formulaire
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            addClient();
        }
        
        // Escape = Annuler l'édition
        if (e.key === 'Escape' && editingId) {
            cancelEdit();
        }
        
        // Ctrl/Cmd + F = Focus sur la recherche
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            document.getElementById('searchInput')?.focus();
        }
    });
}

/**
 * Auto-sauvegarde brouillon modifiée pour éviter les conflits
 */
function setupAutoSave() {
    const fields = ['clientPrenom', 'clientNom', 'clientEmail', 'clientPhone', 'clientVisits', 'clientSpent'];
    
    fields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.addEventListener('input', () => {
                // Ne pas sauvegarder si on est en mode édition
                if (editingId) return;
                
                const formData = {};
                fields.forEach(id => {
                    const el = document.getElementById(id);
                    if (el) formData[id] = el.value;
                });
                
                // Sauvegarder en session seulement si au moins un champ est rempli
                const hasContent = Object.values(formData).some(value => value.trim());
                if (hasContent) {
                    sessionStorage.setItem('mdcolor_draft', JSON.stringify(formData));
                } else {
                    sessionStorage.removeItem('mdcolor_draft');
                }
            });
        }
    });
}

/**
 * NOUVEAU: Restaurer brouillon
 */
function restoreDraft() {
    try {
        const draft = sessionStorage.getItem('mdcolor_draft');
        if (draft && !editingId) {
            const data = JSON.parse(draft);
            Object.keys(data).forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field && data[fieldId]) {
                    field.value = data[fieldId];
                }
            });
        }
    } catch (e) {
        // Ignore les erreurs de parsing
    }
}

/**
 * Nettoyer brouillon après ajout réussi - Version améliorée
 */
function clearDraft() {
    try {
        sessionStorage.removeItem('mdcolor_draft');
    } catch (e) {
        // Ignore les erreurs
    }
}

// ==================== INITIALISATION ====================

/**
 * Initialisation au chargement du DOM
 */
document.addEventListener('DOMContentLoaded', async () => {
    // Mise à jour de l'heure
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    // Année actuelle
    const yearDiv = document.getElementById('currentYear');
    if (yearDiv) {
        yearDiv.textContent = `Année ${new Date().getFullYear()}`;
    }
    
    // Vérification de l'authentification
    const isLoggedIn = await checkAuthStatus();
    if (isLoggedIn) {
        unlockUI();
        loadData();
        loadWeather();
        setInterval(loadWeather, 1800000); // Rafraîchir toutes les 30 minutes
        restoreDraft(); // Restaurer le brouillon si disponible
    } else {
        lockUI();
    }
    
    // Événements d'authentification
    const authForm = document.getElementById('authForm');
    if (authForm) {
        authForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const username = document.getElementById('authUser').value.trim();
            const password = document.getElementById('authPass').value.trim();
            login(username, password);
        });
    }
    
    const resetBtn = document.getElementById('resetAccessBtn');
    if (resetBtn) resetBtn.addEventListener('click', resetAccess);
    
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) logoutBtn.addEventListener('click', logout);
    
    // Recherche
    const searchInput = document.getElementById('searchInput');
    if (searchInput) searchInput.addEventListener('input', applySearch);
    
    // Audio à la première interaction
    window.addEventListener('pointerdown', initAudio, { once: true });
    
    // Top 5 lors de l'ouverture du modal
    const topModal = document.getElementById('topClientsModal');
    if (topModal) topModal.addEventListener('show.bs.modal', renderTopClients);
    
   
    // Fonctionnalités avancées
    setupKeyboardShortcuts();
    setupAutoSave();
    
    // Améliorer le formulaire avec validation en temps réel
    const form = document.querySelector('.form-section');
    if (form) {
        const submitBtn = document.getElementById('formButton');
        const inputs = form.querySelectorAll('input');
        
        inputs.forEach(input => {
            input.addEventListener('blur', () => {
                const errors = validateClientForm();
                if (submitBtn) {
                    submitBtn.disabled = errors.length > 0;
                    submitBtn.title = errors.length > 0 ? errors.join(', ') : '';
                }
            });
        });
    }
});

// ==================== FONCTIONS GLOBALES EXPOSÉES ====================

// Exposer les fonctions pour les boutons HTML
window.addClient = addClient;
window.cancelEdit = cancelEdit;
window.exportClients = exportClients;
window.startEdit = startEdit;
window.incrementVisit = incrementVisit;
window.removeClient = removeClient;
window.printLoyaltyCard = printLoyaltyCard;
window.usePromotion = usePromotion;
window.openPrestationModal = openPrestationModal;
window.submitPrestation = submitPrestation;
window.openClientVisitModal = openClientVisitModal;
window.submitClientVisit = submitClientVisit;
window.addClientVisit = addClientVisit;
window.viewClientVisits = viewClientVisits;
window.viewClientDetails = viewClientDetails;
window.recalculateClientTotals = recalculateClientTotals;