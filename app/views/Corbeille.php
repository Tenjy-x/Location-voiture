<?php $estAdmin = $utilisateur['role'] === 'admin'; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Corbeille</h2>
</div>

<div class="alert alert-info">
    Les éléments ci-dessous ont été supprimés logiquement (colonne <code>deleted_at</code> remplie).
    La restauration conserve les données liées ; la suppression définitive est réservée à l'administrateur.
</div>

<h3 class="h4 mt-4">Véhicules supprimés (<?= count($vehicules) ?>)</h3>
<?php if (empty($vehicules)): ?>
    <div class="alert alert-light border">Aucun véhicule dans la corbeille.</div>
<?php else: ?>
    <table class="table table-hover bg-white shadow-sm">
        <thead class="thead-dark">
        <tr><th>Immatriculation</th><th>Type</th><th>Marque / Modèle</th><th>Supprimé le</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($vehicules as $v): ?>
            <tr>
                <td><b><?= htmlspecialchars($v['immatriculation']) ?></b></td>
                <td><?= htmlspecialchars($v['nom_type']) ?></td>
                <td><?= htmlspecialchars($v['marque'] . ' ' . $v['modele']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($v['deleted_at'])) ?></td>
                <td class="text-nowrap">
                    <form method="POST" action="/corbeille/vehicules/<?= $v['id_vehicule'] ?>/restaurer" class="d-inline">
                        <button class="btn btn-sm btn-success">Restaurer</button>
                    </form>
                    <?php if ($estAdmin): ?>
                        <form method="POST" action="/corbeille/vehicules/<?= $v['id_vehicule'] ?>/supprimer" class="d-inline"
                              onsubmit="return confirm('Supprimer définitivement ce véhicule ? Cette action est irréversible.')">
                            <button class="btn btn-sm btn-danger">Supprimer définitivement</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h3 class="h4 mt-4">Utilisateurs supprimés (<?= count($utilisateurs) ?>)</h3>
<?php if (empty($utilisateurs)): ?>
    <div class="alert alert-light border">Aucun utilisateur dans la corbeille.</div>
<?php else: ?>
    <table class="table table-hover bg-white shadow-sm">
        <thead class="thead-dark">
        <tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Supprimé le</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($u['deleted_at'])) ?></td>
                <td class="text-nowrap">
                    <form method="POST" action="/corbeille/utilisateurs/<?= $u['id_utilisateur'] ?>/restaurer" class="d-inline">
                        <button class="btn btn-sm btn-success">Restaurer</button>
                    </form>
                    <?php if ($estAdmin): ?>
                        <form method="POST" action="/corbeille/utilisateurs/<?= $u['id_utilisateur'] ?>/supprimer" class="d-inline"
                              onsubmit="return confirm('Supprimer définitivement cet utilisateur ? Cette action est irréversible.')">
                            <button class="btn btn-sm btn-danger">Supprimer définitivement</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
