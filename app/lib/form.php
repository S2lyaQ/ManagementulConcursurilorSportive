<?php
// Generator generic de formulare: deschidere cu token CSRF inclus automat,
// campuri cu etichete, repopulare din datele trimise (persistenta POST) si
// un validator declarativ reutilizabil. Elimina copy/paste-ul de HTML.

function form_open(string $page, array $params = [], string $action = ''): string
{
    $html = '<form method="post" action="' . e(url($page, $params)) . '" class="form">';
    $html .= csrf_field();
    if ($action !== '') {
        $html .= '<input type="hidden" name="action" value="' . e($action) . '">';
    }
    return $html;
}

function form_close(string $submitLabel = 'Salvează'): string
{
    return '<button type="submit" class="btn btn-primary">' . e($submitLabel) . '</button></form>';
}

// Camp text generic; $opt: type, value, required, placeholder, step, rows.
function form_input(string $name, string $label, array $opt = []): string
{
    $type = $opt['type'] ?? 'text';
    $value = old($name, $opt['value'] ?? '');
    $required = !empty($opt['required']) ? ' required' : '';
    $html = '<label class="form-field">' . e($label);
    if ($type === 'textarea') {
        $rows = (int)($opt['rows'] ?? 5);
        $html .= '<textarea name="' . e($name) . '" rows="' . $rows . '"' . $required . '>' . e($value) . '</textarea>';
    } else {
        $extra = '';
        foreach (['placeholder', 'step', 'min', 'max'] as $attr) {
            if (isset($opt[$attr])) {
                $extra .= ' ' . $attr . '="' . e($opt[$attr]) . '"';
            }
        }
        $html .= '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . $required . $extra . '>';
    }
    return $html . '</label>';
}

// Select generic; $options este array valoare => eticheta.
function form_select(string $name, string $label, array $options, array $opt = []): string
{
    $value = (string)old($name, $opt['value'] ?? '');
    $required = !empty($opt['required']) ? ' required' : '';
    $html = '<label class="form-field">' . e($label) . '<select name="' . e($name) . '"' . $required . '>';
    if (!empty($opt['empty'])) {
        $html .= '<option value="">' . e($opt['empty']) . '</option>';
    }
    foreach ($options as $val => $text) {
        $selected = ((string)$val === $value) ? ' selected' : '';
        $html .= '<option value="' . e($val) . '"' . $selected . '>' . e($text) . '</option>';
    }
    return $html . '</select></label>';
}

// Validator declarativ. Reguli: required, email, min:N, max:N, date, numeric,
// in:a,b,c. Intoarce lista de erori (goala = valid). Impreuna cu whitelisting-ul
// din "in:", este bariera server-side impotriva Form Spoofing (valori
// modificate in clientul HTML inainte de trimitere).
function validate(array $data, array $rules): array
{
    $errors = [];
    foreach ($rules as $field => $ruleStr) {
        $value = trim((string)($data[$field] ?? ''));
        foreach (explode('|', $ruleStr) as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $label = ucfirst(str_replace('_', ' ', $field));
            if ($name === 'required' && $value === '') {
                $errors[] = "Câmpul „{$label}” este obligatoriu.";
                break; // restul regulilor nu mai au sens pe camp gol
            }
            if ($value === '') {
                continue; // campurile optionale goale nu se valideaza
            }
            switch ($name) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Adresa de email nu este validă.";
                    }
                    break;
                case 'min':
                    if (mb_strlen($value) < (int)$arg) {
                        $errors[] = "Câmpul „{$label}” trebuie să aibă cel puțin {$arg} caractere.";
                    }
                    break;
                case 'max':
                    if (mb_strlen($value) > (int)$arg) {
                        $errors[] = "Câmpul „{$label}” trebuie să aibă cel mult {$arg} caractere.";
                    }
                    break;
                case 'date':
                    if (!strtotime($value)) {
                        $errors[] = "Câmpul „{$label}” trebuie să fie o dată validă.";
                    }
                    break;
                case 'numeric':
                    if (!is_numeric($value)) {
                        $errors[] = "Câmpul „{$label}” trebuie să fie numeric.";
                    }
                    break;
                case 'in':
                    if (!in_array($value, explode(',', $arg), true)) {
                        $errors[] = "Valoarea câmpului „{$label}” nu este permisă.";
                    }
                    break;
            }
        }
    }
    return $errors;
}

function show_errors(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $html = '<div class="alert alert-error"><ul>';
    foreach ($errors as $err) {
        $html .= '<li>' . e($err) . '</li>';
    }
    return $html . '</ul></div>';
}
