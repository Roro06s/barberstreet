<?php
/**
 * API d'export CSV - MD COLOR
 * Téléchargement de la liste des clients avec visites détaillées
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérification de l'authentification
checkApiAuth();

try {
    $clients = $clientManager->getAllClients();
    
    if (empty($clients)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Aucune liste de clients à télécharger'
        ]);
        exit;
    }
    
    // Générer le nom de fichier avec date/heure
    $now = new DateTime();
    $filename = 'clients_salon_complet_' . $now->format('d-m-Y_H-i-s') . '.csv';
    
    // Headers pour le téléchargement
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // BOM pour Excel
    echo "\xEF\xBB\xBF";
    
    // Ouvrir le flux de sortie
    $output = fopen('php://output', 'w');
    
    // En-têtes CSV pour les clients
    $headers = [
        'Type',
        'Prénom',
        'Nom', 
        'Adresse mail',
        'Téléphone',
        'Nombre de visites',
        'Montant dépensé (€)',
        'Niveau de fidélité',
        'Pourcentage fidélité (%)',
        'Date d\'enregistrement',
        'Promos dispo (-50%)',
        'Date visite',
        'Montant visite (€)',
        'Description visite',
        'Type prestation'
    ];
    
    fputcsv($output, $headers);
    
    // Données des clients avec leurs visites
    foreach ($clients as $client) {
        $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
        $percentage = $clientManager->getLoyaltyPercentage($client['visits'], $client['spent']);
        $dateCreated = $clientManager->formatDateFrench($client['date_created']);
        $promosDisponibles = max(0, (int)$client['promo_total'] - (int)$client['promo_used']);
        
        // Récupérer l'historique des visites détaillées
        $clientVisits = $clientManager->getClientVisitsHistory($client['id']);
        
        // Récupérer aussi les prestations pour avoir l'historique complet
        $prestations = $clientManager->getClientPrestations($client['id']);
        
        // Combiner et trier l'historique
        $allHistory = [];
        
        // Ajouter les visites détaillées
        foreach ($clientVisits as $visit) {
            $allHistory[] = [
                'date' => $visit['visit_date'],
                'amount' => $visit['amount'],
                'description' => $visit['description'],
                'type' => 'Visite détaillée'
            ];
        }
        
        // Ajouter les prestations
        foreach ($prestations as $prestation) {
            $allHistory[] = [
                'date' => $prestation['date_prestation'],
                'amount' => $prestation['montant'],
                'description' => $prestation['description'],
                'type' => ucfirst($prestation['type_prestation'])
            ];
        }
        
        // Trier par date (plus récent en premier)
        usort($allHistory, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        if (empty($allHistory)) {
            // Client sans historique
            $row = [
                'CLIENT',
                $client['prenom'] ?: '',
                $client['nom'] ?: '',
                $client['email'] ?: 'Non renseigné',
                $client['phone'] ?: 'Non renseigné',
                $client['visits'] ?: 0,
                number_format((float)$client['spent'], 2, '.', ''),
                $loyalty['label'],
                number_format($percentage, 1, '.', ''),
                $dateCreated,
                $promosDisponibles,
                '', // Date visite
                '', // Montant visite
                '', // Description visite
                ''  // Type prestation
            ];
            
            fputcsv($output, $row);
        } else {
            // Client avec historique - première ligne avec infos client
            $firstHistory = array_shift($allHistory);
            
            $row = [
                'CLIENT',
                $client['prenom'] ?: '',
                $client['nom'] ?: '',
                $client['email'] ?: 'Non renseigné',
                $client['phone'] ?: 'Non renseigné',
                $client['visits'] ?: 0,
                number_format((float)$client['spent'], 2, '.', ''),
                $loyalty['label'],
                number_format($percentage, 1, '.', ''),
                $dateCreated,
                $promosDisponibles,
                $clientManager->formatDateFrench($firstHistory['date']),
                number_format((float)$firstHistory['amount'], 2, '.', ''),
                $firstHistory['description'] ?: '',
                $firstHistory['type']
            ];
            
            fputcsv($output, $row);
            
            // Lignes suivantes pour l'historique restant
            foreach ($allHistory as $history) {
                $row = [
                    'VISITE',
                    '', // Prénom
                    '', // Nom
                    '', // Email
                    '', // Téléphone
                    '', // Visites
                    '', // Montant total
                    '', // Niveau
                    '', // Pourcentage
                    '', // Date création
                    '', // Promos
                    $clientManager->formatDateFrench($history['date']),
                    number_format((float)$history['amount'], 2, '.', ''),
                    $history['description'] ?: '',
                    $history['type']
                ];
                
                fputcsv($output, $row);
            }
        }
        
        // Ligne vide entre les clients pour la lisibilité
        fputcsv($output, ['', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
    }
    
    // Ajouter des statistiques à la fin
    fputcsv($output, ['=== STATISTIQUES GLOBALES ===']);
    
    $stats = $clientManager->getStats();
    fputcsv($output, ['Total clients', $stats['total_clients']]);
    fputcsv($output, ['Clients VIP', $stats['vip_clients']]);
    fputcsv($output, ['Total visites', $stats['total_visits']]);
    fputcsv($output, ['Fidélité moyenne (%)', $stats['average_loyalty']]);
    fputcsv($output, ['Chiffre d\'affaires total (€)', number_format($stats['total_revenue'], 2, '.', '')]);
    fputcsv($output, ['CA année en cours (€)', number_format($stats['yearly_revenue'], 2, '.', '')]);
    fputcsv($output, ['CA mois en cours (€)', number_format($stats['monthly_revenue'], 2, '.', '')]);
    fputcsv($output, ['Export généré le', $now->format('d/m/Y à H:i:s')]);
    
    fclose($output);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'export : ' . $e->getMessage()
    ]);
}
?>