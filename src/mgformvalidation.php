<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

namespace MGFormValidation;

class mgformvalidation
{
    private array $data = [];
    private array $rules = [];
    private array $errors = [];

    public const METHOD_POST = 'POST';
    public const METHOD_GET = 'GET';
    
    private static bool $bShowError = false;
    private static bool $bJsonSuccessHTML = false;

    public function __construct(string|array $data = self::METHOD_POST)
    {
        if (is_array($data)) {
            $this->data = $data;
        } else {
            $this->data = ($data === self::METHOD_POST) ? $_POST : $_GET;
        }
    }

    public static function form(string $method, string $action, string $id = '', string $name = ''): string
    {
        $txt = '<form ';

        if (!empty($id)) {
            $txt .= 'id="' . $id . '" ';
        }

        if (!empty($name)) {
            $txt .= 'name="' . $name . '" ';
        }

        $txt .= 'method="' . $method . '" action="' . $action . '" data-mgformvalidation>';
        
        if (empty($_SESSION['__token'])) {
            $_SESSION['__token'] = bin2hex(random_bytes(32));
        }
        
        $txt .= sprintf('<input name="__token" type="hidden" value="%s">', $_SESSION['__token']);

        return $txt;
    }

    public static function dataError(string $classname, string $field): string
    {
        return sprintf('<div class="%s" data-error="%s"></div>', $classname, $field);
    }

    public static function dataSuccess(string $classname): string
    {
        return sprintf('<div class="%s" data-success></div>', $classname);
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

    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $rules) {
            $value = trim((string) ($this->data[$field] ?? ''));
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
        $parts = explode(':', $rule);
        $ruleName = $parts[0] ?? null;

        match ($ruleName) {
            'required' => $this->required($field, $value),
            'email'    => $this->email($field, $value),
            'min'      => $this->min($field, $value, (int) ($parts[1] ?? 0)),
            'max'      => $this->max($field, $value, (int) ($parts[1] ?? 0)),
            default    => null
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

    public function errors(): array
    {
        return $this->errors;
    }

    public function check(string $field): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $rules = [$field => $this->rules[$field] ?? ''];

        $validator = new self($this->data);
        $validator->rules($rules);

        if (!$validator->validate()) {
            echo json_encode([
                'field' => $field,
                'error' => $validator->errors()[$field] ?? null
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'field' => $field,
            'error' => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function json(): void
    {
        header('Content-Type: application/json; charset=utf-8');
                
        if (isset($this->data['_mgformvalidation_field'])) {
            $this->check($this->data['_mgformvalidation_field']);
        }
        
        if (!$this->validate()) {
            echo json_encode([
                'errors' => $this->errors()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    public function success(callable $function): void
    {
        $sToken = filter_input(INPUT_POST, '__token');
        
        if (isset($_SESSION['__token']) && hash_equals($_SESSION['__token'], $sToken)) {
            session_regenerate_id(true);
            
            $function();
        } else {
            echo json_encode([
                'errors' => 'Não foi possível enviar os dados do formulário!'
            ], JSON_UNESCAPED_UNICODE);
        }
        
        exit;
    }
    
    public static function jsonSuccessHTML(): void {
        self::$bJsonSuccessHTML = true;
    }
    
    public static function showError():void {
        self::$bShowError = true;
    }

    public static function scripts(): string
    {
        $sError = (self::$bShowError) ? ' + e' : '';
        $sSuccess = (self::$bJsonSuccessHTML) ? 'innerHTML' : 'innerText';
        
        return <<<HTML
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form[data-mgformvalidation]').forEach(function (form) {
                const timers = {};

                async function validateField(field) {
                    const errorEl = form.querySelector('[data-error="' + field.name + '"]');
                    if (!errorEl) return;

                    const data = new FormData();
                    data.append('_mgformvalidation_field', field.name);
                    data.append(field.name, field.value);

                    try {
                        const response = await fetch(form.action || window.location.href, {
                            method: form.method,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: new URLSearchParams(data)
                        });

                        const json = await response.json();
                        errorEl.innerText = json.error || '';
                    } catch (e) {
                        errorEl.innerText = '';
                    }
                }

                form.querySelectorAll('input[name], textarea[name], select[name]').forEach(function (field) {
                    const mode = field.getAttribute('mgformvalidation-live') || 'input';

                    field.addEventListener(mode, function () {
                        clearTimeout(timers[field.name]);

                        timers[field.name] = setTimeout(function () {
                            validateField(field);
                        }, 250);
                    });

                    field.addEventListener('blur', function () {
                        clearTimeout(timers[field.name]);
                        validateField(field);
                    });
                });

                form.addEventListener('submit', async function (e) {
                    e.preventDefault();

                    form.querySelectorAll('[data-error]').forEach(function (el) {
                        el.innerText = '';
                    });

                    const success = form.querySelector('[data-success]');
                    if (success) success.innerText = '';

                    try {
                        const response = await fetch(form.action || window.location.href, {
                            method: form.method,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: new URLSearchParams(new FormData(form))
                        });

                        const json = await response.json();

                        if (json.errors) {
                            Object.keys(json.errors).forEach(function (field) {
                                const el = form.querySelector('[data-error="' + field + '"]');
                                if (el) el.innerText = json.errors[field];
                            });
                            return;
                        }

                        if (json.success && success) {
                            success.{$sSuccess} = json.success;
                            form.reset();

                            form.querySelectorAll('[data-error]').forEach(function (el) {
                                el.innerText = '';
                            });
                        }
                    } catch (e) {
                        if (success) {
                            success.innerText = 'Erro ao processar requisição.'$sError;
                        }
                    }
                });
            });
        });
        </script>
        HTML;
    }
}
