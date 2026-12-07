<?php $nomsMois = ['01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril', '05' => 'Mai', '06' => 'Juin',
                   '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-outline-secondary" href="/calendrier?mois=<?= $moisPrec ?>">‹ Mois précédent</a>
    <h2><?= $nomsMois[substr($mois, 5, 2)] . ' ' . substr($mois, 0, 4) ?></h2>
    <a class="btn btn-outline-secondary" href="/calendrier?mois=<?= $moisSuiv ?>">Mois suivant ›</a>
</div>

<table class="table table-bordered bg-white" style="table-layout: fixed;">
    <thead class="thead-light">
    <tr><th>Lun</th><th>Mar</th><th>Mer</th><th>Jeu</th><th>Ven</th><th>Sam</th><th>Dim</th></tr>
    </thead>
    <tbody>
    <tr>
        <?php
        // cases vides avant le 1er du mois
        for ($i = 0; $i < $decalage; $i++) echo '<td class="bg-light"></td>';
        $colonne = $decalage;

        foreach ($parJour as $date => $reservations):
            if ($colonne == 7) { echo '</tr><tr>'; $colonne = 0; }
            $colonne++;
            $estAujourdhui = $date === date('Y-m-d');
        ?>
            <td style="height: 110px; vertical-align: top;" class="<?= $estAujourdhui ? 'table-info' : '' ?>">
                <div class="d-flex justify-content-between">
                    <b><?= (int) substr($date, 8, 2) ?></b>
                    <?php if ($date >= date('Y-m-d')): ?>
                        <a href="/reservations/nouvelle?jour=<?= $date ?>" title="Réserver ce jour">+</a>
                    <?php endif; ?>
                </div>
                <?php foreach ($reservations as $r): ?>
                    <div class="small text-truncate <?= $r['id_utilisateur'] == $utilisateur['id_utilisateur'] ? 'bg-primary text-white' : 'bg-secondary text-white' ?> rounded px-1 mb-1"
                         title="<?= htmlspecialchars($r['immatriculation'] . ' - ' . $r['prenom'] . ' ' . $r['nom']) ?>">
                        <?= htmlspecialchars($r['immatriculation']) ?>
                    </div>
                <?php endforeach; ?>
            </td>
        <?php endforeach;
        // cases vides après le dernier jour
        for ($i = $colonne; $i < 7; $i++) echo '<td class="bg-light"></td>';
        ?>
    </tr>
    </tbody>
</table>
<p class="small"><span class="badge badge-primary">Bleu</span> mes réservations · <span class="badge badge-secondary">Gris</span> les autres</p>
