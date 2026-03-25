<?php
require_once 'stock.php';

$message = '';
$error = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!empty($_POST['action'])) {
            switch ($_POST['action']) {
                case 'ajouter_produit':
                    ajouterProduit($_POST['reference'], $_POST['nom'], (float)$_POST['prix'], (int)$_POST['stock_initial']);
                    $message = 'Produit ajouté.';
                    break;
                case 'bon_entree':
                    bonEntree((int)$_POST['produit_id'], (int)$_POST['quantite_entree'], $_POST['commentaire_entree']);
                    $message = 'Bon d\'entrée enregistré.';
                    break;
                case 'bon_sortie':
                    bonSortie((int)$_POST['produit_id_sortie'], (int)$_POST['quantite_sortie'], $_POST['commentaire_sortie']);
                    $message = 'Bon de sortie enregistré.';
                    break;
                case 'bon_commande':
                    $lignes = [];
                    if (!empty($_POST['commande_produit_id']) && is_array($_POST['commande_produit_id'])) {
                        foreach ($_POST['commande_produit_id'] as $i => $id) {
                            $q = (int)$_POST['commande_quantite'][$i];
                            $p = (float)$_POST['commande_prix'][$i];
                            if ($id && $q > 0 && $p >= 0) {
                                $lignes[] = ['produit_id' => (int)$id, 'quantite' => $q, 'prix_unitaire' => $p];
                            }
                        }
                    }
                    if (empty($lignes)) {
                        throw new Exception('La commande doit contenir au moins une ligne valide.');
                    }
                    creerBonCommande($_POST['fournisseur'], $lignes);
                    $message = 'Bon de commande créé.';
                    break;
                default:
                    throw new Exception('Action inconnue');
            }
        }
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

$produits = etatStock();
$mouvements = historiqueMouvements(20);
$bons_commande = getBonsCommande();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion entrées/sorties</title>
    <style>body{font-family:Arial, sans-serif;margin:20px} .success{color:green}.error{color:red}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:4px;text-align:left}</style>
</head>
<body>
<h1>Gestion stock commercial</h1>
<?php if ($message): ?><p class="success"><?=htmlspecialchars($message)?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?=htmlspecialchars($error)?></p><?php endif; ?>

<h2>1) Ajouter produit</h2>
<form method="post">
    <input type="hidden" name="action" value="ajouter_produit">
    Référence <input name="reference" required>
    Nom <input name="nom" required>
    Prix <input name="prix" type="number" step="0.01" value="0" required>
    Stock initial <input name="stock_initial" type="number" min="0" value="0" required>
    <button>Ajouter</button>
</form>

<h2>2) Bon d'entrée</h2>
<form method="post">
    <input type="hidden" name="action" value="bon_entree">
    Produit <select name="produit_id" required><?php foreach($produits as $p): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['reference'].' - '.$p['nom'])?></option><?php endforeach; ?></select>
    Quantité <input name="quantite_entree" type="number" min="1" value="1" required>
    Commentaire <input name="commentaire_entree" value="Réception fournisseur">
    <button>Enregistrer</button>
</form>

<h2>3) Bon de sortie</h2>
<form method="post">
    <input type="hidden" name="action" value="bon_sortie">
    Produit <select name="produit_id_sortie" required><?php foreach($produits as $p): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['reference'].' - '.$p['nom'])?></option><?php endforeach; ?></select>
    Quantité <input name="quantite_sortie" type="number" min="1" value="1" required>
    Commentaire <input name="commentaire_sortie" value="Vente client">
    <button>Enregistrer</button>
</form>

<h2>4) Bon de commande</h2>
<form method="post">
    <input type="hidden" name="action" value="bon_commande">
    Fournisseur <input name="fournisseur" required>
    <div id="lignes">
        <div>
            Produit <select name="commande_produit_id[]"><option value=""></option><?php foreach($produits as $p): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['reference'].' - '.$p['nom'])?></option><?php endforeach; ?></select>
            Qté <input name="commande_quantite[]" type="number" min="0" value="0">
            Prix <input name="commande_prix[]" type="number" step="0.01" min="0" value="0">
        </div>
    </div>
    <p><button type="button" onclick="ajouterLigne()">+ Ligne</button></p>
    <button>Créer bon de commande</button>
</form>

<script>
function ajouterLigne(){
    const container = document.getElementById('lignes');
    const div = document.createElement('div');
    div.innerHTML = `Produit <select name="commande_produit_id[]"><option value=""></option><?php foreach($produits as $p): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['reference'].' - '.$p['nom'])?></option><?php endforeach; ?></select> Qté <input name="commande_quantite[]" type="number" min="0" value="0"> Prix <input name="commande_prix[]" type="number" step="0.01" min="0" value="0"> <button type="button" onclick="this.parentNode.remove()">Suppr</button>`;
    container.appendChild(div);
}
</script>

<h2>État du stock</h2>
<table><thead><tr><th>Réf</th><th>Nom</th><th>Stock</th><th>Prix</th></tr></thead><tbody>
<?php foreach($produits as $p): ?>
    <tr><td><?=htmlspecialchars($p['reference'])?></td><td><?=htmlspecialchars($p['nom'])?></td><td><?=$p['stock']?></td><td><?=$p['prix']?></td></tr>
<?php endforeach; ?>
</tbody></table>

<h2>Historique des mouvements</h2>
<table><thead><tr><th>Date</th><th>Type</th><th>Produit</th><th>Qté</th><th>Commentaire</th></tr></thead><tbody>
<?php foreach($mouvements as $m): ?>
    <tr><td><?=$m['date_mouvement']?></td><td><?=$m['type']?></td><td><?=htmlspecialchars($m['reference'].' - '.$m['nom'])?></td><td><?=$m['quantite']?></td><td><?=htmlspecialchars($m['commentaire'])?></td></tr>
<?php endforeach; ?>
</tbody></table>

<h2>Bons de commande</h2>
<?php foreach($bons_commande as $bon): ?>
    <div style="border:1px solid #ccc;margin-bottom:8px;padding:8px;">
        <strong>Bon #<?=$bon['id']?></strong> fournisseur: <?=htmlspecialchars($bon['fournisseur'])?>, statut: <?=$bon['statut']?>, date: <?=$bon['date_commande']?>
        <ul>
            <?php foreach(getLignesBonCommande($bon['id']) as $l): ?>
                <li><?=htmlspecialchars($l['reference'].' - '.$l['nom'])?> : <?=$l['quantite']?> x <?=$l['prix_unitaire']?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endforeach; ?>

</body>
</html>
