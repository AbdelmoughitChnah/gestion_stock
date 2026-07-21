<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$type = (string) ($_GET['type'] ?? 'produits');

if (!in_array($type, ['produits', 'mouvements'], true)) {
    http_response_code(400);
    exit('Type export invalide.');
}

$filename = $type . '_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'wb');
if ($output === false) {
    exit('Erreur export.');
}

if ($type === 'produits') {
    fputcsv($output, ['ID', 'Nom', 'SKU', 'Categorie', 'Fournisseur', 'Prix achat', 'Prix vente', 'Stock', 'Seuil', 'Actif']);
    $stmt = $pdo->prepare('SELECT p.id, p.nom, p.sku, c.nom AS categorie, f.nom AS fournisseur, p.prix_achat, p.prix_vente, p.quantite_stock, p.seuil_alerte, p.actif
                           FROM produits p
                           LEFT JOIN categories c ON c.id = p.categorie_id
                           LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
                           ORDER BY p.nom ASC');
    $stmt->execute();
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'],
            $row['nom'],
            $row['sku'],
            $row['categorie'],
            $row['fournisseur'],
            $row['prix_achat'],
            $row['prix_vente'],
            $row['quantite_stock'],
            $row['seuil_alerte'],
            $row['actif'],
        ]);
    }
}

if ($type === 'mouvements') {
    $startDate = trim((string) ($_GET['start_date'] ?? ''));
    $endDate = trim((string) ($_GET['end_date'] ?? ''));

    fputcsv($output, ['ID', 'Date', 'Type', 'Produit', 'SKU', 'Quantite', 'Prix unitaire', 'Reference', 'Utilisateur', 'Commentaire']);

    $sql = 'SELECT m.id, m.date_mouvement, m.type_mouvement, p.nom AS produit, p.sku, m.quantite, m.prix_unitaire, m.reference_doc, u.nom AS utilisateur, m.commentaire
            FROM mouvements_stock m
            INNER JOIN produits p ON p.id = m.produit_id
            INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
            WHERE 1 = 1';
    $params = [];

    if ($startDate !== '') {
        $sql .= ' AND DATE(m.date_mouvement) >= :start_date';
        $params['start_date'] = $startDate;
    }
    if ($endDate !== '') {
        $sql .= ' AND DATE(m.date_mouvement) <= :end_date';
        $params['end_date'] = $endDate;
    }

    $sql .= ' ORDER BY m.date_mouvement DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'],
            $row['date_mouvement'],
            $row['type_mouvement'],
            $row['produit'],
            $row['sku'],
            $row['quantite'],
            $row['prix_unitaire'],
            $row['reference_doc'],
            $row['utilisateur'],
            $row['commentaire'],
        ]);
    }
}

fclose($output);
exit;
