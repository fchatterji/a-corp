<?php include "Partials/header.php"; ?>
<?php include "Partials/loggedInNav.php"; ?>

<!-- messages -->
<div class="row">
    <?php if (isset($_SESSION['reservationErrorMessage'])): ?>
        <p class="alert alert-danger">
        <?= e($_SESSION['reservationErrorMessage']) ?>
        <?php unset($_SESSION['reservationErrorMessage']); ?>
        </p>
    <?php endif ?>


    <?php if (isset($_SESSION['loginSuccessMessage'])): ?>
        <p class="alert alert-success">
        <?= e($_SESSION['loginSuccessMessage']) ?>
        <?php unset($_SESSION['loginSuccessMessage']); ?>
        </p>
    <?php endif ?>
</div>


<!-- date picker -->
<div class="row">
    <div class="col-md-12 text-center datePickerControls">
        <a class="btn btn-default btn-lg"
        href="/<?= e($organismId) ?>/reservations/<?= e($previousDay) ?>">
            <span class="glyphicon glyphicon-chevron-left" aria-hidden="true"></span>
        </a>

        <input data-toggle="datepicker" id="datepicker" class="btn btn-default btn-lg">

        <a class="btn btn-default btn-lg" href="/<?= e($organismId) ?>/reservations/<?= e($nextDay) ?>">
            <span class="glyphicon glyphicon-chevron-right" aria-hidden="true"></span>
        </a>
    </div>
</div>


<!-- reservations table -->
<div class="row">
    <div class="col-md-12">

        <!-- table layer -->
        <table class=" table table-responsive table-bordered">

            <thead>
                <tr class="info">
                    <th class="hoursHeading firstCellOfReservationTable">heure</th>
                    <?php foreach ($salleList as $salle): ?>
                        <th class="text-center">
                            <?= e($salle['name']) ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($possibleHoursList as $hour): ?>
                <tr>

                    <td>
                        <span class="hours"><?= e($hour['hour']) ?></span>
                    </td>

                    <?php foreach ($salleList as $salle): ?>
                    <td class=" tableContent td<?= e($salle['id']) ?>">
                        <a
                            href="#"
                            data-toggle="modal"
                            data-target="#createReservationModal"
                            data-starthour="<?= e($hour['hour']) ?>"
                            data-endhour="<?= e($hour['hour']) ?>"
                            data-currentsalleid="<?= e($salle['id']) ?>"
                            data-currentsalleplaces ="<?= e($salle['places']) ?>"
                            data-day="<?= e($day) ?>"
                        >
                            <span class="hiddenLink">link</span>
                        </a>
                    </td>

                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>


        <!-- reservation layer -->
        <div class="reservationContainer">

        <?php foreach ($reservations as $reservation): ?>

            <!-- calculate the coordinates to position the reservation -->
            <?php
            $reservation ["xCoordinate"] = array_search($reservation["name"], array_column($salleList, "name"));
            $reservation ["yCoordinate"] = $reservation["startHourId"] - 1;
            $reservation ["verticalSize"] = $reservation["endHourId"] - $reservation["startHourId"];
            ?>

            <!-- if the reservation was created by the current user, link to modify Reservation modal -->
            <?php if ((int) $reservation['userId'] === $userId): ?>
                <div class="reservation text-center well well-success" id="<?= e($reservation['id']) ?>">

                    <a
                    href="#"
                    data-toggle="modal"
                    data-target="#updateReservationModal"
                    data-starthourid="<?= e($reservation['startHourId']) ?>"
                    data-endhourid="<?= e($reservation['endHourId']) ?>"
                    data-currentsalleid="<?= e($reservation['salleId']) ?>"
                    data-currentsalleplaces ="<?= e($reservation['places']) ?>"
                    data-day="<?= e($day) ?>"
                    data-numguests="<?= e($reservation['numGuests']) ?>"
                    data-reservationid="<?= e($reservation['id']) ?>"
                    data-organismid ="<?= e($organismId) ?>"
                    data-title="<?= e($reservation['title']) ?>"
                    >
                        <?= e($reservation['title']) ?>
                    </a>

                </div>


            <!-- if the reservation exists but wasn't created by the current user, modal to alert the user -->
            <?php else: ?>
                <div class="reservation text-center well well-warning" id="<?= e($reservation['id']) ?>">
                    <a
                    href="#"
                    data-toggle="modal"
                    data-target="#alertNotCorrectUserModal"
                    >
                        <?= e($reservation['title']) ?>
                    </a>
                </div>

            <?php endif; ?>


            <script type="text/javascript">
                // code here uses the coordinates calculated in php to position the reservation in the table
                var reservation = (<?= json_encode($reservation, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);

                var tdClass = ".td" + reservation['salleId'];

                var tdHeight = $(tdClass).outerHeight();
                var tdWidth = $(tdClass).outerWidth();
                var borderHeight = $(tdClass);


                var reservationId = "#" + reservation["id"];

                $(reservationId).css({
                    "top": tdHeight * reservation["yCoordinate"],
                    "left": tdWidth * reservation["xCoordinate"],
                    "height": tdHeight * reservation["verticalSize"],
                    "width": tdWidth,
                })

            </script>

        <?php endforeach; ?>

        </div>
    </div>
</div>

<?php include "Partials/createReservationModal.php" ?>
<?php include "Partials/updateReservationModal.php" ?>

<!-- position reservations layer -->
<script type="text/javascript">

$( ".reservationContainer" ).position({
  my: "left top",
  at: "right bottom",
  of: ".firstCellOfReservationTable"
});

</script>



<!-- datepicker script -->
<script type="text/javascript">

    $('[data-toggle="datepicker"]').datepicker({
        autoPick: 'true',
        format: 'yyyy-mm-dd',
        date: '<?= e($day) ?>',
        weekStart: '1',
        filter: function(date) {
            if (date.getDay() === 0 || date.getDay() === 6) {
                return false; // Disable all Sundays and Saturdays
            }
        }
    });

    $("#datepicker").change(function() {
        var day = $('#datepicker').val();
        window.location.href = "/<?= e($organismId) ?>/reservations/" + day;
    });

</script>

<!-- table hover script -->
<script type="text/javascript">

    $(document).ready(function(){
        $('table tbody tr td').on('hover', function () {
            $(this).toggleClass('hoverCell');
        });
    });

</script>

<?php include "Partials/footer.php"; ?>
