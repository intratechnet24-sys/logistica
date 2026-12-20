<?php

declare(strict_types=1);

// Mensajes de validación en español
return [
    // Mensajes generales
    'noRuleSets'      => 'No se especificaron reglas en la configuración de Validation.',
    'ruleNotFound'    => '"{0}" no es una regla válida.',
    'groupNotFound'   => '"{0}" no es un grupo de reglas de validación.',
    'groupNotArray'   => 'El grupo de reglas "{0}" debe ser un array.',
    'invalidTemplate' => '"{0}" no es una plantilla de Validation válida.',

    // Reglas
    'alpha'                 => 'El campo {field} solo puede contener letras.',
    'alpha_dash'             => 'El campo {field} solo puede contener letras, números, guiones y guiones bajos.',
    'alpha_numeric'          => 'El campo {field} solo puede contener letras y números.',
    'alpha_numeric_punct'    => 'El campo {field} solo puede contener letras, números, espacios y los caracteres ~ ! # $ % & * - _ + = | : .',
    'alpha_numeric_space'    => 'El campo {field} solo puede contener letras, números y espacios.',
    'alpha_space'            => 'El campo {field} solo puede contener letras y espacios.',
    'decimal'                => 'El campo {field} debe contener un número decimal.',
    'differs'                => 'El campo {field} debe ser distinto del campo {param}.',
    'equals'                 => 'El campo {field} debe ser exactamente: {param}.',
    'exact_length'           => 'El campo {field} debe tener exactamente {param} caracteres.',
    'field_exists'           => 'El campo {field} debe existir.',
    'greater_than'           => 'El campo {field} debe ser un número mayor que {param}.',
    'greater_than_equal_to'  => 'El campo {field} debe ser un número mayor o igual que {param}.',
    'hex'                    => 'El campo {field} solo puede contener caracteres hexadecimales.',
    'in_list'                => 'El campo {field} debe ser uno de los siguientes valores: {param}.',
    'integer'                => 'El campo {field} debe ser un número entero.',
    'is_natural'             => 'El campo {field} solo puede contener dígitos.',
    'is_natural_no_zero'     => 'El campo {field} solo puede contener dígitos y debe ser mayor que cero.',
    'is_not_unique'          => 'El campo {field} debe contener un valor que ya exista en la base de datos.',
    'is_unique'              => 'El campo {field} ya existe, debe ser un valor único.',
    'less_than'              => 'El campo {field} debe ser un número menor que {param}.',
    'less_than_equal_to'     => 'El campo {field} debe ser un número menor o igual que {param}.',
    'matches'                => 'El campo {field} no coincide con el campo {param}.',
    'max_length'             => 'El campo {field} no puede superar los {param} caracteres.',
    'min_length'             => 'El campo {field} debe tener al menos {param} caracteres.',
    'not_equals'             => 'El campo {field} no puede ser: {param}.',
    'not_in_list'            => 'El campo {field} no puede ser uno de los siguientes valores: {param}.',
    'numeric'                => 'El campo {field} solo puede contener números.',
    'regex_match'            => 'El campo {field} no tiene el formato correcto.',
    'required'               => 'El campo {field} es obligatorio.',
    'required_with'          => 'El campo {field} es obligatorio cuando está presente {param}.',
    'required_without'       => 'El campo {field} es obligatorio cuando no está presente {param}.',
    'string'                 => 'El campo {field} debe ser una cadena de texto válida.',
    'timezone'               => 'El campo {field} debe ser una zona horaria válida.',
    'valid_base64'           => 'El campo {field} debe ser una cadena base64 válida.',
    'valid_email'            => 'El campo {field} debe contener una dirección de email válida.',
    'valid_emails'           => 'El campo {field} debe contener solo direcciones de email válidas.',
    'valid_ip'               => 'El campo {field} debe contener una IP válida.',
    'valid_url'              => 'El campo {field} debe contener una URL válida.',
    'valid_url_strict'       => 'El campo {field} debe contener una URL válida.',
    'valid_date'             => 'El campo {field} debe contener una fecha válida.',
    'valid_json'             => 'El campo {field} debe contener un JSON válido.',

    // Tarjetas de crédito
    'valid_cc_num' => '{field} no parece ser un número de tarjeta de crédito válido.',

    // Archivos
    'uploaded' => '{field} no es un archivo válido.',
    'max_size' => '{field} es un archivo demasiado grande.',
    'is_image' => '{field} no es una imagen válida.',
    'mime_in'  => '{field} no tiene un tipo MIME válido.',
    'ext_in'   => '{field} no tiene una extensión de archivo válida.',
    'max_dims' => '{field} no es una imagen, o sus dimensiones son demasiado grandes.',
    'min_dims' => '{field} no es una imagen, o sus dimensiones son demasiado chicas.',
];
