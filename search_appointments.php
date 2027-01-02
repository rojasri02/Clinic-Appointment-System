
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $search = trim($_GET['q'] ?? '');

    $sql = "SELECT id, patient_name, email, phone, gender, doctor,
                   appointment_date, appointment_time, reason, status
            FROM appointments
            WHERE patient_name LIKE ?
               OR email LIKE ?
               OR phone LIKE ?
               OR doctor LIKE ?
               OR reason LIKE ?
               OR status LIKE ?
               OR CAST(id AS CHAR) LIKE ?
            ORDER BY id DESC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception('Query preparation failed.');
    }

    $keyword = '%' . $search . '%';

    $stmt->bind_param(
        'sssssss',
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();

    // Generate reverse serial numbers.
    // Latest appointment gets the highest number.
    // Cancelled appointments are excluded.
    $activeAppointmentCount = 0;

    foreach ($rows as $row) {
        $currentStatus = strtolower(trim($row['status'] ?: 'pending'));

        if ($currentStatus !== 'cancelled') {
            $activeAppointmentCount++;
        }
    }

    $serialNumber = $activeAppointmentCount;

    foreach ($rows as &$row) {
        $currentStatus = strtolower(trim($row['status'] ?: 'pending'));

        if ($currentStatus === 'cancelled') {
            $row['display_number'] = null;
        } else {
            $row['display_number'] = $serialNumber;
            $serialNumber--;
        }
    }

    unset($row);

    ob_start();

    foreach ($rows as $row) {

        $aptId = $row['id'];
        $patient = $row['patient_name'];
        $statusKey = strtolower(trim($row['status'] ?: 'pending'));
        $badge = status_badge_meta($statusKey);
        ?>

        <tr
            data-id="<?php echo e($aptId); ?>"
            data-serial="<?php echo e($row['display_number'] ?? ''); ?>"
            data-patient="<?php echo e($patient); ?>"
            data-email="<?php echo e($row['email']); ?>"
            data-phone="<?php echo e($row['phone']); ?>"
            data-gender="<?php echo e($row['gender']); ?>"
            data-doctor="<?php echo e($row['doctor']); ?>"
            data-date="<?php echo e($row['appointment_date']); ?>"
            data-time="<?php echo e($row['appointment_time']); ?>"
            data-reason="<?php echo e($row['reason']); ?>"
            data-status="<?php echo e($statusKey); ?>"
            data-status-label="<?php echo e($badge['label']); ?>"
        >

            <!-- Serial Number -->
            <td class="font-mono-num text-secondary text-nowrap appointment-serial">
                <?php
                echo $row['display_number'] !== null
                    ? e($row['display_number'])
                    : '—';
                ?>
            </td>

            <!-- Patient -->
            <td>
                <span class="table-cell-primary">
                    <?php echo e($patient); ?>
                </span>
            </td>

            <!-- Doctor -->
            <td><?php echo e($row['doctor']); ?></td>

            <!-- Date -->
            <td class="font-mono-num text-nowrap">
                <?php echo e($row['appointment_date']); ?>
            </td>

            <!-- Time -->
            <td class="font-mono-num text-nowrap">
                <?php echo e($row['appointment_time']); ?>
            </td>

            <!-- Reason -->
            <td><?php echo e($row['reason']); ?></td>

            <!-- Status -->
            <td>
                <span class="status-badge <?php echo e($badge['class']); ?>">
                    <i class="bi <?php echo e($badge['icon']); ?>"></i>
                    <?php echo e($badge['label']); ?>
                </span>
            </td>

            <!-- Actions -->
            <td class="text-end text-nowrap">
                <div class="d-inline-flex gap-1 align-items-center">

                    <!-- View -->
                    <button
                        type="button"
                        class="btn-icon-action"
                        title="View Details"
                        aria-label="View appointment details"
                        data-action="view-appointment"
                        data-bs-toggle="modal"
                        data-bs-target="#viewAppointmentModal"
                    >
                        <i class="bi bi-eye"></i>
                    </button>

                    <?php if (in_array($statusKey, ['pending', 'confirmed'], true)): ?>

                        <!-- Edit -->
                        <a
                            href="edit_appointment.php?id=<?php echo e($aptId); ?>"
                            class="btn-icon-action"
                            title="Edit Appointment"
                            aria-label="Edit appointment"
                        >
                            <i class="bi bi-pencil-square"></i>
                        </a>

                    <?php endif; ?>

                    <?php if ($statusKey === 'pending'): ?>

                        <!-- Confirm -->
                        <form method="POST" action="appointments.php" class="d-inline">
                            <?php echo csrf_field(); ?>

                            <input type="hidden" name="action" value="confirm">
                            <input type="hidden" name="appointment_id"
                                   value="<?php echo e($aptId); ?>">

                            <button
                                type="submit"
                                class="btn-icon-action"
                                title="Confirm Appointment"
                                aria-label="Confirm appointment"
                            >
                                <i class="bi bi-check-circle"></i>
                            </button>
                        </form>

                    <?php endif; ?>

                    <?php if (in_array($statusKey, ['pending', 'confirmed'], true)): ?>

                        <!-- Complete -->
                        <form method="POST" action="appointments.php" class="d-inline">
                            <?php echo csrf_field(); ?>

                            <input type="hidden" name="action" value="complete">
                            <input type="hidden" name="appointment_id"
                                   value="<?php echo e($aptId); ?>">

                            <button
                                type="submit"
                                class="btn-icon-action"
                                title="Mark Completed"
                                aria-label="Mark appointment completed"
                            >
                                <i class="bi bi-check2"></i>
                            </button>
                        </form>

                        <!-- Cancel -->
                        <form
                            method="POST"
                            action="appointments.php"
                            class="d-inline"
                            data-confirm="Cancel appointment #<?php echo e($aptId); ?>?"
                        >
                            <?php echo csrf_field(); ?>

                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="appointment_id"
                                   value="<?php echo e($aptId); ?>">

                            <button
                                type="submit"
                                class="btn-icon-action btn-delete"
                                title="Cancel Appointment"
                                aria-label="Cancel appointment"
                            >
                                <i class="bi bi-x-circle"></i>
                            </button>
                        </form>

                    <?php endif; ?>

                    <!-- Delete -->
                    <form
                        method="POST"
                        action="appointments.php"
                        class="d-inline"
                        data-confirm="Permanently delete appointment #<?php echo e($aptId); ?>?"
                    >
                        <?php echo csrf_field(); ?>

                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="appointment_id"
                               value="<?php echo e($aptId); ?>">

                        <button
                            type="submit"
                            class="btn-icon-action btn-delete"
                            title="Delete Appointment"
                            aria-label="Delete appointment"
                        >
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>

                </div>
            </td>

        </tr>

        <?php
    }

    $html = ob_get_clean();

    echo json_encode([
        'success' => true,
        'html' => $html,
        'count' => count($rows)
    ]);

} catch (Throwable $e) {

    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to search appointments.'
    ]);
}
