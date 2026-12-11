<?php $estAdmin = $utilisateur['role'] === 'admin'; ?>
<h2>Utilisateurs</h2>
<table class="table bg-white shadow-sm">
    <thead class="thead-dark">
    <tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Inscrit le</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($utilisateurs as $u): ?>
        <tr>
            <td><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
                <?php if ($u['id_utilisateur'] == $utilisateur['id_utilisateur']): ?>
                    <?= htmlspecialchars($u['role']) ?> (vous)
                <?php elseif (!$estAdmin): ?>
                    <?= htmlspecialchars($u['role']) ?>
                <?php else: ?>
                    <form method="POST" action="/admin/utilisateurs/<?= $u['id_utilisateur'] ?>/role" class="form-inline">
                        <select name="role" class="form-control form-control-sm mr-1">
                            <?php foreach (['employe', 'gestionnaire', 'admin'] as $role): ?>
                                <option value="<?= $role ?>" <?= $u['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-primary">Changer</button>
                    </form>
                <?php endif; ?>
            </td>
            <td>
                <?php if (empty($u['deleted_at'])): ?>
                    <span class="badge badge-success">Actif</span>
                <?php else: ?>
                    <span class="badge badge-secondary">Inactif</span>
                <?php endif; ?>
            </td>
            <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
            <td class="d-flex">
                <a href="/admin/utilisateurs/<?= $u['id_utilisateur'] ?>" class="btn btn-sm btn-outline-primary mr-1">Détail</a>
                <?php if ($estAdmin && $u['id_utilisateur'] != $utilisateur['id_utilisateur']): ?>
                    <?php if (empty($u['deleted_at'])): ?>
                        <form method="POST" action="/admin/utilisateurs/<?= $u['id_utilisateur'] ?>/desactiver"
                              onsubmit="return confirm('Désactiver cet utilisateur ?')">
                            <button class="btn btn-sm btn-danger">Désactiver</button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="/admin/utilisateurs/<?= $u['id_utilisateur'] ?>/reactiver">
                            <button class="btn btn-sm btn-success">Réactiver</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
