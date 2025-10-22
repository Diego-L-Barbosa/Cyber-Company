<?php
/**
 * Classe de validação de dados
 */
class Validator {
    
    /**
     * Valida email
     */
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Valida campo obrigatório
     */
    public static function required($value) {
        return !empty(trim($value));
    }
    
    /**
     * Valida tamanho mínimo
     */
    public static function minLength($value, $min) {
        return strlen(trim($value)) >= $min;
    }
    
    /**
     * Valida tamanho máximo
     */
    public static function maxLength($value, $max) {
        return strlen(trim($value)) <= $max;
    }
    
    /**
     * Valida se está em uma lista de valores
     */
    public static function inArray($value, $array) {
        return in_array($value, $array);
    }
    
    /**
     * Valida número de telefone brasileiro
     */
    public static function phone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        return preg_match('/^(\d{2})(\d{4,5})(\d{4})$/', $phone);
    }
    
    /**
     * Valida CPF brasileiro
     */
    public static function cpf($cpf) {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        
        if (strlen($cpf) != 11) {
            return false;
        }
        
        // Verifica se não é uma sequência repetida
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }
        
        // Validação do primeiro dígito verificador
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += $cpf[$i] * (10 - $i);
        }
        $remainder = $sum % 11;
        $digit1 = ($remainder < 2) ? 0 : 11 - $remainder;
        
        if ($cpf[9] != $digit1) {
            return false;
        }
        
        // Validação do segundo dígito verificador
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += $cpf[$i] * (11 - $i);
        }
        $remainder = $sum % 11;
        $digit2 = ($remainder < 2) ? 0 : 11 - $remainder;
        
        return $cpf[10] == $digit2;
    }
    
    /**
     * Valida data no formato Y-m-d
     */
    public static function date($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    /**
     * Valida se é um número
     */
    public static function numeric($value) {
        return is_numeric($value);
    }
    
    /**
     * Valida se é um inteiro
     */
    public static function integer($value) {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
    
    /**
     * Valida URL
     */
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Validador personalizado para dados complexos
     */
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            
            foreach ($fieldRules as $rule => $parameter) {
                $isValid = true;
                
                switch ($rule) {
                    case 'required':
                        $isValid = self::required($value);
                        break;
                    case 'email':
                        $isValid = empty($value) || self::email($value);
                        break;
                    case 'min':
                        $isValid = empty($value) || self::minLength($value, $parameter);
                        break;
                    case 'max':
                        $isValid = empty($value) || self::maxLength($value, $parameter);
                        break;
                    case 'in':
                        $isValid = empty($value) || self::inArray($value, $parameter);
                        break;
                    case 'phone':
                        $isValid = empty($value) || self::phone($value);
                        break;
                    case 'date':
                        $isValid = empty($value) || self::date($value);
                        break;
                    case 'numeric':
                        $isValid = empty($value) || self::numeric($value);
                        break;
                    case 'integer':
                        $isValid = empty($value) || self::integer($value);
                        break;
                    case 'url':
                        $isValid = empty($value) || self::url($value);
                        break;
                }
                
                if (!$isValid) {
                    $errors[$field] = self::getErrorMessage($field, $rule, $parameter);
                    break; // Para na primeira regra que falhar
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Gera mensagens de erro padronizadas
     */
    private static function getErrorMessage($field, $rule, $parameter = null) {
        $fieldName = ucfirst(str_replace('_', ' ', $field));
        
        $messages = [
            'required' => "{$fieldName} é obrigatório",
            'email' => "{$fieldName} deve ser um email válido",
            'min' => "{$fieldName} deve ter pelo menos {$parameter} caracteres",
            'max' => "{$fieldName} deve ter no máximo {$parameter} caracteres",
            'in' => "{$fieldName} deve ser um dos valores: " . implode(', ', $parameter),
            'phone' => "{$fieldName} deve ser um telefone válido",
            'date' => "{$fieldName} deve ser uma data válida (AAAA-MM-DD)",
            'numeric' => "{$fieldName} deve ser um número",
            'integer' => "{$fieldName} deve ser um número inteiro",
            'url' => "{$fieldName} deve ser uma URL válida"
        ];
        
        return $messages[$rule] ?? "{$fieldName} é inválido";
    }
}
?>