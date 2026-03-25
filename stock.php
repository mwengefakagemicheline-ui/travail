<?php
require_once 'db.php';

function ajouterProduit($reference, $nom, $prix, $stockInitial = 0) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO produits (reference, nom, prix, stock) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$reference, $nom, $prix, $stockInitial]);
}

function bonEntree($produitId, $quantite, $commentaire = '') {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO mouvement_stock (produit_id, type, quantite, commentaire) VALUES (?, 'ENTREE', ?, ?)");
        $stmt->execute([$produitId, $quantite, $commentaire]);

        $stmt2 = $pdo->prepare("UPDATE produits SET stock = stock + ? WHERE id = ?");
        $stmt2->execute([$quantite, $produitId]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function bonSortie($produitId, $quantite, $commentaire = '') {
    global $pdo;
    $stmtCheck = $pdo->prepare("SELECT stock, nom FROM produits WHERE id = ?");
    $stmtCheck->execute([$produitId]);
    $produit = $stmtCheck->fetch();
    if (!$produit) {
        throw new Exception('Produit introuvable');
    }
    if ($produit['stock'] < $quantite) {
        throw new Exception('Stock insuffisant pour ' . $produit['nom']);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO mouvement_stock (produit_id, type, quantite, commentaire) VALUES (?, 'SORTIE', ?, ?)");
        $stmt->execute([$produitId, $quantite, $commentaire]);

        $stmt2 = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
        $stmt2->execute([$quantite, $produitId]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function etatStock() {
    global $pdo;
    $stmt = $pdo->query("SELECT id, reference, nom, stock, prix FROM produits ORDER BY nom");
    return $stmt->fetchAll();
}

function historiqueMouvements($limit = 100) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT m.*, p.reference, p.nom FROM mouvement_stock m JOIN produits p ON p.id = m.produit_id ORDER BY date_mouvement DESC LIMIT ?");
    $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function creerBonCommande($fournisseur, $lignes) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO bons_commande (fournisseur, statut) VALUES (?, 'EN_ATTENTE')");
        $stmt->execute([$fournisseur]);
        $bonId = $pdo->lastInsertId();

        $stmtL = $pdo->prepare("INSERT INTO bon_commande_lignes (bon_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
        foreach ($lignes as $ligne) {
            $stmtL->execute([$bonId, $ligne['produit_id'], $ligne['quantite'], $ligne['prix_unitaire']]);
        }

        $pdo->commit();
        return $bonId;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getBonsCommande() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM bons_commande ORDER BY date_commande DESC");
    return $stmt->fetchAll();
}

function getLignesBonCommande($bonId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT l.*, p.reference, p.nom FROM bon_commande_lignes l JOIN produits p ON p.id = l.produit_id WHERE bon_id = ?");
    $stmt->execute([$bonId]);
    return $stmt->fetchAll();
}
