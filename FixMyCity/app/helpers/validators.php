<?php
/**
 * Validation côté serveur des formulaires.
 *
 * Exemple :
 *   $v = Validator::make($data, ['email' => 'required|email|max:150'], ['email' => 'Adresse e-mail']);
 *   if ($v->fails()) { ... $v->errors() ... }
 *
 * Règles : required, email, phone, min:n, max:n, numeric, integer, min_value:n,
 *          max_value:n, date, time, after_or_equal:today|champ, in:a,b,c,
 *          same:champ, password, accepted.
 */
declare(strict_types=1);

final class Validator
{
    private array $data;
    private array $labels;
    private array $errors = [];

    private function __construct(array $data, array $labels)
    {
        $this->data = $data;
        $this->labels = $labels;
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($data, $labels);
        foreach ($rules as $field => $ruleString) {
            $validator->applyRules($field, explode('|', $ruleString));
        }
        return $validator;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function addError(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    private function label(string $field): string
    {
        return '« ' . ($this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field))) . ' »';
    }

    private function applyRules(string $field, array $rules): void
    {
        $value = $this->data[$field] ?? '';
        $value = is_string($value) ? trim($value) : $value;
        $isEmpty = $value === '' || $value === null;

        foreach ($rules as $rule) {
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

            if ($name === 'required') {
                if ($isEmpty) {
                    $this->addError($field, 'Le champ ' . $this->label($field) . ' est obligatoire.');
                    return;
                }
                continue;
            }
            if ($name === 'accepted') {
                if (!in_array($value, ['1', 'on', 'yes', 1, true], true)) {
                    $this->addError($field, 'Vous devez accepter ' . $this->label($field) . '.');
                }
                continue;
            }
            if ($isEmpty) {
                continue; // Les autres règles ne s'appliquent qu'aux valeurs renseignées.
            }

            $error = $this->check($name, $param, (string) $value, $field);
            if ($error !== null) {
                $this->addError($field, $error);
                return;
            }
        }
    }

    private function check(string $name, ?string $param, string $value, string $field): ?string
    {
        $label = $this->label($field);
        switch ($name) {
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "L'adresse e-mail n'est pas valide.";
            case 'phone':
                return preg_match('/^\+?[0-9 .\-()]{8,20}$/', $value) ? null : 'Le numéro de téléphone n\'est pas valide.';
            case 'min':
                return mb_strlen($value) >= (int) $param ? null : "Le champ $label doit contenir au moins $param caractères.";
            case 'max':
                return mb_strlen($value) <= (int) $param ? null : "Le champ $label ne doit pas dépasser $param caractères.";
            case 'numeric':
                return parse_decimal($value) !== null ? null : "Le champ $label doit être un nombre.";
            case 'integer':
                return preg_match('/^-?\d+$/', $value) ? null : "Le champ $label doit être un nombre entier.";
            case 'min_value':
                return (parse_decimal($value) ?? 0) >= (float) $param ? null : "Le champ $label doit être supérieur ou égal à $param.";
            case 'max_value':
                return (parse_decimal($value) ?? 0) <= (float) $param ? null : "Le champ $label doit être inférieur ou égal à $param.";
            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $value);
                return ($d && $d->format('Y-m-d') === $value) ? null : "Le champ $label doit être une date valide.";
            case 'time':
                return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) ? null : "Le champ $label doit être une heure valide.";
            case 'after_or_equal':
                $reference = $param === 'today' ? date('Y-m-d') : (string) ($this->data[$param] ?? '');
                if ($reference === '') {
                    return null;
                }
                $refLabel = $param === 'today' ? "aujourd'hui" : $this->label((string) $param);
                return $value >= $reference ? null : "Le champ $label doit être postérieur ou égal à $refLabel.";
            case 'in':
                return in_array($value, explode(',', (string) $param), true) ? null : "La valeur du champ $label n'est pas valide.";
            case 'same':
                return $value === (string) ($this->data[$param] ?? '') ? null : 'Les mots de passe ne correspondent pas.';
            case 'password':
                $ok = mb_strlen($value) >= 8 && preg_match('/[A-Z]/', $value) && preg_match('/[a-z]/', $value) && preg_match('/\d/', $value);
                return $ok ? null : 'Le mot de passe doit contenir au moins 8 caractères, dont une majuscule, une minuscule et un chiffre.';
        }
        return null;
    }
}
