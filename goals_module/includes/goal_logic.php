<?php
// Business rules for the Goals and Progress module: validation + progress calculation.

const GOAL_TYPES = [
    'weight'                => ['label' => 'Weight target',       'unit' => 'kg',  'min' => 20, 'max' => 300],
    'weekly_distance'       => ['label' => 'Weekly distance',     'unit' => 'km',  'min' => 1,  'max' => 500],
    'weekly_active_minutes' => ['label' => 'Weekly active time',  'unit' => 'min', 'min' => 10, 'max' => 3000],
];

function fmt_num(float $n): string {   // 5.0 -> "5", 5.5 -> "5.5"
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}

/** Monday 00:00 -> next Monday 00:00 for the week containing $now. */
function week_bounds(?DateTimeImmutable $now = null): array {
    $now = $now ?? new DateTimeImmutable('now');
    $mon = $now->modify('monday this week')->setTime(0, 0);
    return [$mon->format('Y-m-d H:i:s'), $mon->modify('+7 days')->format('Y-m-d H:i:s')];
}

function latest_weight(int $userId): ?float {
    $st = db()->prepare(
        "SELECT m.value FROM measurements m JOIN measurement_types t ON t.type_id = m.type_id
         WHERE m.user_id = ? AND t.name = 'Weight' ORDER BY m.measured_at DESC, m.measurement_id DESC LIMIT 1");
    $st->execute([$userId]);
    $v = $st->fetchColumn();
    return $v === false ? null : (float)$v;
}

function week_total(int $userId, string $column): float {
    [$from, $to] = week_bounds();
    $st = db()->prepare("SELECT COALESCE(SUM($column),0) FROM activities WHERE user_id = ? AND logged_at >= ? AND logged_at < ?");
    $st->execute([$userId, $from, $to]);
    return (float)$st->fetchColumn();
}

/** Adds current_value, percent, detail text, overdue flag to a goal row. Also auto-marks a reached weight goal as achieved. */
function with_progress(array $g): array {
    $unit   = GOAL_TYPES[$g['goal_type']]['unit'];
    $target = (float)$g['target_value'];
    $g['unit'] = $unit;
    $g['target_value'] = $target;
    $g['start_value']  = $g['start_value'] === null ? null : (float)$g['start_value'];

    if ($g['goal_type'] === 'weight') {
        $start = $g['start_value'];
        $now   = latest_weight((int)$g['user_id']);
        if ($now === null) $now = $start;
        $span  = abs($start - $target);
        $moved = ($target < $start) ? ($start - $now) : ($now - $start);   // positive = moving the right way
        $pct   = $span > 0 ? (int)round(max(0, min(100, $moved / $span * 100))) : 100;
        $g['current_value'] = $now;
        $verb = $target < $start ? 'lost' : 'gained';
        $g['detail'] = fmt_num(abs(max(0, $moved))) . " kg $verb";
        if ($moved < 0) $g['detail'] = fmt_num(abs($moved)) . ' kg off track';
    } else {
        $col = $g['goal_type'] === 'weekly_distance' ? 'distance_km' : 'duration_min';
        $now = week_total((int)$g['user_id'], $col);
        $pct = $target > 0 ? (int)round(max(0, min(100, $now / $target * 100))) : 0;
        $g['current_value'] = $now;
        $g['detail'] = fmt_num($now) . ' of ' . fmt_num($target) . ' ' . $unit . ' this week';
    }
    $g['percent'] = $pct;

    // A reached weight goal is permanent -> mark achieved. Weekly goals repeat, so they stay active.
    if ($g['goal_type'] === 'weight' && $pct >= 100 && $g['status'] === 'active') {
        db()->prepare("UPDATE goals SET status='achieved', achieved_at=NOW() WHERE goal_id=? AND status='active'")
            ->execute([$g['goal_id']]);
        $g['status'] = 'achieved';
    }
    $g['overdue'] = $g['status'] === 'active' && $g['deadline'] !== null && $g['deadline'] < date('Y-m-d');
    return $g;
}

function auto_title(string $type, float $target, ?float $start): string {
    return match ($type) {
        'weight'                => $start !== null && $target < $start
                                   ? 'Lose ' . fmt_num($start - $target) . ' kg'
                                   : 'Gain ' . fmt_num($target - ($start ?? $target)) . ' kg',
        'weekly_distance'       => 'Run ' . fmt_num($target) . ' km / week',
        'weekly_active_minutes' => 'Be active ' . fmt_num($target) . ' min / week',
    };
}

/** Validates one value; returns [float|null, error|null]. Rejects text, negatives, zero, NaN/INF and out-of-range. */
function parse_target(mixed $raw, string $type): array {
    if ($raw === null || $raw === '' || !is_numeric($raw)) return [null, 'Target must be a number.'];
    $v = (float)$raw;
    if (!is_finite($v) || $v <= 0) return [null, 'Target must be greater than zero.'];
    $r = GOAL_TYPES[$type];
    if ($v < $r['min'] || $v > $r['max']) return [null, "Target for this goal must be between {$r['min']} and {$r['max']} {$r['unit']}."];
    return [round($v, 2), null];
}

function parse_deadline(mixed $raw, bool $required = false): array {
    if ($raw === null || $raw === '') return $required ? [null, 'Deadline is required.'] : [null, null];
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$raw);
    if (!$d || $d->format('Y-m-d') !== $raw) return [null, 'Deadline must be a real date (YYYY-MM-DD).'];
    if ($d < new DateTimeImmutable('today')) return [null, 'Deadline cannot be in the past.'];
    if ($d > new DateTimeImmutable('+5 years')) return [null, 'Deadline is too far away (max 5 years).'];
    return [$d->format('Y-m-d'), null];
}
