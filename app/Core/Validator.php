<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $ruleList = explode('|', $ruleString);
            $value = $data[$field] ?? null;
            $isRequired = in_array('required', $ruleList, true);
            $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);
            if ($isEmpty) {
                if ($isRequired) {
                    $errors[$field] = self::label($field) . '不能为空';
                }
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'required' || $rule === '') {
                    continue;
                }
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $message = match ($name) {
                    'min' => mb_strlen((string) $value) < (int) $param
                        ? self::label($field) . '至少需要 ' . $param . ' 个字符' : null,
                    'max' => mb_strlen((string) $value) > (int) $param
                        ? self::label($field) . '不能超过 ' . $param . ' 个字符' : null,
                    'numeric' => !is_numeric($value)
                        ? self::label($field) . '必须是数字' : null,
                    'integer' => filter_var($value, FILTER_VALIDATE_INT) === false
                        ? self::label($field) . '必须是整数' : null,
                    'email' => !filter_var((string) $value, FILTER_VALIDATE_EMAIL)
                        ? '邮箱格式不正确' : null,
                    'date' => !self::isDate((string) $value)
                        ? self::label($field) . '日期格式不正确' : null,
                    'in' => !in_array((string) $value, explode(',', (string) $param), true)
                        ? self::label($field) . '取值不正确' : null,
                    'regex' => !preg_match((string) $param, (string) $value)
                        ? self::label($field) . '格式不正确' : null,
                    'same' => (string) $value !== (string) ($data[$param] ?? '')
                        ? self::label($field) . '与' . self::label((string) $param) . '不一致' : null,
                    default => null,
                };
                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }
        return $errors;
    }

    public static function isDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public static function fail(array $errors, string $fallback = '/'): never
    {
        $_SESSION['_errors'] = $errors;
        $old = $_POST;
        // 不将密码、令牌等敏感字段写入会话
        foreach (['password', 'password_confirmation', 'current_password', 'new_password', 'confirm_password', 'new_password_confirmation', 'api_key', 'call_secret', '_token'] as $sensitive) {
            unset($old[$sensitive]);
        }
        $_SESSION['_old'] = $old;
        Session::flash('error', reset($errors) ?: '提交的数据不正确');
        Response::redirect($fallback);
    }

    private static function label(string $field): string
    {
        $labels = [
            'username' => '用户名',
            'password' => '密码',
            'password_confirmation' => '确认密码',
            'name' => '名称',
            'email' => '邮箱',
            'host' => '主机地址',
            'port' => '端口',
            'api_key' => 'API 密钥',
            'code' => '节点代号',
            'web_mb' => '网页空间',
            'db_mb' => '数据库空间',
            'traffic_gb' => '流量',
            'domain_limit' => '域名数量',
            'php_version' => 'PHP 版本',
            'expiry_date' => '到期日期',
            'domain' => '域名',
            'site_root' => '网站根目录',
            'call_key' => '对接密钥',
            'title' => '标题',
            'content' => '内容',
        ];
        return $labels[$field] ?? $field;
    }
}
