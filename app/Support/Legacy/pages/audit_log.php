<?php
/* Page-level helper functions/constants moved out of audit_log.php */

function audit_label(string $value): string {
    $value = str_replace(['_', '-'], ' ', trim($value));
    $value = preg_replace('/\s+/', ' ', $value);
    return $value === '' ? 'Activity' : ucwords(strtolower($value));
}

function audit_module(array $r): string {
    $target = strtolower((string)($r['target_type'] ?? ''));
    $action = strtolower((string)($r['action'] ?? ''));
    $haystack = $target . ' ' . $action;
    $modules = [
        'loading ticket' => ['loading_ticket', 'loading ticket', 'ticket'],
        'authority to withdraw' => ['authority', 'atw', 'withdraw'],
        'truck management' => ['truck', 'plate', 'compartment', 'seal'],
        'user management' => ['user', 'account', 'login', 'logout', 'password', 'role'],
        'product management' => ['product', 'fuel', 'tank'],
        'messaging' => ['message', 'attachment'],
    ];
    foreach ($modules as $label => $terms) {
        foreach ($terms as $term) {
            if (strpos($haystack, $term) !== false) return $label;
        }
    }
    return trim((string)($r['target_type'] ?? '')) !== '' ? audit_label((string)$r['target_type']) : 'System';
}

function audit_details($raw): array {
    $raw = (string)$raw;
    if ($raw === '') return [];
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) return $decoded;
    return ['Details' => $raw];
}

function audit_json_value($value): string {
    if (is_array($value) || is_object($value)) {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return $encoded === false ? '[Unable to display details]' : $encoded;
    }
    if (is_bool($value)) return $value ? 'Yes' : 'No';
    if ($value === null || $value === '') return '—';
    return (string)$value;
}
