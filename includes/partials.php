<?php
// Small HTML pieces reused on several pages.

/** Donor finder form (home page hero and search page). Sends a GET request to search.php. */
function finder_form(string $group = '', string $area = ''): string
{
    $g = '';
    foreach (BLOOD_GROUPS as $b) {
        $g .= '<option' . ($b === $group ? ' selected' : '') . '>' . e($b) . '</option>';
    }
    $a = '<option value="">All areas</option>';
    foreach (AREAS as $x) {
        $a .= '<option' . ($x === $area ? ' selected' : '') . '>' . e($x) . '</option>';
    }
    return '<form class="finder" method="get" action="search.php" role="search">'
        . '<div><label for="fg">Patient\'s blood group</label><select id="fg" name="g">' . $g . '</select></div>'
        . '<div><label for="fa">Area</label><select id="fa" name="area">' . $a . '</select></div>'
        . '<button class="btn" type="submit">Find donors</button></form>';
}

/** Dialog shown when a guest tries an action that needs an account. */
function login_dialog(): string
{
    return '<dialog id="needlogin" aria-labelledby="nl-title"><h2 id="nl-title" class="h3">Log in to continue</h2>'
        . '<p class="muted">Only verified university members can contact donors or help with requests. This keeps phone numbers safe.</p>'
        . '<div class="actions"><a class="btn" href="login.php?next=' . e(urlencode(current_page())) . '">Log in or register</a>'
        . '<button class="btn ghost" type="button" data-close>Not now</button></div></dialog>';
}

/** <option> list helper. */
function options(array $values, ?string $selected, string $emptyLabel = ''): string
{
    $html = $emptyLabel !== '' ? '<option value="">' . e($emptyLabel) . '</option>' : '';
    foreach ($values as $v) {
        $html .= '<option' . ((string)$v === (string)$selected ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $html;
}

/** Inline error message under a field. */
function field_error(array $errors, string $key): string
{
    return '<div class="err" id="e-' . e($key) . '">' . e($errors[$key] ?? '') . '</div>';
}

function bad(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' class="bad" aria-invalid="true"' : '';
}
