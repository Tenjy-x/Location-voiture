<h2>Utilisateurs</h2>
<table class="table bg-white shadow-sm">
    <thead class="thead-dark">
    <tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Inscrit le</th></tr>
    </thead>
    <tbody>
    <?php foreach ($utilisateurs as $u): ?>
        <tr>
            <td><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
                <?php if ($u['id_utilisateur'] == $utilisateur['id_utilisateur']): ?>
                    <?= htmlspecialchars($u['role']) ?> (vous)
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
            <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
