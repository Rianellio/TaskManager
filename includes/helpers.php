<?php
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input_str(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

function int_or_null($value): ?int
{
    if (!is_scalar($value)) {
        return null;
    }
    $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $int === false ? null : $int;
}

function valid_date(string $value): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value ? $value : null;
}

function fmt_date(?string $value): string
{
    return $value ? date('d/m/Y', strtotime($value)) : '—';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, reload the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function options(array $items, ?int $selected, ?string $empty = null): string
{
    $html = $empty !== null ? '<option value="">' . e($empty) . '</option>' : '';
    foreach ($items as $item) {
        $html .= '<option value="' . (int)$item->id . '"' . ($item->id === $selected ? ' selected' : '') . '>' . e($item->name) . '</option>';
    }
    return $html;
}

function sort_link(string $key, string $label, array $filters): string
{
    $active = $filters['sort'] === $key;
    $dir = $active && $filters['dir'] === 'asc' ? 'desc' : 'asc';
    $query = array_filter($filters, fn($v) => $v !== null && $v !== '');
    $query['sort'] = $key;
    $query['dir'] = $dir;
    $arrow = $active ? ($filters['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="index.php?' . e(http_build_query($query)) . '">' . e($label) . $arrow . '</a>';
}

function aria_sort(string $key, array $filters): string
{
    if ($filters['sort'] !== $key) {
        return '';
    }
    return ' aria-sort="' . ($filters['dir'] === 'asc' ? 'ascending' : 'descending') . '"';
}

function csv_safe($value): string
{
    $value = (string)$value;
    return $value !== '' && strpbrk($value[0], '=+-@') !== false ? "'" . $value : $value;
}
