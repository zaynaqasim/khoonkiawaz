<?php
// Blood-group compatibility, eligibility and donor matching (FR-6, FR-8, FR-9, FR-13).

const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

// Patient group => donor groups that can give to it (red cells).
const COMPAT = [
    'A+'  => ['A+', 'A-', 'O+', 'O-'],
    'A-'  => ['A-', 'O-'],
    'B+'  => ['B+', 'B-', 'O+', 'O-'],
    'B-'  => ['B-', 'O-'],
    'AB+' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
    'AB-' => ['A-', 'B-', 'AB-', 'O-'],
    'O+'  => ['O+', 'O-'],
    'O-'  => ['O-'],
];

const AREAS = ['H-12 (NUST)', 'G-13', 'G-8', 'H-8', 'I-8', 'F-10', 'Bahria Town', 'Satellite Town'];

function can_give(string $donorGroup, string $patientGroup): bool
{
    return in_array($donorGroup, COMPAT[$patientGroup] ?? [], true);
}

/** Months a donor must wait after a whole-blood donation: 3 for men, 4 for women. */
function wait_months(?string $gender): int
{
    return $gender === 'Male' ? 3 : 4;
}

/** Date the donor can give again, or null if eligible now. */
function next_eligible(?string $lastDonation, ?string $gender): ?string
{
    if (!$lastDonation) {
        return null;
    }
    $next = date('Y-m-d', strtotime($lastDonation . ' +' . wait_months($gender) . ' months'));
    return $next > date('Y-m-d') ? $next : null;
}

/** SQL condition: the donor's eligibility interval has passed (FR-6). */
function eligible_sql(string $alias = 'd'): string
{
    return "($alias.last_donation_date IS NULL OR $alias.last_donation_date <= "
         . "DATE_SUB(CURDATE(), INTERVAL (CASE WHEN $alias.gender = 'Male' THEN 3 ELSE 4 END) MONTH))";
}

/**
 * Compatible, eligible, available, active donors for a patient group (FR-9).
 * The phone number is deliberately NOT selected (NFR-7).
 */
function find_donors(string $patientGroup, ?string $area = null, ?int $excludeUserId = null, bool $withEmail = false): array
{
    $groups = COMPAT[$patientGroup];
    $marks = implode(',', array_fill(0, count($groups), '?'));
    $cols = 'u.id, u.name, d.blood_group, d.area, d.donation_count' . ($withEmail ? ', u.email' : '');
    $sql = "SELECT $cols FROM donor_profiles d JOIN users u ON u.id = d.user_id
            WHERE u.status = 'active' AND u.is_donor = 1 AND d.is_available = 1
              AND d.blood_group IN ($marks) AND " . eligible_sql();
    $params = $groups;
    if ($area) {
        $sql .= ' AND d.area = ?';
        $params[] = $area;
    }
    if ($excludeUserId) {
        $sql .= ' AND u.id <> ?';
        $params[] = $excludeUserId;
    }
    $sql .= ' ORDER BY (d.blood_group = ?) DESC, d.donation_count DESC, u.name LIMIT 100';
    $params[] = $patientGroup;
    return q($sql, $params)->fetchAll();
}

/** Human label for a request's state; approved requests past their deadline count as expired (FR-12). */
function request_state(array $r): string
{
    if ($r['status'] === 'approved') {
        return strtotime($r['deadline']) > time() ? 'Live' : 'Expired';
    }
    return [
        'pending'   => 'Pending approval',
        'rejected'  => 'Rejected',
        'fulfilled' => 'Fulfilled',
        'removed'   => 'Removed',
    ][$r['status']];
}

function state_chip(string $state): string
{
    $class = ['Live' => 'green', 'Accepted' => 'green', 'Active' => 'green', 'Available' => 'green',
              'Pending approval' => 'amber', 'Pending' => 'amber', 'Urgent' => 'amber',
              'Rejected' => 'red', 'Removed' => 'red', 'Declined' => 'red', 'Suspended' => 'red'][$state] ?? '';
    return '<span class="chip ' . $class . '">' . e($state) . '</span>';
}
