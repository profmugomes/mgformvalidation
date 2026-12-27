<?php
declare(strict_types=1);

// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved.

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

namespace MGFormValidation;

class MGFormValidation
{
    private array $data = [];
    private array $rules = [];
    private array $errors = [];

    private int $rateLimitMax = 0;
    private int $rateLimitWindow = 60;
    private bool $rateLimitChecked = false;

    public const METHOD_POST = 'POST';
    public const METHOD_GET = 'GET';
    public const TOKEN_TTL = 7200;

    private static bool $bJsonSuccessHTML = false;

    public function __construct(string|array $data = self::METHOD_POST)
    {
        if (is_array($data)) {
            $this->data = $data;
        } else {
            $this->data = (strtoupper($data) === self::METHOD_POST) ? $_POST : $_GET;
        }
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function form(string $method, string $action, string $id = '', string $name = ''): string
    {
        $txt = '<form ';

        if (!empty($id)) {
            $txt .= 'id="' . self::e($id) . '" ';
        }

        if (!empty($name)) {
            $txt .= 'name="' . self::e($name) . '" ';
        }

        $txt .= 'method="' . self::e($method) . '" action="' . self::e($action) . '" data-mgformvalidation>';

        if (!isset($_SESSION['__token'])
            || !is_string($_SESSION['__token'])
            || $_SESSION['__token'] === ''
            || !isset($_SESSION['__token_time'])
            || !is_int($_SESSION['__token_time'])
            || (time() - $_SESSION['__token_time']) < 0
            || (time() - $_SESSION['__token_time']) > self::TOKEN_TTL) {
            $_SESSION['__token'] = bin2hex(random_bytes(32));
            $_SESSION['__token_time'] = time();
        }

        $txt .= sprintf('<input name="__token" type="hidden" value="%s">', self::e($_SESSION['__token']));

        return $txt;
    }

    public static function dataError(string $classname, string $field): string
    {
        return sprintf('<div class="%s" data-error="%s" role="alert"></div>', self::e($classname), self::e($field));
    }

    public static function dataSuccess(string $classname): string
    {
        return sprintf('<div class="%s" data-success></div>', self::e($classname));
    }

    public static function endForm(): string
    {
        return '</form>';
    }

    public function rules(array $rules): self
    {
        $this->rules = $rules;
        return $this;
    }

    public function rateLimit(int $maxRequests, int $windowSeconds = 60): self
    {
        $this->rateLimitMax = ($maxRequests > 0) ? $maxRequests : 0;
        $this->rateLimitWindow = ($windowSeconds > 0) ? $windowSeconds : 60;
        $this->rateLimitChecked = false;

        return $this;
    }

    private function enforceRateLimit(): bool
    {
        if ($this->rateLimitChecked) {
            return true;
        }

        $allowed = $this->checkRateLimit();

        if ($allowed) {
            $this->rateLimitChecked = true;
        }

        return $allowed;
    }

    private function checkRateLimit(): bool
    {
        if ($this->rateLimitMax <= 0) {
            return true;
        }

        $now = time();
        $bucket = $_SESSION['__mgfv_rate'] ?? [];

        if (!is_array($bucket)) {
            $bucket = [];
        }

        $bucket = array_values(array_filter(
            $bucket,
            fn ($timestamp): bool => is_int($timestamp) && ($now - $timestamp) <= $this->rateLimitWindow
        ));

        if (count($bucket) >= $this->rateLimitMax) {
            $_SESSION['__mgfv_rate'] = $bucket;
            return false;
        }

        $bucket[] = $now;
        $_SESSION['__mgfv_rate'] = $bucket;

        return true;
    }

    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $rules) {
            $field = (string) $field;
            $raw = $this->data[$field] ?? '';
            $value = is_scalar($raw) ? trim((string) $raw) : '';
            $ruleList = explode('|', $rules);

            foreach ($ruleList as $rule) {
                $this->applyRule($field, $value, $rule);

                if (isset($this->errors[$field])) {
                    break;
                }
            }
        }

        return empty($this->errors);
    }

    private function applyRule(string $field, string $value, string $rule): void
    {
        $parts = explode(':', $rule, 2);
        $ruleName = $parts[0] ?? null;
        $param = $parts[1] ?? '';

        match ($ruleName) {
            'required'    => $this->required($field, $value),
            'email'       => $this->email($field, $value),
            'min'         => $this->min($field, $value, (int) $param),
            'max'         => $this->max($field, $value, (int) $param),
            'url'         => $this->url($field, $value),
            'numeric'     => $this->numeric($field, $value),
            'integer'     => $this->integer($field, $value),
            'float'       => $this->floatValue($field, $value),
            'alpha'       => $this->alpha($field, $value),
            'alphanumeric' => $this->alphanumeric($field, $value),
            'digits'      => $this->digits($field, $value, $param),
            'date'        => $this->date($field, $value, $param),
            'ip'          => $this->ip($field, $value),
            'in'          => $this->inList($field, $value, $param),
            'not_in'      => $this->notInList($field, $value, $param),
            'min_value'   => $this->minValue($field, $value, $param),
            'max_value'   => $this->maxValue($field, $value, $param),
            default       => null
        };
    }

    private function required(string $field, string $value): void
    {
        if ($value === '') {
            $this->errors[$field] = 'O campo é obrigatório.';
        }
    }

    private function email(string $field, string $value): void
    {
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'O campo deve ser um e-mail válido.';
        }
    }

    private function min(string $field, string $value, int $min): void
    {
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = 'O campo deve ter no mínimo ' . $min . ' caracteres.';
        }
    }

    private function max(string $field, string $value, int $max): void
    {
        if ($value !== '' && mb_strlen($value) > $max) {
            $this->errors[$field] = 'O campo deve ter no máximo ' . $max . ' caracteres.';
        }
    }

    private function url(string $field, string $value): void
    {
        if ($value === '') {
            return;
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);

        if (
            !filter_var($value, FILTER_VALIDATE_URL)
            || !is_string($scheme)
            || !in_array(strtolower($scheme), ['http', 'https'], true)
        ) {
            $this->errors[$field] = 'O campo deve ser uma URL válida.';
        }
    }

    private function numeric(string $field, string $value): void
    {
        if ($value !== '' && !is_numeric($value)) {
            $this->errors[$field] = 'O campo deve ser um número.';
        }
    }

    private function integer(string $field, string $value): void
    {
        if ($value !== '' && preg_match('/^[+-]?\d+$/', $value) !== 1) {
            $this->errors[$field] = 'O campo deve ser um número inteiro.';
        }
    }

    private function floatValue(string $field, string $value): void
    {
        if ($value !== '' && preg_match('/^[+-]?\d+(?:\.\d+)?$/', $value) !== 1) {
            $this->errors[$field] = 'O campo deve ser um número decimal.';
        }
    }

    private function alpha(string $field, string $value): void
    {
        if ($value !== '' && preg_match('/^[\p{L}]+$/u', $value) !== 1) {
            $this->errors[$field] = 'O campo deve conter apenas letras.';
        }
    }

    private function alphanumeric(string $field, string $value): void
    {
        if ($value !== '' && preg_match('/^[\p{L}\p{N}]+$/u', $value) !== 1) {
            $this->errors[$field] = 'O campo deve conter apenas letras e números.';
        }
    }

    private function digits(string $field, string $value, string $param): void
    {
        if ($value === '') {
            return;
        }

        $param = trim($param);

        if ($param !== '' && preg_match('/^\d+$/', $param) === 1 && (int) $param > 0) {
            $expected = (int) $param;

            if (preg_match('/^\d+$/', $value) !== 1 || strlen($value) !== $expected) {
                $this->errors[$field] = 'O campo deve conter exatamente ' . $expected . ' dígitos.';
            }

            return;
        }

        if (preg_match('/^\d+$/', $value) !== 1) {
            $this->errors[$field] = 'O campo deve conter apenas dígitos.';
        }
    }

    private function date(string $field, string $value, string $param): void
    {
        if ($value === '') {
            return;
        }

        $format = trim($param);

        if (strlen($format) >= 2) {
            $first = $format[0];
            $last = $format[strlen($format) - 1];

            if (($first === "'" || $first === '"') && $first === $last) {
                $format = substr($format, 1, -1);
            }
        }

        if ($format === '') {
            $format = 'Y-m-d';
        }

        $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
        $dateErrors = \DateTimeImmutable::getLastErrors();

        $valid = $date !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $date->format($format) === $value;

        if (!$valid) {
            $this->errors[$field] = 'O campo deve ser uma data válida.';
        }
    }

    private function ip(string $field, string $value): void
    {
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_IP) === false) {
            $this->errors[$field] = 'O campo deve ser um endereço IP válido.';
        }
    }

    private function inList(string $field, string $value, string $param): void
    {
        if ($value === '') {
            return;
        }

        $items = array_map(
            static fn (string $item): string => trim($item),
            explode(',', $param)
        );

        if (!in_array($value, $items, true)) {
            $this->errors[$field] = 'O campo deve ser um dos valores permitidos.';
        }
    }

    private function notInList(string $field, string $value, string $param): void
    {
        if ($value === '') {
            return;
        }

        $items = array_map(
            static fn (string $item): string => trim($item),
            explode(',', $param)
        );

        if (in_array($value, $items, true)) {
            $this->errors[$field] = 'O campo contém um valor não permitido.';
        }
    }

    private function minValue(string $field, string $value, string $param): void
    {
        if ($value === '' || !is_numeric($param)) {
            return;
        }

        if (!is_numeric($value)) {
            $this->errors[$field] = 'O campo deve ser um número.';
            return;
        }

        if ((float) $value < (float) $param) {
            $this->errors[$field] = 'O campo deve ser no mínimo ' . $param . '.';
        }
    }

    private function maxValue(string $field, string $value, string $param): void
    {
        if ($value === '' || !is_numeric($param)) {
            return;
        }

        if (!is_numeric($value)) {
            $this->errors[$field] = 'O campo deve ser um número.';
            return;
        }

        if ((float) $value > (float) $param) {
            $this->errors[$field] = 'O campo deve ser no máximo ' . $param . '.';
        }
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function verifyCsrfToken(): bool
    {
        $sToken = $this->data['__token'] ?? '';

        if (!is_string($sToken) || $sToken === '') {
            return false;
        }

        if (!isset($_SESSION['__token']) || !is_string($_SESSION['__token']) || $_SESSION['__token'] === '') {
            return false;
        }

        if (!isset($_SESSION['__token_time']) || !is_int($_SESSION['__token_time'])) {
            return false;
        }

        $tokenAge = time() - $_SESSION['__token_time'];

        if ($tokenAge < 0 || $tokenAge > self::TOKEN_TTL) {
            return false;
        }

        return hash_equals($_SESSION['__token'], $sToken);
    }

    private function validateSingleField(string $field): void
    {
        $rules = [$field => $this->rules[$field] ?? ''];

        $validator = new self($this->data);
        $validator->rules($rules);

        if (!$validator->validate()) {
            echo json_encode([
                'field' => $field,
                'error' => $validator->errors()[$field] ?? null
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        echo json_encode([
            'field' => $field,
            'error' => null
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die;
    }

    public function check(string $field): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->enforceRateLimit()) {
            http_response_code(429);
            echo json_encode([
                'field' => $field,
                'error' => 'Muitas requisições. Tente novamente mais tarde.'
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        if (!$this->verifyCsrfToken()) {
            http_response_code(403);
            echo json_encode([
                'field' => $field,
                'error' => 'Token CSRF inválido.'
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        $this->validateSingleField($field);
    }

    public function json(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->enforceRateLimit()) {
            http_response_code(429);
            echo json_encode([
                'errors' => ['_rate' => 'Muitas requisições. Tente novamente mais tarde.']
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        if (!$this->verifyCsrfToken()) {
            http_response_code(403);
            echo json_encode([
                'errors' => ['__token' => 'Token CSRF inválido.']
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        if (array_key_exists('_mgformvalidation_field', $this->data)) {
            $field = $this->data['_mgformvalidation_field'];

            if (!is_string($field) || $field === '') {
                http_response_code(400);
                echo json_encode([
                    'errors' => ['_mgformvalidation_field' => 'Campo inválido.']
                ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                die;
            }

            $this->validateSingleField($field);
        }

        if (!$this->validate()) {
            echo json_encode([
                'errors' => $this->errors()
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }
    }

    public function success(callable $function): void
    {
        if (!$this->enforceRateLimit()) {
            http_response_code(429);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'errors' => ['_rate' => 'Muitas requisições. Tente novamente mais tarde.']
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        if (!$this->verifyCsrfToken()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'errors' => ['__token' => 'Não foi possível enviar os dados do formulário!']
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            die;
        }

        session_regenerate_id(true);

        $_SESSION['__token'] = bin2hex(random_bytes(32));
        $_SESSION['__token_time'] = time();

        if (!headers_sent()) {
            header('X-CSRF-Token: ' . $_SESSION['__token']);
        }

        $function();

        die;
    }

    public static function jsonSuccessHTML(): void
    {
        self::$bJsonSuccessHTML = true;
    }

    /**
     * @deprecated Mantido apenas por compatibilidade. Não expõe mais detalhes da exceção ao usuário final.
     */
    public static function showError(): void
    {
        // Método mantido apenas por compatibilidade (sem efeito).
    }

    public static function styles(): string
    {
        return <<<HTML
        <style>
        .mgformvalidation-error {
            color: #ef4444;
            font-size: 14px;
            margin-top: 4px;
        }

        .mgformvalidation-success {
            color: #22c55e;
            margin-top: 15px;
            text-align: center;
        }
        </style>
        HTML;
    }

    public static function scripts(string $url = ''): string
    {
        $config = '<script>window.MGFormValidation = '
            . json_encode(['jsonSuccessHTML' => self::$bJsonSuccessHTML])
            . ';</script>';

        if ($url !== '') {
            return $config . '<script src="' . self::e($url) . '"></script>';
        }

        $path = __DIR__ . '/../assets/mgformvalidation.js';

        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('Não foi possível carregar o arquivo JavaScript da biblioteca (assets/mgformvalidation.js).');
        }

        $js = file_get_contents($path);

        if ($js === false) {
            throw new \RuntimeException('Não foi possível ler o arquivo JavaScript da biblioteca (assets/mgformvalidation.js).');
        }

        return $config . '<script>' . $js . '</script>';
    }
}
