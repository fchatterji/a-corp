<?php include "Partials/header.php"; ?>
<?php include "Partials/loggedInNav.php"; ?>

<div class="row">
    <table class="table table-bordered">
        <thead>
            <tr class="info">
                <th>Membre</th>
                <th>Rôle</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($membershipList as $membership): ?>
                <tr>
                    <td><?= e($membership['email'] ?? $membership['userId']) ?></td>
                    <td><?= e($membership['role']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include "Partials/footer.php"; ?>
